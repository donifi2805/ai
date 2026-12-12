<?php
// public_html/api/sysdatabase/auth.php - Multi-Tier Account Engine (Admin, Seller, Reseller), Dynamic Markup Synchronizer, 4-Wallet Isolated Engine (API 1, 2, 3, 4), Dedicated Upstream Engine, Webhook Manager, Telegram Notification Hub, Permanent 404 Block Engine & Enforced Member E2EE
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY, X-Client-Secure, X-Session-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/auth_helper.php';

$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;

// AUTO-UNWRAP SECURE ENCRYPTED PAYLOAD
if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers     = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
$headerToken = trim((string)($headers['X-SESSION-TOKEN'] ?? ($_SERVER['HTTP_X_SESSION_TOKEN'] ?? '')));
$action      = trim((string)($input['action'] ?? $_GET['action'] ?? ''));

function auth_respond_secure($data, $httpCode = 200, $explicitSid = null) {
    if (ob_get_length()) ob_clean();
    http_response_code($httpCode);
    if (function_exists('dt17_sec_encrypt')) {
        $sid = ($explicitSid !== null && $explicitSid !== '')
            ? (string)$explicitSid
            : (defined('DT17_ACTIVE_SID') ? DT17_ACTIVE_SID : '');
        echo json_encode(dt17_sec_encrypt($data, $sid), JSON_UNESCAPED_SLASHES);
    } else {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

function auth_is_secure_client_header($headers) {
    return defined('DT17_CLIENT_ENCRYPTED')
        || !empty($headers['X-CLIENT-SECURE'])
        || !empty($_SERVER['HTTP_X_CLIENT_SECURE']);
}

function get_blocked_404_ips_file() {
    $dir = dirname(__DIR__, 2) . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir . '/blocked_404_ips.json';
}

function load_blocked_404_ips() {
    $file = get_blocked_404_ips_file();
    if (!file_exists($file)) return [];
    $data = json_decode(@file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function save_blocked_404_ips($map) {
    $file = get_blocked_404_ips_file();
    $fp = @fopen($file, 'c+');
    if ($fp && @flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    if ($fp) @fclose($fp);
    return true;
}

function check_admin_access($sessionToken) {
    if (empty($sessionToken)) return false;
    $users = get_users_data();
    foreach ($users as $u) {
        $admTok = $u['admin_session_token'] ?? '';
        $usrTok = $u['session_token'] ?? '';
        if ((($admTok && $admTok === $sessionToken) || ($usrTok && $usrTok === $sessionToken)) && ($u['role'] ?? '') === 'admin') {
            return true;
        }
    }
    return false;
}

function get_admin_name_by_token($sessionToken) {
    if (empty($sessionToken)) return 'admin';
    $users = get_users_data();
    foreach ($users as $u) {
        $admTok = $u['admin_session_token'] ?? '';
        $usrTok = $u['session_token'] ?? '';
        if ((($admTok && $admTok === $sessionToken) || ($usrTok && $usrTok === $sessionToken)) && ($u['role'] ?? '') === 'admin') {
            return $u['username'] ?? 'admin';
        }
    }
    return 'admin';
}

function normalize_user_response($u, $isAdmin = false) {
    if (!is_array($u)) return $u;
    unset($u['password']);
    if (empty($u['account_type'])) {
        $u['account_type'] = 'all';
    }

    $rawRole = strtolower(trim((string)($u['role'] ?? 'reseller')));
    if ($rawRole === 'admin') {
        $u['role'] = 'admin';
    } elseif ($rawRole === 'seller' || $rawRole === 'vip') {
        $u['role'] = 'seller';
    } else {
        $u['role'] = 'reseller';
    }

    $isAdminRole  = ($u['role'] === 'admin');
    $isSellerRole = ($u['role'] === 'seller');

    $u['saldo_akrab'] = (int)($u['saldo_akrab'] ?? $u['saldo'] ?? 0);
    $u['saldo_api2']  = (int)($u['saldo_api2'] ?? 0);
    $u['saldo_api3']  = (int)($u['saldo_api3'] ?? 0);
    $u['saldo_ppob']  = (int)($u['saldo_ppob'] ?? 0);

    $accType = strtolower((string)$u['account_type']);
    if ($accType === 'api2' || $accType === 'kaje') {
        $u['saldo'] = (int)$u['saldo_api2'];
    } elseif ($accType === 'api3' || $accType === 'ics') {
        $u['saldo'] = (int)$u['saldo_api3'];
    } elseif ($accType === 'ppob' || $accType === 'api4') {
        $u['saldo'] = (int)$u['saldo_ppob'];
    } else {
        $u['saldo'] = (int)$u['saldo_akrab'];
    }

    if (function_exists('get_user_allowed_apis')) {
        $u['allowed_apis'] = get_user_allowed_apis($u);
    } else {
        $u['allowed_apis'] = ['api1', 'api2', 'api3', 'api4'];
    }

    if ($isSellerRole) {
        if (!isset($u['markup_api1'])) $u['markup_api1'] = 0;
        if (!isset($u['markup_api2'])) $u['markup_api2'] = 0;
        if (!isset($u['markup_api3'])) $u['markup_api3'] = 0;
        if (!isset($u['markup_api4'])) $u['markup_api4'] = 150;
    } elseif ($isAdminRole) {
        if (!isset($u['markup_api1'])) $u['markup_api1'] = 0;
        if (!isset($u['markup_api2'])) $u['markup_api2'] = 0;
        if (!isset($u['markup_api3'])) $u['markup_api3'] = 0;
        if (!isset($u['markup_api4'])) $u['markup_api4'] = 0;
    } else {
        if (!isset($u['markup_api1'])) $u['markup_api1'] = 2000;
        if (!isset($u['markup_api2'])) $u['markup_api2'] = 1500;
        if (!isset($u['markup_api3'])) $u['markup_api3'] = 1000;
        if (!isset($u['markup_api4'])) $u['markup_api4'] = 250;
    }

    $isTokenVerified = (!empty($u['verified']) && ($u['verified'] === true || $u['verified'] === '1' || $u['verified'] === 1)) || $isAdminRole;
    $isEmailVerified = (!empty($u['email_verified']) && ($u['email_verified'] === true || $u['email_verified'] === '1' || $u['email_verified'] === 1)) || $isAdminRole;

    $u['verified']          = $isTokenVerified;
    $u['email_verified']    = $isEmailVerified;
    $u['profile_completed'] = !empty($u['profile_completed']);
    $u['block_404']         = !empty($u['block_404']) && !$isAdminRole;

    // Admin dan Seller VIP otomatis UNLOCKED untuk bot telegram
    $u['telebot_unlocked']  = (!empty($u['telebot_unlocked']) || $isAdminRole || $isSellerRole);

    if (!$isTokenVerified && !$isAdminRole) {
        $u['api_key'] = '';
    } else {
        $u['api_key'] = $u['api_key'] ?? '';
    }

    $u['callback_url'] = $u['callback_url'] ?? '';

    $u['api1_private_mode'] = !empty($u['api1_private_mode']) || (($u['api1_mode'] ?? '') === 'private') || !empty($u['api1_private']['enabled']);
    $u['is_dedicated']      = $u['api1_private_mode'];

    if (!$isAdmin && !$isAdminRole) {
        unset($u['api1_private']);
    } else {
        if (!isset($u['api1_private']) || !is_array($u['api1_private'])) {
            $u['api1_private'] = [
                'enabled'        => false,
                'kodereseller'   => '',
                'pin'            => '',
                'password'       => '',
                'baseUrlNew'     => 'http://213.163.206.110:3333/api',
                'baseUrlOld'     => 'https://panel.khfy-store.com/api_v2',
                'apiKeyOld'      => '',
                'apiKeyStatus'   => '',
                'stockUrl'       => 'https://panel.khfy-store.com/api_v3/cek_stock_akrab',
                'hiddenProducts' => []
            ];
        }
    }

    return $u;
}

function get_virtual_products_file_auth() {
    $dir = dirname(__DIR__, 2) . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir . '/virtual_products.json';
}

// ========================================================================
// ROUTING UNIVERSAL: normalisasi daftar supplier cadangan (fallback_suppliers).
// Mendukung format:
//   [ {target_server, kode_produk_tujuan}, ... ]
//   [ 'API3:PLK21', 'PLK21', 'LOOP', ... ]
// ========================================================================
function dt17_normalize_fallback_suppliers_auth($raw) {
    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        $raw = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $raw)));
    }
    if (!is_array($raw)) return [];
    $out = [];
    foreach ($raw as $it) {
        if (is_array($it)) {
            $srv = strtolower(trim((string)($it['target_server'] ?? ($it['server'] ?? 'api1'))));
            if ($srv === 'ics') $srv = 'api3';
            if ($srv === 'kaje') $srv = 'api2';
            if (!in_array($srv, ['api1', 'api2', 'api3', 'api4'], true)) continue;
            $sku = strtoupper(trim((string)($it['kode_produk_tujuan'] ?? ($it['sku'] ?? ($it['kode_produk'] ?? '')))));
            if ($sku === '') {
                // Referensi node peta (boleh berantai).
                $node = strtoupper(trim((string)($it['kode_produk'] ?? '')));
                if ($node !== '') $out[] = $node;
                continue;
            }
            $out[] = ['target_server' => $srv, 'kode_produk_tujuan' => $sku];
        } elseif (is_string($it) && trim($it) !== '') {
            $out[] = strtoupper(trim($it));
        }
    }
    return array_values(array_slice($out, 0, 8));
}

function get_virtual_filters_file_auth() {
    $dir = dirname(__DIR__, 2) . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir . '/virtual_filters.json';
}

function load_virtual_filters_list_auth() {
    $file = get_virtual_filters_file_auth();
    if (!file_exists($file)) {
        $defaultFilters = [
            ['name' => 'Supe (KDA)', 'desc' => 'Kategori Akrab Super KDA'],
            ['name' => 'Akrab Fresh (XLA)', 'desc' => 'Paket Akrab Fresh XL'],
            ['name' => 'Jembatan PPOB (API 4)', 'desc' => 'Produk API 4 yang tampil di API 1']
        ];
        @file_put_contents($file, json_encode($defaultFilters, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        return $defaultFilters;
    }
    $data = json_decode(@file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function save_virtual_filters_list_auth($data) {
    $file = get_virtual_filters_file_auth();
    return @file_put_contents($file, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function load_virtual_products_list_auth() {
    $file = get_virtual_products_file_auth();
    if (!file_exists($file)) return [];
    $data = json_decode(@file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function save_virtual_products_list_auth($data) {
    $file = get_virtual_products_file_auth();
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

switch ($action) {
    case 'check_block_404':
        $clientIp = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '');
        $token    = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        $isBlocked404 = false;

        $ipMap = load_blocked_404_ips();
        if (!empty($clientIp) && isset($ipMap[$clientIp])) {
            $isBlocked404 = true;
        }

        if (!empty($token)) {
            $users = get_users_data();
            foreach ($users as $u) {
                $memberToken = $u['session_token'] ?? '';
                if ($memberToken && $memberToken === $token) {
                    if (($u['role'] ?? '') === 'admin') {
                        $isBlocked404 = false;
                    } elseif (!empty($u['block_404'])) {
                        $isBlocked404 = true;
                        if (!empty($clientIp) && !isset($ipMap[$clientIp])) {
                            $ipMap[$clientIp] = [
                                'user_id'    => $u['id'] ?? '',
                                'username'   => $u['username'] ?? '',
                                'blocked_at' => date('Y-m-d H:i:s')
                            ];
                            save_blocked_404_ips($ipMap);
                        }
                    }
                    break;
                }
            }
        }

        echo json_encode(['status' => true, 'block_404' => $isBlocked404]);
        exit;

    case 'register':
        $username = preg_replace('/[^a-zA-Z0-9_-]/', '', strtolower(trim($input['username'] ?? '')));
        $email    = trim($input['email'] ?? '');
        $nomorwa  = preg_replace('/\D+/', '', $input['nomorwa'] ?? '');
        $password = $input['password'] ?? '';
        $confirm  = $input['confirm_password'] ?? '';

        if (!$username || !$email || !$nomorwa || !$password) {
            auth_respond_secure(['status' => false, 'message' => 'Semua kolom wajib diisi!'], 200, '');
        }
        if ($confirm !== '' && $password !== $confirm) {
            auth_respond_secure(['status' => false, 'message' => 'Konfirmasi kata sandi tidak cocok!'], 200, '');
        }

        if (resolve_user_dir_by_username($username)) {
            auth_respond_secure(['status' => false, 'message' => 'Username sudah digunakan!'], 200, '');
        }
        $existingWA = scan_user_folder_by('nomorwa', $nomorwa);
        if ($existingWA) {
            auth_respond_secure(['status' => false, 'message' => 'Nomor WhatsApp sudah terdaftar!'], 200, '');
        }

        $uid = generate_user_uid();
        $folderName = $username . '_' . $uid;
        $userDir = get_user_base_dir() . '/' . $folderName;

        if (is_dir($userDir)) {
            auth_respond_secure(['status' => false, 'message' => 'Terjadi tabrakan UID, coba daftar lagi.'], 200, '');
        }
        @mkdir($userDir, 0755, true);
        @mkdir($userDir . '/riwayat', 0755, true);

        $newSession = bin2hex(random_bytes(24));
        $newUser = [
            'id'                  => $uid,
            'username'            => $username,
            'email'               => $email,
            'nomorwa'             => $nomorwa,
            'password'            => password_hash($password, PASSWORD_DEFAULT),
            'role'                => 'reseller',
            'account_type'        => 'all',
            'allowed_apis'        => ['api1', 'api2', 'api3', 'api4'],
            'saldo'               => 0,
            'saldo_akrab'         => 0,
            'saldo_api2'          => 0,
            'saldo_api3'          => 0,
            'saldo_ppob'          => 0,
            'markup'              => 0,
            'markup_api1'         => 2000,
            'markup_api2'         => 1500,
            'markup_api3'         => 1000,
            'markup_api4'         => 250,
            'custom_markups'      => [],
            'ip_whitelist'        => '',
            'callback_url'        => '',
            'api_key'             => '',
            'verified'            => false,
            'email_verified'      => false,
            'telebot_unlocked'    => false,
            'profile_completed'   => true,
            'session_token'       => $newSession,
            'admin_session_token' => '',
            'is_blocked'          => false,
            'block_404'           => false,
            'last_ip'             => function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? ''),
            'status'              => 'pending',
            'api1_private_mode'   => false,
            'api1_mode'           => 'default',
            'created_at'          => date('Y-m-d H:i:s')
        ];

        write_user_to_dir($userDir, $newUser);
        $resUser = normalize_user_response($newUser);
        $resUser['session_token'] = $newSession;
        auth_respond_secure([
            'status'  => true,
            'message' => 'Pendaftaran Akun Berhasil! Silakan konfirmasi email Anda. Setelah email terverifikasi, Anda dapat login dan memilih paket aktivasi Akun.',
            'data'    => $resUser
        ], 200, '');
        break;

    case 'login':
        $nomorwa   = preg_replace('/\D+/', '', $input['nomorwa'] ?? '');
        $password  = $input['password'] ?? '';
        $loginType = strtolower(trim((string)($input['login_type'] ?? '')));
        $isAdmin   = !empty($input['is_admin']) || $loginType === 'admin';
        $isSecReq  = auth_is_secure_client_header($headers);

        $userDir = scan_user_folder_by('nomorwa', $nomorwa);
        if (!$userDir) {
            if ($isAdmin && !$isSecReq) {
                dt17_respond(['status' => false, 'message' => 'Nomor WA atau Password salah!'], 200, '');
            }
            auth_respond_secure(['status' => false, 'message' => 'Nomor WA atau Password salah!'], 200, '');
        }

        $user = read_user_from_dir($userDir);
        if (!$user || !password_verify($password, $user['password'])) {
            if ($isAdmin && !$isSecReq) {
                dt17_respond(['status' => false, 'message' => 'Nomor WA atau Password salah!'], 200, '');
            }
            auth_respond_secure(['status' => false, 'message' => 'Nomor WA atau Password salah!'], 200, '');
        }

        $clientIp = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '');
        if (!empty($clientIp)) {
            $user['last_ip'] = $clientIp;
        }
        $user['last_login'] = date('Y-m-d H:i:s');

        $isAdminUser = ($isAdmin && (($user['role'] ?? '') === 'admin'));

        if (!$isAdminUser && ($user['role'] ?? '') !== 'admin' && !empty($user['block_404'])) {
            write_user_to_dir($userDir, $user);
            if (!empty($clientIp)) {
                $ipMap = load_blocked_404_ips();
                $ipMap[$clientIp] = [
                    'user_id'    => $user['id'] ?? '',
                    'username'   => $user['username'] ?? '',
                    'blocked_at' => date('Y-m-d H:i:s')
                ];
                save_blocked_404_ips($ipMap);
            }
            auth_respond_secure(['status' => false, 'block_404' => true, 'message' => '404 Not Found'], 404, '');
        }

        $newSession = bin2hex(random_bytes(24));
        if ($isAdminUser) {
            $user['admin_session_token'] = $newSession;
        } else {
            $user['session_token'] = $newSession;
        }
        write_user_to_dir($userDir, $user);

        $resUser = normalize_user_response($user, $isAdminUser);
        $resUser['session_token'] = $newSession;

        if ($isAdminUser && !$isSecReq) {
            dt17_respond(['status' => true, 'message' => 'Login Berhasil!', 'data' => $resUser], 200, '');
        }
        auth_respond_secure(['status' => true, 'message' => 'Login Berhasil!', 'data' => $resUser], 200, '');
        break;

    case 'check_session':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        $isSecReq = auth_is_secure_client_header($headers);
        if (empty($token)) {
            auth_respond_secure(['status' => false, 'message' => 'Token kosong'], 200, '');
        }
        $clientIp = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '');
        $users = get_users_data();
        foreach ($users as $u) {
            $memberToken = $u['session_token'] ?? '';
            $adminToken  = $u['admin_session_token'] ?? '';
            if (($memberToken && $memberToken === $token) || ($adminToken && $adminToken === $token)) {
                $isAdmin = ($adminToken && $adminToken === $token) && (($u['role'] ?? '') === 'admin');
                if (!empty($clientIp) && ($u['last_ip'] ?? '') !== $clientIp) {
                    $uDir = resolve_user_dir_by_id($u['id']);
                    if ($uDir) {
                        $u['last_ip'] = $clientIp;
                        write_user_to_dir($uDir, $u);
                    }
                }
                $resUser = normalize_user_response($u, $isAdmin);
                $resUser['session_token'] = $token;
                if ($isAdmin && !$isSecReq) {
                    dt17_respond(['status' => true, 'data' => $resUser], 200, $token);
                }
                auth_respond_secure(['status' => true, 'data' => $resUser], 200, $token);
            }
        }
        auth_respond_secure(['status' => false, 'message' => 'Sesi kedaluwarsa'], 200, $token);
        break;

    case 'update_profile':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        $uName = preg_replace('/[^a-zA-Z0-9_-]/', '', strtolower(trim($input['username'] ?? '')));
        $wa    = preg_replace('/\D+/', '', $input['nomorwa'] ?? '');
        $pass  = $input['password'] ?? '';

        if (empty($token)) { auth_respond_secure(['status' => false, 'message' => 'Sesi login tidak valid'], 200, ''); }
        if (empty($uName) || strlen($uName) < 3) { auth_respond_secure(['status' => false, 'message' => 'Username minimal 3 karakter'], 200, $token); }
        if (empty($wa) || strlen($wa) < 10) { auth_respond_secure(['status' => false, 'message' => 'Nomor WhatsApp minimal 10 digit'], 200, $token); }

        $users = get_users_data();
        $targetUser = null;
        foreach ($users as $u) {
            $memberToken = $u['session_token'] ?? '';
            $adminToken  = $u['admin_session_token'] ?? '';
            if (($memberToken && $memberToken === $token) || ($adminToken && $adminToken === $token)) {
                $targetUser = $u;
                break;
            }
        }

        if (!$targetUser) { auth_respond_secure(['status' => false, 'message' => 'Pengguna tidak ditemukan'], 200, $token); }

        $uDir = resolve_user_dir_by_id($targetUser['id']);
        if (!$uDir) { auth_respond_secure(['status' => false, 'message' => 'Direktori akun tidak ditemukan'], 200, $token); }

        $existingUserDir = resolve_user_dir_by_username($uName);
        if ($existingUserDir && realpath($existingUserDir) !== realpath($uDir)) {
            auth_respond_secure(['status' => false, 'message' => 'Username sudah digunakan oleh mitra lain!'], 200, $token);
        }

        $existingWADir = scan_user_folder_by('nomorwa', $wa);
        if ($existingWADir && realpath($existingWADir) !== realpath($uDir)) {
            auth_respond_secure(['status' => false, 'message' => 'Nomor WhatsApp sudah digunakan oleh mitra lain!'], 200, $token);
        }

        $oldUsername = $targetUser['username'] ?? '';
        $oldWA       = $targetUser['nomorwa'] ?? '';

        $targetUser['username']          = $uName;
        $targetUser['nomorwa']           = $wa;
        $targetUser['profile_completed'] = true;
        unset($targetUser['needs_profile_completion']);

        if (!empty($pass) && strlen($pass) >= 6) {
            $targetUser['password'] = password_hash($pass, PASSWORD_DEFAULT);
        }

        if (!empty($oldUsername) && strtolower($oldUsername) !== strtolower($uName)) {
            @unlink(get_index_dir('usernames') . '/' . strtolower($oldUsername) . '.json');
        }
        if (!empty($oldWA) && $oldWA !== $wa) {
            @unlink(get_index_dir('wa') . '/' . preg_replace('/\D+/', '', $oldWA) . '.json');
        }

        $parentDir = dirname($uDir);
        $newFolderName = $uName . '_' . $targetUser['id'];
        $newDir = $parentDir . '/' . $newFolderName;
        if ($newDir !== $uDir && !is_dir($newDir)) {
            if (@rename($uDir, $newDir)) {
                $uDir = $newDir;
            }
        }

        write_user_to_dir($uDir, $targetUser);

        auth_respond_secure([
            'status'  => true,
            'message' => 'Profil akun berhasil disimpan secara permanen!',
            'data'    => normalize_user_response($targetUser)
        ], 200, $token);
        break;

    case 'regen_key':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        $pass  = $input['password'] ?? '';
        $users = get_users_data();
        foreach ($users as $u) {
            $memberToken = $u['session_token'] ?? '';
            $adminToken  = $u['admin_session_token'] ?? '';
            if (($memberToken && $memberToken === $token) || ($adminToken && $adminToken === $token)) {
                $isVerified = (!empty($u['verified']) && ($u['verified'] === true || $u['verified'] === '1' || $u['verified'] === 1)) || (($u['role'] ?? '') === 'admin');
                if (!$isVerified) {
                    auth_respond_secure([
                        'status'  => false,
                        'message' => 'Akses Terkunci! Akun Anda belum diverifikasi oleh Admin. Anda belum diizinkan memiliki atau me-reset API Key.'
                    ], 200, $token);
                }

                if (!password_verify($pass, $u['password'])) {
                    auth_respond_secure(['status' => false, 'message' => 'Kata sandi akun salah!'], 200, $token);
                }

                $uDir = resolve_user_dir_by_id($u['id']);
                $oldKey = $u['api_key'] ?? '';
                $newKey = 'dt17_' . bin2hex(random_bytes(16));
                $u['api_key'] = $newKey;
                if (!empty($oldKey)) {
                    @unlink(get_index_dir('api_keys') . '/' . md5(trim($oldKey)) . '.json');
                }
                write_user_to_dir($uDir, $u);
                auth_respond_secure(['status' => true, 'new_api_key' => $newKey], 200, $token);
            }
        }
        auth_respond_secure(['status' => false, 'message' => 'Sesi tidak valid'], 200, $token);
        break;

    case 'unlock_telebot_wallet':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (empty($token)) {
            auth_respond_secure(['status' => false, 'message' => 'Sesi login tidak valid!'], 200, '');
        }
        $users = get_users_data();
        $targetUser = null;
        foreach ($users as $u) {
            $memberToken = $u['session_token'] ?? '';
            $adminToken  = $u['admin_session_token'] ?? '';
            if (($memberToken && $memberToken === $token) || ($adminToken && $adminToken === $token)) {
                $targetUser = $u;
                break;
            }
        }
        if (!$targetUser) {
            auth_respond_secure(['status' => false, 'message' => 'Pengguna tidak ditemukan!'], 200, $token);
        }
        $uDir = resolve_user_dir_by_id($targetUser['id']);
        if (!$uDir) {
            auth_respond_secure(['status' => false, 'message' => 'Direktori akun tidak ditemukan!'], 200, $token);
        }
        $targetUser = read_user_from_dir($uDir);

        $roleCheck = strtolower(trim((string)($targetUser['role'] ?? 'reseller')));
        if (!empty($targetUser['telebot_unlocked']) || $roleCheck === 'admin' || $roleCheck === 'seller' || $roleCheck === 'vip') {
            $targetUser['telebot_unlocked'] = true;
            write_user_to_dir($uDir, $targetUser);
            auth_respond_secure([
                'status'  => true,
                'message' => 'Sistem Bot Telegram sudah aktif pada akun Anda!',
                'data'    => normalize_user_response($targetUser)
            ], 200, $token);
        }

        $cost = 180000;
        $reqWallet = strtolower(trim((string)($input['wallet'] ?? '')));

        $sAkrab = (int)($targetUser['saldo_akrab'] ?? $targetUser['saldo'] ?? 0);
        $sApi2  = (int)($targetUser['saldo_api2'] ?? 0);
        $sApi3  = (int)($targetUser['saldo_api3'] ?? 0);
        $sPpob  = (int)($targetUser['saldo_ppob'] ?? 0);

        $chosenWallet = '';
        if ($reqWallet === 'api3' && $sApi3 >= $cost) {
            $chosenWallet = 'api3';
        } elseif ($reqWallet === 'api2' && $sApi2 >= $cost) {
            $chosenWallet = 'api2';
        } elseif ($reqWallet === 'ppob' && $sPpob >= $cost) {
            $chosenWallet = 'ppob';
        } elseif ($reqWallet === 'akrab' && $sAkrab >= $cost) {
            $chosenWallet = 'akrab';
        } else {
            if ($sAkrab >= $cost) {
                $chosenWallet = 'akrab';
            } elseif ($sApi2 >= $cost) {
                $chosenWallet = 'api2';
            } elseif ($sApi3 >= $cost) {
                $chosenWallet = 'api3';
            } elseif ($sPpob >= $cost) {
                $chosenWallet = 'ppob';
            }
        }

        if (empty($chosenWallet)) {
            $maxSaldo = max($sAkrab, $sApi2, $sApi3, $sPpob);
            auth_respond_secure([
                'status'  => false,
                'message' => 'Saldo dompet Anda tidak mencukupi untuk membuka fitur Bot Telegram! Biaya: Rp ' . number_format($cost, 0, ',', '.') . ' (Saldo tertinggi Anda: Rp ' . number_format($maxSaldo, 0, ',', '.') . '). Silakan lakukan topup atau bayar via Transfer / QRIS.'
            ], 200, $token);
        }

        $refId = 'UPG_BOT_' . date('YmdHis') . '_' . rand(100, 999);
        $charge = false;
        if (function_exists('ledger_charge')) {
            $charge = ledger_charge($targetUser['id'], $cost, [
                'jenis'       => 'PEMBELIAN',
                'wallet'      => $chosenWallet,
                'refid'       => $refId,
                'kode_produk' => 'UPGRADE_BOT',
                'produk_nama' => 'Buka Akses Bot Telegram Downline',
                'target'      => 'BOT TELEGRAM',
                'server'      => 'system',
                'status'      => 'BERHASIL',
                'keterangan'  => 'Upgrade Buka Akses Bot Telegram (Biaya Rp ' . number_format($cost, 0, ',', '.') . ')',
                'catatan'     => 'Pembayaran mandiri via saldo dompet ' . strtoupper($chosenWallet)
            ]);
        } elseif (function_exists('deduct_user_balance_atomic')) {
            $charge = deduct_user_balance_atomic($targetUser['id'], $cost, 'api1', $chosenWallet);
        }

        if ($charge === false) {
            auth_respond_secure(['status' => false, 'message' => 'Gagal memotong saldo untuk aktivasi Bot Telegram. Silakan coba lagi!'], 200, $token);
        }

        $targetUser = read_user_from_dir($uDir);
        $targetUser['telebot_unlocked'] = true;
        write_user_to_dir($uDir, $targetUser);

        if (function_exists('save_user_transaction')) {
            save_user_transaction($targetUser['id'], [
                'trx_id'          => $refId,
                'refid_h2h'       => $refId,
                'user_id'         => $targetUser['id'],
                'username'        => $targetUser['username'],
                'nomorwa'         => $targetUser['nomorwa'] ?? '',
                'server'          => 'system',
                'server_code'     => 'UPGRADE_BOT',
                'server_name'     => 'Upgrade Fitur',
                'wallet_used'     => $chosenWallet,
                'kode_produk'     => 'UPGRADE_BOT',
                'produk_nama'     => 'Buka Sistem Bot Telegram',
                'target'          => 'BOT TELEGRAM',
                'harga'           => $cost,
                'status'          => 'BERHASIL',
                'status_override' => true,
                'sn'              => 'BOT-UNLOCKED-' . date('YmdHis'),
                'message'         => 'Akses Bot Telegram berhasil dibuka via saldo dompet',
                'created_at'      => date('Y-m-d H:i:s')
            ]);
        }

        auth_respond_secure([
            'status'  => true,
            'message' => 'Selamat! Sistem Bot Telegram Anda telah aktif dan dapat langsung digunakan.',
            'data'    => normalize_user_response($targetUser)
        ], 200, $token);
        break;

    case 'activate_seller_wallet':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (empty($token)) {
            auth_respond_secure(['status' => false, 'message' => 'Sesi login tidak valid!'], 200, '');
        }
        $users = get_users_data();
        $targetUser = null;
        foreach ($users as $u) {
            $memberToken = $u['session_token'] ?? '';
            $adminToken  = $u['admin_session_token'] ?? '';
            if (($memberToken && $memberToken === $token) || ($adminToken && $adminToken === $token)) {
                $targetUser = $u;
                break;
            }
        }
        if (!$targetUser) {
            auth_respond_secure(['status' => false, 'message' => 'Pengguna tidak ditemukan!'], 200, $token);
        }
        $uDir = resolve_user_dir_by_id($targetUser['id']);
        if (!$uDir) {
            auth_respond_secure(['status' => false, 'message' => 'Direktori akun tidak ditemukan!'], 200, $token);
        }
        $targetUser = read_user_from_dir($uDir);

        if (($targetUser['role'] ?? '') === 'seller' && !empty($targetUser['verified']) && !empty($targetUser['api_key'])) {
            auth_respond_secure([
                'status'  => true,
                'message' => 'Akun Anda sudah berstatus SELLER VIP aktif!',
                'data'    => normalize_user_response($targetUser)
            ], 200, $token);
        }

        $cost = 280000;
        $reqWallet = strtolower(trim((string)($input['wallet'] ?? '')));

        $sAkrab = (int)($targetUser['saldo_akrab'] ?? $targetUser['saldo'] ?? 0);
        $sApi2  = (int)($targetUser['saldo_api2'] ?? 0);
        $sApi3  = (int)($targetUser['saldo_api3'] ?? 0);
        $sPpob  = (int)($targetUser['saldo_ppob'] ?? 0);

        $chosenWallet = '';
        if ($reqWallet === 'api3' && $sApi3 >= $cost) {
            $chosenWallet = 'api3';
        } elseif ($reqWallet === 'api2' && $sApi2 >= $cost) {
            $chosenWallet = 'api2';
        } elseif ($reqWallet === 'ppob' && $sPpob >= $cost) {
            $chosenWallet = 'ppob';
        } elseif ($reqWallet === 'akrab' && $sAkrab >= $cost) {
            $chosenWallet = 'akrab';
        } else {
            if ($sAkrab >= $cost) {
                $chosenWallet = 'akrab';
            } elseif ($sApi2 >= $cost) {
                $chosenWallet = 'api2';
            } elseif ($sApi3 >= $cost) {
                $chosenWallet = 'api3';
            } elseif ($sPpob >= $cost) {
                $chosenWallet = 'ppob';
            }
        }

        if (empty($chosenWallet)) {
            $maxSaldo = max($sAkrab, $sApi2, $sApi3, $sPpob);
            auth_respond_secure([
                'status'  => false,
                'message' => 'Saldo dompet Anda tidak mencukupi untuk aktivasi Akun Seller VIP! Biaya: Rp ' . number_format($cost, 0, ',', '.') . ' (Saldo tertinggi Anda: Rp ' . number_format($maxSaldo, 0, ',', '.') . '). Silakan lakukan topup atau bayar via Transfer / QRIS.'
            ], 200, $token);
        }

        $refId = 'ACT_SELLER_' . date('YmdHis') . '_' . rand(100, 999);
        $charge = false;
        if (function_exists('ledger_charge')) {
            $charge = ledger_charge($targetUser['id'], $cost, [
                'jenis'       => 'PEMBELIAN',
                'wallet'      => $chosenWallet,
                'refid'       => $refId,
                'kode_produk' => 'AKTIVASI_SELLER',
                'produk_nama' => 'Aktivasi Paket Seller VIP (Termasuk Bot Tele)',
                'target'      => 'AKUN SELLER VIP',
                'server'      => 'system',
                'status'      => 'BERHASIL',
                'keterangan'  => 'Aktivasi Seller VIP & Bot Telegram (Biaya Rp ' . number_format($cost, 0, ',', '.') . ')',
                'catatan'     => 'Pembayaran mandiri via saldo dompet ' . strtoupper($chosenWallet)
            ]);
        } elseif (function_exists('deduct_user_balance_atomic')) {
            $charge = deduct_user_balance_atomic($targetUser['id'], $cost, 'api1', $chosenWallet);
        }

        if ($charge === false) {
            auth_respond_secure(['status' => false, 'message' => 'Gagal memotong saldo untuk aktivasi akun seller. Silakan coba lagi!'], 200, $token);
        }

        $targetUser = read_user_from_dir($uDir);
        $newKey = !empty($targetUser['api_key']) ? $targetUser['api_key'] : ('dt17_' . bin2hex(random_bytes(16)));

        $targetUser['role']             = 'seller';
        $targetUser['verified']         = true;
        $targetUser['status']           = 'active';
        $targetUser['api_key']          = $newKey;
        $targetUser['telebot_unlocked'] = true;
        $targetUser['markup_api1']      = 0;
        $targetUser['markup_api2']      = 0;
        $targetUser['markup_api3']      = 0;
        $targetUser['markup_api4']      = 150;

        write_user_to_dir($uDir, $targetUser);

        if (function_exists('get_index_dir')) {
            @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($newKey)) . '.json', basename($uDir));
        }

        if (function_exists('save_user_transaction')) {
            save_user_transaction($targetUser['id'], [
                'trx_id'          => $refId,
                'refid_h2h'       => $refId,
                'user_id'         => $targetUser['id'],
                'username'        => $targetUser['username'],
                'nomorwa'         => $targetUser['nomorwa'] ?? '',
                'server'          => 'system',
                'server_code'     => 'AKTIVASI_AKUN',
                'server_name'     => 'Aktivasi Seller VIP',
                'wallet_used'     => $chosenWallet,
                'kode_produk'     => 'AKTIVASI_SELLER',
                'produk_nama'     => 'Aktivasi Seller VIP + Bot Telegram',
                'target'          => 'SELLER VIP',
                'harga'           => $cost,
                'status'          => 'BERHASIL',
                'status_override' => true,
                'sn'              => $newKey,
                'message'         => 'Akun Seller VIP aktif, API Key resmi terbit, dan Bot Telegram dibuka',
                'created_at'      => date('Y-m-d H:i:s')
            ]);
        }

        auth_respond_secure([
            'status'      => true,
            'message'     => 'Selamat! Akun Anda telah di-upgrade ke SELLER VIP. API Key aktif dan sistem Bot Telegram downline Anda siap digunakan!',
            'new_api_key' => $newKey,
            'data'        => normalize_user_response($targetUser)
        ], 200, $token);
        break;

    case 'save_webhook':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        $url   = trim($input['callback_url'] ?? '');
        if (empty($token)) { auth_respond_secure(['status' => false, 'message' => 'Sesi tidak valid'], 200, ''); }
        if (!empty($url) && !filter_var($url, FILTER_VALIDATE_URL)) {
            auth_respond_secure(['status' => false, 'message' => 'Format URL Webhook tidak valid (wajib diawali http:// atau https://)'], 200, $token);
        }
        $users = get_users_data();
        foreach ($users as $u) {
            $memberToken = $u['session_token'] ?? '';
            $adminToken  = $u['admin_session_token'] ?? '';
            if (($memberToken && $memberToken === $token) || ($adminToken && $adminToken === $token)) {
                $uDir = resolve_user_dir_by_id($u['id']);
                $u['callback_url'] = $url;
                write_user_to_dir($uDir, $u);
                auth_respond_secure(['status' => true, 'message' => 'URL Webhook berhasil disimpan!', 'callback_url' => $url], 200, $token);
            }
        }
        auth_respond_secure(['status' => false, 'message' => 'Sesi tidak ditemukan'], 200, $token);
        break;

    case 'test_webhook':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        $url   = trim($input['callback_url'] ?? '');
        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            auth_respond_secure(['status' => false, 'message' => 'URL Webhook tidak valid'], 200, $token);
        }
        $dummyTrx = [
            'status'      => 'BERHASIL',
            'refid_h2h'   => 'TEST_WH_' . date('YmdHis'),
            'refid_pusat' => 'OK-TEST-' . date('YmdHis'),
            'kode_produk' => 'TEST_PPOB',
            'target'      => '081234567890',
            'harga'       => 1000,
            'sn'          => 'TEST-SN-' . date('YmdHis') . '-OK',
            'message'     => 'Testing Outbound Webhook dari dt17.store',
            'updated_at'  => date('Y-m-d H:i:s')
        ];
        $res = dispatch_reseller_callback(['callback_url' => $url], $dummyTrx);
        $isOk = ($res && isset($res['http_code']) && $res['http_code'] >= 200 && $res['http_code'] < 300);
        auth_respond_secure([
            'status'    => $isOk,
            'message'   => $isOk ? 'Webhook berhasil merespon (HTTP ' . $res['http_code'] . ')' : 'Webhook gagal merespon / ditolak (HTTP ' . ($res['http_code'] ?? 0) . ')',
            'http_code' => $res['http_code'] ?? 0,
            'response'  => $res['response'] ?? ''
        ], 200, $token);
        break;

    case 'admin_get_webhook_logs':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $logFile = dirname(__DIR__, 2) . '/data_private/webhook_logs.json';
        $logs = file_exists($logFile) ? (json_decode(file_get_contents($logFile), true) ?: []) : [];
        dt17_respond(['status' => true, 'data' => $logs], 200, $token);
        break;

    case 'admin_clear_webhook_logs':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $logFile = dirname(__DIR__, 2) . '/data_private/webhook_logs.json';
        @unlink($logFile);
        dt17_respond(['status' => true, 'message' => 'Log riwayat webhook berhasil dibersihkan!'], 200, $token);
        break;

    case 'my_history':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        $users = get_users_data();
        $user = null;
        foreach ($users as $u) {
            $memberToken = $u['session_token'] ?? '';
            $adminToken  = $u['admin_session_token'] ?? '';
            if (($memberToken && $memberToken === $token) || ($adminToken && $adminToken === $token)) {
                $user = $u; break;
            }
        }
        if (!$user) { auth_respond_secure(['status' => false, 'message' => 'Akses ditolak'], 200, $token); }

        $history = get_user_transactions($user['id']);
        auth_respond_secure(['status' => true, 'data' => $history], 200, $token);
        break;

    case 'list_users':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $users = array_map(function($u) {
            return normalize_user_response($u, true);
        }, get_users_data());
        dt17_respond(['status' => true, 'data' => $users], 200, $token);
        break;

    case 'admin_list_all_history':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $history = get_all_users_transactions();
        dt17_respond(['status' => true, 'data' => $history], 200, $token);
        break;

    case 'get_api_status':
        $reqToken = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        $cfg = get_system_config();
        $apiStatus = $cfg['api_status'] ?? ['api1' => true, 'api2' => true, 'api3' => true, 'api4' => true];
        $apiStatus['maintenance']    = !empty($cfg['maintenance']);
        $apiStatus['is_maintenance'] = !empty($cfg['maintenance']);
        if (check_admin_access($reqToken) && !auth_is_secure_client_header($headers)) {
            dt17_respond(['status' => true, 'data' => $apiStatus], 200, $reqToken);
        }
        auth_respond_secure(['status' => true, 'data' => $apiStatus], 200, $reqToken);
        break;

    case 'save_api_status':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_system_config();
        $cfg['api_status'] = [
            'api1' => isset($input['api1']) ? (bool)$input['api1'] : ($cfg['api_status']['api1'] ?? true),
            'api2' => isset($input['api2']) ? (bool)$input['api2'] : ($cfg['api_status']['api2'] ?? true),
            'api3' => isset($input['api3']) ? (bool)$input['api3'] : ($cfg['api_status']['api3'] ?? true),
            'api4' => isset($input['api4']) ? (bool)$input['api4'] : ($cfg['api_status']['api4'] ?? true)
        ];
        if (isset($input['maintenance'])) {
            $cfg['maintenance'] = (bool)$input['maintenance'];
        }
        save_system_config($cfg);
        $resStatus = $cfg['api_status'];
        $resStatus['maintenance']    = !empty($cfg['maintenance']);
        $resStatus['is_maintenance'] = !empty($cfg['maintenance']);
        dt17_respond(['status' => true, 'message' => 'Status server API & Mode Maintenance berhasil disimpan!', 'data' => $resStatus], 200, $token);
        break;

    case 'admin_get_virtual_filters':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $filters = load_virtual_filters_list_auth();
        dt17_respond(['status' => true, 'data' => $filters], 200, $token);
        break;

    case 'admin_save_virtual_filter':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $fName = trim((string)($input['name'] ?? ''));
        $fDesc = trim((string)($input['desc'] ?? ''));
        if (empty($fName)) {
            dt17_respond(['status' => false, 'message' => 'Nama Kategori Filter wajib diisi!'], 200, $token);
        }
        $filters = load_virtual_filters_list_auth();
        $isEdit = false;
        foreach ($filters as &$item) {
            if (strcasecmp($item['name'], $fName) === 0) {
                $item['name'] = $fName;
                $item['desc'] = $fDesc;
                $isEdit = true;
                break;
            }
        }
        if (!$isEdit) {
            $filters[] = ['name' => $fName, 'desc' => $fDesc];
        }
        save_virtual_filters_list_auth($filters);
        dt17_respond(['status' => true, 'message' => 'Kategori Filter berhasil disimpan!', 'data' => $filters], 200, $token);
        break;

    case 'admin_delete_virtual_filter':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $fName = trim((string)($input['name'] ?? ''));
        if (empty($fName)) {
            dt17_respond(['status' => false, 'message' => 'Nama filter tidak boleh kosong!'], 200, $token);
        }
        $filters = load_virtual_filters_list_auth();
        $newList = [];
        foreach ($filters as $f) {
            if (strcasecmp($f['name'], $fName) !== 0) {
                $newList[] = $f;
            }
        }
        save_virtual_filters_list_auth($newList);
        dt17_respond(['status' => true, 'message' => "Kategori filter [$fName] berhasil dihapus!", 'data' => $newList], 200, $token);
        break;

    case 'admin_get_virtual_products':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }

        $virtualProducts = load_virtual_products_list_auth();
        $filtersList     = load_virtual_filters_list_auth();

        $cfg = get_host_api_config(true);
        $baseUrlOld = $cfg['api1']['baseUrlOld'] ?? '';
        $apiKeyOld  = $cfg['api1']['apiKeyOld'] ?? '';
        $hidden     = is_array($cfg['api1']['hiddenProducts'] ?? null) ? $cfg['api1']['hiddenProducts'] : [];

        $benchmarkList = [];
        if (!empty($baseUrlOld) && !empty($apiKeyOld)) {
            $ch = curl_init("$baseUrlOld/list_product?api_key=$apiKeyOld");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                CURLOPT_TIMEOUT        => 15
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);
            $json = json_decode($raw, true);
            $rawProds = $json['data'] ?? (is_array($json) ? $json : []);
            if (is_array($rawProds)) {
                foreach ($rawProds as $rp) {
                    $c = strtoupper(trim((string)($rp['kode'] ?? $rp['kode_produk'] ?? $rp['code'] ?? '')));
                    if ((strpos($c, 'XLA') === 0 || $c === 'XLB75') && strpos($c, 'XLAP') !== 0 && !in_array($c, $hidden, true) && !empty($c)) {
                        $modalVal = (int)($rp['harga_modal'] ?? $rp['harga'] ?? $rp['price'] ?? $rp['modal'] ?? $rp['harga_final'] ?? 0);
                        $benchmarkList[] = [
                            'kode'        => ($c === 'XLB75') ? 'XLA75' : $c,
                            'nama'        => trim((string)($rp['nama_produk'] ?? $rp['nama'] ?? $rp['keterangan'] ?? $c)),
                            'harga_modal' => $modalVal,
                            'status'      => $rp['status'] ?? 'READY',
                            'stock'       => (string)($rp['stock'] ?? '999'),
                            'deskripsi'   => trim((string)($rp['deskripsi'] ?? $rp['keterangan'] ?? $rp['description'] ?? '')),
                            'server'      => 'api1'
                        ];
                    }
                }
                if (function_exists('inject_stock_to_products')) {
                    inject_stock_to_products($benchmarkList);
                }
            }
        }

        $api4Benchmarks = [];
        $p4File = dirname(__DIR__, 2) . '/data_private/cache_produk_api4.json';
        if (file_exists($p4File)) {
            $p4Data = json_decode(@file_get_contents($p4File), true);
            if (isset($p4Data['data']) && is_array($p4Data['data'])) {
                foreach ($p4Data['data'] as $p) {
                    $code = strtoupper(trim((string)($p['kode'] ?? '')));
                    if ($code && strpos($code, 'XLAP') !== 0) {
                        $api4Benchmarks[] = [
                            'kode'        => $code,
                            'nama'        => trim((string)($p['nama'] ?? $code)),
                            'harga_modal' => (int)($p['harga_modal'] ?? ($p['harga'] ?? 0)),
                            'status'      => $p['status'] ?? 'READY',
                            'stock'       => (string)($p['stock'] ?? '999'),
                            'deskripsi'   => trim((string)($p['deskripsi'] ?? $p['keterangan'] ?? '')),
                            'server'      => 'api4'
                        ];
                    }
                }
            }
        }

        dt17_respond([
            'status'             => true,
            'virtual_products'   => $virtualProducts,
            'virtual_filters'    => $filtersList,
            'benchmark_products' => $benchmarkList,
            'api4_benchmarks'    => $api4Benchmarks
        ], 200, $token);
        break;

    case 'admin_save_virtual_product':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }

        $vCode         = strtoupper(preg_replace('/[^a-zA-Z0-9_\-]/', '', trim((string)($input['kode_produk'] ?? ''))));
        $vTarget       = strtoupper(trim((string)($input['kode_produk_tujuan'] ?? '')));
        $sourceServer  = strtolower(trim((string)($input['source_server'] ?? 'api1')));
        if ($sourceServer === 'ics') $sourceServer = 'api3';
        if ($sourceServer === 'kaje') $sourceServer = 'api2';
        if (!in_array($sourceServer, ['api1', 'api2', 'api3', 'api4'], true)) $sourceServer = 'api1';
        $targetServer  = strtolower(trim((string)($input['target_server'] ?? 'api1')));
        if ($targetServer === 'ics') $targetServer = 'api3';
        if ($targetServer === 'kaje') $targetServer = 'api2';
        if (!in_array($targetServer, ['api1', 'api2', 'api3', 'api4'], true)) {
            $targetServer = 'api1';
        }
        $displayServer = strtolower(trim((string)($input['display_server'] ?? 'api1')));
        if ($displayServer === 'ics') $displayServer = 'api3';
        if ($displayServer === 'kaje') $displayServer = 'api2';
        if (!in_array($displayServer, ['api1', 'api2', 'api3'], true)) {
            $displayServer = 'api1';
        }
        $vNama         = trim((string)($input['nama_produk'] ?? ''));
        $vHarga        = (int)($input['harga_jual'] ?? 0);
        $vFilter       = trim((string)($input['filter'] ?? 'Supe (KDA)'));
        $vDesc         = trim((string)($input['deskripsi'] ?? ''));
        $vActive       = isset($input['status_aktif']) ? (bool)$input['status_aktif'] : true;
        // MODE ROUTING: 'buatan' (default, produk baru di katalog) atau 'alihkan'
        // (kode = produk ASLI yang sudah ada, pembeliannya dialihkan ke supplier lain).
        // Mode 'alihkan' TIDAK menambah produk ke katalog dan tidak butuh filter.
        $vModeRouting  = strtolower(trim((string)($input['mode_routing'] ?? 'buatan')));
        if ($vModeRouting !== 'alihkan') $vModeRouting = 'buatan';
        // PENTING: bedakan "field tidak dikirim" (pertahankan rantai routing lama)
        // dengan "field dikirim kosong" (admin memang menghapus semua cadangan).
        // Tanpa ini, quick-save (harga/status saja) akan menghapus fallback_suppliers.
        $vFallbackProvided = array_key_exists('fallback_suppliers', $input);
        $vFallback     = $vFallbackProvided ? dt17_normalize_fallback_suppliers_auth($input['fallback_suppliers']) : null;

        if (empty($vCode) || empty($vTarget)) {
            dt17_respond(['status' => false, 'message' => 'Kode Produk dan Kode Tujuan Asli wajib diisi!'], 200, $token);
        }

        if ($vModeRouting === 'alihkan') {
            // Mode ALIHKAN: nama boleh kosong (pakai nama produk asal), harga jual boleh 0
            // (harga jual asal dipakai apa adanya, markup user tetap berlaku), filter bebas.
            if ($vNama === '') $vNama = $vCode;
            if ($vHarga < 0) $vHarga = 0;
        } else {
            if (empty($vNama) || $vHarga <= 0) {
                dt17_respond(['status' => false, 'message' => 'Nama dan Harga Jual wajib diisi dengan benar!'], 200, $token);
            }
            if (empty($vFilter)) {
                dt17_respond(['status' => false, 'message' => 'Kategori Filter wajib dipilih!'], 200, $token);
            }
        }

        $list = load_virtual_products_list_auth();
        $isEdit = false;

        foreach ($list as &$item) {
            $existingCode = strtoupper(trim((string)($item['kode_produk'] ?? '')));
            if ($existingCode === $vCode) {
                $item['kode_produk']        = $vCode;
                $item['kode_produk_tujuan'] = $vTarget;
                $item['source_server']      = $sourceServer;
                $item['target_server']      = $targetServer;
                $item['display_server']     = $displayServer;
                $item['nama_produk']        = $vNama;
                $item['harga_jual']         = $vHarga;
                $item['filter']             = $vFilter;
                $item['deskripsi']          = $vDesc;
                $item['status_aktif']       = $vActive;
                $item['mode_routing']       = $vModeRouting;
                if ($vFallbackProvided) {
                    $item['fallback_suppliers'] = $vFallback;
                }
                $item['updated_at']         = date('Y-m-d H:i:s');
                $isEdit = true;
                break;
            }
        }

        if (!$isEdit) {
            $list[] = [
                'kode_produk'        => $vCode,
                'kode_produk_tujuan' => $vTarget,
                'source_server'      => $sourceServer,
                'target_server'      => $targetServer,
                'display_server'     => $displayServer,
                'nama_produk'        => $vNama,
                'harga_jual'         => $vHarga,
                'filter'             => $vFilter,
                'deskripsi'          => $vDesc,
                'status_aktif'       => $vActive,
                'mode_routing'       => $vModeRouting,
                'fallback_suppliers' => ($vFallback ?? []),
                'created_at'         => date('Y-m-d H:i:s'),
                'updated_at'         => date('Y-m-d H:i:s')
            ];
        }

        save_virtual_products_list_auth($list);
        dt17_respond([
            'status'  => true,
            'message' => $isEdit ? "Produk buatan [$vCode] berhasil diperbarui!" : "Produk buatan baru [$vCode] berhasil ditambahkan!",
            'data'    => $list
        ], 200, $token);
        break;

    case 'admin_delete_virtual_product':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }

        $vCode = strtoupper(trim((string)($input['kode_produk'] ?? '')));
        if (empty($vCode)) {
            dt17_respond(['status' => false, 'message' => 'Kode produk wajib disertakan!'], 200, $token);
        }

        $list = load_virtual_products_list_auth();
        $newList = [];
        $found = false;

        foreach ($list as $item) {
            if (strtoupper(trim((string)($item['kode_produk'] ?? ''))) === $vCode) {
                $found = true;
                continue;
            }
            $newList[] = $item;
        }

        if ($found) {
            save_virtual_products_list_auth($newList);
            dt17_respond(['status' => true, 'message' => "Produk buatan [$vCode] berhasil dihapus!", 'data' => $newList], 200, $token);
        } else {
            dt17_respond(['status' => false, 'message' => "Produk buatan [$vCode] tidak ditemukan!"], 200, $token);
        }
        break;

    case 'admin_toggle_virtual_product':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }

        $vCode   = strtoupper(trim((string)($input['kode_produk'] ?? '')));
        $vActive = !empty($input['status_aktif']);

        $list = load_virtual_products_list_auth();
        $found = false;

        foreach ($list as &$item) {
            if (strtoupper(trim((string)($item['kode_produk'] ?? ''))) === $vCode) {
                $item['status_aktif'] = $vActive;
                $item['updated_at']   = date('Y-m-d H:i:s');
                $found = true;
                break;
            }
        }

        if ($found) {
            save_virtual_products_list_auth($list);
            dt17_respond([
                'status'  => true,
                'message' => $vActive ? "Produk [$vCode] diaktifkan!" : "Produk [$vCode] dinonaktifkan!",
                'data'    => $list
            ], 200, $token);
        } else {
            dt17_respond(['status' => false, 'message' => "Produk buatan [$vCode] tidak ditemukan!"], 200, $token);
        }
        break;

    // ========================================================================
    // ROUTING UNIVERSAL: PREVIEW JALUR (tanpa eksekusi / tanpa potong saldo)
    // Dipakai UI Peta Alur untuk menampilkan rantai supplier utama + cadangan.
    // ========================================================================
    case 'admin_routing_preview':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        if (!function_exists('dt17_routing_build_plan')) {
            require_once dirname(__DIR__) . '/universal_routing.php';
        }
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9_\-]/', '', trim((string)($input['kode_produk'] ?? ''))));
        $srv  = strtolower(trim((string)($input['server_asal'] ?? 'api1')));
        if ($srv === 'ics') $srv = 'api3';
        if ($srv === 'kaje') $srv = 'api2';
        if (!in_array($srv, ['api1', 'api2', 'api3', 'api4'], true)) $srv = 'api1';
        if ($kode === '') {
            dt17_respond(['status' => false, 'message' => 'kode_produk wajib diisi'], 200, $token);
        }
        $plan = dt17_routing_build_plan([
            'kode'        => $kode,
            'server_asal' => $srv,
            'harga_jual'  => 0,
            'markup'      => 0,
            'cfg'         => get_host_api_config(),
        ]);
        // Status live OPSIONAL (?live=1). Default: hanya struktur peta (cepat, tanpa upstream).
        $doLive  = !empty($input['live']) || !empty($_GET['live']);
        $cfgLive = get_host_api_config();
        $legsOut = [];
        foreach (($plan['legs'] ?? []) as $i => $leg) {
            $st = ($doLive && function_exists('dt17_routing_leg_status'))
                ? dt17_routing_leg_status($leg, $cfgLive)
                : ['ada' => true, 'down' => false, 'stock' => -1, 'status' => 'TIDAK DICEK'];
            $legsOut[] = [
                'urutan'      => $i + 1,
                'posisi'      => $i === 0 ? 'utama' : 'cadangan',
                'server'      => $leg['server'],
                'sku'         => $leg['sku'],
                'harga_modal' => (int)($leg['harga_modal'] ?? 0),
                'sumber'      => $leg['sumber'] ?? '',
                'catatan'     => $leg['catatan'] ?? '',
                'tersedia'    => (bool)$st['ada'],
                'down'        => (bool)$st['down'],
                'stock'       => (int)($st['stock'] ?? 0),
                'status'      => (string)($st['status'] ?? ''),
            ];
        }
        dt17_respond([
            'status' => true,
            'data'   => [
                'kode'          => $kode,
                'server_asal'   => $srv,
                'sumber_tipe'   => $plan['sumber_tipe'] ?? 'asli',
                'sumber_peta'   => !empty($plan['sumber_peta']),
                'bisa_rerout'   => !empty($plan['bisa_rerout']),
                'harga_jual'    => (int)($plan['harga_jual'] ?? 0),
                'harga_jual_fix'=> !empty($plan['harga_jual_fix']),
                'error'         => $plan['error'] ?? null,
                'legs'          => $legsOut,
            ]
        ], 200, $token);
        break;

    // ========================================================================
    // ROUTING UNIVERSAL: SIMULASI (waterfall ketersediaan supplier, TANPA eksekusi)
    // ========================================================================
    case 'admin_routing_simulate':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        if (!function_exists('dt17_routing_build_plan')) {
            require_once dirname(__DIR__) . '/universal_routing.php';
        }
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9_\-]/', '', trim((string)($input['kode_produk'] ?? ''))));
        $legs = is_array($input['legs'] ?? null) ? $input['legs'] : [];
        if ($kode === '' || empty($legs)) {
            dt17_respond(['status' => false, 'message' => 'kode_produk & legs wajib diisi'], 200, $token);
        }
        $cfg  = get_host_api_config();
        $jual = (int)($input['harga_jual'] ?? 0);
        $doLive = !empty($input['live']) || !empty($_GET['live']);
        $sim  = [];
        foreach ($legs as $i => $leg) {
            $srv = strtolower(trim((string)($leg['server'] ?? 'api1')));
            if ($srv === 'ics') $srv = 'api3';
            if ($srv === 'kaje') $srv = 'api2';
            $sku = strtoupper(trim((string)($leg['sku'] ?? ($leg['kode_produk_tujuan'] ?? ''))));
            $st  = $doLive
                ? dt17_routing_leg_status(['server' => $srv, 'sku' => $sku], $cfg)
                : ['ada' => true, 'down' => false, 'stock' => -1, 'status' => 'TIDAK DICEK'];
            $modal = (int)($leg['harga_modal'] ?? 0);
            $sim[] = [
                'urutan'      => $i + 1,
                'posisi'      => $i === 0 ? 'utama' : 'cadangan',
                'server'      => $srv,
                'sku'         => $sku,
                'tersedia'    => (bool)$st['ada'] && empty($st['down']),
                'status'      => (string)($st['status'] ?? ''),
                'stock'       => (int)($st['stock'] ?? 0),
                'harga_modal' => $modal,
                'dipakai'     => ((bool)$st['ada'] && empty($st['down'])),
                'margin'      => $jual > 0 && $modal > 0 ? ($jual - $modal) : null,
                'rugi'        => ($jual > 0 && $modal > 0 && ($jual - $modal) < 0),
            ];
            if ((bool)$st['ada'] && empty($st['down'])) break;
        }
        dt17_respond([
            'status' => true,
            'data'   => [
                'kode'       => $kode,
                'harga_jual' => $jual,
                'legs'       => $sim,
                'supplier_final' => null,
            ]
        ], 200, $token);
        break;

    // ========================================================================
    // ROUTING UNIVERSAL: UJI JALUR AMAN (TANPA UPSTREAM, TANPA POTONG SALDO)
    // Menjalankan WATERFALL sungguhan memakai konektor simulasi:
    //   leg 1 sengaja DITOLAK (produk gangguan) -> harus pindah ke cadangan
    //   leg 2 dijawab SUKSES -> transaksi selesai di supplier cadangan
    // ========================================================================
    case 'admin_routing_selftest':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        if (!function_exists('dt17_routing_build_plan')) {
            require_once dirname(__DIR__) . '/universal_routing.php';
        }
        $hargaAsal = (int)($input['harga_jual'] ?? 18000);
        $modalCadangan = (int)($input['modal_cadangan'] ?? 25000);
        // Leg utama & cadangan sintetis untuk menguji logika engine.
        $plan = [
            'kode'          => 'SELFTEST',
            'server_asal'   => 'api1',
            'sumber_peta'   => true,
            'sumber_tipe'   => 'buatan',
            'harga_jual'    => $hargaAsal,
            'harga_jual_fix'=> true,
            'bisa_rerout'   => true,
            'node'          => ['harga_jual' => $hargaAsal],
            'sumber'        => ['kode' => 'SELFTEST', 'nama' => 'Uji Jalur Aman', 'server' => 'api1'],
            'legs'          => [
                ['server' => 'api4', 'sku' => 'SIMULASI-UTAMA', 'harga_modal' => 0, 'nama' => 'Supplier Utama (simulasi)', 'sumber' => 'peta', 'kode_peta' => 'SELFTEST', 'catatan' => ''],
                ['server' => 'api3', 'sku' => 'SIMULASI-CADANGAN', 'harga_modal' => $modalCadangan, 'nama' => 'Supplier Cadangan (simulasi)', 'sumber' => 'cadangan', 'kode_peta' => '', 'catatan' => 'modal lebih mahal -> rugi diizinkan'],
            ],
        ];
        // Kalibrasi ulang agar harga jual selalu mengikuti harga asal.
        $plan['harga_jual'] = $hargaAsal;

        $simulasi = [
            'api4' => ['status' => 'GAGAL', 'message' => 'Produk gangguan di supplier utama (simulasi)', 'sn' => '-', 'http_code' => 200, 'no_response' => false, 'raw' => 'produk gangguan'],
            'api3' => ['status' => 'BERHASIL', 'message' => 'Sukses diproses supplier cadangan (simulasi)', 'sn' => 'SN-SIMULASI-OK', 'http_code' => 200, 'no_response' => false, 'raw' => 'sukses sn: SN-SIMULASI-OK'],
            'api1' => ['status' => 'BERHASIL', 'message' => 'Sukses (simulasi)', 'sn' => 'SN-SIM-API1', 'http_code' => 200, 'no_response' => false, 'raw' => 'sukses'],
            'api2' => ['status' => 'GAGAL', 'message' => 'Saldo supplier tidak mencukupi (simulasi)', 'sn' => '-', 'http_code' => 200, 'no_response' => false, 'raw' => 'saldo tidak mencukupi'],
        ];
        $attempts = [];
        $final    = ['ok' => false, 'status' => 'GAGAL', 'sn' => '-', 'message' => '', 'leg' => null];
        foreach ($plan['legs'] as $i => $leg) {
            $s = $simulasi[$leg['server']] ?? ['status' => 'GAGAL', 'message' => 'sim', 'sn' => '-', 'http_code' => 200, 'no_response' => false, 'raw' => 'gagal'];
            $safe = dt17_routing_failure_is_safe($s['status'], $s['raw'], $s['http_code'], $s['no_response']);
            $attempts[] = [
                'urutan'      => $i + 1,
                'server'      => $leg['server'],
                'sku'         => $leg['sku'],
                'status'      => $s['status'],
                'message'     => $s['message'],
                'safe_fail'   => $safe,
                'harga_modal' => (int)$leg['harga_modal'],
            ];
            if ($s['status'] === 'BERHASIL') {
                $final = ['ok' => true, 'status' => 'BERHASIL', 'sn' => $s['sn'], 'message' => $s['message'], 'leg' => $leg];
                break;
            }
            if (!$safe) {
                $final = ['ok' => false, 'status' => $s['status'], 'sn' => $s['sn'], 'message' => $s['message'], 'leg' => $leg];
                break;
            }
        }
        $legFinal = $final['leg'];
        $margin   = $legFinal ? ($plan['harga_jual'] - (int)$legFinal['harga_modal']) : null;
        dt17_respond([
            'status'  => true,
            'message' => 'Uji jalur aman selesai',
            'data'    => [
                'skenario'    => 'Supplier utama DITOLAK (aman) -> cadangan SUKSES',
                'attempts'    => $attempts,
                'hasil_akhir' => [
                    'status'      => $final['status'],
                    'sn'          => $final['sn'],
                    'message'     => $final['message'],
                    'supplier'    => $legFinal ? $legFinal['server'] : null,
                    'sku'         => $legFinal ? $legFinal['sku'] : null,
                    'harga_jual'  => $plan['harga_jual'],
                    'harga_modal' => $legFinal ? (int)$legFinal['harga_modal'] : null,
                    'margin'      => $margin,
                    'rugi'        => ($margin !== null && $margin < 0),
                ],
                'kebijakan'   => [
                    'harga_jual_mengikuti_asal' => true,
                    'rugi_diizinkan'            => true,
                    'failover_aman'             => true,
                ],
            ]
        ], 200, $token);
        break;

    case 'get_host_api_config':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_host_api_config(true);
        dt17_respond(['status' => true, 'data' => [
            'api1' => $cfg['api1'] ?? [],
            'api2' => $cfg['api2'] ?? [
                'apiKey'  => '',
                'baseUrl' => 'https://end.kaje-store.com'
            ],
            'api3' => $cfg['api3'] ?? [
                'secret_key' => '',
                'apiKey'     => '',
                'baseUrl'    => 'https://api.ics-store.my.id/api/reseller'
            ],
            'api4' => $cfg['api4'] ?? []
        ]], 200, $token);
        break;

    case 'save_host_api_config':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }

        $newConfig = [];
        if (isset($input['api1']) && is_array($input['api1'])) {
            $newConfig['api1'] = [
                'kodereseller'   => trim((string)($input['api1']['kodereseller'] ?? '')),
                'pin'            => trim((string)($input['api1']['pin'] ?? '')),
                'password'       => trim((string)($input['api1']['password'] ?? '')),
                'baseUrlNew'     => trim((string)($input['api1']['baseUrlNew'] ?? 'http://213.163.206.110:3333/api')),
                'baseUrlOld'     => trim((string)($input['api1']['baseUrlOld'] ?? 'https://panel.khfy-store.com/api_v2')),
                'apiKeyOld'      => trim((string)($input['api1']['apiKeyOld'] ?? '')),
                'apiKeyStatus'   => trim((string)($input['api1']['apiKeyStatus'] ?? ($input['api1']['apiKeyOld'] ?? ''))),
                'hiddenProducts' => is_array($input['api1']['hiddenProducts'] ?? null) ? $input['api1']['hiddenProducts'] : ['XLB9', 'XLB15', 'XLB21', 'CEKPLN', 'TES']
            ];
        }

        if (isset($input['api2']) && is_array($input['api2'])) {
            $newConfig['api2'] = [
                'apiKey'  => trim((string)($input['api2']['apiKey'] ?? $input['api2']['api_key'] ?? '')),
                'baseUrl' => trim((string)($input['api2']['baseUrl'] ?? $input['api2']['base_url'] ?? 'https://end.kaje-store.com'))
            ];
        }

        if (isset($input['api3']) && is_array($input['api3'])) {
            $secretKey = trim((string)($input['api3']['secret_key'] ?? ($input['api3']['secretKey'] ?? ($input['api3']['apiKey'] ?? ($input['api3']['api_key'] ?? '')))));
            $newConfig['api3'] = [
                'secret_key' => $secretKey,
                'apiKey'     => $secretKey,
                'baseUrl'    => trim((string)($input['api3']['baseUrl'] ?? ($input['api3']['base_url'] ?? 'https://api.ics-store.my.id/api/reseller')))
            ];
        }

        if (isset($input['api4']) && is_array($input['api4'])) {
            $newConfig['api4'] = [
                'member_id'  => trim((string)($input['api4']['member_id'] ?? '')),
                'pin'        => trim((string)($input['api4']['pin'] ?? '')),
                'password'   => trim((string)($input['api4']['password'] ?? '')),
                'catalog_id' => trim((string)($input['api4']['catalog_id'] ?? '905ccd028329b0a')),
                'baseUrl'    => trim((string)($input['api4']['baseUrl'] ?? 'https://h2h.okeconnect.com/trx'))
            ];
        }

        save_host_api_config($newConfig);
        dt17_respond([
            'status'  => true,
            'message' => 'Kredensial Server API 1, API 2, API 3 & API 4 berhasil disimpan secara terpusat ke apikeyhost.json!',
            'data'    => get_host_api_config(true)
        ], 200, $token);
        break;

    case 'get_running_text':
        $reqToken = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        $cfg = get_system_config();
        $defaultRt = [
            'enabled'      => true,
            'line1'        => 'Selamat datang di dt17.store - Solusi Layanan H2H XL Akrab, KaJe Store, ICS Store & PPOB Terpercaya',
            'line2'        => '',
            'speed'        => 16,
            'color_mode'   => 'rainbow',
            'text_color'   => '#38bdf8',
            'animation'    => 'scroll_left'
        ];
        $rtData = array_merge($defaultRt, (is_array($cfg['running_text'] ?? null) ? $cfg['running_text'] : []));
        if (check_admin_access($reqToken) && !auth_is_secure_client_header($headers)) {
            dt17_respond(['status' => true, 'data' => $rtData], 200, $reqToken);
        }
        auth_respond_secure(['status' => true, 'data' => $rtData], 200, $reqToken);
        break;

    case 'save_running_text':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_system_config();
        $cfg['running_text'] = [
            'enabled'    => isset($input['enabled']) ? (bool)$input['enabled'] : true,
            'line1'      => trim((string)($input['line1'] ?? '')),
            'line2'      => trim((string)($input['line2'] ?? '')),
            'speed'      => max(5, min(60, (int)($input['speed'] ?? 16))),
            'color_mode' => in_array($input['color_mode'] ?? '', ['solid', 'rainbow'], true) ? $input['color_mode'] : 'rainbow',
            'text_color' => trim((string)($input['text_color'] ?? '#38bdf8')),
            'animation'  => in_array($input['animation'] ?? '', ['scroll_left', 'scroll_right', 'pulse', 'bounce'], true) ? $input['animation'] : 'scroll_left'
        ];
        save_system_config($cfg);
        dt17_respond(['status' => true, 'message' => 'Pengaturan Running Text berhasil disimpan!', 'data' => $cfg['running_text']], 200, $token);
        break;

    case 'get_indopay_config':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_system_config();
        $indoCfg = $cfg['indopay_config'] ?? [
            'uid'     => '253740562610697',
            'api_key' => 'IPY-6BE4A903D862'
        ];
        dt17_respond(['status' => true, 'data' => $indoCfg], 200, $token);
        break;

    case 'save_indopay_config':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_system_config();
        $cfg['indopay_config'] = [
            'uid'     => trim((string)($input['uid'] ?? '')),
            'api_key' => trim((string)($input['api_key'] ?? ''))
        ];
        save_system_config($cfg);
        dt17_respond(['status' => true, 'message' => 'Kredensial IndoPay berhasil disimpan!', 'data' => $cfg['indopay_config']], 200, $token);
        break;

    case 'get_payment_methods':
        $reqToken = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        $file = dirname(__DIR__, 2) . '/data_private/payment_methods.json';
        $default = [
            'qris' => [
                'enabled'     => true,
                'title'       => 'QRIS (Otomatis)',
                'qris_static' => '00020101021126590014ID.LINKAJA.WWW01189360091100223746650208123456780303UMI51440014ID.DANA.WWW0118936009153000000000021000000000000303UMI5204549953033605802ID5910dt17 Store6007Jakarta6304ABCD',
                'desc'        => 'Scan QRIS Dinamis Otomatis dengan DANA, GoPay, OVO, ShopeePay & Semua m-Banking'
            ],
            'dana' => [
                'enabled'        => true,
                'title'          => 'Transfer DANA',
                'nomor_rekening' => '085156776974',
                'atas_nama'      => 'Doni Fiandi Kurniawan',
                'desc'           => 'Transfer ke Akun DANA Resmi'
            ],
            'seabank' => [
                'enabled'        => true,
                'title'          => 'Transfer SeaBank',
                'nomor_rekening' => '901217952726',
                'atas_nama'      => 'Doni Fiandi Kurniawan',
                'desc'           => 'Transfer Rekening SeaBank / BKE'
            ]
        ];
        $methods = file_exists($file) ? (json_decode(file_get_contents($file), true) ?: $default) : $default;
        if (check_admin_access($reqToken) && !auth_is_secure_client_header($headers)) {
            dt17_respond(['status' => true, 'data' => $methods], 200, $reqToken);
        }
        auth_respond_secure(['status' => true, 'data' => $methods], 200, $reqToken);
        break;

    case 'save_payment_methods':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $dir = dirname(__DIR__, 2) . '/data_private';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $file = $dir . '/payment_methods.json';
        $methodsInput = $input['methods'] ?? [];
        if (!is_array($methodsInput) || empty($methodsInput)) {
            dt17_respond(['status' => false, 'message' => 'Data metode pembayaran tidak valid'], 200, $token);
        }
        @file_put_contents($file, json_encode($methodsInput, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        dt17_respond(['status' => true, 'message' => 'Pengaturan metode topup saldo berhasil disimpan!', 'data' => $methodsInput], 200, $token);
        break;

    case 'get_telegram_config':
    case 'get_telegram_channels_config':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_system_config();
        $teleCfg = $cfg['telegram_config'] ?? [
            'bot_token'      => '8926295191:AAF2x-eTa4l7bvWJazDPaECvHo0jl2PV7uU',
            'chat_id'        => '-1003824292653',
            'topic_id'       => '',
            'admin_user_ids' => ''
        ];
        $channels = $cfg['telegram_channels'] ?? [
            'deposit' => ['enabled' => true, 'chat_id' => '', 'topic_id' => ''],
            'trx'     => ['enabled' => true, 'chat_id' => '', 'topic_id' => '']
        ];
        dt17_respond(['status' => true, 'data' => [
            'bot_token'      => $teleCfg['bot_token'] ?? '',
            'chat_id'        => $teleCfg['chat_id'] ?? '',
            'topic_id'       => $teleCfg['topic_id'] ?? '',
            'admin_user_ids' => $teleCfg['admin_user_ids'] ?? '',
            'channels'       => $channels
        ]], 200, $token);
        break;

    case 'save_telegram_config':
    case 'save_telegram_channels_config':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_system_config();

        $botToken = trim((string)($input['bot_token'] ?? ($cfg['telegram_config']['bot_token'] ?? '')));
        $chatId   = trim((string)($input['chat_id'] ?? ($cfg['telegram_config']['chat_id'] ?? '')));
        $topicId  = trim((string)($input['topic_id'] ?? ($cfg['telegram_config']['topic_id'] ?? '')));
        $rawAdminIds = array_key_exists('admin_user_ids', $input)
            ? (string)$input['admin_user_ids']
            : (string)($cfg['telegram_config']['admin_user_ids'] ?? '');
        $cleanAdminList = array_values(array_unique(array_filter(array_map(function($v) {
            return preg_replace('/\D+/', '', trim((string)$v));
        }, explode(',', $rawAdminIds)))));
        $adminUserIds = implode(', ', $cleanAdminList);

        $cfg['telegram_config'] = [
            'bot_token'      => $botToken,
            'chat_id'        => $chatId,
            'topic_id'       => $topicId,
            'admin_user_ids' => $adminUserIds
        ];

        $rawChannels = $input['channels'] ?? [];
        $curChannels = $cfg['telegram_channels'] ?? [];

        $cfg['telegram_channels'] = [
            'deposit' => [
                'enabled'  => isset($rawChannels['deposit']['enabled']) ? (bool)$rawChannels['deposit']['enabled'] : ($curChannels['deposit']['enabled'] ?? true),
                'chat_id'  => trim((string)($rawChannels['deposit']['chat_id'] ?? ($curChannels['deposit']['chat_id'] ?? ''))),
                'topic_id' => trim((string)($rawChannels['deposit']['topic_id'] ?? ($curChannels['deposit']['topic_id'] ?? '')))
            ],
            'trx' => [
                'enabled'  => isset($rawChannels['trx']['enabled']) ? (bool)$rawChannels['trx']['enabled'] : ($curChannels['trx']['enabled'] ?? true),
                'chat_id'  => trim((string)($rawChannels['trx']['chat_id'] ?? ($curChannels['trx']['chat_id'] ?? ''))),
                'topic_id' => trim((string)($rawChannels['trx']['topic_id'] ?? ($curChannels['trx']['topic_id'] ?? '')))
            ]
        ];

        save_system_config($cfg);
        dt17_respond([
            'status'  => true,
            'message' => 'Pengaturan Universal Bot Telegram & Admin User ID berhasil disimpan!',
            'data'    => array_merge($cfg['telegram_config'], ['channels' => $cfg['telegram_channels']])
        ], 200, $token);
        break;

    case 'admin_send_fake_telegram_notif':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }

        $type = strtolower(trim((string)($input['type'] ?? 'deposit')));

        if ($type === 'deposit') {
            $amount  = (int)($input['amount'] ?? $input['nominal'] ?? 50000);
            $userId  = trim((string)($input['user_id'] ?? $input['username'] ?? 'User'));
            $trxId   = trim((string)($input['trx_id'] ?? ('TU' . time())));
            $waktu   = trim((string)($input['waktu'] ?? dt17_format_indo_datetime(time())));

            $sent = dt17_send_telegram_deposit_notif([
                'amount'   => $amount,
                'user_id'  => $userId,
                'trx_id'   => $trxId,
                'waktu'    => $waktu
            ]);

            dt17_respond([
                'status'  => (bool)$sent,
                'message' => $sent
                    ? "Notifikasi Deposit Berhasil sebesar Rp " . number_format($amount, 0, ',', '.') . " sukses dikirim ke Telegram!"
                    : "Gagal mengirim notifikasi deposit ke Telegram. Pastikan Bot Token & Chat ID Channel Deposit sudah diatur dan bot menjadi Admin di grup tersebut."
            ], 200, $token);

        } else {
            $product = trim((string)($input['product'] ?? $input['nama_produk'] ?? 'Paket Akrab'));
            $target  = trim((string)($input['target'] ?? $input['tujuan'] ?? '0878XXXXXXX'));
            $price   = (int)($input['price'] ?? $input['harga'] ?? 50000);
            $trxId   = trim((string)($input['trx_id'] ?? rand(1000000, 9999999)));
            $waktu   = trim((string)($input['waktu'] ?? dt17_format_indo_datetime(time())));

            $sent = dt17_send_telegram_trx_notif([
                'product' => $product,
                'target'  => $target,
                'price'   => $price,
                'trx_id'  => $trxId,
                'waktu'   => $waktu
            ]);

            dt17_respond([
                'status'  => (bool)$sent,
                'message' => $sent
                    ? "Notifikasi Transaksi Berhasil ({$product}) sukses dikirim ke Telegram!"
                    : "Gagal mengirim notifikasi transaksi ke Telegram. Pastikan Bot Token & Chat ID Channel Transaksi sudah diatur dan bot menjadi Admin di grup tersebut."
            ], 200, $token);
        }
        break;

    case 'admin_get_real_products_for_generator':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }

        $allMap = [];

        $vList = load_virtual_products_list_auth();
        foreach ($vList as $vp) {
            $code = strtoupper(trim((string)($vp['kode_produk'] ?? '')));
            if ($code) {
                $allMap[$code] = [
                    'kode'     => $code,
                    'nama'     => trim((string)($vp['nama_produk'] ?? $code)),
                    'harga'    => (int)($vp['harga_jual'] ?? 0),
                    'server'   => $vp['display_server'] ?? 'api1',
                    'kategori' => $vp['filter'] ?? 'Virtual',
                    'subfilter'=> ''
                ];
            }
        }

        $p4File = dirname(__DIR__, 2) . '/data_private/cache_produk_api4.json';
        if (file_exists($p4File)) {
            $p4Data = json_decode(@file_get_contents($p4File), true);
            if (isset($p4Data['data']) && is_array($p4Data['data'])) {
                foreach ($p4Data['data'] as $p) {
                    $code = strtoupper(trim((string)($p['kode'] ?? '')));
                    if ($code && !isset($allMap[$code])) {
                        $allMap[$code] = [
                            'kode'     => $code,
                            'nama'     => trim((string)($p['nama'] ?? $code)),
                            'harga'    => (int)($p['harga_modal'] ?? ($p['harga'] ?? 0)),
                            'server'   => 'api4',
                            'kategori' => $p['filter'] ?? '',
                            'subfilter'=> $p['subfilter'] ?? ''
                        ];
                    }
                }
            }
        }

        $cfg = get_host_api_config(true);
        $baseUrlOld = $cfg['api1']['baseUrlOld'] ?? '';
        $apiKeyOld  = $cfg['api1']['apiKeyOld'] ?? '';
        if (!empty($baseUrlOld) && !empty($apiKeyOld)) {
            $ch = curl_init("$baseUrlOld/list_product?api_key=$apiKeyOld");
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_TIMEOUT => 15]);
            $raw = curl_exec($ch); curl_close($ch);
            $json = json_decode($raw, true);
            if (is_array($json['data'] ?? null)) {
                foreach ($json['data'] as $p) {
                    $code = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? '')));
                    if ($code && !isset($allMap[$code])) {
                        $customCat = trim((string)($p['filter'] ?? $p['kategori'] ?? ''));
                        $kategori = $customCat;
                        if (!$kategori || strtoupper($kategori) === 'UMUM') {
                            if (strpos($code, 'XLA') === 0) $kategori = 'Akrab Fresh (XLA)';
                            elseif (strpos($code, 'XDA') === 0) $kategori = 'Akrab (XDA)';
                            elseif (strpos($code, 'XVIP') === 0) $kategori = 'Akrab VIP (XVIP)';
                            elseif (strpos($code, 'XCA') === 0) $kategori = 'XL Combo (XCA)';
                            elseif (strpos($code, 'XCF') === 0) $kategori = 'XL Flex (XCF)';
                            elseif (strpos($code, 'XLB') === 0) $kategori = 'XL Booster (XLB)';
                            elseif (strpos($code, 'AX') === 0 || strpos($code, 'AIGO') === 0) $kategori = 'Axis AIGO';
                            else $kategori = 'Akrab Lainnya';
                        }
                        $allMap[$code] = [
                            'kode'     => $code,
                            'nama'     => trim((string)($p['nama_produk'] ?? $p['nama'] ?? $code)),
                            'harga'    => (int)($p['harga_modal'] ?? $p['harga'] ?? 0),
                            'server'   => 'api1',
                            'kategori' => $kategori,
                            'subfilter'=> ''
                        ];
                    }
                }
            }
        }

        $baseUrlKaJe = rtrim($cfg['api2']['baseUrl'] ?? 'https://end.kaje-store.com', '/');
        $apiKeyKaJe = $cfg['api2']['apiKey'] ?? '';
        if (!empty($baseUrlKaJe) && !empty($apiKeyKaJe)) {
            $ch2 = curl_init("$baseUrlKaJe/api/service/products/summary");
            curl_setopt_array($ch2, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => '{}',
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-api-key: ' . $apiKeyKaJe],
                CURLOPT_SSL_VERIFYPEER => false, CURLOPT_TIMEOUT => 15
            ]);
            $raw2 = curl_exec($ch2); curl_close($ch2);
            $json2 = json_decode($raw2, true);
            if (is_array($json2['data'] ?? null)) {
                foreach ($json2['data'] as $p) {
                    $code = strtoupper(trim((string)($p['code'] ?? $p['kode'] ?? '')));
                    if ($code && !isset($allMap[$code])) {
                        $customCat = trim((string)($p['category'] ?? $p['kategori'] ?? ''));
                        $kategori = 'Akrab V2 - ' . ($customCat ?: 'Paket Data');
                        if (strpos($code, 'XLA') === 0) $kategori = 'Akrab V2 - Fresh (XLA)';
                        elseif (strpos($code, 'XVIP') === 0) $kategori = 'Akrab V2 - VIP (XVIP)';
                        elseif (strpos($code, 'XCA') === 0 || strpos($code, 'XCF') === 0) $kategori = 'Akrab V2 - Combo/Flex';

                        $allMap[$code] = [
                            'kode'     => $code,
                            'nama'     => trim((string)($p['name'] ?? $p['nama'] ?? $code)),
                            'harga'    => (int)($p['price'] ?? $p['harga'] ?? 0),
                            'server'   => 'api2',
                            'kategori' => $kategori,
                            'subfilter'=> ''
                        ];
                    }
                }
            }
        }

        $baseUrlIcs   = rtrim((string)($cfg['api3']['baseUrl'] ?? 'https://api.ics-store.my.id/api/reseller'), '/');
        $secretKeyIcs = trim((string)($cfg['api3']['secret_key'] ?? ($cfg['api3']['apiKey'] ?? '')));
        if (!empty($baseUrlIcs) && !empty($secretKeyIcs)) {
            $ch3 = curl_init("$baseUrlIcs/products");
            curl_setopt_array($ch3, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $secretKeyIcs, 'Accept: application/json'],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_TIMEOUT        => 15
            ]);
            $raw3 = curl_exec($ch3); curl_close($ch3);
            $json3 = json_decode((string)$raw3, true);
            $list3 = $json3['data'] ?? (is_array($json3) ? $json3 : []);
            if (is_array($list3)) {
                foreach ($list3 as $p) {
                    if (!is_array($p)) continue;
                    $code = strtoupper(trim((string)($p['code'] ?? $p['kode'] ?? '')));
                    if ($code && !isset($allMap[$code])) {
                        $customCat = trim((string)($p['category'] ?? $p['kategori'] ?? $p['type'] ?? ''));
                        $kategori  = 'ICS Store - ' . ($customCat ?: 'Produk');
                        $allMap[$code] = [
                            'kode'     => $code,
                            'nama'     => trim((string)($p['name'] ?? $p['nama'] ?? $code)),
                            'harga'    => (int)($p['price'] ?? $p['harga'] ?? 0),
                            'server'   => 'api3',
                            'kategori' => $kategori,
                            'subfilter'=> ''
                        ];
                    }
                }
            }
        }

        dt17_respond(['status' => true, 'data' => array_values($allMap)], 200, $token);
        break;

    case 'set_telegram_webhook':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_system_config();

        $botTokenInput = trim((string)($input['bot_token'] ?? ''));
        $botToken = !empty($botTokenInput) ? $botTokenInput : trim((string)($cfg['telegram_config']['bot_token'] ?? ''));

        if (empty($botToken)) {
            dt17_respond(['status' => false, 'message' => 'Bot Token Telegram belum diisi pada input maupun pengaturan!'], 200, $token);
        }

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'] ?? 'dt17.store';
        $webhookUrl = trim((string)($input['webhook_url'] ?? ''));
        if (empty($webhookUrl)) {
            $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
            $baseDir = preg_replace('#/api(/sysdatabase)?$#i', '', $scriptDir);
            $webhookUrl = $protocol . $host . ($baseDir ? $baseDir : '') . '/systele.php';
        }

        $teleApiUrl = "https://api.telegram.org/bot{$botToken}/setWebhook?url=" . urlencode($webhookUrl) . "&allowed_updates=" . urlencode(json_encode(["message", "callback_query"]));
        $ch = curl_init($teleApiUrl);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => false]);
        $rawRes = curl_exec($ch); curl_close($ch);
        $resJson = json_decode($rawRes, true);

        if ($resJson && !empty($resJson['ok'])) {
            if (!empty($botToken) && $botToken !== ($cfg['telegram_config']['bot_token'] ?? '')) {
                $cfg['telegram_config']['bot_token'] = $botToken;
                save_system_config($cfg);
            }
            dt17_respond([
                'status'      => true,
                'message'     => 'Webhook Telegram berhasil dikaitkan ke: ' . $webhookUrl,
                'webhook_url' => $webhookUrl,
                'raw'         => $resJson
            ], 200, $token);
        } else {
            $desc = $resJson['description'] ?? 'Koneksi API Telegram gagal';
            if (stripos($desc, 'Unauthorized') !== false) {
                $desc = 'Unauthorized (Token bot tidak valid atau sudah di-revoke di @BotFather). Silakan periksa kembali token aktif dari @BotFather.';
            }
            dt17_respond([
                'status'  => false,
                'message' => 'Gagal mengaitkan webhook: ' . $desc,
                'raw'     => $resJson ?: $rawRes
            ], 200, $token);
        }
        break;

    case 'delete_telegram_webhook':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_system_config();
        $botTokenInput = trim((string)($input['bot_token'] ?? ''));
        $botToken = !empty($botTokenInput) ? $botTokenInput : trim((string)($cfg['telegram_config']['bot_token'] ?? ''));
        if (empty($botToken)) {
            dt17_respond(['status' => false, 'message' => 'Bot Token Telegram belum diisi!'], 200, $token);
        }

        $teleApiUrl = "https://api.telegram.org/bot{$botToken}/deleteWebhook";
        $ch = curl_init($teleApiUrl);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => false]);
        $rawRes = curl_exec($ch); curl_close($ch);
        $resJson = json_decode($rawRes, true);

        $desc = ($resJson['ok'] ?? false) ? 'Kaitan Webhook Telegram berhasil diputuskan!' : ('Gagal memutuskan webhook: ' . ($resJson['description'] ?? 'Error'));
        if (stripos($desc, 'Unauthorized') !== false) {
            $desc .= ' (Token bot tidak valid atau sudah di-revoke di @BotFather).';
        }

        dt17_respond([
            'status'  => (bool)($resJson['ok'] ?? false),
            'message' => $desc,
            'raw'     => $resJson
        ], 200, $token);
        break;

    case 'get_telegram_webhook_info':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_system_config();
        $botTokenInput = trim((string)($input['bot_token'] ?? ''));
        $botToken = !empty($botTokenInput) ? $botTokenInput : trim((string)($cfg['telegram_config']['bot_token'] ?? ''));
        if (empty($botToken)) {
            dt17_respond(['status' => false, 'message' => 'Bot Token Telegram belum diisi!'], 200, $token);
        }

        $teleApiUrl = "https://api.telegram.org/bot{$botToken}/getWebhookInfo";
        $ch = curl_init($teleApiUrl);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => false]);
        $rawRes = curl_exec($ch); curl_close($ch);
        $resJson = json_decode($rawRes, true);

        if (empty($resJson['ok']) && stripos(($resJson['description'] ?? ''), 'Unauthorized') !== false) {
            dt17_respond([
                'status'  => false,
                'message' => 'Token bot tidak valid atau sudah di-revoke di @BotFather (Unauthorized)',
                'raw'     => $resJson
            ], 200, $token);
        }

        dt17_respond([
            'status' => (bool)($resJson['ok'] ?? false),
            'data'   => $resJson['result'] ?? [],
            'raw'    => $resJson
        ], 200, $token);
        break;

    case 'admin_test_khfy_connection':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) {
            auth_respond_secure(['status' => false, 'message' => 'Akses Ditolak: Khusus Admin!'], 403, $token);
        }

        $resellerCode = trim((string)($input['kodereseller'] ?? ''));
        $resellerPin  = trim((string)($input['pin'] ?? ''));
        $resellerPass = trim((string)($input['password'] ?? ''));

        if (empty($resellerCode) || empty($resellerPin) || empty($resellerPass)) {
            dt17_respond(['status' => false, 'message' => 'Kode Reseller, PIN, dan Password KHFY wajib diisi!'], 200, $token);
        }

        $url = 'https://panel.khfy-store.com/api_v2/login';
        $postData = http_build_query([
            'member_id' => $resellerCode,
            'password'  => $resellerPass,
            'pin'       => $resellerPin
        ]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_ENCODING       => '',
            CURLOPT_TIMEOUT        => 15,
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
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            dt17_respond(['status' => false, 'message' => 'Gagal koneksi ke server KHFY: ' . $err], 200, $token);
        }

        $json = json_decode($response, true);
        if (!$json || empty($json['ok'])) {
            $msg = $json['message'] ?? ($json['provider']['msg'] ?? 'Login KHFY ditolak atau kredensial salah');
            dt17_respond(['status' => false, 'message' => 'Login KHFY Gagal: ' . $msg, 'raw' => $json ?: $response], 200, $token);
        }

        $providerMsg  = (string)($json['provider']['msg'] ?? '');
        $saldoVal     = '0';
        $saldoNumeric = 0;
        $username     = '-';

        if (preg_match('/Yth\.?\s*([^,]+)/i', $providerMsg, $mUser)) {
            $username = trim($mUser[1]);
        }
        if (preg_match('/Saldo\s+Rp\.?\s*([0-9.,]+)/i', $providerMsg, $mSaldo)) {
            $saldoVal     = rtrim(trim($mSaldo[1]), ',');
            $saldoNumeric = (int)str_replace([',', '.'], '', $saldoVal);
        }

        dt17_respond([
            'status'        => true,
            'message'       => "Koneksi KHFY Sukses! Akun mitra terverifikasi.",
            'data'          => [
                'kodereseller'  => $resellerCode,
                'username'      => $username,
                'saldo'         => 'Rp ' . $saldoVal,
                'saldo_numeric' => $saldoNumeric,
                'token'         => $json['token'] ?? '',
                'provider_msg'  => $providerMsg
            ]
        ], 200, $token);
        break;

    case 'admin_add_user':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $username = preg_replace('/[^a-zA-Z0-9_-]/', '', strtolower(trim($input['username'] ?? '')));
        $email    = trim($input['email'] ?? '');
        $nomorwa  = preg_replace('/\D+/', '', $input['nomorwa'] ?? '');
        $password = $input['password'] ?? '123456';
        $ipWhite  = trim($input['ip_whitelist'] ?? '');
        $cbUrl    = trim($input['callback_url'] ?? '');
        $accType  = strtolower(trim((string)($input['account_type'] ?? 'all')));

        $roleInput = strtolower(trim((string)($input['role'] ?? 'reseller')));
        if (!in_array($roleInput, ['admin', 'seller', 'reseller'], true)) {
            $roleInput = 'reseller';
        }

        if (!$username || !$nomorwa) {
            dt17_respond(['status' => false, 'message' => 'Username dan Nomor WA wajib diisi!'], 200, $token);
        }

        $uid = generate_user_uid();
        $folderName = $username . '_' . $uid;
        $userDir = get_user_base_dir() . '/' . $folderName;

        @mkdir($userDir, 0755, true);
        @mkdir($userDir . '/riwayat', 0755, true);

        $saldoInputAkrab = (int)($input['saldo_akrab'] ?? $input['saldo'] ?? 0);
        $saldoInputApi2  = (int)($input['saldo_api2'] ?? 0);
        $saldoInputApi3  = (int)($input['saldo_api3'] ?? 0);
        $saldoInputPpob  = (int)($input['saldo_ppob'] ?? 0);

        $saldoAkrab = $saldoInputAkrab;
        $saldoApi2  = $saldoInputApi2;
        $saldoApi3  = $saldoInputApi3;
        $saldoPpob  = $saldoInputPpob;

        if ($accType === 'ppob' || $accType === 'api4') {
            $saldoTotal = $saldoPpob;
        } elseif ($accType === 'api3' || $accType === 'ics') {
            $saldoTotal = $saldoApi3;
        } elseif ($accType === 'api2' || $accType === 'kaje') {
            $saldoTotal = $saldoApi2;
        } else {
            $saldoTotal = $saldoAkrab;
        }

        $isVerified = !empty($input['verified']);
        $newApiKey  = $isVerified ? ('dt17_' . bin2hex(random_bytes(16))) : '';

        if ($roleInput === 'seller') {
            $m1 = isset($input['markup_api1']) ? (int)$input['markup_api1'] : 0;
            $m2 = isset($input['markup_api2']) ? (int)$input['markup_api2'] : 0;
            $m3 = isset($input['markup_api3']) ? (int)$input['markup_api3'] : 0;
            $m4 = isset($input['markup_api4']) ? (int)$input['markup_api4'] : 150;
            $isBotUnlocked = true;
        } elseif ($roleInput === 'admin') {
            $m1 = isset($input['markup_api1']) ? (int)$input['markup_api1'] : 0;
            $m2 = isset($input['markup_api2']) ? (int)$input['markup_api2'] : 0;
            $m3 = isset($input['markup_api3']) ? (int)$input['markup_api3'] : 0;
            $m4 = isset($input['markup_api4']) ? (int)$input['markup_api4'] : 0;
            $isBotUnlocked = true;
        } else {
            $m1 = isset($input['markup_api1']) ? (int)$input['markup_api1'] : 2000;
            $m2 = isset($input['markup_api2']) ? (int)$input['markup_api2'] : 1500;
            $m3 = isset($input['markup_api3']) ? (int)$input['markup_api3'] : 1000;
            $m4 = isset($input['markup_api4']) ? (int)$input['markup_api4'] : 250;
            $isBotUnlocked = !empty($input['telebot_unlocked']);
        }

        $isPrivateMode = !empty($input['api1_private_mode']);
        $api1Private = [
            'enabled'        => $isPrivateMode,
            'kodereseller'   => trim((string)($input['api1_kodereseller'] ?? ($input['api1_private']['kodereseller'] ?? ''))),
            'pin'            => trim((string)($input['api1_pin'] ?? ($input['api1_private']['pin'] ?? ''))),
            'password'       => trim((string)($input['api1_password'] ?? ($input['api1_private']['password'] ?? ''))),
            'baseUrlNew'     => trim((string)($input['api1_baseurlnew'] ?? ($input['api1_private']['baseUrlNew'] ?? 'http://213.163.206.110:3333/api'))),
            'baseUrlOld'     => trim((string)($input['api1_baseurlold'] ?? ($input['api1_private']['baseUrlOld'] ?? 'https://panel.khfy-store.com/api_v2'))),
            'apiKeyOld'      => trim((string)($input['api1_apikeyold'] ?? ($input['api1_private']['apiKeyOld'] ?? ''))),
            'apiKeyStatus'   => trim((string)($input['api1_apikeystatus'] ?? ($input['api1_private']['apiKeyStatus'] ?? ''))),
            'stockUrl'       => trim((string)($input['api1_stockurl'] ?? ($input['api1_private']['stockUrl'] ?? 'https://panel.khfy-store.com/api_v3/cek_stock_akrab'))),
            'hiddenProducts' => is_array($input['api1_private']['hiddenProducts'] ?? null) ? $input['api1_private']['hiddenProducts'] : []
        ];

        $defaultAllowed = function_exists('get_user_allowed_apis')
            ? get_user_allowed_apis(['account_type' => $accType, 'role' => $roleInput])
            : ['api1', 'api2', 'api3', 'api4'];

        $newUser = [
            'id'                  => $uid,
            'username'            => $username,
            'email'               => $email,
            'nomorwa'             => $nomorwa,
            'password'            => password_hash($password, PASSWORD_DEFAULT),
            'role'                => $roleInput,
            'account_type'        => $accType,
            'allowed_apis'        => $defaultAllowed,
            'saldo'               => $saldoTotal,
            'saldo_akrab'         => $saldoAkrab,
            'saldo_api2'          => $saldoApi2,
            'saldo_api3'          => $saldoApi3,
            'saldo_ppob'          => $saldoPpob,
            'markup'              => 0,
            'markup_api1'         => $m1,
            'markup_api2'         => $m2,
            'markup_api3'         => $m3,
            'markup_api4'         => $m4,
            'custom_markups'      => [],
            'ip_whitelist'        => $ipWhite,
            'callback_url'        => $cbUrl,
            'api_key'             => $newApiKey,
            'verified'            => $isVerified,
            'email_verified'      => true,
            'telebot_unlocked'    => $isBotUnlocked,
            'profile_completed'   => true,
            'session_token'       => bin2hex(random_bytes(24)),
            'admin_session_token' => '',
            'is_blocked'          => false,
            'block_404'           => false,
            'status'              => $isVerified ? 'active' : 'pending',
            'api1_private_mode'   => $isPrivateMode,
            'api1_mode'           => $isPrivateMode ? 'private' : 'default',
            'api1_private'        => $api1Private,
            'created_at'          => date('Y-m-d H:i:s')
        ];

        if (!empty($input['allowed_apis'])) {
            $newUser['allowed_apis'] = is_array($input['allowed_apis']) ? array_values($input['allowed_apis']) : array_filter(array_map('trim', explode(',', (string)$input['allowed_apis'])));
        }

        write_user_to_dir($userDir, $newUser);
        dt17_respond(['status' => true, 'message' => "User baru level [" . strtoupper($roleInput) . "] berhasil dibuat!"], 200, $token);
        break;

    case 'admin_edit_user':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $userId  = $input['target_id'] ?? '';
        $userDir = resolve_user_dir_by_id($userId);
        if (!$userDir) { dt17_respond(['status' => false, 'message' => 'User tidak ditemukan'], 200, $token); }

        $u = read_user_from_dir($userDir);

        if (isset($input['username'])) {
            $newUsername = preg_replace('/[^a-zA-Z0-9_-]/', '', strtolower(trim((string)$input['username'])));
            $oldUsername = strtolower(trim((string)($u['username'] ?? '')));

            if ($newUsername !== '' && $newUsername !== $oldUsername && strlen($newUsername) >= 3) {
                $existingDir = resolve_user_dir_by_username($newUsername);
                if ($existingDir && realpath($existingDir) !== realpath($userDir)) {
                    dt17_respond(['status' => false, 'message' => 'Username baru sudah digunakan oleh mitra lain!'], 200, $token);
                }

                if (!empty($oldUsername)) {
                    @unlink(get_index_dir('usernames') . '/' . $oldUsername . '.json');
                }

                $u['username'] = $newUsername;

                $parentDir     = dirname($userDir);
                $newFolderName = $newUsername . '_' . $u['id'];
                $newDir        = $parentDir . '/' . $newFolderName;
                if ($newDir !== $userDir && !is_dir($newDir)) {
                    if (@rename($userDir, $newDir)) {
                        $userDir = $newDir;
                    }
                }
            }
        }

        if (isset($input['email'])) $u['email'] = trim($input['email']);

        $oldWA = preg_replace('/\D+/', '', (string)($u['nomorwa'] ?? ''));
        if (isset($input['nomorwa'])) {
            $newWA = preg_replace('/\D+/', '', (string)$input['nomorwa']);
            if ($newWA !== '' && $newWA !== $oldWA) {
                $existingWADir = scan_user_folder_by('nomorwa', $newWA);
                if ($existingWADir && realpath($existingWADir) !== realpath($userDir)) {
                    dt17_respond(['status' => false, 'message' => 'Nomor WhatsApp sudah digunakan oleh mitra lain!'], 200, $token);
                }
                if (!empty($oldWA)) {
                    @unlink(get_index_dir('wa') . '/' . $oldWA . '.json');
                }
                $u['nomorwa'] = $newWA;
            }
        }

        if (isset($input['role'])) {
            $newRole = strtolower(trim((string)$input['role']));
            if (in_array($newRole, ['admin', 'seller', 'reseller'], true)) {
                $u['role'] = $newRole;
                if ($newRole === 'seller' || $newRole === 'admin') {
                    $u['telebot_unlocked'] = true;
                }
            }
        }

        if (isset($input['account_type'])) {
            $newAccType = strtolower(trim((string)$input['account_type']));
            $u['account_type'] = $newAccType;
            if (!isset($input['allowed_apis']) && function_exists('get_user_allowed_apis')) {
                $u['allowed_apis'] = get_user_allowed_apis($u);
            }
        }
        $curAccType = strtolower((string)($u['account_type'] ?? 'all'));

        if (isset($input['allowed_apis'])) {
            $u['allowed_apis'] = is_array($input['allowed_apis']) ? array_values($input['allowed_apis']) : array_filter(array_map('trim', explode(',', (string)$input['allowed_apis'])));
        }

        if (isset($input['markup_api1'])) $u['markup_api1'] = (int)$input['markup_api1'];
        if (isset($input['markup_api2'])) $u['markup_api2'] = (int)$input['markup_api2'];
        if (isset($input['markup_api3'])) $u['markup_api3'] = (int)$input['markup_api3'];
        if (isset($input['markup_api4'])) $u['markup_api4'] = (int)$input['markup_api4'];

        if (isset($input['custom_markups']) && is_array($input['custom_markups'])) {
            $u['custom_markups'] = $input['custom_markups'];
        }

        if (isset($input['ip_whitelist'])) $u['ip_whitelist'] = trim($input['ip_whitelist']);
        if (isset($input['callback_url'])) $u['callback_url'] = trim($input['callback_url']);

        if (isset($input['verified'])) {
            $newVerState = (bool)$input['verified'];
            $u['verified'] = $newVerState;
            $u['status']   = $newVerState ? 'active' : 'pending';

            if ($newVerState && empty($u['api_key'])) {
                $newKey = 'dt17_' . bin2hex(random_bytes(16));
                $u['api_key'] = $newKey;
            } elseif (!$newVerState) {
                if (!empty($u['api_key'])) {
                    @unlink(get_index_dir('api_keys') . '/' . md5(trim($u['api_key'])) . '.json');
                }
                $u['api_key'] = '';
            }
        }

        if (isset($input['email_verified'])) {
            $u['email_verified'] = (bool)$input['email_verified'];
        }

        if (isset($input['telebot_unlocked'])) {
            $u['telebot_unlocked'] = (bool)$input['telebot_unlocked'];
        }
        if (($u['role'] ?? '') === 'seller' || ($u['role'] ?? '') === 'admin') {
            $u['telebot_unlocked'] = true;
        }

        if (isset($input['is_blocked'])) {
            $u['is_blocked'] = (bool)$input['is_blocked'];
            $u['status'] = $u['is_blocked'] ? 'blocked' : (!empty($u['verified']) ? 'active' : 'pending');
        }

        if (!empty($input['password'])) {
            $u['password'] = password_hash($input['password'], PASSWORD_DEFAULT);
            $u['session_token'] = bin2hex(random_bytes(24));
        }

        if (isset($input['api1_private_mode'])) {
            $u['api1_private_mode'] = (bool)$input['api1_private_mode'];
            $u['api1_mode'] = $u['api1_private_mode'] ? 'private' : 'default';
        }

        if (isset($input['api1_private']) && is_array($input['api1_private'])) {
            $priv = $input['api1_private'];
            $u['api1_private'] = [
                'enabled'        => !empty($u['api1_private_mode']) || !empty($priv['enabled']),
                'kodereseller'   => trim((string)($priv['kodereseller'] ?? '')),
                'pin'            => trim((string)($priv['pin'] ?? '')),
                'password'       => trim((string)($priv['password'] ?? '')),
                'baseUrlNew'     => trim((string)($priv['baseUrlNew'] ?? 'http://213.163.206.110:3333/api')),
                'baseUrlOld'     => trim((string)($priv['baseUrlOld'] ?? 'https://panel.khfy-store.com/api_v2')),
                'apiKeyOld'      => trim((string)($priv['apiKeyOld'] ?? '')),
                'apiKeyStatus'   => trim((string)($priv['apiKeyStatus'] ?? ($priv['apiKeyOld'] ?? ''))),
                'stockUrl'       => trim((string)($priv['stockUrl'] ?? 'https://panel.khfy-store.com/api_v3/cek_stock_akrab')),
                'hiddenProducts' => is_array($priv['hiddenProducts'] ?? null) ? $priv['hiddenProducts'] : []
            ];
        } elseif (isset($input['api1_kodereseller'])) {
            $u['api1_private'] = [
                'enabled'        => !empty($u['api1_private_mode']),
                'kodereseller'   => trim((string)($input['api1_kodereseller'] ?? '')),
                'pin'            => trim((string)($input['api1_pin'] ?? '')),
                'password'       => trim((string)($input['api1_password'] ?? '')),
                'baseUrlNew'     => trim((string)($input['api1_baseurlnew'] ?? 'http://213.163.206.110:3333/api')),
                'baseUrlOld'     => trim((string)($input['api1_baseurlold'] ?? 'https://panel.khfy-store.com/api_v2')),
                'apiKeyOld'      => trim((string)($input['api1_apikeyold'] ?? '')),
                'apiKeyStatus'   => trim((string)($input['api1_apikeystatus'] ?? ($input['api1_apikeyold'] ?? ''))),
                'stockUrl'       => trim((string)($input['api1_stockurl'] ?? 'https://panel.khfy-store.com/api_v3/cek_stock_akrab')),
                'hiddenProducts' => is_array($input['api1_hiddenproducts'] ?? null) ? $input['api1_hiddenproducts'] : []
            ];
        }

        $note = trim((string)($input['saldo_note'] ?? '')) ?: 'Penyesuaian saldo oleh admin';
        $adminName = get_admin_name_by_token($token);

        if (isset($input['saldo_akrab']) || ($curAccType === 'agen_akrab' && isset($input['saldo']))) {
            $targetVal = isset($input['saldo_akrab']) ? (int)$input['saldo_akrab'] : (int)$input['saldo'];
            if ($targetVal !== (int)($u['saldo_akrab'] ?? 0)) {
                if (function_exists('ledger_set_saldo')) {
                    ledger_set_saldo($userId, $targetVal, [
                        'wallet'     => 'akrab',
                        'server'     => 'paneladmin',
                        'refid'      => 'ADJ-AKRAB-' . date('YmdHis'),
                        'keterangan' => 'Penyesuaian Saldo Akrab (API 1)',
                        'catatan'    => $note,
                        'admin'      => $adminName
                    ]);
                }
                $u['saldo_akrab'] = $targetVal;
            }
        }

        if (isset($input['saldo_api2']) || (($curAccType === 'api2' || $curAccType === 'kaje') && isset($input['saldo']))) {
            $targetVal = isset($input['saldo_api2']) ? (int)$input['saldo_api2'] : (int)$input['saldo'];
            if ($targetVal !== (int)($u['saldo_api2'] ?? 0)) {
                if (function_exists('ledger_set_saldo')) {
                    ledger_set_saldo($userId, $targetVal, [
                        'wallet'     => 'api2',
                        'server'     => 'paneladmin',
                        'refid'      => 'ADJ-API2-' . date('YmdHis'),
                        'keterangan' => 'Penyesuaian Saldo API 2 (Akrab V2)',
                        'catatan'    => $note,
                        'admin'      => $adminName
                    ]);
                }
                $u['saldo_api2'] = $targetVal;
            }
        }

        if (isset($input['saldo_api3']) || (($curAccType === 'api3' || $curAccType === 'ics') && isset($input['saldo']))) {
            $targetVal = isset($input['saldo_api3']) ? (int)$input['saldo_api3'] : (int)$input['saldo'];
            if ($targetVal !== (int)($u['saldo_api3'] ?? 0)) {
                if (function_exists('ledger_set_saldo')) {
                    ledger_set_saldo($userId, $targetVal, [
                        'wallet'     => 'api3',
                        'server'     => 'paneladmin',
                        'refid'      => 'ADJ-API3-' . date('YmdHis'),
                        'keterangan' => 'Penyesuaian Saldo API 3 (ICS Store)',
                        'catatan'    => $note,
                        'admin'      => $adminName
                    ]);
                }
                $u['saldo_api3'] = $targetVal;
            }
        }

        if (isset($input['saldo_ppob']) || ($curAccType === 'ppob' && isset($input['saldo']))) {
            $targetVal = isset($input['saldo_ppob']) ? (int)$input['saldo_ppob'] : (int)$input['saldo'];
            if ($targetVal !== (int)($u['saldo_ppob'] ?? 0)) {
                if (function_exists('ledger_set_saldo')) {
                    ledger_set_saldo($userId, $targetVal, [
                        'wallet'     => 'ppob',
                        'server'     => 'paneladmin',
                        'refid'      => 'ADJ-PPOB-' . date('YmdHis'),
                        'keterangan' => 'Penyesuaian Saldo PPOB (API 4)',
                        'catatan'    => $note,
                        'admin'      => $adminName
                    ]);
                }
                $u['saldo_ppob'] = $targetVal;
            }
        }

        if ($curAccType === 'ppob' || $curAccType === 'api4') {
            $u['saldo'] = (int)($u['saldo_ppob'] ?? 0);
        } elseif ($curAccType === 'api3' || $curAccType === 'ics') {
            $u['saldo'] = (int)($u['saldo_api3'] ?? 0);
        } elseif ($curAccType === 'api2' || $curAccType === 'kaje') {
            $u['saldo'] = (int)($u['saldo_api2'] ?? 0);
        } else {
            $u['saldo'] = (int)($u['saldo_akrab'] ?? 0);
        }

        write_user_to_dir($userDir, $u);
        dt17_respond([
            'status'  => true,
            'message' => 'Data user, level akun [' . strtoupper($u['role']) . '], status verifikasi, dan saldo berhasil diperbarui!',
            'data'    => normalize_user_response($u, true)
        ], 200, $token);
        break;

    case 'admin_toggle_verify':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $targetId = $input['target_id'] ?? $input['uid'] ?? '';
        $userDir  = resolve_user_dir_by_id($targetId);
        if (!$userDir && !empty($input['username'])) {
            $userDir = resolve_user_dir_by_username($input['username']);
        }
        if (!$userDir) { dt17_respond(['status' => false, 'message' => 'User tidak ditemukan'], 200, $token); }

        $u = read_user_from_dir($userDir);
        $isVer = !empty($input['verified']);

        $targetRole = strtolower(trim((string)($input['role'] ?? $input['account_level'] ?? 'reseller')));
        if (!in_array($targetRole, ['seller', 'reseller', 'admin'], true)) {
            $targetRole = 'reseller';
        }

        $u['verified'] = $isVer;
        $u['status']   = $isVer ? 'active' : 'pending';

        if ($isVer) {
            $u['role'] = $targetRole;
            if ($targetRole === 'seller') {
                $u['markup_api1']      = 0;
                $u['markup_api2']      = 0;
                $u['markup_api3']      = 0;
                $u['markup_api4']      = 150;
                $u['telebot_unlocked'] = true;
            } elseif ($targetRole === 'reseller') {
                $u['markup_api1']      = 2000;
                $u['markup_api2']      = 1500;
                $u['markup_api3']      = 1000;
                $u['markup_api4']      = 250;
                $u['telebot_unlocked'] = !empty($input['telebot_unlocked']);
            }

            if (empty($u['api_key'])) {
                $newKey = 'dt17_' . bin2hex(random_bytes(16));
                $u['api_key'] = $newKey;
                @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($newKey)) . '.json', basename($userDir));
            }
        } else {
            if (!empty($u['api_key'])) {
                @unlink(get_index_dir('api_keys') . '/' . md5(trim($u['api_key'])) . '.json');
            }
            $u['api_key'] = '';
        }

        write_user_to_dir($userDir, $u);
        dt17_respond([
            'status'  => true,
            'message' => $isVer ? "Akun berhasil diverifikasi sebagai [" . strtoupper($targetRole) . "] & API Key diaktifkan!" : "Verifikasi dicabut & API Key dinonaktifkan.",
            'data'    => normalize_user_response($u, true)
        ], 200, $token);
        break;

    case 'admin_revoke_user_key':
    case 'admin_delete_user_key':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $targetId = $input['target_id'] ?? $input['uid'] ?? '';
        $userDir  = resolve_user_dir_by_id($targetId);
        if (!$userDir) { dt17_respond(['status' => false, 'message' => 'User tidak ditemukan'], 200, $token); }

        $u      = read_user_from_dir($userDir);
        $oldKey = $u['api_key'] ?? '';
        $u['api_key']  = '';
        $u['verified'] = false;

        if (!empty($oldKey)) {
            @unlink(get_index_dir('api_keys') . '/' . md5(trim($oldKey)) . '.json');
        }
        write_user_to_dir($userDir, $u);
        dt17_respond([
            'status'  => true,
            'message' => 'API Key berhasil dihapus/dicabut secara permanen!',
            'data'    => normalize_user_response($u, true)
        ], 200, $token);
        break;

    case 'admin_block_user':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $targetId  = $input['target_id'] ?? '';
        $isBlocked = !empty($input['is_blocked']);
        $userDir   = resolve_user_dir_by_id($targetId);
        if (!$userDir) { dt17_respond(['status' => false, 'message' => 'User tidak ditemukan'], 200, $token); }

        $u = read_user_from_dir($userDir);
        $u['is_blocked'] = $isBlocked;
        $u['status']     = $isBlocked ? 'blocked' : (!empty($u['verified']) ? 'active' : 'pending');
        write_user_to_dir($userDir, $u);
        dt17_respond([
            'status'  => true,
            'message' => $isBlocked ? 'User berhasil diblokir' : 'Blokir user berhasil dibuka',
            'data'    => normalize_user_response($u, true)
        ], 200, $token);
        break;

    case 'admin_block_404_user':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $targetId  = $input['target_id'] ?? '';
        $block404  = !empty($input['block_404']);
        $userDir   = resolve_user_dir_by_id($targetId);
        if (!$userDir) { dt17_respond(['status' => false, 'message' => 'User tidak ditemukan'], 200, $token); }

        $u = read_user_from_dir($userDir);
        if (($u['role'] ?? '') === 'admin') {
            dt17_respond(['status' => false, 'message' => 'Tidak dapat menerapkan Blokir 404 pada akun Admin!'], 200, $token);
        }

        $u['block_404'] = $block404;
        $ipMap  = load_blocked_404_ips();
        $lastIp = trim((string)($u['last_ip'] ?? ''));

        if ($block404) {
            if (!empty($lastIp)) {
                $ipMap[$lastIp] = [
                    'user_id'    => $u['id'] ?? $targetId,
                    'username'   => $u['username'] ?? '',
                    'blocked_at' => date('Y-m-d H:i:s')
                ];
            }
        } else {
            foreach ($ipMap as $ipKey => $meta) {
                if (($meta['user_id'] ?? '') === ($u['id'] ?? $targetId) || (!empty($lastIp) && $ipKey === $lastIp)) {
                    unset($ipMap[$ipKey]);
                }
            }
        }

        save_blocked_404_ips($ipMap);
        write_user_to_dir($userDir, $u);

        dt17_respond([
            'status'  => true,
            'message' => $block404
                ? 'Blokir 404 Permanen diaktifkan untuk ' . ($u['username'] ?? $targetId) . ($lastIp ? " (IP $lastIp ikut dikunci)." : '.')
                : 'Blokir 404 dicabut untuk ' . ($u['username'] ?? $targetId) . '. Informasikan user agar menghapus cache / data situs browsernya agar web kembali terbuka.',
            'data'    => normalize_user_response($u, true)
        ], 200, $token);
        break;

    case 'admin_regen_user_key':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $targetId = $input['target_id'] ?? '';
        $userDir  = resolve_user_dir_by_id($targetId);
        if (!$userDir) { dt17_respond(['status' => false, 'message' => 'User tidak ditemukan'], 200, $token); }

        $u      = read_user_from_dir($userDir);
        $oldKey = $u['api_key'] ?? '';
        $newKey = 'dt17_' . bin2hex(random_bytes(16));
        $u['api_key']  = $newKey;
        $u['verified'] = true;
        $u['status']   = 'active';

        if (!empty($oldKey)) {
            @unlink(get_index_dir('api_keys') . '/' . md5(trim($oldKey)) . '.json');
        }
        write_user_to_dir($userDir, $u);
        dt17_respond([
            'status'      => true,
            'message'     => 'API Key berhasil diterbitkan / di-regenerate oleh Admin',
            'new_api_key' => $newKey,
            'data'        => normalize_user_response($u, true)
        ], 200, $token);
        break;

    case 'admin_update_trx_status':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $targetUserId = $input['target_user_id'] ?? '';
        $refidH2H     = $input['refid_h2h'] ?? '';
        $newStatus    = strtoupper(trim($input['new_status'] ?? ''));
        $newSn        = trim($input['new_sn'] ?? '');

        if (empty($refidH2H) || empty($newStatus)) {
            dt17_respond(['status' => false, 'message' => 'RefID dan Status baru wajib diisi'], 200, $token);
        }

        $trx = find_transaction_by_any_refid($targetUserId, $refidH2H);
        if (!$trx) {
            dt17_respond(['status' => false, 'message' => 'Transaksi tidak ditemukan'], 200, $token);
        }

        $ownerId   = !empty($trx['user_id']) ? $trx['user_id'] : $targetUserId;
        $oldStatus = strtoupper($trx['status'] ?? 'PENDING');
        $srvCode   = strtolower((string)($trx['server_code'] ?? 'api1'));

        if (strpos($srvCode, 'api3') !== false || strpos($srvCode, 'ics') !== false) {
            $targetWallet = 'api3';
        } elseif (strpos($srvCode, 'api2') !== false || strpos($srvCode, 'kaje') !== false) {
            $targetWallet = 'api2';
        } elseif (strpos($srvCode, 'api4') !== false || strpos($srvCode, 'ppob') !== false) {
            $targetWallet = 'ppob';
        } else {
            $targetWallet = 'akrab';
        }

        $trx['status'] = $newStatus;
        if (!empty($newSn)) {
            $trx['sn'] = $newSn;
        }
        $trx['status_override'] = true;
        $trx['updated_at']      = date('Y-m-d H:i:s');

        if ($oldStatus !== 'GAGAL' && $newStatus === 'GAGAL') {
            $harga = (int)($trx['harga'] ?? 0);
            if ($harga > 0 && empty($trx['is_refunded'])) {
                if (function_exists('ledger_refund')) {
                    ledger_refund($ownerId, $harga, [
                        'refid'       => $trx['refid_h2h'] ?? '-',
                        'refid_pusat' => $trx['refid_pusat'] ?? '',
                        'wallet'      => $targetWallet,
                        'kode_produk' => $trx['kode_produk'] ?? '',
                        'target'      => $trx['target'] ?? '',
                        'server'      => $trx['server_code'] ?? 'override',
                        'status'      => 'GAGAL',
                        'catatan'     => 'Refund manual admin (Status Override -> GAGAL)'
                    ]);
                } else {
                    add_user_balance($ownerId, $harga, $trx['server_code'] ?? 'api1', $targetWallet);
                }
                $trx['is_refunded'] = true;
            }
        }

        if ($oldStatus !== 'BERHASIL' && $newStatus === 'BERHASIL') {
            $isTopupTrx = (
                strpos(strtolower($srvCode), 'topup') !== false ||
                ($trx['kode_produk'] ?? '') === 'SALDO' ||
                ($trx['kode_produk'] ?? '') === 'TOPUP_DEDICATED' ||
                strpos((string)($trx['refid_h2h'] ?? ''), 'TP-') === 0 ||
                strpos((string)($trx['refid_h2h'] ?? ''), 'TP1_') === 0
            );
            if (!$isTopupTrx && function_exists('dt17_send_telegram_trx_notif')) {
                $pName = function_exists('ledger_product_name') ? ledger_product_name($trx['kode_produk'] ?? '', $trx['produk_nama'] ?? '') : ($trx['produk_nama'] ?? $trx['kode_produk'] ?? '');
                dt17_send_telegram_trx_notif([
                    'product' => $pName,
                    'target'  => $trx['target'] ?? '',
                    'price'   => $trx['harga'] ?? 0,
                    'trx_id'  => $trx['refid_pusat'] ?: ($trx['refid_h2h'] ?: rand(1000000, 9999999))
                ]);
            }
        }

        save_user_transaction($ownerId, $trx);
        dt17_respond(['status' => true, 'message' => "Status transaksi $refidH2H berhasil diubah menjadi $newStatus", 'data' => $trx], 200, $token);
        break;

    case 'admin_delete_marked_transactions':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }

        $pin = trim((string)($input['pin'] ?? ''));
        if ($pin !== '1234') {
            dt17_respond(['status' => false, 'message' => 'PIN Keamanan salah! Penghapusan riwayat dibatalkan.'], 200, $token);
        }

        $items = $input['items'] ?? $input['transactions'] ?? [];
        if (!is_array($items) || empty($items)) {
            dt17_respond(['status' => false, 'message' => 'Tidak ada transaksi yang ditandai untuk dihapus.'], 200, $token);
        }

        $deletedCount = 0;
        foreach ($items as $item) {
            $userId = is_array($item) ? ($item['user_id'] ?? '') : '';
            $refid  = is_array($item) ? ($item['refid_h2h'] ?? $item['refid'] ?? '') : (string)$item;

            if (empty($refid)) continue;

            $userDir = null;
            if (!empty($userId)) {
                $userDir = resolve_user_dir_by_id($userId);
            }
            if (!$userDir) {
                $found = find_transaction_by_any_refid('', $refid);
                if ($found && !empty($found['user_id'])) {
                    $userDir = resolve_user_dir_by_id($found['user_id']);
                }
            }

            if ($userDir && is_dir($userDir . '/riwayat')) {
                $refClean = preg_replace('/[^a-zA-Z0-9_-]/', '', $refid);
                $trxFile  = $userDir . '/riwayat/' . $refClean . '.json';
                if (file_exists($trxFile)) {
                    @unlink($trxFile);
                    $deletedCount++;
                }
            }
        }

        dt17_respond([
            'status'        => true,
            'message'       => "Berhasil menghapus {$deletedCount} riwayat transaksi yang ditandai!",
            'deleted_count' => $deletedCount
        ], 200, $token);
        break;

    case 'admin_sync_upstream_status':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $targetUserId = $input['target_user_id'] ?? '';
        $refidH2H     = $input['refid_h2h'] ?? '';

        $trx = find_transaction_by_any_refid($targetUserId, $refidH2H);
        if (!$trx) {
            dt17_respond(['status' => false, 'message' => 'Transaksi tidak ditemukan'], 200, $token);
        }

        $rawRes = query_raw_upstream_response($trx);
        $statusSebelum = $trx['status'] ?? 'PENDING';

        dt17_respond([
            'status'                 => true,
            'message'                => 'Berhasil menarik respon dari server pusat (Hanya Test Respon)',
            'raw_response'           => $rawRes,
            'refid_h2h'              => $trx['refid_h2h'] ?? $refidH2H,
            'refid_pusat'            => $trx['refid_pusat'] ?? '',
            'status_sebelum_sinkron' => $statusSebelum,
            'status_setelah_sinkron' => $statusSebelum,
            'sn_terbaru'             => $trx['sn'] ?? '-'
        ], 200, $token);
        break;

    case 'get_okeconnect_config':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $cfg = get_host_api_config(true);
        $api4 = $cfg['api4'] ?? [];
        dt17_respond(['status' => true, 'data' => [
            'member_id'  => $api4['member_id'] ?? '',
            'pin'        => $api4['pin'] ?? '',
            'password'   => $api4['password'] ?? '',
            'catalog_id' => $api4['catalog_id'] ?? '905ccd028329b0a',
            'baseUrl'    => $api4['baseUrl'] ?? 'https://h2h.okeconnect.com/trx'
        ]], 200, $token);
        break;

    case 'save_okeconnect_config':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $newApi4 = [
            'api4' => [
                'member_id'  => trim($input['member_id'] ?? ''),
                'pin'        => trim($input['pin'] ?? ''),
                'password'   => trim($input['password'] ?? ''),
                'catalog_id' => trim($input['catalog_id'] ?? '905ccd028329b0a'),
                'baseUrl'    => trim($input['baseUrl'] ?? 'https://h2h.okeconnect.com/trx')
            ]
        ];
        save_host_api_config($newApi4);
        dt17_respond(['status' => true, 'message' => 'Kredensial OkeConnect (API 4) berhasil disimpan ke apikeyhost.json!'], 200, $token);
        break;

    case 'admin_get_audit':
        $token = trim((string)($input['session_token'] ?? $_GET['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $targetId = $input['target_user_id'] ?? $_GET['target_user_id'] ?? '';
        $userDir = resolve_user_dir_by_id($targetId);
        $u = read_user_from_dir($userDir);
        $normUser = normalize_user_response($u, true);

        $ledger = get_user_ledger($targetId);
        $summary = ledger_summary($ledger);
        $chain = ledger_validate_chain($ledger);

        $lastEntry = !empty($ledger) ? end($ledger) : null;
        $saldoTercatat = $lastEntry ? (int)($lastEntry['saldo_akhir'] ?? 0) : (int)($normUser['saldo'] ?? 0);

        dt17_respond(['status' => true, 'data' => [
            'user'           => $normUser ? [
                'id'                => $normUser['id'],
                'username'          => $normUser['username'],
                'email'             => $normUser['email'] ?? '',
                'nomorwa'           => $normUser['nomorwa'] ?? '',
                'role'              => $normUser['role'] ?? 'reseller',
                'account_type'      => $normUser['account_type'] ?? 'all',
                'allowed_apis'      => $normUser['allowed_apis'] ?? ['api1', 'api2', 'api3', 'api4'],
                'saldo_akrab'       => (int)($normUser['saldo_akrab'] ?? 0),
                'saldo_api2'        => (int)($normUser['saldo_api2'] ?? 0),
                'saldo_api3'        => (int)($normUser['saldo_api3'] ?? 0),
                'saldo_ppob'        => (int)($normUser['saldo_ppob'] ?? 0),
                'saldo'             => (int)($normUser['saldo'] ?? 0),
                'api1_private_mode' => !empty($normUser['api1_private_mode']),
                'is_dedicated'      => !empty($normUser['api1_private_mode'])
            ] : [],
            'saldo'          => (int)($normUser['saldo'] ?? 0),
            'saldo_akrab'    => (int)($normUser['saldo_akrab'] ?? 0),
            'saldo_api2'     => (int)($normUser['saldo_api2'] ?? 0),
            'saldo_api3'     => (int)($normUser['saldo_api3'] ?? 0),
            'saldo_ppob'     => (int)($normUser['saldo_ppob'] ?? 0),
            'saldo_tercatat' => $saldoTercatat,
            'ledger'         => $ledger,
            'summary'        => $summary,
            'chain'          => $chain
        ]], 200, $token);
        break;

    case 'admin_delete_user':
        $token = trim((string)($input['session_token'] ?? $headerToken ?? ''));
        if (!check_admin_access($token)) { auth_respond_secure(['status' => false, 'message' => 'Khusus Admin'], 403, $token); }
        $userId  = $input['target_id'] ?? '';
        $userDir = resolve_user_dir_by_id($userId);
        if (!$userDir) { dt17_respond(['status' => false, 'message' => 'User tidak ditemukan'], 200, $token); }

        $u = read_user_from_dir($userDir);
        if ($u) {
            @unlink(get_index_dir('api_keys') . '/' . md5(trim($u['api_key'] ?? '')) . '.json');
            @unlink(get_index_dir('usernames') . '/' . strtolower(trim($u['username'] ?? '')) . '.json');
            @unlink(get_index_dir('uids') . '/' . trim($u['id'] ?? '') . '.json');
            @unlink(get_index_dir('wa') . '/' . preg_replace('/\D+/', '', $u['nomorwa'] ?? '') . '.json');
        }

        $files = glob($userDir . '/riwayat/*');
        if (is_array($files)) {
            foreach ($files as $f) @unlink($f);
        }
        @rmdir($userDir . '/riwayat');
        $rem = glob($userDir . '/*');
        if (is_array($rem)) {
            foreach ($rem as $f) @unlink($f);
        }
        @rmdir($userDir);

        dt17_respond(['status' => true, 'message' => 'User dan riwayat berhasil dihapus permanen'], 200, $token);
        break;

    default:
        auth_respond_secure(['status' => false, 'message' => 'Action tidak valid'], 400, '');
        break;
}