<?php
// webhook.php - Inbound Webhook Receiver Resmi Server 1 Pusat (KHFY Store)
// Sinkron dengan pola pembacaan riwayat semua user PanelAdmin (get_users_data + deep scan user/*/riwayat)
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/api/sysdatabase/auth_helper.php';

if (!function_exists('dt17_append_webhook_log_api1')) {
    function dt17_append_webhook_log_api1($entry) {
        $dir = __DIR__ . '/data_private';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $logFile = $dir . '/webhook_logs.json';

        $fp = @fopen($logFile, 'c+');
        if ($fp && @flock($fp, LOCK_EX)) {
            $raw  = stream_get_contents($fp);
            $logs = json_decode((string)$raw, true);
            if (!is_array($logs)) $logs = [];

            array_unshift($logs, $entry);
            if (count($logs) > 250) {
                $logs = array_slice($logs, 0, 250);
            }

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
        if ($fp) @fclose($fp);
    }
}

/**
 * Pencarian transaksi lintas semua user — sinkron dengan cara PanelAdmin membaca riwayat seluruh user
 */
function dt17_find_trx_across_all_users($reffid, $trxid = '') {
    $candidates = array_values(array_unique(array_filter([
        trim((string)$reffid),
        trim((string)$trxid)
    ])));

    if (empty($candidates)) return null;

    // Lapis 1: Coba helper bawaan dengan user_id kosong
    if (function_exists('find_transaction_by_any_refid')) {
        foreach ($candidates as $cid) {
            $trx = find_transaction_by_any_refid('', $cid);
            if (is_array($trx) && !empty($trx)) {
                return $trx;
            }
        }
    }

    // Lapis 2: Loop semua user dari get_users_data() seperti PanelAdmin
    if (function_exists('get_users_data') && function_exists('find_transaction_by_any_refid')) {
        $allUsers = get_users_data();
        if (is_array($allUsers)) {
            foreach ($allUsers as $u) {
                $uid = trim((string)($u['id'] ?? $u['uid'] ?? ''));
                if ($uid === '') continue;
                foreach ($candidates as $cid) {
                    $trx = find_transaction_by_any_refid($uid, $cid);
                    if (is_array($trx) && !empty($trx)) {
                        if (empty($trx['user_id'])) $trx['user_id'] = $uid;
                        if (empty($trx['username'])) $trx['username'] = $u['username'] ?? '-';
                        return $trx;
                    }
                }
            }
        }
    }

    // Lapis 3: Deep scan langsung ke folder fisik user/*/riwayat/*.json
    $baseDir = function_exists('get_user_base_dir')
        ? get_user_base_dir()
        : (is_dir(__DIR__ . '/user') ? __DIR__ . '/user' : ($_SERVER['DOCUMENT_ROOT'] . '/user'));

    if (!is_dir($baseDir)) return null;

    $lowerCandidates = array_map('strtolower', $candidates);
    $riwayatFiles = (array)glob($baseDir . '/*/riwayat/*.json');

    foreach ($riwayatFiles as $rf) {
        if (!is_file($rf)) continue;
        $raw = @file_get_contents($rf);
        if (!$raw) continue;

        // Filter cepat sebelum json_decode agar hemat CPU
        $matchedFast = false;
        foreach ($candidates as $cid) {
            if (stripos($raw, $cid) !== false) {
                $matchedFast = true;
                break;
            }
        }
        if (!$matchedFast) continue;

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) continue;

        // Mendukung format single-object maupun array of transactions
        $items = isset($decoded[0]) && is_array($decoded[0]) ? $decoded : [$decoded];
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $fields = [
                strtolower(trim((string)($item['refid_pusat'] ?? ''))),
                strtolower(trim((string)($item['refid_h2h'] ?? ''))),
                strtolower(trim((string)($item['trx_id'] ?? ''))),
                strtolower(trim((string)($item['trx_id_upstream'] ?? ''))),
                strtolower(trim((string)($item['ref_id'] ?? '')))
            ];
            foreach ($lowerCandidates as $lc) {
                if ($lc !== '' && in_array($lc, $fields, true)) {
                    // Lengkapi user_id & username dari user.json induk jika belum ada
                    if (empty($item['user_id']) || empty($item['username'])) {
                        $uDir = dirname(dirname($rf));
                        $uJson = $uDir . '/user.json';
                        if (is_file($uJson)) {
                            $uData = json_decode(@file_get_contents($uJson), true);
                            if (is_array($uData)) {
                                if (empty($item['user_id'])) $item['user_id'] = $uData['id'] ?? $uData['uid'] ?? '';
                                if (empty($item['username'])) $item['username'] = $uData['username'] ?? '-';
                            }
                        }
                    }
                    return $item;
                }
            }
        }
    }

    return null;
}

