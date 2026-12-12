<?php
// api/api3.php - Gateway Server 3 (ICS Store Real-Time Engine, Dedicated Dompet Saldo API 3, RefID ic-[12 char], Cross-Server Virtual Products API 3 <-> API 1 <-> API 2 <-> API 4, Timeout-Safe & Emergency Queue Interceptor)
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

// Muat core helper autentikasi & pembukuan ledger
require_once __DIR__ . '/sysdatabase/auth_helper.php';

// Integrasi sistem darurat (Emergency Queue saat saldo pusat kosong)
if (file_exists(__DIR__ . '/emergency_api.php')) {
    require_once __DIR__ . '/emergency_api.php';
}

// Cek status ON/OFF Server API 3
check_api_status_or_die('api3');

$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;
$input = array_merge($_GET, $input);

// Auto-unwrap secure payload jika dipanggil dari Web Client
if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers = array_change_key_case(getallheaders() ?: [], CASE_UPPER);
$apiKey  = $headers['X-API-KEY'] ?? $input['api_key'] ?? '';
$action  = strtolower(trim((string)($input['action'] ?? 'list')));

// Ambil kredensial upstream API 1, API 2 & API 3 dari apikeyhost.json
$hostConfig = get_host_api_config();
$api1Cfg    = $hostConfig['api1'] ?? [];
$api2Cfg    = $hostConfig['api2'] ?? [];
$api3Cfg    = $hostConfig['api3'] ?? [];

$upstreamSecretKey = trim((string)($api3Cfg['secret_key'] ?? ($api3Cfg['apiKey'] ?? '')));
$upstreamBaseUrl   = rtrim((string)($api3Cfg['baseUrl'] ?? 'https://api.ics-store.my.id/api/reseller'), '/');

// ==========================================================
// 1. HELPER GENERATOR REFID PUSAT & RANDOMISASI STOK
// ==========================================================
if (!function_exists('generate_ics_refid')) {
    function generate_ics_refid() {
        $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $res   = '';
        $max   = strlen($chars) - 1;
        for ($i = 0; $i < 12; $i++) {
            $res .= $chars[mt_rand(0, $max)];
        }
        return 'ic-' . $res;
    }
}

if (!function_exists('dt17_randomize_stock_display')) {
    function dt17_randomize_stock_display($rawStock) {
        $n = (int)$rawStock;
        if ($n <= 0) return '0';
        if ($n < 10) return (string)mt_rand(10, 30);
        if ($n <= 50) return (string)mt_rand(50, 100);
        return (string)mt_rand(90, 480);
    }
}

// ==========================================================
// 1.1 HELPER VIRTUAL PRODUCTS KHUSUS ETALASE API 3
// ==========================================================
// ENGINE ROUTING UNIVERSAL (PETA ALUR) + ADAPTER KATALOG LIVE
if (file_exists(__DIR__ . '/universal_routing.php')) {
    require_once __DIR__ . '/universal_routing.php';
}

if (!function_exists('dt17_routing_fetch_live_products')) {
    function dt17_routing_fetch_live_products($srv, $cfg = []) {
        $srv = function_exists('dt17_routing_norm_server') ? dt17_routing_norm_server($srv) : strtolower((string)$srv);
        if ($srv === 'api3') {
            if (!function_exists('fetch_live_products_api3')) return [];
            $a3  = $cfg['api3'] ?? [];
            $key = trim((string)($a3['secret_key'] ?? ($a3['apiKey'] ?? '')));
            $bse = rtrim((string)($a3['baseUrl'] ?? 'https://api.ics-store.my.id/api/reseller'), '/');
            if ($key === '') return [];
            return fetch_live_products_api3($key, $bse);
        }
        if ($srv === 'api2') {
            if (!function_exists('fetch_api2_stock_map_for_api3')) return [];
            return array_values(fetch_api2_stock_map_for_api3($cfg['api2'] ?? []));
        }
        if ($srv === 'api4') {
            if (!function_exists('load_api4_cache_map_for_api3')) return [];
            return array_values(load_api4_cache_map_for_api3());
        }
        if ($srv === 'api1') {
            if (!function_exists('fetch_api1_stock_map_for_api3')) return [];
            return array_values(fetch_api1_stock_map_for_api3($cfg['api1'] ?? []));
        }
        return [];
    }
}

if (!function_exists('load_virtual_products_api3')) {
    function load_virtual_products_api3() {
        $file = dirname(__DIR__) . '/data_private/virtual_products.json';
        if (!file_exists($file)) return [];
        $data = json_decode(@file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }
}

if (!function_exists('find_virtual_product_api3')) {
    function find_virtual_product_api3($code) {
        $clean = strtoupper(trim((string)$code));
        if ($clean === '') return null;
        foreach (load_virtual_products_api3() as $vp) {
            $dispSrv = strtolower(trim((string)($vp['display_server'] ?? 'api1')));
            if ($dispSrv !== 'api3' && $dispSrv !== 'ics') continue;
            $c = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
            if ($c === $clean) return $vp;
        }
        return null;
    }
}

if (!function_exists('fetch_api1_stock_map_for_api3')) {
    function fetch_api1_stock_map_for_api3($api1Cfg) {
        $baseUrlOld = $api1Cfg['baseUrlOld'] ?? '';
        $apiKeyOld  = $api1Cfg['apiKeyOld'] ?? '';
        if (empty($baseUrlOld) || empty($apiKeyOld)) return [];
        $ch = curl_init("$baseUrlOld/list_product?api_key=$apiKeyOld");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 15
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $json = json_decode((string)$raw, true);
        $list = $json['data'] ?? (is_array($json) ? $json : []);
        if (!is_array($list)) return [];
        if (function_exists('inject_stock_to_products')) {
            inject_stock_to_products($list);
        }
        $map = [];
        foreach ($list as $p) {
            if (!is_array($p)) continue;
            $c = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? '')));
            if ($c !== '') $map[$c] = $p;
        }
        return $map;
    }
}

if (!function_exists('fetch_api2_stock_map_for_api3')) {
    function fetch_api2_stock_map_for_api3($api2Cfg) {
        $key  = trim((string)($api2Cfg['apiKey'] ?? $api2Cfg['api_key'] ?? ''));
        $base = rtrim((string)($api2Cfg['baseUrl'] ?? 'https://end.kaje-store.com'), '/');
        if (empty($key)) return [];
        $ch = curl_init($base . '/api/service/products/summary');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => '{}',
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'accept: application/json',
                'x-api-key: ' . $key
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 15
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $json = json_decode((string)$raw, true);
        $list = $json['data'] ?? [];
        if (!is_array($list)) return [];
        $map = [];
        foreach ($list as $p) {
            if (!is_array($p)) continue;
            $c = strtoupper(trim((string)($p['code'] ?? $p['kode'] ?? '')));
            if ($c !== '') $map[$c] = $p;
        }
        return $map;
    }
}

