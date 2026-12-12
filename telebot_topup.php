<?php
// api/telebot_topup.php - Dedicated Downline Topup Engine & Dynamic EMVCo QRIS Converter v4.3 (Loading State & Color Button Edition)
// Fitur: Multi-Metode Dinamis, Tiering Biaya Admin, Bot Token Tunggal Bersama, Auto-Delete Notif ~30s,
//        In-Place Loading State Upline (Anti Double-Credit), Tombol Berwarna Bot API 9.4, Pending 3 Jam Anti-Tabrakan & Fix Scanner QRIS
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Jakarta');

// ========================================================================
// 1. HELPER DIREKTORI & PENYIMPANAN TOPUP DOWNLINE
// ========================================================================
function telebot_get_topups_dir($botDir) {
    $dir = $botDir . '/topups';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function telebot_load_all_topups($botDir) {
    $topupsDir = telebot_get_topups_dir($botDir);
    $files = glob($topupsDir . '/*.json');
    $list = [];
    $now = time();

    if (is_array($files)) {
        foreach ($files as $f) {
            $raw = @file_get_contents($f);
            if (!$raw) continue;
            $data = json_decode($raw, true);
            if (!is_array($data)) continue;

            // Auto-Cleanup: Tandai EXPIRED jika pending melewati 3 jam (10.800 detik)
            $createdTime = (int)($data['created_time'] ?? ($data['time'] ?? 0));
            $status = strtoupper(trim((string)($data['status'] ?? 'PENDING')));
            if ($status === 'PENDING' && ($now - $createdTime) >= 10800) {
                $data['status'] = 'EXPIRED';
                $data['updated_at'] = date('Y-m-d H:i:s');
                @file_put_contents($f, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
            }

            $list[] = $data;
        }
    }

    usort($list, function($a, $b) {
        return ((int)($b['created_time'] ?? 0)) - ((int)($a['created_time'] ?? 0));
    });

    return $list;
}

function telebot_save_topup_record($botDir, $topupData) {
    $topupsDir = telebot_get_topups_dir($botDir);
    $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($topupData['id'] ?? ('TP_' . time())));
    $file = $topupsDir . '/' . $id . '.json';
    $topupData['updated_at'] = date('Y-m-d H:i:s');
    return @file_put_contents($file, json_encode($topupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function telebot_get_single_topup($botDir, $topupId) {
    $topupsDir = telebot_get_topups_dir($botDir);
    $cleanId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$topupId);
    $file = $topupsDir . '/' . $cleanId . '.json';
    if (!file_exists($file)) return null;
    $raw = @file_get_contents($file);
    return json_decode($raw, true);
}

// ========================================================================
// 2. CEK TIKET PENDING AKTIF (< 3 JAM) & NOMINAL UNIK ANTI-TABRAKAN
// ========================================================================
function telebot_find_active_pending_topup($botDir, $teleId) {
    $topupsDir = telebot_get_topups_dir($botDir);
    $files = glob($topupsDir . '/*.json');
    $cleanTeleId = (string)$teleId;
    $now = time();

    if (is_array($files)) {
        foreach ($files as $f) {
            $raw = @file_get_contents($f);
            if (!$raw) continue;
            $data = json_decode($raw, true);
            if (!is_array($data)) continue;

            if ((string)($data['tele_id'] ?? '') === $cleanTeleId) {
                $status = strtoupper(trim((string)($data['status'] ?? 'PENDING')));
                $createdTime = (int)($data['created_time'] ?? ($data['time'] ?? 0));
                $elapsed = $now - $createdTime;

                if ($status === 'PENDING') {
                    if ($elapsed < 10800) {
                        return $data; // Tiket aktif ditemukan
                    } else {
                        // Telah kedaluwarsa
                        $data['status'] = 'EXPIRED';
                        $data['updated_at'] = date('Y-m-d H:i:s');
                        @file_put_contents($f, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
                    }
                }
            }
        }
    }
    return null;
}

// Kalkulator Biaya Admin Berjenjang (Tiering Dinamis)
function telebot_calculate_admin_fee($amount, $tiers = []) {
    $amount = (int)$amount;
    if (is_array($tiers) && !empty($tiers)) {
        foreach ($tiers as $tier) {
            if (!is_array($tier)) continue;
            $min = (int)($tier['min'] ?? 0);
            $max = (int)($tier['max'] ?? 0);
            $fee = (int)($tier['fee'] ?? 0);
            if ($amount >= $min && ($max <= 0 || $amount <= $max)) {
                return max(0, $fee);
            }
        }
    }
    return 0;
}

function telebot_generate_unique_nominal($botDir, $baseAmountWithFee) {
    $baseAmountWithFee = max(1000, (int)$baseAmountWithFee);
    $topups = telebot_load_all_topups($botDir);
    $now = time();

    // Kumpulkan nominal unik yang sedang terpakai pada transaksi pending < 3 jam
    $usedCodes = [];
    foreach ($topups as $t) {
        $status = strtoupper(trim((string)($t['status'] ?? '')));
        $createdTime = (int)($t['created_time'] ?? ($t['time'] ?? 0));
        if ($status === 'PENDING' && ($now - $createdTime) < 10800) {
            $uCode = (int)($t['unique_code'] ?? 0);
            if ($uCode > 0) {
                $usedCodes[$uCode] = true;
            }
        }
    }

    // Acak angka unik 3 digit (101 - 899) yang belum terpakai
    $attempts = 0;
    do {
        $uniqueCode = rand(101, 899);
        $attempts++;
    } while (isset($usedCodes[$uniqueCode]) && $attempts < 1000);

    return [
        'unique_code'   => $uniqueCode,
        'unique_amount' => $baseAmountWithFee + $uniqueCode
    ];
}

// ========================================================================
// 3. EMVCO CRC16 & KONVERSI QRIS STATIS KE DINAMIS (FIX SCANNER INVALID)
// ========================================================================
function telebot_emvco_crc16($str) {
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

function telebot_convert_qris_static_to_dynamic($staticQrisString, $amount) {
    $amountStr = (string)((int)$amount);
    $qris = trim((string)$staticQrisString);
    if (empty($qris)) return '';

    // Validasi format dasar: Harus berawalan 000201 standar EMVCo QRIS
    if (strpos($qris, '000201') !== 0) {
        return $qris; // Jika bukan payload EMVCo murni (misal link URL), kembalikan aslinya
    }

    // 1. Bersihkan Checksum Tag 63 lama (6304XXXX) di bagian ujung string
    $pos6304 = strrpos($qris, '6304');
    if ($pos6304 !== false && (strlen($qris) - $pos6304) <= 8) {
        $qris = substr($qris, 0, $pos6304);
    }

    // 2. Ubah indikator Point of Initiation (Tag 01) dari statis (010211) menjadi dinamis (010212)
    if (substr($qris, 6, 6) === '010211') {
        $qris = '000201010212' . substr($qris, 12);
    } else {
        $qris = preg_replace('/^000201010211/', '000201010212', $qris, 1);
    }

    // 3. Susun Tag 54 (Transaction Amount) persis standar EMVCo
    $tag54Len = str_pad(strlen($amountStr), 2, '0', STR_PAD_LEFT);
    $tag54 = '54' . $tag54Len . $amountStr;

    // 4. Injeksi Tag 54 sebelum Tag 58 (5802ID - Country Code ID)
    if (strpos($qris, '5802ID') !== false) {
        $parts = explode('5802ID', $qris, 2);
        $before58 = $parts[0];
        $after58  = $parts[1];

        // Hapus Tag 54 lama jika ada tepat sebelum Tag 58 agar tidak ganda
        $before58 = preg_replace('/54\d{2}[0-9.]*$/', '', $before58);

        $qris = $before58 . $tag54 . '5802ID' . $after58;
    } else {
        // Fallback jika tidak ditemukan 5802ID
        $qris = preg_replace('/54\d{2}[0-9.]*/', '', $qris);
        $qris .= $tag54;
    }

    // 5. Tambahkan Tag 6304 dan kalkulasi checksum CRC-16/CCITT-FALSE
    $payloadForCrc = $qris . '6304';
    $newCrc = telebot_emvco_crc16($payloadForCrc);

    return $payloadForCrc . $newCrc;
}

// Background scheduler untuk menghapus pesan notifikasi otomatis setelah 30 detik
function telebot_schedule_delete_message($chatId, $messageId, $token, $seconds = 30) {
    if (empty($chatId) || empty($messageId) || empty($token)) return;

    if (function_exists('fastcgi_finish_request')) {
        register_shutdown_function(function() use ($chatId, $messageId, $token, $seconds) {
            @sleep($seconds);
            sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $token);
        });
    } else {
        $cmd = 'php -r ' . escapeshellarg('sleep(' . (int)$seconds . '); $ch=curl_init("https://api.telegram.org/bot" . ' . var_export($token, true) . ' . "/deleteMessage"); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["chat_id"=>' . var_export($chatId, true) . ',"message_id"=>' . (int)$messageId . '])); curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]); curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); curl_exec($ch); curl_close($ch);') . ' > /dev/null 2>&1 &';
        @shell_exec($cmd);
    }
}

// ========================================================================
// 4. TAMPILAN TIKET TOPUP AKTIF DENGAN TOMBOL BATALKAN & WARNA RESMI
// ========================================================================
function telebot_render_active_pending_ticket($chatId, $messageId, $ticket, $botToken, $storeTitle) {
    $topupId     = htmlspecialchars($ticket['id']);
    $uniqueAmt   = (int)($ticket['unique_amount'] ?? 0);
    $creditAmt   = (int)($ticket['credit_amount'] ?? $ticket['amount'] ?? 0);
    $adminFee    = (int)($ticket['admin_fee'] ?? 0);
    $uniqueCode  = (int)($ticket['unique_code'] ?? 0);
    $metode      = strtoupper(trim((string)($ticket['method'] ?? 'TRANSFER')));
    $methodName  = htmlspecialchars($ticket['method_name'] ?? $ticket['bank_name'] ?? 'TRANSFER');
    $rekening    = htmlspecialchars($ticket['rekening'] ?? '-');
    $atasNama    = htmlspecialchars($ticket['atas_nama'] ?? '-');
    $qrisPayload = trim((string)($ticket['qris_payload'] ?? ''));
    $botDir      = $ticket['bot_dir'] ?? (__DIR__ . '/bot');

    $createdTime = (int)($ticket['created_time'] ?? time());
    $elapsed     = time() - $createdTime;
    $remaining   = max(0, 10800 - $elapsed);
    $remHour     = floor($remaining / 3600);
    $remMin      = floor(($remaining % 3600) / 60);
    $remSec      = $remaining % 60;
    $timerText   = sprintf("%02d jam %02d menit %02d detik", $remHour, $remMin, $remSec);

    $msg = "⏳ <b>TIKET DEPOSIT AKTIF</b>\n"
         . "━━━━━━━━━━━━━━━━━━\n"
         . "🆔 <b>ID Tiket:</b> <code>{$topupId}</code>\n"
         . "💳 <b>Metode:</b> {$methodName}\n";

    if ($metode === 'QRIS') {
        $msg .= "👤 <b>Atas Nama:</b> {$atasNama}\n";
    } else {
        $msg .= "🏦 <b>No. Rekening:</b> <code>{$rekening}</code>\n"
              . "👤 <b>Atas Nama:</b> {$atasNama}\n";
    }

    $msg .= "━━━━━━━━━━━━━━━━━━\n"
          . "💰 <b>TRANSFER TEPAT NOMINAL INI:</b>\n"
          . "👉 <code>Rp " . number_format($uniqueAmt, 0, ',', '.') . "</code> 👈\n\n"
          . " ├ <b>Saldo Masuk:</b> Rp " . number_format($creditAmt, 0, ',', '.') . "\n"
          . ($adminFee > 0 ? " ├ <b>Biaya Admin:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n" : "")
          . " └ <b>Kode Unik:</b> +{$uniqueCode}\n"
          . "━━━━━━━━━━━━━━━━━━\n"
          . "⚠️ <i>Wajib transfer tepat hingga 3 digit terakhir agar otomatis masuk!</i>\n\n"
          . "⏱ <b>Batas Waktu:</b> {$timerText}";

    $keyboard = [
        'inline_keyboard' => [
            [
                ['text' => '🔄 Refresh Status Tiket', 'callback_data' => 'nav_topup', 'style' => 'primary']
            ],
            [
                ['text' => '🚫 Batalkan Topup Ini', 'callback_data' => "dl_tp_cancel:{$topupId}", 'style' => 'danger']
            ],
            [
                ['text' => '🏠 Kembali ke Menu Utama', 'callback_data' => 'nav_menu_utama', 'style' => 'danger']
            ]
        ]
    ];

    if ($metode === 'QRIS' && !empty($qrisPayload)) {
        $qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=450x450&ecc=M&margin=10&data=" . rawurlencode($qrisPayload);

        if (!empty($messageId)) {
            sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], $botToken);
        }

        $resPhoto = sendTeleApi('sendPhoto', [
            'chat_id'      => $chatId,
            'photo'        => $qrImageUrl,
            'caption'      => $msg,
            'parse_mode'   => 'HTML',
            'reply_markup' => $keyboard
        ], $botToken);

        if ($resPhoto && !empty($resPhoto['result']['message_id'])) {
            $ticket['qr_msg_id'] = $resPhoto['result']['message_id'];
            telebot_save_topup_record($botDir, $ticket);
        }
        return $resPhoto;
    }

    $resText = update_screen($chatId, $messageId, $msg, $keyboard, $botToken);
    return $resText;
}

// ==========================================================
// 5. PROSESOR PEMBUATAN PERMOHONAN TOPUP BARU DOWNLINE
// ==========================================================
function telebot_create_downline_topup($chatId, $messageId, $teleId, $downline, $amount, $methodKey, $botDir, $botConfig, $botToken, $storeTitle) {
    $amount = max(1000, (int)$amount);
    $topupSettings = $botConfig['topup_settings'] ?? [];
    $minTopup = max(1000, (int)($topupSettings['min_topup'] ?? 10000));

    if ($amount < $minTopup) {
        $errTxt = "⚠️ <b>Nominal Terlalu Kecil!</b>\n"
                . "━━━━━━━━━━━━━━━━━━\n"
                . "Minimal topup adalah <b>Rp " . number_format($minTopup, 0, ',', '.') . "</b>.\n"
                . "Silakan ketik ulang nominal yang sesuai atau gunakan tombol di bawah:";
        return update_screen($chatId, $messageId, $errTxt, [
            'inline_keyboard' => [
                [['text' => '💳 Ulangi Input Topup', 'callback_data' => 'nav_topup', 'style' => 'primary']],
                [['text' => '🏠 Menu Utama', 'callback_data' => 'nav_menu_utama', 'style' => 'danger']]
            ]
        ], $botToken);
    }

    $methods = is_array($topupSettings['methods'] ?? null) ? $topupSettings['methods'] : [];
    $chosenMethod = null;

    foreach ($methods as $m) {
        if (!is_array($m)) continue;
        if (($m['id'] ?? '') === $methodKey || strtoupper($m['type'] ?? '') === strtoupper($methodKey)) {
            $chosenMethod = $m;
            break;
        }
    }

    if (!$chosenMethod) {
        if (strtoupper($methodKey) === 'QRIS' && !empty($topupSettings['qris_static'])) {
            $chosenMethod = [
                'type'           => 'qris',
                'name'           => 'QRIS Dinamis Otomatis',
                'account_number' => $topupSettings['qris_static'],
                'account_name'   => $topupSettings['atas_nama'] ?? $storeTitle
            ];
        } else {
            $chosenMethod = [
                'type'           => 'bank',
                'name'           => $topupSettings['bank_name'] ?? 'Transfer Bank',
                'account_number' => $topupSettings['rekening'] ?? '',
                'account_name'   => $topupSettings['atas_nama'] ?? $storeTitle
            ];
        }
    }

    // Safeguard: Jika tipe QRIS namun nomor rekening kosong, otomatis ambil dari konfigurasi global qris_static
    if (strtoupper($chosenMethod['type'] ?? '') === 'QRIS' && empty($chosenMethod['account_number'])) {
        $chosenMethod['account_number'] = $topupSettings['qris_static'] ?? '';
    }

    $methodType = strtoupper(trim((string)($chosenMethod['type'] ?? 'BANK')));
    $methodName = trim((string)($chosenMethod['name'] ?? 'TRANSFER'));
    $rekening   = trim((string)($chosenMethod['account_number'] ?? ''));
    $atasNama   = trim((string)($chosenMethod['account_name'] ?? $storeTitle));

    $tiers = is_array($topupSettings['admin_fee_tiers'] ?? null) ? $topupSettings['admin_fee_tiers'] : [];
    $adminFee = telebot_calculate_admin_fee($amount, $tiers);
    $amountWithFee = $amount + $adminFee;

    $uniqueData  = telebot_generate_unique_nominal($botDir, $amountWithFee);
    $uniqueCode  = $uniqueData['unique_code'];
    $finalAmount = $uniqueData['unique_amount'];

    $topupId = 'TP_' . date('YmdHis') . '_' . rand(100, 999);
    $dynamicQrisString = '';

    if ($methodType === 'QRIS') {
        $dynamicQrisString = telebot_convert_qris_static_to_dynamic($rekening, $finalAmount);
    }

    $ticketRecord = [
        'id'            => $topupId,
        'bot_dir'       => $botDir,
        'tele_id'       => (string)$teleId,
        'downline_name' => $downline['name'] ?? 'Downline',
        'username'      => $downline['username'] ?? '-',
        'method'        => $methodType,
        'method_name'   => $methodName,
        'bank_name'     => $methodName,
        'rekening'      => $rekening,
        'atas_nama'     => $atasNama,
        'amount'        => $amount,
        'admin_fee'     => $adminFee,
        'unique_code'   => $uniqueCode,
        'credit_amount' => $amount,
        'unique_amount' => $finalAmount,
        'qris_payload'  => $dynamicQrisString,
        'qr_msg_id'     => null,
        'status'        => 'PENDING',
        'created_at'    => date('Y-m-d H:i:s'),
        'created_time'  => time(),
        'expires_at'    => date('Y-m-d H:i:s', time() + 10800)
    ];

    telebot_save_topup_record($botDir, $ticketRecord);

    // Kirim notifikasi konfirmasi langsung ke Telegram Upline menggunakan Bot Token Bersama (Satu Bot Tunggal)
    $uplineChatId = trim((string)($topupSettings['upline_chat_id'] ?? ''));
    $activeBotToken = $botToken;

    if (!empty($uplineChatId)) {
        $uplineNotifyTxt = "🔔 <b>PERMOHONAN TOPUP SALDO DOWNLINE MASUK!</b>\n\n"
                         . "🏪 <b>Toko Bot:</b> {$storeTitle}\n"
                         . "👤 <b>Member:</b> " . htmlspecialchars($downline['name'] ?? 'Downline') . " (" . htmlspecialchars($downline['username'] ?? '-') . ")\n"
                         . "🆔 <b>Telegram ID:</b> <code>{$teleId}</code>\n"
                         . "💳 <b>Metode:</b> {$methodName}\n"
                         . "💵 <b>Saldo Diminta:</b> Rp " . number_format($amount, 0, ',', '.') . "\n"
                         . ($adminFee > 0 ? "🏷️ <b>Biaya Admin:</b> Rp " . number_format($adminFee, 0, ',', '.') . "\n" : "")
                         . "💰 <b>Total Persis Ditransfer:</b> <b>Rp " . number_format($finalAmount, 0, ',', '.') . "</b>\n"
                         . "🔢 <b>Kode Unik:</b> +{$uniqueCode}\n"
                         . "🆔 <b>ID Tiket:</b> <code>{$topupId}</code>\n"
                         . "🕒 <b>Waktu:</b> " . date('d-m-Y H:i:s') . " WIB\n\n"
                         . "<i>Cek mutasi rekening Anda. Klik tombol Terima di bawah jika pembayaran telah masuk:</i>";

        $uplineKeyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Terima (+Saldo)', 'callback_data' => "tp_acc:{$topupId}", 'style' => 'success'],
                    ['text' => '❌ Tolak Topup', 'callback_data' => "tp_rej:{$topupId}", 'style' => 'danger']
                ]
            ]
        ];

        sendTeleApi('sendMessage', [
            'chat_id'      => $uplineChatId,
            'parse_mode'   => 'HTML',
            'text'         => $uplineNotifyTxt,
            'reply_markup' => $uplineKeyboard
        ], $activeBotToken);
    }

    return telebot_render_active_pending_ticket($chatId, $messageId, $ticketRecord, $botToken, $storeTitle);
}