$clientIp = $_SERVER['HTTP_CF_CONNECTING_IP']
    ?? (isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]) : null)
    ?? ($_SERVER['REMOTE_ADDR'] ?? '-');

// 1. Ambil payload message dari GET query, POST form, atau JSON body
$message = $_GET['message'] ?? null;
if ($message === null) {
    if (isset($_POST['message']) && is_string($_POST['message'])) {
        $message = $_POST['message'];
    } else {
        $rawBody = file_get_contents('php://input');
        if ($rawBody !== false && strlen($rawBody) > 0) {
            $jsonBody = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                if (isset($jsonBody['message']) && is_string($jsonBody['message'])) {
                    $message = $jsonBody['message'];
                } elseif (isset($jsonBody['msg']) && is_string($jsonBody['msg'])) {
                    $message = $jsonBody['msg'];
                }
            }
        }
    }
}

$message = is_string($message) ? trim($message) : '';

if ($message === '') {
    dt17_append_webhook_log_api1([
        'time'         => date('Y-m-d H:i:s'),
        'ip'           => $clientIp,
        'refid_pusat'  => '-',
        'refid_h2h'    => '-',
        'username'     => '-',
        'status'       => 'GAGAL',
        'sn'           => '-',
        'relay_status' => 'Ditolak (message kosong)',
        'raw_message'  => '(empty payload)'
    ]);
    http_response_code(400);
    echo json_encode(['ok' => false, 'status' => false, 'error' => 'message kosong'], JSON_UNESCAPED_UNICODE);
    exit();
}

// 2. Regex parsing pesan KHFY (mendukung reffid alfanumerik seperti KF-0812-1234567 maupun UUID)
$pattern = '~RC=(?P<reffid>[A-Za-z0-9_-]+)\s+TrxID=(?P<trxid>\d+)\s+(?P<produk>[A-Za-z0-9_-]+)\.(?P<tujuan>\d+)\s+(?P<status_text>[A-Za-z]+)\s*(?P<keterangan>.*?)(?:\s+Saldo[\s\S]*?)?(?:\bresult=(?P<status_code>\d+))?\s*>?$~is';

if (!preg_match($pattern, $message, $m)) {
    dt17_append_webhook_log_api1([
        'time'         => date('Y-m-d H:i:s'),
        'ip'           => $clientIp,
        'refid_pusat'  => '-',
        'refid_h2h'    => '-',
        'username'     => '-',
        'status'       => 'PENDING',
        'sn'           => '-',
        'relay_status' => 'Format tidak cocok regex',
        'raw_message'  => $message
    ]);
    echo json_encode(['ok' => false, 'status' => false, 'error' => 'format tidak dikenali'], JSON_UNESCAPED_UNICODE);
    exit();
}

$trxid       = trim((string)($m['trxid'] ?? ''));
$reffid      = trim((string)($m['reffid'] ?? ''));
$produk      = strtoupper(trim((string)($m['produk'] ?? '')));
$tujuan      = trim((string)($m['tujuan'] ?? ''));
$status_text = trim((string)($m['status_text'] ?? ''));
$keterangan  = trim((string)($m['keterangan'] ?? ''));

