<?php
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$raw = file_get_contents('php://input');
$req = json_decode($raw, true);
if (!is_array($req)) {
    $req = $_POST ?: [];
}

$action = trim((string)($req['action'] ?? $_GET['action'] ?? ''));
$cekCode = strtoupper(preg_replace('/[^A-Z0-9_]/i', '', (string)($req['cek_code'] ?? $_GET['cek_code'] ?? '')));
$target = preg_replace('/[^0-9A-Za-z]/', '', (string)($req['target'] ?? $_GET['target'] ?? ''));

if ($cekCode === '' || $target === '') {
    echo json_encode(['status' => false, 'message' => 'Parameter cek_code dan target wajib diisi']);
    exit;
}

// Normalisasi nomor HP awalan 62 / 8 menjadi 08... khusus produk e-wallet
if ($cekCode !== 'CEKPLN') {
    if (strpos($target, '62') === 0) {
        $target = '0' . substr($target, 2);
    } elseif (strpos($target, '8') === 0) {
        $target = '0' . $target;
    }
}

$dbDir = __DIR__ . '/sysdatabase';
if (!is_dir($dbDir)) {
    @mkdir($dbDir, 0755, true);
}
$cacheFile = $dbDir . '/name_cache.json';
$key = $cekCode . '_' . $target;

function readNameCacheFile($file) {
    if (!file_exists($file)) return [];
    $fp = @fopen($file, 'r');
    if (!$fp) return [];
    @flock($fp, LOCK_SH);
    $content = stream_get_contents($fp);
    @flock($fp, LOCK_UN);
    @fclose($fp);
    $data = json_decode((string)$content, true);
    return is_array($data) ? $data : [];
}

function writeNameCacheFile($file, $key, $entry) {
    $fp = @fopen($file, 'c+');
    if (!$fp) return false;
    if (!@flock($fp, LOCK_EX)) {
        @fclose($fp);
        return false;
    }
    $content = stream_get_contents($fp);
    $data = json_decode((string)$content, true);
    if (!is_array($data)) $data = [];

    $data[$key] = $entry;

    // Batasi maksimal 15.000 entri terbaru agar file tetap ringan & super cepat
    if (count($data) > 15000) {
        $data = array_slice($data, -15000, null, true);
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($fp);
    @flock($fp, LOCK_UN);
    @fclose($fp);
    return true;
}

if ($action === 'get') {
    $all = readNameCacheFile($cacheFile);
    if (isset($all[$key]) && !empty($all[$key]['nama'])) {
        echo json_encode([
            'status' => true,
            'cached' => true,
            'data' => $all[$key]
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'status' => false,
            'cached' => false,
            'message' => 'Belum tersimpan di cache hosting'
        ]);
    }
    exit;
}

if ($action === 'save') {
    $nama = trim((string)($req['nama'] ?? ''));
    if ($nama === '' || preg_match('/akan diproses|sedang diproses|menunggu|gagal|salah|tidak ditemukan/i', $nama)) {
        echo json_encode(['status' => false, 'message' => 'Nama tidak valid untuk disimpan']);
        exit;
    }

    $entry = [
        'cek_code'   => $cekCode,
        'target'     => $target,
        'nama'       => $nama,
        'daya'       => trim((string)($req['daya'] ?? '')),
        'limit'      => trim((string)($req['limit'] ?? '')),
        'updated_at' => date('Y-m-d H:i:s')
    ];

    $ok = writeNameCacheFile($cacheFile, $key, $entry);
    echo json_encode([
        'status' => $ok,
        'message' => $ok ? 'Nama pemilik berhasil disimpan ke hosting' : 'Gagal menulis file cache',
        'data' => $entry
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['status' => false, 'message' => 'Action tidak dikenal']);
