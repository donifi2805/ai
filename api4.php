<?php
// api/api4.php - Endpoint H2H AkrabOke (Minimalist Inquiry Architecture, Robust CBPJS/CPLA/CPAM Bill Parser, Independent Order RefID Generator, Multi-Wallet Isolation, Emergency Queue Interceptor & Upstream Balance Cloaking 'Admin belum restok', Auto-Detection Tag 'jenis_produk' [beli_langsung, bebasnominal, cek&bayar, ceknama], Clash of Clans Whitelist, Explicit By.U Whitelist & Strict Upstream HTML 507/Timeout Shield)
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY, X-Client-Secure, X-Session-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// PATH TERBARU: auth_helper di dalam sysdatabase/
require_once __DIR__ . '/sysdatabase/auth_helper.php';

// INTEGRASI SISTEM DARURAT (EMERGENCY HELPER)
if (file_exists(__DIR__ . '/emergency_api.php')) {
    require_once __DIR__ . '/emergency_api.php';
}

// CEK STATUS ON/OFF SERVER API4
check_api_status_or_die('api4');

// ========================================================================
// 1. HELPER DETEKSI JENIS PRODUK (beli_langsung, bebasnominal, cek&bayar, ceknama)
// ========================================================================
function detect_jenis_produk($kode, $nama, $filter = '') {
    $c = strtoupper(trim((string)$kode));
    $n = strtoupper(trim((string)$nama));
    $f = strtoupper(trim((string)$filter));

    // 0. Pengecualian Utama Produk Pulsa & Kuota By.U (Wajib beli_langsung)
    if (
        strpos($c, 'BYU') === 0 || 
        strpos($c, 'VBYU') === 0 || 
        strpos($c, 'BY.U') === 0 || 
        strpos($c, 'BY_U') === 0 || 
        strpos($c, 'BY-U') === 0 ||
        strpos($n, 'BYU') !== false || 
        strpos($n, 'BY.U') !== false || 
        strpos($n, 'BY U') !== false
    ) {
        return 'beli_langsung';
    }

    // 1. Pengecualian Eksplisit Game Clash of Clans & Game berawalan 'C' / 'B' (Wajib beli_langsung)
    if (
        strpos($n, 'CLASH OF CLANS') !== false ||
        strpos($n, 'CLASH OF CLAN') !== false ||
        strpos($n, 'CLASH ROYALE') !== false ||
        strpos($c, 'CPSBB') === 0 ||                // Clash of Clans Gold Pass / Pass
        preg_match('/^C\d+BB$/', $c) ||             // Clash of Clans: C5BB, C8BB, C12BB, C25BB, C65BB, C140BB, dst.
        strpos($c, 'CODM') === 0 || 
        strpos($c, 'COD1584') === 0 ||
        preg_match('/^CR\d+$/', $c) ||              // Clash Royale: CR1, CR2, CR3, CR4, CR5
        $c === 'CRDPASS' || 
        $c === 'CRGPASS' ||
        strpos($c, 'CAB') === 0 || 
        strpos($c, 'CAM') === 0 || 
        strpos($c, 'CAD') === 0 || 
        strpos($c, 'CAS') === 0 || 
        strpos($c, 'CAW') === 0 ||
        strpos($c, 'CPI') === 0 || 
        strpos($c, 'CPT') === 0 ||
        strpos($c, 'BNI') === 0 || 
        strpos($c, 'BSAF') === 0 || 
        strpos($c, 'BEIN') === 0 || 
        strpos($c, 'BERITA') === 0 || 
        strpos($c, 'BOLAGASS') === 0 || 
        strpos($c, 'BASICGSPL') === 0 ||
        strpos($c, 'BELI-') === 0
    ) {
        return 'beli_langsung';
    }

    // 2. Kategori: bebasnominal
    // Produk dengan filter NOMINAL BEBAS, awalan BBS, atau nama memuat frasa Bebas Nominal
    if (
        $f === 'NOMINAL BEBAS' || 
        strpos($c, 'BBS') === 0 || 
        strpos($n, 'BEBAS NOMINAL') !== false
    ) {
        return 'bebasnominal';
    }

    // 3. Kategori: ceknama (Awalan CEK seperti CEKPLN, CEKOVO, CEKLINK, CEKDANA atau nama memuat CEK NAMA / CEK ID)
    if (
        strpos($c, 'CEK') === 0 || 
        strpos($n, 'CEK NAMA') !== false || 
        strpos($n, 'CEK ID') !== false
    ) {
        return 'ceknama';
    }

    // 4. Kategori: cek&bayar (Tagihan Pascabayar PPOB 2-Step)
    // a. Kode transaksi yang mengandung kata kunci Inquiry & Pembayaran resmi
    if (
        strpos($c, 'BYR') !== false ||
        strpos($c, 'INQ') !== false ||
        strpos($c, 'PAY') !== false ||
        strpos($c, 'LIST') !== false ||
        strpos($c, 'CSC') === 0 ||
        $c === 'MPNPJK'
    ) {
        return 'cek&bayar';
    }

    // b. Pola pasangan Tagihan Cek ('C...') & Bayar ('B...') PPOB
    if (
        strpos($c, 'CPAM') === 0 || strpos($c, 'BPAM') === 0 ||
        strpos($c, 'CBPJS') === 0 || strpos($c, 'BBPJS') === 0 ||
        strpos($c, 'CPLA') === 0 || strpos($c, 'BPLA') === 0 ||
        strpos($c, 'CPBB') === 0 || strpos($c, 'BPBB') === 0 ||
        strpos($c, 'CSAM') === 0 || strpos($c, 'BSAM') === 0 ||
        strpos($c, 'CTEL') === 0 || strpos($c, 'BTEL') === 0 ||
        strpos($c, 'CTV') === 0 || strpos($c, 'BTV') === 0 ||
        strpos($c, 'CFNC') === 0 || strpos($c, 'BFNC') === 0 ||
        strpos($c, 'CKREDIT') === 0 || strpos($c, 'BKREDIT') === 0 ||
        strpos($c, 'CKSP') === 0 || strpos($c, 'BKSP') === 0 ||
        strpos($c, 'CIPL') === 0 || strpos($c, 'BIPL') === 0 ||
        strpos($c, 'CINSR') === 0 || strpos($c, 'BINSR') === 0 ||
        strpos($c, 'CTELP') === 0 || strpos($c, 'BTELP') === 0 ||
        strpos($c, 'CDTELP') === 0 || strpos($c, 'BDTELP') === 0 ||
        strpos($c, 'CDPKT') === 0 || strpos($c, 'BDPKT') === 0 ||
        strpos($c, 'CMDT') === 0 || strpos($c, 'BMDT') === 0 ||
        strpos($c, 'CNTPLA') === 0 || strpos($c, 'BNTPLA') === 0 ||
        strpos($c, 'CTILANG') === 0 || strpos($c, 'BTILANG') === 0 ||
        strpos($c, 'CHOME') === 0 || strpos($c, 'BHOME') === 0 ||
        strpos($c, 'CKPRBTN') === 0 || strpos($c, 'BKPRBTN') === 0 ||
        strpos($c, 'CKK') === 0 || strpos($c, 'BKK') === 0 ||
        strpos($c, 'CCOMET') === 0 || strpos($c, 'BCOMET') === 0
    ) {
        return 'cek&bayar';
    }

    // c. Deteksi kelompok filter tagihan pascabayar
    if (
        $f === 'TAGIHAN' || 
        $f === 'AIR PDAM' || 
        $f === 'TAGIHAN PBB' || 
        $f === 'PASCABAYAR'
    ) {
        if ((strpos($c, 'C') === 0 || strpos($c, 'B') === 0) && strpos($c, 'BYU') !== 0 && strpos($c, 'BNI') !== 0 && strpos($c, 'CEK') !== 0) {
            return 'cek&bayar';
        }
    }

    // 5. Default: beli_langsung
    return 'beli_langsung';
}

// ========================================================================
// 2. HELPER PARSER TAGIHAN, NAMA PELANGGAN, DETAIL LEMBAR & TOKEN PLN
// ========================================================================
function extract_tagihan_amount($rawText, $inqData = []) {
    $candidates = [];

    if (is_array($inqData)) {
        foreach (['total_bayar', 'tagihan', 'jumlah', 'total', 'bill_amount', 'ttag', 'total_tagihan', 'nominal'] as $f) {
            if (isset($inqData[$f]) && is_numeric($inqData[$f]) && (int)$inqData[$f] > 0) {
                $candidates[] = (int)$inqData[$f];
            }
        }
    }

    $normalizedText = str_replace(["\r", "\n"], ' ', $rawText);
    $patterns = [
        '/(?:TTAG|TOTAL\s*BAYAR|TOTAL\s*TAGIHAN|JUMLAH\s*TAGIHAN)[\:\.\s\/]+(?:RP\.?)?\s*([\d\.\,]+)/i',
        '/(?:TAG|TAGIHAN)[\:\.\s\/]+(?:RP\.?)?\s*([\d\.\,]+)/i',
        '/\/RP\.?\s*([\d\.\,]+)/i',
        '/(?:RP\.?)\s*([\d\.\,]+)(?=\/|\s*ANGSURAN|\s*PERIODE)/i',
        '/\/(\d{4,9})\/(?:\d{3,5})\//i',
        '/RP\.?\s*([\d\.\,]+)/i'
    ];

    foreach ($patterns as $pattern) {
        if (preg_match_all($pattern, $normalizedText, $matches)) {
            foreach ($matches[1] as $val) {
                $cleanVal = (int)preg_replace('/[^\d]/', '', $val);
                if ($cleanVal >= 100) {
                    $candidates[] = $cleanVal;
                }
            }
        }
    }

    return empty($candidates) ? 0 : max($candidates);
}

