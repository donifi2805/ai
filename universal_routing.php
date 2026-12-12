<?php
// ============================================================================
// universal_routing.php - ENGINE ROUTING UNIVERSAL LINTAS API (API 1 / API 2 / API 3 / API 4)
// ----------------------------------------------------------------------------
// Fungsi inti:
//   1. Membaca "Peta Alur" (virtual_products.json) dan menyusun rencana eksekusi
//      berantai:  Produk Asal -> [Supplier Utama -> Supplier Cadangan -> ...]
//   2. SUMBER routing boleh berupa Produk Buatan MAUPUN Produk Asli (keduanya sah).
//   3. HARGA JUAL SELALU mengikuti produk asal (harga_jual produk buatan, atau
//      harga modal produk asli + markup user). Harga modal supplier tujuan TIDAK
//      PERNAH mengubah harga jual.
//   4. RUGI DIIZINKAN: bila modal supplier cadangan lebih mahal, transaksi TETAP
//      diproses. Engine tidak pernah membatalkan routing hanya karena modal mahal.
//   5. FAILOVER AMAN: supplier cadangan hanya dicoba bila kegagalan supplier
//      sebelumnya AMAN untuk dialihkan (ditolak eksplisit, tidak ada order yang
//      benar-benar terkirim). Timeout / respon ambigu / pending TIDAK pernah
//      dialihkan agar tidak terjadi double order (dua produk terkirim).
//
// Desain modul ini murni fungsi (tanpa side-effect saat di-include) supaya aman
// dipanggil dari api1v2.php, api2.php, api3.php, maupun api4.php.
// ============================================================================

