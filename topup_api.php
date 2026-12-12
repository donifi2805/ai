<?php
// public_html/api/sysdatabase/topup_api.php - Dynamic Multi-QRIS/Bank, Flexible Flat/Percent Fee, Independent Kasir QRIS, Direct Payment (Bayar Langsung) + Auto-Status Sync, E2EE Auto-Decrypt & Auto-Refund Engine
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY, X-Client-Secure, X-Session-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/auth_helper.php';

if (file_exists(__DIR__ . '/fcm_payment_helper.php')) {
    require_once __DIR__ . '/fcm_payment_helper.php';
}

// ==========================================================
// 1. LOG SECURE KE data_private
// ==========================================================
$privateDir = dirname(__DIR__, 2) . '/data_private';
if (!is_dir($privateDir)) {
    @mkdir($privateDir, 0755, true);
}
$logFile = $privateDir . '/telegram_debug.log';

$publicLog = dirname(__DIR__, 2) . '/telegram_debug.log';
if (file_exists($publicLog)) {
    @unlink($publicLog);
}

function topup_api_log($event, $data = null) {
    global $logFile;
    $time = date('Y-m-d H:i:s');
    $msg  = "[{$time}] [TOPUP_API] {$event}";
    if ($data !== null) {
        $msg .= "\nDATA: " . (is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_SLASHES));
    }
    $msg .= "\n------------------------------------------------------------\n";
    @file_put_contents($logFile, $msg, FILE_APPEND | LOCK_EX);
}

if (!function_exists('get_users_data')) {
    function get_users_data() {
        $paths = [
            dirname(__DIR__, 2) . '/data_private/users.json',
            dirname(__DIR__, 2) . '/users.json',
            dirname(__DIR__, 2) . '/data/users.json'
        ];
        foreach ($paths as $p) {
            if (file_exists($p)) {
                $d = json_decode(@file_get_contents($p), true);
                if (is_array($d)) return $d;
            }
        }
        return [];
    }
}

// ==========================================================
// 2. KALKULATOR FEE FLEKSIBEL (NOMINAL / PERSEN / GRATIS)
// ==========================================================
function normalize_fee_spec($raw) {
    $s = trim((string)$raw);
    if ($s === '' || $s === '0' || $s === '0%') return '0';
    $s = str_replace(',', '.', $s);
    if (substr($s, -1) === '%') {
        $num = (float)rtrim($s, '%');
        if ($num <= 0) return '0';
        return rtrim(rtrim(number_format($num, 3, '.', ''), '0'), '.') . '%';
    }
    $num = (int)preg_replace('/\D+/', '', $s);
    return $num > 0 ? (string)$num : '0';
}

function calculate_flexible_fee($amount, $feeSpec) {
    $amount = max(0, (int)$amount);
    $spec   = normalize_fee_spec($feeSpec);
    if ($spec === '0' || $amount <= 0) return 0;
    if (substr($spec, -1) === '%') {
        $pct = (float)rtrim($spec, '%');
        return max(0, (int)ceil($amount * ($pct / 100)));
    }
    return max(0, (int)$spec);
}

// ==========================================================
// 3. LOADER KONFIGURASI SISTEM, MULTI-METODE, KASIR QRIS & DIRECT PAY
// ==========================================================
function get_system_all_config() {
    $configFile = dirname(__DIR__, 2) . '/data_private/system_config.json';
    if (!file_exists($configFile)) return [];
    return json_decode(@file_get_contents($configFile), true) ?: [];
}

function get_topup_general_config() {
    $file = dirname(__DIR__, 2) . '/data_private/topup_config.json';
    $default = [
        'min_topup'          => 20000,
        'indopay_auto_claim' => true,
        'info_message'       => "• Pastikan transfer tepat hingga 3 digit terakhir agar mutasi terverifikasi otomatis.\n• Saldo akan otomatis bertambah ke dompet Anda dalam 1-5 menit.\n• Jika saldo belum masuk setelah 5 menit, gunakan tombol Hubungi Admin.",
        'admin_fee_tiers'    => [
            [ 'min' => 0,      'max' => 50000,     'fee' => 2000 ],
            [ 'min' => 50001,  'max' => 150000,    'fee' => 3000 ],
            [ 'min' => 150001, 'max' => 500000,    'fee' => 5000 ],
            [ 'min' => 500001, 'max' => 999999999, 'fee' => 0 ]
        ],
        'kasir_qris' => [
            'enabled'     => true,
            'title'       => 'QRIS Kasir Toko',
            'qris_static' => '',
            'fee'         => '0'
        ],
        'direct_pay' => [
            'enabled'         => true,
            'default_qris_id' => 'qris',
            'qris_fee'        => '0.6%',
            'bank_fee'        => '0'
        ]
    ];
    if (file_exists($file)) {
        $saved = json_decode(@file_get_contents($file), true);
        if (is_array($saved)) {
            $merged = array_merge($default, $saved);
            $merged['kasir_qris'] = array_merge($default['kasir_qris'], is_array($saved['kasir_qris'] ?? null) ? $saved['kasir_qris'] : []);
            $merged['direct_pay'] = array_merge($default['direct_pay'], is_array($saved['direct_pay'] ?? null) ? $saved['direct_pay'] : []);
            return $merged;
        }
    }
    return $default;
}

function save_topup_general_config($config) {
    $dir = dirname(__DIR__, 2) . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $file = $dir . '/topup_config.json';
    return @file_put_contents($file, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function calculate_topup_admin_fee($amount, $tiers = null) {
    if ($tiers === null) {
        $cfg   = get_topup_general_config();
        $tiers = $cfg['admin_fee_tiers'] ?? [];
    }
    $amount = (int)$amount;
    if (is_array($tiers)) {
        foreach ($tiers as $tier) {
            $min = (int)($tier['min'] ?? 0);
            $max = (int)($tier['max'] ?? 0);
            $fee = (int)($tier['fee'] ?? 0);
            if ($amount >= $min && ($max <= 0 || $amount <= max($max, 0))) {
                return max(0, $fee);
            }
        }
    }
    return 0;
}

function normalize_payment_method_item($key, $m) {
    $type = strtolower(trim((string)($m['type'] ?? '')));
    if (!in_array($type, ['qris', 'bank', 'ewallet'], true)) {
        if ($key === 'qris' || strpos($key, 'qris') === 0 || !empty($m['qris_static'])) {
            $type = 'qris';
        } elseif ($key === 'dana' || stripos((string)($m['title'] ?? ''), 'dana') !== false || stripos((string)($m['title'] ?? ''), 'ovo') !== false || stripos((string)($m['title'] ?? ''), 'gopay') !== false) {
            $type = 'ewallet';
        } else {
            $type = 'bank';
        }
    }
    return [
        'id'              => (string)($m['id'] ?? $key),
        'type'            => $type,
        'enabled'         => isset($m['enabled']) ? (bool)$m['enabled'] : true,
        'is_default_qris' => !empty($m['is_default_qris']),
        'title'           => trim((string)($m['title'] ?? strtoupper($key))),
        'qris_static'     => trim((string)($m['qris_static'] ?? '')),
        'nomor_rekening'  => trim((string)($m['nomor_rekening'] ?? '')),
        'atas_nama'       => trim((string)($m['atas_nama'] ?? '')),
        'desc'            => trim((string)($m['desc'] ?? '')),
        'fee'             => normalize_fee_spec($m['fee'] ?? '0')
    ];
}

function get_payment_methods_config() {
    $file = dirname(__DIR__, 2) . '/data_private/payment_methods.json';
    $default = [
        'qris' => [
            'id'              => 'qris',
            'type'            => 'qris',
            'enabled'         => true,
            'is_default_qris' => true,
            'title'           => 'QRIS (Otomatis)',
            'qris_static'     => '00020101021126590014ID.LINKAJA.WWW01189360091100223746650208123456780303UMI51440014ID.DANA.WWW0118936009153000000000021000000000000303UMI5204549953033605802ID5910dt17 Store6007Jakarta6304ABCD',
            'nomor_rekening'  => '',
            'atas_nama'       => '',
            'desc'            => 'Scan QRIS Dinamis Otomatis dengan DANA, GoPay, OVO, ShopeePay & Semua m-Banking',
            'fee'             => '0'
        ],
        'dana' => [
            'id'              => 'dana',
            'type'            => 'ewallet',
            'enabled'         => true,
            'is_default_qris' => false,
            'title'           => 'Transfer DANA',
            'qris_static'     => '',
            'nomor_rekening'  => '085156776974',
            'atas_nama'       => 'Doni Fiandi Kurniawan',
            'desc'            => 'Transfer ke Akun DANA Resmi',
            'fee'             => '0'
        ],
        'seabank' => [
            'id'              => 'seabank',
            'type'            => 'bank',
            'enabled'         => true,
            'is_default_qris' => false,
            'title'           => 'Transfer SeaBank',
            'qris_static'     => '',
            'nomor_rekening'  => '901217952726',
            'atas_nama'       => 'Doni Fiandi Kurniawan',
            'desc'            => 'Transfer Rekening SeaBank / BKE',
            'fee'             => '0'
        ]
    ];
    if (file_exists($file)) {
        $saved = json_decode(@file_get_contents($file), true);
        if (is_array($saved) && !empty($saved)) {
            $out = [];
            foreach ($saved as $k => $v) {
                if (!is_array($v)) continue;
                $cleanKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string)$k);
                if ($cleanKey === '') continue;
                $out[$cleanKey] = normalize_payment_method_item($cleanKey, $v);
            }
            if (!empty($out)) return $out;
        }
    }
    return $default;
}

function save_payment_methods_config($methods) {
    $dir = dirname(__DIR__, 2) . '/data_private';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $file = $dir . '/payment_methods.json';
    return @file_put_contents($file, json_encode($methods, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function get_indopay_config() {
    $cfg   = get_system_all_config();
    $saved = is_array($cfg['indopay_config'] ?? null) ? $cfg['indopay_config'] : [];
    $uid   = trim((string)($saved['uid'] ?? ''));
    $key   = trim((string)($saved['api_key'] ?? ''));
    return [
        'uid'     => $uid !== '' ? $uid : '253740562610697',
        'api_key' => $key !== '' ? $key : 'IPY-6BE4A903D862'
    ];
}

function call_indopay_api($queryParams, $timeout = 10, $logLabel = 'INDOPAY') {
    $url = 'https://indo-pay.my.id/api/cek_nominal.php?' . http_build_query($queryParams);
    $ch  = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; DompulShopGateway/2.0)',
        CURLOPT_HTTPHEADER     => ['Accept: application/json']
    ]);
    $raw      = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    $json = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($json) || $httpCode < 200 || $httpCode >= 300 || !empty($curlErr) || (isset($json['status']) && $json['status'] === false)) {
        topup_api_log("{$logLabel} ERROR (HTTP {$httpCode})", [
            'params'   => array_merge($queryParams, ['api_key' => '***']),
            'curl_err' => $curlErr ?: 'none',
            'response' => is_array($json) ? $json : substr((string)$raw, 0, 400)
        ]);
    }
    return [
        'ok'       => is_array($json) && $httpCode >= 200 && $httpCode < 300 && empty($curlErr),
        'httpCode' => $httpCode,
        'error'    => $curlErr,
        'raw'      => $raw,
        'json'     => $json
    ];
}

function get_telegram_bot_config() {
    $cfg = get_system_all_config();
    $saved = $cfg['telegram_config'] ?? [];
    $rawIds = trim((string)($saved['admin_user_ids'] ?? ''));
    $adminIds = array_values(array_unique(array_filter(array_map(function($v) {
        return preg_replace('/\D+/', '', trim((string)$v));
    }, explode(',', $rawIds)))));
    return [
        'bot_token'      => trim((string)($saved['bot_token'] ?? '')),
        'chat_id'        => trim((string)($saved['chat_id'] ?? '')),
        'topic_id'       => trim((string)($saved['topic_id'] ?? '')),
        'admin_user_ids' => $adminIds
    ];
}

