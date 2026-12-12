<?php
// api/api1v2.php - Gateway Server 1 v2 (Akrab Enterprise - Dedicated Upstream Switch Engine, Real-Time Virtual Product Stock Sync, Cross-Server Virtual Products API 1 <-> API 2 <-> API 3 <-> API 4, Timeout-Safe Pending Guard, Anti-Double-Refund & Emergency Queue Interceptor)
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

// ENGINE ROUTING UNIVERSAL (PETA ALUR) untuk checkout API 1
if (file_exists(__DIR__ . '/universal_routing.php')) {
    require_once __DIR__ . '/universal_routing.php';
}
if (!function_exists('dt17_routing_fetch_live_products')) {
    function dt17_routing_fetch_live_products($srv, $cfg = []) {
        $srv = function_exists('dt17_routing_norm_server') ? dt17_routing_norm_server($srv) : strtolower((string)$srv);
        if ($srv === 'api1') {
            if (!function_exists('fetch_api1_stock_map_for_api1')) return [];
            return array_values(fetch_api1_stock_map_for_api1($cfg['api1'] ?? []));
        }
        if ($srv === 'api2') {
            if (!function_exists('fetch_api2_stock_map_for_api1')) return [];
            return array_values(fetch_api2_stock_map_for_api1($cfg['api2'] ?? []));
        }
        if ($srv === 'api3') {
            if (!function_exists('fetch_api3_stock_map_for_api1')) return [];
            return array_values(fetch_api3_stock_map_for_api1($cfg['api3'] ?? []));
        }
        if ($srv === 'api4') {
            if (function_exists('load_api4_cache_map_for_api1')) return array_values(load_api4_cache_map_for_api1());
            return [];
        }
        return [];
    }
}

// Eksekutor leg API 1 yang menghormati mode DEDICATED (kredensial user) vs ENTERPRISE (pool admin).
if (!function_exists('dt17_routing_execute_leg_api1v2')) {
    function dt17_routing_execute_leg_api1v2($leg, $target, $refid, $cfg = [], $ctx = []) {
        $res = ['server' => 'api1', 'sku' => strtoupper((string)($leg['sku'] ?? '')), 'ok' => false, 'pending' => false,
                'safe_fail' => false, 'status' => 'GAGAL', 'sn' => '-', 'message' => '', 'raw' => '',
                'ref' => (string)$refid, 'http_code' => 0, 'no_response' => false];
        $useDedicated = !empty($ctx['is_private_route']);
        if ($useDedicated) {
            $payload = [
                'req'          => 'topup',
                'kodereseller' => (string)($ctx['kodereseller'] ?? ''),
                'produk'       => $res['sku'],
                'msisdn'       => $target,
                'reffid'       => $refid,
                'time'         => date('His'),
                'pin'          => (string)($ctx['pin'] ?? ''),
                'password'     => (string)($ctx['password'] ?? ''),
            ];
            $curlRes = sendCurlApi1v2Detailed((string)($ctx['baseUrlNew'] ?? ''), $payload, 35);
            $res['raw']       = (string)($curlRes['body'] ?? '');
            $res['http_code'] = (int)($curlRes['http_code'] ?? 0);
            $json = json_decode($res['raw'], true);
            $isHtml = (!is_array($json) && preg_match('/<html|<!doctype|<body|<title/i', $res['raw']));
            if (!empty($curlRes['is_transport_error']) || $isHtml || trim($res['raw']) === '') {
                $res['no_response'] = true;
                $res['message'] = 'Gagal / ambigu menghubungi Server 1 Dedicated';
                return $res;
            }
            $msgText = is_array($json) ? ($json['body_respon'] ?? ($json['message'] ?? ($json['msg'] ?? ''))) : $res['raw'];
            $res['status']  = detect_trx_status($json, $msgText);
            $res['sn']      = clean_api_message($json['sn'] ?? ($json['serial_number'] ?? '-'));
            $res['message'] = clean_api_message($msgText ?: 'Order sedang diproses');
        } else {
            $flatCfg = isset($cfg['api1']) && is_array($cfg['api1']) ? $cfg['api1'] : $cfg;
            $res = dt17_routing_execute_leg($leg, $target, $refid, ['api1' => $flatCfg], $ctx['kode'] ?? '');
        }
        $res['ok'] = ($res['status'] === 'BERHASIL');
        $res['pending'] = ($res['status'] === 'PENDING');
        $res['safe_fail'] = dt17_routing_failure_is_safe(
            $res['status'],
            $res['raw'] !== '' ? $res['raw'] : $res['message'],
            (int)$res['http_code'],
            !empty($res['no_response'])
        );
        return $res;
    }
}

// INTEGRASI SISTEM DARURAT (EMERGENCY QUEUE & DETEKTOR SALDO PUSAT KOSONG)
if (file_exists(__DIR__ . '/emergency_api.php')) {
    require_once __DIR__ . '/emergency_api.php';
}

// CEK STATUS ON/OFF SERVER API1
check_api_status_or_die('api1');

$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;
$input   = array_merge($_GET, $input);

// AUTO-UNWRAP SECURE ENCRYPTED PAYLOAD
if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers = array_change_key_case(getallheaders() ?: [], CASE_UPPER);
$apiKey  = $headers['X-API-KEY'] ?? $input['api_key'] ?? '';
$action  = strtolower(trim((string)($input['action'] ?? 'list')));

// ==========================================================
// 1. OTENTIKASI AWAL PENGGUNA & PENENTUAN KREDENSIAL UPSTREAM
// ==========================================================
$isCatalogAction = in_array($action, ['list', 'products', 'produk'], true);
$userData = null;
$userMarkup = 0;

if (!empty($apiKey)) {
    $userData = validate_api_key($apiKey);
    if ($userData) {
        $userMarkup = get_user_markup_for_api($userData, 'api1');
    }
}

$hostConfig = get_host_api_config();
$api2Cfg    = $hostConfig['api2'] ?? [];
$api3Cfg    = $hostConfig['api3'] ?? [];

// RESOLVER KREDENSIAL UPSTREAM (DEDICATED PRIVATE VS CENTRAL POOL)
$api1Cfg = function_exists('get_user_api1_config') ? get_user_api1_config($userData) : [];
if (empty($api1Cfg)) {
    $api1Cfg = $hostConfig['api1'] ?? [];
}

$isPrivateRoute = !empty($api1Cfg['is_private']);

// NORMALISASI MARKUP DEDICATED: Selalu 0 jika bertransaksi di jalur privat sendiri
if ($isPrivateRoute) {
    $userMarkup = 0;
}

$kodereseller   = $api1Cfg['kodereseller'] ?? '';
$pin            = $api1Cfg['pin'] ?? '';
$password       = $api1Cfg['password'] ?? '';
$baseUrlNew     = $api1Cfg['baseUrlNew'] ?? 'http://213.163.206.110:3333/api';
$apiKeyOld      = $api1Cfg['apiKeyOld'] ?? '';
$apiKeyStatus   = $api1Cfg['apiKeyStatus'] ?? ($api1Cfg['apiKeyOld'] ?? '');
$baseUrlOld     = $api1Cfg['baseUrlOld'] ?? 'https://panel.khfy-store.com/api_v2';
$hiddenProducts = is_array($api1Cfg['hiddenProducts'] ?? null) ? array_map(function ($x) {
    return strtoupper(trim((string)$x));
}, $api1Cfg['hiddenProducts']) : [];

// ==========================================================
// HELPER RANDOMISASI STOK (HANYA JIKA STOK ASLI > 0)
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

// ==========================================================
// HELPER EVALUASI KETERSEDIAAN PRODUK ASLI API 1
// ==========================================================
if (!function_exists('dt17_eval_api1_item_availability')) {
    function dt17_eval_api1_item_availability($item) {
        if (!is_array($item)) {
            return ['available' => false, 'stock' => 0];
        }
        $stNum  = (int)($item['stock'] ?? $item['stok'] ?? 0);
        $stText = strtoupper(trim((string)($item['status'] ?? '')));
        $isDown = (isset($item['gangguan']) && ($item['gangguan'] == 1 || $item['gangguan'] === '1' || $item['gangguan'] === true))
               || (isset($item['kosong']) && ($item['kosong'] == 1 || $item['kosong'] === '1' || $item['kosong'] === true))
               || in_array($stText, ['GANGGUAN', 'KOSONG', 'CLOSE', 'TUTUP', 'OFF', 'NONAKTIF', 'HABIS'], true);

        if ($isDown || $stNum <= 0) {
            return ['available' => false, 'stock' => 0];
        }
        return ['available' => true, 'stock' => $stNum];
    }
}

