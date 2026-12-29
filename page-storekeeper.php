<?php
/**
 * Template Name: Storekeeper Inventory & Stock Dashboard
 * Description: Dedicated Storekeeper portal for tracking items brought in, items going out (with collector name & department), items about to finish, items that ran out, and remaining stocks.
 *
 * Official RC: 1513032
 * Staff PINs: 1613, 5957 | Admin PIN: 1122
 *
 * @package Kelvin_Cameo
 */

if (!defined('ABSPATH')) {
    exit;
}

$ajax_url = admin_url('admin-ajax.php');
$nonce    = wp_create_nonce('kc_store_nonce');
$today    = current_time('Y-m-d');
$cur_mon  = current_time('Y-m');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Storekeeper Inventory &amp; Stock Control | Kelvin Cameo Resort (RC 1513032)</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    :root {
      --navy-900: #09172e;
      --navy-800: #112445;
      --gold: #d4af37;
      --gold-dark: #b48a1e;
      --bg: #f1f5f9;
      --card: #ffffff;
      --border: #e2e8f0;
      --text: #0f172a;
      --muted: #64748b;
      --green: #059669;
      --green-bg: #ecfdf5;
      --amber: #d97706;
      --amber-bg: #fffbeb;
      --red: #dc2626;
      --red-bg: #fef2f2;
      --blue: #2563eb;
      --blue-bg: #eff6ff;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
    }

    /* Auth Gate */
    #authGate {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      background: linear-gradient(135deg, #09172e 0%, #152d54 100%);
    }
    .auth-card {
      width: 100%;
      max-width: 410px;
      background: #fff;
      border-radius: 18px;
      padding: 32px 26px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
      text-align: center;
    }
    .auth-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(212, 175, 55, 0.16);
      color: #92400e;
      font-size: 11px;
      font-weight: 800;
      padding: 5px 12px;
      border-radius: 999px;
      text-transform: uppercase;
      letter-spacing: 0.6px;
      margin-bottom: 12px;
    }
    .auth-title { font-size: 22px; font-weight: 900; color: var(--navy-900); margin-bottom: 6px; }
    .auth-sub { font-size: 13px; color: var(--muted); margin-bottom: 22px; }
    .form-group { text-align: left; margin-bottom: 14px; }
    .form-label { display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 5px; }
    .form-control {
      width: 100%;
      padding: 10px 12px;
      border: 1.5px solid #cbd5e1;
      border-radius: 10px;
      font-size: 14px;
      font-family: inherit;
      color: var(--text);
      background: #fff;
      outline: none;
      transition: border-color 0.15s;
    }
    .form-control:focus { border-color: var(--navy-900); }

    /* Buttons */
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      padding: 10px 16px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      border: 1.5px solid transparent;
      font-family: inherit;
      transition: all 0.15s;
    }
    .btn-primary { background: var(--navy-900); color: #fff; }
    .btn-primary:hover { background: var(--navy-800); }
    .btn-gold { background: var(--gold); color: #09172e; }
    .btn-gold:hover { background: #c5a028; }
    .btn-green { background: var(--green); color: #fff; }
    .btn-green:hover { background: #047857; }
    .btn-red { background: var(--red); color: #fff; }
    .btn-red:hover { background: #b91c1c; }
    .btn-outline { background: #fff; color: var(--navy-900); border-color: #cbd5e1; }
    .btn-outline:hover { background: #f8fafc; border-color: var(--navy-900); }
    .btn-sm { padding: 6px 10px; font-size: 12px; border-radius: 8px; }

    /* Top Header */
    #storeApp { display: none; }
    .topbar {
      background: var(--navy-900);
      color: #fff;
      padding: 14px 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
      position: sticky;
      top: 0;
      z-index: 40;
      box-shadow: 0 4px 16px rgba(9, 23, 46, 0.18);
    }
    .brand-title { font-size: 17px; font-weight: 900; letter-spacing: 0.2px; display: flex; align-items: center; gap: 8px; }
    .brand-sub { font-size: 11.5px; color: #cbd5e1; margin-top: 2px; }
    .topbar-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .staff-pill {
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.2);
      padding: 6px 12px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
    }

    /* Container & KPIs */
    .container { max-width: 1320px; margin: 0 auto; padding: 18px 16px 40px; }
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 12px;
      margin-bottom: 18px;
    }
    .kpi-card {
      background: var(--card);
      border: 1.5px solid var(--border);
      border-radius: 14px;
      padding: 16px;
      cursor: pointer;
      transition: transform 0.15s, box-shadow 0.15s;
    }
    .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08); }
    .kpi-label { font-size: 11.5px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: 0.4px; }
    .kpi-value { font-size: 26px; font-weight: 900; color: var(--navy-900); margin: 4px 0 2px; }
    .kpi-sub { font-size: 12px; color: var(--muted); }
    .kpi-green { border-left: 4px solid var(--green); }
    .kpi-blue { border-left: 4px solid var(--blue); }
    .kpi-amber { border-left: 4px solid var(--amber); background: var(--amber-bg); }
    .kpi-red { border-left: 4px solid var(--red); background: var(--red-bg); }
    .kpi-navy { border-left: 4px solid var(--navy-900); }

    /* Tabs */
    .tabs-bar {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      margin-bottom: 16px;
      background: #fff;
      padding: 8px;
      border-radius: 14px;
      border: 1px solid var(--border);
    }
    .tab-btn {
      padding: 9px 15px;
      border: none;
      background: transparent;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 700;
      color: var(--muted);
      cursor: pointer;
      font-family: inherit;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .tab-btn.active { background: var(--navy-900); color: #fff; }
    .tab-btn:hover:not(.active) { background: #f1f5f9; color: var(--navy-900); }
    .badge-count {
      font-size: 11px;
      font-weight: 800;
      padding: 2px 7px;
      border-radius: 999px;
      background: #e2e8f0;
      color: #0f172a;
    }
    .badge-red { background: #fee2e2; color: #b91c1c; }
    .badge-amber { background: #fef3c7; color: #b45309; }

    /* Cards & Tables */
    .panel {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 18px;
      margin-bottom: 18px;
    }
    .panel-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
    }
    .panel-title { font-size: 16px; font-weight: 800; color: var(--navy-900); }
    .toolbar {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      align-items: center;
      margin-bottom: 14px;
    }
    .table-wrap { overflow-x: auto; border: 1px solid var(--border); border-radius: 10px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    thead th {
      background: #f8fafc;
      color: var(--navy-900);
      font-weight: 800;
      text-align: left;
      padding: 10px 12px;
      border-bottom: 1px solid var(--border);
      white-space: nowrap;
      font-size: 12px;
    }
    tbody td {
      padding: 10px 12px;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
    }
    tbody tr:hover { background: #f8fafc; }

    /* Status Pills */
    .pill {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 800;
      white-space: nowrap;
    }
    .pill-ok { background: var(--green-bg); color: var(--green); }
    .pill-low { background: var(--amber-bg); color: var(--amber); border: 1px solid #fcd34d; }
    .pill-out { background: var(--red-bg); color: var(--red); border: 1px solid #fca5a5; }
    .pill-in { background: var(--green-bg); color: var(--green); }
    .pill-out-mov { background: var(--blue-bg); color: var(--blue); }

    /* Movement Form Grid */
    .form-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 12px;
      background: #f8fafc;
      padding: 16px;
      border-radius: 12px;
      border: 1px solid var(--border);
      margin-bottom: 16px;
    }

    /* Modal */
    .modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(9, 23, 46, 0.6);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      z-index: 100;
    }
    .modal-card {
      width: 100%;
      max-width: 480px;
      background: #fff;
      border-radius: 16px;
      padding: 22px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.3);
      max-height: 92vh;
      overflow-y: auto;
    }

    /* Toast */
    #toastBox {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 200;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .toast {
      background: var(--navy-900);
      color: #fff;
      padding: 12px 16px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      box-shadow: 0 10px 25px rgba(0,0,0,0.2);
      max-width: 340px;
    }
    .toast-err { background: var(--red); }
    .toast-ok { background: var(--green); }

    /* UNIVERSAL RESPONSIVE FIT (PHONES -> TABLETS -> DESKTOP) */
    html, body { max-width: 100%; overflow-x: clip; }
    .container { width: 100%; padding-bottom: 96px; }
    .card, .kpi-card, .modal-box { min-width: 0; }
    .table-wrap { max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .modal-box { width: min(96vw, 480px); max-width: 96vw; max-height: 92dvh; overflow-y: auto; }
    @media (max-width: 820px) {
      .topbar { flex-wrap: wrap; gap: 10px; padding: 12px 14px; }
      .tabs, .tab-bar { overflow-x: auto; -webkit-overflow-scrolling: touch; flex-wrap: nowrap; }
      .tab-btn { flex-shrink: 0; white-space: nowrap; }
      #stockSearch, #stockCategoryFilter, #stockStatusFilter, #inSearch, #outSearch { max-width: 100% !important; width: 100%; }
      #storeReportPreview [style*="repeat(5,1fr)"] { grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)) !important; }
    }
    @media (max-width: 640px) {
      .container { padding: 12px 10px 96px; }
      .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
      .kpi-value { font-size: 20px; }
      .modal-box [style*="grid-template-columns:1fr 1fr"] { grid-template-columns: 1fr !important; }
    }
    @media (max-width: 380px) {
      .kpi-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

  <!-- PIN AUTH GATE -->
  <div id="authGate">
    <div class="auth-card">
      <div class="auth-badge">📦 Kelvin Cameo Resort &bull; RC 1513032</div>
      <h1 class="auth-title">Storekeeper Portal</h1>
      <p class="auth-sub">Sign in to manage Remaining Stocks, Items Brought In, Items Going Out &amp; Restock Alerts.</p>
      <form onsubmit="KCStore.login(event)">
        <div class="form-group">
          <label class="form-label">Storekeeper / Staff Name</label>
          <input type="text" id="loginStaffName" class="form-control" placeholder="e.g. Musa / Storekeeper" value="Storekeeper" required>
        </div>
        <div class="form-group">
          <label class="form-label">Staff Access PIN</label>
          <input type="password" id="loginPin" class="form-control" inputmode="numeric" placeholder="Enter PIN" required>
        </div>
        <div id="loginError" style="color:var(--red); font-size:12.5px; font-weight:700; margin-bottom:10px; display:none;"></div>
        <button type="submit" class="btn btn-primary" style="width:100%; padding:12px;">🔓 Open Storekeeper Dashboard</button>
      </form>
    </div>
  </div>

  <!-- MAIN STOREKEEPER APP -->
  <div id="storeApp">
    <header class="topbar">
      <div>
        <div class="brand-title">📦 Kelvin Cameo Storekeeper Control</div>
        <div class="brand-sub">Kelvin Cameo Resort Hotel &amp; Suites (RC 1513032) &bull; Central Store Inventory</div>
      </div>
      <div class="topbar-right">
        <select id="periodFilter" class="form-control" style="width:auto; padding:6px 10px; font-size:12.5px;" onchange="KCStore.onPeriodChange()">
          <option value="today">Today</option>
          <option value="week">Last 7 Days</option>
          <option value="month" selected>Monthly View</option>
          <option value="all">All Time</option>
        </select>
        <input type="month" id="monthFilter" class="form-control" style="width:auto; padding:6px 10px; font-size:12.5px;" value="<?php echo esc_attr($cur_mon); ?>" onchange="KCStore.loadDashboard()">
        <span class="staff-pill" id="staffBadge">👤 Storekeeper</span>
        <button type="button" class="btn btn-gold btn-sm" onclick="KCStore.openItemModal()">➕ New Item</button>
        <button type="button" class="btn btn-outline btn-sm" onclick="KCStore.logout()">🔒 Lock</button>
      </div>
    </header>

    <main class="container">
      <!-- TOP KPI CARDS -->
      <div class="kpi-grid">
        <div class="kpi-card kpi-navy" onclick="KCStore.switchTab('stocks')">
          <div class="kpi-label">📦 Remaining Stocks</div>
          <div class="kpi-value" id="kpiTotalItems">0</div>
          <div class="kpi-sub" id="kpiTotalUnits">0 total units in store</div>
        </div>
        <div class="kpi-card kpi-green" onclick="KCStore.switchTab('in')">
          <div class="kpi-label">📥 Items Brought In</div>
          <div class="kpi-value" id="kpiInQty">0</div>
          <div class="kpi-sub" id="kpiInCount">0 deliveries logged</div>
        </div>
        <div class="kpi-card kpi-blue" onclick="KCStore.switchTab('out')">
          <div class="kpi-label">📤 Items Going Out</div>
          <div class="kpi-value" id="kpiOutQty">0</div>
          <div class="kpi-sub" id="kpiOutCount">0 issuances recorded</div>
        </div>
        <div class="kpi-card kpi-amber" onclick="KCStore.switchTab('alerts')">
          <div class="kpi-label">⚠️ About to Finish</div>
          <div class="kpi-value" style="color:var(--amber);" id="kpiLowCount">0</div>
          <div class="kpi-sub">Low stock — reorder soon</div>
        </div>
        <div class="kpi-card kpi-red" onclick="KCStore.switchTab('alerts')">
          <div class="kpi-label">🚨 Ran Out (Finished)</div>
          <div class="kpi-value" style="color:var(--red);" id="kpiOutStockCount">0</div>
          <div class="kpi-sub">0 remaining — urgent restock</div>
        </div>
      </div>

      <!-- NAVIGATION TABS -->
      <div class="tabs-bar">
        <button class="tab-btn active" data-tab="stocks" onclick="KCStore.switchTab('stocks')">📦 Remaining Stocks</button>
        <button class="tab-btn" data-tab="in" onclick="KCStore.switchTab('in')">📥 Items Brought In</button>
        <button class="tab-btn" data-tab="out" onclick="KCStore.switchTab('out')">📤 Items Going Out (Who Collected)</button>
        <button class="tab-btn" data-tab="alerts" onclick="KCStore.switchTab('alerts')">
          ⚠️ About to Finish &amp; 🚨 Ran Out
          <span class="badge-count badge-red" id="tabAlertBadge">0</span>
        </button>
        <button class="tab-btn" data-tab="report" onclick="KCStore.switchTab('report')">🖨️ Printable Store Report</button>
      </div>

      <!-- TAB 1: REMAINING STOCKS -->
      <section id="tab-stocks">
        <div class="panel">
          <div class="panel-header">
            <div class="panel-title">📦 All Store Items &amp; Remaining Stocks</div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button type="button" class="btn btn-green btn-sm" onclick="KCStore.switchTab('in')">📥 Record Brought In</button>
              <button type="button" class="btn btn-primary btn-sm" onclick="KCStore.switchTab('out')">📤 Record Going Out</button>
              <button type="button" class="btn btn-gold btn-sm" onclick="KCStore.openItemModal()">➕ Add New Store Item</button>
            </div>
          </div>

          <div class="toolbar">
            <input type="text" id="stockSearch" class="form-control" style="max-width:280px;" placeholder="🔍 Search item name or category..." oninput="KCStore.renderStocksTable()">
            <select id="stockCategoryFilter" class="form-control" style="max-width:210px;" onchange="KCStore.renderStocksTable()">
              <option value="all">All Categories</option>
              <option value="Kitchen / Foodstuff">Kitchen / Foodstuff</option>
              <option value="Bar / Beverages">Bar / Beverages</option>
              <option value="Housekeeping / Toiletries">Housekeeping / Toiletries</option>
              <option value="Maintenance / Electrical">Maintenance / Electrical</option>
              <option value="Stationery / Office">Stationery / Office</option>
              <option value="General Store">General Store</option>
            </select>
            <select id="stockStatusFilter" class="form-control" style="max-width:190px;" onchange="KCStore.renderStocksTable()">
              <option value="all">All Statuses</option>
              <option value="ok">✅ In Stock</option>
              <option value="low">⚠️ About to Finish</option>
              <option value="out">🚨 Ran Out (0)</option>
            </select>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Item Name</th>
                  <th>Category</th>
                  <th>Remaining Stock</th>
                  <th>Alert Level</th>
                  <th>Total In</th>
                  <th>Total Out</th>
                  <th>Status</th>
                  <th style="text-align:right;">Quick Actions</th>
                </tr>
              </thead>
              <tbody id="stocksTableBody">
                <tr><td colspan="8" style="text-align:center; padding:24px; color:var(--muted);">Loading store inventory...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 2: ITEMS BROUGHT IN -->
      <section id="tab-in" style="display:none;">
        <div class="panel">
          <div class="panel-header">
            <div class="panel-title">📥 Record Item Brought Into Store</div>
            <button type="button" class="btn btn-gold btn-sm" onclick="KCStore.openItemModal()">➕ Item Not Listed? Add New Item</button>
          </div>
          <form onsubmit="KCStore.submitMovement(event, 'in')" class="form-grid">
            <div>
              <label class="form-label">Select Item *</label>
              <select id="inItemId" class="form-control" required></select>
            </div>
            <div>
              <label class="form-label">Quantity Brought In *</label>
              <input type="number" id="inQty" class="form-control" step="0.5" min="0.5" placeholder="e.g. 10" required>
            </div>
            <div>
              <label class="form-label">Brought By / Supplier Name</label>
              <input type="text" id="inPerson" class="form-control" placeholder="e.g. Alhaji Supplier / Procurement">
            </div>
            <div>
              <label class="form-label">Date Brought In *</label>
              <input type="date" id="inDate" class="form-control" value="<?php echo esc_attr($today); ?>" required>
            </div>
            <div>
              <label class="form-label">Notes / Invoice Ref</label>
              <input type="text" id="inNotes" class="form-control" placeholder="Optional note or receipt #">
            </div>
            <div style="display:flex; align-items:flex-end;">
              <button type="submit" class="btn btn-green" style="width:100%;">📥 Save Brought In</button>
            </div>
          </form>

          <div class="panel-header" style="margin-top:8px;">
            <div class="panel-title">History of Items Brought In</div>
            <input type="text" id="inSearch" class="form-control" style="max-width:250px;" placeholder="🔍 Filter by item or supplier..." oninput="KCStore.renderMovementsTables()">
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Item Name</th>
                  <th>Qty Brought In</th>
                  <th>Remaining After</th>
                  <th>Brought By / Supplier</th>
                  <th>Recorded By</th>
                  <th>Notes</th>
                </tr>
              </thead>
              <tbody id="inTableBody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 3: ITEMS GOING OUT (WITH COLLECTOR NAME) -->
      <section id="tab-out" style="display:none;">
        <div class="panel">
          <div class="panel-header">
            <div class="panel-title">📤 Issue Item Going Out of Store</div>
            <span id="outAvailableHint" style="font-size:12.5px; font-weight:700; color:var(--navy-900);"></span>
          </div>
          <form onsubmit="KCStore.submitMovement(event, 'out')" class="form-grid">
            <div>
              <label class="form-label">Select Item *</label>
              <select id="outItemId" class="form-control" onchange="KCStore.updateOutAvailableHint()" required></select>
            </div>
            <div>
              <label class="form-label">Quantity Going Out *</label>
              <input type="number" id="outQty" class="form-control" step="0.5" min="0.5" placeholder="e.g. 2" required>
            </div>
            <div>
              <label class="form-label">Who is Collecting It? (Full Name) *</label>
              <input type="text" id="outPerson" class="form-control" placeholder="e.g. Chef Ibrahim / Blessing" required>
            </div>
            <div>
              <label class="form-label">Department Collecting *</label>
              <select id="outDept" class="form-control" required>
                <option value="Kitchen">Kitchen</option>
                <option value="Bar">Bar</option>
                <option value="Housekeeping">Housekeeping</option>
                <option value="Reception">Reception</option>
                <option value="Laundry">Laundry</option>
                <option value="Maintenance">Maintenance</option>
                <option value="Management">Management</option>
                <option value="General">General</option>
              </select>
            </div>
            <div>
              <label class="form-label">Date Collected *</label>
              <input type="date" id="outDate" class="form-control" value="<?php echo esc_attr($today); ?>" required>
            </div>
            <div>
              <label class="form-label">Purpose / Notes</label>
              <input type="text" id="outNotes" class="form-control" placeholder="e.g. Morning kitchen prep">
            </div>
            <div style="display:flex; align-items:flex-end;">
              <button type="submit" class="btn btn-primary" style="width:100%;">📤 Issue Item Out</button>
            </div>
          </form>

          <div class="panel-header" style="margin-top:8px;">
            <div class="panel-title">History of Items Going Out &amp; Who Collected Them</div>
            <input type="text" id="outSearch" class="form-control" style="max-width:270px;" placeholder="🔍 Filter item, collector, department..." oninput="KCStore.renderMovementsTables()">
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Item Name</th>
                  <th>Qty Taken</th>
                  <th>Remaining After</th>
                  <th>Collected By</th>
                  <th>Department</th>
                  <th>Issued By</th>
                  <th>Notes</th>
                </tr>
              </thead>
              <tbody id="outTableBody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 4: ITEMS ABOUT TO FINISH & ITEMS THAT RAN OUT -->
      <section id="tab-alerts" style="display:none;">
        <div style="display:flex; justify-content:flex-end; margin-bottom:12px;">
          <button type="button" class="btn btn-gold" onclick="KCStore.printRestockList()">🖨️ Print Restock / Purchase Request List</button>
        </div>

        <div class="panel" style="border-left:5px solid var(--red);">
          <div class="panel-header">
            <div class="panel-title" style="color:var(--red);">🚨 Items That Ran Out (0 Remaining — Urgent Restock)</div>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Item Name</th>
                  <th>Category</th>
                  <th>Remaining</th>
                  <th>Reorder Level</th>
                  <th>Total Issued Out</th>
                  <th style="text-align:right;">Action</th>
                </tr>
              </thead>
              <tbody id="ranOutTableBody"></tbody>
            </table>
          </div>
        </div>

        <div class="panel" style="border-left:5px solid var(--amber);">
          <div class="panel-header">
            <div class="panel-title" style="color:var(--amber);">⚠️ Items About to Finish (Low Stock Warning)</div>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Item Name</th>
                  <th>Category</th>
                  <th>Remaining Stock</th>
                  <th>Reorder Level</th>
                  <th>Status</th>
                  <th style="text-align:right;">Action</th>
                </tr>
              </thead>
              <tbody id="aboutToFinishTableBody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 5: PRINTABLE STORE REPORT -->
      <section id="tab-report" style="display:none;">
        <div class="panel">
          <div class="panel-header">
            <div>
              <div class="panel-title">🖨️ Printable Storekeeper Audit Report</div>
              <div style="font-size:12.5px; color:var(--muted);">Includes Remaining Stocks, Items Brought In, Items Going Out (with Collector Names), Low Stock &amp; Ran Out Alerts.</div>
            </div>
            <button type="button" class="btn btn-gold" onclick="KCStore.printFullReport()">🖨️ Print Official Store Report</button>
          </div>
          <div id="storeReportPreview" style="background:#fff; border:1px solid #cbd5e1; border-radius:10px; padding:18px; overflow-x:auto;"></div>
        </div>
      </section>
    </main>
  </div>

  <!-- ADD / EDIT STORE ITEM MODAL -->
  <div class="modal-backdrop" id="itemModal">
    <div class="modal-card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
        <h3 id="itemModalTitle" style="font-size:17px; font-weight:800; color:var(--navy-900);">➕ Add New Store Item</h3>
        <button type="button" class="btn btn-outline btn-sm" onclick="KCStore.closeItemModal()">✕</button>
      </div>
      <form onsubmit="KCStore.saveItem(event)">
        <input type="hidden" id="editItemId" value="0">
        <div class="form-group">
          <label class="form-label">Item Name *</label>
          <input type="text" id="editItemName" class="form-control" placeholder="e.g. Rice (50kg Bag), Toilet Tissue" required>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
          <div class="form-group">
            <label class="form-label">Category *</label>
            <select id="editItemCategory" class="form-control">
              <option value="Kitchen / Foodstuff">Kitchen / Foodstuff</option>
              <option value="Bar / Beverages">Bar / Beverages</option>
              <option value="Housekeeping / Toiletries">Housekeeping / Toiletries</option>
              <option value="Maintenance / Electrical">Maintenance / Electrical</option>
              <option value="Stationery / Office">Stationery / Office</option>
              <option value="General Store">General Store</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Unit *</label>
            <input type="text" id="editItemUnit" class="form-control" placeholder="Bags, Cartons, Pieces, Kg" value="Pieces" required>
          </div>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
          <div class="form-group">
            <label class="form-label">Current / Opening Stock *</label>
            <input type="number" id="editItemQty" class="form-control" step="0.5" min="0" value="0" required>
          </div>
          <div class="form-group">
            <label class="form-label">About-to-Finish Alert Level *</label>
            <input type="number" id="editItemReorder" class="form-control" step="0.5" min="0" value="5" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Notes (Optional)</label>
          <input type="text" id="editItemNotes" class="form-control" placeholder="Storage shelf or supplier note">
        </div>
        <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:16px;">
          <button type="button" class="btn btn-outline" onclick="KCStore.closeItemModal()">Cancel</button>
          <button type="submit" class="btn btn-primary">💾 Save Item</button>
        </div>
      </form>
    </div>
  </div>

  <div id="toastBox"></div>

  <script>
    const KC_STORE_CFG = {
      ajaxUrl: <?php echo wp_json_encode($ajax_url); ?>,
      nonce: <?php echo wp_json_encode($nonce); ?>,
      today: <?php echo wp_json_encode($today); ?>
    };

    const KCStore = {
      pin: '',
      role: '',
      staffName: 'Storekeeper',
      items: [],
      movements: [],
      lowStock: [],
      outOfStock: [],
      summary: {},

      esc: function(str) {
        return String(str == null ? '' : str)
          .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
      },

      fmtNum: function(n) {
        const v = parseFloat(n || 0);
        return Number.isInteger(v) ? String(v) : v.toFixed(1);
      },

      toast: function(msg, type) {
        const box = document.getElementById('toastBox');
        const el = document.createElement('div');
        el.className = 'toast ' + (type === 'err' ? 'toast-err' : (type === 'ok' ? 'toast-ok' : ''));
        el.textContent = msg;
        box.appendChild(el);
        setTimeout(() => el.remove(), 3800);
      },

      post: async function(action, data) {
        const fd = new FormData();
        fd.append('action', action);
        fd.append('nonce', KC_STORE_CFG.nonce);
        fd.append('pin', this.pin);
        fd.append('staff_name', this.staffName);
        Object.keys(data || {}).forEach(k => fd.append(k, data[k]));
        const res = await fetch(KC_STORE_CFG.ajaxUrl, { method: 'POST', body: fd });
        return await res.json();
      },

      init: function() {
        const saved = sessionStorage.getItem('kc_store_session');
        if (saved) {
          try {
            const s = JSON.parse(saved);
            if (s.pin) {
              this.pin = s.pin;
              this.role = s.role || 'storekeeper';
              this.staffName = s.staffName || 'Storekeeper';
              this.enterApp();
            }
          } catch (e) {}
        }
      },

      login: async function(e) {
        e.preventDefault();
        const staff = document.getElementById('loginStaffName').value.trim() || 'Storekeeper';
        const pin = document.getElementById('loginPin').value.trim();
        const err = document.getElementById('loginError');
        err.style.display = 'none';

        this.pin = pin;
        this.staffName = staff;
        try {
          const json = await this.post('kc_store_verify_pin', { pin, staff_name: staff });
          if (!json.success) {
            err.textContent = (json.data && json.data.message) || 'Invalid PIN.';
            err.style.display = 'block';
            return;
          }
          this.role = json.data.role;
          this.staffName = json.data.staff_name;
          sessionStorage.setItem('kc_store_session', JSON.stringify({ pin: this.pin, role: this.role, staffName: this.staffName }));
          this.enterApp();
        } catch (ex) {
          err.textContent = 'Connection error. Please try again.';
          err.style.display = 'block';
        }
      },

      logout: function() {
        sessionStorage.removeItem('kc_store_session');
        this.pin = '';
        document.getElementById('storeApp').style.display = 'none';
        document.getElementById('authGate').style.display = 'flex';
        document.getElementById('loginPin').value = '';
      },

      enterApp: function() {
        document.getElementById('authGate').style.display = 'none';
        document.getElementById('storeApp').style.display = 'block';
        document.getElementById('staffBadge').textContent = '👤 ' + this.staffName;
        this.onPeriodChange();
      },

      onPeriodChange: function() {
        const p = document.getElementById('periodFilter').value;
        document.getElementById('monthFilter').style.display = p === 'month' ? 'inline-block' : 'none';
        this.loadDashboard();
      },

      loadDashboard: async function() {
        const period = document.getElementById('periodFilter').value;
        const month = document.getElementById('monthFilter').value;
        try {
          const json = await this.post('kc_store_get_dashboard', { period, month });
          if (!json.success) {
            this.toast((json.data && json.data.message) || 'Failed to load store data', 'err');
            return;
          }
          const d = json.data;
          this.items = d.items || [];
          this.movements = d.movements || [];
          this.lowStock = d.low_stock || [];
          this.outOfStock = d.out_of_stock || [];
          this.summary = d.summary || {};

          this.renderKPIs();
          this.populateItemSelects();
          this.renderStocksTable();
          this.renderMovementsTables();
          this.renderAlertsTables();
          this.renderReportPreview();
        } catch (ex) {
          this.toast('Error loading store dashboard.', 'err');
        }
      },

      renderKPIs: function() {
        const s = this.summary;
        document.getElementById('kpiTotalItems').textContent = s.total_items || 0;
        document.getElementById('kpiTotalUnits').textContent = `${this.fmtNum(s.total_units || 0)} total units in store`;
        document.getElementById('kpiInQty').textContent = this.fmtNum(s.brought_in_qty || 0);
        document.getElementById('kpiInCount').textContent = `${s.brought_in_count || 0} deliveries logged`;
        document.getElementById('kpiOutQty').textContent = this.fmtNum(s.going_out_qty || 0);
        document.getElementById('kpiOutCount').textContent = `${s.going_out_count || 0} issuances recorded`;
        document.getElementById('kpiLowCount').textContent = s.low_stock_count || 0;
        document.getElementById('kpiOutStockCount').textContent = s.out_stock_count || 0;
        document.getElementById('tabAlertBadge').textContent = (s.low_stock_count || 0) + (s.out_stock_count || 0);
      },

      populateItemSelects: function() {
        const inSel = document.getElementById('inItemId');
        const outSel = document.getElementById('outItemId');
        const prevIn = inSel.value;
        const prevOut = outSel.value;

        const opts = '<option value="">-- Choose Store Item --</option>' + this.items.map(it =>
          `<option value="${it.id}">${this.esc(it.item_name)} (Remaining: ${this.fmtNum(it.current_qty)} ${this.esc(it.unit)})</option>`
        ).join('');
        inSel.innerHTML = opts;
        outSel.innerHTML = opts;
        if (prevIn) inSel.value = prevIn;
        if (prevOut) outSel.value = prevOut;
        this.updateOutAvailableHint();
      },

      updateOutAvailableHint: function() {
        const id = document.getElementById('outItemId').value;
        const hint = document.getElementById('outAvailableHint');
        const item = this.items.find(i => String(i.id) === String(id));
        if (!item) { hint.textContent = ''; return; }
        hint.textContent = `Available in Store: ${this.fmtNum(item.current_qty)} ${item.unit}`;
      },

      switchTab: function(tab) {
        ['stocks', 'in', 'out', 'alerts', 'report'].forEach(t => {
          document.getElementById('tab-' + t).style.display = t === tab ? 'block' : 'none';
        });
        document.querySelectorAll('.tab-btn').forEach(b => {
          b.classList.toggle('active', b.getAttribute('data-tab') === tab);
        });
        if (tab === 'report') this.renderReportPreview();
      },

      quickMove: function(itemId, type) {
        this.switchTab(type);
        const sel = document.getElementById(type === 'in' ? 'inItemId' : 'outItemId');
        if (sel) {
          sel.value = String(itemId);
          if (type === 'out') this.updateOutAvailableHint();
        }
        const qtyInput = document.getElementById(type === 'in' ? 'inQty' : 'outQty');
        if (qtyInput) qtyInput.focus();
      },

      renderStocksTable: function() {
        const q = (document.getElementById('stockSearch').value || '').trim().toLowerCase();
        const cat = document.getElementById('stockCategoryFilter').value;
        const st = document.getElementById('stockStatusFilter').value;

        const filtered = this.items.filter(it => {
          if (cat !== 'all' && it.category !== cat) return false;
          if (st !== 'all' && it.stock_status !== st) return false;
          if (q && !(it.item_name.toLowerCase().includes(q) || it.category.toLowerCase().includes(q))) return false;
          return true;
        });

        const tbody = document.getElementById('stocksTableBody');
        if (!filtered.length) {
          tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:24px; color:var(--muted);">No store items match your filter.</td></tr>';
          return;
        }

        tbody.innerHTML = filtered.map(it => {
          const pill = it.stock_status === 'out'
            ? '<span class="pill pill-out">🚨 Ran Out</span>'
            : (it.stock_status === 'low'
              ? '<span class="pill pill-low">⚠️ About to Finish</span>'
              : '<span class="pill pill-ok">✅ In Stock</span>');
          return `
            <tr>
              <td><strong>${this.esc(it.item_name)}</strong>${it.notes ? `<div style="font-size:11px; color:var(--muted);">${this.esc(it.notes)}</div>` : ''}</td>
              <td>${this.esc(it.category)}</td>
              <td><strong style="font-size:14px; color:${it.stock_status === 'out' ? 'var(--red)' : (it.stock_status === 'low' ? 'var(--amber)' : 'var(--navy-900)')};">${this.fmtNum(it.current_qty)} ${this.esc(it.unit)}</strong></td>
              <td>${this.fmtNum(it.reorder_level)} ${this.esc(it.unit)}</td>
              <td style="color:var(--green); font-weight:700;">+${this.fmtNum(it.total_in)}</td>
              <td style="color:var(--blue); font-weight:700;">-${this.fmtNum(it.total_out)}</td>
              <td>${pill}</td>
              <td style="text-align:right; white-space:nowrap;">
                <button class="btn btn-green btn-sm" onclick="KCStore.quickMove(${it.id}, 'in')">+ In</button>
                <button class="btn btn-primary btn-sm" onclick="KCStore.quickMove(${it.id}, 'out')">− Out</button>
                <button class="btn btn-outline btn-sm" onclick="KCStore.openItemModal(${it.id})">✏️</button>
                <button class="btn btn-outline btn-sm" style="color:var(--red);" onclick="KCStore.deleteItem(${it.id}, '${this.esc(it.item_name)}')">🗑️</button>
              </td>
            </tr>
          `;
        }).join('');
      },

      renderMovementsTables: function() {
        const qIn = (document.getElementById('inSearch').value || '').trim().toLowerCase();
        const qOut = (document.getElementById('outSearch').value || '').trim().toLowerCase();

        const inList = this.movements.filter(m => m.movement_type === 'in' && (!qIn || `${m.item_name} ${m.person_name} ${m.notes}`.toLowerCase().includes(qIn)));
        const outList = this.movements.filter(m => m.movement_type === 'out' && (!qOut || `${m.item_name} ${m.person_name} ${m.department} ${m.notes}`.toLowerCase().includes(qOut)));

        document.getElementById('inTableBody').innerHTML = inList.length
          ? inList.map(m => `
              <tr>
                <td style="white-space:nowrap;">${this.esc(m.movement_date)}</td>
                <td><strong>${this.esc(m.item_name)}</strong></td>
                <td><span class="pill pill-in">+${this.fmtNum(m.qty)} ${this.esc(m.unit)}</span></td>
                <td><strong>${this.fmtNum(m.balance_after)} ${this.esc(m.unit)}</strong></td>
                <td>${this.esc(m.person_name || 'Supplier')}</td>
                <td>${this.esc(m.storekeeper_name)}</td>
                <td>${this.esc(m.notes || '—')}</td>
              </tr>
            `).join('')
          : '<tr><td colspan="7" style="text-align:center; padding:20px; color:var(--muted);">No items brought in recorded for this period.</td></tr>';

        document.getElementById('outTableBody').innerHTML = outList.length
          ? outList.map(m => `
              <tr>
                <td style="white-space:nowrap;">${this.esc(m.movement_date)}</td>
                <td><strong>${this.esc(m.item_name)}</strong></td>
                <td><span class="pill pill-out-mov">−${this.fmtNum(m.qty)} ${this.esc(m.unit)}</span></td>
                <td><strong>${this.fmtNum(m.balance_after)} ${this.esc(m.unit)}</strong></td>
                <td><strong>${this.esc(m.person_name)}</strong></td>
                <td>${this.esc(m.department)}</td>
                <td>${this.esc(m.storekeeper_name)}</td>
                <td>${this.esc(m.notes || '—')}</td>
              </tr>
            `).join('')
          : '<tr><td colspan="8" style="text-align:center; padding:20px; color:var(--muted);">No items going out recorded for this period.</td></tr>';
      },

      renderAlertsTables: function() {
        document.getElementById('ranOutTableBody').innerHTML = this.outOfStock.length
          ? this.outOfStock.map(it => `
              <tr>
                <td><strong>${this.esc(it.item_name)}</strong></td>
                <td>${this.esc(it.category)}</td>
                <td><strong style="color:var(--red);">0 ${this.esc(it.unit)}</strong></td>
                <td>${this.fmtNum(it.reorder_level)} ${this.esc(it.unit)}</td>
                <td>${this.fmtNum(it.total_out)} ${this.esc(it.unit)}</td>
                <td style="text-align:right;"><button class="btn btn-green btn-sm" onclick="KCStore.quickMove(${it.id}, 'in')">📥 Restock (+ In)</button></td>
              </tr>
            `).join('')
          : '<tr><td colspan="6" style="text-align:center; padding:18px; color:var(--green); font-weight:700;">✅ Great! No items have completely run out.</td></tr>';

        document.getElementById('aboutToFinishTableBody').innerHTML = this.lowStock.length
          ? this.lowStock.map(it => `
              <tr>
                <td><strong>${this.esc(it.item_name)}</strong></td>
                <td>${this.esc(it.category)}</td>
                <td><strong style="color:var(--amber);">${this.fmtNum(it.current_qty)} ${this.esc(it.unit)}</strong></td>
                <td>${this.fmtNum(it.reorder_level)} ${this.esc(it.unit)}</td>
                <td><span class="pill pill-low">⚠️ About to Finish</span></td>
                <td style="text-align:right;"><button class="btn btn-green btn-sm" onclick="KCStore.quickMove(${it.id}, 'in')">📥 Restock (+ In)</button></td>
              </tr>
            `).join('')
          : '<tr><td colspan="6" style="text-align:center; padding:18px; color:var(--green); font-weight:700;">✅ No items are currently running low.</td></tr>';
      },

      submitMovement: async function(e, type) {
        e.preventDefault();
        const isIn = type === 'in';
        const payload = {
          movement_type: type,
          item_id: document.getElementById(isIn ? 'inItemId' : 'outItemId').value,
          qty: document.getElementById(isIn ? 'inQty' : 'outQty').value,
          person_name: document.getElementById(isIn ? 'inPerson' : 'outPerson').value.trim(),
          department: isIn ? 'Store' : document.getElementById('outDept').value,
          movement_date: document.getElementById(isIn ? 'inDate' : 'outDate').value,
          notes: document.getElementById(isIn ? 'inNotes' : 'outNotes').value.trim(),
        };

        const json = await this.post('kc_store_record_movement', payload);
        if (!json.success) {
          this.toast((json.data && json.data.message) || 'Could not record stock movement.', 'err');
          return;
        }
        this.toast(json.data.message, 'ok');
        document.getElementById(isIn ? 'inQty' : 'outQty').value = '';
        document.getElementById(isIn ? 'inNotes' : 'outNotes').value = '';
        if (!isIn) document.getElementById('outPerson').value = '';
        await this.loadDashboard();
      },

      openItemModal: function(itemId) {
        const item = itemId ? this.items.find(i => Number(i.id) === Number(itemId)) : null;
        document.getElementById('itemModalTitle').textContent = item ? '✏️ Edit Store Item' : '➕ Add New Store Item';
        document.getElementById('editItemId').value = item ? item.id : '0';
        document.getElementById('editItemName').value = item ? item.item_name : '';
        document.getElementById('editItemCategory').value = item ? item.category : 'Kitchen / Foodstuff';
        document.getElementById('editItemUnit').value = item ? item.unit : 'Pieces';
        document.getElementById('editItemQty').value = item ? item.current_qty : '0';
        document.getElementById('editItemReorder').value = item ? item.reorder_level : '5';
        document.getElementById('editItemNotes').value = item ? (item.notes || '') : '';
        document.getElementById('itemModal').style.display = 'flex';
      },

      closeItemModal: function() {
        document.getElementById('itemModal').style.display = 'none';
      },

      saveItem: async function(e) {
        e.preventDefault();
        const payload = {
          id: document.getElementById('editItemId').value,
          item_name: document.getElementById('editItemName').value.trim(),
          category: document.getElementById('editItemCategory').value,
          unit: document.getElementById('editItemUnit').value.trim() || 'Pieces',
          current_qty: document.getElementById('editItemQty').value,
          reorder_level: document.getElementById('editItemReorder').value,
          notes: document.getElementById('editItemNotes').value.trim(),
        };
        const json = await this.post('kc_store_save_item', payload);
        if (!json.success) {
          this.toast((json.data && json.data.message) || 'Failed to save item.', 'err');
          return;
        }
        this.toast(json.data.message, 'ok');
        this.closeItemModal();
        await this.loadDashboard();
      },

      deleteItem: async function(id, name) {
        if (!confirm(`Remove "${name}" from active store inventory?`)) return;
        const json = await this.post('kc_store_delete_item', { id });
        if (!json.success) {
          this.toast((json.data && json.data.message) || 'Failed to remove item.', 'err');
          return;
        }
        this.toast(json.data.message, 'ok');
        await this.loadDashboard();
      },

      buildFullReportHtml: function() {
        const periodLabel = document.getElementById('periodFilter').selectedOptions[0].text +
          (document.getElementById('periodFilter').value === 'month' ? ' (' + document.getElementById('monthFilter').value + ')' : '');
        const s = this.summary;

        const stockRows = this.items.map((it, idx) => `
          <tr>
            <td style="border:1px solid #cbd5e1; padding:5px; text-align:center;">${idx + 1}</td>
            <td style="border:1px solid #cbd5e1; padding:5px; font-weight:700;">${this.esc(it.item_name)}</td>
            <td style="border:1px solid #cbd5e1; padding:5px;">${this.esc(it.category)}</td>
            <td style="border:1px solid #cbd5e1; padding:5px; text-align:right; font-weight:700;">${this.fmtNum(it.current_qty)} ${this.esc(it.unit)}</td>
            <td style="border:1px solid #cbd5e1; padding:5px; text-align:right;">${this.fmtNum(it.reorder_level)}</td>
            <td style="border:1px solid #cbd5e1; padding:5px; font-weight:700; color:${it.stock_status==='out'?'#dc2626':(it.stock_status==='low'?'#d97706':'#059669')};">
              ${it.stock_status==='out' ? 'RAN OUT' : (it.stock_status==='low' ? 'ABOUT TO FINISH' : 'IN STOCK')}
            </td>
          </tr>
        `).join('');

        const movRows = this.movements.map(m => `
          <tr>
            <td style="border:1px solid #cbd5e1; padding:5px; white-space:nowrap;">${this.esc(m.movement_date)}</td>
            <td style="border:1px solid #cbd5e1; padding:5px; font-weight:700; color:${m.movement_type==='in'?'#059669':'#2563eb'};">${m.movement_type==='in' ? 'BROUGHT IN' : 'GOING OUT'}</td>
            <td style="border:1px solid #cbd5e1; padding:5px;">${this.esc(m.item_name)}</td>
            <td style="border:1px solid #cbd5e1; padding:5px; text-align:right; font-weight:700;">${m.movement_type==='in'?'+':'−'}${this.fmtNum(m.qty)} ${this.esc(m.unit)}</td>
            <td style="border:1px solid #cbd5e1; padding:5px; text-align:right;">${this.fmtNum(m.balance_after)}</td>
            <td style="border:1px solid #cbd5e1; padding:5px;"><strong>${this.esc(m.person_name || '—')}</strong> (${this.esc(m.department)})</td>
            <td style="border:1px solid #cbd5e1; padding:5px;">${this.esc(m.notes || '—')}</td>
          </tr>
        `).join('') || '<tr><td colspan="7" style="border:1px solid #cbd5e1; padding:12px; text-align:center; color:#64748b;">No stock movements recorded in this period.</td></tr>';

        return `
          <div style="font-family:Inter,Arial,sans-serif; color:#0f172a;">
            <div style="display:flex; justify-content:space-between; border-bottom:2px solid #09172e; padding-bottom:10px; margin-bottom:14px;">
              <div>
                <h2 style="margin:0; font-size:18px; color:#09172e;">KELVIN CAMEO RESORT HOTEL &amp; SUITES</h2>
                <div style="font-size:11px; color:#475569;">CAC Reg: <strong>RC 1513032</strong> &bull; Kwamba &amp; Oyus, Suleja, Niger State</div>
              </div>
              <div style="text-align:right;">
                <div style="font-size:13px; font-weight:800; color:#b45309; text-transform:uppercase;">Storekeeper Inventory &amp; Movement Report</div>
                <div style="font-size:11px; color:#475569;">Period: <strong>${this.esc(periodLabel)}</strong> &bull; Printed: <strong>${this.esc(KC_STORE_CFG.today)}</strong></div>
              </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(5,1fr); gap:8px; margin-bottom:16px; font-size:11px;">
              <div style="border:1px solid #cbd5e1; padding:8px; border-radius:6px;"><strong>Total Items</strong><div style="font-size:16px; font-weight:800;">${s.total_items||0}</div></div>
              <div style="border:1px solid #cbd5e1; padding:8px; border-radius:6px;"><strong>Brought In Qty</strong><div style="font-size:16px; font-weight:800; color:#059669;">+${this.fmtNum(s.brought_in_qty||0)}</div></div>
              <div style="border:1px solid #cbd5e1; padding:8px; border-radius:6px;"><strong>Going Out Qty</strong><div style="font-size:16px; font-weight:800; color:#2563eb;">−${this.fmtNum(s.going_out_qty||0)}</div></div>
              <div style="border:1px solid #fcd34d; background:#fffbeb; padding:8px; border-radius:6px;"><strong>About to Finish</strong><div style="font-size:16px; font-weight:800; color:#d97706;">${s.low_stock_count||0}</div></div>
              <div style="border:1px solid #fca5a5; background:#fef2f2; padding:8px; border-radius:6px;"><strong>Ran Out (0)</strong><div style="font-size:16px; font-weight:800; color:#dc2626;">${s.out_stock_count||0}</div></div>
            </div>

            <h3 style="font-size:13px; margin:0 0 6px; color:#09172e;">1. Remaining Stocks Summary</h3>
            <table style="width:100%; border-collapse:collapse; font-size:11px; margin-bottom:16px;">
              <thead><tr style="background:#f1f5f9;">
                <th style="border:1px solid #cbd5e1; padding:6px;">S/N</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Item Name</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Category</th>
                <th style="border:1px solid #cbd5e1; padding:6px; text-align:right;">Remaining Stock</th>
                <th style="border:1px solid #cbd5e1; padding:6px; text-align:right;">Alert Level</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Status</th>
              </tr></thead>
              <tbody>${stockRows}</tbody>
            </table>

            <h3 style="font-size:13px; margin:0 0 6px; color:#09172e;">2. Stock Movements (Items Brought In &amp; Going Out / Collectors)</h3>
            <table style="width:100%; border-collapse:collapse; font-size:11px; margin-bottom:20px;">
              <thead><tr style="background:#f1f5f9;">
                <th style="border:1px solid #cbd5e1; padding:6px;">Date</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Type</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Item Name</th>
                <th style="border:1px solid #cbd5e1; padding:6px; text-align:right;">Qty</th>
                <th style="border:1px solid #cbd5e1; padding:6px; text-align:right;">Balance After</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Collected By / Supplier (Dept)</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Notes</th>
              </tr></thead>
              <tbody>${movRows}</tbody>
            </table>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:28px; margin-top:24px; padding-top:14px; border-top:2px dashed #cbd5e1; font-size:11px;">
              <div>
                <strong>Prepared By (Storekeeper):</strong> ${this.esc(this.staffName)}
                <div style="border-bottom:1px solid #475569; height:26px; margin:8px 0 4px;"></div>
                <div>Signature &amp; Date</div>
              </div>
              <div>
                <strong>Verified By (Hotel Manager / Auditor):</strong>
                <div style="border-bottom:1px solid #475569; height:26px; margin:8px 0 4px;"></div>
                <div>Manager Signature, Date &amp; Stamp</div>
              </div>
            </div>
          </div>
        `;
      },

      renderReportPreview: function() {
        const box = document.getElementById('storeReportPreview');
        if (box) box.innerHTML = this.buildFullReportHtml();
      },

      printFullReport: function() {
        const win = window.open('', '_blank', 'width=1050,height=780');
        if (!win) { this.toast('Popup blocked. Please allow popups to print.', 'err'); return; }
        win.document.write(`<!DOCTYPE html><html><head><title>Storekeeper Report — Kelvin Cameo Resort</title><style>@page{size:A4 landscape;margin:10mm;}body{margin:0;padding:12px;background:#fff;}</style></head><body>${this.buildFullReportHtml()}<script>window.onload=function(){window.print();};<\/script></body></html>`);
        win.document.close();
      },

      printRestockList: function() {
        const urgent = this.outOfStock.concat(this.lowStock);
        const rows = urgent.map((it, i) => `
          <tr>
            <td style="border:1px solid #cbd5e1; padding:6px; text-align:center;">${i + 1}</td>
            <td style="border:1px solid #cbd5e1; padding:6px; font-weight:700;">${this.esc(it.item_name)}</td>
            <td style="border:1px solid #cbd5e1; padding:6px;">${this.esc(it.category)}</td>
            <td style="border:1px solid #cbd5e1; padding:6px; text-align:right; font-weight:700; color:${it.stock_status==='out'?'#dc2626':'#d97706'};">${this.fmtNum(it.current_qty)} ${this.esc(it.unit)}</td>
            <td style="border:1px solid #cbd5e1; padding:6px; text-align:right;">${this.fmtNum(it.reorder_level)} ${this.esc(it.unit)}</td>
            <td style="border:1px solid #cbd5e1; padding:6px; font-weight:700;">${it.stock_status==='out' ? 'RAN OUT (URGENT)' : 'ABOUT TO FINISH'}</td>
            <td style="border:1px solid #cbd5e1; padding:6px; min-width:90px;"></td>
          </tr>
        `).join('') || '<tr><td colspan="7" style="border:1px solid #cbd5e1; padding:14px; text-align:center;">No items require restocking right now.</td></tr>';

        const html = `
          <div style="font-family:Inter,Arial,sans-serif; color:#0f172a;">
            <h2 style="margin:0 0 4px; color:#09172e;">KELVIN CAMEO RESORT HOTEL (RC 1513032)</h2>
            <div style="font-size:12px; font-weight:800; color:#dc2626; margin-bottom:12px;">STORE RESTOCK / PURCHASE REQUEST LIST — Date: ${this.esc(KC_STORE_CFG.today)}</div>
            <table style="width:100%; border-collapse:collapse; font-size:12px;">
              <thead><tr style="background:#f1f5f9;">
                <th style="border:1px solid #cbd5e1; padding:7px;">S/N</th>
                <th style="border:1px solid #cbd5e1; padding:7px;">Item Name</th>
                <th style="border:1px solid #cbd5e1; padding:7px;">Category</th>
                <th style="border:1px solid #cbd5e1; padding:7px; text-align:right;">Remaining</th>
                <th style="border:1px solid #cbd5e1; padding:7px; text-align:right;">Min Level</th>
                <th style="border:1px solid #cbd5e1; padding:7px;">Priority</th>
                <th style="border:1px solid #cbd5e1; padding:7px;">Qty to Buy</th>
              </tr></thead>
              <tbody>${rows}</tbody>
            </table>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:30px; margin-top:28px; font-size:12px;">
              <div><strong>Requested By (Storekeeper):</strong> ${this.esc(this.staffName)}<div style="border-bottom:1px solid #334155; height:28px; margin-top:8px;"></div></div>
              <div><strong>Approved By (Manager / Director):</strong><div style="border-bottom:1px solid #334155; height:28px; margin-top:8px;"></div></div>
            </div>
          </div>
        `;
        const win = window.open('', '_blank', 'width=960,height=720');
        if (!win) { this.toast('Popup blocked. Please allow popups to print.', 'err'); return; }
        win.document.write(`<!DOCTYPE html><html><head><title>Store Restock List — Kelvin Cameo</title><style>@page{size:A4 portrait;margin:12mm;}body{margin:0;padding:12px;background:#fff;}</style></head><body>${html}<script>window.onload=function(){window.print();};<\/script></body></html>`);
        win.document.close();
      }
    };

    document.addEventListener('DOMContentLoaded', () => KCStore.init());
  </script>
  <?php if (function_exists('kc_render_staff_assistant')) kc_render_staff_assistant('storekeeper'); ?>
</body>
</html>
