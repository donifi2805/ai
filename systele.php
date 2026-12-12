<?php
// public_html/systele.php - Interactive Super Admin Telegram Command Center
// Fitur: Security by Admin User ID, Persistent Blue Reply Keyboard, Auto-Clear Menu Chat, Protected Real-Time Notifications (+ Delete Button),
// Verifikasi Akun, Topup Saldo, Bayar Langsung (DIRECT_PAY), Kasir QRIS Toko, Tambah Saldo User, Antrean Darurat, Antrean PO XLA
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

$helperPaths = [
    __DIR__ . '/api/sysdatabase/auth_helper.php',
    __DIR__ . '/sysdatabase/auth_helper.php',
    __DIR__ . '/auth_helper.php',
    __DIR__ . '/api/emergency_api.php'
];
foreach ($helperPaths as $hp) {
    if (file_exists($hp)) {
        require_once $hp;
    }
}

// ========================================================================
// 1. STORAGE, LOGGING & CONFIG HELPERS
// ========================================================================
function st_private_dir() {
    $dirs = [
        __DIR__ . '/data_private',
        __DIR__ . '/h2h/data_private',
        dirname(__DIR__) . '/data_private'
    ];
    foreach ($dirs as $d) {
        if (is_dir($d)) return $d;
    }
    @mkdir(__DIR__ . '/data_private', 0755, true);
    return __DIR__ . '/data_private';
}

$privateDir = st_private_dir();
$logFile    = $privateDir . '/telegram_debug.log';

function st_log($event, $data = null) {
    global $logFile;
    $time = date('Y-m-d H:i:s');
    $ip   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $msg  = "[{$time}] [IP: {$ip}] {$event}";
    if ($data !== null) {
        $msg .= "\nDATA: " . (is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_SLASHES));
    }
    $msg .= "\n------------------------------------------------------------\n";
    @file_put_contents($logFile, $msg, FILE_APPEND | LOCK_EX);
}

