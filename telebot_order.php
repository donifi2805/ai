<?php
// api/telebot_order.php - Dedicated Order, Catalog & ATM PIN Keypad Engine v5.1 (Atomic Balance Sync & Safe Restock Edition)
// Fitur: Dynamic Subfolder Gateway Resolver, Per-Downline Hierarchical Markup Engine, Paginasi 15 Produk, Filter Ketat XLAP,
//        Papan Tombol ATM PIN Keypad, Tombol Berwarna Bot API 9.4, Saldo Atomik & Memory State Synchronization,
//        Sensor Pesan Error H2H (Safe Restock), Internal Whitelist Bypass (X-Client-Secure: 1), Penanganan Transaksi Pending & Auto-Dispatch Notifikasi Downline,
//        TERMASUK: Sistem Cek & Bayar (Inquiry) 2-Tahap PPOB & Smart Naming.
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

// Helper Generator Tombol Berwarna Resmi (Bot API 9.4+)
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

// Helper Sensor & Masking Pesan Error Backend Pusat (Mencegah Bocornya Modal H2H ke Downline)
if (!function_exists('telebot_sanitize_error_message')) {
    function telebot_sanitize_error_message($msg) {
        $msg = trim((string)$msg);
        if (empty($msg)) {
            return 'admin belum restock harap hubungi admin';
        }

        $lower = strtolower($msg);
        // Tangkap pola pesan saldo H2H, saldo kurang di pusat, tagihan/modal, atau stok habis
        if (
            str_contains($lower, 'saldo ppob') ||
            str_contains($lower, 'saldo h2h') ||
            str_contains($lower, 'saldo anda tidak') ||
            str_contains($lower, 'saldo tidak cukup') ||
            str_contains($lower, 'saldo tidak mencukupi') ||
            str_contains($lower, 'saldo kurang') ||
            str_contains($lower, 'insufficient') ||
            str_contains($lower, 'tagihan/harga') ||
            str_contains($lower, 'harga modal') ||
            str_contains($lower, 'limit saldo') ||
            str_contains($lower, 'out of stock') ||
            str_contains($lower, 'stok habis') ||
            str_contains($lower, 'stok kosong')
        ) {
            return 'admin belum restock harap hubungi admin';
        }

        return $msg;
    }
}

// Helper Deteksi URL Sentral Gateway Dinamis (Mendukung Subfolder /h2h/ dll)
if (!function_exists('telebot_get_api_gateway_url')) {
    function telebot_get_api_gateway_url() {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                   (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
                   (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
        $protocol = $isHttps ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'] ?? 'dt17.store';
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        $baseDir = preg_replace('#/api$#i', '', $scriptDir);
        return $protocol . $host . ($baseDir ? $baseDir : '') . '/api.php';
    }
}

// Helper Sensor & Pengelompok Cerdas Varian Paket Data (Smart Sub-Filter Engine)
if (!function_exists('telebot_detect_data_subfilter')) {
    function telebot_detect_data_subfilter($p) {
        $kode = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? '')));
        $nama = strtolower(trim((string)($p['nama_produk'] ?? $p['nama'] ?? $p['name'] ?? '')));
        $full = $nama . ' ' . strtolower($kode);

        // 1. Harian & Mini (1-5 hari)
        if (
            preg_match('/(^|[^0-9a-z])(1|2|3|4|5)[ ]*(hr|hari|d|day)($|[^0-9a-z])/i', $full) ||
            preg_match('/(harian|mini|darurat|kaget|kilat)/i', $full)
        ) {
            return 'harian';
        }

        // 2. Mingguan (6-15 hari)
        if (
            preg_match('/(^|[^0-9a-z])(6|7|10|14|15)[ ]*(hr|hari|d|day)($|[^0-9a-z])/i', $full) ||
            preg_match('/(mingguan|seminggu|weekly)/i', $full)
        ) {
            return 'mingguan';
        }

        // 3. Combo, Sakti & Unlimited
        if (
            str_contains($full, 'combo') ||
            str_contains($full, 'sakti') ||
            str_contains($full, 'unlimited') ||
            str_contains($full, 'freedom') ||
            str_contains($full, 'aigo') ||
            str_contains($full, 'internetmax') ||
            str_contains($full, 'gigamax') ||
            str_contains($full, 'omg') ||
            str_contains($full, 'hotrod') ||
            str_contains($full, 'xtra') ||
            str_contains($full, 'akrab')
        ) {
            return 'combo';
        }

        // 4. Khusus / Malam / Add-on / Sosmed
        if (
            str_contains($full, 'malam') ||
            str_contains($full, 'midnight') ||
            str_contains($full, 'youtube') ||
            str_contains($full, 'tiktok') ||
            str_contains($full, 'sosmed') ||
            str_contains($full, 'nonton') ||
            str_contains($full, 'game') ||
            str_contains($full, 'booster') ||
            str_contains($full, 'belajar') ||
            str_contains($full, 'topping')
        ) {
            return 'addon';
        }

        // 5. Bulanan / Reguler (30 hari / sebulan / default kuota bulanan)
        if (
            preg_match('/(^|[^0-9a-z])(28|30|60|90)[ ]*(hr|hari|d|day)($|[^0-9a-z])/i', $full) ||
            preg_match('/(bulanan|sebulan|monthly|reguler|prime|pure)/i', $full) ||
            str_contains($full, 'gb')
        ) {
            return 'bulanan';
        }

        return 'lainnya';
    }
}

if (!function_exists('telebot_get_subfilter_label')) {
    function telebot_get_subfilter_label($key) {
        $labels = [
            'all'      => 'Semua Varian',
            'harian'   => '⚡ Harian & Mini (1-5 Hari)',
            'mingguan' => '📅 Mingguan (7-14 Hari)',
            'bulanan'  => '📦 Bulanan & Reguler (30 Hari)',
            'combo'    => '🔥 Combo & Unlimited',
            'addon'    => '🌙 Khusus, Malam & Add-on',
            'lainnya'  => '📁 Varian Lainnya'
        ];
        return $labels[$key] ?? 'Semua Varian';
    }
}

// Helper Deteksi Produk Bebas Nominal (Sesuai Patokan index.php)
if (!function_exists('telebot_is_bebas_nominal')) {
    function telebot_is_bebas_nominal($kode, $nama = '', $filter = '') {
        $c = strtoupper(trim((string)$kode));
        $n = strtoupper(trim((string)$nama));
        $f = strtoupper(trim((string)$filter));
        return (str_contains($c, 'BBS') || $c === 'PLNBBS' || str_contains($n, 'BEBAS NOMINAL') || $f === 'NOMINAL BEBAS');
    }
}

// Helper Generator Papan Tombol ATM Numpad
if (!function_exists('telebot_build_numpad_keyboard')) {
    function telebot_build_numpad_keyboard($prefix, $backAction = 'wz_cancel', $submitAction = 'kp_ok', $canSubmit = false) {
        $keyboard = [
            [
                make_btn('1', "{$prefix}:1", 'primary'),
                make_btn('2', "{$prefix}:2", 'primary'),
                make_btn('3', "{$prefix}:3", 'primary')
            ],
            [
                make_btn('4', "{$prefix}:4", 'primary'),
                make_btn('5', "{$prefix}:5", 'primary'),
                make_btn('6', "{$prefix}:6", 'primary')
            ],
            [
                make_btn('7', "{$prefix}:7", 'primary'),
                make_btn('8', "{$prefix}:8", 'primary'),
                make_btn('9', "{$prefix}:9", 'primary')
            ],
            [
                make_btn('⌫ Hapus', "{$prefix}:del", 'danger'),
                make_btn('0', "{$prefix}:0", 'primary'),
                make_btn('C Reset', "{$prefix}:clr", 'danger')
            ]
        ];

        $submitBtn = $canSubmit
            ? make_btn('✅ Lanjut / OK', $submitAction, 'success')
            : make_btn('⚪ Ketik Nomor...', 'noop', 'primary');

        $keyboard[] = [$submitBtn];
        $keyboard[] = [make_btn('🏠 Batalkan Transaksi', $backAction, 'danger')];

        return ['inline_keyboard' => $keyboard];
    }
}

// Helper Deteksi Kode Cek Nama E-Wallet (Sesuai Patokan index.php)
if (!function_exists('telebot_get_emoney_cek_code')) {
    function telebot_get_emoney_cek_code($kode, $nama = '', $filter = '') {
        $txt = strtoupper(trim((string)$kode) . ' ' . trim((string)$nama) . ' ' . trim((string)$filter));
        if (str_contains($txt, 'DANA') || str_starts_with($txt, 'BBSD')) return 'CEKD';
        if (str_contains($txt, 'GOPAY') || str_contains($txt, 'GOJEK') || str_starts_with($txt, 'BBSG')) return 'CEKGJK';
        if (str_contains($txt, 'GRAB')) return 'CEKGRB';
        if (str_contains($txt, 'LINKAJA') || str_contains($txt, 'LINK') || str_starts_with($txt, 'BBSTC')) return 'CEKLINK';
        if (str_contains($txt, 'OVO') || str_starts_with($txt, 'BBSOVO')) return 'CEKOVO';
        if (str_contains($txt, 'SHOPEE') || str_starts_with($txt, 'BBSSH') || str_starts_with($txt, 'INQSHOPEE')) return 'CEKSHP';
        if (str_contains($txt, 'ISAKU') || str_contains($txt, 'I.SAKU') || str_contains($txt, 'SAKU') || str_starts_with($txt, 'BBSAKU')) return 'CEKISAKU';
        return null;
    }
}

// Helper Parser SN Respons E-Wallet (Mengekstrak Nama Pemilik Akun)
if (!function_exists('telebot_parse_emoney_sn')) {
    function telebot_parse_emoney_sn($rawSn, $targetNo = '') {
        $str = trim((string)$rawSn);
        if (empty($str)) return null;
        if (preg_match('/akan diproses|sedang diproses|menunggu/i', $str) && !str_contains($str, '/')) {
            return null;
        }
        if (preg_match('/SN\s*[:.]\s*(.*)/i', $str, $mSn)) {
            $str = trim($mSn[1]);
        }
        $nama = '';
        $parts = explode('/', $str);
        foreach ($parts as $p) {
            $item = trim($p);
            if (preg_match('/^NAMA\s*[:=]\s*(.+)/i', $item, $mName)) {
                $nama = trim($mName[1]);
                break;
            }
        }
        if (empty($nama)) {
            if (preg_match('/(?:NAMA|AN|A\/N)\s*[:.]?\s*([A-Za-z0-9\s.]+?)(?:\/|$)/i', $str, $m)) {
                $nama = trim($m[1]);
            } elseif (count($parts) >= 2 && !str_contains($parts[1], ':')) {
                $nama = trim($parts[1]);
            }
        }
        return $nama ? trim($nama) : null;
    }
}

// Helper Live Request Inquiry Nama Akun E-Wallet ke Central Gateway (Dengan Auto-Polling & Fallback API Key)
if (!function_exists('telebot_check_emoney_name')) {
    function telebot_check_emoney_name($cekCode, $targetNo, $ownerApiKey) {
        $activeApiKey = trim((string)$ownerApiKey);
        if (empty($activeApiKey) && function_exists('get_users_data')) {
            $allUsers = get_users_data();
            foreach ($allUsers as $u) {
                if (($u['role'] ?? '') === 'admin' && !empty($u['api_key'])) {
                    $activeApiKey = $u['api_key'];
                    break;
                }
            }
        }

        $apiUrl = telebot_get_api_gateway_url();
        $refIdCek = 'CEK_' . $cekCode . '_' . date('YmdHis') . '_' . rand(100, 999);
        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'action'      => 'order',
                'api'         => 'api4',
                'kode_produk' => $cekCode,
                'target'      => $targetNo,
                'refid'       => $refIdCek,
                'api_key'     => $activeApiKey
            ]),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-API-KEY: ' . $activeApiKey,
                'X-Client-Secure: 1'
            ],
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $resRaw = curl_exec($ch);
        curl_close($ch);
        $json = json_decode($resRaw, true);
        if (!$json) return null;

        $rawSn = $json['data']['sn'] ?? ($json['sn'] ?? ($json['data']['message'] ?? ($json['message'] ?? '')));
        $parsedName = telebot_parse_emoney_sn($rawSn, $targetNo);
        if (!empty($parsedName)) {
            return $parsedName;
        }

        // Auto-Polling Status Cek Nama (Sesuai Pola index.php)
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            usleep(1200000);
            $chPoll = curl_init($apiUrl);
            curl_setopt_array($chPoll, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode([
                    'action'  => 'status',
                    'api'     => 'api4',
                    'refid'   => $refIdCek,
                    'api_key' => $activeApiKey
                ]),
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'X-API-KEY: ' . $activeApiKey,
                    'X-Client-Secure: 1'
                ],
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false
            ]);
            $pollRaw = curl_exec($chPoll);
            curl_close($chPoll);
            $pollJson = json_decode($pollRaw, true);
            if ($pollJson) {
                $pollSn = $pollJson['data']['sn'] ?? ($pollJson['sn'] ?? ($pollJson['data']['message'] ?? ($pollJson['message'] ?? '')));
                $pollName = telebot_parse_emoney_sn($pollSn, $targetNo);
                if (!empty($pollName)) {
                    return $pollName;
                }
            }
        }
        return null;
    }
}

// ========================================================================
// 1. ENGINE PRODUK & FILTER XLAP
// ========================================================================
if (!function_exists('fetch_bot_products_cached')) {
    function fetch_bot_products_cached($botDir, $server, $ownerApiKey, $forceRefresh = false) {
        $cacheFile = $botDir . "/cache_prod_{$server}.json";
        if (!$forceRefresh && file_exists($cacheFile) && (time() - @filemtime($cacheFile) < 45)) {
            $cached = json_decode(@file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached)) return $cached;
        }

        // Fallback API Key jika akun bot baru belum terisi API Key pribadi
        $activeApiKey = trim((string)$ownerApiKey);
        if (empty($activeApiKey) && function_exists('get_users_data')) {
            $allUsers = get_users_data();
            foreach ($allUsers as $u) {
                if (($u['role'] ?? '') === 'admin' && !empty($u['api_key'])) {
                    $activeApiKey = $u['api_key'];
                    break;
                }
            }
        }

        $apiUrl = telebot_get_api_gateway_url();
        $url = $apiUrl . "?action=list&api={$server}&api_key=" . urlencode($activeApiKey);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'X-API-KEY: ' . $activeApiKey,
                'X-Client-Secure: 1'
            ]
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $json = json_decode($raw, true);
        $products = $json['data'] ?? [];

        // Fallback langsung ke file cache internal jika cURL loopback server kosong
        if (empty($products) && $server === 'api4') {
            $cacheP4 = dirname(__DIR__) . '/data_private/cache_produk_api4.json';
            if (file_exists($cacheP4)) {
                $p4Data = json_decode(@file_get_contents($cacheP4), true);
                if (isset($p4Data['data']) && is_array($p4Data['data'])) {
                    $products = $p4Data['data'];
                }
            }
        }

        $cleanProducts = [];
        if (is_array($products)) {
            foreach ($products as $p) {
                if (!is_array($p)) continue;
                $kodeUpper = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? '')));
                $nama = trim((string)($p['nama_produk'] ?? $p['nama'] ?? $p['name'] ?? ''));
                
                // BLOKIR KETAT: Awalan XLAP disembunyikan sepenuhnya dari bot downline
                if (str_starts_with($kodeUpper, 'XLAP')) {
                    continue;
                }

                // Sembunyikan produk Bayar PPOB 2-Step
                $isByuOrBeliLangsung = str_starts_with($kodeUpper, 'BYU') || str_starts_with($kodeUpper, 'VBYU') || str_starts_with($kodeUpper, 'BBS') || str_starts_with($kodeUpper, 'BNI') || str_starts_with($kodeUpper, 'BSAF') || str_starts_with($kodeUpper, 'BEIN') || str_starts_with($kodeUpper, 'BERITA') || str_starts_with($kodeUpper, 'BELI');
                $type = strtolower(trim((string)($p['type'] ?? '')));
                $isHiddenBayar = !$isByuOrBeliLangsung && ($type === 'payment' || (str_starts_with($kodeUpper, 'B') && strlen($kodeUpper) > 3) || str_contains($kodeUpper, 'BYR'));
                
                if ($isHiddenBayar) {
                    continue;
                }

                // Sembunyikan Produk Cek Akun E-Wallet / Cek Nama dari Katalog Downline
                $jProdItem = strtolower(trim((string)($p['jenis_produk'] ?? ($p['raw']['jenis_produk'] ?? ''))));
                $isCekNamaItem = ($jProdItem === 'ceknama' || str_starts_with($kodeUpper, 'CEK'));
                if ($isCekNamaItem) {
                    continue;
                }
                // Smart Naming Cek&Bayar Tagihan PPOB
                $isPPOBTagihan = ($jProdItem === 'cek&bayar' || (str_starts_with($kodeUpper, 'C') && strlen($kodeUpper) >= 4 && !str_starts_with($kodeUpper, 'COMBO') && !str_starts_with($kodeUpper, 'CODM') && !str_starts_with($kodeUpper, 'CPSBB') && !preg_match('/^C\d+BB$/', $kodeUpper)) || str_starts_with($kodeUpper, 'INQ'));

                if ($isPPOBTagihan) {
                    if (preg_match('/^cek\s+tagihan\s+/i', $nama)) {
                        $nama = preg_replace('/^cek\s+tagihan\s+/i', "Cek&Bayar ", $nama);
                    } else if (preg_match('/^cek\s+/i', $nama)) {
                        $nama = preg_replace('/^cek\s+/i', "Cek&Bayar ", $nama);
                    } else if (!str_contains(strtolower($nama), "cek&bayar")) {
                        $nama = "Cek&Bayar " . $nama;
                    }
                    if (isset($p['nama_produk'])) $p['nama_produk'] = $nama;
                    if (isset($p['nama'])) $p['nama'] = $nama;
                    if (isset($p['name'])) $p['name'] = $nama;
                }

                $cleanProducts[] = $p;
            }
        }

        if (!empty($cleanProducts)) {
            @file_put_contents($cacheFile, json_encode($cleanProducts, JSON_UNESCAPED_SLASHES));
        }
        return $cleanProducts;
    }
}