// ==========================================================
// 2. ENGINE VIRTUAL PRODUCT & STORAGE HELPER
// ==========================================================
if (!function_exists('get_virtual_products_db_file')) {
    function get_virtual_products_db_file() {
        $dir = dirname(__DIR__) . '/data_private';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        return $dir . '/virtual_products.json';
    }
}

if (!function_exists('load_virtual_products_api1')) {
    function load_virtual_products_api1() {
        $file = get_virtual_products_db_file();
        if (!file_exists($file)) return [];
        $data = json_decode(@file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }
}

if (!function_exists('find_virtual_product_api1')) {
    function find_virtual_product_api1($code) {
        $clean = strtoupper(trim((string)$code));
        if ($clean === '') return null;
        $list = load_virtual_products_api1();
        foreach ($list as $vp) {
            $dispSrv = strtolower(trim((string)($vp['display_server'] ?? 'api1')));
            if ($dispSrv !== '' && $dispSrv !== 'api1') continue;
            $c = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
            if ($c === $clean) {
                return $vp;
            }
        }
        return null;
    }
}

if (!function_exists('get_protected_virtual_targets_api1v2')) {
    function get_protected_virtual_targets_api1v2() {
        $virtuals = load_virtual_products_api1();
        $targets  = [];
        foreach ($virtuals as $vp) {
            $srv = strtolower(trim((string)($vp['target_server'] ?? 'api1')));
            if ($srv === 'api1') {
                $t = strtoupper(trim((string)($vp['kode_produk_tujuan'] ?? $vp['target_kode'] ?? '')));
                if ($t !== '') {
                    $targets[] = $t;
                    if ($t === 'XLA75') $targets[] = 'XLB75';
                    if ($t === 'XLB75') $targets[] = 'XLA75';
                }
            }
        }
        return array_values(array_unique($targets));
    }
}

if (!function_exists('fetch_api2_stock_map_for_api1')) {
    function fetch_api2_stock_map_for_api1($api2Cfg) {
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

if (!function_exists('fetch_api3_stock_map_for_api1')) {
    function fetch_api3_stock_map_for_api1($api3Cfg) {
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

if (!function_exists('load_api4_cache_map_for_api1')) {
    function load_api4_cache_map_for_api1() {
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
// 3. ENGINE FETCH LIVE UPSTREAM & SINKRONISASI SALDO KHFY
// ==========================================================
if (!function_exists('sendCurlApi1v2Detailed')) {
    function sendCurlApi1v2Detailed($url, $payload = null, $timeout = 35) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => (int)$timeout
        ]);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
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
            'ok'                 => ($res !== false && $curlErrNo === 0),
            'body'               => $bodyStr,
            'http_code'          => $httpCode,
            'curl_errno'         => (int)$curlErrNo,
            'curl_error'         => (string)$curlErr,
            'is_timeout'         => $isTimeout,
            'is_transport_error' => $isTransport
        ];
    }
}

if (!function_exists('sendCurlApi1v2')) {
    function sendCurlApi1v2($url, $payload = null) {
        $res = sendCurlApi1v2Detailed($url, $payload, 30);
        return ($res['ok'] && $res['body'] !== '')
            ? $res['body']
            : json_encode(['status' => false, 'message' => 'Connection Error']);
    }
}

if (!function_exists('sync_dedicated_khfy_balance')) {
    function sync_dedicated_khfy_balance($userData, $api1Cfg, $rawMsgText = '') {
        $userDir = $userData['_user_dir'] ?? (function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userData['id']) : null);
        if (!$userDir || !is_dir($userDir)) return (int)($userData['saldo_akrab'] ?? $userData['saldo'] ?? 0);

        $saldoNumeric = null;

        if (!empty($rawMsgText) && preg_match('/(?:Sisa\s*Saldo|Saldo)\s*[:=]?\s*Rp\.?\s*([0-9.,]+)/i', $rawMsgText, $m)) {
            $saldoNumeric = (int)str_replace([',', '.'], '', rtrim(trim($m[1]), ','));
        }

        if ($saldoNumeric === null) {
            $code = trim((string)($api1Cfg['kodereseller'] ?? ''));
            $pin  = trim((string)($api1Cfg['pin'] ?? ''));
            $pass = trim((string)($api1Cfg['password'] ?? ''));

            if (!empty($code) && !empty($pin) && !empty($pass)) {
                $ch = curl_init('https://panel.khfy-store.com/api_v2/login');
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => http_build_query(['member_id' => $code, 'password' => $pass, 'pin' => $pin]),
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => 0,
                    CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                    CURLOPT_ENCODING       => '',
                    CURLOPT_TIMEOUT        => 8,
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
                $provMsg = (string)($json['provider']['msg'] ?? '');
                if (preg_match('/Saldo\s+Rp\.?\s*([0-9.,]+)/i', $provMsg, $m2)) {
                    $saldoNumeric = (int)str_replace([',', '.'], '', rtrim(trim($m2[1]), ','));
                }
            }
        }

        if ($saldoNumeric !== null && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
            $uObj = read_user_from_dir($userDir);
            if ($uObj && is_array($uObj)) {
                $uObj['saldo_akrab'] = $saldoNumeric;
                $accType = strtolower((string)($uObj['account_type'] ?? 'agen_akrab'));
                if (!in_array($accType, ['api2', 'kaje', 'api3', 'ics', 'ppob', 'api4'], true)) {
                    $uObj['saldo'] = $saldoNumeric;
                }
                write_user_to_dir($userDir, $uObj);
                return $saldoNumeric;
            }
        }

        return (int)($userData['saldo_akrab'] ?? $userData['saldo'] ?? 0);
    }
}

if (!function_exists('fetch_live_products_api1v2')) {
    function fetch_live_products_api1v2($baseUrlOld, $apiKeyOld, $hiddenProducts) {
        if (empty($baseUrlOld) || empty($apiKeyOld)) {
            return [];
        }

        $rawRes   = sendCurlApi1v2("$baseUrlOld/list_product?api_key=$apiKeyOld");
        $json     = json_decode($rawRes, true);
        $products = $json['data'] ?? (is_array($json) ? $json : []);

        if (!is_array($products)) {
            return [];
        }

        // Ambil produk valid (simpan juga yang tersembunyi untuk kebutuhan lookup produk buatan)
        $validProducts = [];
        foreach ($products as $p) {
            if (!is_array($p)) continue;
            $validProducts[] = $p;
        }

        if (function_exists('inject_stock_to_products')) {
            inject_stock_to_products($validProducts);
        }
        if (function_exists('ledger_cache_products')) {
            ledger_cache_products($validProducts);
        }

        return $validProducts;
    }
}

if (!function_exists('merge_virtual_products_into_api1v2')) {
    function merge_virtual_products_into_api1v2(&$productsList, $userMarkup = 0, $api2Cfg = [], $hiddenProducts = [], $api3Cfg = []) {
        $virtuals         = load_virtual_products_api1();
        $protectedTargets = get_protected_virtual_targets_api1v2();

        // 1. Peta produk asli SEBELUM pembersihan & randomisasi agar stok & status asli 100% akurat
        $origMap = [];
        foreach ($productsList as $p) {
            if (!is_array($p)) continue;
            $c = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? $p['product_code'] ?? '')));
            if ($c !== '') {
                $origMap[$c] = $p;
            }
        }

        // Kumpulkan daftar kode produk buatan aktif khusus tampilan API 1
        $vForApi1 = [];
        $activeVirtualCodes = [];
        if (is_array($virtuals)) {
            foreach ($virtuals as $vp) {
                $active  = isset($vp['status_aktif']) ? (bool)$vp['status_aktif'] : (isset($vp['aktif']) ? (bool)$vp['aktif'] : true);
                $dispSrv = strtolower(trim((string)($vp['display_server'] ?? 'api1')));
                if (!$active || ($dispSrv !== '' && $dispSrv !== 'api1')) continue;

                // Mode ALIHKAN: node menimpa produk ASLI (sudah ada di katalog supplier).
                // Jangan disuntik sebagai produk buatan -> produk akan muncul dua kali.
                if (strtolower(trim((string)(($vp['mode_routing'] ?? '')))) === 'alihkan') continue;
                $vc = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
                if ($vc !== '') {
                    $activeVirtualCodes[$vc] = true;
                    $vForApi1[] = $vp;
                }
            }
        }

        // Jangan biarkan produk asli yang dijadikan sumber produk virtual ikut tersembunyi
        $effectiveHidden = array_diff($hiddenProducts, $protectedTargets);

        // 2. Filter produk asli publik: hilangkan hiddenProducts non-target, XDA, FMX, alias XLB75 -> XLA75 & randomisasi stok asli
        $cleanedList = [];
        foreach ($productsList as $p) {
            if (!is_array($p)) continue;
            $c    = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? $p['product_code'] ?? '')));
            $prov = strtoupper(trim((string)($p['kode_provider'] ?? '')));

            if ($c !== '' && in_array($c, $effectiveHidden, true)) {
                continue;
            }
            if (strpos($c, 'XDA') === 0 || $prov === 'KUBERV2') {
                continue;
            }
            if (strpos($c, 'FMX') === 0 || $prov === 'FMAX') {
                continue;
            }
            if ($c === 'XLB75') {
                $p['kode_produk'] = 'XLA75';
                if (isset($p['kode'])) $p['kode'] = 'XLA75';
                $c = 'XLA75';
            }
            // Hanya sembunyikan produk asli jika kode produk buatan dibuat IDENTIK dengan kode asli (override langsung)
            if ($c !== '' && isset($activeVirtualCodes[$c])) {
                continue;
            }

            $evalOrig = dt17_eval_api1_item_availability($p);
            if (!$evalOrig['available'] || $evalOrig['stock'] <= 0) {
                $p['stock']    = '0';
                $p['status']   = 'GANGGUAN';
                $p['kosong']   = 1;
                $p['gangguan'] = 1;
            } else {
                $p['stock']    = dt17_randomize_stock_display($evalOrig['stock']);
                $p['status']   = 'READY';
                $p['kosong']   = 0;
                $p['gangguan'] = 0;
            }

            $cleanedList[] = $p;
        }
        $productsList = $cleanedList;

        if (empty($vForApi1)) return;

        // Cek kebutuhan map API 2, API 3 dan API 4
        $needApi2 = false;
        $needApi3 = false;
        $needApi4 = false;
        foreach ($vForApi1 as $vp) {
            $ts = strtolower(trim((string)($vp['target_server'] ?? 'api1')));
            if ($ts === 'api2' || $ts === 'kaje') $needApi2 = true;
            if ($ts === 'api3' || $ts === 'ics') $needApi3 = true;
            if ($ts === 'api4') $needApi4 = true;
        }
        $api2Map = $needApi2 ? fetch_api2_stock_map_for_api1($api2Cfg) : [];
        $api3Map = $needApi3 ? fetch_api3_stock_map_for_api1($api3Cfg) : [];
        $api4Map = $needApi4 ? load_api4_cache_map_for_api1() : [];

        foreach ($vForApi1 as $vp) {
            $vCode   = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
            $vTarget = strtoupper(trim((string)($vp['kode_produk_tujuan'] ?? $vp['target_kode'] ?? '')));
            $tSrv    = strtolower(trim((string)($vp['target_server'] ?? 'api1')));
            if ($tSrv === 'ics') $tSrv = 'api3';
            if ($tSrv === 'kaje') $tSrv = 'api2';
            $vNama   = trim((string)($vp['nama_produk'] ?? $vp['nama'] ?? $vCode));
            $vHarga  = (int)($vp['harga_jual'] ?? $vp['harga'] ?? 0);
            $vFilter = trim((string)($vp['filter'] ?? $vp['kategori'] ?? 'Supe (KDA)'));
            $vDesc   = trim((string)($vp['deskripsi'] ?? $vp['keterangan'] ?? ''));

            $targetStock     = 0;
            $targetAvailable = false;

            if ($tSrv === 'api2') {
                $tObj = $api2Map[$vTarget] ?? null;
                if ($tObj) {
                    $stNum = (int)($tObj['stock'] ?? $tObj['stok'] ?? 0);
                    $stTxt = strtoupper(trim((string)($tObj['status'] ?? 'OPEN')));
                    if (in_array($stTxt, ['OPEN', 'READY', 'AKTIF'], true) && $stNum > 0) {
                        $targetAvailable = true;
                        $targetStock     = $stNum;
                    }
                }
            } elseif ($tSrv === 'api3') {
                $tObj = $api3Map[$vTarget] ?? null;
                if ($tObj) {
                    $stNum = isset($tObj['stock']) ? (int)$tObj['stock'] : (isset($tObj['stok']) ? (int)$tObj['stok'] : 99);
                    $stTxt = strtolower(trim((string)($tObj['status'] ?? 'available')));
                    if (in_array($stTxt, ['available', 'ready', 'open', 'aktif', '1'], true) && $stNum > 0) {
                        $targetAvailable = true;
                        $targetStock     = $stNum;
                    }
                }
            } elseif ($tSrv === 'api4') {
                $tObj = $api4Map[$vTarget] ?? null;
                if ($tObj) {
                    $stTxt = strtoupper(trim((string)($tObj['status'] ?? 'READY')));
                    if (in_array($stTxt, ['READY', 'OPEN', 'AKTIF'], true)) {
                        $targetAvailable = true;
                        $targetStock     = (int)($tObj['stock'] ?? 99);
                        if ($targetStock <= 0) $targetStock = 99;
                    }
                }
            } else {
                // Target API 1 (KHFY): cek langsung pada $origMap tanpa fallback stok palsu!
                $lookup    = ($vTarget === 'XLA75') ? 'XLB75' : $vTarget;
                $targetObj = $origMap[$lookup] ?? ($origMap[$vTarget] ?? null);
                if ($targetObj) {
                    $eval = dt17_eval_api1_item_availability($targetObj);
                    $targetAvailable = $eval['available'];
                    $targetStock     = $eval['stock'];
                } else {
                    // Jika tidak ada di daftar produk live KHFY -> stok kosong / gangguan
                    $targetAvailable = false;
                    $targetStock     = 0;
                }
            }

            if (!$targetAvailable || $targetStock <= 0) {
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

            $finalVirtualPrice = max(0, $vHarga + $userMarkup);

            $productsList[] = [
                'kode'                => $vCode,
                'kode_produk'         => $vCode,
                'nama'                => $vNama,
                'nama_produk'         => $vNama,
                'keterangan'          => $vDesc,
                'deskripsi'           => $vDesc,
                'harga'               => $finalVirtualPrice,
                'harga_final'         => $finalVirtualPrice,
                'harga_modal'         => $vHarga,
                'filter'              => $vFilter,
                'kategori'            => $vFilter,
                'status'              => $displayStatus,
                'stock'               => $displayStock,
                'kosong'              => $kosongFlag,
                'gangguan'            => $gangguanFlag,
                'target_server'       => $tSrv,
                'is_virtual'          => true,
                'produk_tipe'         => 'buatan',
                'routing_chains'      => (function_exists('dt17_routing_meta_chains') ? dt17_routing_meta_chains($item) : [])
            ];
        }
    }
}

