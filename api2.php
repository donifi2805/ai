<?php
// api/api2.php - Gateway Server 2 (Akrab V2 Real-Time Engine, Promo FMX Cek & Bayar, Dedicated Saldo API 2, Random Stock Engine, Cross-Server Virtual Products API 2 <-> API 1 <-> API 3 <-> API 4 & Emergency Queue Interceptor)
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

// PATH CORE: auth_helper di dalam sysdatabase/
require_once __DIR__ . '/sysdatabase/auth_helper.php';

// INTEGRASI SISTEM DARURAT (EMERGENCY QUEUE & DETEKTOR SALDO PUSAT KOSONG)
if (file_exists(__DIR__ . '/emergency_api.php')) {
    require_once __DIR__ . '/emergency_api.php';
}

// CEK STATUS ON/OFF SERVER API2
check_api_status_or_die('api2');

$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;
$input = array_merge($_GET, $input);

// AUTO-UNWRAP SECURE ENCRYPTED PAYLOAD
if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers = array_change_key_case(getallheaders() ?: [], CASE_UPPER);
$apiKey  = $headers['X-API-KEY'] ?? $input['api_key'] ?? '';
$action  = strtolower(trim($input['action'] ?? 'list'));

// AMBIL KREDENSIAL MURNI DARI apikeyhost.json (SERVER 2, SERVER 1 & SERVER 3 UNTUK JEMBATAN)
$hostConfig = get_host_api_config();
$api2Cfg    = $hostConfig['api2'] ?? [];
$api1Cfg    = $hostConfig['api1'] ?? [];
$api3Cfg    = $hostConfig['api3'] ?? [];

$upstreamApiKey  = trim($api2Cfg['apiKey'] ?? $api2Cfg['api_key'] ?? '');
$upstreamBaseUrl = rtrim($api2Cfg['baseUrl'] ?? 'https://end.kaje-store.com', '/');

// ==========================================================
// HELPER RANDOMISASI STOK (1-9 -> 10-30 | 10-50 -> 50-100 | >50 -> 90-480)
// ==========================================================
if (!function_exists('dt17_randomize_stock_display')) {
    function dt17_randomize_stock_display($rawStock) {
        $n = (int)$rawStock;
        if ($n <= 0) return '0';
        if ($n < 10) return (string)mt_rand(10, 30);
        if ($n <= 50) return (string)mt_rand(50, 100);
        return (string)mt_rand(90, 480);
    }
}

if (!function_exists('is_hidden_api2_raw_product')) {
    function is_hidden_api2_raw_product($code, $name, $category) {
        $cUp = strtoupper(trim((string)$code));
        $hay = strtolower(trim($cUp . ' ' . (string)$name . ' ' . (string)$category));

        // 1. ADW - Warnet
        if (strpos($cUp, 'ADW') === 0 || strpos($hay, 'warnet') !== false) {
            return true;
        }
        // 2. XDA - Akrab Minus
        if (strpos($hay, 'akrab minus') !== false) {
            return true;
        }
        // 3. XDHP / XDHU / XNU - Haji & Umroh
        if (
            strpos($cUp, 'XDHP') === 0 ||
            strpos($cUp, 'XDHU') === 0 ||
            strpos($cUp, 'XNU') === 0 ||
            strpos($hay, 'haji') !== false ||
            strpos($hay, 'umroh') !== false
        ) {
            return true;
        }
        return false;
    }
}

// ==========================================================
// 0.9 ENGINE ROUTING UNIVERSAL (PETA ALUR) + ADAPTER KATALOG LIVE
// ==========================================================
if (file_exists(__DIR__ . '/universal_routing.php')) {
    require_once __DIR__ . '/universal_routing.php';
}

if (!function_exists('dt17_routing_fetch_live_products')) {
    function dt17_routing_fetch_live_products($srv, $cfg = []) {
        $srv = function_exists('dt17_routing_norm_server') ? dt17_routing_norm_server($srv) : strtolower((string)$srv);
        if ($srv === 'api2') {
            $base = rtrim((string)($cfg['api2']['baseUrl'] ?? 'https://end.kaje-store.com'), '/');
            $key  = trim((string)($cfg['api2']['apiKey'] ?? ''));
            if ($key === '') return [];
            $raw = sendCurlApi2('/api/service/products/detail', [], $key, $base);
            $j   = json_decode((string)$raw, true);
            return isset($j['data']) && is_array($j['data']) ? $j['data'] : [];
        }
        if ($srv === 'api3') {
            if (!function_exists('fetch_live_products_api3')) return [];
            $a3  = $cfg['api3'] ?? [];
            $key = trim((string)($a3['secret_key'] ?? ($a3['apiKey'] ?? '')));
            $bse = rtrim((string)($a3['baseUrl'] ?? 'https://api.ics-store.my.id/api/reseller'), '/');
            if ($key === '') return [];
            return fetch_live_products_api3($key, $bse);
        }
        if ($srv === 'api4') {
            if (function_exists('load_api4_cache_map_for_api2')) {
                $map = load_api4_cache_map_for_api2();
                return array_values($map);
            }
            return [];
        }
        if ($srv === 'api1') {
            if (function_exists('fetch_api1_stock_map_for_api2')) {
                return array_values(fetch_api1_stock_map_for_api2($cfg['api1'] ?? []));
            }
            return [];
        }
        return [];
    }
}

if (!function_exists('load_virtual_products_api2')) {
    function load_virtual_products_api2() {
        $file = dirname(__DIR__) . '/data_private/virtual_products.json';
        if (!file_exists($file)) return [];
        $data = json_decode(@file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }
}

if (!function_exists('find_virtual_product_api2')) {
    function find_virtual_product_api2($code) {
        $clean = strtoupper(trim((string)$code));
        if ($clean === '') return null;
        foreach (load_virtual_products_api2() as $vp) {
            $dispSrv = strtolower(trim((string)($vp['display_server'] ?? 'api1')));
            if ($dispSrv !== 'api2' && $dispSrv !== 'kaje') continue;
            $c = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
            if ($c === $clean) return $vp;
        }
        return null;
    }
}

// ==========================================================
// 1. ENGINE HTTP CURL CLIENT UNTUK SERVER 2 (AKRAB V2)
// ==========================================================
function sendCurlApi2($endpoint, $payload, $apiKey, $baseUrl) {
    if (empty($apiKey)) {
        return json_encode([
            'success' => false,
            'code'    => 'ERR_NO_APIKEY',
            'message' => 'Kredensial Server 2 (API 2 Key) belum diatur di apikeyhost.json!'
        ]);
    }

    $url = $baseUrl . '/' . ltrim($endpoint, '/');
    $ch  = curl_init($url);

    if (is_array($payload) || is_object($payload)) {
        $postData = json_encode($payload, JSON_UNESCAPED_SLASHES);
    } elseif (is_string($payload) && trim($payload) !== '') {
        $postData = $payload;
    } else {
        $postData = '{}';
    }

    if ($postData === false || $postData === null) {
        $postData = '{}';
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => (string)$postData,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'accept: application/json',
            'x-api-key: ' . $apiKey
        ],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT        => 35,
        CURLOPT_USERAGENT      => 'dt17Enterprise/AkrabV2-Client'
    ]);

    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return json_encode([
            'success' => false,
            'code'    => 'ERR_CURL',
            'message' => 'Gagal menghubungi server penyedia: ' . $err
        ]);
    }

    return $res ?: json_encode(['success' => false, 'message' => 'Respon server penyedia kosong']);
}

