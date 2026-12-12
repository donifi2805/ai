<?php
// api/virtual_filter_api.php - Dedicated API Penambahan & Manajemen Filter Kategori Produk Buatan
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

// Muat auth_helper
require_once __DIR__ . '/sysdatabase/auth_helper.php';

// Parser input
$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;
$input   = array_merge($_GET, $input);

if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers      = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
$sessionToken = trim((string)($headers['X-SESSION-TOKEN'] ?? ($input['session_token'] ?? ($_GET['session_token'] ?? ''))));
$action       = strtolower(trim((string)($input['action'] ?? ($_GET['action'] ?? 'get_filters'))));

// Helper Otorisasi Admin
function is_admin_filter_auth($token) {
    if (empty($token)) return false;
    if (function_exists('check_admin_access')) return check_admin_access($token);
    if (function_exists('get_users_data')) {
        $users = get_users_data();
        if (is_array($users)) {
            foreach ($users as $u) {
                $admTok = $u['admin_session_token'] ?? '';
                $usrTok = $u['session_token'] ?? '';
                if ((($admTok && $admTok === $token) || ($usrTok && $usrTok === $token)) && ($u['role'] ?? '') === 'admin') {
                    return true;
                }
            }
        }
    }
    return false;
}

if (!is_admin_filter_auth($sessionToken)) {
    http_response_code(403);
    echo json_encode(['status' => false, 'message' => 'Akses ditolak: Khusus Super Admin!']);
    exit();
}

function get_vf_storage_file() {
    $dir = dirname(__DIR__) . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir . '/virtual_filters.json';
}

function load_vf_data() {
    $file = get_vf_storage_file();
    if (!file_exists($file)) {
        $defaults = [
            ['name' => 'Supe (KDA)', 'desc' => 'Kategori Akrab Super KDA'],
            ['name' => 'Akrab Fresh (XLA)', 'desc' => 'Paket Akrab Fresh XL'],
            ['name' => 'Jembatan PPOB (API 4)', 'desc' => 'Produk API 4 yang tampil di API 1']
        ];
        @file_put_contents($file, json_encode($defaults, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        return $defaults;
    }
    $d = json_decode(@file_get_contents($file), true);
    return is_array($d) ? $d : [];
}

function save_vf_data($data) {
    $file = get_vf_storage_file();
    return @file_put_contents($file, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

switch ($action) {
    // 1. Ambil Semua Kategori Filter
    case 'get_filters':
    case 'admin_get_virtual_filters':
        $list = load_vf_data();
        echo json_encode(['status' => true, 'data' => $list]);
        break;

    // 2. Simpan Kategori Filter Baru / Edit
    case 'save_filter':
    case 'admin_save_virtual_filter':
        $name = trim((string)($input['name'] ?? ''));
        $desc = trim((string)($input['desc'] ?? ''));
        if (empty($name)) {
            echo json_encode(['status' => false, 'message' => 'Nama Kategori Filter wajib diisi!']);
            exit();
        }
        $list = load_vf_data();
        $isEdit = false;
        foreach ($list as &$item) {
            if (strcasecmp($item['name'], $name) === 0) {
                $item['name'] = $name;
                $item['desc'] = $desc;
                $isEdit = true;
                break;
            }
        }
        if (!$isEdit) {
            $list[] = ['name' => $name, 'desc' => $desc];
        }
        save_vf_data($list);
        echo json_encode(['status' => true, 'message' => 'Kategori Filter berhasil disimpan!', 'data' => $list]);
        break;

    // 3. Hapus Kategori Filter
    case 'delete_filter':
    case 'admin_delete_virtual_filter':
        $name = trim((string)($input['name'] ?? ''));
        if (empty($name)) {
            echo json_encode(['status' => false, 'message' => 'Nama filter tidak boleh kosong!']);
            exit();
        }
        $list = load_vf_data();
        $newList = [];
        foreach ($list as $item) {
            if (strcasecmp($item['name'], $name) !== 0) {
                $newList[] = $item;
            }
        }
        save_vf_data($newList);
        echo json_encode(['status' => true, 'message' => "Kategori filter [$name] berhasil dihapus!", 'data' => $newList]);
        break;

    default:
        echo json_encode(['status' => false, 'message' => "Aksi '$action' tidak dikenal pada Virtual Filter API"]);
        break;
}