function st_esc($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function st_rp($n) {
    return 'Rp ' . number_format((int)$n, 0, ',', '.');
}

function st_get_tele_config() {
    global $privateDir;
    $cfgFile = $privateDir . '/system_config.json';
    $cfg     = file_exists($cfgFile) ? (json_decode(@file_get_contents($cfgFile), true) ?: []) : [];
    $tele    = $cfg['telegram_config'] ?? [];
    $rawIds  = trim((string)($tele['admin_user_ids'] ?? ''));
    $adminIds = array_values(array_unique(array_filter(array_map(function($v) {
        return preg_replace('/\D+/', '', trim((string)$v));
    }, explode(',', $rawIds)))));
    return [
        'bot_token'      => trim((string)($tele['bot_token'] ?? '')),
        'chat_id'        => trim((string)($tele['chat_id'] ?? '')),
        'topic_id'       => trim((string)($tele['topic_id'] ?? '')),
        'admin_user_ids' => $adminIds
    ];
}

function st_strip_button_styles($arr) {
    if (!is_array($arr)) return $arr;
    unset($arr['style']);
    foreach ($arr as $k => $v) {
        if (is_array($v)) $arr[$k] = st_strip_button_styles($v);
    }
    return $arr;
}

function st_call_telegram($method, $payload, $token) {
    if (empty($token)) return null;
    $url = "https://api.telegram.org/bot{$token}/{$method}";

    $exec = function($pl) use ($url) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($pl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 12
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        return json_decode((string)$res, true);
    };

    $json = $exec($payload);

    if ((!$json || empty($json['ok'])) && isset($payload['reply_markup'])) {
        $desc = strtolower((string)($json['description'] ?? ''));
        if (strpos($desc, 'style') !== false || strpos($desc, 'keyboard') !== false || strpos($desc, 'reply_markup') !== false) {
            $retryPl = $payload;
            $retryPl['reply_markup'] = st_strip_button_styles($retryPl['reply_markup']);
            $json = $exec($retryPl);
            $payload = $retryPl;
        }
    }

    if ((!$json || empty($json['ok'])) && ($payload['parse_mode'] ?? '') === 'HTML') {
        $desc = strtolower((string)($json['description'] ?? ''));
        if (strpos($desc, 'parse entities') !== false || strpos($desc, 'can\'t find end') !== false) {
            $retryPl = $payload;
            unset($retryPl['parse_mode']);
            if (isset($retryPl['text'])) {
                $retryPl['text'] = strip_tags($retryPl['text']);
            }
            $json = $exec($retryPl);
        }
    }

    return $json;
}

function st_is_admin_user($fromId, $chatId, $teleCfg) {
    $uidStr = preg_replace('/\D+/', '', (string)$fromId);
    if (!empty($teleCfg['admin_user_ids'])) {
        return ($uidStr !== '' && in_array($uidStr, $teleCfg['admin_user_ids'], true));
    }
    if (!empty($teleCfg['chat_id'])) {
        $cleanTarget = ltrim(trim((string)$teleCfg['chat_id']), '-100');
        $cleanIn     = ltrim(trim((string)$chatId), '-100');
        return ($cleanTarget !== '' && $cleanIn !== '' && $cleanTarget === $cleanIn);
    }
    return false;
}

function st_is_web_admin($sessionToken) {
    if (empty($sessionToken)) return false;
    if (function_exists('check_admin_access')) return check_admin_access($sessionToken);
    if (function_exists('get_users_data')) {
        foreach (get_users_data() as $u) {
            $adm = $u['admin_session_token'] ?? '';
            $usr = $u['session_token'] ?? '';
            if ((($adm && $adm === $sessionToken) || ($usr && $usr === $sessionToken)) && ($u['role'] ?? '') === 'admin') {
                return true;
            }
        }
    }
    return false;
}

// ========================================================================
// 2. STATE MANAGER & AUTO-CLEAR PANEL CHAT (NOTIFIKASI REAL-TIME AMAN!)
// ========================================================================
function st_state_file() {
    global $privateDir;
    return $privateDir . '/tele_admin_state.json';
}

function st_load_all_states() {
    $f = st_state_file();
    if (!file_exists($f)) return [];
    $d = json_decode(@file_get_contents($f), true);
    return is_array($d) ? $d : [];
}

function st_save_all_states($states) {
    $f = st_state_file();
    $fp = @fopen($f, 'c+');
    if ($fp && @flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($states, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    if ($fp) @fclose($fp);
}

function st_scope_key($chatId, $threadId = 0) {
    return (string)$chatId . '_' . ((int)$threadId);
}

function st_get_scope($chatId, $threadId = 0) {
    $all = st_load_all_states();
    $k   = st_scope_key($chatId, $threadId);
    $def = [
        'panel_msg_ids' => [],
        'input_mode'    => null,
        'add_saldo'     => ['amount' => 0, 'search' => ''],
        'menu_msg_id'   => null
    ];
    $s = isset($all[$k]) && is_array($all[$k]) ? array_merge($def, $all[$k]) : $def;
    if (!empty($s['input_mode']['created_at']) && (time() - (int)$s['input_mode']['created_at'] > 600)) {
        $s['input_mode'] = null;
    }
    return $s;
}

function st_save_scope($chatId, $threadId, $scopeData) {
    $all = st_load_all_states();
    $k   = st_scope_key($chatId, $threadId);
    $all[$k] = $scopeData;
    st_save_all_states($all);
}

function st_track_panel_msg($chatId, $threadId, $msgId, $isMainMenu = false) {
    $id = (int)$msgId;
    if ($id <= 0) return;
    $s = st_get_scope($chatId, $threadId);
    if (!in_array($id, $s['panel_msg_ids'], true)) {
        $s['panel_msg_ids'][] = $id;
        if (count($s['panel_msg_ids']) > 80) {
            $s['panel_msg_ids'] = array_slice($s['panel_msg_ids'], -80);
        }
    }
    if ($isMainMenu) $s['menu_msg_id'] = $id;
    st_save_scope($chatId, $threadId, $s);
}

function st_clear_panel_chat($chatId, $threadId, $botToken, $extraMsgIds = []) {
    $s   = st_get_scope($chatId, $threadId);
    $ids = is_array($s['panel_msg_ids']) ? $s['panel_msg_ids'] : [];
    foreach ((array)$extraMsgIds as $eid) {
        $eid = (int)$eid;
        if ($eid > 0 && !in_array($eid, $ids, true)) $ids[] = $eid;
    }
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

    if (!empty($ids)) {
        $chunks = array_chunk($ids, 100);
        foreach ($chunks as $chunk) {
            $res = st_call_telegram('deleteMessages', [
                'chat_id'     => $chatId,
                'message_ids' => $chunk
            ], $botToken);
            if (!$res || empty($res['ok'])) {
                foreach ($chunk as $mid) {
                    st_call_telegram('deleteMessage', [
                        'chat_id'    => $chatId,
                        'message_id' => $mid
                    ], $botToken);
                }
            }
        }
    }

    $s['panel_msg_ids'] = [];
    $s['menu_msg_id']   = null;
    st_save_scope($chatId, $threadId, $s);
}

function st_set_input_mode($chatId, $threadId, $mode) {
    $s = st_get_scope($chatId, $threadId);
    if ($mode !== null) $mode['created_at'] = time();
    $s['input_mode'] = $mode;
    st_save_scope($chatId, $threadId, $s);
}

// ========================================================================
// 3. KEYBOARD BAWAH BIRU PERSISTEN & INLINE HELPERS
// ========================================================================
function st_blue_reply_keyboard() {
    return [
        'keyboard' => [
            [
                ['text' => '🔵 Verifikasi Akun', 'style' => 'primary'],
                ['text' => '🔵 Topup Saldo',     'style' => 'primary']
            ],
            [
                ['text' => '🔵 Kasir QRIS Toko',   'style' => 'primary'],
                ['text' => '🔵 Tambah Saldo User', 'style' => 'primary']
            ],
            [
                ['text' => '🔵 Antrean Darurat', 'style' => 'primary'],
                ['text' => '🔵 Antrean PO XLA',  'style' => 'primary']
            ],
            [
                ['text' => '🔵 Ringkasan & Refresh', 'style' => 'primary']
            ]
        ],
        'resize_keyboard' => true,
        'is_persistent'   => true
    ];
}

function st_notif_del_row() {
    return [['text' => '🗑️ Hapus Notifikasi', 'callback_data' => 'notif_del', 'style' => 'danger']];
}

function st_notif_del_markup() {
    return ['inline_keyboard' => [st_notif_del_row()]];
}

function st_send_panel_screen($chatId, $threadId, $botToken, $menuBannerTitle, $bodyText, $inlineKeyboard, $incomingMsgId = null) {
    st_clear_panel_chat($chatId, $threadId, $botToken, $incomingMsgId ? [$incomingMsgId] : []);

    $hdrPayload = [
        'chat_id'                  => $chatId,
        'parse_mode'               => 'HTML',
        'text'                     => "🎛️ <b>{$menuBannerTitle}</b>",
        'reply_markup'             => st_blue_reply_keyboard(),
        'disable_notification'     => true,
        'disable_web_page_preview' => true
    ];
    if ($threadId > 0) $hdrPayload['message_thread_id'] = (int)$threadId;
    $hdrRes = st_call_telegram('sendMessage', $hdrPayload, $botToken);
    if (!empty($hdrRes['result']['message_id'])) {
        st_track_panel_msg($chatId, $threadId, $hdrRes['result']['message_id'], false);
    }

    $bodyPayload = [
        'chat_id'                  => $chatId,
        'parse_mode'               => 'HTML',
        'text'                     => mb_substr($bodyText, 0, 4000, 'UTF-8'),
        'reply_markup'             => ['inline_keyboard' => $inlineKeyboard],
        'disable_notification'     => true,
        'disable_web_page_preview' => true
    ];
    if ($threadId > 0) $bodyPayload['message_thread_id'] = (int)$threadId;
    $bodyRes = st_call_telegram('sendMessage', $bodyPayload, $botToken);
    $mainId  = $bodyRes['result']['message_id'] ?? null;
    if ($mainId) {
        st_track_panel_msg($chatId, $threadId, $mainId, true);
    }
    return $mainId;
}

function st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $bodyText, $inlineKeyboard) {
    $safeText = mb_substr($bodyText, 0, 4000, 'UTF-8');
    if ($msgId) {
        $res = st_call_telegram('editMessageText', [
            'chat_id'                  => $chatId,
            'message_id'               => (int)$msgId,
            'parse_mode'               => 'HTML',
            'text'                     => $safeText,
            'reply_markup'             => ['inline_keyboard' => $inlineKeyboard],
            'disable_web_page_preview' => true
        ], $botToken);
        if ($res && (!empty($res['ok']) || stripos((string)($res['description'] ?? ''), 'message is not modified') !== false)) {
            return (int)$msgId;
        }
    }
    $pl = [
        'chat_id'                  => $chatId,
        'parse_mode'               => 'HTML',
        'text'                     => $safeText,
        'reply_markup'             => ['inline_keyboard' => $inlineKeyboard],
        'disable_notification'     => true,
        'disable_web_page_preview' => true
    ];
    if ($threadId > 0) $pl['message_thread_id'] = (int)$threadId;
    $sent = st_call_telegram('sendMessage', $pl, $botToken);
    $newId = $sent['result']['message_id'] ?? null;
    if ($newId) st_track_panel_msg($chatId, $threadId, $newId, true);
    return $newId;
}

// ========================================================================
// 4. DATA LOADERS (TOPUP, USER, EMERGENCY, PRE-ORDER BRIDGE)
// ========================================================================
function st_load_topups() {
    global $privateDir;
    $f = $privateDir . '/db_topup.json';
    if (!file_exists($f)) return [];
    $d = json_decode(@file_get_contents($f), true);
    return is_array($d) ? $d : [];
}

function st_save_topups($data) {
    global $privateDir;
    $f = $privateDir . '/db_topup.json';
    return @file_put_contents($f, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function st_is_qris_kasir_ticket($t) {
    $type = strtoupper(trim((string)($t['type'] ?? '')));
    $id   = strtoupper(trim((string)($t['id'] ?? '')));
    return ($type === 'ISI_UANG' || strpos($id, 'TP-QR-') === 0);
}

function st_get_internal_admin_cred() {
    if (!function_exists('get_users_data')) return ['token' => '', 'api_key' => '', 'username' => 'admin'];
    foreach (get_users_data() as $u) {
        if (($u['role'] ?? '') === 'admin') {
            $tok = trim((string)($u['admin_session_token'] ?? ''));
            if ($tok === '') $tok = trim((string)($u['session_token'] ?? ''));
            if ($tok === '' && function_exists('resolve_user_dir_by_id') && function_exists('write_user_to_dir')) {
                $dir = resolve_user_dir_by_id($u['id']);
                if ($dir) {
                    $tok = bin2hex(random_bytes(24));
                    $u['admin_session_token'] = $tok;
                    write_user_to_dir($dir, $u);
                }
            }
            return [
                'token'    => $tok,
                'api_key'  => trim((string)($u['api_key'] ?? '')),
                'username' => (string)($u['username'] ?? 'admin')
            ];
        }
    }
    return ['token' => '', 'api_key' => '', 'username' => 'admin'];
}

function st_call_preorder_api($action, $payload = [], $isGet = false) {
    $cred      = st_get_internal_admin_cred();
    $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host      = $_SERVER['HTTP_HOST'] ?? 'dompul.shop';
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/systele.php')), '/');
    $baseUrl   = $protocol . $host . ($scriptDir ? $scriptDir : '') . '/api/preorder.php';

    $payload['action']        = $action;
    $payload['session_token'] = $cred['token'];
    if (!empty($cred['api_key'])) $payload['api_key'] = $cred['api_key'];

    $ch = curl_init();
    if ($isGet) {
        $url = $baseUrl . '?' . http_build_query($payload);
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_HTTPHEADER     => [
                'X-SESSION-TOKEN: ' . $cred['token'],
                'X-API-KEY: ' . $cred['api_key']
            ]
        ]);
    } else {
        curl_setopt_array($ch, [
            CURLOPT_URL            => $baseUrl,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 35,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-SESSION-TOKEN: ' . $cred['token'],
                'X-API-KEY: ' . $cred['api_key']
            ]
        ]);
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) return ['status' => false, 'message' => 'Koneksi preorder.php gagal: ' . $err];
    $json = json_decode((string)$raw, true);
    return is_array($json) ? $json : ['status' => false, 'message' => 'Respon preorder.php tidak valid', 'raw' => substr((string)$raw, 0, 500)];
}

function st_hash12($s) {
    return substr(md5((string)$s), 0, 12);
}

// ========================================================================
// 5. CORE ACTION EXECUTORS (SHARED: NOTIF REAL-TIME & MENU INTERAKTIF)
// ========================================================================
function st_execute_topup_action($topupId, $actType, $chosenRole, $fromUser, $botToken, $fallbackChatId = '') {
    $topups    = st_load_topups();
    $targetKey = null;
    foreach ($topups as $k => $v) {
        $curId = trim((string)($v['id'] ?? $k));
        if ($curId === $topupId || strcasecmp($curId, $topupId) === 0) {
            $targetKey = $k;
            break;
        }
    }
    if ($targetKey === null) {
        return ['ok' => false, 'msg' => "Data tiket [{$topupId}] tidak ditemukan."];
    }

    $curStatus = strtoupper(trim((string)($topups[$targetKey]['status'] ?? '')));
    if ($curStatus !== 'PENDING') {
        return ['ok' => false, 'already' => true, 'status' => $curStatus, 'msg' => "Permintaan sudah diproses sebelumnya (Status: {$curStatus})."];
    }

    $tData         = $topups[$targetKey];
    $trxType       = strtoupper(trim((string)($tData['type'] ?? 'TOPUP')));
    $isIsiUang     = st_is_qris_kasir_ticket($tData);
    $userId        = $tData['user_id'] ?? $tData['username'];
    $creditSaldo   = (int)($tData['credit_amount'] ?? ($tData['amount'] ?? ($tData['unique_amount'] ?? 0)));
    $transferTotal = (int)($tData['unique_amount'] ?? $creditSaldo);
    $adminFee      = (int)($tData['admin_fee'] ?? 0);
    $metode        = strtoupper((string)($tData['method_title'] ?? $tData['method'] ?? 'TRANSFER'));
    $targetWallet  = $tData['wallet'] ?? ($isIsiUang ? 'ppob' : 'akrab');
    $walletLabel   = $tData['wallet_label'] ?? ($targetWallet === 'api2' ? 'Saldo API 2 (Akrab V2)' : ($targetWallet === 'ppob' ? 'Saldo PPOB (API 4)' : 'Saldo XL Akrab (API 1)'));
    $waktu         = date('d M Y H:i:s');
    $uSafe         = st_esc($tData['username'] ?? '-');
    $idSafe        = st_esc($topupId);
    $admSafe       = st_esc($fromUser);

    if ($actType === 'accept') {
        // KHUSUS BAYAR LANGSUNG (DIRECT_PAY): delegasikan ke topup_api.php agar eksekusi produk & status SN atomik
        if ($trxType === 'DIRECT_PAY') {
            $cred      = st_get_internal_admin_cred();
            $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
            $host      = $_SERVER['HTTP_HOST'] ?? 'dompul.shop';
            $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/systele.php')), '/');
            $tpUrl     = $protocol . $host . ($scriptDir ? $scriptDir : '') . '/api/sysdatabase/topup_api.php';

            $chDp = curl_init($tpUrl);
            curl_setopt_array($chDp, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode([
                    'action'        => 'admin_action_topup',
                    'topup_id'      => $topupId,
                    'act'           => 'accept',
                    'session_token' => $cred['token']
                ]),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_TIMEOUT        => 50
            ]);
            $dpRaw = curl_exec($chDp);
            curl_close($chDp);
            $dpJson = json_decode((string)$dpRaw, true);
            $ordRes = is_array($dpJson['order_result'] ?? null) ? $dpJson['order_result'] : [];
            $ordSt  = strtoupper((string)($ordRes['order_status'] ?? 'PENDING'));
            $ordSn  = (string)($ordRes['order_sn'] ?? '-');
            $ordMsg = (string)($ordRes['order_message'] ?? ($dpJson['message'] ?? 'Diproses'));

            $summaryHtml = "✅ <b>BAYAR LANGSUNG DITERIMA &amp; DIEKSEKUSI</b>\n\n"
                         . "👤 <b>User:</b> {$uSafe}\n"
                         . "💰 <b>Total Transfer:</b> " . st_rp($transferTotal) . "\n"
                         . "📦 <b>Status Produk:</b> <b>" . st_esc($ordSt) . "</b>\n"
                         . "🔑 <b>SN:</b> <code>" . st_esc($ordSn) . "</code>\n"
                         . "📝 <b>Info:</b> " . st_esc($ordMsg) . "\n"
                         . "🆔 <b>ID Tiket:</b> <code>{$idSafe}</code>\n"
                         . "👮 <b>Disetujui oleh:</b> @{$admSafe}\n"
                         . "🕒 <b>Waktu:</b> {$waktu}";
            $toast = "✅ Bayar Langsung dieksekusi: {$ordSt}";

            $teleCfg = st_get_tele_config();
            $notifChat = !empty($teleCfg['chat_id']) ? $teleCfg['chat_id'] : $fallbackChatId;
            if (!empty($tData['tele_msg_id']) && !empty($notifChat)) {
                st_call_telegram('editMessageText', [
                    'chat_id'      => $notifChat,
                    'message_id'   => (int)$tData['tele_msg_id'],
                    'parse_mode'   => 'HTML',
                    'text'         => $summaryHtml,
                    'reply_markup' => st_notif_del_markup()
                ], $botToken);
            }
            return ['ok' => true, 'msg' => $toast, 'html' => $summaryHtml];
        }

        $topups[$targetKey]['status']       = 'BERHASIL';
        $topups[$targetKey]['processed_by'] = $fromUser;
        $topups[$targetKey]['processed_at'] = date('Y-m-d H:i:s');
        if ($chosenRole) $topups[$targetKey]['assigned_role'] = $chosenRole;
        st_save_topups($topups);

        if ($trxType === 'UPGRADE_BOT') {
            $userDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
            if (!$userDir && function_exists('resolve_user_dir_by_username')) $userDir = resolve_user_dir_by_username($tData['username']);
            if ($userDir && function_exists('read_user_from_dir') && function_exists('write_user_to_dir')) {
                $u = read_user_from_dir($userDir);
                if ($u) { $u['telebot_unlocked'] = true; write_user_to_dir($userDir, $u); }
            }
            if (function_exists('save_user_transaction')) {
                save_user_transaction($userId, [
                    'user_id' => $userId, 'username' => $tData['username'], 'refid_h2h' => $topupId,
                    'server_code' => 'UPGRADE_BOT', 'server_name' => 'Upgrade Fitur', 'wallet_used' => $targetWallet,
                    'kode_produk' => 'UPGRADE_BOT', 'target' => 'BOT TELEGRAM', 'harga' => $transferTotal,
                    'status' => 'BERHASIL', 'sn' => "Disetujui Admin (@{$fromUser})",
                    'message' => 'Akses Bot Telegram disetujui via Bot Telegram', 'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
                ]);
            }
            $summaryHtml = "✅ <b>UPGRADE BOT TELEGRAM TELAH DITERIMA</b>\n\n"
                         . "👤 <b>User:</b> {$uSafe}\n"
                         . "💰 <b>Total Transfer:</b> " . st_rp($transferTotal) . "\n"
                         . "💳 <b>Metode:</b> " . st_esc($metode) . "\n"
                         . "🆔 <b>ID Tiket:</b> <code>{$idSafe}</code>\n"
                         . "👮 <b>Disetujui oleh:</b> @{$admSafe}\n"
                         . "🕒 <b>Waktu:</b> {$waktu}";
            $toast = "✅ Bot Telegram [{$tData['username']}] berhasil dibuka!";

        } elseif ($trxType === 'AKTIVASI_AKUN' || $trxType === 'AKTIVASI_RESELLER') {
            $targetRole = $chosenRole ?: ($trxType === 'AKTIVASI_RESELLER' ? 'reseller' : 'seller');
            $issuedKey  = '';
            if (function_exists('activate_user_account')) {
                $uRes = activate_user_account($userId ?: $tData['username'], $targetRole);
                if ($uRes && is_array($uRes)) $issuedKey = $uRes['api_key'] ?? '';
            }
            if (function_exists('save_user_transaction')) {
                save_user_transaction($userId, [
                    'user_id' => $userId, 'username' => $tData['username'], 'refid_h2h' => $topupId,
                    'server_code' => 'AKTIVASI_AKUN', 'server_name' => 'Aktivasi ' . strtoupper($targetRole), 'wallet_used' => $targetWallet,
                    'kode_produk' => 'AKTIVASI_' . strtoupper($targetRole), 'target' => strtoupper($targetRole), 'harga' => $transferTotal,
                    'status' => 'BERHASIL', 'sn' => $issuedKey ?: "Disetujui Admin (@{$fromUser})",
                    'message' => 'Aktivasi Akun ' . strtoupper($targetRole) . ' disetujui via Telegram', 'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
                ]);
            }
            $roleDesc = ($targetRole === 'seller') ? 'SELLER VIP (Include Bot + Modal 0)' : 'RESELLER (Gratis)';
            $summaryHtml = "✅ <b>AKTIVASI AKUN TELAH DISETUJUI</b>\n\n"
                         . "👤 <b>User:</b> {$uSafe}\n"
                         . "⭐ <b>Level:</b> {$roleDesc}\n"
                         . "🔑 <b>API Key:</b> <code>" . st_esc($issuedKey) . "</code>\n"
                         . "💰 <b>Biaya:</b> " . st_rp($transferTotal) . "\n"
                         . "🆔 <b>ID Tiket:</b> <code>{$idSafe}</code>\n"
                         . "👮 <b>Disetujui oleh:</b> @{$admSafe}\n"
                         . "🕒 <b>Waktu:</b> {$waktu}";
            $toast = "✅ Akun [{$tData['username']}] aktif sebagai " . strtoupper($targetRole) . "!";

        } else {
            if (function_exists('ledger_topup')) {
                ledger_topup($userId, $creditSaldo, [
                    'refid' => $topupId, 'wallet' => $targetWallet, 'kode_produk' => 'SALDO',
                    'target' => $isIsiUang ? 'QRIS KASIR' : $metode, 'server' => 'TOPUP SALDO', 'status' => 'BERHASIL',
                    'catatan' => "Disetujui Admin @{$fromUser} via Bot Telegram (Target: {$targetWallet}, Transfer: " . st_rp($transferTotal) . ")",
                    'admin' => $fromUser
                ]);
            }
            if (function_exists('save_user_transaction')) {
                save_user_transaction($userId, [
                    'user_id' => $userId, 'username' => $tData['username'], 'refid_h2h' => $topupId,
                    'server_code' => 'TOPUP SALDO', 'server_name' => $isIsiUang ? 'Isi Uang QRIS Kasir' : 'Topup Otomatis',
                    'wallet_used' => $targetWallet, 'kode_produk' => 'SALDO', 'target' => $isIsiUang ? 'QRIS KASIR' : $metode,
                    'harga' => $creditSaldo, 'admin_fee' => $adminFee, 'total_transfer' => $transferTotal,
                    'status' => 'BERHASIL', 'sn' => "Disetujui Admin (@{$fromUser})",
                    'message' => $isIsiUang ? "Pembayaran QRIS Kasir masuk ke {$walletLabel}" : "Topup {$walletLabel} disetujui admin",
                    'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
                ]);
            }
            if (function_exists('dt17_send_telegram_deposit_notif')) {
                dt17_send_telegram_deposit_notif([
                    'amount' => $creditSaldo, 'user_id' => $tData['username'] ?? $userId, 'trx_id' => $topupId,
                    'waktu' => function_exists('dt17_format_indo_datetime') ? dt17_format_indo_datetime(time()) : date('d F Y | H:i:s')
                ]);
            }
            $summaryHtml = ($isIsiUang ? "✅ <b>QRIS KASIR TOKO TELAH DITERIMA</b>\n\n" : "✅ <b>TOPUP SALDO TELAH DITERIMA</b>\n\n")
                         . "👤 <b>User:</b> {$uSafe}\n"
                         . "💼 <b>Dompet:</b> " . st_esc($walletLabel) . "\n"
                         . "💰 <b>Total Bayar:</b> " . st_rp($transferTotal) . "\n"
                         . "💵 <b>Saldo Masuk:</b> " . st_rp($creditSaldo) . "\n"
                         . ($adminFee > 0 ? "🏷️ <b>Biaya Admin:</b> " . st_rp($adminFee) . "\n" : '')
                         . "💳 <b>Metode:</b> " . st_esc($metode) . "\n"
                         . "🆔 <b>ID Tiket:</b> <code>{$idSafe}</code>\n"
                         . "👮 <b>Disetujui oleh:</b> @{$admSafe}\n"
                         . "🕒 <b>Waktu:</b> {$waktu}";
            $toast = "✅ " . st_rp($creditSaldo) . " masuk ke {$walletLabel}!";
        }
    } else {
        $topups[$targetKey]['status']       = 'GAGAL';
        $topups[$targetKey]['processed_by'] = $fromUser;
        $topups[$targetKey]['processed_at'] = date('Y-m-d H:i:s');
        st_save_topups($topups);

        $failedCode = ($trxType === 'UPGRADE_BOT') ? 'UPGRADE_BOT' : (($trxType === 'AKTIVASI_AKUN' || $trxType === 'AKTIVASI_RESELLER') ? 'AKTIVASI_AKUN' : (($trxType === 'DIRECT_PAY') ? 'DIRECT_PAY' : 'SALDO'));
        $failedDesc = ($trxType === 'UPGRADE_BOT') ? 'Permohonan Upgrade Bot ditolak admin' : (($trxType === 'AKTIVASI_AKUN' || $trxType === 'AKTIVASI_RESELLER') ? 'Permohonan Aktivasi Akun ditolak admin' : ($isIsiUang ? 'QRIS Kasir ditolak admin' : 'Permintaan ditolak admin'));

        if (function_exists('save_user_transaction')) {
            save_user_transaction($userId, [
                'user_id' => $userId, 'username' => $tData['username'], 'refid_h2h' => $topupId,
                'server_code' => ($trxType === 'UPGRADE_BOT' ? 'UPGRADE_BOT' : (($trxType === 'AKTIVASI_AKUN' || $trxType === 'AKTIVASI_RESELLER') ? 'AKTIVASI_AKUN' : ($trxType === 'DIRECT_PAY' ? 'BAYAR LANGSUNG' : 'TOPUP SALDO'))),
                'server_name' => $isIsiUang ? 'Isi Uang QRIS Kasir' : 'Transaksi Layanan', 'wallet_used' => $targetWallet,
                'kode_produk' => $failedCode, 'target' => $isIsiUang ? 'QRIS KASIR' : $metode, 'harga' => $transferTotal,
                'status' => 'GAGAL', 'sn' => "Ditolak Admin (@{$fromUser})", 'message' => $failedDesc,
                'status_override' => true, 'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
        $summaryHtml = "❌ <b>PERMINTAAN TELAH DITOLAK</b>\n\n"
                     . "👤 <b>User:</b> {$uSafe}\n"
                     . "📦 <b>Jenis:</b> " . ($isIsiUang ? 'Kasir QRIS Toko' : st_esc($trxType)) . "\n"
                     . "💰 <b>Nominal:</b> " . st_rp($transferTotal) . "\n"
                     . "🆔 <b>ID Tiket:</b> <code>{$idSafe}</code>\n"
                     . "👮 <b>Ditolak oleh:</b> @{$admSafe}\n"
                     . "🕒 <b>Waktu:</b> {$waktu}";
        $toast = "❌ Permohonan [{$topupId}] ditolak.";
    }

    $teleCfg = st_get_tele_config();
    $notifChat = !empty($teleCfg['chat_id']) ? $teleCfg['chat_id'] : $fallbackChatId;
    if (!empty($tData['tele_msg_id']) && !empty($notifChat)) {
        st_call_telegram('editMessageText', [
            'chat_id'      => $notifChat,
            'message_id'   => (int)$tData['tele_msg_id'],
            'parse_mode'   => 'HTML',
            'text'         => $summaryHtml,
            'reply_markup' => st_notif_del_markup()
        ], $botToken);
    }

    return ['ok' => true, 'msg' => $toast, 'html' => $summaryHtml];
}

function st_find_emergency_by_ref_or_hash($key) {
    $queue = function_exists('load_emergency_queue') ? load_emergency_queue() : [];
    foreach ($queue as $item) {
        $ref = (string)($item['ref_id'] ?? ($item['refid_h2h'] ?? ''));
        if ($ref === $key || st_hash12($ref) === $key) return $item;
    }
    return null;
}

function st_execute_emg_retry($refOrHash, $fromUser, $botToken) {
    $item = st_find_emergency_by_ref_or_hash($refOrHash);
    if (!$item) return ['ok' => false, 'msg' => 'Antrean darurat tidak ditemukan!'];
    $refid = (string)($item['ref_id'] ?? $item['refid_h2h'] ?? '');
    if (strtoupper($item['status'] ?? '') === 'BERHASIL') {
        return ['ok' => false, 'already' => true, 'msg' => 'Pesanan ini sudah BERHASIL sebelumnya!'];
    }
    if (!function_exists('emergency_execute_upstream_retry')) {
        return ['ok' => false, 'msg' => 'Fungsi retry tidak tersedia!'];
    }

    $execRes        = emergency_execute_upstream_retry($item, $fromUser);
    $stPusat        = $execRes['status_pusat'] ?? 'GAGAL';
    $snPusat        = $execRes['sn'] ?? '-';
    $msgPusat       = $execRes['clean_msg'] ?? '';
    $refidPusat     = $execRes['refid_pusat'] ?? ($item['refid_pusat'] ?? '');
    $isOutOfBalance = function_exists('is_upstream_out_of_balance') && is_upstream_out_of_balance($execRes['raw'] ?? '', $execRes['json'] ?? []);

    if ($stPusat === 'BERHASIL') {
        $finalSn = ($snPusat !== '-' && !empty($snPusat)) ? $snPusat : ('SN-RETRY-' . date('YmdHis'));
        $updateData = [
            'status'       => 'BERHASIL',
            'sn'           => $finalSn,
            'refid_pusat'  => $refidPusat,
            'message'      => !empty($msgPusat) ? $msgPusat : 'Sukses diproses via Hit Ulang Bot Telegram',
            'processed_at' => date('Y-m-d H:i:s'),
            'processed_by' => $fromUser,
            'retry_count'  => ((int)($item['retry_count'] ?? 0)) + 1
        ];
        update_emergency_queue_record($refid, $updateData);

        $userId  = $item['user_id'] ?? '';
        $userTrx = function_exists('find_transaction_by_any_refid') ? find_transaction_by_any_refid($userId, $refid) : null;
        if ($userTrx) {
            $userTrx['status']          = 'BERHASIL';
            $userTrx['sn']              = $finalSn;
            $userTrx['refid_pusat']     = $refidPusat;
            $userTrx['message']         = $updateData['message'];
            $userTrx['status_override'] = true;
            $userTrx['updated_at']      = date('Y-m-d H:i:s');
            save_user_transaction($userId, $userTrx);
        }

        $html = "✅ <b>HIT ULANG DARURAT BERHASIL!</b>\n\n"
              . "👤 <b>Mitra:</b> " . st_esc($item['username'] ?? '-') . "\n"
              . "📦 <b>Produk:</b> " . st_esc($item['kode_produk'] ?? '-') . " (<code>" . st_esc($item['target'] ?? '-') . "</code>)\n"
              . "🏷️ <b>SN Resmi:</b> <code>" . st_esc($finalSn) . "</code>\n"
              . "🆔 <b>RefID:</b> <code>" . st_esc($refid) . "</code>\n"
              . "👮 <b>Eksekutor:</b> @" . st_esc($fromUser) . "\n"
              . "🕒 <b>Waktu:</b> " . date('d M Y H:i:s');

        $teleCfg = st_get_tele_config();
        if (!empty($item['tele_msg_id']) && !empty($teleCfg['chat_id'])) {
            st_call_telegram('editMessageText', [
                'chat_id' => $teleCfg['chat_id'], 'message_id' => (int)$item['tele_msg_id'],
                'parse_mode' => 'HTML', 'text' => $html, 'reply_markup' => st_notif_del_markup()
            ], $botToken);
        }
        return ['ok' => true, 'status' => 'BERHASIL', 'msg' => "✅ Hit Ulang BERHASIL! SN: {$finalSn}", 'html' => $html];
    }

    if ($isOutOfBalance) {
        update_emergency_queue_record($refid, [
            'status'      => 'PENDING',
            'message'     => 'Hit ulang: Saldo pusat masih kosong (' . date('H:i:s') . ')',
            'retry_count' => ((int)($item['retry_count'] ?? 0)) + 1
        ]);
        return ['ok' => false, 'status' => 'PENDING', 'msg' => '⚠️ Saldo pusat supplier masih kosong! Status tetap PENDING.'];
    }

    return ['ok' => false, 'status' => 'GAGAL', 'msg' => '❌ Ditolak pusat: ' . ($msgPusat ?: 'Gagal')];
}

function st_execute_emg_manual_ok($refOrHash, $snInput, $fromUser, $botToken) {
    $item = st_find_emergency_by_ref_or_hash($refOrHash);
    if (!$item) return ['ok' => false, 'msg' => 'Antrean darurat tidak ditemukan!'];
    $refid   = (string)($item['ref_id'] ?? $item['refid_h2h'] ?? '');
    $finalSn = trim((string)$snInput) !== '' ? trim((string)$snInput) : ('SN-MANUAL-' . date('YmdHis'));

    $updateData = [
        'status'       => 'BERHASIL',
        'sn'           => $finalSn,
        'message'      => 'Diset BERHASIL manual oleh Admin @' . $fromUser,
        'processed_at' => date('Y-m-d H:i:s'),
        'processed_by' => $fromUser
    ];
    update_emergency_queue_record($refid, $updateData);

    $userId  = $item['user_id'] ?? '';
    $userTrx = function_exists('find_transaction_by_any_refid') ? find_transaction_by_any_refid($userId, $refid) : null;
    if ($userTrx) {
        $userTrx['status']          = 'BERHASIL';
        $userTrx['sn']              = $finalSn;
        $userTrx['message']         = $updateData['message'];
        $userTrx['status_override'] = true;
        $userTrx['updated_at']      = date('Y-m-d H:i:s');
        save_user_transaction($userId, $userTrx);
    }

    $html = "✅ <b>ANTREAN DARURAT SET BERHASIL</b>\n\n"
          . "👤 <b>Mitra:</b> " . st_esc($item['username'] ?? '-') . "\n"
          . "📦 <b>Produk:</b> " . st_esc($item['kode_produk'] ?? '-') . " (<code>" . st_esc($item['target'] ?? '-') . "</code>)\n"
          . "🏷️ <b>SN:</b> <code>" . st_esc($finalSn) . "</code>\n"
          . "🆔 <b>RefID:</b> <code>" . st_esc($refid) . "</code>\n"
          . "👮 <b>Admin:</b> @" . st_esc($fromUser) . "\n"
          . "🕒 <b>Waktu:</b> " . date('d M Y H:i:s');

    $teleCfg = st_get_tele_config();
    if (!empty($item['tele_msg_id']) && !empty($teleCfg['chat_id'])) {
        st_call_telegram('editMessageText', [
            'chat_id' => $teleCfg['chat_id'], 'message_id' => (int)$item['tele_msg_id'],
            'parse_mode' => 'HTML', 'text' => $html, 'reply_markup' => st_notif_del_markup()
        ], $botToken);
    }
    return ['ok' => true, 'msg' => "✅ Berhasil diset BERHASIL (SN: {$finalSn})", 'html' => $html];
}

function st_execute_emg_refund($refOrHash, $reasonInput, $fromUser, $botToken) {
    $item = st_find_emergency_by_ref_or_hash($refOrHash);
    if (!$item) return ['ok' => false, 'msg' => 'Antrean darurat tidak ditemukan!'];
    $refid = (string)($item['ref_id'] ?? $item['refid_h2h'] ?? '');
    if (!empty($item['is_refunded']) || strtoupper($item['status'] ?? '') === 'GAGAL') {
        return ['ok' => false, 'already' => true, 'msg' => 'Antrean ini sudah pernah dibatalkan & direfund!'];
    }

    $harga  = (int)($item['harga'] ?? 0);
    $userId = $item['user_id'] ?? '';
    $wallet = strtolower(trim((string)($item['wallet_used'] ?? 'akrab')));
    $alasan = trim((string)$reasonInput) !== '' ? trim((string)$reasonInput) : 'Dibatalkan oleh Admin via Telegram';

    if ($harga > 0 && !empty($userId) && function_exists('ledger_refund')) {
        ledger_refund($userId, $harga, [
            'refid'       => $refid,
            'refid_pusat' => $item['refid_pusat'] ?? '',
            'wallet'      => $wallet,
            'kode_produk' => $item['kode_produk'] ?? '',
            'target'      => $item['target'] ?? '',
            'server'      => $item['server_code'] ?? 'api1',
            'status'      => 'GAGAL',
            'keterangan'  => 'Refund Pembatalan Antrean Darurat via Telegram',
            'catatan'     => "Dibatalkan oleh @{$fromUser}: {$alasan}",
            'admin'       => $fromUser
        ]);
    }

    $updateData = [
        'status'       => 'GAGAL',
        'sn'           => 'Gagal (Saldo Dikembalikan)',
        'message'      => $alasan,
        'is_refunded'  => true,
        'processed_at' => date('Y-m-d H:i:s'),
        'processed_by' => $fromUser
    ];
    update_emergency_queue_record($refid, $updateData);

    $userTrx = function_exists('find_transaction_by_any_refid') ? find_transaction_by_any_refid($userId, $refid) : null;
    if ($userTrx) {
        $userTrx['status']          = 'GAGAL';
        $userTrx['sn']              = 'Gagal (Saldo Dikembalikan)';
        $userTrx['message']         = $alasan;
        $userTrx['is_refunded']     = true;
        $userTrx['status_override'] = true;
        $userTrx['updated_at']      = date('Y-m-d H:i:s');
        save_user_transaction($userId, $userTrx);
    }

    $html = "❌ <b>ANTREAN DARURAT DIBATALKAN & REFUND</b>\n\n"
          . "👤 <b>Mitra:</b> " . st_esc($item['username'] ?? '-') . "\n"
          . "📦 <b>Produk:</b> " . st_esc($item['kode_produk'] ?? '-') . " (<code>" . st_esc($item['target'] ?? '-') . "</code>)\n"
          . "💰 <b>Refund:</b> " . st_rp($harga) . " → Dompet " . strtoupper($wallet) . "\n"
          . "📝 <b>Alasan:</b> " . st_esc($alasan) . "\n"
          . "🆔 <b>RefID:</b> <code>" . st_esc($refid) . "</code>\n"
          . "👮 <b>Admin:</b> @" . st_esc($fromUser) . "\n"
          . "🕒 <b>Waktu:</b> " . date('d M Y H:i:s');

    $teleCfg = st_get_tele_config();
    if (!empty($item['tele_msg_id']) && !empty($teleCfg['chat_id'])) {
        st_call_telegram('editMessageText', [
            'chat_id' => $teleCfg['chat_id'], 'message_id' => (int)$item['tele_msg_id'],
            'parse_mode' => 'HTML', 'text' => $html, 'reply_markup' => st_notif_del_markup()
        ], $botToken);
    }
    return ['ok' => true, 'msg' => "❌ Dibatalkan & saldo " . st_rp($harga) . " direfund!", 'html' => $html];
}

// ========================================================================
// 6. VIEW BUILDERS UNTUK 7 MENU INTERAKTIF
// ========================================================================
function st_build_dashboard_view($teleCfg) {
    $users = function_exists('get_users_data') ? get_users_data() : [];
    $topups = st_load_topups();
    $today = date('Y-m-d');

    $unverified = 0; $totalSaldo = 0;
    foreach ($users as $u) {
        if (($u['role'] ?? '') !== 'admin') {
            if (empty($u['verified']) || ($u['verified'] !== true && $u['verified'] !== '1' && $u['verified'] !== 1)) {
                $unverified++;
            }
            $totalSaldo += (int)($u['saldo_akrab'] ?? $u['saldo'] ?? 0) + (int)($u['saldo_api2'] ?? 0) + (int)($u['saldo_ppob'] ?? 0);
        }
    }

    $tpPend = 0; $qrPend = 0; $qrOkToday = 0; $qrOmzetToday = 0;
    foreach ($topups as $t) {
        $st = strtoupper((string)($t['status'] ?? 'PENDING'));
        $tDate = date('Y-m-d', (int)($t['time'] ?? 0));
        if (st_is_qris_kasir_ticket($t)) {
            if ($st === 'PENDING') $qrPend++;
            elseif ($st === 'BERHASIL' && $tDate === $today) {
                $qrOkToday++;
                $qrOmzetToday += (int)($t['credit_amount'] ?? ($t['unique_amount'] ?? ($t['amount'] ?? 0)));
            }
        } else {
            if ($st === 'PENDING') $tpPend++;
        }
    }

    $emgOn = function_exists('is_emergency_mode_active') ? is_emergency_mode_active() : false;
    $emgQ  = function_exists('load_emergency_queue') ? load_emergency_queue() : [];
    $emgPend = 0;
    foreach ($emgQ as $eq) {
        if (strtoupper($eq['status'] ?? 'PENDING') === 'PENDING') $emgPend++;
    }

    $poRes = st_call_preorder_api('admin_list', ['date' => 'all'], true);
    $poList = (!empty($poRes['status']) && is_array($poRes['data'] ?? null)) ? $poRes['data'] : [];
    $poPend = 0;
    foreach ($poList as $p) {
        if (strtoupper($p['status'] ?? 'PENDING') === 'PENDING') $poPend++;
    }

    $warnAdmin = empty($teleCfg['admin_user_ids'])
        ? "\n⚠️ <i>Admin User ID belum diisi di Panel Admin. Kirim /id lalu simpan di Pengaturan Telegram.</i>\n"
        : '';

    $text = "📊 <b>RINGKASAN PANEL ADMIN LIVE</b>\n"
          . "🕒 <i>Update: " . date('d M Y H:i:s') . " WIB</i>\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "🛡️ <b>Verifikasi Akun Pending:</b> <b>{$unverified}</b> user\n"
          . "💳 <b>Topup Saldo Pending:</b> <b>{$tpPend}</b> tiket\n"
          . "🏪 <b>Kasir QRIS Toko:</b> <b>{$qrPend}</b> pending | <b>{$qrOkToday}</b> lunas hari ini (" . st_rp($qrOmzetToday) . ")\n"
          . "🚨 <b>Antrean Darurat:</b> " . ($emgOn ? '🟢 ON' : '🔴 OFF') . " | <b>{$emgPend}</b> pending\n"
          . "⏳ <b>Antrean PO XLA:</b> <b>{$poPend}</b> pending\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "👥 <b>Total Member:</b> " . count($users) . " akun\n"
          . "💰 <b>Total Saldo Member (A1+A2+A4):</b> " . st_rp($totalSaldo)
          . $warnAdmin . "\n"
          . "<i>Pilih menu cepat di tombol biru bawah atau klik tombol di bawah ini:</i>";

    $kb = [
        [
            ['text' => "🛡️ Verifikasi ({$unverified})", 'callback_data' => 'm_ver_l_pending_1', 'style' => 'primary'],
            ['text' => "💳 Topup ({$tpPend})",          'callback_data' => 'm_tp_l_PENDING_today_1', 'style' => 'primary']
        ],
        [
            ['text' => "🏪 Kasir QRIS ({$qrPend})", 'callback_data' => 'm_qr_l_PENDING_today_1', 'style' => 'primary'],
            ['text' => '➕ Tambah Saldo',           'callback_data' => 'm_sal_start', 'style' => 'success']
        ],
        [
            ['text' => "🚨 Darurat ({$emgPend})", 'callback_data' => 'm_em_l_PENDING_1', 'style' => 'danger'],
            ['text' => "⏳ PO XLA ({$poPend})",   'callback_data' => 'm_po_l_PENDING_all_1', 'style' => 'primary']
        ],
        [
            ['text' => '🔄 Segarkan Ringkasan', 'callback_data' => 'm_dash', 'style' => 'primary']
        ]
    ];
    return [$text, $kb];
}

// --- VIEW 1: VERIFIKASI AKUN ---
function st_build_verify_list($filter = 'pending', $page = 1) {
    $users = function_exists('get_users_data') ? get_users_data() : [];
    $pendList = []; $verList = [];
    foreach ($users as $u) {
        if (($u['role'] ?? '') === 'admin') continue;
        $isVer = !empty($u['verified']) && ($u['verified'] === true || $u['verified'] === '1' || $u['verified'] === 1);
        if ($isVer) $verList[] = $u; else $pendList[] = $u;
    }
    usort($pendList, function($a, $b) { return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')); });
    usort($verList,  function($a, $b) { return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')); });

    $list = ($filter === 'verified') ? $verList : $pendList;
    $perPage = 8;
    $total = count($list);
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($totalPages, (int)$page));
    $slice = array_slice($list, ($page - 1) * $perPage, $perPage);

    $title = ($filter === 'verified') ? 'TERVERIFIKASI' : 'MENUNGGU VERIFIKASI';
    $text = "🛡️ <b>MANAJEMEN VERIFIKASI AKUN ({$title})</b>\n"
          . "⏳ Pending: <b>" . count($pendList) . "</b> | ✅ Aktif: <b>" . count($verList) . "</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n";

    $kb = [[
        ['text' => ($filter === 'pending' ? '✅ ' : '') . '⏳ Pending (' . count($pendList) . ')', 'callback_data' => 'm_ver_l_pending_1', 'style' => 'primary'],
        ['text' => ($filter === 'verified' ? '✅ ' : '') . '🟢 Aktif (' . count($verList) . ')',   'callback_data' => 'm_ver_l_verified_1', 'style' => 'primary']
    ]];

    if (empty($slice)) {
        $text .= "<i>Tidak ada akun pada filter ini.</i>";
    } else {
        $text .= "<i>Ketuk akun di bawah untuk detail & verifikasi (Hal {$page}/{$totalPages}):</i>";
        foreach ($slice as $u) {
            $uname = (string)($u['username'] ?? '-');
            $wa    = (string)($u['nomorwa'] ?? '-');
            $role  = strtoupper((string)($u['role'] ?? 'reseller'));
            $uid   = (string)($u['id'] ?? '');
            $ico   = ($filter === 'verified') ? '🟢' : '⏳';
            $kb[]  = [['text' => "{$ico} {$uname} ({$wa}) · {$role}", 'callback_data' => "m_ver_d_{$uid}_{$filter}_{$page}"]];
        }
    }

    $nav = [];
    if ($page > 1) $nav[] = ['text' => '⬅️ Prev', 'callback_data' => "m_ver_l_{$filter}_" . ($page - 1), 'style' => 'primary'];
    $nav[] = ['text' => '🔄 Refresh', 'callback_data' => "m_ver_l_{$filter}_{$page}", 'style' => 'primary'];
    if ($page < $totalPages) $nav[] = ['text' => 'Next ➡️', 'callback_data' => "m_ver_l_{$filter}_" . ($page + 1), 'style' => 'primary'];
    $kb[] = $nav;

    return [$text, $kb];
}

function st_build_verify_detail($uid, $backFilter = 'pending', $backPage = 1) {
    $dir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($uid) : null;
    $u   = ($dir && function_exists('read_user_from_dir')) ? read_user_from_dir($dir) : null;
    if (!$u) return ["❌ User ID <code>" . st_esc($uid) . "</code> tidak ditemukan.", [[['text' => '🔙 Kembali', 'callback_data' => "m_ver_l_{$backFilter}_{$backPage}"]]]];

    $isVer      = !empty($u['verified']) && ($u['verified'] === true || $u['verified'] === '1' || $u['verified'] === 1);
    $isEmailVer = !empty($u['email_verified']) && ($u['email_verified'] === true || $u['email_verified'] === '1' || $u['email_verified'] === 1);
    $s1 = (int)($u['saldo_akrab'] ?? $u['saldo'] ?? 0);
    $s2 = (int)($u['saldo_api2'] ?? 0);
    $s4 = (int)($u['saldo_ppob'] ?? 0);

    $text = "👤 <b>DETAIL VERIFIKASI AKUN</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "🆔 <b>ID:</b> <code>" . st_esc($u['id'] ?? $uid) . "</code>\n"
          . "👤 <b>Username:</b> <b>" . st_esc($u['username'] ?? '-') . "</b>\n"
          . "📱 <b>WhatsApp:</b> <code>" . st_esc($u['nomorwa'] ?? '-') . "</code>\n"
          . "📧 <b>Email:</b> " . st_esc($u['email'] ?? '-') . " (" . ($isEmailVer ? '✅ Sah' : '❌ Belum') . ")\n"
          . "🏷️ <b>Role:</b> <b>" . strtoupper(st_esc($u['role'] ?? 'reseller')) . "</b>\n"
          . "📌 <b>Status:</b> " . ($isVer ? '🟢 TERVERIFIKASI' : '⏳ MENUNGGU VERIFIKASI') . "\n"
          . "🔑 <b>API Key:</b> <code>" . st_esc(!empty($u['api_key']) ? $u['api_key'] : '(Belum Terbit)') . "</code>\n"
          . "💰 <b>Saldo:</b> A1 " . st_rp($s1) . " | A2 " . st_rp($s2) . " | A4 " . st_rp($s4) . "\n"
          . "🕒 <b>Daftar:</b> " . st_esc($u['created_at'] ?? '-');

    $kb = [
        [
            ['text' => '⭐ Verifikasi SELLER VIP', 'callback_data' => "m_ver_s_{$uid}_{$backFilter}_{$backPage}", 'style' => 'success'],
            ['text' => '🏷 Verifikasi RESELLER',   'callback_data' => "m_ver_r_{$uid}_{$backFilter}_{$backPage}", 'style' => 'primary']
        ],
        [
            ['text' => '🔑 Terbitkan Ulang Key', 'callback_data' => "m_ver_k_{$uid}_{$backFilter}_{$backPage}", 'style' => 'primary'],
            ['text' => '🚫 Cabut Verifikasi',    'callback_data' => "m_ver_x_{$uid}_{$backFilter}_{$backPage}", 'style' => 'danger']
        ],
        [
            ['text' => '🔙 Kembali ke Daftar', 'callback_data' => "m_ver_l_{$backFilter}_{$backPage}"]
        ]
    ];
    return [$text, $kb];
}

// --- VIEW 2 & 3: TOPUP SALDO & KASIR QRIS TOKO ---
function st_build_topup_list($isQris = false, $status = 'PENDING', $dateMode = 'today', $page = 1) {
    $all   = array_values(st_load_topups());
    $today = date('Y-m-d');
    $cPend = 0; $cOk = 0; $cFail = 0; $sumOk = 0;
    $filtered = [];

    foreach ($all as $t) {
        $ticketIsQr = st_is_qris_kasir_ticket($t);
        if ($isQris && !$ticketIsQr) continue;
        if (!$isQris && $ticketIsQr) continue;

        $tDate = date('Y-m-d', (int)($t['time'] ?? 0));
        if ($dateMode === 'today' && $tDate !== $today) continue;

        $st = strtoupper(trim((string)($t['status'] ?? 'PENDING')));
        if ($st === 'PENDING') $cPend++;
        elseif ($st === 'BERHASIL') {
            $cOk++;
            $sumOk += (int)($t['credit_amount'] ?? ($t['unique_amount'] ?? ($t['amount'] ?? 0)));
        } else $cFail++;

        if ($status === 'ALL' || $st === $status || ($status === 'GAGAL' && $st !== 'PENDING' && $st !== 'BERHASIL')) {
            $filtered[] = $t;
        }
    }

    usort($filtered, function($a, $b) { return ((int)($b['time'] ?? 0)) - ((int)($a['time'] ?? 0)); });

    $perPage    = 8;
    $total      = count($filtered);
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page       = max(1, min($totalPages, (int)$page));
    $slice      = array_slice($filtered, ($page - 1) * $perPage, $perPage);

    $pfx       = $isQris ? 'm_qr' : 'm_tp';
    $menuTitle = $isQris ? '🏪 KASIR KONFIRMASI QRIS TOKO' : '💳 MANAJEMEN TOPUP SALDO';
    $dateLbl   = ($dateMode === 'today') ? 'Hari Ini (' . date('d M') . ')' : 'Semua Tanggal';

    $text = "<b>{$menuTitle}</b>\n"
          . "📅 Periode: <b>{$dateLbl}</b> | Filter: <b>{$status}</b>\n"
          . "⏳ Pending: <b>{$cPend}</b> | ✅ Lunas: <b>{$cOk}</b> | ❌ Batal/Gagal: <b>{$cFail}</b>\n"
          . "💵 Total Masuk ({$dateLbl}): <b>" . st_rp($sumOk) . "</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n";

    $kb = [
        [
            ['text' => ($status === 'PENDING' ? '• ' : '') . "⏳ Pending ({$cPend})",  'callback_data' => "{$pfx}_l_PENDING_{$dateMode}_1", 'style' => 'primary'],
            ['text' => ($status === 'BERHASIL' ? '• ' : '') . "✅ Berhasil ({$cOk})",   'callback_data' => "{$pfx}_l_BERHASIL_{$dateMode}_1", 'style' => 'success'],
            ['text' => ($status === 'GAGAL' ? '• ' : '') . "❌ Gagal ({$cFail})",       'callback_data' => "{$pfx}_l_GAGAL_{$dateMode}_1", 'style' => 'danger']
        ],
        [
            ['text' => ($dateMode === 'today' ? '✅ ' : '') . '📅 Hari Ini', 'callback_data' => "{$pfx}_l_{$status}_today_1", 'style' => 'primary'],
            ['text' => ($dateMode === 'all' ? '✅ ' : '') . '🗂 Semua',      'callback_data' => "{$pfx}_l_{$status}_all_1", 'style' => 'primary']
        ]
    ];

    if (empty($slice)) {
        $text .= "<i>Tidak ada data pada filter ini.</i>";
    } else {
        $text .= "<i>Ketuk tiket di bawah untuk detail & konfirmasi (Hal {$page}/{$totalPages}):</i>";
        foreach ($slice as $t) {
            $id    = (string)($t['id'] ?? '');
            $u     = (string)($t['username'] ?? '-');
            $nom   = (int)($t['unique_amount'] ?? ($t['amount'] ?? 0));
            $st    = strtoupper((string)($t['status'] ?? 'PENDING'));
            $ico   = ($st === 'BERHASIL') ? '✅' : (($st === 'PENDING') ? '⏳' : '❌');
            $jam   = date('H:i', (int)($t['time'] ?? time()));
            $label = "{$ico} {$u} · " . number_format($nom, 0, ',', '.') . " · {$jam}";
            $kb[]  = [['text' => $label, 'callback_data' => "{$pfx}_d_{$id}_{$status}_{$dateMode}_{$page}"]];
        }
    }

    $nav = [];
    if ($page > 1) $nav[] = ['text' => '⬅️ Prev', 'callback_data' => "{$pfx}_l_{$status}_{$dateMode}_" . ($page - 1), 'style' => 'primary'];
    $nav[] = ['text' => '🔄 Refresh', 'callback_data' => "{$pfx}_l_{$status}_{$dateMode}_{$page}", 'style' => 'primary'];
    if ($page < $totalPages) $nav[] = ['text' => 'Next ➡️', 'callback_data' => "{$pfx}_l_{$status}_{$dateMode}_" . ($page + 1), 'style' => 'primary'];
    $kb[] = $nav;

    return [$text, $kb];
}

function st_build_topup_detail($isQris, $topupId, $backStatus, $backDate, $backPage) {
    $pfx    = $isQris ? 'm_qr' : 'm_tp';
    $topups = st_load_topups();
    $t      = null;
    foreach ($topups as $k => $v) {
        if (trim((string)($v['id'] ?? $k)) === $topupId) { $t = $v; break; }
    }
    if (!$t) {
        return ["❌ Tiket <code>" . st_esc($topupId) . "</code> tidak ditemukan.", [[['text' => '🔙 Kembali', 'callback_data' => "{$pfx}_l_{$backStatus}_{$backDate}_{$backPage}"]]]];
    }

    $st        = strtoupper((string)($t['status'] ?? 'PENDING'));
    $trxType   = strtoupper((string)($t['type'] ?? 'TOPUP'));
    $transfer  = (int)($t['unique_amount'] ?? ($t['amount'] ?? 0));
    $credit    = (int)($t['credit_amount'] ?? ($t['amount'] ?? 0));
    $fee       = (int)($t['admin_fee'] ?? 0);
    $walletLbl = (string)($t['wallet_label'] ?? strtoupper((string)($t['wallet'] ?? 'akrab')));
    $metode    = (string)($t['method_title'] ?? strtoupper((string)($t['method'] ?? 'QRIS')));
    $note      = trim((string)($t['note'] ?? ''));

    $text = ($isQris ? "🏪 <b>DETAIL KASIR QRIS TOKO</b>\n" : "💳 <b>DETAIL PERMINTAAN TOPUP</b>\n")
          . "━━━━━━━━━━━━━━━━━━\n"
          . "🆔 <b>ID Tiket:</b> <code>" . st_esc($topupId) . "</code>\n"
          . "👤 <b>User:</b> <b>" . st_esc($t['username'] ?? '-') . "</b>\n"
          . "📦 <b>Jenis:</b> " . st_esc($trxType) . "\n"
          . "💼 <b>Dompet:</b> " . st_esc($walletLbl) . "\n"
          . "💰 <b>Total Transfer:</b> <b>" . st_rp($transfer) . "</b>\n"
          . "💵 <b>Saldo Masuk:</b> " . st_rp($credit) . "\n"
          . ($fee > 0 ? "🏷️ <b>Biaya Admin:</b> " . st_rp($fee) . "\n" : '')
          . "💳 <b>Metode:</b> " . st_esc($metode) . "\n"
          . ($note !== '' ? "📝 <b>Catatan:</b> " . st_esc($note) . "\n" : '')
          . "🕒 <b>Waktu:</b> " . date('d M Y H:i:s', (int)($t['time'] ?? time())) . "\n"
          . "📌 <b>Status:</b> <b>{$st}</b>"
          . (!empty($t['processed_by']) ? "\n👮 <b>Oleh:</b> " . st_esc($t['processed_by']) . " (" . st_esc($t['processed_at'] ?? '-') . ")" : '');

    $kb = [];
    if ($st === 'PENDING') {
        if ($trxType === 'AKTIVASI_AKUN' || $trxType === 'AKTIVASI_RESELLER') {
            $kb[] = [
                ['text' => '⭐ Terima SELLER VIP', 'callback_data' => "{$pfx}_sel_{$topupId}_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'success'],
                ['text' => '🏷 Terima RESELLER',   'callback_data' => "{$pfx}_res_{$topupId}_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'primary']
            ];
            $kb[] = [['text' => '❌ Tolak Permintaan', 'callback_data' => "{$pfx}_no_{$topupId}_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'danger']];
        } else {
            $kb[] = [
                ['text' => '✅ Konfirmasi & Terima', 'callback_data' => "{$pfx}_ok_{$topupId}_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'success'],
                ['text' => '❌ Tolak',               'callback_data' => "{$pfx}_no_{$topupId}_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'danger']
            ];
        }
    }
    $kb[] = [['text' => '🔙 Kembali ke Daftar', 'callback_data' => "{$pfx}_l_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'primary']];
    return [$text, $kb];
}

// --- VIEW 4: TAMBAH SALDO USER ---
function st_build_add_saldo_amount_view() {
    $text = "💵 <b>TAMBAH SALDO USER (LANGKAH 1/3)</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "Silakan <b>ketik nominal uang</b> yang ingin ditambahkan ke user (contoh: <code>50000</code> atau <code>150000</code>),\n"
          . "atau pilih nominal cepat di bawah ini:";

    $kb = [
        [
            ['text' => 'Rp 20.000',  'callback_data' => 'm_sal_amt_20000',  'style' => 'primary'],
            ['text' => 'Rp 50.000',  'callback_data' => 'm_sal_amt_50000',  'style' => 'primary'],
            ['text' => 'Rp 100.000', 'callback_data' => 'm_sal_amt_100000', 'style' => 'primary']
        ],
        [
            ['text' => 'Rp 200.000',   'callback_data' => 'm_sal_amt_200000',  'style' => 'primary'],
            ['text' => 'Rp 500.000',   'callback_data' => 'm_sal_amt_500000',  'style' => 'primary'],
            ['text' => 'Rp 1.000.000', 'callback_data' => 'm_sal_amt_1000000', 'style' => 'primary']
        ]
    ];
    return [$text, $kb];
}

function st_build_add_saldo_users_view($amount, $search = '', $page = 1) {
    $users = function_exists('get_users_data') ? get_users_data() : [];
    $q = strtolower(trim((string)$search));
    $list = [];
    foreach ($users as $u) {
        if ($q !== '') {
            $hay = strtolower(($u['username'] ?? '') . ' ' . ($u['nomorwa'] ?? '') . ' ' . ($u['email'] ?? '') . ' ' . ($u['id'] ?? ''));
            if (strpos($hay, $q) === false) continue;
        }
        $list[] = $u;
    }
    usort($list, function($a, $b) { return strcasecmp((string)($a['username'] ?? ''), (string)($b['username'] ?? '')); });

    $perPage    = 8;
    $total      = count($list);
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page       = max(1, min($totalPages, (int)$page));
    $slice      = array_slice($list, ($page - 1) * $perPage, $perPage);

    $text = "💵 <b>TAMBAH SALDO USER (LANGKAH 2/3)</b>\n"
          . "💰 Nominal Ditambahkan: <b>" . st_rp($amount) . "</b>\n"
          . ($q !== '' ? "🔍 Pencarian: <code>" . st_esc($search) . "</code>\n" : '')
          . "━━━━━━━━━━━━━━━━━━\n";

    $kb = [];
    if (empty($slice)) {
        $text .= "<i>User tidak ditemukan. Coba kata kunci lain.</i>";
    } else {
        $text .= "<i>Pilih user tujuan di bawah (saldo terbaru ditampilkan langsung · Hal {$page}/{$totalPages}):</i>\n\n";
        foreach ($slice as $u) {
            $uname = (string)($u['username'] ?? '-');
            $uid   = (string)($u['id'] ?? '');
            $s1    = (int)($u['saldo_akrab'] ?? $u['saldo'] ?? 0);
            $s2    = (int)($u['saldo_api2'] ?? 0);
            $s4    = (int)($u['saldo_ppob'] ?? 0);
            $tot   = $s1 + $s2 + $s4;
            $text .= "• <b>" . st_esc($uname) . "</b> → A1: " . st_rp($s1) . " | A2: " . st_rp($s2) . " | A4: " . st_rp($s4) . "\n";
            $kb[]  = [['text' => "👤 {$uname} (Total: " . number_format($tot, 0, ',', '.') . ")", 'callback_data' => "m_sal_u_{$uid}"]];
        }
    }

    $nav = [];
    if ($page > 1) $nav[] = ['text' => '⬅️ Prev', 'callback_data' => 'm_sal_p_' . ($page - 1), 'style' => 'primary'];
    $nav[] = ['text' => '🔍 Cari User', 'callback_data' => 'm_sal_find', 'style' => 'primary'];
    if ($page < $totalPages) $nav[] = ['text' => 'Next ➡️', 'callback_data' => 'm_sal_p_' . ($page + 1), 'style' => 'primary'];
    $kb[] = $nav;
    $ctrl = [['text' => '✏️ Ubah Nominal', 'callback_data' => 'm_sal_start']];
    if ($q !== '') $ctrl[] = ['text' => '❌ Reset Cari', 'callback_data' => 'm_sal_clrfind'];
    $kb[] = $ctrl;

    return [$text, $kb];
}

function st_build_add_saldo_wallet_view($amount, $uid) {
    $dir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($uid) : null;
    $u   = ($dir && function_exists('read_user_from_dir')) ? read_user_from_dir($dir) : null;
    if (!$u) return ["❌ User tidak ditemukan.", [[['text' => '🔙 Kembali', 'callback_data' => 'm_sal_p_1']]]];

    $s1 = (int)($u['saldo_akrab'] ?? $u['saldo'] ?? 0);
    $s2 = (int)($u['saldo_api2'] ?? 0);
    $s4 = (int)($u['saldo_ppob'] ?? 0);

    $text = "💵 <b>KONFIRMASI TAMBAH SALDO (LANGKAH 3/3)</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "👤 <b>User:</b> <b>" . st_esc($u['username'] ?? '-') . "</b> (<code>" . st_esc($u['id'] ?? $uid) . "</code>)\n"
          . "📱 <b>WA:</b> <code>" . st_esc($u['nomorwa'] ?? '-') . "</code>\n"
          . "💰 <b>Nominal Ditambahkan:</b> <b>+" . st_rp($amount) . "</b>\n\n"
          . "📊 <b>Data Saldo Terbaru Saat Ini:</b>\n"
          . "• API 1 (Akrab): <b>" . st_rp($s1) . "</b>\n"
          . "• API 2 (KaJe): <b>" . st_rp($s2) . "</b>\n"
          . "• API 4 (PPOB): <b>" . st_rp($s4) . "</b>\n\n"
          . "<i>Pilih dompet tujuan penambahan saldo:</i>";

    $kb = [
        [['text' => '➕ Masuk ke API 1 (Akrab)', 'callback_data' => "m_sal_go_akrab_{$uid}", 'style' => 'success']],
        [['text' => '➕ Masuk ke API 2 (KaJe)',  'callback_data' => "m_sal_go_api2_{$uid}",  'style' => 'success']],
        [['text' => '➕ Masuk ke API 4 (PPOB)',  'callback_data' => "m_sal_go_ppob_{$uid}",  'style' => 'success']],
        [
            ['text' => '🔙 Ganti User',    'callback_data' => 'm_sal_p_1',   'style' => 'primary'],
            ['text' => '✏️ Ubah Nominal', 'callback_data' => 'm_sal_start', 'style' => 'primary']
        ]
    ];
    return [$text, $kb];
}

// --- VIEW 5: ANTREAN DARURAT ---
function st_build_emergency_list($status = 'PENDING', $page = 1) {
    $cfg   = function_exists('get_emergency_config') ? get_emergency_config() : ['enabled' => false];
    $isOn  = !empty($cfg['enabled']);
    $queue = function_exists('load_emergency_queue') ? load_emergency_queue() : [];

    $cPend = 0; $cOk = 0; $cFail = 0;
    $filtered = [];
    foreach ($queue as $item) {
        $st = strtoupper((string)($item['status'] ?? 'PENDING'));
        if ($st === 'PENDING') $cPend++;
        elseif ($st === 'BERHASIL') $cOk++;
        else $cFail++;
        if ($st === $status) $filtered[] = $item;
    }
    usort($filtered, function($a, $b) { return ((int)($b['created_time'] ?? 0)) - ((int)($a['created_time'] ?? 0)); });

    $perPage    = 8;
    $total      = count($filtered);
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page       = max(1, min($totalPages, (int)$page));
    $slice      = array_slice($filtered, ($page - 1) * $perPage, $perPage);

    $text = "🚨 <b>SISTEM & ANTREAN DARURAT</b>\n"
          . "🔌 Saklar Darurat: <b>" . ($isOn ? '🟢 AKTIF (ON)' : '🔴 NONAKTIF (OFF)') . "</b>\n"
          . "⏳ Pending: <b>{$cPend}</b> | ✅ Berhasil: <b>{$cOk}</b> | ❌ Refund: <b>{$cFail}</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n";

    $kb = [
        [['text' => $isOn ? '🔴 Matikan Saklar Darurat (OFF)' : '🟢 Aktifkan Saklar Darurat (ON)', 'callback_data' => "m_em_tog_{$status}_{$page}", 'style' => $isOn ? 'danger' : 'success']],
        [
            ['text' => ($status === 'PENDING' ? '• ' : '') . "⏳ Pending ({$cPend})",  'callback_data' => 'm_em_l_PENDING_1',  'style' => 'primary'],
            ['text' => ($status === 'BERHASIL' ? '• ' : '') . "✅ Sukses ({$cOk})",    'callback_data' => 'm_em_l_BERHASIL_1', 'style' => 'success'],
            ['text' => ($status === 'GAGAL' ? '• ' : '') . "❌ Refund ({$cFail})",     'callback_data' => 'm_em_l_GAGAL_1',    'style' => 'danger']
        ]
    ];

    if (empty($slice)) {
        $text .= "<i>Tidak ada antrean darurat pada status {$status}.</i>";
    } else {
        $text .= "<i>Ketuk item untuk Hit Ulang / Set Manual / Refund (Hal {$page}/{$totalPages}):</i>";
        foreach ($slice as $it) {
            $ref  = (string)($it['ref_id'] ?? $it['refid_h2h'] ?? '');
            $h12  = st_hash12($ref);
            $u    = (string)($it['username'] ?? '-');
            $kd   = (string)($it['kode_produk'] ?? '-');
            $tgt  = (string)($it['target'] ?? '-');
            $ico  = ($status === 'BERHASIL') ? '✅' : (($status === 'PENDING') ? '🚨' : '❌');
            $kb[] = [['text' => "{$ico} {$u} · {$kd} → {$tgt}", 'callback_data' => "m_em_d_{$h12}_{$status}_{$page}"]];
        }
    }

    $nav = [];
    if ($page > 1) $nav[] = ['text' => '⬅️ Prev', 'callback_data' => "m_em_l_{$status}_" . ($page - 1), 'style' => 'primary'];
    $nav[] = ['text' => '🔄 Refresh', 'callback_data' => "m_em_l_{$status}_{$page}", 'style' => 'primary'];
    if ($page < $totalPages) $nav[] = ['text' => 'Next ➡️', 'callback_data' => "m_em_l_{$status}_" . ($page + 1), 'style' => 'primary'];
    $kb[] = $nav;

    return [$text, $kb];
}

function st_build_emergency_detail($h12, $backStatus, $backPage) {
    $it = st_find_emergency_by_ref_or_hash($h12);
    if (!$it) return ["❌ Item antrean darurat tidak ditemukan.", [[['text' => '🔙 Kembali', 'callback_data' => "m_em_l_{$backStatus}_{$backPage}"]]]];

    $ref = (string)($it['ref_id'] ?? $it['refid_h2h'] ?? '');
    $st  = strtoupper((string)($it['status'] ?? 'PENDING'));

    $text = "🚨 <b>DETAIL ANTREAN DARURAT</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "👤 <b>Mitra:</b> " . st_esc($it['username'] ?? '-') . " (" . st_esc($it['nomorwa'] ?? '-') . ")\n"
          . "📦 <b>Produk:</b> " . st_esc($it['nama_produk'] ?? $it['kode_produk'] ?? '-') . " (<code>" . st_esc($it['kode_produk'] ?? '-') . "</code>)\n"
          . "🎯 <b>Tujuan:</b> <code>" . st_esc($it['target'] ?? '-') . "</code>\n"
          . "💰 <b>Harga:</b> " . st_rp($it['harga'] ?? 0) . " (Dompet: " . strtoupper(st_esc($it['wallet_used'] ?? 'akrab')) . ")\n"
          . "🌐 <b>Server:</b> " . strtoupper(st_esc($it['server_code'] ?? 'api1')) . " | Retry: " . (int)($it['retry_count'] ?? 0) . "x\n"
          . "🆔 <b>RefID:</b> <code>" . st_esc($ref) . "</code>\n"
          . "📌 <b>Status:</b> <b>{$st}</b>\n"
          . "🏷️ <b>SN:</b> <code>" . st_esc($it['sn'] ?? '-') . "</code>\n"
          . "📝 <b>Pesan:</b> " . st_esc(mb_substr((string)($it['message'] ?? '-'), 0, 300, 'UTF-8')) . "\n"
          . "🕒 <b>Waktu:</b> " . st_esc($it['created_at'] ?? '-');

    $kb = [];
    if ($st === 'PENDING') {
        $kb[] = [['text' => '⚡ Hit Ulang (Retry ke Pusat)', 'callback_data' => "m_em_r_{$h12}_{$backStatus}_{$backPage}", 'style' => 'success']];
        $kb[] = [
            ['text' => '✅ Set Berhasil',   'callback_data' => "m_em_okm_{$h12}_{$backStatus}_{$backPage}", 'style' => 'primary'],
            ['text' => '❌ Batal & Refund', 'callback_data' => "m_em_nom_{$h12}_{$backStatus}_{$backPage}", 'style' => 'danger']
        ];
    }
    $kb[] = [['text' => '🔙 Kembali ke Antrean', 'callback_data' => "m_em_l_{$backStatus}_{$backPage}", 'style' => 'primary']];
    return [$text, $kb];
}

// --- VIEW 6: ANTREAN PO XLA ---
function st_build_po_list($status = 'PENDING', $dateMode = 'all', $page = 1) {
    $dateParam = ($dateMode === 'today') ? date('Y-m-d') : 'all';
    $res  = st_call_preorder_api('admin_list', ['date' => $dateParam], true);
    $all  = (!empty($res['status']) && is_array($res['data'] ?? null)) ? $res['data'] : [];

    $cPend = 0; $cOk = 0; $cFail = 0; $sumPend = 0;
    $filtered = [];
    foreach ($all as $p) {
        $st = strtoupper((string)($p['status'] ?? 'PENDING'));
        if ($st === 'PENDING') { $cPend++; $sumPend += (int)($p['harga'] ?? 0); }
        elseif ($st === 'BERHASIL') $cOk++;
        else $cFail++;
        if ($st === $status) $filtered[] = $p;
    }

    $perPage    = 8;
    $total      = count($filtered);
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page       = max(1, min($totalPages, (int)$page));
    $slice      = array_slice($filtered, ($page - 1) * $perPage, $perPage);

    $dateLbl = ($dateMode === 'today') ? 'Hari Ini' : 'Semua Tanggal';
    $text = "⏳ <b>MANAJEMEN ANTREAN PO XLA</b>\n"
          . "📅 Periode: <b>{$dateLbl}</b> | Filter: <b>{$status}</b>\n"
          . "⏳ Pending: <b>{$cPend}</b> (" . st_rp($sumPend) . ") | ✅ Sukses: <b>{$cOk}</b> | ❌ Batal: <b>{$cFail}</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n";

    $kb = [
        [
            ['text' => ($status === 'PENDING' ? '• ' : '') . "⏳ Pending ({$cPend})",  'callback_data' => "m_po_l_PENDING_{$dateMode}_1",  'style' => 'primary'],
            ['text' => ($status === 'BERHASIL' ? '• ' : '') . "✅ Sukses ({$cOk})",    'callback_data' => "m_po_l_BERHASIL_{$dateMode}_1", 'style' => 'success'],
            ['text' => ($status === 'GAGAL' ? '• ' : '') . "❌ Batal ({$cFail})",       'callback_data' => "m_po_l_GAGAL_{$dateMode}_1",    'style' => 'danger']
        ],
        [
            ['text' => ($dateMode === 'today' ? '✅ ' : '') . '📅 Hari Ini', 'callback_data' => "m_po_l_{$status}_today_1", 'style' => 'primary'],
            ['text' => ($dateMode === 'all' ? '✅ ' : '') . '🗂 Semua',      'callback_data' => "m_po_l_{$status}_all_1",   'style' => 'primary']
        ]
    ];

    if (empty($slice)) {
        $text .= "<i>Tidak ada antrean PO pada filter ini.</i>";
    } else {
        $text .= "<i>Urutan FIFO (terlama di atas). Ketuk item untuk RUN / Cek Respon / Batal (Hal {$page}/{$totalPages}):</i>";
        foreach ($slice as $idx => $p) {
            $ref  = (string)($p['ref_id'] ?? '');
            $h12  = st_hash12($ref);
            $no   = $p['queue_no'] ?? (($page - 1) * $perPage + $idx + 1);
            $u    = (string)($p['username'] ?? '-');
            $kd   = (string)($p['kode'] ?? '-');
            $tgt  = (string)($p['target'] ?? '-');
            $ico  = ($status === 'BERHASIL') ? '✅' : (($status === 'PENDING') ? "#{$no}" : '❌');
            $kb[] = [['text' => "{$ico} {$u} · {$kd} → {$tgt}", 'callback_data' => "m_po_d_{$h12}_{$status}_{$dateMode}_{$page}"]];
        }
    }

    $nav = [];
    if ($page > 1) $nav[] = ['text' => '⬅️ Prev', 'callback_data' => "m_po_l_{$status}_{$dateMode}_" . ($page - 1), 'style' => 'primary'];
    $nav[] = ['text' => '🔄 Refresh', 'callback_data' => "m_po_l_{$status}_{$dateMode}_{$page}", 'style' => 'primary'];
    if ($page < $totalPages) $nav[] = ['text' => 'Next ➡️', 'callback_data' => "m_po_l_{$status}_{$dateMode}_" . ($page + 1), 'style' => 'primary'];
    $kb[] = $nav;

    return [$text, $kb];
}

function st_find_po_by_hash($h12) {
    $res = st_call_preorder_api('admin_list', ['date' => 'all'], true);
    $all = (!empty($res['status']) && is_array($res['data'] ?? null)) ? $res['data'] : [];
    foreach ($all as $p) {
        $ref = (string)($p['ref_id'] ?? '');
        if ($ref === $h12 || st_hash12($ref) === $h12) return $p;
    }
    return null;
}

function st_build_po_detail($h12, $backStatus, $backDate, $backPage, $extraBanner = '') {
    $p = st_find_po_by_hash($h12);
    if (!$p) return ["❌ Data Pre-Order tidak ditemukan.", [[['text' => '🔙 Kembali', 'callback_data' => "m_po_l_{$backStatus}_{$backDate}_{$backPage}"]]]];

    $ref = (string)($p['ref_id'] ?? '');
    $st  = strtoupper((string)($p['status'] ?? 'PENDING'));

    $text = ($extraBanner !== '' ? $extraBanner . "\n━━━━━━━━━━━━━━━━━━\n" : '')
          . "⏳ <b>DETAIL ANTREAN PO XLA</b>\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "👤 <b>User:</b> " . st_esc($p['username'] ?? '-') . " (" . st_esc($p['nomorwa'] ?? '-') . ")\n"
          . "📦 <b>Produk:</b> " . st_esc($p['nama'] ?? $p['kode'] ?? '-') . " (<code>" . st_esc($p['kode'] ?? '-') . "</code>)\n"
          . "🎯 <b>Tujuan:</b> <code>" . st_esc($p['target'] ?? '-') . "</code>\n"
          . "💰 <b>Harga:</b> " . st_rp($p['harga'] ?? 0) . "\n"
          . "🆔 <b>RefID PO:</b> <code>" . st_esc($ref) . "</code>\n"
          . "📌 <b>Status:</b> <b>{$st}</b>\n"
          . "🏷️ <b>SN:</b> <code>" . st_esc($p['sn'] ?? '-') . "</code>\n"
          . "📝 <b>Respon/Pesan:</b> " . st_esc(mb_substr((string)($p['message'] ?? '-'), 0, 350, 'UTF-8')) . "\n"
          . "🕒 <b>Waktu:</b> " . st_esc($p['created_at'] ?? '-')
          . (!empty($p['executed_by']) ? "\n👮 <b>Eksekutor:</b> @" . st_esc($p['executed_by']) : '');

    $kb = [];
    if ($st === 'PENDING') {
        $kb[] = [
            ['text' => '▶️ RUN Eksekusi',  'callback_data' => "m_po_run_{$h12}_{$backStatus}_{$backDate}_{$backPage}",  'style' => 'success'],
            ['text' => '✏️ RUN Ganti SKU', 'callback_data' => "m_po_rsku_{$h12}_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'primary']
        ];
        $kb[] = [
            ['text' => '✅ Set Manual Berhasil', 'callback_data' => "m_po_okm_{$h12}_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'primary'],
            ['text' => '❌ Batal & Refund',      'callback_data' => "m_po_nom_{$h12}_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'danger']
        ];
    }
    $kb[] = [['text' => '🔍 Cek Status & Respon Pusat (JSON)', 'callback_data' => "m_po_chk_{$h12}_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'primary']];
    $kb[] = [['text' => '🔙 Kembali ke Antrean PO', 'callback_data' => "m_po_l_{$backStatus}_{$backDate}_{$backPage}", 'style' => 'primary']];
    return [$text, $kb];
}

// ========================================================================
// 7. PROTEKSI GET (DIAGNOSTIK ADMIN)
// ========================================================================
$teleCfg  = st_get_tele_config();
$botToken = $teleCfg['bot_token'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $headers      = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_UPPER) : [];
    $sessionToken = trim((string)($headers['X-SESSION-TOKEN'] ?? ($_GET['session_token'] ?? '')));

    if (!st_is_web_admin($sessionToken)) {
        http_response_code(403);
        echo json_encode(['status' => false, 'message' => 'Akses Ditolak: Endpoint ini diproteksi khusus webhook resmi Telegram.']);
        exit;
    }

    header('Content-Type: text/html; charset=utf-8');
    $webhookInfo = st_call_telegram('getWebhookInfo', [], $botToken);
    $maskedToken = !empty($botToken) ? (substr($botToken, 0, 8) . '...' . substr($botToken, -5)) : 'Belum diatur';
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Status Webhook Telegram - dompul.shop Admin</title>
        <style>
            body { background: #080d1a; color: #f8fafc; font-family: monospace; padding: 20px; line-height: 1.5; }
            .card { background: #111b2e; border: 1.5px solid #1e293b; border-radius: 12px; padding: 18px; margin-bottom: 20px; }
            h2 { color: #38bdf8; margin-top: 0; font-size: 16px; border-bottom: 1px solid #1e293b; padding-bottom: 8px; }
            pre { background: #040810; padding: 14px; border-radius: 8px; overflow-x: auto; color: #34d399; font-size: 11px; border: 1px solid #1e293b; }
        </style>
    </head>
    <body>
        <div class="card">
            <h2>🩺 STATUS WEBHOOK TELEGRAM ADMIN COMMAND CENTER</h2>
            <p>Bot Token: <code><?= st_esc($maskedToken) ?></code> | Chat ID: <code><?= st_esc($teleCfg['chat_id']) ?></code> | Admin User IDs: <code><?= st_esc(implode(', ', $teleCfg['admin_user_ids']) ?: '(Belum diset)') ?></code></p>
            <pre><?= st_esc(json_encode($webhookInfo, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ========================================================================
// 8. ROUTER UPDATE TELEGRAM (MESSAGE & CALLBACK QUERY)
// ========================================================================
$rawInput = file_get_contents('php://input');
$update   = json_decode($rawInput, true);

if (!$update || !is_array($update) || empty($botToken)) {
    echo json_encode(['status' => true]);
    exit;
}

// ------------------------------------------------------------------------
// A. HANDLER PESAN MASUK (PERINTAH, TOMBOL KEYBOARD BAWAH & INPUT TEKS)
// ------------------------------------------------------------------------
if (isset($update['message'])) {
    $msg      = $update['message'];
    $chatId   = (string)($msg['chat']['id'] ?? '');
    $threadId = (int)($msg['message_thread_id'] ?? 0);
    $msgId    = (int)($msg['message_id'] ?? 0);
    $fromId   = (string)($msg['from']['id'] ?? '');
    $fromUser = (string)($msg['from']['username'] ?? $msg['from']['first_name'] ?? 'Admin');
    $text     = trim((string)($msg['text'] ?? ''));

    if ($text === '' || $chatId === '') {
        echo json_encode(['status' => true]);
        exit;
    }

    if (preg_match('/^\/id(?:@\w+)?$/i', $text)) {
        $pl = [
            'chat_id'    => $chatId,
            'parse_mode' => 'HTML',
            'text'       => "🪪 <b>INFORMASI ID TELEGRAM ANDA</b>\n\n"
                          . "👤 <b>User ID Anda:</b> <code>" . st_esc($fromId) . "</code>\n"
                          . "💬 <b>Chat ID ini:</b> <code>" . st_esc($chatId) . "</code>"
                          . ($threadId > 0 ? "\n🧵 <b>Topic ID:</b> <code>{$threadId}</code>" : '') . "\n\n"
                          . "<i>Salin User ID di atas ke Panel Admin → Pengaturan → Bot Telegram → Telegram User ID Admin.</i>",
            'reply_markup' => st_notif_del_markup()
        ];
        if ($threadId > 0) $pl['message_thread_id'] = $threadId;
        st_call_telegram('sendMessage', $pl, $botToken);
        echo json_encode(['status' => true]);
        exit;
    }

    if (!st_is_admin_user($fromId, $chatId, $teleCfg)) {
        if (preg_match('/^\/(start|menu)(?:@\w+)?$/i', $text)) {
            $pl = [
                'chat_id'    => $chatId,
                'parse_mode' => 'HTML',
                'text'       => "⛔ <b>Akses Ditolak</b>\nUser ID Anda (<code>" . st_esc($fromId) . "</code>) tidak terdaftar sebagai Admin."
            ];
            if ($threadId > 0) $pl['message_thread_id'] = $threadId;
            st_call_telegram('sendMessage', $pl, $botToken);
        }
        echo json_encode(['status' => true]);
        exit;
    }

    $menuMap = [
        'verifikasi' => (stripos($text, 'Verifikasi Akun') !== false),
        'topup'      => (stripos($text, 'Topup Saldo') !== false),
        'qris'       => (stripos($text, 'Kasir QRIS') !== false),
        'addsaldo'   => (stripos($text, 'Tambah Saldo') !== false),
        'darurat'    => (stripos($text, 'Antrean Darurat') !== false),
        'po'         => (stripos($text, 'Antrean PO') !== false),
        'dash'       => (stripos($text, 'Ringkasan') !== false || preg_match('/^\/(start|menu)(?:@\w+)?$/i', $text))
    ];

    $matchedMenu = null;
    foreach ($menuMap as $mk => $hit) {
        if ($hit) { $matchedMenu = $mk; break; }
    }

    if ($matchedMenu !== null) {
        st_set_input_mode($chatId, $threadId, null);

        if ($matchedMenu === 'dash') {
            list($body, $kb) = st_build_dashboard_view($teleCfg);
            st_send_panel_screen($chatId, $threadId, $botToken, 'PANEL KONTROL ADMIN', $body, $kb, $msgId);
        } elseif ($matchedMenu === 'verifikasi') {
            list($body, $kb) = st_build_verify_list('pending', 1);
            st_send_panel_screen($chatId, $threadId, $botToken, 'MENU: VERIFIKASI AKUN', $body, $kb, $msgId);
        } elseif ($matchedMenu === 'topup') {
            list($body, $kb) = st_build_topup_list(false, 'PENDING', 'today', 1);
            st_send_panel_screen($chatId, $threadId, $botToken, 'MENU: TOPUP SALDO', $body, $kb, $msgId);
        } elseif ($matchedMenu === 'qris') {
            list($body, $kb) = st_build_topup_list(true, 'PENDING', 'today', 1);
            st_send_panel_screen($chatId, $threadId, $botToken, 'MENU: KASIR QRIS TOKO', $body, $kb, $msgId);
        } elseif ($matchedMenu === 'addsaldo') {
            $s = st_get_scope($chatId, $threadId);
            $s['add_saldo'] = ['amount' => 0, 'search' => ''];
            st_save_scope($chatId, $threadId, $s);
            list($body, $kb) = st_build_add_saldo_amount_view();
            st_send_panel_screen($chatId, $threadId, $botToken, 'MENU: TAMBAH SALDO USER', $body, $kb, $msgId);
            st_set_input_mode($chatId, $threadId, ['type' => 'add_saldo_amount']);
        } elseif ($matchedMenu === 'darurat') {
            list($body, $kb) = st_build_emergency_list('PENDING', 1);
            st_send_panel_screen($chatId, $threadId, $botToken, 'MENU: ANTREAN DARURAT', $body, $kb, $msgId);
        } elseif ($matchedMenu === 'po') {
            list($body, $kb) = st_build_po_list('PENDING', 'all', 1);
            st_send_panel_screen($chatId, $threadId, $botToken, 'MENU: ANTREAN PO XLA', $body, $kb, $msgId);
        }
        echo json_encode(['status' => true]);
        exit;
    }

    $scope = st_get_scope($chatId, $threadId);
    $im    = $scope['input_mode'] ?? null;

    if (is_array($im) && !empty($im['type'])) {
        st_call_telegram('deleteMessage', ['chat_id' => $chatId, 'message_id' => $msgId], $botToken);
        $menuMsgId = $scope['menu_msg_id'] ?? null;

        if ($im['type'] === 'add_saldo_amount') {
            $nom = (int)preg_replace('/\D+/', '', $text);
            if ($nom < 100) {
                list($body, $kb) = st_build_add_saldo_amount_view();
                $body = "⚠️ <i>Nominal tidak valid. Masukkan angka minimal Rp 100.</i>\n\n" . $body;
                st_edit_or_send_menu($chatId, $threadId, $menuMsgId, $botToken, $body, $kb);
            } else {
                $scope['add_saldo']['amount'] = $nom;
                $scope['add_saldo']['search'] = '';
                $scope['input_mode'] = null;
                st_save_scope($chatId, $threadId, $scope);
                list($body, $kb) = st_build_add_saldo_users_view($nom, '', 1);
                st_edit_or_send_menu($chatId, $threadId, $menuMsgId, $botToken, $body, $kb);
            }
        } elseif ($im['type'] === 'add_saldo_search') {
            $amt = (int)($scope['add_saldo']['amount'] ?? 0);
            $scope['add_saldo']['search'] = $text;
            $scope['input_mode'] = null;
            st_save_scope($chatId, $threadId, $scope);
            list($body, $kb) = st_build_add_saldo_users_view($amt, $text, 1);
            st_edit_or_send_menu($chatId, $threadId, $menuMsgId, $botToken, $body, $kb);
        } elseif ($im['type'] === 'emg_sn') {
            st_set_input_mode($chatId, $threadId, null);
            $d = $im['data'] ?? [];
            $res = st_execute_emg_manual_ok($d['h12'] ?? '', $text, $fromUser, $botToken);
            $msgHtml = !empty($res['ok']) ? $res['html'] : ('❌ ' . st_esc($res['msg'] ?? 'Gagal'));
            st_edit_or_send_menu($chatId, $threadId, $menuMsgId, $botToken, $msgHtml, [[['text' => '🔙 Kembali ke Antrean Darurat', 'callback_data' => 'm_em_l_' . ($d['st'] ?? 'PENDING') . '_' . ($d['pg'] ?? 1), 'style' => 'primary']]]);
        } elseif ($im['type'] === 'emg_reason') {
            st_set_input_mode($chatId, $threadId, null);
            $d = $im['data'] ?? [];
            $res = st_execute_emg_refund($d['h12'] ?? '', $text, $fromUser, $botToken);
            $msgHtml = !empty($res['ok']) ? $res['html'] : ('❌ ' . st_esc($res['msg'] ?? 'Gagal'));
            st_edit_or_send_menu($chatId, $threadId, $menuMsgId, $botToken, $msgHtml, [[['text' => '🔙 Kembali ke Antrean Darurat', 'callback_data' => 'm_em_l_' . ($d['st'] ?? 'PENDING') . '_' . ($d['pg'] ?? 1), 'style' => 'primary']]]);
        } elseif ($im['type'] === 'po_rsku') {
            st_set_input_mode($chatId, $threadId, null);
            $d   = $im['data'] ?? [];
            $sku = strtoupper(preg_replace('/[^a-zA-Z0-9_\-]/', '', $text));
            $po  = st_find_po_by_hash($d['h12'] ?? '');
            if ($po && $sku !== '') {
                $r = st_call_preorder_api('admin_run', ['ref_id' => $po['ref_id'], 'override_kode' => $sku], false);
                $banner = (!empty($r['status']) && strtoupper((string)($r['po_status'] ?? '')) === 'BERHASIL')
                    ? "✅ <b>RUN SKU [{$sku}] SUKSES!</b>\nSN: <code>" . st_esc($r['sn'] ?? '-') . "</code>"
                    : "⚠️ <b>Hasil RUN SKU [{$sku}]:</b> " . st_esc($r['message'] ?? 'Belum berhasil');
                list($body, $kb) = st_build_po_detail($d['h12'], $d['st'] ?? 'PENDING', $d['dt'] ?? 'all', $d['pg'] ?? 1, $banner);
                st_edit_or_send_menu($chatId, $threadId, $menuMsgId, $botToken, $body, $kb);
            }
        } elseif ($im['type'] === 'po_sn') {
            st_set_input_mode($chatId, $threadId, null);
            $d  = $im['data'] ?? [];
            $po = st_find_po_by_hash($d['h12'] ?? '');
            if ($po) {
                $r = st_call_preorder_api('admin_manual_status', ['ref_id' => $po['ref_id'], 'new_status' => 'BERHASIL', 'new_sn' => $text], false);
                $banner = !empty($r['status']) ? "✅ <b>PO Diset BERHASIL</b> (SN: <code>" . st_esc($text) . "</code>)" : ('❌ ' . st_esc($r['message'] ?? 'Gagal'));
                list($body, $kb) = st_build_po_detail($d['h12'], $d['st'] ?? 'PENDING', $d['dt'] ?? 'all', $d['pg'] ?? 1, $banner);
                st_edit_or_send_menu($chatId, $threadId, $menuMsgId, $botToken, $body, $kb);
            }
        } elseif ($im['type'] === 'po_reason') {
            st_set_input_mode($chatId, $threadId, null);
            $d  = $im['data'] ?? [];
            $po = st_find_po_by_hash($d['h12'] ?? '');
            if ($po) {
                $r = st_call_preorder_api('admin_cancel', ['ref_id' => $po['ref_id'], 'alasan' => $text], false);
                $banner = !empty($r['status']) ? "❌ <b>PO Dibatalkan & Refund</b>\nAlasan: " . st_esc($text) : ('⚠️ ' . st_esc($r['message'] ?? 'Gagal'));
                list($body, $kb) = st_build_po_detail($d['h12'], $d['st'] ?? 'PENDING', $d['dt'] ?? 'all', $d['pg'] ?? 1, $banner);
                st_edit_or_send_menu($chatId, $threadId, $menuMsgId, $botToken, $body, $kb);
            }
        }
    }

    echo json_encode(['status' => true]);
    exit;
}

// ------------------------------------------------------------------------
// B. HANDLER CALLBACK QUERY (NOTIFIKASI REAL-TIME & MENU INTERAKTIF)
// ------------------------------------------------------------------------
if (isset($update['callback_query'])) {
    $cb       = $update['callback_query'];
    $cbId     = (string)($cb['id'] ?? '');
    $msg      = $cb['message'] ?? [];
    $chatId   = (string)($msg['chat']['id'] ?? '');
    $threadId = (int)($msg['message_thread_id'] ?? 0);
    $msgId    = (int)($msg['message_id'] ?? 0);
    $cbData   = (string)($cb['data'] ?? '');
    $fromId   = (string)($cb['from']['id'] ?? '');
    $fromUser = (string)($cb['from']['username'] ?? $cb['from']['first_name'] ?? 'Admin');

    if (!st_is_admin_user($fromId, $chatId, $teleCfg)) {
        st_call_telegram('answerCallbackQuery', [
            'callback_query_id' => $cbId,
            'text'              => "⛔ Akses ditolak! User ID Anda ({$fromId}) bukan Admin.",
            'show_alert'        => true
        ], $botToken);
        echo json_encode(['status' => true]);
        exit;
    }

    $ack = function($text = '⚡ Diproses...', $alert = false) use ($cbId, $botToken) {
        st_call_telegram('answerCallbackQuery', [
            'callback_query_id' => $cbId,
            'text'              => mb_substr((string)$text, 0, 190, 'UTF-8'),
            'show_alert'        => $alert
        ], $botToken);
    };

    if ($cbData === 'notif_del') {
        $ack('🗑️ Notifikasi dihapus');
        if ($msgId > 0) {
            st_call_telegram('deleteMessage', ['chat_id' => $chatId, 'message_id' => $msgId], $botToken);
        }
        echo json_encode(['status' => true]);
        exit;
    }

    if (strpos($cbData, 'topup_') === 0) {
        $actType = ''; $chosenRole = ''; $topupId = '';
        if (strpos($cbData, 'topup_acts_seller_') === 0) {
            $actType = 'accept'; $chosenRole = 'seller'; $topupId = trim(substr($cbData, strlen('topup_acts_seller_')));
        } elseif (strpos($cbData, 'topup_acts_reseller_') === 0) {
            $actType = 'accept'; $chosenRole = 'reseller'; $topupId = trim(substr($cbData, strlen('topup_acts_reseller_')));
        } else {
            $parts   = explode('_', $cbData, 3);
            $actType = strtolower($parts[1] ?? '');
            $topupId = trim($parts[2] ?? '');
        }

        $res = st_execute_topup_action($topupId, $actType, $chosenRole, $fromUser, $botToken, $chatId);
        $ack($res['msg'] ?? 'Selesai', !$res['ok']);
        if (!empty($res['ok']) && $msgId > 0) {
            st_call_telegram('editMessageText', [
                'chat_id' => $chatId, 'message_id' => $msgId, 'parse_mode' => 'HTML',
                'text' => $res['html'], 'reply_markup' => st_notif_del_markup()
            ], $botToken);
        } elseif (!empty($res['already']) && $msgId > 0) {
            st_call_telegram('editMessageReplyMarkup', [
                'chat_id' => $chatId, 'message_id' => $msgId, 'reply_markup' => st_notif_del_markup()
            ], $botToken);
        }
        echo json_encode(['status' => true]);
        exit;
    }

    if (strpos($cbData, 'emg_') === 0) {
        $parts   = explode('_', $cbData, 3);
        $actType = strtolower($parts[1] ?? '');
        $refid   = trim($parts[2] ?? '');

        if ($actType === 'retry') {
            $res = st_execute_emg_retry($refid, $fromUser, $botToken);
            $ack($res['msg'] ?? 'Selesai', true);
            if (!empty($res['ok']) && $msgId > 0) {
                st_call_telegram('editMessageText', [
                    'chat_id' => $chatId, 'message_id' => $msgId, 'parse_mode' => 'HTML',
                    'text' => $res['html'], 'reply_markup' => st_notif_del_markup()
                ], $botToken);
            } elseif (!empty($res['already']) && $msgId > 0) {
                st_call_telegram('editMessageReplyMarkup', [
                    'chat_id' => $chatId, 'message_id' => $msgId, 'reply_markup' => st_notif_del_markup()
                ], $botToken);
            }
        } elseif ($actType === 'refund') {
            $res = st_execute_emg_refund($refid, 'Dibatalkan oleh Admin via Telegram', $fromUser, $botToken);
            $ack($res['msg'] ?? 'Selesai', true);
            if (!empty($res['ok']) && $msgId > 0) {
                st_call_telegram('editMessageText', [
                    'chat_id' => $chatId, 'message_id' => $msgId, 'parse_mode' => 'HTML',
                    'text' => $res['html'], 'reply_markup' => st_notif_del_markup()
                ], $botToken);
            }
        } elseif ($actType === 'ok') {
            $res = st_execute_emg_manual_ok($refid, '', $fromUser, $botToken);
            $ack($res['msg'] ?? 'Selesai', true);
            if (!empty($res['ok']) && $msgId > 0) {
                st_call_telegram('editMessageText', [
                    'chat_id' => $chatId, 'message_id' => $msgId, 'parse_mode' => 'HTML',
                    'text' => $res['html'], 'reply_markup' => st_notif_del_markup()
                ], $botToken);
            }
        }
        echo json_encode(['status' => true]);
        exit;
    }

    if (strpos($cbData, 'po_') === 0) {
        $parts   = explode('_', $cbData, 3);
        $actType = strtolower($parts[1] ?? '');
        $refid   = trim($parts[2] ?? '');

        if ($actType === 'run') {
            $r = st_call_preorder_api('admin_run', ['ref_id' => $refid], false);
            $isOk = !empty($r['status']) && strtoupper((string)($r['po_status'] ?? '')) === 'BERHASIL';
            $ack($isOk ? ('✅ RUN Sukses! SN: ' . ($r['sn'] ?? '-')) : ('⚠️ ' . ($r['message'] ?? 'Belum berhasil')), true);
            if ($isOk && $msgId > 0) {
                st_call_telegram('editMessageText', [
                    'chat_id' => $chatId, 'message_id' => $msgId, 'parse_mode' => 'HTML',
                    'text' => "✅ <b>PRE-ORDER XLA BERHASIL DI-RUN!</b>\n\n🆔 <b>RefID:</b> <code>" . st_esc($refid) . "</code>\n🏷️ <b>SN:</b> <code>" . st_esc($r['sn'] ?? '-') . "</code>\n👮 <b>Eksekutor:</b> @" . st_esc($fromUser) . "\n🕒 <b>Waktu:</b> " . date('d M Y H:i:s'),
                    'reply_markup' => st_notif_del_markup()
                ], $botToken);
            }
        } elseif ($actType === 'chk') {
            $r = st_call_preorder_api('admin_check_status', ['ref_id' => $refid], false);
            $ack('Status: ' . ($r['message'] ?? json_encode($r)), true);
        } elseif ($actType === 'cancel') {
            $r = st_call_preorder_api('admin_cancel', ['ref_id' => $refid, 'alasan' => 'Dibatalkan Admin via Telegram'], false);
            $ack(!empty($r['status']) ? '❌ PO Dibatalkan & Refund' : ('⚠️ ' . ($r['message'] ?? 'Gagal')), true);
            if (!empty($r['status']) && $msgId > 0) {
                st_call_telegram('editMessageText', [
                    'chat_id' => $chatId, 'message_id' => $msgId, 'parse_mode' => 'HTML',
                    'text' => "❌ <b>PRE-ORDER XLA DIBATALKAN & REFUND</b>\n\n🆔 <b>RefID:</b> <code>" . st_esc($refid) . "</code>\n👮 <b>Admin:</b> @" . st_esc($fromUser) . "\n🕒 <b>Waktu:</b> " . date('d M Y H:i:s'),
                    'reply_markup' => st_notif_del_markup()
                ], $botToken);
            }
        }
        echo json_encode(['status' => true]);
        exit;
    }

    $ack('⚡ Memuat...');
    st_set_input_mode($chatId, $threadId, null);

    if ($cbData === 'm_dash') {
        list($body, $kb) = st_build_dashboard_view($teleCfg);
        st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        echo json_encode(['status' => true]); exit;
    }

    if (strpos($cbData, 'm_ver_') === 0) {
        $p = explode('_', $cbData);
        $sub = $p[2] ?? 'l';
        if ($sub === 'l') {
            list($body, $kb) = st_build_verify_list($p[3] ?? 'pending', (int)($p[4] ?? 1));
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($sub === 'd') {
            list($body, $kb) = st_build_verify_detail($p[3] ?? '', $p[4] ?? 'pending', (int)($p[5] ?? 1));
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif (in_array($sub, ['s', 'r', 'k', 'x'], true)) {
            $uid = $p[3] ?? ''; $bf = $p[4] ?? 'pending'; $bp = (int)($p[5] ?? 1);
            $dir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($uid) : null;
            $u   = ($dir && function_exists('read_user_from_dir')) ? read_user_from_dir($dir) : null;
            $banner = '';
            if ($u && $dir) {
                if ($sub === 's' || $sub === 'r') {
                    $role = ($sub === 's') ? 'seller' : 'reseller';
                    if (function_exists('activate_user_account')) activate_user_account($uid, $role);
                    $banner = "✅ <b>Berhasil diverifikasi sebagai " . strtoupper($role) . "!</b>\n━━━━━━━━━━━━━━━━━━\n";
                } elseif ($sub === 'k') {
                    $oldKey = $u['api_key'] ?? '';
                    $newKey = 'dt17_' . bin2hex(random_bytes(16));
                    $u['api_key'] = $newKey; $u['verified'] = true; $u['status'] = 'active';
                    if (!empty($oldKey) && function_exists('get_index_dir')) @unlink(get_index_dir('api_keys') . '/' . md5(trim($oldKey)) . '.json');
                    write_user_to_dir($dir, $u);
                    $banner = "🔑 <b>API Key baru diterbitkan!</b>\n━━━━━━━━━━━━━━━━━━\n";
                } elseif ($sub === 'x') {
                    $oldKey = $u['api_key'] ?? '';
                    $u['api_key'] = ''; $u['verified'] = false; $u['status'] = 'pending';
                    if (!empty($oldKey) && function_exists('get_index_dir')) @unlink(get_index_dir('api_keys') . '/' . md5(trim($oldKey)) . '.json');
                    write_user_to_dir($dir, $u);
                    $banner = "🚫 <b>Verifikasi & API Key telah dicabut.</b>\n━━━━━━━━━━━━━━━━━━\n";
                }
            }
            list($body, $kb) = st_build_verify_detail($uid, $bf, $bp);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $banner . $body, $kb);
        }
        echo json_encode(['status' => true]); exit;
    }

    if (strpos($cbData, 'm_tp_') === 0 || strpos($cbData, 'm_qr_') === 0) {
        $isQr = (strpos($cbData, 'm_qr_') === 0);
        $p    = explode('_', $cbData);
        $sub  = $p[2] ?? 'l';
        if ($sub === 'l') {
            list($body, $kb) = st_build_topup_list($isQr, $p[3] ?? 'PENDING', $p[4] ?? 'today', (int)($p[5] ?? 1));
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($sub === 'd') {
            $tpId = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bd = $p[5] ?? 'today'; $bp = (int)($p[6] ?? 1);
            list($body, $kb) = st_build_topup_detail($isQr, $tpId, $bs, $bd, $bp);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif (in_array($sub, ['ok', 'no', 'sel', 'res'], true)) {
            $tpId = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bd = $p[5] ?? 'today'; $bp = (int)($p[6] ?? 1);
            $act  = ($sub === 'no') ? 'reject' : 'accept';
            $role = ($sub === 'sel') ? 'seller' : (($sub === 'res') ? 'reseller' : '');
            $res  = st_execute_topup_action($tpId, $act, $role, $fromUser, $botToken, $chatId);
            $banner = (!empty($res['ok']) ? $res['msg'] : ('⚠️ ' . ($res['msg'] ?? 'Gagal'))) . "\n━━━━━━━━━━━━━━━━━━\n";
            list($body, $kb) = st_build_topup_detail($isQr, $tpId, $bs, $bd, $bp);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, "<b>" . st_esc($banner) . "</b>" . $body, $kb);
        }
        echo json_encode(['status' => true]); exit;
    }

    if (strpos($cbData, 'm_sal_') === 0) {
        $s = st_get_scope($chatId, $threadId);
        if ($cbData === 'm_sal_start') {
            $s['add_saldo'] = ['amount' => 0, 'search' => ''];
            st_save_scope($chatId, $threadId, $s);
            st_set_input_mode($chatId, $threadId, ['type' => 'add_saldo_amount']);
            list($body, $kb) = st_build_add_saldo_amount_view();
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif (strpos($cbData, 'm_sal_amt_') === 0) {
            $amt = (int)substr($cbData, strlen('m_sal_amt_'));
            $s['add_saldo']['amount'] = $amt;
            $s['add_saldo']['search'] = '';
            st_save_scope($chatId, $threadId, $s);
            list($body, $kb) = st_build_add_saldo_users_view($amt, '', 1);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($cbData === 'm_sal_find') {
            $amt = (int)($s['add_saldo']['amount'] ?? 0);
            st_set_input_mode($chatId, $threadId, ['type' => 'add_saldo_search']);
            st_edit_or_send_menu(
                $chatId, $threadId, $msgId, $botToken,
                "🔍 <b>CARI USER TUJUAN</b>\nNominal: <b>" . st_rp($amt) . "</b>\n\nSilakan <b>ketik username, nomor WA, atau email user</b> di chat:",
                [[['text' => '🔙 Batal Cari', 'callback_data' => 'm_sal_p_1', 'style' => 'primary']]]
            );
        } elseif ($cbData === 'm_sal_clrfind') {
            $s['add_saldo']['search'] = '';
            st_save_scope($chatId, $threadId, $s);
            list($body, $kb) = st_build_add_saldo_users_view((int)($s['add_saldo']['amount'] ?? 0), '', 1);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif (strpos($cbData, 'm_sal_p_') === 0) {
            $pg = (int)substr($cbData, strlen('m_sal_p_'));
            list($body, $kb) = st_build_add_saldo_users_view((int)($s['add_saldo']['amount'] ?? 0), (string)($s['add_saldo']['search'] ?? ''), $pg);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif (strpos($cbData, 'm_sal_u_') === 0) {
            $uid = substr($cbData, strlen('m_sal_u_'));
            list($body, $kb) = st_build_add_saldo_wallet_view((int)($s['add_saldo']['amount'] ?? 0), $uid);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif (strpos($cbData, 'm_sal_go_') === 0) {
            $parts  = explode('_', $cbData, 5);
            $wallet = $parts[3] ?? 'akrab';
            $uid    = $parts[4] ?? '';
            $amt    = (int)($s['add_saldo']['amount'] ?? 0);
            $dir    = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($uid) : null;
            $uBefore = ($dir && function_exists('read_user_from_dir')) ? read_user_from_dir($dir) : null;

            if (!$uBefore || $amt <= 0) {
                st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, "❌ Gagal: Data user atau nominal tidak valid.", [[['text' => '🔄 Ulangi', 'callback_data' => 'm_sal_start', 'style' => 'primary']]]);
            } else {
                $wField = ($wallet === 'api2') ? 'saldo_api2' : (($wallet === 'ppob') ? 'saldo_ppob' : 'saldo_akrab');
                $wLabel = ($wallet === 'api2') ? 'API 2 (KaJe)' : (($wallet === 'ppob') ? 'API 4 (PPOB)' : 'API 1 (Akrab)');
                $beforeVal = ($wField === 'saldo_akrab') ? (int)($uBefore['saldo_akrab'] ?? $uBefore['saldo'] ?? 0) : (int)($uBefore[$wField] ?? 0);
                $refId = 'TP-ADM-' . date('YmdHis') . rand(10, 99);

                if (function_exists('ledger_topup')) {
                    ledger_topup($uid, $amt, [
                        'refid' => $refId, 'wallet' => $wallet, 'kode_produk' => 'SALDO',
                        'target' => 'TAMBAH SALDO ADMIN', 'server' => 'TOPUP SALDO', 'status' => 'BERHASIL',
                        'catatan' => "Penambahan saldo langsung oleh Admin @{$fromUser} via Bot Telegram ({$wLabel})",
                        'admin' => $fromUser
                    ]);
                } elseif (function_exists('add_user_balance')) {
                    add_user_balance($uid, $amt, $wallet === 'api2' ? 'api2' : ($wallet === 'ppob' ? 'api4' : 'api1'), $wallet);
                }

                if (function_exists('save_user_transaction')) {
                    save_user_transaction($uid, [
                        'trx_id' => $refId, 'user_id' => $uid, 'username' => $uBefore['username'] ?? '',
                        'nomorwa' => $uBefore['nomorwa'] ?? '', 'refid_h2h' => $refId, 'refid_pusat' => $refId,
                        'server' => 'systele.php', 'server_code' => 'TOPUP SALDO', 'server_name' => 'Tambah Saldo Admin',
                        'wallet_used' => $wallet, 'kode_produk' => 'SALDO', 'target' => 'BOT ADMIN',
                        'harga' => $amt, 'total_transfer' => $amt, 'status' => 'BERHASIL',
                        'sn' => "Ditambahkan Admin (@{$fromUser})", 'message' => "Saldo {$wLabel} ditambah via Bot Telegram Admin",
                        'status_override' => true, 'created_at' => date('Y-m-d H:i:s')
                    ]);
                }

                $uAfter   = read_user_from_dir($dir);
                $afterVal = ($wField === 'saldo_akrab') ? (int)($uAfter['saldo_akrab'] ?? $uAfter['saldo'] ?? 0) : (int)($uAfter[$wField] ?? 0);
                $s1Now    = (int)($uAfter['saldo_akrab'] ?? $uAfter['saldo'] ?? 0);
                $s2Now    = (int)($uAfter['saldo_api2'] ?? 0);
                $s4Now    = (int)($uAfter['saldo_ppob'] ?? 0);

                $resHtml = "✅ <b>SALDO USER BERHASIL DITAMBAHKAN!</b>\n"
                         . "━━━━━━━━━━━━━━━━━━\n"
                         . "👤 <b>User:</b> <b>" . st_esc($uAfter['username'] ?? '-') . "</b>\n"
                         . "💼 <b>Dompet Tujuan:</b> {$wLabel}\n"
                         . "➕ <b>Ditambahkan:</b> <b>+" . st_rp($amt) . "</b>\n"
                         . "📉 <b>Saldo Awal:</b> " . st_rp($beforeVal) . "\n"
                         . "📈 <b>Saldo Akhir:</b> <b>" . st_rp($afterVal) . "</b>\n"
                         . "🆔 <b>RefID:</b> <code>{$refId}</code>\n"
                         . "━━━━━━━━━━━━━━━━━━\n"
                         . "📊 <b>Status Saldo User Terbaru:</b>\n"
                         . "• API 1 (Akrab): <b>" . st_rp($s1Now) . "</b>\n"
                         . "• API 2 (KaJe): <b>" . st_rp($s2Now) . "</b>\n"
                         . "• API 4 (PPOB): <b>" . st_rp($s4Now) . "</b>\n"
                         . "🕒 <i>" . date('d M Y H:i:s') . " WIB · oleh @" . st_esc($fromUser) . "</i>";

                $s['add_saldo'] = ['amount' => 0, 'search' => ''];
                st_save_scope($chatId, $threadId, $s);
                st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $resHtml, [
                    [['text' => '➕ Tambah Saldo User Lain', 'callback_data' => 'm_sal_start', 'style' => 'success']],
                    [['text' => '📊 Kembali ke Ringkasan',   'callback_data' => 'm_dash',      'style' => 'primary']]
                ]);
            }
        }
        echo json_encode(['status' => true]); exit;
    }

    if (strpos($cbData, 'm_em_') === 0) {
        $p = explode('_', $cbData);
        $sub = $p[2] ?? 'l';
        if ($sub === 'l') {
            list($body, $kb) = st_build_emergency_list($p[3] ?? 'PENDING', (int)($p[4] ?? 1));
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($sub === 'tog') {
            if (function_exists('get_emergency_config') && function_exists('save_emergency_config')) {
                $cfg = get_emergency_config();
                $cfg['enabled']    = empty($cfg['enabled']);
                $cfg['updated_at'] = date('Y-m-d H:i:s');
                $cfg['updated_by'] = $fromUser;
                save_emergency_config($cfg);
            }
            list($body, $kb) = st_build_emergency_list($p[3] ?? 'PENDING', (int)($p[4] ?? 1));
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($sub === 'd') {
            list($body, $kb) = st_build_emergency_detail($p[3] ?? '', $p[4] ?? 'PENDING', (int)($p[5] ?? 1));
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($sub === 'r') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bp = (int)($p[5] ?? 1);
            $res = st_execute_emg_retry($h12, $fromUser, $botToken);
            $banner = "<b>" . st_esc($res['msg'] ?? 'Selesai') . "</b>\n━━━━━━━━━━━━━━━━━━\n";
            list($body, $kb) = st_build_emergency_detail($h12, $bs, $bp);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $banner . $body, $kb);
        } elseif ($sub === 'okm') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bp = (int)($p[5] ?? 1);
            st_set_input_mode($chatId, $threadId, ['type' => 'emg_sn', 'data' => ['h12' => $h12, 'st' => $bs, 'pg' => $bp]]);
            st_edit_or_send_menu(
                $chatId, $threadId, $msgId, $botToken,
                "✅ <b>SET BERHASIL MANUAL (DARURAT)</b>\n\nKetik <b>SN manual</b> di chat (opsional), atau klik tombol di bawah untuk langsung pakai SN otomatis:",
                [
                    [['text' => '⚡ Langsung Berhasil (SN Otomatis)', 'callback_data' => "m_em_ok0_{$h12}_{$bs}_{$bp}", 'style' => 'success']],
                    [['text' => '🔙 Batal', 'callback_data' => "m_em_d_{$h12}_{$bs}_{$bp}", 'style' => 'primary']]
                ]
            );
        } elseif ($sub === 'ok0') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bp = (int)($p[5] ?? 1);
            $res = st_execute_emg_manual_ok($h12, '', $fromUser, $botToken);
            list($body, $kb) = st_build_emergency_detail($h12, $bs, $bp);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, "<b>" . st_esc($res['msg'] ?? '') . "</b>\n━━━━━━━━━━━━━━━━━━\n" . $body, $kb);
        } elseif ($sub === 'nom') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bp = (int)($p[5] ?? 1);
            st_set_input_mode($chatId, $threadId, ['type' => 'emg_reason', 'data' => ['h12' => $h12, 'st' => $bs, 'pg' => $bp]]);
            st_edit_or_send_menu(
                $chatId, $threadId, $msgId, $botToken,
                "❌ <b>BATAL & REFUND ANTREAN DARURAT</b>\n\nKetik <b>alasan pembatalan</b> di chat (opsional), atau klik tombol di bawah untuk langsung refund:",
                [
                    [['text' => '⚡ Langsung Batal & Refund', 'callback_data' => "m_em_no0_{$h12}_{$bs}_{$bp}", 'style' => 'danger']],
                    [['text' => '🔙 Kembali', 'callback_data' => "m_em_d_{$h12}_{$bs}_{$bp}", 'style' => 'primary']]
                ]
            );
        } elseif ($sub === 'no0') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bp = (int)($p[5] ?? 1);
            $res = st_execute_emg_refund($h12, '', $fromUser, $botToken);
            list($body, $kb) = st_build_emergency_detail($h12, $bs, $bp);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, "<b>" . st_esc($res['msg'] ?? '') . "</b>\n━━━━━━━━━━━━━━━━━━\n" . $body, $kb);
        }
        echo json_encode(['status' => true]); exit;
    }

    if (strpos($cbData, 'm_po_') === 0) {
        $p   = explode('_', $cbData);
        $sub = $p[2] ?? 'l';
        if ($sub === 'l') {
            list($body, $kb) = st_build_po_list($p[3] ?? 'PENDING', $p[4] ?? 'all', (int)($p[5] ?? 1));
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($sub === 'd') {
            list($body, $kb) = st_build_po_detail($p[3] ?? '', $p[4] ?? 'PENDING', $p[5] ?? 'all', (int)($p[6] ?? 1));
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($sub === 'run') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bd = $p[5] ?? 'all'; $bp = (int)($p[6] ?? 1);
            $po  = st_find_po_by_hash($h12);
            $banner = '❌ Data PO tidak ditemukan';
            if ($po) {
                $r = st_call_preorder_api('admin_run', ['ref_id' => $po['ref_id'], 'override_kode' => $po['kode'] ?? ''], false);
                $banner = (!empty($r['status']) && strtoupper((string)($r['po_status'] ?? '')) === 'BERHASIL')
                    ? "✅ <b>RUN SUKSES!</b> SN: <code>" . st_esc($r['sn'] ?? '-') . "</code>"
                    : "⚠️ <b>Respon RUN:</b> " . st_esc($r['message'] ?? 'Belum berhasil (status tetap PENDING)');
            }
            list($body, $kb) = st_build_po_detail($h12, $bs, $bd, $bp, $banner);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($sub === 'rsku') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bd = $p[5] ?? 'all'; $bp = (int)($p[6] ?? 1);
            $po  = st_find_po_by_hash($h12);
            $curSku = $po ? ($po['kode'] ?? 'XLA') : 'XLA';
            st_set_input_mode($chatId, $threadId, ['type' => 'po_rsku', 'data' => ['h12' => $h12, 'st' => $bs, 'dt' => $bd, 'pg' => $bp]]);
            st_edit_or_send_menu(
                $chatId, $threadId, $msgId, $botToken,
                "✏️ <b>RUN PO DENGAN GANTI SKU</b>\nSKU saat ini: <code>" . st_esc($curSku) . "</code>\n\nSilakan <b>ketik kode SKU pengganti</b> di chat (contoh: <code>XLA32</code>):",
                [[['text' => '🔙 Batal', 'callback_data' => "m_po_d_{$h12}_{$bs}_{$bd}_{$bp}", 'style' => 'primary']]]
            );
        } elseif ($sub === 'chk') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bd = $p[5] ?? 'all'; $bp = (int)($p[6] ?? 1);
            $po  = st_find_po_by_hash($h12);
            $banner = '❌ Data PO tidak ditemukan';
            if ($po) {
                $r = st_call_preorder_api('admin_check_status', ['ref_id' => $po['ref_id']], false);
                $pretty = json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                if (strlen($pretty) > 1200) $pretty = substr($pretty, 0, 1200) . "\n...(dipotong)";
                $banner = "🔍 <b>CEK STATUS & RESPON SERVER PUSAT</b>\n<pre>" . st_esc($pretty) . "</pre>";
            }
            list($body, $kb) = st_build_po_detail($h12, $bs, $bd, $bp, $banner);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($sub === 'okm') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bd = $p[5] ?? 'all'; $bp = (int)($p[6] ?? 1);
            st_set_input_mode($chatId, $threadId, ['type' => 'po_sn', 'data' => ['h12' => $h12, 'st' => $bs, 'dt' => $bd, 'pg' => $bp]]);
            st_edit_or_send_menu(
                $chatId, $threadId, $msgId, $botToken,
                "✅ <b>SET PO BERHASIL MANUAL</b>\n\nKetik <b>nomor SN</b> di chat (opsional), atau klik tombol di bawah untuk langsung pakai SN otomatis:",
                [
                    [['text' => '⚡ Langsung Berhasil (SN Otomatis)', 'callback_data' => "m_po_ok0_{$h12}_{$bs}_{$bd}_{$bp}", 'style' => 'success']],
                    [['text' => '🔙 Batal', 'callback_data' => "m_po_d_{$h12}_{$bs}_{$bd}_{$bp}", 'style' => 'primary']]
                ]
            );
        } elseif ($sub === 'ok0') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bd = $p[5] ?? 'all'; $bp = (int)($p[6] ?? 1);
            $po  = st_find_po_by_hash($h12);
            $autoSn = 'SN-PO-' . date('YmdHis');
            $banner = '❌ Data PO tidak ditemukan';
            if ($po) {
                $r = st_call_preorder_api('admin_manual_status', ['ref_id' => $po['ref_id'], 'new_status' => 'BERHASIL', 'new_sn' => $autoSn], false);
                $banner = !empty($r['status']) ? "✅ <b>PO Diset BERHASIL</b> (SN: <code>{$autoSn}</code>)" : ('⚠️ ' . st_esc($r['message'] ?? 'Gagal'));
            }
            list($body, $kb) = st_build_po_detail($h12, $bs, $bd, $bp, $banner);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        } elseif ($sub === 'nom') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bd = $p[5] ?? 'all'; $bp = (int)($p[6] ?? 1);
            st_set_input_mode($chatId, $threadId, ['type' => 'po_reason', 'data' => ['h12' => $h12, 'st' => $bs, 'dt' => $bd, 'pg' => $bp]]);
            st_edit_or_send_menu(
                $chatId, $threadId, $msgId, $botToken,
                "❌ <b>BATAL & REFUND PO XLA</b>\n\nKetik <b>alasan pembatalan</b> di chat (opsional), atau klik tombol di bawah untuk langsung batalkan & refund:",
                [
                    [['text' => '⚡ Langsung Batal & Refund', 'callback_data' => "m_po_no0_{$h12}_{$bs}_{$bd}_{$bp}", 'style' => 'danger']],
                    [['text' => '🔙 Kembali', 'callback_data' => "m_po_d_{$h12}_{$bs}_{$bd}_{$bp}", 'style' => 'primary']]
                ]
            );
        } elseif ($sub === 'no0') {
            $h12 = $p[3] ?? ''; $bs = $p[4] ?? 'PENDING'; $bd = $p[5] ?? 'all'; $bp = (int)($p[6] ?? 1);
            $po  = st_find_po_by_hash($h12);
            $banner = '❌ Data PO tidak ditemukan';
            if ($po) {
                $r = st_call_preorder_api('admin_cancel', ['ref_id' => $po['ref_id'], 'alasan' => 'Stok pusat kosong (Admin Telegram)'], false);
                $banner = !empty($r['status']) ? '❌ <b>PO Dibatalkan & Saldo Direfund!</b>' : ('⚠️ ' . st_esc($r['message'] ?? 'Gagal'));
            }
            list($body, $kb) = st_build_po_detail($h12, $bs, $bd, $bp, $banner);
            st_edit_or_send_menu($chatId, $threadId, $msgId, $botToken, $body, $kb);
        }
        echo json_encode(['status' => true]); exit;
    }
}

echo json_encode(['status' => true]);
exit;