if (!function_exists('get_product_harga_final_api1v2')) {
    function get_product_harga_final_api1v2($kodeProduk, $baseUrlOld, $apiKeyOld, $userMarkup, $api2Cfg = [], $api3Cfg = []) {
        global $hiddenProducts;

        $cleanKode        = strtoupper(trim((string)$kodeProduk));
        $protectedTargets = get_protected_virtual_targets_api1v2();
        $effectiveHidden  = array_diff($hiddenProducts, $protectedTargets);

        if (in_array($cleanKode, $effectiveHidden, true)) {
            return 0;
        }

        // 1. Cek Apakah Merupakan Produk Buatan (tampil di API 1)
        $vProd = find_virtual_product_api1($cleanKode);
        if ($vProd) {
            $active = isset($vProd['status_aktif']) ? (bool)$vProd['status_aktif'] : true;
            if (!$active) return 0;

            $tSrv      = strtolower(trim((string)($vProd['target_server'] ?? 'api1')));
            if ($tSrv === 'ics') $tSrv = 'api3';
            if ($tSrv === 'kaje') $tSrv = 'api2';
            $targetSku = strtoupper(trim((string)($vProd['kode_produk_tujuan'] ?? $vProd['target_kode'] ?? '')));

            if ($tSrv === 'api2') {
                $api2Map = fetch_api2_stock_map_for_api1($api2Cfg);
                $tObj    = $api2Map[$targetSku] ?? null;
                $stNum   = $tObj ? (int)($tObj['stock'] ?? $tObj['stok'] ?? 0) : 0;
                $stTxt   = $tObj ? strtoupper(trim((string)($tObj['status'] ?? 'OPEN'))) : '';
                if (!$tObj || $stNum <= 0 || !in_array($stTxt, ['OPEN', 'READY', 'AKTIF'], true)) {
                    return 0;
                }
            } elseif ($tSrv === 'api3') {
                $api3Map = fetch_api3_stock_map_for_api1($api3Cfg);
                $tObj    = $api3Map[$targetSku] ?? null;
                $stNum   = $tObj ? (isset($tObj['stock']) ? (int)$tObj['stock'] : (isset($tObj['stok']) ? (int)$tObj['stok'] : 99)) : 0;
                $stTxt   = $tObj ? strtolower(trim((string)($tObj['status'] ?? 'available'))) : '';
                if (!$tObj || $stNum <= 0 || !in_array($stTxt, ['available', 'ready', 'open', 'aktif', '1'], true)) {
                    return 0;
                }
            } elseif ($tSrv === 'api4') {
                $api4Map = load_api4_cache_map_for_api1();
                $tObj    = $api4Map[$targetSku] ?? null;
                if ($tObj) {
                    $stTxt = strtoupper(trim((string)($tObj['status'] ?? 'READY')));
                    if (!in_array($stTxt, ['READY', 'OPEN', 'AKTIF'], true)) {
                        return 0;
                    }
                }
            } else {
                $lookupSku   = ($targetSku === 'XLA75') ? 'XLB75' : $targetSku;
                $rawList     = fetch_live_products_api1v2($baseUrlOld, $apiKeyOld, $hiddenProducts);
                $targetFound = false;
                foreach ($rawList as $rp) {
                    $rc = strtoupper(trim((string)($rp['kode'] ?? $rp['kode_produk'] ?? $rp['code'] ?? $rp['product_code'] ?? '')));
                    if ($rc === $lookupSku || $rc === $targetSku) {
                        $eval = dt17_eval_api1_item_availability($rp);
                        if ($eval['available'] && $eval['stock'] > 0) {
                            $targetFound = true;
                        }
                        break;
                    }
                }
                if (!$targetFound) {
                    return 0;
                }
            }

            $baseVirtual = (int)($vProd['harga_jual'] ?? $vProd['harga'] ?? 0);
            return max(0, $baseVirtual + $userMarkup);
        }

        // 2. Produk Asli Server 1 (Alias XLA75 -> XLB75)
        $lookupKode = ($cleanKode === 'XLA75') ? 'XLB75' : $cleanKode;
        $products   = fetch_live_products_api1v2($baseUrlOld, $apiKeyOld, $hiddenProducts);
        if (is_array($products)) {
            foreach ($products as $p) {
                if (!is_array($p)) continue;
                $c = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? $p['product_code'] ?? '')));
                if ($c === $lookupKode) {
                    $base = (int)($p['harga_modal'] ?? $p['harga'] ?? $p['price'] ?? $p['modal'] ?? 0);
                    if ($base > 0) return ($base + $userMarkup);
                    if (isset($p['harga_final']) && (int)$p['harga_final'] > 0) return (int)$p['harga_final'] + $userMarkup;
                }
            }
        }
        return 0;
    }
}

