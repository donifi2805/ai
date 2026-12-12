<?php
// api/preorder.php - Dedicated Pre-Order Engine Akrab Fresh (XLA Only) - dt17 Enterprise H2H
// Fitur: Smart Routing (Dedicated vs Reguler), Post-Deduction Saldo + Server-Side PO Balance Guard, Anti-Double RUN Lock, Anti-Duplicate Header Token, Anti-Ghost Refund & Strict Upstream SN Resolver
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY, X-Client-Secure, X-Session-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Muat core auth & ledger helper
require_once __DIR__ . '/sysdatabase/auth_helper.php';

// PARSER INPUT UNIVERSAL
$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;
$input   = array_merge($_GET, $input);

if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers = array_change_key_case(getallheaders() ?: [], CASE_UPPER);
$action  = strtolower(trim((string)($input['action'] ?? 'order')));

function po_extract_session_token($headers, $input) {
    $tok = trim((string)($input['session_token'] ?? ''));
    if ($tok === '' && !empty($headers['X-SESSION-TOKEN'])) {
        $tok = trim((string)$headers['X-SESSION-TOKEN']);
    }
    if (strpos($tok, ',') !== false) {
        $parts = array_values(array_filter(array_map('trim', explode(',', $tok))));
        $tok = $parts[0] ?? '';
    }
    return $tok;
}

// ==========================================================
// 1. HELPER PENYIMPANAN ANTREAN PRE-ORDER (CENTRAL DB)
// ==========================================================
function get_preorders_db_file() {
    $dir = get_dt17_public_root() . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir . '/preorders.json';
}

function load_all_preorders() {
    $file = get_preorders_db_file();
    if (!file_exists($file)) return [];
    $content = @file_get_contents($file);
    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

function save_all_preorders($data) {
    $file = get_preorders_db_file();
    $fp = @fopen($file, 'c+');
    if ($fp && @flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    if ($fp) @fclose($fp);
    return true;
}

function update_single_preorder_record($refidH2H, $updates) {
    $file = get_preorders_db_file();
    $fp = @fopen($file, 'c+');
    $updated = null;
    if ($fp && @flock($fp, LOCK_EX)) {
        $raw = @stream_get_contents($fp);
        $data = json_decode($raw, true) ?: [];
        foreach ($data as &$item) {
            if (($item['ref_id'] ?? '') === $refidH2H) {
                $item = array_merge($item, $updates);
                $item['updated_at'] = date('Y-m-d H:i:s');
                $updated = $item;
                break;
            }
        }
        if ($updated) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            fflush($fp);
        }
        @flock($fp, LOCK_UN);
    }
    if ($fp) @fclose($fp);
    return $updated;
}

// VALIDASI KETAT SERIAL NUMBER ASLI RESMI DARI PROVIDER
function is_real_sn($sn) {
    if (empty($sn) || !is_string($sn)) return false;
    $s = trim($sn);
    if ($s === '' || $s === '-' || strtolower($s) === 'null') return false;
    if (preg_match('/(antrean|antrian|menunggu|diproses|proses|pending|coba|gagal|order diterima|sedang|duplikat|terdeteksi|belum|habis|kosong)/i', $s)) {
        return false;
    }
    return strlen($s) >= 4;
}

// ==========================================================
// 2. HELPER TELEGRAM NOTIFIKASI PRE-ORDER
// ==========================================================
function send_tele_po_notification($refid, $username, $kode, $target, $harga) {
    $cfg = function_exists('get_system_config') ? get_system_config() : [];
    $teleCfg = $cfg['telegram_config'] ?? [];
    $botToken = trim((string)($teleCfg['bot_token'] ?? ''));
    $chatId   = trim((string)($teleCfg['chat_id'] ?? ''));
    $topicId  = trim((string)($teleCfg['topic_id'] ?? ''));

    if (empty($botToken) || empty($chatId)) return false;

    $text = "🔔 <b>PRE-ORDER AKRAB FRESH (XLA) BARU MASUK!</b>\n\n"
          . "👤 <b>Mitra:</b> {$username}\n"
          . "📦 <b>Produk:</b> <code>{$kode}</code>\n"
          . "🎯 <b>Tujuan:</b> <code>{$target}</code>\n"
          . "💰 <b>Harga:</b> Rp " . number_format($harga, 0, ',', '.') . "\n"
          . "🆔 <b>RefID PO:</b> <code>{$refid}</code>\n"
          . "🕒 <b>Waktu:</b> " . date('d-m-Y H:i:s') . " WIB\n\n"
          . "<i>Pesanan antrean telah dicatat. Saldo belum dipotong dan akan otomatis dipotong saat pesanan sukses dieksekusi.</i>";

    $payload = [
        'chat_id'    => $chatId,
        'parse_mode' => 'HTML',
        'text'       => $text
    ];
    if (!empty($topicId)) {
        $payload['message_thread_id'] = (int)$topicId;
    }

    $ch = curl_init("https://api.telegram.org/bot{$botToken}/sendMessage");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 6
    ]);
    curl_exec($ch);
    curl_close($ch);
    return true;
}

// ==========================================================
// 3. HELPER CEK ADMIN VIA SESSION TOKEN
// ==========================================================
function check_admin_session_auth($sessionToken) {
    $sessionToken = trim((string)$sessionToken);
    if (strpos($sessionToken, ',') !== false) {
        $parts = array_values(array_filter(array_map('trim', explode(',', $sessionToken))));
        $sessionToken = $parts[0] ?? '';
    }
    if (empty($sessionToken)) return null;
    $users = get_users_data();
    foreach ($users as $u) {
        $admTok = $u['admin_session_token'] ?? '';
        $usrTok = $u['session_token'] ?? '';
        if ((($admTok && $admTok === $sessionToken) || ($usrTok && $usrTok === $sessionToken)) && ($u['role'] ?? '') === 'admin') {
            if (empty($u['api_key'])) {
                $u['api_key'] = 'dt17_adm_' . bin2hex(random_bytes(12));
                $uDir = resolve_user_dir_by_id($u['id']);
                if ($uDir) write_user_to_dir($uDir, $u);
            }
            return $u;
        }
    }
    return null;
}

// ==========================================================
// 4. SMART RESOLVER KREDENSIAL UPSTREAM (DEDICATED VS NORMAL)
// ==========================================================
function preorder_resolve_upstream_cfg($userData) {
    $isDedicated = !empty($userData['api1_private_mode'])
        || (($userData['api1_mode'] ?? '') === 'private')
        || !empty($userData['api1_private']['enabled']);

    if ($isDedicated && !empty($userData['api1_private']['kodereseller'])) {
        $priv = $userData['api1_private'];
        return [
            'is_dedicated'   => true,
            'kodereseller'   => trim((string)($priv['kodereseller'] ?? '')),
            'pin'            => trim((string)($priv['pin'] ?? '')),
            'password'       => trim((string)($priv['password'] ?? '')),
            'baseUrlNew'     => trim((string)($priv['baseUrlNew'] ?? 'http://213.163.206.110:3333/api')),
            'baseUrlOld'     => trim((string)($priv['baseUrlOld'] ?? 'https://panel.khfy-store.com/api_v2')),
            'apiKeyOld'      => trim((string)($priv['apiKeyOld'] ?? '')),
            'apiKeyStatus'   => trim((string)($priv['apiKeyStatus'] ?? ($priv['apiKeyOld'] ?? ''))),
            'stockUrl'       => trim((string)($priv['stockUrl'] ?? 'https://panel.khfy-store.com/api_v3/cek_stock_akrab'))
        ];
    }

    $hostConfig = get_host_api_config();
    $api1Host   = $hostConfig['api1'] ?? [];
    return [
        'is_dedicated'   => false,
        'kodereseller'   => trim((string)($api1Host['kodereseller'] ?? '')),
        'pin'            => trim((string)($api1Host['pin'] ?? '')),
        'password'       => trim((string)($api1Host['password'] ?? '')),
        'baseUrlNew'     => trim((string)($api1Host['baseUrlNew'] ?? 'http://213.163.206.110:3333/api')),
        'baseUrlOld'     => trim((string)($api1Host['baseUrlOld'] ?? 'https://panel.khfy-store.com/api_v2')),
        'apiKeyOld'      => trim((string)($api1Host['apiKeyOld'] ?? '')),
        'apiKeyStatus'   => trim((string)($api1Host['apiKeyStatus'] ?? ($api1Host['apiKeyOld'] ?? ''))),
        'stockUrl'       => trim((string)($api1Host['stockUrl'] ?? 'https://panel.khfy-store.com/api_v3/cek_stock_akrab'))
    ];
}