function get_notif_delete_keyboard() {
    return ['inline_keyboard' => [[
        ['text' => '🗑️ Hapus Notifikasi', 'callback_data' => 'notif_del']
    ]]];
}

function call_telegram($method, $payload, $token) {
    if (empty($token)) return null;
    $url = "https://api.telegram.org/bot{$token}/{$method}";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT        => 12
    ]);
    $res      = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err      = curl_error($ch);
    curl_close($ch);

    $json = json_decode($res, true);

    if ((!$json || empty($json['ok'])) && isset($payload['parse_mode']) && $payload['parse_mode'] === 'HTML') {
        unset($payload['parse_mode']);
        if (isset($payload['text'])) {
            $payload['text'] = strip_tags(str_replace(['<b>', '</b>', '<code>', '</code>', '<i>', '</i>'], '', $payload['text']));
        }
        $ch2 = curl_init($url);
        curl_setopt_array($ch2, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 10
        ]);
        $res2 = curl_exec($ch2);
        curl_close($ch2);
        $json = json_decode($res2, true);
    }

    topup_api_log("TELEGRAM API [{$method}] (HTTP {$httpCode})", [
        'request'  => $payload,
        'response' => $json ?: $res,
        'curl_err' => $err ?: 'none'
    ]);
    return $json;
}

function load_topups_db() {
    global $privateDir;
    $f = $privateDir . '/db_topup.json';
    if (!file_exists($f)) return [];
    $d = json_decode(@file_get_contents($f), true);
    return is_array($d) ? $d : [];
}

