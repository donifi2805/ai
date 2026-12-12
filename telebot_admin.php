<?php
// api/telebot_admin.php - Dedicated Telegram Bot Management & Downline Controller API v5.0 (Super Admin Multi-Tenant & TELEadmin Edition)
// Menangani konfigurasi bot mitra, kontrol multi-tenant Super Admin (TELEadmin), token bot tunggal, multi-metode topup,
// tiering biaya admin, kelola saldo downline atomik, riwayat transaksi lengkap, cetak/resend struk, mass-sync pending,
// dan pemutusan/penyambungan webhook bot mitra mana pun langsung oleh Admin.
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY, X-Client-Secure, X-Session-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ========================================================================
// 0. FATAL ERROR CATCHER & HELPER SAFE JSON RESPONSE
// ========================================================================
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'status'  => false,
            'message' => 'PHP Fatal Error: ' . $error['message'] . ' di baris ' . $error['line']
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
});

function safe_json_response($data, $httpCode = 200) {
    if (!headers_sent()) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $encoded = json_encode($data, $flags);
    if ($encoded === false) {
        $encoded = json_encode([
            'status'  => false,
            'message' => 'JSON Encoding Error: ' . json_last_error_msg()
        ]);
    }
    echo $encoded;
    exit;
}

// Helper Deteksi URL Dinamis Host & Subfolder
function get_telebot_base_url() {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
               (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
               (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    $protocol = $isHttps ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'dt17.store';
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    $baseDir = preg_replace('#/api$#i', '', $scriptDir);
    return $protocol . $host . ($baseDir ? $baseDir : '');
}

function get_telebot_gateway_url($uid) {
    $base = get_telebot_base_url();
    return $base . "/api/telebot_gateway.php?uid=" . urlencode((string)$uid);
}

// ========================================================================
// 1. PEMUATAN MODUL CORE & DEKRIPTOR MANDIRI (AES-256-CBC)
// ========================================================================
if (file_exists(__DIR__ . '/sysdatabase/auth_helper.php')) {
    require_once __DIR__ . '/sysdatabase/auth_helper.php';
}

if (file_exists(__DIR__ . '/telebot_topup.php')) {
    require_once __DIR__ . '/telebot_topup.php';
}

// Helper Otorisasi Admin jika fungsi eksternal belum ada
if (!function_exists('check_admin_session_auth')) {
    function check_admin_session_auth($sessionToken) {
        if (empty($sessionToken)) return null;
        if (function_exists('get_users_data')) {
            $users = get_users_data();
            if (is_array($users)) {
                foreach ($users as $u) {
                    $admTok = $u['admin_session_token'] ?? '';
                    $usrTok = $u['session_token'] ?? '';
                    if ((($admTok && $admTok === $sessionToken) || ($usrTok && $usrTok === $sessionToken)) && ($u['role'] ?? '') === 'admin') {
                        return $u;
                    }
                }
            }
        }
        return null;
    }
}

// Fungsi Dekripsi Mandiri Frontend Payload (Kebal Kegagalan Modul Luar)
function dt17_standalone_unwrap(&$input) {
    if (!is_array($input) || empty($input['_sec']) || empty($input['_iv'])) {
        return false;
    }
    $secret = "dt17_sec_vault_2026_9948291048123";
    $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
    $sid = (string)($input['_sid'] ?? ($headers['X-SESSION-TOKEN'] ?? ($_GET['session_token'] ?? '')));

    $material = !empty($sid) ? ($secret . ':' . $sid) : $secret;
    $key = hash('sha256', $material, true);
    $iv = @base64_decode($input['_iv']);
    $cipher = @base64_decode($input['_sec']);

    $decrypted = @openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($decrypted === false && !empty($sid)) {
        $keyMaster = hash('sha256', $secret, true);
        $decrypted = @openssl_decrypt($cipher, 'AES-256-CBC', $keyMaster, OPENSSL_RAW_DATA, $iv);
    }

    if ($decrypted !== false) {
        $json = json_decode($decrypted, true);
        if (is_array($json)) {
            $input = array_merge($input, $json);
            return true;
        }
    }
    return false;
}

// Parser Input Universal (JSON Body, POST Form & URL GET)
$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;
$input   = array_merge($_GET, $input);

// Dekripsi Otomatis (Membuka payload _sec & _iv dari frontend)
dt17_standalone_unwrap($input);
if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers      = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
$sessionToken = trim((string)($headers['X-SESSION-TOKEN'] ?? ($input['session_token'] ?? ($_GET['session_token'] ?? ''))));
$apiKey       = trim((string)($headers['X-API-KEY'] ?? ($input['api_key'] ?? ($_GET['api_key'] ?? ''))));
$action       = strtolower(trim((string)($input['action'] ?? ($_GET['action'] ?? 'get_config'))));

// ========================================================================
// 2. VALIDASI SESI PENGGUNA & MULTI-TENANT TARGET RESOLVER (TELEadmin)
// ========================================================================
$currentUser = null;

if (!empty($sessionToken)) {
    if (function_exists('find_user_by_session_token')) {
        $currentUser = find_user_by_session_token($sessionToken);
    } elseif (function_exists('get_user_by_session')) {
        $currentUser = get_user_by_session($sessionToken);
    } elseif (function_exists('get_users_data')) {
        $allUsers = get_users_data();
        if (is_array($allUsers)) {
            foreach ($allUsers as $u) {
                $sTok   = $u['session_token'] ?? '';
                $admTok = $u['admin_session_token'] ?? '';
                if (($sTok && $sTok === $sessionToken) || ($admTok && $admTok === $sessionToken)) {
                    $currentUser = $u;
                    break;
                }
            }
        }
    }
}

if (!$currentUser && !empty($apiKey)) {
    if (function_exists('validate_api_key')) {
        $currentUser = validate_api_key($apiKey);
    }
}

if (!$currentUser) {
    safe_json_response(['status' => false, 'message' => 'Sesi tidak valid atau telah kedaluwarsa. Silakan login kembali!'], 401);
}

$userRole = strtolower(trim((string)($currentUser['role'] ?? 'reseller')));
$isAdmin = ($userRole === 'admin') || (check_admin_session_auth($sessionToken) !== null);
$isSeller = ($userRole === 'seller' || $userRole === 'vip');

// Cegah akses jika user non-admin diblokir
if (!$isAdmin && (!empty($currentUser['is_blocked']) || ($currentUser['status'] ?? '') === 'blocked')) {
    safe_json_response(['status' => false, 'message' => 'Akun Anda sedang ditangguhkan.'], 403);
}

// Validasi Status Unlock Bot Telegram: Admin dan Seller VIP otomatis UNLOCKED
$isTelebotUnlocked = !empty($currentUser['telebot_unlocked']) || $isAdmin || $isSeller;

// Gatekeeper Sisi Server: Cegah akses aksi jika fitur masih terkunci bagi user biasa
if (!$isTelebotUnlocked && !in_array($action, ['get_config', 'status'], true)) {
    safe_json_response([
        'status'     => false,
        'is_locked'  => true,
        'message'    => 'Fitur Bot Telegram masih terkunci. Silakan lakukan upgrade akun sebesar Rp 288.000 untuk mengaktifkan sistem ini!'
    ], 403);
}

// RESOLVER TARGET USER DIRECTORY (MULTI-TENANT UNTUK TELEadmin SUPER ADMIN)
$targetUserId  = trim((string)($input['target_user_id'] ?? ($input['target_uid'] ?? ($_GET['target_user_id'] ?? ''))));
$effectiveUser = $currentUser;

if ($isAdmin && !empty($targetUserId)) {
    $tDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($targetUserId) : null;
    if (!$tDir && function_exists('resolve_user_dir_by_username')) {
        $tDir = resolve_user_dir_by_username($targetUserId);
    }
    if ($tDir && is_dir($tDir)) {
        $userDir = $tDir;
        if (function_exists('read_user_from_dir')) {
            $tUser = read_user_from_dir($tDir);
            if ($tUser && is_array($tUser)) {
                $effectiveUser = $tUser;
            }
        }
    } else {
        safe_json_response(['status' => false, 'message' => "Direktori akun mitra target [{$targetUserId}] tidak ditemukan!"], 404);
    }
} else {
    $userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($currentUser['id']) : null;
    if (!$userDir || !is_dir($userDir)) {
        $fallbackDir = __DIR__ . '/sysdatabase/users/' . ($currentUser['id'] ?? $currentUser['username']);
        if (!is_dir($fallbackDir)) @mkdir($fallbackDir, 0755, true);
        $userDir = $fallbackDir;
    }
}

// Inisialisasi Silo Direktori Bot Pengguna Target
$botDir = $userDir . '/bot';
if (!is_dir($botDir)) @mkdir($botDir, 0755, true);
$downlineDir = $botDir . '/downlines';
if (!is_dir($downlineDir)) @mkdir($downlineDir, 0755, true);
$historyDir = $botDir . '/riwayat';
if (!is_dir($historyDir)) @mkdir($historyDir, 0755, true);
$topupsDir = $botDir . '/topups';
if (!is_dir($topupsDir)) @mkdir($topupsDir, 0755, true);
$locksDir = $botDir . '/locks';
if (!is_dir($locksDir)) @mkdir($locksDir, 0755, true);

$botConfigFile = $botDir . '/config.json';
function load_bot_config($file) {
    if (!file_exists($file)) return [];
    $data = json_decode(@file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function save_bot_config($file, $data) {
    $data['updated_at'] = date('Y-m-d H:i:s');
    $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    return @file_put_contents($file, json_encode($data, $flags), LOCK_EX);
}

// Helper cURL ke API Telegram Kebal Error & Timeout
function callTelegramBotApi($method, $payload, $token) {
    if (empty($token)) return ['ok' => false, 'description' => 'Token kosong'];
    $ch = curl_init("https://api.telegram.org/bot{$token}/{$method}");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT        => 15
    ]);
    $res = curl_exec($ch);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($res === false || empty($res)) {
        return ['ok' => false, 'description' => 'cURL Error: ' . ($curlErr ?: 'Tidak ada respon dari server Telegram')];
    }
    $decoded = json_decode($res, true);
    return is_array($decoded) ? $decoded : ['ok' => false, 'description' => 'Format respon Telegram tidak valid'];
}

// Helper Tombol Berwarna Resmi (Bot API 9.4+)
function make_admin_btn($text, $callbackData, $style = 'primary') {
    $btn = [
        'text'          => $text,
        'callback_data' => $callbackData
    ];
    if (in_array($style, ['primary', 'success', 'danger'], true)) {
        $btn['style'] = $style;
    }
    return $btn;
}

// Helper Mutasi Saldo Downline Atomik
if (!function_exists('deduct_downline_balance')) {
    function deduct_downline_balance($downlineDir, $teleId, $amount) {
        $amount = (int)$amount;
        if ($amount <= 0) return true;
        $file = $downlineDir . '/' . preg_replace('/\D/', '', (string)$teleId) . '.json';
        $fp = @fopen($file, 'c+');
        if (!$fp) return false;
        $success = false;
        $remaining = 0;
        if (@flock($fp, LOCK_EX)) {
            $content = @stream_get_contents($fp);
            $d = json_decode($content, true) ?: [];
            $cur = (int)($d['saldo'] ?? 0);
            if ($cur >= $amount) {
                $remaining = $cur - $amount;
                $d['saldo'] = $remaining;
                $d['updated_at'] = date('Y-m-d H:i:s');
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                fflush($fp);
                $success = true;
            }
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
        return $success ? $remaining : false;
    }
}

if (!function_exists('add_downline_balance')) {
    function add_downline_balance($downlineDir, $teleId, $amount) {
        $amount = (int)$amount;
        if ($amount <= 0) return 0;
        $file = $downlineDir . '/' . preg_replace('/\D/', '', (string)$teleId) . '.json';
        $fp = @fopen($file, 'c+');
        if (!$fp) return 0;
        $newSaldo = 0;
        if (@flock($fp, LOCK_EX)) {
            $content = @stream_get_contents($fp);
            $d = json_decode($content, true) ?: [];
            $cur = (int)($d['saldo'] ?? 0);
            $newSaldo = $cur + $amount;
            $d['saldo'] = $newSaldo;
            $d['updated_at'] = date('Y-m-d H:i:s');
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
        return $newSaldo;
    }
}

// Ambil izin server aktif milik Upline Target
$ownerAllowedApis = function_exists('get_user_allowed_apis') ? get_user_allowed_apis($effectiveUser) : ($effectiveUser['allowed_apis'] ?? ['api1']);

// ========================================================================
// 3. ROUTER AKSI KONTROL BOT & MANAJEMEN DOWNLINE
// ========================================================================
switch ($action) {

    // --------------------------------------------------------------------
    // AKSI 0: SUPER ADMIN - AMBIL SEMUA BOT SELURUH USER (MENU TELEadmin)
    // --------------------------------------------------------------------
    case 'admin_get_all_bots':
        if (!$isAdmin) {
            safe_json_response(['status' => false, 'message' => 'Akses ditolak: Khusus Super Admin!'], 403);
        }

        $allUsers = function_exists('get_users_data') ? get_users_data() : [];
        $botsList = [];
        $totalBotsConfigured = 0;
        $totalBotsActive = 0;
        $totalDownlinesGlobal = 0;
        $totalDownlineSaldoGlobal = 0;
        $totalPendingTopupsGlobal = 0;
        $totalTrxGlobal = 0;

        foreach ($allUsers as $u) {
            $uId = $u['id'] ?? '';
            $uName = $u['username'] ?? '';
            if (empty($uId)) continue;

            $uDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($uId) : null;
            if (!$uDir && function_exists('resolve_user_dir_by_username')) {
                $uDir = resolve_user_dir_by_username($uName);
            }
            if (!$uDir || !is_dir($uDir)) continue;

            $uBotDir = $uDir . '/bot';
            $uCfgFile = $uBotDir . '/config.json';
            $bCfg = file_exists($uCfgFile) ? json_decode(@file_get_contents($uCfgFile), true) : [];
            if (!is_array($bCfg)) $bCfg = [];

            $hasBotToken = !empty($bCfg['bot_token']);
            $hasWebhook  = !empty($bCfg['webhook_url']);
            $isBotActive = isset($bCfg['is_active']) ? (bool)$bCfg['is_active'] : true;

            if ($hasBotToken) {
                $totalBotsConfigured++;
                if ($isBotActive) $totalBotsActive++;
            }

            // Hitung downline dan akumulasi saldo
            $dlFiles = glob($uBotDir . '/downlines/*.json');
            $dlCount = is_array($dlFiles) ? count($dlFiles) : 0;
            $dlTotalSaldo = 0;
            if (is_array($dlFiles)) {
                foreach ($dlFiles as $df) {
                    $rawDf = @file_get_contents($df);
                    if ($rawDf) {
                        $dObj = json_decode($rawDf, true);
                        if (is_array($dObj)) {
                            $dlTotalSaldo += (int)($dObj['saldo'] ?? 0);
                        }
                    }
                }
            }
            $totalDownlinesGlobal += $dlCount;
            $totalDownlineSaldoGlobal += $dlTotalSaldo;

            // Hitung permohonan topup pending
            $tpFiles = glob($uBotDir . '/topups/*.json');
            $pendingTpCount = 0;
            if (is_array($tpFiles)) {
                foreach ($tpFiles as $tpf) {
                    $rawTpf = @file_get_contents($tpf);
                    if ($rawTpf) {
                        $tpObj = json_decode($rawTpf, true);
                        if (is_array($tpObj) && strtoupper(trim((string)($tpObj['status'] ?? ''))) === 'PENDING') {
                            $pendingTpCount++;
                        }
                    }
                }
            }
            $totalPendingTopupsGlobal += $pendingTpCount;

            // Hitung transaksi
            $trxFiles = glob($uBotDir . '/riwayat/*.json');
            $trxCount = is_array($trxFiles) ? count($trxFiles) : 0;
            $totalTrxGlobal += $trxCount;

            $uRole = strtolower(trim((string)($u['role'] ?? 'user')));
            $botsList[] = [
                'user_id'              => $uId,
                'username'             => $uName,
                'nomorwa'              => $u['nomorwa'] ?? '-',
                'email'                => $u['email'] ?? '-',
                'role'                 => $uRole,
                'telebot_unlocked'     => !empty($u['telebot_unlocked']) || $uRole === 'admin' || $uRole === 'seller' || $uRole === 'vip',
                'bot_title'            => $bCfg['bot_title'] ?? ($uName . ' Store'),
                'bot_token'            => $bCfg['bot_token'] ?? '',
                'bot_name'             => $bCfg['bot_name'] ?? '',
                'bot_username'         => $bCfg['bot_username'] ?? '',
                'markup'               => (int)($bCfg['markup'] ?? 0),
                'is_active'            => $isBotActive,
                'has_token'            => $hasBotToken,
                'has_webhook'          => $hasWebhook,
                'webhook_url'          => $bCfg['webhook_url'] ?? '',
                'webhook_linked_at'    => $bCfg['webhook_linked_at'] ?? '-',
                'downlines_count'      => $dlCount,
                'downlines_saldo'      => $dlTotalSaldo,
                'pending_topups_count' => $pendingTpCount,
                'trx_count'            => $trxCount,
                'updated_at'           => $bCfg['updated_at'] ?? '-'
            ];
        }

        // Urutkan: Bot yang memiliki token dan downline paling aktif di atas
        usort($botsList, function($a, $b) {
            if ($a['has_token'] !== $b['has_token']) {
                return $b['has_token'] ? 1 : -1;
            }
            if ($a['downlines_count'] !== $b['downlines_count']) {
                return $b['downlines_count'] - $a['downlines_count'];
            }
            return strcmp($a['username'], $b['username']);
        });

        safe_json_response([
            'status' => true,
            'summary' => [
                'total_users'                 => count($allUsers),
                'total_bots_configured'       => $totalBotsConfigured,
                'total_bots_active'           => $totalBotsActive,
                'total_downlines_global'      => $totalDownlinesGlobal,
                'total_downline_saldo_global' => $totalDownlineSaldoGlobal,
                'total_pending_topups_global' => $totalPendingTopupsGlobal,
                'total_trx_global'            => $totalTrxGlobal
            ],
            'data' => $botsList
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 0.1: SUPER ADMIN - TOGGLE AKTIF/NONAKTIF BOT MITRA
    // --------------------------------------------------------------------
    case 'admin_toggle_bot_active':
        if (!$isAdmin) {
            safe_json_response(['status' => false, 'message' => 'Akses ditolak: Khusus Super Admin!'], 403);
        }
        $cfg = load_bot_config($botConfigFile);
        $newState = isset($input['is_active']) ? (bool)$input['is_active'] : !($cfg['is_active'] ?? true);
        $cfg['is_active'] = $newState;
        save_bot_config($botConfigFile, $cfg);
        safe_json_response([
            'status'    => true,
            'is_active' => $newState,
            'message'   => $newState ? "Bot Telegram mitra [{$effectiveUser['username']}] berhasil diaktifkan!" : "Bot Telegram mitra [{$effectiveUser['username']}] berhasil dinonaktifkan sementara."
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 0.2: SUPER ADMIN - BUKA / KUNCI STATUS VIP BOT MITRA
    // --------------------------------------------------------------------
    case 'admin_toggle_telebot_unlocked':
        if (!$isAdmin) {
            safe_json_response(['status' => false, 'message' => 'Akses ditolak: Khusus Super Admin!'], 403);
        }
        $newUnlockState = isset($input['telebot_unlocked']) ? (bool)$input['telebot_unlocked'] : !($effectiveUser['telebot_unlocked'] ?? false);
        $effectiveUser['telebot_unlocked'] = $newUnlockState;
        if (function_exists('write_user_to_dir')) {
            write_user_to_dir($userDir, $effectiveUser);
        }
        safe_json_response([
            'status'           => true,
            'telebot_unlocked' => $newUnlockState,
            'message'          => $newUnlockState ? "Fitur Bot Telegram mitra [{$effectiveUser['username']}] berhasil dibuka (Unlocked)!" : "Fitur Bot Telegram mitra [{$effectiveUser['username']}] berhasil dikunci."
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 1: AMBIL KONFIGURASI BOT, STATUS KONEKSI & PENGATURAN TOPUP
    // --------------------------------------------------------------------
    case 'get_config':
        $cfg = load_bot_config($botConfigFile);
        $token = trim((string)($cfg['bot_token'] ?? ''));
        $defaultTitle = htmlspecialchars($effectiveUser['username'] ?? 'Admin') . ' Store';
        
        $liveInfo = null;
        if (!empty($token)) {
            $me = callTelegramBotApi('getMe', [], $token);
            $wh = callTelegramBotApi('getWebhookInfo', [], $token);
            if ($me && !empty($me['ok'])) {
                $liveInfo = [
                    'bot_id'       => $me['result']['id'] ?? '',
                    'bot_name'     => $me['result']['first_name'] ?? '',
                    'bot_username' => '@' . ($me['result']['username'] ?? ''),
                    'webhook_url'  => $wh['result']['url'] ?? '',
                    'has_webhook'  => !empty($wh['result']['url']),
                    'pending_upd'  => $wh['result']['pending_update_count'] ?? 0,
                    'last_error'   => $wh['result']['last_error_message'] ?? null
                ];
            }
        }

        $downlineFiles = glob($downlineDir . '/*.json');
        $totalDownline = is_array($downlineFiles) ? count($downlineFiles) : 0;

        $topupCfg = $cfg['topup_settings'] ?? [];
        $defaultMethods = [
            [
                'id'             => 'm_qris',
                'type'           => 'qris',
                'name'           => 'QRIS Dinamis Otomatis',
                'account_number' => $topupCfg['qris_static'] ?? '',
                'account_name'   => $topupCfg['atas_nama'] ?? $defaultTitle,
                'is_active'      => !empty($topupCfg['qris_enabled'] ?? true)
            ],
            [
                'id'             => 'm_bank',
                'type'           => 'bank',
                'name'           => $topupCfg['bank_name'] ?? 'Bank BCA',
                'account_number' => $topupCfg['rekening'] ?? '',
                'account_name'   => $topupCfg['atas_nama'] ?? $defaultTitle,
                'is_active'      => !empty($topupCfg['bank_enabled'] ?? true)
            ]
        ];

        $defaultTiers = [
            ['min' => 0, 'max' => 100000, 'fee' => 1000],
            ['min' => 100001, 'max' => 1000000, 'fee' => 3000]
        ];

        // Token upline otomatis disatukan dengan bot_token toko utama
        $cleanTopupConfig = [
            'min_topup'        => max(1000, (int)($topupCfg['min_topup'] ?? 10000)),
            'upline_chat_id'   => trim((string)($topupCfg['upline_chat_id'] ?? '')),
            'upline_bot_token' => $token,
            'methods'          => (isset($topupCfg['methods']) && is_array($topupCfg['methods']) && !empty($topupCfg['methods'])) ? $topupCfg['methods'] : $defaultMethods,
            'admin_fee_tiers'  => (isset($topupCfg['admin_fee_tiers']) && is_array($topupCfg['admin_fee_tiers'])) ? $topupCfg['admin_fee_tiers'] : $defaultTiers,
            'bank_name'        => $topupCfg['bank_name'] ?? 'Bank BCA',
            'rekening'         => $topupCfg['rekening'] ?? '',
            'atas_nama'        => $topupCfg['atas_nama'] ?? $defaultTitle,
            'qris_static'      => $topupCfg['qris_static'] ?? '',
            'qris_enabled'     => isset($topupCfg['qris_enabled']) ? (bool)$topupCfg['qris_enabled'] : true,
            'bank_enabled'     => isset($topupCfg['bank_enabled']) ? (bool)$topupCfg['bank_enabled'] : true
        ];

        $effRole = strtolower(trim((string)($effectiveUser['role'] ?? 'reseller')));
        $targetUnlocked = !empty($effectiveUser['telebot_unlocked']) || ($effRole === 'admin') || ($effRole === 'seller') || ($effRole === 'vip');

        safe_json_response([
            'status' => true,
            'data'   => [
                'target_user_id'   => $effectiveUser['id'] ?? '',
                'target_username'  => $effectiveUser['username'] ?? '',
                'bot_title'        => trim((string)($cfg['bot_title'] ?? '')) ?: $defaultTitle,
                'bot_token'        => $token,
                'bot_name'         => $cfg['bot_name'] ?? ($liveInfo['bot_name'] ?? ''),
                'bot_username'     => $cfg['bot_username'] ?? ($liveInfo['bot_username'] ?? ''),
                'markup'           => max(0, (int)($cfg['markup'] ?? 0)),
                'is_active'        => isset($cfg['is_active']) ? (bool)$cfg['is_active'] : true,
                'bank_info'        => $cfg['bank_info'] ?? '',
                'topup_settings'   => $cleanTopupConfig,
                'webhook_url'      => $cfg['webhook_url'] ?? ($liveInfo['webhook_url'] ?? ''),
                'allowed_apis'     => $ownerAllowedApis,
                'total_downline'   => $totalDownline,
                'telebot_unlocked' => $targetUnlocked,
                'is_locked'        => !$targetUnlocked && !$isAdmin,
                'upgrade_price'    => 288000,
                'live_telegram'    => $liveInfo
            ]
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 2: SIMPAN KONFIGURASI BOT (SATU BOT TOKEN TUNGGAL)
    // --------------------------------------------------------------------
    case 'save_config':
        $newToken = trim((string)($input['bot_token'] ?? ''));
        $botTitle = trim((string)($input['bot_title'] ?? ''));
        $markup   = max(0, (int)($input['markup'] ?? 0));
        $isActive = isset($input['is_active']) ? (bool)$input['is_active'] : true;
        $bankInfo = trim((string)($input['bank_info'] ?? ''));

        if (empty($newToken)) {
            safe_json_response(['status' => false, 'message' => 'Token Bot Telegram toko wajib diisi!']);
        }

        if (empty($botTitle)) {
            $botTitle = htmlspecialchars($effectiveUser['username'] ?? 'Admin') . ' Store';
        }

        // 1. Validasi Token Bot ke Server Telegram (getMe)
        $meRes = callTelegramBotApi('getMe', [], $newToken);
        if (!$meRes || empty($meRes['ok'])) {
            $desc = $meRes['description'] ?? 'Periksa kembali token dari @BotFather.';
            safe_json_response([
                'status'  => false,
                'message' => 'Token Bot Toko tidak valid! Telegram menolak token tersebut: ' . $desc
            ]);
        }

        $botMe = $meRes['result'];
        $botName = $botMe['first_name'] ?? 'Bot';
        $botUsername = '@' . ($botMe['username'] ?? '');

        // 2. Format Webhook URL Utama untuk Target User Terkait
        $targetWebhookUrl = get_telebot_gateway_url($effectiveUser['id']);

        // 3. Eksekusi setWebhook ke Server Telegram
        $secretKey = md5($effectiveUser['id'] . ':' . $newToken);
        $whRes = callTelegramBotApi('setWebhook', [
            'url'                  => $targetWebhookUrl,
            'max_connections'      => 40,
            'drop_pending_updates' => false,
            'secret_token'         => $secretKey
        ], $newToken);

        if (!$whRes || empty($whRes['ok'])) {
            $desc = $whRes['description'] ?? 'Koneksi API Telegram gagal.';
            safe_json_response([
                'status'  => false,
                'message' => 'Gagal mengaitkan webhook ke Telegram: ' . $desc
            ]);
        }

        // 4. Parser Pengaturan Topup & Multi-Metode Dinamis
        $rawTopup = $input['topup_settings'] ?? [];
        $rawMethods = is_array($rawTopup['methods'] ?? null) ? $rawTopup['methods'] : [];
        $cleanMethods = [];
        foreach ($rawMethods as $idx => $m) {
            if (!is_array($m)) continue;
            $cleanMethods[] = [
                'id'             => trim((string)($m['id'] ?? ('m_' . ($idx + 1)))),
                'type'           => in_array(strtolower(trim((string)($m['type'] ?? ''))), ['qris', 'bank', 'ewallet'], true) ? strtolower(trim($m['type'])) : 'bank',
                'name'           => trim((string)($m['name'] ?? 'Metode Pembayaran')),
                'account_number' => trim((string)($m['account_number'] ?? $m['rekening'] ?? '')),
                'account_name'   => trim((string)($m['account_name'] ?? $m['atas_nama'] ?? $botTitle)),
                'is_active'      => isset($m['is_active']) ? (bool)$m['is_active'] : true
            ];
        }

        $rawTiers = is_array($rawTopup['admin_fee_tiers'] ?? null) ? $rawTopup['admin_fee_tiers'] : [];
        $cleanTiers = [];
        foreach ($rawTiers as $tr) {
            if (!is_array($tr)) continue;
            $cleanTiers[] = [
                'min' => max(0, (int)($tr['min'] ?? 0)),
                'max' => max(0, (int)($tr['max'] ?? 0)),
                'fee' => max(0, (int)($tr['fee'] ?? 0))
            ];
        }

        // PENYATUAN TOKEN: upline_bot_token otomatis disatukan dengan $newToken
        $cleanTopup = [
            'min_topup'        => max(1000, (int)($rawTopup['min_topup'] ?? 10000)),
            'upline_chat_id'   => trim((string)($rawTopup['upline_chat_id'] ?? '')),
            'upline_bot_token' => $newToken,
            'methods'          => $cleanMethods,
            'admin_fee_tiers'  => $cleanTiers,
            'bank_name'        => trim((string)($rawTopup['bank_name'] ?? ($cleanMethods[0]['name'] ?? 'Bank BCA'))),
            'rekening'         => trim((string)($rawTopup['rekening'] ?? ($cleanMethods[0]['account_number'] ?? ''))),
            'atas_nama'        => trim((string)($rawTopup['atas_nama'] ?? ($cleanMethods[0]['account_name'] ?? $botTitle))),
            'qris_static'      => trim((string)($rawTopup['qris_static'] ?? '')),
            'qris_enabled'     => isset($rawTopup['qris_enabled']) ? (bool)$rawTopup['qris_enabled'] : true,
            'bank_enabled'     => isset($rawTopup['bank_enabled']) ? (bool)$rawTopup['bank_enabled'] : true
        ];

        // 5. Simpan ke Silo Pengguna
        $savedConfig = [
            'bot_title'          => $botTitle,
            'bot_token'          => $newToken,
            'bot_id'             => $botMe['id'] ?? '',
            'bot_name'           => $botName,
            'bot_username'       => $botUsername,
            'markup'             => $markup,
            'is_active'          => $isActive,
            'bank_info'          => $bankInfo,
            'topup_settings'     => $cleanTopup,
            'webhook_url'        => $targetWebhookUrl,
            'secret_token'       => $secretKey,
            'webhook_linked_at'  => date('Y-m-d H:i:s')
        ];
        save_bot_config($botConfigFile, $savedConfig);

        // Jika user adalah seller atau admin, pastikan status telebot_unlocked konsisten
        if ($isSeller || $isAdmin || !empty($input['unlock_bot'])) {
            $effectiveUser['telebot_unlocked'] = true;
            if (function_exists('write_user_to_dir')) {
                write_user_to_dir($userDir, $effectiveUser);
            }
        }

        safe_json_response([
            'status'  => true,
            'message' => "Konfigurasi Bot Telegram & Webhook HTTPS berhasil disimpan dan terkoneksi!",
            'data'    => $savedConfig
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 3: PUTUSKAN KONEKSI WEBHOOK TELEGRAM
    // --------------------------------------------------------------------
    case 'delete_webhook':
        $cfg = load_bot_config($botConfigFile);
        $token = trim((string)($cfg['bot_token'] ?? ''));

        if (!empty($token)) {
            callTelegramBotApi('deleteWebhook', ['drop_pending_updates' => false], $token);
        }

        $cfg['webhook_url'] = '';
        save_bot_config($botConfigFile, $cfg);

        safe_json_response([
            'status'  => true,
            'message' => 'Kaitan Webhook Bot Telegram berhasil diputuskan.'
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 4: DAFTAR MEMBER DOWNLINE BOT TELEGRAM DENGAN DATA MARKUP PRIBADI
    // --------------------------------------------------------------------
    case 'list_downlines':
        $files = glob($downlineDir . '/*.json');
        $downlines = [];

        $cfg = load_bot_config($botConfigFile);
        $globalMarkup = max(0, (int)($cfg['markup'] ?? 0));

        if (is_array($files)) {
            foreach ($files as $f) {
                $raw = @file_get_contents($f);
                if ($raw) {
                    $d = json_decode($raw, true);
                    if (is_array($d)) {
                        $rawUser = trim((string)($d['username'] ?? ''));
                        $userShow = ($rawUser !== '' && $rawUser !== '-') ? ('@' . ltrim($rawUser, '@')) : '-';
                        $customMarkup = (isset($d['custom_markup']) && $d['custom_markup'] !== null && $d['custom_markup'] !== '') ? (int)$d['custom_markup'] : null;

                        $downlines[] = [
                            'tele_id'       => (string)($d['tele_id'] ?? basename($f, '.json')),
                            'name'          => $d['name'] ?? 'Member',
                            'username'      => $userShow,
                            'saldo'         => (int)($d['saldo'] ?? 0),
                            'custom_markup' => $customMarkup,
                            'is_custom'     => ($customMarkup !== null),
                            'is_blocked'    => !empty($d['is_blocked']),
                            'created_at'    => $d['created_at'] ?? '-',
                            'updated_at'    => $d['updated_at'] ?? '-'
                        ];
                    }
                }
            }
        }

        usort($downlines, function($a, $b) {
            return ($b['saldo'] ?? 0) - ($a['saldo'] ?? 0);
        });

        safe_json_response([
            'status'        => true,
            'total'         => count($downlines),
            'global_markup' => $globalMarkup,
            'data'          => $downlines
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 4.1: ATUR MARKUP PRIBADI DOWNLINE (SET ATAU RESET KE GLOBAL)
    // --------------------------------------------------------------------
    case 'set_downline_markup':
        $targetTeleId = preg_replace('/\D/', '', (string)($input['tele_id'] ?? ''));
        $rawMarkup    = $input['custom_markup'] ?? null;
        $isReset      = !empty($input['is_global']) || $rawMarkup === null || $rawMarkup === '' || $rawMarkup === 'global' || (is_numeric($rawMarkup) && (int)$rawMarkup < 0);

        if (empty($targetTeleId)) {
            safe_json_response(['status' => false, 'message' => 'ID Telegram downline tidak valid!']);
        }

        $dlFile = $downlineDir . '/' . $targetTeleId . '.json';
        if (!file_exists($dlFile)) {
            safe_json_response(['status' => false, 'message' => 'Data downline tidak ditemukan!']);
        }

        $fp = @fopen($dlFile, 'c+');
        if (!$fp || !@flock($fp, LOCK_EX)) {
            if ($fp) @fclose($fp);
            safe_json_response(['status' => false, 'message' => 'Gagal mengunci database downline']);
        }

        $content = @stream_get_contents($fp);
        $dlData = json_decode($content, true) ?: [];

        if ($isReset) {
            $dlData['custom_markup'] = null;
        } else {
            $dlData['custom_markup'] = max(0, (int)$rawMarkup);
        }
        $dlData['updated_at'] = date('Y-m-d H:i:s');

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($dlData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        @flock($fp, LOCK_UN);
        @fclose($fp);

        $cfg = load_bot_config($botConfigFile);
        $globalMarkup = max(0, (int)($cfg['markup'] ?? 0));
        $effectiveMarkup = ($dlData['custom_markup'] !== null) ? $dlData['custom_markup'] : $globalMarkup;

        safe_json_response([
            'status'           => true,
            'message'          => $isReset ? "Markup downline ID {$targetTeleId} berhasil direset ke Global (+Rp " . number_format($globalMarkup, 0, ',', '.') . ")" : "Markup pribadi downline ID {$targetTeleId} berhasil disimpan: +Rp " . number_format($dlData['custom_markup'], 0, ',', '.'),
            'custom_markup'    => $dlData['custom_markup'],
            'is_custom'        => ($dlData['custom_markup'] !== null),
            'global_markup'    => $globalMarkup,
            'effective_markup' => $effectiveMarkup
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 5: PENYESUAIAN SALDO DOWNLINE (TAMBAH / KURANG / SET) + NOTIF WARNA
    // --------------------------------------------------------------------
    case 'adjust_downline_saldo':
        $targetTeleId = preg_replace('/\D/', '', (string)($input['tele_id'] ?? ''));
        $type         = strtolower(trim((string)($input['type'] ?? 'add')));
        $amount       = (int)($input['amount'] ?? 0);
        $note         = trim((string)($input['note'] ?? ($isAdmin ? 'Penyesuaian oleh Super Admin' : 'Penyesuaian oleh Upline')));

        if (empty($targetTeleId) || $amount < 0) {
            safe_json_response(['status' => false, 'message' => 'ID Telegram downline dan nominal wajib valid!']);
        }

        $dlFile = $downlineDir . '/' . $targetTeleId . '.json';
        if (!file_exists($dlFile)) {
            safe_json_response(['status' => false, 'message' => 'Data downline tidak ditemukan!']);
        }

        $fp = @fopen($dlFile, 'c+');
        if (!$fp || !@flock($fp, LOCK_EX)) {
            if ($fp) @fclose($fp);
            safe_json_response(['status' => false, 'message' => 'Gagal mengunci database downline']);
        }

        $content = @stream_get_contents($fp);
        $dlData = json_decode($content, true) ?: [];
        $curSaldo = (int)($dlData['saldo'] ?? 0);
        $newSaldo = $curSaldo;

        if ($type === 'add') {
            $newSaldo = $curSaldo + $amount;
        } elseif ($type === 'sub') {
            if ($amount > $curSaldo) {
                @flock($fp, LOCK_UN); @fclose($fp);
                safe_json_response(['status' => false, 'message' => 'Saldo downline tidak cukup untuk dikurangi!']);
            }
            $newSaldo = $curSaldo - $amount;
        } elseif ($type === 'set') {
            $newSaldo = $amount;
        }

        $dlData['saldo'] = $newSaldo;
        $dlData['updated_at'] = date('Y-m-d H:i:s');

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($dlData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        @flock($fp, LOCK_UN);
        @fclose($fp);

        $adjTrx = [
            'ref_id'      => 'ADJ_' . date('YmdHis') . '_' . rand(100, 999),
            'tele_id'     => $targetTeleId,
            'downline'    => ($dlData['name'] ?? 'Member') . ' (' . ($dlData['username'] ?? '-') . ')',
            'kode_produk' => 'SALDO',
            'nama_produk' => 'Penyesuaian Saldo Downline',
            'target'      => 'BOT',
            'harga'       => abs($newSaldo - $curSaldo),
            'status'      => 'BERHASIL',
            'sn'          => ($isAdmin ? 'SuperAdmin Adj: ' : 'Admin Adj: ') . $note,
            'message'     => "Saldo {$curSaldo} -> {$newSaldo} ({$type})",
            'created_at'  => date('Y-m-d H:i:s')
        ];
        @file_put_contents($historyDir . '/' . $adjTrx['ref_id'] . '.json', json_encode($adjTrx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $cfg = load_bot_config($botConfigFile);
        $token = trim((string)($cfg['bot_token'] ?? ''));
        $storeBrand = trim((string)($cfg['bot_title'] ?? '')) ?: (htmlspecialchars($effectiveUser['username'] ?? 'Admin') . ' Store');

        if (!empty($token)) {
            $diffTxt = ($type === 'add') ? ('+Rp ' . number_format($amount, 0, ',', '.')) : (($type === 'sub') ? ('-Rp ' . number_format($amount, 0, ',', '.')) : ('Set Rp ' . number_format($amount, 0, ',', '.')));
            $notifyTxt = "╭─── [ 🔔 <b>UPDATE SALDO BOT</b> ] ───╮\n"
                       . "│ 🏪 Toko    : {$storeBrand}\n"
                       . "│ ⚖️ Mutasi  : <b>{$diffTxt}</b>\n"
                       . "│ 💵 Sisa    : <b>Rp " . number_format($newSaldo, 0, ',', '.') . "</b>\n"
                       . "│ 📝 Catatan : <i>" . htmlspecialchars($note) . "</i>\n"
                       . "╰────────────────────────╯\n\n"
                       . "<i>Saldo Anda telah diperbarui dan siap digunakan untuk transaksi.</i>";

            callTelegramBotApi('sendMessage', [
                'chat_id'    => $targetTeleId,
                'parse_mode' => 'HTML',
                'text'       => $notifyTxt,
                'reply_markup' => [
                    'inline_keyboard' => [
                        [
                            make_admin_btn('🛒 Beli Produk', 'nav_buy_server', 'success'),
                            make_admin_btn('💰 Cek Saldo', 'nav_saldo', 'primary')
                        ],
                        [make_admin_btn('🏠 Menu Utama', 'nav_menu_utama', 'primary')]
                    ]
                ]
            ], $token);
        }

        safe_json_response([
            'status'     => true,
            'message'    => "Saldo downline {$targetTeleId} berhasil diubah menjadi Rp " . number_format($newSaldo, 0, ',', '.'),
            'saldo_awal' => $curSaldo,
            'saldo_baru' => $newSaldo
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 6: BLOKIR / BUKA BLOKIR DOWNLINE BOT
    // --------------------------------------------------------------------
    case 'toggle_block_downline':
        $targetTeleId = preg_replace('/\D/', '', (string)($input['tele_id'] ?? ''));
        $isBlocked    = !empty($input['is_blocked']);

        $dlFile = $downlineDir . '/' . $targetTeleId . '.json';
        if (!file_exists($dlFile)) {
            safe_json_response(['status' => false, 'message' => 'Data downline tidak ditemukan!']);
        }

        $dlData = json_decode(@file_get_contents($dlFile), true) ?: [];
        $dlData['is_blocked'] = $isBlocked;
        $dlData['updated_at'] = date('Y-m-d H:i:s');
        @file_put_contents($dlFile, json_encode($dlData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        safe_json_response([
            'status'  => true,
            'message' => $isBlocked ? "Downline ID {$targetTeleId} berhasil diblokir!" : "Blokir downline ID {$targetTeleId} berhasil dibuka!"
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 7: KELOLA RIWAYAT TRANSAKSI USER DOWNLINE
    // --------------------------------------------------------------------
    case 'list_downline_trx':
    case 'list_bot_history':
        $files = glob($historyDir . '/*.json');
        $history = [];

        $cfg = load_bot_config($botConfigFile);
        $globalMarkup = max(0, (int)($cfg['markup'] ?? 1000));

        if (is_array($files)) {
            foreach ($files as $f) {
                $raw = @file_get_contents($f);
                if ($raw) {
                    $d = json_decode($raw, true);
                    if (is_array($d)) {
                        $harga = (int)($d['harga'] ?? 0);
                        $modal = isset($d['modal_h2h']) ? (int)$d['modal_h2h'] : 0;
                        $laba  = isset($d['laba_upline']) ? (int)$d['laba_upline'] : null;

                        if ($laba === null) {
                            if ($modal > 0 && $harga >= $modal) {
                                $laba = $harga - $modal;
                            } else {
                                $laba = min($harga, $globalMarkup);
                                $modal = max(0, $harga - $laba);
                            }
                        } elseif ($modal <= 0) {
                            $modal = max(0, $harga - $laba);
                        }

                        $d['modal_h2h']   = $modal;
                        $d['laba_upline'] = $laba;

                        if (!empty($d['created_at']) && !empty($d['updated_at'])) {
                            $t1 = strtotime($d['created_at']);
                            $t2 = strtotime($d['updated_at']);
                            if ($t1 && $t2 && $t2 >= $t1) {
                                $d['sla_seconds'] = $t2 - $t1;
                            }
                        }

                        $history[] = $d;
                    }
                }
            }
        }

        usort($history, function($a, $b) {
            return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
        });

        $q          = strtolower(trim((string)($input['q'] ?? $input['search'] ?? '')));
        $st         = strtoupper(trim((string)($input['status'] ?? '')));
        $teleIdFilt = preg_replace('/\D/', '', (string)($input['tele_id'] ?? ''));

        $filtered = array_filter($history, function($item) use ($q, $st, $teleIdFilt) {
            if ($st && strtoupper((string)($item['status'] ?? '')) !== $st) {
                return false;
            }
            if ($teleIdFilt && (string)($item['tele_id'] ?? '') !== $teleIdFilt) {
                return false;
            }
            if ($q) {
                $hay = strtolower(($item['ref_id'] ?? '') . ' ' . ($item['tele_id'] ?? '') . ' ' . ($item['downline'] ?? '') . ' ' . ($item['kode_produk'] ?? '') . ' ' . ($item['nama_produk'] ?? '') . ' ' . ($item['target'] ?? '') . ' ' . ($item['sn'] ?? '') . ' ' . ($item['message'] ?? ''));
                if (strpos($hay, $q) === false) return false;
            }
            return true;
        });

        $filtered = array_values($filtered);

        safe_json_response([
            'status' => true,
            'total'  => count($filtered),
            'data'   => array_slice($filtered, 0, 500)
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 8: DETAIL LENGKAP TRANSAKSI DOWNLINE
    // --------------------------------------------------------------------
    case 'get_downline_trx_detail':
        $refId = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        if (empty($refId)) {
            safe_json_response(['status' => false, 'message' => 'RefID transaksi wajib diisi!']);
        }

        $f = $historyDir . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '', $refId) . '.json';
        if (!file_exists($f)) {
            safe_json_response(['status' => false, 'message' => 'Transaksi tidak ditemukan!']);
        }

        $trx = json_decode(@file_get_contents($f), true);
        if (is_array($trx)) {
            $harga = (int)($trx['harga'] ?? 0);
            $modal = isset($trx['modal_h2h']) ? (int)$trx['modal_h2h'] : 0;
            $laba  = isset($trx['laba_upline']) ? (int)$trx['laba_upline'] : max(0, $harga - $modal);
            $trx['modal_h2h']   = $modal;
            $trx['laba_upline'] = $laba;
        }

        safe_json_response([
            'status' => true,
            'data'   => $trx
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 9: UBAH STATUS TRANSAKSI DOWNLINE MANUAL + ATURAN SALDO ATOMIK
    // --------------------------------------------------------------------
    case 'update_downline_trx_status':
        $refId     = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        $newStatus = strtoupper(trim((string)($input['new_status'] ?? $input['status'] ?? '')));
        $newSn     = trim((string)($input['new_sn'] ?? $input['sn'] ?? ''));
        $note      = trim((string)($input['note'] ?? ''));

        if (empty($refId) || !in_array($newStatus, ['BERHASIL', 'GAGAL', 'PENDING'], true)) {
            safe_json_response(['status' => false, 'message' => 'RefID dan status baru (BERHASIL, GAGAL, PENDING) wajib valid!']);
        }

        $cleanRef = preg_replace('/[^a-zA-Z0-9_-]/', '', $refId);
        $trxFile  = $historyDir . '/' . $cleanRef . '.json';
        if (!file_exists($trxFile)) {
            safe_json_response(['status' => false, 'message' => 'Transaksi tidak ditemukan!']);
        }

        $fp = @fopen($trxFile, 'c+');
        if (!$fp || !@flock($fp, LOCK_EX)) {
            if ($fp) @fclose($fp);
            safe_json_response(['status' => false, 'message' => 'Gagal mengunci berkas transaksi']);
        }

        $content    = @stream_get_contents($fp);
        $trx        = json_decode($content, true) ?: [];
        $oldStatus  = strtoupper(trim((string)($trx['status'] ?? 'PENDING')));
        $teleId     = (string)($trx['tele_id'] ?? '');
        $harga      = (int)($trx['harga'] ?? 0);
        $isRefunded = !empty($trx['is_refunded']);

        $balanceChanged = false;
        $balanceAction  = 'none';

        if ($newStatus === 'GAGAL' && $oldStatus !== 'GAGAL' && !$isRefunded && $harga > 0) {
            add_downline_balance($downlineDir, $teleId, $harga);
            $trx['is_refunded'] = true;
            $balanceChanged     = true;
            $balanceAction      = 'refunded';
        } elseif ($oldStatus === 'GAGAL' && ($newStatus === 'BERHASIL' || $newStatus === 'PENDING') && $isRefunded && $harga > 0) {
            $dlFile = $downlineDir . '/' . preg_replace('/\D/', '', $teleId) . '.json';
            $dlData = file_exists($dlFile) ? json_decode(@file_get_contents($dlFile), true) : [];
            $curDlSaldo = (int)($dlData['saldo'] ?? 0);

            if ($curDlSaldo < $harga) {
                @flock($fp, LOCK_UN); @fclose($fp);
                safe_json_response([
                    'status'  => false,
                    'message' => "Saldo downline saat ini (Rp " . number_format($curDlSaldo, 0, ',', '.') . ") tidak mencukupi untuk dipotong kembali seharga Rp " . number_format($harga, 0, ',', '.') . "!"
                ]);
            }

            deduct_downline_balance($downlineDir, $teleId, $harga);
            $trx['is_refunded'] = false;
            $balanceChanged     = true;
            $balanceAction      = 'rededucted';
        }

        $trx['status'] = $newStatus;
        if (!empty($newSn)) {
            $trx['sn'] = $newSn;
        }
        if (!empty($note)) {
            $trx['message'] = $note;
        }
        $trx['status_override'] = true;
        $trx['updated_at']      = date('Y-m-d H:i:s');

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($trx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        @flock($fp, LOCK_UN);
        @fclose($fp);

        $cfg = load_bot_config($botConfigFile);
        $token = trim((string)($cfg['bot_token'] ?? ''));
        $storeBrand = trim((string)($cfg['bot_title'] ?? '')) ?: (htmlspecialchars($effectiveUser['username'] ?? 'Admin') . ' Store');

        if (!empty($token) && !empty($teleId)) {
            $stBadge = ($newStatus === 'BERHASIL') ? '✅ BERHASIL' : (($newStatus === 'GAGAL') ? '❌ GAGAL' : '⏳ PENDING');
            $notifyTxt = "╭─── [ 📢 <b>UPDATE STATUS TRANSAKSI</b> ] ───╮\n"
                       . "│ 🏪 Toko    : {$storeBrand}\n"
                       . "│ 📦 Produk  : <b>" . htmlspecialchars($trx['nama_produk'] ?? $trx['kode_produk'] ?? '-') . "</b>\n"
                       . "│ 🎯 Tujuan  : <code>" . htmlspecialchars($trx['target'] ?? '-') . "</code>\n"
                       . "│ 🆔 RefID   : <code>{$refId}</code>\n"
                       . "│ 📊 Status  : <b>{$stBadge}</b>\n";

            if (!empty($trx['sn']) && $trx['sn'] !== '-') {
                $notifyTxt .= "│ 🏷️ SN / Resi: <code>" . htmlspecialchars($trx['sn']) . "</code>\n";
            }
            $notifyTxt .= "╰────────────────────────╯\n";

            if ($balanceAction === 'refunded') {
                $notifyTxt .= "\n💰 <i>Saldo sebesar Rp " . number_format($harga, 0, ',', '.') . " telah dikembalikan (Refund Sukses).</i>";
            } elseif ($balanceAction === 'rededucted') {
                $notifyTxt .= "\n💳 <i>Saldo sebesar Rp " . number_format($harga, 0, ',', '.') . " telah dipotong kembali sesuai status aktif transaksi.</i>";
            }

            callTelegramBotApi('sendMessage', [
                'chat_id'    => $teleId,
                'parse_mode' => 'HTML',
                'text'       => $notifyTxt,
                'reply_markup' => [
                    'inline_keyboard' => [
                        [make_admin_btn('📜 Riwayat Transaksi', 'nav_riwayat', 'primary')],
                        [make_admin_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'primary')]
                    ]
                ]
            ], $token);
        }

        safe_json_response([
            'status'          => true,
            'message'         => "Status transaksi {$refId} berhasil diubah menjadi {$newStatus}!" . ($balanceAction === 'refunded' ? " (Saldo di-refund Rp " . number_format($harga, 0, ',', '.') . ")" : ($balanceAction === 'rededucted' ? " (Saldo dipotong kembali Rp " . number_format($harga, 0, ',', '.') . ")" : "")),
            'balance_action'  => $balanceAction,
            'data'            => $trx
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 10: CEK & SINKRONISASI STATUS DENGAN SERVER PUSAT H2H
    // --------------------------------------------------------------------
    case 'sync_downline_trx_status':
        $refId = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        if (empty($refId)) {
            safe_json_response(['status' => false, 'message' => 'RefID wajib diisi!']);
        }

        $cleanRef = preg_replace('/[^a-zA-Z0-9_-]/', '', $refId);
        $trxFile  = $historyDir . '/' . $cleanRef . '.json';
        if (!file_exists($trxFile)) {
            safe_json_response(['status' => false, 'message' => 'Transaksi tidak ditemukan!']);
        }

        $trx = json_decode(@file_get_contents($trxFile), true);
        $serverCode = strtolower(trim((string)($trx['server'] ?? 'api1')));

        $syncUrl = get_telebot_base_url() . "/api.php";
        $syncApiKey = !empty($effectiveUser['api_key']) ? $effectiveUser['api_key'] : ($currentUser['api_key'] ?? '');

        $ch = curl_init($syncUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'action'  => 'status',
                'api'     => $serverCode,
                'refid'   => $refId,
                'api_key' => $syncApiKey
            ]),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-API-KEY: ' . $syncApiKey
            ],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $rawSync = curl_exec($ch);
        curl_close($ch);

        $jsonSync = json_decode($rawSync, true);
        $newStatus = strtoupper((string)($jsonSync['trx_status'] ?? ($jsonSync['data']['status_trx'] ?? '')));
        $newSn     = trim((string)($jsonSync['data']['sn'] ?? ($jsonSync['sn'] ?? '')));
        $newMsg    = trim((string)($jsonSync['data']['keterangan'] ?? ($jsonSync['message'] ?? '')));

        if (in_array($newStatus, ['BERHASIL', 'GAGAL', 'PENDING'], true)) {
            $oldStatus = strtoupper(trim((string)($trx['status'] ?? 'PENDING')));
            $harga     = (int)($trx['harga'] ?? 0);
            $teleId    = (string)($trx['tele_id'] ?? '');

            if ($newStatus === 'GAGAL' && $oldStatus !== 'GAGAL' && empty($trx['is_refunded']) && $harga > 0) {
                add_downline_balance($downlineDir, $teleId, $harga);
                $trx['is_refunded'] = true;
            }

            $trx['status'] = $newStatus;
            if ($newSn && $newSn !== '-') $trx['sn'] = $newSn;
            if ($newMsg) $trx['message'] = $newMsg;
            $trx['updated_at'] = date('Y-m-d H:i:s');

            @file_put_contents($trxFile, json_encode($trx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }

        safe_json_response([
            'status'       => true,
            'message'      => 'Sinkronisasi status dengan pusat selesai!',
            'raw_response' => $jsonSync ?: $rawSync,
            'data'         => $trx
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 10.1: MASS SYNC SEMUA TRANSAKSI PENDING
    // --------------------------------------------------------------------
    case 'bulk_sync_downline_trx':
        $rawRefIds = $input['ref_ids'] ?? [];
        if (!is_array($rawRefIds) || empty($rawRefIds)) {
            $files = glob($historyDir . '/*.json');
            $rawRefIds = [];
            if (is_array($files)) {
                foreach ($files as $f) {
                    $d = json_decode(@file_get_contents($f), true);
                    if ($d && strtoupper(trim((string)($d['status'] ?? ''))) === 'PENDING') {
                        $rawRefIds[] = $d['ref_id'];
                    }
                }
            }
        }

        $results = [];
        $syncUrl = get_telebot_base_url() . "/api.php";
        $batchToSync = array_slice($rawRefIds, 0, 30);
        $syncApiKey = !empty($effectiveUser['api_key']) ? $effectiveUser['api_key'] : ($currentUser['api_key'] ?? '');

        foreach ($batchToSync as $rId) {
            $cleanRef = preg_replace('/[^a-zA-Z0-9_-]/', '', $rId);
            $trxFile  = $historyDir . '/' . $cleanRef . '.json';
            if (!file_exists($trxFile)) continue;
            $trx = json_decode(@file_get_contents($trxFile), true);
            $serverCode = strtolower(trim((string)($trx['server'] ?? 'api1')));

            $ch = curl_init($syncUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode([
                    'action'  => 'status',
                    'api'     => $serverCode,
                    'refid'   => $rId,
                    'api_key' => $syncApiKey
                ]),
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'X-API-KEY: ' . $syncApiKey
                ],
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false
            ]);
            $rawSync = curl_exec($ch);
            curl_close($ch);

            $jsonSync  = json_decode($rawSync, true);
            $newStatus = strtoupper((string)($jsonSync['trx_status'] ?? ($jsonSync['data']['status_trx'] ?? '')));
            $newSn     = trim((string)($jsonSync['data']['sn'] ?? ($jsonSync['sn'] ?? '')));
            $newMsg    = trim((string)($jsonSync['data']['keterangan'] ?? ($jsonSync['message'] ?? '')));

            if (in_array($newStatus, ['BERHASIL', 'GAGAL'], true)) {
                $oldStatus = strtoupper(trim((string)($trx['status'] ?? 'PENDING')));
                $harga     = (int)($trx['harga'] ?? 0);
                $teleId    = (string)($trx['tele_id'] ?? '');

                if ($newStatus === 'GAGAL' && $oldStatus !== 'GAGAL' && empty($trx['is_refunded']) && $harga > 0) {
                    add_downline_balance($downlineDir, $teleId, $harga);
                    $trx['is_refunded'] = true;
                }

                $trx['status'] = $newStatus;
                if ($newSn && $newSn !== '-') $trx['sn'] = $newSn;
                if ($newMsg) $trx['message'] = $newMsg;
                $trx['updated_at'] = date('Y-m-d H:i:s');

                @file_put_contents($trxFile, json_encode($trx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                $results[$rId] = $newStatus;
            } else {
                $results[$rId] = 'PENDING';
            }
        }

        safe_json_response([
            'status'  => true,
            'message' => 'Mass sync transaksi pending selesai diproses!',
            'synced'  => count($results),
            'data'    => $results
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 10.2: KIRIM ULANG STRUK PEMBELIAN KE CHAT USER TELEGRAM
    // --------------------------------------------------------------------
    case 'resend_receipt':
        $refId        = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        $targetTeleId = preg_replace('/\D/', '', (string)($input['tele_id'] ?? ''));

        if (empty($refId)) {
            safe_json_response(['status' => false, 'message' => 'RefID transaksi wajib disertakan!']);
        }

        $cleanRef = preg_replace('/[^a-zA-Z0-9_-]/', '', $refId);
        $trxFile  = $historyDir . '/' . $cleanRef . '.json';
        if (!file_exists($trxFile)) {
            safe_json_response(['status' => false, 'message' => 'Data transaksi tidak ditemukan!']);
        }

        $trx = json_decode(@file_get_contents($trxFile), true);
        if (empty($targetTeleId)) {
            $targetTeleId = (string)($trx['tele_id'] ?? '');
        }

        if (empty($targetTeleId)) {
            safe_json_response(['status' => false, 'message' => 'ID Telegram downline tidak valid!']);
        }

        $cfg = load_bot_config($botConfigFile);
        $token = trim((string)($cfg['bot_token'] ?? ''));
        $storeBrand = trim((string)($cfg['bot_title'] ?? '')) ?: (htmlspecialchars($effectiveUser['username'] ?? 'Admin') . ' Store');

        if (empty($token)) {
            safe_json_response(['status' => false, 'message' => 'Token Bot Telegram belum diatur pada toko ini!']);
        }

        $stUpper  = strtoupper(trim((string)($trx['status'] ?? 'PENDING')));
        $stIcon   = ($stUpper === 'BERHASIL') ? '✅ SUKSES / BERHASIL' : (($stUpper === 'GAGAL') ? '❌ GAGAL' : '⏳ DIPROSES');
        $hargaFmt = 'Rp ' . number_format((int)($trx['harga'] ?? 0), 0, ',', '.');
        $snTxt    = !empty($trx['sn']) && $trx['sn'] !== '-' ? htmlspecialchars($trx['sn']) : (!empty($trx['message']) ? htmlspecialchars($trx['message']) : '-');

        $receiptMsg = "╭─── [ 🧾 <b>STRUK TRANSAKSI RESMI</b> ] ───╮\n"
                    . "│ 🏪 Toko    : <b>{$storeBrand}</b>\n"
                    . "│ 🆔 RefID   : <code>" . htmlspecialchars($trx['ref_id'] ?? $refId) . "</code>\n"
                    . "│ 🕒 Waktu   : <code>" . htmlspecialchars($trx['created_at'] ?? date('Y-m-d H:i:s')) . "</code>\n"
                    . "│ 📦 Produk  : <b>" . htmlspecialchars($trx['nama_produk'] ?? $trx['kode_produk'] ?? '-') . "</b>\n"
                    . "│ 🎯 Tujuan  : <code>" . htmlspecialchars($trx['target'] ?? '-') . "</code>\n"
                    . "│ 💵 Total   : <b>{$hargaFmt}</b>\n"
                    . "│ 📊 Status  : <b>{$stIcon}</b>\n"
                    . "│ 🏷️ SN/Token: <code>{$snTxt}</code>\n"
                    . "╰────────────────────────╯\n\n"
                    . "<i>Struk bukti transaksi resmi telah dikirim ulang oleh sistem. Simpan struk ini sebagai bukti pembayaran yang sah.</i>";

        $sendRes = callTelegramBotApi('sendMessage', [
            'chat_id'    => $targetTeleId,
            'parse_mode' => 'HTML',
            'text'       => $receiptMsg,
            'reply_markup' => [
                'inline_keyboard' => [
                    [
                        make_admin_btn('🛒 Beli Produk Lain', 'nav_buy_server', 'success'),
                        make_admin_btn('📜 Riwayat Transaksi', 'nav_riwayat', 'primary')
                    ],
                    [make_admin_btn('🏠 Menu Utama', 'nav_menu_utama', 'primary')]
                ]
            ]
        ], $token);

        if ($sendRes && !empty($sendRes['ok'])) {
            safe_json_response([
                'status'  => true,
                'message' => "Struk transaksi {$refId} berhasil dikirim ulang ke chat Telegram user!"
            ]);
        } else {
            $desc = $sendRes['description'] ?? 'Gagal mengirim pesan via Telegram Bot API';
            safe_json_response([
                'status'  => false,
                'message' => "Gagal mengirim struk ke Telegram: {$desc}"
            ]);
        }
        break;

    // --------------------------------------------------------------------
    // AKSI 11: DAFTAR PERMOHONAN TOPUP DOWNLINE
    // --------------------------------------------------------------------
    case 'list_downline_topups':
        if (function_exists('telebot_load_all_topups')) {
            $topups = telebot_load_all_topups($botDir);
        } else {
            $topups = [];
            $files = glob($topupsDir . '/*.json');
            if (is_array($files)) {
                foreach ($files as $f) {
                    $raw = @file_get_contents($f);
                    if ($raw) {
                        $d = json_decode($raw, true);
                        if (is_array($d)) $topups[] = $d;
                    }
                }
            }
            usort($topups, function($a, $b) {
                return ((int)($b['created_time'] ?? 0)) - ((int)($a['created_time'] ?? 0));
            });
        }

        safe_json_response([
            'status' => true,
            'total'  => count($topups),
            'data'   => array_slice($topups, 0, 250)
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 12: EKSEKUSI TERIMA / TOLAK TOPUP DARI WEB UPLINE / SUPER ADMIN
    // --------------------------------------------------------------------
    case 'action_downline_topup':
        $topupId = trim((string)($input['topup_id'] ?? $input['id'] ?? ''));
        $actType = strtolower(trim((string)($input['type'] ?? $input['act'] ?? 'accept')));

        if (empty($topupId)) {
            safe_json_response(['status' => false, 'message' => 'Topup ID wajib disertakan!']);
        }

        $ticketFile = $topupsDir . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '', $topupId) . '.json';
        if (!file_exists($ticketFile)) {
            safe_json_response(['status' => false, 'message' => 'Tiket topup tidak ditemukan!']);
        }

        $ticket = json_decode(@file_get_contents($ticketFile), true);
        $curStatus = strtoupper(trim((string)($ticket['status'] ?? 'PENDING')));

        if ($curStatus !== 'PENDING') {
            safe_json_response(['status' => false, 'message' => "Tiket ini sudah berstatus: {$curStatus}!"]);
        }

        $teleId     = (string)($ticket['tele_id'] ?? '');
        $creditAmt  = (int)($ticket['credit_amount'] ?? $ticket['amount'] ?? 0);
        $cfg        = load_bot_config($botConfigFile);
        $token      = trim((string)($cfg['bot_token'] ?? ''));
        $storeBrand = trim((string)($cfg['bot_title'] ?? '')) ?: (htmlspecialchars($effectiveUser['username'] ?? 'Admin') . ' Store');

        if (!empty($ticket['qr_msg_id']) && !empty($token) && !empty($teleId)) {
            callTelegramBotApi('deleteMessage', [
                'chat_id'    => $teleId,
                'message_id' => $ticket['qr_msg_id']
            ], $token);
        }

        $executorName = ($isAdmin && $effectiveUser['id'] !== $currentUser['id'])
            ? "SuperAdmin (@{$currentUser['username']})"
            : ($currentUser['username'] ?? 'Admin');

        if ($actType === 'accept') {
            $ticket['status']       = 'BERHASIL';
            $ticket['processed_by'] = $executorName;
            $ticket['processed_at'] = date('Y-m-d H:i:s');
            @file_put_contents($ticketFile, json_encode($ticket, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            $newBalance = add_downline_balance($downlineDir, $teleId, $creditAmt);

            if (!empty($token) && !empty($teleId)) {
                $notifyAccept = "╭─── [ 🎉 <b>TOPUP SALDO DITERIMA!</b> ] ───╮\n"
                              . "│ 🏪 Toko    : {$storeBrand}\n"
                              . "│ 💵 Saldo + : <b>Rp " . number_format($creditAmt, 0, ',', '.') . "</b>\n"
                              . "│ 💰 Sisa    : <b>Rp " . number_format($newBalance, 0, ',', '.') . "</b>\n"
                              . "│ 🆔 Tiket   : <code>{$topupId}</code>\n"
                              . "╰────────────────────────╯\n\n"
                              . "<i>Deposit telah disetujui via Web Panel dan siap digunakan di {$storeBrand}.\n(Pesan ini otomatis ditutup dalam ~30 detik)</i>";

                $resDownline = callTelegramBotApi('sendMessage', [
                    'chat_id'    => $teleId,
                    'parse_mode' => 'HTML',
                    'text'       => $notifyAccept,
                    'reply_markup' => [
                        'inline_keyboard' => [
                            [make_admin_btn('🛒 Beli Produk Sekarang', 'nav_buy_server', 'success')],
                            [
                                make_admin_btn('💰 Cek Saldo', 'nav_saldo', 'primary'),
                                make_admin_btn('🏠 Menu Utama', 'nav_menu_utama', 'primary')
                            ]
                        ]
                    ]
                ], $token);

                if ($resDownline && !empty($resDownline['result']['message_id']) && function_exists('telebot_schedule_delete_message')) {
                    telebot_schedule_delete_message($teleId, $resDownline['result']['message_id'], $token, 30);
                }
            }

            safe_json_response([
                'status'  => true,
                'message' => 'Topup berhasil disetujui! Saldo downline telah ditambahkan.',
                'saldo'   => $newBalance
            ]);

        } else {
            $ticket['status']       = 'GAGAL';
            $ticket['processed_by'] = $executorName;
            $ticket['processed_at'] = date('Y-m-d H:i:s');
            @file_put_contents($ticketFile, json_encode($ticket, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            if (!empty($token) && !empty($teleId)) {
                $notifyReject = "╭─── [ ⚠️ <b>PERMOHONAN TOPUP DITOLAK</b> ] ───╮\n"
                              . "│ 🏪 Toko    : {$storeBrand}\n"
                              . "│ 💰 Nominal : Rp " . number_format($creditAmt, 0, ',', '.') . "\n"
                              . "│ 🆔 Tiket   : <code>{$topupId}</code>\n"
                              . "╰────────────────────────╯\n\n"
                              . "<i>Permintaan deposit ditolak via Web Panel.\nSilakan hubungi pemilik bot jika ada kendala transfer.\n(Pesan ini otomatis ditutup dalam ~30 detik)</i>";

                $resDownline = callTelegramBotApi('sendMessage', [
                    'chat_id'    => $teleId,
                    'parse_mode' => 'HTML',
                    'text'       => $notifyReject,
                    'reply_markup' => [
                        'inline_keyboard' => [
                            [make_admin_btn('💳 Ajukan Ulang Topup', 'nav_topup', 'primary')],
                            [make_admin_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                        ]
                    ]
                ], $token);

                if ($resDownline && !empty($resDownline['result']['message_id']) && function_exists('telebot_schedule_delete_message')) {
                    telebot_schedule_delete_message($teleId, $resDownline['result']['message_id'], $token, 30);
                }
            }

            safe_json_response([
                'status'  => true,
                'message' => 'Topup berhasil ditolak!'
            ]);
        }
        break;

    // --------------------------------------------------------------------
    // AKSI 13: BROADCAST PESAN MASSAL KE SELURUH DOWNLINE BOT
    // --------------------------------------------------------------------
    case 'broadcast':
        $broadcastMsg = trim((string)($input['message'] ?? ''));
        if (empty($broadcastMsg)) {
            safe_json_response(['status' => false, 'message' => 'Pesan siaran tidak boleh kosong!']);
        }

        $cfg = load_bot_config($botConfigFile);
        $token = trim((string)($cfg['bot_token'] ?? ''));
        $storeBrand = trim((string)($cfg['bot_title'] ?? '')) ?: (htmlspecialchars($effectiveUser['username'] ?? 'Admin') . ' Store');

        if (empty($token)) {
            safe_json_response(['status' => false, 'message' => 'Token Bot Telegram belum diatur!']);
        }

        $files = glob($downlineDir . '/*.json');
        $successCount = 0;
        $failCount = 0;

        if (is_array($files)) {
            foreach ($files as $f) {
                $raw = @file_get_contents($f);
                if (!$raw) continue;
                $d = json_decode($raw, true);
                if (!$d || !empty($d['is_blocked'])) continue;

                $tId = (string)($d['tele_id'] ?? '');
                if (empty($tId)) continue;

                $bMsg = "╭─── [ 📢 <b>PENGUMUMAN RESMI</b> ] ───╮\n"
                      . "│ 🏪 Dari : {$storeBrand}\n"
                      . "╰────────────────────────╯\n\n"
                      . htmlspecialchars($broadcastMsg);

                $res = callTelegramBotApi('sendMessage', [
                    'chat_id'    => $tId,
                    'parse_mode' => 'HTML',
                    'text'       => $bMsg,
                    'reply_markup' => [
                        'inline_keyboard' => [
                            [
                                make_admin_btn('🛒 Beli Produk', 'nav_buy_server', 'success'),
                                make_admin_btn('🏠 Buka Menu Utama', 'nav_menu_utama', 'primary')
                            ]
                        ]
                    ]
                ], $token);

                if ($res && !empty($res['ok'])) {
                    $successCount++;
                } else {
                    $failCount++;
                }

                usleep(40000);
            }
        }

        safe_json_response([
            'status'  => true,
            'message' => "Siaran terkirim ke {$successCount} downline (Gagal: {$failCount})",
            'sent'    => $successCount,
            'failed'  => $failCount
        ]);
        break;

    default:
        safe_json_response(['status' => false, 'message' => "Aksi '{$action}' tidak dikenal pada Telebot Admin!"]);
        break;
}
