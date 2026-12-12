<?php
// api/api1.php - Gateway Server 1 (AkrabStable - Pure Real-Time Engine, Accurate Virtual Product Stock Sync & API 4 Bridge, Timeout-Safe Pending Guard, Anti-Double-Refund, Emergency Queue Interceptor)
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

require_once __DIR__ . '/sysdatabase/auth_helper.php';

if (file_exists(__DIR__ . '/emergency_api.php')) {
    require_once __DIR__ . '/emergency_api.php';
}

check_api_status_or_die('api1');

$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;
$input = array_merge($_GET, $input);

if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers = array_change_key_case(getallheaders() ?: [], CASE_UPPER);
$apiKey  = $headers['X-API-KEY'] ?? $input['api_key'] ?? '';
$action  = strtolower(trim((string)($input['action'] ?? 'list')));

$hostConfig = get_host_api_config();
$api1Cfg    = $hostConfig['api1'] ?? [];

$kodereseller   = $api1Cfg['kodereseller'] ?? '';
$pin            = $api1Cfg['pin'] ?? '';
$password       = $api1Cfg['password'] ?? '';
$baseUrlNew     = $api1Cfg['baseUrlNew'] ?? '';
$apiKeyOld      = $api1Cfg['apiKeyOld'] ?? '';
$apiKeyStatus   = $api1Cfg['apiKeyStatus'] ?? ($api1Cfg['apiKeyOld'] ?? '');
$baseUrlOld     = $api1Cfg['baseUrlOld'] ?? '';
$hiddenProducts = is_array($api1Cfg['hiddenProducts'] ?? null) ? array_map(function ($x) {
    return strtoupper(trim((string)$x));
}, $api1Cfg['hiddenProducts']) : [];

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
            $c = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
            if ($c === $clean) {
                return $vp;
            }
        }
        return null;
    }
}

if (!function_exists('get_protected_virtual_targets_api1')) {
    function get_protected_virtual_targets_api1() {
        $virtuals = load_virtual_products_api1();
        $targets  = [];
        foreach ($virtuals as $vp) {
            $srv = strtolower(trim((string)($vp['target_server'] ?? 'api1')));
            if ($srv === 'api1') {
                $t = strtoupper(trim((string)($vp['kode_produk_tujuan'] ?? $vp['target_kode'] ?? '')));
                if ($t !== '') {
                    $targets[] = $t;
                }
            }
        }
        return array_values(array_unique($targets));
    }
}