if (!function_exists('telebot_get_api4_clustering')) {
    function telebot_get_api4_clustering($item) {
        $rawF = strtoupper(trim((string)($item['filter'] ?? $item['kategori'] ?? $item['category'] ?? '')));
        $rawSub = strtoupper(trim((string)($item['subfilter'] ?? $item['sub_filter'] ?? $item['kode_provider'] ?? '')));
        $nama = trim((string)($item['nama_produk'] ?? $item['nama'] ?? $item['name'] ?? ''));
        $kode = strtoupper(trim((string)($item['kode_produk'] ?? $item['kode'] ?? $item['code'] ?? '')));
        $namaUpper = strtoupper($nama);
        $fullTxt = $namaUpper . ' ' . $kode . ' ' . $rawF . ' ' . $rawSub;

        $category = 'Tagihan Bulanan';
        $provider = 'Umum';

        // 1. E-TOLL & KARTU DIGITAL (Direspon pusat tercatat dalam filter TOKEN PLN)
        if (
            str_starts_with($kode, 'MAN') || str_contains($namaUpper, 'EMONEY') || str_contains($namaUpper, 'E-MONEY') ||
            str_starts_with($kode, 'EBRI') || str_contains($namaUpper, 'BRIZZI') ||
            str_starts_with($kode, 'BNI') || str_contains($namaUpper, 'TAP CASH') || str_contains($namaUpper, 'TAPCASH') ||
            str_starts_with($kode, 'FLAZZ') || str_contains($namaUpper, 'FLAZZ')
        ) {
            $category = 'E-Money';
            if (str_starts_with($kode, 'MAN') || str_contains($namaUpper, 'MANDIRI')) $provider = 'Mandiri E-Money';
            elseif (str_starts_with($kode, 'EBRI') || str_contains($namaUpper, 'BRIZZI')) $provider = 'BRI Brizzi';
            elseif (str_starts_with($kode, 'BNI') || str_contains($namaUpper, 'TAP CASH') || str_contains($namaUpper, 'TAPCASH')) $provider = 'BNI TapCash';
            elseif (str_starts_with($kode, 'FLAZZ') || str_contains($namaUpper, 'FLAZZ')) $provider = 'BCA Flazz';
            else $provider = 'E-Toll';
            return ['category' => $category, 'provider' => $provider];
        }

        // 2. TOKEN LISTRIK (PLN PRABAYAR)
        if ($rawF === 'TOKEN PLN' || (str_starts_with($kode, 'PLN') && !str_starts_with($kode, 'C') && !str_starts_with($kode, 'B') && !str_contains($namaUpper, 'TAGIHAN') && !str_contains($namaUpper, 'PASCA'))) {
            $category = 'Token Listrik';
            if (str_starts_with($kode, 'PLNP') || str_contains($namaUpper, 'PROMO')) $provider = 'PLN Promo';
            elseif (str_starts_with($kode, 'PLNB') || str_contains($namaUpper, 'H2H')) $provider = 'PLN H2H';
            elseif (str_starts_with($kode, 'PLNF') || str_contains($namaUpper, 'FULL REPLY')) $provider = 'PLN Full Reply';
            else $provider = 'PLN Reguler';
            return ['category' => $category, 'provider' => $provider];
        }

        // 3. E-MONEY, DOMPET DIGITAL & NOMINAL BEBAS
        if ($rawF === 'DOMPET DIGITAL' || $rawF === 'NOMINAL BEBAS' || str_starts_with($kode, 'BBS') || str_contains($namaUpper, 'BEBAS NOMINAL') || in_array($kode, ['CTRF', 'BTRF', 'INQSHOPEE'])) {
            $category = 'E-Money';
            if (str_contains($fullTxt, 'DANA')) $provider = 'DANA';
            elseif (str_contains($fullTxt, 'GOPAY') || str_contains($fullTxt, 'GOJEK') || str_starts_with($kode, 'GJK') || str_starts_with($kode, 'GJD') || str_starts_with($kode, 'GPY')) $provider = 'GoPay';
            elseif (str_contains($fullTxt, 'SHOPEE') || str_starts_with($kode, 'SHP') || str_starts_with($kode, 'SHOPDR') || str_starts_with($kode, 'SHOPE')) $provider = 'ShopeePay';
            elseif (str_contains($fullTxt, 'OVO') || str_starts_with($kode, 'NOVO')) $provider = 'OVO';
            elseif (str_contains($fullTxt, 'LINKAJA') || str_contains($fullTxt, 'LINK AJA') || str_starts_with($kode, 'LINK') || str_starts_with($kode, 'LJAE')) $provider = 'LinkAja';
            elseif (str_contains($fullTxt, 'ISAKU') || str_contains($fullTxt, 'I.SAKU') || str_contains($fullTxt, 'SAKU')) $provider = 'iSaku';
            elseif (str_contains($fullTxt, 'MAXIM')) $provider = 'Maxim';
            elseif (str_contains($fullTxt, 'GRAB') || str_starts_with($kode, 'GRB') || str_starts_with($kode, 'GRD') || str_starts_with($kode, 'VGRAB')) $provider = 'Grab';
            elseif (str_contains($fullTxt, 'ASTRAPAY') || str_starts_with($kode, 'ASPY')) $provider = 'AstraPay';
            elseif (str_contains($fullTxt, 'KASPRO') || str_starts_with($kode, 'KASP')) $provider = 'KasPro';
            elseif (str_contains($fullTxt, 'DOKU')) $provider = 'Doku';
            elseif (str_contains($fullTxt, 'INDRIVER') || str_starts_with($kode, 'INDR')) $provider = 'InDriver';
            elseif (str_starts_with($kode, 'BBSVA')) $provider = 'Virtual Account';
            elseif (str_starts_with($kode, 'REV')) $provider = 'Redeem Voucher';
            elseif (str_contains($kode, 'TRF') || str_contains($namaUpper, 'TRANSFER UANG')) $provider = 'Transfer Uang';
            else $provider = 'E-Wallet Lainnya';
            return ['category' => $category, 'provider' => $provider];
        }

        // 4. AIR PDAM
        if ($rawF === 'AIR PDAM' || str_starts_with($kode, 'CPAM') || str_starts_with($kode, 'BPAM') || str_contains($namaUpper, 'PDAM') || str_contains($namaUpper, 'PAM ')) {
            $category = 'PDAM';
            if (preg_match('/surabaya|sidoarjo|malang|gresik|mojokerto|jember|banyuwangi|kediri|blitar|bojonegoro|tuban|lamongan|madiun|magetan|ngawi|ponorogo|pacitan|nganjuk|jombang|lumajang|probolinggo|pasuruan|bondowoso|situbondo|bangkalan|sampang|pamekasan|sumenep|trenggalek|tulungagung|batu/i', $fullTxt)) {
                $provider = 'Jawa Timur';
            } elseif (preg_match('/semarang|solo|surakarta|magelang|salatiga|pekalongan|tegal|banyumas|cilacap|purbalingga|banjarnegara|kebumen|purworejo|wonosobo|boyolali|klaten|sukoharjo|wonogiri|karanganyar|sragen|grobogan|blora|rembang|pati|kudus|jepara|demak|kendal|batang|pemalang|brebes|yogyakarta|sleman|bantul|gunung\s*kidul|kulon\s*progo/i', $fullTxt)) {
                $provider = 'Jawa Tengah & DIY';
            } elseif (preg_match('/bandung|bogor|bekasi|depok|cimahi|cirebon|sukabumi|tasikmalaya|banjar|garut|indramayu|karawang|kuningan|majalengka|pangandaran|purwakarta|subang|sumedang|ciamis|cianjur|tangerang|serang|cilegon|lebak|pandeglang|jakarta|aetra|palyja|bsd|hytien/i', $fullTxt)) {
                $provider = 'Jawa Barat, Banten & DKI';
            } elseif (preg_match('/medan|binjai|padang|pekanbaru|batam|palembang|lampung|jambi|bengkulu|aceh|asahan|dairi|karo|labuhan|langkat|mandailing|nias|samosir|serdang|tapanuli|toba|tebing\s*tinggi|sibolga|tanjung\s*balai|pematang|agam|banyuasin|lahat|muara\s*enim|oku|solok|bukittinggi|lubuk|prabumulih|sabang|bungo|merangin|sarolangun|sijunjung|simalungun|riau|natuna|kampar|dumai|karimun/i', $fullTxt)) {
                $provider = 'Sumatera';
            } elseif (preg_match('/pontianak|banjarmasin|balikpapan|samarinda|palangkaraya|tarakan|balangan|mempawah|barabai|pangkalan|kubu\s*raya|sekadau|tabalong|tenggarong|banjar\s*baru|bontang|singkawang|melawi|sambas|paser|hulu\s*sungai|bengkayang|berau|barito|banjar|kapuas|ketapang|kutai|malinau|katingan|sampit|sanggau|sintang|tapin|penajam|nunukan|bulungan|lamandau|seruyan|tanah\s*bumbu|sukamara|tanah\s*laut|gunung\s*mas|landak|tana\s*tidung/i', $fullTxt)) {
                $provider = 'Kalimantan';
            } elseif (preg_match('/makassar|manado|palu|kendari|gorontalo|bone|barru|donggala|gowa|luwu|mamuju|maros|polewali|takalar|sinjai|wajo|bitung|pare|palopo|boalemo|enrekang|tomohon|kima|buton|kolaka|bombana|sangihe|poso|tojo|mongondow|pangkajene|pinrang|toraja|jeneponto|minahasa|banggai|selayar|majene|bantaeng|sidrap/i', $fullTxt)) {
                $provider = 'Sulawesi';
            } elseif (preg_match('/bali|denpasar|badung|bangli|buleleng|klungkung|jembrana|gianyar|tabanan|karangasem|lombok|mataram|sumbawa|bima|dompu|kupang|manggarai|sikka|timor|sumba|belu|ende|flores|lembata|ngada|rote/i', $fullTxt)) {
                $provider = 'Bali & Nusa Tenggara';
            } elseif (preg_match('/jayapura|sorong|biak|papua|ambon|ternate|halmahera|maluku|sula|tanimbar|buru/i', $fullTxt)) {
                $provider = 'Maluku & Papua';
            } else {
                $provider = 'Wilayah Lainnya';
            }
            return ['category' => $category, 'provider' => $provider];
        }

        // 5. PAJAK PBB & DAERAH
        if ($rawF === 'TAGIHAN PBB' || str_starts_with($kode, 'CPBB') || str_starts_with($kode, 'BPBB') || str_contains($namaUpper, 'PBB ') || str_contains($namaUpper, 'PAJAK DAERAH') || str_contains($namaUpper, 'RETRIBUSI')) {
            $category = 'Pajak PBB';
            if (preg_match('/jatim|jember|ponorogo|situbondo|tulungagung|mojokerto|sidoarjo|batu|blitar|kediri|malang|probolinggo|bojonegoro|surabaya|gresik|jombang|nganjuk|tuban|banyuwangi|bondowoso|lamongan|lumajang|madiun|magetan|ngawi|pacitan|pamekasan|pasuruan|sumenep|trenggalek|bangkalan/i', $fullTxt)) {
                $provider = 'Jawa Timur';
            } elseif (preg_match('/jateng|semarang|solo|surakarta|magelang|salatiga|pekalongan|tegal|banjarnegara|bantul|banyumas|batang|blora|boyolali|brebes|cilacap|demak|grobogan|gunungkidul|jepara|karanganyar|kebumen|kendal|klaten|kudus|kulon\s*progo|pati|pemalang|purbalingga|purworejo|rembang|sleman|sragen|sukoharjo|temanggung|wonogiri|wonosobo|yogyakarta/i', $fullTxt)) {
                $provider = 'Jawa Tengah & DIY';
            } elseif (preg_match('/jabar|dki|jakarta|bandung|bekasi|bogor|ciamis|cianjur|cirebon|karawang|kuningan|lebak|serang|subang|sukabumi|sumedang|tangerang|banjar|cilegon|cimahi|depok|tasikmalaya|garut|indramayu|majalengka|pandeglang|pangandaran|purwakarta/i', $fullTxt)) {
                $provider = 'Jawa Barat, Banten & DKI';
            } elseif (preg_match('/asahan|batu\s*bara|dairi|deli\s*serdang|karo|labuhan|langkat|mandailing|nias|padang\s*lawas|pakpak|samosir|serdang|tapanuli|toba|binjai|medan|padangsidempuan|pematang|sibolga|tanjungbalai|tebing\s*tinggi|lampung|pesawaran|pringsewu|way\s*kanan|oku|palembang|pangkal|humbang|jambi|lahat|empat\s*lawang|tulang\s*bawang|musi|banyuasin|prabumulih|mesuji|pesisir|rejang|bengkulu|merangin|lhokseumawe|nagan|mukomuko|kaur|kepahiang|lebong|seluma|gunungsitoli|bangka/i', $fullTxt)) {
                $provider = 'Sumatera';
            } elseif (preg_match('/balangan|banjar|barito|hulu\s*sungai|kotabaru|kubu\s*raya|tabalong|tenggarong|banjarbaru|banjarmasin|singkawang|bengkayang|mempawah|berau|kutai|mahakam|paser|balikpapan|bontang|samarinda|bulungan|malinau|penajam|tana\s*tidung|tarakan|nunukan|ketapang|landak|sambas|sintang|kotawaringin|pontianak|sekadau|gunung\s*mas/i', $fullTxt)) {
                $provider = 'Kalimantan';
            } elseif (preg_match('/bantaeng|barru|bone|bulukumba|enrekang|gowa|jeneponto|luwu|majene|mamasa|mamuju|maros|pangkep|pasangkayu|polewali|sidrap|sinjai|soppeng|takalar|tana\s*toraja|toraja|wajo|palopo|parepare|makassar|kendari|baubau|konawe|pinrang|selayar|pangkajene|kolaka|bombana|buton|wakatobi|muna|palu|parigi|mongondow|bitung|sangihe|manado|kotamobagu|toli/i', $fullTxt)) {
                $provider = 'Sulawesi';
            } elseif (preg_match('/klungkung|tabanan|karangasem|jembrana|gianyar|buleleng|badung|bangli|denpasar|dompu|lombok|bima|mataram|alor|belu|kupang|manggarai|ngada|rote|sikka|sumba|timor|ende|lembata|malaka/i', $fullTxt)) {
                $provider = 'Bali & Nusa Tenggara';
            } elseif (preg_match('/jayapura|jayawijaya|merauke|mimika|papua/i', $fullTxt)) {
                $provider = 'Maluku & Papua';
            } else {
                $provider = 'Wilayah Lainnya';
            }
            return ['category' => $category, 'provider' => $provider];
        }

        // 6. CICILAN & MULTIFINANCE
        if ($rawF === 'FINANCE' || str_starts_with($kode, 'CFNC') || str_starts_with($kode, 'BFNC') || str_starts_with($kode, 'CKREDIT') || str_starts_with($kode, 'BKREDIT') || str_starts_with($kode, 'CKSP') || str_starts_with($kode, 'BKSP') || str_starts_with($kode, 'CIPL') || str_starts_with($kode, 'BIPL') || str_starts_with($kode, 'CSAM') || str_starts_with($kode, 'BSAM') || str_starts_with($kode, 'CTILANG') || str_starts_with($kode, 'BTILANG')) {
            $category = 'Cicilan Kredit';
            if (str_starts_with($kode, 'CSAM') || str_starts_with($kode, 'BSAM') || str_contains($namaUpper, 'SAMSAT')) {
                $provider = 'Pajak Kendaraan (Samsat)';
            } elseif (str_starts_with($kode, 'CTILANG') || str_starts_with($kode, 'BTILANG') || str_contains($namaUpper, 'TILANG')) {
                $provider = 'E-Tilang';
            } elseif (str_starts_with($kode, 'CIPL') || str_starts_with($kode, 'BIPL') || str_contains($namaUpper, 'IPL ') || str_contains($namaUpper, 'RESIDENCE') || str_contains($namaUpper, 'APARTMENT')) {
                $provider = 'IPL Properti & Hunian';
            } elseif (str_starts_with($kode, 'CKSP') || str_starts_with($kode, 'BKSP') || str_contains($namaUpper, 'KSP') || str_contains($namaUpper, 'BPR') || str_contains($namaUpper, 'KOPERASI')) {
                $provider = 'Koperasi & BPR';
            } elseif (str_starts_with($kode, 'CKREDIT') || str_starts_with($kode, 'BKREDIT') || str_contains($namaUpper, 'PAYLATER') || str_contains($namaUpper, 'PINJAMAN') || str_contains($namaUpper, 'AKULAKU') || str_contains($namaUpper, 'KREDIVO') || str_contains($namaUpper, 'EASYCASH') || str_contains($namaUpper, 'SPINJAM') || str_contains($namaUpper, 'SPAYLATER') || str_contains($namaUpper, 'ADAKAMI') || str_contains($namaUpper, 'JULO')) {
                $provider = 'Pinjol & Paylater';
            } elseif (str_contains($namaUpper, 'KARTU KREDIT') || str_contains($kode, 'CKK') || str_contains($kode, 'BKK')) {
                $provider = 'Kartu Kredit';
            } else {
                $provider = 'Multifinance & Leasing';
            }
            return ['category' => $category, 'provider' => $provider];
        }

        // 7. VOUCHER GAME & DIGITAL
        if ($rawF === 'DIGITAL') {
            $category = 'Voucher Game';
            if (str_contains($fullTxt, 'MOBILE LEGEND') || str_starts_with($kode, 'DML') || str_starts_with($kode, 'ML')) $provider = 'Mobile Legends';
            elseif (str_contains($fullTxt, 'FREE FIRE') || str_starts_with($kode, 'FF')) $provider = 'Free Fire';
            elseif (str_contains($fullTxt, 'PUBG') || str_starts_with($kode, 'PUBG') || str_starts_with($kode, 'GPUBGM') || str_starts_with($kode, 'NSAF')) $provider = 'PUBG Mobile';
            elseif (str_contains($fullTxt, 'HONOR OF KING') || str_starts_with($kode, 'HOK')) $provider = 'Honor of Kings';
            elseif (str_contains($fullTxt, 'ROBLOX') || str_starts_with($kode, 'RBX') || str_starts_with($kode, 'RBUX')) $provider = 'Roblox';
            elseif (str_contains($fullTxt, 'CALL OF DUTY') || str_starts_with($kode, 'COD')) $provider = 'Call of Duty';
            elseif (str_contains($fullTxt, 'ARENA BREAKOUT') || str_starts_with($kode, 'AB')) $provider = 'Arena Breakout';
            elseif (str_contains($fullTxt, 'CLASH OF CLANS') || str_starts_with($kode, 'C8BB') || str_starts_with($kode, 'C5BB') || str_starts_with($kode, 'CPSBB') || preg_match('/^C\d+BB$/', $kode)) $provider = 'Clash of Clans';
            elseif (str_contains($fullTxt, 'CLASH ROYALE') || str_starts_with($kode, 'CR')) $provider = 'Clash Royale';
            elseif (str_contains($fullTxt, 'MAGIC CHESS') || str_starts_with($kode, 'MCG')) $provider = 'Magic Chess';
            elseif (str_contains($fullTxt, 'DELTA COINS') || str_starts_with($kode, 'GGDF')) $provider = 'Delta Force';
            elseif (str_contains($fullTxt, 'LOKAPALA') || str_starts_with($kode, 'INLP')) $provider = 'Lokapala';
            elseif (str_contains($fullTxt, 'SPEED DRIFTER') || str_starts_with($kode, 'SPEED')) $provider = 'Speed Drifter';
            elseif (str_contains($fullTxt, 'WEREWOLF') || str_starts_with($kode, 'INWW')) $provider = 'Werewolf';
            elseif (str_contains($fullTxt, 'POINT BLANK') || str_starts_with($kode, 'PB') || str_starts_with($kode, 'VPB')) $provider = 'Point Blank';
            elseif (str_contains($fullTxt, 'AOV') || str_starts_with($kode, 'AOV')) $provider = 'AOV';
            elseif (str_contains($fullTxt, 'ONE PUNCH MAN') || str_starts_with($kode, 'OPMAF')) $provider = 'One Punch Man';
            elseif (str_contains($fullTxt, 'ZEPETO') || str_starts_with($kode, 'ZP')) $provider = 'Zepeto';
            elseif (str_contains($fullTxt, 'BLOOD STRIKE') || str_starts_with($kode, 'BSAF')) $provider = 'Blood Strike';
            elseif (str_contains($fullTxt, 'FC MOBILE') || str_starts_with($kode, 'FMAF')) $provider = 'FC Mobile';
            elseif (str_contains($fullTxt, 'LIFE AFTER') || str_starts_with($kode, 'LIFEAF')) $provider = 'Life After';
            elseif (str_contains($fullTxt, 'GEMSCOOL') || str_starts_with($kode, 'VGC')) $provider = 'Gemscool';
            elseif (str_contains($fullTxt, 'STEAM') || str_starts_with($kode, 'GVSM')) $provider = 'Steam Wallet';
            elseif (str_contains($fullTxt, 'GOOGLE PLAY') || str_starts_with($kode, 'VGPI') || str_starts_with($kode, 'GPUS') || str_starts_with($kode, 'GP10US')) $provider = 'Google Play';
            elseif (str_contains($fullTxt, 'UNIPIN') || str_starts_with($kode, 'VUNI')) $provider = 'UniPin';
            elseif (str_contains($fullTxt, 'RAZER GOLD') || str_starts_with($kode, 'RZRG')) $provider = 'Razer Gold';
            elseif (str_contains($fullTxt, 'VIDIO') || str_starts_with($kode, 'VIDIO')) $provider = 'Vidio';
            elseif (str_contains($fullTxt, 'GENFLIX') || str_starts_with($kode, 'GX')) $provider = 'Genflix';
            elseif (str_contains($fullTxt, 'WETV') || str_starts_with($kode, 'WETV')) $provider = 'WeTV';
            elseif (str_contains($fullTxt, 'SPOTIFY')) $provider = 'Spotify';
            elseif (str_contains($fullTxt, 'WIFI') || str_starts_with($kode, 'WIFI')) $provider = 'Wifi.id';
            elseif (str_contains($fullTxt, 'ALFAMART') || str_starts_with($kode, 'VBA')) $provider = 'Voucher Belanja';
            elseif (str_contains($fullTxt, 'INDOMARET') || str_starts_with($kode, 'VBI')) $provider = 'Voucher Belanja';
            elseif (str_starts_with($kode, 'EDC')) $provider = 'Mesin EDC';
            else $provider = 'Game & Digital Lainnya';
            return ['category' => $category, 'provider' => $provider];
        }

        // 8. CETAK VOUCHER & PERDANA
        if ($rawF === 'CETAK VOUCHER') {
            $category = 'Cetak Voucher';
            if (str_contains($fullTxt, 'TELKOMSEL') || str_contains($fullTxt, 'TSEL') || str_starts_with($kode, 'ATSL') || str_starts_with($kode, 'UVT') || str_starts_with($kode, 'SDSP')) $provider = 'Telkomsel';
            elseif (str_contains($fullTxt, 'INDOSAT') || str_contains($fullTxt, 'ISAT') || str_starts_with($kode, 'IVA') || str_starts_with($kode, 'IVF') || str_starts_with($kode, 'SPISTMW') || str_starts_with($kode, 'ACTISTMW') || str_starts_with($kode, 'CPI') || str_starts_with($kode, 'ACFM') || str_starts_with($kode, 'ACFB') || str_starts_with($kode, 'IVKSP')) $provider = 'Indosat';
            elseif (str_contains($fullTxt, 'AXIS') || str_starts_with($kode, 'CAM') || str_starts_with($kode, 'CAB') || str_starts_with($kode, 'CAD') || str_starts_with($kode, 'AXP') || str_starts_with($kode, 'TVK')) $provider = 'Axis';
            elseif (str_contains($fullTxt, 'XL') || str_starts_with($kode, 'UVX') || str_starts_with($kode, 'AVX') || str_starts_with($kode, 'XSP')) $provider = 'XL';
            elseif (str_contains($fullTxt, 'TRI') || str_contains($fullTxt, 'THREE') || str_starts_with($kode, 'AHJ') || str_starts_with($kode, 'AHK') || str_starts_with($kode, 'AHWJ') || str_starts_with($kode, 'ATJ') || str_starts_with($kode, 'ATK') || str_starts_with($kode, 'ATW') || str_starts_with($kode, 'APT') || str_starts_with($kode, 'CPT') || str_starts_with($kode, 'AVTH')) $provider = 'Tri';
            elseif (str_contains($fullTxt, 'SMARTFREN') || str_contains($fullTxt, 'SMART') || str_starts_with($kode, 'AVS') || str_starts_with($kode, 'APS') || str_starts_with($kode, 'AKSMUL')) $provider = 'Smartfren';
            elseif (str_contains($fullTxt, 'BYU') || str_contains($fullTxt, 'BY.U') || str_starts_with($kode, 'ACTBY') || str_starts_with($kode, 'BYUSP')) $provider = 'By.U';
            else $provider = 'All Operator';
            return ['category' => $category, 'provider' => $provider];
        }

        // 9. PAKET SMS & TELEPON
        if ($rawF === 'SMS TELEPON' || str_contains($rawF, 'SMS') || str_contains($rawF, 'TELEPON')) {
            $category = 'SMS & Telpon';
            if (str_contains($fullTxt, 'TELKOMSEL') || str_contains($fullTxt, 'TSEL') || str_starts_with($kode, 'SS') || str_starts_with($kode, 'ST') || str_starts_with($kode, 'BDTELP') || str_starts_with($kode, 'CEKSKT')) $provider = 'Telkomsel';
            elseif (str_contains($fullTxt, 'INDOSAT') || str_contains($fullTxt, 'ISAT') || str_starts_with($kode, 'ISM') || str_starts_with($kode, 'ITP') || str_starts_with($kode, 'ITLP')) $provider = 'Indosat';
            elseif (str_contains($fullTxt, 'AXIS') || str_starts_with($kode, 'AXDTLP')) $provider = 'Axis';
            elseif (str_contains($fullTxt, 'XL') || str_starts_with($kode, 'XTL') || str_starts_with($kode, 'XTA')) $provider = 'XL';
            elseif (str_contains($fullTxt, 'TRI') || str_contains($fullTxt, 'THREE') || str_starts_with($kode, 'TN') || str_starts_with($kode, 'TS')) $provider = 'Tri';
            elseif (str_contains($fullTxt, 'SMARTFREN') || str_contains($fullTxt, 'SMART') || str_starts_with($kode, 'SMDTL')) $provider = 'Smartfren';
            elseif (str_contains($fullTxt, 'BYU') || str_contains($fullTxt, 'BY.U') || str_starts_with($kode, 'BYUN')) $provider = 'By.U';
            else $provider = 'All Operator';
            return ['category' => $category, 'provider' => $provider];
        }

        // 10. PAKET DATA & KUOTA INTERNET
        $isDataQuotaFilter = str_starts_with($rawF, 'KUOTA') || $rawF === 'BULK TELKOMSEL' || $rawF === 'BULK CASHBACK';
        $isDataIndicator = str_contains($fullTxt, 'GB') || str_contains($fullTxt, 'MB') || str_contains($fullTxt, 'KUOTA') || str_contains($fullTxt, 'DATA') || str_contains($fullTxt, 'COMBO') || str_contains($fullTxt, 'UNLIMITED') || str_contains($fullTxt, 'ORBIT') || str_contains($fullTxt, 'FREEDOM') || str_contains($fullTxt, 'AIGO') || str_contains($fullTxt, 'BRONET');

        if ($isDataQuotaFilter || ($isDataIndicator && !str_contains($namaUpper, 'PULSA') && !str_contains($namaUpper, 'MASA AKTIF'))) {
            $category = 'Paket Data';
            if (str_contains($fullTxt, 'BYU') || str_contains($fullTxt, 'BY.U') || str_starts_with($kode, 'BYU') || str_starts_with($kode, 'VBYU')) $provider = 'By.U';
            elseif (str_contains($fullTxt, 'TELKOMSEL') || str_contains($fullTxt, 'TSEL') || str_starts_with($kode, 'SBD') || str_starts_with($kode, 'TD') || str_starts_with($kode, 'VTJ') || str_starts_with($kode, 'TOM') || str_starts_with($kode, 'TDO') || str_starts_with($kode, 'TJ') || str_starts_with($kode, 'JM') || str_starts_with($kode, 'JT') || str_starts_with($kode, 'SEL') || str_starts_with($kode, 'GUT') || str_starts_with($kode, 'KA') || str_starts_with($kode, 'TPM')) $provider = 'Telkomsel';
            elseif (str_contains($fullTxt, 'INDOSAT') || str_contains($fullTxt, 'ISAT') || str_contains($fullTxt, 'IM3') || str_starts_with($kode, 'ID') || str_starts_with($kode, 'IF') || str_starts_with($kode, 'VIDF') || str_starts_with($kode, 'FIB') || str_starts_with($kode, 'MC')) $provider = 'Indosat';
            elseif (str_contains($fullTxt, 'AXIS') || str_starts_with($kode, 'AX') || str_starts_with($kode, 'VXM') || str_starts_with($kode, 'AIGO') || str_starts_with($kode, 'ADH') || str_starts_with($kode, 'MGS') || str_starts_with($kode, 'MGM')) $provider = 'Axis';
            elseif (str_contains($fullTxt, 'XL') || str_starts_with($kode, 'XCA') || str_starts_with($kode, 'XCF') || str_starts_with($kode, 'XVIP') || str_starts_with($kode, 'XHS') || str_starts_with($kode, 'XBP') || str_starts_with($kode, 'XLM') || str_starts_with($kode, 'XFM') || str_starts_with($kode, 'XDU') || str_starts_with($kode, 'VXLM') || str_starts_with($kode, 'VXFM') || str_starts_with($kode, 'XDFM')) $provider = 'XL';
            elseif (str_contains($fullTxt, 'TRI') || str_contains($fullTxt, 'THREE') || str_starts_with($kode, 'TRH') || str_starts_with($kode, 'TDL') || str_starts_with($kode, 'TMD') || str_starts_with($kode, 'VHM') || str_starts_with($kode, 'VHB') || str_starts_with($kode, 'VAON')) $provider = 'Tri';
            elseif (str_contains($fullTxt, 'SMARTFREN') || str_contains($fullTxt, 'SMART') || str_starts_with($kode, 'SMD') || str_starts_with($kode, 'VSM') || str_starts_with($kode, 'SDN') || str_starts_with($kode, 'LOW') || str_starts_with($kode, 'SDG')) $provider = 'Smartfren';
            else $provider = 'Nasional';
            return ['category' => $category, 'provider' => $provider];
        }

        // 11. PULSA REGULER & TRANSFER
        if ($rawF === 'PULSA' || $rawF === 'PULSA TRANSFER' || str_contains($namaUpper, 'PULSA') || str_contains($namaUpper, 'MASA AKTIF')) {
            $category = 'Pulsa';
            if (str_contains($fullTxt, 'BYU') || str_contains($fullTxt, 'BY.U') || str_starts_with($kode, 'BYU')) $provider = 'By.U';
            elseif (str_contains($fullTxt, 'TELKOMSEL') || str_contains($fullTxt, 'TSEL') || str_starts_with($kode, 'S') || str_starts_with($kode, 'MAST')) $provider = 'Telkomsel';
            elseif (str_contains($fullTxt, 'INDOSAT') || str_contains($fullTxt, 'ISAT') || str_starts_with($kode, 'I') || str_starts_with($kode, 'IMSA')) $provider = 'Indosat';
            elseif (str_contains($fullTxt, 'AXIS') || str_starts_with($kode, 'A') || str_starts_with($kode, 'MASA')) $provider = 'Axis';
            elseif (str_contains($fullTxt, 'XL') || str_starts_with($kode, 'X') || str_starts_with($kode, 'MAXLA')) $provider = 'XL';
            elseif (str_contains($fullTxt, 'TRI') || str_contains($fullTxt, 'THREE') || str_starts_with($kode, 'T') || str_starts_with($kode, 'MSTH')) $provider = 'Tri';
            elseif (str_contains($fullTxt, 'SMARTFREN') || str_contains($fullTxt, 'SMART') || str_starts_with($kode, 'SM')) $provider = 'Smartfren';
            else $provider = 'All Operator';
            return ['category' => $category, 'provider' => $provider];
        }

        // 12. TAGIHAN PPOB & PASCABAYAR (PLN Pasca, BPJS, TV, Internet, Gas, HP Pasca)
        $category = 'Tagihan Bulanan';
        if (str_starts_with($kode, 'CPLA') || str_starts_with($kode, 'BPLA') || str_contains($namaUpper, 'TAGIHAN LISTRIK') || str_contains($namaUpper, 'PLN NON')) {
            $provider = 'PLN Pascabayar';
        } elseif (str_starts_with($kode, 'CBPJS') || str_starts_with($kode, 'BBPJS') || str_contains($namaUpper, 'BPJS')) {
            $provider = 'BPJS Kesehatan & Ketenagakerjaan';
        } elseif (str_starts_with($kode, 'CTEL') || str_starts_with($kode, 'BTEL') || str_contains($namaUpper, 'TELKOM') || str_contains($namaUpper, 'INDIHOME')) {
            $provider = 'Telkom & IndiHome';
        } elseif (str_contains($fullTxt, 'PGN') || str_contains($fullTxt, 'PERTAGAS') || str_starts_with($kode, 'TPGS')) {
            $provider = 'Gas PGN & Pertagas';
        } elseif (str_starts_with($kode, 'INQ') && (str_contains($fullTxt, 'KAI') || str_contains($fullTxt, 'PELNI') || str_contains($fullTxt, 'PESAWAT'))) {
            $provider = 'Tiket Perjalanan';
        } elseif (str_starts_with($kode, 'CTELP') || str_starts_with($kode, 'BTELP') || str_contains($namaUpper, 'PASCABAYAR')) {
            $provider = 'HP Pascabayar';
        } elseif (str_contains($fullTxt, 'FIRST MEDIA') || str_contains($fullTxt, 'BIZNET') || str_contains($fullTxt, 'BALI FIBER') || str_contains($fullTxt, 'XL HOME') || str_contains($fullTxt, 'XL SATU') || str_contains($fullTxt, 'MYREPUBLIC') || str_contains($fullTxt, 'MY REPUBLIC') || str_contains($fullTxt, 'CBN') || str_contains($fullTxt, 'ICONNET') || str_contains($fullTxt, 'COMET') || str_contains($fullTxt, 'HIFI') || str_starts_with($kode, 'CTVNET') || str_starts_with($kode, 'BTVNET')) {
            $provider = 'Internet & TV Kabel';
        } elseif (str_contains($fullTxt, 'K-VISION') || str_contains($fullTxt, 'KVISION') || str_contains($fullTxt, 'NEX PARABOLA') || str_contains($fullTxt, 'NEX') || str_contains($fullTxt, 'MNC VISION') || str_contains($fullTxt, 'INDOVISION') || str_contains($fullTxt, 'TRANSVISION') || str_contains($fullTxt, 'TOP TV') || str_contains($fullTxt, 'JAWARA') || str_contains($fullTxt, 'GARMEDIA') || str_starts_with($kode, 'KTV') || str_starts_with($kode, 'GRS') || str_starts_with($kode, 'CTV1') || str_starts_with($kode, 'BTV1') || str_starts_with($kode, 'JWR')) {
            $provider = 'TV Berlangganan';
        } elseif (str_starts_with($kode, 'CINSR') || str_starts_with($kode, 'BINSR') || str_contains($namaUpper, 'ASURANSI')) {
            $provider = 'Asuransi';
        } elseif (str_contains($kode, 'PJK') || str_contains($namaUpper, 'PAJAK DAN LAYANAN')) {
            $provider = 'Pajak & Penerimaan Negara';
        } else {
            $provider = $rawSub ?: 'Layanan Lainnya';
        }

        return [
            'category' => $category,
            'provider' => (string)$provider
        ];
    }
}