// ========================================================================
// 6. BATALKAN TOPUP MANDIRI OLEH DOWNLINE
// ========================================================================
function telebot_cancel_downline_topup($chatId, $messageId, $teleId, $topupId, $botDir, $botToken, $storeTitle) {
    $ticket = telebot_get_single_topup($botDir, $topupId);

    if (!$ticket || (string)($ticket['tele_id'] ?? '') !== (string)$teleId) {
        return update_screen($chatId, $messageId, "⚠️ Tiket pembayaran tidak ditemukan atau sudah tidak valid.", [
            'inline_keyboard' => [[['text' => '🏠 Menu Utama', 'callback_data' => 'nav_menu_utama', 'style' => 'danger']]]
        ], $botToken);
    }

    $curStatus = strtoupper(trim((string)($ticket['status'] ?? '')));
    if ($curStatus !== 'PENDING') {
        return update_screen($chatId, $messageId, "ℹ️ Tiket ini sudah berstatus: <b>{$curStatus}</b>.", [
            'inline_keyboard' => [[['text' => '🏠 Menu Utama', 'callback_data' => 'nav_menu_utama', 'style' => 'danger']]]
        ], $botToken);
    }

    if (!empty($ticket['qr_msg_id'])) {
        sendTeleApi('deleteMessage', ['chat_id' => $chatId, 'message_id' => $ticket['qr_msg_id']], $botToken);
    }

    $ticket['status'] = 'BATAL';
    $ticket['canceled_at'] = date('Y-m-d H:i:s');
    telebot_save_topup_record($botDir, $ticket);

    $cancelMsg = "🚫 <b>PERMOHONAN TOPUP DIBATALKAN</b>\n\n"
               . "Tiket pembayaran [<code>{$topupId}</code>] berhasil dibatalkan.\n"
               . "Nominal unik telah dilepaskan kembali ke sistem.\n\n"
               . "<i>Anda sekarang dapat mengajukan permintaan topup saldo baru kapan saja.</i>";

    return update_screen($chatId, $messageId, $cancelMsg, [
        'inline_keyboard' => [
            [['text' => '💳 Topup Saldo Baru', 'callback_data' => 'nav_topup', 'style' => 'success']],
            [['text' => '🏠 Kembali ke Menu Utama', 'callback_data' => 'nav_menu_utama', 'style' => 'danger']]
        ]
    ], $botToken);
}

