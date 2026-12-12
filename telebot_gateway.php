<?php
// api/telebot_gateway.php - Universal Telegram Bot Dispatcher Engine v5.6 (Atomic State & Safe Balance Edition)
// Fitur: Pemetaan Sempurna ke telebot_order.php (wz_srv:api1, wz_srv:api2, wz_srv:api4),
//        Native Direct Sidompul API Client (Anti-Stuck Loading), Integrated XL Quota & Benefit Parser,
//        Pilihan Server Produk Kompak 2 Kolom, In-Place Loading State Button (Anti Double-Tap),
//        Tombol Berwarna Resmi Bot API 9.4 (Menu Utama Biru Muda, Beli Hijau, Kembali Merah),
//        Riwayat Transaksi Multi-Periode dengan Paginasi 6 Baris per Halaman,
//        Per-Downline Dynamic Hierarchical Markup, Selective Keypad Lock Bypass,
//        Pure Single-Screen Enforcer (Atomic Last-Msg Patching Mencegah Penimpaan Saldo),
//        Zero Double Response, dan Integrasi Order & Topup Modular.
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');

// Helper Generator Tombol Standar Telegram Universal Berwarna Resmi (Bot API 9.4+)
if (!function_exists('make_btn')) {
    function make_btn($text, $callbackData, $style = 'primary') {
        $btn = [
            'text'          => $text,
            'callback_data' => $callbackData
        ];
        if (in_array($style, ['primary', 'success', 'danger'], true)) {
            $btn['style'] = $style;
        }
        return $btn;
    }
}

// Helper cURL ke API Telegram dengan Fallback Anti-Error HTML Parsing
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
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 12
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        $decoded = json_decode($res, true);

        // Fallback otomatis jika Telegram menolak pesan karena kesalahan parsing tag HTML
        if ((!$decoded || empty($decoded['ok'])) && isset($payload['parse_mode']) && $payload['parse_mode'] === 'HTML') {
            unset($payload['parse_mode']);
            if (isset($payload['text'])) {
                $payload['text'] = strip_tags($payload['text']);
            }
            if (isset($payload['caption'])) {
                $payload['caption'] = strip_tags($payload['caption']);
            }
            $chFallback = curl_init("https://api.telegram.org/bot{$token}/{$method}");
            curl_setopt_array($chFallback, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_TIMEOUT        => 10
            ]);
            $resFallback = curl_exec($chFallback);
            curl_close($chFallback);
            $decoded = json_decode($resFallback, true);
        }

        return $decoded;
    }
}

