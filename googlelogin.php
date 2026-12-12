<?php
/**
 * Backend Handler Google Sign-In & OAuth dt17.store H2H
 * File: public_html/googlelogin.php - High Security Dual-Gateway + Native App DeepLink Edition (PPOB, H2H, PanelAdmin)
 */

error_reporting(0);
ini_set('display_errors', 0);
ob_start();

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Secure-Req, X-Client-Secure, X-Session-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if (ob_get_length()) ob_clean();
    http_response_code(200);
    exit;
}

// ==================== LOAD CORE AUTH HELPER ====================
if (file_exists(__DIR__ . '/api/sysdatabase/auth_helper.php')) {
    require_once __DIR__ . '/api/sysdatabase/auth_helper.php';
} elseif (file_exists(__DIR__ . '/sysdatabase/auth_helper.php')) {
    require_once __DIR__ . '/sysdatabase/auth_helper.php';
} elseif (file_exists(__DIR__ . '/auth_helper.php')) {
    require_once __DIR__ . '/auth_helper.php';
}

// ==================== KONFIGURASI KREDENSIAL GOOGLE ====================
define('GOOGLE_CLIENT_ID', '103822845318-1pq7mvnfnas5csu4gca0ctt72p166ec1.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', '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');
define('GOOGLE_CANONICAL_REDIRECT_URI', 'https://dompul.shop/googlelogin.php');

function getGoogleRedirectUri() {
    $host = strtolower($_SERVER['HTTP_HOST'] ?? 'dompul.shop');
    if (strpos($host, 'www.') === 0) {
        return 'https://www.dompul.shop/googlelogin.php';
    }
    return GOOGLE_CANONICAL_REDIRECT_URI;
}

function finishOAuthRedirect($params, $state = '') {
    if (ob_get_length()) ob_clean();
    $qs = http_build_query($params);
    if ($state === 'ppob_app' || $state === 'h2h_app' || $state === 'paneladmin_app') {
        if ($state === 'paneladmin_app') {
            $scheme = 'dompuladmin';
            $pkg = 'com.dompuladmin.sr';
            $webFallback = 'https://dompul.shop/paneladmin/?' . $qs;
            $appTitle = 'Panel Dompul Admin';
        } elseif ($state === 'h2h_app') {
            $scheme = 'dompulppob';
            $pkg = 'com.dompulppob.sr';
            $webFallback = 'https://dompul.shop/h2h/?' . $qs;
            $appTitle = 'dompul.shop H2H';
        } else {
            $scheme = 'dompulppob';
            $pkg = 'com.dompulppob.sr';
            $webFallback = 'https://dompul.shop/ppob/?' . $qs;
            $appTitle = 'dompul.shop PPOB';
        }

        // Tanpa S.browser_fallback_url agar Chrome tidak otomatis melempar ke web
        $deepLink = $scheme . '://auth?' . $qs;
        $intentLink = 'intent://auth?' . $qs . '#Intent;scheme=' . $scheme . ';package=' . $pkg . ';end';
        $isErr = !empty($params['error']);

        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Kembali ke ' . htmlspecialchars($appTitle, ENT_QUOTES, 'UTF-8') . '</title>'
            . '<style>body{margin:0;font-family:system-ui,-apple-system,sans-serif;background:linear-gradient(135deg,#2563eb,#1e40af);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;color:#fff}'
            . '.box{background:#fff;color:#111827;border-radius:24px;padding:28px 22px;max-width:340px;width:100%;text-align:center;box-shadow:0 20px 40px rgba(0,0,0,.22)}'
            . '.btn{display:block;margin-top:16px;padding:14px 16px;border-radius:14px;background:linear-gradient(135deg,#2563eb,#1e40af);color:#fff;font-weight:800;text-decoration:none;font-size:15px}'
            . '.sub{font-size:12px;color:#64748b;margin-top:8px;line-height:1.5}</style></head><body>'
            . '<div class="box"><h3 style="margin:0;font-size:18px;font-weight:900;color:' . ($isErr ? '#dc2626' : '#1e3a8a') . '">' . ($isErr ? 'Autentikasi Ditolak' : 'Login Google Berhasil') . '</h3>'
            . '<p class="sub">' . ($isErr ? htmlspecialchars($params['error'], ENT_QUOTES, 'UTF-8') : ('Ketuk tombol di bawah untuk masuk ke aplikasi <b>' . htmlspecialchars($appTitle, ENT_QUOTES, 'UTF-8') . '</b>.')) . '</p>'
            . '<a id="openApp" class="btn" href="' . htmlspecialchars($intentLink, ENT_QUOTES, 'UTF-8') . '">Buka Aplikasi Sekarang</a>'
            . '<p class="sub"><a href="' . htmlspecialchars($deepLink, ENT_QUOTES, 'UTF-8') . '" style="color:#2563eb;text-decoration:none;font-weight:700">Alternatif: Buka via Deep Link</a></p>'
            . '<p class="sub"><a href="' . htmlspecialchars($webFallback, ENT_QUOTES, 'UTF-8') . '" style="color:#94a3b8;text-decoration:none">Lanjut di Browser</a></p></div>'
            . '<script>'
            . 'setTimeout(function(){ window.location.href = ' . json_encode($deepLink) . '; }, 200);'
            . '</script></body></html>';
        exit;
    }
    if ($state === 'paneladmin') {
        header('Location: paneladmin/index.php?' . $qs);
        exit;
    }
    if ($state === 'ppob') {
        header('Location: ppob/index.php?' . $qs);
        exit;
    }
    if ($state === 'h2h') {
        header('Location: h2h/index.php?' . $qs);
        exit;
    }
    header('Location: index.php?' . $qs);
    exit;
}