function extract_customer_name($rawText, $inqData = []) {
    if (is_array($inqData)) {
        foreach (['nama', 'nama_pelanggan', 'customer_name', 'name', 'nama_plg', 'cust_name'] as $f) {
            if (!empty($inqData[$f]) && is_string($inqData[$f]) && strlen(trim($inqData[$f])) > 2) {
                return strtoupper(trim($inqData[$f]));
            }
        }
    }

    $normalizedText = str_replace(["\r", "\n"], ' ', $rawText);
    $patterns = [
        '/(?:SN)[\:\.\s\/]+(?:NAMA[\:\.\s\/]+)?([A-Z0-9\s\.\,\'\-]{2,40})(?=\/(?:TAG|TTAG|TARIF|DAYA|ADMIN|ADM|BLN|PERIODE))/i',
        '/\b(?:A\/N|AN|NAMA|NAMA\s*PELANGGAN|NAMA\s*PLG|CUST|PLG)\b[\:\.\s\/]+([A-Z0-9\s\.\,\'\-]{2,40})(?=\s*(?:\/|\.|\bTAG\b|\bTTAG\b|\bTARIF\b|\bDAYA\b|\bTOTAL\b|\bADM\b|\bRP\b|\bBLN\b|\bPERIODE\b|$))/i',
        '/\b(?:A\/N|AN|NAMA)\b[\:\.\s\/]+([A-Z0-9\s\.\,\'\-]{2,35})/i'
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $normalizedText, $matches)) {
            $candidate = trim($matches[1]);
            $candidate = preg_replace('/^(PLN|PDAM|BPJS|KESEHATAN|KETENAGAKERJAAN|PASCA|PREPAID|POSTPAID)\s+/i', '', $candidate);
            $candidate = trim($candidate, " \t\n\r\0\x0B,.-/:#");
            if (strlen($candidate) >= 2 && !preg_match('/^(TAG|TOTAL|SUKSES|BERHASIL|GAGAL|PENDING|PROSES|SUDAH|PERNAH)$/i', $candidate)) {
                return strtoupper($candidate);
            }
        }
    }

    return '-';
}

function extract_bill_details($rawText, $inqData = []) {
    $text = str_replace(["\r", "\n"], ' ', $rawText);
    $details = [
        'periode'    => '-',
        'lembar'     => '1 Lembar',
        'tarif_daya' => '-'
    ];

    if (preg_match('/(?:JMLBLN[\:\.\s\/]+(\d+)|\b(\d+)\s*(?:LEM|LEMBAR|BLN|BULAN)\b)/i', $text, $mLem)) {
        $lemCount = !empty($mLem[1]) ? $mLem[1] : (!empty($mLem[2]) ? $mLem[2] : '1');
        $details['lembar'] = $lemCount . ' Lembar';
    }

    if (preg_match('/\b(?:BLN|BULAN|PERIODE|PER)\b[\:\.\s\/]+([A-Z0-9\/\-\s]{3,15})(?=(?:\/|\s|$))/i', $text, $mPer)) {
        $details['periode'] = strtoupper(trim($mPer[1], " \t\n\r\0\x0B,.-/"));
    }

    if (preg_match('/([RBITM]\d+[A-Z]*\s*\/\s*\d+\s*(?:VA|W)?)/i', $text, $mTar)) {
        $details['tarif_daya'] = strtoupper(trim($mTar[1]));
    }

    return $details;
}

function extract_clean_sn_or_token($rawText) {
    if (empty($rawText) || !is_string($rawText)) return '-';

    // INTERCEPTOR: Jika terdeteksi respon memuat tag HTML error, jangan ekstrak sebagai SN!
    if (preg_match('/<html|<!doctype|<body|<title/i', $rawText)) {
        return '-';
    }

    if (preg_match('/\b(\d{4}[-\s]?\d{4}[-\s]?\d{4}[-\s]?\d{4}[-\s]?\d{4})\b/', $rawText, $mToken)) {
        $digitsOnly = preg_replace('/\D/', '', $mToken[1]);
        if (strlen($digitsOnly) === 20) {
            return implode('-', str_split($digitsOnly, 4));
        }
    }

    if (preg_match('/(?:SN|TOKEN|VOUCHER|REF|STT)[\/\s\:\.\=]+([A-Za-z0-9\/\.\-]+)/i', $rawText, $mSn)) {
        $cand = trim($mSn[1], " \t\n\r\0\x0B,.-/ ");
        if (strlen($cand) >= 4 && !preg_match('/^(akan|sedang|diproses|gagal|sukses|berhasil|proses|pending)$/i', $cand) && !preg_match('/<html|<!doctype/i', $cand)) {
            return $cand;
        }
    }

    $sn = extract_sn_from_message($rawText);
    if (preg_match('/<html|<!doctype|<body|<title/i', (string)$sn)) {
        return '-';
    }
    return $sn;
}

function cleanup_expired_inquiry_tokens($dir, $maxAgeSeconds = 900) {
    if (!is_dir($dir)) return;
    if (mt_rand(1, 10) !== 1) return;

    $files = glob($dir . 'inq_*.json');
    if (!is_array($files)) return;
    $now = time();
    foreach ($files as $f) {
        if ($now - @filemtime($f) > $maxAgeSeconds) {
            @unlink($f);
        }
    }
}

function detect_subfilter($nama, $kode, $filter) {
    $namaUpper   = strtoupper($nama);
    $kodeUpper   = strtoupper($kode);
    $filterUpper = strtoupper($filter);

    // Prioritas By.U
    if (
        strpos($namaUpper, 'BYU') !== false || 
        strpos($namaUpper, 'BY.U') !== false || 
        strpos($namaUpper, 'BY U') !== false || 
        strpos($kodeUpper, 'BYU') === 0 || 
        strpos($kodeUpper, 'VBYU') === 0
    ) {
        return 'BYU';
    }

    if (strpos($namaUpper, 'GOPAY') !== false || strpos($namaUpper, 'GO-PAY') !== false || strpos($kodeUpper, 'GJK') === 0 || strpos($kodeUpper, 'GJD') === 0 || strpos($kodeUpper, 'GPY') === 0 || strpos($kodeUpper, 'BBSGOP') !== false) return 'GOPAY';
    if (strpos($namaUpper, 'GRAB') !== false || strpos($kodeUpper, 'GRB') === 0 || strpos($kodeUpper, 'GRD') === 0) return 'GRAB';
    if (strpos($namaUpper, 'OVO') !== false || strpos($kodeUpper, 'OVO') !== false || strpos($kodeUpper, 'NOVO') !== false) return 'OVO';
    if (strpos($namaUpper, 'DANA') !== false || strpos($kodeUpper, 'BBSD') === 0 || strpos($kodeUpper, 'BBSDN') === 0) return 'DANA';
    if (strpos($namaUpper, 'SHOPEE') !== false || strpos($namaUpper, 'SHOPEEPAY') !== false || strpos($kodeUpper, 'SHP') === 0 || strpos($kodeUpper, 'SHOPE') === 0 || strpos($kodeUpper, 'SHOPDR') === 0) return 'SHOPEEPAY';
    if (strpos($namaUpper, 'LINKAJA') !== false || strpos($namaUpper, 'LINK AJA') !== false || strpos($kodeUpper, 'LINK') === 0 || strpos($kodeUpper, 'LJAE') === 0) return 'LINKAJA';
    if (strpos($namaUpper, 'ISAKU') !== false || strpos($namaUpper, 'I-SAKU') !== false || strpos($kodeUpper, 'ISAKU') === 0) return 'ISAKU';
    if (strpos($namaUpper, 'MAXIM') !== false || strpos($kodeUpper, 'MAXIM') === 0 || strpos($kodeUpper, 'MAXC') === 0) return 'MAXIM';
    if (strpos($namaUpper, 'ASTRAPAY') !== false || strpos($kodeUpper, 'ASPY') === 0 || strpos($kodeUpper, 'BBSASTR') === 0) return 'ASTRAPAY';
    if (strpos($namaUpper, 'KASPRO') !== false || strpos($kodeUpper, 'KASP') === 0) return 'KASPRO';
    if (strpos($namaUpper, 'DOKU') !== false || strpos($kodeUpper, 'DOKU') === 0) return 'DOKU';

    if (strpos($namaUpper, 'TELKOMSEL') !== false || strpos($namaUpper, 'SIMPATI') !== false || strpos($namaUpper, 'KARTU AS') !== false || strpos($namaUpper, 'TSEL') !== false || strpos($kodeUpper, 'MAST') === 0 || strpos($kodeUpper, 'SBD') === 0 || strpos($kodeUpper, 'TDH') === 0 || strpos($kodeUpper, 'TDM') === 0 || strpos($kodeUpper, 'TDO') === 0 || strpos($kodeUpper, 'VTJ') === 0) return 'TELKOMSEL';
    if (strpos($namaUpper, 'INDOSAT') !== false || strpos($namaUpper, 'ISAT') !== false || strpos($namaUpper, 'IM3') !== false || strpos($kodeUpper, 'IDN') === 0 || strpos($kodeUpper, 'IDF') === 0 || strpos($kodeUpper, 'IFM') === 0 || strpos($kodeUpper, 'VIF') === 0 || strpos($kodeUpper, 'IDY') === 0) return 'INDOSAT';
    if (strpos($namaUpper, 'XL') !== false || strpos($kodeUpper, 'XCA') === 0 || strpos($kodeUpper, 'XVIP') === 0 || strpos($kodeUpper, 'XCF') === 0 || strpos($kodeUpper, 'XFM') === 0 || strpos($kodeUpper, 'XBD') === 0 || strpos($kodeUpper, 'XDO') === 0 || strpos($kodeUpper, 'XLA') === 0) return 'XL';
    if (strpos($namaUpper, 'AXIS') !== false || strpos($kodeUpper, 'AXO') === 0 || strpos($kodeUpper, 'AXD') === 0 || strpos($kodeUpper, 'AXM') === 0 || strpos($kodeUpper, 'AIGO') === 0 || strpos($kodeUpper, 'VAX') === 0) return 'AXIS';
    if (strpos($namaUpper, 'SMARTFREN') !== false || strpos($namaUpper, 'SMART') !== false || strpos($kodeUpper, 'SMD') === 0 || strpos($kodeUpper, 'SFP') === 0 || strpos($kodeUpper, 'VSM') === 0 || strpos($kodeUpper, 'VSD') === 0) return 'SMARTFREN';
    if (strpos($namaUpper, 'THREE') !== false || strpos($namaUpper, 'TRI') !== false || strpos($kodeUpper, 'TGM') === 0 || strpos($kodeUpper, 'TDC') === 0 || strpos($kodeUpper, 'TRH') === 0 || strpos($kodeUpper, 'TDL') === 0 || strpos($kodeUpper, 'TD3') === 0) return 'TRI';

    if (strpos($namaUpper, 'PLN') !== false || strpos($kodeUpper, 'PLN') === 0) return 'PLN';
    if (strpos($namaUpper, 'BPJS') !== false || strpos($kodeUpper, 'CBPJS') === 0 || strpos($kodeUpper, 'BBPJS') === 0) return 'BPJS';
    if (strpos($namaUpper, 'PDAM') !== false || strpos($namaUpper, 'PAM') !== false || strpos($kodeUpper, 'CPAM') === 0 || strpos($kodeUpper, 'BPAM') === 0) return 'PDAM';

    return strtoupper($filter);
}

