<?php
// api.php - Universal Single Central API Gateway (dt17 Enterprise H2H - Multi-Provider Smart Routing: API 1 Enterprise, API 2 KaJe, API 3 ICS Store & API 4 OkeConnect)
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY, X-Client-Secure, X-Session-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// PATH CORE: auth_helper berada di dalam api/sysdatabase/
require_once __DIR__ . '/api/sysdatabase/auth_helper.php';

// FILTER KATALOG API 1: HILANGKAN XDA ASLI (KUBERV2) TANPA MENGHILANGKAN PRODUK ASLI TARGET VIRTUAL
if (!function_exists('dt17_filter_api1_catalog_output')) {
    function dt17_filter_api1_catalog_output($buffer) {
        if (!is_string($buffer) || trim($buffer) === '') return $buffer;
        $json = json_decode($buffer, true);
        if (!is_array($json) || !isset($json['data']) || !is_array($json['data'])) {
            return $buffer;
        }

        $filtered = [];
        foreach ($json['data'] as $item) {
            if (!is_array($item)) {
                $filtered[] = $item;
                continue;
            }
            $isVirtualItem = !empty($item['is_virtual']);
            if ($isVirtualItem) {
                $filtered[] = $item;
                continue;
            }

            $code = strtoupper(trim((string)($item['kode_produk'] ?? $item['kode'] ?? $item['code'] ?? '')));
            $prov = strtoupper(trim((string)($item['kode_provider'] ?? '')));

            // Hilangkan total XDA asli bawaan supplier (KUBERV2)
            if ($prov === 'KUBERV2' || strpos($code, 'XDA') === 0) {
                continue;
            }

            $filtered[] = $item;
        }

        $json['data'] = array_values($filtered);
        $encoded = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return ($encoded !== false) ? $encoded : $buffer;
    }
}

// PARSER INPUT UNIVERSAL
$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);
if (!is_array($input)) $input = $_POST;
$input   = array_merge($_GET, $input);

// AUTO-UNWRAP SECURE ENCRYPTED PAYLOAD (WEB UI vs H2H RESELLER)
if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers = array_change_key_case(getallheaders() ?: [], CASE_UPPER);
$apiKey  = $headers['X-API-KEY'] ?? $input['api_key'] ?? '';
$action  = strtolower(trim((string)($input['action'] ?? 'list')));
$api     = strtolower(trim((string)($input['api'] ?? '')));

// NORMALISASI KODE API (MENDUKUNG ALIAS api1v2 & ics)
if ($api === 'api1v2') {
    $api = 'api1';
} elseif ($api === 'ics') {
    $api = 'api3';
}