function save_topups_db($data) {
    global $privateDir;
    $f = $privateDir . '/db_topup.json';
    return @file_put_contents($f, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function emvco_crc16($str) {
    $crc = 0xFFFF;
    $len = strlen($str);
    for ($c = 0; $c < $len; $c++) {
        $crc ^= (ord($str[$c]) << 8);
        for ($i = 0; $i < 8; $i++) {
            if ($crc & 0x8000) {
                $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
            } else {
                $crc = ($crc << 1) & 0xFFFF;
            }
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}

function convert_static_to_dynamic_qris($staticQrisString, $amount) {
    $amountStr = (string)((int)$amount);
    $qris = trim((string)$staticQrisString);
    if (empty($qris)) return '';

    if (($pos63 = strrpos($qris, '6304')) !== false) {
        $qris = substr($qris, 0, $pos63);
    }

    if (substr($qris, 0, 8) === '00020101') {
        $qris = '000201010212' . substr($qris, 12);
    } else {
        $qris = str_replace('010211', '010212', $qris);
    }

    $tag54Len = str_pad(strlen($amountStr), 2, '0', STR_PAD_LEFT);
    $tag54 = '54' . $tag54Len . $amountStr;

    if (strpos($qris, '5802ID') !== false) {
        $parts = explode('5802ID', $qris, 2);
        $before58 = $parts[0];
        $after58  = $parts[1];

        if (strpos($before58, '5303360') !== false) {
            $parts53 = explode('5303360', $before58, 2);
            $before58 = $parts53[0] . '5303360';
        }

        $qris = $before58 . $tag54 . '5802ID' . $after58;
    } else {
        $qris .= $tag54;
    }

    $payloadForCrc = $qris . '6304';
    $newCrc = emvco_crc16($payloadForCrc);
    return $payloadForCrc . $newCrc;
}

function getTopups() {
    return load_topups_db();
}

function saveTopups($data) {
    return save_topups_db($data);
}

// ==========================================================
// 4. EKSEKUTOR & CEK STATUS BAYAR LANGSUNG (DIRECT_PAY)
// ==========================================================
function get_internal_api_php_url() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $baseDir  = preg_replace('#/api/sysdatabase$#i', '', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'));
    return $protocol . $host . ($baseDir ? $baseDir : '') . '/api.php';
}

function resolve_user_api_key_for_direct_pay($userId, $username = '') {
    $userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
    if (!$userDir && !empty($username) && function_exists('resolve_user_dir_by_username')) {
        $userDir = resolve_user_dir_by_username($username);
    }
    if ($userDir && function_exists('read_user_from_dir')) {
        $uObj = read_user_from_dir($userDir);
        if ($uObj && !empty($uObj['api_key'])) {
            return trim((string)$uObj['api_key']);
        }
    }
    return '';
}

function call_internal_api_php($payload, $apiKey, $timeout = 45) {
    $apiUrl = get_internal_api_php_url();
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $apiUrl,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'X-API-KEY: ' . $apiKey,
            'X-Client-Secure: 1'
        ]
    ]);
    $rawResp = curl_exec($ch);
    $curlErr = curl_error($ch);
    curl_close($ch);
    $jsonResp = is_string($rawResp) ? json_decode($rawResp, true) : null;
    if (is_array($jsonResp) && !empty($jsonResp['_sec']) && !empty($jsonResp['_iv'])) {
        $secSecret = 'dt17_sec_vault_2026_9948291048123';
        $sid       = trim((string)($jsonResp['_sid'] ?? ''));
        $cipherBin = base64_decode((string)$jsonResp['_sec']);
        $ivBin     = base64_decode((string)$jsonResp['_iv']);
        $decStr    = false;
        if ($sid !== '') {
            $kSid   = hash('sha256', $secSecret . ':' . $sid, true);
            $decStr = @openssl_decrypt($cipherBin, 'AES-256-CBC', $kSid, OPENSSL_RAW_DATA, $ivBin);
        }
        if ($decStr === false) {
            $kMaster = hash('sha256', $secSecret, true);
            $decStr  = @openssl_decrypt($cipherBin, 'AES-256-CBC', $kMaster, OPENSSL_RAW_DATA, $ivBin);
        }
        if (is_string($decStr) && $decStr !== '') {
            $decoded = json_decode($decStr, true);
            if (is_array($decoded)) $jsonResp = $decoded;
        }
    }
    return ['json' => $jsonResp, 'raw' => $rawResp, 'err' => $curlErr];
}

function execute_direct_pay_after_paid($tData, $topupId, $processedBy = 'IndoPay Gateway') {
    $userId       = $tData['user_id'] ?? $tData['username'];
    $targetWallet = $tData['wallet'] ?? 'akrab';
    $creditSaldo  = (int)($tData['credit_amount'] ?? ((int)($tData['amount'] ?? 0) + (int)($tData['unique_code'] ?? 0)));
    $transferTot  = (int)($tData['unique_amount'] ?? $creditSaldo);
    $adminFee     = (int)($tData['admin_fee'] ?? 0);
    $metodeJudul  = $tData['method_title'] ?? strtoupper($tData['method'] ?? 'QRIS');
    $orderData    = is_array($tData['order_data'] ?? null) ? $tData['order_data'] : [];

    // 1. Kreditkan (Harga Produk + Kode Unik) ke dompet sesuai server produk.
    if (function_exists('ledger_topup') && $creditSaldo > 0) {
        ledger_topup($userId, $creditSaldo, [
            'refid'       => $topupId,
            'wallet'      => $targetWallet,
            'kode_produk' => 'DIRECT_PAY',
            'target'      => $orderData['target'] ?? $metodeJudul,
            'server'      => 'BAYAR LANGSUNG',
            'status'      => 'BERHASIL',
            'catatan'     => "Dana Bayar Langsung masuk untuk eksekusi " . ($orderData['kode_produk'] ?? 'PRODUK') . " (Transfer: Rp " . number_format($transferTot, 0, ',', '.') . ", Admin: Rp " . number_format($adminFee, 0, ',', '.') . ", Masuk Dompet: Rp " . number_format($creditSaldo, 0, ',', '.') . ")",
            'admin'       => $processedBy
        ]);
    }

    $userApiKey = resolve_user_api_key_for_direct_pay($userId, $tData['username'] ?? '');
    $orderRefId = 'PAY_' . preg_replace('/[^A-Za-z0-9_\-]/', '', (string)$topupId);
    $ordApi     = strtolower(trim((string)($orderData['api'] ?? 'api1')));
    $orderRes   = [
        'executed'      => false,
        'order_refid'   => $orderRefId,
        'order_api'     => $ordApi,
        'order_status'  => 'GAGAL',
        'order_sn'      => '-',
        'order_message' => 'Pembayaran lunas, namun order otomatis gagal dieksekusi. Dana (Harga + Kode Unik) otomatis masuk ke dompet ' . strtoupper($targetWallet) . '.'
    ];

    if (!empty($userApiKey) && !empty($orderData)) {
        $ordAction = strtolower(trim((string)($orderData['action'] ?? 'order')));
        $gwPayload = [
            'action'  => $ordAction,
            'api'     => $ordApi,
            'api_key' => $userApiKey,
            'refid'   => $orderRefId
        ];
        if ($ordAction === 'bayar') {
            $gwPayload['payment_token'] = (string)($orderData['payment_token'] ?? '');
        } else {
            $gwPayload['kode_produk'] = (string)($orderData['kode_produk'] ?? '');
            $gwPayload['target']      = (string)($orderData['target'] ?? '');
            if (!empty($orderData['qty']) && (int)$orderData['qty'] > 0) {
                $gwPayload['qty'] = (int)$orderData['qty'];
            }
        }

        $call = call_internal_api_php($gwPayload, $userApiKey, 45);
        $jsonResp = $call['json'];
        if (is_array($jsonResp)) {
            $st = strtoupper(trim((string)($jsonResp['trx_status'] ?? ($jsonResp['data']['status_trx'] ?? (!empty($jsonResp['status']) ? 'PENDING' : 'GAGAL')))));
            if ($st === 'SUKSES') $st = 'BERHASIL';
            if ($st === 'PROSES') $st = 'PENDING';
            $sn  = (string)($jsonResp['data']['sn'] ?? ($jsonResp['sn'] ?? '-'));
            $msg = (string)($jsonResp['message'] ?? 'Transaksi diproses');
            if ($st === 'GAGAL') {
                $msg .= ' — Dana (Harga + Kode Unik) otomatis masuk ke dompet ' . strtoupper($targetWallet) . '.';
            } elseif ($st === 'PENDING') {
                $msg = 'Pembayaran Lunas · Produk sedang diproses provider (' . $msg . ')';
            }
            $orderRes = [
                'executed'      => true,
                'order_refid'   => (string)($jsonResp['data']['ref_id'] ?? $orderRefId),
                'order_api'     => $ordApi,
                'order_status'  => $st,
                'order_sn'      => $sn,
                'order_message' => $msg
            ];
        } else {
            topup_api_log("DIRECT_PAY EXEC ERROR [{$topupId}]", ['err' => $call['err'], 'raw' => substr((string)$call['raw'], 0, 300)]);
        }
    }

    // Simpan status riwayat TP-PAY-... MENGIKUTI status asli produk
    if (function_exists('save_user_transaction')) {
        $snFinal = (!empty($orderRes['order_sn']) && $orderRes['order_sn'] !== '-')
            ? $orderRes['order_sn']
            : ('Pembayaran Lunas (' . $processedBy . ') · Produk: ' . $orderRes['order_status']);
        save_user_transaction($userId, [
            'refid_h2h'       => $topupId,
            'refid_pusat'     => $orderRes['order_refid'],
            'harga'           => $transferTot,
            'admin_fee'       => $adminFee,
            'total_transfer'  => $transferTot,
            'wallet_used'     => $targetWallet,
            'status'          => $orderRes['order_status'],
            'sn'              => $snFinal,
            'message'         => $orderRes['order_message'],
            'status_override' => true,
            'updated_at'      => date('Y-m-d H:i:s')
        ]);
    }

    return $orderRes;
}

function sync_direct_pay_order_status($tData, $topupId) {
    $userId       = $tData['user_id'] ?? $tData['username'];
    $targetWallet = $tData['wallet'] ?? 'akrab';
    $curRes       = is_array($tData['order_result'] ?? null) ? $tData['order_result'] : [];
    $orderRefId   = trim((string)($curRes['order_refid'] ?? ('PAY_' . preg_replace('/[^A-Za-z0-9_\-]/', '', (string)$topupId))));
    $ordApi       = strtolower(trim((string)($curRes['order_api'] ?? ($tData['order_data']['api'] ?? 'api1'))));
    $userApiKey   = resolve_user_api_key_for_direct_pay($userId, $tData['username'] ?? '');

    if (empty($userApiKey) || empty($orderRefId)) {
        return $curRes;
    }

    $call = call_internal_api_php([
        'action'  => 'status',
        'api'     => $ordApi,
        'refid'   => $orderRefId,
        'api_key' => $userApiKey
    ], $userApiKey, 20);

    $j = $call['json'];
    if (!is_array($j)) return $curRes;

    $st = strtoupper(trim((string)($j['data']['status_trx'] ?? ($j['trx_status'] ?? ''))));
    if ($st === 'SUKSES') $st = 'BERHASIL';
    if ($st === 'PROSES') $st = 'PENDING';
    if ($st === '') return $curRes;

    $sn  = (string)($j['data']['sn'] ?? ($j['sn'] ?? ($curRes['order_sn'] ?? '-')));
    $msg = (string)($j['message'] ?? ($curRes['order_message'] ?? 'Status diperbarui'));
    if ($st === 'GAGAL') {
        $msg .= ' — Dana (Harga + Kode Unik) otomatis direfund ke dompet ' . strtoupper($targetWallet) . '.';
    }

    $updated = array_merge($curRes, [
        'order_refid'   => $orderRefId,
        'order_api'     => $ordApi,
        'order_status'  => $st,
        'order_sn'      => $sn,
        'order_message' => $msg
    ]);

    if (function_exists('save_user_transaction')) {
        save_user_transaction($userId, [
            'refid_h2h'       => $topupId,
            'refid_pusat'     => $orderRefId,
            'wallet_used'     => $targetWallet,
            'status'          => $st,
            'sn'              => ($sn && $sn !== '-') ? $sn : ('Pembayaran Lunas · Produk: ' . $st),
            'message'         => $msg,
            'status_override' => true,
            'updated_at'      => date('Y-m-d H:i:s')
        ]);
    }

    return $updated;
}

// ==========================================================
// 5. NOTIFIKASI TELEGRAM
// ==========================================================
function sendTelegramTopupNotification($topupId, $username, $finalTransfer, $creditAmount, $adminFee, $metodeJudul, $walletLabel = 'Saldo XL Akrab', $trxType = 'TOPUP', $extraRekening = '', $extraAtasNama = '', $extraNote = '') {
    $tCfg = get_telegram_bot_config();
    if (empty($tCfg['bot_token']) || empty($tCfg['chat_id'])) return null;

    $usernameSafe    = htmlspecialchars((string)$username, ENT_QUOTES, 'UTF-8');
    $metodeJudulSafe = htmlspecialchars((string)$metodeJudul, ENT_QUOTES, 'UTF-8');
    $walletLabelSafe = htmlspecialchars((string)$walletLabel, ENT_QUOTES, 'UTF-8');
    $topupIdSafe     = htmlspecialchars((string)$topupId, ENT_QUOTES, 'UTF-8');
    $noteInfo        = !empty($extraNote) ? "📝 <b>Info:</b> " . htmlspecialchars((string)$extraNote, ENT_QUOTES, 'UTF-8') . "\n" : '';

    $rekeningInfo = '';
    if (!empty($extraRekening)) {
        $rekeningInfo = "🏦 <b>Rekening Tujuan:</b> <code>" . htmlspecialchars((string)$extraRekening, ENT_QUOTES, 'UTF-8') . "</code>" . (!empty($extraAtasNama) ? " (a.n " . htmlspecialchars((string)$extraAtasNama, ENT_QUOTES, 'UTF-8') . ")" : "") . "\n";
    }

    $delRow = [['text' => '🗑️ Hapus Notifikasi', 'callback_data' => 'notif_del']];
    $keyboard = ['inline_keyboard' => [$delRow]];

    if ($trxType === 'AKTIVASI_RESELLER_AUTO') {
        $keySafe = htmlspecialchars((string)$extraNote, ENT_QUOTES, 'UTF-8');
        $text = "✅ <b>AKTIVASI RESELLER OTOMATIS (GRATIS)</b>\n\n"
              . "👤 <b>Username:</b> {$usernameSafe}\n"
              . "🏷️ <b>Tingkat Akun:</b> RESELLER (Aktif Otomatis)\n"
              . "🔑 <b>API Key:</b> <code>{$keySafe}</code>\n"
              . "🆔 <b>ID Tiket:</b> <code>{$topupIdSafe}</code>";
        $keyboard = ['inline_keyboard' => [$delRow]];

    } elseif ($trxType === 'UPGRADE_BOT') {
        $text = "🔔 <b>REQUEST UPGRADE BOT TELEGRAM MANDIRI</b>\n\n"
              . "👤 <b>User:</b> {$usernameSafe}\n"
              . "💰 <b>Biaya:</b> Rp " . number_format($finalTransfer, 0, ',', '.') . "\n"
              . "💳 <b>Metode:</b> {$metodeJudulSafe}\n"
              . $rekeningInfo
              . "🆔 <b>ID Tiket:</b> <code>{$topupIdSafe}</code>";
        $keyboard = ['inline_keyboard' => [
            [['text' => '✅ Buka Bot Tele', 'callback_data' => "topup_accept_{$topupId}"], ['text' => '❌ Tolak', 'callback_data' => "topup_reject_{$topupId}"]],
            $delRow
        ]];

    } elseif ($trxType === 'AKTIVASI_AKUN') {
        $text = "🔔 <b>PERMINTAAN AKTIVASI SELLER VIP</b>\n\n"
              . "👤 <b>Username:</b> {$usernameSafe}\n"
              . "💰 <b>Total Transfer:</b> Rp " . number_format($finalTransfer, 0, ',', '.') . "\n"
              . "💳 <b>Metode:</b> {$metodeJudulSafe}\n"
              . $rekeningInfo
              . "🆔 <b>ID Tiket:</b> <code>{$topupIdSafe}</code>";
        $keyboard = ['inline_keyboard' => [
            [['text' => '⭐ Terima sbg SELLER (VIP)', 'callback_data' => "topup_acts_seller_{$topupId}"], ['text' => '🏷 Terima sbg RESELLER', 'callback_data' => "topup_acts_reseller_{$topupId}"]],
            [['text' => '❌ Tolak Permintaan', 'callback_data' => "topup_reject_{$topupId}"]],
            $delRow
        ]];

    } elseif ($trxType === 'ISI_UANG') {
        $text = "🏪 <b>ISI UANG / QRIS KASIR TOKO</b>\n\n"
              . "👤 <b>Mitra:</b> {$usernameSafe}\n"
              . "💼 <b>Target Dompet:</b> {$walletLabelSafe}\n"
              . "💰 <b>Total Bayar QRIS:</b> Rp " . number_format($finalTransfer, 0, ',', '.') . "\n"
              . "💵 <b>Saldo Masuk PPOB:</b> Rp " . number_format($creditAmount, 0, ',', '.') . "\n"
              . ($adminFee > 0 ? "🏷️ <b>Biaya Admin:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n" : "")
              . $noteInfo
              . "💳 <b>Metode:</b> {$metodeJudulSafe}\n"
              . "🆔 <b>ID Tiket:</b> <code>{$topupIdSafe}</code>";
        $keyboard = ['inline_keyboard' => [
            [['text' => '✅ Terima', 'callback_data' => "topup_accept_{$topupId}"], ['text' => '❌ Tolak', 'callback_data' => "topup_reject_{$topupId}"]],
            $delRow
        ]];

    } elseif ($trxType === 'DIRECT_PAY') {
        $text = "⚡ <b>BAYAR LANGSUNG PRODUK</b>\n\n"
              . "👤 <b>User:</b> {$usernameSafe}\n"
              . $noteInfo
              . "💰 <b>Total Transfer:</b> Rp " . number_format($finalTransfer, 0, ',', '.') . "\n"
              . ($adminFee > 0 ? "🏷️ <b>Biaya Admin:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n" : "")
              . "💳 <b>Metode:</b> {$metodeJudulSafe}\n"
              . $rekeningInfo
              . "🆔 <b>ID Tiket:</b> <code>{$topupIdSafe}</code>\n\n"
              . "<i>Otomatis eksekusi produk saat mutasi masuk (IndoPay) atau klik Terima:</i>";
        $keyboard = ['inline_keyboard' => [
            [['text' => '✅ Terima & Eksekusi', 'callback_data' => "topup_accept_{$topupId}"], ['text' => '❌ Tolak', 'callback_data' => "topup_reject_{$topupId}"]],
            $delRow
        ]];

    } else {
        $text = "🔔 <b>REQUEST TOPUP SALDO BARU</b>\n\n"
              . "👤 <b>User:</b> {$usernameSafe}\n"
              . "💼 <b>Target Dompet:</b> {$walletLabelSafe}\n"
              . "💰 <b>Total Transfer:</b> Rp " . number_format($finalTransfer, 0, ',', '.') . "\n"
              . "💵 <b>Saldo Masuk:</b> Rp " . number_format($creditAmount, 0, ',', '.') . "\n"
              . ($adminFee > 0 ? "🏷️ <b>Biaya Admin:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n" : "")
              . "💳 <b>Metode:</b> {$metodeJudulSafe}\n"
              . $rekeningInfo
              . "🆔 <b>ID Topup:</b> <code>{$topupIdSafe}</code>";
        $keyboard = ['inline_keyboard' => [
            [['text' => '✅ Terima', 'callback_data' => "topup_accept_{$topupId}"], ['text' => '❌ Tolak', 'callback_data' => "topup_reject_{$topupId}"]],
            $delRow
        ]];
    }

    $payload = [
        'chat_id'                  => $tCfg['chat_id'],
        'parse_mode'               => 'HTML',
        'text'                     => $text,
        'reply_markup'             => $keyboard,
        'disable_web_page_preview' => true
    ];
    if (!empty($tCfg['topic_id'])) {
        $payload['message_thread_id'] = (int)$tCfg['topic_id'];
    }
    $resJson = call_telegram('sendMessage', $payload, $tCfg['bot_token']);
    return $resJson['result']['message_id'] ?? null;
}

function updateTelegramTopupNotifStatus($tData, $title, $extraLines = '') {
    if (empty($tData['tele_msg_id'])) return;
    $tCfg = get_telegram_bot_config();
    if (empty($tCfg['bot_token']) || empty($tCfg['chat_id'])) return;

    $topupIdSafe  = htmlspecialchars((string)($tData['id'] ?? '-'), ENT_QUOTES, 'UTF-8');
    $usernameSafe = htmlspecialchars((string)($tData['username'] ?? '-'), ENT_QUOTES, 'UTF-8');
    $amountFmt    = 'Rp ' . number_format((int)($tData['unique_amount'] ?? ($tData['amount'] ?? 0)), 0, ',', '.');
    $text         = "{$title}\n\n"
                  . "👤 <b>User:</b> {$usernameSafe}\n"
                  . "💰 <b>Nominal:</b> {$amountFmt}\n"
                  . "🆔 <b>ID Tiket:</b> <code>{$topupIdSafe}</code>\n"
                  . $extraLines
                  . "🕒 <b>Waktu:</b> " . date('d M Y H:i:s');

    call_telegram('editMessageText', [
        'chat_id'      => $tCfg['chat_id'],
        'message_id'   => (int)$tData['tele_msg_id'],
        'parse_mode'   => 'HTML',
        'text'         => $text,
        'reply_markup' => get_notif_delete_keyboard()
    ], $tCfg['bot_token']);
}

function check_admin_access_topup($sessionToken) {
    if (empty($sessionToken)) return false;
    if (function_exists('check_admin_access')) {
        return check_admin_access($sessionToken);
    }
    $users = get_users_data();
    foreach ($users as $u) {
        $adm = $u['admin_session_token'] ?? '';
        $usr = $u['session_token'] ?? '';
        if ((($adm && $adm === $sessionToken) || ($usr && $usr === $sessionToken)) && ($u['role'] ?? '') === 'admin') {
            return true;
        }
    }
    return false;
}

function sendTopupResponse($data, $code = 200) {
    if (function_exists('dt17_respond')) {
        dt17_respond($data, $code);
    } else {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ==========================================================
// 6. PARSER INCOMING REQUEST & TELEGRAM CALLBACK
// ==========================================================
$inputRaw = file_get_contents('php://input');
$update   = json_decode($inputRaw, true);

if (isset($update['callback_query'])) {
    $cb       = $update['callback_query'];
    $cbId     = (string)($cb['id'] ?? '');
    $msg      = $cb['message'] ?? [];
    $chatId   = (string)($msg['chat']['id'] ?? '');
    $msgId    = $msg['message_id'] ?? null;
    $cbData   = (string)($cb['data'] ?? '');
    $fromId   = (string)($cb['from']['id'] ?? '');
    $fromUser = $cb['from']['username'] ?? $cb['from']['first_name'] ?? 'Admin';

    $tCfg     = get_telegram_bot_config();
    $botToken = $tCfg['bot_token'];

    if (!empty($tCfg['admin_user_ids'])) {
        if (!in_array($fromId, $tCfg['admin_user_ids'], true)) {
            call_telegram('answerCallbackQuery', ['callback_query_id' => $cbId, 'text' => '⛔ Akses ditolak: Bukan Admin.', 'show_alert' => true], $botToken);
            exit;
        }
    } elseif (!empty($tCfg['chat_id']) && $chatId !== $tCfg['chat_id']) {
        exit;
    }

    if ($cbData === 'notif_del') {
        call_telegram('answerCallbackQuery', ['callback_query_id' => $cbId, 'text' => '🗑️ Notifikasi dihapus', 'show_alert' => false], $botToken);
        if ($msgId) call_telegram('deleteMessage', ['chat_id' => $chatId, 'message_id' => (int)$msgId], $botToken);
        exit;
    }

    call_telegram('answerCallbackQuery', ['callback_query_id' => $cbId, 'text' => 'Sedang mengeksekusi...', 'show_alert' => false], $botToken);

    if (strpos($cbData, 'topup_') === 0) {
        $topupId    = '';
        $chosenRole = '';
        $actType    = '';

        if (strpos($cbData, 'topup_acts_seller_') === 0) {
            $actType = 'accept'; $chosenRole = 'seller'; $topupId = trim(substr($cbData, strlen('topup_acts_seller_')));
        } elseif (strpos($cbData, 'topup_acts_reseller_') === 0) {
            $actType = 'accept'; $chosenRole = 'reseller'; $topupId = trim(substr($cbData, strlen('topup_acts_reseller_')));
        } else {
            $parts = explode('_', $cbData, 3);
            $actType = strtolower($parts[1] ?? '');
            $topupId = trim($parts[2] ?? '');
        }

        $topups = load_topups_db();
        $targetKey = null;
        foreach ($topups as $k => $v) {
            $curId = trim($v['id'] ?? (string)$k);
            if ($curId === $topupId || strtolower($curId) === strtolower($topupId)) { $targetKey = $k; break; }
        }
        if ($targetKey === null) exit;

        $curStatus = strtoupper(trim($topups[$targetKey]['status'] ?? ''));
        if ($curStatus !== 'PENDING') {
            call_telegram('editMessageReplyMarkup', ['chat_id' => $chatId, 'message_id' => $msgId, 'reply_markup' => get_notif_delete_keyboard()], $botToken);
            exit;
        }

        $tData         = $topups[$targetKey];
        $trxType       = strtoupper(trim((string)($tData['type'] ?? 'TOPUP')));
        $userId        = $tData['user_id'] ?? $tData['username'];
        $creditSaldo   = (int)($tData['credit_amount'] ?? ($tData['amount'] ?? ($tData['unique_amount'] ?? 0)));
        $transferTotal = (int)($tData['unique_amount'] ?? $creditSaldo);
        $adminFee      = (int)($tData['admin_fee'] ?? 0);
        $metode        = strtoupper($tData['method_title'] ?? $tData['method'] ?? 'TRANSFER');
        $targetWallet  = $tData['wallet'] ?? 'akrab';
        $waktu         = date('d M Y H:i:s');

        if ($actType === 'accept') {
            $topups[$targetKey]['status']       = 'BERHASIL';
            $topups[$targetKey]['processed_by'] = $fromUser;
            $topups[$targetKey]['processed_at'] = date('Y-m-d H:i:s');
            if ($chosenRole) $topups[$targetKey]['assigned_role'] = $chosenRole;
            save_topups_db($topups);

            if ($trxType === 'DIRECT_PAY') {
                $ordRes = execute_direct_pay_after_paid($tData, $topupId, '@' . $fromUser);
                $topups[$targetKey]['order_result'] = $ordRes;
                save_topups_db($topups);
                call_telegram('editMessageText', [
                    'chat_id'      => $chatId,
                    'message_id'   => $msgId,
                    'parse_mode'   => 'HTML',
                    'text'         => "✅ <b>BAYAR LANGSUNG DITERIMA & DIEKSEKUSI</b>\n\n"
                                   . "👤 <b>User:</b> {$tData['username']}\n"
                                   . "💰 <b>Transfer:</b> Rp " . number_format($transferTotal, 0, ',', '.') . "\n"
                                   . "📦 <b>Status Order:</b> {$ordRes['order_status']}\n"
                                   . "🔑 <b>SN:</b> <code>" . htmlspecialchars($ordRes['order_sn'], ENT_QUOTES, 'UTF-8') . "</code>\n"
                                   . "👮 <b>Admin:</b> @{$fromUser}\n🕒 {$waktu}",
                    'reply_markup' => get_notif_delete_keyboard()
                ], $botToken);

            } elseif ($trxType === 'UPGRADE_BOT') {
                $userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
                if (!$userDir && function_exists('resolve_user_dir_by_username')) $userDir = resolve_user_dir_by_username($tData['username']);
                if ($userDir && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
                    $u = read_user_from_dir($userDir);
                    if ($u) { $u['telebot_unlocked'] = true; write_user_to_dir($userDir, $u); }
                }
                call_telegram('editMessageText', [
                    'chat_id' => $chatId, 'message_id' => $msgId, 'parse_mode' => 'HTML',
                    'text' => "✅ <b>UPGRADE BOT DITERIMA</b>\n👤 {$tData['username']}\n👮 @{$fromUser} · {$waktu}",
                    'reply_markup' => get_notif_delete_keyboard()
                ], $botToken);

            } elseif ($trxType === 'AKTIVASI_AKUN' || $trxType === 'AKTIVASI_RESELLER') {
                $targetRole = $chosenRole ?: ($trxType === 'AKTIVASI_RESELLER' ? 'reseller' : 'seller');
                $isSeller   = ($targetRole === 'seller');
                $userDir    = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
                if (!$userDir && function_exists('resolve_user_dir_by_username')) $userDir = resolve_user_dir_by_username($tData['username']);
                $issuedKey  = '';
                if ($userDir && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
                    $u = read_user_from_dir($userDir);
                    if ($u) {
                        $u['role'] = $targetRole; $u['verified'] = true; $u['status'] = 'active';
                        $u['telebot_unlocked'] = $isSeller ? true : !empty($u['telebot_unlocked']);
                        $u['markup_api1'] = $isSeller ? 0 : 2000;
                        $u['markup_api2'] = $isSeller ? 0 : 1500;
                        $u['markup_api4'] = $isSeller ? 150 : 250;
                        if (empty($u['api_key'])) $u['api_key'] = 'dt17_' . bin2hex(random_bytes(16));
                        $issuedKey = $u['api_key'];
                        write_user_to_dir($userDir, $u);
                        if (function_exists('get_index_dir')) @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($issuedKey)) . '.json', basename($userDir));
                    }
                }
                call_telegram('editMessageText', [
                    'chat_id' => $chatId, 'message_id' => $msgId, 'parse_mode' => 'HTML',
                    'text' => "✅ <b>AKTIVASI AKUN DISETUJUI (" . strtoupper($targetRole) . ")</b>\n👤 {$tData['username']}\n🔑 <code>{$issuedKey}</code>\n👮 @{$fromUser} · {$waktu}",
                    'reply_markup' => get_notif_delete_keyboard()
                ], $botToken);

            } else {
                $isIsiUang = ($trxType === 'ISI_UANG');
                if (function_exists('ledger_topup')) {
                    ledger_topup($userId, $creditSaldo, [
                        'refid' => $topupId, 'wallet' => $targetWallet, 'kode_produk' => 'SALDO',
                        'target' => $isIsiUang ? 'QRIS KASIR' : $metode, 'server' => 'TOPUP SALDO', 'status' => 'BERHASIL',
                        'catatan' => "Disetujui Admin @{$fromUser} via Telegram", 'admin' => $fromUser
                    ]);
                }
                if (function_exists('save_user_transaction')) {
                    save_user_transaction($userId, [
                        'user_id' => $userId, 'username' => $tData['username'], 'refid_h2h' => $topupId,
                        'server_code' => 'TOPUP SALDO', 'wallet_used' => $targetWallet, 'kode_produk' => 'SALDO',
                        'harga' => $creditSaldo, 'admin_fee' => $adminFee, 'total_transfer' => $transferTotal,
                        'status' => 'BERHASIL', 'sn' => "Disetujui Admin (@{$fromUser})", 'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
                    ]);
                }

                        if (function_exists('dt17_send_fcm_payment')) {
                            dt17_send_fcm_payment($tData['username'], $transferTotal, $topupId, $isIsiUang ? 'Pembayaran QRIS Toko Masuk' : 'Topup Saldo Masuk');
                        }
                call_telegram('editMessageText', [
                    'chat_id' => $chatId, 'message_id' => $msgId, 'parse_mode' => 'HTML',
                    'text' => "✅ <b>" . ($isIsiUang ? 'ISI UANG QRIS KASIR' : 'TOPUP SALDO') . " DITERIMA</b>\n👤 {$tData['username']}\n💵 Masuk: Rp " . number_format($creditSaldo, 0, ',', '.') . "\n👮 @{$fromUser} · {$waktu}",
                    'reply_markup' => get_notif_delete_keyboard()
                ], $botToken);
            }
        } else {
            $topups[$targetKey]['status'] = 'GAGAL';
            $topups[$targetKey]['processed_by'] = $fromUser;
            $topups[$targetKey]['processed_at'] = date('Y-m-d H:i:s');
            save_topups_db($topups);
            if (function_exists('save_user_transaction')) {
                save_user_transaction($userId, [
                    'refid_h2h' => $topupId, 'wallet_used' => $targetWallet, 'status' => 'GAGAL',
                    'sn' => "Ditolak Admin (@{$fromUser})", 'message' => 'Permintaan ditolak oleh admin', 'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
                ]);
            }
            call_telegram('editMessageText', [
                'chat_id' => $chatId, 'message_id' => $msgId, 'parse_mode' => 'HTML',
                'text' => "❌ <b>PERMINTAAN DITOLAK</b>\n👤 {$tData['username']}\n🆔 <code>{$topupId}</code>\n👮 @{$fromUser} · {$waktu}",
                'reply_markup' => get_notif_delete_keyboard()
            ], $botToken);
        }
    }
    exit;
}

$post = is_array($update) ? $update : $_POST;
$post = array_merge($_GET, $post);

if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($post);
}

