<?php
/**
 * Template Name: Executive Manager Metrics (/metrics)
 * Description: Live executive summary dashboard showing rooms booked, occupancy, drinks sold, kitchen sales, and revenue metrics.
 *
 * Registration: RC 1513032
 */

if (!defined('ABSPATH')) {
    exit;
}

$ajax_url = admin_url('admin-ajax.php');
$is_wp_admin = is_user_logged_in() && current_user_can('manage_options');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#09172e">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="KC Metrics">
  <link rel="manifest" href="<?php echo esc_url(home_url('/metrics/?kc_metrics_manifest=1')); ?>">
  <link rel="apple-touch-icon" href="<?php echo esc_url(get_template_directory_uri() . '/assets/icons/metrics-192.png'); ?>">
  <link rel="icon" type="image/png" href="<?php echo esc_url(get_template_directory_uri() . '/assets/icons/metrics-192.png'); ?>">
  <title>Executive Metrics Dashboard | Kelvin Cameo Resort (RC 1513032)</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-deep: #f1f5f9;
      --bg-card: #ffffff;
      --bg-card-soft: #f8fafc;
      --border: #e2e8f0;
      --gold: #b45309;
      --gold-accent: #d4af37;
      --gold-soft: rgba(212, 175, 55, 0.14);
      --text-main: #0f172a;
      --text-muted: #64748b;
      --navy: #09172e;
      --green: #15803d;
      --blue: #0284c7;
      --orange: #ea580c;
      --red: #dc2626;
      --radius: 14px;
    }

    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      background: var(--bg-deep);
      color: var(--text-main);
      min-height: 100vh;
    }

    /* PIN GATE */
    #metricsPinOverlay {
      position: fixed;
      inset: 0;
      background: rgba(241, 245, 249, 0.94);
      backdrop-filter: blur(12px);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      padding: 1rem;
    }
    .pin-box {
      width: 100%;
      max-width: 380px;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 20px;
      padding: 2rem 1.75rem;
      text-align: center;
      box-shadow: 0 20px 50px rgba(15, 23, 42, 0.12);
    }
    .pin-box h2 {
      font-family: 'Outfit', sans-serif;
      margin: 0 0 0.4rem;
      font-size: 1.4rem;
      color: var(--navy);
    }
    .pin-box p {
      margin: 0 0 1.25rem;
      font-size: 0.85rem;
      color: var(--text-muted);
    }
    .pin-dots {
      display: flex;
      justify-content: center;
      gap: 0.75rem;
      margin-bottom: 1.25rem;
    }
    .pin-dot {
      width: 14px;
      height: 14px;
      border-radius: 50%;
      border: 2px solid #cbd5e1;
      transition: all 0.15s ease;
    }
    .pin-dot.filled {
      background: var(--navy);
      border-color: var(--navy);
      box-shadow: 0 0 10px rgba(9, 23, 46, 0.25);
    }
    .pin-pad {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 0.65rem;
    }
    .pin-key {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      color: var(--navy);
      font-size: 1.15rem;
      font-weight: 700;
      padding: 0.9rem 0;
      border-radius: 12px;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .pin-key:hover { background: #fef3c7; border-color: #f59e0b; }
    .pin-err {
      color: var(--red);
      font-size: 0.8rem;
      min-height: 1.2rem;
      margin-top: 0.75rem;
      font-weight: 600;
    }

    /* LAYOUT */
    .wrap {
      max-width: 1320px;
      margin: 0 auto;
      padding: 1.5rem 1.25rem 3rem;
    }

    .topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
      padding-bottom: 1.25rem;
      border-bottom: 1px solid var(--border);
      margin-bottom: 1.5rem;
    }
    .brand-title {
      display: flex;
      align-items: center;
      gap: 0.85rem;
    }
    .brand-badge {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      background: linear-gradient(135deg, #09172e, #1e3a8a);
      color: #fde047;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 1.25rem;
      flex-shrink: 0;
      box-shadow: 0 6px 14px rgba(9, 23, 46, 0.18);
    }
    .brand-title h1 {
      font-family: 'Outfit', sans-serif;
      font-size: 1.45rem;
      margin: 0;
      line-height: 1.2;
      color: var(--navy);
    }
    .brand-title span {
      font-size: 0.8rem;
      color: var(--text-muted);
    }

    .controls {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.5rem;
    }
    .period-btn {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      color: #475569;
      padding: 0.5rem 0.9rem;
      border-radius: 999px;
      font-size: 0.82rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .period-btn:hover { background: #f8fafc; border-color: #94a3b8; }
    .period-btn.active {
      background: var(--navy);
      color: #ffffff;
      border-color: var(--navy);
      font-weight: 700;
    }
    .nav-pill {
      text-decoration: none;
      background: #e0f2fe;
      border: 1px solid #bae6fd;
      color: #0369a1;
      padding: 0.5rem 0.85rem;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 600;
    }
    .nav-pill:hover { background: #bae6fd; }

    /* KPI GRID */
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 1rem;
      margin-bottom: 1.5rem;
    }
    .kpi-card {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 1.25rem;
      position: relative;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .kpi-card.highlight {
      border-color: rgba(212, 175, 55, 0.7);
      background: linear-gradient(145deg, #fffbeb 0%, #ffffff 70%);
    }
    .kpi-label {
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--text-muted);
      font-weight: 700;
      margin-bottom: 0.45rem;
    }
    .kpi-value {
      font-family: 'Outfit', sans-serif;
      font-size: 1.85rem;
      font-weight: 800;
      color: var(--navy);
      margin-bottom: 0.35rem;
    }
    .kpi-sub {
      font-size: 0.82rem;
      color: var(--text-muted);
      line-height: 1.45;
    }
    .kpi-sub strong { color: #0f172a; }

    /* PANELS */
    .panels-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 1rem;
      margin-bottom: 1.5rem;
    }
    .panel {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 1.25rem;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .panel-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 1rem;
      padding-bottom: 0.65rem;
      border-bottom: 1px solid var(--border);
      gap: 0.5rem;
      flex-wrap: wrap;
    }
    .panel-head h3 {
      margin: 0;
      font-family: 'Outfit', sans-serif;
      font-size: 1.05rem;
      color: var(--navy);
    }
    .tag {
      font-size: 0.72rem;
      font-weight: 700;
      padding: 0.2rem 0.55rem;
      border-radius: 999px;
      background: #f1f5f9;
      color: #475569;
    }
    .tag.warn { background: #fee2e2; color: #b91c1c; }
    .tag.ok { background: #dcfce7; color: #15803d; }

    .stat-list {
      display: flex;
      flex-direction: column;
      gap: 0.55rem;
    }
    .stat-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.88rem;
      padding: 0.5rem 0.75rem;
      background: #f8fafc;
      border: 1px solid #f1f5f9;
      border-radius: 8px;
    }
    .stat-row span { color: #475569; }
    .stat-row strong { color: var(--navy); font-weight: 700; }

    /* TABLES */
    .tables-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
      gap: 1rem;
    }
    @media (max-width: 520px) {
      .tables-grid { grid-template-columns: 1fr; }
    }
    .table-wrap { overflow-x: auto; }
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.83rem;
    }
    th, td {
      text-align: left;
      padding: 0.65rem 0.5rem;
      border-bottom: 1px solid var(--border);
    }
    th {
      color: var(--text-muted);
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }
    .status-pill {
      display: inline-block;
      padding: 0.15rem 0.55rem;
      border-radius: 999px;
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: capitalize;
    }
    .st-checked_in { background: #dcfce7; color: #15803d; }
    .st-reserved { background: #ffedd5; color: #c2410c; }
    .st-checked_out { background: #f1f5f9; color: #475569; }
    .st-cancelled { background: #fee2e2; color: #b91c1c; }
  </style>
</head>
<body>

  <?php if (!$is_wp_admin): ?>
  <!-- Manager PIN Lock -->
  <div id="metricsPinOverlay">
    <div class="pin-box">
      <h2>📊 Manager Metrics</h2>
      <p>Enter Manager PIN to view live resort summary</p>
      <div class="pin-dots" id="metricsPinDots">
        <div class="pin-dot"></div>
        <div class="pin-dot"></div>
        <div class="pin-dot"></div>
        <div class="pin-dot"></div>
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
        <button type="button" class="pin-key" id="pinBack" style="font-size:0.9rem;">⌫</button>
      </div>
      <div class="pin-err" id="metricsPinErr"></div>
    </div>
  </div>
  <?php endif; ?>

  <div class="wrap">
    <header class="topbar">
      <div class="brand-title">
        <div class="brand-badge">KC</div>
        <div>
          <h1>Executive Manager Metrics</h1>
          <span id="metaUpdated">Loading live data... &bull; RC 1513032</span>
        </div>
      </div>

      <div class="controls">
        <button type="button" class="period-btn active" data-period="today">Today</button>
        <button type="button" class="period-btn" data-period="yesterday">Yesterday</button>
        <button type="button" class="period-btn" data-period="7d">7 Days</button>
        <button type="button" class="period-btn" data-period="30d">This Month</button>
        <button type="button" class="period-btn" data-period="all">All Time</button>
        <button type="button" class="period-btn" id="btnRefreshMetrics" title="Refresh">↻ Refresh</button>
        <button type="button" class="period-btn" id="btnInstallMetricsPwa" style="display:none; background:#fef3c7; border-color:#f59e0b; color:#92400e;">📲 Install App</button>
        <a href="<?php echo esc_url(home_url('/reception/')); ?>" class="nav-pill">Reception</a>
        <a href="<?php echo esc_url(home_url('/bar/')); ?>" class="nav-pill">Bar POS</a>
        <a href="<?php echo esc_url(home_url('/kitchen/')); ?>" class="nav-pill">Kitchen</a>
      </div>
    </header>

    <!-- TOP 4 KPI CARDS -->
    <section class="kpi-grid">
      <div class="kpi-card highlight">
        <div class="kpi-label">Total Revenue Collected</div>
        <div class="kpi-value" id="kpiGrandTotal">₦0</div>
        <div class="kpi-sub" id="kpiPeriodLabel">Today</div>
      </div>

      <div class="kpi-card">
        <div class="kpi-label">Rooms Booked &amp; Occupancy</div>
        <div class="kpi-value" id="kpiBookingsCount">0 Bookings</div>
        <div class="kpi-sub">
          <strong id="kpiOccupiedRooms">0 / 0</strong> rooms occupied &bull; Collected: <strong id="kpiHotelCollected">₦0</strong>
        </div>
      </div>

      <div class="kpi-card">
        <div class="kpi-label">Drinks Sold Total</div>
        <div class="kpi-value" id="kpiDrinksSold">0 Bottles</div>
        <div class="kpi-sub">
          <strong id="kpiBarOrders">0</strong> orders &bull; Bar Sales: <strong id="kpiBarRevenue">₦0</strong>
        </div>
      </div>

      <div class="kpi-card">
        <div class="kpi-label">Kitchen &amp; Food Sold</div>
        <div class="kpi-value" id="kpiKitchenSold">0 Items</div>
        <div class="kpi-sub">
          <strong id="kpiKitchenOrders">0</strong> orders &bull; Kitchen Sales: <strong id="kpiKitchenRevenue">₦0</strong>
        </div>
      </div>
    </section>

    <!-- DEPARTMENT BREAKDOWN -->
    <section class="panels-grid">
      <!-- Hotel Summary -->
      <div class="panel">
        <div class="panel-head">
          <h3>🏨 Hotel &amp; Rooms Summary</h3>
          <span class="tag" id="tagPendingTransfers">0 Pending Transfers</span>
        </div>
        <div class="stat-list">
          <div class="stat-row"><span>Available Rooms Now</span><strong id="statAvailRooms">0</strong></div>
          <div class="stat-row"><span>Occupied / Checked-In</span><strong id="statOccRooms">0</strong></div>
          <div class="stat-row"><span>Reserved (Booked Ahead)</span><strong id="statResRooms">0</strong></div>
          <div class="stat-row"><span>Checked-Out (In Period)</span><strong id="statCheckedOut">0</strong></div>
          <div class="stat-row"><span>Total Room Billed</span><strong id="statHotelBilled">₦0</strong></div>
          <div class="stat-row"><span>Outstanding Balance Due</span><strong id="statHotelBalance" style="color:#c2410c;">₦0</strong></div>
        </div>
      </div>

      <!-- Bar Summary (Previous Day) -->
      <div class="panel">
        <div class="panel-head">
          <h3>🍾 Bar Summary <span id="barPrevDateLabel" style="font-size:0.78rem; color:var(--gold); font-weight:600;">(Previous Day)</span></h3>
          <span class="tag ok" id="tagBarOrders">0 Orders</span>
        </div>
        <div class="stat-list" style="margin-bottom:1rem;">
          <div class="stat-row"><span>Drinks Sold (Previous Day)</span><strong id="barPrevDrinks">0 Drinks</strong></div>
          <div class="stat-row"><span>Bar Sales Total (Previous Day)</span><strong id="barPrevTotal" style="color:var(--gold);">₦0</strong></div>
          <div class="stat-row"><span>POS Card</span><strong id="barPos">₦0</strong></div>
          <div class="stat-row"><span>Cash</span><strong id="barCash">₦0</strong></div>
          <div class="stat-row"><span>Bank Transfer</span><strong id="barTransfer">₦0</strong></div>
          <div class="stat-row"><span>Charged to Room</span><strong id="barRoom">₦0</strong></div>
        </div>
        <div style="font-size:0.75rem; text-transform:uppercase; color:var(--text-muted); font-weight:700; margin-bottom:0.5rem;">Top Selling Drinks (Previous Day)</div>
        <div class="stat-list" id="topDrinksList">
          <div class="stat-row"><span>No drink sales yesterday</span><strong>-</strong></div>
        </div>
      </div>

      <!-- Kitchen & Stock Alerts -->
      <div class="panel">
        <div class="panel-head">
          <h3>🍽️ Kitchen &amp; Low Stock Alerts</h3>
          <span class="tag warn" id="tagLowStockCount">0 Low Stock</span>
        </div>
        <div class="stat-list" style="margin-bottom:1rem;">
          <div class="stat-row"><span>Kitchen POS / Cash / Transfer</span><strong id="kitchenPayments">₦0</strong></div>
          <div class="stat-row"><span>Kitchen Charged to Room</span><strong id="kitchenRoom">₦0</strong></div>
        </div>
        <div style="font-size:0.75rem; text-transform:uppercase; color:var(--text-muted); font-weight:700; margin-bottom:0.5rem;">Bar Low Stock (≤ 5 Left)</div>
        <div class="stat-list" id="lowStockList">
          <div class="stat-row"><span>All bar items stocked</span><strong style="color:var(--green);">OK</strong></div>
        </div>
      </div>
    </section>

    <!-- RECENT ACTIVITY TABLES -->
    <section class="tables-grid">
      <div class="panel">
        <div class="panel-head">
          <h3>🛏️ Latest Room Bookings</h3>
          <span class="tag">Last 6</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Guest</th>
                <th>Room</th>
                <th>Status</th>
                <th>Total / Paid</th>
              </tr>
            </thead>
            <tbody id="recentBookingsBody">
              <tr><td colspan="4" style="color:var(--text-muted);">Loading...</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <h3>🧾 Latest Bar Sales</h3>
          <span class="tag">Last 6</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Receipt</th>
                <th>Drinks</th>
                <th>Method</th>
                <th>Amount</th>
              </tr>
            </thead>
            <tbody id="recentBarBody">
              <tr><td colspan="4" style="color:var(--text-muted);">Loading...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </div>

  <script>
    (function() {
      const AJAX_URL = <?php echo wp_json_encode($ajax_url); ?>;
      const IS_WP_ADMIN = <?php echo $is_wp_admin ? 'true' : 'false'; ?>;
      let sessionToken = sessionStorage.getItem('kc_metrics_token') || '';
      let currentPeriod = 'today';
      let enteredPin = '';

      function fmtMoney(n) {
        const val = Math.round(Number(n) || 0);
        return '₦' + val.toLocaleString('en-NG');
      }

      function esc(str) {
        return String(str || '').replace(/[&<>"']/g, s => ({
          '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[s]));
      }

      function updateDots() {
        const dots = document.querySelectorAll('#metricsPinDots .pin-dot');
        dots.forEach((d, i) => d.classList.toggle('filled', i < enteredPin.length));
      }

      function verifyPin(pin) {
        const fd = new FormData();
        fd.append('action', 'kc_metrics_verify_pin');
        fd.append('pin', pin);
        fetch(AJAX_URL, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success && res.data && res.data.token) {
              sessionToken = res.data.token;
              sessionStorage.setItem('kc_metrics_token', sessionToken);
              const overlay = document.getElementById('metricsPinOverlay');
              if (overlay) overlay.style.display = 'none';
              loadMetrics();
            } else {
              document.getElementById('metricsPinErr').textContent = res.data?.message || 'Invalid PIN';
              enteredPin = '';
              updateDots();
            }
          })
          .catch(() => {
            document.getElementById('metricsPinErr').textContent = 'Connection error. Please retry.';
            enteredPin = '';
            updateDots();
          });
      }

      function initPinPad() {
        const overlay = document.getElementById('metricsPinOverlay');
        if (!overlay) return;
        if (sessionToken) {
          overlay.style.display = 'none';
          loadMetrics();
          return;
        }
        document.querySelectorAll('.pin-key[data-digit]').forEach(btn => {
          btn.addEventListener('click', () => {
            if (enteredPin.length < 4) {
              enteredPin += btn.getAttribute('data-digit');
              updateDots();
              if (enteredPin.length === 4) verifyPin(enteredPin);
            }
          });
        });
        document.getElementById('pinClear').addEventListener('click', () => {
          enteredPin = '';
          updateDots();
        });
        document.getElementById('pinBack').addEventListener('click', () => {
          enteredPin = enteredPin.slice(0, -1);
          updateDots();
        });
      }

      function loadMetrics() {
        const url = `${AJAX_URL}?action=kc_metrics_get_summary&period=${encodeURIComponent(currentPeriod)}&token=${encodeURIComponent(sessionToken)}`;
        fetch(url)
          .then(r => r.json())
          .then(res => {
            if (!res.success) {
              if (res.data && res.data.message && res.data.message.includes('Unauthorized') && !IS_WP_ADMIN) {
                sessionStorage.removeItem('kc_metrics_token');
                sessionToken = '';
                const overlay = document.getElementById('metricsPinOverlay');
                if (overlay) overlay.style.display = 'flex';
              }
              return;
            }
            const d = res.data;
            document.getElementById('metaUpdated').textContent = `Updated: ${d.generated_at} • RC 1513032`;
            document.getElementById('kpiGrandTotal').textContent = fmtMoney(d.grand_revenue);
            document.getElementById('kpiPeriodLabel').textContent = d.period_label;

            // Hotel KPIs
            document.getElementById('kpiBookingsCount').textContent = `${d.hotel.bookings_count} Bookings`;
            document.getElementById('kpiOccupiedRooms').textContent = `${d.hotel.occupied_rooms} / ${d.hotel.total_rooms}`;
            document.getElementById('kpiHotelCollected').textContent = fmtMoney(d.hotel.total_collected);

            document.getElementById('statAvailRooms').textContent = d.hotel.available_rooms;
            document.getElementById('statOccRooms').textContent = d.hotel.occupied_rooms;
            document.getElementById('statResRooms').textContent = d.hotel.reserved_rooms;
            document.getElementById('statCheckedOut').textContent = d.hotel.checked_out_count;
            document.getElementById('statHotelBilled').textContent = fmtMoney(d.hotel.total_billed);
            document.getElementById('statHotelBalance').textContent = fmtMoney(d.hotel.balance_due);

            const pt = document.getElementById('tagPendingTransfers');
            pt.textContent = `${d.hotel.pending_transfers} Pending Transfers`;
            pt.className = d.hotel.pending_transfers > 0 ? 'tag warn' : 'tag ok';

            // Bar KPIs (Top card uses selected period; Bar Summary panel shows Previous Day)
            document.getElementById('kpiDrinksSold').textContent = `${d.bar.drinks_sold} Drinks`;
            document.getElementById('kpiBarOrders').textContent = d.bar.orders_count;
            document.getElementById('kpiBarRevenue').textContent = fmtMoney(d.bar.total_revenue);

            const bp = d.bar_previous_day || d.bar;
            document.getElementById('barPrevDateLabel').textContent = `(${bp.date_label || 'Previous Day'})`;
            document.getElementById('tagBarOrders').textContent = `${bp.orders_count} Orders`;
            document.getElementById('barPrevDrinks').textContent = `${bp.drinks_sold} Drinks`;
            document.getElementById('barPrevTotal').textContent = fmtMoney(bp.total_revenue);
            document.getElementById('barPos').textContent = fmtMoney(bp.pos_sales);
            document.getElementById('barCash').textContent = fmtMoney(bp.cash_sales);
            document.getElementById('barTransfer').textContent = fmtMoney(bp.transfer_sales);
            document.getElementById('barRoom').textContent = fmtMoney(bp.room_sales);

            const topDrinksEl = document.getElementById('topDrinksList');
            if (bp.top_drinks && bp.top_drinks.length) {
              topDrinksEl.innerHTML = bp.top_drinks.map(item =>
                `<div class="stat-row"><span>${esc(item.name)}</span><strong>${item.qty} sold (${fmtMoney(item.amount)})</strong></div>`
              ).join('');
            } else {
              topDrinksEl.innerHTML = '<div class="stat-row"><span>No drink sales recorded for previous day</span><strong>-</strong></div>';
            }

            // Kitchen & Low stock
            document.getElementById('kpiKitchenSold').textContent = `${d.kitchen.items_sold} Items`;
            document.getElementById('kpiKitchenOrders').textContent = d.kitchen.orders_count;
            document.getElementById('kpiKitchenRevenue').textContent = fmtMoney(d.kitchen.total_revenue);
            document.getElementById('kitchenPayments').textContent = fmtMoney(d.kitchen.pos_sales + d.kitchen.cash_sales + d.kitchen.transfer_sales);
            document.getElementById('kitchenRoom').textContent = fmtMoney(d.kitchen.room_sales);

            const lowCount = d.bar.low_stock ? d.bar.low_stock.length : 0;
            const lowTag = document.getElementById('tagLowStockCount');
            lowTag.textContent = `${lowCount} Low Stock`;
            lowTag.className = lowCount > 0 ? 'tag warn' : 'tag ok';

            const lowEl = document.getElementById('lowStockList');
            if (lowCount > 0) {
              lowEl.innerHTML = d.bar.low_stock.map(p =>
                `<div class="stat-row"><span>${esc(p.name)}</span><strong style="color:#dc2626;">${p.current_stock} left</strong></div>`
              ).join('');
            } else {
              lowEl.innerHTML = '<div class="stat-row"><span>All bar items stocked</span><strong style="color:var(--green);">OK</strong></div>';
            }

            // Recent Bookings
            const rbEl = document.getElementById('recentBookingsBody');
            if (d.hotel.recent_bookings && d.hotel.recent_bookings.length) {
              rbEl.innerHTML = d.hotel.recent_bookings.map(b => `
                <tr>
                  <td><strong>${esc(b.guest_name)}</strong><br><span style="color:var(--text-muted); font-size:0.73rem;">${esc(b.booking_ref)}</span></td>
                  <td>${esc(b.room_number)}<br><span style="color:var(--text-muted); font-size:0.73rem;">${esc(b.room_type)}</span></td>
                  <td><span class="status-pill st-${esc(b.booking_status)}">${esc(b.booking_status.replace('_',' '))}</span></td>
                  <td><strong>${fmtMoney(b.total_amount)}</strong><br><span style="color:#15803d; font-size:0.73rem;">Paid: ${fmtMoney(b.amount_paid)}</span></td>
                </tr>
              `).join('');
            } else {
              rbEl.innerHTML = '<tr><td colspan="4" style="color:var(--text-muted);">No bookings recorded yet.</td></tr>';
            }

            // Recent Bar Sales
            const rbarEl = document.getElementById('recentBarBody');
            if (d.bar.recent_orders && d.bar.recent_orders.length) {
              rbarEl.innerHTML = d.bar.recent_orders.map(o => `
                <tr>
                  <td><strong>${esc(o.receipt_no)}</strong><br><span style="color:var(--text-muted); font-size:0.73rem;">${esc(o.staff_name)}</span></td>
                  <td>${o.total_items} item(s)</td>
                  <td style="text-transform:uppercase;">${esc(o.payment_method)}</td>
                  <td><strong>${fmtMoney(o.total_amount)}</strong></td>
                </tr>
              `).join('');
            } else {
              rbarEl.innerHTML = '<tr><td colspan="4" style="color:var(--text-muted);">No bar orders recorded yet.</td></tr>';
            }
          });
      }

      document.querySelectorAll('.period-btn[data-period]').forEach(btn => {
        btn.addEventListener('click', () => {
          document.querySelectorAll('.period-btn[data-period]').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          currentPeriod = btn.getAttribute('data-period');
          loadMetrics();
        });
      });

      document.getElementById('btnRefreshMetrics').addEventListener('click', loadMetrics);

      if (IS_WP_ADMIN) {
        loadMetrics();
      } else {
        initPinPad();
      }

      // PWA Service Worker & Install Prompt for /metrics/
      if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/metrics/?kc_metrics_sw=1', { scope: '/metrics/' }).catch(() => {});
      }
      let deferredPrompt = null;
      const installBtn = document.getElementById('btnInstallMetricsPwa');
      window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        if (installBtn) installBtn.style.display = 'inline-block';
      });
      if (installBtn) {
        installBtn.addEventListener('click', async () => {
          if (!deferredPrompt) return;
          deferredPrompt.prompt();
          await deferredPrompt.userChoice;
          deferredPrompt = null;
          installBtn.style.display = 'none';
        });
      }
    })();
  </script>
</body>
</html>
