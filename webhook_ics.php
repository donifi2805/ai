<?php
// api/webhook_ics.php - Dedicated Inbound Webhook Receiver for ICS Store (Auto-Status Sync, Dedicated Dompet Saldo API 3 Auto-Refund & Outbound Reseller Relay)
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');

// Hanya izinkan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. Only POST is accepted.']);
    exit();
}

// Muat core helper autentikasi & pembukuan ledger
require_once __DIR__ . '/sysdatabase/auth_helper.php';

// Tangkap payload mentah dari ICS Store
$rawInput = file_get_contents('php://input');
$payload  = json_decode((string)$rawInput, true);

if (!is_array($payload) || empty($payload)) {
    $payload = $_POST;
}

// Helper logging webhook ke data_private/webhook_logs.json
function log_ics_webhook_activity($entry) {
    $dir = dirname(__DIR__) . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $logFile = $dir . '/webhook_logs.json';

    $logs = [];
    if (file_exists($logFile)) {
        $parsed = json_decode((string)@file_get_contents($logFile), true);
        if (is_array($parsed)) $logs = $parsed;
    }

    array_unshift($logs, $entry);
    if (count($logs) > 300) {
        $logs = array_slice($logs, 0, 300);
    }

    @file_put_contents($logFile, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$refid        = trim((string)($payload['refid'] ?? ($payload['ref_id'] ?? ($payload['ref_id_custom'] ?? ''))));
$statusRaw    = strtolower(trim((string)($payload['status'] ?? '')));
$supplierTrx  = trim((string)($payload['supplier_trxid'] ?? ($payload['ics_reference'] ?? '')));
$noteMsg      = trim((string)($payload['note'] ?? ''));
$mainMessage  = trim((string)($payload['message'] ?? ''));
$clientIp     = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

if (empty($refid)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid payload: RefID parameter is required.'
    ]);
    exit();
}

// Cari transaksi pemilik berdasarkan RefID Pusat atau RefID H2H
$foundObj = null;
if (function_exists('find_transaction_by_refid_pusat')) {
    $foundObj = find_transaction_by_refid_pusat($refid);
}

if (!$foundObj && function_exists('find_transaction_by_any_refid')) {
    $directTrx = find_transaction_by_any_refid('', $refid);
    if ($directTrx && !empty($directTrx['user_id'])) {
        $uDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($directTrx['user_id']) : null;
        $foundObj = [
            'user_dir' => $uDir,
            'user'     => $uDir ? read_user_from_dir($uDir) : null,
            'user_id'  => $directTrx['user_id'],
            'trx'      => $directTrx
        ];
    }
}

if (!$foundObj || empty($foundObj['trx'])) {
    // Catat log webhook tapi tetap kembalikan 200 agar ICS tidak me-retry tanpa henti
    log_ics_webhook_activity([
        'time'         => date('Y-m-d H:i:s'),
        'ip'           => $clientIp,
        'source'       => 'ICS_WEBHOOK',
        'refid_pusat'  => $refid,
        'refid_h2h'    => '-',
        'user'         => 'NOT_FOUND',
        'status'       => strtoupper($statusRaw),
        'sn'           => $noteMsg ?: '-',
        'relay_status' => 'SKIPPED (TRX NOT FOUND)',
        'raw_message'  => substr((string)$rawInput, 0, 300)
    ]);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => "Transaction [{$refid}] not found on this system, callback acknowledged."
    ]);
    exit();
}

$trx       = $foundObj['trx'];
$userId    = $foundObj['user_id'];
$userData  = $foundObj['user'];
$oldStatus = strtoupper(trim((string)($trx['status'] ?? 'PENDING')));
$harga     = (int)($trx['harga'] ?? 0);
$refidH2h  = (string)($trx['refid_h2h'] ?? $refid);

// Evaluasi status dari ICS Store
$isSuccess = ($statusRaw === 'success' || $statusRaw === 'berhasil' || (!empty($payload['success']) && $statusRaw !== 'failed'));
$isFailed  = ($statusRaw === 'failed' || $statusRaw === 'gagal' || $statusRaw === 'error');

$newStatus = 'PENDING';
$finalSn   = $trx['sn'] ?? '-';
$finalMsg  = $trx['message'] ?? '';

if ($isSuccess) {
    $newStatus = 'BERHASIL';
    // Pada sukses, field 'note' memuat Serial Number (SN)
    $finalSn   = ($noteMsg !== '' && $noteMsg !== '-') ? clean_api_message($noteMsg) : ($trx['sn'] ?? '-');
    $finalMsg  = clean_api_message($mainMessage ?: 'Transaksi Berhasil.');
} elseif ($isFailed) {
    $newStatus = 'GAGAL';
    // Pada gagal, field 'note' atau 'message' memuat alasan penolakan
    $finalSn   = '-';
    $finalMsg  = clean_api_message($noteMsg ?: ($mainMessage ?: 'Transaksi Gagal di Server Provider.'));
}

// Eksekusi mutasi jika status berubah
$refundDone = false;
if ($newStatus === 'GAGAL') {
    $alreadyRefunded = !empty($trx['is_refunded']);
    if (!$alreadyRefunded && $oldStatus !== 'GAGAL' && $harga > 0) {
        $refRes = ledger_refund($userId, $harga, [
            'refid'       => $refidH2h,
            'refid_pusat' => $refid,
            'wallet'      => 'api3',
            'kode_produk' => $trx['kode_produk'] ?? '',
            'target'      => $trx['target'] ?? '',
            'server'      => 'api3',
            'status'      => 'GAGAL',
            'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? 'Produk API 3'),
            'catatan'     => 'Status Webhook ICS GAGAL: ' . $finalMsg
        ]);
        $refundDone = ($refRes !== false);
        $trx['is_refunded'] = $refundDone;
    } else {
        $trx['is_refunded'] = true;
    }
}

// Simpan data transaksi terbaru
$trx['status']          = $newStatus;
$trx['sn']              = $finalSn;
$trx['message']         = $finalMsg;
$trx['status_override'] = true;
$trx['updated_at']      = date('Y-m-d H:i:s');
if (!empty($supplierTrx)) {
    $trx['trx_id_upstream'] = $supplierTrx;
}

save_user_transaction($userId, $trx);

// Relay callback otomatis ke URL reseller (jika mitra mengaturnya)
$relayStatus = 'NO_CALLBACK_URL';
if (!empty($userData) && !empty($userData['callback_url'])) {
    $resRelay = dispatch_reseller_callback($userData, $trx);
    $relayStatus = ($resRelay && isset($resRelay['http_code'])) ? ('HTTP ' . $resRelay['http_code']) : 'DISPATCH_ERROR';
}

// Catat log audit aktivitas webhook
log_ics_webhook_activity([
    'time'         => date('Y-m-d H:i:s'),
    'ip'           => $clientIp,
    'source'       => 'ICS_WEBHOOK',
    'refid_pusat'  => $refid,
    'refid_h2h'    => $refidH2h,
    'user'         => $trx['username'] ?? $userId,
    'status'       => $newStatus,
    'sn'           => $finalSn,
    'relay_status' => $relayStatus,
    'raw_message'  => substr((string)$rawInput, 0, 300)
]);

http_response_code(200);
echo json_encode([
    'success'      => true,
    'message'      => "Webhook ICS processed successfully. Status: {$newStatus}",
    'refid_pusat'  => $refid,
    'refid_h2h'    => $refidH2h,
    'status'       => $newStatus,
    'sn'           => $finalSn,
    'refund_done'  => $refundDone,
    'relay_status' => $relayStatus
]);