$action = strtolower(trim((string)($post['action'] ?? ($_GET['action'] ?? ''))));

if (empty($action)) {
    sendTopupResponse(['status' => false, 'message' => 'Action tidak ditentukan.'], 400);
}

// ==========================================================
// 7. GET & SAVE METODE PEMBAYARAN + KONFIGURASI TOPUP / KASIR / DIRECT PAY
// ==========================================================
if ($action === 'get_payment_methods' || $action === 'get_topup_settings') {
    $methods  = get_payment_methods_config();
    $topupCfg = get_topup_general_config();
    sendTopupResponse([
        'status' => true,
        'data'   => $methods,
        'config' => $topupCfg
    ]);
}

if ($action === 'save_payment_methods') {
    $sessionToken = $post['session_token'] ?? '';
    if (!check_admin_access_topup($sessionToken)) {
        sendTopupResponse(['status' => false, 'message' => 'Akses ditolak: Khusus Admin!'], 403);
    }
    $methodsIn = $post['methods'] ?? [];
    if (!is_array($methodsIn) || empty($methodsIn)) {
        sendTopupResponse(['status' => false, 'message' => 'Minimal harus ada 1 metode pembayaran!']);
    }
    $clean = [];
    $defaultQrisId = '';
    foreach ($methodsIn as $k => $v) {
        if (!is_array($v)) continue;
        $rawId = trim((string)($v['id'] ?? (is_string($k) ? $k : ('m_' . ($k + 1)))));
        $cleanKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $rawId);
        if ($cleanKey === '') $cleanKey = 'm_' . time() . '_' . rand(10, 99);
        $item = normalize_payment_method_item($cleanKey, $v);
        if ($item['type'] === 'qris' && !empty($item['is_default_qris']) && $defaultQrisId === '') {
            $defaultQrisId = $cleanKey;
        }
        $clean[$cleanKey] = $item;
    }
    if (empty($clean)) {
        sendTopupResponse(['status' => false, 'message' => 'Format metode pembayaran tidak valid!']);
    }
    save_payment_methods_config($clean);
    if ($defaultQrisId !== '') {
        $cfg = get_topup_general_config();
        $cfg['direct_pay']['default_qris_id'] = $defaultQrisId;
        save_topup_general_config($cfg);
    }
    sendTopupResponse([
        'status'  => true,
        'message' => 'Daftar metode pembayaran (QRIS & Bank) berhasil disimpan!',
        'data'    => $clean
    ]);
}