if (!defined('DT17_UNIVERSAL_ROUTING_LOADED')) {
    define('DT17_UNIVERSAL_ROUTING_LOADED', true);

    if (!function_exists('dt17_routing_root')) {
        function dt17_routing_root() {
            static $root = null;
            if ($root !== null) return $root;
            $root = dirname(__DIR__);
            return $root;
        }
    }

    // Lokasi Peta Alur. Prioritas: data_private (produksi), lalu folder ini (flat deploy).
    if (!function_exists('dt17_routing_vp_file')) {
        function dt17_routing_vp_file() {
            $candidates = [
                dt17_routing_root() . '/data_private/virtual_products.json',
                __DIR__ . '/data_private/virtual_products.json',
                __DIR__ . '/virtual_products.json',
            ];
            foreach ($candidates as $f) {
                if (file_exists($f)) return $f;
            }
            return $candidates[0];
        }
    }

    if (!function_exists('dt17_routing_vp_list')) {
        function dt17_routing_vp_list() {
            static $cache = null;
            if ($cache !== null) return $cache;
            $file = dt17_routing_vp_file();
            $cache = [];
            if (file_exists($file)) {
                $decoded = json_decode((string)@file_get_contents($file), true);
                if (is_array($decoded)) $cache = $decoded;
            }
            return $cache;
        }
    }

    // Normalisasi kode server (mendukung alias ics/kaje, angka, dll).
    if (!function_exists('dt17_routing_norm_server')) {
        function dt17_routing_norm_server($srv, $default = '') {
            $s = strtolower(trim((string)$srv));
            if ($s === 'ics' || $s === 'api3' || $s === '3') return 'api3';
            if ($s === 'kaje' || $s === 'api2' || $s === '2') return 'api2';
            if ($s === 'api1' || $s === 'api1v2' || $s === 'khfy' || $s === '1') return 'api1';
            if ($s === 'api4' || $s === 'okeconnect' || $s === 'ppob' || $s === '4') return 'api4';
            return $default;
        }
    }

    if (!function_exists('dt17_routing_wallet_for')) {
        function dt17_routing_wallet_for($srv) {
            $s = dt17_routing_norm_server($srv, 'api1');
            if ($s === 'api2') return 'api2';
            if ($s === 'api3') return 'api3';
            if ($s === 'api4') return 'ppob';
            return 'akrab';
        }
    }

    if (!function_exists('dt17_routing_norm_code')) {
        function dt17_routing_norm_code($code) {
            return strtoupper(preg_replace('/[^A-Za-z0-9_\-]/', '', trim((string)$code)));
        }
    }

    // Cari node Peta Alur berdasarkan kode produk buatan (skip_node=true untuk melewati 1 node).
    if (!function_exists('dt17_routing_find_virtual')) {
        function dt17_routing_find_virtual($kode, $skipNode = false) {
            $clean = dt17_routing_norm_code($kode);
            if ($clean === '') return null;
            foreach (dt17_routing_vp_list() as $vp) {
                if (!is_array($vp)) continue;
                if (!empty($vp['is_virtual']) && $vp['is_virtual'] === 'SKIP') continue;
                $c = dt17_routing_norm_code($vp['kode_produk'] ?? $vp['kode'] ?? '');
                if ($c !== $clean) continue;
                if ($skipNode) {
                    // Tandai di pemanggil agar node ini tidak diulang (loop breaker).
                    $GLOBALS['dt17_routing_skip_nodes'][$clean] = true;
                    continue;
                }
                return $vp;
            }
            return null;
        }
    }

    // Node Peta Alur yang TARGETNYA menunjuk ke (server, kode) tertentu.
    // Dengan ini, produk ASLI yang pernah dipakai sebagai target juga bisa jadi sumber routing.
    if (!function_exists('dt17_routing_find_alias_for_target')) {
        function dt17_routing_find_alias_for_target($server, $kode) {
            $srv   = dt17_routing_norm_server($server);
            $clean = dt17_routing_norm_code($kode);
            if ($srv === '' || $clean === '') return null;
            foreach (dt17_routing_vp_list() as $vp) {
                if (!is_array($vp)) continue;
                if (isset($vp['status_aktif']) && !$vp['status_aktif']) continue;
                $tSrv = dt17_routing_norm_server($vp['target_server'] ?? 'api1', 'api1');
                $tSku = dt17_routing_norm_code($vp['kode_produk_tujuan'] ?? $vp['target_kode'] ?? '');
                if ($tSrv === $srv && $tSku === $clean) return $vp;
            }
            return null;
        }
    }

    // Normalisasi 1 node Peta Alur -> leg (supplier tujuan).
    if (!function_exists('dt17_routing_node_to_leg')) {
        function dt17_routing_node_to_leg($vp, $fallbackSrv = 'api1') {
            if (!is_array($vp)) return null;
            $srv = dt17_routing_norm_server(
                $vp['target_server'] ?? ($vp['supplier_server'] ?? $fallbackSrv),
                dt17_routing_norm_server($fallbackSrv, 'api1')
            );
            $sku = dt17_routing_norm_code($vp['kode_produk_tujuan'] ?? ($vp['target_kode'] ?? ($vp['supplier_sku'] ?? '')));
            if ($sku === '') return null;
            return [
                'server'         => $srv,
                'sku'            => $sku,
                'harga_modal'    => (int)($vp['harga_modal'] ?? 0),
                'nama'           => trim((string)($vp['nama_produk'] ?? ($vp['nama'] ?? $sku))),
                'sumber'         => 'peta',
                'kode_peta'      => dt17_routing_norm_code($vp['kode_produk'] ?? ($vp['kode'] ?? '')),
                'catatan'        => trim((string)($vp['catatan_routing'] ?? '')),
            ];
        }
    }

    // Susun daftar leg supplier dengan urutan prioritas + failover.
    if (!function_exists('dt17_routing_build_legs')) {
        function dt17_routing_build_legs($vp, $fallbackSrv = 'api1') {
            $primary = dt17_routing_node_to_leg($vp, $fallbackSrv);
            if (!$primary) return [];
            $legs      = [$primary];
            $seen      = [$primary['server'] . '|' . $primary['sku'] => true];
            $seenChain = [];
            $chainKey  = ($primary['kode_peta'] !== '' ? $primary['kode_peta'] : 'src') . '@' . $primary['server'] . '|' . $primary['sku'];
            $seenChain[$chainKey] = true;

            $queue = is_array($vp['fallback_suppliers'] ?? null) ? $vp['fallback_suppliers'] : [];
            $guard = 0;
            while (!empty($queue) && $guard < 30) {
                $guard++;
                $raw = array_shift($queue);
                $leg = null;

                if (is_array($raw)) {
                    // Bisa berupa leg lengkap, atau node peta {kode_produk: '...'}.
                    if (!empty($raw['sku']) || !empty($raw['kode_produk_tujuan'])) {
                        $leg = dt17_routing_node_to_leg($raw, $primary['server']);
                        if ($leg) $leg['sumber'] = 'cadangan';
                    } elseif (!empty($raw['kode_produk']) || !empty($raw['kode'])) {
                        $node = dt17_routing_find_virtual($raw['kode_produk'] ?? $raw['kode']);
                        if ($node) {
                            $leg = dt17_routing_node_to_leg($node, $primary['server']);
                            if ($leg) $leg['sumber'] = 'cadangan';
                            // Cadangan berupa node buatan bisa memiliki cadangan lagi.
                            if (is_array($node['fallback_suppliers'] ?? null)) {
                                foreach ($node['fallback_suppliers'] as $sub) $queue[] = $sub;
                            }
                        }
                    }
                } elseif (is_string($raw) && trim($raw) !== '') {
                    $token = strtoupper(trim($raw));
                    if (strpos($token, ':') !== false) {
                        // Format "API3:PLK21" atau "api3|PLK21".
                        $parts = preg_split('/[:|]/', $token, 2);
                        $leg = dt17_routing_node_to_leg([
                            'target_server'      => $parts[0],
                            'kode_produk_tujuan' => $parts[1] ?? '',
                        ], $primary['server']);
                        if ($leg) $leg['sumber'] = 'cadangan';
                    } else {
                        $node = dt17_routing_find_virtual($token);
                        if ($node) {
                            $leg = dt17_routing_node_to_leg($node, $primary['server']);
                            if ($leg) $leg['sumber'] = 'cadangan';
                            if (is_array($node['fallback_suppliers'] ?? null)) {
                                foreach ($node['fallback_suppliers'] as $sub) $queue[] = $sub;
                            }
                        } else {
                            // Cadangan dengan SKU sama di server berbeda: "API3" saja.
                            $srvOnly = dt17_routing_norm_server($token);
                            if ($srvOnly !== '') {
                                $leg = $primary;
                                $leg['server']  = $srvOnly;
                                $leg['sumber']  = 'cadangan';
                                $leg['catatan'] = 'SKU sama, supplier cadangan';
                            }
                        }
                    }
                }

                if (!$leg) continue;
                $key = $leg['server'] . '|' . $leg['sku'];
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $legs[] = $leg;
            }
            return $legs;
        }
    }

    // Kegagalan mana yang AMAN dialihkan ke supplier cadangan?
    // AMAN  : supplier menolak eksplisit (produk gangguan / kosong / tidak dikenal / saldo supplier habis)
    // TIDAK : timeout, koneksi putus, respon kosong/HTML, pending -> order bisa saja SUDAH terkirim.
    if (!function_exists('dt17_routing_failure_is_safe')) {
        function dt17_routing_failure_is_safe($status, $msgText, $httpCode = 0, $isNoResponse = false) {
            if (strtoupper((string)$status) !== 'GAGAL') return false;
            if ($isNoResponse) return false;
            if ($httpCode >= 500 || $httpCode === 0) return false;
            $t = strtolower((string)$msgText);
            if ($t === '' || trim($t) === '-' || preg_match('/<html|<!doctype|<body|insufficient storage/i', $t)) return false;
            if (preg_match('/(timeout|timed out|curl|koneksi|connection|network|socket|bad gateway|service unavailable|menggantung|sudah pernah|duplicate|duplikat|duplikasi)/i', $t)) return false;
            $safePatterns = '/(produk\s*(gangguan|kosong|tidak\s*tersedia|tidak\s*dikenal|tidak\s*ada|nonaktif|invalid|salah)|kode\s*produk\s*(tidak|salah)|sku\s*(tidak|salah)|stok\s*(kosong|habis|tidak)|out\s*of\s*stock|stock\s*(empty|habis)|saldo\s*(pusat|supplier|provider|reseller|admin|upstream)?\s*(tidak|kurang|habis|mencukupi|kosong)|balance\s*(not\s*enough|insufficient)|insufficient\s*balance|admin\s*belum\s*restok|produk\s*di\s*hentikan|maintenance|ditolak|failed|invalid\s*product)/i';
            return (bool)preg_match($safePatterns, $t);
        }
    }

    if (!function_exists('dt17_routing_kondisi_bisa_rerout')) {
        // Haruskah order dieksekusi lewat mesin routing?
        // Cukup bila ada jalur peta (1 leg pun berlaku) -- BUKAN hanya bila bisa rerout.
        // Bug lama: node dengan satu tujuan (pengalihan murni) dianggap "tidak bisa
        // rerout" sehingga order dikirim langsung ke supplier asal (pengalihan hilang).
        function dt17_routing_kondisi_pakai_engine($plan) {
            return is_array($plan) && !empty($plan['sumber_peta']) && !empty($plan['legs']);
        }
    }

    if (!function_exists('dt17_routing_kondisi_bisa_rerout')) {
        function dt17_routing_kondisi_bisa_rerout($plan) {
            return is_array($plan) && !empty($plan['sumber_peta']) && !empty($plan['bisa_rerout']) && count($plan['legs']) > 1;
        }
    }

    // ========================================================================
    // INTI: SUSUN RENCANA ROUTING (dipanggil sekali sebelum eksekusi order).
    //   $ctx: kode, server_asal, harga_jual (0 = ikut modal), markup, user,
    //         cfg (host api config), src_harga_modal (harga modal produk asli
    //         saat sumber = produk asli).
    // ========================================================================
    if (!function_exists('dt17_routing_build_plan')) {
        function dt17_routing_build_plan($ctx) {
            $kode        = dt17_routing_norm_code($ctx['kode'] ?? '');
            $serverAsal  = dt17_routing_norm_server($ctx['server_asal'] ?? 'api1', 'api1');
            $userMarkup  = (int)($ctx['markup'] ?? 0);
            $fixedSell   = (int)($ctx['harga_jual'] ?? 0);
            $srcModal    = (int)($ctx['src_harga_modal'] ?? 0);
            $cfg         = is_array($ctx['cfg'] ?? null) ? $ctx['cfg'] : [];

            $plan = [
                'kode'          => $kode,
                'server_asal'   => $serverAsal,
                'sumber_peta'   => false,
                'sumber_tipe'   => 'asli',
                'sumber'        => null,
                'legs'          => [],
                'harga_jual'    => 0,
                'harga_jual_fix' => false,
                'bisa_rerout'   => false,
                'node'          => null,
                'mode_alih'     => false,
                'jalur_peta'    => false,
            ];

            // ---- 1. Apakah kode ini node Produk Buatan? ----
            $vp = dt17_routing_find_virtual($kode);
            if ($vp) {
                $active = isset($vp['status_aktif']) ? (bool)$vp['status_aktif'] : true;
                if (!$active) {
                    $plan['error'] = 'Produk [' . $kode . '] dalam status NONAKTIF di Peta Alur.';
                    return $plan;
                }
                $plan['sumber_peta'] = true;
                $plan['sumber_tipe'] = 'buatan';
                $plan['node']        = $vp;
                // MODE ALIHKAN: kode node = kode produk ASLI yang sudah ada di supplier.
                // Pembelian produk asli tsb dialihkan ke supplier pada node.
                // Tidak menambah produk ke katalog; cukup 1 leg untuk berlaku.
                $plan['mode_alih']  = (strtolower(trim((string)($vp['mode_routing'] ?? 'buatan'))) === 'alihkan');
                $plan['jalur_peta'] = true;
                $plan['sumber']      = [
                    'kode'  => $kode,
                    'nama'  => trim((string)($vp['nama_produk'] ?? ($vp['nama'] ?? $kode))),
                    'server' => $serverAsal,
                ];
                $plan['legs'] = dt17_routing_build_legs($vp, $serverAsal);
                // HARGA JUAL: selalu harga_jual produk asal (+ markup user bila ada).
                // MODE ALIHKAN: produk asli dijual dengan harga asalnya sendiri
                // (modal supplier asal + markup user). Harga node diabaikan agar
                // pengalihan tidak mengubah harga yang dilihat pembeli.
                if ($plan['mode_alih'] && $srcModal > 0) {
                    $plan['harga_jual']     = max(0, $srcModal + $userMarkup);
                    $plan['harga_jual_fix'] = true;
                    $sell = 0;
                } else {
                    $sell = (int)($vp['harga_jual'] ?? ($vp['harga'] ?? 0));
                }
                if ($sell > 0) {
                    $plan['harga_jual']     = max(0, $sell + $userMarkup);
                    $plan['harga_jual_fix'] = true;
                } elseif ($fixedSell > 0) {
                    $plan['harga_jual']     = $fixedSell;
                    $plan['harga_jual_fix'] = true;
                }
            } else {
                // ---- 2. Sumber = Produk ASLI. Bisa jadi sumber routing bila ada
                //         node peta yang targetnya produk asli tersebut. ----
                $alias = dt17_routing_find_alias_for_target($serverAsal, $kode);
                if ($alias) {
                    $plan['sumber_peta'] = true;
                    $plan['sumber_tipe'] = 'asli';
                    $plan['node']        = $alias;
                    $plan['sumber']      = [
                        'kode'   => $kode,
                        'nama'   => dt17_routing_norm_code($alias['nama_produk'] ?? '') !== '' ? trim((string)$alias['nama_produk']) : $kode,
                        'server' => $serverAsal,
                    ];
                    $plan['legs'] = dt17_routing_build_legs($alias, $serverAsal);
                } else {
                    // Produk asli tanpa node peta -> jalur normal (tanpa failover cadangan).
                    $plan['legs'] = [[
                        'server'      => $serverAsal,
                        'sku'         => $kode,
                        'harga_modal' => $srcModal,
                        'nama'        => $kode,
                        'sumber'      => 'asli',
                        'kode_peta'   => '',
                        'catatan'     => '',
                    ]];
                }

                // Harga jual produk asli = modal asli + markup (perilaku lama, tidak berubah).
                if ($srcModal > 0) {
                    $plan['harga_jual']     = max(0, $srcModal + $userMarkup);
                    $plan['harga_jual_fix'] = true;
                } elseif ($fixedSell > 0) {
                    $plan['harga_jual']     = $fixedSell;
                    $plan['harga_jual_fix'] = true;
                }
            }

            // Leg pertama adalah identitas jalur utama.
            if (!empty($plan['legs'][0])) {
                $plan['server_tujuan'] = $plan['legs'][0]['server'];
                $plan['sku_tujuan']    = $plan['legs'][0]['sku'];
            }

            // Jalur peta SAH bila node menetapkan supplier tujuan (leg pertama).
            // Ini dipakai untuk memutuskan eksekusi lewat mesin routing.
            $plan['jalur_peta'] = $plan['sumber_peta'] && !empty($plan['legs']);

            // Cadangan (failover antar supplier) hanya bila ada >1 leg.
            $plan['bisa_rerout'] = $plan['jalur_peta'] && count($plan['legs']) > 1;

            return $plan;
        }
    }

    // ========================================================================
    // RESOLUSI HARGA: dipertahankan untuk kompatibilitas pemanggil lama.
    // ========================================================================
    if (!function_exists('dt17_routing_resolve_price')) {
        function dt17_routing_resolve_price($plan, $context = []) {
            if (!is_array($plan)) return 0;
            if (!empty($plan['harga_jual_fix'])) return max(0, (int)$plan['harga_jual']);
            if (!empty($plan['legs'][0]['harga_modal'])) {
                return max(0, (int)$plan['legs'][0]['harga_modal'] + (int)($context['markup'] ?? 0));
            }
            return max(0, (int)($plan['harga_jual'] ?? 0));
        }
    }

    // Keterangan catatan harga (audit trail transaksi).
    if (!function_exists('dt17_routing_price_note')) {
        function dt17_routing_price_note($plan) {
            $legs = is_array($plan['legs'] ?? null) ? $plan['legs'] : [];
            if (empty($legs)) return '';
            $modal = (int)($legs[0]['harga_modal'] ?? 0);
            $jual  = (int)($plan['harga_jual'] ?? 0);
            if ($modal <= 0 || $jual <= 0) return '';
            $diff = $jual - $modal;
            if ($diff >= 0) return 'Margin ' . $legs[0]['server'] . ' +Rp' . number_format($diff, 0, ',', '.');
            return 'RUGI DIIZINKAN ' . $legs[0]['server'] . ' -Rp' . number_format(abs($diff), 0, ',', '.');
        }
    }

    // Catatan untuk ledger_charge (mengikuti format lama + info routing).
    if (!function_exists('dt17_routing_charge_note')) {
        function dt17_routing_charge_note($plan, $fallbackNote = '') {
            $legs = is_array($plan['legs'] ?? null) ? $plan['legs'] : [];
            if (empty($legs)) return $fallbackNote;
            $parts = [];
            foreach (array_slice($legs, 0, 3) as $i => $leg) {
                $tag   = ($i === 0) ? 'utama' : 'cadangan';
                $parts[] = strtoupper($leg['server']) . ':' . $leg['sku'] . '(' . $tag . ')';
            }
            $note = 'Routing Jalur ' . implode(' > ', $parts);
            $pn   = dt17_routing_price_note($plan);
            if ($pn !== '') $note .= ' | Harga Jual Asal | ' . $pn;
            return $note . ($fallbackNote !== '' ? ' | ' . $fallbackNote : '');
        }
    }

    // ========================================================================
    // LEG: tampilan nama mata uang & helper pencarian produk live.
    // ========================================================================
    if (!function_exists('dt17_routing_find_in_items')) {
        function dt17_routing_find_in_items($items, $sku) {
            $clean = dt17_routing_norm_code($sku);
            if ($clean === '' || !is_array($items)) return null;
            foreach ($items as $it) {
                if (!is_array($it)) continue;
                $c = dt17_routing_norm_code($it['kode'] ?? ($it['kode_produk'] ?? ($it['code'] ?? '')));
                if ($c === $clean) return $it;
            }
            return null;
        }
    }

    if (!function_exists('dt17_routing_xla_alias')) {
        function dt17_routing_xla_alias($srv, $sku) {
            if (dt17_routing_norm_server($srv) !== 'api1') return $sku;
            if ($sku === 'XLA75') return 'XLB75';
            if ($sku === 'XLB75') return 'XLA75';
            return $sku;
        }
    }

    if (!function_exists('dt17_routing_is_item_down')) {
        function dt17_routing_is_item_down($item) {
            if (!is_array($item)) return true;
            $stRaw = strtoupper(trim((string)($item['status'] ?? 'READY')));
            if (in_array($stRaw, ['GANGGUAN', 'KOSONG', 'CLOSE', 'CLOSED', 'NONAKTIF', 'OFF', 'MAINTENANCE', 'TUTUP'], true)) return true;
            if (!empty($item['gangguan']) && (int)$item['gangguan'] === 1) return true;
            if (!empty($item['kosong']) && (int)$item['kosong'] === 1) return true;
            $hasStock = array_key_exists('stock', $item) && $item['stock'] !== null && $item['stock'] !== '' && $item['stock'] !== '-';
            if ($hasStock) {
                $n = (int)$item['stock'];
                if ($n <= 0) return true;
            }
            return false;
        }
    }

    // ========================================================================
    // CACHE KATALOG LIVE PER REQUEST (maks 1 fetch per server per request).
    // ========================================================================
    if (!function_exists('dt17_routing_live_list')) {
        function dt17_routing_live_list($srv, $cfg = []) {
            static $memo = [];

            // Reset cache katalog per request (dipakai test & proses panjang agar
            // status supplier yang sudah pulih bisa terbaca ulang).
            if (isset($GLOBALS['DT17_ROUTING_LIVE_RESET'])) {
                $memo = [];
                unset($GLOBALS['DT17_ROUTING_LIVE_RESET']);
            }
            $key = dt17_routing_norm_server($srv);
            if (isset($memo[$key])) return $memo[$key];

            $list = [];
            if (function_exists('dt17_routing_fetch_live_products')) {
                $list = dt17_routing_fetch_live_products($key, $cfg);
            }
            $memo[$key] = is_array($list) ? $list : [];
            return $memo[$key];
        }
    }

    // ========================================================================
    // Cek ketersediaan 1 leg (dipakai untuk gating harga & info peta).
    // Mengembalikan: ['ada'=>bool,'down'=>bool,'stock'=>int,'status'=>str]
    // ========================================================================
    if (!function_exists('dt17_routing_leg_status')) {
        function dt17_routing_leg_status($leg, $cfg = []) {
            $out = ['ada' => false, 'down' => true, 'stock' => 0, 'status' => 'TIDAK ADA'];
            if (!is_array($leg) || empty($leg['server']) || empty($leg['sku'])) return $out;
            $srv = dt17_routing_norm_server($leg['server']);
            $sku = dt17_routing_norm_code($leg['sku']);

            if ($srv === 'api4') {
                $items = dt17_routing_live_list('api4', $cfg);
                $item  = dt17_routing_find_in_items($items, $sku);
                if ($item) {
                    $out['ada'] = true;
                    $out['down'] = dt17_routing_is_item_down($item);
                    $out['stock'] = (int)($item['stock'] ?? 99);
                    $out['status'] = strtoupper((string)($item['status'] ?? 'READY'));
                }
                return $out;
            }

            $aliases = array_unique([$sku, dt17_routing_xla_alias($srv, $sku)]);
            foreach ($aliases as $try) {
                $item = dt17_routing_find_in_items(dt17_routing_live_list($srv, $cfg), $try);
                if ($item) {
                    $out['ada']   = true;
                    $out['down']  = dt17_routing_is_item_down($item);
                    $out['stock'] = (int)($item['stock'] ?? ($item['stok'] ?? 99));
                    $out['status'] = strtoupper((string)($item['status'] ?? 'READY'));
                    break;
                }
            }
            return $out;
        }
    }

    // ========================================================================
    // EKSEKUSI 1 LEG SUPPLIER (HTTP call murni, tanpa sentuh saldo/DB).
    // Mengembalikan:
    //   ok(bool)            -> status final upstream (BERHASIL)
    //   pending(bool)       -> menunggu / ambigu
    //   safe_fail(bool)     -> AMAN untuk mencoba supplier cadangan
    //   status, sn, message, raw, ref, http_code, no_response
    // ========================================================================
    if (!function_exists('dt17_routing_execute_leg')) {
        function dt17_routing_execute_leg($leg, $target, $refid, $cfg = [], $kodeAsal = '') {
            $srv = dt17_routing_norm_server($leg['server'] ?? '');
            $sku = dt17_routing_norm_code($leg['sku'] ?? '');
            $res = [
                'server' => $srv, 'sku' => $sku, 'ok' => false, 'pending' => false,
                'safe_fail' => false, 'status' => 'GAGAL', 'sn' => '-',
                'message' => '', 'raw' => '', 'ref' => (string)$refid, 'http_code' => 0,
                'no_response' => false,
            ];
            if ($srv === '' || $sku === '' || $target === '' || $refid === '') {
                $res['message'] = 'Parameter routing tidak lengkap';
                return $res;
            }

            if ($srv === 'api1') {
                $api1Cfg     = $cfg['api1'] ?? [];
                $baseUrlNew  = $api1Cfg['baseUrlNew'] ?? 'http://213.163.206.110:3333/api';
                $payload = [
                    'req'          => 'topup',
                    'kodereseller' => $api1Cfg['kodereseller'] ?? '',
                    'produk'       => $sku,
                    'msisdn'       => $target,
                    'reffid'       => $refid,
                    'time'         => date('His'),
                    'pin'          => $api1Cfg['pin'] ?? '',
                    'password'     => $api1Cfg['password'] ?? '',
                ];
                $ch = curl_init($baseUrlNew);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => json_encode($payload),
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_TIMEOUT        => 35,
                ]);
                $raw = curl_exec($ch);
                $err = curl_error($ch);
                $res['http_code'] = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($raw === false || $err) {
                    $res['no_response'] = true;
                    $res['message'] = 'Gagal menghubungi Supplier API 1: ' . ($err ?: 'Tidak ada respon');
                    return $res;
                }
                $res['raw']  = (string)$raw;
                $json        = json_decode((string)$raw, true);
                $msgText     = is_array($json) ? ($json['body_respon'] ?? ($json['message'] ?? ($json['msg'] ?? ''))) : (string)$raw;
                $res['status']  = detect_trx_status($json, $msgText);
                $res['sn']      = clean_api_message($json['sn'] ?? ($json['serial_number'] ?? '-'));
                $res['message'] = clean_api_message($msgText ?: 'Order sedang diproses');
            } elseif ($srv === 'api2') {
                $api2Cfg  = $cfg['api2'] ?? [];
                $api2Key  = trim((string)($api2Cfg['apiKey'] ?? ($api2Cfg['api_key'] ?? '')));
                $api2Base = rtrim((string)($api2Cfg['baseUrl'] ?? 'https://end.kaje-store.com'), '/');
                if ($api2Key === '') {
                    $res['message'] = 'Kredensial Supplier API 2 belum diatur';
                    return $res;
                }
                $ch = curl_init($api2Base . '/api/service/transaction/order');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => json_encode(['destination' => $target, 'ref_id' => $refid, 'code' => $sku], JSON_UNESCAPED_SLASHES),
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'accept: application/json', 'x-api-key: ' . $api2Key],
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_TIMEOUT        => 35,
                ]);
                $raw = curl_exec($ch);
                $err = curl_error($ch);
                $res['http_code'] = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($raw === false || $err) {
                    $res['no_response'] = true;
                    $res['message'] = 'Gagal menghubungi Supplier API 2: ' . ($err ?: 'Tidak ada respon');
                    return $res;
                }
                $res['raw']   = (string)$raw;
                $json         = json_decode((string)$raw, true);
                $orderData    = is_array($json) ? ($json['data'] ?? []) : [];
                $msgText      = (string)($orderData['message'] ?? (is_array($json) ? ($json['message'] ?? (string)$raw) : (string)$raw));
                $res['status'] = detect_trx_status($orderData, $msgText);
                if (is_array($json) && isset($json['success']) && $json['success'] === false) {
                    $res['status'] = 'GAGAL';
                }
                $res['sn']      = clean_api_message($orderData['serial_number'] ?? '-');
                $res['message'] = clean_api_message($msgText ?: 'Order sedang diproses');
            } elseif ($srv === 'api3') {
                $api3Cfg  = $cfg['api3'] ?? [];
                $api3Key  = trim((string)($api3Cfg['secret_key'] ?? ($api3Cfg['apiKey'] ?? '')));
                $api3Base = rtrim((string)($api3Cfg['baseUrl'] ?? 'https://api.ics-store.my.id/api/reseller'), '/');
                if ($api3Key === '') {
                    $res['message'] = 'Kredensial Supplier API 3 belum diatur';
                    return $res;
                }
                $ch = curl_init($api3Base . '/trx');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => json_encode(['product_code' => $sku, 'dest_number' => $target, 'ref_id_custom' => $refid], JSON_UNESCAPED_SLASHES),
                    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $api3Key, 'Accept: application/json', 'Content-Type: application/json'],
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_TIMEOUT        => 35,
                ]);
                $raw = curl_exec($ch);
                $err = curl_error($ch);
                $res['http_code'] = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($raw === false || $err) {
                    $res['no_response'] = true;
                    $res['message'] = 'Gagal menghubungi Supplier API 3: ' . ($err ?: 'Tidak ada respon');
                    return $res;
                }
                $res['raw']  = (string)$raw;
                $json        = json_decode((string)$raw, true);
                $orderData   = is_array($json) ? ($json['data'] ?? []) : [];
                $msgText     = (string)($orderData['message'] ?? (is_array($json) ? ($json['message'] ?? (string)$raw) : (string)$raw));
                $upSt        = strtolower(trim((string)($orderData['status'] ?? 'pending')));
                if (is_array($json) && isset($json['success']) && $json['success'] === false) {
                    $res['status'] = 'GAGAL';
                } elseif ($upSt === 'success') {
                    $res['status'] = 'BERHASIL';
                } elseif ($upSt === 'failed') {
                    $res['status'] = 'GAGAL';
                } else {
                    $res['status'] = detect_trx_status($json, $msgText);
                }
                $res['sn']      = clean_api_message($orderData['sn'] ?? ($orderData['note'] ?? '-'));
                $res['message'] = clean_api_message($msgText ?: 'Order sedang diproses');
            } elseif ($srv === 'api4') {
                if (!function_exists('call_okeconnect_api')) {
                    $res['message'] = 'Gateway API 4 (OkeConnect) tidak tersedia';
                    return $res;
                }
                $gwRes = call_okeconnect_api([
                    'type'    => 'order',
                    'product' => $sku,
                    'dest'    => $target,
                    'refID'   => $refid,
                ]);
                $rawText         = $gwRes['raw_response'] ?? (is_string($gwRes) ? $gwRes : json_encode($gwRes));
                $isHtmlApi4      = (bool)preg_match('/<html|<!doctype|<body|<title>50[0-9]|insufficient storage/i', (string)$rawText);
                $isAmbiguousApi4 = !empty($gwRes['is_error']) || $isHtmlApi4 || trim((string)$rawText) === '' || trim((string)$rawText) === '-';
                if ($isAmbiguousApi4) {
                    // Ikuti perilaku lama: cek status sekali, tapi TIDAK rerout otomatis (ambigu).
                    sleep(2);
                    $chkApi4    = call_okeconnect_api(['check' => 1, 'type' => 'check', 'product' => $sku, 'dest' => $target, 'refID' => $refid]);
                    $chkRawApi4 = $chkApi4['raw_response'] ?? (is_string($chkApi4) ? $chkApi4 : '');
                    if (empty($chkApi4['is_error']) && trim((string)$chkRawApi4) !== '' && !preg_match('/<html|<!doctype|<body|<title/i', (string)$chkRawApi4)) {
                        $res['raw']     = (string)$chkRawApi4;
                        $res['status']  = detect_trx_status($chkApi4, $chkRawApi4);
                        $res['sn']      = extract_sn_from_message($chkRawApi4);
                        $res['message'] = clean_api_message($chkRawApi4 ?: 'Order sedang diproses');
                    } else {
                        $res['pending'] = true;
                        $res['status']  = 'PENDING';
                        $res['message'] = 'Order telah dikirim ke supplier, sedang menunggu konfirmasi status';
                        $res['raw']     = (string)$rawText;
                    }
                } else {
                    $res['raw']     = (string)$rawText;
                    $res['status']  = detect_trx_status($gwRes, $rawText);
                    $res['sn']      = extract_sn_from_message($rawText);
                    $res['message'] = clean_api_message($rawText ?: 'Order sedang diproses');
                }
            } else {
                $res['message'] = 'Server supplier tidak dikenal: ' . $srv;
                return $res;
            }

            $res['ok'] = ($res['status'] === 'BERHASIL');
            if ($res['status'] === 'PENDING') $res['pending'] = true;
            $res['safe_fail'] = dt17_routing_failure_is_safe(
                $res['status'],
                $res['raw'] !== '' ? $res['raw'] : $res['message'],
                $res['http_code'],
                $res['no_response']
            );
            return $res;
        }
    }

    // ========================================================================
    // EKSEKUSI BERANTAI: coba supplier utama, lalu cadangan (hanya bila AMAN).
    // Mengembalikan hasil akhir + riwayat percobaan.
    // ========================================================================
    if (!function_exists('dt17_routing_execute')) {
        function dt17_routing_execute($plan, $target, $refidUtama, $cfg = [], $maxAttempts = 4) {
            $legs = is_array($plan['legs'] ?? null) ? $plan['legs'] : [];
            $out  = [
                'ok' => false, 'pending' => false, 'status' => 'GAGAL', 'sn' => '-', 'message' => '',
                'leg' => null, 'attempts' => [], 'ref_final' => $refidUtama,
                'is_emergency' => false, 'out_of_balance' => false, 'all_safe_fail' => false,
            ];
            if (empty($legs)) {
                $out['message'] = 'Rencana routing kosong';
                return $out;
            }

            $attempt = 0;
            foreach ($legs as $idx => $leg) {
                if ($attempt >= $maxAttempts) break;
                $attempt++;
                // RefID: leg pertama memakai refid utama, leg cadangan memakai ref bergaya sama + suffix.
                $refLeg = (string)$refidUtama;
                if ($idx > 0) {
                    $baseRef = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)$refidUtama);
                    $refLeg  = substr($baseRef, 0, 40) . '-' . $idx;
                }

                // Leg cadangan yang SKU-nya TIDAK ADA di katalog supplier pasti gagal.
                // Lewati lebih awal agar tidak membuang waktu / memicu error kirim.
                // (Leg utama tetap dicoba: katalog bisa belum sinkron / endpoint down.)
                // Hanya boleh skip bila katalog BENAR-BENAR terbaca (tidak kosong karena
                // gangguan). Jika fetch katalog gagal/kosong, tetap coba order.
                if ($idx > 0) {
                    $catalogLeg  = dt17_routing_live_list($leg['server'], $cfg);
                    $stLeg       = dt17_routing_leg_status($leg, $cfg);
                    $catalogOk   = is_array($catalogLeg) && count($catalogLeg) > 0;
                    if ($catalogOk && empty($stLeg['ada'])) {
                        $out['attempts'][] = [
                            'server'      => $leg['server'],
                            'sku'         => $leg['sku'],
                            'ref'         => $refLeg,
                            'status'      => 'DILEWATI',
                            'ok'          => false,
                            'pending'     => false,
                            'safe_fail'   => true,
                            'http_code'   => 0,
                            'message'     => 'SKU tidak ada di katalog supplier ' . strtoupper($leg['server']) . ' (dilewati)',
                            'sn'          => '-',
                            'harga_modal' => (int)($leg['harga_modal'] ?? 0),
                            'skipped'     => true,
                        ];
                        continue;
                    }
                }

                $r = dt17_routing_execute_leg($leg, $target, $refLeg, $cfg, $plan['kode'] ?? '');
                $out['out_of_balance'] = (!$r['ok'] && !$r['pending'] && function_exists('is_upstream_out_of_balance'))
                    ? is_upstream_out_of_balance((string)$r['raw'], [])
                    : false;
                $out['is_emergency'] = $out['out_of_balance'] && function_exists('is_emergency_mode_active') && is_emergency_mode_active();
                $rec = [
                    'server'      => $r['server'],
                    'sku'         => $r['sku'],
                    'ref'         => $refLeg,
                    'status'      => $r['status'],
                    'ok'          => $r['ok'],
                    'pending'     => $r['pending'],
                    'safe_fail'   => $r['safe_fail'],
                    'http_code'   => $r['http_code'],
                    'message'     => $r['message'],
                    'sn'          => $r['sn'],
                    'harga_modal' => (int)($leg['harga_modal'] ?? 0),
                ];
                $out['attempts'][] = $rec;

                if ($r['ok']) {
                    $out['ok']      = true;
                    $out['status']  = 'BERHASIL';
                    $out['sn']      = $r['sn'];
                    $out['message'] = $r['message'];
                    $out['leg']     = $leg;
                    $out['ref_final'] = $refLeg;
                    return $out;
                }

                if (!$r['safe_fail']) {
                    // Tidak aman dialihkan -> hentikan di sini (status apa adanya).
                    $out['status']  = $r['pending'] ? 'PENDING' : 'GAGAL';
                    $out['pending'] = $r['pending'];
                    $out['sn']      = $r['sn'];
                    $out['message'] = $r['message'];
                    $out['leg']     = $leg;
                    $out['ref_final'] = $refLeg;
                    return $out;
                }
                // Aman gagal -> lanjut ke supplier cadangan berikutnya.
                $out['leg']       = $leg;      // leg terakhir yang BENAR-BENAR dicoba
                $out['ref_final'] = $refLeg;   // RefID yang benar-benar terkirim
            }

            // Semua percobaan selesai tanpa sukses.
            $last = end($out['attempts']);
            $allSafe = !empty($out['attempts']);
            foreach ($out['attempts'] as $a) {
                if (empty($a['safe_fail'])) $allSafe = false;
            }
            $out['all_safe_fail'] = $allSafe;
            $out['status']  = 'GAGAL';
            $out['message'] = is_array($last) ? (string)$last['message'] : 'Semua supplier tujuan gagal';
            $out['sn']      = is_array($last) ? (string)$last['sn'] : '-';
            // Leg final = leg terakhir yang benar-benar dicoba (leg bisa di-skip,
            // jadi index attempts TIDAK boleh dipakai untuk memetakan ke $legs).
            return $out;
        }
    }

    // ========================================================================
    // HELPER PETA: cek ketersediaan jalur (bisa dipakai UI / kalkulasi harga).
    // ========================================================================
    if (!function_exists('dt17_routing_plan_available')) {
        function dt17_routing_plan_available($plan, $cfg = []) {
            if (!is_array($plan) || empty($plan['legs'])) return false;
            if (empty($plan['sumber_peta'])) return true; // jalur asli: biar upstream yang menentukan
            foreach ($plan['legs'] as $leg) {
                $st = dt17_routing_leg_status($leg, $cfg);
                if ($st['ada'] && !$st['down']) return true;
            }
            return false;
        }
    }

    // Label meta untuk produk buatan (penanda "BUATAN" pada katalog).
    if (!function_exists('dt17_routing_product_meta')) {
        function dt17_routing_product_meta($vp, $fallbackSrv = 'api1') {
            if (!is_array($vp)) return [];
            $legs   = dt17_routing_build_legs($vp, $fallbackSrv);
            $legsTo = [];
            foreach ($legs as $lg) {
                $legsTo[] = [
                    'server'      => $lg['server'],
                    'sku'         => $lg['sku'],
                    'harga_modal' => (int)$lg['harga_modal'],
                    'sumber'      => $lg['sumber'],
                ];
            }
            return [
                'produk_tipe'         => 'buatan',
                'is_virtual'          => true,
                'routing_chain'       => $legsTo,
                'routing_summary'     => implode(' > ', array_map(function ($l) { return strtoupper($l['server']) . ':' . $l['sku']; }, $legsTo)),
                'routing_harga_jual'  => (int)($vp['harga_jual'] ?? ($vp['harga'] ?? 0)),
                'routing_bisa_rerout' => count($legs) > 1,
            ];
        }
    }

    // Ringkas rantai routing menjadi label pendek untuk katalog/etalase:
    //   ['API4:PLS20K', 'API3:PLK21']  ->  ['utama' => 'API4:PLS20K', 'cadangan' => [...]]
    if (!function_exists('dt17_routing_meta_chains')) {
        function dt17_routing_meta_chains($vp, $fallbackSrv = 'api1') {
            $meta = dt17_routing_product_meta($vp, $fallbackSrv);
            $out  = [];
            foreach (($meta['routing_chain'] ?? []) as $i => $leg) {
                $out[] = [
                    'posisi' => $i === 0 ? 'utama' : 'cadangan',
                    'label'  => strtoupper($leg['server']) . ':' . $leg['sku'],
                    'server' => $leg['server'],
                    'sku'    => $leg['sku'],
                ];
            }
            return $out;
        }
    }
}
