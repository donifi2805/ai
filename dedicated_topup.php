<?php
// api/dedicated_topup.php - Dedicated Upstream Server 1 Topup Gateway (100% Whitelabel, Genuine Upstream Nominal, Physical user.json Auto-Sync, Ledger Audit Sync, 30-Min Auto-Expire, Single Active Ticket, Mutasi Claim Guard & Concurrent Lock)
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

// Muat core auth & ledger helper
require_once __DIR__ . '/sysdatabase/auth_helper.php';

if (file_exists(__DIR__ . '/sysdatabase/fcm_payment_helper.php')) {
    require_once __DIR__ . '/sysdatabase/fcm_payment_helper.php';
}

// Parser Input Universal
$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;
$input   = array_merge($_GET, $input);

if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers      = array_change_key_case(getallheaders() ?: [], CASE_UPPER);
$sessionToken = trim((string)($headers['X-SESSION-TOKEN'] ?? ($input['session_token'] ?? '')));
$apiKey       = trim((string)($headers['X-API-KEY'] ?? ($input['api_key'] ?? '')));
$action       = strtolower(trim((string)($input['action'] ?? 'get_active_ticket')));

// ========================================================================
// 1. AUTENTIKASI PENGGUNA & GATEKEEPER MODE UPSTREAM SERVER 1 DEDICATED
// ========================================================================
$userData = null;

if (!empty($sessionToken)) {
    $allUsers = function_exists('get_users_data') ? get_users_data() : [];
    foreach ($allUsers as $u) {
        if (($u['session_token'] ?? '') === $sessionToken || ($u['admin_session_token'] ?? '') === $sessionToken) {
            $userData = $u;
            break;
        }
    }
}

if (!$userData && !empty($apiKey)) {
    $userData = validate_api_key($apiKey);
}

if (!$userData) {
    http_response_code(401);
    echo json_encode([
        'status'  => false,
        'message' => 'Sesi autentikasi tidak valid atau telah berakhir. Silakan login kembali!'
    ]);
    exit();
}

if (!empty($userData['is_blocked']) || ($userData['status'] ?? '') === 'blocked' || ($userData['status'] ?? '') === 'suspended') {
    http_response_code(403);
    echo json_encode([
        'status'  => false,
        'message' => 'Akses Ditolak: Akun Anda sedang ditangguhkan.'
    ]);
    exit();
}

// Cek apakah akun user diatur dalam Mode Upstream Server 1 (Private / Dedicated)
$isPrivateMode = !empty($userData['api1_private_mode']) 
    || (($userData['api1_mode'] ?? '') === 'private') 
    || !empty($userData['api1_private']['enabled']);

$userUpstreamCfg = $userData['api1_private'] ?? [];
$resellerCode    = trim((string)($userUpstreamCfg['kodereseller'] ?? ''));
$resellerPin     = trim((string)($userUpstreamCfg['pin'] ?? ''));
$resellerPass    = trim((string)($userUpstreamCfg['password'] ?? ''));

if (!$isPrivateMode || empty($resellerCode) || empty($resellerPin) || empty($resellerPass)) {
    http_response_code(403);
    echo json_encode([
        'status'  => false,
        'message' => 'Layanan ini khusus untuk akun dengan Mode Upstream Server 1 Dedicated aktif. Hubungi Admin untuk aktivasi!'
    ]);
    exit();
}

// ========================================================================
// 2. HELPER FILE PENYIMPANAN TIKET AKTIF & RIWAYAT MUTASI DEDICATED USER
// ========================================================================
$userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userData['id']) : null;
if (!$userDir && function_exists('resolve_user_dir_by_username')) {
    $userDir = resolve_user_dir_by_username($userData['username']);
}
if (!$userDir || !is_dir($userDir)) {
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Direktori akun mitra tidak ditemukan!']);
    exit();
}