// DETEKSI OTOMATIS JIKA PARAMETER 'api' KOSONG
if (empty($api)) {
    $incomingCode = strtoupper(trim((string)($input['kode_produk'] ?? $input['kode'] ?? $input['produk'] ?? $input['code'] ?? '')));
    $codePromo    = strtoupper(trim((string)($input['code_promo'] ?? $input['kode_promo'] ?? '')));
    $hasPayToken  = !empty($input['payment_token']);

    // Cek apakah merupakan Produk Buatan (baca display_server: api1 / api2 / api3)
    $isVirtual         = false;
    $virtualDisplayApi = 'api1';
    $virtualModeAlih   = false;   // node 'alihkan' = menimpa produk ASLI, bukan produk baru
    $virtualTargetSrv  = '';      // server tujuan pada node peta
    $virtualSourceSrv  = '';      // server pemilik SKU asli, disimpan eksplisit
    $vFile             = __DIR__ . '/data_private/virtual_products.json';
    if (!empty($incomingCode) && file_exists($vFile)) {
        $vList = json_decode(@file_get_contents($vFile), true);
        if (is_array($vList)) {
            foreach ($vList as $vp) {
                $codeInDb = strtoupper(trim((string)($vp['kode_produk'] ?? $vp['kode'] ?? '')));
                if ($codeInDb === $incomingCode) {
                    $isVirtual = true;
                    if (strtolower(trim((string)($vp['mode_routing'] ?? 'buatan'))) === 'alihkan') {
                        $virtualModeAlih  = true;
                        $virtualTargetSrv = strtolower(trim((string)($vp['target_server'] ?? 'api1')));
                        if ($virtualTargetSrv === 'ics') $virtualTargetSrv = 'api3';
                        if ($virtualTargetSrv === 'kaje') $virtualTargetSrv = 'api2';
                        $virtualSourceSrv = strtolower(trim((string)($vp['source_server'] ?? '')));
                        if ($virtualSourceSrv === 'ics') $virtualSourceSrv = 'api3';
                        if ($virtualSourceSrv === 'kaje') $virtualSourceSrv = 'api2';
                    }
                    $dispSrv   = strtolower(trim((string)($vp['display_server'] ?? 'api1')));
                    if ($dispSrv === 'ics') $dispSrv = 'api3';
                    if ($dispSrv === 'kaje') $dispSrv = 'api2';
                    if (in_array($dispSrv, ['api1', 'api2', 'api3'], true)) {
                        $virtualDisplayApi = $dispSrv;
                    }
                    break;
                }
            }
        }
    }

    if ($isVirtual) {
        // Node ALIHKAN menimpa produk ASLI: order tetap ditangani server ASAL
        // (server yang punya produk tsb), lalu mesin routing mengalihkannya
        // ke supplier pada node. Kalau dipaksa ke display_server, produk asli
        // bisa tidak ditemukan di katalog server tersebut.
        if ($virtualModeAlih && !$hasPayToken && $action !== 'inquiry' && $action !== 'cek') {
            // Prioritaskan server asal eksplisit dari konfigurasi pengalihan.
            // Heuristik awalan SKU hanya fallback untuk data lama.
            $api = in_array($virtualSourceSrv, ['api1', 'api2', 'api3', 'api4'], true)
                ? $virtualSourceSrv
                : dt17_gateway_server_asal_alih($incomingCode);
        } else {
            $api = $virtualDisplayApi;
        }
    } elseif (
        strpos($incomingCode, 'KJ') === 0 ||
        strpos($incomingCode, 'KAJE') === 0 ||
        strpos($incomingCode, 'XLPR') === 0 ||
        $codePromo === 'XAPROMO' ||
        $action === 'promo'
    ) {
        $api = 'api2';
    } elseif (
        $hasPayToken ||
        $action === 'inquiry' ||
        $action === 'cek' ||
        strpos($incomingCode, 'PLN') === 0 ||
        strpos($incomingCode, 'BBS') === 0 ||
        strpos($incomingCode, 'BPJS') !== false ||
        strpos($incomingCode, 'PAM') !== false ||
        strpos($incomingCode, 'PDAM') !== false ||
        strpos($incomingCode, 'CEK') !== false ||
        strpos($incomingCode, 'BYR') !== false ||
        strpos($incomingCode, 'C') === 0 ||
        (strpos($incomingCode, 'B') === 0 && strpos($incomingCode, 'BYU') === false)
    ) {
        $api = 'api4';
    } elseif (
        strpos($incomingCode, 'XLA') === 0 ||
        strpos($incomingCode, 'XDA') === 0 ||
        strpos($incomingCode, 'XVIP') === 0 ||
        strpos($incomingCode, 'XCA') === 0 ||
        strpos($incomingCode, 'XCF') === 0 ||
        strpos($incomingCode, 'XLB') === 0 ||
        strpos($incomingCode, 'AX') === 0 ||
        strpos($incomingCode, 'AIGO') === 0
    ) {
        $api = 'api1';
    } else {
        $api = 'api1'; // Default fallback
    }
}