if ($action === 'get_topup_config') {
    $sessionToken = $post['session_token'] ?? $_GET['session_token'] ?? '';
    if (!check_admin_access_topup($sessionToken)) {
        sendTopupResponse(['status' => false, 'message' => 'Akses ditolak: Khusus Admin!'], 403);
    }
    sendTopupResponse(['status' => true, 'data' => get_topup_general_config()]);
}

if ($action === 'save_topup_config') {
    $sessionToken = $post['session_token'] ?? '';
    if (!check_admin_access_topup($sessionToken)) {
        sendTopupResponse(['status' => false, 'message' => 'Akses ditolak: Khusus Admin!'], 403);
    }

    $cur        = get_topup_general_config();
    $minTopup   = max(1000, (int)($post['min_topup'] ?? $cur['min_topup'] ?? 20000));
    $autoClaim  = isset($post['indopay_auto_claim']) ? (bool)$post['indopay_auto_claim'] : (bool)($cur['indopay_auto_claim'] ?? true);
    $infoMsg    = isset($post['info_message']) ? (string)$post['info_message'] : (string)($cur['info_message'] ?? '');
    $tiersInput = $post['admin_fee_tiers'] ?? ($cur['admin_fee_tiers'] ?? []);

    $cleanTiers = [];
    if (is_array($tiersInput)) {
        foreach ($tiersInput as $t) {
            if (!is_array($t)) continue;
            $cleanTiers[] = [
                'min' => max(0, (int)($t['min'] ?? 0)),
                'max' => (int)($t['max'] ?? 0),
                'fee' => max(0, (int)($t['fee'] ?? 0))
            ];
        }
    }

    $kasirIn = is_array($post['kasir_qris'] ?? null) ? $post['kasir_qris'] : ($cur['kasir_qris'] ?? []);
    $kasirClean = [
        'enabled'     => isset($kasirIn['enabled']) ? (bool)$kasirIn['enabled'] : true,
        'title'       => trim((string)($kasirIn['title'] ?? 'QRIS Kasir Toko')),
        'qris_static' => trim((string)($kasirIn['qris_static'] ?? '')),
        'fee'         => normalize_fee_spec($kasirIn['fee'] ?? '0')
    ];

    $dpIn = is_array($post['direct_pay'] ?? null) ? $post['direct_pay'] : ($cur['direct_pay'] ?? []);
    $dpClean = [
        'enabled'         => isset($dpIn['enabled']) ? (bool)$dpIn['enabled'] : true,
        'default_qris_id' => trim((string)($dpIn['default_qris_id'] ?? '')),
        'qris_fee'        => normalize_fee_spec($dpIn['qris_fee'] ?? '0'),
        'bank_fee'        => normalize_fee_spec($dpIn['bank_fee'] ?? '0')
    ];

    $newConfig = [
        'min_topup'          => $minTopup,
        'indopay_auto_claim' => $autoClaim,
        'info_message'       => $infoMsg,
        'admin_fee_tiers'    => $cleanTiers,
        'kasir_qris'         => $kasirClean,
        'direct_pay'         => $dpClean
    ];

    save_topup_general_config($newConfig);
    sendTopupResponse([
        'status'  => true,
        'message' => 'Pengaturan Topup, QRIS Kasir & Bayar Langsung berhasil disimpan!',
        'data'    => $newConfig
    ]);
}

