<?php
// public_html/api/sysdatabase/ledger_helper.php - Balance Ledger Engine Stored Inside Each User's Directory
// Mendukung Multi-Wallet 4 Saldo Terpisah Murni: Saldo Akrab (API 1), Saldo API 2 (KaJe Store), Saldo API 3 (ICS Store), dan Saldo PPOB (API 4)
// Dilengkapi Proteksi Atomik Anti-Double-Refund, Anti-Ghost-Refund & Anti-Double-Charge
if (!defined('LEDGER_HELPER_LOADED')) {
    define('LEDGER_HELPER_LOADED', true);

    function get_dt17_root_from_ledger() {
        static $root = null;
        if ($root !== null) return $root;
        $root = dirname(__DIR__, 2);
        return $root;
    }

    // ========================================================================
    // 1. KAMUS NAMA PRODUK
    // ========================================================================
    function ledger_names_file() {
        $dir = get_dt17_root_from_ledger() . '/data_private';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (!file_exists($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "Order Deny,Allow\nDeny from all\n");
        }
        return $dir . '/product_names.json';
    }

    function ledger_load_names() {
        static $cache = null;
        if ($cache !== null) return $cache;
        $f = ledger_names_file();
        $cache = [];
        if (file_exists($f)) {
            $d = json_decode(@file_get_contents($f), true);
            if (is_array($d)) $cache = $d;
        }
        return $cache;
    }

    function ledger_cache_products($items) {
        if (!is_array($items) || empty($items)) return;
        $names = ledger_load_names();
        $changed = false;

        foreach ($items as $p) {
            if (!is_array($p)) continue;
            $kode = strtoupper(trim((string)($p['kode'] ?? $p['kode_produk'] ?? $p['code'] ?? $p['product_code'] ?? '')));
            $nama = trim((string)($p['nama'] ?? $p['nama_produk'] ?? $p['product_name'] ?? $p['name'] ?? $p['keterangan'] ?? ''));
            if ($kode === '' || $nama === '') continue;
            if (!isset($names[$kode]) || $names[$kode] !== $nama) {
                $names[$kode] = $nama;
                $changed = true;
            }
        }

        if ($changed) {
            if (count($names) > 6000) $names = array_slice($names, -6000, null, true);
            @file_put_contents(ledger_names_file(), json_encode($names, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }

    function ledger_product_name($kode, $fallback = '') {
        $kode = strtoupper(trim((string)$kode));
        if ($kode === '') return trim((string)$fallback);
        $names = ledger_load_names();
        if (isset($names[$kode]) && $names[$kode] !== '') return $names[$kode];
        if (trim((string)$fallback) !== '') return trim((string)$fallback);
        return $kode;
    }

    // ========================================================================
    // 2. BACA & TULIS BUKU BESAR SALDO PER USER
    // ========================================================================
    function get_user_ledger_file($userId) {
        if (function_exists('resolve_user_dir_by_id')) {
            $uDir = resolve_user_dir_by_id($userId);
            if ($uDir) return $uDir . '/ledger.json';
        }
        $dir = get_dt17_root_from_ledger() . '/data_private/ledger';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        return $dir . '/ledger_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $userId) . '.json';
    }

    function get_user_ledger($userId) {
        $file = get_user_ledger_file($userId);
        if (!file_exists($file)) return [];
        $data = json_decode(@file_get_contents($file), true);
        if (!is_array($data)) return [];
        usort($data, function($a, $b) {
            return ((int)($a['seq'] ?? 0)) - ((int)($b['seq'] ?? 0));
        });
        return $data;
    }

    function ledger_write_entry($userId, $entry) {
        $file = get_user_ledger_file($userId);
        $fp = @fopen($file, 'c+');
        if (!$fp) return null;

        if (@flock($fp, LOCK_EX)) {
            $raw = @stream_get_contents($fp);
            $data = json_decode((string)$raw, true) ?: [];
            $lastSeq = 0;
            foreach ($data as $d) {
                if ((int)($d['seq'] ?? 0) > $lastSeq) $lastSeq = (int)$d['seq'];
            }
            $entry['seq'] = $lastSeq + 1;
            $entry['id']  = 'LG-' . date('YmdHis') . '-' . str_pad((string)$entry['seq'], 6, '0', STR_PAD_LEFT);
            if (empty($entry['waktu'])) $entry['waktu'] = date('Y-m-d H:i:s');
            $data[] = $entry;

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
        return $entry;
    }

    /**
     * Resolusi Dompet Silo 100% Terpisah Murni
     * Mengembalikan nama field database: saldo_akrab, saldo_api2, saldo_api3, atau saldo_ppob
     */
    function ledger_resolve_wallet_field($accountType, $serverCode = 'api1', $explicitWallet = '') {
        $explicitWallet = strtolower(trim((string)$explicitWallet));
        if (!empty($explicitWallet)) {
            if ($explicitWallet === 'api3' || $explicitWallet === 'ics' || $explicitWallet === 'saldo_api3') {
                return 'saldo_api3';
            }
            if ($explicitWallet === 'api2' || $explicitWallet === 'kaje' || $explicitWallet === 'saldo_api2') {
                return 'saldo_api2';
            }
            if ($explicitWallet === 'ppob' || $explicitWallet === 'api4' || $explicitWallet === 'saldo_ppob') {
                return 'saldo_ppob';
            }
            if ($explicitWallet === 'akrab' || $explicitWallet === 'api1' || $explicitWallet === 'saldo_akrab') {
                return 'saldo_akrab';
            }
        }

        $serverCode = strtolower(trim((string)$serverCode));
        if (strpos($serverCode, 'api3') !== false || strpos($serverCode, 'ics') !== false) {
            return 'saldo_api3';
        }
        if (strpos($serverCode, 'api2') !== false || strpos($serverCode, 'kaje') !== false) {
            return 'saldo_api2';
        }
        if (strpos($serverCode, 'api4') !== false || strpos($serverCode, 'ppob') !== false || strpos($serverCode, 'okeconnect') !== false) {
            return 'saldo_ppob';
        }

        $accountType = strtolower(trim((string)$accountType));
        if ($accountType === 'api3' || $accountType === 'ics') {
            return 'saldo_api3';
        }
        if ($accountType === 'api2' || $accountType === 'kaje') {
            return 'saldo_api2';
        }
        if ($accountType === 'ppob' || $accountType === 'api4') {
            return 'saldo_ppob';
        }

        return 'saldo_akrab';
    }

    function ledger_record($userId, $arah, $jumlah, $meta = []) {
        $jumlah = max(0, (int)$jumlah);
        $arah   = strtoupper((string)$arah) === 'KELUAR' ? 'KELUAR' : 'MASUK';
        $jenis  = strtoupper((string)($meta['jenis'] ?? 'PENYESUAIAN'));
        $server = strtolower((string)($meta['server'] ?? 'api1'));
        $walletReq = (string)($meta['wallet'] ?? '');

        $uDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
        $lockFp = $uDir ? @fopen($uDir . '/.lock', 'c') : null;
        if ($lockFp) @flock($lockFp, LOCK_EX);

        // ====================================================================
        // PROTEKSI ATOMIK ANTI-DOUBLE-REFUND, ANTI-GHOST-REFUND & DOUBLE-CHARGE
        // ====================================================================
        $refidCheck    = trim((string)($meta['refid'] ?? ''));
        $refPusatCheck = trim((string)($meta['refid_pusat'] ?? ''));

        if ($refidCheck !== '' && $refidCheck !== '-') {
            if ($jenis === 'REFUND' && $arah === 'MASUK') {
                $existingLedger  = get_user_ledger($userId);
                $alreadyRefunded = false;
                $hasChargeEntry  = false;
                $chargedAmount   = 0;

                foreach ($existingLedger as $le) {
                    $leRef  = trim((string)($le['refid'] ?? ''));
                    $leRefP = trim((string)($le['refid_pusat'] ?? ''));
                    $sameRef = ($leRef !== '' && $leRef === $refidCheck)
                        || ($refPusatCheck !== '' && $refPusatCheck !== '-' && $leRefP !== '' && $leRefP === $refPusatCheck);
                    if (!$sameRef) continue;

                    $leJenis = strtoupper((string)($le['jenis'] ?? ''));
                    $leArah  = strtoupper((string)($le['arah'] ?? ''));

                    if ($leJenis === 'REFUND' && $leArah === 'MASUK') {
                        $alreadyRefunded = true;
                        break;
                    }
                    if ($leJenis === 'PEMBELIAN' && $leArah === 'KELUAR') {
                        $hasChargeEntry = true;
                        $chargedAmount += (int)($le['jumlah'] ?? 0);
                    }
                }

                // Tolak refund kedua untuk RefID yang sama
                if ($alreadyRefunded) {
                    if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
                    return false;
                }

                // Tolak ghost refund bila transaksi tidak pernah terpotong di buku besar
                if (!$hasChargeEntry && !empty($existingLedger) && empty($meta['allow_unmatched_refund'])) {
                    if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
                    return false;
                }

                // Pastikan nominal refund tidak pernah melebihi nominal yang dipotong
                if ($hasChargeEntry && $chargedAmount > 0 && $jumlah > $chargedAmount) {
                    $jumlah = $chargedAmount;
                }
            } elseif ($jenis === 'PEMBELIAN' && $arah === 'KELUAR') {
                $existingLedger = get_user_ledger($userId);
                foreach ($existingLedger as $le) {
                    $leRef   = trim((string)($le['refid'] ?? ''));
                    $leJenis = strtoupper((string)($le['jenis'] ?? ''));
                    $leArah  = strtoupper((string)($le['arah'] ?? ''));
                    if ($leRef === $refidCheck && $leJenis === 'PEMBELIAN' && $leArah === 'KELUAR') {
                        if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
                        return false;
                    }
                }
            }
        }

        $u = $uDir && function_exists('read_user_from_dir') ? read_user_from_dir($uDir) : [];
        $accType = strtolower((string)($u['account_type'] ?? 'agen_akrab'));
        $walletField = ledger_resolve_wallet_field($accType, $server, $walletReq);

        if ($walletField === 'saldo_api2') {
            $saldoAwal = (int)($u['saldo_api2'] ?? 0);
        } elseif ($walletField === 'saldo_api3') {
            $saldoAwal = (int)($u['saldo_api3'] ?? 0);
        } elseif ($walletField === 'saldo_ppob') {
            $saldoAwal = (int)($u['saldo_ppob'] ?? 0);
        } else {
            $saldoAwal = (int)($u['saldo_akrab'] ?? $u['saldo'] ?? 0);
        }

        if ($jumlah > 0) {
            if ($arah === 'KELUAR') {
                if ($saldoAwal < $jumlah) {
                    if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
                    return false;
                }
                if (function_exists('deduct_user_balance_atomic')) {
                    $deductRes = deduct_user_balance_atomic($userId, $jumlah, $server, $walletReq);
                    if ($deductRes === false) {
                        if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
                        return false;
                    }
                }
            } elseif ($arah === 'MASUK') {
                if (function_exists('add_user_balance')) {
                    add_user_balance($userId, $jumlah, $server, $walletReq);
                }
            }
        }

        $uAfter = $uDir && function_exists('read_user_from_dir') ? read_user_from_dir($uDir) : [];
        if ($walletField === 'saldo_api2') {
            $saldoAkhir = (int)($uAfter['saldo_api2'] ?? 0);
        } elseif ($walletField === 'saldo_api3') {
            $saldoAkhir = (int)($uAfter['saldo_api3'] ?? 0);
        } elseif ($walletField === 'saldo_ppob') {
            $saldoAkhir = (int)($uAfter['saldo_ppob'] ?? 0);
        } else {
            $saldoAkhir = (int)($uAfter['saldo_akrab'] ?? $uAfter['saldo'] ?? 0);
        }

        if ($walletField === 'saldo_api2') {
            $walletLabel = 'API 2 (KaJe Store)';
        } elseif ($walletField === 'saldo_api3') {
            $walletLabel = 'API 3 (ICS Store)';
        } elseif ($walletField === 'saldo_ppob') {
            $walletLabel = 'PPOB (API 4)';
        } else {
            $walletLabel = 'XL Akrab (API 1)';
        }

        $entry = ledger_write_entry($userId, [
            'jenis'        => $jenis,
            'arah'         => $arah,
            'wallet'       => $walletField,
            'wallet_label' => $walletLabel,
            'jumlah'       => $jumlah,
            'saldo_awal'   => $saldoAwal,
            'saldo_akhir'  => $saldoAkhir,
            'refid'        => (string)($meta['refid'] ?? '-'),
            'refid_pusat'  => (string)($meta['refid_pusat'] ?? ''),
            'kode_produk'  => (string)($meta['kode_produk'] ?? ''),
            'produk_nama'  => ledger_product_name((string)($meta['kode_produk'] ?? ''), (string)($meta['produk_nama'] ?? '')),
            'target'       => (string)($meta['target'] ?? ''),
            'server'       => (string)$server,
            'status'       => strtoupper((string)($meta['status'] ?? 'BERHASIL')),
            'keterangan'   => (string)($meta['keterangan'] ?? "Mutasi Saldo $walletLabel"),
            'catatan'      => (string)($meta['catatan'] ?? ''),
            'admin'        => (string)($meta['admin'] ?? '')
        ]);

        if ($lockFp) {
            @flock($lockFp, LOCK_UN);
            @fclose($lockFp);
        }
        return $entry;
    }

    function ledger_charge($userId, $jumlah, $meta = []) {
        $meta['arah']  = 'KELUAR';
        $meta['jenis'] = $meta['jenis'] ?? 'PEMBELIAN';
        return ledger_record($userId, 'KELUAR', $jumlah, $meta);
    }

    function ledger_refund($userId, $jumlah, $meta = []) {
        $meta['jenis'] = 'REFUND';
        $meta['keterangan'] = $meta['keterangan'] ?? ('Refund ' . ledger_product_name((string)($meta['kode_produk'] ?? ''), (string)($meta['produk_nama'] ?? 'Produk')));
        return ledger_record($userId, 'MASUK', $jumlah, $meta);
    }

    function ledger_topup($userId, $jumlah, $meta = []) {
        $meta['jenis'] = 'TOPUP';
        $targetWallet = strtolower((string)($meta['wallet'] ?? 'akrab'));
        if ($targetWallet === 'api2' || $targetWallet === 'kaje' || $targetWallet === 'saldo_api2') {
            $walletTag = 'SALDO API 2 (KAJE STORE)';
        } elseif ($targetWallet === 'api3' || $targetWallet === 'ics' || $targetWallet === 'saldo_api3') {
            $walletTag = 'SALDO API 3 (ICS STORE)';
        } elseif ($targetWallet === 'ppob' || $targetWallet === 'api4' || $targetWallet === 'saldo_ppob') {
            $walletTag = 'SALDO PPOB (API 4)';
        } else {
            $walletTag = 'SALDO XL AKRAB (API 1)';
        }
        $meta['keterangan'] = $meta['keterangan'] ?? "Topup $walletTag";
        return ledger_record($userId, 'MASUK', $jumlah, $meta);
    }

    function ledger_set_saldo($userId, $newSaldo, $meta = []) {
        $newSaldo = max(0, (int)$newSaldo);
        $uDir = function_exists('resolve_user_dir_by_id') ? resolve_user_dir_by_id($userId) : null;
        if (!$uDir) return null;

        $u = read_user_from_dir($uDir);
        $accType = strtolower((string)($u['account_type'] ?? 'agen_akrab'));
        $targetWallet = (string)($meta['wallet'] ?? '');
        $walletField = ledger_resolve_wallet_field($accType, ($meta['server'] ?? 'api1'), $targetWallet);

        if ($walletField === 'saldo_api2') {
            $saldoAwal = (int)($u['saldo_api2'] ?? 0);
            $u['saldo_api2'] = $newSaldo;
        } elseif ($walletField === 'saldo_api3') {
            $saldoAwal = (int)($u['saldo_api3'] ?? 0);
            $u['saldo_api3'] = $newSaldo;
        } elseif ($walletField === 'saldo_ppob') {
            $saldoAwal = (int)($u['saldo_ppob'] ?? 0);
            $u['saldo_ppob'] = $newSaldo;
        } else {
            $saldoAwal = (int)($u['saldo_akrab'] ?? $u['saldo'] ?? 0);
            $u['saldo_akrab'] = $newSaldo;
            $u['saldo'] = $newSaldo;
        }

        write_user_to_dir($uDir, $u);

        $selisih = abs($newSaldo - $saldoAwal);
        if ($walletField === 'saldo_api2') {
            $walletLabel = 'API 2 (KaJe Store)';
        } elseif ($walletField === 'saldo_api3') {
            $walletLabel = 'API 3 (ICS Store)';
        } elseif ($walletField === 'saldo_ppob') {
            $walletLabel = 'PPOB (API 4)';
        } else {
            $walletLabel = 'XL Akrab (API 1)';
        }

        return ledger_write_entry($userId, [
            'jenis'        => 'PENYESUAIAN',
            'arah'         => $newSaldo >= $saldoAwal ? 'MASUK' : 'KELUAR',
            'wallet'       => $walletField,
            'wallet_label' => $walletLabel,
            'jumlah'       => $selisih,
            'saldo_awal'   => $saldoAwal,
            'saldo_akhir'  => $newSaldo,
            'refid'        => (string)($meta['refid'] ?? '-'),
            'kode_produk'  => 'SALDO',
            'produk_nama'  => "Penyesuaian Saldo $walletLabel",
            'server'       => (string)($meta['server'] ?? 'paneladmin'),
            'status'       => 'BERHASIL',
            'keterangan'   => $meta['keterangan'] ?? "Penyesuaian saldo $walletLabel oleh admin",
            'catatan'      => (string)($meta['catatan'] ?? ''),
            'admin'        => (string)($meta['admin'] ?? '')
        ]);
    }

    function ledger_validate_chain($ledger) {
        $breaks = [];
        $prev = null;
        $i = 0;
        foreach ($ledger as $e) {
            if ($prev !== null && (int)($e['saldo_awal'] ?? 0) !== (int)($prev['saldo_akhir'] ?? 0)) {
                $breaks[] = $i;
            }
            $prev = $e;
            $i++;
        }
        return ['valid' => empty($breaks), 'breaks' => $breaks, 'total' => $i];
    }

    function ledger_summary($ledger) {
        $masuk = 0; $keluar = 0; $pembelian = 0; $refund = 0; $topup = 0; $penyesuaian = 0;
        foreach ($ledger as $e) {
            $j = (int)($e['jumlah'] ?? 0);
            if (($e['arah'] ?? '') === 'MASUK') $masuk += $j; else $keluar += $j;
            $t = strtoupper((string)($e['jenis'] ?? ''));
            if ($t === 'PEMBELIAN') $pembelian++;
            elseif ($t === 'REFUND') $refund++;
            elseif ($t === 'TOPUP') $topup++;
            elseif ($t === 'PENYESUAIAN') $penyesuaian++;
        }
        return [
            'total_masuk' => $masuk, 'total_keluar' => $keluar,
            'pembelian' => $pembelian, 'refund' => $refund, 'topup' => $topup,
            'penyesuaian' => $penyesuaian, 'entries' => count($ledger)
        ];
    }
}