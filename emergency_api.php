<?php
// api/emergency_api.php - Dedicated Emergency Out-of-Stock Queue, Hardened Telegram Auto-Notification, Smart Upstream Retry (API 1, API 2, API 3 ICS Store & API 4) & Concurrency Guard Engine
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

// Muat core auth & ledger helper
require_once __DIR__ . '/sysdatabase/auth_helper.php';

// ========================================================================
// 0. HELPER GENERATOR REFID PUSAT ICS STORE (Fallback Standalone)
// ========================================================================
if (!function_exists('generate_ics_refid')) {
    function generate_ics_refid() {
        $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $res   = '';
        $max   = strlen($chars) - 1;
        for ($i = 0; $i < 12; $i++) {
            $res .= $chars[mt_rand(0, $max)];
        }
        return 'ic-' . $res;
    }
}

// ========================================================================
// 1. HELPER PENYIMPANAN KONFIGURASI SISTEM DARURAT (data_private)
// ========================================================================
if (!function_exists('get_emergency_config_file')) {
    function get_emergency_config_file() {
        $dir = get_dt17_public_root() . '/data_private';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        return $dir . '/emergency_config.json';
    }
}

if (!function_exists('get_emergency_config')) {
    function get_emergency_config() {
        $file = get_emergency_config_file();
        $default = [
            'enabled'    => false,
            'message'    => 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.',
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by' => 'system'
        ];
        if (!file_exists($file)) return $default;
        $content = @file_get_contents($file);
        $data = json_decode($content, true);
        return is_array($data) ? array_merge($default, $data) : $default;
    }
}

