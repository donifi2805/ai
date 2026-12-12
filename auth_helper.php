<?php
// public_html/api/sysdatabase/auth_helper.php - Enterprise Isolated User Storage, Dynamic Host Config, Multi-Wallet Strict Engine (4 Saldo Mandiri: API 1, API 2, API 3, API 4), Central Activation Engine, Idempotency Guard, Private Upstream Dedicated Engine, KaJe API2 & ICS Store API3 Integration, Hardened Telegram Auto-Notification Hub, Safe Upstream Sync & Robust Error Interceptor
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

// Di direktori yang sama (api/sysdatabase/)
require_once __DIR__ . '/ledger_helper.php';

// INTEGRASI SISTEM DARURAT (EMERGENCY HELPER)
if (file_exists(dirname(__DIR__) . '/emergency_api.php')) {
    require_once dirname(__DIR__) . '/emergency_api.php';
} elseif (file_exists(__DIR__ . '/emergency_api.php')) {
    require_once __DIR__ . '/emergency_api.php';
}

// HELPER: Mengambil root directory public_html secara presisi
function get_dt17_public_root() {
    static $root = null;
    if ($root !== null) return $root;
    $root = dirname(__DIR__, 2);
    return $root;
}

// ========================================================================
// 0. LOADER PUSAT KREDENSIAL: apikeyhost.json (100% PURE JSON CONFIG)
// ========================================================================
function get_host_api_config($forceReload = false) {
    static $config = null;
    if ($config !== null && !$forceReload) return $config;

    $publicRoot = get_dt17_public_root();
    $candidates = [
        $publicRoot . '/api/apikeyhost.json',
        dirname(__DIR__) . '/apikeyhost.json',
        $publicRoot . '/apikeyhost.json',
        dirname(__DIR__, 2) . '/api/apikeyhost.json',
        ($_SERVER['DOCUMENT_ROOT'] ?? '') . '/api/apikeyhost.json',
        ($_SERVER['DOCUMENT_ROOT'] ?? '') . '/apikeyhost.json'
    ];

    foreach ($candidates as $filePath) {
        if (!empty($filePath) && file_exists($filePath)) {
            $content = @file_get_contents($filePath);
            $parsed  = json_decode($content, true);
            if (is_array($parsed) && !empty($parsed)) {
                $config = $parsed;
                if (!isset($config['api2'])) {
                    $config['api2'] = [
                        'apiKey'  => '',
                        'baseUrl' => 'https://end.kaje-store.com'
                    ];
                }
                if (!isset($config['api3'])) {
                    $config['api3'] = [
                        'secret_key' => '',
                        'apiKey'     => '',
                        'baseUrl'    => 'https://api.ics-store.my.id/api/reseller'
                    ];
                }
                return $config;
            }
        }
    }

    $config = [
        'security' => ['enc_secret' => ''],
        'api1' => [
            'kodereseller'   => '',
            'pin'            => '',
            'password'       => '',
            'baseUrlNew'     => '',
            'baseUrlOld'     => '',
            'apiKeyOld'      => '',
            'apiKeyStatus'   => '',
            'stockUrl'       => '',
            'hiddenProducts' => []
        ],
        'api2' => [
            'apiKey'  => '',
            'baseUrl' => 'https://end.kaje-store.com'
        ],
        'api3' => [
            'secret_key' => '',
            'apiKey'     => '',
            'baseUrl'    => 'https://api.ics-store.my.id/api/reseller'
        ],
        'api4' => [
            'member_id'  => '',
            'pin'        => '',
            'password'   => '',
            'catalog_id' => '',
            'baseUrl'    => ''
        ]
    ];
    return $config;
}