if (!function_exists('sendCurlApi1Detailed')) {
    function sendCurlApi1Detailed($url, $payload = null, $timeout = 35) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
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

if (!function_exists('sendCurlApi1')) {
    function sendCurlApi1($url, $payload = null) {
        $res = sendCurlApi1Detailed($url, $payload, 25);
        return ($res['ok'] && $res['body'] !== '')
            ? $res['body']
            : json_encode(['status' => false, 'message' => 'Connection Error']);
    }
}

if (!function_exists('fetch_live_products_api1')) {
    function fetch_live_products_api1($baseUrlOld, $apiKeyOld, $hiddenProducts) {
        if (empty($baseUrlOld) || empty($apiKeyOld)) {
            return [];
        }

        $rawRes   = sendCurlApi1("$baseUrlOld/list_product?api_key=$apiKeyOld");
        $json     = json_decode($rawRes, true);
        $products = $json['data'] ?? (is_array($json) ? $json : []);

        if (!is_array($products)) {
            return [];
        }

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

if (!function_exists('merge_virtual_products_into_api1')) {
    function merge_virtual_products_into_api1(&$productsList, $userMarkup = 0, $hiddenProducts = []) {
        $virtuals         = load_virtual_products_api1();
        $protectedTargets = get_protected_virtual_targets_api1();

        $origMap = [];
        foreach ($productsList as $p) {
            if (!is_array($p)) continue;
            $c = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? $p['product_code'] ?? '')));
            if ($c !== '') {
                $origMap[$c] = $p;
            }
        }

        // Pertahankan produk asli tetap tampil meskipun kodenya sempat tercantum di hiddenProducts saat pembuatan produk virtual
        $effectiveHidden = array_diff($hiddenProducts, $protectedTargets);

        $visibleList = [];
        foreach ($productsList as $p) {
            if (!is_array($p)) continue;
            $c = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? $p['product_code'] ?? '')));
            if ($c !== '' && in_array($c, $effectiveHidden, true)) continue;
            $visibleList[] = $p;
        }
        $productsList = $visibleList;

        if (empty($virtuals)) return;

        // Ambil cache produk API4 untuk evaluasi produk buatan jembatan API4
        $api4ProductsCache = [];
        $p4File = dirname(__DIR__) . '/data_private/cache_produk_api4.json';
        if (file_exists($p4File)) {
            $p4Raw = json_decode(@file_get_contents($p4File), true);
            $p4Arr = isset($p4Raw['data']) && is_array($p4Raw['data']) ? $p4Raw['data'] : (is_array($p4Raw) ? $p4Raw : []);
            foreach ($p4Arr as $it) {
                if (!is_array($it)) continue;
                $cd = strtoupper(trim((string)($it['kode'] ?? $it['code'] ?? '')));
                if ($cd !== '') $api4ProductsCache[$cd] = $it;
            }
        }

        foreach ($virtuals as $vp) {
            $active = isset($vp['status_aktif']) ? (bool)$vp['status_aktif'] : (isset($vp['aktif']) ? (bool)$vp['aktif'] : true);
            if (!$active) continue;

            $displayServer = strtolower(trim((string)($vp['display_server'] ?? 'api1')));
            if ($displayServer !== '' && $displayServer !== 'api1') {
                continue;
            }

            $vCode        = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
            $vTarget      = strtoupper(trim((string)($vp['kode_produk_tujuan'] ?? $vp['target_kode'] ?? '')));
            $targetServer = strtolower(trim((string)($vp['target_server'] ?? 'api1')));
            $vNama        = trim((string)($vp['nama_produk'] ?? $vp['nama'] ?? $vCode));
            $vHarga       = (int)($vp['harga_jual'] ?? $vp['harga'] ?? 0);
            $vFilter      = trim((string)($vp['filter'] ?? $vp['kategori'] ?? 'Supe (KDA)'));
            $vDesc        = trim((string)($vp['deskripsi'] ?? $vp['keterangan'] ?? ''));

            if ($vCode === '') continue;

            $targetAvailable = false;
            $targetStock     = 0;

            if ($targetServer === 'api4') {
                $targetObj = $api4ProductsCache[$vTarget] ?? null;
                if ($targetObj) {
                    $st = strtoupper(trim((string)($targetObj['status'] ?? 'READY')));
                    if (in_array($st, ['READY', 'OPEN', 'AKTIF'], true)) {
                        $targetAvailable = true;
                        $targetStock = (int)($targetObj['stock'] ?? 99);
                        if ($targetStock <= 0) $targetStock = 99;
                    }
                }
            } else {
                // Pengecekan stok 100% akurat dari API 1 (KHFY) tanpa fallback angka palsu
                $targetObj = $origMap[$vTarget] ?? null;
                if ($targetObj) {
                    $eval = dt17_eval_api1_item_availability($targetObj);
                    $targetAvailable = $eval['available'];
                    $targetStock     = $eval['stock'];
                } else {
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
                $displayStock  = (string)$targetStock;
                $displayStatus = 'READY';
                $kosongFlag    = 0;
                $gangguanFlag  = 0;
            }

            $finalVirtualPrice = max(0, $vHarga + $userMarkup);

            $virtualItemPayload = [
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
                'target_server'       => $targetServer,
                'is_virtual'          => true
            ];

            // Jika kode virtual sama persis dengan kode asli, ganti entri lama tanpa menduplikasi; jika berbeda, produk asli tetap utuh
            $replaced = false;
            foreach ($productsList as $idx => $existingItem) {
                if (!is_array($existingItem)) continue;
                $exCode = strtoupper(trim((string)($existingItem['kode'] ?? $existingItem['kode_produk'] ?? $existingItem['code'] ?? '')));
                if ($exCode === $vCode) {
                    $productsList[$idx] = $virtualItemPayload;
                    $replaced = true;
                    break;
                }
            }

            if (!$replaced) {
                $productsList[] = $virtualItemPayload;
            }
        }
    }
}

