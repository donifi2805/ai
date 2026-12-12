<?php
/**
 * Gateway API KHFY Profile, Topup, Mutasi & History System
 * File: public_html/api/khfy_profile.php
 */

@ini_set('display_errors', '0');
@error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
date_default_timezone_set('Asia/Jakarta');

function respond($status, $message, $data = null) {
    if (ob_get_length()) {
        @ob_clean();
    }
    http_response_code(200);
    echo json_encode([
        'status'  => $status,
        'message' => $message,
        'data'    => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Tangkap Fatal Error agar tidak pernah menghasilkan respon kosong / HTTP 500 mentah
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        if (ob_get_length()) {
            @ob_clean();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(200);
        }
        echo json_encode([
            'status'  => false,
            'message' => 'Fatal PHP Error: ' . $err['message'] . ' (baris ' . $err['line'] . ')',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE);
    }
});

// Pastikan ekstensi cURL aktif di server
if (!function_exists('curl_init')) {
    respond(false, 'Ekstensi PHP cURL belum aktif di server hosting. Aktifkan ekstensi "curl" pada menu Select PHP Version di cPanel.');
}

// Cek apakah ada override kredensial (misalnya untuk uji koneksi akun KHFY Mitra Dedicated)
$overrideMemberId = isset($_POST['kodereseller']) ? trim($_POST['kodereseller']) : (isset($_GET['kodereseller']) ? trim($_GET['kodereseller']) : '');
if ($overrideMemberId === '') {
    $overrideMemberId = isset($_POST['member_id']) ? trim($_POST['member_id']) : (isset($_GET['member_id']) ? trim($_GET['member_id']) : '');
}
$overridePassword = isset($_POST['password']) ? trim($_POST['password']) : (isset($_GET['password']) ? trim($_GET['password']) : '');
$overridePin      = isset($_POST['pin']) ? trim($_POST['pin']) : (isset($_GET['pin']) ? trim($_GET['pin']) : '');

if ($overrideMemberId !== '' && $overridePassword !== '' && $overridePin !== '') {
    $memberId = $overrideMemberId;
    $password = $overridePassword;
    $pin      = $overridePin;
} else {
    // 1. Baca Konfigurasi apikeyhost.json
    $jsonPath = __DIR__ . '/apikeyhost.json';
    if (!file_exists($jsonPath)) {
        respond(false, 'File konfigurasi apikeyhost.json tidak ditemukan di ' . __DIR__);
    }

    $rawJson = @file_get_contents($jsonPath);
    if ($rawJson === false || trim($rawJson) === '') {
        respond(false, 'Gagal membaca isi file apikeyhost.json (periksa izin file/chmod).');
    }

    $config = json_decode($rawJson, true);
    if (!is_array($config) || !isset($config['api1'])) {
        respond(false, 'Struktur konfigurasi api1 di apikeyhost.json tidak valid.');
    }

    $api1     = $config['api1'];
    $memberId = isset($api1['kodereseller']) ? trim($api1['kodereseller']) : '';
    $password = isset($api1['password']) ? trim($api1['password']) : '';
    $pin      = isset($api1['pin']) ? trim($api1['pin']) : '';
}

if (empty($memberId) || empty($password) || empty($pin)) {
    respond(false, 'Kredensial KHFY (kodereseller, password, pin) belum lengkap.');
}

// Path Penyimpanan Riwayat Topup Berhasil
$historyFile = __DIR__ . '/khfy_topup_history.json';

// Helper ringkas potongan respon mentah untuk diagnostik
function snippetRaw($raw, $limit = 180) {
    $clean = trim(preg_replace('/\s+/', ' ', strip_tags((string)$raw)));
    if ($clean === '') {
        return '(kosong)';
    }
    return mb_strlen($clean) > $limit ? mb_substr($clean, 0, $limit) . '...' : $clean;
}

// 2. Fungsi Login Otomatis KHFY
function doKhfyLogin($memberId, $password, $pin) {
    $url = 'https://panel.khfy-store.com/api_v2/login';
    $postData = http_build_query([
        'member_id' => $memberId,
        'password'  => $password,
        'pin'       => $pin
    ]);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $postData,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_ENCODING       => '',
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json, text/plain, */*',
            'Origin: https://panel.khfy-store.com',
            'Referer: https://panel.khfy-store.com/v2/login.html',
            'sec-ch-ua-platform: "Android"',
            'sec-ch-ua-mobile: ?1',
            'User-Agent: Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Mobile Safari/537.36'
        ]
    ]);

    $response = curl_exec($ch);
    $err      = curl_error($ch);
    $errno    = curl_errno($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        return [
            'ok'        => false,
            'message'   => 'Curl Error Login (#' . $errno . '): ' . $err,
            'http_code' => $httpCode
        ];
    }

    if ($response === false || trim((string)$response) === '') {
        return [
            'ok'        => false,
            'message'   => 'Server KHFY mengembalikan respon kosong (HTTP ' . $httpCode . '). Kemungkinan IP server diblokir firewall/Cloudflare upstream.',
            'http_code' => $httpCode
        ];
    }

    $json = json_decode($response, true);
    if (!is_array($json)) {
        return [
            'ok'        => false,
            'message'   => 'Respon server login bukan JSON valid (HTTP ' . $httpCode . '): ' . snippetRaw($response),
            'http_code' => $httpCode,
            'raw'       => snippetRaw($response, 400)
        ];
    }

    return $json;
}

// 3. Fungsi Ambil Mutasi dari Upstream KHFY
function fetchKhfyMutasi($token, $startDate, $lastDate) {
    $url = 'https://panel.khfy-store.com/api_v2/mutasi?start_date=' . urlencode($startDate) . '&last_date=' . urlencode($lastDate) . '&token=' . urlencode($token);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_ENCODING       => '',
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'Origin: https://panel.khfy-store.com',
            'Referer: https://panel.khfy-store.com/v2/dashboard.html',
            'sec-ch-ua-platform: "Android"',
            'sec-ch-ua-mobile: ?1',
            'User-Agent: Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Mobile Safari/537.36'
        ]
    ]);

    $response = curl_exec($ch);
    $err      = curl_error($ch);
    $errno    = curl_errno($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        return [
            'ok'        => false,
            'message'   => 'Curl Error Mutasi (#' . $errno . '): ' . $err,
            'http_code' => $httpCode
        ];
    }

    if ($response === false || trim((string)$response) === '') {
        return [
            'ok'        => false,
            'message'   => 'Respon mutasi kosong dari upstream (HTTP ' . $httpCode . ').',
            'http_code' => $httpCode
        ];
    }

    $json = json_decode($response, true);
    if (!is_array($json)) {
        return [
            'ok'        => false,
            'message'   => 'Respon mutasi bukan format JSON valid (HTTP ' . $httpCode . '): ' . snippetRaw($response),
            'http_code' => $httpCode,
            'raw'       => snippetRaw($response, 400)
        ];
    }

    return $json;
}

// 3b. Fungsi Ambil Riwayat Transaksi Pusat dari Upstream KHFY (/api_v2/history)
function fetchKhfyHistory($token, $startDate, $lastDate) {
    $url = 'https://panel.khfy-store.com/api_v2/history?start_date=' . urlencode($startDate) . '&last_date=' . urlencode($lastDate) . '&token=' . urlencode($token);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_ENCODING       => '',
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_HTTPHEADER     => [
            'pragma: no-cache',
            'cache-control: no-cache',
            'sec-ch-ua-platform: "Android"',
            'User-Agent: Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Mobile Safari/537.36',
            'sec-ch-ua: "Not-A.Brand";v="99", "Google Chrome";v="157", "Chromium";v="157"',
            'sec-ch-ua-mobile: ?1',
            'Accept: */*',
            'sec-fetch-site: same-origin',
            'sec-fetch-mode: cors',
            'sec-fetch-dest: empty',
            'Referer: https://panel.khfy-store.com/v2/history.html',
            'Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
            'priority: u=1, i'
        ]
    ]);

    $response = curl_exec($ch);
    $err      = curl_error($ch);
    $errno    = curl_errno($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        return [
            'ok'        => false,
            'message'   => 'Curl Error History (#' . $errno . '): ' . $err,
            'http_code' => $httpCode
        ];
    }

    if ($response === false || trim((string)$response) === '') {
        return [
            'ok'        => false,
            'message'   => 'Respon history kosong dari upstream (HTTP ' . $httpCode . ').',
            'http_code' => $httpCode
        ];
    }

    $json = json_decode($response, true);
    if (!is_array($json)) {
        return [
            'ok'        => false,
            'message'   => 'Respon history bukan format JSON valid (HTTP ' . $httpCode . '): ' . snippetRaw($response),
            'http_code' => $httpCode,
            'raw'       => snippetRaw($response, 400)
        ];
    }

    return $json;
}