function save_host_api_config($newConfig) {
    $filePath = get_dt17_public_root() . '/api/apikeyhost.json';
    if (!file_exists($filePath)) {
        $filePath = dirname(__DIR__) . '/apikeyhost.json';
    }

    $current = get_host_api_config(true);
    $merged  = array_replace_recursive($current, $newConfig);

    $fp = @fopen($filePath, 'c+');
    if ($fp && @flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    if ($fp) @fclose($fp);

    get_host_api_config(true);
    return true;
}

$hostConfig = get_host_api_config();
if (!defined('DT17_BACKEND_SECRET')) {
    define('DT17_BACKEND_SECRET', $hostConfig['security']['enc_secret'] ?? 'dt17_sec_vault_2026_9948291048123');
}

// ========================================================================
// 0.1 RESOLVER KREDENSIAL API 1 DEDICATED (PRIVATE UPSTREAM MODE)
// ========================================================================
function get_user_api1_config($userOrId) {
    $user = null;
    if (is_array($userOrId)) {
        $user = $userOrId;
    } elseif (!empty($userOrId)) {
        $userDir = resolve_user_dir_by_id($userOrId);
        if ($userDir) {
            $user = read_user_from_dir($userDir);
        }
    }

    $hostConfig = get_host_api_config();
    $defaultCfg = $hostConfig['api1'] ?? [];

    if ($user && is_array($user)) {
        $isPrivate = !empty($user['api1_private_mode']) 
            || (($user['api1_mode'] ?? '') === 'private') 
            || !empty($user['api1_private']['enabled']);
            
        $priv = $user['api1_private'] ?? [];
        if ($isPrivate && !empty($priv['kodereseller'])) {
            $privKeyOld    = trim((string)($priv['apiKeyOld'] ?? '')) ?: trim((string)($defaultCfg['apiKeyOld'] ?? ''));
            $privKeyStatus = trim((string)($priv['apiKeyStatus'] ?? '')) ?: $privKeyOld;
            return [
                'is_private'     => true,
                'kodereseller'   => trim((string)($priv['kodereseller'] ?? '')),
                'pin'            => trim((string)($priv['pin'] ?? '')),
                'password'       => trim((string)($priv['password'] ?? '')),
                'baseUrlNew'     => trim((string)($priv['baseUrlNew'] ?? '')) ?: ($defaultCfg['baseUrlNew'] ?? 'http://213.163.206.110:3333/api'),
                'baseUrlOld'     => trim((string)($priv['baseUrlOld'] ?? '')) ?: ($defaultCfg['baseUrlOld'] ?? 'https://panel.khfy-store.com/api_v2'),
                'apiKeyOld'      => $privKeyOld,
                'apiKeyStatus'   => $privKeyStatus,
                'stockUrl'       => trim((string)($priv['stockUrl'] ?? '')) ?: ($defaultCfg['stockUrl'] ?? 'https://panel.khfy-store.com/api_v3/cek_stock_akrab'),
                'hiddenProducts' => (!empty($priv['hiddenProducts']) && is_array($priv['hiddenProducts'])) ? $priv['hiddenProducts'] : ($defaultCfg['hiddenProducts'] ?? [])
            ];
        }
    }

    $defaultCfg['is_private'] = false;
    return $defaultCfg;
}

// ========================================================================
// 1. IP DETECTION & STRICT WHITELIST ENFORCEMENT ENGINE
// ========================================================================
function get_client_ip() {
    $headers = [
        'HTTP_CF_CONNECTING_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_CLIENT_IP',
        'REMOTE_ADDR'
    ];

    foreach ($headers as $h) {
        if (!empty($_SERVER[$h])) {
            $ips = explode(',', $_SERVER[$h]);
            $ip  = trim($ips[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function validate_user_ip_whitelist($user, &$detectedIp = '') {
    $detectedIp = get_client_ip();
    $raw        = trim((string)($user['ip_whitelist'] ?? ''));

    if ($raw === '') {
        return false;
    }

    $allowedList = is_array($raw) ? $raw : array_filter(array_map('trim', explode(',', $raw)));

    if (empty($allowedList)) {
        return false;
    }

    if (in_array('*', $allowedList, true) || in_array($detectedIp, $allowedList, true)) {
        return true;
    }

    return false;
}

// ========================================================================
// 2. VALIDASI IZIN HAK AKSES TIPE AKUN FLEKSIBEL (MIXED SERVER ACCESS)
// ========================================================================
function get_user_allowed_apis($user) {
    if (!is_array($user)) return [];
    if (($user['role'] ?? '') === 'admin') {
        return ['api1', 'api2', 'api3', 'api4'];
    }

    if (!empty($user['allowed_apis'])) {
        $raw = is_array($user['allowed_apis']) ? $user['allowed_apis'] : explode(',', (string)$user['allowed_apis']);
        $normalized = [];
        foreach ($raw as $a) {
            $val = strtolower(trim((string)$a));
            if ($val === '1' || $val === 'api1') $val = 'api1';
            elseif ($val === '2' || $val === 'api2') $val = 'api2';
            elseif ($val === '3' || $val === 'api3' || $val === 'ics') $val = 'api3';
            elseif ($val === '4' || $val === 'api4' || $val === 'ppob') $val = 'api4';
            if (!empty($val)) $normalized[] = $val;
        }
        if (!empty($normalized)) {
            return array_values(array_unique($normalized));
        }
    }

    $accType = strtolower(trim((string)($user['account_type'] ?? '')));

    $typeMap = [
        'all'              => ['api1', 'api2', 'api3', 'api4'],
        'super'            => ['api1', 'api2', 'api3', 'api4'],
        'shared'           => ['api1', 'api2', 'api3', 'api4'],
        'akrab_api2_ppob'  => ['api1', 'api2', 'api3', 'api4'],
        'full'             => ['api1', 'api2', 'api3', 'api4'],
        'akrab_api2'       => ['api1', 'api2'],
        'api1_api2'        => ['api1', 'api2'],
        'akrab_ppob'       => ['api1', 'api4'],
        'api1_api4'        => ['api1', 'api4'],
        'api2_ppob'        => ['api2', 'api4'],
        'kaje_ppob'        => ['api2', 'api4'],
        'api2'             => ['api2'],
        'kaje'             => ['api2'],
        'api3'             => ['api3'],
        'ics'              => ['api3'],
        'ppob'             => ['api4'],
        'api4'             => ['api4'],
        'agen_akrab'       => ['api1'],
        'api1'             => ['api1']
    ];

    if ($accType !== '' && isset($typeMap[$accType])) {
        return $typeMap[$accType];
    }

    return ['api1'];
}

function check_user_api_permission($user, $apiCode) {
    if (!is_array($user)) return ['allowed' => false, 'message' => 'User tidak valid'];
    if (($user['role'] ?? '') === 'admin') return ['allowed' => true];

    $apiCode = strtolower(trim((string)$apiCode));
    $allowed = get_user_allowed_apis($user);

    if (in_array($apiCode, $allowed, true)) {
        return ['allowed' => true];
    }

    $serverNames = [
        'api1' => 'Server 1 (XL Akrab)',
        'api2' => 'Server 2 (Akrab V2 / KaJe)',
        'api3' => 'Server 3 (ICS Store)',
        'api4' => 'Server 4 (PPOB & E-Wallet)'
    ];
    $srvName = $serverNames[$apiCode] ?? "Server $apiCode";

    return [
        'allowed' => false,
        'message' => "Akses Ditolak: Akun Anda tidak diizinkan untuk layanan {$srvName}. Hubungi Admin untuk aktivasi!"
    ];
}

// ========================================================================
// 3. DYNAMIC SESSION-DERIVED KEY ENCRYPTION ENGINE (E2EE)
// ========================================================================
function dt17_get_derived_key($sid = '') {
    $master   = defined('DT17_BACKEND_SECRET') ? DT17_BACKEND_SECRET : 'dt17_sec_vault_2026_9948291048123';
    $cleanSid = trim((string)$sid);
    if (!empty($cleanSid)) {
        return hash('sha256', $master . ':' . $cleanSid, true);
    }
    return hash('sha256', $master, true);
}

function dt17_sec_decrypt($b64Cipher, $b64Iv, $sid = '') {
    $key         = dt17_get_derived_key($sid);
    $cipherBytes = base64_decode($b64Cipher);
    $ivBytes     = base64_decode($b64Iv);
    if ($cipherBytes === false || $ivBytes === false) return null;
    $raw = openssl_decrypt($cipherBytes, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $ivBytes);
    return $raw ? json_decode($raw, true) : null;
}

function dt17_sec_encrypt($data, $sid = '') {
    $key       = dt17_get_derived_key($sid);
    $iv        = random_bytes(16);
    $plainText = is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $raw       = openssl_encrypt($plainText, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    $payload   = [
        '_sec' => base64_encode($raw),
        '_iv'  => base64_encode($iv),
        '_t'   => time()
    ];
    if (!empty($sid)) {
        $payload['_sid'] = (string)$sid;
    }
    return $payload;
}

function dt17_unwrap_input(&$input) {
    if (is_array($input) && isset($input['_sec'], $input['_iv'])) {
        $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
        $sid     = $input['_sid'] ?? ($headers['X-SESSION-TOKEN'] ?? '');
        $dec     = dt17_sec_decrypt($input['_sec'], $input['_iv'], $sid);
        if (is_array($dec)) {
            $input = array_merge($input, $dec);
            unset($input['_sec'], $input['_iv'], $input['_sid'], $input['_t']);
            if (!defined('DT17_CLIENT_ENCRYPTED')) {
                define('DT17_CLIENT_ENCRYPTED', true);
            }
            if (!defined('DT17_ACTIVE_SID') && !empty($sid)) {
                define('DT17_ACTIVE_SID', (string)$sid);
            }
        } else {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'Security Handshake / Decryption Failed']);
            exit;
        }
    }
}

function dt17_respond($data, $httpCode = 200, $explicitSid = null) {
    if (ob_get_length()) ob_clean();
    http_response_code($httpCode);
    $headers     = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
    $isWebClient = defined('DT17_CLIENT_ENCRYPTED') 
        || !empty($headers['X-CLIENT-SECURE']) 
        || !empty($_SERVER['HTTP_X_CLIENT_SECURE']);

    if ($isWebClient) {
        $sid = $explicitSid ?: (defined('DT17_ACTIVE_SID') ? DT17_ACTIVE_SID : '');
        echo json_encode(dt17_sec_encrypt($data, $sid), JSON_UNESCAPED_SLASHES);
    } else {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

// ========================================================================
// 4. STRUKTUR DIREKTORI TERISOLASI DI ROOT public_html/
// ========================================================================
function get_user_base_dir() {
    $dir = get_dt17_public_root() . '/user';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!file_exists($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "Order Deny,Allow\nDeny from all\n");
    }
    return $dir;
}

function get_index_dir($type) {
    $root = get_dt17_public_root();
    $dir  = $root . '/data_private/indexes/' . $type;
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (!file_exists($root . '/data_private/.htaccess')) {
        @file_put_contents($root . '/data_private/.htaccess', "Order Deny,Allow\nDeny from all\n");
    }
    return $dir;
}

function generate_user_uid() {
    $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $uid   = '';
    $max   = strlen($chars) - 1;
    for ($i = 0; $i < 15; $i++) {
        $uid .= $chars[random_int(0, $max)];
    }
    return $uid;
}

function sync_user_indexes($user, $folderName) {
    if (!empty($user['api_key'])) {
        @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($user['api_key'])) . '.json', $folderName);
    }
    if (!empty($user['username'])) {
        @file_put_contents(get_index_dir('usernames') . '/' . strtolower(trim($user['username'])) . '.json', $folderName);
    }
    if (!empty($user['id'])) {
        @file_put_contents(get_index_dir('uids') . '/' . trim($user['id']) . '.json', $folderName);
    }
    if (!empty($user['nomorwa'])) {
        @file_put_contents(get_index_dir('wa') . '/' . preg_replace('/\D+/', '', $user['nomorwa']) . '.json', $folderName);
    }
}

function scan_user_folder_by($field, $val) {
    $base    = get_user_base_dir();
    $folders = glob($base . '/*', GLOB_ONLYDIR);
    $target  = strtolower(trim((string)$val));
    if (is_array($folders)) {
        foreach ($folders as $f) {
            if (basename($f) === '_pending_reg') continue;
            $uFile = $f . '/user.json';
            if (file_exists($uFile)) {
                $u = json_decode(@file_get_contents($uFile), true);
                if (is_array($u) && isset($u[$field]) && strtolower(trim((string)$u[$field])) === $target) {
                    sync_user_indexes($u, basename($f));
                    return $f;
                }
            }
        }
    }
    return null;
}

function resolve_user_dir_by_key($apiKey) {
    $cleanKey = trim((string)$apiKey);
    if (empty($cleanKey)) return null;
    $hash    = md5($cleanKey);
    $idxFile = get_index_dir('api_keys') . '/' . $hash . '.json';
    if (file_exists($idxFile)) {
        $folder   = trim((string)@file_get_contents($idxFile));
        $fullPath = get_user_base_dir() . '/' . $folder;
        if (is_dir($fullPath)) return $fullPath;
    }
    return scan_user_folder_by('api_key', $cleanKey);
}

function resolve_user_dir_by_username($username) {
    $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', strtolower(trim($username)));
    if (empty($clean)) return null;
    $idxFile = get_index_dir('usernames') . '/' . $clean . '.json';
    if (file_exists($idxFile)) {
        $folder   = trim((string)@file_get_contents($idxFile));
        $fullPath = get_user_base_dir() . '/' . $folder;
        if (is_dir($fullPath)) return $fullPath;
    }
    return scan_user_folder_by('username', $username);
}

function resolve_user_dir_by_id($userId) {
    $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($userId));
    if (empty($clean)) return null;
    $idxFile = get_index_dir('uids') . '/' . $clean . '.json';
    if (file_exists($idxFile)) {
        $folder   = trim((string)@file_get_contents($idxFile));
        $fullPath = get_user_base_dir() . '/' . $folder;
        if (is_dir($fullPath)) return $fullPath;
    }
    return scan_user_folder_by('id', $userId);
}

function read_user_from_dir($userDir) {
    if (!$userDir || !is_dir($userDir)) return null;
    $uFile = $userDir . '/user.json';
    if (!file_exists($uFile)) return null;

    $fp = @fopen($uFile, 'r');
    if (!$fp) return null;
    $content = '';
    if (@flock($fp, LOCK_SH)) {
        $content = @stream_get_contents($fp);
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
    $u = json_decode($content, true);

    if (is_array($u) && !empty($u['verified']) && ($u['verified'] === true || $u['verified'] === '1' || $u['verified'] === 1)) {
        if (empty($u['api_key']) || strlen(trim((string)$u['api_key'])) < 10) {
            $newKey = 'dt17_' . bin2hex(random_bytes(16));
            $u['api_key'] = $newKey;
            @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($newKey)) . '.json', basename($userDir));
            write_user_to_dir($userDir, $u);
        }
    }

    return $u;
}

function write_user_to_dir($userDir, $userData) {
    if (!$userDir || !is_dir($userDir)) return false;
    $uFile = $userDir . '/user.json';
    $fp    = @fopen($uFile, 'c+');
    if (!$fp) return false;

    if (@flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($userData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
    sync_user_indexes($userData, basename($userDir));
    return true;
}

// ========================================================================
// 4.1 CENTRAL ACTIVATION ENGINE (SELLER VIP & RESELLER AUTO-KEY DISPATCHER)
// ========================================================================
function activate_user_account($userOrIdOrUsername, $role = 'reseller') {
    $userDir = null;
    if (is_array($userOrIdOrUsername)) {
        if (!empty($userOrIdOrUsername['id'])) $userDir = resolve_user_dir_by_id($userOrIdOrUsername['id']);
        if (!$userDir && !empty($userOrIdOrUsername['username'])) $userDir = resolve_user_dir_by_username($userOrIdOrUsername['username']);
    } else {
        $ident = trim((string)$userOrIdOrUsername);
        $userDir = resolve_user_dir_by_id($ident);
        if (!$userDir) $userDir = resolve_user_dir_by_username($ident);
    }

    if (!$userDir || !is_dir($userDir)) return false;

    $u = read_user_from_dir($userDir);
    if (!$u || !is_array($u)) return false;

    $targetRole = strtolower(trim((string)$role));
    if (!in_array($targetRole, ['seller', 'reseller', 'admin'], true)) {
        $targetRole = 'reseller';
    }
    $isSeller = ($targetRole === 'seller');

    $u['role']             = $targetRole;
    $u['verified']         = true;
    $u['status']           = 'active';
    $u['telebot_unlocked'] = $isSeller ? true : !empty($u['telebot_unlocked']);

    if ($isSeller) {
        $u['markup_api1'] = 0;
        $u['markup_api2'] = 0;
        $u['markup_api3'] = 0;
        $u['markup_api4'] = 150;
    } else {
        $u['markup_api1'] = 2000;
        $u['markup_api2'] = 1500;
        $u['markup_api3'] = 1000;
        $u['markup_api4'] = 250;
    }

    if (empty($u['api_key']) || strlen(trim((string)$u['api_key'])) < 10) {
        $u['api_key'] = 'dt17_' . bin2hex(random_bytes(16));
    }

    write_user_to_dir($userDir, $u);
    @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($u['api_key'])) . '.json', basename($userDir));
    return $u;
}

// ========================================================================
// 5. ATOMIC MULTI-WALLET MUTATION ENGINE (4 SALDO MANDIRI TERISOLASI)
// ========================================================================
function deduct_user_balance_atomic($userId, $amount, $serverCode = 'api1', $explicitWallet = '') {
    $amount = (int)$amount;
    if ($amount <= 0) return true;

    $userDir = resolve_user_dir_by_id($userId);
    if ($userDir) {
        $uFile = $userDir . '/user.json';
        $fp    = @fopen($uFile, 'c+');
        if ($fp) {
            $success   = false;
            $remaining = 0;
            if (@flock($fp, LOCK_EX)) {
                $content = @stream_get_contents($fp);
                $user    = json_decode($content, true) ?: [];

                $accType     = strtolower((string)($user['account_type'] ?? 'agen_akrab'));
                $targetField = ledger_resolve_wallet_field($accType, $serverCode, $explicitWallet);

                if ($targetField === 'saldo_api2') {
                    $cur = (int)($user['saldo_api2'] ?? 0);
                    if ($cur >= $amount) {
                        $remaining          = $cur - $amount;
                        $user['saldo_api2'] = $remaining;
                        if ($accType === 'api2' || $accType === 'kaje') {
                            $user['saldo']  = $remaining;
                        }
                        $success            = true;
                    }
                } elseif ($targetField === 'saldo_api3') {
                    $cur = (int)($user['saldo_api3'] ?? 0);
                    if ($cur >= $amount) {
                        $remaining          = $cur - $amount;
                        $user['saldo_api3'] = $remaining;
                        if ($accType === 'api3' || $accType === 'ics') {
                            $user['saldo']  = $remaining;
                        }
                        $success            = true;
                    }
                } elseif ($targetField === 'saldo_ppob') {
                    $cur = (int)($user['saldo_ppob'] ?? 0);
                    if ($cur >= $amount) {
                        $remaining          = $cur - $amount;
                        $user['saldo_ppob'] = $remaining;
                        if ($accType === 'ppob' || $accType === 'api4') {
                            $user['saldo']  = $remaining;
                        }
                        $success            = true;
                    }
                } else {
                    $cur = (int)($user['saldo_akrab'] ?? $user['saldo'] ?? 0);
                    if ($cur >= $amount) {
                        $remaining           = $cur - $amount;
                        $user['saldo_akrab'] = $remaining;
                        $user['saldo']       = $remaining;
                        $success             = true;
                    }
                }

                if ($success) {
                    ftruncate($fp, 0);
                    rewind($fp);
                    fwrite($fp, json_encode($user, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                    fflush($fp);
                }
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
            return $success ? $remaining : false;
        }
    }
    return false;
}

function deduct_user_balance($userId, $amount, $serverCode = 'api1') {
    return deduct_user_balance_atomic($userId, $amount, $serverCode);
}

function add_user_balance($userId, $amount, $serverCode = 'api1', $explicitWallet = '') {
    $amount = (int)$amount;
    if ($amount <= 0) return 0;

    $userDir = resolve_user_dir_by_id($userId);
    if ($userDir) {
        $uFile = $userDir . '/user.json';
        $fp    = @fopen($uFile, 'c+');
        if ($fp) {
            $newSaldo = 0;
            if (@flock($fp, LOCK_EX)) {
                $content = @stream_get_contents($fp);
                $user    = json_decode($content, true) ?: [];

                $accType     = strtolower((string)($user['account_type'] ?? 'agen_akrab'));
                $targetField = ledger_resolve_wallet_field($accType, $serverCode, $explicitWallet);

                if ($targetField === 'saldo_api2') {
                    $cur                = (int)($user['saldo_api2'] ?? 0);
                    $newSaldo           = $cur + $amount;
                    $user['saldo_api2'] = $newSaldo;
                    if ($accType === 'api2' || $accType === 'kaje') {
                        $user['saldo']  = $newSaldo;
                    }
                } elseif ($targetField === 'saldo_api3') {
                    $cur                = (int)($user['saldo_api3'] ?? 0);
                    $newSaldo           = $cur + $amount;
                    $user['saldo_api3'] = $newSaldo;
                    if ($accType === 'api3' || $accType === 'ics') {
                        $user['saldo']  = $newSaldo;
                    }
                } elseif ($targetField === 'saldo_ppob') {
                    $cur                = (int)($user['saldo_ppob'] ?? 0);
                    $newSaldo           = $cur + $amount;
                    $user['saldo_ppob'] = $newSaldo;
                    if ($accType === 'ppob' || $accType === 'api4') {
                        $user['saldo']  = $newSaldo;
                    }
                } else {
                    $cur                 = (int)($user['saldo_akrab'] ?? $user['saldo'] ?? 0);
                    $newSaldo            = $cur + $amount;
                    $user['saldo_akrab'] = $newSaldo;
                    $user['saldo']       = $newSaldo;
                }

                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($user, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                fflush($fp);
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
            return $newSaldo;
        }
    }
    return 0;
}

function get_users_data() {
    $base    = get_user_base_dir();
    $folders = glob($base . '/*', GLOB_ONLYDIR);
    $all     = [];
    if (is_array($folders)) {
        foreach ($folders as $f) {
            if (basename($f) === '_pending_reg') continue;
            $u = read_user_from_dir($f);
            if ($u && is_array($u)) $all[] = $u;
        }
    }
    return $all;
}

function is_user_verified_by_admin($user) {
    if (!is_array($user)) return false;
    if (($user['role'] ?? '') === 'admin') return true;
    return !empty($user['verified']) && ($user['verified'] === true || $user['verified'] === '1' || $user['verified'] === 1);
}

function validate_api_key($apiKey) {
    $cleanKey = trim((string)$apiKey);
    if (empty($cleanKey)) return false;

    $userDir = resolve_user_dir_by_key($cleanKey);
    $user    = null;
    if ($userDir) {
        $user = read_user_from_dir($userDir);
    }
    if (!$user) {
        $users = get_users_data();
        foreach ($users as $u) {
            if (isset($u['api_key']) && trim((string)$u['api_key']) === $cleanKey) {
                $user = $u;
                break;
            }
        }
    }
    if (!$user) return false;

    if (!empty($user['is_blocked']) || ($user['status'] ?? '') === 'blocked' || ($user['status'] ?? '') === 'suspended') {
        return false;
    }

    $role = strtolower(trim((string)($user['role'] ?? 'reseller')));
    $isTokenVerified = (!empty($user['verified']) && ($user['verified'] === true || $user['verified'] === '1' || $user['verified'] === 1));
    if (!$isTokenVerified && $role !== 'admin') {
        return false;
    }

    $user['verified']       = $isTokenVerified || $role === 'admin';
    $user['email_verified'] = !empty($user['email_verified']) || $role === 'admin';

    if (empty($user['account_type'])) {
        $user['account_type'] = 'all';
    }

    $user['saldo_akrab'] = (int)($user['saldo_akrab'] ?? $user['saldo'] ?? 0);
    $user['saldo_api2']  = (int)($user['saldo_api2'] ?? 0);
    $user['saldo_api3']  = (int)($user['saldo_api3'] ?? 0);
    $user['saldo_ppob']  = (int)($user['saldo_ppob'] ?? 0);

    $accType = strtolower(trim((string)$user['account_type']));
    if ($accType === 'api2' || $accType === 'kaje') {
        $user['saldo'] = $user['saldo_api2'];
    } elseif ($accType === 'api3' || $accType === 'ics') {
        $user['saldo'] = $user['saldo_api3'];
    } elseif ($accType === 'ppob' || $accType === 'api4') {
        $user['saldo'] = $user['saldo_ppob'];
    } else {
        $user['saldo'] = $user['saldo_akrab'];
    }

    $user['allowed_apis'] = get_user_allowed_apis($user);

    if (!isset($user['markup_api1'])) $user['markup_api1'] = (int)($user['markup'] ?? 0);
    if (!isset($user['markup_api2'])) $user['markup_api2'] = (int)($user['markup_api2'] ?? 0);
    if (!isset($user['markup_api3'])) $user['markup_api3'] = (int)($user['markup_api3'] ?? 0);
    if (!isset($user['markup_api4'])) $user['markup_api4'] = (int)($user['markup_api4'] ?? ($user['markup'] ?? 0));
    if (!isset($user['ip_whitelist'])) $user['ip_whitelist'] = '';
    if (!isset($user['callback_url'])) $user['callback_url'] = '';
    if ($userDir) $user['_user_dir'] = $userDir;

    return $user;
}

function get_user_markup_for_product($user, $apiCode, $kodeProduk) {
    $globalMarkup = get_user_markup_for_api($user, $apiCode);
    if (!empty($kodeProduk) && is_array($user['custom_markups'] ?? null)) {
        $clean = strtoupper(trim((string)$kodeProduk));
        if (isset($user['custom_markups'][$clean]) && $user['custom_markups'][$clean] !== '') {
            return (int)$user['custom_markups'][$clean];
        }
    }
    return $globalMarkup;
}

function get_user_markup_for_api($user, $apiCode) {
    if (!is_array($user)) return 0;
    $apiCode = strtolower(trim((string)$apiCode));
    if ($apiCode === 'api2' || $apiCode === 'kaje') {
        return (int)($user['markup_api2'] ?? 0);
    }
    if ($apiCode === 'api3' || $apiCode === 'ics') {
        return (int)($user['markup_api3'] ?? 0);
    }
    if ($apiCode === 'api4') {
        return (int)($user['markup_api4'] ?? ($user['markup'] ?? 0));
    }
    return (int)($user['markup_api1'] ?? ($user['markup'] ?? 0));
}

function apply_user_markup(&$products, $userMarkup, $userData = null) {
    if (!is_array($products)) return;
    $globalMarkup = (int)($userMarkup ?? 0);
    $customMarkups = is_array($userData['custom_markups'] ?? null) ? $userData['custom_markups'] : [];
    foreach ($products as &$item) {
        if (!is_array($item)) continue;
        $code = strtoupper(trim((string)($item['kode'] ?? $item['kode_produk'] ?? $item['code'] ?? '')));
        $markup = (isset($customMarkups[$code]) && $customMarkups[$code] !== '') ? (int)$customMarkups[$code] : $globalMarkup;
        if ($markup === 0) continue;
        $keysToUpdate = ['harga_final', 'harga', 'price', 'harga_reseller', 'modal', 'harga_modal', 'harga_asli'];
        foreach ($keysToUpdate as $key) {
            if (isset($item[$key]) && is_numeric($item[$key])) {
                $item[$key] = (int)$item[$key] + $markup;
            }
        }
    }
}

// ========================================================================
// 6. RIWAYAT TRANSAKSI TERISOLASI & PENCARIAN PRESISI
// ========================================================================
function save_user_transaction($userId, $trx) {
    $userDir = resolve_user_dir_by_id($userId);
    if (!$userDir && !empty($trx['username'])) {
        $userDir = resolve_user_dir_by_username($trx['username']);
    }

    if ($userDir) {
        $riwayatDir = $userDir . '/riwayat';
        if (!is_dir($riwayatDir)) @mkdir($riwayatDir, 0755, true);
        $refClean = preg_replace('/[^a-zA-Z0-9_-]/', '', $trx['refid_h2h'] ?? ('TRX_' . time()));
        $trxFile  = $riwayatDir . '/' . $refClean . '.json';
        $fp       = @fopen($trxFile, 'c+');
        if ($fp && @flock($fp, LOCK_EX)) {
            $existing = [];
            $raw      = @stream_get_contents($fp);
            if (!empty($raw)) $existing = json_decode($raw, true) ?: [];
            $merged               = array_merge($existing, $trx);
            $merged['updated_at'] = date('Y-m-d H:i:s');
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
        if ($fp) @fclose($fp);
    }
    return $trx;
}

function get_user_transactions($userId) {
    $userDir = resolve_user_dir_by_id($userId);
    $list    = [];

    if ($userDir && is_dir($userDir . '/riwayat')) {
        $files = glob($userDir . '/riwayat/*.json');
        if (is_array($files)) {
            foreach ($files as $f) {
                $raw = @file_get_contents($f);
                if ($raw) {
                    $d = json_decode($raw, true);
                    if (is_array($d)) $list[] = $d;
                }
            }
        }
    }

    usort($list, function($a, $b) {
        return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
    });
    return $list;
}

function get_all_users_transactions() {
    $base    = get_user_base_dir();
    $folders = glob($base . '/*', GLOB_ONLYDIR);
    $all     = [];

    if (is_array($folders)) {
        foreach ($folders as $f) {
            if (basename($f) === '_pending_reg') continue;
            $riwayatDir = $f . '/riwayat';
            if (is_dir($riwayatDir)) {
                $files = glob($riwayatDir . '/*.json');
                if (is_array($files)) {
                    foreach ($files as $rf) {
                        $raw = @file_get_contents($rf);
                        if ($raw) {
                            $d = json_decode($raw, true);
                            if (is_array($d)) $all[] = $d;
                        }
                    }
                }
            }
        }
    }

    usort($all, function($a, $b) {
        return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
    });
    return $all;
}

function find_transaction_by_any_refid($userId, $refidInput) {
    $ref = trim((string)$refidInput);
    if (empty($ref)) return null;

    if (!empty($userId)) {
        $txs = get_user_transactions($userId);
        foreach ($txs as $t) {
            if (($t['refid_h2h'] ?? '') === $ref ||
                ($t['refid_pusat'] ?? '') === $ref ||
                ($t['trx_id'] ?? '') === $ref ||
                ($t['trx_id_upstream'] ?? '') === $ref) {
                return $t;
            }
        }
    }

    $all = get_all_users_transactions();
    foreach ($all as $t) {
        if (($t['refid_h2h'] ?? '') === $ref ||
            ($t['refid_pusat'] ?? '') === $ref ||
            ($t['trx_id'] ?? '') === $ref ||
            ($t['trx_id_upstream'] ?? '') === $ref) {
            return $t;
        }
    }
    return null;
}

function find_transaction_by_refid_pusat($refidPusat) {
    $ref = trim((string)$refidPusat);
    if (empty($ref)) return null;

    $base    = get_user_base_dir();
    $folders = glob($base . '/*', GLOB_ONLYDIR);
    if (is_array($folders)) {
        foreach ($folders as $f) {
            if (basename($f) === '_pending_reg') continue;
            $riwayatDir = $f . '/riwayat';
            if (is_dir($riwayatDir)) {
                $files = glob($riwayatDir . '/*.json');
                if (is_array($files)) {
                    foreach ($files as $rf) {
                        $raw = '';
                        $fp  = @fopen($rf, 'r');
                        if ($fp) {
                            if (@flock($fp, LOCK_SH)) {
                                $raw = @stream_get_contents($fp);
                                @flock($fp, LOCK_UN);
                            }
                            @fclose($fp);
                        }
                        if ($raw) {
                            $d = json_decode($raw, true);
                            if (is_array($d) && (
                                ($d['refid_pusat'] ?? '') === $ref ||
                                ($d['refid_h2h'] ?? '') === $ref ||
                                ($d['trx_id'] ?? '') === $ref ||
                                ($d['trx_id_upstream'] ?? '') === $ref
                            )) {
                                $u = read_user_from_dir($f);
                                return [
                                    'user_dir' => $f,
                                    'user'     => $u,
                                    'user_id'  => $d['user_id'] ?? ($u['id'] ?? ''),
                                    'trx'      => $d,
                                    'file'     => $rf
                                ];
                            }
                        }
                    }
                }
            }
        }
    }
    return null;
}

function check_and_set_user_cooldown($userDir, $minSeconds = 0.5) {
    if (!$userDir || !is_dir($userDir)) return true;
    $lockFile = $userDir . '/.last_req';
    $now      = microtime(true);
    $last     = (float)@file_get_contents($lockFile);
    if ($last > 0 && ($now - $last) < $minSeconds) {
        return false;
    }
    @file_put_contents($lockFile, (string)$now);
    return true;
}

function acquire_destination_lock($targetPhone) {
    $clean = preg_replace('/\D+/', '', $targetPhone);
    if (empty($clean)) return null;
    $lockDir = get_dt17_public_root() . '/data_private/dest_locks';
    if (!is_dir($lockDir)) @mkdir($lockDir, 0755, true);
    $file = $lockDir . '/' . md5($clean) . '.lock';
    $fp   = @fopen($file, 'c');
    if (!$fp || !@flock($fp, LOCK_EX | LOCK_NB)) {
        if ($fp) @fclose($fp);
        return null;
    }
    return ['fp' => $fp, 'file' => $file];
}

function release_destination_lock($lockObj) {
    if (!$lockObj || !isset($lockObj['fp'])) return;
    @flock($lockObj['fp'], LOCK_UN);
    @fclose($lockObj['fp']);
    @unlink($lockObj['file']);
}

function acquire_idempotency_lock($userId, $refid) {
    $cleanUser = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$userId);
    $cleanRef  = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$refid);
    if (empty($cleanRef)) return null;

    $lockDir = get_dt17_public_root() . '/data_private/idempotency_locks';
    if (!is_dir($lockDir)) @mkdir($lockDir, 0755, true);

    $file = $lockDir . '/' . md5($cleanUser . '_' . $cleanRef) . '.lock';
    $fp   = @fopen($file, 'c');
    if (!$fp || !@flock($fp, LOCK_EX | LOCK_NB)) {
        if ($fp) @fclose($fp);
        return null;
    }
    return ['fp' => $fp, 'file' => $file];
}

function release_idempotency_lock($lockObj) {
    if (!$lockObj || !isset($lockObj['fp'])) return;
    @flock($lockObj['fp'], LOCK_UN);
    @fclose($lockObj['fp']);
    @unlink($lockObj['file']);
}

// ========================================================================
// 7. SANITASI DATA, KEAMANAN SISTEM & NOTIFIKASI TELEGRAM OTOMATIS
// ========================================================================
function get_system_config() {
    $root     = get_dt17_public_root();
    $filePath = $root . '/data_private/system_config.json';
    if (!file_exists($filePath)) {
        $default = [
            'api_status' => ['api1' => true, 'api2' => true, 'api3' => true, 'api4' => true],
            'telegram_config' => [
                'bot_token' => '',
                'chat_id'   => '',
                'topic_id'  => ''
            ],
            'telegram_channels' => [
                'deposit' => [
                    'enabled'  => true,
                    'chat_id'  => '',
                    'topic_id' => ''
                ],
                'trx' => [
                    'enabled'  => true,
                    'chat_id'  => '',
                    'topic_id' => ''
                ]
            ]
        ];
        $dir = $root . '/data_private';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        @file_put_contents($filePath, json_encode($default, JSON_PRETTY_PRINT));
        return $default;
    }
    $cfg = json_decode(@file_get_contents($filePath), true) ?? [];
    if (!isset($cfg['api_status']['api1'])) $cfg['api_status']['api1'] = true;
    if (!isset($cfg['api_status']['api2'])) $cfg['api_status']['api2'] = true;
    if (!isset($cfg['api_status']['api3'])) $cfg['api_status']['api3'] = true;
    if (!isset($cfg['api_status']['api4'])) $cfg['api_status']['api4'] = true;
    return $cfg;
}

function save_system_config($config) {
    $dir = get_dt17_public_root() . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    @file_put_contents($dir . '/system_config.json', json_encode($config, JSON_PRETTY_PRINT));
}

function is_api_active($apiCode) {
    $config  = get_system_config();
    $apiCode = strtolower($apiCode);
    return (bool)($config['api_status'][$apiCode] ?? true);
}

function check_api_status_or_die($apiCode) {
    if (!is_api_active($apiCode)) {
        dt17_respond(['status' => false, 'message' => "Server $apiCode sedang dinonaktifkan oleh Admin."]);
    }
}

function dt17_format_indo_datetime($timestamp = null) {
    if (!$timestamp) $timestamp = time();
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $d = date('d', $timestamp);
    $m = $months[(int)date('m', $timestamp)] ?? date('F', $timestamp);
    $y = date('Y', $timestamp);
    $time = date('H:i:s', $timestamp);
    return "{$d} {$m} {$y} | {$time}";
}

function dt17_mask_phone_number($phone) {
    $clean = preg_replace('/\D/', '', (string)$phone);
    if (strlen($clean) >= 8) {
        $prefix = substr($clean, 0, 4);
        return $prefix . 'XXXXXXX';
    }
    return !empty($clean) ? ($clean . 'XXXXXXX') : '0878XXXXXXX';
}

function dt17_send_telegram_msg($botToken, $chatId, $topicId, $text) {
    $token = trim((string)$botToken);
    $chat  = trim((string)$chatId);
    if (empty($token) || empty($chat)) return false;

    $payload = [
        'chat_id'                  => $chat,
        'text'                     => $text,
        'parse_mode'               => 'HTML',
        'disable_web_page_preview' => true
    ];
    if (!empty($topicId)) {
        $payload['message_thread_id'] = (int)$topicId;
    }

    $ch = curl_init("https://api.telegram.org/bot{$token}/sendMessage");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 8
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    $json = json_decode($res, true);
    return is_array($json) && !empty($json['ok']);
}

function dt17_send_telegram_deposit_notif($params) {
    $cfg = get_system_config();
    $teleCfg  = $cfg['telegram_config'] ?? [];
    $channels = $cfg['telegram_channels'] ?? [];
    $depCh    = $channels['deposit'] ?? [];

    $enabled = isset($depCh['enabled']) ? !empty($depCh['enabled']) : true;
    if (!$enabled) return false;

    $botToken = trim((string)($teleCfg['bot_token'] ?? ''));
    $chatId   = trim((string)($depCh['chat_id'] ?? ($teleCfg['chat_id'] ?? '')));
    $topicId  = trim((string)($depCh['topic_id'] ?? ''));

    if (empty($botToken) || empty($chatId)) return false;

    $amount   = (int)($params['amount'] ?? $params['nominal'] ?? 0);
    $user     = trim((string)($params['user_id'] ?? $params['username'] ?? 'User'));
    $trxId    = trim((string)($params['trx_id'] ?? $params['ref_id'] ?? ('TU' . time())));
    $timeStr  = !empty($params['waktu']) ? $params['waktu'] : dt17_format_indo_datetime(time());
    $amountRp = 'Rp' . number_format($amount, 0, ',', '.');

    $text = "✅ <b>DEPOSIT BERHASIL</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "💳 Jumlah : {$amountRp}\n"
          . "🕒 Waktu : {$timeStr}\n"
          . "👤 User ID : {$user}\n"
          . "📌 Status : Berhasil\n"
          . "🆔 ID Transaksi : {$trxId}\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "✨ Deposit berhasil diproses ke akun Anda.\n"
          . "Terima kasih telah menggunakan layanan kami.\n"
          . "https://dompul.shop";

    return dt17_send_telegram_msg($botToken, $chatId, $topicId, $text);
}

function dt17_send_telegram_trx_notif($params) {
    $cfg = get_system_config();
    $teleCfg  = $cfg['telegram_config'] ?? [];
    $channels = $cfg['telegram_channels'] ?? [];
    $trxCh    = $channels['trx'] ?? [];

    $enabled = isset($trxCh['enabled']) ? !empty($trxCh['enabled']) : true;
    if (!$enabled) return false;

    $botToken = trim((string)($teleCfg['bot_token'] ?? ''));
    $chatId   = trim((string)($trxCh['chat_id'] ?? ($teleCfg['chat_id'] ?? '')));
    $topicId  = trim((string)($trxCh['topic_id'] ?? ''));

    if (empty($botToken) || empty($chatId)) return false;

    $product = trim((string)($params['product'] ?? $params['nama_produk'] ?? $params['kode_produk'] ?? 'Produk'));
    $target  = dt17_mask_phone_number($params['target'] ?? $params['tujuan'] ?? '');
    $price   = (int)($params['price'] ?? $params['harga'] ?? 0);
    $trxId   = trim((string)($params['trx_id'] ?? $params['ref_id'] ?? rand(1000000, 9999999)));
    $timeStr = !empty($params['waktu']) ? $params['waktu'] : dt17_format_indo_datetime(time());
    $priceRp = 'Rp ' . number_format($price, 0, ',', '.');

    $text = "✅ <b>TRANSAKSI BERHASIL</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "📦 Produk : {$product}\n"
          . "🎯 Tujuan : {$target}\n"
          . "💸 Harga : {$priceRp}\n"
          . "🕒 Waktu : {$timeStr}\n"
          . "🆔 ID Transaksi : {$trxId}\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . " ⚜️Pesanan Anda telah berhasil diproses.\n"
          . "Terima kasih atas kepercayaan Anda menggunakan layanan kami.";

    return dt17_send_telegram_msg($botToken, $chatId, $topicId, $text);
}

function clean_api_message($data) {
    if (is_array($data)) {
        $isProductArray = isset($data['kode']) || isset($data['kode_produk']) || isset($data['code']) ||
                          isset($data['harga']) || isset($data['price']) || isset($data['category']) ||
                          isset($data['kategori']) || isset($data['brand']) || isset($data['stock']);
        
        if ($isProductArray) {
            return $data;
        }

        if (isset($data[0]) && is_array($data[0])) {
            $first = $data[0];
            if (isset($first['kode']) || isset($first['kode_produk']) || isset($first['code']) || isset($first['harga'])) {
                return $data;
            }
        }

        foreach ($data as $key => $value) {
            if (in_array($key, ['data', 'products', 'produk', 'items', 'list', 'price', 'harga', 'kode', 'stock'], true) && is_array($value)) {
                $data[$key] = $value;
            } else {
                $data[$key] = clean_api_message($value);
            }
        }
        return $data;
    }

    if (!is_string($data) || empty($data)) return '-';
    $m = trim($data);

    if (preg_match('/<html|<!doctype|<body|<title/i', $m)) {
        if (preg_match('/<title>(.*?)<\/title>/i', $m, $mTitle)) {
            $titleTxt = trim(strip_tags($mTitle[1]));
            return 'Gangguan Server: ' . $titleTxt;
        }
        return 'Gangguan Server Provider (HTML Error)';
    }

    if ((strpos($m, '{') === 0 || strpos($m, '[') === 0)) {
        $parsed = json_decode($m, true);
        if (is_array($parsed)) {
            if (isset($parsed['kode']) || isset($parsed['code']) || isset($parsed['price']) || isset($parsed['harga'])) {
                return $m;
            }

            $candSn = $parsed['sn'] ?? $parsed['data']['sn'] ?? $parsed['serial_number'] ?? null;
            if ($candSn === null || trim((string)$candSn) === '' || strtolower(trim((string)$candSn)) === 'null') {
                $candSn = $parsed['keterangan'] 
                       ?? $parsed['data']['keterangan'] 
                       ?? $parsed['message'] 
                       ?? $parsed['data']['message'] 
                       ?? $parsed['msg'] 
                       ?? $parsed['note'] 
                       ?? $parsed['desc'] 
                       ?? $parsed['body_respon'] 
                       ?? null;
            }
            if ($candSn !== null) {
                $m = (string)$candSn;
            }
        }
    }

    $hasSuccessWord = (bool)preg_match('/\b(sukses|berhasil|success|done)\b/i', $m);

    if (!$hasSuccessWord && preg_match('/\b(401\s*unauthorized|unauthorized|access\s*denied|ip\s*belum\s*di-?whitelist)\b/i', $m)) {
        return 'Gagal: Akses API Provider Ditolak (401 Unauthorized / IP Hosting Belum Di-Whitelist)';
    }

    if (!$hasSuccessWord) {
        $lower           = strtolower($m);
        $balanceKeywords = [
            'not enough balance', 'insufficient balance', 'saldo reseller tidak cukup',
            'reseller balance', 'saldo anda tidak cukup untuk melakukan transaksi ini',
            'sisa saldo kamu kurang', 'saldo kamu kurang', 'saldo tidak cukup. saldo anda',
            'sgr tambah saldo', 'saldo tidak cukup. sal', 'saldo tidak cukup', 'balance not enough'
        ];
        foreach ($balanceKeywords as $kw) {
            if (strpos($lower, $kw) !== false) {
                return 'Admin Belum Restok, silakan hubungi admin untuk pengisian stok.';
            }
        }
    }

    if (preg_match('/kodereseller|password|pin[:=]|req:topup|msisdn[:=]/i', $m)) {
        if (strpos($m, '#') !== false) {
            $m = trim(substr($m, strrpos($m, '#') + 1));
        } elseif (stripos($m, 'GAGAL') !== false) {
            $m = trim(substr($m, stripos($m, 'GAGAL')));
        } else {
            $m = 'Transaksi Gagal dari Provider';
        }
        $m = preg_replace('/req:[^,\s]+[,\s]*/i', '', $m);
        $m = preg_replace('/kodereseller[:=][^,\s]+[,\s]*/i', '', $m);
        $m = preg_replace('/password[:=][^,\s]+[,\s]*/i', '', $m);
        $m = preg_replace('/pin[:=][^,\s]+[,\s]*/i', '', $m);
        $m = preg_replace('/time[:=][^,\s]+[,\s]*/i', '', $m);
        $m = preg_replace('/msisdn[:=][^,\s]+[,\s]*/i', '', $m);
        $m = preg_replace('/produk[:=][^,\s]+[,\s]*/i', '', $m);
        $m = preg_replace('/reffid[:=][^,\s]+[,\s]*/i', '', $m);
        $m = trim($m);
        if (empty($m) || preg_match('/password|kodereseller|pin[:=]/i', $m)) {
            $m = 'Transaksi Gagal dari Provider';
        }
    }

    $m = preg_replace('/^(?:RC=[^\s]+\s*)?(?:TrxID=[^\s]+\s*)?(?:RefID=[^\s]+\s*)?/i', '', $m);
    $m = preg_replace('/^[A-Z0-9_-]+\.[0-9]+\s*/i', '', $m);
    $m = preg_replace('/^T#\d+\s*(?:R#[^\s]+\s*)?/i', '', $m);
    $m = preg_replace('/R#[A-Za-z0-9\-_]+\s*/i', '', $m);
    if (strpos($m, '#') !== false) {
        $m = trim(substr($m, strpos($m, '#') + 1));
    }

    $forbiddenGateways = [
        'KHFY', 'khfy-store', 'KAJE', 'kaje-store', 'ICS', 'ics-store', 'WUZZSTORE', 'WUZZ', 'WZ',
        'OKECONNECT', 'OK2829570', 'OK980710', 'NOBU', 'QIOSPAY', 'INDOPAY'
    ];
    $pattern = '/\b(' . implode('|', $forbiddenGateways) . ')\b/i';
    $m = preg_replace($pattern, 'Provider', $m);
    $m = preg_replace('/server\s+Provider/i', 'Provider', $m);

    $m = preg_replace('/sudah pernah jam \d{1,2}:\d{1,2}(?:\:\d{1,2})?,?\s*/i', '', $m);
    $m = preg_replace('/(?:\s*[\-\–]\s*[\d\.\,]+\s*\=\s*[\d\.\,]+|\s+[\d\.\,]+\s*[\-\–]\s*[\d\.\,]+\s*\=\s*[\d\.\,]+)(\s*@\d{1,2}:\d{1,2}(?::\d{1,2})?)?/i', '', $m);
    $m = preg_replace('/\.?\s*(?:Sisa\s*)?Saldo[\s\:\.\=]*(?:Rp\.?\s*)?[\d\.\,]+(@\d{1,2}:\d{1,2})?/i', '', $m);
    $m = preg_replace('/\.?\s*Sal[\s\:\.\=]*(?:Rp\.?\s*)?[\d\.\,]+/i', '', $m);
    $m = preg_replace('/\.?\s*Hrg[\s\:\.\=]*[\d\.\,]+/i', '', $m);
    $m = preg_replace('/\.?\s*Trx ke-\d+[^\.\,\;]*/i', '', $m);
    $m = preg_replace('/\.?\s*gunakan format yang benar/i', '', $m);
    $m = preg_replace('/@\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}/i', '', $m);
    $m = preg_replace('/\s*@\d{1,2}:\d{1,2}(?::\d{1,2})?/i', '', $m);
    $m = preg_replace('/^GAGAL\.\s*/i', 'Gagal: ', $m);

    $m = preg_replace('/\s+/', ' ', $m);
    $m = trim($m, " \t\n\r\0\x0B,.-#@(){}[]\\");

    return !empty($m) ? $m : ($hasSuccessWord ? 'Transaksi Berhasil' : '-');
}

function extract_sn_from_message($text) {
    if (empty($text) || !is_string($text)) return '-';
    
    if (preg_match('/<html|<!doctype|<body|<title/i', $text)) {
        return '-';
    }

    if (preg_match('/(?:SN|TOKEN|VOUCHER|REF)[\/\s\:\.\=]+(.+?)(?=(?:\.|\,)?\s*(?:hrg|saldo|sisa|trx ke|sal\b|\/sal\b|$))/i', $text, $matches)) {
        $cand = trim($matches[1], " \t\n\r\0\x0B,.-/ ");
        if (strlen($cand) >= 4 && !preg_match('/^(akan|sedang|diproses|gagal|sukses|berhasil|proses|pending)$/i', $cand) && !preg_match('/<html|<!doctype/i', $cand)) {
            return clean_api_message($cand);
        }
    }

    $cleaned = clean_api_message($text);
    return ($cleaned !== '' && $cleaned !== '-') ? $cleaned : '-';
}

function sanitize_raw_debug_response($data) {
    if (is_array($data)) {
        if (isset($data['kode']) || isset($data['code']) || (isset($data[0]) && isset($data[0]['kode']))) {
            return $data;
        }

        foreach ($data as $k => $v) {
            if (in_array(strtolower($k), ['password', 'pin', 'kodereseller', 'x-api-key', 'api_key', 'secret_key', 'bot_token', 'secret_token', 'saldo_awal', 'saldo_akhir'], true)) {
                $data[$k] = '***SENSITIF***';
            } else {
                $data[$k] = sanitize_raw_debug_response($v);
            }
        }
        return $data;
    }
    return $data;
}

function detect_trx_status($rawJson, $rawMessage = '') {
    if (is_array($rawJson)) {
        if (!empty($rawJson['is_error']) || (isset($rawJson['status']) && $rawJson['status'] === false && !isset($rawJson['status_text']))) {
            return 'GAGAL';
        }

        $stText = '';
        if (isset($rawJson['data']['status'])) {
            $stText = strtoupper(trim((string)$rawJson['data']['status']));
        } elseif (isset($rawJson['data'][0]['status_text'])) {
            $stText = strtoupper(trim((string)$rawJson['data'][0]['status_text']));
        } elseif (isset($rawJson['status_text'])) {
            $stText = strtoupper(trim((string)$rawJson['status_text']));
        } elseif (isset($rawJson['status']) && is_string($rawJson['status'])) {
            $stText = strtoupper(trim((string)$rawJson['status']));
        }

        if ($stText !== '') {
            if (in_array($stText, ['SUKSES', 'BERHASIL', 'SUCCESS'], true)) return 'BERHASIL';
            if (in_array($stText, ['GAGAL', 'FAILED', 'ERROR'], true)) return 'GAGAL';
            if (in_array($stText, ['PENDING', 'PROSES', 'MENUNGGU'], true)) return 'PENDING';
        }
    }

    $msgText = strtolower(trim((string)$rawMessage));
    if (is_array($rawJson)) {
        $jsonMsg = $rawJson['keterangan'] ?? $rawJson['message'] ?? $rawJson['msg'] ?? $rawJson['raw_response'] ?? '';
        if (is_string($jsonMsg)) $msgText .= ' ' . strtolower($jsonMsg);
    }

    if (preg_match('/<html|<!doctype|<body|<title>50[0-9]|insufficient storage/i', $msgText)) {
        return 'GAGAL';
    }

    $cleanCheck = trim($msgText, " \t\n\r\0\x0B,.-#@(){}[]\\");
    if ($cleanCheck === '' || $cleanCheck === '-') {
        return 'GAGAL';
    }

    if (strpos($msgText, 'tidak ada transaksi') !== false || strpos($msgText, 'tidak ada data') !== false) {
        return 'PENDING';
    }

    if (preg_match('/status\s+(sukses|berhasil|success)/i', $msgText)) {
        return 'BERHASIL';
    }
    if (preg_match('/status\s+(gagal|failed|batal)/i', $msgText)) {
        return 'GAGAL';
    }
    if (preg_match('/status\s+(menunggu|pending|proses)/i', $msgText)) {
        return 'PENDING';
    }

    $isFailed = (bool)preg_match('/\b(gagal|failed|error|salah|invalid|batal|canceled|refund|denied|gangguan|kosong|ditolak|tidak cukup|insufficient)\b/i', $msgText)
        || (strpos($msgText, 'insufficient storage') !== false)
        || (strpos($msgText, 'bad gateway') !== false);

    $isPending = (bool)preg_match('/\b(diproses|akan diproses|sedang diproses|pending|process|processing|antrian|antrean|queue|wait|menunggu|po_waiting|po_process)\b/i', $msgText);
    
    $isSuccess = (bool)preg_match('/\b(sukses|berhasil|success|done)\b/i', $msgText) 
        || strpos($msgText, 'sn:') !== false 
        || strpos($msgText, '/sn') !== false;

    if ($isFailed && !$isPending && !$isSuccess) return 'GAGAL';
    if ($isPending && !$isFailed) return 'PENDING';
    if ($isSuccess && !$isPending && !$isFailed) return 'BERHASIL';

    if ($isFailed) return 'GAGAL';
    if ($isPending) return 'PENDING';
    if ($isSuccess) return 'BERHASIL';

    return 'PENDING';
}

function dispatch_reseller_callback($user, $trxRecord) {
    $callbackUrl = trim($trxRecord['callback_url'] ?? $user['callback_url'] ?? '');
    if (empty($callbackUrl) || !filter_var($callbackUrl, FILTER_VALIDATE_URL)) {
        return false;
    }

    $statusUpper = strtoupper($trxRecord['status'] ?? 'PENDING');
    $isSuccess   = ($statusUpper === 'BERHASIL' || $statusUpper === 'SUKSES');

    $payload = [
        'status'       => $isSuccess,
        'trx_status'   => $statusUpper,
        'ref_id'       => $trxRecord['refid_h2h'] ?? '',
        'refid_server' => $trxRecord['refid_pusat'] ?? '',
        'kode_produk'  => $trxRecord['kode_produk'] ?? '',
        'target'       => $trxRecord['target'] ?? '',
        'harga'        => (int)($trxRecord['harga'] ?? 0),
        'sn'           => clean_api_message($trxRecord['sn'] ?? '-'),
        'keterangan'   => clean_api_message($trxRecord['message'] ?? ($isSuccess ? 'Transaksi Berhasil' : '-')),
        'waktu'        => $trxRecord['updated_at'] ?? ($trxRecord['created_at'] ?? date('Y-m-d H:i:s')),
        // Info routing (transparan untuk reseller yang memakai failover).
        'routing'      => [
            'supplier'  => strtoupper((string)($trxRecord['upstream_final_server'] ?? '')) ?: null,
            'sku'       => (string)($trxRecord['upstream_final_sku'] ?? '') ?: null,
            'failover'  => (count((array)($trxRecord['routing_attempts'] ?? [])) > 1),
            'attempts'  => (array)($trxRecord['routing_attempts'] ?? []),
        ],
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $callbackUrl,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_USERAGENT      => 'dt17-H2H-Webhook/2.0',
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-Callback-Event: transaction.update'
        ]
    ]);
    $res      = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'sent'      => true,
        'http_code' => $httpCode,
        'response'  => substr((string)$res, 0, 500)
    ];
}

// ==========================================================
// 8. QUERY & SINKRONISASI SERVER PUSAT (API 1, API 2, API 3, API 4)
// ==========================================================
function query_khfy_status_pusat($refidPusat, $userId = null) {
    $cfg        = get_user_api1_config($userId);
    $apiKeyOld  = $cfg['apiKeyStatus'] ?? $cfg['apiKeyOld'] ?? '';
    $baseUrlOld = $cfg['baseUrlOld'] ?? '';

    if (empty($baseUrlOld) || empty($apiKeyOld)) {
        return ['status' => false, 'is_error' => true, 'message' => 'Konfigurasi Server 1 belum diatur'];
    }

    if (empty($refidPusat) || $refidPusat === '-') {
        return ['status' => false, 'is_error' => true, 'message' => 'RefID pusat kosong'];
    }

    $ch1 = curl_init("$baseUrlOld/history?api_key=$apiKeyOld&refid=" . urlencode($refidPusat));
    curl_setopt_array($ch1, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT        => 10
    ]);
    $raw1     = curl_exec($ch1);
    $err1     = curl_errno($ch1);
    $httpCode = (int)curl_getinfo($ch1, CURLINFO_HTTP_CODE);
    curl_close($ch1);

    if ($raw1 === false || $err1 !== 0 || $httpCode === 0 || $httpCode >= 500) {
        return ['status' => false, 'is_error' => true, 'message' => 'Gagal terhubung ke API Server 1'];
    }

    $json1 = json_decode($raw1, true);
    if (!is_array($json1)) {
        return ['status' => false, 'is_error' => true, 'message' => 'Respon history API Server 1 tidak valid'];
    }

    if (isset($json1['data']) && is_array($json1['data']) && count($json1['data']) > 0) {
        return sanitize_raw_debug_response($json1);
    }

    if (isset($json1['data']) && is_array($json1['data']) && count($json1['data']) === 0) {
        return ['status' => false, 'is_not_found' => true, 'data' => [], 'message' => 'Data transaksi belum tersedia di history Server 1'];
    }

    return sanitize_raw_debug_response(array_merge(['is_not_found' => true], $json1));
}

function query_kaje_status_pusat($trx) {
    $cfg     = get_host_api_config();
    $apiKey  = $cfg['api2']['apiKey'] ?? '';
    $baseUrl = rtrim($cfg['api2']['baseUrl'] ?? 'https://end.kaje-store.com', '/');

    $trxIdUpstream = is_array($trx) ? (!empty($trx['trx_id_upstream']) ? $trx['trx_id_upstream'] : (!empty($trx['refid_pusat']) ? $trx['refid_pusat'] : ($trx['refid_h2h'] ?? ''))) : (string)$trx;
    $refIdPusat    = is_array($trx) ? (!empty($trx['refid_pusat']) ? $trx['refid_pusat'] : ($trx['refid_h2h'] ?? '')) : '';

    if (empty($apiKey) || empty($trxIdUpstream)) {
        return ['status' => false, 'is_error' => true, 'message' => 'Kredensial API 2 atau TrxID kosong'];
    }

    $payload = [
        'trx_id' => $trxIdUpstream
    ];
    if (!empty($refIdPusat) && $refIdPusat !== $trxIdUpstream) {
        $payload['ref_id'] = $refIdPusat;
    }

    $ch = curl_init("{$baseUrl}/api/transaction/detail");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'accept: application/json',
            'x-api-key: ' . $apiKey
        ],
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $res      = curl_exec($ch);
    $errNo    = curl_errno($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res === false || $errNo !== 0 || $httpCode === 0 || $httpCode >= 500) {
        return ['status' => false, 'is_error' => true, 'message' => 'Gagal terhubung ke API Server 2'];
    }

    $json = json_decode($res, true);
    if (!is_array($json)) {
        return ['status' => false, 'is_error' => true, 'raw_response' => (string)$res];
    }
    return sanitize_raw_debug_response($json);
}

function query_ics_status_pusat($trx) {
    $cfg       = get_host_api_config();
    $secretKey = trim((string)($cfg['api3']['secret_key'] ?? ($cfg['api3']['apiKey'] ?? '')));
    $baseUrl   = rtrim((string)($cfg['api3']['baseUrl'] ?? 'https://api.ics-store.my.id/api/reseller'), '/');

    $refidPusat = is_array($trx) ? (!empty($trx['refid_pusat']) ? $trx['refid_pusat'] : ($trx['refid_h2h'] ?? '')) : (string)$trx;

    if (empty($secretKey) || empty($refidPusat) || $refidPusat === '-') {
        return ['status' => false, 'is_error' => true, 'message' => 'Kredensial API 3 atau RefID kosong'];
    }

    $ch = curl_init("{$baseUrl}/trx/" . urlencode($refidPusat));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $secretKey,
            'Accept: application/json'
        ],
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0
    ]);
    $res      = curl_exec($ch);
    $errNo    = curl_errno($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res === false || $errNo !== 0 || $httpCode === 0 || $httpCode >= 500) {
        return ['status' => false, 'is_error' => true, 'message' => 'Gagal terhubung ke API Server 3'];
    }

    $json = json_decode((string)$res, true);
    if (!is_array($json)) {
        return ['status' => false, 'is_error' => true, 'raw_response' => (string)$res];
    }
    return sanitize_raw_debug_response($json);
}

