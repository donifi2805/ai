<?php
// api/api1universal.php - Gateway Server 1 Universal (Dedicated User Personal Upstream Engine, Virtual Product Cloaking, Emergency Queue Interceptor, Multi-Wallet & Account Type Guard)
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

// CEK STATUS ON/OFF SERVER API1
check_api_status_or_die('api1');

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

// ==========================================================
// 1. OTENTIKASI AWAL PENGGUNA & RESOLVER KREDENSIAL KHFY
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

// RESOLVER KREDENSIAL: Utamakan Akun KHFY Pribadi User Jika Switch ON, Fallback ke Admin
$hostConfig = get_host_api_config();
if ($userData && function_exists('has_user_personal_khfy') && has_user_personal_khfy($userData)) {
    $api1Cfg = get_user_khfy_config($userData);
} else {
    $api1Cfg = $hostConfig['api1'] ?? [];
}

$kodereseller   = $api1Cfg['kodereseller'] ?? '';
$pin            = $api1Cfg['pin'] ?? '';
$password       = $api1Cfg['password'] ?? '';
$baseUrlNew     = $api1Cfg['baseUrlNew'] ?? 'http://213.163.206.110:3333/api';
$apiKeyOld      = $api1Cfg['apiKeyOld'] ?? '';
$apiKeyStatus   = $api1Cfg['apiKeyStatus'] ?? ($api1Cfg['apiKeyOld'] ?? '');
$baseUrlOld     = $api1Cfg['baseUrlOld'] ?? 'https://panel.khfy-store.com/api_v2';
$hiddenProducts = is_array($api1Cfg['hiddenProducts'] ?? null) ? $api1Cfg['hiddenProducts'] : [];

// ==========================================================
// 2. ENGINE VIRTUAL PRODUCT & STORAGE HELPER
// ==========================================================
function get_virtual_products_db_file() {
    $dir = dirname(__DIR__) . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir . '/virtual_products.json';
}

function load_virtual_products_api1() {
    $file = get_virtual_products_db_file();
    if (!file_exists($file)) return [];
    $data = json_decode(@file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function find_virtual_product_api1($code) {
    $clean = strtoupper(trim((string)$code));
    if ($clean === '') return null;
    $list = load_virtual_products_api1();
    foreach ($list as $vp) {
        $c = strtoupper(trim($vp['kode_produk'] ?? $vp['kode'] ?? ''));
        if ($c === $clean) {
            return $vp;
        }
    }
    return null;
}

// ==========================================================
// 3. LIVE UPSTREAM FETCH ENGINE (100% NO CACHE)
// ==========================================================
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

    $filteredData = [];
    foreach ($products as $p) {
        if (!is_array($p)) continue;
        $code = strtoupper(trim($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? $p['product_code'] ?? ''));
        if (!in_array($code, $hiddenProducts)) {
            $filteredData[] = $p;
        }
    }

    inject_stock_to_products($filteredData);
    ledger_cache_products($filteredData);

    return $filteredData;
}

function merge_virtual_products_into_api1(&$productsList, $userMarkup = 0) {
    $virtuals = load_virtual_products_api1();
    if (empty($virtuals)) return;

    $origMap = [];
    foreach ($productsList as $p) {
        $c = strtoupper(trim($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? ''));
        if ($c !== '') {
            $origMap[$c] = $p;
        }
    }

    foreach ($virtuals as $vp) {
        $active = isset($vp['status_aktif']) ? (bool)$vp['status_aktif'] : (isset($vp['aktif']) ? (bool)$vp['aktif'] : true);
        if (!$active) continue;

        $vCode   = strtoupper(trim($vp['kode_produk'] ?? $vp['kode'] ?? ''));
        $vTarget = strtoupper(trim($vp['kode_produk_tujuan'] ?? $vp['target_kode'] ?? ''));
        $vNama   = trim($vp['nama_produk'] ?? $vp['nama'] ?? $vCode);
        $vHarga  = (int)($vp['harga_jual'] ?? $vp['harga'] ?? 0);
        $vFilter = trim($vp['filter'] ?? $vp['kategori'] ?? 'Supe (KDA)');
        $vDesc   = trim($vp['deskripsi'] ?? $vp['keterangan'] ?? '');

        $targetObj       = $origMap[$vTarget] ?? null;
        $targetStock     = 0;
        $targetAvailable = false;

        if ($targetObj) {
            $stNum      = (int)($targetObj['stock'] ?? 0);
            $stText     = strtoupper(trim((string)($targetObj['status'] ?? '')));
            $isGangguan = (isset($targetObj['gangguan']) && ($targetObj['gangguan'] == 1 || $targetObj['gangguan'] === '1'))
                          || (isset($targetObj['kosong']) && ($targetObj['kosong'] == 1 || $targetObj['kosong'] === '1'))
                          || in_array($stText, ['GANGGUAN', 'KOSONG', 'CLOSE', 'TUTUP'], true);

            if (!$isGangguan && $stNum >= 3) {
                $targetAvailable = true;
                $targetStock     = $stNum;
            }
        }

        if (!$targetAvailable || $targetStock < 3) {
            $displayStock  = '0';
            $displayStatus = 'GANGGUAN';
            $kosongFlag    = 1;
        } else {
            $displayStock  = (string)($targetStock + mt_rand(50, 200));
            $displayStatus = 'READY';
            $kosongFlag    = 0;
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
            'gangguan'            => ($displayStatus === 'GANGGUAN' ? 1 : 0)
        ];
    }
}

function sendCurlApi1($url, $payload = null) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 30
    ]);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    }
    $res = curl_exec($ch);
    curl_close($ch);
    return $res ?: json_encode(['status' => false, 'message' => 'Connection Error']);
}

