<?php
/**
 * Template Name: Kitchen POS & Food Inventory System
 * Template Post Type: page
 *
 * Kelvin Cameo Resort Hotel - Kitchen & Restaurant Management System
 * Official RC: 1513032
 * Access Levels: Admin PIN (1122) | Kitchen Cashier PIN (1613, 5957)
 * Features: POS & Manual Orders, Price Editor, Free Complimentary Breakfast Tracker,
 *           Private Raw Stock & Low Stock Store, Printable Monthly Kitchen Report
 *
 * @package Kelvin_Cameo
 */

if (!defined('ABSPATH')) {
    exit;
}

$ajax_url  = admin_url('admin-ajax.php');
$site_home = home_url('/');
$theme_uri = get_template_directory_uri();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Kitchen POS &amp; Store | Kelvin Cameo Resort (RC 1513032)</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f1f5f9;
      --card: #ffffff;
      --card-soft: #f8fafc;
      --border: #e2e8f0;
      --navy: #09172e;
      --accent: #ea580c;
      --accent-soft: #ffedd5;
      --gold: #b45309;
      --gold-accent: #d4af37;
      --green: #15803d;
      --green-bg: #dcfce7;
      --red: #dc2626;
      --red-bg: #fee2e2;
      --blue: #0284c7;
      --blue-bg: #e0f2fe;
      --text: #0f172a;
      --muted: #64748b;
      --radius: 14px;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
    }

    /* PIN LOCK OVERLAY */
    #pinOverlay {
      position: fixed;
      inset: 0;
      background: rgba(241, 245, 249, 0.96);
      backdrop-filter: blur(12px);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      padding: 1rem;
    }
    .pin-card {
      width: 100%;
      max-width: 380px;
      background: #fff;
      border: 1px solid #cbd5e1;
      border-radius: 20px;
      padding: 2rem 1.75rem;
      text-align: center;
      box-shadow: 0 20px 50px rgba(9, 23, 46, 0.14);
    }
    .pin-card h2 { font-family: 'Outfit', sans-serif; font-size: 1.4rem; color: var(--navy); margin-bottom: 0.35rem; }
    .pin-card p { font-size: 0.84rem; color: var(--muted); margin-bottom: 1.25rem; }
    .pin-dots { display: flex; justify-content: center; gap: 0.75rem; margin-bottom: 1.25rem; }
    .pin-dot { width: 14px; height: 14px; border-radius: 50%; border: 2px solid #cbd5e1; transition: all 0.15s; }
    .pin-dot.filled { background: var(--accent); border-color: var(--accent); }
    .pin-pad { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.6rem; }
    .pin-key {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      color: var(--navy);
      font-size: 1.15rem;
      font-weight: 700;
      padding: 0.9rem 0;
      border-radius: 12px;
      cursor: pointer;
    }
    .pin-key:hover { background: var(--accent-soft); border-color: var(--accent); }
    .pin-err { color: var(--red); font-size: 0.8rem; min-height: 1.2rem; margin-top: 0.7rem; font-weight: 600; }

    /* HEADER */
    .topbar {
      background: #ffffff;
      border-bottom: 1px solid var(--border);
      padding: 0.8rem 1.25rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 0.85rem;
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .brand { display: flex; align-items: center; gap: 0.75rem; }
    .brand-icon {
      width: 42px;
      height: 42px;
      border-radius: 12px;
      background: linear-gradient(135deg, #ea580c, #c2410c);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.3rem;
      font-weight: 800;
      box-shadow: 0 4px 12px rgba(234, 88, 12, 0.3);
    }
    .brand h1 { font-family: 'Outfit', sans-serif; font-size: 1.2rem; color: var(--navy); line-height: 1.2; }
    .brand span { font-size: 0.74rem; color: var(--muted); font-weight: 600; }

    .nav-tabs { display: flex; align-items: center; flex-wrap: wrap; gap: 0.45rem; }
    .tab-btn {
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      color: #334155;
      padding: 0.5rem 0.9rem;
      border-radius: 999px;
      font-size: 0.82rem;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      transition: all 0.15s;
    }
    .tab-btn:hover { background: #f1f5f9; border-color: #94a3b8; }
    .tab-btn.active { background: var(--navy); color: #fff; border-color: var(--navy); }
    .tab-btn.breakfast-btn { background: #fef3c7; border-color: #f59e0b; color: #92400e; }
    .tab-btn.breakfast-btn:hover { background: #fde68a; }
    .badge-count {
      background: var(--red);
      color: #fff;
      font-size: 0.68rem;
      padding: 0.1rem 0.45rem;
      border-radius: 999px;
      font-weight: 800;
    }

    /* MAIN CONTAINER */
    .main-wrap { max-width: 1400px; margin: 0 auto; padding: 1.25rem; }

    /* POS SPLIT LAYOUT */
    .pos-grid {
      display: grid;
      grid-template-columns: 1fr 390px;
      gap: 1.25rem;
      align-items: start;
    }
    @media (max-width: 980px) {
      .pos-grid { grid-template-columns: 1fr; }
    }

    .card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 1.15rem;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }

    /* MANUAL CUSTOM ORDER BAR */
    .manual-bar {
      background: linear-gradient(135deg, #fff7ed 0%, #ffffff 100%);
      border: 1px solid #fed7aa;
      border-radius: var(--radius);
      padding: 0.9rem 1rem;
      margin-bottom: 1rem;
    }
    .manual-bar-title {
      font-size: 0.78rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #c2410c;
      margin-bottom: 0.55rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.5rem;
    }
    .manual-form {
      display: grid;
      grid-template-columns: 2fr 1fr 80px auto;
      gap: 0.5rem;
    }
    @media (max-width: 640px) {
      .manual-form { grid-template-columns: 1fr 1fr; }
    }

    .input, .select {
      width: 100%;
      padding: 0.55rem 0.75rem;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      background: #ffffff;
      color: var(--text);
      font-family: inherit;
      font-size: 0.86rem;
      font-weight: 500;
    }
    .input:focus, .select:focus { outline: none; border-color: var(--accent); }

    .btn {
      padding: 0.55rem 1rem;
      border-radius: 10px;
      border: none;
      font-family: inherit;
      font-size: 0.84rem;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
      transition: all 0.15s;
    }
    .btn-primary { background: var(--accent); color: #fff; }
    .btn-primary:hover { background: #c2410c; }
    .btn-navy { background: var(--navy); color: #fde047; }
    .btn-navy:hover { opacity: 0.93; }
    .btn-green { background: var(--green); color: #fff; }
    .btn-green:hover { background: #166534; }
    .btn-outline { background: #fff; border: 1px solid #cbd5e1; color: #334155; }
    .btn-outline:hover { background: #f8fafc; }
    .btn-danger { background: var(--red-bg); color: var(--red); }
    .btn-sm { padding: 0.35rem 0.65rem; font-size: 0.76rem; border-radius: 8px; }

    /* CATEGORY FILTER & MENU GRID */
    .filter-row {
      display: flex;
      gap: 0.5rem;
      flex-wrap: wrap;
      margin-bottom: 0.9rem;
      align-items: center;
    }
    .cat-pill {
      padding: 0.4rem 0.8rem;
      border-radius: 999px;
      border: 1px solid #cbd5e1;
      background: #fff;
      color: #475569;
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
    }
    .cat-pill.active { background: var(--accent); color: #fff; border-color: var(--accent); }

    .menu-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
      gap: 0.75rem;
    }
    .dish-card {
      background: #ffffff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 0.85rem;
      cursor: pointer;
      transition: all 0.15s;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 0.5rem;
    }
    .dish-card:hover { border-color: var(--accent); box-shadow: 0 6px 16px rgba(234, 88, 12, 0.12); transform: translateY(-1px); }
    .dish-cat { font-size: 0.68rem; text-transform: uppercase; font-weight: 700; color: var(--muted); letter-spacing: 0.04em; }
    .dish-name { font-size: 0.88rem; font-weight: 700; color: var(--navy); line-height: 1.3; }
    .dish-foot { display: flex; align-items: center; justify-content: space-between; margin-top: 0.25rem; }
    .dish-price { font-family: 'Outfit', sans-serif; font-size: 0.98rem; font-weight: 800; color: var(--accent); }
    .dish-stock { font-size: 0.7rem; font-weight: 700; padding: 0.12rem 0.45rem; border-radius: 999px; background: #f1f5f9; color: #475569; }
    .dish-stock.low { background: var(--red-bg); color: var(--red); }

    /* CART PANEL */
    .cart-panel { position: sticky; top: 82px; }
    .cart-items { max-height: 310px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.55rem; margin: 0.85rem 0; }
    .cart-row {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 0.6rem 0.7rem;
      display: flex;
      flex-direction: column;
      gap: 0.4rem;
    }
    .cart-row-top { display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; }
    .cart-row-name { font-size: 0.84rem; font-weight: 700; color: var(--navy); }
    .cart-row-controls { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
    .qty-box { display: inline-flex; align-items: center; gap: 0.35rem; }
    .qty-btn { width: 26px; height: 26px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; font-weight: 800; cursor: pointer; }
    .cart-price-input {
      width: 92px;
      padding: 0.25rem 0.45rem;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      font-size: 0.8rem;
      font-weight: 700;
      color: var(--navy);
      text-align: right;
    }

    .cart-total-box {
      background: var(--navy);
      color: #fff;
      border-radius: 12px;
      padding: 0.85rem 1rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin: 0.85rem 0;
    }
    .cart-total-box span { font-size: 0.82rem; color: #cbd5e1; font-weight: 600; }
    .cart-total-box strong { font-family: 'Outfit', sans-serif; font-size: 1.45rem; color: #fde047; }

    .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0.55rem; margin-bottom: 0.55rem; }
    .field-label { display: block; font-size: 0.72rem; font-weight: 700; color: #475569; margin-bottom: 0.25rem; text-transform: uppercase; }

    /* TABLES */
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 0.83rem; }
    th, td { text-align: left; padding: 0.6rem 0.55rem; border-bottom: 1px solid var(--border); }
    th { background: #f8fafc; color: #475569; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; }
    .pill { display: inline-block; padding: 0.18rem 0.55rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; }
    .pill-ok { background: var(--green-bg); color: var(--green); }
    .pill-low { background: var(--red-bg); color: var(--red); }
    .pill-comp { background: #fef3c7; color: #92400e; }

    /* KPI STRIP */
    .kpi-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 0.9rem;
      margin-bottom: 1.25rem;
    }
    .kpi-box {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 1rem;
    }
    .kpi-box.gold { background: linear-gradient(145deg, #fffbeb, #ffffff); border-color: rgba(212, 175, 55, 0.7); }
    .kpi-box .lbl { font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: var(--muted); }
    .kpi-box .val { font-family: 'Outfit', sans-serif; font-size: 1.55rem; font-weight: 800; color: var(--navy); margin-top: 0.25rem; }
    .kpi-box .sub { font-size: 0.76rem; color: #475569; margin-top: 0.2rem; }

    /* MODAL */
    .modal-bg {
      position: fixed;
      inset: 0;
      background: rgba(9, 23, 46, 0.55);
      backdrop-filter: blur(4px);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 2000;
      padding: 1rem;
    }
    .modal-bg.open { display: flex; }
    .modal-box {
      background: #fff;
      border-radius: 16px;
      width: 100%;
      max-width: 480px;
      padding: 1.5rem;
      box-shadow: 0 25px 60px rgba(9, 23, 46, 0.25);
      max-height: 92vh;
      overflow-y: auto;
    }
    .modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border); }
    .modal-head h3 { font-family: 'Outfit', sans-serif; font-size: 1.15rem; color: var(--navy); }
    .modal-close { background: none; border: none; font-size: 1.4rem; cursor: pointer; color: var(--muted); }

    /* PRINTABLE REPORT PAPER */
    .report-paper {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 16px;
      padding: 2rem;
      box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
    }
    .report-letterhead {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      flex-wrap: wrap;
      gap: 1rem;
      border-bottom: 2px solid var(--navy);
      padding-bottom: 1.1rem;
      margin-bottom: 1.4rem;
    }
    .report-section { margin-top: 1.5rem; padding-top: 1.1rem; border-top: 1px solid var(--border); break-inside: avoid; }
    .report-section h3 { font-family: 'Outfit', sans-serif; font-size: 1.05rem; color: var(--navy); margin-bottom: 0.75rem; }
    .signoff-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 1.5rem;
      margin-top: 2rem;
      padding-top: 1.25rem;
      border-top: 2px dashed #cbd5e1;
      break-inside: avoid;
    }
    .signoff-line { border-bottom: 1px solid #64748b; height: 30px; margin-bottom: 0.35rem; }

    /* TOAST */
    #toast {
      position: fixed;
      bottom: 20px;
      right: 20px;
      background: var(--navy);
      color: #fff;
      padding: 0.75rem 1.15rem;
      border-radius: 10px;
      font-size: 0.85rem;
      font-weight: 600;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
      display: none;
      z-index: 99999;
    }

    @page { size: A4; margin: 10mm; }
    @media print {
      body { background: #fff !important; }
      .no-print, .topbar, #pinOverlay, .modal-bg, #toast { display: none !important; }
      .main-wrap { max-width: 100%; padding: 0; }
      .report-paper { border: none !important; box-shadow: none !important; padding: 0 !important; }
    }
  </style>
</head>
<body>

  <!-- PIN GATE -->
  <div id="pinOverlay">
    <div class="pin-card">
      <h2>🍳 Kitchen Cashier &amp; Store</h2>
      <p>Enter Cashier / Manager PIN to open Kitchen Dashboard</p>
      <div class="pin-dots" id="pinDots">
        <div class="pin-dot"></div><div class="pin-dot"></div><div class="pin-dot"></div><div class="pin-dot"></div>
      </div>
      <div class="pin-pad">
        <button type="button" class="pin-key" data-digit="1">1</button>
        <button type="button" class="pin-key" data-digit="2">2</button>
        <button type="button" class="pin-key" data-digit="3">3</button>
        <button type="button" class="pin-key" data-digit="4">4</button>
        <button type="button" class="pin-key" data-digit="5">5</button>
        <button type="button" class="pin-key" data-digit="6">6</button>
        <button type="button" class="pin-key" data-digit="7">7</button>
        <button type="button" class="pin-key" data-digit="8">8</button>
        <button type="button" class="pin-key" data-digit="9">9</button>
        <button type="button" class="pin-key" id="pinClear" style="font-size:0.8rem;">CLEAR</button>
        <button type="button" class="pin-key" data-digit="0">0</button>
        <button type="button" class="pin-key" id="pinBack">⌫</button>
      </div>
      <div class="pin-err" id="pinErr"></div>
    </div>
  </div>

  <!-- TOP NAVIGATION -->
  <header class="topbar no-print">
    <div class="brand">
      <div class="brand-icon">🍳</div>
      <div>
        <h1>Kelvin Cameo Kitchen POS</h1>
        <span id="roleLabel">Cashier &amp; Store Management &bull; RC 1513032</span>
      </div>
    </div>

    <div class="nav-tabs">
      <button type="button" class="tab-btn active" data-tab="pos">🍽️ POS &amp; Orders</button>
      <button type="button" class="tab-btn" data-tab="orders">🧾 Edit Orders</button>
      <button type="button" class="tab-btn breakfast-btn" id="btnOpenBreakfastModal">☕ Free Breakfast</button>
      <button type="button" class="tab-btn" data-tab="menu">✏️ Menu &amp; Prices</button>
      <button type="button" class="tab-btn" data-tab="rawstock">🔒 Private Raw Stock <span class="badge-count" id="navLowStockBadge" style="display:none;">0</span></button>
      <button type="button" class="tab-btn" data-tab="report">📄 Reports</button>
    </div>
  </header>

  <main class="main-wrap">

    <!-- ==================================================================
         TAB 1: POS & MANUAL ORDERS
         ================================================================== -->
    <section id="tab-pos">
      <div class="pos-grid">
        <!-- LEFT: Manual Order Bar + Menu Grid -->
        <div>
          <!-- Quick Manual Custom Order Bar -->
          <div class="manual-bar">
            <div class="manual-bar-title">
              <span>⚡ Quick Manual / Custom Order (Set Any Food Name &amp; Price)</span>
              <span style="font-size:0.72rem; color:#64748b; font-weight:600;">Add directly into current order cart</span>
            </div>
            <div class="manual-form">
              <input type="text" id="manualItemName" class="input" placeholder="e.g. Special Catfish & Yam / Custom Plate">
              <input type="number" id="manualItemPrice" class="input" placeholder="Price (₦)" min="0" step="100">
              <input type="number" id="manualItemQty" class="input" value="1" min="1">
              <button type="button" class="btn btn-primary" id="btnAddManualItem">+ Add</button>
            </div>
          </div>

          <!-- Search & Category Filter -->
          <div class="card">
            <div class="filter-row">
              <input type="text" id="menuSearchInput" class="input" placeholder="🔍 Search dishes or foodstuffs..." style="max-width:260px;">
              <button type="button" class="cat-pill active" data-cat="all">All</button>
              <button type="button" class="cat-pill" data-cat="grills">Grills &amp; Proteins</button>
              <button type="button" class="cat-pill" data-cat="mains">Rice &amp; Mains</button>
              <button type="button" class="cat-pill" data-cat="soups">Soups &amp; Swallows</button>
              <button type="button" class="cat-pill" data-cat="breakfast">Breakfast</button>
              <button type="button" class="cat-pill" data-cat="sides">Sides &amp; Extras</button>
            </div>

            <div class="menu-grid" id="posMenuGrid">
              <div style="color:var(--muted); font-size:0.85rem;">Loading kitchen menu...</div>
            </div>
          </div>
        </div>

        <!-- RIGHT: Cashier Cart -->
        <aside class="card cart-panel">
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <h3 style="font-family:'Outfit',sans-serif; font-size:1.1rem; color:var(--navy);">🧾 Current Order Cart</h3>
            <button type="button" class="btn btn-outline btn-sm" id="btnClearCart">Clear</button>
          </div>

          <div class="cart-items" id="cartItemsList">
            <div style="text-align:center; padding:1.5rem 0.5rem; color:var(--muted); font-size:0.84rem;">
              Tap any dish on the left or add a manual custom item above.
            </div>
          </div>

          <div class="cart-total-box">
            <span>Order Total (<em id="cartCountLbl">0 items</em>)</span>
            <strong id="cartTotalDisplay">₦0</strong>
          </div>

          <div class="form-grid-2">
            <div>
              <label class="field-label">Guest / Customer</label>
              <input type="text" id="orderCustomer" class="input" placeholder="Walk-in Guest">
            </div>
            <div>
              <label class="field-label">Room / Table No.</label>
              <input type="text" id="orderRoom" class="input" placeholder="e.g. Room 405 / T3">
            </div>
          </div>

          <div class="form-grid-2">
            <div>
              <label class="field-label">Payment Method</label>
              <select id="orderPaymentMethod" class="select">
                <option value="pos">💳 POS Card</option>
                <option value="cash">💵 Cash</option>
                <option value="transfer">🏦 Bank Transfer</option>
                <option value="room">🛏️ Charge to Room</option>
                <option value="complimentary">☕ Free Complimentary (₦0)</option>
              </select>
            </div>
            <div>
              <label class="field-label">Cashier Name</label>
              <input type="text" id="orderStaffName" class="input" value="Kitchen Cashier">
            </div>
          </div>

          <button type="button" class="btn btn-green" id="btnSubmitOrder" style="width:100%; padding:0.8rem; font-size:0.95rem; margin-top:0.35rem;">
            ✅ Complete Order &amp; Issue Receipt
          </button>

          <!-- Today's Quick Stats -->
          <div style="margin-top:1rem; padding-top:0.85rem; border-top:1px solid var(--border); display:grid; grid-template-columns:1fr 1fr; gap:0.5rem; font-size:0.78rem;">
            <div style="background:#f8fafc; padding:0.55rem; border-radius:8px;">
              <div style="color:var(--muted);">Shift Sales</div>
              <strong id="shiftSalesMini" style="color:var(--navy); font-size:0.95rem;">₦0</strong>
            </div>
            <div style="background:#f8fafc; padding:0.55rem; border-radius:8px;">
              <div style="color:var(--muted);">Orders Today</div>
              <strong id="shiftOrdersMini" style="color:var(--navy); font-size:0.95rem;">0</strong>
            </div>
          </div>
        </aside>
      </div>
    </section>

    <!-- ==================================================================
         TAB 2: MENU & PRICE EDITOR (Add Foodstuffs & Edit Prices)
         ================================================================== -->
    <section id="tab-menu" style="display:none;">
      <div class="card" style="margin-bottom:1.15rem;">
        <h3 style="font-family:'Outfit',sans-serif; font-size:1.1rem; color:var(--navy); margin-bottom:0.85rem;">➕ Add New Foodstuff / Menu Dish</h3>
        <div style="display:grid; grid-template-columns:2fr 1.2fr 1fr 1fr auto; gap:0.6rem; align-items:end;">
          <div>
            <label class="field-label">Food / Dish Name *</label>
            <input type="text" id="newFoodName" class="input" placeholder="e.g. Grilled Tilapia & Chips">
          </div>
          <div>
            <label class="field-label">Category</label>
            <select id="newFoodCat" class="select">
              <option value="grills">Grills &amp; Proteins</option>
              <option value="mains">Rice &amp; Mains</option>
              <option value="soups">Soups &amp; Swallows</option>
              <option value="breakfast">Breakfast</option>
              <option value="sides">Sides &amp; Extras</option>
            </select>
          </div>
          <div>
            <label class="field-label">Price (₦) *</label>
            <input type="number" id="newFoodPrice" class="input" placeholder="4500" min="0" step="100">
          </div>
          <div>
            <label class="field-label">Opening Portions</label>
            <input type="number" id="newFoodStock" class="input" value="20" min="0">
          </div>
          <button type="button" class="btn btn-primary" id="btnAddNewFood">+ Save Dish</button>
        </div>
      </div>

      <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.85rem;">
          <h3 style="font-family:'Outfit',sans-serif; font-size:1.1rem; color:var(--navy);">✏️ Edit Menu Prices &amp; Portions</h3>
          <input type="text" id="editMenuSearch" class="input" placeholder="Search menu item to edit..." style="max-width:260px;">
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Dish / Foodstuff Name</th>
                <th>Category</th>
                <th>Price (₦)</th>
                <th>Portions Available</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="editMenuTableBody">
              <tr><td colspan="5">Loading menu...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ==================================================================
         TAB 3: PRIVATE KITCHEN RAW STOCKS & LOW STOCK STORE
         ================================================================== -->
    <section id="tab-rawstock" style="display:none;">
      <!-- Private Lock Banner -->
      <div id="rawStockLockCard" class="card" style="text-align:center; padding:2.5rem 1.5rem;">
        <div style="font-size:2.4rem; margin-bottom:0.5rem;">🔒</div>
        <h3 style="font-family:'Outfit',sans-serif; font-size:1.25rem; color:var(--navy); margin-bottom:0.4rem;">Private Kitchen Raw Stock &amp; Store Inventory</h3>
        <p style="color:var(--muted); font-size:0.88rem; max-width:460px; margin:0 auto 1.25rem;">
          This section contains private kitchen raw foodstuffs, store quantities, low-stock thresholds, and unit costs. Click below to unlock for storekeeping.
        </p>
        <div style="display:inline-flex; gap:0.5rem; align-items:center; flex-wrap:wrap; justify-content:center;">
          <input type="password" id="rawStorePinInput" class="input" placeholder="Enter Store PIN" style="width:190px; text-align:center; font-weight:700;" maxlength="4">
          <button type="button" class="btn btn-navy" id="btnUnlockRawStore">🔓 Unlock Private Store</button>
        </div>
      </div>

      <!-- Unlocked Private Raw Stock Content -->
      <div id="rawStockContent" style="display:none;">
        <div class="kpi-strip">
          <div class="kpi-box">
            <div class="lbl">Total Raw Stock Items</div>
            <div class="val" id="rawKpiTotal">0</div>
            <div class="sub">Tracked ingredients &amp; supplies</div>
          </div>
          <div class="kpi-box" style="border-color:#fca5a5; background:#fef2f2;">
            <div class="lbl" style="color:var(--red);">⚠️ Low Stock Alerts</div>
            <div class="val" id="rawKpiLow" style="color:var(--red);">0</div>
            <div class="sub">Items at or below reorder level</div>
          </div>
          <div class="kpi-box gold">
            <div class="lbl">Estimated Store Value</div>
            <div class="val" id="rawKpiValue">₦0</div>
            <div class="sub">Current stock × unit cost</div>
          </div>
        </div>

        <!-- Add Raw Stock Item -->
        <div class="card" style="margin-bottom:1.15rem;">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem;">
            <h3 style="font-family:'Outfit',sans-serif; font-size:1.05rem; color:var(--navy);">➕ Add Kitchen Raw Stock Item</h3>
            <button type="button" class="btn btn-outline btn-sm" id="btnLockRawStore">🔒 Lock Store</button>
          </div>
          <div style="display:grid; grid-template-columns:2fr 1.2fr 0.8fr 0.8fr 0.9fr 1fr auto; gap:0.5rem; align-items:end;">
            <div>
              <label class="field-label">Raw Ingredient / Item *</label>
              <input type="text" id="rawName" class="input" placeholder="e.g. Basmati Rice / Cooking Oil">
            </div>
            <div>
              <label class="field-label">Category</label>
              <select id="rawCat" class="select">
                <option value="Grains & Staples">Grains &amp; Staples</option>
                <option value="Proteins & Meat">Proteins &amp; Meat</option>
                <option value="Oils & Condiments">Oils &amp; Condiments</option>
                <option value="Produce & Veggies">Produce &amp; Veggies</option>
                <option value="Breakfast Supplies">Breakfast Supplies</option>
                <option value="Gas & Utilities">Gas &amp; Utilities</option>
              </select>
            </div>
            <div>
              <label class="field-label">Unit</label>
              <input type="text" id="rawUnit" class="input" value="kg" placeholder="kg/bags/pcs">
            </div>
            <div>
              <label class="field-label">Available Qty</label>
              <input type="number" id="rawQty" class="input" value="10" min="0" step="0.5">
            </div>
            <div>
              <label class="field-label">Low Alert ≤</label>
              <input type="number" id="rawMin" class="input" value="3" min="0" step="0.5">
            </div>
            <div>
              <label class="field-label">Unit Cost (₦)</label>
              <input type="number" id="rawCost" class="input" value="0" min="0" step="100">
            </div>
            <button type="button" class="btn btn-primary" id="btnAddRawStock">+ Add</button>
          </div>
        </div>

        <!-- Raw Stock Table -->
        <div class="card">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.65rem; margin-bottom:0.85rem;">
            <div style="display:flex; gap:0.45rem; flex-wrap:wrap;">
              <button type="button" class="cat-pill active" data-rawfilter="all">All Raw Stocks</button>
              <button type="button" class="cat-pill" data-rawfilter="low" style="border-color:#fca5a5; color:var(--red);">⚠️ Low Stocks Only</button>
            </div>
            <input type="text" id="rawSearchInput" class="input" placeholder="Search raw stock..." style="max-width:240px;">
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Raw Stock Item</th>
                  <th>Category</th>
                  <th>Available Qty</th>
                  <th>Low Alert</th>
                  <th>Status</th>
                  <th>Quick Restock / Usage</th>
                  <th>Manage</th>
                </tr>
              </thead>
              <tbody id="rawStockTableBody">
                <tr><td colspan="7">Loading raw stocks...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>

    <!-- ==================================================================
         TAB 4: PRINTABLE KITCHEN REPORTS (DAILY / WEEKLY / MONTHLY)
         ================================================================== -->
    <section id="tab-report" style="display:none;">
      <div class="card no-print" style="margin-bottom:1.15rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
        <div style="display:flex; align-items:center; gap:0.55rem; flex-wrap:wrap;">
          <div style="display:flex; gap:0.35rem;" id="kitchenReportPeriodBtns">
            <button type="button" class="btn btn-outline btn-sm" data-rep-period="daily">📅 Daily</button>
            <button type="button" class="btn btn-outline btn-sm" data-rep-period="weekly">📆 Weekly</button>
            <button type="button" class="btn btn-primary btn-sm" data-rep-period="monthly">🗓️ Monthly</button>
          </div>
          <span id="kitchenReportDateWrap" style="display:none; align-items:center; gap:0.4rem;">
            <label for="kitchenReportDate" id="kitchenReportDateLabel" style="font-size:0.8rem; font-weight:700; color:#475569;">Date:</label>
            <input type="date" id="kitchenReportDate" class="input" style="width:155px;" value="<?php echo esc_attr(current_time('Y-m-d')); ?>">
          </span>
          <span id="kitchenReportMonthWrap" style="display:inline-flex; align-items:center; gap:0.4rem;">
            <label for="kitchenReportMonth" style="font-size:0.8rem; font-weight:700; color:#475569;">Month:</label>
            <input type="month" id="kitchenReportMonth" class="input" style="width:170px;" value="<?php echo esc_attr(current_time('Y-m')); ?>">
          </span>
          <button type="button" class="btn btn-outline btn-sm" id="btnLoadMonthlyReport">↻ Load</button>
        </div>
        <button type="button" class="btn btn-navy" id="btnPrintKitchenReport">🖨️ Print / Save PDF</button>
      </div>

      <div class="report-paper">
        <div class="report-letterhead">
          <div style="display:flex; align-items:center; gap:0.85rem;">
            <img src="<?php echo esc_url($theme_uri . '/assets/icons/metrics-192.png'); ?>" alt="Kelvin Cameo" style="width:52px; height:52px; border-radius:12px; border:2px solid var(--gold-accent);">
            <div>
              <h2 style="font-family:'Outfit',sans-serif; font-size:1.3rem; color:var(--navy);">KELVIN CAMEO RESORT HOTEL &amp; SUITES</h2>
              <p style="font-size:0.76rem; color:var(--muted); margin-top:2px;">RC: 1513032 &bull; Kitchen &amp; Restaurant Financial &amp; Store Report<br>Opposite Technical, Kwamba &amp; Oyus, Suleja, Niger State</p>
            </div>
          </div>
          <div style="text-align:right;">
            <div id="repHeaderTitle" style="font-family:'Outfit',sans-serif; font-size:1.05rem; font-weight:800; color:var(--accent); text-transform:uppercase;">Kitchen Monthly Report</div>
            <div id="repMonthTitle" style="font-size:1rem; font-weight:700; color:var(--navy);">-</div>
            <div id="repGenDate" style="font-size:0.74rem; color:var(--muted);">Generated: -</div>
          </div>
        </div>

        <div class="kpi-strip">
          <div class="kpi-box gold">
            <div class="lbl">Paid Kitchen Revenue</div>
            <div class="val" id="repPaidRev">₦0</div>
            <div class="sub" id="repPaidOrders">0 paid orders</div>
          </div>
          <div class="kpi-box">
            <div class="lbl">Meals / Portions Sold</div>
            <div class="val" id="repPaidItems">0</div>
            <div class="sub" id="repAvgOrder">Avg Order: ₦0</div>
          </div>
          <div class="kpi-box" style="background:#fffbeb; border-color:#fcd34d;">
            <div class="lbl" style="color:#92400e;">☕ Free Comp. Breakfasts</div>
            <div class="val" id="repCompMeals" style="color:#92400e;">0</div>
            <div class="sub" id="repCompOrders">0 rooms served (₦0 billed)</div>
          </div>
          <div class="kpi-box">
            <div class="lbl">Raw Store Alerts</div>
            <div class="val" id="repRawLow" style="color:var(--red);">0 Low</div>
            <div class="sub" id="repRawTotal">of 0 raw items</div>
          </div>
        </div>

        <div class="report-section">
          <h3>💳 Payment Method Summary</h3>
          <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:0.65rem;">
            <div style="background:#f8fafc; padding:0.7rem; border-radius:10px; border:1px solid var(--border);"><div style="font-size:0.74rem; color:var(--muted);">POS Card</div><strong id="repPmPos" style="font-size:1.05rem; color:var(--navy);">₦0</strong></div>
            <div style="background:#f8fafc; padding:0.7rem; border-radius:10px; border:1px solid var(--border);"><div style="font-size:0.74rem; color:var(--muted);">Cash</div><strong id="repPmCash" style="font-size:1.05rem; color:var(--navy);">₦0</strong></div>
            <div style="background:#f8fafc; padding:0.7rem; border-radius:10px; border:1px solid var(--border);"><div style="font-size:0.74rem; color:var(--muted);">Bank Transfer</div><strong id="repPmTransfer" style="font-size:1.05rem; color:var(--navy);">₦0</strong></div>
            <div style="background:#f8fafc; padding:0.7rem; border-radius:10px; border:1px solid var(--border);"><div style="font-size:0.74rem; color:var(--muted);">Charged to Room</div><strong id="repPmRoom" style="font-size:1.05rem; color:var(--navy);">₦0</strong></div>
          </div>
        </div>

        <div class="report-section">
          <h3>🍽️ Top Dishes &amp; Foodstuffs Sold</h3>
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>Dish / Item</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
              <tbody id="repTopDishesBody"><tr><td colspan="4">No paid sales in this month.</td></tr></tbody>
            </table>
          </div>
        </div>

        <div class="report-section">
          <h3>☕ Complimentary Breakfast Log (Hotel Guests — ₦0 Billed)</h3>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Date</th><th>Room</th><th>Guest Name</th><th>Breakfast Served</th><th>Staff</th></tr></thead>
              <tbody id="repCompLogBody"><tr><td colspan="5">No complimentary breakfasts logged in this month.</td></tr></tbody>
            </table>
          </div>
        </div>

        <div class="report-section">
          <h3>⚠️ Kitchen Raw Stock Low-Stock Report</h3>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Raw Ingredient</th><th>Category</th><th>Remaining Qty</th><th>Reorder Level</th></tr></thead>
              <tbody id="repRawLowBody"><tr><td colspan="4">All kitchen raw stocks are above minimum level.</td></tr></tbody>
            </table>
          </div>
        </div>

        <div class="report-section">
          <h3>📅 Daily Kitchen Sales Breakdown</h3>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Date</th><th>Paid Orders</th><th>Free Breakfasts</th><th>Daily Paid Revenue</th></tr></thead>
              <tbody id="repDailyBody"><tr><td colspan="4">No orders in this month.</td></tr></tbody>
            </table>
          </div>
        </div>

        <div class="signoff-grid">
          <div><div class="signoff-line"></div><strong style="font-size:0.82rem; color:var(--navy);">Kitchen Cashier / Chef</strong><div style="font-size:0.74rem; color:var(--muted);">Date &amp; Signature</div></div>
          <div><div class="signoff-line"></div><strong style="font-size:0.82rem; color:var(--navy);">Accounts / Store Audit</strong><div style="font-size:0.74rem; color:var(--muted);">Date &amp; Signature</div></div>
          <div><div class="signoff-line"></div><strong style="font-size:0.82rem; color:var(--navy);">Executive Manager / Director</strong><div style="font-size:0.74rem; color:var(--muted);">Date &amp; Signature</div></div>
        </div>
      </div>
    </section>

    <!-- ==================================================================
         TAB: CASHIER ORDERS HISTORY & EDIT ORDERS
         ================================================================== -->
    <section id="tab-orders" style="display:none;">
      <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
          <div>
            <h3 style="font-family:'Outfit',sans-serif; font-size:1.15rem; color:var(--navy); margin:0;">🧾 Kitchen Orders — View, Edit &amp; Manage</h3>
            <div style="font-size:0.8rem; color:var(--muted); margin-top:2px;">Click <strong>✏️ Edit</strong> on any order to change items, quantities, prices, guest/room, or payment method.</div>
          </div>
          <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
            <input type="month" id="ordersFilterMonth" class="input" style="width:auto;" value="<?php echo esc_attr(current_time('Y-m')); ?>">
            <input type="text" id="ordersSearchInput" class="input" placeholder="🔍 Search receipt, guest, dish..." style="max-width:230px;">
            <button type="button" class="btn btn-outline btn-sm" id="btnReloadOrders">↻ Refresh</button>
          </div>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Date &amp; Receipt</th>
                <th>Guest / Room</th>
                <th>Dishes Ordered</th>
                <th>Method</th>
                <th>Total</th>
                <th style="text-align:right;">Actions</th>
              </tr>
            </thead>
            <tbody id="kitchenOrdersTableBody">
              <tr><td colspan="6" style="text-align:center; padding:1.5rem; color:var(--muted);">Loading kitchen orders...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>

  </main>

  <!-- MODAL: EDIT KITCHEN ORDER -->
  <div class="modal-bg" id="editOrderModal">
    <div class="modal-box" style="max-width:620px; width:96%;">
      <div class="modal-head">
        <h3 id="editOrderModalTitle">✏️ Edit Kitchen Order</h3>
        <button type="button" class="modal-close" onclick="closeModal('editOrderModal')">&times;</button>
      </div>
      <div style="padding:1rem;">
        <input type="hidden" id="editOrderId" value="0">
        <div class="form-grid-2" style="margin-bottom:0.75rem;">
          <div>
            <label class="field-label">Guest / Customer Name</label>
            <input type="text" id="editOrderCustomer" class="input" placeholder="Walk-in Guest">
          </div>
          <div>
            <label class="field-label">Room / Table No.</label>
            <input type="text" id="editOrderRoom" class="input" placeholder="e.g. Room 405">
          </div>
        </div>
        <div style="margin-bottom:0.85rem;">
          <label class="field-label">Payment Method</label>
          <select id="editOrderPayment" class="select" onchange="window.recalcEditOrderTotal()">
            <option value="pos">💳 POS Card</option>
            <option value="cash">💵 Cash</option>
            <option value="transfer">🏦 Bank Transfer</option>
            <option value="room">🛏️ Charge to Room</option>
            <option value="complimentary">☕ Free Complimentary (₦0)</option>
          </select>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
          <label class="field-label" style="margin:0;">Order Items (Edit Name, Price, Qty or Remove)</label>
          <button type="button" class="btn btn-outline btn-sm" onclick="window.addEditOrderRow()">+ Add Dish</button>
        </div>
        <div id="editOrderItemsContainer" style="display:flex; flex-direction:column; gap:0.45rem; max-height:240px; overflow-y:auto; padding:0.5rem; background:#f8fafc; border:1px solid var(--border); border-radius:10px; margin-bottom:0.85rem;"></div>

        <div style="display:flex; justify-content:space-between; align-items:center; padding:0.75rem 0.9rem; background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; margin-bottom:1rem;">
          <span style="font-size:0.85rem; font-weight:700; color:var(--navy);">Updated Order Total</span>
          <strong id="editOrderTotalPreview" style="font-size:1.15rem; color:var(--navy);">₦0</strong>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; flex-wrap:wrap;">
          <button type="button" class="btn btn-outline btn-sm" style="color:var(--red); border-color:#fca5a5;" id="btnVoidOrderInModal">🗑️ Void / Delete Order</button>
          <div style="display:flex; gap:0.5rem;">
            <button type="button" class="btn btn-outline" onclick="closeModal('editOrderModal')">Cancel</button>
            <button type="button" class="btn btn-green" id="btnSaveEditedOrder">💾 Save Order Changes</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL: FREE COMPLIMENTARY BREAKFAST QUICK LOG -->
  <div class="modal-bg" id="breakfastModal">
    <div class="modal-box">
      <div class="modal-head">
        <h3>☕ Log Free Complimentary Breakfast</h3>
        <button type="button" class="modal-close" onclick="closeModal('breakfastModal')">&times;</button>
      </div>
      <p style="font-size:0.82rem; color:var(--muted); margin-bottom:1rem;">
        Logs free hotel guest breakfast at <strong>₦0</strong> so revenue stays accurate while keeping a complete monthly kitchen &amp; room audit record.
      </p>
      <div class="form-grid-2">
        <div>
          <label class="field-label">Room Number *</label>
          <input type="text" id="bfRoom" class="input" placeholder="e.g. 402">
        </div>
        <div>
          <label class="field-label">Guest Name *</label>
          <input type="text" id="bfGuest" class="input" placeholder="e.g. Mr. Sunday">
        </div>
      </div>
      <div style="margin-bottom:0.75rem;">
        <label class="field-label">Breakfast Meal Served *</label>
        <select id="bfPreset" class="select" style="margin-bottom:0.45rem;">
          <option value="Complimentary Breakfast (Tea/Coffee, Bread & Fried Eggs)">Tea/Coffee, Bread &amp; Fried Eggs</option>
          <option value="Complimentary Breakfast (Yam & Egg Sauce + Tea)">Yam &amp; Egg Sauce + Tea</option>
          <option value="Complimentary Breakfast (Plantain & Egg Sauce + Tea)">Plantain &amp; Egg Sauce + Tea</option>
          <option value="Complimentary Breakfast (Indomie & Boiled/Fried Egg)">Indomie &amp; Egg + Tea</option>
          <option value="custom">Custom Breakfast Description...</option>
        </select>
        <input type="text" id="bfCustomDesc" class="input" placeholder="Enter custom breakfast meal..." style="display:none;">
      </div>
      <div class="form-grid-2" style="margin-bottom:1rem;">
        <div>
          <label class="field-label">Number of Guests / Plates</label>
          <input type="number" id="bfQty" class="input" value="1" min="1">
        </div>
        <div>
          <label class="field-label">Logged By (Cashier)</label>
          <input type="text" id="bfStaff" class="input" value="Kitchen Cashier">
        </div>
      </div>
      <button type="button" class="btn btn-primary" id="btnSubmitBreakfast" style="width:100%; padding:0.75rem; background:#d97706;">
        ☕ Record Free Complimentary Breakfast (₦0)
      </button>
    </div>
  </div>

  <!-- MODAL: RECEIPT / KITCHEN DOCKET -->
  <div class="modal-bg" id="receiptModal">
    <div class="modal-box" style="max-width:380px;">
      <div class="modal-head">
        <h3>🧾 Kitchen Order Receipt</h3>
        <button type="button" class="modal-close" onclick="closeModal('receiptModal')">&times;</button>
      </div>
      <div id="receiptContent" style="font-size:0.84rem; line-height:1.55;"></div>
      <div style="display:flex; gap:0.5rem; margin-top:1rem;">
        <button type="button" class="btn btn-navy" style="flex:1;" onclick="window.print()">🖨️ Print</button>
        <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeModal('receiptModal')">Done</button>
      </div>
    </div>
  </div>

  <div id="toast"></div>

  <script>
    const AJAX_URL = <?php echo wp_json_encode($ajax_url); ?>;
    let sessionToken = sessionStorage.getItem('kc_kitchen_token') || '';
    let currentRole  = sessionStorage.getItem('kc_kitchen_role') || '';
    let rawUnlocked  = sessionStorage.getItem('kc_kitchen_raw_unlocked') === '1';

    let products = [];
    let cart = [];
    let activeCat = 'all';
    let rawItems = [];
    let rawFilter = 'all';

    function fmt(n) { return '₦' + Math.round(Number(n) || 0).toLocaleString('en-NG'); }
    function esc(s) { return String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
    function toast(msg, isErr = false) {
      const t = document.getElementById('toast');
      t.textContent = msg;
      t.style.background = isErr ? '#dc2626' : '#09172e';
      t.style.display = 'block';
      clearTimeout(t._tm);
      t._tm = setTimeout(() => { t.style.display = 'none'; }, 3000);
    }
    function openModal(id) { document.getElementById(id).classList.add('open'); }
    function closeModal(id) { document.getElementById(id).classList.remove('open'); }

    // PIN PAD
    let enteredPin = '';
    function updateDots() {
      document.querySelectorAll('#pinDots .pin-dot').forEach((d, i) => d.classList.toggle('filled', i < enteredPin.length));
    }
    function submitPin(pin) {
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_verify_pin');
      fd.append('pin', pin);
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success && res.data.token) {
            sessionToken = res.data.token;
            currentRole  = res.data.role || 'staff';
            sessionStorage.setItem('kc_kitchen_token', sessionToken);
            sessionStorage.setItem('kc_kitchen_role', currentRole);
            document.getElementById('pinOverlay').style.display = 'none';
            document.getElementById('roleLabel').textContent = (currentRole === 'admin' ? '👑 Manager / Admin' : '👤 Kitchen Cashier') + ' • RC 1513032';
            loadPosData();
            loadRawStocks(true);
            toast(res.data.message);
          } else {
            document.getElementById('pinErr').textContent = res.data?.message || 'Invalid PIN';
            enteredPin = '';
            updateDots();
          }
        });
    }

    document.querySelectorAll('.pin-key[data-digit]').forEach(btn => {
      btn.addEventListener('click', () => {
        if (enteredPin.length < 4) {
          enteredPin += btn.getAttribute('data-digit');
          updateDots();
          if (enteredPin.length === 4) submitPin(enteredPin);
        }
      });
    });
    document.getElementById('pinClear').addEventListener('click', () => { enteredPin = ''; updateDots(); });
    document.getElementById('pinBack').addEventListener('click', () => { enteredPin = enteredPin.slice(0, -1); updateDots(); });

    // TABS
    document.querySelectorAll('.tab-btn[data-tab]').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-tab');
        document.querySelectorAll('.tab-btn[data-tab]').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        ['pos', 'orders', 'menu', 'rawstock', 'report'].forEach(t => {
          document.getElementById('tab-' + t).style.display = (t === target) ? 'block' : 'none';
        });
        if (target === 'orders') loadKitchenOrders();
        if (target === 'menu') renderEditMenuTable();
        if (target === 'rawstock') checkRawStoreLock();
        if (target === 'report') loadMonthlyReport();
      });
    });

    // LOAD POS DATA
    function loadPosData() {
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_get_pos_data');
      fd.append('token', sessionToken);
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) {
            if (res.data?.message?.includes('Unauthorized') || res.data?.message?.includes('expired')) {
              sessionStorage.removeItem('kc_kitchen_token');
              document.getElementById('pinOverlay').style.display = 'flex';
            }
            return;
          }
          products = res.data.products || [];
          renderMenuGrid();
          renderEditMenuTable();
          if (res.data.shift) {
            document.getElementById('shiftSalesMini').textContent = fmt(res.data.shift.total_sales || 0);
            document.getElementById('shiftOrdersMini').textContent = res.data.shift.total_orders || 0;
          }
        });
    }

    function renderMenuGrid() {
      const q = (document.getElementById('menuSearchInput').value || '').toLowerCase();
      const filtered = products.filter(p => {
        const catOk = (activeCat === 'all' || p.category === activeCat);
        const qOk = !q || p.name.toLowerCase().includes(q);
        return catOk && qOk;
      });
      const grid = document.getElementById('posMenuGrid');
      if (!filtered.length) {
        grid.innerHTML = '<div style="color:var(--muted); font-size:0.85rem;">No dishes match your search. Use the Manual Order bar above or add a new dish in Menu &amp; Prices.</div>';
        return;
      }
      grid.innerHTML = filtered.map(p => `
        <div class="dish-card" onclick="addCatalogToCart(${p.id})">
          <div>
            <div class="dish-cat">${esc(p.category)}</div>
            <div class="dish-name">${esc(p.name)}</div>
          </div>
          <div class="dish-foot">
            <span class="dish-price">${fmt(p.price)}</span>
            <span class="dish-stock ${Number(p.current_stock) <= 5 ? 'low' : ''}">${p.current_stock} left</span>
          </div>
        </div>
      `).join('');
    }

    document.querySelectorAll('.cat-pill[data-cat]').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.cat-pill[data-cat]').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        activeCat = btn.getAttribute('data-cat');
        renderMenuGrid();
      });
    });
    document.getElementById('menuSearchInput').addEventListener('input', renderMenuGrid);

    // CART LOGIC (supports catalog items + manual items + inline price edit)
    window.addCatalogToCart = function(id) {
      const p = products.find(x => Number(x.id) === Number(id));
      if (!p) return;
      const existing = cart.find(c => !c.is_manual && Number(c.id) === Number(id));
      if (existing) existing.qty++;
      else cart.push({ id: Number(p.id), name: p.name, category: p.category, price: Number(p.price), qty: 1, is_manual: false });
      renderCart();
    };

    document.getElementById('btnAddManualItem').addEventListener('click', () => {
      const name = document.getElementById('manualItemName').value.trim();
      const price = Number(document.getElementById('manualItemPrice').value || 0);
      const qty = Math.max(1, parseInt(document.getElementById('manualItemQty').value || '1', 10));
      if (!name) { toast('Enter a food/item name first.', true); return; }
      cart.push({ id: 0, name, category: 'custom', price: Math.max(0, price), qty, is_manual: true });
      document.getElementById('manualItemName').value = '';
      document.getElementById('manualItemPrice').value = '';
      document.getElementById('manualItemQty').value = '1';
      renderCart();
      toast('Added custom item to order cart.');
    });

    window.changeCartQty = function(idx, delta) {
      if (!cart[idx]) return;
      cart[idx].qty += delta;
      if (cart[idx].qty <= 0) cart.splice(idx, 1);
      renderCart();
    };

    window.changeCartPrice = function(idx, val) {
      if (!cart[idx]) return;
      cart[idx].price = Math.max(0, Number(val) || 0);
      updateCartTotals();
    };

    function updateCartTotals() {
      const isComp = document.getElementById('orderPaymentMethod').value === 'complimentary';
      const totalItems = cart.reduce((s, c) => s + c.qty, 0);
      const totalAmt = isComp ? 0 : cart.reduce((s, c) => s + (c.price * c.qty), 0);
      document.getElementById('cartCountLbl').textContent = `${totalItems} item${totalItems === 1 ? '' : 's'}`;
      document.getElementById('cartTotalDisplay').textContent = isComp ? '₦0 (FREE)' : fmt(totalAmt);
    }

    function renderCart() {
      const el = document.getElementById('cartItemsList');
      if (!cart.length) {
        el.innerHTML = '<div style="text-align:center; padding:1.5rem 0.5rem; color:var(--muted); font-size:0.84rem;">Tap any dish on the left or add a manual custom item above.</div>';
        updateCartTotals();
        return;
      }
      el.innerHTML = cart.map((c, idx) => `
        <div class="cart-row">
          <div class="cart-row-top">
            <span class="cart-row-name">${c.is_manual ? '⚡ ' : ''}${esc(c.name)}</span>
            <button type="button" class="btn btn-danger btn-sm" style="padding:0.15rem 0.45rem;" onclick="changeCartQty(${idx}, -999)">×</button>
          </div>
          <div class="cart-row-controls">
            <div class="qty-box">
              <button type="button" class="qty-btn" onclick="changeCartQty(${idx}, -1)">-</button>
              <strong style="min-width:20px; text-align:center;">${c.qty}</strong>
              <button type="button" class="qty-btn" onclick="changeCartQty(${idx}, 1)">+</button>
            </div>
            <div style="display:flex; align-items:center; gap:0.3rem; font-size:0.78rem; color:var(--muted);">
              ₦<input type="number" class="cart-price-input" value="${c.price}" min="0" step="100" onchange="changeCartPrice(${idx}, this.value)">
            </div>
          </div>
        </div>
      `).join('');
      updateCartTotals();
    }

    document.getElementById('orderPaymentMethod').addEventListener('change', updateCartTotals);
    document.getElementById('btnClearCart').addEventListener('click', () => { cart = []; renderCart(); });

    // SUBMIT ORDER
    document.getElementById('btnSubmitOrder').addEventListener('click', () => {
      if (!cart.length) { toast('Add at least one food item to cart.', true); return; }
      const pm = document.getElementById('orderPaymentMethod').value;
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_create_order');
      fd.append('token', sessionToken);
      fd.append('items', JSON.stringify(cart));
      fd.append('payment_method', pm);
      fd.append('customer_name', document.getElementById('orderCustomer').value.trim() || 'Walk-in Guest');
      fd.append('room_number', document.getElementById('orderRoom').value.trim());
      fd.append('table_number', document.getElementById('orderRoom').value.trim() || 'Restaurant');
      fd.append('staff_name', document.getElementById('orderStaffName').value.trim() || 'Kitchen Cashier');

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) { toast(res.data?.message || 'Failed to save order', true); return; }
          showReceipt(res.data);
          cart = [];
          renderCart();
          document.getElementById('orderCustomer').value = '';
          document.getElementById('orderRoom').value = '';
          loadPosData();
          toast('Order recorded successfully!');
        });
    });

    function showReceipt(d) {
      const isComp = d.payment_method === 'complimentary';
      const rows = (d.items || []).map(i => `<div style="display:flex; justify-content:space-between;"><span>${esc(i.name)} × ${i.qty}</span><strong>${isComp ? 'FREE' : fmt(i.total)}</strong></div>`).join('');
      document.getElementById('receiptContent').innerHTML = `
        <div style="text-align:center; border-bottom:1px dashed #cbd5e1; padding-bottom:0.65rem; margin-bottom:0.65rem;">
          <strong style="font-size:1rem; color:var(--navy);">KELVIN CAMEO RESORT KITCHEN</strong><br>
          <span style="font-size:0.74rem; color:var(--muted);">RC: 1513032 &bull; ${esc(d.receipt_no)}</span><br>
          <span style="font-size:0.74rem; color:var(--muted);">${esc(d.date)}</span>
        </div>
        <div style="margin-bottom:0.65rem; font-size:0.8rem;">
          Guest: <strong>${esc(d.customer_name)}</strong> ${d.room_number ? '&bull; Room: <strong>' + esc(d.room_number) + '</strong>' : ''}<br>
          Payment: <strong style="text-transform:uppercase;">${esc(d.payment_method)}</strong> &bull; Staff: ${esc(d.staff_name)}
        </div>
        <div style="border-top:1px dashed #cbd5e1; border-bottom:1px dashed #cbd5e1; padding:0.55rem 0; margin-bottom:0.65rem;">${rows}</div>
        <div style="display:flex; justify-content:space-between; font-size:1.05rem;">
          <strong>TOTAL</strong>
          <strong style="color:var(--accent);">${isComp ? '₦0 (COMPLIMENTARY)' : fmt(d.total_amount)}</strong>
        </div>
      `;
      openModal('receiptModal');
    }

    // COMPLIMENTARY BREAKFAST QUICK LOG
    document.getElementById('btnOpenBreakfastModal').addEventListener('click', () => openModal('breakfastModal'));
    document.getElementById('bfPreset').addEventListener('change', (e) => {
      document.getElementById('bfCustomDesc').style.display = (e.target.value === 'custom') ? 'block' : 'none';
    });
    document.getElementById('btnSubmitBreakfast').addEventListener('click', () => {
      const room = document.getElementById('bfRoom').value.trim();
      const guest = document.getElementById('bfGuest').value.trim();
      const preset = document.getElementById('bfPreset').value;
      const mealName = (preset === 'custom') ? document.getElementById('bfCustomDesc').value.trim() : preset;
      const qty = Math.max(1, parseInt(document.getElementById('bfQty').value || '1', 10));
      const staff = document.getElementById('bfStaff').value.trim() || 'Kitchen Cashier';

      if (!room || !guest || !mealName) { toast('Please enter Room Number, Guest Name, and Breakfast Meal.', true); return; }

      const fd = new FormData();
      fd.append('action', 'kc_kitchen_create_order');
      fd.append('token', sessionToken);
      fd.append('items', JSON.stringify([{ id: 0, name: mealName, category: 'breakfast', price: 0, qty, is_manual: true }]));
      fd.append('payment_method', 'complimentary');
      fd.append('is_complimentary', '1');
      fd.append('customer_name', guest);
      fd.append('room_number', room);
      fd.append('table_number', 'Complimentary Breakfast');
      fd.append('staff_name', staff);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) { toast(res.data?.message || 'Error logging breakfast', true); return; }
          closeModal('breakfastModal');
          document.getElementById('bfRoom').value = '';
          document.getElementById('bfGuest').value = '';
          document.getElementById('bfQty').value = '1';
          showReceipt(res.data);
          loadPosData();
          toast('Complimentary breakfast logged (₦0)!');
        });
    });

    // MENU & PRICE EDITOR
    document.getElementById('btnAddNewFood').addEventListener('click', () => {
      const name = document.getElementById('newFoodName').value.trim();
      const cat = document.getElementById('newFoodCat').value;
      const price = document.getElementById('newFoodPrice').value;
      const stock = document.getElementById('newFoodStock').value;
      if (!name || price === '') { toast('Enter food name and price.', true); return; }

      const fd = new FormData();
      fd.append('action', 'kc_kitchen_add_product');
      fd.append('token', sessionToken);
      fd.append('name', name);
      fd.append('category', cat);
      fd.append('price', price);
      fd.append('opening_stock', stock);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) { toast(res.data?.message || 'Could not add item', true); return; }
          document.getElementById('newFoodName').value = '';
          document.getElementById('newFoodPrice').value = '';
          toast(res.data.message);
          loadPosData();
        });
    });

    function renderEditMenuTable() {
      const q = (document.getElementById('editMenuSearch').value || '').toLowerCase();
      const list = products.filter(p => !q || p.name.toLowerCase().includes(q));
      const tbody = document.getElementById('editMenuTableBody');
      if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="5">No dishes found.</td></tr>';
        return;
      }
      tbody.innerHTML = list.map(p => `
        <tr>
          <td><input type="text" class="input" id="ed_name_${p.id}" value="${esc(p.name)}"></td>
          <td>
            <select class="select" id="ed_cat_${p.id}">
              ${['grills','mains','soups','breakfast','sides'].map(c => `<option value="${c}" ${p.category === c ? 'selected' : ''}>${c}</option>`).join('')}
            </select>
          </td>
          <td><input type="number" class="input" id="ed_price_${p.id}" value="${p.price}" min="0" step="100" style="width:110px;"></td>
          <td><input type="number" class="input" id="ed_stock_${p.id}" value="${p.current_stock}" min="0" style="width:85px;"></td>
          <td style="white-space:nowrap;">
            <button type="button" class="btn btn-green btn-sm" onclick="saveMenuEdit(${p.id})">Save</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="deleteMenuItem(${p.id}, '${esc(p.name)}')">Del</button>
          </td>
        </tr>
      `).join('');
    }
    document.getElementById('editMenuSearch').addEventListener('input', renderEditMenuTable);

    window.saveMenuEdit = function(id) {
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_admin_edit_product');
      fd.append('token', sessionToken);
      fd.append('product_id', id);
      fd.append('name', document.getElementById('ed_name_' + id).value.trim());
      fd.append('category', document.getElementById('ed_cat_' + id).value);
      fd.append('price', document.getElementById('ed_price_' + id).value);
      fd.append('current_stock', document.getElementById('ed_stock_' + id).value);
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) { toast(res.data?.message || 'Save failed', true); return; }
          toast(res.data.message);
          loadPosData();
        });
    };

    window.deleteMenuItem = function(id, name) {
      if (!confirm('Remove "' + name + '" from Kitchen Menu?')) return;
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_delete_product');
      fd.append('token', sessionToken);
      fd.append('product_id', id);
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) { toast(res.data.message); loadPosData(); }
        });
    };

    // PRIVATE RAW STOCKS & LOW STOCK STORE
    function checkRawStoreLock() {
      document.getElementById('rawStockLockCard').style.display = rawUnlocked ? 'none' : 'block';
      document.getElementById('rawStockContent').style.display = rawUnlocked ? 'block' : 'none';
      if (rawUnlocked) loadRawStocks();
    }

    document.getElementById('btnUnlockRawStore').addEventListener('click', () => {
      const p = document.getElementById('rawStorePinInput').value.trim();
      if (p === '1122' || p === '5957' || p === '1613') {
        rawUnlocked = true;
        sessionStorage.setItem('kc_kitchen_raw_unlocked', '1');
        document.getElementById('rawStorePinInput').value = '';
        checkRawStoreLock();
        toast('Private Kitchen Raw Stock Store unlocked.');
      } else {
        toast('Invalid Store PIN.', true);
      }
    });
    document.getElementById('btnLockRawStore').addEventListener('click', () => {
      rawUnlocked = false;
      sessionStorage.removeItem('kc_kitchen_raw_unlocked');
      checkRawStoreLock();
    });

    function loadRawStocks(silent = false) {
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_get_raw_stocks');
      fd.append('token', sessionToken);
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) return;
          rawItems = res.data.items || [];
          const lowCount = res.data.low_stock_count || 0;
          const badge = document.getElementById('navLowStockBadge');
          badge.textContent = lowCount;
          badge.style.display = lowCount > 0 ? 'inline-block' : 'none';
          if (silent && !rawUnlocked) return;
          document.getElementById('rawKpiTotal').textContent = res.data.total_items || 0;
          document.getElementById('rawKpiLow').textContent = lowCount;
          document.getElementById('rawKpiValue').textContent = fmt(res.data.total_value || 0);
          renderRawStockTable();
        });
    }

    function renderRawStockTable() {
      const q = (document.getElementById('rawSearchInput').value || '').toLowerCase();
      const list = rawItems.filter(r => {
        const fOk = (rawFilter === 'all') || (rawFilter === 'low' && r.is_low);
        const qOk = !q || r.name.toLowerCase().includes(q) || r.category.toLowerCase().includes(q);
        return fOk && qOk;
      });
      const tbody = document.getElementById('rawStockTableBody');
      if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="7">No raw stock items matching filter.</td></tr>';
        return;
      }
      tbody.innerHTML = list.map(r => `
        <tr>
          <td><strong>${esc(r.name)}</strong><br><span style="font-size:0.72rem; color:var(--muted);">Unit Cost: ${fmt(r.unit_cost)} &bull; By: ${esc(r.last_updated_by)}</span></td>
          <td>${esc(r.category)}</td>
          <td><strong>${r.current_qty} ${esc(r.unit)}</strong></td>
          <td>≤ ${r.min_threshold} ${esc(r.unit)}</td>
          <td>${r.is_low ? '<span class="pill pill-low">⚠️ LOW STOCK</span>' : '<span class="pill pill-ok">In Stock</span>'}</td>
          <td style="white-space:nowrap;">
            <button type="button" class="btn btn-outline btn-sm" onclick="adjustRaw(${r.id}, -1)">-1 Used</button>
            <button type="button" class="btn btn-green btn-sm" onclick="adjustRaw(${r.id}, 1)">+1 In</button>
            <button type="button" class="btn btn-green btn-sm" onclick="adjustRaw(${r.id}, 5)">+5</button>
          </td>
          <td><button type="button" class="btn btn-danger btn-sm" onclick="deleteRaw(${r.id}, '${esc(r.name)}')">Del</button></td>
        </tr>
      `).join('');
    }

    document.querySelectorAll('.cat-pill[data-rawfilter]').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.cat-pill[data-rawfilter]').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        rawFilter = btn.getAttribute('data-rawfilter');
        renderRawStockTable();
      });
    });
    document.getElementById('rawSearchInput').addEventListener('input', renderRawStockTable);

    document.getElementById('btnAddRawStock').addEventListener('click', () => {
      const name = document.getElementById('rawName').value.trim();
      if (!name) { toast('Enter raw ingredient name.', true); return; }
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_save_raw_stock');
      fd.append('token', sessionToken);
      fd.append('name', name);
      fd.append('category', document.getElementById('rawCat').value);
      fd.append('unit', document.getElementById('rawUnit').value.trim() || 'kg');
      fd.append('current_qty', document.getElementById('rawQty').value);
      fd.append('min_threshold', document.getElementById('rawMin').value);
      fd.append('unit_cost', document.getElementById('rawCost').value);
      fd.append('staff_name', document.getElementById('orderStaffName').value.trim() || 'Kitchen Store');
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) { toast(res.data?.message || 'Error', true); return; }
          document.getElementById('rawName').value = '';
          toast(res.data.message);
          loadRawStocks();
        });
    });

    window.adjustRaw = function(id, delta) {
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_adjust_raw_stock');
      fd.append('token', sessionToken);
      fd.append('id', id);
      fd.append('delta', delta);
      fd.append('staff_name', document.getElementById('orderStaffName').value.trim() || 'Kitchen Store');
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => { if (res.success) { toast(res.data.message); loadRawStocks(); } });
    };

    window.deleteRaw = function(id, name) {
      if (!confirm('Remove "' + name + '" from Private Raw Stock?')) return;
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_delete_raw_stock');
      fd.append('token', sessionToken);
      fd.append('id', id);
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => { if (res.success) { toast(res.data.message); loadRawStocks(); } });
    };

    // DAILY / WEEKLY / MONTHLY REPORT
    let activeReportPeriod = 'monthly';

    function loadMonthlyReport() {
      const month = document.getElementById('kitchenReportMonth').value;
      const date  = document.getElementById('kitchenReportDate').value;
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_get_monthly_report');
      fd.append('token', sessionToken);
      fd.append('period', activeReportPeriod);
      fd.append('date', date);
      fd.append('month', month);
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) return;
          const d = res.data;
          const hdrEl = document.getElementById('repHeaderTitle');
          if (hdrEl) hdrEl.textContent = d.report_title || 'Kitchen Report';
          document.getElementById('repMonthTitle').textContent = d.month_label;
          document.getElementById('repGenDate').textContent = 'Generated: ' + d.generated_at;
          document.getElementById('repPaidRev').textContent = fmt(d.paid_revenue);
          document.getElementById('repPaidOrders').textContent = `${d.paid_orders} paid orders`;
          document.getElementById('repPaidItems').textContent = d.paid_items;
          document.getElementById('repAvgOrder').textContent = 'Avg Order: ' + fmt(d.avg_order_value);
          document.getElementById('repCompMeals').textContent = d.complimentary_meals;
          document.getElementById('repCompOrders').textContent = `${d.complimentary_orders} rooms served (₦0 billed)`;
          document.getElementById('repRawLow').textContent = `${d.raw_stock_summary.low_stock_count} Low`;
          document.getElementById('repRawTotal').textContent = `of ${d.raw_stock_summary.total_items} raw items`;

          document.getElementById('repPmPos').textContent = fmt(d.payment_totals.pos);
          document.getElementById('repPmCash').textContent = fmt(d.payment_totals.cash);
          document.getElementById('repPmTransfer').textContent = fmt(d.payment_totals.transfer);
          document.getElementById('repPmRoom').textContent = fmt(d.payment_totals.room);

          document.getElementById('repTopDishesBody').innerHTML = (d.top_dishes && d.top_dishes.length)
            ? d.top_dishes.map((x, i) => `<tr><td>${i + 1}</td><td><strong>${esc(x.name)}</strong></td><td>${x.qty}</td><td><strong>${fmt(x.revenue)}</strong></td></tr>`).join('')
            : '<tr><td colspan="4">No paid sales in this month.</td></tr>';

          document.getElementById('repCompLogBody').innerHTML = (d.complimentary_log && d.complimentary_log.length)
            ? d.complimentary_log.map(c => `<tr><td>${esc(c.date)}</td><td><strong>${esc(c.room)}</strong></td><td>${esc(c.guest)}</td><td>${esc(c.items)}</td><td>${esc(c.staff)}</td></tr>`).join('')
            : '<tr><td colspan="5">No complimentary breakfasts logged in this month.</td></tr>';

          document.getElementById('repRawLowBody').innerHTML = (d.raw_stock_summary.low_items && d.raw_stock_summary.low_items.length)
            ? d.raw_stock_summary.low_items.map(r => `<tr><td><strong>${esc(r.name)}</strong></td><td>${esc(r.category)}</td><td style="color:var(--red); font-weight:700;">${r.current_qty} ${esc(r.unit)}</td><td>≤ ${r.min_threshold} ${esc(r.unit)}</td></tr>`).join('')
            : '<tr><td colspan="4" style="color:var(--green); font-weight:600;">All kitchen raw stocks are well stocked.</td></tr>';

          document.getElementById('repDailyBody').innerHTML = (d.daily_breakdown && d.daily_breakdown.length)
            ? d.daily_breakdown.map(day => `<tr><td><strong>${esc(day.date)}</strong></td><td>${day.paid_orders}</td><td>${day.comp_orders}</td><td><strong>${fmt(day.revenue)}</strong></td></tr>`).join('')
            : '<tr><td colspan="4">No orders in this month.</td></tr>';
        });
    }

    document.querySelectorAll('#kitchenReportPeriodBtns [data-rep-period]').forEach(btn => {
      btn.addEventListener('click', () => {
        activeReportPeriod = btn.getAttribute('data-rep-period');
        document.querySelectorAll('#kitchenReportPeriodBtns [data-rep-period]').forEach(b => {
          b.className = (b === btn) ? 'btn btn-primary btn-sm' : 'btn btn-outline btn-sm';
        });
        const dateWrap  = document.getElementById('kitchenReportDateWrap');
        const dateLbl   = document.getElementById('kitchenReportDateLabel');
        const monthWrap = document.getElementById('kitchenReportMonthWrap');
        if (activeReportPeriod === 'monthly') {
          dateWrap.style.display  = 'none';
          monthWrap.style.display = 'inline-flex';
        } else {
          dateWrap.style.display  = 'inline-flex';
          monthWrap.style.display = 'none';
          dateLbl.textContent = activeReportPeriod === 'weekly' ? 'Week Ending:' : 'Date:';
        }
        loadMonthlyReport();
      });
    });

    document.getElementById('btnLoadMonthlyReport').addEventListener('click', loadMonthlyReport);
    document.getElementById('kitchenReportMonth').addEventListener('change', loadMonthlyReport);
    document.getElementById('kitchenReportDate').addEventListener('change', loadMonthlyReport);
    document.getElementById('btnPrintKitchenReport').addEventListener('click', () => window.print());

    // ==================================================================
    // CASHIER ORDER HISTORY & EDIT ORDERS
    // ==================================================================
    let kitchenOrdersCache = [];
    let editingOrderItems = [];

    function loadKitchenOrders() {
      const month = document.getElementById('ordersFilterMonth').value;
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_get_orders');
      fd.append('token', sessionToken);
      fd.append('month', month);
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) { toast(res.data?.message || 'Failed to load orders', true); return; }
          kitchenOrdersCache = res.data.orders || [];
          renderKitchenOrdersTable();
        });
    }

    function renderKitchenOrdersTable() {
      const tbody = document.getElementById('kitchenOrdersTableBody');
      if (!tbody) return;
      const q = (document.getElementById('ordersSearchInput').value || '').trim().toLowerCase();
      const list = kitchenOrdersCache.filter(o => {
        if (!q) return true;
        const itemsTxt = (o.items || []).map(i => i.name).join(' ');
        return `${o.receipt_no} ${o.customer_name} ${o.room_number} ${o.payment_method} ${itemsTxt}`.toLowerCase().includes(q);
      });

      if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:1.5rem; color:var(--muted);">No kitchen orders found for this month.</td></tr>';
        return;
      }

      tbody.innerHTML = list.map(o => {
        const itemsSummary = (o.items || []).map(i => `${esc(i.name)} ×${i.qty}`).join(', ');
        const pmBadge = o.payment_method === 'complimentary'
          ? '<span style="background:#fef3c7; color:#92400e; padding:2px 8px; border-radius:999px; font-size:0.72rem; font-weight:700;">FREE COMP</span>'
          : `<span style="background:#f1f5f9; color:var(--navy); padding:2px 8px; border-radius:999px; font-size:0.72rem; font-weight:700; text-transform:uppercase;">${esc(o.payment_method)}</span>`;
        return `
          <tr>
            <td><strong>${esc(o.receipt_no)}</strong><div style="font-size:0.73rem; color:var(--muted);">${esc((o.created_at || '').slice(0, 16))}</div></td>
            <td><strong>${esc(o.customer_name || 'Walk-in Guest')}</strong>${o.room_number ? `<div style="font-size:0.73rem; color:var(--muted);">${esc(o.room_number)}</div>` : ''}</td>
            <td style="max-width:290px;">${itemsSummary || '-'}</td>
            <td>${pmBadge}</td>
            <td><strong>${fmt(o.total_amount)}</strong></td>
            <td style="text-align:right; white-space:nowrap;">
              <button type="button" class="btn btn-outline btn-sm" onclick="window.openEditOrderModal(${o.id})">✏️ Edit</button>
              <button type="button" class="btn btn-outline btn-sm" style="color:var(--red);" onclick="window.voidKitchenOrder(${o.id}, '${esc(o.receipt_no)}')">🗑️</button>
            </td>
          </tr>
        `;
      }).join('');
    }

    window.openEditOrderModal = function(orderId) {
      const ord = kitchenOrdersCache.find(o => Number(o.id) === Number(orderId));
      if (!ord) return;
      document.getElementById('editOrderId').value = ord.id;
      document.getElementById('editOrderModalTitle').textContent = '✏️ Edit Order ' + ord.receipt_no;
      document.getElementById('editOrderCustomer').value = ord.customer_name || '';
      document.getElementById('editOrderRoom').value = ord.room_number || '';
      document.getElementById('editOrderPayment').value = ord.payment_method || 'pos';

      editingOrderItems = (ord.items || []).map(it => ({
        id: it.id || 0,
        name: it.name || '',
        price: Number(it.price || 0),
        qty: Math.max(1, Number(it.qty || 1))
      }));
      renderEditOrderRows();
      document.getElementById('editOrderModal').classList.add('open');
    };

    function renderEditOrderRows() {
      const box = document.getElementById('editOrderItemsContainer');
      if (!editingOrderItems.length) {
        box.innerHTML = '<div style="text-align:center; padding:0.75rem; color:var(--muted); font-size:0.8rem;">No items left. Add a dish or click Void / Delete Order below.</div>';
        window.recalcEditOrderTotal();
        return;
      }
      box.innerHTML = editingOrderItems.map((it, idx) => `
        <div style="display:grid; grid-template-columns:2fr 1fr 0.7fr auto; gap:0.4rem; align-items:center;">
          <input type="text" class="input" value="${esc(it.name)}" placeholder="Dish name" oninput="window.updateEditOrderRow(${idx}, 'name', this.value)">
          <input type="number" class="input" value="${it.price}" min="0" step="100" placeholder="Price" oninput="window.updateEditOrderRow(${idx}, 'price', this.value)">
          <input type="number" class="input" value="${it.qty}" min="1" placeholder="Qty" oninput="window.updateEditOrderRow(${idx}, 'qty', this.value)">
          <button type="button" class="btn btn-outline btn-sm" style="color:var(--red); padding:0.4rem 0.55rem;" onclick="window.removeEditOrderRow(${idx})">✕</button>
        </div>
      `).join('');
      window.recalcEditOrderTotal();
    }

    window.addEditOrderRow = function() {
      editingOrderItems.push({ id: 0, name: '', price: 0, qty: 1 });
      renderEditOrderRows();
    };

    window.updateEditOrderRow = function(idx, field, val) {
      if (!editingOrderItems[idx]) return;
      if (field === 'name') editingOrderItems[idx].name = val;
      else if (field === 'price') editingOrderItems[idx].price = Math.max(0, Number(val) || 0);
      else if (field === 'qty') editingOrderItems[idx].qty = Math.max(1, parseInt(val, 10) || 1);
      window.recalcEditOrderTotal();
    };

    window.removeEditOrderRow = function(idx) {
      editingOrderItems.splice(idx, 1);
      renderEditOrderRows();
    };

    window.recalcEditOrderTotal = function() {
      const isComp = document.getElementById('editOrderPayment').value === 'complimentary';
      const total = isComp ? 0 : editingOrderItems.reduce((s, it) => s + (Number(it.price || 0) * Math.max(1, Number(it.qty || 1))), 0);
      document.getElementById('editOrderTotalPreview').textContent = fmt(total);
    };

    document.getElementById('btnSaveEditedOrder').addEventListener('click', () => {
      const orderId = document.getElementById('editOrderId').value;
      const validItems = editingOrderItems.filter(it => (it.name || '').trim() !== '');
      if (!validItems.length) {
        toast('Add at least one dish, or click Void / Delete Order to remove it.', true);
        return;
      }
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_update_order');
      fd.append('token', sessionToken);
      fd.append('order_id', orderId);
      fd.append('customer_name', document.getElementById('editOrderCustomer').value.trim());
      fd.append('room_number', document.getElementById('editOrderRoom').value.trim());
      fd.append('payment_method', document.getElementById('editOrderPayment').value);
      fd.append('items', JSON.stringify(validItems));
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) { toast(res.data?.message || 'Could not update order', true); return; }
          toast(res.data.message);
          closeModal('editOrderModal');
          loadKitchenOrders();
          loadPosData();
        });
    });

    window.voidKitchenOrder = function(orderId, receiptNo) {
      if (!confirm('Void and remove order ' + receiptNo + ' from Kitchen records?')) return;
      const fd = new FormData();
      fd.append('action', 'kc_kitchen_delete_order');
      fd.append('token', sessionToken);
      fd.append('order_id', orderId);
      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (!res.success) { toast(res.data?.message || 'Could not void order', true); return; }
          toast(res.data.message);
          closeModal('editOrderModal');
          loadKitchenOrders();
          loadPosData();
        });
    };

    document.getElementById('btnVoidOrderInModal').addEventListener('click', () => {
      const orderId = document.getElementById('editOrderId').value;
      const title = document.getElementById('editOrderModalTitle').textContent.replace('✏️ Edit Order ', '');
      window.voidKitchenOrder(orderId, title);
    });

    document.getElementById('ordersFilterMonth').addEventListener('change', loadKitchenOrders);
    document.getElementById('ordersSearchInput').addEventListener('input', renderKitchenOrdersTable);
    document.getElementById('btnReloadOrders').addEventListener('click', loadKitchenOrders);

    // INIT
    if (sessionToken) {
      document.getElementById('pinOverlay').style.display = 'none';
      document.getElementById('roleLabel').textContent = (currentRole === 'admin' ? '👑 Manager / Admin' : '👤 Kitchen Cashier') + ' • RC 1513032';
      loadPosData();
      loadRawStocks(true);
    }
  </script>
</body>
</html>
