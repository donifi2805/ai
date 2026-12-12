<?php
/**
 * Sistem Manajemen Downline, Akun Dedicated, API Key, Security & Transfer Saldo API 1 (KHFY)
 * File: public_html/api/manajemen_api1.php
 */

@ini_set('display_errors', '0');
@error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
date_default_timezone_set('Asia/Jakarta');

function respondJson($status, $message, $data = null) {
    if (ob_get_length()) {
        @ob_clean();
    }
    http_response_code(200);
    echo json_encode([
        'status'  => (bool)$status,
        'message' => (string)$message,
        'data'    => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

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

if (!function_exists('curl_init')) {
    respondJson(false, 'Ekstensi PHP cURL belum aktif di server hosting.');
}

$rawBody  = @file_get_contents('php://input');
$jsonBody = json_decode((string)$rawBody, true);
if (!is_array($jsonBody)) {
    $jsonBody = [];
}

function getParam($key, $default = '') {
    global $jsonBody;
    if (isset($jsonBody[$key])) return $jsonBody[$key];
    if (isset($_POST[$key])) return $_POST[$key];
    if (isset($_GET[$key])) return $_GET[$key];
    return $default;
}

$adminName = trim((string)getParam('admin_username', 'Super Admin'));

// Baca Konfigurasi Akun Pusat API 1 dari apikeyhost.json
$jsonPath = __DIR__ . '/apikeyhost.json';
if (!file_exists($jsonPath)) {
    respondJson(false, 'File konfigurasi apikeyhost.json tidak ditemukan.');
}
$config = json_decode((string)@file_get_contents($jsonPath), true);
if (!is_array($config) || !isset($config['api1'])) {
    respondJson(false, 'Konfigurasi api1 di apikeyhost.json tidak valid.');
}

$api1           = $config['api1'];
$centerMemberId = isset($api1['kodereseller']) ? trim((string)$api1['kodereseller']) : '';
$centerPassword = isset($api1['password']) ? trim((string)$api1['password']) : '';
$centerPin      = isset($api1['pin']) ? trim((string)$api1['pin']) : '';
$baseUrl        = isset($api1['baseUrlOld']) && trim((string)$api1['baseUrlOld']) !== ''
    ? rtrim(trim((string)$api1['baseUrlOld']), '/')
    : 'https://panel.khfy-store.com/api_v2';

if ($centerMemberId === '' || $centerPassword === '' || $centerPin === '') {
    respondJson(false, 'Kredensial akun pusat API 1 (kodereseller, password, pin) di apikeyhost.json belum lengkap.');
}

$dedicatedFile = __DIR__ . '/dedicated_api1_accounts.json';
$logFile       = __DIR__ . '/manajemen_api1_logs.json';

function readDedicatedList() {
    global $dedicatedFile;
    if (!file_exists($dedicatedFile)) return [];
    $data = json_decode((string)@file_get_contents($dedicatedFile), true);
    return is_array($data) ? $data : [];
}

function saveDedicatedList($list) {
    global $dedicatedFile;
    @file_put_contents($dedicatedFile, json_encode(array_values($list), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function snippetClean($raw, $limit = 180) {
    $clean = trim(preg_replace('/\s+/', ' ', strip_tags((string)$raw)));
    if ($clean === '') return '(kosong)';
    return mb_strlen($clean) > $limit ? mb_substr($clean, 0, $limit) . '...' : $clean;
}

function khfyLoginSession($baseUrl, $memberId, $password, $pin) {
    $url = $baseUrl . '/login';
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

    $resp     = curl_exec($ch);
    $err      = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        return ['ok' => false, 'message' => 'Curl Error Login KHFY: ' . $err];
    }
    if ($resp === false || trim((string)$resp) === '') {
        return ['ok' => false, 'message' => 'Server KHFY mengembalikan respon kosong (HTTP ' . $httpCode . ')'];
    }
    $json = json_decode((string)$resp, true);
    if (!is_array($json)) {
        return ['ok' => false, 'message' => 'Respon login KHFY bukan JSON valid (HTTP ' . $httpCode . '): ' . snippetClean($resp)];
    }
    return $json;
}

function khfyGetRequest($url, $referer = 'https://panel.khfy-store.com/v2/downline.html') {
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
            'Accept: */*',
            'Origin: https://panel.khfy-store.com',
            'Referer: ' . $referer,
            'sec-ch-ua-platform: "Android"',
            'sec-ch-ua-mobile: ?1',
            'User-Agent: Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Mobile Safari/537.36'
        ]
    ]);

    $resp     = curl_exec($ch);
    $err      = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        return ['ok' => false, 'message' => 'Curl Error Upstream: ' . $err, 'http_code' => $httpCode];
    }
    if ($resp === false || trim((string)$resp) === '') {
        return ['ok' => false, 'message' => 'Respon upstream kosong (HTTP ' . $httpCode . ')', 'http_code' => $httpCode];
    }
    $json = json_decode((string)$resp, true);
    if (!is_array($json)) {
        return ['ok' => false, 'message' => 'Respon bukan JSON valid (HTTP ' . $httpCode . '): ' . snippetClean($resp), 'http_code' => $httpCode];
    }
    return $json;
}

function parseLoginProviderMsg($loginRes, $fallbackKode = '') {
    $msg   = isset($loginRes['provider']['msg']) ? (string)$loginRes['provider']['msg'] : '';
    $nama  = '';
    $kode  = $fallbackKode;
    $saldo = 0;
    if (preg_match('/Yth\.?\s*([^,]+)/i', $msg, $mU)) {
        $nama = trim($mU[1]);
    }
    if (preg_match('/kodereseller\s+([^,]+)/i', $msg, $mK)) {
        $kode = trim($mK[1]);
    }
    if (preg_match('/Saldo\s+Rp\.?\s*([0-9.,]+)/i', $msg, $mS)) {
        $cleanS = rtrim(trim($mS[1]), ',');
        $saldo  = (int)str_replace([',', '.'], '', $cleanS);
    }
    return ['nama' => $nama, 'kode' => $kode, 'saldo' => $saldo, 'msg' => $msg];
}

function appendApi1TransferLog($entry) {
    global $logFile;
    $logs = [];
    if (file_exists($logFile)) {
        $parsed = json_decode((string)@file_get_contents($logFile), true);
        if (is_array($parsed)) $logs = $parsed;
    }
    array_unshift($logs, $entry);
    if (count($logs) > 200) {
        $logs = array_slice($logs, 0, 200);
    }
    @file_put_contents($logFile, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function resolveSenderCredentials($kodePengirim, $pinInput, $passInput, $baseUrl, $centerToken, $centerMemberId) {
    $kode = strtoupper(trim((string)$kodePengirim));
    if ($kode === '' || $kode === strtoupper($centerMemberId)) {
        return ['ok' => true, 'kode' => strtoupper($centerMemberId), 'is_center' => true];
    }

    $pin  = trim((string)$pinInput);
    $pass = trim((string)$passInput);

    if ($pin === '' || $pass === '') {
        foreach (readDedicatedList() as $dRow) {
            if (strtoupper(trim((string)($dRow['kode'] ?? ''))) === $kode) {
                if ($pin === '')  $pin  = trim((string)($dRow['pin'] ?? ''));
                if ($pass === '') $pass = trim((string)($dRow['password'] ?? ''));
                break;
            }
        }
    }

    if (($pin === '' || $pass === '') && $centerToken !== '') {
        $dlRes = khfyGetRequest($baseUrl . '/downline?token=' . urlencode($centerToken), 'https://panel.khfy-store.com/v2/downline.html');
        if (!empty($dlRes['ok']) && is_array($dlRes['data'] ?? null)) {
            foreach ($dlRes['data'] as $dl) {
                if (strtoupper(trim((string)($dl['kode'] ?? ''))) === $kode) {
                    if ($pin === '')  $pin  = trim((string)($dl['pin'] ?? ''));
                    if ($pass === '') $pass = trim((string)($dl['password_ip'] ?? ''));
                    break;
                }
            }
        }
    }

    if ($pin === '' || $pass === '') {
        return ['ok' => false, 'message' => 'Kredensial (PIN & Password) akun pengirim ' . $kode . ' tidak ditemukan. Silakan isi PIN & Password pengirim atau simpan di Dedicated.'];
    }

    return ['ok' => true, 'kode' => $kode, 'pin' => $pin, 'password' => $pass, 'is_center' => false];
}

$action = trim((string)getParam('action', 'downline'));

// ============================================================
// A. LOG TRANSFER LOKAL
// ============================================================
if ($action === 'transfer_logs') {
    $logs = file_exists($logFile) ? json_decode((string)@file_get_contents($logFile), true) : [];
    if (!is_array($logs)) $logs = [];
    respondJson(true, 'Riwayat transfer API 1 berhasil dimuat', [
        'total' => count($logs),
        'logs'  => $logs
    ]);
}

// ============================================================
// B. DAFTAR AKUN DEDICATED LOKAL (TANPA AUTO-REFRESH KE UPSTREAM)
// ============================================================
if ($action === 'dedicated_list') {
    $list = readDedicatedList();
    respondJson(true, 'Daftar akun dedicated dimuat', [
        'count'     => count($list),
        'dedicated' => $list
    ]);
}

// ============================================================
// C. TAMBAH AKUN DEDICATED BARU (INPUT: KODE, PIN, PASSWORD)
// ============================================================
if ($action === 'add_dedicated') {
    $kode = strtoupper(trim((string)getParam('kode', getParam('kodereseller', ''))));
    $pin  = trim((string)getParam('pin', ''));
    $pass = trim((string)getParam('password', ''));

    if ($kode === '' || $pin === '' || $pass === '') {
        respondJson(false, 'Kode Reseller, PIN, dan Password akun dedicated wajib diisi lengkap.');
    }

    $loginTest = khfyLoginSession($baseUrl, $kode, $pass, $pin);
    if (empty($loginTest['ok']) || empty($loginTest['token'])) {
        $errMsg = isset($loginTest['message']) ? $loginTest['message'] : 'Login akun dedicated gagal. Periksa Kode Reseller, PIN, dan Password.';
        respondJson(false, $errMsg, $loginTest);
    }

    $info = parseLoginProviderMsg($loginTest, $kode);
    $list = readDedicatedList();
    $foundIdx = -1;
    foreach ($list as $idx => $row) {
        if (strtoupper(trim((string)($row['kode'] ?? ''))) === $kode) {
            $foundIdx = $idx;
            break;
        }
    }

    $record = [
        'kode'        => $kode,
        'nama'        => $info['nama'] !== '' ? $info['nama'] : $kode,
        'pin'         => $pin,
        'password'    => $pass,
        'api_key'     => $foundIdx >= 0 ? ($list[$foundIdx]['api_key'] ?? '') : '',
        'alamat'      => $foundIdx >= 0 ? ($list[$foundIdx]['alamat'] ?? '') : '',
        'url_report'  => $foundIdx >= 0 ? ($list[$foundIdx]['url_report'] ?? '') : '',
        'saldo'       => $info['saldo'],
        'added_at'    => $foundIdx >= 0 ? ($list[$foundIdx]['added_at'] ?? date('Y-m-d H:i:s')) : date('Y-m-d H:i:s'),
        'updated_at'  => date('Y-m-d H:i:s')
    ];

    if ($foundIdx >= 0) {
        $list[$foundIdx] = $record;
    } else {
        array_unshift($list, $record);
    }
    saveDedicatedList($list);

    respondJson(true, 'Akun Dedicated ' . $kode . ' (' . $record['nama'] . ') berhasil disimpan!', [
        'account'   => $record,
        'dedicated' => $list
    ]);
}

// ============================================================
// D. HAPUS AKUN DEDICATED DARI DAFTAR
// ============================================================
if ($action === 'delete_dedicated') {
    $kode = strtoupper(trim((string)getParam('kode', '')));
    if ($kode === '') {
        respondJson(false, 'Kode akun dedicated wajib diisi.');
    }
    $list = readDedicatedList();
    $filtered = array_values(array_filter($list, function ($row) use ($kode) {
        return strtoupper(trim((string)($row['kode'] ?? ''))) !== $kode;
    }));
    saveDedicatedList($filtered);
    respondJson(true, 'Akun Dedicated ' . $kode . ' berhasil dihapus dari daftar.', [
        'dedicated' => $filtered
    ]);
}

// ============================================================
// E. GET TOKEN & INFO PROFILE (API KEY PERMANEN) PER AKUN TARGET
// ============================================================
if ($action === 'get_user_profile') {
    $kode = strtoupper(trim((string)getParam('kode', getParam('member_id', ''))));
    $pin  = trim((string)getParam('pin', ''));
    $pass = trim((string)getParam('password', ''));

    if ($kode !== '' && ($pin === '' || $pass === '')) {
        $dedList = readDedicatedList();
        foreach ($dedList as $dRow) {
            if (strtoupper(trim((string)($dRow['kode'] ?? ''))) === $kode) {
                if ($pin === '')  $pin  = trim((string)($dRow['pin'] ?? ''));
                if ($pass === '') $pass = trim((string)($dRow['password'] ?? ''));
                break;
            }
        }
    }

    if ($kode === '' || $pin === '' || $pass === '') {
        respondJson(false, 'Kredensial akun target (Kode Reseller, PIN, Password) tidak lengkap untuk login.');
    }

    $userLogin = khfyLoginSession($baseUrl, $kode, $pass, $pin);
    if (empty($userLogin['ok']) || empty($userLogin['token'])) {
        $errMsg = isset($userLogin['message']) ? $userLogin['message'] : 'Gagal login ke akun ' . $kode . '.';
        respondJson(false, $errMsg, $userLogin);
    }

    $userToken = $userLogin['token'];
    $loginMeta = parseLoginProviderMsg($userLogin, $kode);

    $profUrl = $baseUrl . '/info_profile?token=' . urlencode($userToken);
    $profRes = khfyGetRequest($profUrl, 'https://panel.khfy-store.com/v2/profile.html');

    if (empty($profRes['ok'])) {
        respondJson(false, isset($profRes['message']) ? $profRes['message'] : 'Gagal mengambil info_profile akun ' . $kode, $profRes);
    }

    $profRow = (isset($profRes['data'][0]) && is_array($profRes['data'][0])) ? $profRes['data'][0] : [];
    $apiKey     = isset($profRow['api_key']) ? trim((string)$profRow['api_key']) : '';
    $nama       = isset($profRow['nama']) && trim((string)$profRow['nama']) !== '' ? trim((string)$profRow['nama']) : $loginMeta['nama'];
    $alamat     = isset($profRow['alamat']) ? trim((string)$profRow['alamat']) : '';
    $urlReport  = isset($profRow['url_report']) ? trim((string)$profRow['url_report']) : '';
    $pinServer  = isset($profRow['pin']) ? trim((string)$profRow['pin']) : $pin;
    $passServer = isset($profRow['password_ip']) ? trim((string)$profRow['password_ip']) : $pass;

    $dedList = readDedicatedList();
    $updatedDedicated = false;
    foreach ($dedList as $idx => $dRow) {
        if (strtoupper(trim((string)($dRow['kode'] ?? ''))) === $kode) {
            $dedList[$idx]['nama']       = $nama !== '' ? $nama : $dRow['nama'];
            $dedList[$idx]['pin']        = $pinServer;
            $dedList[$idx]['password']   = $passServer;
            $dedList[$idx]['api_key']    = $apiKey;
            $dedList[$idx]['alamat']     = $alamat;
            $dedList[$idx]['url_report'] = $urlReport;
            $dedList[$idx]['saldo']      = $loginMeta['saldo'];
            $dedList[$idx]['updated_at'] = date('Y-m-d H:i:s');
            $updatedDedicated = true;
            break;
        }
    }
    if ($updatedDedicated) {
        saveDedicatedList($dedList);
    }

    respondJson(true, 'Token & API Key akun ' . $kode . ' berhasil diambil', [
        'kode'        => $kode,
        'nama'        => $nama,
        'saldo'       => $loginMeta['saldo'],
        'saldo_fmt'   => 'Rp ' . number_format($loginMeta['saldo'], 0, ',', '.'),
        'pin'         => $pinServer,
        'password'    => $passServer,
        'api_key'     => $apiKey,
        'alamat'      => $alamat,
        'url_report'  => $urlReport,
        'token'       => $userToken,
        'refreshed_at'=> date('H:i:s')
    ]);
}

// ============================================================
// F. GANTI PIN PER AKUN
// ============================================================
if ($action === 'update_user_pin') {
    $kode    = strtoupper(trim((string)getParam('kode', '')));
    $curPin  = trim((string)getParam('current_pin', ''));
    $pass    = trim((string)getParam('password', ''));
    $newPin  = trim((string)getParam('new_pin', getParam('pin', '')));
    $tokenIn = trim((string)getParam('user_token', ''));

    if ($newPin === '' || !preg_match('/^[0-9]{4,10}$/', $newPin)) {
        respondJson(false, 'PIN baru wajib berupa 4 sampai 10 digit angka.');
    }

    $targetToken = $tokenIn;
    if ($targetToken === '') {
        if ($kode === '' || $curPin === '' || $pass === '') {
            respondJson(false, 'Kredensial akun target wajib lengkap untuk mengganti PIN.');
        }
        $uLogin = khfyLoginSession($baseUrl, $kode, $pass, $curPin);
        if (empty($uLogin['ok']) || empty($uLogin['token'])) {
            respondJson(false, isset($uLogin['message']) ? $uLogin['message'] : 'Gagal login ke akun ' . $kode . ' sebelum ubah PIN.');
        }
        $targetToken = $uLogin['token'];
    }

    $url = $baseUrl . '/update_pin?pin=' . urlencode($newPin) . '&token=' . urlencode($targetToken);
    $res = khfyGetRequest($url, 'https://panel.khfy-store.com/v2/profile.html');

    if (empty($res['ok'])) {
        respondJson(false, isset($res['message']) ? $res['message'] : 'Gagal mengubah PIN akun ' . $kode, $res);
    }

    if ($kode !== '') {
        $dedList = readDedicatedList();
        foreach ($dedList as $idx => $dRow) {
            if (strtoupper(trim((string)($dRow['kode'] ?? ''))) === $kode) {
                $dedList[$idx]['pin']        = $newPin;
                $dedList[$idx]['updated_at'] = date('Y-m-d H:i:s');
                saveDedicatedList($dedList);
                break;
            }
        }
    }

    respondJson(true, 'PIN akun ' . $kode . ' berhasil diperbarui menjadi ' . $newPin, [
        'kode'     => $kode,
        'new_pin'  => $newPin,
        'upstream' => $res
    ]);
}

// ============================================================
// G. GANTI PASSWORD PER AKUN
// ============================================================
if ($action === 'update_user_password') {
    $kode    = strtoupper(trim((string)getParam('kode', '')));
    $pin     = trim((string)getParam('pin', ''));
    $curPass = trim((string)getParam('current_password', ''));
    $newPass = trim((string)getParam('new_password', getParam('password', '')));
    $tokenIn = trim((string)getParam('user_token', ''));

    if ($newPass === '' || strlen($newPass) < 4) {
        respondJson(false, 'Password baru minimal 4 karakter.');
    }

    $targetToken = $tokenIn;
    if ($targetToken === '') {
        if ($kode === '' || $pin === '' || $curPass === '') {
            respondJson(false, 'Kredensial akun target wajib lengkap untuk mengganti Password.');
        }
        $uLogin = khfyLoginSession($baseUrl, $kode, $curPass, $pin);
        if (empty($uLogin['ok']) || empty($uLogin['token'])) {
            respondJson(false, isset($uLogin['message']) ? $uLogin['message'] : 'Gagal login ke akun ' . $kode . ' sebelum ubah Password.');
        }
        $targetToken = $uLogin['token'];
    }

    $url = $baseUrl . '/update_password?password=' . rawurlencode($newPass) . '&token=' . urlencode($targetToken);
    $res = khfyGetRequest($url, 'https://panel.khfy-store.com/v2/profile.html');

    if (empty($res['ok'])) {
        respondJson(false, isset($res['message']) ? $res['message'] : 'Gagal mengubah Password akun ' . $kode, $res);
    }

    if ($kode !== '') {
        $dedList = readDedicatedList();
        foreach ($dedList as $idx => $dRow) {
            if (strtoupper(trim((string)($dRow['kode'] ?? ''))) === $kode) {
                $dedList[$idx]['password']   = $newPass;
                $dedList[$idx]['updated_at'] = date('Y-m-d H:i:s');
                saveDedicatedList($dedList);
                break;
            }
        }
    }

    respondJson(true, 'Password akun ' . $kode . ' berhasil diperbarui', [
        'kode'         => $kode,
        'new_password' => $newPass,
        'upstream'     => $res
    ]);
}

// ============================================================
// 4. TRANSFER SALDO ANTAR AKUN API 1 (AUTO-GENERATE TOKEN AKUN PENGIRIM)
// ============================================================
if ($action === 'transfer') {
    $kodeTujuan   = strtoupper(trim((string)getParam('kode', getParam('kode_tujuan', ''))));
    $kodePengirim = strtoupper(trim((string)getParam('kode_pengirim', getParam('source_kode', $centerMemberId))));
    $pinPengirim  = trim((string)getParam('pin_pengirim', getParam('source_pin', '')));
    $passPengirim = trim((string)getParam('password_pengirim', getParam('source_password', '')));
    $nominal      = (int)getParam('nominal', 0);

    if ($kodeTujuan === '') {
        respondJson(false, 'Kode Reseller tujuan transfer wajib diisi.');
    }
    if ($nominal <= 0) {
        respondJson(false, 'Nominal transfer wajib lebih dari Rp 0.');
    }
    if ($kodePengirim === $kodeTujuan) {
        respondJson(false, 'Akun pengirim dan akun tujuan tidak boleh sama (' . $kodeTujuan . ').');
    }

    $centerTokenForLookup = '';
    if ($kodePengirim !== '' && $kodePengirim !== strtoupper($centerMemberId) && ($pinPengirim === '' || $passPengirim === '')) {
        $centerLoginTmp = khfyLoginSession($baseUrl, $centerMemberId, $centerPassword, $centerPin);
        if (!empty($centerLoginTmp['ok']) && !empty($centerLoginTmp['token'])) {
            $centerTokenForLookup = $centerLoginTmp['token'];
        }
    }

    $senderInfo = resolveSenderCredentials($kodePengirim, $pinPengirim, $passPengirim, $baseUrl, $centerTokenForLookup, $centerMemberId);
    if (empty($senderInfo['ok'])) {
        respondJson(false, $senderInfo['message'] ?? 'Kredensial akun pengirim tidak valid.');
    }

    if (!empty($senderInfo['is_center'])) {
        $activeSenderKode = strtoupper($centerMemberId);
        $senderLogin = khfyLoginSession($baseUrl, $centerMemberId, $centerPassword, $centerPin);
    } else {
        $activeSenderKode = $senderInfo['kode'];
        $senderLogin = khfyLoginSession($baseUrl, $activeSenderKode, $senderInfo['password'], $senderInfo['pin']);
    }

    if (empty($senderLogin['ok']) || empty($senderLogin['token'])) {
        $errMsg = isset($senderLogin['message']) ? $senderLogin['message'] : ('Gagal generate token login akun pengirim ' . $activeSenderKode . '.');
        respondJson(false, $errMsg, $senderLogin);
    }

    $senderToken = $senderLogin['token'];
    $senderMeta  = parseLoginProviderMsg($senderLogin, $activeSenderKode);

    $url = $baseUrl . '/transfer?token=' . urlencode($senderToken)
         . '&kode=' . urlencode($kodeTujuan)
         . '&nominal=' . urlencode((string)$nominal);

    $res = khfyGetRequest($url, 'https://panel.khfy-store.com/v2/dashboard.html');

    if (empty($res['ok'])) {
        $errMsg = isset($res['data']['msg']) ? $res['data']['msg'] : (isset($res['message']) ? $res['message'] : 'Transfer saldo gagal diproses upstream.');
        respondJson(false, $errMsg, $res);
    }

    $rawMsg     = isset($res['data']['msg']) ? (string)$res['data']['msg'] : (isset($res['message']) ? (string)$res['message'] : 'Transfer berhasil');
    $statusCode = isset($res['data']['status_code']) ? (string)$res['data']['status_code'] : '0';
    $statusText = isset($res['data']['status']) ? (string)$res['data']['status'] : 'Sukses';

    if ($statusCode !== '0' && stripos($statusText, 'gagal') !== false) {
        respondJson(false, $rawMsg, $res);
    }

    $sisaSaldoStr = '';
    $sisaSaldoNum = null;
    if (preg_match('/Saldo\s+Rp\.?\s*([0-9.,]+)/i', $rawMsg, $mSisa)) {
        $cleanSisa    = rtrim(trim($mSisa[1]), ',');
        $sisaSaldoStr = 'Rp ' . $cleanSisa;
        $sisaSaldoNum = (int)str_replace([',', '.'], '', $cleanSisa);
    }

    if ($sisaSaldoNum !== null) {
        $dedList = readDedicatedList();
        foreach ($dedList as $idx => $dRow) {
            if (strtoupper(trim((string)($dRow['kode'] ?? ''))) === $activeSenderKode) {
                $dedList[$idx]['saldo']      = $sisaSaldoNum;
                $dedList[$idx]['updated_at'] = date('Y-m-d H:i:s');
                saveDedicatedList($dedList);
                break;
            }
        }
    }

    appendApi1TransferLog([
        'waktu'      => date('Y-m-d H:i:s'),
        'admin'      => $adminName !== '' ? $adminName : 'admin',
        'pengirim'   => $activeSenderKode,
        'tujuan'     => $kodeTujuan,
        'nominal'    => $nominal,
        'sisa_saldo' => $sisaSaldoStr,
        'status'     => $statusText,
        'pesan'      => $rawMsg
    ]);

    respondJson(true, 'Transfer saldo dari ' . $activeSenderKode . ' ke ' . $kodeTujuan . ' sebesar Rp ' . number_format($nominal, 0, ',', '.') . ' berhasil!', [
        'pengirim'        => $activeSenderKode,
        'pengirim_nama'   => $senderMeta['nama'],
        'token_generated' => true,
        'tujuan'          => $kodeTujuan,
        'nominal'         => $nominal,
        'sisa_saldo'      => $sisaSaldoStr,
        'status'          => $statusText,
        'raw_msg'         => $rawMsg,
        'upstream'        => $res
    ]);
}

// ============================================================
// AUTENTIKASI AKUN PUSAT UNTUK ACTION JARINGAN UPLINE
// ============================================================
$loginRes = khfyLoginSession($baseUrl, $centerMemberId, $centerPassword, $centerPin);
if (empty($loginRes['ok']) || empty($loginRes['token'])) {
    $errMsg = isset($loginRes['message']) ? $loginRes['message'] : 'Gagal login ke akun pusat API 1.';
    respondJson(false, $errMsg, $loginRes);
}

$token = $loginRes['token'];
$centerMeta = parseLoginProviderMsg($loginRes, $centerMemberId);
$uplineSaldo = $centerMeta['saldo'];
$uplineSaldoFmt = 'Rp ' . number_format($uplineSaldo, 0, ',', '.');

// ============================================================
// 1. DAFTAR DOWNLINE + DAFTAR DEDICATED
// ============================================================
if ($action === 'downline') {
    $url = $baseUrl . '/downline?token=' . urlencode($token);
    $res = khfyGetRequest($url, 'https://panel.khfy-store.com/v2/downline.html');

    if (empty($res['ok'])) {
        respondJson(false, isset($res['message']) ? $res['message'] : 'Gagal mengambil daftar downline API 1.', $res);
    }

    $list = isset($res['data']) && is_array($res['data']) ? $res['data'] : [];
    $totalSaldoDownline = 0;
    foreach ($list as $item) {
        $totalSaldoDownline += isset($item['saldo']) ? (int)$item['saldo'] : 0;
    }

    $dedicatedList = readDedicatedList();

    respondJson(true, 'Daftar downline & dedicated API 1 berhasil dimuat', [
        'upline_kode'          => $centerMemberId,
        'upline_saldo'         => $uplineSaldo,
        'upline_saldo_fmt'     => $uplineSaldoFmt,
        'count'                => isset($res['count']) ? (int)$res['count'] : count($list),
        'total_saldo_downline' => $totalSaldoDownline,
        'downlines'            => $list,
        'dedicated_count'      => count($dedicatedList),
        'dedicated'            => $dedicatedList
    ]);
}

// ============================================================
// 2. PENDAFTARAN DOWNLINE BARU
// ============================================================
if ($action === 'add_downline') {
    $nama   = trim((string)getParam('nama', ''));
    $alamat = trim((string)getParam('alamat', 'Indonesia'));
    $markup = (int)getParam('markup', 0);

    if ($nama === '') {
        respondJson(false, 'Nama reseller downline wajib diisi.');
    }
    if ($alamat === '') $alamat = 'Indonesia';
    if ($markup < 0) $markup = 0;

    $url = $baseUrl . '/add_downline?nama=' . rawurlencode($nama)
         . '&alamat=' . rawurlencode($alamat)
         . '&markup=' . urlencode((string)$markup)
         . '&token=' . urlencode($token);

    $res = khfyGetRequest($url, 'https://panel.khfy-store.com/v2/downline.html');

    if (empty($res['ok'])) {
        $errMsg = isset($res['data']['msg']) ? $res['data']['msg'] : (isset($res['message']) ? $res['message'] : 'Pendaftaran downline ditolak server pusat.');
        respondJson(false, $errMsg, $res);
    }

    $rawMsg     = isset($res['data']['msg']) ? (string)$res['data']['msg'] : (isset($res['message']) ? (string)$res['message'] : 'Pendaftaran Reseller BERHASIL');
    $statusCode = isset($res['data']['status_code']) ? (string)$res['data']['status_code'] : '0';
    $statusText = isset($res['data']['status']) ? (string)$res['data']['status'] : 'Sukses';

    if ($statusCode !== '0' && stripos($statusText, 'gagal') !== false) {
        respondJson(false, $rawMsg, $res);
    }

    $kodeBaru = '';
    if (preg_match('/KodeReseller\s+([A-Za-z0-9_\-]+)/i', $rawMsg, $mKode)) {
        $kodeBaru = trim($mKode[1]);
    }

    respondJson(true, 'Downline berhasil didaftarkan' . ($kodeBaru !== '' ? ' (' . $kodeBaru . ')' : ''), [
        'kode_reseller' => $kodeBaru,
        'nama'          => $nama,
        'alamat'        => $alamat,
        'markup'        => $markup,
        'status'        => $statusText,
        'raw_msg'       => $rawMsg,
        'upstream'      => $res
    ]);
}

// ============================================================
// 3. SETEL MARKUP DOWNLINE
// ============================================================
if ($action === 'markup_downline') {
    $kodeDown = strtoupper(trim((string)getParam('kode_down', getParam('kode', ''))));
    $markup   = (int)getParam('markup', -1);

    if ($kodeDown === '') {
        respondJson(false, 'Kode Reseller downline (kode_down) wajib diisi.');
    }
    if ($markup < 0) {
        respondJson(false, 'Nominal markup tidak boleh negatif.');
    }

    $url = $baseUrl . '/markup_downline?markup=' . urlencode((string)$markup)
         . '&kode_down=' . urlencode($kodeDown)
         . '&token=' . urlencode($token);

    $res = khfyGetRequest($url, 'https://panel.khfy-store.com/v2/downline.html');

    if (empty($res['ok'])) {
        respondJson(false, isset($res['message']) ? $res['message'] : 'Gagal mengubah markup downline.', $res);
    }

    respondJson(true, isset($res['message']) ? $res['message'] : 'Update markup sukses', [
        'kode_down' => $kodeDown,
        'markup'    => $markup,
        'upstream'  => $res
    ]);
}

respondJson(false, 'Action tidak dikenali: ' . $action);