function query_raw_upstream_response($trx) {
    $serverCode = strtolower(trim((string)($trx['server_code'] ?? $trx['server'] ?? '')));
    $refidPusat = (!empty($trx['refid_pusat']) && $trx['refid_pusat'] !== '-') ? trim((string)$trx['refid_pusat']) : '';
    $refidH2h   = !empty($trx['refid_h2h']) ? trim((string)$trx['refid_h2h']) : '';
    $userId     = $trx['user_id'] ?? null;

    if (empty($refidPusat) && empty($refidH2h) && empty($trx['trx_id_upstream'])) {
        return ['status' => false, 'is_error' => true, 'message' => 'RefID kosong pada transaksi ini'];
    }

    // UNIVERSAL ROUTING: transaksi hasil failover harus dicek ke supplier FINAL
    // (bukan server asal checkout) beserta RefID yang benar-benar terkirim.
    if (!empty($trx['upstream_final_server'])) {
        $serverCode = strtolower(trim((string)$trx['upstream_final_server']));
        $refidFinal = trim((string)($trx['upstream_refid'] ?? ''));
        if ($refidFinal !== '' && $refidFinal !== '-') {
            $refidPusat = $refidFinal;
        }
    }

    if (strpos($serverCode, 'api3') !== false || strpos($serverCode, 'ics') !== false) {
        return query_ics_status_pusat($trx);
    } elseif (strpos($serverCode, 'api2') !== false || strpos($serverCode, 'kaje') !== false) {
        return query_kaje_status_pusat($trx);
    } elseif (strpos($serverCode, 'api1') !== false) {
        $refidKhfy = !empty($refidPusat) ? $refidPusat : $refidH2h;
        return query_khfy_status_pusat($refidKhfy, $userId);
    } elseif (strpos($serverCode, 'api4') !== false || strpos($serverCode, 'okeconnect') !== false) {
        return query_okeconnect_status_pusat($trx);
    }
    return ['status' => false, 'is_error' => true, 'message' => 'Server API tidak dikenal / dinonaktifkan'];
}

