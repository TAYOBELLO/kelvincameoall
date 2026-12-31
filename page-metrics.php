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
  <meta name="theme-color" content="#0284c7">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="KC Manager">
  <link rel="manifest" href="<?php echo esc_url(home_url('/metrics/?kc_metrics_manifest=1')); ?>">
  <link rel="apple-touch-icon" href="<?php echo esc_url(get_template_directory_uri() . '/assets/icons/metrics-192.png'); ?>">
  <link rel="icon" type="image/png" href="<?php echo esc_url(get_template_directory_uri() . '/assets/icons/metrics-192.png'); ?>">
  <title>Manager Master Dashboard | Kelvin Cameo Resort (RC 1613032)</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-deep: #f0f9ff;
      --bg-card: #ffffff;
      --bg-card-soft: #f8fafc;
      --border: #dbeafe;
      --border-soft: #e2e8f0;
      --sky-dark: #0284c7;
      --sky-main: #0ea5e9;
      --sky-light: #38bdf8;
      --sky-tint: #e0f2fe;
      --sky-mist: #f0f9ff;
      --gold: #d97706;
      --gold-accent: #f59e0b;
      --orange-accent: #f25c05;
      --gold-soft: rgba(245, 158, 11, 0.14);
      --text-main: #0f172a;
      --text-muted: #64748b;
      --navy: #0369a1;
      --green: #059669;
      --blue: #0284c7;
      --orange: #ea580c;
      --red: #dc2626;
      --radius: 18px;
      --shadow-card: 0 4px 20px rgba(2, 132, 199, 0.07), 0 1px 3px rgba(15, 23, 42, 0.04);
      --shadow-hover: 0 12px 30px rgba(2, 132, 199, 0.13), 0 2px 6px rgba(15, 23, 42, 0.05);
    }

    * { box-sizing: border-box; }
    html, body {
      max-width: 100%;
      overflow-x: clip;
    }
    body {
      margin: 0;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      background: linear-gradient(180deg, #e0f2fe 0%, #f0f9ff 18%, #f8fafc 48%, #f1f5f9 100%);
      color: var(--text-main);
      min-height: 100vh;
      font-variant-numeric: tabular-nums;
      -webkit-font-smoothing: antialiased;
    }

    /* SELF-CONTAINED BRAND EMBLEM BADGE */
    .brand-emblem-badge {
      width: 50px;
      height: 50px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      filter: drop-shadow(0 6px 14px rgba(2, 132, 199, 0.28));
    }
    .brand-emblem-badge svg { width: 100%; height: 100%; display: block; }

    /* PIN GATE */
    #metricsPinOverlay {
      position: fixed;
      inset: 0;
      background: radial-gradient(circle at 20% 20%, rgba(56, 189, 248, 0.24), transparent 50%),
                  radial-gradient(circle at 80% 80%, rgba(245, 158, 11, 0.18), transparent 50%),
                  rgba(240, 249, 255, 0.94);
      backdrop-filter: blur(14px);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      padding: 1rem;
    }
    .pin-box {
      width: 100%;
      max-width: 390px;
      background: #ffffff;
      border: 1.5px solid #bae6fd;
      border-radius: 26px;
      padding: 2.1rem 1.85rem;
      text-align: center;
      box-shadow: 0 24px 60px rgba(2, 132, 199, 0.18);
    }
    .pin-box .brand-emblem-badge {
      width: 58px;
      height: 58px;
      margin: 0 auto 0.85rem;
    }
    .pin-box h2 {
      font-family: 'Outfit', sans-serif;
      margin: 0 0 0.35rem;
      font-size: 1.45rem;
      color: #0c4a6e;
    }
    .pin-box p {
      margin: 0 0 1.3rem;
      font-size: 0.84rem;
      color: var(--text-muted);
    }
    .pin-dots {
      display: flex;
      justify-content: center;
      gap: 0.8rem;
      margin-bottom: 1.35rem;
    }
    .pin-dot {
      width: 15px;
      height: 15px;
      border-radius: 50%;
      border: 2px solid #bae6fd;
      background: #f0f9ff;
      transition: all 0.18s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    .pin-dot.filled {
      background: linear-gradient(135deg, #0284c7, #0ea5e9);
      border-color: #0284c7;
      transform: scale(1.15);
      box-shadow: 0 0 12px rgba(14, 165, 233, 0.45);
    }
    .pin-pad {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 0.65rem;
    }
    .pin-key {
      background: #f8fafc;
      border: 1.5px solid #e2e8f0;
      color: #0c4a6e;
      font-family: 'Outfit', sans-serif;
      font-size: 1.2rem;
      font-weight: 700;
      padding: 0.9rem 0;
      border-radius: 14px;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .pin-key:hover {
      background: #e0f2fe;
      border-color: #38bdf8;
      transform: translateY(-1px);
    }
    .pin-key:active { transform: scale(0.96); }
    .pin-err {
      color: var(--red);
      font-size: 0.82rem;
      min-height: 1.25rem;
      margin-top: 0.8rem;
      font-weight: 700;
    }

    /* LAYOUT */
    .wrap {
      max-width: 1360px;
      width: 100%;
      margin: 0 auto;
      padding: clamp(0.85rem, 2vw, 1.45rem) clamp(0.75rem, 2.2vw, 1.35rem) 6.5rem;
    }

    /* HERO SKY BLUE HEADER */
    .topbar {
      background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 56%, #38bdf8 100%);
      border-radius: 22px;
      padding: 1.35rem 1.5rem;
      margin-bottom: 1rem;
      color: #ffffff;
      position: relative;
      overflow: hidden;
      box-shadow: 0 14px 34px rgba(2, 132, 199, 0.24);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }
    .topbar::before {
      content: '';
      position: absolute;
      right: -60px;
      top: -60px;
      width: 260px;
      height: 260px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(245, 158, 11, 0.28) 0%, rgba(255, 255, 255, 0.08) 55%, transparent 75%);
      pointer-events: none;
    }
    .brand-title {
      display: flex;
      align-items: center;
      gap: 0.95rem;
      position: relative;
      z-index: 1;
    }
    .brand-title h1 {
      font-family: 'Outfit', sans-serif;
      font-size: 1.55rem;
      font-weight: 800;
      margin: 0;
      line-height: 1.18;
      color: #ffffff;
      letter-spacing: -0.02em;
    }
    .brand-sub-row {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.5rem;
      margin-top: 0.3rem;
    }
    .brand-title span {
      font-size: 0.8rem;
      color: rgba(255, 255, 255, 0.9);
      font-weight: 500;
    }
    .live-badge-pill {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      background: rgba(255, 255, 255, 0.18);
      border: 1px solid rgba(255, 255, 255, 0.32);
      color: #fef3c7;
      font-size: 0.72rem;
      font-weight: 700;
      padding: 0.18rem 0.6rem;
      border-radius: 999px;
      backdrop-filter: blur(6px);
    }
    .portal-links {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.45rem;
      position: relative;
      z-index: 1;
    }
    .nav-pill {
      text-decoration: none;
      background: rgba(255, 255, 255, 0.18);
      border: 1px solid rgba(255, 255, 255, 0.34);
      color: #ffffff;
      padding: 0.48rem 0.88rem;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 700;
      backdrop-filter: blur(8px);
      transition: all 0.18s ease;
    }
    .nav-pill:hover {
      background: #ffffff;
      color: #0284c7;
      transform: translateY(-1px);
      box-shadow: 0 6px 14px rgba(12, 74, 110, 0.18);
    }

    /* FLOATING PERIOD & ACTION TOOLBAR */
    .controls-bar {
      background: #ffffff;
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 0.7rem 0.9rem;
      margin-bottom: 1.35rem;
      box-shadow: var(--shadow-card);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 0.65rem;
    }
    .controls {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.45rem;
    }
    .period-btn {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      color: #475569;
      padding: 0.5rem 0.92rem;
      border-radius: 999px;
      font-family: inherit;
      font-size: 0.81rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .period-btn:hover {
      background: #e0f2fe;
      border-color: #7dd3fc;
      color: #0369a1;
    }
    .period-btn.active {
      background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%);
      color: #ffffff;
      border-color: #0284c7;
      font-weight: 700;
      box-shadow: 0 4px 14px rgba(2, 132, 199, 0.3);
    }

    /* KPI GRID */
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(min(100%, 245px), 1fr));
      gap: 1.05rem;
      margin-bottom: 1.5rem;
    }
    .kpi-card {
      min-width: 0;
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 1.3rem 1.35rem;
      position: relative;
      overflow: hidden;
      box-shadow: var(--shadow-card);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kpi-card:hover {
      transform: translateY(-3px);
      box-shadow: var(--shadow-hover);
    }
    .kpi-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, #0284c7, #38bdf8);
    }
    .kpi-card.highlight {
      border-color: rgba(245, 158, 11, 0.55);
      background: linear-gradient(155deg, #fffbeb 0%, #ffffff 55%, #f0f9ff 100%);
    }
    .kpi-card.highlight::before {
      background: linear-gradient(90deg, #f59e0b, #f25c05, #0ea5e9);
    }
    .kpi-card.bar-accent::before { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
    .kpi-card.kit-accent::before { background: linear-gradient(90deg, #059669, #34d399); }
    .kpi-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.5rem;
      margin-bottom: 0.6rem;
    }
    .kpi-icon {
      width: 38px;
      height: 38px;
      border-radius: 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1.15rem;
      flex-shrink: 0;
    }
    .kpi-icon.gold { background: #fef3c7; }
    .kpi-icon.sky  { background: #e0f2fe; }
    .kpi-icon.amber { background: #ffedd5; }
    .kpi-icon.emerald { background: #d1fae5; }
    .kpi-label {
      font-size: 0.74rem;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--text-muted);
      font-weight: 800;
    }
    .kpi-value {
      font-family: 'Outfit', sans-serif;
      font-size: 2rem;
      font-weight: 800;
      color: #0c4a6e;
      line-height: 1.12;
      margin-bottom: 0.45rem;
      letter-spacing: -0.02em;
    }
    .kpi-card.highlight .kpi-value {
      background: linear-gradient(135deg, #0c4a6e 0%, #0284c7 65%, #b45309 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .kpi-sub {
      font-size: 0.82rem;
      color: var(--text-muted);
      line-height: 1.5;
    }
    .kpi-sub strong { color: #0f172a; }
    .kpi-period-chip {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      background: #e0f2fe;
      color: #0369a1;
      font-size: 0.72rem;
      font-weight: 700;
      padding: 0.18rem 0.55rem;
      border-radius: 999px;
      margin-bottom: 0.45rem;
    }
    .kpi-today-pulse {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      margin-top: 0.55rem;
      padding: 0.25rem 0.65rem;
      border-radius: 999px;
      background: #f0f9ff;
      border: 1px solid #bae6fd;
      color: #0369a1;
      font-size: 0.73rem;
      font-weight: 700;
    }

    /* REVENUE MIX & OCCUPANCY MINI BARS */
    .mix-bar {
      display: flex;
      height: 8px;
      border-radius: 999px;
      overflow: hidden;
      background: #e2e8f0;
      margin: 0.55rem 0 0.4rem;
      gap: 2px;
    }
    .mix-seg { height: 100%; transition: width 0.5s ease; }
    .mix-hotel { background: linear-gradient(90deg, #0284c7, #38bdf8); }
    .mix-bar-seg { background: linear-gradient(90deg, #f59e0b, #f25c05); }
    .mix-kit { background: linear-gradient(90deg, #059669, #34d399); }
    .mix-legend {
      display: flex;
      flex-wrap: wrap;
      gap: 0.55rem;
      font-size: 0.71rem;
      color: #475569;
      font-weight: 600;
    }
    .mix-dot {
      display: inline-block;
      width: 7px;
      height: 7px;
      border-radius: 50%;
      margin-right: 4px;
      vertical-align: middle;
    }
    .occ-bar-track {
      height: 7px;
      border-radius: 999px;
      background: #e0f2fe;
      overflow: hidden;
      margin: 0.5rem 0 0.45rem;
    }
    .occ-bar-fill {
      height: 100%;
      width: 0%;
      border-radius: 999px;
      background: linear-gradient(90deg, #0284c7, #38bdf8);
      transition: width 0.5s ease;
    }

    /* PANELS */
    .panels-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(min(100%, 295px), 1fr));
      gap: 1.05rem;
      margin-bottom: 1.5rem;
    }
    .panel {
      min-width: 0;
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 1.3rem;
      box-shadow: var(--shadow-card);
      transition: box-shadow 0.2s ease;
    }
    .panel:hover { box-shadow: var(--shadow-hover); }
    .panel-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 1rem;
      padding-bottom: 0.75rem;
      border-bottom: 1.5px solid #f0f9ff;
      gap: 0.5rem;
      flex-wrap: wrap;
    }
    .panel-head h3 {
      margin: 0;
      font-family: 'Outfit', sans-serif;
      font-size: 1.06rem;
      font-weight: 700;
      color: #0c4a6e;
    }
    .tag {
      font-size: 0.72rem;
      font-weight: 700;
      padding: 0.24rem 0.62rem;
      border-radius: 999px;
      background: #e0f2fe;
      color: #0369a1;
    }
    .tag.warn { background: #fee2e2; color: #b91c1c; }
    .tag.ok { background: #dcfce7; color: #15803d; }

    .stat-list {
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
    }
    .stat-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.86rem;
      padding: 0.56rem 0.82rem;
      background: #f8fafc;
      border: 1px solid #eef2f6;
      border-radius: 11px;
      transition: background 0.15s ease, border-color 0.15s ease;
    }
    .stat-row:hover {
      background: #f0f9ff;
      border-color: #bae6fd;
    }
    .stat-row span { color: #475569; font-weight: 500; }
    .stat-row strong { color: #0c4a6e; font-weight: 700; }

    /* TABLES */
    .tables-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(min(100%, 380px), 1fr));
      gap: 1.05rem;
    }
    .table-wrap {
      width: 100%;
      max-width: 100%;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }
    @media (max-width: 768px) {
      .topbar { padding: 1.05rem 1.1rem; border-radius: 18px; }
      .brand-title h1 { font-size: 1.25rem; }
      .portal-links { width: 100%; }
      .portal-links .nav-pill { flex: 1 1 auto; text-align: center; padding: 0.45rem 0.65rem; font-size: 0.76rem; }
      .controls-bar { padding: 0.65rem; }
      .controls { width: 100%; }
      .period-btn { padding: 0.46rem 0.76rem; font-size: 0.77rem; }
      .panel { padding: 1rem; }
      .kpi-card { padding: 1.05rem; }
      .kpi-value { font-size: 1.65rem; }
      #customBuyForm { width: 100%; }
      #customBuyForm .report-input { flex: 1 1 140px; min-width: 0 !important; width: 100%; }
      .report-toolbar { padding: 0.75rem; }
      .report-toolbar-group { width: 100%; }
      .report-input { max-width: 100%; }
    }
    @media (max-width: 480px) {
      .tables-grid, .panels-grid, .kpi-grid, .report-two-col { grid-template-columns: 1fr; }
      .brand-emblem-badge { width: 42px; height: 42px; }
      .brand-title h1 { font-size: 1.12rem; }
      .stat-row { font-size: 0.81rem; padding: 0.48rem 0.65rem; gap: 0.5rem; }
      .kpi-value { font-size: 1.5rem; }
      .pin-box { padding: 1.5rem 1.25rem; }
    }
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.83rem;
    }
    th, td {
      text-align: left;
      padding: 0.7rem 0.55rem;
      border-bottom: 1px solid #eef2f6;
    }
    th {
      color: #0369a1;
      background: #f0f9ff;
      font-size: 0.71rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }
    tbody tr:hover td { background: #f8fafc; }
    .status-pill {
      display: inline-block;
      padding: 0.18rem 0.6rem;
      border-radius: 999px;
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: capitalize;
    }
    .st-checked_in { background: #dcfce7; color: #15803d; }
    .st-reserved { background: #ffedd5; color: #c2410c; }
    .st-checked_out { background: #e0f2fe; color: #0369a1; }
    .st-cancelled { background: #fee2e2; color: #b91c1c; }

    /* MONTHLY PRINTABLE REPORT */
    .report-toolbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 0.75rem;
      background: #ffffff;
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 0.9rem 1.15rem;
      margin-bottom: 1.25rem;
      box-shadow: var(--shadow-card);
    }
    .report-toolbar-group {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.55rem;
    }
    .report-input {
      background: #f8fafc;
      border: 1px solid #bae6fd;
      color: #0c4a6e;
      padding: 0.45rem 0.78rem;
      border-radius: 10px;
      font-family: inherit;
      font-size: 0.84rem;
      font-weight: 600;
    }
    .btn-print {
      background: linear-gradient(135deg, #0284c7, #0ea5e9);
      color: #ffffff;
      border: none;
      padding: 0.56rem 1.15rem;
      border-radius: 10px;
      font-family: inherit;
      font-size: 0.84rem;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      box-shadow: 0 5px 14px rgba(2, 132, 199, 0.28);
      transition: all 0.16s ease;
    }
    .btn-print:hover { transform: translateY(-1px); box-shadow: 0 8px 18px rgba(2, 132, 199, 0.35); }

    .report-paper {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 16px;
      padding: 2rem 2.25rem;
      box-shadow: 0 12px 35px rgba(15, 23, 42, 0.06);
    }
    .report-letterhead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
      padding-bottom: 1.25rem;
      border-bottom: 2px solid var(--navy);
      margin-bottom: 1.5rem;
    }
    .lh-brand {
      display: flex;
      align-items: center;
      gap: 0.9rem;
    }
    .lh-logo {
      width: 54px;
      height: 54px;
      border-radius: 12px;
      object-fit: cover;
      border: 2px solid var(--gold-accent);
    }
    .lh-brand h2 {
      margin: 0;
      font-family: 'Outfit', sans-serif;
      font-size: 1.35rem;
      color: var(--navy);
      letter-spacing: -0.01em;
    }
    .lh-brand p {
      margin: 0.2rem 0 0;
      font-size: 0.78rem;
      color: var(--text-muted);
      line-height: 1.4;
    }
    .lh-meta {
      text-align: right;
    }
    .lh-meta .lh-title {
      font-family: 'Outfit', sans-serif;
      font-size: 1.1rem;
      font-weight: 800;
      color: var(--gold);
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }
    .lh-meta .lh-period {
      font-size: 1rem;
      font-weight: 700;
      color: var(--navy);
      margin-top: 0.15rem;
    }
    .lh-meta .lh-date {
      font-size: 0.75rem;
      color: var(--text-muted);
      margin-top: 0.2rem;
    }

    .report-summary-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 0.85rem;
      margin-bottom: 1.75rem;
    }
    .rs-box {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 0.9rem 1rem;
    }
    .rs-box.gold {
      background: linear-gradient(145deg, #fffbeb, #ffffff);
      border-color: rgba(212, 175, 55, 0.75);
    }
    .rs-label {
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--text-muted);
      font-weight: 700;
    }
    .rs-val {
      font-family: 'Outfit', sans-serif;
      font-size: 1.45rem;
      font-weight: 800;
      color: var(--navy);
      margin-top: 0.25rem;
    }
    .rs-sub {
      font-size: 0.74rem;
      color: #475569;
      margin-top: 0.2rem;
    }

    .report-section {
      margin-top: 1.75rem;
      padding-top: 1.25rem;
      border-top: 1px solid #e2e8f0;
      break-inside: avoid;
    }
    .report-section-title {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 0.9rem;
    }
    .report-section-title h3 {
      margin: 0;
      font-family: 'Outfit', sans-serif;
      font-size: 1.12rem;
      color: var(--navy);
      display: flex;
      align-items: center;
      gap: 0.45rem;
    }
    .report-two-col {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 1rem;
      margin-bottom: 1rem;
    }
    .report-subcard {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 0.95rem 1rem;
    }
    .report-subcard h4 {
      margin: 0 0 0.65rem;
      font-size: 0.8rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #475569;
    }
    .report-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.8rem;
      margin-top: 0.5rem;
    }
    .report-table th {
      background: #f1f5f9;
      color: #334155;
      padding: 0.55rem 0.6rem;
      border-bottom: 2px solid #cbd5e1;
      font-weight: 700;
    }
    .report-table td {
      padding: 0.5rem 0.6rem;
      border-bottom: 1px solid #e2e8f0;
      color: #0f172a;
    }
    .report-table tr:nth-child(even) td { background: #fafafa; }

    .signoff-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 1.5rem;
      margin-top: 2.25rem;
      padding-top: 1.5rem;
      border-top: 2px dashed #cbd5e1;
      break-inside: avoid;
    }
    .signoff-box {
      font-size: 0.78rem;
      color: #475569;
    }
    .signoff-line {
      border-bottom: 1px solid #64748b;
      height: 32px;
      margin-bottom: 0.35rem;
    }
    .signoff-box strong {
      display: block;
      color: var(--navy);
      font-size: 0.82rem;
    }

    @media (max-width: 640px) {
      .report-paper { padding: 1.15rem; }
      .lh-meta { text-align: left; }
      .signoff-grid { grid-template-columns: 1fr; gap: 1rem; }
    }

    @page {
      size: A4;
      margin: 10mm;
    }
    @media print {
      html, body {
        background: #ffffff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }
      .wrap { max-width: 100%; padding: 0; }
      .no-print, #metricsPinOverlay, .topbar, .controls-bar, #kc-cameo-ai-root, .kc-ai-root, .kc-ai-launcher { display: none !important; }
      .report-paper {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
      }
      .report-section, .rs-box, .report-subcard {
        break-inside: avoid;
      }
    }
  </style>
</head>
<body>

  <?php if (!$is_wp_admin): ?>
  <!-- Manager PIN Lock -->
  <div id="metricsPinOverlay">
    <div class="pin-box">
      <div class="brand-emblem-badge" aria-hidden="true">
        <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <linearGradient id="kcPinSky" x1="0" y1="0" x2="64" y2="64" gradientUnits="userSpaceOnUse">
              <stop offset="0%" stop-color="#0284c7"/>
              <stop offset="55%" stop-color="#0ea5e9"/>
              <stop offset="100%" stop-color="#38bdf8"/>
            </linearGradient>
          </defs>
          <rect x="4" y="4" width="56" height="56" rx="16" fill="url(#kcPinSky)"/>
          <ellipse cx="32" cy="32" rx="23" ry="11" transform="rotate(-24 32 32)" stroke="#f59e0b" stroke-width="2.6"/>
          <text x="32" y="39" text-anchor="middle" fill="#ffffff" font-family="Outfit, sans-serif" font-weight="800" font-size="22" letter-spacing="0.5">KC</text>
        </svg>
      </div>
      <h2>Manager Master Dashboard</h2>
      <p>Enter Manager PIN to monitor Previous Day sales &amp; live resort metrics</p>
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
        <div class="brand-emblem-badge" aria-hidden="true">
          <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="kcHdrSky" x1="0" y1="0" x2="64" y2="64" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#0369a1"/>
                <stop offset="60%" stop-color="#0ea5e9"/>
                <stop offset="100%" stop-color="#7dd3fc"/>
              </linearGradient>
            </defs>
            <rect x="3" y="3" width="58" height="58" rx="16" fill="url(#kcHdrSky)" stroke="rgba(255,255,255,0.45)" stroke-width="2"/>
            <ellipse cx="32" cy="32" rx="23" ry="11" transform="rotate(-24 32 32)" stroke="#fbbf24" stroke-width="2.6"/>
            <text x="32" y="39" text-anchor="middle" fill="#ffffff" font-family="Outfit, sans-serif" font-weight="800" font-size="22" letter-spacing="0.5">KC</text>
          </svg>
        </div>
        <div>
          <h1>Manager Master Dashboard</h1>
          <div class="brand-sub-row">
            <span class="live-badge-pill">📅 Previous Day Sales View</span>
            <span id="metaUpdated">Loading live data... &bull; RC 1613032</span>
          </div>
        </div>
      </div>

      <div class="portal-links">
        <a href="<?php echo esc_url(home_url('/reception/')); ?>" class="nav-pill" target="_blank">🏨 Reception</a>
        <a href="<?php echo esc_url(home_url('/bar/')); ?>" class="nav-pill" target="_blank">🍸 Bar POS</a>
        <a href="<?php echo esc_url(home_url('/kitchen/')); ?>" class="nav-pill" target="_blank">🍽️ Kitchen</a>
        <a href="<?php echo esc_url(home_url('/storekeeper/')); ?>" class="nav-pill" target="_blank">📦 Storekeeper</a>
      </div>
    </header>

    <div class="controls-bar no-print">
      <div class="controls">
        <button type="button" class="period-btn active" data-period="yesterday">📅 Previous Day</button>
        <button type="button" class="period-btn" data-period="today">Today</button>
        <button type="button" class="period-btn" data-period="7d">7 Days</button>
        <button type="button" class="period-btn" data-period="30d">This Month</button>
        <button type="button" class="period-btn" data-period="all">All Time</button>
      </div>
      <div class="controls">
        <button type="button" class="period-btn" id="btnScrollItemsToBuy" style="background:#fef2f2; border-color:#fca5a5; color:#b91c1c; font-weight:800;">🛒 Items to Buy (<span id="topBuyBadgeCount">0</span>)</button>
        <button type="button" class="period-btn" id="btnMonthlyReportView" style="background:#fffbeb; border-color:#f59e0b; color:#b45309; font-weight:700;">📄 Monthly Reports</button>
        <button type="button" class="period-btn" id="btnRefreshMetrics" title="Refresh">↻ Refresh</button>
        <button type="button" class="period-btn" id="btnInstallMetricsPwa" style="display:none; background:#fffbeb; border-color:#f59e0b; color:#b45309;">📲 Install App</button>
      </div>
    </div>

    <div id="liveOverviewView">
    <!-- TOP 4 KPI CARDS -->
    <section class="kpi-grid">
      <div class="kpi-card highlight">
        <div class="kpi-top">
          <div class="kpi-label">Total Revenue Collected</div>
          <span class="kpi-icon gold">💰</span>
        </div>
        <div class="kpi-period-chip" id="kpiPeriodLabel">Previous Day</div>
        <div class="kpi-value" id="kpiGrandTotal">₦0</div>
        <div class="mix-bar" aria-label="Revenue share by department">
          <div class="mix-seg mix-hotel" id="mixHotelSeg" style="width:0%;"></div>
          <div class="mix-seg mix-bar-seg" id="mixBarSeg" style="width:0%;"></div>
          <div class="mix-seg mix-kit" id="mixKitSeg" style="width:0%;"></div>
        </div>
        <div class="mix-legend">
          <span><i class="mix-dot" style="background:#0ea5e9;"></i>Hotel <strong id="mixHotelPct">0%</strong></span>
          <span><i class="mix-dot" style="background:#f59e0b;"></i>Bar <strong id="mixBarPct">0%</strong></span>
          <span><i class="mix-dot" style="background:#059669;"></i>Kitchen <strong id="mixKitPct">0%</strong></span>
        </div>
        <div class="kpi-today-pulse" id="kpiTodayPulse">⚡ Today So Far: ₦0</div>
      </div>

      <div class="kpi-card">
        <div class="kpi-top">
          <div class="kpi-label">Rooms Booked &amp; Occupancy</div>
          <span class="kpi-icon sky">🏨</span>
        </div>
        <div class="kpi-value" id="kpiBookingsCount">0 Bookings</div>
        <div class="occ-bar-track"><div class="occ-bar-fill" id="occBarFill"></div></div>
        <div class="kpi-sub">
          <strong id="kpiOccupiedRooms">0 / 0</strong> rooms occupied now &bull; Collected: <strong id="kpiHotelCollected">₦0</strong>
        </div>
      </div>

      <div class="kpi-card bar-accent">
        <div class="kpi-top">
          <div class="kpi-label">Drinks Sold Total</div>
          <span class="kpi-icon amber">🍸</span>
        </div>
        <div class="kpi-value" id="kpiDrinksSold">0 Drinks</div>
        <div class="kpi-sub">
          <strong id="kpiBarOrders">0</strong> orders &bull; Bar Sales: <strong id="kpiBarRevenue">₦0</strong>
        </div>
      </div>

      <div class="kpi-card kit-accent">
        <div class="kpi-top">
          <div class="kpi-label">Kitchen &amp; Food Sold</div>
          <span class="kpi-icon emerald">🍽️</span>
        </div>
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
      <!-- Storekeeper Live Summary -->
      <div class="panel">
        <div class="panel-head">
          <h3>📦 Storekeeper Inventory</h3>
          <a href="<?php echo esc_url(home_url('/storekeeper/')); ?>" target="_blank" class="tag" style="text-decoration:none; background:#e0f2fe; color:#0369a1;">Open Store ↗</a>
        </div>
        <div class="stat-list" style="margin-bottom:0.85rem;">
          <div class="stat-row"><span>Total Store Items</span><strong id="storeTotalItems">0</strong></div>
          <div class="stat-row"><span>Remaining Units</span><strong id="storeTotalUnits">0</strong></div>
          <div class="stat-row"><span>Brought In (Period)</span><strong id="storeInQty" style="color:#059669;">+0</strong></div>
          <div class="stat-row"><span>Going Out (Period)</span><strong id="storeOutQty" style="color:#2563eb;">−0</strong></div>
          <div class="stat-row"><span>⚠️ About to Finish</span><strong id="storeLowCount" style="color:#d97706;">0</strong></div>
          <div class="stat-row"><span>🚨 Ran Out (0 Left)</span><strong id="storeOutCount" style="color:#dc2626;">0</strong></div>
        </div>
        <div style="font-size:0.75rem; text-transform:uppercase; color:var(--text-muted); font-weight:700; margin-bottom:0.5rem;">Latest Store Issuances / Deliveries</div>
        <div class="stat-list" id="storeRecentList">
          <div class="stat-row"><span>No store movements yet</span><strong>-</strong></div>
        </div>
      </div>
    </section>

    <!-- MASTER MANAGER: ITEMS TO BUY PRIORITY CHECKLIST (STORE & KITCHEN FIRST) -->
    <section id="itemsToBuySection" style="margin-bottom:1.5rem;">
      <div class="panel" style="border:2px solid #fca5a5; background:#fff;">
        <div class="panel-head" style="flex-wrap:wrap; gap:0.75rem;">
          <div>
            <h3 style="color:#991b1b; margin-bottom:0.2rem;">🛒 Items to Buy Checklist <span style="font-size:0.78rem; font-weight:700; color:#b45309;">(Priority: 1. Store &bull; 2. Kitchen &bull; 3. Bar)</span></h3>
            <div style="font-size:0.78rem; color:var(--text-muted);">Automatically lists every finished (0 left) and low-stock item across the hotel so management can purchase &amp; tick them off.</div>
          </div>
          <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
            <span class="tag warn" id="buyChecklistSummaryTag">0 Pending</span>
            <button type="button" class="period-btn" id="btnClearBoughtChecks" style="font-size:0.76rem;">Reset Ticks</button>
            <button type="button" class="btn-print" id="btnPrintBuyChecklist" style="padding:0.45rem 0.9rem; font-size:0.8rem;">🖨️ Print Shopping List</button>
          </div>
        </div>

        <!-- Filter Pills + Quick Custom Item Add -->
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.65rem; margin-bottom:0.9rem; padding:0.75rem; background:#f8fafc; border-radius:10px; border:1px solid #e2e8f0;">
          <div style="display:flex; gap:0.4rem; flex-wrap:wrap;" id="buyFilterBtns">
            <button type="button" class="period-btn active" data-buy-filter="all" style="font-size:0.76rem;">All Items</button>
            <button type="button" class="period-btn" data-buy-filter="Store" style="font-size:0.76rem;">📦 Store Priority</button>
            <button type="button" class="period-btn" data-buy-filter="Kitchen" style="font-size:0.76rem;">🍽️ Kitchen Priority</button>
            <button type="button" class="period-btn" data-buy-filter="Bar" style="font-size:0.76rem;">🍸 Bar</button>
            <button type="button" class="period-btn" data-buy-filter="out" style="font-size:0.76rem; color:#dc2626;">🚨 Ran Out Only</button>
          </div>
          <form id="customBuyForm" style="display:flex; gap:0.4rem; flex-wrap:wrap; align-items:center;">
            <input type="text" id="customBuyName" class="report-input" placeholder="+ Add custom item to buy..." style="min-width:190px; font-size:0.78rem;" required>
            <select id="customBuySource" class="report-input" style="font-size:0.78rem;">
              <option value="Store">📦 Store Priority</option>
              <option value="Kitchen">🍽️ Kitchen Priority</option>
              <option value="Bar">🍸 Bar</option>
            </select>
            <button type="submit" class="period-btn" style="background:linear-gradient(135deg,#0284c7,#0ea5e9); color:#fff; border-color:#0284c7; font-size:0.76rem; font-weight:700;">+ Add</button>
          </form>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th style="width:42px; text-align:center;">Done</th>
                <th>Priority &amp; Dept</th>
                <th>Item Name</th>
                <th>Category</th>
                <th>Remaining / Min</th>
                <th>Urgency</th>
                <th style="width:40px;"></th>
              </tr>
            </thead>
            <tbody id="itemsToBuyBody">
              <tr><td colspan="7" style="text-align:center; padding:18px; color:var(--text-muted);">Loading items to buy...</td></tr>
            </tbody>
          </table>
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
    </div><!-- /#liveOverviewView -->

    <!-- PRINTABLE MONTHLY REPORTS VIEW -->
    <div id="monthlyReportView" style="display:none;">
      <div class="report-toolbar no-print">
        <div class="report-toolbar-group">
          <button type="button" class="period-btn" id="btnBackToLive">← Live Overview</button>
          <label for="reportMonthInput" style="font-size:0.8rem; font-weight:700; color:#475569;">Month:</label>
          <input type="month" id="reportMonthInput" class="report-input" value="<?php echo esc_attr(current_time('Y-m')); ?>">
          <label for="reportScopeSelect" style="font-size:0.8rem; font-weight:700; color:#475569;">Scope:</label>
          <select id="reportScopeSelect" class="report-input">
            <option value="all">Full Executive Report (All)</option>
            <option value="reception">Reception Monthly Report Only</option>
            <option value="bar">Bar Monthly Report Only</option>
          </select>
        </div>
        <div class="report-toolbar-group">
          <button type="button" class="period-btn" id="btnReloadMonthly">↻ Update Report</button>
          <button type="button" class="btn-print" id="btnPrintMonthly">🖨️ Print / Save PDF</button>
        </div>
      </div>

      <div class="report-paper" id="printableReportPaper">
        <!-- Official Resort Letterhead -->
        <div class="report-letterhead">
          <div class="lh-brand">
            <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/icons/metrics-192.png'); ?>" alt="Kelvin Cameo Emblem" class="lh-logo">
            <div>
              <h2>KELVIN CAMEO RESORT HOTEL &amp; SUITES</h2>
              <p>RC: 1513032 &bull; Opposite Suleiman Barau Technical College, Kwamba &amp; Oyus, Suleja, Niger State<br>Tel: +234 805 555 8197 &bull; +234 803 619 5957 &bull; Executive Management Office</p>
            </div>
          </div>
          <div class="lh-meta">
            <div class="lh-title" id="repScopeTitle">Monthly Executive Report</div>
            <div class="lh-period" id="repMonthLabel">Loading...</div>
            <div class="lh-date" id="repGeneratedAt">Generated: -</div>
          </div>
        </div>

        <!-- Executive Summary Strip -->
        <div class="report-summary-strip" id="repExecutiveStrip">
          <div class="rs-box gold">
            <div class="rs-label">Total Monthly Revenue</div>
            <div class="rs-val" id="repGrandRevenue">₦0</div>
            <div class="rs-sub" id="repTotalTx">0 transactions</div>
          </div>
          <div class="rs-box">
            <div class="rs-label">Reception Collected</div>
            <div class="rs-val" id="repHotelRev">₦0</div>
            <div class="rs-sub" id="repHotelSub">0 bookings &bull; 0 nights</div>
          </div>
          <div class="rs-box">
            <div class="rs-label">Bar Sales Revenue</div>
            <div class="rs-val" id="repBarRev">₦0</div>
            <div class="rs-sub" id="repBarSub">0 drinks &bull; 0 orders</div>
          </div>
          <div class="rs-box">
            <div class="rs-label">Kitchen &amp; Daily Avg</div>
            <div class="rs-val" id="repKitchenRev">₦0</div>
            <div class="rs-sub" id="repDailyAvg">Daily Avg: ₦0</div>
          </div>
        </div>

        <!-- SECTION A: RECEPTION MONTHLY REPORT -->
        <div class="report-section" id="repSectionReception">
          <div class="report-section-title">
            <h3>🏨 Reception &amp; Accommodation Monthly Report</h3>
            <span class="tag ok" id="repOccBadge">0% Occupancy</span>
          </div>

          <div class="report-two-col">
            <div class="report-subcard">
              <h4>Occupancy &amp; Billing Summary</h4>
              <div class="stat-list">
                <div class="stat-row"><span>Total Bookings</span><strong id="repRecBookings">0</strong></div>
                <div class="stat-row"><span>Checked-In / Checked-Out / Reserved</span><strong id="repRecStatuses">0 / 0 / 0</strong></div>
                <div class="stat-row"><span>Total Room Nights Sold</span><strong id="repRecNights">0 Nights</strong></div>
                <div class="stat-row"><span>Average Stay Duration</span><strong id="repRecAvgStay">0 Nights</strong></div>
                <div class="stat-row"><span>Total Billed Amount</span><strong id="repRecBilled">₦0</strong></div>
                <div class="stat-row"><span>Total Amount Collected</span><strong id="repRecCollected" style="color:var(--green);">₦0</strong></div>
                <div class="stat-row"><span>Outstanding Balance Due</span><strong id="repRecBalance" style="color:#c2410c;">₦0</strong></div>
              </div>
            </div>

            <div class="report-subcard">
              <h4>Reception Collections by Channel</h4>
              <div class="stat-list">
                <div class="stat-row"><span>POS Terminal</span><strong id="repRecPos">₦0</strong></div>
                <div class="stat-row"><span>Cash Payments</span><strong id="repRecCash">₦0</strong></div>
                <div class="stat-row"><span>Bank Transfer (Zenith)</span><strong id="repRecTransfer">₦0</strong></div>
                <div class="stat-row"><span>Online / Paystack / Other</span><strong id="repRecOnline">₦0</strong></div>
              </div>
              <h4 style="margin-top:1rem;">Performance by Room Category</h4>
              <div class="table-wrap">
                <table class="report-table">
                  <thead><tr><th>Room Type</th><th>Bookings</th><th>Nights</th><th>Collected</th></tr></thead>
                  <tbody id="repRoomTypesBody"><tr><td colspan="4">No room bookings in this month.</td></tr></tbody>
                </table>
              </div>
            </div>
          </div>

          <h4 style="margin:0.75rem 0 0.4rem; font-size:0.8rem; text-transform:uppercase; color:#475569;">Monthly Reception Bookings Ledger (Latest 40)</h4>
          <div class="table-wrap">
            <table class="report-table">
              <thead>
                <tr>
                  <th>Ref</th>
                  <th>Guest Name</th>
                  <th>Room</th>
                  <th>Check-In → Out</th>
                  <th>Nights</th>
                  <th>Status</th>
                  <th>Billed</th>
                  <th>Paid</th>
                </tr>
              </thead>
              <tbody id="repBookingsLedgerBody"><tr><td colspan="8">No bookings recorded for this month.</td></tr></tbody>
            </table>
          </div>
        </div>

        <!-- SECTION B: BAR MONTHLY REPORT -->
        <div class="report-section" id="repSectionBar">
          <div class="report-section-title">
            <h3>🍾 Bar &amp; Beverage Monthly Report</h3>
            <span class="tag ok" id="repBarBadge">0 Drinks Sold</span>
          </div>

          <div class="report-two-col">
            <div class="report-subcard">
              <h4>Bar Sales &amp; Payment Channels</h4>
              <div class="stat-list">
                <div class="stat-row"><span>Total Bar Orders</span><strong id="repBarOrders">0</strong></div>
                <div class="stat-row"><span>Total Bottles / Drinks Sold</span><strong id="repBarDrinks">0</strong></div>
                <div class="stat-row"><span>Total Bar Revenue</span><strong id="repBarRevenue" style="color:var(--green);">₦0</strong></div>
                <div class="stat-row"><span>Average Order Value</span><strong id="repBarAvgOrder">₦0</strong></div>
                <div class="stat-row"><span>POS Card</span><strong id="repBarPos">₦0</strong></div>
                <div class="stat-row"><span>Cash</span><strong id="repBarCash">₦0</strong></div>
                <div class="stat-row"><span>Bank Transfer</span><strong id="repBarTransfer">₦0</strong></div>
                <div class="stat-row"><span>Charged to Guest Room</span><strong id="repBarRoom">₦0</strong></div>
              </div>
            </div>

            <div class="report-subcard">
              <h4>Bar Stock Health &amp; Staff Summary</h4>
              <div class="stat-list" style="margin-bottom:0.85rem;">
                <div class="stat-row"><span>Active Bar Products</span><strong id="repBarActiveItems">0</strong></div>
                <div class="stat-row"><span>Current Bottles in Stock</span><strong id="repBarStockBottles">0</strong></div>
                <div class="stat-row"><span>Recorded Breakage</span><strong id="repBarBreakage">0</strong></div>
                <div class="stat-row"><span>Low Stock Alerts (≤ 5)</span><strong id="repBarLowStock" style="color:#dc2626;">0</strong></div>
              </div>
              <h4>Sales by Bar Staff</h4>
              <div class="table-wrap">
                <table class="report-table">
                  <thead><tr><th>Staff Name</th><th>Orders</th><th>Drinks</th><th>Revenue</th></tr></thead>
                  <tbody id="repBarStaffBody"><tr><td colspan="4">No bar staff sales in this month.</td></tr></tbody>
                </table>
              </div>
            </div>
          </div>

          <h4 style="margin:0.75rem 0 0.4rem; font-size:0.8rem; text-transform:uppercase; color:#475569;">Monthly Drinks Sold Breakdown (Top 20)</h4>
          <div class="table-wrap">
            <table class="report-table">
              <thead><tr><th>#</th><th>Drink / Beverage Name</th><th>Qty Sold</th><th>Total Revenue</th></tr></thead>
              <tbody id="repDrinksTableBody"><tr><td colspan="4">No drink sales recorded for this month.</td></tr></tbody>
            </table>
          </div>
        </div>

        <!-- SECTION C: KITCHEN & DAILY REVENUE LOG -->
        <div class="report-section" id="repSectionDaily">
          <div class="report-section-title">
            <h3>📅 Daily Revenue Audit &amp; Kitchen Summary</h3>
            <span class="tag" id="repKitchenTag">Kitchen: ₦0</span>
          </div>
          <div class="table-wrap">
            <table class="report-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Bookings</th>
                  <th>Reception Collected</th>
                  <th>Bar Sales</th>
                  <th>Kitchen Sales</th>
                  <th>Daily Total</th>
                </tr>
              </thead>
              <tbody id="repDailyBody"><tr><td colspan="6">No transactions recorded in this month.</td></tr></tbody>
            </table>
          </div>
        </div>

        <!-- Official Sign-Off Footer -->
        <div class="signoff-grid">
          <div class="signoff-box">
            <div class="signoff-line"></div>
            <strong>Prepared By (Front Office / Bar Lead)</strong>
            <span>Date &amp; Signature</span>
          </div>
          <div class="signoff-box">
            <div class="signoff-line"></div>
            <strong>Checked By (Accounts / Audit)</strong>
            <span>Date &amp; Signature</span>
          </div>
          <div class="signoff-box">
            <div class="signoff-line"></div>
            <strong>Approved By (Executive Manager / Director)</strong>
            <span>Date &amp; Signature</span>
          </div>
        </div>
      </div>
    </div><!-- /#monthlyReportView -->
  </div>

  <script>
    (function() {
      const AJAX_URL = <?php echo wp_json_encode($ajax_url); ?>;
      const IS_WP_ADMIN = <?php echo $is_wp_admin ? 'true' : 'false'; ?>;
      let sessionToken = sessionStorage.getItem('kc_metrics_token') || '';
      let currentPeriod = 'yesterday';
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
        document.addEventListener('keydown', (e) => {
          if (overlay.style.display === 'none') return;
          if (/^[0-9]$/.test(e.key) && enteredPin.length < 4) {
            enteredPin += e.key;
            updateDots();
            if (enteredPin.length === 4) verifyPin(enteredPin);
          } else if (e.key === 'Backspace') {
            enteredPin = enteredPin.slice(0, -1);
            updateDots();
          } else if (e.key === 'Escape') {
            enteredPin = '';
            updateDots();
          }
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
            document.getElementById('metaUpdated').textContent = `Updated: ${d.generated_at} • RC 1613032`;
            document.getElementById('kpiGrandTotal').textContent = fmtMoney(d.grand_revenue);
            document.getElementById('kpiPeriodLabel').textContent = d.period_label;

            // Revenue mix bar (Hotel / Bar / Kitchen %)
            const revTotal = Number(d.grand_revenue) || 0;
            const hRev = Number(d.hotel && d.hotel.total_collected) || 0;
            const bRev = Number(d.bar && d.bar.total_revenue) || 0;
            const kRev = Number(d.kitchen && d.kitchen.total_revenue) || 0;
            const hPct = revTotal > 0 ? Math.round((hRev / revTotal) * 100) : 0;
            const bPct = revTotal > 0 ? Math.round((bRev / revTotal) * 100) : 0;
            const kPct = revTotal > 0 ? Math.max(0, 100 - hPct - bPct) : 0;
            const setW = (id, pct) => { const el = document.getElementById(id); if (el) el.style.width = pct + '%'; };
            setW('mixHotelSeg', hPct);
            setW('mixBarSeg', bPct);
            setW('mixKitSeg', kPct);
            const setPct = (id, pct) => { const el = document.getElementById(id); if (el) el.textContent = pct + '%'; };
            setPct('mixHotelPct', hPct);
            setPct('mixBarPct', bPct);
            setPct('mixKitPct', kPct);

            // Live Today Pulse pill
            const pulseEl = document.getElementById('kpiTodayPulse');
            if (pulseEl && d.today_snapshot) {
              pulseEl.textContent = `⚡ Today So Far: ${fmtMoney(d.today_snapshot.grand_revenue)}`;
              pulseEl.style.display = (currentPeriod === 'today') ? 'none' : 'inline-flex';
            }

            // Hotel KPIs & occupancy progress bar
            document.getElementById('kpiBookingsCount').textContent = `${d.hotel.bookings_count} Bookings`;
            document.getElementById('kpiOccupiedRooms').textContent = `${d.hotel.occupied_rooms} / ${d.hotel.total_rooms}`;
            document.getElementById('kpiHotelCollected').textContent = fmtMoney(d.hotel.total_collected);
            const occPct = d.hotel.total_rooms > 0 ? Math.min(100, Math.round((d.hotel.occupied_rooms / d.hotel.total_rooms) * 100)) : 0;
            setW('occBarFill', occPct);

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

            // Storekeeper Live Summary
            const st = d.store || {};
            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
            setTxt('storeTotalItems', st.total_items || 0);
            setTxt('storeTotalUnits', `${st.total_units || 0} units`);
            setTxt('storeInQty', `+${st.brought_in_qty || 0}`);
            setTxt('storeOutQty', `−${st.going_out_qty || 0}`);
            setTxt('storeLowCount', st.low_stock_count || 0);
            setTxt('storeOutCount', st.out_stock_count || 0);

            const stListEl = document.getElementById('storeRecentList');
            if (stListEl) {
              if (st.recent_movements && st.recent_movements.length) {
                stListEl.innerHTML = st.recent_movements.map(m => {
                  const isOut = m.movement_type === 'out';
                  return `<div class="stat-row"><span>${isOut ? '📤' : '📥'} <strong>${esc(m.item_name)}</strong> (${esc(m.person_name || m.department)})</span><strong style="color:${isOut ? '#2563eb' : '#059669'};">${isOut ? '−' : '+'}${m.qty} ${esc(m.unit)}</strong></div>`;
                }).join('');
              } else {
                stListEl.innerHTML = '<div class="stat-row"><span>No store movements yet</span><strong>-</strong></div>';
              }
            }

            // Items to Buy Priority Checklist
            latestAutoBuyItems = Array.isArray(d.items_to_buy) ? d.items_to_buy : [];
            renderItemsToBuy();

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
          showLiveView();
          document.querySelectorAll('.period-btn[data-period]').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          currentPeriod = btn.getAttribute('data-period');
          loadMetrics();
        });
      });

      document.getElementById('btnRefreshMetrics').addEventListener('click', () => {
        if (document.getElementById('monthlyReportView').style.display !== 'none') {
          loadMonthlyReport();
        } else {
          loadMetrics();
        }
      });

      function showLiveView() {
        document.getElementById('liveOverviewView').style.display = 'block';
        document.getElementById('monthlyReportView').style.display = 'none';
      }

      function showMonthlyView() {
        document.getElementById('liveOverviewView').style.display = 'none';
        document.getElementById('monthlyReportView').style.display = 'block';
        document.querySelectorAll('.period-btn[data-period]').forEach(b => b.classList.remove('active'));
        loadMonthlyReport();
      }

      function applyReportScope() {
        const scope = document.getElementById('reportScopeSelect').value;
        const secRec = document.getElementById('repSectionReception');
        const secBar = document.getElementById('repSectionBar');
        const secDaily = document.getElementById('repSectionDaily');
        const titleEl = document.getElementById('repScopeTitle');

        if (scope === 'reception') {
          secRec.style.display = 'block';
          secBar.style.display = 'none';
          secDaily.style.display = 'none';
          titleEl.textContent = 'Reception Monthly Report';
        } else if (scope === 'bar') {
          secRec.style.display = 'none';
          secBar.style.display = 'block';
          secDaily.style.display = 'none';
          titleEl.textContent = 'Bar & Beverage Monthly Report';
        } else {
          secRec.style.display = 'block';
          secBar.style.display = 'block';
          secDaily.style.display = 'block';
          titleEl.textContent = 'Monthly Executive Report';
        }
      }

      function loadMonthlyReport() {
        const monthVal = document.getElementById('reportMonthInput').value;
        const url = `${AJAX_URL}?action=kc_metrics_get_monthly_report&month=${encodeURIComponent(monthVal)}&token=${encodeURIComponent(sessionToken)}`;
        fetch(url)
          .then(r => r.json())
          .then(res => {
            if (!res.success) return;
            const rpt = res.data;
            document.getElementById('repMonthLabel').textContent = rpt.month_label;
            document.getElementById('repGeneratedAt').textContent = `Generated: ${rpt.generated_at}`;

            // Executive Strip
            document.getElementById('repGrandRevenue').textContent = fmtMoney(rpt.grand_revenue);
            document.getElementById('repTotalTx').textContent = `${rpt.total_transactions} transactions`;
            document.getElementById('repHotelRev').textContent = fmtMoney(rpt.reception.total_collected);
            document.getElementById('repHotelSub').textContent = `${rpt.reception.bookings_count} bookings • ${rpt.reception.nights_sold} nights`;
            document.getElementById('repBarRev').textContent = fmtMoney(rpt.bar.total_revenue);
            document.getElementById('repBarSub').textContent = `${rpt.bar.drinks_sold} drinks • ${rpt.bar.orders_count} orders`;
            document.getElementById('repKitchenRev').textContent = fmtMoney(rpt.kitchen.total_revenue);
            document.getElementById('repDailyAvg').textContent = `Daily Avg: ${fmtMoney(rpt.daily_avg_revenue)}`;

            // Reception Section
            const rec = rpt.reception;
            document.getElementById('repOccBadge').textContent = `${rec.occupancy_rate}% Occupancy`;
            document.getElementById('repRecBookings').textContent = rec.bookings_count;
            document.getElementById('repRecStatuses').textContent = `${rec.checked_in} / ${rec.checked_out} / ${rec.reserved}`;
            document.getElementById('repRecNights').textContent = `${rec.nights_sold} Nights`;
            document.getElementById('repRecAvgStay').textContent = `${rec.avg_stay_nights} Nights`;
            document.getElementById('repRecBilled').textContent = fmtMoney(rec.total_billed);
            document.getElementById('repRecCollected').textContent = fmtMoney(rec.total_collected);
            document.getElementById('repRecBalance').textContent = fmtMoney(rec.balance_due);
            document.getElementById('repRecPos').textContent = fmtMoney(rec.pos_collected);
            document.getElementById('repRecCash').textContent = fmtMoney(rec.cash_collected);
            document.getElementById('repRecTransfer').textContent = fmtMoney(rec.transfer_collected);
            document.getElementById('repRecOnline').textContent = fmtMoney(rec.online_collected);

            const rtBody = document.getElementById('repRoomTypesBody');
            rtBody.innerHTML = (rec.room_types && rec.room_types.length)
              ? rec.room_types.map(rt => `<tr><td><strong>${esc(rt.room_type)}</strong></td><td>${rt.bookings}</td><td>${rt.nights}</td><td><strong>${fmtMoney(rt.collected)}</strong></td></tr>`).join('')
              : '<tr><td colspan="4">No room bookings in this month.</td></tr>';

            const blBody = document.getElementById('repBookingsLedgerBody');
            blBody.innerHTML = (rec.bookings_list && rec.bookings_list.length)
              ? rec.bookings_list.map(b => `<tr>
                  <td>${esc(b.booking_ref)}</td>
                  <td><strong>${esc(b.guest_name)}</strong></td>
                  <td>${esc(b.room_number)} (${esc(b.room_type)})</td>
                  <td>${esc(b.check_in)} → ${esc(b.check_out)}</td>
                  <td>${b.nights}</td>
                  <td><span class="status-pill st-${esc(b.booking_status)}">${esc(b.booking_status.replace('_',' '))}</span></td>
                  <td>${fmtMoney(b.total_amount)}</td>
                  <td><strong>${fmtMoney(b.amount_paid)}</strong></td>
                </tr>`).join('')
              : '<tr><td colspan="8">No bookings recorded for this month.</td></tr>';

            // Bar Section
            const bar = rpt.bar;
            document.getElementById('repBarBadge').textContent = `${bar.drinks_sold} Drinks Sold`;
            document.getElementById('repBarOrders').textContent = bar.orders_count;
            document.getElementById('repBarDrinks').textContent = bar.drinks_sold;
            document.getElementById('repBarRevenue').textContent = fmtMoney(bar.total_revenue);
            document.getElementById('repBarAvgOrder').textContent = fmtMoney(bar.avg_order_val);
            document.getElementById('repBarPos').textContent = fmtMoney(bar.pos_sales);
            document.getElementById('repBarCash').textContent = fmtMoney(bar.cash_sales);
            document.getElementById('repBarTransfer').textContent = fmtMoney(bar.transfer_sales);
            document.getElementById('repBarRoom').textContent = fmtMoney(bar.room_sales);

            document.getElementById('repBarActiveItems').textContent = bar.stock_summary.active_items;
            document.getElementById('repBarStockBottles').textContent = bar.stock_summary.total_bottles;
            document.getElementById('repBarBreakage').textContent = bar.stock_summary.total_breakage;
            document.getElementById('repBarLowStock').textContent = bar.stock_summary.low_stock_count;

            const bsBody = document.getElementById('repBarStaffBody');
            bsBody.innerHTML = (bar.staff_breakdown && bar.staff_breakdown.length)
              ? bar.staff_breakdown.map(s => `<tr><td><strong>${esc(s.staff)}</strong></td><td>${s.orders}</td><td>${s.bottles}</td><td><strong>${fmtMoney(s.revenue)}</strong></td></tr>`).join('')
              : '<tr><td colspan="4">No bar staff sales in this month.</td></tr>';

            const dtBody = document.getElementById('repDrinksTableBody');
            dtBody.innerHTML = (bar.drinks_breakdown && bar.drinks_breakdown.length)
              ? bar.drinks_breakdown.map((d, idx) => `<tr><td>${idx + 1}</td><td><strong>${esc(d.name)}</strong></td><td>${d.qty}</td><td><strong>${fmtMoney(d.amount)}</strong></td></tr>`).join('')
              : '<tr><td colspan="4">No drink sales recorded for this month.</td></tr>';

            // Daily Revenue Audit
            document.getElementById('repKitchenTag').textContent = `Kitchen: ${fmtMoney(rpt.kitchen.total_revenue)} (${rpt.kitchen.items_sold} items)`;
            const dailyBody = document.getElementById('repDailyBody');
            dailyBody.innerHTML = (rpt.daily_breakdown && rpt.daily_breakdown.length)
              ? rpt.daily_breakdown.map(day => {
                  const tot = (day.hotel || 0) + (day.bar || 0) + (day.kitchen || 0);
                  return `<tr><td><strong>${esc(day.date)}</strong></td><td>${day.bookings}</td><td>${fmtMoney(day.hotel)}</td><td>${fmtMoney(day.bar)}</td><td>${fmtMoney(day.kitchen)}</td><td><strong>${fmtMoney(tot)}</strong></td></tr>`;
                }).join('')
              : '<tr><td colspan="6">No transactions recorded in this month.</td></tr>';

            applyReportScope();
          });
      }

      document.getElementById('btnMonthlyReportView').addEventListener('click', showMonthlyView);
      document.getElementById('btnBackToLive').addEventListener('click', () => {
        showLiveView();
        const activeBtn = document.querySelector(`.period-btn[data-period="${currentPeriod}"]`) || document.querySelector('.period-btn[data-period="yesterday"]');
        if (activeBtn) activeBtn.classList.add('active');
      });
      document.getElementById('reportMonthInput').addEventListener('change', loadMonthlyReport);
      document.getElementById('reportScopeSelect').addEventListener('change', applyReportScope);
      document.getElementById('btnReloadMonthly').addEventListener('click', loadMonthlyReport);
      document.getElementById('btnPrintMonthly').addEventListener('click', () => window.print());

      // ================================================================
      // MANAGER MASTER: ITEMS TO BUY PRIORITY CHECKLIST (STORE & KITCHEN FIRST)
      // ================================================================
      let latestAutoBuyItems = [];
      let currentBuyFilter = 'all';

      function getCheckedBuyMap() {
        try { return JSON.parse(localStorage.getItem('kc_mgr_buy_checked_v1') || '{}'); }
        catch (e) { return {}; }
      }
      function saveCheckedBuyMap(map) {
        try { localStorage.setItem('kc_mgr_buy_checked_v1', JSON.stringify(map)); } catch (e) {}
      }
      function getCustomBuyItems() {
        try { return JSON.parse(localStorage.getItem('kc_mgr_custom_buy_v1') || '[]'); }
        catch (e) { return []; }
      }
      function saveCustomBuyItems(list) {
        try { localStorage.setItem('kc_mgr_custom_buy_v1', JSON.stringify(list)); } catch (e) {}
      }

      function getCombinedBuyItems() {
        const custom = getCustomBuyItems();
        const combined = latestAutoBuyItems.concat(custom);
        combined.sort((a, b) => {
          const pa = a.priority_rank || 3;
          const pb = b.priority_rank || 3;
          if (pa !== pb) return pa - pb;
          const sa = a.status === 'out' ? 0 : 1;
          const sb = b.status === 'out' ? 0 : 1;
          if (sa !== sb) return sa - sb;
          return String(a.name || '').localeCompare(String(b.name || ''));
        });
        return combined;
      }

      function renderItemsToBuy() {
        const tbody = document.getElementById('itemsToBuyBody');
        if (!tbody) return;
        const checkedMap = getCheckedBuyMap();
        const allItems = getCombinedBuyItems();

        const pendingTotal = allItems.filter(it => !checkedMap[it.key]).length;
        const topBadge = document.getElementById('topBuyBadgeCount');
        if (topBadge) topBadge.textContent = pendingTotal;
        const sumTag = document.getElementById('buyChecklistSummaryTag');
        if (sumTag) {
          sumTag.textContent = `${pendingTotal} Pending / ${allItems.length} Total`;
          sumTag.className = pendingTotal > 0 ? 'tag warn' : 'tag ok';
        }

        const filtered = allItems.filter(it => {
          if (currentBuyFilter === 'out') return it.status === 'out';
          if (currentBuyFilter !== 'all') return it.source === currentBuyFilter;
          return true;
        });

        if (!filtered.length) {
          tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:20px; color:#059669; font-weight:700;">✅ No items currently need buying in this filter.</td></tr>';
          return;
        }

        tbody.innerHTML = filtered.map(it => {
          const isDone = !!checkedMap[it.key];
          const priBadge = it.source === 'Store'
            ? '<span style="background:#fee2e2; color:#b91c1c; padding:3px 8px; border-radius:999px; font-size:0.7rem; font-weight:800;">🔴 P1: STORE</span>'
            : (it.source === 'Kitchen'
              ? '<span style="background:#ffedd5; color:#c2410c; padding:3px 8px; border-radius:999px; font-size:0.7rem; font-weight:800;">🟠 P2: KITCHEN</span>'
              : '<span style="background:#dbeafe; color:#1d4ed8; padding:3px 8px; border-radius:999px; font-size:0.7rem; font-weight:800;">🔵 BAR</span>');
          const urgBadge = it.status === 'out'
            ? '<span style="color:#dc2626; font-weight:800; font-size:0.76rem;">🚨 RAN OUT</span>'
            : (it.is_custom
              ? '<span style="color:#0369a1; font-weight:700; font-size:0.76rem;">📝 Manual</span>'
              : '<span style="color:#d97706; font-weight:800; font-size:0.76rem;">⚠️ About to Finish</span>');
          const rowStyle = isDone ? 'opacity:0.55; text-decoration:line-through; background:#f8fafc;' : '';
          const remTxt = it.is_custom ? 'Custom Item' : `${it.remaining} / ${it.min_level} ${esc(it.unit || '')}`;
          const delBtn = it.is_custom
            ? `<button type="button" onclick="window.kcMgrRemoveCustomBuy('${esc(it.key)}')" style="border:none; background:none; color:#dc2626; cursor:pointer; font-weight:800;" title="Remove">✕</button>`
            : '';

          return `
            <tr style="${rowStyle}">
              <td style="text-align:center;">
                <input type="checkbox" ${isDone ? 'checked' : ''} style="width:18px; height:18px; cursor:pointer;" onchange="window.kcMgrToggleBuy('${esc(it.key)}', this.checked)">
              </td>
              <td>${priBadge}</td>
              <td><strong>${esc(it.name)}</strong></td>
              <td>${esc(it.category || it.source)}</td>
              <td><strong>${remTxt}</strong></td>
              <td>${urgBadge}</td>
              <td style="text-align:center;">${delBtn}</td>
            </tr>
          `;
        }).join('');
      }

      window.kcMgrToggleBuy = function(key, checked) {
        const map = getCheckedBuyMap();
        if (checked) map[key] = true;
        else delete map[key];
        saveCheckedBuyMap(map);
        renderItemsToBuy();
      };

      window.kcMgrRemoveCustomBuy = function(key) {
        const list = getCustomBuyItems().filter(x => x.key !== key);
        saveCustomBuyItems(list);
        renderItemsToBuy();
      };

      document.querySelectorAll('#buyFilterBtns [data-buy-filter]').forEach(btn => {
        btn.addEventListener('click', () => {
          document.querySelectorAll('#buyFilterBtns [data-buy-filter]').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          currentBuyFilter = btn.getAttribute('data-buy-filter');
          renderItemsToBuy();
        });
      });

      const customBuyForm = document.getElementById('customBuyForm');
      if (customBuyForm) {
        customBuyForm.addEventListener('submit', (e) => {
          e.preventDefault();
          const nameEl = document.getElementById('customBuyName');
          const srcEl = document.getElementById('customBuySource');
          const name = (nameEl.value || '').trim();
          if (!name) return;
          const src = srcEl.value || 'Store';
          const list = getCustomBuyItems();
          list.push({
            key: 'custom_' + Date.now(),
            source: src,
            priority_rank: src === 'Store' ? 1 : (src === 'Kitchen' ? 2 : 3),
            status: 'out',
            name: name,
            category: src + ' Request',
            remaining: 0,
            min_level: 0,
            unit: '',
            is_custom: true
          });
          saveCustomBuyItems(list);
          nameEl.value = '';
          renderItemsToBuy();
        });
      }

      const btnClearChecks = document.getElementById('btnClearBoughtChecks');
      if (btnClearChecks) {
        btnClearChecks.addEventListener('click', () => {
          saveCheckedBuyMap({});
          renderItemsToBuy();
        });
      }

      const btnScrollBuy = document.getElementById('btnScrollItemsToBuy');
      if (btnScrollBuy) {
        btnScrollBuy.addEventListener('click', () => {
          showLiveView();
          const sec = document.getElementById('itemsToBuySection');
          if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
      }

      const btnPrintBuy = document.getElementById('btnPrintBuyChecklist');
      if (btnPrintBuy) {
        btnPrintBuy.addEventListener('click', () => {
          const checkedMap = getCheckedBuyMap();
          const items = getCombinedBuyItems().filter(it => !checkedMap[it.key]);
          const rows = items.map((it, i) => `
            <tr>
              <td style="border:1px solid #cbd5e1; padding:6px; text-align:center;">☐</td>
              <td style="border:1px solid #cbd5e1; padding:6px; text-align:center;">${i + 1}</td>
              <td style="border:1px solid #cbd5e1; padding:6px; font-weight:700;">${esc(it.source === 'Store' ? 'P1: STORE' : (it.source === 'Kitchen' ? 'P2: KITCHEN' : 'BAR'))}</td>
              <td style="border:1px solid #cbd5e1; padding:6px; font-weight:700;">${esc(it.name)}</td>
              <td style="border:1px solid #cbd5e1; padding:6px;">${it.is_custom ? 'Custom' : `${it.remaining} ${esc(it.unit || '')}`}</td>
              <td style="border:1px solid #cbd5e1; padding:6px; font-weight:700; color:${it.status==='out'?'#dc2626':'#d97706'};">${it.status==='out' ? 'RAN OUT' : 'LOW STOCK'}</td>
              <td style="border:1px solid #cbd5e1; padding:6px; min-width:85px;"></td>
            </tr>
          `).join('') || '<tr><td colspan="7" style="border:1px solid #cbd5e1; padding:14px; text-align:center;">No pending items to buy!</td></tr>';

          const win = window.open('', '_blank', 'width=960,height=740');
          if (!win) return;
          win.document.write(`<!DOCTYPE html><html><head><title>Items to Buy Checklist — Kelvin Cameo Resort</title><style>@page{size:A4 portrait;margin:12mm;}body{font-family:Inter,Arial,sans-serif;color:#0f172a;padding:10px;}</style></head><body>
            <h2 style="margin:0 0 4px; color:#09172e;">KELVIN CAMEO RESORT HOTEL &amp; SUITES (RC 1513032)</h2>
            <div style="font-size:12px; font-weight:800; color:#b91c1c; margin-bottom:12px;">MANAGER PRIORITY PURCHASE CHECKLIST (1. STORE &bull; 2. KITCHEN &bull; 3. BAR) — ${new Date().toLocaleDateString()}</div>
            <table style="width:100%; border-collapse:collapse; font-size:12px;">
              <thead><tr style="background:#f1f5f9;">
                <th style="border:1px solid #cbd5e1; padding:6px; width:34px;">Tick</th>
                <th style="border:1px solid #cbd5e1; padding:6px; width:34px;">S/N</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Priority</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Item to Buy</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Remaining</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Status</th>
                <th style="border:1px solid #cbd5e1; padding:6px;">Qty / Price</th>
              </tr></thead>
              <tbody>${rows}</tbody>
            </table>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:30px; margin-top:28px; font-size:12px;">
              <div><strong>Approved By (Manager):</strong><div style="border-bottom:1px solid #334155; height:28px; margin-top:8px;"></div></div>
              <div><strong>Purchased By (Procurement / Store):</strong><div style="border-bottom:1px solid #334155; height:28px; margin-top:8px;"></div></div>
            </div>
            <script>window.onload=function(){window.print();};<\/script>
          </body></html>`);
          win.document.close();
        });
      }

      window.kcMetricsRefresh = loadMetrics;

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
  <?php if (function_exists('kc_render_staff_assistant')) kc_render_staff_assistant('metrics'); ?>
</body>
</html>