if (!function_exists('load_api4_cache_map_for_api3')) {
    function load_api4_cache_map_for_api3() {
        $p4File = dirname(__DIR__) . '/data_private/cache_produk_api4.json';
        if (!file_exists($p4File)) return [];
        $p4Raw = json_decode(@file_get_contents($p4File), true);
        $list  = isset($p4Raw['data']) && is_array($p4Raw['data']) ? $p4Raw['data'] : (is_array($p4Raw) ? $p4Raw : []);
        $map   = [];
        foreach ($list as $it) {
            if (!is_array($it)) continue;
            $cd = strtoupper(trim((string)($it['kode'] ?? $it['code'] ?? '')));
            if ($cd !== '') $map[$cd] = $it;
        }
        return $map;
    }
}

// ==========================================================
// 2. HTTP CLIENT ENGINE UNTUK ICS STORE (CURL DENGAN BEARER)
// ==========================================================
if (!function_exists('sendCurlApi3Detailed')) {
    function sendCurlApi3Detailed($endpoint, $payload = null, $secretKey = '', $baseUrl = '', $timeout = 35) {
        if (empty($secretKey)) {
            return [
                'ok'                 => false,
                'body'               => json_encode(['success' => false, 'message' => 'API Secret Key Server 3 belum diatur di paneladmin!']),
                'http_code'          => 401,
                'curl_errno'         => 0,
                'curl_error'         => 'No Secret Key',
                'is_timeout'         => false,
                'is_transport_error' => false
            ];
        }

        $url = $baseUrl . '/' . ltrim((string)$endpoint, '/');
        $ch  = curl_init($url);

        $httpHeaders = [
            'Authorization: Bearer ' . $secretKey,
            'Accept: application/json'
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => (int)$timeout,
            CURLOPT_USERAGENT      => 'dt17Enterprise/API3-ICS-Client'
        ]);

        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES));
            $httpHeaders[] = 'Content-Type: application/json';
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $httpHeaders);

        $res       = curl_exec($ch);
        $curlErrNo = curl_errno($ch);
        $curlErr   = curl_error($ch);
        $httpCode  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $timeoutConst = defined('CURLE_OPERATION_TIMEDOUT') ? CURLE_OPERATION_TIMEDOUT : 28;
        $bodyStr      = ($res !== false) ? (string)$res : '';
        $isTimeout    = ($curlErrNo === $timeoutConst || $curlErrNo === 28);
        $isTransport  = ($res === false || $curlErrNo !== 0 || trim($bodyStr) === '' || $httpCode === 0 || $httpCode >= 500);

        return [
            'ok'                 => ($res !== false && $curlErrNo === 0 && $httpCode >= 200 && $httpCode < 300),
            'body'               => $bodyStr,
            'http_code'          => $httpCode,
            'curl_errno'         => (int)$curlErrNo,
            'curl_error'         => (string)$curlErr,
            'is_timeout'         => $isTimeout,
            'is_transport_error' => $isTransport
        ];
    }
}

// ==========================================================
// 3. FETCH KATALOG PRODUK REAL-TIME DARI ICS STORE + MERGE VIRTUAL
// ==========================================================
if (!function_exists('fetch_live_products_api3')) {
    function fetch_live_products_api3($secretKey, $baseUrl) {
        $curlRes = sendCurlApi3Detailed('products', null, $secretKey, $baseUrl, 20);
        $rawRes  = $curlRes['body'];
        $json    = json_decode((string)$rawRes, true);

        $items = $json['data'] ?? (is_array($json) ? $json : []);
        if (!is_array($items)) {
            return [];
        }

        $normalized = [];
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $code  = strtoupper(trim((string)($item['code'] ?? $item['kode'] ?? '')));
            $name  = trim((string)($item['name'] ?? $item['nama'] ?? $code));
            $desc  = trim((string)($item['description'] ?? $item['deskripsi'] ?? ''));
            $price = (int)($item['price'] ?? $item['harga'] ?? 0);
            $stock = isset($item['stock']) ? (int)$item['stock'] : (isset($item['stok']) ? (int)$item['stok'] : 99);
            $stRaw = strtolower(trim((string)($item['status'] ?? 'available')));

            $isAvailable = ($stRaw === 'available' || $stRaw === 'ready' || $stRaw === '1') && ($stock > 0);
            $statusNorm  = $isAvailable ? 'READY' : 'GANGGUAN';

            $type     = trim((string)($item['type'] ?? 'umum'));
            $provider = trim((string)($item['provider'] ?? ''));
            $brand    = trim((string)($item['brand'] ?? ''));
            $category = trim((string)($item['category'] ?? strtoupper($type)));

            $normalized[] = [
                'kode'         => $code,
                'kode_produk'  => $code,
                'code'         => $code,
                'nama'         => $name,
                'nama_produk'  => $name,
                'name'         => $name,
                'deskripsi'    => $desc,
                'description'  => $desc,
                'harga'        => $price,
                'price'        => $price,
                'harga_modal'  => $price,
                'stock'        => (string)$stock,
                'status'       => $statusNorm,
                'kosong'       => $isAvailable ? 0 : 1,
                'gangguan'     => $isAvailable ? 0 : 1,
                'kategori'     => $category,
                'category'     => $category,
                'type'         => $type,
                'provider'     => $provider,
                'brand'        => $brand,
                'server'       => 'api3'
            ];
        }

        if (function_exists('ledger_cache_products') && !empty($normalized)) {
            ledger_cache_products($normalized);
        }

        return $normalized;
    }
}