function fetch_and_write_product_cache($cacheFile) {
    $cfg   = get_host_api_config();
    $catId = $cfg['api4']['catalog_id'] ?? '905ccd028329b0a';

    $ch = curl_init('https://okeconnect.com/harga/json?id=' . urlencode($catId));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $res = curl_exec($ch);
    curl_close($ch);

    $productsRaw = json_decode($res, true);
    if (!is_array($productsRaw)) {
        if (file_exists($cacheFile)) {
            $existing = json_decode(@file_get_contents($cacheFile), true);
            if (is_array($existing)) return $existing;
        }
        return [
            'info' => [
                'tanggal'                => date('d'), 'bulan' => date('m'), 'tahun' => date('Y'),
                'jam'                    => date('H'), 'menit' => date('i'), 'updated_at' => date('d-m-Y H:i:s') . ' WIB',
                'last_updated_timestamp' => time()
            ],
            'data' => []
        ];
    }

    $flatProducts = [];
    $isGrouped    = false;
    foreach ($productsRaw as $key => $val) {
        if (is_string($key) && is_array($val)) {
            $isGrouped = true;
            break;
        }
    }

    if ($isGrouped) {
        foreach ($productsRaw as $categoryName => $items) {
            if (is_array($items)) {
                foreach ($items as $item) {
                    if (is_array($item)) {
                        $item['_extracted_filter'] = $categoryName;
                        $flatProducts[]            = $item;
                    }
                }
            }
        }
    } else {
        foreach ($productsRaw as $item) {
            if (is_array($item)) {
                $cat = $item['filter'] ?? $item['kategori'] ?? $item['category'] ?? $item['kelompok'] ?? $item['type'] ?? 'UMUM';
                $item['_extracted_filter'] = $cat;
                $flatProducts[]            = $item;
            }
        }
    }

    $processedList = [];
    foreach ($flatProducts as $p) {
        $kode       = $p['kode'] ?? $p['Kode'] ?? '';
        $nama       = $p['keterangan'] ?? $p['Keterangan'] ?? $p['produk'] ?? $p['Produk'] ?? '';
        $hargaModal = (int)($p['harga'] ?? $p['Harga'] ?? 0);
        if ($hargaModal < 0) $hargaModal = 0;

        $statusRaw       = (string)($p['status'] ?? $p['Status'] ?? '1');
        $statusStr       = (in_array(strtolower($statusRaw), ['1', 'open', 'ready'], true)) ? 'READY' : 'GANGGUAN';
        $filterTag       = strtoupper(trim($p['_extracted_filter'] ?? 'UMUM'));
        $subFilterTag    = detect_subfilter($nama, $kode, $filterTag);
        $jenisProdukTag  = detect_jenis_produk($kode, $nama, $filterTag);

        $processedList[] = [
            'kode'         => $kode,
            'nama'         => $nama,
            'harga_modal'  => $hargaModal,
            'jenis_produk' => $jenisProdukTag,
            'filter'       => $filterTag,
            'subfilter'    => $subFilterTag,
            'status'       => $statusStr,
            'stock'        => '999'
        ];
    }

    ledger_cache_products($processedList);

    $cacheContent = [
        'info' => [
            'tanggal'                => date('d'), 'bulan' => date('m'), 'tahun' => date('Y'),
            'jam'                    => date('H'), 'menit' => date('i'), 'updated_at' => date('d-m-Y H:i:s') . ' WIB',
            'last_updated_timestamp' => time()
        ],
        'data' => $processedList
    ];

    $dir = dirname($cacheFile);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    @file_put_contents($cacheFile, json_encode($cacheContent, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    return $cacheContent;
}

function get_or_update_product_cache($cacheFile, $ttlSeconds = 300) {
    $now       = time();
    $cacheData = null;

    if (file_exists($cacheFile)) {
        $raw       = @file_get_contents($cacheFile);
        $cacheData = json_decode($raw, true);
    }

    $lastUpdated = $cacheData['info']['last_updated_timestamp'] ?? 0;
    $isExpired   = ($now - $lastUpdated) > $ttlSeconds;

    if (!$cacheData || !is_array($cacheData['data'] ?? null)) {
        $cacheData = fetch_and_write_product_cache($cacheFile);
    } elseif ($isExpired) {
        register_shutdown_function(function() use ($cacheFile) {
            fetch_and_write_product_cache($cacheFile);
        });
    }

    return $cacheData;
}

// ========================================================================
// 3. PARSER INPUT & GATEKEEPER OTENTIKASI
// ========================================================================
$rawInput = file_get_contents('php://input');
$input    = json_decode($rawInput, true);
if (!is_array($input)) $input = $_POST;
$input = array_merge($_GET, $input);

// AUTO-UNWRAP SECURE ENCRYPTED PAYLOAD
if (function_exists('dt17_unwrap_input')) {
    dt17_unwrap_input($input);
}

$headers = array_change_key_case(getallheaders() ?: [], CASE_UPPER);
$apiKey  = $headers['X-API-KEY'] ?? $input['api_key'] ?? '';
$action  = strtolower(trim($input['action'] ?? 'list'));

// ========================================================================
// 3.5 ENGINE ROUTING UNIVERSAL (PETA ALUR) - API 4 BISA MENJADI SUMBER ROUTING
// ========================================================================
foreach ([__DIR__ . '/universal_routing.php', dirname(__DIR__) . '/universal_routing.php'] as $routingFile) {
    if (is_file($routingFile)) {
        require_once $routingFile;
        break;
    }
}
if (!function_exists('dt17_api4_has_route_config')) {
    function dt17_api4_has_route_config($kode) {
        $cleanCode = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)$kode)));
        if ($cleanCode === '') return false;
        $files = [dirname(__DIR__) . '/data_private/virtual_products.json', __DIR__ . '/data_private/virtual_products.json', __DIR__ . '/virtual_products.json'];
        foreach ($files as $file) {
            if (!is_file($file)) continue;
            $list = json_decode((string)@file_get_contents($file), true);
            if (!is_array($list)) return true;
            foreach ($list as $item) {
                if (!is_array($item)) continue;
                $itemCode = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)($item['kode_produk'] ?? $item['kode'] ?? ''))));
                if ($itemCode === $cleanCode) return true;
                $targetServer = strtolower(trim((string)($item['target_server'] ?? '')));
                $targetCode = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)($item['kode_produk_tujuan'] ?? $item['target_kode'] ?? ''))));
                if ($targetCode === $cleanCode && in_array($targetServer, ['api4', '4', 'okeconnect', 'ppob'], true)) return true;
            }
            return false;
        }
        return false;
    }
}
if (!function_exists('dt17_routing_fetch_live_products')) {
    function dt17_routing_fetch_live_products($srv, $cfg = []) {
        $srv = function_exists('dt17_routing_norm_server') ? dt17_routing_norm_server($srv) : strtolower((string)$srv);
        if ($srv === 'api4') {
            $cacheFile = dirname(__DIR__) . '/data_private/cache_produk_api4.json';
            if (!function_exists('fetch_and_write_product_cache')) return [];
            $cacheObj = get_or_update_product_cache($cacheFile, 300);
            return is_array($cacheObj['data'] ?? null) ? $cacheObj['data'] : [];
        }
        if ($srv === 'api2') {
            $a2  = $cfg['api2'] ?? [];
            $key = trim((string)($a2['apiKey'] ?? ''));
            $bse = rtrim((string)($a2['baseUrl'] ?? 'https://end.kaje-store.com'), '/');
            if ($key === '' || !function_exists('sendCurlApi2')) return [];
            if (function_exists('fetch_live_products_api2')) return fetch_live_products_api2($key, $bse, true, true);
            return [];
        }
        if ($srv === 'api3') {
            $a3  = $cfg['api3'] ?? [];
            $key = trim((string)($a3['secret_key'] ?? ($a3['apiKey'] ?? '')));
            $bse = rtrim((string)($a3['baseUrl'] ?? 'https://api.ics-store.my.id/api/reseller'), '/');
            if ($key === '' || !function_exists('sendCurlApi3Detailed')) return [];
            $curl = sendCurlApi3Detailed('products', null, $key, $bse, 20);
            $json = json_decode((string)($curl['body'] ?? ''), true);
            $items = $json['data'] ?? (is_array($json) ? $json : []);
            return is_array($items) ? $items : [];
        }
        if ($srv === 'api1') {
            $a1  = $cfg['api1'] ?? [];
            $old = $a1['baseUrlOld'] ?? '';
            $key = $a1['apiKeyOld'] ?? ($a1['apiKeyStatus'] ?? '');
            if ($old === '' || $key === '') return [];
            $ch = curl_init("$old/list_product?api_key=$key");
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_TIMEOUT => 15]);
            $raw = curl_exec($ch);
            curl_close($ch);
            $j = json_decode((string)$raw, true);
            return isset($j['data']) && is_array($j['data']) ? $j['data'] : [];
        }
        return [];
    }
}