if (!function_exists('dt17_gateway_server_asal_alih')) {
    // Menentukan server ASAL (pemilik produk) untuk node mode 'alihkan'.
    // Order harus ditangani server yang memang memiliki produk tsb, lalu
    // mesin routing mengalihkannya ke supplier pada node peta.
    function dt17_gateway_server_asal_alih($kode) {
        $c = strtoupper(trim((string)$kode));
        if ($c === '') return 'api1';
        // Produk API 4 (PPOB / tagihan / e-wallet / pulsa OkeConnect).
        if (strpos($c, 'PLN') === 0) return 'api4';
        if (strpos($c, 'BYR') !== false || strpos($c, 'PAY') !== false) return 'api4';
        if (strpos($c, 'PLN') !== false || strpos($c, 'BPJS') !== false) return 'api4';
        if (strpos($c, 'PDAM') !== false || strpos($c, 'PAM') !== false) return 'api4';
        if (strpos($c, 'CEK') !== false) return 'api4';
        // Kode berawalan C / B umumnya milik API 4 (cek&bayar), kecuali penanda API 1.
        if (preg_match('/^(C|B)(?!YU)/', $c) && strpos($c, 'X') !== 0) return 'api4';
        // Kode berawalan X / AX / AIGO milik API 1.
        if (preg_match('/^(X|AX|AIGO)/', $c)) return 'api1';
        // Kode KaJe / XL promo milik API 2.
        if (strpos($c, 'KJ') === 0 || strpos($c, 'KAJE') === 0 || strpos($c, 'XLPR') === 0) return 'api2';
        return 'api1';
    }
}

// Validasi kode API: Mendukung api1, api2, api3, dan api4
if ($api !== 'api1' && $api !== 'api2' && $api !== 'api3' && $api !== 'api4') {
    http_response_code(400);
    echo json_encode([
        'status'  => false,
        'message' => "Kode API provider '$api' tidak dikenali! Provider aktif yang tersedia: 'api1' (Server 1 Enterprise), 'api2' (Akrab V2), 'api3' (Server 3 ICS Store), dan 'api4' (AkrabOke PPOB)."
    ]);
    exit;
}

// CEK STATUS ON/OFF SERVER TUJUAN
check_api_status_or_die($api);

// 1. IDENTIFIKASI WEB CLIENT vs DIRECT HIT DARI SERVER LUAR
$isWebClient     = defined('DT17_CLIENT_ENCRYPTED') || !empty($headers['X-CLIENT-SECURE']) || !empty($input['session_token']);
$isCatalogAction = in_array($action, ['list', 'produk', 'products', 'summary', 'ringkasan', 'promo', 'cek', 'inquiry'], true);
$isTester        = !empty($input['is_tester']);

// 2. GATEKEEPER VALIDASI API KEY & STATUS AKUN TERVERIFIKASI ADMIN
$user = validate_api_key($apiKey);

if (!$user || !is_user_verified_by_admin($user)) {
    // JIKA AKSES DARI WEB DASHBOARD MEMBER HANYA UNTUK MELIHAT DAFTAR PRODUK ATAU CEK PROMO
    if ($isCatalogAction && $isWebClient && !$isTester) {
        if ($api === 'api1') {
            ob_start('dt17_filter_api1_catalog_output');
            if (file_exists(__DIR__ . '/api/api1v2.php')) {
                include __DIR__ . '/api/api1v2.php';
            } else {
                include __DIR__ . '/api/api1.php';
            }
            exit;
        } elseif ($api === 'api2') {
            include __DIR__ . '/api/api2.php';
            exit;
        } elseif ($api === 'api3') {
            include __DIR__ . '/api/api3.php';
            exit;
        } elseif ($api === 'api4') {
            include __DIR__ . '/api/api4.php';
            exit;
        }
    }

    // SELAIN ITU: BLOKIR TOTAL AKSES TRANSAKSI
    http_response_code(403);
    echo json_encode([
        'status'     => false,
        'trx_status' => 'GAGAL',
        'message'    => 'Akses Ditolak: Akun Anda belum diverifikasi oleh Admin. Silakan hubungi Admin untuk verifikasi token transaksi!'
    ]);
    exit;
}

