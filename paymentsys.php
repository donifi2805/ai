<?php
// public_html/api/paymentsys.php - Dedicated Direct Purchase Gateway Executor (E2EE Dynamic Session Edition, Multi-Wallet Balance Synchronizer with API 1, 2, 3 & 4 Isolation, Smart MSISDN Detector & Telegram Channel Trx Auto-Notification Hub)
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY, X-Client-Secure, X-Session-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// PATH CORE: auth_helper berada di dalam sysdatabase/
if (file_exists(__DIR__ . '/sysdatabase/auth_helper.php')) {
    require_once __DIR__ . '/sysdatabase/auth_helper.php';
} elseif (file_exists(dirname(__DIR__) . '/api/sysdatabase/auth_helper.php')) {
    require_once dirname(__DIR__) . '/api/sysdatabase/auth_helper.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (function_exists('dt17_respond')) {
        dt17_respond(['status' => false, 'message' => 'Method Not Allowed.'], 405);
    } else {
        http_response_code(405);
        echo json_encode(['status' => false, 'message' => 'Method Not Allowed.']);
        exit;
    }
}

// Parser Input JSON / POST dengan auto-unwrap
$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;

if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
$apiKey  = trim($headers['X-API-KEY'] ?? $input['api_key'] ?? '');

if (empty($apiKey)) {
    if (function_exists('dt17_respond')) {
        dt17_respond([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => 'Akses Ditolak: Akun Anda belum diverifikasi oleh Admin. Silakan hubungi Admin untuk verifikasi token transaksi!'
        ], 403);
    } else {
        http_response_code(403);
        echo json_encode([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => 'Akses Ditolak: Akun Anda belum diverifikasi oleh Admin. Silakan hubungi Admin untuk verifikasi token transaksi!'
        ]);
        exit;
    }
}

// 1. Validasi Akun berdasarkan API Key & Status Otorisasi Admin
$user = validate_api_key($apiKey);
if (!$user || !is_user_verified_by_admin($user)) {
    if (function_exists('dt17_respond')) {
        dt17_respond([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => 'Akses Ditolak: Akun Anda belum diverifikasi oleh Admin. Silakan hubungi Admin untuk verifikasi token transaksi!'
        ], 403);
    } else {
        http_response_code(403);
        echo json_encode([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => 'Akses Ditolak: Akun Anda belum diverifikasi oleh Admin. Silakan hubungi Admin untuk verifikasi token transaksi!'
        ]);
        exit;
    }
}

if (!empty($user['is_blocked']) || ($user['status'] ?? '') === 'blocked' || ($user['status'] ?? '') === 'suspended') {
    if (function_exists('dt17_respond')) {
        dt17_respond(['status' => false, 'message' => 'Akses Ditolak: Akun Anda sedang ditangguhkan. Silakan hubungi Admin.'], 403);
    } else {
        http_response_code(403);
        echo json_encode(['status' => false, 'message' => 'Akses Ditolak: Akun Anda sedang ditangguhkan. Silakan hubungi Admin.']);
        exit;
    }
}

/**
 * Detektor & Normalisasi Nomor Handphone Indonesia (628xxx / +628xxx -> 08xxx)
 * Aman untuk ID Pelanggan (PLN, PDAM, BPJS, Game, dll)
 */
function dt17_normalize_phone_target($rawTarget, $kodeProduk = '') {
    $rawTarget = trim((string)$rawTarget);
    if ($rawTarget === '') {
        return $rawTarget;
    }

    // Lindungi produk tagihan/ID pelanggan
    $cUp = strtoupper(trim((string)$kodeProduk));
    if ($cUp !== '') {
        $nonPhonePrefixes = [
            'PLN', 'BBS', 'BPJS', 'PDAM', 'PAM', 'PBB', 'SAMSAT', 'PKB',
            'TV', 'NET', 'WIFI', 'INDIHOME', 'TELKOM', 'FIN', 'FIF', 'WOM',
            'ADIRA', 'BAF', 'MCF', 'MAF', 'INQ', 'CEK', 'BYR'
        ];
        foreach ($nonPhonePrefixes as $prefix) {
            if (strpos($cUp, $prefix) === 0) {
                return $rawTarget;
            }
        }
        if (strpos($cUp, 'CEK') !== false || strpos($cUp, 'BYR') !== false || strpos($cUp, 'INQ') !== false) {
            return $rawTarget;
        }
    }

    // Jika mengandung huruf atau pemisah non-telepon, pertahankan asli
    if (!preg_match('/^[\+\d\s\-\.]+$/', $rawTarget)) {
        return $rawTarget;
    }

    $digits = preg_replace('/\D+/', '', $rawTarget);

    // Deteksi MSISDN Indonesia berawalan 628
    if (preg_match('/^62(8[1-9][0-9]{7,11})$/', $digits, $matches)) {
        return '0' . $matches[1];
    }

    // Format 08 dengan spasi/strip
    if (preg_match('/^08[1-9][0-9]{7,11}$/', $digits)) {
        return $digits;
    }

    return $rawTarget;
}