// ==========================================================
// 8. REQUEST TIKET (TOPUP / ISI_UANG / DIRECT_PAY / UPGRADE_BOT / AKTIVASI)
// ==========================================================
if ($action === 'request' || $action === 'create_ticket') {
    $sessionToken = trim($post['session_token'] ?? '');
    $usernameReq  = trim($post['username'] ?? '');
    $users        = get_users_data();
    $currentUser  = null;

    if (!empty($sessionToken)) {
        foreach ($users as $u) {
            if (($u['session_token'] ?? '') === $sessionToken) { $currentUser = $u; break; }
        }
    }
    if (!$currentUser && !empty($usernameReq)) {
        foreach ($users as $u) {
            if (($u['username'] ?? '') === $usernameReq) { $currentUser = $u; break; }
        }
    }
    if (!$currentUser) {
        sendTopupResponse(['status' => false, 'message' => 'Sesi login tidak valid atau telah berakhir!']);
    }

    $rawType = strtoupper(trim((string)($post['type'] ?? $post['tipe'] ?? 'TOPUP')));
    if ($rawType === 'ACTIVATION_RESELLER' || $rawType === 'AKTIVASI_RESELLER' || $rawType === 'RESELLER') {
        $trxType = 'AKTIVASI_RESELLER';
    } elseif ($rawType === 'UPGRADE_BOT' || $rawType === 'BOT') {
        $trxType = 'UPGRADE_BOT';
    } elseif ($rawType === 'AKTIVASI_AKUN' || $rawType === 'ACTIVATION_SELLER' || $rawType === 'SELLER') {
        $trxType = 'AKTIVASI_AKUN';
    } elseif ($rawType === 'ISI_UANG' || $rawType === 'QRIS_KASIR' || $rawType === 'MERCHANT_QRIS') {
        $trxType = 'ISI_UANG';
    } elseif ($rawType === 'DIRECT_PAY' || $rawType === 'BAYAR_LANGSUNG') {
        $trxType = 'DIRECT_PAY';
    } else {
        $trxType = 'TOPUP';
    }

    // AKTIVASI RESELLER GRATIS OTOMATIS
    if ($trxType === 'AKTIVASI_RESELLER') {
        $topupId = 'TP-RES-' . time() . rand(10, 99);
        $userId  = $currentUser['id'] ?? $currentUser['username'];
        $userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
        if (!$userDir && function_exists('resolve_user_dir_by_username')) $userDir = resolve_user_dir_by_username($currentUser['username']);
        $issuedKey = '';
        if ($userDir && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
            $u = read_user_from_dir($userDir);
            if ($u) {
                $u['role'] = 'reseller'; $u['verified'] = true; $u['status'] = 'active';
                $u['markup_api1'] = 2000; $u['markup_api2'] = 1500; $u['markup_api4'] = 250;
                if (empty($u['api_key'])) $u['api_key'] = 'dt17_' . bin2hex(random_bytes(16));
                $issuedKey = $u['api_key'];
                write_user_to_dir($userDir, $u);
                if (function_exists('get_index_dir')) @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($issuedKey)) . '.json', basename($userDir));
            }
        }
        $topups = getTopups();
        $topups[$topupId] = [
            'id' => $topupId, 'type' => 'AKTIVASI_RESELLER', 'user_id' => $userId, 'username' => $currentUser['username'],
            'wallet' => 'akrab', 'wallet_label' => 'Aktivasi Reseller (Gratis)', 'amount' => 0, 'admin_fee' => 0,
            'unique_code' => 0, 'credit_amount' => 0, 'unique_amount' => 0, 'status' => 'BERHASIL', 'time' => time(),
            'method' => 'gratis', 'method_title' => 'Aktivasi Reseller (Gratis Otomatis)'
        ];
        $teleMsgId = sendTelegramTopupNotification($topupId, $currentUser['username'], 0, 0, 0, 'Aktivasi Reseller', 'Aktivasi Reseller', 'AKTIVASI_RESELLER_AUTO', '', '', $issuedKey);
        $topups[$topupId]['tele_msg_id'] = $teleMsgId;
        saveTopups($topups);
        sendTopupResponse(['status' => true, 'auto_activated' => true, 'new_api_key' => $issuedKey, 'message' => 'Selamat! Akun Reseller Anda langsung aktif & API Key resmi telah diterbitkan.', 'ticket_id' => $topupId, 'type' => 'AKTIVASI_RESELLER']);
    }

    $allMethods = get_payment_methods_config();
    $topupCfg   = get_topup_general_config();
    $noteClean  = trim(substr(strip_tags((string)($post['note'] ?? $post['catatan'] ?? '')), 0, 120));
    $orderData  = [];

    // RESOLVE METODE PEMBAYARAN
    $methodKey       = trim((string)($post['method'] ?? 'qris'));
    $curMethodConfig = null;
    $isQrisMethod    = false;

    if ($trxType === 'ISI_UANG') {
        $kasirCfg = $topupCfg['kasir_qris'] ?? [];
        if (isset($kasirCfg['enabled']) && !$kasirCfg['enabled']) {
            sendTopupResponse(['status' => false, 'message' => 'Layanan QRIS Kasir sedang dinonaktifkan oleh Admin.']);
        }
        $staticKasir = trim((string)($kasirCfg['qris_static'] ?? ''));
        if ($staticKasir === '') {
            foreach ($allMethods as $mk => $mv) {
                if (($mv['type'] ?? '') === 'qris' && !empty($mv['qris_static'])) {
                    $staticKasir = $mv['qris_static'];
                    break;
                }
            }
        }
        $methodKey       = 'kasir_qris';
        $isQrisMethod    = true;
        $curMethodConfig = [
            'id'             => 'kasir_qris',
            'type'           => 'qris',
            'enabled'        => true,
            'title'          => $kasirCfg['title'] ?? 'QRIS Kasir Toko',
            'qris_static'    => $staticKasir,
            'nomor_rekening' => '',
            'atas_nama'      => '',
            'fee'            => $kasirCfg['fee'] ?? '0'
        ];
    } else {
        if (isset($allMethods[$methodKey])) {
            $curMethodConfig = $allMethods[$methodKey];
        } else {
            $dpDefQris = trim((string)($topupCfg['direct_pay']['default_qris_id'] ?? ''));
            if (strtolower($methodKey) === 'qris') {
                if ($dpDefQris !== '' && isset($allMethods[$dpDefQris]) && !empty($allMethods[$dpDefQris]['enabled'])) {
                    $methodKey = $dpDefQris;
                    $curMethodConfig = $allMethods[$dpDefQris];
                } else {
                    foreach ($allMethods as $k => $m) {
                        if (($m['type'] ?? '') === 'qris' && !empty($m['enabled'])) {
                            $methodKey = $k; $curMethodConfig = $m; break;
                        }
                    }
                }
            } else {
                foreach ($allMethods as $k => $m) {
                    if (($m['type'] ?? '') !== 'qris' && !empty($m['enabled'])) {
                        $methodKey = $k; $curMethodConfig = $m; break;
                    }
                }
            }
        }
        if (!$curMethodConfig || empty($curMethodConfig['enabled'])) {
            sendTopupResponse(['status' => false, 'is_disabled' => true, 'message' => 'Metode pembayaran ini sedang tidak aktif. Silakan pilih metode lain.']);
        }
        $isQrisMethod = (($curMethodConfig['type'] ?? '') === 'qris');
    }

    // HITUNG NOMINAL & BIAYA ADMIN MANDIRI
    if ($trxType === 'UPGRADE_BOT') {
        $amount        = 180000;
        $adminFee      = 0;
        $amountWithFee = 180000;
        $targetWallet  = 'akrab';
        $walletLabel   = 'Upgrade Bot Telegram (Mandiri)';
    } elseif ($trxType === 'AKTIVASI_AKUN') {
        $amount        = 280000;
        $adminFee      = 0;
        $amountWithFee = 280000;
        $targetWallet  = 'akrab';
        $walletLabel   = 'Aktivasi Seller VIP (Include Bot Tele)';
    } elseif ($trxType === 'ISI_UANG') {
        $amount = (int)($post['amount'] ?? 0);
        if ($amount < 1000) {
            sendTopupResponse(['status' => false, 'message' => 'Minimal nominal Isi Uang (QRIS Toko) adalah Rp 1.000']);
        }
        $targetWallet  = 'ppob';
        $walletLabel   = 'Saldo PPOB (API 4) - Isi Uang QRIS';
        $adminFee      = calculate_flexible_fee($amount, $curMethodConfig['fee'] ?? '0');
        $amountWithFee = $amount + $adminFee;
    } elseif ($trxType === 'DIRECT_PAY') {
        $dpCfg = $topupCfg['direct_pay'] ?? [];
        if (isset($dpCfg['enabled']) && !$dpCfg['enabled']) {
            sendTopupResponse(['status' => false, 'message' => 'Fitur Bayar Langsung sedang dinonaktifkan oleh Admin.']);
        }
        $orderData = is_array($post['order_data'] ?? null) ? $post['order_data'] : [];
        $amount    = (int)($orderData['price'] ?? ($post['amount'] ?? 0));
        if ($amount < 100) {
            sendTopupResponse(['status' => false, 'message' => 'Nominal produk tidak valid untuk Bayar Langsung.']);
        }
        $ordApi = strtolower(trim((string)($orderData['api'] ?? 'api1')));
        if ($ordApi === 'api2') {
            $targetWallet = 'api2'; $walletLabel = 'Saldo API 2 (Bayar Langsung)';
        } elseif ($ordApi === 'api4') {
            $targetWallet = 'ppob'; $walletLabel = 'Saldo PPOB API 4 (Bayar Langsung)';
        } else {
            $targetWallet = 'akrab'; $walletLabel = 'Saldo Akrab API 1 (Bayar Langsung)';
        }
        $feeSpec       = $isQrisMethod ? ($dpCfg['qris_fee'] ?? '0') : ($dpCfg['bank_fee'] ?? '0');
        $adminFee      = calculate_flexible_fee($amount, $feeSpec);
        $amountWithFee = $amount + $adminFee;
        $noteClean     = ($orderData['nama_produk'] ?? $orderData['kode_produk'] ?? 'Produk') . ' → ' . ($orderData['target'] ?? '-');
    } else {
        $minTopup = max(1000, (int)($topupCfg['min_topup'] ?? 20000));
        $amount   = (int)($post['amount'] ?? 0);
        if ($amount < $minTopup) {
            sendTopupResponse(['status' => false, 'message' => 'Minimal topup saldo adalah Rp ' . number_format($minTopup, 0, ',', '.')]);
        }
        $walletReq = strtolower(trim((string)($post['wallet'] ?? $post['target_wallet'] ?? 'akrab')));
        if ($walletReq === 'api2' || $walletReq === 'kaje' || $walletReq === 'saldo_api2') {
            $targetWallet = 'api2'; $walletLabel = 'Saldo API 2 (KaJe Store)';
        } elseif ($walletReq === 'ppob' || $walletReq === 'api4' || $walletReq === 'saldo_ppob') {
            $targetWallet = 'ppob'; $walletLabel = 'Saldo PPOB (API 4)';
        } else {
            $targetWallet = 'akrab'; $walletLabel = 'Saldo XL Akrab (API 1)';
        }
        $adminFee      = calculate_flexible_fee($amount, $curMethodConfig['fee'] ?? '0');
        $amountWithFee = $amount + $adminFee;
    }

    // GENERATE NOMINAL UNIK INDOPAY
    $indoPayCfg         = get_indopay_config();
    $autoClaimEnabled   = !empty($topupCfg['indopay_auto_claim']);
    $finalAmount        = 0;
    $uniqueCode         = 0;
    $generatedByIndoPay = false;

    if ($autoClaimEnabled && !empty($indoPayCfg['uid']) && !empty($indoPayCfg['api_key'])) {
        $indoCall = call_indopay_api([
            'uid'         => $indoPayCfg['uid'],
            'api_key'     => $indoPayCfg['api_key'],
            'topup_saldo' => $amountWithFee
        ], 10, 'INDOPAY_GENERATE');

        $jsonIndo = $indoCall['json'];
        if ($indoCall['ok'] && isset($jsonIndo['status']) && $jsonIndo['status'] === true && isset($jsonIndo['data']['nominal'])) {
            $nomIndo = (int)preg_replace('/\D+/', '', (string)$jsonIndo['data']['nominal']);
            if ($nomIndo > $amountWithFee) {
                $finalAmount        = $nomIndo;
                $uniqueCode         = $finalAmount - $amountWithFee;
                $generatedByIndoPay = true;
            }
        } elseif (is_array($jsonIndo) && isset($jsonIndo['status']) && $jsonIndo['status'] === false) {
            sendTopupResponse(['status' => false, 'message' => trim((string)($jsonIndo['message'] ?? 'Gagal mengalokasikan nominal unik IndoPay.'))]);
        }
    }

    $topups = getTopups();
    if (!$generatedByIndoPay || $finalAmount <= $amountWithFee) {
        $usedAmounts = [];
        $nowTs = time();
        foreach ($topups as $tv) {
            if (strtoupper((string)($tv['status'] ?? '')) === 'PENDING' && ($nowTs - (int)($tv['time'] ?? 0)) <= 3600) {
                $usedAmounts[(int)($tv['unique_amount'] ?? 0)] = true;
            }
        }
        for ($try = 0; $try < 50; $try++) {
            $candCode = rand(100, 500);
            $candAmt  = $amountWithFee + $candCode;
            if (!isset($usedAmounts[$candAmt])) {
                $uniqueCode  = $candCode;
                $finalAmount = $candAmt;
                break;
            }
        }
        if ($finalAmount <= $amountWithFee) {
            $uniqueCode  = rand(100, 500);
            $finalAmount = $amountWithFee + $uniqueCode;
        }
    }

    $creditAmount = ($trxType === 'UPGRADE_BOT' || $trxType === 'AKTIVASI_AKUN') ? 0 : ($amount + $uniqueCode);

    $prefixMap = [
        'UPGRADE_BOT'   => 'TP-BOT-',
        'AKTIVASI_AKUN' => 'TP-ACT-',
        'ISI_UANG'      => 'TP-QR-',
        'DIRECT_PAY'    => 'TP-PAY-'
    ];
    $topupId = ($prefixMap[$trxType] ?? 'TP-') . time() . rand(10, 99);

    $dynamicQrisString = '';
    $qrImageUrl        = '';
    if ($isQrisMethod) {
        $staticQris = $curMethodConfig['qris_static'] ?? '';
        $dynamicQrisString = convert_static_to_dynamic_qris($staticQris, $finalAmount);
        if (!empty($dynamicQrisString)) {
            $qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=500x500&margin=15&ecc=M&data=" . urlencode($dynamicQrisString);
        }
    }

    $rekeningNo = $curMethodConfig['nomor_rekening'] ?? '';
    $atasNama   = $curMethodConfig['atas_nama'] ?? '';

    $topups[$topupId] = [
        'id'             => $topupId,
        'type'           => $trxType,
        'user_id'        => $currentUser['id'] ?? $currentUser['username'],
        'username'       => $currentUser['username'],
        'email'          => $currentUser['email'] ?? '-',
        'wallet'         => $targetWallet,
        'wallet_label'   => $walletLabel,
        'amount'         => $amount,
        'admin_fee'      => $adminFee,
        'unique_code'    => $uniqueCode,
        'credit_amount'  => $creditAmount,
        'unique_amount'  => $finalAmount,
        'indopay_synced' => $generatedByIndoPay,
        'status'         => 'PENDING',
        'time'           => time(),
        'method'         => $methodKey,
        'method_type'    => $curMethodConfig['type'] ?? ($isQrisMethod ? 'qris' : 'bank'),
        'method_title'   => $curMethodConfig['title'] ?? strtoupper($methodKey),
        'rekening'       => $rekeningNo,
        'atas_nama'      => $atasNama,
        'qris_payload'   => $dynamicQrisString,
        'note'           => $noteClean,
        'order_data'     => $orderData
    ];

    if (function_exists('save_user_transaction')) {
        $itemCode = ($trxType === 'UPGRADE_BOT') ? 'UPGRADE_BOT' : (($trxType === 'AKTIVASI_AKUN') ? 'AKTIVASI_SELLER' : (($trxType === 'DIRECT_PAY') ? 'DIRECT_PAY' : 'SALDO'));
        $srvCode  = ($trxType === 'UPGRADE_BOT') ? 'UPGRADE_BOT' : (($trxType === 'AKTIVASI_AKUN') ? 'AKTIVASI_AKUN' : (($trxType === 'DIRECT_PAY') ? 'BAYAR LANGSUNG' : 'TOPUP SALDO'));
        save_user_transaction($currentUser['id'], [
            'trx_id'          => $topupId,
            'user_id'         => $currentUser['id'],
            'username'        => $currentUser['username'],
            'nomorwa'         => $currentUser['nomorwa'] ?? '',
            'refid_h2h'       => $topupId,
            'refid_pusat'     => "INDOPAY-{$finalAmount}",
            'server'          => 'topup_api.php',
            'server_code'     => $srvCode,
            'server_name'     => $curMethodConfig['title'] ?? 'Pembayaran',
            'wallet_used'     => $targetWallet,
            'kode_produk'     => $itemCode,
            'produk_nama'     => ($trxType === 'DIRECT_PAY' ? ('Bayar Langsung: ' . ($orderData['nama_produk'] ?? $orderData['kode_produk'] ?? 'Produk')) : ($trxType === 'ISI_UANG' ? ('Isi Uang QRIS Toko' . ($noteClean ? " ({$noteClean})" : '')) : '')),
            'target'          => ($trxType === 'DIRECT_PAY' ? ($orderData['target'] ?? '-') : ($trxType === 'ISI_UANG' ? 'QRIS KASIR' : ($curMethodConfig['title'] ?? strtoupper($methodKey)))),
            'harga'           => $finalAmount,
            'admin_fee'       => $adminFee,
            'total_transfer'  => $finalAmount,
            'status'          => 'PENDING',
            'status_override' => false,
            'sn'              => 'Menunggu Pembayaran',
            'message'         => "Menunggu pembayaran {$curMethodConfig['title']} sebesar Rp " . number_format($finalAmount, 0, ',', '.'),
            'created_at'      => date('Y-m-d H:i:s')
        ]);
    }

    $teleMsgId = sendTelegramTopupNotification(
        $topupId,
        $currentUser['username'],
        $finalAmount,
        $creditAmount,
        $adminFee,
        $curMethodConfig['title'] ?? $methodKey,
        $walletLabel,
        $trxType,
        $rekeningNo,
        $atasNama,
        $noteClean
    );
    $topups[$topupId]['tele_msg_id'] = $teleMsgId;
    saveTopups($topups);

    sendTopupResponse([
        'status'  => true,
        'message' => 'Tiket pembayaran berhasil dibuat.',
        'data'    => [
            'id'             => $topupId,
            'type'           => $trxType,
            'wallet'         => $targetWallet,
            'wallet_label'   => $walletLabel,
            'amount'         => $amount,
            'admin_fee'      => $adminFee,
            'unique_code'    => $uniqueCode,
            'credit_amount'  => $creditAmount,
            'unique_amount'  => $finalAmount,
            'indopay_synced' => $generatedByIndoPay,
            'method'         => $methodKey,
            'method_type'    => $curMethodConfig['type'] ?? ($isQrisMethod ? 'qris' : 'bank'),
            'method_title'   => $curMethodConfig['title'] ?? strtoupper($methodKey),
            'rekening'       => $rekeningNo,
            'atas_nama'      => $atasNama,
            'qris_string'    => $dynamicQrisString,
            'qris_image_url' => $qrImageUrl,
            'note'           => $noteClean,
            'order_data'     => $orderData,
            'info_message'   => $topupCfg['info_message'] ?? '',
            'auto_claim'     => $autoClaimEnabled
        ]
    ]);
}