function preorder_get_live_khfy_balance($cfg) {
    $code = $cfg['kodereseller'] ?? '';
    $pass = $cfg['password'] ?? '';
    $pin  = $cfg['pin'] ?? '';
    if (empty($code) || empty($pass) || empty($pin)) return null;

    $ch = curl_init('https://panel.khfy-store.com/api_v2/login');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query(['member_id' => $code, 'password' => $pass, 'pin' => $pin]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_ENCODING       => '',
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: */*',
            'Origin: https://panel.khfy-store.com',
            'Referer: https://panel.khfy-store.com/v2/login.html',
            'sec-ch-ua-platform: "Android"',
            'sec-ch-ua-mobile: ?1',
            'User-Agent: Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Mobile Safari/537.36'
        ]
    ]);
    $res = curl_exec($ch);
    curl_close($ch);

    $json = json_decode($res, true);
    if (empty($json['ok'])) return null;
    $provMsg = (string)($json['provider']['msg'] ?? '');
    if (preg_match('/Saldo\s+Rp\.?\s*([0-9.,]+)/i', $provMsg, $m)) {
        return (int)str_replace([',', '.'], '', rtrim(trim($m[1]), ','));
    }
    return null;
}

function preorder_send_curl_khfy($url, $payload = null) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_TIMEOUT        => 35
    ]);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    }
    $res = curl_exec($ch);
    curl_close($ch);
    return $res ?: json_encode(['status' => false, 'message' => 'Upstream Connection Error']);
}

function preorder_query_khfy_status($cfg, $refidPusat) {
    $baseUrlOld   = rtrim((string)($cfg['baseUrlOld'] ?? ''), '/');
    $apiKeyStatus = trim((string)($cfg['apiKeyStatus'] ?? ($cfg['apiKeyOld'] ?? '')));
    if (empty($baseUrlOld) || empty($apiKeyStatus) || empty($refidPusat) || $refidPusat === '-') {
        return null;
    }
    $url = "{$baseUrlOld}/history?api_key=" . urlencode($apiKeyStatus) . "&refid=" . urlencode($refidPusat);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
    $json = json_decode($raw, true);
    return is_array($json) ? $json : null;
}

function preorder_detect_api1_status($resJson, $rawText = '') {
    if (is_array($resJson)) {
        $stText = '';
        if (isset($resJson['data'][0]['status_text'])) {
            $stText = strtoupper(trim((string)$resJson['data'][0]['status_text']));
        } elseif (isset($resJson['status_text'])) {
            $stText = strtoupper(trim((string)$resJson['status_text']));
        }

        if ($stText !== '') {
            if (in_array($stText, ['SUKSES', 'BERHASIL', 'SUCCESS'], true)) return 'BERHASIL';
            if (in_array($stText, ['GAGAL', 'FAILED', 'ERROR'], true)) return 'GAGAL';
            if (in_array($stText, ['PENDING', 'PROSES', 'MENUNGGU'], true)) return 'PENDING';
        }
    }

    $combined = '';
    if (is_array($resJson)) {
        $combined .= ' ' . ($resJson['body_respon'] ?? $resJson['message'] ?? $resJson['msg'] ?? '');
        if (isset($resJson['data'][0]) && is_array($resJson['data'][0])) {
            $combined .= ' ' . ($resJson['data'][0]['keterangan'] ?? $resJson['data'][0]['message'] ?? '');
        }
    }
    $combined .= ' ' . (is_string($rawText) ? $rawText : json_encode($rawText));
    $lower = strtolower($combined);

    if (is_array($resJson) && isset($resJson['ok']) && $resJson['ok'] === false) {
        return 'GAGAL';
    }
    if (preg_match('/(Coba beberapa saat lagi|HTTP_CLIENT_RESPONSE_BODY_EROR|HTTP_CLIENT_RESPONSE_BODY_ERROR)/i', $lower)) {
        return 'GAGAL';
    }
    if (preg_match('/trx pending masih (\d+)/i', $lower)) {
        return 'GAGAL';
    }
    if (preg_match('/(gagal|failed|error|salah|invalid|batal|canceled|refund|denied|gangguan|kosong|ditolak|tidak cukup|saldo kurang|admin belum restok)/i', $lower)) {
        if (!preg_match('/(akan diproses|sedang diproses|pending|dalam antrean|menunggu)/i', $lower)) {
            return 'GAGAL';
        }
    }

    $sn = '-';
    if (is_array($resJson)) {
        $sn = $resJson['sn'] ?? $resJson['serial_number'] ?? ($resJson['data'][0]['sn'] ?? ($resJson['data'][0]['serial_number'] ?? '-'));
    }
    if (empty($sn) || $sn === '-') {
        if (function_exists('extract_sn_from_message')) {
            $sn = extract_sn_from_message($combined);
        }
    }

    if (is_real_sn($sn)) {
        return 'BERHASIL';
    }

    if (preg_match('/(akan diproses|sedang diproses|pending|process|processing|antrian|antrean|queue|wait|menunggu|dalam proses)/i', $lower)) {
        return 'PENDING';
    }

    return 'PENDING';
}

// ==========================================================
// 5. ROUTER AKSI PRE-ORDER
// ==========================================================
switch ($action) {

    // ------------------------------------------------------
    // AKSI 1: MEMBER MEMBUAT PRE-ORDER BARU (POTONG BELAKANG + CEK SALDO TERTAHAN)
    // ------------------------------------------------------
    case 'order':
    case 'create':
        $apiKey = $headers['X-API-KEY'] ?? ($input['api_key'] ?? '');
        $sessionToken = po_extract_session_token($headers, $input);

        $user = null;
        if (!empty($apiKey)) {
            $user = validate_api_key($apiKey);
        }
        if (!$user && !empty($sessionToken)) {
            $allUsers = get_users_data();
            foreach ($allUsers as $u) {
                if (($u['session_token'] ?? '') === $sessionToken || ($u['admin_session_token'] ?? '') === $sessionToken) {
                    $user = $u;
                    break;
                }
            }
        }

        if (!$user) {
            http_response_code(401);
            echo json_encode(['status' => false, 'message' => 'Autentikasi gagal! Sesi atau API Key tidak valid.']);
            exit();
        }

        if (!is_user_verified_by_admin($user)) {
            http_response_code(403);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Akses Ditolak: Akun Anda belum diverifikasi oleh Admin. Silakan hubungi Admin untuk verifikasi token transaksi!'
            ]);
            exit();
        }

        if (!empty($user['is_blocked']) || ($user['status'] ?? '') === 'blocked' || ($user['status'] ?? '') === 'suspended') {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'Akses Ditolak: Akun Anda sedang ditangguhkan.']);
            exit();
        }

        $perm = check_user_api_permission($user, 'api1');
        if (!$perm['allowed']) {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => $perm['message']]);
            exit();
        }

        $kode = strtoupper(trim((string)($input['kode_produk'] ?? $input['kode'] ?? '')));
        $target = trim((string)($input['target'] ?? $input['tujuan'] ?? ''));
        $refidReseller = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));

        if (!$kode || !$target) {
            echo json_encode(['status' => false, 'message' => 'Parameter kode_produk dan target wajib diisi!']);
            exit();
        }

        if (strpos($kode, 'XLA') !== 0 || strpos($kode, 'XLAP') === 0) {
            echo json_encode([
                'status'  => false,
                'message' => "Layanan Pre-Order HANYA berlaku untuk produk Akrab Fresh (XLA), bukan untuk produk [{$kode}]!"
            ]);
            exit();
        }

        $destLock = acquire_destination_lock($target);
        if (!$destLock) {
            echo json_encode(['status' => false, 'message' => 'Nomor tujuan sedang diproses pada transaksi lain, silakan tunggu beberapa saat!']);
            exit();
        }

        $refidH2H = $refidReseller ?: ('PO_' . date('YmdHis') . rand(100, 999));

        $existing = find_transaction_by_any_refid($user['id'], $refidH2H);
        if ($existing) {
            release_destination_lock($destLock);
            echo json_encode([
                'status'  => true,
                'message' => 'Transaksi Pre-Order duplikat terdeteksi.',
                'data'    => [
                    'ref_id'       => $existing['refid_h2h'],
                    'kode'         => $existing['kode_produk'],
                    'tujuan'       => $existing['target'],
                    'harga'        => (int)($existing['harga'] ?? 0),
                    'status_trx'   => strtolower($existing['status']),
                    'sn'           => clean_api_message($existing['sn'] ?? 'Antrean Pre-Order'),
                    'sisa_saldo'   => (int)($user['saldo_akrab'] ?? $user['saldo'] ?? 0)
                ]
            ]);
            exit();
        }

        $hostConfig = get_host_api_config();
        $apiKeyOld  = $hostConfig['api1']['apiKeyOld'] ?? '';
        $baseUrlOld = $hostConfig['api1']['baseUrlOld'] ?? 'https://panel.khfy-store.com/api_v2';

        $customMarkups = is_array($user['custom_markups'] ?? null) ? $user['custom_markups'] : [];
        $globalMarkup = get_user_markup_for_api($user, 'api1');
        $userMarkup = (isset($customMarkups[$kode]) && $customMarkups[$kode] !== '') ? (int)$customMarkups[$kode] : $globalMarkup;

        $hargaFinal = 0;
        $namaProduk = $kode;

        if (!empty($baseUrlOld) && !empty($apiKeyOld)) {
            $ch = curl_init("$baseUrlOld/list_product?api_key=$apiKeyOld");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_TIMEOUT        => 12
            ]);
            $rawProducts = curl_exec($ch);
            curl_close($ch);
            $jsonProducts = json_decode($rawProducts, true);
            $prodList = $jsonProducts['data'] ?? (is_array($jsonProducts) ? $jsonProducts : []);

            if (is_array($prodList)) {
                foreach ($prodList as $p) {
                    if (!is_array($p)) continue;
                    $c = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? '')));
                    if ($c === $kode) {
                        $base = (int)($p['harga_modal'] ?? $p['harga_final'] ?? $p['harga'] ?? $p['price'] ?? 0);
                        $namaProduk = trim((string)($p['nama_produk'] ?? $p['nama'] ?? $p['keterangan'] ?? $kode));
                        if ($base > 0) {
                            $hargaFinal = $base + $userMarkup;
                        }
                        break;
                    }
                }
            }
        }

        if ($hargaFinal <= 0 && !empty($input['harga']) && (int)$input['harga'] > 0) {
            $hargaFinal = (int)$input['harga'];
            $namaProduk = trim((string)($input['nama'] ?? $kode));
        }

        if ($hargaFinal <= 0) {
            release_destination_lock($destLock);
            echo json_encode(['status' => false, 'message' => "Kode produk [$kode] tidak ditemukan atau sedang tidak aktif!"]);
            exit();
        }

        $isDedicatedUser = !empty($user['api1_private_mode'])
            || (($user['api1_mode'] ?? '') === 'private')
            || !empty($user['api1_private']['enabled']);

        // VALIDASI SALDO TERTAHAN PO DI SERVER (ANTI-SALDO KURANG)
        $allPo = load_all_preorders();
        $reservedPo = 0;
        foreach ($allPo as $poItem) {
            $sameOwner = (($poItem['user_id'] ?? '') === $user['id']) || (strtolower((string)($poItem['username'] ?? '')) === strtolower((string)$user['username']));
            if ($sameOwner && in_array(strtoupper((string)($poItem['status'] ?? '')), ['PENDING', 'PROSES'], true)) {
                $reservedPo += (int)($poItem['harga'] ?? 0);
            }
        }
        $sisaSaldo = (int)($user['saldo_akrab'] ?? $user['saldo'] ?? 0);
        if (!$isDedicatedUser) {
            $availSaldo = max(0, $sisaSaldo - $reservedPo);
            if ($availSaldo < $hargaFinal) {
                release_destination_lock($destLock);
                echo json_encode([
                    'status'  => false,
                    'message' => 'PO saldo dipotong ketika berhasil, tetapi saldo Anda tidak cukup untuk dimasukkan ke antrian PO.'
                ]);
                exit();
            }
        }

        $poRecord = [
            'trx_id'           => 'PO-' . time() . rand(100, 999),
            'refid_h2h'        => $refidH2H,
            'refid_pusat'      => '-',
            'user_id'          => $user['id'],
            'username'         => $user['username'],
            'nomorwa'          => $user['nomorwa'] ?? '',
            'server'           => 'preorder.php',
            'server_code'      => 'api1',
            'server_name'      => $isDedicatedUser ? 'Pre-Order Akrab Fresh (Dedicated)' : 'Pre-Order Akrab Fresh',
            'is_personal_khfy' => $isDedicatedUser,
            'is_dedicated'     => $isDedicatedUser,
            'wallet_used'      => 'akrab',
            'kode_produk'      => $kode,
            'produk_nama'      => $namaProduk,
            'target'           => $target,
            'harga'            => $hargaFinal,
            'status'           => 'PENDING',
            'is_preorder'      => true,
            'is_executed'      => false,
            'is_charged'       => false,
            'sn'               => 'Antrean Pre-Order (Menunggu Eksekusi Admin)',
            'message'          => 'Pre-Order berhasil dicatat. Saldo Anda belum dipotong dan akan otomatis dipotong saat pesanan sukses diproses Admin.',
            'callback_url'     => $user['callback_url'] ?? '',
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s'),
            'is_refunded'      => false
        ];
        save_user_transaction($user['id'], $poRecord);

        $allPo[] = [
            'ref_id'       => $refidH2H,
            'refid_trx'    => '',
            'user_id'      => $user['id'],
            'username'     => $user['username'],
            'nomorwa'      => $user['nomorwa'] ?? '',
            'is_dedicated' => $isDedicatedUser,
            'kode'         => $kode,
            'nama'         => $namaProduk,
            'target'       => $target,
            'harga'        => $hargaFinal,
            'status'       => 'PENDING',
            'is_executed'  => false,
            'is_charged'   => false,
            'sn'           => 'Menunggu Eksekusi Admin',
            'message'      => 'Antrean Pre-Order terdaftar (Saldo belum terpotong)',
            'created_at'   => date('Y-m-d H:i:s'),
            'created_time' => time(),
            'last_run_at'  => null,
            'executed_at'  => null,
            'executed_by'  => null,
            'is_refunded'  => false
        ];
        save_all_preorders($allPo);

        release_destination_lock($destLock);
        send_tele_po_notification($refidH2H, $user['username'], $kode, $target, $hargaFinal);

        echo json_encode([
            'status'     => true,
            'trx_status' => 'pending',
            'message'    => 'Pre-Order Akrab Fresh berhasil dicatat! Saldo Anda belum dipotong dan akan otomatis dipotong saat pesanan sukses diproses Admin.',
            'data'       => [
                'ref_id'       => $refidH2H,
                'kode'         => $kode,
                'nama'         => $namaProduk,
                'tujuan'       => $target,
                'harga'        => $hargaFinal,
                'status_trx'   => 'pending',
                'is_dedicated' => $isDedicatedUser,
                'is_charged'   => false,
                'sn'           => 'Menunggu Eksekusi Admin',
                'sisa_saldo'   => (int)$sisaSaldo
            ]
        ]);
        break;

    // ------------------------------------------------------
    // AKSI 1.1: MEMBER MENGAMBIL DAFTAR RIWAYAT PRE-ORDERNYA
    // ------------------------------------------------------
    case 'my_list':
        $apiKey       = $headers['X-API-KEY'] ?? ($input['api_key'] ?? '');
        $sessionToken = po_extract_session_token($headers, $input);
        $reqUsername  = trim((string)($input['username'] ?? ''));

        $user = null;
        if (!empty($apiKey)) {
            $user = validate_api_key($apiKey);
        }
        if (!$user && !empty($sessionToken)) {
            $allUsers = get_users_data();
            foreach ($allUsers as $u) {
                if (($u['session_token'] ?? '') === $sessionToken || ($u['admin_session_token'] ?? '') === $sessionToken) {
                    $user = $u;
                    break;
                }
            }
        }
        if (!$user && !empty($reqUsername)) {
            $userDir = resolve_user_dir_by_username($reqUsername);
            if ($userDir) {
                $user = read_user_from_dir($userDir);
            }
        }

        if (!$user) {
            http_response_code(401);
            echo json_encode(['status' => false, 'message' => 'Autentikasi gagal! Sesi login tidak valid.']);
            exit();
        }

        $allPo = load_all_preorders();
        $userPo = [];
        foreach ($allPo as $po) {
            if (($po['user_id'] ?? '') === $user['id'] || strtolower((string)($po['username'] ?? '')) === strtolower((string)$user['username'])) {
                $userPo[] = $po;
            }
        }

        usort($userPo, function($a, $b) {
            return ($b['created_time'] ?? 0) - ($a['created_time'] ?? 0);
        });

        echo json_encode([
            'status'     => true,
            'message'    => 'Riwayat Pre-Order berhasil diambil',
            'server_wib' => date('Y-m-d H:i:s'),
            'total'      => count($userPo),
            'data'       => $userPo
        ]);
        break;

    // ------------------------------------------------------
    // AKSI 2: ADMIN MENGAMBIL DAFTAR ANTREAN PRE-ORDER
    // ------------------------------------------------------
    case 'admin_list':
        $token = po_extract_session_token($headers, $input);
        $admin = check_admin_session_auth($token);
        if (!$admin) {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'Akses ditolak: Khusus Admin!']);
            exit();
        }

        $allPo = load_all_preorders();

        usort($allPo, function($a, $b) {
            return ($a['created_time'] ?? 0) - ($b['created_time'] ?? 0);
        });

        $dateFilter   = trim((string)($input['date'] ?? ''));
        $statusFilter = strtoupper(trim((string)($input['status'] ?? '')));

        $filtered = [];
        $queueNo = 1;
        foreach ($allPo as $po) {
            $poDate = substr((string)($po['created_at'] ?? ''), 0, 10);
            if (!empty($dateFilter) && $dateFilter !== 'all' && $poDate !== $dateFilter) {
                continue;
            }
            $st = strtoupper((string)($po['status'] ?? 'PENDING'));
            if (!empty($statusFilter) && $statusFilter !== 'ALL' && $st !== $statusFilter) {
                continue;
            }

            $po['queue_no'] = $queueNo++;
            $filtered[] = $po;
        }

        echo json_encode([
            'status'     => true,
            'message'    => 'Daftar Pre-Order berhasil diambil',
            'server_wib' => date('Y-m-d H:i:s'),
            'total'      => count($filtered),
            'data'       => $filtered
        ]);
        break;

    // ------------------------------------------------------
    // AKSI 3: ADMIN RUN (SMART ROUTING & ANTI-DOUBLE RUN LOCK)
    // ------------------------------------------------------
    case 'admin_run':
        $token = po_extract_session_token($headers, $input);
        $admin = check_admin_session_auth($token);
        if (!$admin) {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'Akses ditolak: Khusus Admin!']);
            exit();
        }

        $refid = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        if (empty($refid)) {
            echo json_encode(['status' => false, 'message' => 'RefID Pre-Order wajib diisi!']);
            exit();
        }

        $runLock = acquire_idempotency_lock('po_run', $refid);
        if (!$runLock) {
            http_response_code(409);
            echo json_encode(['status' => false, 'message' => 'Pesanan ini sedang dieksekusi ke server pusat! Mohon tunggu sejenak.']);
            exit();
        }

        $allPo = load_all_preorders();
        $targetPo = null;
        foreach ($allPo as $po) {
            if (($po['ref_id'] ?? '') === $refid) {
                $targetPo = $po;
                break;
            }
        }

        if (!$targetPo) {
            release_idempotency_lock($runLock);
            echo json_encode(['status' => false, 'message' => 'Data antrean Pre-Order tidak ditemukan!']);
            exit();
        }

        if (strtoupper((string)$targetPo['status']) === 'BERHASIL') {
            release_idempotency_lock($runLock);
            echo json_encode(['status' => false, 'message' => 'Pesanan ini sudah sukses sebelumnya!']);
            exit();
        }

        if (strtoupper((string)$targetPo['status']) === 'PENDING' && !empty($targetPo['is_executed']) && !empty($targetPo['refid_trx'])) {
            release_idempotency_lock($runLock);
            echo json_encode([
                'status'    => false,
                'is_locked' => true,
                'message'   => "Tombol RUN terkunci! Pesanan ini sedang dalam antrean pemrosesan di server pusat (RefID Trx: {$targetPo['refid_trx']}). Silakan gunakan tombol 'Cek Status' sampai status transaksi final (BERHASIL atau GAGAL)."
            ]);
            exit();
        }

        $targetUserId = $targetPo['user_id'];
        $userDir = resolve_user_dir_by_id($targetUserId);
        $uData   = $userDir ? read_user_from_dir($userDir) : null;
        if (!$uData) {
            release_idempotency_lock($runLock);
            echo json_encode(['status' => false, 'message' => 'Akun pemilik PO tidak ditemukan di sistem!']);
            exit();
        }

        $cfg = preorder_resolve_upstream_cfg($uData);
        $isDedicated = !empty($cfg['is_dedicated']);
        $hargaPO     = (int)($targetPo['harga'] ?? 0);

        if (!$isDedicated) {
            $userSaldo = (int)($uData['saldo_akrab'] ?? $uData['saldo'] ?? 0);
            if ($userSaldo < $hargaPO) {
                release_idempotency_lock($runLock);
                echo json_encode([
                    'status'  => false,
                    'message' => "Saldo akun mitra @" . ($uData['username'] ?? 'user') . " tidak mencukupi untuk memproses PO ini! Sisa Saldo: Rp " . number_format($userSaldo, 0, ',', '.') . ", Butuh: Rp " . number_format($hargaPO, 0, ',', '.') . ". Pesanan tidak dieksekusi dan tetap tertahan di PENDING."
                ]);
                exit();
            }
        } else {
            $liveSaldoKhfy = preorder_get_live_khfy_balance($cfg);
            if ($liveSaldoKhfy !== null && $liveSaldoKhfy < $hargaPO) {
                release_idempotency_lock($runLock);
                echo json_encode([
                    'status'  => false,
                    'message' => "Saldo KHFY Dedicated akun mitra @" . ($uData['username'] ?? 'user') . " tidak mencukupi! Sisa Saldo KHFY: Rp " . number_format($liveSaldoKhfy, 0, ',', '.') . ", Butuh: Rp " . number_format($hargaPO, 0, ',', '.') . ". Harap minta mitra topup akun dedicated terlebih dahulu. Pesanan tetap tertahan di PENDING."
                ]);
                exit();
            }
        }

        $prefixTujuan = substr((string)$targetPo['target'], 0, 4);
        $random7Digit = str_pad((string)mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
        $refidPusat   = "KF-{$prefixTujuan}-{$random7Digit}";

        $overrideSku = strtoupper(trim((string)($input['override_kode'] ?? $input['kode_produk'] ?? '')));
        $execSku     = (!empty($overrideSku)) ? $overrideSku : $targetPo['kode'];

        $upstreamSku = $execSku;
        if (function_exists('find_virtual_product_api1')) {
            $vItem = find_virtual_product_api1($execSku);
            if ($vItem) {
                $upstreamSku = strtoupper(trim((string)($vItem['kode_produk_tujuan'] ?? $vItem['target_kode'] ?? $execSku)));
            }
        }

        $orderPayload = [
            "req"          => "topup",
            "kodereseller" => $cfg['kodereseller'],
            "produk"       => $upstreamSku,
            "msisdn"       => $targetPo['target'],
            "reffid"       => $refidPusat,
            "time"         => date('His'),
            "pin"          => $cfg['pin'],
            "password"     => $cfg['password']
        ];

        $rawRes  = preorder_send_curl_khfy($cfg['baseUrlNew'], $orderPayload);
        $resJson = json_decode($rawRes, true);

        $rawMsgText = is_array($resJson) ? ($resJson['body_respon'] ?? $resJson['message'] ?? $resJson['msg'] ?? '') : (string)$rawRes;
        $statusPusat = preorder_detect_api1_status($resJson, $rawMsgText);

        $cleanMsg = clean_api_message($rawMsgText ?: 'Order diterima pusat');
        $rawSn    = clean_api_message($resJson['sn'] ?? $resJson['serial_number'] ?? '-');
        $hasRealSn = is_real_sn($rawSn);

        $userTrx = find_transaction_by_any_refid($targetUserId, $refid);

        if ($statusPusat === 'BERHASIL' && $hasRealSn) {
            if (!$isDedicated) {
                ledger_charge($targetUserId, $hargaPO, [
                    'jenis'       => 'PEMBELIAN',
                    'wallet'      => 'akrab',
                    'refid'       => $refid,
                    'refid_pusat' => $refidPusat,
                    'kode_produk' => $targetPo['kode'],
                    'target'      => $targetPo['target'],
                    'server'      => 'api1',
                    'status'      => 'BERHASIL',
                    'keterangan'  => 'Pelunasan Pre-Order ' . $targetPo['nama'] . ' (' . $targetPo['target'] . ')',
                    'catatan'     => 'Pre-Order Sukses dieksekusi Admin @' . $admin['username'],
                    'admin'       => $admin['username']
                ]);
            } else {
                if (function_exists('sync_dedicated_khfy_balance')) {
                    sync_dedicated_khfy_balance($uData, $cfg, $rawMsgText);
                }
            }

            $updateFields = [
                'status'        => 'BERHASIL',
                'sn'            => $rawSn,
                'message'       => $cleanMsg,
                'refid_trx'     => $refidPusat,
                'kode_eksekusi' => $execSku,
                'is_executed'   => true,
                'is_charged'    => true,
                'executed_at'   => date('Y-m-d H:i:s'),
                'executed_by'   => $admin['username']
            ];
            if ($execSku !== $targetPo['kode']) {
                $updateFields['message'] .= " [SKU Ditukar Admin: {$targetPo['kode']} -> {$execSku}]";
            }
            update_single_preorder_record($refid, $updateFields);

            if ($userTrx) {
                $userTrx = array_merge($userTrx, $updateFields);
                $userTrx['refid_pusat'] = $refidPusat;
                save_user_transaction($targetUserId, $userTrx);

                if (!empty($uData['callback_url'])) {
                    dispatch_reseller_callback($uData, $userTrx);
                }
            }

            release_idempotency_lock($runLock);
            echo json_encode([
                'status'        => true,
                'po_status'     => 'BERHASIL',
                'message'       => 'Eksekusi Pre-Order BERHASIL! SN Resmi: ' . $rawSn . '. Saldo mitra telah berhasil dipotong.',
                'sn'            => $rawSn,
                'kode_eksekusi' => $execSku,
                'raw_message'   => $cleanMsg
            ]);
            exit();

        } elseif ($statusPusat === 'PENDING' || (!$hasRealSn && $statusPusat !== 'GAGAL')) {
            $msgNote = "[Pusat @" . date('H:i:s') . "] " . $cleanMsg;
            if ($execSku !== $targetPo['kode']) {
                $msgNote .= " [Target SKU: {$execSku}]";
            }
            $updateFields = [
                'status'        => 'PENDING',
                'sn'            => 'Sedang Diproses Pusat (Menunggu SN)',
                'message'       => $msgNote,
                'refid_trx'     => $refidPusat,
                'kode_eksekusi' => $execSku,
                'is_executed'   => true,
                'is_charged'    => false,
                'last_run_at'   => date('Y-m-d H:i:s'),
                'last_run_by'   => $admin['username']
            ];
            update_single_preorder_record($refid, $updateFields);

            if ($userTrx) {
                $userTrx['sn']            = 'Sedang Diproses Pusat (Menunggu SN)';
                $userTrx['message']       = "Order telah diteruskan ke server pusat oleh Admin: {$cleanMsg}";
                $userTrx['refid_trx']     = $refidPusat;
                $userTrx['refid_pusat']   = $refidPusat;
                $userTrx['kode_eksekusi'] = $execSku;
                $userTrx['is_executed']   = true;
                $userTrx['is_charged']    = false;
                save_user_transaction($targetUserId, $userTrx);
            }

            release_idempotency_lock($runLock);
            echo json_encode([
                'status'        => true,
                'po_status'     => 'PENDING',
                'is_locked'     => true,
                'message'       => 'Order berhasil diteruskan ke pusat: ' . $cleanMsg . '. Status PENDING menunggu SN resmi terbit. Tombol RUN dikunci.',
                'sn'            => 'Sedang Diproses Pusat',
                'kode_eksekusi' => $execSku,
                'raw_message'   => $cleanMsg
            ]);
            exit();

        } else {
            $updateFields = [
                'status'        => 'PENDING',
                'sn'            => 'Menunggu Eksekusi (Sempat Gagal)',
                'message'       => 'Percobaan RUN Gagal: ' . $cleanMsg . ' (Pesanan tetap PENDING)',
                'refid_trx'     => '',
                'kode_eksekusi' => $execSku,
                'is_executed'   => false,
                'is_charged'    => false,
                'updated_at'    => date('Y-m-d H:i:s')
            ];
            update_single_preorder_record($refid, $updateFields);

            if ($userTrx) {
                $userTrx = array_merge($userTrx, $updateFields);
                $userTrx['refid_pusat'] = '-';
                save_user_transaction($targetUserId, $userTrx);
            }

            release_idempotency_lock($runLock);
            echo json_encode([
                'status'        => false,
                'po_status'     => 'PENDING',
                'message'       => 'Percobaan RUN Gagal Pusat: ' . $cleanMsg . '. Pesanan tetap tertahan di PENDING agar dapat dicoba lagi.',
                'sn'            => 'Menunggu Eksekusi (Sempat Gagal)',
                'kode_eksekusi' => $execSku,
                'raw_message'   => $cleanMsg
            ]);
            exit();
        }
        break;

    // ------------------------------------------------------
    // AKSI 4: ADMIN SINKRONISASI STATUS KE PUSAT (SMART DETECTOR)
    // ------------------------------------------------------
    case 'admin_check_status':
        $token = po_extract_session_token($headers, $input);
        $admin = check_admin_session_auth($token);
        if (!$admin) {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'Akses ditolak: Khusus Admin!']);
            exit();
        }

        $refid = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        $allPo = load_all_preorders();
        $targetPo = null;
        foreach ($allPo as $po) {
            if (($po['ref_id'] ?? '') === $refid) {
                $targetPo = $po;
                break;
            }
        }

        if (!$targetPo) {
            echo json_encode(['status' => false, 'message' => 'Data antrean Pre-Order tidak ditemukan!']);
            exit();
        }

        if (empty($targetPo['is_executed']) || empty($targetPo['refid_trx'])) {
            echo json_encode([
                'status'    => true,
                'po_status' => 'PENDING',
                'sn'        => 'Menunggu Eksekusi Admin',
                'message'   => 'Pesanan ini belum pernah di-RUN ke server pusat. Status tetap PENDING.',
                'data'      => $targetPo
            ]);
            exit();
        }

        $targetUserId = $targetPo['user_id'];
        $userDir = resolve_user_dir_by_id($targetUserId);
        $uData   = $userDir ? read_user_from_dir($userDir) : null;
        $cfg     = preorder_resolve_upstream_cfg($uData);
        $isDedicated = !empty($cfg['is_dedicated']);
        $hargaPO     = (int)($targetPo['harga'] ?? 0);

        $checkRef = $targetPo['refid_trx'];
        $rawRes   = preorder_query_khfy_status($cfg, $checkRef);

        if (!$rawRes || !is_array($rawRes)) {
            echo json_encode([
                'status'    => true,
                'po_status' => $targetPo['status'],
                'sn'        => $targetPo['sn'],
                'message'   => $targetPo['message'] . ' (Gagal menghubungi server upstream status)',
                'data'      => $targetPo
            ]);
            exit();
        }

        $targetItem = (isset($rawRes['data'][0]) && is_array($rawRes['data'][0])) ? $rawRes['data'][0] : ($rawRes['data'] ?? $rawRes);
        $msgText = $targetItem['raw_response']
            ?? $targetItem['keterangan']
            ?? $targetItem['message']
            ?? $targetItem['msg']
            ?? json_encode($rawRes);

        $currSt = preorder_detect_api1_status($rawRes, $msgText);
        $currSn = clean_api_message($targetItem['sn'] ?? $targetItem['serial_number'] ?? '-');
        $currMsg = clean_api_message($msgText);

        $userTrx = find_transaction_by_any_refid($targetUserId, $refid);

        if ($currSt === 'BERHASIL' && is_real_sn($currSn)) {
            if (empty($targetPo['is_charged'])) {
                if (!$isDedicated) {
                    ledger_charge($targetUserId, $hargaPO, [
                        'jenis'       => 'PEMBELIAN',
                        'wallet'      => 'akrab',
                        'refid'       => $refid,
                        'refid_pusat' => $checkRef,
                        'kode_produk' => $targetPo['kode'],
                        'target'      => $targetPo['target'],
                        'server'      => 'api1',
                        'status'      => 'BERHASIL',
                        'keterangan'  => 'Pelunasan Pre-Order ' . $targetPo['nama'] . ' (' . $targetPo['target'] . ')',
                        'catatan'     => 'Pre-Order Sukses terverifikasi pusat',
                        'admin'       => $admin['username']
                    ]);
                } else {
                    if (function_exists('sync_dedicated_khfy_balance')) {
                        sync_dedicated_khfy_balance($uData, $cfg, $msgText);
                    }
                }
            }

            $updateFields = [
                'status'      => 'BERHASIL',
                'sn'          => $currSn,
                'message'     => $currMsg ?: 'Transaksi Berhasil dari Server Pusat',
                'is_charged'  => true,
                'executed_at' => date('Y-m-d H:i:s'),
                'executed_by' => $admin['username']
            ];
            update_single_preorder_record($refid, $updateFields);

            if ($userTrx) {
                $userTrx = array_merge($userTrx, $updateFields);
                $userTrx['refid_pusat'] = $checkRef;
                save_user_transaction($targetUserId, $userTrx);

                if ($uData && !empty($uData['callback_url'])) {
                    dispatch_reseller_callback($uData, $userTrx);
                }
            }

            echo json_encode([
                'status'       => true,
                'po_status'    => 'BERHASIL',
                'sn'           => $currSn,
                'message'      => 'Pusat mengonfirmasi BERHASIL! SN: ' . $currSn,
                'raw_response' => $rawRes
            ]);
            exit();

        } elseif ($currSt === 'GAGAL') {
            if (!empty($targetPo['is_charged']) && empty($targetPo['is_refunded']) && $hargaPO > 0) {
                if (!$isDedicated) {
                    ledger_refund($targetUserId, $hargaPO, [
                        'refid'       => $refid,
                        'refid_pusat' => $checkRef,
                        'wallet'      => 'akrab',
                        'kode_produk' => $targetPo['kode'],
                        'target'      => $targetPo['target'],
                        'server'      => 'api1',
                        'status'      => 'GAGAL',
                        'keterangan'  => 'Refund Pre-Order ' . $targetPo['kode'],
                        'catatan'     => 'Hasil cek status pusat GAGAL: ' . $currMsg,
                        'admin'       => $admin['username']
                    ]);
                }
                $targetPo['is_refunded'] = true;
            }

            $updateFields = [
                'status'      => 'GAGAL',
                'sn'          => $currSn ?: 'Gagal dari Pusat',
                'message'     => 'Status Pusat GAGAL: ' . $currMsg,
                'is_refunded' => !empty($targetPo['is_charged']),
                'updated_at'  => date('Y-m-d H:i:s')
            ];
            update_single_preorder_record($refid, $updateFields);

            if ($userTrx) {
                $userTrx = array_merge($userTrx, $updateFields);
                save_user_transaction($targetUserId, $userTrx);

                if ($uData && !empty($uData['callback_url'])) {
                    dispatch_reseller_callback($uData, $userTrx);
                }
            }

            echo json_encode([
                'status'       => true,
                'po_status'    => 'GAGAL',
                'sn'           => $currSn ?: 'Gagal dari Pusat',
                'message'      => 'Pusat mengonfirmasi GAGAL: ' . $currMsg,
                'raw_response' => $rawRes
            ]);
            exit();
        }

        echo json_encode([
            'status'       => true,
            'po_status'    => 'PENDING',
            'sn'           => $currSn ?: $targetPo['sn'],
            'message'      => $currMsg ?: $targetPo['message'],
            'raw_response' => $rawRes
        ]);
        break;

    // ------------------------------------------------------
    // AKSI 5: ADMIN UBAH STATUS PRE-ORDER MANUAL
    // ------------------------------------------------------
    case 'admin_manual_status':
        $token = po_extract_session_token($headers, $input);
        $admin = check_admin_session_auth($token);
        if (!$admin) {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'Akses ditolak: Khusus Admin!']);
            exit();
        }

        $refid     = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        $newStatus = strtoupper(trim((string)($input['new_status'] ?? 'PENDING')));
        $newSn     = trim((string)($input['new_sn'] ?? ''));

        if (!in_array($newStatus, ['PENDING', 'BERHASIL', 'GAGAL'], true)) {
            echo json_encode(['status' => false, 'message' => 'Status baru tidak valid! Pilih PENDING, BERHASIL, atau GAGAL.']);
            exit();
        }

        $allPo = load_all_preorders();
        $targetPo = null;
        foreach ($allPo as $po) {
            if (($po['ref_id'] ?? '') === $refid) {
                $targetPo = $po;
                break;
            }
        }

        if (!$targetPo) {
            echo json_encode(['status' => false, 'message' => 'Data antrean Pre-Order tidak ditemukan!']);
            exit();
        }

        $targetUserId = $targetPo['user_id'];
        $userDir = resolve_user_dir_by_id($targetUserId);
        $uData   = $userDir ? read_user_from_dir($userDir) : null;
        $isDedicated = !empty($targetPo['is_dedicated']);
        $hargaPO     = (int)($targetPo['harga'] ?? 0);

        $snFinal = '';
        if ($newStatus === 'BERHASIL') {
            $snFinal = !empty($newSn) ? $newSn : ('SN-MANUAL-' . date('YmdHis'));
            if (empty($targetPo['is_charged']) && !$isDedicated && $hargaPO > 0) {
                ledger_charge($targetUserId, $hargaPO, [
                    'jenis'       => 'PEMBELIAN',
                    'wallet'      => 'akrab',
                    'refid'       => $refid,
                    'refid_pusat' => $targetPo['refid_trx'] ?? '',
                    'kode_produk' => $targetPo['kode'],
                    'target'      => $targetPo['target'],
                    'server'      => 'api1',
                    'status'      => 'BERHASIL',
                    'keterangan'  => 'Pelunasan Pre-Order ' . $targetPo['nama'],
                    'catatan'     => "Diubah manual BERHASIL oleh Admin @{$admin['username']}",
                    'admin'       => $admin['username']
                ]);
            }
            $targetPo['is_charged'] = true;
        } elseif ($newStatus === 'GAGAL') {
            $snFinal = 'Gagal (Dibatalkan Admin)';
            if (!empty($targetPo['is_charged']) && empty($targetPo['is_refunded']) && !$isDedicated && $hargaPO > 0) {
                ledger_refund($targetUserId, $hargaPO, [
                    'refid'       => $refid,
                    'refid_pusat' => $targetPo['refid_trx'] ?? '',
                    'wallet'      => 'akrab',
                    'kode_produk' => $targetPo['kode'],
                    'target'      => $targetPo['target'],
                    'server'      => 'api1',
                    'status'      => 'GAGAL',
                    'keterangan'  => 'Refund Pre-Order ' . $targetPo['kode'],
                    'catatan'     => "Diubah manual GAGAL oleh Admin @{$admin['username']}",
                    'admin'       => $admin['username']
                ]);
                $targetPo['is_refunded'] = true;
            }
        } else {
            $snFinal = 'Menunggu Eksekusi Admin';
            $targetPo['is_executed'] = false;
            $targetPo['refid_trx']   = '';
        }

        $updateFields = [
            'status'      => $newStatus,
            'sn'          => $snFinal,
            'message'     => "Status diubah manual menjadi {$newStatus} oleh Admin @{$admin['username']}",
            'is_charged'  => !empty($targetPo['is_charged']),
            'is_refunded' => !empty($targetPo['is_refunded']),
            'executed_by' => $admin['username'],
            'updated_at'  => date('Y-m-d H:i:s')
        ];
        if ($newStatus === 'BERHASIL') {
            $updateFields['executed_at'] = date('Y-m-d H:i:s');
        } elseif ($newStatus === 'PENDING') {
            $updateFields['executed_at'] = null;
            $updateFields['refid_trx']   = '';
            $updateFields['is_executed'] = false;
        }

        update_single_preorder_record($refid, $updateFields);

        $userTrx = find_transaction_by_any_refid($targetUserId, $refid);
        if ($userTrx) {
            $userTrx['status']          = $newStatus;
            $userTrx['sn']              = $snFinal;
            $userTrx['message']         = $updateFields['message'];
            $userTrx['status_override'] = true;
            $userTrx['updated_at']      = date('Y-m-d H:i:s');
            save_user_transaction($targetUserId, $userTrx);
        }

        echo json_encode([
            'status'     => true,
            'message'    => "Status antrean {$refid} berhasil diubah menjadi {$newStatus}!",
            'po_status'  => $newStatus,
            'sn'         => $snFinal
        ]);
        break;

    // ------------------------------------------------------
    // AKSI 6: ADMIN BATALKAN & REFUND OTOMATIS (POST-DEDUCTION SAFE)
    // ------------------------------------------------------
    case 'admin_cancel':
        $token = po_extract_session_token($headers, $input);
        $admin = check_admin_session_auth($token);
        if (!$admin) {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'Akses ditolak: Khusus Admin!']);
            exit();
        }

        $refid = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        $alasan = trim((string)($input['alasan'] ?? 'Dibatalkan oleh Admin (Stok Kosong Permanen)'));

        if (empty($refid)) {
            echo json_encode(['status' => false, 'message' => 'RefID Pre-Order wajib diisi!']);
            exit();
        }

        $allPo = load_all_preorders();
        $targetPo = null;
        foreach ($allPo as $po) {
            if (($po['ref_id'] ?? '') === $refid) {
                $targetPo = $po;
                break;
            }
        }

        if (!$targetPo) {
            echo json_encode(['status' => false, 'message' => 'Data antrean Pre-Order tidak ditemukan!']);
            exit();
        }

        if (strtoupper((string)$targetPo['status']) === 'BERHASIL') {
            echo json_encode(['status' => false, 'message' => 'Pre-Order ini sudah berhasil diproses, tidak dapat dibatalkan!']);
            exit();
        }

        if (strtoupper((string)$targetPo['status']) === 'GAGAL') {
            echo json_encode(['status' => false, 'message' => 'Pre-Order ini sudah dibatalkan sebelumnya!']);
            exit();
        }

        $harga = (int)($targetPo['harga'] ?? 0);
        $userId = $targetPo['user_id'];
        $isDedicated = !empty($targetPo['is_dedicated']);
        $isCharged = !empty($targetPo['is_charged']);
        $refundedAmount = 0;

        if ($isCharged && empty($targetPo['is_refunded']) && !$isDedicated && $harga > 0) {
            ledger_refund($userId, $harga, [
                'refid'       => $refid,
                'refid_pusat' => $targetPo['refid_trx'] ?? '',
                'wallet'      => 'akrab',
                'kode_produk' => $targetPo['kode'],
                'target'      => $targetPo['target'],
                'server'      => 'api1',
                'status'      => 'GAGAL',
                'keterangan'  => "Refund Pre-Order {$targetPo['kode']} ({$targetPo['target']})",
                'catatan'     => "Pembatalan manual oleh Admin @{$admin['username']}: {$alasan}",
                'admin'       => $admin['username']
            ]);
            $refundedAmount = $harga;
        }

        $snText = $isCharged ? 'Dibatalkan & Saldo Dikembalikan' : 'Dibatalkan (Saldo Tidak Terpotong)';
        $updateFields = [
            'status'       => 'GAGAL',
            'sn'           => $snText,
            'message'      => "Pre-Order Dibatalkan Admin: {$alasan}",
            'is_refunded'  => ($refundedAmount > 0),
            'canceled_at'  => date('Y-m-d H:i:s'),
            'canceled_by'  => $admin['username']
        ];
        update_single_preorder_record($refid, $updateFields);

        $userTrx = find_transaction_by_any_refid($userId, $refid);
        if ($userTrx) {
            $userTrx = array_merge($userTrx, $updateFields);
            save_user_transaction($userId, $userTrx);

            $userDir = resolve_user_dir_by_id($userId);
            $uData   = $userDir ? read_user_from_dir($userDir) : null;
            if ($uData && !empty($uData['callback_url'])) {
                dispatch_reseller_callback($uData, $userTrx);
            }
        }

        echo json_encode([
            'status'     => true,
            'message'    => ($refundedAmount > 0)
                ? 'Pre-Order berhasil dibatalkan dan saldo Rp ' . number_format($refundedAmount, 0, ',', '.') . ' telah dikembalikan ke akun mitra.'
                : 'Pre-Order berhasil dibatalkan. Saldo mitra tidak terpotong karena pesanan belum berhasil diproses.',
            'ref_id'     => $refid,
            'refunded'   => $refundedAmount
        ]);
        break;

    // ------------------------------------------------------
    // AKSI 7: STATUS PENGECEKAN MEMBER
    // ------------------------------------------------------
    case 'status':
        $refid = trim((string)($input['refid'] ?? $input['ref_id'] ?? ''));
        if (!$refid) {
            echo json_encode(['status' => false, 'message' => 'Parameter refid wajib diisi']);
            exit();
        }

        $allPo = load_all_preorders();
        $targetPo = null;
        foreach ($allPo as $po) {
            if (($po['ref_id'] ?? '') === $refid) {
                $targetPo = $po;
                break;
            }
        }

        if (!$targetPo) {
            echo json_encode(['status' => false, 'message' => 'Data Pre-Order tidak ditemukan']);
            exit();
        }

        $st = strtoupper((string)$targetPo['status']);
        echo json_encode([
            'status'     => ($st === 'BERHASIL' || $st === 'PENDING'),
            'message'    => 'Status Pre-Order',
            'data'       => [
                'ref_id'       => $targetPo['ref_id'],
                'kode'         => $targetPo['kode'],
                'tujuan'       => $targetPo['target'],
                'harga'        => (int)$targetPo['harga'],
                'status_trx'   => strtolower($st),
                'is_dedicated' => !empty($targetPo['is_dedicated']),
                'sn'           => clean_api_message($targetPo['sn'] ?? '-'),
                'keterangan'   => clean_api_message($targetPo['message'] ?? '-')
            ]
        ]);
        break;

    // ------------------------------------------------------
    // AKSI 8: MEMBER MEMBATALKAN PO MANDIRI (ANTI-GHOST REFUND)
    // ------------------------------------------------------
    case 'cancel':
        $sessionToken = po_extract_session_token($headers, $input);
        $apiKey       = $headers['X-API-KEY'] ?? ($input['api_key'] ?? '');
        $reqUser      = trim((string)($input['username'] ?? ''));

        $user = null;
        if (!empty($sessionToken)) {
            $allUsers = get_users_data();
            foreach ($allUsers as $u) {
                if (($u['session_token'] ?? '') === $sessionToken) {
                    $user = $u;
                    break;
                }
            }
        }
        if (!$user && !empty($apiKey)) {
            $user = validate_api_key($apiKey);
        }
        if (!$user && !empty($reqUser)) {
            $userDir = resolve_user_dir_by_username($reqUser);
            if ($userDir) $user = read_user_from_dir($userDir);
        }

        if (!$user) {
            http_response_code(401);
            echo json_encode(['status' => false, 'message' => 'Autentikasi gagal! Sesi login tidak valid.']);
            exit();
        }

        $refid = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        if (empty($refid)) {
            echo json_encode(['status' => false, 'message' => 'RefID Pre-Order wajib diisi!']);
            exit();
        }

        $cancelLock = acquire_idempotency_lock('po_cancel', $refid);
        if (!$cancelLock) {
            http_response_code(409);
            echo json_encode(['status' => false, 'message' => 'Permintaan pembatalan sedang diproses server!']);
            exit();
        }

        $allPo = load_all_preorders();
        $targetPo = null;
        foreach ($allPo as $po) {
            if (($po['ref_id'] ?? '') === $refid) {
                $targetPo = $po;
                break;
            }
        }

        if (!$targetPo || ($targetPo['user_id'] !== $user['id'] && strtolower((string)$targetPo['username']) !== strtolower((string)$user['username']))) {
            release_idempotency_lock($cancelLock);
            echo json_encode(['status' => false, 'message' => 'Data antrean Pre-Order tidak ditemukan atau bukan milik Anda!']);
            exit();
        }

        if (strtoupper((string)$targetPo['status']) !== 'PENDING') {
            release_idempotency_lock($cancelLock);
            echo json_encode(['status' => false, 'message' => 'Pre-Order sudah dieksekusi atau tidak dapat dibatalkan lagi.']);
            exit();
        }

        $harga = (int)($targetPo['harga'] ?? 0);
        $isCharged = !empty($targetPo['is_charged']);
        $isDedicated = !empty($targetPo['is_dedicated']);
        $refundedAmount = 0;

        if ($isCharged && empty($targetPo['is_refunded']) && !$isDedicated && $harga > 0) {
            ledger_refund($user['id'], $harga, [
                'refid'       => $refid,
                'refid_pusat' => $targetPo['refid_trx'] ?? '',
                'wallet'      => 'akrab',
                'kode_produk' => $targetPo['kode'],
                'target'      => $targetPo['target'],
                'server'      => 'api1',
                'status'      => 'GAGAL',
                'keterangan'  => "Refund Batal Pre-Order {$targetPo['kode']} ({$targetPo['target']})",
                'catatan'     => "Dibatalkan mandiri oleh Member",
                'admin'       => 'Sistem'
            ]);
            $refundedAmount = $harga;
        }

        $snText = $isCharged ? 'Dibatalkan oleh Member (Refund Sukses)' : 'Dibatalkan oleh Member (Saldo Tidak Terpotong)';
        $updateFields = [
            'status'       => 'GAGAL',
            'sn'           => $snText,
            'message'      => "Pre-Order dibatalkan mandiri oleh Member",
            'is_refunded'  => ($refundedAmount > 0),
            'canceled_at'  => date('Y-m-d H:i:s'),
            'canceled_by'  => $user['username']
        ];
        update_single_preorder_record($refid, $updateFields);

        $userTrx = find_transaction_by_any_refid($user['id'], $refid);
        if ($userTrx) {
            $userTrx = array_merge($userTrx, $updateFields);
            save_user_transaction($user['id'], $userTrx);
        }

        release_idempotency_lock($cancelLock);
        echo json_encode([
            'status'   => true,
            'message'  => ($refundedAmount > 0)
                ? 'Pre-Order berhasil dibatalkan. Saldo Rp ' . number_format($refundedAmount, 0, ',', '.') . ' telah dikembalikan.'
                : 'Pre-Order berhasil dibatalkan. Saldo Anda tidak terpotong karena pesanan belum berhasil diproses.',
            'ref_id'   => $refid,
            'refunded' => $refundedAmount
        ]);
        break;

    default:
        echo json_encode(['status' => false, 'message' => 'Aksi tidak dikenal pada API Pre-Order']);
        break;
}