$isCatalogAction = in_array($action, ['list', 'produk', 'products'], true);
$user            = null;
$userMarkup      = 0;

if (!empty($apiKey)) {
    $user = validate_api_key($apiKey);
    if ($user) {
        $userMarkup = get_user_markup_for_api($user, 'api4');
    }
}

// JIKA BUKAN KATALOG: Wajib memiliki API Key valid & akun terverifikasi admin
if (!$isCatalogAction) {
    if (!$user) {
        http_response_code(401);
        echo json_encode(['status' => false, 'message' => 'Akses Ditolak: API Key tidak valid atau akun belum diverifikasi!']);
        exit;
    }

    // Gatekeeper hak akses tipe akun
    $perm = check_user_api_permission($user, 'api4');
    if (!$perm['allowed']) {
        http_response_code(403);
        echo json_encode([
            'status'     => false,
            'trx_status' => 'GAGAL',
            'message'    => $perm['message']
        ]);
        exit;
    }

    // STRICT IP WHITELIST ENFORCEMENT PADA DIRECT HIT DARI SERVER RESELLER LUAR
    $isWebClient = defined('DT17_CLIENT_ENCRYPTED') || !empty($headers['X-CLIENT-SECURE']) || !empty($input['session_token']);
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
}

// ========================================================================
// 4. ROUTER AKSI API 4 (AKRABOKE / PPOB)
// ========================================================================
switch ($action) {
    case 'list':
    case 'produk':
    case 'products':
        $cacheFile      = dirname(__DIR__) . '/data_private/cache_produk_api4.json';
        $cacheObj       = get_or_update_product_cache($cacheFile, 300);
        $cachedProducts = $cacheObj['data'] ?? [];

        $result = [];
        foreach ($cachedProducts as $p) {
            $kodeUpper    = strtoupper($p['kode'] ?? '');
            $namaProduk   = $p['nama'] ?? '';
            $filterProduk = $p['filter'] ?? '';
            $hargaModal   = (int)($p['harga_modal'] ?? 0);

            // Deteksi jenis produk secara presisi
            $jenisProduk = $p['jenis_produk'] ?? detect_jenis_produk($kodeUpper, $namaProduk, $filterProduk);

            // Jika merupakan produk Cek/Inquiry tagihan 2-step (PPOB), markup reseller diset 0
            $isCek = ($jenisProduk === 'cek&bayar' && (
                strpos($kodeUpper, 'INQ') !== false || 
                strpos($kodeUpper, 'LIST') !== false || 
                (substr($kodeUpper, 0, 1) === 'C' && strpos($kodeUpper, 'BYU') === false && strpos($kodeUpper, 'CEK') !== 0)
            ));
            $appliedMarkup = $isCek ? 0 : $userMarkup;

            $hargaJual = max(0, $hargaModal + $appliedMarkup);

            $result[] = [
                'kode'         => $p['kode'],
                'nama'         => $p['nama'],
                'harga'        => $hargaJual,
                'is_virtual'   => !empty($p['is_virtual']),
                'produk_tipe'  => !empty($p['is_virtual']) ? 'buatan' : 'asli',
                'routing_chain' => $p['routing_chain'] ?? [],
                'routing_chains' => (function_exists('dt17_routing_meta_chains') ? dt17_routing_meta_chains($p) : []),
                'routing_summary' => (function_exists('dt17_routing_product_meta') ? (dt17_routing_product_meta($p)['routing_summary'] ?? '') : ''),
                'jenis_produk' => $jenisProduk,
                'filter'       => $p['filter'],
                'subfilter'    => $p['subfilter'],
                'status'       => $p['status'],
                'stock'        => $p['stock']
            ];
        }

        echo json_encode([
            'status'     => true,
            'message'    => 'Daftar produk AkrabOke berhasil diambil',
            'cache_info' => $cacheObj['info'] ?? null,
            'data'       => $result
        ]);
        break;

    case 'cek':
    case 'inquiry':
        $kode   = strtoupper(trim($input['kode'] ?? $input['kode_produk'] ?? ''));
        $target = trim($input['target'] ?? $input['tujuan'] ?? $input['dest'] ?? '');

        if (!$kode || !$target) {
            echo json_encode(['status' => false, 'message' => 'Parameter tidak lengkap (butuh: kode, tujuan)']);
            exit;
        }

        // PROTEKSI CEKNAMA & BELI LANGSUNG
        $detJenis = detect_jenis_produk($kode, '', '');
        if ($detJenis === 'ceknama') {
            echo json_encode([
                'status'  => false,
                'message' => 'Produk ini bertipe ceknama. Silakan lakukan transaksi langsung melalui action=order (1 langkah sama seperti beli_langsung).'
            ]);
            exit;
        }
        if ($detJenis === 'beli_langsung' || $detJenis === 'bebasnominal') {
            echo json_encode([
                'status'  => false,
                'message' => 'Produk ini bertipe ' . $detJenis . '. Silakan lakukan pemesanan langsung melalui action=order.'
            ]);
            exit;
        }

        $pathTmp = dirname(__DIR__) . '/data_private/inquiry_tmp/';
        if (!is_dir($pathTmp)) @mkdir($pathTmp, 0755, true);
        cleanup_expired_inquiry_tokens($pathTmp, 900);

        $pathTmpRoot = dirname(__DIR__) . '/inquiry_tmp/';
        if (is_dir($pathTmpRoot)) cleanup_expired_inquiry_tokens($pathTmpRoot, 900);

        $refInq = 'INQ-' . date('YmdHis') . rand(100, 999);
        $gwRes  = call_okeconnect_api([
            'product' => $kode,
            'dest'    => $target,
            'refID'   => $refInq
        ]);

        $rawText     = $gwRes['raw_response'] ?? (is_string($gwRes) ? $gwRes : json_encode($gwRes));
        $isHtmlError = (bool)preg_match('/<html|<!doctype|<body|<title>50[0-9]|insufficient storage/i', $rawText);
        $isConnError = !empty($gwRes['is_error']) || (trim((string)$rawText) === '' || trim((string)$rawText) === '-');

        if ($isHtmlError || $isConnError) {
            $errDisplay = $isHtmlError ? 'Gangguan Server Provider (507 Insufficient Storage)' : ($gwRes['message'] ?? 'Tidak ada respon dari server provider');
            echo json_encode([
                'status'  => false,
                'message' => 'Cek Tagihan Gagal: ' . $errDisplay
            ]);
            exit;
        }

        $statusTrx = detect_trx_status($gwRes, $rawText);
        $cleanMsg  = clean_api_message($rawText);

        // Polling adaptif non-blocking hingga 8 siklus jeda 1 detik untuk CBPJS / CPLA / CPAM
        $maxRetries = 8;
        for ($i = 0; $i < $maxRetries; $i++) {
            $hasTagihanKeyword = (bool)preg_match('/(TTAG|TOTAL|TAGIHAN|TAG[\/:\s]|JUMLAH)/i', $rawText);
            $isSudahPernah     = (stripos($rawText, 'sudah pernah') !== false && (stripos($rawText, 'sukses') !== false || $hasTagihanKeyword));
            $isExplicitGagal   = (bool)preg_match('/(nomor salah|id salah|tujuan salah|tidak ditemukan|tidak terdaftar|tagihan lunas|tagihan sudah lunas|tagihan nihil|saldo tidak cukup|format salah|produk gangguan)/i', $rawText);

            if (($statusTrx === 'BERHASIL' && $hasTagihanKeyword) || $isSudahPernah || $isExplicitGagal) {
                break;
            }

            if ($statusTrx === 'PENDING' || strpos(strtolower($rawText), 'akan diproses') !== false || strpos(strtolower($rawText), 'diproses') !== false || empty($rawText)) {
                usleep(1000000); // 1.0 detik
                $gwRes = call_okeconnect_api([
                    'check'   => 1,
                    'product' => $kode,
                    'dest'    => $target,
                    'refID'   => $refInq
                ]);
                $rawText   = $gwRes['raw_response'] ?? (is_string($gwRes) ? $gwRes : json_encode($gwRes));
                if (preg_match('/<html|<!doctype|<body|<title/i', $rawText)) {
                    break;
                }
                $statusTrx = detect_trx_status($gwRes, $rawText);
                $cleanMsg  = clean_api_message($rawText);
            } else {
                break;
            }
        }

        // Evaluasi final respon inquiry
        $hasTagihanInfo  = (bool)preg_match('/(TTAG|TOTAL|TAGIHAN|TAG[\/:\s]|JUMLAH|RP\.?\s*[\d\.\,]+)/i', $rawText);
        $isSudahPernahOk = (stripos($rawText, 'sudah pernah') !== false && (stripos($rawText, 'sukses') !== false || $hasTagihanInfo));
        $isExplicitGagal = (bool)preg_match('/(nomor salah|id salah|tujuan salah|tidak ditemukan|tidak terdaftar|tagihan lunas|tagihan sudah lunas|tagihan nihil|saldo tidak cukup|format salah|produk gangguan)/i', $rawText);

        $isInquirySuccess = (!$isExplicitGagal) && ($statusTrx === 'BERHASIL' || $isSudahPernahOk || (stripos($rawText, 'sukses') !== false && $hasTagihanInfo) || $hasTagihanInfo);

        if ($isInquirySuccess) {
            if (substr($kode, 0, 1) === "C") {
                $kodeBayar = 'B' . substr($kode, 1);
            } else {
                $kodeBayar = $kode;
            }

            $inqData       = $gwRes['data'] ?? [];
            $tagihanMurni  = extract_tagihan_amount($rawText, $inqData);
            $namaPelanggan = extract_customer_name($rawText, $inqData);
            $billDetails   = extract_bill_details($rawText, $inqData);

            if ($tagihanMurni <= 0) {
                if (preg_match('/(lunas|nihil|tidak ada tagihan)/i', $rawText)) {
                    echo json_encode([
                        'status'  => false,
                        'message' => 'Tagihan Nihil / Sudah Lunas: ' . $cleanMsg
                    ]);
                    exit;
                }
                echo json_encode([
                    'status'  => false,
                    'message' => 'Gagal membaca jumlah tagihan: ' . $cleanMsg
                ]);
                exit;
            }

            $cacheFile      = dirname(__DIR__) . '/data_private/cache_produk_api4.json';
            $cacheObj       = get_or_update_product_cache($cacheFile, 300);
            $cachedProducts = $cacheObj['data'] ?? [];
            $adminServer    = 0;

            foreach ($cachedProducts as $p) {
                if (strtoupper($p['kode'] ?? '') === $kodeBayar) {
                    $adminServer = (int)($p['harga_modal'] ?? 0);
                    break;
                }
            }

            $totalTagihan = max(0, $tagihanMurni + $adminServer + $userMarkup);
            $paymentToken = base64_encode($user['username'] . '|' . $kodeBayar . '|' . $target . '|' . $refInq);

            $inqToken = [
                'ref_inq'          => $refInq,
                'dest'             => $target,
                'kode'             => $kode,
                'kode_bayar'       => $kodeBayar,
                'nama_pelanggan'   => $namaPelanggan,
                'tagihan_murni'    => $tagihanMurni,
                'admin_server'     => $adminServer,
                'markup'           => $userMarkup,
                'total_tagihan'    => $totalTagihan,
                'payment_token'    => $paymentToken,
                'time'             => time(),
                'msg'              => $cleanMsg,
                'details'          => $billDetails
            ];

            file_put_contents($pathTmp . 'inq_' . md5($paymentToken) . '.json', json_encode($inqToken));
            if (!is_dir($pathTmpRoot)) @mkdir($pathTmpRoot, 0755, true);
            file_put_contents($pathTmpRoot . 'inq_' . md5($paymentToken) . '.json', json_encode($inqToken));

            echo json_encode([
                'status'  => true,
                'message' => 'Pengecekan Berhasil',
                'data'    => [
                    'username'         => $user['username'],
                    'nama_pelanggan'   => $namaPelanggan,
                    'total_tagihan'    => $totalTagihan,
                    'total_tagihan_rp' => 'Rp ' . number_format($totalTagihan, 0, ',', '.'),
                    'tagihan_murni'    => $tagihanMurni,
                    'admin_fee'        => ($adminServer + $userMarkup),
                    'periode'          => $billDetails['periode'],
                    'lembar'           => $billDetails['lembar'],
                    'tarif_daya'       => $billDetails['tarif_daya'],
                    'tujuan'           => $target,
                    'kode_produk'      => $kode,
                    'kode_bayar'       => $kodeBayar,
                    'ref_inq'          => $refInq,
                    'ref_inq_pandawa'  => $refInq,
                    'payment_token'    => $paymentToken,
                    'keterangan'       => $cleanMsg
                ]
            ]);
        } else {
            echo json_encode(['status' => false, 'message' => 'Cek Gagal/Masih Diproses: ' . $cleanMsg]);
        }
        break;

    case 'order':
    case 'bayar':
        $isPayToken     = false;
        $tagihanDariCek = 0;
        $totalDariCek   = 0;
        $refInqAsal     = '';
        $refidReseller  = trim($input['ref_id'] ?? $input['refid'] ?? '');
        $callbackUrl    = trim($input['callback_url'] ?? $user['callback_url'] ?? '');

        if (!empty($input['payment_token'])) {
            $decoded = base64_decode($input['payment_token']);
            $parts   = explode('|', $decoded);
            if (count($parts) === 4 && $parts[0] === $user['username']) {
                $kode       = strtoupper($parts[1]);
                $target     = $parts[2];
                $refInqAsal = $parts[3];
                $isPayToken = true;

                $pathToken = dirname(__DIR__) . '/data_private/inquiry_tmp/inq_' . md5($input['payment_token']) . '.json';
                $pathTokenAlt = dirname(__DIR__) . '/inquiry_tmp/inq_' . md5($input['payment_token']) . '.json';
                
                if (!file_exists($pathToken) && file_exists($pathTokenAlt)) {
                    $pathToken = $pathTokenAlt;
                }

                if (file_exists($pathToken)) {
                    $savedToken = json_decode(file_get_contents($pathToken), true);
                    if (time() - ($savedToken['time'] ?? 0) <= 600 && ($savedToken['payment_token'] ?? '') === $input['payment_token']) {
                        $tagihanDariCek = (int)($savedToken['tagihan_murni'] ?? $savedToken['tagihan'] ?? 0);
                        $totalDariCek   = (int)($savedToken['total_tagihan'] ?? 0);
                        @unlink($pathToken);
                        if (file_exists($pathTokenAlt)) @unlink($pathTokenAlt);
                    } else {
                        @unlink($pathToken);
                        if (file_exists($pathTokenAlt)) @unlink($pathTokenAlt);
                        echo json_encode(['status' => false, 'message' => 'Payment token sudah kedaluwarsa atau tidak cocok']);
                        exit;
                    }
                } else {
                    echo json_encode(['status' => false, 'message' => 'Payment token tidak ditemukan atau sudah pernah digunakan']);
                    exit;
                }
            } else {
                echo json_encode(['status' => false, 'message' => 'Payment token tidak valid']);
                exit;
            }
        } else {
            $kode   = strtoupper(trim($input['kode_produk'] ?? $input['kode'] ?? ''));
            $target = trim($input['target'] ?? $input['tujuan'] ?? '');
            
            $jProdukOrder = detect_jenis_produk($kode, '', '');
            $isPpobBayarCode = ($jProdukOrder === 'cek&bayar' && (
                strpos($kode, "BYR") !== false || 
                strpos($kode, "BAYAR") !== false || 
                strpos($kode, "PAY") !== false || 
                (substr($kode, 0, 1) === "B" && strpos($kode, "BYU") !== 0 && strpos($kode, "VBYU") !== 0 && strpos($kode, "BNI") !== 0 && strpos($kode, "BSAF") !== 0 && strpos($kode, "BEIN") !== 0 && strpos($kode, "BERITA") !== 0 && strpos($kode, "BOLAGASS") !== 0 && strpos($kode, "BASICGSPL") !== 0 && strpos($kode, "BELI-") !== 0)
            ));

            if ($isPpobBayarCode) {
                echo json_encode(['status' => false, 'message' => 'Pembayaran tagihan PPOB wajib menggunakan payment_token hasil Inquiry Tahap 1']);
                exit;
            }
        }

        if (!$kode || !$target) {
            echo json_encode(['status' => false, 'message' => 'Parameter tidak lengkap (butuh: kode/payment_token, target)']);
            exit;
        }

        $refidH2H = $refidReseller ?: ('TRX-' . date('YmdHis') . rand(100, 999));

        // 1. ATOMIC IDEMPOTENCY LOCK PER-USER
        $idemLock = acquire_idempotency_lock($user['id'], $refidH2H);
        if (!$idemLock) {
            http_response_code(409);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'PENDING',
                'message'    => 'Transaksi dengan RefID ini sedang diproses secara bersamaan. Mohon tunggu sejenak!'
            ]);
            exit;
        }

        // 2. CEK DUPLIKASI TRANSAKSI RESELLER
        $existing = find_transaction_by_any_refid($user['id'], $refidH2H);
        if ($existing) {
            release_idempotency_lock($idemLock);
            $isSuccessOrPending = in_array(strtoupper((string)($existing['status'] ?? '')), ['BERHASIL', 'PENDING', 'PROSES'], true);
            echo json_encode([
                'status'     => $isSuccessOrPending,
                'trx_status' => strtoupper((string)($existing['status'] ?? 'PENDING')),
                'message'    => clean_api_message($existing['message'] ?: 'Transaksi duplikat terdeteksi'),
                'data'       => [
                    'ref_id'       => $existing['refid_h2h'],
                    'ref_reseller' => $refidReseller ?: $existing['refid_h2h'],
                    'refid_server' => $existing['refid_pusat'] ?? '-',
                    'ref_inq'      => $existing['ref_inq'] ?? '-',
                    'kode'         => $existing['kode_produk'],
                    'tujuan'       => $existing['target'],
                    'harga'        => (int)($existing['harga'] ?? 0),
                    'status_trx'   => strtolower($existing['status']),
                    'sn'           => clean_api_message($existing['sn'] ?? '-'),
                    'sisa_saldo'   => (int)($user['saldo_ppob'] ?? $user['saldo'] ?? 0)
                ]
            ]);
            exit;
        }

        // 3. DESTINATION TARGET LOCK
        $destLock = acquire_destination_lock($target);
        if (!$destLock) {
            release_idempotency_lock($idemLock);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Nomor/ID tujuan sedang diproses pada transaksi lain, silakan tunggu beberapa saat!',
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'kode'         => $kode,
                    'tujuan'       => $target,
                    'harga'        => 0,
                    'status_trx'   => 'gagal',
                    'sn'           => 'Nomor sedang diproses',
                    'sisa_saldo'   => (int)($user['saldo_ppob'] ?? $user['saldo'] ?? 0)
                ]
            ]);
            exit;
        }

        $cacheFile      = dirname(__DIR__) . '/data_private/cache_produk_api4.json';
        $cacheObj       = get_or_update_product_cache($cacheFile, 300);
        $cachedProducts = $cacheObj['data'] ?? [];

        $adminServer = 0;
        foreach ($cachedProducts as $p) {
            if (strtoupper($p['kode'] ?? '') === $kode) {
                $adminServer = (int)($p['harga_modal'] ?? 0);
                break;
            }
        }

        $qty                = (int)($input['qty'] ?? 0);
        $jProd              = detect_jenis_produk($kode, '', '');
        $isCekOrder         = ($jProd === 'cek&bayar' && substr($kode, 0, 1) === "C");
        $appliedMarkupOrder = $isCekOrder ? 0 : $userMarkup;

        if ($totalDariCek > 0) {
            $hargaJual = $totalDariCek;
        } elseif ($qty > 0) {
            $hargaJual = $qty + $adminServer + $appliedMarkupOrder;
        } elseif ($tagihanDariCek > 0) {
            $hargaJual = $tagihanDariCek + $adminServer + $appliedMarkupOrder;
        } else {
            $hargaJual = $adminServer + $appliedMarkupOrder;
        }

        $hargaJual = max(0, $hargaJual);

        // ==============================================================
        // UNIVERSAL ROUTING: produk asli API 4 boleh menjadi SUMBER routing
        // bila ada node Peta Alur yang targetnya produk tersebut.
        // HARGA JUAL tetap mengikuti harga asal (tidak boleh naik karena
        // modal supplier tujuan lebih mahal, rugi diizinkan).
        // ==============================================================
        $routingPlan = null;
        $routingNote = '';
        $routingOrderEligible = !$isCekOrder && $qty <= 0 && $tagihanDariCek <= 0 && $totalDariCek <= 0;
        $routeConfigured = dt17_api4_has_route_config($kode);
        if (function_exists('dt17_routing_build_plan')) {
            $routingPlan = dt17_routing_build_plan([
                'kode'            => $kode,
                'server_asal'     => 'api4',
                'harga_jual'      => 0,
                'markup'          => 0,
                'src_harga_modal' => $adminServer,
                'cfg'             => get_host_api_config(),
            ]);
            if (!empty($routingPlan['error'])) {
                release_destination_lock($destLock);
                release_idempotency_lock($idemLock);
                echo json_encode(['status' => false, 'trx_status' => 'GAGAL', 'message' => $routingPlan['error']]);
                exit;
            }
            $routeConfigured = $routeConfigured || !empty($routingPlan['sumber_peta']);
        }
        $routingEngineReady = function_exists('dt17_routing_kondisi_pakai_engine') && dt17_routing_kondisi_pakai_engine($routingPlan) && function_exists('dt17_routing_execute');
        $routingDispatchMode = !$routeConfigured ? 'direct' : (($routingOrderEligible && $routingEngineReady) ? 'route' : 'reject');
        if ($routingDispatchMode === 'reject') {
            release_destination_lock($destLock);
            release_idempotency_lock($idemLock);
            echo json_encode(['status' => false, 'trx_status' => 'GAGAL', 'message' => 'Rute produk API 4 tidak dapat dijalankan; order dihentikan agar tidak membeli SKU asal.']);
            exit;
        }
        if ($routingDispatchMode === 'route' && !empty($routingPlan['harga_jual_fix']) && (int)$routingPlan['harga_jual'] > 0) {
            $hargaJual = (int)$routingPlan['harga_jual'];
        }
        if ($routingPlan) $routingPlan['harga_jual'] = $hargaJual;
        $routingNote = ($routingDispatchMode === 'route' && dt17_routing_kondisi_bisa_rerout($routingPlan)) ? dt17_routing_charge_note($routingPlan) : '';

        $refPusat  = 'OK-' . date('YmdHis') . rand(100, 999);

        // 4. PEMOTONGAN SALDO ATOMIK SESUAI WALLET PPOB VIA LEDGER_CHARGE
        $charge = ledger_charge($user['id'], $hargaJual, [
            'jenis'       => 'PEMBELIAN',
            'wallet'      => 'ppob',
            'refid'       => $refidH2H,
            'refid_pusat' => $refPusat,
            'kode_produk' => $kode,
            'target'      => $target,
            'server'      => 'api4',
            'status'      => 'PENDING',
            'keterangan'  => 'Beli ' . (function_exists('ledger_product_name') ? ledger_product_name($kode) : $kode) . ' (' . $target . ')',
            'catatan'     => ($routingNote !== '' ? $routingNote : 'Order dikirim ke Server 4 (OkeConnect)'),
        ]);

        if ($charge === false) {
            release_destination_lock($destLock);
            release_idempotency_lock($idemLock);
            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Saldo PPOB H2H Anda tidak mencukupi. Tagihan/Harga: Rp ' . number_format($hargaJual, 0, ',', '.')
            ]);
            exit;
        }
        $sisaSaldo = $charge['saldo_akhir'];

        $trxRecord = [
            'trx_id'          => 'TRX4-' . time() . rand(100, 999),
            'user_id'         => $user['id'],
            'username'        => $user['username'],
            'nomorwa'         => $user['nomorwa'],
            'refid_h2h'       => $refidH2H,
            'refid_pusat'     => $refPusat,
            'ref_inq'         => $refInqAsal ?: '-',
            'server'          => 'api4.php',
            'server_code'     => 'api4',
            'upstream_server' => 'api4',
            'upstream_sku'    => $kode,
            'upstream_final_server' => 'api4',
            'upstream_final_sku'    => $kode,
            'upstream_refid'        => $refPusat,
            'routing_source'        => ($routingPlan ? ($routingPlan['sumber_peta'] ? ($routingPlan['sumber_tipe'] ?? 'peta') : 'langsung') : 'langsung'),
            'routing_plan'          => ($routingPlan ? [
                'legs'        => $routingPlan['legs'],
                'harga_jual'  => $hargaJual,
                'harga_asal'  => $adminServer,
                'bisa_rerout' => !empty($routingPlan['bisa_rerout']),
            ] : null),
            'routing_note'          => $routingNote,
            'routing_attempts'      => [],
            'wallet_used'     => 'ppob',
            'kode_produk'     => $kode,
            'target'          => $target,
            'qty'             => $qty,
            'harga'           => $hargaJual,
            'status'          => 'PENDING',
            'status_override' => false,
            'sn'              => '-',
            'message'         => 'Order diterima, sedang diproses',
            'callback_url'    => $callbackUrl,
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
            'is_refunded'     => false
        ];
        save_user_transaction($user['id'], $trxRecord);

        // ==============================================================
        // EKSEKUSI ORDER (UNIVERSAL ROUTING ENGINE)
        // - Produk asli API 4 tanpa node peta: jalur langsung OkeConnect (perilaku lama).
        // - Produk asli API 4 yang menjadi SUMBER peta / node dengan cadangan:
        //   supplier utama -> supplier cadangan (hanya bila kegagalan AMAN dialihkan).
        // ==============================================================
        $routingExec = null;
        if ($routingDispatchMode === 'route') {
            $routingExec = dt17_routing_execute($routingPlan, $target, $refPusat, get_host_api_config());
            if (!is_array($routingExec) || empty($routingExec['status'])) {
                $routingExec = ['status' => 'GAGAL', 'message' => 'Engine routing tidak memberikan hasil; SKU asal tidak dikirim.', 'sn' => '-', 'attempts' => [], 'leg' => null, 'ref_final' => $refPusat, 'out_of_balance' => false];
            }
            $routingExec += ['message' => '', 'sn' => '-', 'attempts' => [], 'leg' => null, 'ref_final' => $refPusat, 'out_of_balance' => false];
            if (!empty($routingExec['leg'])) {
                $finalLeg = $routingExec['leg'];
                $trxRecord['upstream_server']       = $finalLeg['server'];
                $trxRecord['upstream_sku']          = $finalLeg['sku'];
                $trxRecord['upstream_final_server'] = $finalLeg['server'];
                $trxRecord['upstream_final_sku']    = $finalLeg['sku'];
                $trxRecord['upstream_refid']        = $routingExec['ref_final'];
                $trxRecord['refid_upstream']        = $routingExec['ref_final'];
            }
            $trxRecord['refid_pusat']      = $routingExec['ref_final'];
            $trxRecord['routing_attempts'] = $routingExec['attempts'];
        }

        if ($routingExec) {
            $statusTrx       = $routingExec['status'];
            $rawText         = json_encode($routingExec['attempts'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $gwRes           = ['routing_attempts' => $routingExec['attempts']];
            $isHtmlError     = false;
            $isResponseEmpty = false;
        } else {
            // Eksekusi pemesanan ke server OkeConnect (sesuai dokumentasi resmi tanpa parameter type)
            $params = [
                'product' => $kode,
                'dest'    => $target,
                'refID'   => $refPusat
            ];
            if ($qty > 0) $params['qty'] = $qty;

            $gwRes = call_okeconnect_api($params);

            $rawText         = $gwRes['raw_response'] ?? (is_string($gwRes) ? $gwRes : json_encode($gwRes));
            $isHtmlError     = (bool)preg_match('/<html|<!doctype|<body|<title>50[0-9]|insufficient storage/i', $rawText);
            $isResponseEmpty = (trim((string)$rawText) === '' || trim((string)$rawText) === '-' || !empty($gwRes['is_error']));

            $statusTrx = detect_trx_status($gwRes, $rawText);

            // INTERCEPTOR ERROR SERVER & TIMEOUT
            if ($isHtmlError || $isResponseEmpty) {
                $statusTrx = 'GAGAL';
            }
        }

        if (!$routingExec) {
            if (preg_match('/(akan diproses|sedang diproses|dalam antrean|menunggu|pending|antrian)/i', $rawText)) {
                $statusTrx = 'PENDING';
            }

            if (preg_match('/(sudah pernah|trx ke-\d+|gunakan format|gagal|failed|error|batal|ditolak|nomor salah|tujuan salah|format salah|produk gangguan)/i', $rawText)) {
                $statusTrx = 'GAGAL';
            }
        }

        // ==============================================================
        // DETEKSI KONDISI DARURAT: SALDO PUSAT / SUPPLIER KOSONG
        // ==============================================================
        $isOutOfBalance = (
            preg_match('/(saldo\s*(tidak|kurang|habis|mencukupi)|saldo\s*anda\s*tidak|balance\s*not\s*enough|insufficient\s*balance|reseller\s*balance|admin\s*belum\s*restok)/i', $rawText) ||
            (function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance($rawText, $gwRes))
        );

        if ($isOutOfBalance) {
            $statusTrx = 'GAGAL';
        }

        // STRICT VALIDASI SUKSES: Jangan pernah tandai BERHASIL bila tidak ada keyword sukses atau SN
        if (!$routingExec && $statusTrx === 'BERHASIL') {
            $hasSuccessWord = (bool)preg_match('/\b(sukses|berhasil|success|done)\b/i', $rawText) || strpos($rawText, 'sn:') !== false || strpos($rawText, '/sn') !== false;
            if (!$hasSuccessWord) {
                $statusTrx = 'GAGAL';
            }
        }

        // SANITASI SN & PESAN
        if ($routingExec) {
            $cleanMsg = $routingExec['message'] !== '' ? $routingExec['message'] : 'Order sedang diproses';
            $sn       = $routingExec['sn'] !== '' ? $routingExec['sn'] : '-';
            $isOutOfBalance = !empty($routingExec['out_of_balance']);
        } elseif ($isHtmlError) {
            $cleanMsg = 'Server provider sedang gangguan (507 Insufficient Storage)';
            $sn       = '-';
        } elseif ($isResponseEmpty) {
            $cleanMsg = 'Tidak ada respon dari server provider (Timeout)';
            $sn       = '-';
        } else {
            $cleanMsg = clean_api_message($rawText);
            $sn       = extract_clean_sn_or_token($rawText);
        }

        if ($statusTrx === 'GAGAL') {
            // ==============================================================
            // JIKA PENYEBAB GAGAL ADALAH SALDO PUSAT HABIS:
            // TAHAN TRANSAKSI TETAP PENDING, MASUKKAN KE ANTREAN DARURAT & JANGAN REFUND DULU
            // ==============================================================
            if ($isOutOfBalance) {
                $emCfg = function_exists('get_emergency_config') ? get_emergency_config() : [];
                $emergencyMsg = !empty($emCfg['message']) ? $emCfg['message'] : 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.';

                $trxRecord['status']       = 'PENDING';
                $trxRecord['sn']           = '-';
                $trxRecord['message']      = $emergencyMsg;
                $trxRecord['is_emergency'] = true;
                $trxRecord['is_refunded']  = false;
                $trxRecord['updated_at']   = date('Y-m-d H:i:s');
                save_user_transaction($user['id'], $trxRecord);

                if (function_exists('add_to_emergency_queue')) {
                    add_to_emergency_queue([
                        'ref_id'       => $refidH2H,
                        'refid_h2h'    => $refidH2H,
                        'refid_pusat'  => $trxRecord['refid_pusat'] ?? $refPusat,
                        'user_id'      => $user['id'],
                        'username'     => $user['username'],
                        'nomorwa'      => $user['nomorwa'] ?? '',
                        'kode_produk'  => $kode,
                        'nama_produk'  => (function_exists('ledger_product_name') ? ledger_product_name($kode) : $kode),
                        'target'       => $target,
                        'harga'        => $hargaJual,
                        'server'       => 'api4.php',
                        'server_code'  => 'api4',
                        'wallet_used'  => 'ppob',
                        'status'       => 'PENDING',
                        'sn'           => '-',
                        'message'      => $emergencyMsg,
                        'upstream_final_server' => $trxRecord['upstream_final_server'] ?? ($routingPlan['legs'][0]['server'] ?? 'api4'),
                        'upstream_final_sku'    => $trxRecord['upstream_final_sku'] ?? ($routingPlan['legs'][0]['sku'] ?? $kode),
                        'upstream_refid'        => $trxRecord['upstream_refid'] ?? ($trxRecord['refid_pusat'] ?? $refidPusat),
                        'routing_attempts'      => $trxRecord['routing_attempts'] ?? [],
                        'raw_upstream' => $rawText
                    ]);
                }

                release_destination_lock($destLock);
                release_idempotency_lock($idemLock);

                echo json_encode([
                    'status'     => true,
                    'trx_status' => 'PENDING',
                    'message'    => $emergencyMsg,
                    'data'       => [
                        'ref_id'       => $refidH2H,
                        'ref_reseller' => $refidReseller ?: $refidH2H,
                        'refid_server' => $refPusat,
                        'ref_inq'      => $refInqAsal ?: '-',
                        'kode'         => $kode,
                        'tujuan'       => $target,
                        'harga'        => $hargaJual,
                        'status_trx'   => 'pending',
                        'sn'           => '-',
                        'sisa_saldo'   => (int)$sisaSaldo
                    ]
                ]);
                exit;
            }

            // KONDISI GAGAL NORMAL (MISAL NOMOR TUJUAN SALAH / PRODUK TUTUP): REFUND KE WALLET PPOB
            $finalFailMsg = $cleanMsg ?: 'Transaksi gagal diproses oleh penyedia';

            ledger_refund($user['id'], $hargaJual, [
                'refid'       => $refidH2H,
                'refid_pusat' => $refPusat,
                'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trxRecord) : 'ppob'),
                'kode_produk' => $kode,
                'target'      => $target,
                'server'      => 'api4',
                'status'      => 'GAGAL',
                'keterangan'  => 'Refund ' . (function_exists('ledger_product_name') ? ledger_product_name($kode) : $kode),
                'catatan'     => 'Order ditolak server pusat: ' . $finalFailMsg,
            ]);
            $trxRecord['status']      = 'GAGAL';
            $trxRecord['sn']          = $sn;
            $trxRecord['message']     = $finalFailMsg;
            $trxRecord['is_refunded'] = true;
            $trxRecord['updated_at']  = date('Y-m-d H:i:s');
            save_user_transaction($user['id'], $trxRecord);

            release_destination_lock($destLock);
            release_idempotency_lock($idemLock);

            if (!empty($callbackUrl)) {
                dispatch_reseller_callback($user, $trxRecord);
            }

            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => 'Order Gagal: ' . $finalFailMsg,
                'data'       => [
                    'ref_id'       => $refidH2H,
                    'ref_reseller' => $refidReseller ?: $refidH2H,
                    'refid_server' => $refPusat,
                    'ref_inq'      => $refInqAsal ?: '-',
                    'kode'         => $kode,
                    'tujuan'       => $target,
                    'harga'        => $hargaJual,
                    'status_trx'   => 'gagal',
                    'sn'           => $sn,
                    'sisa_saldo'   => (int)($sisaSaldo + $hargaJual)
                ]
            ]);
            exit;
        }

        $trxRecord['status']     = $statusTrx;
        $trxRecord['sn']         = $sn;
        $trxRecord['message']    = $cleanMsg;
        $trxRecord['updated_at'] = date('Y-m-d H:i:s');
        save_user_transaction($user['id'], $trxRecord);

        release_destination_lock($destLock);
        release_idempotency_lock($idemLock);

        if ($statusTrx === 'BERHASIL' && !empty($callbackUrl)) {
            dispatch_reseller_callback($user, $trxRecord);
        }

        echo json_encode([
            'status'     => ($statusTrx === 'BERHASIL' || $statusTrx === 'PENDING'),
            'trx_status' => strtoupper($statusTrx),
            'message'    => 'Order diterima: ' . $cleanMsg,
            'data'       => [
                'ref_id'       => $refidH2H,
                'ref_reseller' => $refidReseller ?: $refidH2H,
                'refid_server' => $refPusat,
                'ref_inq'      => $refInqAsal ?: '-',
                'kode'         => $kode,
                'tujuan'       => $target,
                'harga'        => $hargaJual,
                'status_trx'   => strtolower($trxRecord['status']),
                'sn'           => clean_api_message($trxRecord['sn'] ?? '-'),
                'sisa_saldo'   => (int)$sisaSaldo,
                'routing'      => $routingExec ? [
                    'supplier' => strtoupper((string)($trxRecord['upstream_final_server'] ?? 'api4')),
                    'sku'      => (string)($trxRecord['upstream_final_sku'] ?? $kode),
                    'failover' => (count($routingExec['attempts'] ?? []) > 1),
                    'attempts' => $routingExec['attempts'],
                ] : null
            ]
        ]);
        break;

    case 'status':
    case 'check':
        $refid = trim($input['refid'] ?? $input['ref_id'] ?? '');
        if (!$refid) {
            echo json_encode(['status' => false, 'message' => 'Parameter refid wajib diisi']);
            exit;
        }

        $trx = find_transaction_by_any_refid($user['id'], $refid);
        if (!$trx) {
            echo json_encode(['status' => false, 'message' => 'Transaksi tidak ditemukan']);
            exit;
        }

        // PROTEKSI TRANSAKSI DARURAT: JIKA MASIH PENDING KARENA SALDO PUSAT KOSONG, JANGAN DIUBAH / DI-REFUND PREMATUR
        if (!empty($trx['is_emergency']) && in_array(strtoupper($trx['status'] ?? ''), ['PENDING', 'PROSES'], true)) {
            $statusStr = strtolower($trx['status']);
            echo json_encode([
                'status'     => true,
                'trx_status' => 'PENDING',
                'message'    => 'Status Transaksi',
                'data'       => [
                    'ref_id'       => $trx['refid_h2h'],
                    'refid_server' => $trx['refid_pusat'] ?? '-',
                    'ref_inq'      => $trx['ref_inq'] ?? '-',
                    'kode'         => $trx['kode_produk'],
                    'tujuan'       => $trx['target'],
                    'status_trx'   => $statusStr,
                    'sn'           => clean_api_message($trx['sn'] ?? '-'),
                    'keterangan'   => clean_api_message($trx['message'] ?? 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.')
                ]
            ]);
            exit;
        }

        $isStillPendingOrStale = (
            $trx['status'] === 'PENDING' || 
            $trx['status'] === 'PROSES' ||
            ($trx['status'] === 'BERHASIL' && ($trx['sn'] === '-' || empty($trx['sn']) || preg_match('/(akan diproses|sedang diproses|dalam antrean|antrian)/i', $trx['message'] ?? '')))
        );

        $forceCheck = !empty($input['force']) || !empty($input['sync']);

        if (!$isStillPendingOrStale && !$forceCheck) {
            $statusStr = strtolower($trx['status']);
            echo json_encode([
                'status'     => ($trx['status'] === 'BERHASIL'),
                'trx_status' => strtoupper($statusStr),
                'message'    => 'Status Transaksi',
                'data'       => [
                    'ref_id'       => $trx['refid_h2h'],
                    'refid_server' => $trx['refid_pusat'] ?? '-',
                    'ref_inq'      => $trx['ref_inq'] ?? '-',
                    'kode'         => $trx['kode_produk'],
                    'tujuan'       => $trx['target'],
                    'status_trx'   => $statusStr,
                    'sn'           => clean_api_message($trx['sn'] ?? '-'),
                    'keterangan'   => clean_api_message($trx['message'] ?? '-')
                ]
            ]);
            exit;
        }

        $refPusat = $trx['refid_pusat'] ?: $trx['refid_h2h'];
        $gwRes = call_okeconnect_api([
            'check'   => 1,
            'product' => $trx['kode_produk'],
            'dest'    => $trx['target'],
            'refID'   => $refPusat
        ]);

        $rawText         = $gwRes['raw_response'] ?? (is_string($gwRes) ? $gwRes : json_encode($gwRes));
        $isHtmlError     = (bool)preg_match('/<html|<!doctype|<body|<title>50[0-9]|insufficient storage/i', $rawText);
        $isResponseEmpty = (trim((string)$rawText) === '' || trim((string)$rawText) === '-' || !empty($gwRes['is_error']));
        $isNotFoundCheck = (bool)preg_match('/(tidak\s+ada\s+transaksi|tidak\s+ada\s+data|data\s+tidak\s+ada)/i', (string)$rawText);
        $isOutOfBalCheck = false;

        if ($isHtmlError) {
            $cleanMsg   = 'Server provider sedang gangguan (507 Insufficient Storage)';
            $detectedSn = ($trx['sn'] && $trx['sn'] !== '-' && !preg_match('/<html|<!doctype/i', (string)$trx['sn'])) ? $trx['sn'] : '-';
            $newStatus  = $trx['status'];
        } elseif ($isResponseEmpty || $isNotFoundCheck) {
            // Jika pusat membalas "TIDAK ADA transaksi ... Tidak ada data" atau kosong:
            // Pertahankan status saat ini (PENDING) dan JANGAN vonis GAGAL / auto-refund!
            $cleanMsg   = $trx['message'] ?: 'Menunggu respon server provider';
            $detectedSn = ($trx['sn'] && $trx['sn'] !== '-' && !preg_match('/<html|<!doctype/i', (string)$trx['sn'])) ? $trx['sn'] : '-';
            $newStatus  = $trx['status'];
        } else {
            $newStatus = detect_trx_status($gwRes, $rawText);
            $cleanMsg  = clean_api_message($rawText);

            $isOutOfBalCheck = (
                preg_match('/(saldo\s*(tidak|kurang|habis|mencukupi)|balance\s*not\s*enough|insufficient\s*balance|reseller\s*balance|admin\s*belum\s*restok)/i', $rawText) ||
                (function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance($rawText, $gwRes))
            );

            // JIKA PENGECEKAN STATUS MENGINDIKASIKAN SALDO PUSAT MASIH KOSONG:
            // KUNCI STATUS TETAP PENDING DAN JANGAN REFUND!
            if ($isOutOfBalCheck) {
                $newStatus = 'PENDING';
                $trx['is_emergency'] = true;
                $cleanMsg = 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.';
            } elseif (preg_match('/status\s+(sukses|berhasil|success)/i', $rawText) || (preg_match('/\b(sukses|berhasil)\b/i', $rawText) && preg_match('/(sn:|\/sn)/i', $rawText) && !preg_match('/status\s+gagal/i', $rawText))) {
                // PRIORITAS RESPON SUKSES CHECK=1 OKECONNECT (meski memuat "sudah pernah ... Trx ke-2 gunakan format yang benar")
                $newStatus = 'BERHASIL';
            } elseif (preg_match('/status\s+(menunggu|pending|proses)/i', $rawText) || preg_match('/(menunggu jawaban|akan diproses|sedang diproses|dalam antrean|antrian)/i', $rawText)) {
                $newStatus = 'PENDING';
            } elseif (preg_match('/status\s+(gagal|failed|batal)/i', $rawText) || preg_match('/\b(gagal|failed|nomor salah|tujuan salah|format salah)\b/i', $rawText)) {
                $newStatus = 'GAGAL';
            } elseif (preg_match('/(sukses|berhasil|sn:|\/sn)/i', $rawText) && $newStatus !== 'GAGAL') {
                $newStatus = 'BERHASIL';
            }

            // Validasi sukses
            if ($newStatus === 'BERHASIL') {
                $hasSuccessWord = (bool)preg_match('/\b(sukses|berhasil|success|done)\b/i', $rawText) || stripos($rawText, 'sn:') !== false || stripos($rawText, '/sn') !== false;
                if (!$hasSuccessWord) {
                    $newStatus = $trx['status'] === 'PENDING' ? 'PENDING' : 'GAGAL';
                }
            }

            $detectedSn = extract_clean_sn_or_token($rawText);
            if ($detectedSn === '-' || empty($detectedSn) || preg_match('/<html|<!doctype/i', (string)$detectedSn)) {
                $detectedSn = ($trx['sn'] && $trx['sn'] !== '-' && !preg_match('/<html|<!doctype/i', (string)$trx['sn'])) ? $trx['sn'] : '-';
            }
        }

        $statusLama    = $trx['status'];
        $trx['status'] = $newStatus;
        if (!empty($cleanMsg)) {
            $trx['message'] = $cleanMsg;
        }
        if ($detectedSn && $detectedSn !== '-') {
            $trx['sn'] = clean_api_message($detectedSn);
        }

        // HANYA REFUND JIKA STATUS BENAR-BENAR GAGAL, BUKAN NOT FOUND, DAN BUKAN SALDO PUSAT KOSONG
        if ($statusLama === 'PENDING' && $newStatus === 'GAGAL' && empty($trx['is_refunded']) && empty($isOutOfBalCheck) && empty($isNotFoundCheck)) {
            ledger_refund($user['id'], (int)($trx['harga'] ?? 0), [
                'refid'       => $trx['refid_h2h'],
                'refid_pusat' => $refPusat,
                'wallet'      => (function_exists('dt17_resolve_refund_wallet') ? dt17_resolve_refund_wallet($trx ?? []) : 'ppob'),
                'kode_produk' => $trx['kode_produk'],
                'target'      => $trx['target'],
                'server'      => 'api4',
                'status'      => 'GAGAL',
                'keterangan'  => 'Refund ' . (function_exists('ledger_product_name') ? ledger_product_name($trx['kode_produk']) : $trx['kode_produk']),
                'catatan'     => 'Hasil cek status pusat GAGAL: ' . $cleanMsg,
            ]);
            $trx['is_refunded'] = true;
        }

        $trx['updated_at'] = date('Y-m-d H:i:s');
        save_user_transaction($user['id'], $trx);

        if ($statusLama === 'PENDING' && ($newStatus === 'BERHASIL' || $newStatus === 'GAGAL')) {
            dispatch_reseller_callback($user, $trx);
        }

        $statusStr          = strtolower($trx['status']);
        $isSuccessOrPending = in_array(strtoupper($statusStr), ['BERHASIL', 'PENDING', 'PROSES'], true);

        echo json_encode([
            'status'     => ($trx['status'] === 'BERHASIL'),
            'trx_status' => strtoupper($statusStr),
            'message'    => 'Status Transaksi',
            'data'       => [
                'ref_id'       => $trx['refid_h2h'],
                'refid_server' => $trx['refid_pusat'] ?? '-',
                'ref_inq'      => $trx['ref_inq'] ?? '-',
                'kode'         => $trx['kode_produk'],
                'tujuan'       => $trx['target'],
                'status_trx'   => $statusStr,
                'sn'           => clean_api_message($trx['sn'] ?? '-'),
                'keterangan'   => clean_api_message($trx['message'] ?? '-')
            ]
        ]);
        break;

    default:
        echo json_encode(['status' => false, 'message' => 'Action API tidak valid']);
        break;
}