if (!empty($user['is_blocked']) || ($user['status'] ?? '') === 'blocked' || ($user['status'] ?? '') === 'suspended') {
    http_response_code(403);
    echo json_encode([
        'status'     => false,
        'trx_status' => 'GAGAL',
        'message'    => 'Akses Ditolak: Akun Anda sedang ditangguhkan. Silakan hubungi Admin.'
    ]);
    exit;
}

// 3. GATEKEEPER STRICT IP WHITELIST (HANYA UNTUK DIRECT HIT DARI SERVER RESELLER LUAR)
if (!$isWebClient) {
    $detectedIp = '';
    if (!validate_user_ip_whitelist($user, $detectedIp)) {
        http_response_code(403);
        echo json_encode([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => "Akses Ditolak: IP Anda ($detectedIp) belum di-whitelist! Silakan hubungi Admin untuk mendaftarkan IP Anda."
        ]);
        exit;
    }
}

// 4. GATEKEEPER HAK AKSES TIPE AKUN (HANYA BERLAKU SAAT EKSEKUSI TRANSAKSI, BUKAN KATALOG)
if (!$isCatalogAction) {
    $perm = check_user_api_permission($user, $api);
    if (!$perm['allowed']) {
        http_response_code(403);
        echo json_encode([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => $perm['message']
        ]);
        exit;
    }
}

// 5. MICRO-RATE LIMITER (Anti-Spam Milidetik)
$userDir = $user['_user_dir'] ?? null;
if (($action === 'order' || $action === 'bayar' || $action === 'trx') && $userDir) {
    if (!check_and_set_user_cooldown($userDir, 0.5)) {
        http_response_code(429);
        echo json_encode(['status' => false, 'message' => 'Request terlalu cepat! Beri jeda 500ms antar transaksi.']);
        exit;
    }
}

