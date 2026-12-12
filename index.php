<!DOCTYPE html>
<html lang="id">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <!-- META CACHE BUSTING (ANTI CACHE BROWSER) -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Super Admin Panel - H2H Integration Center</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css?v=20260901" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js?v=20260901"></script>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <style>
    :root {
        --myxl-blue: #002dbb;
        --myxl-blue-bright: #0056e0;
        --myxl-cyan: #00c4cc;
        --myxl-bg: #f4f7fc;
        --myxl-card-bg: #ffffff;
        --myxl-border: #dbe4f0;
        --bg-body: #f0f4fc !important;
        --panel-bg: rgba(255, 255, 255, 0.96);
        --panel-card: #ffffff;
        --primary: #002dbb !important;
        --primary-gradient: linear-gradient(135deg, #002dbb 0%, #0050d8 100%) !important;
        --primary-hover: linear-gradient(135deg, #001f8f 0%, #003db3 100%) !important;
        --accent: #059669;
        --accent-gradient: linear-gradient(135deg, #059669 0%, #10b981 100%);
        --danger: #dc2626;
        --warning: #d97706;
        --purple: #7c3aed;
        --cyan: #0284c7;
        --text-main: #00174f !important;
        --text-sub: #5a6e8c !important;
        --border-color: #d2e0f5 !important;
        --border-hover: #0050d8 !important;
        --glass-bg: rgba(255, 255, 255, 0.92);
        --shadow-card: 0 16px 32px -6px rgba(0, 45, 187, 0.16), 0 0 0 1px rgba(255, 255, 255, 0.8) inset, 0 4px 0 0 rgba(0, 35, 150, 0.12);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
    body {
        zoom: 0.70;
        background: #f0f4fc !important;
        color: #00174f !important;
        min-height: 100vh;
        padding-bottom: 50px;
    }
    
    /* ===== NAVBAR 100% PERSIS INDEX ===== */
    .navbar {
        background: linear-gradient(135deg, #002dbb 0%, #0047cc 100%) !important;
        border-bottom: 2px solid #001f8f !important;
        padding: 8px 18px;
        min-height: 48px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: sticky;
        top: 0;
        z-index: 100;
        box-shadow: 0 4px 20px rgba(0, 45, 187, 0.22) !important;
        gap: 8px;
        flex-wrap: wrap;
    }
    .logo { font-size: 14px; font-weight: 800; color: #ffffff !important; display: flex; align-items: center; gap: 10px; letter-spacing: -0.2px; white-space: nowrap; }
    .logo i { color: #00d2d3 !important; filter: drop-shadow(0 0 8px rgba(0, 210, 211, 0.6)) !important; font-size: 16px; }
    .nav-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .nav-chip { background: rgba(255, 255, 255, 0.16) !important; border: 1px solid rgba(255, 255, 255, 0.3) !important; padding: 4px 10px; border-radius: 20px; font-size: 10px; font-weight: 700; display: flex; align-items: center; gap: 6px; color: #ffffff !important; white-space: nowrap; }
    .nav-chip b { color: #ffffff !important; }
    #clockWIB { font-family: monospace; color: #00d2d3 !important; font-weight: 800; }
    .mode-pill { cursor: pointer; }
    .mode-pill.demo { background: rgba(245, 158, 11, 0.25) !important; border-color: rgba(245, 158, 11, 0.6) !important; color: #fef08a !important; }
    .mode-pill.live { background: rgba(16, 185, 129, 0.25) !important; border-color: rgba(16, 185, 129, 0.6) !important; color: #a7f3d0 !important; }
    .dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; animation: pulseDot 1.8s infinite; }
    .dot.green { background: #00d2d3 !important; box-shadow: 0 0 8px #00d2d3 !important; }
    .dot.yellow { background: #f59e0b; box-shadow: 0 0 8px #f59e0b; }
    .dot.red { background: #ef4444; box-shadow: 0 0 8px #ef4444; }
    @keyframes pulseDot { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.5; transform: scale(1.3); } }
    .badge-alert { background: var(--danger); color: #fff; border-radius: 10px; font-size: 9px; padding: 1px 5px; font-weight: 800; margin-left: 4px; }
    
    .container { max-width: 1280px; margin: 20px auto; padding: 0 15px; }
    
    /* ====== AUTH & LOCK OVERLAY ====== */
    #authOverlay, #lockOverlay { position: fixed; inset: 0; background: rgba(239, 246, 255, 0.98) !important; z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 15px; }
    .auth-card { background: #ffffff !important; border: 1.5px solid #bfdbfe !important; border-radius: 18px; width: 100%; max-width: 380px; padding: 28px; box-shadow: 0 20px 40px -10px rgba(0, 45, 187, 0.15) !important; color: #00174f !important; }
    .auth-title { font-size: 19px; font-weight: 800; background: linear-gradient(135deg, #002dbb, #0050d8); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 6px; text-align: center; }
    .auth-subtitle { font-size: 11px; color: var(--text-sub); text-align: center; margin-bottom: 20px; }
    .demo-hint { background: #fffbeb; border: 1px dashed #fde68a; border-radius: 8px; padding: 8px 10px; font-size: 10px; color: #b45309; margin-top: 14px; line-height: 1.6; }
    
    .form-group { margin-bottom: 12px; }
    label { display: block; font-size: 10px; font-weight: 700; color: #002dbb; margin-bottom: 4px; letter-spacing: 0.2px; text-transform: uppercase; }
    input, select, textarea { width: 100%; padding: 8px 11px; background: #ffffff !important; border: 1.5px solid #bfdbfe !important; border-radius: 8px; color: #0f172a !important; font-size: 11px; outline: none; transition: all 0.2s ease; color-scheme: light !important; }
    input:focus, select:focus, textarea:focus { border-color: #0050d8 !important; box-shadow: 0 0 0 3px rgba(0, 45, 187, 0.15) !important; background: #ffffff !important; }
    input[type="checkbox"] { width: auto; accent-color: var(--primary); }
    
    /* ====== UNIVERSAL 4D BUTTONS & CLICKABLES (ULTRA SMOOTH) ====== */
    button, .btn, .tab-btn, .clickable, .kpi, .modal-close, .btn-copy-inline {
        transition: transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.18s ease, background 0.2s ease !important;
    }
    button:active, .btn:active, .tab-btn:active, .clickable:active, .modal-close:active, .btn-copy-inline:active {
        transform: translateY(3px) !important;
        box-shadow: 0 1px 0 0 #001770, 0 2px 6px rgba(0, 45, 187, 0.2), inset 0 2px 4px rgba(0, 0, 0, 0.2) !important;
    }
    .btn { background: var(--primary-gradient); color: #ffffff !important; border: none; padding: 9px 16px; border-radius: 10px; font-weight: 700; cursor: pointer; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; gap: 6px; box-shadow: 0 6px 0 0 #001770, 0 12px 24px rgba(0, 45, 187, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.4) !important; transform: translateY(-3px); }
    .btn:hover { transform: translateY(-5px); box-shadow: 0 8px 0 0 #001770, 0 16px 28px rgba(0, 45, 187, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.5) !important; }
    .btn:active { transform: translateY(2px) !important; box-shadow: 0 1px 0 0 #001770, 0 4px 8px rgba(0, 45, 187, 0.25), inset 0 2px 4px rgba(0, 0, 0, 0.15) !important; }
    .btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; box-shadow: none !important; }
    .btn-block { width: 100%; }
    .btn-sm { padding: 4px 8px; font-size: 10px; min-height: 28px; }
    .btn-success { background: var(--accent-gradient) !important; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3) !important; color: #ffffff !important; }
    .btn-danger { background: linear-gradient(135deg, #dc2626, #ef4444) !important; box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25) !important; color: #ffffff !important; }
    .btn-warning { background: linear-gradient(135deg, #d97706, #f59e0b) !important; color: #ffffff !important; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.25) !important; }
    .btn-purple { background: linear-gradient(135deg, #7c3aed, #8b5cf6) !important; box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3) !important; color: #ffffff !important; }
    .btn-outline { background: #ffffff !important; border: 1.5px solid #bcd0ee !important; color: #002dbb !important; box-shadow: 0 2px 5px rgba(0, 45, 187, 0.04) !important; }
    .btn-outline:hover { background: #edf4fe !important; border-color: #0050d8 !important; color: #002dbb !important; }
    
    /* ====== TABS NAVIGASI DESKTOP PROFESIONAL (SEGMENTED CONTROL) ====== */
    .tab-nav {
        display: flex;
        align-items: center;
        gap: 6px;
        background: #ffffff !important;
        padding: 7px 10px;
        border-radius: 16px;
        border: 1.5px solid #d2e0f5 !important;
        margin-bottom: 22px;
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
        box-shadow: 0 4px 18px -3px rgba(0, 45, 187, 0.07) !important;
    }
    .tab-nav::-webkit-scrollbar { height: 4px; }
    .tab-nav::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    .tab-btn {
        padding: 9px 16px;
        background: #f1f5fd !important;
        border: 1px solid #dbe4f0 !important;
        color: #002dbb !important;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.18s ease, background 0.2s;
        font-size: 11px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        position: relative;
        user-select: none;
        box-shadow: 0 3px 0 0 #b3ccf5, 0 6px 12px rgba(0, 45, 187, 0.06);
        transform: translateY(-2px);
    }
    .tab-btn:active {
        transform: translateY(1px) !important;
        box-shadow: 0 1px 0 0 #b3ccf5, 0 2px 4px rgba(0, 45, 187, 0.1) inset !important;
    }
    .tab-btn i { color: #002dbb !important; font-size: 12px; transition: transform 0.2s ease; }
    .tab-btn:hover {
        color: #001a70 !important;
        background: #e2edfd !important;
        border-color: #bfdbfe !important;
        transform: translateY(-1px);
    }
    .tab-btn:hover i { transform: scale(1.1); }
    .tab-btn.active {
        color: #ffffff !important;
        background: linear-gradient(135deg, #002dbb 0%, #0050d8 100%) !important;
        border-color: #002dbb !important;
        box-shadow: 0 4px 14px rgba(0, 45, 187, 0.32) !important;
        transform: translateY(-1px);
    }
    .tab-btn.active i { color: #ffffff !important; }
    .tab-btn .tab-badge {
        background: #dc2626;
        color: #ffffff;
        font-size: 9px;
        font-weight: 800;
        padding: 2px 7px;
        border-radius: 10px;
        margin-left: 2px;
        box-shadow: 0 2px 6px rgba(220, 38, 38, 0.35);
    }
    
    /* ====== CARDS / KPI 4D DEPTH & SPRING PRESS ====== */
    .card {
        background: linear-gradient(145deg, #ffffff, #f7faff) !important;
        border: 1.5px solid #d2e0f5 !important;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 16px 35px -8px rgba(0, 45, 187, 0.14), 0 0 0 1px rgba(255, 255, 255, 0.8) inset, 0 8px 0 0 #b3ccf5 !important;
        margin-bottom: 22px;
        transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease;
        transform: translateY(-4px);
    }
    .card:hover { border-color: #0050d8 !important; transform: translateY(-7px); box-shadow: 0 20px 45px -8px rgba(0, 45, 187, 0.2), 0 0 0 1px #ffffff inset, 0 10px 0 0 #93b8f2 !important; }
    .card-title { font-size: 14px; font-weight: 800; display: flex; align-items: center; gap: 8px; margin-bottom: 4px; color: #00174f !important; }
    .card-title i { color: #002dbb !important; }
    .card-sub { font-size: 11px; color: var(--text-sub) !important; margin-bottom: 14px; }
    .grid { display: grid; gap: 15px; }
    .grid-4 { grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
    .grid-2 { grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); }
    .grid-3 { grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
    
    .kpi {
        border-radius: 14px;
        padding: 18px;
        border: 1.5px solid;
        position: relative;
        overflow: hidden;
        background: linear-gradient(145deg, #ffffff, #f4f8ff) !important;
        box-shadow: 0 8px 0 0 #001770, 0 14px 28px rgba(0, 45, 187, 0.15), inset 0 1px 0 rgba(255, 255, 255, 0.9) !important;
        transition: transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.18s ease, background 0.2s ease !important;
        transform: translateY(-4px);
    }
    .kpi:hover {
        transform: translateY(-7px) !important;
        box-shadow: 0 10px 0 0 #001770, 0 18px 34px rgba(0, 45, 187, 0.22), inset 0 1px 0 rgba(255, 255, 255, 1) !important;
    }
    .kpi:active {
        transform: translateY(2px) !important;
        box-shadow: 0 2px 0 0 #001770, 0 4px 8px rgba(0, 45, 187, 0.2), inset 0 2px 4px rgba(0, 0, 0, 0.15) !important;
    }
    .kpi small { color: var(--text-sub); font-size: 10px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; display: flex; justify-content: space-between; align-items: center; }
    .kpi h3 { font-size: 22px; margin-top: 6px; font-weight: 800; text-shadow: 0 2px 4px rgba(0,0,0,0.06); }
    .kpi .kpi-icon { position: absolute; right: 12px; bottom: 10px; font-size: 34px; opacity: 0.15; color: #002dbb; transform: scale(1); transition: transform 0.3s ease; }
    .kpi:hover .kpi-icon { transform: scale(1.15) rotate(-8deg); }
    .kpi-blue   { background: #eff6ff !important; border-color: #bfdbfe !important; } .kpi-blue h3   { color: #002dbb !important; }
    .kpi-green  { background: #ecfdf5 !important; border-color: #a7f3d0 !important; } .kpi-green h3  { color: #047857 !important; }
    .kpi-red    { background: #fef2f2 !important; border-color: #fecaca !important; } .kpi-red h3    { color: #b91c1c !important; }
    .kpi-yellow { background: #fffbeb !important; border-color: #fde68a !important; } .kpi-yellow h3 { color: #b45309 !important; }
    .kpi-purple { background: #faf5ff !important; border-color: #ddd6fe !important; } .kpi-purple h3 { color: #6d28d9 !important; }
    .kpi-cyan   { background: #ecfeff !important; border-color: #a5f3fc !important; } .kpi-cyan h3   { color: #0e7490 !important; }
    
    /* ====== TABLES ====== */
    .table-wrap { overflow-x: auto; border-radius: 10px; border: 1.5px solid #d2e0f5 !important; background: #ffffff !important; }
    table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 11px; }
    th, td { padding: 10px 10px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: middle; color: #00174f !important; }
    th {
        color: #002dbb !important;
        font-weight: 800;
        text-transform: uppercase;
        font-size: 9px;
        letter-spacing: 0.5px;
        background: #e8f0fe !important;
        border-bottom: 2px solid #b3ccf5 !important;
        position: sticky;
        top: 0;
        white-space: nowrap;
    }
    tr:hover td { background: #eff6ff !important; }
    tr.row-stuck td { background: #fffbeb !important; }
    tr.row-danger td { background: #fca5a5 !important; color: #450a0a !important; }
    tr.row-danger:hover td { background: #f87171 !important; color: #ffffff !important; }
    tr.row-warning td { background: #fef08a !important; color: #78350f !important; }
    tr.row-warning:hover td { background: #fde047 !important; color: #451a03 !important; }
    
    
    .badge { font-size: 9px; font-weight: 800; padding: 3px 8px; border-radius: 6px; text-transform: uppercase; letter-spacing: 0.5px; display: inline-block; }
    .badge-admin { background: #fee2e2 !important; color: #b91c1c !important; border: 1px solid #fca5a5 !important; }
    .badge-user { background: #e8f0fe !important; color: #002dbb !important; border: 1px solid #b3ccf5 !important; }
    .badge-success { background: #ecfdf5 !important; color: #047857 !important; border: 1px solid #a7f3d0 !important; }
    .badge-pending { background: #fffbeb !important; color: #b45309 !important; border: 1px solid #fde68a !important; }
    .badge-fail { background: #fef2f2 !important; color: #b91c1c !important; border: 1px solid #fecaca !important; }
    .badge-purple { background: #faf5ff !important; color: #6d28d9 !important; border: 1px solid #ddd6fe !important; }
    .badge-cyan { background: #ecfeff !important; color: #0e7490 !important; border: 1px solid #a5f3fc !important; }
    .badge-muted { background: #e2e8f0 !important; color: #475569 !important; border: 1px solid #cbd5e1 !important; }
    code { font-family: monospace; font-size: 10px; color: #0284c7 !important; background: #e0f2fe; padding: 2px 6px; border-radius: 4px; word-break: break-all; font-weight: 700; }
    
    /* ====== TOOLBAR / FILTER ====== */
    .toolbar {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        align-items: flex-end;
        margin-bottom: 14px;
        background: #e8f0fe !important;
        border: 1.5px solid #bcd0ee !important;
        padding: 12px 14px;
        border-radius: 12px;
    }
    .toolbar .fg { display: flex; flex-direction: column; gap: 3px; }
    .toolbar .fg input, .toolbar .fg select { min-width: 130px; width: auto; background: #ffffff !important; }
    .toolbar .fg.grow { flex: 1; min-width: 200px; }
    .toolbar .fg input[type="text"] { width: 100%; }
    .search-wrap { position: relative; }
    .search-wrap i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #002dbb; font-size: 10px; }
    .search-wrap input { padding-left: 28px; }
    .count-info { font-size: 10px; color: var(--text-sub); margin: 8px 0; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; align-items: center; }
    .pagination { display: flex; gap: 5px; align-items: center; flex-wrap: wrap; margin-top: 10px; }
    .pagination .pg-info { font-size: 10px; color: var(--text-sub); margin-right: auto; }
    
    /* ====== MODALS ====== */
    .modal { position: fixed; inset: 0; background: rgba(0, 23, 79, 0.72) !important; z-index: 10001; display: none; align-items: center; justify-content: center; padding: 15px; }
    .modal.show { display: flex !important; }
    
    .modal-content { background: #ffffff !important; border: 1.5px solid #bfdbfe !important; border-radius: 16px; width: 100%; max-width: 460px; padding: 22px; box-shadow: 0 20px 45px rgba(0, 45, 187, 0.18) !important; max-height: 92vh; overflow-y: auto; color: #00174f !important; }
    .modal-content.wide { max-width: 720px; }
    .modal-content.xwide { max-width: 900px; }
    .vp-map-pin-card { background:#ffffff; border:1.5px solid #cbd5e1; border-radius:12px; overflow:hidden; cursor:pointer; transition:transform .12s, box-shadow .12s, border-color .12s; box-shadow:0 2px 6px rgba(2,32,90,.06); }
    .vp-map-pin-card:hover { transform:translateY(-2px); box-shadow:0 8px 18px rgba(2,45,187,.16); border-color:#7dd3fc; }
    .vp-map-pin-card.is-picked { border-color:#059669; box-shadow:0 0 0 2px #6ee7b7 inset; }
    .vp-map-pin-head { color:#ffffff; font-size:9.5px; font-weight:900; padding:5px 7px; display:flex; align-items:center; gap:4px; letter-spacing:.02em; }
    .vp-map-pin-body { padding:5px 7px; display:flex; justify-content:space-between; align-items:center; }
    .vp-map-pin-body small { font-size:8.5px; color:#64748b; font-weight:700; }
    .vp-map-pin-body b { font-size:11px; color:#002dbb; }
    .vp-route-wp { display:flex; align-items:center; gap:7px; background:#ffffff; border:1.5px solid #a7f3d0; border-radius:10px; padding:5px 9px; width:100%; max-width:560px; box-shadow:0 2px 8px rgba(5,150,105,.1); }
    .vp-route-wp .wp-idx { width:18px; height:18px; border-radius:50%; background:#059669; color:#fff; font-size:9px; font-weight:900; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
    .vp-route-wp .wp-txt { flex:1; min-width:0; }
    .vp-route-wp .wp-txt b { display:block; font-size:10.5px; color:#0f172a; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .vp-route-wp .wp-txt small { font-size:8.5px; color:#64748b; }
    .vp-route-wp .wp-del { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; border-radius:7px; width:22px; height:22px; cursor:pointer; font-size:9px; flex-shrink:0; }
    .vp-route-empty { font-size:10px; color:#64748b; background:#ffffff; border:1.5px dashed #cbd5e1; border-radius:10px; padding:10px 14px; text-align:center; max-width:520px; }
    
    .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1.5px solid #d2e0f5; padding-bottom: 10px; }
    .modal-header h3 { font-size: 14px; display: flex; align-items: center; gap: 8px; color: #00174f !important; font-weight: 800; }
    .modal-close { background: #fef2f2 !important; border: 1px solid #fecaca !important; color: #b91c1c !important; width: 26px; height: 26px; border-radius: 6px; cursor: pointer; font-size: 11px; display: flex; align-items: center; justify-content: center; font-weight: bold; }
    .modal-actions { display: flex; gap: 10px; margin-top: 18px; }
    .modal-actions .btn { flex: 1; }
    
    /* ====== TOAST ====== */
    #toastWrap { position: fixed; top: 15px; right: 15px; z-index: 20000; display: flex; flex-direction: column; gap: 8px; max-width: 340px; }
    .toast { background: #ffffff !important; border: 1px solid #bfdbfe !important; border-left: 4px solid #002dbb !important; border-radius: 10px; padding: 10px 14px; font-size: 11px; box-shadow: 0 10px 30px -5px rgba(0, 45, 187, 0.15) !important; animation: slideIn 0.3s ease; display: flex; gap: 10px; align-items: flex-start; color: #00174f !important; }
    .toast.success { border-left-color: #10b981 !important; } .toast.success i { color: #059669 !important; }
    .toast.error { border-left-color: #ef4444 !important; } .toast.error i { color: #dc2626 !important; }
    .toast.warn { border-left-color: #f59e0b !important; } .toast.warn i { color: #d97706 !important; }
    .toast.info i { color: #002dbb !important; }
    .toast b { display: block; margin-bottom: 2px; color: #00174f !important; }
    .toast small { color: var(--text-sub) !important; font-size: 10px; }
    @keyframes slideIn { from { transform: translateX(40px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    .toast.out { animation: slideOut 0.3s ease forwards; }
    @keyframes slideOut { to { transform: translateX(40px); opacity: 0; } }
    
    /* ====== LOG CONSOLE ====== */
    .log-console { background: #0f172a !important; border: 1.5px solid #1e293b !important; border-radius: 10px; height: 320px; overflow-y: auto; padding: 10px; font-family: monospace; font-size: 10px; line-height: 1.7; color: #38bdf8 !important; }
    .log-line { display: flex; gap: 8px; border-bottom: 1px dashed rgba(255,255,255,0.06); padding: 2px 0; word-break: break-word; }
    .log-time { color: #94a3b8; white-space: nowrap; }
    .log-lv { font-weight: 800; white-space: nowrap; width: 52px; }
    .log-lv.INFO { color: #38bdf8; } .log-lv.OK { color: #34d399; } .log-lv.WARN { color: #fbbf24; } .log-lv.ERROR { color: #f87171; } .log-lv.DEBUG { color: #c084fc; }
    .log-msg { color: #f8fafc; }
    
    /* ====== HEALTH / STATUS ====== */
    .health-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
    .health-item { background: #eff6ff !important; border: 1.5px solid #bfdbfe !important; border-radius: 10px; padding: 12px; }
    .health-item .h-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
    .health-item .h-name { font-size: 11px; font-weight: 800; color: #00174f !important; }
    .health-item .h-lat { font-size: 10px; color: var(--text-sub); font-family: monospace; }
    .bar { height: 6px; background: #e2e8f0; border-radius: 10px; overflow: hidden; margin-top: 8px; }
    .bar > div { height: 100%; border-radius: 10px; }
    
    /* ====== UNIVERSAL 4D PRESS EFFECT FOR ALL BUTTON TAGS ====== */
    button:not(.btn):not(.tab-btn) {
        cursor: pointer;
        border-radius: 8px;
        font-weight: 700;
        box-shadow: 0 4px 0 0 #94a3b8, 0 6px 12px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }
    button:not(.btn):not(.tab-btn):hover {
        transform: translateY(-4px);
        box-shadow: 0 6px 0 0 #64748b, 0 10px 18px rgba(0,0,0,0.15);
    }
    button:not(.btn):not(.tab-btn):active {
        transform: translateY(2px) !important;
        box-shadow: 0 1px 0 0 #64748b, 0 2px 4px rgba(0,0,0,0.1) inset !important;
    }
    
    /* ====== ALL MISC CLICKABLE ELEMENTS 4D EXTRUSION ====== */
    .modal-close {
        cursor: pointer;
        box-shadow: 0 3px 0 0 #fca5a5, 0 5px 10px rgba(220, 38, 38, 0.2);
        transform: translateY(-2px);
    }
    .modal-close:hover {
        transform: translateY(-4px);
        box-shadow: 0 5px 0 0 #f87171, 0 8px 14px rgba(220, 38, 38, 0.3);
    }
    .modal-close:active {
        transform: translateY(2px) !important;
        box-shadow: 0 1px 0 0 #f87171, 0 2px 4px rgba(220, 38, 38, 0.2) inset !important;
    }
    
    .btn-copy-inline {
        cursor: pointer;
        box-shadow: 0 2px 0 0 #93c5fd, 0 4px 8px rgba(0, 45, 187, 0.08);
        transform: translateY(-1px);
    }
    .btn-copy-inline:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 0 0 #3b82f6, 0 6px 12px rgba(0, 45, 187, 0.15);
    }
    .btn-copy-inline:active {
        transform: translateY(2px) !important;
        box-shadow: 0 1px 0 0 #3b82f6, 0 2px 4px rgba(0, 45, 187, 0.15) inset !important;
    }
    
    /* ====== LAIN-LAIN ====== */
    .list-row { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 8px; background: #eff6ff !important; border: 1.5px solid #bfdbfe !important; margin-bottom: 6px; font-size: 11px; color: #00174f !important; }
    .list-row:hover { border-color: #0050d8 !important; }
    .feed-item { display: flex; gap: 10px; padding: 8px 0; border-bottom: 1px dashed #d2e0f5 !important; font-size: 11px; align-items: flex-start; color: #00174f !important; }
    .feed-item:last-child { border-bottom: none; }
    .feed-time { color: var(--text-sub); font-size: 9px; font-family: monospace; white-space: nowrap; margin-top: 2px; }
    .switch { position: relative; display: inline-block; width: 38px; height: 20px; flex-shrink: 0; }
    .switch input { opacity: 0; width: 0; height: 0; }
    .slider { position: absolute; cursor: pointer; inset: 0; background: #cbd5e1; transition: 0.3s; border-radius: 20px; }
    .slider:before { content: ""; position: absolute; height: 14px; width: 14px; left: 3px; top: 3px; background: #ffffff; border-radius: 50%; transition: 0.3s; box-shadow: 0 1px 3px rgba(0,0,0,0.2); }
    .switch input:checked + .slider { background: #002dbb !important; }
    .switch input:checked + .slider:before { transform: translateX(18px); background: #ffffff; }
    .switch-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 12px; background: #eff6ff !important; border: 1.5px solid #bfdbfe !important; border-radius: 8px; margin-bottom: 8px; color: #00174f !important; }
    .switch-row .sw-label { font-size: 11px; font-weight: 700; color: #00174f !important; }
    .switch-row .sw-desc { font-size: 9px; color: var(--text-sub); margin-top: 2px; }
    .kv { display: grid; grid-template-columns: 150px 1fr; gap: 6px 12px; font-size: 11px; }
    .kv .k { color: #002dbb !important; font-weight: 700; }
    .kv .v { font-weight: 600; word-break: break-all; color: #00174f !important; }
    .stat-mini { background: #eef5ff !important; border: 1.5px solid #d2e0f5 !important; border-radius: 8px; padding: 10px; text-align: center; }
    .stat-mini b { display: block; font-size: 16px; margin-bottom: 2px; color: #00174f !important; }
    .stat-mini small { font-size: 9px; color: var(--text-sub); text-transform: uppercase; font-weight: 700; }
    pre { background: #eff6ff !important; padding: 12px; border-radius: 10px; font-size: 10px; color: #0284c7 !important; overflow-x: auto; border: 1.5px solid #bfdbfe !important; line-height: 1.5; word-break: break-all; font-family: monospace; max-height: 300px; overflow-y: auto; }
    .banner { padding: 10px 14px; border-radius: 10px; font-size: 11px; display: flex; align-items: center; gap: 10px; margin-bottom: 15px; border: 1.5px solid; }
    .banner-warn { background: #fffbeb !important; border-color: #fde68a !important; color: #b45309 !important; }
    .banner-danger { background: #fef2f2 !important; border-color: #fecaca !important; color: #b91c1c !important; }
    .banner-info { background: #eff6ff !important; border-color: #bfdbfe !important; color: #1d4ed8 !important; }
    .spin { animation: spin 1s linear infinite; } @keyframes spin { to { transform: rotate(360deg); } }
    .empty { text-align: center; padding: 25px; color: var(--text-sub); font-size: 11px; }
    .empty i { font-size: 26px; opacity: 0.3; display: block; margin-bottom: 8px; color: #002dbb; }
    
    /* ====== AUDIT SALDO HERO (100% PERSIS KTP INDEX) ====== */
    .audit-hero {
        background: linear-gradient(135deg, #001a70 0%, #002dbb 50%, #0052cc 100%) !important;
        border: 1.5px solid rgba(255, 255, 255, 0.4) !important;
        border-radius: 20px;
        padding: 22px;
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 10px 25px -5px rgba(0, 26, 112, 0.35) !important;
        color: #ffffff !important;
    }
    .audit-hero-label { font-size: 10px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: #a7f3d0 !important; margin-bottom: 4px; }
    .audit-hero-value { font-size: 32px; font-weight: 900; color: #00d2d3 !important; font-family: 'Consolas', monospace !important; letter-spacing: -1px; line-height: 1.1; text-shadow: 0 0 12px rgba(0, 210, 211, 0.45) !important; }
    .audit-hero-meta { font-size: 10px; color: #bae6fd !important; margin-top: 6px; }
    .audit-hero-stats { display: flex; gap: 10px; flex-wrap: wrap; }
    .audit-mini { background: rgba(0, 26, 112, 0.85) !important; border: 1.5px solid rgba(0, 210, 211, 0.4) !important; border-radius: 12px; padding: 10px 14px; min-width: 128px; }
    .audit-mini small { display: block; font-size: 9px; text-transform: uppercase; font-weight: 800; letter-spacing: .4px; color: #a7f3d0 !important; }
    .audit-mini b { display: block; font-size: 15px; color: #ffffff !important; margin-top: 3px; font-weight: 800; font-family: monospace; }
    .audit-chain-ok { color: #059669; }
    .audit-chain-bad { color: #dc2626; }
    
    /* ===== LIVE PREVIEW RUNNING TEXT ===== */
    .rt-preview-card { background: #eff6ff !important; border: 1.5px solid #bfdbfe !important; border-radius: 12px; padding: 16px; margin-bottom: 18px; }
    .rt-ticker-wrap { background: linear-gradient(135deg, #001a70 0%, #002dbb 50%, #0052cc 100%) !important; border: 1.5px solid rgba(255, 255, 255, 0.4) !important; border-radius: 12px; padding: 8px 14px; overflow: hidden; position: relative; box-shadow: 0 4px 15px rgba(0, 45, 187, 0.2); }
    .rt-ticker-inner { width: 100%; overflow: hidden; white-space: nowrap; box-sizing: border-box; }
    .rt-ticker-content { display: inline-block; white-space: nowrap; font-size: 12px; font-weight: 800; letter-spacing: 0.4px; will-change: transform; color: #ffffff; }
    .rt-line { display: block; line-height: 1.45; }
    @keyframes rtScrollLeft { 0% { transform: translate3d(0, 0, 0); } 100% { transform: translate3d(-100%, 0, 0); } }
    @keyframes rtScrollRight { 0% { transform: translate3d(-100%, 0, 0); } 100% { transform: translate3d(100%, 0, 0); } }
    @keyframes rtPulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.45; transform: scale(0.98); } }
    @keyframes rtBounce { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }
    @keyframes rtRainbow { 0% { color: #ff4d4d; text-shadow: 0 0 10px rgba(255, 77, 77, 0.8); } 20% { color: #ffa64d; text-shadow: 0 0 10px rgba(255, 166, 77, 0.8); } 40% { color: #ffff4d; text-shadow: 0 0 10px rgba(255, 255, 77, 0.8); } 60% { color: #4dff88; text-shadow: 0 0 10px rgba(77, 255, 136, 0.8); } 80% { color: #4de8ff; text-shadow: 0 0 10px rgba(77, 232, 255, 0.8); } 100% { color: #d64dff; text-shadow: 0 0 10px rgba(214, 77, 255, 0.8); } }
    .rt-rainbow-text { font-weight: 900 !important; }
    .rt-rainbow-text .rt-line { animation: rtRainbow 3s linear infinite !important; }
    .rt-anim-scroll-left { display: inline-block; padding-left: 100%; animation: rtScrollLeft var(--rt-speed, 16s) linear infinite !important; }
    .rt-anim-scroll-right { display: inline-block; padding-right: 100%; animation: rtScrollRight var(--rt-speed, 16s) linear infinite !important; }
    .rt-anim-pulse { animation: rtPulse 2.2s ease-in-out infinite !important; text-align: center; display: block; }
    .rt-anim-bounce { animation: rtBounce 1.5s ease-in-out infinite !important; text-align: center; display: block; }
    
    .audit-row-break { background: #fef2f2 !important; box-shadow: inset 3px 0 0 var(--danger); }
    .audit-mutasi-in { color: #059669; font-weight: 800; }
    .audit-mutasi-out { color: #dc2626; font-weight: 800; }
    .btn-copy-inline { background: #ffffff; border: 1.5px solid #bfdbfe; color: #002dbb; padding: 2px 6px; font-size: 9px; margin-left: 4px; border-radius: 4px; cursor: pointer; display: inline-flex; align-items: center; line-height: 1; transition: all 0.2s ease; vertical-align: middle; }
    .btn-copy-inline:hover { background: #eff6ff; border-color: #0050d8; }
    .audit-prod-pill { background: #e0f2fe; border: 1px solid #bae6fd; color: #002dbb; padding: 2px 6px; border-radius: 4px; font-weight: 800; font-family: monospace; font-size: 10px; display: inline-block; }
    .audit-simple { background: #eff6ff !important; border: 1.5px solid #bfdbfe !important; border-radius: 10px; padding: 12px 14px; font-size: 11px; line-height: 1.9; max-height: 520px; overflow-y: auto; }
    .audit-simple div { border-bottom: 1px dashed #bfdbfe !important; padding: 4px 0; }
    .audit-simple div:last-child { border-bottom: none; }
    .audit-simple .ket { font-weight: 700; color: #00174f; }
    .audit-simple .awal { color: var(--text-sub); }
    .audit-simple .akhir { color: #059669; font-weight: 700; }
    .audit-simple .ref { color: #002dbb; font-family: monospace; }
    .avatar { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800; flex-shrink: 0; }
    .bulk-bar { background: #e8f0fe !important; border: 1.5px solid #bcd0ee !important; border-radius: 10px; padding: 8px 12px; display: none; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; font-size: 11px; color: #00174f !important; }
    .bulk-bar.show { display: flex; }
    .feature-item { display: flex; gap: 10px; padding: 8px 10px; border-radius: 8px; background: #eff6ff !important; border: 1.5px solid #bfdbfe !important; margin-bottom: 6px; font-size: 11px; align-items: flex-start; color: #00174f !important; }
    .feature-item .fnum { background: var(--primary-gradient); color: #fff; font-size: 9px; font-weight: 800; min-width: 26px; height: 18px; border-radius: 5px; display: inline-flex; align-items: center; justify-content: center; margin-top: 1px; }
    .feature-cat { font-size: 12px; font-weight: 800; color: #002dbb; margin: 18px 0 8px 0; display: flex; align-items: center; gap: 8px; }
    .feature-cat:first-child { margin-top: 0; }
    .mono { font-family: monospace; }
    .text-sub { color: var(--text-sub); }
    .text-success { color: #059669 !important; } .text-danger { color: #dc2626 !important; } .text-warn { color: #d97706 !important; } .text-blue { color: #002dbb !important; } .text-purple { color: #7c3aed !important; }
    .clickable { cursor: pointer; }
    .scrollbox { max-height: 340px; overflow-y: auto; }
    ::-webkit-scrollbar { width: 7px; height: 7px; }
    ::-webkit-scrollbar-track { background: #f1f5f9; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    
    /* ==========================================================
       BOTTOM BAR ANDROID / MOBILE 100% PERSIS DENGAN INDEX (OPTIMIZED)
       ========================================================== */
    @media (max-width: 768px) {
        body {
            padding-bottom: calc(96px + max(14px, env(safe-area-inset-bottom, 16px))) !important;
        }
        .navbar {
            padding: 8px 12px;
            gap: 6px;
        }
        .container {
            padding: 0 10px;
            margin: 8px auto;
        }
        .card {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 10px;
        }
        .tab-nav {
            position: fixed !important;
            bottom: 0 !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 999999 !important;
            background: #ffffff !important;
            border-top: 1.5px solid #bfdbfe !important;
            border-bottom: none !important;
            border-left: none !important;
            border-right: none !important;
            border-radius: 16px 16px 0 0 !important;
            padding: 6px 4px calc(8px + max(env(safe-area-inset-bottom, 14px), 14px)) 4px !important;
            margin-bottom: 0 !important;
            box-shadow: 0 -4px 16px rgba(0, 45, 187, 0.12) !important;
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            justify-content: flex-start !important;
            align-items: center !important;
            gap: 4px !important;
            overflow-x: auto !important;
            width: 100% !important;
            box-sizing: border-box !important;
            -webkit-overflow-scrolling: touch;
            transform: translateZ(0);
            will-change: transform;
        }
        .tab-btn {
            flex: 0 0 auto !important;
            min-width: 72px !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 2px !important;
            padding: 5px 6px !important;
            font-size: 8px !important;
            font-weight: 700 !important;
            border-radius: 8px !important;
            text-align: center !important;
            box-shadow: none !important;
            border: none !important;
            color: #002dbb !important;
            overflow: hidden !important;
        }
        .tab-btn span {
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            max-width: 100% !important;
            letter-spacing: -0.2px !important;
            display: block !important;
        }
        .tab-btn i {
            font-size: 14px !important;
            color: #002dbb !important;
            margin-bottom: 1px !important;
            line-height: 1 !important;
        }
        .tab-btn.active {
            background: linear-gradient(135deg, #002dbb 0%, #0050d8 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 3px 10px rgba(0, 45, 187, 0.35) !important;
        }
        .tab-btn.active i {
            color: #ffffff !important;
        }
        input, select, textarea {
            padding: 10px 12px;
            font-size: 12px;
            border-radius: 9px;
            min-height: 40px;
        }
        .btn {
            padding: 10px 14px;
            font-size: 11px;
            border-radius: 9px;
            min-height: 40px;
        }
    }
    </style>
    <style id="vpMapStyles">
    #tabVirtualprod { max-width: 96vw; margin: 16px auto; padding: 0 14px 95px 14px; height: auto !important; overflow: visible !important; }
    #tabVirtualprod .card, #tabVirtualprod .card:hover { transform: none !important; }
    .vp-map-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:12px; padding:9px 12px; margin-bottom:10px; }
    .vp-pill-stats { display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
    .vp-pill { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:999px; font-size:10.5px; font-weight:800; background:#ffffff; border:1.5px solid #cbd5e1; color:#00174f; cursor:pointer; transition:all 0.15s ease; }
    .vp-pill:hover { border-color:#0050d8; }
    .vp-pill.active { background:#002dbb; border-color:#002dbb; color:#ffffff; }
    .vp-pill.cyan.active { background:#0284c7; border-color:#0284c7; color:#ffffff; }
    .vp-pill.green.active { background:#059669; border-color:#059669; color:#ffffff; }
    .vp-pill.danger { background:#fef2f2; border-color:#fca5a5; color:#b91c1c; }
    .vp-pill.danger.active { background:#dc2626; border-color:#dc2626; color:#ffffff; }
    .vp-map-scroll { position:relative; display:block; width:100%; overflow-x:auto; overflow-y:hidden; height:auto !important; max-height:none !important; background:radial-gradient(#cbd5e1 1px, transparent 1px) #f8fbff; background-size:18px 18px; border:1.5px solid #bfdbfe; border-radius:16px; padding:16px; }
    .vp-map-board { position:relative; display:block; width:100%; min-width:740px; height:auto !important; padding-bottom:14px; }
    .vp-map-svg { position:absolute; top:0; left:0; pointer-events:none; z-index:1; overflow:visible; }
    .vp-map-grid { position:relative; z-index:2; display:grid; grid-template-columns:minmax(205px, 0.92fr) minmax(255px, 1.18fr) minmax(220px, 1fr); gap:88px; align-items:start; }
    #vpColSources { align-self:stretch !important; min-height:100% !important; display:flex !important; flex-direction:column !important; }
    #vpColSources.is-sticky { align-self:stretch !important; position:static !important; }
    .vp-src-cards-wrap { display:flex; flex-direction:column; gap:10px; margin:auto 0; width:100%; }
    #vpColTargets { min-width:220px; width:100%; display:flex; flex-direction:column; gap:10px; }
    .vp-zone-box.dst-api1, .vp-zone-box.dst-api2 { width:100%; height:auto; min-height:fit-content; transition:all 0.2s ease; }
    .vp-node-cat { width:100% !important; box-sizing:border-box !important; height:auto !important; }
    .vp-cat-prod-list { display:flex; flex-wrap:wrap; gap:3.5px; margin-top:5px; max-height:180px; overflow-y:auto; }
    .vp-cat-prod-pill { font-size:8.5px; font-weight:800; font-family:monospace; padding:1.5px 6px; border-radius:5px; cursor:pointer; transition:all 0.15s ease; }
    .vp-cat-prod-pill:hover { transform:scale(1.05); }
    
    .vp-col { display:flex; flex-direction:column; gap:10px; }
    .vp-col-head { font-size:10px; font-weight:900; letter-spacing:0.4px; text-transform:uppercase; color:#002dbb; background:#ffffff; border:1.5px solid #bfdbfe; border-radius:10px; padding:6px 10px; display:flex; justify-content:space-between; align-items:center; gap:6px; box-shadow:0 3px 8px rgba(0,45,187,0.06); white-space:nowrap; }
    .vp-zone-box { background:rgba(255,255,255,0.94); border:1.5px solid #cbd5e1; border-radius:12px; overflow:hidden; box-shadow:0 5px 14px rgba(0,45,187,0.06); }
    .vp-zone-box.src-api1 { border-color:#93c5fd; }
    .vp-zone-box.src-api2 { border-color:#7dd3fc; }
    .vp-zone-box.src-api4 { border-color:#6ee7b7; }
    .vp-zone-box.dst-api1 { border-color:#93c5fd; }
    .vp-zone-box.dst-api2 { border-color:#7dd3fc; }
    .vp-zone-head { padding:8px 10px; color:#ffffff; font-size:11px; font-weight:800; display:flex; justify-content:space-between; align-items:center; gap:6px; }
    .vp-zone-head.h-api1 { background:linear-gradient(135deg, #001a70 0%, #002dbb 100%); }
    .vp-zone-head.h-api2 { background:linear-gradient(135deg, #0c4a6e 0%, #0284c7 100%); }
    .vp-zone-head.h-api4 { background:linear-gradient(135deg, #065f46 0%, #059669 100%); }
    .vp-zone-subbar { padding:7px 8px; background:#f8fafc; border-bottom:1px solid #e2e8f0; display:flex; flex-direction:column; gap:5px; }
    .vp-zone-body { padding:8px; display:flex; flex-direction:column; gap:6px; }
    .vp-node-src { background:#ffffff; border:1.5px solid #cbd5e1; border-radius:9px; padding:6px 8px; font-size:9.5px; cursor:pointer; transition:all 0.15s ease; }
    .vp-node-src:hover, .vp-node-src.hl, .vp-node-src.selected { border-color:#002dbb; box-shadow:0 0 0 3px rgba(0,45,187,0.18); }
    .vp-node-src.is-linked { border-left:4px solid #059669; background:#f0fdf4; }
    .vp-node-src.is-down { border-left:4px solid #dc2626; background:#fef2f2; }
    .vp-node-src code, .vp-node-virt code { white-space:nowrap; flex-shrink:0; }
    .vp-node-virt { background:#ffffff; border:1.5px solid #93c5fd; border-radius:10px; padding:6px 9px; box-shadow:0 3px 9px rgba(0,45,187,0.07); cursor:pointer; transition:all 0.15s ease; }
    .vp-node-virt:hover, .vp-node-virt.hl { border-color:#002dbb; box-shadow:0 0 0 3px rgba(0,45,187,0.16); }
    .vp-node-virt.selected { border:2px solid #002dbb !important; box-shadow:0 0 0 4px rgba(0,45,187,0.22), 0 8px 20px rgba(0,45,187,0.22) !important; background:#eff6ff !important; }
    .vp-node-virt.is-off { opacity:0.62; background:#f8fafc; border-color:#cbd5e1; }
    .vp-node-virt.is-issue { border-color:#f87171; background:#fef2f2; }
    .vp-node-virt.is-closed { border-color:#fcd34d !important; background:#fffdf5 !important; }
    .vp-pill.closed.active { background:#d97706 !important; border-color:#d97706 !important; color:#ffffff !important; }
    
    .vp-node-virt.is-cross { border-left:4px solid #7c3aed; }
    .vp-node-cat { background:#ffffff; border:1.5px solid #a5b4fc; border-left:4px solid #7c3aed; border-radius:9px; padding:7px 9px; cursor:pointer; transition:all 0.15s ease; }
    .vp-node-cat:hover, .vp-node-cat.hl { border-color:#7c3aed; box-shadow:0 0 0 3px rgba(124,58,237,0.15); }
    .vp-node-cat.has-issue { border-left-color:#dc2626; background:#fffafa; }
    .vp-float-tools { position:fixed; z-index:9995; background:linear-gradient(155deg, #ffffff 0%, #f1f6ff 100%); border:2px solid #002dbb; border-radius:14px; padding:0; box-shadow:0 18px 42px rgba(0,23,79,0.30), 0 0 0 3px rgba(0,45,187,0.10); max-width:94vw; max-height:82vh; overflow:auto; color:#00174f; animation:slideIn 0.16s ease; }
    .vp-float-dragbar { position:sticky; top:0; z-index:5; display:flex; justify-content:space-between; align-items:center; gap:8px; padding:7px 10px; background:linear-gradient(90deg, #dbeafe 0%, #eff6ff 100%); border-bottom:1.5px solid #bfdbfe; cursor:grab; user-select:none; touch-action:none; }
    .vp-float-dragbar:active { cursor:grabbing; }
    .vp-float-inner { padding:10px 12px 12px 12px; width:318px; }
    .vp-size-btn { width:22px; height:22px; padding:0; border-radius:6px; background:#ffffff; border:1.5px solid #93c5fd; color:#002dbb; font-size:10px; font-weight:900; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; box-shadow:none !important; transform:none !important; }
    .vp-size-btn:hover { background:#eff6ff; border-color:#002dbb; }
    .vp-size-btn.active { background:#002dbb; color:#ffffff; border-color:#002dbb; }
    .vp-float-head { display:flex; justify-content:space-between; align-items:flex-start; gap:8px; border-bottom:1.5px solid #bfdbfe; padding-bottom:8px; margin-bottom:9px; }
    .vp-chip-row { display:flex; flex-wrap:wrap; gap:4px; margin-top:4px; }
    .vp-quick-chip { background:#e0f2fe; border:1px solid #7dd3fc; color:#0369a1; font-size:9.5px; font-weight:800; padding:2px 7px; border-radius:6px; cursor:pointer; }
    .vp-quick-chip:hover { background:#0284c7; color:#ffffff; border-color:#0284c7; }
    @media (min-width: 960px) {
      .vp-map-scroll { overflow: visible !important; padding: 20px 24px; }
      .vp-map-scroll.is-zoomed-in { overflow-x: auto !important; overflow-y: hidden !important; }
      .vp-map-board { min-width: 0 !important; width: 100% !important; }
      .vp-map-scroll.is-zoomed-in .vp-map-board { min-width: 740px !important; }
      .vp-map-grid { gap: 110px; }
      .vp-col.is-sticky { position: sticky; top: 68px; align-self: start; }
    }
    @media (max-width: 768px) { #tabVirtualprod { max-width: 100%; padding: 0 8px 100px 8px; margin: 8px auto; } .vp-map-scroll { padding: 10px; } .vp-map-grid { gap: 58px; } }
    </style>
  </head>

  <body>

    <!-- ================= NAVBAR ================= -->
    <nav class="navbar"
      style="background: linear-gradient(135deg, #002dbb 0%, #0047cc 100%) !important; border-bottom: 2px solid #001f8f !important; padding: 6px 14px; min-height: 40px; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; flex-wrap: nowrap; overflow-x: auto; white-space: nowrap; gap: 8px;">
      <div class="logo"
        style="font-size: 13px; font-weight: 800; color: #ffffff !important; display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
        <i class="fas fa-shield-halved" style="color: #00d2d3;"></i> dompul.shop <span
        style="color:#fca5a5; font-size: 11px;">SUPER ADMIN</span>
      </div>
      <div class="nav-right" style="display: flex; align-items: center; gap: 6px; flex-wrap: nowrap; flex-shrink: 0;">
        <div class="nav-chip" id="latencyChip" style="padding: 3px 8px; font-size: 9px;" title="Latensi sinkronisasi terakhir">
          <i class="fas fa-tachometer-alt" style="color:var(--cyan);"></i> <span
          id="latencyVal">-</span>
        </div>
        <div class="nav-chip" style="padding: 3px 8px; font-size: 9px;" title="Waktu Indonesia Barat"><i
          class="fas fa-clock" style="color:var(--primary);"></i> <span id="clockWIB">--:--:--</span></div>
        <div class="nav-chip clickable" id="syncChip" style="padding: 3px 8px; font-size: 9px;" onclick="refreshAllData(true)"
          title="Sinkronkan ulang semua data"><i class="fas fa-sync" id="syncIcon"></i>
          <span id="lastSyncText">Sinkron</span>
        </div>
        <div class="nav-chip" id="adminChip" style="display:none; padding: 3px 8px; font-size: 9px;"><i
          class="fas fa-user-shield" style="color:var(--danger);"></i> <b id="adminChipName">-</b></div>
        <button class="btn btn-outline btn-sm" id="btnLock"
          style="display:none; padding: 4px 8px; font-size: 10px; border-radius: 6px;" onclick="lockPanel()"
          title="Kunci panel (Ctrl+L)"><i class="fas fa-lock"></i></button>
        <button class="btn btn-danger btn-sm" id="btnLogout"
          style="display:none; padding: 4px 8px; font-size: 10px; border-radius: 6px;" onclick="handleLogout()"
          title="Keluar"><i class="fas fa-sign-out-alt"></i></button>
      </div>
    </nav>

    <!-- ================= AUTH OVERLAY ================= -->
    <div id="authOverlay">
      <div class="auth-card">
        <div class="auth-title"><i class="fas fa-user-shield"></i> Super Admin Panel</div>
        <div class="auth-subtitle">H2H Integration Center — kontrol penuh user, transaksi & debugging sistem</div>
        <label class="switch-row"
          style="margin-bottom:14px; padding:10px 12px; background:#eff6ff !important; border:1.5px solid #bfdbfe !important; border-radius:10px;">
          <span class="sw-label" style="font-weight:700; color:#002dbb;">Ingat Sesi Saya</span>
          <span class="switch"><input type="checkbox" id="logRemember" checked><span class="slider"></span></span>
        </label>
        <button type="button" class="btn btn-block" id="btnGoogleAdminLogin" onclick="triggerGoogleAdminLogin()"
          style="background:#ffffff !important; border:1.5px solid #bfdbfe !important; color:#00174f !important; box-shadow:0 4px 14px rgba(0,45,187,0.12) !important; padding:11px 16px; font-size:12px; font-weight:800; display:flex; align-items:center; justify-content:center; gap:10px;">
          <svg width="18" height="18" viewBox="0 0 48 48">
            <path fill="#EA4335"
              d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z" />
            <path fill="#4285F4"
              d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z" />
            <path fill="#FBBC05"
              d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z" />
            <path fill="#34A853"
              d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z" />
          </svg> Masuk dengan Akun Google
        </button>
      </div>
    </div>

    <!-- ================= LOCK SCREEN ================= -->
    <div id="lockOverlay" style="display:none;">
      <div class="auth-card" style="text-align:center;">
        <i class="fas fa-user-lock" style="font-size:36px; color:var(--danger); margin-bottom:12px;"></i>
        <div class="auth-title" style="font-size:16px;">Panel Terkunci</div>
        <div class="auth-subtitle">Masukkan PIN untuk membuka kembali</div>
        <div class="form-group"><input type="password" id="lockPin" placeholder="PIN Panel"
            onkeydown="if(event.key==='Enter')unlockPanel()" style="text-align:center; font-size:16px; letter-spacing:6px;"></div>
        <button class="btn btn-danger btn-block" onclick="unlockPanel()"><i class="fas fa-unlock"></i> Buka Kunci</button>
        <button class="btn btn-outline btn-block" style="margin-top:8px;" onclick="handleLogout()"><i
          class="fas fa-sign-out-alt"></i> Keluar Saja</button>
      </div>
    </div>

    <div class="container" id="mainDashboard" style="display:none;">

      <style>
      .sub-group-bar {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
                gap: 8px;
                background: linear-gradient(180deg, #ffffff 0%, #eef5ff 100%);
                padding: 10px;
                border-radius: 16px;
                border: 1.5px solid #c7dcfa;
                margin-bottom: 18px;
                box-shadow: 0 8px 22px -6px rgba(0, 45, 187, 0.12), inset 0 1px 0 #ffffff;
              }
              .sub-group-btn {
                position: relative;
                padding: 10px 12px;
                border-radius: 12px;
                border: 1.5px solid #dbe7fa;
                background: #ffffff;
                color: #1e3a8a;
                font-size: 11px;
                font-weight: 800;
                letter-spacing: 0.1px;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                white-space: nowrap;
                box-shadow: 0 3px 0 0 #d2e2fb, 0 4px 10px rgba(0, 45, 187, 0.05);
                transform: translateY(-1px);
                transition: transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.18s ease, background 0.2s ease, border-color 0.2s ease;
              }
              .sub-group-btn:hover {
                background: #f0f6ff;
                border-color: #93c5fd;
                color: #002dbb;
                transform: translateY(-2px);
                box-shadow: 0 5px 0 0 #bfdbfe, 0 8px 16px rgba(0, 45, 187, 0.1);
              }
              .sub-group-btn.active {
                background: linear-gradient(135deg, #00249c 0%, #004be0 60%, #0284c7 100%) !important;
                color: #ffffff !important;
                border-color: #002dbb !important;
                box-shadow: 0 4px 0 0 #001563, 0 10px 20px rgba(0, 45, 187, 0.32), inset 0 1px 0 rgba(255, 255, 255, 0.35) !important;
                transform: translateY(-2px);
              }
              .sub-group-btn.active i {
                color: #7dd3fc !important;
              }
              .sub-group-btn .tab-badge {
                background: linear-gradient(135deg, #ef4444, #dc2626);
                color: #ffffff;
                font-size: 9px;
                font-weight: 900;
                padding: 2px 6px;
                border-radius: 999px;
                box-shadow: 0 2px 6px rgba(220, 38, 38, 0.4);
                border: 1px solid rgba(255, 255, 255, 0.8);
              }
              #tabNav.tab-nav {
                background: linear-gradient(180deg, #ffffff 0%, #f5f9ff 100%) !important;
                border: 1.5px solid #c7dcfa !important;
                border-radius: 18px;
                padding: 8px 10px;
                gap: 7px;
                box-shadow: 0 10px 28px -8px rgba(0, 45, 187, 0.14), inset 0 1px 0 #ffffff !important;
              }
              #tabNav .tab-btn {
                position: relative;
                padding: 8px 13px;
                border-radius: 12px;
                background: #ffffff !important;
                border: 1.5px solid #dbe7fa !important;
                color: #1e3a8a !important;
                font-weight: 800;
                font-size: 11px;
                gap: 8px;
                box-shadow: 0 3px 0 0 #d2e2fb, 0 4px 10px rgba(0, 45, 187, 0.05);
                transform: translateY(-1px);
              }
              #tabNav .tab-btn .nav-ico {
                width: 24px;
                height: 24px;
                border-radius: 8px;
                background: #eff6ff;
                border: 1px solid #dbeafe;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                position: relative;
                transition: background 0.2s ease, transform 0.2s ease;
              }
              #tabNav .tab-btn .nav-ico i {
                font-size: 12px;
                margin: 0 !important;
              }
              #tabNav .tab-btn:hover {
                background: #f0f7ff !important;
                border-color: #93c5fd !important;
                color: #002dbb !important;
                transform: translateY(-2px);
              }
              #tabNav .tab-btn:hover .nav-ico {
                background: #dbeafe;
                transform: scale(1.06);
              }
              #tabNav .tab-btn.active {
                background: linear-gradient(135deg, #00249c 0%, #004be0 60%, #0284c7 100%) !important;
                border-color: #002dbb !important;
                color: #ffffff !important;
                box-shadow: 0 4px 0 0 #001563, 0 10px 20px rgba(0, 45, 187, 0.34), inset 0 1px 0 rgba(255, 255, 255, 0.3) !important;
                transform: translateY(-2px);
              }
              #tabNav .tab-btn.active .nav-ico {
                background: rgba(255, 255, 255, 0.18);
                border-color: rgba(255, 255, 255, 0.35);
              }
              #tabNav .tab-btn.active .nav-ico i {
                color: #ffffff !important;
              }
              #tabNav .tab-btn .tab-badge {
                position: absolute;
                top: -6px;
                right: -6px;
                margin: 0 !important;
                min-width: 17px;
                height: 17px;
                padding: 0 4px;
                border-radius: 999px;
                background: linear-gradient(135deg, #ef4444, #dc2626);
                color: #ffffff;
                font-size: 9px;
                font-weight: 900;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border: 1.5px solid #ffffff;
                box-shadow: 0 2px 6px rgba(220, 38, 38, 0.45);
                z-index: 2;
              }
              @media (max-width: 768px) {
                .sub-group-bar {
                  grid-template-columns: repeat(2, 1fr);
                  gap: 6px;
                  padding: 7px;
                  border-radius: 14px;
                }
                .sub-group-btn {
                  padding: 8px 6px;
                  font-size: 10px;
                  border-radius: 10px;
                  gap: 5px;
                }
                #tabNav.tab-nav {
                  position: fixed !important;
                  bottom: 0 !important;
                  left: 0 !important;
                  right: 0 !important;
                  z-index: 999999 !important;
                  border-radius: 20px 20px 0 0 !important;
                  padding: 8px 8px calc(8px + env(safe-area-inset-bottom, 10px)) 8px !important;
                  margin: 0 !important;
                  gap: 6px !important;
                  background: rgba(255, 255, 255, 0.96) !important;
                  backdrop-filter: blur(14px);
                  -webkit-backdrop-filter: blur(14px);
                  border-top: 1.5px solid #bfdbfe !important;
                  box-shadow: 0 -6px 24px rgba(0, 45, 187, 0.14) !important;
                  display: flex !important;
                  flex-direction: row !important;
                  flex-wrap: nowrap !important;
                  justify-content: flex-start !important;
                  align-items: stretch !important;
                  overflow-x: auto !important;
                  scrollbar-width: none;
                }
                #tabNav.tab-nav::-webkit-scrollbar {
                  display: none;
                }
                #tabNav .tab-btn {
                  flex: 1 0 62px !important;
                  min-width: 62px !important;
                  max-width: 76px !important;
                  padding: 6px 4px !important;
                  border-radius: 12px !important;
                  display: flex !important;
                  flex-direction: column !important;
                  align-items: center !important;
                  justify-content: center !important;
                  gap: 4px !important;
                  background: #f8fbff !important;
                  border: 1px solid #e2ecfc !important;
                  box-shadow: none !important;
                  transform: none !important;
                  overflow: visible !important;
                }
                #tabNav .tab-btn .nav-ico {
                  width: 26px;
                  height: 26px;
                  border-radius: 8px;
                  background: #eff6ff;
                  border: 1px solid #dbeafe;
                  display: flex;
                  align-items: center;
                  justify-content: center;
                }
                #tabNav .tab-btn .nav-ico i {
                  font-size: 12px !important;
                }
                #tabNav .tab-btn span:not(.nav-ico):not(.tab-badge) {
                  font-size: 8.5px !important;
                  font-weight: 800 !important;
                  line-height: 1.1 !important;
                  text-align: center !important;
                  white-space: nowrap !important;
                  overflow: hidden !important;
                  text-overflow: ellipsis !important;
                  max-width: 100% !important;
                  display: block !important;
                }
                #tabNav .tab-btn.active {
                  background: linear-gradient(135deg, #00249c 0%, #004be0 100%) !important;
                  border-color: #002dbb !important;
                  color: #ffffff !important;
                  box-shadow: 0 4px 12px rgba(0, 45, 187, 0.32) !important;
                  transform: translateY(-2px) !important;
                }
                #tabNav .tab-btn.active .nav-ico {
                  background: rgba(255, 255, 255, 0.2);
                  border-color: rgba(255, 255, 255, 0.35);
                }
                #tabNav .tab-btn .tab-badge {
                  top: -4px;
                  right: -4px;
                  min-width: 15px;
                  height: 15px;
                  padding: 0 3px;
                  font-size: 8px;
                  line-height: 1;
                }
              }
      </style>

      <!-- ================= TAB NAV (PROFESIONAL & RINGKAS) ================= -->
      <div class="tab-nav" id="tabNav">
        <button class="tab-btn active"
          data-tab="dashboard"><span class="nav-ico"><i class="fas fa-chart-pie"></i></span><span>Dashboard</span></button>
        <button class="tab-btn"
          data-tab="notifikasi"><span class="nav-ico"><i class="fas fa-bell" style="color:#d97706 !important;"></i><span class="tab-badge" id="badgeNotifikasi" style="display:none;">0</span></span><span>Notifikasi</span></button>
        <button class="tab-btn"
          data-tab="datatransaksi"><span class="nav-ico"><i class="fas fa-receipt" style="color:#0284c7 !important;"></i></span><span>Data Transaksi</span></button>
        <button class="tab-btn"
          data-tab="users"><span class="nav-ico"><i class="fas fa-users" style="color:#2563eb !important;"></i></span><span>User</span></button>
        <button class="tab-btn"
          data-tab="virtualprod"><span class="nav-ico"><i class="fas fa-cubes" style="color:#7c3aed !important;"></i></span><span>Produk</span></button>
        <button class="tab-btn"
          data-tab="teleadmin"><span class="nav-ico"><i class="fab fa-telegram" style="color:#0284c7 !important;"></i><span class="tab-badge" id="badgeTeleadmin" style="display:none;">0</span></span><span>Bot Tele</span></button>
        <button class="tab-btn"
          data-tab="khfydownline"><span class="nav-ico"><i class="fas fa-sitemap" style="color:#059669 !important;"></i></span><span>Downline</span></button>
        <button class="tab-btn"
          data-tab="livechat"><span class="nav-ico"><i class="fas fa-comments" style="color:#0891b2 !important;"></i><span class="tab-badge" id="badgeLivechat" style="display:none;">0</span></span><span>Livechat</span></button>
        <button class="tab-btn"
          data-tab="settings"><span class="nav-ico"><i class="fas fa-sliders" style="color:#475569 !important;"></i><span class="tab-badge" id="badgeDebug" style="display:none;">0</span></span><span>Pengaturan</span></button>
      </div>

      <!-- ================= TAB: DASHBOARD ================= -->

      <div id="tabDashboard">
        <div class="banner banner-danger" id="emergencyBanner"
          style="display:none; background:#fef2f2 !important; border:1.5px solid #fecaca !important; color:#991b1b !important;">
          <i class="fas fa-truck-medical" style="font-size:16px; color:#dc2626;"></i>
          <div style="flex:1;"><b>SISTEM DARURAT SALDO PUSAT KOSONG:</b> Saklar <b id="emgBannerSwitchTxt">AKTIF</b> &mdash; Ada
            <b id="emgBannerPendingCount">0</b> transaksi tertahan di antrean darurat menunggu Hit Ulang.
          </div>
          <button class="btn btn-danger btn-sm" onclick="switchTab('emergency');"><i class="fas fa-arrows-rotate"></i> Buka
            Antrean Darurat</button>
        </div>

        <div class="banner banner-warn" id="stuckBanner" style="display:none;">
          <i class="fas fa-triangle-exclamation" style="font-size:16px;"></i>
          <div style="flex:1;">Terdeteksi <b id="stuckBannerCount">0</b> transaksi <b>NYANGKUT (PENDING terlalu lama)</b>
            yang
            butuh tindakan Anda.</div>
          <button class="btn btn-warning btn-sm" onclick="switchTab('debug');"><i class="fas fa-screwdriver-wrench"></i>
            Buka
            Debug Center</button>
        </div>
        <div class="banner banner-danger" id="maintBanner" style="display:none;">
          <i class="fas fa-person-digging" style="font-size:16px;"></i>
          <div style="flex:1;"><b>MODE MAINTENANCE AKTIF</b> — sistem ditandai sedang perbaikan.</div>
          <button class="btn btn-danger btn-sm" onclick="setMaintenance(false)"><i class="fas fa-power-off"></i>
            Matikan</button>
        </div>

        <div class="grid grid-4" style="margin-bottom:20px;">
          <div class="kpi kpi-blue clickable" onclick="switchTab('users');" style="cursor:pointer;"
            title="Klik untuk buka Manajemen User"><small>Total User <i
              class="fas fa-arrow-up-right-from-square"></i></small>
            <h3 id="kpiTotalUsers">0</h3><i class="fas fa-users kpi-icon"></i>
          </div>
          <div class="kpi kpi-green clickable" onclick="switchTab('topup');" style="cursor:pointer;"
            title="Klik untuk buka Manajemen Topup Saldo"><small>Antrean Topup Saldo
              <i class="fas fa-arrow-up-right-from-square"></i></small>
            <h3 id="kpiPendingTopup">0</h3><i class="fas fa-wallet kpi-icon"></i>
          </div>
          <div class="kpi kpi-red clickable" onclick="openKhfyProfileModal()" title="Klik untuk lihat detail profil & topup KHFY"
            style="cursor:pointer;"><small>Saldo KHFY (Pusat) <i
              class="fas fa-arrow-up-right-from-square"></i></small>
            <h3 id="kpiKhfySaldo">Rp -</h3><i class="fas fa-wallet kpi-icon"></i>
          </div>
          <div class="kpi kpi-purple clickable" onclick="fetchIcsBalanceAdmin(true)"
            title="Klik untuk segarkan Saldo ICS Store (Pusat)" style="cursor:pointer;"><small>Saldo ICS (Pusat)
              <i class="fas fa-arrow-up-right-from-square"></i></small>
            <h3 id="kpiIcsSaldo">Rp -</h3><i class="fas fa-wallet kpi-icon"></i>
          </div>

          <div class="kpi kpi-purple"><small>Total Saldo User <i class="fas fa-coins"></i></small>
            <h3 id="kpiTotalSaldo">Rp 0</h3><i class="fas fa-coins kpi-icon"></i>
          </div>
          <div class="kpi kpi-cyan clickable" onclick="switchTab('trx');" style="cursor:pointer;"
            title="Klik untuk buka Semua Riwayat Transaksi"><small>Transaksi Hari Ini <i
              class="fas fa-arrow-up-right-from-square"></i></small>
            <h3 id="kpiTrxToday">0</h3><i class="fas fa-bolt kpi-icon"></i>
          </div>
          <div class="kpi kpi-green"><small>Success Rate Hari Ini <i class="fas fa-chart-line"></i></small>
            <h3 id="kpiSuccessRate">0%</h3><i class="fas fa-chart-line kpi-icon"></i>
          </div>
          <div class="kpi kpi-yellow"><small>Total Saldo Tersebar <i class="fas fa-wallet"></i></small>
            <h3 id="kpiSaldoTersebar">Rp 0</h3><i class="fas fa-coins kpi-icon"></i>
          </div>
          <div class="kpi kpi-purple" style="background: #fdf4ff !important; border-color: #f0abfc !important;"><small>Saldo KHFY
              Tersebar <i class="fas fa-sack-dollar"></i></small>

            <h3 id="kpiSaldoTersebarPending" style="color: #c026d3 !important;">Rp 0</h3>
            <i class="fas fa-sack-dollar kpi-icon"></i>
          </div>

          <div class="kpi kpi-blue clickable" onclick="switchTab('preorder');" style="cursor:pointer;"
            title="Klik untuk buka Pre-Order XLA"><small>Pre-Order Antrean <i
              class="fas fa-arrow-up-right-from-square"></i></small>
            <h3 id="kpiPreorderPending">0</h3>
            <div id="kpiPreorderSaldo" style="font-size: 11px; font-weight: 700; color: #002dbb; margin-top: 2px;">Rp 0</div>
            <i class="fas fa-clock kpi-icon"></i>
          </div>
          <div class="kpi kpi-red clickable" onclick="switchTab('emergency');" style="cursor:pointer;"
            title="Klik untuk buka Antrean Sistem Darurat"><small>Antrean Darurat <i
              class="fas fa-arrow-up-right-from-square"></i></small>
            <h3 id="kpiEmergencyPending" style="color:#b91c1c;">0</h3>
            <div id="kpiEmergencyStatusText" style="font-size: 11px; font-weight: 700; color: #dc2626; margin-top: 2px;">OFF</div>
            <i class="fas fa-truck-medical kpi-icon"></i>
          </div>
        </div>

        <div class="grid grid-2" style="margin-bottom:20px;">
          <div
            style="grid-column: 1 / -1; display:flex; justify-content:space-between; align-items:center; background:#ffffff; border:1.5px solid #bfdbfe; border-radius:12px; padding:8px 14px; margin-bottom:10px; box-shadow:0 4px 14px rgba(0,45,187,0.06);">
            <div style="display:flex; align-items:center; gap:8px;">
              <i class="fas fa-cubes-stacked text-blue" style="font-size:16px;"></i>
              <div>
                <b style="font-size:12px; color:#00174f;">Tabel Stock (Akrab XLA)</b>
                <small class="text-sub" style="display:block; font-size:10px;">Aktifkan bubble mengambang untuk pantau
                  katalog & stok live produk XLA</small>
              </div>
            </div>
            <label class="switch" style="margin:0;"><input type="checkbox" id="toggleBubbleStock"
                onchange="toggleStockBubble(this.checked)"><span class="slider"></span></label>
          </div>

          <!-- CARD WIDGET: JAM ANALOG & DIGITAL MILIDETIK -->
          <div class="card"
            style="display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:18px;">
            <div class="card-title" style="width:100%; justify-content:center; margin-bottom:12px;"><i
              class="fas fa-clock text-blue"></i> Jam Analog &amp; Digital Presisi Server</div>
            <div style="position:relative; width:150px; height:150px; margin-bottom:12px;">
              <svg width="150" height="150" viewBox="0 0 160 160">
                <circle cx="80" cy="80" r="76" fill="#f8fafc" stroke="#002dbb" stroke-width="4" />
                <circle cx="80" cy="80" r="70" fill="#ffffff" stroke="#dbe4f0" stroke-width="1.5" />
                <line x1="80" y1="14" x2="80" y2="24" stroke="#002dbb" stroke-width="3.5" stroke-linecap="round" />
                <line x1="146" y1="80" x2="136" y2="80" stroke="#002dbb" stroke-width="3.5" stroke-linecap="round" />
                <line x1="80" y1="146" x2="80" y2="136" stroke="#002dbb" stroke-width="3.5" stroke-linecap="round" />
                <line x1="14" y1="80" x2="24" y2="80" stroke="#002dbb" stroke-width="3.5" stroke-linecap="round" />
                <line id="analogHourHand" x1="80" y1="80" x2="80" y2="46" stroke="#00174f" stroke-width="4.5"
                  stroke-linecap="round" />
                <line id="analogMinHand" x1="80" y1="80" x2="80" y2="32" stroke="#002dbb" stroke-width="3"
                  stroke-linecap="round" />
                <line id="analogSecHand" x1="80" y1="88" x2="80" y2="22" stroke="#dc2626" stroke-width="1.5"
                  stroke-linecap="round" />
                <circle cx="80" cy="80" r="4.5" fill="#dc2626" stroke="#ffffff" stroke-width="1.5" />
              </svg>
            </div>
            <div id="digitalClockLive"
              style="font-family:'Consolas', monospace; font-size:22px; font-weight:900; color:#002dbb; letter-spacing:1px; line-height:1.2;">
              --:--:--.<small style="font-size:15px; color:#5a6e8c;">000</small> WIB</div>
            <div id="digitalDateLive" style="font-size:11px; font-weight:700; color:#5a6e8c; margin-top:4px;">-</div>
          </div>

          <!-- CARD WIDGET: KALENDER BULAN INI & FILTER TANGGAL -->
          <div class="card" style="padding:18px;">
            <div
              style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px;">
              <div class="card-title" style="margin-bottom:0;"><i class="fas fa-calendar-alt text-blue"></i> Kalender
                &amp; Filter Tanggal</div>
              <span id="calActiveMonthBadge"
              style="background:#fef08a !important; color:#854d0e !important; font-weight:800; font-size:11px; padding:4px 10px; border-radius:8px; border:1.5px solid #facc15 !important; box-shadow:0 2px 6px rgba(234, 179, 8, 0.25);"><i
                class="fas fa-sun" style="color:#d97706;"></i> <span id="calMonthTitle">Bulan Berjalan</span></span>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
              <button type="button" class="btn btn-outline btn-sm" onclick="changeCalMonth(-1)"><i
                class="fas fa-chevron-left"></i></button>
              <b id="calNavLabel" style="font-size:12px; color:#00174f;">-</b>
              <button type="button" class="btn btn-outline btn-sm" onclick="changeCalMonth(1)"><i
                class="fas fa-chevron-right"></i></button>
            </div>
            <div
              style="display:grid; grid-template-columns:repeat(7, 1fr); gap:4px; text-align:center; font-size:10px; font-weight:800; color:#002dbb; margin-bottom:6px;">
              <span
              style="color:#dc2626;">Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span
              style="color:#059669;">Sab</span>
            </div>
            <div id="calDaysGrid" style="display:grid; grid-template-columns:repeat(7, 1fr); gap:4px; text-align:center;">
            </div>
            <div id="calFilterBanner"
              style="display:none; margin-top:10px; padding:8px 12px; background:#fef2f2 !important; border:1.5px solid #fca5a5 !important; border-radius:8px; font-size:11px; color:#991b1b !important; justify-content:space-between; align-items:center;">
              <span><i class="fas fa-filter text-danger"></i> Memfilter data tanggal: <b
                id="calSelectedDateTxt">-</b></span>
              <button type="button" class="btn btn-danger btn-sm" style="padding:2px 8px; font-size:9px;"
                onclick="clearDateFilter()"><i class="fas fa-xmark"></i> Hapus Filter</button>
            </div>
          </div>
        </div>

        <div class="grid grid-3" style="margin-bottom:20px;">
          <div class="card">
            <div class="card-title"><i class="fas fa-ranking-star"></i> Top 5 User (Volume TRX)</div>
            <div class="card-sub">Berdasarkan nilai transaksi berhasul</div>
            <div id="topUsersList">
              <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat...</div>
            </div>
          </div>
          <div class="card">
            <div class="card-title"><i class="fas fa-fire"></i> Top 5 Produk Terlaris</div>
            <div class="card-sub">Produk dengan transaksi berhasil terbanyak</div>
            <div id="topProductsList">
              <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat...</div>
            </div>
          </div>
          <div class="card">
            <div class="card-title"><i class="fas fa-satellite-dish"></i> Live Activity Feed</div>
            <div class="card-sub">Aktivitas terbaru sistem (auto refresh)</div>
            <div id="liveFeed" class="scrollbox">
              <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat...</div>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= TAB INDUK: NOTIFIKASI ================= -->
      <div id="tabNotifikasi" style="display:none;">
        <div class="sub-group-bar" id="notifSubNav">
          <button type="button" class="sub-group-btn active" data-sub="verify"
            onclick="switchNotifSub('verify')"><i class="fas fa-user-check text-success"></i> Verifikasi Akun
            <span class="tab-badge" id="badgeVerify" style="display:none;">0</span></button>
          <button type="button" class="sub-group-btn" data-sub="topup"
            onclick="switchNotifSub('topup')"><i class="fas fa-wallet text-blue"></i> Topup Saldo
            <span class="tab-badge" id="badgeTopup" style="display:none;">0</span></button>
          <button type="button" class="sub-group-btn" data-sub="preorder"
            onclick="switchNotifSub('preorder')"><i class="fas fa-clock text-warn"></i> Pre-Order XLA
            <span class="tab-badge" id="badgePreorder" style="display:none;">0</span></button>
          <button type="button" class="sub-group-btn" data-sub="emergency"
            onclick="switchNotifSub('emergency')"><i class="fas fa-truck-medical text-danger"></i> Sistem Darurat
            <span class="tab-badge" id="badgeEmergency" style="display:none;">0</span></button>
        </div>
      </div>

      <!-- ================= TAB INDUK: DATA TRANSAKSI ================= -->
      <div id="tabDatatransaksi" style="display:none;">
        <div class="sub-group-bar" id="trxDataSubNav">
          <button type="button" class="sub-group-btn active" data-sub="trx"
            onclick="switchDataTrxSub('trx')"><i class="fas fa-list-check text-blue"></i> Transaksi &amp; Tracking
            <span class="tab-badge" id="badgeTrx" style="display:none;">0</span></button>
          <button type="button" class="sub-group-btn" data-sub="audit"
            onclick="switchDataTrxSub('audit')"><i class="fas fa-clipboard-check text-purple"></i> Audit Saldo User</button>
        </div>
      </div>

      <!-- ================= TAB: VERIFIKASI AKUN ================= -->
      <div id="tabVerify" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-user-check text-success"></i> Verifikasi
                Akun & Penerbitan API Key</div>
              <div class="card-sub" style="margin-bottom:0;">Persetujuan pendaftaran mitra. Akun yang diverifikasi
                otomatis diterbitkan API Key dan dibuka akses transaksinya.</div>
            </div>
            <button class="btn btn-outline btn-sm" onclick="refreshAllData(true)"><i class="fas fa-rotate"></i> Segarkan
              Data</button>
          </div>

          <div class="grid grid-3" style="margin-bottom:14px;">
            <div class="stat-mini"><b id="vfStatTotal">0</b><small>Total Member</small></div>
            <div class="stat-mini"><b class="text-danger" id="vfStatPending">0</b><small>Menunggu Verifikasi
                (Pending)</small></div>
            <div class="stat-mini"><b class="text-success" id="vfStatVerified">0</b><small>Terverifikasi (API Key
                Aktif)</small></div>
          </div>

          <div class="toolbar">
            <div class="fg grow"><label>Cari Akun (Username / Email / WA / ID)</label>
              <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="verifySearch"
                  placeholder="Ketik nama / no wa untuk mencari..." oninput="verifyPage=1;renderVerifyTable()"></div>
            </div>
            <div class="fg"><label>Status Verifikasi</label><select id="verifyStatusFilter"
                onchange="verifyPage=1;renderVerifyTable()">
                <option value="">Semua Status</option>
                <option value="unverified" selected>Menunggu Verifikasi (Pending)</option>
                <option value="verified">Sudah Diverifikasi</option>
              </select></div>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Member</th>
                  <th>Kontak</th>
                  <th>Tipe & Saldo</th>
                  <th>Waktu Daftar</th>
                  <th>Status</th>
                  <th>API Key</th>
                  <th style="min-width:210px;">Aksi Verifikasi</th>
                </tr>
              </thead>
              <tbody id="verifyTableBody">
                <tr>
                  <td colspan="7" class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat daftar verifikasi...</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="count-info"><span id="verifyCountInfo">-</span></div>
          <div class="pagination" id="verifyPagination"></div>
        </div>
      </div>

      <!-- ================= TAB: USERS ================= -->
      <div id="tabUsers" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-users-gear"></i> Manajemen User</div>
              <div class="card-sub" style="margin-bottom:0;">Kelola seluruh user: detail, saldo, markup, API key, blokir,
                impor/ekspor</div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button class="btn btn-success btn-sm" onclick="openAddUserModal()"><i class="fas fa-user-plus"></i> Tambah
                User</button>
              <button class="btn btn-purple btn-sm" onclick="openImportModal()"><i class="fas fa-file-import"></i> Impor
                CSV</button>
              <button class="btn btn-outline btn-sm" onclick="exportUsersCSV()"><i class="fas fa-file-export"></i> Ekspor
                CSV</button>
            </div>
          </div>

          <div class="toolbar">
            <div class="fg grow"><label>Cari User (username / email / WA / API key)</label>
              <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="userSearch"
                  placeholder="Ketik untuk mencari... (tekan / )" oninput="userPage=1;renderUsersTable()"></div>
            </div>
            <div class="fg"><label>Role</label><select id="userRoleFilter" onchange="userPage=1;renderUsersTable()">
                <option value="">Semua Role</option>
                <option value="admin">Admin</option>
                <option value="user">User</option>
              </select></div>
            <div class="fg"><label>Status</label><select id="userStatusFilter" onchange="userPage=1;renderUsersTable()">
                <option value="">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="blocked">Diblokir</option>
              </select></div>
            <div class="fg"><label>Urutkan</label><select id="userSortBy" onchange="renderUsersTable()">
                <option value="topup_desc" selected>Topup Terbanyak</option>
                <option value="username_asc">Username A-Z</option>

                <option value="username_desc">Username Z-A</option>
                <option value="saldo_desc">Saldo Terbesar</option>
                <option value="saldo_asc">Saldo Terkecil</option>
                <option value="trx_desc">TRX Terbanyak</option>
                <option value="recent">Terbaru Daftar</option>
              </select></div>
          </div>

          <div class="bulk-bar" id="userBulkBar">
            <b id="userSelectedCount">0</b> user dipilih
            <button class="btn btn-danger btn-sm" onclick="bulkUserAction('block')"><i class="fas fa-ban"></i> Blokir
              Massal</button>
            <button class="btn btn-success btn-sm" onclick="bulkUserAction('unblock')"><i class="fas fa-unlock"></i> Buka
              Blokir
              Massal</button>
            <button class="btn btn-purple btn-sm" onclick="openBulkMarkupModal()"><i class="fas fa-percent"></i> Set
              Markup
              Massal</button>
            <button class="btn btn-danger btn-sm" onclick="bulkUserAction('delete')"><i class="fas fa-trash"></i> Hapus
              Massal</button>
            <button class="btn btn-outline btn-sm" onclick="clearUserSelection()" style="margin-left:auto;"><i
              class="fas fa-xmark"></i> Batal Pilih</button>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th style="width:28px;"><input type="checkbox" id="userCheckAll" onchange="toggleCheckAllUsers(this)">
                  </th>
                  <th>User</th>
                  <th>Kontak</th>
                  <th>Tipe & Role</th>
                  <th>Status</th>
                  <th>Saldo (A1 / A2 / A4)</th>
                  <th>Markup (A1/A2/A4)</th>
                  <th>IP Whitelist</th>
                  <th>Statistik</th>
                  <th style="min-width:190px;">Aksi</th>
                </tr>
              </thead>
              <tbody id="usersTableBody">
                <tr>
                  <td colspan="9" class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat data user...</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="count-info"><span id="usersCountInfo">-</span></div>
          <div class="pagination" id="usersPagination"></div>
        </div>
      </div>

      <!-- ================= TAB: TRANSAKSI ================= -->
      <div id="tabTrx" style="display:none;">
        <div class="sub-group-bar" id="trxHistorySubNav">
          <button type="button" class="sub-group-btn active" data-sub="user"
            onclick="switchTrxHistorySub('user')"><i class="fas fa-users text-blue"></i> Riwayat User</button>
          <button type="button" class="sub-group-btn" data-sub="khfy"
            onclick="switchTrxHistorySub('khfy')"><i class="fas fa-server text-purple"></i> Riwayat KHFY</button>
        </div>
        <div id="trxUserSubWrap">

          <div class="card">
            <div
              style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
              <div>
                <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-list-check"></i> Monitor & Tracking
                  Transaksi
                </div>
                <div class="card-sub" style="margin-bottom:0;">Pencarian akurat lintas field untuk investigasi & debugging
                  transaksi
                </div>
              </div>
              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button class="btn btn-outline btn-sm" onclick="syncAllPending()"><i class="fas fa-cloud-arrow-down"></i>
                  Sinkron
                  Semua Pending ke Pusat</button>
                <button class="btn btn-purple btn-sm" onclick="exportTrxCSV()"><i class="fas fa-file-export"></i> Ekspor
                  CSV</button>
              </div>
            </div>

            <div class="toolbar">
              <div class="fg grow"><label>Cari Global (refid h2h/pusat, user, target, SN, produk)</label>
                <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="trxSearch"
                    placeholder="Contoh: TRX_MITRA_9901 atau 0812xxxx atau SN..." oninput="trxPage=1;renderTrxTable()">
                </div>
              </div>
              <div class="fg"><label>Status</label><select id="trxStatusFilter" onchange="trxPage=1;renderTrxTable()">
                  <option value="">Semua</option>
                  <option value="BERHASIL">BERHASIL</option>
                  <option value="GAGAL">GAGAL</option>
                  <option value="PENDING">PENDING</option>
                </select></div>
              <div class="fg"><label>User</label><select id="trxUserFilter" onchange="trxPage=1;renderTrxTable()">
                  <option value="">Semua User</option>
                </select></div>
              <div class="fg"><label>Server</label><select id="trxServerFilter" onchange="trxPage=1;renderTrxTable()">
                  <option value="">Semua Server</option>
                </select></div>
              <div class="fg"><label>Dari Tanggal</label><input type="date" id="trxDateFrom"
                  onchange="trxPage=1;renderTrxTable()">
              </div>
              <div class="fg"><label>Sampai Tanggal</label><input type="date" id="trxDateTo"
                  onchange="trxPage=1;renderTrxTable()">
              </div>
              <div class="fg"><label>&nbsp;</label><label class="switch-row" style="padding:6px 10px; margin:0;"><span
                class="sw-label" style="font-size:10px;">Hanya Nyangkut</span><span class="switch"><input
                  type="checkbox" id="trxStuckOnly" onchange="trxPage=1;renderTrxTable()"><span
                  class="slider"></span></span></label>
              </div>
              <div class="fg"><label>&nbsp;</label><button class="btn btn-outline btn-sm" onclick="resetTrxFilter()"><i
                class="fas fa-filter-circle-xmark"></i> Reset</button></div>
            </div>

            <div class="grid grid-4" style="margin-bottom:14px;">
              <div class="stat-mini"><b class="text-success" id="trxStatTotal">0</b><small>Total Filter</small></div>
              <div class="stat-mini"><b class="text-success" id="trxStatOk">0</b><small>Berhasil</small></div>
              <div class="stat-mini"><b class="text-danger" id="trxStatFail">0</b><small>Gagal</small></div>
              <div class="stat-mini"><b class="text-warn" id="trxStatPend">0</b><small>Pending</small></div>
            </div>

            <div class="bulk-bar" id="trxBulkBar">
              <b id="trxSelectedCount">0</b> transaksi dipilih
              <button class="btn btn-success btn-sm" onclick="bulkTrxStatus('BERHASIL')"><i class="fas fa-check"></i> Set
                BERHASIL</button>
              <button class="btn btn-danger btn-sm" onclick="bulkTrxStatus('GAGAL')"><i class="fas fa-xmark"></i> Set
                GAGAL</button>
              <button class="btn btn-danger btn-sm" onclick="bulkDeleteTrx()" style="background:#b91c1c !important;"><i
              class="fas fa-trash"></i> Hapus Riwayat</button>
              <button class="btn btn-outline btn-sm" onclick="clearTrxSelection()" style="margin-left:auto;"><i
              class="fas fa-xmark"></i> Batal</button>
            </div>

            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th style="width:28px;"><input type="checkbox" id="trxCheckAll" onchange="toggleCheckAllTrx(this)"></th>
                    <th>Waktu</th>
                    <th>User</th>
                    <th>RefID H2H</th>
                    <th>RefID Pusat</th>
                    <th>Produk / Target</th>
                    <th>Server</th>
                    <th>Harga</th>
                    <th>Status</th>
                    <th style="min-width:210px;">Aksi</th>
                  </tr>
                </thead>
                <tbody id="trxTableBody">
                  <tr>
                    <td colspan="10" class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat transaksi...</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div class="count-info"><span id="trxCountInfo">-</span><span id="trxOmzetInfo"></span></div>
            <div class="pagination" id="trxPagination"></div>
          </div>
        </div>
        <div id="khfyHistorySubWrap" style="display:none;">
          <div class="card">
            <div
              style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
              <div>
                <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-server text-purple"></i> Riwayat Transaksi
                  Pusat
                  KHFY (API 1)</div>
                <div class="card-sub" style="margin-bottom:0;">Data riwayat transaksi langsung dari server pusat KHFY menggunakan
                  token sesi profil aktif.</div>
              </div>
              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="button" class="btn btn-primary btn-sm"
                  onclick="loadKhfyCenterHistory(true)"><i class="fas fa-rotate"></i> Segarkan Riwayat KHFY</button>
              </div>
            </div>

            <div class="toolbar">
              <div class="fg grow"><label>Cari (TrxID / Nomor Tujuan / Kode Produk / SN)</label>
                <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="khfyHistSearch"
                    placeholder="Ketik TrxID, nomor tujuan, XLA77, SN..." oninput="renderKhfyCenterHistory()"></div>
              </div>
              <div class="fg"><label>Status</label>
                <select id="khfyHistStatusFilter" onchange="renderKhfyCenterHistory()">
                  <option value="">Semua Status</option>
                  <option value="SUKSES">SUKSES</option>
                  <option value="GAGAL">GAGAL</option>
                  <option value="PENDING">PENDING</option>
                </select>
              </div>
              <div class="fg"><label>Dari Tanggal</label><input type="date" id="khfyHistStartDate"
                  onchange="loadKhfyCenterHistory(false)"></div>
              <div class="fg"><label>Sampai Tanggal</label><input type="date" id="khfyHistLastDate"
                  onchange="loadKhfyCenterHistory(false)"></div>
              <div class="fg"><label>&nbsp;</label><button type="button" class="btn btn-outline btn-sm"
                  onclick="resetKhfyHistoryFilter()"><i class="fas fa-filter-circle-xmark"></i> Reset</button></div>
            </div>

            <div class="grid grid-4" style="margin-bottom:14px;">
              <div class="stat-mini"><b class="text-blue" id="khfyHistStatTotal">0</b><small>Total Riwayat</small></div>
              <div class="stat-mini"><b class="text-success" id="khfyHistStatOk">0</b><small>Sukses</small></div>
              <div class="stat-mini"><b class="text-danger" id="khfyHistStatFail">0</b><small>Gagal</small></div>
              <div class="stat-mini"><b class="text-purple" id="khfyHistStatOmzet">Rp 0</b><small>Total Nilai Sukses</small></div>
            </div>

            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>TrxID</th>
                    <th>Nomor Tujuan</th>
                    <th>Kode Produk</th>
                    <th>Waktu</th>
                    <th>Harga</th>
                    <th>Saldo Awal</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                  </tr>
                </thead>
                <tbody id="khfyHistTableBody">
                  <tr>
                    <td colspan="8" class="empty"><i class="fas fa-server"></i> Klik tab Riwayat KHFY untuk memuat data pusat...
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div class="count-info">
              <span id="khfyHistCountInfo">-</span><span id="khfyHistTokenInfo" class="mono" style="font-size:9.5px;"></span>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= TAB: AUDIT SALDO ================= -->

      <div id="tabAudit" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-clipboard-check"></i> Audit Saldo &amp;
                Transaksi User</div>
              <div class="card-sub" style="margin-bottom:0;">Pilih user untuk melihat catatan saldo berantai: saldo awal
                &rarr;
                mutasi &rarr; saldo akhir pada setiap pembelian, refund, dan topup.</div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button class="btn btn-outline btn-sm" onclick="loadAuditData(true)"><i class="fas fa-rotate-right"></i>
                Muat
                Ulang</button>
              <button class="btn btn-purple btn-sm" onclick="exportAuditCSV()"><i class="fas fa-file-export"></i> Ekspor
                CSV</button>
            </div>
          </div>

          <div class="toolbar">
            <div class="fg grow"><label>Cari User</label>
              <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="auditUserSearch"
                  placeholder="Ketik username / nomor WA / ID user..." oninput="renderAuditUserOptions()"></div>
            </div>
            <div class="fg grow"><label>User Yang Mau Di-Audit</label>
              <select id="auditUserSelect" onchange="auditPage=1; loadAuditData()">

                <option value="">-- Pilih User --</option>
              </select>
            </div>
            <div class="fg"><label>Urutan</label>
              <select id="auditSortOrder" onchange="renderAuditLedger()">
                <option value="asc">Terlama &rarr; Terbaru (rantai)</option>
                <option value="desc">Terbaru &rarr; Terlama</option>
              </select>
            </div>
            <div class="fg"><label>Tampilan</label>
              <select id="auditViewMode" onchange="renderAuditLedger()">
                <option value="table">Tabel Detail</option>
                <option value="simple">Baris Sederhana</option>
              </select>
            </div>
          </div>

          <!-- ===== BANNER WAJIB PILIH USER ===== -->
          <div class="banner banner-danger" id="auditSelectMandatoryBanner"
            style="margin-top:14px; display:flex; align-items:center; gap:10px;">
            <i class="fas fa-hand-point-up" style="font-size:18px;"></i>
            <div style="flex:1;"><b>WAJIB MEMILIH USER:</b> Silakan pilih salah satu user pada menu pilihan di atas untuk
              membuka
              buku besar dan melakukan audit saldo.</div>
          </div>
          <!-- ===== SALDO SAAT INI (MENCOLOK) ===== -->
          <div id="auditSaldoBox" style="display:none;">
            <div class="audit-hero">
              <div style="flex:1; min-width:220px;">
                <div class="audit-hero-label"><i class="fas fa-wallet"></i> SALDO SAAT INI &mdash;
                  <span id="auditUserName">-</span>
                </div>
                <div class="audit-hero-value" id="auditSaldoNow">Rp 0</div>
                <div class="audit-hero-meta" id="auditUserMeta">-</div>
              </div>
              <div class="audit-hero-stats">
                <div class="audit-mini"><small>Saldo Akhir Tercatat</small><b id="auditSaldoTercatat">Rp 0</b></div>
                <div class="audit-mini"><small>Total Saldo Masuk</small><b id="auditTotalMasuk" style="color:#6ee7b7;">Rp
                  0</b>
                </div>
                <div class="audit-mini"><small>Total Saldo Keluar</small><b id="auditTotalKeluar"
                  style="color:#fca5a5;">Rp 0</b>
                </div>
                <div class="audit-mini"><small>Jumlah Entri</small><b id="auditTotalEntri">0</b></div>
              </div>
            </div>
            <div class="banner banner-danger" id="auditChainBanner" style="display:none; margin-top:14px;">
              <i class="fas fa-link-slash" style="font-size:16px;"></i>
              <div style="flex:1;">Ditemukan <b id="auditChainCount">0</b> titik rantai saldo yang <b>TIDAK SAMBUNG</b>.
                Artinya ada perubahan saldo yang tidak tercatat (misalnya sebelum fitur audit aktif atau lewat jalur
                lain).</div>
            </div>
            <div class="banner banner-info" id="auditEmptyBanner" style="display:none; margin-top:14px;">
              <i class="fas fa-circle-info" style="font-size:16px;"></i>
              <div style="flex:1;">User ini <b>belum memiliki catatan saldo</b>. Entri baru akan otomatis tercatat begitu
                user
                melakukan
                transaksi, refund, topup, atau penyesuaian saldo.</div>
            </div>
          </div>
        </div>

        <div class="card" id="auditDetailCard" style="display:none;">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-diagram-project"></i> Rantai Catatan
                Saldo</div>
              <div class="card-sub" style="margin-bottom:0;">Setiap baris berkesinambungan: <b>saldo akhir</b> baris di
                atas
                menjadi <b>saldo awal</b> baris di bawahnya.</div>
            </div>
          </div>

          <div class="toolbar">
            <div class="fg grow"><label>Cari (keterangan / refid / produk / target)</label>
              <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="auditSearch"
                  placeholder="Contoh: Pulsa XL 5000 atau 123456" oninput="auditPage=1;renderAuditLedger()"></div>
            </div>
            <div class="fg"><label>Jenis</label><select id="auditJenisFilter" onchange="auditPage=1;renderAuditLedger()">
                <option value="">Semua Jenis</option>
                <option value="PEMBELIAN">Pembelian</option>
                <option value="REFUND">Refund</option>
                <option value="TOPUP">Topup</option>
                <option value="PENYESUAIAN">Penyesuaian Admin</option>
                <option value="SALDO_AWAL">Saldo Awal</option>
              </select></div>
            <div class="fg"><label>Server / API</label><select id="auditServerFilter" onchange="auditPage=1;renderAuditLedger()">
                <option value="">Semua API / Server</option>
                <option value="api1">API 1 (AkrabStable - XL Akrab)</option>
                <option value="api2">API 2 (KaJe Store - Akrab V2)</option>
                <option value="api4">API 4 (OkeConnect - PPOB)</option>
                <option value="topup">Topup Saldo</option>
                <option value="paneladmin">Panel Admin</option>
              </select></div>
            <div class="fg"><label>Status</label><select id="auditStatusFilter" onchange="auditPage=1;renderAuditLedger()">
                <option value="">Semua Status</option>
                <option value="BERHASIL">BERHASIL</option>
                <option value="GAGAL">GAGAL</option>
                <option value="PENDING">PENDING</option>
              </select></div>
            <div class="fg"><label>Bulan</label><input type="month" id="auditMonthFilter"
                onchange="auditPage=1;renderAuditLedger()"></div>

            <div class="fg"><label>&nbsp;</label><button class="btn btn-outline btn-sm" onclick="resetAuditFilter()"><i
                class="fas fa-filter-circle-xmark"></i> Reset</button></div>
          </div>

          <div class="grid grid-4" style="margin-bottom:14px;">
            <div class="stat-mini"><b id="auditStatPembelian">0</b><small>Pembelian</small></div>
            <div class="stat-mini"><b class="text-warn" id="auditStatRefund">0</b><small>Refund</small></div>
            <div class="stat-mini"><b class="text-success" id="auditStatTopup">0</b><small>Topup</small></div>
            <div class="stat-mini"><b class="text-danger" id="auditStatAdjust">0</b><small>Penyesuaian</small></div>
          </div>

          <div class="table-wrap" id="auditTableWrap">
            <table id="auditTable">
              <thead>
                <tr>
                  <th style="width:38px;">#</th>
                  <th>Tanggal & Jam</th>
                  <th>Username</th>
                  <th>Kode Produk</th>
                  <th>Harga / Mutasi</th>
                  <th>Info Saldo</th>
                  <th>Status</th>
                </tr>
              </thead>

              <tbody id="auditTableBody">
                <tr>
                  <td colspan="7" class="empty"><i class="fas fa-clipboard-check"></i>Pilih user terlebih dahulu</td>

                </tr>
              </tbody>
            </table>
          </div>

          <div id="auditSimpleWrap" style="display:none;"></div>

          <div class="count-info"><span id="auditCountInfo">-</span><span id="auditSaldoInfo"></span></div>
          <div class="pagination" id="auditPagination"></div>
        </div>
      </div>

      <!-- ================= TAB: DEBUG CENTER ================= -->
      <div id="tabDebug" style="display:none;">

        <!-- WEBHOOK INBOUND & RELAY MONITOR -->
        <div class="card"
          style="border: 1px solid rgba(139, 92, 246, 0.4); background: linear-gradient(180deg, rgba(20, 25, 45, 0.95) 0%, rgba(13, 17, 34, 0.95) 100%); margin-bottom: 20px;">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-tower-broadcast text-purple"></i>
                Webhook Monitor & Debugger (OkeConnect & Relay Reseller)</div>
              <div class="card-sub" style="margin-bottom:0;">Memantau laporan webhook masuk secara realtime dari server
                pusat OkeConnect, auto-update transaksi user offline, dan status relay ke reseller.</div>
            </div>
            <div style="display:flex; gap:8px;">
              <button class="btn btn-outline btn-sm" onclick="loadWebhookLogs(true)"><i class="fas fa-rotate"></i> Muat
                Ulang</button>
              <button class="btn btn-danger btn-sm" onclick="clearWebhookLogs()"><i class="fas fa-trash"></i> Bersihkan
                Log</button>
            </div>
          </div>
          <div class="table-wrap" style="max-height:360px; overflow-y:auto;">
            <table>
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>IP Pengirim</th>
                  <th>RefID Pusat</th>
                  <th>RefID H2H</th>
                  <th>User</th>
                  <th>Status</th>
                  <th>SN</th>
                  <th>Relay Reseller</th>
                  <th>Pesan / Raw</th>
                </tr>
              </thead>
              <tbody id="webhookLogTableBody">
                <tr>
                  <td colspan="9" class="empty"><i class="fas fa-tower-broadcast"></i> Belum ada aktivitas webhook masuk
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="grid grid-4" style="margin-bottom:20px;">
          <div class="kpi kpi-yellow"><small>TRX Nyangkut <i class="fas fa-hourglass-half"></i></small>
            <h3 id="dbgStuckCount">0</h3><i class="fas fa-hourglass-half kpi-icon"></i>
          </div>
          <div class="kpi kpi-red"><small>Anomali Terdeteksi <i class="fas fa-triangle-exclamation"></i></small>
            <h3 id="dbgAnomalyCount">0</h3><i class="fas fa-triangle-exclamation kpi-icon"></i>
          </div>
          <div class="kpi kpi-blue"><b> </b><small>Error Runtime <i class="fas fa-bug"></i></small>
            <h3 id="dbgErrorCount">0</h3><i class="fas fa-bug kpi-icon"></i>
          </div>
          <div class="kpi kpi-green"><small>Skor Kesehatan <i class="fas fa-heart-pulse"></i></small>
            <h3 id="dbgHealthScore">-</h3><i class="fas fa-heart-pulse kpi-icon"></i>
          </div>
        </div>

        <div class="grid grid-2">
          <div class="card">
            <div class="card-title"><i class="fas fa-hourglass-half"></i> Deteksi Transaksi Nyangkut</div>
            <div class="card-sub">PENDING melewati batas waktu normal (atur di Pengaturan, default
              <span id="dbgStuckMinInfo">30</span> menit) — penyebab utama komplain user
            </div>
            <div style="display:flex; gap:8px; margin-bottom:12px; flex-wrap:wrap;">
              <button class="btn btn-warning btn-sm" onclick="renderStuckList()"><i class="fas fa-rotate"></i> Scan
                Ulang</button>
              <button class="btn btn-outline btn-sm" onclick="autoResolveStuck()"><i
                class="fas fa-wand-magic-sparkles"></i>
                Auto-Resolve (Tandai GAGAL + Info)</button>
            </div>
            <div id="stuckList" class="scrollbox">
              <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat...</div>
            </div>
          </div>
          <div class="card">
            <div class="card-title"><i class="fas fa-triangle-exclamation"></i> Scanner Anomali Data</div>
            <div class="card-sub">BERHASIL tanpa SN, harga 0, refid duplikat, timestamp aneh, GAGAL dengan SN</div>
            <div style="display:flex; gap:8px; margin-bottom:12px; flex-wrap:wrap;">
              <button class="btn btn-danger btn-sm" onclick="renderAnomalyList()"><i
                class="fas fa-magnifying-glass-chart"></i>
                Scan Anomali</button>
            </div>
            <div id="anomalyList" class="scrollbox">
              <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat...</div>
            </div>
          </div>
        </div>

        <div class="grid grid-2">
          <div class="card">
            <div class="card-title"><i class="fas fa-heart-pulse"></i> Health Checker Endpoint</div>
            <div class="card-sub">Uji konektivitas & latensi seluruh endpoint backend secara langsung</div>
            <button class="btn btn-success btn-sm" onclick="runHealthCheck()"><i class="fas fa-play"></i> Jalankan Health
              Check</button>
            <div class="health-grid" id="healthGrid" style="margin-top:12px;">
              <div class="empty" style="grid-column:1/-1;"><i class="fas fa-network-wired"></i> Belum ada hasil — klik
                Jalankan
                Health Check</div>
            </div>
          </div>
          <div class="card">
            <div class="card-title"><i class="fas fa-terminal"></i> API Tester (Raw Request)</div>
            <div class="card-sub">Kirim request custom ke backend & lihat respon mentah untuk debugging endpoint</div>
            <div class="toolbar" style="margin-bottom:10px;">
              <div class="fg"><label>Method</label><select id="apiTestMethod" style="min-width:90px;">
                  <option>GET</option>
                  <option>POST</option>
                </select></div>
              <div class="fg grow"><label>URL / Action</label><input type="text" id="apiTestUrl"
                  placeholder="action=list_users atau URL lengkap"></div>
            </div>
            <div class="form-group"><label>Body JSON (khusus POST)</label><textarea id="apiTestBody" rows="3"
                placeholder='{"action":"...", "session_token":"..."}'></textarea></div>
            <button class="btn btn-purple btn-sm" onclick="runApiTester()"><i class="fas fa-paper-plane"></i> Kirim
              Request</button>
            <pre id="apiTestOutput" style="margin-top:10px; display:none;"></pre>
          </div>
        </div>

        <div class="grid grid-2">
          <div class="card">
            <div class="card-title"><i class="fas fa-file-lines"></i> Console Log Internal</div>
            <div class="card-sub">Semua aktivitas panel & error runtime tertangkap di sini</div>
            <div class="toolbar" style="margin-bottom:10px;">
              <div class="fg"><label>Level</label><select id="logFilterLevel" onchange="renderLogConsole()">
                  <option value="">Semua</option>
                  <option>INFO</option>
                  <option>OK</option>
                  <option>WARN</option>
                  <option>ERROR</option>
                  <option>DEBUG</option>
                </select></div>
              <div class="fg grow"><label>Cari Log</label><input type="text" id="logSearch" placeholder="kata kunci..."
                  oninput="renderLogConsole()"></div>
              <div class="fg"><label>&nbsp;</label><button class="btn btn-outline btn-sm" onclick="exportLogs()"><i
                  class="fas fa-download"></i> Ekspor</button></div>
              <div class="fg"><label>&nbsp;</label><button class="btn btn-danger btn-sm" onclick="clearLogs()"><i
                  class="fas fa-trash"></i> Bersihkan</button></div>
            </div>
            <div class="log-console" id="logConsole">
              <div class="empty" style="color:#64748b;">Belum ada log...</div>
            </div>
          </div>
          <div class="card">
            <div class="card-title"><i class="fas fa-user-clock"></i> Audit Trail Admin</div>
            <div class="card-sub">Jejak semua aksi admin (persisten di browser ini)</div>
            <div class="toolbar" style="margin-bottom:10px;">
              <div class="fg grow"><label>Cari Audit</label><input type="text" id="auditSearch" placeholder="kata kunci..."
                  oninput="renderAuditTrail()"></div>
              <div class="fg"><label>&nbsp;</label><button class="btn btn-outline btn-sm" onclick="exportAudit()"><i
                  class="fas fa-download"></i> Ekspor</button></div>
              <div class="fg"><label>&nbsp;</label><button class="btn btn-danger btn-sm" onclick="clearAudit()"><i
                  class="fas fa-trash"></i> Bersihkan</button></div>
            </div>
            <div class="scrollbox" id="auditTrail">
              <div class="empty"><i class="fas fa-scroll"></i> Belum ada aktivitas admin...</div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-title"><i class="fas fa-microchip"></i> Informasi Sistem & Lingkungan</div>
          <div class="grid grid-2">
            <div class="kv" id="sysInfoBox">
              <div class="k">Memuat...</div>
            </div>
            <div>
              <div class="card-sub" style="margin-bottom:8px;">Diagnostik penyebab umum sistem nyangkut:</div>
              <div id="diagBox"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= TAB: TOPUP ================= -->
      <div id="tabTopup" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-wallet"></i> Manajemen Topup Saldo</div>
              <div class="card-sub" style="margin-bottom:0;">Verifikasi pembayaran QRIS manual + deteksi topup pending
                basi</div>
            </div>
            <button class="btn btn-purple btn-sm" onclick="exportTopupCSV()"><i class="fas fa-file-export"></i> Ekspor
              CSV</button>
          </div>
          <div class="toolbar">
            <div class="fg grow"><label>Cari Topup (username / ID)</label>
              <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="topupSearch"
                  placeholder="Ketik untuk mencari..." oninput="topupPage=1;renderTopupTable()"></div>
            </div>
            <div class="fg"><label>Status</label><select id="topupStatusFilter" onchange="topupPage=1;renderTopupTable()">
                <option value="PENDING" selected>PENDING</option>
                <option value="">Semua Status</option>
                <option value="BERHASIL">BERHASIL</option>
                <option value="GAGAL">GAGAL</option>
                <option value="EXPIRED">EXPIRED / BASI</option>
              </select></div>
          </div>
          <div class="grid grid-4" style="margin-bottom:14px;">
            <div class="stat-mini"><b id="tpStatTotal">0</b><small>Total Data</small></div>
            <div class="stat-mini"><b class="text-warn" id="tpStatPend">0</b><small>Pending</small></div>
            <div class="stat-mini"><b class="text-success" id="tpStatOk">0</b><small>Berhasil (Rp)</small></div>
            <div class="stat-mini"><b class="text-danger" id="tpStatStale">0</b><small>Pending Basi >1 Jam</small></div>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>User</th>
                  <th>ID Topup</th>
                  <th>Nominal</th>
                  <th>Umur</th>
                  <th>Status</th>
                  <th style="min-width:150px;">Aksi</th>
                </tr>
              </thead>
              <tbody id="topupTableBody">
                <tr>
                  <td colspan="7" class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat topup...</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="count-info"><span id="topupCountInfo">-</span></div>
          <div class="pagination" id="topupPagination"></div>
        </div>
      </div>

      <!-- ================= TAB: PRE-ORDER AKRAB FRESH ================= -->
      <div id="tabPreorder" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-clock text-warn"></i> Manajemen Antrean
                Pre-Order Akrab Fresh (XLA)</div>
              <div class="card-sub" style="margin-bottom:0;">Eksekusi antrean FIFO (terlama di atas), live Box SN dari
                pusat, dan proteksi anti-double run.</div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button class="btn btn-outline btn-sm" onclick="loadAdminPreorders(true)"><i class="fas fa-rotate"></i>
                Segarkan Data</button>
            </div>
          </div>

          <div class="toolbar">
            <div class="fg"><label>Filter Tanggal Pesanan</label>
              <input type="date" id="poFilterDate" onchange="loadAdminPreorders(false)">
            </div>
            <div class="fg"><label>&nbsp;</label>
              <button type="button" class="btn btn-outline btn-sm"
                onclick="document.getElementById('poFilterDate').value=''; loadAdminPreorders(false);"
                title="Tampilkan semua tanggal antrean"><i class="fas fa-calendar-days"></i> Semua Tanggal</button>
            </div>
            <div class="fg grow"><label>Cari Antrean (User / Tujuan / Kode / RefID)</label>
              <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="poSearchInput"
                  placeholder="Cari antrean..." oninput="renderPreordersView()"></div>
            </div>
          </div>

          <!-- SUB-TAB INTERNAL PRE-ORDER -->
          <div style="display:flex; gap:8px; margin-bottom:14px; border-bottom:1.5px solid #bfdbfe; padding-bottom:10px;">
            <button class="btn btn-sm btn-warning" id="poSubTabPending" onclick="switchPoSubTab('PENDING')"><i
              class="fas fa-hourglass-half"></i> Antrean Pending (<span id="poCountPending">0</span>)</button>
            <button class="btn btn-sm btn-outline" id="poSubTabSukses" onclick="switchPoSubTab('BERHASIL')"><i
              class="fas fa-circle-check text-success"></i> Pre-Order Sukses (<span
              id="poCountSuccess">0</span>)</button>
            <button class="btn btn-sm btn-outline" id="poSubTabBatal" onclick="switchPoSubTab('GAGAL')"><i
              class="fas fa-ban text-danger"></i> Dibatalkan / Refund (<span id="poCountFailed">0</span>)</button>
          </div>

          <div id="poCardContainer" style="display:flex; flex-direction:column; gap:12px;">
            <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat antrean Pre-Order...</div>
          </div>
        </div>
      </div>

      <!-- ================= TAB: SISTEM DARURAT & HIT ULANG (EMERGENCY QUEUE) ================= -->
      <div id="tabEmergency" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-truck-medical text-danger"></i> Sistem Darurat
                &amp; Antrean Saldo Pusat Kosong</div>
              <div class="card-sub" style="margin-bottom:0;">Tahan transaksi di PENDING saat saldo upstream kosong, lalu lakukan
                Hit Ulang (Retry) otomatis ke server pusat tanpa bentrok antar-API.</div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button class="btn btn-warning btn-sm" id="btnMassRetryEmergency"
                onclick="massRetryEmergency()"><i class="fas fa-arrows-rotate"></i> Hit Ulang Semua Pending</button>
              <button class="btn btn-outline btn-sm" onclick="loadEmergencyAdmin(true)"><i class="fas fa-rotate"></i> Segarkan
                Data</button>
            </div>
          </div>

          <!-- SAKLAR KONTROL SISTEM DARURAT -->
          <div class="card"
            style="background:#eff6ff !important; border:1.5px solid #bfdbfe !important; margin-bottom:14px; padding:14px;">
            <div
              style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
              <div style="display:flex; align-items:center; gap:8px;">
                <i class="fas fa-power-off text-danger" style="font-size:18px;"></i>
                <div>
                  <b style="font-size:12.5px; color:#00174f;">Saklar Interceptor Darurat Saldo Upstream</b>
                  <small class="text-sub" style="display:block;">Bila ON, pesanan yang gagal akibat saldo pusat habis tidak
                    langsung ditolak/refund, melainkan ditahan di status PENDING antrean darurat.</small>
                </div>
              </div>
              <div style="display:flex; align-items:center; gap:10px;">
                <span id="emgSwitchBadge" class="badge badge-fail" style="font-size:10px; padding:4px 10px;">NONAKTIF (OFF)</span>
                <label class="switch" style="margin:0;"><input type="checkbox" id="emgSwitchInput"
                    onchange="toggleEmergencyStatusAdmin(this.checked)"><span class="slider"></span></label>
              </div>
            </div>
            <div class="form-group" style="margin-bottom:6px;">
              <label><i class="fas fa-comment-dots"></i> Pesan Penahan Status Pending (Tampil di Riwayat Member saat
                Tertahan)</label>
              <div style="display:flex; gap:8px;">
                <input type="text" id="emgMessageInput"
                  placeholder="Contoh: Transaksi masih dalam proses, jika status pending terlalu lama harap hubungi admin.">
                <button type="button" class="btn btn-primary btn-sm"
                  onclick="saveEmergencyMessageAdmin()"><i class="fas fa-floppy-disk"></i> Simpan Pesan</button>
              </div>
            </div>
          </div>

          <!-- METRIK STATISTIK ANTREAN DARURAT -->
          <div class="grid grid-4" style="margin-bottom:14px;">
            <div class="stat-mini"><b id="emgStatTotal" class="text-blue">0</b><small>Total Antrean</small></div>
            <div class="stat-mini"><b id="emgStatPending" class="text-warn">0</b><small>Menunggu Hit Ulang</small></div>
            <div class="stat-mini"><b id="emgStatSuccess" class="text-success">0</b><small>Berhasil (SN Terbit)</small></div>
            <div class="stat-mini"><b id="emgStatRefunded" class="text-danger">0</b><small>Dibatalkan / Refund</small></div>
          </div>

          <!-- TOOLBAR FILTER -->
          <div class="toolbar">
            <div class="fg grow"><label>Cari Antrean (User / Tujuan / Kode Produk / RefID)</label>
              <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="emgSearchInput"
                  placeholder="Ketik kata kunci..." oninput="renderEmergencyView()"></div>
            </div>
            <div class="fg"><label>Status Antrean</label>
              <select id="emgStatusFilter" onchange="renderEmergencyView()">
                <option value="ALL">Semua Status</option>
                <option value="PENDING" selected>Menunggu Hit Ulang (Pending)</option>
                <option value="BERHASIL">Sukses (SN Resmi Terbit)</option>
                <option value="GAGAL">Gagal / Saldo Direfund</option>
              </select>
            </div>
            <div class="fg"><label>Server Asal</label>
              <select id="emgServerFilter" onchange="renderEmergencyView()">
                <option value="ALL">Semua Server (1, 2, 4)</option>
                <option value="api1">API 1 (XL Akrab / KHFY)</option>
                <option value="api2">API 2 (KaJe Store)</option>
                <option value="api4">API 4 (OkeConnect / PPOB)</option>
              </select>
            </div>
          </div>

          <!-- KONTENER DAFTAR KARTU ANTREAN DARURAT -->
          <div id="emergencyCardContainer" style="display:flex; flex-direction:column; gap:12px;">
            <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat antrean darurat...</div>
          </div>
        </div>
      </div>

      <!-- ================= TAB: RUNNING TEXT (PENGATURAN & LIVE PREVIEW) ================= -->
      <div id="tabRunningtext" style="display:none;">
        <div class="card">
          <div class="card-title"><i class="fas fa-bullhorn text-blue"></i> Pengatur Running Text Dashboard Member</div>
          <div class="card-sub">Atur teks berjalan di dashboard member (1 atau 2 baris), atur kecepatan, variasi animasi
            gerak, warna solid, atau efek berkedip pelangi.</div>

          <!-- LIVE PREVIEW REALTIME INTERAKTIF -->
          <div class="rt-preview-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
              <span style="font-size:11px; font-weight:800; color:#38bdf8;"><i class="fas fa-eye"></i> LIVE PREVIEW
              (Simulasi Tampilan di Layar Member)</span>
              <span class="badge badge-success" id="rtPreviewStatusBadge">AKTIF</span>
            </div>
            <div id="rtPreviewWrap" class="rt-ticker-wrap">
              <div class="rt-ticker-inner">
                <div id="rtPreviewContent" class="rt-ticker-content rt-anim-scroll-left">
                  <span class="rt-line" id="rtPrevLine1">Selamat datang di dompul.shop - Solusi Layanan H2H XL Akrab & PPOB
                  Terpercaya</span>
                  <span class="rt-line" id="rtPrevLine2" style="display:none;"></span>
                </div>
              </div>
            </div>
          </div>

          <div class="grid grid-2">
            <div>
              <label class="switch-row" style="margin-bottom:12px;">
                <span><span class="sw-label">Aktifkan Running Text</span>
                <div class="sw-desc">Tampilkan teks berjalan di atas kartu akun member</div>
                </span>
                <span class="switch"><input type="checkbox" id="rtEnabled" checked
                  onchange="updateRunningTextPreview()"><span class="slider"></span></span>
              </label>
              <div class="form-group">
                <label>Teks Baris 1 (Utama)</label>
                <input type="text" id="rtLine1" placeholder="Ketik pengumuman / promosi baris 1..."
                  oninput="updateRunningTextPreview()">
              </div>
              <div class="form-group">
                <label>Teks Baris 2 (Opsional - Kosongkan jika hanya 1 baris)</label>
                <input type="text" id="rtLine2" placeholder="Ketik pesan baris kedua (jika ingin 2 baris bergulir bersamaan)..."
                  oninput="updateRunningTextPreview()">
              </div>
            </div>
            <div>
              <div class="form-group">
                <label>Model Efek Warna</label>
                <select id="rtColorMode" onchange="updateRunningTextPreview()">
                  <option value="rainbow">🌈 Berkedip Pelangi (Rainbow RGB Animated Glow)</option>
                  <option value="solid">🎨 Warna Solid Bebas</option>
                </select>
              </div>
              <div class="form-group" id="rtSolidColorWrap" style="display:none;">
                <label>Pilih Warna Teks Solid</label>
                <div style="display:flex; gap:10px; align-items:center;">
                  <input type="color" id="rtTextColor" value="#38bdf8"
                    style="width:54px; height:36px; padding:2px; cursor:pointer;" oninput="updateRunningTextPreview()">
                  <input type="text" id="rtTextColorHex" value="#38bdf8" style="flex:1;"
                    oninput="document.getElementById('rtTextColor').value=this.value; updateRunningTextPreview();">
                </div>
              </div>
              <div class="form-group">
                <label>Variasi Animasi Gerak</label>
                <select id="rtAnimation" onchange="updateRunningTextPreview()">
                  <option value="scroll_left">Bergulir Halus dari Kanan ke Kiri (Default Marquee)</option>
                  <option value="scroll_right">Bergulir Halus dari Kiri ke Kanan</option>
                  <option value="pulse">Pulse Berdenyut (Tetap di Tengah & Menyala Halus)</option>
                  <option value="bounce">Bounce Melompat Lembut (Tetap di Tengah)</option>
                </select>
              </div>
              <div class="form-group">
                <label>Kecepatan Gerak: <b id="rtSpeedValTxt" style="color:#38bdf8;">16 Detik</b> (Makin kecil makin
                  cepat)</label>
                <input type="range" id="rtSpeed" min="6" max="45" value="16" style="width:100%; cursor:pointer;"
                  oninput="document.getElementById('rtSpeedValTxt').innerText = this.value + ' Detik'; updateRunningTextPreview();">
              </div>
            </div>
          </div>
          <div style="margin-top:16px;">
            <button class="btn btn-success" onclick="saveRunningTextAdmin()"><i class="fas fa-floppy-disk"></i> Simpan
              Pengaturan Running Text</button>
          </div>
        </div>
      </div>

      <!-- ================= TAB: METODE TOPUP SALDO (ON/OFF & QRIS DINAMIS) ================= -->
      <div id="tabMetodetopup" style="display:none;">
        <!-- KARTU 1: PENGATURAN UMUM, QRIS KASIR MANDIRI & BAYAR LANGSUNG -->
        <div class="card" style="margin-bottom:16px;">
          <div class="card-title"><i class="fas fa-sliders text-blue"></i> Pengaturan Topup, QRIS Kasir &amp; Bayar Langsung</div>
          <div class="card-sub">Atur minimal topup, auto-claim IndoPay, QRIS Kasir (Isi Uang) mandiri, serta fitur Bayar Langsung
            (Direct Pay) dengan fee nominal (misal 2000), persen (misal 0.6%), atau 0 (Gratis).</div>
          <div class="grid grid-2" style="gap:12px; margin-bottom:14px;">
            <div class="form-group">
              <label>Batas Minimal Topup Saldo (Rp)</label>
              <input type="number" id="cfgMinTopup" min="1000" step="1000" placeholder="20000"
                style="font-weight:800; color:#002dbb;">
            </div>
            <div>
              <label class="switch-row" style="margin-top:16px;">
                <span><span class="sw-label">Verifikasi Otomatis IndoPay (Auto-Claim)</span>
                <div class="sw-desc">1 akun IndoPay untuk seluruh pengecekan mutasi otomatis.</div></span>
                <span class="switch"><input type="checkbox" id="cfgIndoPayAutoClaim" checked><span class="slider"></span></span>
              </label>
            </div>
          </div>
          <div class="grid grid-2" style="gap:14px; margin-bottom:14px;">
            <div style="background:#ecfdf5; border:1.5px solid #a7f3d0; border-radius:12px; padding:14px;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <b style="font-size:12px; color:#047857;"><i class="fas fa-store"></i> QRIS Kasir Pelanggan (Isi Uang Mandiri)</b>
                <label class="switch" style="margin:0;"><input type="checkbox" id="cfgKasirEnabled"
                    checked><span class="slider"></span></label>
              </div>
              <div class="grid grid-2" style="gap:8px;">
                <div class="form-group"><label>Judul QRIS Kasir</label><input type="text" id="cfgKasirTitle"
                    value="QRIS Kasir Toko"></div>
                <div class="form-group"><label>Biaya Admin (0 / Rp / %)</label><input type="text" id="cfgKasirFee"
                    placeholder="0 atau 0.6% atau 1000" style="font-weight:800; color:#047857;"></div>
              </div>
              <div class="form-group" style="margin-bottom:0;"><label>Payload QRIS Statis Khusus Kasir (EMVCo)</label><textarea
                  id="cfgKasirQrisStatic" rows="3" placeholder="Kosongkan jika ingin fallback ke QRIS utama"
                  style="font-size:10px; font-family:monospace;"></textarea></div>
            </div>
            <div style="background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:12px; padding:14px;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <b style="font-size:12px; color:#002dbb;"><i class="fas fa-bolt"></i> Bayar Langsung Produk (QRIS &amp; Bank)</b>
                <label class="switch" style="margin:0;"><input type="checkbox" id="cfgDirectPayEnabled"
                    checked><span class="slider"></span></label>
              </div>
              <div class="form-group"><label>QRIS Default untuk Bayar Langsung</label><select id="cfgDirectPayDefaultQris"
                  style="font-weight:700;"></select></div>
              <div class="grid grid-2" style="gap:8px;">
                <div class="form-group" style="margin-bottom:0;"><label>Fee Bayar Langsung QRIS</label><input type="text"
                    id="cfgDirectPayQrisFee" placeholder="0.6% atau 1000 atau 0" style="font-weight:800; color:#002dbb;"></div>
                <div class="form-group" style="margin-bottom:0;"><label>Fee Bayar Langsung Bank</label><input type="text"
                    id="cfgDirectPayBankFee" placeholder="0 atau 2000 atau 0.5%" style="font-weight:800; color:#002dbb;"></div>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label>Pesan Informasi / Ketentuan di Modal Topup Member</label>
            <textarea id="cfgTopupInfoMsg" rows="2" placeholder="Ketik catatan yang tampil di halaman topup member..."
              style="font-size:11px;"></textarea>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-success" onclick="saveTopupConfigAdmin()"><i class="fas fa-floppy-disk"></i>
              Simpan Pengaturan Umum, Kasir &amp; Bayar Langsung</button>
            <button type="button" class="btn btn-outline"
              onclick="switchTab('settings'); setTimeout(function(){ var el=$('indoPayUid'); if(el){ el.scrollIntoView({behavior:'smooth', block:'center'}); el.focus(); } }, 150);"><i class="fas fa-key text-blue"></i>
              Atur UID &amp; API Key IndoPay</button>
          </div>
        </div>

        <!-- KARTU 2: DAFTAR DINAMIS MULTI-QRIS & MULTI-BANK -->
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-credit-card text-purple"></i> Daftar Metode
                Topup Dinamis (Multi-QRIS &amp; Multi-Bank)</div>
              <div class="card-sub" style="margin-bottom:0;">Tambahkan beberapa QRIS dan Bank/E-Wallet sekaligus. Masing-masing
                memiliki biaya admin mandiri (isi <b>0</b> untuk gratis, angka untuk nominal tetap, atau <b>0.6%</b> untuk
                persen).</div>
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
              <button type="button" class="btn btn-primary btn-sm"
                onclick="addPaymentMethodItem('qris')"><i class="fas fa-qrcode"></i> + Tambah QRIS</button>
              <button type="button" class="btn btn-success btn-sm"
                onclick="addPaymentMethodItem('bank')"><i class="fas fa-building-columns"></i> + Tambah Bank</button>
              <button type="button" class="btn btn-purple btn-sm"
                onclick="addPaymentMethodItem('ewallet')"><i class="fas fa-wallet"></i> + Tambah E-Wallet</button>
            </div>
          </div>
          <div id="pmDynamicList" class="grid grid-2" style="gap:12px;"></div>
          <div style="margin-top:16px;">
            <button type="button" class="btn btn-success" onclick="savePaymentMethodsAdmin()"><i class="fas fa-floppy-disk"></i>
              Simpan Semua Metode Pembayaran</button>
          </div>
        </div>
      </div>

      <!-- ================= TAB: NOTIFIKASI STOK TELEGRAM ================= -->
      <div id="tabNotifstok" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fab fa-telegram text-purple"></i> Push
                Notifikasi Stok Telegram (Akrab Fresh XLA)</div>
              <div class="card-sub" style="margin-bottom:0;">Pantau penambahan stok XLA secara otomatis via Cronjob dan
                tembakkan pemberitahuan instan ke Bot / Grup Telegram.</div>
            </div>
            <div style="display:flex; gap:8px;">
              <button class="btn btn-outline btn-sm" onclick="loadNotifStokAdmin(true)"><i class="fas fa-rotate"></i>
                Segarkan Data</button>
              <button class="btn btn-purple btn-sm" onclick="testNotifStokAdmin()"><i class="fas fa-paper-plane"></i> 🧪
                Tes Kirim ke Telegram</button>
            </div>
          </div>

          <!-- STATUS & INDIKATOR TERAKHIR DI-HIT OLEH CRONJOB -->
          <div class="grid grid-4" style="margin-bottom:16px;">
            <div class="stat-mini">
              <b id="nsStatusBadge" class="text-success">AKTIF</b>
              <small>Status Sistem Notif</small>
            </div>
            <div class="stat-mini">
              <b class="mono text-blue" id="nsLastHitTxt" style="font-size:12px;">-</b>
              <small>Terakhir Di-Hit Cronjob</small>
            </div>
            <div class="stat-mini">
              <b class="mono text-purple" id="nsLastPushTxt" style="font-size:12px;">-</b>
              <small>Terakhir Notif Terkirim</small>
            </div>
            <div class="stat-mini">
              <b class="text-success" id="nsMinTriggerTxt">+1 Stok</b>
              <small>Pemicu Minimum</small>
            </div>
          </div>

          <!-- DOKUMENTASI LINK CRONJOB CPANEL -->
          <div class="card" style="background:#eff6ff !important; border:1.5px solid #bfdbfe !important; margin-bottom:16px;">
            <div class="card-title" style="font-size:13px; color:#002dbb !important;"><i class="fas fa-book-bookmark"></i>
              Dokumentasi Penerapan di Cronjob cPanel</div>
            <p style="font-size:11px; color:var(--text-sub); margin-bottom:8px; line-height:1.5;">
              Buka cPanel Hosting Anda &rarr; cari menu <b>Cron Jobs</b> &rarr; atur interval waktu (disarankan <b>Setiap
              1 Menit: * * * * *</b>) lalu masukkan baris perintah berikut:
            </p>
            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
              <code id="nsCronCommandTxt"
                style="flex:1; padding:8px 12px; background:#0f172a; color:#38bdf8; font-size:11px; border-radius:8px;">curl
                -s https://dompul.shop/notifstok/cron.php >/dev/null 2>&1</code>

              <button class="btn btn-outline btn-sm"
                onclick="copyText(document.getElementById('nsCronCommandTxt').innerText, 'Command Cronjob')"><i
                class="fas fa-copy"></i> Salin Perintah</button>
            </div>
          </div>

          <!-- FORMULIR PENGATURAN -->
          <div class="grid grid-2">
            <div>
              <label class="switch-row" style="margin-bottom:12px;">
                <span><span class="sw-label">Aktifkan Sistem Push Notif</span>
                <div class="sw-desc">Jika OFF, cronjob tidak akan mengirim pesan apa pun ke Telegram</div>
                </span>
                <span class="switch"><input type="checkbox" id="nsEnabled" checked><span class="slider"></span></span>
              </label>

              <div class="form-group">
                <label>API Key Pengambil Data Produk (Katalog H2H)</label>
                <input type="text" id="nsApiKey" placeholder="dt17_xxxxxxxxxxxx">
                <small class="text-sub" style="font-size:10px;">Bisa memakai API Key admin atau akun mitra aktif untuk
                  membaca stok XLA via api.php.</small>
              </div>

              <div class="form-group">
                <label>Bot Token Telegram</label>
                <input type="password" id="nsBotToken" placeholder="Contoh: 123456789:ABCdefGHIjklMNOpqrs...">
              </div>

              <div class="grid grid-2" style="gap:8px;">
                <div class="form-group">
                  <label>Chat ID / Group ID Telegram</label>
                  <input type="text" id="nsChatId" placeholder="Contoh: -100xxxxxxxxxx">
                </div>
                <div class="form-group">
                  <label>Topic / Thread ID (Opsional)</label>
                  <input type="text" id="nsTopicId" placeholder="Kosongkan jika bukan forum">
                </div>
              </div>

              <div class="grid grid-2" style="gap:8px;">
                <div class="form-group">
                  <label>Pemicu Kenaikan Stok (Minimum Penambahan)</label>
                  <input type="number" id="nsMinIncrease" min="1" value="1">
                </div>
                <div class="form-group">
                  <label>Link Bot Telegram (Tampil di Web Member)</label>
                  <input type="text" id="nsTeleLink" placeholder="https://t.me/dt17_bot">
                </div>
              </div>
            </div>

            <div>
              <label class="switch-row" style="margin-bottom:10px;">
                <span><span class="sw-label">Pasang Tombol Inline Web H2H</span>
                <div class="sw-desc">Sematkan tombol [⚡ Beli di Web H2H] langsung di bawah chat Telegram</div>
                </span>
                <span class="switch"><input type="checkbox" id="nsInlineBtn" checked><span class="slider"></span></span>
              </label>

              <label class="switch-row" style="margin-bottom:12px;">
                <span><span class="sw-label">Mode Senyap Malam (Silent Notification)</span>
                <div class="sw-desc">Kirim tanpa dering suara notifikasi jika restock terjadi jam 23.00 - 06.00 WIB
                </div>
                </span>
                <span class="switch"><input type="checkbox" id="nsSilentNight"><span class="slider"></span></span>
              </label>
              <label class="switch-row" style="margin-bottom:10px;">
                <span><span class="sw-label">Push Notif ke Aplikasi APK (Firebase FCM)</span>
                <div class="sw-desc">Kirim notifikasi restock XLA langsung ke HP pengguna aplikasi dompul-PPOB</div>
                </span>
                <span class="switch"><input type="checkbox" id="nsFcmEnabled" checked><span class="slider"></span></span>
              </label>
              <div class="grid grid-2" style="gap:8px;">
                <div class="form-group">
                  <label>Topik FCM Aplikasi</label>
                  <input type="text" id="nsFcmTopic" placeholder="stok_xla" value="stok_xla">
                </div>
                <div class="form-group">
                  <label>Path File Service Account JSON</label>
                  <input type="text" id="nsFcmSaPath" placeholder="../data_private/fb_svc_accoun_dompul.json"
                    value="../data_private/fb_svc_accoun_dompul.json">
                </div>
              </div>

              <div class="form-group">
                <label>Preset / Template Notifikasi Telegram</label>
                <textarea id="nsTemplate" rows="7" style="font-family:monospace; font-size:11px;"></textarea>
                <small class="text-sub" style="font-size:10px;">Tag yang tersedia: <code>{items}</code> (daftar stok
                  bertambah), <code>{waktu}</code> (jam WIB), <code>{total_produk}</code> (jumlah produk).</small>
              </div>
            </div>
          </div>

          <div style="margin-top:16px; display:flex; gap:10px; flex-wrap:wrap;">
            <button class="btn btn-success" onclick="saveNotifStokAdmin()"><i class="fas fa-floppy-disk"></i> Simpan
              Pengaturan Notif Stok</button>
            <button class="btn btn-outline" onclick="testNotifStokAdmin()"><i class="fas fa-vial"></i> Tes Kirim Format
              Notifikasi</button>
          </div>

          <!-- TABEL 10 RIWAYAT PUSH NOTIFIKASI TERAKHIR -->
          <div style="margin-top:22px;">
            <div class="card-title" style="font-size:13px;"><i class="fas fa-clock-rotate-left text-blue"></i> 10 Riwayat
              Push Notifikasi Terakhir</div>
            <div class="table-wrap" style="max-height:220px; overflow-y:auto; margin-top:8px;">
              <table>
                <thead>
                  <tr>
                    <th>Waktu</th>
                    <th>Jumlah Produk</th>
                    <th>Ringkasan Produk</th>
                    <th>Status</th>
                    <th>Respon Telegram</th>
                  </tr>
                </thead>
                <tbody id="nsLogsTableBody">
                  <tr>
                    <td colspan="5" class="empty"><i class="fas fa-inbox"></i> Belum ada riwayat push notifikasi</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= TAB: PRODUK BUATAN (VIRTUAL PRODUCTS & BENCHMARK) ================= -->
      <div id="tabVirtualprod" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-diagram-project text-blue"></i> Peta Alur
                Terpadu
                4 API (Produk Asli &rarr; Produk Buatan &rarr; Etalase Tampil)</div>
              <div class="card-sub" style="margin-bottom:0;">Tekan produk mana saja (Asli atau Buatan) untuk memunculkan menu info
                &amp; buat/edit tepat di sebelahnya.</div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button type="button" class="btn btn-primary btn-sm"
                onclick="openVpSupplierPicker()"><i class="fas fa-magnifying-glass"></i> Cari Patokan Popup</button>
              <button type="button" class="btn btn-success btn-sm"
                onclick="openAddVirtualProductModal()"><i class="fas fa-plus"></i> + Tambah Manual</button>
              <button type="button" class="btn btn-purple btn-sm"
                onclick="openVirtualFiltersModal()"><i class="fas fa-folder-plus"></i> + Kategori</button>
              <button type="button" class="btn btn-outline btn-sm" onclick="openVpRoutingLab()"><i class="fas fa-flask"></i> Lab
                Routing</button>
              <button type="button" class="btn btn-outline btn-sm"
                onclick="loadVirtualProductsAdmin(true)"><i class="fas fa-rotate"></i> Segarkan Peta</button>
            </div>
          </div>
          <div class="vp-map-bar">
            <div class="vp-pill-stats">
              <span class="vp-pill active" id="vpSrcFilterAll" onclick="setVpSrcFilter('all')">Semua API</span>
              <span class="vp-pill" id="vpSrcFilterApi1" onclick="setVpSrcFilter('api1')">Dari API 1</span>
              <span class="vp-pill cyan" id="vpSrcFilterApi2" onclick="setVpSrcFilter('api2')">Dari API 2</span>
              <span class="vp-pill" id="vpSrcFilterApi3" onclick="setVpSrcFilter('api3')">Dari API 3</span>

              <span class="vp-pill green" id="vpSrcFilterApi4" onclick="setVpSrcFilter('api4')">Dari API 4</span>
            </div>
            <div class="vp-pill-stats">
              <span style="font-size:10px; font-weight:800; color:#002dbb;">SKALA:</span>
              <span class="vp-pill active" id="vpZoomAuto" onclick="setVpMapZoom('auto')"><i class="fas fa-compress"></i> Auto Fit</span>
              <button type="button" class="btn btn-outline btn-sm" style="padding:2px 7px; min-height:24px; font-size:10px;"
                onclick="stepVpMapZoom(-0.25)" title="Perkecil Skala"><i class="fas fa-minus"></i></button>
              <select id="vpZoomSelect" onchange="setVpMapZoom(this.value)"
                style="width:auto; min-width:86px; padding:3px 6px; font-size:10.5px; font-weight:800; min-height:26px;">
                <option value="auto">Auto Fit</option>
                <option value="0.5">50%</option>
                <option value="0.75">75%</option>
                <option value="1">100%</option>
                <option value="1.25">125%</option>
                <option value="1.5">150%</option>
                <option value="2">200%</option>
                <option value="2.5">250%</option>
                <option value="3">300%</option>
                <option value="3.5">350%</option>
                <option value="4">400%</option>
              </select>
              <button type="button" class="btn btn-outline btn-sm" style="padding:2px 7px; min-height:24px; font-size:10px;"
                onclick="stepVpMapZoom(0.25)" title="Perbesar Skala hingga 400%"><i class="fas fa-plus"></i></button>
              <span id="vpZoomBadge" class="badge badge-cyan" style="font-size:9.5px;">Auto</span>
              <span style="display:inline-flex; align-items:center; gap:5px; margin-left:4px; padding-left:8px; border-left:1.5px solid #bfdbfe;">
              <span style="font-size:10px; font-weight:800; color:#002dbb;">JARAK:</span>
              <button type="button" id="vpGapMinusBtn" class="btn btn-outline btn-sm"
                style="padding:2px 7px; min-height:24px; font-size:10px;" onclick="stepVpColGap(-25)"
                title="Rapatkan Jarak Kolom"><i class="fas fa-minus"></i></button>
              <span id="vpGapBadge" class="badge badge-cyan" style="font-size:9.5px; min-width:44px; text-align:center; cursor:pointer;" onclick="resetVpColGap()" title="Klik untuk reset jarak ke 100%">100%</span>
              <button type="button" id="vpGapPlusBtn" class="btn btn-outline btn-sm"
                style="padding:2px 7px; min-height:24px; font-size:10px;" onclick="stepVpColGap(25)"
                title="Renggangkan Jarak Kolom hingga 400%"><i class="fas fa-plus"></i></button>
              </span>

            </div>
          </div>
          <div class="vp-map-bar">
            <div class="vp-pill-stats">
              <span class="vp-pill active" id="vpPillAll" onclick="setVpMapFilter('all')"><i class="fas fa-cubes"></i> Semua: <b id="vpStatTotal">0</b></span>
              <span class="vp-pill" id="vpPillActive" onclick="setVpMapFilter('active')"><i class="fas fa-circle-check text-success"></i> Aktif: <b id="vpStatActive">0</b></span>
              <span class="vp-pill" id="vpPillInactive" onclick="setVpMapFilter('inactive')"><i class="fas fa-power-off text-sub"></i> Nonaktif: <b id="vpStatInactive">0</b></span>
              <span class="vp-pill" id="vpPillCross" onclick="setVpMapFilter('cross')"><i class="fas fa-shuffle text-purple"></i> Lintas API: <b id="vpStatCross">0</b></span>
              <span class="vp-pill danger" id="vpPillIssue" onclick="setVpMapFilter('issue')"><i class="fas fa-triangle-exclamation"></i> Bermasalah: <b id="vpStatIssue">0</b></span>
              <span class="vp-pill closed" id="vpPillClosed" style="border-color:#f59e0b; color:#b45309;" onclick="setVpMapFilter('closed')"><i class="fas fa-ban text-warn"></i> Kosong/Closed: <b id="vpStatClosed">0</b></span>

              <span class="vp-pill" onclick="openVirtualFiltersModal()"><i class="fas fa-tags text-purple"></i> Kategori: <b id="vpStatCategories">0</b></span>
            </div>
            <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
              <div class="search-wrap" style="min-width:190px;"><i class="fas fa-magnifying-glass"></i><input type="text"
                  id="vpSearchInput" placeholder="Cari jalur / SKU / nama..." oninput="renderVirtualProductsTable()"></div>
              <button type="button" class="btn btn-outline btn-sm" id="btnVpResetHighlight" style="display:none;"
                onclick="clearVpHighlight()"><i class="fas fa-eye"></i> Lepas Sorotan</button>
            </div>
          </div>
          <div
            style="display:flex; gap:12px; flex-wrap:wrap; font-size:10px; color:var(--text-sub); margin-bottom:10px; align-items:center;">
            <span><b>Legenda Garis Alur:</b></span>
            <span><span id="vpLegDotApi1" style="display:inline-block; width:16px; height:3px; background:#002dbb; vertical-align:middle; border-radius:2px;"></span>
            Asal API 1</span>
            <span><span id="vpLegDotApi2" style="display:inline-block; width:16px; height:3px; background:#0284c7; vertical-align:middle; border-radius:2px;"></span>
            Asal API 2</span>
            <span><span id="vpLegDotApi3" style="display:inline-block; width:16px; height:3px; background:#7c3aed; vertical-align:middle; border-radius:2px;"></span>
            Asal API 3</span>

            <span><span id="vpLegDotApi4" style="display:inline-block; width:16px; height:3px; background:#059669; vertical-align:middle; border-radius:2px;"></span>
            Asal API 4</span>
            <span><span style="display:inline-block; width:16px; height:0; border-top:2.5px dashed #ef4444; vertical-align:middle;"></span>
            Rugi / Supplier Mati (Putus-putus)</span>
            <span><span style="display:inline-block; width:16px; height:2px; background:#94a3b8; vertical-align:middle;"></span>
            Nonaktif (OFF)</span>
            <span><span style="display:inline-block; width:16px; height:3px; background:linear-gradient(90deg,#7c3aed,#0284c7,#ea580c); vertical-align:middle; border-radius:2px;"></span>
            Etalase (Ikut Warna Card)</span>

            <span id="vpCountInfo" class="mono" style="margin-left:auto;">-</span>
          </div>
          <div class="vp-map-scroll" id="vpMapScroll">
            <div class="vp-map-board" id="vpMapBoard">
              <svg class="vp-map-svg" id="vpMapSvg"></svg>
              <div class="vp-map-grid" id="vpMapGrid">
                <div class="vp-col" id="vpColSources">
                  <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat 3 API Sumber...</div>
                </div>
                <div class="vp-col" id="vpColVirtuals">
                  <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat Produk Buatan...</div>
                </div>
                <div class="vp-col" id="vpColTargets">
                  <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat Etalase Tampil...</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <!-- ================= TAB: MANAJEMEN BOT TELEGRAM USER (TELEADMIN MULTI-TENANT) ================= -->
      <div id="tabTeleadmin" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fab fa-telegram text-blue"></i> Pusat Kendali Bot
                Telegram Mitra (Super Admin Multi-Tenant)</div>
              <div class="card-sub" style="margin-bottom:0;">Pantau seluruh bot mitra, buka/kunci akses VIP, bantu setup token
                &amp; webhook, kelola saldo downline, hingga proses transaksi &amp; topup downline.</div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button class="btn btn-outline btn-sm" onclick="loadTeleadminAllBots(true)"><i class="fas fa-rotate"></i> Segarkan
                Semua Bot</button>
            </div>
          </div>

          <div class="grid grid-3" style="margin-bottom:14px;">
            <div class="stat-mini"><b class="text-blue" id="taStatBotsConfigured">0</b><small>Bot Terkonfigurasi (Token
                Terisi)</small></div>
            <div class="stat-mini"><b class="text-success" id="taStatBotsActive">0</b><small>Bot Status Aktif (ON)</small></div>
            <div class="stat-mini"><b class="text-purple" id="taStatTotalDownlines">0</b><small>Total Member Downline
                Global</small></div>
            <div class="stat-mini"><b class="text-success" id="taStatTotalSaldoDl">Rp 0</b><small>Akumulasi Saldo Downline</small>
            </div>
            <div class="stat-mini"><b class="text-warn" id="taStatPendingTopups">0</b><small>Request Topup Downline
                Pending</small></div>
            <div class="stat-mini"><b class="text-blue" id="taStatTotalTrx">0</b><small>Total Transaksi Bot Global</small></div>
          </div>

          <div class="toolbar">
            <div class="fg grow"><label>Cari Mitra / Nama Toko Bot / @Username Bot / WA</label>
              <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="taBotSearch"
                  placeholder="Ketik username mitra, nama toko, atau @username_bot..." oninput="renderTeleadminBotsTable()"></div>
            </div>
            <div class="fg"><label>Filter Status Bot</label>
              <select id="taBotFilter" onchange="renderTeleadminBotsTable()">
                <option value="">Semua Mitra</option>
                <option value="has_token">Sudah Pasang Token Bot</option>
                <option value="no_token">Belum Pasang Token</option>
                <option value="webhook_on">Webhook Terhubung</option>
                <option value="unlocked">Akses Bot VIP Terbuka</option>
                <option value="locked">Akses Bot VIP Terkunci</option>
                <option value="pending_topup">Ada Topup Downline Pending</option>
              </select>
            </div>
            <div class="fg"><label>Pilih Cepat Mitra untuk Dikelola</label>
              <select id="taQuickSelectUser" onchange="if(this.value) selectTeleadminTargetUser(this.value)"
                style="min-width:210px; font-weight:700;">
                <option value="">-- Pilih Mitra --</option>
              </select>
            </div>
          </div>

          <div class="table-wrap" style="max-height:360px; overflow-y:auto;">
            <table>
              <thead>
                <tr>
                  <th>Mitra (Upline)</th>
                  <th>Akses VIP Bot</th>
                  <th>Identitas Bot Toko</th>
                  <th>Status Webhook &amp; Bot</th>
                  <th>Downline &amp; Saldo</th>
                  <th>Trx &amp; Topup Pending</th>
                  <th style="min-width:195px;">Aksi Kontrol Admin</th>
                </tr>
              </thead>
              <tbody id="taBotsTableBody">
                <tr>
                  <td colspan="7" class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat data seluruh bot mitra...</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="count-info"><span id="taBotsCountInfo">-</span></div>
        </div>

        <!-- WORKSPACE KENDALI PENUH BOT USER TERPILIH -->
        <div class="card" id="taWorkspaceCard" style="display:none; border:2px solid #002dbb !important;">
          <div
            style="background:linear-gradient(135deg, #001a70 0%, #002dbb 55%, #0284c7 100%); color:#ffffff; padding:16px 18px; border-radius:14px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
              <div
                style="width:46px; height:46px; border-radius:12px; background:rgba(255,255,255,0.18); border:1.5px solid rgba(255,255,255,0.4); display:flex; align-items:center; justify-content:center; font-size:22px;">
                <i class="fab fa-telegram-plane"></i>
              </div>
              <div>
                <div style="font-size:10px; font-weight:800; letter-spacing:0.8px; color:#7dd3fc; text-transform:uppercase;">MODE
                  KENDALI PENUH SUPER ADMIN (MEWAKILI MITRA)</div>
                <div style="font-size:16px; font-weight:900; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                  <span id="taActiveTargetName">-</span>
                  <span class="badge badge-success" id="taActiveBotUserBadge">@-</span>
                  <span class="badge badge-cyan" id="taActiveVipBadge">VIP</span>
                </div>
                <div style="font-size:10.5px; color:#e0f2fe; margin-top:2px;" id="taActiveTargetMeta">ID: - • Toko: -</div>
              </div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button type="button" class="btn btn-sm"
                style="background:rgba(255,255,255,0.2) !important; border:1px solid rgba(255,255,255,0.4) !important;"
                onclick="reloadCurrentTeleadminUser(true)"><i class="fas fa-rotate"></i> Segarkan Data User Ini</button>
              <button type="button" class="btn btn-danger btn-sm" onclick="closeTeleadminWorkspace()"><i class="fas fa-xmark"></i>
                Tutup Kendali</button>
            </div>
          </div>

          <!-- SUB-MENU NAVIGASI WORKSPACE -->
          <div
            style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:8px; background:#e8f0fe; padding:8px; border-radius:12px; border:1.5px solid #bcd0ee; margin-bottom:16px;">
            <button type="button" class="btn btn-sm" id="taBtnSub_config"
              onclick="switchTaSub('config')"><i class="fas fa-sliders"></i> 1. Setup &amp; Webhook</button>
            <button type="button" class="btn btn-outline btn-sm" id="taBtnSub_downlines"
              onclick="switchTaSub('downlines')"><i class="fas fa-users"></i> 2. Member Downline
              (<span id="taSubCountDl">0</span>)</button>
            <button type="button" class="btn btn-outline btn-sm" id="taBtnSub_requests"
              onclick="switchTaSub('requests')"><i class="fas fa-wallet"></i> 3. Req Topup
              (<span id="taSubCountReq">0</span>)</button>
            <button type="button" class="btn btn-outline btn-sm" id="taBtnSub_history"
              onclick="switchTaSub('history')"><i class="fas fa-receipt"></i> 4. Riwayat &amp; Trx
              (<span id="taSubCountTrx">0</span>)</button>
            <button type="button" class="btn btn-outline btn-sm" id="taBtnSub_topup"
              onclick="switchTaSub('topup')"><i class="fas fa-credit-card"></i> 5. Metode &amp; Biaya Topup</button>
            <button type="button" class="btn btn-outline btn-sm" id="taBtnSub_broadcast"
              onclick="switchTaSub('broadcast')"><i class="fas fa-bullhorn"></i> 6. Kirim Siaran</button>
          </div>

          <!-- SUB 1: SETUP & KONFIGURASI BOT -->
          <div id="taSubSection_config">
            <div class="grid grid-2">
              <div style="background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:14px; padding:16px;">
                <div class="card-title" style="font-size:13px; margin-bottom:10px;"><i class="fas fa-wrench"></i> Bantu Setup
                  &amp; Sambungkan Bot Mitra</div>
                <div class="form-group">
                  <label>Nama / Judul Toko Bot (Tampil di Telegram Downline)</label>
                  <input type="text" id="taCfgTitle" placeholder="Contoh: Berkah Cell Official">
                </div>
                <div class="form-group">
                  <label>Bot Token Telegram (Dari @BotFather)</label>
                  <input type="text" id="taCfgToken" placeholder="Contoh: 123456789:ABCdefGHIjklMNO..."
                    style="font-family:monospace;">
                </div>
                <div class="grid grid-2" style="gap:10px;">
                  <div class="form-group">
                    <label>Markup Laba Global (Rp)</label>
                    <input type="number" id="taCfgMarkup" min="0" step="100" value="1000" style="font-weight:800; color:#059669;">
                  </div>
                  <div class="form-group">
                    <label>Chat ID Telegram Mitra (Upline)</label>
                    <input type="text" id="taCfgUplineChatId" placeholder="ID Telegram penerima notif topup">
                  </div>
                </div>
                <label class="switch-row" style="background:#ffffff !important; margin-bottom:12px;">
                  <span><span class="sw-label">Status Operasional Bot Toko</span>
                  <div class="sw-desc">Jika dimatikan, bot tidak memproses pesanan downline</div></span>
                  <span class="switch"><input type="checkbox" id="taCfgActive" checked><span class="slider"></span></span>
                </label>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                  <button type="button" class="btn btn-success" style="flex:1;" id="btnTaSaveConfig"
                    onclick="saveTaBotConfig()"><i class="fas fa-link"></i> Simpan &amp; Sambungkan Webhook</button>
                  <button type="button" class="btn btn-danger" onclick="disconnectTaWebhook()"
                    title="Putuskan Webhook"><i class="fas fa-link-slash"></i> Putus Webhook</button>
                </div>
              </div>

              <div
                style="background:#ffffff; border:1.5px solid #d2e0f5; border-radius:14px; padding:16px; display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                  <div class="card-title" style="font-size:13px; margin-bottom:10px;"><i class="fas fa-satellite-dish"></i>
                    Diagnostik Live Server Telegram</div>
                  <div class="kv" style="row-gap:8px;">
                    <div class="k">Status VIP Bot</div>
                    <div class="v" id="taDiagVipStatus">-</div>
                    <div class="k">Nama Bot Telegram</div>
                    <div class="v" id="taDiagBotName">-</div>
                    <div class="k">Username Bot</div>
                    <div class="v" id="taDiagBotUsername">-</div>
                    <div class="k">Status Webhook</div>
                    <div class="v" id="taDiagWebhookStatus">-</div>
                    <div class="k">URL Endpoint</div>
                    <div class="v"><code id="taDiagWebhookUrl" style="font-size:9.5px;">-</code></div>
                    <div class="k">Antrean Update</div>
                    <div class="v" id="taDiagPendingUpd">0</div>
                    <div class="k">Error Terakhir</div>
                    <div class="v text-danger" id="taDiagLastError">-</div>
                  </div>
                </div>
                <div
                  style="margin-top:14px; padding-top:12px; border-top:1px dashed #cbd5e1; display:flex; gap:8px; flex-wrap:wrap;">
                  <button type="button" class="btn btn-purple btn-sm"
                    onclick="toggleTaUserVipUnlock(true)"><i class="fas fa-unlock"></i> Buka Akses VIP Gratis</button>
                  <button type="button" class="btn btn-outline btn-sm"
                    onclick="toggleTaUserVipUnlock(false)"><i class="fas fa-lock text-danger"></i> Kunci Akses VIP</button>
                </div>
              </div>
            </div>
          </div>

          <!-- SUB 2: MEMBER DOWNLINE -->
          <div id="taSubSection_downlines" style="display:none;">
            <div class="toolbar">
              <div class="fg grow"><label>Cari Member Downline (ID Telegram / Nama / @Username)</label>
                <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="taDlSearch"
                    placeholder="Ketik nama atau ID Telegram downline..." oninput="renderTaDownlinesTable()"></div>
              </div>
              <div class="fg"><label>&nbsp;</label>
                <button type="button" class="btn btn-outline btn-sm" onclick="loadTaUserDownlines()"><i class="fas fa-rotate"></i>
                  Segarkan Downline</button>
              </div>
            </div>
            <div class="table-wrap" style="max-height:380px; overflow-y:auto;">
              <table>
                <thead>
                  <tr>
                    <th>ID Telegram</th>
                    <th>Nama Member</th>
                    <th>Username</th>
                    <th>Saldo Bot (Rp)</th>
                    <th>Markup Harga</th>
                    <th>Status</th>
                    <th style="min-width:190px;">Aksi Admin</th>
                  </tr>
                </thead>
                <tbody id="taDlTableBody"></tbody>
              </table>
            </div>
          </div>

          <!-- SUB 3: PERMOHONAN TOPUP DOWNLINE -->
          <div id="taSubSection_requests" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
              <div class="card-sub" style="margin:0;">Daftar tiket deposit dari member downline. Anda dapat membantu mitra
                menerima atau menolak deposit.</div>
              <button type="button" class="btn btn-outline btn-sm"
                onclick="loadTaUserHistoryAndTopups()"><i class="fas fa-rotate"></i> Segarkan Tiket</button>
            </div>
            <div class="table-wrap" style="max-height:380px; overflow-y:auto;">
              <table>
                <thead>
                  <tr>
                    <th>Waktu</th>
                    <th>ID Tiket</th>
                    <th>Member Downline</th>
                    <th>Metode</th>
                    <th>Nominal Transfer</th>
                    <th>Status</th>
                    <th style="min-width:150px;">Aksi Konfirmasi</th>
                  </tr>
                </thead>
                <tbody id="taReqTableBody"></tbody>
              </table>
            </div>
          </div>

          <!-- SUB 4: RIWAYAT & KENDALI TRANSAKSI DOWNLINE -->
          <div id="taSubSection_history" style="display:none;">
            <div class="toolbar">
              <div class="fg grow"><label>Cari Transaksi (RefID / Tujuan / Produk / Downline / SN)</label>
                <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="taHistSearch"
                    placeholder="Ketik RefID, nomor tujuan, atau kode produk..." oninput="renderTaHistoryTable()"></div>
              </div>
              <div class="fg"><label>Filter Status</label>
                <select id="taHistStatus" onchange="renderTaHistoryTable()">
                  <option value="">Semua Status</option>
                  <option value="BERHASIL">BERHASIL</option>
                  <option value="PENDING">PENDING</option>
                  <option value="GAGAL">GAGAL</option>
                </select>
              </div>
              <div class="fg"><label>&nbsp;</label>
                <button type="button" class="btn btn-purple btn-sm" id="btnTaMassSync"
                  onclick="massSyncTaPendingTrx()"><i class="fas fa-arrows-rotate"></i> Mass Sync Pending</button>
              </div>
              <div class="fg"><label>&nbsp;</label>
                <button type="button" class="btn btn-outline btn-sm"
                  onclick="loadTaUserHistoryAndTopups()"><i class="fas fa-rotate"></i> Segarkan</button>
              </div>
            </div>
            <div class="table-wrap" style="max-height:420px; overflow-y:auto;">
              <table>
                <thead>
                  <tr>
                    <th>Waktu</th>
                    <th>RefID Bot</th>
                    <th>Downline</th>
                    <th>Produk &amp; Tujuan</th>
                    <th>Harga Bot</th>
                    <th>Modal / Laba</th>
                    <th>Status</th>
                    <th>SN / Keterangan</th>
                    <th style="min-width:185px;">Aksi Kendali Admin</th>
                  </tr>
                </thead>
                <tbody id="taHistTableBody"></tbody>
              </table>
            </div>
          </div>

          <!-- SUB 5: METODE PEMBAYARAN & TIER BIAYA ADMIN -->
          <div id="taSubSection_topup" style="display:none;">
            <div
              style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
              <div>
                <b style="font-size:13px; color:#002dbb;"><i class="fas fa-credit-card"></i> Metode Pembayaran Deposit Downline</b>
                <div class="card-sub" style="margin:0;">Kelola rekening bank, e-wallet, atau QRIS statis milik mitra untuk
                  menerima topup dari downline.</div>
              </div>
              <button type="button" class="btn btn-primary btn-sm" onclick="addTaMethodRow()"><i class="fas fa-plus"></i> Tambah
                Metode</button>
            </div>
            <div class="form-group" style="max-width:300px;">
              <label>Minimal Topup Downline (Rp)</label>
              <input type="number" id="taMinTopup" min="1000" step="1000" value="10000" style="font-weight:800;">
            </div>
            <div id="taMethodsList" style="display:flex; flex-direction:column; gap:10px; margin-bottom:16px;"></div>
            <div style="border-top:1.5px dashed #bfdbfe; padding-top:14px; margin-top:14px;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <b style="font-size:12px; color:#002dbb;"><i class="fas fa-layer-group"></i> Tabel Tiering Biaya Admin Topup Downline</b>
                <button type="button" class="btn btn-outline btn-sm" onclick="addTaTierRow()"><i class="fas fa-plus"></i> Tambah
                  Tier</button>
              </div>
              <div class="table-wrap" style="margin-bottom:12px;">
                <table>
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Nominal Min (Rp)</th>
                      <th>Nominal Max (0 = Tak Hingga)</th>
                      <th>Biaya Admin (Rp)</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody id="taTiersBody"></tbody>
                </table>
              </div>
            </div>
            <div class="form-group">
              <label>Catatan / Instruksi Transfer di Bot</label>
              <textarea id="taCfgBankInfo" rows="2" placeholder="Contoh: Transfer tepat sesuai 3 digit kode unik..."></textarea>
            </div>
            <button type="button" class="btn btn-success" onclick="saveTaBotConfig()"><i class="fas fa-floppy-disk"></i> Simpan
              Pengaturan Topup &amp; Metode</button>
          </div>

          <!-- SUB 6: KIRIM SIARAN / BROADCAST -->
          <div id="taSubSection_broadcast" style="display:none;">
            <div style="max-width:600px;">
              <div class="card-title" style="font-size:13px;"><i class="fas fa-bullhorn text-purple"></i> Kirim Pesan Siaran ke
                Seluruh Downline Mitra Ini</div>
              <div class="card-sub">Pesan akan dikirimkan menggunakan bot toko mitra ke semua member downline yang terdaftar.
              </div>
              <div class="form-group">
                <label>Isi Pesan Pengumuman</label>
                <textarea id="taBroadcastMsg" rows="5" placeholder="Ketik informasi promo atau pengumuman toko..."></textarea>
              </div>
              <button type="button" class="btn btn-purple" id="btnTaSendBroadcast"
                onclick="sendTaBroadcast()"><i class="fas fa-paper-plane"></i> Kirim Siaran Sekarang</button>
            </div>
          </div>
        </div>
      </div>

      <!-- MODAL PENYESUAIAN SALDO DOWNLINE (TELEADMIN) -->
      <div class="modal" id="modalTaAdjustSaldo">
        <div class="modal-content">
          <div class="modal-header">
            <h3><i class="fas fa-wallet text-success"></i> Atur Saldo Downline Bot</h3>
            <button class="modal-close" onclick="closeModal('modalTaAdjustSaldo')"><i class="fas fa-xmark"></i></button>
          </div>
          <input type="hidden" id="taAdjTeleId">
          <div class="banner banner-info">
            <i class="fas fa-user"></i>
            <div>Downline: <b id="taAdjNameTxt">-</b><br>Saldo Bot Saat Ini:
              <b id="taAdjCurSaldoTxt" class="text-success">Rp 0</b>
            </div>
          </div>
          <div class="form-group">
            <label>Jenis Mutasi</label>
            <select id="taAdjType">
              <option value="add">TAMBAH Saldo (+)</option>
              <option value="sub">KURANGI Saldo (-)</option>
              <option value="set">SET Saldo Mutlak (=)</option>
            </select>
          </div>
          <div class="form-group">
            <label>Nominal (Rp)</label>
            <input type="number" id="taAdjAmount" min="0" placeholder="Contoh: 50000" style="font-weight:800;">
          </div>
          <div class="form-group">
            <label>Catatan Mutasi (Dikirim ke Telegram Downline)</label>
            <input type="text" id="taAdjNote" value="Penyesuaian saldo oleh Admin">
          </div>
          <div class="modal-actions">
            <button class="btn btn-outline" onclick="closeModal('modalTaAdjustSaldo')">Batal</button>
            <button class="btn btn-success" onclick="submitTaAdjustSaldo()"><i class="fas fa-check"></i> Terapkan Saldo</button>
          </div>
        </div>
      </div>

      <!-- MODAL MARKUP PRIBADI DOWNLINE (TELEADMIN) -->
      <div class="modal" id="modalTaMarkup">
        <div class="modal-content">
          <div class="modal-header">
            <h3><i class="fas fa-user-tag text-purple"></i> Setel Markup Pribadi Downline</h3>
            <button class="modal-close" onclick="closeModal('modalTaMarkup')"><i class="fas fa-xmark"></i></button>
          </div>
          <input type="hidden" id="taMkTeleId">
          <div class="banner banner-info">
            <i class="fas fa-info-circle"></i>
            <div>Member: <b id="taMkNameTxt">-</b><br>Markup Global Toko: <b id="taMkGlobalTxt">+Rp 0</b></div>
          </div>
          <label class="switch-row" style="margin-bottom:12px;">
            <span class="sw-label">Gunakan Markup Global Toko (Default)</span>
            <span class="switch"><input type="checkbox" id="taMkUseGlobal" onchange="document.getElementById('taMkCustomWrap').style.display=this.checked?'none':'block'"><span class="slider"></span></span>
          </label>
          <div class="form-group" id="taMkCustomWrap">
            <label>Nominal Markup Khusus Member Ini (Rp)</label>
            <input type="number" id="taMkCustomVal" min="0" step="100" placeholder="Contoh: 1500" style="font-weight:800;">
          </div>
          <div class="modal-actions">
            <button class="btn btn-outline" onclick="closeModal('modalTaMarkup')">Batal</button>
            <button class="btn btn-purple" onclick="submitTaDownlineMarkup()"><i class="fas fa-check"></i> Simpan Markup</button>
          </div>
        </div>
      </div>

      <!-- MODAL UBAH STATUS TRANSAKSI DOWNLINE (TELEADMIN) -->
      <div class="modal" id="modalTaTrxStatus">
        <div class="modal-content">
          <div class="modal-header">
            <h3><i class="fas fa-pen-to-square text-warn"></i> Override Status Transaksi Downline</h3>
            <button class="modal-close" onclick="closeModal('modalTaTrxStatus')"><i class="fas fa-xmark"></i></button>
          </div>
          <input type="hidden" id="taStRefId">
          <div class="banner banner-warn">
            <i class="fas fa-shield-halved"></i>
            <div>RefID: <b class="mono" id="taStRefTxt">-</b><br><span id="taStItemTxt">-</span><br><small>Jika diubah ke GAGAL,
                saldo otomatis di-refund ke downline. Jika dikembalikan ke BERHASIL/PENDING, saldo downline dipotong
                kembali.</small></div>
          </div>
          <div class="form-group">
            <label>Status Baru</label>
            <select id="taStNewStatus">
              <option value="BERHASIL">BERHASIL</option>
              <option value="PENDING">PENDING</option>
              <option value="GAGAL">GAGAL (Auto-Refund Saldo Downline)</option>
            </select>
          </div>
          <div class="form-group">
            <label>SN / Token Resmi</label>
            <input type="text" id="taStNewSn" placeholder="Masukkan SN atau token...">
          </div>
          <div class="form-group">
            <label>Catatan / Keterangan (Dikirim ke Bot Downline)</label>
            <input type="text" id="taStNewNote" placeholder="Contoh: Transaksi sukses diproses">
          </div>
          <div class="modal-actions">
            <button class="btn btn-outline" onclick="closeModal('modalTaTrxStatus')">Batal</button>
            <button class="btn btn-success" onclick="submitTaTrxStatus()"><i class="fas fa-floppy-disk"></i> Simpan &amp;
              Notifikasi User</button>
          </div>
        </div>
      </div>

      <!-- ================= TAB: DOKUMENTASI LENGKAP API 2 (KAJE STORE) ================= -->
      <div id="tabDocapi2" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-book-bookmark text-blue"></i> Dokumentasi
                Lengkap Integrasi Server 2 (KaJe Store)</div>
              <div class="card-sub" style="margin-bottom:0;">Panduan integrasi resmi: endpoint sentral, format request/response,
                autentikasi header, dan webhook report.</div>
            </div>
            <button class="btn btn-primary btn-sm" onclick="checkKajeBalanceAdmin()"><i class="fas fa-wallet"></i> Cek Saldo KaJe
              Upstream</button>
          </div>
          <div class="grid grid-2" style="margin-bottom:16px;">
            <div class="card" style="background:#eff6ff !important; border:1.5px solid #bfdbfe !important;">
              <b style="font-size:12px; color:#002dbb;"><i class="fas fa-circle-info"></i> Ringkasan Spesifikasi Server 2</b>
              <div class="kv" style="margin-top:8px;">
                <div class="k">Nama Gateway</div>
                <div class="v">KaJe Store API (Server 2)</div>
                <div class="k">Base URL Upstream</div>
                <div class="v mono">https://end.kaje-store.com</div>
                <div class="k">Central Gateway</div>
                <div class="v mono">https://dompul.shop/h2h/api (api=api2)</div>
                <div class="k">Autentikasi Upstream</div>
                <div class="v mono">Header x-api-key</div>
                <div class="k">IP Inbound Webhook</div>
                <div class="v mono text-success">103.196.155.250</div>
                <div class="k">Dompet Pemotongan</div>
                <div class="v mono text-blue">saldo_api2 (Terpisah)</div>
              </div>
            </div>
            <div class="card" style="background:#f8fafc !important; border:1.5px solid #d2e0f5 !important;">
              <b style="font-size:12px; color:#0f172a;"><i class="fas fa-bolt"></i> Contoh Request Cepat (cURL)</b>
              <pre style="margin-top:6px; max-height:160px; font-size:10px;">curl -X POST "https://dompul.shop/h2h/api" \
      -H "Content-Type: application/json" \
      -H "X-API-KEY: dt17_mitra_key" \
      -d '{
        "action": "order",
        "api": "api2",
        "kode_produk": "PRD001",
        "target": "081234567890",
        "refid": "TRX_KAJE_001"
      }'</pre>
            </div>
          </div>
          <div class="card" style="margin-bottom:14px;">
            <div class="card-title" style="font-size:13px; color:#002dbb;"><i class="fas fa-list-check"></i> Daftar Endpoint KaJe
              Store via Central Gateway</div>
            <div class="table-wrap" style="margin-top:8px;">
              <table>
                <thead>
                  <tr>
                    <th>Action</th>
                    <th>Method</th>
                    <th>Fungsi</th>
                    <th>Payload Penting</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><code>list</code> / <code>detail</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Ambil katalog produk detail realtime</td>
                    <td><code>{"action":"list", "api":"api2"}</code></td>
                  </tr>
                  <tr>
                    <td><code>summary</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Ambil ringkasan produk (cepat)</td>
                    <td><code>{"action":"summary", "api":"api2"}</code></td>
                  </tr>
                  <tr>
                    <td><code>promo</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Cek promo nomor tujuan</td>
                    <td><code>{"action":"promo", "api":"api2", "destination":"08xx", "code_promo":"..."}</code></td>
                  </tr>
                  <tr>
                    <td><code>order</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Eksekusi pembelian produk KaJe</td>
                    <td><code>{"action":"order", "api":"api2", "kode_produk":"...", "target":"..."}</code></td>
                  </tr>
                  <tr>
                    <td><code>status</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Cek status transaksi KaJe</td>
                    <td><code>{"action":"status", "api":"api2", "refid":"..."}</code></td>
                  </tr>
                  <tr>
                    <td><code>balance</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Cek sisa saldo akun pusat KaJe</td>
                    <td><code>{"action":"balance", "api":"api2"}</code></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= TAB: LIVECHAT ADMIN ================= -->
      <div id="tabLivechat" style="display:none;">
        <div class="card">
          <div
            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div>
              <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-comments text-blue"></i> Pusat Pengelola
                Livechat Member</div>
              <div class="card-sub" style="margin-bottom:0;">Balas pesan member secara realtime, mulai chat baru ke user mana
                saja, atau hapus riwayat livechat.</div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
              <select id="lcNewUserSelect" style="min-width:210px; width:auto; font-weight:700;">
                <option value="">-- Mulai Chat Baru ke User --</option>
              </select>
              <button type="button" class="btn btn-success btn-sm" onclick="startAdminNewLivechat()"><i class="fas fa-plus"></i>
                Chat Baru</button>
              <button type="button" class="btn btn-outline btn-sm"
                onclick="loadAdminLivechatList(true)"><i class="fas fa-rotate"></i> Segarkan</button>
            </div>
          </div>
          <div class="grid grid-2" style="grid-template-columns:minmax(260px, 340px) 1fr; align-items:start;">
            <div style="background:#f8fafc; border:1.5px solid #d2e0f5; border-radius:12px; padding:10px;">
              <div class="search-wrap" style="margin-bottom:10px;"><i class="fas fa-magnifying-glass"></i><input type="text"
                  id="lcThreadSearch" placeholder="Cari username / pesan..." oninput="renderAdminLivechatList()"></div>
              <div id="lcThreadList" style="max-height:480px; overflow-y:auto; display:flex; flex-direction:column; gap:6px;">
                <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat daftar chat...</div>
              </div>
            </div>
            <div
              style="background:#ffffff; border:1.5px solid #bfdbfe; border-radius:12px; overflow:hidden; display:flex; flex-direction:column; height:540px;">
              <div id="lcChatHeader"
                style="background:linear-gradient(135deg,#002dbb,#0050d8); color:#fff; padding:12px 14px; display:flex; justify-content:space-between; align-items:center; gap:8px;">
                <div><b id="lcActiveUserTitle" style="font-size:13px;">Pilih Percakapan</b>
                  <div id="lcActiveUserSub" style="font-size:10px; color:#bfdbfe;">Klik salah satu user di kiri atau buat chat
                    baru</div>
                </div>
                <button type="button" id="btnLcDeleteThread" class="btn btn-danger btn-sm" style="display:none;"
                  onclick="deleteAdminLivechat()"><i class="fas fa-trash"></i> Hapus Livechat</button>
              </div>
              <div id="lcAdminMsgBox"
                style="flex:1; overflow-y:auto; padding:14px; background:#f0f4fc; display:flex; flex-direction:column; gap:8px;">
                <div class="empty" style="margin:auto;"><i class="fas fa-comments"></i>Belum ada percakapan yang dibuka</div>
              </div>
              <div style="padding:10px; background:#ffffff; border-top:1.5px solid #d2e0f5; display:flex; gap:8px;">
                <input type="text" id="lcAdminReplyInput" placeholder="Ketik balasan untuk user..."
                  onkeydown="if(event.key==='Enter')sendAdminLivechatMsg()" disabled>
                <button type="button" id="btnLcAdminSend" class="btn btn-primary btn-sm" onclick="sendAdminLivechatMsg()"
                  disabled><i class="fas fa-paper-plane"></i> Kirim</button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= TAB: SETTINGS (TERKELOMPOK BERDASARKAN KEGUNAAN) ================= -->
      <div id="tabSettings" style="display:none;">
        <div class="sub-group-bar" id="settingsSubNav">
          <button type="button" class="sub-group-btn active" data-sub="api_server"
            onclick="switchSettingsSub('api_server')"><i class="fas fa-server text-blue"></i> API &amp; Server</button>
          <button type="button" class="sub-group-btn" data-sub="payment"
            onclick="switchSettingsSub('payment')"><i class="fas fa-credit-card text-success"></i> Pembayaran &amp; Topup</button>
          <button type="button" class="sub-group-btn" data-sub="bot_notif"
            onclick="switchSettingsSub('bot_notif')"><i class="fab fa-telegram text-purple"></i> Bot &amp; Notif Stok</button>
          <button type="button" class="sub-group-btn" data-sub="appearance"
            onclick="switchSettingsSub('appearance')"><i class="fas fa-bullhorn text-warn"></i> Running Text</button>
          <button type="button" class="sub-group-btn" data-sub="debug_center"
            onclick="switchSettingsSub('debug_center')"><i class="fas fa-bug text-danger"></i> Debug Center</button>
          <button type="button" class="sub-group-btn" data-sub="panel_prefs"
            onclick="switchSettingsSub('panel_prefs')"><i class="fas fa-sliders text-blue"></i> Preferensi &amp; Akun</button>
        </div>

        <!-- GRUP 1: API & SERVER PUSAT + DOKUMEN API 2 -->
        <div id="setSub_api_server">
          <div class="card" style="border-color:rgba(220,38,38,0.45); background:#fffbfb !important;">
            <div
              style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
              <div>
                <div class="card-title" style="margin-bottom:2px; color:#991b1b !important;">
                  <i class="fas fa-screwdriver-wrench text-danger"></i> Saklar Maintenance Per-API (Stok 0 &amp; Nonaktifkan Push)
                </div>
                <div class="card-sub" style="margin-bottom:0;">Jika diaktifkan (ON), seluruh stok produk API terkait di web user
                  menjadi <b>0</b> dengan indikator <b>MAINTENANCE</b>, serta pemicu push stok Telegram/FCM API tersebut
                  dimatikan.
                </div>
              </div>
              <small id="maintLastSyncTxt" class="mono text-sub">-</small>
            </div>
            <div class="grid grid-3" style="gap:10px; margin-bottom:10px;">
              <label class="switch-row" style="margin-bottom:0; background:#ffffff !important; border-color:#fecaca !important;">
                <span><span class="sw-label">Maintenance API 1 <span id="maintBadgeApi1" class="badge badge-success" style="margin-left:4px;">NORMAL</span></span>
                <div class="sw-desc">XLA V1 (Nol-kan stok &amp; matikan push XLA)</div></span>
                <span class="switch"><input type="checkbox" id="maintApi1" onchange="saveApiMaintenanceConfig()"><span class="slider"></span></span>
              </label>
              <label class="switch-row" style="margin-bottom:0; background:#ffffff !important; border-color:#fecaca !important;">
                <span><span class="sw-label">Maintenance API 2 <span id="maintBadgeApi2" class="badge badge-success" style="margin-left:4px;">NORMAL</span></span>
                <div class="sw-desc">XDA V2 (Nol-kan stok &amp; matikan push XDA)</div></span>
                <span class="switch"><input type="checkbox" id="maintApi2" onchange="saveApiMaintenanceConfig()"><span class="slider"></span></span>
              </label>
              <label class="switch-row" style="margin-bottom:0; background:#ffffff !important; border-color:#fecaca !important;">
                <span><span class="sw-label">Maintenance API 4 <span id="maintBadgeApi4" class="badge badge-success" style="margin-left:4px;">NORMAL</span></span>
                <div class="sw-desc">PPOB &amp; E-Wallet (Nol-kan stok PPOB)</div></span>
                <span class="switch"><input type="checkbox" id="maintApi4" onchange="saveApiMaintenanceConfig()"><span class="slider"></span></span>
              </label>
            </div>
            <button type="button" class="btn btn-danger btn-sm"
              onclick="saveApiMaintenanceConfig()"><i class="fas fa-floppy-disk"></i> Simpan Status Maintenance API</button>
          </div>

          <div class="grid grid-2">
            <div class="card">
              <div class="card-title"><i class="fas fa-server"></i> Saklar Status API Server</div>
              <div class="card-sub">Aktif/matikan jalur server produksi yang dipakai user bertransaksi</div>
              <div id="apiStatusBox">
                <label class="switch-row"><span><span class="sw-label">API 1 (AkrabStable)</span>
                  <div class="sw-desc">Server transaksi XL Akrab utama</div>
                  </span><span class="switch"><input type="checkbox" id="statusApi1" onchange="saveApiStatusConfig()"><span
                    class="slider"></span></span>
                </label>
                <label class="switch-row"><span><span class="sw-label">API 2 (KaJe Store)</span>
                  <div class="sw-desc">Server transaksi &amp; paket data KaJe Store</div>
                  </span><span class="switch"><input type="checkbox" id="statusApi2" onchange="saveApiStatusConfig()"><span
                    class="slider"></span></span>
                </label>
                <label class="switch-row"><span><span class="sw-label">API 3 (ICS Store)</span>
                  <div class="sw-desc">Server transaksi ICS Store (Dompet API 3)</div>
                  </span><span class="switch"><input type="checkbox" id="statusApi3" onchange="saveApiStatusConfig()"><span class="slider"></span></span>
                </label>

                <label class="switch-row"><span><span class="sw-label">API 4 (OkeConnect)</span>
                  <div class="sw-desc">Server PPOB, Pulsa &amp; E-Wallet</div>
                  </span><span class="switch"><input type="checkbox" id="statusApi4" onchange="saveApiStatusConfig()"><span
                    class="slider"></span></span>
                </label>
              </div>
              <button class="btn btn-success btn-sm" onclick="saveApiStatusConfig()"><i class="fas fa-floppy-disk"></i> Simpan
                Status API</button>
            </div>

            <div class="card" style="border-color:rgba(0,45,187,0.35);">
              <div class="card-title"><i class="fas fa-server text-blue"></i> Kredensial Server 1 (AkrabStable - XL Akrab)</div>
              <div class="card-sub">Kode reseller, PIN, password akun, dan API Key pusat</div>
              <div class="grid grid-2" style="gap:8px;">
                <div class="form-group"><label>Kode Reseller</label><input type="text" id="api1KodeReseller"
                    placeholder="NF00514">
                </div>
                <div class="form-group"><label>PIN Transaksi</label><input type="text" id="api1Pin" placeholder="190229"></div>
              </div>
              <div class="form-group"><label>Password Akun Pusat</label><input type="text" id="api1Password"
                  placeholder="rexxy34">
              </div>
              <div class="form-group"><label>API Key Katalog (apiKeyOld)</label><input type="text" id="api1ApiKeyOld"
                  placeholder="B06F40AE-F31F-4E02-99BE-B82A81C14BA0"></div>
              <div class="form-group"><label>API Key Status Trx (apiKeyStatus)</label><input type="text" id="api1ApiKeyStatus"
                  placeholder="B06F40AE-F31F-4E02-99BE-B82A81C14BA0"></div>
              <div class="grid grid-2" style="gap:8px;">
                <div class="form-group"><label>Base URL Order Baru</label><input type="text" id="api1BaseUrlNew"
                    placeholder="http://213.163.206.110:3333/api"></div>
                <div class="form-group"><label>Base URL Katalog/Status Lama</label><input type="text" id="api1BaseUrlOld"
                    placeholder="https://panel.khfy-store.com/api_v2"></div>
              </div>
              <button class="btn btn-primary btn-sm" onclick="saveApi1Config()"><i class="fas fa-floppy-disk"></i> Simpan
                Kredensial Server 1</button>
            </div>
          </div>

          <div class="grid grid-2">
            <div class="card" style="border-color:rgba(2,132,199,0.35);">
              <div class="card-title"><i class="fas fa-cubes text-blue"></i> Kredensial Server 2 (KaJe Store)</div>
              <div class="card-sub">API Key x-api-key dan Base URL KaJe Store</div>
              <div class="form-group"><label>KaJe API Key (x-api-key)</label><input type="text" id="api2ApiKey"
                  placeholder="343af6b9d7f2f75acb6cb941ee44b443e2c9197b7180a7a5a6668d9da2bd"></div>
              <div class="form-group"><label>Base URL Server KaJe</label><input type="text" id="api2BaseUrl"
                  placeholder="https://end.kaje-store.com"></div>
              <div style="display:flex; gap:8px;">
                <button type="button" class="btn btn-primary btn-sm" onclick="saveApi2Config()"><i class="fas fa-floppy-disk"></i>
                  Simpan Server 2</button>
                <button type="button" class="btn btn-outline btn-sm"
                  onclick="checkKajeBalanceAdmin()"><i class="fas fa-wallet"></i>
                  Cek Saldo KaJe</button>
              </div>
            </div>

            <div class="card" style="border-color:rgba(124,58,237,0.35);">
              <div class="card-title"><i class="fas fa-store text-purple"></i> Kredensial Server 3 (ICS Store)</div>
              <div class="card-sub">API Secret Key Bearer dan Base URL ICS Store</div>
              <div class="form-group"><label>ICS Secret Key (Bearer)</label><input type="text" id="api3SecretKey"
                  placeholder="ICS_sk_xxxxxxxxxxxxxxxx"></div>
              <div class="form-group"><label>Base URL Server ICS</label><input type="text" id="api3BaseUrl"
                  placeholder="https://api.ics-store.my.id/api/reseller"></div>
              <div style="display:flex; gap:8px;">
                <button type="button" class="btn btn-purple btn-sm" onclick="saveApi3Config()"><i class="fas fa-floppy-disk"></i>
                  Simpan Server 3</button>
                <button type="button" class="btn btn-outline btn-sm"
                  onclick="checkIcsBalanceAdmin()"><i class="fas fa-wallet"></i>
                  Cek Saldo ICS</button>
              </div>
            </div>

            <div class="card" style="border-color:rgba(16,185,129,0.35);">
              <div class="card-title"><i class="fas fa-key text-success"></i> Kredensial Server 4 (OkeConnect - PPOB)</div>
              <div class="card-sub">Member ID, PIN, password, dan Catalog ID jalur PPOB</div>
              <div class="grid grid-2" style="gap:8px;">
                <div class="form-group"><label>Member ID</label><input type="text" id="okMemberId" placeholder="OK980710"></div>
                <div class="form-group"><label>PIN Transaksi</label><input type="text" id="okPin" placeholder="0502"></div>
              </div>
              <div class="form-group"><label>Password API Pusat</label><input type="text" id="okPassword"
                  placeholder="wasalamL050">
              </div>
              <div class="grid grid-2" style="gap:8px;">
                <div class="form-group"><label>Catalog ID</label><input type="text" id="okCatalogId"
                    placeholder="905ccd028329b0a">
                </div>
                <div class="form-group"><label>Base URL Transaksi</label><input type="text" id="okBaseUrl"
                    placeholder="https://h2h.okeconnect.com/trx"></div>
              </div>
              <button class="btn btn-success btn-sm" onclick="saveOkeConnectConfig()"><i class="fas fa-floppy-disk"></i> Simpan
                Server 4</button>
            </div>
          </div>

          <!-- DOKUMEN API 2 TERINTEGRASI DI GRUP API -->
          <div class="card">
            <div
              style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
              <div>
                <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-book-bookmark text-blue"></i> Dokumentasi
                  Integrasi Server 2 (KaJe Store)</div>
                <div class="card-sub" style="margin-bottom:0;">Panduan integrasi resmi: endpoint sentral, format request/response,
                  dan webhook report.</div>
              </div>
              <button class="btn btn-primary btn-sm" onclick="checkKajeBalanceAdmin()"><i class="fas fa-wallet"></i> Cek Saldo
                KaJe Upstream</button>
            </div>
            <div class="grid grid-2" style="margin-bottom:14px;">
              <div class="card" style="background:#eff6ff !important; border:1.5px solid #bfdbfe !important; margin-bottom:0;">
                <b style="font-size:12px; color:#002dbb;"><i class="fas fa-circle-info"></i> Ringkasan Spesifikasi Server 2</b>
                <div class="kv" style="margin-top:8px;">
                  <div class="k">Nama Gateway</div>
                  <div class="v">KaJe Store API (Server 2)</div>
                  <div class="k">Base URL Upstream</div>
                  <div class="v mono">https://end.kaje-store.com</div>
                  <div class="k">Central Gateway</div>
                  <div class="v mono">https://dompul.shop/h2h/api (api=api2)</div>
                  <div class="k">Autentikasi Upstream</div>
                  <div class="v mono">Header x-api-key</div>
                  <div class="k">IP Inbound Webhook</div>
                  <div class="v mono text-success">103.196.155.250</div>
                  <div class="k">Dompet Pemotongan</div>
                  <div class="v mono text-blue">saldo_api2 (Terpisah)</div>
                </div>
              </div>
              <div class="card" style="background:#f8fafc !important; border:1.5px solid #d2e0f5 !important; margin-bottom:0;">
                <b style="font-size:12px; color:#0f172a;"><i class="fas fa-bolt"></i> Contoh Request Cepat (cURL)</b>
                <pre style="margin-top:6px; max-height:150px; font-size:10px;">curl -X POST "https://dompul.shop/h2h/api" \
  -H "Content-Type: application/json" \
  -H "X-API-KEY: dt17_mitra_key" \
  -d '{"action":"order","api":"api2","kode_produk":"PRD001","target":"081234567890","refid":"TRX_KAJE_001"}'</pre>
              </div>
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Action</th>
                    <th>Method</th>
                    <th>Fungsi</th>
                    <th>Payload Penting</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><code>list</code> / <code>detail</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Ambil katalog produk detail realtime</td>
                    <td><code>{"action":"list", "api":"api2"}</code></td>
                  </tr>
                  <tr>
                    <td><code>summary</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Ambil ringkasan produk (cepat)</td>
                    <td><code>{"action":"summary", "api":"api2"}</code></td>
                  </tr>
                  <tr>
                    <td><code>promo</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Cek promo nomor tujuan</td>
                    <td><code>{"action":"promo", "api":"api2", "destination":"08xx", "code_promo":"..."}</code></td>
                  </tr>
                  <tr>
                    <td><code>order</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Eksekusi pembelian produk KaJe</td>
                    <td><code>{"action":"order", "api":"api2", "kode_produk":"...", "target":"..."}</code></td>
                  </tr>
                  <tr>
                    <td><code>status</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Cek status transaksi KaJe</td>
                    <td><code>{"action":"status", "api":"api2", "refid":"..."}</code></td>
                  </tr>
                  <tr>
                    <td><code>balance</code></td>
                    <td><span class="badge badge-success">POST</span></td>
                    <td>Cek sisa saldo akun pusat KaJe</td>
                    <td><code>{"action":"balance", "api":"api2"}</code></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- GRUP 2: GATEWAY PEMBAYARAN (METODE TOPUP & INDOPAY) -->
        <div id="setSub_payment" style="display:none;">
          <div class="card" style="margin-bottom:16px; border-color:rgba(59,130,246,0.4);">
            <div class="card-title"><i class="fas fa-money-check-dollar text-blue"></i> Kredensial IndoPay (Auto-Mutasi Topup)
            </div>
            <div class="card-sub">Digunakan untuk mengacak 3 digit nominal unik dan memeriksa mutasi saldo otomatis setiap 4
              detik.</div>
            <div class="grid grid-2" style="gap:10px;">
              <div class="form-group"><label>IndoPay UID</label><input type="text" id="indoPayUid"
                  placeholder="Contoh: 253740562610697"></div>
              <div class="form-group"><label>IndoPay API Key</label><input type="text" id="indoPayApiKey"
                  placeholder="Contoh: IPY-6BE4A903D862"></div>
            </div>
            <div id="indoPayCfgStatus" style="font-size:10.5px; margin-bottom:10px; color:var(--text-sub);"></div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button type="button" class="btn btn-primary btn-sm" id="btnSaveIndoPayCfg"
                onclick="saveIndoPayConfigAdmin()"><i class="fas fa-floppy-disk"></i> Simpan Kredensial IndoPay</button>
              <button type="button" class="btn btn-outline btn-sm"
                onclick="loadIndoPayConfigAdmin(true)"><i class="fas fa-rotate"></i> Muat Ulang</button>
            </div>
          </div>
          <div id="slotMetodetopup"></div>
        </div>

        <!-- GRUP 3: BOT & NOTIFIKASI TELEGRAM -->
        <div id="setSub_bot_notif" style="display:none;">
          <div class="card" style="margin-bottom:16px; border-color:rgba(139,92,246,0.4);">
            <div class="card-title"><i class="fab fa-telegram text-purple"></i> Bot Telegram &amp; Webhook Confirm Topup</div>
            <div class="card-sub">Kirim notifikasi topup ke Grup/Topic Telegram dengan tombol Terima &amp; Tolak sekali pakai
              (auto-hapus tombol).</div>
            <div class="grid grid-2" style="gap:10px;">
              <div class="form-group"><label>Bot Token Telegram</label><input type="password" id="teleBotToken"
                  placeholder="Contoh: 8926295191:AAF2x-e..."></div>
              <div class="form-group"><label>Chat ID / Group ID</label><input type="text" id="teleChatId"
                  placeholder="Contoh: -1003824292653"></div>
            </div>
            <div class="grid grid-2" style="gap:10px;">
              <div class="form-group"><label>Topic ID / Thread ID (Opsional)</label><input type="text" id="teleTopicId"
                  placeholder="Kosongkan jika bukan forum"></div>
              <div class="form-group"><label>Telegram User ID Admin (Pisahkan koma)</label><input type="text"
                  id="teleAdminUserIds" placeholder="Contoh: 123456789, 987654321"></div>
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap; margin-top:4px; margin-bottom:10px;">
              <button class="btn btn-purple btn-sm" onclick="saveTelegramConfigAdmin()"><i class="fas fa-floppy-disk"></i> Simpan
                Token &amp; Chat ID</button>
              <button class="btn btn-success btn-sm" onclick="setTelegramWebhookAdmin()"><i class="fas fa-link"></i> Kaitkan
                Webhook (systele.php)</button>
              <button class="btn btn-danger btn-sm" onclick="deleteTelegramWebhookAdmin()"><i class="fas fa-link-slash"></i>
                Putuskan Webhook</button>
              <button class="btn btn-outline btn-sm" onclick="checkTelegramWebhookAdmin()"><i class="fas fa-satellite"></i> Cek
                Status</button>
            </div>
            <pre id="teleWebhookLog" style="max-height:120px; font-size:9px; display:none;"></pre>
          </div>
          <div id="slotNotifstok"></div>
        </div>

        <!-- GRUP 4: TAMPILAN WEB (RUNNING TEXT) -->
        <div id="setSub_appearance" style="display:none;">
          <div id="slotRunningtext"></div>
        </div>

        <!-- GRUP 5: DEBUG CENTER & MONITORING -->
        <div id="setSub_debug_center" style="display:none;">
          <div id="slotDebug"></div>
        </div>

        <!-- GRUP 6: PREFERENSI PANEL, SUARA & AKUN ADMIN -->
        <div id="setSub_panel_prefs" style="display:none;">
          <div class="grid grid-2">
            <div class="card">
              <div class="card-title"><i class="fas fa-sliders"></i> Preferensi Panel &amp; Manajemen Waktu</div>
              <div class="card-sub">Pengaturan waktu komprehensif, limit propagasi data, dan auto-refresh mandiri per-menu</div>
              <div class="grid grid-2" style="gap:10px;">
                <div class="form-group"><label>Limit Data Per Halaman</label>
                  <select id="setPerPage">
                    <option value="10">10 Baris per Halaman</option>
                    <option value="15">15 Baris per Halaman</option>
                    <option value="25">25 Baris per Halaman</option>
                    <option value="50" selected>50 Baris per Halaman (Default)</option>
                    <option value="100">100 Baris per Halaman</option>
                  </select>
                </div>
                <div class="form-group"><label>Auto-Refresh Saldo KHFY Pusat (detik)</label><input type="number"
                    id="setKhfyRefreshInterval" min="0" max="3600" value="30" placeholder="0 = Nonaktif"></div>
              </div>
              <div class="grid grid-2" style="gap:10px;">
                <div class="form-group"><label>Batas Deteksi TRX Nyangkut (menit)</label><input type="number" id="setStuckMinutes"
                    min="0" max="1440" value="30" placeholder="0 = Matikan"></div>
                <div class="form-group"><label>Batas Topup Pending Basi (menit)</label><input type="number"
                    id="setTopupStaleMinutes" min="0" max="1440" value="60" placeholder="0 = Matikan"></div>
              </div>
              <div class="grid grid-2" style="gap:10px;">
                <div class="form-group"><label>Interval Refresh Global Cadangan (detik)</label><input type="number"
                    id="setRefreshInterval" min="0" max="300" value="5" placeholder="0 = Nonaktif"></div>
                <div class="form-group"><label>PIN Kunci Panel (kosong = 1234)</label><input type="password" id="setLockPin"
                    placeholder="PIN 4-6 digit"></div>
              </div>
              <div
                style="margin: 12px 0 6px 0; padding: 10px 12px; background: #eef5ff; border: 1.5px solid #bfdbfe; border-radius: 10px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                  <b style="font-size:11px; color:#002dbb;"><i class="fas fa-stopwatch"></i> Interval Auto-Refresh Per Menu / Tab</b>
                  <button type="button" class="btn btn-outline btn-sm" onclick="renderTabRefreshSettings()"
                    style="padding:2px 8px; font-size:9px;"><i class="fas fa-rotate"></i> Deteksi Tab Baru</button>
                </div>
                <div class="card-sub" style="margin-bottom:8px; font-size:10px;">Setiap menu dapat disegarkan mandiri (0 = matikan
                  auto-refresh menu terkait).</div>
                <div id="menuRefreshConfigContainer"
                  style="display:flex; flex-direction:column; gap:6px; max-height:220px; overflow-y:auto; padding-right:4px;">
                </div>
              </div>
              <div
                style="margin: 10px 0; padding: 10px 12px; background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 10px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                  <b style="font-size:11px; color:#047857;"><i class="fas fa-volume-high"></i> Suara Notifikasi Admin (Hybrid APK &amp; Hosting)</b>
                  <div style="display:flex; gap:5px;">
                    <button type="button" class="btn btn-outline btn-sm" style="padding:2px 8px; font-size:9px;"
                      onclick="paPlayNotifHybrid(true)"><i class="fas fa-play"></i> Tes Nada</button>
                    <button type="button" class="btn btn-success btn-sm" style="padding:2px 8px; font-size:9px;"
                      onclick="paAnnounceTopupSound(50123, true)"><i class="fas fa-bullhorn"></i> Tes Topup</button>
                  </div>
                </div>
                <label class="switch-row"
                  style="margin-bottom:6px; background:#ffffff !important;"><span><span class="sw-label">Nada Dering Notifikasi Admin (notif.ogg)</span>
                  <div class="sw-desc">Bunyi saat ada Chat, Aktivasi, Topup, Pre-Order, atau Darurat baru</div>
                  </span><span class="switch"><input type="checkbox" id="setAdminNotifSound" checked><span class="slider"></span></span>
                </label>
                <label class="switch-row"
                  style="margin-bottom:0; background:#ffffff !important;"><span><span class="sw-label">Bacakan Nominal Permintaan Topup Saldo</span>
                  <div class="sw-desc">Putar notif.ogg sampai habis lalu ucapkan nominal topup baru</div>
                  </span><span class="switch"><input type="checkbox" id="setAdminTopupVoice" checked><span class="slider"></span></span>
                </label>
              </div>
              <label class="switch-row"><span><span class="sw-label">Mode Maintenance</span>
                <div class="sw-desc">Tampilkan banner peringatan sistem di panel</div>
                </span><span class="switch"><input type="checkbox" id="setMaintenance" onchange="setMaintenance(this.checked)"><span class="slider"></span></span>
              </label>
              <label class="switch-row"><span><span class="sw-label">Kunci Otomatis Saat Idle</span>
                <div class="sw-desc">Kunci panel setelah 10 menit tidak aktif</div>
                </span><span class="switch"><input type="checkbox" id="setAutoLock" checked><span class="slider"></span></span>
              </label>
              <div style="margin-top:12px;"><button class="btn btn-success btn-sm"
                  onclick="savePanelPreferences()"><i class="fas fa-floppy-disk"></i> Simpan Preferensi</button></div>
            </div>

            <div class="card">
              <div class="card-title"><i class="fas fa-user-gear"></i> Akun Saya &amp; Alat Berbahaya</div>
              <div class="card-sub">Ganti password admin dan alat pembersihan</div>
              <div class="form-group"><label>Password Lama</label><input type="password" id="ownOldPass"
                  placeholder="Password lama"></div>
              <div class="form-group"><label>Password Baru</label><input type="password" id="ownNewPass"
                  placeholder="Password baru (min 6 karakter)"></div>
              <button class="btn btn-warning btn-sm" onclick="changeOwnPassword()"><i class="fas fa-key"></i> Ganti Password
                Saya</button>
              <hr style="border:none; border-top:1px solid var(--border-color); margin:16px 0;">
              <div class="card-sub" style="color:#fca5a5;"><i class="fas fa-triangle-exclamation"></i> Zona Berbahaya</div>
              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button class="btn btn-outline btn-sm" onclick="cleanPanelCache()"><i class="fas fa-broom"></i> Bersihkan Cache
                  Panel</button>
                <button class="btn btn-danger btn-sm" onclick="resetAllPanelData()"><i class="fas fa-radiation"></i> Reset Data
                  Panel</button>
              </div>
              <div style="margin-top:14px;" class="kv" id="storageInfoBox"></div>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- ================= MODALS ================= -->

    <!-- ================= TAB: MANAJEMEN DOWNLINE & TRANSFER API 1 (KHFY) ================= -->
    <div id="tabKhfydownline" style="display:none;">
      <div class="card">
        <div
          style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
          <div>
            <div class="card-title" style="margin-bottom:2px;"><i class="fas fa-sitemap text-blue"></i> Manajemen Downline, Akun
              Dedicated &amp; Transfer Saldo API 1</div>
            <div class="card-sub" style="margin-bottom:0;">Kelola jaringan downline pusat, akun dedicated eksternal (refresh
              manual per-akun untuk get token &amp; API Key), ubah PIN/Password, dan transfer saldo.</div>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-success btn-sm"
              onclick="openKhfyAddDownlineModal()"><i class="fas fa-user-plus"></i> + Daftarkan Downline</button>
            <button type="button" class="btn btn-purple btn-sm"
              onclick="openKhfyAddDedicatedModal()"><i class="fas fa-server"></i> + Tambah Akun Dedicated</button>
            <button type="button" class="btn btn-primary btn-sm"
              onclick="openKhfyTransferModal('', '', 0)"><i class="fas fa-paper-plane"></i> Transfer Saldo API 1</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="loadKhfyDownlines(true)"><i class="fas fa-rotate"></i>
              Segarkan Jaringan</button>
          </div>
        </div>
        <div class="grid grid-4" style="margin-bottom:14px;">
          <div class="stat-mini"><b class="text-blue" id="khfyDlUplineKode">-</b><small>Akun Upline Pusat</small></div>
          <div class="stat-mini"><b class="text-success" id="khfyDlUplineSaldo">Rp 0</b><small>Saldo KHFY Pusat</small></div>
          <div class="stat-mini"><b class="text-purple" id="khfyDlTotalCount">0</b><small>Downline / Dedicated</small></div>
          <div class="stat-mini"><b class="text-warn" id="khfyDlTotalSaldo">Rp 0</b><small>Akumulasi Saldo Downline</small></div>
        </div>
        <div class="toolbar">
          <div class="fg"><label>Tipe Jaringan Akun</label>
            <select id="khfyDlTypeFilter" onchange="renderKhfyDownlineTable()">
              <option value="ALL">Semua Akun (Downline + Dedicated)</option>
              <option value="DOWNLINE">Hanya Jaringan Downline Pusat</option>
              <option value="DEDICATED">Hanya Akun Dedicated Eksternal</option>
            </select>
          </div>
          <div class="fg grow"><label>Cari Akun (Kode Reseller / Nama / PIN / API Key)</label>
            <div class="search-wrap"><i class="fas fa-magnifying-glass"></i><input type="text" id="khfyDlSearchInput"
                placeholder="Ketik kode NFxxxxx, nama, atau API Key..." oninput="renderKhfyDownlineTable()"></div>
          </div>
          <div class="fg"><label>Urutkan</label>
            <select id="khfyDlSortSelect" onchange="renderKhfyDownlineTable()">
              <option value="kode_desc">Terbaru (Kode Terbesar)</option>
              <option value="kode_asc">Terlama (Kode Terkecil)</option>
              <option value="saldo_desc">Saldo Terbesar</option>
              <option value="markup_desc">Markup Terbesar</option>
              <option value="nama_asc">Nama A-Z</option>
            </select>
          </div>
        </div>
        <div class="banner banner-info" style="margin-bottom:12px;"><i class="fas fa-key"></i>
          <div><b>Info Akun Dedicated &amp; API Key:</b> Pengambilan token &amp; API Key permanen per-akun berjalan
            <b>manual tanpa auto-refresh</b>. Pada akun berlabel
            <span class="badge badge-cyan" style="font-size:9px;"><i class="fas fa-server"></i> DEDICATED</span>, klik tombol
            <b>Refresh / Get Token</b> pada baris akun terlebih dahulu untuk membuka menu kendali akun tersebut.
          </div>
        </div>
        <div class="table-wrap" style="max-height:520px; overflow-y:auto;">
          <table>
            <thead>
              <tr>
                <th>Kode &amp; Tipe</th>
                <th>Nama Akun</th>
                <th>Saldo KHFY</th>
                <th>Markup / Info</th>
                <th>PIN / Password / API Key</th>
                <th>Upline / Status</th>
                <th style="min-width:290px;">Aksi Manajemen</th>
              </tr>
            </thead>
            <tbody id="khfyDlTableBody">
              <tr>
                <td colspan="7" class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat daftar downline &amp; dedicated API
                  1...</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="count-info"><span id="khfyDlCountInfo">-</span></div>
      </div>
      <div class="card">
        <div
          style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
          <div>
            <div class="card-title" style="font-size:13px; margin-bottom:2px;"><i class="fas fa-clock-rotate-left text-blue"></i>
              Riwayat Transfer Saldo API 1 (Lokal)</div>
            <div class="card-sub" style="margin-bottom:0;">Catatan pengiriman saldo antar akun API 1 yang dieksekusi dari panel
              ini.</div>
          </div>
          <button type="button" class="btn btn-outline btn-sm" onclick="loadKhfyTransferLogs()"><i class="fas fa-rotate"></i> Muat
            Log</button>
        </div>
        <div class="table-wrap" style="max-height:240px; overflow-y:auto;">
          <table>
            <thead>
              <tr>
                <th>Waktu</th>
                <th>Admin</th>
                <th>Pengirim &rarr; Tujuan</th>
                <th>Nominal</th>
                <th>Sisa Saldo Pusat</th>
                <th>Keterangan Pusat</th>
              </tr>
            </thead>
            <tbody id="khfyTfLogsBody">
              <tr>
                <td colspan="6" class="empty">Belum ada riwayat transfer tercatat</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- MODAL TAMBAH DOWNLINE API 1 -->
    <div class="modal" id="modalKhfyAddDownline">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-user-plus text-success"></i> Daftarkan Downline API 1 Baru</h3>
          <button class="modal-close" onclick="closeModal('modalKhfyAddDownline')"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="banner banner-info"><i class="fas fa-circle-info"></i>
          <div>Sistem akan mendaftarkan reseller baru langsung di bawah akun pusat KHFY Anda dan menerbitkan
            <b>Kode Reseller (NFxxxxx)</b> secara otomatis.
          </div>
        </div>
        <div class="form-group"><label>Nama Reseller / Mitra</label><input type="text" id="khfyAddDlNama"
            placeholder="Contoh: Liana Cell"></div>
        <div class="form-group"><label>Alamat / Kota</label><input type="text" id="khfyAddDlAlamat" value="Indonesia"
            placeholder="Contoh: Indonesia Surabaya"></div>
        <div class="form-group"><label>Markup Harga (Rp)</label><input type="number" id="khfyAddDlMarkup" min="0" step="50"
            value="500" style="font-weight:800; color:#059669;"></div>
        <div id="khfyAddDlResultBox" style="display:none; margin-top:10px;"></div>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalKhfyAddDownline')">Tutup</button>
          <button type="button" class="btn btn-success" id="btnSubmitKhfyAddDl"
            onclick="submitAddKhfyDownline()"><i class="fas fa-check"></i> Daftarkan Sekarang</button>
        </div>
      </div>
    </div>

    <!-- MODAL TAMBAH AKUN DEDICATED EKSTERNAL -->
    <div class="modal" id="modalKhfyAddDedicated">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-server text-purple"></i> Tambah Akun Dedicated API 1</h3>
          <button class="modal-close" onclick="closeModal('modalKhfyAddDedicated')"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="banner banner-info"><i class="fas fa-shield-halved"></i>
          <div>Masukkan kredensial akun KHFY di luar jaringan downline pusat. Sistem akan memvalidasi login awal tanpa
            mengaktifkan auto-refresh.</div>
        </div>
        <div class="form-group"><label>Kode Reseller / Kode Seller (Contoh: NF01620)</label><input type="text" id="khfyDedKode"
            placeholder="NFxxxxx" style="text-transform:uppercase; font-family:monospace; font-weight:800;"></div>
        <div class="form-group"><label>PIN Transaksi (Sandi PIN)</label><input type="text" id="khfyDedPin"
            placeholder="Contoh: 1234" style="font-family:monospace;"></div>
        <div class="form-group"><label>Password Login KHFY</label><input type="text" id="khfyDedPass"
            placeholder="Masukkan password akun KHFY" style="font-family:monospace;"></div>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalKhfyAddDedicated')">Batal</button>
          <button type="button" class="btn btn-purple" id="btnSubmitKhfyAddDed"
            onclick="submitAddKhfyDedicated()"><i class="fas fa-floppy-disk"></i> Simpan Akun Dedicated</button>
        </div>
      </div>
    </div>

    <!-- MODAL GANTI PIN & PASSWORD PER AKUN KHFY -->
    <div class="modal" id="modalKhfySecurity">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-key text-warn"></i> Ganti PIN &amp; Password Akun KHFY</h3>
          <button class="modal-close" onclick="closeModal('modalKhfySecurity')"><i class="fas fa-xmark"></i></button>
        </div>
        <input type="hidden" id="khfySecKode">
        <input type="hidden" id="khfySecCurPin">
        <input type="hidden" id="khfySecCurPass">
        <div class="banner banner-warn"><i class="fas fa-lock"></i>
          <div>Target Akun: <b id="khfySecNamaTxt">-</b> (<code id="khfySecKodeTxt">-</code>)<br><small>Perubahan dieksekusi
              langsung menggunakan token login milik akun ini.</small></div>
        </div>
        <div style="background:#f8fafc; border:1.5px solid #bfdbfe; border-radius:10px; padding:12px; margin-bottom:12px;">
          <div class="form-group" style="margin-bottom:8px;"><label>PIN Baru (4 - 10 Digit Angka)</label><input type="text"
              id="khfySecNewPin" placeholder="Contoh: 050213" style="font-family:monospace; font-weight:800;"></div>
          <button type="button" class="btn btn-warning btn-sm btn-block" id="btnSubmitKhfySecPin"
            onclick="submitKhfyUpdatePin()"><i class="fas fa-shield-halved"></i> Simpan PIN Baru</button>
        </div>
        <div style="background:#f8fafc; border:1.5px solid #bfdbfe; border-radius:10px; padding:12px;">
          <div class="form-group" style="margin-bottom:8px;"><label>Password Baru</label><input type="text" id="khfySecNewPass"
              placeholder="Masukkan password baru..." style="font-family:monospace; font-weight:800;"></div>
          <button type="button" class="btn btn-primary btn-sm btn-block" id="btnSubmitKhfySecPass"
            onclick="submitKhfyUpdatePassword()"><i class="fas fa-key"></i> Simpan Password Baru</button>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalKhfySecurity')">Tutup</button>
        </div>
      </div>
    </div>

    <!-- MODAL SETEL MARKUP DOWNLINE API 1 -->
    <div class="modal" id="modalKhfyMarkupDownline">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-tags text-purple"></i> Setel Markup Downline API 1</h3>
          <button class="modal-close" onclick="closeModal('modalKhfyMarkupDownline')"><i class="fas fa-xmark"></i></button>
        </div>
        <input type="hidden" id="khfyMkKodeDown">
        <div class="banner banner-info"><i class="fas fa-user-tag"></i>
          <div>Downline: <b id="khfyMkNamaTxt">-</b> (<code id="khfyMkKodeTxt">-</code>)<br>Markup Saat Ini:
            <b id="khfyMkCurTxt">Rp 0</b>
          </div>
        </div>
        <div class="form-group"><label>Nominal Markup Baru (Rp)</label><input type="number" id="khfyMkNewVal" min="0" step="50"
            placeholder="Contoh: 2000" style="font-weight:800; color:#002dbb;"></div>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalKhfyMarkupDownline')">Batal</button>
          <button type="button" class="btn btn-purple" id="btnSubmitKhfyMk"
            onclick="submitKhfyMarkupDownline()"><i class="fas fa-floppy-disk"></i> Simpan Markup</button>
        </div>
      </div>
    </div>

    <!-- MODAL TRANSFER SALDO ANTAR AKUN API 1 -->
    <div class="modal" id="modalKhfyTransferSaldo">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-paper-plane text-blue"></i> Transfer Saldo Antar Akun API 1</h3>
          <button class="modal-close" onclick="closeModal('modalKhfyTransferSaldo')"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="banner banner-warn"><i class="fas fa-shield-halved"></i>
          <div>Sistem akan otomatis <b>generate token login akun pengirim</b> yang dipilih sebelum menembak transfer ke akun
            tujuan secara instan.</div>
        </div>
        <div class="form-group">
          <label>Akun Pengirim (Sumber Saldo)</label>
          <select id="khfyTfSelectPengirim" onchange="onKhfyTfSenderChange(this.value)" style="font-weight:700;">
            <option value="">-- Akun Pusat KHFY (Default) --</option>
          </select>
        </div>
        <div id="khfyTfSenderManualWrap"
          style="display:none; background:#f8fafc; border:1.5px dashed #bfdbfe; border-radius:10px; padding:10px; margin-bottom:10px;">
          <div class="grid grid-3" style="gap:6px;">
            <div class="form-group" style="margin-bottom:0;"><label>Kode Pengirim</label><input type="text"
                id="khfyTfKodePengirim" placeholder="NFxxxxx"
                style="text-transform:uppercase; font-family:monospace; font-weight:800;"></div>
            <div class="form-group" style="margin-bottom:0;"><label>PIN Pengirim</label><input type="text" id="khfyTfPinPengirim"
                placeholder="PIN" style="font-family:monospace;"></div>
            <div class="form-group" style="margin-bottom:0;"><label>Password Pengirim</label><input type="text"
                id="khfyTfPassPengirim" placeholder="Password" style="font-family:monospace;"></div>
          </div>
        </div>
        <div class="form-group">
          <label>Pilih Cepat Akun Tujuan (Opsional)</label>
          <select id="khfyTfSelectDl" onchange="if(this.value) $('khfyTfKodeTujuan').value = this.value;">
            <option value="">-- Pilih Akun atau Ketik Kode Manual --</option>
          </select>
        </div>
        <div class="form-group"><label>Kode Reseller Tujuan (Contoh: NF03177)</label><input type="text" id="khfyTfKodeTujuan"
            placeholder="NFxxxxx" style="text-transform:uppercase; font-family:monospace; font-weight:800;"></div>
        <div class="form-group"><label>Nominal Transfer Saldo (Rp)</label><input type="number" id="khfyTfNominal" min="1"
            placeholder="Contoh: 50000" style="font-weight:800; color:#059669; font-size:14px;"></div>
        <div id="khfyTfResultBox" style="display:none; margin-top:10px;"></div>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalKhfyTransferSaldo')">Batal</button>
          <button type="button" class="btn btn-primary" id="btnSubmitKhfyTf"
            onclick="submitKhfyTransferSaldo()"><i class="fas fa-bolt"></i> Kirim Saldo Sekarang</button>
        </div>
      </div>
    </div>

    <!-- MODAL TAUTKAN DOWNLINE / DEDICATED KHFY KE USER WEB DEDICATED -->
    <div class="modal" id="modalKhfyLinkUser">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-link text-blue"></i> Tautkan Akun KHFY ke User Web (Dedicated)</h3>
          <button class="modal-close" onclick="closeModal('modalKhfyLinkUser')"><i class="fas fa-xmark"></i></button>
        </div>
        <input type="hidden" id="khfyLinkKode">
        <input type="hidden" id="khfyLinkPin">
        <input type="hidden" id="khfyLinkPass">
        <input type="hidden" id="khfyLinkApiKey">
        <div class="banner banner-info"><i class="fas fa-server"></i>
          <div>Akun KHFY: <b id="khfyLinkInfoTxt">-</b><br>
            <div id="khfyLinkApiKeyStatusTxt" style="margin-top:4px; font-size:10.5px;">Mengambil API Key permanen...</div>
          </div>
        </div>
        <div class="form-group">
          <label>Pilih User Web Target</label>
          <select id="khfyLinkTargetUserSelect" style="font-weight:700;"></select>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalKhfyLinkUser')">Batal</button>
          <button type="button" class="btn btn-success" id="btnApplyKhfyLinkUser"
            onclick="applyKhfyDownlineToUserModal()"><i class="fas fa-arrow-right"></i> Buka &amp; Isi Form User</button>
        </div>
      </div>
    </div>

    <!-- ================= MODAL PROFIL & TOPUP KHFY ================= -->
    <div class="modal" id="modalKhfyProfile">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-server text-blue"></i> Detail Akun & Saldo KHFY</h3>
          <button class="modal-close" onclick="closeModal('modalKhfyProfile')"><i class="fas fa-xmark"></i></button>
        </div>
        <div id="khfyProfileLoading" style="display:none; text-align:center; padding:15px; color:var(--text-sub);">
          <i class="fas fa-spinner fa-spin" style="font-size:20px; color:#002dbb;"></i> Memuat profil KHFY...
        </div>
        <div id="khfyProfileDetail">
          <div class="audit-hero" style="padding:16px; border-radius:14px; margin-bottom:14px;">
            <div style="flex:1;">
              <div class="audit-hero-label"><i class="fas fa-user"></i> <span id="khfyUsername">-</span> (<span
                id="khfyKodeReseller">-</span>)</div>
              <div class="audit-hero-value" id="khfySaldoVal" style="font-size:24px;">Rp 0</div>
              <div class="audit-hero-meta" id="khfyTimeVal">Update: -</div>
            </div>
            <button class="btn btn-sm btn-outline" onclick="fetchKhfyProfile(true)"
              style="background:rgba(255,255,255,0.2) !important; color:#fff !important; border-color:rgba(255,255,255,0.4) !important;">
              <i class="fas fa-rotate"></i> Segarkan
            </button>
          </div>

          <!-- FORM / BOX TOPUP SALDO KHFY -->
          <div class="card"
            style="background:#eff6ff !important; border:1.5px solid #bfdbfe !important; padding:14px; margin-bottom:0;">
            <div class="card-title" style="font-size:12px; margin-bottom:6px;"><i
              class="fas fa-money-bill-wave text-success"></i> Topup Saldo KHFY Otomatis</div>
            <div class="card-sub" style="margin-bottom:10px;">Minta tiket transfer dengan nominal unik otomatis ke server
              pusat.</div>
            <div class="form-group" style="margin-bottom:10px;">
              <label>Nominal Topup (Rp)</label>
              <input type="number" id="khfyTopupAmount" placeholder="Contoh: 100000" min="10000" step="10000" value="100000">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
              <button type="button" class="btn btn-success btn-block" id="btnKhfyGenTopup" onclick="requestKhfyTopup()">
                <i class="fas fa-bolt"></i> Topup saldo
              </button>
              <button type="button" class="btn btn-warning btn-block" id="btnKhfyGenShortfall"
                onclick="requestKhfyTopupShortfall()">
                <i class="fas fa-scale-unbalanced"></i> Topup saldo kurang
              </button>
            </div>

            <!-- AREA HASIL TIKET TOPUP -->
            <div id="khfyTopupTicketBox"
              style="display:none; margin-top:12px; background:#ffffff; border:1.5px dashed #002dbb; border-radius:10px; padding:12px;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <span class="badge badge-success"><i class="fas fa-check-circle"></i> TIKET AKTIF</span>
                <small id="khfyTicketTimer" class="mono text-danger" style="font-weight:700;">10:00</small>
              </div>
              <div class="kv" style="font-size:11px; margin-bottom:8px;">
                <div class="k" id="khfyTicketBankLabel">Bank:</div>
                <div class="v"><b class="mono" id="khfyTicketRekVal" style="font-size:13px; color:#002dbb;">-</b> <button
                    type="button" class="btn-copy-inline"
                    onclick="copyText(document.getElementById('khfyTicketRekVal').innerText, 'Nomor Rekening')"><i
                    class="fas fa-copy"></i></button></div>
                <div class="k">Nominal Transfer:</div>
                <div class="v"><b class="mono" id="khfyTicketNomVal" style="font-size:15px; color:#dc2626;">-</b> <button
                    type="button" class="btn-copy-inline"
                    onclick="copyText(document.getElementById('khfyTicketNomVal').getAttribute('data-raw') || document.getElementById('khfyTicketNomVal').innerText, 'Nominal Transfer')"><i
                    class="fas fa-copy"></i></button></div>
              </div>
              <div
                style="background:#fffbeb; border:1px solid #fde68a; border-radius:6px; padding:6px 8px; font-size:10px; color:#b45309; line-height:1.4;">
                <i class="fas fa-triangle-exclamation"></i> Transfer <b>wajib persis</b> sesuai nominal unik di atas agar
                saldo terinput otomatis dalam 5 menit.
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL KELOLA KATEGORI FILTER -->
    <div class="modal" id="modalVirtualFilters">
      <div class="modal-content" style="max-width: 520px;">
        <div class="modal-header">
          <h3><i class="fas fa-filter text-purple"></i> Kelola Kategori Filter Produk Buatan</h3>
          <button class="modal-close" onclick="closeModal('modalVirtualFilters')"><i class="fas fa-xmark"></i></button>
        </div>
        <p style="font-size:11px; color:var(--text-sub); margin-bottom:12px;">
          Daftar filter ini yang akan muncul sebagai tab pilihan kategori di halaman member. Daftarkan kategori filter di sini
          sebelum membuat produk buatan baru.
        </p>
        <div style="background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:12px; padding:12px; margin-bottom:14px;">
          <b style="font-size:11.5px; color:#002dbb; display:block; margin-bottom:6px;"><i class="fas fa-plus-circle"></i> Tambah Kategori Filter Baru</b>
          <div class="form-group" style="margin-bottom:6px;">
            <label>Nama Kategori Filter</label>
            <input type="text" id="vFilterNameInput" placeholder="Contoh: Supe (KDA) / Promo Spesial / Jembatan PPOB">
          </div>
          <div class="form-group" style="margin-bottom:8px;">
            <label>Deskripsi Singkat (Opsional)</label>
            <input type="text" id="vFilterDescInput" placeholder="Keterangan kelompok produk">
          </div>
          <button type="button" class="btn btn-purple btn-sm" onclick="submitVirtualFilterAdmin()"><i class="fas fa-plus"></i>
            Simpan Filter</button>
        </div>
        <div class="table-wrap" style="max-height:240px; overflow-y:auto; margin-bottom:12px;">
          <table>
            <thead>
              <tr>
                <th>Nama Filter</th>
                <th>Deskripsi</th>
                <th style="width:60px;">Aksi</th>
              </tr>
            </thead>
            <tbody id="vFiltersTableBody">
              <tr>
                <td colspan="3" class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat filter...</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div style="text-align:right;">
          <button type="button" class="btn btn-outline btn-sm" onclick="closeModal('modalVirtualFilters')">Tutup</button>
        </div>
      </div>
    </div>

    <!-- MODAL FORMULIR PRODUK BUATAN (TAMBAH / EDIT) -->
    <div class="modal" id="modalVpRoutePicker">
      <div class="modal-content xwide" style="max-width:980px;">
        <div class="modal-header">
          <h3><i class="fas fa-map-location-dot text-blue"></i> Pilih Rute Supplier</h3>
          <button class="modal-close" onclick="closeModal('modalVpRoutePicker')"><i class="fas fa-xmark"></i></button>
        </div>

        <!-- PETA RUTE -->
        <div
          style="position:relative; background:linear-gradient(160deg,#f8fbff 0%,#eef6ff 55%,#e0f2fe 100%); border:1.5px solid #bfdbfe; border-radius:14px; padding:14px 10px 10px; overflow:hidden;">
          <!-- garis penghubung -->
          <svg id="vpRouteMapSvg"
            style="position:absolute; inset:0; width:100%; height:100%; pointer-events:none; z-index:0;"></svg>

          <!-- pin utama (asal produk) -->
          <div style="position:relative; z-index:2; display:flex; justify-content:center; margin-bottom:6px;">
            <div
              style="background:#ffffff; border:2px solid #002dbb; border-radius:12px; padding:7px 14px; box-shadow:0 4px 14px rgba(0,45,187,.16); text-align:center; max-width:92%;">
              <div style="font-size:8.5px; font-weight:800; color:#0369a1; letter-spacing:.04em;">
                <i class="fas fa-flag-checkered"></i> TITIK AWAL
              </div>
              <div style="font-size:11.5px; font-weight:900; color:#00174f; margin-top:2px;" id="vpRouteStartLabel">Produk ini
              </div>
              <div style="font-size:9px; color:#64748b; margin-top:1px;" id="vpRouteStartSub">&mdash;</div>
            </div>
          </div>

          <!-- kursor rute -->
          <div style="position:relative; z-index:2; display:flex; justify-content:center;">
            <div style="width:2px; height:16px; background:repeating-linear-gradient(180deg,#002dbb 0 4px,transparent 4px 8px);">
            </div>
          </div>

          <!-- tujuan terpilih -->
          <div
            style="position:relative; z-index:2; display:flex; flex-direction:column; align-items:center; gap:6px; margin-bottom:6px;">
            <div id="vpRouteWaypoints" style="display:flex; flex-direction:column; gap:6px; width:100%; align-items:center;">
            </div>
          </div>

          <!-- grid supplier (pin lokasi per API) -->
          <div
            style="position:relative; z-index:2; display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; margin-top:10px;">
            <div class="vp-map-pin-card" data-srv="api1" onclick="vpRoutePickServer('api1')">
              <div class="vp-map-pin-head" style="background:linear-gradient(135deg,#001a70,#002dbb);">
                <i class="fas fa-server"></i> API 1
              </div>
              <div class="vp-map-pin-body"><small>KHFY</small><b id="vpRouteCountApi1">0</b></div>
            </div>
            <div class="vp-map-pin-card" data-srv="api2" onclick="vpRoutePickServer('api2')">
              <div class="vp-map-pin-head" style="background:linear-gradient(135deg,#0c4a6e,#0284c7);">
                <i class="fas fa-server"></i> API 2
              </div>
              <div class="vp-map-pin-body"><small>KaJe</small><b id="vpRouteCountApi2">0</b></div>
            </div>
            <div class="vp-map-pin-card" data-srv="api3" onclick="vpRoutePickServer('api3')">
              <div class="vp-map-pin-head" style="background:linear-gradient(135deg,#4c1d95,#7c3aed);">
                <i class="fas fa-server"></i> API 3
              </div>
              <div class="vp-map-pin-body"><small>ICS</small><b id="vpRouteCountApi3">0</b></div>
            </div>
            <div class="vp-map-pin-card" data-srv="api4" onclick="vpRoutePickServer('api4')">
              <div class="vp-map-pin-head" style="background:linear-gradient(135deg,#065f46,#059669);">
                <i class="fas fa-server"></i> API 4
              </div>
              <div class="vp-map-pin-body"><small>PPOB</small><b id="vpRouteCountApi4">0</b></div>
            </div>
          </div>
        </div>

        <!-- LANGKAH 2: pilih produk di server terpilih -->
        <div id="vpRouteStepPick" style="display:none; margin-top:12px;">
          <div
            style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
            <b style="font-size:11px;" id="vpRoutePickTitle">Pilih produk</b>
            <button type="button" class="btn btn-outline btn-sm" style="padding:2px 8px; min-height:24px;"
              onclick="vpRouteBackToMap()"><i class="fas fa-arrow-left"></i> Kembali ke peta</button>
          </div>
          <div class="search-wrap" style="margin-bottom:8px;"><i class="fas fa-magnifying-glass"></i>
            <input type="text" id="vpRouteSearch" placeholder="Cari kode / nama produk..." oninput="renderVpRouteProductList()">
          </div>
          <div id="vpRouteProductList"
            style="max-height:230px; overflow-y:auto; border:1.5px solid #e2e8f0; border-radius:10px; padding:6px; background:#ffffff;">
          </div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-top:12px; flex-wrap:wrap;">
          <small class="text-sub" style="font-size:9.5px;"><i class="fas fa-circle-info"></i> Klik urutan menentukan prioritas
            percobaan.</small>
          <button class="btn btn-success btn-sm" onclick="saveVpRoutePicker()"><i class="fas fa-check"></i> Pakai Rute
            Ini</button>
        </div>
      </div>
    </div>

    <div class="modal" id="modalVpRoutingLab">
      <div class="modal-content wide">
        <div class="modal-header">
          <h3><i class="fas fa-flask text-blue"></i> Lab Routing Universal</h3>
          <button class="modal-close" onclick="closeModal('modalVpRoutingLab')"><i class="fas fa-xmark"></i></button>
        </div>
        <div
          style="background:#f0f9ff; border:1.5px solid #bae6fd; border-radius:10px; padding:10px 12px; margin-bottom:10px; font-size:10.5px; color:#0c4a6e; line-height:1.55;">
          <b>Tanpa potong saldo &amp; tanpa kirim pesanan ke supplier.</b> Preview jalur membaca Peta + katalog,
          Simulasi menunjukkan supplier mana yang akan dipakai, dan Uji Jalur Aman menjalankan waterfall pada
          konektor simulasi: supplier utama sengaja ditolak, lalu harus pindah ke cadangan dengan
          <b>harga jual tetap</b> (rugi tetap diproses).
        </div>
        <div class="grid grid-3" style="gap:8px;">
          <div class="form-group" style="margin-bottom:0;">
            <label style="font-size:9.5px;">Kode Produk (buatan atau asli)</label>
            <input type="text" id="vpLabKode" placeholder="Contoh: PLS20 / PLK21"
              style="text-transform:uppercase; font-family:monospace; font-weight:800;">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label style="font-size:9.5px;">Server Asal Catalog</label>
            <select id="vpLabServer">
              <option value="api1">API 1</option>
              <option value="api2">API 2</option>
              <option value="api3">API 3</option>
              <option value="api4">API 4</option>
            </select>
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label style="font-size:9.5px;">Cek Stok Live?</label>
            <select id="vpLabLive">
              <option value="0">Tidak (cepat, tanpa upstream)</option>
              <option value="1">Ya (baca katalog supplier)</option>
            </select>
          </div>
        </div>
        <div style="display:flex; gap:6px; flex-wrap:wrap; margin:10px 0;">
          <button type="button" class="btn btn-primary btn-sm" onclick="runVpRoutingPreview()"><i class="fas fa-route"></i>
            Preview Jalur</button>
          <button type="button" class="btn btn-purple btn-sm" onclick="runVpRoutingSimulate()"><i class="fas fa-shuffle"></i>
            Simulasi Waterfall</button>
          <button type="button" class="btn btn-success btn-sm"
            onclick="runVpRoutingSelfTest()"><i class="fas fa-shield-halved"></i> Uji Jalur Aman</button>
        </div>
        <div id="vpLabResult" style="min-height:80px;"></div>
      </div>
    </div>
    <div class="modal" id="modalVirtualProduct">
      <div class="modal-content wide">
        <div class="modal-header">
          <h3><i class="fas fa-cubes text-blue"></i> <span id="modalVpTitle">Tambah Produk Buatan</span></h3>
          <button class="modal-close" onclick="closeModal('modalVirtualProduct')"><i class="fas fa-xmark"></i></button>
        </div>
        <input type="hidden" id="vpIsEdit" value="0">
        <input type="hidden" id="vpFormMode" value="buatan">
        <input type="hidden" id="vpFormSourceServer" value="api1">

        <!-- MODE: produk baru (buatan) vs pengalihan produk asli -->
        <div class="form-group" style="margin-bottom:12px;">
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
            <div id="vpModeCardBuatan" onclick="setVpMode('buatan')"
              style="cursor:pointer; border:2px solid #002dbb; background:#eff6ff; border-radius:12px; padding:10px 12px;">
              <div style="font-size:11px; font-weight:900; color:#00174f;"><i class="fas fa-plus-circle text-blue"></i> Produk
                Baru</div>
              <div style="font-size:9px; color:#475569; margin-top:3px; line-height:1.45;">Buat SKU baru yang tampil di katalog.
                Butuh nama, harga jual &amp; filter.</div>
            </div>
            <div id="vpModeCardAlihkan" onclick="setVpMode('alihkan')"
              style="cursor:pointer; border:2px solid #cbd5e1; background:#ffffff; border-radius:12px; padding:10px 12px;">
              <div style="font-size:11px; font-weight:900; color:#00174f;"><i class="fas fa-shuffle" style="color:#7c3aed;"></i>
                Alihkan Produk Asli</div>
              <div style="font-size:9px; color:#475569; margin-top:3px; line-height:1.45;">Produk yang sudah ada (mis. di API 4)
                dibelanjakan ke supplier lain. Tanpa SKU baru, tanpa filter.</div>
            </div>
          </div>
          <div id="vpModeHint"
            style="display:none; margin-top:7px; background:#faf5ff; border:1.5px solid #e9d5ff; border-radius:10px; padding:8px 10px;">
            <div style="font-size:9.5px; color:#5b21b6; line-height:1.5;">
              <b><i class="fas fa-circle-info"></i> Mode Alihkan:</b> ketik kode produk ASLI yang sudah ada di supplier (mis.
              <code>PLS20</code> milik API 4),
              lalu pilih supplier tujuan di peta. Harga jual pembeli <b>tetap mengikuti produk asal</b> &mdash; rugi tetap
              diproses.
              Produk asli tetap tampil di katalog seperti biasa (tidak dobel).
            </div>
          </div>
        </div>

        <div class="grid grid-3" style="gap:10px;">
          <div class="form-group">
            <label id="vpFormKodeLabel">Kode Produk Buatan (SKU Alias)</label>
            <input type="text" id="vpFormKode" placeholder="Contoh: SUPE-10GB, KDA-PLN20"
              style="text-transform:uppercase; font-family:monospace; font-weight:800;">
            <small class="text-sub" id="vpFormKodeHint">Kode unik yang dilihat dan di-hit oleh user.</small>
          </div>
          <div class="form-group">
            <label>Target Server Eksekusi</label>
            <select id="vpFormTargetServer" onchange="onVpTargetServerChange(); renderVpRouteSummary();">
              <option value="api1">Server 1 (XL Akrab / KHFY)</option>
              <option value="api2">Server 2 (KaJe Store / Akrab V2)</option>
              <option value="api3">Server 3 (ICS Store)</option>
              <option value="api4">Server 4 (PPOB / OkeConnect)</option>
            </select>
            <small class="text-sub">Pilih server upstream tempat pesanan ditembakkan.</small>
          </div>
          <div class="form-group">
            <label>Kode Produk Tujuan Asli</label>
            <input type="text" id="vpFormTarget" list="vpBenchmarkTargetList" placeholder="Contoh: XLA10 atau PLN20"
              style="text-transform:uppercase; font-family:monospace; font-weight:800;"
              oninput="onVpTargetChange(); renderVpRouteSummary();">
            <datalist id="vpBenchmarkTargetList"></datalist>
            <small class="text-sub">Kode SKU asli supplier yang dieksekusi.</small>
          </div>
        </div>

        <div class="grid grid-2" style="gap:10px;">
          <div class="form-group">
            <label>Nama Produk Buatan (Tampilan User)</label>
            <input type="text" id="vpFormNama" placeholder="Contoh: Paket Akrab Super 10GB">
          </div>
          <div class="form-group">
            <label style="display:flex; justify-content:space-between; align-items:center;">
              <span>Kategori Filter</span>
              <a href="javascript:void(0)" onclick="openVirtualFiltersModal()" style="font-size:9.5px; text-decoration:underline; color:#002dbb; font-weight:700;">+ Tambah Filter Baru</a>
            </label>
            <select id="vpFormFilterSelect" style="font-weight:700;">
              <option value="">-- Pilih Kategori Filter --</option>
            </select>
            <small class="text-sub">Pilih dari filter yang sudah Anda daftarkan sebelumnya.</small>
          </div>
        </div>

        <div class="grid grid-2" style="gap:10px;">
          <div class="form-group">
            <label>Harga Modal Asli (Acuan Supplier)</label>
            <input type="number" id="vpFormModal" readonly style="background:#e2e8f0; font-family:monospace; font-weight:800;"
              value="0">
          </div>
          <div class="form-group">
            <label>Harga Jual Produk Buatan (Rp)</label>
            <input type="number" id="vpFormHarga" placeholder="Contoh: 25000" min="0"
              oninput="calcVpMargin(); renderVpRouteSummary();" style="font-family:monospace; font-weight:800; color:#059669;">
          </div>
        </div>

        <!-- BOX KALKULATOR ESTIMASI LABA REAL-TIME -->
        <div id="vpMarginCalcBox"
          style="background:#eff6ff; border:1.5px dashed #bfdbfe; border-radius:10px; padding:10px 14px; margin-bottom:12px; display:flex; justify-content:space-between; align-items:center;">
          <span style="font-size:11px; color:#002dbb; font-weight:700;"><i class="fas fa-calculator"></i> Estimasi Margin Keuntungan:</span>
          <b id="vpMarginResultTxt" style="font-size:14px; font-family:monospace; color:#059669;">Rp 0 (0%)</b>
        </div>

        <div class="form-group">
          <label>Tampil di Katalog Server</label>
          <select id="vpFormDisplayServer">
            <option value="api1">Katalog API 1 (XL Akrab)</option>
            <option value="api2">Katalog API 2 (Akrab V2)</option>
            <option value="api3">Katalog API 3 (ICS Store)</option>
          </select>
          <small class="text-sub">Pilih katalog server tempat produk buatan ini akan ditampilkan ke user.</small>
        </div>

        <div class="form-group">
          <label>Deskripsi / Rincian Kuota Produk</label>
          <textarea id="vpFormDeskripsi" rows="3" placeholder="Contoh: Kuota Utama 10GB resmi langsung aktif..."></textarea>
        </div>

        <!-- ROUTING UNIVERSAL: PETA RUTE SUPPLIER (gaya pilih lokasi di Google Maps) -->
        <div class="form-group" style="background:#f0f9ff; border:1.5px solid #bae6fd; border-radius:12px; padding:12px;">
          <label style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
            <span><i class="fas fa-route text-blue"></i> Rute Supplier (Utama &rarr; Cadangan)</span>
            <span class="badge badge-cyan" style="font-size:8.5px; text-transform:none;">Opsional</span>
          </label>

          <!-- Ringkasan rute: tampil seperti "rute perjalanan" -->
          <div id="vpRouteSummary"
            style="display:flex; flex-wrap:wrap; align-items:center; gap:4px; margin:8px 0 10px; min-height:26px;"></div>

          <div style="display:flex; gap:6px; flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" style="flex:1;" onclick="openVpRoutePicker()">
              <i class="fas fa-map-location-dot"></i> Pilih Rute di Peta
            </button>
            <button type="button" class="btn btn-outline btn-sm" onclick="clearVpRouteChain()"
              title="Kosongkan semua supplier cadangan">
              <i class="fas fa-eraser"></i> Reset
            </button>
          </div>

          <small class="text-sub" style="display:block; margin-top:6px; line-height:1.5;">
            Klik titik supplier pada peta untuk menyusun rute. Urutan klik = urutan percobaan saat supplier gagal.
            Harga jual tetap mengikuti produk asal &mdash; <b>rugi tetap diproses</b>.
          </small>

          <details style="margin-top:8px;">
            <summary style="font-size:9.5px; cursor:pointer; color:#0369a1; font-weight:700;">Mode teks lanjutan (opsional)
            </summary>
            <textarea id="vpFormFallback" rows="2" style="margin-top:5px; font-size:10.5px; font-family:monospace;"
              placeholder="API3:PLK21"></textarea>
            <small class="text-sub" style="font-size:9px;">Format <b>API3:PLK21</b> per baris. Tetap disinkronkan dengan peta di
              atas.</small>
          </details>

          <div id="vpFormRoutePreview" style="display:none; margin-top:8px;"></div>
        </div>

        <label class="switch-row" style="margin-top:6px; margin-bottom:12px;">
          <span><span class="sw-label">Status Produk Aktif (Tampil &amp; Bisa Dibeli)</span>
          <div class="sw-desc">Bila dinonaktifkan, produk tidak akan muncul di katalog dan transaksi akan ditolak</div>
          </span>
          <span class="switch"><input type="checkbox" id="vpFormActive" checked><span class="slider"></span></span>
        </label>

        <div class="modal-actions">
          <button class="btn btn-outline" onclick="closeModal('modalVirtualProduct')">Batal</button>
          <button class="btn btn-success" id="btnSaveVirtualProduct"
            onclick="submitVirtualProductAdmin()"><i class="fas fa-floppy-disk"></i> Simpan Produk Buatan</button>
        </div>
      </div>
    </div>
    <!-- Modal Pemilih Patokan Live Supplier untuk Peta -->
    <div class="modal" id="modalVpSupplierPicker">
      <div class="modal-content xwide">
        <div class="modal-header">
          <h3><i class="fas fa-plug text-blue"></i> Sambungkan Produk dari Supplier ke Peta</h3>
          <button class="modal-close" onclick="closeModal('modalVpSupplierPicker')"><i class="fas fa-xmark"></i></button>
        </div>
        <div
          style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
          <select id="vpBenchmarkServerSelect" onchange="onVpBenchmarkServerChange()"
            style="width:auto; min-width:210px; font-weight:800;">
            <option value="api1">Server 1 (XL Akrab / KHFY)</option>
            <option value="api2">Server 2 (KaJe Store / Akrab V2)</option>
            <option value="api3">Server 3 (ICS Store)</option>
            <option value="api4">Server 4 (PPOB / OkeConnect)</option>
          </select>
          <div class="search-wrap" style="flex:1; min-width:200px;">
            <i class="fas fa-magnifying-glass"></i>
            <input type="text" id="vpBenchmarkSearch" placeholder="Cari kode / nama produk asli supplier..."
              oninput="vpBmkPage=1; renderVirtualBenchmarkTable()">
          </div>
          <button type="button" class="btn btn-outline btn-sm"
            onclick="refreshCurrentBenchmarkServer()"><i class="fas fa-rotate"></i> Muat Ulang</button>
        </div>
        <div id="vpBmkApi4FilterWrap"
          style="display:none; background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:12px; padding:10px 12px; margin-bottom:10px;">
          <div
            style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; flex-wrap:wrap; gap:6px;">
            <span style="font-size:11px; font-weight:800; color:#002dbb;"><i class="fas fa-filter text-success"></i> Filter Cerdas Katalog PPOB (API 4):</span>
            <span id="vpBmkCountBadge" class="badge badge-cyan" style="font-size:9px;">Memuat...</span>
          </div>
          <div class="grid grid-2" style="gap:8px;">
            <div class="form-group" style="margin-bottom:0;">
              <label style="font-size:9px;">Kategori Layanan</label>
              <select id="vpBmkCatSelect" onchange="onVpBmkCatChange()"
                style="padding:4px 8px; font-size:10.5px; font-weight:700;">
                <option value="">Semua Kategori</option>
                <option value="Pulsa">Pulsa Reguler</option>
                <option value="Paket Data">Paket Data</option>
                <option value="Token Listrik">Token Listrik PLN</option>
                <option value="E-Wallet">E-Wallet / Dompet Digital</option>
                <option value="Voucher Game">Voucher Game</option>
                <option value="PDAM">Air PDAM</option>
                <option value="BPJS Kesehatan">BPJS Kesehatan</option>
                <option value="Internet & TV">Internet &amp; TV Kabel</option>
                <option value="Cicilan Kredit">Cicilan Kredit / Multifinance</option>
                <option value="Cetak Voucher">Cetak Voucher Fisik</option>
                <option value="SMS & Telpon">SMS &amp; Telepon</option>
                <option value="Pajak PBB">Pajak PBB</option>
                <option value="Pajak Kendaraan">SAMSAT / PKB</option>
                <option value="HP Pascabayar">HP Pascabayar</option>
                <option value="Tagihan PPOB">Tagihan Lainnya</option>
              </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label style="font-size:9px;">Provider / Brand</label>
              <select id="vpBmkProvSelect" onchange="vpBmkPage=1; renderVirtualBenchmarkTable()"
                style="padding:4px 8px; font-size:10.5px; font-weight:700;">
                <option value="">Semua Provider</option>
              </select>
            </div>
          </div>
        </div>
        <div class="table-wrap" style="max-height:360px; overflow-y:auto;">
          <table>
            <thead>
              <tr>
                <th>Server</th>
                <th>Kode Asli</th>
                <th>Nama Produk Supplier</th>
                <th>Modal</th>
                <th>Stok</th>
                <th>Status</th>
                <th style="min-width:130px;">Aksi</th>
              </tr>
            </thead>
            <tbody id="vpBenchmarkTableBody">
              <tr>
                <td colspan="7" class="empty"><i class="fas fa-spinner fa-spin"></i> Menarik data live supplier...</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div
          style="display:flex; justify-content:space-between; align-items:center; margin-top:8px; font-size:10px; color:var(--text-sub); flex-wrap:wrap; gap:6px;">
          <span id="vpBmkPaginationInfo">-</span>
          <div id="vpBmkPaginationBtns" style="display:flex; gap:4px;"></div>
        </div>
      </div>
    </div>
    <div id="vpNodeFloatTools" class="vp-float-tools" style="display:none;"></div>

    <!-- Tambah User -->
    <div class="modal" id="modalAddUser">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-user-plus text-success"></i> Tambah User Baru</h3><button class="modal-close"
            onclick="closeModal('modalAddUser')"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="form-group"><label>Username</label><input type="text" id="addUsername" placeholder="username"></div>
        <div class="form-group"><label>Email</label><input type="text" id="addEmail" placeholder="email@domain.com"></div>
        <div class="form-group"><label>Nomor WhatsApp</label><input type="text" id="addWA" placeholder="08xxxxxxxxxx">
        </div>
        <div class="grid grid-2" style="gap:10px;">
          <div class="form-group"><label>Role / Tingkat Akun</label><select id="addRole"
              onchange="onAddUserRoleChange(this.value)">
              <option value="reseller" selected>RESELLER (Aktivasi Gratis)</option>
              <option value="seller">SELLER (VIP 280k + Bot Tele)</option>
              <option value="admin">ADMIN</option>
            </select></div>
          <div class="form-group"><label>Tipe Akun Mitra</label><select id="addAccountType">
              <option value="agen_akrab">Agen XL Akrab (Hanya API 1)</option>
              <option value="api2">Akrab V2 / KaJe (Hanya API 2)</option>
              <option value="ppob">Mitra PPOB (Hanya API 4)</option>
              <option value="akrab_api2">Mix: Akrab API 1 + API 2</option>
              <option value="akrab_ppob">Mix: Akrab API 1 + API 4</option>
              <option value="api2_ppob">Mix: KaJe API 2 + API 4</option>
              <option value="all">Super Mitra: Semua API (1, 2, 4)</option>
            </select></div>
        </div>
        <div class="grid grid-4" style="gap:8px;">
          <div class="form-group"><label>Saldo Akrab (Rp)</label><input type="number" id="addSaldoAkrab" value="0"></div>
          <div class="form-group"><label>Saldo KaJe (A2)</label><input type="number" id="addSaldoApi2" value="0"></div>
          <div class="form-group"><label>Saldo ICS (A3)</label><input type="number" id="addSaldoApi3" value="0"></div>
          <div class="form-group"><label>Saldo PPOB (Rp)</label><input type="number" id="addSaldoPpob" value="0"></div>
        </div>
        <div class="form-group"><label>Markup Harga (Rp)</label>
          <div style="display:flex; gap:6px;"><input type="number" id="addMarkupApi1" value="0"
              placeholder="Markup A1 (Akrab)"><input type="number" id="addMarkupApi2" value="0"
              placeholder="Markup A2 (KaJe)"><input type="number" id="addMarkupApi3" value="0"
              placeholder="Markup A3 (ICS)"><input type="number" id="addMarkupApi4" value="0" placeholder="Markup A4 (PPOB)">
          </div>
        </div>
        <div class="form-group"><label>IP Whitelist
            (Opsional, pisahkan koma jika > 1)</label><input type="text" id="addIpWhitelist"
            placeholder="Contoh: 103.123.45.67, 103.123.45.68"></div>

        <div class="form-group"><label>Password Awal</label><input type="password" id="addPassword" placeholder="min 6 karakter">
        </div>
        <div class="modal-actions"><button class="btn btn-outline" onclick="closeModal('modalAddUser')">Batal</button><button
            class="btn btn-success" onclick="submitAddUser()"><i class="fas fa-plus"></i> Tambah User</button></div>
      </div>
    </div>

    <!-- Edit User -->
    <div class="modal" id="modalEditUser">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-user-pen text-warn"></i> Edit User</h3><button class="modal-close"
            onclick="closeModal('modalEditUser')"><i class="fas fa-xmark"></i></button>
        </div>
        <input type="hidden" id="editUserId">
        <div class="form-group"><label>Username</label><input type="text" id="editUsername"></div>
        <div class="form-group"><label>Email</label><input type="text" id="editEmail"></div>
        <div class="form-group"><label>Nomor WhatsApp</label><input type="text" id="editWA"></div>
        <div class="grid grid-2" style="gap:10px;">
          <div class="form-group"><label>Role / Tingkat Akun</label><select id="editRole">
              <option value="reseller">RESELLER (Aktivasi Gratis)</option>
              <option value="seller">SELLER (VIP 280k + Bot Tele)</option>
              <option value="admin">ADMIN</option>
            </select></div>
          <div class="form-group"><label>Tipe Akun Mitra</label><select id="editAccountType">
              <option value="agen_akrab">Agen XL Akrab (Hanya API 1)</option>
              <option value="api2">Akrab V2 / KaJe (Hanya API 2)</option>
              <option value="ppob">Mitra PPOB (Hanya API 4)</option>
              <option value="akrab_api2">Mix: Akrab API 1 + API 2</option>
              <option value="akrab_ppob">Mix: Akrab API 1 + API 4</option>
              <option value="api2_ppob">Mix: KaJe API 2 + API 4</option>
              <option value="all">Super Mitra: Semua API (1, 2, 4)</option>
            </select></div>
        </div>
        <div class="grid grid-4" style="gap:8px;">
          <div class="form-group"><label>Saldo Akrab (api1)</label><input type="number" id="editSaldoAkrab"></div>
          <div class="form-group"><label>Saldo KaJe (A2)</label><input type="number" id="editSaldoApi2"></div>
          <div class="form-group"><label>Saldo ICS (A3)</label><input type="number" id="editSaldoApi3"></div>
          <div class="form-group"><label>Saldo PPOB (api4)</label><input type="number" id="editSaldoPpob"></div>
        </div>
        <div class="form-group"><label>Markup Harga (Rp)</label>
          <div style="display:flex; gap:6px;"><input type="number" id="editMarkupApi1" placeholder="Markup A1 (Akrab)"><input
              type="number" id="editMarkupApi2" placeholder="Markup A2 (KaJe)"><input type="number" id="editMarkupApi3"
              placeholder="Markup A3 (ICS)"><input type="number" id="editMarkupApi4" placeholder="Markup A4 (PPOB)">
          </div>
        </div>
        <div class="grid grid-2" style="gap:10px;">
          <div class="form-group"><label>Verifikasi Token (Admin)</label><select id="editVerified">
              <option value="1">TERVERIFIKASI (Token Aktif)</option>
              <option value="0">BELUM VERIFIKASI (Token Nonaktif)</option>
            </select></div>
          <div class="form-group"><label>Verifikasi Email</label><select id="editEmailVerified">
              <option value="1">EMAIL TERVERIFIKASI (Sah)</option>
              <option value="0">BELUM VERIFIKASI EMAIL</option>
            </select></div>
        </div>
        <div class="form-group"><label><i class="fab fa-telegram" style="color:#0088cc;"></i> Akses Fitur Bot Telegram
            (VIP)</label><select id="editTelebotUnlocked">
            <option value="1">TERBUKA (Akses Bot Tele Aktif)</option>
            <option value="0">TERKUNCI (Wajib Upgrade Rp 288.000)</option>
          </select></div>

        <div class="form-group"><label>IP Whitelist (Pisahkan koma jika > 1, kosongkan jika bebas)</label><input type="text"
            id="editIpWhitelist" placeholder="Contoh: 103.123.45.67, 103.123.45.68"></div>

        <div class="form-group"><label>Password Baru (kosongkan jika tidak diganti)</label><input type="password"
            id="editPassword"></div>
        <!-- SEKSI PENGATURAN SERVER 1 DEDICATED (KHFY PRIBADI MITRA) -->
        <div style="background:#f8fafc; border:1.5px dashed #bfdbfe; border-radius:12px; padding:12px; margin-bottom:12px;">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <b style="font-size:11.5px; color:#002dbb;"><i class="fas fa-server"></i> Jalur Server 1 Dedicated (Akun KHFY Mitra)</b>
            <label class="switch" style="margin:0;"><input type="checkbox" id="editApi1PrivateMode"
                onchange="toggleEditDedicatedFields(this.checked)"><span class="slider"></span></label>
          </div>
          <div id="wrapEditDedicatedFields" style="display:none;">
            <small class="text-sub" style="display:block; margin-bottom:8px; font-size:10px;">Bila diaktifkan, transaksi API 1
              member ini akan dieksekusi menggunakan akun KHFY pribadinya sendiri.</small>
            <div class="grid grid-2" style="gap:8px;">
              <div class="form-group" style="margin-bottom:6px;"><label>Kode Reseller KHFY</label><input type="text"
                  id="editApi1KodeReseller" placeholder="Contoh: NF00123"></div>
              <div class="form-group" style="margin-bottom:6px;"><label>PIN KHFY (Terbuka)</label><input type="text"
                  id="editApi1Pin" placeholder="Contoh: 123456"></div>
            </div>
            <div class="grid grid-2" style="gap:8px;">
              <div class="form-group" style="margin-bottom:6px;"><label>Password KHFY (Terbuka)</label><input type="text"
                  id="editApi1Password" placeholder="Password login KHFY"></div>
              <div class="form-group" style="margin-bottom:6px;"><label>API Key Status / History</label><input type="text"
                  id="editApi1ApiKeyOld" placeholder="API Key KHFY lama"></div>
            </div>
            <div style="display:flex; gap:8px; margin-top:4px;">
              <button type="button" class="btn btn-primary btn-sm" onclick="openKhfyTransferFromUserModal()"
                style="padding:5px 10px; font-size:10.5px;"><i class="fas fa-paper-plane"></i> Transfer Saldo</button>

              <button type="button" class="btn btn-outline btn-sm" onclick="testUserKhfyConnection()"
                style="flex:1; padding:5px 8px; font-size:10.5px;"><i class="fas fa-vial text-blue"></i> Uji Koneksi &amp; Cek
                Saldo KHFY</button>
            </div>
            <div id="editKhfyTestStatus" style="font-size:10.5px; margin-top:6px; display:none;"></div>
          </div>
        </div>

        <div class="modal-actions"><button class="btn btn-outline" onclick="closeModal('modalEditUser')">Batal</button><button
            class="btn btn-success" onclick="submitEditUser()"><i class="fas fa-floppy-disk"></i> Simpan Perubahan</button></div>
      </div>
    </div>

    <!-- Detail User 360 -->
    <div class="modal" id="modalUserDetail">
      <div class="modal-content xwide">
        <div class="modal-header">
          <h3><i class="fas fa-id-card text-blue"></i> Detail User: <span id="udUsername">-</span></h3><button class="modal-close"
            onclick="closeModal('modalUserDetail')"><i class="fas fa-xmark"></i></button>
        </div>
        <div id="udBody">
          <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat detail...</div>
        </div>
      </div>
    </div>

    <!-- Saldo Adjust -->
    <div class="modal" id="modalSaldo">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-money-bill-wave text-warn"></i> Penyesuaian Saldo</h3><button class="modal-close"
            onclick="closeModal('modalSaldo')"><i class="fas fa-xmark"></i></button>
        </div>
        <input type="hidden" id="saldoTargetId">
        <div class="banner banner-info" id="saldoTargetInfo"><i class="fas fa-user"></i> <span
          id="saldoTargetName">-</span> —
          saldo saat ini <b id="saldoTargetCurrent">Rp 0</b></div>
        <div class="form-group"><label>Dompet Saldo Target</label><select id="saldoWalletTarget">
            <option value="akrab">Saldo XL Akrab (api1)</option>
            <option value="api2">Saldo KaJe Store (api2)</option>

            <option value="ppob">Saldo PPOB & Pulsa (api4)</option>
            <option value="api3">Saldo ICS Store (api3)</option>

            <option value="shared">Saldo Bersama (Khusus Akun Akrab & PPOB)</option>
          </select></div>
        <div class="form-group"><label>Jenis Penyesuaian</label><select id="saldoType">
            <option value="add">TAMBAH saldo (kredit)</option>
            <option value="sub">KURANGI saldo (debit)</option>
            <option value="set">SET saldo (nilai mutlak)</option>
          </select></div>
        <div class="form-group"><label>Nominal (Rp)</label><input type="number" id="saldoAmount" placeholder="contoh: 50000"
            min="1"></div>
        <div class="form-group"><label>Catatan / Alasan (wajib)</label><input type="text" id="saldoNote"
            placeholder="contoh: kompensasi TRX gagal tapi saldo tidak kembali"></div>
        <div class="modal-actions"><button class="btn btn-outline" onclick="closeModal('modalSaldo')">Batal</button><button
            class="btn btn-warning" onclick="submitSaldoAdjust()"><i class="fas fa-check"></i> Terapkan</button></div>
      </div>
    </div>

    <!-- Bulk Markup -->
    <div class="modal" id="modalBulkMarkup">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-percent text-purple"></i> Set Markup Massal</h3><button class="modal-close"
            onclick="closeModal('modalBulkMarkup')"><i class="fas fa-xmark"></i></button>
        </div>
        <p style="font-size:11px; color:var(--text-sub); margin-bottom:12px;">Terapkan markup ke <b
          id="bulkMarkupCount">0</b>
          user terpilih. Kosongkan (-1) untuk tidak mengubah.</p>
        <div class="form-group"><label>Markup API 1 & API 4 (isi -1 agar tidak diubah)</label>
          <div style="display:flex; gap:8px;"><input type="number" id="bulkMarkupApi1" value="-1" placeholder="A1 (Akrab)"><input
              type="number" id="bulkMarkupApi4" value="-1" placeholder="A4 (PPOB)"></div>
        </div>
        <div class="modal-actions">
          <button class="btn btn-outline" onclick="closeModal('modalBulkMarkup')">Batal</button><button class="btn btn-purple"
            onclick="submitBulkMarkup()"><i class="fas fa-check"></i> Terapkan Massal</button>
        </div>
      </div>
    </div>

    <!-- Modal Ubah Status Manual Pre-Order -->
    <div class="modal" id="modalPoManualStatus">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-pen-to-square text-warn"></i> Ubah Status Pre-Order Manual</h3>
          <button class="modal-close" onclick="closeModal('modalPoManualStatus')"><i class="fas fa-xmark"></i></button>
        </div>
        <input type="hidden" id="poManualRefId">
        <div class="banner banner-warn">
          <i class="fas fa-triangle-exclamation"></i>
          <div>RefID: <b class="mono" id="displayPoManualRefId">-</b><br><small>Ubah status transaksi user secara manual
              (PENDING, BERHASIL, GAGAL).</small></div>
        </div>
        <div class="form-group">
          <label>Pilih Status Baru</label>
          <select id="poManualNewStatus" onchange="togglePoManualSnField()">
            <option value="PENDING">PENDING (Antrean Belum Selesai)</option>
            <option value="BERHASIL">BERHASIL (Sukses - Masukkan SN)</option>
            <option value="GAGAL">GAGAL (Batal / Tidak Berhasil)</option>
          </select>
        </div>
        <div class="form-group" id="poManualSnWrap" style="display:none;">
          <label>SN / Serial Number (Wajib jika Berhasil)</label>
          <input type="text" id="poManualNewSn" placeholder="Contoh: 01928301928301293">
        </div>
        <div class="modal-actions">
          <button class="btn btn-outline" onclick="closeModal('modalPoManualStatus')">Batal</button>
          <button class="btn btn-success" onclick="submitPoManualStatus()"><i class="fas fa-check"></i> Simpan
            Status</button>
        </div>
      </div>
    </div>

    <!-- Override Status TRX -->
    <div class="modal" id="modalOverrideStatus">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-pen-to-square text-warn"></i> Override Status Transaksi</h3><button class="modal-close"
            onclick="closeModal('modalOverrideStatus')"><i class="fas fa-xmark"></i></button>
        </div>
        <input type="hidden" id="ovTargetUserId"><input type="hidden" id="ovRefIdH2H">
        <div class="banner banner-warn"><i class="fas fa-triangle-exclamation"></i>
          <div>RefID: <b class="mono" id="displayOvRefId">-</b><br><small>Gunakan jika hasil dari pusat sudah pasti tapi
              status
              lokal belum berubah.</small></div>
        </div>
        <div class="form-group"><label>Status Baru</label><select id="ovNewStatus">
            <option value="BERHASIL">BERHASIL</option>
            <option value="GAGAL">GAGAL (saldo otomatis dikembalikan oleh sistem pusat)</option>
            <option value="PENDING">PENDING</option>
          </select></div>
        <div class="form-group"><label>SN / Keterangan</label><input type="text" id="ovNewSn"
            placeholder="Serial number / keterangan"></div>
        <div class="modal-actions"><button class="btn btn-outline"
            onclick="closeModal('modalOverrideStatus')">Batal</button><button class="btn btn-success"
            onclick="submitOverrideStatus()"><i class="fas fa-check"></i> Simpan Override</button></div>
      </div>
    </div>

    <!-- Modal Pilihan Aktivasi Seller vs Reseller -->
    <div class="modal" id="modalChooseVerifyRole" style="z-index: 10025;">
      <div class="modal-content" style="max-width: 440px;">
        <div class="modal-header">
          <h3><i class="fas fa-shield-halved text-blue"></i> Pilih Tingkat Aktivasi Akun</h3>
          <button class="modal-close" onclick="closeModal('modalChooseVerifyRole')"><i class="fas fa-xmark"></i></button>
        </div>
        <input type="hidden" id="verifyTargetUserId">
        <div class="banner banner-info" style="margin-bottom:14px;">
          <i class="fas fa-user-check"></i>
          <div>Aktivasi Akun: <b id="verifyTargetUsernameTxt" class="mono">-</b><br><small>Tentukan tingkatan akun mitra di bawah
              ini:</small></div>
        </div>
        <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:14px;">
          <div onclick="executeConfirmVerifyRole('seller')"
            style="background:#ffffff; border:1.5px solid #d97706; border-radius:12px; padding:12px; cursor:pointer; box-shadow:0 3px 10px rgba(217,119,6,0.1); transition:transform 0.15s ease;"
            onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
              <b style="font-size:12.5px; color:#b45309;"><i class="fas fa-crown text-warn"></i> SELLER VIP (Paket Rp 280.000)</b>
              <span class="badge badge-success" style="font-size:8.5px;">RECOMMENDED</span>
            </div>
            <div style="font-size:10.5px; color:#78350f; line-height:1.45;">
              • Harga modal dasar termurah (Markup: A1: 0, A2: 0, A4: 150)<br>
              • Sistem Bot Telegram Downline: <b>Langsung Terbuka (Gratis)</b><br>
              • API Key resmi otomatis aktif
            </div>
          </div>
          <div onclick="executeConfirmVerifyRole('reseller')"
            style="background:#ffffff; border:1.5px solid #002dbb; border-radius:12px; padding:12px; cursor:pointer; box-shadow:0 3px 10px rgba(0,45,187,0.08); transition:transform 0.15s ease;"
            onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
              <b style="font-size:12.5px; color:#002dbb;"><i class="fas fa-user text-blue"></i> RESELLER (Aktivasi Gratis)</b>
              <span class="badge badge-cyan" style="font-size:8.5px;">GRATIS</span>
            </div>
            <div style="font-size:10.5px; color:#1e40af; line-height:1.45;">
              • Harga reguler reseller (Markup: A1: 2000, A2: 1500, A4: 250)<br>
              • Sistem Bot Telegram: <b>Terkunci (Mandiri Rp 180.000)</b><br>
              • API Key resmi otomatis aktif
            </div>
          </div>
        </div>
        <button type="button" class="btn btn-outline btn-block" onclick="closeModal('modalChooseVerifyRole')">Batal</button>
      </div>
    </div>

    <!-- Detail TRX -->
    <div class="modal" id="modalTrxDetail">
      <div class="modal-content xwide">
        <div class="modal-header">
          <h3><i class="fas fa-file-invoice text-blue"></i> Detail Transaksi</h3><button class="modal-close"
            onclick="closeModal('modalTrxDetail')"><i class="fas fa-xmark"></i></button>
        </div>
        <div id="tdBody">
          <div class="empty"><i class="fas fa-spinner fa-spin"></i> Memuat...</div>
        </div>
      </div>
    </div>

    <!-- JSON Viewer -->
    <div class="modal" id="modalJson">
      <div class="modal-content wide">
        <div class="modal-header">
          <h3><i class="fas fa-code text-purple"></i> <span id="jsonTitle">JSON Viewer</span></h3>
          <div style="display:flex; gap:8px;"><button class="btn btn-outline btn-sm" onclick="copyJsonViewer()"><i
              class="fas fa-copy"></i> Salin</button><button class="modal-close" onclick="closeModal('modalJson')"><i
              class="fas fa-xmark"></i></button></div>
        </div>
        <pre id="jsonBody">-</pre>
      </div>
    </div>

    <!-- Import CSV -->
    <div class="modal" id="modalImport">
      <div class="modal-content xwide">
        <div class="modal-header">
          <h3><i class="fas fa-file-import text-purple"></i> Impor User dari CSV</h3><button class="modal-close"
            onclick="closeModal('modalImport')"><i class="fas fa-xmark"></i></button>
        </div>
        <p style="font-size:11px; color:var(--text-sub); margin-bottom:10px;">Format kolom:
          <span
          class="mono">username,email,nomorwa,role,saldo,markup_api1,markup_api2,markup_api3,markup_api4,password</span>.
          Baris pertama header (diabaikan).
        </p>
        <div class="form-group"><label>Pilih File CSV</label><input type="file" id="importFileInput" accept=".csv,text/csv"
            onchange="parseImportCSV(this)"></div>
        <div id="importPreview"></div>
        <div class="modal-actions" id="importActions" style="display:none;"><button class="btn btn-outline"
            onclick="closeModal('modalImport')">Batal</button><button class="btn btn-purple"
            onclick="commitImportCSV()"><i class="fas fa-check"></i> Impor Sekarang</button></div>
      </div>
    </div>

    <!-- Modal Kelola API Key (Pilihan Generate / Hapus) -->
    <div class="modal" id="modalManageApiKey">
      <div class="modal-content">
        <div class="modal-header">
          <h3><i class="fas fa-key text-purple"></i> Kelola API Key: <span id="mngKeyUsername">-</span></h3>
          <button class="modal-close" onclick="closeModal('modalManageApiKey')"><i class="fas fa-xmark"></i></button>
        </div>
        <input type="hidden" id="mngKeyUserId">
        <div class="banner banner-info" style="margin-bottom:12px;">
          <i class="fas fa-shield-halved"></i>
          <div id="mngKeyCurrentWrap">API Key Saat Ini:<br><code class="mono" id="mngKeyCurrentVal"
              style="font-size:11px;">-</code></div>
        </div>
        <p style="font-size:11px; color:var(--text-sub); margin-bottom:14px; line-height:1.5;">
          Tentukan tindakan yang ingin Anda lakukan terhadap API Key user ini:
        </p>
        <div style="display:flex; flex-direction:column; gap:8px;">
          <button type="button" class="btn btn-purple btn-block" onclick="submitManageApiKeyAction('regen')">
            <i class="fas fa-rotate"></i> Generate / Terbitkan API Key Baru
          </button>
          <button type="button" class="btn btn-danger btn-block" id="btnDeleteApiKey"
            onclick="submitManageApiKeyAction('delete')">
            <i class="fas fa-trash"></i> Hapus / Cabut API Key
          </button>
          <button type="button" class="btn btn-outline btn-block" onclick="closeModal('modalManageApiKey')">
            Batal
          </button>
        </div>
      </div>
    </div>

    <!-- Konfirmasi custom -->
    <div class="modal" id="modalConfirm">
      <div class="modal-content">
        <div class="modal-header">
          <h3 id="confirmTitle" style="color:#fca5a5;"><i class="fas fa-triangle-exclamation"></i> Konfirmasi</h3><button
            class="modal-close" onclick="closeModal('modalConfirm')"><i class="fas fa-xmark"></i></button>
        </div>
        <p style="font-size:12px; line-height:1.7;" id="confirmMsg">Yakin?</p>
        <div class="modal-actions"><button class="btn btn-outline" onclick="closeModal('modalConfirm')">Batal</button><button
            class="btn btn-danger" id="confirmOkBtn"><i
            class="fas fa-check"></i> Ya, Lanjutkan</button></div>
      </div>
    </div>

    <!-- FLOATING BUBBLE CHAT WIDGET STOK XLA (DRAGGABLE & HIGHLY RESPONSIVE) -->
    <div id="floatingStockBubble"
      style="display:none; position:fixed; bottom:78px; right:18px; z-index:99998; cursor:grab; user-select:none; touch-action:none; -webkit-tap-highlight-color:transparent;">
      <div
        style="width:50px; height:50px; border-radius:50%; background:linear-gradient(135deg, #002dbb, #0050d8); border:2.5px solid #ffffff; box-shadow:0 8px 25px rgba(0,45,187,0.5); display:flex; align-items:center; justify-content:center; color:#ffffff; font-size:20px; position:relative;">
        <i class="fas fa-boxes-stacked"></i>
        <span id="bubbleStockBadge"
        style="position:absolute; top:-4px; right:-4px; background:#dc2626; color:#ffffff; font-size:9px; font-weight:900; padding:2px 6px; border-radius:10px; border:1.5px solid #ffffff;">0</span>
      </div>
    </div>

    <!-- MODAL COMPACT FLOATING STOK XLA -->
    <div id="modalStockBubble" class="modal" style="z-index:99999;">
      <div class="modal-content" style="max-width:390px; padding:14px; border-radius:14px; border:1.5px solid #002dbb;">
        <div class="modal-header"
          style="margin-bottom:8px; padding-bottom:6px; border-bottom:1px solid #d2e0f5; display:flex; align-items:center; justify-content:space-between;">
          <h3 style="font-size:12px; color:#002dbb; font-weight:800;"><i class="fas fa-boxes-stacked"></i> Live Stok
            Produk XLA (<span id="bubbleTotalCount">0</span>)</h3>
          <div style="display:flex; gap:6px; align-items:center;">
            <button type="button" class="btn btn-outline btn-sm" style="padding:2px 7px; font-size:9px; border-radius:6px;"
              onclick="fetchLiveStockXla()" title="Segarkan Stok Live"><i class="fas fa-rotate"></i></button>
            <button class="modal-close" onclick="closeModal('modalStockBubble')"
              style="width:22px; height:22px; font-size:10px;"><i class="fas fa-xmark"></i></button>
          </div>
        </div>
        <div class="search-wrap" style="margin-bottom:8px;">
          <i class="fas fa-magnifying-glass" style="font-size:9px;"></i>
          <input type="text" id="bubbleSearchInput" placeholder="Cari SKU / nama XLA..." oninput="renderBubbleStockList()"
            style="padding:5px 8px 5px 24px; font-size:10px; border-radius:6px;">
        </div>
        <div id="bubbleStockListWrap" style="max-height:360px; overflow-y:auto; display:flex; flex-direction:column; gap:5px;">
          <div class="empty" style="font-size:10px; padding:15px;"><i class="fas fa-spinner fa-spin"></i> Memuat stok...
          </div>
        </div>
      </div>
    </div>

    <div id="paOfflineBanner"
      style="display:none; position:fixed; top:0; left:0; right:0; z-index:999999; background:linear-gradient(135deg,#b91c1c,#dc2626); color:#ffffff; padding:8px 14px; font-size:11px; font-weight:800; text-align:center; box-shadow:0 4px 16px rgba(220,38,38,0.45); align-items:center; justify-content:center; gap:8px;">
      <i class="fas fa-wifi-slash"></i> <span>Koneksi terputus — Menunggu jaringan kembali online...</span>
    </div>

    <div id="toastWrap"></div>

    <script>
    'use strict';
    /* ============================================================
       SUPER ADMIN PANEL — H2H Integration Center (dompul.shop)
       70+ fitur: manajemen user, debugging, tracking transaksi.
       Mode LIVE (auth.php) otomatis + fallback DEMO penuh.
    ============================================================ */
    
        // ================== FUNGSI DROPDOWN KTP ==================
    function toggleKtpMenu(id, event) {
      if (event) event.stopPropagation();
      document.querySelectorAll('.ktp-action-dropdown').forEach(m => {
        if (m.id !== 'ktpMenu_' + id) m.style.display = 'none';
      });
      const menu = $('ktpMenu_' + id);
      if (menu) {
        menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
      }
    }
    window.addEventListener('click', () => {
      document.querySelectorAll('.ktp-action-dropdown').forEach(m => m.style.display = 'none');
    });
    
    // ================== STATE GLOBAL ==================
    const S = {
      mode: 'live',
      apiBase: '',             // base path utk auth.php (live)
      currentUser: null,
      users: [], trx: [], topups: [],
      apiStatus: { api1: true, api2: true, api3: true, api4: true },
      logs: [],
      lastSync: null,
      latency: null,
      charts: { trx: null, flow: null },
      refreshTimer: null,
      audit: null,
      idleTimer: null,
      lockPin: '1234',
      prefs: { autoRefresh: 5, stuckMinutes: 30, topupStaleMinutes: 60, maintenance: false, autoLock: true, notifSound: true, topupVoice: true }
    
    };
    let userPage = 1, trxPage = 1, topupPage = 1, auditPage = 1;
    let PER_PAGE = 50;
    
    let currentActiveTab = 'dashboard';
    let tabRefreshTimer = null;
    let khfyRefreshTimer = null;
    let selectedUsers = new Set();
    let selectedTrx = new Set();
    let pendingImportRows = [];
    
    const LS = { session: 'dt17_admin_session', audit: 'dt17_admin_audit', prefs: 'dt17_admin_prefs', pin: 'dt17_admin_pin' };
    const DT17_ENC_SECRET = "dt17_sec_vault_2026_9948291048123";
    const _dt17KeyCache = new Map();
    function dt17GetActiveSessionToken() {
      if (typeof S !== 'undefined' && S.currentUser && S.currentUser.session_token) return S.currentUser.session_token;
      return localStorage.getItem('dt17_admin_session') || sessionStorage.getItem('dt17_admin_session') || '';
    }
    async function dt17GetCryptoKey(sid = '') {
      const cacheId = sid ? String(sid) : '__master__';
      if (_dt17KeyCache.has(cacheId)) return _dt17KeyCache.get(cacheId);
      const enc = new TextEncoder();
      const secretMaterial = sid ? (DT17_ENC_SECRET + ":" + sid) : DT17_ENC_SECRET;
      const hashBuf = await crypto.subtle.digest("SHA-256", enc.encode(secretMaterial));
      const cryptoKey = await crypto.subtle.importKey("raw", hashBuf, { name: "AES-CBC" }, false, ["encrypt", "decrypt"]);
      _dt17KeyCache.set(cacheId, cryptoKey);
      return cryptoKey;
    }
    async function dt17EncryptPayload(plainStr, sid = '') {
      const key = await dt17GetCryptoKey(sid);
      const iv = crypto.getRandomValues(new Uint8Array(16));
      const enc = new TextEncoder();
      const encryptedBuf = await crypto.subtle.encrypt({ name: "AES-CBC", iv: iv }, key, enc.encode(plainStr));
      const b64Cipher = btoa(String.fromCharCode(...new Uint8Array(encryptedBuf)));
      const b64Iv = btoa(String.fromCharCode(...iv));
      const payload = { _sec: b64Cipher, _iv: b64Iv, _t: Date.now() };
      if (sid) payload._sid = sid;
      return payload;
    }
    async function dt17DecryptPayload(b64Cipher, b64Iv, sid = '') {
      let key = await dt17GetCryptoKey(sid);
      const cipherBytes = Uint8Array.from(atob(b64Cipher), c => c.charCodeAt(0));
      const ivBytes = Uint8Array.from(atob(b64Iv), c => c.charCodeAt(0));
      try {
        const decBuf = await crypto.subtle.decrypt({ name: "AES-CBC", iv: ivBytes }, key, cipherBytes);
        return new TextDecoder().decode(decBuf);
      } catch (err) {
        if (sid) {
          const masterKey = await dt17GetCryptoKey('');
          const decBuf = await crypto.subtle.decrypt({ name: "AES-CBC", iv: ivBytes }, masterKey, cipherBytes);
          return new TextDecoder().decode(decBuf);
        }
        throw err;
      }
    }
    const _origFetch = window.fetch;
    window.fetch = async function(input, init) {
      init = init || {};
      const url = typeof input === "string" ? input : (input && input.url ? input.url : "");
      const isInternalApi = url.includes("auth.php") || url.includes("topup_api.php") || url.includes("googlelogin.php") || url.includes("resetpass.php") || url.includes("notifstok/cron.php") || url.includes("api.php") || url.includes("preorder.php") || url.includes("telebot_admin.php") || url.includes("virtual_filter_api.php");
    
      const activeSid = dt17GetActiveSessionToken();
      const isAnonReq = url.includes("googlelogin.php") || (init.body && typeof init.body === "string" && init.body.includes('"action":"login"'));
      const effectiveSid = isAnonReq ? '' : activeSid;
      if (isInternalApi) {
        init.headers = init.headers || {};
        if (init.headers instanceof Headers) {
          init.headers.set("X-Client-Secure", "1");
          if (effectiveSid) init.headers.set("X-Session-Token", effectiveSid);
        } else {
          init.headers["X-Client-Secure"] = "1";
          if (effectiveSid) init.headers["X-Session-Token"] = effectiveSid;
        }
        if (init.method === "POST" && init.body && typeof init.body === "string" && init.body.trim().startsWith("{")) {
          try {
            const encryptedData = await dt17EncryptPayload(init.body, effectiveSid);
            init.body = JSON.stringify(encryptedData);
          } catch (encErr) {}
        }
      }
      const response = await _origFetch.call(this, input, init);
      if (isInternalApi) {
        const clone = response.clone();
        try {
          const json = await clone.json();
          if (json && json._sec && json._iv) {
            const respSid = json._sid || effectiveSid;
            const decryptedStr = await dt17DecryptPayload(json._sec, json._iv, respSid);
            return new Response(decryptedStr, { status: response.status, statusText: response.statusText, headers: response.headers });
          }
        } catch (e) {}
      }
      return response;
    };
    
    
    // ================== UTIL DASAR ==================
    const $ = id => document.getElementById(id);
    const esc = s => String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    const fmtRp = n => 'Rp ' + (parseInt(n || 0)).toLocaleString('id-ID');
    const pad2 = n => String(n).padStart(2, '0');
    
    function nowWIBStr() { // "YYYY-MM-DD HH:mm:ss" zona Asia/Jakarta
      return new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta', year:'numeric', month:'2-digit', day:'2-digit', hour:'2-digit', minute:'2-digit', second:'2-digit' }).format(new Date());
    }
    function wibDateOnly() { return nowWIBStr().slice(0, 10); }
    function parseWIB(s) { // "YYYY-MM-DD HH:mm:ss" -> ms epoch (dianggap WIB)
      if (!s) return 0;
      const m = String(s).match(/(\d{4})-(\d{2})-(\d{2})[ T]?(\d{2})?:?(\d{2})?:?(\d{2})?/);
      if (!m) return Date.parse(s) || 0;
      return Date.UTC(+m[1], +m[2]-1, +m[3], (+m[4]||0) - 7, +m[5]||0, +m[6]||0);
    }
    function timeAgo(s) {
      const diff = Date.now() - parseWIB(s);
      const m = Math.floor(diff / 60000);
      if (m < 1) return 'baru saja';
      if (m < 60) return m + ' mnt lalu';
      const h = Math.floor(m / 60);
      if (h < 24) return h + ' jam lalu';
      return Math.floor(h / 24) + ' hari lalu';
    }
    function ageStr(ms) {
      const m = Math.floor(ms / 60000);
      if (m < 60) return m + ' mnt';
      const h = Math.floor(m / 60);
      if (h < 24) return h + ' jam ' + (m % 60) + ' mnt';
      return Math.floor(h / 24) + ' hari ' + (h % 24) + ' jam';
    }
    function copyText(txt, label) {
      (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject()).then(() => toast('success', 'Berhasil Disalin', (label || 'Teks') + ' disalin ke clipboard'))
        .catch(() => { const ta = document.createElement('textarea'); ta.value = txt; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); toast('success','Berhasil Disalin',(label||'Teks')+' disalin'); } catch(e){ toast('error','Gagal Menyalin','Clipboard tidak tersedia'); } ta.remove(); });
    }
    function copyBtn(txt, lbl) {
      if (!txt || txt === '-' || txt === 'TRANSFER') return '';
      const sTxt = String(txt).replace(/'/g, "\'");
      const sLbl = String(lbl || 'Teks').replace(/'/g, "\'");
      return '<button type="button" class="btn-copy-inline" onclick="copyText(\'' + sTxt + '\', \'' + sLbl + '\')" title="Salin ' + sLbl + '"><i class="fas fa-copy"></i></button>';
    }
    function downloadFile(name, content, type) {
      const blob = new Blob([content], { type: type || 'text/plain;charset=utf-8' });
      const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name;
      document.body.appendChild(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 500);
      toast('success', 'Unduhan Dimulai', name);
    }
    function toCSV(rows, cols) {
      const q = v => '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"';
      return [cols.map(c => q(c[1])).join(',')].concat(rows.map(r => cols.map(c => q(typeof c[0] === 'function' ? c[0](r) : r[c[0]])).join(','))).join('\r\n');
    }
    
    // ================== TOAST & CONFIRM ==================
    function toast(type, title, msg, ms) {
      const icons = { success: 'fa-circle-check', error: 'fa-circle-xmark', warn: 'fa-triangle-exclamation', info: 'fa-circle-info' };
      const el = document.createElement('div');
      el.className = 'toast ' + (type || 'info');
      el.innerHTML = '<i class="fas ' + (icons[type] || icons.info) + '" style="margin-top:1px;"></i><div style="flex:1;"><b>' + esc(title) + '</b>' + (msg ? '<small>' + esc(msg) + '</small>' : '') + '</div>';
      $('toastWrap').appendChild(el);
      setTimeout(() => { el.classList.add('out'); setTimeout(() => el.remove(), 300); }, ms || 4000);
    }
    let confirmCb = null;
    function askConfirm(title, msg, cb, okLabel) {
      $('confirmTitle').innerHTML = '<i class="fas fa-triangle-exclamation"></i> ' + esc(title);
      $('confirmMsg').innerHTML = msg;
      $('confirmOkBtn').innerHTML = '<i class="fas fa-check"></i> ' + esc(okLabel || 'Ya, Lanjutkan');
      confirmCb = cb;
      $('modalConfirm').classList.add('show');
    }
    document.addEventListener('DOMContentLoaded', () => {
      const okBtn = $('confirmOkBtn');
      if (okBtn) okBtn.addEventListener('click', () => { closeModal('modalConfirm'); if (confirmCb) { const cb = confirmCb; confirmCb = null; cb(); } });
    });
    let modalStackSequence = 10001;
    function syncModalStack() {
      const openModals = Array.from(document.querySelectorAll('.modal.show'));
      openModals.sort((a, b) => (Number(a.dataset.modalStackOrder) || 0) - (Number(b.dataset.modalStackOrder) || 0));
      openModals.forEach((modal, index) => { modal.style.zIndex = String(10002 + index); });
    }
    const modalStackObserver = new MutationObserver(records => {
      records.forEach(record => {
        const modal = record.target;
        if (!modal || !modal.classList || !modal.classList.contains('modal')) return;
        if (modal.classList.contains('show')) {
          modal.dataset.modalStackOrder = String(++modalStackSequence);
        } else {
          delete modal.dataset.modalStackOrder;
          modal.style.zIndex = '';
        }
      });
      syncModalStack();
    });
    modalStackObserver.observe(document.documentElement, { subtree: true, attributes: true, attributeFilter: ['class'] });
    function closeModal(id) {
      const el = $(id);
      if (el) {
        el.classList.remove('show');
        el.style.display = '';
        delete el.dataset.modalStackOrder;
        el.style.zIndex = '';
      }
      syncModalStack();
    }
    
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') {
        const openModals = Array.from(document.querySelectorAll('.modal.show'));
        if (openModals.length) {
          const topModal = openModals.reduce((top, modal) =>
            (Number(modal.dataset.modalStackOrder) || 0) > (Number(top.dataset.modalStackOrder) || 0) ? modal : top
          );
          closeModal(topModal.id);
        }
      }
    });
    
    // ================== LOGGING ==================
    function logMsg(level, source, message) {
      S.logs.push({ t: nowWIBStr(), lv: level, src: source || 'PANEL', msg: message });
      if (S.logs.length > 800) S.logs = S.logs.slice(-600);
      if ($('logConsole')) renderLogConsole();
    }
    function renderLogConsole() {
      const lvF = ($('logFilterLevel') || {}).value || '';
      const q = (($('logSearch') || {}).value || '').toLowerCase();
      const items = S.logs.slice().reverse().filter(l => (!lvF || l.lv === lvF) && (!q || (l.msg + ' ' + l.src).toLowerCase().includes(q)));
      $('logConsole').innerHTML = items.length ? items.map(l =>
        '<div class="log-line"><span class="log-time">' + esc(l.t.slice(11)) + '</span><span class="log-lv ' + l.lv + '">' + l.lv + '</span><span class="log-msg"><b>[' + esc(l.src) + ']</b> ' + esc(l.msg) + '</span></div>'
      ).join('') : '<div class="empty" style="color:#64748b;"><i class="fas fa-inbox"></i>Tidak ada log yang cocok</div>';
    }
    function clearLogs() { askConfirm('Bersihkan Log', 'Hapus semua log internal panel?', () => { S.logs = []; renderLogConsole(); toast('info', 'Log Dibersihkan', 'Semua log internal dihapus'); }, 'Bersihkan'); }
    function exportLogs() {
      const txt = S.logs.map(l => l.t + ' [' + l.lv + '] [' + l.src + '] ' + l.msg).join('\n');
      downloadFile('log-panel-' + Date.now() + '.txt', txt || '(kosong)');
    }
    
    // ================== AUDIT TRAIL ==================
    function audit(action, detail) {
      let arr = [];
      try { arr = JSON.parse(localStorage.getItem(LS.audit) || '[]'); } catch (e) {}
      arr.unshift({ t: nowWIBStr(), who: (S.currentUser && S.currentUser.username) || 'sistem', action, detail: detail || '' });
      if (arr.length > 500) arr = arr.slice(0, 500);
      localStorage.setItem(LS.audit, JSON.stringify(arr));
      logMsg('OK', 'AUDIT', action + (detail ? ' — ' + detail : ''));
      if ($('auditTrail')) renderAuditTrail();
    }
    function renderAuditTrail() {
      let arr = [];
      try { arr = JSON.parse(localStorage.getItem(LS.audit) || '[]'); } catch (e) {}
      const q = (($('auditSearch') || {}).value || '').toLowerCase();
      const items = arr.filter(a => !q || (a.action + ' ' + a.detail + ' ' + a.who).toLowerCase().includes(q));
      $('auditTrail').innerHTML = items.length ? items.slice(0, 100).map(a =>
        '<div class="feed-item"><i class="fas fa-user-shield" style="color:var(--purple); margin-top:2px;"></i><div style="flex:1;"><b>' + esc(a.who) + '</b> — ' + esc(a.action) + (a.detail ? '<br><small class="text-sub">' + esc(a.detail) + '</small>' : '') + '</div><span class="feed-time">' + esc(a.t) + '</span></div>'
      ).join('') : '<div class="empty"><i class="fas fa-scroll"></i>Belum ada aktivitas admin</div>';
    }
    function clearAudit() { askConfirm('Bersihkan Audit', 'Hapus seluruh jejak audit admin di browser ini?', () => { localStorage.removeItem(LS.audit); renderAuditTrail(); toast('info', 'Audit Dibersihkan', 'Riwayat audit dihapus'); }, 'Bersihkan'); }
    function exportAudit() {
      let arr = []; try { arr = JSON.parse(localStorage.getItem(LS.audit) || '[]'); } catch (e) {}
      downloadFile('audit-trail-' + Date.now() + '.csv', toCSV(arr, [r => r.t, 'waktu', r => r.who, 'admin', r => r.action, 'aksi', r => r.detail, 'detail']));
    }
    
    // ================== PENANGKAP ERROR GLOBAL ==================
    window.addEventListener('error', ev => {
      logMsg('ERROR', 'RUNTIME', (ev.message || 'Unknown error') + ' @ ' + (ev.filename || '?') + ':' + (ev.lineno || '?'));
      updateDebugBadges();
    });
    window.addEventListener('unhandledrejection', ev => {
      logMsg('ERROR', 'PROMISE', 'Unhandled rejection: ' + ((ev.reason && (ev.reason.message || ev.reason)) || 'unknown'));
      updateDebugBadges();
    });
    
    // ================== API LAYER ==================
    const GET_ACTIONS = ['check_session', 'list_users', 'admin_list_all_history', 'my_history', 'get_api_status', 'get_okeconnect_config', 'admin_get_audit'];
    const BASE_CANDIDATES = ['../api/sysdatabase/', '/api/sysdatabase/', '../../api/sysdatabase/', '', './', '../'];
    
    async function fetchTimeout(url, opts, ms) {
      const ctl = new AbortController();
      const t = setTimeout(() => ctl.abort(), ms || 5000);
      try { return await fetch(url, Object.assign({ signal: ctl.signal, cache: 'no-store' }, opts || {})); }
      finally { clearTimeout(t); }
    }
    
    async function detectApiBase() {
      const params = new URLSearchParams(location.search);
      if (params.get('mode') === 'demo') return null;
      for (const base of BASE_CANDIDATES) {
        try {
          const res = await fetchTimeout(base + 'auth.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'get_api_status', _t: Date.now() }) }, 4500);
          if (res.ok) { const j = await res.clone().json().catch(() => null); if (j && typeof j === 'object' && j.status !== undefined) return base; }
        } catch (e) { /* lanjut kandidat berikutnya */ }
      }
      return null;
    }
    
    async function apiCall(action, payload, isTopup) {
      const t0 = performance.now();
      let data;
      payload = payload || {};
      if (S.currentUser && S.currentUser.session_token && !payload.session_token) payload.session_token = S.currentUser.session_token;
      const file = isTopup ? 'topup_api.php' : 'auth.php';
      try {
        let res;
        if (GET_ACTIONS.includes(action) && !isTopup) {
          res = await fetch(S.apiBase + file, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(Object.assign({ action }, payload || {}, { _t: Date.now() }))
          });
        } else {
          res = await fetch(S.apiBase + file, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(Object.assign({ action }, payload || {}))
          });
        }
        const text = await res.text();
        try {
          data = text && text.trim() ? JSON.parse(text) : { status: res.ok, message: res.ok ? 'Sukses' : 'Respon server kosong' };
        } catch(jsonErr) {
          data = { status: res.ok, message: text || (res.ok ? 'Sukses' : 'Gagal memproses request') };
        }
      } catch(fetchErr) {
        data = { status: false, message: fetchErr.message || 'Koneksi ke server gagal' };
      }
      S.latency = Math.round(performance.now() - t0);
      if ($('latencyVal')) $('latencyVal').textContent = S.latency + ' ms';
      return data;
    }
    
    
    // ================== AUTH & SESI ==================
    const GOOGLE_CLIENT_ID = '103822845318-1pq7mvnfnas5csu4gca0ctt72p166ec1.apps.googleusercontent.com';
    let googleAdminTokenClient = null;
    
    function initGoogleAdminSignIn() {
      if (typeof google === 'undefined' || !google.accounts) return;
      if (google.accounts.id) {
        google.accounts.id.initialize({
          client_id: GOOGLE_CLIENT_ID,
          callback: handleGoogleAdminCredentialResponse,
          auto_select: false
        });
      }
      if (google.accounts.oauth2) {
        googleAdminTokenClient = google.accounts.oauth2.initTokenClient({
          client_id: GOOGLE_CLIENT_ID,
          scope: 'email profile openid',
          callback: (tokenResponse) => {
            if (tokenResponse && tokenResponse.access_token) {
              processGoogleAdminLogin({ access_token: tokenResponse.access_token });
            }
          }
        });
      }
    }
    
    function handleGoogleAdminCredentialResponse(response) {
      if (response && response.credential) {
        processGoogleAdminLogin({ id_token: response.credential });
      }
    }
    
    function isAdminNativeApp() {
      return !!(window.PanelAdminApp || /PanelDompulApp/i.test(navigator.userAgent));
    }
    function triggerGoogleAdminLogin() {
      const isApp = isAdminNativeApp() || /(wv|Android.*Version\/[\d.]+|WebView)/i.test(navigator.userAgent);
      const btn = $('btnGoogleAdminLogin');
      if (isApp) {
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menghubungkan Google...'; }
        const basePath = window.location.pathname.includes('paneladmin') ? '../' : '';
        if (isAdminNativeApp() && window.PanelAdminApp && typeof window.PanelAdminApp.openGoogleLogin === 'function') {
          const gUrl = new URL(basePath + 'googlelogin.php?action=redirect&client=paneladmin_app', window.location.href).href;
          window.PanelAdminApp.openGoogleLogin(gUrl);
          setTimeout(() => { if (btn) { btn.disabled = false; btn.innerHTML = 'Masuk dengan Akun Google'; } }, 3500);
        } else {
          window.location.href = basePath + 'googlelogin.php?action=redirect&client=paneladmin';
        }
        return;
      }
      if (typeof google === 'undefined' || !google.accounts) {
        toast('warn', 'Sedang Memuat', 'Layanan Google Sign-In sedang dimuat, silakan coba beberapa saat lagi.');
        return;
      }
      if (!googleAdminTokenClient && google.accounts.oauth2) {
        initGoogleAdminSignIn();
      }
      if (googleAdminTokenClient) {
        googleAdminTokenClient.requestAccessToken({ prompt: 'select_account' });
      } else if (google.accounts.id) {
        google.accounts.id.prompt();
      }
    }
    
    async function processGoogleAdminLogin(payload) {
      payload.action = 'login';
      const btn = $('btnGoogleAdminLogin');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifikasi Otoritas Admin...'; }
      try {
        const endpoint = window.location.pathname.includes('paneladmin') ? '../googlelogin.php' : 'googlelogin.php';
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
    
        if (!data.status || !data.data) {
          toast('error', 'Login Ditolak', data.message || 'Gagal login via Google.');
          audit('LOGIN_GOOGLE_FAIL', data.message || 'Gagal verifikasi Google');
          return;
        }
    
        const u = data.data;
    
        // VERIFIKASI KETAT HAK AKSES ADMIN
        if (u.role !== 'admin') {
          toast('error', 'AKSES DITOLAK KERAS', 'Akun (' + (u.email || u.username) + ') BUKAN akun Admin!');
          audit('LOGIN_GOOGLE_NON_ADMIN', 'Upaya akses ditolak untuk akun non-admin: ' + (u.email || u.username));
          logMsg('ERROR', 'SECURITY', 'Akses panel ditolak keras! Akun ' + (u.email || u.username) + ' berstatus role: ' + u.role);
          return;
        }
    
        if (u.is_blocked || u.status === 'blocked' || u.status === 'suspended') {
          toast('error', 'Akun Ditangguhkan', 'Akun admin ini sedang diblokir oleh sistem.');
          audit('LOGIN_GOOGLE_BLOCKED', (u.email || u.username));
          return;
        }
    
        S.currentUser = u;
        if ($('logRemember') && $('logRemember').checked) localStorage.setItem(LS.session, S.currentUser.session_token);
        else sessionStorage.setItem(LS.session, S.currentUser.session_token);
    
        audit('LOGIN_GOOGLE', 'Masuk panel sebagai Admin: ' + u.username + ' (' + u.email + ')');
        logMsg('OK', 'AUTH', 'Login Google sukses terverifikasi sebagai Super Admin: ' + u.username);
        enterPanel();
      } catch (err) {
        logMsg('ERROR', 'AUTH', 'Google admin auth error: ' + err.message);
        toast('error', 'Kesalahan Jaringan', 'Gagal menghubungi endpoint Google Login.');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg> Masuk dengan Akun Google';
        }
      }
    }
    
    
    async function handleLogin() {
      const wa = $('logWA').value.trim(), pass = $('logPass').value;
      if (!wa || !pass) return toast('warn', 'Data Kurang', 'Isi nomor WA dan password');
      $('btnLogin').disabled = true; $('btnLogin').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memverifikasi...';
      try {
        const data = await apiCall('login', { nomorwa: wa, password: pass, login_type: 'admin', is_admin: true });
        if (!data.status) { toast('error', 'Login Gagal', data.message || 'Kredensial salah'); return; }
        if (data.data.role !== 'admin') { toast('error', 'Akses Ditolak', 'Akun ini bukan admin'); audit('LOGIN_DITOLAK', 'Percobaan login non-admin: ' + wa); return; }
        if (data.data.is_blocked || data.data.status === 'blocked') { toast('error', 'Akun Diblokir', 'Akun admin ini sedang ditangguhkan'); audit('LOGIN_DITOLAK', 'Admin terblokir: ' + wa); return; }
        S.currentUser = data.data;
        if ($('logRemember').checked) localStorage.setItem(LS.session, S.currentUser.session_token);
        else sessionStorage.setItem(LS.session, S.currentUser.session_token);
        audit('LOGIN', 'Masuk panel (' + S.mode + ')');
        logMsg('OK', 'AUTH', 'Login berhasil sebagai ' + S.currentUser.username);
        enterPanel();
      } catch (e) {
        logMsg('ERROR', 'AUTH', 'Login error: ' + e.message);
        toast('error', 'Kesalahan Jaringan', 'Tidak bisa menghubungi server: ' + e.message);
      } finally {
        $('btnLogin').disabled = false; $('btnLogin').innerHTML = '<i class="fas fa-right-to-bracket"></i> Masuk Panel';
      }
    }
    
    async function verifySession(token) {
      try {
        const data = await apiCall('check_session', { session_token: token });
        if (data.status && data.data.role === 'admin' && !data.data.is_blocked && data.data.status !== 'blocked') { S.currentUser = data.data; logMsg('OK', 'AUTH', 'Sesi dipulihkan: ' + S.currentUser.username); enterPanel(); }
        else { localStorage.removeItem(LS.session); sessionStorage.removeItem(LS.session); logMsg('WARN', 'AUTH', 'Sesi tidak valid / kedaluwarsa'); }
      } catch (e) { logMsg('ERROR', 'AUTH', 'Verifikasi sesi gagal: ' + e.message); }
    }
    
    function handleLogout() {
      askConfirm('Keluar Panel', 'Akhiri sesi admin dan kembali ke halaman login?', () => {
        audit('LOGOUT', 'Keluar panel');
        try { if (window.PanelAdminApp && typeof window.PanelAdminApp.onLogout === 'function') window.PanelAdminApp.onLogout(); } catch (e) {}
    
        localStorage.removeItem(LS.session); sessionStorage.removeItem(LS.session);
        location.reload();
      }, 'Ya, Keluar');
    }
    
    // ================== LOCK SCREEN ==================
    function lockPanel() {
      if (!S.currentUser) return;
      $('lockOverlay').style.display = 'flex';
      $('lockPin').value = '';
      setTimeout(() => $('lockPin').focus(), 100);
      logMsg('INFO', 'SECURITY', 'Panel dikunci manual');
    }
    function unlockPanel() {
      if ($('lockPin').value === S.lockPin) { $('lockOverlay').style.display = 'none'; logMsg('OK', 'SECURITY', 'Panel dibuka dari lock screen'); }
      else { toast('error', 'PIN Salah', 'Coba lagi'); audit('PIN_SALAH', 'Percobaan unlock gagal'); }
    }
    function resetIdleTimer() {
      if (S.idleTimer) clearTimeout(S.idleTimer);
      if (S.prefs.autoLock && S.currentUser) S.idleTimer = setTimeout(lockPanel, 10 * 60 * 1000);
    }
    ['click', 'keydown', 'mousemove', 'touchstart'].forEach(ev => document.addEventListener(ev, () => resetIdleTimer(), { passive: true }));
    
    // ================== TABS & KELOMPOK SUB-MENU ==================
    let currentNotifSub = 'verify';
    let currentDataTrxSub = 'trx';
    let currentSettingsSub = 'api_server';
    let _groupedPanelsMounted = false;
    
    function mountGroupedSubPanels() {
      if (_groupedPanelsMounted) return;
      _groupedPanelsMounted = true;
      const moveInto = (childId, targetId) => {
        const ch = $(childId);
        const tg = $(targetId);
        if (ch && tg) {
          tg.appendChild(ch);
        }
      };
      ['tabVerify', 'tabTopup', 'tabPreorder', 'tabEmergency'].forEach(id => moveInto(id, 'tabNotifikasi'));
      ['tabTrx', 'tabAudit'].forEach(id => moveInto(id, 'tabDatatransaksi'));
      moveInto('tabMetodetopup', 'slotMetodetopup');
      moveInto('tabNotifstok', 'slotNotifstok');
      moveInto('tabRunningtext', 'slotRunningtext');
      moveInto('tabDebug', 'slotDebug');
      if ($('tabDocapi2')) $('tabDocapi2').style.display = 'none';
    }
    
    function switchNotifSub(sub) {
      mountGroupedSubPanels();
      currentNotifSub = sub || 'verify';
      currentActiveTab = currentNotifSub;
      document.querySelectorAll('#notifSubNav .sub-group-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.sub === currentNotifSub);
      });
      ['verify', 'topup', 'preorder', 'emergency'].forEach(k => {
        const el = $('tab' + k.charAt(0).toUpperCase() + k.slice(1));
        if (el) el.style.display = (k === currentNotifSub) ? 'block' : 'none';
      });
      if (currentNotifSub === 'verify') renderVerifyTable();
      if (currentNotifSub === 'topup') renderTopupTable();
      if (currentNotifSub === 'preorder') loadAdminPreorders(false);
      if (currentNotifSub === 'emergency') loadEmergencyAdmin(false);
      restartTabAutoRefresh(currentNotifSub);
    }
    
    function switchDataTrxSub(sub) {
      mountGroupedSubPanels();
      currentDataTrxSub = sub || 'trx';
      currentActiveTab = currentDataTrxSub;
      document.querySelectorAll('#trxDataSubNav .sub-group-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.sub === currentDataTrxSub);
      });
      ['trx', 'audit'].forEach(k => {
        const el = $('tab' + k.charAt(0).toUpperCase() + k.slice(1));
        if (el) el.style.display = (k === currentDataTrxSub) ? 'block' : 'none';
      });
      if (currentDataTrxSub === 'trx') renderTrxTable();
      if (currentDataTrxSub === 'audit') {
        renderAuditUserOptions();
        const sel = $('auditUserSelect');
        const mand = $('auditSelectMandatoryBanner');
        if (!sel || !sel.value) {
          if (mand) mand.style.display = 'flex';
          if ($('auditSaldoBox')) $('auditSaldoBox').style.display = 'none';
          if ($('auditDetailCard')) $('auditDetailCard').style.display = 'none';
          if (sel) sel.style.borderColor = 'var(--danger)';
        }
      }
      restartTabAutoRefresh(currentDataTrxSub);
    }
    
    function switchSettingsSub(sub) {
      mountGroupedSubPanels();
      currentSettingsSub = sub || 'api_server';
      document.querySelectorAll('#settingsSubNav .sub-group-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.sub === currentSettingsSub);
      });
      ['api_server', 'payment', 'bot_notif', 'appearance', 'debug_center', 'panel_prefs'].forEach(k => {
        const el = $('setSub_' + k);
        if (el) el.style.display = (k === currentSettingsSub) ? 'block' : 'none';
      });
      if ($('tabMetodetopup')) $('tabMetodetopup').style.display = (currentSettingsSub === 'payment') ? 'block' : 'none';
      if ($('tabNotifstok')) $('tabNotifstok').style.display = (currentSettingsSub === 'bot_notif') ? 'block' : 'none';
      if ($('tabRunningtext')) $('tabRunningtext').style.display = (currentSettingsSub === 'appearance') ? 'block' : 'none';
      if ($('tabDebug')) $('tabDebug').style.display = (currentSettingsSub === 'debug_center') ? 'block' : 'none';
    
      if (currentSettingsSub === 'api_server') { loadHostApiConfigs(); renderApiStatusForm(); }
      if (currentSettingsSub === 'payment') { loadHostApiConfigs(); loadPaymentMethodsAdmin(); }
      if (currentSettingsSub === 'bot_notif') { loadHostApiConfigs(); loadNotifStokAdmin(false); }
      if (currentSettingsSub === 'appearance') { loadRunningTextAdmin(); }
      if (currentSettingsSub === 'debug_center') {
        currentActiveTab = 'debug';
        renderStuckList(); renderAnomalyList(); renderSysInfo(); renderDiagBox(); loadWebhookLogs(false);
      } else {
        currentActiveTab = 'settings';
      }
      if (currentSettingsSub === 'panel_prefs') { renderTabRefreshSettings(); renderStorageInfo(); }
    }
    
    function switchTab(tab) {
      mountGroupedSubPanels();
      const notifChildren = ['verify', 'topup', 'preorder', 'emergency'];
      const dataTrxChildren = ['trx', 'audit'];
      const settingsChildMap = {
        metodetopup: 'payment',
        notifstok: 'bot_notif',
        runningtext: 'appearance',
        debug: 'debug_center',
        docapi2: 'api_server'
      };
    
      let mainTab = tab;
      if (notifChildren.includes(tab)) {
        mainTab = 'notifikasi';
        currentNotifSub = tab;
      } else if (dataTrxChildren.includes(tab)) {
        mainTab = 'datatransaksi';
        currentDataTrxSub = tab;
      } else if (settingsChildMap[tab]) {
        mainTab = 'settings';
        currentSettingsSub = settingsChildMap[tab];
      }
    
      currentActiveTab = tab;
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === mainTab));
    
      ['dashboard', 'notifikasi', 'datatransaksi', 'users', 'virtualprod', 'teleadmin', 'khfydownline', 'livechat', 'settings'].forEach(t => {
        const el = $('tab' + t.charAt(0).toUpperCase() + t.slice(1));
        if (el) el.style.display = (t === mainTab) ? 'block' : 'none';
      });
    
      if (mainTab === 'notifikasi') {
        switchNotifSub(currentNotifSub);
        return;
      }
      if (mainTab === 'datatransaksi') {
        switchDataTrxSub(currentDataTrxSub);
        return;
      }
      if (mainTab === 'settings') {
        switchSettingsSub(currentSettingsSub);
        return;
      }
    
      if (mainTab === 'khfydownline') loadKhfyDownlines(false);
      if (mainTab === 'virtualprod') loadVirtualProductsAdmin(false);
      if (mainTab === 'teleadmin') loadTeleadminAllBots(false);
      if (mainTab === 'livechat') { populateAdminLcNewUserSelect(); loadAdminLivechatList(false); }
      if (mainTab === 'users') renderUsersTable();
      if (mainTab === 'dashboard') renderDashboard();
    
      restartTabAutoRefresh(mainTab);
      logMsg('DEBUG', 'UI', 'Pindah tab: ' + mainTab);
    }
    document.addEventListener('DOMContentLoaded', () => {
      mountGroupedSubPanels();
      document.querySelectorAll('.tab-btn').forEach(b => b.addEventListener('click', () => switchTab(b.dataset.tab)));
    });
    
    // ================== MASUK PANEL & INIT ==================
    
    function enterPanel() {
      $('authOverlay').style.display = 'none';
      $('mainDashboard').style.display = 'block';
      $('btnLogout').style.display = 'inline-flex';
      $('btnLock').style.display = 'inline-flex';
      $('adminChip').style.display = 'flex';
      $('adminChipName').textContent = S.currentUser.username;
      initDateFiltersAutoToday();
      loadPrefs();
      refreshAllData(true);
      fetchKhfyProfile(false);
      renderAuditTrail();
    
      renderSysInfo();
      startAutoRefresh();
      startClock();
      resetIdleTimer();
      toast('success', 'Selamat Datang, ' + S.currentUser.username, 'Panel siap digunakan — mode ' + S.mode.toUpperCase());
      paSyncNativeSession();
    
    }
    
    function paUpdateNetworkUI(online) {
      const b = $('paOfflineBanner');
      if (b) b.style.display = online ? 'none' : 'flex';
    }
    window.__paOnNetworkChange = function(online) {
      paUpdateNetworkUI(!!online);
      if (online) {
        toast('success', 'Koneksi Kembali', 'Jaringan tersambung, menyinkronkan data...');
        if (S.currentUser) refreshAllData(false);
        else {
          const tok = localStorage.getItem(LS.session) || sessionStorage.getItem(LS.session);
          if (tok) verifySession(tok);
        }
      } else {
        toast('error', 'Offline', 'Koneksi internet terputus');
      }
    };
    window.addEventListener('online', () => window.__paOnNetworkChange(true));
    window.addEventListener('offline', () => window.__paOnNetworkChange(false));
    async function initApp() {
      paUpdateNetworkUI(navigator.onLine !== false);
      logMsg('INFO', 'BOOT', 'Panel dimuat dalam mode LIVE.');
      const params = new URLSearchParams(location.search);
      const gErr = params.get('error') || params.get('auth_error');
      if (gErr) {
        toast('error', 'Login Google', decodeURIComponent(gErr));
        window.history.replaceState({}, document.title, window.location.pathname);
      }
      const urlTok = params.get('session_token') || params.get('token') || params.get('auth_token');
      if (urlTok) {
        localStorage.setItem(LS.session, urlTok);
        window.history.replaceState({}, document.title, window.location.pathname);
      }
      const base = await detectApiBase();
      S.mode = 'live';
      S.apiBase = base || '';
      initGoogleAdminSignIn();
      const token = localStorage.getItem(LS.session) || sessionStorage.getItem(LS.session);
      if (token) await verifySession(token);
    }
    
    function startClock() {
      function tickClock() {
        const now = new Date();
        const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
        const wib = new Date(utc + (7 * 3600000));
        
        const h = wib.getHours();
        const m = wib.getMinutes();
        const s = wib.getSeconds();
        const ms = wib.getMilliseconds();
        
        const hStr = pad2(h);
        const mStr = pad2(m);
        const sStr = pad2(s);
        const msStr = String(ms).padStart(3, '0');
        
        const el = $('clockWIB');
        if (el) el.textContent = hStr + ':' + mStr + ':' + sStr + ' WIB';
        
        const digi = $('digitalClockLive');
        if (digi) digi.innerHTML = hStr + ':' + mStr + ':' + sStr + '.<small style="font-size:15px; color:#5a6e8c;">' + msStr + '</small> WIB';
        
        const dateEl = $('digitalDateLive');
        if (dateEl) {
          const days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
          const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
          dateEl.textContent = days[wib.getDay()] + ', ' + pad2(wib.getDate()) + ' ' + months[wib.getMonth()] + ' ' + wib.getFullYear();
        }
        
        const hDeg = (h % 12 + m / 60 + s / 3600) * 30;
        const mDeg = (m + s / 60) * 6;
        const sDeg = (s + ms / 1000) * 6;
        
        const hHand = $('analogHourHand');
        const mHand = $('analogMinHand');
        const sHand = $('analogSecHand');
        
        if (hHand) hHand.setAttribute('transform', 'rotate(' + hDeg + ' 80 80)');
        if (mHand) mHand.setAttribute('transform', 'rotate(' + mDeg + ' 80 80)');
        if (sHand) sHand.setAttribute('transform', 'rotate(' + sDeg + ' 80 80)');
        
        requestAnimationFrame(tickClock);
      }
      requestAnimationFrame(tickClock);
    }
    
    // ================== AUTO REFRESH ==================
    let _isSyncingAll = false;
    let _paRenderSig = {};
    function paHasChanged(key, val) {
      const s = typeof val === 'string' ? val : JSON.stringify(val);
      if (_paRenderSig[key] === s) return false;
      _paRenderSig[key] = s;
      return true;
    }
    function startAutoRefresh() {
      if (S.refreshTimer) { clearInterval(S.refreshTimer); S.refreshTimer = null; }
      if (!S.prefs.autoRefresh || S.prefs.autoRefresh <= 0) return;
      S.refreshTimer = setInterval(() => { if (!document.hidden) refreshAllData(false); }, S.prefs.autoRefresh * 1000);
    }
    
    async function refreshAllData(showToast) {
      if (!S.currentUser) return;
      if (_isSyncingAll && !showToast) return;
      _isSyncingAll = true;
      const icon = $('syncIcon'); if (icon && showToast) icon.classList.add('spin');
    
      try {
        const [resU, resH, resT, resS] = await Promise.all([
          apiCall('list_users', { session_token: S.currentUser.session_token }).catch(e => ({ status: false, message: e.message })),
          apiCall('admin_list_all_history', { session_token: S.currentUser.session_token }).catch(e => ({ status: false, message: e.message })),
          apiCall('admin_list_topup', { session_token: S.currentUser.session_token }, true).catch(e => ({ status: false, message: e.message })),
          apiCall('get_api_status', {}).catch(e => ({ status: false, message: e.message })),
          loadAdminPreorders(false).catch(() => null),
          loadEmergencyAdmin(false).catch(() => null),
          loadAdminLivechatList(false).catch(() => null)
    
        ]);
        let fatal = false;
        const deepFind = (obj, cond) => { let res = []; const s = (o) => { if(!o) return; if(Array.isArray(o)) o.forEach(s); else if(typeof o === 'object') { if(cond(o)) res.push(o); else Object.values(o).forEach(s); } }; s(obj); return res; };
        const rawUsers = (resU && Array.isArray(resU.data)) ? resU.data : (Array.isArray(resU) ? resU : deepFind(resU, o => o && o.username && (o.role || o.saldo !== undefined)));
        S.users = rawUsers.map(u => { u.saldo = parseInt(u.saldo||0); return u; });
        if (!S.users.length && resU.message) { fatal = true; logMsg('ERROR', 'API', 'Users gagal: ' + resU.message); }
        
        const rawTrx = (resH && Array.isArray(resH.data)) ? resH.data : (Array.isArray(resH) ? resH : deepFind(resH, o => o && (o.refid_h2h || o.kode_produk || o.target || o.sn)));
        S.trx = rawTrx.map(t => {
          let st = String(t.status || t.status_trx || t.trx_status || 'PENDING').toUpperCase();
          if(st.includes('SUKSES') || st.includes('SUCCESS') || st === 'OK') st = 'BERHASIL';
          if(st.includes('FAIL') || st.includes('ERROR') || st.includes('BATAL')) st = 'GAGAL';
          t.status = st;
          t.refid_h2h = t.refid_h2h || t.refid || t.ref_id || '-';
          t.kode_produk = t.kode_produk || t.kode || '-';
          t.target = t.target || t.tujuan || '-';
          t.created_at = t.created_at || t.waktu || t.tanggal || '-';
          t.username = t.username || t.user || t.user_id || 'Sistem';
          t.harga = parseInt(t.harga || t.price || t.nominal || 0);
          return t;
        });
        if (!S.trx.length && resH && resH.message) logMsg('WARN', 'API', 'TRX kosong: ' + resH.message);
        let rawTopups = [];
        const extractList = (r) => {
          if (!r) return [];
          if (Array.isArray(r)) return r;
          if (r.data && Array.isArray(r.data)) return r.data;
          if (r.topups && Array.isArray(r.topups)) return r.topups;
          return deepFind(r, o => o && (o.amount || o.unique_amount || o.nominal || o.nominal_unik || (o.id && String(o.id).toLowerCase().includes('tp'))));
        };
        rawTopups = extractList(resT);
        if (!rawTopups.length && S.mode === 'live') {
          try {
            const fb1 = await fetch(S.apiBase + 'topup_api.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ action: 'list', session_token: S.currentUser.session_token })
            }).then(r => r.json()).catch(() => null);
            rawTopups = extractList(fb1);
          } catch(e) {}
        }
        if (!rawTopups.length && S.mode === 'live') {
          try {
            const fb2 = await fetch(S.apiBase + 'auth.php?action=admin_list_topup&session_token=' + encodeURIComponent(S.currentUser.session_token) + '&_t=' + Date.now()).then(r => r.json()).catch(() => null);
            rawTopups = extractList(fb2);
          } catch(e) {}
        }
        const normalizeTopup = (t) => {
          let st = String(t.status || t.status_trx || 'PENDING').toUpperCase().trim();
          if (st.includes('BERHASIL') || st.includes('SUKSES') || st.includes('SUCCESS') || st === 'OK') st = 'BERHASIL';
          else if (st.includes('FAIL') || st.includes('ERROR') || st.includes('BATAL') || st.includes('CANCEL') || st.includes('TOLAK') || st === 'GAGAL') st = 'GAGAL';
          else st = 'PENDING';
          const nominal = parseInt(t.unique_amount || t.nominal_unik || t.amount || t.nominal || t.harga || 0);
          const baseNominal = parseInt(t.amount || t.nominal || t.nominal_dasar || nominal || 0);
          let tm = 0;
          if (t.time && !isNaN(t.time)) {
            tm = Number(t.time) > 1e11 ? Math.floor(Number(t.time) / 1000) : Number(t.time);
          } else if (t.created_at || t.waktu || t.tanggal || t.date) {
            const p = parseWIB(t.created_at || t.waktu || t.tanggal || t.date);
            tm = p ? Math.floor(p / 1000) : Math.floor(Date.now() / 1000);
          } else {
            tm = Math.floor(Date.now() / 1000);
          }
          return {
            id: String(t.id || t.topup_id || t.refid_h2h || t.ref_id || ('TP-' + tm)),
            type: String(t.type || t.tipe || (String(t.kode_produk || '').includes('UPGRADE_BOT') ? 'UPGRADE_BOT' : (String(t.kode_produk || '').includes('AKTIVASI') ? 'AKTIVASI_AKUN' : 'TOPUP'))).toUpperCase(),
            username: t.username || t.user || t.user_id || '-',
            user_id: t.user_id || t.userId || '',
            amount: baseNominal,
            unique_amount: nominal,
            status: st,
            time: tm,
            method: t.method || t.metode || '-'
          };
        };
        const mappedTopups = rawTopups.map(normalizeTopup);
        try {
          for (let i = 0; i < localStorage.length; i++) {
            const k = localStorage.key(i);
            if (k && k.startsWith('dt17_pending_topup_')) {
              const uName = k.replace('dt17_pending_topup_', '');
              const pData = JSON.parse(localStorage.getItem(k));
              if (pData && pData.id && !mappedTopups.some(m => m.id === pData.id)) {
                mappedTopups.unshift(normalizeTopup({
                  id: pData.id,
                  username: uName,
                  amount: pData.amount,
                  unique_amount: pData.amount,
                  status: 'PENDING',
                  time: Math.floor((pData.time || Date.now()) / 1000),
                  method: pData.method || 'transfer'
                }));
              }
            }
          }
        } catch(e) {}
        if (Array.isArray(S.trx)) {
          S.trx.forEach(trxItem => {
            if (isTopupTrx(trxItem)) {
              const ref = String(trxItem.refid_h2h || trxItem.id || '');
              if (ref && !mappedTopups.some(m => m.id === ref)) {
                mappedTopups.push(normalizeTopup({
                  id: ref,
                  username: trxItem.username,
                  user_id: trxItem.user_id,
                  amount: trxItem.harga,
                  unique_amount: trxItem.harga,
                  status: trxItem.status,
                  created_at: trxItem.created_at,
                  method: 'transfer'
                }));
              }
            }
          });
        }
        S.topups = mappedTopups;
        if (resS.status && resS.data) {
          S.apiStatus = resS.data;
          if (resS.data.maintenance !== undefined || resS.data.is_maintenance !== undefined) {
            S.prefs.maintenance = !!(resS.data.maintenance || resS.data.is_maintenance);
            if ($('setMaintenance')) $('setMaintenance').checked = S.prefs.maintenance;
          }
        }
        if (fatal && S.mode === 'live' && /sesi|session|token|unauthor|admin/i.test(resU.message || '')) {
          toast('error', 'Sesi Berakhir', 'Silakan login kembali');
          localStorage.removeItem(LS.session); sessionStorage.removeItem(LS.session);
          setTimeout(() => location.reload(), 1500); return;
        }
        S.lastSync = nowWIBStr();
        if ($('lastSyncText')) $('lastSyncText').textContent = 'Sinkron ' + S.lastSync.slice(11, 16);
        paProcessRealtimeMonitor();
    
        renderAll();
        if (showToast) toast('success', 'Data Disinkronkan', S.users.length + ' user, ' + S.trx.length + ' transaksi, ' + S.topups.length + ' topup');
      } catch (e) {
        logMsg('ERROR', 'SYNC', 'Refresh gagal: ' + e.message);
        toast('error', 'Sinkronisasi Gagal', e.message);
      } finally {
        _isSyncingAll = false;
        if (icon) icon.classList.remove('spin');
    
      }
    }
    
    function isPaUserBusyEditing() {
      const ae = document.activeElement;
      if (ae && (ae.tagName === 'INPUT' || ae.tagName === 'TEXTAREA' || ae.tagName === 'SELECT')) return true;
      if (document.querySelector('.modal.show')) return true;
      return false;
    }
    function renderAll(force = false) {
      const busy = isPaUserBusyEditing();
      const tab = currentActiveTab || 'dashboard';
      if (tab === 'dashboard' || force) renderDashboard();
      else updateTabBadges();
      updateDebugBadges();
      if (busy && !force) return;
      if (tab === 'users' && (force || paHasChanged('users', S.users.map(u => u.id + ':' + u.saldo + ':' + u.status + ':' + u.verified + ':' + u.role + ':' + (u.block_404 ? 1 : 0)).join('|')))) renderUsersTable();
    
      if (tab === 'verify' && (force || paHasChanged('verify', S.users.map(u => u.id + ':' + u.verified + ':' + u.api_key).join('|')))) renderVerifyTable();
      if (tab === 'trx' && (force || paHasChanged('trx', S.trx.length + ':' + (S.trx[0] ? S.trx[0].refid_h2h + ':' + S.trx[0].status : '')))) renderTrxTable();
      if (tab === 'topup' && (force || paHasChanged('topup', S.topups.map(t => t.id + ':' + t.status).join('|')))) renderTopupTable();
      if (tab === 'debug') { renderStuckList(); renderAnomalyList(); renderSysInfo(); }
      if (tab === 'settings') { renderApiStatusForm(); renderStorageInfo(); }
      if (tab === 'audit') {
        if (paHasChanged('auditUsers', S.users.map(u => u.id + ':' + u.saldo).join('|'))) renderAuditUserOptions();
        if (S.audit) loadAuditData(false);
      }
    }
    
    const PA_SOUND_DIRS = ['/sound/', '../sound/', 'sound/'];
    const PA_DIGITS = ['nol_2.ogg','satu_2.ogg','dua_2.ogg','tiga_2.ogg','empat_2.ogg','lima_2.ogg','enam_2.ogg','tujuh_2.ogg','delapan_2.ogg','sembilan_2.ogg'];
    let _paSoundDir = '';
    let _paAudioCtx = null;
    const _paAudioBuf = new Map();
    let _paVoiceQ = [];
    let _paVoiceBusy = false;
    let _paMonInit = false;
    const _paSeen = { topup: new Set(), verify: new Set(), po: new Set(), emg: new Set(), chat: new Set() };
    function isPaNotifSoundOn() { return S.prefs.notifSound !== false; }
    function isPaTopupVoiceOn() { return S.prefs.topupVoice !== false; }
    function paGetAudioCtx() {
      try {
        const AC = window.AudioContext || window.webkitAudioContext;
        if (!AC) return null;
        if (!_paAudioCtx) _paAudioCtx = new AC();
        if (_paAudioCtx.state === 'suspended') _paAudioCtx.resume().catch(() => {});
        return _paAudioCtx;
      } catch (e) { return null; }
    }
    ['pointerdown','touchstart','click'].forEach(ev => window.addEventListener(ev, () => { try { const c = paGetAudioCtx(); if (c) { const b = c.createBuffer(1,1,22050); const s = c.createBufferSource(); s.buffer = b; s.connect(c.destination); s.start(0); } } catch (e) {} }, { passive: true }));
    async function paResolveSoundDir() {
      if (_paSoundDir) return _paSoundDir;
      for (const dir of PA_SOUND_DIRS) {
        try {
          const r = await _origFetch(dir + 'notif.ogg', { method: 'GET', cache: 'no-cache' });
          if (r && r.ok && !String(r.headers.get('content-type') || '').toLowerCase().includes('text/html')) { _paSoundDir = dir; return dir; }
        } catch (e) {}
      }
      return '../sound/';
    }
    function paTerbilangFiles(amount) {
      let n = Math.round(Number(amount) || 0);
      const out = [];
      if (n <= 0) return ['nol_2.ogg', 'rupiah_2.ogg'];
      const u1000 = x => {
        x = Math.floor(x);
        if (x >= 100) { const r = Math.floor(x / 100); if (r === 1) out.push('seratus_2.ogg'); else out.push(PA_DIGITS[r], 'ratus_2.ogg'); x %= 100; }
        if (x >= 20) { out.push(PA_DIGITS[Math.floor(x / 10)], 'puluh_2.ogg'); x %= 10; }
        else if (x >= 12) { out.push(PA_DIGITS[x - 10], 'belas_2.ogg'); return; }
        else if (x === 11) { out.push('sebelas_2.ogg'); return; }
        else if (x === 10) { out.push('sepuluh_2.ogg'); return; }
        if (x > 0) out.push(PA_DIGITS[x]);
      };
      [[1000000000000,'triliun.mp3'],[1000000000,'miliar.mp3'],[1000000,'juta_2.ogg']].forEach(([d,f]) => { if (n >= d) { u1000(Math.floor(n/d)); out.push(f); n %= d; } });
      if (n >= 1000) { const rb = Math.floor(n / 1000); if (rb === 1) out.push('seribu_2.ogg'); else { u1000(rb); out.push('ribu_2.ogg'); } n %= 1000; }
      if (n > 0) u1000(n);
      out.push('rupiah_2.ogg');
      return out;
    }
    async function paPlayFile(url) {
      try {
        const ctx = paGetAudioCtx();
        if (ctx) {
          let buf = _paAudioBuf.get(url);
          if (!buf) {
            const r = await _origFetch(url, { cache: 'force-cache' });
            if (r && r.ok) {
              const ab = await r.arrayBuffer();
              if (ab && ab.byteLength > 100) {
                buf = await new Promise((res, rej) => { const p = ctx.decodeAudioData(ab.slice(0), res, rej); if (p && p.then) p.then(res, rej); });
                _paAudioBuf.set(url, buf);
              }
            }
          }
          if (buf) {
            return await new Promise(resolve => {
              let done = false; const fin = v => { if (done) return; done = true; clearTimeout(tm); resolve(v); };
              const tm = setTimeout(() => fin(true), Math.max(1200, Math.ceil((buf.duration || 1) * 1000) + 900));
              try { const src = ctx.createBufferSource(); src.buffer = buf; src.connect(ctx.destination); src.onended = () => fin(true); src.start(0); } catch (e) { fin(false); }
            });
          }
        }
      } catch (e) {}
      return await new Promise(resolve => {
        let done = false; const fin = v => { if (done) return; done = true; clearTimeout(tm); resolve(v); };
        const tm = setTimeout(() => fin(false), 4500);
        try { const a = new Audio(url); a.onended = () => fin(true); a.onerror = () => fin(false); const p = a.play(); if (p && p.catch) p.catch(() => fin(false)); } catch (e) { fin(false); }
      });
    }
    async function paPlayNotifHybrid(force = false) {
      if (!force && !isPaNotifSoundOn()) return false;
      if (isAdminNativeApp() && window.PanelAdminApp && typeof window.PanelAdminApp.playNotifSound === 'function') {
        try {
          const r = window.PanelAdminApp.playNotifSound();
          if (r !== false && r !== 'false' && r !== 0) return true;
        } catch (e) {}
      }
      const dir = await paResolveSoundDir();
      return await paPlayFile(dir + 'notif.ogg');
    }
    async function paDrainVoiceQ() {
      if (_paVoiceBusy) return;
      _paVoiceBusy = true;
      try {
        while (_paVoiceQ.length) {
          const job = _paVoiceQ.shift();
          if (!job) continue;
          const dir = await paResolveSoundDir();
          await paPlayFile(dir + 'notif.ogg');
          if (job.amount > 0 && (job.force || isPaTopupVoiceOn())) {
            const files = paTerbilangFiles(job.amount);
            for (const f of files) await paPlayFile(dir + f);
          }
          await new Promise(r => setTimeout(r, 180));
        }
      } finally { _paVoiceBusy = false; }
    }
    function paAnnounceTopupSound(amount, force = false) {
      const val = Math.round(Number(amount) || 0);
      if (!force && !isPaNotifSoundOn() && !isPaTopupVoiceOn()) return;
      if (isAdminNativeApp() && window.PanelAdminApp && typeof window.PanelAdminApp.speakTopupAmount === 'function') {
        try {
          const ok = window.PanelAdminApp.speakTopupAmount(val, force || isPaTopupVoiceOn());
          if (ok !== false && ok !== 'false') return;
        } catch (e) {}
      }
      _paVoiceQ.push({ amount: val, force });
      paDrainVoiceQ();
    }
    function paSyncNativeSession() {
      if (!isAdminNativeApp() || !window.PanelAdminApp || !S.currentUser) return;
      try {
        if (typeof window.PanelAdminApp.saveSession === 'function') {
          window.PanelAdminApp.saveSession(JSON.stringify({
            session_token: S.currentUser.session_token || '',
            username: S.currentUser.username || 'admin',
            api_key: S.currentUser.api_key || '',
            refresh_interval: parseInt(S.prefs.autoRefresh || 5, 10),
            notif_sound: isPaNotifSoundOn(),
            topup_voice: isPaTopupVoiceOn()
          }));
        }
      } catch (e) {}
    }
    function paSyncNativeRefreshInterval() {
      if (!isAdminNativeApp() || !window.PanelAdminApp) return;
      try {
        if (typeof window.PanelAdminApp.setRefreshInterval === 'function') {
          window.PanelAdminApp.setRefreshInterval(parseInt(S.prefs.autoRefresh || 0, 10));
        }
      } catch (e) {}
    }
    function paSyncNativeMetrics() {
      if (!isAdminNativeApp() || !window.PanelAdminApp || typeof window.PanelAdminApp.updateMetrics !== 'function') return;
      try {
        const today = wibDateOnly();
        const todayTrx = S.trx.filter(t => !isTopupTrx(t) && (t.created_at || '').startsWith(today));
        const trxOk = todayTrx.filter(t => t.status === 'BERHASIL').length;
        const trxFail = todayTrx.filter(t => t.status === 'GAGAL').length;
        const topupPend = S.topups.filter(t => t.status === 'PENDING' && !isTopupStale(t)).length;
        const verifyPend = S.users.filter(u => u.role !== 'admin' && !(u.verified === true || u.verified === '1' || u.verified === 1)).length;
        const poPend = (window.rawAdminPoList || []).filter(x => String(x.status).toUpperCase() === 'PENDING').length;
        const emgPend = (window.rawAdminEmergencyList || []).filter(x => String(x.status).toUpperCase() === 'PENDING').length;
        const chatUnread = (window.lcAdminThreads || []).reduce((s, t) => s + parseInt(t.unread_admin || 0, 10), 0);
        window.PanelAdminApp.updateMetrics(JSON.stringify({
          topup: topupPend, emergency: emgPend, verify: verifyPend, preorder: poPend,
          trx_ok: trxOk, trx_fail: trxFail, chat: chatUnread,
          refresh_interval: parseInt(S.prefs.autoRefresh || 0, 10)
        }));
      } catch (e) {}
    }
    function paProcessRealtimeMonitor() {
      const pendTopups = S.topups.filter(t => t.status === 'PENDING' && !isTopupStale(t));
      const unvUsers = S.users.filter(u => u.role !== 'admin' && !(u.verified === true || u.verified === '1' || u.verified === 1));
      const pendPo = (window.rawAdminPoList || []).filter(x => String(x.status).toUpperCase() === 'PENDING');
      const pendEmg = (window.rawAdminEmergencyList || []).filter(x => String(x.status).toUpperCase() === 'PENDING');
      const unreadChats = (window.lcAdminThreads || []).filter(t => parseInt(t.unread_admin || 0, 10) > 0);
      if (!_paMonInit) {
        _paMonInit = true;
        pendTopups.forEach(t => _paSeen.topup.add(String(t.id)));
        unvUsers.forEach(u => _paSeen.verify.add(String(u.id)));
        pendPo.forEach(p => _paSeen.po.add(String(p.ref_id)));
        pendEmg.forEach(e => _paSeen.emg.add(String(e.ref_id)));
        unreadChats.forEach(c => _paSeen.chat.add(String(c.user_id) + ':' + String(c.updated_at_str || c.unread_admin)));
        paSyncNativeMetrics();
        return;
      }
      pendTopups.forEach(t => {
        const k = String(t.id);
        if (_paSeen.topup.has(k)) return;
        _paSeen.topup.add(k);
        const nom = parseInt(t.unique_amount || t.amount || 0, 10);
        const tp = String(t.type || 'TOPUP').toUpperCase();
        toast('info', tp === 'TOPUP' ? 'Permintaan Topup Baru' : 'Permintaan ' + tp, t.username + ' • ' + fmtRp(nom));
        if (tp === 'TOPUP') paAnnounceTopupSound(nom, false);
        else paPlayNotifHybrid(false);
        try { if (window.PanelAdminApp && typeof window.PanelAdminApp.showFloatingTopup === 'function') window.PanelAdminApp.showFloatingTopup(k, String(t.username || ''), nom, tp); } catch (e) {}
      });
      unvUsers.forEach(u => {
        const k = String(u.id);
        if (_paSeen.verify.has(k)) return;
        _paSeen.verify.add(k);
        toast('info', 'Permintaan Aktivasi Akun', u.username + ' menunggu verifikasi');
        paPlayNotifHybrid(false);
        try { if (window.PanelAdminApp && typeof window.PanelAdminApp.showFloatingAlert === 'function') window.PanelAdminApp.showFloatingAlert('AKTIVASI', 'Aktivasi Akun Baru', u.username + ' (' + (u.nomorwa || '-') + ') menunggu verifikasi'); } catch (e) {}
      });
      pendPo.forEach(p => {
        const k = String(p.ref_id);
        if (_paSeen.po.has(k)) return;
        _paSeen.po.add(k);
        toast('warn', 'Pre-Order XLA Baru', p.username + ' • ' + p.kode + ' → ' + p.target);
        paPlayNotifHybrid(false);
        try { if (window.PanelAdminApp && typeof window.PanelAdminApp.showFloatingAlert === 'function') window.PanelAdminApp.showFloatingAlert('PREORDER', 'Antrean Pre-Order Baru', p.username + ' • ' + p.kode + ' (' + p.target + ')'); } catch (e) {}
      });
      pendEmg.forEach(em => {
        const k = String(em.ref_id);
        if (_paSeen.emg.has(k)) return;
        _paSeen.emg.add(k);
        toast('error', 'Antrean Sistem Darurat Baru', em.username + ' • ' + em.kode_produk + ' → ' + em.target);
        paPlayNotifHybrid(false);
        try { if (window.PanelAdminApp && typeof window.PanelAdminApp.showFloatingAlert === 'function') window.PanelAdminApp.showFloatingAlert('EMERGENCY', 'Sistem Darurat Baru', em.username + ' • ' + em.kode_produk + ' (' + em.target + ')'); } catch (e) {}
      });
      unreadChats.forEach(c => {
        const k = String(c.user_id) + ':' + String(c.updated_at_str || c.unread_admin);
        if (_paSeen.chat.has(k)) return;
        _paSeen.chat.add(k);
        toast('info', 'Livechat Baru: ' + c.username, c.last_text || 'Pesan baru masuk');
        paPlayNotifHybrid(false);
        try { if (window.PanelAdminApp && typeof window.PanelAdminApp.showFloatingChat === 'function') window.PanelAdminApp.showFloatingChat(String(c.user_id), String(c.username || ''), String(c.last_text || '')); } catch (e) {}
      });
      paSyncNativeMetrics();
    }
    window.__paSetRefreshInterval = function(sec) {
      const v = Math.max(0, Math.min(300, parseInt(sec || 0, 10)));
      S.prefs.autoRefresh = v;
      localStorage.setItem(LS.prefs, JSON.stringify(S.prefs));
      if ($('setRefreshInterval')) $('setRefreshInterval').value = v;
      startAutoRefresh();
      restartTabAutoRefresh(currentActiveTab);
      paSyncNativeMetrics();
      toast('info', 'Auto-Refresh', v > 0 ? ('Diubah ke ' + v + ' detik') : 'Auto-refresh dimatikan');
    };
    window.__paOnNativeActionDone = function() { refreshAllData(false); };
    window.__paHandleBack = function() {
      const openModals = document.querySelectorAll('.modal.show');
      if (openModals.length) {
        const topModal = Array.from(openModals).reduce((top, modal) =>
          (Number(modal.dataset.modalStackOrder) || 0) > (Number(top.dataset.modalStackOrder) || 0) ? modal : top
        );
        closeModal(topModal.id);
        return 'handled';
      }
      if (currentActiveTab && currentActiveTab !== 'dashboard') { switchTab('dashboard'); return 'handled'; }
      return 'minimize';
    };
    
    // ================== ANALITIK DASAR ==================
    const isStuck = t => {
      if (!S.prefs.stuckMinutes || S.prefs.stuckMinutes <= 0) return false;
      const st = String(t.status || '').toUpperCase();
      return (st === 'PENDING' || st === 'PROSES') && (Date.now() - parseWIB(t.created_at)) > S.prefs.stuckMinutes * 60000;
    };
    const isTopupStale = t => {
      if (!S.prefs.topupStaleMinutes || S.prefs.topupStaleMinutes <= 0) return false;
      return t.status === 'PENDING' && (Date.now() - t.time * 1000) > S.prefs.topupStaleMinutes * 60000;
    };
    const isTopupTrx = t => (t.server_code === 'TOPUP SALDO' || t.server_code === 'TOPUP QRIS' || t.kode_produk === 'SALDO' || String(t.refid_h2h || '').startsWith('TP-'));
    
    function trxCountByUser(userId) { const user = S.users.find(x => String(x.id) === String(userId)); const uname = user ? String(user.username).toLowerCase() : ''; return S.trx.filter(t => (String(t.user_id) === String(userId) || (uname && String(t.username).toLowerCase() === uname)) && !isTopupTrx(t)).length; }
    
    // ================== DASHBOARD ==================
    window.calViewYear = null;
    window.calViewMonth = null;
    window.dashboardActiveDate = null;
    
    function changeCalMonth(delta) {
      if (window.calViewMonth === null) {
        const now = new Date();
        window.calViewYear = now.getFullYear();
        window.calViewMonth = now.getMonth();
      }
      window.calViewMonth += delta;
      if (window.calViewMonth < 0) { window.calViewMonth = 11; window.calViewYear--; }
      else if (window.calViewMonth > 11) { window.calViewMonth = 0; window.calViewYear++; }
      renderCalendar();
    }
    
    function onCalDateClick(dateStr) {
      if (window.dashboardActiveDate === dateStr) {
      window.dashboardActiveDate = null;
    } else {
      window.dashboardActiveDate = dateStr;
    }
    const targetTgl = window.dashboardActiveDate || wibDateOnly();
    if ($('trxDateFrom')) $('trxDateFrom').value = targetTgl;
    if ($('trxDateTo')) $('trxDateTo').value = targetTgl;
    trxPage = 1;
    if (currentActiveTab === 'trx') renderTrxTable();
    renderCalendar();
    
      renderDashboard();
      if (window.dashboardActiveDate) {
        toast('info', 'Filter Tanggal Aktif', 'Menampilkan data tanggal ' + dateStr);
      } else {
        toast('info', 'Filter Tanggal Dilepas', 'Menampilkan kembali data seluruhnya');
      }
    }
    
    function clearDateFilter() {
      window.dashboardActiveDate = null;
      const today = wibDateOnly();
      const yesterday = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta' }).format(new Date(Date.now() - 86400000)).slice(0, 10);
      if ($('trxDateFrom')) $('trxDateFrom').value = yesterday;
      if ($('trxDateTo')) $('trxDateTo').value = today;
      trxPage = 1;
      if (currentActiveTab === 'trx') renderTrxTable();
      renderCalendar();
    
      renderDashboard();
    }
    
    function renderCalendar() {
      const grid = $('calDaysGrid');
      if (!grid) return;
      const now = new Date();
      const currentYear = now.getFullYear();
      const currentMonth = now.getMonth();
      const todayDateStr = now.getFullYear() + '-' + pad2(now.getMonth() + 1) + '-' + pad2(now.getDate());
      
      if (window.calViewYear === null) window.calViewYear = currentYear;
      if (window.calViewMonth === null) window.calViewMonth = currentMonth;
      
      const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
      const isCurrentMonth = (window.calViewYear === currentYear && window.calViewMonth === currentMonth);
      
      if ($('calNavLabel')) $('calNavLabel').textContent = months[window.calViewMonth] + ' ' + window.calViewYear;
      if ($('calMonthTitle')) $('calMonthTitle').textContent = months[currentMonth] + ' ' + currentYear;
      if ($('calActiveMonthBadge')) $('calActiveMonthBadge').style.display = isCurrentMonth ? 'inline-flex' : 'none';
      const calSig = window.calViewYear + '-' + window.calViewMonth + '-' + (window.dashboardActiveDate || '') + '-' + todayDateStr;
      if (grid.dataset.calSig === calSig) {
        const bnr = $('calFilterBanner');
        if (bnr) bnr.style.display = window.dashboardActiveDate ? 'flex' : 'none';
        return;
      }
      grid.dataset.calSig = calSig;
    
      
      const firstDayIdx = new Date(window.calViewYear, window.calViewMonth, 1).getDay();
      const daysInMonth = new Date(window.calViewYear, window.calViewMonth + 1, 0).getDate();
      
      let html = '';
      for (let i = 0; i < firstDayIdx; i++) {
        html += '<div style="padding:7px 0;"></div>';
      }
      
      for (let d = 1; d <= daysInMonth; d++) {
        const dStr = window.calViewYear + '-' + pad2(window.calViewMonth + 1) + '-' + pad2(d);
        const isToday = (dStr === todayDateStr);
        const isSelected = (dStr === window.dashboardActiveDate);
        
        let style = 'padding:7px 2px; font-size:11px; font-weight:700; border-radius:8px; cursor:pointer; transition:all 0.18s ease; user-select:none;';
        if (isSelected) {
          style += ' background:#dc2626 !important; color:#ffffff !important; border:1.5px solid #b91c1c !important; transform:scale(1.08); box-shadow:0 3px 10px rgba(220,38,38,0.4);';
        } else if (isToday) {
          style += ' background:#fef08a !important; color:#854d0e !important; border:1.5px solid #eab308 !important; box-shadow:0 0 8px rgba(234,179,8,0.35);';
        } else {
          style += ' background:#f1f5fd; color:#00174f; border:1px solid #dbe4f0;';
        }
        
        html += '<div style="' + style + '" onclick="onCalDateClick(\'' + dStr + '\')" title="' + dStr + '">' + d + '</div>';
      }
      grid.innerHTML = html;
      
      const banner = $('calFilterBanner');
      if (banner) {
        if (window.dashboardActiveDate) {
          banner.style.display = 'flex';
          if ($('calSelectedDateTxt')) $('calSelectedDateTxt').textContent = window.dashboardActiveDate;
        } else {
          banner.style.display = 'none';
        }
      }
    }
    
    function renderDashboard() {
      const today = wibDateOnly();
      const targetDate = window.dashboardActiveDate || today;
      const todayTrx = S.trx.filter(t => !isTopupTrx(t) && (t.created_at || '').startsWith(targetDate));
      const totalSaldo = S.users.reduce((a, u) => a + (parseInt(u.saldo) || 0), 0);
      const saldoTersebar = S.users.filter(u => u.role !== 'admin').reduce((a, u) => a + (parseInt(u.saldo) || 0), 0);
      const ok = todayTrx.filter(t => t.status === 'BERHASIL').length;
      const okRate = todayTrx.length ? Math.round(ok / todayTrx.length * 100) : 0;
      const stuck = S.trx.filter(isStuck).length;
      const pendingVerify = S.users.filter(u => u.role !== 'admin' && !(u.verified === true || u.verified === '1' || u.verified === 1)).length;
      const pendingPreorder = (window.rawAdminPoList || []).filter(x => String(x.status).toUpperCase() === 'PENDING').length;
      const pendingPreorderSaldo = (window.rawAdminPoList || []).filter(x => String(x.status).toUpperCase() === 'PENDING').reduce((a, b) => a + (parseInt(b.harga) || 0), 0);
    
    
      if ($('kpiTotalUsers')) $('kpiTotalUsers').textContent = S.users.length;
      if ($('kpiPendingVerify')) $('kpiPendingVerify').textContent = pendingVerify;
      if ($('kpiTotalSaldo')) $('kpiTotalSaldo').textContent = fmtRp(totalSaldo);
      if ($('kpiSaldoTersebar')) $('kpiSaldoTersebar').textContent = fmtRp(saldoTersebar);
      const trxPendingAmt = S.trx.filter(t => !isTopupTrx(t) && (String(t.status || '').toUpperCase() === 'PENDING' || String(t.status || '').toUpperCase() === 'PROSES')).reduce((a, t) => a + (parseInt(t.harga) || 0), 0);
      if ($('kpiSaldoTersebarPending')) $('kpiSaldoTersebarPending').textContent = fmtRp(saldoTersebar + trxPendingAmt);
    
      if ($('kpiTrxToday')) $('kpiTrxToday').textContent = todayTrx.length + ' TRX' + (window.dashboardActiveDate ? ' (' + window.dashboardActiveDate.slice(5) + ')' : '');
      if ($('kpiSuccessRate')) $('kpiSuccessRate').textContent = okRate + '%';
      if ($('kpiPreorderPending')) $('kpiPreorderPending').textContent = pendingPreorder;
      if ($('kpiPreorderSaldo')) $('kpiPreorderSaldo').textContent = fmtRp(pendingPreorderSaldo);
    
    
      // Banner nyangkut & maintenance
      $('stuckBanner').style.display = stuck > 0 ? 'flex' : 'none';
      $('stuckBannerCount').textContent = stuck;
      $('maintBanner').style.display = S.prefs.maintenance ? 'flex' : 'none';
    
      renderCalendar();
    
      // Top user
      const byUser = {};
      S.trx.forEach(t => { if (t.status === 'BERHASIL' && !isTopupTrx(t)) byUser[t.username] = (byUser[t.username] || 0) + (parseInt(t.harga) || 0); });
      const topUsers = Object.entries(byUser).sort((a, b) => b[1] - a[1]).slice(0, 5);
      $('topUsersList').innerHTML = topUsers.length ? topUsers.map((u, i) => {
        const color = ['var(--accent)', 'var(--primary)', 'var(--purple)', 'var(--cyan)', 'var(--warning)'][i];
        return '<div class="list-row"><b style="color:' + color + ';">#' + (i + 1) + ' ' + esc(u[0]) + '</b><b>' + fmtRp(u[1]) + '</b></div>';
      }).join('') : '<div class="empty"><i class="fas fa-users"></i>Belum ada transaksi berhasil</div>';
    
      // Top produk
      const byProd = {};
      S.trx.forEach(t => { if (t.status === 'BERHASIL' && !isTopupTrx(t)) byProd[t.kode_produk] = (byProd[t.kode_produk] || 0) + 1; });
      const topProds = Object.entries(byProd).sort((a, b) => b[1] - a[1]).slice(0, 5);
      $('topProductsList').innerHTML = topProds.length ? topProds.map((p, i) => {
        const color = ['var(--accent)', 'var(--primary)', 'var(--purple)', 'var(--cyan)', 'var(--warning)'][i];
        return '<div class="list-row"><b style="color:' + color + ';">' + esc(p[0]) + '</b><b>' + p[1] + ' TRX</b></div>';
      }).join('') : '<div class="empty"><i class="fas fa-box-open"></i>Belum ada data</div>';
    
      // Live feed
      const feed = S.trx.slice(0, 12).map(t => {
        const ic = t.status === 'BERHASIL' ? 'fa-circle-check" style="color:var(--accent)' : t.status === 'GAGAL' ? 'fa-circle-xmark" style="color:var(--danger)' : 'fa-hourglass-half" style="color:var(--warning)';
        return '<div class="feed-item"><i class="fas ' + ic + ';"></i><div style="flex:1;"><b>' + esc(t.username) + '</b> — ' + esc(t.kode_produk) + ' → <span class="mono">' + esc(t.target) + '</span>' + copyBtn(t.target, 'Tujuan') + '<br><small class="text-sub">' + esc(t.status) + ' • ' + fmtRp(t.harga) + ' • <span class="mono">' + esc(t.refid_h2h) + '</span>' + copyBtn(t.refid_h2h, 'RefID') + '</small></div><span class="feed-time">' + esc((t.created_at || '').slice(5, 16)) + '</span></div>';
      }).join('');
      $('liveFeed').innerHTML = feed || '<div class="empty"><i class="fas fa-satellite-dish"></i>Belum ada aktivitas</div>';
    
      updateTabBadges();
    }
    
    function updateTabBadges() {
      const stuck = S.trx.filter(isStuck).length;
      const anom = scanAnomalies().length;
      const pend = S.topups.filter(t => t.status === 'PENDING' && !isTopupStale(t)).length;
      const setB = (id, n) => { const el = $(id); if (!el) return; el.textContent = n; el.style.display = n > 0 ? 'inline-block' : 'none'; };
      setB('badgeTrx', stuck);
      setB('badgeDebug', stuck + anom);
      setB('badgeTopup', pend);
      const unverifiedCount = S.users.filter(u => u.role !== 'admin' && !(u.verified === true || u.verified === '1' || u.verified === 1)).length;
      setB('badgeVerify', unverifiedCount);
      const poPendingCount = (window.rawAdminPoList || []).filter(x => String(x.status).toUpperCase() === 'PENDING').length;
      setB('badgePreorder', poPendingCount);
      const emgPendingCount = (window.rawAdminEmergencyList || []).filter(x => String(x.status).toUpperCase() === 'PENDING').length;
      setB('badgeEmergency', emgPendingCount);
      setB('badgeNotifikasi', unverifiedCount + pend + poPendingCount + emgPendingCount);
    }
    function updateDebugBadges() {
    
      if (!$('dbgStuckCount')) return;
      $('dbgStuckCount').textContent = S.trx.filter(isStuck).length;
      $('dbgAnomalyCount').textContent = scanAnomalies().length;
      $('dbgErrorCount').textContent = S.logs.filter(l => l.lv === 'ERROR').length;
      const err = S.logs.filter(l => l.lv === 'ERROR').length;
      const stuck = S.trx.filter(isStuck).length;
      const anom = scanAnomalies().length;
      let score = 100 - Math.min(60, err * 5) - Math.min(20, stuck * 4) - Math.min(20, anom * 3);
      $('dbgHealthScore').textContent = score + '/100';
      $('dbgHealthScore').style.color = score > 80 ? '#34d399' : score > 50 ? '#fbbf24' : '#f87171';
      if ($('dbgStuckMinInfo')) $('dbgStuckMinInfo').textContent = (S.prefs.stuckMinutes && S.prefs.stuckMinutes > 0) ? S.prefs.stuckMinutes : 'Nonaktif';
    }
    
    // ================== MANAJEMEN USER ==================
    function filteredUsers() {
      const q = ($('userSearch').value || '').toLowerCase().trim();
      const role = $('userRoleFilter').value, st = $('userStatusFilter').value, sort = $('userSortBy').value;
      let list = S.users.filter(u => {
        const hay = [u.username, u.email, u.nomorwa, u.api_key, u.id].map(x => String(x || '').toLowerCase()).join(' ');
        return (!q || hay.includes(q)) && (!role || u.role === role) &&
          (!st || (st === 'blocked' ? (u.is_blocked || u.status === 'blocked' || u.status === 'suspended') : !(u.is_blocked || u.status === 'blocked' || u.status === 'suspended')));
      });
      const m = f => f === undefined ? 0 : f;
        const getUserTier = u => (u.is_blocked || u.status === 'blocked' || u.status === 'suspended') ? 3 : (u.role !== 'admin' && !(u.verified === true || u.verified === '1' || u.verified === 1) ? 2 : 1);
      const getTopupOk = u => S.topups.filter(t => t.username === u.username && t.status === 'BERHASIL').reduce((a, t) => a + (parseInt(t.unique_amount) || 0), 0);
      switch (sort) {
    case 'topup_desc': list.sort((a, b) => getTopupOk(b) - getTopupOk(a)); break;
    case 'username_desc': list.sort((a, b) => { const td = getUserTier(a) - getUserTier(b); return td !== 0 ? td : String(b.username).localeCompare(a.username); }); break;
    case 'saldo_desc': list.sort((a, b) => (parseInt(b.saldo) || 0) - (parseInt(a.saldo) || 0)); break;
    case 'saldo_asc': list.sort((a, b) => (parseInt(a.saldo) || 0) - (parseInt(b.saldo) || 0)); break;
    case 'trx_desc': list.sort((a, b) => trxCountByUser(b.id) - trxCountByUser(a.id)); break;
    case 'recent': list.sort((a, b) => String(b.created_at || '').localeCompare(a.created_at || '')); break;
    default: list.sort((a, b) => getTopupOk(b) - getTopupOk(a));
      }
      return list;
    }
    
    
    function renderUsersTable() {
      if (!$('usersTableBody')) return;
      const list = filteredUsers();
      const total = list.length;
    
      let tMasuk = 0, tKeluar = 0, cBeli = 0, cRefund = 0, cTopup = 0, cAdj = 0;
      list.forEach(e => {
    const diff = parseInt(e.saldo_akhir || 0) - parseInt(e.saldo_awal || 0);
    if (diff > 0) tMasuk += diff;
    else if (diff < 0) tKeluar += Math.abs(diff);
    const jns = String(e.jenis || '').toUpperCase();
    if (jns === 'PEMBELIAN') cBeli++;
    else if (jns === 'REFUND') cRefund++;
    else if (jns === 'TOPUP') cTopup++;
    else if (jns === 'PENYESUAIAN') cAdj++;
      });
    
      if ($('auditTotalMasuk')) $('auditTotalMasuk').textContent = fmtRp(tMasuk);
      if ($('auditTotalKeluar')) $('auditTotalKeluar').textContent = fmtRp(tKeluar);
      if ($('auditTotalEntri')) $('auditTotalEntri').textContent = total;
      if ($('auditStatPembelian')) $('auditStatPembelian').textContent = cBeli;
      if ($('auditStatRefund')) $('auditStatRefund').textContent = cRefund;
      if ($('auditStatTopup')) $('auditStatTopup').textContent = cTopup;
      if ($('auditStatAdjust')) $('auditStatAdjust').textContent = cAdj;
    
      const page = list;
    
      if (!page.length) {
    $('usersTableBody').innerHTML = '<tr><td colspan="10" class="empty"><i class="fas fa-user-slash"></i>Tidak ada user yang cocok dengan filter</td></tr>';
    if (document.querySelector('#tabUsers thead')) document.querySelector('#tabUsers thead').style.display = '';
      } else {
    if (document.querySelector('#tabUsers thead')) document.querySelector('#tabUsers thead').style.display = 'none';
    const cards = page.map(u => {
      const blocked = u.is_blocked || u.status === 'blocked' || u.status === 'suspended';
      const hue = (String(u.username).charCodeAt(0) * 37) % 360;
      const nTrx = trxCountByUser(u.id);
      const isVer = !!(u.verified === true || u.verified === '1' || u.verified === 1);
      const isEmailVer = !!(u.email_verified === true || u.email_verified === '1' || u.email_verified === 1);
      const hasKey = !!(u.api_key && String(u.api_key).trim() !== '');
      const emailBadge = isEmailVer
        ? '<span class="badge badge-success" style="font-size:8px; padding:2px 6px;"><i class="fas fa-envelope-circle-check"></i> Email Sah</span>'
        : '<span class="badge badge-fail" style="font-size:8px; padding:2px 6px;"><i class="fas fa-envelope"></i> Email Belum</span>';
      const tokenBadge = isVer
        ? '<span class="badge badge-success" style="font-size:8px; padding:2px 6px;"><i class="fas fa-key"></i> Token Aktif</span>'
        : '<span class="badge badge-pending" style="font-size:8px; padding:2px 6px;"><i class="fas fa-clock"></i> Token Belum</span>';
      const isBotUnlocked = !!(u.telebot_unlocked === true || u.telebot_unlocked === '1' || u.telebot_unlocked === 1 || u.role === 'admin');
      const botBadge = isBotUnlocked
        ? '<span class="badge badge-purple" style="font-size:8px; padding:2px 6px;"><i class="fab fa-telegram"></i> Bot VIP</span>'
        : '<span class="badge badge-muted" style="font-size:8px; padding:2px 6px;"><i class="fab fa-telegram"></i> Bot Kunci</span>';
        const isDedicated = !!(u.api1_private_mode || (u.api1_private && u.api1_private.enabled));
        const dedicatedBadge = isDedicated ? '<span class="badge badge-cyan" style="font-size:8px; padding:2px 6px;"><i class="fas fa-server"></i> Dedicated</span>' : '';
    
      const r = String(u.role || 'reseller').toLowerCase();
      const roleBadgeHtml = r === 'admin' ? '<span class="badge badge-admin"><i class="fas fa-shield"></i> ADMIN</span>' : (r === 'seller' || r === 'vip' ? '<span class="badge badge-purple"><i class="fas fa-crown"></i> SELLER VIP</span>' : '<span class="badge badge-user"><i class="fas fa-user"></i> RESELLER</span>');
      const totalTopupOk = S.topups.filter(t => t.username === u.username && t.status === 'BERHASIL').reduce((a, t) => a + (parseInt(t.unique_amount) || 0), 0);
      const topupHtml = '<div style="font-size:9.5px; font-weight:800; color:#047857; margin-bottom:4px; display:flex; justify-content:space-between; align-items:center;"><span><i class="fas fa-arrow-down"></i> Total Topup IN:</span> <span class="mono">' + fmtRp(totalTopupOk) + '</span></div>';
    
      return '<div style="background: linear-gradient(145deg, #ffffff, #f7faff); border: 1.5px solid ' + (blocked ? '#fca5a5' : (!isVer && u.role !== 'admin' ? '#fde68a' : '#d2e0f5')) + '; border-radius: 16px; padding: 18px; box-shadow: 0 12px 30px -8px rgba(0, 45, 187, 0.12), 0 0 0 1px rgba(255, 255, 255, 0.8) inset, 0 6px 0 0 ' + (blocked ? '#f87171' : (!isVer && u.role !== 'admin' ? '#facc15' : '#b3ccf5')) + '; transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease; position: relative; display: flex; flex-direction: column; justify-content: space-between;">' +
        '<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">' +
          '<div style="display: flex; gap: 10px; align-items: center;">' +
            '<div class="avatar" style="width: 42px; height: 42px; border-radius: 12px; font-size: 16px; background: hsl(' + hue + ', 50%, 25%); color: hsl(' + hue + ', 80%, 75%); display: flex; align-items: center; justify-content: center; font-weight: 800;">' + esc(String(u.username || "?").charAt(0).toUpperCase()) + '</div>' +
            '<div>' +
              '<div style="display: flex; align-items: center; gap: 6px;"><b style="font-size: 13px; color: #00174f;">' + esc(u.username) + '</b> ' + roleBadgeHtml + '</div>' +
              '<small class="text-sub mono" style="font-size: 9.5px;">ID: ' + esc(u.id) + '</small>' +
            '</div>' +
          '</div>' +
          '<div style="display: flex; align-items: center; gap: 6px;">' +
            '<input type="checkbox" ' + (selectedUsers.has(u.id) ? "checked" : "") + ' onchange="toggleSelectUser(\'" + esc(u.id) + "\', this.checked)" style="width: 16px; height: 16px; cursor: pointer;">' +
            (u.block_404 ? '<span class="badge badge-fail" style="background:#7f1d1d !important; color:#ffffff !important; border-color:#991b1b !important;"><i class="fas fa-ban"></i> 404 LOCKED</span>' : (blocked ? '<span class="badge badge-fail">DIBLOKIR</span>' : '<span class="badge badge-success">AKTIF</span>')) +
    
          '</div>' +
        '</div>' +
    
        '<div style="display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; font-size: 11px;">' +
          '<div style="display: flex; justify-content: space-between; color: var(--text-sub);"><span><i class="fas fa-envelope text-blue"></i> Email:</span> <b style="color: #00174f;">' + esc(u.email || "-") + '</b></div>' +
          '<div style="display: flex; justify-content: space-between; color: var(--text-sub);"><span><i class="fab fa-whatsapp text-success"></i> WhatsApp:</span> <b class="mono" style="color: #00174f;">' + esc(u.nomorwa || "-") + '</b></div>' +
          '<div style="display: flex; justify-content: space-between; color: var(--text-sub);"><span><i class="fas fa-shield text-purple"></i> Akses API:</span> <b>' + (u.account_type === "all" || u.account_type === "super" ? "ALL SERVER (1,2,4)" : esc(u.account_type || "Akrab A1")) + '</b></div>' +
        '</div>' +
    
        '<div style="display: flex; gap: 4px; flex-wrap: wrap; margin-bottom: 12px;">' + emailBadge + ' ' + tokenBadge + ' ' + botBadge + (dedicatedBadge ? ' ' + dedicatedBadge : '') + '</div>' +
    
    
        '<div style="background: linear-gradient(135deg, #00174f 0%, #002dbb 100%); border: 1.5px solid #67e8f9; border-radius: 10px; padding: 10px 12px; font-size: 10.5px; line-height: 1.6; box-shadow: 0 6px 15px rgba(0,45,187,0.18); margin-bottom: 12px;">' +
          topupHtml +
          '<div style="color: #67e8f9; font-weight: 800; display: flex; justify-content: space-between; align-items: center;"><span><i class="fas fa-wallet"></i> Saldo A1 (Akrab):</span> <span class="mono">' + fmtRp(u.saldo_akrab !== undefined ? u.saldo_akrab : u.saldo) + '</span></div>' +
          '<div style="color: #38bdf8; font-weight: 800; display: flex; justify-content: space-between; align-items: center;"><span><i class="fas fa-cubes"></i> Saldo A2 (KaJe):</span> <span class="mono">' + fmtRp(u.saldo_api2 !== undefined ? u.saldo_api2 : 0) + '</span></div>' +
          '<div style="color: #a78bfa; font-weight: 800; display: flex; justify-content: space-between; align-items: center;"><span><i class="fas fa-store"></i> Saldo A3 (ICS):</span> <span class="mono">' + fmtRp(u.saldo_api3 !== undefined ? u.saldo_api3 : 0) + '</span></div>' +
          '<div style="color: #c4b5fd; font-weight: 800; display: flex; justify-content: space-between; align-items: center;"><span><i class="fas fa-bolt"></i> Saldo A4 (PPOB):</span> <span class="mono">' + fmtRp(u.saldo_ppob !== undefined ? u.saldo_ppob : 0) + '</span></div>' +
        '</div>' +
    
        '<div style="display: flex; justify-content: space-between; align-items: center; font-size: 10px; color: var(--text-sub); border-top: 1px dashed #d2e0f5; padding-top: 8px; margin-bottom: 10px;">' +
          '<span>Markup: <b>A1:' + m(u.markup_api1) + ' | A2:' + m(u.markup_api2) + ' | A3:' + m(u.markup_api3) + ' | A4:' + m(u.markup_api4) + '</b></span>' +
          '<span>Total TRX: <b class="text-blue">' + nTrx + '</b></span>' +
        '</div>' +
    
        '<div style="display: flex; gap: 6px; align-items: center; justify-content: space-between; position: relative;">' +
          '<div class="ktp-dropdown-wrap" style="position: relative; width: 100%;">' +
            '<button type="button" class="btn btn-primary btn-sm" onclick="toggleKtpMenu(\'' + esc(u.id) + '\', event)" style="width: 100%; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 6px;"><i class="fas fa-bars-staggered"></i> Menu Aksi User <i class="fas fa-chevron-down" style="font-size: 9px;"></i></button>' +
            '<div id="ktpMenu_' + esc(u.id) + '" class="ktp-action-dropdown" style="display: none; position: absolute; right: 0; bottom: 115%; background: #ffffff; border: 1.5px solid #bfdbfe; border-radius: 12px; box-shadow: 0 15px 35px rgba(0,45,187,0.25); z-index: 9999; min-width: 220px; padding: 8px;">' +
              '<div style="font-size: 9px; font-weight: 800; color: #5a6e8c; padding: 6px 10px; border-bottom: 1px solid #edf2f7; margin-bottom: 6px; letter-spacing: 0.5px;">PILIH TINDAKAN AKUN</div>' +
              '<div style="display: flex; flex-direction: column; gap: 4px;">' +
                '<button type="button" class="btn btn-outline btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700;" onclick="openUserDetail(\'' + esc(u.id) + '\')"><i class="fas fa-eye text-blue" style="width: 16px;"></i> Lihat Detail Akun</button>' +
                '<button type="button" class="btn btn-warning btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700;" onclick="openEditUserModal(\'' + esc(u.id) + '\')"><i class="fas fa-pen" style="width: 16px;"></i> Edit Data Akun</button>' +
                '<button type="button" class="btn btn-success btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700;" onclick="openSaldoModal(\'' + esc(u.id) + '\')"><i class="fas fa-money-bill-wave" style="width: 16px;"></i> Atur Saldo Akun</button>' +
                '<button type="button" class="btn btn-purple btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700;" onclick="openTeleadminForUser(\'' + esc(u.id) + '\')"><i class="fab fa-telegram" style="width: 16px;"></i> Kelola Bot Telegram</button>' +
                (blocked ? '<button type="button" class="btn btn-success btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700;" onclick="toggleBlockUser(\'' + esc(u.id) + '\', false)"><i class="fas fa-unlock" style="width: 16px;"></i> Buka Blokir Akun</button>' :
                           '<button type="button" class="btn btn-danger btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700;" onclick="toggleBlockUser(\'' + esc(u.id) + '\', true)"><i class="fas fa-ban" style="width: 16px;"></i> Blokir Akun</button>') +
                           (u.block_404 ? '<button type="button" class="btn btn-success btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700;" onclick="toggleBlock404User(\'' + esc(u.id) + '\', false)"><i class="fas fa-unlock-keyhole" style="width: 16px;"></i> Buka Blokir 404</button>' :
                                      '<button type="button" class="btn btn-danger btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700; background:#7f1d1d !important;" onclick="toggleBlock404User(\'' + esc(u.id) + '\', true)"><i class="fas fa-skull-crossbones" style="width: 16px;"></i> Blokir 404 (Permanen)</button>') +
    
                '<button type="button" class="btn btn-outline btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700;" onclick="copyText(\'' + esc(u.api_key) + '\', \'API key \' + esc(u.username))"><i class="fas fa-copy text-blue" style="width: 16px;"></i> Salin API Key</button>' +
                '<button type="button" class="btn btn-purple btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700;" onclick="adminRegenKey(\'' + esc(u.id) + '\')"><i class="fas fa-key" style="width: 16px;"></i> Terbitkan Ulang Key</button>' +
                '<button type="button" class="btn btn-danger btn-sm" style="justify-content: flex-start; text-align: left; width: 100%; padding: 6px 10px; font-weight: 700;" onclick="adminDeleteUser(\'' + esc(u.id) + '\', \'' + esc(u.username) + '\')"><i class="fas fa-trash" style="width: 16px;"></i> Hapus Permanen Akun</button>' +
              '</div>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</div>';
    }).join('');
    $('usersTableBody').innerHTML = '<tr><td colspan="10" style="padding:0; border:none; background:transparent;"><div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(320px, 1fr)); gap:16px; padding:10px 0;">' + cards + '</div></td></tr>';
      }
      if ($('usersPagination')) $('usersPagination').innerHTML = '';
      if ($('usersCountInfo')) $('usersCountInfo').textContent = 'Menampilkan semua ' + total + ' akun';
      updateBulkBar();
    }
    
    const m = v => (v === undefined || v === null) ? 0 : v;
    
    function renderPagination(elId, current, total, fn) {
      const el = $(elId); if (!el) return;
      el.innerHTML = '<span class="pg-info">Halaman ' + current + ' / ' + total + '</span>';
      const mk = (label, page, dis, icon) => {
    const b = document.createElement('button');
    b.className = 'btn btn-outline btn-sm'; b.disabled = !!dis;
    b.innerHTML = (icon ? '<i class="fas ' + icon + '"></i> ' : '') + label;
    b.onclick = () => fn(page); el.appendChild(b);
      };
      mk('', current - 1, current <= 1, 'fa-chevron-left');
      let from = Math.max(1, current - 2), to = Math.min(total, from + 4);
      if (to - from < 4) from = Math.max(1, to - 4);
      for (let i = from; i <= to; i++) {
    const b = document.createElement('button');
    b.className = 'btn btn-sm ' + (i === current ? '' : 'btn-outline');
    b.textContent = i; b.onclick = () => fn(i); el.appendChild(b);
      }
      mk('', current + 1, current >= total, 'fa-chevron-right');
    }
    
    function toggleSelectUser(id, on) { on ? selectedUsers.add(id) : selectedUsers.delete(id); updateBulkBar(); }
    function toggleCheckAllUsers(cb) {
      const list = filteredUsers();
      list.forEach(u => cb.checked ? selectedUsers.add(u.id) : selectedUsers.delete(u.id));
      renderUsersTable();
    }
    function clearUserSelection() { selectedUsers.clear(); renderUsersTable(); }
    function updateBulkBar() {
      const bar = $('userBulkBar'); if (!bar) return;
      bar.classList.toggle('show', selectedUsers.size > 0);
      $('userSelectedCount').textContent = selectedUsers.size;
      $('bulkMarkupCount') && ($('bulkMarkupCount').textContent = selectedUsers.size);
    }
    
    async function bulkUserAction(kind) {
      const ids = Array.from(selectedUsers);
      if (!ids.length) return;
      const labels = { block: 'BLOKIR', unblock: 'BUKA BLOKIR', delete: 'HAPUS PERMANEN' };
      const selfIncluded = ids.includes(S.currentUser.id);
      if (selfIncluded && kind !== 'unblock') return toast('error', 'Aksi Ditolak', 'Anda tidak bisa memproses akun Anda sendiri');
      askConfirm('Aksi Massal', 'Yakin ingin <b style="color:#fca5a5;">' + labels[kind] + '</b> ' + ids.length + ' user terpilih?', async () => {
    let okc = 0, failc = 0;
    for (const id of ids) {
      try {
        let res;
        if (kind === 'block') res = await apiCall('admin_block_user', { session_token: S.currentUser.session_token, target_id: id, is_blocked: true });
        else if (kind === 'unblock') res = await apiCall('admin_block_user', { session_token: S.currentUser.session_token, target_id: id, is_blocked: false });
        else res = await apiCall('admin_delete_user', { session_token: S.currentUser.session_token, target_id: id });
        res.status ? okc++ : failc++;
      } catch (e) {
        failc++; logMsg('ERROR', 'BULK', kind + ' ' + id + ' gagal: ' + e.message);
      }
    }
    audit('BULK_' + kind.toUpperCase(), okc + ' berhasil, ' + failc + ' gagal (' + ids.length + ' user)');
    toast(failc ? 'warn' : 'success', 'Aksi Massal Selesai', okc + ' berhasil, ' + failc + ' gagal');
    selectedUsers.clear();
    refreshAllData(false);
      }, labels[kind]);
    }
    
    function openAddUserModal() {
      ['addUsername','addEmail','addWA','addPassword','addIpWhitelist'].forEach(i => { if ($(i)) $(i).value = ''; });
      ['addSaldoAkrab','addSaldoApi2','addSaldoApi3','addSaldoPpob','addMarkupApi1','addMarkupApi2','addMarkupApi3','addMarkupApi4'].forEach(i => { if ($(i)) $(i).value = 0; });
      $('addRole').value = 'reseller';
      if (typeof onAddUserRoleChange === 'function') onAddUserRoleChange('reseller');
      if ($('addAccountType')) $('addAccountType').value = 'agen_akrab';
      $('modalAddUser').classList.add('show');
    }
    
    async function submitAddUser() {
      const p = {
    session_token: S.currentUser.session_token,
    username: $('addUsername').value.trim(),
    email: $('addEmail').value.trim(),
    nomorwa: $('addWA').value.trim(),
    role: $('addRole').value,
    account_type: $('addAccountType') ? $('addAccountType').value : 'agen_akrab',
    saldo_akrab: parseInt($('addSaldoAkrab').value || 0),
    saldo_api2: parseInt($('addSaldoApi2').value || 0),
    saldo_api3: parseInt($('addSaldoApi3') ? $('addSaldoApi3').value : 0),
    
    saldo_ppob: parseInt($('addSaldoPpob').value || 0),
    markup_api1: parseInt($('addMarkupApi1').value || 0),
    markup_api2: parseInt($('addMarkupApi2').value || 0),
    markup_api3: parseInt($('addMarkupApi3') ? $('addMarkupApi3').value : 0),
    
    markup_api4: parseInt($('addMarkupApi4').value || 0),
    ip_whitelist: ($('addIpWhitelist') ? $('addIpWhitelist').value.trim() : ''),
    password: $('addPassword').value
      };
      if (!p.username || !p.nomorwa || !p.password) return toast('warn', 'Data Kurang', 'Username, nomor WA, dan password wajib diisi');
      if (p.password.length < 6) return toast('warn', 'Password Lemah', 'Password minimal 6 karakter');
      try {
    const data = await apiCall('admin_add_user', p);
    toast(data.status ? 'success' : 'error', data.status ? 'User Ditambahkan' : 'Gagal', data.message);
    if (data.status) { closeModal('modalAddUser'); audit('TAMBAH_USER', p.username + ' (role ' + p.role + ', saldo ' + p.saldo + (p.ip_whitelist ? ', IP: ' + p.ip_whitelist : '') + ')'); refreshAllData(false); }
      } catch (e) { toast('error', 'Kesalahan', e.message);
      }
    }
    
    function openEditUserModal(userId) {
      const u = S.users.find(x => x.id === userId); if (!u) return;
      $('editUserId').value = u.id;
      $('editUsername').value = u.username;
      $('editEmail').value = u.email || '';
      $('editWA').value = u.nomorwa || '';
      $('editRole').value = u.role || 'reseller';
      if ($('editAccountType')) $('editAccountType').value = u.account_type || 'agen_akrab';
      $('editSaldoAkrab').value = u.saldo_akrab !== undefined ? u.saldo_akrab : (u.saldo || 0);
      if ($('editSaldoApi2')) $('editSaldoApi2').value = u.saldo_api2 !== undefined ? u.saldo_api2 : 0;
      if ($('editSaldoApi3')) $('editSaldoApi3').value = u.saldo_api3 !== undefined ? u.saldo_api3 : 0;
    
      $('editSaldoPpob').value = u.saldo_ppob !== undefined ? u.saldo_ppob : 0;
      $('editMarkupApi1').value = u.markup_api1 !== undefined ? u.markup_api1 : 0;
      if ($('editMarkupApi2')) $('editMarkupApi2').value = u.markup_api2 !== undefined ? u.markup_api2 : 0;
      if ($('editMarkupApi3')) $('editMarkupApi3').value = u.markup_api3 !== undefined ? u.markup_api3 : 0;
    
      $('editMarkupApi4').value = u.markup_api4 !== undefined ? u.markup_api4 : 0;
      const isVer = !!(u.verified === true || u.verified === '1' || u.verified === 1);
      const isEmailVer = !!(u.email_verified === true || u.email_verified === '1' || u.email_verified === 1);
      if ($('editVerified')) $('editVerified').value = isVer ? '1' : '0';
      if ($('editEmailVerified')) $('editEmailVerified').value = isEmailVer ? '1' : '0';
      const isBotUnlocked = !!(u.telebot_unlocked === true || u.telebot_unlocked === '1' || u.telebot_unlocked === 1 || u.role === 'admin');
      if ($('editTelebotUnlocked')) $('editTelebotUnlocked').value = isBotUnlocked ? '1' : '0';
      if ($('editIpWhitelist')) $('editIpWhitelist').value = u.ip_whitelist || '';
      $('editPassword').value = '';
      const priv = u.api1_private || {};
      const isPrivMode = !!(u.api1_private_mode || priv.enabled);
      if ($('editApi1PrivateMode')) $('editApi1PrivateMode').checked = isPrivMode;
      if ($('editApi1KodeReseller')) $('editApi1KodeReseller').value = priv.kodereseller || '';
      if ($('editApi1Pin')) $('editApi1Pin').value = priv.pin || '';
      if ($('editApi1Password')) $('editApi1Password').value = priv.password || '';
      if ($('editApi1ApiKeyOld')) $('editApi1ApiKeyOld').value = priv.apiKeyOld || priv.apiKeyStatus || '';
      toggleEditDedicatedFields(isPrivMode);
      if ($('editKhfyTestStatus')) { $('editKhfyTestStatus').style.display = 'none'; $('editKhfyTestStatus').innerHTML = ''; }
    
      $('modalEditUser').classList.add('show');
    }
    
    async function submitEditUser() {
      const isVer = $('editVerified') ? ($('editVerified').value === '1') : true;
      const isEmailVer = $('editEmailVerified') ? ($('editEmailVerified').value === '1') : true;
      const p = {
    session_token: S.currentUser.session_token,
    target_id: $('editUserId').value,
    username: $('editUsername').value.trim(),
    email: $('editEmail').value.trim(),
    nomorwa: $('editWA').value.trim(),
    role: $('editRole').value,
    account_type: $('editAccountType') ? $('editAccountType').value : 'agen_akrab',
    saldo_akrab: parseInt($('editSaldoAkrab').value || 0),
    saldo_api2: parseInt($('editSaldoApi2').value || 0),
    saldo_api3: parseInt($('editSaldoApi3') ? $('editSaldoApi3').value : 0),
    
    saldo_ppob: parseInt($('editSaldoPpob').value || 0),
    markup_api1: parseInt($('editMarkupApi1').value || 0),
    markup_api2: parseInt($('editMarkupApi2').value || 0),
    markup_api3: parseInt($('editMarkupApi3') ? $('editMarkupApi3').value : 0),
    
    markup_api4: parseInt($('editMarkupApi4').value || 0),
    ip_whitelist: ($('editIpWhitelist') ? $('editIpWhitelist').value.trim() : ''),
    password: $('editPassword').value,
    verified: isVer,
    email_verified: isEmailVer,
    telebot_unlocked: $('editTelebotUnlocked') ? ($('editTelebotUnlocked').value === '1') : false
      };
      try {
    Object.assign(p, {
      api1_private_mode: $('editApi1PrivateMode') ? $('editApi1PrivateMode').checked : false,
      api1_kodereseller: ($('editApi1KodeReseller') ? $('editApi1KodeReseller').value.trim() : ''),
      api1_pin: ($('editApi1Pin') ? $('editApi1Pin').value.trim() : ''),
      api1_password: ($('editApi1Password') ? $('editApi1Password').value.trim() : ''),
      api1_apikeyold: ($('editApi1ApiKeyOld') ? $('editApi1ApiKeyOld').value.trim() : ''),
      api1_apikeystatus: ($('editApi1ApiKeyOld') ? $('editApi1ApiKeyOld').value.trim() : '')
    });
    
    const data = await apiCall('admin_edit_user', p);
    fetch(window.location.pathname.includes('paneladmin') ? '../resetpass.php' : 'resetpass.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'admin_toggle_verify', target_id: p.target_id, uid: p.target_id, username: p.username, email: p.email, nomorwa: p.nomorwa, verified: isVer })
    }).catch(() => {});
    toast(data.status ? 'success' : 'error', data.status ? 'Perubahan Disimpan' : 'Gagal', data.message);
    if (data.status) { closeModal('modalEditUser'); audit('EDIT_USER', p.username + ' → ' + JSON.stringify({role: p.role, saldo: p.saldo, ip_whitelist: p.ip_whitelist, verified: isVer, markup: [p.markup_api1, p.markup_api2, p.markup_api3, p.markup_api4]})); refreshAllData(false).then(() => { if ($('khfyDlTableBody')) renderKhfyDownlineTable(); }); }
      } catch (e) { toast('error', 'Kesalahan', e.message); }
    }
    
    async function toggleBlock404User(userId, blockState) {
      const u = S.users.find(x => x.id === userId);
      if (userId === S.currentUser.id) return toast('error', 'Aksi Ditolak', 'Tidak bisa memblokir 404 akun sendiri');
      const title = blockState ? 'Blokir 404 Permanen' : 'Buka Blokir 404';
      const msg = blockState
        ? 'Aktifkan <b>Blokir 404 Permanen</b> untuk <b>' + esc(u ? u.username : userId) + '</b>?<br><small class="text-sub">User &amp; IP terakhirnya akan terkunci halaman 404 Not Found di Index PPOB, Index H2H, dan Landing Page.</small>'
        : 'Cabut <b>Blokir 404</b> untuk <b>' + esc(u ? u.username : userId) + '</b>?<br><small class="text-sub">Setelah dibuka, informasikan user agar <b>menghapus cache / data situs browser</b> supaya web kembali terbuka.</small>';
      askConfirm(title, msg, async () => {
        try {
          const data = await apiCall('admin_block_404_user', { session_token: S.currentUser.session_token, target_id: userId, block_404: blockState });
          toast(data.status ? 'success' : 'error', data.status ? (blockState ? 'Blokir 404 Aktif' : 'Blokir 404 Dibuka') : 'Gagal', data.message);
          if (data.status) {
            audit(blockState ? 'BLOKIR_404_USER' : 'UNBLOK_404_USER', (u ? u.username : userId));
            refreshAllData(false);
          }
        } catch (e) { toast('error', 'Kesalahan', e.message); }
      }, blockState ? 'Ya, Blokir 404' : 'Ya, Buka Blokir');
    }
    
    
    async function toggleBlockUser(userId, blockState) {
      const u = S.users.find(x => x.id === userId);
      if (userId === S.currentUser.id) return toast('error', 'Aksi Ditolak', 'Tidak bisa memblokir akun sendiri');
      askConfirm(blockState ? 'Blokir User' : 'Buka Blokir', blockState ? 'User <b>' + esc(u ? u.username : userId) + '</b> tidak akan bisa login/bertransaksi.' : 'User <b>' + esc(u ? u.username : userId) + '</b> akan aktif kembali.', async () => {
    try {
      const data = await apiCall('admin_block_user', { session_token: S.currentUser.session_token, target_id: userId, is_blocked: blockState });
      toast(data.status ? 'success' : 'error', data.status ? (blockState ? 'User Diblokir' : 'Blokir Dibuka') : 'Gagal', data.message);
      if (data.status) { audit(blockState ? 'BLOKIR_USER' : 'UNBLOK_USER', (u ? u.username : userId)); refreshAllData(false); }
    } catch (e) { toast('error', 'Kesalahan', e.message); }
      });
    }
    
    async function adminDeleteUser(userId, username) {
      if (userId === S.currentUser.id) return toast('error', 'Aksi Ditolak', 'Tidak bisa menghapus akun sendiri');
      askConfirm('Hapus User', 'User <b style="color:#fca5a5;">' + esc(username) + '</b> beserta seluruh riwayatnya akan dihapus permanen. Tindakan ini tidak bisa dibatalkan!', async () => {
    try {
      const data = await apiCall('admin_delete_user', { session_token: S.currentUser.session_token, target_id: userId });
      toast(data.status ? 'success' : 'error', data.status ? 'User Dihapus' : 'Gagal', data.message);
      if (data.status) { audit('HAPUS_USER', username); selectedUsers.delete(userId); refreshAllData(false); }
    } catch (e) { toast('error', 'Kesalahan', e.message); }
      }, 'Hapus Permanen');
    }
    
    function adminRegenKey(userId) {
      const u = S.users.find(x => x.id === userId);
      if (!u) return;
      $('mngKeyUserId').value = u.id;
      $('mngKeyUsername').textContent = u.username;
      const hasKey = !!(u.api_key && String(u.api_key).trim() !== '');
      $('mngKeyCurrentVal').textContent = hasKey ? u.api_key : '(Belum ada API Key)';
      const btnDel = $('btnDeleteApiKey');
      if (btnDel) btnDel.style.display = hasKey ? 'inline-flex' : 'none';
      $('modalManageApiKey').classList.add('show');
    }
    
    async function submitManageApiKeyAction(act) {
      const uid = $('mngKeyUserId').value;
      const u = S.users.find(x => x.id === uid);
      if (!u) return;
      closeModal('modalManageApiKey');
      if (act === 'regen') {
    askConfirm('Generate API Key', 'Terbitkan / perbarui API Key untuk <b>' + esc(u.username) + '</b>?<br><small class="text-sub">API Key lama akan langsung hangus jika sudah ada sebelumnya.</small>', async () => {
      try {
        const data = await apiCall('admin_regen_user_key', { session_token: S.currentUser.session_token, target_id: uid });
        toast(data.status ? 'success' : 'error', data.status ? 'API Key Diterbitkan' : 'Gagal', data.message);
        if (data.status) {
          audit('REGEN_API_KEY', u.username);
          await refreshAllData(false);
          const newKey = data.new_api_key || (data.data && data.data.api_key) || null;
          if (newKey) showJson('API Key Baru — ' + u.username, { username: u.username, api_key_baru: newKey, status: 'Aktif & Terverifikasi' });
        }
      } catch(e) { toast('error', 'Kesalahan', e.message); }
    }, 'Ya, Generate Key');
      } else if (act === 'delete') {
    askConfirm('Hapus API Key', 'Hapus / cabut API Key milik <b>' + esc(u.username) + '</b> secara permanen?<br><small class="text-sub">User tidak akan bisa melakukan transaksi API sampai API Key baru diterbitkan.</small>', async () => {
      try {
        const res = await apiCall('admin_revoke_user_key', { session_token: S.currentUser.session_token, target_id: uid, uid: uid });
        toast(res.status ? 'success' : 'error', 'API Key Dihapus', res.message || 'API Key berhasil dicabut');
        if (res.status) {
          audit('REVOKE_API_KEY', u.username);
          await refreshAllData(false);
        }
      } catch(e) { toast('error', 'Kesalahan', e.message); }
    }, 'Hapus Key');
      }
    }
    
    function openSaldoModal(userId) {
      const u = S.users.find(x => x.id === userId); if (!u) return;
      $('saldoTargetId').value = u.id; $('saldoTargetName').textContent = u.username;
      const acc = u.account_type || 'agen_akrab';
      const sAkrab = u.saldo_akrab !== undefined ? u.saldo_akrab : (u.saldo || 0);
      const sApi2  = u.saldo_api2 !== undefined ? u.saldo_api2 : 0;
      const sApi3  = u.saldo_api3 !== undefined ? u.saldo_api3 : 0;
    
      const sPpob  = u.saldo_ppob !== undefined ? u.saldo_ppob : 0;
      $('saldoTargetCurrent').innerHTML = (acc === 'all' || acc === 'super' || acc === 'akrab_api2_ppob') ? fmtRp(u.saldo) + ' <small class="text-success">(Shared)</small>' : ('A1: ' + fmtRp(sAkrab) + ' | A2: ' + fmtRp(sApi2) + ' | A3: ' + fmtRp(sApi3) + ' | A4: ' + fmtRp(sPpob));
      if ($('saldoWalletTarget')) {
    $('saldoWalletTarget').value = (acc === 'api2' || acc === 'kaje') ? 'api2' : ((acc === 'ppob' || acc === 'api4') ? 'ppob' : 'akrab');
      }
      $('saldoType').value = 'add'; $('saldoAmount').value = ''; $('saldoNote').value = '';
      $('modalSaldo').classList.add('show');
    }
    
    async function submitSaldoAdjust() {
      const u = S.users.find(x => x.id === $('saldoTargetId').value); if (!u) return;
      const amt = parseInt($('saldoAmount').value || 0), type = $('saldoType').value, note = $('saldoNote').value.trim();
      const targetWallet = $('saldoWalletTarget') ? $('saldoWalletTarget').value : 'akrab';
      if (!amt || amt <= 0) return toast('warn', 'Nominal Tidak Valid', 'Isi nominal penyesuaian');
      if (!note) return toast('warn', 'Catatan Wajib', 'Isi alasan penyesuaian untuk jejak audit');
    
      let curWalletSaldo = (targetWallet === 'api2') ? parseInt(u.saldo_api2 || 0) : ((targetWallet === 'api3') ? parseInt(u.saldo_api3 || 0) : ((targetWallet === 'ppob') ? parseInt(u.saldo_ppob || 0) : parseInt(u.saldo_akrab !== undefined ? u.saldo_akrab : (u.saldo || 0))));
      let newSaldo = curWalletSaldo;
      if (type === 'add') newSaldo += amt;
      else if (type === 'sub') { if (amt > newSaldo) return toast('warn', 'Saldo Kurang', 'Saldo dompet tidak mencukupi untuk dikurangi'); newSaldo -= amt; }
      else newSaldo = amt;
    
      const wLabel = (targetWallet === 'api2') ? 'API 2 (KaJe)' : ((targetWallet === 'api3') ? 'API 3 (ICS Store)' : ((targetWallet === 'ppob') ? 'PPOB (API 4)' : 'XL Akrab (API 1)'));
      askConfirm('Terapkan Penyesuaian', 'Saldo <b>' + esc(u.username) + '</b> [' + wLabel + ']: ' + fmtRp(curWalletSaldo) + ' → <b style="color:#34d399;">' + fmtRp(newSaldo) + '</b><br><small class="text-sub">Alasan: ' + esc(note) + '</small>', async () => {
    try {
      const payload = {
        session_token: S.currentUser.session_token,
        target_id: u.id,
        username: u.username,
        email: u.email,
        nomorwa: u.nomorwa,
        role: u.role,
        saldo_note: note
      };
      if (targetWallet === 'api2') payload.saldo_api2 = newSaldo;
      else if (targetWallet === 'api3') payload.saldo_api3 = newSaldo;
      else if (targetWallet === 'ppob') payload.saldo_ppob = newSaldo;
      else { payload.saldo_akrab = newSaldo; payload.saldo = newSaldo; }
    
      const data = await apiCall('admin_edit_user', payload);
      toast(data.status ? 'success' : 'error', data.status ? 'Saldo Disesuaikan' : 'Gagal', data.message);
      if (data.status) { audit('ADJUST_SALDO', u.username + ' [' + wLabel + ']: ' + fmtRp(curWalletSaldo) + ' → ' + fmtRp(newSaldo) + ' (' + note + ')'); closeModal('modalSaldo'); refreshAllData(false); }
    } catch (e) { toast('error', 'Kesalahan', e.message); }
      });
    }
    
    function openBulkMarkupModal() {
      if (!selectedUsers.size) return toast('warn', 'Belum Ada Pilihan', 'Pilih user dulu lewat checkbox');
      ['bulkMarkupApi1','bulkMarkupApi2','bulkMarkupApi3','bulkMarkupApi4'].forEach(i => $(i).value = -1);
      $('bulkMarkupCount').textContent = selectedUsers.size;
      $('modalBulkMarkup').classList.add('show');
    }
    async function submitBulkMarkup() {
      const vals = [parseInt($('bulkMarkupApi1').value), parseInt($('bulkMarkupApi2').value), parseInt($('bulkMarkupApi3').value), parseInt($('bulkMarkupApi4').value)];
      if (vals.every(v => v < 0)) return toast('warn', 'Tidak Ada Perubahan', 'Semua nilai -1 (tidak diubah)');
      const ids = Array.from(selectedUsers);
      askConfirm('Set Markup Massal', 'Terapkan markup A1:' + vals[0] + ' A2:' + vals[1] + ' A3:' + vals[2] + ' A4:' + vals[3] + ' ke ' + ids.length + ' user? (-1 = tidak diubah)', async () => {
    let okc = 0, failc = 0;
    for (const id of ids) {
      const u = S.users.find(x => x.id === id); if (!u) { failc++; continue; }
      try {
        const data = await apiCall('admin_edit_user', { session_token: S.currentUser.session_token, target_id: id, username: u.username, email: u.email, nomorwa: u.nomorwa, role: u.role, saldo: u.saldo, markup_api1: vals[0] >= 0 ? vals[0] : u.markup_api1, markup_api2: vals[1] >= 0 ? vals[1] : u.markup_api2, markup_api3: vals[2] >= 0 ? vals[2] : u.markup_api3, markup_api4: vals[3] >= 0 ? vals[3] : u.markup_api4 });
        data.status ? okc++ : failc++;
      } catch (e) { failc++; }
    }
    audit('BULK_MARKUP', 'A1:' + vals[0] + ' A2:' + vals[1] + ' A3:' + vals[2] + ' A4:' + vals[3] + ' → ' + okc + ' user');
    toast(failc ? 'warn' : 'success', 'Markup Massal Selesai', okc + ' berhasil, ' + failc + ' gagal');
    closeModal('modalBulkMarkup'); selectedUsers.clear(); refreshAllData(false);
      });
    }
    
    function openUserDetail(userId) {
      const u = S.users.find(x => x.id === userId); if (!u) return;
      const trx = S.trx.filter(t => String(t.user_id) === String(userId) || String(t.username).toLowerCase() === String(u.username).toLowerCase());
      const okT = trx.filter(t => String(t.status || '').toUpperCase() === 'BERHASIL'), failT = trx.filter(t => String(t.status || '').toUpperCase() === 'GAGAL'), pendT = trx.filter(t => { const st = String(t.status || '').toUpperCase(); return st === 'PENDING' || st === 'PROSES'; });
      const stuckT = trx.filter(isStuck);
      const topT = S.topups.filter(t => t.username === u.username);
      const totalSpent = okT.reduce((a, t) => a + (parseInt(t.harga) || 0), 0);
      const blocked = u.is_blocked || u.status === 'blocked' || u.status === 'suspended';
      const hue = (String(u.username).charCodeAt(0) * 37) % 360;
      $('udUsername').textContent = u.username;
      $('udBody').innerHTML =
    '<div style="display:flex; gap:14px; align-items:center; margin-bottom:16px; flex-wrap:wrap;">' +
      '<div class="avatar" style="width:52px; height:52px; font-size:22px; background:hsl(' + hue + ',50%,25%); color:hsl(' + hue + ',80%,75%);">' + esc(String(u.username).charAt(0).toUpperCase()) + '</div>' +
      '<div style="flex:1; min-width:200px;"><b style="font-size:15px;">' + esc(u.username) + '</b> <span class="badge ' + (u.role === 'admin' ? 'badge-admin' : 'badge-user') + '">' + esc(u.role) + '</span> ' + (blocked ? '<span class="badge badge-fail">DIBLOKIR</span>' : '<span class="badge badge-success">AKTIF</span>') + '<br><small class="text-sub">ID ' + esc(u.id) + ' • daftar ' + esc(u.created_at || '-') + '</small></div>' +
      '<div style="display:flex; gap:6px; flex-wrap:wrap;">' +
        '<button class="btn btn-warning btn-sm" onclick="closeModal(\'modalUserDetail\');openEditUserModal(\'' + esc(u.id) + '\')"><i class="fas fa-pen"></i> Edit</button>' +
        '<button class="btn btn-success btn-sm" onclick="closeModal(\'modalUserDetail\');openSaldoModal(\'' + esc(u.id) + '\')"><i class="fas fa-money-bill-wave"></i> Saldo</button>' +
        (blocked ? '<button class="btn btn-success btn-sm" onclick="toggleBlockUser(\'' + esc(u.id) + '\', false)"><i class="fas fa-unlock"></i> Unblock</button>' : '<button class="btn btn-danger btn-sm" onclick="toggleBlockUser(\'' + esc(u.id) + '\', true)"><i class="fas fa-ban"></i> Blokir</button>') +
      '</div></div>' +
    '<div class="grid grid-4" style="margin-bottom:14px;">' +
      '<div class="stat-mini"><b class="text-success">' + fmtRp(u.saldo) + '</b><small>Saldo Saat Ini</small></div>' +
      '<div class="stat-mini"><b class="text-blue">' + trx.length + '</b><small>Total Transaksi</small></div>' +
      '<div class="stat-mini"><b class="text-warn">' + stuckT.length + '</b><small>TRX Nyangkut</small></div>' +
      '<div class="stat-mini"><b class="text-purple">' + fmtRp(totalSpent) + '</b><small>Total Belanja</small></div>' +
    '</div>' +
    '<div class="grid grid-4" style="margin-bottom:14px;">' +
      '<div class="stat-mini"><b class="text-success">' + okT.length + '</b><small>Berhasil</small></div>' +
      '<div class="stat-mini"><b class="text-danger">' + failT.length + '</b><small>Gagal</small></div>' +
      '<div class="stat-mini"><b class="text-warn">' + pendT.length + '</b><small>Pending</small></div>' +
      '<div class="stat-mini"><b>' + (trx.length ? Math.round(okT.length / trx.length * 100) : 0) + '%</b><small>Success Rate</small></div>' +
    '</div>' +
    '<div class="grid grid-2">' +
      '<div><div class="card-sub" style="margin-bottom:6px;"><b>DATA AKUN</b></div><div class="kv">' +
        '<div class="k">Email</div><div class="v">' + esc(u.email || '-') + '</div>' +
        '<div class="k">Nomor WA</div><div class="v">' + esc(u.nomorwa || '-') + '</div>' +
        '<div class="k">API Key</div><div class="v"><code>' + esc(u.api_key || '-') + '</code> <i class="fas fa-copy clickable text-blue" onclick="copyText(\'' + esc(u.api_key) + '\',\'API key\')"></i></div>' +
        '<div class="k">Markup A1-A4</div><div class="v">' + m(u.markup_api1) + ' / ' + m(u.markup_api2) + ' / ' + m(u.markup_api3) + ' / ' + m(u.markup_api4) + '</div>' +
        '<div class="k">IP Whitelist</div><div class="v mono" style="color:#38bdf8;">' + esc(u.ip_whitelist || 'Semua IP (Terbuka)') + '</div>' +
        '<div class="k">Login Terakhir</div><div class="v">' + esc(u.last_login || '-') + '</div>' +
      '</div></div>' +
      '<div><div class="card-sub" style="margin-bottom:6px;"><b>TOPUP TERAKHIR</b></div>' +
        (topT.length ? topT.slice(0, 5).map(t => '<div class="list-row"><span><b class="mono">' + esc(t.id) + '</b>' + copyBtn(t.id, 'ID Topup') + '<br><small class="text-sub">' + esc(new Date(t.time * 1000).toLocaleString('id-ID')) + '</small></span><b>' + fmtRp(t.unique_amount) + ' <span class="badge ' + (t.status === 'BERHASIL' ? 'badge-success' : t.status === 'PENDING' ? 'badge-pending' : 'badge-fail') + '">' + esc(t.status) + '</span></b></div>').join('') : '<div class="empty"><i class="fas fa-wallet"></i>Belum ada topup</div>') +
      '</div>' +
    '</div>' +
    '<div class="card-sub" style="margin:14px 0 6px 0;"><b>RIWAYAT TRANSAKSI TERAKHIR (10)</b> — <a href="javascript:void(0)" class="text-blue" onclick="viewUserTrx(\'' + esc(u.username) + '\')">lihat semua →</a></div>' +
    '<div class="table-wrap"><table><thead><tr><th>Waktu</th><th>RefID</th><th>Produk/Target</th><th>Harga</th><th>Status</th></tr></thead><tbody>' +
    (trx.length ? trx.slice(0, 10).map(t => { const stUp = String(t.status||'').toUpperCase(); return '<tr><td><small>' + esc(t.created_at) + '</small></td><td><code>' + esc(t.refid_h2h) + '</code>' + copyBtn(t.refid_h2h, 'RefID') + '</td><td><b>' + esc(t.kode_produk) + '</b><br><small class="text-sub mono">' + esc(t.target) + '</small>' + copyBtn(t.target, 'Tujuan') + '</td><td>' + fmtRp(t.harga) + '</td><td><span class="badge ' + (stUp === 'BERHASIL' ? 'badge-success' : stUp === 'GAGAL' ? 'badge-fail' : 'badge-pending') + '">' + esc(stUp) + '</span>' + (isStuck(t) ? ' <span class="badge badge-fail">STUCK</span>' : '') + '</td></tr>'; }).join('') : '<tr><td colspan="5" class="empty"><i class="fas fa-inbox"></i>Belum ada transaksi</td></tr>') +
    '</tbody></table></div>';
      $('modalUserDetail').classList.add('show');
    }
    function viewUserTrx(username) {
      closeModal('modalUserDetail');
      switchTab('trx');
      $('trxSearch').value = username; $('trxStatusFilter').value = '';
      trxPage = 1; renderTrxTable();
      toast('info', 'Filter Diterapkan', 'Menampilkan semua transaksi milik ' + username);
    }
    
    function exportUsersCSV() {
      const rows = filteredUsers().map(u => Object.assign({}, u, { trx_count: trxCountByUser(u.id), blocked: (u.is_blocked || u.status === 'blocked') ? 'YA' : 'TIDAK' }));
      downloadFile('users-dt17-' + Date.now() + '.csv', toCSV(rows, [
    ['id', 'id'], ['username', 'username'], ['email', 'email'], ['nomorwa', 'nomorwa'], ['role', 'role'],
    ['blocked', 'diblokir'], ['saldo', 'saldo'], ['markup_api1', 'markup_api1'], ['markup_api2', 'markup_api2'], ['markup_api3', 'markup_api3'], ['markup_api4', 'markup_api4'],
    ['api_key', 'api_key'], ['trx_count', 'jumlah_trx'], ['created_at', 'terdaftar']
      ]), 'text/csv');
      audit('EKSPOR_USER_CSV', rows.length + ' baris');
    }
    function openImportModal() { $('importPreview').innerHTML = ''; $('importActions').style.display = 'none'; pendingImportRows = []; $('importFileInput').value = ''; $('modalImport').classList.add('show'); }
    function parseImportCSV(input) {
      const file = input.files && input.files[0]; if (!file) return;
      const reader = new FileReader();
      reader.onload = () => {
    try {
      const lines = String(reader.result).split('\n').map(l => l.replace('\r', '')).filter(l => l.trim());
      if (lines.length < 2) throw new Error('File kosong / hanya header');
      const rows = [];
      for (let i = 1; i < lines.length; i++) {
        const cells = lines[i].split(',').map(c => c.trim().replace(/^"|"$/g, ''));
        if (cells.length < 3) continue;
        rows.push({ username: cells[0], email: cells[1], nomorwa: cells[2], role: cells[3] || 'reseller', saldo: cells[4] || 0, markup_api1: cells[5] || 0, markup_api2: cells[6] || 0, markup_api3: cells[7] || 0, markup_api4: cells[8] || 0, password: cells[9] || 'user123' });
      }
      if (!rows.length) throw new Error('Tidak ada baris valid ditemukan');
      pendingImportRows = rows;
      $('importPreview').innerHTML = '<div class="banner banner-info"><i class="fas fa-file-csv"></i><div><b>' + rows.length + ' user</b> siap diimpor. Periksa pratinjau lalu klik Impor Sekarang.</div></div>' +
        '<div class="table-wrap" style="max-height:250px; overflow-y:auto;"><table><thead><tr><th>#</th><th>Username</th><th>WA</th><th>Role</th><th>Saldo</th><th>Password</th></tr></thead><tbody>' +
        rows.map((r, i) => '<tr><td>' + (i + 1) + '</td><td><b>' + esc(r.username) + '</b></td><td>' + esc(r.nomorwa) + '</td><td>' + esc(r.role) + '</td><td>' + fmtRp(r.saldo) + '</td><td><small>••••</small></td></tr>').join('') + '</tbody></table></div>';
      $('importActions').style.display = 'flex';
    } catch (e) { $('importPreview').innerHTML = '<div class="banner banner-danger"><i class="fas fa-circle-xmark"></i><div>Gagal membaca CSV: ' + esc(e.message) + '</div></div>'; }
      };
      reader.readAsText(file);
    }
    async function commitImportCSV() {
      let okc = 0, failc = 0;
      for (const r of pendingImportRows) {
    try { const data = await apiCall('admin_add_user', Object.assign({ session_token: S.currentUser.session_token }, r)); data.status ? okc++ : failc++; }
    catch (e) { failc++; }
      }
      audit('IMPOR_CSV', okc + ' berhasil, ' + failc + ' gagal');
      toast(failc ? 'warn' : 'success', 'Impor Selesai', okc + ' user ditambahkan, ' + failc + ' gagal');
      closeModal('modalImport'); refreshAllData(false);
    }
    
    let verifyPage = 1;
    function filteredVerifyUsers() {
      const q = (($('verifySearch') || {}).value || '').toLowerCase().trim();
      const st = ($('verifyStatusFilter') || {}).value || '';
      return S.users.filter(u => {
    if (u.role === 'admin') return false;
    const isVer = !!(u.verified === true || u.verified === '1' || u.verified === 1);
    const hay = [u.username, u.email, u.nomorwa, u.id, u.api_key].map(x => String(x || '').toLowerCase()).join(' ');
    const matchQ = !q || hay.includes(q);
    const matchSt = !st || (st === 'verified' ? isVer : !isVer);
    return matchQ && matchSt;
      }).sort((a, b) => {
    const aVer = !!(a.verified === true || a.verified === '1' || a.verified === 1);
    const bVer = !!(b.verified === true || b.verified === '1' || b.verified === 1);
    if (aVer !== bVer) return aVer ? 1 : -1;
    return String(b.created_at || '').localeCompare(String(a.created_at || ''));
      });
    }
    
    function renderVerifyTable() {
      if (!$('verifyTableBody')) return;
      const list = filteredVerifyUsers();
      const allMembers = S.users.filter(u => u.role !== 'admin');
      const verifiedCount = allMembers.filter(u => u.verified === true || u.verified === '1' || u.verified === 1).length;
      const unverifiedCount = allMembers.length - verifiedCount;
    
      if ($('vfStatTotal')) $('vfStatTotal').textContent = allMembers.length;
      if ($('vfStatPending')) $('vfStatPending').textContent = unverifiedCount;
      if ($('vfStatVerified')) $('vfStatVerified').textContent = verifiedCount;
    
      const total = list.length;
      const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
      if (verifyPage > totalPages) verifyPage = totalPages;
      const start = (verifyPage - 1) * PER_PAGE;
      const page = list.slice(start, start + PER_PAGE);
    
      if (!page.length) {
    $('verifyTableBody').innerHTML = '<tr><td colspan="7" class="empty"><i class="fas fa-user-check"></i>Tidak ada data akun yang cocok dengan filter</td></tr>';
      } else {
    $('verifyTableBody').innerHTML = page.map(u => {
      const isVer = !!(u.verified === true || u.verified === '1' || u.verified === 1);
      const isEmailVer = !!(u.email_verified === true || u.email_verified === '1' || u.email_verified === 1);
      const hue = (String(u.username).charCodeAt(0) * 37) % 360;
      const hasKey = !!(u.api_key && String(u.api_key).trim() !== '');
      const cleanWA = String(u.nomorwa || '').replace(/[^0-9]/g, '');
      const waLink = 'https://wa.me/' + (cleanWA.startsWith('0') ? '62' + cleanWA.slice(1) : cleanWA);
      const r = String(u.role || 'reseller').toLowerCase();
      const roleBadgeHtml = r === 'admin' ? '<span class="badge badge-admin">ADMIN</span>' : (r === 'seller' || r === 'vip' ? '<span class="badge badge-purple"><i class="fas fa-crown"></i> SELLER VIP</span>' : '<span class="badge badge-user"><i class="fas fa-user"></i> RESELLER</span>');
    
      const emailBadge = isEmailVer
        ? '<span class="badge badge-success" style="font-size:8px; padding:2px 6px;"><i class="fas fa-envelope-circle-check"></i> Email Terverifikasi</span>'
        : '<span class="badge badge-fail" style="font-size:8px; padding:2px 6px;"><i class="fas fa-envelope"></i> Email Belum Terverifikasi</span>';
    
      const tokenBadge = isVer
        ? '<span class="badge badge-success"><i class="fas fa-check-circle"></i> TOKEN AKTIF</span>'
        : '<span class="badge badge-pending"><i class="fas fa-clock"></i> MENUNGGU VERIFIKASI</span>';
    
      return '<tr>' +
        '<td><div style="display:flex; gap:8px; align-items:center;"><div class="avatar" style="background:hsl(' + hue + ',50%,25%); color:hsl(' + hue + ',80%,75%);">' + esc(String(u.username || "?").charAt(0).toUpperCase()) + '</div><div><b>' + esc(u.username) + '</b> ' + roleBadgeHtml + '<br><small class="text-sub mono">' + esc(u.id) + '</small></div></div></td>' +
        '<td><small>' + esc(u.email || "-") + '</small><br><small class="mono">' + esc(u.nomorwa || "-") + '</small></td>' +
        '<td><span class="badge badge-user">' + esc(u.account_type || "agen_akrab") + '</span><br><small class="text-sub">' + fmtRp(u.saldo) + '</small></td>' +
        '<td><small>' + esc(u.created_at || "-") + '</small><br>' + emailBadge + '</td>' +
        '<td>' + tokenBadge + '</td>' +
        '<td>' + (hasKey ? '<code>' + esc(u.api_key) + '</code>' + copyBtn(u.api_key, 'API Key') + '<br><button type="button" class="btn btn-danger btn-sm" style="margin-top:3px; padding:2px 6px; font-size:9px;" onclick="adminRevokeKeyInVerify(\'' + esc(u.id) + '\')"><i class="fas fa-trash"></i> Hapus Key</button>' : '<span class="badge badge-muted"><i class="fas fa-lock"></i> Belum Terbit</span>') + '</td>' +
        '<td style="white-space:nowrap;">' +
          (!isVer ? '<button class="btn btn-success btn-sm" onclick="openChooseVerifyRoleModal(\'' + esc(u.id) + '\', \'' + esc(u.username) + '\')"><i class="fas fa-shield-check"></i> Verifikasi Token</button> ' :
                    '<button class="btn btn-danger btn-sm" onclick="toggleUserVerification(\'' + esc(u.id) + '\', false)"><i class="fas fa-user-xmark"></i> Cabut Token</button> ') +
          '<a href="' + waLink + '" target="_blank" class="btn btn-outline btn-sm" title="Chat WhatsApp"><i class="fab fa-whatsapp" style="color:#25D366;"></i> Chat WA</a>' +
        '</td></tr>';
    }).join('');
      }
    
      if ($('verifyCountInfo')) $('verifyCountInfo').textContent = 'Menampilkan ' + (total ? start + 1 : 0) + '-' + Math.min(start + PER_PAGE, total) + ' dari ' + total + ' akun';
      renderPagination('verifyPagination', verifyPage, totalPages, p => { verifyPage = p; renderVerifyTable(); });
    }
    
    async function adminRevokeKeyInVerify(userId) {
      const u = S.users.find(x => x.id === userId);
      askConfirm('Hapus API Key', 'Hapus / cabut API Key milik user <b>' + esc(u ? u.username : userId) + '</b>?<br><br>User tidak akan bisa melakukan transaksi API H2H sampai API Key baru diterbitkan.', async () => {
        try {
          const res = await apiCall('admin_revoke_user_key', {
            session_token: S.currentUser.session_token,
            target_id: userId,
            uid: userId
          });
          toast(res.status ? 'success' : 'error', 'API Key Dihapus', res.message || 'API Key berhasil dihapus/dicabut');
          if (res.status) {
            audit('REVOKE_API_KEY', (u ? u.username : userId));
            await refreshAllData(false);
          }
        } catch(e) {
          toast('error', 'Gagal', e.message);
        }
      }, 'Hapus Key');
    }
    
    function onAddUserRoleChange(r) {
      if (r === 'seller') {
        if ($('addMarkupApi1')) $('addMarkupApi1').value = 0;
        if ($('addMarkupApi2')) $('addMarkupApi2').value = 0;
        if ($('addMarkupApi4')) $('addMarkupApi4').value = 150;
      } else if (r === 'reseller') {
        if ($('addMarkupApi1')) $('addMarkupApi1').value = 2000;
        if ($('addMarkupApi2')) $('addMarkupApi2').value = 1500;
        if ($('addMarkupApi4')) $('addMarkupApi4').value = 250;
      }
    }
    
    function openChooseVerifyRoleModal(userId, username) {
      const u = S.users.find(x => x.id === userId);
      const targetName = username || (u ? u.username : userId);
      $('verifyTargetUserId').value = userId;
      $('verifyTargetUsernameTxt').textContent = targetName;
      const m = $('modalChooseVerifyRole');
      if (m) m.classList.add('show');
    }
    
    function executeConfirmVerifyRole(roleChosen) {
      const userId = $('verifyTargetUserId').value;
      closeModal('modalChooseVerifyRole');
      toggleUserVerification(userId, true, roleChosen);
    }
    
    async function toggleUserVerification(userId, state, chosenRole) {
      const u = S.users.find(x => x.id === userId);
      const targetRole = chosenRole || (u ? (u.role || 'reseller') : 'reseller');
      const actionTitle = state ? ('Verifikasi Akun [' + targetRole.toUpperCase() + ']') : 'Cabut Verifikasi Akun';
      const actionMsg = state ? 
        'Verifikasi akun <b>' + esc(u ? u.username : userId) + '</b> sebagai <b>' + targetRole.toUpperCase() + '</b>?<br><br>Sistem akan otomatis:<br>1. Mengatur peran akun ke <b>' + targetRole.toUpperCase() + '</b>.<br>2. Mengatur markup otomatis ' + (targetRole === 'seller' ? 'A1: 0, A2: 0, A4: 150 (Bot Tele Buka)' : 'A1: 2000, A2: 1500, A4: 250 (Bot Tele Kunci)') + '.<br>3. Menerbitkan API Key resmi (<code class="mono">dt17_...</code>).<br>4. Membuka kunci transaksi Web & API H2H.' :
        'Cabut verifikasi akun <b>' + esc(u ? u.username : userId) + '</b>?<br>User tidak akan bisa bertransaksi via web atau API.';
    
      askConfirm(actionTitle, actionMsg, async () => {
        try {
          const res = await apiCall('admin_toggle_verify', {
            session_token: S.currentUser.session_token,
            target_id: userId,
            uid: userId,
            username: u ? u.username : '',
            verified: state,
            role: targetRole,
            account_level: targetRole
          });
          toast(res.status ? 'success' : 'error', state ? ('Akun Terverifikasi [' + targetRole.toUpperCase() + ']') : 'Verifikasi Dicabut', res.message || 'Status berhasil diperbarui');
          audit(state ? ('VERIFIKASI_USER_' + targetRole.toUpperCase()) : 'CABUT_VERIFIKASI_USER', (u ? u.username : userId) + (state ? ' (API Key Terbit)' : ' (Kunci API Dicabut)'));
          await refreshAllData(false);
        } catch (e) {
          toast('error', 'Gagal', e.message);
        }
      }, state ? 'Ya, Verifikasi' : 'Ya, Cabut');
    }
    
    // ================== TRANSAKSI & TRACKING ==================
    function filteredTrx() {
      const q = ($('trxSearch').value || '').toLowerCase().trim();
      const st = $('trxStatusFilter').value, usr = $('trxUserFilter').value, srv = $('trxServerFilter').value;
      const dFrom = $('trxDateFrom').value, dTo = $('trxDateTo').value, stuckOnly = $('trxStuckOnly').checked;
      return S.trx.filter(t => {
        const hay = [t.username, t.refid_h2h, t.refid_pusat, t.target, t.sn, t.kode_produk, t.message, t.nomorwa].map(x => String(x || '').toLowerCase()).join(' ');
        const date = String(t.created_at || '');
        const stUp = String(t.status || '').toUpperCase();
        return (!q || hay.includes(q)) && (!st || stUp === st) && (!usr || t.username === usr) && (!srv || (t.server_code || t.server) === srv) &&
          (!dFrom || date.slice(0, 10) >= dFrom) && (!dTo || date.slice(0, 10) <= dTo) && (!stuckOnly || isStuck(t));
      });
    }
    
    function populateTrxFilterOptions() {
      const userSel = $('trxUserFilter'), srvSel = $('trxServerFilter');
      if (!userSel) return;
      const curU = userSel.value, curS = srvSel.value;
      const users = [...new Set(S.trx.map(t => t.username))].sort();
      const servers = [...new Set(S.trx.map(t => t.server_code || t.server))].filter(Boolean).sort();
      userSel.innerHTML = '<option value="">Semua User</option>' + users.map(u => '<option value="' + esc(u) + '">' + esc(u) + '</option>').join('');
      srvSel.innerHTML = '<option value="">Semua Server</option>' + servers.map(s => '<option value="' + esc(s) + '">' + esc(s) + '</option>').join('');
      userSel.value = curU; srvSel.value = curS;
    }
    
    function renderTrxTable() {
      if (!$('trxTableBody')) return;
      populateTrxFilterOptions();
      const list = filteredTrx();
      const total = list.length, totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
      if (trxPage > totalPages) trxPage = totalPages;
      const start = (trxPage - 1) * PER_PAGE;
      const page = list.slice(start, start + PER_PAGE);
    
      $('trxStatTotal').textContent = total;
      $('trxStatOk').textContent = list.filter(t => String(t.status || '').toUpperCase() === 'BERHASIL').length;
      $('trxStatFail').textContent = list.filter(t => String(t.status || '').toUpperCase() === 'GAGAL').length;
      $('trxStatPend').textContent = list.filter(t => { const st = String(t.status || '').toUpperCase(); return st === 'PENDING' || st === 'PROSES'; }).length;
      const omzet = list.filter(t => String(t.status || '').toUpperCase() === 'BERHASIL').reduce((a, t) => a + (parseInt(t.harga) || 0), 0);
      $('trxOmzetInfo').textContent = 'Nilai BERHASIL: ' + fmtRp(omzet);
    
      if (!page.length) { $('trxTableBody').innerHTML = '<tr><td colspan="10" class="empty"><i class="fas fa-magnifying-glass"></i>Tidak ada transaksi yang cocok</td></tr>'; }
      else {
        $('trxTableBody').innerHTML = page.map(t => {
          const stUp = String(t.status || '').toUpperCase();
          const badge = stUp === 'BERHASIL' ? 'badge-success' : stUp === 'GAGAL' ? 'badge-fail' : 'badge-pending';
          const stuck = isStuck(t);
          return '<tr class="' + (stuck ? 'row-stuck' : '') + '">' +
            '<td><input type="checkbox" ' + (selectedTrx.has(t.refid_h2h) ? 'checked' : '') + ' onchange="toggleSelectTrx(\'' + esc(t.refid_h2h) + '\', this.checked)"></td>' +
            '<td><small>' + esc(t.created_at) + '</small>' + (stuck ? '<br><span class="badge badge-fail">NYANGKUT</span>' : '') + '</td>' +
            '<td><b>' + esc(t.username) + '</b><br><small class="text-sub mono">' + esc(t.nomorwa || '') + '</small>' + copyBtn(t.nomorwa, 'Nomor WA') + '</td>' +
            '<td><code>' + esc(t.refid_h2h) + '</code>' + copyBtn(t.refid_h2h, 'RefID H2H') + '</td>' +
            '<td><code style="color:#a7f3d0">' + esc(t.refid_pusat || '-') + '</code>' + copyBtn(t.refid_pusat, 'RefID Pusat') + '</td>' +
            '<td><b>' + esc(t.kode_produk) + '</b><br><small class="text-sub mono">' + esc(t.target) + '</small>' + copyBtn(t.target, 'Tujuan') + '</td>' +
            '<td><span class="badge badge-user">' + esc(t.server_code || t.server || '-') + '</span></td>' +
            '<td><b>' + fmtRp(t.harga) + '</b></td>' +
            '<td><span class="badge ' + badge + '">' + esc(stUp) + '</span>' + (t.status_override ? '<br><span class="badge badge-admin">OVERRIDE</span>' : '') + '</td>' +
            '<td style="white-space:nowrap;">' +
              '<button class="btn btn-outline btn-sm" title="Detail & JSON mentah" onclick="openTrxDetail(\'' + esc(t.refid_h2h) + '\')"><i class="fas fa-eye"></i></button> ' +
              '<button class="btn btn-warning btn-sm" title="Override status" onclick="openOverrideModal(\'' + esc(t.user_id) + '\', \'' + esc(t.refid_h2h) + '\', \'' + esc(t.status) + '\')"><i class="fas fa-pen"></i></button> ' +
              (isTopupTrx(t) ? '' : '<button class="btn btn-purple btn-sm" title="Cek status ke pusat" onclick="adminSyncUpstream(\'' + esc(t.user_id) + '\', \'' + esc(t.refid_h2h) + '\')"><i class="fas fa-cloud-arrow-down"></i></button>') +
            '</td></tr>';
        }).join('');
      }
      $('trxCountInfo').textContent = 'Menampilkan ' + (total ? start + 1 : 0) + '-' + Math.min(start + PER_PAGE, total) + ' dari ' + total + ' transaksi';
      renderPagination('trxPagination', trxPage, totalPages, p => { trxPage = p; renderTrxTable(); });
      const bar = $('trxBulkBar'); if (bar) { bar.classList.toggle('show', selectedTrx.size > 0); $('trxSelectedCount').textContent = selectedTrx.size; }
    }
    
    function initDateFiltersAutoToday() {
      const today = wibDateOnly();
      const yesterday = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta' }).format(new Date(Date.now() - 86400000)).slice(0, 10);
      window.dashboardActiveDate = today;
      if ($('trxDateFrom') && !$('trxDateFrom').value) $('trxDateFrom').value = yesterday;
      if ($('trxDateTo') && !$('trxDateTo').value) $('trxDateTo').value = today;
      if ($('auditMonthFilter') && !$('auditMonthFilter').value) $('auditMonthFilter').value = today.slice(0, 7);
    }
    
    
    function resetTrxFilter() {
      const today = wibDateOnly();
      const yesterday = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta' }).format(new Date(Date.now() - 86400000)).slice(0, 10);
      $('trxSearch').value = '';
      $('trxStatusFilter').value = '';
      $('trxUserFilter').value = '';
      $('trxServerFilter').value = '';
      $('trxDateFrom').value = yesterday;
      $('trxDateTo').value = today;
      $('trxStuckOnly').checked = false;
      trxPage = 1;
      renderTrxTable();
    }
    
    
    function toggleSelectTrx(refid, on) { on ? selectedTrx.add(refid) : selectedTrx.delete(refid); const bar = $('trxBulkBar'); bar.classList.toggle('show', selectedTrx.size > 0); $('trxSelectedCount').textContent = selectedTrx.size; }
    function toggleCheckAllTrx(cb) {
      const list = filteredTrx().slice((trxPage - 1) * PER_PAGE, trxPage * PER_PAGE);
      list.forEach(t => cb.checked ? selectedTrx.add(t.refid_h2h) : selectedTrx.delete(t.refid_h2h));
      renderTrxTable();
    }
    function clearTrxSelection() { selectedTrx.clear(); renderTrxTable(); }
    
    async function bulkDeleteTrx() {
      const refs = Array.from(selectedTrx);
      if (!refs.length) return;
      const pin = prompt('Konfirmasi Hapus ' + refs.length + ' Riwayat Transaksi:\nMasukkan PIN Keamanan 4 Digit:');
      if (pin === null) return;
      if (pin.trim() !== '1234') {
        toast('error', 'PIN Salah', 'PIN Keamanan tidak sesuai! Penghapusan riwayat dibatalkan.');
        return;
      }
      askConfirm('Hapus Riwayat Transaksi', 'Hapus <b style="color:#fca5a5;">' + refs.length + '</b> riwayat transaksi terpilih secara permanen dari server?', async () => {
        try {
          const items = refs.map(ref => {
            const t = S.trx.find(x => x.refid_h2h === ref);
            return { refid_h2h: ref, user_id: t ? t.user_id : '' };
          });
          const res = await apiCall('admin_delete_marked_transactions', {
            session_token: S.currentUser.session_token,
            pin: pin.trim(),
            items: items
          });
          toast(res.status ? 'success' : 'error', 'Hapus Riwayat', res.message || 'Riwayat berhasil dihapus');
          if (res.status) {
            audit('HAPUS_RIWAYAT_MASSAL', refs.length + ' transaksi dihapus dengan PIN');
            selectedTrx.clear();
            await refreshAllData(false);
          }
        } catch(e) {
          toast('error', 'Kesalahan', e.message);
        }
      }, 'Hapus Permanen');
    }
    
    async function bulkTrxStatus(newStatus) {
      const refs = Array.from(selectedTrx);
      if (!refs.length) return;
      askConfirm('Ubah Status Massal', 'Set <b>' + refs.length + '</b> transaksi terpilih menjadi <b style="color:#fca5a5;">' + newStatus + '</b>?', async () => {
        let okc = 0, failc = 0;
        for (const ref of refs) {
          const t = S.trx.find(x => x.refid_h2h === ref); if (!t) { failc++; continue; }
          try { const data = await apiCall('admin_update_trx_status', { session_token: S.currentUser.session_token, target_user_id: t.user_id, refid_h2h: ref, new_status: newStatus, new_sn: newStatus === 'BERHASIL' ? 'SN-BULK-' + Date.now() : '' }); data.status ? okc++ : failc++; }
          catch (e) { failc++; }
        }
        audit('BULK_TRX_STATUS', newStatus + ' → ' + okc + ' TRX');
        toast(failc ? 'warn' : 'success', 'Bulk Update Selesai', okc + ' berhasil, ' + failc + ' gagal');
        selectedTrx.clear(); refreshAllData(false);
      });
    }
    
    function openOverrideModal(uid, ref, st) {
      const t = S.trx.find(x => x.refid_h2h === ref);
      $('ovTargetUserId').value = uid; $('ovRefIdH2H').value = ref;
      $('displayOvRefId').textContent = ref;
      $('ovNewStatus').value = st || 'PENDING';
      $('ovNewSn').value = (t && t.sn && t.sn !== '-' && t.sn !== 'Transaksi Diproses') ? t.sn : '';
      $('modalOverrideStatus').classList.add('show');
    }
    
    async function submitOverrideStatus() {
      const payload = { action: 'admin_update_trx_status', session_token: S.currentUser.session_token, target_user_id: $('ovTargetUserId').value, refid_h2h: $('ovRefIdH2H').value, new_status: $('ovNewStatus').value, new_sn: $('ovNewSn').value };
      try {
        const data = await apiCall('admin_update_trx_status', { target_user_id: payload.target_user_id, refid_h2h: payload.refid_h2h, new_status: payload.new_status, new_sn: payload.new_sn });
        toast(data.status ? 'success' : 'error', data.status ? 'Status Diubah' : 'Gagal', data.message);
        if (data.status) { audit('OVERRIDE_TRX', payload.refid_h2h + ' → ' + payload.new_status); closeModal('modalOverrideStatus'); refreshAllData(false); }
      } catch (e) { toast('error', 'Kesalahan', e.message); }
    }
    
    async function adminSyncUpstream(userId, refidH2H) {
      const t = S.trx.find(x => x.refid_h2h === refidH2H);
      const statusLama = t ? t.status : '?';
      toast('info', 'Menghubungi Pusat...', 'Cek status ' + refidH2H);
      try {
        const data = await apiCall('admin_sync_upstream_status', { target_user_id: userId, refid_h2h: refidH2H });
        if (data.status) {
          logMsg('OK', 'SYNC-PUSAT', refidH2H + ' → respon diterima');
          audit('CEK_PUSAT', refidH2H);
          await refreshAllData(false);
          const tAfter = S.trx.find(x => x.refid_h2h === refidH2H);
          const statusBaru = tAfter ? tAfter.status : 'tidak ditemukan';
          showJson('Respon Mentah API Pusat — ' + refidH2H, {
            refid_h2h: data.refid_h2h || refidH2H,
            refid_pusat: data.refid_pusat || (t ? t.refid_pusat : ''),
            respon_pusat: data.raw_response,
            status_sebelum_sinkron: statusLama,
            status_setelah_sinkron: statusBaru,
            sn_terbaru: tAfter ? (tAfter.sn || '-') : '-'
          });
          if (statusBaru !== statusLama) toast('success', 'Status Berubah', refidH2H + ': ' + statusLama + ' → ' + statusBaru);
          else toast('info', 'Sinkronisasi Selesai', 'Status tetap: ' + statusBaru);
        } else {
          toast('error', 'Gagal Sinkron', data.message || 'Tidak dapat respon dari pusat');
          logMsg('ERROR', 'SYNC-PUSAT', refidH2H + ' gagal: ' + (data.message || '?'));
        }
      } catch (e) { toast('error', 'Kesalahan Jaringan', e.message); }
    }
    
    async function syncAllPending() {
      const pending = S.trx.filter(t => (t.status === 'PENDING') && !isTopupTrx(t));
      if (!pending.length) return toast('info', 'Tidak Ada Pending', 'Semua transaksi sudah berstatus final');
      askConfirm('Sinkron Massal ke Pusat', 'Kirim pengecekan status ke server pusat untuk <b>' + pending.length + '</b> transaksi PENDING?', async () => {
        let okc = 0, failc = 0, changed = 0;
        for (const t of pending) {
          try {
            const data = await apiCall('admin_sync_upstream_status', { target_user_id: t.user_id, refid_h2h: t.refid_h2h });
            if (data.status) { okc++; if (data.updated && data.updated.status !== 'PENDING') changed++; } else failc++;
          } catch (e) { failc++; }
        }
        audit('SINKRON_MASSAL', okc + ' dicek, ' + changed + ' berubah status, ' + failc + ' gagal');
        toast('success', 'Sinkron Massal Selesai', okc + ' dicek • ' + changed + ' berubah status • ' + failc + ' gagal');
        refreshAllData(false);
      });
    }
    
    function openTrxDetail(refid) {
      const t = S.trx.find(x => x.refid_h2h === refid); if (!t) return;
      const u = S.users.find(x => x.id === t.user_id);
      const badge = t.status === 'BERHASIL' ? 'badge-success' : t.status === 'GAGAL' ? 'badge-fail' : 'badge-pending';
      $('tdBody').innerHTML =
        '<div class="banner ' + (isStuck(t) ? 'banner-warn' : 'banner-info') + '"><i class="fas ' + (isStuck(t) ? 'fa-hourglass-half' : 'fa-file-invoice') + '"></i><div>RefID <b class="mono">' + esc(t.refid_h2h) + '</b>' + copyBtn(t.refid_h2h, 'RefID H2H') + ' • <span class="badge ' + badge + '">' + esc(t.status) + '</span>' + (isStuck(t) ? ' <b>NYANGKUT ' + esc(ageStr(Date.now() - parseWIB(t.created_at))) + '</b>' : '') + '</div>' +
        '<div style="margin-left:auto; display:flex; gap:6px;"><button class="btn btn-warning btn-sm" onclick="openOverrideModal(\'' + esc(t.user_id) + '\', \'' + esc(t.refid_h2h) + '\', \'' + esc(t.status) + '\')"><i class="fas fa-pen"></i> Override</button>' +
        (isTopupTrx(t) ? '' : '<button class="btn btn-purple btn-sm" onclick="adminSyncUpstream(\'' + esc(t.user_id) + '\', \'' + esc(t.refid_h2h) + '\')"><i class="fas fa-cloud-arrow-down"></i> Cek Pusat</button>') + '</div></div>' +
        '<div class="kv" style="margin-bottom:14px;">' +
          '<div class="k">User</div><div class="v"><a href="javascript:void(0)" class="text-blue" onclick="openUserDetail(\'' + esc(t.user_id) + '\')">' + esc(t.username) + '</a>' + (u ? ' (' + fmtRp(u.saldo) + ')' : '') + '</div>' +
          '<div class="k">RefID Pusat</div><div class="v mono">' + esc(t.refid_pusat || '-') + copyBtn(t.refid_pusat, 'RefID Pusat') + '</div>' +
          '<div class="k">Server</div><div class="v"><span class="badge badge-user">' + esc(t.server_code || t.server || '-') + '</span></div>' +
          '<div class="k">Produk</div><div class="v">' + esc(t.produk_nama || t.kode_produk || '-') + ' <small class="text-sub">(' + esc(t.kode_produk || '-') + ')</small></div>' +
          '<div class="k">Target</div><div class="v mono">' + esc(t.target) + copyBtn(t.target, 'Tujuan') + '</div>' +
          '<div class="k">Harga</div><div class="v">' + fmtRp(t.harga) + '</div>' +
          '<div class="k">Waktu</div><div class="v">' + esc(t.created_at) + ' (' + esc(timeAgo(t.created_at)) + ')</div>' +
          '<div class="k">SN</div><div class="v mono">' + esc(t.sn || '-') + '</div>' +
          '<div class="k">Pesan</div><div class="v">' + esc(t.message || '-') + '</div>' +
          '<div class="k">Override</div><div class="v">' + (t.status_override ? '<span class="badge badge-admin">PERNAH DI-OVERRIDE ADMIN</span>' : 'tidak') + '</div>' +
        '</div>' +
        '<button class="btn btn-outline btn-sm" onclick="showJson(\'JSON Mentah — ' + esc(t.refid_h2h) + '\', S.trx.find(x=>x.refid_h2h===\'' + esc(t.refid_h2h) + '\'))"><i class="fas fa-code"></i> Lihat JSON Mentah</button>';
      $('modalTrxDetail').classList.add('show');
    }
    
    function exportTrxCSV() {
      const rows = filteredTrx();
      downloadFile('transaksi-dt17-' + Date.now() + '.csv', toCSV(rows, [
        ['created_at', 'waktu'], ['username', 'username'], ['nomorwa', 'nomorwa'], ['refid_h2h', 'refid_h2h'], ['refid_pusat', 'refid_pusat'],
        ['server_code', 'server'], ['kode_produk', 'produk'], ['target', 'target'], ['harga', 'harga'], ['status', 'status'],
        ['sn', 'sn'], ['message', 'pesan'], [t => isStuck(t) ? 'YA' : '', 'nyangkut']
      ]), 'text/csv');
      audit('EKSPOR_TRX_CSV', rows.length + ' baris');
    }
    
    // ================== DEBUG CENTER ==================
    async function loadWebhookLogs(showToast) {
      const tbody = $('webhookLogTableBody');
      if (!tbody) return;
      if (showToast) toast('info', 'Memuat Webhook Log', 'Mengambil catatan webhook terbaru...');
      try {
        const res = await apiCall('admin_get_webhook_logs', { session_token: S.currentUser.session_token });
        if (res.status && Array.isArray(res.data)) {
          const logs = res.data;
          if (!logs.length) {
            tbody.innerHTML = '<tr><td colspan="9" class="empty"><i class="fas fa-tower-broadcast"></i>Belum ada aktivitas webhook yang masuk</td></tr>';
            return;
          }
          tbody.innerHTML = logs.map(l => {
            const st = String(l.status || '').toUpperCase();
            const badge = st === 'BERHASIL' ? 'badge-success' : (st === 'GAGAL' ? 'badge-fail' : 'badge-pending');
            return '<tr>' +
              '<td><small>' + esc(l.time || '-') + '</small></td>' +
              '<td><small class="mono">' + esc(l.ip || '-') + '</small></td>' +
              '<td><code style="color:#a7f3d0;">' + esc(l.refid_pusat || '-') + '</code>' + copyBtn(l.refid_pusat, 'RefID Pusat') + '</td>' +
              '<td><code style="color:#38bdf8;">' + esc(l.refid_h2h || '-') + '</code>' + copyBtn(l.refid_h2h, 'RefID H2H') + '</td>' +
              '<td><b>' + esc(l.username || '-') + '</b></td>' +
              '<td><span class="badge ' + badge + '">' + esc(st) + '</span></td>' +
              '<td><small class="mono">' + esc(l.sn || '-') + '</small></td>' +
              '<td><small>' + esc(l.relay_status || '-') + '</small></td>' +
              '<td><small style="color:#94a3b8;">' + esc(l.raw_message || '-') + '</small></td>' +
            '</tr>';
          }).join('');
          if (showToast) toast('success', 'Log Dimuat', logs.length + ' catatan webhook berhasil diambil');
        } else {
          tbody.innerHTML = '<tr><td colspan="9" class="empty"><i class="fas fa-triangle-exclamation"></i>Gagal memuat catatan webhook</td></tr>';
        }
      } catch (e) {
        tbody.innerHTML = '<tr><td colspan="9" class="empty"><i class="fas fa-triangle-exclamation"></i>Kesalahan: ' + esc(e.message) + '</td></tr>';
      }
    }
    
    async function clearWebhookLogs() {
      askConfirm('Bersihkan Log Webhook', 'Yakin ingin menghapus seluruh riwayat log webhook debugger?', async () => {
        try {
          const res = await apiCall('admin_clear_webhook_logs', { session_token: S.currentUser.session_token });
          if (res.status) {
            toast('success', 'Log Dibersihkan', 'Riwayat webhook berhasil dikosongkan');
            loadWebhookLogs(false);
          } else {
            toast('error', 'Gagal', res.message || 'Tidak dapat membersihkan log');
          }
        } catch(e) {
          toast('error', 'Kesalahan', e.message);
        }
      }, 'Bersihkan');
    }
    
    
    function renderStuckList() {
      if (!$('stuckList')) return;
      const stuck = S.trx.filter(isStuck).sort((a, b) => parseWIB(a.created_at) - parseWIB(b.created_at));
      updateDebugBadges();
      if (!stuck.length) { $('stuckList').innerHTML = '<div class="empty"><i class="fas fa-circle-check" style="color:var(--accent);"></i>Selamat! Tidak ada transaksi nyangkut. Semua PENDING masih dalam batas ' + S.prefs.stuckMinutes + ' menit.</div>'; return; }
      $('stuckList').innerHTML = stuck.map(t => {
        const age = ageStr(Date.now() - parseWIB(t.created_at));
        const crit = (Date.now() - parseWIB(t.created_at)) > 6 * 3600000;
        return '<div class="list-row" style="border-color:' + (crit ? 'rgba(239,68,68,0.4)' : 'rgba(245,158,11,0.4)') + ';">' +
          '<div style="flex:1; min-width:180px;"><b class="mono">' + esc(t.refid_h2h) + '</b>' + copyBtn(t.refid_h2h, 'RefID') + ' ' + (crit ? '<span class="badge badge-fail">KRITIS</span>' : '') + '<br><small class="text-sub">' + esc(t.username) + ' • ' + esc(t.kode_produk) + ' → <span class="mono">' + esc(t.target) + '</span>' + copyBtn(t.target, 'Tujuan') + ' • ' + fmtRp(t.harga) + '</small></div>' +
          '<div style="text-align:right;"><b class="' + (crit ? 'text-danger' : 'text-warn') + '">' + esc(age) + '</b><br><small class="text-sub">' + esc(t.created_at) + '</small></div>' +
          '<div style="display:flex; gap:4px; flex-wrap:wrap;">' +
            '<button class="btn btn-purple btn-sm" title="Cek ke pusat" onclick="adminSyncUpstream(\'' + esc(t.user_id) + '\', \'' + esc(t.refid_h2h) + '\')"><i class="fas fa-cloud-arrow-down"></i></button>' +
            '<button class="btn btn-success btn-sm" title="Set BERHASIL" onclick="quickOverride(\'' + esc(t.user_id) + '\', \'' + esc(t.refid_h2h) + '\', \'BERHASIL\')"><i class="fas fa-check"></i></button>' +
            '<button class="btn btn-danger btn-sm" title="Set GAGAL" onclick="quickOverride(\'' + esc(t.user_id) + '\', \'' + esc(t.refid_h2h) + '\', \'GAGAL\')"><i class="fas fa-xmark"></i></button>' +
            '<button class="btn btn-outline btn-sm" title="Detail" onclick="openTrxDetail(\'' + esc(t.refid_h2h) + '\')"><i class="fas fa-eye"></i></button>' +
          '</div></div>';
      }).join('');
    }
    
    async function quickOverride(uid, ref, status) {
      askConfirm('Quick Override', 'Set <b class="mono">' + esc(ref) + '</b> menjadi <b>' + status + '</b>?', async () => {
        try {
          const data = await apiCall('admin_update_trx_status', { target_user_id: uid, refid_h2h: ref, new_status: status, new_sn: status === 'BERHASIL' ? 'SN-' + Date.now() : '' });
          toast(data.status ? 'success' : 'error', data.status ? 'Berhasil' : 'Gagal', data.message);
          if (data.status) { audit('QUICK_OVERRIDE', ref + ' → ' + status); refreshAllData(false); }
        } catch (e) { toast('error', 'Kesalahan', e.message); }
      });
    }
    
    async function autoResolveStuck() {
      const stuck = S.trx.filter(isStuck);
      if (!stuck.length) return toast('info', 'Tidak Ada Nyangkut', 'Tidak ada yang perlu diselesaikan');
      askConfirm('Auto-Resolve Nyangkut', 'Semua <b>' + stuck.length + '</b> transaksi nyangkut akan ditandai <b style="color:#f87171;">GAGAL</b> dengan keterangan resolusi. Pastikan Anda sudah cek ke pusat bahwa transaksi memang tidak jadi. Lanjutkan?', async () => {
        let okc = 0;
        for (const t of stuck) {
          try { const d = await apiCall('admin_update_trx_status', { target_user_id: t.user_id, refid_h2h: t.refid_h2h, new_status: 'GAGAL', new_sn: 'Auto-resolve: pending basi oleh admin' }); if (d.status) okc++; } catch (e) {}
        }
        audit('AUTO_RESOLVE_STUCK', okc + ' transaksi ditandai gagal');
        toast('success', 'Auto-Resolve Selesai', okc + ' transaksi diselesaikan (GAGAL)');
        refreshAllData(false);
      }, 'Resolve Semua');
    }
    
    function scanAnomalies() {
      const found = [];
      const refCount = {};
      S.trx.forEach(t => { const k = t.refid_h2h; refCount[k] = (refCount[k] || 0) + 1; });
      S.trx.forEach(t => {
        if (t.status === 'BERHASIL' && (!t.sn || t.sn === '-' || t.sn === 'Transaksi Diproses')) found.push({ t, type: 'BERHASIL TANPA SN', sev: 'high', desc: 'Transaksi sukses tapi SN kosong — user tidak bisa bukti pembelian' });
        if (t.status === 'BERHASIL' && (!parseInt(t.harga))) found.push({ t, type: 'HARGA 0 / KOSONG', sev: 'high', desc: 'Harga tidak tercatat — potensi kebocoran saldo' });
        if (t.status === 'GAGAL' && t.sn && t.sn !== '-' && !/gagal|diproses|ditolak/i.test(t.sn)) found.push({ t, type: 'GAGAL DENGAN SN', sev: 'med', desc: 'Status gagal tapi ada SN — kemungkinan salah update status' });
        if (!t.refid_pusat && !isTopupTrx(t)) found.push({ t, type: 'TANPA REFID PUSAT', sev: 'med', desc: 'Tidak bisa dilacak di server pusat' });
        if (refCount[t.refid_h2h] > 1) found.push({ t, type: 'REFID DUPLIKAT', sev: 'high', desc: 'RefID sama dipakai ' + refCount[t.refid_h2h] + ' transaksi' });
        if (parseWIB(t.created_at) > Date.now() + 3600000) found.push({ t, type: 'TIMESTAMP MASA DEPAN', sev: 'med', desc: 'Waktu transaksi melebihi waktu sekarang' });
        if (!t.username || !t.kode_produk || !t.target) found.push({ t, type: 'DATA TIDAK LENGKAP', sev: 'low', desc: 'Field penting kosong' });
      });
      return found;
    }
    
    function renderAnomalyList() {
      if (!$('anomalyList')) return;
      const found = scanAnomalies();
      updateDebugBadges();
      if (!found.length) { $('anomalyList').innerHTML = '<div class="empty"><i class="fas fa-circle-check" style="color:var(--accent);"></i>Data bersih — tidak ada anomali terdeteksi.</div>'; return; }
      $('anomalyList').innerHTML = found.slice(0, 60).map(a => {
        const color = a.sev === 'high' ? 'badge-fail' : a.sev === 'med' ? 'badge-pending' : 'badge-muted';
        return '<div class="list-row"><div style="flex:1; min-width:180px;"><span class="badge ' + color + '">' + esc(a.type) + '</span><br><small class="text-sub">' + esc(a.t.username) + ' • <span class="mono">' + esc(a.t.refid_h2h) + '</span>' + copyBtn(a.t.refid_h2h, 'RefID') + (a.t.target ? ' • <span class="mono">' + esc(a.t.target) + '</span>' + copyBtn(a.t.target, 'Tujuan') : '') + ' • ' + esc(a.t.kode_produk) + '</small><br><small style="font-size:9px; color:#64748b;">' + esc(a.desc) + '</small></div>' +
          '<div style="display:flex; gap:4px;"><button class="btn btn-outline btn-sm" onclick="openTrxDetail(\'' + esc(a.t.refid_h2h) + '\')" title="Detail"><i class="fas fa-eye"></i></button>' +
          '<button class="btn btn-warning btn-sm" onclick="openOverrideModal(\'' + esc(a.t.user_id) + '\', \'' + esc(a.t.refid_h2h) + '\', \'' + esc(a.t.status) + '\')" title="Perbaiki"><i class="fas fa-wrench"></i></button></div></div>';
      }).join('') + (found.length > 60 ? '<div class="empty">... dan ' + (found.length - 60) + ' anomali lainnya</div>' : '');
    }
    
    async function runHealthCheck() {
      const grid = $('healthGrid');
      grid.innerHTML = '<div class="empty" style="grid-column:1/-1;"><i class="fas fa-spinner fa-spin"></i>Menguji endpoint...</div>';
      const targets = S.mode === 'live'
        ? [
            { name: 'api.php (Universal Gateway)', url: '../api.php?action=list&api=api1&api_key=health_check&_t=' + Date.now() },
            { name: 'auth.php (sysdatabase)', url: S.apiBase + 'auth.php?action=get_api_status&_t=' + Date.now() },
            { name: 'topup_api.php (sysdatabase)', url: S.apiBase + 'topup_api.php?action=ping&_t=' + Date.now() }
          ]
        : [];
      const results = [];
      for (const t of targets) {
        const t0 = performance.now();
        try {
          const res = await fetchTimeout(t.url, {}, 6000);
          results.push({ name: t.name, ok: res.ok, code: res.status, ms: Math.round(performance.now() - t0) });
        } catch (e) { results.push({ name: t.name, ok: false, code: 'ERR', ms: Math.round(performance.now() - t0), err: e.name === 'AbortError' ? 'timeout' : e.message }); }
      }
      // Kesehatan internal selalu diukur
      results.push({ name: 'Render DOM', ok: true, ms: Math.round(performance.now() % 20 + 2), internal: true });
      results.push({ name: 'Data User (' + S.users.length + ')', ok: S.users.length > 0, ms: S.latency || 0, internal: true });
      results.push({ name: 'Data Transaksi (' + S.trx.length + ')', ok: S.trx.length >= 0, ms: S.latency || 0, internal: true });
      results.push({ name: 'localStorage', ok: (() => { try { localStorage.setItem('__t', '1'); localStorage.removeItem('__t'); return true; } catch (e) { return false; } })(), ms: 0, internal: true });
    
      grid.innerHTML = results.map(r => {
        const color = r.ok ? 'var(--accent)' : 'var(--danger)';
        const pct = Math.max(5, 100 - Math.min(95, (r.ms || 0) / 20));
        return '<div class="health-item"><div class="h-top"><span class="h-name"><i class="fas ' + (r.ok ? 'fa-circle-check' : 'fa-circle-xmark') + '" style="color:' + color + ';"></i> ' + esc(r.name) + '</span><span class="h-lat" style="color:' + color + ';">' + (r.code || 'OK') + ' • ' + (r.ms || 0) + 'ms</span></div>' +
          '<small class="text-sub">' + (r.err ? esc(r.err) : (r.internal ? 'komponen internal panel' : 'HTTP response diterima')) + '</small>' +
          '<div class="bar"><div style="width:' + pct + '%; background:' + color + ';"></div></div></div>';
      }).join('');
      logMsg('INFO', 'HEALTH', 'Health check: ' + results.filter(r => r.ok).length + '/' + results.length + ' sehat');
      audit('HEALTH_CHECK', results.filter(r => r.ok).length + '/' + results.length + ' sehat');
    }
    
    async function runApiTester() {
      const method = $('apiTestMethod').value;
      let url = $('apiTestUrl').value.trim();
      const body = $('apiTestBody').value.trim();
      const out = $('apiTestOutput');
      out.style.display = 'block'; out.textContent = 'Mengirim request...';
      if (!url) { out.textContent = 'ERROR: Isi URL atau action terlebih dahulu'; return; }
      if (!/^https?:/i.test(url)) {
        // anggap sebagai action ke auth.php
        url = (S.mode === 'live' ? S.apiBase : '../') + 'auth.php' + (method === 'GET' ? '?action=' + encodeURIComponent(url) + (S.currentUser ? '&session_token=' + encodeURIComponent(S.currentUser.session_token) : '') : '');
        if (S.mode === 'demo') { out.textContent = 'MODE DEMO: API tester hanya berfungsi di mode LIVE.\nGunakan ?mode=live setelah backend terpasang, atau buka dari hosting Anda.'; return; }
      }
      const t0 = performance.now();
      try {
        const opts = { method };
        if (method === 'POST' && body) { opts.body = body; opts.headers = { 'Content-Type': 'application/json' }; }
        const res = await fetchTimeout(url, opts, 12000);
        const text = await res.text();
        let pretty = text;
        try { pretty = JSON.stringify(JSON.parse(text), null, 2); } catch (e) {}
        out.textContent = 'HTTP ' + res.status + ' ' + res.statusText + ' • ' + Math.round(performance.now() - t0) + 'ms\n\n' + pretty;
        logMsg(res.ok ? 'OK' : 'WARN', 'API-TEST', method + ' ' + url + ' → ' + res.status);
        audit('API_TEST', method + ' ' + url + ' → HTTP ' + res.status);
      } catch (e) {
        out.textContent = 'ERROR: ' + e.message + '\n(tip: cek URL, koneksi, atau CORS)';
        logMsg('ERROR', 'API-TEST', method + ' ' + url + ' gagal: ' + e.message);
      }
    }
    
    function showJson(title, obj) { $('jsonTitle').textContent = title; $('jsonBody').textContent = JSON.stringify(obj, null, 2); $('modalJson').classList.add('show'); }
    function copyJsonViewer() { copyText($('jsonBody').textContent, 'JSON'); }
    
    function renderSysInfo() {
      if (!$('sysInfoBox')) return;
      let storage = 0; try { for (let i = 0; i < localStorage.length; i++) { const k = localStorage.key(i); storage += (localStorage.getItem(k) || '').length + k.length; } } catch (e) {}
      $('sysInfoBox').innerHTML =
        '<div class="k">Mode Panel</div><div class="v">LIVE PRODUCTION (' + esc(S.apiBase || './') + 'auth.php)</div>' +
        '<div class="k">Waktu Server Panel</div><div class="v">' + nowWIBStr() + ' WIB</div>' +
        '<div class="k">Latensi API Terakhir</div><div class="v">' + (S.latency == null ? '-' : S.latency + ' ms') + '</div>' +
        '<div class="k">Sinkron Terakhir</div><div class="v">' + esc(S.lastSync || '-') + '</div>' +
        '<div class="k">Browser</div><div class="v">' + esc((navigator.userAgent || '').slice(0, 90)) + '…</div>' +
        '<div class="k">Resolusi</div><div class="v">' + screen.width + '×' + screen.height + '</div>' +
        '<div class="k">Timezone Browser</div><div class="v">' + esc(Intl.DateTimeFormat().resolvedOptions().timeZone || '-') + '</div>' +
        '<div class="k">Status API 1-4</div><div class="v">' + ['api1','api2','api3','api4'].map(k => k.toUpperCase() + ':' + (S.apiStatus[k] ? 'ON' : 'OFF')).join(' ') + '</div>' +
        '<div class="k">Pemakaian localStorage</div><div class="v">' + (storage / 1024).toFixed(1) + ' KB</div>';
    }
    function renderStorageInfo() {
      if (!$('storageInfoBox')) return;
      let n = 0; try { n = localStorage.length; } catch (e) {}
      $('storageInfoBox').innerHTML = '<div class="k">Item localStorage</div><div class="v">' + n + ' kunci</div><div class="k">Audit tersimpan</div><div class="v">' + ((JSON.parse(localStorage.getItem(LS.audit) || '[]')).length) + ' entri</div>';
    }
    
    function renderDiagBox() {
      if (!$('diagBox')) return;
      const today = wibDateOnly();
      const todayTrx = S.trx.filter(t => (t.created_at || '').startsWith(today));
      const failRate = todayTrx.length ? todayTrx.filter(t => t.status === 'GAGAL').length / todayTrx.length * 100 : 0;
      const stuck = S.trx.filter(isStuck).length;
      const staleTopup = S.topups.filter(isTopupStale).length;
      const items = [];
      if (failRate > 20) items.push(['danger', 'Tingkat gagal hari ini ' + failRate.toFixed(0) + '% — cek status API server & saldo mitra pusat']);
      else items.push(['success', 'Tingkat gagal hari ini ' + failRate.toFixed(0) + '% — masih normal (<20%)']);
      items.push(stuck > 0 ? ['danger', stuck + ' transaksi nyangkut — cek & resolve di panel kiri'] : (S.prefs.stuckMinutes <= 0 ? ['info', 'Deteksi transaksi nyangkut sedang NONAKTIF (0 menit)'] : ['success', 'Tidak ada transaksi nyangkut']));
      items.push(staleTopup > 0 ? ['warn', staleTopup + ' topup PENDING basi — hubungi user / proses manual'] : (S.prefs.topupStaleMinutes <= 0 ? ['info', 'Deteksi topup pending basi sedang NONAKTIF (0 menit)'] : ['success', 'Tidak ada topup pending basi']));
      const offApis = ['api1','api2','api3','api4'].filter(k => !S.apiStatus[k]);
      items.push(offApis.length ? ['warn', 'Server ' + offApis.join(', ').toUpperCase() + ' sedang OFF — transaksi ke server itu akan gagal'] : ['success', 'Keempat API server aktif']);
      items.push(S.logs.some(l => l.lv === 'ERROR') ? ['warn', 'Ada ' + S.logs.filter(l => l.lv === 'ERROR').length + ' error runtime — periksa Console Log Internal'] : ['success', 'Tidak ada error runtime panel']);
      $('diagBox').innerHTML = items.map(it => '<div class="banner banner-' + (it[0] === 'success' ? 'info' : it[0]) + '" style="margin-bottom:8px;"><i class="fas ' + (it[0] === 'success' ? 'fa-circle-check' : it[0] === 'warn' ? 'fa-triangle-exclamation' : 'fa-circle-xmark') + '"></i><div>' + esc(it[1]) + '</div></div>').join('');
    }
    
    // ================== TOPUP ==================
    function filteredTopups() {
      const q = ($('topupSearch').value || '').toLowerCase().trim();
      const stEl = $('topupStatusFilter');
      const st = stEl ? stEl.value : 'PENDING';
      return S.topups.filter(t => {
        const stale = isTopupStale(t);
        const hay = [t.username, t.id].map(x => String(x || '').toLowerCase()).join(' ');
        if (q && !hay.includes(q)) return false;
        if (st === 'PENDING') {
          return t.status === 'PENDING' && !stale;
        } else if (st === 'EXPIRED') {
          return (t.status === 'PENDING' && stale) || t.status === 'EXPIRED';
        } else if (st === 'BERHASIL') {
          return t.status === 'BERHASIL';
        } else if (st === 'GAGAL') {
          return t.status === 'GAGAL';
        }
        return true;
      }).sort((a, b) => (b.time || 0) - (a.time || 0));
    }
    
    function renderTopupTable() {
      if (!$('topupTableBody')) return;
      const list = filteredTopups();
      const total = list.length, totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
      if (topupPage > totalPages) topupPage = totalPages;
      const start = (topupPage - 1) * PER_PAGE;
      const page = list.slice(start, start + PER_PAGE);
    
      $('tpStatTotal').textContent = total;
      $('tpStatPend').textContent = S.topups.filter(t => t.status === 'PENDING' && !isTopupStale(t)).length;
      $('tpStatOk').textContent = fmtRp(S.topups.filter(t => t.status === 'BERHASIL').reduce((a, t) => a + (t.unique_amount || 0), 0));
      $('tpStatStale').textContent = S.topups.filter(isTopupStale).length;
    
      if (!page.length) { $('topupTableBody').innerHTML = '<tr><td colspan="7" class="empty"><i class="fas fa-wallet"></i>Tidak ada topup yang cocok</td></tr>'; }
      else {
        $('topupTableBody').innerHTML = page.map(t => {
          const stale = isTopupStale(t);
          const badge = t.status === 'BERHASIL' ? 'badge-success' : (t.status === 'PENDING' ? (stale ? 'badge-fail' : 'badge-pending') : 'badge-fail');
          const age = ageStr(Date.now() - t.time * 1000);
          return '<tr class="' + (stale && t.status === 'PENDING' ? 'row-stuck' : '') + '">' +
            '<td><small>' + esc(new Date(t.time * 1000).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' })) + '</small></td>' +
            '<td><b>' + esc(t.username) + '</b></td>' +
            '<td><code>' + esc(t.id) + '</code>' + copyBtn(t.id, 'ID Topup') + (String(t.type || '').toUpperCase() === 'UPGRADE_BOT' ? '<span class="badge badge-purple" style="font-size:8px; margin-left:4px;"><i class="fab fa-telegram"></i> UPGRADE BOT</span>' : (String(t.type || '').toUpperCase() === 'AKTIVASI_AKUN' ? '<span class="badge badge-cyan" style="font-size:8px; margin-left:4px;"><i class="fas fa-shield-halved"></i> AKTIVASI SELLER</span>' : '')) + '</td>' +
            '<td><b style="color:var(--accent)">' + fmtRp(t.unique_amount) + '</b><br><small class="text-sub">' + (String(t.type || '').toUpperCase() === 'UPGRADE_BOT' ? '<b style="color:#7c3aed;">Buka Bot Tele (VIP)</b>' : (String(t.type || '').toUpperCase() === 'AKTIVASI_AKUN' ? '<b style="color:#0284c7;">Aktivasi Token API</b>' : ('dasar ' + fmtRp(t.amount)))) + '</small></td>' +
            '<td><small class="' + (stale ? 'text-danger' : 'text-sub') + '">' + esc(age) + (stale && t.status === 'PENDING' ? ' <i class="fas fa-triangle-exclamation"></i>' : '') + '</small></td>' +
            '<td><span class="badge ' + badge + '">' + esc(t.status) + (stale && t.status === 'PENDING' ? ' BASI' : '') + '</span></td>' +
            '<td>' + (t.status === 'PENDING'
              ? '<button class="btn btn-success btn-sm" onclick="actionTopup(\'' + esc(t.id) + '\', \'accept\')"><i class="fas fa-check"></i> Terima</button> <button class="btn btn-danger btn-sm" onclick="actionTopup(\'' + esc(t.id) + '\', \'reject\')"><i class="fas fa-xmark"></i> Tolak</button>'
              : '<span class="text-sub">selesai</span>') + '</td></tr>';
        }).join('');
      }
      $('topupCountInfo').textContent = 'Menampilkan ' + (total ? start + 1 : 0) + '-' + Math.min(start + PER_PAGE, total) + ' dari ' + total + ' topup';
      renderPagination('topupPagination', topupPage, totalPages, p => { topupPage = p; renderTopupTable(); });
    }
    
    async function actionTopup(id, act) {
      const t = S.topups.find(x => x.id === id || String(x.id) === String(id));
      const tType = t ? String(t.type || 'TOPUP').toUpperCase() : 'TOPUP';
      let label = act === 'accept' ? 'Terima Permohonan' : 'Tolak Permohonan';
      let confirmMsg = '';
      if (act === 'accept') {
        if (tType === 'UPGRADE_BOT') {
          confirmMsg = 'Konfirmasi pembayaran <b>' + fmtRp(t ? t.unique_amount : 0) + '</b> dari <b>' + esc(t ? t.username : '?') + '</b>?<br><br><b>Perhatian:</b> Akses Bot Telegram mitra akan langsung dibuka (status <code class="mono">telebot_unlocked = true</code>) tanpa menambah saldo dompet.';
        } else if (tType === 'AKTIVASI_AKUN') {
          confirmMsg = 'Konfirmasi pembayaran <b>' + fmtRp(t ? t.unique_amount : 0) + '</b> dari <b>' + esc(t ? t.username : '?') + '</b>?<br><br><b>Perhatian:</b> Akun seller mitra akan langsung diaktifkan & API Key resmi diterbitkan tanpa menambah saldo dompet.';
        } else {
          confirmMsg = 'Konfirmasi pembayaran <b>' + fmtRp(t ? t.unique_amount : 0) + '</b> dari <b>' + esc(t ? t.username : '?') + '</b>? Saldo user akan bertambah otomatis.';
        }
      } else {
        confirmMsg = 'Tolak permohonan ' + (tType === 'UPGRADE_BOT' ? 'Upgrade Bot Tele' : (tType === 'AKTIVASI_AKUN' ? 'Aktivasi Akun Seller' : 'topup saldo')) + ' <b>' + fmtRp(t ? t.unique_amount : 0) + '</b> dari <b>' + esc(t ? t.username : '?') + '</b>?';
      }
      askConfirm(label, confirmMsg, async () => {
        try {
          const payload = {
            session_token: S.currentUser.session_token,
            topup_id: id,
            id: id,
            act: act,
            action_type: act,
            status: act === 'accept' ? 'BERHASIL' : 'GAGAL',
            username: (t ? t.username : ''),
            amount: (t ? t.unique_amount || t.amount : 0),
            type: tType
          };
          let data = await apiCall('admin_action_topup', payload, true);
          if (t) {
            t.status = act === 'accept' ? 'BERHASIL' : 'GAGAL';
          }
          try {
            if (t && t.username) localStorage.removeItem('dt17_pending_topup_' + t.username);
            for (let i = 0; i < localStorage.length; i++) {
              const k = localStorage.key(i);
              if (k && k.startsWith('dt17_pending_topup_')) {
                try {
                  const item = JSON.parse(localStorage.getItem(k));
                  if (item && (item.id === id || String(item.id) === String(id))) localStorage.removeItem(k);
                } catch(errLS) {}
              }
            }
          } catch(eLS) {}
          const isSuccess = data && data.status !== false;
          toast(isSuccess ? 'success' : 'warn', 'Topup Diproses', (data && data.message) || (act === 'accept' ? 'Topup berhasil disetujui' : 'Topup ditolak'));
          audit(act === 'accept' ? 'TERIMA_TOPUP' : 'TOLAK_TOPUP', (t ? t.username + ' ' + fmtRp(t.unique_amount) : id));
          renderTopupTable();
          await refreshAllData(false);
        } catch (e) {
          toast('error', 'Kesalahan', e.message);
        }
      }, act === 'accept' ? 'Ya, Terima' : 'Ya, Tolak');
    }
    
    function exportTopupCSV() {
      const rows = filteredTopups().map(t => Object.assign({}, t, { waktu: new Date(t.time * 1000).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' }), basi: isTopupStale(t) ? 'YA' : '' }));
      downloadFile('topup-dt17-' + Date.now() + '.csv', toCSV(rows, [['waktu','waktu'],['username','username'],['id','id_topup'],['amount','nominal_dasar'],['unique_amount','nominal_unik'],['status','status'],['basi','pending_basi']]), 'text/csv');
      audit('EKSPOR_TOPUP_CSV', rows.length + ' baris');
    }
    
    // ================== AUDIT SALDO (BUKU BESAR PER USER) ==================
    // State audit disimpan di S.audit = { user, saldo, saldo_tercatat, ledger, summary, chain }
    const AUDIT_JENIS_LABEL = { PEMBELIAN: 'Pembelian', REFUND: 'Refund', TOPUP: 'Topup', PENYESUAIAN: 'Penyesuaian', SALDO_AWAL: 'Saldo Awal' };
    const AUDIT_JENIS_ICON  = { PEMBELIAN: 'fa-cart-shopping', REFUND: 'fa-rotate-left', TOPUP: 'fa-wallet', PENYESUAIAN: 'fa-sliders', SALDO_AWAL: 'fa-flag-checkered' };
    
    function renderAuditUserOptions() {
      const sel = $('auditUserSelect'); if (!sel) return;
      const q = (($('auditUserSearch') || {}).value || '').toLowerCase().trim();
      const prev = sel.value;
      const list = S.users.filter(u => {
        const hay = [u.username, u.email, u.nomorwa, u.id].map(x => String(x || '').toLowerCase()).join(' ');
        return !q || hay.includes(q);
      }).sort((a, b) => String(a.username).localeCompare(String(b.username)));
    
      sel.innerHTML = '<option value="">-- Pilih User --</option>' + list.map(u =>
        '<option value="' + esc(u.id) + '">' + esc(u.username) + ' — ' + fmtRp(u.saldo) + ' (' + esc(u.id) + ')</option>'
      ).join('');
    
      if (prev && list.some(u => u.id === prev)) sel.value = prev;
    }
    
    async function loadAuditData(showToast) {
      const sel = $('auditUserSelect');
      const userId = sel ? sel.value : '';
      const mandBanner = $('auditSelectMandatoryBanner');
      if (!userId) {
        S.audit = null;
        if (sel) sel.style.borderColor = 'var(--danger)';
        if (mandBanner) mandBanner.style.display = 'flex';
        if ($('auditSaldoBox')) $('auditSaldoBox').style.display = 'none';
        if ($('auditDetailCard')) $('auditDetailCard').style.display = 'none';
        if ($('auditTableBody')) $('auditTableBody').innerHTML = '<tr><td colspan="7" class="empty"><i class="fas fa-hand-point-up"></i>Wajib memilih user terlebih dahulu pada menu di atas</td></tr>';
    
        return;
      }
      if (sel) sel.style.borderColor = 'var(--accent)';
      if (mandBanner) mandBanner.style.display = 'none';
      try {
        if (showToast) toast('info', 'Memuat Audit', 'Mengambil buku besar saldo...');
        const data = await apiCall('admin_get_audit', { target_user_id: userId });
        if (!data.status) { toast('error', 'Audit Gagal', data.message || 'Tidak bisa mengambil data'); S.audit = null; return; }
    
        const d = data.data || {};
        const ledger = Array.isArray(d.ledger) ? d.ledger.slice() : [];
    
        // Rekonsiliasi status transaksi audit dengan data terkini di S.trx agar tidak terjebak PENDING
        ledger.forEach(e => {
          if (e.refid && (e.jenis === 'PEMBELIAN' || e.jenis === 'REFUND')) {
            const matchTrx = S.trx.find(t => t.refid_h2h === e.refid || (e.refid_pusat && t.refid_pusat === e.refid_pusat));
            if (matchTrx && matchTrx.status) {
              if (e.jenis === 'PEMBELIAN') {
                e.status = matchTrx.status;
              } else if (e.jenis === 'REFUND') {
                e.status = 'BERHASIL';
              }
            }
          }
        });
    
        // Tandai titik rantai yang putus supaya bisa disorot di tabel
        const breaks = new Set(((d.chain || {}).breaks) || []);
        ledger.forEach((e, i) => { e._idx = i; e._break = breaks.has(i); });
    
        S.audit = { user: d.user || {}, saldo: d.saldo || 0, saldo_tercatat: d.saldo_tercatat || 0, ledger, summary: d.summary || {}, chain: d.chain || { valid: true, breaks: [] } };
    // Hapus paksaan auditPage = 1 agar auto-refresh tidak mereset halaman / tanggal user
    renderAuditHero();
    
        renderAuditLedger();
    
        if (showToast) toast('success', 'Audit Dimuat', (S.audit.user.username || userId) + ': ' + ledger.length + ' entri tercatat');
      } catch (e) {
        logMsg('ERROR', 'AUDIT', 'Gagal memuat audit: ' + e.message);
        toast('error', 'Kesalahan Jaringan', e.message);
      }
    }
    
    function renderAuditHero() {
      const a = S.audit;
      if (!a) { $('auditSaldoBox').style.display = 'none'; $('auditDetailCard').style.display = 'none'; return; }
    
      $('auditSaldoBox').style.display = 'block';
      $('auditDetailCard').style.display = 'block';
    
      $('auditUserName').textContent = a.user.username || '-';
      $('auditSaldoNow').textContent = fmtRp(a.saldo);
      $('auditUserMeta').innerHTML = esc(a.user.email || '-') + ' • ' + esc(a.user.nomorwa || '-') + ' • ID: <b>' + esc(a.user.id || '-') + '</b>'
        + ' • Role: <b>' + esc(a.user.role || 'user') + '</b>';
    
        $('auditSaldoTercatat').textContent = fmtRp(a.saldo_tercatat);
    
      const chain = a.chain || {};
      const broken = (chain.breaks || []).length;
      $('auditChainBanner').style.display = broken ? 'flex' : 'none';
      $('auditChainCount').textContent    = broken;
      $('auditEmptyBanner').style.display = (a.ledger || []).length ? 'none' : 'flex';
    
      // Sorot selisih antara saldo user dan saldo akhir tercatat
    
      const el = $('auditSaldoTercatat');
      if (el) el.style.color = (a.saldo_tercatat === a.saldo) ? '#fff' : '#fde047';
    }
    
    function auditStatusBadge(st) {
      const s = String(st || '').toUpperCase();
      if (s === 'BERHASIL') return '<span class="badge badge-success">BERHASIL</span>';
      if (s === 'GAGAL')    return '<span class="badge badge-fail">GAGAL</span>';
      if (s === 'PENDING')  return '<span class="badge badge-pending">PENDING</span>';
      return '<span class="badge badge-muted">' + esc(s || '-') + '</span>';
    }
    
    function filteredAudit() {
      if (!S.audit || !Array.isArray(S.audit.ledger)) return [];
      const q   = (($('auditSearch') || {}).value || '').toLowerCase().trim();
      const jns = (($('auditJenisFilter') || {}).value || '');
      const srv = (($('auditServerFilter') || {}).value || '').toLowerCase().trim();
      const stt = (($('auditStatusFilter') || {}).value || '');
      const monthFilter = (($('auditMonthFilter') || {}).value || '');
    
    
      let list = S.audit.ledger.filter(e => {
        const hay = [e.keterangan, e.refid, e.refid_pusat, e.kode_produk, e.produk_nama, e.target, e.catatan, e.server]
          .map(x => String(x || '').toLowerCase()).join(' ');
        const tgl = String(e.waktu || '').slice(0, 10);
        return (!q || hay.includes(q))
          && (!jns || String(e.jenis || '').toUpperCase() === jns)
          && (!srv || String(e.server || '').toLowerCase().includes(srv))
          && (!stt || String(e.status || '').toUpperCase() === stt)
          && (!monthFilter || (tgl && tgl.startsWith(monthFilter)));
    
      });
    
      if (($('auditSortOrder') || {}).value === 'desc') list = list.slice().reverse();
      return list;
    }
    
    function renderAuditLedger() {
      if (!$('auditTableBody')) return;
      if (!S.audit) { $('auditTableBody').innerHTML = '<tr><td colspan="7" class="empty"><i class="fas fa-hand-point-up"></i>Wajib memilih user terlebih dahulu pada menu di atas</td></tr>'; return;
      }
    
    
      const simple = (($('auditViewMode') || {}).value || 'table') === 'simple';
      const list = filteredAudit();
      const total = list.length;
    
      $('auditTableWrap').style.display  = simple ? 'none' : 'block';
      $('auditSimpleWrap').style.display = simple ? 'block' : 'none';
    
      if (!total) {
        const msg = '<div class="empty"><i class="fas fa-clipboard"></i>Tidak ada catatan saldo yang cocok dengan filter</div>';
        if (simple) $('auditSimpleWrap').innerHTML = msg;
        else $('auditTableBody').innerHTML = '<tr><td colspan="7">' + msg + '</td></tr>';
    
        $('auditCountInfo').textContent = 'Menampilkan 0 dari 0 entri';
        $('auditSaldoInfo').textContent = '';
        $('auditPagination').innerHTML = '';
        return;
      }
    
      if (simple) {
        $('auditSimpleWrap').innerHTML = '<div class="audit-simple">' + list.map(e => {
          const jml = parseInt(e.jumlah || 0);
          const arah = (e.arah || '').toUpperCase();
          const mutasi = jml > 0
            ? ' <span class="' + (arah === 'MASUK' ? 'audit-mutasi-in' : 'audit-mutasi-out') + '" style="font-size:12px;">' + (arah === 'MASUK' ? '+' : '-') + fmtRp(jml) + '</span>'
            : '';
          return '<div>' +
            '<span class="ket"><i class="fas ' + (AUDIT_JENIS_ICON[e.jenis] || 'fa-circle') + '" style="color:var(--primary); margin-right:4px;"></i>' + esc(e.keterangan || '-') + '</span>' + mutasi +
            (e.kode_produk ? ' <span class="badge badge-purple mono" style="font-size:9px;">[' + esc(e.kode_produk) + ']</span>' : '') +
            (e.target ? ' <span class="mono" style="color:#38bdf8;">tujuan: ' + esc(e.target) + '</span>' + copyBtn(e.target, 'Tujuan') : '') +
            ' — awal <span class="awal">' + fmtRp(e.saldo_awal) + '</span>' +
            ' akhir <span class="akhir">' + fmtRp(e.saldo_akhir) + '</span>' +
            ' refid <span class="ref">' + esc(e.refid || '-') + '</span>' + copyBtn(e.refid, 'RefID') + ' ' +
            auditStatusBadge(e.status) +
            (e._break ? ' <i class="fas fa-link-slash audit-chain-bad" title="Rantai saldo putus di titik ini"></i>' : '') +
            '<br><small class="text-sub">' + esc(e.waktu || '-') + ' • <b style="color:var(--cyan);">' + esc((AUDIT_JENIS_LABEL[e.jenis] || e.jenis || '-')) + '</b>' + (e.server ? ' • server: <b>' + esc(e.server) + '</b>' : '') + '</small></div>';
        }).join('') + '</div>';
    
        $('auditCountInfo').textContent = 'Menampilkan ' + total + ' dari ' + (S.audit.ledger.length) + ' entri';
        $('auditPagination').innerHTML = '';
        return;
      }
    
      const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
      if (auditPage > totalPages) auditPage = totalPages;
      const start = (auditPage - 1) * PER_PAGE;
      const page = list.slice(start, start + PER_PAGE);
    
      $('auditTableBody').innerHTML = page.map(e => {
        const jml  = parseInt(e.jumlah || 0);
        const arah = (e.arah || '').toUpperCase();
        
        const username = S.audit.user.username || '-';
        const kodeProd = e.kode_produk ? '<b class="text-blue">' + esc(e.kode_produk) + '</b>' : '<b class="text-sub">' + esc(e.keterangan || '-') + '</b>';
        const prodNama = e.produk_nama ? '<br><small>' + esc(e.produk_nama) + '</small>' : '';
        const targetLine = e.target ? '<br><small class="mono text-success">Tujuan: ' + esc(e.target) + '</small>' : '';
        const refLine = e.refid ? '<br><small class="mono text-sub">RefID: ' + esc(e.refid) + '</small>' : '';
        
        let mutasiHtml = '';
        if (e.jenis === 'REFUND') {
          mutasiHtml = '<b class="text-warn">Refund ' + fmtRp(jml) + '</b><br><small class="text-sub">(saldo dikembalikan)</small>';
        } else if (jml > 0) {
          mutasiHtml = '<b class="' + (arah === 'MASUK' ? 'text-success' : 'text-danger') + '">' + (arah === 'MASUK' ? '+' : '-') + fmtRp(jml) + '</b>';
        } else {
          mutasiHtml = '<span class="text-sub">-</span>';
        }
    
        const infoSaldo = '<small class="text-sub">Sebelum: </small><b>' + fmtRp(e.saldo_awal) + '</b><br><small class="text-sub">Sesudah: </small><b class="text-blue">' + fmtRp(e.saldo_akhir) + '</b>' +
          (e._break ? '<br><span class="audit-chain-bad" style="font-size:9px;"><i class="fas fa-link-slash"></i> Rantai putus</span>' : '');
    
        return '<tr class="' + (e._break ? 'audit-row-break' : '') + '">' +
          '<td><small class="text-sub">' + esc(e.seq) + '</small></td>' +
          '<td><small>' + esc(e.waktu || '-') + '</small></td>' +
          '<td><b>' + esc(username) + '</b></td>' +
          '<td>' + kodeProd + prodNama + targetLine + refLine + '</td>' +
          '<td>' + mutasiHtml + '</td>' +
          '<td>' + infoSaldo + '</td>' +
          '<td>' + auditStatusBadge(e.status) + '</td>' +
        '</tr>';
      }).join('');
    
    
      const awal = list.length ? parseInt(list[0].saldo_awal || 0) : 0;
      const akhir = list.length ? parseInt(list[list.length - 1].saldo_akhir || 0) : 0;
      $('auditCountInfo').textContent = 'Menampilkan ' + (start + 1) + '-' + Math.min(start + PER_PAGE, total) + ' dari ' + total + ' entri (total ' + S.audit.ledger.length + ')';
      $('auditSaldoInfo').innerHTML = 'Saldo awal <b>' + fmtRp(awal) + '</b> → saldo akhir <b>' + fmtRp(akhir) + '</b>';
      renderPagination('auditPagination', auditPage, totalPages, p => { auditPage = p; renderAuditLedger(); });
    }
    
    function resetAuditFilter() {
      ['auditSearch','auditJenisFilter','auditServerFilter','auditStatusFilter','auditMonthFilter'].forEach(i => { if ($(i)) $(i).value = ''; });
    
      auditPage = 1; renderAuditLedger();
    }
    
    function exportAuditCSV() {
      if (!S.audit) return toast('warn', 'Belum Ada Data', 'Pilih user yang mau di-audit terlebih dahulu');
      const rows = filteredAudit();
      if (!rows.length) return toast('warn', 'Data Kosong', 'Tidak ada entri yang bisa diekspor');
      downloadFile('audit-saldo-' + (S.audit.user.username || 'user') + '-' + Date.now() + '.csv',
        toCSV(rows, [
          ['seq','no'], ['waktu','waktu'], ['jenis','jenis_saldo'], ['produk_nama','nama_produk'],
          ['kode_produk','kode_produk'], ['keterangan','keterangan'],
          ['refid','refid'], ['refid_pusat','refid_pusat'],
          ['target','nomor_tujuan'], ['server','server_api'], ['status','status_transaksi'],
          ['jumlah','harga_nominal'], ['saldo_awal','saldo_awal'], ['saldo_akhir','saldo_akhir'],
          ['catatan','catatan'], ['admin','admin']
        ]), 'text/csv');
      audit('EKSPOR_AUDIT_CSV', (S.audit.user.username || '-') + ': ' + rows.length + ' baris');
    }
    
    // ================== PRE-ORDER ENGINE (XLA) ==================
    window.rawAdminPoList = [];
    window.poActiveSubTab = 'PENDING';
    window.poExecutingMap = {};
    
    async function loadAdminPreorders(showToast) {
      if (!S.currentUser) return;
      if (showToast) toast('info', 'Memuat Antrean', 'Mengambil data Pre-Order terbaru...');
      try {
        const dateFilter = document.getElementById('poFilterDate') ? document.getElementById('poFilterDate').value : '';
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/preorder.php?action=admin_list&session_token=' + encodeURIComponent(S.currentUser.session_token) + '&date=' + encodeURIComponent(dateFilter || 'all') + '&_t=' + Date.now();
        const res = await fetch(endpoint);
        const data = await res.json();
        if (data && data.status && Array.isArray(data.data)) {
          window.rawAdminPoList = data.data;
          renderPreordersView();
          const pCount = window.rawAdminPoList.filter(x => String(x.status).toUpperCase() === 'PENDING').length;
          const pSaldo = window.rawAdminPoList.filter(x => String(x.status).toUpperCase() === 'PENDING').reduce((a, b) => a + (parseInt(b.harga) || 0), 0);
          if ($('kpiPreorderSaldo')) $('kpiPreorderSaldo').textContent = fmtRp(pSaldo);
    
          if ($('kpiPreorderPending')) $('kpiPreorderPending').textContent = pCount;
          const bPo = $('badgePreorder');
          if (bPo) { bPo.textContent = pCount; bPo.style.display = pCount > 0 ? 'inline-block' : 'none'; }
          if (showToast) toast('success', 'Data Diperbarui', data.total + ' antrean Pre-Order termuat');
        } else {
          window.rawAdminPoList = [];
          renderPreordersView();
        }
      } catch(e) {
        window.rawAdminPoList = [];
        renderPreordersView();
      }
    }
    
    function switchPoSubTab(subTab) {
      window.poActiveSubTab = subTab;
      const btnP = document.getElementById('poSubTabPending');
      const btnS = document.getElementById('poSubTabSukses');
      const btnB = document.getElementById('poSubTabBatal');
      if (btnP && btnS && btnB) {
        btnP.className = subTab === 'PENDING' ? 'btn btn-sm btn-warning' : 'btn btn-sm btn-outline';
        btnS.className = subTab === 'BERHASIL' ? 'btn btn-sm btn-success' : 'btn btn-sm btn-outline';
        btnB.className = subTab === 'GAGAL' ? 'btn btn-sm btn-danger' : 'btn btn-sm btn-outline';
      }
      renderPreordersView();
    }
    
    function renderPreordersView() {
      const container = document.getElementById('poCardContainer');
      if (!container) return;
      const q = (document.getElementById('poSearchInput') ? document.getElementById('poSearchInput').value : '').toLowerCase().trim();
      const allList = window.rawAdminPoList || [];
    
      const pCount = allList.filter(x => String(x.status).toUpperCase() === 'PENDING').length;
      const sCount = allList.filter(x => String(x.status).toUpperCase() === 'BERHASIL').length;
      const fCount = allList.filter(x => String(x.status).toUpperCase() === 'GAGAL').length;
      if (document.getElementById('poCountPending')) document.getElementById('poCountPending').innerText = pCount;
      if (document.getElementById('poCountSuccess')) document.getElementById('poCountSuccess').innerText = sCount;
      if (document.getElementById('poCountFailed')) document.getElementById('poCountFailed').innerText = fCount;
      updateTabBadges();
    
      let filtered = allList.filter(po => {
        const st = String(po.status || 'PENDING').toUpperCase();
        if (st !== window.poActiveSubTab) return false;
        if (q) {
          const hay = [po.username, po.nomorwa, po.target, po.kode, po.nama, po.ref_id, po.sn, po.message].map(x => String(x||'').toLowerCase()).join(' ');
          return hay.includes(q);
        }
        return true;
      });
    
      if (!filtered.length) {
        container.innerHTML = '<div class="empty"><i class="fas fa-clipboard-check"></i>Tidak ada data antrean pada tab ' + window.poActiveSubTab + '</div>';
        return;
      }
    
      let html = '';
      filtered.forEach((po, index) => {
        const isExecuting = !!window.poExecutingMap[po.ref_id];
        const cleanTarget = String(po.target || '').replace(/\D/g, '');
        const snBoxContent = (po.status === 'BERHASIL')
          ? '<span style="color:#059669; font-weight:800;"><i class="fas fa-circle-check"></i> SN RESMI: ' + esc(po.sn || '-') + '</span>'
          : '<span style="color:#d97706; font-weight:700;"><i class="fas fa-satellite-dish"></i> ' + esc(po.message || 'Menunggu giliran eksekusi Admin') + '</span>';
    
        html += `
        <div class="card" style="background:#ffffff; border:1.5px solid #bfdbfe; border-radius:14px; padding:16px; box-shadow:0 4px 15px rgba(0,45,187,0.06);">
          <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
            <div style="display:flex; align-items:center; gap:8px;">
              <span class="badge" style="background:#002dbb; color:#fff; font-size:11px; font-weight:900; padding:4px 8px; border-radius:8px;">#${po.queue_no || (index + 1)}</span>
              <div>
                <b style="font-size:13px; color:#0f172a;">${esc(po.username)}</b>
                <span class="badge badge-user" style="margin-left:6px;">WA: ${esc(po.nomorwa || '-')}</span>
              </div>
            </div>
            <div style="text-align:right;">
              <small style="font-size:10px; color:var(--text-sub);"><i class="fas fa-clock"></i> ${esc(po.created_at || '-')}</small>
            </div>
          </div>
          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:8px; font-size:11px; margin-bottom:12px; background:#eff6ff; padding:10px; border-radius:10px; border:1px solid #bfdbfe;">
            <div><span style="color:var(--text-sub);">Produk:</span> <b>${esc(po.nama || po.kode)}</b> <span class="badge badge-purple">${esc(po.kode)}</span></div>
            <div><span style="color:var(--text-sub);">Tujuan:</span> <b class="mono" style="color:#002dbb; font-size:12px;">${esc(po.target)}</b> ${copyBtn(po.target, 'Tujuan')}</div>
            <div><span style="color:var(--text-sub);">Harga:</span> <b class="text-success">${fmtRp(po.harga)}</b></div>
            <div><span style="color:var(--text-sub);">RefID PO:</span> <code class="mono">${esc(po.ref_id)}</code> ${copyBtn(po.ref_id, 'RefID')}</div>
          </div>
          <!-- BOX SN / STATUS RESMI PUSAT -->
          <div style="background:#f8fafc; border:1.5px dashed #bfdbfe; border-radius:10px; padding:10px 14px; font-size:11px; margin-bottom:12px; word-break:break-all; font-family:monospace;">
            ${snBoxContent}
          </div>
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <div>
              <span class="badge ${po.status === 'BERHASIL' ? 'badge-success' : (po.status === 'GAGAL' ? 'badge-fail' : 'badge-pending')}" style="cursor:pointer; transition:transform 0.15s ease;" onclick="openPoManualStatusModal('${esc(po.ref_id)}', '${esc(po.status)}', '${esc(po.sn || '')}')" title="Klik untuk ubah status manual (PENDING, BERHASIL, GAGAL)">
                <i class="fas fa-pen-to-square" style="font-size:8px; margin-right:3px;"></i>${esc(po.status)}
              </span>
              ${po.executed_by ? '<small style="margin-left:8px; color:var(--text-sub);">Eksekutor: @' + esc(po.executed_by) + '</small>' : ''}
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
              <button type="button" class="btn btn-sm btn-outline" onclick="viewPoRawJson('${esc(po.ref_id)}')" title="Lihat respon mentah JSON terbaru dari server">
                <i class="fas fa-code"></i> Lihat JSON
              </button>
              ${po.status === 'PENDING' ? `
                <button type="button" class="btn btn-sm btn-success" ${isExecuting ? 'disabled' : ''} onclick="runSinglePreorder('${esc(po.ref_id)}')">
                  ${isExecuting ? '<i class="fas fa-spinner fa-spin"></i> Sedang Mengeksekusi...' : '<i class="fas fa-play"></i> RUN (Eksekusi)'}
                </button>
                <button type="button" class="btn btn-sm btn-danger" ${isExecuting ? 'disabled' : ''} onclick="cancelSinglePreorder('${esc(po.ref_id)}')">
                  <i class="fas fa-ban"></i> Batal & Refund
                </button>
              ` : ''}
            </div>
          </div>
        </div>`;
      });
    
      container.innerHTML = html;
    }
    
    async function runSinglePreorder(refid) {
      if (!S.currentUser) return;
      if (window.poExecutingMap[refid]) return;
      const po = (window.rawAdminPoList || []).find(x => x.ref_id === refid);
      const currentSku = po ? po.kode : 'XLA';
      const targetSku = prompt("Konfirmasi Eksekusi Pre-Order (" + refid + "):\n\nKode Produk yang akan dieksekusi ke Pusat:\n(Anda dapat mengubah kode produk misal " + currentSku + " -> XLA32)", currentSku);
      if (targetSku === null) return;
      const finalSku = targetSku.trim().toUpperCase() || currentSku;
      window.poExecutingMap[refid] = true;
      renderPreordersView();
      toast('info', 'Mengeksekusi Pre-Order', 'Menembak transaksi ' + refid + ' ke server pusat dengan SKU [' + finalSku + ']...');
      try {
        const res = await fetch('../api/preorder.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-SESSION-TOKEN': S.currentUser.session_token },
          body: JSON.stringify({ action: 'admin_run', ref_id: refid, override_kode: finalSku, session_token: S.currentUser.session_token })
        });
        const data = await res.json();
        if (data.status && data.po_status === 'BERHASIL') {
          toast('success', 'Eksekusi Sukses!', 'SN: ' + (data.sn || '-') + '. Pesanan berpindah ke Tab Sukses.');
        } else {
          toast('warn', 'Belum Berhasil', data.message || 'Eksekusi gagal pusat, status tetap PENDING untuk di-retry.');
        }
      } catch(e) {
        toast('error', 'Kesalahan', 'Gagal koneksi: ' + e.message);
      } finally {
        delete window.poExecutingMap[refid];
        loadAdminPreorders(false);
      }
    }
    
    async function cancelSinglePreorder(refid) {
      if (!S.currentUser) return;
      const alasan = prompt('Alasan pembatalan Pre-Order (saldo otomatis dikembalikan penuh ke mitra):', 'Stok pusat kosong permanen');
      if (alasan === null) return;
      try {
        const res = await fetch('../api/preorder.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-SESSION-TOKEN': S.currentUser.session_token },
          body: JSON.stringify({ action: 'admin_cancel', ref_id: refid, alasan: alasan, session_token: S.currentUser.session_token })
        });
        const data = await res.json();
        if (data.status) {
          toast('success', 'Pre-Order Dibatalkan', data.message);
        } else {
          toast('error', 'Gagal Membatalkan', data.message);
        }
      } catch(e) {
        toast('error', 'Kesalahan', e.message);
      } finally {
        loadAdminPreorders(false);
      }
    }
    
    function openPoManualStatusModal(refid, currentStatus, currentSn) {
      document.getElementById('poManualRefId').value = refid;
      document.getElementById('displayPoManualRefId').innerText = refid;
      document.getElementById('poManualNewStatus').value = currentStatus || 'PENDING';
      const cleanSn = (currentSn && currentSn !== '-' && !currentSn.includes('Menunggu') && !currentSn.includes('Sedang Diproses')) ? currentSn : '';
      document.getElementById('poManualNewSn').value = cleanSn;
      togglePoManualSnField();
      document.getElementById('modalPoManualStatus').classList.add('show');
    }
    
    function togglePoManualSnField() {
      const st = document.getElementById('poManualNewStatus').value;
      const snWrap = document.getElementById('poManualSnWrap');
      if (snWrap) snWrap.style.display = st === 'BERHASIL' ? 'block' : 'none';
    }
    
    async function submitPoManualStatus() {
      const refid = document.getElementById('poManualRefId').value;
      const newStatus = document.getElementById('poManualNewStatus').value;
      const newSn = document.getElementById('poManualNewSn').value.trim();
      if (newStatus === 'BERHASIL' && !newSn) {
        alert('Harap masukkan nomor SN jika mengubah status transaksi menjadi BERHASIL!');
        return;
      }
      try {
        const res = await fetch('../api/preorder.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-SESSION-TOKEN': S.currentUser.session_token },
          body: JSON.stringify({
            action: 'admin_manual_status',
            ref_id: refid,
            new_status: newStatus,
            new_sn: newSn,
            session_token: S.currentUser.session_token
          })
        });
        const data = await res.json();
        toast(data.status ? 'success' : 'error', 'Status Diperbarui', data.message || 'Status berhasil disimpan');
        closeModal('modalPoManualStatus');
        loadAdminPreorders(false);
        refreshAllData(false);
      } catch(e) {
        toast('error', 'Gagal', e.message);
      }
    }
    
    async function viewPoRawJson(refid) {
      if (!S.currentUser) return;
      toast('info', 'Mengambil Respon Server', 'Mengecek respon mentah untuk ' + refid + '...');
      try {
        const res = await fetch('../api/preorder.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-SESSION-TOKEN': S.currentUser.session_token },
          body: JSON.stringify({ action: 'admin_check_status', ref_id: refid, session_token: S.currentUser.session_token })
        });
        const data = await res.json();
        showJson('Respon Mentah Server — ' + refid, data);
      } catch(e) {
        toast('error', 'Gagal', 'Kesalahan mengambil respon: ' + e.message);
      }
    }
    
    // ================== EMERGENCY ENGINE (SALDO PUSAT KOSONG & HIT ULANG) ==================
    window.rawAdminEmergencyList = [];
    window.emergencyConfig = {};
    window.emgExecutingMap = {};
    
    async function loadEmergencyAdmin(showToast) {
      if (!S.currentUser) return;
      if (showToast) toast('info', 'Memuat Antrean', 'Mengambil data antrean darurat...');
      try {
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/emergency_api.php?action=list_queue&session_token=' + encodeURIComponent(S.currentUser.session_token) + '&_t=' + Date.now();
        const [resList, resStat] = await Promise.all([
          fetch(endpoint).then(r => r.json()).catch(() => null),
          fetch((window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/emergency_api.php?action=get_status&_t=' + Date.now()).then(r => r.json()).catch(() => null)
        ]);
    
        if (resStat && resStat.status) {
          window.emergencyConfig = resStat;
          const isEnabled = !!resStat.enabled;
          const sw = $('emgSwitchInput');
          const bd = $('emgSwitchBadge');
          const msgInp = $('emgMessageInput');
          if (sw) sw.checked = isEnabled;
          if (bd) {
            bd.innerText = isEnabled ? 'AKTIF (ON)' : 'NONAKTIF (OFF)';
            bd.className = isEnabled ? 'badge badge-success' : 'badge badge-fail';
          }
          if (msgInp && !msgInp.value) msgInp.value = resStat.message || '';
          if ($('kpiEmergencyStatusText')) {
            $('kpiEmergencyStatusText').innerText = isEnabled ? 'AKTIF (ON)' : 'OFF';
            $('kpiEmergencyStatusText').style.color = isEnabled ? '#059669' : '#dc2626';
          }
          if ($('emgBannerSwitchTxt')) $('emgBannerSwitchTxt').innerText = isEnabled ? 'AKTIF (ON)' : 'NONAKTIF (OFF)';
        }
    
        if (resList && resList.status && Array.isArray(resList.data)) {
          window.rawAdminEmergencyList = resList.data;
          renderEmergencyView();
          const pCount = window.rawAdminEmergencyList.filter(x => String(x.status).toUpperCase() === 'PENDING').length;
          if ($('kpiEmergencyPending')) $('kpiEmergencyPending').innerText = pCount;
          if ($('emgBannerPendingCount')) $('emgBannerPendingCount').innerText = pCount;
          if ($('emergencyBanner')) $('emergencyBanner').style.display = (window.emergencyConfig.enabled && pCount > 0) ? 'flex' : 'none';
          updateTabBadges();
          if (showToast) toast('success', 'Data Dimuat', resList.total + ' antrean darurat termuat');
        } else {
          window.rawAdminEmergencyList = [];
          renderEmergencyView();
        }
      } catch(e) {
        window.rawAdminEmergencyList = [];
        renderEmergencyView();
      }
    }
    
    async function toggleEmergencyStatusAdmin(state) {
      if (!S.currentUser) return;
      const customMsg = ($('emgMessageInput') ? $('emgMessageInput').value : '').trim();
      const tok = S.currentUser.session_token || '';
      try {
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/emergency_api.php?action=toggle_status&session_token=' + encodeURIComponent(tok);
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Session-Token': tok, 'X-SESSION-TOKEN': tok },
          body: JSON.stringify({
            action: 'toggle_status',
            enabled: state,
            message: customMsg,
            session_token: tok
          })
        });
        const data = await res.json();
        toast(data.status ? 'success' : 'error', 'Sistem Darurat', data.message || 'Status berhasil diperbarui');
        audit('TOGGLE_EMERGENCY', state ? 'AKTIF (ON)' : 'NONAKTIF (OFF)');
    
        loadEmergencyAdmin(false);
      } catch(e) {
        toast('error', 'Gagal', e.message);
      }
    }
    
    async function saveEmergencyMessageAdmin() {
      const customMsg = ($('emgMessageInput') ? $('emgMessageInput').value : '').trim();
      if (!customMsg) return toast('warn', 'Pesan Kosong', 'Ketik pesan penahan status pending terlebih dahulu!');
      const sw = $('emgSwitchInput');
      toggleEmergencyStatusAdmin(sw ? sw.checked : true);
    }
    
    function renderEmergencyView() {
      const container = $('emergencyCardContainer');
      if (!container) return;
      const q = (($('emgSearchInput') || {}).value || '').toLowerCase().trim();
      const st = (($('emgStatusFilter') || {}).value || 'ALL').toUpperCase();
      const srv = (($('emgServerFilter') || {}).value || 'ALL').toLowerCase();
      const allList = window.rawAdminEmergencyList || [];
    
      let countPending = 0, countOk = 0, countFail = 0;
      allList.forEach(item => {
        const s = String(item.status || 'PENDING').toUpperCase();
        if (s === 'BERHASIL') countOk++;
        else if (s === 'GAGAL') countFail++;
        else countPending++;
      });
    
      if ($('emgStatTotal')) $('emgStatTotal').innerText = allList.length;
      if ($('emgStatPending')) $('emgStatPending').innerText = countPending;
      if ($('emgStatSuccess')) $('emgStatSuccess').innerText = countOk;
      if ($('emgStatRefunded')) $('emgStatRefunded').innerText = countFail;
    
      const filtered = allList.filter(item => {
        const itemSt = String(item.status || 'PENDING').toUpperCase();
        const itemSrv = String(item.server_code || item.server || '').toLowerCase();
        if (st !== 'ALL' && itemSt !== st) return false;
        if (srv !== 'ALL' && !itemSrv.includes(srv)) return false;
        if (q) {
          const hay = [item.username, item.nomorwa, item.target, item.kode_produk, item.nama_produk, item.ref_id, item.refid_h2h, item.sn, item.message].map(x => String(x||'').toLowerCase()).join(' ');
          return hay.includes(q);
        }
        return true;
      });
    
      if (!filtered.length) {
        container.innerHTML = '<div class="empty"><i class="fas fa-clipboard-check"></i>Tidak ada antrean darurat yang cocok dengan filter</div>';
        return;
      }
    
      container.innerHTML = filtered.map((item, index) => {
        const isExecuting = !!window.emgExecutingMap[item.ref_id];
        const stUpper = String(item.status || 'PENDING').toUpperCase();
        const isSuccess = (stUpper === 'BERHASIL');
        const isFailed = (stUpper === 'GAGAL');
        const isPending = (!isSuccess && !isFailed);
        const srvName = item.server_code || item.server || 'api1';
        const srvBadge = srvName.includes('api4') ? '<span class="badge badge-success">Server 4 (PPOB)</span>' : (srvName.includes('api2') ? '<span class="badge badge-cyan">Server 2 (Akrab V2)</span>' : '<span class="badge badge-user">Server 1 (XL Akrab)</span>');
        const statusBadge = isSuccess ? '<span class="badge badge-success"><i class="fas fa-circle-check"></i> BERHASIL (SN TERBIT)</span>' : (isFailed ? '<span class="badge badge-fail"><i class="fas fa-ban"></i> GAGAL &amp; REFUND</span>' : '<span class="badge badge-pending"><i class="fas fa-hourglass-half"></i> MENUNGGU HIT ULANG</span>');
    
        return `
        <div class="card" style="background:#ffffff; border:1.5px solid ${isPending ? '#fcd34d' : '#bfdbfe'}; border-radius:14px; padding:16px; box-shadow:0 4px 15px rgba(0,45,187,0.06);">
          <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
            <div style="display:flex; align-items:center; gap:8px;">
              <span class="badge" style="background:#b91c1c; color:#fff; font-size:11px; font-weight:900; padding:4px 8px; border-radius:8px;">#${item.queue_no || (index + 1)}</span>
              <div>
                <b style="font-size:13px; color:#0f172a;">${esc(item.username)}</b>
                <span class="badge badge-user" style="margin-left:6px;">WA: ${esc(item.nomorwa || '-')}</span>
                ${srvBadge}
                <span class="badge badge-purple" style="font-size:8.5px;">Wallet: ${esc(item.wallet_used || 'akrab').toUpperCase()}</span>
              </div>
            </div>
            <div style="text-align:right;">
              <small style="font-size:10px; color:var(--text-sub);"><i class="fas fa-clock"></i> ${esc(item.created_at || '-')}</small>
            </div>
          </div>
          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:8px; font-size:11px; margin-bottom:12px; background:#eff6ff; padding:10px; border-radius:10px; border:1px solid #bfdbfe;">
            <div><span style="color:var(--text-sub);">Produk:</span> <b>${esc(item.nama_produk || item.kode_produk)}</b> <span class="badge badge-purple">${esc(item.kode_produk)}</span></div>
            <div><span style="color:var(--text-sub);">Tujuan:</span> <b class="mono" style="color:#002dbb; font-size:12px;">${esc(item.target)}</b> ${copyBtn(item.target, 'Tujuan')}</div>
            <div><span style="color:var(--text-sub);">Harga:</span> <b class="text-success">${fmtRp(item.harga)}</b></div>
            <div><span style="color:var(--text-sub);">RefID H2H:</span> <code class="mono">${esc(item.ref_id || item.refid_h2h)}</code> ${copyBtn(item.ref_id || item.refid_h2h, 'RefID')}</div>
          </div>
          <div style="background:#f8fafc; border:1.5px dashed ${isPending ? '#f59e0b' : '#bfdbfe'}; border-radius:10px; padding:10px 14px; font-size:11px; margin-bottom:12px; word-break:break-all; font-family:monospace;">
            ${isSuccess ? '<span style="color:#059669; font-weight:800;"><i class="fas fa-circle-check"></i> SN RESMI: ' + esc(item.sn || '-') + '</span>' : '<span style="color:#b45309; font-weight:700;"><i class="fas fa-satellite-dish"></i> Respon: ' + esc(item.message || item.raw_upstream || 'Tertahan saldo pusat kosong') + '</span>'}
          </div>
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <div>
              ${statusBadge}
              ${item.processed_by ? '<small style="margin-left:8px; color:var(--text-sub);">Diproses: @' + esc(item.processed_by) + '</small>' : ''}
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
              ${isPending ? `
                <button type="button" class="btn btn-sm btn-success" ${isExecuting ? 'disabled' : ''} onclick="retrySingleEmergency('${esc(item.ref_id)}')" title="Hit Ulang ke Server Pusat">
                  ${isExecuting ? '<i class="fas fa-spinner fa-spin"></i> Menembak...' : '<i class="fas fa-bolt"></i> ⚡ Hit Ulang (Retry)'}
                </button>
                <button type="button" class="btn btn-sm btn-primary" onclick="manualUpdateEmergency('${esc(item.ref_id)}', 'BERHASIL')" title="Set Berhasil Manual (Input SN)">
                  <i class="fas fa-check"></i> Set Berhasil
                </button>
                <button type="button" class="btn btn-sm btn-danger" onclick="manualUpdateEmergency('${esc(item.ref_id)}', 'GAGAL')" title="Batalkan & Kembalikan Saldo User">
                  <i class="fas fa-ban"></i> Batal &amp; Refund
                </button>
              ` : `
                <span class="text-sub" style="font-size:11px; font-weight:700;"><i class="fas fa-check-double"></i> Selesai Diproses</span>
              `}
            </div>
          </div>
        </div>`;
      }).join('');
    }
    
    async function retrySingleEmergency(refid) {
      if (!S.currentUser || window.emgExecutingMap[refid]) return;
      window.emgExecutingMap[refid] = true;
      renderEmergencyView();
      toast('info', 'Hit Ulang Dimulai', 'Mengeksekusi pesanan ' + refid + ' ke server pusat...');
      const tok = S.currentUser.session_token || '';
      try {
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/emergency_api.php?action=action_retry&session_token=' + encodeURIComponent(tok);
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Session-Token': tok, 'X-SESSION-TOKEN': tok },
          body: JSON.stringify({
            action: 'action_retry',
            ref_id: refid,
            session_token: tok
          })
        });
        const data = await res.json();
        if (data.status && data.trx_status === 'BERHASIL') {
          toast('success', 'Hit Ulang BERHASIL!', data.message || 'Transaksi sukses terbit SN. Saldo mitra tetap aman.');
        } else if (data.trx_status === 'PENDING') {
          toast('warn', 'Masih Kosong', data.message || 'Saldo pusat supplier masih belum mencukupi. Pesanan tetap ditahan di PENDING.');
        } else {
          toast('error', 'Hit Ulang Gagal', data.message || 'Pesanan gagal dan saldo telah dikembalikan ke mitra.');
        }
        audit('HIT_ULANG_EMERGENCY', refid + ' → ' + (data.trx_status || 'GAGAL'));
    
      } catch(e) {
        toast('error', 'Kesalahan Jaringan', e.message);
      } finally {
        delete window.emgExecutingMap[refid];
        loadEmergencyAdmin(false);
        refreshAllData(false);
      }
    }
    
    async function massRetryEmergency() {
      const pendings = (window.rawAdminEmergencyList || []).filter(x => String(x.status).toUpperCase() === 'PENDING');
      if (!pendings.length) return toast('info', 'Tidak Ada Antrean', 'Semua pesanan darurat sudah memiliki status akhir.');
      if (!confirm('Mulai Hit Ulang (Retry) massal untuk ' + pendings.length + ' transaksi PENDING ke server pusat?')) return;
      const btn = $('btnMassRetryEmergency');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menembak 0/' + pendings.length; }
      let successCount = 0;
      for (let i = 0; i < pendings.length; i++) {
        const ref = pendings[i].ref_id;
        try {
          const tok = (S.currentUser && S.currentUser.session_token) ? S.currentUser.session_token : '';
          const res = await fetch((window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/emergency_api.php?action=action_retry&session_token=' + encodeURIComponent(tok), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Session-Token': tok, 'X-SESSION-TOKEN': tok },
            body: JSON.stringify({ action: 'action_retry', ref_id: ref, session_token: tok })
          });
    
          const json = await res.json();
          if (json.status && json.trx_status === 'BERHASIL') successCount++;
        } catch(e) {}
        if (btn) btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menembak ' + (i + 1) + '/' + pendings.length;
        await new Promise(r => setTimeout(r, 400));
      }
      if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-arrows-rotate"></i> Hit Ulang Semua Pending'; }
      toast('success', 'Hit Ulang Selesai', successCount + ' dari ' + pendings.length + ' transaksi berhasil diproses.');
      loadEmergencyAdmin(false);
      refreshAllData(false);
    }
    
    async function manualUpdateEmergency(refid, newStatus) {
      if (!S.currentUser) return;
      let snVal = '';
      let noteVal = '';
      if (newStatus === 'BERHASIL') {
        snVal = prompt('Masukkan nomor SN resmi transaksi ' + refid + ':', 'SN-MANUAL-' + Date.now());
        if (snVal === null) return;
      } else {
        noteVal = prompt('Masukkan alasan pembatalan (Saldo Rp akan otomatis dikembalikan ke dompet mitra):', 'Dibatalkan oleh Admin (Stok Pusat Kosong)');
        if (noteVal === null) return;
      }
      const tok = S.currentUser.session_token || '';
      try {
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/emergency_api.php?action=action_update&session_token=' + encodeURIComponent(tok);
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Session-Token': tok, 'X-SESSION-TOKEN': tok },
          body: JSON.stringify({
            action: 'action_update',
            ref_id: refid,
            status: newStatus,
            sn: snVal,
            note: noteVal,
            session_token: tok
          })
        });
        const data = await res.json();
        toast(data.status ? 'success' : 'error', 'Pembaruan Antrean', data.message || 'Status berhasil disimpan');
        audit('MANUAL_UPDATE_EMERGENCY', refid + ' → ' + newStatus);
    
        loadEmergencyAdmin(false);
        refreshAllData(false);
      } catch(e) {
        toast('error', 'Gagal', e.message);
      }
    }
    
    
    // ================== PENGATURAN ==================
    
    // --- RUNNING TEXT ADMIN HANDLERS ---
    async function loadRunningTextAdmin() {
      try {
        const res = await apiCall('get_running_text');
        if (res.status && res.data) {
          const d = res.data;
          if ($('rtEnabled')) $('rtEnabled').checked = d.enabled !== false;
          if ($('rtLine1')) $('rtLine1').value = d.line1 || '';
          if ($('rtLine2')) $('rtLine2').value = d.line2 || '';
          if ($('rtColorMode')) $('rtColorMode').value = d.color_mode || 'rainbow';
          if ($('rtTextColor')) $('rtTextColor').value = d.text_color || '#38bdf8';
          if ($('rtTextColorHex')) $('rtTextColorHex').value = d.text_color || '#38bdf8';
          if ($('rtAnimation')) $('rtAnimation').value = d.animation || 'scroll_left';
          if ($('rtSpeed')) $('rtSpeed').value = d.speed || 16;
          if ($('rtSpeedValTxt')) $('rtSpeedValTxt').innerText = (d.speed || 16) + ' Detik';
          updateRunningTextPreview();
        }
      } catch (e) {}
    }
    
    function updateRunningTextPreview() {
      const enabled = $('rtEnabled') ? $('rtEnabled').checked : true;
      const l1 = ($('rtLine1') ? $('rtLine1').value : '') || 'Selamat datang di dompul.shop - Solusi H2H Terpercaya';
      const l2 = $('rtLine2') ? $('rtLine2').value.trim() : '';
      const colorMode = $('rtColorMode') ? $('rtColorMode').value : 'rainbow';
      const textColor = $('rtTextColor') ? $('rtTextColor').value : '#38bdf8';
      const anim = $('rtAnimation') ? $('rtAnimation').value : 'scroll_left';
      const speed = $('rtSpeed') ? $('rtSpeed').value : 16;
    
      if ($('rtSolidColorWrap')) $('rtSolidColorWrap').style.display = (colorMode === 'solid') ? 'block' : 'none';
      if ($('rtPreviewStatusBadge')) {
        $('rtPreviewStatusBadge').className = enabled ? 'badge badge-success' : 'badge badge-fail';
        $('rtPreviewStatusBadge').innerText = enabled ? 'AKTIF' : 'NONAKTIF';
      }
      if ($('rtPrevLine1')) $('rtPrevLine1').innerText = l1;
      if ($('rtPrevLine2')) {
        $('rtPrevLine2').innerText = l2;
        $('rtPrevLine2').style.display = l2 ? 'block' : 'none';
      }
      const content = $('rtPreviewContent');
      if (content) {
        content.className = 'rt-ticker-content ' + (anim === 'scroll_right' ? 'rt-anim-scroll-right' : (anim === 'pulse' ? 'rt-anim-pulse' : (anim === 'bounce' ? 'rt-anim-bounce' : 'rt-anim-scroll-left')));
        if (colorMode === 'rainbow') {
          content.classList.add('rt-rainbow-text');
          content.style.color = '';
        } else {
          content.classList.remove('rt-rainbow-text');
          content.style.color = textColor;
        }
        content.style.setProperty('--rt-speed', speed + 's');
      }
    }
    
    async function saveRunningTextAdmin() {
      const payload = {
        enabled: $('rtEnabled').checked,
        line1: $('rtLine1').value.trim(),
        line2: $('rtLine2').value.trim(),
        color_mode: $('rtColorMode').value,
        text_color: $('rtTextColor').value,
        animation: $('rtAnimation').value,
        speed: parseInt($('rtSpeed').value || 16)
      };
      try {
        const res = await apiCall('save_running_text', payload);
        toast(res.status ? 'success' : 'error', 'Running Text', res.message || 'Berhasil disimpan');
        audit('SET_RUNNING_TEXT', 'anim: ' + payload.animation + ', mode: ' + payload.color_mode);
      } catch (e) { toast('error', 'Gagal', e.message); }
    }
    
    // --- METODE TOPUP & BIAYA ADMIN HANDLERS (MULTI-QRIS / MULTI-BANK / KASIR / DIRECT PAY) ---
    let paymentMethodsList = [];
    let topupGeneralCfgCache = {};
    
    async function loadPaymentMethodsAdmin() {
      await loadTopupConfigAdmin();
      try {
        const res = await apiCall('get_payment_methods', {}, true);
        if (res && res.status && res.data) {
          paymentMethodsList = Object.entries(res.data).map(([k, m]) => Object.assign({ id: m.id || k, type: m.type || (k.startsWith('qris') ? 'qris' : 'bank'), enabled: m.enabled !== false, title: m.title || k.toUpperCase(), fee: m.fee || '0', qris_static: m.qris_static || '', nomor_rekening: m.nomor_rekening || '', atas_nama: m.atas_nama || '', desc: m.desc || '' }, m));
          renderPaymentMethodsBuilder();
          updateDefaultQrisDropdown();
        }
      } catch (e) {}
    }
    
    async function loadTopupConfigAdmin() {
      try {
        const res = await apiCall('get_topup_config', {}, true);
        if (res && res.status && res.data) {
          const c = res.data;
          topupGeneralCfgCache = c;
          if ($('cfgMinTopup')) $('cfgMinTopup').value = c.min_topup || 20000;
          if ($('cfgIndoPayAutoClaim')) $('cfgIndoPayAutoClaim').checked = c.indopay_auto_claim !== false;
          if ($('cfgTopupInfoMsg')) $('cfgTopupInfoMsg').value = c.info_message || '';
          const k = c.kasir_qris || {};
          if ($('cfgKasirEnabled')) $('cfgKasirEnabled').checked = k.enabled !== false;
          if ($('cfgKasirTitle')) $('cfgKasirTitle').value = k.title || 'QRIS Kasir Toko';
          if ($('cfgKasirFee')) $('cfgKasirFee').value = k.fee || '0';
          if ($('cfgKasirQrisStatic')) $('cfgKasirQrisStatic').value = k.qris_static || '';
          const dp = c.direct_pay || {};
          if ($('cfgDirectPayEnabled')) $('cfgDirectPayEnabled').checked = dp.enabled !== false;
          if ($('cfgDirectPayQrisFee')) $('cfgDirectPayQrisFee').value = dp.qris_fee || '0';
          if ($('cfgDirectPayBankFee')) $('cfgDirectPayBankFee').value = dp.bank_fee || '0';
          updateDefaultQrisDropdown(dp.default_qris_id || '');
        }
      } catch (e) {}
    }
    
    function updateDefaultQrisDropdown(preferredId) {
      const sel = $('cfgDirectPayDefaultQris');
      if (!sel) return;
      const curVal = preferredId || sel.value || (topupGeneralCfgCache.direct_pay ? topupGeneralCfgCache.direct_pay.default_qris_id : '');
      const qrisItems = paymentMethodsList.filter(m => m.type === 'qris');
      if (!qrisItems.length) {
        sel.innerHTML = '<option value="">-- Belum ada metode QRIS --</option>';
        return;
      }
      sel.innerHTML = qrisItems.map(m => `<option value="${esc(m.id)}" ${m.id === curVal ? 'selected' : ''}>${esc(m.title || m.id)} (${m.enabled ? 'Aktif' : 'Nonaktif'})</option>`).join('');
    }
    
    function renderPaymentMethodsBuilder() {
      const box = $('pmDynamicList');
      if (!box) return;
      if (!paymentMethodsList.length) {
        box.innerHTML = '<div class="empty" style="grid-column:1/-1;"><i class="fas fa-credit-card"></i>Belum ada metode pembayaran. Klik tombol + Tambah di atas.</div>';
        return;
      }
      box.innerHTML = paymentMethodsList.map((m, idx) => {
        const isQris = (m.type === 'qris');
        const borderCol = isQris ? '#93c5fd' : (m.type === 'ewallet' ? '#6ee7b7' : '#fcd34d');
        const ico = isQris ? 'fa-qrcode text-blue' : (m.type === 'ewallet' ? 'fa-wallet text-success' : 'fa-building-columns text-warn');
        return `<div style="background:#f8fafc; border:1.5px solid ${borderCol}; border-radius:14px; padding:14px;">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
            <b style="font-size:12px; color:#00174f;"><i class="fas ${ico}"></i> #${idx + 1} ${esc((m.type || 'bank').toUpperCase())} &mdash; ${esc(m.title || m.id)}</b>
            <div style="display:flex; align-items:center; gap:8px;">
              <label class="switch" style="margin:0;"><input type="checkbox" ${m.enabled ? 'checked' : ''} onchange="paymentMethodsList[${idx}].enabled=this.checked; updateDefaultQrisDropdown();"><span class="slider"></span></label>
              <button type="button" class="btn btn-danger btn-sm" onclick="removePaymentMethodItem(${idx})" title="Hapus metode"><i class="fas fa-trash"></i></button>
            </div>
          </div>
          <div class="grid grid-2" style="gap:8px;">
            <div class="form-group"><label>Nama / Judul Tampilan</label><input type="text" value="${esc(m.title || '')}" oninput="paymentMethodsList[${idx}].title=this.value; updateDefaultQrisDropdown();"></div>
            <div class="form-group"><label>Biaya Admin (0 / Rp / %)</label><input type="text" value="${esc(m.fee || '0')}" placeholder="0 atau 2000 atau 0.6%" oninput="paymentMethodsList[${idx}].fee=this.value" style="font-weight:800; color:#059669;"></div>
          </div>
          ${isQris
            ? `<div class="form-group" style="margin-bottom:6px;"><label>Payload QRIS Statis EMVCo</label><textarea rows="3" style="font-size:10px; font-family:monospace;" oninput="paymentMethodsList[${idx}].qris_static=this.value">${esc(m.qris_static || '')}</textarea></div>`
            : `<div class="grid grid-2" style="gap:8px;"><div class="form-group" style="margin-bottom:6px;"><label>Nomor Rekening / Akun</label><input type="text" value="${esc(m.nomor_rekening || '')}" oninput="paymentMethodsList[${idx}].nomor_rekening=this.value" class="mono"></div><div class="form-group" style="margin-bottom:6px;"><label>Atas Nama</label><input type="text" value="${esc(m.atas_nama || '')}" oninput="paymentMethodsList[${idx}].atas_nama=this.value"></div></div>`}
          <div class="form-group" style="margin-bottom:0;"><label>Keterangan Singkat (Opsional)</label><input type="text" value="${esc(m.desc || '')}" oninput="paymentMethodsList[${idx}].desc=this.value" placeholder="Info tampil di bawah nama metode"></div>
        </div>`;
      }).join('');
    }
    
    function addPaymentMethodItem(type) {
      const id = type + '_' + Date.now().toString().slice(-5);
      const defTitle = type === 'qris' ? ('QRIS ' + (paymentMethodsList.filter(x => x.type === 'qris').length + 1)) : (type === 'ewallet' ? 'Transfer E-Wallet' : 'Transfer Bank');
      paymentMethodsList.push({ id, type, enabled: true, title: defTitle, fee: '0', qris_static: '', nomor_rekening: '', atas_nama: '', desc: '' });
      renderPaymentMethodsBuilder();
      updateDefaultQrisDropdown();
    }
    
    function removePaymentMethodItem(idx) {
      if (paymentMethodsList.length <= 1) return toast('warn', 'Minimal 1 Metode', 'Harus menyisakan minimal 1 metode pembayaran.');
      paymentMethodsList.splice(idx, 1);
      renderPaymentMethodsBuilder();
      updateDefaultQrisDropdown();
    }
    
    async function saveTopupConfigAdmin() {
      const payload = {
        session_token: S.currentUser.session_token,
        min_topup: parseInt(($('cfgMinTopup') ? $('cfgMinTopup').value : 20000) || 20000, 10),
        indopay_auto_claim: $('cfgIndoPayAutoClaim') ? $('cfgIndoPayAutoClaim').checked : true,
        info_message: $('cfgTopupInfoMsg') ? $('cfgTopupInfoMsg').value : '',
        kasir_qris: {
          enabled: $('cfgKasirEnabled') ? $('cfgKasirEnabled').checked : true,
          title: ($('cfgKasirTitle') ? $('cfgKasirTitle').value : 'QRIS Kasir Toko').trim(),
          fee: ($('cfgKasirFee') ? $('cfgKasirFee').value : '0').trim(),
          qris_static: ($('cfgKasirQrisStatic') ? $('cfgKasirQrisStatic').value : '').trim()
        },
        direct_pay: {
          enabled: $('cfgDirectPayEnabled') ? $('cfgDirectPayEnabled').checked : true,
          default_qris_id: $('cfgDirectPayDefaultQris') ? $('cfgDirectPayDefaultQris').value : '',
          qris_fee: ($('cfgDirectPayQrisFee') ? $('cfgDirectPayQrisFee').value : '0').trim(),
          bank_fee: ($('cfgDirectPayBankFee') ? $('cfgDirectPayBankFee').value : '0').trim()
        }
      };
      try {
        const res = await apiCall('save_topup_config', payload, true);
        toast(res.status ? 'success' : 'error', 'Pengaturan Topup', res.message || 'Konfigurasi disimpan');
        audit('SET_TOPUP_CONFIG', 'Min:' + payload.min_topup + ', KasirFee:' + payload.kasir_qris.fee + ', DP_QRIS:' + payload.direct_pay.qris_fee);
        loadTopupConfigAdmin();
      } catch (e) { toast('error', 'Gagal', e.message); }
    }
    
    async function savePaymentMethodsAdmin() {
      if (!paymentMethodsList.length) return toast('warn', 'Kosong', 'Tambahkan minimal 1 metode pembayaran.');
      const methodsObj = {};
      const defQris = $('cfgDirectPayDefaultQris') ? $('cfgDirectPayDefaultQris').value : '';
      paymentMethodsList.forEach((m, idx) => {
        const k = String(m.id || (m.type + '_' + (idx + 1))).replace(/[^a-zA-Z0-9_\-]/g, '_');
        methodsObj[k] = {
          id: k,
          type: m.type || 'bank',
          enabled: !!m.enabled,
          is_default_qris: (m.type === 'qris' && k === defQris),
          title: String(m.title || k).trim(),
          fee: String(m.fee || '0').trim() || '0',
          qris_static: String(m.qris_static || '').trim(),
          nomor_rekening: String(m.nomor_rekening || '').trim(),
          atas_nama: String(m.atas_nama || '').trim(),
          desc: String(m.desc || '').trim()
        };
      });
      try {
        const res = await apiCall('save_payment_methods', { methods: methodsObj }, true);
        toast(res.status ? 'success' : 'error', 'Metode Pembayaran', res.message || 'Semua metode pembayaran tersimpan');
        audit('SET_PAYMENT_METHODS', Object.keys(methodsObj).length + ' metode disimpan');
        await loadPaymentMethodsAdmin();
      } catch (e) { toast('error', 'Gagal', e.message); }
    }
    
    // --- NOTIFIKASI STOK TELEGRAM ADMIN HANDLERS ---
    async function loadNotifStokAdmin(showToast) {
      if (showToast) toast('info', 'Memuat Konfigurasi', 'Mengambil data notifikasi stok...');
      try {
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'notifstok/cron.php';
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'get_config', session_token: (S.currentUser && S.currentUser.session_token) ? S.currentUser.session_token : '', _t: Date.now() })
        });
        const json = await res.json();
        if (json && json.status && json.data) {
          const d = json.data;
          if ($('nsEnabled')) $('nsEnabled').checked = d.enabled !== false;
          if ($('nsApiKey')) $('nsApiKey').value = d.api_key || '';
          if ($('nsBotToken')) $('nsBotToken').value = d.bot_token || '';
          if ($('nsChatId')) $('nsChatId').value = d.chat_id || '';
          if ($('nsTopicId')) $('nsTopicId').value = d.topic_id || '';
          if ($('nsMinIncrease')) $('nsMinIncrease').value = d.min_stock_increase || 1;
          if ($('nsTeleLink')) $('nsTeleLink').value = d.telegram_button_link || 'https://t.me/dt17store';
          if ($('nsInlineBtn')) $('nsInlineBtn').checked = d.inline_button_enabled !== false;
          if ($('nsSilentNight')) $('nsSilentNight').checked = !!d.silent_night;
          if ($('nsFcmEnabled')) $('nsFcmEnabled').checked = d.fcm_enabled !== false;
          if ($('nsFcmTopic')) $('nsFcmTopic').value = d.fcm_topic || 'stok_xla';
          if ($('nsFcmSaPath')) $('nsFcmSaPath').value = d.fcm_sa_path || '../data_private/fb_svc_accoun_dompul.json';
    
          if ($('nsTemplate')) $('nsTemplate').value = d.preset_template || "🔔 STOK BARU TERSEDIA!\n\n📌 AKRAB (XLA):\n{items}\n\n⏰ Update: {waktu} WIB";
          
          // Tampilkan status kartu indikator
          if ($('nsStatusBadge')) {
            $('nsStatusBadge').innerText = d.enabled ? 'AKTIF' : 'NONAKTIF';
            $('nsStatusBadge').className = d.enabled ? 'text-success' : 'text-danger';
          }
          if ($('nsLastHitTxt')) $('nsLastHitTxt').innerText = d.last_hit_text || '-';
          if ($('nsLastPushTxt')) $('nsLastPushTxt').innerText = d.last_push_text || '-';
          if ($('nsMinTriggerTxt')) $('nsMinTriggerTxt').innerText = '+' + (d.min_stock_increase || 1) + ' Stok';
    
          // Render Riwayat Log 10 Push
          const tbody = $('nsLogsTableBody');
          if (tbody) {
            const logs = Array.isArray(d.recent_logs) ? d.recent_logs : [];
            if (!logs.length) {
              tbody.innerHTML = '<tr><td colspan="5" class="empty"><i class="fas fa-inbox"></i> Belum ada riwayat push notifikasi</td></tr>';
            } else {
              tbody.innerHTML = logs.map(l => {
                const isOk = l.status === 'SUCCESS';
                return '<tr>' +
                  '<td><small>' + esc(l.time || '-') + '</small></td>' +
                  '<td><b class="text-blue">' + (l.count || 0) + ' produk</b></td>' +
                  '<td><small>' + esc(l.summary || '-') + '</small></td>' +
                  '<td><span class="badge ' + (isOk ? 'badge-success' : 'badge-fail') + '">' + esc(l.status) + '</span></td>' +
                  '<td><small style="color:#64748b;">' + esc(l.response || '-') + '</small></td>' +
                '</tr>';
              }).join('');
            }
          }
          if (showToast) toast('success', 'Konfigurasi Dimuat', 'Pengaturan notif stok berhasil diperbarui');
        }
      } catch (e) {
        toast('error', 'Gagal Memuat', e.message);
      }
    }
    
    async function saveNotifStokAdmin() {
      const payload = {
        enabled: $('nsEnabled') ? $('nsEnabled').checked : true,
        api_key: $('nsApiKey') ? $('nsApiKey').value.trim() : '',
        bot_token: $('nsBotToken') ? $('nsBotToken').value.trim() : '',
        chat_id: $('nsChatId') ? $('nsChatId').value.trim() : '',
        topic_id: $('nsTopicId') ? $('nsTopicId').value.trim() : '',
        min_stock_increase: parseInt(($('nsMinIncrease') ? $('nsMinIncrease').value : 1) || 1),
        telegram_button_link: $('nsTeleLink') ? $('nsTeleLink').value.trim() : 'https://t.me/dt17store',
        inline_button_enabled: $('nsInlineBtn') ? $('nsInlineBtn').checked : true,
        silent_night: $('nsSilentNight') ? $('nsSilentNight').checked : false,
        fcm_enabled: $('nsFcmEnabled') ? $('nsFcmEnabled').checked : true,
        fcm_topic: $('nsFcmTopic') ? ($('nsFcmTopic').value.trim() || 'stok_xla') : 'stok_xla',
        fcm_sa_path: $('nsFcmSaPath') ? ($('nsFcmSaPath').value.trim() || '../data_private/fb_svc_accoun_dompul.json') : '../data_private/fb_svc_accoun_dompul.json',
    
        preset_template: $('nsTemplate') ? $('nsTemplate').value : '',
        web_button_url: 'https://dompul.shop'
    
      };
      try {
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'notifstok/cron.php';
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(Object.assign({ action: 'save_config', session_token: (S.currentUser && S.currentUser.session_token) ? S.currentUser.session_token : '' }, payload))
        });
        const json = await res.json();
        toast(json.status ? 'success' : 'error', 'Notif Stok', json.message || 'Pengaturan disimpan');
        audit('SET_NOTIF_STOK', 'Bot: ' + (payload.chat_id || '-') + ', Min: +' + payload.min_stock_increase);
        loadNotifStokAdmin(false);
      } catch (e) {
        toast('error', 'Gagal Menyimpan', e.message);
      }
    }
    
    async function testNotifStokAdmin() {
      toast('info', 'Mengirim Uji Coba', 'Mencoba mengirimkan sampel notifikasi ke bot Telegram...');
      try {
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'notifstok/cron.php';
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'cron', test: 1, session_token: (S.currentUser && S.currentUser.session_token) ? S.currentUser.session_token : '' })
        });
        const json = await res.json();
        toast(json.status ? 'success' : 'error', json.status ? 'Tes Berhasil' : 'Tes Gagal', json.message);
        audit('TEST_NOTIF_STOK', json.message);
        loadNotifStokAdmin(false);
      } catch (e) {
        toast('error', 'Koneksi Gagal', e.message);
      }
    
    }
    
    // --- INDOPAY & TELEGRAM WEBHOOK ADMIN HANDLERS ---
    async function loadIndoPayConfigAdmin(showToast = false) {
      const stEl = $('indoPayCfgStatus');
      try {
        const res = await apiCall('get_indopay_config');
        if (res && res.status && res.data) {
          const uid = String(res.data.uid || '').trim();
          const key = String(res.data.api_key || '').trim();
          if ($('indoPayUid')) $('indoPayUid').value = uid;
          if ($('indoPayApiKey')) $('indoPayApiKey').value = key;
          if (stEl) {
            stEl.innerHTML = (uid && key)
              ? '<span class="text-success"><i class="fas fa-circle-check"></i> Terkonfigurasi di system_config.json (UID: <b class="mono">' + esc(uid) + '</b>)</span>'
              : '<span class="text-warn"><i class="fas fa-triangle-exclamation"></i> Belum tersimpan di system_config.json (menggunakan default sistem). Isi lalu klik Simpan.</span>';
          }
          if (showToast) toast('success', 'IndoPay', 'Kredensial IndoPay dimuat');
        } else if (stEl) {
          stEl.innerHTML = '<span class="text-warn"><i class="fas fa-info-circle"></i> ' + esc((res && res.message) || 'Kredensial belum tersimpan di server') + '</span>';
        }
      } catch (e) {
        if (stEl) stEl.innerHTML = '<span class="text-danger"><i class="fas fa-circle-xmark"></i> Gagal memuat: ' + esc(e.message) + '</span>';
      }
    }
    
    async function saveIndoPayConfigAdmin() {
      const uid = ($('indoPayUid') ? $('indoPayUid').value : '').trim();
      const apiKey = ($('indoPayApiKey') ? $('indoPayApiKey').value : '').trim();
      if (!uid || !apiKey) {
        toast('warn', 'Data Kurang', 'IndoPay UID dan API Key wajib diisi!');
        return;
      }
      const btn = $('btnSaveIndoPayCfg');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...'; }
      try {
        const res = await apiCall('save_indopay_config', { uid, api_key: apiKey });
        toast(res && res.status ? 'success' : 'error', 'IndoPay', (res && res.message) || 'Kredensial tersimpan');
        if (res && res.status) {
          audit('SET_INDOPAY', 'UID: ' + uid);
          await loadIndoPayConfigAdmin(false);
        }
      } catch (e) {
        toast('error', 'Gagal', e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-floppy-disk"></i> Simpan Kredensial IndoPay'; }
      }
    }
    
    async function loadTelegramConfigAdmin() {
      try {
        const res = await apiCall('get_telegram_config');
        if (res.status && res.data) {
          if ($('teleBotToken')) $('teleBotToken').value = res.data.bot_token || '';
          if ($('teleChatId')) $('teleChatId').value = res.data.chat_id || '';
          if ($('teleTopicId')) $('teleTopicId').value = res.data.topic_id || '';
          if ($('teleAdminUserIds')) $('teleAdminUserIds').value = res.data.admin_user_ids || '';
    
        }
      } catch (e) {}
    }
    
    async function saveTelegramConfigAdmin() {
      const bot_token = $('teleBotToken').value.trim();
      const chat_id = $('teleChatId').value.trim();
      const topic_id = $('teleTopicId').value.trim();
      const admin_user_ids = $('teleAdminUserIds') ? $('teleAdminUserIds').value.trim() : '';
      try {
        const res = await apiCall('save_telegram_config', { bot_token, chat_id, topic_id, admin_user_ids });
        toast(res.status ? 'success' : 'error', 'Telegram Bot', res.message || 'Pengaturan tersimpan');
        audit('SET_TELEGRAM_CFG', 'chat: ' + chat_id + (topic_id ? ' topic: ' + topic_id : '') + (admin_user_ids ? ' admin_ids: ' + admin_user_ids : ''));
    
      } catch (e) { toast('error', 'Gagal', e.message); }
    }
    
    async function setTelegramWebhookAdmin() {
      const pre = $('teleWebhookLog');
      if (pre) { pre.style.display = 'block'; pre.innerText = 'Mengaitkan webhook ke systele.php...'; }
      try {
        const res = await apiCall('set_telegram_webhook');
        if (pre) pre.innerText = JSON.stringify(res, null, 2);
        toast(res.status ? 'success' : 'error', 'Webhook Telegram', res.message);
        audit('SET_TELE_WEBHOOK', res.message);
      } catch (e) {
        if (pre) pre.innerText = 'Error: ' + e.message;
        toast('error', 'Gagal', e.message);
      }
    }
    
    async function deleteTelegramWebhookAdmin() {
      const pre = $('teleWebhookLog');
      if (pre) { pre.style.display = 'block'; pre.innerText = 'Memutuskan kaitan webhook Telegram...'; }
      try {
        const res = await apiCall('delete_telegram_webhook');
        if (pre) pre.innerText = JSON.stringify(res, null, 2);
        toast(res.status ? 'success' : 'error', 'Webhook Telegram', res.message);
        audit('DELETE_TELE_WEBHOOK', res.message);
      } catch (e) {
        if (pre) pre.innerText = 'Error: ' + e.message;
        toast('error', 'Gagal', e.message);
      }
    }
    
    async function checkTelegramWebhookAdmin() {
      const pre = $('teleWebhookLog');
      if (pre) { pre.style.display = 'block'; pre.innerText = 'Mengambil status webhook dari API Telegram...'; }
      try {
        const res = await apiCall('get_telegram_webhook_info');
        if (pre) pre.innerText = JSON.stringify(res, null, 2);
        toast('info', 'Status Webhook', 'Data webhook berhasil diambil');
      } catch (e) {
        if (pre) pre.innerText = 'Error: ' + e.message;
        toast('error', 'Gagal', e.message);
      }
    }
    
    function renderApiStatusForm() {
      ['api1','api2','api3','api4'].forEach(k => { const el = $('status' + k.charAt(0).toUpperCase() + k.slice(1)); if (el) el.checked = !!S.apiStatus[k]; });
    }
    async function saveApiStatusConfig() {
      const payload = {
        session_token: S.currentUser.session_token,
        api1: $('statusApi1').checked,
        api2: $('statusApi2').checked,
        api3: $('statusApi3') ? $('statusApi3').checked : true,
    
        api4: $('statusApi4').checked,
        maintenance: S.prefs.maintenance
      };
      S.apiStatus = { api1: payload.api1, api2: payload.api2, api3: payload.api3, api4: payload.api4 };
      try {
        const data = await apiCall('save_api_status', payload);
        toast(data.status ? 'success' : 'error', data.status ? 'Status API Disimpan' : 'Gagal', data.message);
        if (data.status) {
          audit('SET_API_STATUS', 'api1:' + payload.api1 + ' api2:' + payload.api2 + ' api4:' + payload.api4);
        }
      } catch (e) { toast('error', 'Kesalahan', e.message); }
    }
    
    async function loadHostApiConfigs() {
      try {
        const res = await apiCall('get_host_api_config');
        if (res.status && res.data) {
          const a1 = res.data.api1 || {};
          const a4 = res.data.api4 || {};
          if ($('api1KodeReseller')) $('api1KodeReseller').value = a1.kodereseller || '';
          if ($('api1Pin')) $('api1Pin').value = a1.pin || '';
          if ($('api1Password')) $('api1Password').value = a1.password || '';
          if ($('api1ApiKeyOld')) $('api1ApiKeyOld').value = a1.apiKeyOld || '';
          if ($('api1ApiKeyStatus')) $('api1ApiKeyStatus').value = a1.apiKeyStatus || '';
          if ($('api1BaseUrlNew')) $('api1BaseUrlNew').value = a1.baseUrlNew || '';
          if ($('api1BaseUrlOld')) $('api1BaseUrlOld').value = a1.baseUrlOld || '';
    
          const a2 = res.data.api2 || {};
          if ($('api2ApiKey')) $('api2ApiKey').value = a2.apiKey || a2.api_key || '';
          if ($('api2BaseUrl')) $('api2BaseUrl').value = a2.baseUrl || a2.base_url || 'https://end.kaje-store.com';
          const a3 = res.data.api3 || {};
          if ($('api3SecretKey')) $('api3SecretKey').value = a3.secret_key || a3.apiKey || '';
          if ($('api3BaseUrl')) $('api3BaseUrl').value = a3.baseUrl || 'https://api.ics-store.my.id/api/reseller';
    
    
          if ($('okMemberId')) $('okMemberId').value = a4.member_id || '';
          if ($('okPin')) $('okPin').value = a4.pin || '';
          if ($('okPassword')) $('okPassword').value = a4.password || '';
          if ($('okCatalogId')) $('okCatalogId').value = a4.catalog_id || '';
          if ($('okBaseUrl')) $('okBaseUrl').value = a4.baseUrl || '';
        }
        loadIndoPayConfigAdmin();
        loadApiMaintenanceConfig();
    
        loadTelegramConfigAdmin();
      } catch (e) {
        logMsg('WARN', 'CONFIG', 'Gagal memuat Kredensial Host: ' + e.message);
      }
    }
    
    async function loadOkeConnectConfig() {
      return loadHostApiConfigs();
    }
    
    async function saveApi1Config() {
      const payload = {
        api1: {
          kodereseller: $('api1KodeReseller').value.trim(),
          pin: $('api1Pin').value.trim(),
          password: $('api1Password').value.trim(),
          apiKeyOld: $('api1ApiKeyOld').value.trim(),
          apiKeyStatus: $('api1ApiKeyStatus').value.trim(),
          baseUrlNew: $('api1BaseUrlNew').value.trim(),
          baseUrlOld: $('api1BaseUrlOld').value.trim()
        }
      };
      try {
        const res = await apiCall('save_host_api_config', payload);
        toast(res.status ? 'success' : 'error', 'Server 1 (Akrab)', res.message || 'Kredensial disimpan ke apikeyhost.json');
        if (res.status) audit('SET_API1_CONFIG', 'Reseller: ' + payload.api1.kodereseller);
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    async function saveApi2Config() {
      const payload = {
        api2: {
          apiKey: $('api2ApiKey').value.trim(),
          baseUrl: $('api2BaseUrl').value.trim()
        }
      };
      try {
        const res = await apiCall('save_host_api_config', payload);
        toast(res.status ? 'success' : 'error', 'Server 2 (KaJe)', res.message || 'Kredensial disimpan ke apikeyhost.json');
        if (res.status) audit('SET_API2_CONFIG', 'API Key: ' + (payload.api2.apiKey.slice(0, 8) || '-') + '...');
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    async function fetchKajeBalanceAdmin(showToast = false) {
      if (showToast) {
        toast("info", "Mengecek Saldo KaJe...", "Menghubungi server KaJe Store...");
      }
      try {
        const endpoint = (window.location.pathname.includes("paneladmin") ? "../" : "") + "api/api2.php?action=balance&session_token=" + encodeURIComponent(S.currentUser ? S.currentUser.session_token : "") + "&_t=" + Date.now();
        const res = await fetch(endpoint, {
          headers: {
            "X-Session-Token": S.currentUser ? S.currentUser.session_token : "",
            "Content-Type": "application/json"
          }
        });
        const json = await res.json();
        if (json && json.status && json.data) {
          const d = json.data;
          const formatted = d.formatted || ("Rp " + Number(d.balance || 0).toLocaleString("id-ID"));
          const el = $("kpiKajeSaldo");
          if (el) el.innerText = formatted;
          if (showToast) toast("success", "Saldo KaJe Diperbarui", "Saldo: " + formatted);
          return d;
        } else if (showToast) {
          toast("error", "Gagal Memuat Saldo KaJe", (json && json.message) ? json.message : "Respon tidak valid");
        }
      } catch (e) {
        if (showToast) toast("error", "Koneksi KaJe Error", e.message);
      }
      return null;
    }
    
    async function checkKajeBalanceAdmin() {
      const data = await fetchKajeBalanceAdmin(true);
      if (data) {
        showJson("Saldo KaJe Store (Upstream)", data);
      }
    }
    
    async function fetchIcsBalanceAdmin(showToast = false) {
      if (showToast) {
        toast("info", "Mengecek Saldo ICS...", "Menghubungi server ICS Store...");
      }
      try {
        const endpoint = (window.location.pathname.includes("paneladmin") ? "../" : "") + "api/api3.php?action=profile&session_token=" + encodeURIComponent(S.currentUser ? S.currentUser.session_token : "") + "&_t=" + Date.now();
        const res = await fetch(endpoint, {
          headers: {
            "X-Session-Token": S.currentUser ? S.currentUser.session_token : "",
            "Content-Type": "application/json"
          }
        });
        const json = await res.json();
        if (json && (json.status || json.success) && json.data) {
          const d = json.data;
          const formatted = d.formatted || ("Rp " + Number(d.operational_balance || d.balance || 0).toLocaleString("id-ID"));
          const el = $("kpiIcsSaldo");
          if (el) el.innerText = formatted;
          if (showToast) toast("success", "Saldo ICS Diperbarui", "Saldo: " + formatted);
          return d;
        } else if (showToast) {
          toast("error", "Gagal Memuat Saldo ICS", (json && json.message) ? json.message : "Respon tidak valid");
        }
      } catch (e) {
        if (showToast) toast("error", "Koneksi ICS Error", e.message);
      }
      return null;
    }
    
    async function checkIcsBalanceAdmin() {
      const data = await fetchIcsBalanceAdmin(true);
      if (data) {
        showJson("Saldo ICS Store (Upstream)", data);
      }
    }
    
    async function saveApi3Config() {
      const payload = {
        api3: {
          secret_key: $('api3SecretKey').value.trim(),
          baseUrl: $('api3BaseUrl').value.trim()
        }
      };
      try {
        const res = await apiCall('save_host_api_config', payload);
        toast(res.status ? 'success' : 'error', 'Server 3 (ICS)', res.message || 'Kredensial disimpan ke apikeyhost.json');
        if (res.status) audit('SET_API3_CONFIG', 'Base: ' + payload.api3.baseUrl);
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    async function saveOkeConnectConfig() {
      const payload = {
        api4: {
          member_id: $('okMemberId').value.trim(),
          pin: $('okPin').value.trim(),
          password: $('okPassword').value.trim(),
          catalog_id: ($('okCatalogId') ? $('okCatalogId').value.trim() : '905ccd028329b0a'),
          baseUrl: ($('okBaseUrl') ? $('okBaseUrl').value.trim() : 'https://h2h.okeconnect.com/trx')
        }
      };
      try {
        const res = await apiCall('save_host_api_config', payload);
        toast(res.status ? 'success' : 'error', 'Server 4 (PPOB)', res.message || 'Kredensial disimpan ke apikeyhost.json');
        if (res.status) audit('SET_API4_CONFIG', 'Member: ' + payload.api4.member_id);
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    function renderTabRefreshSettings() {
      const container = $('menuRefreshConfigContainer');
      if (!container) return;
      const buttons = document.querySelectorAll('#tabNav .tab-btn');
      if (!buttons.length) return;
      S.prefs.tabRefresh = S.prefs.tabRefresh || {};
      let html = '';
      buttons.forEach(btn => {
        const tabKey = btn.dataset.tab;
        if (!tabKey) return;
        const textLabel = btn.innerText.replace(/[0-9]/g, '').trim() || tabKey;
        const iconEl = btn.querySelector('i');
        const iconClass = iconEl ? iconEl.className : 'fas fa-circle-notch';
        const curVal = S.prefs.tabRefresh[tabKey] !== undefined ? S.prefs.tabRefresh[tabKey] : (S.prefs.autoRefresh || 10);
        html += '<div style="display:flex; justify-content:space-between; align-items:center; gap:10px; background:#ffffff; border:1px solid #bfdbfe; border-radius:8px; padding:6px 10px;">' +
          '<span style="font-size:11px; font-weight:700; color:#00174f; display:flex; align-items:center; gap:6px;"><i class="' + esc(iconClass) + '" style="color:#002dbb;"></i> ' + esc(textLabel) + '</span>' +
          '<div style="display:flex; align-items:center; gap:6px;">' +
            '<input type="number" id="tr_tab_' + esc(tabKey) + '" min="0" max="600" value="' + esc(curVal) + '" style="width:72px; padding:4px 6px; font-size:11px; text-align:center; font-weight:700;">' +
            '<span style="font-size:10px; color:var(--text-sub);">detik</span>' +
          '</div></div>';
      });
      container.innerHTML = html;
    }
    
    function restartTabAutoRefresh(tabKey) {
      if (tabRefreshTimer) { clearInterval(tabRefreshTimer); tabRefreshTimer = null; }
      tabKey = tabKey || currentActiveTab;
      const liveOnlyTabs = ['preorder', 'emergency', 'livechat', 'virtualprod', 'audit'];
      if (!liveOnlyTabs.includes(tabKey)) return;
      S.prefs.tabRefresh = S.prefs.tabRefresh || {};
      const sec = S.prefs.tabRefresh[tabKey] !== undefined ? parseInt(S.prefs.tabRefresh[tabKey]) : parseInt(S.prefs.autoRefresh || 10);
      if (sec > 0) {
        tabRefreshTimer = setInterval(() => {
          if (!S.currentUser || document.hidden || isPaUserBusyEditing()) return;
          if (tabKey === 'preorder') loadAdminPreorders(false);
          else if (tabKey === 'emergency') loadEmergencyAdmin(false);
          else if (tabKey === 'audit') { if (S.audit) loadAuditData(false); }
          else if (tabKey === 'virtualprod') loadVirtualProductsAdmin(false);
          else if (tabKey === 'livechat') { loadAdminLivechatList(false); if (window.lcAdminActiveUid) openAdminLivechatThread(window.lcAdminActiveUid, false); }
        }, Math.max(5, sec) * 1000);
      }
    }
    
    function startKhfyAutoRefresh() {
      if (khfyRefreshTimer) clearInterval(khfyRefreshTimer);
      const sec = parseInt(S.prefs.khfyRefresh || 30);
      if (sec > 0) {
        khfyRefreshTimer = setInterval(() => {
          if (S.currentUser) fetchKhfyProfile(false);
        }, sec * 1000);
      }
    }
    
    function loadPrefs() {
      try { Object.assign(S.prefs, JSON.parse(localStorage.getItem(LS.prefs) || '{}')); } catch (e) {}
      S.lockPin = localStorage.getItem(LS.pin) || '1234';
        S.prefs.tabRefresh = S.prefs.tabRefresh || {};
      S.prefs.perPage = S.prefs.perPage || 50;
    
      PER_PAGE = parseInt(S.prefs.perPage);
      if ($('setPerPage')) $('setPerPage').value = PER_PAGE;
      if ($('setKhfyRefreshInterval')) $('setKhfyRefreshInterval').value = S.prefs.khfyRefresh !== undefined ? S.prefs.khfyRefresh : 30;
      if ($('setRefreshInterval')) $('setRefreshInterval').value = S.prefs.autoRefresh !== undefined ? S.prefs.autoRefresh : 5;
      if ($('setAdminNotifSound')) $('setAdminNotifSound').checked = S.prefs.notifSound !== false;
      if ($('setAdminTopupVoice')) $('setAdminTopupVoice').checked = S.prefs.topupVoice !== false;
      paSyncNativeRefreshInterval();
    
      if ($('setStuckMinutes')) $('setStuckMinutes').value = S.prefs.stuckMinutes !== undefined ? S.prefs.stuckMinutes : 30;
      if ($('setTopupStaleMinutes')) $('setTopupStaleMinutes').value = S.prefs.topupStaleMinutes !== undefined ? S.prefs.topupStaleMinutes : 60;
      if ($('setLockPin')) $('setLockPin').value = '';
      if ($('setMaintenance')) $('setMaintenance').checked = !!S.prefs.maintenance;
      if ($('setAutoLock')) $('setAutoLock').checked = S.prefs.autoLock !== false;
      renderTabRefreshSettings();
      startKhfyAutoRefresh();
      startAutoRefresh();
      restartTabAutoRefresh(currentActiveTab);
    }
    
    function savePanelPreferences() {
      S.prefs.perPage = Math.max(5, parseInt(($('setPerPage') ? $('setPerPage').value : 50) || 50));
    
      PER_PAGE = S.prefs.perPage;
      S.prefs.khfyRefresh = Math.max(0, parseInt(($('setKhfyRefreshInterval') ? $('setKhfyRefreshInterval').value : 0) || 0));
      S.prefs.autoRefresh = Math.max(0, Math.min(300, parseInt(($('setRefreshInterval') ? $('setRefreshInterval').value : 0) || 0)));
      S.prefs.stuckMinutes = Math.max(0, Math.min(1440, parseInt(($('setStuckMinutes') ? $('setStuckMinutes').value : 0) || 0)));
      S.prefs.topupStaleMinutes = Math.max(0, Math.min(1440, parseInt(($('setTopupStaleMinutes') ? $('setTopupStaleMinutes').value : 0) || 0)));
      S.prefs.autoLock = $('setAutoLock') ? $('setAutoLock').checked : true;
    
      S.prefs.tabRefresh = S.prefs.tabRefresh || {};
      document.querySelectorAll('#tabNav .tab-btn').forEach(btn => {
        const key = btn.dataset.tab;
        if (key) {
          const inp = $('tr_tab_' + key);
          if (inp) S.prefs.tabRefresh[key] = Math.max(0, parseInt(inp.value || 0));
        }
      });
    
      const pin = $('setLockPin') ? $('setLockPin').value.trim() : '';
      if (pin) {
        if (!/^\d{4,6}$/.test(pin)) return toast('warn', 'PIN Tidak Valid', 'PIN harus 4-6 digit angka');
        S.lockPin = pin;
        localStorage.setItem(LS.pin, pin);
      }
      localStorage.setItem(LS.prefs, JSON.stringify(S.prefs));
      startKhfyAutoRefresh();
      startAutoRefresh();
      restartTabAutoRefresh(currentActiveTab);
      userPage = 1; trxPage = 1; topupPage = 1; auditPage = 1;
      renderAll();
      if ($('setAdminNotifSound')) S.prefs.notifSound = $('setAdminNotifSound').checked;
      if ($('setAdminTopupVoice')) S.prefs.topupVoice = $('setAdminTopupVoice').checked;
      localStorage.setItem(LS.prefs, JSON.stringify(S.prefs));
      paSyncNativeSession();
      paSyncNativeRefreshInterval();
    
      audit('SET_PREFERENSI', 'perPage:' + PER_PAGE + ', khfy:' + S.prefs.khfyRefresh + 's, stuck:' + S.prefs.stuckMinutes + 'm');
      toast('success', 'Preferensi Disimpan', 'Pengaturan berhasil diperbarui (nilai 0 = fitur dimatikan)');
    }
    async function setMaintenance(on) {
      S.prefs.maintenance = !!on;
      localStorage.setItem(LS.prefs, JSON.stringify(S.prefs));
      if ($('setMaintenance')) $('setMaintenance').checked = !!on;
      renderDashboard();
      try {
        await apiCall('save_api_status', {
          session_token: S.currentUser.session_token,
          api1: S.apiStatus.api1 !== false,
          api2: S.apiStatus.api2 !== false,
          api4: S.apiStatus.api4 !== false,
          maintenance: !!on
        });
      } catch(e) {}
      audit('MODE_MAINTENANCE', on ? 'AKTIF' : 'NONAKTIF');
      toast(on ? 'warn' : 'success', 'Mode Maintenance ' + (on ? 'Aktif' : 'Nonaktif'), on ? 'Banner & kunci sistem member diaktifkan' : 'Sistem kembali normal');
    }
    
    function toggleEditDedicatedFields(on) {
      const wrap = $('wrapEditDedicatedFields');
      if (wrap) wrap.style.display = on ? 'block' : 'none';
    }
    
    async function testUserKhfyConnection() {
      const reseller = ($('editApi1KodeReseller') ? $('editApi1KodeReseller').value.trim() : '');
      const pin = ($('editApi1Pin') ? $('editApi1Pin').value.trim() : '');
      const pass = ($('editApi1Password') ? $('editApi1Password').value.trim() : '');
      const statusEl = $('editKhfyTestStatus');
    
      if (!reseller || !pin || !pass) {
        toast('warn', 'Data KHFY Kurang', 'Kode Reseller, PIN, dan Password KHFY wajib diisi!');
        return;
      }
    
      if (statusEl) {
        statusEl.style.display = 'block';
        statusEl.innerHTML = '<span style="color:#002dbb; font-weight:700;"><i class="fas fa-spinner fa-spin"></i> Menghubungkan ke portal KHFY...</span>';
      }
    
      try {
        const res = await apiCall('admin_test_khfy_connection', {
          kodereseller: reseller,
          pin: pin,
          password: pass
        });
    
        if (res.status && res.data) {
          const d = res.data;
          if (statusEl) {
            if ($('editSaldoAkrab') && d.saldo_numeric !== undefined) { $('editSaldoAkrab').value = d.saldo_numeric; }
            statusEl.innerHTML = '<div style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; padding:6px 10px; color:#047857;"><i class="fas fa-circle-check"></i> <b>Koneksi Sukses!</b> Nama: ' + esc(d.username) + ' | Saldo KHFY: <b>' + esc(d.saldo) + '</b>' + (d.token ? '<br><small class="mono">Token Sesi: ' + esc(d.token) + '</small>' : '') + '</div>';
    
          }
          toast('success', 'Koneksi KHFY Berhasil', 'Akun terhubung. Saldo: ' + d.saldo);
        } else {
          if (statusEl) {
            statusEl.innerHTML = '<div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:6px 10px; color:#b91c1c;"><i class="fas fa-circle-xmark"></i> ' + esc(res.message || 'Login KHFY ditolak') + '</div>';
          }
          toast('error', 'Login KHFY Gagal', res.message || 'Kredensial salah');
        }
      } catch (e) {
        if (statusEl) {
          statusEl.innerHTML = '<div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:6px 10px; color:#b91c1c;"><i class="fas fa-triangle-exclamation"></i> ' + esc(e.message) + '</div>';
        }
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    
    async function changeOwnPassword() {
      const oldP = $('ownOldPass').value, newP = $('ownNewPass').value;
      if (!oldP || !newP) return toast('warn', 'Data Kurang', 'Isi password lama dan baru');
      if (newP.length < 6) return toast('warn', 'Password Lemah', 'Minimal 6 karakter');
      askConfirm('Ganti Password', 'Ganti password akun admin Anda sekarang?', async () => {
        try {
          const data = await apiCall('admin_edit_user', { session_token: S.currentUser.session_token, target_id: S.currentUser.id, username: S.currentUser.username, email: S.currentUser.email, nomorwa: S.currentUser.nomorwa, role: S.currentUser.role, saldo: S.currentUser.saldo, password: newP });
          if (data.status) { audit('GANTI_PASSWORD', 'akun sendiri'); toast('success', 'Password Diganti', data.message); }
          else toast('error', 'Gagal', data.message);
        } catch (e) { toast('error', 'Kesalahan', e.message); }
      });
    }
    function cleanPanelCache() {
      askConfirm('Bersihkan Cache Panel', 'Menghapus cache & preferensi panel (kecuali audit). Sesi login tetap aman.', () => {
        localStorage.removeItem(LS.prefs); localStorage.removeItem(LS.pin);
        Object.keys(localStorage).filter(k => k.startsWith('dt17_') && !k.startsWith('dt17_admin')).forEach(k => localStorage.removeItem(k));
        audit('BERSIH_CACHE', 'cache & preferensi direset');
        toast('success', 'Cache Dibersihkan', 'Preferensi kembali ke default. Muat ulang disarankan.');
        logMsg('OK', 'MAINTENANCE', 'Cache panel dibersihkan');
      });
    }
    function resetAllPanelData() {
      askConfirm('Reset Data Panel', 'Menghapus <b style="color:#fca5a5;">SEMUA</b> data panel di browser ini (sesi, audit, preferensi, PIN). Data di server tidak tersentuh. Lanjutkan?', () => {
        Object.keys(localStorage).filter(k => k.startsWith('dt17_')).forEach(k => localStorage.removeItem(k));
        toast('info', 'Panel Direset', 'Mengalihkan ke halaman login...');
        setTimeout(() => location.reload(), 1200);
      }, 'Reset Semua');
    }
    
    
    // ================== KEYBOARD SHORTCUT ==================
    document.addEventListener('keydown', e => {
      if (!S.currentUser || $('lockOverlay').style.display === 'flex') return;
      const tag = (document.activeElement || {}).tagName;
      const typing = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';
      if (e.key === '/' && !typing) { e.preventDefault(); const map = { dashboard: null, users: 'userSearch', trx: 'trxSearch', debug: 'logSearch', topup: 'topupSearch', settings: null }; const active = document.querySelector('.tab-btn.active'); const el = active && map[active.dataset.tab]; if (el && $(el)) $(el).focus(); }
      if ((e.key === 'r' || e.key === 'R') && !typing && !e.ctrlKey && !e.altKey) { e.preventDefault(); refreshAllData(true); }
      if (e.key.toLowerCase() === 'l' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); lockPanel(); }
    });
    
    // ===
    // ================== BOOT ==================
    // ================== SISTEM PROFIL & TOPUP KHFY ==================
    let khfyTicketTimerInterval = null;
    
    async function fetchKhfyProfile(showNotification) {
      fetchKajeBalanceAdmin(false);
      fetchIcsBalanceAdmin(false);
    
    
      if (showNotification) {
        const loadEl = $('khfyProfileLoading');
        if (loadEl) loadEl.style.display = 'block';
      }
      try {
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/khfy_profile.php?action=profile&_t=' + Date.now();
        const res = await fetch(endpoint);
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const json = await res.json();
        if (json && json.status && json.data) {
          const d = json.data;
          if (d.token) window.khfyCurrentToken = d.token;
          if ($('kpiKhfySaldo')) $('kpiKhfySaldo').innerText = d.saldo || 'Rp 0';
    
          if ($('khfyUsername')) $('khfyUsername').innerText = d.username || '-';
          if ($('khfyKodeReseller')) $('khfyKodeReseller').innerText = d.kodereseller || '-';
          if ($('khfySaldoVal')) $('khfySaldoVal').innerText = d.saldo || 'Rp 0';
          if ($('khfyTimeVal')) $('khfyTimeVal').innerText = 'Update: ' + (d.timestamp || nowWIBStr());
          if (showNotification) toast('success', 'Profil KHFY Diperbarui', 'Saldo: ' + d.saldo);
        } else if (showNotification) {
          toast('error', 'Gagal Memuat KHFY', (json && json.message) ? json.message : 'Respon tidak valid');
        }
      } catch (err) {
        if (showNotification) toast('error', 'Koneksi Error', err.message);
      } finally {
        const loadEl = $('khfyProfileLoading');
        if (loadEl) loadEl.style.display = 'none';
      }
    }
    
    function openKhfyProfileModal() {
      $('modalKhfyProfile').classList.add('show');
      fetchKhfyProfile(false);
      checkKhfyCachedTicket();
    }
    
    function checkKhfyCachedTicket() {
      try {
        const cached = localStorage.getItem('dt17_khfy_topup_ticket');
        if (!cached) return;
        const data = JSON.parse(cached);
        if (!data || !data.rekening || data.rekening === '-' || !data.nominal_transfer || data.nominal_transfer === '-') {
          localStorage.removeItem('dt17_khfy_topup_ticket');
          if ($('khfyTopupTicketBox')) $('khfyTopupTicketBox').style.display = 'none';
          return;
        }
        const now = Math.floor(Date.now() / 1000);
        const elapsed = now - (data.created_at || now);
        const remaining = 600 - elapsed;
        if (remaining > 0) {
          displayKhfyTicket(data, remaining);
        } else {
          localStorage.removeItem('dt17_khfy_topup_ticket');
          if ($('khfyTopupTicketBox')) $('khfyTopupTicketBox').style.display = 'none';
        }
      } catch (e) {
        localStorage.removeItem('dt17_khfy_topup_ticket');
      }
    }
    
    function displayKhfyTicket(data, remainingSec) {
      const box = $('khfyTopupTicketBox');
      if (!box) return;
      if (!data || !data.rekening || data.rekening === '-' || !data.nominal_transfer || data.nominal_transfer === '-') {
        box.style.display = 'none';
        return;
      }
      box.style.display = 'block';
      if ($('khfyTicketBankLabel')) $('khfyTicketBankLabel').innerText = (data.bank || 'BRI') + ':';
      if ($('khfyTicketRekVal')) $('khfyTicketRekVal').innerText = data.rekening;
      if ($('khfyTicketNomVal')) {
        $('khfyTicketNomVal').innerText = data.nominal_transfer;
        $('khfyTicketNomVal').setAttribute('data-raw', data.nominal_transfer_raw || data.nominal_transfer.replace(/\D/g, ''));
      }
    
      if (khfyTicketTimerInterval) clearInterval(khfyTicketTimerInterval);
      let timeLeft = remainingSec;
      const updateTimer = () => {
        if (timeLeft <= 0) {
          clearInterval(khfyTicketTimerInterval);
          localStorage.removeItem('dt17_khfy_topup_ticket');
          box.style.display = 'none';
          return;
        }
        const m = Math.floor(timeLeft / 60);
        const s = timeLeft % 60;
        if ($('khfyTicketTimer')) $('khfyTicketTimer').innerText = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        timeLeft--;
      };
      updateTimer();
      khfyTicketTimerInterval = setInterval(updateTimer, 1000);
    }
    
    function parseKhfySaldoNumber() {
      const rawTxt = ($('khfySaldoVal') && $('khfySaldoVal').innerText && $('khfySaldoVal').innerText !== 'Rp 0' && $('khfySaldoVal').innerText !== 'Rp -')
        ? $('khfySaldoVal').innerText
        : (($('kpiKhfySaldo') ? $('kpiKhfySaldo').innerText : '') || '');
      const digits = String(rawTxt).replace(/\D+/g, '');
      return digits ? parseInt(digits, 10) : 0;
    }
    
    function getSaldoKhfyTersebarNumber() {
      const saldoTersebar = S.users.filter(u => u.role !== 'admin').reduce((a, u) => a + (parseInt(u.saldo, 10) || 0), 0);
      const trxPendingAmt = S.trx.filter(t => !isTopupTrx(t) && (String(t.status || '').toUpperCase() === 'PENDING' || String(t.status || '').toUpperCase() === 'PROSES')).reduce((a, t) => a + (parseInt(t.harga, 10) || 0), 0);
      const domVal = parseInt(String(($('kpiSaldoTersebarPending') ? $('kpiSaldoTersebarPending').innerText : '')).replace(/\D+/g, ''), 10) || 0;
      return (saldoTersebar + trxPendingAmt) || domVal;
    }
    
    async function requestKhfyTopupShortfall() {
      const btnShort = $('btnKhfyGenShortfall');
      if (btnShort) {
        btnShort.disabled = true;
        btnShort.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menghitung Selisih...';
      }
      try {
        if (($('kpiKhfySaldo') && $('kpiKhfySaldo').innerText.includes('-')) || parseKhfySaldoNumber() === 0) {
          await fetchKhfyProfile(false);
        }
        const khfyPusat = parseKhfySaldoNumber();
        const khfyTersebar = getSaldoKhfyTersebarNumber();
        const selisih = khfyTersebar - khfyPusat;
        if (selisih <= 0) {
          toast('info', 'Saldo KHFY Mencukupi', 'Saldo KHFY Pusat (' + fmtRp(khfyPusat) + ') sudah >= Saldo KHFY Tersebar (' + fmtRp(khfyTersebar) + ').');
          return;
        }
        const nominalTopup = Math.max(10000, selisih);
        if ($('khfyTopupAmount')) $('khfyTopupAmount').value = nominalTopup;
        toast('info', 'Selisih Terhitung: ' + fmtRp(selisih), 'Membuat tiket topup sebesar ' + fmtRp(nominalTopup) + '...');
        await requestKhfyTopup(nominalTopup);
      } finally {
        if (btnShort) {
          btnShort.disabled = false;
          btnShort.innerHTML = '<i class="fas fa-scale-unbalanced"></i> Topup saldo kurang';
        }
      }
    }
    
    async function requestKhfyTopup(overrideAmount) {
      const amountInput = $('khfyTopupAmount');
      const amt = overrideAmount !== undefined ? parseInt(overrideAmount, 10) : parseInt(amountInput ? amountInput.value : 0, 10);
      if (!amt || amt < 10000) {
        toast('warn', 'Nominal Kurang', 'Minimal pengajuan topup adalah Rp 10.000');
        return;
      }
      if (amountInput && overrideAmount !== undefined) amountInput.value = amt;
      localStorage.removeItem('dt17_khfy_topup_ticket');
      if ($('khfyTopupTicketBox')) $('khfyTopupTicketBox').style.display = 'none';
    
      const btn = $('btnKhfyGenTopup');
      const btnShort = $('btnKhfyGenShortfall');
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
      }
      if (btnShort) btnShort.disabled = true;
      try {
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/khfy_profile.php';
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: 'action=topup&amount=' + encodeURIComponent(amt) + '&_t=' + Date.now()
        });
        const json = await res.json();
        if (json && json.status && json.data) {
          const ticketData = json.data;
          if (!ticketData.rekening || ticketData.rekening === '-' || !ticketData.nominal_transfer || ticketData.nominal_transfer === '-') {
            toast('error', 'Gagal Parsing Respon', ticketData.raw_msg || 'Respon server tidak memuat rekening valid');
            return;
          }
          ticketData.created_at = Math.floor(Date.now() / 1000);
          localStorage.setItem('dt17_khfy_topup_ticket', JSON.stringify(ticketData));
          displayKhfyTicket(ticketData, 600);
          toast('success', 'Tiket Terbit', 'Silakan transfer persis ' + ticketData.nominal_transfer);
        } else {
          toast('error', 'Gagal Topup', (json && json.message) ? json.message : 'Server menolak permintaan topup');
        }
      } catch (err) {
        toast('error', 'Koneksi Gagal', err.message);
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-bolt"></i> Topup saldo';
        }
        if (btnShort) btnShort.disabled = false;
      }
    }
    
    // ==========================================================
    
    // SISTEM PENGELOLAAN PRODUK BUATAN (PETA ALUR TERPADU 3 API)
    // ==========================================================
    window.rawVirtualProducts  = [];
    window.rawVirtualFilters   = [];
    window.rawVirtualBenchmark = [];
    window.rawApi4Benchmarks  = [];
    window.rawApi2Benchmarks  = [];
    window.rawApi1Benchmarks  = [];
    window.rawApi3Benchmarks  = [];
    
    window.vpBmkPage           = 1;
    window.vpBmkPerPage        = 30;
    window.vpMapFilterMode     = 'all';
    window.vpSrcFilterMode     = 'all';
    window.vpMapZoomMode       = 'auto';
    const VP_COL_GAP_LS_KEY = 'dt17_vp_col_gap_pct';
    window.vpColGapPct = (() => { try { const v = parseInt(localStorage.getItem(VP_COL_GAP_LS_KEY) || '100', 10); return isNaN(v) ? 100 : Math.max(50, Math.min(400, v)); } catch (e) { return 100; } })();
    
    window.vpSelectedNodeCode  = '';
    window.vpHighlightDomId    = '';
    window.vpPendingConns      = [];
    window.vpFloatState        = null;
    window._vpBmkInitDone      = false;
    window.vpSrcState = {
      api1: { open: false, mode: 'all', q: '', page: 1, perPage: 8 },
      api2: { open: false, mode: 'all', q: '', page: 1, perPage: 8 },
      api3: { open: false, mode: 'all', q: '', page: 1, perPage: 8 },
      api4: { open: false, mode: 'all', q: '', cat: '', page: 1, perPage: 8 }
    };
    
    function vpApiPath(rel) {
      return (window.location.pathname.includes('paneladmin') ? '../' : '') + rel;
    }
    
    function detectApi4SmartMeta(item) {
      const rawCat = String(item.kategori || item.category || '').trim();
      const rawProv = String(item.provider || item.brand || item.operator || '').trim();
      const code = String(item.kode || item.code || '').toUpperCase();
      const name = String(item.nama || item.name || code).toUpperCase();
      const text = code + ' ' + name + ' ' + rawCat.toUpperCase();
      let cat = 'Tagihan PPOB';
      if (/TOKEN|PLN\d|LISTRIK PRABAYAR/.test(text) && !/PASCABAYAR|TAGIHAN PLN|PLNPASCA/.test(text)) cat = 'Token Listrik';
      else if (/BPJS/.test(text)) cat = 'BPJS Kesehatan';
      else if (/PDAM|AIR/.test(text) && !/AIRASIA/.test(text)) cat = 'PDAM';
      else if (/PBB/.test(text)) cat = 'Pajak PBB';
      else if (/SAMSAT|PKB|ESAMSAT|PAJAK KENDARAAN/.test(text)) cat = 'Pajak Kendaraan';
      else if (/CICILAN|MULTIFINANCE|FIF|ADIRA|WOM|BAF|MCF|MAF|OTO|BUSSAN|HOME CREDIT|KREDIVO|AKULAKU|MEGA FINANCE|SMART MULTI/.test(text)) cat = 'Cicilan Kredit';
      else if (/INDIHOME|BIZNET|MYREPUBLIC|FIRSTMEDIA|CBN|MNC|K-VISION|NEX|TRANSVISION|TV KABEL|INTERNET/.test(text)) cat = 'Internet & TV';
      else if (/DANA|OVO|GOPAY|GO-PAY|SHOPEEPAY|SHOPEE PAY|LINKAJA|ISAKU|MAXIM|GRAB|E-WALLET|EWALLET|EMONEY|E-MONEY|BRIZZI|FLAZZ|TAPCASH|SAKUKU/.test(text)) cat = 'E-Wallet';
      else if (/FREE FIRE|MOBILE LEGEND|PUBG|VALORANT|GENSHIN|STEAM|GARENA|HIGGS|ROBLOX|COD|POINT BLANK|VOUCHER GAME|UNIPIN|RAZER|PLAYSTATION|XBOX|NINTENDO|GOOGLE PLAY/.test(text)) cat = 'Voucher Game';
      else if (/CETAK|VOUCHER FISIK|PERDANA|AKTIVASI|INJECT/.test(text)) cat = 'Cetak Voucher';
      else if (/SMS|TELPON|TELEPON|NELPON|VOICE|TALKMANIA/.test(text)) cat = 'SMS & Telpon';
      else if (/PASCABAYAR|HALO|MATRIX|XPLOR|PASCA/.test(text)) cat = 'HP Pascabayar';
      else if (/DATA|KUOTA|GB|MB|AKRAB|COMBO|HOTROD|FREEDOM|UNLIMITED|BRONET|AIGO|SAKTI|MINI|UNLI/.test(text)) cat = 'Paket Data';
      else if (/PULSA|REGULER/.test(text) || /^(T|S|X|AX|I|IS|TSEL|XL|TRI|SF|BYU)\d+/.test(code)) cat = 'Pulsa';
    
      let prov = rawProv ? rawProv.toUpperCase() : 'LAINNYA';
      if (prov === 'LAINNYA') {
        const rules = [
          ['TELKOMSEL', /TELKOMSEL|TSEL|SIMPATI|AS |LOOP|SAKTI/],
          ['BY.U', /BY\.?U/],
          ['XL', /\bXL\b|XTRA|HOTROD|AKRAB|XLA/],
          ['AXIS', /AXIS|BRONET|AIGO/],
          ['INDOSAT', /INDOSAT|ISAT|IM3|MENTARI|FREEDOM/],
          ['THREE', /\bTRI\b|THREE|AON|HAPPY/],
          ['SMARTFREN', /SMARTFREN|SMART|EVO|GOKIL/],
          ['PLN', /PLN|LISTRIK/],
          ['DANA', /DANA/],
          ['OVO', /\bOVO\b/],
          ['GOPAY', /GOPAY|GO-PAY|GOJEK/],
          ['SHOPEEPAY', /SHOPEE/],
          ['LINKAJA', /LINKAJA/],
          ['MAXIM', /MAXIM/],
          ['GRAB', /GRAB/],
          ['FREE FIRE', /FREE FIRE|\bFF\b/],
          ['MOBILE LEGENDS', /MOBILE LEGEND|\bML\b|MLBB/],
          ['PUBG MOBILE', /PUBG/],
          ['GENSHIN IMPACT', /GENSHIN/],
          ['VALORANT', /VALORANT/],
          ['STEAM', /STEAM/],
          ['HIGGS DOMINO', /HIGGS/],
          ['ROBLOX', /ROBLOX/],
          ['GOOGLE PLAY', /GOOGLE PLAY/],
          ['PDAM', /PDAM/],
          ['BPJS', /BPJS/],
          ['INDIHOME', /INDIHOME|TELKOM/],
          ['FIFGROUP', /\bFIF\b/],
          ['ADIRA', /ADIRA/],
          ['BAF', /\bBAF\b/],
          ['WOM', /\bWOM\b/]
        ];
        for (let i = 0; i < rules.length; i++) {
          if (rules[i][1].test(text)) { prov = rules[i][0]; break; }
        }
      }
      return { cat, prov };
    }
    
    async function filterApiCall(action, payload) {
      payload = payload || {};
      payload.action = action;
      if (S.currentUser && S.currentUser.session_token && !payload.session_token) {
        payload.session_token = S.currentUser.session_token;
      }
      const res = await fetch(vpApiPath('api/virtual_filter_api.php'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Client-Secure': '1',
          'X-Session-Token': S.currentUser ? (S.currentUser.session_token || '') : ''
        },
        body: JSON.stringify(payload)
      });
      return await res.json();
    }
    
    async function loadVirtualFiltersOnly() {
      try {
        const res = await filterApiCall('get_filters');
        if (res && res.status && Array.isArray(res.data)) {
          window.rawVirtualFilters = res.data;
          populateVirtualCategoryDropdown();
          renderVirtualProductsTable();
        }
      } catch(e) {}
    }
    
    function getVpBenchmarkInfo(srv, targetCode) {
      const bObj = getBenchmarkDetailByServerAndCode(srv, targetCode);
      if (!bObj) return null;
      const modal = parseInt(bObj.harga_modal || 0, 10);
      const st = String(bObj.status || 'READY').toUpperCase();
      const hasStock = bObj.stock !== undefined && bObj.stock !== null && String(bObj.stock) !== '';
      const stockNum = hasStock ? parseInt(bObj.stock, 10) : 99;
      const isDown = ['GANGGUAN', 'KOSONG', 'CLOSE', 'NONAKTIF', 'OFF', 'MAINTENANCE'].includes(st) || (hasStock && !isNaN(stockNum) && stockNum <= 0);
      return { bObj, modal, statusText: st, stockNum, hasStock, isDown };
    }
    
    async function ensureBenchmarkServerLoaded(srv, force) {
      if (srv === 'api1' && (force || !window.rawApi1Benchmarks.length)) {
        try {
          const r = await fetch(vpApiPath('api.php?action=list&api=api1&session_token=' + encodeURIComponent(S.currentUser ? (S.currentUser.session_token || '') : '') + '&api_key=' + encodeURIComponent(S.currentUser ? (S.currentUser.api_key || '') : '')), { headers: { 'X-Client-Secure': '1', 'X-Session-Token': S.currentUser ? (S.currentUser.session_token || '') : '' } });
          const j1 = await r.json();
          const p1List = (j1 && Array.isArray(j1.data)) ? j1.data : (Array.isArray(j1) ? j1 : []);
          if (p1List.length) {
            window.rawApi1Benchmarks = p1List.map(p => ({
              kode: String(p.kode_produk || p.kode || p.code || '').trim().toUpperCase(),
              nama: p.nama_produk || p.nama || p.name || p.kode,
              harga_modal: parseInt(p.harga_modal || p.harga_final || p.harga || 0, 10),
              status: ['OPEN', 'READY', 'AKTIF'].includes(String(p.status || 'READY').toUpperCase()) ? 'READY' : String(p.status || 'READY').toUpperCase(),
              stock: p.stock !== undefined ? p.stock : (p.stok !== undefined ? p.stok : 99),
              deskripsi: String(p.deskripsi || p.keterangan || (Array.isArray(p.description) ? p.description.join(', ') : (p.description || ''))).trim(),
              server: 'api1'
            }));
          }
        } catch(e) {}
      } else if (srv === 'api2' && (force || !window.rawApi2Benchmarks.length)) {
        try {
          const r = await fetch(vpApiPath('api.php?action=list&api=api2&session_token=' + encodeURIComponent(S.currentUser ? (S.currentUser.session_token || '') : '') + '&api_key=' + encodeURIComponent(S.currentUser ? (S.currentUser.api_key || '') : '')), { headers: { 'X-Client-Secure': '1', 'X-Session-Token': S.currentUser ? (S.currentUser.session_token || '') : '' } });
          const json = await r.json();
          const p2List = json.data || (Array.isArray(json) ? json : []);
          if (Array.isArray(p2List) && p2List.length) {
            window.rawApi2Benchmarks = p2List.map(p => ({
              kode: String(p.kode || p.kode_produk || p.code || '').toUpperCase(),
              nama: p.nama || p.nama_produk || p.name || p.kode,
              harga_modal: parseInt(p.harga_modal || p.harga || p.price || 0, 10),
              status: ['OPEN', 'READY', 'AKTIF'].includes(String(p.status || 'READY').toUpperCase()) ? 'READY' : String(p.status || 'GANGGUAN').toUpperCase(),
              stock: String(p.stock !== undefined ? p.stock : (p.stok !== undefined ? p.stok : (['OPEN', 'READY', 'AKTIF'].includes(String(p.status || 'READY').toUpperCase()) ? 99 : 0))),
              deskripsi: String(p.deskripsi || (Array.isArray(p.description) ? p.description.join(', ') : (p.description || ''))),
              server: 'api2'
            }));
          }
        } catch(e) {}
      } else if (srv === 'api3' && (force || !window.rawApi3Benchmarks.length)) {
        try {
          const r = await fetch(vpApiPath('api.php?action=list&api=api3&session_token=' + encodeURIComponent(S.currentUser ? (S.currentUser.session_token || '') : '') + '&api_key=' + encodeURIComponent(S.currentUser ? (S.currentUser.api_key || '') : '')), { headers: { 'X-Client-Secure': '1', 'X-Session-Token': S.currentUser ? (S.currentUser.session_token || '') : '' } });
          const json = await r.json();
          const p3List = json.data || (Array.isArray(json) ? json : []);
          if (Array.isArray(p3List) && p3List.length) {
            window.rawApi3Benchmarks = p3List.filter(p => !p.is_virtual).map(p => ({
              kode: String(p.kode || p.kode_produk || p.code || '').toUpperCase(),
              nama: p.nama || p.nama_produk || p.name || p.kode,
              harga_modal: parseInt(p.harga_modal || p.harga || p.price || 0, 10),
              status: ['OPEN', 'READY', 'AKTIF', 'AVAILABLE'].includes(String(p.status || 'READY').toUpperCase()) ? 'READY' : String(p.status || 'GANGGUAN').toUpperCase(),
              stock: String(p.stock !== undefined ? p.stock : (p.stok !== undefined ? p.stok : 99)),
              deskripsi: String(p.deskripsi || p.description || ''),
              server: 'api3'
            }));
          }
        } catch(e) {}
    
      } else if (srv === 'api4' && (force || !window.rawApi4Benchmarks.length)) {
        try {
          const r = await fetch(vpApiPath('api.php?action=list&api=api4&session_token=' + encodeURIComponent(S.currentUser ? (S.currentUser.session_token || '') : '') + '&api_key=' + encodeURIComponent(S.currentUser ? (S.currentUser.api_key || '') : '')), { headers: { 'X-Client-Secure': '1', 'X-Session-Token': S.currentUser ? (S.currentUser.session_token || '') : '' } });
          const json = await r.json();
          const p4List = json.data || (Array.isArray(json) ? json : []);
          if (Array.isArray(p4List) && p4List.length) {
            window.rawApi4Benchmarks = p4List.map(p => {
              const meta = detectApi4SmartMeta(p);
              return {
                kode: String(p.kode || p.code || '').toUpperCase(),
                nama: p.nama || p.name || p.kode,
                harga_modal: parseInt(p.harga_modal || p.harga || 0, 10),
                status: p.status || 'READY',
                stock: String(p.stock !== undefined ? p.stock : '999'),
                deskripsi: String(p.deskripsi || p.keterangan || ''),
                _cat: meta.cat,
                _prov: meta.prov,
                server: 'api4'
              };
            });
          }
        } catch(e) {}
      }
    }
    
    async function ensureAllBenchmarkServersLoaded(force) {
      await Promise.all([
        ensureBenchmarkServerLoaded('api1', force),
        ensureBenchmarkServerLoaded('api2', force),
        ensureBenchmarkServerLoaded('api3', force),
    
        ensureBenchmarkServerLoaded('api4', force)
      ]);
      window._vpBmkInitDone = true;
      updateVpTargetDatalist();
    }
    
    async function refreshCurrentBenchmarkServer() {
      const srv = ($('vpBenchmarkServerSelect') ? $('vpBenchmarkServerSelect').value : 'api1');
      toast('info', 'Memuat Ulang Supplier', 'Mengambil data live ' + srv.toUpperCase() + '...');
      await ensureBenchmarkServerLoaded(srv, true);
      if (srv === 'api4') onVpBmkCatChange();
      else renderVirtualBenchmarkTable();
      renderVirtualProductsTable();
      toast('success', 'Diperbarui', 'Katalog ' + srv.toUpperCase() + ' selesai dimuat');
    }
    
    async function loadVirtualProductsAdmin(showToast) {
      if (!S.currentUser) return;
      if (!showToast && isPaUserBusyEditing()) return;
      if (showToast) toast('info', 'Memuat Peta 3 API', 'Menyinkronkan produk asli & produk buatan API 1, API 2, API 4...');
      try {
        if (showToast || !window.rawVirtualFilters.length) await loadVirtualFiltersOnly();
        const res = await apiCall('admin_get_virtual_products', { session_token: S.currentUser.session_token });
        if (res.status) {
          const newVp = Array.isArray(res.virtual_products) ? res.virtual_products : [];
          const newBmk = Array.isArray(res.benchmark_products) ? res.benchmark_products : [];
          const vpChanged = showToast || paHasChanged('vpList', newVp);
          const bmkChanged = showToast || paHasChanged('vpBmk', newBmk);
          window.rawVirtualProducts = newVp;
          window.rawVirtualBenchmark = newBmk;
          if (vpChanged) renderVirtualProductsTable();
          if (bmkChanged && $('modalVpSupplierPicker') && $('modalVpSupplierPicker').classList.contains('show')) renderVirtualBenchmarkTable();
          if (showToast || !window._vpBmkInitDone) {
            ensureAllBenchmarkServersLoaded(!!showToast).then(() => {
              renderVirtualProductsTable();
              if ($('modalVpSupplierPicker') && $('modalVpSupplierPicker').classList.contains('show')) {
                if (($('vpBenchmarkServerSelect') ? $('vpBenchmarkServerSelect').value : '') === 'api4') onVpBmkCatChange();
                else renderVirtualBenchmarkTable();
              }
            });
          }
          if (showToast) toast('success', 'Peta Disinkronkan', window.rawVirtualProducts.length + ' produk buatan pada peta terpadu');
        } else if (showToast) {
          toast('error', 'Gagal Memuat', res.message || 'Tidak dapat mengambil data');
        }
      } catch (e) {
        if (showToast) toast('error', 'Kesalahan Jaringan', e.message);
      }
    }
    
    function populateVirtualCategoryDropdown(force = false) {
      const modalSelect = $('vpFormFilterSelect');
      const filters = window.rawVirtualFilters || [];
      const sig = filters.map(f => f.name).join('|');
      if (modalSelect && (force || modalSelect.dataset.sig !== sig)) {
        const prevM = modalSelect.value;
        modalSelect.innerHTML = '<option value="">-- Pilih Kategori Filter --</option>' + filters.map(f => `<option value="${esc(f.name)}">${esc(f.name)}</option>`).join('');
        modalSelect.dataset.sig = sig;
        if (prevM) modalSelect.value = prevM;
      }
    }
    
    function setVpMapFilter(mode) {
      window.vpMapFilterMode = mode || 'all';
      const map = { all: 'vpPillAll', active: 'vpPillActive', inactive: 'vpPillInactive', cross: 'vpPillCross', issue: 'vpPillIssue', closed: 'vpPillClosed' };
    
      Object.entries(map).forEach(([k, id]) => { if ($(id)) $(id).classList.toggle('active', k === window.vpMapFilterMode); });
      renderVirtualProductsTable();
    }
    
    function setVpSrcFilter(mode) {
      window.vpSrcFilterMode = mode || 'all';
      const map = { all: 'vpSrcFilterAll', api1: 'vpSrcFilterApi1', api2: 'vpSrcFilterApi2', api3: 'vpSrcFilterApi3', api4: 'vpSrcFilterApi4' };
      Object.entries(map).forEach(([k, id]) => { if ($(id)) $(id).classList.toggle('active', k === window.vpSrcFilterMode); });
      renderVirtualProductsTable();
    }
    
    function getEffectiveVpZoom() {
      const scroll = $('vpMapScroll');
      if (window.vpMapZoomMode === 'auto') {
        const availW = scroll ? (scroll.clientWidth - 24) : 760;
        if (window.innerWidth < 960 && availW > 180) {
          return Math.max(0.42, Math.min(1, availW / 760));
        }
        return 1;
      }
      return Math.max(0.4, Math.min(4.0, parseFloat(window.vpMapZoomMode || '1') || 1));
    }
    
    function setVpMapZoom(mode) {
      window.vpMapZoomMode = mode || 'auto';
      applyVpBoardZoom();
    }
    
    function stepVpMapZoom(delta) {
      const cur = getEffectiveVpZoom();
      const next = Math.max(0.4, Math.min(4.0, Math.round((cur + delta) * 100) / 100));
      window.vpMapZoomMode = String(next);
      applyVpBoardZoom();
    }
    
    function getVpBaseColGapPx() {
      return window.innerWidth >= 960 ? 110 : (window.innerWidth <= 768 ? 58 : 88);
    }
    
    function stepVpColGap(delta) {
      const cur = parseInt(window.vpColGapPct || 100, 10) || 100;
      const next = Math.max(50, Math.min(400, cur + delta));
      window.vpColGapPct = next;
      try { localStorage.setItem(VP_COL_GAP_LS_KEY, String(next)); } catch (e) {}
      applyVpBoardZoom();
    }
    
    function resetVpColGap() {
      window.vpColGapPct = 100;
      try { localStorage.setItem(VP_COL_GAP_LS_KEY, '100'); } catch (e) {}
      applyVpBoardZoom();
      toast('info', 'Jarak Kolom', 'Jarak dikembalikan ke 100%');
    }
    
    function applyVpBoardZoom() {
      const scroll = $('vpMapScroll');
      const board = $('vpMapBoard');
      const grid = $('vpMapGrid');
      if (!scroll || !board) return;
      const z = getEffectiveVpZoom();
      const gapPct = Math.max(50, Math.min(400, parseInt(window.vpColGapPct || 100, 10) || 100));
      const gapPx = Math.round(getVpBaseColGapPx() * (gapPct / 100));
      const minBoardW = Math.max(740, 680 + gapPx * 2);
      const isWide = (z > 1.01 || gapPct > 100);
      scroll.classList.toggle('is-zoomed-in', isWide);
      if (grid) {
        grid.style.setProperty('gap', gapPx + 'px', 'important');
      }
      if (isWide) {
        board.style.setProperty('min-width', minBoardW + 'px', 'important');
        board.style.setProperty('width', minBoardW + 'px', 'important');
      } else {
        board.style.removeProperty('min-width');
        board.style.removeProperty('width');
      }
      board.style.zoom = z;
      if ($('vpGapBadge')) $('vpGapBadge').innerText = gapPct + '%';
      if ($('vpGapMinusBtn')) $('vpGapMinusBtn').disabled = (gapPct <= 50);
      if ($('vpGapPlusBtn')) $('vpGapPlusBtn').disabled = (gapPct >= 400);
      if ($('vpZoomBadge')) $('vpZoomBadge').innerText = Math.round(z * 100) + '%';
      if ($('vpZoomAuto')) $('vpZoomAuto').classList.toggle('active', window.vpMapZoomMode === 'auto');
      const sel = $('vpZoomSelect');
      if (sel) {
        const valStr = String(window.vpMapZoomMode);
        const hasOpt = Array.from(sel.options).some(o => o.value === valStr);
        if (!hasOpt && valStr !== 'auto') {
          const opt = document.createElement('option');
          opt.value = valStr; opt.textContent = Math.round(z * 100) + '%';
          sel.appendChild(opt);
        }
        sel.value = valStr;
      }
      requestAnimationFrame(drawVpMapLines);
      setTimeout(drawVpMapLines, 80);
      if (window.vpFloatState && window.vpFloatState.domId) {
        setTimeout(() => positionVpFloatTools(window.vpFloatState.domId), 90);
    
      }
    }
    
    function toggleVpSourceBox(srv) {
      if (!window.vpSrcState[srv]) return;
      window.vpSrcState[srv].open = !window.vpSrcState[srv].open;
      renderVirtualProductsTable();
    }
    
    function setVpSourceMode(srv, mode) {
      if (!window.vpSrcState[srv]) return;
      window.vpSrcState[srv].mode = mode;
      window.vpSrcState[srv].page = 1;
      renderVirtualProductsTable();
    }
    
    function onVpSourceSearch(srv, val) {
      if (!window.vpSrcState[srv]) return;
      window.vpSrcState[srv].q = val || '';
      window.vpSrcState[srv].page = 1;
      const inputId = 'vpSrcSearch_' + srv;
      const oldInput = document.getElementById(inputId);
      const wasFocused = !!oldInput && document.activeElement === oldInput;
      const selectionStart = wasFocused ? oldInput.selectionStart : null;
      const selectionEnd = wasFocused ? oldInput.selectionEnd : null;
      renderVpSourcesColumnOnly();
      if (wasFocused) {
        const newInput = document.getElementById(inputId);
        if (newInput) {
          try { newInput.focus({ preventScroll: true }); } catch (e) { newInput.focus(); }
          if (selectionStart !== null && selectionEnd !== null) {
            try { newInput.setSelectionRange(selectionStart, selectionEnd); } catch (e) {}
          }
        }
      }
      requestAnimationFrame(drawVpMapLines);
    }
    
    function onVpSourceCat4Change(val) {
      window.vpSrcState.api4.cat = val || '';
      window.vpSrcState.api4.page = 1;
      renderVpSourcesColumnOnly();
      requestAnimationFrame(drawVpMapLines);
    }
    
    function changeVpSourcePage(srv, delta) {
      if (!window.vpSrcState[srv]) return;
      window.vpSrcState[srv].page = Math.max(1, window.vpSrcState[srv].page + delta);
      renderVpSourcesColumnOnly();
      requestAnimationFrame(drawVpMapLines);
    }
    
    function computeVpMapItem(p) {
      const isAlih = String(p.mode_routing || '').toLowerCase() === 'alihkan';
      const code = String(p.kode_produk || p.kode || '-').trim().toUpperCase();
      const target = String(p.kode_produk_tujuan || p.target_kode || '-').trim().toUpperCase();
      const normServer = v => { const x = String(v || '').trim().toLowerCase(); return (x === 'api4' || x === '4') ? 'api4' : ((x === 'api3' || x === '3' || x === 'ics') ? 'api3' : ((x === 'api2' || x === '2' || x === 'kaje') ? 'api2' : 'api1')); };
      const routeServer = normServer(p.target_server || 'api1');
      const srvTarget = normServer(isAlih ? (p.source_server || 'api4') : (p.source_server || p.target_server || 'api1'));
      const rawDisp = String(p.display_server || '').trim().toLowerCase();
      const dispServer = normServer(rawDisp || 'api1');
      const name = p.nama_produk || p.nama || code;
      const filterTag = p.filter || p.kategori || 'Tanpa Kategori';
      const hargaJual = parseInt(p.harga_jual || p.harga || 0, 10);
      const act = (p.status_aktif !== false && p.aktif !== false);
      const bInfo = getVpBenchmarkInfo(routeServer, target);
      const modal = bInfo ? bInfo.modal : 0;
      const margin = hargaJual - modal;
      const isLoss = (modal > 0 && margin <= 0);
      const isTargetDown = !!(bInfo && bInfo.isDown);
      const isClosed = isTargetDown;
      const hasIssue = isLoss || (!bInfo && modal === 0);
      const isCrossApi = (routeServer !== dispServer);
      return { raw: p, code, target, srvTarget, routeServer, dispServer, name, filterTag, hargaJual, act, bInfo, modal, margin, isLoss, isTargetDown, isClosed, hasIssue, isCrossApi };
    }
    
    function getSourceListForServer(srv) {
      if (srv === 'api4') return window.rawApi4Benchmarks || [];
      if (srv === 'api2') return window.rawApi2Benchmarks || [];
      if (srv === 'api3') return window.rawApi3Benchmarks || [];
    
      return (window.rawApi1Benchmarks && window.rawApi1Benchmarks.length) ? window.rawApi1Benchmarks : (window.rawVirtualBenchmark || []);
    }
    
    function buildVpSourcesData() {
      const allItems = (window.rawVirtualProducts || []).map(computeVpMapItem);
      const linkedByServer = { api1: {}, api2: {}, api3: {}, api4: {} };
      allItems.forEach(r => {
        if (!linkedByServer[r.srvTarget]) linkedByServer[r.srvTarget] = {};
        if (!linkedByServer[r.srvTarget][r.target]) linkedByServer[r.srvTarget][r.target] = [];
        linkedByServer[r.srvTarget][r.target].push(r);
      });
      return linkedByServer;
    }
    
    const VP_SRC_COLOR_LS_KEY = 'dt17_vp_src_colors';
    const VP_SRC_DEFAULT_HEX = { api1: '#002dbb', api2: '#0284c7', api3: '#7c3aed', api4: '#059669' };
    window.vpSrcCustomColors = (() => {
      try { return JSON.parse(localStorage.getItem(VP_SRC_COLOR_LS_KEY) || '{}') || {}; } catch (e) { return {}; }
    })();
    
    function vpHexToRgb(hex) {
      const h = String(hex || '#002dbb').replace('#', '').trim();
      const full = h.length === 3 ? h.split('').map(c => c + c).join('') : h.padEnd(6, '0').slice(0, 6);
      const n = parseInt(full, 16);
      if (isNaN(n)) return { r: 0, g: 45, b: 187 };
      return { r: (n >> 16) & 255, g: (n >> 8) & 255, b: n & 255 };
    }
    function vpRgbToHex(r, g, b) {
      const clamp = v => Math.max(0, Math.min(255, Math.round(v)));
      return '#' + [clamp(r), clamp(g), clamp(b)].map(v => v.toString(16).padStart(2, '0')).join('');
    }
    function vpMixHex(hex, targetRgb, ratio) {
      const c = vpHexToRgb(hex);
      return vpRgbToHex(c.r + (targetRgb.r - c.r) * ratio, c.g + (targetRgb.g - c.g) * ratio, c.b + (targetRgb.b - c.b) * ratio);
    }
    function vpBuildColorTheme(hex) {
      const rgb = vpHexToRgb(hex);
      const lum = (0.299 * rgb.r + 0.587 * rgb.g + 0.114 * rgb.b) / 255;
      return {
        hex: vpRgbToHex(rgb.r, rgb.g, rgb.b),
        dark: vpMixHex(hex, { r: 0, g: 0, b: 0 }, 0.35),
        bg: vpMixHex(hex, { r: 255, g: 255, b: 255 }, 0.91),
        border: vpMixHex(hex, { r: 255, g: 255, b: 255 }, 0.52),
        text: vpMixHex(hex, { r: 0, g: 0, b: 0 }, 0.38),
        headText: lum > 0.68 ? '#0f172a' : '#ffffff'
      };
    }
    function syncVpSrcLegendDots() {
      [['api1', 'vpLegDotApi1'], ['api2', 'vpLegDotApi2'], ['api3', 'vpLegDotApi3'], ['api4', 'vpLegDotApi4']].forEach(([srv, id]) => {
        const el = $(id);
        if (el) el.style.background = getVpSrcTheme(srv).hex;
      });
    }
    function openVpSrcColorEditor(srv, title, domId) {
      window.vpFloatManualPos = null;
      window.vpSelectedNodeCode = '';
      window.vpHighlightDomId = domId;
      window.vpFloatState = { type: 'src_color', srv, title, domId };
      applyVpHighlightVisual(domId);
      renderVpSrcColorEditor(srv, title, domId);
    }
    function renderVpSrcColorEditor(srv, title, domId) {
      const cur = getVpSrcTheme(srv);
      const presets = ['#002dbb', '#0284c7', '#059669', '#7c3aed', '#ea580c', '#dc2626', '#db2777', '#d97706', '#4f46e5', '#0d9488', '#c026d3', '#334155'];
      const presetHtml = presets.map(hx => `<button type="button" onclick="applyVpSrcCustomColor('${esc(srv)}', '${hx}', true)" title="${hx}" style="width:28px; height:28px; border-radius:8px; background:${hx}; border:${cur.hex.toLowerCase() === hx ? '3px solid #0f172a' : '2px solid #ffffff'}; box-shadow:0 2px 6px rgba(0,0,0,0.2); cursor:pointer; padding:0; transform:none;"></button>`).join('');
      const html = `
        <div class="vp-float-head">
          <div>
            <span class="badge badge-user" style="font-size:8.5px; background:${cur.bg} !important; color:${cur.text} !important; border-color:${cur.border} !important;">WARNA PRODUK ASLI</span>
            <div style="font-size:13px; font-weight:900; margin-top:3px;">${esc(title || srv.toUpperCase())}</div>
            <div style="font-size:10px; color:var(--text-sub);">Mengubah warna card asli, kabel asal, dan card produk buatan terkait.</div>
          </div>
        </div>
        <div style="margin-bottom:10px;">
          <small style="font-size:9.5px; font-weight:800; color:#002dbb; display:block; margin-bottom:6px;">PILIH WARNA CEPAT:</small>
          <div style="display:flex; flex-wrap:wrap; gap:6px;">${presetHtml}</div>
        </div>
        <div style="background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:10px; padding:9px; margin-bottom:10px;">
          <small style="font-size:9.5px; font-weight:800; color:#002dbb; display:block; margin-bottom:5px;">ATUR WARNA BEBAS:</small>
          <div style="display:flex; align-items:center; gap:8px;">
            <input type="color" id="vpSrcColorPicker" value="${esc(cur.hex)}" oninput="applyVpSrcCustomColor('${esc(srv)}', this.value, false)" onchange="applyVpSrcCustomColor('${esc(srv)}', this.value, true)" style="width:48px; height:36px; padding:2px; cursor:pointer; border-radius:8px;">
            <input type="text" id="vpSrcColorHexInp" value="${esc(cur.hex)}" maxlength="7" onchange="if(/^#[0-9a-f]{6}$/i.test(this.value.trim())) applyVpSrcCustomColor('${esc(srv)}', this.value.trim(), true)" style="flex:1; font-family:monospace; font-weight:800; text-transform:uppercase;">
          </div>
        </div>
        <div style="display:flex; gap:6px;">
          <button type="button" class="btn btn-outline btn-sm" style="flex:1;" onclick="resetVpSrcCustomColor('${esc(srv)}')"><i class="fas fa-rotate-left"></i> Reset Default</button>
          <button type="button" class="btn btn-success btn-sm" style="flex:1;" onclick="closeVpFloatTools()"><i class="fas fa-check"></i> Selesai</button>
        </div>`;
      setVpFloatContent(html, domId);
    }
    function applyVpSrcCustomColor(srv, hex, refreshEditor) {
      const k = String(srv || 'api1').toLowerCase();
      const clean = /^#[0-9a-f]{6}$/i.test(String(hex || '').trim()) ? String(hex).trim().toLowerCase() : (VP_SRC_DEFAULT_HEX[k] || '#002dbb');
      window.vpSrcCustomColors = window.vpSrcCustomColors || {};
      window.vpSrcCustomColors[k] = clean;
      try { localStorage.setItem(VP_SRC_COLOR_LS_KEY, JSON.stringify(window.vpSrcCustomColors)); } catch (e) {}
      if ($('vpSrcColorHexInp')) $('vpSrcColorHexInp').value = clean;
      if ($('vpSrcColorPicker') && $('vpSrcColorPicker').value.toLowerCase() !== clean) $('vpSrcColorPicker').value = clean;
      renderVirtualProductsTable();
      if (refreshEditor && window.vpFloatState && window.vpFloatState.type === 'src_color' && window.vpFloatState.srv === k) {
        renderVpSrcColorEditor(k, window.vpFloatState.title, 'vpsrc_box_' + k);
      }
    }
    function resetVpSrcCustomColor(srv) {
      const k = String(srv || 'api1').toLowerCase();
      if (window.vpSrcCustomColors) delete window.vpSrcCustomColors[k];
      try { localStorage.setItem(VP_SRC_COLOR_LS_KEY, JSON.stringify(window.vpSrcCustomColors || {})); } catch (e) {}
      renderVirtualProductsTable();
      if (window.vpFloatState && window.vpFloatState.type === 'src_color') {
        renderVpSrcColorEditor(k, window.vpFloatState.title, 'vpsrc_box_' + k);
      }
      toast('info', 'Warna Direset', 'Warna card ' + k.toUpperCase() + ' kembali ke default');
    }
    
    function getVpSrcTheme(srv) {
      const k = String(srv || 'api1').toLowerCase();
      const custom = (window.vpSrcCustomColors || {})[k];
      if (custom && /^#[0-9a-f]{6}$/i.test(custom)) return vpBuildColorTheme(custom);
      if (k === 'api4') return { hex: '#059669', dark: '#065f46', bg: '#ecfdf5', border: '#6ee7b7', text: '#065f46', headText: '#ffffff' };
      if (k === 'api2') return { hex: '#0284c7', dark: '#0c4a6e', bg: '#f0f9ff', border: '#7dd3fc', text: '#0c4a6e', headText: '#ffffff' };
      if (k === 'api3') return { hex: '#7c3aed', dark: '#4c1d95', bg: '#f5f3ff', border: '#c4b5fd', text: '#4c1d95', headText: '#ffffff' };
    
      return { hex: '#002dbb', dark: '#001a70', bg: '#eff6ff', border: '#93c5fd', text: '#001a70', headText: '#ffffff' };
    }
    
    
    function renderVpSourcesColumnOnly() {
      const colSrc = $('vpColSources');
      if (!colSrc) return;
      const linkedByServer = buildVpSourcesData();
      window._vpSrcDomMap = {};
      const srvConfigs = [
        { key: 'api1', title: 'API 1 (KHFY)', cls: 'src-api1', hcls: 'h-api1' },
        { key: 'api2', title: 'API 2 (KaJe)', cls: 'src-api2', hcls: 'h-api2' },
        { key: 'api3', title: 'API 3 (ICS)', cls: 'src-api2', hcls: 'h-api2' },
    
        { key: 'api4', title: 'API 4 (PPOB)', cls: 'src-api4', hcls: 'h-api4' }
      ].filter(c => window.vpSrcFilterMode === 'all' || window.vpSrcFilterMode === c.key);
      const api4Cats = ['Pulsa','Paket Data','Token Listrik','E-Wallet','Voucher Game','PDAM','BPJS Kesehatan','Internet & TV','Cicilan Kredit','Cetak Voucher','SMS & Telpon','Pajak PBB','Pajak Kendaraan','HP Pascabayar','Tagihan PPOB'];
    
      const anyOpen = srvConfigs.some(c => window.vpSrcState[c.key] && window.vpSrcState[c.key].open);
      colSrc.classList.toggle('is-sticky', false);
    
    
      let html = '<div class="vp-col-head"><span><i class="fas fa-database"></i> 1. Produk Asli <span class="badge" style="font-size:7px; padding:1px 5px; background:#e2e8f0; color:#334155; border:1px solid #cbd5e1;">ASLI</span></span><small style="font-weight:700; text-transform:none;">Tertutup &bull; Tekan Untuk Buka</small></div><div class="vp-src-cards-wrap">';
    
    
      srvConfigs.forEach(cfg => {
        const st = window.vpSrcState[cfg.key];
        const rawSrc = getSourceListForServer(cfg.key);
        const linkedMap = linkedByServer[cfg.key] || {};
        const srcLookup = {};
        rawSrc.forEach(b => { srcLookup[String(b.kode || '').trim().toUpperCase()] = b; });
    
        const linkedList = Object.keys(linkedMap).map(code => {
          const found = srcLookup[code];
          return found ? Object.assign({}, found, { _isLinked: true, _links: linkedMap[code] }) : { kode: code, nama: code, harga_modal: 0, status: 'CEK', stock: '-', server: cfg.key, _isLinked: true, _links: linkedMap[code] };
        });
    
        const q = (st.q || '').toLowerCase().trim();
        const linkedFiltered = linkedList.filter(b => !q || String(b.kode).toLowerCase().includes(q) || String(b.nama).toLowerCase().includes(q));
    
        let unlinkedFiltered = [];
        if (st.mode === 'all') {
          unlinkedFiltered = rawSrc.filter(b => {
            const c = String(b.kode || '').trim().toUpperCase();
            if (linkedMap[c]) return false;
            if (cfg.key === 'api4' && st.cat && b._cat !== st.cat) return false;
            if (q && !c.toLowerCase().includes(q) && !String(b.nama || '').toLowerCase().includes(q)) return false;
            return true;
          }).map(b => Object.assign({}, b, { _isLinked: false, _links: [] }));
        }
    
        const totalPages = Math.max(1, Math.ceil(unlinkedFiltered.length / st.perPage));
        if (st.page > totalPages) st.page = totalPages;
        const startIdx = (st.page - 1) * st.perPage;
        const pagedUnlinked = unlinkedFiltered.slice(startIdx, startIdx + st.perPage);
        const visibleItems = linkedFiltered.concat(pagedUnlinked);
    
        const itemsHtml = !st.open ? '' : (!visibleItems.length
          ? '<div class="empty" style="padding:10px; font-size:10px;">' + (rawSrc.length ? 'Tidak ada produk asli yang cocok' : '<i class="fas fa-spinner fa-spin"></i> Memuat produk ' + cfg.key.toUpperCase() + '...') + '</div>'
          : visibleItems.map((b, idx) => {
              const code = String(b.kode || '').trim().toUpperCase();
              const domId = 'vpsrc_' + cfg.key + '_' + idx;
              window._vpSrcDomMap[cfg.key + '_' + code] = domId;
              const isSelSrc = !!(window.vpFloatState && window.vpFloatState.type === 'src' && window.vpFloatState.srv === cfg.key && window.vpFloatState.code === code);
              const stTxt = String(b.status || 'READY').toUpperCase();
              const stkNum = parseInt(b.stock !== undefined ? b.stock : 99, 10);
              const isDown = ['GANGGUAN', 'KOSONG', 'CLOSE', 'NONAKTIF', 'OFF', 'MAINTENANCE'].includes(stTxt) || (b.stock !== undefined && b.stock !== '-' && !isNaN(stkNum) && stkNum <= 0);
              const cls = 'vp-node-src' + (b._isLinked ? ' is-linked' : '') + (isDown ? ' is-down' : '') + (isSelSrc ? ' selected' : '');
              const srcTheme = getVpSrcTheme(cfg.key);
              const linksCount = b._links ? b._links.length : 0;
              const badgeAsli = `<span class="badge" style="font-size:7.5px; padding:1px 5px; background:#e2e8f0; color:#334155; border:1px solid #cbd5e1; letter-spacing:.02em;" title="Produk ASLI milik supplier (bukan produk buatan)"><i class="fas fa-database" style="font-size:6.5px;"></i> ASLI</span>`;
              const badgeLink = linksCount > 0 ? `<span class="badge badge-success" style="font-size:8px;">${linksCount} Cab</span>` : '';
              return `<div class="${cls}" id="${domId}" data-code="${esc(code)}" style="background:${srcTheme.bg}; border-color:${srcTheme.border}; border-left:4px solid ${srcTheme.hex};" onmouseenter="hoverVpHighlight('${domId}')" onmouseleave="unhoverVpHighlight()" onclick="onVpSrcNodeClick('${cfg.key}', this.getAttribute('data-code'), '${domId}')">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:4px;">
                  <code style="color:#002dbb; font-weight:800;">${esc(code)}</code>
                  <div style="display:flex; gap:3px; align-items:center;">${badgeAsli}${badgeLink}<button type="button" class="btn-copy-inline" style="background:#002dbb; color:#ffffff; border-color:#002dbb; font-weight:800;" data-code="${esc(code)}" onclick="event.stopPropagation(); branchFromOriginalProduct('${cfg.key}', this.getAttribute('data-code'))" title="Buka Form Lengkap"><i class="fas fa-code-branch"></i> +Cabang</button></div>
                </div>
                <div style="font-size:10px; font-weight:700; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px;" title="${esc(b.nama || code)}">${esc(b.nama || code)}</div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:2px;">
                  <span class="mono text-sub"><b>${fmtRp(b.harga_modal || 0)}</b></span>
                  <span class="${isDown ? 'text-danger' : 'text-success'}" style="font-weight:800;">${isDown ? stTxt : 'READY' + (b.stock !== undefined && b.stock !== '-' ? ' (' + b.stock + ')' : '')}</span>
                </div>
              </div>`;
            }).join(''));
    
        const pagerHtml = (st.open && st.mode === 'all' && unlinkedFiltered.length > st.perPage) ? `<div style="display:flex; justify-content:space-between; align-items:center; padding-top:4px; font-size:9.5px; color:var(--text-sub);"><span>Hal ${st.page}/${totalPages}</span><div style="display:flex; gap:4px;"><button type="button" class="btn btn-outline btn-sm" style="padding:2px 6px; min-height:22px; font-size:9px;" ${st.page<=1?'disabled':''} onclick="changeVpSourcePage('${cfg.key}', -1)">&laquo;</button><button type="button" class="btn btn-outline btn-sm" style="padding:2px 6px; min-height:22px; font-size:9px;" ${st.page>=totalPages?'disabled':''} onclick="changeVpSourcePage('${cfg.key}', 1)">&raquo;</button></div></div>` : '';
    
        const subBarHtml = !st.open ? '' : `<div class="vp-zone-subbar">
          <div style="display:flex; gap:4px; align-items:center;">
            <input type="text" id="vpSrcSearch_${cfg.key}" value="${esc(st.q)}" placeholder="Cari SKU ${cfg.key.toUpperCase()}..." oninput="onVpSourceSearch('${cfg.key}', this.value)" style="padding:4px 7px; font-size:10px; min-height:26px;">
            <button type="button" class="btn btn-sm ${st.mode === 'linked' ? 'btn-success' : 'btn-outline'}" style="padding:2px 7px; min-height:26px; font-size:9px; white-space:nowrap;" onclick="setVpSourceMode('${cfg.key}', '${st.mode === 'linked' ? 'all' : 'linked'}')">${st.mode === 'linked' ? 'Cabang' : 'Semua'}</button>
          </div>
          ${cfg.key === 'api4' ? `<select onchange="onVpSourceCat4Change(this.value)" style="padding:3px 6px; font-size:10px; min-height:26px; font-weight:700;"><option value="">Semua Kategori PPOB (${rawSrc.length})</option>${api4Cats.map(c => `<option value="${esc(c)}" ${st.cat===c?'selected':''}>${esc(c)}</option>`).join('')}</select>` : ''}
        </div>`;
    
        const boxTheme = getVpSrcTheme(cfg.key);
        html += `<div class="vp-zone-box ${cfg.cls}" style="border-color:${boxTheme.border};">
          <div class="vp-zone-head ${cfg.hcls}" id="vpsrc_box_${cfg.key}" style="cursor:pointer; background:linear-gradient(135deg, ${boxTheme.dark} 0%, ${boxTheme.hex} 100%); color:${boxTheme.headText};" onmouseenter="hoverVpHighlight('vpsrc_box_${cfg.key}')" onmouseleave="unhoverVpHighlight()" onclick="toggleVpSourceBox('${cfg.key}')">
    
            <span style="white-space:nowrap;"><i class="fas fa-server"></i> ${cfg.title}</span>
            <span style="display:flex; gap:4px; align-items:center;"><span style="background:rgba(255,255,255,0.22); padding:1px 6px; border-radius:999px; font-size:9px;">${Object.keys(linkedMap).length}/${rawSrc.length}</span><button type="button" class="btn-copy-inline vp-src-color-btn" onclick="event.stopPropagation(); openVpSrcColorEditor('${cfg.key}', '${esc(cfg.title)}', 'vpsrc_box_${cfg.key}')" title="Edit Warna Card ${cfg.title}" style="background:rgba(255,255,255,0.24); border:1px solid rgba(255,255,255,0.45); color:${boxTheme.headText}; padding:2px 6px; font-size:9px; border-radius:6px; margin:0;"><i class="fas fa-pen"></i></button><i class="fas ${st.open ? 'fa-chevron-up' : 'fa-chevron-down'}" style="font-size:10px;"></i></span>
          </div>
          ${subBarHtml}
          ${st.open ? `<div class="vp-zone-body">${itemsHtml}${pagerHtml}</div>` : ''}
    
        </div>`;
      });
      colSrc.innerHTML = html + '</div>';
    
    }
    
    function renderVirtualProductsTable() {
      const colSrc = $('vpColSources');
      const colVirt = $('vpColVirtuals');
      const colTarg = $('vpColTargets');
      if (!colSrc || !colVirt || !colTarg) return;
    
      const q = (($('vpSearchInput') || {}).value || '').toLowerCase().trim();
      const list = window.rawVirtualProducts || [];
      const allItems = list.map(computeVpMapItem);
    
      let nActive = 0, nInactive = 0, nIssue = 0, nCross = 0, nClosed = 0;
    
      allItems.forEach(r => {
        if (r.act) nActive++; else nInactive++;
        if (r.hasIssue) nIssue++;
        if (r.isClosed) nClosed++;
    
        if (r.isCrossApi) nCross++;
      });
      if ($('vpStatTotal')) $('vpStatTotal').innerText = list.length;
      if ($('vpStatActive')) $('vpStatActive').innerText = nActive;
      if ($('vpStatInactive')) $('vpStatInactive').innerText = nInactive;
      if ($('vpStatCross')) $('vpStatCross').innerText = nCross;
      if ($('vpStatIssue')) $('vpStatIssue').innerText = nIssue;
      if ($('vpStatClosed')) $('vpStatClosed').innerText = nClosed;
    
      if ($('vpStatCategories')) $('vpStatCategories').innerText = (window.rawVirtualFilters || []).length;
    
      const filtered = allItems.filter(r => {
        if (window.vpSrcFilterMode !== 'all' && r.srvTarget !== window.vpSrcFilterMode) return false;
        if (window.vpMapFilterMode === 'active' && !r.act) return false;
        if (window.vpMapFilterMode === 'inactive' && r.act) return false;
        if (window.vpMapFilterMode === 'cross' && !r.isCrossApi) return false;
        if (window.vpMapFilterMode === 'issue' && !r.hasIssue) return false;
        if (window.vpMapFilterMode === 'closed' && !r.isClosed) return false;
    
        if (q) {
          const hay = [r.code, r.name, r.target, r.filterTag, r.srvTarget, r.dispServer, r.raw.deskripsi || ''].join(' ').toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });
    
      if ($('vpCountInfo')) $('vpCountInfo').innerText = `Menampilkan ${filtered.length} / ${list.length} jalur`;
      syncVpSrcLegendDots();
    
    
      renderVpSourcesColumnOnly();
    
      const srvOrder = { api1: 1, api2: 2, api3: 3, api4: 4 };
      const sortedVirt = filtered.slice().sort((a, b) => {
        const sa = srvOrder[a.srvTarget] || 9, sb = srvOrder[b.srvTarget] || 9;
        if (sa !== sb) return sa - sb;
        const da = a.dispServer.localeCompare(b.dispServer);
        if (da !== 0) return da;
        return a.code.localeCompare(b.code);
      });
    
      window._vpVirtDomMap = {};
      let virtHtml = '<div class="vp-col-head"><span><i class="fas fa-cubes"></i> 2. Produk Buatan <span class="badge" style="font-size:7px; padding:1px 5px; background:#ede9fe; color:#5b21b6; border:1px solid #c4b5fd;">BUATAN</span></span><small style="font-weight:700; text-transform:none;">Tekan Opsi</small></div>';
      if (!sortedVirt.length) {
        virtHtml += '<div class="empty" style="background:#ffffff; border-radius:12px; border:1.5px dashed #cbd5e1;"><i class="fas fa-diagram-project"></i>Tidak ada produk pada filter ini.</div>';
      } else {
        virtHtml += sortedVirt.map((r, idx) => {
          const domId = 'vpvirt_' + idx;
          window._vpVirtDomMap[r.code] = domId;
          const isSel = (window.vpSelectedNodeCode === r.code);
          const cls = 'vp-node-virt' + (isSel ? ' selected' : '') + (!r.act ? ' is-off' : '') + (r.hasIssue ? ' is-issue' : '') + (r.isClosed ? ' is-closed' : '') + (r.isCrossApi ? ' is-cross' : '');
    
          const srcTheme = getVpSrcTheme(r.srvTarget);
          const labaTxt = r.modal > 0 ? (r.margin >= 0 ? `+${fmtRp(r.margin)}` : `${fmtRp(r.margin)} RUGI`) : 'Modal 0';
          const labaCls = (r.modal > 0 && r.margin <= 0) ? 'text-danger' : 'text-success';
          const flowBadge = r.isCrossApi
            ? `<span class="badge badge-purple" style="font-size:7.5px; padding:1px 5px;">${r.srvTarget.toUpperCase()}&rarr;${r.dispServer.toUpperCase()}</span>`
            : `<span class="badge badge-user" style="font-size:7.5px; padding:1px 5px; background:${srcTheme.bg} !important; color:${srcTheme.text} !important; border-color:${srcTheme.border} !important;">${r.srvTarget.toUpperCase()}&rarr;${r.dispServer.toUpperCase()}</span>`;
          return `<div class="${cls}" id="${domId}" style="background:${srcTheme.bg}; border-color:${srcTheme.border}; border-left:5px solid ${srcTheme.hex};" onmouseenter="hoverVpHighlight('${domId}')" onmouseleave="unhoverVpHighlight()" onclick="selectVpMapNode('${esc(r.code)}', '${domId}')">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:6px;">
              <div style="display:flex; align-items:center; gap:5px; min-width:0;">
                <span class="badge ${r.act ? 'badge-success' : 'badge-fail'}" style="font-size:7.5px; padding:1px 5px;">${r.act ? 'ON' : 'OFF'}</span>
                <span class="badge" style="font-size:7.5px; padding:1px 5px; background:#ede9fe; color:#5b21b6; border:1px solid #c4b5fd; letter-spacing:.02em;" title="Produk BUATAN (alias) di atas produk asli"><i class="fas fa-cubes" style="font-size:6.5px;"></i> BUATAN</span>
                ${r.hasIssue ? '<span class="badge badge-fail" style="font-size:7px; padding:1px 4px;" title="Jual Rugi / Konfigurasi Bermasalah"><i class="fas fa-triangle-exclamation"></i></span>' : (r.isClosed ? '<span class="badge badge-pending" style="font-size:7px; padding:1px 4px;" title="Stok Kosong / Supplier Gangguan"><i class="fas fa-ban"></i></span>' : '')}
                <code style="font-size:10px; color:${srcTheme.hex}; font-weight:800;">${esc(r.code)}</code>
                <span style="font-size:10.5px; font-weight:700; color:${srcTheme.text}; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="${esc(r.name)}">${esc(r.name)}</span>
              </div>
              <b class="mono" style="font-size:10.5px; color:${srcTheme.hex}; white-space:nowrap;">${fmtRp(r.hargaJual)}</b>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; margin-top:3px; font-size:9.5px;">
              <div style="display:flex; align-items:center; gap:4px;">${flowBadge}<span class="mono text-sub">Target: <b>${esc(r.target)}</b></span></div>
              <small class="mono ${labaCls}" style="font-weight:800; white-space:nowrap;">${labaTxt}</small>
            </div>
          </div>`;
        }).join('');
      }
      colVirt.innerHTML = virtHtml;
    
      const targetMaps = { api1: {}, api2: {}, api3: {} };
      const defFilters = (window.rawVirtualFilters || []).map(f => f.name);
      if (!sortedVirt.length && !q && window.vpMapFilterMode === 'all') {
        defFilters.forEach(fn => { if (!targetMaps.api1[fn]) targetMaps.api1[fn] = []; });
      }
      sortedVirt.forEach(r => {
        if (!targetMaps[r.dispServer][r.filterTag]) targetMaps[r.dispServer][r.filterTag] = [];
        targetMaps[r.dispServer][r.filterTag].push(r);
      });
    
      const vpCatPalette = [
        { hex: '#7c3aed', bg: '#f5f3ff', border: '#c4b5fd', text: '#5b21b6' },
        { hex: '#0284c7', bg: '#f0f9ff', border: '#7dd3fc', text: '#0369a1' },
        { hex: '#059669', bg: '#ecfdf5', border: '#6ee7b7', text: '#047857' },
        { hex: '#ea580c', bg: '#fff7ed', border: '#fdba74', text: '#c2410c' },
        { hex: '#db2777', bg: '#fdf2f8', border: '#f9a8d4', text: '#be185d' },
        { hex: '#2563eb', bg: '#eff6ff', border: '#93c5fd', text: '#1d4ed8' },
        { hex: '#d97706', bg: '#fffbeb', border: '#fcd34d', text: '#b45309' },
        { hex: '#0d9488', bg: '#f0fdfa', border: '#5eead4', text: '#0f766e' },
        { hex: '#c026d3', bg: '#fdf4ff', border: '#f0abfc', text: '#a21caf' },
        { hex: '#4f46e5', bg: '#eef2ff', border: '#a5b4fc', text: '#4338ca' },
        { hex: '#65a30d', bg: '#f7fee7', border: '#bef264', text: '#4d7c0f' },
        { hex: '#e11d48', bg: '#fff1f2', border: '#fda4af', text: '#be123c' }
      ];
      const getVpCatTheme = idx => {
        if (idx < vpCatPalette.length) return vpCatPalette[idx];
        const hue = Math.round((idx * 137.508) % 360);
        return { hex: `hsl(${hue}, 72%, 45%)`, bg: `hsl(${hue}, 85%, 97%)`, border: `hsl(${hue}, 70%, 78%)`, text: `hsl(${hue}, 72%, 30%)` };
      };
      window._vpCatDomMap = {};
      window._vpCatThemeMap = {};
      let _vpCatColorIdx = 0;
      colTarg.classList.toggle('is-sticky', getEffectiveVpZoom() <= 1.01);
      let targHtml = '<div class="vp-col-head"><span><i class="fas fa-globe"></i> 3. Etalase Tampil</span><small style="font-weight:700; text-transform:none;">Tujuan</small></div>';
      [['api1', 'ETALASE API 1', 'dst-api1', 'h-api1'], ['api2', 'ETALASE API 2', 'dst-api2', 'h-api2'], ['api3', 'ETALASE API 3', 'dst-api2', 'h-api2']].forEach(([ck, label, boxCls, hCls]) => {
        const cats = Object.entries(targetMaps[ck]);
        const totalInDst = cats.reduce((s, e) => s + e[1].length, 0);
        const catsHtml = !cats.length
          ? `<div class="empty" style="padding:8px; font-size:9.5px;">Kosong</div>`
          : cats.map(([catName, items], cIdx) => {
              const catDomId = 'vpcat_' + ck + '_' + cIdx;
              const catKey = ck + '::' + catName;
              window._vpCatDomMap[catKey] = catDomId;
              const theme = getVpCatTheme(_vpCatColorIdx++);
              window._vpCatThemeMap[catKey] = theme;
              const catIssue = items.some(x => x.hasIssue);
              const actCnt = items.filter(x => x.act).length;
              const crossCnt = items.filter(x => x.isCrossApi).length;
              const prodPillsHtml = items.length ? `<div class="vp-cat-prod-list">${items.map(it => `<span class="vp-cat-prod-pill" style="background:${it.act ? '#ffffff' : '#f1f5f9'}; border:1px solid ${it.hasIssue ? '#fca5a5' : theme.border}; color:${it.hasIssue ? '#dc2626' : theme.text};" onclick="event.stopPropagation(); selectVpMapNode('${esc(it.code)}')" title="${esc(it.name)} (${fmtRp(it.hargaJual)})">${esc(it.code)}</span>`).join('')}</div>` : '';
              return `<div class="vp-node-cat ${catIssue ? 'has-issue' : ''}" id="${catDomId}" data-cat="${esc(catName)}" style="background:${theme.bg}; border-color:${theme.border}; border-left:5px solid ${theme.hex};" onmouseenter="hoverVpHighlight('${catDomId}')" onmouseleave="unhoverVpHighlight()" onclick="onVpCatNodeClick('${ck}', this.getAttribute('data-cat'), '${catDomId}')">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:4px;">
                  <b style="font-size:10.5px; color:${theme.text}; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><i class="fas fa-folder-open" style="color:${theme.hex};"></i> ${esc(catName)}</b>
                  <div style="display:flex; align-items:center; gap:3px; flex-shrink:0;">${catIssue ? '<span class="badge badge-fail" style="font-size:7px; padding:1px 4px;" title="Ada produk bermasalah"><i class="fas fa-triangle-exclamation"></i></span>' : ''}<button type="button" class="btn-copy-inline" data-cat="${esc(catName)}" onclick="event.stopPropagation(); openAddForCategory('${ck}', this.getAttribute('data-cat'))" title="Tambah produk langsung ke ${esc(catName)} (${ck.toUpperCase()})"><i class="fas fa-plus"></i></button></div>
                </div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:3px;">
                  <small class="text-sub" style="font-size:9px;">${actCnt}/${items.length} aktif</small>
                  ${crossCnt > 0 ? `<span class="badge badge-purple" style="font-size:7.5px; padding:1px 5px;">${crossCnt} Lintas API</span>` : ''}
                </div>
                ${prodPillsHtml}
              </div>`;
    
            }).join('');
    
        targHtml += `<div class="vp-zone-box ${boxCls}">
          <div class="vp-zone-head ${hCls}" style="${ck === 'api3' ? 'background:linear-gradient(135deg, #4c1d95 0%, #7c3aed 100%);' : ''}">
            <span><i class="fas ${ck === 'api3' ? 'fa-store' : (ck === 'api2' ? 'fa-cubes' : 'fa-globe')}"></i> ${label}</span>
            <span style="background:rgba(255,255,255,0.22); padding:1px 6px; border-radius:999px; font-size:9px;">${totalInDst}</span>
          </div>
          <div class="vp-zone-body">${catsHtml}</div>
        </div>`;
      });
      colTarg.innerHTML = targHtml;
    
      const conns = [];
      sortedVirt.forEach((r, idx) => {
        const srcId = (window._vpSrcDomMap || {})[r.srvTarget + '_' + r.target] || ('vpsrc_box_' + r.srvTarget);
        const virtId = (window._vpVirtDomMap || {})[r.code] || '';
        const catKey = r.dispServer + '::' + r.filterTag;
        const catId = (window._vpCatDomMap || {})[catKey] || '';
        const srcTheme = getVpSrcTheme(r.srvTarget);
        const color = srcTheme.hex;
        const catTheme = (window._vpCatThemeMap || {})[catKey];
        const catColor = catTheme ? catTheme.hex : color;
        const dashed = !!(r.act && r.hasIssue);
        if (srcId && virtId) conns.push({ from: srcId, to: virtId, srcId, virtId, catId, color: srcTheme.hex, dashed, opacity: r.act ? 0.82 : 0.4, order: idx });
        if (virtId && catId) conns.push({ from: virtId, to: catId, srcId, virtId, catId, color: catColor, dashed, opacity: r.act ? 0.85 : 0.4, order: idx });
    
        // GARIS CADANGAN (fallback routing): putus-putus dari simpul buatan ke supplier cadangan.
        if (virtId) {
          const fbList = Array.isArray(r.raw.fallback_suppliers) ? r.raw.fallback_suppliers : [];
          fbList.forEach((fb, fi) => {
            let fSrv = '', fSku = '';
            if (typeof fb === 'string') {
              const m = String(fb).match(/^(api[1-4]|ics|kaje)\s*[:|\/]\s*(.+)$/i);
              if (m) {
                fSrv = m[1].toLowerCase();
                if (fSrv === 'ics') fSrv = 'api3';
                if (fSrv === 'kaje') fSrv = 'api2';
                fSku = m[2].toUpperCase();
              } else if (/^(api[1-4]|ics|kaje)$/i.test(String(fb).trim())) {
                fSrv = String(fb).trim().toLowerCase();
                if (fSrv === 'ics') fSrv = 'api3';
                if (fSrv === 'kaje') fSrv = 'api2';
                fSku = r.target;
              } else {
                const node = (window.rawVirtualProducts || []).find(x => String(x.kode_produk || x.kode || '').toUpperCase() === String(fb).toUpperCase());
                if (node) { fSrv = String(node.target_server || 'api1').toLowerCase(); fSku = String(node.kode_produk_tujuan || '').toUpperCase(); }
              }
            } else if (fb && typeof fb === 'object') {
              fSrv = String(fb.target_server || 'api1').toLowerCase();
              fSku = String(fb.kode_produk_tujuan || fb.sku || '').toUpperCase();
            }
            if (!fSrv) return;
            const fbSrcId = (window._vpSrcDomMap || {})[fSrv + '_' + fSku] || ('vpsrc_box_' + fSrv);
            const fbTheme = getVpSrcTheme(fSrv);
            if ($(fbSrcId) && virtId) {
              conns.push({ from: virtId, to: fbSrcId, srcId: fbSrcId, virtId, catId: '', color: fbTheme.hex, dashed: true, opacity: r.act ? 0.55 : 0.25, order: 900 + fi, fb: true });
            }
          });
        }
      });
      window.vpPendingConns = conns;
      applyVpBoardZoom();
    
      if (window.vpFloatState) {
        refreshVpFloatToolsAfterRender();
      }
      if (window.vpHighlightDomId) applyVpHighlightVisual(window.vpHighlightDomId);
    }
    
    function drawVpMapLines() {
      const board = $('vpMapBoard');
      const svg = $('vpMapSvg');
      if (!board || !svg) return;
      const w = board.offsetWidth || 100;
      const h = board.offsetHeight || 100;
      svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
      svg.style.width = w + 'px';
      svg.style.height = h + 'px';
      const boardRect = board.getBoundingClientRect();
      const sx = board.offsetWidth > 0 ? (boardRect.width / board.offsetWidth) : 1;
      const sy = board.offsetHeight > 0 ? (boardRect.height / board.offsetHeight) : 1;
    
      const conns = (window.vpPendingConns || []).slice();
      const rectCache = {};
      const getR = id => {
        if (rectCache[id] !== undefined) return rectCache[id];
        const el = $(id);
        rectCache[id] = el ? el.getBoundingClientRect() : null;
        return rectCache[id];
      };
    
      const outGroups = {};
      const inGroups = {};
      conns.forEach((c, idx) => {
        if (!getR(c.from) || !getR(c.to)) return;
        if (!outGroups[c.from]) outGroups[c.from] = [];
        outGroups[c.from].push(idx);
        if (!inGroups[c.to]) inGroups[c.to] = [];
        inGroups[c.to].push(idx);
      });
    
      Object.values(outGroups).forEach(arr => {
        arr.sort((ia, ib) => getR(conns[ia].to).top - getR(conns[ib].to).top);
      });
      Object.values(inGroups).forEach(arr => {
        arr.sort((ia, ib) => getR(conns[ia].from).top - getR(conns[ib].from).top);
      });
    
      let paths = '';
      conns.forEach((c, idx) => {
        const fR = getR(c.from);
        const tR = getR(c.to);
        if (!fR || !tR) return;
        const oArr = outGroups[c.from] || [idx];
        const iArr = inGroups[c.to] || [idx];
        const oIdx = oArr.indexOf(idx);
        const iIdx = iArr.indexOf(idx);
        const fH = fR.height / sy;
        const tH = tR.height / sy;
        const oOff = oArr.length > 1 ? ((oIdx / (oArr.length - 1)) - 0.5) * Math.min(fH * 0.72, oArr.length * 3.2) : 0;
        const iOff = iArr.length > 1 ? ((iIdx / (iArr.length - 1)) - 0.5) * Math.min(tH * 0.72, iArr.length * 3.2) : 0;
    
        const x1 = (fR.right - boardRect.left) / sx;
        const y1 = (fR.top + fR.height / 2 - boardRect.top) / sy + oOff;
        const x2 = (tR.left - boardRect.left) / sx;
        const y2 = (tR.top + tR.height / 2 - boardRect.top) / sy + iOff;
        const dx = Math.abs(x2 - x1);
        const cx1 = x1 + dx * 0.45;
        const cx2 = x2 - dx * 0.45;
        const dash = c.dashed ? ' stroke-dasharray="5,4"' : '';
        paths += `<path class="vp-edge" data-src="${esc(c.srcId)}" data-virt="${esc(c.virtId)}" data-cat="${esc(c.catId)}" data-fb="${c.fb ? '1' : ''}" d="M ${x1.toFixed(1)} ${y1.toFixed(1)} C ${cx1.toFixed(1)} ${y1.toFixed(1)}, ${cx2.toFixed(1)} ${y2.toFixed(1)}, ${x2.toFixed(1)} ${y2.toFixed(1)}" fill="none" stroke="${c.color}" stroke-width="1.8" stroke-opacity="${c.opacity !== undefined ? c.opacity : 0.72}"${dash} stroke-linecap="round"/>`;
    
        paths += `<circle class="vp-edge" data-src="${esc(c.srcId)}" data-virt="${esc(c.virtId)}" data-cat="${esc(c.catId)}" cx="${x1.toFixed(1)}" cy="${y1.toFixed(1)}" r="2.5" fill="${c.color}"/><circle class="vp-edge" data-src="${esc(c.srcId)}" data-virt="${esc(c.virtId)}" data-cat="${esc(c.catId)}" cx="${x2.toFixed(1)}" cy="${y2.toFixed(1)}" r="2.5" fill="${c.color}"/>`;
      });
      svg.innerHTML = paths;
      if (window.vpHighlightDomId) applyVpHighlightVisual(window.vpHighlightDomId);
    }
    
    function applyVpHighlightVisual(domId) {
      const svg = $('vpMapSvg');
      if (!svg) return;
      const edges = svg.querySelectorAll('.vp-edge');
      document.querySelectorAll('#vpMapGrid .hl').forEach(el => el.classList.remove('hl'));
      if (!domId) {
        edges.forEach(e => {
          e.style.opacity = '';
          if (e.tagName === 'path') e.setAttribute('stroke-width', '1.8');
        });
        if ($('btnVpResetHighlight')) $('btnVpResetHighlight').style.display = 'none';
        return;
      }
      const connectedNodes = new Set([domId]);
      edges.forEach(e => {
        const s = e.getAttribute('data-src'), v = e.getAttribute('data-virt'), ct = e.getAttribute('data-cat');
        const match = (s === domId || v === domId || ct === domId);
        if (match) {
          e.style.opacity = '1';
          if (e.tagName === 'path') e.setAttribute('stroke-width', '3.4');
          if (s) connectedNodes.add(s);
          if (v) connectedNodes.add(v);
          if (ct) connectedNodes.add(ct);
        } else {
          e.style.opacity = '0.10';
          if (e.tagName === 'path') e.setAttribute('stroke-width', '1.2');
        }
      });
      connectedNodes.forEach(id => { const el = $(id); if (el) el.classList.add('hl'); });
      if ($('btnVpResetHighlight')) $('btnVpResetHighlight').style.display = window.vpHighlightDomId ? 'inline-flex' : 'none';
    }
    
    function hoverVpHighlight(domId) {
      if (!window.vpHighlightDomId) applyVpHighlightVisual(domId);
    }
    function unhoverVpHighlight() {
      if (!window.vpHighlightDomId) applyVpHighlightVisual('');
    }
    function clearVpHighlight() {
      window.vpHighlightDomId = '';
      closeVpFloatTools();
      applyVpHighlightVisual('');
    }
    
    const VP_FLOAT_LS_KEY = 'dt17_vp_float_prefs';
    window.vpFloatPrefs = { scale: 1.0, pinned: false, left: null, top: null };
    window.vpFloatManualPos = null;
    window._vpJustDraggedFloat = false;
    window._vpFloatDragCtx = { active: false, startX: 0, startY: 0, initL: 0, initT: 0 };
    
    function loadVpFloatPrefs() {
      try {
        const saved = JSON.parse(localStorage.getItem(VP_FLOAT_LS_KEY) || '{}');
        if (saved && typeof saved === 'object') {
          if (typeof saved.scale === 'number' && !isNaN(saved.scale)) {
            window.vpFloatPrefs.scale = Math.max(0.6, Math.min(2.2, Math.round(saved.scale * 10) / 10));
          }
          window.vpFloatPrefs.pinned = !!saved.pinned;
          if (typeof saved.left === 'number' && typeof saved.top === 'number') {
            window.vpFloatPrefs.left = saved.left;
            window.vpFloatPrefs.top = saved.top;
          }
        }
      } catch (e) {}
    }
    loadVpFloatPrefs();
    
    function saveVpFloatPrefs() {
      try { localStorage.setItem(VP_FLOAT_LS_KEY, JSON.stringify(window.vpFloatPrefs)); } catch (e) {}
    }
    
    function bindVpFloatOutsideClick() {
      if (window._vpFloatOutsideBound) return;
      window._vpFloatOutsideBound = true;
      document.addEventListener('click', (e) => {
        if (window._vpJustDraggedFloat) return;
        const pop = $('vpNodeFloatTools');
        if (!pop || pop.style.display === 'none') return;
        if (pop.contains(e.target)) return;
        if (e.target.closest('.vp-node-src, .vp-node-virt, .vp-node-cat, .vp-src-color-btn, .modal')) return;
    
        closeVpFloatTools();
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeVpFloatTools();
      });
    }
    bindVpFloatOutsideClick();
    
    window.addEventListener('resize', () => {
      if (currentActiveTab === 'virtualprod') {
        applyVpBoardZoom();
        if (window.vpFloatState && window.vpFloatState.domId) positionVpFloatTools(window.vpFloatState.domId);
      }
    });
    window.addEventListener('scroll', () => {
      if (currentActiveTab === 'virtualprod') {
        if (window.innerWidth >= 960) requestAnimationFrame(drawVpMapLines);
        if (window.vpFloatState && window.vpFloatState.domId && !window.vpFloatManualPos && !window.vpFloatPrefs.pinned) {
          positionVpFloatTools(window.vpFloatState.domId);
        }
      }
    }, { passive: true });
    
    function clampVpFloatPos() {
      const pop = $('vpNodeFloatTools');
      if (!pop || pop.style.display === 'none') return;
      const bz = (typeof getBodyZoom === 'function') ? getBodyZoom() : 1;
      const vpW = window.innerWidth / bz;
      const vpH = window.innerHeight / bz;
      const r = pop.getBoundingClientRect();
      const popW = r.width / bz;
      const popH = r.height / bz;
      let left = parseFloat(pop.style.left);
      let top = parseFloat(pop.style.top);
      if (isNaN(left)) left = r.left / bz;
      if (isNaN(top)) top = r.top / bz;
      const maxLeft = popW < (vpW - 12) ? (vpW - popW - 6) : (vpW - 90);
      const minLeft = popW < (vpW - 12) ? 6 : -(popW - 90);
      left = Math.max(minLeft, Math.min(left, maxLeft));
      top = Math.max(6, Math.min(top, Math.max(20, vpH - Math.min(popH, 80))));
      pop.style.left = Math.round(left) + 'px';
      pop.style.top = Math.round(top) + 'px';
      if (window.vpFloatManualPos) window.vpFloatManualPos = { left: Math.round(left), top: Math.round(top) };
      if (window.vpFloatPrefs.pinned) {
        window.vpFloatPrefs.left = Math.round(left);
        window.vpFloatPrefs.top = Math.round(top);
        saveVpFloatPrefs();
      }
    }
    
    function stepVpFloatSize(delta) {
      const cur = window.vpFloatPrefs.scale || 1.0;
      const next = Math.max(0.6, Math.min(2.2, Math.round((cur + delta) * 10) / 10));
      window.vpFloatPrefs.scale = next;
      saveVpFloatPrefs();
      const inner = $('vpFloatInner');
      if (inner) inner.style.zoom = next;
      if ($('vpFloatSizeBadge')) $('vpFloatSizeBadge').innerText = Math.round(next * 100) + '%';
      clampVpFloatPos();
    }
    
    function toggleVpFloatPin() {
      window.vpFloatPrefs.pinned = !window.vpFloatPrefs.pinned;
      const pop = $('vpNodeFloatTools');
      if (window.vpFloatPrefs.pinned && pop) {
        const bz = (typeof getBodyZoom === 'function') ? getBodyZoom() : 1;
        const r = pop.getBoundingClientRect();
        window.vpFloatPrefs.left = Math.round(r.left / bz);
        window.vpFloatPrefs.top = Math.round(r.top / bz);
        window.vpFloatManualPos = { left: window.vpFloatPrefs.left, top: window.vpFloatPrefs.top };
        toast('info', 'Posisi Dikunci', 'Modal akan tetap muncul di posisi ini');
      } else {
        window.vpFloatPrefs.left = null;
        window.vpFloatPrefs.top = null;
        toast('info', 'Posisi Otomatis', 'Modal kembali muncul di sebelah produk yang ditekan');
      }
      saveVpFloatPrefs();
      const pinBtn = $('vpFloatPinBtn');
      if (pinBtn) pinBtn.classList.toggle('active', window.vpFloatPrefs.pinned);
    }
    
    function initVpFloatDrag() {
      const bar = $('vpFloatDragBar');
      const pop = $('vpNodeFloatTools');
      if (!bar || !pop) return;
      if (!bar._vpDragBound) {
        bar._vpDragBound = true;
        const onStart = (e) => {
          if (e.button && e.button !== 0) return;
          if (e.target && e.target.closest('button, input, select, a, label, .vp-no-drag')) return;
          const bz = (typeof getBodyZoom === 'function') ? getBodyZoom() : 1;
          const cx = e.touches ? e.touches[0].clientX : e.clientX;
          const cy = e.touches ? e.touches[0].clientY : e.clientY;
          const r = pop.getBoundingClientRect();
          window._vpFloatDragCtx = { active: true, startX: cx, startY: cy, initL: r.left / bz, initT: r.top / bz };
          window._vpJustDraggedFloat = false;
          bar.style.cursor = 'grabbing';
          if (!e.touches) e.preventDefault();
        };
        bar.addEventListener('mousedown', onStart);
        bar.addEventListener('touchstart', onStart, { passive: true });
      }
      if (!window._vpFloatGlobalDragBound) {
        window._vpFloatGlobalDragBound = true;
        const onMove = (e) => {
          const ctx = window._vpFloatDragCtx;
          if (!ctx || !ctx.active) return;
          const pEl = $('vpNodeFloatTools');
          if (!pEl) return;
          const cx = e.touches ? e.touches[0].clientX : e.clientX;
          const cy = e.touches ? e.touches[0].clientY : e.clientY;
          const bz = (typeof getBodyZoom === 'function') ? getBodyZoom() : 1;
          const dx = (cx - ctx.startX) / bz;
          const dy = (cy - ctx.startY) / bz;
          if (Math.abs(dx) > 2 || Math.abs(dy) > 2) window._vpJustDraggedFloat = true;
          const nl = Math.round(ctx.initL + dx);
          const nt = Math.round(ctx.initT + dy);
          pEl.style.left = nl + 'px';
          pEl.style.top = nt + 'px';
          window.vpFloatManualPos = { left: nl, top: nt };
          if (e.cancelable) e.preventDefault();
        };
        const onEnd = () => {
          const ctx = window._vpFloatDragCtx;
          if (!ctx || !ctx.active) return;
          ctx.active = false;
          const bEl = $('vpFloatDragBar');
          if (bEl) bEl.style.cursor = 'grab';
          clampVpFloatPos();
          if (window._vpJustDraggedFloat) {
            setTimeout(() => { window._vpJustDraggedFloat = false; }, 140);
          }
        };
        window.addEventListener('mousemove', onMove, { passive: false });
        window.addEventListener('mouseup', onEnd);
        window.addEventListener('touchmove', onMove, { passive: false });
        window.addEventListener('touchend', onEnd);
      }
    }
    
    function positionVpFloatTools(domId) {
      const pop = $('vpNodeFloatTools');
      if (!pop) return;
      pop.style.width = 'auto';
      pop.style.display = 'block';
      if (window.vpFloatPrefs.pinned && typeof window.vpFloatPrefs.left === 'number' && typeof window.vpFloatPrefs.top === 'number') {
        pop.style.left = window.vpFloatPrefs.left + 'px';
        pop.style.top = window.vpFloatPrefs.top + 'px';
        clampVpFloatPos();
        return;
      }
      if (window.vpFloatManualPos) {
        pop.style.left = window.vpFloatManualPos.left + 'px';
        pop.style.top = window.vpFloatManualPos.top + 'px';
        clampVpFloatPos();
        return;
      }
      const node = $(domId);
      if (!node) return;
      const bz = (typeof getBodyZoom === 'function') ? getBodyZoom() : 1;
      const r = node.getBoundingClientRect();
      const vpW = window.innerWidth / bz;
      const vpH = window.innerHeight / bz;
      const popRect = pop.getBoundingClientRect();
      const popW = (popRect.width / bz) || 320;
      const popH = (popRect.height / bz) || 280;
    
      let left = (r.right / bz) + 12;
      if (left + popW > vpW - 10) {
        left = (r.left / bz) - popW - 12;
      }
      if (left < 10 || left + popW > vpW - 10) {
        left = Math.max(10, Math.min((r.left / bz), vpW - popW - 10));
      }
    
      let top = (r.top / bz) - 8;
      const minTop = 58 / bz;
      const maxTop = Math.max(minTop, vpH - popH - (window.innerWidth <= 768 ? 90 : 18));
      if (top > maxTop) top = maxTop;
      if (top < minTop) top = minTop;
    
      pop.style.left = Math.round(left) + 'px';
      pop.style.top = Math.round(top) + 'px';
      clampVpFloatPos();
    }
    
    function setVpFloatContent(innerHtml, domId) {
      const pop = $('vpNodeFloatTools');
      if (!pop) return;
      const sc = window.vpFloatPrefs.scale || 1.0;
      const pct = Math.round(sc * 100);
      const isPinned = !!window.vpFloatPrefs.pinned;
      pop.innerHTML = `<div class="vp-float-dragbar" id="vpFloatDragBar" title="Seret untuk menggeser kotak ke mana saja">
          <span style="display:flex; align-items:center; gap:5px; font-size:9.5px; font-weight:800; color:#002dbb;"><i class="fas fa-arrows-up-down-left-right"></i> Geser Kotak</span>
          <div class="vp-no-drag" style="display:flex; align-items:center; gap:4px;">
            <button type="button" id="vpFloatPinBtn" class="vp-size-btn ${isPinned ? 'active' : ''}" onclick="toggleVpFloatPin()" title="${isPinned ? 'Posisi Dikunci' : 'Kunci Posisi'}"><i class="fas fa-thumbtack"></i></button>
            <button type="button" class="vp-size-btn" onclick="stepVpFloatSize(-0.1)" title="Perkecil Modal"><i class="fas fa-minus"></i></button>
            <span id="vpFloatSizeBadge" style="font-size:9.5px; font-weight:800; font-family:monospace; color:#00174f; min-width:34px; text-align:center;">${pct}%</span>
            <button type="button" class="vp-size-btn" onclick="stepVpFloatSize(0.1)" title="Perbesar Modal"><i class="fas fa-plus"></i></button>
            <button type="button" class="modal-close" style="width:22px; height:22px; font-size:10px; margin-left:3px;" onclick="closeVpFloatTools()" title="Tutup"><i class="fas fa-xmark"></i></button>
          </div>
        </div>
        <div class="vp-float-inner" id="vpFloatInner" style="zoom:${sc};">${innerHtml}</div>`;
      initVpFloatDrag();
      positionVpFloatTools(domId);
    }
    
    function closeVpFloatTools() {
      window.vpFloatState = null;
      window.vpFloatManualPos = null;
      window.vpSelectedNodeCode = '';
      window.vpHighlightDomId = '';
      const pop = $('vpNodeFloatTools');
      if (pop) pop.style.display = 'none';
      document.querySelectorAll('#vpMapGrid .selected').forEach(el => el.classList.remove('selected'));
      applyVpHighlightVisual('');
    }
    
    function onVpSrcNodeClick(srv, code, domId) {
      window.vpFloatManualPos = null;
      window.vpSelectedNodeCode = '';
      window.vpHighlightDomId = domId;
      window.vpFloatState = { type: 'src', srv, code, domId };
      renderVirtualProductsTable();
    }
    
    function selectVpMapNode(code, domId) {
      const clean = String(code || '').trim().toUpperCase();
      window.vpFloatManualPos = null;
      window.vpSelectedNodeCode = clean;
      window.vpHighlightDomId = domId || (window._vpVirtDomMap && window._vpVirtDomMap[clean]) || '';
      window.vpFloatState = { type: 'virt', code: clean, domId: window.vpHighlightDomId };
      renderVirtualProductsTable();
    }
    
    function onVpCatNodeClick(dispSrv, catName, domId) {
      window.vpFloatManualPos = null;
      window.vpSelectedNodeCode = '';
      window.vpHighlightDomId = domId;
      window.vpFloatState = { type: 'cat', dispSrv, catName, domId };
      renderVirtualProductsTable();
    }
    
    function refreshVpFloatToolsAfterRender() {
      const st = window.vpFloatState;
      if (!st) return;
      const pop = $('vpNodeFloatTools');
      const ae = document.activeElement;
      if (pop && ae && pop.contains(ae) && (ae.tagName === 'INPUT' || ae.tagName === 'SELECT')) return;
      if (st.type === 'virt') {
        const exists = (window.rawVirtualProducts || []).some(x => String(x.kode_produk || x.kode || '').trim().toUpperCase() === st.code);
        if (!exists) { closeVpFloatTools(); return; }
        const newDom = (window._vpVirtDomMap && window._vpVirtDomMap[st.code]) || st.domId;
        st.domId = newDom;
        renderVpFloatToolsForVirt(st.code, newDom);
      } else if (st.type === 'src') {
        const newDom = (window._vpSrcDomMap && window._vpSrcDomMap[st.srv + '_' + st.code]) || st.domId;
        st.domId = newDom;
        renderVpFloatToolsForSrc(st.srv, st.code, newDom);
      } else if (st.type === 'src_color') {
        st.domId = 'vpsrc_box_' + st.srv;
        renderVpSrcColorEditor(st.srv, st.title, st.domId);
    
      } else if (st.type === 'cat') {
        const newDom = (window._vpCatDomMap && window._vpCatDomMap[st.dispSrv + '::' + st.catName]) || st.domId;
        st.domId = newDom;
        renderVpFloatToolsForCat(st.dispSrv, st.catName, newDom);
      }
    }
    
    function renderVpFloatToolsForSrc(srv, code, domId) {
      const bObj = getBenchmarkDetailByServerAndCode(srv, code) || { kode: code, nama: code, harga_modal: 0, status: 'READY', stock: '-', deskripsi: '' };
      const modal = parseInt(bObj.harga_modal || 0, 10);
      const stTxt = String(bObj.status || 'READY').toUpperCase();
      const stk = bObj.stock !== undefined ? String(bObj.stock) : '-';
      const desc = String(bObj.deskripsi || bObj.keterangan || '-').trim();
      const existing = (window.rawVirtualProducts || []).filter(vp => String(vp.target_server || 'api1').toLowerCase() === srv && String(vp.kode_produk_tujuan || vp.target_kode || '').toUpperCase() === code);
      const filters = window.rawVirtualFilters || [];
      const defDisp = (srv === 'api3') ? 'api3' : ((srv === 'api2') ? 'api2' : 'api1');
      const sugPrice = modal > 0 ? (modal + 1500) : '';
      const filterOpts = filters.length ? filters.map(f => `<option value="${esc(f.name)}">${esc(f.name)}</option>`).join('') : '<option value="">-- Buat Kategori Dulu --</option>';
      const branchPills = existing.length ? existing.map(vp => {
        const vc = String(vp.kode_produk || vp.kode || '').toUpperCase();
        return `<span class="vp-quick-chip" onclick="selectVpMapNode('${esc(vc)}')" title="Klik untuk kelola ${esc(vc)}">${esc(vc)} (${fmtRp(vp.harga_jual || vp.harga || 0)})</span>`;
      }).join('') : '<span class="text-sub" style="font-size:9.5px;">Belum ada cabang buatan</span>';
    
      const html = `
        <div class="vp-float-head">
          <div>
            <span class="badge ${srv === 'api4' ? 'badge-success' : (srv === 'api3' ? 'badge-purple' : (srv === 'api2' ? 'badge-cyan' : 'badge-user'))}" style="font-size:8.5px;">PRODUK ASLI ${srv.toUpperCase()}</span>
            <div style="font-size:13px; font-weight:900; margin-top:2px;">${esc(bObj.nama || code)} <code style="font-size:11px;">${esc(code)}</code></div>
            <div style="font-size:10px; color:var(--text-sub); margin-top:2px;">Modal: <b class="mono text-blue">${fmtRp(modal)}</b> &bull; Stok: <b>${esc(stk)}</b> (${esc(stTxt)})</div>
          </div>
        </div>
        <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:6px 8px; font-size:9.5px; color:#334155; margin-bottom:8px; max-height:54px; overflow-y:auto;">${esc(desc || '-')}</div>
        <div style="margin-bottom:9px;">
          <small style="font-size:9.5px; font-weight:800; color:#002dbb;">CABANG SUDAH TERPASANG (${existing.length}):</small>
          <div class="vp-chip-row">${branchPills}</div>
        </div>
        <div style="background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:10px; padding:9px;">
          <div style="font-size:10px; font-weight:900; color:#002dbb; margin-bottom:6px;"><i class="fas fa-bolt text-warn"></i> BUAT PRODUK BUATAN CEPAT</div>
          <div class="grid grid-2" style="gap:6px; margin-bottom:6px;">
            <div><label style="font-size:9px;">Kode Buatan Baru</label><input type="text" id="vpPopNewKode" placeholder="Misal: KDA-${esc(code)}" style="padding:5px 7px; font-size:11px; text-transform:uppercase; font-weight:800;"><div class="vp-chip-row"><span class="vp-quick-chip" onclick="$('vpPopNewKode').value='${esc(code)}'">Pakai ${esc(code)}</span><span class="vp-quick-chip" onclick="$('vpPopNewKode').value='KDA_${esc(code)}'">KDA_${esc(code)}</span></div></div>
            <div><label style="font-size:9px;">Nama Tampil</label><input type="text" id="vpPopNewNama" value="${esc(bObj.nama || code)}" style="padding:5px 7px; font-size:11px;"></div>
          </div>
          <div class="grid grid-2" style="gap:6px; margin-bottom:6px;">
            <div><label style="font-size:9px;">Tampil di Etalase</label><select id="vpPopNewDisp" style="padding:5px 7px; font-size:10.5px; font-weight:700;"><option value="api1" ${defDisp==='api1'?'selected':''}>Etalase API 1</option><option value="api2" ${defDisp==='api2'?'selected':''}>Etalase API 2</option><option value="api3" ${defDisp==='api3'?'selected':''}>Etalase API 3</option></select></div>
            <div><label style="font-size:9px;">Kategori Filter</label><select id="vpPopNewFilter" style="padding:5px 7px; font-size:10.5px; font-weight:700;">${filterOpts}</select></div>
          </div>
          <div style="margin-bottom:8px;">
            <label style="font-size:9px;">Harga Jual (Rp) <span id="vpPopNewLaba" class="mono text-success" style="text-transform:none;"></span></label>
            <input type="number" id="vpPopNewHarga" value="${sugPrice}" min="1" oninput="updateVpPopNewLaba(${modal})" style="padding:5px 8px; font-size:12px; font-weight:800; color:#059669;">
            <div class="vp-chip-row">
              <span class="vp-quick-chip" onclick="setVpPopQuickMargin('vpPopNewHarga', ${modal}, 500, 'vpPopNewLaba')">+500</span>
              <span class="vp-quick-chip" onclick="setVpPopQuickMargin('vpPopNewHarga', ${modal}, 1000, 'vpPopNewLaba')">+1.000</span>
              <span class="vp-quick-chip" onclick="setVpPopQuickMargin('vpPopNewHarga', ${modal}, 1500, 'vpPopNewLaba')">+1.500</span>
              <span class="vp-quick-chip" onclick="setVpPopQuickMargin('vpPopNewHarga', ${modal}, 2000, 'vpPopNewLaba')">+2.000</span>
              <span class="vp-quick-chip" onclick="setVpPopQuickMargin('vpPopNewHarga', ${modal}, 5000, 'vpPopNewLaba')">+5.000</span>
            </div>
          </div>
          <div style="display:flex; gap:6px;">
            <button type="button" class="btn btn-success btn-sm" id="btnVpPopCreate" style="flex:1;" data-code="${esc(code)}" onclick="submitVpPopQuickCreate('${srv}', this.getAttribute('data-code'))"><i class="fas fa-bolt"></i> Buat Sekarang</button>
            <button type="button" class="btn btn-outline btn-sm" data-code="${esc(code)}" onclick="branchFromOriginalProduct('${srv}', this.getAttribute('data-code'))" title="Buka Form Lengkap"><i class="fas fa-up-right-from-square"></i> Lengkap</button>
          </div>
        </div>`;
      setVpFloatContent(html, domId);
      updateVpPopNewLaba(modal);
    }
    
    function setVpPopQuickMargin(inpId, modal, addAmt, labaId) {
      const inp = $(inpId);
      if (!inp) return;
      inp.value = Math.max(1, (parseInt(modal || 0, 10) + addAmt));
      if (labaId === 'vpPopNewLaba') updateVpPopNewLaba(modal);
      else updateVpPopEditLaba(modal);
    }
    
    function updateVpPopNewLaba(modal) {
      const el = $('vpPopNewLaba');
      const inp = $('vpPopNewHarga');
      if (!el || !inp) return;
      const jual = parseInt(inp.value || 0, 10);
      if (modal <= 0) { el.innerText = ''; return; }
      const diff = jual - modal;
      el.innerText = diff > 0 ? `(Laba +${fmtRp(diff)})` : `(Rugi ${fmtRp(diff)})`;
      el.className = 'mono ' + (diff > 0 ? 'text-success' : 'text-danger');
    }
    
    async function submitVpPopQuickCreate(srv, origCode) {
      const newCode = ($('vpPopNewKode') ? $('vpPopNewKode').value : '').trim().toUpperCase();
      const newName = ($('vpPopNewNama') ? $('vpPopNewNama').value : '').trim();
      const disp = ($('vpPopNewDisp') ? $('vpPopNewDisp').value : 'api1');
      const flt = ($('vpPopNewFilter') ? $('vpPopNewFilter').value : '').trim();
      const harga = parseInt(($('vpPopNewHarga') ? $('vpPopNewHarga').value : 0) || 0, 10);
      if (!newCode) return toast('warn', 'Kode Buatan Wajib', 'Isi Kode Buatan baru (atau klik tombol Pakai di bawah kotak kode)');
      if (!flt) return toast('warn', 'Kategori Kosong', 'Buat / pilih kategori filter terlebih dahulu');
      if (!newName || harga <= 0) return toast('warn', 'Data Kurang', 'Nama dan Harga Jual wajib diisi');
      const bObj = getBenchmarkDetailByServerAndCode(srv, origCode);
      const desc = bObj ? String(bObj.deskripsi || bObj.keterangan || '').trim() : '';
      const btn = $('btnVpPopCreate');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...'; }
      try {
        const res = await apiCall('admin_save_virtual_product', {
          kode_produk: newCode,
          kode_produk_tujuan: origCode,
          target_server: srv,
          display_server: disp,
          nama_produk: newName,
          filter: flt,
          harga_jual: harga,
          deskripsi: desc,
          status_aktif: true
        });
        if (res.status) {
          toast('success', 'Produk Dibuat di Peta!', `${newCode} (${srv.toUpperCase()} → ${disp.toUpperCase()})`);
          window.vpSelectedNodeCode = newCode;
          window.vpFloatState = { type: 'virt', code: newCode, domId: '' };
          await loadVirtualProductsAdmin(false);
        } else {
          toast('error', 'Gagal', res.message || 'Error server');
        }
      } catch(e) { toast('error', 'Kesalahan', e.message); }
      finally { if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-bolt"></i> Buat Sekarang'; } }
    }
    
    function renderVpFloatToolsForVirt(code, domId) {
      const p = (window.rawVirtualProducts || []).find(x => String(x.kode_produk || x.kode || '').trim().toUpperCase() === code);
      if (!p) { closeVpFloatTools(); return; }
      const r = computeVpMapItem(p);
      const supStatus = r.bInfo ? (r.bInfo.isDown ? r.bInfo.statusText : 'READY (' + r.bInfo.stockNum + ')') : 'Belum Sinkron';
      const filters = window.rawVirtualFilters || [];
      const hasCurF = filters.some(f => f.name === r.filterTag);
      const filterOpts = (hasCurF ? filters : filters.concat([{ name: r.filterTag }])).map(f => `<option value="${esc(f.name)}" ${f.name===r.filterTag?'selected':''}>${esc(f.name)}</option>`).join('');
    
      const html = `
        <div class="vp-float-head">
          <div>
            <div style="display:flex; align-items:center; gap:5px; flex-wrap:wrap;">
              <span class="badge ${r.isCrossApi ? 'badge-purple' : 'badge-user'}" style="font-size:8.5px;">${r.srvTarget.toUpperCase()} &rarr; ${r.dispServer.toUpperCase()}</span>
              <code style="font-size:11px;">${esc(r.code)}</code>
            </div>
            <div style="font-size:12.5px; font-weight:900; margin-top:3px;">${esc(r.name)}</div>
            <div style="font-size:10px; color:var(--text-sub); margin-top:2px;">Sumber: <b>${r.srvTarget.toUpperCase()} (${esc(r.target)})</b> &bull; Modal: <b class="mono">${fmtRp(r.modal)}</b> &bull; <b>${esc(supStatus)}</b></div>
          </div>
        </div>
        ${(() => {
          const fb = p.fallback_suppliers;
          const hasFb = Array.isArray(fb) && fb.length;
          const legs = [{ server: r.srvTarget, sku: r.target }].concat((hasFb ? fb : []).map(it => {
            if (typeof it === 'string') {
              const m = it.match(/^(API[1-4]|ICS|KAJE)[:|\/](.+)$/i);
              if (m) { let sv = m[1].toLowerCase(); if (sv === 'ics') sv = 'api3'; if (sv === 'kaje') sv = 'api2'; return { server: sv, sku: m[2].toUpperCase() }; }
              const node = (window.rawVirtualProducts || []).find(x => String(x.kode_produk || x.kode || '').toUpperCase() === it.toUpperCase());
              if (node) return { server: node.target_server || 'api1', sku: node.kode_produk_tujuan || '', via: it.toUpperCase() };
              let sv = it.toLowerCase(); if (sv === 'ics') sv = 'api3'; if (sv === 'kaje') sv = 'api2';
              return { server: sv, sku: r.target };
            }
            if (it && typeof it === 'object') return { server: it.target_server || 'api1', sku: it.kode_produk_tujuan || it.sku || '' };
            return null;
          }).filter(Boolean));
          return `<div style="margin:6px 0 8px; padding:7px 9px; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:9px;">
            <div style="font-size:9px; font-weight:900; color:#0369a1; margin-bottom:4px; display:flex; justify-content:space-between; align-items:center;">
              <span><i class="fas fa-route"></i> RANTAI ROUTING</span>
              <span style="font-weight:700; text-transform:none; color:#64748b;">${legs.length} simpul</span>
            </div>
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:3px;">${vpRouteChainChips(legs)}</div>
            ${hasFb ? '' : '<div style="font-size:9px; color:#64748b; margin-top:4px;">Belum ada supplier cadangan. Buka Edit Lengkap untuk menambah.</div>'}
          </div>`;
        })()}
        <label class="switch-row" style="margin-bottom:8px; padding:6px 10px; background:#ffffff !important;">
          <span class="sw-label" style="font-size:10.5px;">Status Tayang di Web Member</span>
          <span class="switch"><input type="checkbox" id="vpPopEditActive" ${r.act ? 'checked' : ''} onchange="toggleVpPopStatus(this.checked)"><span class="slider"></span></span>
        </label>
        <div style="margin-bottom:8px;">
          <label style="font-size:9px;">Harga Jual (Rp) <span id="vpPopEditLaba" class="mono text-success" style="text-transform:none;"></span></label>
          <input type="number" id="vpPopEditHarga" value="${r.hargaJual}" min="1" oninput="updateVpPopEditLaba(${r.modal})" onkeydown="if(event.key==='Enter')saveVpPopVirtualChanges()" style="padding:6px 8px; font-size:12.5px; font-weight:800; color:#059669;">
          ${r.modal > 0 ? `<div class="vp-chip-row">
            <span class="vp-quick-chip" onclick="setVpPopQuickMargin('vpPopEditHarga', ${r.modal}, 500, 'vpPopEditLaba')">+500</span>
            <span class="vp-quick-chip" onclick="setVpPopQuickMargin('vpPopEditHarga', ${r.modal}, 1000, 'vpPopEditLaba')">+1.000</span>
            <span class="vp-quick-chip" onclick="setVpPopQuickMargin('vpPopEditHarga', ${r.modal}, 1500, 'vpPopEditLaba')">+1.500</span>
            <span class="vp-quick-chip" onclick="setVpPopQuickMargin('vpPopEditHarga', ${r.modal}, 2000, 'vpPopEditLaba')">+2.000</span>
          </div>` : ''}
        </div>
        <div class="grid grid-2" style="gap:6px; margin-bottom:10px;">
          <div><label style="font-size:9px;">Tampil di Etalase</label><select id="vpPopEditDisp" style="padding:5px 7px; font-size:10.5px; font-weight:700;"><option value="api1" ${r.dispServer==='api1'?'selected':''}>Etalase API 1</option><option value="api2" ${r.dispServer==='api2'?'selected':''}>Etalase API 2</option><option value="api3" ${r.dispServer==='api3'?'selected':''}>Etalase API 3</option></select></div>
          <div><label style="font-size:9px;">Kategori Filter</label><select id="vpPopEditFilter" style="padding:5px 7px; font-size:10.5px; font-weight:700;">${filterOpts}</select></div>
        </div>
        <div style="display:flex; gap:5px; flex-wrap:wrap;">
          <button type="button" class="btn btn-success btn-sm" id="btnVpPopSave" style="flex:1;" onclick="saveVpPopVirtualChanges()"><i class="fas fa-floppy-disk"></i> Simpan</button>
          <button type="button" class="btn btn-warning btn-sm" onclick="openEditVirtualProductModal('${esc(r.code)}')" title="Edit Lengkap"><i class="fas fa-pen"></i></button>
          <button type="button" class="btn btn-primary btn-sm" onclick="cloneVirtualProductAdmin('${esc(r.code)}')" title="Duplikat Produk"><i class="fas fa-clone"></i></button>
          <button type="button" class="btn btn-danger btn-sm" onclick="deleteVirtualProductAdmin('${esc(r.code)}')" title="Hapus Produk"><i class="fas fa-trash"></i></button>
        </div>`;
      setVpFloatContent(html, domId);
      updateVpPopEditLaba(r.modal);
    }
    
    function updateVpPopEditLaba(modal) {
      const el = $('vpPopEditLaba');
      const inp = $('vpPopEditHarga');
      if (!el || !inp) return;
      const jual = parseInt(inp.value || 0, 10);
      if (modal <= 0) { el.innerText = '(Modal 0)'; el.className = 'mono text-sub'; return; }
      const diff = jual - modal;
      el.innerText = diff > 0 ? `(Laba +${fmtRp(diff)})` : `(Rugi ${fmtRp(diff)})`;
      el.className = 'mono ' + (diff > 0 ? 'text-success' : 'text-danger');
    }
    
    async function toggleVpPopStatus(state) {
      if (!window.vpSelectedNodeCode) return;
      await toggleVirtualProductStatusAdmin(window.vpSelectedNodeCode, state);
    }
    
    async function saveVpPopVirtualChanges() {
      const code = window.vpSelectedNodeCode;
      if (!code) return;
      const p = (window.rawVirtualProducts || []).find(x => String(x.kode_produk || x.kode || '').trim().toUpperCase() === code);
      if (!p) return;
      const r = computeVpMapItem(p);
      const newHarga = parseInt(($('vpPopEditHarga') ? $('vpPopEditHarga').value : 0) || 0, 10);
      const newFilter = ($('vpPopEditFilter') ? $('vpPopEditFilter').value : r.filterTag).trim() || r.filterTag;
      const newDisplay = ($('vpPopEditDisp') ? $('vpPopEditDisp').value : r.dispServer).trim() || r.dispServer;
      if (newHarga <= 0) return toast('warn', 'Harga Tidak Valid', 'Masukkan harga jual lebih dari Rp 0');
      const btn = $('btnVpPopSave');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>...'; }
      try {
        const res = await apiCall('admin_save_virtual_product', {
          kode_produk: r.code,
          kode_produk_tujuan: r.target,
          source_server: r.srvTarget,
          target_server: r.routeServer,
          display_server: newDisplay,
          nama_produk: r.name,
          filter: newFilter,
          harga_jual: newHarga,
          deskripsi: p.deskripsi || '',
          status_aktif: $('vpPopEditActive') ? $('vpPopEditActive').checked : r.act,
          mode_routing: p.mode_routing || 'buatan',
          fallback_suppliers: Array.isArray(p.fallback_suppliers) ? p.fallback_suppliers : []
        });
        if (res.status) {
          toast('success', 'Disimpan', `${r.code} → ${r.routeServer.toUpperCase()} (${fmtRp(newHarga)})`);
          await loadVirtualProductsAdmin(false);
        } else {
          toast('error', 'Gagal Menyimpan', res.message || 'Error');
        }
      } catch(e) { toast('error', 'Kesalahan', e.message); }
      finally { if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-floppy-disk"></i> Simpan'; } }
    }
    
    function renderVpFloatToolsForCat(dispSrv, catName, domId) {
      const items = (window.rawVirtualProducts || []).map(computeVpMapItem).filter(r => r.dispServer === dispSrv && r.filterTag === catName);
      const pills = items.length ? items.map(r => `<span class="vp-quick-chip" onclick="selectVpMapNode('${esc(r.code)}')">${esc(r.code)} (${fmtRp(r.hargaJual)})</span>`).join('') : '<span class="text-sub" style="font-size:10px;">Belum ada produk</span>';
      const html = `
        <div class="vp-float-head">
          <div>
            <span class="badge badge-purple" style="font-size:8.5px;">ETALASE ${dispSrv.toUpperCase()}</span>
            <div style="font-size:13px; font-weight:900; margin-top:2px;"><i class="fas fa-folder-open text-purple"></i> ${esc(catName)}</div>
            <div style="font-size:10px; color:var(--text-sub); margin-top:2px;">${items.length} Produk di kategori ini</div>
          </div>
        </div>
        <div style="margin-bottom:10px;">
          <small style="font-size:9.5px; font-weight:800; color:#002dbb;">KLIK PRODUK UNTUK EDIT CEPAT:</small>
          <div class="vp-chip-row">${pills}</div>
        </div>
        <div style="display:flex; gap:6px;">
          <button type="button" class="btn btn-success btn-sm" style="flex:1;" data-cat="${esc(catName)}" onclick="closeVpFloatTools(); openAddForCategory('${dispSrv}', this.getAttribute('data-cat'))"><i class="fas fa-plus"></i> + Tambah di Kategori Ini</button>
          <button type="button" class="btn btn-outline btn-sm" onclick="openVirtualFiltersModal()"><i class="fas fa-tags"></i> Kelola</button>
        </div>`;
      setVpFloatContent(html, domId);
    }
    
    function branchFromOriginalProduct(srv, origCode) {
      const bObj = getBenchmarkDetailByServerAndCode(srv, origCode);
      const modal = bObj ? parseInt(bObj.harga_modal || 0, 10) : 0;
      const name = bObj ? (bObj.nama || origCode) : origCode;
      useBenchmarkAsTarget(origCode, name, modal, srv);
    }
    
    function openVpSupplierPicker() {
      const m = $('modalVpSupplierPicker');
      if (m) { m.classList.add('show'); m.style.display = 'flex'; }
      const srv = ($('vpBenchmarkServerSelect') ? $('vpBenchmarkServerSelect').value : 'api1');
      ensureBenchmarkServerLoaded(srv, false).then(() => {
        if (srv === 'api4') onVpBmkCatChange();
        else renderVirtualBenchmarkTable();
      });
    }
    
    function onVpBenchmarkServerChange() {
      window.vpBmkPage = 1;
      const srv = ($('vpBenchmarkServerSelect') ? $('vpBenchmarkServerSelect').value : 'api1');
      ensureBenchmarkServerLoaded(srv, false).then(() => {
        if (srv === 'api4') onVpBmkCatChange();
        else renderVirtualBenchmarkTable();
      });
    }
    
    function onVpBmkCatChange() {
      const selCat = ($('vpBmkCatSelect') ? $('vpBmkCatSelect').value : '');
      const provSel = $('vpBmkProvSelect');
      const list = window.rawApi4Benchmarks || [];
      if (provSel) {
        const prev = provSel.value;
        const provSet = new Set();
        list.forEach(item => { if ((!selCat || item._cat === selCat) && item._prov) provSet.add(item._prov); });
        const provArr = Array.from(provSet).sort();
        provSel.innerHTML = '<option value="">Semua Provider (' + provArr.length + ')</option>' + provArr.map(pr => `<option value="${esc(pr)}">${esc(pr)}</option>`).join('');
        provSel.value = (prev && provSet.has(prev)) ? prev : '';
      }
      window.vpBmkPage = 1;
      renderVirtualBenchmarkTable();
    }
    
    function renderVirtualBenchmarkTable() {
      const tbody = $('vpBenchmarkTableBody');
      if (!tbody) return;
      const srv  = ($('vpBenchmarkServerSelect') ? $('vpBenchmarkServerSelect').value : 'api1');
      const q    = (($('vpBenchmarkSearch') || {}).value || '').toLowerCase().trim();
      const wrap = $('vpBmkApi4FilterWrap');
      if (wrap) wrap.style.display = (srv === 'api4') ? 'block' : 'none';
    
      const rawList = getSourceListForServer(srv);
      if (!rawList.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty"><i class="fas fa-spinner fa-spin"></i> Mengambil data produk ' + srv.toUpperCase() + ' dari server...</td></tr>';
        return;
      }
    
      const cat4 = (srv === 'api4' && $('vpBmkCatSelect')) ? $('vpBmkCatSelect').value : '';
      const prov4 = (srv === 'api4' && $('vpBmkProvSelect')) ? $('vpBmkProvSelect').value : '';
      const filtered = rawList.filter(b => {
        const c = String(b.kode || '').toUpperCase();
        const n = String(b.nama || '').toLowerCase();
        if (srv === 'api4') {
          if (cat4 && b._cat !== cat4) return false;
          if (prov4 && b._prov !== prov4) return false;
        }
        return !q || c.toLowerCase().includes(q) || n.includes(q);
      });
    
      if (srv === 'api4' && $('vpBmkCountBadge')) {
        $('vpBmkCountBadge').innerText = `Menampilkan ${filtered.length.toLocaleString('id-ID')} / ${rawList.length.toLocaleString('id-ID')} Produk`;
      }
    
      const aliasMap = {};
      (window.rawVirtualProducts || []).forEach(vp => {
        const k = String(vp.target_server || 'api1').toLowerCase() + '_' + String(vp.kode_produk_tujuan || vp.target_kode || '').trim().toUpperCase();
        if (!aliasMap[k]) aliasMap[k] = [];
        aliasMap[k].push(String(vp.kode_produk || vp.kode || '').toUpperCase());
      });
    
      const totalItems = filtered.length;
      const totalPages = Math.ceil(totalItems / window.vpBmkPerPage) || 1;
      if (window.vpBmkPage > totalPages) window.vpBmkPage = totalPages;
      if (window.vpBmkPage < 1) window.vpBmkPage = 1;
      const startIdx = (window.vpBmkPage - 1) * window.vpBmkPerPage;
      const pageItems = filtered.slice(startIdx, startIdx + window.vpBmkPerPage);
      if (!pageItems.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty">Tidak ada produk supplier yang cocok</td></tr>';
        if ($('vpBmkPaginationInfo')) $('vpBmkPaginationInfo').innerText = '0 Produk';
        if ($('vpBmkPaginationBtns')) $('vpBmkPaginationBtns').innerHTML = '';
        return;
      }
      tbody.innerHTML = pageItems.map(b => {
        const code = String(b.kode || '').toUpperCase();
        const modal = parseInt(b.harga_modal || 0, 10);
        const stock = parseInt(b.stock !== undefined ? b.stock : 99, 10);
        const statusText = String(b.status || 'READY').toUpperCase();
        const isDown = (stock <= 0) || ['GANGGUAN', 'KOSONG', 'CLOSE', 'NONAKTIF', 'OFF'].includes(statusText);
        const stBadge = isDown ? '<span class="badge badge-fail">KOSONG</span>' : '<span class="badge badge-success">READY</span>';
        const srvCls = srv === 'api4' ? 'badge-success' : (srv === 'api3' ? 'badge-purple' : (srv === 'api2' ? 'badge-cyan' : 'badge-user'));
        const aliases = aliasMap[srv + '_' + code] || [];
        const aliasBadge = aliases.length ? `<br><span class="badge badge-purple" style="font-size:8px; margin-top:2px;"><i class="fas fa-diagram-project"></i> Di Peta: ${esc(aliases.slice(0, 2).join(', '))}${aliases.length > 2 ? ' +' + (aliases.length - 2) : ''}</span>` : '';
        return `<tr><td><span class="badge ${srvCls}">${srv.toUpperCase()}</span></td><td><code style="color:#002dbb;">${esc(code)}</code>${aliasBadge}</td><td><b>${esc(b.nama || code)}</b></td><td><b class="mono text-success">${fmtRp(modal)}</b></td><td><span class="badge badge-cyan">${stock}</span></td><td>${stBadge}</td><td><button type="button" class="btn btn-primary btn-sm" data-code="${esc(code)}" data-name="${esc(b.nama || code)}" onclick="useBenchmarkAsTarget(this.getAttribute('data-code'), this.getAttribute('data-name'), ${modal}, '${srv}')"><i class="fas fa-plus"></i> Pasang ke Peta</button></td></tr>`;
      }).join('');
      if ($('vpBmkPaginationInfo')) $('vpBmkPaginationInfo').innerText = `Menampilkan ${startIdx + 1} - ${Math.min(startIdx + window.vpBmkPerPage, totalItems)} dari ${totalItems} produk`;
      const btnContainer = $('vpBmkPaginationBtns');
      if (btnContainer) {
        let btnHtml = '';
        if (window.vpBmkPage > 1) btnHtml += `<button type="button" class="btn btn-outline btn-sm" onclick="window.vpBmkPage--; renderVirtualBenchmarkTable()">&laquo; Prev</button>`;
        btnHtml += `<span class="badge badge-user" style="font-size:9.5px; padding:4px 8px;">Hal ${window.vpBmkPage} / ${totalPages}</span>`;
        if (window.vpBmkPage < totalPages) btnHtml += `<button type="button" class="btn btn-outline btn-sm" onclick="window.vpBmkPage++; renderVirtualBenchmarkTable()">Next &raquo;</button>`;
        btnContainer.innerHTML = btnHtml;
      }
    }
    
    function openVirtualFiltersModal() {
      renderVirtualFiltersTable();
      const m = $('modalVirtualFilters');
      if (m) { m.classList.add('show'); m.style.display = 'flex'; }
    }
    
    async function renderVirtualFiltersTable() {
      const tbody = $('vFiltersTableBody');
      if (!tbody) return;
      tbody.innerHTML = '<tr><td colspan="3" class="empty"><i class="fas fa-spinner fa-spin"></i> Mengambil filter...</td></tr>';
      await loadVirtualFiltersOnly();
      const list = window.rawVirtualFilters || [];
      if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="3" class="empty">Belum ada filter. Silakan tambahkan filter di atas.</td></tr>';
        return;
      }
      tbody.innerHTML = list.map(f => `
        <tr>
          <td><b style="color:#002dbb;">${esc(f.name)}</b></td>
          <td><small class="text-sub">${esc(f.desc || '-')}</small></td>
          <td><button type="button" class="btn btn-danger btn-sm" data-filter="${esc(f.name)}" onclick="deleteVirtualFilterAdmin(this.getAttribute('data-filter'))" title="Hapus Filter"><i class="fas fa-trash"></i></button></td>
        </tr>`).join('');
    }
    
    async function submitVirtualFilterAdmin() {
      const fName = ($('vFilterNameInput') ? $('vFilterNameInput').value : '').trim();
      const fDesc = ($('vFilterDescInput') ? $('vFilterDescInput').value : '').trim();
      if (!fName) return toast('warn', 'Nama Filter Kosong', 'Harap masukkan nama kategori filter!');
      try {
        const res = await filterApiCall('save_filter', { name: fName, desc: fDesc });
        if (res.status) {
          toast('success', 'Filter Disimpan', res.message);
          if ($('vFilterNameInput')) $('vFilterNameInput').value = '';
          if ($('vFilterDescInput')) $('vFilterDescInput').value = '';
          await loadVirtualFiltersOnly();
          renderVirtualFiltersTable();
        } else {
          toast('error', 'Gagal', res.message);
        }
      } catch (e) { toast('error', 'Kesalahan', e.message); }
    }
    
    async function deleteVirtualFilterAdmin(name) {
      askConfirm('Hapus Filter', 'Hapus kategori filter <b>' + esc(name) + '</b>?', async () => {
        try {
          const res = await filterApiCall('delete_filter', { name });
          if (res.status) {
            toast('success', 'Filter Dihapus', res.message);
            await loadVirtualFiltersOnly();
            renderVirtualFiltersTable();
          } else {
            toast('error', 'Gagal', res.message);
          }
        } catch (e) { toast('error', 'Kesalahan', e.message); }
      }, 'Hapus');
    }
    
    function updateVpTargetDatalist() {
      const dl  = $('vpBenchmarkTargetList');
      const srv = ($('vpFormTargetServer') ? $('vpFormTargetServer').value : 'api1');
      if (!dl) return;
      const list = getSourceListForServer(srv);
      dl.innerHTML = list.slice(0, 500).map(b => {
        const c = String(b.kode || '').toUpperCase();
        return `<option value="${esc(c)}">${esc(b.nama || c)} (Modal: ${fmtRp(b.harga_modal || 0)})</option>`;
      }).join('');
    }
    
    async function onVpTargetServerChange() {
      const srv = ($('vpFormTargetServer') ? $('vpFormTargetServer').value : 'api1');
      await ensureBenchmarkServerLoaded(srv, false);
      updateVpTargetDatalist();
      onVpTargetChange();
    }
    
    function openAddForCategory(dispSrv, catName) {
      openAddVirtualProductModal();
      if ($('vpFormDisplayServer') && dispSrv) $('vpFormDisplayServer').value = dispSrv;
      if (catName) setModalFilterValueSafe(catName);
    }
    
    function openAddVirtualProductModal() {
      $('modalVpTitle').innerText = 'Tambah Produk Buatan Baru';
      $('vpIsEdit').value = '0';
      $('vpFormKode').readOnly = false;
      $('vpFormKode').value = '';
      $('vpFormTargetServer').value = 'api1';
      if ($('vpFormSourceServer')) $('vpFormSourceServer').value = 'api1';
      if ($('vpFormDisplayServer')) $('vpFormDisplayServer').value = 'api1';
      $('vpFormTarget').value = '';
      $('vpFormNama').value = '';
      $('vpFormModal').value = '0';
      $('vpFormHarga').value = '';
      $('vpFormDeskripsi').value = '';
      $('vpFormActive').checked = true;
      if ($('vpFormFallback')) $('vpFormFallback').value = '';
      if ($('vpFormRoutePreview')) { $('vpFormRoutePreview').style.display = 'none'; $('vpFormRoutePreview').innerHTML = ''; }
      if (!window.rawVirtualFilters || !window.rawVirtualFilters.length) loadVirtualFiltersOnly(); else populateVirtualCategoryDropdown();
      window.vpRouteChain = [];
      setVpMode('buatan');
      if ($('vpModeCardAlihkan')) $('vpModeCardAlihkan').style.display = 'none';
      updateVpTargetDatalist();
      calcVpMargin();
      const m = $('modalVirtualProduct');
      if (m) { m.classList.add('show'); m.style.display = 'flex'; }
    }
    
    function setModalFilterValueSafe(val) {
      const sel = $('vpFormFilterSelect');
      if (!sel || !val) return;
      if (!Array.from(sel.options).some(o => o.value === val)) {
        const opt = document.createElement('option');
        opt.value = val; opt.textContent = val; sel.appendChild(opt);
      }
      sel.value = val;
    }
    
    function openEditVirtualProductModal(code) {
      const cleanCode = String(code || '').trim().toUpperCase();
      const p = (window.rawVirtualProducts || []).find(x => String(x.kode_produk || x.kode || '').trim().toUpperCase() === cleanCode);
      if (!p) return;
      $('modalVpTitle').innerText = 'Edit Produk Buatan: ' + cleanCode;
      $('vpIsEdit').value = '1';
      $('vpFormKode').readOnly = true;
      $('vpFormKode').value = p.kode_produk || p.kode || '';
      $('vpFormTargetServer').value = p.target_server || 'api1';
      if ($('vpFormSourceServer')) $('vpFormSourceServer').value = p.source_server || (String(p.mode_routing || '') === 'alihkan' ? 'api4' : (p.target_server || 'api1'));
      if ($('vpFormDisplayServer')) $('vpFormDisplayServer').value = p.display_server || 'api1';
      $('vpFormTarget').value = p.kode_produk_tujuan || p.target_kode || '';
      $('vpFormNama').value = p.nama_produk || p.nama || '';
      const curFilter = p.filter || p.kategori || '';
      if (!window.rawVirtualFilters || !window.rawVirtualFilters.length) { loadVirtualFiltersOnly().then(() => setModalFilterValueSafe(curFilter)); } else { populateVirtualCategoryDropdown(); setModalFilterValueSafe(curFilter); }
      $('vpFormHarga').value = p.harga_jual || p.harga || '';
      $('vpFormDeskripsi').value = p.deskripsi || '';
      $('vpFormActive').checked = (p.status_aktif !== false && p.aktif !== false);
      if ($('vpFormFallback')) $('vpFormFallback').value = vpFallbackToText(p.fallback_suppliers);
      vpRouteChainFromSaved(p.fallback_suppliers);
      setVpMode(String(p.mode_routing || 'buatan'));
      if ($('vpFormRoutePreview')) { $('vpFormRoutePreview').style.display = 'none'; $('vpFormRoutePreview').innerHTML = ''; }
      renderVpRouteSummary();
      updateVpTargetDatalist();
      onVpTargetChange();
      const m = $('modalVirtualProduct');
      if (m) { m.classList.add('show'); m.style.display = 'flex'; }
    }
    
    function cloneVirtualProductAdmin(code) {
      const cleanCode = String(code || '').trim().toUpperCase();
      const p = (window.rawVirtualProducts || []).find(x => String(x.kode_produk || x.kode || '').trim().toUpperCase() === cleanCode);
      if (!p) return;
      openAddVirtualProductModal();
      $('modalVpTitle').innerText = 'Duplikat Produk Buatan: ' + cleanCode;
      $('vpFormKode').value = cleanCode + '_COPY';
      $('vpFormTargetServer').value = p.target_server || 'api1';
      if ($('vpFormSourceServer')) $('vpFormSourceServer').value = p.source_server || (String(p.mode_routing || '') === 'alihkan' ? 'api4' : (p.target_server || 'api1'));
      if ($('vpFormDisplayServer')) $('vpFormDisplayServer').value = p.display_server || 'api1';
      $('vpFormTarget').value = p.kode_produk_tujuan || p.target_kode || '';
      $('vpFormNama').value = (p.nama_produk || p.nama || cleanCode) + ' (Copy)';
      setModalFilterValueSafe(p.filter || p.kategori || '');
      $('vpFormHarga').value = p.harga_jual || p.harga || '';
      $('vpFormDeskripsi').value = p.deskripsi || '';
      $('vpFormActive').checked = (p.status_aktif !== false && p.aktif !== false);
      if ($('vpFormFallback')) $('vpFormFallback').value = vpFallbackToText(p.fallback_suppliers);
      vpRouteChainFromSaved(p.fallback_suppliers);
      renderVpRouteSummary();
      updateVpTargetDatalist();
      onVpTargetChange();
    }
    
    
    // ===== ROUTING UNIVERSAL: helper input supplier cadangan =====
    function vpFallbackToText(arr) {
      if (!Array.isArray(arr)) return '';
      return arr.map(it => {
        if (typeof it === 'string') return it;
        if (it && typeof it === 'object') {
          if (it.target_server && (it.kode_produk_tujuan || it.sku)) return String(it.target_server).toUpperCase() + ':' + String(it.kode_produk_tujuan || it.sku).toUpperCase();
          if (it.kode_produk || it.kode) return String(it.kode_produk || it.kode).toUpperCase();
        }
        return '';
      }).filter(Boolean).join('\n');
    }
    
    function vpParseFallbackInput(text) {
      const lines = String(text || '').split(/[\n,;]+/).map(x => x.trim()).filter(Boolean);
      const out = [];
      lines.forEach(line => {
        const up = line.toUpperCase();
        const m = up.match(/^(API\s*[1-4]|ICS|KAJE)\s*[:|\/]\s*([A-Z0-9_\-\.]+)$/);
        if (m) {
          let srv = m[1].replace(/\s+/g, '').toLowerCase();
          if (srv === 'ics') srv = 'api3';
          if (srv === 'kaje') srv = 'api2';
          out.push({ target_server: srv, kode_produk_tujuan: m[2] });
          return;
        }
        out.push(up);
      });
      return out.slice(0, 8);
    }
    
    // Muat rantai tersimpan ke state peta (dipakai saat Edit / Duplikat).
    function vpRouteChainFromSaved(arr) {
      window.vpRouteChain = (Array.isArray(arr) ? arr : []).map(it => {
        if (typeof it === 'string') {
          const up = String(it).toUpperCase();
          const m = up.match(/^(API[1-4]|ICS|KAJE)\s*[:|\/]\s*(.+)$/);
          if (m) {
            let sv = m[1].toLowerCase();
            if (sv === 'ics') sv = 'api3';
            if (sv === 'kaje') sv = 'api2';
            return { server: sv, sku: m[2], nama: '', harga_modal: 0 };
          }
          const node = (window.rawVirtualProducts || []).find(x => String(x.kode_produk || x.kode || '').toUpperCase() === up);
          if (node) return { server: String(node.target_server || 'api1').toLowerCase(), sku: String(node.kode_produk_tujuan || '').toUpperCase(), nama: String(node.nama_produk || '') + ' (buatan)', harga_modal: 0 };
          let sv2 = up.toLowerCase();
          if (sv2 === 'ics') sv2 = 'api3';
          if (sv2 === 'kaje') sv2 = 'api2';
          return { server: sv2, sku: '', nama: 'SKU sama, server berbeda', harga_modal: 0 };
        }
        if (it && typeof it === 'object') {
          return {
            server: String(it.target_server || 'api1').toLowerCase(),
            sku: String(it.kode_produk_tujuan || it.sku || '').toUpperCase(),
            nama: String(it.nama || ''),
            harga_modal: parseInt(it.harga_modal || 0, 10)
          };
        }
        return null;
      }).filter(Boolean);
    }
    
    function vpServerLabel(srv) {
      const k = String(srv || '').toLowerCase();
      if (k === 'api1') return 'API 1';
      if (k === 'api2') return 'API 2';
      if (k === 'api3') return 'API 3';
      if (k === 'api4') return 'API 4';
      return String(srv || '-').toUpperCase();
    }
    
    function vpRouteChainChips(legs) {
      if (!Array.isArray(legs) || !legs.length) return '<span class="text-sub" style="font-size:9.5px;">Belum ada jalur.</span>';
      return legs.map((l, i) => {
        const srv = String(l.server || l.target_server || 'api1').toLowerCase();
        const theme = getVpSrcTheme(srv);
        const pos = i === 0 ? 'UTAMA' : 'CADANGAN';
        const bg = i === 0 ? theme.hex : '#ffffff';
        const fg = i === 0 ? '#ffffff' : theme.text;
        const bd = i === 0 ? theme.hex : theme.border;
        const icon = i === 0 ? 'fa-flag' : 'fa-shuffle';
        return `<span style="display:inline-flex; align-items:center; gap:4px; background:${bg}; color:${fg}; border:1.5px solid ${bd}; border-radius:999px; padding:2px 8px; font-size:9px; font-weight:800; white-space:nowrap;">
          <i class="fas ${icon}" style="font-size:7.5px;"></i>${pos} ${vpServerLabel(srv)} <code style="background:transparent; color:inherit; font-size:9px;">${esc(l.sku || l.kode_produk_tujuan || '-')}</code></span>`;
      }).join('<span style="color:#94a3b8; font-weight:800; margin:0 2px;">&rarr;</span>');
    }
    
    
    // ===== LAB ROUTING: preview / simulasi / uji jalur aman (tanpa saldo & tanpa upstream order) =====
    function openVpRoutingLab() {
      const k = ($('vpSearchInput') && $('vpSearchInput').value || '').trim().toUpperCase();
      if ($('vpLabKode')) $('vpLabKode').value = k;
      if ($('vpLabResult')) $('vpLabResult').innerHTML = '';
      const m = $('modalVpRoutingLab');
      if (m) { m.classList.add('show'); m.style.display = 'flex'; }
    }
    
    function vpLabLoader(txt) {
      if ($('vpLabResult')) $('vpLabResult').innerHTML = `<div style="padding:14px; text-align:center; font-size:11px; color:#0369a1;"><i class="fas fa-spinner fa-spin"></i> ${esc(txt)}</div>`;
    }
    
    function vpLabError(msg) {
      if ($('vpLabResult')) $('vpLabResult').innerHTML = `<div style="padding:12px; background:#fef2f2; border:1.5px solid #fecaca; border-radius:10px; font-size:11px; color:#b91c1c;"><i class="fas fa-triangle-exclamation"></i> ${esc(msg)}</div>`;
    }
    
    function vpLegRow(l, jual) {
      const modal = parseInt(l.harga_modal || 0, 10);
      const margin = (jual > 0 && modal > 0) ? (jual - modal) : null;
      const isUtama = l.posisi === 'utama' || l.urutan === 1;
      const okSt = l.tersedia !== false && !l.down;
      const theme = getVpSrcTheme(l.server);
      const mTxt = margin === null ? '<span class="text-sub">margin -</span>'
        : (margin < 0 ? `<b class="text-danger">${fmtRp(margin)} RUGI</b>` : `<b class="text-success">+${fmtRp(margin)}</b>`);
      return `<div style="display:flex; justify-content:space-between; align-items:center; gap:8px; padding:7px 10px; border-radius:9px; margin-bottom:5px; background:${isUtama ? theme.bg : '#ffffff'}; border:1.5px solid ${isUtama ? theme.border : '#e2e8f0'}; ${l.dipakai ? 'box-shadow:0 0 0 2px #22c55e inset;' : ''}">
        <div style="display:flex; align-items:center; gap:6px; min-width:0; flex-wrap:wrap;">
          <span class="badge" style="font-size:8px; background:${isUtama ? theme.hex : '#e2e8f0'}; color:${isUtama ? '#ffffff' : '#334155'}; border:1px solid ${isUtama ? theme.hex : '#cbd5e1'};">${isUtama ? 'UTAMA' : 'CADANGAN'}</span>
          <b style="font-size:10.5px;">${vpServerLabel(l.server)}</b>
          <code style="font-size:10px;">${esc(l.sku || '-')}</code>
          <span class="badge ${okSt ? 'badge-success' : 'badge-fail'}" style="font-size:8px;">${l.status ? esc(l.status) : (okSt ? 'SIAP' : 'TIDAK ADA')}</span>
          ${l.stock >= 0 ? `<small class="text-sub mono">stok ${l.stock}</small>` : ''}
          ${l.dipakai ? '<span class="badge badge-success" style="font-size:8px;"><i class="fas fa-check"></i> DIPAKAI</span>' : ''}
        </div>
        <div class="mono" style="font-size:9.5px; white-space:nowrap;">modal ${modal > 0 ? fmtRp(modal) : '-'} &bull; ${mTxt}</div>
      </div>`;
    }
    
    async function runVpRoutingPreview() {
      const kode = ($('vpLabKode').value || '').trim().toUpperCase();
      if (!kode) return toast('warn', 'Kode Kosong', 'Isi kode produk terlebih dahulu.');
      const payload = { kode_produk: kode, server_asal: $('vpLabServer').value, live: $('vpLabLive').value === '1' ? 1 : 0 };
      vpLabLoader('Menyusun rencana routing...');
      try {
        const res = await apiCall('admin_routing_preview', payload);
        if (!res.status) return vpLabError(res.message || 'Gagal memuat jalur');
        const d = res.data || {};
        if (d.error) return vpLabError(d.error);
        if (!d.legs || !d.legs.length) return vpLabError('Tidak ada jalur yang bisa disusun untuk kode ini.');
        const srcTipe = d.sumber_tipe === 'buatan'
          ? '<span class="badge" style="font-size:8px; background:#ede9fe; color:#5b21b6; border:1px solid #c4b5fd;">BUATAN (Peta Alur)</span>'
          : '<span class="badge" style="font-size:8px; background:#e2e8f0; color:#334155; border:1px solid #cbd5e1;">ASLI (katalog supplier)</span>';
        const head = `<div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:8px;">
          <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;"><code style="font-size:12px; font-weight:900;">${esc(d.kode)}</code>${srcTipe}
          <span class="badge ${d.bisa_rerout ? 'badge-success' : 'badge-muted'}" style="font-size:8px;">${d.bisa_rerout ? 'BISA REROUT' : 'TANPA CADANGAN'}</span></div>
          <div class="mono" style="font-size:10px;">Harga jual: <b>${d.harga_jual > 0 ? fmtRp(d.harga_jual) : '-'}</b> ${d.harga_jual_fix ? '<span class="badge badge-cyan" style="font-size:7.5px;">FIXED</span>' : ''}</div>
        </div>`;
        const rows = d.legs.map(l => vpLegRow(l, d.harga_jual)).join('');
        if ($('vpLabResult')) $('vpLabResult').innerHTML = `<div style="background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:12px; padding:12px;">${head}${rows}
          <div style="font-size:9px; color:#64748b; margin-top:6px;"><i class="fas fa-circle-info"></i> ${d.sumber_peta ? 'Sumber: Peta Alur (produk buatan).' : 'Sumber: produk asli / pass-through.'} Harga jual tidak pernah berubah karena modal supplier tujuan.</div></div>`;
      } catch (e) { vpLabError(e.message); }
    }
    
    async function runVpRoutingSimulate() {
      const kode = ($('vpLabKode').value || '').trim().toUpperCase();
      if (!kode) return toast('warn', 'Kode Kosong', 'Isi kode produk terlebih dahulu.');
      vpLabLoader('Menyimulasikan waterfall supplier...');
      try {
        const prev = await apiCall('admin_routing_preview', { kode_produk: kode, server_asal: $('vpLabServer').value, live: $('vpLabLive').value === '1' ? 1 : 0 });
        if (!prev.status) return vpLabError(prev.message);
        if (prev.data && prev.data.error) return vpLabError(prev.data.error);
        const legs = (prev.data.legs || []).map(l => ({ server: l.server, sku: l.sku, harga_modal: l.harga_modal }));
        if (!legs.length) return vpLabError('Tidak ada leg untuk disimulasikan.');
        const res = await apiCall('admin_routing_simulate', { kode_produk: kode, legs, harga_jual: prev.data.harga_jual || 0, live: $('vpLabLive').value === '1' ? 1 : 0 });
        if (!res.status) return vpLabError(res.message);
        const d = res.data || {};
        const used = (d.legs || []).find(l => l.dipakai);
        const head = `<div style="font-size:10.5px; font-weight:800; color:#0369a1; margin-bottom:7px;"><i class="fas fa-shuffle"></i> WATERFALL: supplier pertama yang SIAP akan dieksekusi</div>`;
        const rows = (d.legs || []).map(l => vpLegRow(l, d.harga_jual)).join('');
        const foot = used
          ? `<div style="margin-top:7px; padding:8px 10px; background:#ecfdf5; border:1.5px solid #a7f3d0; border-radius:10px; font-size:10.5px; color:#065f46;"><b>Eksekusi ke ${vpServerLabel(used.server)} (${esc(used.sku)})</b>${used.rugi ? ' &mdash; <b>RUGI DIIZINKAN</b>, transaksi tetap jalan.' : ''}</div>`
          : `<div style="margin-top:7px; padding:8px 10px; background:#fffbeb; border:1.5px solid #fde68a; border-radius:10px; font-size:10.5px; color:#92400e;"><b>Tidak ada supplier siap.</b> Bila ini terjadi saat checkout, transaksi ditolak dengan pesan produk gangguan.</div>`;
        if ($('vpLabResult')) $('vpLabResult').innerHTML = `<div style="background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:12px; padding:12px;">${head}${rows}${foot}</div>`;
      } catch (e) { vpLabError(e.message); }
    }
    
    async function runVpRoutingSelfTest() {
      vpLabLoader('Menjalankan uji jalur aman (konektor simulasi)...');
      try {
        const res = await apiCall('admin_routing_selftest', {});
        if (!res.status) return vpLabError(res.message);
        const d = res.data || {};
        const att = (d.attempts || []).map(a => `<div style="display:flex; justify-content:space-between; align-items:center; gap:8px; padding:6px 10px; border-radius:9px; margin-bottom:4px; background:#ffffff; border:1.5px solid ${a.status === 'BERHASIL' ? '#a7f3d0' : '#fecaca'};">
          <span style="font-size:10px; font-weight:800;">#${a.urutan} ${vpServerLabel(a.server)} <code>${esc(a.sku)}</code></span>
          <span style="display:flex; gap:4px; align-items:center;">
            <span class="badge ${a.status === 'BERHASIL' ? 'badge-success' : 'badge-fail'}" style="font-size:8px;">${esc(a.status)}</span>
            <span class="badge ${a.safe_fail ? 'badge-success' : 'badge-muted'}" style="font-size:8px;">${a.safe_fail ? 'AMAN DIALIHKAN' : 'STOP'}</span>
          </span>
          <small class="text-sub" style="font-size:9px; flex:1; text-align:right;">${esc(a.message)}</small>
        </div>`).join('');
        const h = d.hasil_akhir || {};
        const okBox = `<div style="margin-top:8px; padding:10px 12px; border-radius:10px; background:${h.rugi ? '#fffbeb' : '#ecfdf5'}; border:1.5px solid ${h.rugi ? '#fde68a' : '#a7f3d0'};">
          <div style="font-size:10.5px; font-weight:900; color:#0f172a; margin-bottom:4px;">HASIL: ${esc(h.status)} &mdash; supplier final ${vpServerLabel(h.supplier)} (${esc(h.sku)})</div>
          <div style="font-size:10px; color:#334155; line-height:1.6;">
            SN: <code>${esc(h.sn || '-')}</code><br>
            Harga jual (tetap): <b class="mono">${fmtRp(h.harga_jual || 0)}</b> &bull; Modal supplier final: <b class="mono">${h.harga_modal ? fmtRp(h.harga_modal) : '-'}</b><br>
            Margin: <b class="mono ${h.rugi ? 'text-danger' : 'text-success'}">${h.margin === null || h.margin === undefined ? '-' : fmtRp(h.margin)}</b>
            ${h.rugi ? ' &mdash; <b>RUGI DIIZINKAN</b> (transaksi tidak dibatalkan)' : ''}
          </div>
        </div>`;
        const pol = d.kebijakan || {};
        const polBox = `<div style="display:flex; gap:5px; flex-wrap:wrap; margin-top:8px;">
          <span class="badge ${pol.harga_jual_mengikuti_asal ? 'badge-success' : 'badge-fail'}" style="font-size:8px;">HARGA JUAL IKUT ASAL</span>
          <span class="badge ${pol.rugi_diizinkan ? 'badge-success' : 'badge-fail'}" style="font-size:8px;">RUGI DIIZINKAN</span>
          <span class="badge ${pol.failover_aman ? 'badge-success' : 'badge-fail'}" style="font-size:8px;">FAILOVER AMAN</span>
        </div>`;
        if ($('vpLabResult')) $('vpLabResult').innerHTML = `<div style="background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:12px; padding:12px;">
          <div style="font-size:10.5px; font-weight:800; color:#0369a1; margin-bottom:7px;"><i class="fas fa-shield-halved"></i> ${esc(d.skenario || 'Uji jalur aman')}</div>
          ${att}${okBox}${polBox}</div>`;
      } catch (e) { vpLabError(e.message); }
    }
    
    
    // ================= PETA RUTE SUPPLIER (gaya "pilih lokasi" Google Maps) =================
    window.vpRouteChain = [];      // [{server, sku, nama, harga_modal}]
    window.vpRoutePickSrv = '';    // server yang sedang dibuka produknya
    
    function vpRouteServerMeta(srv) {
      const map = {
        api1: { label: 'API 1', sub: 'KHFY', hex: '#002dbb' },
        api2: { label: 'API 2', sub: 'KaJe', hex: '#0284c7' },
        api3: { label: 'API 3', sub: 'ICS', hex: '#7c3aed' },
        api4: { label: 'API 4', sub: 'PPOB', hex: '#059669' }
      };
      return map[String(srv || '').toLowerCase()] || { label: String(srv || '-').toUpperCase(), sub: '', hex: '#64748b' };
    }
    
    function openVpRoutePicker() {
      // Tarik rantai yang sudah tersimpan di form (mode teks) supaya peta & teks selalu sama.
      const existing = vpParseFallbackInput($('vpFormFallback') ? $('vpFormFallback').value : '');
      window.vpRouteChain = existing.map(it => {
        if (typeof it === 'string') {
          const up = it.toUpperCase();
          const m = up.match(/^(API[1-4]|ICS|KAJE)\s*[:|\/]\s*(.+)$/);
          if (m) {
            let sv = m[1].toLowerCase();
            if (sv === 'ics') sv = 'api3';
            if (sv === 'kaje') sv = 'api2';
            return { server: sv, sku: m[2], nama: '' };
          }
          const node = (window.rawVirtualProducts || []).find(x => String(x.kode_produk || x.kode || '').toUpperCase() === up);
          if (node) return { server: String(node.target_server || 'api1').toLowerCase(), sku: String(node.kode_produk_tujuan || '').toUpperCase(), nama: String(node.nama_produk || '') + ' (buatan)' };
          return null;
        }
        if (it && typeof it === 'object') {
          return { server: String(it.target_server || 'api1').toLowerCase(), sku: String(it.kode_produk_tujuan || it.sku || '').toUpperCase(), nama: '' };
        }
        return null;
      }).filter(Boolean);
    
      window.vpRoutePickSrv = '';
      if ($('vpRouteStepPick')) $('vpRouteStepPick').style.display = 'none';
      if ($('vpRouteSearch')) $('vpRouteSearch').value = '';
      renderVpRoutePicker();
      const m = $('modalVpRoutePicker');
      if (m) { m.classList.add('show'); m.style.display = 'flex'; }
    }
    
    // ===== MODE FORM: 'buatan' (produk baru) vs 'alihkan' (produk asli dialihkan) =====
    function vpFormMode() {
      return ($('vpFormMode') ? $('vpFormMode').value : 'buatan') === 'alihkan' ? 'alihkan' : 'buatan';
    }
    
    function setVpMode(mode) {
      const m = mode === 'alihkan' ? 'alihkan' : 'buatan';
      if ($('vpFormMode')) $('vpFormMode').value = m;
      const cardB = $('vpModeCardBuatan'), cardA = $('vpModeCardAlihkan');
      if (cardB) { cardB.style.borderColor = (m === 'buatan') ? '#002dbb' : '#cbd5e1'; cardB.style.background = (m === 'buatan') ? '#eff6ff' : '#ffffff'; }
      if (cardA) { cardA.style.borderColor = (m === 'alihkan') ? '#7c3aed' : '#cbd5e1'; cardA.style.background = (m === 'alihkan') ? '#faf5ff' : '#ffffff'; }
      if ($('vpModeHint')) $('vpModeHint').style.display = (m === 'alihkan') ? 'block' : 'none';
      if ($('vpFormKodeLabel')) $('vpFormKodeLabel').innerText = (m === 'alihkan') ? 'Kode Produk Asli yang Dialihkan' : 'Kode Produk Buatan (SKU Alias)';
      if ($('vpFormKodeHint')) $('vpFormKodeHint').innerHTML = (m === 'alihkan') ? 'Kode produk yang SUDAH ADA di supplier (mis. <code>PLS20</code>). Pembeliannya dialihkan ke supplier pilihan di bawah.' : 'Kode unik yang dilihat dan di-hit oleh user.';
      if ($('vpFormKode')) $('vpFormKode').placeholder = (m === 'alihkan') ? 'Contoh: PLS20, TSEL20' : 'Contoh: SUPE-10GB, KDA-PLN20';
      const vpAlihFieldGroups = [
        $('vpFormKode') ? $('vpFormKode').closest('.form-group') : null,
        $('vpFormTarget') ? $('vpFormTarget').closest('.form-group') : null,
        $('vpFormNama') ? $('vpFormNama').closest('.form-group') : null,
        $('vpFormFilterSelect') ? $('vpFormFilterSelect').closest('.form-group') : null,
        $('vpFormDisplayServer') ? $('vpFormDisplayServer').closest('.form-group') : null,
        $('vpFormDeskripsi') ? $('vpFormDeskripsi').closest('.form-group') : null,
        $('vpFormActive') ? $('vpFormActive').closest('.switch-row') : null
      ];
      vpAlihFieldGroups.forEach(el => { if (el) el.style.display = (m === 'alihkan') ? 'none' : ''; });
      if ($('vpFormKode')) $('vpFormKode').disabled = false;
      if ($('vpFormTarget')) $('vpFormTarget').disabled = false;
      if (m === 'alihkan' && $('vpFormTarget') && $('vpFormKode')) $('vpFormKode').value = ($('vpFormTarget').value || '').trim().toUpperCase();
      if ($('vpFormNama')) $('vpFormNama').disabled = false;
      if ($('vpFormHarga')) $('vpFormHarga').disabled = false;
      const btn = $('btnSaveVirtualProduct');
      if (btn) btn.innerHTML = (m === 'alihkan') ? '<i class="fas fa-shuffle"></i> Simpan Pengalihan' : '<i class="fas fa-floppy-disk"></i> Simpan Produk Buatan';
      if ($('modalVpTitle')) $('modalVpTitle').innerText = (m === 'alihkan') ? 'Alihkan Produk Asli' : (($('vpIsEdit') && $('vpIsEdit').value === '1') ? 'Edit Produk Buatan' : 'Tambah Produk Buatan');
      renderVpRouteSummary();
    }
    
    function vpRouteStartInfo() {
      const isAlih = vpFormMode() === 'alihkan';
      const srv = isAlih ? (($('vpFormSourceServer') && $('vpFormSourceServer').value) || 'api4') : (($('vpFormTargetServer') && $('vpFormTargetServer').value) || 'api1');
      const sku = isAlih ? (($('vpFormKode') ? $('vpFormKode').value : '') || '').trim().toUpperCase() : (($('vpFormTarget') ? $('vpFormTarget').value : '') || '').trim().toUpperCase();
      const nama = ($('vpFormNama') ? $('vpFormNama').value : '').trim();
      return { srv, sku, nama };
    }
    
    function renderVpRoutePicker() {
      const start = vpRouteStartInfo();
      const meta = vpRouteServerMeta(start.srv);
      if ($('vpRouteStartLabel')) $('vpRouteStartLabel').innerText = (start.nama || 'Produk ini') + ' — ' + vpServerLabel(start.srv);
      if ($('vpRouteStartSub')) $('vpRouteStartSub').innerHTML = 'UTAMA: <b>' + esc(start.sku || '(kode tujuan belum diisi)') + '</b>';
    
      // Hitung jumlah pin terpakai per server
      const counts = { api1: 0, api2: 0, api3: 0, api4: 0 };
      window.vpRouteChain.forEach(w => { if (counts[w.server] !== undefined) counts[w.server]++; });
      ['api1', 'api2', 'api3', 'api4'].forEach(sv => {
        const el = $('vpRouteCount' + sv.charAt(0).toUpperCase() + sv.slice(1));
        if (el) el.innerText = counts[sv];
        const card = document.querySelector('.vp-map-pin-card[data-srv="' + sv + '"]');
        if (card) card.classList.toggle('is-picked', counts[sv] > 0);
      });
    
      // Daftar tujuan terpilih (waypoint)
      const box = $('vpRouteWaypoints');
      if (box) {
        if (!window.vpRouteChain.length) {
          box.innerHTML = '<div class="vp-route-empty"><i class="fas fa-map-pin"></i> Belum ada supplier cadangan. Klik salah satu pin server di bawah untuk menambah tujuan.</div>';
        } else {
          box.innerHTML = window.vpRouteChain.map((w, i) => {
            const sm = vpRouteServerMeta(w.server);
            return `<div class="vp-route-wp">
              <span class="wp-idx">${i + 1}</span>
              <div class="wp-txt">
                <b><i class="fas fa-location-dot" style="color:${sm.hex};"></i> ${esc(w.sku || '-')}</b>
                <small>${sm.label} (${sm.sub})${w.nama ? ' • ' + esc(w.nama) : ''}</small>
              </div>
              <button type="button" class="wp-del" onclick="vpRouteRemoveAt(${i})" title="Hapus tujuan ini"><i class="fas fa-xmark"></i></button>
            </div>`;
          }).join('');
        }
      }
      drawVpRouteLines();
    }
    
    // Garis rute antar kartu (SVG) — meniru "direction line" pada peta.
    function drawVpRouteLines() {
      const svg = $('vpRouteMapSvg');
      const host = svg ? svg.parentElement : null;
      if (!svg || !host) return;
      const hr = host.getBoundingClientRect();
      svg.setAttribute('viewBox', `0 0 ${host.offsetWidth} ${host.offsetHeight}`);
      const pts = [];
      const startEl = $('vpRouteStartLabel');
      if (startEl) {
        const r = startEl.closest('div[style*="border:2px solid"]') || startEl.parentElement;
        const rr = r.getBoundingClientRect();
        pts.push({ x: rr.left + rr.width / 2 - hr.left, y: rr.bottom - hr.top, color: '#002dbb' });
      }
      document.querySelectorAll('#vpRouteWaypoints .vp-route-wp').forEach(el => {
        const r = el.getBoundingClientRect();
        pts.push({ x: r.left + 18 - hr.left, y: r.top + r.height / 2 - hr.top, color: '#059669' });
      });
      if (pts.length < 2) { svg.innerHTML = ''; return; }
      let d = '';
      for (let i = 0; i < pts.length - 1; i++) {
        const a = pts[i], b = pts[i + 1];
        const midY = (a.y + b.y) / 2;
        d += `<path d="M ${a.x} ${a.y} C ${a.x} ${midY}, ${b.x} ${midY}, ${b.x} ${b.y}" fill="none" stroke="${a.color}" stroke-width="2" stroke-dasharray="6,4" stroke-linecap="round" opacity="0.55"/>`;
      }
      svg.innerHTML = d;
    }
    
    function vpRoutePickServer(srv) {
      window.vpRoutePickSrv = srv;
      const meta = vpRouteServerMeta(srv);
      if ($('vpRoutePickTitle')) $('vpRoutePickTitle').innerHTML = `<i class="fas fa-location-dot" style="color:${meta.hex};"></i> Pilih produk di ${meta.label} (${meta.sub})`;
      if ($('vpRouteStepPick')) $('vpRouteStepPick').style.display = 'block';
      if ($('vpRouteSearch')) { $('vpRouteSearch').value = ''; $('vpRouteSearch').focus(); }
    
      // Pastikan katalog server ini sudah dimuat
      if (typeof loadBenchmarksForServer === 'function') {
        try { loadBenchmarksForServer(srv, false); } catch (e) {}
      }
      setTimeout(renderVpRouteProductList, 350);
      renderVpRouteProductList();
    }
    
    function vpRouteBackToMap() {
      if ($('vpRouteStepPick')) $('vpRouteStepPick').style.display = 'none';
      window.vpRoutePickSrv = '';
    }
    
    function renderVpRouteProductList() {
      const box = $('vpRouteProductList');
      if (!box) return;
      const srv = window.vpRoutePickSrv;
      if (!srv) { box.innerHTML = ''; return; }
      const q = (($('vpRouteSearch') || {}).value || '').toLowerCase().trim();
      const list = getSourceListForServer(srv) || [];
      const already = new Set(window.vpRouteChain.map(w => w.server + '|' + w.sku));
      let items = list.filter(it => {
        const k = String(it.kode || '').toUpperCase();
        if (already.has(srv + '|' + k)) return false;
        if (!q) return true;
        return k.toLowerCase().includes(q) || String(it.nama || '').toLowerCase().includes(q);
      }).slice(0, 120);
    
      if (!items.length) {
        box.innerHTML = `<div class="empty" style="padding:14px; font-size:10px;">${list.length ? 'Semua produk server ini sudah dipilih / tidak cocok.' : '<i class="fas fa-spinner fa-spin"></i> Memuat katalog ' + vpServerLabel(srv) + '...'}</div>`;
        return;
      }
      box.innerHTML = items.map(it => {
        const kode = String(it.kode || '').toUpperCase();
        const modal = parseInt(it.harga_modal || 0, 10);
        const st = String(it.status || 'READY').toUpperCase();
        const down = ['GANGGUAN', 'KOSONG', 'CLOSE', 'CLOSED', 'NONAKTIF', 'OFF', 'MAINTENANCE', 'TUTUP'].includes(st) || (it.stock !== undefined && it.stock !== '-' && parseInt(it.stock, 10) <= 0);
        return `<div onclick="vpRouteAdd('${srv}','${esc(kode)}','${esc(String(it.nama || kode)).replace(/'/g, "\\'")}',${modal})"
          style="display:flex; justify-content:space-between; align-items:center; gap:8px; padding:6px 9px; border-radius:8px; cursor:pointer; margin-bottom:3px; background:${down ? '#fef2f2' : '#f8fafc'}; border:1px solid ${down ? '#fecaca' : '#e2e8f0'};"
          onmouseover="this.style.background='#eff6ff'" onmouseout="this.style.background='${down ? '#fef2f2' : '#f8fafc'}'">
          <span style="display:flex; align-items:center; gap:6px; min-width:0;">
            <i class="fas fa-plus-circle" style="color:#059669; font-size:10px;"></i>
            <code style="font-size:10px; font-weight:800;">${esc(kode)}</code>
            <small style="font-size:9.5px; color:#334155; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${esc(it.nama || kode)}</small>
          </span>
          <span style="display:flex; align-items:center; gap:6px; flex-shrink:0;">
            ${down ? '<span class="badge badge-fail" style="font-size:7.5px;">' + st + '</span>' : ''}
            <small class="mono" style="font-size:9.5px; color:#64748b;">${modal > 0 ? fmtRp(modal) : '-'}</small>
          </span>
        </div>`;
      }).join('');
    }
    
    function vpRouteAdd(srv, sku, nama, modal) {
      window.vpRouteChain.push({ server: srv, sku: String(sku).toUpperCase(), nama: nama || '', harga_modal: parseInt(modal || 0, 10) });
      renderVpRoutePicker();
      const box = $('vpRouteProductList');
      if (box) box.scrollTop = 0;
      renderVpRouteProductList();
      toast('success', 'Tujuan Ditambahkan', vpServerLabel(srv) + ' : ' + sku + ' (urutan ' + window.vpRouteChain.length + ')');
    }
    
    function vpRouteRemoveAt(i) {
      window.vpRouteChain.splice(i, 1);
      renderVpRoutePicker();
      if (window.vpRoutePickSrv) renderVpRouteProductList();
    }
    
    function clearVpRouteChain() {
      window.vpRouteChain = [];
      if ($('vpFormFallback')) $('vpFormFallback').value = '';
      renderVpRouteSummary();
      toast('info', 'Rute Direset', 'Semua supplier cadangan dikosongkan.');
    }
    
    function saveVpRoutePicker() {
      const txt = window.vpRouteChain.map(w => String(w.server).toUpperCase() + ':' + w.sku).join('\n');
      if ($('vpFormFallback')) $('vpFormFallback').value = txt;
      renderVpRouteSummary();
      closeModal('modalVpRoutePicker');
      toast('success', 'Rute Disimpan', window.vpRouteChain.length ? (window.vpRouteChain.length + ' supplier cadangan tersusun.') : 'Tanpa supplier cadangan.');
    }
    
    // Ringkasan rute di dalam form (chip berurutan)
    function renderVpRouteSummary() {
      const box = $('vpRouteSummary');
      if (!box) return;
      const start = vpRouteStartInfo();
      const stMeta = vpRouteServerMeta(start.srv);
      let html = `<span style="display:inline-flex; align-items:center; gap:4px; background:${stMeta.hex}; color:#fff; border-radius:999px; padding:3px 9px; font-size:9px; font-weight:800;">
        <i class="fas fa-flag-checkered" style="font-size:7.5px;"></i> UTAMA ${vpServerLabel(start.srv)} <code style="color:#fff; font-size:9px;">${esc(start.sku || '—')}</code></span>`;
      const chain = window.vpRouteChain || [];
      const isAlih = (typeof vpFormMode === 'function' ? vpFormMode() : 'buatan') === 'alihkan';
      if (!chain.length) {
        html += `<span style="color:#94a3b8; font-weight:800; margin:0 3px;">&rarr;</span><span style="font-size:9px; color:${isAlih ? '#b45309' : '#64748b'}; font-style:italic;">${isAlih ? 'BELUM ADA TUJUAN — alihkan ke supplier mana?' : 'belum ada cadangan'}</span>`;
      } else {
        chain.forEach((w, i) => {
          const m = vpRouteServerMeta(w.server);
          const jual = parseInt(($('vpFormHarga') || {}).value || 0, 10);
          const modal = parseInt(w.harga_modal || 0, 10);
          const rugi = jual > 0 && modal > 0 && (jual - modal) < 0;
          html += `<span style="color:#94a3b8; font-weight:800; margin:0 2px;">&rarr;</span>
            <span style="display:inline-flex; align-items:center; gap:4px; background:#fff; color:${m.hex}; border:1.5px solid ${rugi ? '#fca5a5' : m.hex}; border-radius:999px; padding:3px 9px; font-size:9px; font-weight:800;">
            <i class="fas fa-location-dot" style="font-size:7.5px;"></i> ${isAlih ? (i === 0 ? 'TUJUAN ' : i + 1 + '. ') : (i + 1) + '. '}${m.label} <code style="font-size:9px;">${esc(w.sku)}</code>${rugi ? ' <span style="color:#b91c1c; font-size:8px;">RUGI</span>' : ''}</span>`;
        });
      }
      box.innerHTML = html;
    }
    
    async function previewVpRoutingChain() {
      const box = $('vpFormRoutePreview');
      if (!box) return;
      const kode = ($('vpFormKode').value || '').trim().toUpperCase();
      const srv = ($('vpFormTargetServer') ? $('vpFormTargetServer').value : 'api1') || 'api1';
      if (!kode) return toast('warn', 'Kode Kosong', 'Isi Kode Produk Buatan terlebih dahulu.');
      const fallback = vpParseFallbackInput($('vpFormFallback') ? $('vpFormFallback').value : '');
      box.style.display = 'block';
      box.innerHTML = '<div style="font-size:10px; color:#0369a1;"><i class="fas fa-spinner fa-spin"></i> Menyusun jalur...</div>';
      const legs = [{ server: srv, sku: ($('vpFormTarget').value || '').trim().toUpperCase(), harga_modal: parseInt($('vpFormModal').value || 0, 10), posisi: 'utama' }];
      fallback.forEach(f => {
        if (typeof f === 'string') {
          const node = (window.rawVirtualProducts || []).find(x => String(x.kode_produk || x.kode || '').toUpperCase() === f);
          if (node) legs.push({ server: node.target_server || 'api1', sku: node.kode_produk_tujuan || '', harga_modal: 0, posisi: 'cadangan', via: f });
        } else {
          const b = getBenchmarkDetailByServerAndCode(f.target_server, f.kode_produk_tujuan);
          legs.push({ server: f.target_server, sku: f.kode_produk_tujuan, harga_modal: b ? parseInt(b.harga_modal || 0, 10) : 0, posisi: 'cadangan' });
        }
      });
      const jual = parseInt($('vpFormHarga').value || 0, 10);
      const rows = legs.map((l, i) => {
        const modal = parseInt(l.harga_modal || 0, 10);
        const margin = (jual > 0 && modal > 0) ? (jual - modal) : null;
        const mTxt = margin === null ? '<span class="text-sub">-</span>' : (margin < 0 ? `<b class="text-danger">${fmtRp(margin)} RUGI</b>` : `<b class="text-success">+${fmtRp(margin)}</b>`);
        return `<div style="display:flex; justify-content:space-between; align-items:center; gap:6px; padding:5px 8px; border-radius:8px; margin-bottom:4px; background:${i === 0 ? '#eff6ff' : '#ffffff'}; border:1px solid ${i === 0 ? '#bfdbfe' : '#e2e8f0'};">
          <span style="font-size:9.5px; font-weight:800;">${i === 0 ? 'UTAMA' : 'CADANGAN ' + i} ${vpServerLabel(l.server)} <code>${esc(l.sku || '-')}</code>${l.via ? ` <small class="text-sub">via ${esc(l.via)}</small>` : ''}</span>
          <span class="mono" style="font-size:9.5px;">modal ${modal > 0 ? fmtRp(modal) : '-'} &bull; ${mTxt}</span>
        </div>`;
      }).join('');
      box.innerHTML = `<div style="font-size:9.5px; font-weight:800; color:#0369a1; margin-bottom:5px;"><i class="fas fa-route"></i> RANTAI ROUTING (harga jual tetap ${jual > 0 ? fmtRp(jual) : '-'})</div>${rows}`;
    }
    
    function getBenchmarkDetailByServerAndCode(srv, targetCode) {
      const clean = String(targetCode || '').trim().toUpperCase();
      if (!clean) return null;
      const primaryList = (srv === 'api4') ? (window.rawApi4Benchmarks || []) : ((srv === 'api3') ? (window.rawApi3Benchmarks || []) : ((srv === 'api2') ? (window.rawApi2Benchmarks || []) : (window.rawApi1Benchmarks || [])));
      let found = primaryList.find(x => String(x.kode || '').trim().toUpperCase() === clean) || null;
      if (!found && srv === 'api1') {
        found = (window.rawVirtualBenchmark || []).find(x => String(x.kode || '').trim().toUpperCase() === clean) || null;
      }
      return found;
    }
    
    function useBenchmarkAsTarget(targetCode, targetName, modalPrice, serverCode) {
      closeModal('modalVpSupplierPicker');
      const srv = serverCode || 'api1';
      const bObj = getBenchmarkDetailByServerAndCode(srv, targetCode);
      openAddVirtualProductModal();
      if ($('vpModeCardAlihkan')) $('vpModeCardAlihkan').style.display = '';
      if ($('vpModeCardBuatan')) $('vpModeCardBuatan').style.display = '';
      $('vpFormTargetServer').value = srv;
      if ($('vpFormSourceServer')) $('vpFormSourceServer').value = srv;
      if ($('vpFormDisplayServer')) $('vpFormDisplayServer').value = (srv === 'api3') ? 'api3' : ((srv === 'api2') ? 'api2' : 'api1');
      updateVpTargetDatalist();
      $('vpFormTarget').value = targetCode;
      $('vpFormNama').value = targetName;
      $('vpFormModal').value = (bObj && bObj.harga_modal) ? bObj.harga_modal : modalPrice;
      const baseModal = parseInt($('vpFormModal').value || modalPrice || 0, 10);
      $('vpFormHarga').value = baseModal ? (baseModal + 1500) : '';
      if ($('vpFormDeskripsi')) {
        const descVal = bObj ? (bObj.deskripsi || bObj.keterangan || (Array.isArray(bObj.description) ? bObj.description.join(', ') : '') || '') : '';
        $('vpFormDeskripsi').value = descVal;
      }
      calcVpMargin();
    }
    
    function onVpTargetChange() {
      const tCode = ($('vpFormTarget').value || '').trim().toUpperCase();
      const srv   = ($('vpFormTargetServer') ? $('vpFormTargetServer').value : 'api1');
      const bObj  = getBenchmarkDetailByServerAndCode(srv, tCode);
      if (vpFormMode() === 'alihkan' && $('vpFormKode')) $('vpFormKode').value = tCode;
      $('vpFormModal').value = bObj ? parseInt(bObj.harga_modal || 0, 10) : 0;
      if ($('vpFormDeskripsi') && !$('vpFormDeskripsi').value.trim() && bObj) {
        const descVal = bObj.deskripsi || bObj.keterangan || (Array.isArray(bObj.description) ? bObj.description.join(', ') : '') || '';
        if (descVal) $('vpFormDeskripsi').value = descVal;
      }
      calcVpMargin();
    }
    
    function calcVpMargin() {
      const modal  = parseInt($('vpFormModal').value || 0, 10);
      const jual   = parseInt($('vpFormHarga').value || 0, 10);
      const margin = jual - modal;
      const pct    = modal > 0 ? Math.round((margin / modal) * 100) : 0;
      const resEl  = $('vpMarginResultTxt');
      if (!resEl) return;
      if (jual <= 0) {
        resEl.innerText = 'Rp 0 (0%)';
        resEl.className = 'mono';
      } else if (margin >= 0) {
        resEl.innerText = '+' + fmtRp(margin) + ' (' + pct + '%)';
        resEl.className = 'mono text-success';
      } else {
        resEl.innerText = '-' + fmtRp(Math.abs(margin)) + ' (' + pct + '%) [RUGI!]';
        resEl.className = 'mono text-danger';
      }
    }
    
    async function submitVirtualProductAdmin() {
      const mode = vpFormMode();
      const filterVal = $('vpFormFilterSelect') ? $('vpFormFilterSelect').value.trim() : '';
    
      if (mode === 'alihkan') {
        // MODE ALIHKAN: cukup kode produk asli + supplier tujuan. Filter & harga tidak wajib.
        const kodeAsli = ($('vpFormKode').value || '').trim().toUpperCase();
        if (!kodeAsli) {
          return toast('warn', 'Kode Produk Asli Wajib', 'Isi kode produk yang sudah ada di supplier (contoh: PLS20).');
        }
        if (!window.vpRouteChain || !window.vpRouteChain.length) {
          return toast('warn', 'Supplier Tujuan Belum Dipilih', 'Klik "Pilih Rute di Peta" lalu pilih supplier yang menangani pembelian produk ini.');
        }
        // Supplier tujuan = pin pertama pada rantai
        const sourceSrv = (($('vpIsEdit') && $('vpIsEdit').value === '1' && $('vpFormSourceServer') && $('vpFormSourceServer').value) ? $('vpFormSourceServer').value : (($('vpFormTargetServer') && $('vpFormTargetServer').value) || 'api4'));
        if ($('vpFormSourceServer')) $('vpFormSourceServer').value = sourceSrv;
    
        const tujuan = window.vpRouteChain[0];
        if ($('vpFormTargetServer')) $('vpFormTargetServer').value = tujuan.server;
        if ($('vpFormTarget')) $('vpFormTarget').value = String(tujuan.sku || '').toUpperCase();
      } else if (!filterVal) {
        return toast('warn', 'Filter Wajib', 'Silakan pilih Kategori Filter terlebih dahulu! Jika belum ada, klik [+ Tambah Filter Baru].');
      }
    
      const p = {
        kode_produk: ($('vpFormKode').value || '').trim().toUpperCase(),
        kode_produk_tujuan: ($('vpFormTarget').value || '').trim().toUpperCase(),
        source_server: (mode === 'alihkan' ? (($('vpFormSourceServer') && $('vpFormSourceServer').value) || 'api4') : (($('vpFormTargetServer') && $('vpFormTargetServer').value) || 'api1')),
    
        target_server: ($('vpFormTargetServer') ? $('vpFormTargetServer').value : 'api1'),
        display_server: ($('vpFormDisplayServer') ? $('vpFormDisplayServer').value : 'api1'),
        nama_produk: ($('vpFormNama').value || '').trim(),
        filter: filterVal,
        harga_jual: parseInt($('vpFormHarga').value || 0, 10),
        deskripsi: ($('vpFormDeskripsi').value || '').trim(),
        status_aktif: $('vpFormActive').checked,
        fallback_suppliers: vpParseFallbackInput($('vpFormFallback') ? $('vpFormFallback').value : ''),
        mode_routing: mode
      };
      if (!p.kode_produk || !p.kode_produk_tujuan) {
        return toast('warn', 'Data Belum Lengkap', 'Kode Produk dan Kode Tujuan Asli wajib diisi!');
      }
      if (mode !== 'alihkan' && (!p.nama_produk || p.harga_jual <= 0)) {
        return toast('warn', 'Data Belum Lengkap', 'Nama dan Harga Jual wajib diisi dengan benar!');
      }
      const btn = $('btnSaveVirtualProduct');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...'; }
      try {
        const res = await apiCall('admin_save_virtual_product', p);
        if (res.status) {
          toast('success', mode === 'alihkan' ? 'Pengalihan Disimpan' : 'Produk Buatan Disimpan', res.message || 'Data berhasil disimpan');
          closeModal('modalVirtualProduct');
          window.vpSelectedNodeCode = p.kode_produk;
          await loadVirtualProductsAdmin(false);
        } else {
          toast('error', 'Gagal Menyimpan', res.message || 'Error server');
        }
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = (vpFormMode() === 'alihkan') ? '<i class="fas fa-shuffle"></i> Simpan Pengalihan' : '<i class="fas fa-floppy-disk"></i> Simpan Produk Buatan'; }
      }
    }
    
    async function toggleVirtualProductStatusAdmin(code, state) {
      try {
        const res = await apiCall('admin_toggle_virtual_product', { kode_produk: code, status_aktif: state });
        if (res.status) {
          toast('success', 'Status Berubah', res.message);
          loadVirtualProductsAdmin(false);
        } else {
          toast('error', 'Gagal', res.message);
        }
      } catch (e) { toast('error', 'Kesalahan', e.message); }
    }
    
    async function deleteVirtualProductAdmin(code) {
      askConfirm('Hapus Produk Buatan', 'Hapus produk buatan <b>' + esc(code) + '</b> secara permanen dari peta?', async () => {
        try {
          const res = await apiCall('admin_delete_virtual_product', { kode_produk: code });
          if (res.status) {
            toast('success', 'Produk Dihapus', res.message);
            if (window.vpSelectedNodeCode === code) closeVpFloatTools();
            loadVirtualProductsAdmin(false);
          } else {
            toast('error', 'Gagal Menghapus', res.message);
          }
        } catch (e) { toast('error', 'Kesalahan', e.message); }
      }, 'Hapus');
    }
    window.bubbleDragMoved = false;
    let isBubbleDragging = false;
    let bubbleStartTime = 0;
    let bubbleStartX = 0, bubbleStartY = 0;
    let bubbleInitLeft = 0, bubbleInitTop = 0;
    window.liveStockXlaList = [];
    
    function getBodyZoom() {
      const z = parseFloat(window.getComputedStyle(document.body).zoom);
      return (isNaN(z) || z <= 0) ? 1 : z;
    }
    
    function initDraggableBubble() {
      const el = $('floatingStockBubble');
      if (!el || el._dragBound) return;
      el._dragBound = true;
    
      const onStart = (e) => {
        if (e.button && e.button !== 0) return;
        isBubbleDragging = true;
        window.bubbleDragMoved = false;
        bubbleStartTime = Date.now();
        const zoom = getBodyZoom();
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        bubbleStartX = clientX;
        bubbleStartY = clientY;
    
        const rect = el.getBoundingClientRect();
        bubbleInitLeft = rect.left / zoom;
        bubbleInitTop = rect.top / zoom;
    
        el.style.bottom = 'auto';
        el.style.right = 'auto';
        el.style.left = bubbleInitLeft + 'px';
        el.style.top = bubbleInitTop + 'px';
        el.style.cursor = 'grabbing';
      };
    
      const onMove = (e) => {
        if (!isBubbleDragging) return;
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        const zoom = getBodyZoom();
        const dx = (clientX - bubbleStartX) / zoom;
        const dy = (clientY - bubbleStartY) / zoom;
    
        if (Math.abs(dx) > 5 || Math.abs(dy) > 5) {
          window.bubbleDragMoved = true;
        }
    
        let nextX = bubbleInitLeft + dx;
        let nextY = bubbleInitTop + dy;
    
        const maxW = (window.innerWidth / zoom) - el.offsetWidth - 8;
        const maxH = (window.innerHeight / zoom) - el.offsetHeight - 8;
        nextX = Math.max(8, Math.min(nextX, maxW));
        nextY = Math.max(8, Math.min(nextY, maxH));
    
        el.style.left = nextX + 'px';
        el.style.top = nextY + 'px';
      };
    
      const onEnd = () => {
        if (!isBubbleDragging) return;
        isBubbleDragging = false;
        el.style.cursor = 'grab';
        const duration = Date.now() - bubbleStartTime;
    
        if (!window.bubbleDragMoved || duration < 240) {
          window.bubbleDragMoved = false;
          openStockBubbleModal();
          return;
        }
    
        const zoom = getBodyZoom();
        const rect = el.getBoundingClientRect();
        const curLeft = rect.left / zoom;
        const curTop = rect.top / zoom;
        const maxW = (window.innerWidth / zoom) - el.offsetWidth - 8;
        const maxH = (window.innerHeight / zoom) - el.offsetHeight - 8;
        el.style.left = Math.max(8, Math.min(curLeft, maxW)) + 'px';
        el.style.top = Math.max(8, Math.min(curTop, maxH)) + 'px';
      };
    
      el.addEventListener('mousedown', onStart);
      window.addEventListener('mousemove', onMove, { passive: false });
      window.addEventListener('mouseup', onEnd);
    
      el.addEventListener('touchstart', onStart, { passive: true });
      window.addEventListener('touchmove', onMove, { passive: true });
      window.addEventListener('touchend', onEnd);
    }
    
    function cleanXlaQuotaText(raw) {
      if (!raw || typeof raw !== 'string') return '';
      let str = raw.replace(/[\r\n]+/g, ' ').trim();
      
      // 1. Ekstrak langsung blok inti dari Area 1 sampai angka/GB Area 4
      const areaMatch = str.match(/(?:Area\s*1\b[\s\S]*?Area\s*4\s*[:=]?\s*[\d\s\-\.]+\s*(?:GB|MB)?)/i);
      if (areaMatch) {
        str = areaMatch[0];
      } else {
        // Fallback: potong prefix 'Details Kuota :' dan suffix 'noted : ...'
        str = str.split(/(?:\bnoted?\b|\bcatatan\b|\bnotes?\b|\bperhatian\b|\bsyarat\b|\bofficial\b)\s*[:\-~]/i)[0];
        str = str.replace(/^(?:details?|rincian|info)?\s*kuota\s*[:\-~]\s*/i, '');
      }
      
      // 2. Bersihkan simbol tilde ~, strip, koma di awal/akhir dan rapikan spasi
      str = str.replace(/^[~\s\-:]+|[~\s\-:]+$/g, '').trim();
      str = str.replace(/\s*~\s*/g, ' ').replace(/\s{2}/g, ' ');
      return str;
    }
    
    async function fetchLiveStockXla() {
      try {
        const adminKey = (S.currentUser && S.currentUser.api_key) ? S.currentUser.api_key : '';
        const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/api1.php?action=list&api_key=' + encodeURIComponent(adminKey) + '&_t=' + Date.now();
        const res = await fetch(endpoint, { cache: 'no-store' });
        const json = await res.json();
        const prods = json.data || (Array.isArray(json) ? json : []);
        if (Array.isArray(prods) && prods.length) {
          window.liveStockXlaList = prods.filter(item => {
            const c = String(item.kode || item.kode_produk || item.code || '').trim().toUpperCase();
            return c.startsWith('XLA') && !c.startsWith('XLAP');
          }).map(item => {
            const kode = String(item.kode || item.kode_produk || item.code || '').trim().toUpperCase();
            const nama = String(item.nama_produk || item.nama || item.keterangan || kode).trim();
            let desk = String(item.deskripsi || item.keterangan || item.description || '').trim();
            if (desk && /area\s*1/i.test(desk)) {
              desk = cleanXlaQuotaText(desk);
            } else if (!desk || desk.toLowerCase().includes('akrab fresh xl axiata resmi')) {
              desk = getXlaQuotaDesc(item);
            }
            const stock = item.stock !== undefined ? String(item.stock) : '0';
            const status = String(item.status || 'READY').toUpperCase();
            const harga = parseInt(item.harga_final || item.harga_modal || item.harga || 0, 10);
            return { kode, nama, deskripsi: desk, stock, status, harga };
          });
          renderBubbleStockBadge();
          renderBubbleStockList();
        }
      } catch(e) {
        console.error('Gagal mengambil live stock XLA:', e);
      }
    }
    
    function getXlaQuotaDesc(item) {
      const raw = String(item.deskripsi || item.keterangan || item.description || '').trim();
      if (raw && /area\s*1/i.test(raw)) {
        return cleanXlaQuotaText(raw);
      }
      const code = String(item.kode || '').toUpperCase();
      const name = String(item.nama || '').toUpperCase();
      const match = code.match(/XLA\s*(\d+)/i) || name.match(/(\d+)\s*GB/i) || code.match(/(\d+)/);
      const n = match ? parseInt(match[1], 10) : 0;
    
      if (n > 0) {
        let a1, a2, a3, a4;
        if (n <= 10) {
          a1 = '10 - 12 GB'; a2 = '12 - 14 GB'; a3 = '15 - 20 GB'; a4 = '25 - 28 GB';
        } else if (n <= 16) {
          a1 = n + ' - ' + (n + 2) + ' GB';
          a2 = (n + 2) + ' - ' + (n + 5) + ' GB';
          a3 = (n + 7) + ' - ' + (n + 12) + ' GB';
          a4 = (n + 15) + ' - ' + (n + 25) + ' GB';
        } else if (n <= 30) {
          a1 = n + ' - ' + (n + 3) + ' GB';
          a2 = (n + 3) + ' - ' + (n + 7) + ' GB';
          a3 = (n + 10) + ' - ' + (n + 18) + ' GB';
          a4 = (n + 25) + ' - ' + (n + 38) + ' GB';
        } else if (n <= 45) {
          a1 = n + ' - ' + (n + 4) + ' GB';
          a2 = (n + 4) + ' - ' + (n + 9) + ' GB';
          a3 = (n + 12) + ' - ' + (n + 22) + ' GB';
          a4 = (n + 32) + ' - ' + (n + 48) + ' GB';
        } else if (n <= 70) {
          a1 = n + ' - ' + (n + 5) + ' GB';
          a2 = (n + 5) + ' - ' + (n + 12) + ' GB';
          a3 = (n + 17) + ' - ' + (n + 28) + ' GB';
          a4 = (n + 45) + ' - ' + (n + 65) + ' GB';
        } else {
          a1 = n + ' - ' + (n + 8) + ' GB';
          a2 = (n + 8) + ' - ' + (n + 18) + ' GB';
          a3 = (n + 25) + ' - ' + (n + 40) + ' GB';
          a4 = (n + 60) + ' - ' + (n + 85) + ' GB';
        }
        return 'AREA 1 = ' + a1 + ' AREA 2 = ' + a2 + ' AREA 3 = ' + a3 + ' AREA 4 = ' + a4;
      }
      return 'AREA 1 s/d AREA 4 = Sesuai Lokasi Anggota Akrab';
    }
    
    function toggleStockBubble(show) {
      const b = $('floatingStockBubble');
      if (b) b.style.display = show ? 'block' : 'none';
      if (show) {
        initDraggableBubble();
        fetchLiveStockXla();
        toast('success', 'Tabel Stock Aktif', 'Bubble stok XLA live siap digunakan (dapat digeser bebas)');
      }
    }
    
    function renderBubbleStockBadge() {
      const list = (window.liveStockXlaList && window.liveStockXlaList.length) ? window.liveStockXlaList : (window.rawVirtualBenchmark || []).filter(b => {
        const c = String(b.kode || '').toUpperCase();
        return c.startsWith('XLA') && !c.startsWith('XLAP');
      });
      const badge = $('bubbleStockBadge');
      const totalCount = $('bubbleTotalCount');
      if (badge) badge.innerText = list.length;
      if (totalCount) totalCount.innerText = list.length;
    }
    
    function openStockBubbleModal() {
      const m = $('modalStockBubble');
      if (m) {
        m.classList.add('show');
        m.style.display = 'flex';
        if (!window.liveStockXlaList || !window.liveStockXlaList.length) {
          fetchLiveStockXla();
        } else {
          renderBubbleStockList();
        }
      }
    }
    
    function renderBubbleStockList() {
      const wrap = $('bubbleStockListWrap');
      if (!wrap) return;
      const q = (($('bubbleSearchInput') || {}).value || '').toLowerCase().trim();
      const sourceList = (window.liveStockXlaList && window.liveStockXlaList.length) ? window.liveStockXlaList : (window.rawVirtualBenchmark || []);
      const list = sourceList.filter(b => {
        const c = String(b.kode || '').toUpperCase();
        if (!c.startsWith('XLA') || c.startsWith('XLAP')) return false;
        const n = String(b.nama || '').toLowerCase();
        const d = String(b.deskripsi || '').toLowerCase();
        return !q || c.toLowerCase().includes(q) || n.includes(q) || d.includes(q);
      });
    
      renderBubbleStockBadge();
      if (!list.length) {
        wrap.innerHTML = '<div class="empty" style="font-size:10px; padding:15px;"><i class="fas fa-box-open"></i> Tidak ada produk XLA ditemukan</div>';
        return;
      }
    
      wrap.innerHTML = list.map(item => {
        const stockNum = parseInt(item.stock || 0, 10);
        const isReady = stockNum >= 3 && String(item.status || '').toUpperCase() === 'READY';
        const stockPill = isReady 
          ? '<span style="color:#059669; font-weight:800; font-size:9px; background:#ecfdf5; border:1px solid #a7f3d0; padding:1px 5px; border-radius:4px;"><i class="fas fa-cubes"></i> ' + stockNum + '</span>'
          : '<span style="color:#dc2626; font-weight:800; font-size:9px; background:#fef2f2; border:1px solid #fecaca; padding:1px 5px; border-radius:4px;">KOSONG</span>';
        const quotaInfo = item.deskripsi || getXlaQuotaDesc(item);
        const safeQuota = quotaInfo.replace(/'/g, "\\'").replace(/"/g, '&quot;');
    
        return '<div style="background:#f8fafc; border:1.5px solid #dbe4f0; border-radius:8px; padding:7px 9px; font-size:9px; line-height:1.4;">' +
          '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2px;">' +
            '<b style="font-size:10px; color:#00174f; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:230px;">' + esc(item.nama || item.kode) + '</b>' +
            stockPill +
          '</div>' +
          '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:3px;">' +
            '<code style="font-size:9px; color:#002dbb; font-weight:800;">' + esc(item.kode) + '</code>' +
            '<span class="mono text-success" style="font-weight:800; font-size:10px;">' + fmtRp(item.harga || item.harga_modal || 0) + '</span>' +
          '</div>' +
          '<div style="background:#e0f2fe; color:#0369a1; font-size:8.5px; border-radius:6px; padding:4px 6px; margin-top:3px; font-weight:700; line-height:1.4; border:1px solid #bae6fd; display:flex; justify-content:space-between; align-items:center; gap:4px;">' +
            '<span style="overflow:hidden; text-overflow:ellipsis; flex:1;"><i class="fas fa-map-location-dot" style="margin-right:3px; color:#0284c7;"></i>' + esc(quotaInfo) + '</span>' +
            '<button type="button" class="btn-copy-inline" style="flex-shrink:0; padding:2px 5px; font-size:8.5px; background:#ffffff; border:1px solid #93c5fd; border-radius:4px; cursor:pointer; color:#002dbb;" onclick="copyText(\'' + safeQuota + '\', \'Deskripsi Kuota\')" title="Salin Deskripsi Kuota"><i class="fas fa-copy"></i> Salin</button>' +
          '</div>' +
        '</div>';
      }).join('');
    }
    
    // ==========================================================
    // ENGINE SUPER ADMIN MULTI-TENANT BOT TELEGRAM (TELEADMIN)
    // ==========================================================
    window.taAllBotsList = [];
    window.taCurrentTargetUid = '';
    window.taCurrentBotConfig = null;
    window.taMethodsData = [];
    window.taTiersData = [];
    window.taDownlinesList = [];
    window.taHistoryList = [];
    window.taRequestsList = [];
    window.taGlobalMarkup = 0;
    
    async function taApiCall(action, payload = {}) {
      const endpoint = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/telebot_admin.php';
      const bodyObj = Object.assign({ action, session_token: S.currentUser ? S.currentUser.session_token : '' }, payload);
      if (window.taCurrentTargetUid && !bodyObj.target_user_id) {
        bodyObj.target_user_id = window.taCurrentTargetUid;
      }
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Client-Secure': '1',
          'X-Session-Token': S.currentUser ? (S.currentUser.session_token || '') : ''
        },
        body: JSON.stringify(bodyObj)
      });
      return await res.json();
    }
    
    async function loadTeleadminAllBots(showToast = false) {
      if (!S.currentUser) return;
      if (showToast) toast('info', 'Memuat Data Bot', 'Mengambil daftar seluruh bot Telegram mitra...');
      try {
        const res = await taApiCall('admin_get_all_bots', { target_user_id: '' });
        if (res && res.status && Array.isArray(res.data)) {
          window.taAllBotsList = res.data;
          const sum = res.summary || {};
          if ($('taStatBotsConfigured')) $('taStatBotsConfigured').innerText = sum.total_bots_configured || 0;
          if ($('taStatBotsActive')) $('taStatBotsActive').innerText = sum.total_bots_active || 0;
          if ($('taStatTotalDownlines')) $('taStatTotalDownlines').innerText = sum.total_downlines_global || 0;
          if ($('taStatTotalSaldoDl')) $('taStatTotalSaldoDl').innerText = fmtRp(sum.total_downline_saldo_global || 0);
          if ($('taStatPendingTopups')) $('taStatPendingTopups').innerText = sum.total_pending_topups_global || 0;
          if ($('taStatTotalTrx')) $('taStatTotalTrx').innerText = sum.total_trx_global || 0;
    
          const bBadge = $('badgeTeleadmin');
          const pendTop = parseInt(sum.total_pending_topups_global || 0);
          if (bBadge) {
            bBadge.innerText = pendTop;
            bBadge.style.display = pendTop > 0 ? 'inline-block' : 'none';
          }
    
          const sel = $('taQuickSelectUser');
          if (sel) {
            const prev = sel.value;
            sel.innerHTML = '<option value="">-- Pilih Cepat Mitra --</option>' + window.taAllBotsList.map(b =>
              `<option value="${esc(b.user_id)}">${esc(b.username)} — ${esc(b.bot_title)} (${b.downlines_count} Downline)</option>`
            ).join('');
            if (prev) sel.value = prev;
          }
    
          renderTeleadminBotsTable();
          if (showToast) toast('success', 'Data Bot Dimuat', window.taAllBotsList.length + ' akun mitra berhasil dipindai');
        }
      } catch (e) {
        if (showToast) toast('error', 'Gagal Memuat Bot', e.message);
      }
    }
    
    function renderTeleadminBotsTable() {
      const tbody = $('taBotsTableBody');
      if (!tbody) return;
      const q = (($('taBotSearch') || {}).value || '').toLowerCase().trim();
      const f = (($('taBotFilter') || {}).value || '');
      const list = (window.taAllBotsList || []).filter(b => {
        if (f === 'has_token' && !b.has_token) return false;
        if (f === 'no_token' && b.has_token) return false;
        if (f === 'webhook_on' && !b.has_webhook) return false;
        if (f === 'unlocked' && !b.telebot_unlocked) return false;
        if (f === 'locked' && b.telebot_unlocked) return false;
        if (f === 'pending_topup' && (!b.pending_topups_count || b.pending_topups_count <= 0)) return false;
        if (q) {
          const hay = [b.username, b.user_id, b.nomorwa, b.bot_title, b.bot_name, b.bot_username].map(x => String(x || '').toLowerCase()).join(' ');
          if (!hay.includes(q)) return false;
        }
        return true;
      });
    
      if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty"><i class="fab fa-telegram"></i>Tidak ada data bot mitra yang cocok dengan filter</td></tr>';
        if ($('taBotsCountInfo')) $('taBotsCountInfo').innerText = '0 mitra ditampilkan';
        return;
      }
    
      tbody.innerHTML = list.map(b => {
        const isSel = (window.taCurrentTargetUid === b.user_id);
        const vipBadge = b.telebot_unlocked
          ? `<span class="badge badge-success" style="cursor:pointer;" onclick="quickToggleTaVip('${esc(b.user_id)}', false)" title="Klik untuk mengunci akses VIP"><i class="fas fa-check-circle"></i> VIP AKTIF</span>`
          : `<span class="badge badge-muted" style="cursor:pointer;" onclick="quickToggleTaVip('${esc(b.user_id)}', true)" title="Klik untuk membuka akses VIP gratis"><i class="fas fa-lock"></i> TERKUNCI</span>`;
    
        const botUserHtml = b.bot_username
          ? `<a href="https://t.me/${esc(b.bot_username.replace('@', ''))}" target="_blank" style="color:#002dbb; font-weight:800; text-decoration:underline;">${esc(b.bot_username)}</a>`
          : '<span class="text-sub">Belum ada token</span>';
    
        const whBadge = b.has_webhook
          ? '<span class="badge badge-success"><i class="fas fa-link"></i> WEBHOOK ON</span>'
          : (b.has_token ? '<span class="badge badge-pending"><i class="fas fa-link-slash"></i> WEBHOOK OFF</span>' : '<span class="badge badge-muted">BELUM SETUP</span>');
    
        const activeSwitch = b.has_token
          ? `<span class="badge ${b.is_active ? 'badge-cyan' : 'badge-fail'}" style="cursor:pointer; margin-left:4px;" onclick="quickToggleTaBotActive('${esc(b.user_id)}', ${!b.is_active})" title="Klik untuk ON/OFF Bot">${b.is_active ? 'BOT ON' : 'BOT OFF'}</span>`
          : '';
    
        const reqBadge = b.pending_topups_count > 0
          ? `<span class="badge badge-fail" style="margin-left:4px;"><i class="fas fa-bell"></i> ${b.pending_topups_count} Topup Pending</span>`
          : '';
    
        return `<tr style="${isSel ? 'background:#dbeafe !important;' : ''}">
          <td><b>${esc(b.username)}</b> <span class="badge badge-user">${esc(String(b.role || 'reseller').toUpperCase())}</span><br><small class="mono text-sub">WA: ${esc(b.nomorwa || '-')} • ID: ${esc(b.user_id)}</small></td>
          <td>${vipBadge}</td>
          <td><b>${esc(b.bot_title || '-')}</b><br><small>${botUserHtml} • Markup: <b class="text-success">+${fmtRp(b.markup || 0)}</b></small></td>
          <td>${whBadge}${activeSwitch}</td>
          <td><b>${b.downlines_count || 0} Member</b><br><small class="text-success font-bold">${fmtRp(b.downlines_saldo || 0)}</small></td>
          <td><b>${b.trx_count || 0} TRX</b>${reqBadge}</td>
          <td style="white-space:nowrap;">
            <button type="button" class="btn btn-primary btn-sm" onclick="selectTeleadminTargetUser('${esc(b.user_id)}')"><i class="fas fa-sliders"></i> Kelola &amp; Setup Bot</button>
          </td>
        </tr>`;
      }).join('');
    
      if ($('taBotsCountInfo')) $('taBotsCountInfo').innerText = `Menampilkan ${list.length} dari ${window.taAllBotsList.length} mitra`;
    }
    
    function openTeleadminForUser(userId) {
      switchTab('teleadmin');
      setTimeout(() => selectTeleadminTargetUser(userId), 100);
    }
    
    async function quickToggleTaVip(userId, unlockState) {
      const label = unlockState ? 'Buka Akses VIP Bot Telegram' : 'Kunci Akses VIP Bot Telegram';
      askConfirm(label, `Ubah status akses VIP Bot Telegram untuk mitra ID <b>${esc(userId)}</b>?`, async () => {
        try {
          const res = await taApiCall('admin_toggle_telebot_unlocked', { target_user_id: userId, telebot_unlocked: unlockState });
          toast(res.status ? 'success' : 'error', 'Akses VIP Bot', res.message);
          loadTeleadminAllBots(false);
          if (window.taCurrentTargetUid === userId) reloadCurrentTeleadminUser(false);
        } catch (e) {
          toast('error', 'Kesalahan', e.message);
        }
      });
    }
    
    async function quickToggleTaBotActive(userId, activeState) {
      try {
        const res = await taApiCall('admin_toggle_bot_active', { target_user_id: userId, is_active: activeState });
        toast(res.status ? 'success' : 'error', 'Status Bot', res.message);
        loadTeleadminAllBots(false);
        if (window.taCurrentTargetUid === userId) reloadCurrentTeleadminUser(false);
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    async function selectTeleadminTargetUser(userId) {
      window.taCurrentTargetUid = userId;
      const sel = $('taQuickSelectUser');
      if (sel) sel.value = userId;
      const card = $('taWorkspaceCard');
      if (card) {
        card.style.display = 'block';
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      renderTeleadminBotsTable();
      switchTaSub('config');
      await reloadCurrentTeleadminUser(true);
    }
    
    function closeTeleadminWorkspace() {
      window.taCurrentTargetUid = '';
      const card = $('taWorkspaceCard');
      if (card) card.style.display = 'none';
      renderTeleadminBotsTable();
    }
    
    function switchTaSub(subName) {
      ['config', 'downlines', 'requests', 'history', 'topup', 'broadcast'].forEach(s => {
        const sec = $('taSubSection_' + s);
        const btn = $('taBtnSub_' + s);
        if (sec) sec.style.display = (s === subName) ? 'block' : 'none';
        if (btn) btn.className = (s === subName) ? 'btn btn-sm' : 'btn btn-outline btn-sm';
      });
    }
    
    async function reloadCurrentTeleadminUser(showToast = false) {
      if (!window.taCurrentTargetUid) return;
      try {
        const [cfgRes, dlRes, histRes, reqRes] = await Promise.all([
          taApiCall('get_config', { target_user_id: window.taCurrentTargetUid }),
          taApiCall('list_downlines', { target_user_id: window.taCurrentTargetUid }),
          taApiCall('list_downline_trx', { target_user_id: window.taCurrentTargetUid }),
          taApiCall('list_downline_topups', { target_user_id: window.taCurrentTargetUid })
        ]);
    
        if (cfgRes && cfgRes.status && cfgRes.data) {
          const d = cfgRes.data;
          window.taCurrentBotConfig = d;
          window.taGlobalMarkup = parseInt(d.markup || 0, 10);
    
          if ($('taActiveTargetName')) $('taActiveTargetName').innerText = d.target_username || window.taCurrentTargetUid;
          if ($('taActiveBotUserBadge')) $('taActiveBotUserBadge').innerText = d.bot_username || 'Belum Ada Bot';
          if ($('taActiveVipBadge')) {
            $('taActiveVipBadge').innerText = d.telebot_unlocked ? 'VIP UNLOCKED' : 'TERKUNCI';
            $('taActiveVipBadge').className = d.telebot_unlocked ? 'badge badge-success' : 'badge badge-fail';
          }
          if ($('taActiveTargetMeta')) $('taActiveTargetMeta').innerText = `UID: ${d.target_user_id} • Nama Toko: ${d.bot_title || '-'} • Total Downline: ${d.total_downline || 0}`;
    
          if ($('taCfgTitle')) $('taCfgTitle').value = d.bot_title || '';
          if ($('taCfgToken')) $('taCfgToken').value = d.bot_token || '';
          if ($('taCfgMarkup')) $('taCfgMarkup').value = d.markup || 0;
          if ($('taCfgActive')) $('taCfgActive').checked = d.is_active !== false;
          if ($('taCfgBankInfo')) $('taCfgBankInfo').value = d.bank_info || '';
    
          const tp = d.topup_settings || {};
          if ($('taCfgUplineChatId')) $('taCfgUplineChatId').value = tp.upline_chat_id || '';
          if ($('taMinTopup')) $('taMinTopup').value = tp.min_topup || 10000;
    
          window.taMethodsData = Array.isArray(tp.methods) ? tp.methods : [];
          window.taTiersData = Array.isArray(tp.admin_fee_tiers) ? tp.admin_fee_tiers : [];
          renderTaMethodsBuilder();
          renderTaTiersBuilder();
    
          const live = d.live_telegram || {};
          if ($('taDiagVipStatus')) $('taDiagVipStatus').innerHTML = d.telebot_unlocked ? '<span class="badge badge-success">TERBUKA (AKTIF)</span>' : '<span class="badge badge-fail">TERKUNCI</span>';
          if ($('taDiagBotName')) $('taDiagBotName').innerText = live.bot_name || d.bot_name || '-';
          if ($('taDiagBotUsername')) $('taDiagBotUsername').innerText = live.bot_username || d.bot_username || '-';
          if ($('taDiagWebhookStatus')) $('taDiagWebhookStatus').innerHTML = live.has_webhook ? '<span class="badge badge-success"><i class="fas fa-check-circle"></i> TERHUBUNG</span>' : '<span class="badge badge-fail">BELUM TERHUBUNG</span>';
          if ($('taDiagWebhookUrl')) $('taDiagWebhookUrl').innerText = live.webhook_url || d.webhook_url || '-';
          if ($('taDiagPendingUpd')) $('taDiagPendingUpd').innerText = live.pending_upd || 0;
          if ($('taDiagLastError')) $('taDiagLastError').innerText = live.last_error || 'Tidak ada error';
        }
    
        if (dlRes && dlRes.status && Array.isArray(dlRes.data)) {
          window.taDownlinesList = dlRes.data;
          if ($('taSubCountDl')) $('taSubCountDl').innerText = window.taDownlinesList.length;
          renderTaDownlinesTable();
        }
    
        if (histRes && histRes.status && Array.isArray(histRes.data)) {
          window.taHistoryList = histRes.data;
          if ($('taSubCountTrx')) $('taSubCountTrx').innerText = window.taHistoryList.length;
          renderTaHistoryTable();
        }
    
        if (reqRes && reqRes.status && Array.isArray(reqRes.data)) {
          window.taRequestsList = reqRes.data;
          const pendCnt = window.taRequestsList.filter(x => String(x.status).toUpperCase() === 'PENDING').length;
          if ($('taSubCountReq')) $('taSubCountReq').innerText = pendCnt;
          renderTaRequestsTable();
        }
    
        if (showToast) toast('success', 'Data Mitra Dimuat', 'Konsol bot mitra siap dikelola');
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    async function saveTaBotConfig() {
      if (!window.taCurrentTargetUid) return;
      const token = ($('taCfgToken') ? $('taCfgToken').value : '').trim();
      const title = ($('taCfgTitle') ? $('taCfgTitle').value : '').trim();
      const markup = parseInt(($('taCfgMarkup') ? $('taCfgMarkup').value : 0) || 0, 10);
      const isActive = $('taCfgActive') ? $('taCfgActive').checked : true;
      const bankInfo = ($('taCfgBankInfo') ? $('taCfgBankInfo').value : '').trim();
    
      if (!token) return toast('warn', 'Token Kosong', 'Masukkan Bot Token dari @BotFather terlebih dahulu!');
    
      const topupSettings = {
        min_topup: parseInt(($('taMinTopup') ? $('taMinTopup').value : 10000) || 10000, 10),
        upline_chat_id: ($('taCfgUplineChatId') ? $('taCfgUplineChatId').value : '').trim(),
        upline_bot_token: token,
        methods: window.taMethodsData,
        admin_fee_tiers: window.taTiersData
      };
    
      const btn = $('btnTaSaveConfig');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyambungkan...'; }
      try {
        const res = await taApiCall('save_config', {
          target_user_id: window.taCurrentTargetUid,
          bot_token: token,
          bot_title: title,
          markup: markup,
          is_active: isActive,
          bank_info: bankInfo,
          topup_settings: topupSettings,
          unlock_bot: true
        });
        toast(res.status ? 'success' : 'error', res.status ? 'Bot Tersambung' : 'Gagal', res.message);
        if (res.status) {
          audit('ADMIN_SETUP_USER_BOT', `User: ${window.taCurrentTargetUid}, Toko: ${title}`);
          await reloadCurrentTeleadminUser(false);
          loadTeleadminAllBots(false);
        }
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-link"></i> Simpan &amp; Sambungkan Webhook'; }
      }
    }
    
    async function disconnectTaWebhook() {
      if (!window.taCurrentTargetUid) return;
      askConfirm('Putuskan Webhook', 'Yakin ingin memutuskan kaitan webhook bot milik mitra ini?', async () => {
        try {
          const res = await taApiCall('delete_webhook', { target_user_id: window.taCurrentTargetUid });
          toast(res.status ? 'success' : 'error', 'Webhook', res.message);
          reloadCurrentTeleadminUser(false);
          loadTeleadminAllBots(false);
        } catch (e) {
          toast('error', 'Kesalahan', e.message);
        }
      });
    }
    
    async function toggleTaUserVipUnlock(state) {
      if (!window.taCurrentTargetUid) return;
      await quickToggleTaVip(window.taCurrentTargetUid, state);
    }
    
    function renderTaMethodsBuilder() {
      const box = $('taMethodsList');
      if (!box) return;
      if (!window.taMethodsData.length) {
        box.innerHTML = '<div class="empty" style="padding:12px;">Belum ada metode pembayaran. Klik [+ Tambah Metode]</div>';
        return;
      }
      box.innerHTML = window.taMethodsData.map((m, idx) => {
        const isQris = (m.type === 'qris');
        return `<div style="background:#f8fafc; border:1.5px solid #cbd5e1; border-radius:10px; padding:10px;">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
            <b style="font-size:11px; color:#002dbb;">#${idx + 1} ${esc((m.type || 'bank').toUpperCase())} — ${esc(m.name || '')}</b>
            <div style="display:flex; gap:8px; align-items:center;">
              <label style="font-size:10px; margin:0;"><input type="checkbox" ${m.is_active !== false ? 'checked' : ''} onchange="window.taMethodsData[${idx}].is_active=this.checked"> Aktif</label>
              <button type="button" class="btn btn-danger btn-sm" onclick="window.taMethodsData.splice(${idx},1); renderTaMethodsBuilder();"><i class="fas fa-trash"></i></button>
            </div>
          </div>
          <div class="grid grid-3" style="gap:8px;">
            <div><label>Jenis</label><select onchange="window.taMethodsData[${idx}].type=this.value; renderTaMethodsBuilder();"><option value="qris" ${m.type==='qris'?'selected':''}>QRIS Statis</option><option value="bank" ${m.type==='bank'?'selected':''}>Bank</option><option value="ewallet" ${m.type==='ewallet'?'selected':''}>E-Wallet</option></select></div>
            <div><label>Nama Bank / Label</label><input type="text" value="${esc(m.name || '')}" oninput="window.taMethodsData[${idx}].name=this.value"></div>
            <div><label>Atas Nama</label><input type="text" value="${esc(m.account_name || '')}" oninput="window.taMethodsData[${idx}].account_name=this.value"></div>
          </div>
          <div style="margin-top:6px;"><label>${isQris ? 'Payload String QRIS Statis (EMVCo)' : 'Nomor Rekening / No. E-Wallet'}</label><input type="text" value="${esc(m.account_number || '')}" oninput="window.taMethodsData[${idx}].account_number=this.value" style="font-family:monospace;"></div>
        </div>`;
      }).join('');
    }
    
    function addTaMethodRow() {
      window.taMethodsData.push({ id: 'm_' + Date.now(), type: 'bank', name: 'Bank BCA', account_number: '', account_name: '', is_active: true });
      renderTaMethodsBuilder();
    }
    
    function renderTaTiersBuilder() {
      const tbody = $('taTiersBody');
      if (!tbody) return;
      if (!window.taTiersData.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="empty">Belum ada tier biaya admin</td></tr>';
        return;
      }
      tbody.innerHTML = window.taTiersData.map((t, idx) => `<tr>
        <td><b>#${idx + 1}</b></td>
        <td><input type="number" value="${parseInt(t.min || 0)}" oninput="window.taTiersData[${idx}].min=parseInt(this.value||0)"></td>
        <td><input type="number" value="${parseInt(t.max || 0)}" oninput="window.taTiersData[${idx}].max=parseInt(this.value||0)"></td>
        <td><input type="number" value="${parseInt(t.fee || 0)}" oninput="window.taTiersData[${idx}].fee=parseInt(this.value||0)"></td>
        <td><button type="button" class="btn btn-danger btn-sm" onclick="window.taTiersData.splice(${idx},1); renderTaTiersBuilder();"><i class="fas fa-trash"></i></button></td>
      </tr>`).join('');
    }
    
    function addTaTierRow() {
      window.taTiersData.push({ min: 0, max: 100000, fee: 1000 });
      renderTaTiersBuilder();
    }
    
    async function loadTaUserDownlines() {
      if (!window.taCurrentTargetUid) return;
      const res = await taApiCall('list_downlines', { target_user_id: window.taCurrentTargetUid });
      if (res && res.status && Array.isArray(res.data)) {
        window.taDownlinesList = res.data;
        if ($('taSubCountDl')) $('taSubCountDl').innerText = window.taDownlinesList.length;
        renderTaDownlinesTable();
      }
    }
    
    function renderTaDownlinesTable() {
      const tbody = $('taDlTableBody');
      if (!tbody) return;
      const q = (($('taDlSearch') || {}).value || '').toLowerCase().trim();
      const list = (window.taDownlinesList || []).filter(d => {
        if (!q) return true;
        return [d.tele_id, d.name, d.username].map(x => String(x || '').toLowerCase()).join(' ').includes(q);
      });
    
      if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty">Belum ada member downline pada bot ini</td></tr>';
        return;
      }
    
      tbody.innerHTML = list.map(d => {
        const isCustom = (d.custom_markup !== null && d.custom_markup !== undefined && d.custom_markup !== '');
        const mkBadge = isCustom
          ? `<span class="badge badge-purple">Pribadi: +${fmtRp(d.custom_markup)}</span>`
          : `<span class="badge badge-muted">Global (+${fmtRp(window.taGlobalMarkup)})</span>`;
        return `<tr>
          <td><code>${esc(d.tele_id)}</code>${copyBtn(d.tele_id, 'ID Tele')}</td>
          <td><b>${esc(d.name || 'Member')}</b></td>
          <td>${esc(d.username || '-')}</td>
          <td><b class="text-success">${fmtRp(d.saldo || 0)}</b></td>
          <td>${mkBadge} <button type="button" class="btn-copy-inline" onclick="openTaMarkupModal('${esc(d.tele_id)}', '${esc(d.name)}', ${isCustom ? parseInt(d.custom_markup, 10) : -1})"><i class="fas fa-pen"></i></button></td>
          <td>${d.is_blocked ? '<span class="badge badge-fail">DIBLOKIR</span>' : '<span class="badge badge-success">AKTIF</span>'}</td>
          <td style="white-space:nowrap;">
            <button type="button" class="btn btn-success btn-sm" onclick="openTaAdjustSaldoModal('${esc(d.tele_id)}', '${esc(d.name)}', ${parseInt(d.saldo || 0, 10)})"><i class="fas fa-wallet"></i> Atur Saldo</button>
            <button type="button" class="btn ${d.is_blocked ? 'btn-outline' : 'btn-danger'} btn-sm" onclick="toggleTaBlockDownline('${esc(d.tele_id)}', ${!d.is_blocked})"><i class="fas ${d.is_blocked ? 'fa-unlock' : 'fa-ban'}"></i></button>
          </td>
        </tr>`;
      }).join('');
    }
    
    function openTaAdjustSaldoModal(teleId, name, curSaldo) {
      $('taAdjTeleId').value = teleId;
      $('taAdjNameTxt').innerText = `${name} (${teleId})`;
      $('taAdjCurSaldoTxt').innerText = fmtRp(curSaldo);
      $('taAdjType').value = 'add';
      $('taAdjAmount').value = '';
      $('taAdjNote').value = 'Penyesuaian saldo oleh Super Admin';
      $('modalTaAdjustSaldo').classList.add('show');
    }
    
    async function submitTaAdjustSaldo() {
      const teleId = $('taAdjTeleId').value;
      const type = $('taAdjType').value;
      const amount = parseInt($('taAdjAmount').value || 0, 10);
      const note = $('taAdjNote').value.trim();
      if (amount < 0) return toast('warn', 'Nominal Tidak Valid', 'Masukkan nominal yang benar');
      try {
        const res = await taApiCall('adjust_downline_saldo', { tele_id: teleId, type, amount, note });
        toast(res.status ? 'success' : 'error', 'Saldo Downline', res.message);
        if (res.status) {
          closeModal('modalTaAdjustSaldo');
          reloadCurrentTeleadminUser(false);
          loadTeleadminAllBots(false);
        }
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    function openTaMarkupModal(teleId, name, curMarkup) {
      $('taMkTeleId').value = teleId;
      $('taMkNameTxt').innerText = `${name} (${teleId})`;
      $('taMkGlobalTxt').innerText = '+' + fmtRp(window.taGlobalMarkup);
      const isGlobal = (curMarkup === -1 || curMarkup === null || curMarkup === undefined);
      $('taMkUseGlobal').checked = isGlobal;
      $('taMkCustomWrap').style.display = isGlobal ? 'none' : 'block';
      $('taMkCustomVal').value = isGlobal ? '' : curMarkup;
      $('modalTaMarkup').classList.add('show');
    }
    
    async function submitTaDownlineMarkup() {
      const teleId = $('taMkTeleId').value;
      const isGlobal = $('taMkUseGlobal').checked;
      const customVal = isGlobal ? -1 : parseInt($('taMkCustomVal').value || 0, 10);
      try {
        const res = await taApiCall('set_downline_markup', { tele_id: teleId, is_global: isGlobal, custom_markup: customVal });
        toast(res.status ? 'success' : 'error', 'Markup Downline', res.message);
        if (res.status) {
          closeModal('modalTaMarkup');
          loadTaUserDownlines();
        }
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    async function toggleTaBlockDownline(teleId, isBlocked) {
      try {
        const res = await taApiCall('toggle_block_downline', { tele_id: teleId, is_blocked: isBlocked });
        toast(res.status ? 'success' : 'error', 'Status Downline', res.message);
        loadTaUserDownlines();
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    async function loadTaUserHistoryAndTopups() {
      if (!window.taCurrentTargetUid) return;
      const [histRes, reqRes] = await Promise.all([
        taApiCall('list_downline_trx', { target_user_id: window.taCurrentTargetUid }),
        taApiCall('list_downline_topups', { target_user_id: window.taCurrentTargetUid })
      ]);
      if (histRes && histRes.status && Array.isArray(histRes.data)) {
        window.taHistoryList = histRes.data;
        if ($('taSubCountTrx')) $('taSubCountTrx').innerText = window.taHistoryList.length;
        renderTaHistoryTable();
      }
      if (reqRes && reqRes.status && Array.isArray(reqRes.data)) {
        window.taRequestsList = reqRes.data;
        const pendCnt = window.taRequestsList.filter(x => String(x.status).toUpperCase() === 'PENDING').length;
        if ($('taSubCountReq')) $('taSubCountReq').innerText = pendCnt;
        renderTaRequestsTable();
      }
    }
    
    function renderTaRequestsTable() {
      const tbody = $('taReqTableBody');
      if (!tbody) return;
      const list = window.taRequestsList || [];
      if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty">Belum ada permohonan topup downline</td></tr>';
        return;
      }
      tbody.innerHTML = list.map(t => {
        const st = String(t.status || 'PENDING').toUpperCase();
        const badge = st === 'BERHASIL' ? 'badge-success' : (st === 'PENDING' ? 'badge-pending' : 'badge-fail');
        return `<tr>
          <td><small>${esc(t.created_at || '-')}</small></td>
          <td><code>${esc(t.id)}</code></td>
          <td><b>${esc(t.downline_name || t.username || 'Member')}</b><br><small class="mono text-sub">${esc(t.tele_id || '-')}</small></td>
          <td><span class="badge badge-user">${esc(t.method || 'TRANSFER')}</span></td>
          <td><b class="text-success">${fmtRp(t.unique_amount || t.amount || 0)}</b></td>
          <td><span class="badge ${badge}">${st}</span></td>
          <td>${st === 'PENDING' ? `
            <button type="button" class="btn btn-success btn-sm" onclick="actionTaDownlineTopup('${esc(t.id)}', 'accept')"><i class="fas fa-check"></i> Terima</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="actionTaDownlineTopup('${esc(t.id)}', 'reject')"><i class="fas fa-xmark"></i> Tolak</button>
          ` : '<small class="text-sub">Selesai</small>'}</td>
        </tr>`;
      }).join('');
    }
    
    async function actionTaDownlineTopup(topupId, act) {
      const label = act === 'accept' ? 'Terima Topup Downline' : 'Tolak Topup Downline';
      askConfirm(label, `Proses tiket topup <b>${esc(topupId)}</b>?`, async () => {
        try {
          const res = await taApiCall('action_downline_topup', { topup_id: topupId, act });
          toast(res.status ? 'success' : 'error', 'Topup Downline', res.message);
          reloadCurrentTeleadminUser(false);
          loadTeleadminAllBots(false);
        } catch (e) {
          toast('error', 'Kesalahan', e.message);
        }
      });
    }
    
    function renderTaHistoryTable() {
      const tbody = $('taHistTableBody');
      if (!tbody) return;
      const q = (($('taHistSearch') || {}).value || '').toLowerCase().trim();
      const stF = (($('taHistStatus') || {}).value || '').toUpperCase();
      const list = (window.taHistoryList || []).filter(t => {
        const st = String(t.status || 'PENDING').toUpperCase();
        if (stF && st !== stF) return false;
        if (q) {
          const hay = [t.ref_id, t.tele_id, t.downline, t.kode_produk, t.nama_produk, t.target, t.sn, t.message].map(x => String(x || '').toLowerCase()).join(' ');
          if (!hay.includes(q)) return false;
        }
        return true;
      });
    
      if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="9" class="empty">Tidak ada riwayat transaksi downline yang cocok</td></tr>';
        return;
      }
    
      tbody.innerHTML = list.map(t => {
        const st = String(t.status || 'PENDING').toUpperCase();
        const badge = st === 'BERHASIL' ? 'badge-success' : (st === 'GAGAL' ? 'badge-fail' : 'badge-pending');
        return `<tr>
          <td><small>${esc(t.created_at || '-')}</small></td>
          <td><code>${esc(t.ref_id)}</code>${copyBtn(t.ref_id, 'RefID')}</td>
          <td><b>${esc(t.downline || '-')}</b><br><small class="mono text-sub">${esc(t.tele_id || '-')}</small></td>
          <td><b>${esc(t.kode_produk || '-')}</b> — ${esc(t.nama_produk || '')}<br><small class="mono text-blue">${esc(t.target || '-')}</small>${copyBtn(t.target, 'Tujuan')}</td>
          <td><b>${fmtRp(t.harga || 0)}</b></td>
          <td><small>Modal: ${fmtRp(t.modal_h2h || 0)}</small><br><b class="text-success">Laba: +${fmtRp(t.laba_upline || 0)}</b></td>
          <td><span class="badge ${badge}">${st}</span></td>
          <td><small class="mono">${esc(t.sn || t.message || '-')}</small></td>
          <td style="white-space:nowrap;">
            <button type="button" class="btn btn-purple btn-sm" onclick="syncTaSingleTrx('${esc(t.ref_id)}')" title="Cek &amp; Sync ke Pusat"><i class="fas fa-rotate"></i></button>
            <button type="button" class="btn btn-warning btn-sm" onclick="openTaTrxStatusModal('${esc(t.ref_id)}')" title="Override Status &amp; SN"><i class="fas fa-pen"></i></button>
            <button type="button" class="btn btn-success btn-sm" onclick="resendTaTrxReceipt('${esc(t.ref_id)}', '${esc(t.tele_id || '')}')" title="Kirim Ulang Struk ke Telegram Downline"><i class="fab fa-telegram-plane"></i> Struk</button>
          </td>
        </tr>`;
      }).join('');
    }
    
    async function syncTaSingleTrx(refId) {
      toast('info', 'Sinkronisasi Pusat', 'Mengecek status ' + refId + ' ke server pusat...');
      try {
        const res = await taApiCall('sync_downline_trx_status', { ref_id: refId });
        toast(res.status ? 'success' : 'error', 'Sync Selesai', res.message);
        loadTaUserHistoryAndTopups();
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    async function massSyncTaPendingTrx() {
      const btn = $('btnTaMassSync');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Syncing...'; }
      try {
        const res = await taApiCall('bulk_sync_downline_trx', {});
        toast(res.status ? 'success' : 'error', 'Mass Sync', res.message);
        loadTaUserHistoryAndTopups();
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-arrows-rotate"></i> Mass Sync Pending'; }
      }
    }
    
    function openTaTrxStatusModal(refId) {
      const t = (window.taHistoryList || []).find(x => String(x.ref_id) === String(refId));
      if (!t) return;
      $('taStRefId').value = t.ref_id;
      $('taStRefTxt').innerText = t.ref_id;
      $('taStItemTxt').innerText = `${t.nama_produk || t.kode_produk} → ${t.target} (${fmtRp(t.harga || 0)})`;
      $('taStNewStatus').value = String(t.status || 'BERHASIL').toUpperCase();
      $('taStNewSn').value = (t.sn && t.sn !== '-') ? t.sn : '';
      $('taStNewNote').value = '';
      $('modalTaTrxStatus').classList.add('show');
    }
    
    async function submitTaTrxStatus() {
      const refId = $('taStRefId').value;
      const newStatus = $('taStNewStatus').value;
      const newSn = $('taStNewSn').value.trim();
      const note = $('taStNewNote').value.trim();
      try {
        const res = await taApiCall('update_downline_trx_status', { ref_id: refId, new_status: newStatus, new_sn: newSn, note });
        toast(res.status ? 'success' : 'error', 'Status Diperbarui', res.message);
        if (res.status) {
          closeModal('modalTaTrxStatus');
          reloadCurrentTeleadminUser(false);
          loadTeleadminAllBots(false);
        }
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    async function resendTaTrxReceipt(refId, teleId) {
      toast('info', 'Mengirim Struk', 'Mengirim ulang struk ke Telegram downline...');
      try {
        const res = await taApiCall('resend_receipt', { ref_id: refId, tele_id: teleId });
        toast(res.status ? 'success' : 'error', 'Struk Telegram', res.message);
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      }
    }
    
    async function sendTaBroadcast() {
      const msg = ($('taBroadcastMsg') ? $('taBroadcastMsg').value : '').trim();
      if (!msg) return toast('warn', 'Pesan Kosong', 'Ketik isi pesan siaran terlebih dahulu!');
      const btn = $('btnTaSendBroadcast');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...'; }
      try {
        const res = await taApiCall('broadcast', { message: msg });
        toast(res.status ? 'success' : 'error', 'Broadcast Selesai', res.message);
        if (res.status && $('taBroadcastMsg')) $('taBroadcastMsg').value = '';
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Siaran Sekarang'; }
      }
    }
    
    // ================== ENGINE LIVECHAT ADMIN ==================
    window.lcAdminThreads = [];
    window.lcAdminActiveUid = '';
    window.lcAdminActiveName = '';
    async function lcAdminApi(action, payload = {}) {
      const ep = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'livechat/livechat.php';
      const res = await fetch(ep, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Session-Token': S.currentUser ? S.currentUser.session_token : '' },
        body: JSON.stringify(Object.assign({ action, session_token: S.currentUser ? S.currentUser.session_token : '' }, payload))
      });
      return await res.json();
    }
    function populateAdminLcNewUserSelect() {
      const sel = $('lcNewUserSelect');
      if (!sel) return;
      const prev = sel.value;
      const members = (S.users || []).filter(u => u.role !== 'admin').sort((a, b) => String(a.username).localeCompare(String(b.username)));
      sel.innerHTML = '<option value="">-- Mulai Chat Baru ke User --</option>' + members.map(u => '<option value="' + esc(u.id) + '">' + esc(u.username) + ' (ID: ' + esc(u.id) + ')</option>').join('');
      if (prev) sel.value = prev;
    }
    async function loadAdminLivechatList(showToast = false) {
      if (!S.currentUser) return;
      try {
        const j = await lcAdminApi('admin_list');
        if (j && j.status && Array.isArray(j.data)) {
          window.lcAdminThreads = j.data;
          const b = $('badgeLivechat');
          const u = parseInt(j.total_unread || 0, 10);
          if (b) { b.textContent = u; b.style.display = u > 0 ? 'inline-block' : 'none'; }
          populateAdminLcNewUserSelect();
          renderAdminLivechatList();
          if (showToast) toast('success', 'Livechat Dimuat', j.data.length + ' percakapan ditemukan');
        }
      } catch (e) { if (showToast) toast('error', 'Livechat Error', e.message); }
    }
    function renderAdminLivechatList() {
      const box = $('lcThreadList');
      if (!box) return;
      const q = (($('lcThreadSearch') || {}).value || '').toLowerCase().trim();
      const list = (window.lcAdminThreads || []).filter(t => !q || (t.username + ' ' + t.user_id + ' ' + t.last_text).toLowerCase().includes(q));
      if (!list.length) { box.innerHTML = '<div class="empty" style="padding:20px;"><i class="fas fa-comments"></i>Belum ada percakapan livechat</div>'; return; }
      box.innerHTML = list.map(t => {
        const act = (String(window.lcAdminActiveUid) === String(t.user_id));
        return '<div onclick="openAdminLivechatThread(\'' + esc(t.user_id) + '\', true)" style="cursor:pointer; padding:10px; border-radius:10px; border:1.5px solid ' + (act ? '#002dbb' : '#dbe4f0') + '; background:' + (act ? '#dbeafe' : '#ffffff') + ';">' +
          '<div style="display:flex; justify-content:space-between; align-items:center; gap:6px;"><b style="font-size:11.5px; color:#00174f;">' + esc(t.username) + '</b>' + (t.unread_admin > 0 ? '<span class="badge badge-fail">' + t.unread_admin + ' baru</span>' : '<small class="text-sub" style="font-size:9px;">' + esc(String(t.updated_at_str || '').slice(5, 16)) + '</small>') + '</div>' +
          '<div style="font-size:10px; color:#5a6e8c; margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + (t.last_sender === 'admin' ? '<b>Anda:</b> ' : '') + esc(t.last_text || '(kosong)') + '</div>' +
        '</div>';
      }).join('');
    }
    function startAdminNewLivechat() {
      const sel = $('lcNewUserSelect');
      const uid = sel ? sel.value : '';
      if (!uid) return toast('warn', 'Pilih User', 'Pilih user tujuan dari dropdown terlebih dahulu');
      openAdminLivechatThread(uid, true);
    }
    async function openAdminLivechatThread(uid, focusInput = false) {
      window.lcAdminActiveUid = String(uid);
      const uObj = (S.users || []).find(x => String(x.id) === String(uid));
      window.lcAdminActiveName = uObj ? uObj.username : ('User #' + uid);
      if ($('lcActiveUserTitle')) $('lcActiveUserTitle').textContent = window.lcAdminActiveName;
      if ($('lcActiveUserSub')) $('lcActiveUserSub').textContent = 'ID User: ' + uid + (uObj && uObj.nomorwa ? ' · WA: ' + uObj.nomorwa : '');
      if ($('btnLcDeleteThread')) $('btnLcDeleteThread').style.display = 'inline-flex';
      if ($('lcAdminReplyInput')) $('lcAdminReplyInput').disabled = false;
      if ($('btnLcAdminSend')) $('btnLcAdminSend').disabled = false;
      renderAdminLivechatList();
      try {
        const j = await lcAdminApi('admin_get', { target_user_id: uid });
        if (j && j.status && j.data) {
          if (j.data.username) { window.lcAdminActiveName = j.data.username; if ($('lcActiveUserTitle')) $('lcActiveUserTitle').textContent = j.data.username; }
          renderAdminLivechatMessages(j.data.messages || []);
          loadAdminLivechatList(false);
          if (focusInput && $('lcAdminReplyInput')) $('lcAdminReplyInput').focus();
        }
      } catch (e) { toast('error', 'Gagal Membuka Chat', e.message); }
    }
    function renderAdminLivechatMessages(msgs) {
      const box = $('lcAdminMsgBox');
      if (!box) return;
      if (!msgs || !msgs.length) { box.innerHTML = '<div class="empty" style="margin:auto;"><i class="fas fa-paper-plane"></i>Belum ada pesan. Kirim pesan pertama ke user ini.</div>'; return; }
      box.innerHTML = msgs.map(m => {
        const isAdm = (m.sender === 'admin');
        return '<div style="display:flex; justify-content:' + (isAdm ? 'flex-end' : 'flex-start') + ';"><div style="max-width:78%; padding:8px 12px; border-radius:12px; font-size:11px; ' + (isAdm ? 'background:#002dbb; color:#ffffff; border-bottom-right-radius:3px;' : 'background:#ffffff; color:#00174f; border:1px solid #bfdbfe; border-bottom-left-radius:3px;') + '"><div style="font-size:9px; font-weight:800; opacity:0.8; margin-bottom:2px;">' + esc(isAdm ? (m.sender_name || 'Admin') : (m.sender_name || window.lcAdminActiveName)) + '</div><div style="white-space:pre-wrap; word-break:break-word; line-height:1.45;">' + esc(m.text) + '</div><div style="font-size:8.5px; opacity:0.7; text-align:right; margin-top:3px;">' + esc(String(m.time || '').slice(5, 16)) + '</div></div></div>';
      }).join('');
      box.scrollTop = box.scrollHeight;
    }
    async function sendAdminLivechatMsg() {
      if (!window.lcAdminActiveUid) return;
      const inp = $('lcAdminReplyInput');
      const btn = $('btnLcAdminSend');
      const txt = (inp ? inp.value : '').trim();
      if (!txt) return;
      inp.value = '';
      if (btn) btn.disabled = true;
      try {
        const j = await lcAdminApi('admin_send', { target_user_id: window.lcAdminActiveUid, target_username: window.lcAdminActiveName, text: txt });
        if (j && j.status && j.data) {
          renderAdminLivechatMessages(j.data.messages || []);
          loadAdminLivechatList(false);
        } else toast('error', 'Gagal Mengirim', (j && j.message) || 'Error');
      } catch (e) { toast('error', 'Gagal Mengirim', e.message); }
      finally { if (btn) btn.disabled = false; if (inp) inp.focus(); }
    }
    function deleteAdminLivechat() {
      if (!window.lcAdminActiveUid) return;
      const uid = window.lcAdminActiveUid;
      const nm = window.lcAdminActiveName || uid;
      askConfirm('Hapus Livechat', 'Hapus permanen seluruh riwayat livechat dengan <b>' + esc(nm) + '</b>?', async () => {
        try {
          const j = await lcAdminApi('admin_delete', { target_user_id: uid });
          toast(j && j.status ? 'success' : 'error', 'Livechat', (j && j.message) || 'Selesai');
          if (j && j.status) {
            window.lcAdminActiveUid = '';
            window.lcAdminActiveName = '';
            if ($('lcActiveUserTitle')) $('lcActiveUserTitle').textContent = 'Pilih Percakapan';
            if ($('lcActiveUserSub')) $('lcActiveUserSub').textContent = 'Klik salah satu user di kiri atau buat chat baru';
            if ($('btnLcDeleteThread')) $('btnLcDeleteThread').style.display = 'none';
            if ($('lcAdminReplyInput')) { $('lcAdminReplyInput').value = ''; $('lcAdminReplyInput').disabled = true; }
            if ($('btnLcAdminSend')) $('btnLcAdminSend').disabled = true;
            if ($('lcAdminMsgBox')) $('lcAdminMsgBox').innerHTML = '<div class="empty" style="margin:auto;"><i class="fas fa-comments"></i>Belum ada percakapan yang dibuka</div>';
            loadAdminLivechatList(false);
          }
        } catch (e) { toast('error', 'Gagal Menghapus', e.message); }
      }, 'Hapus Permanen');
    }
    
    // ==========================================================
    // SISTEM MANAJEMEN DOWNLINE, DEDICATED & TRANSFER SALDO API 1 (KHFY)
    // ==========================================================
    window.khfyDownlineList = [];
    window.khfyDedicatedList = [];
    window.khfyActiveSessions = {};
    
    async function khfyApi1Call(action, payload = {}) {
      const ep = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/manajemen_api1.php';
      const body = Object.assign({
        action,
        session_token: S.currentUser ? S.currentUser.session_token : '',
        admin_username: S.currentUser ? S.currentUser.username : 'admin'
      }, payload);
      const res = await fetch(ep, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Session-Token': S.currentUser ? (S.currentUser.session_token || '') : ''
        },
        body: JSON.stringify(body)
      });
      return await res.json();
    }
    
    async function loadKhfyDownlines(showToast = false) {
      if (!S.currentUser) return;
      const tbody = $('khfyDlTableBody');
      if (showToast) toast('info', 'Memuat Jaringan API 1', 'Mengambil data downline pusat & daftar dedicated...');
      try {
        const res = await khfyApi1Call('downline');
        if (res && res.status && res.data) {
          const d = res.data;
          window.khfyDownlineList = Array.isArray(d.downlines) ? d.downlines : [];
          window.khfyDedicatedList = Array.isArray(d.dedicated) ? d.dedicated : [];
          if ($('khfyDlUplineKode')) $('khfyDlUplineKode').innerText = d.upline_kode || '-';
          if ($('khfyDlUplineSaldo')) $('khfyDlUplineSaldo').innerText = d.upline_saldo_fmt || fmtRp(d.upline_saldo || 0);
          if ($('khfyDlTotalCount')) $('khfyDlTotalCount').innerText = window.khfyDownlineList.length + ' DL / ' + window.khfyDedicatedList.length + ' DED';
          if ($('khfyDlTotalSaldo')) $('khfyDlTotalSaldo').innerText = fmtRp(d.total_saldo_downline || 0);
          renderKhfyDownlineTable();
          loadKhfyTransferLogs();
          if (showToast) toast('success', 'Data Dimuat', window.khfyDownlineList.length + ' downline & ' + window.khfyDedicatedList.length + ' akun dedicated');
        } else {
          if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="empty"><i class="fas fa-triangle-exclamation text-danger"></i> ' + esc((res && res.message) || 'Gagal memuat data API 1') + '</td></tr>';
          if (showToast) toast('error', 'Gagal Memuat Data', (res && res.message) || 'Respon tidak valid');
        }
      } catch (e) {
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="empty">Kesalahan jaringan: ' + esc(e.message) + '</td></tr>';
        if (showToast) toast('error', 'Koneksi Error', e.message);
      }
    }
    
    function getCombinedApi1Accounts() {
      const downlines = (window.khfyDownlineList || []).map(d => ({
        _type: 'DOWNLINE',
        kode: String(d.kode || '').toUpperCase(),
        nama: String(d.nama || '-'),
        saldo: parseInt(d.saldo || 0, 10),
        markup: parseInt(d.markup || 0, 10),
        pin: String(d.pin || ''),
        password: String(d.password_ip || ''),
        upline: String(d.kode_upline || '-'),
        api_key: (window.khfyActiveSessions[String(d.kode || '').toUpperCase()] || {}).api_key || ''
      }));
    
      const dlCodes = new Set(downlines.map(x => x.kode));
      const dedicated = (window.khfyDedicatedList || []).map(d => {
        const k = String(d.kode || '').toUpperCase();
        const sess = window.khfyActiveSessions[k] || {};
        return {
          _type: 'DEDICATED',
          kode: k,
          nama: sess.nama || String(d.nama || k),
          saldo: sess.saldo !== undefined ? parseInt(sess.saldo, 10) : parseInt(d.saldo || 0, 10),
          markup: 0,
          pin: sess.pin || String(d.pin || ''),
          password: sess.password || String(d.password || ''),
          upline: 'EKSTERNAL / DEDICATED',
          api_key: sess.api_key || String(d.api_key || ''),
          is_dup_downline: dlCodes.has(k)
        };
      });
    
      return [...dedicated, ...downlines];
    }
    
    function renderKhfyDownlineTable() {
      const tbody = $('khfyDlTableBody');
      if (!tbody) return;
      const typeFilter = (($('khfyDlTypeFilter') || {}).value || 'ALL');
      const q = (($('khfyDlSearchInput') || {}).value || '').toLowerCase().trim();
      const sortBy = (($('khfyDlSortSelect') || {}).value || 'kode_desc');
    
      let list = getCombinedApi1Accounts().filter(item => {
        if (typeFilter !== 'ALL' && item._type !== typeFilter) return false;
        if (!q) return true;
        const hay = [item.kode, item.nama, item.pin, item.password, item.api_key, item.upline, item._type].map(x => String(x || '').toLowerCase()).join(' ');
        return hay.includes(q);
      });
    
      list.sort((a, b) => {
        if (sortBy === 'kode_asc') return String(a.kode || '').localeCompare(String(b.kode || ''));
        if (sortBy === 'saldo_desc') return (b.saldo - a.saldo);
        if (sortBy === 'markup_desc') return (b.markup - a.markup);
        if (sortBy === 'nama_asc') return String(a.nama || '').localeCompare(String(b.nama || ''));
        return String(b.kode || '').localeCompare(String(a.kode || ''));
      });
    
      if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty"><i class="fas fa-users-slash"></i> Tidak ada akun downline atau dedicated yang cocok</td></tr>';
        if ($('khfyDlCountInfo')) $('khfyDlCountInfo').innerText = '0 akun ditampilkan';
        return;
      }
    
      tbody.innerHTML = list.map(d => {
        const isDedicated = (d._type === 'DEDICATED');
        const sess = window.khfyActiveSessions[d.kode] || null;
        const isUnlocked = !isDedicated || !!(sess && sess.unlocked);
    
        const typeBadge = isDedicated
          ? '<span class="badge badge-cyan" style="font-size:8.5px; margin-top:3px;"><i class="fas fa-server"></i> DEDICATED</span>'
          : '<span class="badge badge-user" style="font-size:8.5px; margin-top:3px;"><i class="fas fa-sitemap"></i> DOWNLINE</span>';
    
        const apiKeyVal = (sess && sess.api_key) ? sess.api_key : (d.api_key || '');
        const apiKeyHtml = apiKeyVal
          ? '<div style="margin-top:3px;"><small class="mono" style="color:#059669;">Key: <b>' + esc(apiKeyVal) + '</b></small>' + copyBtn(apiKeyVal, 'API Key KHFY') + '</div>'
          : '<div style="margin-top:3px;"><small class="text-sub" style="font-size:9.5px;">Key: <i>klik Get Token</i></small></div>';
    
        const linkedUsers = (S.users || []).filter(u => {
          const priv = u.api1_private || {};
          const uKode = String(priv.kodereseller || u.api1_kodereseller || '').trim().toUpperCase();
          return uKode !== '' && uKode === d.kode;
        });
        const linkedOwnerHtml = linkedUsers.length
          ? '<div style="margin-top:4px; display:flex; flex-direction:column; gap:2px;">' + linkedUsers.map(lu => {
              const isPrivOn = !!(lu.api1_private_mode || (lu.api1_private && lu.api1_private.enabled));
              return '<span onclick="openEditUserModal(\'' + esc(lu.id) + '\')" style="cursor:pointer; display:inline-flex; align-items:center; gap:4px; font-size:9px; font-weight:800; padding:2px 6px; border-radius:6px; ' + (isPrivOn ? 'background:#ecfdf5; color:#047857; border:1px solid #6ee7b7;' : 'background:#fffbeb; color:#b45309; border:1px solid #fcd34d;') + '" title="Klik untuk buka pengaturan user ' + esc(lu.username) + '"><i class="fas fa-link"></i> ' + esc(lu.username) + ' (' + (isPrivOn ? 'ON' : 'OFF') + ')</span>';
            }).join('') + '</div>'
          : '<div style="margin-top:4px;"><span style="font-size:9px; color:#64748b;"><i class="fas fa-circle-dot" style="font-size:7px;"></i> Belum tertaut</span></div>';
    
        const tokenStatusHtml = (sess && sess.token)
          ? '<span class="badge badge-success" style="font-size:8.5px;"><i class="fas fa-circle-check"></i> Token Aktif (' + esc(sess.refreshed_at || '') + ')</span>'
          : (isDedicated ? '<span class="badge badge-pending" style="font-size:8.5px;"><i class="fas fa-lock"></i> Terkunci (Klik Refresh)</span>' : '<small class="mono text-sub">' + esc(d.upline) + '</small>');
    
        let actionBtns = '';
        if (isDedicated && !isUnlocked) {
          actionBtns = '<button type="button" class="btn btn-warning btn-sm" id="btnRefAcc_' + esc(d.kode) + '" onclick="refreshSingleKhfyAccount(\'' + esc(d.kode) + '\', \'' + esc(d.pin) + '\', \'' + esc(d.password) + '\')"><i class="fas fa-rotate"></i> Refresh / Get Token</button> ' +
                       '<button type="button" class="btn btn-danger btn-sm" onclick="deleteKhfyDedicatedAccount(\'' + esc(d.kode) + '\')" title="Hapus dari daftar Dedicated"><i class="fas fa-trash"></i></button>';
        } else {
          actionBtns = '<button type="button" class="btn btn-warning btn-sm" id="btnRefAcc_' + esc(d.kode) + '" onclick="refreshSingleKhfyAccount(\'' + esc(d.kode) + '\', \'' + esc(d.pin) + '\', \'' + esc(d.password) + '\')" title="Login ke akun ini untuk Get Token &amp; API Key"><i class="fas fa-key"></i> Get Token</button> ' +
                       '<button type="button" class="btn btn-primary btn-sm" onclick="openKhfyTransferModal(\'' + esc(d.kode) + '\', \'' + esc(d.nama) + '\', ' + d.saldo + ')" title="Transfer Saldo"><i class="fas fa-paper-plane"></i> Transfer</button> ' +
                       (!isDedicated ? '<button type="button" class="btn btn-purple btn-sm" onclick="openKhfyMarkupModal(\'' + esc(d.kode) + '\', \'' + esc(d.nama) + '\', ' + d.markup + ')" title="Ubah Markup"><i class="fas fa-tags"></i> Markup</button> ' : '') +
                       '<button type="button" class="btn btn-outline btn-sm" onclick="openKhfySecurityModal(\'' + esc(d.kode) + '\', \'' + esc(d.nama) + '\', \'' + esc(d.pin) + '\', \'' + esc(d.password) + '\')" title="Ubah PIN atau Password"><i class="fas fa-user-shield text-warn"></i> PIN/Pass</button> ' +
                       '<button type="button" class="btn btn-success btn-sm" onclick="openKhfyLinkUserModal(\'' + esc(d.kode) + '\', \'' + esc(d.nama) + '\', \'' + esc(d.pin) + '\', \'' + esc(d.password) + '\')" title="Ambil API Key &amp; Tautkan ke User Web"><i class="fas fa-link"></i> Tautkan</button>' +
                       (isDedicated ? ' <button type="button" class="btn btn-danger btn-sm" onclick="deleteKhfyDedicatedAccount(\'' + esc(d.kode) + '\')" title="Hapus dari daftar Dedicated"><i class="fas fa-trash"></i></button>' : '');
        }
    
        return '<tr style="' + (isDedicated ? 'background:#f0f9ff;' : '') + '">' +
          '<td><code style="color:#002dbb; font-weight:800; font-size:11px;">' + esc(d.kode) + '</code>' + copyBtn(d.kode, 'Kode Reseller') + '<br>' + typeBadge + linkedOwnerHtml + '</td>' +
          '<td><b>' + esc(d.nama) + '</b></td>' +
          '<td><b class="mono ' + (d.saldo > 0 ? 'text-success' : 'text-sub') + '">' + fmtRp(d.saldo) + '</b></td>' +
          '<td>' + (isDedicated ? '<span class="badge badge-cyan">Dedicated</span>' : '<span class="badge badge-purple">+' + fmtRp(d.markup) + '</span>') + '</td>' +
          '<td><small class="mono">PIN: <b>' + esc(d.pin || '-') + '</b></small>' + copyBtn(d.pin, 'PIN') + ' &bull; <small class="mono">Pass: <b>' + esc(d.password || '-') + '</b></small>' + copyBtn(d.password, 'Password') + apiKeyHtml + '</td>' +
          '<td>' + tokenStatusHtml + '</td>' +
          '<td style="white-space:nowrap;">' + actionBtns + '</td>' +
        '</tr>';
      }).join('');
    
      if ($('khfyDlCountInfo')) $('khfyDlCountInfo').innerText = 'Menampilkan ' + list.length + ' akun (' + window.khfyDownlineList.length + ' downline, ' + window.khfyDedicatedList.length + ' dedicated)';
    }
    
    async function refreshSingleKhfyAccount(kode, pin, password) {
      const btn = $('btnRefAcc_' + kode);
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Login...'; }
      toast('info', 'Get Token & API Key', 'Login langsung ke akun ' + kode + '...');
      try {
        const res = await khfyApi1Call('get_user_profile', { kode, pin, password });
        if (res && res.status && res.data) {
          const d = res.data;
          window.khfyActiveSessions[kode] = {
            unlocked: true,
            token: d.token || '',
            api_key: d.api_key || '',
            saldo: d.saldo || 0,
            nama: d.nama || kode,
            pin: d.pin || pin,
            password: d.password || password,
            refreshed_at: d.refreshed_at || nowWIBStr().slice(11)
          };
          // Sinkronkan saldo & nama pada list lokal
          window.khfyDownlineList.forEach(x => { if (String(x.kode).toUpperCase() === kode) { x.saldo = d.saldo; x.pin = d.pin || x.pin; x.password_ip = d.password || x.password_ip; } });
          window.khfyDedicatedList.forEach(x => { if (String(x.kode).toUpperCase() === kode) { x.saldo = d.saldo; x.nama = d.nama || x.nama; x.api_key = d.api_key || x.api_key; x.pin = d.pin || x.pin; x.password = d.password || x.password; } });
          renderKhfyDownlineTable();
          toast('success', 'Token & API Key Didapat', 'Akun ' + kode + ' aktif • API Key: ' + (d.api_key || '-'));
        } else {
          toast('error', 'Gagal Get Token', (res && res.message) || 'Login ke akun ' + kode + ' gagal');
        }
      } catch (e) {
        toast('error', 'Kesalahan Jaringan', e.message);
      } finally {
        if (btn) { btn.disabled = false; }
      }
    }
    
    function openKhfyAddDedicatedModal() {
      if ($('khfyDedKode')) $('khfyDedKode').value = '';
      if ($('khfyDedPin')) $('khfyDedPin').value = '';
      if ($('khfyDedPass')) $('khfyDedPass').value = '';
      $('modalKhfyAddDedicated').classList.add('show');
    }
    
    async function submitAddKhfyDedicated() {
      const kode = ($('khfyDedKode') ? $('khfyDedKode').value : '').trim().toUpperCase();
      const pin = ($('khfyDedPin') ? $('khfyDedPin').value : '').trim();
      const password = ($('khfyDedPass') ? $('khfyDedPass').value : '').trim();
      if (!kode || !pin || !password) return toast('warn', 'Data Kurang', 'Kode Reseller, PIN, dan Password wajib diisi lengkap!');
    
      const btn = $('btnSubmitKhfyAddDed');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memvalidasi...'; }
      try {
        const res = await khfyApi1Call('add_dedicated', { kode, pin, password });
        if (res && res.status && res.data) {
          window.khfyDedicatedList = Array.isArray(res.data.dedicated) ? res.data.dedicated : window.khfyDedicatedList;
          toast('success', 'Akun Dedicated Ditambahkan', res.message);
          audit('ADD_KHFY_DEDICATED', kode);
          closeModal('modalKhfyAddDedicated');
          renderKhfyDownlineTable();
        } else {
          toast('error', 'Gagal Menambah Dedicated', (res && res.message) || 'Login akun gagal');
        }
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-floppy-disk"></i> Simpan Akun Dedicated'; }
      }
    }
    
    function deleteKhfyDedicatedAccount(kode) {
      askConfirm('Hapus Akun Dedicated', 'Hapus akun <b>' + esc(kode) + '</b> dari daftar Akun Dedicated Eksternal?', async () => {
        try {
          const res = await khfyApi1Call('delete_dedicated', { kode });
          if (res && res.status) {
            window.khfyDedicatedList = (res.data && Array.isArray(res.data.dedicated)) ? res.data.dedicated : [];
            delete window.khfyActiveSessions[kode];
            renderKhfyDownlineTable();
            toast('success', 'Dihapus', res.message);
          } else {
            toast('error', 'Gagal', (res && res.message) || 'Gagal menghapus');
          }
        } catch (e) {
          toast('error', 'Kesalahan', e.message);
        }
      }, 'Hapus');
    }
    
    function openKhfySecurityModal(kode, nama, curPin, curPass) {
      $('khfySecKode').value = kode;
      $('khfySecCurPin').value = curPin;
      $('khfySecCurPass').value = curPass;
      $('khfySecKodeTxt').innerText = kode;
      $('khfySecNamaTxt').innerText = nama;
      $('khfySecNewPin').value = curPin || '';
      $('khfySecNewPass').value = curPass || '';
      $('modalKhfySecurity').classList.add('show');
    }
    
    async function submitKhfyUpdatePin() {
      const kode = $('khfySecKode').value.trim();
      const currentPin = $('khfySecCurPin').value.trim();
      const password = $('khfySecCurPass').value.trim();
      const newPin = $('khfySecNewPin').value.trim();
      const sess = window.khfyActiveSessions[kode] || {};
      if (!newPin || !/^[0-9]{4,10}$/.test(newPin)) return toast('warn', 'PIN Tidak Valid', 'PIN baru wajib 4-10 digit angka');
    
      const btn = $('btnSubmitKhfySecPin');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengubah PIN...'; }
      try {
        const res = await khfyApi1Call('update_user_pin', { kode, current_pin: currentPin, password, new_pin: newPin, user_token: sess.token || '' });
        toast(res && res.status ? 'success' : 'error', 'Update PIN KHFY', (res && res.message) || 'Selesai');
        if (res && res.status) {
          $('khfySecCurPin').value = newPin;
          if (window.khfyActiveSessions[kode]) window.khfyActiveSessions[kode].pin = newPin;
          window.khfyDownlineList.forEach(x => { if (String(x.kode).toUpperCase() === kode) x.pin = newPin; });
          window.khfyDedicatedList.forEach(x => { if (String(x.kode).toUpperCase() === kode) x.pin = newPin; });
          renderKhfyDownlineTable();
          audit('UPDATE_KHFY_PIN', kode);
        }
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-shield-halved"></i> Simpan PIN Baru'; }
      }
    }
    
    async function submitKhfyUpdatePassword() {
      const kode = $('khfySecKode').value.trim();
      const pin = $('khfySecCurPin').value.trim();
      const currentPass = $('khfySecCurPass').value.trim();
      const newPass = $('khfySecNewPass').value.trim();
      const sess = window.khfyActiveSessions[kode] || {};
      if (!newPass || newPass.length < 4) return toast('warn', 'Password Pendek', 'Password baru minimal 4 karakter');
    
      const btn = $('btnSubmitKhfySecPass');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengubah Password...'; }
      try {
        const res = await khfyApi1Call('update_user_password', { kode, pin, current_password: currentPass, new_password: newPass, user_token: sess.token || '' });
        toast(res && res.status ? 'success' : 'error', 'Update Password KHFY', (res && res.message) || 'Selesai');
        if (res && res.status) {
          $('khfySecCurPass').value = newPass;
          if (window.khfyActiveSessions[kode]) window.khfyActiveSessions[kode].password = newPass;
          window.khfyDownlineList.forEach(x => { if (String(x.kode).toUpperCase() === kode) x.password_ip = newPass; });
          window.khfyDedicatedList.forEach(x => { if (String(x.kode).toUpperCase() === kode) x.password = newPass; });
          renderKhfyDownlineTable();
          audit('UPDATE_KHFY_PASSWORD', kode);
        }
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-key"></i> Simpan Password Baru'; }
      }
    }
    
    function openKhfyAddDownlineModal() {
      if ($('khfyAddDlNama')) $('khfyAddDlNama').value = '';
      if ($('khfyAddDlAlamat')) $('khfyAddDlAlamat').value = 'Indonesia';
      if ($('khfyAddDlMarkup')) $('khfyAddDlMarkup').value = '500';
      if ($('khfyAddDlResultBox')) { $('khfyAddDlResultBox').style.display = 'none'; $('khfyAddDlResultBox').innerHTML = ''; }
      $('modalKhfyAddDownline').classList.add('show');
    }
    
    async function submitAddKhfyDownline() {
      const nama = ($('khfyAddDlNama') ? $('khfyAddDlNama').value : '').trim();
      const alamat = ($('khfyAddDlAlamat') ? $('khfyAddDlAlamat').value : 'Indonesia').trim();
      const markup = parseInt(($('khfyAddDlMarkup') ? $('khfyAddDlMarkup').value : 0) || 0, 10);
      if (!nama) return toast('warn', 'Nama Kosong', 'Masukkan nama reseller downline!');
    
      const btn = $('btnSubmitKhfyAddDl');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendaftarkan...'; }
      try {
        const res = await khfyApi1Call('add_downline', { nama, alamat, markup });
        if (res && res.status && res.data) {
          const d = res.data;
          toast('success', 'Pendaftaran Berhasil', res.message);
          audit('ADD_KHFY_DOWNLINE', nama + ' (' + (d.kode_reseller || '-') + ') markup ' + markup);
          const box = $('khfyAddDlResultBox');
          if (box) {
            box.style.display = 'block';
            box.innerHTML = '<div style="background:#ecfdf5; border:1.5px solid #a7f3d0; border-radius:10px; padding:10px; font-size:11px; color:#047857;">' +
              '<b><i class="fas fa-circle-check"></i> Reseller Terdaftar!</b><br>' +
              'Kode Reseller: <code style="font-size:12px;">' + esc(d.kode_reseller || '-') + '</code> ' + copyBtn(d.kode_reseller, 'Kode Reseller') + '<br>' +
              '<small style="white-space:pre-line;">' + esc(d.raw_msg || '') + '</small>' +
            '</div>';
          }
          loadKhfyDownlines(false);
        } else {
          toast('error', 'Pendaftaran Gagal', (res && res.message) || 'Gagal mendaftarkan downline');
        }
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-check"></i> Daftarkan Sekarang'; }
      }
    }
    
    function openKhfyMarkupModal(kode, nama, curMarkup) {
      $('khfyMkKodeDown').value = kode;
      $('khfyMkKodeTxt').innerText = kode;
      $('khfyMkNamaTxt').innerText = nama;
      $('khfyMkCurTxt').innerText = fmtRp(curMarkup);
      $('khfyMkNewVal').value = curMarkup;
      $('modalKhfyMarkupDownline').classList.add('show');
    }
    
    async function submitKhfyMarkupDownline() {
      const kodeDown = $('khfyMkKodeDown').value.trim();
      const markup = parseInt($('khfyMkNewVal').value || 0, 10);
      if (!kodeDown || markup < 0) return toast('warn', 'Input Tidak Valid', 'Periksa kode downline dan nominal markup');
    
      const btn = $('btnSubmitKhfyMk');
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...'; }
      try {
        const res = await khfyApi1Call('markup_downline', { kode_down: kodeDown, markup });
        toast(res && res.status ? 'success' : 'error', 'Markup Downline', (res && res.message) || 'Selesai');
        if (res && res.status) {
          audit('MARKUP_KHFY_DOWNLINE', kodeDown + ' → ' + markup);
          closeModal('modalKhfyMarkupDownline');
          loadKhfyDownlines(false);
        }
      } catch (e) {
        toast('error', 'Kesalahan', e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-floppy-disk"></i> Simpan Markup'; }
      }
    }
    
    function onKhfyTfSenderChange(val) {
      const wrap = $('khfyTfSenderManualWrap');
      if (val === '__MANUAL__') {
        if (wrap) wrap.style.display = 'block';
        if ($('khfyTfKodePengirim')) $('khfyTfKodePengirim').value = '';
        if ($('khfyTfPinPengirim')) $('khfyTfPinPengirim').value = '';
        if ($('khfyTfPassPengirim')) $('khfyTfPassPengirim').value = '';
      } else if (val) {
        const acc = getCombinedApi1Accounts().find(x => x.kode === val);
        if ($('khfyTfKodePengirim')) $('khfyTfKodePengirim').value = val;
        if ($('khfyTfPinPengirim')) $('khfyTfPinPengirim').value = acc ? (acc.pin || '') : '';
        if ($('khfyTfPassPengirim')) $('khfyTfPassPengirim').value = acc ? (acc.password || '') : '';
        if (wrap) wrap.style.display = (!acc || !acc.pin || !acc.password) ? 'block' : 'none';
      } else {
        if (wrap) wrap.style.display = 'none';
        if ($('khfyTfKodePengirim')) $('khfyTfKodePengirim').value = '';
        if ($('khfyTfPinPengirim')) $('khfyTfPinPengirim').value = '';
        if ($('khfyTfPassPengirim')) $('khfyTfPassPengirim').value = '';
      }
    }
    
    function openKhfyTransferModal(kode = '', nama = '', curSaldo = 0) {
      const allAcc = getCombinedApi1Accounts();
      const centerKode = ($('khfyDlUplineKode') ? $('khfyDlUplineKode').innerText.trim() : '') || 'PUSAT';
      const centerSaldo = $('khfyDlUplineSaldo') ? $('khfyDlUplineSaldo').innerText.trim() : 'Rp 0';
      const selSender = $('khfyTfSelectPengirim');
      if (selSender) {
        selSender.innerHTML = '<option value="">[PUSAT] ' + esc(centerKode) + ' (Saldo: ' + esc(centerSaldo) + ')</option>' +
          allAcc.map(d => '<option value="' + esc(d.kode) + '">[' + d._type + '] ' + esc(d.kode) + ' — ' + esc(d.nama) + ' (Saldo: ' + fmtRp(d.saldo || 0) + ')</option>').join('') +
          '<option value="__MANUAL__">+ Input Manual Kode / PIN / Password Pengirim...</option>';
        selSender.value = '';
        onKhfyTfSenderChange('');
      }
      const sel = $('khfyTfSelectDl');
      if (sel) {
        sel.innerHTML = '<option value="">-- Pilih Downline / Dedicated atau Ketik Manual --</option>' +
          allAcc.map(d => '<option value="' + esc(d.kode) + '">[' + d._type + '] ' + esc(d.kode) + ' — ' + esc(d.nama) + ' (Saldo: ' + fmtRp(d.saldo || 0) + ')</option>').join('');
        if (kode) sel.value = kode;
      }
      if ($('khfyTfKodeTujuan')) $('khfyTfKodeTujuan').value = kode || '';
      if ($('khfyTfNominal')) $('khfyTfNominal').value = '';
      if ($('khfyTfResultBox')) { $('khfyTfResultBox').style.display = 'none'; $('khfyTfResultBox').innerHTML = ''; }
      $('modalKhfyTransferSaldo').classList.add('show');
    }
    
    function openKhfyTransferFromUserModal() {
      const kode = ($('editApi1KodeReseller') ? $('editApi1KodeReseller').value : '').trim().toUpperCase();
      const nama = ($('editUsername') ? $('editUsername').value : '').trim();
      openKhfyTransferModal(kode, nama, 0);
    }
    
    async function submitKhfyTransferSaldo() {
      const kode = ($('khfyTfKodeTujuan') ? $('khfyTfKodeTujuan').value : '').trim().toUpperCase();
      const nominal = parseInt(($('khfyTfNominal') ? $('khfyTfNominal').value : 0) || 0, 10);
      const senderSel = $('khfyTfSelectPengirim') ? $('khfyTfSelectPengirim').value : '';
      const kodePengirim = ($('khfyTfKodePengirim') ? $('khfyTfKodePengirim').value : '').trim().toUpperCase();
      const pinPengirim = ($('khfyTfPinPengirim') ? $('khfyTfPinPengirim').value : '').trim();
      const passPengirim = ($('khfyTfPassPengirim') ? $('khfyTfPassPengirim').value : '').trim();
      const senderLabel = kodePengirim || (($('khfyDlUplineKode') ? $('khfyDlUplineKode').innerText.trim() : '') || 'AKUN PUSAT');
      if (!kode) return toast('warn', 'Tujuan Kosong', 'Masukkan Kode Reseller tujuan transfer!');
      if (!nominal || nominal <= 0) return toast('warn', 'Nominal Tidak Valid', 'Masukkan nominal transfer lebih dari Rp 0!');
      if (senderSel === '__MANUAL__' && (!kodePengirim || !pinPengirim || !passPengirim)) {
        return toast('warn', 'Kredensial Pengirim Kurang', 'Kode, PIN, dan Password pengirim wajib diisi lengkap!');
      }
    
      askConfirm('Konfirmasi Transfer Saldo API 1', 'Generate token <b>' + esc(senderLabel) + '</b> dan kirim saldo sebesar <b style="color:#059669;">' + fmtRp(nominal) + '</b> ke akun <b class="mono">' + esc(kode) + '</b>?', async () => {
        const btn = $('btnSubmitKhfyTf');
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generate Token & Kirim...'; }
        try {
          const payload = { kode, nominal };
          if (kodePengirim) {
            payload.kode_pengirim = kodePengirim;
            if (pinPengirim) payload.pin_pengirim = pinPengirim;
            if (passPengirim) payload.password_pengirim = passPengirim;
          }
          const res = await khfyApi1Call('transfer', payload);
          if (res && res.status && res.data) {
            const d = res.data;
            toast('success', 'Transfer Berhasil', res.message);
            audit('TRANSFER_KHFY_API1', (d.pengirim || senderLabel) + ' -> ' + kode + ' sebesar ' + fmtRp(nominal));
            const box = $('khfyTfResultBox');
            if (box) {
              box.style.display = 'block';
              box.innerHTML = '<div style="background:#ecfdf5; border:1.5px solid #a7f3d0; border-radius:10px; padding:10px; font-size:11px; color:#047857;">' +
                '<b><i class="fas fa-circle-check"></i> ' + esc(d.raw_msg || res.message) + '</b>' +
              '</div>';
            }
            loadKhfyDownlines(false);
            fetchKhfyProfile(false);
          } else {
            toast('error', 'Transfer Gagal', (res && res.message) || 'Gagal memproses transfer');
          }
        } catch (e) {
          toast('error', 'Kesalahan', e.message);
        } finally {
          if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-bolt"></i> Kirim Saldo Sekarang'; }
        }
      }, 'Ya, Transfer');
    }
    
    async function loadKhfyTransferLogs() {
    
      const tbody = $('khfyTfLogsBody');
      if (!tbody) return;
      try {
        const res = await khfyApi1Call('transfer_logs');
        const logs = (res && res.status && res.data && Array.isArray(res.data.logs)) ? res.data.logs : [];
        if (!logs.length) {
          tbody.innerHTML = '<tr><td colspan="6" class="empty">Belum ada riwayat transfer saldo API 1</td></tr>';
          return;
        }
        tbody.innerHTML = logs.slice(0, 30).map(l => '<tr>' +
          '<td><small>' + esc(l.waktu || '-') + '</small></td>' +
          '<td><b>' + esc(l.admin || '-') + '</b></td>' +
          '<td><code>' + esc(l.pengirim || '-') + '</code> &rarr; <code style="color:#002dbb;">' + esc(l.tujuan || '-') + '</code></td>' +
          '<td><b class="text-success">' + fmtRp(l.nominal || 0) + '</b></td>' +
          '<td><small class="mono">' + esc(l.sisa_saldo || '-') + '</small></td>' +
          '<td><small>' + esc(l.pesan || '-') + '</small></td>' +
        '</tr>').join('');
      } catch (e) {}
    }
    
    async function openKhfyLinkUserModal(kode, nama, pin, passIp) {
      $('khfyLinkKode').value = kode;
      $('khfyLinkPin').value = pin;
      $('khfyLinkPass').value = passIp;
      const existingSess = window.khfyActiveSessions[kode] || {};
      $('khfyLinkApiKey').value = existingSess.api_key || '';
      $('khfyLinkInfoTxt').innerText = kode + ' (' + nama + ') • PIN: ' + pin;
    
      const sel = $('khfyLinkTargetUserSelect');
      if (sel) {
        const members = (S.users || []).filter(u => u.role !== 'admin').sort((a, b) => String(a.username).localeCompare(String(b.username)));
        let preselectUid = '';
        sel.innerHTML = '<option value="">-- Pilih User Web --</option>' + members.map(u => {
          const priv = u.api1_private || {};
          const curKode = String(priv.kodereseller || u.api1_kodereseller || '').trim().toUpperCase();
          const isOn = !!(u.api1_private_mode || priv.enabled);
          if (curKode === kode && !preselectUid) preselectUid = u.id;
          const tag = curKode ? (' [Tertaut: ' + curKode + (isOn ? ' • ON' : ' • OFF') + ']') : ' [Belum tertaut]';
          return '<option value="' + esc(u.id) + '">' + esc(u.username) + ' (' + esc(u.nomorwa || u.id) + ')' + esc(tag) + '</option>';
        }).join('');
        if (preselectUid) sel.value = preselectUid;
      }
      $('modalKhfyLinkUser').classList.add('show');
    
      const stTxt = $('khfyLinkApiKeyStatusTxt');
      if (stTxt) stTxt.innerHTML = '<span style="color:#002dbb;"><i class="fas fa-spinner fa-spin"></i> Login ke ' + esc(kode) + ' &amp; mengambil API Key permanen...</span>';
      try {
        const res = await khfyApi1Call('get_user_profile', { kode, pin, password: passIp });
        if (res && res.status && res.data) {
          const d = res.data;
          $('khfyLinkApiKey').value = d.api_key || '';
          $('khfyLinkPin').value = d.pin || pin;
          $('khfyLinkPass').value = d.password || passIp;
          window.khfyActiveSessions[kode] = {
            unlocked: true,
            token: d.token || '',
            api_key: d.api_key || '',
            saldo: d.saldo || 0,
            nama: d.nama || nama,
            pin: d.pin || pin,
            password: d.password || passIp,
            refreshed_at: d.refreshed_at || nowWIBStr().slice(11)
          };
          renderKhfyDownlineTable();
          if (stTxt) {
            stTxt.innerHTML = d.api_key
              ? '<span style="color:#059669; font-weight:800;"><i class="fas fa-circle-check"></i> API Key Permanen Ditemukan: <code>' + esc(d.api_key) + '</code></span>'
              : '<span style="color:#d97706;"><i class="fas fa-triangle-exclamation"></i> Login sukses, namun API Key kosong pada profil KHFY.</span>';
          }
        } else if (stTxt) {
          stTxt.innerHTML = '<span style="color:#dc2626;"><i class="fas fa-circle-xmark"></i> ' + esc((res && res.message) || 'Gagal mengambil API Key') + '</span>';
        }
      } catch (e) {
        if (stTxt) stTxt.innerHTML = '<span style="color:#dc2626;">Error: ' + esc(e.message) + '</span>';
      }
    }
    
    function applyKhfyDownlineToUserModal() {
      const uid = ($('khfyLinkTargetUserSelect') ? $('khfyLinkTargetUserSelect').value : '').trim();
      if (!uid) return toast('warn', 'Pilih User', 'Pilih user web tujuan terlebih dahulu');
      const kode = $('khfyLinkKode').value;
      const pin = $('khfyLinkPin').value;
      const passIp = $('khfyLinkPass').value;
      const apiKey = $('khfyLinkApiKey').value;
      closeModal('modalKhfyLinkUser');
      openEditUserModal(uid);
      setTimeout(() => {
        if ($('editApi1PrivateMode')) {
          $('editApi1PrivateMode').checked = true;
          toggleEditDedicatedFields(true);
        }
        if ($('editApi1KodeReseller')) $('editApi1KodeReseller').value = kode;
        if ($('editApi1Pin')) $('editApi1Pin').value = pin;
        if ($('editApi1Password')) $('editApi1Password').value = passIp;
        if ($('editApi1ApiKeyOld') && apiKey) $('editApi1ApiKeyOld').value = apiKey;
        toast('success', 'Kredensial & API Key Disalin', 'Kode, PIN, Password & API Key telah diisi otomatis. Klik Simpan Perubahan.');
      }, 120);
    }
    
    window.khfyCurrentToken = '';
    window.rawKhfyCenterHistory = [];
    window.currentTrxHistorySub = 'user';
    
    function formatIsoToWib(isoStr) {
      if (!isoStr) return '-';
      try {
        const d = new Date(isoStr);
        if (isNaN(d.getTime())) return String(isoStr);
        const wib = new Date(d.getTime() + (7 * 3600000));
        const bln = ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agu', 'sep', 'okt', 'nov', 'des'];
        const hh = pad2(wib.getUTCHours());
        const mm = pad2(wib.getUTCMinutes());
        const dd = wib.getUTCDate();
        const mon = bln[wib.getUTCMonth()];
        return hh + '.' + mm + '-' + dd + ' ' + mon;
      } catch (e) { return String(isoStr); }
    }
    
    function switchTrxHistorySub(sub) {
      window.currentTrxHistorySub = sub || 'user';
      document.querySelectorAll('#trxHistorySubNav .sub-group-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.sub === window.currentTrxHistorySub);
      });
      if ($('trxUserSubWrap')) $('trxUserSubWrap').style.display = (window.currentTrxHistorySub === 'user') ? 'block' : 'none';
      if ($('khfyHistorySubWrap')) $('khfyHistorySubWrap').style.display = (window.currentTrxHistorySub === 'khfy') ? 'block' : 'none';
      if (window.currentTrxHistorySub === 'khfy') {
        const today = wibDateOnly();
        if ($('khfyHistStartDate') && !$('khfyHistStartDate').value) $('khfyHistStartDate').value = today;
        if ($('khfyHistLastDate') && !$('khfyHistLastDate').value) $('khfyHistLastDate').value = today;
        loadKhfyCenterHistory(false);
      } else {
        renderTrxTable();
      }
    }
    
    function resetKhfyHistoryFilter() {
      const today = wibDateOnly();
      if ($('khfyHistSearch')) $('khfyHistSearch').value = '';
      if ($('khfyHistStatusFilter')) $('khfyHistStatusFilter').value = '';
      if ($('khfyHistStartDate')) $('khfyHistStartDate').value = today;
      if ($('khfyHistLastDate')) $('khfyHistLastDate').value = today;
      loadKhfyCenterHistory(true);
    }
    
    async function loadKhfyCenterHistory(showNotif) {
      const tbody = $('khfyHistTableBody');
      const today = wibDateOnly();
      const startDate = ($('khfyHistStartDate') && $('khfyHistStartDate').value) ? $('khfyHistStartDate').value : today;
      const lastDate = ($('khfyHistLastDate') && $('khfyHistLastDate').value) ? $('khfyHistLastDate').value : today;
      if (tbody && (!window.rawKhfyCenterHistory.length || showNotif)) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty"><i class="fas fa-spinner fa-spin"></i> Mengambil riwayat transaksi dari pusat KHFY...</td></tr>';
      }
      try {
        if (!window.khfyCurrentToken) {
          await fetchKhfyProfile(false);
        }
        const baseEp = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/khfy_profile.php';
        const url = baseEp + '?action=history&start_date=' + encodeURIComponent(startDate) + '&last_date=' + encodeURIComponent(lastDate) + (window.khfyCurrentToken ? '&token=' + encodeURIComponent(window.khfyCurrentToken) : '') + '&_t=' + Date.now();
        const res = await fetch(url, { cache: 'no-store' });
        const json = await res.json();
        if (json && json.status && json.data) {
          if (json.data.token) window.khfyCurrentToken = json.data.token;
          window.rawKhfyCenterHistory = Array.isArray(json.data.data) ? json.data.data : [];
          renderKhfyCenterHistory();
          if (showNotif) toast('success', 'Riwayat KHFY Dimuat', window.rawKhfyCenterHistory.length + ' transaksi ditemukan (' + startDate + ' s/d ' + lastDate + ')');
        } else {
          window.rawKhfyCenterHistory = [];
          if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="empty"><i class="fas fa-triangle-exclamation text-danger"></i> ' + esc((json && json.message) || 'Gagal memuat riwayat KHFY') + '</td></tr>';
          if (showNotif) toast('error', 'Gagal Memuat Riwayat KHFY', (json && json.message) || 'Respon tidak valid');
        }
      } catch (err) {
        if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="empty"><i class="fas fa-wifi-slash text-danger"></i> Kesalahan jaringan: ' + esc(err.message) + '</td></tr>';
        if (showNotif) toast('error', 'Koneksi Error', err.message);
      }
    }
    
    function renderKhfyCenterHistory() {
      const tbody = $('khfyHistTableBody');
      if (!tbody) return;
      const q = (($('khfyHistSearch') || {}).value || '').toLowerCase().trim();
      const stF = (($('khfyHistStatusFilter') || {}).value || '').toUpperCase();
      const allList = window.rawKhfyCenterHistory || [];
    
      const filtered = allList.filter(item => {
        const st = String(item.status_text || '').toUpperCase();
        if (stF && st !== stF) return false;
        if (q) {
          const hay = [item.kode, item.tujuan, item.kode_produk, item.status_text, item.sn, item.keterangan].map(x => String(x || '').toLowerCase()).join(' ');
          if (!hay.includes(q)) return false;
        }
        return true;
      });
    
      const okList = filtered.filter(x => String(x.status_text || '').toUpperCase() === 'SUKSES');
      const failList = filtered.filter(x => String(x.status_text || '').toUpperCase() === 'GAGAL');
      const totalOmzet = okList.reduce((acc, x) => acc + (parseInt(x.harga, 10) || 0), 0);
    
      if ($('khfyHistStatTotal')) $('khfyHistStatTotal').textContent = filtered.length;
      if ($('khfyHistStatOk')) $('khfyHistStatOk').textContent = okList.length;
      if ($('khfyHistStatFail')) $('khfyHistStatFail').textContent = failList.length;
      if ($('khfyHistStatOmzet')) $('khfyHistStatOmzet').textContent = fmtRp(totalOmzet);
    
      if (!filtered.length) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty"><i class="fas fa-inbox"></i> Tidak ada data riwayat KHFY pada rentang tanggal / filter ini</td></tr>';
      } else {
        tbody.innerHTML = filtered.map(item => {
          const trxId = String(item.kode || '-');
          const tujuan = String(item.tujuan || '-');
          const kodeProd = String(item.kode_produk || '-');
          const tglEntri = formatIsoToWib(item.tgl_entri);
          const tglStatus = item.tgl_status ? formatIsoToWib(item.tgl_status) : '';
          const harga = parseInt(item.harga, 10) || 0;
          const saldoAwal = parseInt(item.saldo_awal, 10) || 0;
          const st = String(item.status_text || 'PENDING').toUpperCase();
          const badge = st === 'SUKSES' ? 'badge-success' : (st === 'GAGAL' ? 'badge-fail' : 'badge-pending');
          const snClean = item.sn ? String(item.sn).trim() : '';
          const ketClean = item.keterangan ? String(item.keterangan).trim() : '';
    
          let ketHtml = '';
          if (snClean) ketHtml += '<div style="display:flex; align-items:center; gap:4px; flex-wrap:wrap;"><span class="badge badge-cyan" style="font-size:8.5px;">SN</span><code class="mono">' + esc(snClean) + '</code>' + copyBtn(snClean, 'SN') + '</div>';
          if (ketClean) ketHtml += '<div style="margin-top:' + (snClean ? '3px' : '0') + '; font-size:10px; line-height:1.35; color:' + (st === 'GAGAL' ? '#dc2626' : '#475569') + ';">' + esc(ketClean) + '</div>';
          if (!ketHtml) ketHtml = '<small class="text-sub">-</small>';
    
          const waktuHtml = '<b style="font-size:11px; color:#00174f;">' + esc(tglEntri) + '</b>' +
            ((tglStatus && tglStatus !== tglEntri) ? '<br><small class="text-sub" style="font-size:9.5px;">Selesai: ' + esc(tglStatus) + '</small>' : '');
    
          return '<tr>' +
            '<td style="white-space:nowrap;"><code>' + esc(trxId) + '</code>' + copyBtn(trxId, 'TrxID') + '</td>' +
            '<td style="white-space:nowrap;"><b class="mono" style="color:#002dbb;">' + esc(tujuan) + '</b>' + copyBtn(tujuan, 'Nomor Tujuan') + '</td>' +
            '<td style="white-space:nowrap;"><span class="badge badge-user">' + esc(kodeProd) + '</span></td>' +
            '<td style="white-space:nowrap;">' + waktuHtml + '</td>' +
            '<td style="white-space:nowrap;"><b>' + fmtRp(harga) + '</b></td>' +
            '<td style="white-space:nowrap;"><small class="mono text-sub">' + fmtRp(saldoAwal) + '</small></td>' +
            '<td style="white-space:nowrap;"><span class="badge ' + badge + '">' + esc(st) + '</span></td>' +
            '<td style="min-width:170px;">' + ketHtml + '</td>' +
          '</tr>';
        }).join('');
      }
    
      if ($('khfyHistCountInfo')) $('khfyHistCountInfo').textContent = 'Menampilkan ' + filtered.length + ' dari ' + allList.length + ' transaksi KHFY';
      if ($('khfyHistTokenInfo')) $('khfyHistTokenInfo').textContent = window.khfyCurrentToken ? ('Token Aktif: ' + window.khfyCurrentToken.slice(0, 8) + '...') : '';
    }
    
    function renderApiMaintenanceBadges() {
      [['api1', 'maintApi1', 'maintBadgeApi1'], ['api2', 'maintApi2', 'maintBadgeApi2'], ['api4', 'maintApi4', 'maintBadgeApi4']].forEach(([k, inpId, bdId]) => {
        const on = !!($(inpId) && $(inpId).checked);
        const bd = $(bdId);
        if (bd) {
          bd.className = 'badge ' + (on ? 'badge-fail' : 'badge-success');
          bd.textContent = on ? 'MAINTENANCE' : 'NORMAL';
        }
      });
    }
    async function loadApiMaintenanceConfig() {
      try {
        const ep = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/api_maintenance.php?action=get&_t=' + Date.now();
        const res = await fetch(ep, { cache: 'no-store' });
        const json = await res.json();
        if (json && json.status && json.data) {
          const d = json.data;
          if ($('maintApi1')) $('maintApi1').checked = !!d.api1;
          if ($('maintApi2')) $('maintApi2').checked = !!d.api2;
          if ($('maintApi4')) $('maintApi4').checked = !!d.api4;
          if ($('maintLastSyncTxt')) $('maintLastSyncTxt').textContent = d.updated_at ? ('Update: ' + d.updated_at + (d.updated_by ? ' (@' + d.updated_by + ')' : '')) : 'Default Normal';
          renderApiMaintenanceBadges();
        }
      } catch (e) {
        logMsg('WARN', 'MAINT', 'Gagal memuat api_maintenance.php: ' + e.message);
      }
    }
    async function saveApiMaintenanceConfig() {
      const payload = {
        action: 'save',
        session_token: S.currentUser ? S.currentUser.session_token : '',
        api1: $('maintApi1') ? $('maintApi1').checked : false,
        api2: $('maintApi2') ? $('maintApi2').checked : false,
        api4: $('maintApi4') ? $('maintApi4').checked : false
      };
      renderApiMaintenanceBadges();
      try {
        const ep = (window.location.pathname.includes('paneladmin') ? '../' : '') + 'api/api_maintenance.php';
        const res = await fetch(ep, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Session-Token': payload.session_token },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        toast(data && data.status ? 'success' : 'error', 'Maintenance API', (data && data.message) || 'Tersimpan');
        if (data && data.status) {
          if ($('maintLastSyncTxt') && data.data) $('maintLastSyncTxt').textContent = 'Update: ' + (data.data.updated_at || nowWIBStr());
          audit('SET_API_MAINTENANCE', 'api1:' + payload.api1 + ' api2:' + payload.api2 + ' api4:' + payload.api4);
        }
      } catch (e) {
        toast('error', 'Gagal Menyimpan', e.message);
      }
    }
    
    document.addEventListener('DOMContentLoaded', () => { initApp(); });
    
    
    </script>
  </body>

</html>