// ========================================================================
// 7. EKSEKUSOR TINDAKAN UPLINE (TERIMA / TOLAK) + LOADING STATE & AUTO-DELETE ~30s
// ========================================================================
function telebot_execute_upline_action($chatId, $messageId, $cbData, $fromUser, $botDir, $downlineDir, $botConfig, $botToken, $callbackId) {
    // 1. KUNCI TOMBOL SEKETIKA MENJADI 'SEDANG MEMPROSES' (MENCEGAH KLIK GANDA UPLINE)
    if (!empty($chatId) && !empty($messageId)) {
        sendTeleApi('editMessageReplyMarkup', [
            'chat_id'      => $chatId,
            'message_id'   => $messageId,
            'reply_markup' => [
                'inline_keyboard' => [
                    [['text' => '⏳ Sedang Memproses Tiket...', 'callback_data' => 'noop']]
                ]
            ]
        ], $botToken);
    }

    $parts   = explode(':', $cbData, 2);
    $action  = $parts[0] ?? '';
    $topupId = trim($parts[1] ?? '');

    $ticket = telebot_get_single_topup($botDir, $topupId);
    if (!$ticket) {
        sendTeleApi('answerCallbackQuery', [
            'callback_query_id' => $callbackId,
            'text'              => '⚠️ Data tiket topup tidak ditemukan di database.',
            'show_alert'        => true
        ], $botToken);
        return;
    }

    $curStatus = strtoupper(trim((string)($ticket['status'] ?? 'PENDING')));
    if ($curStatus !== 'PENDING') {
        sendTeleApi('answerCallbackQuery', [
            'callback_query_id' => $callbackId,
            'text'              => "⚠️ Tiket ini sudah selesai sebelumnya (Status: {$curStatus}).",
            'show_alert'        => true
        ], $botToken);
        sendTeleApi('editMessageReplyMarkup', [
            'chat_id'      => $chatId,
            'message_id'   => $messageId,
            'reply_markup' => ['inline_keyboard' => []]
        ], $botToken);
        return;
    }

    $targetTeleId = (string)($ticket['tele_id'] ?? '');
    $creditAmt    = (int)($ticket['credit_amount'] ?? $ticket['amount'] ?? 0);
    $storeTitle   = htmlspecialchars($botConfig['bot_title'] ?? 'Store');

    if (!empty($ticket['qr_msg_id'])) {
        sendTeleApi('deleteMessage', [
            'chat_id'    => $targetTeleId,
            'message_id' => $ticket['qr_msg_id']
        ], $botToken);
    }

    if ($action === 'tp_acc') {
        $ticket['status'] = 'BERHASIL';
        $ticket['processed_by'] = $fromUser;
        $ticket['processed_at'] = date('Y-m-d H:i:s');
        telebot_save_topup_record($botDir, $ticket);

        $newBalance = add_downline_balance($downlineDir, $targetTeleId, $creditAmt);

        sendTeleApi('editMessageText', [
            'chat_id'      => $chatId,
            'message_id'   => $messageId,
            'parse_mode'   => 'HTML',
            'text'         => "✅ <b>TOPUP TELAH DITERIMA</b>\n\n"
                           . "👤 <b>Member:</b> " . htmlspecialchars($ticket['downline_name'] ?? '-') . " (" . htmlspecialchars($ticket['username'] ?? '-') . ")\n"
                           . "💵 <b>Saldo Ditambahkan:</b> <b>Rp " . number_format($creditAmt, 0, ',', '.') . "</b>\n"
                           . "💰 <b>Saldo Akhir Member:</b> Rp " . number_format($newBalance, 0, ',', '.') . "\n"
                           . "🆔 <b>ID Tiket:</b> <code>{$topupId}</code>\n"
                           . "👮 <b>Diterima oleh:</b> @{$fromUser}\n"
                           . "🕒 <b>Waktu:</b> " . date('d-m-Y H:i:s') . " WIB",
            'reply_markup' => ['inline_keyboard' => []]
        ], $botToken);

        $resDownline = sendTeleApi('sendMessage', [
            'chat_id'      => $targetTeleId,
            'parse_mode'   => 'HTML',
            'text'         => "🎉 <b>TOPUP SALDO BERHASIL DITERIMA!</b>\n\n"
                           . "Deposit Anda sebesar <b>Rp " . number_format($creditAmt, 0, ',', '.') . "</b> telah diverifikasi dan disetujui.\n\n"
                           . "💵 <b>Sisa Saldo Anda:</b> <b>Rp " . number_format($newBalance, 0, ',', '.') . "</b>\n"
                           . "🆔 <b>ID Tiket:</b> <code>{$topupId}</code>\n\n"
                           . "<i>Saldo siap digunakan untuk transaksi di {$storeTitle}.\n(Pesan ini otomatis ditutup dalam ~30 detik)</i>",
            'reply_markup' => [
                'inline_keyboard' => [
                    [['text' => '🛒 Beli Produk Sekarang', 'callback_data' => 'nav_buy_server', 'style' => 'success']],
                    [['text' => '💰 Cek Saldo', 'callback_data' => 'nav_saldo', 'style' => 'primary']]
                ]
            ]
        ], $botToken);

        if ($resDownline && !empty($resDownline['result']['message_id'])) {
            telebot_schedule_delete_message($targetTeleId, $resDownline['result']['message_id'], $botToken, 30);
        }

        sendTeleApi('answerCallbackQuery', [
            'callback_query_id' => $callbackId,
            'text'              => '✅ Topup berhasil diterima dan saldo downline telah ditambahkan!',
            'show_alert'        => false
        ], $botToken);

    } elseif ($action === 'tp_rej') {
        $ticket['status'] = 'GAGAL';
        $ticket['processed_by'] = $fromUser;
        $ticket['processed_at'] = date('Y-m-d H:i:s');
        telebot_save_topup_record($botDir, $ticket);

        sendTeleApi('editMessageText', [
            'chat_id'      => $chatId,
            'message_id'   => $messageId,
            'parse_mode'   => 'HTML',
            'text'         => "❌ <b>TOPUP TELAH DITOLAK</b>\n\n"
                           . "👤 <b>Member:</b> " . htmlspecialchars($ticket['downline_name'] ?? '-') . " (" . htmlspecialchars($ticket['username'] ?? '-') . ")\n"
                           . "💰 <b>Nominal:</b> Rp " . number_format($creditAmt, 0, ',', '.') . "\n"
                           . "🆔 <b>ID Tiket:</b> <code>{$topupId}</code>\n"
                           . "👮 <b>Ditolak oleh:</b> @{$fromUser}\n"
                           . "🕒 <b>Waktu:</b> " . date('d-m-Y H:i:s') . " WIB",
            'reply_markup' => ['inline_keyboard' => []]
        ], $botToken);

        $resDownline = sendTeleApi('sendMessage', [
            'chat_id'      => $targetTeleId,
            'parse_mode'   => 'HTML',
            'text'         => "⚠️ <b>PERMOHONAN TOPUP DITOLAK</b>\n\n"
                           . "Mohon maaf, permintaan deposit Anda [<code>{$topupId}</code>] sebesar Rp " . number_format($creditAmt, 0, ',', '.') . " tidak dapat disetujui.\n\n"
                           . "<i>Pastikan transfer Anda telah sesuai dan hubungi Admin toko jika ada kendala.\n(Pesan ini otomatis ditutup dalam ~30 detik)</i>",
            'reply_markup' => [
                'inline_keyboard' => [
                    [['text' => '💳 Ajukan Ulang Topup', 'callback_data' => 'nav_topup', 'style' => 'success']],
                    [['text' => '🏠 Menu Utama', 'callback_data' => 'nav_menu_utama', 'style' => 'danger']]
                ]
            ]
        ], $botToken);

        if ($resDownline && !empty($resDownline['result']['message_id'])) {
            telebot_schedule_delete_message($targetTeleId, $resDownline['result']['message_id'], $botToken, 30);
        }

        sendTeleApi('answerCallbackQuery', [
            'callback_query_id' => $callbackId,
            'text'              => '❌ Topup berhasil ditolak.',
            'show_alert'        => false
        ], $botToken);
    }
}