if (!function_exists('get_product_harga_final_api1')) {
    function get_product_harga_final_api1($kodeProduk, $baseUrlOld, $apiKeyOld, $userMarkup) {
        global $hiddenProducts;

        $cleanKode        = strtoupper(trim((string)$kodeProduk));
        $protectedTargets = get_protected_virtual_targets_api1();
        $effectiveHidden  = array_diff($hiddenProducts, $protectedTargets);

        if (in_array($cleanKode, $effectiveHidden, true)) {
            return 0;
        }

        // 1. PERIKSA APAKAH KODE YANG DIMINTA ADALAH PRODUK BUATAN
        $vProd = find_virtual_product_api1($cleanKode);
        if ($vProd) {
            $active = isset($vProd['status_aktif']) ? (bool)$vProd['status_aktif'] : (isset($vProd['aktif']) ? (bool)$vProd['aktif'] : true);
            if (!$active) return 0;

            $targetServer = strtolower(trim((string)($vProd['target_server'] ?? 'api1')));
            $targetSku    = strtoupper(trim((string)($vProd['kode_produk_tujuan'] ?? $vProd['target_kode'] ?? '')));

            if ($targetServer === 'api4') {
                $p4File = dirname(__DIR__) . '/data_private/cache_produk_api4.json';
                if (file_exists($p4File)) {
                    $p4Raw = json_decode(@file_get_contents($p4File), true);
                    if (isset($p4Raw['data']) && is_array($p4Raw['data'])) {
                        foreach ($p4Raw['data'] as $it) {
                            if (strtoupper(trim((string)($it['kode'] ?? ''))) === $targetSku) {
                                $st = strtoupper(trim((string)($it['status'] ?? 'READY')));
                                if (!in_array($st, ['READY', 'OPEN', 'AKTIF'], true)) {
                                    return 0;
                                }
                                break;
                            }
                        }
                    }
                }
            } else {
                $rawList     = fetch_live_products_api1($baseUrlOld, $apiKeyOld, $hiddenProducts);
                $targetFound = false;
                foreach ($rawList as $rp) {
                    $rc = strtoupper(trim((string)($rp['kode'] ?? $rp['kode_produk'] ?? $rp['code'] ?? $rp['product_code'] ?? '')));
                    if ($rc === $targetSku) {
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

        // 2. JIKA PRODUK ASLI API 1
        $products = fetch_live_products_api1($baseUrlOld, $apiKeyOld, $hiddenProducts);
        if (is_array($products)) {
            foreach ($products as $p) {
                if (!is_array($p)) continue;
                $c = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? $p['product_code'] ?? '')));
                if ($c === $cleanKode) {
                    $base = (int)($p['harga_modal'] ?? $p['harga'] ?? $p['price'] ?? $p['modal'] ?? 0);
                    if ($base > 0) return ($base + $userMarkup);
                    if (isset($p['harga_final']) && (int)$p['harga_final'] > 0) return (int)$p['harga_final'] + $userMarkup;
                }
            }
        }
        return 0;
    }
}

$isCatalogAction = in_array($action, ['list', 'products', 'produk'], true);
$userData = null;
$userMarkup = 0;

if (!empty($apiKey)) {
    $userData = validate_api_key($apiKey);
    if ($userData) {
        $userMarkup = get_user_markup_for_api($userData, 'api1');
    }
}

if (!$isCatalogAction) {
    if (!$userData) {
        http_response_code(401);
        echo json_encode(['status' => false, 'message' => 'Akses Ditolak: API Key tidak valid atau akun belum diverifikasi!']);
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

switch ($action) {
    case 'list':
    case 'products':
    case 'produk':
        $products = fetch_live_products_api1($baseUrlOld, $apiKeyOld, $hiddenProducts);
        $outputProducts = $products;
        if ($userMarkup > 0) {
            apply_user_markup($outputProducts, $userMarkup);
        }

        merge_virtual_products_into_api1($outputProducts, $userMarkup, $hiddenProducts);

        echo json_encode([
            'status'     => true,
            'message'    => 'Daftar produk AkrabStable berhasil diambil secara realtime',
            'live_info'  => [
                'updated_at' => date('Y-m-d H:i:s') . ' WIB',
                'timestamp'  => time(),
                'cache_mode' => 'BYPASS_LIVE'
            ],
            'data'       => $outputProducts
        ]);
        break;

    case 'order':
    case 'trx':
        $requestedCode = strtoupper(trim((string)($input['kode_produk'] ?? $input['kode'] ?? $input['produk'] ?? '')));
        $t             = trim((string)($input['target'] ?? $input['tujuan'] ?? ''));
        
        $refidReseller = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
        $refidH2H      = $refidReseller ?: ('TRX_' . date('YmdHis') . rand(100, 999));

        if (!$requestedCode || !$t) {
            echo json_encode(['status' => false, 'message' => 'Parameter kode_produk dan target wajib diisi']);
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

        $virtualItem    = find_virtual_product_api1($requestedCode);
        $isVirtual      = ($virtualItem !== null);
        $targetServer   = $isVirtual ? strtolower(trim((string)($virtualItem['target_server'] ?? 'api1'))) : 'api1';
        $upstreamSku    = $isVirtual ? strtoupper(trim((string)($virtualItem['kode_produk_tujuan'] ?? $virtualItem['target_kode'] ?? ''))) : $requestedCode;
        $displayName    = $isVirtual ? trim((string)($virtualItem['nama_produk'] ?? $virtualItem['nama'] ?? $requestedCode)) : (function_exists('ledger_product_name') ? ledger_product_name($requestedCode) : $requestedCode);

        if ($targetServer === 'api4') {
            $refidPusat = 'OK-' . date('YmdHis') . rand(100, 999);
        } else {
            $prefixTujuan = substr($t, 0, 4);
            $random7Digit = str_pad((string)mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
            $refidPusat   = "KF-{$prefixTujuan}-{$random7Digit}";
        }

        $existing = find_transaction_by_any_refid($userData['id'], $refidH2H);
        if ($existing) {
            if ($idemLock && function_exists('release_idempotency_lock')) release_idempotency_lock($idemLock);
            $isSuccessOrPending = in_array(strtoupper((string)$existing['status']), ['BERHASIL', 'PENDING', 'PROSES'], true);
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
                    'sn'           => 'Nomor sedang diproses',
                    'sisa_saldo'   => (int)($userData['saldo_akrab'] ?? $userData['saldo'] ?? 0)
                ]
            ]);
            exit();
        }

        $hargaFinal = get_product_harga_final_api1($requestedCode, $baseUrlOld, $apiKeyOld, $userMarkup);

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
            'catatan'     => $targetServer === 'api4' ? 'Order Produk Buatan Jembatan API 4' : 'Order diproses Server 1 (AkrabStable)',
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
                    'sn'           => '-',
                    'sisa_saldo'   => (int)($userData['saldo_akrab'] ?? $userData['saldo'] ?? 0)
                ]
            ]);
            exit();
        }
        $sisaSaldo = $charge['saldo_akhir'];

        $trxRecord = [
            'trx_id'          => 'TRX1-' . time() . rand(100, 999),
            'refid_h2h'       => $refidH2H,
            'refid_pusat'     => $refidPusat,
            'user_id'         => $userData['id'],
            'username'        => $userData['username'],
            'nomorwa'         => $userData['nomorwa'] ?? '',
            'server'          => 'api1.php',
            'server_code'     => 'api1',
            'server_name'     => 'Server 1 API',
            'upstream_server' => $targetServer,
            'upstream_sku'    => $upstreamSku,
            'wallet_used'     => 'akrab',
            'kode_produk'     => $requestedCode,
            'target'          => $t,
            'harga'           => $hargaFinal,
            'status'          => 'PENDING',
            'order_in_flight' => true,
            'status_override' => false,
            'sn'              => '-',
            'message'         => 'Transaksi sedang diproses / pending',
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
            'is_refunded'     => false
        ];
        save_user_transaction($userData['id'], $trxRecord);

        $rawMsgText  = '';
        $resJson     = [];
        $statusPusat = 'PENDING';
        $cleanedMsg  = 'Order sedang diproses di server pusat';
        $sn          = '-';

        if ($targetServer === 'api4') {
            $gwRes = call_okeconnect_api([
                'type'    => 'order',
                'product' => $upstreamSku,
                'dest'    => $t,
                'refID'   => $refidPusat
            ]);

            $rawTextApi4     = $gwRes['raw_response'] ?? (is_string($gwRes) ? $gwRes : json_encode($gwRes));
            $isHtmlApi4      = (bool)preg_match('/<html|<!doctype|<body|<title>50[0-9]|insufficient storage/i', (string)$rawTextApi4);
            $isAmbiguousApi4 = !empty($gwRes['is_error']) || $isHtmlApi4 || trim((string)$rawTextApi4) === '' || trim((string)$rawTextApi4) === '-';

            if ($isAmbiguousApi4) {
                sleep(2);
                $chkApi4 = call_okeconnect_api([
                    'check'   => 1,
                    'type'    => 'check',
                    'product' => $upstreamSku,
                    'dest'    => $t,
                    'refID'   => $refidPusat
                ]);
                $chkRawApi4 = $chkApi4['raw_response'] ?? (is_string($chkApi4) ? $chkApi4 : '');
                if (empty($chkApi4['is_error']) && trim((string)$chkRawApi4) !== '' && !preg_match('/<html|<!doctype|<body|<title/i', (string)$chkRawApi4)) {
                    $rawMsgText  = $chkRawApi4;
                    $resJson     = is_array($chkApi4) ? $chkApi4 : [];
                    $statusPusat = detect_trx_status($chkApi4, $rawMsgText);
                    $sn          = extract_sn_from_message($rawMsgText);
                    $cleanedMsg  = clean_api_message($rawMsgText ?: 'Order sedang diproses');
                } else {
                    $statusPusat = 'PENDING';
                    $rawMsgText  = '';
                    $sn          = '-';
                    $cleanedMsg  = 'Order telah dikirim ke server pusat, sedang menunggu konfirmasi status';
                }
            } else {
                $rawMsgText  = $rawTextApi4;
                $resJson     = is_array($gwRes) ? $gwRes : [];
                $statusPusat = detect_trx_status($gwRes, $rawMsgText);
                $sn          = extract_sn_from_message($rawMsgText);
                $cleanedMsg  = clean_api_message($rawMsgText ?: 'Order sedang diproses');
            }
        } else {
            $payload = [
                "req"          => "topup", 
                "kodereseller" => $kodereseller, 
                "produk"       => $upstreamSku, 
                "msisdn"       => $t, 
                "reffid"       => $refidPusat, 
                "time"         => date('His'), 
                "pin"          => $pin, 
                "password"     => $password
            ];

            $curlRes = sendCurlApi1Detailed($baseUrlNew, $payload, 35);
            $rawRes  = $curlRes['body'];
            $resJson = json_decode($rawRes, true);

            $isHtmlResponse       = (!is_array($resJson) && preg_match('/<html|<!doctype|<body|<title/i', $rawRes));
            $isTransportAmbiguous = !empty($curlRes['is_transport_error']) || $isHtmlResponse || (!is_array($resJson) && trim($rawRes) === '');

            if ($isTransportAmbiguous) {
                $resolvedFromHistory = false;
                if (function_exists('query_khfy_status_pusat')) {
                    sleep(2);
                    $histCheck = query_khfy_status_pusat($refidPusat, null);
                    if (is_array($histCheck) && isset($histCheck['data'][0]) && is_array($histCheck['data'][0])) {
                        $hItem   = $histCheck['data'][0];
                        $hMsg    = (string)($hItem['raw_response'] ?? $hItem['keterangan'] ?? $hItem['message'] ?? $hItem['msg'] ?? '');
                        $hStatus = detect_trx_status($histCheck, $hMsg);
                        $hSn     = clean_api_message($hItem['sn'] ?? $hItem['serial_number'] ?? '-');
                        if ($hSn === '-' && $hMsg !== '' && function_exists('extract_sn_from_message')) {
                            $exSn = extract_sn_from_message($hMsg);
                            if ($exSn !== '-') $hSn = $exSn;
                        }

                        $resJson             = $histCheck;
                        $rawMsgText          = $hMsg;
                        $statusPusat         = $hStatus;
                        $sn                  = $hSn;
                        $cleanedMsg          = clean_api_message($hMsg ?: ($hStatus === 'BERHASIL' ? 'Transaksi Berhasil' : 'Order sedang diproses di server pusat'));
                        $resolvedFromHistory = true;
                    }
                }

                if (!$resolvedFromHistory) {
                    $statusPusat = 'PENDING';
                    $rawMsgText  = '';
                    $sn          = '-';
                    $cleanedMsg  = 'Order telah dikirim ke server pusat, sedang menunggu konfirmasi status';
                }
            } else {
                $rawMsgText  = is_array($resJson) ? ($resJson['body_respon'] ?? $resJson['message'] ?? $resJson['msg'] ?? '') : (string)$rawRes;
                $statusPusat = detect_trx_status($resJson, $rawMsgText);

                if ((isset($resJson['ok']) && $resJson['ok'] === false && isset($resJson['trx_pending'])) || preg_match('/trx pending masih (\d+)/i', $rawMsgText, $matches)) {
                    $statusPusat = 'GAGAL';
                    $antrian     = $resJson['trx_pending'] ?? ($matches[1] ?? 'beberapa');
                    $rawMsgText  = "Server sedang mengantri masih ada $antrian antrian, mohon lakukan transaksi ulang beberapa saat lagi.";
                }

                if (preg_match('/(Coba beberapa saat lagi|HTTP_CLIENT_RESPONSE_BODY_EROR|HTTP_CLIENT_RESPONSE_BODY_ERROR)/i', $rawMsgText)) {
                    $statusPusat = 'GAGAL';
                }

                $cleanedMsg = clean_api_message($rawMsgText ?: 'Order diterima, dalam antrean');
                $sn         = clean_api_message($resJson['sn'] ?? $resJson['serial_number'] ?? '-');
            }
        }

        $trxRecord['order_in_flight'] = false;

        $isOutOfBalance = (
            $rawMsgText !== '' && (
                preg_match('/(saldo\s*(tidak|kurang|habis|mencukupi)|balance\s*not\s*enough|insufficient\s*balance|reseller\s*balance|admin\s*belum\s*restok)/i', $rawMsgText) ||
                (function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance($rawMsgText, $resJson))
            )
        );
        if (!$isOutOfBalance && stripos($cleanedMsg, 'admin belum restok') !== false) {
            $isOutOfBalance = true;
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
                        'sn'           => clean_api_message($latestDiskTrx['sn'] ?? '-'),
                        'sisa_saldo'   => (int)$sisaSaldo
                    ]
                ]);
                exit();
            }

            $alreadyRefundedDisk = !empty($latestDiskTrx['is_refunded']);
            $isEmergencyActive   = function_exists('is_emergency_mode_active') && is_emergency_mode_active();

            if (($isEmergencyActive && $isOutOfBalance) || $isOutOfBalance) {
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
                        'refid_pusat'  => $refidPusat,
                        'user_id'      => $userData['id'],
                        'username'     => $userData['username'],
                        'nomorwa'      => $userData['nomorwa'] ?? '',
                        'kode_produk'  => $requestedCode,
                        'nama_produk'  => $displayName,
                        'target'       => $t,
                        'harga'        => $hargaFinal,
                        'server'       => $targetServer === 'api4' ? 'api4.php' : 'api1.php',
                        'server_code'  => $targetServer === 'api4' ? 'api4' : 'api1',
                        'wallet_used'  => 'akrab',
                        'status'       => 'PENDING',
                        'sn'           => '-',
                        'message'      => $emergencyMsg,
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
                    'wallet'      => 'akrab',
                    'kode_produk' => $requestedCode,
                    'target'      => $t,
                    'server'      => 'api1',
                    'status'      => 'GAGAL',
                    'keterangan'  => 'Beli ' . $displayName . ' (' . $t . ')',
                    'catatan'     => 'Order ditolak server pusat: ' . $cleanedMsg,
                ]);
            }

            $displaySaldo = is_array($refundResult) && isset($refundResult['saldo_akhir'])
                ? (int)$refundResult['saldo_akhir']
                : (int)($sisaSaldo + $hargaFinal);
            if ($alreadyRefundedDisk && function_exists('resolve_user_dir_by_id') && function_exists('read_user_from_dir')) {
                $uDirNow = resolve_user_dir_by_id($userData['id']);
                $uNow    = $uDirNow ? read_user_from_dir($uDirNow) : null;
                if ($uNow) $displaySaldo = (int)($uNow['saldo_akrab'] ?? $uNow['saldo'] ?? $displaySaldo);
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
                'kode'         => $requestedCode,
                'tujuan'       => $t,
                'harga'        => $hargaFinal,
                'status_trx'   => strtolower((string)$trxRecord['status']),
                'sn'           => $sn,
                'sisa_saldo'   => (int)$sisaSaldo
            ]
        ]);
        break;

    case 'status':
    case 'check':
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

        $createdTs = strtotime((string)($trx['created_at'] ?? '0'));
        if (!empty($trx['order_in_flight']) && $createdTs > 0 && (time() - $createdTs) < 45 && in_array(strtoupper((string)($trx['status'] ?? '')), ['PENDING', 'PROSES'], true)) {
            echo json_encode([
                'status'     => true,
                'trx_status' => 'PENDING',
                'message'    => 'Status Transaksi',
                'data'       => [
                    'ref_id'     => $trx['refid_h2h'],
                    'kode'       => $trx['kode_produk'],
                    'tujuan'     => $trx['target'],
                    'status_trx' => 'pending',
                    'sn'         => clean_api_message($trx['sn'] ?? '-'),
                    'keterangan' => clean_api_message($trx['message'] ?? 'Transaksi sedang diproses di server pusat')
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
                    'ref_id'     => $trx['refid_h2h'],
                    'kode'       => $trx['kode_produk'],
                    'tujuan'     => $trx['target'],
                    'status_trx' => $statusStr,
                    'sn'         => clean_api_message($trx['sn'] ?? '-'),
                    'keterangan' => clean_api_message($trx['message'] ?? 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.')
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
                $isOob   = (
                    preg_match('/(saldo\s*(tidak|kurang|habis|mencukupi)|balance\s*not\s*enough|insufficient\s*balance|reseller\s*balance|admin\s*belum\s*restok)/i', (string)$chkRaw) ||
                    (function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance((string)$chkRaw, $chkApi4))
                );

                if ($isOob) {
                    $trx['status']       = 'PENDING';
                    $trx['is_emergency'] = true;
                    $trx['message']      = 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.';
                } else {
                    if ($newSt === 'GAGAL') {
                        $latestDisk = find_transaction_by_any_refid($trx['user_id'], $trx['refid_h2h'] ?? $r);
                        $alreadyRef = !empty($trx['is_refunded']) || !empty($latestDisk['is_refunded']);
                        if (!$alreadyRef && (int)($trx['harga'] ?? 0) > 0) {
                            $refRes = ledger_refund($trx['user_id'], (int)$trx['harga'], [
                                'refid'       => $trx['refid_h2h'] ?? '-',
                                'refid_pusat' => $trx['refid_pusat'] ?? '',
                                'wallet'      => 'akrab',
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
                    $trx['status']  = $newSt;
                    $trx['sn']      = ($newSn !== '-' && !empty($newSn)) ? $newSn : ($trx['sn'] ?? '-');
                    $trx['message'] = $newMsg;
                }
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

        if ($isOutOfBalCheck) {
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
                        'wallet'      => 'akrab',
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
                'ref_id'     => $trx['refid_h2h'],
                'kode'       => $trx['kode_produk'],
                'tujuan'     => $trx['target'],
                'status_trx' => strtolower((string)$trx['status']),
                'sn'         => clean_api_message($trx['sn'] ?? '-'),
                'keterangan' => clean_api_message($trx['message'])
            ]
        ]);
        break;

    default:
        echo json_encode(['status' => false, 'message' => 'Action tidak valid pada Server 1 API']);
        break;
}