// ========================================================================
// HELPER NATIVE KLIEN API SIDOMPUL (100% BEBAS INCLUDE & TIDAK AKAN STUCK)
// ========================================================================
if (!function_exists('telebot_fetch_sidompul_quota')) {
    function telebot_fetch_sidompul_quota($rawMsisdn) {
        $msisdn = preg_replace('/[^0-9]/', '', (string)$rawMsisdn);
        if (substr($msisdn, 0, 2) === '62') {
            $msisdn = '0' . substr($msisdn, 2);
        }

        if (strlen($msisdn) < 9) {
            return "⚠️ <b>Nomor Tidak Valid</b>\n\nNomor HP minimal terdiri dari 10 digit angka.";
        }

        $targetUrl = 'https://apigw.kmsp-store.com/sidompul/v4/cek_kuota?msisdn=' . urlencode($msisdn) . '&isJSON=true';

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $targetUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'GET',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json, text/javascript, */*; q=0.01',
                'Authorization: Basic c2lkb21wdWxhcGk6YXBpZ3drbXNw',
                'X-API-Key: 60ef29aa-a648-4668-90ae-20951ef90c55',
                'X-App-Version: 4.0.0',
                'User-Agent: Mozilla/5.0 (Android 10; Mobile; rv:155.0) Gecko/155.0 Firefox/155.0',
                'Referer: https://xl.sidompul.kozow.com/'
            ],
        ]);

        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr || empty($response)) {
            return "❌ <b>Gagal Menghubungi Gateway Sidompul</b>\n━━━━━━━━━━━━━━━━━━\nServer pengecekan kuota sedang sibuk. Silakan coba beberapa saat lagi.";
        }

        $json = json_decode($response, true);
        if (!is_array($json)) {
            return "⚠️ <b>Hasil Pengecekan Tidak Dikenali</b>\n━━━━━━━━━━━━━━━━━━\nRespon gateway tidak dalam format JSON yang valid.";
        }

        $root   = $json['data'] ?? $json;
        $dataSp = $root['data_sp'] ?? null;

        if ($dataSp && is_array($dataSp)) {
            $activePeriod = htmlspecialchars($dataSp['active_period']['value'] ?? '-');
            $activeCard   = htmlspecialchars($dataSp['active_card']['value'] ?? '-');
            $prefixCard   = htmlspecialchars($dataSp['prefix']['value'] ?? 'XL Axiata');

            $out = "🌐 <b>HASIL CEK PAKET & KUOTA XL</b>\n"
                 . "━━━━━━━━━━━━━━━━━━\n"
                 . "📱 <b>Nomor:</b> <code>{$msisdn}</code>\n"
                 . "🏷️ <b>Tipe:</b> {$prefixCard}\n"
                 . "⏳ <b>Masa Aktif:</b> {$activePeriod}\n"
                 . "📅 <b>Umur Kartu:</b> {$activeCard}\n"
                 . "━━━━━━━━━━━━━━━━━━\n"
                 . "📦 <b>DAFTAR PAKET AKTIF:</b>\n\n";

            $quotas = $dataSp['quotas']['value'] ?? [];
            if (!empty($quotas) && is_array($quotas)) {
                $pkgCount = 0;
                foreach ($quotas as $group) {
                    $items = is_array($group) ? (isset($group['packages']) ? [$group] : $group) : [];
                    foreach ($items as $item) {
                        $pkgName = htmlspecialchars($item['packages']['name'] ?? 'Paket XL');
                        $expDate = htmlspecialchars(str_replace('T', ' ', (string)($item['packages']['expDate'] ?? '-')));
                        $out .= "🎁 <b>{$pkgName}</b>\n";
                        $out .= " └ <i>Expired: {$expDate}</i>\n";

                        $benefits = $item['benefits'] ?? [];
                        if (is_array($benefits)) {
                            foreach ($benefits as $b) {
                                $bName = htmlspecialchars($b['bname'] ?? 'Benefit Kuota');
                                $rem   = htmlspecialchars($b['remaining'] ?? '-');
                                $total = htmlspecialchars($b['quota'] ?? '-');
                                $out .= "   • <b>{$bName}:</b> <code>{$rem}</code> / {$total}\n";
                            }
                        }
                        $out .= "\n";
                        $pkgCount++;
                    }
                }
                if ($pkgCount === 0) {
                    $out .= "<i>Tidak ada paket data aktif pada nomor ini.</i>\n";
                }
            } else {
                $out .= "<i>Tidak ada paket data aktif pada nomor ini.</i>\n";
            }

            return $out;
        }

        $errMsg = htmlspecialchars($json['message'] ?? $json['hasil'] ?? $root['message'] ?? 'Nomor tidak terdaftar atau bukan kartu XL aktif.');
        return "⚠️ <b>HASIL CEK KUOTA</b>\n"
             . "━━━━━━━━━━━━━━━━━━\n"
             . "📱 <b>Nomor:</b> <code>{$msisdn}</code>\n"
             . "ℹ️ <b>Keterangan:</b> {$errMsg}\n";
    }
}

// Load Core Auth Helper H2H
require_once __DIR__ . '/sysdatabase/auth_helper.php';

// Load Modul Topup Modular
if (file_exists(__DIR__ . '/telebot_topup.php')) {
    require_once __DIR__ . '/telebot_topup.php';
}

// Load Modul Order, Numpad & Katalog Modular
if (file_exists(__DIR__ . '/telebot_order.php')) {
    require_once __DIR__ . '/telebot_order.php';
}

// ========================================================================
// 1. RESOLVER PEMILIK BOT & ISOLASI DIREKTORI
// ========================================================================
$ownerUid = trim((string)($_GET['uid'] ?? $_GET['bot_uid'] ?? ''));
if (empty($ownerUid)) {
    http_response_code(400);
    echo json_encode(['status' => false, 'message' => 'Parameter uid pemilik bot tidak disertakan!']);
    exit;
}

$ownerDir = resolve_user_dir_by_id($ownerUid);
if (!$ownerDir || !is_dir($ownerDir)) {
    http_response_code(404);
    echo json_encode(['status' => false, 'message' => 'Akun pemilik bot tidak ditemukan di sistem!']);
    exit;
}

$ownerData = read_user_from_dir($ownerDir);
if (!$ownerData) {
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Gagal membaca profil pemilik bot!']);
    exit;
}

$ownerApiKey     = trim((string)($ownerData['api_key'] ?? ''));
$isOwnerVerified = (!empty($ownerData['verified']) && ($ownerData['verified'] === true || $ownerData['verified'] === '1' || $ownerData['verified'] === 1)) || (($ownerData['role'] ?? '') === 'admin');
$isOwnerBlocked  = !empty($ownerData['is_blocked']) || ($ownerData['status'] ?? '') === 'blocked';

// Direktori bot privat di dalam folder akun pemilik
$botDir = $ownerDir . '/bot';
if (!is_dir($botDir)) @mkdir($botDir, 0755, true);
$downlineDir = $botDir . '/downlines';
if (!is_dir($downlineDir)) @mkdir($downlineDir, 0755, true);
$historyDir = $botDir . '/riwayat';
if (!is_dir($historyDir)) @mkdir($historyDir, 0755, true);
$stateDir = $botDir . '/states';
if (!is_dir($stateDir)) @mkdir($stateDir, 0755, true);
$topupsDir = $botDir . '/topups';
if (!is_dir($topupsDir)) @mkdir($topupsDir, 0755, true);
$locksDir = $botDir . '/locks';
if (!is_dir($locksDir)) @mkdir($locksDir, 0755, true);

// Baca konfigurasi bot pemilik
$botConfigFile = $botDir . '/config.json';
$botConfig = file_exists($botConfigFile) ? json_decode(@file_get_contents($botConfigFile), true) : [];
if (!is_array($botConfig)) $botConfig = [];

$botToken    = trim((string)($botConfig['bot_token'] ?? ''));
$botTitle    = trim((string)($botConfig['bot_title'] ?? '')) ?: (htmlspecialchars($ownerData['username'] ?? 'Admin') . ' Store');
$botMarkup   = max(0, (int)($botConfig['markup'] ?? 0));
$isBotActive = isset($botConfig['is_active']) ? (bool)$botConfig['is_active'] : true;

// Daftar API yang diizinkan untuk Upline
$ownerAllowedApis = function_exists('get_user_allowed_apis') ? get_user_allowed_apis($ownerData) : ($ownerData['allowed_apis'] ?? ['api1']);

// Patching Atomik Last Msg ID (Mencegah Penimpaan Saldo oleh State Memori Usang)
if (!function_exists('save_downline_last_msg_id')) {
    function save_downline_last_msg_id($downlineDir, $teleId, $newMsgId) {
        if (empty($downlineDir) || empty($teleId) || empty($newMsgId)) return false;
        $file = get_downline_file($downlineDir, $teleId);
        if (!file_exists($file)) return false;
        $fp = @fopen($file, 'c+');
        if ($fp && @flock($fp, LOCK_EX)) {
            $content = @stream_get_contents($fp);
            $d = json_decode($content, true) ?: [];
            $d['last_msg_id'] = $newMsgId;
            $d['updated_at'] = date('Y-m-d H:i:s');
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
        if ($fp) @fclose($fp);
        return true;
    }
}

// Single-Screen Enforcer: Memperbarui pesan di tempat tanpa gelembung chat dobel & bebas overwrite saldo
if (!function_exists('update_screen')) {
    function update_screen($chatId, $messageId, $text, $keyboard, $token, $downlineDir = null, $teleId = null, $downlineData = null, $isCallback = true) {
        $targetMsgId = $isCallback ? $messageId : ($downlineData['last_msg_id'] ?? null);

        if ($isCallback && !empty($targetMsgId)) {
            $editRes = sendTeleApi('editMessageText', [
                'chat_id'      => $chatId,
                'message_id'   => $targetMsgId,
                'text'         => $text,
                'parse_mode'   => 'HTML',
                'reply_markup' => $keyboard
            ], $token);

            if ($editRes && !empty($editRes['ok'])) {
                if ($downlineDir && $teleId) {
                    if (is_array($downlineData)) {
                        $downlineData['last_msg_id'] = $targetMsgId;
                    }
                    save_downline_last_msg_id($downlineDir, $teleId, $targetMsgId);
                }
                return $targetMsgId;
            }

            $desc = strtolower((string)($editRes['description'] ?? ''));
            if (strpos($desc, 'message is not modified') !== false) {
                return $targetMsgId;
            }
        }

        $sendRes = sendTeleApi('sendMessage', [
            'chat_id'      => $chatId,
            'text'         => $text,
            'parse_mode'   => 'HTML',
            'reply_markup' => $keyboard
        ], $token);

        $newId = $sendRes['result']['message_id'] ?? null;

        if (!empty($targetMsgId) && !empty($newId) && $targetMsgId != $newId) {
            sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $targetMsgId], $token);
        }

        if ($downlineDir && $teleId && $newId) {
            if (is_array($downlineData)) {
                $downlineData['last_msg_id'] = $newId;
            }
            save_downline_last_msg_id($downlineDir, $teleId, $newId);
        }

        return $newId;
    }
}

// ========================================================================
// 3. DATABASE DOWNLINE & STATE HELPER
// ========================================================================
function get_downline_file($downlineDir, $teleId) {
    $cleanId = preg_replace('/\D/', '', (string)$teleId);
    return $downlineDir . '/' . $cleanId . '.json';
}

function load_downline_data($downlineDir, $teleId, $fromMeta = []) {
    $file = get_downline_file($downlineDir, $teleId);
    if (file_exists($file)) {
        $data = json_decode(@file_get_contents($file), true);
        if (is_array($data)) {
            $changed = false;
            if (!empty($fromMeta['first_name']) && ($data['name'] ?? '') !== $fromMeta['first_name']) {
                $data['name'] = $fromMeta['first_name'];
                $changed = true;
            }
            if (isset($fromMeta['username']) && ($data['username'] ?? '') !== $fromMeta['username']) {
                $data['username'] = $fromMeta['username'] ? ('@' . ltrim($fromMeta['username'], '@')) : '-';
                $changed = true;
            }
            if (!array_key_exists('custom_markup', $data)) {
                $data['custom_markup'] = null;
                $changed = true;
            }
            if ($changed) save_downline_data($downlineDir, $teleId, $data);
            return $data;
        }
    }

    $newDownline = [
        'tele_id'       => (string)$teleId,
        'name'          => $fromMeta['first_name'] ?? 'Member',
        'username'      => !empty($fromMeta['username']) ? ('@' . ltrim($fromMeta['username'], '@')) : '-',
        'saldo'         => 0,
        'custom_markup' => null,
        'is_blocked'    => false,
        'last_msg_id'   => null,
        'created_at'    => date('Y-m-d H:i:s'),
        'updated_at'    => date('Y-m-d H:i:s')
    ];
    save_downline_data($downlineDir, $teleId, $newDownline);
    return $newDownline;
}

function save_downline_data($downlineDir, $teleId, $data) {
    $file = get_downline_file($downlineDir, $teleId);
    $data['updated_at'] = date('Y-m-d H:i:s');
    $fp = @fopen($file, 'c+');
    if ($fp && @flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    if ($fp) @fclose($fp);
    return true;
}

if (!function_exists('deduct_downline_balance')) {
    function deduct_downline_balance($downlineDir, $teleId, $amount) {
        $amount = (int)$amount;
        if ($amount <= 0) return true;
        $file = get_downline_file($downlineDir, $teleId);
        $fp = @fopen($file, 'c+');
        if (!$fp) return false;
        $success = false;
        $remaining = 0;
        if (@flock($fp, LOCK_EX)) {
            $content = @stream_get_contents($fp);
            $d = json_decode($content, true) ?: [];
            $cur = (int)($d['saldo'] ?? 0);
            if ($cur >= $amount) {
                $remaining = $cur - $amount;
                $d['saldo'] = $remaining;
                $d['updated_at'] = date('Y-m-d H:i:s');
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                fflush($fp);
                $success = true;
            }
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
        return $success ? $remaining : false;
    }
}

if (!function_exists('add_downline_balance')) {
    function add_downline_balance($downlineDir, $teleId, $amount) {
        $amount = (int)$amount;
        if ($amount <= 0) return 0;
        $file = get_downline_file($downlineDir, $teleId);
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

function save_downline_trx($historyDir, $trx) {
    $ref = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($trx['ref_id'] ?? ('BOT_' . time())));
    $file = $historyDir . '/' . $ref . '.json';
    @file_put_contents($file, json_encode($trx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return $trx;
}

function get_downline_state($stateDir, $teleId) {
    $f = $stateDir . '/' . preg_replace('/\D/', '', (string)$teleId) . '.json';
    if (!file_exists($f)) return null;
    $data = json_decode(@file_get_contents($f), true);
    if (!is_array($data) || (time() - ($data['time'] ?? 0) > 900)) {
        @unlink($f);
        return null;
    }
    return $data;
}

function save_downline_state($stateDir, $teleId, $data) {
    $f = $stateDir . '/' . preg_replace('/\D/', '', (string)$teleId) . '.json';
    $data['time'] = time();
    @file_put_contents($f, json_encode($data, JSON_UNESCAPED_SLASHES));
}

function clear_downline_state($stateDir, $teleId) {
    $f = $stateDir . '/' . preg_replace('/\D/', '', (string)$teleId) . '.json';
    @unlink($f);
}

// ==========================================================
// 4. PARSER WEBHOOK & KERNEL MUTEX LOCK PENUH (FULL LIFECYCLE)
// ==========================================================
$rawInput = file_get_contents('php://input');
$update   = json_decode($rawInput, true);

if (!$update || !is_array($update)) {
    http_response_code(200);
    echo json_encode(['status' => true]);
    exit;
}

$message  = $update['message'] ?? null;
$callback = $update['callback_query'] ?? null;

$chatId     = null;
$messageId  = null;
$from       = null;
$text       = '';
$isCallback = false;
$callbackId = null;

if ($callback) {
    $isCallback = true;
    $callbackId = (string)($callback['id'] ?? '');
    $msgObj     = $callback['message'] ?? [];
    $chatId     = (string)($msgObj['chat']['id'] ?? '');
    $messageId  = $msgObj['message_id'] ?? null;
    $from       = $callback['from'] ?? [];
    $text       = trim((string)($callback['data'] ?? ''));
} elseif ($message) {
    $chatId    = (string)($message['chat']['id'] ?? '');
    $messageId = $message['message_id'] ?? null;
    $from      = $message['from'] ?? [];
    $text      = trim((string)($message['text'] ?? ''));
}

if (!$chatId || !$from || empty($from['id'])) {
    http_response_code(200);
    echo json_encode(['status' => true]);
    exit;
}

// PEMBERSIHAN OTOMATIS: Hapus pesan teks manual kecuali perintah /start
$isStartCommand = (!$isCallback && (str_starts_with($text, '/start')));
if (!$isCallback && !empty($messageId) && !$isStartCommand) {
    sendTeleApi('deleteMessage', [
        'chat_id'    => $chatId,
        'message_id' => $messageId
    ], $botToken);
}

$teleId   = (string)$from['id'];
$downline = load_downline_data($downlineDir, $teleId, $from);

// ========================================================================
// 4.0 PENENTUAN MARKUP EFEKTIF PER-DOWNLINE (DYNAMIC HIERARCHICAL MARKUP)
// ========================================================================
$effectiveMarkup = (isset($downline['custom_markup']) && $downline['custom_markup'] !== null && $downline['custom_markup'] !== '')
    ? max(0, (int)$downline['custom_markup'])
    : $botMarkup;

// ========================================================================
// 4.0.1 SELECTIVE KEYPAD LOCK BYPASS (MENCEGAH TIMEOUT & DIGIT MACET)
// ========================================================================
$isKeypadTap = (str_starts_with($text, 'kp:') || str_starts_with($text, 'tpkp:') || str_starts_with($text, 'cqkp:') || $text === 'noop');

if ($isCallback) {
    if (!$isKeypadTap) {
        $userLockFile = $locksDir . '/' . $teleId . '.lock';
        $fpMutex = @fopen($userLockFile, 'c+');

        if ($fpMutex) {
            if (!@flock($fpMutex, LOCK_EX | LOCK_NB)) {
                @fclose($fpMutex);
                sendTeleApi('answerCallbackQuery', [
                    'callback_query_id' => $callbackId,
                    'text'              => '⏳ Permintaan sedang diproses...',
                    'show_alert'        => false
                ], $botToken);
                exit;
            }

            $rawTimestamp  = trim((string)@stream_get_contents($fpMutex));
            $lastClickTime = (float)$rawTimestamp;
            $nowMicroTime  = microtime(true);

            if (($nowMicroTime - $lastClickTime) < 0.55) {
                @flock($fpMutex, LOCK_UN);
                @fclose($fpMutex);
                sendTeleApi('answerCallbackQuery', [
                    'callback_query_id' => $callbackId,
                    'text'              => '⏳ Mohon tunggu sebentar...',
                    'show_alert'        => false
                ], $botToken);
                exit;
            }

            @ftruncate($fpMutex, 0);
            @rewind($fpMutex);
            @fwrite($fpMutex, (string)$nowMicroTime);
            @fflush($fpMutex);

            register_shutdown_function(function() use ($fpMutex) {
                if ($fpMutex) {
                    @flock($fpMutex, LOCK_UN);
                    @fclose($fpMutex);
                }
            });
        }
    }

    if ($text === 'rf_home') {
        sendTeleApi('answerCallbackQuery', [
            'callback_query_id' => $callbackId,
            'text'              => '🔄 Menyegarkan stok live supplier...',
            'show_alert'        => false
        ], $botToken);
    } else {
        sendTeleApi('answerCallbackQuery', [
            'callback_query_id' => $callbackId
        ], $botToken);
    }
}

// ========================================================================
// 4.1 ROUTER UTAMA: PENANGANAN TOMBOL KONFIRMASI TOPUP & UPGRADE AKUN
// ========================================================================
if ($isCallback && strpos($text, 'topup_') === 0) {
    $parts   = explode('_', $text, 3);
    $actType = strtolower($parts[1] ?? '');
    $topupId = trim($parts[2] ?? '');

    $publicRoot = function_exists('get_dt17_public_root') ? get_dt17_public_root() : dirname(__DIR__);
    $dbTopupFile = $publicRoot . '/data_private/db_topup.json';

    $topups = file_exists($dbTopupFile) ? json_decode(@file_get_contents($dbTopupFile), true) : [];
    if (!is_array($topups)) $topups = [];

    $targetKey = null;
    foreach ($topups as $k => $v) {
        $curId = trim($v['id'] ?? (string)$k);
        if ($curId === $topupId || strtolower($curId) === strtolower($topupId)) {
            $targetKey = $k;
            break;
        }
    }

    if ($targetKey !== null) {
        $curStatus = strtoupper(trim((string)($topups[$targetKey]['status'] ?? '')));
        if ($curStatus === 'PENDING') {
            $tData         = $topups[$targetKey];
            $trxType       = strtoupper(trim((string)($tData['type'] ?? 'TOPUP')));
            $userId        = $tData['user_id'] ?? $tData['username'];
            $creditSaldo   = (int)($tData['credit_amount'] ?? ($tData['amount'] ?? ($tData['unique_amount'] ?? 0)));
            $transferTotal = (int)($tData['unique_amount'] ?? $creditSaldo);
            $adminFee      = (int)($tData['admin_fee'] ?? 0);
            $metode        = strtoupper($tData['method_title'] ?? $tData['method'] ?? 'TRANSFER');
            $targetWallet  = $tData['wallet'] ?? 'akrab';
            $walletLabel   = $tData['wallet_label'] ?? ($targetWallet === 'api2' ? 'Saldo API 2 (Akrab V2)' : ($targetWallet === 'ppob' ? 'Saldo PPOB (API 4)' : 'Saldo XL Akrab (API 1)'));
            $waktu         = date('d M Y H:i:s');
            $fromUser      = $from['username'] ?? $from['first_name'] ?? 'Admin';

            if ($actType === 'accept') {
                $topups[$targetKey]['status'] = 'BERHASIL';
                $topups[$targetKey]['processed_by'] = $fromUser;
                $topups[$targetKey]['processed_at'] = date('Y-m-d H:i:s');

                @file_put_contents($dbTopupFile, json_encode($topups, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);

                if ($trxType === 'UPGRADE_BOT') {
                    $userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
                    if (!$userDir && function_exists('resolve_user_dir_by_username')) {
                        $userDir = resolve_user_dir_by_username($tData['username']);
                    }
                    if ($userDir && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
                        $u = read_user_from_dir($userDir);
                        if ($u) {
                            $u['telebot_unlocked'] = true;
                            write_user_to_dir($userDir, $u);
                        }
                    }
                    if (function_exists('save_user_transaction')) {
                        save_user_transaction($userId, [
                            'user_id'         => $userId,
                            'username'        => $tData['username'],
                            'refid_h2h'       => $topupId,
                            'server_code'     => 'UPGRADE_BOT',
                            'server_name'     => 'Upgrade Fitur',
                            'wallet_used'     => $targetWallet,
                            'kode_produk'     => 'UPGRADE_BOT',
                            'target'          => 'BOT TELEGRAM',
                            'harga'           => $transferTotal,
                            'status'          => 'BERHASIL',
                            'sn'              => "Disetujui Admin (@{$fromUser})",
                            'message'         => 'Akses Bot Telegram disetujui via Bot Notifikasi',
                            'status_override' => true,
                            'updated_at'      => date('Y-m-d H:i:s')
                        ]);
                    }

                    sendTeleApi('editMessageText', [
                        'chat_id'      => $chatId,
                        'message_id'   => $messageId,
                        'parse_mode'   => 'HTML',
                        'text'         => "✅ <b>UPGRADE BOT TELEGRAM TELAH DITERIMA</b>\n\n"
                                       . "👤 <b>User:</b> {$tData['username']}\n"
                                       . "📦 <b>Layanan:</b> Buka Akses Bot Telegram Downline (VIP)\n"
                                       . "💰 <b>Total Transfer:</b> Rp " . number_format($transferTotal, 0, ',', '.') . "\n"
                                       . "💳 <b>Metode:</b> {$metode}\n"
                                       . "🆔 <b>ID Tiket:</b> <code>{$topupId}</code>\n"
                                       . "👮 <b>Telah DITERIMA oleh:</b> @{$fromUser}\n"
                                       . "🕒 <b>Waktu:</b> {$waktu}\n\n"
                                       . "<i>Fitur Bot Telegram akun user telah resmi di-unlock!</i>",
                        'reply_markup' => ['inline_keyboard' => []]
                    ], $botToken);

                } elseif ($trxType === 'AKTIVASI_AKUN') {
                    $userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
                    if (!$userDir && function_exists('resolve_user_dir_by_username')) {
                        $userDir = resolve_user_dir_by_username($tData['username']);
                    }
                    $issuedKey = '';
                    if ($userDir && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
                        $u = read_user_from_dir($userDir);
                        if ($u) {
                            $u['verified'] = true;
                            $u['status']   = 'active';
                            if (empty($u['api_key'])) {
                                $u['api_key'] = 'dt17_' . bin2hex(random_bytes(16));
                            }
                            $issuedKey = $u['api_key'];
                            write_user_to_dir($userDir, $u);
                            if (function_exists('get_index_dir')) {
                                @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($issuedKey)) . '.json', basename($userDir));
                            }
                        }
                    }
                    if (function_exists('save_user_transaction')) {
                        save_user_transaction($userId, [
                            'user_id'         => $userId,
                            'username'        => $tData['username'],
                            'refid_h2h'       => $topupId,
                            'server_code'     => 'AKTIVASI_AKUN',
                            'server_name'     => 'Aktivasi Seller',
                            'wallet_used'     => $targetWallet,
                            'kode_produk'     => 'AKTIVASI_AKUN',
                            'target'          => 'AKUN SELLER',
                            'harga'           => $transferTotal,
                            'status'          => 'BERHASIL',
                            'sn'              => $issuedKey ?: "Disetujui Admin (@{$fromUser})",
                            'message'         => 'Aktivasi Akun Seller disetujui via Bot Notifikasi',
                            'status_override' => true,
                            'updated_at'      => date('Y-m-d H:i:s')
                        ]);
                    }

                    sendTeleApi('editMessageText', [
                        'chat_id'      => $chatId,
                        'message_id'   => $messageId,
                        'parse_mode'   => 'HTML',
                        'text'         => "✅ <b>AKTIVASI AKUN SELLER TELAH DITERIMA</b>\n\n"
                                       . "👤 <b>User:</b> {$tData['username']}\n"
                                       . "📦 <b>Layanan:</b> Akun Seller & API Key Resmi\n"
                                       . "💰 <b>Total Transfer:</b> Rp " . number_format($transferTotal, 0, ',', '.') . "\n"
                                       . "💳 <b>Metode:</b> {$metode}\n"
                                       . "🆔 <b>ID Tiket:</b> <code>{$topupId}</code>\n"
                                       . "👮 <b>Telah DITERIMA oleh:</b> @{$fromUser}\n"
                                       . "🕒 <b>Waktu:</b> {$waktu}\n\n"
                                       . "<i>Akun user telah resmi diaktifkan & API Key diterbitkan!</i>",
                        'reply_markup' => ['inline_keyboard' => []]
                    ], $botToken);

                } else {
                    if (function_exists('ledger_topup')) {
                        ledger_topup($userId, $creditSaldo, [
                            'refid'       => $topupId,
                            'wallet'      => $targetWallet,
                            'kode_produk' => 'SALDO',
                            'target'      => $metode,
                            'server'      => 'TOPUP SALDO',
                            'status'      => 'BERHASIL',
                            'catatan'     => "Disetujui Admin @{$fromUser} via Bot Telegram (Target: {$targetWallet}, Transfer: Rp " . number_format($transferTotal, 0, ',', '.') . ", Admin: Rp " . number_format($adminFee, 0, ',', '.') . ")",
                            'admin'       => $fromUser
                        ]);
                    }
                    if (function_exists('save_user_transaction')) {
                        save_user_transaction($userId, [
                            'user_id'         => $userId,
                            'username'        => $tData['username'],
                            'refid_h2h'       => $topupId,
                            'server_code'     => 'TOPUP SALDO',
                            'server_name'     => 'Topup Otomatis',
                            'wallet_used'     => $targetWallet,
                            'kode_produk'     => 'SALDO',
                            'target'          => $metode,
                            'harga'           => $creditSaldo,
                            'admin_fee'       => $adminFee,
                            'total_transfer'  => $transferTotal,
                            'status'          => 'BERHASIL',
                            'sn'              => "Disetujui Admin (@{$fromUser})",
                            'message'         => "Topup {$walletLabel} disetujui admin",
                            'status_override' => true,
                            'updated_at'      => date('Y-m-d H:i:s')
                        ]);
                    }

                    sendTeleApi('editMessageText', [
                        'chat_id'      => $chatId,
                        'message_id'   => $messageId,
                        'parse_mode'   => 'HTML',
                        'text'         => "✅ <b>TOPUP TELAH DITERIMA</b>\n\n"
                                       . "👤 <b>User:</b> {$tData['username']}\n"
                                       . "💼 <b>Target Dompet:</b> {$walletLabel}\n"
                                       . "💰 <b>Total Transfer:</b> Rp " . number_format($transferTotal, 0, ',', '.') . "\n"
                                       . "💵 <b>Saldo Masuk:</b> Rp " . number_format($creditSaldo, 0, ',', '.') . "\n"
                                       . "🏷️ <b>Biaya Admin:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n"
                                       . "💳 <b>Metode:</b> {$metode}\n"
                                       . "🆔 <b>ID Topup:</b> <code>{$topupId}</code>\n"
                                       . "👮 <b>Telah DITERIMA oleh:</b> @{$fromUser}\n"
                                       . "🕒 <b>Waktu:</b> {$waktu}",
                        'reply_markup' => ['inline_keyboard' => []]
                    ], $botToken);
                }

            } else {
                $topups[$targetKey]['status'] = 'GAGAL';
                $topups[$targetKey]['processed_by'] = $fromUser;
                $topups[$targetKey]['processed_at'] = date('Y-m-d H:i:s');
                @file_put_contents($dbTopupFile, json_encode($topups, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);

                $failedCode = ($trxType === 'UPGRADE_BOT') ? 'UPGRADE_BOT' : (($trxType === 'AKTIVASI_AKUN') ? 'AKTIVASI_AKUN' : 'SALDO');
                $failedDesc = ($trxType === 'UPGRADE_BOT') ? 'Upgrade Bot Telegram ditolak oleh admin' : (($trxType === 'AKTIVASI_AKUN') ? 'Aktivasi Akun Seller ditolak oleh admin' : 'Topup saldo ditolak oleh admin');

                if (function_exists('save_user_transaction')) {
                    save_user_transaction($userId, [
                        'user_id'         => $userId,
                        'username'        => $tData['username'],
                        'refid_h2h'       => $topupId,
                        'server_code'     => ($trxType === 'UPGRADE_BOT' ? 'UPGRADE_BOT' : ($trxType === 'AKTIVASI_AKUN' ? 'AKTIVASI_AKUN' : 'TOPUP SALDO')),
                        'server_name'     => 'Transaksi Layanan',
                        'wallet_used'     => $targetWallet,
                        'kode_produk'     => $failedCode,
                        'target'          => $metode,
                        'harga'           => $transferTotal,
                        'status'          => 'GAGAL',
                        'sn'              => "Ditolak Admin (@{$fromUser})",
                        'message'         => $failedDesc,
                        'status_override' => true,
                        'updated_at'      => date('Y-m-d H:i:s')
                    ]);
                }

                sendTeleApi('editMessageText', [
                    'chat_id'      => $chatId,
                    'message_id'   => $messageId,
                    'parse_mode'   => 'HTML',
                    'text'         => "❌ <b>PERMINTAAN TELAH DITOLAK</b>\n\n"
                                   . "👤 <b>User:</b> {$tData['username']}\n"
                                   . "📦 <b>Jenis:</b> " . ($trxType === 'UPGRADE_BOT' ? 'Upgrade Bot Tele' : ($trxType === 'AKTIVASI_AKUN' ? 'Aktivasi Akun' : 'Topup Saldo')) . "\n"
                                   . "💰 <b>Total Transfer:</b> Rp " . number_format($transferTotal, 0, ',', '.') . "\n"
                                   . "💳 <b>Metode:</b> {$metode}\n"
                                   . "🆔 <b>ID Tiket:</b> <code>{$topupId}</code>\n"
                                   . "👮 <b>Telah DITOLAK oleh:</b> @{$fromUser}\n"
                                   . "🕒 <b>Waktu:</b> {$waktu}",
                    'reply_markup' => ['inline_keyboard' => []]
                ], $botToken);
            }
        } else {
            sendTeleApi('editMessageReplyMarkup', [
                'chat_id'      => $chatId,
                'message_id'   => $messageId,
                'reply_markup' => ['inline_keyboard' => []]
            ], $botToken);
        }
    }

    exit;
}

// Cek status keaktifan layanan toko
if (!$isBotActive) {
    sendTeleApi('sendMessage', [
        'chat_id'    => $chatId,
        'parse_mode' => 'HTML',
        'text'       => "⚠️ <b>Layanan Sedang Offline</b>\n\nBot dinonaktifkan sementara oleh pemilik layanan."
    ], $botToken);
    exit;
}

if ($isOwnerBlocked || !$isOwnerVerified || empty($ownerApiKey)) {
    sendTeleApi('sendMessage', [
        'chat_id'    => $chatId,
        'parse_mode' => 'HTML',
        'text'       => "⚠️ <b>Pemeliharaan Sistem Pusat</b>\n\nGateway transaksi sedang dalam pemeliharaan berkala."
    ], $botToken);
    exit;
}

if (!empty($downline['is_blocked'])) {
    sendTeleApi('sendMessage', [
        'chat_id'    => $chatId,
        'parse_mode' => 'HTML',
        'text'       => "🚫 <b>Akses Diblokir</b>\n\nAkun Anda sedang ditangguhkan oleh Admin bot ini."
    ], $botToken);
    exit;
}

// Data Tampilan
$downlineName   = htmlspecialchars($downline['name'] ?? 'Mitra');
$downlineUser   = htmlspecialchars($downline['username'] ?? '-');
$downlineSaldo  = (int)($downline['saldo'] ?? 0);
$formattedSaldo = 'Rp ' . number_format($downlineSaldo, 0, ',', '.');

// Helper Navigasi Keyboard Menu Utama (Menu Utama Biru Muda, Beli Hijau, Kembali Merah)
function build_main_keyboard() {
    return [
        'inline_keyboard' => [
            [
                make_btn('🛒 Belanja / Beli Produk', 'nav_buy_server', 'success')
            ],
            [
                make_btn('💰 Saldo Saya', 'nav_saldo', 'primary'),
                make_btn('💳 Topup Saldo', 'nav_topup', 'success')
            ],
            [
                make_btn('🌐 Cek Quota XL', 'nav_cekquota', 'primary'),
                make_btn('📜 Riwayat Transaksi', 'nav_riwayat', 'primary')
            ],
            [
                make_btn('⚡ Format Cepat', 'nav_format', 'primary'),
                make_btn('🔄 Refresh Stok Live', 'rf_home', 'primary')
            ]
        ]
    ];
}

// ========================================================================
// 5. ROUTER UTAMA & DISPATCHER MODULAR
// ========================================================================

// NOOP HANDLER
if ($text === 'noop') {
    exit;
}

// ROUTER KHUSUS: UPLINE ACTION DOWNLINE (TERIMA / TOLAK) DENGAN FEEDBACK CEPAT
if (str_starts_with($text, 'tp_acc:') || str_starts_with($text, 'tp_rej:')) {
    if (function_exists('telebot_execute_upline_action')) {
        $fromUser = $from['username'] ?? $from['first_name'] ?? 'Upline';
        telebot_execute_upline_action($chatId, $messageId, $text, $fromUser, $botDir, $downlineDir, $botConfig, $botToken, $callbackId);
    }
    exit;
}

// ------------------------------------------------------------------------
// ROUTER 1: MENU UTAMA BERANDA (/start & rf_home)
// ------------------------------------------------------------------------
if ($text === '/start' || str_starts_with($text, '/start ') || $text === 'nav_menu_utama' || $text === 'rf_home') {
    clear_downline_state($stateDir, $teleId);

    $trxCount = 0;
    $historyFiles = glob($historyDir . '/*.json');
    if (is_array($historyFiles)) {
        foreach ($historyFiles as $hf) {
            $rawH = @file_get_contents($hf);
            if ($rawH && strpos($rawH, '"tele_id":"' . $teleId . '"') !== false) {
                $trxCount++;
            }
        }
    }

    $isForceRefresh = ($text === 'rf_home');

    // Monitor stok XLA murni
    $xlaSummary = '';
    if (in_array('api1', $ownerAllowedApis, true)) {
        $cacheFile = $botDir . "/cache_prod_api1.json";

        if ($isForceRefresh) {
            if (function_exists('get_dt17_public_root')) {
                $globalStockCache = get_dt17_public_root() . '/data_private/stock_cache.json';
                if (file_exists($globalStockCache)) {
                    @unlink($globalStockCache);
                }
            }
            if (function_exists('fetch_bot_products_cached')) {
                $xlaProducts = fetch_bot_products_cached($botDir, 'api1', $ownerApiKey, true);
            } else {
                $xlaProducts = file_exists($cacheFile) ? json_decode(@file_get_contents($cacheFile), true) : null;
            }
        } elseif (!file_exists($cacheFile)) {
            if (function_exists('fetch_bot_products_cached')) {
                $xlaProducts = fetch_bot_products_cached($botDir, 'api1', $ownerApiKey, false);
            } else {
                $xlaProducts = null;
            }
        } else {
            $xlaProducts = json_decode(@file_get_contents($cacheFile), true);
        }

        if (!is_array($xlaProducts) && function_exists('get_akrab_stock_map')) {
            $stockMap = get_akrab_stock_map();
            if (!empty($stockMap)) {
                $xlaList = [];
                foreach ($stockMap as $sku => $stk) {
                    if (str_starts_with($sku, 'XLA') && !str_starts_with($sku, 'XLAP')) {
                        $xlaList[] = ['sku' => $sku, 'stock' => (int)$stk];
                    }
                }
                usort($xlaList, function($a, $b) {
                    return ($a['stock'] === $b['stock']) ? strcmp($a['sku'], $b['sku']) : ($b['stock'] - $a['stock']);
                });
                if (!empty($xlaList)) {
                    $items = [];
                    foreach ($xlaList as $item) {
                        $icon = ($item['stock'] > 0) ? '🟢' : '🔴';
                        $items[] = "{$icon} <b>{$item['sku']}</b>: {$item['stock']}";
                    }
                    $chunked = array_chunk($items, 2);
                    $rows = [];
                    foreach ($chunked as $chunk) {
                        $rows[] = " ├ " . implode(' | ', $chunk);
                    }
                    $xlaSummary = "📦 <b>MONITOR STOK XLA</b>\n"
                                . implode("\n", $rows) . "\n";
                }
            }
        } elseif (is_array($xlaProducts)) {
            $xlaList = [];
            foreach ($xlaProducts as $xp) {
                if (!is_array($xp)) continue;
                $xk = strtoupper(trim((string)($xp['kode'] ?? $xp['kode_produk'] ?? $xp['code'] ?? '')));
                if (str_starts_with($xk, 'XLA') && !str_starts_with($xk, 'XLAP')) {
                    $xlaList[] = [
                        'sku'   => $xk,
                        'stock' => (int)($xp['stock'] ?? 0)
                    ];
                }
            }

            usort($xlaList, function($a, $b) {
                return ($a['stock'] === $b['stock']) ? strcmp($a['sku'], $b['sku']) : ($b['stock'] - $a['stock']);
            });

            if (!empty($xlaList)) {
                $items = [];
                foreach ($xlaList as $item) {
                    $icon = ($item['stock'] > 0) ? '🟢' : '🔴';
                    $items[] = "{$icon} <b>{$item['sku']}</b>: {$item['stock']}";
                }
                $chunked = array_chunk($items, 2);
                $rows = [];
                foreach ($chunked as $chunk) {
                    $rows[] = " ├ " . implode(' | ', $chunk);
                }
                $xlaSummary = "📦 <b>MONITOR STOK XLA</b>\n"
                            . implode("\n", $rows) . "\n";
            }
        }
    }

    $activeServersStr = implode(', ', array_map('strtoupper', $ownerAllowedApis));
    $clockNow = date('H:i');

    $welcomeText = "💠 <b>{$botTitle}</b> 💠\n"
                 . "<i>Layanan Topup & PPOB Otomatis</i>\n"
                 . "━━━━━━━━━━━━━━━━━━\n"
                 . "👤 <b>INFORMASI AKUN</b>\n"
                 . " 💳 <b>Saldo:</b> <code>{$formattedSaldo}</code>\n"
                 . " 🆔 <b>ID:</b> <code>{$teleId}</code>\n"
                 . " 👤 <b>User:</b> {$downlineUser}\n"
                 . " 📈 <b>Trx:</b> {$trxCount} Total\n\n"
                 . "🚀 <b>STATUS SISTEM</b>\n"
                 . " 🌐 <b>Server:</b> {$activeServersStr}\n"
                 . " ⏱ <b>Waktu:</b> {$clockNow} WIB\n"
                 . $xlaSummary
                 . "━━━━━━━━━━━━━━━━━━\n"
                 . "👇 <b>Pilih Menu Transaksi:</b>";

    update_screen($chatId, $messageId, $welcomeText, build_main_keyboard(), $botToken, $downlineDir, $teleId, $downline, $isCallback);

    if (!$isCallback && !empty($messageId)) {
        sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
    }
    exit;
}

// ------------------------------------------------------------------------
// ROUTER 1.1: PILIHAN SERVER / KATEGORI PRODUK (2 KOLOM KOMPAK & HEMAT TEMPAT)
// ------------------------------------------------------------------------
if ($text === 'nav_buy_server' || $text === 'nav_katalog_server') {
    clear_downline_state($stateDir, $teleId);

    $buyServerText = "🛒 <b>PILIH KATEGORI / SERVER PRODUK</b>\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "📦 <b>Daftar Layanan Tersedia:</b>\n\n"
                   . "┌ <b>Akrab Fresh XLA</b>\n"
                   . "├ • XLA  • XDA  • FMX  • KDA  • XLB\n\n"
                   . "┌ <b>Akrab V2</b>\n"
                   . "├ • XLA  • XDA  • FMX (Cek&Bayar)\n"
                   . "├ • XD   • AD   • PD  • AAB  • XDF  • AM\n\n"
                   . "┌ <b>PPOB System</b>\n"
                   . "└ • Pulsa • Paket Data • Vcr • PLN • Tagihan • E-Wallet • Game • Pajak\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "👇 <i>Pilih server layanan di bawah untuk melanjutkan:</i>";

    $btnRows = [];
    $row1    = [];

    if (in_array('api1', $ownerAllowedApis, true)) {
        $row1[] = make_btn('⚡ Akrab Fresh XLA', 'wz_srv:api1', 'success');
    }
    if (in_array('api2', $ownerAllowedApis, true)) {
        $row1[] = make_btn('📦 Akrab V2', 'wz_srv:api2', 'success');
    }
    if (!empty($row1)) {
        $btnRows[] = $row1;
    }

    if (in_array('api4', $ownerAllowedApis, true)) {
        $btnRows[] = [make_btn('💳 PPOB System (API 4)', 'wz_srv:api4', 'success')];
    }

    $btnRows[] = [make_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'danger')];

    update_screen($chatId, $messageId, $buyServerText, ['inline_keyboard' => $btnRows], $botToken, $downlineDir, $teleId, $downline, $isCallback);
    if (!$isCallback && !empty($messageId)) {
        sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
    }
    exit;
}

// ------------------------------------------------------------------------
// ROUTER 1.2: SISTEM CEK QUOTA XL (INTEGRASI DIRECT SIDOMPUL KMSP GATEWAY)
// ------------------------------------------------------------------------
if ($text === 'nav_cekquota' || $text === '/cekquota') {
    save_downline_state($stateDir, $teleId, [
        'step'       => 'await_cekquota_msisdn',
        'buffer'     => '',
        'prompt_msg' => $messageId
    ]);

    $promptCekQuota = "🌐 <b>CEK PAKET & SISA KUOTA XL</b>\n"
                    . "━━━━━━━━━━━━━━━━━━\n"
                    . "Masukkan nomor XL pelanggan / tujuan untuk mengecek:\n"
                    . "• Paket aktif & sisa kuota bersama\n"
                    . "• Masa aktif kartu & umur nomor\n\n"
                    . "📝 <b>Nomor Input:</b>\n"
                    . "👉 <code>[ Menunggu Input... ]</code>\n\n"
                    . "💡 <i>Ketik langsung nomor HP di chat (contoh: 087812345678) atau gunakan tombol angka di bawah:</i>";

    $keyboard = [
        'inline_keyboard' => [
            [
                make_btn('1', 'cqkp:1', 'primary'),
                make_btn('2', 'cqkp:2', 'primary'),
                make_btn('3', 'cqkp:3', 'primary')
            ],
            [
                make_btn('4', 'cqkp:4', 'primary'),
                make_btn('5', 'cqkp:5', 'primary'),
                make_btn('6', 'cqkp:6', 'primary')
            ],
            [
                make_btn('7', 'cqkp:7', 'primary'),
                make_btn('8', 'cqkp:8', 'primary'),
                make_btn('9', 'cqkp:9', 'primary')
            ],
            [
                make_btn('⌫ Hapus', 'cqkp:del', 'danger'),
                make_btn('0', 'cqkp:0', 'primary'),
                make_btn('Clear', 'cqkp:clr', 'danger')
            ],
            [
                make_btn('🏠 Batal & Menu Utama', 'nav_menu_utama', 'danger')
            ]
        ]
    ];

    update_screen($chatId, $messageId, $promptCekQuota, $keyboard, $botToken, $downlineDir, $teleId, $downline, $isCallback);
    if (!$isCallback && !empty($messageId)) {
        sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
    }
    exit;
}

// KEYPAD HANDLER CEK QUOTA
if (str_starts_with($text, 'cqkp:')) {
    $act = substr($text, 5);
    $activeState = get_downline_state($stateDir, $teleId);

    if (!$activeState || ($activeState['step'] ?? '') !== 'await_cekquota_msisdn') {
        $activeState = ['step' => 'await_cekquota_msisdn', 'buffer' => '', 'prompt_msg' => $messageId];
    }

    $buffer = (string)($activeState['buffer'] ?? '');

    if ($act === 'del') {
        $buffer = substr($buffer, 0, -1);
    } elseif ($act === 'clr') {
        $buffer = '';
    } else {
        if (strlen($buffer) < 15) {
            $buffer .= $act;
        }
    }

    $activeState['buffer'] = $buffer;
    save_downline_state($stateDir, $teleId, $activeState);

    $cleanNum = preg_replace('/\D/', '', $buffer);
    $canCheck = (strlen($cleanNum) >= 9);

    $displayTxt = !empty($buffer) ? $buffer : '[ Menunggu Input... ]';
    $promptCekQuota = "🌐 <b>CEK PAKET & SISA KUOTA XL</b>\n"
                    . "━━━━━━━━━━━━━━━━━━\n"
                    . "📝 <b>Nomor Input:</b>\n"
                    . "👉 <code>{$displayTxt}</code>\n\n"
                    . ($canCheck ? "✅ <i>Nomor siap dicek! Klik tombol Cek Kuota di bawah:</i>" : "💡 <i>Ketik atau tekan angka nomor XL Anda (minimal 10 digit):</i>");

    $rows = [
        [
            make_btn('1', 'cqkp:1', 'primary'),
            make_btn('2', 'cqkp:2', 'primary'),
            make_btn('3', 'cqkp:3', 'primary')
        ],
        [
            make_btn('4', 'cqkp:4', 'primary'),
            make_btn('5', 'cqkp:5', 'primary'),
            make_btn('6', 'cqkp:6', 'primary')
        ],
        [
            make_btn('7', 'cqkp:7', 'primary'),
            make_btn('8', 'cqkp:8', 'primary'),
            make_btn('9', 'cqkp:9', 'primary')
        ],
        [
            make_btn('⌫ Hapus', 'cqkp:del', 'danger'),
            make_btn('0', 'cqkp:0', 'primary'),
            make_btn('Clear', 'cqkp:clr', 'danger')
        ]
    ];

    if ($canCheck) {
        $rows[] = [make_btn("🔍 Cek Kuota Sekarang ({$cleanNum})", "do_cekquota:{$cleanNum}", 'success')];
    }
    $rows[] = [make_btn('🏠 Batal & Menu Utama', 'nav_menu_utama', 'danger')];

    update_screen($chatId, $messageId, $promptCekQuota, ['inline_keyboard' => $rows], $botToken, $downlineDir, $teleId, $downline, true);
    exit;
}

// EKSEKUSI CEK QUOTA DARI BUTTON CALLBACK (DENGAN INDIKATOR SEDANG MEMPROSES IN-PLACE)
if (str_starts_with($text, 'do_cekquota:')) {
    clear_downline_state($stateDir, $teleId);
    $targetMsisdn = preg_replace('/\D/', '', substr($text, 12));

    sendTeleApi('answerCallbackQuery', [
        'callback_query_id' => $callbackId,
        'text'              => '⏳ Menghubungkan ke Sidompul Gateway...',
        'show_alert'        => false
    ], $botToken);

    // KUNCI TOMBOL SEKETIKA MENJADI SEDANG MEMPROSES (ANTI DOUBLE-TAP)
    sendTeleApi('editMessageReplyMarkup', [
        'chat_id'      => $chatId,
        'message_id'   => $messageId,
        'reply_markup' => [
            'inline_keyboard' => [
                [make_btn('⏳ Sedang Memproses & Mengecek Kuota...', 'noop', 'primary')]
            ]
        ]
    ], $botToken);

    // Tampilkan Indikator Loading Sementara
    update_screen($chatId, $messageId, "⏳ <b>Sedang mengecek sisa kuota untuk nomor <code>{$targetMsisdn}</code>...</b>\n<i>Mohon tunggu beberapa saat.</i>", [
        'inline_keyboard' => [[make_btn('⏳ Sedang Memproses...', 'noop', 'primary')]]
    ], $botToken, $downlineDir, $teleId, $downline, true);

    // Eksekusi Pengecekan Native Langsung (Anti-Stuck & Bebas Script Death)
    $resultText = telebot_fetch_sidompul_quota($targetMsisdn);

    $kbResult = [
        'inline_keyboard' => [
            [make_btn('🔍 Cek Nomor Lain', 'nav_cekquota', 'primary')],
            [
                make_btn('🛒 Beli Produk', 'nav_buy_server', 'success'),
                make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')
            ]
        ]
    ];

    update_screen($chatId, $messageId, $resultText, $kbResult, $botToken, $downlineDir, $teleId, $downline, true);
    exit;
}

// ------------------------------------------------------------------------
// ROUTER 2: INFORMASI SALDO SAYA
// ------------------------------------------------------------------------
if ($text === 'nav_saldo' || $text === '/saldo' || strtoupper($text) === 'SALDO') {
    $saldoText = "💰 <b>INFORMASI SALDO</b>\n"
               . "━━━━━━━━━━━━━━━━━━\n"
               . "👤 <b>Nama:</b> {$downlineName}\n"
               . "🆔 <b>ID:</b> <code>{$teleId}</code>\n"
               . "💵 <b>Sisa Saldo:</b> <code>{$formattedSaldo}</code>\n"
               . "━━━━━━━━━━━━━━━━━━\n"
               . "💡 <i>Saldo Anda bersifat universal dan dapat digunakan untuk semua produk.</i>";

    $keyboard = [
        'inline_keyboard' => [
            [make_btn('💳 Topup Saldo Sekarang', 'nav_topup', 'success')],
            [
                make_btn('🛒 Beli Produk', 'nav_buy_server', 'success'),
                make_btn('🏠 Kembali ke Menu', 'nav_menu_utama', 'danger')
            ]
        ]
    ];

    update_screen($chatId, $messageId, $saldoText, $keyboard, $botToken, $downlineDir, $teleId, $downline, $isCallback);
    if (!$isCallback && !empty($messageId)) {
        sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
    }
    exit;
}

// ------------------------------------------------------------------------
// ROUTER 3: FORMAT CEPAT
// ------------------------------------------------------------------------
if ($text === 'nav_format' || $text === '/format') {
    $formatText = "⚡ <b>PANDUAN FORMAT CEPAT</b>\n"
                . "━━━━━━━━━━━━━━━━━━\n"
                . "1️⃣ <b>Beli Produk:</b>\n"
                . " └ <code>KODE.NOMOR_TUJUAN</code>\n"
                . " <i>Contoh:</i> <code>XLA10.087812345678</code>\n\n"
                . "2️⃣ <b>Cek Saldo:</b>\n"
                . " └ Ketik: <code>SALDO</code>\n\n"
                . "3️⃣ <b>Cek Kuota XL:</b>\n"
                . " └ Ketik: <code>CEK.087812345678</code>\n\n"
                . "4️⃣ <b>Cek Harga:</b>\n"
                . " └ Ketik: <code>HRG.KODE</code>\n"
                . " <i>Contoh:</i> <code>HRG.XLA10</code>\n"
                . "━━━━━━━━━━━━━━━━━━";

    $keyboard = ['inline_keyboard' => [[make_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'danger')]]];
    update_screen($chatId, $messageId, $formatText, $keyboard, $botToken, $downlineDir, $teleId, $downline, $isCallback);
    if (!$isCallback && !empty($messageId)) {
        sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
    }
    exit;
}

// ------------------------------------------------------------------------
// ROUTER 4: RIWAYAT TRANSAKSI (MULTI-PERIODE & PAGINASI 6 PER HALAMAN)
// ------------------------------------------------------------------------
if ($text === 'nav_riwayat' || $text === '/riwayat') {
    clear_downline_state($stateDir, $teleId);

    $promptPeriodText = "📜 <b>PILIH PERIODE RIWAYAT TRANSAKSI</b>\n"
                      . "━━━━━━━━━━━━━━━━━━\n"
                      . "Pilih rentang waktu riwayat yang ingin Anda tampilkan:\n"
                      . "• Riwayat akan ditampilkan per <b>6 transaksi</b> per halaman.\n"
                      . "• Dilengkapi tombol navigasi halaman (Prev / Next).\n"
                      . "━━━━━━━━━━━━━━━━━━\n"
                      . "👇 <i>Silakan klik tombol filter di bawah:</i>";

    $periodKeyboard = [
        'inline_keyboard' => [
            [
                make_btn('📅 Hari Ini', 'rw_filter:today:1', 'primary'),
                make_btn('📅 Kemarin', 'rw_filter:yesterday:1', 'primary')
            ],
            [
                make_btn('📅 3 Hari Terakhir', 'rw_filter:3days:1', 'primary'),
                make_btn('📜 Semua Riwayat', 'rw_filter:all:1', 'primary')
            ],
            [
                make_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'danger')
            ]
        ]
    ];

    update_screen($chatId, $messageId, $promptPeriodText, $periodKeyboard, $botToken, $downlineDir, $teleId, $downline, $isCallback);
    if (!$isCallback && !empty($messageId)) {
        sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
    }
    exit;
}

if (str_starts_with($text, 'rw_filter:')) {
    $parts   = explode(':', substr($text, 10));
    $period  = strtolower($parts[0] ?? 'today');
    $curPage = max(1, (int)($parts[1] ?? 1));

    $trxFiles = glob($historyDir . '/*.json');
    $userTrx = [];
    if (is_array($trxFiles)) {
        foreach ($trxFiles as $tf) {
            $raw = @file_get_contents($tf);
            if ($raw) {
                $d = json_decode($raw, true);
                if (is_array($d) && (string)($d['tele_id'] ?? '') === $teleId) {
                    $userTrx[] = $d;
                }
            }
        }
    }

    usort($userTrx, function($a, $b) {
        return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
    });

    $todayDate     = date('Y-m-d');
    $yesterdayDate = date('Y-m-d', strtotime('-1 day'));
    $threeDaysDate = date('Y-m-d', strtotime('-3 days'));

    $filteredTrx = [];
    $periodLabel = 'Hari Ini';

    if ($period === 'yesterday') {
        $periodLabel = 'Kemarin (' . date('d M', strtotime('-1 day')) . ')';
        foreach ($userTrx as $tx) {
            $tgl = substr((string)($tx['created_at'] ?? ''), 0, 10);
            if ($tgl === $yesterdayDate) $filteredTrx[] = $tx;
        }
    } elseif ($period === '3days') {
        $periodLabel = '3 Hari Terakhir';
        foreach ($userTrx as $tx) {
            $tgl = substr((string)($tx['created_at'] ?? ''), 0, 10);
            if ($tgl >= $threeDaysDate && $tgl <= $todayDate) $filteredTrx[] = $tx;
        }
    } elseif ($period === 'all') {
        $periodLabel = 'Semua Transaksi';
        $filteredTrx = $userTrx;
    } else {
        $period = 'today';
        $periodLabel = 'Hari Ini (' . date('d M') . ')';
        foreach ($userTrx as $tx) {
            $tgl = substr((string)($tx['created_at'] ?? ''), 0, 10);
            if ($tgl === $todayDate) $filteredTrx[] = $tx;
        }
    }

    $totalItems = count($filteredTrx);
    $perPage    = 6;
    $totalPages = max(1, (int)ceil($totalItems / $perPage));
    if ($curPage > $totalPages) $curPage = $totalPages;

    $offset    = ($curPage - 1) * $perPage;
    $pageItems = array_slice($filteredTrx, $offset, $perPage);

    $histText = "📜 <b>RIWAYAT TRANSAKSI ({$periodLabel})</b>\n"
              . "━━━━━━━━━━━━━━━━━━\n"
              . "📊 Total: <b>{$totalItems} Transaksi</b> (Halaman {$curPage} dari {$totalPages})\n"
              . "━━━━━━━━━━━━━━━━━━\n\n";

    if (empty($pageItems)) {
        $histText .= "<i>Belum ada catatan transaksi pada periode {$periodLabel}.</i>\n\n";
    } else {
        $no = $offset + 1;
        foreach ($pageItems as $tx) {
            $st = strtoupper($tx['status'] ?? 'PENDING');
            $stIcon = ($st === 'BERHASIL') ? '✅' : (($st === 'GAGAL') ? '❌' : '⏳');
            $snVal  = htmlspecialchars((string)($tx['sn'] ?: '-'));
            $priceFmt = number_format((int)($tx['harga'] ?? 0), 0, ',', '.');

            $histText .= "<b>#{$no}.</b> {$stIcon} <b>{$tx['kode_produk']}</b> <code>{$tx['target']}</code>\n"
                       . " ├ <b>Harga:</b> Rp {$priceFmt}\n"
                       . " ├ <b>RefID:</b> <code>{$tx['ref_id']}</code>\n"
                       . " ├ <b>SN:</b> <code>{$snVal}</code>\n"
                       . " └ <b>Waktu:</b> {$tx['created_at']}\n\n";
            $no++;
        }
    }

    $inlineNav = [];
    $navRow    = [];

    if ($curPage > 1) {
        $prevP    = $curPage - 1;
        $navRow[] = make_btn('⬅️ Prev', "rw_filter:{$period}:{$prevP}", 'primary');
    }

    $navRow[] = make_btn("Hal {$curPage}/{$totalPages}", 'noop', 'primary');

    if ($curPage < $totalPages) {
        $nextP    = $curPage + 1;
        $navRow[] = make_btn('Next ➡️', "rw_filter:{$period}:{$nextP}", 'primary');
    }

    if (!empty($navRow)) {
        $inlineNav[] = $navRow;
    }

    $inlineNav[] = [
        make_btn('🔄 Ganti Periode', 'nav_riwayat', 'primary'),
        make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')
    ];

    update_screen($chatId, $messageId, $histText, ['inline_keyboard' => $inlineNav], $botToken, $downlineDir, $teleId, $downline, true);
    exit;
}

// ------------------------------------------------------------------------
// ROUTER 5: DEPOSIT / TOPUP SALDO DENGAN NUMPAD
// ------------------------------------------------------------------------
if ($text === 'nav_topup' || $text === '/topup' || strtoupper($text) === 'TOPUP') {
    if (function_exists('telebot_find_active_pending_topup')) {
        $activeTicket = telebot_find_active_pending_topup($botDir, $teleId);
        if ($activeTicket) {
            telebot_render_active_pending_ticket($chatId, $messageId, $activeTicket, $botToken, $botTitle);
            exit;
        }
    }

    $topupSettings = $botConfig['topup_settings'] ?? [];
    $minTopup      = max(1000, (int)($topupSettings['min_topup'] ?? 10000));
    $methods       = is_array($topupSettings['methods'] ?? null) ? $topupSettings['methods'] : [];

    if (empty($methods)) {
        if (!empty($topupSettings['qris_static']) && !empty($topupSettings['qris_enabled'])) {
            $methods[] = ['id' => 'm_qris', 'type' => 'qris', 'name' => 'QRIS Dinamis', 'is_active' => true];
        }
        if (!empty($topupSettings['rekening']) && !empty($topupSettings['bank_enabled'])) {
            $methods[] = ['id' => 'm_bank', 'type' => 'bank', 'name' => $topupSettings['bank_name'] ?? 'Transfer Bank', 'is_active' => true];
        }
    }

    $activeMethods = array_filter($methods, function($m) { return !empty($m['is_active']); });

    if (empty($activeMethods)) {
        $noMethodTxt = "💳 <b>PENGISIAN SALDO BELUM DIAKTIFKAN</b>\n\n"
                     . "Metode deposit otomatis belum diaktifkan oleh Admin.\n"
                     . "Silakan hubungi pemilik toko langsung:\n"
                     . "🆔 <b>ID Anda:</b> <code>{$teleId}</code>";
        update_screen($chatId, $messageId, $noMethodTxt, [
            'inline_keyboard' => [[make_btn('🏠 Kembali ke Menu', 'nav_menu_utama', 'danger')]]
        ], $botToken, $downlineDir, $teleId, $downline, $isCallback);
        exit;
    }

    save_downline_state($stateDir, $teleId, [
        'step'       => 'await_topup_nominal',
        'buffer'     => '',
        'prompt_msg' => $messageId
    ]);

    $promptTopup = "💳 <b>DEPOSIT SALDO</b>\n"
                 . "━━━━━━━━━━━━━━━━━━\n"
                 . "🔹 <b>Minimal:</b> Rp " . number_format($minTopup, 0, ',', '.') . "\n"
                 . "🔹 <b>Batas Waktu:</b> 3 Jam\n\n"
                 . "📝 <b>Nominal Input:</b>\n"
                 . "👉 <code>[ Menunggu Input... ]</code>\n\n"
                 . "💡 <i>Ketik langsung nominalnya via chat, atau gunakan tombol angka di bawah:</i>";

    $keyboard = [
        'inline_keyboard' => [
            [
                make_btn('Rp 10.000', 'dl_tp_nom:10000', 'primary'),
                make_btn('Rp 25.000', 'dl_tp_nom:25000', 'primary')
            ],
            [
                make_btn('Rp 50.000', 'dl_tp_nom:50000', 'primary'),
                make_btn('Rp 100.000', 'dl_tp_nom:100000', 'primary')
            ],
            [
                make_btn('1', 'tpkp:1', 'primary'),
                make_btn('2', 'tpkp:2', 'primary'),
                make_btn('3', 'tpkp:3', 'primary')
            ],
            [
                make_btn('4', 'tpkp:4', 'primary'),
                make_btn('5', 'tpkp:5', 'primary'),
                make_btn('6', 'tpkp:6', 'primary')
            ],
            [
                make_btn('7', 'tpkp:7', 'primary'),
                make_btn('8', 'tpkp:8', 'primary'),
                make_btn('9', 'tpkp:9', 'primary')
            ],
            [
                make_btn('⌫ Hapus', 'tpkp:del', 'danger'),
                make_btn('0', 'tpkp:0', 'primary'),
                make_btn('000', 'tpkp:000', 'primary')
            ],
            [
                make_btn('🏠 Batal & Menu Utama', 'nav_menu_utama', 'danger')
            ]
        ]
    ];

    update_screen($chatId, $messageId, $promptTopup, $keyboard, $botToken, $downlineDir, $teleId, $downline, $isCallback);
    if (!$isCallback && !empty($messageId)) {
        sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
    }
    exit;
}

if (str_starts_with($text, 'tpkp:')) {
    $act = substr($text, 5);
    $activeState = get_downline_state($stateDir, $teleId);

    if (!$activeState || ($activeState['step'] ?? '') !== 'await_topup_nominal') {
        $activeState = ['step' => 'await_topup_nominal', 'buffer' => '', 'prompt_msg' => $messageId];
    }

    $buffer = (string)($activeState['buffer'] ?? '');

    if ($act === 'del') {
        $buffer = substr($buffer, 0, -1);
    } elseif ($act === 'clr') {
        $buffer = '';
    } else {
        if (strlen($buffer) < 9) {
            $buffer .= $act;
        }
    }

    $numVal = (int)$buffer;
    $activeState['buffer'] = $buffer;
    save_downline_state($stateDir, $teleId, $activeState);

    $topupSettings = $botConfig['topup_settings'] ?? [];
    $minTopup      = max(1000, (int)($topupSettings['min_topup'] ?? 10000));
    $canSubmit     = ($numVal >= $minTopup);

    $promptTopup = "💳 <b>DEPOSIT SALDO</b>\n"
                 . "━━━━━━━━━━━━━━━━━━\n"
                 . "🔹 <b>Minimal:</b> Rp " . number_format($minTopup, 0, ',', '.') . "\n"
                 . "🔹 <b>Batas Waktu:</b> 3 Jam\n\n"
                 . "📝 <b>Nominal Ditentukan:</b>\n"
                 . "👉 <code>Rp " . number_format($numVal, 0, ',', '.') . "</code>\n\n"
                 . ($canSubmit ? "✅ <i>Nominal mencukupi! Klik tombol Lanjut / OK di bawah:</i>" : "⚠️ <i>Ketik nominal minimal Rp " . number_format($minTopup, 0, ',', '.') . "</i>");

    $keyboardRows = [
        [
            make_btn('Rp 10.000', 'dl_tp_nom:10000', 'primary'),
            make_btn('Rp 25.000', 'dl_tp_nom:25000', 'primary')
        ],
        [
            make_btn('Rp 50.000', 'dl_tp_nom:50000', 'primary'),
            make_btn('Rp 100.000', 'dl_tp_nom:100000', 'primary')
        ],
        [
            make_btn('1', 'tpkp:1', 'primary'),
            make_btn('2', 'tpkp:2', 'primary'),
            make_btn('3', 'tpkp:3', 'primary')
        ],
        [
            make_btn('4', 'tpkp:4', 'primary'),
            make_btn('5', 'tpkp:5', 'primary'),
            make_btn('6', 'tpkp:6', 'primary')
        ],
        [
            make_btn('7', 'tpkp:7', 'primary'),
            make_btn('8', 'tpkp:8', 'primary'),
            make_btn('9', 'tpkp:9', 'primary')
        ],
        [
            make_btn('⌫ Hapus', 'tpkp:del', 'danger'),
            make_btn('0', 'tpkp:0', 'primary'),
            make_btn('000', 'tpkp:000', 'primary')
        ]
    ];

    if ($canSubmit) {
        $keyboardRows[] = [make_btn("✅ Lanjut Topup Rp " . number_format($numVal, 0, ',', '.'), "dl_tp_nom:{$numVal}", 'success')];
    }
    $keyboardRows[] = [make_btn('🏠 Batal & Menu Utama', 'nav_menu_utama', 'danger')];

    update_screen($chatId, $messageId, $promptTopup, ['inline_keyboard' => $keyboardRows], $botToken, $downlineDir, $teleId, $downline, true);
    exit;
}

if (str_starts_with($text, 'dl_tp_nom:')) {
    $selectedNominal = (int)substr($text, 10);
    $topupSettings   = $botConfig['topup_settings'] ?? [];
    $minTopup        = max(1000, (int)($topupSettings['min_topup'] ?? 10000));

    if ($selectedNominal < $minTopup) {
        sendTeleApi('answerCallbackQuery', [
            'callback_query_id' => $callbackId,
            'text'              => "⚠️ Minimal topup Rp " . number_format($minTopup, 0, ',', '.'),
            'show_alert'        => true
        ], $botToken);
        exit;
    }

    $methods = is_array($topupSettings['methods'] ?? null) ? $topupSettings['methods'] : [];
    if (empty($methods)) {
        if (!empty($topupSettings['qris_static']) && !empty($topupSettings['qris_enabled'])) {
            $methods[] = ['id' => 'm_qris', 'type' => 'qris', 'name' => 'QRIS Dinamis', 'is_active' => true];
        }
        if (!empty($topupSettings['rekening']) && !empty($topupSettings['bank_enabled'])) {
            $methods[] = ['id' => 'm_bank', 'type' => 'bank', 'name' => $topupSettings['bank_name'] ?? 'Transfer Bank', 'is_active' => true];
        }
    }
    $activeMethods = array_filter($methods, function($m) { return !empty($m['is_active']); });

    $tiers = is_array($topupSettings['admin_fee_tiers'] ?? null) ? $topupSettings['admin_fee_tiers'] : [];
    $adminFee = function_exists('telebot_calculate_admin_fee') ? telebot_calculate_admin_fee($selectedNominal, $tiers) : 0;
    $estimasiTotal = $selectedNominal + $adminFee;

    $methodButtons = [];
    foreach ($activeMethods as $m) {
        $mId   = $m['id'] ?? $m['type'];
        $mType = strtolower($m['type'] ?? 'bank');
        $mName = htmlspecialchars($m['name'] ?? 'Transfer');
        $icon  = ($mType === 'qris') ? '📱' : '🏦';
        $methodButtons[] = [make_btn("{$icon} {$mName}", "dl_tp_mtd:{$mId}:{$selectedNominal}", 'success')];
    }
    $methodButtons[] = [make_btn('🏠 Batal & Menu Utama', 'nav_menu_utama', 'danger')];

    $promptMethod = "🏦 <b>PILIH METODE PEMBAYARAN</b>\n"
                  . "━━━━━━━━━━━━━━━━━━\n"
                  . "💵 <b>Saldo Masuk:</b> Rp " . number_format($selectedNominal, 0, ',', '.') . "\n"
                  . "🏷️ <b>Biaya Admin:</b> " . ($adminFee > 0 ? "Rp " . number_format($adminFee, 0, ',', '.') : "Gratis") . "\n"
                  . "💰 <b>Estimasi Total:</b> <code>Rp " . number_format($estimasiTotal, 0, ',', '.') . "</code> <i>(+ kode unik)</i>\n"
                  . "━━━━━━━━━━━━━━━━━━\n"
                  . "👇 <i>Silakan klik salah satu metode di bawah:</i>";

    update_screen($chatId, $messageId, $promptMethod, ['inline_keyboard' => $methodButtons], $botToken, $downlineDir, $teleId, $downline, true);
    exit;
}

// PEMILIHAN METODE TOPUP (DENGAN INDIKATOR SEDANG MEMPROSES IN-PLACE)
if (str_starts_with($text, 'dl_tp_mtd:')) {
    // Kunci tombol agar tidak di-klik ganda
    sendTeleApi('editMessageReplyMarkup', [
        'chat_id'      => $chatId,
        'message_id'   => $messageId,
        'reply_markup' => [
            'inline_keyboard' => [
                [make_btn('⏳ Sedang Menyiapkan Tagihan Topup...', 'noop', 'primary')]
            ]
        ]
    ], $botToken);

    clear_downline_state($stateDir, $teleId);
    $parts     = explode(':', substr($text, 10));
    $methodKey = $parts[0] ?? 'QRIS';
    $nominal   = (int)($parts[1] ?? 10000);

    if (function_exists('telebot_create_downline_topup')) {
        telebot_create_downline_topup($chatId, $messageId, $teleId, $downline, $nominal, $methodKey, $botDir, $botConfig, $botToken, $botTitle);
    }
    exit;
}

// PEMBATALAN TOPUP (DENGAN INDIKATOR SEDANG MEMPROSES IN-PLACE)
if (str_starts_with($text, 'dl_tp_cancel:')) {
    // Kunci tombol agar tidak di-klik ganda
    sendTeleApi('editMessageReplyMarkup', [
        'chat_id'      => $chatId,
        'message_id'   => $messageId,
        'reply_markup' => [
            'inline_keyboard' => [
                [make_btn('⏳ Sedang Membatalkan Tiket Topup...', 'noop', 'danger')]
            ]
        ]
    ], $botToken);

    $cancelTopupId = trim(substr($text, 13));
    if (function_exists('telebot_cancel_downline_topup')) {
        telebot_cancel_downline_topup($chatId, $messageId, $teleId, $cancelTopupId, $botDir, $botToken, $botTitle);
    }
    exit;
}

// --------------------------------------------------------------------
// INPUT CHAT MANUAL CEK QUOTA & NOMINAL TOPUP
// --------------------------------------------------------------------
$activeState = get_downline_state($stateDir, $teleId);

// Handle Chat Manual Cek Quota (Input teks langsung dari keyboard ponsel)
if ($activeState && ($activeState['step'] ?? '') === 'await_cekquota_msisdn' && !$isCallback) {
    if (!empty($messageId)) {
        sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
    }

    $rawTarget = preg_replace('/\D/', '', $text);
    if (strlen($rawTarget) >= 9) {
        clear_downline_state($stateDir, $teleId);

        // Tampilkan status loading awal
        update_screen($chatId, $activeState['prompt_msg'] ?? null, "⏳ <b>Sedang mengecek sisa kuota untuk nomor <code>{$rawTarget}</code>...</b>\n<i>Mohon tunggu beberapa saat.</i>", [
            'inline_keyboard' => [[make_btn('⏳ Sedang Memproses...', 'noop', 'primary')]]
        ], $botToken, $downlineDir, $teleId, $downline, true);

        // Eksekusi Pengecekan Kuota Native Langsung (Tanpa Risiko Script Death)
        $resultText = telebot_fetch_sidompul_quota($rawTarget);

        $kbResult = [
            'inline_keyboard' => [
                [make_btn('🔍 Cek Nomor Lain', 'nav_cekquota', 'primary')],
                [
                    make_btn('🛒 Beli Produk', 'nav_buy_server', 'success'),
                    make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')
                ]
            ]
        ];

        update_screen($chatId, $activeState['prompt_msg'] ?? null, $resultText, $kbResult, $botToken, $downlineDir, $teleId, $downline, true);
        return true;
    }
}

// Handle Chat Manual Topup
if ($activeState && ($activeState['step'] ?? '') === 'await_topup_nominal' && !$isCallback) {
    if (!empty($messageId)) {
        sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
    }

    $rawNominal = preg_replace('/\D/', '', $text);
    $topupSettings = $botConfig['topup_settings'] ?? [];
    $minTopup      = max(1000, (int)($topupSettings['min_topup'] ?? 10000));

    if (empty($rawNominal) || (int)$rawNominal < $minTopup) {
        $promptTopup = "⚠️ <b>Nominal Terlalu Kecil!</b>\n"
                     . "━━━━━━━━━━━━━━━━━━\n"
                     . "Minimal topup adalah <b>Rp " . number_format($minTopup, 0, ',', '.') . "</b>.\n"
                     . "Silakan ketik ulang nominal yang sesuai atau gunakan tombol di bawah:";
        update_screen($chatId, $activeState['prompt_msg'] ?? null, $promptTopup, [
            'inline_keyboard' => [
                [make_btn('Rp 10.000', 'dl_tp_nom:10000', 'primary'), make_btn('Rp 25.000', 'dl_tp_nom:25000', 'primary')],
                [make_btn('Rp 50.000', 'dl_tp_nom:50000', 'primary'), make_btn('Rp 100.000', 'dl_tp_nom:100000', 'primary')],
                [make_btn('1', 'tpkp:1', 'primary'), make_btn('2', 'tpkp:2', 'primary'), make_btn('3', 'tpkp:3', 'primary')],
                [make_btn('4', 'tpkp:4', 'primary'), make_btn('5', 'tpkp:5', 'primary'), make_btn('6', 'tpkp:6', 'primary')],
                [make_btn('7', 'tpkp:7', 'primary'), make_btn('8', 'tpkp:8', 'primary'), make_btn('9', 'tpkp:9', 'primary')],
                [make_btn('⌫ Hapus', 'tpkp:del', 'danger'), make_btn('0', 'tpkp:0', 'primary'), make_btn('000', 'tpkp:000', 'primary')],
                [make_btn('🏠 Batal & Menu Utama', 'nav_menu_utama', 'danger')]
            ]
        ], $botToken, $downlineDir, $teleId, $downline, true);
        return true;
    }

    $selectedNominal = (int)$rawNominal;
    $methods = is_array($topupSettings['methods'] ?? null) ? $topupSettings['methods'] : [];
    if (empty($methods)) {
        if (!empty($topupSettings['qris_static']) && !empty($topupSettings['qris_enabled'])) {
            $methods[] = ['id' => 'm_qris', 'type' => 'qris', 'name' => 'QRIS Dinamis', 'is_active' => true];
        }
        if (!empty($topupSettings['rekening']) && !empty($topupSettings['bank_enabled'])) {
            $methods[] = ['id' => 'm_bank', 'type' => 'bank', 'name' => $topupSettings['bank_name'] ?? 'Transfer Bank', 'is_active' => true];
        }
    }
    $activeMethods = array_filter($methods, function($m) { return !empty($m['is_active']); });

    $tiers = is_array($topupSettings['admin_fee_tiers'] ?? null) ? $topupSettings['admin_fee_tiers'] : [];
    $adminFee = function_exists('telebot_calculate_admin_fee') ? telebot_calculate_admin_fee($selectedNominal, $tiers) : 0;
    $estimasiTotal = $selectedNominal + $adminFee;

    $methodButtons = [];
    foreach ($activeMethods as $m) {
        $mId   = $m['id'] ?? $m['type'];
        $mType = strtolower($m['type'] ?? 'bank');
        $mName = htmlspecialchars($m['name'] ?? 'Transfer');
        $icon  = ($mType === 'qris') ? '📱' : '🏦';
        $methodButtons[] = [make_btn("{$icon} {$mName}", "dl_tp_mtd:{$mId}:{$selectedNominal}", 'success')];
    }
    $methodButtons[] = [make_btn('🏠 Batal & Menu Utama', 'nav_menu_utama', 'danger')];

    $promptMethod = "🏦 <b>PILIH METODE PEMBAYARAN</b>\n"
                  . "━━━━━━━━━━━━━━━━━━\n"
                  . "💵 <b>Saldo Masuk:</b> Rp " . number_format($selectedNominal, 0, ',', '.') . "\n"
                  . "🏷️ <b>Biaya Admin:</b> " . ($adminFee > 0 ? "Rp " . number_format($adminFee, 0, ',', '.') : "Gratis") . "\n"
                  . "💰 <b>Estimasi Total:</b> <code>Rp " . number_format($estimasiTotal, 0, ',', '.') . "</code> <i>(+ kode unik)</i>\n"
                  . "━━━━━━━━━━━━━━━━━━\n"
                  . "👇 <i>Silakan klik salah satu metode di bawah:</i>";

    update_screen($chatId, $activeState['prompt_msg'] ?? null, $promptMethod, ['inline_keyboard' => $methodButtons], $botToken, $downlineDir, $teleId, $downline, true);
    return true;
}

// --------------------------------------------------------------------
// ROUTER 6: DELEGASIKAN SELURUH ORDER, KATALOG & KEYPAD KE telebot_order.php
// --------------------------------------------------------------------
if (function_exists('telebot_handle_order_routing')) {
    $isOrderHandled = telebot_handle_order_routing(
        $text, $isCallback, $callbackId, $chatId, $messageId, $teleId, $downline,
        $botToken, $botTitle, $effectiveMarkup, $ownerApiKey, $ownerAllowedApis,
        $botDir, $downlineDir, $historyDir, $stateDir
    );

    if ($isOrderHandled) {
        exit;
    }
}

// ------------------------------------------------------------------------
// ROUTER 7: RESPON DEFAULT (PESAN TIDAK DIKENALI - TETAP SINGLE SCREEN)
// ------------------------------------------------------------------------
$unhandledText = "Perintah tidak dikenali. Silakan buka menu utama interaktif <b>{$botTitle}</b> melalui tombol di bawah:";
$unhandledKeyboard = [
    'inline_keyboard' => [
        [make_btn('🏠 Buka Menu Utama', 'nav_menu_utama', 'danger')],
        [make_btn('🛒 Beli Produk', 'nav_buy_server', 'success')]
    ]
];

update_screen($chatId, $messageId, $unhandledText, $unhandledKeyboard, $botToken, $downlineDir, $teleId, $downline, $isCallback);

if (!$isCallback && !empty($messageId)) {
    sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
}

http_response_code(200);
echo json_encode(['status' => true]);
exit;