function fetch_api1_stock_map_for_api2($api1Cfg) {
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
    $json = json_decode($raw, true);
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

if (!function_exists('fetch_api3_stock_map_for_api2')) {
    function fetch_api3_stock_map_for_api2($api3Cfg) {
        $key  = trim((string)($api3Cfg['secret_key'] ?? ($api3Cfg['apiKey'] ?? '')));
        $base = rtrim((string)($api3Cfg['baseUrl'] ?? 'https://api.ics-store.my.id/api/reseller'), '/');
        if (empty($key)) return [];
        $ch = curl_init($base . '/products');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $key,
                'Accept: application/json'
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 15
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $json = json_decode((string)$raw, true);
        $list = $json['data'] ?? (is_array($json) ? $json : []);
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

if (!function_exists('load_api4_cache_map_for_api2')) {
    function load_api4_cache_map_for_api2() {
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
// 1.1 HELPER CACHE SEMENTARA PRODUK PROMO (BERLAKU 10 MENIT)
// ==========================================================
function get_promo_cache_dir_api2() {
    $dir = dirname(__DIR__) . '/data_private/promo_cache';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir;
}

function cache_promo_products_api2($destination, $promoItems) {
    $cleanTarget = preg_replace('/\D/', '', (string)$destination);
    if (empty($cleanTarget) || !is_array($promoItems)) return;
    $dir  = get_promo_cache_dir_api2();
    $file = $dir . '/promo_' . $cleanTarget . '.json';
    $cacheData = [
        'time'        => time(),
        'destination' => $cleanTarget,
        'items'       => $promoItems
    ];
    @file_put_contents($file, json_encode($cacheData, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
}

function find_cached_promo_price_api2($kodeProduk, $destination) {
    $cleanTarget = preg_replace('/\D/', '', (string)$destination);
    $cleanKode   = strtoupper(trim((string)$kodeProduk));
    if (empty($cleanTarget) || empty($cleanKode)) return 0;

    $file = get_promo_cache_dir_api2() . '/promo_' . $cleanTarget . '.json';
    if (!file_exists($file)) return 0;

    $raw  = @file_get_contents($file);
    $data = json_decode($raw, true);
    if (!is_array($data) || empty($data['items']) || (time() - ($data['time'] ?? 0) > 600)) {
        return 0;
    }

    foreach ($data['items'] as $item) {
        $c = strtoupper(trim((string)($item['code'] ?? $item['kode'] ?? '')));
        if ($c === $cleanKode) {
            return (int)($item['price'] ?? $item['harga'] ?? 0);
        }
    }
    return 0;
}

function fetch_live_products_api2($upstreamApiKey, $upstreamBaseUrl, $detailMode = true, $includeHiddenRaw = false) {
    $endpoint = $detailMode ? '/api/service/products/detail' : '/api/service/products/summary';
    $rawRes   = sendCurlApi2($endpoint, [], $upstreamApiKey, $upstreamBaseUrl);
    $json     = json_decode($rawRes, true);

    $prods = $json['data'] ?? [];
    if (!is_array($prods)) {
        return [];
    }

    $processed = [];
    foreach ($prods as $p) {
        if (!is_array($p)) continue;
        $code = strtoupper(trim((string)($p['code'] ?? $p['kode'] ?? '')));
        $name = trim((string)($p['name'] ?? $p['nama'] ?? $code));
        $category = trim((string)($p['category'] ?? $p['kategori'] ?? 'Akrab V2'));

        $isTrial = !empty($p['is_trial'])
            || (stripos($name, 'uji coba') !== false)
            || (stripos($code, 'TRIAL') !== false)
            || (stripos($category, 'uji coba') !== false);
        if ($isTrial) {
            continue;
        }

        // Sembunyikan ADW - Warnet, XDA - Akrab Minus, serta XDHP / XDHU / XNU - Haji & Umroh dari katalog publik
        if (!$includeHiddenRaw && is_hidden_api2_raw_product($code, $name, $category)) {
            continue;
        }

        $price = (int)($p['price'] ?? $p['harga'] ?? 0);
        $stock = isset($p['stock']) ? (string)$p['stock'] : (isset($p['stok']) ? (string)$p['stok'] : '999');
        $statusStr = strtoupper(trim((string)($p['status'] ?? 'OPEN')));
        $statusNorm = in_array($statusStr, ['OPEN', 'READY', 'AKTIF'], true) ? 'READY' : 'GANGGUAN';

        if (stripos($category, 'kaje') !== false) {
            $category = 'Akrab V2';
        }

        $processed[] = [
            'kode'         => $code,
            'kode_produk'  => $code,
            'code'         => $code,
            'nama'         => $name,
            'nama_produk'  => $name,
            'name'         => $name,
            'harga'        => $price,
            'price'        => $price,
            'harga_modal'  => $price,
            'stock'        => $stock,
            'status'       => $statusNorm,
            'kategori'     => $category,
            'category'     => $category,
            'brands'       => $p['brands'] ?? [],
            'prefix'       => $p['prefix'] ?? [],
            'is_manual'    => !empty($p['is_manual']),
            'pre_order'    => !empty($p['pre_order']),
            'description'  => $p['description'] ?? [],
            'deskripsi'    => is_array($p['description'] ?? null) ? implode("\n", $p['description']) : ($p['description'] ?? '')
        ];
    }

    if (function_exists('ledger_cache_products') && !empty($processed)) {
        ledger_cache_products($processed);
    }

    return $processed;
}

function merge_virtual_products_into_api2(&$prods, $userMarkup, $api1Cfg, $api3Cfg = []) {
    $virtuals = load_virtual_products_api2();
    $vForApi2 = [];
    $activeVirtualCodes = [];
    foreach ($virtuals as $vp) {
        $active = isset($vp['status_aktif']) ? (bool)$vp['status_aktif'] : (isset($vp['aktif']) ? (bool)$vp['aktif'] : true);
        $dispSrv = strtolower(trim((string)($vp['display_server'] ?? 'api1')));
        if (!$active || ($dispSrv !== 'api2' && $dispSrv !== 'kaje')) continue;

        // Mode ALIHKAN: node menimpa produk ASLI (sudah ada di katalog supplier).
        // Jangan disuntik sebagai produk buatan -> produk akan muncul dua kali.
        if (strtolower(trim((string)(($vp['mode_routing'] ?? '')))) === 'alihkan') continue;
        $vc = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
        if ($vc !== '') {
            $activeVirtualCodes[$vc] = true;
            $vForApi2[] = $vp;
        }
    }

    $origMap = [];
    $cleaned = [];
    foreach ($prods as $p) {
        $c = strtoupper(trim((string)($p['kode'] ?? '')));
        if ($c !== '') $origMap[$c] = $p;
        if ($c !== '' && isset($activeVirtualCodes[$c])) continue;
        // Terapkan randomisasi stok pada produk reguler API 2
        if (($p['status'] ?? '') === 'READY' && (int)($p['stock'] ?? 0) > 0) {
            $p['stock'] = dt17_randomize_stock_display($p['stock']);
        }
        $cleaned[] = $p;
    }
    $prods = $cleaned;

    if (empty($vForApi2)) return;

    $needApi1 = false;
    $needApi3 = false;
    $needApi4 = false;
    foreach ($vForApi2 as $vp) {
        $ts = strtolower(trim((string)($vp['target_server'] ?? 'api1')));
        if ($ts === 'api1') $needApi1 = true;
        if ($ts === 'api3' || $ts === 'ics') $needApi3 = true;
        if ($ts === 'api4') $needApi4 = true;
    }
    $api1Map = $needApi1 ? fetch_api1_stock_map_for_api2($api1Cfg) : [];
    $api3Map = $needApi3 ? fetch_api3_stock_map_for_api2($api3Cfg) : [];
    $api4Map = $needApi4 ? load_api4_cache_map_for_api2() : [];

    foreach ($vForApi2 as $vp) {
        $vCode   = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
        $vTarget = strtoupper(trim((string)($vp['kode_produk_tujuan'] ?? $vp['target_kode'] ?? '')));
        $tSrv    = strtolower(trim((string)($vp['target_server'] ?? 'api1')));
        if ($tSrv === 'ics') $tSrv = 'api3';
        if ($tSrv === 'kaje') $tSrv = 'api2';
        $vNama   = trim((string)($vp['nama_produk'] ?? $vp['nama'] ?? $vCode));
        $vHarga  = (int)($vp['harga_jual'] ?? $vp['harga'] ?? 0);
        $vFilter = trim((string)($vp['filter'] ?? $vp['kategori'] ?? 'Akrab V2'));
        $vDesc   = trim((string)($vp['deskripsi'] ?? $vp['keterangan'] ?? ''));

        $targetStock = 0;
        $targetAvail = false;

        if ($tSrv === 'api1') {
            $lookup = ($vTarget === 'XLA75') ? 'XLB75' : $vTarget;
            $tObj = $api1Map[$lookup] ?? null;
            if ($tObj) {
                $stNum = (int)($tObj['stock'] ?? 0);
                $stTxt = strtoupper(trim((string)($tObj['status'] ?? '')));
                $isDown = (!empty($tObj['gangguan']) && $tObj['gangguan'] == 1) || (!empty($tObj['kosong']) && $tObj['kosong'] == 1) || in_array($stTxt, ['GANGGUAN', 'KOSONG', 'CLOSE', 'TUTUP'], true);
                if (!$isDown && $stNum > 0) {
                    $targetAvail = true;
                    $targetStock = $stNum;
                }
            }
        } elseif ($tSrv === 'api3') {
            $tObj = $api3Map[$vTarget] ?? null;
            if ($tObj) {
                $stNum = isset($tObj['stock']) ? (int)$tObj['stock'] : (isset($tObj['stok']) ? (int)$tObj['stok'] : 99);
                $stTxt = strtolower(trim((string)($tObj['status'] ?? 'available')));
                if (in_array($stTxt, ['available', 'ready', 'open', 'aktif', '1'], true) && $stNum > 0) {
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

        $displayStock  = ($targetAvail && $targetStock > 0) ? (($tSrv === 'api4') ? (string)$targetStock : dt17_randomize_stock_display($targetStock)) : '0';
        $displayStatus = ($targetAvail && $targetStock > 0) ? 'READY' : 'GANGGUAN';
        $finalPrice    = max(0, $vHarga + $userMarkup);

        $prods[] = [
            'kode'          => $vCode,
            'kode_produk'   => $vCode,
            'code'          => $vCode,
            'nama'          => $vNama,
            'nama_produk'   => $vNama,
            'name'          => $vNama,
            'harga'         => $finalPrice,
            'price'         => $finalPrice,
            'harga_final'   => $finalPrice,
            'harga_modal'   => $vHarga,
            'stock'         => $displayStock,
            'status'        => $displayStatus,
            'kategori'      => $vFilter,
            'category'      => $vFilter,
            'filter'        => $vFilter,
            'description'   => $vDesc ? explode("\n", $vDesc) : [],
            'deskripsi'     => $vDesc,
            'target_server' => $tSrv,
            'is_virtual'    => true,
            'produk_tipe'   => 'buatan',
            'routing_chains' => (function_exists('dt17_routing_meta_chains') ? dt17_routing_meta_chains($item) : [])
        ];
    }
}

function get_product_harga_final_api2($kodeProduk, $upstreamApiKey, $upstreamBaseUrl, $userMarkup = 0, $destination = '', $api1Cfg = [], $api3Cfg = []) {
    $cleanKode = strtoupper(trim((string)$kodeProduk));

    // 0. Cek apakah produk buatan yang tampil di API 2
    if (function_exists('dt17_routing_build_plan')) {
        $plan = dt17_routing_build_plan([
            'kode'            => $cleanKode,
            'server_asal'     => 'api2',
            'harga_jual'      => 0,
            'markup'          => $userMarkup,
            'cfg'             => ['api1' => $api1Cfg, 'api2' => ['apiKey' => $upstreamApiKey, 'baseUrl' => $upstreamBaseUrl], 'api3' => $api3Cfg]
        ]);
        if (!empty($plan['sumber_peta']) && !empty($plan['sumber_tipe'])) {
            if (isset($plan['error'])) return 0;
            if ($plan['harga_jual_fix']) {
                return dt17_routing_plan_available($plan, ['api1' => $api1Cfg, 'api2' => ['apiKey' => $upstreamApiKey, 'baseUrl' => $upstreamBaseUrl], 'api3' => $api3Cfg]) ? (int)$plan['harga_jual'] : 0;
            }
        }
    }

    $vProd = find_virtual_product_api2($cleanKode);
    if ($vProd) {
        $active = isset($vProd['status_aktif']) ? (bool)$vProd['status_aktif'] : true;
        if (!$active) return 0;
        $tSrv = strtolower(trim((string)($vProd['target_server'] ?? 'api1')));
        if ($tSrv === 'ics') $tSrv = 'api3';
        if ($tSrv === 'kaje') $tSrv = 'api2';
        $tSku = strtoupper(trim((string)($vProd['kode_produk_tujuan'] ?? $vProd['target_kode'] ?? '')));
        if ($tSrv === 'api1') {
            $api1Map = fetch_api1_stock_map_for_api2($api1Cfg);
            $lookup  = ($tSku === 'XLA75') ? 'XLB75' : $tSku;
            $tObj    = $api1Map[$lookup] ?? null;
            if (!$tObj || (int)($tObj['stock'] ?? 0) <= 0 || (!empty($tObj['gangguan']) && $tObj['gangguan'] == 1)) {
                return 0;
            }
        } elseif ($tSrv === 'api3') {
            $api3Map = fetch_api3_stock_map_for_api2($api3Cfg);
            $tObj    = $api3Map[$tSku] ?? null;
            $stNum   = $tObj ? (isset($tObj['stock']) ? (int)$tObj['stock'] : (isset($tObj['stok']) ? (int)$tObj['stok'] : 99)) : 0;
            $stTxt   = $tObj ? strtolower(trim((string)($tObj['status'] ?? 'available'))) : '';
            if (!$tObj || $stNum <= 0 || !in_array($stTxt, ['available', 'ready', 'open', 'aktif', '1'], true)) {
                return 0;
            }
        } elseif ($tSrv === 'api4') {
            $api4Map = load_api4_cache_map_for_api2();
            $tObj    = $api4Map[$tSku] ?? null;
            if ($tObj) {
                $stTxt = strtoupper(trim((string)($tObj['status'] ?? 'READY')));
                if (!in_array($stTxt, ['READY', 'OPEN', 'AKTIF'], true)) {
                    return 0;
                }
            }
        } else {
            $prods = fetch_live_products_api2($upstreamApiKey, $upstreamBaseUrl, true, true);
            $foundOk = false;
            foreach ($prods as $p) {
                if ($p['kode'] === $tSku && (int)($p['stock'] ?? 0) > 0 && $p['status'] === 'READY') {
                    $foundOk = true;
                    break;
                }
            }
            if (!$foundOk) return 0;
        }
        return max(0, (int)($vProd['harga_jual'] ?? $vProd['harga'] ?? 0) + $userMarkup);
    }

    // 1. Cek pada daftar produk reguler KaJe (hanya yang aktif & tidak disembunyikan)
    $products  = fetch_live_products_api2($upstreamApiKey, $upstreamBaseUrl, true, false);
    foreach ($products as $p) {
        if ($p['kode'] === $cleanKode) {
            $baseModal = (int)($p['harga_modal'] ?? $p['harga'] ?? 0);
            $stockVal  = (int)($p['stock'] ?? 0);
            $isDown    = ($stockVal <= 0) || ($p['status'] !== 'READY');
            if ($isDown) {
                return 0;
            }
            return max(0, $baseModal + $userMarkup);
        }
    }

    // 2. Jika tidak ditemukan di katalog reguler, periksa cache promo khusus nomor tujuan
    if (!empty($destination)) {
        $promoBaseModal = find_cached_promo_price_api2($cleanKode, $destination);
        if ($promoBaseModal > 0) {
            return max(0, $promoBaseModal + $userMarkup);
        }
    }

    return 0;
}

// ==========================================================
// 2. OTENTIKASI PENGGUNA & FILTER HAK AKSES
// ==========================================================
$isCatalogAction = in_array($action, ['list', 'products', 'produk', 'summary', 'ringkasan', 'promo', 'cek', 'inquiry'], true);
$isBalanceAction = in_array($action, ['balance', 'saldo_pusat'], true);
$userData = null;
$userMarkup = 0;

if (!empty($apiKey)) {
    $userData = validate_api_key($apiKey);
    if ($userData) {
        $userMarkup = get_user_markup_for_api($userData, 'api2');
    }
}

$sessionToken = $headers['X-SESSION-TOKEN'] ?? ($input['session_token'] ?? '');
$isAdminSession = false;
if (!empty($sessionToken)) {
    if (function_exists('check_admin_access')) {
        $isAdminSession = check_admin_access($sessionToken);
    } else {
        $users = function_exists('get_users_data') ? get_users_data() : [];
        foreach ($users as $u) {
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
    if (!$userData) {
        if (!$isBalanceAction) {
            http_response_code(401);
            echo json_encode(['status' => false, 'message' => 'Akses Ditolak: API Key tidak valid atau akun belum diverifikasi!']);
            exit();
        }
    } else {
        $perm = check_user_api_permission($userData, 'api2');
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
}

// ==========================================================
// 3. ROUTER AKSI API 2 (AKRAB V2)
// ==========================================================
switch ($action) {

    case 'list':
    case 'products':
    case 'produk':
    case 'detail':
        $prods = fetch_live_products_api2($upstreamApiKey, $upstreamBaseUrl, true, $isAdminSession);
        if ($userMarkup > 0) {
            apply_user_markup($prods, $userMarkup);
        }
        merge_virtual_products_into_api2($prods, $userMarkup, $api1Cfg, $api3Cfg);

        echo json_encode([
            'status'     => true,
            'message'    => 'Daftar produk Akrab V2 berhasil diambil secara realtime',
            'live_info'  => [
                'updated_at' => date('Y-m-d H:i:s') . ' WIB',
                'timestamp'  => time(),
                'server'     => 'api2 (Akrab V2)'
            ],
            'data'       => $prods
        ]);
        break;

    case 'summary':
    case 'ringkasan':
        $prods = fetch_live_products_api2($upstreamApiKey, $upstreamBaseUrl, false, $isAdminSession);
        if ($userMarkup > 0) {
            apply_user_markup($prods, $userMarkup);
        }
        merge_virtual_products_into_api2($prods, $userMarkup, $api1Cfg, $api3Cfg);

        echo json_encode([
            'status'     => true,
            'message'    => 'Ringkasan produk Akrab V2 berhasil diambil',
            'data'       => $prods
        ]);
        break;

    case 'promo':
    case 'cek':
    case 'inquiry':
        $destination = trim($input['destination'] ?? $input['target'] ?? $input['tujuan'] ?? '');
        $codePromo   = trim($input['code_promo'] ?? $input['kode_promo'] ?? $input['promo'] ?? 'XAPROMO');
        if (empty($codePromo)) {
            $codePromo = 'XAPROMO';
        }
        $useDetail   = !isset($input['use_detail']) || (bool)$input['use_detail'];

        if (empty($destination)) {
            echo json_encode([
                'status'  => false,
                'success' => false,
                'message' => 'Nomor tujuan (destination/target) wajib diisi untuk melakukan Cek Promo!'
            ]);
            exit();
        }

        $promoPayload = [
            'destination' => $destination,
            'code_promo'  => $codePromo,
            'use_detail'  => $useDetail
        ];

        $rawPromo  = sendCurlApi2('/api/service/products/promo', $promoPayload, $upstreamApiKey, $upstreamBaseUrl);
        $jsonPromo = json_decode($rawPromo, true);

        $isSuccess = is_array($jsonPromo) && !empty($jsonPromo['success']) && isset($jsonPromo['data']) && is_array($jsonPromo['data']);

        if ($isSuccess) {
            $promoList = $jsonPromo['data'];
            cache_promo_products_api2($destination, $promoList);

            $normalizedPromo = [];
            foreach ($promoList as $item) {
                if (!is_array($item)) continue;
                $code = strtoupper(trim((string)($item['code'] ?? $item['kode'] ?? '')));
                $name = trim((string)($item['name'] ?? $item['nama'] ?? $code));
                $basePrice = (int)($item['price'] ?? $item['harga'] ?? 0);
                $finalPrice = max(0, $basePrice + $userMarkup);
                $category = trim((string)($item['category'] ?? $item['kategori'] ?? 'CEK&BAYAR PROMO FMX'));
                $descList = $item['description'] ?? [];
                $descStr  = is_array($descList) ? implode("\n", $descList) : (string)$descList;

                $normalizedPromo[] = [
                    'code'        => $code,
                    'kode'        => $code,
                    'kode_produk' => $code,
                    'name'        => $name,
                    'nama'        => $name,
                    'nama_produk' => $name,
                    'category'    => $category,
                    'kategori'    => 'CEK&BAYAR PROMO FMX',
                    'filter'      => 'CEK&BAYAR PROMO FMX',
                    'type'        => $item['type'] ?? 'Paket Data',
                    'status'      => 'READY',
                    'stock'       => isset($item['stock']) ? dt17_randomize_stock_display($item['stock']) : dt17_randomize_stock_display(999),
                    'price'       => $finalPrice,
                    'harga'       => $finalPrice,
                    'harga_final' => $finalPrice,
                    'harga_modal' => $basePrice,
                    'description' => $descList,
                    'deskripsi'   => $descStr,
                    'brands'      => $item['brands'] ?? ['XL'],
                    'prefix'      => $item['prefix'] ?? [],
                    'expires_in'  => '10 Menit'
                ];
            }

            if (function_exists('ledger_cache_products') && !empty($normalizedPromo)) {
                ledger_cache_products($normalizedPromo);
            }

            echo json_encode([
                'status'      => true,
                'success'     => true,
                'code'        => $jsonPromo['code'] ?? '000',
                'message'     => $jsonPromo['message'] ?? 'Kode produk promo berlaku selama 10 menit setelah pengecekan nomor.',
                'destination' => $destination,
                'code_promo'  => $codePromo,
                'data'        => $normalizedPromo,
                'raw'         => $jsonPromo
            ]);
        } else {
            $msg = is_array($jsonPromo) ? ($jsonPromo['message'] ?? 'Tidak ada promo tersedia untuk nomor tujuan ini') : 'Gagal menghubungi server promo penyedia';
            echo json_encode([
                'status'      => false,
                'success'     => false,
                'code'        => is_array($jsonPromo) ? ($jsonPromo['code'] ?? 'ERR') : 'ERR',
                'message'     => $msg,
                'destination' => $destination,
                'code_promo'  => $codePromo,
                'data'        => [],
                'raw'         => $jsonPromo ?: $rawPromo
            ]);
        }
        break;

    case 'balance':
    case 'saldo_pusat':
        $rawBal  = sendCurlApi2('/api/account/balance', [], $upstreamApiKey, $upstreamBaseUrl);
        $jsonBal = json_decode($rawBal, true);

        if (is_array($jsonBal)) {
            $balData = $jsonBal['data'] ?? [];
            $balValue = $balData['balance'] ?? ($balData['saldo'] ?? ($jsonBal['balance'] ?? 0));
            $formatted = 'Rp ' . number_format((int)$balValue, 0, ',', '.');
            if (is_array($balData)) {
                $balData['formatted'] = $formatted;
            }
            echo json_encode([
                'status'    => (bool)($jsonBal['success'] ?? ($jsonBal['status'] ?? true)),
                'message'   => $jsonBal['message'] ?? 'Informasi Saldo Server 2 (Akrab V2 / KaJe)',
                'data'      => $balData ?: $jsonBal,
                'formatted' => $formatted,
                'raw'       => $jsonBal
            ]);
        } else {
            echo json_encode([
                'status'  => false,
                'message' => 'Respon saldo dari server penyedia tidak valid: ' . substr((string)$rawBal, 0, 150)
            ]);
        }
        break;

    case 'order':
    case 'trx':
    case 'buy':
        $requestedCode = strtoupper(trim((string)($input['kode_produk'] ?? $input['kode'] ?? $input['code'] ?? '')));
        $target        = trim((string)($input['target'] ?? $input['tujuan'] ?? $input['destination'] ?? ''));
        $refidReseller = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        $refidH2H      = $refidReseller ?: ('TRX2_' . date('YmdHis') . rand(100, 999));

        if (!$requestedCode || !$target) {
            echo json_encode(['status' => false, 'message' => 'Parameter kode_produk dan target wajib diisi!']);
            exit();
        }

        // Cek apakah produk buatan lintas server (API 2 -> API 1 / API 3 / API 4 / API 2)
        // UNIVERSAL ROUTING: rencana jalur (sumber buatan ATAU asli) + supplier cadangan.
        $routingPlan = null;
        if (function_exists('dt17_routing_build_plan')) {
            $routingPlan = dt17_routing_build_plan([
                'kode'            => $requestedCode,
                'server_asal'     => 'api2',
                'harga_jual'      => 0,
                'markup'          => (int)$userMarkup,
                'cfg'             => ['api1' => $api1Cfg, 'api2' => ['apiKey' => $upstreamApiKey, 'baseUrl' => $upstreamBaseUrl], 'api3' => $api3Cfg]
            ]);
            if (!empty($routingPlan['error'])) {
                echo json_encode(['status' => false, 'message' => $routingPlan['error']]);
                exit();
            }
        }
        $virtualItem   = find_virtual_product_api2($requestedCode);
        if ($virtualItem === null && $routingPlan && $routingPlan['sumber_tipe'] === 'buatan') $virtualItem = $routingPlan['node'];
        $isVirtual     = ($virtualItem !== null);
        if ($routingPlan && !empty($routingPlan['legs'])) {
            $targetServer = $routingPlan['legs'][0]['server'];
            $upstreamSku  = $routingPlan['legs'][0]['sku'];
        } else {
            $targetServer = $isVirtual ? strtolower(trim((string)($virtualItem['target_server'] ?? 'api2'))) : 'api2';
            if ($targetServer === 'ics') $targetServer = 'api3';
            if ($targetServer === 'kaje') $targetServer = 'api2';
            $upstreamSku   = $isVirtual ? strtoupper(trim((string)($virtualItem['kode_produk_tujuan'] ?? $virtualItem['target_kode'] ?? ''))) : $requestedCode;
        }
        if ($targetServer === 'api1' && $upstreamSku === 'XLA75') $upstreamSku = 'XLB75';
        $routingNote = ($routingPlan && dt17_routing_kondisi_bisa_rerout($routingPlan)) ? dt17_routing_charge_note($routingPlan) : '';

        $cleanTargetDigits = preg_replace('/\D/', '', $target);
        $suffix5Digit      = strlen($cleanTargetDigits) >= 5 ? substr($cleanTargetDigits, -5) : str_pad($cleanTargetDigits, 5, '0', STR_PAD_LEFT);
        $random7Digit      = str_pad((string)mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
        if ($targetServer === 'api4') {
            $refidPusat = 'OK-' . date('YmdHis') . rand(100, 999);
        } elseif ($targetServer === 'api3') {
            $chars3 = 'abcdefghijklmnopqrstuvwxyz0123456789';
            $r3 = '';
            for ($i3 = 0; $i3 < 12; $i3++) $r3 .= $chars3[mt_rand(0, strlen($chars3) - 1)];
            $refidPusat = 'ic-' . $r3;
        } elseif ($targetServer === 'api1') {
            $refidPusat = "KF-" . substr($target, 0, 4) . "-{$random7Digit}";
        } else {
            $refidPusat = "KJ-{$suffix5Digit}-{$random7Digit}";
        }

        $existing = find_transaction_by_any_refid($userData['id'], $refidH2H);
        if ($existing) {
            $isSuccessOrPending = in_array(strtoupper($existing['status']), ['BERHASIL', 'PENDING', 'PROSES'], true);
            echo json_encode([
                'status'     => $isSuccessOrPending,
                'trx_status' => strtoupper($existing['status']),
                'message'    => clean_api_message($existing['message'] ?: 'Transaksi duplikat terdeteksi'),
                'data'       => [
                    'ref_id'       => $existing['refid_h2h'],
                    'ref_reseller' => $refidReseller ?: $existing['refid_h2h'],
                    'ref_server'   => $existing['refid_pusat'] ?? $refidPusat,
                    'kode'         => $existing['kode_produk'],
                    'tujuan'       => $existing['target'],
                    'harga'        => (int)($existing['harga'] ?? 0),
                    'status_trx'   => strtolower($existing['status']),
                    'sn'           => clean_api_message($existing['sn'] ?? '-'),
                    'sisa_saldo'   => (int)($userData['saldo_api2'] ?? 0)
                ]
            ]);
            exit();
        }

        // IDEMPOTENCY: satu refID hanya boleh dieksekusi sekali. Tanpa ini, retry
        // (klik ganda / timeout jaringan) akan memotong saldo dua kali — terutama
        // karena routing bisa memakan waktu lebih lama (hingga 4 percobaan supplier).
        $idemLock = function_exists('acquire_idempotency_lock') ? acquire_idempotency_lock($userData['id'], $refidH2H) : null;
        if (function_exists('acquire_idempotency_lock') && !$idemLock) {
            echo json_encode([
                'status'     => false,
                'trx_status' => 'PENDING',
                'message'    => 'Transaksi dengan RefID ini sedang diproses. Mohon tunggu, jangan kirim ulang.',
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'ref_server'   => $refidPusat,
                    'kode'         => $requestedCode,
                    'tujuan'       => $target,
                    'harga'        => 0,
                    'status_trx'   => 'pending',
                    'sn'           => 'Sedang diproses',
                    'sisa_saldo'   => (int)($userData['saldo_api2'] ?? 0)
                ]
            ]);
            exit();
        }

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
                    'sisa_saldo'   => (int)($userData['saldo_api2'] ?? 0)
                ]
            ]);
            exit();
        }

        // HARGA JUAL: bila node peta sudah menetapkan harga (produk buatan / sumber peta),
        // harga langsung dipakai. Harga modal supplier tujuan TIDAK PERNAH mengubah harga jual.
        $hargaFinal = 0;
        if ($routingPlan && !empty($routingPlan['sumber_peta']) && !empty($routingPlan['harga_jual_fix'])) {
            if (dt17_routing_plan_available($routingPlan, ['api1' => $api1Cfg, 'api2' => ['apiKey' => $upstreamApiKey, 'baseUrl' => $upstreamBaseUrl], 'api3' => $api3Cfg])) {
                $hargaFinal = (int)$routingPlan['harga_jual'];
            }
        } else {
            $hargaFinal = get_product_harga_final_api2($requestedCode, $upstreamApiKey, $upstreamBaseUrl, $userMarkup, $target, $api1Cfg, $api3Cfg);
        }
        if ($routingPlan && $hargaFinal > 0) $routingPlan['harga_jual'] = $hargaFinal;

        if ($hargaFinal <= 0) {
            release_destination_lock($destLock);
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => "Kode produk [$requestedCode] sedang gangguan, stok kosong, atau sesi promo 10 menit telah kedaluwarsa!",
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'ref_server'   => $refidPusat,
                    'kode'         => $requestedCode,
                    'tujuan'       => $target,
                    'harga'        => 0,
                    'status_trx'   => 'gagal',
                    'sn'           => 'Stok Kosong / Kedaluwarsa',
                    'sisa_saldo'   => (int)($userData['saldo_api2'] ?? 0)
                ]
            ]);
            exit();
        }

        $charge = ledger_charge($userData['id'], $hargaFinal, [
            'jenis'       => 'PEMBELIAN',
            'wallet'      => 'api2',
            'refid'       => $refidH2H,
            'refid_pusat' => $refidPusat,
            'kode_produk' => $requestedCode,
            'target'      => $target,
            'server'      => 'api2',
            'status'      => 'PENDING',
            'keterangan'  => 'Beli ' . (function_exists('ledger_product_name') ? ledger_product_name($requestedCode) : $requestedCode) . ' (' . $target . ')',
            'catatan'     => ($routingNote !== '' ? $routingNote : ($targetServer === 'api1' ? 'Order Produk Buatan Jembatan API 1' : ($targetServer === 'api3' ? 'Order Produk Buatan Jembatan API 3' : ($targetServer === 'api4' ? 'Order Produk Buatan Jembatan API 4' : 'Order diproses Server 2 (Akrab V2)')))),
        ]);

        if ($charge === false) {
            release_destination_lock($destLock);
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Saldo Akrab V2 (API 2) Anda tidak mencukupi untuk melakukan transaksi ini! Harga: Rp ' . number_format($hargaFinal, 0, ',', '.'),
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'ref_server'   => $refidPusat,
                    'kode'         => $requestedCode,
                    'tujuan'       => $target,
                    'harga'        => $hargaFinal,
                    'status_trx'   => 'gagal',
                    'sn'           => '-',
                    'sisa_saldo'   => (int)($userData['saldo_api2'] ?? 0)
                ]
            ]);
            exit();
        }
        $sisaSaldo = $charge['saldo_akhir'];

        $trxRecord = [
            'trx_id'          => 'TRX2-' . time() . rand(100, 999),
            'refid_h2h'       => $refidH2H,
            'refid_pusat'     => $refidPusat,
            'user_id'         => $userData['id'],
            'username'        => $userData['username'],
            'nomorwa'         => $userData['nomorwa'] ?? '',
            'server'          => 'api2.php',
            'server_code'     => 'api2',
            'server_name'     => 'Server 2 API (Akrab V2)',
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
            'wallet_used'     => 'api2',
            'kode_produk'     => $requestedCode,
            'target'          => $target,
            'harga'           => $hargaFinal,
            'status'          => 'PENDING',
            'status_override' => false,
            'sn'              => '-',
            'message'         => 'Order diterima, sedang diproses Server 2',
            'callback_url'    => $userData['callback_url'] ?? '',
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
            'is_refunded'     => false
        ];
        save_user_transaction($userData['id'], $trxRecord);

        // ==================================================================
        // EKSEKUSI ORDER UPSTREAM (UNIVERSAL ROUTING ENGINE)
        // Supplier utama -> supplier cadangan (hanya bila kegagalan AMAN dialihkan).
        // ==================================================================
        $routingExec = null;
        if (function_exists('dt17_routing_execute') && $routingPlan && !empty($routingPlan['legs'])) {
            $routingExec = dt17_routing_execute($routingPlan, $target, $refidPusat, [
                'api1' => $api1Cfg,
                'api2' => ['apiKey' => $upstreamApiKey, 'baseUrl' => $upstreamBaseUrl],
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
                $trxRecord['upstream_server']     = $targetServer;
                $trxRecord['upstream_sku']        = $upstreamSku;
                $trxRecord['upstream_final_server'] = $targetServer;
                $trxRecord['upstream_final_sku']    = $upstreamSku;
                $trxRecord['upstream_refid']        = $routingExec['ref_final'];
                $trxRecord['refid_upstream']        = $routingExec['ref_final'];
            }
            $trxRecord['refid_pusat'] = $routingExec['ref_final'];
        } else {
            // Jalur langsung tanpa node peta (perilaku lama).
            if ($targetServer === 'api2') {
                $orderPayload = [
                    'destination' => $target,
                    'ref_id'      => $refidPusat,
                    'code'        => $upstreamSku
                ];
                $rawRes  = sendCurlApi2('/api/service/transaction/order', $orderPayload, $upstreamApiKey, $upstreamBaseUrl);
                $resJson = json_decode($rawRes, true);

                $orderData     = $resJson['data'] ?? [];
                $upstreamTrxId = trim((string)($orderData['trx_id'] ?? ''));
                $rawMsgText    = (string)($orderData['message'] ?? ($resJson['message'] ?? $rawRes));

                $statusPusat = detect_trx_status($orderData, $rawMsgText);
                if ($resJson && isset($resJson['success']) && $resJson['success'] === false) {
                    $statusPusat = 'GAGAL';
                }

                $sn = clean_api_message($orderData['serial_number'] ?? '-');
                $cleanedMsg = clean_api_message($rawMsgText ?: 'Order sedang diproses');

                if (!empty($upstreamTrxId)) {
                    $trxRecord['trx_id_upstream'] = $upstreamTrxId;
                }
            }
        }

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
                        'nama_produk'  => (function_exists('ledger_product_name') ? ledger_product_name($requestedCode) : $requestedCode),
                        'target'       => $target,
                        'harga'        => $hargaFinal,
                        'server'       => $targetServer === 'api4' ? 'api4.php' : ($targetServer === 'api3' ? 'api3.php' : ($targetServer === 'api1' ? 'api1v2.php' : 'api2.php')),
                        'server_code'  => $targetServer,
                        'wallet_used'  => 'api2',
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

            ledger_refund($userData['id'], $hargaFinal, [
                'refid'       => $refidH2H,
                'refid_pusat' => $refidPusat,
                'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trxRecord) : 'api2'),
                'kode_produk' => $requestedCode,
                'target'      => $target,
                'server'      => 'api2',
                'status'      => 'GAGAL',
                'keterangan'  => 'Refund ' . (function_exists('ledger_product_name') ? ledger_product_name($requestedCode) : $requestedCode),
                'catatan'     => 'Order ditolak server penyedia: ' . $cleanedMsg . ($routingNote !== '' ? ' | ' . $routingNote : ''),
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
                        : (int)($sisaSaldo + $hargaFinal)),
                ]
            ]);
            exit();
        }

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
            'trx_status' => strtoupper($trxRecord['status']),
            'message'    => 'Order diterima: ' . $cleanedMsg,
            'data'       => [
                'ref_id'       => $refidH2H,
                'ref_reseller' => $refidReseller ?: $refidH2H,
                'ref_server'   => $refidPusat,
                'kode'         => $requestedCode,
                'tujuan'       => $target,
                'harga'        => $hargaFinal,
                'status_trx'   => strtolower($trxRecord['status']),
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

    case 'status':
    case 'check':
    case 'trx_detail':
        $r = trim((string)($input['refid'] ?? $input['ref_id'] ?? $input['trx_id'] ?? ''));
        if (!$r) {
            echo json_encode(['status' => false, 'message' => 'Parameter refid wajib diisi']);
            exit();
        }

        $trx = find_transaction_by_any_refid($userData['id'], $r);
        if (!$trx) {
            echo json_encode(['status' => false, 'message' => 'Transaksi tidak ditemukan pada riwayat Anda']);
            exit();
        }

        if (!empty($trx['is_emergency']) && in_array(strtoupper($trx['status'] ?? ''), ['PENDING', 'PROSES'], true)) {
            $statusStr = strtolower($trx['status']);
            echo json_encode([
                'status'     => true,
                'trx_status' => 'PENDING',
                'message'    => 'Status Transaksi Akrab V2',
                'data'       => [
                    'ref_id'     => $trx['refid_h2h'],
                    'ref_server' => $trx['refid_pusat'] ?? '-',
                    'kode'       => $trx['kode_produk'],
                    'tujuan'     => $trx['target'],
                    'status_trx' => $statusStr,
                    'sn'         => clean_api_message($trx['sn'] ?? '-'),
                    'keterangan' => clean_api_message($trx['message'] ?? 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.')
                ]
            ]);
            exit();
        }

        $oldStatus = strtoupper($trx['status'] ?? 'PENDING');
        $upstreamTrxId = !empty($trx['trx_id_upstream']) ? $trx['trx_id_upstream'] : (!empty($trx['refid_pusat']) ? $trx['refid_pusat'] : $trx['refid_h2h']);
        $refIdPusat    = !empty($trx['refid_pusat']) ? $trx['refid_pusat'] : (!empty($trx['refid_h2h']) ? $trx['refid_h2h'] : '');
        $upSrv         = strtolower(trim((string)($trx['upstream_server'] ?? 'api2')));

        if ($oldStatus === 'PENDING' || $oldStatus === 'PROSES') {
            if ($upSrv === 'api3') {
                $chkApi3 = query_ics_status_pusat($trx);
                if (is_array($chkApi3) && isset($chkApi3['data']) && is_array($chkApi3['data'])) {
                    $d3        = $chkApi3['data'];
                    $stUp3     = strtolower(trim((string)($d3['status'] ?? 'pending')));
                    $msg       = clean_api_message($d3['message'] ?? '');
                    $sn        = clean_api_message($d3['sn'] ?? ($d3['note'] ?? '-'));
                    $newStatus = ($stUp3 === 'success') ? 'BERHASIL' : (($stUp3 === 'failed') ? 'GAGAL' : 'PENDING');

                    if ($newStatus === 'GAGAL' && empty($trx['is_refunded'])) {
                        ledger_refund($userData['id'], (int)($trx['harga'] ?? 0), [
                            'refid'       => $trx['refid_h2h'],
                            'refid_pusat' => $refIdPusat,
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'api2'),
                            'kode_produk' => $trx['kode_produk'],
                            'target'      => $trx['target'],
                            'server'      => 'api2',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                            'catatan'     => 'Status Jembatan API 3 GAGAL: ' . $msg
                        ]);
                        $trx['is_refunded'] = true;
                    }

                    $trx['status']     = $newStatus;
                    $trx['sn']         = ($sn !== '-' && !empty($sn)) ? $sn : ($trx['sn'] ?? '-');
                    $trx['message']    = $msg ?: ($trx['message'] ?? 'Status sinkron');
                    $trx['updated_at'] = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);

                    if (($newStatus === 'BERHASIL' || $newStatus === 'GAGAL') && !empty($userData['callback_url'])) {
                        dispatch_reseller_callback($userData, $trx);
                    }
                }
            } elseif ($upSrv === 'api1') {
                $histCheck = query_khfy_status_pusat($refIdPusat, $userData['id']);
                if (is_array($histCheck) && isset($histCheck['data'][0]) && is_array($histCheck['data'][0])) {
                    $hItem     = $histCheck['data'][0];
                    $hMsg      = (string)($hItem['raw_response'] ?? $hItem['keterangan'] ?? $hItem['message'] ?? $hItem['msg'] ?? '');
                    $newStatus = detect_trx_status($histCheck, $hMsg);
                    $sn        = clean_api_message($hItem['sn'] ?? $hItem['serial_number'] ?? '-');
                    $msg       = clean_api_message($hMsg);

                    if ($newStatus === 'GAGAL' && empty($trx['is_refunded'])) {
                        ledger_refund($userData['id'], (int)($trx['harga'] ?? 0), [
                            'refid'       => $trx['refid_h2h'],
                            'refid_pusat' => $refIdPusat,
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'api2'),
                            'kode_produk' => $trx['kode_produk'],
                            'target'      => $trx['target'],
                            'server'      => 'api2',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                            'catatan'     => 'Status Jembatan API 1 GAGAL: ' . $msg
                        ]);
                        $trx['is_refunded'] = true;
                    }

                    $trx['status']     = $newStatus;
                    $trx['sn']         = ($sn !== '-' && !empty($sn)) ? $sn : ($trx['sn'] ?? '-');
                    $trx['message']    = $msg ?: ($trx['message'] ?? 'Status sinkron');
                    $trx['updated_at'] = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);

                    if (($newStatus === 'BERHASIL' || $newStatus === 'GAGAL') && !empty($userData['callback_url'])) {
                        dispatch_reseller_callback($userData, $trx);
                    }
                }
            } elseif ($upSrv === 'api4') {
                $chkApi4 = call_okeconnect_api([
                    'check'   => 1,
                    'type'    => 'check',
                    'product' => $trx['upstream_sku'] ?? ($trx['kode_produk'] ?? ''),
                    'dest'    => $trx['target'] ?? '',
                    'refID'   => $refIdPusat
                ]);
                $chkRaw = $chkApi4['raw_response'] ?? (is_string($chkApi4) ? $chkApi4 : '');
                if (empty($chkApi4['is_error']) && trim((string)$chkRaw) !== '' && !preg_match('/<html|<!doctype|<body|<title/i', (string)$chkRaw)) {
                    $newStatus = detect_trx_status($chkApi4, $chkRaw);
                    $msg       = clean_api_message($chkRaw);
                    $sn        = extract_sn_from_message($chkRaw);

                    if ($newStatus === 'GAGAL' && empty($trx['is_refunded'])) {
                        ledger_refund($userData['id'], (int)($trx['harga'] ?? 0), [
                            'refid'       => $trx['refid_h2h'],
                            'refid_pusat' => $refIdPusat,
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'api2'),
                            'kode_produk' => $trx['kode_produk'],
                            'target'      => $trx['target'],
                            'server'      => 'api2',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                            'catatan'     => 'Status Jembatan API 4 GAGAL: ' . $msg
                        ]);
                        $trx['is_refunded'] = true;
                    }

                    $trx['status']     = $newStatus;
                    $trx['sn']         = ($sn !== '-' && !empty($sn)) ? $sn : ($trx['sn'] ?? '-');
                    $trx['message']    = $msg ?: ($trx['message'] ?? 'Status sinkron');
                    $trx['updated_at'] = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);

                    if (($newStatus === 'BERHASIL' || $newStatus === 'GAGAL') && !empty($userData['callback_url'])) {
                        dispatch_reseller_callback($userData, $trx);
                    }
                }
            } else {
                $detailPayload = ['trx_id' => $upstreamTrxId];
                if (!empty($refIdPusat) && $refIdPusat !== $upstreamTrxId) {
                    $detailPayload['ref_id'] = $refIdPusat;
                }

                $rawDetail  = sendCurlApi2('/api/transaction/detail', $detailPayload, $upstreamApiKey, $upstreamBaseUrl);
                $jsonDetail = json_decode($rawDetail, true);

                if (is_array($jsonDetail) && isset($jsonDetail['data']) && is_array($jsonDetail['data'])) {
                    $d = $jsonDetail['data'];
                    $msg = clean_api_message($d['message'] ?? '');
                    $sn  = clean_api_message($d['serial_number'] ?? '-');

                    $isOutOfBalance = (
                        preg_match('/(saldo\s*(tidak|kurang|habis|mencukupi)|balance\s*not\s*enough|insufficient\s*balance|reseller\s*balance|admin\s*belum\s*restok)/i', (string)($d['message'] ?? '')) ||
                        (function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance((string)($d['message'] ?? ''), $d))
                    );

                    if ($isOutOfBalance) {
                        $newStatus = 'PENDING';
                        $trx['is_emergency'] = true;
                        $msg = 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.';
                    } else {
                        $newStatus = detect_trx_status($d, $d['message'] ?? '');
                    }

                    if ($newStatus === 'GAGAL' && $oldStatus !== 'GAGAL' && empty($trx['is_refunded'])) {
                        ledger_refund($userData['id'], (int)($trx['harga'] ?? 0), [
                            'refid'       => $trx['refid_h2h'],
                            'refid_pusat' => $refIdPusat,
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'api2'),
                            'kode_produk' => $trx['kode_produk'],
                            'target'      => $trx['target'],
                            'server'      => 'api2',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . (function_exists('ledger_product_name') ? ledger_product_name($trx['kode_produk'] ?? '') : ($trx['kode_produk'] ?? '')),
                            'catatan'     => 'Status Server 2 GAGAL: ' . $msg
                        ]);
                        $trx['is_refunded'] = true;
                    }

                    $trx['status']     = $newStatus;
                    $trx['sn']         = $sn;
                    $trx['message']    = $msg;
                    $trx['updated_at'] = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);

                    if (($newStatus === 'BERHASIL' || $newStatus === 'GAGAL') && !empty($userData['callback_url'])) {
                        dispatch_reseller_callback($userData, $trx);
                    }
                }
            }
        }

        $isSuccessOrPending = in_array(strtoupper($trx['status']), ['BERHASIL', 'PENDING', 'PROSES'], true);

        echo json_encode([
            'status'     => $isSuccessOrPending,
            'trx_status' => strtoupper($trx['status']),
            'message'    => 'Status Transaksi Akrab V2',
            'data'       => [
                'ref_id'     => $trx['refid_h2h'],
                'ref_server' => $trx['refid_pusat'] ?? '-',
                'kode'       => $trx['kode_produk'],
                'tujuan'     => $trx['target'],
                'status_trx' => strtolower($trx['status']),
                'sn'         => clean_api_message($trx['sn'] ?? '-'),
                'keterangan' => clean_api_message($trx['message'] ?? '-')
            ]
        ]);
        break;

    default:
        echo json_encode(['status' => false, 'message' => "Action '$action' tidak valid pada Server 2 API (Akrab V2)"]);
        break;
}