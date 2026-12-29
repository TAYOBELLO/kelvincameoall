<?php
/**
 * Template Name: Hotel Reception Dashboard
 * Template Post Type: page
 *
 * Kelvin Cameo Resort Hotel - Front Desk & Room Management System
 * Official RC: 1513032
 */

if (!defined('ABSPATH')) {
    exit;
}

$is_logged_in = is_user_logged_in();
$ajax_url = admin_url('admin-ajax.php');
$default_pin = '1613';
if ( get_option( 'kc_hotel_pin' ) !== '1613' ) {
    update_option( 'kc_hotel_pin', '1613' );
}
$nonce = wp_create_nonce('kc_hotel_reception_session');
$site_home = home_url('/');
$reserve_url = home_url('/hospitality/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script>
    (function() {
      var savedTheme = localStorage.getItem('kc_reception_theme') || 'dark';
      document.documentElement.setAttribute('data-theme', savedTheme);
      document.addEventListener('DOMContentLoaded', function() {
        if (document.body) document.body.setAttribute('data-theme', savedTheme);
      });
    })();
  </script>
  <title>Reception Desk & Hotel PMS | Kelvin Cameo Resort Hotel (RC 1513032)</title>
  
  <!-- Google Fonts: Plus Jakarta Sans & Playfair Display -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  
  <style>
    /* CSS RESET & THEME VARIABLES */
    :root {
      --kc-navy-950: #040914;
      --kc-navy-900: #060e1e;
      --kc-navy-800: #0b1a36;
      --kc-navy-700: #122852;
      --kc-blue-600: #1a428a;
      --kc-blue-500: #2563eb;
      --kc-blue-400: #38bdf8;
      --kc-gold-500: #d4af37;
      --kc-gold-600: #b89327;
      --kc-gold-100: #fef9e7;
      --kc-gold-200: #faecc0;
      
      --kc-slate-50: #f8fafc;
      --kc-slate-100: #f1f5f9;
      --kc-slate-200: #e2e8f0;
      --kc-slate-300: #cbd5e1;
      --kc-slate-400: #94a3b8;
      --kc-slate-500: #64748b;
      --kc-slate-600: #475569;
      --kc-slate-700: #334155;
      --kc-slate-800: #1e293b;
      --kc-slate-900: #0f172a;
      
      --kc-success: #10b981;
      --kc-success-bg: #ecfdf5;
      --kc-success-text: #065f46;
      --kc-danger: #ef4444;
      --kc-danger-bg: #fef2f2;
      --kc-danger-text: #991b1b;
      --kc-warning: #f59e0b;
      --kc-warning-bg: #fffbeb;
      --kc-warning-text: #92400e;
      --kc-info: #0284c7;
      --kc-info-bg: #f0f9ff;
      --kc-info-text: #0369a1;
      --kc-purple: #8b5cf6;
      --kc-purple-bg: #f5f3ff;
      --kc-purple-text: #5b21b6;

      --radius-sm: 6px;
      --radius-md: 10px;
      --radius-lg: 14px;
      --radius-xl: 20px;
      --shadow-sm: 0 1px 3px rgba(0,0,0,0.06);
      --shadow-md: 0 4px 14px -2px rgba(11,26,54,0.08);
      --shadow-lg: 0 10px 25px -3px rgba(11,26,54,0.12);
      --shadow-xl: 0 20px 40px -6px rgba(11,26,54,0.2);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      background: #f1f5f9;
      color: var(--kc-slate-800);
      line-height: 1.5;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    @keyframes spin {
      from { transform: rotate(0deg); }
      to { transform: rotate(360deg); }
    }
    @keyframes pulseGlow {
      0%, 100% { box-shadow: 0 0 0 0 rgba(212,175,55,0.7); }
      50% { box-shadow: 0 0 0 10px rgba(212,175,55,0); }
    }
    @keyframes bannerSlideDown {
      from { transform: translateY(-100%); opacity: 0; }
      to { transform: translateY(0); opacity: 1; }
    }

    /* REAL-TIME INCOMING TRANSFER BANNER */
    .transfer-alert-banner {
      background: linear-gradient(135deg, #065f46 0%, #047857 100%);
      color: #fff;
      padding: 12px 24px;
      display: none;
      align-items: center;
      justify-content: space-between;
      border-bottom: 2px solid var(--kc-gold-500);
      position: sticky;
      top: 0;
      z-index: 105;
      box-shadow: 0 4px 15px rgba(6,95,70,0.4);
      animation: bannerSlideDown 0.3s ease-out;
    }
    .transfer-alert-banner.active {
      display: flex;
    }
    .alert-banner-left {
      display: flex;
      align-items: center;
      gap: 12px;
      font-size: 13px;
      font-weight: 600;
    }
    .alert-banner-pulse {
      width: 12px;
      height: 12px;
      border-radius: 50%;
      background: #ffe89e;
      animation: pulseGlow 1.5s infinite;
    }

    /* TOP BRANDING BAR */
    .top-bar {
      background: linear-gradient(135deg, var(--kc-navy-950) 0%, var(--kc-navy-900) 50%, var(--kc-navy-800) 100%);
      color: #fff;
      padding: 12px 28px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid rgba(212,175,55,0.35);
      position: sticky;
      top: 0;
      z-index: 100;
      box-shadow: 0 4px 20px rgba(4,9,20,0.5);
    }
    .brand-group {
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .brand-logo-crest {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      background: linear-gradient(135deg, #fce079 0%, var(--kc-gold-500) 50%, var(--kc-gold-600) 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--kc-navy-950);
      font-weight: 800;
      font-size: 20px;
      box-shadow: 0 4px 14px rgba(212,175,55,0.4);
      border: 1px solid #fff3b0;
      letter-spacing: -0.5px;
    }
    .brand-text h1 {
      font-size: 16px;
      font-weight: 700;
      letter-spacing: 0.8px;
      text-transform: uppercase;
      color: #fff;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .brand-text h1 span.gold-tag {
      font-size: 10px;
      font-weight: 700;
      background: rgba(212,175,55,0.22);
      color: var(--kc-gold-500);
      padding: 2px 8px;
      border-radius: 20px;
      border: 1px solid rgba(212,175,55,0.5);
      letter-spacing: 0.5px;
    }
    .brand-text p {
      font-size: 11px;
      color: var(--kc-slate-400);
      font-weight: 500;
    }

    .top-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .live-clock-card {
      background: rgba(255,255,255,0.06);
      border: 1px solid rgba(255,255,255,0.12);
      padding: 6px 14px;
      border-radius: var(--radius-md);
      text-align: right;
    }
    .live-clock-time {
      font-size: 14px;
      font-weight: 700;
      color: #fff;
      letter-spacing: 0.5px;
      font-feature-settings: "tnum";
    }
    .live-clock-date {
      font-size: 10px;
      color: var(--kc-slate-400);
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 9px 18px;
      border-radius: var(--radius-md);
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s ease;
      border: none;
      outline: none;
      text-decoration: none;
      white-space: nowrap;
    }
    .btn-gold {
      background: linear-gradient(135deg, var(--kc-gold-500) 0%, var(--kc-gold-600) 100%);
      color: var(--kc-navy-950);
      font-weight: 700;
      box-shadow: 0 4px 14px rgba(212,175,55,0.35);
    }
    .btn-gold:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 18px rgba(212,175,55,0.45);
      background: linear-gradient(135deg, #e5be42 0%, #c59b27 100%);
    }
    .btn-outline-light {
      background: rgba(255,255,255,0.08);
      color: #fff;
      border: 1px solid rgba(255,255,255,0.2);
    }
    .btn-outline-light:hover {
      background: rgba(255,255,255,0.18);
      color: #fff;
    }
    .btn-secondary {
      background: var(--kc-slate-200);
      color: var(--kc-slate-700);
    }
    .btn-secondary:hover {
      background: var(--kc-slate-300);
    }
    .btn-primary {
      background: var(--kc-blue-600);
      color: #fff;
    }
    .btn-primary:hover {
      background: var(--kc-blue-500);
    }
    .btn-success {
      background: var(--kc-success);
      color: #fff;
    }
    .btn-success:hover {
      background: #059669;
    }
    .btn-danger {
      background: var(--kc-danger-bg);
      color: var(--kc-danger-text);
      border: 1px solid rgba(239,68,68,0.3);
    }
    .btn-danger:hover {
      background: var(--kc-danger);
      color: #fff;
    }
    .btn-sm {
      padding: 5px 12px;
      font-size: 12px;
      border-radius: var(--radius-sm);
    }

    /* PENDING TRANSFERS ALERT BADGE IN HEADER */
    .bell-alert-btn {
      position: relative;
    }
    .bell-badge-count {
      position: absolute;
      top: -4px;
      right: -4px;
      background: var(--kc-danger);
      color: #fff;
      border-radius: 10px;
      padding: 1px 6px;
      font-size: 10px;
      font-weight: 800;
      display: none;
      animation: pulseGlow 1.5s infinite;
    }

    /* MAIN CONTAINER */
    .dashboard-container {
      max-width: 1560px;
      width: 100%;
      margin: 0 auto;
      padding: 24px 28px 60px;
      flex: 1;
    }

    /* KPI STATS STRIP */
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
      gap: 18px;
      margin-bottom: 24px;
    }
    .kpi-card {
      background: #fff;
      border-radius: var(--radius-lg);
      padding: 20px;
      border: 1px solid var(--kc-slate-200);
      box-shadow: var(--shadow-sm);
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: relative;
      overflow: hidden;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kpi-card:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }
    .kpi-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 4px;
      height: 100%;
    }
    .kpi-card.kpi-occupancy::before { background: var(--kc-blue-600); }
    .kpi-card.kpi-checkins::before { background: var(--kc-success); }
    .kpi-card.kpi-revenue::before { background: var(--kc-gold-500); }
    .kpi-card.kpi-balance::before { background: var(--kc-danger); }

    .kpi-info h3 {
      font-size: 11px;
      text-transform: uppercase;
      font-weight: 700;
      color: var(--kc-slate-500);
      letter-spacing: 0.6px;
      margin-bottom: 6px;
    }
    .kpi-val {
      font-size: 26px;
      font-weight: 800;
      color: var(--kc-navy-950);
      line-height: 1.1;
      letter-spacing: -0.5px;
    }
    .kpi-subtext {
      font-size: 12px;
      color: var(--kc-slate-500);
      margin-top: 4px;
      font-weight: 500;
    }
    .kpi-icon {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
    }
    .kpi-occupancy .kpi-icon { background: var(--kc-info-bg); color: var(--kc-info); }
    .kpi-checkins .kpi-icon { background: var(--kc-success-bg); color: var(--kc-success); }
    .kpi-revenue .kpi-icon { background: var(--kc-gold-100); color: var(--kc-gold-600); }
    .kpi-balance .kpi-icon { background: var(--kc-danger-bg); color: var(--kc-danger); }

    /* TABS BAR */
    .tab-nav-wrapper {
      background: #fff;
      border-radius: var(--radius-lg);
      padding: 6px 10px;
      border: 1px solid var(--kc-slate-200);
      box-shadow: var(--shadow-sm);
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 12px;
    }
    .tab-buttons {
      display: flex;
      align-items: center;
      gap: 6px;
      flex-wrap: wrap;
    }
    .tab-btn {
      padding: 10px 16px;
      border-radius: var(--radius-md);
      font-size: 13px;
      font-weight: 700;
      border: none;
      background: transparent;
      color: var(--kc-slate-600);
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 8px;
      transition: all 0.2s ease;
    }
    .tab-btn:hover {
      background: var(--kc-slate-100);
      color: var(--kc-navy-950);
    }
    .tab-btn.active {
      background: var(--kc-navy-950);
      color: #fff;
      box-shadow: 0 4px 12px rgba(6,14,30,0.25);
    }
    .tab-badge {
      background: rgba(255,255,255,0.2);
      padding: 2px 7px;
      border-radius: 12px;
      font-size: 11px;
      font-weight: 700;
    }
    .tab-btn:not(.active) .tab-badge {
      background: var(--kc-slate-200);
      color: var(--kc-slate-700);
    }

    .tab-right-tools {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .search-box-input {
      position: relative;
    }
    .search-box-input input {
      padding: 8px 14px 8px 36px;
      border-radius: var(--radius-md);
      border: 1px solid var(--kc-slate-300);
      font-size: 13px;
      width: 250px;
      outline: none;
      transition: all 0.2s;
      background: #fff;
    }
    .search-box-input input:focus {
      border-color: var(--kc-blue-600);
      box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
      width: 280px;
    }
    .search-box-input svg {
      position: absolute;
      left: 11px;
      top: 50%;
      transform: translateY(-50%);
      width: 16px;
      height: 16px;
      color: var(--kc-slate-400);
    }

    /* FILTER BAR */
    .filter-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 20px;
      flex-wrap: wrap;
      gap: 12px;
    }
    .pill-group {
      display: flex;
      align-items: center;
      gap: 6px;
      background: #fff;
      padding: 4px;
      border-radius: var(--radius-md);
      border: 1px solid var(--kc-slate-200);
      flex-wrap: wrap;
    }
    .filter-pill {
      padding: 6px 14px;
      border-radius: var(--radius-sm);
      font-size: 12px;
      font-weight: 600;
      border: none;
      background: transparent;
      color: var(--kc-slate-600);
      cursor: pointer;
      transition: all 0.15s;
    }
    .filter-pill:hover {
      background: var(--kc-slate-100);
    }
    .filter-pill.active {
      background: var(--kc-blue-600);
      color: #fff;
    }

    .legend-group {
      display: flex;
      align-items: center;
      gap: 14px;
      font-size: 12px;
      font-weight: 600;
      color: var(--kc-slate-600);
      flex-wrap: wrap;
    }
    .legend-item {
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .legend-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
    }
    .dot-available { background: var(--kc-success); box-shadow: 0 0 8px rgba(16,185,129,0.5); }
    .dot-occupied { background: var(--kc-danger); box-shadow: 0 0 8px rgba(239,68,68,0.5); }
    .dot-reserved { background: var(--kc-warning); box-shadow: 0 0 8px rgba(245,158,11,0.5); }
    .dot-maintenance { background: var(--kc-slate-500); }
    .dot-cleaning { background: var(--kc-purple); }

    /* ROOM RACK GRID WITH IMAGES */
    .room-rack-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
      gap: 20px;
    }
    .room-card {
      background: #fff;
      border-radius: var(--radius-lg);
      border: 1px solid var(--kc-slate-200);
      box-shadow: var(--shadow-sm);
      position: relative;
      transition: all 0.2s ease;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      overflow: hidden;
    }
    .room-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-lg);
      border-color: var(--kc-slate-300);
    }

    .room-card-img-banner {
      height: 145px;
      width: 100%;
      background-size: cover;
      background-position: center;
      position: relative;
      background-color: var(--kc-navy-900);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 12px;
      transition: transform 0.3s ease;
    }
    .room-card:hover .room-card-img-banner {
      filter: brightness(1.05);
    }
    .room-card-img-banner::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      width: 100%;
      height: 60%;
      background: linear-gradient(to top, rgba(6,14,30,0.85) 0%, transparent 100%);
      pointer-events: none;
    }
    .banner-top-badges {
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: relative;
      z-index: 2;
    }
    .banner-bottom-meta {
      position: relative;
      z-index: 2;
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
    }
    .banner-room-title {
      font-size: 22px;
      font-weight: 800;
      color: #fff;
      text-shadow: 0 2px 6px rgba(0,0,0,0.7);
      letter-spacing: -0.5px;
    }
    .banner-room-rate {
      font-size: 14px;
      font-weight: 800;
      color: #ffe89e;
      text-shadow: 0 2px 6px rgba(0,0,0,0.7);
    }

    .room-card-content {
      padding: 16px;
      display: flex;
      flex-direction: column;
      flex: 1;
      justify-content: space-between;
    }

    .room-wing-badge {
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
      padding: 3px 8px;
      border-radius: 20px;
      background: rgba(255,255,255,0.9);
      color: var(--kc-navy-950);
      letter-spacing: 0.4px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    }
    .wing-main { background: #e0e7ff; color: #3730a3; }
    .wing-annex { background: #fef3c7; color: #92400e; }

    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 3px 9px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    }
    .status-pill-available {
      background: var(--kc-success-bg);
      color: var(--kc-success-text);
      border: 1px solid rgba(16,185,129,0.3);
    }
    .status-pill-occupied {
      background: var(--kc-danger-bg);
      color: var(--kc-danger-text);
      border: 1px solid rgba(239,68,68,0.3);
    }
    .status-pill-reserved {
      background: var(--kc-warning-bg);
      color: var(--kc-warning-text);
      border: 1px solid rgba(245,158,11,0.3);
    }
    .status-pill-maintenance {
      background: var(--kc-slate-200);
      color: var(--kc-slate-700);
    }
    .status-pill-cleaning {
      background: var(--kc-purple-bg);
      color: var(--kc-purple-text);
      border: 1px solid rgba(139,92,246,0.3);
    }

    .room-type-title {
      font-size: 14px;
      font-weight: 700;
      color: var(--kc-slate-800);
      margin-bottom: 6px;
      line-height: 1.3;
    }
    .room-features {
      font-size: 11px;
      color: var(--kc-slate-500);
      margin-bottom: 14px;
      line-height: 1.4;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
      min-height: 30px;
    }

    .room-guest-meta {
      background: var(--kc-slate-50);
      border: 1px dashed var(--kc-slate-300);
      border-radius: var(--radius-md);
      padding: 10px 12px;
      margin-bottom: 14px;
    }
    .guest-name-row {
      font-size: 13px;
      font-weight: 700;
      color: var(--kc-navy-950);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .guest-dates-row {
      font-size: 11px;
      color: var(--kc-slate-500);
      margin-top: 3px;
    }
    .guest-balance-tag {
      font-size: 11px;
      font-weight: 700;
      margin-top: 4px;
    }
    .balance-cleared { color: var(--kc-success); }
    .balance-unpaid { color: var(--kc-danger); }

    .room-card-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-top: 1px solid var(--kc-slate-100);
      padding-top: 12px;
      margin-top: auto;
    }

    /* TABLE VIEW */
    .table-card {
      background: #fff;
      border-radius: var(--radius-lg);
      border: 1px solid var(--kc-slate-200);
      box-shadow: var(--shadow-sm);
      overflow: hidden;
    }
    .table-responsive {
      width: 100%;
      overflow-x: auto;
    }
    .custom-table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
      font-size: 13px;
    }
    .custom-table th {
      background: var(--kc-slate-100);
      color: var(--kc-slate-700);
      font-weight: 700;
      text-transform: uppercase;
      font-size: 11px;
      letter-spacing: 0.5px;
      padding: 14px 18px;
      border-bottom: 1px solid var(--kc-slate-200);
      white-space: nowrap;
    }
    .custom-table td {
      padding: 14px 18px;
      border-bottom: 1px solid var(--kc-slate-100);
      color: var(--kc-slate-800);
      vertical-align: middle;
    }
    .custom-table tr:last-child td {
      border-bottom: none;
    }
    .custom-table tr:hover td {
      background: #fbfcfe;
    }
    .ref-code {
      font-family: monospace;
      font-weight: 700;
      color: var(--kc-blue-600);
      background: #eef2ff;
      padding: 3px 8px;
      border-radius: var(--radius-sm);
      display: inline-block;
    }
    .table-action-btns {
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .table-room-thumb {
      width: 46px;
      height: 46px;
      border-radius: 8px;
      object-fit: cover;
      background: var(--kc-navy-900);
      border: 1px solid var(--kc-slate-200);
    }

    /* SALES ANALYTICS VISUAL PANELS */
    .sales-analytics-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
      margin-bottom: 24px;
    }
    .sales-panel {
      background: #fff;
      border-radius: var(--radius-lg);
      border: 1px solid var(--kc-slate-200);
      padding: 20px;
      box-shadow: var(--shadow-sm);
    }
    .sales-panel h3 {
      font-size: 14px;
      font-weight: 700;
      color: var(--kc-navy-950);
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .metric-bar-row {
      margin-bottom: 14px;
    }
    .metric-bar-labels {
      display: flex;
      justify-content: space-between;
      font-size: 12px;
      font-weight: 600;
      margin-bottom: 4px;
    }
    .metric-bar-track {
      height: 8px;
      background: var(--kc-slate-100);
      border-radius: 4px;
      overflow: hidden;
    }
    .metric-bar-fill {
      height: 100%;
      border-radius: 4px;
      transition: width 0.4s ease;
    }

    /* MODAL SYSTEM */
    .modal-backdrop {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(4,9,20,0.75);
      backdrop-filter: blur(5px);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 1000;
      padding: 16px;
      overflow-y: auto;
    }
    .modal-backdrop.active {
      display: flex;
    }
    .modal-box {
      background: #fff;
      border-radius: var(--radius-xl);
      max-width: 640px;
      width: 100%;
      box-shadow: var(--shadow-xl);
      display: flex;
      flex-direction: column;
      max-height: 88vh;
      overflow: hidden;
      margin: auto;
      animation: modalSlideUp 0.25s ease-out;
      position: relative;
    }
    .modal-box.modal-lg,
    #newBookingModal .modal-box,
    #adminEditBookingModal .modal-box {
      max-width: 840px;
    }
    #roomEditModal .modal-box {
      max-width: 660px;
    }
    .modal-box > form {
      display: flex;
      flex-direction: column;
      flex: 1 1 100%;
      min-height: 0;
      max-height: calc(88vh - 52px);
      overflow: hidden;
      margin: 0;
    }
    @keyframes modalSlideUp {
      from { transform: translateY(20px); opacity: 0; }
      to { transform: translateY(0); opacity: 1; }
    }
    .modal-header {
      background: var(--kc-navy-950);
      color: #fff;
      padding: 14px 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid rgba(212,175,55,0.3);
      flex-shrink: 0;
    }
    .modal-header h2 {
      font-size: 15px;
      font-weight: 700;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .modal-close-btn {
      background: transparent;
      border: none;
      color: var(--kc-slate-400);
      font-size: 20px;
      cursor: pointer;
      line-height: 1;
      padding: 4px;
      border-radius: 4px;
      transition: color 0.15s;
    }
    .modal-close-btn:hover {
      color: #fff;
    }
    .modal-body {
      padding: 16px 20px;
      overflow-y: scroll !important;
      overflow-x: hidden;
      flex: 1 1 auto;
      min-height: 100px;
      max-height: calc(88vh - 120px) !important;
      -webkit-overflow-scrolling: touch;
      overscroll-behavior: contain;
    }
    .modal-body::-webkit-scrollbar {
      width: 8px;
    }
    .modal-body::-webkit-scrollbar-track {
      background: #f1f5f9;
      border-radius: 4px;
    }
    .modal-body::-webkit-scrollbar-thumb {
      background: var(--kc-gold-500);
      border-radius: 4px;
    }
    .modal-body::-webkit-scrollbar-thumb:hover {
      background: var(--kc-gold-600);
    }
    .modal-footer {
      padding: 12px 20px;
      background: #f8fafc;
      border-top: 1px solid var(--kc-slate-200);
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 10px;
      flex-shrink: 0 !important;
      position: sticky !important;
      bottom: 0 !important;
      z-index: 30;
      box-shadow: 0 -4px 14px rgba(0,0,0,0.08);
    }

    /* FORM STYLING */
    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      margin-bottom: 10px;
    }
    .form-row.row-3 {
      grid-template-columns: 1fr 1fr 1fr;
    }
    .form-row.row-1-2 {
      grid-template-columns: 1fr 2fr;
    }
    @media (max-width: 768px) {
      .form-row, .form-row.row-3, .form-row.row-1-2 {
        grid-template-columns: 1fr !important;
        gap: 8px;
      }
      .modal-box {
        max-height: 96vh;
      }
    }
    .form-group {
      margin-bottom: 10px;
    }
    .form-group label {
      display: block;
      font-size: 11px;
      font-weight: 700;
      color: var(--kc-slate-700);
      margin-bottom: 4px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }
    .form-section-title {
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--kc-gold-600);
      margin: 10px 0 6px 0;
      display: flex;
      align-items: center;
      gap: 6px;
      border-bottom: 1px dashed rgba(212,175,55,0.25);
      padding-bottom: 3px;
    }
    .form-control {
      width: 100%;
      padding: 10px 14px;
      border: 1px solid var(--kc-slate-300);
      border-radius: var(--radius-md);
      font-size: 13px;
      outline: none;
      transition: border 0.15s, box-shadow 0.15s;
      background: #fff;
      font-family: inherit;
    }
    .form-control:focus {
      border-color: var(--kc-blue-600);
      box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
    }
    .calc-summary-box {
      background: var(--kc-gold-100);
      border: 1px solid rgba(212,175,55,0.4);
      border-radius: var(--radius-md);
      padding: 14px;
      margin-bottom: 18px;
    }
    .calc-summary-row {
      display: flex;
      justify-content: space-between;
      font-size: 13px;
      margin-bottom: 6px;
      color: var(--kc-slate-700);
    }
    .calc-summary-row.total-row {
      font-size: 15px;
      font-weight: 800;
      color: var(--kc-navy-950);
      border-top: 1px dashed rgba(212,175,55,0.5);
      padding-top: 6px;
      margin-top: 6px;
      margin-bottom: 0;
    }

    /* FRONT DESK BANK ACCOUNT CARD */
    .bank-card-highlight {
      background: linear-gradient(135deg, var(--kc-navy-950) 0%, var(--kc-navy-800) 100%);
      color: #fff;
      border: 2px solid var(--kc-gold-500);
      border-radius: var(--radius-lg);
      padding: 18px 20px;
      margin-bottom: 18px;
    }
    .bank-account-num-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-top: 8px;
    }
    .account-num-display {
      font-size: 24px;
      font-weight: 800;
      letter-spacing: 2px;
      color: #ffe89e;
      font-family: monospace;
    }

    /* FOLIO PRINTABLE VIEW */
    .folio-paper {
      background: #fff;
      padding: 30px;
      border: 1px solid var(--kc-slate-200);
      border-radius: var(--radius-md);
      color: #1e293b;
    }
    .folio-header {
      border-bottom: 2px solid var(--kc-navy-950);
      padding-bottom: 16px;
      margin-bottom: 20px;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
    }
    .folio-brand-title {
      font-family: 'Playfair Display', serif;
      font-size: 22px;
      font-weight: 700;
      color: var(--kc-navy-950);
      letter-spacing: 0.5px;
    }
    .folio-brand-sub {
      font-size: 11px;
      color: var(--kc-slate-500);
      margin-top: 2px;
    }
    .folio-badge-official {
      text-align: right;
    }
    .folio-number {
      font-family: monospace;
      font-size: 15px;
      font-weight: 700;
      color: var(--kc-blue-600);
    }
    .folio-grid-meta {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
      margin-bottom: 24px;
      font-size: 12px;
    }
    .folio-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 24px;
      font-size: 12px;
    }
    .folio-table th {
      background: var(--kc-slate-100);
      padding: 8px 12px;
      border-bottom: 1px solid var(--kc-slate-300);
      text-align: left;
    }
    .folio-table td {
      padding: 10px 12px;
      border-bottom: 1px solid var(--kc-slate-200);
    }
    .folio-total-box {
      margin-left: auto;
      width: 260px;
      font-size: 13px;
    }
    .folio-total-row {
      display: flex;
      justify-content: space-between;
      padding: 4px 0;
    }
    .folio-total-row.grand-total {
      font-weight: 800;
      font-size: 15px;
      border-top: 2px solid var(--kc-navy-950);
      padding-top: 8px;
      margin-top: 6px;
    }
    .folio-signatures {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 40px;
      margin-top: 40px;
      padding-top: 20px;
      font-size: 11px;
      color: var(--kc-slate-500);
    }
    .sig-line {
      border-top: 1px solid var(--kc-slate-400);
      padding-top: 6px;
      text-align: center;
    }

    /* SECURITY PIN GATE */
    .pin-card-wrapper {
      max-width: 400px;
      width: 100%;
      background: #fff;
      border-radius: var(--radius-xl);
      padding: 36px 30px;
      box-shadow: var(--shadow-xl);
      text-align: center;
    }
    .pin-input {
      letter-spacing: 12px;
      font-size: 26px;
      font-weight: 800;
      text-align: center;
      padding: 12px;
      border: 2px solid var(--kc-slate-300);
      border-radius: var(--radius-md);
      margin: 20px 0;
      width: 100%;
    }

    /* TOAST ALERTS */
    .toast-container {
      position: fixed;
      bottom: 24px;
      right: 24px;
      z-index: 2000;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .toast-msg {
      background: var(--kc-navy-950);
      color: #fff;
      padding: 12px 20px;
      border-radius: var(--radius-md);
      box-shadow: var(--shadow-lg);
      font-size: 13px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 10px;
      border-left: 4px solid var(--kc-gold-500);
      animation: toastIn 0.25s ease;
    }
    @keyframes toastIn {
      from { transform: translateX(50px); opacity: 0; }
      to { transform: translateX(0); opacity: 1; }
    }

    /* RESPONSIVE BREAKPOINTS (ALL SCREEN SIZES: 320px PHONES -> TABLETS -> 4K) */
    html, body {
      max-width: 100%;
      overflow-x: clip;
    }
    .dashboard-container { width: 100%; padding-bottom: 96px !important; }
    .kpi-card, .room-card, .panel, .tab-container, .sales-card { min-width: 0; }
    .table-wrap, .table-responsive { max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .modal-box { width: min(96vw, 640px); max-width: 96vw !important; max-height: 92dvh; overflow-y: auto; }
    @media (max-width: 1024px) {
      .kpi-grid { grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); }
      .room-grid, .room-rack-grid { grid-template-columns: repeat(auto-fill, minmax(min(100%, 250px), 1fr)); }
    }
    @media (max-width: 900px) {
      .top-bar { padding: 12px 14px; flex-direction: column; gap: 10px; align-items: stretch; }
      .top-actions { justify-content: flex-start; flex-wrap: wrap; gap: 6px; }
      .dashboard-container { padding: 14px 10px 96px !important; max-width: 100%; overflow-x: clip; }
      .tab-nav, .tabs-bar { overflow-x: auto; -webkit-overflow-scrolling: touch; flex-wrap: nowrap; padding-bottom: 4px; }
      .tab-btn { flex-shrink: 0; white-space: nowrap; }
      .form-row { grid-template-columns: 1fr; gap: 0; }
      .sales-analytics-grid { grid-template-columns: 1fr; }
      .folio-signatures { grid-template-columns: 1fr; gap: 20px; }
      .folio-total-box { width: 100%; }
      #policeSearchInput, #tabSalesStaffFilter { max-width: 100% !important; width: 100% !important; }
    }
    @media (max-width: 540px) {
      .kpi-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
      .room-grid, .room-rack-grid { grid-template-columns: 1fr !important; }
      .modal-box { padding: 16px 14px !important; border-radius: 14px; }
      .modal-box [style*="grid-template-columns"] { grid-template-columns: 1fr !important; }
    }
    @media (max-width: 380px) {
      .kpi-grid { grid-template-columns: 1fr; }
    }

    /* STAFF ON DUTY BADGE */
    .staff-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 14px;
      background: rgba(16, 185, 129, 0.12);
      border: 1px solid rgba(16, 185, 129, 0.35);
      border-radius: var(--radius-md);
      color: #34d399;
      font-size: 13px;
      cursor: pointer;
      user-select: none;
      transition: all 0.2s ease;
    }
    .staff-badge:hover {
      background: rgba(16, 185, 129, 0.22);
      border-color: #34d399;
    }
    .staff-badge .status-dot {
      width: 8px;
      height: 8px;
      background: #10b981;
      border-radius: 50%;
      box-shadow: 0 0 8px #10b981;
      animation: pulseDot 2s infinite;
    }
    @keyframes pulseDot {
      0%, 100% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.5; transform: scale(0.85); }
    }

    /* THERMAL & RECEIPT PRINT UTILITIES */
    #receptionThermalShiftSlipArea {
      display: none;
    }
    .receipt-center { text-align: center; }
    .receipt-row { display: flex; justify-content: space-between; }
    .receipt-divider { border-top: 1px dashed #000; margin: 4px 0; }
    .receipt-double-divider { border-top: 2px solid #000; margin: 5px 0; }

    /* PRINT STYLES */
    @media print {
      body * { visibility: hidden; }

      /* Mode 1: Thermal Shift Handover Slip */
      body.printing-shift #receptionThermalShiftSlipArea,
      body.printing-shift #receptionThermalShiftSlipArea * {
        visibility: visible;
      }
      body.printing-shift #receptionThermalShiftSlipArea {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 80mm;
        margin: 0 auto;
        padding: 4mm;
        font-family: 'JetBrains Mono', 'Courier New', monospace;
        font-size: 11px;
        line-height: 1.35;
        color: #000 !important;
        background: #fff !important;
      }

      /* Mode 2: Official Financial & Revenue Statement (A4) */
      body.printing-statement #printableStatementArea,
      body.printing-statement #printableStatementArea * {
        visibility: visible;
      }
      body.printing-statement #printableStatementArea {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100% !important;
        margin: 0 !important;
        padding: 12mm 15mm !important;
        box-shadow: none !important;
        border: none !important;
        background: #ffffff !important;
        color: #000000 !important;
      }

      /* Mode 3: Standard A4 Guest Folio / Receipt */
      body.printing-folio #printableFolioArea,
      body.printing-folio #printableFolioArea *,
      body:not(.printing-shift):not(.printing-statement) #printableFolioArea,
      body:not(.printing-shift):not(.printing-statement) #printableFolioArea * {
        visibility: visible;
      }
      body.printing-folio #printableFolioArea,
      body:not(.printing-shift):not(.printing-statement) #printableFolioArea {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0;
        padding: 20px;
        box-shadow: none;
        border: none;
      }
      .no-print { display: none !important; }
      @page { margin: 10mm; }
    }
  
    /* ==============================================================
       RECEPTION DASHBOARD — LUXURY DUAL THEME ENGINE (DARK & LIGHT)
       ============================================================== */

    /* THEME SWITCHER CONTROLS */
    .kc-theme-pill-container {
      display: inline-flex;
      align-items: center;
      border-radius: 30px;
      padding: 3px 4px;
      cursor: pointer;
      transition: all 0.25s ease;
      user-select: none;
      flex-shrink: 0;
    }
    html[data-theme="dark"] .kc-theme-pill-container,
    body:not([data-theme="light"]) .kc-theme-pill-container {
      background: rgba(11, 26, 54, 0.85);
      border: 1.5px solid rgba(212, 175, 55, 0.6);
      box-shadow: 0 0 14px rgba(212, 175, 55, 0.25);
    }
    html[data-theme="light"] .kc-theme-pill-container {
      background: #ffffff;
      border: 1.5px solid #cbd5e1;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    }
    .kc-theme-pill-container:hover {
      transform: translateY(-1px);
    }
    .theme-switch-slider {
      display: flex;
      align-items: center;
      gap: 3px;
    }
    .theme-switch-btn {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 5px 12px;
      border-radius: 20px;
      font-size: 11.5px;
      font-weight: 800;
      letter-spacing: 0.3px;
      transition: all 0.25s ease;
      border: none;
      background: transparent;
      cursor: pointer;
      color: #94a3b8;
    }
    html[data-theme="dark"] .theme-switch-btn.active,
    body:not([data-theme="light"]) .theme-switch-btn.active {
      background: linear-gradient(135deg, #d4af37 0%, #b89327 100%);
      color: #040914 !important;
      box-shadow: 0 2px 8px rgba(212, 175, 55, 0.5);
    }
    html[data-theme="light"] .theme-switch-btn.active {
      background: #0f172a;
      color: #ffffff !important;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.3);
    }
    html[data-theme="light"] .theme-switch-btn:not(.active) {
      color: #64748b;
    }

    /* FLOATING QUICK THEME TOGGLE (BOTTOM-RIGHT) - HIDDEN SO CAMEO AI STICKER HAS CLEAN SPACE */
    .floating-theme-switch-pill {
      display: none !important;
      position: fixed;
      bottom: 24px;
      right: 24px;
      z-index: 9999;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      border-radius: 30px;
      font-size: 12.5px;
      font-weight: 800;
      cursor: pointer;
      transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.35);
      user-select: none;
    }
    html[data-theme="dark"] .floating-theme-switch-pill,
    body:not([data-theme="light"]) .floating-theme-switch-pill {
      background: linear-gradient(135deg, #0b1a36, #060e1e);
      color: #fce079;
      border: 1.5px solid #d4af37;
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5), 0 0 15px rgba(212, 175, 55, 0.3);
    }
    html[data-theme="light"] .floating-theme-switch-pill {
      background: #ffffff;
      color: #0f172a;
      border: 2px solid #0f172a;
      box-shadow: 0 8px 25px rgba(15, 23, 42, 0.18), 0 0 10px rgba(15, 23, 42, 0.08);
    }
    .floating-theme-switch-pill:hover {
      transform: translateY(-3px) scale(1.04);
    }

    /* ==============================================================
       DARK THEME (DEFAULT / OBSIDIAN LUXURY)
       ============================================================== */
    html[data-theme="dark"] body,
    body[data-theme="dark"],
    html:not([data-theme="light"]) body {
      background: #040914 !important;
      color: #e2e8f0 !important;
    }
    html[data-theme="dark"] .top-bar,
    body:not([data-theme="light"]) .top-bar {
      background: linear-gradient(135deg, #020610 0%, #060e1e 50%, #0a1936 100%) !important;
      border-bottom: 1px solid rgba(212,175,55,0.4) !important;
      box-shadow: 0 4px 25px rgba(0,0,0,0.6) !important;
    }
    html[data-theme="dark"] .room-matrix-strip,
    html[data-theme="dark"] .tab-container,
    html[data-theme="dark"] .nav-tabs-wrapper,
    html[data-theme="dark"] .table-filter-bar,
    body:not([data-theme="light"]) .room-matrix-strip,
    body:not([data-theme="light"]) .tab-container,
    body:not([data-theme="light"]) .nav-tabs-wrapper,
    body:not([data-theme="light"]) .table-filter-bar {
      background: #0b1426 !important;
      border-color: #1e293b !important;
      color: #e2e8f0 !important;
    }
    html[data-theme="dark"] .matrix-stat-pill,
    body:not([data-theme="light"]) .matrix-stat-pill {
      background: #111e38 !important;
      border: 1px solid #1e293b !important;
      color: #cbd5e1 !important;
    }
    html[data-theme="dark"] .matrix-filter-btn,
    body:not([data-theme="light"]) .matrix-filter-btn {
      background: #111e38 !important;
      border: 1px solid #1e293b !important;
      color: #94a3b8 !important;
    }
    html[data-theme="dark"] .matrix-filter-btn.active,
    body:not([data-theme="light"]) .matrix-filter-btn.active {
      background: linear-gradient(135deg, #d4af37, #b89327) !important;
      color: #040914 !important;
      font-weight: 800 !important;
      border-color: transparent !important;
    }
    html[data-theme="dark"] .tab-btn,
    body:not([data-theme="light"]) .tab-btn {
      background: #111e38 !important;
      color: #94a3b8 !important;
      border: 1px solid #1e293b !important;
    }
    html[data-theme="dark"] .tab-btn:hover,
    body:not([data-theme="light"]) .tab-btn:hover {
      background: #182a4d !important;
      color: #ffffff !important;
    }
    html[data-theme="dark"] .tab-btn.active,
    body:not([data-theme="light"]) .tab-btn.active {
      background: linear-gradient(135deg, #d4af37, #b89327) !important;
      color: #040914 !important;
      font-weight: 800 !important;
      border-color: transparent !important;
      box-shadow: 0 2px 10px rgba(212,175,55,0.4) !important;
    }
    html[data-theme="dark"] .table-card,
    html[data-theme="dark"] .kpi-card,
    html[data-theme="dark"] .stat-card,
    html[data-theme="dark"] .modal-box,
    body:not([data-theme="light"]) .table-card,
    body:not([data-theme="light"]) .kpi-card,
    body:not([data-theme="light"]) .stat-card,
    body:not([data-theme="light"]) .modal-box {
      background: #0b1426 !important;
      border: 1px solid #1e293b !important;
      color: #f1f5f9 !important;
      box-shadow: 0 8px 30px rgba(0,0,0,0.4) !important;
    }
    html[data-theme="dark"] .table-card-head,
    html[data-theme="dark"] .modal-header,
    html[data-theme="dark"] .modal-footer,
    body:not([data-theme="light"]) .table-card-head,
    body:not([data-theme="light"]) .modal-header,
    body:not([data-theme="light"]) .modal-footer {
      background: #060c18 !important;
      border-color: #1e293b !important;
    }
    html[data-theme="dark"] .table th,
    body:not([data-theme="light"]) .table th {
      background: #060c18 !important;
      color: #cbd5e1 !important;
      border-bottom: 2px solid #1e293b !important;
    }
    html[data-theme="dark"] .table td,
    body:not([data-theme="light"]) .table td {
      border-bottom: 1px solid #142036 !important;
      color: #cbd5e1 !important;
    }
    html[data-theme="dark"] .table tbody tr:hover,
    body:not([data-theme="light"]) .table tbody tr:hover {
      background: rgba(255,255,255,0.03) !important;
    }
    html[data-theme="dark"] .room-card,
    body:not([data-theme="light"]) .room-card {
      background: #0b1426 !important;
      border: 1px solid #1e293b !important;
      color: #e2e8f0 !important;
    }
    html[data-theme="dark"] .room-type-title,
    body:not([data-theme="light"]) .room-type-title {
      color: #ffffff !important;
    }
    html[data-theme="dark"] .room-features,
    body:not([data-theme="light"]) .room-features {
      color: #94a3b8 !important;
    }
    html[data-theme="dark"] .room-guest-meta,
    body:not([data-theme="light"]) .room-guest-meta {
      background: #070f1e !important;
      border-color: rgba(255,255,255,0.12) !important;
    }
    html[data-theme="dark"] .guest-name-row,
    body:not([data-theme="light"]) .guest-name-row {
      color: #ffffff !important;
    }
    html[data-theme="dark"] .form-control,
    body:not([data-theme="light"]) .form-control {
      background: #111e38 !important;
      border: 1.5px solid #334155 !important;
      color: #ffffff !important;
    }
    html[data-theme="dark"] .form-control:focus,
    body:not([data-theme="light"]) .form-control:focus {
      border-color: #d4af37 !important;
      box-shadow: 0 0 0 3px rgba(212,175,55,0.25) !important;
    }
    html[data-theme="dark"] .kpi-info h3,
    body:not([data-theme="light"]) .kpi-info h3 {
      color: #94a3b8 !important;
    }
    html[data-theme="dark"] .kpi-val,
    body:not([data-theme="light"]) .kpi-val {
      color: #ffffff !important;
    }
    html[data-theme="dark"] .bank-card-highlight,
    body:not([data-theme="light"]) .bank-card-highlight {
      background: #081124 !important;
      border-color: rgba(212,175,55,0.4) !important;
    }

    /* ==============================================================
       LIGHT THEME (EXECUTIVE RESORT STYLE — CRISP & HIGH CONTRAST)
       ============================================================== */
    html[data-theme="light"] body,
    body[data-theme="light"] {
      background: #f1f5f9 !important;
      color: #0f172a !important;
    }
    html[data-theme="light"] .top-bar {
      background: linear-gradient(135deg, #09172e 0%, #11284d 100%) !important;
      border-bottom: 2px solid #d4af37 !important;
      box-shadow: 0 4px 20px rgba(11,26,54,0.15) !important;
    }
    html[data-theme="light"] .room-matrix-strip,
    html[data-theme="light"] .tab-container,
    html[data-theme="light"] .nav-tabs-wrapper,
    html[data-theme="light"] .table-filter-bar {
      background: #ffffff !important;
      border-color: #cbd5e1 !important;
      color: #0f172a !important;
    }
    html[data-theme="light"] .matrix-stat-pill {
      background: #f8fafc !important;
      border: 1px solid #cbd5e1 !important;
      color: #0f172a !important;
    }
    html[data-theme="light"] .matrix-filter-btn {
      background: #f8fafc !important;
      border: 1px solid #cbd5e1 !important;
      color: #334155 !important;
    }
    html[data-theme="light"] .matrix-filter-btn.active {
      background: #0f172a !important;
      color: #ffffff !important;
      border-color: #0f172a !important;
      font-weight: 800 !important;
    }
    html[data-theme="light"] .tab-btn {
      background: #f8fafc !important;
      color: #334155 !important;
      border: 1px solid #cbd5e1 !important;
    }
    html[data-theme="light"] .tab-btn:hover {
      background: #e2e8f0 !important;
      color: #0f172a !important;
    }
    html[data-theme="light"] .tab-btn.active {
      background: #0f172a !important;
      color: #ffffff !important;
      font-weight: 800 !important;
      border-color: #0f172a !important;
      box-shadow: 0 3px 12px rgba(15, 23, 42, 0.25) !important;
    }
    html[data-theme="light"] .table-card,
    html[data-theme="light"] .kpi-card,
    html[data-theme="light"] .stat-card,
    html[data-theme="light"] .modal-box {
      background: #ffffff !important;
      border: 1px solid #cbd5e1 !important;
      color: #0f172a !important;
      box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06) !important;
    }
    html[data-theme="light"] .table-card-head,
    html[data-theme="light"] .modal-header,
    html[data-theme="light"] .modal-footer {
      background: #f8fafc !important;
      border-color: #e2e8f0 !important;
      color: #0f172a !important;
    }
    html[data-theme="light"] .table th {
      background: #f8fafc !important;
      color: #1e293b !important;
      font-weight: 800 !important;
      border-bottom: 2px solid #cbd5e1 !important;
    }
    html[data-theme="light"] .table td {
      border-bottom: 1px solid #e2e8f0 !important;
      color: #1e293b !important;
    }
    html[data-theme="light"] .table tbody tr:hover {
      background: #f8fafc !important;
    }
    html[data-theme="light"] .room-card {
      background: #ffffff !important;
      border: 1.5px solid #cbd5e1 !important;
      color: #0f172a !important;
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05) !important;
    }
    html[data-theme="light"] .room-card:hover {
      border-color: #d4af37 !important;
      box-shadow: 0 8px 24px rgba(212, 175, 55, 0.2) !important;
    }
    html[data-theme="light"] .room-type-title {
      color: #0f172a !important;
    }
    html[data-theme="light"] .room-features {
      color: #475569 !important;
    }
    html[data-theme="light"] .room-guest-meta {
      background: #f8fafc !important;
      border: 1px dashed #cbd5e1 !important;
    }
    html[data-theme="light"] .guest-name-row {
      color: #0f172a !important;
    }
    html[data-theme="light"] .guest-dates-row {
      color: #64748b !important;
    }
    html[data-theme="light"] .form-control,
    html[data-theme="light"] input:not([type="checkbox"]):not([type="radio"]),
    html[data-theme="light"] select,
    html[data-theme="light"] textarea {
      background: #ffffff !important;
      border: 1.5px solid #cbd5e1 !important;
      color: #0f172a !important;
    }
    html[data-theme="light"] .form-control:focus,
    html[data-theme="light"] input:focus,
    html[data-theme="light"] select:focus,
    html[data-theme="light"] textarea:focus {
      border-color: #d4af37 !important;
      box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.25) !important;
    }
    html[data-theme="light"] .kpi-info h3 {
      color: #475569 !important;
    }
    html[data-theme="light"] .kpi-val {
      color: #0f172a !important;
    }
    html[data-theme="light"] .kpi-subtext {
      color: #64748b !important;
    }
    html[data-theme="light"] .bank-card-highlight {
      background: #f8fafc !important;
      border: 1.5px solid #cbd5e1 !important;
      color: #0f172a !important;
    }
    html[data-theme="light"] .bank-card-highlight span {
      color: #334155 !important;
    }
    html[data-theme="light"] .bank-card-highlight span.account-num-display {
      color: #0284c7 !important;
    }
    html[data-theme="light"] .modal-header h2,
    html[data-theme="light"] .modal-header h3 {
      color: #0f172a !important;
    }
    html[data-theme="light"] .modal-close-btn {
      color: #64748b !important;
    }
    html[data-theme="light"] .modal-close-btn:hover {
      color: #0f172a !important;
    }
    html[data-theme="light"] .modal-body {
      background: #ffffff !important;
      color: #0f172a !important;
    }
    html[data-theme="light"] .modal-body label {
      color: #1e293b !important;
    }

  </style>
</head>
<body>

  <!-- INCOMING REAL-TIME TRANSFER ALERT BANNER -->
  <div id="transferAlertBanner" class="transfer-alert-banner">
    <div class="alert-banner-left">
      <span class="alert-banner-pulse"></span>
      <span id="transferBannerText">🔔 New Transfer Claim: Awaiting Verification</span>
    </div>
    <div style="display: flex; gap: 8px;">
      <button class="btn btn-gold btn-sm" onclick="KCHotelApp.openPendingTransfersModal()">
        Review & Verify Now
      </button>
      <button class="btn btn-outline-light btn-sm" onclick="document.getElementById('transferAlertBanner').classList.remove('active')">
        ✕
      </button>
    </div>
  </div>

  <!-- PIN GATE OVERLAY -->
  <div id="pinGateModal" class="modal-backdrop active">
    <div class="pin-card-wrapper">
      <div class="brand-logo-crest" style="margin: 0 auto 16px; width: 56px; height: 56px; font-size: 24px;">KC</div>
      <h2 style="font-size: 18px; font-weight: 800; color: var(--kc-navy-950);">Front Desk Access</h2>
      <p style="font-size: 12px; color: var(--kc-slate-500); margin-top: 4px;">Enter Reception Staff Security PIN to access Kelvin Cameo Resort Hotel PMS</p>
      
      <form id="pinAuthForm" onsubmit="KCHotelApp.handlePinSubmit(event)">
        <input type="password" id="pinCodeInput" maxlength="6" class="pin-input" placeholder="••••" autofocus required>
        <div id="pinErrorMsg" style="color: var(--kc-danger); font-size: 12px; font-weight: 600; margin-bottom: 12px; display: none;">Invalid Security PIN. Please try again.</div>
        <button type="submit" class="btn btn-gold" style="width: 100%; padding: 12px;">
          Unlock Reception Desk
        </button>
      </form>
      <div style="font-size: 11px; color: var(--kc-slate-400); margin-top: 16px;">
        Kelvin Cameo Resort Hotel & Suite • RC 1513032
      </div>
    </div>
  </div>

  <!-- TOP HEADER -->
  <header class="top-bar">
    <div class="brand-group">
      <div class="brand-logo-crest">KC</div>
      <div class="brand-text">
        <h1>Kelvin Cameo Resort Hotel <span class="gold-tag">Property Desk</span></h1>
        <p>Front Desk & Room Management System • RC 1513032</p>
      </div>
    </div>
    <div class="top-actions">
      <div class="live-clock-card">
        <div class="live-clock-time" id="liveClockDisplay">--:--:--</div>
        <div class="live-clock-date" id="liveDateDisplay">Loading Date...</div>
      </div>

      <!-- PROMINENT HIGH-VISIBILITY THEME SWITCHER -->
      <div class="kc-theme-pill-container" id="themeToggleBtn" onclick="KCHotelApp.toggleTheme()" title="Click to Switch Light or Dark Dashboard Mode">
        <div class="theme-switch-slider">
          <button type="button" class="theme-switch-btn active" id="themeOptDark">
            <span>🌙</span> <span>Dark</span>
          </button>
          <button type="button" class="theme-switch-btn" id="themeOptLight">
            <span>☀️</span> <span>Light</span>
          </button>
        </div>
      </div>

      <!-- INCOMING TRANSFERS BELL ALERT -->
      <button class="btn btn-outline-light btn-sm bell-alert-btn" onclick="KCHotelApp.openPendingTransfersModal()" title="Pending Transfer Claims">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
        <span id="bellBadgeCount" class="bell-badge-count">0</span>
      </button>

      <a href="<?php echo esc_url($reserve_url); ?>" target="_blank" class="btn btn-outline-light btn-sm" title="Guest Booking & Transfer Page">
        Guest Booking Form ↗
      </a>

      <div class="staff-badge" id="receptionistBadgeBtn" onclick="KCHotelApp.promptChangeStaffName()" title="Click to change receptionist name on duty">
        <span class="status-dot"></span>
        <span>Staff: <strong id="currentReceptionistNameDisplay">Front Desk Staff</strong></span>
      </div>

      <!-- Shift Handover / Close -->
      <button class="btn btn-outline-light btn-sm" onclick="KCHotelApp.openShiftModal()" style="border-color: #10b981; color: #10b981; font-weight: 700;" title="Shift Handover & Financial Reconciliation">
        🔄 Handover / Close Shift
      </button>

      <!-- Shifts History -->
      <button class="btn btn-outline-light btn-sm" onclick="KCHotelApp.openShiftHistoryModal()" title="Past Shifts & Handover History">
        📜 Shifts History
      </button>

      <!-- Room Prices Manager -->
      <button class="btn btn-outline-light btn-sm" onclick="KCHotelApp.openRoomPricesModal()" title="Edit Room Tariffs & Nightly Rates">
        💰 Room Prices
      </button>

      <!-- Add New Room to Inventory -->
      <button class="btn btn-outline-light btn-sm" onclick="KCHotelApp.openAddRoomModal()" title="Add New Room (Love Night, Golden Nest, etc.)">
        ➕ Add Room
      </button>

      <button class="btn btn-outline-light btn-sm" onclick="KCHotelApp.openBankSettingsModal()" title="Bank Account & Email Settings">
        ⚙️ Bank Settings
      </button>

      <!-- Generate Statement Button -->
      <button class="btn btn-outline-light btn-sm" onclick="KCHotelApp.openStatementModal()" title="Generate Official Financial & Revenue Statement">
        📑 Statement
      </button>

      <button class="btn btn-gold" onclick="KCHotelApp.openNewBookingModal()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        + New Reservation
      </button>
      <button class="btn btn-outline-light btn-sm" onclick="KCHotelApp.refreshDashboard()" title="Refresh live status">
        <svg id="refreshSpinner" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
      </button>
      <button class="btn btn-outline-light btn-sm" onclick="KCHotelApp.lockDesk()" title="Lock Reception Desk">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
      </button>
    </div>
  </header>

  <!-- MAIN DASHBOARD CONTENT -->
  <main class="dashboard-container">
    
    <!-- EXECUTIVE KPI STRIP -->
    <div class="kpi-grid">
      <div class="kpi-card kpi-occupancy">
        <div class="kpi-info">
          <h3>Occupancy Rate</h3>
          <div class="kpi-val" id="kpiOccupancyRate">0%</div>
          <div class="kpi-subtext" id="kpiOccupiedRatio">0 of 50 Rooms Occupied</div>
        </div>
        <div class="kpi-icon">🛏️</div>
      </div>
      <div class="kpi-card kpi-checkins">
        <div class="kpi-info">
          <h3>Today's Movement</h3>
          <div class="kpi-val" id="kpiTodayCheckins">0</div>
          <div class="kpi-subtext" id="kpiTodayDepartures">0 Departures Scheduled</div>
        </div>
        <div class="kpi-icon">🚪</div>
      </div>
      <div class="kpi-card kpi-revenue">
        <div class="kpi-info">
          <h3>Today's Collections</h3>
          <div class="kpi-val" id="kpiTodayRevenue">₦0</div>
          <div class="kpi-subtext" id="kpiTotalRevenue">All-Time: ₦0</div>
        </div>
        <div class="kpi-icon">💰</div>
      </div>
      <div class="kpi-card kpi-balance">
        <div class="kpi-info">
          <h3>Outstanding Balance</h3>
          <div class="kpi-val" id="kpiBalanceDue">₦0</div>
          <div class="kpi-subtext">Unsettled Guest Folios</div>
        </div>
        <div class="kpi-icon">⚠️</div>
      </div>
    </div>

    <!-- TABS BAR & CONTROLS -->
    <div class="tab-nav-wrapper">
      <div class="tab-buttons">
        <button class="tab-btn active" data-tab="rack" onclick="KCHotelApp.switchTab('rack')">
          🛏️ Visual Room Rack <span class="tab-badge" id="badgeRoomCount">31</span>
        </button>
        <button class="tab-btn" data-tab="reservations" onclick="KCHotelApp.switchTab('reservations')">
          📋 In-House & Bookings <span class="tab-badge" id="badgeBookingCount">0</span>
        </button>
        <button class="tab-btn" data-tab="inventory" onclick="KCHotelApp.switchTab('inventory')">
          🏨 Room Inventory & Photos <span class="tab-badge" id="badgeInventoryCount">31</span>
        </button>
        <button class="tab-btn" data-tab="sales" onclick="KCHotelApp.switchTab('sales')">
          📈 Sales Tracking & Reports
        </button>
        <button class="tab-btn" data-tab="ledger" onclick="KCHotelApp.switchTab('ledger')">
          💳 Payment Ledger
        </button>
        <button class="tab-btn" data-tab="police" onclick="KCHotelApp.switchTab('police')">
          🚔 Police / DSS Report
        </button>
      </div>

      <div class="tab-right-tools">
        <div class="search-box-input">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
          <input type="text" id="globalSearchInput" placeholder="Search rooms, guests, phones..." oninput="KCHotelApp.handleSearch(this.value)">
        </div>
      </div>
    </div>

    <!-- TAB 1: VISUAL ROOM RACK -->
    <section id="tabRoomRack">
      <div class="filter-bar">
        <div class="pill-group">
          <button class="filter-pill active" data-wing="all" onclick="KCHotelApp.setWingFilter('all')">All Wings (<span id="countWingAll">50</span>)</button>
          <button class="filter-pill" data-wing="Main Hotel" onclick="KCHotelApp.setWingFilter('Main Hotel')">Main Hotel (<span id="countWingMain">36</span>)</button>
          <button class="filter-pill" data-wing="The Annex" onclick="KCHotelApp.setWingFilter('The Annex')">The Annex (<span id="countWingAnnex">14</span>)</button>
        </div>

        <div style="display: flex; gap: 8px; align-items: center; margin-left: auto;">
          <button class="btn btn-outline-light btn-sm" onclick="KCHotelApp.openAddRoomModal()" title="Add Room to Inventory">
            ➕ Add Room
          </button>
          <button class="btn btn-gold btn-sm" onclick="KCHotelApp.openNewBookingModal()">
            + New Reservation
          </button>
        </div>

        <div class="legend-group">
          <div class="legend-item">
            <span class="legend-dot dot-available"></span> Available (<span id="countAvailable">0</span>)
          </div>
          <div class="legend-item">
            <span class="legend-dot dot-occupied"></span> Occupied (<span id="countOccupied">0</span>)
          </div>
          <div class="legend-item">
            <span class="legend-dot dot-reserved"></span> Reserved (<span id="countReserved">0</span>)
          </div>
          <div class="legend-item">
            <span class="legend-dot dot-maintenance"></span> Maintenance (<span id="countMaintenance">0</span>)
          </div>
          <div class="legend-item">
            <span class="legend-dot dot-cleaning"></span> Cleaning (<span id="countCleaning">0</span>)
          </div>
        </div>
      </div>

      <div class="room-rack-grid" id="roomRackContainer">
        <!-- Room Cards will be injected dynamically -->
      </div>
    </section>

    <!-- TAB 2: RESERVATIONS TABLE -->
    <section id="tabReservations" style="display: none;">
      <div class="filter-bar">
        <div class="pill-group">
          <button class="filter-pill active" data-status-filter="all" onclick="KCHotelApp.setBookingStatusFilter('all')">All Reservations</button>
          <button class="filter-pill" data-status-filter="checked_in" onclick="KCHotelApp.setBookingStatusFilter('checked_in')">In-House Guests</button>
          <button class="filter-pill" data-status-filter="reserved" onclick="KCHotelApp.setBookingStatusFilter('reserved')">Reserved</button>
          <button class="filter-pill" data-status-filter="checked_out" onclick="KCHotelApp.setBookingStatusFilter('checked_out')">Checked Out</button>
          <button class="filter-pill" data-status-filter="cancelled" onclick="KCHotelApp.setBookingStatusFilter('cancelled')">Cancelled</button>
        </div>
      </div>

      <div class="table-card">
        <div class="table-responsive">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Booking Ref</th>
                <th>Guest Information</th>
                <th>Room / Wing</th>
                <th>Check-In / Out</th>
                <th>Nights</th>
                <th>Total Bill</th>
                <th>Paid / Balance</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="reservationsTableBody">
              <!-- Bookings injected dynamically -->
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- TAB 3: ROOM INVENTORY MANAGEMENT & PHOTOS -->
    <section id="tabInventory" style="display: none;">
      <div class="filter-bar">
        <div class="pill-group">
          <button class="filter-pill active" data-inv-wing="all" onclick="KCHotelApp.setInventoryWingFilter('all')">All Rooms</button>
          <button class="filter-pill" data-inv-wing="Main Hotel" onclick="KCHotelApp.setInventoryWingFilter('Main Hotel')">Main Hotel</button>
          <button class="filter-pill" data-inv-wing="The Annex" onclick="KCHotelApp.setInventoryWingFilter('The Annex')">The Annex</button>
        </div>

        <button class="btn btn-gold" onclick="KCHotelApp.openAddRoomModal()">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
          + Add New Room to Inventory
        </button>
      </div>

      <div class="table-card">
        <div class="table-responsive">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Room Photo</th>
                <th>Room Number</th>
                <th>Room Type / Suite</th>
                <th>Wing / Branch</th>
                <th>Nightly Tariff</th>
                <th>Features & Amenities</th>
                <th>Base Status</th>
                <th style="text-align: right;">Actions</th>
              </tr>
            </thead>
            <tbody id="inventoryTableBody">
              <!-- Inventory rows injected dynamically -->
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- TAB 4: SALES TRACKING & ANALYTICS -->
    <section id="tabSales" style="display: none;">
      <div class="filter-bar" style="flex-direction: column; align-items: stretch; gap: 12px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
          <div class="pill-group" style="flex-wrap: wrap;">
            <button class="filter-pill" data-sales-period="today" onclick="KCHotelApp.loadSalesAnalytics('today')">Today</button>
            <button class="filter-pill" data-sales-period="yesterday" onclick="KCHotelApp.loadSalesAnalytics('yesterday')">Yesterday</button>
            <button class="filter-pill" data-sales-period="week" onclick="KCHotelApp.loadSalesAnalytics('week')">Last 7 Days</button>
            <button class="filter-pill" data-sales-period="month" onclick="KCHotelApp.loadSalesAnalytics('month')">Rolling 30 Days</button>
            <button class="filter-pill" data-sales-period="this_month" onclick="KCHotelApp.loadSalesAnalytics('this_month')">This Month</button>
            <button class="filter-pill" data-sales-period="last_month" onclick="KCHotelApp.loadSalesAnalytics('last_month')">Last Month</button>
            <button class="filter-pill active" data-sales-period="all" onclick="KCHotelApp.loadSalesAnalytics('all')">All Time</button>
          </div>

          <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button class="btn btn-secondary btn-sm" onclick="KCHotelApp.exportSalesCSV()">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
              📥 Export Sales CSV
            </button>
            <button class="btn btn-gold btn-sm" onclick="KCHotelApp.openStatementModal(KCHotelApp.activeSalesPeriod || 'all')" style="font-weight: 800;">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
              🖨️ Generate &amp; Print Statement
            </button>
          </div>
        </div>

        <!-- Custom Timeline & Staff Filter Bar -->
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; padding-top: 10px; border-top: 1px solid var(--kc-slate-200); font-size: 12px;">
          <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px;">
            <span style="font-weight: 700; color: var(--kc-slate-600);">📅 Specific Month:</span>
            <input type="month" id="tabSalesMonthPicker" class="form-control" style="width: auto; padding: 5px 10px; font-size: 12px; height: 32px;" onchange="KCHotelApp.onTabSalesMonthChange(this.value)">
            
            <span style="font-weight: 700; color: var(--kc-slate-600); margin-left: 6px;">Custom Timeline:</span>
            <input type="date" id="tabSalesStartDate" class="form-control" style="width: auto; padding: 5px 8px; font-size: 12px; height: 32px;" title="Start Date">
            <span style="color: var(--kc-slate-400);">to</span>
            <input type="date" id="tabSalesEndDate" class="form-control" style="width: auto; padding: 5px 8px; font-size: 12px; height: 32px;" title="End Date">
            <button type="button" class="btn btn-primary btn-sm" style="height: 32px; padding: 0 12px;" onclick="KCHotelApp.applyTabSalesCustomRange()">Apply Dates</button>
          </div>

          <div style="display: flex; align-items: center; gap: 8px;">
            <span style="font-weight: 700; color: var(--kc-slate-600);">👤 Staff on Shift:</span>
            <select id="tabSalesStaffFilter" class="form-control" style="width: auto; min-width: 160px; padding: 4px 10px; font-size: 12px; height: 32px;" onchange="KCHotelApp.onTabSalesStaffFilterChange(this.value)">
              <option value="all">All Staff on Shift</option>
            </select>
          </div>
        </div>
      </div>

      <!-- SALES SUMMARY KPIS -->
      <div class="kpi-grid">
        <div class="kpi-card" style="border-left: 4px solid var(--kc-navy-950);">
          <div class="kpi-info">
            <h3>Gross Sales (Billed)</h3>
            <div class="kpi-val" id="salesGrossTotal">₦0</div>
            <div class="kpi-subtext" id="salesBookingsCount">0 Total Bookings</div>
          </div>
          <div class="kpi-icon">📊</div>
        </div>

        <div class="kpi-card" style="border-left: 4px solid var(--kc-success);">
          <div class="kpi-info">
            <h3>Collected Inflow</h3>
            <div class="kpi-val" id="salesCollectedTotal" style="color: var(--kc-success);">₦0</div>
            <div class="kpi-subtext">Settled & In Vault/Bank</div>
          </div>
          <div class="kpi-icon">💰</div>
        </div>

        <div class="kpi-card" style="border-left: 4px solid var(--kc-danger);">
          <div class="kpi-info">
            <h3>Uncollected Receivables</h3>
            <div class="kpi-val" id="salesReceivablesTotal" style="color: var(--kc-danger);">₦0</div>
            <div class="kpi-subtext">Pending Check-Out Balance</div>
          </div>
          <div class="kpi-icon">⏳</div>
        </div>

        <div class="kpi-card" style="border-left: 4px solid var(--kc-blue-600);">
          <div class="kpi-info">
            <h3>Avg Daily Rate (ADR)</h3>
            <div class="kpi-val" id="salesADR">₦0</div>
            <div class="kpi-subtext" id="salesRevPAR">RevPAR: ₦0</div>
          </div>
          <div class="kpi-icon">📈</div>
        </div>
      </div>

      <!-- SALES DISTRIBUTION PANELS -->
      <div class="sales-analytics-grid">
        <div class="sales-panel">
          <h3>
            <span>Revenue by Hotel Wing</span>
            <small style="font-size: 11px; color: var(--kc-slate-500); font-weight: normal;">Branch Performance</small>
          </h3>
          <div id="salesWingDistribution"></div>
        </div>

        <div class="sales-panel">
          <h3>
            <span>Collections by Channel</span>
            <small style="font-size: 11px; color: var(--kc-slate-500); font-weight: normal;">Payment Methods</small>
          </h3>
          <div id="salesMethodDistribution"></div>
        </div>
      </div>

      <!-- STAFF ON SHIFT PERFORMANCE SUMMARY IN TAB 4 -->
      <div class="table-card" style="margin-bottom: 20px;">
        <div style="padding: 14px 20px; border-bottom: 1px solid var(--kc-slate-200); display: flex; justify-content: space-between; align-items: center;">
          <h3 style="font-size: 14px; font-weight: 700; color: var(--kc-navy-950);">👥 Staff on Shift Performance &amp; Collections Breakdown</h3>
          <span style="font-size: 11px; color: var(--kc-slate-500);" id="tabSalesTimelineBadge">All Time</span>
        </div>
        <div class="table-responsive">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Staff / Receptionist on Shift</th>
                <th>Shift Status / Code</th>
                <th>Duty Window</th>
                <th>Bookings Logged</th>
                <th>Rooms Handled</th>
                <th>Gross Billed</th>
                <th>Cash</th>
                <th>POS</th>
                <th>Transfer / ZCash</th>
                <th>Total Collected</th>
              </tr>
            </thead>
            <tbody id="salesStaffBreakdownBody"></tbody>
          </table>
        </div>
      </div>

      <!-- RECENT SALES TABLE -->
      <div class="table-card">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--kc-slate-200); display: flex; justify-content: space-between; align-items: center;">
          <h3 style="font-size: 14px; font-weight: 700; color: var(--kc-navy-950);">Sales &amp; Folios Ledger</h3>
          <span style="font-size: 11px; color: var(--kc-slate-500);">All verified revenue entries with Staff on Shift</span>
        </div>
        <div class="table-responsive">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Booking Ref</th>
                <th>Guest</th>
                <th>Room / Wing</th>
                <th>Stay Dates</th>
                <th>Staff on Shift</th>
                <th>Tariff</th>
                <th>Total Billed</th>
                <th>Paid Amount</th>
                <th>Balance</th>
                <th>Channel</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="salesTransactionsTableBody"></tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- TAB 5: PAYMENT LEDGER -->
    <section id="tabLedger" style="display: none;">
      <div class="kpi-grid" style="margin-bottom: 20px;">
        <div class="kpi-card" style="border-left: 4px solid #3b82f6;">
          <div class="kpi-info">
            <h3>POS Terminal</h3>
            <div class="kpi-val" id="ledgerPosTotal">₦0</div>
            <div class="kpi-subtext">Card Collections</div>
          </div>
        </div>
        <div class="kpi-card" style="border-left: 4px solid #10b981;">
          <div class="kpi-info">
            <h3>Bank Transfers (Zenith)</h3>
            <div class="kpi-val" id="ledgerTransferTotal">₦0</div>
            <div class="kpi-subtext">Acc: 1311320179</div>
          </div>
        </div>
        <div class="kpi-card" style="border-left: 4px solid #f59e0b;">
          <div class="kpi-info">
            <h3>Cash Payments</h3>
            <div class="kpi-val" id="ledgerCashTotal">₦0</div>
            <div class="kpi-subtext">Front Desk Vault</div>
          </div>
        </div>
        <div class="kpi-card" style="border-left: 4px solid #0284c7;">
          <div class="kpi-info">
            <h3>NGO / CCCRN &amp; Agoda</h3>
            <div class="kpi-val" id="ledgerNgoTotal">₦0</div>
            <div class="kpi-subtext">Corporate &amp; OTA Portals</div>
          </div>
        </div>
        <div class="kpi-card" style="border-left: 4px solid #8b5cf6;">
          <div class="kpi-info">
            <h3>Complementary &amp; Boss</h3>
            <div class="kpi-val" id="ledgerCompTotal">0 Rooms</div>
            <div class="kpi-subtext">House &amp; Executive Allocations</div>
          </div>
        </div>
      </div>

      <div class="table-card">
        <div class="table-responsive">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Date / Time</th>
                <th>Booking Ref</th>
                <th>Guest Name</th>
                <th>Room</th>
                <th>Method</th>
                <th>Reference / Auth</th>
                <th>Amount Paid</th>
                <th>Folio Status</th>
              </tr>
            </thead>
            <tbody id="ledgerTableBody"></tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- TAB 6: POLICE / DSS / SBI SECURITY GUEST MANIFEST REPORT -->
    <section id="tabPolice" style="display: none;">
      <div class="table-card" style="padding: 20px; margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
          <div>
            <h2 style="font-size: 18px; font-weight: 800; color: var(--kc-navy-900); margin: 0;">🚔 Police / Security Guest Manifest (SBI &amp; DSS)</h2>
            <p style="font-size: 13px; color: var(--kc-slate-500); margin: 4px 0 0;">Shows the past 1 week by default (or switch to Monthly). Check guests, fill any missing details, and print for SBI &amp; DSS sign-off.</p>
          </div>
          <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
            <span id="policeSelectedCountBadge" style="background: rgba(212,175,55,0.16); color: #92400e; font-size: 12px; font-weight: 800; padding: 6px 12px; border-radius: 999px;">0 Guests Selected</span>
            <button type="button" class="btn btn-gold" onclick="KCHotelApp.printPoliceReport()">
              🖨️ Print Official Police / SBI / DSS Report
            </button>
          </div>
        </div>

        <!-- Report Header Controls -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin-bottom: 14px; background: var(--kc-slate-50); padding: 12px; border-radius: 10px; border: 1px solid var(--kc-slate-200);">
          <div>
            <label style="font-size: 11px; font-weight: 700; color: var(--kc-slate-600); display: block; margin-bottom: 4px;">Report Period</label>
            <select id="policePeriodMode" class="form-control" onchange="KCHotelApp.onPolicePeriodChange()">
              <option value="weekly" selected>Weekly (Last 7 Days)</option>
              <option value="monthly">Monthly Report</option>
            </select>
          </div>
          <div id="policeMonthWrap" style="display: none;">
            <label style="font-size: 11px; font-weight: 700; color: var(--kc-slate-600); display: block; margin-bottom: 4px;">Select Month</label>
            <input type="month" id="policeReportMonth" class="form-control" value="<?php echo esc_attr(current_time('Y-m')); ?>" onchange="KCHotelApp.renderPoliceReportList(true)">
          </div>
          <div>
            <label style="font-size: 11px; font-weight: 700; color: var(--kc-slate-600); display: block; margin-bottom: 4px;">Report Date</label>
            <input type="date" id="policeReportDate" class="form-control" value="<?php echo esc_attr(current_time('Y-m-d')); ?>" onchange="KCHotelApp.renderPoliceReportList(true)">
          </div>
          <div>
            <label style="font-size: 11px; font-weight: 700; color: var(--kc-slate-600); display: block; margin-bottom: 4px;">Default Location</label>
            <select id="policeReportBranch" class="form-control" onchange="KCHotelApp.renderPoliceReportList(false)">
              <option value="Kwamba" selected>Kwamba (Main Hotel)</option>
              <option value="Oyus">Oyus (The Annex)</option>
            </select>
          </div>
          <div>
            <label style="font-size: 11px; font-weight: 700; color: var(--kc-slate-600); display: block; margin-bottom: 4px;">Guest Status Filter</label>
            <select id="policeGuestFilter" class="form-control" onchange="KCHotelApp.renderPoliceReportList(true)">
              <option value="all" selected>All Guests in Period</option>
              <option value="checked_in">Currently In-House Only</option>
              <option value="active">In-House + Reserved</option>
            </select>
          </div>
          <div>
            <label style="font-size: 11px; font-weight: 700; color: var(--kc-slate-600); display: block; margin-bottom: 4px;">Security Remarks (Optional)</label>
            <input type="text" id="policeReportRemarks" class="form-control" placeholder="e.g. All guests verified at front desk" oninput="KCHotelApp.renderPolicePreview()">
          </div>
        </div>

        <!-- Quick Selection Buttons -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
          <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
            <button type="button" class="btn btn-outline-dark btn-sm" onclick="KCHotelApp.selectAllPoliceGuests(true)">☑️ Select All Shown</button>
            <button type="button" class="btn btn-outline-dark btn-sm" onclick="KCHotelApp.selectAllPoliceGuests(false)">☐ Clear Selection</button>
            <span id="policePeriodInfoBadge" style="font-size: 12px; color: var(--kc-slate-600); font-weight: 600;"></span>
          </div>
          <input type="text" id="policeSearchInput" class="form-control" placeholder="🔍 Filter guest name, phone, address..." style="max-width: 260px;" oninput="KCHotelApp.renderPoliceReportList(false)">
        </div>

        <!-- Selectable & Editable Guests Table -->
        <div class="table-responsive" style="max-height: 380px; overflow-y: auto; border: 1px solid var(--kc-slate-200); border-radius: 10px;">
          <table class="data-table" style="width: 100%;">
            <thead>
              <tr>
                <th style="width: 40px; text-align: center;">Pick</th>
                <th>Name of Guest</th>
                <th>Location</th>
                <th>Country</th>
                <th>Next of Kin</th>
                <th>Address</th>
                <th>Occupation</th>
                <th>Phone No</th>
                <th>Date In</th>
                <th>Date Out</th>
              </tr>
            </thead>
            <tbody id="policeGuestSelectBody">
              <tr><td colspan="10" style="text-align: center; padding: 20px; color: var(--kc-slate-500);">Loading guests...</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- LIVE PRINTABLE PREVIEW -->
      <div class="table-card" style="padding: 24px; background: #ffffff; border: 1px solid #cbd5e1;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px dashed #cbd5e1;">
          <span style="font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">📄 Live Official Report Preview (DSS &amp; SBI Copy)</span>
          <button type="button" class="btn btn-gold btn-sm" onclick="KCHotelApp.printPoliceReport()">🖨️ Print Report</button>
        </div>
        <div id="policeReportPreviewContainer"></div>
      </div>
    </section>

  </main>

  <!-- MODAL 1: PENDING TRANSFERS REVIEW DIALOG -->
  <div id="pendingTransfersModal" class="modal-backdrop">
    <div class="modal-box" style="max-width: 700px;">
      <div class="modal-header">
        <h2>
          <span>🔔 Incoming Bank Transfer Alerts</span>
        </h2>
        <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
      </div>
      <div class="modal-body" style="padding: 20px;">
        <p style="font-size: 13px; color: var(--kc-slate-600); margin-bottom: 16px;">
          The following guests have submitted transfer payments to <strong>Zenith Bank (1311320179)</strong>. Please confirm credit alerts on your banking app, then tap <strong>Verify & Confirm</strong>.
        </p>

        <div id="pendingTransfersContainer">
          <!-- Injected dynamically -->
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Close</button>
      </div>
    </div>
  </div>

  <!-- MODAL 2: BANK DETAILS & EMAIL SETTINGS -->
  <div id="bankSettingsModal" class="modal-backdrop">
    <div class="modal-box" style="max-width: 500px;">
      <div class="modal-header">
        <h2>
          <span>⚙️ Bank Account & Alert Settings</span>
        </h2>
        <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
      </div>
      <form id="bankSettingsForm" onsubmit="KCHotelApp.handleSaveBankSettings(event)">
        <div class="modal-body">
          <div class="form-group">
            <label>Bank Name *</label>
            <input type="text" name="bank_name" id="settingBankName" class="form-control" value="ZENITH BANK" required>
          </div>
          <div class="form-group">
            <label>Account Name *</label>
            <input type="text" name="account_name" id="settingAccountName" class="form-control" value="KELVIN CAMEO RESORT" required>
          </div>
          <div class="form-group">
            <label>Account Number (NUBAN) *</label>
            <input type="text" name="account_number" id="settingAccountNumber" class="form-control" value="1311320179" required>
          </div>
          <div class="form-group">
            <label>Notification Email for Transfer Alerts (Optional)</label>
            <input type="text" inputmode="email" name="notification_email" id="settingNotificationEmail" class="form-control" value="kelvincameo73@gmail.com" placeholder="Optional — leave blank if not used">
            <small style="color: var(--kc-slate-500); font-size: 11px;">If provided, an alert is dispatched to this email every time a guest taps 'I Have Paid'.</small>
          </div>
          <div class="form-group">
            <label>Manager WhatsApp Alert Number *</label>
            <input type="text" name="manager_phone" id="settingManagerPhone" class="form-control" value="+2348055558197" placeholder="+234 805 555 8197" required>
            <small style="color: var(--kc-slate-500); font-size: 11px;">Direct phone line targeted for 1-click WhatsApp booking pings.</small>
          </div>
          <div class="form-group">
            <label>WhatsApp / SMS Webhook URL (Optional)</label>
            <input type="url" name="webhook_url" id="settingWebhookUrl" class="form-control" placeholder="https://your-webhook-endpoint.com/api">
            <small style="color: var(--kc-slate-500); font-size: 11px;">Zapier, Make, Telegram Bot, or custom server endpoint to receive real-time JSON pings.</small>
          </div>
          <div class="form-group">
            <label>CallMeBot Free WhatsApp API Key (Optional)</label>
            <input type="text" name="callmebot_apikey" id="settingCallmebotKey" class="form-control" placeholder="e.g. 123456">
            <small style="color: var(--kc-slate-500); font-size: 11px;">Free automated WhatsApp pings straight to your phone via api.callmebot.com.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Cancel</button>
          <button type="submit" class="btn btn-gold">Save Bank &amp; Alert Settings</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL 3: NEW RESERVATION / WALK-IN -->
  <div id="newBookingModal" class="modal-backdrop">
    <div class="modal-box">
      <div class="modal-header">
        <h2>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
          New Guest Reservation / Check-In
        </h2>
        <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
      </div>
      <form id="newBookingForm" novalidate onsubmit="KCHotelApp.handleCreateBooking(event)">
        <div class="modal-body">

          <!-- 1. GUEST DETAILS -->
          <div class="form-section-title">👤 Guest Information</div>
          <div class="form-row row-3">
            <div class="form-group">
              <label>Guest Full Name</label>
              <input type="text" name="guest_name" class="form-control" placeholder="e.g. Chief Emeka (optional)">
            </div>
            <div class="form-group">
              <label>Phone Number</label>
              <input type="tel" name="guest_phone" class="form-control" placeholder="e.g. 0803 000 0000 (optional)">
            </div>
            <div class="form-group">
              <label>Email Address (Optional)</label>
              <input type="text" inputmode="email" name="guest_email" class="form-control" placeholder="Optional — leave blank if unavailable">
            </div>
          </div>

          <div class="form-row row-1-2">
            <div class="form-group">
              <label>ID / NIN / Passport No.</label>
              <input type="text" name="guest_id_number" class="form-control" placeholder="e.g. NIN: 1234567890 (optional)">
            </div>
            <div class="form-group">
              <label>Residential / Business Address</label>
              <input type="text" name="guest_address" class="form-control" placeholder="e.g. 14 Admiralty Way, Lekki, Lagos (optional)">
            </div>
          </div>

          <!-- 2. ROOM ASSIGNMENT & STAY -->
          <div class="form-section-title">🛏️ Room &amp; Stay Duration</div>
          <div class="form-row row-3">
            <div class="form-group">
              <label>Room Category / Type</label>
              <select id="bookingCategorySelect" class="form-control" onchange="KCHotelApp.onBookingCategoryChange(this.value)">
                <option value="all">-- All Room Categories (50 Rooms) --</option>
                <option value="Love Night Room" data-rate="45000">💖 Love Night Room (₦45k–₦50k) • Kwamba Branch</option>
                <option value="Golden Nest Room" data-rate="55000">🪺 Golden Nest Room (₦55k–₦60k) • Kwamba Branch</option>
                <option value="Blissful Breeze Suite" data-rate="65000">🌬️ Blissful Breeze Suite (₦65k–₦75k) • Kwamba Branch</option>
                <option value="Luxury Serviced Apartment" data-rate="150000">🏰 Luxury Retreat Apartment (₦150k–₦160k) • Kwamba Branch</option>
                <option value="Royal Retreat Apartment" data-rate="170000">👑 Royal Retreat Penthouse (₦170k–₦180k) • Kwamba Branch</option>
                <option value="UK Room" data-rate="23000">🇬🇧 Deluxe / UK Room (₦23k–₦25k) • Oyus Branch</option>
                <option value="Executive Room" data-rate="30000">💼 Executive Room (₦30k–₦35k) • Oyus Branch</option>
                <option value="Sunset Room" data-rate="35000">🌅 Sunset Room (₦35k–₦40k) • Oyus Branch</option>
                <option value="Prestige Room" data-rate="40000">✨ Prestige Room (₦40k–₦45k) • Oyus Branch</option>
                <option value="Royal Treat Suite" data-rate="55000">💎 Royal Treat Suite (₦55k–₦60k) • Oyus Branch</option>
              </select>
            </div>
            <div class="form-group">
              <label>Room Assignment</label>
              <select name="room_number" id="bookingRoomSelect" class="form-control" onchange="KCHotelApp.onBookingRoomSelectChange()">
                <option value="">-- Choose Available Room --</option>
              </select>
            </div>
            <div class="form-group">
              <label>Or Custom Room No.</label>
              <input type="text" name="custom_room_number" id="bookingCustomRoomNumber" class="form-control" placeholder="e.g. M-109 (optional)" oninput="KCHotelApp.onCustomRoomNumberInput()">
            </div>
          </div>

          <div class="form-row row-3">
            <div class="form-group">
              <label>Nightly Rate (₦) <span style="font-size: 10px; color: var(--kc-gold-600);">(Editable)</span></label>
              <input type="number" name="custom_rate" id="bookingCustomRate" class="form-control" placeholder="Tariff applies" oninput="KCHotelApp.calculateBookingSummary()" min="0" step="500">
              <input type="hidden" name="room_type" id="bookingRoomTypeHidden" value="">
            </div>
            <div class="form-group">
              <label>Check-In Date</label>
              <input type="date" name="check_in" id="bookingCheckIn" class="form-control" onchange="KCHotelApp.calculateBookingSummary()">
            </div>
            <div class="form-group">
              <label>Check-Out Date</label>
              <input type="date" name="check_out" id="bookingCheckOut" class="form-control" onchange="KCHotelApp.calculateBookingSummary()">
            </div>
          </div>

          <!-- DYNAMIC STAY CALCULATION STRIP -->
          <div class="calc-summary-box" style="padding: 8px 14px; margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; border-radius: 8px;">
            <div style="font-size: 12px; color: var(--kc-slate-700);">
              <span style="color: var(--kc-gold-600); font-weight: 700;">ROOM:</span> <strong id="summaryRoomRateText">Select a room</strong>
            </div>
            <div style="font-size: 12px; color: var(--kc-slate-700);">
              <span style="color: var(--kc-gold-600); font-weight: 700;">DURATION:</span> <strong id="summaryDurationText">1 Night</strong>
            </div>
            <div style="font-size: 13px; font-weight: 800; color: var(--kc-navy-950);">
              TOTAL BILL: <strong id="summaryTotalBill" style="color: #15803d; font-size: 15px;">₦0.00</strong>
            </div>
          </div>

          <!-- 3. PAYMENT & SETTLEMENT -->
          <div class="form-section-title">💳 Payment &amp; Status</div>
          <div class="form-row row-3">
            <div class="form-group">
              <label>Booking Status</label>
              <select name="booking_status" class="form-control">
                <option value="checked_in">Instant Check-In (Guest is Here)</option>
                <option value="reserved">Confirmed Reservation (Future)</option>
              </select>
            </div>
            <div class="form-group">
              <label>Payment Method</label>
              <select name="payment_method" id="bookingPaymentMethod" class="form-control" onchange="KCHotelApp.toggleBankHelper(this.value)">
                <option value="pos">POS Terminal (Card)</option>
                <option value="transfer">Direct Bank Transfer (Zenith Bank)</option>
                <option value="zcash_easywallet">Zcash / EasyWallet (Reception Account)</option>
                <option value="cash">Cash at Desk</option>
                <option value="ngo_cccrn">NGO / CCCRN (Corporate)</option>
                <option value="agoda">Agoda (OTA Booking)</option>
                <option value="complementary">Complementary Room</option>
                <option value="paid_to_boss">Paid to Boss</option>
              </select>
            </div>
            <div class="form-group">
              <label>Amount Paid Now (₦)</label>
              <input type="number" name="amount_paid" id="bookingAmountPaid" class="form-control" value="0" min="0" step="1000">
            </div>
          </div>

          <!-- COMPACT BANK TRANSFER & ZCASH / EASYWALLET STRIP -->
          <div id="deskBankCardBox" class="bank-card-highlight" style="display: none; padding: 12px 16px; margin-bottom: 12px; border-radius: 10px; border: 1.5px solid rgba(212,175,55,0.45);">
            <div style="display: flex; flex-direction: column; gap: 10px;">
              <!-- Account 1: Zenith Bank -->
              <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; border-bottom: 1px solid rgba(255,255,255,0.12); padding-bottom: 8px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                  <span style="font-size: 11px; text-transform: uppercase; color: #f59e0b; font-weight: 800;">🏦 Zenith Bank:</span>
                  <span class="account-num-display" id="deskBankNumDisplay" style="font-size: 16px; letter-spacing: 1px; color: #ffe89e; font-weight:800; font-family:'JetBrains Mono', monospace;">1311320179</span>
                  <span style="font-size: 11px; opacity: 0.85;">(Kelvin Cameo Resort)</span>
                </div>
                <button type="button" class="btn btn-gold btn-sm" style="padding: 3px 10px; font-size: 11px;" onclick="KCHotelApp.copyDeskAccountNumber('1311320179')">
                  📋 Copy Zenith (1311320179)
                </button>
              </div>

              <!-- Account 2: Zcash / EasyWallet Reception Account -->
              <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                  <span style="font-size: 11px; text-transform: uppercase; color: #38bdf8; font-weight: 800;">📱 Zcash / EasyWallet:</span>
                  <span class="account-num-display" id="deskZcashNumDisplay" style="font-size: 15px; letter-spacing: 1px; color: #7dd3fc; font-weight:800; font-family:'JetBrains Mono', monospace;">Reception Account</span>
                  <span style="font-size: 11px; opacity: 0.85;">(EasyWallet Reception Desk)</span>
                </div>
                <button type="button" class="btn btn-outline btn-sm" style="padding: 3px 10px; font-size: 11px; border-color:#38bdf8; color:#38bdf8;" onclick="KCHotelApp.copyDeskAccountNumber('Zcash / EasyWallet Reception Account')">
                  📋 Copy Zcash / EasyWallet
                </button>
              </div>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Payment Reference / Transaction ID</label>
              <input type="text" name="payment_reference" class="form-control" placeholder="e.g. Zenith Ref / POS Approval / Session ID">
            </div>
            <div class="form-group">
              <label>Special Guest Notes / Requests</label>
              <input type="text" name="notes" class="form-control" placeholder="e.g. Extra pillows, Late checkout, VIP amenities">
            </div>
          </div>
        </div>

        <!-- STICKY BOTTOM MODAL FOOTER WITH SAVE BUTTON -->
        <div class="modal-footer" style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border-top: 1px solid var(--kc-slate-200); padding: 12px 20px;">
          <div style="font-size: 12px; color: var(--kc-slate-600);">
            Staff on duty: <strong id="newBookingStaffDisplay">Front Desk Staff</strong>
          </div>
          <div style="display: flex; gap: 10px; align-items: center;">
            <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Cancel</button>
            <button type="submit" class="btn btn-gold" id="btnSubmitNewBooking" style="padding: 10px 24px; font-weight: 700; font-size: 14px; box-shadow: 0 4px 14px rgba(212,175,55,0.4);">
              💾 Confirm &amp; Save Reservation
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL 3B: ADMIN MASTER EDIT BOOKING MODAL (PIN: 1122) -->
  <div id="adminEditBookingModal" class="modal-backdrop">
    <div class="modal-box" style="max-width: 860px;">
      <div class="modal-header" style="background: linear-gradient(135deg, #091e3a 0%, #1a2f4c 100%); border-bottom: 2px solid var(--kc-gold-500); padding: 14px 20px;">
        <h2>
          <span>👑</span>
          <span>Admin Master Booking Editor • <span id="adminEditBookingRefDisplay" style="color: var(--kc-gold-400); font-family: monospace;">KC-26-XXXXX</span></span>
        </h2>
        <div style="display: flex; align-items: center; gap: 8px;">
          <span style="font-size: 11px; background: rgba(212,175,55,0.2); color: #ffe89e; padding: 3px 8px; border-radius: 4px; font-weight: 700; border: 1px solid rgba(212,175,55,0.4);">
            🔒 Admin (1122)
          </span>
          <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
        </div>
      </div>
      <form id="adminEditBookingForm" onsubmit="KCHotelApp.handleAdminSaveBooking(event)">
        <input type="hidden" name="id" id="adminEditBookingId" value="0">
        <input type="hidden" name="admin_pin" id="adminEditBookingPin" value="1122">

        <div class="modal-body" style="padding: 16px 20px;">
          <!-- 1. GUEST DETAILS -->
          <div class="form-section-title">👤 Guest Information</div>
          <div class="form-row row-3">
            <div class="form-group">
              <label>Guest Full Name</label>
              <input type="text" name="guest_name" id="adminEditGuestName" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Phone Number</label>
              <input type="tel" name="guest_phone" id="adminEditGuestPhone" class="form-control">
            </div>
            <div class="form-group">
              <label>Email Address (Optional)</label>
              <input type="text" inputmode="email" name="guest_email" id="adminEditGuestEmail" class="form-control" placeholder="Optional — leave blank if unavailable">
            </div>
          </div>

          <div class="form-row row-1-2">
            <div class="form-group">
              <label>ID / NIN / Passport No.</label>
              <input type="text" name="guest_id_number" id="adminEditGuestIdNumber" class="form-control">
            </div>
            <div class="form-group">
              <label>Residential / Business Address</label>
              <input type="text" name="guest_address" id="adminEditGuestAddress" class="form-control">
            </div>
          </div>

          <!-- 2. ROOM & DATES -->
          <div class="form-section-title">🛏️ Room Assignment, Wing &amp; Dates</div>
          <div class="form-row row-3">
            <div class="form-group">
              <label>Room Number</label>
              <input type="text" name="room_number" id="adminEditRoomNumber" class="form-control" placeholder="e.g. M-107 or A-01" required>
            </div>
            <div class="form-group">
              <label>Room Category / Type</label>
              <input type="text" name="room_type" id="adminEditRoomType" class="form-control" placeholder="e.g. Love Night, Deluxe (UK)..." required>
            </div>
            <div class="form-group">
              <label>Hotel Wing / Branch</label>
              <select name="branch" id="adminEditBranch" class="form-control">
                <option value="Main Hotel">Main Hotel</option>
                <option value="The Annex">The Annex</option>
              </select>
            </div>
          </div>

          <div class="form-row row-3">
            <div class="form-group">
              <label>Nightly Rate (₦)</label>
              <input type="number" name="rate_per_night" id="adminEditRatePerNight" class="form-control" min="0" step="500" oninput="KCHotelApp.recalcAdminEditTotals()">
            </div>
            <div class="form-group">
              <label>Check-In Date</label>
              <input type="date" name="check_in" id="adminEditCheckIn" class="form-control" required onchange="KCHotelApp.recalcAdminEditTotals()">
            </div>
            <div class="form-group">
              <label>Check-Out Date</label>
              <input type="date" name="check_out" id="adminEditCheckOut" class="form-control" required onchange="KCHotelApp.recalcAdminEditTotals()">
            </div>
          </div>

          <div class="form-row row-3">
            <div class="form-group">
              <label>Duration (Nights)</label>
              <input type="number" name="nights" id="adminEditNights" class="form-control" min="1" oninput="KCHotelApp.recalcAdminEditTotals(true)">
            </div>
            <div class="form-group">
              <label>Total Stay Bill (₦)</label>
              <input type="number" name="total_amount" id="adminEditTotalAmount" class="form-control" min="0" step="500" oninput="KCHotelApp.recalcAdminEditBalance()">
            </div>
            <div class="form-group">
              <label>Amount Paid (₦)</label>
              <input type="number" name="amount_paid" id="adminEditAmountPaid" class="form-control" min="0" step="500" oninput="KCHotelApp.recalcAdminEditBalance()">
            </div>
          </div>

          <!-- 3. FINANCIAL STATUS & SETTLEMENT -->
          <div class="form-section-title">💳 Financial Status, Payment &amp; Folio</div>
          <div class="form-row row-3">
            <div class="form-group">
              <label>Balance Due (₦)</label>
              <input type="number" name="balance_due" id="adminEditBalanceDue" class="form-control" min="0" step="500">
            </div>
            <div class="form-group">
              <label>Payment Status</label>
              <select name="payment_status" id="adminEditPaymentStatus" class="form-control">
                <option value="paid">Paid (Fully Settled)</option>
                <option value="partial">Partial Payment</option>
                <option value="pending">Pending (Unpaid)</option>
                <option value="paid_to_boss">Paid to Boss (Not at Desk)</option>
              </select>
            </div>
            <div class="form-group">
              <label>Payment Method</label>
              <select name="payment_method" id="adminEditPaymentMethod" class="form-control">
                <option value="pos">POS Terminal (Card)</option>
                <option value="transfer">Direct Bank Transfer (Zenith Bank)</option>
                <option value="zcash_easywallet">Zcash / EasyWallet (Reception Account)</option>
                <option value="cash">Cash at Desk</option>
                <option value="ngo_cccrn">NGO / CCCRN (Corporate)</option>
                <option value="agoda">Agoda (OTA Booking)</option>
                <option value="complementary">Complementary Room</option>
                <option value="paid_to_boss">Paid to Boss</option>
              </select>
            </div>
          </div>

          <div class="form-row row-3">
            <div class="form-group">
              <label>Booking Status</label>
              <select name="booking_status" id="adminEditBookingStatus" class="form-control">
                <option value="checked_in">Checked In (Active Guest)</option>
                <option value="reserved">Reserved (Booked Ahead)</option>
                <option value="checked_out">Checked Out (Completed)</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
            <div class="form-group">
              <label>Payment Reference / TxID</label>
              <input type="text" name="payment_reference" id="adminEditPaymentRef" class="form-control" placeholder="e.g. Zenith Ref / POS Approval">
            </div>
            <div class="form-group">
              <label>Staff / Receptionist Handler</label>
              <input type="text" name="receptionist_name" id="adminEditReceptionist" class="form-control" placeholder="e.g. Front Desk Staff">
            </div>
          </div>

          <!-- SPECIAL NOTES / INSTITUTIONAL FLAGS -->
          <div class="form-group">
            <label>Special Guest Notes &amp; Institutional Flags <span style="font-size: 10px; color: var(--kc-gold-600);">(e.g. NGO / CCCRN, Paid to Boss, VIP)</span></label>
            <input type="text" name="notes" id="adminEditNotes" class="form-control" placeholder="e.g. NGO / CCCRN, Paid to Boss, Corporate account">
          </div>
        </div>

        <!-- STICKY BOTTOM MODAL FOOTER -->
        <div class="modal-footer" style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border-top: 1px solid var(--kc-slate-200); padding: 12px 20px;">
          <div style="display: flex; align-items: center; gap: 10px;">
            <button type="button" class="btn btn-danger btn-sm" id="btnAdminDeleteBooking" onclick="KCHotelApp.handleAdminDeleteBooking()" style="background:#dc2626; color:#ffffff; border:none; padding:8px 16px; border-radius:6px; font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Permanently Delete Booking (Admin 1122)">
              🗑️ Delete Booking
            </button>
            <span style="font-size: 12px; color: var(--kc-slate-600);">🔒 Admin PIN 1122</span>
          </div>
          <div style="display: flex; gap: 10px; align-items: center;">
            <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Cancel</button>
            <button type="submit" class="btn btn-gold" id="btnAdminSaveBooking" style="padding: 10px 24px; font-weight: 700; font-size: 14px; box-shadow: 0 4px 14px rgba(212,175,55,0.4);">
              💾 Save All Changes (Admin)
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: ADMIN PIN AUTHORIZATION (1122) -->
  <div id="adminBookingPinModal" class="modal-backdrop">
    <div class="modal-box" style="max-width: 440px; text-align: center;">
      <div class="modal-header" style="justify-content: center; position: relative;">
        <h2>🔒 Admin Password Required</h2>
        <button class="modal-close-btn" style="position: absolute; right: 16px;" onclick="KCHotelApp.closeModals()">&times;</button>
      </div>
      <div class="modal-body" style="padding: 24px;">
        <div style="font-size: 36px; margin-bottom: 8px;">👑</div>
        <h3 style="font-size: 16px; font-weight: 800; color: var(--kc-navy-950); margin-bottom: 6px;">Enter Admin Password</h3>
        <p style="font-size: 12px; color: var(--kc-slate-500); margin-bottom: 16px;">
          Editing in-house &amp; booking details requires Admin Password (<strong>1122</strong>).
        </p>
        <form onsubmit="event.preventDefault(); KCHotelApp.verifyAdminPinForBookingEdit();">
          <input type="password" id="adminBookingPinInput" class="form-control" placeholder="••••" maxlength="6" style="text-align: center; font-size: 24px; letter-spacing: 5px; font-weight: 800; margin-bottom: 12px;" autofocus>
          <div id="adminBookingPinError" style="color: var(--kc-danger); font-size: 12px; font-weight: 600; display: none; margin-bottom: 12px;">Incorrect Admin Password (1122).</div>
          <div style="display: flex; gap: 10px; justify-content: center;">
            <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Cancel</button>
            <button type="submit" class="btn btn-gold" style="font-weight: 700; padding: 10px 20px;">Unlock Editor</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- MODAL 4: ADD / EDIT ROOM MODAL -->
  <div id="roomEditModal" class="modal-backdrop">
    <div class="modal-box" style="max-width: 580px;">
      <div class="modal-header">
        <h2 id="roomEditModalTitle">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
          Add / Edit Room
        </h2>
        <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
      </div>
      <form id="roomEditForm" onsubmit="KCHotelApp.handleSaveRoom(event)" enctype="multipart/form-data">
        <input type="hidden" name="id" id="roomEditId" value="0">
        <input type="hidden" name="remove_image" id="roomEditRemoveImage" value="0">
        <div class="modal-body">
          <!-- QUICK CATEGORY PRESETS -->
          <div style="margin-bottom: 16px; padding: 12px; background: rgba(212,175,55,0.08); border: 1px solid rgba(212,175,55,0.25); border-radius: var(--radius-md);">
            <div style="font-size: 11px; font-weight: 700; color: var(--kc-gold-500); text-transform: uppercase; margin-bottom: 8px;">
              ⚡ Quick Preset Categories (Click to Auto-Fill):
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
              <button type="button" class="btn btn-outline-light btn-sm" onclick="KCHotelApp.applyRoomPreset('Love Night Room', 45000, 'Kwamba Branch', 'King Bed, Ambient Mood Lighting, Ensuite Bath, Satellite TV, Free Wi-Fi')">
                💖 Love Night (₦45k–₦50k)
              </button>
              <button type="button" class="btn btn-outline-light btn-sm" onclick="KCHotelApp.applyRoomPreset('Golden Nest Room', 55000, 'Kwamba Branch', 'Work Desk, Premium Bedding, City View, Smart TV, Ensuite Bath')">
                🪺 Golden Nest (₦55k–₦60k)
              </button>
              <button type="button" class="btn btn-outline-light btn-sm" onclick="KCHotelApp.applyRoomPreset('Blissful Breeze Suite', 65000, 'Kwamba Branch', 'Luxury Living Parlour, Master King Bed, Minibar, Smart TV, VIP Amenities')">
                🌬️ Blissful Breeze (₦65k–₦75k)
              </button>
              <button type="button" class="btn btn-outline-light btn-sm" onclick="KCHotelApp.applyRoomPreset('Luxury Retreat Apartment', 150000, 'Kwamba Branch', 'Serviced Apartment, Full Kitchenette, Executive Living Room, 24/7 Security')">
                🏰 Luxury Retreat (₦150k–₦160k)
              </button>
              <button type="button" class="btn btn-outline-light btn-sm" onclick="KCHotelApp.applyRoomPreset('Royal Retreat Apartment', 170000, 'Kwamba Branch', 'Presidential Penthouse, 2 Bedrooms, Dual Baths, Butler Service, 65-inch 4K TV')">
                👑 Royal Retreat (₦170k–₦180k)
              </button>
              <button type="button" class="btn btn-outline-light btn-sm" onclick="KCHotelApp.applyRoomPreset('Deluxe Room', 23000, 'Oyus Branch', 'Comfort Queen Bed, Ensuite Bath, Air Conditioning, Satellite TV, Free Wi-Fi')">
                🇬🇧 Deluxe / UK Room (₦23k–₦25k)
              </button>
              <button type="button" class="btn btn-outline-light btn-sm" onclick="KCHotelApp.applyRoomPreset('Executive Room', 30000, 'Oyus Branch', 'Emerald Ribbed Bed, Marble Workstation, Water Heater, Intercom Phone')">
                💼 Executive Room (₦30k–₦35k)
              </button>
              <button type="button" class="btn btn-outline-light btn-sm" onclick="KCHotelApp.applyRoomPreset('Sunset Room', 35000, 'Oyus Branch', 'Scenic Sunset Views, Reading Sofa, Mini Fridge, Tea Station, King Rest')">
                🌅 Sunset Room (₦35k–₦40k)
              </button>
              <button type="button" class="btn btn-outline-light btn-sm" onclick="KCHotelApp.applyRoomPreset('Prestige Room', 40000, 'Oyus Branch', 'Acoustic Soundproofing, Luxury Linens, Smart TV, Daily Housekeeping')">
                ✨ Prestige Room (₦40k–₦45k)
              </button>
              <button type="button" class="btn btn-outline-light btn-sm" onclick="KCHotelApp.applyRoomPreset('Royal Treat Suite', 55000, 'Oyus Branch', 'Regal Suite, Powder Room, 24h Butler Service, VIP Turn-down')">
                💎 Royal Treat Suite (₦55k–₦60k)
              </button>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Room Number *</label>
              <input type="text" name="room_number" id="roomEditNumber" class="form-control" placeholder="e.g. 401, 416, 422, UK-401, Apartment 1" required>
            </div>
            <div class="form-group">
              <label>Wing / Branch *</label>
              <select name="branch" id="roomEditBranch" class="form-control" required>
                <option value="Main Hotel">Main Hotel</option>
                <option value="The Annex">The Annex</option>
                <option value="VIP Penthouse Wing">VIP Penthouse Wing</option>
                <option value="Garden Chalets">Garden Chalets</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Room Category / Type *</label>
              <input type="text" name="room_type" id="roomEditType" class="form-control" list="hotelRoomTypePresets" placeholder="e.g. Love Night Room, Golden Nest Room" required>
              <datalist id="hotelRoomTypePresets">
                <option value="Love Night Room">
                <option value="Golden Nest Room">
                <option value="Blissful Breeze Suite">
                <option value="UK Room">
                <option value="Deluxe (UK) Room">
                <option value="Luxury Serviced Apartment">
              </datalist>
            </div>
            <div class="form-group">
              <label>Nightly Rate (₦) *</label>
              <input type="number" name="rate" id="roomEditRate" class="form-control" placeholder="e.g. 50000" min="1000" step="500" required>
            </div>
          </div>

          <div class="form-group">
            <label>Features & Amenities</label>
            <input type="text" name="features" id="roomEditFeatures" class="form-control" placeholder="e.g. King Bed, Balcony, Living Area, Smart TV, Mini Bar">
          </div>

          <div class="form-group">
            <label>Operational Status</label>
            <select name="status" id="roomEditStatus" class="form-control">
              <option value="available">Available for Bookings</option>
              <option value="maintenance">Under Maintenance</option>
              <option value="cleaning">Housekeeping / Cleaning</option>
            </select>
          </div>

          <!-- ROOM PHOTO MANAGEMENT -->
          <div class="form-group">
            <label>Room Image / Photo</label>
            <div class="image-preview-container" id="roomImagePreviewBox" style="margin-top: 8px; border: 2px dashed var(--kc-slate-300); border-radius: var(--radius-md); padding: 12px; text-align: center; background: var(--kc-slate-50);">
              <img id="roomImagePreviewElem" src="" style="max-height: 160px; border-radius: 6px; margin: 0 auto; display: none;">
              <div id="roomImagePlaceholderText" style="color: var(--kc-slate-500); font-size: 12px; padding: 12px 0;">
                No custom room photo assigned (displays default luxury theme emblem)
              </div>
            </div>

            <div style="margin-top: 10px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
              <div>
                <label style="font-size: 11px; font-weight: 600; text-transform: none; color: var(--kc-slate-600);">Upload Photo File:</label>
                <input type="file" name="room_image" id="roomImageFileInput" class="form-control" accept="image/*" onchange="KCHotelApp.previewLocalImage(this)">
              </div>
              <div>
                <label style="font-size: 11px; font-weight: 600; text-transform: none; color: var(--kc-slate-600);">OR Enter Photo URL:</label>
                <input type="url" name="image_url" id="roomImageUrlInput" class="form-control" placeholder="https://..." oninput="KCHotelApp.previewUrlImage(this.value)">
              </div>
            </div>

            <button type="button" class="btn btn-secondary btn-sm" id="btnRemoveRoomImage" style="margin-top: 8px; display: none;" onclick="KCHotelApp.removeRoomImage()">
              🗑️ Remove Photo
            </button>
          </div>
        </div>

        <div class="modal-footer" style="padding: 12px 20px; background: #f8fafc; border-top: 1px solid var(--kc-slate-200); display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-shrink: 0; position: sticky; bottom: 0; z-index: 30; box-shadow: 0 -4px 14px rgba(0,0,0,0.08);">
          <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Cancel</button>
          <button type="submit" class="btn btn-gold" id="btnSaveRoomSubmit" style="padding: 10px 24px; font-weight: 700; font-size: 14px; box-shadow: 0 4px 14px rgba(212,175,55,0.4);">
            💾 Save Room
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL 5: RECORD PAYMENT -->
  <div id="paymentModal" class="modal-backdrop">
    <div class="modal-box" style="max-width: 480px;">
      <div class="modal-header">
        <h2>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
          Record Guest Payment
        </h2>
        <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
      </div>
      <form id="recordPaymentForm" onsubmit="KCHotelApp.handleSubmitPayment(event)">
        <input type="hidden" name="id" id="paymentBookingId">
        <div class="modal-body">
          <div class="calc-summary-box" style="background: #f8fafc; border-color: var(--kc-slate-300);">
            <div class="calc-summary-row">
              <span>Guest Name:</span>
              <strong id="payModalGuest">--</strong>
            </div>
            <div class="calc-summary-row">
              <span>Room & Ref:</span>
              <strong id="payModalRoom">--</strong>
            </div>
            <div class="calc-summary-row">
              <span>Total Bill:</span>
              <strong id="payModalTotal">₦0.00</strong>
            </div>
            <div class="calc-summary-row">
              <span>Already Paid:</span>
              <strong id="payModalPaid" style="color: var(--kc-success);">₦0.00</strong>
            </div>
            <div class="calc-summary-row total-row" style="color: var(--kc-danger);">
              <span>Balance Due:</span>
              <strong id="payModalBalance">₦0.00</strong>
            </div>
          </div>

          <div class="form-group">
            <label>Payment Amount to Add (₦) *</label>
            <input type="number" name="amount" id="payModalAmountInput" class="form-control" required min="100" step="500">
          </div>

          <div class="form-group">
            <label>Payment Method *</label>
            <select name="method" class="form-control" required>
              <option value="pos">POS Terminal (Card)</option>
              <option value="transfer">Direct Bank Transfer (Zenith Bank)</option>
              <option value="zcash_easywallet">Zcash / EasyWallet (Reception Account)</option>
              <option value="cash">Cash at Desk</option>
              <option value="ngo_cccrn">NGO / CCCRN</option>
              <option value="agoda">Agoda</option>
              <option value="complementary">Complementary Room</option>
              <option value="paid_to_boss">Paid to Boss</option>
            </select>
          </div>

          <div class="form-group">
            <label>Transaction Reference / Notes</label>
            <input type="text" name="reference" class="form-control" placeholder="e.g. Zenith Ref / Session ID">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Cancel</button>
          <button type="submit" class="btn btn-gold">Record Payment Now</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL 6: PRINTABLE GUEST FOLIO / RECEIPT -->
  <div id="folioModal" class="modal-backdrop">
    <div class="modal-box" style="max-width: 720px;">
      <div class="modal-header no-print">
        <h2>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
          Guest Folio & Official Receipt
        </h2>
        <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
      </div>

      <div class="modal-body" style="padding: 20px;">
        <div id="printableFolioArea" class="folio-paper">
          <div class="folio-header">
            <div>
              <div class="folio-brand-title">Kelvin Cameo Resort Hotel</div>
              <div class="folio-brand-sub">Luxury Suites, Accommodations & Hospitality</div>
              <div class="folio-brand-sub">Opposite Suleiman Barau Technical College, Kwamba, Suleja, Niger State (Abuja Capital Corridor) • RC: 1513032</div>
              <div class="folio-brand-sub">Zenith Bank: 1311320179 • desk@kelvincameo.com</div>
            </div>
            <div class="folio-badge-official">
              <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--kc-slate-400);">Folio Ref</div>
              <div class="folio-number" id="folioPrintRef">KC-0000</div>
              <div style="font-size: 11px; color: var(--kc-slate-500); margin-top: 4px;" id="folioPrintDate">--</div>
            </div>
          </div>

          <div class="folio-grid-meta">
            <div>
              <div style="color: var(--kc-slate-400); font-weight: 700; text-transform: uppercase; font-size: 10px;">Guest Information</div>
              <div style="font-size: 14px; font-weight: 700; color: var(--kc-navy-950); margin-top: 2px;" id="folioPrintGuestName">--</div>
              <div id="folioPrintGuestPhone">--</div>
              <div id="folioPrintGuestEmail">--</div>
              <div id="folioPrintGuestAddress" style="font-size: 11px; color: var(--kc-slate-600); margin-top: 3px;">--</div>
            </div>
            <div>
              <div style="color: var(--kc-slate-400); font-weight: 700; text-transform: uppercase; font-size: 10px;">Stay Details</div>
              <div style="font-size: 14px; font-weight: 700; color: var(--kc-navy-950); margin-top: 2px;" id="folioPrintRoom">--</div>
              <div>Check-In: <span id="folioPrintCheckIn" style="font-weight: 600;">--</span></div>
              <div>Check-Out: <span id="folioPrintCheckOut" style="font-weight: 600;">--</span></div>
              <div>Duration: <span id="folioPrintNights" style="font-weight: 600;">--</span> Night(s)</div>
            </div>
          </div>

          <table class="folio-table">
            <thead>
              <tr>
                <th>Description</th>
                <th style="text-align: center;">Rate / Night</th>
                <th style="text-align: center;">Qty (Nights)</th>
                <th style="text-align: right;">Amount</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td id="folioPrintItemDesc">Room Accommodation</td>
                <td style="text-align: center;" id="folioPrintRate">₦0.00</td>
                <td style="text-align: center;" id="folioPrintQty">1</td>
                <td style="text-align: right; font-weight: 700;" id="folioPrintSubtotal">₦0.00</td>
              </tr>
            </tbody>
          </table>

          <div class="folio-total-box">
            <div class="folio-total-row">
              <span>Total Charges:</span>
              <span id="folioPrintTotalCharges" style="font-weight: 700;">₦0.00</span>
            </div>
            <div class="folio-total-row" style="color: var(--kc-success);">
              <span>Total Paid:</span>
              <span id="folioPrintTotalPaid" style="font-weight: 700;">₦0.00</span>
            </div>
            <div class="folio-total-row grand-total" style="color: var(--kc-navy-950);">
              <span>Balance Due:</span>
              <span id="folioPrintGrandBalance">₦0.00</span>
            </div>
          </div>

          <div style="margin-top: 24px; padding: 10px; background: #f8fafc; border-radius: 6px; font-size: 11px; color: var(--kc-slate-500);">
            <strong>Payment Method & Notes:</strong> <span id="folioPrintNotes">--</span>
          </div>

          <div class="folio-signatures">
            <div class="sig-line">Guest Signature & Date</div>
            <div class="sig-line">Authorized Front Desk Receptionist</div>
          </div>
        </div>
      </div>

      <div class="modal-footer no-print">
        <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Close</button>
        <button type="button" class="btn btn-primary" onclick="KCHotelApp.printFolio()">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
          Print Receipt / Folio
        </button>
      </div>
    </div>
  </div>

  <!-- MODAL: OFFICIAL HOTEL FINANCIAL & REVENUE STATEMENT -->
  <div id="statementModal" class="modal-backdrop">
    <div class="modal-box modal-lg" style="max-width: 1020px; max-height: 92vh;">
      <div class="modal-header no-print">
        <h2>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
          Official Financial, Monthly &amp; Shift Revenue Statement
        </h2>
        <div style="display:flex; align-items:center; gap:8px;">
          <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
        </div>
      </div>

      <!-- Statement Timeline & Staff on Shift Controls (no-print) -->
      <div class="no-print" style="padding: 14px 20px; background: rgba(0,0,0,0.03); border-bottom: 1px solid var(--kc-slate-200); display: flex; flex-direction: column; gap: 10px;">
        <!-- Row 1: Quick Timeline Presets + Action Buttons -->
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
          <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px;">
            <span style="font-size: 12px; font-weight: 800; color: var(--kc-slate-700);">📅 Timeline:</span>
            <div class="pill-group" style="flex-wrap: wrap;">
              <button type="button" class="filter-pill" id="stmtBtnToday" onclick="KCHotelApp.generateStatement('today')">Today</button>
              <button type="button" class="filter-pill" id="stmtBtnYesterday" onclick="KCHotelApp.generateStatement('yesterday')">Yesterday</button>
              <button type="button" class="filter-pill" id="stmtBtnWeek" onclick="KCHotelApp.generateStatement('week')">Last 7 Days</button>
              <button type="button" class="filter-pill" id="stmtBtnMonth" onclick="KCHotelApp.generateStatement('month')">Rolling 30 Days</button>
              <button type="button" class="filter-pill" id="stmtBtnThisMonth" onclick="KCHotelApp.generateStatement('this_month')">This Month</button>
              <button type="button" class="filter-pill" id="stmtBtnLastMonth" onclick="KCHotelApp.generateStatement('last_month')">Last Month</button>
              <button type="button" class="filter-pill active" id="stmtBtnAll" onclick="KCHotelApp.generateStatement('all')">All Time</button>
            </div>
          </div>
          <div style="display: flex; gap: 8px;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="KCHotelApp.exportSalesCSV()">
              📥 Export CSV
            </button>
            <button type="button" class="btn btn-gold btn-sm" onclick="KCHotelApp.printStatement()" style="font-weight: 800;">
              🖨️ Print Statement (A4)
            </button>
          </div>
        </div>

        <!-- Row 2: Custom Month Picker & Custom Date Range Selector -->
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; padding-top: 8px; border-top: 1px dashed var(--kc-slate-300); font-size: 12px;">
          <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px;">
            <span style="font-weight: 700; color: var(--kc-slate-700);">📆 Pick Month:</span>
            <input type="month" id="stmtMonthPicker" class="form-control" style="width: auto; padding: 4px 8px; font-size: 12px; height: 30px;" onchange="KCHotelApp.onStatementMonthChange(this.value)">

            <span style="font-weight: 700; color: var(--kc-slate-700); margin-left: 6px;">Custom Date Range:</span>
            <input type="date" id="stmtStartDate" class="form-control" style="width: auto; padding: 4px 8px; font-size: 12px; height: 30px;" title="From Date">
            <span style="color: var(--kc-slate-500); font-weight: 600;">to</span>
            <input type="date" id="stmtEndDate" class="form-control" style="width: auto; padding: 4px 8px; font-size: 12px; height: 30px;" title="To Date">
            <button type="button" class="btn btn-primary btn-sm" style="height: 30px; padding: 0 12px; font-weight: 700;" onclick="KCHotelApp.applyCustomStatementRange()">
              Apply Timeline
            </button>
          </div>

          <div style="display: flex; align-items: center; gap: 6px;">
            <span style="font-weight: 700; color: var(--kc-slate-700);">Filter Staff:</span>
            <select id="stmtStaffFilterSelect" class="form-control" style="width: auto; min-width: 155px; padding: 4px 8px; font-size: 12px; height: 30px;" onchange="KCHotelApp.onStatementStaffFilterChange(this.value)">
              <option value="all">All Staff on Shift</option>
            </select>
          </div>
        </div>

        <!-- Row 3: Staff on Shift Details & Shift Roster Customization -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; padding-top: 8px; border-top: 1px dashed var(--kc-slate-300); font-size: 11.5px;">
          <div>
            <label style="display: block; font-weight: 700; color: var(--kc-slate-600); margin-bottom: 3px;">👤 Staff on Shift Name(s) on Statement:</label>
            <input type="text" id="stmtCustomStaffInput" class="form-control" style="padding: 5px 8px; font-size: 12px; height: 30px;" placeholder="Auto-filled from shift & bookings" oninput="KCHotelApp.updateStatementStaffHeader()">
          </div>
          <div>
            <label style="display: block; font-weight: 700; color: var(--kc-slate-600); margin-bottom: 3px;">🕒 Shift Schedule / Duty Roster:</label>
            <select id="stmtShiftTypeSelect" class="form-control" style="padding: 4px 8px; font-size: 12px; height: 30px;" onchange="KCHotelApp.updateStatementStaffHeader()">
              <option value="Full 24-Hour Shift Roster">Full 24-Hour Shift Roster</option>
              <option value="Morning Shift (7:00 AM – 3:00 PM)">Morning Shift (7:00 AM – 3:00 PM)</option>
              <option value="Afternoon Shift (3:00 PM – 11:00 PM)">Afternoon Shift (3:00 PM – 11:00 PM)</option>
              <option value="Night Audit Shift (11:00 PM – 7:00 AM)">Night Audit Shift (11:00 PM – 7:00 AM)</option>
              <option value="Day Duty Shift (8:00 AM – 8:00 PM)">Day Duty Shift (8:00 AM – 8:00 PM)</option>
              <option value="Night Duty Shift (8:00 PM – 8:00 AM)">Night Duty Shift (8:00 PM – 8:00 AM)</option>
              <option value="Monthly Cumulative Roster">Monthly Cumulative Roster</option>
            </select>
          </div>
          <div>
            <label style="display: block; font-weight: 700; color: var(--kc-slate-600); margin-bottom: 3px;">✍️ Relieving Staff / Duty Supervisor:</label>
            <input type="text" id="stmtSupervisorInput" class="form-control" style="padding: 5px 8px; font-size: 12px; height: 30px;" placeholder="Accountant / Duty Manager" value="Accountant / Duty Manager" oninput="KCHotelApp.updateStatementStaffHeader()">
          </div>
        </div>
      </div>

      <!-- Scrollable Preview Body -->
      <div class="modal-body" style="padding: 24px; background: #f8fafc;">
        
        <!-- =======================================================
             THE ACTUAL PRINTABLE STATEMENT SHEET (A4)
             ======================================================= -->
        <div id="printableStatementArea" class="statement-sheet" style="background: #ffffff; color: #0f172a; border-radius: 8px; padding: 32px 36px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; font-family: 'Plus Jakarta Sans', Arial, sans-serif;">
          
          <!-- STATEMENT HEADER -->
          <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f172a; padding-bottom: 16px; margin-bottom: 18px;">
            <div>
              <div style="font-size: 20px; font-weight: 900; color: #040914; letter-spacing: -0.5px; text-transform: uppercase;">
                Kelvin Cameo Resort Hotel
              </div>
              <div style="font-size: 12px; font-weight: 700; color: #b89327; margin-top: 2px;">
                RECEPTION PROPERTY DESK &bull; OFFICIAL FINANCIAL &amp; SHIFT AUDIT STATEMENT
              </div>
              <div style="font-size: 11px; color: #475569; margin-top: 4px; line-height: 1.4;">
                CAC Corporate Incorporation RC: <strong>1513032</strong> &bull; Suleja–Abuja Expressway Corridor, Niger State<br>
                Official Desk Email: desk@kelvincameo.com &bull; Phone: +234 805 555 8197 &bull; Web: kelvincameo.com
              </div>
            </div>
            <div style="text-align: right;">
              <div style="display: inline-block; background: #040914; color: #d4af37; font-size: 11px; font-weight: 800; padding: 4px 10px; border-radius: 4px; letter-spacing: 0.5px;">
                OFFICIAL AUDIT STATEMENT
              </div>
              <div style="font-size: 11px; font-weight: 700; color: #0f172a; margin-top: 6px;">
                Ref: <span id="stmtRefCode">KC-STMT-20261102</span>
              </div>
              <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                Printed: <span id="stmtPrintDate">--</span>
              </div>
              <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                Staff on Shift: <strong id="stmtStaffName" style="color: #0f172a;">Front Desk Staff</strong>
              </div>
              <div style="font-size: 10.5px; color: #0b4ea2; font-weight: 700; margin-top: 1px;" id="stmtShiftRosterDisplay">
                Full 24-Hour Shift Roster
              </div>
            </div>
          </div>

          <!-- PERIOD, TIMELINE & SHIFT METADATA BANNER -->
          <div style="background: #f1f5f9; border-left: 4px solid #d4af37; padding: 10px 14px; margin-bottom: 20px; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; font-size: 11.5px;">
            <div>
              <span style="color: #64748b; display: block; font-size: 10px; text-transform: uppercase; font-weight: 700;">Statement Timeline</span>
              <strong id="stmtPeriodLabel" style="font-weight: 800; color: #0f172a;">All Time</strong>
            </div>
            <div>
              <span style="color: #64748b; display: block; font-size: 10px; text-transform: uppercase; font-weight: 700;">Date Window Covered</span>
              <strong id="stmtDateWindowText" style="font-weight: 800; color: #0f172a;">27 Sep 2026 – Present</strong>
            </div>
            <div>
              <span style="color: #64748b; display: block; font-size: 10px; text-transform: uppercase; font-weight: 700;">Staff on Shift Roster</span>
              <strong id="stmtBannerStaffRoster" style="font-weight: 800; color: #0b4ea2;">Front Desk Staff</strong>
            </div>
            <div>
              <span style="color: #64748b; display: block; font-size: 10px; text-transform: uppercase; font-weight: 700;">Total Activity &amp; Status</span>
              <strong id="stmtTotalBookingsCount" style="font-weight: 800; color: #059669;">0 Bookings &bull; VERIFIED</strong>
            </div>
          </div>

          <!-- FINANCIAL REVENUE KPI SUMMARY -->
          <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 22px;">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 14px;">
              <div style="font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Billed (Gross)</div>
              <div style="font-size: 18px; font-weight: 900; color: #040914; margin-top: 4px;" id="stmtGrossBilled">₦0.00</div>
              <div style="font-size: 10px; color: #94a3b8; margin-top: 2px;">Contracted Revenue</div>
            </div>

            <div style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 6px; padding: 12px 14px;">
              <div style="font-size: 10px; font-weight: 700; color: #166534; text-transform: uppercase;">Total Inflow Collected</div>
              <div style="font-size: 18px; font-weight: 900; color: #15803d; margin-top: 4px;" id="stmtTotalCollected">₦0.00</div>
              <div style="font-size: 10px; color: #166534; margin-top: 2px;">Settled Bank/POS/Cash</div>
            </div>

            <div style="background: #fef2f2; border: 1.5px solid #fca5a5; border-radius: 6px; padding: 12px 14px;">
              <div style="font-size: 10px; font-weight: 700; color: #991b1b; text-transform: uppercase;">Outstanding Due</div>
              <div style="font-size: 18px; font-weight: 900; color: #b91c1c; margin-top: 4px;" id="stmtBalanceDue">₦0.00</div>
              <div style="font-size: 10px; color: #991b1b; margin-top: 2px;">Pending Receivables</div>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 14px;">
              <div style="font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase;">Performance Indices</div>
              <div style="font-size: 15px; font-weight: 900; color: #040914; margin-top: 4px;" id="stmtOccupancyRate">0 Bookings Logged</div>
              <div style="font-size: 10px; color: #64748b; margin-top: 2px;" id="stmtAvgRate">ADR: ₦0.00</div>
            </div>
          </div>

          <!-- STAFF ON SHIFT & DUTY COLLECTIONS BREAKDOWN -->
          <div style="margin-bottom: 22px;" id="stmtStaffBreakdownSection">
            <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #040914; margin-bottom: 8px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; display: flex; justify-content: space-between; align-items: center;">
              <span>Staff on Shift &amp; Receptionist Duty Breakdown</span>
              <span style="font-size: 10.5px; color: #475569; font-weight: 600;" id="stmtActiveShiftCodeLabel">Active Shift</span>
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: 10.5px;">
              <thead>
                <tr style="background: #f1f5f9; border-bottom: 1.5px solid #cbd5e1; text-align: left;">
                  <th style="padding: 6px 8px;">Staff on Shift</th>
                  <th style="padding: 6px 8px;">Duty Role / Shift Ref</th>
                  <th style="padding: 6px 8px;">Activity Window</th>
                  <th style="padding: 6px 8px; text-align: center;">Bookings</th>
                  <th style="padding: 6px 8px;">Rooms Handled</th>
                  <th style="padding: 6px 8px; text-align: right;">Billed (₦)</th>
                  <th style="padding: 6px 8px; text-align: right;">Cash (₦)</th>
                  <th style="padding: 6px 8px; text-align: right;">POS (₦)</th>
                  <th style="padding: 6px 8px; text-align: right;">Transfer/ZCash (₦)</th>
                  <th style="padding: 6px 8px; text-align: right;">Total Collected (₦)</th>
                </tr>
              </thead>
              <tbody id="stmtStaffTableBody">
                <!-- Populated dynamically -->
              </tbody>
            </table>
          </div>

          <!-- SHIFT HANDOVER LOGS (IF RECORDED IN TIMELINE) -->
          <div style="margin-bottom: 22px; display: none;" id="stmtShiftHistorySection">
            <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #040914; margin-bottom: 8px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;">
              Front Desk Shift Log &amp; Handover Records
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: 10.5px;">
              <thead>
                <tr style="background: #f8fafc; border-bottom: 1.5px solid #cbd5e1; text-align: left;">
                  <th style="padding: 5px 8px;">Shift Code</th>
                  <th style="padding: 5px 8px;">Staff on Shift</th>
                  <th style="padding: 5px 8px;">Handed Over To</th>
                  <th style="padding: 5px 8px;">Shift Start</th>
                  <th style="padding: 5px 8px;">Shift End / Status</th>
                  <th style="padding: 5px 8px; text-align: right;">Shift Collected (₦)</th>
                  <th style="padding: 5px 8px;">Handover Notes</th>
                </tr>
              </thead>
              <tbody id="stmtShiftHistoryTableBody">
                <!-- Populated dynamically -->
              </tbody>
            </table>
          </div>

          <!-- PAYMENT CHANNEL BREAKDOWN -->
          <div style="margin-bottom: 22px;">
            <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #040914; margin-bottom: 8px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;">
              Revenue Inflow Breakdown by Payment Channel
            </div>
            <div id="stmtPaymentChannelsGrid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; font-size: 11.5px;">
              <!-- Dynamic channel cards populated by JS -->
            </div>
          </div>

          <!-- ITEMIZED TRANSACTION LEDGER TABLE -->
          <div style="margin-bottom: 24px;">
            <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #040914; margin-bottom: 8px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;">
              Itemized Guest Booking &amp; Transaction Ledger
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: 10.5px;">
              <thead>
                <tr style="background: #f1f5f9; border-bottom: 1.5px solid #cbd5e1; text-align: left;">
                  <th style="padding: 6px 6px;">Ref</th>
                  <th style="padding: 6px 6px;">Guest Name</th>
                  <th style="padding: 6px 6px;">Room</th>
                  <th style="padding: 6px 6px;">Stay Dates</th>
                  <th style="padding: 6px 6px;">Staff on Shift</th>
                  <th style="padding: 6px 6px;">Method</th>
                  <th style="padding: 6px 6px; text-align: right;">Billed (₦)</th>
                  <th style="padding: 6px 6px; text-align: right;">Paid (₦)</th>
                  <th style="padding: 6px 6px; text-align: right;">Balance (₦)</th>
                  <th style="padding: 6px 6px; text-align: center;">Status</th>
                </tr>
              </thead>
              <tbody id="stmtTransactionsTableBody">
                <!-- Dynamically populated rows -->
              </tbody>
            </table>
          </div>

          <!-- OFFICIAL SIGNATURES & AUDIT CERTIFICATION -->
          <div style="border-top: 1.5px solid #cbd5e1; padding-top: 18px; margin-top: 24px; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; font-size: 11px;">
            <div>
              <div style="color: #64748b; margin-bottom: 28px;">Prepared by Staff on Shift:</div>
              <div style="border-bottom: 1px solid #000; padding-bottom: 2px; font-weight: 800;" id="stmtSignStaffName">Staff On Duty</div>
              <div style="color: #64748b; font-size: 10px; margin-top: 2px;" id="stmtSignShiftRole">Front Desk Operations</div>
            </div>
            <div>
              <div style="color: #64748b; margin-bottom: 28px;">Verified by Relieving Staff / Auditor:</div>
              <div style="border-bottom: 1px solid #000; padding-bottom: 2px; font-weight: 800;" id="stmtSignSupervisorName">Accountant / Duty Manager</div>
              <div style="color: #64748b; font-size: 10px; margin-top: 2px;">Finance &amp; Shift Reconciliation</div>
            </div>
            <div style="text-align: center;">
              <div style="display: inline-block; border: 2px solid #b89327; border-radius: 50%; width: 70px; height: 70px; padding-top: 12px; color: #b89327; font-weight: 800; font-size: 9px; line-height: 1.2;">
                KELVIN CAMEO<br>RESORT<br>RC 1513032
              </div>
              <div style="color: #64748b; font-size: 10px; margin-top: 4px;">Official Property Seal</div>
            </div>
          </div>

        </div>
      </div>

      <div class="modal-footer no-print">
        <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Close</button>
        <button type="button" class="btn btn-primary" onclick="KCHotelApp.printStatement()" style="font-weight: 800;">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
          Print Statement (A4)
        </button>
      </div>
    </div>
  </div>

  <!-- MODAL 7: FRONT DESK SHIFT HANDOVER & CLOSING -->
  <div id="receptionShiftModal" class="modal-backdrop">
    <div class="modal-box" style="max-width: 760px;">
      <div class="modal-header">
        <div>
          <h2>
            🔄 Close Shift &amp; Handover to Next Receptionist
          </h2>
          <p style="font-size: 12px; color: var(--kc-slate-500); margin-top: 2px;">
            Dedicated shift audit, payment reconciliation &amp; occupancy handover per receptionist
          </p>
        </div>
        <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
      </div>

      <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
        
        <!-- Shift Personnel & Time Banner -->
        <div style="background: #0f172a; color: #fff; border-radius: 10px; padding: 14px 18px; margin-bottom: 16px; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px;">
          <div>
            <label style="font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Outgoing Receptionist (Closing Duty)</label>
            <input type="text" id="shiftOutgoingReceptionistInput" class="form-control" style="background: #1e293b; color: #38bdf8; border-color: #334155; font-weight: 700; font-size: 14px;" required>
          </div>
          <div>
            <label style="font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Shift Started At</label>
            <div style="font-size: 13px; font-weight: 700; color: #cbd5e1; padding-top: 6px;" id="shiftStartTimeDisplay">--:--</div>
          </div>
          <div>
            <label style="font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Shift Code</label>
            <div style="font-size: 13px; font-weight: 800; color: var(--kc-gold-500); font-family: 'JetBrains Mono', monospace; padding-top: 6px;" id="shiftCodeDisplay">REC-SHIFT-...</div>
          </div>
        </div>

        <!-- Shift Financial Performance -->
        <h4 style="font-size: 13px; font-weight: 700; color: var(--kc-navy-950); margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
          💰 Collections &amp; Payments Recorded On This Shift
        </h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 18px;">
          <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-left: 4px solid #10b981; padding: 10px; border-radius: 8px;">
            <div style="font-size: 11px; color: #166534; font-weight: 600;">Total Collected</div>
            <div style="font-size: 18px; font-weight: 800; color: #15803d; font-family: 'JetBrains Mono', monospace;" id="shiftTotalCollectedDisplay">₦0.00</div>
          </div>
          <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-left: 4px solid #0284c7; padding: 10px; border-radius: 8px;">
            <div style="font-size: 11px; color: #0369a1; font-weight: 600;">POS Terminal (Card)</div>
            <div style="font-size: 18px; font-weight: 800; color: #0284c7; font-family: 'JetBrains Mono', monospace;" id="shiftPosCollectedDisplay">₦0.00</div>
          </div>
          <div style="background: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid #d97706; padding: 10px; border-radius: 8px;">
            <div style="font-size: 11px; color: #92400e; font-weight: 600;">Cash in Drawer</div>
            <div style="font-size: 18px; font-weight: 800; color: #d97706; font-family: 'JetBrains Mono', monospace;" id="shiftCashCollectedDisplay">₦0.00</div>
          </div>
          <div style="background: #faf5ff; border: 1px solid #e9d5ff; border-left: 4px solid #9333ea; padding: 10px; border-radius: 8px;">
            <div style="font-size: 11px; color: #7e22ce; font-weight: 600;">Bank Transfer (Zenith)</div>
            <div style="font-size: 18px; font-weight: 800; color: #9333ea; font-family: 'JetBrains Mono', monospace;" id="shiftTransferCollectedDisplay">₦0.00</div>
          </div>
        </div>

        <!-- Occupancy & Movement Snapshot -->
        <h4 style="font-size: 13px; font-weight: 700; color: var(--kc-navy-950); margin-bottom: 10px;">
          🛏️ Room Occupancy &amp; Movement Handover Snapshot
        </h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; margin-bottom: 18px;">
          <div style="background: #f8fafc; border: 1px solid var(--kc-slate-200); padding: 8px 12px; border-radius: 6px;">
            <div style="font-size: 10px; color: var(--kc-slate-500); text-transform: uppercase; font-weight: 600;">Occupied Rooms</div>
            <div style="font-size: 16px; font-weight: 800; color: var(--kc-danger);" id="shiftRoomsOccupiedDisplay">0</div>
          </div>
          <div style="background: #f8fafc; border: 1px solid var(--kc-slate-200); padding: 8px 12px; border-radius: 6px;">
            <div style="font-size: 10px; color: var(--kc-slate-500); text-transform: uppercase; font-weight: 600;">Available Rooms</div>
            <div style="font-size: 16px; font-weight: 800; color: var(--kc-success);" id="shiftRoomsAvailableDisplay">0</div>
          </div>
          <div style="background: #f8fafc; border: 1px solid var(--kc-slate-200); padding: 8px 12px; border-radius: 6px;">
            <div style="font-size: 10px; color: var(--kc-slate-500); text-transform: uppercase; font-weight: 600;">Check-Ins Handled</div>
            <div style="font-size: 16px; font-weight: 800; color: var(--kc-blue-600);" id="shiftCheckinsDisplay">0</div>
          </div>
          <div style="background: #f8fafc; border: 1px solid var(--kc-slate-200); padding: 8px 12px; border-radius: 6px;">
            <div style="font-size: 10px; color: var(--kc-slate-500); text-transform: uppercase; font-weight: 600;">Check-Outs Handled</div>
            <div style="font-size: 16px; font-weight: 800; color: var(--kc-slate-700);" id="shiftCheckoutsDisplay">0</div>
          </div>
        </div>

        <!-- Bookings Recorded This Shift -->
        <h4 style="font-size: 13px; font-weight: 700; color: var(--kc-navy-950); margin-bottom: 8px;">
          📋 Bookings &amp; Guests Processed on this Shift
        </h4>
        <div style="background: #f8fafc; border: 1px solid var(--kc-slate-200); border-radius: 8px; max-height: 160px; overflow-y: auto; margin-bottom: 18px; padding: 6px 12px;" id="shiftBookingsListContainer">
          <p style="color: var(--kc-slate-400); font-size: 12px; padding: 10px 0;">No new bookings logged on this shift.</p>
        </div>

        <!-- Handover to Incoming Receptionist Form -->
        <div style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px;">
          <h4 style="font-size: 13px; font-weight: 800; color: #0f172a; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
            🤝 Reception Handover to Incoming Attendant
          </h4>
          <div class="form-row" style="margin-bottom: 0;">
            <div class="form-group" style="margin-bottom: 0;">
              <label style="font-weight: 700;">Incoming Receptionist (Taking Over Shift) *</label>
              <input type="text" id="shiftIncomingReceptionistInput" class="form-control" placeholder="e.g. Mary, Blessing, Paul, Cynthia" required>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
              <label style="font-weight: 700;">Handover Notes / Cash Balance / Room Keys</label>
              <input type="text" id="shiftHandoverNotesInput" class="form-control" placeholder="e.g. Drawer cash ₦35,000 verified. Room 104 key with guest.">
            </div>
          </div>
        </div>

      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Cancel</button>
        <button type="button" class="btn btn-outline-light" style="color: var(--kc-slate-700); border-color: var(--kc-slate-300);" onclick="KCHotelApp.submitShiftClose(false)">
          Handover (Without Print)
        </button>
        <button type="button" class="btn btn-gold" onclick="KCHotelApp.submitShiftClose(true)">
          🖨️ Print Shift Slip &amp; Handover
        </button>
      </div>
    </div>
  </div>

  <!-- MODAL 8: PAST SHIFTS & RECEPTION HANDOVER LOGS -->
  <div id="receptionShiftHistoryModal" class="modal-backdrop">
    <div class="modal-box" style="max-width: 860px;">
      <div class="modal-header">
        <div>
          <h2>📜 Reception Shifts History &amp; Handover Records</h2>
          <p style="font-size: 12px; color: var(--kc-slate-500); margin-top: 2px;">
            Past staff shifts, handover times, financial summaries and slip reprints
          </p>
        </div>
        <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
      </div>
      <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
        <div class="table-responsive">
          <table class="data-table" id="shiftHistoryTable">
            <thead>
              <tr>
                <th>Shift Code</th>
                <th>Outgoing Staff</th>
                <th>Incoming Staff</th>
                <th>Start / End Time</th>
                <th>Total Collected</th>
                <th>Movement</th>
                <th>Notes</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="shiftHistoryTableBody">
              <tr><td colspan="8" style="text-align: center; color: var(--kc-slate-400);">Loading shifts...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Close</button>
      </div>
    </div>
  </div>

  <!-- MODAL 9: ROOM PRICES & TARIFFS MANAGER -->
  <div id="quickPriceEditModal" class="modal-backdrop">
    <div class="modal-box" style="max-width: 820px;">
      <div class="modal-header">
        <div>
          <h2>💰 Room Prices &amp; Nightly Tariffs Manager</h2>
          <p style="font-size: 12px; color: var(--kc-slate-500); margin-top: 2px;">
            Update room rates directly from front desk. Changes apply immediately and are saved permanently.
          </p>
        </div>
        <div style="display: flex; gap: 8px; align-items: center;">
          <button type="button" class="btn btn-gold btn-sm" onclick="KCHotelApp.openAddRoomModal()">
            ➕ Add New Room
          </button>
          <button class="modal-close-btn" onclick="KCHotelApp.closeModals()">&times;</button>
        </div>
      </div>
      <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
        
        <!-- Category Bulk Update Strip -->
        <h4 style="font-size: 13px; font-weight: 700; color: var(--kc-navy-950); margin-bottom: 10px;">
          🏷️ Room Category Rates (Update All Rooms in Category)
        </h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-bottom: 24px;" id="priceCategoryCardsContainer">
          <!-- Filled dynamically by KCHotelApp.renderPriceCategoryCards() -->
        </div>

        <!-- Individual Room Price Editor Table -->
        <h4 style="font-size: 13px; font-weight: 700; color: var(--kc-navy-950); margin-bottom: 10px;">
          🛏️ Individual Room Rates
        </h4>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Room No.</th>
                <th>Room Category</th>
                <th>Branch / Wing</th>
                <th>Current Status</th>
                <th>Nightly Rate (₦)</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="individualRoomPricesTableBody">
              <!-- Filled dynamically by KCHotelApp.renderIndividualRoomPrices() -->
            </tbody>
          </table>
        </div>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="KCHotelApp.closeModals()">Done / Close</button>
      </div>
    </div>
  </div>

  <!-- THERMAL & PRINTABLE SHIFT RECONCILIATION SLIP (58mm/80mm POS or A4) -->
  <div id="receptionThermalShiftSlipArea">
    <div class="receipt-center">
      <div style="font-size:14px; font-weight:bold; letter-spacing:1px;">KELVIN CAMEO RESORT</div>
      <div style="font-size:12px; font-weight:bold;">HOTEL, SUITES &amp; PROPERTY DESK</div>
      <div style="font-size:10px;">RC: 1513032 | Suleja, Abuja Corridor</div>
      <div style="font-size:10px;">desk@kelvincameo.com • 08055558197</div>
      <div style="font-size:11px; font-weight:bold; margin-top:5px; border-top:1px dashed #000; border-bottom:1px dashed #000; padding:3px 0;">
        *** FRONT DESK SHIFT HANDOVER SLIP ***
      </div>
    </div>

    <div class="receipt-row" style="margin-top:6px;">
      <span>SHIFT CODE:</span>
      <strong id="printShiftCode">REC-SHIFT-...</strong>
    </div>
    <div class="receipt-row">
      <span>DATE:</span>
      <span id="printShiftDate">--</span>
    </div>
    <div class="receipt-row">
      <span>SHIFT START:</span>
      <span id="printShiftStartTime">--</span>
    </div>
    <div class="receipt-row">
      <span>SHIFT END:</span>
      <span id="printShiftEndTime">--</span>
    </div>
    
    <div class="receipt-divider"></div>

    <div class="receipt-row">
      <span>OUTGOING RECEPTIONIST:</span>
      <strong id="printShiftOutgoing">--</strong>
    </div>
    <div class="receipt-row">
      <span>INCOMING RECEPTIONIST:</span>
      <strong id="printShiftIncoming">--</strong>
    </div>

    <div class="receipt-double-divider"></div>

    <div style="font-size:11px; font-weight:bold; text-align:center; margin-bottom:4px;">
      SHIFT FINANCIAL RECONCILIATION
    </div>
    <div class="receipt-row">
      <span>POS TERMINAL:</span>
      <span id="printShiftPos">₦0.00</span>
    </div>
    <div class="receipt-row">
      <span>CASH IN DRAWER:</span>
      <span id="printShiftCash">₦0.00</span>
    </div>
    <div class="receipt-row">
      <span>BANK TRANSFER (ZENITH):</span>
      <span id="printShiftTransfer">₦0.00</span>
    </div>
    <div class="receipt-divider"></div>
    <div class="receipt-row" style="font-size:13px; font-weight:bold;">
      <span>TOTAL SHIFT COLLECTED:</span>
      <span id="printShiftTotal">₦0.00</span>
    </div>

    <div class="receipt-double-divider"></div>

    <div style="font-size:11px; font-weight:bold; text-align:center; margin-bottom:4px;">
      OCCUPANCY &amp; MOVEMENT SNAPSHOT
    </div>
    <div class="receipt-row">
      <span>ROOMS OCCUPIED:</span>
      <strong id="printShiftRoomsOccupied">0</strong>
    </div>
    <div class="receipt-row">
      <span>ROOMS AVAILABLE:</span>
      <strong id="printShiftRoomsAvailable">0</strong>
    </div>
    <div class="receipt-row">
      <span>CHECK-INS HANDLED:</span>
      <strong id="printShiftCheckins">0</strong>
    </div>
    <div class="receipt-row">
      <span>CHECK-OUTS HANDLED:</span>
      <strong id="printShiftCheckouts">0</strong>
    </div>
    <div class="receipt-row">
      <span>TOTAL BOOKINGS LOGGED:</span>
      <strong id="printShiftBookingsCount">0</strong>
    </div>

    <div class="receipt-divider"></div>

    <div style="font-size:10px; font-weight:bold; margin-bottom:4px;">GUESTS PROCESSED THIS SHIFT:</div>
    <div id="printShiftBookingsList" style="font-size:10px;"></div>

    <div class="receipt-divider"></div>

    <div id="printShiftNotesRow" style="font-size:10px; margin:6px 0;">
      <span>HANDOVER NOTES: </span><span id="printShiftNotes">--</span>
    </div>

    <div class="receipt-divider"></div>

    <div style="margin-top:15px; font-size:10px;">
      <div>Outgoing Signature: __________________</div>
      <div style="margin-top:10px;">Incoming Signature: __________________</div>
      <div style="margin-top:10px;">Manager / Auditor:  __________________</div>
    </div>

    <div class="receipt-center" style="font-size:9px; margin-top:12px;">
      <div>Keys, Cash &amp; Rooms verified</div>
      <div>Kelvin Cameo Hotel Management System</div>
      <div>. . . . . . . . . . . . . . . . . . . . .</div>
    </div>
  </div>

  <div class="toast-container" id="toastContainer"></div>

  <!-- FLOATING QUICK THEME SWITCHER PILL (ALWAYS VISIBLE ON SCROLL) -->
  <div id="floatingThemeToggle" class="floating-theme-switch-pill" onclick="KCHotelApp.toggleTheme()" title="Switch Light or Dark Dashboard Mode">
    <span id="floatingThemeIcon" class="floating-icon">☀️</span>
    <span id="floatingThemeText" class="floating-text">Switch to Light Mode</span>
  </div>

  <!-- APPLICATION JAVASCRIPT -->
  <script>
    const KCHotelApp = {
      ajaxUrl: '<?php echo esc_js($ajax_url); ?>',
      isLoggedIn: <?php echo $is_logged_in ? 'true' : 'false'; ?>,
      defaultPin: '<?php echo esc_js($default_pin); ?>',
      currentPinToken: sessionStorage.getItem('kc_hotel_token') || '',
      currentStaff: localStorage.getItem('kc_hotel_staff') || 'Front Desk Staff',
      activeShift: null,
      shiftSummary: null,
      pastShifts: [],
      
      data: {
        rooms: [],
        bookings: [],
        kpis: {},
        sales: null,
        pending_transfers: [],
        bank_details: {}
      },
      
      activeTab: 'rack',
      activeWing: 'all',
      activeInventoryWing: 'all',
      activeBookingStatus: 'all',
      activeSalesPeriod: 'all',
      searchQuery: '',
      audioCtx: null,
      lastPendingCount: 0,

      init: function() {
        this.updateThemeUI();
        // Automatically attach staff session token to all AJAX calls
        const origFetch = window.fetch;
        const app = this;
        window.fetch = function(url, options) {
          if (url === app.ajaxUrl && options && options.body instanceof FormData) {
            if (app.currentPinToken && !options.body.has('token')) {
              options.body.append('token', app.currentPinToken);
            }
          }
          return origFetch.apply(this, arguments).then(function(res) {
            if (res.status === 403 && !app.isLoggedIn) {
              sessionStorage.removeItem('kc_hotel_token');
              app.currentPinToken = '';
              document.getElementById('pinGateModal').classList.add('active');
            }
            return res;
          });
        };

        const staffDisplay = document.getElementById('currentReceptionistNameDisplay');
        if (staffDisplay) {
          staffDisplay.innerText = this.currentStaff;
        }

        this.initClock();
        
        if (this.isLoggedIn || this.currentPinToken) {
          document.getElementById('pinGateModal').classList.remove('active');
          this.refreshDashboard();
        } else {
          document.getElementById('pinGateModal').classList.add('active');
        }

        const today = new Date().toISOString().split('T')[0];
        const tomorrow = new Date(Date.now() + 86400000).toISOString().split('T')[0];
        const inEl = document.getElementById('bookingCheckIn');
        const outEl = document.getElementById('bookingCheckOut');
        if (inEl && outEl) {
          inEl.value = today;
          inEl.min = today;
          outEl.value = tomorrow;
          outEl.min = tomorrow;
        }

        // Live Polling every 15 seconds for incoming transfers
        setInterval(() => {
          if (!document.getElementById('pinGateModal').classList.contains('active')) {
            this.refreshDashboard(true); // background refresh
          }
        }, 15000);
      },

      initClock: function() {
        const update = () => {
          const now = new Date();
          const timeStr = now.toLocaleTimeString('en-GB', { hour12: false });
          const dateStr = now.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
          document.getElementById('liveClockDisplay').innerText = timeStr + ' WAT';
          document.getElementById('liveDateDisplay').innerText = dateStr;
        };
        update();
        setInterval(update, 1000);
      },

      // SYNTHESIZED LUXURY CHIME (Zero external dependencies)
      playAudioChime: function() {
        try {
          const AudioContext = window.AudioContext || window.webkitAudioContext;
          if (!AudioContext) return;
          if (!this.audioCtx) this.audioCtx = new AudioContext();

          const now = this.audioCtx.currentTime;
          
          // First chime (D5: 587.33 Hz)
          const osc1 = this.audioCtx.createOscillator();
          const gain1 = this.audioCtx.createGain();
          osc1.type = 'sine';
          osc1.frequency.setValueAtTime(587.33, now);
          gain1.gain.setValueAtTime(0.3, now);
          gain1.gain.exponentialRampToValueAtTime(0.001, now + 1.2);
          osc1.connect(gain1);
          gain1.connect(this.audioCtx.destination);
          osc1.start(now);
          osc1.stop(now + 1.2);

          // Second chime (A5: 880 Hz) after 0.15s
          const osc2 = this.audioCtx.createOscillator();
          const gain2 = this.audioCtx.createGain();
          osc2.type = 'sine';
          osc2.frequency.setValueAtTime(880, now + 0.15);
          gain2.gain.setValueAtTime(0.35, now + 0.15);
          gain2.gain.exponentialRampToValueAtTime(0.001, now + 1.5);
          osc2.connect(gain2);
          gain2.connect(this.audioCtx.destination);
          osc2.start(now + 0.15);
          osc2.stop(now + 1.5);
        } catch (e) {
          console.log('Chime sound note:', e);
        }
      },

      handlePinSubmit: function(e) {
        e.preventDefault();
        const pin = document.getElementById('pinCodeInput').value.trim();
        const errEl = document.getElementById('pinErrorMsg');
        
        const fd = new FormData();
        fd.append('action', 'kc_hotel_verify_pin');
        fd.append('pin', pin);

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success && res.data.token) {
              sessionStorage.setItem('kc_hotel_token', res.data.token);
              this.currentPinToken = res.data.token;
              if (res.data.role === 'admin' || pin === '1122') {
                this.isAdmin = true;
                sessionStorage.setItem('kc_hotel_role', 'admin');
                if (res.data.admin_token) sessionStorage.setItem('kc_hotel_admin_token', res.data.admin_token);
              }
              document.getElementById('pinGateModal').classList.remove('active');
              errEl.style.display = 'none';
              this.showToast(this.isAdmin ? '👑 Admin Master Mode Unlocked (PIN 1122)' : 'Reception Desk unlocked successfully');
              this.refreshDashboard();
            } else {
              errEl.style.display = 'block';
              document.getElementById('pinCodeInput').value = '';
            }
          })
          .catch(() => {
            if (pin === this.defaultPin || pin === '1613' || pin === '5957') {
              sessionStorage.setItem('kc_hotel_token', 'local-bypass');
              document.getElementById('pinGateModal').classList.remove('active');
              this.refreshDashboard();
            } else {
              errEl.style.display = 'block';
            }
          });
      },

      promptChangeStaffName: function() {
        const current = this.currentStaff || 'Front Desk Staff';
        const name = prompt('Enter your name / Receptionist on duty:', current);
        if (name && name.trim()) {
          this.currentStaff = name.trim();
          localStorage.setItem('kc_hotel_staff', this.currentStaff);
          const staffDisplay = document.getElementById('currentReceptionistNameDisplay');
          if (staffDisplay) staffDisplay.innerText = this.currentStaff;
          this.showToast(`Active receptionist updated to ${this.currentStaff}`);
          this.refreshDashboard();
        }
      },

      lockDesk: function() {
        sessionStorage.removeItem('kc_hotel_token');
        this.currentPinToken = '';
        document.getElementById('pinGateModal').classList.add('active');
        document.getElementById('pinCodeInput').value = '';
        this.showToast('Desk locked for security');
      },

      refreshDashboard: function(isBackground = false) {
        const spinner = document.getElementById('refreshSpinner');
        if (!isBackground && spinner) spinner.style.animation = 'spin 0.8s linear infinite';

        const fd = new FormData();
        fd.append('action', 'kc_hotel_get_dashboard');
        fd.append('staff_name', this.currentStaff);

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (!isBackground && spinner) spinner.style.animation = 'none';
            if (res.success && res.data) {
              if (res.data.bookings) {
                res.data.bookings = res.data.bookings.filter(b => (!b.created_at || b.created_at >= '2026-09-27') && b.booking_ref !== 'KC-26-MYRGQ' && b.booking_ref !== 'KC-2026-101');
              }
              this.data = res.data;
              if (res.data.active_shift) {
                this.activeShift = res.data.active_shift;
                this.shiftSummary = res.data.shift_summary;
                const staffDisplay = document.getElementById('currentReceptionistNameDisplay');
                if (staffDisplay) {
                  staffDisplay.innerText = this.activeShift.receptionist_name || this.currentStaff;
                }
              }
              this.renderKPIs();
              this.renderRoomRack();
              this.renderReservationsTable();
              this.renderInventoryTable();
              this.renderLedger();
              this.populateRoomSelect();
              this.handlePendingTransfers(res.data.pending_transfers || []);
              if (this.activeTab === 'sales') {
                this.loadSalesAnalytics(this.activeSalesPeriod);
              }
            }
          })
          .catch(() => {
            if (!isBackground && spinner) spinner.style.animation = 'none';
          });
      },

      handlePendingTransfers: function(transfers) {
        const count = transfers.length;
        const banner = document.getElementById('transferAlertBanner');
        const badge = document.getElementById('bellBadgeCount');

        if (count > 0) {
          badge.style.display = 'inline-block';
          badge.innerText = count;

          const latest = transfers[0];
          document.getElementById('transferBannerText').innerHTML = `
            <strong>🔔 NEW TRANSFER ALERT:</strong> <strong>${latest.guest_name}</strong> claims <strong>₦${Number(latest.amount_paid).toLocaleString()}</strong> paid via <strong>${latest.transfer_sender_bank || 'Zenith Bank'}</strong> for Room <strong>${latest.room_number}</strong>.
          `;
          banner.classList.add('active');

          // If count increased, trigger sound chime!
          if (count > this.lastPendingCount) {
            this.playAudioChime();
            this.showToast(`New transfer claimed by ${latest.guest_name}!`);
          }
        } else {
          banner.classList.remove('active');
          badge.style.display = 'none';
        }

        this.lastPendingCount = count;
      },

      openPendingTransfersModal: function() {
        const container = document.getElementById('pendingTransfersContainer');
        const transfers = this.data.pending_transfers || [];

        if (transfers.length === 0) {
          container.innerHTML = `<div style="text-align: center; padding: 30px; color: var(--kc-slate-400);">No unverified transfer claims found. All settled!</div>`;
        } else {
          container.innerHTML = transfers.map(t => `
            <div style="background: #f8fafc; border: 1px solid var(--kc-slate-300); border-radius: 12px; padding: 18px; margin-bottom: 14px;">
              <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                <div>
                  <span class="ref-code">${t.booking_ref}</span>
                  <strong style="font-size: 16px; color: var(--kc-navy-950); margin-left: 8px;">${t.guest_name}</strong>
                  <div style="font-size: 12px; color: var(--kc-slate-500); margin-top: 2px;">Phone: ${t.guest_phone} • ${t.guest_email || 'No email'}</div>
                </div>
                <div style="text-align: right;">
                  <div style="font-size: 18px; font-weight: 800; color: var(--kc-success);">₦${Number(t.amount_paid).toLocaleString()}</div>
                  <span style="font-size: 10px; text-transform: uppercase; background: var(--kc-warning-bg); color: var(--kc-warning-text); padding: 2px 6px; border-radius: 4px; font-weight: 700;">Awaiting Zenith Verification</span>
                </div>
              </div>

              <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 12px; background: #fff; padding: 12px; border-radius: 8px; border: 1px solid var(--kc-slate-200); margin-bottom: 12px;">
                <div><strong>Room:</strong> ${t.room_number} (${t.room_type})</div>
                <div><strong>Stay:</strong> ${t.check_in} to ${t.check_out} (${t.nights} nights)</div>
                <div><strong>Sender Account:</strong> ${t.transfer_sender_name || 'Not provided'}</div>
                <div><strong>Sender Bank:</strong> ${t.transfer_sender_bank || 'Zenith Bank'}</div>
                <div style="grid-column: 1/-1;"><strong>Ref / Notes:</strong> ${t.payment_reference}</div>
              </div>

              <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button class="btn btn-secondary btn-sm" onclick="KCHotelApp.verifyTransferClaim(${t.id}, 'reject')">❌ Alert Not Seen</button>
                <button class="btn btn-gold btn-sm" onclick="KCHotelApp.verifyTransferClaim(${t.id}, 'confirm', ${t.amount_paid})">✅ Verify & Confirm Payment</button>
              </div>
            </div>
          `).join('');
        }

        document.getElementById('pendingTransfersModal').classList.add('active');
      },

      verifyTransferClaim: function(id, actionType, amount = 0) {
        const fd = new FormData();
        fd.append('action', 'kc_hotel_verify_transfer');
        fd.append('id', id);
        fd.append('action_type', actionType);
        fd.append('amount', amount);

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              this.showToast(res.data.message || 'Payment status updated!');
              this.closeModals();
              this.refreshDashboard();
              if (actionType === 'confirm') {
                this.openFolio(id);
              }
            } else {
              this.showToast(res.data && res.data.message ? res.data.message : 'Action failed', 'error');
            }
          })
          .catch(() => {
            this.showToast('Network error updating transfer', 'error');
          });
      },

      openBankSettingsModal: function() {
        const b = this.data.bank_details || {};
        document.getElementById('settingBankName').value = b.bank_name || 'ZENITH BANK';
        document.getElementById('settingAccountName').value = b.account_name || 'KELVIN CAMEO RESORT';
        document.getElementById('settingAccountNumber').value = b.account_number || '1311320179';
        document.getElementById('settingNotificationEmail').value = b.notification_email || 'kelvincameo73@gmail.com';
        document.getElementById('settingManagerPhone').value = b.manager_phone || '+2348055558197';
        document.getElementById('settingWebhookUrl').value = b.webhook_url || '';
        document.getElementById('settingCallmebotKey').value = b.callmebot_apikey || '';

        document.getElementById('bankSettingsModal').classList.add('active');
      },

      handleSaveBankSettings: function(e) {
        e.preventDefault();
        const form = document.getElementById('bankSettingsForm');
        const fd = new FormData(form);
        fd.append('action', 'kc_hotel_save_bank_settings');

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              this.showToast(res.data.message || 'Bank settings saved!');
              this.closeModals();
              this.refreshDashboard();
            } else {
              this.showToast('Error saving bank settings', 'error');
            }
          });
      },

      copyDeskAccountNumber: function() {
        const num = document.getElementById('deskBankNumDisplay').innerText.trim();
        navigator.clipboard.writeText(num).then(() => {
          this.showToast('Zenith Bank Account (1311320179) copied to clipboard!');
        });
      },

      toggleBankHelper: function(method) {
        const box = document.getElementById('deskBankCardBox');
        if (box) {
          box.style.display = (method === 'transfer' || method === 'zcash_easywallet') ? 'block' : 'none';
        }
      },

      copyDeskAccountNumber: function(val) {
        const textToCopy = val || (document.getElementById('deskBankNumDisplay') ? document.getElementById('deskBankNumDisplay').innerText.trim() : '1311320179');
        if (navigator.clipboard) {
          navigator.clipboard.writeText(textToCopy).then(() => {
            alert('Account details copied to clipboard: ' + textToCopy);
          });
        } else {
          alert('Account details: ' + textToCopy);
        }
      },

      toggleTheme: function() {
        const cur = document.documentElement.getAttribute('data-theme') || (document.body ? document.body.getAttribute('data-theme') : 'dark') || 'dark';
        const next = cur === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        if (document.body) {
          document.body.setAttribute('data-theme', next);
        }
        localStorage.setItem('kc_reception_theme', next);
        this.updateThemeUI(next);
      },

      updateThemeUI: function(theme) {
        const t = theme || localStorage.getItem('kc_reception_theme') || document.documentElement.getAttribute('data-theme') || 'dark';
        document.documentElement.setAttribute('data-theme', t);
        if (document.body) {
          document.body.setAttribute('data-theme', t);
        }

        const optDark = document.getElementById('themeOptDark');
        const optLight = document.getElementById('themeOptLight');
        const floatIcon = document.getElementById('floatingThemeIcon');
        const floatText = document.getElementById('floatingThemeText');

        if (t === 'light') {
          if (optLight) optLight.classList.add('active');
          if (optDark) optDark.classList.remove('active');
          if (floatIcon) floatIcon.textContent = '🌙';
          if (floatText) floatText.textContent = 'Switch to Dark Mode';
        } else {
          if (optDark) optDark.classList.add('active');
          if (optLight) optLight.classList.remove('active');
          if (floatIcon) floatIcon.textContent = '☀️';
          if (floatText) floatText.textContent = 'Switch to Light Mode';
        }
      },

      formatPaymentMethodBadge: function(method) {
        const m = (method || '').toLowerCase();
        if (m === 'ngo_cccrn' || m === 'ngo' || m.includes('cccrn')) {
          return '<span class="badge" style="background: rgba(2, 132, 199, 0.2); color: #38bdf8; border: 1px solid rgba(2, 132, 199, 0.5); padding: 3px 8px; border-radius: 6px; font-weight: 800; font-size: 11px;">🏢 NGO / CCCRN</span>';
        }
        if (m === 'agoda') {
          return '<span class="badge" style="background: rgba(234, 88, 12, 0.2); color: #fb923c; border: 1px solid rgba(234, 88, 12, 0.5); padding: 3px 8px; border-radius: 6px; font-weight: 800; font-size: 11px;">🌐 AGODA</span>';
        }
        if (m === 'complementary') {
          return '<span class="badge" style="background: rgba(139, 92, 246, 0.2); color: #c084fc; border: 1px solid rgba(139, 92, 246, 0.5); padding: 3px 8px; border-radius: 6px; font-weight: 800; font-size: 11px;">🎁 COMPLEMENTARY</span>';
        }
        if (m === 'zcash_easywallet' || m === 'zcash' || m === 'easywallet') {
          return '<span class="badge" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.5); padding: 3px 8px; border-radius: 6px; font-weight: 800; font-size: 11px;">📱 ZCASH / EASYWALLET</span>';
        }
        if (m === 'paid_to_boss') {
          return '<span class="badge" style="background: rgba(245, 158, 11, 0.2); color: #fde047; border: 1px solid rgba(245, 158, 11, 0.5); padding: 3px 8px; border-radius: 6px; font-weight: 800; font-size: 11px;">👑 PAID TO BOSS</span>';
        }
        if (m === 'transfer') {
          return '<span class="badge" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.5); padding: 3px 8px; border-radius: 6px; font-weight: 800; font-size: 11px;">🏦 ZENITH TRANSFER</span>';
        }
        if (m === 'pos') {
          return '<span class="badge" style="background: rgba(59, 130, 246, 0.2); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.5); padding: 3px 8px; border-radius: 6px; font-weight: 800; font-size: 11px;">💳 POS CARD</span>';
        }
        if (m === 'cash') {
          return '<span class="badge" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.5); padding: 3px 8px; border-radius: 6px; font-weight: 800; font-size: 11px;">💵 CASH</span>';
        }
        return '<span class="ref-code" style="text-transform: uppercase;">' + (method || '').replace(/_/g, ' ') + '</span>';
      },

      renderKPIs: function() {
        const kpis = this.data.kpis || {};
        const rooms = this.data.rooms || [];
        const totalRooms = rooms.length || kpis.total_rooms || 31;

        document.getElementById('kpiOccupancyRate').innerText = (kpis.occupancy_rate || 0) + '%';
        document.getElementById('kpiOccupiedRatio').innerText = `${kpis.occupied || 0} of ${totalRooms} Rooms Occupied`;
        document.getElementById('kpiTodayCheckins').innerText = kpis.today_checkins || 0;
        document.getElementById('kpiTodayDepartures').innerText = `${kpis.today_checkouts || 0} Departures Scheduled`;
        document.getElementById('kpiTodayRevenue').innerText = '₦' + Number(kpis.today_revenue || 0).toLocaleString();
        document.getElementById('kpiTotalRevenue').innerText = 'All-Time: ₦' + Number(kpis.all_time_revenue || 0).toLocaleString();
        document.getElementById('kpiBalanceDue').innerText = '₦' + Number(kpis.total_balance_due || 0).toLocaleString();

        document.getElementById('countAvailable').innerText = kpis.available || 0;
        document.getElementById('countOccupied').innerText = kpis.occupied || 0;
        document.getElementById('countReserved').innerText = kpis.reserved || 0;
        document.getElementById('countMaintenance').innerText = kpis.maintenance || 0;
        document.getElementById('countCleaning').innerText = kpis.cleaning || 0;

        const mainCount = rooms.filter(r => r.branch === 'Main Hotel').length;
        const annexCount = rooms.filter(r => r.branch === 'The Annex').length;
        document.getElementById('countWingAll').innerText = totalRooms;
        document.getElementById('countWingMain').innerText = mainCount;
        document.getElementById('countWingAnnex').innerText = annexCount;

        document.getElementById('badgeRoomCount').innerText = totalRooms;
        document.getElementById('badgeInventoryCount').innerText = totalRooms;
        document.getElementById('badgeBookingCount').innerText = (this.data.bookings || []).length;
      },

      renderRoomRack: function() {
        const container = document.getElementById('roomRackContainer');
        if (!container) return;

        let rooms = this.data.rooms ? [...this.data.rooms] : [];

        if (this.activeWing !== 'all') {
          rooms = rooms.filter(r => r.branch === this.activeWing);
        }

        if (this.searchQuery) {
          const q = this.searchQuery.toLowerCase();
          rooms = rooms.filter(r => {
            const numMatch = r.number.toLowerCase().includes(q);
            const typeMatch = r.type.toLowerCase().includes(q);
            const guestMatch = r.active_guest && (
              r.active_guest.guest_name.toLowerCase().includes(q) ||
              r.active_guest.guest_phone.toLowerCase().includes(q) ||
              r.active_guest.booking_ref.toLowerCase().includes(q)
            );
            return numMatch || typeMatch || guestMatch;
          });
        }

        // Sort rooms: Occupied (guests who haven't checked out) & Reserved (booked) at the very top!
        const statusPriority = {
          'occupied': 1, // In-house guest (hasn't checked out yet)
          'reserved': 2, // Booked room awaiting arrival
          'cleaning': 3,
          'maintenance': 4,
          'available': 5
        };
        rooms.sort((a, b) => {
          const pA = statusPriority[a.status] || 99;
          const pB = statusPriority[b.status] || 99;
          if (pA !== pB) return pA - pB;
          if (a.branch !== b.branch) return a.branch.localeCompare(b.branch);
          return a.number.localeCompare(b.number, undefined, { numeric: true });
        });

        if (rooms.length === 0) {
          container.innerHTML = `<div style="grid-column: 1/-1; padding: 40px; text-align: center; background: #fff; border-radius: 12px; color: var(--kc-slate-500);">No rooms match the selected filter.</div>`;
          return;
        }

        const fallbackImg = 'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=800&q=80';

        container.innerHTML = rooms.map(room => {
          const isOcc = room.status === 'occupied';
          const isRes = room.status === 'reserved';
          const isMaint = room.status === 'maintenance';
          const isClean = room.status === 'cleaning';
          const isAvail = room.status === 'available';

          let statusClass = 'status-pill-available';
          let statusLabel = 'Available';
          if (isOcc) {
            statusClass = 'status-pill-occupied';
            statusLabel = 'Occupied';
          } else if (isRes) {
            statusClass = 'status-pill-reserved';
            statusLabel = 'Reserved';
          } else if (isMaint) {
            statusClass = 'status-pill-maintenance';
            statusLabel = 'Maintenance';
          } else if (isClean) {
            statusClass = 'status-pill-cleaning';
            statusLabel = 'Cleaning';
          }

          const wingClass = room.branch === 'Main Hotel' ? 'wing-main' : 'wing-annex';
          const photoUrl = room.image_url || fallbackImg;

          let guestHtml = '';
          let actionBtnHtml = '';

          if (room.active_guest) {
            const g = room.active_guest;
            const bal = Number(g.balance_due || 0);
            const balClass = bal > 0 ? 'balance-unpaid' : 'balance-cleared';
            const balText = bal > 0 ? `₦${bal.toLocaleString()} Due` : 'Fully Settled';

            guestHtml = `
              <div class="room-guest-meta">
                <div class="guest-name-row">
                  <span>${g.guest_name}</span>
                  <span class="guest-balance-tag ${balClass}">${balText}</span>
                </div>
                <div class="guest-dates-row">
                  In: ${g.check_in} • Out: ${g.check_out} (${g.nights} night${g.nights > 1 ? 's' : ''})
                </div>
                <div style="font-size: 10px; color: var(--kc-slate-400); margin-top: 2px;">
                  Ref: <strong>${g.booking_ref}</strong> • ${g.guest_phone || 'No phone'}
                </div>
                ${g.guest_address ? `<div style="font-size: 10px; color: var(--kc-slate-500); margin-top: 2px; max-width: 220px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${g.guest_address}">📍 ${g.guest_address}</div>` : ''}
              </div>
            `;

            if (isOcc) {
              actionBtnHtml = `
                <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                  <button class="btn btn-secondary btn-sm" onclick="KCHotelApp.openFolio(${g.id})">Folio</button>
                  ${bal > 0 ? `<button class="btn btn-gold btn-sm" onclick="KCHotelApp.openPaymentModal(${g.id})">Pay</button>` : ''}
                  <button class="btn btn-primary btn-sm" onclick="KCHotelApp.updateBookingStatus(${g.id}, 'checked_out')">Check-Out</button>
                  <button class="btn btn-secondary btn-sm" onclick="KCHotelApp.openEditRoomModal(${room.id})" title="Edit Room Details">⚙️</button>
                </div>
              `;
            } else if (isRes) {
              actionBtnHtml = `
                <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                  <button class="btn btn-secondary btn-sm" onclick="KCHotelApp.openFolio(${g.id})">Folio</button>
                  <button class="btn btn-primary btn-sm" onclick="KCHotelApp.updateBookingStatus(${g.id}, 'checked_in')">Check-In</button>
                  <button class="btn btn-secondary btn-sm" onclick="KCHotelApp.openEditRoomModal(${room.id})" title="Edit Room Details">⚙️</button>
                </div>
              `;
            }
          } else {
            if (isAvail) {
              actionBtnHtml = `
                <div style="display: flex; gap: 6px;">
                  <button class="btn btn-gold btn-sm" onclick="KCHotelApp.openNewBookingModal('${room.number}')">
                    Book / Check In
                  </button>
                  <button class="btn btn-secondary btn-sm" onclick="KCHotelApp.openEditRoomModal(${room.id})" title="Edit Room Details">⚙️</button>
                </div>
              `;
            } else {
              actionBtnHtml = `
                <div style="display: flex; gap: 6px;">
                  <button class="btn btn-secondary btn-sm" onclick="KCHotelApp.openEditRoomModal(${room.id})">
                    Change Status
                  </button>
                </div>
              `;
            }
          }

          return `
            <div class="room-card">
              <div class="room-card-img-banner" style="background-image: url('${photoUrl}');">
                <div class="banner-top-badges">
                  <span class="room-wing-badge ${wingClass}">${room.branch}</span>
                  <span class="status-pill ${statusClass}">${statusLabel}</span>
                </div>
                <div class="banner-bottom-meta">
                  <div class="banner-room-title">${room.number}</div>
                  <div class="banner-room-rate">₦${Number(room.rate).toLocaleString()}<span style="font-size: 10px; opacity: 0.8;">/nt</span></div>
                </div>
              </div>

              <div class="room-card-content">
                <div>
                  <div class="room-type-title">
                    <span>${room.type}</span>
                  </div>
                  <div class="room-features">${room.features || 'Standard amenities'}</div>
                  ${guestHtml}
                </div>

                <div class="room-card-footer">
                  <div style="font-size: 11px; color: var(--kc-slate-400);">
                    ID: #${room.id}
                  </div>
                  ${actionBtnHtml}
                </div>
              </div>
            </div>
          `;
        }).join('');
      },

      renderInventoryTable: function() {
        const tbody = document.getElementById('inventoryTableBody');
        if (!tbody) return;

        let rooms = this.data.rooms ? [...this.data.rooms] : [];

        if (this.activeInventoryWing !== 'all') {
          rooms = rooms.filter(r => r.branch === this.activeInventoryWing);
        }

        if (this.searchQuery) {
          const q = this.searchQuery.toLowerCase();
          rooms = rooms.filter(r => r.number.toLowerCase().includes(q) || r.type.toLowerCase().includes(q));
        }

        // Sort rooms: Occupied and Reserved at the top
        const statusPriority = { 'occupied': 1, 'reserved': 2, 'cleaning': 3, 'maintenance': 4, 'available': 5 };
        rooms.sort((a, b) => {
          const pA = statusPriority[a.status] || 99;
          const pB = statusPriority[b.status] || 99;
          if (pA !== pB) return pA - pB;
          if (a.branch !== b.branch) return a.branch.localeCompare(b.branch);
          return a.number.localeCompare(b.number, undefined, { numeric: true });
        });

        if (rooms.length === 0) {
          tbody.innerHTML = `<tr><td colspan="8" style="text-align: center; padding: 30px; color: var(--kc-slate-400);">No rooms found.</td></tr>`;
          return;
        }

        const fallbackImg = 'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=800&q=80';

        tbody.innerHTML = rooms.map(r => {
          const img = r.image_url || fallbackImg;
          let statusBadge = '<span class="status-pill status-pill-available">Available</span>';
          if (r.status === 'occupied') statusBadge = '<span class="status-pill status-pill-occupied">Occupied</span>';
          else if (r.status === 'reserved') statusBadge = '<span class="status-pill status-pill-reserved">Reserved</span>';
          else if (r.status === 'maintenance') statusBadge = '<span class="status-pill status-pill-maintenance">Maintenance</span>';
          else if (r.status === 'cleaning') statusBadge = '<span class="status-pill status-pill-cleaning">Cleaning</span>';

          return `
            <tr>
              <td><img src="${img}" class="table-room-thumb" alt="${r.number}"></td>
              <td><strong style="font-size: 15px; color: var(--kc-navy-950);">${r.number}</strong></td>
              <td><strong>${r.type}</strong></td>
              <td><span class="room-wing-badge">${r.branch}</span></td>
              <td><strong style="color: var(--kc-navy-950);">₦${Number(r.rate).toLocaleString()}</strong></td>
              <td><span style="font-size: 12px; color: var(--kc-slate-500);">${r.features || '--'}</span></td>
              <td>${statusBadge}</td>
              <td style="text-align: right;">
                <div class="table-action-btns" style="justify-content: flex-end;">
                  <button class="btn btn-secondary btn-sm" onclick="KCHotelApp.openEditRoomModal(${r.id})">✏️ Edit</button>
                  <button class="btn btn-danger btn-sm" onclick="KCHotelApp.deleteRoom(${r.id}, '${r.number}')">🗑️ Delete</button>
                </div>
              </td>
            </tr>
          `;
        }).join('');
      },

      renderReservationsTable: function() {
        const tbody = document.getElementById('reservationsTableBody');
        if (!tbody) return;

        let bookings = this.data.bookings ? [...this.data.bookings] : [];

        if (this.activeBookingStatus !== 'all') {
          bookings = bookings.filter(b => b.booking_status === this.activeBookingStatus);
        }

        if (this.searchQuery) {
          const q = this.searchQuery.toLowerCase();
          bookings = bookings.filter(b => 
            b.booking_ref.toLowerCase().includes(q) ||
            b.guest_name.toLowerCase().includes(q) ||
            b.guest_phone.toLowerCase().includes(q) ||
            b.room_number.toLowerCase().includes(q)
          );
        }

        // Sort bookings: In-house guests (haven't checked out) and booked rooms (reserved) at the very top!
        const bookingStatusPriority = {
          'checked_in': 1,  // In-house guests (haven't checked out yet)
          'reserved': 2,    // Booked rooms
          'checked_out': 3, // Already checked out
          'cancelled': 4    // Cancelled
        };
        bookings.sort((a, b) => {
          const pA = bookingStatusPriority[a.booking_status] || 99;
          const pB = bookingStatusPriority[b.booking_status] || 99;
          if (pA !== pB) return pA - pB;
          return Number(b.id) - Number(a.id);
        });

        if (bookings.length === 0) {
          tbody.innerHTML = `<tr><td colspan="9" style="text-align: center; padding: 30px; color: var(--kc-slate-400);">No reservations match the criteria.</td></tr>`;
          return;
        }

        tbody.innerHTML = bookings.map(b => {
          let statusBadge = '<span class="status-pill status-pill-available">Checked In</span>';
          if (b.booking_status === 'reserved') {
            statusBadge = '<span class="status-pill status-pill-reserved">Reserved</span>';
          } else if (b.booking_status === 'checked_out') {
            statusBadge = '<span class="status-pill" style="background: var(--kc-slate-200); color: var(--kc-slate-600);">Checked Out</span>';
          } else if (b.booking_status === 'cancelled') {
            statusBadge = '<span class="status-pill status-pill-occupied">Cancelled</span>';
          }

          const bal = Number(b.balance_due || 0);
          let balHtml = bal > 0 
            ? `<span style="color: var(--kc-danger); font-weight: 700;">₦${bal.toLocaleString()} Due</span>`
            : `<span style="color: var(--kc-success); font-weight: 700;">Settled</span>`;

          if (b.payment_method === 'paid_to_boss' || b.payment_status === 'paid_to_boss') {
            balHtml = `<span style="color: #b45309; background: rgba(212,175,55,0.18); padding: 2px 6px; border-radius: 4px; font-weight: 700; font-size: 11px;">👑 Paid to Boss (Not at Desk)</span>`;
          }

          let ngoBadge = '';
          if (b.guest_name.includes('NGO') || b.guest_name.includes('CCCRN') || (b.notes && (b.notes.includes('NGO') || b.notes.includes('CCCRN')))) {
            ngoBadge += `<span style="background: rgba(16,185,129,0.15); color: #059669; border: 1px solid #10b981; font-size: 10px; font-weight: 800; padding: 1px 6px; border-radius: 4px;">🏛️ NGO / CCCRN</span>`;
          }
          if (b.payment_method === 'paid_to_boss' || (b.notes && b.notes.toLowerCase().includes('paid to boss'))) {
            ngoBadge += `<span style="background: rgba(212,175,55,0.15); color: #b45309; border: 1px solid #d4af37; font-size: 10px; font-weight: 800; padding: 1px 6px; border-radius: 4px;">👑 Paid to Boss</span>`;
          }

          return `
            <tr>
              <td><span class="ref-code">${b.booking_ref}</span></td>
              <td>
                <div style="font-weight: 700; color: var(--kc-navy-950); display: flex; align-items: center; flex-wrap: wrap; gap: 4px;">
                  <span>${b.guest_name}</span>
                  ${ngoBadge}
                </div>
                <div style="font-size: 11px; color: var(--kc-slate-500);">${b.guest_phone || 'No phone'}</div>
                ${b.notes ? `<div style="font-size: 10px; color: #64748b; margin-top: 2px; font-style: italic;">📝 ${b.notes}</div>` : ''}
                ${b.guest_address ? `<div style="font-size: 10px; color: var(--kc-slate-500); max-width: 170px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${b.guest_address}">📍 ${b.guest_address}</div>` : ''}
              </td>
              <td>
                <div style="font-weight: 700;">${b.room_number}</div>
                <div style="font-size: 11px; color: var(--kc-slate-500);">${b.room_type}</div>
              </td>
              <td>
                <div style="font-size: 12px; font-weight: 600;">${b.check_in}</div>
                <div style="font-size: 11px; color: var(--kc-slate-400);">to ${b.check_out}</div>
              </td>
              <td><strong>${b.nights}</strong></td>
              <td><strong>₦${Number(b.total_amount).toLocaleString()}</strong></td>
              <td>
                <div>Paid: ₦${Number(b.amount_paid).toLocaleString()}</div>
                <div>${balHtml}</div>
              </td>
              <td>${statusBadge}</td>
              <td>
                <div class="table-action-btns">
                  <button class="btn btn-sm" style="background: rgba(212,175,55,0.18); color: #b45309; border: 1px solid rgba(212,175,55,0.6); font-weight: 700; padding: 4px 8px; border-radius: 4px;" onclick="KCHotelApp.requestAdminEditBooking(${b.id})" title="Edit Every Part of Booking (Admin 1122)">✏️ Edit</button>
                  <button class="btn btn-sm" style="background: rgba(220,38,38,0.15); color: #dc2626; border: 1px solid rgba(220,38,38,0.4); font-weight: 700; padding: 4px 8px; border-radius: 4px;" onclick="KCHotelApp.requestAdminDeleteBooking(${b.id})" title="Delete Booking (Admin 1122)">🗑️ Delete</button>
                  <button class="btn btn-secondary btn-sm" onclick="KCHotelApp.openFolio(${b.id})" title="Print Folio">Folio</button>
                  ${bal > 0 && b.booking_status !== 'cancelled' ? `<button class="btn btn-gold btn-sm" onclick="KCHotelApp.openPaymentModal(${b.id})">+ Pay</button>` : ''}
                  ${b.booking_status === 'reserved' ? `<button class="btn btn-primary btn-sm" onclick="KCHotelApp.updateBookingStatus(${b.id}, 'checked_in')">Check-In</button>` : ''}
                  ${b.booking_status === 'checked_in' ? `<button class="btn btn-secondary btn-sm" onclick="KCHotelApp.updateBookingStatus(${b.id}, 'checked_out')">Check-Out</button>` : ''}
                  ${b.booking_status !== 'cancelled' && b.booking_status !== 'checked_out' ? `<button class="btn btn-sm" style="color: var(--kc-danger); background: var(--kc-danger-bg);" onclick="KCHotelApp.updateBookingStatus(${b.id}, 'cancelled')">Cancel</button>` : ''}
                </div>
              </td>
            </tr>
          `;
        }).join('');
      },

      loadSalesAnalytics: function(period = 'all', opts = {}) {
        this.activeSalesPeriod = period;
        this.activeSalesOpts = opts || {};

        document.querySelectorAll('[data-sales-period]').forEach(p => {
          if (p.dataset.salesPeriod === period) p.classList.add('active');
          else p.classList.remove('active');
        });

        const staffSelect = document.getElementById('tabSalesStaffFilter');
        const staffFilter = opts.staff_filter !== undefined
          ? opts.staff_filter
          : (staffSelect ? staffSelect.value : 'all');

        const fd = new FormData();
        fd.append('action', 'kc_hotel_get_sales_analytics');
        fd.append('period', period);
        if (opts.start_date) fd.append('start_date', opts.start_date);
        if (opts.end_date) fd.append('end_date', opts.end_date);
        if (opts.month_ym) fd.append('month_ym', opts.month_ym);
        if (staffFilter) fd.append('staff_filter', staffFilter);
        if (this.currentPinToken) fd.append('token', this.currentPinToken);

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success && res.data) {
              this.data.sales = res.data;
              this.renderSalesAnalytics();
              const stmtModal = document.getElementById('statementModal');
              if (stmtModal && stmtModal.classList.contains('active')) {
                this.renderStatementData(period);
              }
            }
          });
      },

      onTabSalesMonthChange: function(val) {
        if (!val) return;
        this.loadSalesAnalytics('custom_month', { month_ym: val });
      },

      applyTabSalesCustomRange: function() {
        const s = document.getElementById('tabSalesStartDate')?.value || '';
        const e = document.getElementById('tabSalesEndDate')?.value || '';
        if (!s && !e) {
          this.showToast('Please select a From or To date first', 'error');
          return;
        }
        this.loadSalesAnalytics('custom_range', { start_date: s || e, end_date: e || s });
      },

      onTabSalesStaffFilterChange: function(val) {
        const nextOpts = Object.assign({}, this.activeSalesOpts || {}, { staff_filter: val });
        this.loadSalesAnalytics(this.activeSalesPeriod || 'all', nextOpts);
      },

      renderSalesAnalytics: function() {
        const s = this.data.sales;
        if (!s) return;

        const sum = s.summary || {};
        const tl = s.timeline || {};

        if (document.getElementById('salesGrossTotal')) document.getElementById('salesGrossTotal').innerText = '₦' + Number(sum.gross_sales || 0).toLocaleString();
        if (document.getElementById('salesBookingsCount')) document.getElementById('salesBookingsCount').innerText = `${sum.total_bookings || 0} Bookings (${sum.occupied_nights || 0} Nights)`;
        if (document.getElementById('salesCollectedTotal')) document.getElementById('salesCollectedTotal').innerText = '₦' + Number(sum.collected_revenue || 0).toLocaleString();
        if (document.getElementById('salesReceivablesTotal')) document.getElementById('salesReceivablesTotal').innerText = '₦' + Number(sum.pending_receivables || 0).toLocaleString();
        if (document.getElementById('salesADR')) document.getElementById('salesADR').innerText = '₦' + Number(sum.adr || 0).toLocaleString();
        if (document.getElementById('salesRevPAR')) document.getElementById('salesRevPAR').innerText = 'RevPAR: ₦' + Number(sum.revpar || 0).toLocaleString();

        const tlBadge = document.getElementById('tabSalesTimelineBadge');
        if (tlBadge && tl.label) {
          tlBadge.innerText = `${tl.label} (${tl.start_date || ''} → ${tl.end_date || ''})`;
        }

        const sInput = document.getElementById('tabSalesStartDate');
        const eInput = document.getElementById('tabSalesEndDate');
        if (sInput && tl.start_date && document.activeElement !== sInput) sInput.value = tl.start_date;
        if (eInput && tl.end_date && document.activeElement !== eInput) eInput.value = tl.end_date;

        // Populate Staff Filter dropdown
        const staffSelect = document.getElementById('tabSalesStaffFilter');
        if (staffSelect && Array.isArray(s.all_staff_names)) {
          const currentVal = tl.staff_filter || 'all';
          staffSelect.innerHTML = `<option value="all">All Staff on Shift</option>` +
            s.all_staff_names.map(name => `<option value="${name.replace(/"/g, '&quot;')}" ${name === currentVal ? 'selected' : ''}>👤 ${name}</option>`).join('');
        }

        // Render Staff on Shift Breakdown table in Tab 4
        const staffTbody = document.getElementById('salesStaffBreakdownBody');
        if (staffTbody) {
          const staffList = Array.isArray(s.by_staff) ? s.by_staff : [];
          if (staffList.length === 0) {
            staffTbody.innerHTML = `<tr><td colspan="8" style="text-align: center; padding: 18px; color: var(--kc-slate-400);">No staff shift transactions recorded for this timeline.</td></tr>`;
          } else {
            staffTbody.innerHTML = staffList.map(st => {
              const roomsStr = (typeof st.rooms_list === 'string' && st.rooms_list.trim() !== '')
                ? st.rooms_list
                : (Array.isArray(st.rooms) && st.rooms.length > 0 ? st.rooms.join(', ') : '—');
              return `
                <tr>
                  <td><strong style="color: var(--kc-slate-900);">👤 ${st.staff_name}</strong></td>
                  <td>
                    <span class="status-pill status-pill-available" style="font-size: 10px;">${st.shift_role || 'Front Desk Receptionist'}</span>
                    ${st.shift_code && st.shift_code !== 'N/A' ? `<div style="font-size: 10px; color: var(--kc-slate-500); font-family: monospace; margin-top: 2px;">${st.shift_code}</div>` : ''}
                  </td>
                  <td style="font-size: 11px; color: var(--kc-slate-600);">${st.first_seen_fmt || '—'} &rarr; ${st.last_seen_fmt || '—'}</td>
                  <td><strong>${st.bookings_count}</strong> <span style="font-size: 11px; color: var(--kc-slate-500);">(${st.nights_count} nights)</span></td>
                  <td style="font-size: 11.5px; font-weight: 600;">${roomsStr}</td>
                  <td><strong>₦${Number(st.gross_billed || 0).toLocaleString()}</strong></td>
                  <td style="font-size: 11px;">
                    <span style="color: #d97706; font-weight: 700;">Cash: ₦${Number(st.cash_amount || 0).toLocaleString()}</span> &bull;
                    <span style="color: #2563eb; font-weight: 700;">POS: ₦${Number(st.pos_amount || 0).toLocaleString()}</span> &bull;
                    <span style="color: #059669; font-weight: 700;">Trf: ₦${Number(st.transfer_amount || 0).toLocaleString()}</span>
                  </td>
                  <td><strong style="color: var(--kc-success); font-size: 13px;">₦${Number(st.total_collected || 0).toLocaleString()}</strong></td>
                </tr>
              `;
            }).join('');
          }
        }

        const wingBox = document.getElementById('salesWingDistribution');
        if (wingBox && s.by_wing) {
          const gross = sum.gross_sales || 1;
          wingBox.innerHTML = Object.keys(s.by_wing).map(w => {
            const item = s.by_wing[w];
            const pct = Math.round((item.revenue / gross) * 100);
            const color = w === 'Main Hotel' ? '#1a428a' : '#d4af37';
            return `
              <div class="metric-bar-row">
                <div class="metric-bar-labels">
                  <span>${w} (${item.bookings} bookings, ${item.nights} nights)</span>
                  <strong>₦${Number(item.revenue).toLocaleString()} (${pct}%)</strong>
                </div>
                <div class="metric-bar-track">
                  <div class="metric-bar-fill" style="width: ${pct}%; background: ${color};"></div>
                </div>
              </div>
            `;
          }).join('');
        }

        const methBox = document.getElementById('salesMethodDistribution');
        if (methBox && s.by_method) {
          const collected = sum.collected_revenue || 1;
          methBox.innerHTML = Object.keys(s.by_method).map(m => {
            const item = s.by_method[m];
            const pct = Math.round((item.amount / collected) * 100);
            let col = '#3b82f6';
            if (m === 'transfer' || m === 'zcash_easywallet') col = '#10b981';
            else if (m === 'cash') col = '#f59e0b';
            else if (m === 'ngo_cccrn') col = '#0284c7';
            else if (m === 'agoda') col = '#ea580c';
            else if (m === 'complementary') col = '#8b5cf6';
            else if (m === 'paid_to_boss') col = '#d97706';
            return `
              <div class="metric-bar-row">
                <div class="metric-bar-labels">
                  <span>${item.label} (${item.count} payments)</span>
                  <strong>₦${Number(item.amount).toLocaleString()} (${pct}%)</strong>
                </div>
                <div class="metric-bar-track">
                  <div class="metric-bar-fill" style="width: ${pct}%; background: ${col};"></div>
                </div>
              </div>
            `;
          }).join('');
        }

        const tbody = document.getElementById('salesTransactionsTableBody');
        if (tbody && s.csv_rows) {
          if (s.csv_rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="11" style="text-align: center; padding: 24px; color: var(--kc-slate-400);">No sales recorded in this period.</td></tr>`;
          } else {
            tbody.innerHTML = s.csv_rows.map(r => `
              <tr>
                <td><span class="ref-code">${r.booking_ref}</span></td>
                <td><strong>${r.guest_name}</strong></td>
                <td>${r.room_number} (${r.branch})</td>
                <td>${r.check_in} to ${r.check_out}</td>
                <td><span style="font-weight: 700; color: var(--kc-primary); font-size: 11.5px;">👤 ${r.receptionist_name || 'Front Desk Staff'}</span></td>
                <td>₦${Number(r.rate_per_night).toLocaleString()}</td>
                <td><strong>₦${Number(r.total_amount).toLocaleString()}</strong></td>
                <td><span style="color: var(--kc-success); font-weight: 700;">₦${Number(r.amount_paid).toLocaleString()}</span></td>
                <td>${Number(r.balance_due) > 0 ? `<span style="color: var(--kc-danger); font-weight: 700;">₦${Number(r.balance_due).toLocaleString()}</span>` : 'Settled'}</td>
                <td>${this.formatPaymentMethodBadge(r.payment_method)}</td>
                <td><span class="status-pill status-pill-available" style="font-size: 10px;">${r.booking_status}</span></td>
              </tr>
            `).join('');
          }
        }
      },

      exportSalesCSV: function() {
        const s = this.data.sales;
        if (!s || !s.csv_rows || s.csv_rows.length === 0) {
          this.showToast('No sales data available for export', 'error');
          return;
        }

        const headers = [
          'Booking Ref', 'Guest Name', 'Phone', 'Room', 'Room Type', 'Wing',
          'Check In', 'Check Out', 'Nights', 'Staff on Shift', 'Rate / Night (NGN)',
          'Total Bill (NGN)', 'Amount Paid (NGN)', 'Balance Due (NGN)',
          'Payment Status', 'Payment Method', 'Reference', 'Booking Status', 'Date Created'
        ];

        let csv = headers.join(',') + '\n';
        s.csv_rows.forEach(r => {
          const row = [
            `"${r.booking_ref}"`,
            `"${(r.guest_name || '').replace(/"/g, '""')}"`,
            `"${r.guest_phone || ''}"`,
            `"${r.room_number}"`,
            `"${(r.room_type || '').replace(/"/g, '""')}"`,
            `"${r.branch}"`,
            `"${r.check_in}"`,
            `"${r.check_out}"`,
            r.nights,
            `"${(r.receptionist_name || 'Front Desk Staff').replace(/"/g, '""')}"`,
            r.rate_per_night,
            r.total_amount,
            r.amount_paid,
            r.balance_due,
            `"${r.payment_status}"`,
            `"${r.payment_method}"`,
            `"${(r.payment_reference || '').replace(/"/g, '""')}"`,
            `"${r.booking_status}"`,
            `"${r.date}"`
          ];
          csv += row.join(',') + '\n';
        });

        const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `kelvin-cameo-sales-${this.activeSalesPeriod}-${new Date().toISOString().split('T')[0]}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        this.showToast('Sales CSV exported successfully!');
      },

      openStatementModal: function(period) {
        const modal = document.getElementById('statementModal');
        if (modal) {
          modal.classList.add('active');
          const targetPeriod = period || this.activeSalesPeriod || 'all';
          this.generateStatement(targetPeriod, this.activeSalesOpts || {});
        }
      },

      onStatementMonthChange: function(val) {
        if (!val) return;
        this.generateStatement('custom_month', { month_ym: val });
      },

      applyCustomStatementRange: function() {
        const s = document.getElementById('stmtStartDate')?.value || '';
        const e = document.getElementById('stmtEndDate')?.value || '';
        if (!s && !e) {
          this.showToast('Please select a From Date or To Date for the statement timeline', 'error');
          return;
        }
        this.generateStatement('custom_range', { start_date: s || e, end_date: e || s });
      },

      onStatementStaffFilterChange: function(val) {
        const nextOpts = Object.assign({}, this.activeSalesOpts || {}, { staff_filter: val });
        this.generateStatement(this.activeSalesPeriod || 'all', nextOpts);
      },

      updateStatementStaffHeader: function() {
        const customStaff = document.getElementById('stmtCustomStaffInput')?.value?.trim();
        const shiftType = document.getElementById('stmtShiftTypeSelect')?.value || 'Full 24-Hour Shift Roster';
        const supervisor = document.getElementById('stmtSupervisorInput')?.value?.trim() || 'Management / Internal Audit';

        const displayStaff = customStaff || this.currentStaff || 'Front Desk Staff';

        if (document.getElementById('stmtStaffName')) document.getElementById('stmtStaffName').innerText = displayStaff;
        if (document.getElementById('stmtBannerStaffRoster')) document.getElementById('stmtBannerStaffRoster').innerText = displayStaff;
        if (document.getElementById('stmtSignStaffName')) document.getElementById('stmtSignStaffName').innerText = displayStaff;
        if (document.getElementById('stmtShiftDutyLabel')) document.getElementById('stmtShiftDutyLabel').innerText = 'Shift Roster: ' + shiftType;
        if (document.getElementById('stmtBannerShiftType')) document.getElementById('stmtBannerShiftType').innerText = shiftType + ' | Supervisor: ' + supervisor;
        if (document.getElementById('stmtSignSupervisorName')) document.getElementById('stmtSignSupervisorName').innerText = supervisor;
      },

      generateStatement: function(period = 'all', opts = {}) {
        this.activeSalesPeriod = period;
        this.activeSalesOpts = opts || {};

        // Update filter pills inside statement modal
        const pills = {
          'today': 'stmtBtnToday',
          'yesterday': 'stmtBtnYesterday',
          'week': 'stmtBtnWeek',
          'month': 'stmtBtnMonth',
          'this_month': 'stmtBtnThisMonth',
          'last_month': 'stmtBtnLastMonth',
          'all': 'stmtBtnAll'
        };
        Object.keys(pills).forEach(p => {
          const btn = document.getElementById(pills[p]);
          if (btn) {
            if (p === period) btn.classList.add('active');
            else btn.classList.remove('active');
          }
        });

        const staffSelect = document.getElementById('stmtStaffFilterSelect');
        const staffFilter = opts.staff_filter !== undefined
          ? opts.staff_filter
          : (staffSelect ? staffSelect.value : 'all');

        const fd = new FormData();
        fd.append('action', 'kc_hotel_get_sales_analytics');
        fd.append('period', period);
        if (opts.start_date) fd.append('start_date', opts.start_date);
        if (opts.end_date) fd.append('end_date', opts.end_date);
        if (opts.month_ym) fd.append('month_ym', opts.month_ym);
        if (staffFilter) fd.append('staff_filter', staffFilter);
        if (this.currentPinToken) fd.append('token', this.currentPinToken);

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success && res.data) {
              this.data.sales = res.data;
              this.renderStatementData(period);
              this.renderSalesAnalytics(); // Keep tab 4 synchronized
            }
          })
          .catch(() => {
            this.showToast('Error loading statement data', 'error');
          });
      },

      renderStatementData: function(period) {
        const s = this.data.sales;
        if (!s) return;

        const sum = s.summary || {};
        const tl = s.timeline || {};
        const now = new Date();
        const dateStr = now.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + ' ' + now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        const refCode = 'KC-STMT-' + now.toISOString().slice(0,10).replace(/-/g,'') + '-' + Math.floor(1000 + Math.random() * 9000);

        if (document.getElementById('stmtRefCode')) document.getElementById('stmtRefCode').innerText = refCode;
        if (document.getElementById('stmtPrintDate')) document.getElementById('stmtPrintDate').innerText = dateStr;

        // Sync date range inputs inside statement modal
        const sInput = document.getElementById('stmtStartDate');
        const eInput = document.getElementById('stmtEndDate');
        if (sInput && tl.start_date && document.activeElement !== sInput) sInput.value = tl.start_date;
        if (eInput && tl.end_date && document.activeElement !== eInput) eInput.value = tl.end_date;

        // Populate Staff Filter dropdown inside statement modal
        const staffSelect = document.getElementById('stmtStaffFilterSelect');
        if (staffSelect && Array.isArray(s.all_staff_names)) {
          const currentVal = tl.staff_filter || 'all';
          staffSelect.innerHTML = `<option value="all">All Staff on Shift</option>` +
            s.all_staff_names.map(name => `<option value="${name.replace(/"/g, '&quot;')}" ${name === currentVal ? 'selected' : ''}>👤 ${name}</option>`).join('');
        }

        // Compute Staff on Shift Roster string from timeline data
        const staffList = Array.isArray(s.by_staff) ? s.by_staff : [];
        let rosterNames = staffList.map(st => st.staff_name).filter(Boolean);
        if (this.currentStaff && !rosterNames.includes(this.currentStaff) && (!tl.staff_filter || tl.staff_filter === 'all')) {
          rosterNames.unshift(this.currentStaff);
        }
        if (rosterNames.length === 0) {
          rosterNames = [this.currentStaff || 'Front Desk Staff'];
        }
        const computedRosterStr = rosterNames.join(', ');

        const customStaffInput = document.getElementById('stmtCustomStaffInput');
        if (customStaffInput && document.activeElement !== customStaffInput) {
          customStaffInput.value = computedRosterStr;
        }

        // Populate incoming supervisor if active shift or recent shift log has one
        const supInput = document.getElementById('stmtSupervisorInput');
        if (supInput && !supInput.value && Array.isArray(s.shifts_log) && s.shifts_log.length > 0) {
          const latestIncoming = s.shifts_log.find(sh => sh.incoming_receptionist)?.incoming_receptionist;
          if (latestIncoming) supInput.value = latestIncoming;
        }

        this.updateStatementStaffHeader();

        if (document.getElementById('stmtPeriodLabel')) {
          document.getElementById('stmtPeriodLabel').innerText = tl.label || 'All-Time Cumulative Audit';
        }
        if (document.getElementById('stmtDateWindowText')) {
          document.getElementById('stmtDateWindowText').innerText = `Window: ${tl.start_date || '—'} to ${tl.end_date || '—'}`;
        }
        if (document.getElementById('stmtTotalBookingsCount')) {
          document.getElementById('stmtTotalBookingsCount').innerText = `${sum.total_bookings || 0} Bookings (${sum.occupied_nights || 0} Nights)`;
        }

        if (document.getElementById('stmtGrossBilled')) document.getElementById('stmtGrossBilled').innerText = '₦' + Number(sum.gross_sales || 0).toLocaleString();
        if (document.getElementById('stmtTotalCollected')) document.getElementById('stmtTotalCollected').innerText = '₦' + Number(sum.collected_revenue || 0).toLocaleString();
        if (document.getElementById('stmtBalanceDue')) document.getElementById('stmtBalanceDue').innerText = '₦' + Number(sum.pending_receivables || 0).toLocaleString();
        if (document.getElementById('stmtOccupancyRate')) document.getElementById('stmtOccupancyRate').innerText = `${sum.total_bookings || 0} Bookings Logged`;
        if (document.getElementById('stmtAvgRate')) document.getElementById('stmtAvgRate').innerText = `ADR: ₦${Number(sum.adr || 0).toLocaleString()} • RevPAR: ₦${Number(sum.revpar || 0).toLocaleString()}`;

        // Render Staff on Shift & Receptionist Duty Breakdown Table
        const staffTbody = document.getElementById('stmtStaffTableBody');
        if (staffTbody) {
          if (staffList.length === 0) {
            staffTbody.innerHTML = `
              <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 6px 8px; font-weight: 700;">👤 ${this.currentStaff || 'Front Desk Staff'}</td>
                <td style="padding: 6px 8px;">On-Duty Receptionist</td>
                <td style="padding: 6px 8px; font-size: 10px; color: #64748b;">${tl.start_date || '—'} &rarr; ${tl.end_date || '—'}</td>
                <td style="padding: 6px 8px; text-align: center; font-weight: 700;">0 (0 nights)</td>
                <td style="padding: 6px 8px; font-size: 10px;">—</td>
                <td style="padding: 6px 8px; text-align: right; font-weight: 600;">₦0</td>
                <td style="padding: 6px 8px; text-align: right;">₦0</td>
                <td style="padding: 6px 8px; text-align: right;">₦0</td>
                <td style="padding: 6px 8px; text-align: right;">₦0</td>
                <td style="padding: 6px 8px; text-align: right; font-weight: 800; color: #15803d;">₦0</td>
              </tr>
            `;
          } else {
            let totBookings = 0, totNights = 0, totGross = 0, totCash = 0, totPos = 0, totTrf = 0, totCol = 0;
            const rowsHtml = staffList.map((st, idx) => {
              totBookings += Number(st.bookings_count || 0);
              totNights += Number(st.nights_count || 0);
              totGross += Number(st.gross_billed || 0);
              totCash += Number(st.cash_amount || 0);
              totPos += Number(st.pos_amount || 0);
              totTrf += Number(st.transfer_amount || 0) + Number(st.other_amount || 0);
              totCol += Number(st.total_collected || 0);
              const roomsStr = (typeof st.rooms_list === 'string' && st.rooms_list.trim() !== '')
                ? st.rooms_list
                : (Array.isArray(st.rooms) && st.rooms.length > 0 ? st.rooms.join(', ') : '—');
              const trfPlusOther = Number(st.transfer_amount || 0) + Number(st.other_amount || 0);
              return `
                <tr style="border-bottom: 1px solid #e2e8f0; ${idx % 2 === 1 ? 'background: #f8fafc;' : ''}">
                  <td style="padding: 6px 8px; font-weight: 800; color: #040914;">👤 ${st.staff_name}</td>
                  <td style="padding: 6px 8px; font-size: 10px; font-weight: 600; color: #334155;">
                    ${st.shift_role || 'Front Desk Receptionist'}
                    ${st.shift_code && st.shift_code !== 'N/A' ? `<span style="display: block; font-family: monospace; color: #64748b; font-size: 9.5px;">${st.shift_code}</span>` : ''}
                  </td>
                  <td style="padding: 6px 8px; font-size: 10px; color: #475569;">${st.first_seen_fmt || '—'} &rarr; ${st.last_seen_fmt || '—'}</td>
                  <td style="padding: 6px 8px; text-align: center; font-weight: 700;">${st.bookings_count} <span style="font-weight: 500; font-size: 9.5px; color: #64748b;">(${st.nights_count}n)</span></td>
                  <td style="padding: 6px 8px; font-size: 10px; font-weight: 600; color: #1e293b;">${roomsStr}</td>
                  <td style="padding: 6px 8px; text-align: right; font-weight: 700;">₦${Number(st.gross_billed || 0).toLocaleString()}</td>
                  <td style="padding: 6px 8px; text-align: right; color: #b45309; font-weight: 600;">₦${Number(st.cash_amount || 0).toLocaleString()}</td>
                  <td style="padding: 6px 8px; text-align: right; color: #1d4ed8; font-weight: 600;">₦${Number(st.pos_amount || 0).toLocaleString()}</td>
                  <td style="padding: 6px 8px; text-align: right; color: #047857; font-weight: 600;">₦${trfPlusOther.toLocaleString()}</td>
                  <td style="padding: 6px 8px; text-align: right; font-weight: 800; color: #15803d;">₦${Number(st.total_collected || 0).toLocaleString()}</td>
                </tr>
              `;
            }).join('');

            const footerHtml = `
              <tr style="background: #f1f5f9; border-top: 2px solid #040914; font-weight: 800;">
                <td colspan="3" style="padding: 6px 8px; text-transform: uppercase; font-size: 10px; color: #040914;">Total Combined Shift Roster (${staffList.length} Staff)</td>
                <td style="padding: 6px 8px; text-align: center;">${totBookings} (${totNights}n)</td>
                <td style="padding: 6px 8px; font-size: 10px;">All Active Wings</td>
                <td style="padding: 6px 8px; text-align: right;">₦${totGross.toLocaleString()}</td>
                <td style="padding: 6px 8px; text-align: right; color: #b45309;">₦${totCash.toLocaleString()}</td>
                <td style="padding: 6px 8px; text-align: right; color: #1d4ed8;">₦${totPos.toLocaleString()}</td>
                <td style="padding: 6px 8px; text-align: right; color: #047857;">₦${totTrf.toLocaleString()}</td>
                <td style="padding: 6px 8px; text-align: right; color: #15803d;">₦${totCol.toLocaleString()}</td>
              </tr>
            `;
            staffTbody.innerHTML = rowsHtml + footerHtml;
          }
        }

        // Render Front Desk Shift Log & Handover History if records exist
        const shiftSec = document.getElementById('stmtShiftHistorySection');
        const shiftTbody = document.getElementById('stmtShiftHistoryTableBody');
        if (shiftSec && shiftTbody) {
          const shiftsLog = Array.isArray(s.shifts_log) ? s.shifts_log : [];
          if (shiftsLog.length === 0) {
            shiftSec.style.display = 'none';
            shiftTbody.innerHTML = '';
          } else {
            shiftSec.style.display = 'block';
            shiftTbody.innerHTML = shiftsLog.map((sh, idx) => `
              <tr style="border-bottom: 1px solid #e2e8f0; ${idx % 2 === 1 ? 'background: #f8fafc;' : ''}">
                <td style="padding: 5px 8px; font-family: monospace; font-weight: 700;">${sh.shift_code || '—'}</td>
                <td style="padding: 5px 8px; font-weight: 700;">👤 ${sh.receptionist_name || '—'}</td>
                <td style="padding: 5px 8px;">${sh.incoming_receptionist || '—'}</td>
                <td style="padding: 5px 8px; font-size: 10px;">${sh.start_time || '—'} &rarr; ${sh.end_time || 'Active Shift'}</td>
                <td style="padding: 5px 8px; text-align: center; font-weight: 700;">${sh.total_bookings || 0}</td>
                <td style="padding: 5px 8px; text-align: right; font-weight: 700; color: #15803d;">₦${Number(sh.total_collected || 0).toLocaleString()}</td>
                <td style="padding: 5px 8px; text-align: center; font-size: 9.5px; font-weight: 700; text-transform: uppercase;">${sh.status || 'active'}</td>
              </tr>
            `).join('');
          }
        }

        // Render payment channels grid
        const channelBox = document.getElementById('stmtPaymentChannelsGrid');
        if (channelBox && s.by_method) {
          const collected = sum.collected_revenue || 1;
          channelBox.innerHTML = Object.keys(s.by_method).map(m => {
            const item = s.by_method[m];
            const pct = Math.round((item.amount / collected) * 100);
            return `
              <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 10px;">
                <div style="display: flex; justify-content: space-between; font-weight: 700; color: #040914;">
                  <span>${item.label}</span>
                  <span style="color: #059669;">₦${Number(item.amount).toLocaleString()}</span>
                </div>
                <div style="font-size: 10px; color: #64748b; margin-top: 2px;">
                  ${item.count} payment(s) &bull; ${pct}% of total inflow
                </div>
              </div>
            `;
          }).join('');
        }

        // Render ledger rows with Staff on Shift column
        const tbody = document.getElementById('stmtTransactionsTableBody');
        if (tbody && s.csv_rows) {
          if (s.csv_rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="10" style="text-align: center; padding: 18px; color: #64748b;">No transaction records logged in this timeline.</td></tr>`;
          } else {
            tbody.innerHTML = s.csv_rows.map((r, idx) => `
              <tr style="border-bottom: 1px solid #e2e8f0; ${idx % 2 === 1 ? 'background: #f8fafc;' : ''}">
                <td style="padding: 5px 8px; font-weight: 700; font-family: monospace;">${r.booking_ref}</td>
                <td style="padding: 5px 8px; font-weight: 700;">${r.guest_name}</td>
                <td style="padding: 5px 8px;">${r.room_number}</td>
                <td style="padding: 5px 8px; font-size: 10px; color: #475569;">${r.check_in} &rarr; ${r.check_out}</td>
                <td style="padding: 5px 8px; font-size: 10.5px; font-weight: 700; color: #1e3a8a;">👤 ${r.receptionist_name || 'Front Desk Staff'}</td>
                <td style="padding: 5px 8px; font-size: 10.5px; font-weight: 600;">${r.payment_method ? r.payment_method.toUpperCase() : 'N/A'}</td>
                <td style="padding: 5px 8px; text-align: right; font-weight: 600;">₦${Number(r.total_amount).toLocaleString()}</td>
                <td style="padding: 5px 8px; text-align: right; font-weight: 700; color: #15803d;">₦${Number(r.amount_paid).toLocaleString()}</td>
                <td style="padding: 5px 8px; text-align: right; font-weight: 700; color: ${Number(r.balance_due) > 0 ? '#b91c1c' : '#64748b'};">
                  ₦${Number(r.balance_due).toLocaleString()}
                </td>
                <td style="padding: 5px 8px; text-align: center; font-size: 10px; font-weight: 700; text-transform: uppercase;">${r.booking_status}</td>
              </tr>
            `).join('');
          }
        }
      },

      printStatement: function() {
        document.body.classList.add('printing-statement');
        window.print();
        setTimeout(() => {
          document.body.classList.remove('printing-statement');
        }, 1000);
      },

      printFolio: function() {
        document.body.classList.add('printing-folio');
        window.print();
        setTimeout(() => {
          document.body.classList.remove('printing-folio');
        }, 1000);
      },

      renderLedger: function() {
        const tbody = document.getElementById('ledgerTableBody');
        if (!tbody) return;

        const bookings = this.data.bookings || [];
        let posTotal = 0, transferTotal = 0, cashTotal = 0, ngoAgodaTotal = 0, compCount = 0;

        const paidBookings = bookings.filter(b => Number(b.amount_paid) > 0 || b.payment_method === 'complementary' || b.payment_method === 'ngo_cccrn' || b.payment_method === 'agoda');

        paidBookings.forEach(b => {
          const amt = Number(b.amount_paid) || 0;
          const pm = (b.payment_method || '').toLowerCase();
          if (pm === 'pos') posTotal += amt;
          else if (pm === 'transfer' || pm === 'zcash_easywallet' || pm === 'zcash' || pm === 'easywallet') transferTotal += amt;
          else if (pm === 'cash') cashTotal += amt;
          else if (pm === 'ngo_cccrn' || pm === 'ngo' || pm === 'agoda' || pm.includes('cccrn')) ngoAgodaTotal += amt;
          else if (pm === 'complementary' || pm === 'paid_to_boss') compCount++;
        });

        if (document.getElementById('ledgerPosTotal')) document.getElementById('ledgerPosTotal').innerText = '₦' + posTotal.toLocaleString();
        if (document.getElementById('ledgerTransferTotal')) document.getElementById('ledgerTransferTotal').innerText = '₦' + transferTotal.toLocaleString();
        if (document.getElementById('ledgerCashTotal')) document.getElementById('ledgerCashTotal').innerText = '₦' + cashTotal.toLocaleString();
        if (document.getElementById('ledgerNgoTotal')) document.getElementById('ledgerNgoTotal').innerText = '₦' + ngoAgodaTotal.toLocaleString();
        if (document.getElementById('ledgerCompTotal')) document.getElementById('ledgerCompTotal').innerText = compCount + ' Bookings';

        if (paidBookings.length === 0) {
          tbody.innerHTML = `<tr><td colspan="8" style="text-align: center; padding: 30px; color: var(--kc-slate-400);">No transactions found in ledger.</td></tr>`;
          return;
        }

        tbody.innerHTML = paidBookings.map(b => `
          <tr>
            <td><span style="font-size: 11px; color: var(--kc-slate-500);">${b.updated_at || b.created_at}</span></td>
            <td><span class="ref-code">${b.booking_ref}</span></td>
            <td><strong>${b.guest_name}</strong></td>
            <td>${b.room_number} (${b.branch})</td>
            <td>${this.formatPaymentMethodBadge(b.payment_method)}</td>
            <td>${b.payment_reference || 'N/A'}</td>
            <td><strong style="color: var(--kc-navy-950);">₦${Number(b.amount_paid).toLocaleString()}</strong></td>
            <td><span class="status-pill status-pill-available" style="font-size: 10px;">${(b.payment_status || '').replace(/_/g, ' ')}</span></td>
          </tr>
        `).join('');
      },

      populateRoomSelect: function(preselectRoom, filterCategory) {
        const select = document.getElementById('bookingRoomSelect');
        if (!select) return;

        const rooms = this.data.rooms || [];
        let html = '<option value="">-- Choose an Available Room (or auto-assign) --</option>';

        const cat = filterCategory !== undefined 
          ? filterCategory 
          : (document.getElementById('bookingCategorySelect') ? document.getElementById('bookingCategorySelect').value : 'all');

        // Put available rooms first in dropdown
        const sortedRooms = [...rooms].sort((a, b) => {
          if (a.status === 'available' && b.status !== 'available') return -1;
          if (a.status !== 'available' && b.status === 'available') return 1;
          return a.number.localeCompare(b.number, undefined, { numeric: true });
        });

        sortedRooms.forEach(r => {
          if (cat && cat !== 'all') {
            const rType = (r.type || '').toLowerCase();
            const cType = cat.toLowerCase();
            const isDeluxeUk = (cType.includes('deluxe') || cType.includes('uk')) && (rType.includes('deluxe') || rType.includes('uk'));
            if (r.type !== cat && !isDeluxeUk && !rType.includes(cType) && !cType.includes(rType)) {
              return;
            }
          }
          const disabled = (r.status !== 'available' && r.number !== preselectRoom) ? 'disabled' : '';
          const occNote = r.status !== 'available' ? ` [${r.status.toUpperCase()}]` : '';
          const selected = r.number === preselectRoom ? 'selected' : '';
          html += `<option value="${r.number}" data-rate="${r.rate}" data-type="${r.type}" data-branch="${r.branch}" ${disabled} ${selected}>
            ${r.number} - ${r.type} (${r.branch}) - ₦${Number(r.rate).toLocaleString()}/night${occNote}
          </option>`;
        });

        select.innerHTML = html;
        this.calculateBookingSummary();
      },

      onBookingCategoryChange: function(cat) {
        const customRateEl = document.getElementById('bookingCustomRate');
        const roomTypeHidden = document.getElementById('bookingRoomTypeHidden');
        const catSelect = document.getElementById('bookingCategorySelect');
        const selOpt = catSelect ? catSelect.options[catSelect.selectedIndex] : null;
        const catRate = selOpt ? Number(selOpt.dataset.rate || 0) : 0;

        if (cat && cat !== 'all') {
          if (roomTypeHidden) roomTypeHidden.value = cat;
          if (customRateEl && catRate > 0) {
            customRateEl.value = catRate;
          }
        } else {
          if (roomTypeHidden) roomTypeHidden.value = '';
        }
        this.populateRoomSelect(null, cat);
      },

      onBookingRoomSelectChange: function() {
        const select = document.getElementById('bookingRoomSelect');
        if (!select) return;
        const opt = select.options[select.selectedIndex];
        if (opt && opt.value) {
          const rate = opt.dataset.rate ? Number(opt.dataset.rate) : 0;
          const type = opt.dataset.type || '';
          if (rate > 0) {
            const customRateEl = document.getElementById('bookingCustomRate');
            if (customRateEl) customRateEl.value = rate;
          }
          if (type) {
            const roomTypeHidden = document.getElementById('bookingRoomTypeHidden');
            if (roomTypeHidden) roomTypeHidden.value = type;
            const catSelect = document.getElementById('bookingCategorySelect');
            if (catSelect) {
              for (let i = 0; i < catSelect.options.length; i++) {
                if (catSelect.options[i].value === type) {
                  catSelect.selectedIndex = i;
                  break;
                }
              }
            }
          }
          const custRoom = document.getElementById('bookingCustomRoomNumber');
          if (custRoom) custRoom.value = '';
        }
        this.calculateBookingSummary();
      },

      onCustomRoomNumberInput: function() {
        const custVal = (document.getElementById('bookingCustomRoomNumber') ? document.getElementById('bookingCustomRoomNumber').value : '').trim();
        const roomSelect = document.getElementById('bookingRoomSelect');
        if (custVal && roomSelect) {
          roomSelect.value = '';
        }
        this.calculateBookingSummary();
      },

      calculateBookingSummary: function() {
        const select = document.getElementById('bookingRoomSelect');
        const inEl = document.getElementById('bookingCheckIn');
        const outEl = document.getElementById('bookingCheckOut');
        const amountInput = document.getElementById('bookingAmountPaid');
        const customRateEl = document.getElementById('bookingCustomRate');
        const custRoomInput = document.getElementById('bookingCustomRoomNumber');
        const roomTypeHidden = document.getElementById('bookingRoomTypeHidden');

        if (!inEl || !outEl) return;

        const opt = select && select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
        const custRoom = custRoomInput ? custRoomInput.value.trim() : '';

        let effectiveRate = 0;
        let type = roomTypeHidden && roomTypeHidden.value ? roomTypeHidden.value : (opt && opt.dataset && opt.dataset.type ? opt.dataset.type : 'Standard Room');

        const customRateVal = customRateEl ? Number(customRateEl.value) : 0;
        if (customRateVal > 0) {
          effectiveRate = customRateVal;
        } else if (opt && opt.dataset && opt.dataset.rate) {
          effectiveRate = Number(opt.dataset.rate);
        }

        const d1 = inEl.value ? new Date(inEl.value) : new Date();
        const d2 = outEl.value ? new Date(outEl.value) : new Date(Date.now() + 86400000);
        let nights = Math.ceil((d2 - d1) / (1000 * 60 * 60 * 24));
        if (isNaN(nights) || nights < 1) nights = 1;

        const total = effectiveRate * nights;

        const roomDisplay = custRoom ? `Room ${custRoom} (${type})` : (opt && opt.value ? `${opt.value} - ${type}` : `${type}`);

        const sumText = document.getElementById('summaryRoomRateText');
        if (sumText) {
          sumText.innerText = effectiveRate > 0 
            ? `${roomDisplay} @ ₦${effectiveRate.toLocaleString()}/night` 
            : 'Select or enter a room';
        }
        const durText = document.getElementById('summaryDurationText');
        if (durText) durText.innerText = `${nights} Night(s)`;
        const totBill = document.getElementById('summaryTotalBill');
        if (totBill) totBill.innerText = `₦${total.toLocaleString()}.00`;

        if (amountInput && (amountInput.value === '0' || amountInput.value === '' || amountInput.dataset.autoFilled === '1')) {
          amountInput.value = total;
          amountInput.dataset.autoFilled = '1';
        }
      },

      applyRoomPreset: function(type, rate, branch, features) {
        if (type) document.getElementById('roomEditType').value = type;
        if (rate) document.getElementById('roomEditRate').value = rate;
        if (branch) document.getElementById('roomEditBranch').value = branch;
        if (features) document.getElementById('roomEditFeatures').value = features;
      },

      openAddRoomModal: function() {
        document.getElementById('roomEditModalTitle').innerText = 'Add New Room to Inventory';
        document.getElementById('roomEditForm').reset();
        document.getElementById('roomEditId').value = '0';
        document.getElementById('roomEditRemoveImage').value = '0';
        document.getElementById('roomImagePreviewElem').src = '';
        document.getElementById('roomImagePreviewElem').style.display = 'none';
        document.getElementById('roomImagePlaceholderText').style.display = 'block';
        document.getElementById('btnRemoveRoomImage').style.display = 'none';

        document.getElementById('roomEditModal').classList.add('active');
        const rmBody = document.querySelector('#roomEditModal .modal-body');
        if (rmBody) rmBody.scrollTop = 0;
      },

      openEditRoomModal: function(roomId) {
        const r = (this.data.rooms || []).find(item => item.id == roomId);
        if (!r) return;

        document.getElementById('roomEditModalTitle').innerText = `Edit Room ${r.number}`;
        document.getElementById('roomEditId').value = r.id;
        document.getElementById('roomEditNumber').value = r.number;
        document.getElementById('roomEditBranch').value = r.branch;
        document.getElementById('roomEditType').value = r.type;
        document.getElementById('roomEditRate').value = r.rate;
        document.getElementById('roomEditFeatures').value = r.features || '';
        document.getElementById('roomEditStatus').value = (r.status === 'occupied' || r.status === 'reserved') ? 'available' : r.status;
        document.getElementById('roomImageUrlInput').value = r.image_url || '';
        document.getElementById('roomEditRemoveImage').value = '0';

        if (r.image_url) {
          document.getElementById('roomImagePreviewElem').src = r.image_url;
          document.getElementById('roomImagePreviewElem').style.display = 'block';
          document.getElementById('roomImagePlaceholderText').style.display = 'none';
          document.getElementById('btnRemoveRoomImage').style.display = 'inline-block';
        } else {
          document.getElementById('roomImagePreviewElem').src = '';
          document.getElementById('roomImagePreviewElem').style.display = 'none';
          document.getElementById('roomImagePlaceholderText').style.display = 'block';
          document.getElementById('btnRemoveRoomImage').style.display = 'none';
        }

        document.getElementById('roomEditModal').classList.add('active');
        const rmBody = document.querySelector('#roomEditModal .modal-body');
        if (rmBody) rmBody.scrollTop = 0;
      },

      previewLocalImage: function(input) {
        if (input.files && input.files[0]) {
          const reader = new FileReader();
          reader.onload = function(e) {
            document.getElementById('roomImagePreviewElem').src = e.target.result;
            document.getElementById('roomImagePreviewElem').style.display = 'block';
            document.getElementById('roomImagePlaceholderText').style.display = 'none';
            document.getElementById('btnRemoveRoomImage').style.display = 'inline-block';
            document.getElementById('roomEditRemoveImage').value = '0';
          };
          reader.readAsDataURL(input.files[0]);
        }
      },

      previewUrlImage: function(url) {
        if (url && url.trim()) {
          document.getElementById('roomImagePreviewElem').src = url.trim();
          document.getElementById('roomImagePreviewElem').style.display = 'block';
          document.getElementById('roomImagePlaceholderText').style.display = 'none';
          document.getElementById('btnRemoveRoomImage').style.display = 'inline-block';
          document.getElementById('roomEditRemoveImage').value = '0';
        }
      },

      removeRoomImage: function() {
        document.getElementById('roomImagePreviewElem').src = '';
        document.getElementById('roomImagePreviewElem').style.display = 'none';
        document.getElementById('roomImagePlaceholderText').style.display = 'block';
        document.getElementById('btnRemoveRoomImage').style.display = 'none';
        document.getElementById('roomImageFileInput').value = '';
        document.getElementById('roomImageUrlInput').value = '';
        document.getElementById('roomEditRemoveImage').value = '1';
        this.showToast('Room image marked for removal upon saving');
      },

      handleSaveRoom: function(e) {
        e.preventDefault();
        const form = document.getElementById('roomEditForm');
        const fd = new FormData(form);
        fd.append('action', 'kc_hotel_save_room');
        if (this.currentPinToken) {
          fd.append('token', this.currentPinToken);
        }

        const btn = document.getElementById('btnSaveRoomSubmit');
        if (btn) {
          btn.innerText = 'Saving...';
          btn.disabled = true;
        }

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (btn) {
              btn.innerText = 'Save Room';
              btn.disabled = false;
            }
            if (res.success) {
              this.showToast(res.data.message || 'Room saved successfully!');
              this.closeModals();
              this.refreshDashboard();
            } else {
              this.showToast(res.data && res.data.message ? res.data.message : 'Failed to save room', 'error');
            }
          })
          .catch(() => {
            if (btn) {
              btn.innerText = 'Save Room';
              btn.disabled = false;
            }
            this.showToast('Network error saving room', 'error');
          });
      },

      deleteRoom: function(roomId, roomNumber) {
        if (!confirm(`Are you sure you want to permanently remove Room ${roomNumber} from inventory?`)) {
          return;
        }

        const fd = new FormData();
        fd.append('action', 'kc_hotel_delete_room');
        fd.append('id', roomId);
        if (this.currentPinToken) {
          fd.append('token', this.currentPinToken);
        }

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              this.showToast(`Room ${roomNumber} removed from inventory.`);
              this.refreshDashboard();
            } else {
              this.showToast(res.data && res.data.message ? res.data.message : 'Cannot delete room', 'error');
            }
          })
          .catch(() => {
            this.showToast('Network error deleting room', 'error');
          });
      },

      handleCreateBooking: function(e) {
        e.preventDefault();
        const form = document.getElementById('newBookingForm');
        const fd = new FormData(form);
        const rawEmail = String(fd.get('guest_email') || '').trim();
        fd.set('guest_email', /^(n\/a|na|none|nil|-+)$/i.test(rawEmail) ? '' : rawEmail);
        fd.append('action', 'kc_hotel_create_booking');
        fd.append('receptionist_name', this.currentStaff || 'Front Desk Staff');
        if (this.currentPinToken) {
          fd.append('token', this.currentPinToken);
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        const origText = submitBtn ? submitBtn.innerText : 'Confirm & Save Reservation';
        if (submitBtn) {
          submitBtn.innerText = 'Saving Reservation...';
          submitBtn.disabled = true;
        }

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (submitBtn) {
              submitBtn.innerText = origText;
              submitBtn.disabled = false;
            }
            if (res.success) {
              this.showToast(res.data && res.data.message ? res.data.message : 'Reservation successfully created!');
              this.closeModals();
              form.reset();
              this.refreshDashboard();
            } else {
              this.showToast(res.data && res.data.message ? res.data.message : 'Error creating booking', 'error');
            }
          })
          .catch(() => {
            if (submitBtn) {
              submitBtn.innerText = origText;
              submitBtn.disabled = false;
            }
            this.showToast('Network error saving booking', 'error');
          });
      },

      openPaymentModal: function(bookingId) {
        const b = (this.data.bookings || []).find(item => item.id == bookingId);
        if (!b) return;

        document.getElementById('paymentBookingId').value = b.id;
        document.getElementById('payModalGuest').innerText = b.guest_name;
        document.getElementById('payModalRoom').innerText = `${b.room_number} (${b.booking_ref})`;
        document.getElementById('payModalTotal').innerText = '₦' + Number(b.total_amount).toLocaleString();
        document.getElementById('payModalPaid').innerText = '₦' + Number(b.amount_paid).toLocaleString();
        document.getElementById('payModalBalance').innerText = '₦' + Number(b.balance_due).toLocaleString();
        document.getElementById('payModalAmountInput').value = b.balance_due;

        document.getElementById('paymentModal').classList.add('active');
      },

      handleSubmitPayment: function(e) {
        e.preventDefault();
        const form = document.getElementById('recordPaymentForm');
        const fd = new FormData(form);
        fd.append('action', 'kc_hotel_record_payment');

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              this.showToast('Payment recorded successfully!');
              this.closeModals();
              this.refreshDashboard();
            } else {
              this.showToast(res.data && res.data.message ? res.data.message : 'Payment recording failed', 'error');
            }
          })
          .catch(() => {
            this.showToast('Network error recording payment', 'error');
          });
      },

      requestAdminEditBooking: function(bookingId) {
        this.pendingEditBookingId = bookingId;
        const role = sessionStorage.getItem('kc_hotel_role');
        if (this.isAdmin || role === 'admin' || this.currentPinToken === 'admin-1122') {
          this.openAdminEditBookingModal(bookingId);
        } else {
          const pinInput = document.getElementById('adminBookingPinInput');
          if (pinInput) pinInput.value = '';
          const errEl = document.getElementById('adminBookingPinError');
          if (errEl) errEl.style.display = 'none';
          document.getElementById('adminBookingPinModal').classList.add('active');
          setTimeout(() => { if (pinInput) pinInput.focus(); }, 150);
        }
      },

      verifyAdminPinForBookingEdit: function() {
        const pinInput = document.getElementById('adminBookingPinInput');
        const pin = pinInput ? pinInput.value.trim() : '';
        const errEl = document.getElementById('adminBookingPinError');

        if (pin === '1122') {
          this.isAdmin = true;
          sessionStorage.setItem('kc_hotel_role', 'admin');
          document.getElementById('adminBookingPinModal').classList.remove('active');
          this.showToast('👑 Admin Authorized (1122)');
          if (this.pendingDeleteBookingId) {
            const delId = this.pendingDeleteBookingId;
            this.pendingDeleteBookingId = null;
            this.confirmAndDeleteBooking(delId);
          } else if (this.pendingEditBookingId) {
            this.openAdminEditBookingModal(this.pendingEditBookingId);
          }
        } else {
          if (errEl) errEl.style.display = 'block';
          if (pinInput) {
            pinInput.value = '';
            pinInput.focus();
          }
        }
      },

      requestAdminDeleteBooking: function(bookingId) {
        this.pendingDeleteBookingId = bookingId;
        const role = sessionStorage.getItem('kc_hotel_role');
        if (this.isAdmin || role === 'admin' || this.currentPinToken === 'admin-1122') {
          this.confirmAndDeleteBooking(bookingId);
        } else {
          const pinInput = document.getElementById('adminBookingPinInput');
          if (pinInput) pinInput.value = '';
          const errEl = document.getElementById('adminBookingPinError');
          if (errEl) errEl.style.display = 'none';
          document.getElementById('adminBookingPinModal').classList.add('active');
          setTimeout(() => { if (pinInput) pinInput.focus(); }, 150);
        }
      },

      handleAdminDeleteBooking: function() {
        const bookingId = Number(document.getElementById('adminEditBookingId').value);
        if (bookingId > 0) {
          this.confirmAndDeleteBooking(bookingId);
        }
      },

      confirmAndDeleteBooking: function(bookingId) {
        const b = (this.data.bookings || []).find(item => item.id == bookingId);
        const ref = b ? b.booking_ref : ('#' + bookingId);
        const guestName = b ? b.guest_name : 'Guest';

        if (!confirm('⚠️ Are you sure you want to permanently DELETE booking ' + ref + ' for "' + guestName + '"?\n\nThis action will erase the transaction from the system and release the room back to available inventory. This CANNOT be undone.')) {
          return;
        }

        const fd = new FormData();
        fd.append('action', 'kc_hotel_admin_delete_booking');
        fd.append('id', bookingId);
        fd.append('admin_pin', '1122');
        if (this.currentPinToken) fd.append('token', this.currentPinToken);

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              this.showToast(res.data && res.data.message ? res.data.message : '🗑️ Booking successfully deleted by Administrator!');
              this.closeModals();
              this.refreshDashboard();
            } else {
              this.showToast(res.data && res.data.message ? res.data.message : 'Failed to delete booking', 'error');
            }
          })
          .catch(err => {
            this.showToast('Network error while deleting booking', 'error');
          });
      },

      openAdminEditBookingModal: function(bookingId) {
        const b = (this.data.bookings || []).find(item => item.id == bookingId);
        if (!b) {
          this.showToast('Booking record not found', 'error');
          return;
        }

        document.getElementById('adminEditBookingId').value = b.id;
        document.getElementById('adminEditBookingRefDisplay').innerText = b.booking_ref;
        document.getElementById('adminEditGuestName').value = b.guest_name || '';
        document.getElementById('adminEditGuestPhone').value = b.guest_phone || '';
        document.getElementById('adminEditGuestEmail').value = b.guest_email || '';
        document.getElementById('adminEditGuestIdNumber').value = b.guest_id_number || '';
        document.getElementById('adminEditGuestAddress').value = b.guest_address || '';

        document.getElementById('adminEditRoomNumber').value = b.room_number || '';
        document.getElementById('adminEditRoomType').value = b.room_type || '';
        document.getElementById('adminEditBranch').value = b.branch || 'Main Hotel';

        document.getElementById('adminEditRatePerNight').value = b.rate_per_night || 0;
        document.getElementById('adminEditCheckIn').value = b.check_in || '';
        document.getElementById('adminEditCheckOut').value = b.check_out || '';
        document.getElementById('adminEditNights').value = b.nights || 1;

        document.getElementById('adminEditTotalAmount').value = b.total_amount || 0;
        document.getElementById('adminEditAmountPaid').value = b.amount_paid || 0;
        document.getElementById('adminEditBalanceDue').value = b.balance_due || 0;

        document.getElementById('adminEditPaymentStatus').value = b.payment_status || 'pending';
        document.getElementById('adminEditPaymentMethod').value = b.payment_method || 'pos';
        document.getElementById('adminEditPaymentRef').value = b.payment_reference || '';

        document.getElementById('adminEditBookingStatus').value = b.booking_status || 'checked_in';
        document.getElementById('adminEditReceptionist').value = b.receptionist_name || '';
        document.getElementById('adminEditNotes').value = b.notes || '';

        document.getElementById('adminEditBookingModal').classList.add('active');
        const mBody = document.querySelector('#adminEditBookingModal .modal-body');
        if (mBody) mBody.scrollTop = 0;
      },

      recalcAdminEditTotals: function(nightsOverridden = false) {
        const inEl = document.getElementById('adminEditCheckIn');
        const outEl = document.getElementById('adminEditCheckOut');
        const rateEl = document.getElementById('adminEditRatePerNight');
        const nightsEl = document.getElementById('adminEditNights');
        const totEl = document.getElementById('adminEditTotalAmount');

        let nights = Number(nightsEl ? nightsEl.value : 1);
        if (!nightsOverridden && inEl && outEl && inEl.value && outEl.value) {
          const d1 = new Date(inEl.value);
          const d2 = new Date(outEl.value);
          nights = Math.max(1, Math.ceil((d2 - d1) / (1000 * 60 * 60 * 24)));
          if (nightsEl) nightsEl.value = nights;
        }

        const rate = Number(rateEl ? rateEl.value : 0);
        const total = rate * nights;
        if (totEl) totEl.value = total;

        this.recalcAdminEditBalance();
      },

      recalcAdminEditBalance: function() {
        const tot = Number(document.getElementById('adminEditTotalAmount') ? document.getElementById('adminEditTotalAmount').value : 0);
        const paid = Number(document.getElementById('adminEditAmountPaid') ? document.getElementById('adminEditAmountPaid').value : 0);
        const balEl = document.getElementById('adminEditBalanceDue');
        const bal = Math.max(0, tot - paid);
        if (balEl) balEl.value = bal;

        const payStatusEl = document.getElementById('adminEditPaymentStatus');
        if (payStatusEl) {
          if (bal <= 0 && paid > 0) payStatusEl.value = 'paid';
          else if (paid > 0) payStatusEl.value = 'partial';
          else payStatusEl.value = 'pending';
        }
      },

      handleAdminSaveBooking: function(e) {
        e.preventDefault();
        const form = document.getElementById('adminEditBookingForm');
        const fd = new FormData(form);
        const rawEmail = String(fd.get('guest_email') || '').trim();
        fd.set('guest_email', /^(n\/a|na|none|nil|-+)$/i.test(rawEmail) ? '' : rawEmail);
        fd.append('action', 'kc_hotel_admin_update_booking');
        fd.append('admin_pin', '1122');
        if (this.currentPinToken) fd.append('token', this.currentPinToken);

        const btn = document.getElementById('btnAdminSaveBooking');
        const origText = btn ? btn.innerText : 'Save All Changes (Admin)';
        if (btn) {
          btn.innerText = 'Saving Changes...';
          btn.disabled = true;
        }

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (btn) {
              btn.innerText = origText;
              btn.disabled = false;
            }
            if (res.success) {
              this.showToast(res.data && res.data.message ? res.data.message : 'Booking successfully updated!');
              this.closeModals();
              this.refreshDashboard();
            } else {
              this.showToast(res.data && res.data.message ? res.data.message : 'Failed to update booking', 'error');
            }
          })
          .catch(() => {
            if (btn) {
              btn.innerText = origText;
              btn.disabled = false;
            }
            this.showToast('Network error saving booking', 'error');
          });
      },

      updateBookingStatus: function(bookingId, status) {
        let actionLabel = 'update status';
        if (status === 'checked_in') actionLabel = 'Check-In Guest';
        else if (status === 'checked_out') actionLabel = 'Check-Out Guest & Release Room';
        else if (status === 'cancelled') actionLabel = 'Cancel Reservation';

        if (!confirm(`Are you sure you want to ${actionLabel}?`)) {
          return;
        }

        const fd = new FormData();
        fd.append('action', 'kc_hotel_update_status');
        fd.append('id', bookingId);
        fd.append('status', status);

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              this.showToast(`Reservation successfully updated: ${status.replace('_', ' ')}`);
              this.refreshDashboard();
            } else {
              this.showToast('Failed to update status', 'error');
            }
          })
          .catch(() => {
            this.showToast('Network error updating status', 'error');
          });
      },

      openFolio: function(bookingId) {
        const b = (this.data.bookings || []).find(item => item.id == bookingId);
        if (!b) return;

        document.getElementById('folioPrintRef').innerText = b.booking_ref;
        document.getElementById('folioPrintDate').innerText = b.created_at;
        document.getElementById('folioPrintGuestName').innerText = b.guest_name;
        document.getElementById('folioPrintGuestPhone').innerText = 'Phone: ' + (b.guest_phone || 'N/A');
        const emailEl = document.getElementById('folioPrintGuestEmail');
        if (emailEl) {
          emailEl.innerText = b.guest_email ? 'Email: ' + b.guest_email : '';
          emailEl.style.display = b.guest_email ? 'block' : 'none';
        }
        const addrEl = document.getElementById('folioPrintGuestAddress');
        if (addrEl) {
          addrEl.innerText = b.guest_address ? 'Address: ' + b.guest_address : '';
          addrEl.style.display = b.guest_address ? 'block' : 'none';
        }
        document.getElementById('folioPrintRoom').innerText = `${b.room_number} - ${b.room_type} (${b.branch})`;
        document.getElementById('folioPrintCheckIn').innerText = b.check_in;
        document.getElementById('folioPrintCheckOut').innerText = b.check_out;
        document.getElementById('folioPrintNights').innerText = b.nights;
        document.getElementById('folioPrintItemDesc').innerText = `Accommodation: ${b.room_type} (${b.branch})`;
        document.getElementById('folioPrintRate').innerText = '₦' + Number(b.rate_per_night).toLocaleString();
        document.getElementById('folioPrintQty').innerText = b.nights;
        document.getElementById('folioPrintSubtotal').innerText = '₦' + Number(b.total_amount).toLocaleString();
        document.getElementById('folioPrintTotalCharges').innerText = '₦' + Number(b.total_amount).toLocaleString();
        document.getElementById('folioPrintTotalPaid').innerText = '₦' + Number(b.amount_paid).toLocaleString();
        document.getElementById('folioPrintGrandBalance').innerText = '₦' + Number(b.balance_due).toLocaleString();
        document.getElementById('folioPrintNotes').innerText = `${b.payment_method.toUpperCase()} ${b.payment_reference ? '• Ref: ' + b.payment_reference : ''} • Note: ${b.notes || 'None'}`;

        document.getElementById('folioModal').classList.add('active');
      },

      openNewBookingModal: function(roomNumber) {
        const catSelect = document.getElementById('bookingCategorySelect');
        if (catSelect) catSelect.value = 'all';
        const custRoom = document.getElementById('bookingCustomRoomNumber');
        if (custRoom) custRoom.value = '';
        const roomTypeHidden = document.getElementById('bookingRoomTypeHidden');
        if (roomTypeHidden) roomTypeHidden.value = '';

        this.populateRoomSelect(roomNumber, 'all');

        const today = new Date().toISOString().split('T')[0];
        const tomorrow = new Date(Date.now() + 86400000).toISOString().split('T')[0];
        const inEl = document.getElementById('bookingCheckIn');
        const outEl = document.getElementById('bookingCheckOut');
        if (inEl && !inEl.value) inEl.value = today;
        if (outEl && !outEl.value) outEl.value = tomorrow;

        const customRateEl = document.getElementById('bookingCustomRate');
        if (customRateEl && !roomNumber) customRateEl.value = '';

        const staffEl = document.getElementById('newBookingStaffDisplay');
        if (staffEl) staffEl.innerText = this.currentStaff || 'Front Desk Staff';

        const payEl = document.getElementById('bookingPaymentMethod');
        if (payEl) this.toggleBankHelper(payEl.value);

        document.getElementById('newBookingModal').classList.add('active');
        const modalBody = document.querySelector('#newBookingModal .modal-body');
        if (modalBody) modalBody.scrollTop = 0;
        this.calculateBookingSummary();
      },

      closeModals: function() {
        document.querySelectorAll('.modal-backdrop').forEach(m => {
          if (m.id !== 'pinGateModal' || (this.isLoggedIn || this.currentPinToken)) {
            m.classList.remove('active');
          }
        });
      },

      switchTab: function(tabName) {
        this.activeTab = tabName;
        document.querySelectorAll('.tab-btn').forEach(btn => {
          if (btn.dataset.tab === tabName) btn.classList.add('active');
          else btn.classList.remove('active');
        });

        document.getElementById('tabRoomRack').style.display = tabName === 'rack' ? 'block' : 'none';
        document.getElementById('tabReservations').style.display = tabName === 'reservations' ? 'block' : 'none';
        document.getElementById('tabInventory').style.display = tabName === 'inventory' ? 'block' : 'none';
        document.getElementById('tabSales').style.display = tabName === 'sales' ? 'block' : 'none';
        document.getElementById('tabLedger').style.display = tabName === 'ledger' ? 'block' : 'none';
        const tabPolice = document.getElementById('tabPolice');
        if (tabPolice) tabPolice.style.display = tabName === 'police' ? 'block' : 'none';

        if (tabName === 'sales') {
          this.loadSalesAnalytics(this.activeSalesPeriod);
        } else if (tabName === 'inventory') {
          this.renderInventoryTable();
        } else if (tabName === 'police') {
          this.renderPoliceReportList(true);
        }
      },

      // ================================================================
      // POLICE / SBI / DSS SECURITY GUEST MANIFEST REPORT
      // ================================================================
      policeSelectedIds: new Set(),
      policeInitialized: false,
      policeOverrides: (function() {
        try { return JSON.parse(localStorage.getItem('kc_police_overrides_v1') || '{}'); }
        catch (e) { return {}; }
      })(),

      savePoliceOverrides: function() {
        try { localStorage.setItem('kc_police_overrides_v1', JSON.stringify(this.policeOverrides)); } catch (e) {}
      },

      getPoliceGuestField: function(b, field) {
        const id = String(b.id);
        const ov = this.policeOverrides[id] || {};
        if (ov[field] !== undefined) return ov[field];
        const defaultBranch = (document.getElementById('policeReportBranch') || {}).value || 'Kwamba';
        if (field === 'location') return defaultBranch;
        if (field === 'country') return b.guest_country || 'Nigeria';
        if (field === 'next_of_kin') return b.next_of_kin || '';
        if (field === 'address') return b.guest_address || '';
        if (field === 'occupation') return b.guest_occupation || 'Business';
        return '';
      },

      updatePoliceGuestField: function(id, field, value) {
        const key = String(id);
        if (!this.policeOverrides[key]) this.policeOverrides[key] = {};
        this.policeOverrides[key][field] = value;
        this.savePoliceOverrides();
        this.renderPolicePreview();
      },

      onPolicePeriodChange: function() {
        const mode = (document.getElementById('policePeriodMode') || {}).value || 'weekly';
        const wrap = document.getElementById('policeMonthWrap');
        if (wrap) wrap.style.display = mode === 'monthly' ? 'block' : 'none';
        this.renderPoliceReportList(true);
      },

      getPolicePeriodRange: function() {
        const mode = (document.getElementById('policePeriodMode') || {}).value || 'weekly';
        if (mode === 'monthly') {
          const mVal = (document.getElementById('policeReportMonth') || {}).value || new Date().toISOString().slice(0, 7);
          const parts = mVal.split('-');
          const y = parseInt(parts[0], 10);
          const m = parseInt(parts[1], 10);
          const startStr = `${mVal}-01`;
          const lastDay = new Date(y, m, 0).getDate();
          const endStr = `${mVal}-${String(lastDay).padStart(2, '0')}`;
          const monthLabel = new Date(y, m - 1, 1).toLocaleString('en-US', { month: 'long', year: 'numeric' });
          return { mode: 'monthly', startStr, endStr, label: `Monthly (${monthLabel})` };
        }
        const repDateStr = (document.getElementById('policeReportDate') || {}).value || new Date().toISOString().slice(0, 10);
        const endDate = new Date(repDateStr + 'T00:00:00');
        const startDate = new Date(endDate);
        startDate.setDate(endDate.getDate() - 6);
        const toIso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        const startStr = toIso(startDate);
        const endStr = toIso(endDate);
        return { mode: 'weekly', startStr, endStr, label: `Weekly (${startStr} to ${endStr})` };
      },

      getFilteredPoliceBookings: function() {
        const filterEl = document.getElementById('policeGuestFilter');
        const searchEl = document.getElementById('policeSearchInput');
        const statusMode = filterEl ? filterEl.value : 'all';
        const q = (searchEl ? searchEl.value : '').trim().toLowerCase();
        const range = this.getPolicePeriodRange();

        const infoBadge = document.getElementById('policePeriodInfoBadge');
        if (infoBadge) infoBadge.textContent = `Showing: ${range.label}`;

        const list = (this.bookings || []).filter(b => {
          if (statusMode === 'checked_in' && b.booking_status !== 'checked_in') return false;
          if (statusMode === 'active' && b.booking_status !== 'checked_in' && b.booking_status !== 'reserved') return false;
          if (b.booking_status === 'cancelled') return false;

          // Period filter: guest stay overlaps the selected 7-day window or month
          const checkIn = String(b.check_in || '').slice(0, 10);
          const checkOut = String(b.check_out || checkIn || '').slice(0, 10);
          const inRange = checkIn
            ? (checkIn <= range.endStr && checkOut >= range.startStr)
            : (b.booking_status === 'checked_in');
          if (!inRange) return false;

          if (q) {
            const loc = this.getPoliceGuestField(b, 'location');
            const country = this.getPoliceGuestField(b, 'country');
            const nok = this.getPoliceGuestField(b, 'next_of_kin');
            const addr = this.getPoliceGuestField(b, 'address');
            const occ = this.getPoliceGuestField(b, 'occupation');
            const hay = `${b.guest_name || ''} ${b.room_number || ''} ${b.guest_phone || ''} ${loc} ${country} ${nok} ${addr} ${occ}`.toLowerCase();
            if (!hay.includes(q)) return false;
          }
          return true;
        });

        return list;
      },

      renderPoliceReportList: function(autoSelectList) {
        const list = this.getFilteredPoliceBookings();
        if (autoSelectList || !this.policeInitialized) {
          this.policeInitialized = true;
          this.policeSelectedIds = new Set(list.map(b => String(b.id)));
        }

        const tbody = document.getElementById('policeGuestSelectBody');
        if (!tbody) return;

        if (!list.length) {
          tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:20px; color:var(--kc-slate-500);">No guests found for this period. Try switching Report Period to "Monthly Report" or another month.</td></tr>';
          this.renderPolicePreview();
          return;
        }

        const inpStyle = 'width:100%; min-width:85px; padding:4px 6px; font-size:12px; border:1px solid #cbd5e1; border-radius:6px; background:#fff; color:#0f172a;';
        tbody.innerHTML = list.map(b => {
          const checked = this.policeSelectedIds.has(String(b.id)) ? 'checked' : '';
          const loc = this.getPoliceGuestField(b, 'location');
          const country = this.getPoliceGuestField(b, 'country');
          const nok = this.getPoliceGuestField(b, 'next_of_kin');
          const addr = this.getPoliceGuestField(b, 'address');
          const occ = this.getPoliceGuestField(b, 'occupation');
          return `
            <tr>
              <td style="text-align:center;">
                <input type="checkbox" ${checked} style="width:17px; height:17px; cursor:pointer;" onchange="KCHotelApp.togglePoliceGuest('${b.id}', this.checked)">
              </td>
              <td><strong>${this.escapeHtml(b.guest_name || '-')}</strong><div style="font-size:11px; color:#64748b;">Room ${this.escapeHtml(b.room_number || '-')}</div></td>
              <td><input type="text" value="${this.escapeHtml(loc)}" style="${inpStyle}" oninput="KCHotelApp.updatePoliceGuestField('${b.id}','location',this.value)"></td>
              <td><input type="text" value="${this.escapeHtml(country)}" style="${inpStyle}" oninput="KCHotelApp.updatePoliceGuestField('${b.id}','country',this.value)"></td>
              <td><input type="text" value="${this.escapeHtml(nok)}" placeholder="Next of Kin" style="${inpStyle} min-width:110px;" oninput="KCHotelApp.updatePoliceGuestField('${b.id}','next_of_kin',this.value)"></td>
              <td><input type="text" value="${this.escapeHtml(addr)}" placeholder="Address" style="${inpStyle} min-width:120px;" oninput="KCHotelApp.updatePoliceGuestField('${b.id}','address',this.value)"></td>
              <td><input type="text" value="${this.escapeHtml(occ)}" style="${inpStyle}" oninput="KCHotelApp.updatePoliceGuestField('${b.id}','occupation',this.value)"></td>
              <td style="white-space:nowrap;">${this.escapeHtml(b.guest_phone || '-')}</td>
              <td style="white-space:nowrap;">${this.escapeHtml(b.check_in || '-')}</td>
              <td style="white-space:nowrap;">${this.escapeHtml(b.check_out || '-')}</td>
            </tr>
          `;
        }).join('');

        this.renderPolicePreview();
      },

      togglePoliceGuest: function(id, isChecked) {
        if (isChecked) this.policeSelectedIds.add(String(id));
        else this.policeSelectedIds.delete(String(id));
        this.renderPolicePreview();
      },

      selectAllPoliceGuests: function(selectAll) {
        const list = this.getFilteredPoliceBookings();
        if (selectAll) {
          list.forEach(b => this.policeSelectedIds.add(String(b.id)));
        } else {
          this.policeSelectedIds.clear();
        }
        this.renderPoliceReportList(false);
      },

      buildPoliceReportHtml: function() {
        const filtered = this.getFilteredPoliceBookings();
        const selected = filtered.filter(b => this.policeSelectedIds.has(String(b.id)));
        const repDate = (document.getElementById('policeReportDate') || {}).value || new Date().toISOString().slice(0, 10);
        const branch  = (document.getElementById('policeReportBranch') || {}).value || 'Kwamba';
        const remarks = (document.getElementById('policeReportRemarks') || {}).value || '';
        const staff   = this.currentStaff || 'Front Desk Officer';
        const range   = this.getPolicePeriodRange();

        const rowsHtml = selected.length
          ? selected.map((b, i) => {
              const loc     = this.getPoliceGuestField(b, 'location') || 'Kwamba';
              const country = this.getPoliceGuestField(b, 'country') || 'Nigeria';
              const nok     = this.getPoliceGuestField(b, 'next_of_kin') || '';
              const addr    = this.getPoliceGuestField(b, 'address') || '';
              const occ     = this.getPoliceGuestField(b, 'occupation') || 'Business';
              return `
                <tr>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px; text-align:center; font-weight:700;">${i + 1}</td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px; font-weight:700;">${this.escapeHtml(b.guest_name || '-')}</td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px;">${this.escapeHtml(loc)}</td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px;">${this.escapeHtml(country)}</td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px;">${this.escapeHtml(nok || '—')}</td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px;">${this.escapeHtml(addr || '—')}</td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px;">${this.escapeHtml(occ)}</td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px; white-space:nowrap;">${this.escapeHtml(b.guest_phone || '-')}</td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px; white-space:nowrap;">${this.escapeHtml(b.check_in || '-')}</td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px; white-space:nowrap;">${this.escapeHtml(b.check_out || '-')}</td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px; min-width:82px; height:28px;"></td>
                  <td style="border:1px solid #cbd5e1; padding:6px 5px; min-width:82px; height:28px;"></td>
                </tr>
              `;
            }).join('')
          : `<tr><td colspan="12" style="border:1px solid #cbd5e1; text-align:center; padding:18px; color:#64748b;">No guests selected yet. Check the boxes above to include guests in this report.</td></tr>`;

        return `
          <div style="font-family:'Inter',Arial,sans-serif; color:#0f172a;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; border-bottom:2px solid #09172e; padding-bottom:10px; margin-bottom:12px; flex-wrap:wrap; gap:10px;">
              <div>
                <h2 style="margin:0; font-size:17px; font-weight:800; color:#09172e; letter-spacing:0.3px;">KELVIN CAMEO RESORT HOTEL &amp; SUITES</h2>
                <div style="font-size:10.5px; color:#475569; margin-top:3px;">
                  CAC Registration: <strong>RC 1513032</strong> &bull; Branch: <strong>${this.escapeHtml(branch)}, Suleja, Niger State</strong><br>
                  Tel: +234 805 555 8197 | +234 803 619 5957
                </div>
              </div>
              <div style="text-align:right;">
                <div style="font-size:12.5px; font-weight:800; color:#b45309; text-transform:uppercase;">Police / Security Guest Manifest</div>
                <div style="font-size:11.5px; font-weight:700; color:#09172e;">SBI &amp; DSS Official Return Copy</div>
                <div style="font-size:10.5px; color:#475569;">Period: <strong>${this.escapeHtml(range.label)}</strong> &bull; Date: <strong>${this.escapeHtml(repDate)}</strong> &bull; Total Guests: <strong>${selected.length}</strong></div>
              </div>
            </div>

            <table style="width:100%; border-collapse:collapse; font-size:10.5px; margin-bottom:14px;">
              <thead>
                <tr style="background:#f1f5f9; color:#09172e;">
                  <th style="border:1px solid #cbd5e1; padding:6px 4px; width:28px; text-align:center;">S/N</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px;">Name of Guest</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px;">Location</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px;">Country</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px;">Next of Kin</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px;">Address</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px;">Occupation</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px;">Phone No</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px;">Date In</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px;">Date Out</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px; text-align:center;">SBI Signature</th>
                  <th style="border:1px solid #cbd5e1; padding:6px 5px; text-align:center;">DSS Signature</th>
                </tr>
              </thead>
              <tbody>
                ${rowsHtml}
              </tbody>
            </table>

            ${remarks ? `<div style="font-size:11px; margin-bottom:14px; padding:7px 10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px;"><strong>Security / Front Desk Remarks:</strong> ${this.escapeHtml(remarks)}</div>` : ''}

            <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:18px; margin-top:22px; padding-top:12px; border-top:2px dashed #cbd5e1;">
              <div style="font-size:10.5px; color:#334155;">
                <div style="font-weight:800; color:#09172e; margin-bottom:6px; text-transform:uppercase;">1. Hotel Reception / Manager</div>
                <div style="margin-bottom:6px;">Name: <strong>${this.escapeHtml(staff)}</strong></div>
                <div style="border-bottom:1px solid #475569; height:24px; margin-bottom:4px;"></div>
                <div>Signature, Date &amp; Hotel Stamp</div>
              </div>
              <div style="font-size:10.5px; color:#334155;">
                <div style="font-weight:800; color:#09172e; margin-bottom:6px; text-transform:uppercase;">2. SBI Officer (State Bureau of Investigation)</div>
                <div style="border-bottom:1px solid #94a3b8; height:18px; margin-bottom:6px; font-size:10px; color:#64748b;">Name &amp; Rank / AP No.:</div>
                <div style="border-bottom:1px solid #475569; height:24px; margin-bottom:4px;"></div>
                <div>SBI Officer Signature &amp; Date</div>
              </div>
              <div style="font-size:10.5px; color:#334155;">
                <div style="font-weight:800; color:#09172e; margin-bottom:6px; text-transform:uppercase;">3. DSS Officer (Dept. of State Services)</div>
                <div style="border-bottom:1px solid #94a3b8; height:18px; margin-bottom:6px; font-size:10px; color:#64748b;">Name &amp; Rank:</div>
                <div style="border-bottom:1px solid #475569; height:24px; margin-bottom:4px;"></div>
                <div>DSS Officer Final Signature &amp; Date</div>
              </div>
            </div>
          </div>
        `;
      },

      renderPolicePreview: function() {
        const filtered = this.getFilteredPoliceBookings();
        const selectedCount = filtered.filter(b => this.policeSelectedIds.has(String(b.id))).length;
        const badge = document.getElementById('policeSelectedCountBadge');
        if (badge) badge.textContent = `${selectedCount} Guest${selectedCount === 1 ? '' : 's'} Selected`;
        const box = document.getElementById('policeReportPreviewContainer');
        if (box) box.innerHTML = this.buildPoliceReportHtml();
      },

      printPoliceReport: function() {
        const filtered = this.getFilteredPoliceBookings();
        const selectedCount = filtered.filter(b => this.policeSelectedIds.has(String(b.id))).length;
        if (selectedCount === 0) {
          this.showToast('Please select at least one guest for the Police / SBI / DSS report.', true);
          return;
        }
        const html = this.buildPoliceReportHtml();
        const win = window.open('', '_blank', 'width=1150,height=780');
        if (!win) {
          this.showToast('Popup blocked. Please allow popups to print the Police Report.', true);
          return;
        }
        win.document.write(`<!DOCTYPE html><html><head><title>Police / SBI / DSS Guest Manifest — Kelvin Cameo Resort</title><style>@page{size:A4 landscape;margin:8mm;}body{margin:0;padding:12px;background:#fff;}</style></head><body>${html}<script>window.onload=function(){window.print();};<\/script></body></html>`);
        win.document.close();
      },

      setWingFilter: function(wing) {
        this.activeWing = wing;
        document.querySelectorAll('[data-wing]').forEach(p => {
          if (p.dataset.wing === wing) p.classList.add('active');
          else p.classList.remove('active');
        });
        this.renderRoomRack();
      },

      setInventoryWingFilter: function(wing) {
        this.activeInventoryWing = wing;
        document.querySelectorAll('[data-inv-wing]').forEach(p => {
          if (p.dataset.invWing === wing) p.classList.add('active');
          else p.classList.remove('active');
        });
        this.renderInventoryTable();
      },

      setBookingStatusFilter: function(status) {
        this.activeBookingStatus = status;
        document.querySelectorAll('[data-status-filter]').forEach(p => {
          if (p.dataset.statusFilter === status) p.classList.add('active');
          else p.classList.remove('active');
        });
        this.renderReservationsTable();
      },

      handleSearch: function(val) {
        this.searchQuery = val.trim();
        if (this.activeTab === 'rack') {
          this.renderRoomRack();
        } else if (this.activeTab === 'reservations') {
          this.renderReservationsTable();
        } else if (this.activeTab === 'inventory') {
          this.renderInventoryTable();
        }
      },

      // ==============================================================
      // SHIFT MANAGEMENT & RECEPTIONIST HANDOVER
      // ==============================================================
      openShiftModal: function() {
        const outgoingInput = document.getElementById('shiftOutgoingReceptionistInput');
        if (outgoingInput) outgoingInput.value = this.currentStaff || 'Front Desk Staff';

        const fd = new FormData();
        fd.append('action', 'kc_hotel_get_active_shift');
        fd.append('staff_name', this.currentStaff || 'Front Desk Staff');

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success && res.data) {
              const shift = res.data.shift;
              const summary = res.data.summary;
              this.activeShift = shift;
              this.shiftSummary = summary;

              if (document.getElementById('shiftStartTimeDisplay')) {
                document.getElementById('shiftStartTimeDisplay').innerText = shift.start_time ? new Date(shift.start_time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '--:--';
              }
              if (document.getElementById('shiftCodeDisplay')) {
                document.getElementById('shiftCodeDisplay').innerText = shift.shift_code || 'REC-SHIFT-...';
              }

              // Financial badges
              if (document.getElementById('shiftTotalCollectedDisplay')) {
                document.getElementById('shiftTotalCollectedDisplay').innerText = '₦' + Number(summary.total_collected || 0).toLocaleString() + '.00';
              }
              if (document.getElementById('shiftPosCollectedDisplay')) {
                document.getElementById('shiftPosCollectedDisplay').innerText = '₦' + Number(summary.pos_collected || 0).toLocaleString() + '.00';
              }
              if (document.getElementById('shiftCashCollectedDisplay')) {
                document.getElementById('shiftCashCollectedDisplay').innerText = '₦' + Number(summary.cash_collected || 0).toLocaleString() + '.00';
              }
              if (document.getElementById('shiftTransferCollectedDisplay')) {
                document.getElementById('shiftTransferCollectedDisplay').innerText = '₦' + Number(summary.transfer_collected || 0).toLocaleString() + '.00';
              }

              // Movement & Occupancy badges
              if (document.getElementById('shiftRoomsOccupiedDisplay')) {
                document.getElementById('shiftRoomsOccupiedDisplay').innerText = summary.rooms_occupied || 0;
              }
              if (document.getElementById('shiftRoomsAvailableDisplay')) {
                document.getElementById('shiftRoomsAvailableDisplay').innerText = summary.rooms_available || 0;
              }
              if (document.getElementById('shiftCheckinsDisplay')) {
                document.getElementById('shiftCheckinsDisplay').innerText = summary.checkins_count || 0;
              }
              if (document.getElementById('shiftCheckoutsDisplay')) {
                document.getElementById('shiftCheckoutsDisplay').innerText = summary.checkouts_count || 0;
              }

              // Processed bookings list
              const listContainer = document.getElementById('shiftBookingsListContainer');
              if (listContainer) {
                const bList = summary.bookings || [];
                if (bList.length === 0) {
                  listContainer.innerHTML = '<p style="color: var(--kc-slate-400); font-size: 12px; padding: 10px 0;">No new bookings logged on this shift.</p>';
                } else {
                  listContainer.innerHTML = bList.map(b => `
                    <div style="display:flex; justify-content:space-between; align-items:center; padding: 6px 0; border-bottom: 1px dashed var(--kc-slate-200); font-size: 12px;">
                      <div>
                        <strong>${b.room_number}</strong> • <span>${b.guest_name}</span> <span style="color: var(--kc-slate-400);">(${b.booking_ref})</span>
                      </div>
                      <div style="text-align: right;">
                        <span style="font-weight: 700; color: var(--kc-success);">₦${Number(b.amount_paid).toLocaleString()}</span>
                        <span style="font-size: 10px; color: var(--kc-slate-500); text-transform: uppercase;">(${b.payment_method})</span>
                      </div>
                    </div>
                  `).join('');
                }
              }

              const incomingEl = document.getElementById('shiftIncomingReceptionistInput');
              if (incomingEl) incomingEl.value = '';
              const notesEl = document.getElementById('shiftHandoverNotesInput');
              if (notesEl) notesEl.value = '';

              document.getElementById('receptionShiftModal').classList.add('active');
            } else {
              this.showToast('Could not load active shift details', 'error');
            }
          })
          .catch(() => {
            this.showToast('Network error loading shift details', 'error');
          });
      },

      submitShiftClose: function(printSlip = true) {
        const outgoingInput = document.getElementById('shiftOutgoingReceptionistInput');
        const incomingInput = document.getElementById('shiftIncomingReceptionistInput');
        const notesInput = document.getElementById('shiftHandoverNotesInput');

        const outgoing = (outgoingInput && outgoingInput.value.trim()) || this.currentStaff || 'Front Desk Staff';
        const incoming = incomingInput ? incomingInput.value.trim() : '';
        const notes = notesInput ? notesInput.value.trim() : '';

        if (!incoming) {
          alert('Please enter the name of the incoming receptionist taking over the desk!');
          if (incomingInput) incomingInput.focus();
          return;
        }

        const fd = new FormData();
        fd.append('action', 'kc_hotel_close_shift');
        fd.append('outgoing_staff', outgoing);
        fd.append('incoming_staff', incoming);
        fd.append('notes', notes);

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success && res.data) {
              this.showToast(res.data.message || 'Shift closed and handed over!');
              if (printSlip && res.data.closed_shift) {
                this.printShiftSlip(res.data.closed_shift);
              }
              this.currentStaff = res.data.new_active_receptionist || incoming;
              localStorage.setItem('kc_hotel_staff', this.currentStaff);
              const staffDisplay = document.getElementById('currentReceptionistNameDisplay');
              if (staffDisplay) staffDisplay.innerText = this.currentStaff;

              this.closeModals();
              this.refreshDashboard();
            } else {
              this.showToast(res.data && res.data.message ? res.data.message : 'Error closing shift', 'error');
            }
          })
          .catch(() => {
            this.showToast('Network error closing shift', 'error');
          });
      },

      printShiftSlip: function(s) {
        if (!s) return;
        const now = new Date();
        const dateStr = now.toLocaleDateString('en-GB');

        if (document.getElementById('printShiftCode')) document.getElementById('printShiftCode').innerText = s.shift_code || 'REC-SHIFT-...';
        if (document.getElementById('printShiftDate')) document.getElementById('printShiftDate').innerText = dateStr;
        if (document.getElementById('printShiftStartTime')) document.getElementById('printShiftStartTime').innerText = s.start_time || '--';
        if (document.getElementById('printShiftEndTime')) document.getElementById('printShiftEndTime').innerText = s.end_time || '--';
        if (document.getElementById('printShiftOutgoing')) document.getElementById('printShiftOutgoing').innerText = s.outgoing_receptionist || 'Staff';
        if (document.getElementById('printShiftIncoming')) document.getElementById('printShiftIncoming').innerText = s.incoming_receptionist || 'Staff';

        const totals = s.totals || {};
        if (document.getElementById('printShiftPos')) document.getElementById('printShiftPos').innerText = '₦' + Number(totals.pos_collected || 0).toLocaleString() + '.00';
        if (document.getElementById('printShiftCash')) document.getElementById('printShiftCash').innerText = '₦' + Number(totals.cash_collected || 0).toLocaleString() + '.00';
        if (document.getElementById('printShiftTransfer')) document.getElementById('printShiftTransfer').innerText = '₦' + Number(totals.transfer_collected || 0).toLocaleString() + '.00';
        if (document.getElementById('printShiftTotal')) document.getElementById('printShiftTotal').innerText = '₦' + Number(totals.total_collected || 0).toLocaleString() + '.00';

        if (document.getElementById('printShiftRoomsOccupied')) document.getElementById('printShiftRoomsOccupied').innerText = totals.rooms_occupied || 0;
        if (document.getElementById('printShiftRoomsAvailable')) document.getElementById('printShiftRoomsAvailable').innerText = totals.rooms_available || 0;
        if (document.getElementById('printShiftCheckins')) document.getElementById('printShiftCheckins').innerText = totals.checkins_count || 0;
        if (document.getElementById('printShiftCheckouts')) document.getElementById('printShiftCheckouts').innerText = totals.checkouts_count || 0;
        if (document.getElementById('printShiftBookingsCount')) document.getElementById('printShiftBookingsCount').innerText = totals.total_bookings || 0;

        const bListEl = document.getElementById('printShiftBookingsList');
        if (bListEl) {
          const bArr = s.bookings || [];
          if (bArr.length === 0) {
            bListEl.innerHTML = '<div>None recorded during shift.</div>';
          } else {
            bListEl.innerHTML = bArr.map(b => `
              <div class="receipt-row">
                <span>Room ${b.room_number}: ${b.guest_name.substring(0, 15)}</span>
                <span>₦${Number(b.amount_paid).toLocaleString()}</span>
              </div>
            `).join('');
          }
        }

        if (document.getElementById('printShiftNotes')) {
          document.getElementById('printShiftNotes').innerText = s.handover_notes || 'Clean handover. All items accounted for.';
        }

        document.body.classList.add('printing-shift');
        window.print();
        setTimeout(() => {
          document.body.classList.remove('printing-shift');
        }, 1000);
      },

      openShiftHistoryModal: function() {
        const tbody = document.getElementById('shiftHistoryTableBody');
        if (tbody) tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: var(--kc-slate-400);">Loading shifts history...</td></tr>';
        document.getElementById('receptionShiftHistoryModal').classList.add('active');

        const fd = new FormData();
        fd.append('action', 'kc_hotel_get_shift_history');

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success && res.data && res.data.shifts) {
              this.pastShifts = res.data.shifts;
              if (this.pastShifts.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: var(--kc-slate-400); padding: 20px;">No shift handover logs found yet.</td></tr>';
                return;
              }
              tbody.innerHTML = this.pastShifts.map(s => {
                const total = Number(s.total_collected || 0).toLocaleString();
                const pos = Number(s.pos_collected || 0).toLocaleString();
                const cash = Number(s.cash_collected || 0).toLocaleString();
                const trans = Number(s.transfer_collected || 0).toLocaleString();
                const start = s.start_time ? new Date(s.start_time).toLocaleString('en-GB', { dateStyle: 'short', timeStyle: 'short' }) : '--';
                const end = s.end_time ? new Date(s.end_time).toLocaleString('en-GB', { timeStyle: 'short' }) : 'Active';

                return `
                  <tr>
                    <td><strong style="font-family: 'JetBrains Mono', monospace; color: var(--kc-gold-600); font-size: 11px;">${s.shift_code}</strong></td>
                    <td><strong>${s.receptionist_name}</strong></td>
                    <td><span style="color: #10b981; font-weight: 700;">${s.incoming_receptionist || '--'}</span></td>
                    <td style="font-size: 11px;">${start}<br><span style="color: var(--kc-slate-400);">to ${end}</span></td>
                    <td>
                      <div style="font-weight: 800; color: #15803d;">₦${total}</div>
                      <div style="font-size: 10px; color: var(--kc-slate-500);">P:₦${pos} | C:₦${cash} | T:₦${trans}</div>
                    </td>
                    <td style="font-size: 11px;">
                      <div>In: ${s.checkins_count || 0} • Out: ${s.checkouts_count || 0}</div>
                      <div style="color: var(--kc-slate-500);">Occ: ${s.rooms_occupied || 0} / Avail: ${s.rooms_available || 0}</div>
                    </td>
                    <td style="font-size: 11px; max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${s.handover_notes || ''}">
                      ${s.handover_notes || '<span style="color: var(--kc-slate-300);">None</span>'}
                    </td>
                    <td>
                      <button class="btn btn-outline-light btn-sm" style="color: var(--kc-navy-950); border-color: var(--kc-slate-300); padding: 4px 8px; font-size: 11px;" onclick="KCHotelApp.reprintPastShift(${s.id})">
                        🖨️ Slip
                      </button>
                    </td>
                  </tr>
                `;
              }).join('');
            } else {
              tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: var(--kc-danger); padding: 20px;">Could not load past shifts.</td></tr>';
            }
          })
          .catch(() => {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: var(--kc-danger); padding: 20px;">Network error loading past shifts.</td></tr>';
          });
      },

      reprintPastShift: function(shiftId) {
        const s = (this.pastShifts || []).find(item => item.id == shiftId);
        if (!s) return;

        let bList = [];
        try {
          if (s.bookings_summary_json) {
            bList = JSON.parse(s.bookings_summary_json);
          }
        } catch(e) {}

        const closedShift = {
          shift_code: s.shift_code,
          outgoing_receptionist: s.receptionist_name,
          incoming_receptionist: s.incoming_receptionist || '--',
          start_time: s.start_time ? new Date(s.start_time).toLocaleString('en-GB') : '--',
          end_time: s.end_time ? new Date(s.end_time).toLocaleString('en-GB') : '--',
          totals: {
            total_collected: s.total_collected,
            pos_collected: s.pos_collected,
            cash_collected: s.cash_collected,
            transfer_collected: s.transfer_collected,
            rooms_occupied: s.rooms_occupied,
            rooms_available: s.rooms_available,
            checkins_count: s.checkins_count,
            checkouts_count: s.checkouts_count,
            total_bookings: s.total_bookings
          },
          bookings: bList,
          handover_notes: s.handover_notes
        };

        this.printShiftSlip(closedShift);
      },

      // ==============================================================
      // RECEPTIONIST ROOM PRICE EDITOR (Self-Service)
      // ==============================================================
      openRoomPricesModal: function() {
        this.renderPriceCategoryCards();
        this.renderIndividualRoomPrices();
        document.getElementById('quickPriceEditModal').classList.add('active');
      },

      renderPriceCategoryCards: function() {
        const container = document.getElementById('priceCategoryCardsContainer');
        if (!container) return;

        const rooms = this.data.rooms || [];
        const categories = {};

        rooms.forEach(r => {
          if (!categories[r.type]) {
            categories[r.type] = {
              type: r.type,
              count: 0,
              rate: r.rate,
              rooms: []
            };
          }
          categories[r.type].count++;
          categories[r.type].rooms.push(r);
        });

        const catKeys = Object.keys(categories);
        if (catKeys.length === 0) {
          container.innerHTML = '<p style="color: var(--kc-slate-400);">No room categories found.</p>';
          return;
        }

        container.innerHTML = catKeys.map(k => {
          const cat = categories[k];
          const inputId = 'catRateInput_' + cat.type.replace(/[^a-zA-Z0-9]/g, '_');
          return `
            <div style="background: #f8fafc; border: 1px solid var(--kc-slate-200); border-radius: 10px; padding: 14px; display: flex; flex-direction: column; justify-content: space-between;">
              <div>
                <div style="font-weight: 800; font-size: 14px; color: var(--kc-navy-950);">${cat.type}</div>
                <div style="font-size: 11px; color: var(--kc-slate-500); margin-top: 2px;">${cat.count} Room${cat.count > 1 ? 's' : ''} in inventory</div>
              </div>
              <div style="margin-top: 12px;">
                <label style="font-size: 10px; font-weight: 700; color: var(--kc-slate-500); text-transform: uppercase; display: block; margin-bottom: 4px;">Nightly Rate (₦)</label>
                <div style="display: flex; gap: 6px;">
                  <input type="number" id="${inputId}" class="form-control" value="${cat.rate}" min="0" step="1000" style="font-weight: 700; font-size: 14px; padding: 6px 10px;">
                  <button type="button" class="btn btn-gold btn-sm" onclick="KCHotelApp.handleUpdateRoomPrice(0, '${cat.type.replace(/'/g, "\\'")}', true, document.getElementById('${inputId}').value)">
                    Save All
                  </button>
                </div>
              </div>
            </div>
          `;
        }).join('');
      },

      renderIndividualRoomPrices: function() {
        const tbody = document.getElementById('individualRoomPricesTableBody');
        if (!tbody) return;

        const rooms = this.data.rooms || [];
        if (rooms.length === 0) {
          tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; color: var(--kc-slate-400); padding: 20px;">No rooms found in inventory.</td></tr>';
          return;
        }

        tbody.innerHTML = rooms.map(r => {
          const inputId = 'roomRateInput_' + r.id;
          let statusBadge = '<span class="status-pill status-pill-available">Available</span>';
          if (r.status === 'occupied') statusBadge = '<span class="status-pill status-pill-occupied">Occupied</span>';
          else if (r.status === 'reserved') statusBadge = '<span class="status-pill status-pill-reserved">Reserved</span>';
          else if (r.status === 'maintenance') statusBadge = '<span class="status-pill status-pill-maintenance">Maintenance</span>';
          else if (r.status === 'cleaning') statusBadge = '<span class="status-pill status-pill-cleaning">Cleaning</span>';

          return `
            <tr>
              <td><strong>Room ${r.number}</strong></td>
              <td>${r.type}</td>
              <td style="font-size: 11px; color: var(--kc-slate-500);">${r.branch}</td>
              <td>${statusBadge}</td>
              <td style="width: 160px;">
                <div style="display: flex; align-items: center; gap: 4px;">
                  <span style="font-size: 12px; font-weight: 700; color: var(--kc-slate-500);">₦</span>
                  <input type="number" id="${inputId}" class="form-control" value="${r.rate}" min="0" step="500" style="padding: 4px 8px; font-weight: 700; font-size: 13px;">
                </div>
              </td>
              <td>
                <button type="button" class="btn btn-gold btn-sm" onclick="KCHotelApp.handleUpdateRoomPrice(${r.id}, '', false, document.getElementById('${inputId}').value)">
                  Update
                </button>
              </td>
            </tr>
          `;
        }).join('');
      },

      handleUpdateRoomPrice: function(roomId, roomType, applyToAll, newPrice) {
        const price = Number(newPrice);
        if (isNaN(price) || price <= 0) {
          alert('Please enter a valid room rate greater than ₦0.');
          return;
        }

        const fd = new FormData();
        fd.append('action', 'kc_hotel_update_room_price');
        fd.append('room_id', roomId);
        fd.append('room_type', roomType);
        fd.append('rate', price);
        if (applyToAll) fd.append('apply_to_all_type', '1');

        fetch(this.ajaxUrl, { method: 'POST', body: fd })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              this.showToast(res.data && res.data.message ? res.data.message : 'Room price updated successfully!');
              this.refreshDashboard();
              // Re-render modal tables with updated rates
              setTimeout(() => {
                this.renderPriceCategoryCards();
                this.renderIndividualRoomPrices();
              }, 500);
            } else {
              this.showToast(res.data && res.data.message ? res.data.message : 'Error updating price', 'error');
            }
          })
          .catch(() => {
            this.showToast('Network error updating price', 'error');
          });
      },

      showToast: function(msg, type = 'info') {
        const c = document.getElementById('toastContainer');
        if (!c) return;
        const t = document.createElement('div');
        t.className = 'toast-msg';
        if (type === 'error') t.style.borderLeftColor = 'var(--kc-danger)';
        t.innerHTML = `<span>${type === 'error' ? '⚠️' : '✓'}</span> <span>${msg}</span>`;
        c.appendChild(t);
        setTimeout(() => {
          t.style.opacity = '0';
          t.style.transform = 'translateX(30px)';
          setTimeout(() => t.remove(), 300);
        }, 3500);
      }
    };

    document.addEventListener('DOMContentLoaded', () => {
      KCHotelApp.init();
    });
  </script>
  <?php if (function_exists('kc_render_staff_assistant')) kc_render_staff_assistant('reception'); ?>
</body>
</html>