$activeTicketFile  = $userDir . '/dedicated_topup_active.json';
$historyMutasiFile = $userDir . '/dedicated_topup_history.json';
$checkLockFile     = $userDir . '/dedicated_topup_check.lock';

function load_active_ticket($file) {
    if (!file_exists($file)) return null;
    $raw = @file_get_contents($file);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

function save_active_ticket($file, $data) {
    $fp = @fopen($file, 'c+');
    if ($fp && @flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    if ($fp) @fclose($fp);
    return true;
}

function clear_active_ticket($file) {
    if (file_exists($file)) {
        @unlink($file);
    }
}

function load_dedicated_topup_history($file) {
    if (!file_exists($file)) return [];
    $raw = @file_get_contents($file);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function record_dedicated_topup_claim($file, $record) {
    $history = load_dedicated_topup_history($file);
    array_unshift($history, $record);
    if (count($history) > 100) {
        $history = array_slice($history, 0, 100);
    }
    $fp = @fopen($file, 'c+');
    if ($fp && @flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($history, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    if ($fp) @fclose($fp);
    return true;
}

function parse_khfy_mutasi_time($tglStr) {
    if (empty($tglStr)) return 0;
    $clean = trim(str_replace('T', ' ', (string)$tglStr));
    $clean = preg_replace('/\..+$/', '', $clean);
    if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})(.*)$/', $clean, $m)) {
        $clean = $m[3] . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT) . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT) . $m[4];
    }
    $ts = strtotime($clean);
    return ($ts !== false && $ts > 0) ? $ts : 0;
}

function sync_upstream_balance_to_user_json($userDir, $saldoNumeric) {
    if (!$userDir || !is_dir($userDir) || !function_exists('read_user_from_dir') || !function_exists('write_user_to_dir')) {
        return false;
    }
    $u = read_user_from_dir($userDir);
    if (!$u || !is_array($u)) return false;

    $saldoInt = max(0, (int)$saldoNumeric);
    $u['saldo_akrab'] = $saldoInt;

    $accType = strtolower((string)($u['account_type'] ?? 'agen_akrab'));
    if (!in_array($accType, ['api2', 'kaje', 'ppob', 'api4'], true)) {
        $u['saldo'] = $saldoInt;
    }

    return write_user_to_dir($userDir, $u);
}

// ========================================================================
// 3. ENGINE KOMUNIKASI UPSTREAM (LOGIN, REQUEST TIKET & CEK MUTASI)
// ========================================================================
function dedicated_upstream_login($memberId, $password, $pin) {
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
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_ENCODING       => '',
        CURLOPT_TIMEOUT        => 20,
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

    $response = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return ['ok' => false, 'message' => 'Koneksi upstream error: ' . $err];
    }

    $json = json_decode($response, true);
    return is_array($json) ? $json : ['ok' => false, 'message' => 'Respon login bukan JSON valid.'];
}

function dedicated_upstream_request_ticket($token, $amount) {
    $topupUrl = 'https://panel.khfy-store.com/api_v2/topup?amount=' . urlencode($amount) . '&token=' . urlencode($token);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $topupUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_ENCODING       => '',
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
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return ['ok' => false, 'message' => 'Koneksi tiket upstream error: ' . $err];
    }

    $json = json_decode($response, true);
    return is_array($json) ? $json : ['ok' => false, 'message' => 'Respon tiket bukan JSON valid.'];
}

function dedicated_upstream_fetch_mutasi($token, $startDate, $lastDate) {
    $url = 'https://panel.khfy-store.com/api_v2/mutasi?start_date=' . urlencode($startDate) . '&last_date=' . urlencode($lastDate) . '&token=' . urlencode($token);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_ENCODING       => '',
        CURLOPT_TIMEOUT        => 20,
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
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return ['ok' => false, 'message' => 'Koneksi mutasi upstream error: ' . $err];
    }

    $json = json_decode($response, true);
    return is_array($json) ? $json : ['ok' => false, 'message' => 'Respon mutasi bukan JSON valid.'];
}