if (!function_exists('save_emergency_config')) {
    function save_emergency_config($config) {
        $file = get_emergency_config_file();
        $fp = @fopen($file, 'c+');
        if ($fp && @flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
        if ($fp) @fclose($fp);
        return true;
    }
}

if (!function_exists('is_emergency_mode_active')) {
    function is_emergency_mode_active() {
        $cfg = get_emergency_config();
        return !empty($cfg['enabled']);
    }
}

// ========================================================================
// 2. DISPATCHER NOTIFIKASI TELEGRAM DARURAT (PERSIS NOTIFIKASI TOPUP SALDO)
// ========================================================================
if (!function_exists('get_telegram_emergency_bot_config')) {
    function get_telegram_emergency_bot_config() {
        $candidates = [
            dirname(__DIR__) . '/data_private/system_config.json',
            dirname(__DIR__, 2) . '/data_private/system_config.json',
            (function_exists('get_dt17_public_root') ? get_dt17_public_root() : dirname(__DIR__, 2)) . '/data_private/system_config.json',
            ($_SERVER['DOCUMENT_ROOT'] ?? '') . '/data_private/system_config.json'
        ];

        $cfg = [];
        foreach ($candidates as $filePath) {
            if (!empty($filePath) && file_exists($filePath)) {
                $raw = @file_get_contents($filePath);
                $parsed = json_decode($raw, true);
                if (is_array($parsed) && !empty($parsed)) {
                    $cfg = $parsed;
                    break;
                }
            }
        }

        $saved = $cfg['telegram_config'] ?? [];
        return [
            'bot_token' => trim((string)($saved['bot_token'] ?? '')),
            'chat_id'   => trim((string)($saved['chat_id'] ?? '')),
            'topic_id'  => trim((string)($saved['topic_id'] ?? ''))
        ];
    }
}

if (!function_exists('send_telegram_emergency_notification')) {
    function send_telegram_emergency_notification($record) {
        $tCfg     = get_telegram_emergency_bot_config();
        $botToken = $tCfg['bot_token'];
        $chatId   = $tCfg['chat_id'];
        $topicId  = $tCfg['topic_id'];

        if (empty($botToken) || empty($chatId)) return null;

        $username   = htmlspecialchars((string)($record['username'] ?? 'User'), ENT_QUOTES, 'UTF-8');
        $nomorwa    = htmlspecialchars((string)($record['nomorwa'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $namaProduk = htmlspecialchars((string)($record['nama_produk'] ?? $record['kode_produk'] ?? 'Produk'), ENT_QUOTES, 'UTF-8');
        $kodeProduk = htmlspecialchars((string)($record['kode_produk'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $target     = htmlspecialchars((string)($record['target'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $hargaFmt   = 'Rp ' . number_format((int)($record['harga'] ?? 0), 0, ',', '.');
        $refidH2H   = htmlspecialchars((string)($record['ref_id'] ?? $record['refid_h2h'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $refidPusat = htmlspecialchars((string)($record['refid_pusat'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $serverCode = strtoupper(trim((string)($record['server_code'] ?? $record['server'] ?? 'API1')));
        $walletUsed = strtoupper(trim((string)($record['wallet_used'] ?? 'AKRAB')));
        $waktu      = date('d M Y H:i:s');

        $text = "🚨 <b>TRANSAKSI MASUK SISTEM DARURAT!</b>\n\n"
              . "⚠️ <b>Penyebab:</b> Saldo Pusat Upstream Habis / Kosong\n"
              . "👤 <b>Mitra:</b> {$username} ({$nomorwa})\n"
              . "📦 <b>Produk:</b> {$namaProduk} (<code>{$kodeProduk}</code>)\n"
              . "🎯 <b>Tujuan:</b> <code>{$target}</code>\n"
              . "💰 <b>Harga:</b> {$hargaFmt}\n"
              . "💼 <b>Dompet:</b> Saldo {$walletUsed}\n"
              . "🌐 <b>Server:</b> {$serverCode}\n"
              . "🆔 <b>RefID H2H:</b> <code>{$refidH2H}</code>\n"
              . "🆔 <b>RefID Pusat:</b> <code>{$refidPusat}</code>\n"
              . "🕒 <b>Waktu:</b> {$waktu} WIB\n\n"
              . "<i>Pesanan ditahan PENDING di Antrean Darurat. Saldo mitra telah terpotong aman. Silakan isi saldo pusat lalu tekan tombol aksi di bawah:</i>";

        $keyboard = ['inline_keyboard' => [
            [
                ['text' => '⚡ Hit Ulang (Retry)', 'callback_data' => "emg_retry_{$refidH2H}"],
                ['text' => '❌ Batal & Refund', 'callback_data' => "emg_refund_{$refidH2H}"]
            ],
            [
                ['text' => '✅ Set Berhasil (Manual)', 'callback_data' => "emg_ok_{$refidH2H}"]
            ],
            [
                ['text' => '🗑️ Hapus Notifikasi', 'callback_data' => 'notif_del']
            ]
        ]];

        $payload = [
            'chat_id'                  => $chatId,
            'parse_mode'               => 'HTML',
            'text'                     => $text,
            'reply_markup'             => $keyboard,
            'disable_web_page_preview' => true
        ];

        if (!empty($topicId)) {
            $payload['message_thread_id'] = (int)$topicId;
        }

        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $ch  = curl_init($url);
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
        $json = json_decode($res, true);

        // Fallback: Jika gagal parsing HTML entities, kirim ulang sebagai plain text
        if (!$json || empty($json['ok'])) {
            unset($payload['parse_mode']);
            $payload['text'] = strip_tags(str_replace(['<b>', '</b>', '<code>', '</code>', '<i>', '</i>'], '', $text));
            $chFallback = curl_init($url);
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
            $json = json_decode($resFallback, true);
        }

        return $json;
    }
}

if (!function_exists('update_telegram_emergency_notif')) {
    function update_telegram_emergency_notif($record, $title, $extraLines = '') {
        if (empty($record['tele_msg_id'])) return;
        $tCfg = get_telegram_emergency_bot_config();
        if (empty($tCfg['bot_token']) || empty($tCfg['chat_id'])) return;

        $username = htmlspecialchars((string)($record['username'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $kode     = htmlspecialchars((string)($record['kode_produk'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $target   = htmlspecialchars((string)($record['target'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $refid    = htmlspecialchars((string)($record['ref_id'] ?? $record['refid_h2h'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $text     = "{$title}\n\n"
                  . "👤 <b>Mitra:</b> {$username}\n"
                  . "📦 <b>Produk:</b> <code>{$kode}</code> ({$target})\n"
                  . "🆔 <b>RefID:</b> <code>{$refid}</code>\n"
                  . $extraLines
                  . "🕒 <b>Waktu:</b> " . date('d M Y H:i:s');

        $payload = [
            'chat_id'      => $tCfg['chat_id'],
            'message_id'   => (int)$record['tele_msg_id'],
            'parse_mode'   => 'HTML',
            'text'         => $text,
            'reply_markup' => ['inline_keyboard' => [[
                ['text' => '🗑️ Hapus Notifikasi', 'callback_data' => 'notif_del']
            ]]]
        ];

        $ch = curl_init("https://api.telegram.org/bot{$tCfg['bot_token']}/editMessageText");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 8
        ]);
        @curl_exec($ch);
        curl_close($ch);
    }
}

// ========================================================================
// 3. HELPER PENYIMPANAN ANTREAN DARURAT (QUEUE STORAGE & REKONSILIASI)
// ========================================================================
if (!function_exists('get_emergency_queue_file')) {
    function get_emergency_queue_file() {
        $dir = get_dt17_public_root() . '/data_private';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        return $dir . '/emergency_queue.json';
    }
}

if (!function_exists('load_emergency_queue')) {
    function load_emergency_queue() {
        $file = get_emergency_queue_file();
        if (!file_exists($file)) return [];
        $content = @file_get_contents($file);
        $data = json_decode($content, true);
        return is_array($data) ? $data : [];
    }
}

if (!function_exists('save_emergency_queue')) {
    function save_emergency_queue($queue) {
        $file = get_emergency_queue_file();
        $fp = @fopen($file, 'c+');
        if ($fp && @flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode(array_values($queue), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
        if ($fp) @fclose($fp);
        return true;
    }
}

if (!function_exists('reconcile_emergency_queue_with_trx')) {
    function reconcile_emergency_queue_with_trx(&$queue) {
        if (!is_array($queue) || empty($queue) || !function_exists('find_transaction_by_any_refid')) {
            return false;
        }
        $changed = false;
        foreach ($queue as &$item) {
            $st = strtoupper(trim((string)($item['status'] ?? 'PENDING')));
            if ($st !== 'PENDING') continue;

            $userId = trim((string)($item['user_id'] ?? ''));
            $refid  = trim((string)($item['ref_id'] ?? $item['refid_h2h'] ?? ''));
            if ($userId === '' || $refid === '') continue;

            $userTrx = find_transaction_by_any_refid($userId, $refid);
            if (!is_array($userTrx)) continue;

            $trxSt = strtoupper(trim((string)($userTrx['status'] ?? '')));
            if (in_array($trxSt, ['BERHASIL', 'SUKSES', 'SUCCESS', 'OK'], true)) {
                $item['status'] = 'BERHASIL';
                if (!empty($userTrx['sn']) && $userTrx['sn'] !== '-') {
                    $item['sn'] = $userTrx['sn'];
                }
                $item['message'] = !empty($userTrx['message'])
                    ? $userTrx['message']
                    : 'Pesanan berhasil diproses (tersinkron dari riwayat transaksi)';
                if (!empty($userTrx['refid_pusat'])) {
                    $item['refid_pusat'] = $userTrx['refid_pusat'];
                }
                $item['processed_at'] = $userTrx['updated_at'] ?? date('Y-m-d H:i:s');
                $item['processed_by'] = !empty($item['processed_by']) ? $item['processed_by'] : 'telegram_bot';
                $item['updated_at']   = date('Y-m-d H:i:s');
                $changed = true;
            } elseif (in_array($trxSt, ['GAGAL', 'FAILED', 'ERROR', 'BATAL'], true)) {
                $item['status']       = 'GAGAL';
                $item['sn']           = !empty($userTrx['sn']) ? $userTrx['sn'] : 'Gagal (Saldo Dikembalikan)';
                $item['message']      = !empty($userTrx['message'])
                    ? $userTrx['message']
                    : 'Pesanan gagal / dibatalkan (tersinkron dari riwayat transaksi)';
                $item['is_refunded']  = true;
                $item['processed_at'] = $userTrx['updated_at'] ?? date('Y-m-d H:i:s');
                $item['processed_by'] = !empty($item['processed_by']) ? $item['processed_by'] : 'telegram_bot';
                $item['updated_at']   = date('Y-m-d H:i:s');
                $changed = true;
            }
        }
        unset($item);

        if ($changed) {
            save_emergency_queue($queue);
        }
        return $changed;
    }
}

if (!function_exists('add_to_emergency_queue')) {
    function add_to_emergency_queue($record) {
        $file = get_emergency_queue_file();
        $inserted = false;
        $fp = @fopen($file, 'c+');
        if ($fp && @flock($fp, LOCK_EX)) {
            $raw = @stream_get_contents($fp);
            $data = json_decode($raw, true) ?: [];
            
            $exists = false;
            foreach ($data as $item) {
                if (($item['ref_id'] ?? '') === ($record['ref_id'] ?? '') || ($item['refid_h2h'] ?? '') === ($record['ref_id'] ?? '')) {
                    $exists = true;
                    break;
                }
            }

            if (!$exists) {
                $record['created_time'] = time();
                $record['created_at']   = date('Y-m-d H:i:s');
                $record['status']       = 'PENDING';
                $record['is_emergency'] = true;
                $record['is_refunded']  = false;
                $record['retry_count']  = 0;
                $data[] = $record;

                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                fflush($fp);
                $inserted = true;
            }
            @flock($fp, LOCK_UN);
        }
        if ($fp) @fclose($fp);

        if ($inserted) {
            $teleRes = send_telegram_emergency_notification($record);
            $msgId   = $teleRes['result']['message_id'] ?? null;
            if (!empty($msgId)) {
                $refKey = $record['ref_id'] ?? ($record['refid_h2h'] ?? '');
                if (!empty($refKey)) {
                    update_emergency_queue_record($refKey, ['tele_msg_id' => $msgId]);
                }
            }
        }
        return true;
    }
}

if (!function_exists('update_emergency_queue_record')) {
    function update_emergency_queue_record($refidH2H, $updates) {
        $file = get_emergency_queue_file();
        $fp = @fopen($file, 'c+');
        $updated = null;
        if ($fp && @flock($fp, LOCK_EX)) {
            $raw = @stream_get_contents($fp);
            $data = json_decode($raw, true) ?: [];
            foreach ($data as &$item) {
                if (($item['ref_id'] ?? '') === $refidH2H || ($item['refid_h2h'] ?? '') === $refidH2H) {
                    $item = array_merge($item, $updates);
                    $item['updated_at'] = date('Y-m-d H:i:s');
                    $updated = $item;
                    break;
                }
            }
            if ($updated) {
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                fflush($fp);
            }
            @flock($fp, LOCK_UN);
        }
        if ($fp) @fclose($fp);
        return $updated;
    }
}

// ========================================================================
// 4. DETEKTOR SALDO PUSAT / SUPPLIER KOSONG
// ========================================================================
if (!function_exists('is_upstream_out_of_balance')) {
    function is_upstream_out_of_balance($rawText, $resJson = []) {
        $m = '';
        if (is_array($resJson)) {
            $m .= ' ' . ($resJson['body_respon'] ?? $resJson['message'] ?? $resJson['msg'] ?? '');
        }
        $m .= ' ' . (is_string($rawText) ? $rawText : json_encode($rawText));
        $lower = strtolower($m);

        $balanceKeywords = [
            'not enough balance',
            'insufficient balance',
            'saldo reseller tidak cukup',
            'reseller balance',
            'saldo anda tidak cukup untuk melakukan transaksi ini',
            'sisa saldo kamu kurang',
            'saldo kamu kurang',
            'saldo tidak cukup. saldo anda',
            'sgr tambah saldo',
            'saldo tidak cukup. sal',
            'saldo tidak cukup',
            'saldo kurang',
            'admin belum restok',
            'balance not enough',
            'saldo profit terkunci tidak mencukupi',
            'saldo operasional tidak cukup',
            'saldo tidak mencukupi'
        ];

        foreach ($balanceKeywords as $kw) {
            if (strpos($lower, $kw) !== false) {
                return true;
            }
        }
        return false;
    }
}

// ========================================================================
// 5. OTORISASI ADMIN KHUSUS CONTROLLER DARURAT
// ========================================================================
if (!function_exists('emergency_auth_admin')) {
    function emergency_auth_admin($headers, $input) {
        $headers = is_array($headers) ? array_change_key_case($headers, CASE_UPPER) : [];
        $input = is_array($input) ? $input : [];
        $authorization = trim((string)($headers['AUTHORIZATION'] ?? ''));
        if ($authorization === '') {
            $authorization = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
        }
        $bearerToken = preg_match('/^\s*Bearer\s+(.+?)\s*$/i', $authorization, $matches) ? trim($matches[1]) : '';
        $sessionCandidates = [
            $headers['X-SESSION-TOKEN'] ?? null,
            $headers['X-ADMIN-SESSION-TOKEN'] ?? null,
            $headers['X-AUTH-TOKEN'] ?? null,
            $_SERVER['HTTP_X_SESSION_TOKEN'] ?? null,
            $_SERVER['HTTP_X_ADMIN_SESSION_TOKEN'] ?? null,
            $_SERVER['HTTP_X_AUTH_TOKEN'] ?? null,
            $bearerToken,
            $input['session_token'] ?? null,
            $input['sessionToken'] ?? null,
            $input['admin_session_token'] ?? null,
            $input['admin_token'] ?? null,
            $input['token'] ?? null,
            $_GET['session_token'] ?? null,
            $_GET['sessionToken'] ?? null,
            $_GET['admin_session_token'] ?? null,
            $_GET['admin_token'] ?? null,
            $_GET['token'] ?? null,
            $_POST['session_token'] ?? null,
            $_POST['sessionToken'] ?? null,
            $_POST['admin_session_token'] ?? null,
            $_POST['admin_token'] ?? null,
            $_POST['token'] ?? null,
        ];
        $apiKeyCandidates = [
            $headers['X-API-KEY'] ?? null,
            $_SERVER['HTTP_X_API_KEY'] ?? null,
            $input['api_key'] ?? null,
            $input['apiKey'] ?? null,
            $bearerToken,
            $_GET['api_key'] ?? null,
            $_GET['apiKey'] ?? null,
            $_POST['api_key'] ?? null,
            $_POST['apiKey'] ?? null,
        ];
        $users = function_exists('get_users_data') ? get_users_data() : [];
        $isActiveAdmin = static function($user) {
            return is_array($user)
                && empty($user['is_blocked'])
                && !in_array(strtolower(trim((string)($user['status'] ?? ''))), ['blocked', 'suspended'], true)
                && strtolower(trim((string)($user['role'] ?? ''))) === 'admin';
        };

        foreach ($sessionCandidates as $candidate) {
            $sessionToken = trim((string)$candidate);
            if ($sessionToken === '') continue;

            if (function_exists('validate_session')) {
                $sessUser = validate_session($sessionToken);
                if ($isActiveAdmin($sessUser)) return $sessUser;
            }

            foreach ($users as $u) {
                if (!$isActiveAdmin($u)) continue;
                $admTok = trim((string)($u['admin_session_token'] ?? ''));
                $usrTok = trim((string)($u['session_token'] ?? ''));
                if (($admTok !== '' && hash_equals($admTok, $sessionToken)) || ($usrTok !== '' && hash_equals($usrTok, $sessionToken))) {
                    return $u;
                }
                if (!empty($u['session_tokens']) && is_array($u['session_tokens'])) {
                    foreach ($u['session_tokens'] as $tkItem) {
                        $tkVal = is_array($tkItem) ? trim((string)($tkItem['token'] ?? $tkItem['session_token'] ?? '')) : trim((string)$tkItem);
                        if ($tkVal !== '' && hash_equals($tkVal, $sessionToken)) return $u;
                    }
                }
            }
        }

        foreach ($apiKeyCandidates as $candidate) {
            $apiKey = trim((string)$candidate);
            if ($apiKey === '') continue;
            if (function_exists('validate_api_key')) {
                $user = validate_api_key($apiKey);
                if ($isActiveAdmin($user)) return $user;
            }

            foreach ($users as $u) {
                if (!$isActiveAdmin($u)) continue;
                $uKey = trim((string)($u['api_key'] ?? ''));
                if ($uKey !== '' && hash_equals($uKey, $apiKey)) return $u;
            }
        }

        return null;
    }
}

// ========================================================================
// 6. ENGINE HIT ULANG (RETRY UPSTREAM EXECUTOR: API 1, 2, 3 & 4)
// ========================================================================
if (!function_exists('emergency_resolve_retry_upstream')) {
    function emergency_resolve_retry_upstream($item) {
        $server = trim((string)($item['upstream_final_server'] ?? ''));
        if ($server === '') $server = trim((string)($item['server_code'] ?? $item['server'] ?? 'api1'));
        $sku = trim((string)($item['upstream_final_sku'] ?? ''));
        if ($sku === '') $sku = trim((string)($item['kode_produk'] ?? ''));
        return [
            'server' => strtolower($server),
            'sku'    => strtoupper($sku),
            'refid'  => trim((string)($item['upstream_refid'] ?? '')),
        ];
    }
}

if (!function_exists('emergency_execute_upstream_retry')) {
    function emergency_execute_upstream_retry($item, $adminUsername = 'admin') {
        $refidH2H   = $item['ref_id'] ?? ($item['refid_h2h'] ?? '');
        $upstream   = emergency_resolve_retry_upstream($item);
        $serverCode = $upstream['server'];
        $kodeProduk = $upstream['sku'];
        // UNIVERSAL ROUTING: retry darurat harus menuju supplier FINAL hasil routing,
        // bukan server asal checkout (mis. checkout API 4 di-route ke API 3).
        if ($upstream['refid'] !== '') {
            $item['refid_pusat'] = $upstream['refid'];
        }
        $userId     = $item['user_id'] ?? '';
        $target     = trim((string)($item['target'] ?? ''));
        $hargaFinal = (int)($item['harga'] ?? 0);
        $wallet     = strtolower(trim((string)($item['wallet_used'] ?? ($item['wallet'] ?? 'akrab'))));

        $hostConfig = get_host_api_config();

        // Skenario 1: Server 1 (AkrabStable / KHFY)
        if (strpos($serverCode, 'api1') !== false) {
            $api1Cfg = $hostConfig['api1'] ?? [];
            $kodereseller = $api1Cfg['kodereseller'] ?? '';
            $pin          = $api1Cfg['pin'] ?? '';
            $password     = $api1Cfg['password'] ?? '';
            $baseUrlNew   = $api1Cfg['baseUrlNew'] ?? 'http://213.163.206.110:3333/api';

            $upstreamSku = $kodeProduk;
            if (function_exists('find_virtual_product_api1')) {
                $vItem = find_virtual_product_api1($kodeProduk);
                if ($vItem) {
                    $upstreamSku = strtoupper(trim((string)($vItem['kode_produk_tujuan'] ?? $vItem['target_kode'] ?? $kodeProduk)));
                }
            }

            $prefixTujuan = substr($target, 0, 4);
            $random7Digit = str_pad(mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
            $refidPusat   = "KF-{$prefixTujuan}-{$random7Digit}";

            $payload = [
                "req"          => "topup",
                "kodereseller" => $kodereseller,
                "produk"       => $upstreamSku,
                "msisdn"       => $target,
                "reffid"       => $refidPusat,
                "time"         => date('His'),
                "pin"          => $pin,
                "password"     => $password
            ];

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $baseUrlNew,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_TIMEOUT        => 35
            ]);
            $rawRes  = curl_exec($ch);
            curl_close($ch);
            $resJson = json_decode($rawRes, true);

            $rawMsgText  = is_array($resJson) ? ($resJson['body_respon'] ?? $resJson['message'] ?? $resJson['msg'] ?? '') : (string)$rawRes;
            $statusPusat = detect_trx_status($resJson, $rawMsgText);
            $cleanMsg    = clean_api_message($rawMsgText ?: 'Order diterima');
            $sn          = clean_api_message($resJson['sn'] ?? $resJson['serial_number'] ?? '-');

            return [
                'status_pusat' => $statusPusat,
                'refid_pusat'  => $refidPusat,
                'clean_msg'    => $cleanMsg,
                'sn'           => $sn,
                'raw'          => $rawRes,
                'json'         => $resJson
            ];
        }

        // Skenario 2: Server 2 (Akrab V2 / KaJe Store)
        if (strpos($serverCode, 'api2') !== false || strpos($serverCode, 'kaje') !== false) {
            $api2Cfg  = $hostConfig['api2'] ?? [];
            $apiKey   = trim($api2Cfg['apiKey'] ?? $api2Cfg['api_key'] ?? '');
            $baseUrl  = rtrim($api2Cfg['baseUrl'] ?? 'https://end.kaje-store.com', '/');

            $cleanTargetDigits = preg_replace('/\D/', '', $target);
            $suffix5Digit      = strlen($cleanTargetDigits) >= 5 ? substr($cleanTargetDigits, -5) : str_pad($cleanTargetDigits, 5, '0', STR_PAD_LEFT);
            $random7Digit      = str_pad(mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
            $refidPusat        = "KJ-{$suffix5Digit}-{$random7Digit}";

            $orderPayload = [
                'destination' => $target,
                'ref_id'      => $refidPusat,
                'code'        => $kodeProduk
            ];

            $ch = curl_init("{$baseUrl}/api/service/transaction/order");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($orderPayload),
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'accept: application/json',
                    'x-api-key: ' . $apiKey
                ],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_TIMEOUT        => 35
            ]);
            $rawRes  = curl_exec($ch);
            curl_close($ch);
            $resJson = json_decode($rawRes, true);

            $orderData   = $resJson['data'] ?? [];
            $rawMsgText  = (string)($orderData['message'] ?? ($resJson['message'] ?? $rawRes));
            $statusPusat = detect_trx_status($orderData, $rawMsgText);
            if ($resJson && isset($resJson['success']) && $resJson['success'] === false) {
                $statusPusat = 'GAGAL';
            }

            $cleanMsg = clean_api_message($rawMsgText ?: 'Order diproses');
            $sn       = clean_api_message($orderData['serial_number'] ?? '-');

            return [
                'status_pusat' => $statusPusat,
                'refid_pusat'  => $refidPusat,
                'clean_msg'    => $cleanMsg,
                'sn'           => $sn,
                'raw'          => $rawRes,
                'json'         => $resJson
            ];
        }

        // Skenario 3: Server 3 (ICS Store)
        if (strpos($serverCode, 'api3') !== false || strpos($serverCode, 'ics') !== false) {
            $api3Cfg   = $hostConfig['api3'] ?? [];
            $secretKey = trim((string)($api3Cfg['secret_key'] ?? ($api3Cfg['apiKey'] ?? '')));
            $baseUrl   = rtrim((string)($api3Cfg['baseUrl'] ?? 'https://api.ics-store.my.id/api/reseller'), '/');

            $refidPusat = generate_ics_refid();

            $orderPayload = [
                'product_code'  => $kodeProduk,
                'dest_number'   => $target,
                'ref_id_custom' => $refidPusat
            ];

            $ch = curl_init("{$baseUrl}/trx");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($orderPayload),
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . $secretKey,
                    'Content-Type: application/json',
                    'Accept: application/json'
                ],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_TIMEOUT        => 35
            ]);
            $rawRes  = curl_exec($ch);
            curl_close($ch);
            $resJson = json_decode((string)$rawRes, true);

            $orderData   = $resJson['data'] ?? [];
            $rawMsgText  = (string)($orderData['message'] ?? ($resJson['message'] ?? (string)$rawRes));
            $upstreamSt  = strtolower(trim((string)($orderData['status'] ?? 'pending')));

            if ($resJson && isset($resJson['success']) && $resJson['success'] === false) {
                $statusPusat = 'GAGAL';
            } elseif ($upstreamSt === 'success') {
                $statusPusat = 'BERHASIL';
            } elseif ($upstreamSt === 'failed') {
                $statusPusat = 'GAGAL';
            } else {
                $statusPusat = detect_trx_status($resJson, $rawMsgText);
            }

            $cleanMsg = clean_api_message($rawMsgText ?: 'Order diproses');
            $sn       = clean_api_message($orderData['sn'] ?? ($orderData['note'] ?? '-'));

            return [
                'status_pusat' => $statusPusat,
                'refid_pusat'  => $refidPusat,
                'clean_msg'    => $cleanMsg,
                'sn'           => $sn,
                'raw'          => (string)$rawRes,
                'json'         => $resJson
            ];
        }

        // Skenario 4: Server 4 (AkrabOke / PPOB)
        if (strpos($serverCode, 'api4') !== false || strpos($serverCode, 'ppob') !== false) {
            $refidPusat = 'OK-' . date('YmdHis') . rand(100, 999);
            $gwRes = call_okeconnect_api([
                'type'    => 'order',
                'product' => $kodeProduk,
                'dest'    => $target,
                'refID'   => $refidPusat
            ]);

            $rawText     = $gwRes['raw_response'] ?? (is_string($gwRes) ? $gwRes : json_encode($gwRes));
            $statusPusat = detect_trx_status($gwRes, $rawText);
            $cleanMsg    = clean_api_message($rawText);
            $sn          = extract_sn_from_message($rawText);

            return [
                'status_pusat' => $statusPusat,
                'refid_pusat'  => $refidPusat,
                'clean_msg'    => $cleanMsg,
                'sn'           => $sn,
                'raw'          => $rawText,
                'json'         => $gwRes
            ];
        }

        return [
            'status_pusat' => 'GAGAL',
            'refid_pusat'  => '',
            'clean_msg'    => 'Server code tidak dikenali',
            'sn'           => '-',
            'raw'          => '',
            'json'         => []
        ];
    }
}

// ========================================================================
// 7. ROUTER AKSI API DARURAT
// ========================================================================
$scriptName = basename($_SERVER['SCRIPT_FILENAME'] ?? '');
$isDirectHit = ($scriptName === 'emergency_api.php') || (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__));

if ($isDirectHit) {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY, X-Client-Secure, X-Session-Token');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }

    $rawBody = file_get_contents('php://input');
    $input   = json_decode($rawBody, true);
    if (!is_array($input)) $input = $_POST;
    $input   = array_merge($_GET, $input);

    if (function_exists('dt17_unwrap_input')) {
        dt17_unwrap_input($input);
        $input = array_merge($_GET, is_array($input) ? $input : []);
    }

    $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
    $action  = strtolower(trim((string)($input['action'] ?? $_GET['action'] ?? 'get_status')));

    switch ($action) {

        case 'get_status':
            $cfg = get_emergency_config();
            $queue = load_emergency_queue();
            reconcile_emergency_queue_with_trx($queue);
            $pendingCount = 0;
            foreach ($queue as $item) {
                if (strtoupper($item['status'] ?? 'PENDING') === 'PENDING') {
                    $pendingCount++;
                }
            }

            echo json_encode([
                'status'        => true,
                'enabled'       => !empty($cfg['enabled']),
                'message'       => $cfg['message'] ?? 'Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.',
                'pending_count' => $pendingCount,
                'total_queue'   => count($queue),
                'updated_at'    => $cfg['updated_at'] ?? '-',
                'updated_by'    => $cfg['updated_by'] ?? '-'
            ]);
            exit;

        case 'toggle_status':
            $admin = emergency_auth_admin($headers, $input);
            if (!$admin) {
                http_response_code(403);
                echo json_encode(['status' => false, 'message' => 'Akses ditolak: Khusus Super Admin!']);
                exit;
            }

            $cfg = get_emergency_config();
            $newState = isset($input['enabled']) ? (bool)$input['enabled'] : !$cfg['enabled'];
            $customMsg = trim((string)($input['message'] ?? ''));

            $cfg['enabled'] = $newState;
            if (!empty($customMsg)) {
                $cfg['message'] = $customMsg;
            }
            $cfg['updated_at'] = date('Y-m-d H:i:s');
            $cfg['updated_by'] = $admin['username'] ?? 'admin';

            save_emergency_config($cfg);

            echo json_encode([
                'status'  => true,
                'message' => $newState ? 'Sistem Darurat Saldo Pusat Kosong BERHASIL DIAKTIFKAN (ON)!' : 'Sistem Darurat Saldo Pusat Kosong TELAH DINONAKTIFKAN (OFF).',
                'enabled' => $newState,
                'data'    => $cfg
            ]);
            exit;

        case 'list_queue':
            $admin = emergency_auth_admin($headers, $input);
            if (!$admin) {
                http_response_code(403);
                echo json_encode(['status' => false, 'message' => 'Akses ditolak: Khusus Super Admin!']);
                exit;
            }

            $queue = load_emergency_queue();
            reconcile_emergency_queue_with_trx($queue);

            usort($queue, function($a, $b) {
                $stA = strtoupper($a['status'] ?? 'PENDING') === 'PENDING' ? 0 : 1;
                $stB = strtoupper($b['status'] ?? 'PENDING') === 'PENDING' ? 0 : 1;
                if ($stA !== $stB) return $stA - $stB;
                return ((int)($a['created_time'] ?? 0)) - ((int)($b['created_time'] ?? 0));
            });

            $filterStatus = strtoupper(trim((string)($input['status'] ?? 'ALL')));
            $filtered = [];
            $no = 1;
            foreach ($queue as $item) {
                $st = strtoupper($item['status'] ?? 'PENDING');
                if ($filterStatus !== 'ALL' && $st !== $filterStatus) {
                    continue;
                }
                $item['queue_no'] = $no++;
                $filtered[] = $item;
            }

            $cfg = get_emergency_config();

            echo json_encode([
                'status'       => true,
                'emergency_on' => !empty($cfg['enabled']),
                'total'        => count($filtered),
                'server_wib'   => date('Y-m-d H:i:s'),
                'data'         => $filtered
            ]);
            exit;

        case 'retry':
        case 'action_retry':
            $admin = emergency_auth_admin($headers, $input);
            if (!$admin) {
                http_response_code(403);
                echo json_encode(['status' => false, 'message' => 'Akses ditolak: Khusus Super Admin!']);
                exit;
            }

            $refid = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
            if (empty($refid)) {
                echo json_encode(['status' => false, 'message' => 'RefID transaksi wajib diisi!']);
                exit;
            }

            $retryLock = acquire_idempotency_lock('emg_retry', $refid);
            if (!$retryLock) {
                http_response_code(409);
                echo json_encode(['status' => false, 'message' => 'Transaksi ini sedang dalam proses Hit Ulang, mohon tunggu sebentar!']);
                exit;
            }

            $queue = load_emergency_queue();
            reconcile_emergency_queue_with_trx($queue);
            $targetItem = null;
            foreach ($queue as $item) {
                if (($item['ref_id'] ?? '') === $refid || ($item['refid_h2h'] ?? '') === $refid) {
                    $targetItem = $item;
                    break;
                }
            }

            if (!$targetItem) {
                release_idempotency_lock($retryLock);
                echo json_encode(['status' => false, 'message' => "Antrean darurat [{$refid}] tidak ditemukan!"]);
                exit;
            }

            if (strtoupper($targetItem['status'] ?? '') === 'BERHASIL') {
                release_idempotency_lock($retryLock);
                echo json_encode([
                    'status'     => true,
                    'trx_status' => 'BERHASIL',
                    'message'    => 'Pesanan ini sudah berhasil diproses sebelumnya (tersinkron dari riwayat transaksi)!',
                    'sn'         => $targetItem['sn'] ?? '-',
                    'data'       => $targetItem
                ]);
                exit;
            }

            $execResult  = emergency_execute_upstream_retry($targetItem, $admin['username'] ?? 'admin');
            $statusPusat = $execResult['status_pusat'] ?? 'GAGAL';
            $snPusat     = $execResult['sn'] ?? '-';
            $msgPusat    = $execResult['clean_msg'] ?? '';
            $refidPusat  = $execResult['refid_pusat'] ?? ($targetItem['refid_pusat'] ?? '');

            $userId     = $targetItem['user_id'] ?? '';
            $hargaFinal = (int)($targetItem['harga'] ?? 0);
            $wallet     = strtolower(trim((string)($targetItem['wallet_used'] ?? ($targetItem['wallet'] ?? 'akrab'))));

            $isOutOfBalance = is_upstream_out_of_balance($execResult['raw'] ?? '', $execResult['json'] ?? []);

            if ($statusPusat === 'BERHASIL') {
                $finalSn = ($snPusat !== '-' && !empty($snPusat)) ? $snPusat : ('SN-RETRY-' . date('YmdHis'));
                $finalMsg = !empty($msgPusat) ? $msgPusat : 'Pesanan sukses diproses setelah Hit Ulang ke server pusat';

                $updateData = [
                    'status'        => 'BERHASIL',
                    'sn'            => $finalSn,
                    'message'       => $finalMsg,
                    'refid_pusat'   => $refidPusat,
                    'processed_at'  => date('Y-m-d H:i:s'),
                    'processed_by'  => $admin['username'] ?? 'admin',
                    'retry_count'   => ((int)($targetItem['retry_count'] ?? 0)) + 1
                ];
                update_emergency_queue_record($refid, $updateData);

                $userTrx = find_transaction_by_any_refid($userId, $refid);
                if ($userTrx) {
                    $userTrx['status']          = 'BERHASIL';
                    $userTrx['sn']              = $finalSn;
                    $userTrx['message']         = $finalMsg;
                    $userTrx['refid_pusat']     = $refidPusat;
                    $userTrx['status_override'] = true;
                    $userTrx['updated_at']      = date('Y-m-d H:i:s');
                    save_user_transaction($userId, $userTrx);

                    $userDir = resolve_user_dir_by_id($userId);
                    $uData   = $userDir ? read_user_from_dir($userDir) : null;
                    if ($uData && !empty($uData['callback_url'])) {
                        dispatch_reseller_callback($uData, $userTrx);
                    }
                }

                update_telegram_emergency_notif(
                    $targetItem,
                    '✅ <b>HIT ULANG DARURAT BERHASIL (WEB PANEL)</b>',
                    "🏷️ <b>SN:</b> <code>" . htmlspecialchars($finalSn, ENT_QUOTES, 'UTF-8') . "</code>\n👮 <b>Admin:</b> " . htmlspecialchars($admin['username'] ?? 'admin', ENT_QUOTES, 'UTF-8') . "\n"
                );

                release_idempotency_lock($retryLock);

                echo json_encode([
                    'status'     => true,
                    'trx_status' => 'BERHASIL',
                    'message'    => "Hit Ulang BERHASIL! SN Resmi: {$finalSn}. Saldo mitra tetap aman terpotong sesuai pesanan.",
                    'sn'         => $finalSn,
                    'data'       => array_merge($targetItem, $updateData)
                ]);
                exit;
            }

            if ($isOutOfBalance) {
                $updateData = [
                    'status'       => 'PENDING',
                    'message'      => 'Hit ulang: Saldo pusat masih belum mencukupi (' . date('H:i:s') . ')',
                    'raw_upstream' => $execResult['raw'] ?? '',
                    'retry_count'  => ((int)($targetItem['retry_count'] ?? 0)) + 1
                ];
                update_emergency_queue_record($refid, $updateData);
                release_idempotency_lock($retryLock);

                echo json_encode([
                    'status'     => false,
                    'trx_status' => 'PENDING',
                    'message'    => 'Hit Ulang selesai: Saldo server pusat supplier masih kosong/belum diisi. Pesanan tetap ditahan di status PENDING antrean darurat.',
                    'raw'        => $execResult['raw'] ?? ''
                ]);
                exit;
            }

            if (empty($targetItem['is_refunded'])) {
                if ($hargaFinal > 0 && !empty($userId)) {
                    ledger_refund($userId, $hargaFinal, [
                        'refid'       => $refid,
                        'refid_pusat' => $refidPusat,
                        'wallet'      => $wallet,
                        'kode_produk' => $targetItem['kode_produk'] ?? '',
                        'target'      => $targetItem['target'] ?? '',
                        'server'      => $targetItem['server_code'] ?? 'api1',
                        'status'      => 'GAGAL',
                        'keterangan'  => 'Refund Hit Ulang Gagal ' . ($targetItem['kode_produk'] ?? ''),
                        'catatan'     => "Hit Ulang ditolak server pusat: {$msgPusat}",
                        'admin'       => $admin['username'] ?? 'admin'
                    ]);
                }
            }

            $finalMsg = !empty($msgPusat) ? $msgPusat : 'Hit Ulang ditolak oleh server pusat';
            $updateData = [
                'status'       => 'GAGAL',
                'sn'           => 'Gagal (Saldo Dikembalikan)',
                'message'      => $finalMsg,
                'is_refunded'  => true,
                'processed_at' => date('Y-m-d H:i:s'),
                'processed_by' => $admin['username'] ?? 'admin',
                'retry_count'  => ((int)($targetItem['retry_count'] ?? 0)) + 1
            ];
            update_emergency_queue_record($refid, $updateData);

            $userTrx = find_transaction_by_any_refid($userId, $refid);
            if ($userTrx) {
                $userTrx['status']          = 'GAGAL';
                $userTrx['sn']              = 'Gagal (Saldo Dikembalikan)';
                $userTrx['message']         = $finalMsg;
                $userTrx['is_refunded']     = true;
                $userTrx['status_override'] = true;
                $userTrx['updated_at']      = date('Y-m-d H:i:s');
                save_user_transaction($userId, $userTrx);

                $userDir = resolve_user_dir_by_id($userId);
                $uData   = $userDir ? read_user_from_dir($userDir) : null;
                if ($uData && !empty($uData['callback_url'])) {
                    dispatch_reseller_callback($uData, $userTrx);
                }
            }

            update_telegram_emergency_notif(
                $targetItem,
                '❌ <b>HIT ULANG GAGAL & SALDO DIREFUND</b>',
                "💰 <b>Refund:</b> Rp " . number_format($hargaFinal, 0, ',', '.') . " (" . strtoupper($wallet) . ")\n📝 <b>Pesan:</b> " . htmlspecialchars($finalMsg, ENT_QUOTES, 'UTF-8') . "\n"
            );

            release_idempotency_lock($retryLock);

            echo json_encode([
                'status'     => false,
                'trx_status' => 'GAGAL',
                'message'    => "Hit Ulang GAGAL: {$finalMsg}. Saldo mitra sebesar Rp " . number_format($hargaFinal, 0, ',', '.') . " telah otomatis dikembalikan ke dompet {$wallet}.",
                'refunded'   => $hargaFinal,
                'data'       => array_merge($targetItem, $updateData)
            ]);
            exit;

        case 'action_update':
            $admin = emergency_auth_admin($headers, $input);
            if (!$admin) {
                http_response_code(403);
                echo json_encode(['status' => false, 'message' => 'Akses ditolak: Khusus Super Admin!']);
                exit;
            }

            $refid     = trim((string)($input['ref_id'] ?? $input['refid'] ?? ''));
            $newStatus = strtoupper(trim((string)($input['status'] ?? '')));
            $snInput   = trim((string)($input['sn'] ?? ''));
            $noteInput = trim((string)($input['note'] ?? $input['message'] ?? ''));

            if (empty($refid) || !in_array($newStatus, ['BERHASIL', 'GAGAL'], true)) {
                echo json_encode(['status' => false, 'message' => 'RefID dan Status baru (BERHASIL / GAGAL) wajib diisi valid!']);
                exit;
            }

            $queue = load_emergency_queue();
            $targetItem = null;
            foreach ($queue as $item) {
                if (($item['ref_id'] ?? '') === $refid || ($item['refid_h2h'] ?? '') === $refid) {
                    $targetItem = $item;
                    break;
                }
            }

            if (!$targetItem) {
                echo json_encode(['status' => false, 'message' => "Transaksi antrean darurat [{$refid}] tidak ditemukan!"]);
                exit;
            }

            $userId = $targetItem['user_id'] ?? '';
            $harga  = (int)($targetItem['harga'] ?? 0);
            $wallet = strtolower(trim((string)($targetItem['wallet_used'] ?? ($targetItem['wallet'] ?? 'akrab'))));

            if ($newStatus === 'BERHASIL') {
                $finalSn  = !empty($snInput) ? clean_api_message($snInput) : ('SN-MANUAL-' . date('YmdHis'));
                $finalMsg = !empty($noteInput) ? clean_api_message($noteInput) : 'Transaksi sukses diproses oleh Admin';

                $updateData = [
                    'status'       => 'BERHASIL',
                    'sn'           => $finalSn,
                    'message'      => $finalMsg,
                    'processed_at' => date('Y-m-d H:i:s'),
                    'processed_by' => $admin['username'] ?? 'admin'
                ];
                update_emergency_queue_record($refid, $updateData);

                $userTrx = find_transaction_by_any_refid($userId, $refid);
                if ($userTrx) {
                    $userTrx['status']          = 'BERHASIL';
                    $userTrx['sn']              = $finalSn;
                    $userTrx['message']         = $finalMsg;
                    $userTrx['status_override'] = true;
                    $userTrx['updated_at']      = date('Y-m-d H:i:s');
                    save_user_transaction($userId, $userTrx);

                    $userDir = resolve_user_dir_by_id($userId);
                    $uData   = $userDir ? read_user_from_dir($userDir) : null;
                    if ($uData && !empty($uData['callback_url'])) {
                        dispatch_reseller_callback($uData, $userTrx);
                    }
                }

                update_telegram_emergency_notif(
                    $targetItem,
                    '✅ <b>ANTREAN DARURAT SET BERHASIL (WEB PANEL)</b>',
                    "🏷️ <b>SN:</b> <code>" . htmlspecialchars($finalSn, ENT_QUOTES, 'UTF-8') . "</code>\n👮 <b>Admin:</b> " . htmlspecialchars($admin['username'] ?? 'admin', ENT_QUOTES, 'UTF-8') . "\n"
                );

                echo json_encode([
                    'status'     => true,
                    'trx_status' => 'BERHASIL',
                    'message'    => "Transaksi antrean darurat [$refid] berhasil diubah menjadi BERHASIL!",
                    'sn'         => $finalSn,
                    'data'       => array_merge($targetItem, $updateData)
                ]);
                exit;

            } elseif ($newStatus === 'GAGAL') {
                if (!empty($targetItem['is_refunded'])) {
                    echo json_encode(['status' => false, 'message' => 'Transaksi ini sudah pernah dibatalkan dan direfund sebelumnya!']);
                    exit;
                }

                $finalMsg = !empty($noteInput) ? clean_api_message($noteInput) : 'Pesanan dibatalkan oleh Admin (Stok Pusat Kosong)';
                $finalSn  = 'Gagal (Saldo Dikembalikan)';

                if ($harga > 0 && !empty($userId)) {
                    ledger_refund($userId, $harga, [
                        'refid'       => $refid,
                        'refid_pusat' => $targetItem['refid_pusat'] ?? '',
                        'wallet'      => $wallet,
                        'kode_produk' => $targetItem['kode_produk'] ?? '',
                        'target'      => $targetItem['target'] ?? '',
                        'server'      => $targetItem['server_code'] ?? 'api1',
                        'status'      => 'GAGAL',
                        'keterangan'  => 'Refund Pembatalan Antrean Darurat ' . ($targetItem['kode_produk'] ?? ''),
                        'catatan'     => "Dibatalkan manual oleh Admin @{$admin['username']}: {$finalMsg}",
                        'admin'       => $admin['username'] ?? 'admin'
                    ]);
                }

                $updateData = [
                    'status'       => 'GAGAL',
                    'sn'           => $finalSn,
                    'message'      => $finalMsg,
                    'is_refunded'  => true,
                    'processed_at' => date('Y-m-d H:i:s'),
                    'processed_by' => $admin['username'] ?? 'admin'
                ];
                update_emergency_queue_record($refid, $updateData);

                $userTrx = find_transaction_by_any_refid($userId, $refid);
                if ($userTrx) {
                    $userTrx['status']          = 'GAGAL';
                    $userTrx['sn']              = $finalSn;
                    $userTrx['message']         = $finalMsg;
                    $userTrx['is_refunded']     = true;
                    $userTrx['status_override'] = true;
                    $userTrx['updated_at']      = date('Y-m-d H:i:s');
                    save_user_transaction($userId, $userTrx);

                    $userDir = resolve_user_dir_by_id($userId);
                    $uData   = $userDir ? read_user_from_dir($userDir) : null;
                    if ($uData && !empty($uData['callback_url'])) {
                        dispatch_reseller_callback($uData, $userTrx);
                    }
                }

                update_telegram_emergency_notif(
                    $targetItem,
                    '❌ <b>ANTREAN DARURAT DIBATALKAN & REFUND (WEB PANEL)</b>',
                    "💰 <b>Refund:</b> Rp " . number_format($harga, 0, ',', '.') . " (" . strtoupper($wallet) . ")\n📝 <b>Alasan:</b> " . htmlspecialchars($finalMsg, ENT_QUOTES, 'UTF-8') . "\n"
                );

                echo json_encode([
                    'status'     => true,
                    'trx_status' => 'GAGAL',
                    'message'    => "Transaksi antrean darurat [$refid] berhasil dibatalkan dan saldo Rp " . number_format($harga, 0, ',', '.') . " telah dikembalikan ke mitra!",
                    'refunded'   => $harga,
                    'data'       => array_merge($targetItem, $updateData)
                ]);
                exit;
            }
            break;

        default:
            echo json_encode(['status' => false, 'message' => "Action '$action' tidak dikenal pada Emergency API"]);
            exit;
    }
}