if (!function_exists('extract_bot_product_category')) {
    function extract_bot_product_category($item, $server) {
        $kode = strtoupper(trim((string)($item['kode'] ?? $item['kode_produk'] ?? $item['code'] ?? '')));
        $customCat = trim((string)($item['filter'] ?? $item['kategori'] ?? $item['category'] ?? ''));

        if ($server === 'api1') {
            if ($customCat && strtoupper($customCat) !== 'UMUM' && !str_starts_with($kode, 'XL') && !str_starts_with($kode, 'AX') && !str_starts_with($kode, 'AIGO')) {
                return $customCat;
            }
            if (str_starts_with($kode, 'XLA')) return 'Akrab Fresh (XLA)';
            if (str_starts_with($kode, 'XDA')) return 'Akrab (XDA)';
            if (str_starts_with($kode, 'XVIP')) return 'Akrab VIP (XVIP)';
            if (str_starts_with($kode, 'XCA')) return 'XL Combo (XCA)';
            if (str_starts_with($kode, 'XCF')) return 'XL Flex (XCF)';
            if (str_starts_with($kode, 'XLB')) return 'XL Booster (XLB)';
            if (str_starts_with($kode, 'AX') || str_starts_with($kode, 'AIGO')) return 'Axis AIGO';
            return $customCat ?: 'Akrab Lainnya';
        } elseif ($server === 'api2') {
            if ($customCat && strtoupper($customCat) !== 'UMUM' && stripos($customCat, 'kaje') === false) {
                return $customCat;
            }
            if (str_starts_with($kode, 'XLA')) return 'Akrab V2 - Fresh (XLA)';
            if (str_starts_with($kode, 'XVIP')) return 'Akrab V2 - VIP (XVIP)';
            if (str_starts_with($kode, 'XCA') || str_starts_with($kode, 'XCF')) return 'Akrab V2 - Combo/Flex';
            return 'Akrab V2 - Paket Data';
        } else {
            $clus = telebot_get_api4_clustering($item);
            return $clus['category'];
        }
    }
}