$action       = trim((string)($input['action'] ?? 'order'));
$kodeProduk   = trim((string)($input['kode_produk'] ?? $input['kode'] ?? ''));
$rawTarget    = trim((string)($input['target'] ?? $input['tujuan'] ?? ''));
$target       = dt17_normalize_phone_target($rawTarget, $kodeProduk);
$refId        = trim((string)($input['refid'] ?? $input['ref_id'] ?? ''));
$api          = strtolower(trim((string)($input['api'] ?? '')));
$qty          = isset($input['qty']) ? (int)$input['qty'] : 0;
$paymentToken = trim((string)($input['payment_token'] ?? ''));

if ($api === 'api1v2') {
    $api = 'api1';
} elseif ($api === 'ics') {
    $api = 'api3';
}

if ($action === 'order' || $action === 'inquiry') {
    if (empty($kodeProduk) || empty($target)) {
        if (function_exists('dt17_respond')) {
            dt17_respond(['status' => false, 'message' => 'Kode produk dan nomor tujuan wajib diisi!'], 400);
        } else {
            http_response_code(400);
            echo json_encode(['status' => false, 'message' => 'Kode produk dan nomor tujuan wajib diisi!']);
            exit;
        }
    }
} elseif ($action === 'bayar') {
    if (empty($paymentToken)) {
        if (function_exists('dt17_respond')) {
            dt17_respond(['status' => false, 'message' => 'Payment token wajib diisi untuk pelunasan tagihan!'], 400);
        } else {
            http_response_code(400);
            echo json_encode(['status' => false, 'message' => 'Payment token wajib diisi untuk pelunasan tagihan!']);
            exit;
        }
    }
}

if (empty($refId)) {
    $refId = 'TRX_' . date('YmdHis') . '_' . rand(100, 999);
}

// 2. DETEKSI ROUTER PROVIDER API JIKA PARAMETER 'api' KOSONG
if (empty($api)) {
    $cUp = strtoupper($kodeProduk);

    // Periksa apakah kode ini terdaftar di database Produk Buatan (selalu milik api1)
    $isVirtual = false;
    $vFile = dirname(__DIR__) . '/data_private/virtual_products.json';
    if (file_exists($vFile)) {
        $vList = json_decode(@file_get_contents($vFile), true);
        if (is_array($vList)) {
            foreach ($vList as $vp) {
                $codeInDb = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
                if ($codeInDb === $cUp) {
                    $isVirtual = true;
                    break;
                }
            }
        }
    }

    $allowedApis = function_exists('get_user_allowed_apis') ? get_user_allowed_apis($user) : ($user['allowed_apis'] ?? ['api1']);

    if ($isVirtual) {
        $api = 'api1';
    } elseif (strpos($cUp, 'KJ') === 0 || strpos($cUp, 'KAJE') === 0) {
        $api = 'api2';
    } elseif (strpos($cUp, 'PLN') === 0 || strpos($cUp, 'BBS') === 0 || strpos($cUp, 'BPJS') === 0 || strpos($cUp, 'PAM') === 0 || strpos($cUp, 'BYR') !== false || strpos($cUp, 'CEK') !== false || strpos($cUp, 'INQ') !== false || (strpos($cUp, 'C') === 0 && strlen($cUp) > 3)) {
        $api = 'api4';
    } elseif (strpos($cUp, 'XLA') === 0 || strpos($cUp, 'XDA') === 0 || strpos($cUp, 'XVIP') === 0 || 
              strpos($cUp, 'XCA') === 0 || strpos($cUp, 'XCF') === 0 || strpos($cUp, 'XLB') === 0 || 
              strpos($cUp, 'AX') === 0 || strpos($cUp, 'AIGO') === 0) {
        if (in_array('api2', $allowedApis, true) && !in_array('api1', $allowedApis, true)) {
            $api = 'api2';
        } else {
            $api = 'api1';
        }
    } else {
        $api = in_array('api1', $allowedApis, true) ? 'api1' : (in_array('api2', $allowedApis, true) ? 'api2' : (in_array('api3', $allowedApis, true) ? 'api3' : 'api4'));
    }
}

// 3. Validasi hak akses tipe akun terhadap provider yang dituju
$perm = check_user_api_permission($user, $api);
if (!$perm['allowed']) {
    if (function_exists('dt17_respond')) {
        dt17_respond([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => $perm['message']
        ], 403);
    } else {
        http_response_code(403);
        echo json_encode([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => $perm['message']
        ]);
        exit;
    }
}

// Siapkan payload untuk diteruskan ke Gateway Sentral H2H
$gatewayPayload = [
    'action'      => $action,
    'api'         => $api,
    'api_key'     => $apiKey,
    'refid'       => $refId
];

if ($action === 'order' || $action === 'inquiry') {
    $gatewayPayload['kode_produk'] = $kodeProduk;
    $gatewayPayload['target']      = $target;
    if ($qty > 0) {
        $gatewayPayload['qty'] = $qty;
    }
} elseif ($action === 'bayar') {
    $gatewayPayload['payment_token'] = $paymentToken;
}