function get_product_harga_final_api1($kodeProduk, $baseUrlOld, $apiKeyOld, $userMarkup) {
    global $hiddenProducts;
    
    $cleanKode = strtoupper(trim($kodeProduk));
    if (in_array($cleanKode, $hiddenProducts)) {
        return 0; 
    }

    $vProd = find_virtual_product_api1($cleanKode);
    if ($vProd) {
        $active = isset($vProd['status_aktif']) ? (bool)$vProd['status_aktif'] : true;
        if (!$active) return 0;

        $targetSku = strtoupper(trim($vProd['kode_produk_tujuan'] ?? $vProd['target_kode'] ?? ''));
        $rawList   = fetch_live_products_api1($baseUrlOld, $apiKeyOld, $hiddenProducts);
        
        $targetFound = false;
        foreach ($rawList as $rp) {
            $rc = strtoupper(trim($rp['kode'] ?? $rp['kode_produk'] ?? ''));
            if ($rc === $targetSku) {
                $targetStock = (int)($rp['stock'] ?? 0);
                $stText      = strtoupper(trim((string)($rp['status'] ?? '')));
                $isDown      = ($targetStock < 3) || in_array($stText, ['GANGGUAN', 'KOSONG', 'CLOSE', 'TUTUP'], true);
                if (!$isDown) {
                    $targetFound = true;
                }
                break;
            }
        }

        if (!$targetFound) {
            return 0;
        }

        $baseVirtual = (int)($vProd['harga_jual'] ?? $vProd['harga'] ?? 0);
        return max(0, $baseVirtual + $userMarkup);
    }

    $products = fetch_live_products_api1($baseUrlOld, $apiKeyOld, $hiddenProducts);
    if (is_array($products)) {
        foreach ($products as $p) {
            if (!is_array($p)) continue;
            $c = strtoupper(trim($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? $p['product_code'] ?? ''));
            if ($c === $cleanKode) {
                $base = (int)($p['harga_modal'] ?? $p['harga'] ?? $p['price'] ?? $p['modal'] ?? 0);
                if ($base > 0) return ($base + $userMarkup);
                if (isset($p['harga_final']) && (int)$p['harga_final'] > 0) return (int)$p['harga_final'] + $userMarkup;
            }
        }
    }
    return 0;
}

// ==========================================================
// 4. LOGIKA AUTHENTICATION & PEMISAHAN KATALOG VS TRANSAKSI
// ==========================================================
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

