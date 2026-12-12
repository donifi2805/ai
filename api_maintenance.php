<?php
// public_html/api/api_maintenance.php
// Endpoint mandiri untuk mengelola status maintenance per-API (api1, api2, api4)
// Menyimpan konfigurasi di data_private/api_maintenance.json tanpa mengubah auth.php / auth_helper.php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Client-Secure, X-Session-Token');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

$dataDir  = dirname(__DIR__) . '/data_private';
$dataFile = $dataDir . '/api_maintenance.json';

if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0755, true);
}

$defaultState = [
    'api1'       => false,
    'api2'       => false,
    'api4'       => false,
    'updated_at' => '',
    'updated_by' => ''
];

function maint_read_state($file, $default) {
    if (!file_exists($file)) {
        @file_put_contents($file, json_encode($default, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
        return $default;
    }
    $raw = @file_get_contents($file);
    $dec = json_decode((string)$raw, true);
    if (!is_array($dec)) return $default;
    return [
        'api1'       => !empty($dec['api1']),
        'api2'       => !empty($dec['api2']),
        'api4'       => !empty($dec['api4']),
        'updated_at' => (string)($dec['updated_at'] ?? ''),
        'updated_by' => (string)($dec['updated_by'] ?? '')
    ];
}

function maint_verify_admin($sessionToken) {
    $tok = trim((string)$sessionToken);
    if ($tok === '') return null;
    $authHelperPath = __DIR__ . '/sysdatabase/auth_helper.php';
    if (file_exists($authHelperPath)) {
        require_once $authHelperPath;
    }
    if (function_exists('get_users_data')) {
        $users = get_users_data();
        if (is_array($users)) {
            foreach ($users as $u) {
                $admTok = (string)($u['admin_session_token'] ?? '');
                $usrTok = (string)($u['session_token'] ?? '');
                $isMatch = ($admTok !== '' && hash_equals($admTok, $tok)) || ($usrTok !== '' && hash_equals($usrTok, $tok));
                if ($isMatch && (($u['role'] ?? '') === 'admin')) {
                    return $u;
                }
            }
        }
    }
    return null;
}

$rawBody = file_get_contents('php://input');
$input   = json_decode((string)$rawBody, true);
if (!is_array($input)) $input = $_POST;

$authHelperPath = __DIR__ . '/sysdatabase/auth_helper.php';
if (isset($input['_sec']) && file_exists($authHelperPath)) {
    require_once $authHelperPath;
    if (function_exists('dt17_unwrap_input')) {
        dt17_unwrap_input($input);
    }
}

$headers      = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
$sessionToken = trim((string)($headers['X-SESSION-TOKEN'] ?? ($input['session_token'] ?? ($_GET['session_token'] ?? ''))));
$action       = strtolower(trim((string)($input['action'] ?? ($_GET['action'] ?? 'get'))));

if ($action === 'get' || $_SERVER['REQUEST_METHOD'] === 'GET' && $action !== 'save') {
    $state = maint_read_state($dataFile, $defaultState);
    echo json_encode([
        'status' => true,
        'data'   => $state
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action === 'save') {
    $adminUser = maint_verify_admin($sessionToken);
    if (!$adminUser) {
        http_response_code(403);
        echo json_encode([
            'status'  => false,
            'message' => 'Akses ditolak: hanya Admin yang dapat mengubah status maintenance API.'
        ]);
        exit;
    }

    $cur = maint_read_state($dataFile, $defaultState);
    $newState = [
        'api1'       => isset($input['api1']) ? !empty($input['api1']) : $cur['api1'],
        'api2'       => isset($input['api2']) ? !empty($input['api2']) : $cur['api2'],
        'api4'       => isset($input['api4']) ? !empty($input['api4']) : $cur['api4'],
        'updated_at' => date('Y-m-d H:i:s') . ' WIB',
        'updated_by' => (string)($adminUser['username'] ?? 'admin')
    ];

    $saved = @file_put_contents($dataFile, json_encode($newState, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    if ($saved === false) {
        http_response_code(500);
        echo json_encode([
            'status'  => false,
            'message' => 'Gagal menyimpan file api_maintenance.json. Periksa izin folder data_private.'
        ]);
        exit;
    }

    echo json_encode([
        'status'  => true,
        'message' => 'Status Maintenance API berhasil diperbarui.',
        'data'    => $newState
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

http_response_code(400);
echo json_encode(['status' => false, 'message' => 'Action tidak dikenal.']);