if (!function_exists('merge_virtual_products_into_api3')) {
    function merge_virtual_products_into_api3(&$prods, $userMarkup, $api1Cfg, $api2Cfg) {
        $virtuals           = load_virtual_products_api3();
        $vForApi3           = [];
        $activeVirtualCodes = [];
        foreach ($virtuals as $vp) {
            $active  = isset($vp['status_aktif']) ? (bool)$vp['status_aktif'] : (isset($vp['aktif']) ? (bool)$vp['aktif'] : true);
            $dispSrv = strtolower(trim((string)($vp['display_server'] ?? 'api1')));
            if (!$active || ($dispSrv !== 'api3' && $dispSrv !== 'ics')) continue;
            // Mode ALIHKAN: node menimpa produk ASLI (sudah ada di katalog supplier).
            // Jangan disuntik sebagai produk buatan -> produk akan muncul dua kali.
            if (strtolower(trim((string)($vp['mode_routing'] ?? ''))) === 'alihkan') continue;
            $vc = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
            if ($vc !== '') {
                $activeVirtualCodes[$vc] = true;
                $vForApi3[]              = $vp;
            }
        }

        $origMap = [];
        $cleaned = [];
        foreach ($prods as $p) {
            $c = strtoupper(trim((string)($p['kode'] ?? '')));
            if ($c !== '') $origMap[$c] = $p;
            if ($c !== '' && isset($activeVirtualCodes[$c])) continue;
            $cleaned[] = $p;
        }
        $prods = $cleaned;

        if (empty($vForApi3)) return;

        $needApi1 = false;
        $needApi2 = false;
        $needApi4 = false;
        foreach ($vForApi3 as $vp) {
            $ts = strtolower(trim((string)($vp['target_server'] ?? 'api3')));
            if ($ts === 'api1') $needApi1 = true;
            if ($ts === 'api2') $needApi2 = true;
            if ($ts === 'api4') $needApi4 = true;
        }
        $api1Map = $needApi1 ? fetch_api1_stock_map_for_api3($api1Cfg) : [];
        $api2Map = $needApi2 ? fetch_api2_stock_map_for_api3($api2Cfg) : [];
        $api4Map = $needApi4 ? load_api4_cache_map_for_api3() : [];

        foreach ($vForApi3 as $vp) {
            $vCode   = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
            $vTarget = strtoupper(trim((string)($vp['kode_produk_tujuan'] ?? $vp['target_kode'] ?? '')));
            $tSrv    = strtolower(trim((string)($vp['target_server'] ?? 'api3')));
            $vNama   = trim((string)($vp['nama_produk'] ?? $vp['nama'] ?? $vCode));
            $vHarga  = (int)($vp['harga_jual'] ?? $vp['harga'] ?? 0);
            $vFilter = trim((string)($vp['filter'] ?? $vp['kategori'] ?? 'ICS Pilihan'));
            $vDesc   = trim((string)($vp['deskripsi'] ?? $vp['keterangan'] ?? ''));

            $targetStock = 0;
            $targetAvail = false;

            if ($tSrv === 'api1') {
                $lookup = ($vTarget === 'XLA75') ? 'XLB75' : $vTarget;
                $tObj   = $api1Map[$lookup] ?? ($api1Map[$vTarget] ?? null);
                if ($tObj) {
                    $stNum  = (int)($tObj['stock'] ?? 0);
                    $stTxt  = strtoupper(trim((string)($tObj['status'] ?? '')));
                    $isDown = (!empty($tObj['gangguan']) && $tObj['gangguan'] == 1) || (!empty($tObj['kosong']) && $tObj['kosong'] == 1) || in_array($stTxt, ['GANGGUAN', 'KOSONG', 'CLOSE', 'TUTUP'], true);
                    if (!$isDown && $stNum > 0) {
                        $targetAvail = true;
                        $targetStock = $stNum;
                    }
                }
            } elseif ($tSrv === 'api2') {
                $tObj = $api2Map[$vTarget] ?? null;
                if ($tObj) {
                    $stNum = (int)($tObj['stock'] ?? $tObj['stok'] ?? 0);
                    $stTxt = strtoupper(trim((string)($tObj['status'] ?? 'OPEN')));
                    if (in_array($stTxt, ['OPEN', 'READY', 'AKTIF'], true) && $stNum > 0) {
                        $targetAvail = true;
                        $targetStock = $stNum;
                    }
                }
            } elseif ($tSrv === 'api4') {
                $tObj = $api4Map[$vTarget] ?? null;
                if ($tObj) {
                    $stTxt = strtoupper(trim((string)($tObj['status'] ?? 'READY')));
                    if (in_array($stTxt, ['READY', 'OPEN', 'AKTIF'], true)) {
                        $targetAvail = true;
                        $targetStock = (int)($tObj['stock'] ?? 99);
                        if ($targetStock <= 0) $targetStock = 99;
                    }
                }
            } else {
                $tObj = $origMap[$vTarget] ?? null;
                if ($tObj) {
                    $stNum = (int)($tObj['stock'] ?? 0);
                    if (($tObj['status'] ?? '') === 'READY' && $stNum > 0) {
                        $targetAvail = true;
                        $targetStock = $stNum;
                    }
                }
            }

            if (!$targetAvail || $targetStock <= 0) {
                $displayStock  = '0';
                $displayStatus = 'GANGGUAN';
                $kosongFlag    = 1;
                $gangguanFlag  = 1;
            } else {
                $displayStock  = ($tSrv === 'api4') ? (string)$targetStock : dt17_randomize_stock_display($targetStock);
                $displayStatus = 'READY';
                $kosongFlag    = 0;
                $gangguanFlag  = 0;
            }

            $finalPrice = max(0, $vHarga + $userMarkup);

            $prods[] = [
                'kode'          => $vCode,
                'kode_produk'   => $vCode,
                'code'          => $vCode,
                'nama'          => $vNama,
                'nama_produk'   => $vNama,
                'name'          => $vNama,
                'deskripsi'     => $vDesc,
                'description'   => $vDesc,
                'harga'         => $finalPrice,
                'price'         => $finalPrice,
                'harga_final'   => $finalPrice,
                'harga_modal'   => $vHarga,
                'stock'         => $displayStock,
                'status'        => $displayStatus,
                'kosong'        => $kosongFlag,
                'gangguan'      => $gangguanFlag,
                'kategori'      => $vFilter,
                'category'      => $vFilter,
                'filter'        => $vFilter,
                'target_server' => $tSrv,
                'server'        => 'api3',
                'is_virtual'    => true,
                'produk_tipe'   => 'buatan',
                'routing_chains' => (function_exists('dt17_routing_meta_chains') ? dt17_routing_meta_chains($item) : [])
            ];
        }
    }
}

// ==========================================================
// 4. OTENTIKASI & PERMISSION GATEKEEPER
// ==========================================================
$isCatalogAction = in_array($action, ['list', 'products', 'produk'], true);
$isBalanceAction = in_array($action, ['balance', 'saldo_pusat', 'profile'], true);
$userData   = null;
$userMarkup = 0;

if (!empty($apiKey)) {
    $userData = validate_api_key($apiKey);
    if ($userData) {
        $userMarkup = get_user_markup_for_api($userData, 'api3');
    }
}

$sessionToken   = $headers['X-SESSION-TOKEN'] ?? ($input['session_token'] ?? '');
$isAdminSession = false;
if (!empty($sessionToken)) {
    if (function_exists('check_admin_access')) {
        $isAdminSession = check_admin_access($sessionToken);
    } else {
        $users = function_exists('get_users_data') ? get_users_data() : [];
        foreach ($users as $u) {
            if (!empty($u['is_blocked']) || ($u['status'] ?? '') === 'blocked' || ($u['status'] ?? '') === 'suspended') {
                continue;
            }
            $admTok = $u['admin_session_token'] ?? '';
            $usrTok = $u['session_token'] ?? '';
            if ((($admTok && $admTok === $sessionToken) || ($usrTok && $usrTok === $sessionToken)) && ($u['role'] ?? '') === 'admin') {
                $isAdminSession = true;
                break;
            }
        }
    }
}

if (!$isCatalogAction && !($isBalanceAction && $isAdminSession)) {
    if (!$userData || !is_user_verified_by_admin($userData)) {
        http_response_code(401);
        echo json_encode([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => 'Akses Ditolak: API Key tidak valid atau akun belum diverifikasi Admin!'
        ]);
        exit();
    }

    $perm = check_user_api_permission($userData, 'api3');
    if (!$perm['allowed']) {
        http_response_code(403);
        echo json_encode([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => $perm['message']
        ]);
        exit();
    }

    $isWebClient = defined('DT17_CLIENT_ENCRYPTED') || !empty($headers['X-CLIENT-SECURE']) || !empty($input['session_token']);
    if (!$isWebClient) {
        $detectedIp = '';
        if (!validate_user_ip_whitelist($userData, $detectedIp)) {
            http_response_code(403);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => "Akses Ditolak: IP Anda ($detectedIp) belum di-whitelist! Silakan hubungi Admin untuk mendaftarkan IP Anda."
            ]);
            exit();
        }
    }
}