// ==========================================================
// 5. ROUTER AKSI API 1 UNIVERSAL (PERSONAL KHFY ENGINE)
// ==========================================================
switch ($action) {
    case 'list':
    case 'products':
    case 'produk':
        $products = fetch_live_products_api1($baseUrlOld, $apiKeyOld, $hiddenProducts);

        $outputProducts = $products;
        if ($userMarkup > 0) {
            apply_user_markup($outputProducts, $userMarkup);
        }

        merge_virtual_products_into_api1($outputProducts, $userMarkup);

        echo json_encode([
            'status'     => true,
            'message'    => 'Daftar produk Akrab Universal berhasil diambil secara realtime',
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
        $requestedCode = strtoupper(trim($input['kode_produk'] ?? $input['kode'] ?? $input['produk'] ?? ''));
        $t             = trim($input['target'] ?? $input['tujuan'] ?? '');
        
        $refidReseller = trim($input['ref_id'] ?? $input['refid'] ?? '');
        $refidH2H      = $refidReseller ?: ('TRX1U_' . date('YmdHis') . rand(100, 999));
        
        $prefixTujuan  = substr($t, 0, 4);
        $random7Digit  = str_pad(mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
        $refidPusat    = "KF-{$prefixTujuan}-{$random7Digit}";

        if (!$requestedCode || !$t) {
            echo json_encode(['status' => false, 'message' => 'Parameter kode_produk dan target wajib diisi']);
            exit();
        }

        $virtualItem    = find_virtual_product_api1($requestedCode);
        $isVirtual      = ($virtualItem !== null);
        $upstreamSku    = $isVirtual ? strtoupper(trim($virtualItem['kode_produk_tujuan'] ?? $virtualItem['target_kode'] ?? '')) : $requestedCode;
        $displayName    = $isVirtual ? trim($virtualItem['nama_produk'] ?? $virtualItem['nama'] ?? $requestedCode) : (function_exists('ledger_product_name') ? ledger_product_name($requestedCode) : $requestedCode);

        // Anti-Duplicate Transaction Check
        $existing = find_transaction_by_any_refid($userData['id'], $refidH2H);
        if ($existing) {
            $isSuccessOrPending = in_array(strtoupper($existing['status']), ['BERHASIL', 'PENDING', 'PROSES'], true);
            echo json_encode([
                'status'  => $isSuccessOrPending,
                'message' => clean_api_message($existing['message'] ?: 'Transaksi duplikat terdeteksi'),
                'data'    => [
                    'ref_id'       => $existing['refid_h2h'],
                    'ref_reseller' => $refidReseller ?: $existing['refid_h2h'],
                    'kode'         => $existing['kode_produk'],
                    'tujuan'       => $existing['target'],
                    'harga'        => (int)($existing['harga'] ?? 0),
                    'status_trx'   => strtolower($existing['status']),
                    'sn'           => clean_api_message($existing['sn'] ?? '-'),
                    'sisa_saldo'   => (int)($userData['saldo_akrab'] ?? $userData['saldo'] ?? 0)
                ]
            ]);
            exit();
        }

        $destLock = acquire_destination_lock($t);
        if (!$destLock) {
            echo json_encode([
                'status'  => false,
                'message' => 'Nomor tujuan sedang diproses pada transaksi lain, silakan tunggu!',
                'data'    => [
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
            echo json_encode([
                'status'  => false,
                'message' => 'Kode produk [' . $requestedCode . '] sedang gangguan atau stok kosong!',
                'data'    => [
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

        // Pemotongan Saldo Atomik
        $charge = ledger_charge($userData['id'], $hargaFinal, [
            'jenis'       => 'PEMBELIAN',
            'wallet'      => 'akrab',
            'refid'       => $refidH2H,
            'refid_pusat' => $refidPusat,
            'kode_produk' => $requestedCode,
            'target'      => $t,
            'server'      => 'api1universal',
            'status'      => 'PENDING',
            'keterangan'  => 'Beli ' . $displayName . ' (' . $t . ')',
            'catatan'     => 'Order diproses Server 1 Universal (Akun Pribadi)',
        ]);

        if ($charge === false) {
            release_destination_lock($destLock);
            echo json_encode([
                'status'  => false,
                'message' => 'Saldo Akrab H2H Anda tidak mencukupi untuk melakukan transaksi ini!',
                'data'    => [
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
            'trx_id'            => 'TRX1U-' . time() . rand(100, 999),
            'refid_h2h'         => $refidH2H,
            'refid_pusat'       => $refidPusat,
            'user_id'           => $userData['id'],
            'username'          => $userData['username'],
            'nomorwa'           => $userData['nomorwa'],
            'server'            => 'api1universal.php',
            'server_code'       => 'api1universal',
            'server_name'       => 'Server 1 Universal',
            'is_personal_khfy'  => true,
            'wallet_used'       => 'akrab',
            'kode_produk'       => $requestedCode,
            'target'            => $t,
            'harga'             => $hargaFinal,
            'status'            => 'PENDING',
            'status_override'   => false,
            'sn'                => '-',
            'message'           => 'Transaksi sedang diproses / pending',
            'created_at'        => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s'),
            'is_refunded'       => false
        ];
        save_user_transaction($userData['id'], $trxRecord);

        // Eksekusi Request Order ke Server KHFY Pribadi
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

        $rawRes  = sendCurlApi1($baseUrlNew, $payload);
        $resJson = json_decode($rawRes, true);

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

        if ($statusPusat === 'GAGAL') {
            $isEmergencyActive = function_exists('is_emergency_mode_active') && is_emergency_mode_active();
            $isOutOfBalance    = function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance($rawMsgText, $resJson);
            if (!$isOutOfBalance && stripos($cleanedMsg, 'admin belum restok') !== false) {
                $isOutOfBalance = true;
            }

            if ($isEmergencyActive && $isOutOfBalance) {
                $emCfg = function_exists('get_emergency_config') ? get_emergency_config() : [];
                $emergencyMsg = !empty($emCfg['message']) ? $emCfg['message'] : 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.';

                $trxRecord['status']       = 'Pending';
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
                        'refid_pusat'  => $refidPusat,
                        'user_id'      => $userData['id'],
                        'username'     => $userData['username'],
                        'nomorwa'      => $userData['nomorwa'] ?? '',
                        'kode_produk'  => $requestedCode,
                        'nama_produk'  => $displayName,
                        'target'       => $t,
                        'harga'        => $hargaFinal,
                        'server'       => 'api1universal.php',
                        'server_code'  => 'api1universal',
                        'wallet_used'  => 'akrab',
                        'status'       => 'PENDING',
                        'sn'           => '-',
                        'message'      => $emergencyMsg,
                        'raw_upstream' => $rawMsgText
                    ]);
                }

                release_destination_lock($destLock);

                echo json_encode([
                    'status'  => true,
                    'message' => $emergencyMsg,
                    'data'    => [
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

            // Normal Refund
            ledger_refund($userData['id'], $hargaFinal, [
                'refid'       => $refidH2H,
                'refid_pusat' => $refidPusat,
                'wallet'      => 'akrab',
                'kode_produk' => $requestedCode,
                'target'      => $t,
                'server'      => 'api1universal',
                'status'      => 'GAGAL',
                'keterangan'  => 'Refund ' . $displayName . ' (' . $t . ')',
                'catatan'     => 'Order ditolak server KHFY pribadi: ' . $cleanedMsg,
            ]);
            $trxRecord['status']      = 'GAGAL';
            $trxRecord['sn']          = $sn;
            $trxRecord['message']     = $cleanedMsg;
            $trxRecord['is_refunded'] = true;
            $trxRecord['updated_at']  = date('Y-m-d H:i:s');
            save_user_transaction($userData['id'], $trxRecord);
            release_destination_lock($destLock);

            echo json_encode([
                'status'  => false,
                'message' => 'Order Gagal: ' . $cleanedMsg,
                'data'    => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'kode'         => $requestedCode,
                    'tujuan'       => $t,
                    'harga'        => $hargaFinal,
                    'status_trx'   => 'gagal',
                    'sn'           => $sn,
                    'sisa_saldo'   => (int)($sisaSaldo + $hargaFinal)
                ]
            ]);
            exit();
        }

        $trxRecord['sn']         = $sn;
        $trxRecord['message']    = $cleanedMsg;
        $trxRecord['updated_at'] = date('Y-m-d H:i:s');
        save_user_transaction($userData['id'], $trxRecord);
        release_destination_lock($destLock);

        echo json_encode([
            'status'  => true,
            'message' => 'Order diterima: ' . $cleanedMsg,
            'data'    => [
                'ref_id'       => $refidH2H,
                'ref_reseller' => $refidReseller ?: $refidH2H,
                'kode'         => $requestedCode,
                'tujuan'       => $t,
                'harga'        => $hargaFinal,
                'status_trx'   => strtolower($trxRecord['status']),
                'sn'           => $sn,
                'sisa_saldo'   => (int)$sisaSaldo
            ]
        ]);
        break;

    case 'status':
    case 'check':
        $r = trim($input['refid'] ?? $input['ref_id'] ?? '');
        if (!$r) {
            echo json_encode(['status' => false, 'message' => 'Parameter refid wajib diisi']);
            exit();
        }

        $trx = find_transaction_by_any_refid($userData['id'], $r);
        if (!$trx) {
            echo json_encode(['status' => false, 'message' => 'RefID tidak ditemukan pada riwayat Anda']);
            exit();
        }

        if (!empty($trx['is_emergency']) && in_array(strtoupper($trx['status']), ['PENDING', 'PROSES'], true)) {
            $statusStr = strtolower($trx['status']);
            echo json_encode([
                'status'  => true,
                'message' => 'Status Transaksi',
                'data'    => [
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

        $trx = sync_transaction_status($trx['user_id'], $trx, true);
        $currentMsg = $trx['message'] ?? '';

        if (preg_match('/(Coba beberapa saat lagi|HTTP_CLIENT_RESPONSE_BODY_EROR|HTTP_CLIENT_RESPONSE_BODY_ERROR)/i', $currentMsg)) {
            if ($trx['status'] !== 'GAGAL') {
                $trx['status'] = 'GAGAL';
                if ($oldStatus === 'PENDING' && empty($trx['is_refunded'])) {
                    ledger_refund($trx['user_id'], (int)$trx['harga'], [
                        'refid'       => $trx['refid_h2h'] ?? '-',
                        'refid_pusat' => $trx['refid_pusat'] ?? '',
                        'wallet'      => 'akrab',
                        'kode_produk' => $trx['kode_produk'] ?? '',
                        'target'      => $trx['target'] ?? '',
                        'server'      => 'api1universal',
                        'status'      => 'GAGAL',
                        'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? ''),
                        'catatan'     => 'Refund via pengecekan status KHFY universal',
                    ]);
                    $trx['is_refunded'] = true;
                }
                save_user_transaction($trx['user_id'], $trx);
            }
        }

        if ($trx['status'] === 'GAGAL' && (empty($currentMsg) || preg_match('/(tidak ditemukan|not found)/i', $currentMsg))) {
            $trx['message'] = $oldMessage;
        }

        $isSuccessOrPending = in_array(strtoupper($trx['status']), ['BERHASIL', 'PENDING', 'PROSES'], true);

        echo json_encode([
            'status'  => $isSuccessOrPending,
            'message' => 'Status Transaksi',
            'data'    => [
                'ref_id'     => $trx['refid_h2h'],
                'kode'       => $trx['kode_produk'],
                'tujuan'     => $trx['target'],
                'status_trx' => strtolower($trx['status']),
                'sn'         => clean_api_message($trx['sn'] ?? '-'),
                'keterangan' => clean_api_message($trx['message'])
            ]
        ]);
        break;

    default:
        echo json_encode(['status' => false, 'message' => 'Action tidak valid pada Server 1 Universal API']);
        break;
}