// 4. Eksekusi Order ke gateway sentral H2H (api.php di root)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseDir  = preg_replace('#/api$#i', '', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'));
$apiUrl   = $protocol . $host . ($baseDir ? $baseDir : '') . '/api.php';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => $apiUrl,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($gatewayPayload),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 45,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-API-KEY: ' . $apiKey,
        'X-Client-Secure: 1'
    ]
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr) {
    if (function_exists('dt17_respond')) {
        dt17_respond([
            'status'  => false,
            'message' => 'Gagal menghubungi gateway transaksi H2H: ' . $curlErr
        ], 500);
    } else {
        http_response_code(500);
        echo json_encode([
            'status'  => false,
            'message' => 'Gagal menghubungi gateway transaksi H2H: ' . $curlErr
        ]);
        exit;
    }
}

$result = json_decode((string)$response, true);
if (!is_array($result)) {
    if (function_exists('dt17_respond')) {
        dt17_respond(['status' => false, 'message' => 'Respon gateway tidak valid: ' . substr((string)$response, 0, 150)], $httpCode ?: 200);
    } else {
        http_response_code($httpCode ?: 200);
        echo $response;
        exit;
    }
}

// AUTO-TRIGGER NOTIFIKASI TRANSAKSI PRODUK BERHASIL KE TELEGRAM
$trxStatus = strtoupper((string)($result['trx_status'] ?? ($result['data']['status_trx'] ?? '')));
$isTrxSuccess = (!empty($result['status']) && ($trxStatus === 'BERHASIL' || $trxStatus === 'SUKSES'));

if ($isTrxSuccess && ($action === 'order' || $action === 'bayar')) {
    $resData    = $result['data'] ?? [];
    $prodName   = $resData['nama_produk'] ?? ($resData['produk'] ?? ($resData['kode'] ?? $kodeProduk));
    $targetNum  = $resData['tujuan'] ?? ($resData['target'] ?? $target);
    $priceVal   = (int)($resData['harga'] ?? 0);
    $finalRefId = $resData['refid_server'] ?? ($resData['ref_id'] ?? $refId);

    $isTopup = (
        $kodeProduk === 'SALDO' ||
        $kodeProduk === 'TOPUP_DEDICATED' ||
        strpos((string)$finalRefId, 'TP-') === 0 ||
        strpos((string)$finalRefId, 'TP1_') === 0
    );

    if (!$isTopup && function_exists('dt17_send_telegram_trx_notif')) {
        dt17_send_telegram_trx_notif([
            'product' => $prodName,
            'target'  => $targetNum,
            'price'   => $priceVal,
            'trx_id'  => $finalRefId,
            'waktu'   => function_exists('dt17_format_indo_datetime') ? dt17_format_indo_datetime(time()) : date('d F Y | H:i:s')
        ]);
    }
}

// 5. Segarkan data saldo pengguna secara akurat sesuai dompet server yang ditransaksikan
$userDir = resolve_user_dir_by_id($user['id']);
if ($userDir) {
    $uRefreshed = read_user_from_dir($userDir);
    if ($uRefreshed) {
        $accType = strtolower((string)($uRefreshed['account_type'] ?? 'agen_akrab'));

        if (in_array($accType, ['all', 'super', 'shared', 'akrab_api2_ppob'], true)) {
            $currentSaldo = (int)($uRefreshed['saldo'] ?? $uRefreshed['saldo_akrab'] ?? $uRefreshed['saldo_api2'] ?? $uRefreshed['saldo_api3'] ?? $uRefreshed['saldo_ppob'] ?? 0);
        } elseif ($api === 'api2' || $accType === 'api2' || $accType === 'kaje') {
            $currentSaldo = (int)($uRefreshed['saldo_api2'] ?? 0);
        } elseif ($api === 'api3' || $accType === 'api3' || $accType === 'ics') {
            $currentSaldo = (int)($uRefreshed['saldo_api3'] ?? 0);
        } elseif ($api === 'api4' || $accType === 'ppob') {
            $currentSaldo = (int)($uRefreshed['saldo_ppob'] ?? 0);
        } else {
            $currentSaldo = (int)($uRefreshed['saldo_akrab'] ?? $uRefreshed['saldo'] ?? 0);
        }

        if (isset($result['data']) && is_array($result['data'])) {
            $result['data']['sisa_saldo']  = $currentSaldo;
            $result['data']['saldo_akrab'] = (int)($uRefreshed['saldo_akrab'] ?? 0);
            $result['data']['saldo_api2']  = (int)($uRefreshed['saldo_api2'] ?? 0);
            $result['data']['saldo_api3']  = (int)($uRefreshed['saldo_api3'] ?? 0);
            $result['data']['saldo_ppob']  = (int)($uRefreshed['saldo_ppob'] ?? 0);
        }
    }
}

// Kirim respon terenkripsi penuh ke Web Client
if (function_exists('dt17_respond')) {
    dt17_respond($result, $httpCode ?: 200);
} else {
    http_response_code($httpCode ?: 200);
    echo json_encode($result);
    exit;
}