// ========================================================================
// UNIVERSAL ROUTING: dompet REFUND harus SELALU sama dengan dompet yang
// dipotong saat checkout (wallet_used). Bila transaksi di-reroute ke supplier
// lain, server_code berubah ke supplier FINAL tetapi saldo user tetap dipotong
// dari dompet asal checkout. Refund yang mengikuti server_code akan salah dompet
// (saldo user hilang). Prioritas: wallet_used -> sumber routing -> server_code.
// ========================================================================
function dt17_resolve_refund_wallet($trx) {
    if (!is_array($trx)) return 'akrab';
    $explicit = strtolower(trim((string)($trx['wallet_used'] ?? '')));
    if ($explicit !== '') {
        if ($explicit === 'api3' || $explicit === 'ics' || $explicit === 'saldo_api3') return 'api3';
        if ($explicit === 'api2' || $explicit === 'kaje' || $explicit === 'saldo_api2') return 'api2';
        if ($explicit === 'ppob' || $explicit === 'api4' || $explicit === 'saldo_ppob') return 'ppob';
        if ($explicit === 'akrab' || $explicit === 'api1' || $explicit === 'saldo_akrab' || $explicit === 'saldo_xl') return 'akrab';
    }
    $src = strtolower(trim((string)($trx['routing_source_original_server'] ?? '')));
    if ($src === '') $src = strtolower(trim((string)($trx['server_code_asal'] ?? '')));
    if ($src === '') $src = strtolower(trim((string)($trx['server_code'] ?? '')));
    if (strpos($src, 'api3') !== false || strpos($src, 'ics') !== false) return 'api3';
    if (strpos($src, 'api2') !== false || strpos($src, 'kaje') !== false) return 'api2';
    if (strpos($src, 'api4') !== false || strpos($src, 'ppob') !== false || strpos($src, 'okeconnect') !== false) return 'ppob';
    return 'akrab';
}