// 3. Normalisasi status_code (0 = SUKSES, 1 = GAGAL)
$status_code = null;
if (isset($m['status_code']) && $m['status_code'] !== '') {
    $status_code = (int)$m['status_code'];
} else {
    if (preg_match('~sukses|berhasil~i', $status_text)) {
        $status_code = 0;
    } elseif (preg_match('~gagal|batal|tolak|error~i', $status_text)) {
        $status_code = 1;
    }
}

$newStatus = 'PENDING';
if ($status_code === 0) {
    $newStatus = 'BERHASIL';
} elseif ($status_code === 1) {
    $newStatus = 'GAGAL';
}

// Ekstraksi SN dari keterangan KHFY
$extractedSn = '-';
if ($keterangan !== '') {
    if (function_exists('extract_sn_from_message')) {
        $ex = extract_sn_from_message($keterangan);
        if (!empty($ex) && $ex !== '-') {
            $extractedSn = $ex;
        }
    }
    if ($extractedSn === '-') {
        if (preg_match('/(?:SN|Serial|Ref|VSN|Token)\s*[:=]\s*([^\s\/,;]+)/i', $keterangan, $snMatch)) {
            $extractedSn = trim($snMatch[1]);
        } elseif ($newStatus === 'BERHASIL') {
            $cleanKet = trim(preg_replace('/^(?:SN|Serial)\s*[:=\-]?\s*/i', '', $keterangan));
            if ($cleanKet !== '') {
                $extractedSn = function_exists('clean_api_message') ? clean_api_message($cleanKet) : $cleanKet;
            }
        }
    }
}

$cleanedNote = function_exists('clean_api_message')
    ? clean_api_message($keterangan !== '' ? $keterangan : $status_text)
    : ($keterangan !== '' ? $keterangan : $status_text);

// 4. Cari transaksi pada seluruh user (sinkron PanelAdmin + retry anti race-condition)
$trx = dt17_find_trx_across_all_users($reffid, $trxid);

if (!$trx) {
    usleep(600000); // Tunggu 0.6 detik jika webhook lebih cepat dari write disk api1v2.php
    $trx = dt17_find_trx_across_all_users($reffid, $trxid);
}