function sendGoogleResponse($data, $httpCode = 200) {
    if (ob_get_length()) ob_clean();
    $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
    $isWebClient = defined('DT17_CLIENT_ENCRYPTED')
        || !empty($headers['X-CLIENT-SECURE'])
        || !empty($_SERVER['HTTP_X_CLIENT_SECURE']);

    if ($isWebClient && function_exists('dt17_sec_encrypt')) {
        echo json_encode(dt17_sec_encrypt($data, ''), JSON_UNESCAPED_SLASHES);
    } else {
        http_response_code($httpCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

// ==================== BACA & PARSE REQUEST ====================
$rawInput  = file_get_contents("php://input");
$inputData = json_decode($rawInput, true) ?: $_POST;

if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($inputData);
}

$action     = $_GET['action'] ?? $inputData['action'] ?? '';
$oauthState = trim((string)($_GET['state'] ?? ''));

// 1. Ambil Public Client ID untuk Frontend
if ($action === 'config' || $action === 'get_client_id') {
    sendGoogleResponse([
        "status"    => true,
        "client_id" => GOOGLE_CLIENT_ID
    ]);
}

// 2. Jalur Inisiasi OAuth Web Redirect
if ($action === 'redirect' || $action === 'auth' || $action === 'webview') {
    $redirectUri = getGoogleRedirectUri();
    $scope = 'openid email profile';
    $clientMode = trim((string)($_GET['client'] ?? ''));
    $authUrl = "https://accounts.google.com/o/oauth2/v2/auth?"
        . "response_type=code"
        . "&client_id=" . urlencode(GOOGLE_CLIENT_ID)
        . "&redirect_uri=" . urlencode($redirectUri)
        . "&scope=" . urlencode($scope)
        . "&prompt=select_account";
    if (in_array($clientMode, ['ppob_app', 'ppob', 'h2h_app', 'h2h', 'paneladmin_app', 'paneladmin'], true)) {
        $authUrl .= "&state=" . urlencode($clientMode);
    }

    if (ob_get_length()) ob_clean();
    header("Location: " . $authUrl);
    exit;
}

// 3. Tangani Pembatalan Otorisasi dari Google
if (isset($_GET['error'])) {
    $errDesc = $_GET['error_description'] ?? $_GET['error'];
    finishOAuthRedirect(['error' => "Login Google Dibatalkan: " . $errDesc], $oauthState);
}

// 4. Verifikasi Token Google & Login / Registrasi Otomatis ke Silo dt17
$idToken        = trim((string)($inputData['id_token'] ?? $inputData['credential'] ?? ''));
$accessToken    = trim((string)($inputData['access_token'] ?? ''));
$authCode       = trim((string)($_GET['code'] ?? ''));
$isRedirectFlow = false;

if (!empty($authCode)) {
    $isRedirectFlow = true;
    $redirectUri    = getGoogleRedirectUri();
    $tokenEndpoint  = "https://oauth2.googleapis.com/token";
    $tokenParams    = [
        'code'          => $authCode,
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => $redirectUri,
        'grant_type'    => 'authorization_code'
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $tokenEndpoint,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($tokenParams),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT        => 20
    ]);
    $tokenRaw = curl_exec($ch);
    curl_close($ch);

    $tokenJson   = json_decode($tokenRaw, true);
    $idToken     = trim((string)($tokenJson['id_token'] ?? ''));
    $accessToken = trim((string)($tokenJson['access_token'] ?? ''));
}

if ($action === 'verify' || $action === 'login' || $isRedirectFlow) {
    $googleUser = null;

    if (!empty($idToken)) {
        $verifyUrl = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($idToken);
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $verifyUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 15
        ]);
        $res = curl_exec($ch);
        curl_close($ch);

        $tokenInfo = json_decode($res, true);
        if ($tokenInfo && isset($tokenInfo['email'])) {
            $googleUser = [
                'sub'     => (string)($tokenInfo['sub'] ?? time()),
                'email'   => strtolower(trim($tokenInfo['email'])),
                'name'    => $tokenInfo['name'] ?? 'Member Google',
                'picture' => $tokenInfo['picture'] ?? ''
            ];
        }
    }

    if (!$googleUser && !empty($accessToken)) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => "https://www.googleapis.com/oauth2/v3/userinfo",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ["Authorization: Bearer " . $accessToken],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 15
        ]);
        $res = curl_exec($ch);
        curl_close($ch);

        $userInfo = json_decode($res, true);
        if ($userInfo && isset($userInfo['email'])) {
            $googleUser = [
                'sub'     => (string)($userInfo['sub'] ?? time()),
                'email'   => strtolower(trim($userInfo['email'])),
                'name'    => $userInfo['name'] ?? 'Member Google',
                'picture' => $userInfo['picture'] ?? ''
            ];
        }
    }

    if (!$googleUser || empty($googleUser['email'])) {
        if ($isRedirectFlow) {
            finishOAuthRedirect(['error' => "Token autentikasi Google tidak valid atau gagal ditukarkan."], $oauthState);
        }
        sendGoogleResponse([
            "status"  => false,
            "message" => "Token autentikasi Google tidak valid atau koneksi ke Google gagal."
        ]);
    }

    $targetEmail = $googleUser['email'];
    $isPanelAdminFlow = ($oauthState === 'paneladmin' || $oauthState === 'paneladmin_app');

    $userDir = null;
    if (function_exists('scan_user_folder_by')) {
        $userDir = scan_user_folder_by('email', $targetEmail);
    }

    if (!$userDir && function_exists('get_users_data')) {
        $allUsers = get_users_data();
        foreach ($allUsers as $u) {
            if (isset($u['email']) && strtolower(trim($u['email'])) === $targetEmail) {
                if (function_exists('resolve_user_dir_by_id')) {
                    $userDir = resolve_user_dir_by_id($u['id']);
                }
                break;
            }
        }
    }

    // SKENARIO 1: Akun Sudah Ada -> Login Berhasil
    if ($userDir && is_dir($userDir)) {
        $user = function_exists('read_user_from_dir') ? read_user_from_dir($userDir) : null;

        if (!$user) {
            if ($isRedirectFlow) {
                finishOAuthRedirect(['error' => "Gagal memuat profil pengguna dari direktori akun."], $oauthState);
            }
            sendGoogleResponse([
                "status"  => false,
                "message" => "Gagal memuat profil pengguna dari direktori akun."
            ]);
        }

        if ($isPanelAdminFlow && ($user['role'] ?? '') !== 'admin') {
            finishOAuthRedirect(['error' => "Akses ditolak! Akun (" . $targetEmail . ") bukan Super Admin."], $oauthState);
        }

        if (!empty($user['is_blocked']) || ($user['status'] ?? '') === 'blocked' || ($user['status'] ?? '') === 'suspended') {
            if ($isRedirectFlow) {
                finishOAuthRedirect(['error' => "Akun Anda sedang ditangguhkan. Silakan hubungi admin."], $oauthState);
            }
            sendGoogleResponse([
                "status"     => false,
                "is_blocked" => true,
                "message"    => "Akun Anda sedang ditangguhkan. Silakan hubungi admin."
            ]);
        }

        $newSession = bin2hex(random_bytes(24));
        $user['session_token']  = $newSession;
        $user['google_auth']    = true;
        $user['email_verified'] = true;

        if (!empty($googleUser['picture'])) {
            $user['photo'] = $googleUser['picture'];
        }

        if (!isset($user['saldo_api2'])) $user['saldo_api2'] = 0;
        if (!isset($user['markup_api2'])) $user['markup_api2'] = 0;
        if (!isset($user['saldo_ppob'])) $user['saldo_ppob'] = 0;
        if (!isset($user['markup_api4'])) $user['markup_api4'] = 0;

        $curWA             = (string)($user['nomorwa'] ?? '');
        $cleanDigitsWA     = preg_replace('/\D/', '', $curWA);
        $isDummyWA         = (strpos($cleanDigitsWA, '0899') === 0 && strlen($cleanDigitsWA) <= 12) || strlen($cleanDigitsWA) < 10;
        $isDummyUser       = (strpos((string)($user['username'] ?? ''), 'user_') === 0);
        $isProfileComplete = !empty($user['profile_completed']) && !$isDummyWA && !$isDummyUser;

        $user['profile_completed']        = $isProfileComplete;
        $user['needs_profile_completion'] = !$isProfileComplete;

        $isAdminVerified = (!empty($user['verified']) && ($user['verified'] === true || $user['verified'] === '1' || $user['verified'] === 1)) || (($user['role'] ?? '') === 'admin');
        $user['verified'] = $isAdminVerified;
        if (!$isAdminVerified && ($user['role'] ?? '') !== 'admin') {
            $user['api_key'] = '';
        }

        if (function_exists('write_user_to_dir')) {
            write_user_to_dir($userDir, $user);
        }
        unset($user['password']);

        if ($isRedirectFlow) {
            finishOAuthRedirect(['session_token' => $newSession], $oauthState);
        }

        sendGoogleResponse([
            "status"                   => true,
            "is_new"                   => false,
            "needs_profile_completion" => !$isProfileComplete,
            "message"                  => "Login Berhasil via Google!",
            "data"                     => $user
        ]);
    }

    if ($isPanelAdminFlow) {
        finishOAuthRedirect(['error' => "Akses ditolak! Email " . $targetEmail . " tidak terdaftar sebagai Super Admin."], $oauthState);
    }

    // SKENARIO 2: Pengguna Baru -> Auto-Register ke Silo dt17
    $emailPrefix  = explode('@', $targetEmail)[0];
    $baseUsername = preg_replace('/[^a-zA-Z0-9_-]/', '', strtolower($emailPrefix));
    if (strlen($baseUsername) < 3) {
        $baseUsername = 'user_' . substr(preg_replace('/\D/', '', $googleUser['sub']), -4);
    }

    $username = $baseUsername;
    $counter  = 1;
    if (function_exists('resolve_user_dir_by_username')) {
        while (resolve_user_dir_by_username($username)) {
            $username = $baseUsername . $counter;
            $counter++;
        }
    }

    $cleanSub = substr(preg_replace('/\D/', '', $googleUser['sub'] . time()), -8);
    $autoWA   = "0899" . $cleanSub;
    if (function_exists('scan_user_folder_by')) {
        while (scan_user_folder_by('nomorwa', $autoWA)) {
            $autoWA = "0899" . rand(10000000, 99999999);
        }
    }

    $uid        = function_exists('generate_user_uid') ? generate_user_uid() : substr(md5(uniqid()), 0, 15);
    $folderName = $username . '_' . $uid;
    $baseDir    = function_exists('get_user_base_dir') ? get_user_base_dir() : (__DIR__ . '/user');
    $userDir    = $baseDir . '/' . $folderName;

    if (is_dir($userDir)) {
        if ($isRedirectFlow) {
            finishOAuthRedirect(['error' => "Terjadi tabrakan UID akun, silakan coba login kembali."], $oauthState);
        }
        sendGoogleResponse([
            "status"  => false,
            "message" => "Terjadi tabrakan UID akun, silakan coba login kembali."
        ]);
    }

    @mkdir($userDir, 0755, true);
    @mkdir($userDir . '/riwayat', 0755, true);

    $newSession = bin2hex(random_bytes(24));

    $newUser = [
        'id'                       => $uid,
        'username'                 => $username,
        'email'                    => $targetEmail,
        'nomorwa'                  => $autoWA,
        'password'                 => password_hash('Google@' . bin2hex(random_bytes(8)), PASSWORD_DEFAULT),
        'role'                     => 'user',
        'account_type'             => 'all',
        'allowed_apis'             => ['api1', 'api2', 'api4'],
        'saldo'                    => 0,
        'saldo_akrab'              => 0,
        'saldo_api2'               => 0,
        'saldo_ppob'               => 0,
        'markup'                   => 0,
        'markup_api1'              => 0,
        'markup_api2'              => 0,
        'markup_api4'              => 0,
        'ip_whitelist'             => '',
        'callback_url'             => '',
        'api_key'                  => '',
        'verified'                 => false,
        'email_verified'           => true,
        'session_token'            => $newSession,
        'admin_session_token'      => '',
        'is_blocked'               => false,
        'status'                   => 'pending',
        'google_auth'              => true,
        'profile_completed'        => false,
        'needs_profile_completion' => true,
        'photo'                    => $googleUser['picture'] ?? '',
        'created_at'               => date('Y-m-d H:i:s')
    ];

    if (function_exists('write_user_to_dir')) {
        write_user_to_dir($userDir, $newUser);
    } else {
        @file_put_contents($userDir . '/user.json', json_encode($newUser, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
    unset($newUser['password']);

    if ($isRedirectFlow) {
        finishOAuthRedirect(['session_token' => $newSession], $oauthState);
    }

    sendGoogleResponse([
        "status"                   => true,
        "is_new"                   => true,
        "needs_profile_completion" => true,
        "message"                  => "Pendaftaran akun member berhasil via Google! Email Anda telah terverifikasi. Untuk mulai bertransaksi, silakan minta verifikasi token ke Admin.",
        "data"                     => $newUser
    ]);
}

sendGoogleResponse([
    "status"  => false,
    "message" => "Action tidak valid."
]);
