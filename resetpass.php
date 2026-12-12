<?php
/**
 * Backend Reset Password, Registration Verification & User Sync
 * Target: public_html/resetpass.php
 * Engine: dt17.store H2H Integration Center (Google Compliant SMTP + Anti-Duplicate Account Guard)
 */

error_reporting(0);
@ini_set('display_errors', '0');
ob_start();

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Secure-Req, X-Client-Secure, X-Session-Token");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if (ob_get_length()) ob_clean();
    exit(0);
}

// ==================== LOAD CORE AUTH HELPER JIKA ADA ====================
if (file_exists(__DIR__ . '/api/sysdatabase/auth_helper.php')) {
    require_once __DIR__ . '/api/sysdatabase/auth_helper.php';
} elseif (file_exists(__DIR__ . '/sysdatabase/auth_helper.php')) {
    require_once __DIR__ . '/sysdatabase/auth_helper.php';
} elseif (file_exists(__DIR__ . '/auth_helper.php')) {
    require_once __DIR__ . '/auth_helper.php';
}

// ==================== KONFIGURASI SMTP ====================
define('SMTP_HOST', 'mail.dt17.store'); // Langsung ke mail host aktif IDwebhost
define('SMTP_FALLBACK_HOSTS', 'mail.dompul.shop,mail.dompul.dt17.store,127.0.0.1,localhost');
define('SMTP_PORT', 465);
define('SMTP_USER', 'admin@dompul.dt17.store');
define('SMTP_PASS', 'wasalamL050');
define('FROM_NAME', 'dompul Security - H2H Integration Center');
define('SEC_KEY', 'P@yNus4_S3cUr3_2026_AES_KEY_!@#$');
define('DT17_ENC_SECRET', 'dt17_sec_vault_2026_9948291048123');

// Direktori penyimpanan data user dengan hak akses 0777 (Standar PayNusa)
$baseDir = function_exists('get_user_base_dir') ? get_user_base_dir() : (file_exists(__DIR__ . '/user') ? __DIR__ . '/user' : ($_SERVER['DOCUMENT_ROOT'] . '/user'));
if (!file_exists($baseDir)) {
    @mkdir($baseDir, 0777, true);
    @chmod($baseDir, 0777);
}
$pendingDir = $baseDir . '/_pending_reg';
if (!file_exists($pendingDir)) {
    @mkdir($pendingDir, 0777, true);
    @chmod($pendingDir, 0777);
}

// ==================== HELPER ENKRIPSI / DEKRIPSI MANDIRI ====================
function decData($payload, $key) {
    $data = base64_decode($payload);
    if (!$data || strlen($data) < 17) return null;
    $iv = substr($data, 0, 16);
    $ciphertext = substr($data, 16);
    return json_decode(openssl_decrypt($ciphertext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv), true);
}

function encData($data, $key) {
    $iv = openssl_random_pseudo_bytes(16);
    $ciphertext = openssl_encrypt(json_encode($data), 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $ciphertext);
}

$isClientEncrypted = false;