// ==========================================================
// 5. ROUTER AKSI SERVER 3 (ICS STORE)
// ==========================================================
switch ($action) {

    // ------------------------------------------------------
    // 5.1 KATALOG PRODUK
    // ------------------------------------------------------
    case 'list':
    case 'products':
    case 'produk':
        $products = fetch_live_products_api3($upstreamSecretKey, $upstreamBaseUrl);
        $outputProducts = $products;

        if ($userMarkup > 0) {
            apply_user_markup($outputProducts, $userMarkup, $userData);
        }

        merge_virtual_products_into_api3($outputProducts, $userMarkup, $api1Cfg, $api2Cfg);

        echo json_encode([
            'status'    => true,
            'message'   => 'Daftar produk Server 3 (ICS Store) berhasil diambil secara realtime',
            'live_info' => [
                'updated_at' => date('Y-m-d H:i:s') . ' WIB',
                'timestamp'  => time(),
                'server'     => 'Server 3 (ICS Store)'
            ],
            'total'     => count($outputProducts),
            'data'      => $outputProducts
        ]);
        break;

    // ------------------------------------------------------
    // 5.2 PEMBELIAN / ORDER TRANSAKSI
    // ------------------------------------------------------
    case 'order':
    case 'trx':
    case 'buy':
        $requestedCode = strtoupper(trim((string)($input['kode_produk'] ?? $input['kode'] ?? $input['product_code'] ?? '')));
        $target        = trim((string)($input['target'] ?? $input['tujuan'] ?? $input['dest_number'] ?? ''));

        $refidReseller = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        $refidH2H      = $refidReseller ?: ('TRX3_' . date('YmdHis') . rand(100, 999));

        if (!$requestedCode || !$target) {
            echo json_encode(['status' => false, 'message' => 'Parameter kode_produk dan target wajib diisi!']);
            exit();
        }

        // Idempotency lock
        $idemLock = function_exists('acquire_idempotency_lock') ? acquire_idempotency_lock($userData['id'], $refidH2H) : null;
        if (function_exists('acquire_idempotency_lock') && !$idemLock) {
            http_response_code(409);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'PENDING',
                'message'    => 'Transaksi dengan RefID ini sedang diproses secara bersamaan. Mohon tunggu sejenak!'
            ]);
            exit();
        }

        // Cek apakah produk buatan yang tampil di Etalase API 3 (mendukung jembatan ke API 1, API 2, API 3, API 4)
        // UNIVERSAL ROUTING: rencana jalur (sumber buatan ATAU asli) + supplier cadangan.
        $routingPlan = null;
        if (function_exists('dt17_routing_build_plan')) {
            $routingPlan = dt17_routing_build_plan([
                'kode'        => $requestedCode,
                'server_asal' => 'api3',
                'harga_jual'  => 0,
                'markup'      => (int)$userMarkup,
                'cfg'         => ['api1' => $api1Cfg, 'api2' => $api2Cfg, 'api3' => $api3Cfg]
            ]);
            if (!empty($routingPlan['error'])) {
                if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
                echo json_encode(['status' => false, 'message' => $routingPlan['error']]);
                exit();
            }
        }
        $virtualItem  = find_virtual_product_api3($requestedCode);
        if ($virtualItem === null && $routingPlan && $routingPlan['sumber_tipe'] === 'buatan') $virtualItem = $routingPlan['node'];
        $isVirtual    = ($virtualItem !== null);
        if ($routingPlan && !empty($routingPlan['legs'])) {
            $targetServer = $routingPlan['legs'][0]['server'];
            $upstreamSku  = $routingPlan['legs'][0]['sku'];
        } else {
            $targetServer = $isVirtual ? strtolower(trim((string)($virtualItem['target_server'] ?? 'api3'))) : 'api3';
            $upstreamSku  = $isVirtual
                ? strtoupper(trim((string)($virtualItem['kode_produk_tujuan'] ?? $virtualItem['target_kode'] ?? '')))
                : $requestedCode;
        }
        if ($targetServer === 'api1' && $upstreamSku === 'XLA75') $upstreamSku = 'XLB75';
        $routingNote = ($routingPlan && dt17_routing_kondisi_bisa_rerout($routingPlan)) ? dt17_routing_charge_note($routingPlan) : '';

        // Generate RefID pusat sesuai server eksekutor
        $random7Digit = str_pad((string)mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
        if ($targetServer === 'api4') {
            $refidPusat = 'OK-' . date('YmdHis') . rand(100, 999);
        } elseif ($targetServer === 'api2') {
            $cleanDigits  = preg_replace('/\D/', '', $target);
            $suffix5Digit = strlen($cleanDigits) >= 5 ? substr($cleanDigits, -5) : str_pad($cleanDigits, 5, '0', STR_PAD_LEFT);
            $refidPusat   = "KJ-{$suffix5Digit}-{$random7Digit}";
        } elseif ($targetServer === 'api1') {
            $refidPusat   = 'KF-' . substr($target, 0, 4) . '-' . $random7Digit;
        } else {
            $refidPusat   = generate_ics_refid();
        }

        // Cek duplikasi transaksi reseller
        $existing = find_transaction_by_any_refid($userData['id'], $refidH2H);
        if ($existing) {
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            $isSuccessOrPending = in_array(strtoupper((string)($existing['status'] ?? '')), ['BERHASIL', 'PENDING', 'PROSES'], true);
            echo json_encode([
                'status'     => $isSuccessOrPending,
                'trx_status' => strtoupper((string)$existing['status']),
                'message'    => clean_api_message($existing['message'] ?: 'Transaksi duplikat terdeteksi'),
                'data'       => [
                    'ref_id'       => $existing['refid_h2h'],
                    'ref_reseller' => $refidReseller ?: $existing['refid_h2h'],
                    'ref_server'   => $existing['refid_pusat'] ?? $refidPusat,
                    'kode'         => $existing['kode_produk'],
                    'tujuan'       => $existing['target'],
                    'harga'        => (int)($existing['harga'] ?? 0),
                    'status_trx'   => strtolower((string)$existing['status']),
                    'sn'           => clean_api_message($existing['sn'] ?? '-'),
                    'sisa_saldo'   => (int)($userData['saldo_api3'] ?? 0)
                ]
            ]);
            exit();
        }

        // Kunci nomor tujuan (Destination Lock)
        $destLock = acquire_destination_lock($target);
        if (!$destLock) {
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Nomor tujuan sedang diproses pada transaksi lain, silakan tunggu sejenak!',
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'ref_server'   => $refidPusat,
                    'kode'         => $requestedCode,
                    'tujuan'       => $target,
                    'harga'        => 0,
                    'status_trx'   => 'gagal',
                    'sn'           => 'Nomor sedang diproses',
                    'sisa_saldo'   => (int)($userData['saldo_api3'] ?? 0)
                ]
            ]);
            exit();
        }

        // Validasi produk & kalkulasi harga final (Produk Buatan vs Produk Asli API 3)
        // HARGA JUAL: bila node peta sudah menetapkan harga (produk buatan / sumber peta),
        // harga langsung dipakai. Harga modal supplier tujuan TIDAK PERNAH mengubah harga jual.
        $hargaFinal  = 0;
        $displayName = $requestedCode;

        if ($routingPlan && !empty($routingPlan['sumber_peta']) && !empty($routingPlan['harga_jual_fix'])) {
            if (dt17_routing_plan_available($routingPlan, ['api1' => $api1Cfg, 'api2' => $api2Cfg, 'api3' => $api3Cfg])) {
                $hargaFinal  = (int)$routingPlan['harga_jual'];
                $displayName = trim((string)($routingPlan['sumber']['nama'] ?? $requestedCode)) ?: $requestedCode;
            }
        } elseif ($isVirtual) {
            $vActive = isset($virtualItem['status_aktif']) ? (bool)$virtualItem['status_aktif'] : true;
            $vAvail  = false;
            if ($vActive) {
                $vProbePlan = dt17_routing_build_plan([
                    'kode'        => $requestedCode,
                    'server_asal' => 'api3',
                    'harga_jual'  => 0,
                    'markup'      => (int)$userMarkup,
                    'cfg'         => ['api1' => $api1Cfg, 'api2' => $api2Cfg, 'api3' => $api3Cfg]
                ]);
                $vAvail = dt17_routing_plan_available($vProbePlan, ['api1' => $api1Cfg, 'api2' => $api2Cfg, 'api3' => $api3Cfg]);
            }
            if ($vAvail) {
                $baseVirtual = (int)($virtualItem['harga_jual'] ?? $virtualItem['harga'] ?? 0);
                $hargaFinal  = max(0, $baseVirtual + $userMarkup);
                $displayName = trim((string)($virtualItem['nama_produk'] ?? $virtualItem['nama'] ?? $requestedCode));
            }
        } else {
            $liveProducts = fetch_live_products_api3($upstreamSecretKey, $upstreamBaseUrl);
            $targetProd   = null;
            foreach ($liveProducts as $p) {
                if ($p['kode'] === $requestedCode) {
                    $targetProd = $p;
                    break;
                }
            }
            if ($targetProd && $targetProd['status'] === 'READY' && (int)$targetProd['stock'] > 0) {
                $baseModal   = (int)($targetProd['harga_modal'] ?? ($targetProd['price'] ?? 0));
                $hargaFinal  = max(0, $baseModal + $userMarkup);
                $displayName = $targetProd['nama'] ?? $requestedCode;
            }
        }
        if ($routingPlan && $hargaFinal > 0) $routingPlan['harga_jual'] = $hargaFinal;
        if ($hargaFinal <= 0) {
            release_destination_lock($destLock);
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => "Kode produk [$requestedCode] sedang gangguan atau stok kosong di Server 3!",
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'ref_server'   => $refidPusat,
                    'kode'         => $requestedCode,
                    'tujuan'       => $target,
                    'harga'        => 0,
                    'status_trx'   => 'gagal',
                    'sn'           => 'Stok Kosong / Gangguan',
                    'sisa_saldo'   => (int)($userData['saldo_api3'] ?? 0)
                ]
            ]);
            exit();
        }

        // Pemotongan saldo dompet API 3 (saldo_api3)
        $charge = ledger_charge($userData['id'], $hargaFinal, [
            'jenis'       => 'PEMBELIAN',
            'wallet'      => 'api3',
            'refid'       => $refidH2H,
            'refid_pusat' => $refidPusat,
            'kode_produk' => $requestedCode,
            'target'      => $target,
            'server'      => 'api3',
            'status'      => 'PENDING',
            'keterangan'  => 'Beli ' . $displayName . ' (' . $target . ')',
            'catatan'     => ($routingNote !== '' ? $routingNote : ($targetServer !== 'api3' ? ('Order Produk Buatan Jembatan ' . strtoupper($targetServer)) : 'Order diproses Server 3 (ICS Store)'))
        ]);

        if ($charge === false) {
            release_destination_lock($destLock);
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Saldo API 3 Anda tidak mencukupi untuk melakukan transaksi ini! Harga: Rp ' . number_format($hargaFinal, 0, ',', '.'),
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'ref_server'   => $refidPusat,
                    'kode'         => $requestedCode,
                    'tujuan'       => $target,
                    'harga'        => $hargaFinal,
                    'status_trx'   => 'gagal',
                    'sn'           => '-',
                    'sisa_saldo'   => (int)($userData['saldo_api3'] ?? 0)
                ]
            ]);
            exit();
        }
        $sisaSaldo = $charge['saldo_akhir'];

        // Rekam transaksi awal berstatus PENDING
        $trxRecord = [
            'trx_id'          => 'TRX3-' . time() . rand(100, 999),
            'refid_h2h'       => $refidH2H,
            'refid_pusat'     => $refidPusat,
            'user_id'         => $userData['id'],
            'username'        => $userData['username'],
            'nomorwa'         => $userData['nomorwa'] ?? '',
            'server'          => 'api3.php',
            'server_code'     => 'api3',
            'server_name'     => 'Server 3 API (ICS Store)',
            'upstream_server' => $targetServer,
            'upstream_sku'    => $upstreamSku,
            'upstream_final_server' => $targetServer,
            'upstream_final_sku'    => $upstreamSku,
            'upstream_refid'        => $refidPusat,
            'routing_source'        => ($routingPlan ? ($routingPlan['sumber_peta'] ? ($routingPlan['sumber_tipe'] ?? 'peta') : 'langsung') : 'langsung'),
            'routing_plan'          => ($routingPlan ? [
                'legs'        => $routingPlan['legs'],
                'harga_jual'  => $hargaFinal,
                'harga_asal'  => (int)($routingPlan['node']['harga_jual'] ?? 0),
                'bisa_rerout' => !empty($routingPlan['bisa_rerout']),
            ] : null),
            'routing_note'          => $routingNote,
            'routing_attempts'      => [],
            'wallet_used'     => 'api3',
            'kode_produk'     => $requestedCode,
            'target'          => $target,
            'harga'           => $hargaFinal,
            'status'          => 'PENDING',
            'order_in_flight' => true,
            'status_override' => false,
            'sn'              => '-',
            'message'         => 'Order diterima, sedang diproses Server 3',
            'callback_url'    => $userData['callback_url'] ?? '',
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
            'is_refunded'     => false
        ];
        save_user_transaction($userData['id'], $trxRecord);

        // ==================================================================
        // EKSEKUSI ORDER (UNIVERSAL ROUTING ENGINE)
        // Supplier utama -> supplier cadangan (hanya bila kegagalan AMAN dialihkan).
        // ==================================================================
        $routingExec = null;
        if (function_exists('dt17_routing_execute') && $routingPlan && !empty($routingPlan['legs'])) {
            $routingExec = dt17_routing_execute($routingPlan, $target, $refidPusat, [
                'api1' => $api1Cfg,
                'api2' => $api2Cfg,
                'api3' => $api3Cfg,
            ]);
        }

        if ($routingExec) {
            $statusPusat = $routingExec['status'];
            $sn          = $routingExec['sn'] !== '' ? $routingExec['sn'] : '-';
            $cleanedMsg  = $routingExec['message'] !== '' ? $routingExec['message'] : 'Order sedang diproses';
            $rawMsgText  = json_encode($routingExec['attempts'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $resJson     = ['routing_attempts' => $routingExec['attempts']];
            $trxRecord['routing_attempts'] = $routingExec['attempts'];
            if (!empty($routingExec['leg'])) {
                $finalLeg = $routingExec['leg'];
                $targetServer = $finalLeg['server'];
                $upstreamSku  = $finalLeg['sku'];
                $trxRecord['upstream_server']       = $targetServer;
                $trxRecord['upstream_sku']          = $upstreamSku;
                $trxRecord['upstream_final_server'] = $targetServer;
                $trxRecord['upstream_final_sku']    = $upstreamSku;
                $trxRecord['upstream_refid']        = $routingExec['ref_final'];
                $trxRecord['refid_upstream']        = $routingExec['ref_final'];
            }
            $trxRecord['refid_pusat'] = $routingExec['ref_final'];
        } else {
            // Jalur langsung tanpa node peta (perilaku lama: upstream ICS Store).
            $orderPayload = [
                'product_code'  => $upstreamSku,
                'dest_number'   => $target,
                'ref_id_custom' => $refidPusat
            ];
            $curlRes = sendCurlApi3Detailed('trx', $orderPayload, $upstreamSecretKey, $upstreamBaseUrl, 35);
            $rawRes  = $curlRes['body'];
            $resJson = json_decode((string)$rawRes, true);
            $orderData   = $resJson['data'] ?? [];
            $rawMsgText  = (string)($orderData['message'] ?? ($resJson['message'] ?? $rawRes));
            $upstreamStatus = strtolower(trim((string)($orderData['status'] ?? 'pending')));
            if ($resJson && isset($resJson['success']) && $resJson['success'] === false) {
                $statusPusat = 'GAGAL';
            } elseif ($upstreamStatus === 'success') {
                $statusPusat = 'BERHASIL';
            } elseif ($upstreamStatus === 'failed') {
                $statusPusat = 'GAGAL';
            } else {
                $statusPusat = detect_trx_status($resJson, $rawMsgText);
            }
            $sn         = clean_api_message($orderData['sn'] ?? ($orderData['note'] ?? '-'));
            $cleanedMsg = clean_api_message($rawMsgText ?: 'Order sedang diproses');
        }

        $trxRecord['order_in_flight'] = false;

        // Deteksi kondisi saldo pusat upstream kosong / habis
        // Bila order dieksekusi engine routing, status saldo diambil dari leg FINAL saja.
        // (Supplier utama gagal "saldo habis" lalu cadangan SUKSES => bukan darurat.)
        if ($routingExec) {
            $isOutOfBalance = !empty($routingExec['out_of_balance']);
        } else {
            $isOutOfBalance = (
                preg_match('/(saldo\s*(tidak|kurang|habis|mencukupi)|balance\s*not\s*enough|insufficient\s*balance|reseller\s*balance|admin\s*belum\s*restok)/i', $rawMsgText) ||
                (function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance($rawMsgText, $resJson))
            );
        }

        if ($statusPusat === 'GAGAL') {
            if ($isOutOfBalance) {
                $emCfg = function_exists('get_emergency_config') ? get_emergency_config() : [];
                $emergencyMsg = !empty($emCfg['message']) ? $emCfg['message'] : 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.';

                $trxRecord['status']       = 'PENDING';
                $trxRecord['sn']           = '-';
                $trxRecord['message']      = $emergencyMsg;
                $trxRecord['is_emergency'] = true;
                $trxRecord['is_refunded']  = false;
                $trxRecord['updated_at']   = date('Y-m-d H:i:s');
                save_user_transaction($userData['id'], $trxRecord);

                if (function_exists('add_to_emergency_queue')) {
                    add_to_emergency_queue([
                        'ref_id'       => $refidH2H,
                        'refid_h2h'    => $refidH2H,
                        'refid_pusat'  => $trxRecord['refid_pusat'] ?? $refidPusat,
                        'user_id'      => $userData['id'],
                        'username'     => $userData['username'],
                        'nomorwa'      => $userData['nomorwa'] ?? '',
                        'kode_produk'  => $requestedCode,
                        'nama_produk'  => $displayName,
                        'target'       => $target,
                        'harga'        => $hargaFinal,
                        'server'       => $targetServer === 'api4' ? 'api4.php' : ($targetServer === 'api2' ? 'api2.php' : ($targetServer === 'api1' ? 'api1v2.php' : 'api3.php')),
                        'server_code'  => $targetServer,
                        'wallet_used'  => 'api3',
                        'status'       => 'PENDING',
                        'sn'           => '-',
                        'message'      => $emergencyMsg,
                        'upstream_final_server' => $trxRecord['upstream_final_server'] ?? ($routingPlan['legs'][0]['server'] ?? $targetServer),
                        'upstream_final_sku'    => $trxRecord['upstream_final_sku'] ?? ($routingPlan['legs'][0]['sku'] ?? $upstreamSku),
                        'upstream_refid'        => $trxRecord['upstream_refid'] ?? ($trxRecord['refid_pusat'] ?? $refidPusat),
                        'routing_attempts'      => $trxRecord['routing_attempts'] ?? [],
                        'raw_upstream' => $rawMsgText
                    ]);
                }

                release_destination_lock($destLock);
                if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);

                echo json_encode([
                    'status'     => true,
                    'trx_status' => 'PENDING',
                    'message'    => $emergencyMsg,
                    'data'       => [
                        'ref_id'       => $refidH2H,
                        'ref_reseller' => $refidReseller ?: $refidH2H,
                        'ref_server'   => $refidPusat,
                        'kode'         => $requestedCode,
                        'tujuan'       => $target,
                        'harga'        => $hargaFinal,
                        'status_trx'   => 'pending',
                        'sn'           => '-',
                        'sisa_saldo'   => (int)$sisaSaldo
                    ]
                ]);
                exit();
            }

            // Refund otomatis ke saldo API 3
            ledger_refund($userData['id'], $hargaFinal, [
                'refid'       => $refidH2H,
                'refid_pusat' => $refidPusat,
                'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trxRecord) : 'api3'),
                'kode_produk' => $requestedCode,
                'target'      => $target,
                'server'      => 'api3',
                'status'      => 'GAGAL',
                'keterangan'  => 'Refund ' . $displayName,
                'catatan'     => 'Order ditolak server penyedia: ' . $cleanedMsg
            ]);

            $trxRecord['status']      = 'GAGAL';
            $trxRecord['sn']          = $sn;
            $trxRecord['message']     = $cleanedMsg;
            $trxRecord['is_refunded'] = true;
            $trxRecord['updated_at']  = date('Y-m-d H:i:s');
            save_user_transaction($userData['id'], $trxRecord);

            release_destination_lock($destLock);
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);

            if (!empty($userData['callback_url'])) {
                dispatch_reseller_callback($userData, $trxRecord);
            }

            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Order Gagal: ' . $cleanedMsg,
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'ref_server'   => $refidPusat,
                    'kode'         => $requestedCode,
                    'tujuan'       => $target,
                    'harga'        => $hargaFinal,
                    'status_trx'   => 'gagal',
                    'sn'           => $sn,
                    // Refund masuk ke dompet asal checkout (bisa beda dari dompet API ini).
                    'sisa_saldo'   => (function_exists('dt17_wallet_saldo_now')
                        ? dt17_wallet_saldo_now($userData['id'], dt17_resolve_refund_wallet($trxRecord), (int)($sisaSaldo + $hargaFinal))
                        : (int)($sisaSaldo + $hargaFinal))
                ]
            ]);
            exit();
        }

        // Simpan transaksi status sukses / pending
        $trxRecord['status']     = ($statusPusat === 'BERHASIL') ? 'BERHASIL' : 'PENDING';
        $trxRecord['sn']         = $sn;
        $trxRecord['message']    = $cleanedMsg;
        $trxRecord['updated_at'] = date('Y-m-d H:i:s');
        save_user_transaction($userData['id'], $trxRecord);

        release_destination_lock($destLock);
        if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);

        if ($trxRecord['status'] === 'BERHASIL' && !empty($userData['callback_url'])) {
            dispatch_reseller_callback($userData, $trxRecord);
        }

        echo json_encode([
            'status'     => true,
            'trx_status' => strtoupper((string)$trxRecord['status']),
            'message'    => 'Order diterima: ' . $cleanedMsg,
            'data'       => [
                'ref_id'       => $refidH2H,
                'ref_reseller' => $refidReseller ?: $refidH2H,
                'ref_server'   => $refidPusat,
                'kode'         => $requestedCode,
                'tujuan'       => $target,
                'harga'        => $hargaFinal,
                'status_trx'   => strtolower((string)$trxRecord['status']),
                'sn'           => $sn,
                'sisa_saldo'   => (int)$sisaSaldo,
                'routing'      => $routingExec ? [
                    'supplier' => strtoupper((string)($trxRecord['upstream_final_server'] ?? $targetServer)),
                    'sku'      => (string)($trxRecord['upstream_final_sku'] ?? $upstreamSku),
                    'failover' => (count($routingExec['attempts'] ?? []) > 1),
                    'attempts' => $routingExec['attempts'],
                ] : null
            ]
        ]);
        break;

    // ------------------------------------------------------
    // 5.3 CEK STATUS TRANSAKSI
    // ------------------------------------------------------
    case 'status':
    case 'check':
    case 'trx_detail':
        $r = trim((string)($input['refid'] ?? $input['ref_id'] ?? ''));
        if (!$r) {
            echo json_encode(['status' => false, 'message' => 'Parameter refid wajib diisi']);
            exit();
        }

        $trx = find_transaction_by_any_refid($userData['id'], $r);
        if (!$trx) {
            echo json_encode(['status' => false, 'message' => 'RefID tidak ditemukan pada riwayat Anda']);
            exit();
        }

        // Cek apakah transaksi dalam antrean darurat
        if (!empty($trx['is_emergency']) && in_array(strtoupper((string)($trx['status'] ?? '')), ['PENDING', 'PROSES'], true)) {
            $statusStr = strtolower((string)$trx['status']);
            echo json_encode([
                'status'     => true,
                'trx_status' => 'PENDING',
                'message'    => 'Status Transaksi Server 3',
                'data'       => [
                    'ref_id'     => $trx['refid_h2h'],
                    'ref_server' => $trx['refid_pusat'] ?? '-',
                    'kode'       => $trx['kode_produk'],
                    'tujuan'     => $trx['target'],
                    'status_trx' => $statusStr,
                    'sn'         => clean_api_message($trx['sn'] ?? '-'),
                    'keterangan' => clean_api_message($trx['message'] ?? 'Transaksi masih dalam proses antrean.')
                ]
            ]);
            exit();
        }

        $oldStatus = strtoupper((string)($trx['status'] ?? 'PENDING'));
        $refPusat  = !empty($trx['refid_pusat']) ? $trx['refid_pusat'] : $trx['refid_h2h'];
        $upSrv     = strtolower(trim((string)($trx['upstream_server'] ?? 'api3')));

        if ($oldStatus === 'PENDING' || $oldStatus === 'PROSES') {
            if ($upSrv === 'api4') {
                $chkApi4 = call_okeconnect_api([
                    'check'   => 1,
                    'type'    => 'check',
                    'product' => $trx['upstream_sku'] ?? ($trx['kode_produk'] ?? ''),
                    'dest'    => $trx['target'] ?? '',
                    'refID'   => $refPusat
                ]);
                $chkRaw = $chkApi4['raw_response'] ?? (is_string($chkApi4) ? $chkApi4 : '');
                if (empty($chkApi4['is_error']) && trim((string)$chkRaw) !== '' && !preg_match('/<html|<!doctype|<body|<title/i', (string)$chkRaw)) {
                    $newStatus = detect_trx_status($chkApi4, $chkRaw);
                    $msgPusat  = clean_api_message($chkRaw);
                    $snPusat   = extract_sn_from_message($chkRaw);
                    if ($newStatus === 'GAGAL' && empty($trx['is_refunded'])) {
                        ledger_refund($userData['id'], (int)($trx['harga'] ?? 0), [
                            'refid'       => $trx['refid_h2h'],
                            'refid_pusat' => $refPusat,
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'api3'),
                            'kode_produk' => $trx['kode_produk'],
                            'target'      => $trx['target'],
                            'server'      => 'api3',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                            'catatan'     => 'Status Jembatan API 4 GAGAL: ' . $msgPusat
                        ]);
                        $trx['is_refunded'] = true;
                    }
                    $trx['status']     = $newStatus;
                    $trx['sn']         = ($snPusat !== '-' && !empty($snPusat)) ? $snPusat : ($trx['sn'] ?? '-');
                    $trx['message']    = $msgPusat ?: ($trx['message'] ?? 'Status sinkron');
                    $trx['updated_at'] = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);
                }
            } elseif ($upSrv === 'api2') {
                $rawDetail = query_kaje_status_pusat($trx);
                if (is_array($rawDetail) && isset($rawDetail['data']) && is_array($rawDetail['data'])) {
                    $d         = $rawDetail['data'];
                    $msgPusat  = clean_api_message($d['message'] ?? '');
                    $snPusat   = clean_api_message($d['serial_number'] ?? '-');
                    $newStatus = detect_trx_status($d, $d['message'] ?? '');
                    if ($newStatus === 'GAGAL' && empty($trx['is_refunded'])) {
                        ledger_refund($userData['id'], (int)($trx['harga'] ?? 0), [
                            'refid'       => $trx['refid_h2h'],
                            'refid_pusat' => $refPusat,
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'api3'),
                            'kode_produk' => $trx['kode_produk'],
                            'target'      => $trx['target'],
                            'server'      => 'api3',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                            'catatan'     => 'Status Jembatan API 2 GAGAL: ' . $msgPusat
                        ]);
                        $trx['is_refunded'] = true;
                    }
                    $trx['status']     = $newStatus;
                    $trx['sn']         = ($snPusat !== '-' && !empty($snPusat)) ? $snPusat : ($trx['sn'] ?? '-');
                    $trx['message']    = $msgPusat ?: ($trx['message'] ?? 'Status sinkron');
                    $trx['updated_at'] = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);
                }
            } elseif ($upSrv === 'api1') {
                $histCheck = query_khfy_status_pusat($refPusat, $userData['id']);
                if (is_array($histCheck) && isset($histCheck['data'][0]) && is_array($histCheck['data'][0])) {
                    $hItem     = $histCheck['data'][0];
                    $hMsg      = (string)($hItem['raw_response'] ?? $hItem['keterangan'] ?? $hItem['message'] ?? $hItem['msg'] ?? '');
                    $newStatus = detect_trx_status($histCheck, $hMsg);
                    $snPusat   = clean_api_message($hItem['sn'] ?? $hItem['serial_number'] ?? '-');
                    $msgPusat  = clean_api_message($hMsg);
                    if ($newStatus === 'GAGAL' && empty($trx['is_refunded'])) {
                        ledger_refund($userData['id'], (int)($trx['harga'] ?? 0), [
                            'refid'       => $trx['refid_h2h'],
                            'refid_pusat' => $refPusat,
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'api3'),
                            'kode_produk' => $trx['kode_produk'],
                            'target'      => $trx['target'],
                            'server'      => 'api3',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                            'catatan'     => 'Status Jembatan API 1 GAGAL: ' . $msgPusat
                        ]);
                        $trx['is_refunded'] = true;
                    }
                    $trx['status']     = $newStatus;
                    $trx['sn']         = ($snPusat !== '-' && !empty($snPusat)) ? $snPusat : ($trx['sn'] ?? '-');
                    $trx['message']    = $msgPusat ?: ($trx['message'] ?? 'Status sinkron');
                    $trx['updated_at'] = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);
                }
            } else {
                $curlCheck = sendCurlApi3Detailed('trx/' . urlencode($refPusat), null, $upstreamSecretKey, $upstreamBaseUrl, 15);
                $rawCheck  = $curlCheck['body'];
                $jsonCheck = json_decode((string)$rawCheck, true);

                if (is_array($jsonCheck) && isset($jsonCheck['data']) && is_array($jsonCheck['data'])) {
                    $d = $jsonCheck['data'];
                    $stUpstream = strtolower(trim((string)($d['status'] ?? 'pending')));
                    $snPusat    = clean_api_message($d['sn'] ?? '-');
                    $msgPusat   = clean_api_message($d['message'] ?? '');

                    if ($stUpstream === 'success') {
                        $newStatus = 'BERHASIL';
                    } elseif ($stUpstream === 'failed') {
                        $newStatus = 'GAGAL';
                    } else {
                        $newStatus = 'PENDING';
                    }

                    // Jika gagal di pusat, refund ke saldo API 3 jika belum pernah direfund
                    if ($newStatus === 'GAGAL' && $oldStatus !== 'GAGAL' && empty($trx['is_refunded'])) {
                        ledger_refund($userData['id'], (int)($trx['harga'] ?? 0), [
                            'refid'       => $trx['refid_h2h'],
                            'refid_pusat' => $refPusat,
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'api3'),
                            'kode_produk' => $trx['kode_produk'],
                            'target'      => $trx['target'],
                            'server'      => 'api3',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . (function_exists('ledger_product_name') ? ledger_product_name($trx['kode_produk'] ?? '') : ($trx['kode_produk'] ?? '')),
                            'catatan'     => 'Status Server 3 GAGAL: ' . $msgPusat
                        ]);
                        $trx['is_refunded'] = true;
                    }

                    $trx['status']     = $newStatus;
                    $trx['sn']         = ($snPusat !== '-' && !empty($snPusat)) ? $snPusat : ($trx['sn'] ?? '-');
                    $trx['message']    = $msgPusat ?: ($trx['message'] ?? 'Status sinkron');
                    $trx['updated_at'] = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);

                    if (($newStatus === 'BERHASIL' || $newStatus === 'GAGAL') && !empty($userData['callback_url'])) {
                        dispatch_reseller_callback($userData, $trx);
                    }
                }
            }
        }

        $isSuccessOrPending = in_array(strtoupper((string)$trx['status']), ['BERHASIL', 'PENDING', 'PROSES'], true);

        echo json_encode([
            'status'     => $isSuccessOrPending,
            'trx_status' => strtoupper((string)$trx['status']),
            'message'    => 'Status Transaksi Server 3',
            'data'       => [
                'ref_id'     => $trx['refid_h2h'],
                'ref_server' => $trx['refid_pusat'] ?? '-',
                'kode'       => $trx['kode_produk'],
                'tujuan'     => $trx['target'],
                'status_trx' => strtolower((string)$trx['status']),
                'sn'         => clean_api_message($trx['sn'] ?? '-'),
                'keterangan' => clean_api_message($trx['message'] ?? '-')
            ]
        ]);
        break;

    // ------------------------------------------------------
    // 5.4 PROFIL & SISA SALDO SERVER PUSAT ICS
    // ------------------------------------------------------
    case 'balance':
    case 'saldo_pusat':
    case 'profile':
        $curlProf = sendCurlApi3Detailed('profile', null, $upstreamSecretKey, $upstreamBaseUrl, 15);
        $jsonProf = json_decode((string)$curlProf['body'], true);

        if (is_array($jsonProf) && !empty($jsonProf['success'])) {
            $dataProf = $jsonProf['data'] ?? [];
            $balanceVal = (int)($dataProf['operational_balance'] ?? ($dataProf['balance'] ?? 0));
            $formatted  = 'Rp ' . number_format($balanceVal, 0, ',', '.');
            if (is_array($dataProf)) {
                $dataProf['formatted'] = $formatted;
            }

            echo json_encode([
                'status'    => true,
                'message'   => 'Informasi Saldo Server 3 (ICS Store)',
                'saldo'     => $formatted,
                'balance'   => $balanceVal,
                'data'      => $dataProf,
                'formatted' => $formatted
            ]);
        } else {
            $errDetail = $jsonProf['message'] ?? (!empty($curlProf['curl_error']) ? $curlProf['curl_error'] : ('HTTP ' . ($curlProf['http_code'] ?? 0) . ' - Respon tidak valid'));
            echo json_encode([
                'status'  => false,
                'message' => 'Gagal mengambil data saldo ICS Store: ' . $errDetail,
                'raw'     => $jsonProf ?: $curlProf['body']
            ]);
        }
        break;

    default:
        echo json_encode(['status' => false, 'message' => "Action '$action' tidak valid pada Server 3 API"]);
        break;
}