// ==========================================================
// 4. OTENTIKASI KETAT & PERMISSION GATEKEEPER
// ==========================================================
if (!$isCatalogAction) {
    if (!$userData || !is_user_verified_by_admin($userData)) {
        http_response_code(401);
        echo json_encode([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => 'Akses Ditolak: API Key tidak valid atau akun belum diverifikasi Admin!'
        ]);
        exit();
    }

    $perm = check_user_api_permission($userData, 'api1');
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
// 5. ROUTER AKSI SERVER 1 (V2 DEDICATED UPSTREAM)
// ==========================================================
switch ($action) {
    case 'list':
    case 'products':
    case 'produk':
        $products = fetch_live_products_api1v2($baseUrlOld, $apiKeyOld, $hiddenProducts);
        $outputProducts = $products;
        if ($userMarkup > 0) {
            apply_user_markup($outputProducts, $userMarkup);
        }

        // Suntikkan produk buatan + validasi stok riil 100% sinkron
        merge_virtual_products_into_api1v2($outputProducts, $userMarkup, $api2Cfg, $hiddenProducts, $api3Cfg);

        echo json_encode([
            'status'     => true,
            'message'    => 'Daftar produk Server 1 berhasil dimuat',
            'live_info'  => [
                'updated_at'   => date('Y-m-d H:i:s') . ' WIB',
                'timestamp'    => time(),
                'server'       => $isPrivateRoute ? 'Server 1 Dedicated Route' : 'Server 1 Enterprise Route',
                'is_dedicated' => $isPrivateRoute
            ],
            'data'       => $outputProducts
        ]);
        break;

    case 'order':
    case 'trx':
        $requestedCode = strtoupper(trim((string)($input['kode_produk'] ?? $input['kode'] ?? $input['produk'] ?? '')));
        $t             = trim((string)($input['target'] ?? $input['tujuan'] ?? ''));

        $refidReseller = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        $refidH2H      = $refidReseller ?: ('TRX1_' . date('YmdHis') . rand(100, 999));

        if (!$requestedCode || !$t) {
            echo json_encode(['status' => false, 'message' => 'Parameter kode_produk dan target wajib diisi!']);
            exit();
        }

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

        // Evaluasi Produk Buatan (mendukung lintas server API 1 / API 2 / API 3 / API 4) vs Produk Asli (Alias XLA75 -> XLB75)
        // UNIVERSAL ROUTING: rencana jalur + supplier cadangan. Produk asli & buatan sama-sama boleh menjadi sumber.
        $routingPlan = null;
        if (function_exists('dt17_routing_build_plan')) {
            $routingPlan = dt17_routing_build_plan([
                'kode'            => $requestedCode,
                'server_asal'     => 'api1',
                'harga_jual'      => 0,
                'markup'          => (int)$userMarkup,
                'src_harga_modal' => ($requestedCode === 'XLA75' ? 0 : (int)(function_exists('ledger_product_price') ? ledger_product_price($requestedCode) : 0)),
                'cfg'             => ['api1' => $api1Cfg, 'api2' => $api2Cfg, 'api3' => $api3Cfg]
            ]);
            if (!empty($routingPlan['error'])) {
                if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
                echo json_encode(['status' => false, 'message' => $routingPlan['error']]);
                exit();
            }
        }
        $virtualItem  = find_virtual_product_api1($requestedCode);
        if ($virtualItem === null && $routingPlan && $routingPlan['sumber_tipe'] === 'buatan') $virtualItem = $routingPlan['node'];
        $isVirtual    = ($virtualItem !== null);
        if ($routingPlan && !empty($routingPlan['legs'])) {
            $targetServer = $routingPlan['legs'][0]['server'];
            $upstreamSku  = $routingPlan['legs'][0]['sku'];
        } else {
            $targetServer = $isVirtual ? strtolower(trim((string)($virtualItem['target_server'] ?? 'api1'))) : 'api1';
            if ($targetServer === 'ics') $targetServer = 'api3';
            if ($targetServer === 'kaje') $targetServer = 'api2';
            $upstreamSku  = $isVirtual
                ? strtoupper(trim((string)($virtualItem['kode_produk_tujuan'] ?? $virtualItem['target_kode'] ?? '')))
                : ($requestedCode === 'XLA75' ? 'XLB75' : $requestedCode);
        }
        if ($targetServer === 'api1' && $upstreamSku === 'XLA75') $upstreamSku = 'XLB75';
        $routingNote = ($routingPlan && dt17_routing_kondisi_bisa_rerout($routingPlan)) ? dt17_routing_charge_note($routingPlan) : '';


        $displayName = $isVirtual
            ? trim((string)($virtualItem['nama_produk'] ?? $virtualItem['nama'] ?? $requestedCode))
            : (function_exists('ledger_product_name') ? ledger_product_name($upstreamSku) : $requestedCode);

        $random7Digit = str_pad((string)mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
        if ($targetServer === 'api4') {
            $refidPusat = 'OK-' . date('YmdHis') . rand(100, 999);
        } elseif ($targetServer === 'api3') {
            $chars3 = 'abcdefghijklmnopqrstuvwxyz0123456789';
            $r3 = '';
            for ($i3 = 0; $i3 < 12; $i3++) $r3 .= $chars3[mt_rand(0, strlen($chars3) - 1)];
            $refidPusat = 'ic-' . $r3;
        } elseif ($targetServer === 'api2') {
            $cleanDigits  = preg_replace('/\D/', '', $t);
            $suffix5Digit = strlen($cleanDigits) >= 5 ? substr($cleanDigits, -5) : str_pad($cleanDigits, 5, '0', STR_PAD_LEFT);
            $refidPusat   = "KJ-{$suffix5Digit}-{$random7Digit}";
        } else {
            $prefixTujuan = substr($t, 0, 4);
            $refidPusat   = "KF-{$prefixTujuan}-{$random7Digit}";
        }

        $existing = find_transaction_by_any_refid($userData['id'], $refidH2H);
        if ($existing) {
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            $isSuccessOrPending = in_array(strtoupper((string)($existing['status'] ?? '')), ['BERHASIL', 'PENDING', 'PROSES'], true);
            $srvName            = $existing['server_name'] ?? ($existing['server_code'] ?? 'Server 1');
            $isDed              = !empty($existing['is_personal_khfy']) || (stripos($srvName, 'Dedicated') !== false);
            echo json_encode([
                'status'     => $isSuccessOrPending,
                'trx_status' => strtoupper((string)$existing['status']),
                'message'    => clean_api_message($existing['message'] ?: 'Transaksi duplikat terdeteksi'),
                'data'       => [
                    'ref_id'       => $existing['refid_h2h'],
                    'ref_reseller' => $refidReseller ?: $existing['refid_h2h'],
                    'kode'         => $existing['kode_produk'],
                    'tujuan'       => $existing['target'],
                    'harga'        => (int)($existing['harga'] ?? 0),
                    'status_trx'   => strtolower((string)$existing['status']),
                    'server'       => $srvName,
                    'is_dedicated' => $isDed,
                    'sn'           => clean_api_message($existing['sn'] ?? '-'),
                    'sisa_saldo'   => (int)($userData['saldo_akrab'] ?? $userData['saldo'] ?? 0)
                ]
            ]);
            exit();
        }

        $destLock = acquire_destination_lock($t);
        if (!$destLock) {
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Nomor tujuan sedang diproses pada transaksi lain, silakan tunggu!',
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'kode'         => $requestedCode,
                    'tujuan'       => $t,
                    'harga'        => 0,
                    'status_trx'   => 'gagal',
                    'server'       => $isPrivateRoute ? 'Server 1 Dedicated Route' : 'Server 1 Enterprise Route',
                    'is_dedicated' => $isPrivateRoute,
                    'sn'           => 'Nomor sedang diproses',
                    'sisa_saldo'   => (int)($userData['saldo_akrab'] ?? $userData['saldo'] ?? 0)
                ]
            ]);
            exit();
        }

        // HARGA JUAL: bila node peta menetapkan harga (produk buatan / sumber peta) pakai harga itu.
        // Harga modal supplier tujuan TIDAK PERNAH mengubah harga jual.
        $hargaFinal = 0;
        if ($routingPlan && !empty($routingPlan['sumber_peta']) && !empty($routingPlan['harga_jual_fix'])) {
            if (dt17_routing_plan_available($routingPlan, ['api1' => $api1Cfg, 'api2' => $api2Cfg, 'api3' => $api3Cfg])) {
                $hargaFinal = (int)$routingPlan['harga_jual'];
            }
        } else {
            $hargaFinal = get_product_harga_final_api1v2($requestedCode, $baseUrlOld, $apiKeyOld, $userMarkup, $api2Cfg, $api3Cfg);
        }
        if ($hargaFinal <= 0 && function_exists('dt17_routing_build_plan')) {
            // Fallback: produk asli API 1 tanpa entri di cache harga -> ambil modal live + markup.
            $liveProbe = fetch_live_products_api1v2($baseUrlOld, $apiKeyOld, $hiddenProducts);
            $probeItem = null;
            foreach ($liveProbe as $pp) {
                $pc = strtoupper(trim((string)($pp['kode'] ?? $pp['kode_produk'] ?? '')));
                if ($pc === $upstreamSku || $pc === $requestedCode) { $probeItem = $pp; break; }
            }
            if ($probeItem) {
                $pm = (int)($probeItem['harga_modal'] ?? ($probeItem['harga'] ?? 0));
                if ($pm > 0) $hargaFinal = max(0, $pm + (int)$userMarkup);
            }
        }
        if ($routingPlan && $hargaFinal > 0) $routingPlan['harga_jual'] = $hargaFinal;

        if ($hargaFinal <= 0) {
            release_destination_lock($destLock);
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Kode produk [' . $requestedCode . '] sedang gangguan atau stok kosong!',
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'kode'         => $requestedCode,
                    'tujuan'       => $t,
                    'harga'        => 0,
                    'status_trx'   => 'gagal',
                    'server'       => $isPrivateRoute ? 'Server 1 Dedicated Route' : 'Server 1 Enterprise Route',
                    'is_dedicated' => $isPrivateRoute,
                    'sn'           => 'Stok Kosong / Gangguan',
                    'sisa_saldo'   => (int)($userData['saldo_akrab'] ?? $userData['saldo'] ?? 0)
                ]
            ]);
            exit();
        }

        $charge = ledger_charge($userData['id'], $hargaFinal, [
            'jenis'       => 'PEMBELIAN',
            'wallet'      => 'akrab',
            'refid'       => $refidH2H,
            'refid_pusat' => $refidPusat,
            'kode_produk' => $requestedCode,
            'target'      => $t,
            'server'      => 'api1',
            'status'      => 'PENDING',
            'keterangan'  => 'Beli ' . $displayName . ' (' . $t . ')',
            'catatan'     => ($routingNote !== '' ? $routingNote : ($targetServer === 'api4' ? 'Order Produk Buatan Jembatan API 4' : ($targetServer === 'api3' ? 'Order Produk Buatan Jembatan API 3' : ($targetServer === 'api2' ? 'Order Produk Buatan Jembatan API 2' : ($isPrivateRoute ? 'Order diproses Server 1 Dedicated Route' : 'Order diproses Server 1 Enterprise Route'))))),
        ]);

        if ($charge === false) {
            release_destination_lock($destLock);
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Saldo Akrab H2H Anda tidak mencukupi untuk melakukan transaksi ini!',
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'kode'         => $requestedCode,
                    'tujuan'       => $t,
                    'harga'        => $hargaFinal,
                    'status_trx'   => 'gagal',
                    'server'       => $isPrivateRoute ? 'Server 1 Dedicated Route' : 'Server 1 Enterprise Route',
                    'is_dedicated' => $isPrivateRoute,
                    'sn'           => '-',
                    'sisa_saldo'   => (int)($userData['saldo_akrab'] ?? $userData['saldo'] ?? 0)
                ]
            ]);
            exit();
        }
        $sisaSaldo = $charge['saldo_akhir'];

        $trxRecord = [
            'trx_id'           => 'TRX1-' . time() . rand(100, 999),
            'refid_h2h'        => $refidH2H,
            'refid_pusat'      => $refidPusat,
            'user_id'          => $userData['id'],
            'username'         => $userData['username'],
            'nomorwa'          => $userData['nomorwa'] ?? '',
            'server'           => 'api1v2.php',
            'server_code'      => $targetServer,
            'server_code_asal' => 'api1',
            'server_name'      => $isPrivateRoute ? 'Server 1 Dedicated Route' : ('Server 1 Enterprise Route' . ($targetServer !== 'api1' ? ' (rute ' . strtoupper($targetServer) . ')' : '')),
            'upstream_server'  => $targetServer,
            'upstream_sku'     => $upstreamSku,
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
            'is_personal_khfy' => $isPrivateRoute,
            'is_dedicated'     => $isPrivateRoute,
            // Dompet yang DIPOTONG saat checkout (dipakai juga untuk refund).
            'wallet_used'      => 'akrab',
            'kode_produk'      => $requestedCode,
            'target'           => $t,
            'harga'            => $hargaFinal,
            'status'           => 'PENDING',
            'order_in_flight'  => true,
            'status_override'  => false,
            'sn'               => '-',
            'message'          => 'Transaksi sedang diproses / pending',
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s'),
            'is_refunded'      => false
        ];
        save_user_transaction($userData['id'], $trxRecord);

        $rawMsgText  = '';
        $resJson     = [];
        $statusPusat = 'PENDING';
        $cleanedMsg  = 'Order sedang diproses di server pusat';
        $sn          = '-';

        // ==================================================================
        // EKSEKUSI ORDER (UNIVERSAL ROUTING ENGINE)
        // Supplier utama -> supplier cadangan (hanya bila kegagalan AMAN dialihkan).
        // Mode DEDICATED (Server 1 pribadi) tetap memakai kredensial user.
        // ==================================================================
        $routingExec = null;
        // Cukup ada jalur peta (1 leg pun berlaku) -- jangan pakai kondisi_bisa_rerout.
        if (function_exists('dt17_routing_execute') && $routingPlan && !empty($routingPlan['legs'])) {
            $legs = $routingPlan['legs'];
            $maxAttempts = 4;
            $attempts = [];
            $routingExec = ['ok' => false, 'pending' => false, 'status' => 'GAGAL', 'sn' => '-', 'message' => '',
                            'leg' => null, 'attempts' => [], 'ref_final' => $refidPusat, 'is_emergency' => false,
                            'out_of_balance' => false, 'all_safe_fail' => false];
            $attempt = 0;
            foreach ($legs as $idx => $leg) {
                if ($attempt >= $maxAttempts) break;
                $attempt++;
                $refLeg = (string)$refidPusat;
                if ($idx > 0) {
                    $baseRef = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)$refidPusat);
                    $refLeg  = substr($baseRef, 0, 40) . '-' . $idx;
                }
                // Leg cadangan yang SKU-nya TIDAK ADA di katalog supplier dilewati
                // (hanya bila katalog benar-benar terbaca, bukan karena gangguan).
                if ($idx > 0 && function_exists('dt17_routing_live_list')) {
                    $catalogLeg = dt17_routing_live_list($leg['server'], ['api1' => $api1Cfg, 'api2' => $api2Cfg, 'api3' => $api3Cfg]);
                    $stLeg      = dt17_routing_leg_status($leg, ['api1' => $api1Cfg, 'api2' => $api2Cfg, 'api3' => $api3Cfg]);
                    if (is_array($catalogLeg) && count($catalogLeg) > 0 && empty($stLeg['ada'])) {
                        $routingExec['attempts'][] = [
                            'server' => $leg['server'], 'sku' => $leg['sku'], 'ref' => $refLeg,
                            'status' => 'DILEWATI', 'ok' => false, 'pending' => false, 'safe_fail' => true,
                            'http_code' => 0,
                            'message' => 'SKU tidak ada di katalog supplier ' . strtoupper($leg['server']) . ' (dilewati)',
                            'sn' => '-', 'harga_modal' => (int)($leg['harga_modal'] ?? 0), 'skipped' => true,
                        ];
                        continue;
                    }
                }
                if ($leg['server'] === 'api1') {
                    $r = dt17_routing_execute_leg_api1v2($leg, $t, $refLeg, ['api1' => $api1Cfg], [
                        'is_private_route' => $isPrivateRoute,
                        'baseUrlNew'       => $baseUrlNew,
                        'kodereseller'     => $kodereseller,
                        'pin'              => $pin,
                        'password'         => $password,
                        'kode'             => $requestedCode,
                    ]);
                } else {
                    $r = dt17_routing_execute_leg($leg, $t, $refLeg, ['api1' => $api1Cfg, 'api2' => $api2Cfg, 'api3' => $api3Cfg], $requestedCode);
                }
                $routingExec['out_of_balance'] = (!$r['ok'] && !$r['pending'] && function_exists('is_upstream_out_of_balance'))
                    ? is_upstream_out_of_balance((string)$r['raw'], [])
                    : false;
                $routingExec['attempts'][] = [
                    'server'      => $r['server'],
                    'sku'         => $r['sku'],
                    'ref'         => $refLeg,
                    'status'      => $r['status'],
                    'ok'          => $r['ok'],
                    'pending'     => $r['pending'],
                    'safe_fail'   => $r['safe_fail'],
                    'http_code'   => $r['http_code'],
                    'message'     => $r['message'],
                    'sn'          => $r['sn'],
                    'harga_modal' => (int)($leg['harga_modal'] ?? 0),
                ];
                if ($r['ok']) {
                    $routingExec['ok']        = true;
                    $routingExec['status']    = 'BERHASIL';
                    $routingExec['sn']        = $r['sn'];
                    $routingExec['message']   = $r['message'];
                    $routingExec['leg']       = $leg;
                    $routingExec['ref_final'] = $refLeg;
                    break;
                }
                if (!$r['safe_fail']) {
                    $routingExec['status']    = $r['pending'] ? 'PENDING' : 'GAGAL';
                    $routingExec['pending']   = $r['pending'];
                    $routingExec['sn']        = $r['sn'];
                    $routingExec['message']   = $r['message'];
                    $routingExec['leg']       = $leg;
                    $routingExec['ref_final'] = $refLeg;
                    break;
                }
                // Aman gagal -> catat leg terakhir yang BENAR-BENAR dicoba.
                $routingExec['leg']       = $leg;
                $routingExec['ref_final'] = $refLeg;
            }
            if (!$routingExec['ok'] && $routingExec['leg'] === null) {
                $lastA = end($routingExec['attempts']);
                if (is_array($lastA)) {
                    $routingExec['status']    = 'GAGAL';
                    $routingExec['message']   = (string)$lastA['message'];
                    $routingExec['sn']        = (string)$lastA['sn'];
                    $routingExec['ref_final'] = (string)$lastA['ref'];
                }
            }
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
        }

        $trxRecord['order_in_flight'] = false;

        // Bila order dieksekusi engine routing, status saldo diambil dari leg FINAL saja.
        // (Supplier utama gagal "saldo habis" lalu cadangan SUKSES => bukan darurat.)
        if ($routingExec) {
            $isOutOfBalance = !empty($routingExec['out_of_balance']);
        } else {
            $isOutOfBalance    = (
                $rawMsgText !== '' && (
                    preg_match('/(saldo\s*(tidak|kurang|habis|mencukupi)|balance\s*not\s*enough|insufficient\s*balance|reseller\s*balance|admin\s*belum\s*restok)/i', $rawMsgText) ||
                    (function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance($rawMsgText, $resJson))
                )
            );
            if (!$isOutOfBalance && stripos($cleanedMsg, 'admin belum restok') !== false) {
                $isOutOfBalance = true;
            }
        }

        if ($statusPusat === 'GAGAL') {
            $latestDiskTrx = find_transaction_by_any_refid($userData['id'], $refidH2H);
            if ($latestDiskTrx && strtoupper((string)($latestDiskTrx['status'] ?? '')) === 'BERHASIL') {
                release_destination_lock($destLock);
                if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);

                echo json_encode([
                    'status'     => true,
                    'trx_status' => 'BERHASIL',
                    'message'    => 'Order diterima: ' . clean_api_message($latestDiskTrx['message'] ?? 'Transaksi Berhasil'),
                    'data'       => [
                        'ref_id'       => $refidH2H,
                        'ref_reseller' => $refidReseller ?: $refidH2H,
                        'kode'         => $requestedCode,
                        'tujuan'       => $t,
                        'harga'        => $hargaFinal,
                        'status_trx'   => 'berhasil',
                        'server'       => $isPrivateRoute ? 'Server 1 Dedicated Route' : 'Server 1 Enterprise Route',
                        'is_dedicated' => $isPrivateRoute,
                        'sn'           => clean_api_message($latestDiskTrx['sn'] ?? '-'),
                        'sisa_saldo'   => (int)$sisaSaldo
                    ]
                ]);
                exit();
            }

            $alreadyRefundedDisk = !empty($latestDiskTrx['is_refunded']);

            if ($isPrivateRoute && $isOutOfBalance && $targetServer === 'api1') {
                $refundResult = false;
                if (!$alreadyRefundedDisk) {
                    $refundResult = ledger_refund($userData['id'], $hargaFinal, [
                        'refid'       => $refidH2H,
                        'refid_pusat' => $refidPusat,
                        'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trxRecord) : 'akrab'),
                        'kode_produk' => $requestedCode,
                        'target'      => $t,
                        'server'      => 'api1',
                        'status'      => 'GAGAL',
                        'keterangan'  => 'Refund ' . $displayName . ' (' . $t . ')',
                        'catatan'     => 'Order ditolak KHFY: Saldo Dedicated Habis',
                    ]);
                }

                $freshSaldo = sync_dedicated_khfy_balance($userData, $api1Cfg, $rawMsgText);

                $trxRecord['status']      = 'GAGAL';
                $trxRecord['sn']          = 'Saldo KHFY Pribadi Habis';
                $trxRecord['message']     = 'Saldo akun Server 1 Dedicated Anda tidak mencukupi untuk memproses pesanan ini. Silakan lakukan topup saldo akun Dedicated Anda terlebih dahulu.';
                $trxRecord['is_refunded'] = ($alreadyRefundedDisk || $refundResult !== false);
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
                    'message'    => 'Order Gagal: Saldo akun Server 1 Dedicated Anda tidak mencukupi untuk memproses pesanan ini. Silakan lakukan topup saldo akun Dedicated Anda terlebih dahulu.',
                    'data'       => [
                        'ref_id'       => $refidH2H,
                        'ref_reseller' => $refidReseller ?: $refidH2H,
                        'kode'         => $requestedCode,
                        'tujuan'       => $t,
                        'harga'        => $hargaFinal,
                        'status_trx'   => 'gagal',
                        'server'       => 'Server 1 Dedicated Route',
                        'is_dedicated' => true,
                        'sn'           => 'Saldo Dedicated Habis',
                        'sisa_saldo'   => (int)$freshSaldo
                    ]
                ]);
                exit();
            }

            if (!$isPrivateRoute && $isOutOfBalance) {
                $emCfg = function_exists('get_emergency_config') ? get_emergency_config() : [];
                $emergencyMsg = !empty($emCfg['message']) ? $emCfg['message'] : 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.';

                $trxRecord['status']       = 'PENDING';
                $trxRecord['sn']           = '-';
                $trxRecord['message']      = $emergencyMsg;
                $trxRecord['is_emergency'] = true;
                $trxRecord['is_refunded']  = $alreadyRefundedDisk;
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
                        'target'       => $t,
                        'harga'        => $hargaFinal,
                        'server'       => $targetServer === 'api4' ? 'api4.php' : ($targetServer === 'api3' ? 'api3.php' : ($targetServer === 'api2' ? 'api2.php' : 'api1v2.php')),
                        'server_code'  => $targetServer,
                        'wallet_used'  => 'akrab',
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
                        'kode'         => $requestedCode,
                        'tujuan'       => $t,
                        'harga'        => $hargaFinal,
                        'status_trx'   => 'pending',
                        'server'       => 'Server 1 Enterprise Route',
                        'is_dedicated' => false,
                        'sn'           => '-',
                        'sisa_saldo'   => (int)$sisaSaldo
                    ]
                ]);
                exit();
            }

            $refundResult = false;
            if (!$alreadyRefundedDisk) {
                $refundResult = ledger_refund($userData['id'], $hargaFinal, [
                    'refid'       => $refidH2H,
                    'refid_pusat' => $refidPusat,
                    'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trxRecord) : 'akrab'),
                    'kode_produk' => $requestedCode,
                    'target'      => $t,
                    'server'      => 'api1',
                    'status'      => 'GAGAL',
                    'keterangan'  => 'Refund ' . $displayName . ' (' . $t . ')',
                    'catatan'     => 'Order ditolak server penyedia: ' . $cleanedMsg,
                ]);
            }

            $displaySaldo = is_array($refundResult) && isset($refundResult['saldo_akhir'])
                ? (int)$refundResult['saldo_akhir']
                : (int)($sisaSaldo + $hargaFinal);
            if ($isPrivateRoute && $targetServer === 'api1') {
                $fresh = sync_dedicated_khfy_balance($userData, $api1Cfg, $rawMsgText);
                if ($fresh > 0) $displaySaldo = $fresh;
            } elseif ($alreadyRefundedDisk && function_exists('resolve_user_dir_by_id') && function_exists('read_user_from_dir')) {
                $uDirNow = resolve_user_dir_by_id($userData['id']);
                $uNow    = $uDirNow ? read_user_from_dir($uDirNow) : null;
                if ($uNow) {
                    $wfNow = function_exists('dt17_wallet_saldo_field')
                        ? dt17_wallet_saldo_field(dt17_resolve_refund_wallet($trxRecord))
                        : 'saldo_akrab';
                    $displaySaldo = (int)($uNow[$wfNow] ?? ($uNow['saldo_akrab'] ?? $uNow['saldo'] ?? $displaySaldo));
                }
            }

            $trxRecord['status']      = 'GAGAL';
            $trxRecord['sn']          = $sn;
            $trxRecord['message']     = $cleanedMsg;
            $trxRecord['is_refunded'] = ($alreadyRefundedDisk || $refundResult !== false);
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
                    'kode'         => $requestedCode,
                    'tujuan'       => $t,
                    'harga'        => $hargaFinal,
                    'status_trx'   => 'gagal',
                    'server'       => $isPrivateRoute ? 'Server 1 Dedicated Route' : 'Server 1 Enterprise Route',
                    'is_dedicated' => $isPrivateRoute,
                    'sn'           => $sn,
                    'sisa_saldo'   => (int)$displaySaldo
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

        $displaySaldo = function_exists('dt17_wallet_saldo_now')
            ? dt17_wallet_saldo_now($userData['id'], 'akrab', (int)$sisaSaldo)
            : (int)$sisaSaldo;
        if ($isPrivateRoute && $targetServer === 'api1') {
            $fresh = sync_dedicated_khfy_balance($userData, $api1Cfg, $rawMsgText);
            if ($fresh > 0) $displaySaldo = $fresh;
        }

        if ($trxRecord['status'] === 'BERHASIL' && !empty($userData['callback_url'])) {
            dispatch_reseller_callback($userData, $trxRecord);
        }

        $routingInfo = $routingExec ? [
            'supplier' => strtoupper((string)($trxRecord['upstream_final_server'] ?? $targetServer)),
            'sku'      => (string)($trxRecord['upstream_final_sku'] ?? $upstreamSku),
            'failover' => (count($routingExec['attempts'] ?? []) > 1),
            'attempts' => $routingExec['attempts'],
        ] : null;

        echo json_encode([
            'status'     => true,
            'trx_status' => strtoupper($trxRecord['status']),
            'message'    => 'Order diterima: ' . $cleanedMsg,
            'data'       => [
                'ref_id'       => $refidH2H,
                'ref_reseller' => $refidReseller ?: $refidH2H,
                'kode'         => $requestedCode,
                'tujuan'       => $t,
                'harga'        => $hargaFinal,
                'status_trx'   => strtolower($trxRecord['status']),
                'server'       => $isPrivateRoute ? 'Server 1 Dedicated Route' : 'Server 1 Enterprise Route',
                'is_dedicated' => $isPrivateRoute,
                'sn'           => $sn,
                'sisa_saldo'   => (int)$displaySaldo,
                'routing'      => $routingInfo
            ]
        ]);
        break;

    case 'status':
    case 'check':
        $r = trim((string)($input['refid'] ?? $input['ref_id'] ?? ''));
        if (!$r) {
            echo json_encode(['status' => false, 'message' => 'Parameter refid wajib diisi!']);
            exit();
        }

        $trx = find_transaction_by_any_refid($userData['id'], $r);
        if (!$trx) {
            echo json_encode(['status' => false, 'message' => 'RefID tidak ditemukan pada riwayat Anda!']);
            exit();
        }

        $serverName  = $trx['server_name'] ?? ($trx['server_code'] ?? 'Server 1');
        $isDedicated = !empty($trx['is_personal_khfy']) || (stripos($serverName, 'Dedicated') !== false);

        $createdTs = strtotime((string)($trx['created_at'] ?? '0'));
        if (!empty($trx['order_in_flight']) && $createdTs > 0 && (time() - $createdTs) < 45 && in_array(strtoupper((string)($trx['status'] ?? '')), ['PENDING', 'PROSES'], true)) {
            echo json_encode([
                'status'     => true,
                'trx_status' => 'PENDING',
                'message'    => 'Status Transaksi',
                'data'       => [
                    'ref_id'       => $trx['refid_h2h'],
                    'kode'         => $trx['kode_produk'],
                    'tujuan'       => $trx['target'],
                    'status_trx'   => 'pending',
                    'server'       => $serverName,
                    'is_dedicated' => $isDedicated,
                    'sn'           => clean_api_message($trx['sn'] ?? '-'),
                    'keterangan'   => clean_api_message($trx['message'] ?? 'Transaksi sedang diproses di server pusat')
                ]
            ]);
            exit();
        }

        if (!empty($trx['is_emergency']) && in_array(strtoupper((string)($trx['status'] ?? '')), ['PENDING', 'PROSES'], true)) {
            $statusStr = strtolower((string)$trx['status']);
            echo json_encode([
                'status'     => true,
                'trx_status' => 'PENDING',
                'message'    => 'Status Transaksi',
                'data'       => [
                    'ref_id'       => $trx['refid_h2h'],
                    'kode'         => $trx['kode_produk'],
                    'tujuan'       => $trx['target'],
                    'status_trx'   => $statusStr,
                    'server'       => $serverName,
                    'is_dedicated' => $isDedicated,
                    'sn'           => clean_api_message($trx['sn'] ?? '-'),
                    'keterangan'   => clean_api_message($trx['message'] ?? 'Transaksi masih dalam proses antrean.')
                ]
            ]);
            exit();
        }

        $oldStatus  = $trx['status'];
        $oldMessage = $trx['message'];

        if (($trx['upstream_server'] ?? '') === 'api4' && in_array(strtoupper((string)$oldStatus), ['PENDING', 'PROSES'], true)) {
            $chkApi4 = call_okeconnect_api([
                'check'   => 1,
                'type'    => 'check',
                'product' => $trx['upstream_sku'] ?? ($trx['kode_produk'] ?? ''),
                'dest'    => $trx['target'] ?? '',
                'refID'   => $trx['refid_pusat'] ?? ($trx['refid_h2h'] ?? '')
            ]);
            $chkRaw = $chkApi4['raw_response'] ?? (is_string($chkApi4) ? $chkApi4 : '');
            if (empty($chkApi4['is_error']) && trim((string)$chkRaw) !== '' && !preg_match('/<html|<!doctype|<body|<title/i', (string)$chkRaw)) {
                $newSt   = detect_trx_status($chkApi4, $chkRaw);
                $newMsg  = clean_api_message($chkRaw);
                $newSn   = extract_sn_from_message($chkRaw);
                if ($newSt === 'GAGAL') {
                    $latestDisk = find_transaction_by_any_refid($trx['user_id'], $trx['refid_h2h'] ?? $r);
                    $alreadyRef = !empty($trx['is_refunded']) || !empty($latestDisk['is_refunded']);
                    if (!$alreadyRef && (int)($trx['harga'] ?? 0) > 0) {
                        $refRes = ledger_refund($trx['user_id'], (int)$trx['harga'], [
                            'refid'       => $trx['refid_h2h'] ?? '-',
                            'refid_pusat' => $trx['refid_pusat'] ?? '',
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'akrab'),
                            'kode_produk' => $trx['kode_produk'] ?? '',
                            'target'      => $trx['target'] ?? '',
                            'server'      => 'api1',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                            'catatan'     => 'Status jembatan API 4 GAGAL: ' . $newMsg,
                        ]);
                        $trx['is_refunded'] = ($refRes !== false);
                    } else {
                        $trx['is_refunded'] = $alreadyRef;
                    }
                }
                $trx['status']     = $newSt;
                $trx['sn']         = ($newSn !== '-' && !empty($newSn)) ? $newSn : ($trx['sn'] ?? '-');
                $trx['message']    = $newMsg;
                $trx['updated_at'] = date('Y-m-d H:i:s');
                save_user_transaction($trx['user_id'], $trx);
            }
        } elseif (($trx['upstream_server'] ?? '') === 'api3' && in_array(strtoupper((string)$oldStatus), ['PENDING', 'PROSES'], true)) {
            $chkApi3 = query_ics_status_pusat($trx);
            if (is_array($chkApi3) && isset($chkApi3['data']) && is_array($chkApi3['data'])) {
                $d3     = $chkApi3['data'];
                $stUp3  = strtolower(trim((string)($d3['status'] ?? 'pending')));
                $newMsg = clean_api_message($d3['message'] ?? '');
                $newSn  = clean_api_message($d3['sn'] ?? ($d3['note'] ?? '-'));
                $newSt  = ($stUp3 === 'success') ? 'BERHASIL' : (($stUp3 === 'failed') ? 'GAGAL' : 'PENDING');
                if ($newSt === 'GAGAL') {
                    $latestDisk = find_transaction_by_any_refid($trx['user_id'], $trx['refid_h2h'] ?? $r);
                    $alreadyRef = !empty($trx['is_refunded']) || !empty($latestDisk['is_refunded']);
                    if (!$alreadyRef && (int)($trx['harga'] ?? 0) > 0) {
                        $refRes = ledger_refund($trx['user_id'], (int)$trx['harga'], [
                            'refid'       => $trx['refid_h2h'] ?? '-',
                            'refid_pusat' => $trx['refid_pusat'] ?? '',
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'akrab'),
                            'kode_produk' => $trx['kode_produk'] ?? '',
                            'target'      => $trx['target'] ?? '',
                            'server'      => 'api1',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                            'catatan'     => 'Status jembatan API 3 GAGAL: ' . $newMsg,
                        ]);
                        $trx['is_refunded'] = ($refRes !== false);
                    } else {
                        $trx['is_refunded'] = $alreadyRef;
                    }
                }
                $trx['status']     = $newSt;
                $trx['sn']         = ($newSn !== '-' && !empty($newSn)) ? $newSn : ($trx['sn'] ?? '-');
                $trx['message']    = $newMsg ?: ($trx['message'] ?? 'Status sinkron');
                $trx['updated_at'] = date('Y-m-d H:i:s');
                save_user_transaction($trx['user_id'], $trx);
            }
        } elseif (($trx['upstream_server'] ?? '') === 'api2' && in_array(strtoupper((string)$oldStatus), ['PENDING', 'PROSES'], true)) {
            $chkApi2 = query_kaje_status_pusat($trx);
            if (is_array($chkApi2) && isset($chkApi2['data']) && is_array($chkApi2['data'])) {
                $d2     = $chkApi2['data'];
                $newMsg = clean_api_message($d2['message'] ?? '');
                $newSn  = clean_api_message($d2['serial_number'] ?? '-');
                $newSt  = detect_trx_status($d2, $d2['message'] ?? '');
                if ($newSt === 'GAGAL') {
                    $latestDisk = find_transaction_by_any_refid($trx['user_id'], $trx['refid_h2h'] ?? $r);
                    $alreadyRef = !empty($trx['is_refunded']) || !empty($latestDisk['is_refunded']);
                    if (!$alreadyRef && (int)($trx['harga'] ?? 0) > 0) {
                        $refRes = ledger_refund($trx['user_id'], (int)$trx['harga'], [
                            'refid'       => $trx['refid_h2h'] ?? '-',
                            'refid_pusat' => $trx['refid_pusat'] ?? '',
                            'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'akrab'),
                            'kode_produk' => $trx['kode_produk'] ?? '',
                            'target'      => $trx['target'] ?? '',
                            'server'      => 'api1',
                            'status'      => 'GAGAL',
                            'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                            'catatan'     => 'Status jembatan API 2 GAGAL: ' . $newMsg,
                        ]);
                        $trx['is_refunded'] = ($refRes !== false);
                    } else {
                        $trx['is_refunded'] = $alreadyRef;
                    }
                }
                $trx['status']     = $newSt;
                $trx['sn']         = ($newSn !== '-' && !empty($newSn)) ? $newSn : ($trx['sn'] ?? '-');
                $trx['message']    = $newMsg ?: ($trx['message'] ?? 'Status sinkron');
                $trx['updated_at'] = date('Y-m-d H:i:s');
                save_user_transaction($trx['user_id'], $trx);
            }
        } else {
            $trx = sync_transaction_status($trx['user_id'], $trx, true);
        }

        $currentMsg = $trx['message'] ?? '';

        $isOutOfBalCheck = (
            preg_match('/(saldo\s*(tidak|kurang|habis|mencukupi)|balance\s*not\s*enough|insufficient\s*balance|reseller\s*balance|admin\s*belum\s*restok)/i', (string)$currentMsg) ||
            (function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance((string)$currentMsg))
        );

        if ($isOutOfBalCheck && !$isDedicated) {
            $trx['status']       = 'PENDING';
            $trx['is_emergency'] = true;
            $trx['message']      = 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.';
            $trx['updated_at']   = date('Y-m-d H:i:s');
            save_user_transaction($trx['user_id'], $trx);
        }

        if (preg_match('/(Coba beberapa saat lagi|HTTP_CLIENT_RESPONSE_BODY_EROR|HTTP_CLIENT_RESPONSE_BODY_ERROR)/i', (string)$currentMsg)) {
            if ($trx['status'] !== 'GAGAL') {
                $latestDisk = find_transaction_by_any_refid($trx['user_id'], $trx['refid_h2h'] ?? $r);
                $alreadyRef = !empty($trx['is_refunded']) || !empty($latestDisk['is_refunded']);
                $trx['status'] = 'GAGAL';
                if ($oldStatus === 'PENDING' && !$alreadyRef) {
                    $refRes = ledger_refund($trx['user_id'], (int)$trx['harga'], [
                        'refid'       => $trx['refid_h2h'] ?? '-',
                        'refid_pusat' => $trx['refid_pusat'] ?? '',
                        'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'akrab'),
                        'kode_produk' => $trx['kode_produk'] ?? '',
                        'target'      => $trx['target'] ?? '',
                        'server'      => $trx['server_code'] ?? 'api1',
                        'status'      => 'GAGAL',
                        'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                        'catatan'     => 'Refund via pengecekan status (regex gagal kustom)',
                    ]);
                    $trx['is_refunded'] = ($refRes !== false);
                } else {
                    $trx['is_refunded'] = $alreadyRef;
                }
                save_user_transaction($trx['user_id'], $trx);
            }
        }

        if ($trx['status'] === 'GAGAL' && (empty($currentMsg) || preg_match('/(tidak ditemukan|not found)/i', (string)$currentMsg))) {
            $trx['message'] = $oldMessage;
        }

        $isSuccessOrPending = in_array(strtoupper((string)$trx['status']), ['BERHASIL', 'PENDING', 'PROSES'], true);

        echo json_encode([
            'status'     => $isSuccessOrPending,
            'trx_status' => strtoupper((string)$trx['status']),
            'message'    => 'Status Transaksi',
            'data'       => [
                'ref_id'       => $trx['refid_h2h'],
                'kode'         => $trx['kode_produk'],
                'tujuan'       => $trx['target'],
                'status_trx'   => strtolower((string)$trx['status']),
                'server'       => $serverName,
                'is_dedicated' => $isDedicated,
                'sn'           => clean_api_message($trx['sn'] ?? '-'),
                'keterangan'   => clean_api_message($trx['message'] ?? '-')
            ]
        ]);
        break;

    default:
        echo json_encode(['status' => false, 'message' => 'Action tidak valid pada Server 1 API v2']);
        break;
}