// ========================================================================
// ROUTER AKSI GATEWAY SENTRAL
// ========================================================================
switch ($action) {
    case 'list':
    case 'produk':
    case 'products':
    case 'summary':
    case 'ringkasan':
    case 'promo':
        if ($api === 'api1') {
            ob_start('dt17_filter_api1_catalog_output');
            if (file_exists(__DIR__ . '/api/api1v2.php')) {
                include __DIR__ . '/api/api1v2.php';
            } else {
                include __DIR__ . '/api/api1.php';
            }
            exit;
        } elseif ($api === 'api2') {
            include __DIR__ . '/api/api2.php';
            exit;
        } elseif ($api === 'api3') {
            include __DIR__ . '/api/api3.php';
            exit;
        } elseif ($api === 'api4') {
            include __DIR__ . '/api/api4.php';
            exit;
        }
        break;

    case 'cek':
    case 'inquiry':
        if ($api === 'api2') {
            include __DIR__ . '/api/api2.php';
            exit;
        } elseif ($api === 'api4') {
            include __DIR__ . '/api/api4.php';
            exit;
        } else {
            // Auto-recovery jika action inquiry dipanggil tanpa parameter api atau api1 keliru
            $incomingCode = strtoupper(trim((string)($input['kode_produk'] ?? $input['kode'] ?? $input['produk'] ?? $input['code'] ?? '')));
            if (empty($incomingCode) || strpos($incomingCode, 'C') === 0 || strpos($incomingCode, 'CEK') !== false || strpos($incomingCode, 'PLN') !== false || strpos($incomingCode, 'BPJS') !== false || strpos($incomingCode, 'PAM') !== false) {
                include __DIR__ . '/api/api4.php';
                exit;
            }
            echo json_encode([
                'status'  => false,
                'message' => "Action 'cek'/'inquiry' hanya berlaku untuk provider 'api2' (Promo FMX KaJe) dan 'api4' (AkrabOke PPOB)!"
            ]);
            exit;
        }
        break;

    case 'balance':
    case 'saldo_pusat':
        if ($api === 'api2') {
            include __DIR__ . '/api/api2.php';
            exit;
        } elseif ($api === 'api3') {
            include __DIR__ . '/api/api3.php';
            exit;
        } elseif ($api === 'api1') {
            // DETEKSI APAKAH USER BERJALAN PADA MODE DEDICATED (PRIVATE ROUTE)
            $api1Cfg = function_exists('get_user_api1_config') ? get_user_api1_config($user) : [];
            $isPrivateRoute = !empty($api1Cfg['is_private']);

            if ($isPrivateRoute) {
                $resellerCode = trim((string)($api1Cfg['kodereseller'] ?? ''));
                $resellerPin  = trim((string)($api1Cfg['pin'] ?? ''));
                $resellerPass = trim((string)($api1Cfg['password'] ?? ''));

                if (empty($resellerCode) || empty($resellerPin) || empty($resellerPass)) {
                    echo json_encode([
                        'status'  => false,
                        'message' => 'Kredensial Server 1 Dedicated Anda belum lengkap! Silakan hubungi Admin.'
                    ]);
                    exit;
                }

                // Ambil saldo live langsung dari KHFY akun mitra
                $urlLogin = 'https://panel.khfy-store.com/api_v2/login';
                $postData = http_build_query([
                    'member_id' => $resellerCode,
                    'password'  => $resellerPass,
                    'pin'       => $resellerPin
                ]);

                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL            => $urlLogin,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => $postData,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => 0,
                    CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                    CURLOPT_ENCODING       => '',
                    CURLOPT_TIMEOUT        => 15,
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
                $loginRes = curl_exec($ch);
                curl_close($ch);

                $loginJson = json_decode((string)$loginRes, true);
                if (empty($loginJson['ok'])) {
                    echo json_encode([
                        'status'  => false,
                        'message' => 'Gagal membaca saldo KHFY Dedicated: ' . ($loginJson['message'] ?? 'Koneksi upstream gagal')
                    ]);
                    exit;
                }

                $providerMsg  = (string)($loginJson['provider']['msg'] ?? '');
                $saldoVal     = '0';
                $saldoNumeric = 0;

                if (preg_match('/Saldo\s+Rp\.?\s*([0-9.,]+)/i', $providerMsg, $mSaldo)) {
                    $saldoVal     = rtrim(trim($mSaldo[1]), ',');
                    $saldoNumeric = (int)str_replace([',', '.'], '', $saldoVal);
                }

                // Sinkronkan fisik saldo riil ke user.json
                $targetDir = $userDir ?: (function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($user['id']) : null);
                if ($targetDir && is_dir($targetDir) && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
                    $uObj = read_user_from_dir($targetDir);
                    if ($uObj && is_array($uObj)) {
                        $uObj['saldo_akrab'] = $saldoNumeric;
                        $accType = strtolower((string)($uObj['account_type'] ?? 'agen_akrab'));
                        if (!in_array($accType, ['api2', 'kaje', 'api3', 'ics', 'ppob', 'api4'], true)) {
                            $uObj['saldo'] = $saldoNumeric;
                        }
                        write_user_to_dir($targetDir, $uObj);
                    }
                }

                echo json_encode([
                    'status'        => true,
                    'server'        => 'api1',
                    'server_name'   => 'Server 1 Dedicated Route',
                    'saldo'         => 'Rp ' . $saldoVal,
                    'saldo_numeric' => $saldoNumeric,
                    'is_dedicated'  => true,
                    'data'          => [
                        'kodereseller'  => $resellerCode,
                        'saldo'         => 'Rp ' . $saldoVal,
                        'saldo_numeric' => $saldoNumeric,
                        'token'         => $loginJson['token'] ?? ''
                    ],
                    'waktu'         => date('Y-m-d H:i:s') . ' WIB'
                ]);
                exit;
            } else {
                // Enterprise Central Pool (Akun Admin)
                include __DIR__ . '/api/khfy_profile.php';
                exit;
            }
        } else {
            echo json_encode(['status' => false, 'message' => "Pengecekan saldo pusat tidak didukung untuk provider $api"]);
            exit;
        }
        break;

    case 'order':
    case 'bayar':
    case 'trx':
        if ($api === 'api1') {
            if (file_exists(__DIR__ . '/api/api1v2.php')) {
                include __DIR__ . '/api/api1v2.php';
            } else {
                include __DIR__ . '/api/api1.php';
            }
            exit;
        } elseif ($api === 'api2') {
            include __DIR__ . '/api/api2.php';
            exit;
        } elseif ($api === 'api3') {
            include __DIR__ . '/api/api3.php';
            exit;
        } elseif ($api === 'api4') {
            include __DIR__ . '/api/api4.php';
            exit;
        }
        break;

    case 'status':
    case 'check':
    case 'trx_detail':
        $r = trim((string)($input['refid'] ?? $input['ref_id'] ?? $input['trx_id'] ?? ''));
        if (!$r) {
            echo json_encode(['status' => false, 'message' => 'Parameter refid wajib diisi!']);
            exit;
        }

        $trx = find_transaction_by_any_refid($user['id'], $r);
        if (!$trx) {
            echo json_encode(['status' => false, 'message' => 'Transaksi tidak ditemukan!']);
            exit;
        }

        // GUARD ISOLASI TRANSAKSI TOPUP:
        // Transaksi tiket topup (TP1_, TP-, TOPUP_DEDICATED, SALDO) DILARANG menembak upstream order history
        $kodeProduk = strtoupper((string)($trx['kode_produk'] ?? ''));
        $refidH2H   = (string)($trx['refid_h2h'] ?? $r);
        $isTopupTrx = ($kodeProduk === 'SALDO' ||
                       $kodeProduk === 'TOPUP_DEDICATED' ||
                       stripos($kodeProduk, 'TOPUP') !== false ||
                       strpos($refidH2H, 'TP1_') === 0 ||
                       strpos($refidH2H, 'TP-') === 0 ||
                       ($trx['server_code'] ?? '') === 'TOPUP SALDO');

        if (($trx['status'] === 'PENDING' || $trx['status'] === 'PROSES') && !$isTopupTrx) {
            if (function_exists('sync_transaction_status')) {
                $trx = sync_transaction_status($user['id'], $trx, false);
            }
        }

        $statusStr          = strtolower($trx['status'] ?? 'pending');
        $isSuccessOrPending = in_array(strtoupper($statusStr), ['BERHASIL', 'PENDING', 'PROSES'], true);

        // Identifikasi jalur transaksi
        $serverName  = $trx['server_name'] ?? ($trx['server_code'] ?? 'Server 1');
        $isDedicated = !empty($trx['is_personal_khfy']) || (stripos($serverName, 'Dedicated') !== false);

        echo json_encode([
            'status'     => $isSuccessOrPending,
            'trx_status' => strtoupper($statusStr),
            'message'    => 'Status Transaksi',
            'data'       => [
                'ref_id'       => $trx['refid_h2h'] ?? $r,
                'refid_server' => $trx['refid_pusat'] ?? '-',
                'kode'         => $trx['kode_produk'] ?? '-',
                'tujuan'       => $trx['target'] ?? '-',
                'harga'        => (int)($trx['harga'] ?? 0),
                'status_trx'   => $statusStr,
                'server'       => $serverName,
                'is_dedicated' => $isDedicated,
                'sn'           => clean_api_message($trx['sn'] ?? '-'),
                'keterangan'   => clean_api_message($trx['message'] ?? '-')
            ]
        ]);
        break;

    default:
        echo json_encode(['status' => false, 'message' => "Action '$action' tidak dikenal pada Central Gateway!"]);
        break;
}