function sendOutput($data) {
    global $isClientEncrypted;
    if (ob_get_length()) ob_clean();
    $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
    $isWeb = defined('DT17_CLIENT_ENCRYPTED')
        || !empty($headers['X-CLIENT-SECURE'])
        || !empty($_SERVER['HTTP_X_CLIENT_SECURE']);

    if ($isWeb) {
        if (function_exists('dt17_sec_encrypt')) {
            echo json_encode(dt17_sec_encrypt($data, ''), JSON_UNESCAPED_SLASHES);
            exit;
        } else {
            // Encoder WebCrypto AES-256-CBC mandiri
            $sid = isset($_SERVER['HTTP_X_SESSION_TOKEN']) ? (string)$_SERVER['HTTP_X_SESSION_TOKEN'] : '';
            $secretMaterial = $sid ? (DT17_ENC_SECRET . ":" . $sid) : DT17_ENC_SECRET;
            $cryptoKey = hash('sha256', $secretMaterial, true);
            $iv = openssl_random_pseudo_bytes(16);
            $jsonStr = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $cipher = openssl_encrypt($jsonStr, 'aes-256-cbc', $cryptoKey, OPENSSL_RAW_DATA, $iv);
            $res = [
                '_sec' => base64_encode($cipher),
                '_iv'  => base64_encode($iv),
                '_t'   => time()
            ];
            if ($sid) $res['_sid'] = $sid;
            echo json_encode($res, JSON_UNESCAPED_SLASHES);
            exit;
        }
    } elseif ($isClientEncrypted || isset($_SERVER['HTTP_X_SECURE_REQ'])) {
        echo json_encode(['enc_data' => encData($data, SEC_KEY)], JSON_UNESCAPED_SLASHES);
        exit;
    } else {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

// ==================== HELPER PENCARI AKUN USER & PEMBERSIH PENDING ====================
function findUserAccountFile($baseDir, $identifier, $phone = '', $email = '') {
    $cleanId = strtolower(trim((string)$identifier));
    $cleanPhone = preg_replace('/\D/', '', (string)($phone ?: $identifier));
    if (strpos($cleanPhone, '62') === 0) $cleanPhone = '0' . substr($cleanPhone, 2);
    $cleanEmail = strtolower(trim((string)$email ?: $identifier));

    $patterns = [
        $baseDir . '/*/user.json',
        $baseDir . '/*/akun.json'
    ];

    foreach ($patterns as $pattern) {
        $files = (array)glob($pattern);
        foreach ($files as $f) {
            if (!file_exists($f)) continue;
            $acc = json_decode(@file_get_contents($f), true);
            if (!$acc) continue;

            $accUid = strtolower(trim($acc['uid'] ?? $acc['id'] ?? ''));
            $accUsername = strtolower(trim($acc['username'] ?? $acc['user']['username'] ?? $acc['user']['name'] ?? ''));

            $rawPhone = $acc['nomorwa'] ?? $acc['user']['nomorwa'] ?? $acc['phone'] ?? $acc['user']['phone'] ?? '';
            $accPhone = preg_replace('/\D/', '', (string)$rawPhone);
            if (strpos($accPhone, '62') === 0) $accPhone = '0' . substr($accPhone, 2);

            $accEmail = strtolower(trim($acc['email'] ?? $acc['user']['email'] ?? ''));

            if ($cleanId && ($accUid === $cleanId || basename(dirname($f)) === $cleanId)) return $f;
            if ($cleanId && $accUsername && $accUsername === $cleanId) return $f;
            if ($cleanPhone && $accPhone && $accPhone === $cleanPhone) return $f;
            if ($cleanEmail && $accEmail && $accEmail === $cleanEmail) return $f;
        }
    }
    return null;
}

function cleanupPendingTokensForIdentity($pendingDir, $username = '', $phone = '', $email = '') {
    $cleanUser  = strtolower(trim((string)$username));
    $cleanPhone = preg_replace('/\D/', '', (string)$phone);
    if (strpos($cleanPhone, '62') === 0) $cleanPhone = '0' . substr($cleanPhone, 2);
    $cleanEmail = strtolower(trim((string)$email));

    $pendingFiles = (array)glob($pendingDir . '/*.json');
    foreach ($pendingFiles as $pf) {
        if (!file_exists($pf)) continue;
        $d = json_decode(@file_get_contents($pf), true);
        if (!$d) {
            @unlink($pf);
            continue;
        }
        $dUser  = strtolower(trim((string)($d['username'] ?? $d['name'] ?? '')));
        $dPhone = preg_replace('/\D/', '', (string)($d['phone'] ?? $d['nomorwa'] ?? ''));
        if (strpos($dPhone, '62') === 0) $dPhone = '0' . substr($dPhone, 2);
        $dEmail = strtolower(trim((string)($d['email'] ?? '')));

        if (($cleanUser && $dUser === $cleanUser) ||
            ($cleanPhone && $dPhone === $cleanPhone) ||
            ($cleanEmail && $dEmail === $cleanEmail)) {
            @unlink($pf);
        }
    }
}

// ==================== ROBUST SMTP ENGINE DENGAN KEPATUHAN GMAIL RFC ====================
function sendSmtpEmail($toEmail, $toName, $subject, $htmlBody, &$debugOutput = null) {
    $user     = SMTP_USER;
    $pass     = SMTP_PASS;
    $from     = SMTP_USER;
    $fromName = FROM_NAME;

    $candidateHosts = array_unique(array_filter(array_merge(
        [SMTP_HOST],
        explode(',', SMTP_FALLBACK_HOSTS)
    )));

    $log = [];
    $connectedSmtp = null;
    $activeHost = '';
    $activePort = 465;

    $context = stream_context_create([
        'ssl' => [
            'verify_peer'       => false,
            'verify_peer_name'  => false,
            'allow_self_signed' => true
        ]
    ]);

    foreach ($candidateHosts as $h) {
        $h = trim($h);
        if (!$h) continue;

        $errno = 0; $errstr = '';
        $log[] = "Mencoba koneksi ke ssl://{$h}:465 ...";
        $smtp = @stream_socket_client("ssl://{$h}:465", $errno, $errstr, 6, STREAM_CLIENT_CONNECT, $context);
        if ($smtp) {
            $connectedSmtp = $smtp;
            $activeHost = $h;
            $activePort = 465;
            $log[] = "Berhasil terhubung ke ssl://{$h}:465";
            break;
        } else {
            $log[] = "Gagal terhubung ke ssl://{$h}:465 ({$errno}: {$errstr})";
        }

        $errno = 0; $errstr = '';
        $log[] = "Mencoba koneksi ke tcp://{$h}:587 ...";
        $smtp = @stream_socket_client("tcp://{$h}:587", $errno, $errstr, 6, STREAM_CLIENT_CONNECT, $context);
        if ($smtp) {
            $connectedSmtp = $smtp;
            $activeHost = $h;
            $activePort = 587;
            $log[] = "Berhasil terhubung ke tcp://{$h}:587";
            break;
        } else {
            $log[] = "Gagal terhubung ke tcp://{$h}:587 ({$errno}: {$errstr})";
        }
    }

    if (!$connectedSmtp) {
        $log[] = "Semua koneksi socket SMTP gagal. Menggunakan fallback mail()...";
        if (is_array($debugOutput)) $debugOutput = $log;

        $msgId = sprintf("<%s.%s@%s>", bin2hex(random_bytes(16)), time(), 'dompul');
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "Content-Transfer-Encoding: 8bit\r\n";
        $headers .= "Message-ID: {$msgId}\r\n";
        $headers .= "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$from}>\r\n";
        $headers .= "Reply-To: <{$from}>\r\n";
        $headers .= "X-Mailer: dt17 Mail Engine 4.0\r\n";
        return @mail($toEmail, $subject, $htmlBody, $headers, "-f " . escapeshellarg($from));
    }

    $smtp = $connectedSmtp;
    stream_set_timeout($smtp, 12);

    $read = function() use ($smtp, &$log) {
        $res = '';
        while ($str = fgets($smtp, 515)) {
            $res .= $str;
            if (preg_match('/^[0-9]{3}[ ]/', $str)) break;
        }
        $log[] = "< " . trim($res);
        return $res;
    };

    $write = function($cmd, $maskLog = false) use ($smtp, &$log) {
        $log[] = "> " . ($maskLog ? '********' : $cmd);
        fputs($smtp, $cmd . "\r\n");
    };

    $greet = $read();
    if (substr($greet, 0, 3) !== '220') {
        fclose($smtp);
        $log[] = "Greeting SMTP tidak valid!";
        if (is_array($debugOutput)) $debugOutput = $log;
        return false;
    }

    $write("EHLO " . (isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'dt17.store'));
    $ehlo = $read();

    if ($activePort == 587 && stripos($ehlo, 'STARTTLS') !== false) {
        $write("STARTTLS");
        $tlsRes = $read();
        if (substr($tlsRes, 0, 3) === '220') {
            stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $write("EHLO " . (isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'dt17.store'));
            $read();
        }
    }

    $write("AUTH LOGIN");
    $authInit = $read();
    if (substr($authInit, 0, 3) !== '334') {
        fclose($smtp);
        $log[] = "Server menolak AUTH LOGIN!";
        if (is_array($debugOutput)) $debugOutput = $log;
        return false;
    }

    $write(base64_encode($user));
    $userRes = $read();

    $write(base64_encode($pass), true);
    $passRes = $read();

    if (substr($passRes, 0, 3) !== '235') {
        fclose($smtp);
        $log[] = "Autentikasi gagal! Periksa username/password SMTP.";
        if (is_array($debugOutput)) $debugOutput = $log;
        return false;
    }

    $write("MAIL FROM: <{$from}>");
    $mfRes = $read();
    if (substr($mfRes, 0, 3) !== '250') {
        fclose($smtp);
        $log[] = "MAIL FROM ditolak server!";
        if (is_array($debugOutput)) $debugOutput = $log;
        return false;
    }

    $write("RCPT TO: <{$toEmail}>");
    $rcptRes = $read();
    if (substr($rcptRes, 0, 3) !== '250' && substr($rcptRes, 0, 3) !== '251') {
        fclose($smtp);
        $log[] = "RCPT TO ditolak: {$toEmail}";
        if (is_array($debugOutput)) $debugOutput = $log;
        return false;
    }

    $write("DATA");
    $dataInit = $read();
    if (substr($dataInit, 0, 3) !== '354') {
        fclose($smtp);
        $log[] = "Server tidak siap menerima DATA!";
        if (is_array($debugOutput)) $debugOutput = $log;
        return false;
    }

    $uniqueMsgId = sprintf("<%s.%s@%s>", bin2hex(random_bytes(16)), time(), 'dompul');

    $headers = [
        "MIME-Version: 1.0",
        "Content-Type: text/html; charset=UTF-8",
        "Content-Transfer-Encoding: 8bit",
        "Message-ID: {$uniqueMsgId}",
        "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$from}>",
        "Reply-To: <{$from}>",
        "To: <{$toEmail}>",
        "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
        "Date: " . date("r"),
        "X-Mailer: dt17 Mail Engine 4.0",
        "X-Priority: 1 (Highest)",
        "Importance: High"
    ];

    $message = implode("\r\n", $headers) . "\r\n\r\n" . $htmlBody . "\r\n.\r\n";
    fputs($smtp, $message);
    $dataSent = $read();

    $write("QUIT");
    $read();
    fclose($smtp);

    if (is_array($debugOutput)) $debugOutput = $log;
    return (substr($dataSent, 0, 3) === '250');
}

// ==================== BACA & DEKRIPSI INPUT CERDAS ====================
$rawInput = file_get_contents('php://input');
$inputRaw = json_decode($rawInput ?: '{}', true);
$input = is_array($inputRaw) ? $inputRaw : [];

if (isset($input['_sec']) && isset($input['_iv'])) {
    $sid = isset($input['_sid']) ? (string)$input['_sid'] : (isset($_SERVER['HTTP_X_SESSION_TOKEN']) ? (string)$_SERVER['HTTP_X_SESSION_TOKEN'] : '');
    $secretMaterial = $sid ? (DT17_ENC_SECRET . ":" . $sid) : DT17_ENC_SECRET;
    $cryptoKey = hash('sha256', $secretMaterial, true);
    $ciphertext = base64_decode($input['_sec']);
    $ivRaw = base64_decode($input['_iv']);
    $decrypted = openssl_decrypt($ciphertext, 'aes-256-cbc', $cryptoKey, OPENSSL_RAW_DATA, $ivRaw);
    $decJson = json_decode($decrypted ?: '', true);
    if (is_array($decJson)) {
        $input = array_merge($input, $decJson);
        $isClientEncrypted = true;
    }
}

if (isset($input['payload'])) {
    $dec = decData($input['payload'], SEC_KEY);
    if ($dec && is_array($dec)) {
        $input = array_merge($input, $dec);
        $isClientEncrypted = true;
    }
}

if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$action = isset($_GET['action']) ? $_GET['action'] : (isset($input['action']) ? $input['action'] : '');

function getBaseAppUrl() {
    $domain = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'dompul.shop';
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return $protocol . $domain . ($scriptDir ? $scriptDir . '/' : '/');
}

// -------------------------------------------------------------
// 0. DIAGNOSTIK & TEST EMAIL SMTP LANGSUNG
// -------------------------------------------------------------
if ($action === 'test_smtp') {
    $testTarget = trim($_GET['email'] ?? $input['email'] ?? SMTP_USER);
    if (!filter_var($testTarget, FILTER_VALIDATE_EMAIL)) {
        sendOutput([
            'status'  => false,
            'message' => 'Format email tujuan tes tidak valid! Contoh: ?action=test_smtp&email=nama@gmail.com'
        ]);
    }

    $debugLog = [];
    $testBody = "
    <div style='font-family:sans-serif;padding:22px;background:#f0f7ff;border:1.5px solid #bfdbfe;border-radius:14px;max-width:540px;margin:0 auto;color:#0f172a;'>
        <h2 style='color:#002dbb;margin-top:0;font-size:18px;'>Tes Pengiriman Email SMTP Berhasil ✅</h2>
        <p style='font-size:13px;line-height:1.5;color:#334155;'>Email ini dikirim dari server <b>dompul.shop</b> menggunakan autentikasi SMTP IDwebhost dengan standar kepatuhan Google RFC.</p>
        <div style='background:#ffffff;padding:12px;border-radius:8px;border:1px solid #dbeafe;font-size:12px;margin:15px 0;'>
            <div><b>Host SMTP:</b> " . SMTP_HOST . " (Port " . SMTP_PORT . ")</div>
            <div style='margin-top:3px;'><b>Akun Pengirim:</b> " . SMTP_USER . "</div>
            <div style='margin-top:3px;'><b>Waktu Kirim:</b> " . date('Y-m-d H:i:s') . " WIB</div>
        </div>
        <p style='color:#059669;font-weight:bold;font-size:12px;margin-bottom:0;'>Jika email ini masuk ke folder Spam, silakan klik tombol 'Bukan Spam' (Report Not Spam) agar email aktivasi member selanjutnya langsung masuk ke Kotak Masuk (Inbox).</p>
    </div>";

    $sent = sendSmtpEmail($testTarget, "Tester Admin", "Tes Kirim Email SMTP - dompul", $testBody, $debugLog);

    sendOutput([
        'status'         => $sent,
        'message'        => $sent ? 'Email tes berhasil terkirim ke ' . $testTarget : 'Gagal mengirim email tes. Periksa rincian log di bawah.',
        'target_email'   => $testTarget,
        'active_config'  => [
            'host' => SMTP_HOST,
            'port' => SMTP_PORT,
            'user' => SMTP_USER,
            'pass' => '********'
        ],
        'debug_log'      => $debugLog
    ]);
}

// -------------------------------------------------------------
// 1. ADMIN TOGGLE VERIFIKASI (UNTUK PANEL ADMIN)
// -------------------------------------------------------------
if ($action === 'admin_toggle_verify') {
    $uid = trim($input['uid'] ?? $input['target_id'] ?? '');
    $phone = trim($input['phone'] ?? $input['nomorwa'] ?? '');
    $email = trim($input['email'] ?? '');
    $verified = !empty($input['verified']) || (isset($input['status']) && $input['status'] === 'verified');

    $accFile = findUserAccountFile($baseDir, $uid, $phone, $email);
    if (!$accFile || !file_exists($accFile)) {
        sendOutput(['status' => false, 'message' => 'Berkas akun user tidak ditemukan di server!']);
    }

    $fp = fopen($accFile, 'c+');
    if ($fp && flock($fp, LOCK_EX)) {
        $acc = json_decode(stream_get_contents($fp) ?: '{}', true);
        if (!is_array($acc)) $acc = [];
        if (!isset($acc['user']) || !is_array($acc['user'])) $acc['user'] = [];

        $acc['user']['verified'] = $verified;
        $acc['verified']         = $verified;
        $acc['status']           = $verified ? 'active' : 'pending';

        if ($verified) {
            if (empty($acc['api_key'])) {
                $newKey = 'dt17_' . bin2hex(random_bytes(16));
                $acc['api_key'] = $newKey;
                $acc['user']['api_key'] = $newKey;
                if (function_exists('get_index_dir')) {
                    @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($newKey)) . '.json', basename(dirname($accFile)));
                }
            }
        } else {
            if (!empty($acc['api_key'])) {
                if (function_exists('get_index_dir')) {
                    @unlink(get_index_dir('api_keys') . '/' . md5(trim($acc['api_key'])) . '.json');
                }
            }
            $acc['api_key'] = '';
            $acc['user']['api_key'] = '';
        }

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($acc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        flock($fp, LOCK_UN);
        fclose($fp);

        sendOutput([
            'status'   => true,
            'message'  => $verified ? 'Akun berhasil diverifikasi & API Key resmi diaktifkan!' : 'Status verifikasi akun dicabut & API Key dinonaktifkan.',
            'verified' => $verified,
            'data'     => $acc
        ]);
    } else {
        if ($fp) fclose($fp);
        sendOutput(['status' => false, 'message' => 'Gagal mengunci file akun untuk penulisan!']);
    }
}

// -------------------------------------------------------------
// 2. CEK STATUS PENDING SAAT USER LOGIN
// -------------------------------------------------------------
if ($action === 'check_pending_login') {
    $ident = trim($input['phone'] ?? $input['nomorwa'] ?? $input['username'] ?? $input['email'] ?? '');
    if (!$ident) {
        sendOutput(['is_pending' => false]);
    }

    // 1. PRIORITAS UTAMA: Cek akun asli di database user terlebih dahulu
    $accFile = findUserAccountFile($baseDir, $ident);
    if ($accFile && file_exists($accFile)) {
        $acc = json_decode(@file_get_contents($accFile), true);
        if ($acc) {
            $isAdmin = strtolower(trim((string)($acc['role'] ?? ''))) === 'admin';
            $isEmailVer = $isAdmin
                       || (!empty($acc['email_verified']) && ($acc['email_verified'] === true || $acc['email_verified'] === '1' || $acc['email_verified'] === 1))
                       || (!empty($acc['user']['email_verified']) && ($acc['user']['email_verified'] === true || $acc['user']['email_verified'] === '1' || $acc['user']['email_verified'] === 1));

            if ($isEmailVer) {
                // Hapus otomatis file sisa di _pending_reg agar tidak memblokir login
                cleanupPendingTokensForIdentity(
                    $pendingDir,
                    $acc['username'] ?? '',
                    $acc['nomorwa'] ?? $acc['phone'] ?? '',
                    $acc['email'] ?? $acc['user']['email'] ?? ''
                );
                sendOutput(['is_pending' => false]);
            } else {
                sendOutput([
                    'is_pending'    => true,
                    'is_unverified' => true,
                    'email'         => $acc['email'] ?? $acc['user']['email'] ?? '',
                    'phone'         => $acc['nomorwa'] ?? $acc['phone'] ?? '',
                    'username'      => $acc['username'] ?? ''
                ]);
            }
        }
    }

    // 2. Jika belum punya akun di database utama, baru cek antrean _pending_reg
    $cleanPhone = preg_replace('/\D/', '', $ident);
    if (strpos($cleanPhone, '62') === 0) $cleanPhone = '0' . substr($cleanPhone, 2);
    $cleanLower = strtolower($ident);

    $pendingFiles = (array)glob($pendingDir . '/*.json');
    foreach ($pendingFiles as $pf) {
        if (!file_exists($pf)) continue;
        $d = json_decode(@file_get_contents($pf), true);
        if (!$d) continue;

        $dPhone = preg_replace('/\D/', '', $d['phone'] ?? $d['nomorwa'] ?? '');
        if (strpos($dPhone, '62') === 0) $dPhone = '0' . substr($dPhone, 2);

        $dUsername = strtolower(trim($d['username'] ?? $d['name'] ?? ''));
        $dEmail    = strtolower(trim($d['email'] ?? ''));

        if (($cleanPhone && $dPhone === $cleanPhone) || ($dUsername && $dUsername === $cleanLower) || ($dEmail && $dEmail === $cleanLower)) {
            sendOutput([
                'is_pending'    => true,
                'is_unverified' => true,
                'email'         => $d['email'] ?? '',
                'phone'         => $d['phone'] ?? $d['nomorwa'] ?? '',
                'username'      => $d['username'] ?? $d['name'] ?? ''
            ]);
        }
    }

    sendOutput(['is_pending' => false]);
}

// -------------------------------------------------------------
// 3. KIRIM ULANG TAUTAN KE USER PENDING
// -------------------------------------------------------------
if ($action === 'resend_pending_verify') {
    $phone    = trim($input['phone'] ?? $input['nomorwa'] ?? '');
    $email    = strtolower(trim($input['email'] ?? ''));
    $username = strtolower(trim($input['username'] ?? ''));

    $cleanPhone = preg_replace('/\D/', '', $phone);
    if (strpos($cleanPhone, '62') === 0) $cleanPhone = '0' . substr($cleanPhone, 2);

    $pendingFiles = (array)glob($pendingDir . '/*.json');
    $matchedFile  = null;
    $matchedData  = null;

    foreach ($pendingFiles as $pf) {
        if (!file_exists($pf)) continue;
        $d = json_decode(@file_get_contents($pf), true);
        if (!$d) continue;

        $dPhone = preg_replace('/\D/', '', $d['phone'] ?? $d['nomorwa'] ?? '');
        if (strpos($dPhone, '62') === 0) $dPhone = '0' . substr($dPhone, 2);
        $dEmail = strtolower(trim($d['email'] ?? ''));
        $dUser  = strtolower(trim($d['username'] ?? $d['name'] ?? ''));

        if (($cleanPhone && $dPhone === $cleanPhone) || ($email && $dEmail === $email) || ($username && $dUser === $username)) {
            $matchedFile = $pf;
            $matchedData = $d;
            break;
        }
    }

    if (!$matchedData) {
        $accFile = findUserAccountFile($baseDir, $username ?: $phone ?: $email);
        if ($accFile && file_exists($accFile)) {
            $acc = json_decode(@file_get_contents($accFile), true);
            $matchedData = [
                'name'        => $acc['username'] ?? 'Member H2H',
                'username'    => $acc['username'] ?? 'member',
                'phone'       => $acc['nomorwa'] ?? $acc['phone'] ?? '',
                'email'       => $acc['email'] ?? $acc['user']['email'] ?? '',
                'is_existing' => true,
                'uid'         => $acc['id'] ?? $acc['uid'] ?? basename(dirname($accFile))
            ];
        } else {
            sendOutput(['status' => false, 'message' => 'Data pendaftaran pending tidak ditemukan. Silakan lakukan pendaftaran baru.']);
        }
    }

    // Bersihkan semua token pending lama milik user ini sebelum buat token baru
    cleanupPendingTokensForIdentity(
        $pendingDir,
        $matchedData['username'] ?? '',
        $matchedData['phone'] ?? $matchedData['nomorwa'] ?? '',
        $matchedData['email'] ?? ''
    );

    $token = bin2hex(random_bytes(32));
    $matchedData['token']   = $token;
    $matchedData['expires'] = time() + (24 * 3600);

    file_put_contents($pendingDir . '/' . $token . '.json', json_encode($matchedData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    $baseUrl    = getBaseAppUrl();
    $separator  = (strpos($baseUrl, '?') !== false) ? '&' : '?';
    $verifyLink = $baseUrl . $separator . 'verify_token=' . $token;

    $userName    = htmlspecialchars($matchedData['name'] ?? $matchedData['username'] ?? 'Member H2H');
    $targetEmail = $matchedData['email'];

    $emailBody = "
    <div style='background:#080d1a;padding:35px 15px;font-family:Segoe UI,Helvetica,Arial,sans-serif;color:#f8fafc;'>
      <div style='max-width:520px;margin:0 auto;background:#111b2e;border-radius:16px;overflow:hidden;box-shadow:0 15px 35px rgba(0,0,0,0.6);border:1px solid rgba(255,255,255,0.1);'>
        <div style='background:linear-gradient(135deg,#dc2626,#2563eb);padding:28px 25px;text-align:center;'>
          <h1 style='color:#ffffff;margin:0;font-size:22px;font-weight:900;letter-spacing:-0.5px;'>dompul</h1>
          <p style='color:rgba(255,255,255,0.9);margin:6px 0 0;font-size:12px;letter-spacing:1px;text-transform:uppercase;font-weight:700;'>H2H Integration Center</p>
        </div>
        <div style='padding:30px 25px;'>
          <p style='font-size:15px;color:#f8fafc;margin:0 0 12px;'>Halo <b>{$userName}</b>,</p>
          <p style='font-size:13px;color:#94a3b8;line-height:1.6;margin:0 0 25px;'>
            Berikut adalah tautan aktivasi ulang untuk memverifikasi alamat email akun H2H Anda. Klik tombol di bawah ini:
          </p>
          <div style='text-align:center;margin:28px 0;'>
            <a href='{$verifyLink}' style='background:linear-gradient(135deg,#2563eb,#10b981);color:#ffffff;padding:14px 32px;border-radius:10px;font-weight:800;text-decoration:none;font-size:13px;display:inline-block;box-shadow:0 6px 20px rgba(37,99,235,0.4);letter-spacing:0.5px;'>
              Aktivasi Akun Sekarang
            </a>
          </div>
          <div style='background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.3);padding:12px 14px;border-radius:8px;font-size:11px;color:#fde047;line-height:1.5;'>
            ⚠️ <b>Catatan Penting:</b> Jika email ini tidak berada di Kotak Masuk (Inbox), silakan periksa folder <b>Spam</b> atau <b>Promosi</b> di aplikasi email Anda.
          </div>
        </div>
      </div>
    </div>";

    $sent = sendSmtpEmail($targetEmail, $userName, "Tautan Aktivasi Akun dompul (Cek Folder Spam)", $emailBody);
    if ($sent) {
        sendOutput(['status' => true, 'message' => 'Tautan verifikasi berhasil dikirim ulang ke ' . $targetEmail]);
    } else {
        sendOutput(['status' => false, 'message' => 'Gagal mengirim email aktivasi via SMTP server. Periksa koneksi mail host.']);
    }
}

// -------------------------------------------------------------
// 4. REGISTRASI BARU: VALIDASI, HAPUS PENDING LAMA, SIMPAN PENDING & KIRIM LINK EMAIL
// -------------------------------------------------------------
if ($action === 'register_verification_request') {
    $username = trim($input['username'] ?? $input['name'] ?? '');
    $phone    = trim($input['phone'] ?? $input['nomorwa'] ?? '');
    $email    = strtolower(trim($input['email'] ?? ''));
    $password = trim($input['password'] ?? '');

    if (!$username || !$phone || !$email || !$password) {
        sendOutput(['status' => false, 'message' => 'Username, Email, WhatsApp, dan Kata Sandi wajib diisi!']);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendOutput(['status' => false, 'message' => 'Format alamat email tidak valid!']);
    }
    if (strlen($password) < 6) {
        sendOutput(['status' => false, 'message' => 'Kata sandi minimal 6 karakter!']);
    }

    $cleanPhone = preg_replace('/\D/', '', $phone);
    if (strlen($cleanPhone) < 10) {
        sendOutput(['status' => false, 'message' => 'Nomor WhatsApp minimal 10 digit!']);
    }
    if (strpos($cleanPhone, '62') === 0) $cleanPhone = '0' . substr($cleanPhone, 2);

    $existing = findUserAccountFile($baseDir, $username, $cleanPhone, $email);
    if ($existing) {
        $acc = json_decode(@file_get_contents($existing), true);
        if ($acc) {
            $accUser  = strtolower(trim($acc['username'] ?? ''));
            $rawWA    = $acc['nomorwa'] ?? $acc['phone'] ?? '';
            $accWA    = preg_replace('/\D/', '', (string)$rawWA);
            if (strpos($accWA, '62') === 0) $accWA = '0' . substr($accWA, 2);
            $accEmail = strtolower(trim($acc['email'] ?? $acc['user']['email'] ?? ''));

            if ($accUser === strtolower($username)) {
                sendOutput(['status' => false, 'message' => 'Username sudah digunakan oleh mitra lain!']);
            }
            if ($accWA === $cleanPhone) {
                sendOutput(['status' => false, 'message' => 'Nomor WhatsApp sudah terdaftar! Silakan login.']);
            }
            if ($accEmail === $email) {
                sendOutput(['status' => false, 'message' => 'Alamat email sudah terdaftar! Silakan login.']);
            }
        }
    }

    // Hapus semua token pending lama milik username/WA/email yang sama agar hanya ada 1 token aktif
    cleanupPendingTokensForIdentity($pendingDir, $username, $cleanPhone, $email);

    $token = bin2hex(random_bytes(32));
    $pendingData = [
        'token'      => $token,
        'username'   => $username,
        'name'       => $username,
        'phone'      => $cleanPhone,
        'nomorwa'    => $cleanPhone,
        'email'      => $email,
        'password'   => password_hash($password, PASSWORD_DEFAULT),
        'created_at' => date('Y-m-d H:i:s'),
        'expires'    => time() + (24 * 3600)
    ];

    file_put_contents($pendingDir . '/' . $token . '.json', json_encode($pendingData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    $baseUrl    = getBaseAppUrl();
    $separator  = (strpos($baseUrl, '?') !== false) ? '&' : '?';
    $verifyLink = $baseUrl . $separator . 'verify_token=' . $token;

    $userName  = htmlspecialchars($username);
    $emailBody = "
    <div style='background:#080d1a;padding:35px 15px;font-family:Segoe UI,Helvetica,Arial,sans-serif;color:#f8fafc;'>
      <div style='max-width:520px;margin:0 auto;background:#111b2e;border-radius:16px;overflow:hidden;box-shadow:0 15px 35px rgba(0,0,0,0.6);border:1px solid rgba(255,255,255,0.1);'>
        <div style='background:linear-gradient(135deg,#dc2626,#2563eb);padding:28px 25px;text-align:center;'>
          <h1 style='color:#ffffff;margin:0;font-size:22px;font-weight:900;letter-spacing:-0.5px;'>dompul</h1>
          <p style='color:rgba(255,255,255,0.9);margin:6px 0 0;font-size:12px;letter-spacing:1px;text-transform:uppercase;font-weight:700;'>Verifikasi Pendaftaran Member H2H</p>
        </div>
        <div style='padding:30px 25px;'>
          <p style='font-size:15px;color:#f8fafc;margin:0 0 12px;'>Halo <b>{$userName}</b>,</p>
          <p style='font-size:13px;color:#94a3b8;line-height:1.6;margin:0 0 25px;'>
            Terima kasih telah mendaftar di Layanan H2H Integration Center dompul. Klik tombol di bawah untuk mengonfirmasi email pendaftaran Anda:
          </p>
          <div style='text-align:center;margin:28px 0;'>
            <a href='{$verifyLink}' style='background:linear-gradient(135deg,#10b981,#059669);color:#ffffff;padding:14px 34px;border-radius:10px;font-weight:800;text-decoration:none;font-size:13px;display:inline-block;box-shadow:0 6px 20px rgba(16,185,129,0.4);letter-spacing:0.5px;'>
              Konfirmasi Email Saya
            </a>
          </div>
          <div style='background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.3);padding:12px 14px;border-radius:8px;font-size:11px;color:#fde047;line-height:1.5;'>
            ⚠️ <b>Penting:</b> Bila email ini tidak ada di folder Utama, pastikan cek folder <b>Spam</b> atau <b>Junk / Promosi</b> di email Anda.
          </div>
        </div>
      </div>
    </div>";

    $sent = sendSmtpEmail($email, $userName, "Verifikasi Email Pendaftaran dompul (Cek Folder Spam)", $emailBody);
    if ($sent) {
        sendOutput([
            'status'  => true,
            'message' => 'Pendaftaran Berhasil! Tautan konfirmasi telah dikirim ke email ' . $email . '. Buka Kotak Masuk atau folder SPAM untuk mengaktifkan akun.'
        ]);
    } else {
        sendOutput(['status' => false, 'message' => 'Gagal mengirim email verifikasi via SMTP server.']);
    }
}

// -------------------------------------------------------------
// 5. KONFIRMASI TAUTAN VERIFIKASI (ANTI-DUPLIKAT + FILE LOCK)
// -------------------------------------------------------------
if ($action === 'register_verification_confirm') {
    $token = trim($input['token'] ?? $_GET['token'] ?? '');
    if (!$token) {
        sendOutput(['status' => false, 'message' => 'Token verifikasi tidak sah atau kosong!']);
    }

    $tokenFile = $pendingDir . '/' . $token . '.json';
    if (!file_exists($tokenFile)) {
        sendOutput(['status' => false, 'message' => 'Tautan verifikasi tidak ditemukan atau sudah pernah digunakan.']);
    }

    // Kunci atomik agar klik ganda / request paralel tidak pernah membuat 2 akun
    $lockFp = @fopen($pendingDir . '/_confirm.lock', 'c+');
    if ($lockFp) @flock($lockFp, LOCK_EX);

    if (!file_exists($tokenFile)) {
        if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
        sendOutput(['status' => false, 'message' => 'Tautan verifikasi sudah pernah digunakan.']);
    }

    $data = json_decode(@file_get_contents($tokenFile), true);
    if (!$data || time() > ($data['expires'] ?? 0)) {
        @unlink($tokenFile);
        if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
        sendOutput(['status' => false, 'message' => 'Tautan verifikasi sudah kedaluwarsa. Silakan minta tautan baru.']);
    }

    if (!empty($data['is_existing'])) {
        $accFile = findUserAccountFile($baseDir, $data['uid'] ?? $data['username'] ?? '', $data['phone'] ?? '', $data['email'] ?? '');
        if ($accFile && file_exists($accFile)) {
            $fp = fopen($accFile, 'c+');
            if ($fp && flock($fp, LOCK_EX)) {
                $acc = json_decode(stream_get_contents($fp) ?: '{}', true);
                if (!isset($acc['user'])) $acc['user'] = [];
                $acc['user']['email_verified'] = true;
                $acc['email_verified']         = true;

                if (!isset($acc['saldo_api2']))  $acc['saldo_api2'] = 0;
                if (!isset($acc['markup_api2'])) $acc['markup_api2'] = 0;

                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($acc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                flock($fp, LOCK_UN);
                fclose($fp);
            }
            @unlink($tokenFile);
            if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
            sendOutput([
                'status'  => true,
                'message' => 'Alamat email berhasil diverifikasi! Akun Anda aktif dan dapat login. Silakan minta verifikasi token ke Admin agar API Key terbit.',
                'data'    => $acc
            ]);
        } else {
            if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
            sendOutput(['status' => false, 'message' => 'Berkas akun user tidak ditemukan di server!']);
        }
    }

    $rawPhone   = $data['phone'] ?? $data['nomorwa'] ?? '';
    $cleanPhone = preg_replace('/\D/', '', (string)$rawPhone);
    if (strpos($cleanPhone, '62') === 0) $cleanPhone = '0' . substr($cleanPhone, 2);
    $cleanEmail = strtolower(trim((string)($data['email'] ?? '')));
    $cleanUser  = strtolower(trim((string)($data['username'] ?? '')));

    // CEK ULANG ANTI-DUPLIKAT: Jika akun sudah terdaftar (misal sempat login Google atau klik tautan lama), TOLAK pembuatan akun baru
    $existingAccount = findUserAccountFile($baseDir, $cleanUser, $cleanPhone, $cleanEmail);
    if ($existingAccount) {
        @unlink($tokenFile);
        cleanupPendingTokensForIdentity($pendingDir, $cleanUser, $cleanPhone, $cleanEmail);
        if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
        sendOutput([
            'status'  => false,
            'message' => 'Akun dengan username, email, atau nomor WhatsApp ini sudah terdaftar! Silakan langsung login.'
        ]);
    }

    $uid        = function_exists('generate_user_uid') ? generate_user_uid() : substr(md5(uniqid()), 0, 15);
    $folderName = preg_replace('/[^a-zA-Z0-9_-]/', '', $cleanUser) . '_' . $uid;
    $userDir    = $baseDir . '/' . $folderName;
    if (!file_exists($userDir)) {
        @mkdir($userDir, 0777, true);
        @chmod($userDir, 0777);
        @mkdir($userDir . '/riwayat', 0777, true);
        @chmod($userDir . '/riwayat', 0777);
    }

    $sessionToken = bin2hex(random_bytes(24));

    $userData = [
        'id'                  => $uid,
        'username'            => $cleanUser,
        'email'               => $cleanEmail,
        'nomorwa'             => $cleanPhone,
        'password'            => $data['password'],
        'role'                => 'user',
        'account_type'        => 'all',
        'allowed_apis'        => ['api1', 'api2', 'api4'],
        'saldo'               => 0,
        'saldo_akrab'         => 0,
        'saldo_api2'          => 0,
        'saldo_ppob'          => 0,
        'markup'              => 0,
        'markup_api1'         => 0,
        'markup_api2'         => 0,
        'markup_api4'         => 0,
        'ip_whitelist'        => '',
        'callback_url'        => '',
        'api_key'             => '',
        'verified'            => false,
        'email_verified'      => true,
        'profile_completed'   => true,
        'session_token'       => $sessionToken,
        'admin_session_token' => '',
        'is_blocked'          => false,
        'status'              => 'pending',
        'created_at'          => date('Y-m-d H:i:s')
    ];

    if (function_exists('write_user_to_dir')) {
        write_user_to_dir($userDir, $userData);
    } else {
        @file_put_contents($userDir . '/user.json', json_encode($userData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
    @unlink($tokenFile);
    cleanupPendingTokensForIdentity($pendingDir, $cleanUser, $cleanPhone, $cleanEmail);

    if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }

    $safeUser = $userData;
    unset($safeUser['password']);

    sendOutput([
        'status'  => true,
        'message' => 'Alamat email berhasil dikonfirmasi! Akun Anda aktif dan dapat login. Silakan minta verifikasi token ke Admin agar API Key transaksi diaktifkan.',
        'data'    => $safeUser
    ]);
}

// -------------------------------------------------------------
// 6. REQUEST RESET KATA SANDI (LUPA SANDI)
// -------------------------------------------------------------
if ($action === 'request_reset') {
    $identifier = trim($input['email'] ?? $input['identifier'] ?? $input['nomorwa'] ?? $input['username'] ?? '');
    if (!$identifier) {
        sendOutput(['status' => false, 'message' => 'Masukkan alamat email, nomor WhatsApp, atau username Anda!']);
    }

    $accFile = findUserAccountFile($baseDir, $identifier);
    if (!$accFile || !file_exists($accFile)) {
        sendOutput(['status' => false, 'message' => 'Akun dengan identitas tersebut tidak ditemukan di sistem!']);
    }

    $acc       = json_decode(@file_get_contents($accFile), true);
    $userEmail = strtolower(trim($acc['email'] ?? $acc['user']['email'] ?? ''));

    if (!$userEmail || !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
        sendOutput(['status' => false, 'message' => 'Akun ini belum memiliki alamat email yang valid. Silakan hubungi admin.']);
    }

    $userDir   = dirname($accFile);
    $token     = bin2hex(random_bytes(32));
    $tokenData = [
        'token'    => $token,
        'email'    => $userEmail,
        'username' => $acc['username'] ?? 'User',
        'uid'      => $acc['id'] ?? $acc['uid'] ?? basename($userDir),
        'expires'  => time() + (20 * 60)
    ];

    file_put_contents($userDir . '/reset_token.json', json_encode($tokenData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    $baseUrl   = getBaseAppUrl();
    $separator = (strpos($baseUrl, '?') !== false) ? '&' : '?';
    $resetLink = $baseUrl . $separator . 'reset_token=' . $token;

    $userName  = htmlspecialchars($acc['username'] ?? 'Mitra H2H');
    $emailBody = "
    <div style='background:#080d1a;padding:35px 15px;font-family:Segoe UI,Helvetica,Arial,sans-serif;color:#f8fafc;'>
      <div style='max-width:520px;margin:0 auto;background:#111b2e;border-radius:16px;overflow:hidden;box-shadow:0 15px 35px rgba(0,0,0,0.6);border:1px solid rgba(255,255,255,0.1);'>
        <div style='background:linear-gradient(135deg,#dc2626,#ef4444);padding:28px 25px;text-align:center;'>
          <h1 style='color:#ffffff;margin:0;font-size:22px;font-weight:900;letter-spacing:-0.5px;'>dompul</h1>
          <p style='color:rgba(255,255,255,0.9);margin:6px 0 0;font-size:12px;letter-spacing:1px;text-transform:uppercase;font-weight:700;'>Permintaan Reset Kata Sandi</p>
        </div>
        <div style='padding:30px 25px;'>
          <p style='font-size:15px;color:#f8fafc;margin:0 0 12px;'>Halo <b>{$userName}</b>,</p>
          <p style='font-size:13px;color:#94a3b8;line-height:1.6;margin:0 0 25px;'>
            Kami menerima permintaan untuk mereset kata sandi akun H2H Anda. Klik tautan di bawah ini untuk membuat sandi baru:
          </p>
          <div style='text-align:center;margin:28px 0;'>
            <a href='{$resetLink}' style='background:linear-gradient(135deg,#ef4444,#dc2626);color:#ffffff;padding:14px 34px;border-radius:10px;font-weight:800;text-decoration:none;font-size:13px;display:inline-block;box-shadow:0 6px 20px rgba(239,68,68,0.4);letter-spacing:0.5px;'>
              Setel Ulang Kata Sandi
            </a>
          </div>
          <div style='background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.3);padding:12px 14px;border-radius:8px;font-size:11px;color:#fde047;line-height:1.5;'>
            ⚠️ Tautan ini hanya berlaku selama 20 menit. Jika tidak berada di Inbox, mohon periksa folder <b>Spam</b> atau <b>Promosi</b> di email Anda.
          </div>
        </div>
      </div>
    </div>";

    $sent = sendSmtpEmail($userEmail, $userName, "Tautan Reset Sandi dompul (Cek Folder Spam)", $emailBody);
    if ($sent) {
        $parts       = explode('@', $userEmail);
        $maskedEmail = substr($parts[0], 0, 2) . '***@' . ($parts[1] ?? 'email.com');
        sendOutput([
            'status'  => true,
            'message' => 'Tautan reset kata sandi telah dikirim ke ' . $maskedEmail . '. Silakan periksa Kotak Masuk atau folder Spam.'
        ]);
    } else {
        sendOutput(['status' => false, 'message' => 'Gagal mengirim email reset sandi via SMTP server.']);
    }
}

// -------------------------------------------------------------
// 7. SET KATA SANDI BARU
// -------------------------------------------------------------
if ($action === 'set_new_password') {
    $token           = trim($input['token'] ?? '');
    $newPassword     = trim($input['password'] ?? '');
    $confirmPassword = trim($input['confirmPassword'] ?? $input['confirm_password'] ?? '');

    if (!$token) {
        sendOutput(['status' => false, 'message' => 'Token reset kata sandi tidak sah atau kosong!']);
    }
    if (!$newPassword || strlen($newPassword) < 6) {
        sendOutput(['status' => false, 'message' => 'Kata sandi minimal 6 karakter!']);
    }
    if ($confirmPassword && $newPassword !== $confirmPassword) {
        sendOutput(['status' => false, 'message' => 'Konfirmasi kata sandi baru tidak cocok!']);
    }

    $tokenFiles     = (array)glob($baseDir . '/*/reset_token.json');
    $matchedUserDir = null;

    foreach ($tokenFiles as $tf) {
        if (!file_exists($tf)) continue;
        $tData = json_decode(@file_get_contents($tf), true);
        if ($tData && isset($tData['token']) && $tData['token'] === $token) {
            if (time() > ($tData['expires'] ?? 0)) {
                @unlink($tf);
                sendOutput(['status' => false, 'message' => 'Tautan reset sandi sudah kedaluwarsa. Silakan minta tautan baru.']);
            }
            $matchedUserDir = dirname($tf);
            break;
        }
    }

    if (!$matchedUserDir) {
        sendOutput(['status' => false, 'message' => 'Token reset sandi tidak valid atau sudah pernah digunakan.']);
    }

    $accFile = file_exists($matchedUserDir . '/user.json') ? ($matchedUserDir . '/user.json') : ($matchedUserDir . '/akun.json');
    if (!$accFile || !file_exists($accFile)) {
        sendOutput(['status' => false, 'message' => 'Berkas akun user tidak ditemukan di server.']);
    }

    $fp = fopen($accFile, 'c+');
    if ($fp && flock($fp, LOCK_EX)) {
        $acc             = json_decode(stream_get_contents($fp) ?: '{}', true);
        $acc['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($acc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        flock($fp, LOCK_UN);
        fclose($fp);
    } elseif ($fp) {
        fclose($fp);
    }

    @unlink($matchedUserDir . '/reset_token.json');
    sendOutput(['status' => true, 'message' => 'Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.']);
}

// Default response jika action tidak cocok
sendOutput(['status' => false, 'message' => 'Aksi (' . htmlspecialchars($action) . ') tidak dikenali oleh backend resetpass.php.']);