if (!$trx) {
    dt17_append_webhook_log_api1([
        'time'         => date('Y-m-d H:i:s'),
        'ip'           => $clientIp,
        'refid_pusat'  => $reffid,
        'refid_h2h'    => '-',
        'username'     => 'Tidak Ditemukan',
        'status'       => $newStatus,
        'sn'           => $extractedSn,
        'relay_status' => 'RefID tidak cocok di riwayat user',
        'raw_message'  => $message
    ]);

    echo json_encode([
        'ok'      => true,
        'status'  => true,
        'warning' => 'Transaksi dengan reffid tidak ditemukan di database lokal',
        'parsed'  => [
            'trxid'       => $trxid,
            'reffid'      => $reffid,
            'produk'      => $produk,
            'tujuan'      => $tujuan,
            'status_text' => $status_text,
            'status_code' => $status_code,
            'keterangan'  => $keterangan
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$ownerId     = (string)($trx['user_id'] ?? '');
$ownerName   = (string)($trx['username'] ?? '-');
$refidH2H    = (string)($trx['refid_h2h'] ?? '-');
$oldStatus   = strtoupper(trim((string)($trx['status'] ?? 'PENDING')));
$relayStatus = 'Tidak ada webhook reseller';

// 5. Update status transaksi & proses refund otomatis jika GAGAL
if ($newStatus === 'BERHASIL' || $newStatus === 'GAGAL') {
    $trx['trx_id_upstream'] = $trxid ?: ($trx['trx_id_upstream'] ?? '');
    $trx['order_in_flight'] = false;
    $trx['status_override'] = true;
    $trx['updated_at']      = date('Y-m-d H:i:s');

    if ($newStatus === 'BERHASIL') {
        $trx['status']  = 'BERHASIL';
        $trx['sn']      = ($extractedSn !== '-' && $extractedSn !== '') ? $extractedSn : ($trx['sn'] ?? '-');
        $trx['message'] = $cleanedNote ?: 'Transaksi Berhasil';

        if ($oldStatus !== 'BERHASIL' && function_exists('dt17_send_telegram_trx_notif')) {
            $pName = function_exists('ledger_product_name')
                ? ledger_product_name($trx['kode_produk'] ?? '', $trx['produk_nama'] ?? '')
                : ($trx['produk_nama'] ?? $trx['kode_produk'] ?? '');
            dt17_send_telegram_trx_notif([
                'product' => $pName,
                'target'  => $trx['target'] ?? $tujuan,
                'price'   => (int)($trx['harga'] ?? 0),
                'trx_id'  => $reffid ?: $refidH2H
            ]);
        }
    } elseif ($newStatus === 'GAGAL') {
        // Lindungi agar transaksi yang sudah BERHASIL tidak ditimpa menjadi GAGAL
        if ($oldStatus !== 'BERHASIL') {
            $trx['status']  = 'GAGAL';
            $trx['sn']      = ($extractedSn !== '-' && $extractedSn !== '') ? $extractedSn : ($trx['sn'] ?? '-');
            $trx['message'] = $cleanedNote ?: 'Transaksi Gagal';

            $harga      = (int)($trx['harga'] ?? 0);
            $alreadyRef = !empty($trx['is_refunded']);

            if (!$alreadyRef && $harga > 0 && $ownerId !== '' && function_exists('ledger_refund')) {
                $refRes = ledger_refund($ownerId, $harga, [
                    'refid'       => $refidH2H,
                    'refid_pusat' => $reffid,
                    'wallet'      => $trx['wallet_used'] ?? 'akrab',
                    'kode_produk' => $trx['kode_produk'] ?? $produk,
                    'target'      => $trx['target'] ?? $tujuan,
                    'server'      => $trx['server_code'] ?? 'api1',
                    'status'      => 'GAGAL',
                    'keterangan'  => 'Refund ' . ($trx['kode_produk'] ?? $produk) . ' (' . ($trx['target'] ?? $tujuan) . ')',
                    'catatan'     => 'Auto-refund via Webhook KHFY: ' . $cleanedNote
                ]);
                if ($refRes !== false) {
                    $trx['is_refunded'] = true;
                }
            }
        }
    }

    if ($ownerId !== '' && function_exists('save_user_transaction')) {
        save_user_transaction($ownerId, $trx);
    }

    // 6. Relay callback ke URL Webhook milik Reseller / Mitra
    if ($ownerId !== '' && function_exists('resolve_user_dir_by_id') && function_exists('read_user_from_dir')) {
        $uDir = resolve_user_dir_by_id($ownerId);
        $uObj = $uDir ? read_user_from_dir($uDir) : null;
        $cbUrl = trim((string)($uObj['callback_url'] ?? ($trx['callback_url'] ?? '')));
        if ($cbUrl !== '' && function_exists('dispatch_reseller_callback')) {
            $cbRes = dispatch_reseller_callback(['callback_url' => $cbUrl], $trx);
            $httpC = (int)($cbRes['http_code'] ?? 0);
            $relayStatus = ($httpC >= 200 && $httpC < 300)
                ? "Terkirim (HTTP $httpC)"
                : "Gagal Relay (HTTP $httpC)";
        }
    }
}

// 7. Simpan log agar tampil realtime di Debug Center -> Webhook Monitor
dt17_append_webhook_log_api1([
    'time'         => date('Y-m-d H:i:s'),
    'ip'           => $clientIp,
    'refid_pusat'  => $reffid,
    'refid_h2h'    => $refidH2H,
    'username'     => $ownerName,
    'status'       => $trx['status'] ?? $newStatus,
    'sn'           => $trx['sn'] ?? $extractedSn,
    'relay_status' => $relayStatus,
    'raw_message'  => $message
]);

echo json_encode([
    'ok'     => true,
    'status' => true,
    'parsed' => [
        'trxid'       => $trxid,
        'reffid'      => $reffid,
        'produk'      => $produk,
        'tujuan'      => $tujuan,
        'status_text' => $status_text,
        'status_code' => $status_code,
        'keterangan'  => $keterangan,
        'sn'          => $trx['sn'] ?? $extractedSn
    ]
], JSON_UNESCAPED_UNICODE);