// ========================================================================
// 1.1 AUTO-DISPATCH NOTIFIKASI BACKGROUND KE DOWNLINE (DENGAN SENSOR ERROR)
// ========================================================================
if (!function_exists('telebot_notify_downline_trx_update')) {
    function telebot_notify_downline_trx_update($ownerDir, $refId, $newStatus, $newSn = '', $newMsg = '') {
        $botDir = $ownerDir . '/bot';
        $historyDir = $botDir . '/riwayat';
        $downlineDir = $botDir . '/downlines';
        $cleanRef = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$refId);
        $trxFile = $historyDir . '/' . $cleanRef . '.json';
        if (!file_exists($trxFile)) return false;

        $trx = json_decode(@file_get_contents($trxFile), true);
        if (!is_array($trx)) return false;

        $teleId = (string)($trx['tele_id'] ?? '');
        $oldStatus = strtoupper(trim((string)($trx['status'] ?? 'PENDING')));
        $newStatus = strtoupper(trim((string)$newStatus));
        $harga = (int)($trx['harga'] ?? 0);

        // Jika transaksi GAGAL: Kembalikan saldo downline secara atomik jika belum direfund
        if ($newStatus === 'GAGAL' && $oldStatus !== 'GAGAL' && empty($trx['is_refunded']) && $harga > 0) {
            if (function_exists('add_downline_balance')) {
                add_downline_balance($downlineDir, $teleId, $harga);
            }
            $trx['is_refunded'] = true;
        }

        $trx['status'] = $newStatus;
        if (!empty($newSn) && $newSn !== '-') {
            $trx['sn'] = $newSn;
        }
        if (!empty($newMsg)) {
            $trx['message'] = telebot_sanitize_error_message($newMsg);
        }
        $trx['updated_at'] = date('Y-m-d H:i:s');
        @file_put_contents($trxFile, json_encode($trx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        // Ambil konfigurasi token bot pemilik
        $cfgFile = $botDir . '/config.json';
        $botConfig = file_exists($cfgFile) ? json_decode(@file_get_contents($cfgFile), true) : [];
        $botToken = trim((string)($botConfig['bot_token'] ?? ''));
        $storeBrand = trim((string)($botConfig['bot_title'] ?? '')) ?: 'Store';

        if (!empty($botToken) && !empty($teleId)) {
            $stBadge = ($newStatus === 'BERHASIL') ? '✅ BERHASIL' : (($newStatus === 'GAGAL') ? '❌ GAGAL' : '⏳ PENDING');
            $notifyTxt = "╭─── [ 📢 <b>UPDATE STATUS TRANSAKSI</b> ] ───╮\n"
                       . "│ 🏪 Toko    : {$storeBrand}\n"
                       . "│ 📦 Produk  : <b>" . htmlspecialchars($trx['nama_produk'] ?? $trx['kode_produk'] ?? '-') . "</b>\n"
                       . "│ 🎯 Tujuan  : <code>" . htmlspecialchars($trx['target'] ?? '-') . "</code>\n"
                       . "│ 🆔 RefID   : <code>{$cleanRef}</code>\n"
                       . "│ 📊 Status  : <b>{$stBadge}</b>\n";

            if (!empty($trx['sn']) && $trx['sn'] !== '-') {
                $notifyTxt .= "│ 🏷️ SN / Resi: <code>" . htmlspecialchars($trx['sn']) . "</code>\n";
            }
            $notifyTxt .= "╰────────────────────────╯\n";

            if ($newStatus === 'BERHASIL') {
                $notifyTxt .= "\n🎉 <i>Pesanan Anda telah sukses diproses dan aktif. Terima kasih telah berbelanja!</i>";
            } elseif ($newStatus === 'GAGAL') {
                $cleanReason = telebot_sanitize_error_message($trx['message'] ?? 'admin belum restock harap hubungi admin');
                $notifyTxt .= "\n⚠️ <b>Alasan:</b> " . htmlspecialchars($cleanReason) . "\n💰 <i>Saldo sebesar Rp " . number_format($harga, 0, ',', '.') . " telah dikembalikan utuh (Refund Sukses).</i>";
            }

            $keyboard = [
                'inline_keyboard' => [
                    [make_btn('🧾 Lihat Struk Penjualan', "dl_struk:{$cleanRef}", 'primary')],
                    [make_btn('🛒 Beli Produk Lain', 'nav_buy_server', 'success')]
                ]
            ];

            if (function_exists('sendTeleApi')) {
                sendTeleApi('sendMessage', [
                    'chat_id'      => $teleId,
                    'parse_mode'   => 'HTML',
                    'text'         => $notifyTxt,
                    'reply_markup' => $keyboard
                ], $botToken);
            }
        }
        return true;
    }
}

// ========================================================================
// 2. ROUTER DISPATCHER ORDER, KATALOG & NUMPAD ATM KEYPAD
// ========================================================================
function telebot_handle_order_routing($text, $isCallback, $callbackId, $chatId, $messageId, $teleId, $downline, $botToken, $botTitle, $botMarkup, $ownerApiKey, $ownerAllowedApis, $botDir, $downlineDir, $historyDir, $stateDir) {
    $formattedSaldo = 'Rp ' . number_format((int)($downline['saldo'] ?? 0), 0, ',', '.');
    $downlineSaldo  = (int)($downline['saldo'] ?? 0);

    // ====================================================================
    // PENENTUAN MARKUP EFEKTIF PER-DOWNLINE (FALLBACK VS PRIBADI USER)
    // ====================================================================
    $effectiveMarkup = (isset($downline['custom_markup']) && $downline['custom_markup'] !== null && $downline['custom_markup'] !== '')
        ? max(0, (int)$downline['custom_markup'])
        : max(0, (int)$botMarkup);

    $isExecutingBuy = false;
    $doInquiry = false;
    $inqServer = '';
    $inqSku = '';
    $inqTarget = '';
    $inqName = '';

    // --------------------------------------------------------------------
    // CETAK STRUK PENJUALAN
    // --------------------------------------------------------------------
    if (str_starts_with($text, 'dl_struk:')) {
        $refId = trim(substr($text, 9));
        $f = $historyDir . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '', $refId) . '.json';
        if (file_exists($f)) {
            $t = json_decode(@file_get_contents($f), true);
            $strukMsg = "🧾 <b>STRUK PEMBELIAN RESMI</b>\n"
                      . "━━━━━━━━━━━━━━━━━━\n"
                      . "🏪 <b>Toko:</b> {$botTitle}\n"
                      . "📅 <b>Waktu:</b> " . ($t['created_at'] ?? date('Y-m-d H:i:s')) . " WIB\n"
                      . "🆔 <b>RefID:</b> <code>" . ($t['ref_id'] ?? '-') . "</code>\n"
                      . "📦 <b>Paket:</b> " . ($t['nama_produk'] ?? $t['kode_produk'] ?? '-') . "\n"
                      . "🎯 <b>Tujuan:</b> <code>" . ($t['target'] ?? '-') . "</code>\n"
                      . "🏷️ <b>SN:</b> <code>" . ($t['sn'] ?? '-') . "</code>\n"
                      . "💰 <b>Harga:</b> Rp " . number_format((int)($t['harga'] ?? 0), 0, ',', '.') . "\n"
                      . "📊 <b>Status:</b> SUKSES ✅\n"
                      . "━━━━━━━━━━━━━━━━━━\n"
                      . "🙏 <i>Terima kasih telah berbelanja!</i>";

            update_screen($chatId, $messageId, $strukMsg, [
                'inline_keyboard' => [
                    [make_btn('🛒 Beli Produk Lain', 'nav_buy_server', 'success')],
                    [make_btn('🏠 Kembali ke Menu', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, $isCallback);
            return true;
        }
    }

    // --------------------------------------------------------------------
    // CEK STATUS TRANSAKSI DOWNLINE LANGSUNG KE PUSAT (dl_chk:*)
    // --------------------------------------------------------------------
    if (str_starts_with($text, 'dl_chk:')) {
        $refId = trim(substr($text, 7));
        $cleanRef = preg_replace('/[^a-zA-Z0-9_-]/', '', $refId);
        $trxFile = $historyDir . '/' . $cleanRef . '.json';
        if (!file_exists($trxFile)) {
            sendTeleApi('answerCallbackQuery', [
                'callback_query_id' => $callbackId,
                'text'              => '⚠️ Transaksi tidak ditemukan.',
                'show_alert'        => true
            ], $botToken);
            return true;
        }

        $trx = json_decode(@file_get_contents($trxFile), true);
        $serverCode = strtolower(trim((string)($trx['server'] ?? 'api1')));
        $apiUrl = telebot_get_api_gateway_url();

        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'action'  => 'status',
                'api'     => $serverCode,
                'refid'   => $refId,
                'api_key' => $ownerApiKey
            ]),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-API-KEY: ' . $ownerApiKey,
                'X-Client-Secure: 1'
            ],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $rawSync = curl_exec($ch);
        curl_close($ch);

        $jsonSync = json_decode($rawSync, true);
        $newStatus = strtoupper((string)($jsonSync['trx_status'] ?? ($jsonSync['data']['status_trx'] ?? '')));
        $newSn     = trim((string)($jsonSync['data']['sn'] ?? ($jsonSync['sn'] ?? '')));
        $newMsg    = trim((string)($jsonSync['data']['keterangan'] ?? ($jsonSync['message'] ?? '')));

        if (in_array($newStatus, ['BERHASIL', 'GAGAL', 'PENDING'], true)) {
            $oldStatus = strtoupper(trim((string)($trx['status'] ?? 'PENDING')));
            $harga     = (int)($trx['harga'] ?? 0);

            if ($newStatus === 'GAGAL' && $oldStatus !== 'GAGAL' && empty($trx['is_refunded']) && $harga > 0) {
                if (function_exists('add_downline_balance')) {
                    $refundedBalance = add_downline_balance($downlineDir, $teleId, $harga);
                    $downline['saldo'] = $refundedBalance;
                }
                $trx['is_refunded'] = true;
            }

            $trx['status'] = $newStatus;
            if ($newSn && $newSn !== '-') $trx['sn'] = $newSn;
            if ($newMsg) $trx['message'] = telebot_sanitize_error_message($newMsg);
            $trx['updated_at'] = date('Y-m-d H:i:s');
            @file_put_contents($trxFile, json_encode($trx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }

        if ($trx['status'] === 'BERHASIL') {
            $successText = "✅ <b>TRANSAKSI BERHASIL!</b>\n"
                         . "━━━━━━━━━━━━━━━━━━\n"
                         . "📦 <b>Produk:</b> " . htmlspecialchars($trx['nama_produk'] ?? $trx['kode_produk']) . "\n"
                         . "🎯 <b>Tujuan:</b> <code>" . htmlspecialchars($trx['target']) . "</code>\n"
                         . "🏷️ <b>SN/Resi:</b> <code>" . htmlspecialchars($trx['sn'] ?? '-') . "</code>\n"
                         . "🆔 <b>RefID:</b> <code>{$refId}</code>\n"
                         . "━━━━━━━━━━━━━━━━━━\n"
                         . "🎉 <i>Transaksi telah sukses dikonfirmasi oleh server pusat!</i>";

            $receiptKeyboard = [
                'inline_keyboard' => [
                    [make_btn('🧾 Salin Struk Penjualan', "dl_struk:{$refId}", 'primary')],
                    [make_btn('🛒 Beli Produk Lagi', 'nav_buy_server', 'success')],
                    [make_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ];
            update_screen($chatId, $messageId, $successText, $receiptKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
        } elseif ($trx['status'] === 'GAGAL') {
            $displayMsg = telebot_sanitize_error_message($trx['message'] ?? 'admin belum restock harap hubungi admin');
            $failText = "❌ <b>TRANSAKSI GAGAL</b>\n"
                      . "━━━━━━━━━━━━━━━━━━\n"
                      . "⚠️ <b>Alasan:</b> " . htmlspecialchars($displayMsg) . "\n"
                      . "📦 <b>Produk:</b> " . htmlspecialchars($trx['nama_produk'] ?? $trx['kode_produk']) . "\n"
                      . "🎯 <b>Tujuan:</b> <code>" . htmlspecialchars($trx['target']) . "</code>\n"
                      . "━━━━━━━━━━━━━━━━━━\n"
                      . "💰 <i>Saldo <b>Rp " . number_format((int)($trx['harga'] ?? 0), 0, ',', '.') . "</b> telah dikembalikan utuh.</i>";

            $failKeyboard = [
                'inline_keyboard' => [
                    [make_btn('🛒 Coba Beli Lagi', 'nav_buy_server', 'success')],
                    [make_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ];
            update_screen($chatId, $messageId, $failText, $failKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
        } else {
            sendTeleApi('answerCallbackQuery', [
                'callback_query_id' => $callbackId,
                'text'              => '⏳ Masih dalam antrean proses pusat. Harap tunggu...',
                'show_alert'        => true
            ], $botToken);
        }
        return true;
    }

    // --------------------------------------------------------------------
    // WIZARD BELI PRODUK & KATALOG (LANGKAH 1: PILIH SERVER)
    // --------------------------------------------------------------------
    if ($text === 'nav_buy_server' || $text === 'nav_katalog_server') {
        clear_downline_state($stateDir, $teleId);
        $isBuyMode = ($text === 'nav_buy_server');
        $modeTitle = $isBuyMode ? 'PEMBELIAN PRODUK' : 'KATALOG HARGA';

        $serverButtons = [];
        if (in_array('api1', $ownerAllowedApis, true)) {
            $serverButtons[] = [make_btn('⚡ Server 1 (XL Akrab & Fresh)', ($isBuyMode ? 'wz_srv:api1' : 'kt_srv:api1'), 'success')];
        }
        if (in_array('api2', $ownerAllowedApis, true)) {
            $serverButtons[] = [make_btn('📦 Server 2 (Akrab V2 & Promo)', ($isBuyMode ? 'wz_srv:api2' : 'kt_srv:api2'), 'success')];
        }
        if (in_array('api4', $ownerAllowedApis, true)) {
            $serverButtons[] = [make_btn('📱 Server 4 (PPOB & Pulsa)', ($isBuyMode ? 'wz_srv:api4' : 'kt_srv:api4'), 'success')];
        }

        if (empty($serverButtons)) {
            $serverButtons[] = [make_btn('⚡ Server 1 (XL Akrab)', ($isBuyMode ? 'wz_srv:api1' : 'kt_srv:api1'), 'success')];
        }

        $serverButtons[] = [make_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'danger')];

        $promptTxt = "🛒 <b>PILIH SERVER PRODUK</b>\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "Silakan pilih server layanan yang ingin Anda akses:";

        update_screen($chatId, $messageId, $promptTxt, ['inline_keyboard' => $serverButtons], $botToken, $downlineDir, $teleId, $downline, $isCallback);
        return true;
    }

    // --------------------------------------------------------------------
    // WIZARD LANGKAH 2 (PILIH KATEGORI)
    // --------------------------------------------------------------------
    if (str_starts_with($text, 'wz_srv:') || str_starts_with($text, 'kt_srv:')) {
        $isBuyMode = str_starts_with($text, 'wz_srv:');
        $selectedServer = substr($text, 7);

        $products = fetch_bot_products_cached($botDir, $selectedServer, $ownerApiKey);
        $catCounts = [];

        foreach ($products as $p) {
            if (!is_array($p)) continue;
            if ($selectedServer === 'api4') {
                $clus = telebot_get_api4_clustering($p);
                $c = $clus['category'];
            } else {
                $c = extract_bot_product_category($p, $selectedServer);
            }
            $catCounts[$c] = ($catCounts[$c] ?? 0) + 1;
        }

        $categories = array_keys($catCounts);
        sort($categories);

        if (empty($categories)) {
            update_screen($chatId, $messageId, "⚠️ Produk untuk server {$selectedServer} belum tersedia saat ini.", [
                'inline_keyboard' => [
                    [make_btn('🔙 Pilih Server Lain', ($isBuyMode ? 'nav_buy_server' : 'nav_katalog_server'), 'primary')],
                    [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, $isCallback);
            return true;
        }

        $catIndexFile = $botDir . "/cat_index_{$selectedServer}.json";
        @file_put_contents($catIndexFile, json_encode($categories, JSON_UNESCAPED_SLASHES));

        $catButtons = [];
        $row = [];
        foreach ($categories as $idx => $catName) {
            if ($selectedServer === 'api4') {
                $cbAction = ($isBuyMode ? 'wz_a4p:' : 'kt_a4p:') . "{$idx}";
            } else {
                $cbAction = ($isBuyMode ? 'wz_cat:' : 'kt_cat:') . "{$selectedServer}:{$idx}:1";
            }
            $row[] = make_btn("📁 {$catName} ({$catCounts[$catName]})", $cbAction, 'primary');
            if (count($row) === 2) {
                $catButtons[] = $row;
                $row = [];
            }
        }
        if (!empty($row)) $catButtons[] = $row;

        $catButtons[] = [
            make_btn('🔙 Ganti Server', ($isBuyMode ? 'nav_buy_server' : 'nav_katalog_server'), 'primary'),
            make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')
        ];

        $serverLabel = ($selectedServer === 'api2') ? 'Server 2 (Akrab V2)' : (($selectedServer === 'api4') ? 'Server 4 (PPOB)' : 'Server 1 (XL Akrab)');
        $promptTxt = "📁 <b>PILIH KATEGORI</b>\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "📡 <b>Server:</b> {$serverLabel}\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "👇 <i>Klik salah satu kategori di bawah ini:</i>";

        update_screen($chatId, $messageId, $promptTxt, ['inline_keyboard' => $catButtons], $botToken, $downlineDir, $teleId, $downline, $isCallback);
        return true;
    }

    // --------------------------------------------------------------------
    // WIZARD LANGKAH 2.5 (PILIH PROVIDER KHUSUS API 4)
    // --------------------------------------------------------------------
    if (str_starts_with($text, 'wz_a4p:') || str_starts_with($text, 'kt_a4p:')) {
        $isBuyMode = str_starts_with($text, 'wz_a4p:');
        $catIndex = (int)substr($text, 7);

        $catIndexFile = $botDir . "/cat_index_api4.json";
        $categories = file_exists($catIndexFile) ? json_decode(@file_get_contents($catIndexFile), true) : [];
        $targetCategory = $categories[$catIndex] ?? '';

        $products = fetch_bot_products_cached($botDir, 'api4', $ownerApiKey);
        $provCounts = [];

        foreach ($products as $p) {
            if (!is_array($p)) continue;
            $clus = telebot_get_api4_clustering($p);
            if ($clus['category'] === $targetCategory) {
                $prov = $clus['provider'];
                $provCounts[$prov] = ($provCounts[$prov] ?? 0) + 1;
            }
        }

        $providers = array_keys($provCounts);
        sort($providers);

        if (empty($providers)) {
            update_screen($chatId, $messageId, "⚠️ Provider untuk kategori {$targetCategory} belum tersedia.", [
                'inline_keyboard' => [
                    [make_btn('🔙 Pilih Kategori Lain', ($isBuyMode ? 'wz_srv:api4' : 'kt_srv:api4'), 'primary')],
                    [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, $isCallback);
            return true;
        }

        $provIndexFile = $botDir . "/prov_index_api4_{$catIndex}.json";
        @file_put_contents($provIndexFile, json_encode($providers, JSON_UNESCAPED_SLASHES));

        $provButtons = [];
        $row = [];
        foreach ($providers as $pIdx => $provName) {
            $cbAction = ($targetCategory === 'Paket Data')
                ? (($isBuyMode ? 'wz_a4sf:' : 'kt_a4sf:') . "{$catIndex}:{$pIdx}")
                : (($isBuyMode ? 'wz_a4c:' : 'kt_a4c:') . "{$catIndex}:{$pIdx}:all:1");
            $row[] = make_btn("🏷️ {$provName} ({$provCounts[$provName]})", $cbAction, 'primary');
            if (count($row) === 2) {
                $provButtons[] = $row;
                $row = [];
            }
        }
        if (!empty($row)) $provButtons[] = $row;

        $provButtons[] = [
            make_btn('🔙 Ganti Kategori', ($isBuyMode ? "wz_srv:api4" : "kt_srv:api4"), 'primary'),
            make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')
        ];

        $promptTxt = "🏷️ <b>PILIH PROVIDER</b>\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "📁 <b>Kategori:</b> {$targetCategory}\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "👇 <i>Klik salah satu provider di bawah ini:</i>";

        update_screen($chatId, $messageId, $promptTxt, ['inline_keyboard' => $provButtons], $botToken, $downlineDir, $teleId, $downline, $isCallback);
        return true;
    }

    // --------------------------------------------------------------------
    // WIZARD LANGKAH 2.7 (FILTER CERDAS PAKET DATA KHUSUS API 4)
    // --------------------------------------------------------------------
    if (str_starts_with($text, 'wz_a4sf:') || str_starts_with($text, 'kt_a4sf:')) {
        $isBuyMode = str_starts_with($text, 'wz_a4sf:');
        $payloadStr = substr($text, 8);
        $parts = explode(':', $payloadStr);
        $catIndex = (int)($parts[0] ?? 0);
        $provIndex = (int)($parts[1] ?? 0);

        $catIndexFile = $botDir . "/cat_index_api4.json";
        $categories = file_exists($catIndexFile) ? json_decode(@file_get_contents($catIndexFile), true) : [];
        $targetCategory = $categories[$catIndex] ?? '';

        $provIndexFile = $botDir . "/prov_index_api4_{$catIndex}.json";
        $providers = file_exists($provIndexFile) ? json_decode(@file_get_contents($provIndexFile), true) : [];
        $targetProvider = $providers[$provIndex] ?? '';

        $products = fetch_bot_products_cached($botDir, 'api4', $ownerApiKey);
        $subCounts = [
            'harian'   => 0,
            'mingguan' => 0,
            'bulanan'  => 0,
            'combo'    => 0,
            'addon'    => 0,
            'lainnya'  => 0
        ];
        $totalMatched = 0;

        foreach ($products as $p) {
            if (!is_array($p)) continue;
            $clus = telebot_get_api4_clustering($p);
            if ($clus['category'] === $targetCategory && $clus['provider'] === $targetProvider) {
                $totalMatched++;
                $subKey = telebot_detect_data_subfilter($p);
                $subCounts[$subKey] = ($subCounts[$subKey] ?? 0) + 1;
            }
        }

        if ($totalMatched === 0) {
            update_screen($chatId, $messageId, "⚠️ Tidak ada paket aktif untuk provider <b>{$targetProvider}</b>.", [
                'inline_keyboard' => [
                    [make_btn('🔙 Ganti Provider', ($isBuyMode ? "wz_a4p:{$catIndex}" : "kt_a4p:{$catIndex}"), 'primary')],
                    [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, $isCallback);
            return true;
        }

        $sfButtons = [];
        $sfButtons[] = [
            make_btn("📂 Tampilkan Semua Paket ({$totalMatched})", ($isBuyMode ? 'wz_a4c:' : 'kt_a4c:') . "{$catIndex}:{$provIndex}:all:1", 'success')
        ];

        $subOrder = [
            ['key' => 'bulanan',  'icon' => '📦', 'label' => 'Bulanan & Reguler'],
            ['key' => 'combo',    'icon' => '🔥', 'label' => 'Combo & Unlimited'],
            ['key' => 'mingguan', 'icon' => '📅', 'label' => 'Mingguan (7-14 Hr)'],
            ['key' => 'harian',   'icon' => '⚡', 'label' => 'Harian & Mini'],
            ['key' => 'addon',    'icon' => '🌙', 'label' => 'Khusus & Add-on'],
            ['key' => 'lainnya',  'icon' => '📁', 'label' => 'Varian Lainnya']
        ];

        $row = [];
        foreach ($subOrder as $item) {
            $k = $item['key'];
            $count = $subCounts[$k] ?? 0;
            if ($count > 0) {
                $cb = ($isBuyMode ? 'wz_a4c:' : 'kt_a4c:') . "{$catIndex}:{$provIndex}:{$k}:1";
                $row[] = make_btn("{$item['icon']} {$item['label']} ({$count})", $cb, 'primary');
                if (count($row) === 2) {
                    $sfButtons[] = $row;
                    $row = [];
                }
            }
        }
        if (!empty($row)) $sfButtons[] = $row;

        $sfButtons[] = [
            make_btn('🔙 Ganti Provider', ($isBuyMode ? "wz_a4p:{$catIndex}" : "kt_a4p:{$catIndex}"), 'primary'),
            make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')
        ];

        $promptTxt = "🎯 <b>FILTER CERDAS PAKET DATA</b>\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "📁 <b>Kategori:</b> <u>{$targetCategory}</u>\n"
                   . "🏷️ <b>Provider:</b> <b>{$targetProvider}</b>\n"
                   . "📊 <b>Total Paket:</b> {$totalMatched} Produk Ditemukan\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "👇 <i>Pilih kelompok paket untuk mempercepat pencarian:</i>";

        update_screen($chatId, $messageId, $promptTxt, ['inline_keyboard' => $sfButtons], $botToken, $downlineDir, $teleId, $downline, $isCallback);
        return true;
    }

    // --------------------------------------------------------------------
    // WIZARD LANGKAH 3 API 4 (PAGINASI PRODUK BERBASIS FILTER CERDAS)
    // --------------------------------------------------------------------
    if (str_starts_with($text, 'wz_a4c:') || str_starts_with($text, 'kt_a4c:') || str_starts_with($text, 'rf_a4c:')) {
        $isRefresh = str_starts_with($text, 'rf_a4c:');
        $isBuyMode = str_starts_with($text, 'wz_a4c:') || str_starts_with($text, 'rf_a4c:');

        $payloadStr = substr($text, 7);
        $parts = explode(':', $payloadStr);
        $catIndex = (int)($parts[0] ?? 0);
        $provIndex = (int)($parts[1] ?? 0);

        if (count($parts) >= 4) {
            $subFilter = strtolower(trim((string)$parts[2]));
            $page = max(1, (int)($parts[3] ?? 1));
        } else {
            $subFilter = 'all';
            $page = max(1, (int)($parts[2] ?? 1));
        }

        $catIndexFile = $botDir . "/cat_index_api4.json";
        $categories = file_exists($catIndexFile) ? json_decode(@file_get_contents($catIndexFile), true) : [];
        $targetCategory = $categories[$catIndex] ?? '';

        $provIndexFile = $botDir . "/prov_index_api4_{$catIndex}.json";
        $providers = file_exists($provIndexFile) ? json_decode(@file_get_contents($provIndexFile), true) : [];
        $targetProvider = $providers[$provIndex] ?? '';

        $products = fetch_bot_products_cached($botDir, 'api4', $ownerApiKey, $isRefresh);
        $matchedProducts = [];

        foreach ($products as $p) {
            if (!is_array($p)) continue;
            $clus = telebot_get_api4_clustering($p);
            if ($clus['category'] === $targetCategory && $clus['provider'] === $targetProvider) {
                if ($targetCategory === 'Paket Data' && $subFilter !== 'all') {
                    $sf = telebot_detect_data_subfilter($p);
                    if ($sf !== $subFilter) continue;
                }
                $matchedProducts[] = $p;
            }
        }

        if (empty($matchedProducts)) {
            $backAction = ($targetCategory === 'Paket Data')
                ? ($isBuyMode ? "wz_a4sf:{$catIndex}:{$provIndex}" : "kt_a4sf:{$catIndex}:{$provIndex}")
                : ($isBuyMode ? "wz_a4p:{$catIndex}" : "kt_a4p:{$catIndex}");
            update_screen($chatId, $messageId, "⚠️ Tidak ada produk aktif pada filter ini.", [
                'inline_keyboard' => [
                    [make_btn('🔙 Kembali', $backAction, 'primary')],
                    [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, $isCallback);
            return true;
        }

        // Urutkan stok terbanyak di atas
        usort($matchedProducts, function($a, $b) {
            $stokA = (int)($a['stock'] ?? 999);
            $stokB = (int)($b['stock'] ?? 999);
            if ($stokA === $stokB) {
                $hargaA = (int)($a['harga'] ?? $a['harga_final'] ?? 0);
                $hargaB = (int)($b['harga'] ?? $b['harga_final'] ?? 0);
                return $hargaA - $hargaB;
            }
            return $stokB - $stokA;
        });

        // Paginasi: Maksimal 15 produk per halaman
        $perPage    = 15;
        $totalProds = count($matchedProducts);
        $totalPages = max(1, (int)ceil($totalProds / $perPage));
        if ($page > $totalPages) $page = $totalPages;

        $sliceOffset = ($page - 1) * $perPage;
        $pageProducts = array_slice($matchedProducts, $sliceOffset, $perPage);

        $prodButtons = [];
        foreach ($pageProducts as $p) {
            $sku = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? '')));
            $name = trim((string)($p['nama_produk'] ?? $p['nama'] ?? $sku));
            $basePrice = (int)($p['harga'] ?? $p['harga_final'] ?? 0);
            $finalPrice = $basePrice + $effectiveMarkup;
            $stok = (int)($p['stock'] ?? 999);

            if ($stok > 0) {
                $stokTxt = "📦 " . $stok;
                $btnTxt = "🟢 {$name} — Rp " . number_format($finalPrice, 0, ',', '.') . " [{$stokTxt}]";
                $prodButtons[] = [make_btn($btnTxt, "wz_prd:api4:{$sku}", 'success')];
            } else {
                $btnTxt = "🔴 {$name} — Rp " . number_format($finalPrice, 0, ',', '.') . " [HABIS]";
                $prodButtons[] = [make_btn($btnTxt, 'alert_stok_habis', 'danger')];
            }
        }

        // Navigasi Paginasi
        if ($totalPages > 1) {
            $navPageRow = [];
            if ($page > 1) {
                $prevPage = $page - 1;
                $cbPrev = ($isBuyMode ? 'wz_a4c:' : 'kt_a4c:') . "{$catIndex}:{$provIndex}:{$subFilter}:{$prevPage}";
                $navPageRow[] = make_btn('⬅️ Sebelumnya', $cbPrev, 'primary');
            }
            $navPageRow[] = make_btn("📄 {$page}/{$totalPages}", 'noop', 'primary');
            if ($page < $totalPages) {
                $nextPage = $page + 1;
                $cbNext = ($isBuyMode ? 'wz_a4c:' : 'kt_a4c:') . "{$catIndex}:{$provIndex}:{$subFilter}:{$nextPage}";
                $navPageRow[] = make_btn('Selanjutnya ➡️', $cbNext, 'primary');
            }
            $prodButtons[] = $navPageRow;
        }

        $cbRefresh = ($isBuyMode ? 'rf_a4c:' : 'rf_a4c:') . "{$catIndex}:{$provIndex}:{$subFilter}:{$page}";
        $navBottomRow = [make_btn('🔄 Refresh Stok', $cbRefresh, 'primary')];
        if ($targetCategory === 'Paket Data') {
            $navBottomRow[] = make_btn('🎯 Filter Cerdas', ($isBuyMode ? "wz_a4sf:{$catIndex}:{$provIndex}" : "kt_a4sf:{$catIndex}:{$provIndex}"), 'primary');
        }
        $prodButtons[] = $navBottomRow;

        $prodButtons[] = [
            make_btn('🔙 Ganti Provider', ($isBuyMode ? "wz_a4p:{$catIndex}" : "kt_a4p:{$catIndex}"), 'primary'),
            make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')
        ];

        $filterLabel = ($targetCategory === 'Paket Data') ? ("\n🎯 <b>Filter:</b> <i>" . telebot_get_subfilter_label($subFilter) . "</i>") : "";
        $promptTxt = "📦 <b>DAFTAR PRODUK PPOB</b>\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "📁 <b>Kategori:</b> <u>{$targetCategory}</u>\n"
                   . "🏷️ <b>Provider:</b> <b>{$targetProvider}</b>{$filterLabel}\n"
                   . "📄 <b>Halaman:</b> {$page} dari {$totalPages} ({$totalProds} Produk)\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "👇 <i>Klik tombol 🟢 untuk membeli:</i>";

        update_screen($chatId, $messageId, $promptTxt, ['inline_keyboard' => $prodButtons], $botToken, $downlineDir, $teleId, $downline, $isCallback);
        return true;
    }

    // --------------------------------------------------------------------
    // WIZARD LANGKAH 3 API 1 & 2 (PAGINASI PRODUK MAX 15 & MARKUP PRIBADI / GLOBAL)
    // --------------------------------------------------------------------
    if (str_starts_with($text, 'wz_cat:') || str_starts_with($text, 'kt_cat:') || str_starts_with($text, 'rf_cat:') || str_starts_with($text, 'rf_kt:')) {
        $isRefresh = (str_starts_with($text, 'rf_cat:') || str_starts_with($text, 'rf_kt:'));
        $isBuyMode = (str_starts_with($text, 'wz_cat:') || str_starts_with($text, 'rf_cat:'));

        $payloadStr = substr($text, 7);
        $parts = explode(':', $payloadStr);
        $selectedServer = $parts[0] ?? 'api1';
        $catIndex       = (int)($parts[1] ?? 0);
        $page           = max(1, (int)($parts[2] ?? 1));

        $catIndexFile = $botDir . "/cat_index_{$selectedServer}.json";
        $categories = file_exists($catIndexFile) ? json_decode(@file_get_contents($catIndexFile), true) : [];
        $targetCategory = $categories[$catIndex] ?? '';

        $products = fetch_bot_products_cached($botDir, $selectedServer, $ownerApiKey, $isRefresh);
        $matchedProducts = [];

        foreach ($products as $p) {
            if (!is_array($p)) continue;
            $c = extract_bot_product_category($p, $selectedServer);
            if ($c === $targetCategory) {
                $matchedProducts[] = $p;
            }
        }

        if (empty($matchedProducts)) {
            update_screen($chatId, $messageId, "⚠️ Tidak ada produk aktif pada kategori <b>{$targetCategory}</b>.", [
                'inline_keyboard' => [
                    [make_btn('🔙 Kembali ke Kategori', ($isBuyMode ? "wz_srv:{$selectedServer}" : "kt_srv:{$selectedServer}"), 'primary')],
                    [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, $isCallback);
            return true;
        }

        // Urutkan stok terbanyak di atas
        usort($matchedProducts, function($a, $b) {
            $stokA = (int)($a['stock'] ?? 999);
            $stokB = (int)($b['stock'] ?? 999);
            if ($stokA === $stokB) {
                $hargaA = (int)($a['harga'] ?? $a['harga_final'] ?? 0);
                $hargaB = (int)($b['harga'] ?? $b['harga_final'] ?? 0);
                return $hargaA - $hargaB;
            }
            return $stokB - $stokA;
        });

        // Paginasi: Maksimal 15 produk per halaman
        $perPage    = 15;
        $totalProds = count($matchedProducts);
        $totalPages = max(1, (int)ceil($totalProds / $perPage));
        if ($page > $totalPages) $page = $totalPages;

        $sliceOffset = ($page - 1) * $perPage;
        $pageProducts = array_slice($matchedProducts, $sliceOffset, $perPage);

        $prodButtons = [];
        foreach ($pageProducts as $p) {
            $sku = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? '')));
            $name = trim((string)($p['nama_produk'] ?? $p['nama'] ?? $sku));
            $basePrice = (int)($p['harga'] ?? $p['harga_final'] ?? 0);
            $finalPrice = $basePrice + $effectiveMarkup;
            $stok = (int)($p['stock'] ?? 999);

            if ($stok > 0) {
                $stokTxt = "📦 " . $stok;
                $btnTxt = "🟢 {$name} — Rp " . number_format($finalPrice, 0, ',', '.') . " [{$stokTxt}]";
                $prodButtons[] = [make_btn($btnTxt, "wz_prd:{$selectedServer}:{$sku}", 'success')];
            } else {
                $btnTxt = "🔴 {$name} — Rp " . number_format($finalPrice, 0, ',', '.') . " [HABIS]";
                $prodButtons[] = [make_btn($btnTxt, 'alert_stok_habis', 'danger')];
            }
        }

        // Navigasi Paginasi (Sebelumnya & Selanjutnya)
        if ($totalPages > 1) {
            $navPageRow = [];
            if ($page > 1) {
                $prevPage = $page - 1;
                $cbPrev = ($isBuyMode ? 'wz_cat:' : 'kt_cat:') . "{$selectedServer}:{$catIndex}:{$prevPage}";
                $navPageRow[] = make_btn('⬅️ Sebelumnya', $cbPrev, 'primary');
            }
            $navPageRow[] = make_btn("📄 {$page}/{$totalPages}", 'noop', 'primary');
            if ($page < $totalPages) {
                $nextPage = $page + 1;
                $cbNext = ($isBuyMode ? 'wz_cat:' : 'kt_cat:') . "{$selectedServer}:{$catIndex}:{$nextPage}";
                $navPageRow[] = make_btn('Selanjutnya ➡️', $cbNext, 'primary');
            }
            $prodButtons[] = $navPageRow;
        }

        $cbRefresh = ($isBuyMode ? 'rf_cat:' : 'rf_kt:') . "{$selectedServer}:{$catIndex}:{$page}";
        $prodButtons[] = [
            make_btn('🔄 Refresh Stok', $cbRefresh, 'primary'),
            make_btn('🔙 Ganti Kategori', ($isBuyMode ? "wz_srv:{$selectedServer}" : "kt_srv:{$selectedServer}"), 'primary')
        ];
        $prodButtons[] = [make_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'danger')];

        $promptTxt = "📦 <b>DAFTAR PRODUK</b>\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "📁 <b>Kategori:</b> <u>{$targetCategory}</u>\n"
                   . "📄 <b>Halaman:</b> {$page} dari {$totalPages} ({$totalProds} Produk)\n"
                   . "━━━━━━━━━━━━━━━━━━\n"
                   . "👇 <i>Klik tombol 🟢 untuk membeli:</i>";

        update_screen($chatId, $messageId, $promptTxt, ['inline_keyboard' => $prodButtons], $botToken, $downlineDir, $teleId, $downline, $isCallback);
        return true;
    }

    // --------------------------------------------------------------------
    // WIZARD LANGKAH 4 (MINTA NOMOR TUJUAN DENGAN ATM PIN KEYPAD ATAU CHAT)
    // --------------------------------------------------------------------
    if (str_starts_with($text, 'wz_prd:')) {
        $payloadStr = substr($text, 7);
        $parts = explode(':', $payloadStr);
        $selectedServer = $parts[0] ?? 'api1';
        $selectedSku = strtoupper($parts[1] ?? '');

        $products = fetch_bot_products_cached($botDir, $selectedServer, $ownerApiKey);
        $selectedProduct = null;
        foreach ($products as $p) {
            $c = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? '')));
            if ($c === $selectedSku) {
                $selectedProduct = $p;
                break;
            }
        }

        if (!$selectedProduct) {
            update_screen($chatId, $messageId, "❌ Produk [{$selectedSku}] tidak ditemukan.", [
                'inline_keyboard' => [[make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]]
            ], $botToken, $downlineDir, $teleId, $downline, $isCallback);
            return true;
        }

        $stokCheck = (int)($selectedProduct['stock'] ?? 999);
        if ($stokCheck <= 0) {
            update_screen($chatId, $messageId, "🔴 <b>Stok Produk Ini Sedang Habis!</b>\n\nPaket <b>" . ($selectedProduct['nama_produk'] ?? $selectedSku) . "</b> baru saja habis terjual.", [
                'inline_keyboard' => [
                    [make_btn('🔙 Pilih Produk Lain', 'nav_buy_server', 'primary')],
                    [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, $isCallback);
            return true;
        }

        $basePrice  = (int)($selectedProduct['harga'] ?? $selectedProduct['harga_final'] ?? 0);
        $finalPrice = $basePrice + $effectiveMarkup;
        $prodName   = $selectedProduct['nama_produk'] ?? $selectedProduct['nama'] ?? $selectedSku;
        $isBebasNom = telebot_is_bebas_nominal($selectedSku, $prodName, $selectedProduct['filter'] ?? '');

        // Validasi saldo: Jika bebas nominal, pastikan saldo minimal cukup untuk nominal terendah (Rp 100) + biaya layanan
        $minRequired = $isBebasNom ? ($finalPrice + 100) : $finalPrice;
        if ($downlineSaldo < $minRequired) {
            $kurangText = "❌ <b>SALDO TIDAK CUKUP</b>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "📦 <b>Paket:</b> {$prodName}\n"
                        . "💰 <b>" . ($isBebasNom ? "Estimasi Minimal:" : "Harga:") . "</b> <code>Rp " . number_format($minRequired, 0, ',', '.') . "</code>\n"
                        . "💵 <b>Saldo Anda:</b> <code>{$formattedSaldo}</code>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "💡 <i>Silakan isi saldo Anda terlebih dahulu untuk melanjutkan:</i>";
            update_screen($chatId, $messageId, $kurangText, [
                'inline_keyboard' => [
                    [make_btn('💳 Topup Saldo Sekarang', 'nav_topup', 'success')],
                    [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, $isCallback);
            return true;
        }

        save_downline_state($stateDir, $teleId, [
            'step'             => 'await_target',
            'server'           => $selectedServer,
            'sku'              => $selectedSku,
            'name'             => $prodName,
            'price'            => $finalPrice,
            'modal'            => $basePrice,
            'is_bebas_nominal' => $isBebasNom,
            'category'         => $selectedProduct['filter'] ?? ($selectedProduct['kategori'] ?? ''),
            'account_name'     => '',
            'buffer'           => '',
            'prompt_msg'       => $messageId
        ]);

        $promptInput = "🛒 <b>INPUT NOMOR TUJUAN</b>\n"
                     . "━━━━━━━━━━━━━━━━━━\n"
                     . "📦 <b>Paket:</b> {$prodName}\n"
                     . "🏷️ <b>Kode:</b> <code>{$selectedSku}</code>\n"
                     . ($isBebasNom ? "🏷️ <b>Biaya Layanan:</b> <code>Rp " . number_format($finalPrice, 0, ',', '.') . "</code> <i>(Nominal transfer diinput setelah tujuan)</i>\n" : "💰 <b>Harga:</b> <code>Rp " . number_format($finalPrice, 0, ',', '.') . "</code>\n")
                     . "━━━━━━━━━━━━━━━━━━\n"
                     . "🎯 <b>Nomor Tujuan:</b>\n"
                     . "👉 <code>[ Menunggu Input... ]</code>\n\n"
                     . "💡 <i>Ketik langsung nomor tujuan via chat, atau gunakan papan PIN ATM di bawah:</i>";

        update_screen($chatId, $messageId, $promptInput, telebot_build_numpad_keyboard('kp', 'wz_cancel', 'kp_ok', false), $botToken, $downlineDir, $teleId, $downline, $isCallback);
        return true;
    }

    // --------------------------------------------------------------------
    // INTERAKSI KEYPAD ATM NOMOR TUJUAN & BEBAS NOMINAL (kp:*)
    // --------------------------------------------------------------------
    if (str_starts_with($text, 'kp:')) {
        $act = substr($text, 3);
        $activeState = get_downline_state($stateDir, $teleId);

        if (!$activeState || !in_array($activeState['step'] ?? '', ['await_target', 'await_qty'], true)) {
            update_screen($chatId, $messageId, "⚠️ Sesi transaksi kedaluwarsa. Silakan ulangi pembelian.", [
                'inline_keyboard' => [[make_btn('🏠 Kembali ke Menu', 'nav_menu_utama', 'danger')]]
            ], $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        $buffer = (string)($activeState['buffer'] ?? '');

        if ($act === 'del') {
            $buffer = substr($buffer, 0, -1);
        } elseif ($act === 'clr') {
            $buffer = '';
        } else {
            $maxLen = ($activeState['step'] === 'await_qty') ? 9 : 16;
            if (strlen($buffer) < $maxLen) {
                $buffer .= $act;
            }
        }

        $activeState['buffer'] = $buffer;
        save_downline_state($stateDir, $teleId, $activeState);

        if ($activeState['step'] === 'await_qty') {
            $numVal = (int)$buffer;
            $canSubmit = ($numVal >= 100);
            $totalEstimasi = $numVal + (int)$activeState['price'];
            $displayNom = $numVal > 0 ? ("Rp " . number_format($numVal, 0, ',', '.')) : "[ Ketik Nominal ]";

            $accLine = !empty($activeState['account_name']) ? ("\n👤 <b>Nama Akun:</b> <code>" . htmlspecialchars($activeState['account_name']) . "</code>") : "";
            $promptQty = "💵 <b>INPUT NOMINAL BEBAS (QTY)</b>\n"
                       . "━━━━━━━━━━━━━━━━━━\n"
                       . "📦 <b>Paket:</b> {$activeState['name']}\n"
                       . "🎯 <b>Tujuan:</b> <code>{$activeState['target']}</code>{$accLine}\n"
                       . "🏷️ <b>Biaya Layanan:</b> Rp " . number_format($activeState['price'], 0, ',', '.') . "\n"
                       . "🔹 <b>Minimal:</b> Rp 100\n"
                       . "━━━━━━━━━━━━━━━━━━\n"
                       . "📝 <b>Nominal Ditentukan:</b>\n"
                       . "👉 <code>{$displayNom}</code>\n"
                       . "💰 <b>Estimasi Total:</b> <code>" . ($numVal > 0 ? ("Rp " . number_format($totalEstimasi, 0, ',', '.')) : "-") . "</code>\n\n"
                       . ($canSubmit ? "✅ <i>Nominal valid! Tekan tombol Lanjut / OK di bawah:</i>" : "⚠️ <i>Ketik nominal minimal Rp 100...</i>");

            $qtyKeyboard = [
                'inline_keyboard' => [
                    [make_btn('Rp 10.000', 'bb_nom:10000', 'primary'), make_btn('Rp 25.000', 'bb_nom:25000', 'primary')],
                    [make_btn('Rp 50.000', 'bb_nom:50000', 'primary'), make_btn('Rp 100.000', 'bb_nom:100000', 'primary')],
                    [make_btn('1', 'kp:1', 'primary'), make_btn('2', 'kp:2', 'primary'), make_btn('3', 'kp:3', 'primary')],
                    [make_btn('4', 'kp:4', 'primary'), make_btn('5', 'kp:5', 'primary'), make_btn('6', 'kp:6', 'primary')],
                    [make_btn('7', 'kp:7', 'primary'), make_btn('8', 'kp:8', 'primary'), make_btn('9', 'kp:9', 'primary')],
                    [make_btn('⌫ Hapus', 'kp:del', 'danger'), make_btn('0', 'kp:0', 'primary'), make_btn('000', 'kp:000', 'primary')],
                    [$canSubmit ? make_btn('✅ Lanjut / OK', 'kp_ok', 'success') : make_btn('⚪ Ketik Nominal...', 'noop', 'primary')],
                    [make_btn('🏠 Batalkan Transaksi', 'wz_cancel', 'danger')]
                ]
            ];
            update_screen($chatId, $messageId, $promptQty, $qtyKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        } else {
            $canSubmit = (strlen($buffer) >= 8);
            $displayTarget = $buffer ?: '[ Tekan Keypad di Bawah ]';

            $promptInput = "🛒 <b>INPUT NOMOR TUJUAN</b>\n"
                         . "━━━━━━━━━━━━━━━━━━\n"
                         . "📦 <b>Paket:</b> {$activeState['name']}\n"
                         . "🏷️ <b>Kode:</b> <code>{$activeState['sku']}</code>\n"
                         . (!empty($activeState['is_bebas_nominal']) ? "🏷️ <b>Biaya Layanan:</b> <code>Rp " . number_format($activeState['price'], 0, ',', '.') . "</code>\n" : "💰 <b>Harga:</b> <code>Rp " . number_format($activeState['price'], 0, ',', '.') . "</code>\n")
                         . "━━━━━━━━━━━━━━━━━━\n"
                         . "🎯 <b>Nomor Tujuan:</b>\n"
                         . "👉 <code>{$displayTarget}</code>\n\n"
                         . ($canSubmit ? "✅ <i>Nomor valid! Tekan tombol Lanjut / OK di bawah:</i>" : "⚠️ <i>Masukkan minimal 8 digit nomor...</i>");

            update_screen($chatId, $messageId, $promptInput, telebot_build_numpad_keyboard('kp', 'wz_cancel', 'kp_ok', $canSubmit), $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }
    }

    // --------------------------------------------------------------------
    // PILIHAN NOMINAL INSTAN BEBAS NOMINAL (bb_nom:*)
    // --------------------------------------------------------------------
    if (str_starts_with($text, 'bb_nom:')) {
        $selectedQty = (int)substr($text, 7);
        $activeState = get_downline_state($stateDir, $teleId);
        if ($activeState && ($activeState['step'] ?? '') === 'await_qty') {
            $adminFee   = (int)$activeState['price'];
            $totalBayar = $selectedQty + $adminFee;

            if ($downlineSaldo < $totalBayar) {
                $kurangText = "❌ <b>SALDO TIDAK CUKUP</b>\n"
                            . "━━━━━━━━━━━━━━━━━━\n"
                            . "📦 <b>Paket:</b> {$activeState['name']}\n"
                            . "💵 <b>Nominal Transfer (Qty):</b> <code>Rp " . number_format($selectedQty, 0, ',', '.') . "</code>\n"
                            . "🏷️ <b>Biaya Layanan:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n"
                            . "💰 <b>Total Bayar:</b> <code>Rp " . number_format($totalBayar, 0, ',', '.') . "</code>\n"
                            . "💵 <b>Saldo Anda:</b> <code>{$formattedSaldo}</code>\n"
                            . "━━━━━━━━━━━━━━━━━━\n"
                            . "💡 <i>Silakan isi saldo Anda terlebih dahulu untuk melanjutkan:</i>";
                update_screen($chatId, $messageId, $kurangText, [
                    'inline_keyboard' => [
                        [make_btn('💳 Topup Saldo Sekarang', 'nav_topup', 'success')],
                        [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                    ]
                ], $botToken, $downlineDir, $teleId, $downline, true);
                return true;
            }

            $activeState['qty']         = $selectedQty;
            $activeState['total_price'] = $totalBayar;
            $activeState['step']        = 'await_confirm';
            save_downline_state($stateDir, $teleId, $activeState);

            $accLine = !empty($activeState['account_name']) ? ("\n👤 <b>Nama Akun:</b> <code>" . htmlspecialchars($activeState['account_name']) . "</code>") : "";
            $confirmTxt = "⚡ <b>KONFIRMASI PEMBELIAN BEBAS NOMINAL</b>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "📦 <b>Paket:</b> {$activeState['name']}\n"
                        . "🎯 <b>Tujuan:</b> <code>{$activeState['target']}</code>{$accLine}\n"
                        . "🏷️ <b>Kode:</b> <code>{$activeState['sku']}</code>\n"
                        . "💵 <b>Nominal Transfer (Qty):</b> <code>Rp " . number_format($selectedQty, 0, ',', '.') . "</code>\n"
                        . "🏷️ <b>Biaya Layanan:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n"
                        . "💰 <b>Total Bayar:</b> <code>Rp " . number_format($totalBayar, 0, ',', '.') . "</code>\n"
                        . "💵 <b>Saldo Anda:</b> {$formattedSaldo}\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "⚠️ <i>Pastikan data sudah benar. Klik Konfirmasi untuk memproses:</i>";

            $confirmKeyboard = [
                'inline_keyboard' => [
                    [make_btn('✅ Konfirmasi & Bayar Sekarang', 'wz_do_buy', 'success')],
                    [make_btn('🏠 Batalkan Transaksi', 'wz_cancel', 'danger')]
                ]
            ];
            update_screen($chatId, $messageId, $confirmTxt, $confirmKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }
    }

    // --------------------------------------------------------------------
    // SUBMIT KEYPAD NOMOR TUJUAN / QTY (kp_ok) & SISTEM INQUIRY (CEK & BAYAR)
    // --------------------------------------------------------------------
    if ($text === 'kp_ok') {
        $activeState = get_downline_state($stateDir, $teleId);

        // Cabang 1: Konfirmasi input nominal bebas (await_qty)
        if ($activeState && ($activeState['step'] ?? '') === 'await_qty') {
            $qtyVal = (int)($activeState['buffer'] ?? 0);
            if ($qtyVal < 100) {
                sendTeleApi('answerCallbackQuery', [
                    'callback_query_id' => $callbackId,
                    'text'              => '⚠️ Nominal bebas (qty) minimal Rp 100!',
                    'show_alert'        => true
                ], $botToken);
                return true;
            }

            $adminFee   = (int)$activeState['price'];
            $totalBayar = $qtyVal + $adminFee;

            if ($downlineSaldo < $totalBayar) {
                $kurangText = "❌ <b>SALDO TIDAK CUKUP</b>\n"
                            . "━━━━━━━━━━━━━━━━━━\n"
                            . "📦 <b>Paket:</b> {$activeState['name']}\n"
                            . "💵 <b>Nominal Transfer (Qty):</b> <code>Rp " . number_format($qtyVal, 0, ',', '.') . "</code>\n"
                            . "🏷️ <b>Biaya Layanan:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n"
                            . "💰 <b>Total Bayar:</b> <code>Rp " . number_format($totalBayar, 0, ',', '.') . "</code>\n"
                            . "💵 <b>Saldo Anda:</b> <code>{$formattedSaldo}</code>\n"
                            . "━━━━━━━━━━━━━━━━━━\n"
                            . "💡 <i>Silakan isi saldo Anda terlebih dahulu untuk melanjutkan:</i>";
                update_screen($chatId, $messageId, $kurangText, [
                    'inline_keyboard' => [
                        [make_btn('💳 Topup Saldo Sekarang', 'nav_topup', 'success')],
                        [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                    ]
                ], $botToken, $downlineDir, $teleId, $downline, true);
                return true;
            }

            $activeState['qty']         = $qtyVal;
            $activeState['total_price'] = $totalBayar;
            $activeState['step']        = 'await_confirm';
            save_downline_state($stateDir, $teleId, $activeState);

            $accLine = !empty($activeState['account_name']) ? ("\n👤 <b>Nama Akun:</b> <code>" . htmlspecialchars($activeState['account_name']) . "</code>") : "";
            $confirmTxt = "⚡ <b>KONFIRMASI PEMBELIAN BEBAS NOMINAL</b>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "📦 <b>Paket:</b> {$activeState['name']}\n"
                        . "🎯 <b>Tujuan:</b> <code>{$activeState['target']}</code>{$accLine}\n"
                        . "🏷️ <b>Kode:</b> <code>{$activeState['sku']}</code>\n"
                        . "💵 <b>Nominal Transfer (Qty):</b> <code>Rp " . number_format($qtyVal, 0, ',', '.') . "</code>\n"
                        . "🏷️ <b>Biaya Layanan:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n"
                        . "💰 <b>Total Bayar:</b> <code>Rp " . number_format($totalBayar, 0, ',', '.') . "</code>\n"
                        . "💵 <b>Saldo Anda:</b> {$formattedSaldo}\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "⚠️ <i>Pastikan data sudah benar. Klik Konfirmasi untuk memproses:</i>";

            $confirmKeyboard = [
                'inline_keyboard' => [
                    [make_btn('✅ Konfirmasi & Bayar Sekarang', 'wz_do_buy', 'success')],
                    [make_btn('🏠 Batalkan Transaksi', 'wz_cancel', 'danger')]
                ]
            ];
            update_screen($chatId, $messageId, $confirmTxt, $confirmKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        // Cabang 2: Konfirmasi nomor tujuan (await_target)
        if (!$activeState || empty($activeState['buffer']) || strlen($activeState['buffer']) < 8) {
            sendTeleApi('answerCallbackQuery', [
                'callback_query_id' => $callbackId,
                'text'              => '⚠️ Masukkan minimal 8 digit nomor tujuan!',
                'show_alert'        => true
            ], $botToken);
            return true;
        }

        $targetFinal = $activeState['buffer'];
        if (str_starts_with($targetFinal, '62')) {
            $targetFinal = '0' . substr($targetFinal, 2);
        }

        $skuUp = strtoupper($activeState['sku']);
        $isBebasNominal = !empty($activeState['is_bebas_nominal']) || telebot_is_bebas_nominal($skuUp, $activeState['name'] ?? '', $activeState['server'] ?? '');

        // Auto Cek Nama Akun E-Wallet
        $emoneyCekCode = telebot_get_emoney_cek_code($skuUp, $activeState['name'] ?? '', $activeState['category'] ?? '');
        if ($emoneyCekCode && empty($activeState['account_name'])) {
            $parsedAccName = telebot_check_emoney_name($emoneyCekCode, $targetFinal, $ownerApiKey);
            if (!empty($parsedAccName)) {
                $activeState['account_name'] = $parsedAccName;
            }
        }

        // Jika produk bebas nominal: Alihkan wizard ke tahap input Qty
        if ($isBebasNominal) {
            $activeState['target'] = $targetFinal;
            $activeState['step']   = 'await_qty';
            $activeState['buffer'] = '';
            save_downline_state($stateDir, $teleId, $activeState);

            $accLine = !empty($activeState['account_name']) ? ("\n👤 <b>Nama Akun:</b> <code>" . htmlspecialchars($activeState['account_name']) . "</code>") : "";
            $promptQty = "💵 <b>INPUT NOMINAL BEBAS (QTY)</b>\n"
                       . "━━━━━━━━━━━━━━━━━━\n"
                       . "📦 <b>Paket:</b> {$activeState['name']}\n"
                       . "🎯 <b>Tujuan:</b> <code>{$targetFinal}</code>{$accLine}\n"
                       . "🏷️ <b>Biaya Layanan:</b> Rp " . number_format($activeState['price'], 0, ',', '.') . "\n"
                       . "🔹 <b>Minimal:</b> Rp 100\n"
                       . "━━━━━━━━━━━━━━━━━━\n"
                       . "📝 <b>Nominal Ditentukan:</b>\n"
                       . "👉 <code>[ Menunggu Input... ]</code>\n\n"
                       . "💡 <i>Ketik langsung nominal via chat, atau gunakan tombol di bawah:</i>";

            $qtyKeyboard = [
                'inline_keyboard' => [
                    [make_btn('Rp 10.000', 'bb_nom:10000', 'primary'), make_btn('Rp 25.000', 'bb_nom:25000', 'primary')],
                    [make_btn('Rp 50.000', 'bb_nom:50000', 'primary'), make_btn('Rp 100.000', 'bb_nom:100000', 'primary')],
                    [make_btn('1', 'kp:1', 'primary'), make_btn('2', 'kp:2', 'primary'), make_btn('3', 'kp:3', 'primary')],
                    [make_btn('4', 'kp:4', 'primary'), make_btn('5', 'kp:5', 'primary'), make_btn('6', 'kp:6', 'primary')],
                    [make_btn('7', 'kp:7', 'primary'), make_btn('8', 'kp:8', 'primary'), make_btn('9', 'kp:9', 'primary')],
                    [make_btn('⌫ Hapus', 'kp:del', 'danger'), make_btn('0', 'kp:0', 'primary'), make_btn('000', 'kp:000', 'primary')],
                    [make_btn('⚪ Ketik Nominal...', 'noop', 'primary')],
                    [make_btn('🏠 Batalkan Transaksi', 'wz_cancel', 'danger')]
                ]
            ];
            update_screen($chatId, $messageId, $promptQty, $qtyKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        $isCekBayar = false;
        if ($activeState['server'] === 'api4' || $activeState['server'] === 'api2') {
            if (!str_starts_with($skuUp, 'CEK') && str_starts_with($skuUp, 'C') && strlen($skuUp) >= 4 && !str_starts_with($skuUp, 'COMBO') && !str_starts_with($skuUp, 'CODM') && !str_starts_with($skuUp, 'CPSBB') && !preg_match('/^C\d+BB$/', $skuUp)) {
                $isCekBayar = true;
            } elseif (str_starts_with($skuUp, 'INQ')) {
                $isCekBayar = true;
            }
        }

        if ($isCekBayar) {
            $doInquiry = true;
            $inqServer = $activeState['server'];
            $inqSku = $activeState['sku'];
            $inqTarget = $targetFinal;
            $inqName = $activeState['name'];
        } else {
            $activeState['target'] = $targetFinal;
            $activeState['step'] = 'await_confirm';
            save_downline_state($stateDir, $teleId, $activeState);

            $accLine = !empty($activeState['account_name']) ? ("\n👤 <b>Nama Akun:</b> <code>" . htmlspecialchars($activeState['account_name']) . "</code>") : "";
            $confirmTxt = "⚡ <b>KONFIRMASI PEMBELIAN</b>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "📦 <b>Paket:</b> {$activeState['name']}\n"
                        . "🎯 <b>Tujuan:</b> <code>{$targetFinal}</code>{$accLine}\n"
                        . "🏷️ <b>Kode:</b> <code>{$activeState['sku']}</code>\n"
                        . "💰 <b>Total:</b> <code>Rp " . number_format($activeState['price'], 0, ',', '.') . "</code>\n"
                        . "💵 <b>Saldo:</b> {$formattedSaldo}\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "⚠️ <i>Pastikan data sudah benar. Klik Konfirmasi untuk memproses:</i>";

            $confirmKeyboard = [
                'inline_keyboard' => [
                    [make_btn('✅ Konfirmasi & Bayar Sekarang', 'wz_do_buy', 'success')],
                    [make_btn('🏠 Batalkan Transaksi', 'wz_cancel', 'danger')]
                ]
            ];

            update_screen($chatId, $messageId, $confirmTxt, $confirmKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }
    }

    // --------------------------------------------------------------------
    // BATALKAN WIZARD / ALERT STOK HABIS
    // --------------------------------------------------------------------
    if ($text === 'wz_cancel' || $text === 'alert_stok_habis') {
        if ($text === 'alert_stok_habis') {
            if (!empty($callbackId)) {
                sendTeleApi('answerCallbackQuery', [
                    'callback_query_id' => $callbackId,
                    'text'              => '🔴 Stok produk ini sedang HABIS! Silakan pilih produk berstatus 🟢 hijau.',
                    'show_alert'        => true
                ], $botToken);
            }
            return true;
        }
        clear_downline_state($stateDir, $teleId);
        update_screen($chatId, $messageId, "🚫 <b>Pembelian Dibatalkan.</b>\n\nSilakan pilih menu di bawah ini untuk melanjutkan:", [
            'inline_keyboard' => [
                [make_btn('🛒 Pilih Produk Lain', 'nav_buy_server', 'success')],
                [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
            ]
        ], $botToken, $downlineDir, $teleId, $downline, true);
        return true;
    }

    // --------------------------------------------------------------------
    // INPUT CHAT MANUAL NOMOR TUJUAN & NOMINAL BEBAS (QTY)
    // --------------------------------------------------------------------
    $activeState = get_downline_state($stateDir, $teleId);

    // Sub-Alur A: Chat Manual Nominal Bebas (await_qty)
    if ($activeState && ($activeState['step'] ?? '') === 'await_qty' && !$isCallback) {
        if (!empty($messageId)) {
            sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
        }

        $rawNominal = (int)preg_replace('/\D/', '', $text);
        if ($rawNominal < 100) {
            $promptQty = "⚠️ <b>Nominal Terlalu Kecil!</b>\n"
                       . "━━━━━━━━━━━━━━━━━━\n"
                       . "Minimal nominal bebas (qty) adalah <b>Rp 100</b>.\n"
                       . "Silakan ketik ulang nominal yang sesuai:";
            update_screen($chatId, $activeState['prompt_msg'] ?? null, $promptQty, [
                'inline_keyboard' => [
                    [make_btn('Rp 10.000', 'bb_nom:10000', 'primary'), make_btn('Rp 25.000', 'bb_nom:25000', 'primary')],
                    [make_btn('Rp 50.000', 'bb_nom:50000', 'primary'), make_btn('Rp 100.000', 'bb_nom:100000', 'primary')],
                    [make_btn('🏠 Batalkan Transaksi', 'wz_cancel', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        $adminFee   = (int)$activeState['price'];
        $totalBayar = $rawNominal + $adminFee;

        if ($downlineSaldo < $totalBayar) {
            $kurangText = "❌ <b>SALDO TIDAK CUKUP</b>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "📦 <b>Paket:</b> {$activeState['name']}\n"
                        . "💵 <b>Nominal Transfer (Qty):</b> <code>Rp " . number_format($rawNominal, 0, ',', '.') . "</code>\n"
                        . "🏷️ <b>Biaya Layanan:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n"
                        . "💰 <b>Total Bayar:</b> <code>Rp " . number_format($totalBayar, 0, ',', '.') . "</code>\n"
                        . "💵 <b>Saldo Anda:</b> <code>{$formattedSaldo}</code>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "💡 <i>Silakan isi saldo Anda terlebih dahulu untuk melanjutkan:</i>";
            update_screen($chatId, $activeState['prompt_msg'] ?? null, $kurangText, [
                'inline_keyboard' => [
                    [make_btn('💳 Topup Saldo Sekarang', 'nav_topup', 'success')],
                    [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        $activeState['qty']         = $rawNominal;
        $activeState['total_price'] = $totalBayar;
        $activeState['step']        = 'await_confirm';
        save_downline_state($stateDir, $teleId, $activeState);

        $accLine = !empty($activeState['account_name']) ? ("\n👤 <b>Nama Akun:</b> <code>" . htmlspecialchars($activeState['account_name']) . "</code>") : "";
        $confirmTxt = "⚡ <b>KONFIRMASI PEMBELIAN BEBAS NOMINAL</b>\n"
                    . "━━━━━━━━━━━━━━━━━━\n"
                    . "📦 <b>Paket:</b> {$activeState['name']}\n"
                    . "🎯 <b>Tujuan:</b> <code>{$activeState['target']}</code>{$accLine}\n"
                    . "🏷️ <b>Kode:</b> <code>{$activeState['sku']}</code>\n"
                    . "💵 <b>Nominal Transfer (Qty):</b> <code>Rp " . number_format($rawNominal, 0, ',', '.') . "</code>\n"
                    . "🏷️ <b>Biaya Layanan:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n"
                    . "💰 <b>Total Bayar:</b> <code>Rp " . number_format($totalBayar, 0, ',', '.') . "</code>\n"
                    . "💵 <b>Saldo Anda:</b> {$formattedSaldo}\n"
                    . "━━━━━━━━━━━━━━━━━━\n"
                    . "⚠️ <i>Pastikan data sudah benar. Klik Konfirmasi untuk memproses:</i>";

        $confirmKeyboard = [
            'inline_keyboard' => [
                [make_btn('✅ Konfirmasi & Bayar Sekarang', 'wz_do_buy', 'success')],
                [make_btn('🏠 Batalkan Transaksi', 'wz_cancel', 'danger')]
            ]
        ];
        update_screen($chatId, $activeState['prompt_msg'] ?? null, $confirmTxt, $confirmKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
        return true;
    }

    // Sub-Alur B: Chat Manual Nomor Tujuan (await_target)
    if ($activeState && ($activeState['step'] ?? '') === 'await_target' && !$isCallback) {
        if (!empty($messageId)) {
            sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
        }

        $rawTarget = preg_replace('/\D/', '', $text);
        if (strlen($rawTarget) < 4 || strlen($rawTarget) > 20) {
            $promptInput = "⚠️ <b>Nomor tujuan tidak valid!</b>\n"
                         . "━━━━━━━━━━━━━━━━━━\n"
                         . "Harap masukkan nomor tujuan yang benar:";
            update_screen($chatId, $activeState['prompt_msg'] ?? null, $promptInput, telebot_build_numpad_keyboard('kp', 'wz_cancel', 'kp_ok', false), $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        $targetFinal = $rawTarget;
        if (str_starts_with($targetFinal, '62')) {
            $targetFinal = '0' . substr($targetFinal, 2);
        }

        $skuUp = strtoupper($activeState['sku']);
        $isBebasNominal = !empty($activeState['is_bebas_nominal']) || telebot_is_bebas_nominal($skuUp, $activeState['name'] ?? '', $activeState['server'] ?? '');

        // Auto Cek Nama Akun E-Wallet (Input Chat Manual)
        $emoneyCekCode = telebot_get_emoney_cek_code($skuUp, $activeState['name'] ?? '', $activeState['category'] ?? '');
        if ($emoneyCekCode && empty($activeState['account_name'])) {
            $parsedAccName = telebot_check_emoney_name($emoneyCekCode, $targetFinal, $ownerApiKey);
            if (!empty($parsedAccName)) {
                $activeState['account_name'] = $parsedAccName;
            }
        }

        // Jika produk bebas nominal: Alihkan wizard ke tahap input Qty
        if ($isBebasNominal) {
            $activeState['target'] = $targetFinal;
            $activeState['step']   = 'await_qty';
            $activeState['buffer'] = '';
            save_downline_state($stateDir, $teleId, $activeState);

            $promptQty = "💵 <b>INPUT NOMINAL BEBAS (QTY)</b>\n"
                       . "━━━━━━━━━━━━━━━━━━\n"
                       . "📦 <b>Paket:</b> {$activeState['name']}\n"
                       . "🎯 <b>Tujuan:</b> <code>{$targetFinal}</code>\n"
                       . "🏷️ <b>Biaya Layanan:</b> Rp " . number_format($activeState['price'], 0, ',', '.') . "\n"
                       . "🔹 <b>Minimal:</b> Rp 100\n"
                       . "━━━━━━━━━━━━━━━━━━\n"
                       . "📝 <b>Nominal Ditentukan:</b>\n"
                       . "👉 <code>[ Menunggu Input... ]</code>\n\n"
                       . "💡 <i>Ketik langsung nominal via chat, atau gunakan tombol di bawah:</i>";

            $qtyKeyboard = [
                'inline_keyboard' => [
                    [make_btn('Rp 10.000', 'bb_nom:10000', 'primary'), make_btn('Rp 25.000', 'bb_nom:25000', 'primary')],
                    [make_btn('Rp 50.000', 'bb_nom:50000', 'primary'), make_btn('Rp 100.000', 'bb_nom:100000', 'primary')],
                    [make_btn('1', 'kp:1', 'primary'), make_btn('2', 'kp:2', 'primary'), make_btn('3', 'kp:3', 'primary')],
                    [make_btn('4', 'kp:4', 'primary'), make_btn('5', 'kp:5', 'primary'), make_btn('6', 'kp:6', 'primary')],
                    [make_btn('7', 'kp:7', 'primary'), make_btn('8', 'kp:8', 'primary'), make_btn('9', 'kp:9', 'primary')],
                    [make_btn('⌫ Hapus', 'kp:del', 'danger'), make_btn('0', 'kp:0', 'primary'), make_btn('000', 'kp:000', 'primary')],
                    [make_btn('⚪ Ketik Nominal...', 'noop', 'primary')],
                    [make_btn('🏠 Batalkan Transaksi', 'wz_cancel', 'danger')]
                ]
            ];
            update_screen($chatId, $activeState['prompt_msg'] ?? null, $promptQty, $qtyKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        $isCekBayar = false;
        if ($activeState['server'] === 'api4' || $activeState['server'] === 'api2') {
            if (!str_starts_with($skuUp, 'CEK') && str_starts_with($skuUp, 'C') && strlen($skuUp) >= 4 && !str_starts_with($skuUp, 'COMBO') && !str_starts_with($skuUp, 'CODM') && !str_starts_with($skuUp, 'CPSBB') && !preg_match('/^C\d+BB$/', $skuUp)) {
                $isCekBayar = true;
            } elseif (str_starts_with($skuUp, 'INQ')) {
                $isCekBayar = true;
            }
        }

        if ($isCekBayar) {
            $doInquiry = true;
            $inqServer = $activeState['server'];
            $inqSku = $activeState['sku'];
            $inqTarget = $targetFinal;
            $inqName = $activeState['name'];
        } else {
            $activeState['target'] = $targetFinal;
            $activeState['step'] = 'await_confirm';
            save_downline_state($stateDir, $teleId, $activeState);

            $accLine = !empty($activeState['account_name']) ? ("\n👤 <b>Nama Akun:</b> <code>" . htmlspecialchars($activeState['account_name']) . "</code>") : "";
            $confirmTxt = "⚡ <b>KONFIRMASI PEMBELIAN</b>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "📦 <b>Paket:</b> {$activeState['name']}\n"
                        . "🎯 <b>Tujuan:</b> <code>{$targetFinal}</code>{$accLine}\n"
                        . "🏷️ <b>Kode:</b> <code>{$activeState['sku']}</code>\n"
                        . "💰 <b>Total:</b> <code>Rp " . number_format($activeState['price'], 0, ',', '.') . "</code>\n"
                        . "💵 <b>Saldo:</b> {$formattedSaldo}\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "⚠️ <i>Pastikan data sudah benar. Klik Konfirmasi untuk memproses:</i>";

            $confirmKeyboard = [
                'inline_keyboard' => [
                    [make_btn('✅ Konfirmasi & Bayar Sekarang', 'wz_do_buy', 'success')],
                    [make_btn('🏠 Batalkan Transaksi', 'wz_cancel', 'danger')]
                ]
            ];

            update_screen($chatId, $activeState['prompt_msg'] ?? null, $confirmTxt, $confirmKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }
    }

    // --------------------------------------------------------------------
    // FORMAT CEPAT KODE.TUJUAN & BEBAS NOMINAL (KODE.TUJUAN.NOMINAL)
    // --------------------------------------------------------------------
    if (!$isExecutingBuy && !$doInquiry && str_contains($text, '.')) {
        if (!empty($messageId)) {
            sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
        }

        $parts = explode('.', $text);
        if (count($parts) >= 2) {
            $candSku = strtoupper(trim($parts[0]));
            $candTarget = trim($parts[1]);
            $candQty = isset($parts[2]) ? (int)preg_replace('/\D/', '', $parts[2]) : 0;
            if ($candSku === 'BELI' && isset($parts[2])) {
                $candSku = strtoupper(trim($parts[1]));
                $candTarget = trim($parts[2]);
                $candQty = isset($parts[3]) ? (int)preg_replace('/\D/', '', $parts[3]) : 0;
            }
            if (!str_starts_with($candSku, 'XLAP') && preg_match('/^[A-Z0-9_\-]{3,15}$/', $candSku) && preg_match('/^[0-9]{4,25}$/', $candTarget)) {
                foreach ($ownerAllowedApis as $srv) {
                    $prods = fetch_bot_products_cached($botDir, $srv, $ownerApiKey);
                    foreach ($prods as $p) {
                        $c = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? '')));
                        if ($c === $candSku) {
                            $isBebas = telebot_is_bebas_nominal($candSku, $p['nama_produk'] ?? $p['nama'] ?? '', $p['filter'] ?? '');

                            if ($isBebas) {
                                if ($candQty < 100) {
                                    update_screen($chatId, $messageId, "⚠️ <b>Nominal Transfer Bebas Diperlukan!</b>\n\nFormat cepat produk bebas nominal wajib menyertakan nominal minimal Rp 100.\n<i>Contoh:</i> <code>{$candSku}.{$candTarget}.50000</code>", [
                                        'inline_keyboard' => [[make_btn('🏠 Kembali ke Menu', 'nav_menu_utama', 'danger')]]
                                    ], $botToken, $downlineDir, $teleId, $downline, false);
                                    return true;
                                }
                                $isExecutingBuy = true;
                                $execServer = $srv;
                                $execSku = $candSku;
                                $execTarget = $candTarget;
                                $execModal = (int)($p['harga'] ?? $p['harga_final'] ?? 0);
                                $execPrice = $candQty + $execModal + $effectiveMarkup;
                                $execName = $p['nama_produk'] ?? $p['nama'] ?? $candSku;
                                $execQty = $candQty;
                                break 2;
                            }

                            $isCekBayar = false;
                            if ($srv === 'api4' || $srv === 'api2') {
                                if (!str_starts_with($candSku, 'CEK') && str_starts_with($candSku, 'C') && strlen($candSku) >= 4 && !str_starts_with($candSku, 'COMBO') && !str_starts_with($candSku, 'CODM') && !str_starts_with($candSku, 'CPSBB') && !preg_match('/^C\d+BB$/', $candSku)) {
                                    $isCekBayar = true;
                                } elseif (str_starts_with($candSku, 'INQ')) {
                                    $isCekBayar = true;
                                }
                            }

                            if ($isCekBayar) {
                                $doInquiry = true;
                                $inqServer = $srv;
                                $inqSku = $candSku;
                                $inqTarget = $candTarget;
                                $inqName = $p['nama_produk'] ?? $p['nama'] ?? $candSku;
                            } else {
                                $isExecutingBuy = true;
                                $execServer = $srv;
                                $execSku = $candSku;
                                $execTarget = $candTarget;
                                $execModal = (int)($p['harga'] ?? $p['harga_final'] ?? 0);
                                $execPrice = $execModal + $effectiveMarkup;
                                $execName = $p['nama_produk'] ?? $p['nama'] ?? $candSku;
                                $execQty = 0;
                            }
                            break 2;
                        }
                    }
                }
            }
        }
    }

    // --------------------------------------------------------------------
    // EKSEKUSI INQUIRY (CEK TAGIHAN)
    // --------------------------------------------------------------------
    if (isset($doInquiry) && $doInquiry) {
        $activeState = get_downline_state($stateDir, $teleId);
        $targetMsgId = $isCallback ? $messageId : ($activeState['prompt_msg'] ?? null);

        update_screen($chatId, $targetMsgId, "⏳ <b>Mengecek Tagihan...</b>\n━━━━━━━━━━━━━━━━━━\nMohon tunggu sebentar, sistem sedang mengambil data tagihan Anda.", [], $botToken, $downlineDir, $teleId, $downline, true);
        
        $apiUrl = telebot_get_api_gateway_url();
        $inqPayload = [
            'action'      => 'inquiry',
            'api'         => $inqServer,
            'kode_produk' => $inqSku,
            'target'      => $inqTarget,
            'api_key'     => $ownerApiKey
        ];

        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($inqPayload),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-API-KEY: ' . $ownerApiKey,
                'X-Client-Secure: 1'
            ],
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $rawInqRes = curl_exec($ch);
        curl_close($ch);
        $inqJson = json_decode($rawInqRes, true);

        if ($inqJson && ($inqJson['status'] === true || $inqJson['success'] === true)) {
            $d = $inqJson['data'] ?? $inqJson;
            $tagihanAmount = (int)($d['total_tagihan'] ?? $d['ttag'] ?? 0);
            $adminFee = (int)($d['admin_fee'] ?? 0);
            $namaPelanggan = $d['nama_pelanggan'] ?? $d['nama'] ?? '-';
            $periode = $d['periode'] ?? '-';
            $payToken = $d['payment_token'] ?? '';
            $kodeBayar = $d['kode_bayar'] ?? $inqSku;

            $totalBayar = $tagihanAmount + $effectiveMarkup;

            save_downline_state($stateDir, $teleId, [
                'step'          => 'await_pay',
                'server'        => $inqServer,
                'sku'           => $inqSku,
                'kode_bayar'    => $kodeBayar,
                'target'        => $inqTarget,
                'name'          => $inqName,
                'price'         => $totalBayar,
                'modal'         => $tagihanAmount,
                'payment_token' => $payToken
            ]);

            $confirmTxt = "🧾 <b>RINCIAN TAGIHAN DITEMUKAN</b>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "👤 <b>Nama:</b> {$namaPelanggan}\n"
                        . "🎯 <b>Tujuan:</b> <code>{$inqTarget}</code>\n"
                        . "📅 <b>Periode:</b> {$periode}\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "💰 <b>Total Bayar:</b> <code>Rp " . number_format($totalBayar, 0, ',', '.') . "</code>\n"
                        . "💵 <b>Saldo Anda:</b> {$formattedSaldo}\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "⚠️ <i>Klik Bayar Tagihan untuk melunasi:</i>";

            $confirmKeyboard = [
                'inline_keyboard' => [
                    [make_btn('💳 Bayar Tagihan Sekarang', 'wz_do_pay', 'success')],
                    [make_btn('🏠 Batalkan', 'wz_cancel', 'danger')]
                ]
            ];

            update_screen($chatId, $targetMsgId, $confirmTxt, $confirmKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        } else {
            $rawErrMsg = $inqJson['message'] ?? $inqJson['keterangan'] ?? 'Tagihan tidak ditemukan atau ID salah.';
            $errMsg = telebot_sanitize_error_message($rawErrMsg);
            $failTxt = "❌ <b>CEK TAGIHAN GAGAL</b>\n"
                     . "━━━━━━━━━━━━━━━━━━\n"
                     . "⚠️ <b>Alasan:</b> " . htmlspecialchars($errMsg) . "\n"
                     . "🎯 <b>Tujuan:</b> <code>{$inqTarget}</code>\n"
                     . "━━━━━━━━━━━━━━━━━━\n"
                     . "<i>Silakan periksa kembali nomor tujuan Anda.</i>";
            
            update_screen($chatId, $targetMsgId, $failTxt, [
                'inline_keyboard' => [
                    [make_btn('🔙 Coba Lagi', 'wz_cancel', 'primary')],
                    [make_btn('🏠 Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }
    }

    // --------------------------------------------------------------------
    // EKSEKUSI PEMBELIAN (WIZARD KONFIRMASI / FORMAT CEPAT / PELUNASAN TAGIHAN)
    // --------------------------------------------------------------------
    $paymentToken = null;

    if ($text === 'wz_do_buy' || $text === 'wz_do_pay') {
        if (!empty($messageId)) {
            sendTeleApi('editMessageReplyMarkup', [
                'chat_id'      => $chatId,
                'message_id'   => $messageId,
                'reply_markup' => [
                    'inline_keyboard' => [
                        [make_btn('⏳ Sedang Memproses Pesanan...', 'noop', 'primary')]
                    ]
                ]
            ], $botToken);
        }
    }

    if ($text === 'wz_do_buy') {
        $activeState = get_downline_state($stateDir, $teleId);
        if ($activeState && !empty($activeState['target']) && !empty($activeState['sku'])) {
            $isExecutingBuy = true;
            $execServer     = $activeState['server'] ?? 'api1';
            $execSku        = $activeState['sku'];
            $execTarget     = $activeState['target'];
            $execPrice      = (int)($activeState['total_price'] ?? $activeState['price']);
            $execName       = $activeState['name'];
            $execModal      = (int)$activeState['modal'];
            $execQty        = !empty($activeState['qty']) ? (int)$activeState['qty'] : 0;
            clear_downline_state($stateDir, $teleId);
        }
    } elseif ($text === 'wz_do_pay') {
        $activeState = get_downline_state($stateDir, $teleId);
        if ($activeState && !empty($activeState['payment_token'])) {
            $isExecutingBuy = true;
            $execServer     = $activeState['server'] ?? 'api4';
            $execSku        = $activeState['kode_bayar'] ?? $activeState['sku'];
            $execTarget     = $activeState['target'];
            $execPrice      = (int)$activeState['price'];
            $execName       = $activeState['name'];
            $execModal      = (int)$activeState['modal'];
            $execQty        = 0;
            $paymentToken   = $activeState['payment_token'];
            clear_downline_state($stateDir, $teleId);
        }
    }

    if ($isExecutingBuy) {
        $downlineName = htmlspecialchars($downline['name'] ?? 'Mitra');
        $downlineUser = htmlspecialchars($downline['username'] ?? '-');

        $lockFile = $downlineDir . '/' . $teleId . '.lock';
        $lockFp = @fopen($lockFile, 'c');
        if (!$lockFp || !@flock($lockFp, LOCK_EX | LOCK_NB)) {
            if ($lockFp) @fclose($lockFp);
            update_screen($chatId, $messageId, "⏳ <b>Mohon Tunggu!</b> Transaksi Anda sebelumnya sedang diproses.", [
                'inline_keyboard' => [[make_btn('🏠 Kembali ke Menu', 'nav_menu_utama', 'danger')]]
            ], $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        $curDlSaldo = (int)($downline['saldo'] ?? 0);
        if ($curDlSaldo < $execPrice) {
            @flock($lockFp, LOCK_UN); @fclose($lockFp); @unlink($lockFile);
            $kurangText = "❌ <b>SALDO TIDAK CUKUP</b>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "📦 <b>Paket:</b> {$execName}\n"
                        . "💰 <b>Harga/Total:</b> <code>Rp " . number_format($execPrice, 0, ',', '.') . "</code>\n"
                        . "💵 <b>Saldo Anda:</b> <code>{$formattedSaldo}</code>\n"
                        . "━━━━━━━━━━━━━━━━━━\n"
                        . "💡 <i>Silakan isi saldo Anda terlebih dahulu untuk melanjutkan:</i>";
            update_screen($chatId, $messageId, $kurangText, [
                'inline_keyboard' => [
                    [make_btn('💳 Topup Saldo Sekarang', 'nav_topup', 'success')],
                    [make_btn('🏠 Kembali ke Menu', 'nav_menu_utama', 'danger')]
                ]
            ], $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        // 1. Potong saldo downline di awal secara atomik sesuai total harga (Qty + Admin)
        $deductResult = deduct_downline_balance($downlineDir, $teleId, $execPrice);
        if ($deductResult === false) {
            @flock($lockFp, LOCK_UN); @fclose($lockFp); @unlink($lockFile);
            update_screen($chatId, $messageId, "❌ Gagal memotong saldo downline. Silakan coba lagi.", [
                'inline_keyboard' => [[make_btn('🏠 Kembali ke Menu', 'nav_menu_utama', 'danger')]]
            ], $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        // SINKRONISASI MUTLAK: Perbarui sisa saldo di memori array lokal downline
        $sisaSaldoDownline = $deductResult;
        $downline['saldo'] = $deductResult;

        $refIdBot = 'BOT_' . date('YmdHis') . '_' . rand(100, 999);

        $trxRecord = [
            'ref_id'      => $refIdBot,
            'tele_id'     => $teleId,
            'downline'    => $downlineName . ' (' . $downlineUser . ')',
            'server'      => $execServer,
            'kode_produk' => $execSku,
            'nama_produk' => $execName,
            'target'      => $execTarget,
            'harga'       => $execPrice,
            'qty'         => (!empty($execQty) ? $execQty : 0),
            'modal_h2h'   => $execModal,
            'laba_upline' => $effectiveMarkup,
            'status'      => 'PENDING',
            'sn'          => '-',
            'message'     => 'Menghubungi server penyedia...',
            'created_at'  => date('Y-m-d H:i:s')
        ];
        save_downline_trx($historyDir, $trxRecord);

        update_screen($chatId, $messageId, "⏳ <b>Sedang Memproses Order...</b>\n━━━━━━━━━━━━━━━━━━\n• Produk: <b>{$execName}</b>\n• Tujuan: <code>{$execTarget}</code>\n" . (!empty($execQty) ? "• Qty   : <code>Rp " . number_format($execQty, 0, ',', '.') . "</code>\n" : "") . "• RefID : <code>{$refIdBot}</code>\n━━━━━━━━━━━━━━━━━━\n<i>Menembus gateway pusat, mohon tunggu...</i>", [], $botToken, $downlineDir, $teleId, $downline, true);

        // 2. Relay order ke Gateway Sentral H2H dengan parameter qty
        $apiUrl = telebot_get_api_gateway_url();

        $orderPayload = [
            'action'      => isset($paymentToken) ? 'bayar' : 'order',
            'api'         => $execServer,
            'refid'       => $refIdBot,
            'api_key'     => $ownerApiKey
        ];

        if (isset($paymentToken)) {
            $orderPayload['payment_token'] = $paymentToken;
        } else {
            $orderPayload['kode_produk'] = $execSku;
            $orderPayload['target']      = $execTarget;
            if (!empty($execQty) && $execQty > 0) {
                $orderPayload['qty'] = $execQty;
            }
        }

        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($orderPayload),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-API-KEY: ' . $ownerApiKey,
                'X-Client-Secure: 1'
            ],
            CURLOPT_TIMEOUT        => 35,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $rawOrderRes = curl_exec($ch);
        curl_close($ch);
        $resOrderJson = json_decode($rawOrderRes, true);

        @flock($lockFp, LOCK_UN); @fclose($lockFp); @unlink($lockFile);

        $isSuccess = false;
        $isPending = false;
        $rawMsg = '';
        $rawSn = '-';

        if (is_array($resOrderJson)) {
            $trxSt = strtoupper((string)($resOrderJson['trx_status'] ?? ($resOrderJson['data']['status_trx'] ?? '')));
            $rawMsg = $resOrderJson['message'] ?? ($resOrderJson['data']['keterangan'] ?? '');
            $rawSn = $resOrderJson['sn'] ?? ($resOrderJson['data']['sn'] ?? '-');
            if ($resOrderJson['status'] === true || in_array($trxSt, ['BERHASIL', 'PENDING'], true)) {
                if ($trxSt === 'BERHASIL') {
                    $isSuccess = true;
                } else {
                    $isPending = true;
                }
            }
        }

        // 3. Auto-refund 100% bila order ditolak server pusat (DENGAN SENSOR ERROR & SINKRONISASI MEMORI)
        if (!$isSuccess && !$isPending) {
            if (function_exists('add_downline_balance')) {
                $refundedBalance = add_downline_balance($downlineDir, $teleId, $execPrice);
                $downline['saldo'] = $refundedBalance;
            }
            $cleanReason = telebot_sanitize_error_message($rawMsg ?: 'Transaksi ditolak oleh server penyedia');
            $trxRecord['status']      = 'GAGAL';
            $trxRecord['is_refunded'] = true;
            $trxRecord['message']     = $cleanReason;
            save_downline_trx($historyDir, $trxRecord);

            $failText = "❌ <b>TRANSAKSI GAGAL</b>\n"
                      . "━━━━━━━━━━━━━━━━━━\n"
                      . "⚠️ <b>Alasan:</b> " . htmlspecialchars($cleanReason) . "\n"
                      . "📦 <b>Produk:</b> {$execName}\n"
                      . "🎯 <b>Tujuan:</b> <code>{$execTarget}</code>\n"
                      . "━━━━━━━━━━━━━━━━━━\n"
                      . "💰 <i>Saldo <b>Rp " . number_format($execPrice, 0, ',', '.') . "</b> telah dikembalikan utuh.</i>";

            $failKeyboard = [
                'inline_keyboard' => [
                    [
                        make_btn('🛒 Coba Beli Lagi', 'nav_buy_server', 'success'),
                        make_btn('💳 Topup Saldo', 'nav_topup', 'primary')
                    ],
                    [make_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ];

            update_screen($chatId, $messageId, $failText, $failKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        // 4. Order Masih Pending / Dalam Antrean Pusat
        if ($isPending) {
            $trxRecord['status']  = 'PENDING';
            $trxRecord['sn']      = ($rawSn && $rawSn !== '-') ? $rawSn : 'Sedang Diproses Pusat';
            $trxRecord['message'] = $rawMsg ?: 'Transaksi sedang dalam antrean pemrosesan server';
            save_downline_trx($historyDir, $trxRecord);

            $pendingText = "⏳ <b>PESANAN SEDANG DIPROSES</b>\n"
                         . "━━━━━━━━━━━━━━━━━━\n"
                         . "📦 <b>Produk:</b> {$execName}\n"
                         . "🎯 <b>Tujuan:</b> <code>{$execTarget}</code>\n"
                         . "🆔 <b>RefID:</b> <code>{$refIdBot}</code>\n"
                         . "💵 <b>Sisa Saldo:</b> <code>Rp " . number_format($sisaSaldoDownline, 0, ',', '.') . "</code>\n"
                         . "━━━━━━━━━━━━━━━━━━\n"
                         . "🔄 <i>Transaksi masuk antrean pusat. Anda akan menerima notifikasi saat SN terbit.</i>";

            $receiptKeyboard = [
                'inline_keyboard' => [
                    [make_btn('🔄 Cek Status Transaksi', "dl_chk:{$refIdBot}", 'primary')],
                    [make_btn('🛒 Beli Produk Lagi', 'nav_buy_server', 'success')],
                    [make_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'danger')]
                ]
            ];

            update_screen($chatId, $messageId, $pendingText, $receiptKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
            return true;
        }

        // 5. Order Langsung Sukses Seketika -> Struk Resmi
        $trxRecord['status']  = 'BERHASIL';
        $trxRecord['sn']      = $rawSn;
        $trxRecord['message'] = $rawMsg ?: 'Transaksi berhasil diproses';
        save_downline_trx($historyDir, $trxRecord);

        $successText = "✅ <b>TRANSAKSI BERHASIL!</b>\n"
                     . "━━━━━━━━━━━━━━━━━━\n"
                     . "📦 <b>Produk:</b> {$execName}\n"
                     . "🎯 <b>Tujuan:</b> <code>{$execTarget}</code>\n"
                     . "🏷️ <b>SN/Resi:</b> <code>{$rawSn}</code>\n"
                     . "🆔 <b>RefID:</b> <code>{$refIdBot}</code>\n"
                     . "💵 <b>Sisa Saldo:</b> <code>Rp " . number_format($sisaSaldoDownline, 0, ',', '.') . "</code>\n"
                     . "━━━━━━━━━━━━━━━━━━\n"
                     . "🎉 <i>Terima kasih telah bertransaksi di {$botTitle}!</i>";

        $receiptKeyboard = [
            'inline_keyboard' => [
                [make_btn('🧾 Salin Struk Penjualan', "dl_struk:{$refIdBot}", 'primary')],
                [make_btn('🛒 Beli Produk Lagi', 'nav_buy_server', 'success')],
                [make_btn('🏠 Kembali ke Menu Utama', 'nav_menu_utama', 'danger')]
            ]
        ];

        update_screen($chatId, $messageId, $successText, $receiptKeyboard, $botToken, $downlineDir, $teleId, $downline, true);
        return true;
    }

    return false;
}