// ==========================================================
// 9. POLLING STATUS & AUTO-CLAIM INDOPAY + CEK STATUS ORDER DIRECT_PAY
// ==========================================================
if ($action === 'check_indopay_status') {
    $topupId = trim($post['topup_id'] ?? $post['id'] ?? '');
    if (empty($topupId)) {
        sendTopupResponse(['status' => false, 'message' => 'Topup ID wajib disertakan.']);
    }

    $lockDir = $privateDir . '/locks';
    if (!is_dir($lockDir)) @mkdir($lockDir, 0755, true);
    $lockFp = @fopen($lockDir . '/topup_' . md5($topupId) . '.lock', 'c');
    if ($lockFp) @flock($lockFp, LOCK_EX);
    $releaseLock = function() use ($lockFp) {
        if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
    };

    $topups = getTopups();
    $targetKey = null;
    foreach ($topups as $k => $v) {
        if (($v['id'] ?? $k) === $topupId) { $targetKey = $k; break; }
    }
    if ($targetKey === null) {
        $releaseLock();
        sendTopupResponse(['status' => false, 'message' => 'Tiket tidak ditemukan.']);
    }

    $tData     = $topups[$targetKey];
    $trxType   = strtoupper(trim((string)($tData['type'] ?? 'TOPUP')));
    $curStatus = strtoupper(trim($tData['status'] ?? ''));

    if ($curStatus === 'BERHASIL') {
        $ordRes = $tData['order_result'] ?? null;
        if ($trxType === 'DIRECT_PAY' && is_array($ordRes) && strtoupper((string)($ordRes['order_status'] ?? '')) === 'PENDING') {
            $ordRes = sync_direct_pay_order_status($tData, $topupId);
            $topups[$targetKey]['order_result'] = $ordRes;
            saveTopups($topups);
        }
        $releaseLock();
        sendTopupResponse([
            'status'        => true,
            'paid'          => true,
            'type'          => $trxType,
            'trx_status'    => ($trxType === 'DIRECT_PAY' && is_array($ordRes)) ? ($ordRes['order_status'] ?? 'BERHASIL') : 'BERHASIL',
            'sn'            => ($trxType === 'DIRECT_PAY' && is_array($ordRes)) ? ($ordRes['order_sn'] ?? '-') : '',
            'credit_amount' => (int)($tData['credit_amount'] ?? ($tData['amount'] ?? 0)),
            'unique_amount' => (int)($tData['unique_amount'] ?? 0),
            'order_result'  => $ordRes,
            'message'       => ($trxType === 'DIRECT_PAY' && is_array($ordRes)) ? ($ordRes['order_message'] ?? 'Pembayaran lunas') : 'Pembayaran telah berhasil diverifikasi!'
        ]);
    }

    if ($curStatus === 'GAGAL' || $curStatus === 'DITOLAK') {
        $releaseLock();
        sendTopupResponse(['status' => true, 'paid' => false, 'type' => $trxType, 'is_failed' => true, 'trx_status' => 'GAGAL', 'message' => 'Transaksi ini telah dibatalkan atau ditolak.']);
    }

    // AUTO-EXPIRE 60 MENIT
    $createdTs = (int)($tData['time'] ?? 0);
    if ($createdTs > 0 && (time() - $createdTs) > 3600) {
        $topups[$targetKey]['status']       = 'GAGAL';
        $topups[$targetKey]['processed_by'] = 'AutoExpire';
        $topups[$targetKey]['processed_at'] = date('Y-m-d H:i:s');
        saveTopups($topups);
        $userId = $tData['user_id'] ?? $tData['username'];
        if (function_exists('save_user_transaction')) {
            save_user_transaction($userId, [
                'refid_h2h' => $topupId, 'wallet_used' => $tData['wallet'] ?? 'akrab', 'status' => 'GAGAL',
                'sn' => 'Kedaluwarsa (60 Menit)', 'message' => 'Tiket pembayaran kedaluwarsa otomatis', 'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
        updateTelegramTopupNotifStatus($tData, '⏱️ <b>TIKET PEMBAYARAN KEDALUWARSA (60 MENIT)</b>');
        $releaseLock();
        sendTopupResponse(['status' => true, 'paid' => false, 'type' => $trxType, 'is_failed' => true, 'expired' => true, 'trx_status' => 'GAGAL', 'message' => 'Waktu pembayaran telah habis.']);
    }

    $topupCfg  = get_topup_general_config();
    $autoClaim = !empty($topupCfg['indopay_auto_claim']);
    if (!$autoClaim) {
        $releaseLock();
        sendTopupResponse(['status' => true, 'paid' => false, 'type' => $trxType, 'auto_claim' => false, 'trx_status' => 'PENDING', 'message' => 'Menunggu verifikasi Admin...']);
    }

    $indoPayCfg  = get_indopay_config();
    $nominalUnik = (int)($tData['unique_amount'] ?? 0);

    if (!empty($indoPayCfg['uid']) && !empty($indoPayCfg['api_key']) && $nominalUnik > 0) {
        $indoCall  = call_indopay_api(['uid' => $indoPayCfg['uid'], 'api_key' => $indoPayCfg['api_key'], 'nominal' => $nominalUnik], 8, 'INDOPAY_CHECK');
        $jsonRes   = $indoCall['json'];
        $trxResult = strtoupper(trim((string)($jsonRes['data']['Transaksi'] ?? '')));

        if ($indoCall['ok'] && $trxResult === 'SUKSES') {
            $topups[$targetKey]['status'] = 'BERHASIL';
            $topups[$targetKey]['indopay_claimed_at'] = date('Y-m-d H:i:s');
            saveTopups($topups);

            $userId      = $tData['user_id'] ?? $tData['username'];
            $metodeJudul = $tData['method_title'] ?? strtoupper($tData['method'] ?? 'TRANSFER');

            if ($trxType === 'DIRECT_PAY') {
                $ordRes = execute_direct_pay_after_paid($tData, $topupId, 'IndoPay Gateway');
                $topups[$targetKey]['order_result'] = $ordRes;
                saveTopups($topups);
                updateTelegramTopupNotifStatus(
                    $tData,
                    '✅ <b>BAYAR LANGSUNG LUNAS OTOMATIS (INDOPAY)</b>',
                    "📦 <b>Order:</b> {$ordRes['order_status']}\n🔑 <b>SN:</b> <code>" . htmlspecialchars($ordRes['order_sn'], ENT_QUOTES, 'UTF-8') . "</code>\n"
                );
                $releaseLock();
                sendTopupResponse([
                    'status'        => true,
                    'paid'          => true,
                    'type'          => 'DIRECT_PAY',
                    'trx_status'    => $ordRes['order_status'],
                    'sn'            => $ordRes['order_sn'],
                    'unique_amount' => $nominalUnik,
                    'order_result'  => $ordRes,
                    'message'       => $ordRes['order_message']
                ]);

            } elseif ($trxType === 'UPGRADE_BOT') {
                $userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
                if (!$userDir && function_exists('resolve_user_dir_by_username')) $userDir = resolve_user_dir_by_username($tData['username']);
                if ($userDir && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
                    $u = read_user_from_dir($userDir);
                    if ($u) { $u['telebot_unlocked'] = true; write_user_to_dir($userDir, $u); }
                }
                updateTelegramTopupNotifStatus($tData, '✅ <b>UPGRADE BOT LUNAS OTOMATIS (INDOPAY)</b>');
                $releaseLock();
                sendTopupResponse(['status' => true, 'paid' => true, 'type' => $trxType, 'trx_status' => 'BERHASIL', 'message' => 'Pembayaran terverifikasi otomatis! Fitur Bot Telegram Anda telah aktif.']);

            } elseif ($trxType === 'AKTIVASI_AKUN') {
                $userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
                if (!$userDir && function_exists('resolve_user_dir_by_username')) $userDir = resolve_user_dir_by_username($tData['username']);
                $issuedKey = '';
                if ($userDir && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
                    $u = read_user_from_dir($userDir);
                    if ($u) {
                        $u['role'] = 'seller'; $u['verified'] = true; $u['status'] = 'active'; $u['telebot_unlocked'] = true;
                        $u['markup_api1'] = 0; $u['markup_api2'] = 0; $u['markup_api4'] = 150;
                        if (empty($u['api_key'])) $u['api_key'] = 'dt17_' . bin2hex(random_bytes(16));
                        $issuedKey = $u['api_key'];
                        write_user_to_dir($userDir, $u);
                        if (function_exists('get_index_dir')) @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($issuedKey)) . '.json', basename($userDir));
                    }
                }
                updateTelegramTopupNotifStatus($tData, '✅ <b>AKTIVASI SELLER VIP LUNAS OTOMATIS (INDOPAY)</b>', "🔑 <b>API Key:</b> <code>{$issuedKey}</code>\n");
                $releaseLock();
                sendTopupResponse(['status' => true, 'paid' => true, 'type' => $trxType, 'trx_status' => 'BERHASIL', 'new_api_key' => $issuedKey, 'message' => 'Akun Seller VIP & Bot Telegram resmi aktif.']);

            } else {
                $isIsiUang    = ($trxType === 'ISI_UANG');
                $creditSaldo  = (int)($tData['credit_amount'] ?? ($tData['amount'] ?? $nominalUnik));
                $adminFee     = (int)($tData['admin_fee'] ?? 0);
                $targetWallet = $tData['wallet'] ?? ($isIsiUang ? 'ppob' : 'akrab');
                if (function_exists('ledger_topup')) {
                    ledger_topup($userId, $creditSaldo, [
                        'refid' => $topupId, 'wallet' => $targetWallet, 'kode_produk' => 'SALDO',
                        'target' => $isIsiUang ? 'QRIS KASIR' : $metodeJudul, 'server' => 'TOPUP SALDO', 'status' => 'BERHASIL',
                        'catatan' => ($isIsiUang ? 'Isi Uang QRIS Kasir Settled Otomatis' : 'Settled Otomatis oleh IndoPay Gateway'), 'admin' => 'IndoPay Gateway'
                    ]);
                }
                if (function_exists('save_user_transaction')) {
                    save_user_transaction($userId, [
                        'refid_h2h' => $topupId, 'harga' => $creditSaldo, 'admin_fee' => $adminFee, 'total_transfer' => $nominalUnik,
                        'wallet_used' => $targetWallet, 'status' => 'BERHASIL', 'sn' => 'IndoPay Settled (' . date('d/m H:i') . ')',
                        'message' => $isIsiUang ? 'Pembayaran QRIS pelanggan terverifikasi otomatis' : 'Pembayaran terverifikasi otomatis oleh IndoPay',
                        'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
                    ]);
                }
                if (function_exists('dt17_send_telegram_deposit_notif')) {
                    dt17_send_telegram_deposit_notif([
                        'amount' => $creditSaldo, 'user_id' => $tData['username'] ?? $userId, 'trx_id' => $topupId,
                        'waktu' => function_exists('dt17_format_indo_datetime') ? dt17_format_indo_datetime(time()) : date('d F Y | H:i:s')
                    ]);
                }
                if (function_exists('dt17_send_fcm_payment')) {
                    dt17_send_fcm_payment($tData['username'], $nominalUnik, $topupId, $isIsiUang ? 'Pembayaran QRIS Toko Masuk' : 'Topup Saldo Masuk');
                }

                updateTelegramTopupNotifStatus($tData, $isIsiUang ? '✅ <b>QRIS KASIR LUNAS OTOMATIS</b>' : '✅ <b>TOPUP SALDO LUNAS OTOMATIS</b>', "💵 <b>Saldo Masuk:</b> Rp " . number_format($creditSaldo, 0, ',', '.') . "\n");
                $releaseLock();
                sendTopupResponse(['status' => true, 'paid' => true, 'type' => $trxType, 'trx_status' => 'BERHASIL', 'credit_amount' => $creditSaldo, 'unique_amount' => $nominalUnik, 'message' => 'Pembayaran telah masuk dan saldo Anda otomatis bertambah!']);
            }
        }
    }

    $releaseLock();
    sendTopupResponse(['status' => true, 'paid' => false, 'auto_claim' => true, 'type' => $trxType, 'trx_status' => 'PENDING', 'message' => 'Menunggu pembayaran mutasi...']);
}

// ==========================================================
// 10. CANCEL, ADMIN LIST & ADMIN ACTION
// ==========================================================
if ($action === 'cancel') {
    $sessionToken = trim($post['session_token'] ?? '');
    $topupId      = trim($post['topup_id'] ?? $post['id'] ?? '');
    $usernameReq  = trim($post['username'] ?? '');
    $users        = get_users_data();
    $currentUser  = null;
    if (!empty($sessionToken)) foreach ($users as $u) { if (($u['session_token'] ?? '') === $sessionToken) { $currentUser = $u; break; } }
    if (!$currentUser && !empty($usernameReq)) foreach ($users as $u) { if (($u['username'] ?? '') === $usernameReq) { $currentUser = $u; break; } }
    if (!$currentUser) sendTopupResponse(['status' => false, 'message' => 'Sesi tidak valid!']);

    $topups = getTopups();
    $targetKey = null;
    foreach ($topups as $k => $v) { if (($v['id'] ?? $k) === $topupId) { $targetKey = $k; break; } }
    if ($targetKey !== null) {
        $ownerId = $topups[$targetKey]['user_id'] ?? '';
        $ownerUser = $topups[$targetKey]['username'] ?? '';
        $isAdmin = (($currentUser['role'] ?? '') === 'admin');
        if ($ownerId === ($currentUser['id'] ?? '') || $ownerUser === ($currentUser['username'] ?? '') || $isAdmin) {
            if ($topups[$targetKey]['status'] === 'PENDING') {
                $topups[$targetKey]['status'] = 'GAGAL';
                saveTopups($topups);
                if (function_exists('save_user_transaction')) {
                    save_user_transaction($ownerId ?: ($currentUser['id'] ?? ''), [
                        'refid_h2h' => $topupId, 'wallet_used' => $topups[$targetKey]['wallet'] ?? 'akrab', 'status' => 'GAGAL',
                        'sn' => 'Dibatalkan oleh Pengguna', 'message' => 'Permintaan dibatalkan', 'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
                    ]);
                }
                updateTelegramTopupNotifStatus($topups[$targetKey], '🚫 <b>PERMINTAAN DIBATALKAN PENGGUNA</b>');
            }
        }
    }
    sendTopupResponse(['status' => true, 'message' => 'Request berhasil dibatalkan.']);
}

if (in_array($action, ['admin_list_topup', 'list', 'list_topup'], true)) {
    $sessionToken = $post['session_token'] ?? $_GET['session_token'] ?? '';
    if (!check_admin_access_topup($sessionToken)) sendTopupResponse(['status' => false, 'message' => 'Khusus Admin']);
    $topups = array_values(getTopups());
    usort($topups, function($a, $b) { return ($b['time'] ?? 0) - ($a['time'] ?? 0); });
    sendTopupResponse(['status' => true, 'data' => $topups]);
}

if ($action === 'admin_action_topup') {
    $sessionToken = $post['session_token'] ?? '';
    if (!check_admin_access_topup($sessionToken)) sendTopupResponse(['status' => false, 'message' => 'Khusus Admin']);
    $topupId = $post['topup_id'] ?? $post['id'] ?? '';
    $act     = strtolower($post['act'] ?? $post['action_type'] ?? '');
    if ($act !== 'accept' && $act !== 'reject') sendTopupResponse(['status' => false, 'message' => 'Aksi tidak valid']);

    $topups = getTopups();
    $targetKey = null;
    foreach ($topups as $k => $v) { if (($v['id'] ?? $k) === $topupId) { $targetKey = $k; break; } }
    if ($targetKey === null) sendTopupResponse(['status' => false, 'message' => 'Tiket tidak ditemukan']);
    if ($topups[$targetKey]['status'] !== 'PENDING') sendTopupResponse(['status' => false, 'message' => 'Tiket sudah berstatus: ' . $topups[$targetKey]['status']]);

    $tData     = $topups[$targetKey];
    $trxType   = strtoupper(trim((string)($tData['type'] ?? 'TOPUP')));
    $adminName = 'SuperAdmin';
    foreach (get_users_data() as $u) {
        if (($u['session_token'] ?? '') === $sessionToken || ($u['admin_session_token'] ?? '') === $sessionToken) { $adminName = $u['username'] ?? 'SuperAdmin'; break; }
    }

    $topups[$targetKey]['status']       = ($act === 'accept') ? 'BERHASIL' : 'GAGAL';
    $topups[$targetKey]['processed_by'] = $adminName;
    $topups[$targetKey]['processed_at'] = date('Y-m-d H:i:s');
    saveTopups($topups);

    $creditSaldo   = (int)($tData['credit_amount'] ?? ($tData['amount'] ?? ($tData['unique_amount'] ?? 0)));
    $transferTotal = (int)($tData['unique_amount'] ?? $creditSaldo);
    $adminFee      = (int)($tData['admin_fee'] ?? 0);
    $userId        = $tData['user_id'] ?? $tData['username'];
    $metodeJudul   = $tData['method_title'] ?? strtoupper($tData['method'] ?? 'TRANSFER');
    $targetWallet  = $tData['wallet'] ?? 'akrab';

    if ($act === 'accept') {
        if ($trxType === 'DIRECT_PAY') {
            $ordRes = execute_direct_pay_after_paid($tData, $topupId, $adminName);
            $topups[$targetKey]['order_result'] = $ordRes;
            saveTopups($topups);
            updateTelegramTopupNotifStatus($tData, '✅ <b>BAYAR LANGSUNG DITERIMA (WEB PANEL)</b>', "📦 <b>Order:</b> {$ordRes['order_status']}\n🔑 <b>SN:</b> <code>" . htmlspecialchars($ordRes['order_sn'], ENT_QUOTES, 'UTF-8') . "</code>\n👮 <b>Admin:</b> {$adminName}\n");
            sendTopupResponse(['status' => true, 'message' => 'Bayar Langsung diterima & dieksekusi: ' . $ordRes['order_status'], 'order_result' => $ordRes]);
        } elseif ($trxType === 'UPGRADE_BOT') {
            $userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
            if (!$userDir && function_exists('resolve_user_dir_by_username')) $userDir = resolve_user_dir_by_username($tData['username']);
            if ($userDir && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
                $u = read_user_from_dir($userDir);
                if ($u) { $u['telebot_unlocked'] = true; write_user_to_dir($userDir, $u); }
            }
            updateTelegramTopupNotifStatus($tData, '✅ <b>UPGRADE BOT DITERIMA (WEB PANEL)</b>', "👮 <b>Admin:</b> {$adminName}\n");
            sendTopupResponse(['status' => true, 'message' => 'Upgrade Bot Telegram disetujui!']);
        } elseif ($trxType === 'AKTIVASI_AKUN' || $trxType === 'AKTIVASI_RESELLER') {
            $defaultRole = ($trxType === 'AKTIVASI_RESELLER') ? 'reseller' : 'seller';
            $chosenRole = strtolower(trim((string)($post['role'] ?? $post['account_level'] ?? $defaultRole)));
            if (!in_array($chosenRole, ['seller', 'reseller', 'admin'], true)) $chosenRole = $defaultRole;
            $isSeller = ($chosenRole === 'seller');
            $userDir  = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
            if (!$userDir && function_exists('resolve_user_dir_by_username')) $userDir = resolve_user_dir_by_username($tData['username']);
            if ($userDir && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
                $u = read_user_from_dir($userDir);
                if ($u) {
                    $u['role'] = $chosenRole; $u['verified'] = true; $u['status'] = 'active';
                    $u['telebot_unlocked'] = $isSeller ? true : !empty($u['telebot_unlocked']);
                    $u['markup_api1'] = $isSeller ? 0 : 2000; $u['markup_api2'] = $isSeller ? 0 : 1500; $u['markup_api4'] = $isSeller ? 150 : 250;
                    if (empty($u['api_key'])) $u['api_key'] = 'dt17_' . bin2hex(random_bytes(16));
                    write_user_to_dir($userDir, $u);
                    if (function_exists('get_index_dir')) @file_put_contents(get_index_dir('api_keys') . '/' . md5(trim($u['api_key'])) . '.json', basename($userDir));
                }
            }
            updateTelegramTopupNotifStatus($tData, '✅ <b>AKTIVASI AKUN DITERIMA (WEB PANEL)</b>', "👮 <b>Admin:</b> {$adminName}\n");
            sendTopupResponse(['status' => true, 'message' => 'Aktivasi akun disetujui!']);
        } else {
            $isIsiUang = ($trxType === 'ISI_UANG');
            if (function_exists('ledger_topup')) {
                ledger_topup($userId, $creditSaldo, [
                    'refid' => $topupId, 'wallet' => $targetWallet, 'kode_produk' => 'SALDO',
                    'target' => $isIsiUang ? 'QRIS KASIR' : $metodeJudul, 'server' => 'TOPUP SALDO', 'status' => 'BERHASIL',
                    'catatan' => "Disetujui Admin ({$adminName}) via Web Panel", 'admin' => $adminName
                ]);
            }
            if (function_exists('save_user_transaction')) {
                save_user_transaction($userId, [
                    'refid_h2h' => $topupId, 'harga' => $creditSaldo, 'admin_fee' => $adminFee, 'total_transfer' => $transferTotal,
                    'wallet_used' => $targetWallet, 'status' => 'BERHASIL', 'sn' => "Disetujui Admin ({$adminName})",
                    'message' => $isIsiUang ? 'Pembayaran QRIS Kasir disetujui admin' : 'Topup saldo disetujui admin',
                    'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
                ]);
            }
            if (function_exists('dt17_send_fcm_payment')) {
                dt17_send_fcm_payment($tData['username'], $transferTotal, $topupId, $isIsiUang ? 'Pembayaran QRIS Toko Masuk' : 'Topup Saldo Masuk');
            }

            updateTelegramTopupNotifStatus($tData, $isIsiUang ? '✅ <b>QRIS KASIR DITERIMA (WEB PANEL)</b>' : '✅ <b>TOPUP SALDO DITERIMA (WEB PANEL)</b>', "💵 <b>Saldo Masuk:</b> Rp " . number_format($creditSaldo, 0, ',', '.') . "\n👮 <b>Admin:</b> {$adminName}\n");
            sendTopupResponse(['status' => true, 'message' => 'Pembayaran berhasil disetujui, saldo telah ditambahkan!']);
        }
    } else {
        if (function_exists('save_user_transaction')) {
            save_user_transaction($userId, [
                'refid_h2h' => $topupId, 'wallet_used' => $targetWallet, 'status' => 'GAGAL',
                'sn' => "Ditolak Admin ({$adminName})", 'message' => 'Permintaan ditolak oleh admin', 'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
        updateTelegramTopupNotifStatus($tData, '❌ <b>PERMINTAAN DITOLAK (WEB PANEL)</b>', "👮 <b>Admin:</b> {$adminName}\n");
        sendTopupResponse(['status' => true, 'message' => 'Permintaan berhasil ditolak!']);
    }
}

sendTopupResponse(['status' => false, 'message' => 'Action tidak valid'], 400);
