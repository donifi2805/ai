<?php
// api/cekquota.php - Backend Gateway Cek Kuota XL & Axis (xl-ku.my.id Integration)
ini_set('display_errors', 0);
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// BACA INPUT BAIK DARI GET, POST STANDARD, MAUPUN RAW JSON BODY
$rawBody = file_get_contents('php://input');
$jsonBody = json_decode($rawBody, true) ?: [];

$msisdn = $_GET['msisdn'] ?? $_POST['msisdn'] ?? ($jsonBody['msisdn'] ?? '');
$msisdn = trim((string)$msisdn);

// JIKA ADA PARAMETER MSISDN: Jalankan Pengecekan ke API xl-ku.my.id
if (!empty($msisdn)) {
    header('Content-Type: application/json; charset=utf-8');

    // Sanitasi nomor hanya angka
    $cleanNum = preg_replace('/[^0-9]/', '', $msisdn);

    // Normalisasi format nomor menjadi 08xxxxxxxx sesuai format endpoint /check/all-info/08...
    if (substr($cleanNum, 0, 2) === '62') {
        $cleanNum = '0' . substr($cleanNum, 2);
    } elseif (substr($cleanNum, 0, 1) === '8') {
        $cleanNum = '0' . $cleanNum;
    }

    if (strlen($cleanNum) < 9) {
        http_response_code(200);
        echo json_encode([
            'status'  => false,
            'success' => false,
            'code'    => '400',
            'message' => 'Nomor HP tidak valid. Minimal terdiri dari 10 digit angka.',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    $targetUrl = 'https://xl-ku.my.id/check/all-info/' . urlencode($cleanNum);

    $headers = [
        'sec-ch-ua-platform: "Android"',
        'User-Agent: Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36',
        'sec-ch-ua: "Not:A-Brand";v="8", "Chromium";v="156", "Google Chrome";v="156"',
        'sec-ch-ua-mobile: ?1',
        'Content-Type: application/json',
        'Accept: application/json, text/plain, */*',
        'xl-3c1340ab92: 7758vM0LcGFBSmUrYwfS0I1cO3GiaxNvskk1nKNhHsdBWIKJ4XZQ1PljsMGgEvhbLXpZTVNsKs-wbMJl9DG8VtSfoD4IUt7xbsV8h5QsNi6NduCwdV33BkjqJF_l-4asIumu7qbtziMG3tHtFlbA48qh904kMiL53AjG96kNc8rNWNoU',
        'Sec-Fetch-Site: same-origin',
        'Sec-Fetch-Mode: cors',
        'Sec-Fetch-Dest: empty',
        'Referer: https://xl-ku.my.id/',
        'Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
        'priority: u=1, i'
    ];

    $ch = curl_init();
    $curlOptions = [
        CURLOPT_URL            => $targetUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,  // Mencegah timeout resolving IPv6 di cPanel/VPS
        CURLOPT_ENCODING       => 'gzip, deflate',    // Mencegah respon terkompresi Brotli mentah
        CURLOPT_HTTPHEADER     => $headers,
    ];

    if (defined('CURL_HTTP_VERSION_2_0')) {
        $curlOptions[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_2_0;
    }

    curl_setopt_array($ch, $curlOptions);
    $response = curl_exec($ch);
    $curlErr  = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    // Fallback otomatis ke HTTP/1.1 jika koneksi HTTP/2 terkendala
    if (($curlErr || empty($response) || $httpCode === 0) && defined('CURL_HTTP_VERSION_1_1')) {
        $curlOptions[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_1_1;
        curl_setopt_array($ch, $curlOptions);
        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    }
    curl_close($ch);

    if ($curlErr || empty($response)) {
        http_response_code(200);
        echo json_encode([
            'status'  => false,
            'success' => false,
            'code'    => '500',
            'message' => 'Gagal menghubungi server xl-ku.my.id: ' . ($curlErr ?: "HTTP Status $httpCode / Tidak ada respon"),
            'data'    => null
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    $res = json_decode($response, true);

    // Jika respon valid JSON, inject data_sp agar langsung otomatis cocok dengan UI index.php tanpa ubah index.php
    if (is_array($res)) {
        if (!empty($res['data']['subs_info'])) {
            $subs     = $res['data']['subs_info'] ?? [];
            $pkgInfo  = $res['data']['package_info'] ?? [];
            $packages = $pkgInfo['packages'] ?? [];

            $quotasGroup = [];
            foreach ($packages as $pkg) {
                $bList = [];
                foreach ($pkg['quotas'] ?? [] as $q) {
                    $qName  = $q['name'] ?? 'Benefit Kuota';
                    $qLower = strtolower($qName);

                    $type = 'DATA';
                    if (strpos($qLower, 'sms') !== false) {
                        $type = 'SMS';
                    } elseif (strpos($qLower, 'nelp') !== false || strpos($qLower, 'telp') !== false || strpos($qLower, 'menit') !== false) {
                        $type = 'VOICE';
                    }

                    $bList[] = [
                        'bname'     => $qName,
                        'type'      => $type,
                        'quota'     => $q['total'] ?? '-',
                        'remaining' => $q['remaining'] ?? '-'
                    ];
                }

                $quotasGroup[] = [
                    'packages' => [
                        'name'    => $pkg['name'] ?? 'Paket XL',
                        'expDate' => $pkg['expiry'] ?? '-'
                    ],
                    'benefits' => $bList
                ];
            }

            $opName = trim(($subs['operator'] ?? 'XL') . ' ' . ($subs['net_type'] ?? ''));

            $res['status'] = true;
            $res['data']['msisdn'] = $subs['msisdn'] ?? $cleanNum;
            $res['data']['data_sp'] = [
                'active_period' => ['value' => $subs['exp_date'] ?? '-'],
                'active_card'   => ['value' => $subs['tenure'] ?? '-'],
                'dukcapil'      => ['value' => ($subs['id_verified'] === 'Sudah' ? 'Terverifikasi' : ($subs['id_verified'] ?? '-'))],
                'prefix'        => ['value' => $opName ?: 'XL'],
                'quotas'        => [
                    'value' => $quotasGroup
                ]
            ];
        } else {
            $res['status'] = $res['success'] ?? false;
        }

        http_response_code(200);
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    http_response_code(200);
    echo $response;
    exit;
}

// JIKA DIAKSES LANGSUNG LEWAT BROWSER TANPA PARAMETER: Tampilkan Form UI Web Tester
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Kuota XL Axiata (JSON API & Web Tester)</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #002dbb;
            --bg: #f4f7fb;
            --card-bg: #ffffff;
            --text-main: #1e293b;
            --border: #e2e8f0;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background-color: var(--bg); color: var(--text-main); min-height: 100vh; display: flex; flex-direction: column; align-items: center; padding: 40px 16px; }
        .container { width: 100%; max-width: 650px; }
        .header { text-align: center; margin-bottom: 24px; }
        .header .badge { display: inline-block; background: linear-gradient(135deg, #002dbb, #0099ff); color: #fff; padding: 4px 14px; font-size: 12px; font-weight: 700; border-radius: 999px; text-transform: uppercase; margin-bottom: 10px; }
        .header h1 { font-size: 24px; font-weight: 700; }
        .card { background: var(--card-bg); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(0, 45, 187, 0.07); border: 1px solid var(--border); margin-bottom: 20px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; }
        .input-wrapper input { width: 100%; padding: 13px 16px; font-size: 15px; border-radius: 10px; border: 1.5px solid var(--border); outline: none; }
        .btn-submit { width: 100%; background: linear-gradient(135deg, var(--primary), #0056ff); color: #fff; border: none; border-radius: 10px; padding: 14px; font-size: 15px; font-weight: 600; cursor: pointer; }
        .btn-submit:disabled { background: #94a3b8; }
        #json-wrapper { display: none; margin-top: 20px; }
        pre { background: #0f172a; color: #38bdf8; padding: 16px; border-radius: 10px; overflow-x: auto; font-size: 13px; line-height: 1.5; font-family: monospace; }
        .alert-error { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: 12px; border-radius: 8px; margin-bottom: 15px; display: none; font-size: 14px; }
        .endpoint-tip { font-size: 12px; color: #64748b; background: #e2e8f0; padding: 8px 12px; border-radius: 6px; margin-top: 15px; word-break: break-all; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <span class="badge">API & WEB TESTER</span>
            <h1>Cek Kuota XL Axiata</h1>
        </div>

        <div class="card">
            <div id="alert-box" class="alert-error"></div>

            <form id="checkForm" onsubmit="handleCek(event)">
                <div class="form-group">
                    <label for="msisdn">Nomor XL / MSISDN</label>
                    <div class="input-wrapper">
                        <input type="tel" id="msisdn" placeholder="Contoh: 087895595119" required>
                    </div>
                </div>
                <button type="submit" id="btnSubmit" class="btn-submit">Hit GET & Tampilkan JSON</button>
            </form>

            <div class="endpoint-tip">
                <strong>Direct GET URL:</strong> <code>api/cekquota.php?msisdn=NOMOR_HP</code>
            </div>
        </div>

        <div id="json-wrapper">
            <h3 style="margin-bottom: 8px; font-size: 14px;">Respon Mentah JSON:</h3>
            <pre id="jsonResult"></pre>
        </div>
    </div>

    <script>
        async function handleCek(e) {
            e.preventDefault();
            const msisdn = document.getElementById('msisdn').value.trim();
            const btn = document.getElementById('btnSubmit');
            const alertBox = document.getElementById('alert-box');
            const jsonWrapper = document.getElementById('json-wrapper');
            const jsonResult = document.getElementById('jsonResult');

            alertBox.style.display = 'none';
            jsonWrapper.style.display = 'none';
            btn.disabled = true;
            btn.textContent = 'Memuat respon...';

            try {
                const res = await fetch(`cekquota.php?msisdn=${encodeURIComponent(msisdn)}`);
                const rawText = await res.text();
                try {
                    const parsed = JSON.parse(rawText);
                    jsonResult.textContent = JSON.stringify(parsed, null, 2);
                } catch {
                    jsonResult.textContent = rawText;
                }
                jsonWrapper.style.display = 'block';
            } catch (err) {
                alertBox.textContent = err.message || 'Gagal memproses request.';
                alertBox.style.display = 'block';
            } finally {
                btn.disabled = false;
                btn.textContent = 'Hit GET & Tampilkan JSON';
            }
        }
    </script>
</body>
</html>