// Field saldo pada record user sesuai dompet (akrab/api2/api3/ppob).
function dt17_wallet_saldo_field($wallet) {
    $w = strtolower(trim((string)$wallet));
    if ($w === 'api3' || $w === 'ics' || $w === 'saldo_api3') return 'saldo_api3';
    if ($w === 'api2' || $w === 'kaje' || $w === 'saldo_api2') return 'saldo_api2';
    if ($w === 'ppob' || $w === 'api4' || $w === 'saldo_ppob') return 'saldo_ppob';
    return 'saldo_akrab';
}

// Ambil saldo user pada dompet tertentu; dipakai agar "sisa_saldo" tidak selalu
// menunjuk saldo XL Akrab ketika checkout terpotong dari dompet lain.
function dt17_wallet_saldo_now($userId, $wallet = 'akrab', $fallback = 0) {
    $field = dt17_wallet_saldo_field($wallet);
    $uDir  = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
    $uNow  = ($uDir && function_exists('read_user_from_dir')) ? read_user_from_dir($uDir) : null;
    if (is_array($uNow) && isset($uNow[$field])) return (int)$uNow[$field];
    return (int)$fallback;
}

function sync_transaction_status($userId, &$trx, $forceSync = false) {
    // UNIVERSAL ROUTING: transaksi yang dieksekusi/failover ke supplier lain harus
    // disinkronkan memakai identitas supplier FINAL, bukan server asal checkout.
    // Tanpa ini, transaksi yang di-reroute ke API 3 akan dicek ke API 1 (salah target).
    if (!empty($trx['upstream_final_server'])) {
        $finalSrv = strtolower(trim((string)$trx['upstream_final_server']));
        if (empty($trx['routing_source_original_server'])) {
            $trx['routing_source_original_server'] = strtolower(trim((string)($trx['server_code'] ?? '')));
        }
        if (!empty($trx['upstream_final_sku'])) {
            $trx['kode_produk'] = (string)$trx['upstream_final_sku'];
        }
        $finalRef = trim((string)($trx['upstream_refid'] ?? ''));
        if ($finalRef !== '' && $finalRef !== '-') {
            if (!empty($trx['refid_pusat']) && $trx['refid_pusat'] !== $finalRef) {
                $trx['refid_asal_checkout'] = $trx['refid_pusat'];
            }
            $trx['refid_pusat'] = $finalRef;
        }
        $trx['server_code'] = $finalSrv;
    }

    $ownerId    = !empty($trx['user_id']) ? $trx['user_id'] : $userId;
    $refKey     = (string)($trx['refid_h2h'] ?? ($trx['trx_id'] ?? ''));
    $oldStatus  = strtoupper($trx['status'] ?? 'PENDING');
    $isOverride = $trx['status_override'] ?? false;

    if ($oldStatus === 'BERHASIL' && !empty($trx['sn']) && $trx['sn'] !== '-' && strlen($trx['sn']) >= 4 && !preg_match('/<html|<!doctype/i', (string)$trx['sn'])) {
        return $trx;
    }

    $createdTs = strtotime((string)($trx['created_at'] ?? '0'));
    if (!empty($trx['order_in_flight']) && $createdTs > 0 && (time() - $createdTs) < 45 && in_array($oldStatus, ['PENDING', 'PROSES'], true)) {
        return $trx;
    }

    if (!empty($trx['is_emergency']) && in_array($oldStatus, ['PENDING', 'PROSES'], true) && !$forceSync) {
        return $trx;
    }

    $isStaleMsg  = (bool)preg_match('/(akan diproses|sedang diproses|dalam antrean|antrian|menunggu|po_waiting|po_process)/i', $trx['message'] ?? '');
    $isMissingSn = ($trx['sn'] === '-' || empty($trx['sn']) || strlen($trx['sn']) < 5 || preg_match('/<html|<!doctype/i', (string)($trx['sn'] ?? '')));

    if (!$forceSync && !$isStaleMsg && !$isMissingSn && ($isOverride || $oldStatus === 'BERHASIL' || $oldStatus === 'GAGAL')) {
        return $trx;
    }

    $syncLock = ($refKey !== '') ? acquire_idempotency_lock('sync_' . $ownerId, $refKey) : null;
    if ($refKey !== '' && !$syncLock) {
        return $trx;
    }

    if ($refKey !== '') {
        $freshOnDisk = find_transaction_by_any_refid($ownerId, $refKey);
        if (is_array($freshOnDisk)) {
            $trx        = array_merge($trx, $freshOnDisk);
            $oldStatus  = strtoupper($trx['status'] ?? 'PENDING');
            $isOverride = $trx['status_override'] ?? false;

            if ($oldStatus === 'BERHASIL' && !empty($trx['sn']) && $trx['sn'] !== '-' && strlen($trx['sn']) >= 4 && !preg_match('/<html|<!doctype/i', (string)$trx['sn'])) {
                if ($syncLock) release_idempotency_lock($syncLock);
                return $trx;
            }
            if (!empty($trx['order_in_flight']) && $createdTs > 0 && (time() - $createdTs) < 45 && in_array($oldStatus, ['PENDING', 'PROSES'], true)) {
                if ($syncLock) release_idempotency_lock($syncLock);
                return $trx;
            }
            if ($oldStatus === 'GAGAL' && !empty($trx['is_refunded']) && !$forceSync) {
                if ($syncLock) release_idempotency_lock($syncLock);
                return $trx;
            }
        }
    }

    $rawRes = query_raw_upstream_response($trx);
    if (!is_array($rawRes) || empty($rawRes) || !empty($rawRes['is_error']) || !empty($rawRes['is_not_found'])) {
        if ($syncLock) release_idempotency_lock($syncLock);
        return $trx;
    }

    if (array_key_exists('data', $rawRes) && is_array($rawRes['data']) && empty($rawRes['data'])) {
        if ($syncLock) release_idempotency_lock($syncLock);
        return $trx;
    }

    $targetItem = (isset($rawRes['data'][0]) && is_array($rawRes['data'][0])) ? $rawRes['data'][0] : ($rawRes['data'] ?? $rawRes);
    if (!is_array($targetItem)) {
        $targetItem = [];
    }
    
    $msgText = $targetItem['raw_response'] 
        ?? $targetItem['keterangan'] 
        ?? $targetItem['message'] 
        ?? $targetItem['msg'] 
        ?? (is_string($rawRes) ? $rawRes : '');

    $statusTextExplicit = '';
    if (isset($targetItem['status'])) {
        $statusTextExplicit = trim((string)$targetItem['status']);
    } elseif (isset($targetItem['status_text'])) {
        $statusTextExplicit = trim((string)$targetItem['status_text']);
    } elseif (isset($rawRes['status_text'])) {
        $statusTextExplicit = trim((string)$rawRes['status_text']);
    }

    $rawMsgLower = strtolower(trim((string)$msgText));
    $isNotFound  = (
        strpos($rawMsgLower, 'tidak ditemukan') !== false ||
        strpos($rawMsgLower, 'not found') !== false ||
        strpos($rawMsgLower, 'data tidak ada') !== false ||
        strpos($rawMsgLower, 'tidak ada data') !== false ||
        strpos($rawMsgLower, 'tidak ada transaksi') !== false ||
        strpos($rawMsgLower, 'belum tersedia') !== false
    );
    $isConnError = !empty($rawRes['is_error'])
        || (isset($rawRes['message']) && strpos(strtolower((string)$rawRes['message']), 'gagal terhubung') !== false)
        || (strpos($rawMsgLower, 'connection error') !== false);

    if ($isNotFound || $isConnError || (trim((string)$msgText) === '' && $statusTextExplicit === '')) {
        if ($syncLock) release_idempotency_lock($syncLock);
        return $trx;
    }

    $snText = $targetItem['sn'] ?? $targetItem['serial_number'] ?? ($targetItem['note'] ?? null);
    if (empty($snText) || $snText === '-' || strlen($snText) < 5 || strtolower((string)$snText) === 'null' || preg_match('/<html|<!doctype/i', (string)$snText)) {
        $extracted = extract_sn_from_message($msgText);
        if ($extracted !== '-') {
            $snText = $extracted;
        }
    }
    if (empty($snText) || $snText === '-' || preg_match('/<html|<!doctype/i', (string)$snText)) {
        $snText = $trx['sn'] ?? '-';
    }

    $newStatus = detect_trx_status($rawRes, $msgText);
    $newMsg    = clean_api_message(!empty($msgText) ? $msgText : $trx['message']);
    $newSn     = clean_api_message($snText);

    if (preg_match('/<html|<!doctype/i', (string)$newSn)) {
        $newSn = '-';
    }

    $isOutOfBalance = (
        preg_match('/(saldo\s*(tidak|kurang|habis|mencukupi)|balance\s*not\s*enough|insufficient\s*balance|reseller\s*balance|admin\s*belum\s*restok)/i', (string)$msgText) ||
        (function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance((string)$msgText, $rawRes))
    );

    $srvCode = strtolower((string)($trx['server_code'] ?? 'api1'));
    $isDedicated = !empty($trx['is_dedicated']) || !empty($trx['is_personal_khfy']) || (stripos((string)($trx['server_name'] ?? ''), 'Dedicated') !== false);

    if ($isOutOfBalance && !$isDedicated) {
        $newStatus = 'PENDING';
        $trx['is_emergency'] = true;
        $emCfg = function_exists('get_emergency_config') ? get_emergency_config() : [];
        $newMsg = !empty($emCfg['message']) ? $emCfg['message'] : 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.';
        $newSn = '-';

        if (function_exists('add_to_emergency_queue')) {
            $targetWallet = dt17_resolve_refund_wallet($trx);

            add_to_emergency_queue([
                'ref_id'       => $trx['refid_h2h'],
                'refid_h2h'    => $trx['refid_h2h'],
                'refid_pusat'  => $trx['refid_pusat'] ?? '',
                'user_id'      => $ownerId,
                'username'     => $trx['username'] ?? '',
                'nomorwa'      => $trx['nomorwa'] ?? '',
                'kode_produk'  => $trx['kode_produk'] ?? '',
                'nama_produk'  => $trx['produk_nama'] ?? ($trx['kode_produk'] ?? ''),
                'target'       => $trx['target'] ?? '',
                'harga'        => (int)($trx['harga'] ?? 0),
                'server'       => $trx['server'] ?? ($srvCode . '.php'),
                'server_code'  => $srvCode,
                'upstream_final_server' => $trx['upstream_final_server'] ?? null,
                'upstream_final_sku'    => $trx['upstream_final_sku'] ?? null,
                'upstream_refid'        => $trx['upstream_refid'] ?? ($trx['refid_pusat'] ?? ''),
                'routing_attempts'      => $trx['routing_attempts'] ?? [],
                'wallet_used'  => $targetWallet,
                'status'       => 'PENDING',
                'sn'           => '-',
                'message'      => $newMsg,
                'raw_upstream' => $msgText
            ]);
        }
    }

    if ($oldStatus !== 'GAGAL' && $oldStatus !== 'BERHASIL' && $newStatus === 'GAGAL' && empty($isOutOfBalance)) {
        if (!empty($trx['is_preorder'])) {
            $newStatus = 'PENDING';
            $newMsg = 'Sempat Gagal di Pusat: ' . $newMsg;
            $trx['status'] = $newStatus;
            $trx['message'] = $newMsg;
            $trx['updated_at'] = date('Y-m-d H:i:s');
            save_user_transaction($ownerId, $trx);
            if ($syncLock) release_idempotency_lock($syncLock);
            return $trx;
        }

        $latestBeforeRefund = ($refKey !== '') ? find_transaction_by_any_refid($ownerId, $refKey) : null;
        if ($latestBeforeRefund && strtoupper((string)($latestBeforeRefund['status'] ?? '')) === 'BERHASIL') {
            $trx = array_merge($trx, $latestBeforeRefund);
            if ($syncLock) release_idempotency_lock($syncLock);
            return $trx;
        }
        $alreadyRefunded = !empty($trx['is_refunded']) || !empty($latestBeforeRefund['is_refunded']);

        $harga = (int)($trx['harga'] ?? 0);
        if ($harga > 0 && !$alreadyRefunded) {
            $targetWallet = dt17_resolve_refund_wallet($trx);

            $refundRes = ledger_refund($ownerId, $harga, [
                'refid'       => $trx['refid_h2h'] ?? '-',
                'refid_pusat' => $trx['refid_pusat'] ?? '',
                'wallet'      => $targetWallet,
                'kode_produk' => $trx['kode_produk'] ?? '',
                'target'      => $trx['target'] ?? '',
                'server'      => $trx['server_code'] ?? 'api',
                'status'      => 'GAGAL',
                'catatan'     => "Refund otomatis dari server pusat ($oldStatus -> GAGAL)"
            ]);
            if ($refundRes !== false) {
                $trx['is_refunded'] = true;
            }
        } elseif ($alreadyRefunded) {
            $trx['is_refunded'] = true;
        }
    }

    $trx['status']     = $newStatus;
    $trx['sn']         = $newSn;
    $trx['message']    = $newMsg;
    $trx['updated_at'] = date('Y-m-d H:i:s');
    save_user_transaction($ownerId, $trx);

    if ($syncLock) release_idempotency_lock($syncLock);

    if ($newStatus === 'BERHASIL' && $oldStatus !== 'BERHASIL') {
        $isTopupTrx = (
            ($trx['server_code'] ?? '') === 'TOPUP SALDO' ||
            ($trx['server_code'] ?? '') === 'TOPUP QRIS' ||
            ($trx['kode_produk'] ?? '') === 'SALDO' ||
            ($trx['kode_produk'] ?? '') === 'TOPUP_DEDICATED' ||
            strpos((string)($trx['refid_h2h'] ?? ''), 'TP-') === 0 ||
            strpos((string)($trx['refid_h2h'] ?? ''), 'TP1_') === 0
        );

        if (!$isTopupTrx) {
            $pName = function_exists('ledger_product_name') ? ledger_product_name($trx['kode_produk'] ?? '', $trx['produk_nama'] ?? '') : ($trx['produk_nama'] ?? $trx['kode_produk'] ?? '');
            dt17_send_telegram_trx_notif([
                'product' => $pName,
                'target'  => $trx['target'] ?? '',
                'price'   => $trx['harga'] ?? 0,
                'trx_id'  => $trx['refid_pusat'] ?: ($trx['refid_h2h'] ?: rand(1000000, 9999999))
            ]);
        }
    }

    if (($newStatus === 'BERHASIL' || $newStatus === 'GAGAL') && $oldStatus === 'PENDING') {
        $userDir = resolve_user_dir_by_id($ownerId);
        $uData   = $userDir ? read_user_from_dir($userDir) : null;
        if ($uData) {
            dispatch_reseller_callback($uData, $trx);
        }
    }
    return $trx;
}

