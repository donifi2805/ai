<?php
// public_html/api/sysdatabase/fcm_payment_helper.php
// Helper Push Soundbox Pembayaran (Topup / QRIS) via Firebase FCM HTTP v1

if (!function_exists('dt17_fcm_b64url')) {
    function dt17_fcm_b64url($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

if (!function_exists('dt17_fcm_sanitize_topic')) {
    function dt17_fcm_sanitize_topic($username) {
        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', strtolower(trim((string)$username)));
        return $clean !== '' ? ('pay_' . $clean) : '';
    }
}

if (!function_exists('dt17_send_fcm_payment')) {
    function dt17_send_fcm_payment($username, $amount, $refId, $title = 'Dana Masuk') {
        $topic = dt17_fcm_sanitize_topic($username);
        $amt   = (int)$amount;
        if ($topic === '' || $amt <= 0) {
            return ['status' => false, 'message' => 'Username atau nominal tidak valid'];
        }

        $saPath = dirname(__DIR__, 2) . '/data_private/fb_svc_accoun_dompul.json';
        if (!file_exists($saPath) || !is_readable($saPath)) {
            return ['status' => false, 'message' => 'File fb_svc_accoun_dompul.json tidak ditemukan'];
        }

        $saData = json_decode(@file_get_contents($saPath), true);
        if (!is_array($saData) || empty($saData['project_id']) || empty($saData['private_key'])) {
            return ['status' => false, 'message' => 'Service Account JSON tidak valid'];
        }

        // Ambil OAuth2 Access Token (pakai cache bersama notifstok)
        $tokenCacheFile = dirname(__DIR__, 2) . '/notifstok/fcm_token_cache.json';
        $accessToken = '';
        if (file_exists($tokenCacheFile)) {
            $cached = json_decode(@file_get_contents($tokenCacheFile), true);
            if (is_array($cached) && !empty($cached['access_token']) && (int)($cached['expires_at'] ?? 0) > (time() + 120)) {
                $accessToken = $cached['access_token'];
            }
        }

        if ($accessToken === '') {
            $now = time();
            $tokenUri = $saData['token_uri'] ?? 'https://oauth2.googleapis.com/token';
            $header = dt17_fcm_b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim  = dt17_fcm_b64url(json_encode([
                'iss'   => $saData['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => $tokenUri,
                'iat'   => $now,
                'exp'   => $now + 3600
            ]));
            $sigIn = $header . '.' . $claim;
            $sig = '';
            if (!@openssl_sign($sigIn, $sig, $saData['private_key'], OPENSSL_ALGO_SHA256)) {
                return ['status' => false, 'message' => 'Gagal sign JWT'];
            }
            $jwt = $sigIn . '.' . dt17_fcm_b64url($sig);

            $chTok = curl_init($tokenUri);
            curl_setopt_array($chTok, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query([
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion'  => $jwt
                ]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false
            ]);
            $tokResp = json_decode((string)curl_exec($chTok), true);
            curl_close($chTok);

            if (empty($tokResp['access_token'])) {
                return ['status' => false, 'message' => 'Gagal ambil token OAuth2'];
            }
            $accessToken = $tokResp['access_token'];
            @file_put_contents($tokenCacheFile, json_encode([
                'access_token' => $accessToken,
                'expires_at'   => time() + max(300, (int)($tokResp['expires_in'] ?? 3600) - 120)
            ]), LOCK_EX);
        }

        $projectId = trim((string)$saData['project_id']);
        $fcmUrl = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $payload = [
            'message' => [
                'topic' => $topic,
                'data' => [
                    'type'      => 'payment_paid',
                    'title'     => (string)$title,
                    'ref_id'    => (string)$refId,
                    'amount'    => (string)$amt,
                    'timestamp' => (string)time()
                ],
                'android' => [
                    'priority' => 'HIGH'
                ]
            ]
        ];

        $ch = curl_init($fcmUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json; charset=UTF-8'
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ['status' => ($code === 200), 'http_code' => $code, 'response' => $resp];
    }
}