// 4. Router Action
$action = isset($_GET['action']) ? trim($_GET['action']) : (isset($_POST['action']) ? trim($_POST['action']) : 'profile');

if ($action === 'profile') {
    $loginResult = doKhfyLogin($memberId, $password, $pin);

    if (empty($loginResult['ok'])) {
        respond(false, isset($loginResult['message']) ? $loginResult['message'] : 'Gagal login ke portal KHFY.', $loginResult);
    }

    $token       = isset($loginResult['token']) ? $loginResult['token'] : '';
    $providerMsg = isset($loginResult['provider']['msg']) ? $loginResult['provider']['msg'] : '';

    $username     = '-';
    $saldo        = '0';
    $saldoNumeric = 0;
    $kodereseller = $memberId;
    $rawTimestamp = '';

    if (preg_match('/Yth\.?\s*([^,]+)/i', $providerMsg, $mUser)) {
        $username = trim($mUser[1]);
    }
    if (preg_match('/kodereseller\s+([^,]+)/i', $providerMsg, $mKode)) {
        $kodereseller = trim($mKode[1]);
    }
    if (preg_match('/Saldo\s+Rp\.?\s*([0-9.,]+)/i', $providerMsg, $mSaldo)) {
        $saldo        = rtrim(trim($mSaldo[1]), ',');
        $saldoNumeric = (int)str_replace([',', '.'], '', $saldo);
    }
    if (preg_match('/@\s*([0-9\-: ]+)/i', $providerMsg, $mTime)) {
        $rawTimestamp = trim($mTime[1]);
    }

    respond(true, 'Profil KHFY berhasil dimuat', [
        'username'      => $username,
        'kodereseller'  => $kodereseller,
        'saldo'         => 'Rp ' . $saldo,
        'saldo_numeric' => $saldoNumeric,
        'timestamp'     => $rawTimestamp,
        'provider_msg'  => $providerMsg,
        'token'         => $token
    ]);

} elseif ($action === 'history') {
    $defaultDate = date('Y-m-d');
    $startDate   = isset($_GET['start_date']) && !empty($_GET['start_date']) ? trim($_GET['start_date']) : (isset($_POST['start_date']) && !empty($_POST['start_date']) ? trim($_POST['start_date']) : $defaultDate);
    $lastDate    = isset($_GET['last_date']) && !empty($_GET['last_date']) ? trim($_GET['last_date']) : (isset($_POST['last_date']) && !empty($_POST['last_date']) ? trim($_POST['last_date']) : $defaultDate);
    $passedToken = isset($_GET['token']) ? trim($_GET['token']) : (isset($_POST['token']) ? trim($_POST['token']) : '');

    $token      = $passedToken;
    $resHistory = null;

    // Jika token dari profile tersedia, pakai langsung; jika gagal/expired otomatis generate token baru via login
    if (!empty($token)) {
        $resHistory = fetchKhfyHistory($token, $startDate, $lastDate);
    }

    if (empty($resHistory) || empty($resHistory['ok'])) {
        $loginResult = doKhfyLogin($memberId, $password, $pin);
        if (empty($loginResult['ok']) || empty($loginResult['token'])) {
            $errMsg = isset($loginResult['message']) ? $loginResult['message'] : 'Gagal mengambil token otentikasi riwayat KHFY.';
            respond(false, $errMsg, $loginResult);
        }
        $token      = $loginResult['token'];
        $resHistory = fetchKhfyHistory($token, $startDate, $lastDate);
    }

    if (empty($resHistory['ok'])) {
        respond(false, isset($resHistory['message']) ? $resHistory['message'] : 'Gagal memuat riwayat transaksi KHFY.', $resHistory);
    }

    $listHistory = isset($resHistory['data']) && is_array($resHistory['data']) ? $resHistory['data'] : [];

    respond(true, 'Riwayat transaksi KHFY berhasil dimuat', [
        'start_date' => $startDate,
        'last_date'  => $lastDate,
        'token'      => $token,
        'take'       => isset($resHistory['take']) ? $resHistory['take'] : 1000,
        'count'      => isset($resHistory['count']) ? $resHistory['count'] : count($listHistory),
        'data'       => $listHistory
    ]);

} elseif ($action === 'topup') {
    $amount = isset($_GET['amount']) ? (int)$_GET['amount'] : (isset($_POST['amount']) ? (int)$_POST['amount'] : 0);
    if ($amount <= 0) {
        respond(false, 'Nominal topup wajib diisi dan harus lebih dari 0.');
    }

    $loginResult = doKhfyLogin($memberId, $password, $pin);
    if (empty($loginResult['ok']) || empty($loginResult['token'])) {
        $errMsg = isset($loginResult['message']) ? $loginResult['message'] : 'Gagal mengambil token sesi transaksi topup KHFY.';
        respond(false, $errMsg, $loginResult);
    }

    $token    = $loginResult['token'];
    $topupUrl = 'https://panel.khfy-store.com/api_v2/topup?amount=' . urlencode((string)$amount) . '&token=' . urlencode($token);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $topupUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_ENCODING       => '',
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'Origin: https://panel.khfy-store.com',
            'Referer: https://panel.khfy-store.com/v2/dashboard.html',
            'sec-ch-ua-platform: "Android"',
            'sec-ch-ua-mobile: ?1',
            'User-Agent: Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Mobile Safari/537.36'
        ]
    ]);

    $resTopup = curl_exec($ch);
    $errTopup = curl_error($ch);
    $errno    = curl_errno($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errTopup) {
        respond(false, 'Curl Error Topup (#' . $errno . '): ' . $errTopup);
    }

    if ($resTopup === false || trim((string)$resTopup) === '') {
        respond(false, 'Server topup KHFY mengembalikan respon kosong (HTTP ' . $httpCode . ').');
    }

    $jsonTopup = json_decode($resTopup, true);
    if (!is_array($jsonTopup)) {
        respond(false, 'Respon server topup bukan format JSON valid (HTTP ' . $httpCode . '): ' . snippetRaw($resTopup), [
            'raw' => snippetRaw($resTopup, 400)
        ]);
    }

    $topupMsg = '';
    if (isset($jsonTopup['data']['msg'])) {
        $topupMsg = $jsonTopup['data']['msg'];
    } elseif (isset($jsonTopup['message'])) {
        $topupMsg = $jsonTopup['message'];
    } elseif (isset($jsonTopup['msg'])) {
        $topupMsg = $jsonTopup['msg'];
    }

    $nominalTransfer    = '';
    $nominalTransferRaw = 0;
    $bankName           = 'BRI';
    $rekening           = '';

    if (preg_match('/nominal\s*:\s*Rp\.?\s*([0-9.,]+)/i', $topupMsg, $mNom)) {
        $nominalTransfer = rtrim(trim($mNom[1]), ',');
    } elseif (preg_match('/transfer\s*Rp\.?\s*([0-9.,]+)/i', $topupMsg, $mNom)) {
        $nominalTransfer = rtrim(trim($mNom[1]), ',');
    } elseif (preg_match('/Rp\.?\s*([0-9]{1,3}(?:[.,][0-9]{3})+)/i', $topupMsg, $mNom)) {
        $nominalTransfer = rtrim(trim($mNom[1]), ',');
    }

    if (!empty($nominalTransfer)) {
        $nominalTransferRaw = (int)str_replace([',', '.'], '', $nominalTransfer);
    }

    $lines = preg_split('/\r\n|\r|\n/', $topupMsg);
    foreach ($lines as $line) {
        $line = trim($line);
        if (preg_match('/^([a-zA-Z0-9_\-]+)\s*:\s*([0-9]{6,30})/i', $line, $mBank)) {
            if (strtolower($mBank[1]) !== 'nominal') {
                $bankName = strtoupper(trim($mBank[1]));
                $rekening = trim($mBank[2]);
                break;
            }
        }
    }

    if (empty($rekening)) {
        if (preg_match('/(?:ke\s+Bank\s+)?([A-Za-z]+)\s*[:\s]+([0-9]{6,30})/i', $topupMsg, $mInlineBank)) {
            $bankName = strtoupper(trim($mInlineBank[1]));
            $rekening = trim($mInlineBank[2]);
        } elseif (preg_match('/([0-9]{8,25})/', $topupMsg, $mRekDigits)) {
            $rekening = trim($mRekDigits[1]);
        }
    }

    if (empty($nominalTransfer) || $nominalTransferRaw <= 0) {
        respond(false, !empty($topupMsg) ? $topupMsg : 'Gagal mengekstrak nominal transfer tiket.', [
            'raw_msg' => $topupMsg,
            'json'    => $jsonTopup
        ]);
    }

    $ticketId = 'TKT-' . date('YmdHis') . '-' . substr(md5(uniqid((string)mt_rand(), true)), 0, 4);

    respond(true, 'Tiket topup berhasil dimuat', [
        'ticket_id'            => $ticketId,
        'nominal_dasar'        => $amount,
        'bank'                 => !empty($bankName) ? $bankName : 'BRI',
        'rekening'             => !empty($rekening) ? $rekening : '600701000029563',
        'nominal_transfer'     => 'Rp ' . $nominalTransfer,
        'nominal_transfer_raw' => $nominalTransferRaw,
        'raw_msg'              => $topupMsg,
        'created_at'           => time(),
        'expired_at'           => time() + 900 // Durasi 15 menit
    ]);

} elseif ($action === 'mutasi') {
    $defaultLast  = date('Y-m-d');
    $defaultStart = date('Y-m-d', strtotime('-3 days'));

    $startDate = isset($_GET['start_date']) && !empty($_GET['start_date']) ? trim($_GET['start_date']) : (isset($_POST['start_date']) && !empty($_POST['start_date']) ? trim($_POST['start_date']) : $defaultStart);
    $lastDate  = isset($_GET['last_date']) && !empty($_GET['last_date']) ? trim($_GET['last_date']) : (isset($_POST['last_date']) && !empty($_POST['last_date']) ? trim($_POST['last_date']) : $defaultLast);

    $loginResult = doKhfyLogin($memberId, $password, $pin);
    if (empty($loginResult['ok']) || empty($loginResult['token'])) {
        $errMsg = isset($loginResult['message']) ? $loginResult['message'] : 'Gagal mengambil token otentikasi mutasi KHFY.';
        respond(false, $errMsg, $loginResult);
    }

    $token     = $loginResult['token'];
    $resMutasi = fetchKhfyMutasi($token, $startDate, $lastDate);

    if (empty($resMutasi['ok'])) {
        respond(false, isset($resMutasi['message']) ? $resMutasi['message'] : 'Gagal memuat mutasi KHFY.', $resMutasi);
    }

    $listMutasi = isset($resMutasi['data']) && is_array($resMutasi['data']) ? $resMutasi['data'] : [];

    respond(true, 'Data mutasi KHFY berhasil dimuat', [
        'start_date' => $startDate,
        'last_date'  => $lastDate,
        'count'      => isset($resMutasi['count']) ? $resMutasi['count'] : count($listMutasi),
        'data'       => $listMutasi
    ]);

} elseif ($action === 'check_topup') {
    $targetAmount = isset($_GET['amount']) ? (int)$_GET['amount'] : (isset($_POST['amount']) ? (int)$_POST['amount'] : 0);
    $createdAt    = isset($_GET['created_at']) ? (int)$_GET['created_at'] : (isset($_POST['created_at']) ? (int)$_POST['created_at'] : time());
    $ticketId     = isset($_GET['ticket_id']) ? trim($_GET['ticket_id']) : (isset($_POST['ticket_id']) ? trim($_POST['ticket_id']) : '');
    $baseAmount   = isset($_GET['base_amount']) ? (int)$_GET['base_amount'] : (isset($_POST['base_amount']) ? (int)$_POST['base_amount'] : 0);

    if ($targetAmount <= 0) {
        respond(false, 'Nominal pencarian topup tidak valid.');
    }

    $now = time();
    if (($now - $createdAt) > 900) {
        respond(true, 'Tiket topup telah kedaluwarsa (lebih dari 15 menit).', [
            'matched' => false,
            'expired' => true
        ]);
    }

    $startDate = date('Y-m-d', $createdAt);
    $lastDate  = date('Y-m-d');

    $loginResult = doKhfyLogin($memberId, $password, $pin);
    if (empty($loginResult['ok']) || empty($loginResult['token'])) {
        $errMsg = isset($loginResult['message']) ? $loginResult['message'] : 'Gagal login untuk cek mutasi topup.';
        respond(false, $errMsg);
    }

    $token     = $loginResult['token'];
    $resMutasi = fetchKhfyMutasi($token, $startDate, $lastDate);

    if (empty($resMutasi['ok']) || empty($resMutasi['data']) || !is_array($resMutasi['data'])) {
        respond(true, 'Menunggu saldo masuk...', ['matched' => false, 'expired' => false]);
    }

    $matchedItem = null;
    foreach ($resMutasi['data'] as $item) {
        $masuk = isset($item['masuk']) ? (int)$item['masuk'] : 0;
        if ($masuk === $targetAmount) {
            $itemTime = isset($item['tgl']) ? strtotime($item['tgl']) : 0;
            if ($itemTime === 0 || $itemTime >= ($createdAt - 120)) {
                $matchedItem = $item;
                break;
            }
        }
    }

    if ($matchedItem !== null) {
        $history = [];
        if (file_exists($historyFile)) {
            $rawH    = @file_get_contents($historyFile);
            $history = json_decode((string)$rawH, true);
            if (!is_array($history)) {
                $history = [];
            }
        }

        $alreadySaved = false;
        foreach ($history as $h) {
            if ((!empty($ticketId) && isset($h['ticket_id']) && $h['ticket_id'] === $ticketId) ||
                (isset($h['nominal_transfer']) && (int)$h['nominal_transfer'] === $targetAmount && isset($h['tgl_mutasi']) && isset($matchedItem['tgl']) && $h['tgl_mutasi'] === $matchedItem['tgl'])) {
                $alreadySaved = true;
                break;
            }
        }

        if (!$alreadySaved) {
            array_unshift($history, [
                'ticket_id'        => !empty($ticketId) ? $ticketId : ('TOPUP-' . date('YmdHis')),
                'nominal_dasar'    => $baseAmount > 0 ? $baseAmount : $targetAmount,
                'nominal_transfer' => $targetAmount,
                'status'           => 'BERHASIL',
                'created_at'       => $createdAt,
                'confirmed_at'     => time(),
                'tgl_mutasi'       => isset($matchedItem['tgl']) ? $matchedItem['tgl'] : date('c'),
                'keterangan'       => isset($matchedItem['keterangan']) ? $matchedItem['keterangan'] : 'Topup KHFY Berhasil',
                'balance'          => isset($matchedItem['balance']) ? $matchedItem['balance'] : 0
            ]);

            if (count($history) > 100) {
                $history = array_slice($history, 0, 100);
            }

            @file_put_contents($historyFile, json_encode($history, JSON_PRETTY_PRINT));
        }

        respond(true, 'Topup sebesar Rp ' . number_format($targetAmount, 0, ',', '.') . ' berhasil masuk!', [
            'matched' => true,
            'expired' => false,
            'data'    => $matchedItem
        ]);
    }

    respond(true, 'Saldo belum masuk, sistem masih memantau...', [
        'matched' => false,
        'expired' => false
    ]);

} elseif ($action === 'topup_history') {
    $history = [];
    if (file_exists($historyFile)) {
        $rawH    = @file_get_contents($historyFile);
        $history = json_decode((string)$rawH, true);
        if (!is_array($history)) {
            $history = [];
        }
    }

    respond(true, 'Riwayat topup berhasil dimuat', [
        'total' => count($history),
        'data'  => $history
    ]);

} else {
    respond(false, 'Aksi tidak dikenali.');
}