// ========================================================================
// 9. STOCK ENGINE & OKECONNECT DYNAMIC GATEWAY (MURNI DARI apikeyhost.json)
// ========================================================================
function get_akrab_stock_map() {
    $cacheDir  = get_dt17_public_root() . '/data_private';
    $cacheFile = $cacheDir . '/stock_cache.json';
    if (file_exists($cacheFile) && (time() - @filemtime($cacheFile) < 15)) {
        $cached = @json_decode(file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached)) return $cached;
    }

    $cfg = get_host_api_config();
    $stockUrl = $cfg['api1']['stockUrl'] ?? 'https://panel.khfy-store.com/api_v3/cek_stock_akrab';
    if (empty($stockUrl)) return [];

    $ch = curl_init($stockUrl);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_SSL_VERIFYPEER => false]);
    $response = curl_exec($ch); curl_close($ch);

    $stockMap = [];
    if ($response) {
        $json = @json_decode($response, true);
        if (isset($json['ok']) && $json['ok'] === true && is_array($json['data'] ?? null)) {
            foreach ($json['data'] as $item) {
                if (isset($item['type']) && isset($item['sisa_slot'])) {
                    $stockMap[strtoupper(trim($item['type']))] = (string)$item['sisa_slot'];
                }
            }
        }
    }
    if (!empty($stockMap)) {
        if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
        @file_put_contents($cacheFile, json_encode($stockMap));
    }
    return $stockMap;
}

