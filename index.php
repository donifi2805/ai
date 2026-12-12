<?php
header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Otomatis teruskan parameter callback Google WebView & link email reset/verifikasi sandi
$forwardKeys = ['session_token', 'token', 'auth_token', 'verify_token', 'reset_token', 'error', 'auth_error'];
$hasAuthParam = false;
foreach ($forwardKeys as $fk) {
    if (isset($_GET[$fk]) && $_GET[$fk] !== '') {
        $hasAuthParam = true;
        break;
    }
}

if ($hasAuthParam) {
    $targetPath = 'ppob/';
    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . $targetPath . ($queryString !== '' ? ('?' . $queryString) : ''), true, 302);
    exit;
}
?>
<?php
$apkPreviewImages = [];
$previewDir = __DIR__ . '/icon_landingpage';
if (is_dir($previewDir)) {
    $exts = ['jpg', 'jpeg', 'png', 'webp'];
    for ($i = 1; $i <= 6; $i++) {
        foreach ($exts as $ext) {
            $candidate = $previewDir . '/' . $i . '.' . $ext;
            if (is_file($candidate)) {
                $apkPreviewImages[] = 'icon_landingpage/' . $i . '.' . $ext . '?v=' . @filemtime($candidate);
                break;
            }
        }
    }
    if (empty($apkPreviewImages)) {
        $found = @glob($previewDir . '/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE);
        if (is_array($found) && !empty($found)) {
            natsort($found);
            foreach (array_slice(array_values($found), 0, 6) as $fp) {
                $apkPreviewImages[] = 'icon_landingpage/' . basename($fp) . '?v=' . @filemtime($fp);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#002dbb">
    <title>dompul.shop — Portal Layanan PPOB &amp; Konter Terlengkap</title>
    <script src="/block404_guard.js"></script>

    <script>
    (function(){
      try {
        var p = new URLSearchParams(window.location.search || '');
        var h = (window.location.hash || '').toLowerCase();
        if (p.get('pilih') === '1' || p.get('choose') === '1' || p.get('apk') === '1' || p.get('download') === '1' || p.get('preview') === '1' || h === '#apk' || h === '#download') return;
    
        var hasTok = !!(localStorage.getItem('dt17_user_session') || sessionStorage.getItem('dt17_user_session') || localStorage.getItem('dt17_session') || sessionStorage.getItem('dt17_session'));
        if (!hasTok) return;
        window.location.replace('ppob/');
      } catch (e) {}
    })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap"
      rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
    :root {
      --bg-page: #f6f8fc;
      --bg-card: rgba(255, 255, 255, 0.92);
      --bg-card-hover: #ffffff;
      --bg-chip: #f8fafc;
      --bg-soft: #eef4ff;
      --bg-header: rgba(246, 248, 252, 0.78);
      --text-main: #0f172a;
      --text-sub: #475569;
      --text-muted: #64748b;
      --border: rgba(15, 23, 42, 0.09);
      --border-soft: rgba(15, 23, 42, 0.06);
      --border-strong: rgba(37, 99, 235, 0.36);
      --brand: #002dbb;
      --brand-2: #2563eb;
      --cyan: #0ea5e9;
      --emerald: #059669;
      --emerald-light: #10b981;
      --shadow-card: 0 1px 2px rgba(15, 23, 42, 0.04), 0 18px 40px -22px rgba(15, 23, 42, 0.14);
      --shadow-hover: 0 4px 12px rgba(15, 23, 42, 0.06), 0 26px 52px -20px rgba(37, 99, 235, 0.22);
    }
    
    html.dark {
      --bg-page: #050811;
      --bg-card: rgba(13, 19, 35, 0.84);
      --bg-card-hover: rgba(17, 25, 46, 0.96);
      --bg-chip: rgba(30, 41, 59, 0.52);
      --bg-soft: rgba(37, 99, 235, 0.16);
      --bg-header: rgba(5, 8, 17, 0.76);
      --text-main: #f8fafc;
      --text-sub: #94a3b8;
      --text-muted: #64748b;
      --border: rgba(148, 163, 184, 0.14);
      --border-soft: rgba(148, 163, 184, 0.09);
      --border-strong: rgba(56, 189, 248, 0.42);
      --shadow-card: 0 1px 0 rgba(255, 255, 255, 0.04) inset, 0 22px 48px -20px rgba(0, 0, 0, 0.72);
      --shadow-hover: 0 1px 0 rgba(255, 255, 255, 0.07) inset, 0 28px 56px -18px rgba(14, 165, 233, 0.24);
    }
    
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      -webkit-tap-highlight-color: transparent;
    }
    
    body {
      min-height: 100vh;
      background-color: var(--bg-page);
      color: var(--text-main);
      position: relative;
      overflow-x: hidden;
      display: flex;
      flex-direction: column;
      -webkit-font-smoothing: antialiased;
      transition: background-color 0.25s ease, color 0.25s ease;
    }
    
    .site-header {
      position: sticky;
      top: 0;
      z-index: 30;
      background: var(--bg-header);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
    }
    .header-inner {
      max-width: 1120px;
      margin: 0 auto;
      padding: 14px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 11px;
      text-decoration: none;
      color: var(--text-main);
    }
    .brand-mark {
      width: 36px;
      height: 36px;
      border-radius: 9px;
      background: #0f172a;
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 15px;
      font-weight: 900;
      flex-shrink: 0;
    }
    html.dark .brand-mark { background: #2563eb; }
    .brand-text strong { display: block; font-size: 15.5px; font-weight: 800; letter-spacing: -0.03em; line-height: 1.15; }
    .brand-text span { display: block; font-size: 10.5px; font-weight: 600; color: var(--text-muted); margin-top: 2px; }
    .header-actions { display: flex; align-items: center; gap: 8px; }
    .live-pill {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 6px 11px;
      border-radius: 8px;
      background: var(--bg-card);
      border: 1px solid var(--border);
      color: var(--text-sub);
      font-size: 11px;
      font-weight: 700;
    }
    .live-dot { width: 7px; height: 7px; border-radius: 50%; background: #10b981; }
    .icon-btn {
      width: 36px;
      height: 36px;
      border-radius: 8px;
      border: 1px solid var(--border);
      background: var(--bg-card);
      color: var(--text-main);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 13.5px;
    }
    .icon-btn:hover { border-color: var(--text-muted); }
    .cs-btn {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      height: 36px;
      padding: 0 13px;
      border-radius: 8px;
      border: 1px solid var(--border);
      background: var(--bg-card);
      color: var(--text-main);
      text-decoration: none;
      font-size: 12px;
      font-weight: 700;
    }
    .cs-btn i { color: #0284c7; font-size: 13.5px; }
    .cs-btn:hover { border-color: var(--text-muted); }
    .main-wrap {
      position: relative;
      z-index: 10;
      flex: 1;
      max-width: 1120px;
      width: 100%;
      margin: 0 auto;
      padding: 36px 24px 32px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      gap: 28px;
    }
    .split-layout {
      display: grid;
      grid-template-columns: 1.15fr 0.85fr;
      gap: 36px;
      align-items: center;
    }
    .hero { text-align: left; max-width: 100%; margin: 0; }
    .hero-eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 4px 10px;
      border-radius: 6px;
      background: var(--bg-soft);
      border: 1px solid var(--border-strong);
      color: var(--brand);
      font-size: 11px;
      font-weight: 700;
      margin-bottom: 16px;
    }
    html.dark .hero-eyebrow { color: #93c5fd; }
    .eyebrow-dot { width: 6px; height: 6px; border-radius: 50%; background: #059669; }
    .hero h1 {
      font-size: clamp(28px, 3.8vw, 42px);
      font-weight: 800;
      line-height: 1.14;
      letter-spacing: -0.035em;
      color: var(--text-main);
      margin-bottom: 14px;
    }
    .text-grad {
      color: var(--brand-2);
      text-decoration: underline;
      text-decoration-color: rgba(16, 185, 129, 0.45);
      text-decoration-thickness: 4px;
      text-underline-offset: 6px;
    }
    html.dark .text-grad { color: #38bdf8; }
    .hero p { font-size: 14.5px; line-height: 1.65; color: var(--text-sub); font-weight: 500; margin-bottom: 18px; }
    .hero p b { color: var(--text-main); font-weight: 700; }
    .step-strip {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 10px;
      margin-top: 18px;
    }
    .step-box {
      padding: 11px 12px;
      border-radius: 10px;
      background: var(--bg-card);
      border: 1px solid var(--border);
    }
    .step-num {
      font-size: 10px;
      font-weight: 800;
      color: var(--emerald);
      text-transform: uppercase;
      letter-spacing: 0.04em;
      margin-bottom: 3px;
    }
    .step-box strong { display: block; font-size: 12px; font-weight: 800; color: var(--text-main); margin-bottom: 2px; }
    .step-box span { display: block; font-size: 11px; color: var(--text-sub); line-height: 1.35; }
    .session-banner {
      display: none;
      margin: 14px 0 0;
      padding: 9px 12px;
      border-radius: 8px;
      background: rgba(16, 185, 129, 0.1);
      border: 1px solid rgba(16, 185, 129, 0.3);
      color: #047857;
      font-size: 12px;
      font-weight: 700;
      align-items: center;
      gap: 8px;
    }
    html.dark .session-banner { color: #6ee7b7; }
    .session-banner.show { display: flex; }
    .portal-grid { display: block; margin: 0; }
    .portal-card {
      background: var(--bg-card-hover);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 24px 22px 20px;
      box-shadow: 0 12px 32px -12px rgba(15, 23, 42, 0.1);
    }
    html.dark .portal-card { box-shadow: 0 16px 36px -12px rgba(0, 0, 0, 0.55); }
    .portal-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
    .portal-head-left { display: flex; align-items: center; gap: 12px; }
    .portal-icon {
      width: 44px;
      height: 44px;
      border-radius: 11px;
      background: #059669;
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 19px;
      flex-shrink: 0;
    }
    .portal-badge {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      font-size: 10.5px;
      font-weight: 700;
      color: #059669;
      margin-bottom: 2px;
    }
    html.dark .portal-badge { color: #34d399; }
    .portal-title { font-size: 18px; font-weight: 800; letter-spacing: -0.02em; }
    .portal-path-chip {
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      padding: 4px 8px;
      border-radius: 6px;
      background: var(--bg-chip);
      border: 1px solid var(--border);
      color: var(--text-sub);
      font-size: 11px;
      font-weight: 700;
    }
    .portal-desc { font-size: 13px; line-height: 1.55; color: var(--text-sub); margin-bottom: 14px; }
    .feature-list { list-style: none; display: flex; flex-direction: column; gap: 7px; margin-bottom: 14px; }
    .feature-list li {
      display: flex;
      align-items: center;
      gap: 9px;
      padding: 8px 11px;
      border-radius: 9px;
      background: var(--bg-chip);
      border: 1px solid var(--border-soft);
      font-size: 12px;
      font-weight: 600;
      color: var(--text-main);
    }
    .feature-list li i { color: #059669; font-size: 11px; flex-shrink: 0; }
    .portal-cta {
      width: 100%;
      padding: 13px 16px;
      border: none;
      border-radius: 10px;
      background: #0f172a;
      font-size: 13.5px;
      font-weight: 800;
      color: #ffffff;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      transition: background-color 0.2s ease;
    }
    .portal-cta:hover { background: #1e293b; }
    html.dark .portal-cta { background: #2563eb; }
    html.dark .portal-cta:hover { background: #1d4ed8; }
    .cta-arrow {
      width: 26px;
      height: 26px;
      border-radius: 7px;
      background: rgba(255, 255, 255, 0.14);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 11.5px;
    }
    .portal-meta {
      margin-top: 12px;
      padding-top: 10px;
      border-top: 1px solid var(--border-soft);
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 11px;
      font-weight: 600;
      color: var(--text-muted);
    }
    .portal-meta code { font-family: ui-monospace, monospace; color: var(--text-sub); font-weight: 700; }
    .highlights {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
      padding-top: 18px;
      border-top: 1px solid var(--border);
    }
    .hl-item { display: flex; align-items: flex-start; gap: 10px; padding: 4px 2px; }
    .hl-ico {
      width: 32px;
      height: 32px;
      border-radius: 8px;
      background: var(--bg-soft);
      color: var(--brand-2);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      flex-shrink: 0;
    }
    html.dark .hl-ico { color: #38bdf8; }
    .hl-item strong { display: block; font-size: 12px; font-weight: 800; margin-bottom: 2px; }
    .hl-item p { font-size: 11px; color: var(--text-sub); line-height: 1.4; }
    .site-footer { position: relative; z-index: 10; border-top: 1px solid var(--border); background: var(--bg-header); }
    .footer-inner { max-width: 1120px; margin: 0 auto; padding: 13px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; font-size: 11.5px; color: var(--text-sub); font-weight: 600; }
    .footer-links { display: flex; align-items: center; gap: 16px; }
    .footer-links a { color: var(--text-main); text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; }
    .footer-links a:hover { color: var(--brand-2); }
    </style>
    <style id="compactViewportCss">
    .same-acct-pill { display: inline-flex; align-items: center; justify-content: center; gap: 7px; margin: 12px auto 0; padding: 7px 13px; border-radius: 12px; background: var(--bg-soft); border: 1px solid var(--border-strong); color: var(--brand); font-size: 11.5px; font-weight: 600; line-height: 1.35; max-width: 100%; }
    .same-acct-pill i { color: var(--emerald); font-size: 12px; flex-shrink: 0; }
    .same-acct-pill b { font-weight: 800; }
    html.dark .same-acct-pill { background: rgba(37, 99, 235, 0.16); color: #bfdbfe; }
    html.dark .same-acct-pill i { color: #34d399; }
    .portal-desc b { color: var(--text-main); font-weight: 700; }
    @media (max-width: 900px) {
      html:not(.fit-scroll), html:not(.fit-scroll) body { height: 100vh; height: 100dvh; min-height: 0; overflow: hidden; }
      html.fit-scroll, html.fit-scroll body { height: auto; min-height: 100dvh; overflow-y: auto; overflow-x: hidden; }
      .site-header { flex: 0 0 auto; padding-top: env(safe-area-inset-top, 0px); }
      .header-inner { padding: 9px 14px; gap: 8px; }
      .brand { gap: 9px; }
      .brand-mark { width: 32px; height: 32px; border-radius: 9px; font-size: 13.5px; }
      .brand-text strong { font-size: 14px; }
      .brand-text span { font-size: 9px; margin-top: 1px; }
      .header-actions { gap: 6px; }
      .live-pill { padding: 4px 8px; font-size: 9.5px; gap: 5px; }
      .live-pill span.live-txt { display: none; }
      .icon-btn { width: 32px; height: 32px; border-radius: 8px; font-size: 12px; }
      .cs-btn { height: 32px; padding: 0 10px; border-radius: 8px; font-size: 10.5px; }
      .cs-btn span { display: none; }
      .main-wrap { flex: 1 1 auto; min-height: 0; padding: 10px 14px; display: flex; flex-direction: column; justify-content: space-between; gap: 10px; max-width: 480px; }
      .split-layout { display: flex; flex-direction: column; gap: 10px; align-items: stretch; }
      .hero { text-align: left; margin: 0; }
      .hero-eyebrow { padding: 3px 8px; font-size: 9px; gap: 6px; margin-bottom: 6px; }
      .hero h1 { font-size: clamp(20px, 5.4vw, 24px); line-height: 1.15; margin-bottom: 5px; }
      .text-grad { text-decoration-thickness: 2.5px; text-underline-offset: 3px; }
      .hero p { font-size: 11px; line-height: 1.42; margin-bottom: 8px; }
      .step-strip { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; margin-top: 8px; }
      .step-box { padding: 7px 8px; border-radius: 8px; }
      .step-num { font-size: 8.5px; margin-bottom: 1px; }
      .step-box strong { font-size: 10.5px; margin-bottom: 1px; }
      .step-box span { font-size: 9px; line-height: 1.25; }
      .session-banner { margin: 7px 0 0; padding: 6px 10px; border-radius: 8px; font-size: 10px; gap: 6px; }
      .portal-grid { width: 100%; margin: 0; }
      .portal-card { border-radius: 16px; padding: 14px 14px 12px; box-shadow: 0 6px 18px -6px rgba(15, 23, 42, 0.12); }
      .portal-top { margin-bottom: 8px; gap: 8px; }
      .portal-head-left { gap: 10px; }
      .portal-icon { width: 38px; height: 38px; border-radius: 10px; font-size: 16px; }
      .portal-badge { font-size: 9px; margin-bottom: 1px; }
      .portal-title { font-size: 15.5px; line-height: 1.15; }
      .portal-path-chip { font-size: 9.5px; padding: 3px 7px; }
      .portal-desc { font-size: 11px; line-height: 1.38; margin-bottom: 9px; }
      .feature-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 5px; margin-bottom: 8px; }
      .feature-list li { padding: 6px 8px; border-radius: 8px; gap: 6px; font-size: 10px; line-height: 1.25; }
      .feature-list li i { font-size: 9.5px; }
      .portal-cta { padding: 11px 14px; border-radius: 10px; font-size: 12.5px; }
      .cta-arrow { width: 24px; height: 24px; border-radius: 6px; font-size: 10.5px; }
      .portal-meta { display: none; }
      .highlights { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px; padding-top: 8px; }
      .hl-item { border-radius: 10px; padding: 7px 8px; gap: 8px; align-items: center; background: var(--bg-card); border: 1px solid var(--border); }
      .hl-ico { width: 28px; height: 28px; border-radius: 7px; font-size: 11.5px; }
      .hl-item strong { font-size: 10.5px; margin-bottom: 1px; }
      .hl-item p { font-size: 9px; line-height: 1.25; }
      .site-footer { flex: 0 0 auto; padding-bottom: env(safe-area-inset-bottom, 0px); }
      .footer-inner { padding: 8px 14px; font-size: 10px; gap: 6px; justify-content: space-between; }
      .footer-links { gap: 10px; font-size: 10px; }
    }
    html.fit-md .main-wrap { padding: 8px 14px; gap: 7px; }
    html.fit-md .hero p, html.fit-md .hl-item p { display: none; }
    html.fit-md .step-box span { display: none; }
    html.fit-md .portal-card { padding: 11px 12px 10px; }
    html.fit-md .portal-desc { font-size: 10px; margin-bottom: 7px; }
    html.fit-md .feature-list { margin-bottom: 7px; }
    html.fit-sm .portal-desc, html.fit-sm .hero-eyebrow { display: none; }
    html.fit-sm .header-inner { padding: 7px 14px; }
    html.fit-sm .step-strip { margin-top: 5px; }
    html.fit-sm .step-box { padding: 5px 7px; }
    html.fit-sm .portal-top { margin-bottom: 6px; }
    html.fit-sm .portal-icon { width: 32px; height: 32px; font-size: 14px; }
    html.fit-sm .feature-list li { padding: 5px 6px; font-size: 9.5px; }
    html.fit-sm .portal-cta { padding: 9px 12px; font-size: 11.5px; }
    html.fit-sm .footer-inner { padding: 6px 14px; font-size: 9.5px; }
    html.fit-xs .step-strip, html.fit-xs .portal-badge { display: none; }
    html.fit-xs .feature-list li { padding: 4px 6px; font-size: 9px; }
    html.fit-xs .portal-card { padding: 9px 11px; }
    html.fit-xs .hl-item { padding: 5px 7px; }
    html.fit-xs .hl-ico { width: 24px; height: 24px; font-size: 10px; }
    html.fit-xs .hl-item strong { font-size: 9.5px; }
    html.fit-xs .session-banner { padding: 4px 8px; font-size: 9px; margin-top: 4px; }
    .apk-btn { width: 100%; margin-top: 8px; padding: 10px 14px; border-radius: 12px; border: 1.5px solid var(--border); background: var(--bg-chip); color: var(--text-main); font-size: 12px; font-weight: 800; display: inline-flex; align-items: center; justify-content: space-between; gap: 8px; text-decoration: none; transition: border-color 0.2s ease, background-color 0.2s ease, transform 0.18s ease; }
    .apk-btn:hover { border-color: var(--border-strong); background: var(--bg-soft); transform: translateY(-1px); }
    .apk-btn .apk-ico { color: #10b981; font-size: 14px; margin-right: 7px; }
    .apk-btn .apk-dl { font-size: 10.5px; color: var(--text-muted); }
    .detail-link { margin-top: -10px; margin-bottom: 14px; display: inline-flex; align-items: center; gap: 6px; background: none; border: none; color: var(--brand-2); font-size: 11.5px; font-weight: 800; cursor: pointer; padding: 2px 0; }
    .detail-link:hover { text-decoration: underline; }
    html.dark .detail-link { color: #38bdf8; }
    .feat-modal { position: fixed; inset: 0; z-index: 120; background: rgba(5, 8, 17, 0.72); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); display: none; align-items: center; justify-content: center; padding: 16px; }
    .feat-modal.show { display: flex; }
    .feat-modal-box { width: 100%; max-width: 520px; max-height: 86vh; overflow-y: auto; background: var(--bg-card-hover); border: 1px solid var(--border-strong); border-radius: 22px; padding: 20px; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35); color: var(--text-main); }
    .feat-modal-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-bottom: 12px; margin-bottom: 14px; border-bottom: 1px solid var(--border); }
    .feat-modal-head h3 { font-size: 16px; font-weight: 900; letter-spacing: -0.02em; }
    .feat-modal-close { width: 32px; height: 32px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-chip); color: var(--text-main); cursor: pointer; font-weight: 900; }
    .feat-modal-list { list-style: none; display: flex; flex-direction: column; gap: 9px; margin-bottom: 16px; }
    .feat-modal-list li { padding: 10px 12px; border-radius: 12px; background: var(--bg-chip); border: 1px solid var(--border-soft); font-size: 12px; line-height: 1.45; color: var(--text-sub); }
    .feat-modal-list li b { color: var(--text-main); display: block; margin-bottom: 2px; font-size: 12.5px; }
    .feat-modal-foot { display: flex; flex-direction: column; gap: 8px; }
    @media (max-width: 900px) {
      .apk-btn { margin-top: 6px; padding: 8px 11px; border-radius: 10px; font-size: 10.5px; }
      .apk-btn .apk-ico { font-size: 12px; margin-right: 5px; }
      .detail-link { margin-top: -4px; margin-bottom: 7px; font-size: 9.5px; }
    }
    html.fit-sm .apk-btn { padding: 6px 10px; font-size: 9.5px; margin-top: 5px; }
    html.fit-xs .apk-btn { padding: 5px 9px; font-size: 9px; margin-top: 4px; }
    html.fit-xs .detail-link { display: none; }
    .apk-prev-box { max-width: 460px; }
    .apk-prev-sub { font-size: 12px; color: var(--text-sub); margin: -6px 0 12px; line-height: 1.45; }
    .apk-carousel-wrap { position: relative; border-radius: 16px; overflow: hidden; background: var(--bg-chip); border: 1px solid var(--border); margin-bottom: 12px; }
    .apk-carousel-track { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; -webkit-overflow-scrolling: touch; scrollbar-width: none; scroll-behavior: smooth; }
    .apk-carousel-track::-webkit-scrollbar { display: none; }
    .apk-slide { flex: 0 0 100%; width: 100%; scroll-snap-align: center; scroll-snap-stop: always; display: flex; align-items: center; justify-content: center; background: #0b1120; aspect-ratio: 9 / 14; max-height: 54vh; position: relative; }
    .apk-slide img { width: 100%; height: 100%; object-fit: contain; display: block; user-select: none; -webkit-user-drag: none; }
    .apk-nav-btn { position: absolute; top: 50%; transform: translateY(-50%); z-index: 5; width: 34px; height: 34px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.28); background: rgba(15,23,42,0.68); color: #ffffff; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 13px; backdrop-filter: blur(6px); transition: background-color 0.2s ease, transform 0.15s ease; }
    .apk-nav-btn:hover { background: rgba(15,23,42,0.9); }
    .apk-nav-btn:active { transform: translateY(-50%) scale(0.94); }
    .apk-nav-prev { left: 10px; }
    .apk-nav-next { right: 10px; }
    .apk-dots { display: flex; align-items: center; justify-content: center; gap: 6px; margin-bottom: 14px; }
    .apk-dot { width: 7px; height: 7px; border-radius: 999px; border: none; padding: 0; background: var(--border-strong); opacity: 0.45; cursor: pointer; transition: width 0.2s ease, opacity 0.2s ease, background-color 0.2s ease; }
    .apk-dot.active { width: 22px; opacity: 1; background: linear-gradient(90deg, #10b981, #0ea5e9); }
    .apk-empty { padding: 34px 16px; text-align: center; font-size: 12.5px; color: var(--text-sub); }
    .apk-dl-hero { width: 100%; padding: 14px 18px; border-radius: 14px; border: none; background: linear-gradient(135deg, #10b981 0%, #059669 52%, #0284c7 100%); color: #ffffff; font-size: 14.5px; font-weight: 900; letter-spacing: -0.01em; text-decoration: none; display: inline-flex; align-items: center; justify-content: space-between; gap: 10px; box-shadow: 0 1px 0 rgba(255,255,255,0.32) inset, 0 14px 28px -8px rgba(16,185,129,0.62); transition: transform 0.18s ease, filter 0.2s ease; }
    .apk-dl-hero:hover { filter: brightness(1.07); transform: translateY(-1px); }
    .apk-dl-hero:active { transform: scale(0.985); }
    .apk-dl-badge { font-size: 10px; font-weight: 800; padding: 4px 8px; border-radius: 8px; background: rgba(255,255,255,0.2); text-transform: uppercase; letter-spacing: 0.04em; }
    .apk-btn { cursor: pointer; font-family: inherit; }
    
    
    </style>

  </head>

  <body>

    <header class="site-header">
      <div class="header-inner">
        <a href="./" class="brand">
          <div class="brand-mark"><i class="fas fa-bolt"></i></div>
          <div class="brand-text">
            <strong>dompul.shop</strong>
            <span>Portal Layanan PPOB &amp; Konter</span>
          </div>
        </a>
        <div class="header-actions">
          <div class="live-pill" title="Status Server Aktif">
            <span class="live-dot"></span>
            <span class="live-txt">Online 24/7</span>
          </div>
          <button type="button" class="icon-btn" id="btnThemeToggle" onclick="toggleTheme()" title="Ganti Tema Gelap / Terang"
            aria-label="Ganti Tema">
            <i class="fas fa-moon" id="themeIcon"></i>
          </button>
          <a href="https://t.me/iTCyrax" target="_blank" rel="noopener" class="cs-btn">
            <i class="fab fa-telegram-plane"></i>
            <span>Helpdesk CS</span>
          </a>
        </div>
      </div>
    </header>

    <main class="main-wrap">
      <div class="split-layout">
        <section class="hero">
          <div class="hero-eyebrow">
            <span class="eyebrow-dot"></span>
            <span>1 Akun &amp; 1 Saldo Sama • Web &amp; Android</span>
          </div>
          <h1>Sistem Kasir &amp; PPOB <span class="text-grad">dompul.shop</span></h1>
          <p>Platform transaksi digital untuk <b>konter pulsa, agen pembayaran, dan usaha harian</b>. Isi saldo sekali via QRIS
            bebas admin, langsung siap transaksi 24 jam.</p>
          <div class="step-strip">
            <div class="step-box">
              <div class="step-num">Langkah 01</div>
              <strong>Daftar / Masuk</strong>
              <span>1 akun untuk Web &amp; APK</span>
            </div>
            <div class="step-box">
              <div class="step-num">Langkah 02</div>
              <strong>Isi Saldo QRIS</strong>
              <span>Mulai Rp 1.000 otomatis</span>
            </div>
            <div class="step-box">
              <div class="step-num">Langkah 03</div>
              <strong>Mulai Jualan</strong>
              <span>Cetak struk &amp; rekap laba</span>
            </div>
          </div>
          <div id="sessionBanner" class="session-banner">
            <i class="fas fa-circle-check"></i>
            <span>Sesi aktif terdeteksi — langsung masuk ke portal PPOB tanpa login ulang.</span>
          </div>
        </section>

        <section class="portal-grid" aria-label="Akses Portal PPOB">
          <article class="portal-card card-ppob" id="cardPpob">
            <div class="portal-body">
              <div class="portal-top">
                <div class="portal-head-left">
                  <div class="portal-icon"><i class="fas fa-mobile-screen-button"></i></div>
                  <div class="portal-head-text">
                    <span class="portal-badge"><i class="fas fa-shield-halved"></i> Portal Resmi Konter</span>
                    <h2 class="portal-title">Portal PPOB &amp; Konter</h2>
                  </div>
                </div>
                <code class="portal-path-chip">/ppob/</code>
              </div>
              <p class="portal-desc">Antarmuka ringkas yang dirancang khusus untuk kecepatan transaksi kasir di HP maupun
                komputer.</p>
              <ul class="feature-list">
                <li><i class="fas fa-check"></i><span>QRIS Toko (Min Rp 1rb + Suara Lunas)</span></li>
                <li><i class="fas fa-check"></i><span>Akrab XLA/XDA, Promo FMX &amp; Cek Kuota</span></li>
                <li><i class="fas fa-check"></i><span>Kasir Harian &amp; Pelanggan Tetap</span></li>
                <li><i class="fas fa-check"></i><span>Auto Cek Nama, Struk RawBT &amp; WA</span></li>
              </ul>
              <button type="button" class="detail-link" onclick="openFeatureModal('ppob')"><i class="fas fa-circle-info"></i>
                Lihat Detail Lengkap Fitur</button>
            </div>
            <div class="portal-foot">
              <button type="button" class="portal-cta" id="btnEnterPpob" onclick="choosePortal('ppob')">
                <span id="lblEnterPpob"><i class="fas fa-arrow-right-to-bracket" style="margin-right:8px;"></i>Masuk ke Web Portal PPOB</span>
                <span class="cta-arrow"><i class="fas fa-arrow-right"></i></span>
              </button>
              <button type="button" class="apk-btn" onclick="openApkPreviewModal()">
                <span><i class="fab fa-android apk-ico"></i>Download Aplikasi Android PPOB</span>
                <i class="fas fa-images apk-dl"></i>
              </button>
              <div class="portal-meta">
                <span><i class="fas fa-wallet"></i>1 Akun &amp; Saldo Terintegrasi</span>
                <code>/ppob/</code>
              </div>
            </div>
          </article>
        </section>
      </div>

      <section class="highlights" aria-label="Keunggulan Sistem dompul.shop">
        <div class="hl-item">
          <div class="hl-ico"><i class="fas fa-wallet"></i></div>
          <div>
            <strong>1 Akun • 3 Jalur Server</strong>
            <p>Akses jalur Akrab, V2/FMX &amp; PPOB lengkap dalam satu dasbor.</p>
          </div>
        </div>
        <div class="hl-item">
          <div class="hl-ico"><i class="fas fa-qrcode"></i></div>
          <div>
            <strong>QRIS Toko &amp; Suara Lunas</strong>
            <p>Terima bayar QRIS mulai Rp 1.000 + notifikasi suara otomatis.</p>
          </div>
        </div>
        <div class="hl-item">
          <div class="hl-ico"><i class="fas fa-receipt"></i></div>
          <div>
            <strong>Kasir &amp; Struk Thermal</strong>
            <p>Rekap laba otomatis, simpan pelanggan tetap &amp; cetak struk Bluetooth.</p>
          </div>
        </div>
        <div class="hl-item">
          <div class="hl-ico"><i class="fas fa-crown"></i></div>
          <div>
            <strong>Reseller Gratis / Seller VIP</strong>
            <p>Daftar gratis Rp 0 atau upgrade VIP untuk harga modal termurah.</p>
          </div>
        </div>
      </section>
    </main>

    <footer class="site-footer">
      <div class="footer-inner">
        <div>&copy; <?php echo date('Y'); ?> <strong>dompul.shop</strong> &bull; Layanan PPOB &amp; Konter Digital Terpercaya
        </div>
        <div class="footer-links">
          <a href="https://t.me/dt17store" target="_blank" rel="noopener"><i class="fas fa-bell" style="color:#10b981;"></i> Info Restock</a>
          <a href="https://t.me/iTCyrax" target="_blank" rel="noopener"><i class="fab fa-telegram-plane" style="color:#0088cc;"></i> CS @iTCyrax</a>
        </div>
      </div>
    </footer>

    <div id="apkPreviewModal" class="feat-modal" onclick="if(event.target===this)closeApkPreviewModal()">
      <div class="feat-modal-box apk-prev-box">
        <div class="feat-modal-head">
          <h3><i class="fab fa-android" style="color:#10b981;margin-right:7px;"></i>Pratinjau Aplikasi PPOB</h3>
          <button type="button" class="feat-modal-close" onclick="closeApkPreviewModal()" aria-label="Tutup">&times;</button>
        </div>
        <p class="apk-prev-sub">Geser ke kanan atau kiri untuk melihat tampilan aplikasi Android <b>dompul.shop PPOB</b> sebelum
          mengunduh.</p>
        <div class="apk-carousel-wrap" id="apkCarouselWrap">
          <div class="apk-carousel-track" id="apkCarouselTrack"></div>
          <button type="button" class="apk-nav-btn apk-nav-prev" id="apkNavPrev" onclick="stepApkCarousel(-1)"
            aria-label="Sebelumnya"><i class="fas fa-chevron-left"></i></button>
          <button type="button" class="apk-nav-btn apk-nav-next" id="apkNavNext" onclick="stepApkCarousel(1)"
            aria-label="Berikutnya"><i class="fas fa-chevron-right"></i></button>
        </div>
        <div class="apk-dots" id="apkCarouselDots"></div>
        <a href="aplikasi/Dompul_ppob.apk" download="Dompul_ppob.apk" class="apk-dl-hero">
          <span><i class="fab fa-android" style="margin-right:8px;font-size:17px;"></i>Download Aplikasi PPOB Sekarang</span>
          <span class="apk-dl-badge"><i class="fas fa-download" style="margin-right:4px;"></i>APK</span>
        </a>
      </div>
    </div>

    <div id="featureModal" class="feat-modal" onclick="if(event.target===this)closeFeatureModal()">
      <div class="feat-modal-box">
        <div class="feat-modal-head">
          <h3 id="featModalTitle">Detail Fitur</h3>
          <button type="button" class="feat-modal-close" onclick="closeFeatureModal()" aria-label="Tutup">&times;</button>
        </div>
        <ul id="featModalList" class="feat-modal-list"></ul>
        <div id="featModalFoot" class="feat-modal-foot"></div>
      </div>
    </div>

    <script>
    (function () {
      'use strict';
    
      // Fallback client-side forwarding jika parameter URL tidak sempat dialihkan server
      var qs = window.location.search || '';
      if (qs) {
        var params = new URLSearchParams(qs);
        var keys = ['session_token', 'token', 'auth_token', 'verify_token', 'reset_token', 'error', 'auth_error'];
        for (var i = 0; i < keys.length; i++) {
          if (params.get(keys[i])) {
            window.location.replace('ppob/' + qs);
            return;
          }
        }
      }
    
      // Sinkron tema dengan preferensi pd_dark (dipakai juga di /ppob/)
      function applyTheme(dark) {
        document.documentElement.classList.toggle('dark', !!dark);
        var ic = document.getElementById('themeIcon');
        if (ic) ic.className = dark ? 'fas fa-sun' : 'fas fa-moon';
        var mc = document.querySelector('meta[name="theme-color"]');
        if (mc) mc.setAttribute('content', dark ? '#050811' : '#f6f8fc');
      }
    
      var savedDark = false;
      try { savedDark = localStorage.getItem('pd_dark') === '1'; } catch (e) {}
      applyTheme(savedDark);
    
      window.toggleTheme = function () {
        var next = !document.documentElement.classList.contains('dark');
        try { localStorage.setItem('pd_dark', next ? '1' : '0'); } catch (e) {}
        applyTheme(next);
      };
    
      // Simpan pilihan portal terakhir ke cookie & localStorage sebelum berpindah
      window.choosePortal = function () {
        try { localStorage.setItem('dt17_last_portal', 'ppob'); } catch (e) {}
        document.cookie = 'dt17_last_portal=ppob; path=/; max-age=31536000; SameSite=Lax';
        window.location.href = 'ppob/';
      };
    
      // Penyesuaian otomatis agar seluruh tampilan muat 1 layar di Android tanpa scroll
      function fitToOneScreen() {
        var root = document.documentElement;
        root.classList.remove('fit-md', 'fit-sm', 'fit-xs', 'fit-scroll');
        var vw = window.innerWidth || 0;
        var vh = Math.round((window.visualViewport && window.visualViewport.height) || window.innerHeight || 0);
        if (vw > 900) return;
        if (vh < 430) {
          root.classList.add('fit-scroll');
          return;
        }
        var foot = document.querySelector('.site-footer');
        var isOverflow = function () {
          return (document.body.scrollHeight > vh + 1) || (foot && foot.getBoundingClientRect().bottom > vh + 1);
        };
        var tiers = ['fit-md', 'fit-sm', 'fit-xs'];
        for (var t = 0; t < tiers.length; t++) {
          if (!isOverflow()) break;
          root.classList.add(tiers[t]);
        }
        if (isOverflow()) {
          root.classList.add('fit-scroll');
        }
      }
      window.addEventListener('resize', fitToOneScreen);
      window.addEventListener('orientationchange', function () { setTimeout(fitToOneScreen, 120); });
      if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', fitToOneScreen);
      }
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(fitToOneScreen).catch(function () {});
      }
      window.addEventListener('load', fitToOneScreen);
      setTimeout(fitToOneScreen, 0);
      setTimeout(fitToOneScreen, 180);
    
      // Tandai kartu portal PPOB
      var ppobCard = document.getElementById('cardPpob');
      if (ppobCard) ppobCard.classList.add('is-last');
    
    
      // Deteksi sesi aktif agar user tahu tidak perlu login ulang
      var hasSession = false;
      try {
        hasSession = !!(
          localStorage.getItem('dt17_user_session') ||
          sessionStorage.getItem('dt17_user_session') ||
          localStorage.getItem('dt17_session')
        );
      } catch (e) {}
    
      if (hasSession) {
        var sb = document.getElementById('sessionBanner');
        if (sb) sb.classList.add('show');
        var lp = document.getElementById('lblEnterPpob');
        if (lp) lp.innerHTML = '<i class="fas fa-bolt" style="margin-right:8px;"></i>Lanjut ke Web Tampilan PPOB';
      }
    })();
    </script>
    <script>
    (function () {
      var DATA = {
        ppob: {
          title: 'Detail Fitur Portal PPOB & Konter',
          items: [
            ['QRIS Toko (Isi Uang) + Suara Lunas', 'Buat barcode QRIS dinamis mulai Rp 1.000 bebas admin, tampilkan poster resmi ke pelanggan, dana masuk otomatis ke Saldo PPOB disertai suara nominal masuk.'],
            ['Akrab XLA V1, XDA V2 & Promo FMX', 'Pantau Live Stok Akrab, dukungan Pre-Order XLA, Cek Promo FlexMax (XAPROMO), serta Cek Kuota & Masa Aktif XL.'],
            ['16+ Kategori PPOB & E-Wallet Bebas Nominal', 'Pulsa, Paket Data, Token & Tagihan PLN, PDAM, BPJS, Game, hingga transfer DANA/GoPay/OVO/ShopeePay bebas nominal dengan Auto Cek Nama.'],
            ['Kasir Harian, Pelanggan Tetap & Struk Thermal', 'Rekap modal & estimasi laba harian otomatis, simpan nomor pelanggan tetap, cetak struk RawBT (58mm/80mm) atau bagikan gambar struk ke WA.']
          ],
          webLabel: 'Login di web Tampilan PPOB',
          apkHref: 'aplikasi/Dompul_ppob.apk',
          apkName: 'Dompul_ppob.apk',
          apkLabel: 'Download Aplikasi Android PPOB'
        },
      };
      window.openFeatureModal = function (type) {
        var d = DATA[type] || DATA.ppob;
        var t = document.getElementById('featModalTitle');
        var l = document.getElementById('featModalList');
        var f = document.getElementById('featModalFoot');
        var m = document.getElementById('featureModal');
        if (t) t.textContent = d.title;
        if (l) l.innerHTML = d.items.map(function (it) { return '<li><b>' + it[0] + '</b>' + it[1] + '</li>'; }).join('');
        if (f) f.innerHTML = '<button type="button" class="portal-cta" style="background:linear-gradient(135deg,#002dbb 0%,#2563eb 100%);" onclick="choosePortal(\'' + type + '\')"><span>' + d.webLabel + '</span><span class="cta-arrow"><i class="fas fa-arrow-right"></i></span></button>' + (type === 'ppob' ? '<button type="button" class="apk-btn" onclick="closeFeatureModal();openApkPreviewModal()"><span><i class="fab fa-android apk-ico"></i>' + d.apkLabel + '</span><i class="fas fa-images apk-dl"></i></button>' : '');
    
        if (m) m.classList.add('show');
      };
      window.closeFeatureModal = function () {
        var m = document.getElementById('featureModal');
        if (m) m.classList.remove('show');
      };
    
      var APK_IMAGES = <?php echo json_encode($apkPreviewImages, JSON_UNESCAPED_SLASHES); ?>;
      var apkBuilt = false;
      var apkScrollTimer = null;
      var apkJumping = false;
    
      function getApkSlideWidth() {
        var tr = document.getElementById('apkCarouselTrack');
        return tr ? (tr.clientWidth || 1) : 1;
      }
    
      function setApkDot(idx) {
        var dots = document.querySelectorAll('#apkCarouselDots .apk-dot');
        for (var i = 0; i < dots.length; i++) {
          dots[i].classList.toggle('active', i === idx);
        }
      }
    
      function syncApkInfinite() {
        var tr = document.getElementById('apkCarouselTrack');
        if (!tr || APK_IMAGES.length < 2 || apkJumping) return;
        var w = getApkSlideWidth();
        var total = APK_IMAGES.length;
        var pos = Math.round(tr.scrollLeft / w);
        if (pos <= 0) {
          apkJumping = true;
          tr.style.scrollBehavior = 'auto';
          tr.scrollLeft = total * w;
          setApkDot(total - 1);
          requestAnimationFrame(function () { tr.style.scrollBehavior = 'smooth'; apkJumping = false; });
        } else if (pos >= total + 1) {
          apkJumping = true;
          tr.style.scrollBehavior = 'auto';
          tr.scrollLeft = w;
          setApkDot(0);
          requestAnimationFrame(function () { tr.style.scrollBehavior = 'smooth'; apkJumping = false; });
        } else {
          setApkDot(pos - 1);
        }
      }
    
      function buildApkCarousel() {
        if (apkBuilt) return;
        apkBuilt = true;
        var tr = document.getElementById('apkCarouselTrack');
        var dotsEl = document.getElementById('apkCarouselDots');
        var prevBtn = document.getElementById('apkNavPrev');
        var nextBtn = document.getElementById('apkNavNext');
        if (!tr) return;
        var n = APK_IMAGES.length;
        if (n === 0) {
          tr.innerHTML = '<div class="apk-empty"><i class="fas fa-image" style="font-size:26px;opacity:0.45;display:block;margin-bottom:8px;"></i>Pratinjau gambar belum tersedia. Anda tetap dapat langsung mengunduh aplikasi di bawah.</div>';
          if (prevBtn) prevBtn.style.display = 'none';
          if (nextBtn) nextBtn.style.display = 'none';
          if (dotsEl) dotsEl.style.display = 'none';
          return;
        }
        var slides = (n > 1) ? [APK_IMAGES[n - 1]].concat(APK_IMAGES, [APK_IMAGES[0]]) : APK_IMAGES.slice();
        tr.innerHTML = slides.map(function (src, idx) {
          return '<div class="apk-slide"><img src="' + src + '" alt="Pratinjau Aplikasi PPOB ' + (idx + 1) + '" loading="eager"></div>';
        }).join('');
        if (n === 1) {
          if (prevBtn) prevBtn.style.display = 'none';
          if (nextBtn) nextBtn.style.display = 'none';
          if (dotsEl) dotsEl.style.display = 'none';
          return;
        }
        if (dotsEl) {
          dotsEl.innerHTML = APK_IMAGES.map(function (_, i) {
            return '<button type="button" class="apk-dot' + (i === 0 ? ' active' : '') + '" onclick="goApkSlide(' + i + ')" aria-label="Gambar ' + (i + 1) + '"></button>';
          }).join('');
        }
        tr.addEventListener('scroll', function () {
          if (apkJumping) return;
          var w = getApkSlideWidth();
          var raw = Math.round(tr.scrollLeft / w);
          if (raw >= 1 && raw <= n) setApkDot(raw - 1);
          clearTimeout(apkScrollTimer);
          apkScrollTimer = setTimeout(syncApkInfinite, 110);
        }, { passive: true });
      }
    
      window.stepApkCarousel = function (dir) {
        var tr = document.getElementById('apkCarouselTrack');
        if (!tr || APK_IMAGES.length < 2) return;
        tr.scrollBy({ left: dir * getApkSlideWidth(), behavior: 'smooth' });
      };
    
      window.goApkSlide = function (idx) {
        var tr = document.getElementById('apkCarouselTrack');
        if (!tr || APK_IMAGES.length < 2) return;
        tr.scrollTo({ left: (idx + 1) * getApkSlideWidth(), behavior: 'smooth' });
      };
    
      window.openApkPreviewModal = function () {
        buildApkCarousel();
        var m = document.getElementById('apkPreviewModal');
        if (m) m.classList.add('show');
        if (APK_IMAGES.length > 1) {
          var tr = document.getElementById('apkCarouselTrack');
          if (tr) {
            requestAnimationFrame(function () {
              tr.style.scrollBehavior = 'auto';
              tr.scrollLeft = getApkSlideWidth();
              setApkDot(0);
              requestAnimationFrame(function () { tr.style.scrollBehavior = 'smooth'; });
            });
          }
        }
      };
    
      window.closeApkPreviewModal = function () {
        var m = document.getElementById('apkPreviewModal');
        if (m) m.classList.remove('show');
      };
    
      try {
        var apkP = new URLSearchParams(window.location.search || '');
        var apkH = (window.location.hash || '').toLowerCase();
        if (apkP.get('apk') === '1' || apkP.get('download') === '1' || apkP.get('preview') === '1' || apkH === '#apk' || apkH === '#download') {
          setTimeout(function () { window.openApkPreviewModal(); }, 60);
        }
      } catch (e) {}
    
    
    })();
    </script>

  </body>

</html>
