<?php
// public_html/callback_api2.php - Inbound Webhook Listener KaJe Store, Offline User Auto-Updater, Telegram Channel Trx Auto-Notifier, Telegram Downline Auto-Notifier & Relay Logger
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: text/plain; charset=utf-8');

// Muat core helper dari lokasi api/sysdatabase/
if (file_exists(__DIR__ . '/api/sysdatabase/auth_helper.php')) {
    require_once __DIR__ . '/api/sysdatabase/auth_helper.php';
} elseif (file_exists(__DIR__ . '/sysdatabase/auth_helper.php')) {
    require_once __DIR__ . '/sysdatabase/auth_helper.php';
} elseif (file_exists(__DIR__ . '/auth_helper.php')) {
    require_once __DIR__ . '/auth_helper.php';
} else {
    http_response_code(500);
    echo "ERROR: Core helper not found";
    exit;
}

// 1. TANGKAP DATA WEBHOOK DARI KAJE STORE (JSON Body / POST / GET)
$rawBody  = file_get_contents('php://input');
$jsonBody = json_decode($rawBody, true) ?: [];
$params   = array_merge($_GET, $_POST, $jsonBody);

$clientIp = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

// Helper Menyimpan Log Terstruktur untuk Debugging di Panel Admin
function save_structured_webhook_log_api2($entry) {
    $dir = __DIR__ . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $file = $dir . '/webhook_logs.json';

    $fp = @fopen($file, 'c+');
    if ($fp && @flock($fp, LOCK_EX)) {
        $raw = @stream_get_contents($fp);
        $logs = json_decode($raw, true) ?: [];
        array_unshift($logs, $entry);
        if (count($logs) > 200) {
            $logs = array_slice($logs, 0, 200);
        }
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    if ($fp) @fclose($fp);
}

// Ekstrak parameter dari payload KaJe Store
$refidH2H   = trim((string)($params['ref_id'] ?? $params['refid'] ?? ''));
$trxIdPusat = trim((string)($params['trx_id'] ?? $params['id'] ?? ''));
$rawStatus  = strtolower(trim((string)($params['status'] ?? '')));
$rawMessage = trim((string)($params['message'] ?? $params['msg'] ?? ''));
$rawSn      = trim((string)($params['serial_number'] ?? $params['sn'] ?? ''));

// Validasi Parameter Wajib
if (empty($refidH2H) && empty($trxIdPusat)) {
    save_structured_webhook_log_api2([
        'time'         => date('Y-m-d H:i:s'),
        'ip'           => $clientIp,
        'refid_pusat'  => $trxIdPusat ?: '-',
        'refid_h2h'    => $refidH2H ?: '-',
        'username'     => '-',
        'status'       => 'INVALID',
        'sn'           => '-',
        'relay_status' => 'SKIPPED (Parameter ref_id/trx_id kosong)',
        'raw_message'  => $rawMessage ?: '(kosong)'
    ]);
    http_response_code(400);
    echo "FAILED: Missing ref_id or trx_id parameter";
    exit;
}

// 2. CARI TRANSAKSI USER SECARA OTOMATIS BERDASARKAN REFID & UPSTREAM ID
$found = null;

// Tahap A: Cari via ref_id yang dikirim KaJe
if (!empty($refidH2H)) {
    $foundTrx = find_transaction_by_any_refid('', $refidH2H);
    if ($foundTrx) {
        $ownerId = $foundTrx['user_id'] ?? '';
        $userDir = $ownerId ? resolve_user_dir_by_id($ownerId) : null;
        $uData   = $userDir ? read_user_from_dir($userDir) : null;
        $found = [
            'trx'      => $foundTrx,
            'user_id'  => $ownerId,
            'user_dir' => $userDir,
            'user'     => $uData
        ];
    }
}

// Tahap B: Cari via trx_id (nomor urut server KaJe yang dicatat saat order)
if (!$found && !empty($trxIdPusat)) {
    $found = find_transaction_by_refid_pusat($trxIdPusat);
    if (!$found) {
        $foundTrx = find_transaction_by_any_refid('', $trxIdPusat);
        if ($foundTrx) {
            $ownerId = $foundTrx['user_id'] ?? '';
            $userDir = $ownerId ? resolve_user_dir_by_id($ownerId) : null;
            $uData   = $userDir ? read_user_from_dir($userDir) : null;
            $found = [
                'trx'      => $foundTrx,
                'user_id'  => $ownerId,
                'user_dir' => $userDir,
                'user'     => $uData
            ];
        }
    }
}

if (!$found || empty($found['trx'])) {
    save_structured_webhook_log_api2([
        'time'         => date('Y-m-d H:i:s'),
        'ip'           => $clientIp,
        'refid_pusat'  => $trxIdPusat ?: '-',
        'refid_h2h'    => $refidH2H ?: '-',
        'username'     => '-',
        'status'       => 'NOT_FOUND',
        'sn'           => '-',
        'relay_status' => 'SKIPPED (Transaksi tidak ditemukan di database H2H)',
        'raw_message'  => $rawMessage
    ]);
    echo "OK: Transaction refid not found in local system";
    exit;
}

$trx       = $found['trx'];
$userId    = $found['user_id'];
$userDir   = $found['user_dir'];
$uData     = $found['user'];
$oldStatus = strtoupper($trx['status'] ?? 'PENDING');

// Update refid_pusat jika disediakan oleh KaJe
if (!empty($trxIdPusat) && empty($trx['refid_pusat'])) {
    $trx['refid_pusat'] = $trxIdPusat;
}

// Jika transaksi sudah final (BERHASIL / GAGAL), abaikan agar tidak terjadi refund ganda
if ($oldStatus === 'BERHASIL' || $oldStatus === 'GAGAL') {
    save_structured_webhook_log_api2([
        'time'         => date('Y-m-d H:i:s'),
        'ip'           => $clientIp,
        'refid_pusat'  => $trxIdPusat ?: ($trx['refid_pusat'] ?? '-'),
        'refid_h2h'    => $trx['refid_h2h'] ?? '-',
        'username'     => $trx['username'] ?? ($uData['username'] ?? '-'),
        'status'       => $oldStatus,
        'sn'           => $trx['sn'] ?? '-',
        'relay_status' => 'IGNORED (Sudah berstatus final)',
        'raw_message'  => $rawMessage
    ]);
    echo "OK: Transaction already in final state ({$oldStatus})";
    exit;
}

// 3. DETEKSI STATUS & EKSTRAKSI SN BERSIH DARI KAJE
$newStatus = 'PENDING';
if (in_array($rawStatus, ['success', 'sukses', 'berhasil', 'done', 'completed'], true) || preg_match('/\b(sukses|berhasil|success|done)\b/i', $rawMessage)) {
    $newStatus = 'BERHASIL';
} elseif (in_array($rawStatus, ['failed', 'gagal', 'batal', 'canceled', 'rejected', 'error'], true) || preg_match('/\b(gagal|failed|batal|canceled|rejected|error|ditolak)\b/i', $rawMessage)) {
    $newStatus = 'GAGAL';
}

$detectedSn = clean_api_message($rawSn ?: '-');
$cleanMsg   = clean_api_message($rawMessage ?: ($newStatus === 'BERHASIL' ? 'Transaksi Berhasil' : 'Transaksi Gagal'));

$trx['status']     = $newStatus;
$trx['updated_at'] = date('Y-m-d H:i:s');
if ($detectedSn !== '-' && !empty($detectedSn)) {
    $trx['sn'] = $detectedSn;
}
if (!empty($cleanMsg) && $cleanMsg !== '-') {
    $trx['message'] = $cleanMsg;
}

// 4. JIKA TRANSAKSI GAGAL: AUTO-REFUND ATOMIK KE saldo_api2
if ($newStatus === 'GAGAL' && empty($trx['is_refunded'])) {
    $harga = (int)($trx['harga'] ?? 0);
    if ($harga > 0) {
        ledger_refund($userId, $harga, [
            'refid'       => $trx['refid_h2h'] ?? '-',
            'refid_pusat' => $trxIdPusat ?: ($trx['refid_pusat'] ?? ''),
            'wallet'      => 'api2',
            'kode_produk' => $trx['kode_produk'] ?? '',
            'target'      => $trx['target'] ?? '',
            'server'      => 'api2',
            'status'      => 'GAGAL',
            'keterangan'  => 'Refund ' . (function_exists('ledger_product_name') ? ledger_product_name($trx['kode_produk'] ?? '') : ($trx['kode_produk'] ?? 'Produk')),
            'catatan'     => "Auto-refund webhook KaJe Store (User Offline): {$cleanMsg}"
        ]);
        $trx['is_refunded'] = true;
    }
}

// 5. SIMPAN PERUBAHAN STATUS KE SILO DISK USER
save_user_transaction($userId, $trx);

// AUTO-TRIGGER NOTIFIKASI TRANSAKSI PRODUK BERHASIL KE TELEGRAM
if ($newStatus === 'BERHASIL' && $oldStatus !== 'BERHASIL') {
    $isTopup = (
        ($trx['server_code'] ?? '') === 'TOPUP SALDO' ||
        ($trx['kode_produk'] ?? '') === 'SALDO' ||
        strpos((string)($trx['refid_h2h'] ?? ''), 'TP-') === 0 ||
        strpos((string)($trx['refid_h2h'] ?? ''), 'TP1_') === 0
    );

    if (!$isTopup && function_exists('dt17_send_telegram_trx_notif')) {
        $pName = function_exists('ledger_product_name') ? ledger_product_name($trx['kode_produk'] ?? '', $trx['produk_nama'] ?? '') : ($trx['produk_nama'] ?? $trx['kode_produk'] ?? '');
        dt17_send_telegram_trx_notif([
            'product' => $pName,
            'target'  => $trx['target'] ?? '',
            'price'   => (int)($trx['harga'] ?? 0),
            'trx_id'  => $trx['refid_pusat'] ?: ($trx['refid_h2h'] ?: ($trxIdPusat ?: rand(1000000, 9999999))),
            'waktu'   => function_exists('dt17_format_indo_datetime') ? dt17_format_indo_datetime(time()) : date('d F Y | H:i:s')
        ]);
    }
}

// 6. RELAY OUTBOUND CALLBACK KE RESELLER (Bila Reseller Menyetel URL Callback)
$relayResultStr = 'TIDAK_ADA_CALLBACK_URL';
if ($uData) {
    $resDispatch = dispatch_reseller_callback($uData, $trx);
    if ($resDispatch && !empty($resDispatch['sent'])) {
        $relayResultStr = 'TERKIRIM (HTTP ' . ($resDispatch['http_code'] ?? 200) . ')';
    }
}

// ==========================================================
// 6.1 AUTO-DISPATCH NOTIFIKASI KE DOWNLINE BOT TELEGRAM
// ==========================================================
if ($userDir && file_exists(__DIR__ . '/api/telebot_order.php')) {
    if (!function_exists('sendTeleApi')) {
        function sendTeleApi($method, $payload, $token) {
            if (empty($token)) return null;
            $ch = curl_init("https://api.telegram.org/bot{$token}/{$method}");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_TIMEOUT        => 12
            ]);
            $res = curl_exec($ch);
            curl_close($ch);
            return json_decode($res, true);
        }
    }

    if (!function_exists('add_downline_balance')) {
        function add_downline_balance($downlineDir, $teleId, $amount) {
            $amount = (int)$amount;
            if ($amount <= 0) return 0;
            $file = $downlineDir . '/' . preg_replace('/\D/', '', (string)$teleId) . '.json';
            $fp = @fopen($file, 'c+');
            if (!$fp) return 0;
            $newSaldo = 0;
            if (@flock($fp, LOCK_EX)) {
                $content = @stream_get_contents($fp);
                $d = json_decode($content, true) ?: [];
                $cur = (int)($d['saldo'] ?? 0);
                $newSaldo = $cur + $amount;
                $d['saldo'] = $newSaldo;
                $d['updated_at'] = date('Y-m-d H:i:s');
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                fflush($fp);
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
            return $newSaldo;
        }
    }

    require_once __DIR__ . '/api/telebot_order.php';
    if (function_exists('telebot_notify_downline_trx_update')) {
        $botRefId = $trx['refid_h2h'] ?? $refidH2H;
        telebot_notify_downline_trx_update($userDir, $botRefId, $newStatus, $detectedSn, $cleanMsg);
    }
}

// 7. CATAT EVENT KE LOG DEBUGGER PANEL ADMIN
save_structured_webhook_log_api2([
    'time'         => date('Y-m-d H:i:s'),
    'ip'           => $clientIp,
    'refid_pusat'  => $trxIdPusat ?: ($trx['refid_pusat'] ?? '-'),
    'refid_h2h'    => $trx['refid_h2h'] ?? '-',
    'username'     => $trx['username'] ?? ($uData['username'] ?? '-'),
    'status'       => $newStatus,
    'sn'           => $trx['sn'] ?? '-',
    'relay_status' => $relayResultStr,
    'raw_message'  => $rawMessage
]);

// 8. RESPON KONFIRMASI KE KAJE STORE
echo "OK";
exit;