function inject_stock_to_products(&$products) {
    if (!is_array($products)) return;
    $stockMap = get_akrab_stock_map();
    foreach ($products as &$item) {
        if (!is_array($item)) continue;
        $code          = strtoupper(trim($item['kode'] ?? $item['kode_produk'] ?? $item['code'] ?? ''));
        $item['stock'] = (!empty($code) && isset($stockMap[$code])) ? (string)$stockMap[$code] : "999";
    }
}

function get_okeconnect_config() {
    $cfg = get_host_api_config();
    return $cfg['api4'] ?? [
        'member_id'  => '',
        'pin'        => '',
        'password'   => '',
        'catalog_id' => '',
        'baseUrl'    => ''
    ];
}

function call_okeconnect_api($params) {
    $gwConfig           = get_okeconnect_config();
    $params['memberID'] = $gwConfig['member_id'] ?? '';
    $params['pin']      = $gwConfig['pin'] ?? '';
    $params['password'] = $gwConfig['password'] ?? '';
    $baseUrl            = $gwConfig['baseUrl'] ?? 'https://h2h.okeconnect.com/trx';
    
    $url = $baseUrl . ($params['_path'] ?? '') . '?' . http_build_query($params);
    unset($params['_path']);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT      => 'dt17Enterprise/2.0'
    ]);
    $res      = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($res === false || $curlErr) {
        return [
            'status'       => false,
            'is_error'     => true,
            'http_code'    => $httpCode ?: 0,
            'message'      => 'Koneksi ke server provider gagal: ' . ($curlErr ?: 'Timeout / Tidak ada respon'),
            'raw_response' => 'Koneksi ke server provider gagal: ' . ($curlErr ?: 'Timeout / Tidak ada respon')
        ];
    }

    $rawTrimmed = trim((string)$res);

    if (preg_match('/<html|<!doctype|<body|<title>50[0-9]|insufficient storage/i', $rawTrimmed) || $httpCode >= 400) {
        $errorTitle = 'Gangguan Server Provider (507 Insufficient Storage)';
        if (preg_match('/<title>(.*?)<\/title>/i', $rawTrimmed, $mTitle)) {
            $errorTitle = trim(strip_tags($mTitle[1]));
        } elseif ($httpCode > 0) {
            $errorTitle = "HTTP Error {$httpCode}";
        }
        return [
            'status'       => false,
            'is_error'     => true,
            'http_code'    => $httpCode,
            'message'      => 'Server provider sedang gangguan: ' . $errorTitle,
            'raw_response' => 'Server provider sedang gangguan: ' . $errorTitle
        ];
    }

    if (empty($rawTrimmed)) {
        return [
            'status'       => false,
            'is_error'     => true,
            'http_code'    => $httpCode,
            'message'      => 'Respon dari server provider kosong / timeout',
            'raw_response' => 'Respon dari server provider kosong / timeout'
        ];
    }

    $dec = json_decode($res, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($dec)) {
        return sanitize_raw_debug_response($dec);
    }
    return sanitize_raw_debug_response(['status' => true, 'raw_response' => (string)$res]);
}

function query_okeconnect_status_pusat($trx) {
    if (is_array($trx)) {
        $refID = !empty($trx['refid_pusat']) ? $trx['refid_pusat'] : ($trx['refid_h2h'] ?? '');
        return call_okeconnect_api([
            'check'   => 1,
            'product' => $trx['kode_produk'] ?? '',
            'dest'    => $trx['target'] ?? '',
            'refID'   => $refID
        ]);
    } else {
        return call_okeconnect_api(['check' => 1, 'refID' => $trx]);
    }
}