// ========================================================================
// 4. ROUTER AKSI ENGINE TOPUP DEDICATED
// ========================================================================
switch ($action) {

    // --------------------------------------------------------------------
    // AKSI 1: CEK / AMBIL TIKET AKTIF (AUTO-REOPEN & 30-MENIT CHECKER)
    // --------------------------------------------------------------------
    case 'get_active_ticket':
    case 'active_ticket':
        $activeTicket = load_active_ticket($activeTicketFile);

        if (!$activeTicket) {
            echo json_encode([
                'status'     => true,
                'has_active' => false,
                'message'    => 'Tidak ada permohonan topup yang sedang aktif.'
            ]);
            exit();
        }

        $now     = time();
        $expires = (int)($activeTicket['expires_at'] ?? 0);

        if ($now > $expires) {
            $refid = $activeTicket['ref_id'] ?? '';
            if (!empty($refid) && function_exists('save_user_transaction') && function_exists('find_transaction_by_any_refid')) {
                $trx = find_transaction_by_any_refid($userData['id'], $refid);
                if ($trx && strtoupper((string)($trx['status'] ?? '')) === 'PENDING') {
                    $trx['status']          = 'GAGAL';
                    $trx['sn']              = 'Kedaluwarsa (Batas 30 Menit)';
                    $trx['message']         = 'Tiket topup otomatis dibatalkan karena melewati batas 30 menit.';
                    $trx['status_override'] = true;
                    $trx['updated_at']      = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);
                }
            }

            if (function_exists('dt17_send_fcm_payment')) {
                dt17_send_fcm_payment($userData['username'], $targetRaw, $refid, 'Topup Dedicated BRI Berhasil');
            }


            clear_active_ticket($activeTicketFile);

            echo json_encode([
                'status'     => true,
                'has_active' => false,
                'expired'    => true,
                'message'    => 'Tiket topup sebelumnya telah kedaluwarsa (30 menit). Silakan buat tiket baru!'
            ]);
            exit();
        }

        $remainingSeconds = max(0, $expires - $now);

        $refid = $activeTicket['ref_id'] ?? '';
        if (!empty($refid) && function_exists('save_user_transaction') && function_exists('find_transaction_by_any_refid')) {
            $existingTrx = find_transaction_by_any_refid($userData['id'], $refid);
            if (!$existingTrx) {
                $nomTransferRaw = (int)($activeTicket['nominal_transfer_raw'] ?? 0);
                $bName = $activeTicket['bank'] ?? 'BRI';
                $rekNo = $activeTicket['rekening'] ?? '600701000029563';
                $anNm  = $activeTicket['atas_nama'] ?? 'N*R AL****YAH';
                $tktId = $activeTicket['ticket_id'] ?? ('TKT-' . date('YmdHis'));

                $trxRecord = [
                    'trx_id'           => $refid,
                    'refid_h2h'        => $refid,
                    'refid_pusat'      => $tktId,
                    'user_id'          => $userData['id'],
                    'username'         => $userData['username'],
                    'nomorwa'          => $userData['nomorwa'] ?? '',
                    'server'           => 'dedicated_topup.php',
                    'server_code'      => 'TOPUP SALDO',
                    'server_name'      => 'Server 1 Dedicated Route',
                    'is_dedicated'     => true,
                    'is_personal_khfy' => true,
                    'wallet_used'      => 'akrab',
                    'kode_produk'      => 'TOPUP_DEDICATED',
                    'produk_nama'      => 'Topup Saldo Server 1 Dedicated',
                    'target'           => $bName . ' ' . $rekNo,
                    'harga'            => $nomTransferRaw,
                    'total_transfer'   => $nomTransferRaw,
                    'status'           => 'PENDING',
                    'status_override'  => false,
                    'sn'               => 'Menunggu Pembayaran (30 Menit)',
                    'message'          => 'Transfer tepat Rp ' . number_format($nomTransferRaw, 0, ',', '.') . ' ke ' . $bName . ' ' . $rekNo . ' a.n ' . $anNm,
                    'created_at'       => date('Y-m-d H:i:s', (int)($activeTicket['created_at'] ?? $now)),
                    'updated_at'       => date('Y-m-d H:i:s'),
                    'is_refunded'      => false
                ];
                save_user_transaction($userData['id'], $trxRecord);
            }
        }

        echo json_encode([
            'status'            => true,
            'has_active'        => true,
            'remaining_seconds' => $remainingSeconds,
            'data'              => $activeTicket
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 2: REQUEST TIKET BARU (100% NOMINAL UNIK ASLI DARI UPSTREAM)
    // --------------------------------------------------------------------
    case 'request_ticket':
    case 'topup':
        $amount = (int)($input['amount'] ?? 0);
        if ($amount < 10000) {
            echo json_encode([
                'status'  => false,
                'message' => 'Minimal pengajuan topup adalah Rp 10.000!'
            ]);
            exit();
        }

        $existingTicket = load_active_ticket($activeTicketFile);
        if ($existingTicket) {
            $now     = time();
            $expires = (int)($existingTicket['expires_at'] ?? 0);

            if ($now <= $expires) {
                $rem = max(0, $expires - $now);
                $refid = $existingTicket['ref_id'] ?? '';
                if (!empty($refid) && function_exists('save_user_transaction') && function_exists('find_transaction_by_any_refid')) {
                    $existingTrx = find_transaction_by_any_refid($userData['id'], $refid);
                    if (!$existingTrx) {
                        $nomTransferRaw = (int)($existingTicket['nominal_transfer_raw'] ?? 0);
                        $bName = $existingTicket['bank'] ?? 'BRI';
                        $rekNo = $existingTicket['rekening'] ?? '600701000029563';
                        $anNm  = $existingTicket['atas_nama'] ?? 'N*R AL****YAH';
                        $tktId = $existingTicket['ticket_id'] ?? ('TKT-' . date('YmdHis'));

                        $trxRecord = [
                            'trx_id'           => $refid,
                            'refid_h2h'        => $refid,
                            'refid_pusat'      => $tktId,
                            'user_id'          => $userData['id'],
                            'username'         => $userData['username'],
                            'nomorwa'          => $userData['nomorwa'] ?? '',
                            'server'           => 'dedicated_topup.php',
                            'server_code'      => 'TOPUP SALDO',
                            'server_name'      => 'Server 1 Dedicated Route',
                            'is_dedicated'     => true,
                            'is_personal_khfy' => true,
                            'wallet_used'      => 'akrab',
                            'kode_produk'      => 'TOPUP_DEDICATED',
                            'produk_nama'      => 'Topup Saldo Server 1 Dedicated',
                            'target'           => $bName . ' ' . $rekNo,
                            'harga'            => $nomTransferRaw,
                            'total_transfer'   => $nomTransferRaw,
                            'status'           => 'PENDING',
                            'status_override'  => false,
                            'sn'               => 'Menunggu Pembayaran (30 Menit)',
                            'message'          => 'Transfer tepat Rp ' . number_format($nomTransferRaw, 0, ',', '.') . ' ke ' . $bName . ' ' . $rekNo . ' a.n ' . $anNm,
                            'created_at'       => date('Y-m-d H:i:s', (int)($existingTicket['created_at'] ?? $now)),
                            'updated_at'       => date('Y-m-d H:i:s'),
                            'is_refunded'      => false
                        ];
                        save_user_transaction($userData['id'], $trxRecord);
                    }
                }

                echo json_encode([
                    'status'            => true,
                    'is_existing'       => true,
                    'has_active'        => true,
                    'remaining_seconds' => $rem,
                    'message'           => 'Anda masih memiliki tiket topup yang sedang berjalan. Selesaikan pembayaran atau tekan tombol Batalkan Topup untuk membuat tiket baru!',
                    'data'              => $existingTicket
                ]);
                exit();
            } else {
                clear_active_ticket($activeTicketFile);
            }
        }

        $loginRes = dedicated_upstream_login($resellerCode, $resellerPass, $resellerPin);
        if (empty($loginRes['ok']) || empty($loginRes['token'])) {
            $errText = $loginRes['message'] ?? 'Kredensial upstream tidak valid';
            echo json_encode([
                'status'  => false,
                'message' => 'Gagal menghubungkan ke server penyedia: ' . $errText . '. Periksa kredensial di pengaturan akun!'
            ]);
            exit();
        }

        $upstreamToken = $loginRes['token'];

        $ticketRes = dedicated_upstream_request_ticket($upstreamToken, $amount);
        if (empty($ticketRes['ok'])) {
            $errText = $ticketRes['message'] ?? 'Gagal membuat tiket di upstream';
            echo json_encode([
                'status'  => false,
                'message' => 'Server penyedia menolak pembuatan tiket: ' . $errText
            ]);
            exit();
        }

        $topupMsg = '';
        if (isset($ticketRes['data']['msg'])) {
            $topupMsg = $ticketRes['data']['msg'];
        } elseif (isset($ticketRes['message'])) {
            $topupMsg = $ticketRes['message'];
        } elseif (isset($ticketRes['msg'])) {
            $topupMsg = $ticketRes['msg'];
        }

        $nominalTransfer    = '';
        $nominalTransferRaw = 0;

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

        if (empty($nominalTransfer) || $nominalTransferRaw <= 0) {
            echo json_encode([
                'status'  => false,
                'message' => 'Gagal mendapatkan nominal unik asli dari server penyedia. Mohon coba beberapa saat lagi!',
                'raw'     => $topupMsg
            ]);
            exit();
        }

        $bankName = 'BRI';
        $rekening = '600701000029563';
        $atasNama = 'N*R AL****YAH';

        $createdAt = time();
        $expiresAt = $createdAt + 1800; // Tepat 30 Menit (1.800 detik)
        $refidH2H  = 'TP1_' . date('YmdHis') . '_' . rand(100, 999);
        $ticketId  = 'TKT-DEDICATED-' . date('YmdHis') . '-' . substr(md5(uniqid(rand(), true)), 0, 4);

        $newTicket = [
            'ticket_id'            => $ticketId,
            'ref_id'               => $refidH2H,
            'user_id'              => $userData['id'],
            'username'             => $userData['username'],
            'nominal_dasar'        => $amount,
            'nominal_transfer'     => 'Rp ' . number_format($nominalTransferRaw, 0, ',', '.'),
            'nominal_transfer_raw' => $nominalTransferRaw,
            'bank'                 => $bankName,
            'rekening'             => $rekening,
            'atas_nama'            => $atasNama,
            'created_at'           => $createdAt,
            'expires_at'           => $expiresAt,
            'status'               => 'PENDING'
        ];

        save_active_ticket($activeTicketFile, $newTicket);

        if (function_exists('save_user_transaction')) {
            $trxRecord = [
                'trx_id'           => $refidH2H,
                'refid_h2h'        => $refidH2H,
                'refid_pusat'      => $ticketId,
                'user_id'          => $userData['id'],
                'username'         => $userData['username'],
                'nomorwa'          => $userData['nomorwa'] ?? '',
                'server'           => 'dedicated_topup.php',
                'server_code'      => 'TOPUP SALDO',
                'server_name'      => 'Server 1 Dedicated Route',
                'is_dedicated'     => true,
                'is_personal_khfy' => true,
                'wallet_used'      => 'akrab',
                'kode_produk'      => 'TOPUP_DEDICATED',
                'produk_nama'      => 'Topup Saldo Server 1 Dedicated',
                'target'           => $bankName . ' ' . $rekening,
                'harga'            => $nominalTransferRaw,
                'total_transfer'   => $nominalTransferRaw,
                'status'           => 'PENDING',
                'status_override'  => false,
                'sn'               => 'Menunggu Pembayaran (30 Menit)',
                'message'          => 'Transfer tepat Rp ' . number_format($nominalTransferRaw, 0, ',', '.') . ' ke ' . $bName . ' ' . $rekening . ' a.n ' . $atasNama,
                'created_at'       => date('Y-m-d H:i:s', $createdAt),
                'updated_at'       => date('Y-m-d H:i:s'),
                'is_refunded'      => false
            ];
            save_user_transaction($userData['id'], $trxRecord);
        }

        echo json_encode([
            'status'            => true,
            'message'           => 'Tiket topup berhasil diterbitkan dengan nominal transfer asli.',
            'remaining_seconds' => 1800,
            'data'              => $newTicket
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 3: AUTO-POLLING CEK MUTASI UPSTREAM (DENGAN LOCK ANTI-BALAPAN)
    // --------------------------------------------------------------------
    case 'check_topup':
    case 'poll_status':
        $lockFp = @fopen($checkLockFile, 'c');
        if ($lockFp) @flock($lockFp, LOCK_EX);
        $releaseCheckLock = function () use ($lockFp) {
            if ($lockFp) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        };

        $activeTicket = load_active_ticket($activeTicketFile);
        if (!$activeTicket) {
            $releaseCheckLock();
            echo json_encode([
                'status'  => true,
                'matched' => false,
                'expired' => true,
                'message' => 'Tiket topup tidak ditemukan atau sudah selesai.'
            ]);
            exit();
        }

        $now     = time();
        $expires = (int)($activeTicket['expires_at'] ?? 0);

        if ($now > $expires) {
            $refid = $activeTicket['ref_id'] ?? '';
            if (!empty($refid) && function_exists('save_user_transaction') && function_exists('find_transaction_by_any_refid')) {
                $trx = find_transaction_by_any_refid($userData['id'], $refid);
                if ($trx && strtoupper((string)($trx['status'] ?? '')) === 'PENDING') {
                    $trx['status']          = 'GAGAL';
                    $trx['sn']              = 'Kedaluwarsa (Batas 30 Menit)';
                    $trx['message']         = 'Tiket topup otomatis dibatalkan karena melewati batas 30 menit.';
                    $trx['status_override'] = true;
                    $trx['updated_at']      = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);
                }
            }

            clear_active_ticket($activeTicketFile);
            $releaseCheckLock();

            echo json_encode([
                'status'  => true,
                'matched' => false,
                'expired' => true,
                'message' => 'Batas waktu transfer 30 menit telah habis.'
            ]);
            exit();
        }

        $targetRaw       = (int)($activeTicket['nominal_transfer_raw'] ?? 0);
        $ticketCreatedAt = (int)($activeTicket['created_at'] ?? ($now - 120));

        $startDate = date('Y-m-d', $ticketCreatedAt);
        $lastDate  = date('Y-m-d');

        $loginRes = dedicated_upstream_login($resellerCode, $resellerPass, $resellerPin);
        if (empty($loginRes['ok']) || empty($loginRes['token'])) {
            $releaseCheckLock();
            echo json_encode([
                'status'            => true,
                'matched'           => false,
                'expired'           => false,
                'remaining_seconds' => max(0, $expires - $now),
                'message'           => 'Sedang memeriksa mutasi...'
            ]);
            exit();
        }

        $upstreamToken = $loginRes['token'];
        $resMutasi     = dedicated_upstream_fetch_mutasi($upstreamToken, $startDate, $lastDate);

        $historyClaims = load_dedicated_topup_history($historyMutasiFile);
        $usedClaimMap  = [];
        foreach ($historyClaims as $hc) {
            $hKey = ($hc['nominal_transfer'] ?? 0) . '_' . ($hc['tgl_mutasi'] ?? '');
            $usedClaimMap[$hKey] = true;
            if (!empty($hc['ticket_id'])) {
                $usedClaimMap['tkt_' . $hc['ticket_id']] = true;
            }
        }

        $matchedItem = null;
        if (!empty($resMutasi['ok']) && !empty($resMutasi['data']) && is_array($resMutasi['data'])) {
            foreach ($resMutasi['data'] as $item) {
                $masuk = isset($item['masuk']) ? (int)$item['masuk'] : 0;
                if ($masuk === $targetRaw) {
                    $itemTgl = trim((string)($item['tgl'] ?? ''));
                    $claimKey = $masuk . '_' . $itemTgl;
                    if (isset($usedClaimMap[$claimKey])) {
                        continue;
                    }

                    $itemTime = parse_khfy_mutasi_time($itemTgl);
                    if ($itemTime > 0 && $itemTime >= ($ticketCreatedAt - 300)) {
                        $matchedItem = $item;
                        break;
                    }
                }
            }
        }

        if ($matchedItem !== null) {
            $refid    = $activeTicket['ref_id'] ?? '';
            $ticketId = $activeTicket['ticket_id'] ?? ('TKT-' . date('YmdHis'));
            $itemTgl  = trim((string)($matchedItem['tgl'] ?? date('Y-m-d H:i:s')));
            $snKet    = clean_api_message($matchedItem['keterangan'] ?? ('Topup Sukses - Rp ' . number_format($targetRaw, 0, ',', '.')));

            record_dedicated_topup_claim($historyMutasiFile, [
                'ticket_id'        => $ticketId,
                'ref_id'           => $refid,
                'nominal_dasar'    => (int)($activeTicket['nominal_dasar'] ?? $targetRaw),
                'nominal_transfer' => $targetRaw,
                'status'           => 'BERHASIL',
                'created_at'       => $ticketCreatedAt,
                'confirmed_at'     => time(),
                'tgl_mutasi'       => $itemTgl,
                'keterangan'       => $snKet,
                'balance'          => $matchedItem['balance'] ?? 0
            ]);

            if (!empty($refid) && function_exists('save_user_transaction') && function_exists('find_transaction_by_any_refid')) {
                $trx = find_transaction_by_any_refid($userData['id'], $refid);
                if ($trx) {
                    $trx['status']          = 'BERHASIL';
                    $trx['sn']              = $snKet;
                    $trx['message']         = 'Saldo telah berhasil masuk ke akun Server 1 Dedicated.';
                    $trx['status_override'] = true;
                    $trx['updated_at']      = date('Y-m-d H:i:s');
                    save_user_transaction($userData['id'], $trx);
                }
            }

            if (function_exists('ledger_topup')) {
                ledger_topup($userData['id'], $targetRaw, [
                    'refid'       => $refid,
                    'wallet'      => 'akrab',
                    'kode_produk' => 'TOPUP_DEDICATED',
                    'target'      => ($activeTicket['bank'] ?? 'BRI') . ' ' . ($activeTicket['rekening'] ?? ''),
                    'server'      => 'TOPUP DEDICATED',
                    'status'      => 'BERHASIL',
                    'catatan'     => 'Topup Dedicated Settled Otomatis (' . $resellerCode . ')',
                    'admin'       => 'Dedicated Gateway'
                ]);
            }

            clear_active_ticket($activeTicketFile);

            $freshBalanceInt = 0;
            $freshLogin = dedicated_upstream_login($resellerCode, $resellerPass, $resellerPin);
            if (!empty($freshLogin['ok'])) {
                $freshMsg = (string)($freshLogin['provider']['msg'] ?? '');
                if (preg_match('/Saldo\s+Rp\.?\s*([0-9.,]+)/i', $freshMsg, $mFresh)) {
                    $freshBalanceInt = (int)str_replace([',', '.'], '', rtrim(trim($mFresh[1]), ','));
                    sync_upstream_balance_to_user_json($userDir, $freshBalanceInt);
                }
            }

            $releaseCheckLock();
            echo json_encode([
                'status'        => true,
                'matched'       => true,
                'expired'       => false,
                'message'       => 'Pembayaran terverifikasi! Saldo sebesar Rp ' . number_format($targetRaw, 0, ',', '.') . ' telah masuk ke akun Server 1 Dedicated Anda.',
                'amount_raw'    => $targetRaw,
                'fresh_balance' => $freshBalanceInt,
                'ref_id'        => $refid
            ]);
            exit();
        }

        $releaseCheckLock();
        echo json_encode([
            'status'            => true,
            'matched'           => false,
            'expired'           => false,
            'remaining_seconds' => max(0, $expires - $now),
            'message'           => 'Menunggu transfer masuk ke rekening tujuan...'
        ]);
        break;

    // ----------------------------------------------------
    // AKSI 4: BATALKAN TIKET MANDIRI OLEH PENGGUNA
    // ----------------------------------------------------
    case 'cancel_ticket':
    case 'cancel':
        $activeTicket = load_active_ticket($activeTicketFile);

        if (!$activeTicket) {
            echo json_encode([
                'status'  => true,
                'message' => 'Tidak ada tiket topup aktif yang perlu dibatalkan.'
            ]);
            exit();
        }

        $refid = $activeTicket['ref_id'] ?? '';
        if (!empty($refid) && function_exists('save_user_transaction') && function_exists('find_transaction_by_any_refid')) {
            $trx = find_transaction_by_any_refid($userData['id'], $refid);
            if ($trx && strtoupper((string)($trx['status'] ?? '')) === 'PENDING') {
                $trx['status']          = 'GAGAL';
                $trx['sn']              = 'Dibatalkan oleh Pengguna';
                $trx['message']         = 'Permohonan tiket topup dibatalkan mandiri oleh pengguna.';
                $trx['status_override'] = true;
                $trx['updated_at']      = date('Y-m-d H:i:s');
                save_user_transaction($userData['id'], $trx);
            }
        }

        clear_active_ticket($activeTicketFile);

        echo json_encode([
            'status'  => true,
            'message' => 'Tiket topup berhasil dibatalkan. Anda dapat membuat pengajuan nominal baru sekarang!'
        ]);
        break;

    // --------------------------------------------------------------------
    // AKSI 5: CEK SISA SALDO LIVE & SINKRONKAN SECARA FISIK KE user.json
    // --------------------------------------------------------------------
    case 'balance':
    case 'profile':
        $loginRes = dedicated_upstream_login($resellerCode, $resellerPass, $resellerPin);
        if (empty($loginRes['ok'])) {
            echo json_encode([
                'status'  => false,
                'message' => 'Gagal membaca saldo penyedia: ' . ($loginRes['message'] ?? 'Error login')
            ]);
            exit();
        }

        $providerMsg  = (string)($loginRes['provider']['msg'] ?? '');
        $saldoVal     = '0';
        $saldoNumeric = 0;

        if (preg_match('/Saldo\s+Rp\.?\s*([0-9.,]+)/i', $providerMsg, $mSaldo)) {
            $saldoVal     = rtrim(trim($mSaldo[1]), ',');
            $saldoNumeric = (int)str_replace([',', '.'], '', $saldoVal);
        }

        sync_upstream_balance_to_user_json($userDir, $saldoNumeric);

        echo json_encode([
            'status'        => true,
            'server_name'   => 'Server 1 Dedicated Route',
            'saldo'         => 'Rp ' . $saldoVal,
            'saldo_numeric' => $saldoNumeric,
            'is_synced'     => true,
            'waktu'         => date('d-m-Y H:i:s') . ' WIB'
        ]);
        break;

    default:
        echo json_encode([
            'status'  => false,
            'message' => "Aksi '$action' tidak dikenali pada Dedicated Topup Gateway!"
        ]);
        break;
}
