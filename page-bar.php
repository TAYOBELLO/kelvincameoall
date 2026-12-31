<?php
/**
 * Template Name: Bar POS & Beverage Inventory System
 * Template Post Type: page
 *
 * Kelvin Cameo Resort Hotel & Lounge - Bar Management & POS System
 * Official RC: 1513032
 * Access Levels: Admin PIN (1122) | Staff PIN (1613, 5957)
 *
 * @package Kelvin_Cameo
 */

if (!defined('ABSPATH')) {
    exit;
}

$ajax_url = admin_url('admin-ajax.php');
$site_home = home_url('/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Bar POS &amp; Inventory | Kelvin Cameo Resort (RC 1513032)</title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700;800&display=swap" rel="stylesheet">
  <script>
    (function() {
      var savedTheme = localStorage.getItem('kc_bar_theme') || 'dark';
      document.documentElement.setAttribute('data-theme', savedTheme);
    })();
  </script>
  
  <style>
    :root {
      --kc-navy-950: #040914;
      --kc-navy-900: #060e1e;
      --kc-navy-800: #0b1a36;
      --kc-navy-700: #122852;
      --kc-gold-500: #d4af37;
      --kc-gold-600: #b89327;
      --kc-gold-100: #fef9e7;
      --kc-amber-500: #f59e0b;
      --kc-emerald-500: #10b981;
      --kc-emerald-600: #059669;
      --kc-rose-500: #ef4444;
      --kc-slate-50: #f8fafc;
      --kc-slate-100: #f1f5f9;
      --kc-slate-200: #e2e8f0;
      --kc-slate-300: #cbd5e1;
      --kc-slate-600: #475569;
      --kc-slate-700: #334155;
      --kc-slate-800: #1e293b;
      --kc-slate-900: #0f172a;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
      background: #090e1a;
      color: #e2e8f0;
      height: 100vh;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    /* TOP HEADER */
    .pos-header {
      background: #060a14;
      border-bottom: 1px solid #1e293b;
      padding: 0.65rem 1.25rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-shrink: 0;
      gap: 1rem;
    }
    .pos-brand {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }
    .brand-icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: linear-gradient(135deg, #d4af37, #b89327);
      color: #060e1e;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.3rem;
      font-weight: 800;
    }
    .brand-text h1 {
      font-size: 1.15rem;
      font-weight: 800;
      color: #fff;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .brand-text h1 span.rc-tag {
      background: rgba(212,175,55,0.18);
      color: #d4af37;
      font-size: 0.65rem;
      padding: 0.15rem 0.45rem;
      border-radius: 4px;
      font-weight: 700;
      border: 1px solid rgba(212,175,55,0.3);
    }
    .brand-text p {
      font-size: 0.75rem;
      color: #94a3b8;
    }

    .pos-top-actions {
      display: flex;
      align-items: center;
      gap: 0.6rem;
      flex-wrap: wrap;
    }

    /* Role Badge */
    .role-badge {
      padding: 0.35rem 0.75rem;
      border-radius: 9999px;
      font-size: 0.78rem;
      font-weight: 800;
      display: flex;
      align-items: center;
      gap: 0.4rem;
      cursor: pointer;
      transition: all 0.2s;
    }
    .role-badge.staff {
      background: #1e293b;
      color: #38bdf8;
      border: 1px solid #0284c7;
    }
    .role-badge.admin {
      background: rgba(212,175,55,0.2);
      color: #d4af37;
      border: 1px solid #d4af37;
      box-shadow: 0 0 10px rgba(212,175,55,0.25);
    }

    .staff-badge {
      background: #1e293b;
      border: 1px solid #334155;
      padding: 0.4rem 0.75rem;
      border-radius: 9999px;
      display: flex;
      align-items: center;
      gap: 0.4rem;
      font-size: 0.82rem;
      color: #e2e8f0;
      cursor: pointer;
    }
    .staff-badge .status-dot {
      width: 8px;
      height: 8px;
      background: #10b981;
      border-radius: 50%;
      box-shadow: 0 0 8px #10b981;
    }

    .nav-btn {
      background: #1e293b;
      color: #e2e8f0;
      border: 1px solid #334155;
      padding: 0.45rem 0.75rem;
      border-radius: 8px;
      font-size: 0.82rem;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      transition: all 0.2s;
    }
    .nav-btn:hover {
      background: #334155;
      color: #fff;
    }
    .nav-btn.primary {
      background: linear-gradient(135deg, #d4af37, #b89327);
      color: #060e1e;
      border: none;
      font-weight: 800;
    }
    .nav-btn.accent {
      background: linear-gradient(135deg, #0284c7, #0369a1);
      color: #fff;
      border: none;
      font-weight: 700;
    }

    /* MAIN CONTAINER */
    .pos-layout {
      flex: 1;
      display: flex;
      overflow: hidden;
      position: relative;
    }

    /* LEFT CATALOG PANE */
    .pos-catalog-pane {
      flex: 1;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      background: #090e1a;
      border-right: 1px solid #1e293b;
    }

    .category-pills-bar {
      padding: 0.85rem 1.25rem 0.4rem;
      display: flex;
      gap: 0.6rem;
      flex-wrap: wrap;
      align-items: center;
      background: #060a14;
    }
    .cat-btn {
      background: #1e293b;
      color: #94a3b8;
      border: 1px solid #334155;
      padding: 0.5rem 0.9rem;
      border-radius: 9999px;
      font-size: 0.82rem;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 0.35rem;
      transition: all 0.2s;
    }
    .cat-btn:hover { background: #334155; color: #fff; }
    .cat-btn.active {
      background: #d4af37;
      color: #060e1e;
      border-color: #d4af37;
      box-shadow: 0 0 15px rgba(212,175,55,0.3);
    }
    .cat-btn .badge {
      background: rgba(0,0,0,0.25);
      padding: 0.1rem 0.4rem;
      border-radius: 9999px;
      font-size: 0.7rem;
    }

    .catalog-search-row {
      padding: 0.4rem 1.25rem 0.85rem;
      background: #060a14;
      display: flex;
      gap: 0.75rem;
      border-bottom: 1px solid #1e293b;
    }
    .search-input-wrap {
      flex: 1;
      position: relative;
    }
    .search-input-wrap input {
      width: 100%;
      background: #0f172a;
      border: 1px solid #334155;
      color: #fff;
      padding: 0.6rem 1rem 0.6rem 2.4rem;
      border-radius: 10px;
      font-size: 0.9rem;
      outline: none;
    }
    .search-input-wrap input:focus { border-color: #d4af37; }
    .search-input-wrap svg {
      position: absolute;
      left: 0.85rem;
      top: 50%;
      transform: translateY(-50%);
      color: #64748b;
    }

    .products-grid-scroll {
      flex: 1;
      overflow-y: auto;
      padding: 1.25rem;
    }
    .products-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(185px, 1fr));
      gap: 1rem;
    }
    .product-card {
      background: #0f172a;
      border: 1px solid #1e293b;
      border-radius: 14px;
      padding: 0.95rem;
      cursor: pointer;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      min-height: 125px;
      transition: all 0.2s ease;
      position: relative;
    }
    .product-card:hover {
      border-color: #d4af37;
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.4);
    }
    .product-card:active { transform: scale(0.97); }
    .product-card.out-of-stock {
      opacity: 0.45;
      filter: grayscale(0.8);
      cursor: not-allowed;
    }
    .prod-cat-tag {
      font-size: 0.65rem;
      text-transform: uppercase;
      font-weight: 800;
      letter-spacing: 0.05em;
      margin-bottom: 0.25rem;
    }
    .prod-cat-tag.wine { color: #f43f5e; }
    .prod-cat-tag.beer { color: #f59e0b; }
    .prod-cat-tag.drinks { color: #38bdf8; }
    .prod-cat-tag.games { color: #c084fc; }

    .product-title {
      font-size: 0.95rem;
      font-weight: 700;
      color: #f8fafc;
      line-height: 1.3;
      margin-bottom: 0.5rem;
    }
    .product-footer {
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
      margin-top: auto;
      padding-top: 0.5rem;
      border-top: 1px dashed rgba(255,255,255,0.08);
    }
    .product-price {
      font-size: 1.05rem;
      font-weight: 800;
      color: #d4af37;
      font-family: 'JetBrains Mono', monospace;
    }
    .product-stock {
      font-size: 0.72rem;
      font-weight: 700;
      padding: 0.2rem 0.5rem;
      border-radius: 6px;
      background: #1e293b;
      color: #94a3b8;
    }
    .product-stock.ok { background: rgba(16,185,129,0.15); color: #10b981; }
    .product-stock.low { background: rgba(245,158,11,0.15); color: #f59e0b; }
    .product-stock.empty { background: rgba(239,68,68,0.15); color: #ef4444; }

    /* RIGHT: CART PANE */
    .pos-cart-pane {
      width: 420px;
      background: #060a14;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
    }
    .cart-header {
      padding: 1rem 1.25rem;
      border-bottom: 1px solid #1e293b;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .cart-header h2 {
      font-size: 1.1rem;
      font-weight: 800;
      color: #fff;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .cart-count-badge {
      background: #d4af37;
      color: #060e1e;
      font-size: 0.75rem;
      padding: 0.15rem 0.55rem;
      border-radius: 9999px;
      font-weight: 800;
    }
    .clear-cart-btn {
      background: none;
      border: none;
      color: #64748b;
      font-size: 0.8rem;
      cursor: pointer;
      font-weight: 600;
    }
    .clear-cart-btn:hover { color: #ef4444; }

    .cart-meta-bar {
      padding: 0.75rem 1.25rem;
      background: #0b1120;
      border-bottom: 1px solid #1e293b;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0.75rem;
    }
    .cart-meta-select {
      width: 100%;
      background: #0f172a;
      border: 1px solid #334155;
      color: #fff;
      padding: 0.45rem 0.65rem;
      border-radius: 8px;
      font-size: 0.8rem;
      outline: none;
    }

    .cart-items-scroll {
      flex: 1;
      overflow-y: auto;
      padding: 0.75rem 1.25rem;
      display: flex;
      flex-direction: column;
      gap: 0.6rem;
    }
    .empty-cart-state {
      height: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: #64748b;
      text-align: center;
      padding: 2rem;
    }
    .empty-cart-state svg {
      width: 48px;
      height: 48px;
      margin-bottom: 1rem;
      opacity: 0.4;
    }

    .cart-item-row {
      background: #0f172a;
      border: 1px solid #1e293b;
      border-radius: 10px;
      padding: 0.75rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
    }
    .cart-item-info { flex: 1; min-width: 0; }
    .cart-item-name {
      font-size: 0.9rem;
      font-weight: 700;
      color: #f8fafc;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .cart-item-sub {
      font-size: 0.75rem;
      color: #94a3b8;
      font-family: 'JetBrains Mono', monospace;
    }
    .cart-item-qty {
      display: flex;
      align-items: center;
      gap: 0.35rem;
    }
    .qty-btn {
      width: 26px;
      height: 26px;
      border-radius: 6px;
      background: #1e293b;
      border: 1px solid #334155;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.9rem;
      font-weight: 700;
      cursor: pointer;
    }
    .qty-btn:hover { background: #334155; }
    .qty-val {
      min-width: 22px;
      text-align: center;
      font-weight: 800;
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.9rem;
    }
    .cart-item-total {
      font-weight: 800;
      color: #d4af37;
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.95rem;
      min-width: 75px;
      text-align: right;
    }
    .cart-item-del {
      background: none;
      border: none;
      color: #64748b;
      cursor: pointer;
      padding: 0.2rem;
    }
    .cart-item-del:hover { color: #ef4444; }

    .cart-footer {
      padding: 1.25rem;
      background: #090e1a;
      border-top: 1px solid #1e293b;
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }
    .cart-total-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
    }
    .cart-total-label {
      font-size: 0.85rem;
      color: #94a3b8;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }
    .cart-total-amount {
      font-size: 1.85rem;
      font-weight: 800;
      color: #d4af37;
      font-family: 'JetBrains Mono', monospace;
    }

    .pay-methods-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 0.5rem;
    }
    .pay-method-btn {
      background: #0f172a;
      border: 1px solid #334155;
      padding: 0.6rem 0.25rem;
      border-radius: 8px;
      color: #94a3b8;
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.35rem;
      text-align: center;
    }
    .pay-method-btn.active {
      background: rgba(212,175,55,0.15);
      border-color: #d4af37;
      color: #d4af37;
    }

    .checkout-actions { display: flex; gap: 0.6rem; }
    .btn-checkout {
      flex: 1;
      background: linear-gradient(135deg, #10b981, #059669);
      color: #fff;
      border: none;
      padding: 0.85rem;
      border-radius: 10px;
      font-size: 1rem;
      font-weight: 800;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      box-shadow: 0 4px 15px rgba(16,185,129,0.3);
      transition: all 0.2s;
    }
    .btn-checkout:hover { filter: brightness(1.1); transform: translateY(-1px); }
    .btn-checkout:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

    /* MODALS */
    .pos-modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.85);
      backdrop-filter: blur(6px);
      z-index: 1000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
    }
    .pos-modal {
      background: #0f172a;
      border: 1px solid #334155;
      border-radius: 18px;
      width: 100%;
      max-width: 620px;
      max-height: 90vh;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      box-shadow: 0 25px 50px -12px rgba(0,0,0,0.7);
    }
    .pos-modal.wide { max-width: 980px; }
    .modal-head {
      padding: 1.15rem 1.5rem;
      border-bottom: 1px solid #1e293b;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .modal-head h3 { font-size: 1.2rem; font-weight: 800; color: #fff; }
    .modal-close {
      background: none;
      border: none;
      color: #94a3b8;
      font-size: 1.4rem;
      cursor: pointer;
    }
    .modal-body { padding: 1.5rem; overflow-y: auto; flex: 1; }
    .modal-foot {
      padding: 1rem 1.5rem;
      border-top: 1px solid #1e293b;
      display: flex;
      justify-content: flex-end;
      gap: 0.75rem;
    }

    /* RESTOCK / INVENTORY ACTION CARDS (Touch-Friendly Large Design) */
    .restock-action-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 0.75rem;
    }
    @media (max-width: 600px) {
      .restock-action-grid { grid-template-columns: 1fr; }
    }
    .restock-action-card {
      display: flex;
      align-items: center;
      gap: 0.85rem;
      padding: 0.95rem 1.15rem;
      background: #1e293b;
      border: 2px solid #334155;
      border-radius: 12px;
      cursor: pointer;
      text-align: left;
      transition: all 0.2s ease;
      color: #e2e8f0;
      position: relative;
      outline: none;
    }
    .restock-action-card:hover {
      background: #334155;
      border-color: rgba(212, 175, 55, 0.6);
      transform: translateY(-1px);
    }
    .restock-action-card.active {
      background: rgba(212, 175, 55, 0.16);
      border-color: #d4af37;
      box-shadow: 0 0 15px rgba(212, 175, 55, 0.25);
    }
    .restock-action-card.active .action-card-title {
      color: #fce079;
    }
    .restock-action-card.disabled {
      opacity: 0.38;
      cursor: not-allowed;
      filter: grayscale(0.8);
    }
    .action-card-icon {
      font-size: 1.65rem;
      line-height: 1;
      flex-shrink: 0;
    }
    .action-card-title {
      font-size: 0.98rem;
      font-weight: 800;
      color: #fff;
      line-height: 1.2;
    }
    .action-card-desc {
      font-size: 0.75rem;
      color: #94a3b8;
      margin-top: 3px;
      line-height: 1.3;
    }

    /* PIN LOCK SCREEN */
    #pinLockOverlay {
      display: flex;
      position: fixed;
      inset: 0;
      background: #060a14;
      z-index: 2000;
      align-items: center;
      justify-content: center;
    }
    .pin-card {
      background: #0f172a;
      border: 1px solid #334155;
      padding: 2.5rem 2rem;
      border-radius: 20px;
      width: 100%;
      max-width: 380px;
      text-align: center;
      box-shadow: 0 20px 40px rgba(0,0,0,0.6);
    }
    .pin-dots {
      display: flex;
      justify-content: center;
      gap: 0.85rem;
      margin: 1.75rem 0;
    }
    .pin-dot {
      width: 16px;
      height: 16px;
      border-radius: 50%;
      border: 2px solid #334155;
      transition: all 0.2s;
    }
    .pin-dot.filled {
      background: #d4af37;
      border-color: #d4af37;
      box-shadow: 0 0 10px #d4af37;
    }
    .pin-pad {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 0.75rem;
    }
    .pin-key {
      background: #1e293b;
      border: 1px solid #334155;
      color: #fff;
      font-size: 1.35rem;
      font-weight: 700;
      padding: 1rem 0;
      border-radius: 12px;
      cursor: pointer;
      transition: background 0.15s;
    }
    .pin-key:active { background: #d4af37; color: #060e1e; }

    /* TABLES */
    .ledger-table-wrap { overflow-x: auto; }
    .ledger-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.85rem;
    }
    .ledger-table th, .ledger-table td {
      padding: 0.65rem 0.75rem;
      border: 1px solid #334155;
      text-align: center;
    }
    .ledger-table th {
      background: #1e293b;
      color: #d4af37;
      font-weight: 700;
      font-size: 0.8rem;
    }
    .ledger-table td:nth-child(2) {
      text-align: left;
      font-weight: 600;
      color: #fff;
    }
    .ledger-table tr:hover { background: rgba(255,255,255,0.03); }
    .ledger-table tfoot td {
      background: #1e293b;
      font-weight: 800;
      color: #d4af37;
    }

    /* CARD CART CONTROLS (+ and - buttons directly on drink cards) */
    .card-cart-controls {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: rgba(212,175,55,0.12);
      border: 1px solid rgba(212,175,55,0.35);
      border-radius: 8px;
      padding: 0.2rem 0.35rem;
      margin-top: 0.5rem;
    }
    .card-qty-btn {
      width: 24px;
      height: 24px;
      border-radius: 6px;
      background: #1e293b;
      border: 1px solid #334155;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.95rem;
      font-weight: 800;
      cursor: pointer;
      line-height: 1;
      transition: all 0.15s;
    }
    .card-qty-btn:hover {
      background: #d4af37;
      color: #060e1e;
      border-color: #d4af37;
    }
    .card-qty-badge {
      font-size: 0.75rem;
      font-weight: 800;
      color: #d4af37;
      font-family: 'JetBrains Mono', monospace;
    }

    /* CARD ADMIN REMOVE ICON */
    .card-admin-del {
      position: absolute;
      top: 6px;
      right: 6px;
      width: 26px;
      height: 26px;
      border-radius: 6px;
      background: rgba(239,68,68,0.15);
      border: 1px solid rgba(239,68,68,0.4);
      color: #ef4444;
      font-size: 0.8rem;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      opacity: 0.8;
      transition: all 0.2s;
      z-index: 2;
    }
    .card-admin-del:hover {
      opacity: 1;
      background: #ef4444;
      color: #fff;
      transform: scale(1.1);
    }

    /* DAILY SHEET REMOVE BUTTON */
    .btn-ledger-del {
      background: rgba(239,68,68,0.12);
      border: 1px solid rgba(239,68,68,0.3);
      color: #ef4444;
      padding: 0.25rem 0.55rem;
      border-radius: 6px;
      font-size: 0.72rem;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.15s;
    }
    .btn-ledger-del:hover {
      background: #ef4444;
      color: #ffffff;
    }

    /* ==============================================================
       LIGHT MODE THEME STYLES
       ============================================================== */
    body[data-theme="light"] {
      background: #f1f5f9;
      color: #1e293b;
    }
    body[data-theme="light"] .pos-header {
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
      box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    }
    body[data-theme="light"] .brand-text h1 {
      color: #0f172a;
    }
    body[data-theme="light"] .brand-text p {
      color: #64748b;
    }
    body[data-theme="light"] .brand-text h1 span.rc-tag {
      background: rgba(184,147,39,0.12);
      color: #b89327;
      border-color: rgba(184,147,39,0.25);
    }
    body[data-theme="light"] .role-badge.staff {
      background: #e0f2fe;
      color: #0369a1;
      border-color: #7dd3fc;
    }
    body[data-theme="light"] .role-badge.admin {
      background: #fef9e7;
      color: #b89327;
      border-color: #d4af37;
      box-shadow: 0 0 10px rgba(212,175,55,0.2);
    }
    body[data-theme="light"] .staff-badge {
      background: #f8fafc;
      border-color: #cbd5e1;
      color: #1e293b;
    }
    body[data-theme="light"] .nav-btn {
      background: #ffffff;
      color: #1e293b;
      border-color: #cbd5e1;
      box-shadow: 0 1px 2px rgba(0,0,0,0.04);
    }
    body[data-theme="light"] .nav-btn:hover {
      background: #f1f5f9;
      color: #0f172a;
      border-color: #94a3b8;
    }
    body[data-theme="light"] .nav-btn.primary {
      background: linear-gradient(135deg, #d4af37, #b89327);
      color: #060e1e;
      border: none;
    }
    body[data-theme="light"] .pos-catalog-pane {
      background: #f8fafc;
      border-right: 1px solid #e2e8f0;
    }
    body[data-theme="light"] .category-pills-bar {
      background: #ffffff;
    }
    body[data-theme="light"] .cat-btn {
      background: #f1f5f9;
      color: #64748b;
      border-color: #e2e8f0;
    }
    body[data-theme="light"] .cat-btn:hover {
      background: #e2e8f0;
      color: #0f172a;
    }
    body[data-theme="light"] .cat-btn.active {
      background: #d4af37;
      color: #060e1e;
      border-color: #d4af37;
    }
    body[data-theme="light"] .cat-btn .badge {
      background: rgba(0,0,0,0.08);
      color: inherit;
    }
    body[data-theme="light"] .catalog-search-row {
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
    }
    body[data-theme="light"] .search-input-wrap input {
      background: #ffffff;
      border-color: #cbd5e1;
      color: #0f172a;
    }
    body[data-theme="light"] .search-input-wrap input:focus {
      border-color: #b89327;
      box-shadow: 0 0 0 3px rgba(212,175,55,0.15);
    }
    body[data-theme="light"] .search-input-wrap svg {
      color: #94a3b8;
    }
    body[data-theme="light"] .product-card {
      background: #ffffff;
      border-color: #e2e8f0;
      box-shadow: 0 2px 6px rgba(0,0,0,0.04);
    }
    body[data-theme="light"] .product-card:hover {
      border-color: #d4af37;
      box-shadow: 0 8px 18px rgba(0,0,0,0.09);
    }
    body[data-theme="light"] .product-title {
      color: #0f172a;
    }
    body[data-theme="light"] .product-price {
      color: #b89327;
    }
    body[data-theme="light"] .product-footer {
      border-top-color: #f1f5f9;
    }
    body[data-theme="light"] .product-stock {
      background: #f1f5f9;
      color: #64748b;
    }
    body[data-theme="light"] .card-qty-btn {
      background: #ffffff;
      border-color: #cbd5e1;
      color: #0f172a;
    }
    body[data-theme="light"] .card-qty-badge {
      color: #b89327;
    }
    body[data-theme="light"] .pos-cart-pane {
      background: #ffffff;
      border-left: 1px solid #e2e8f0;
    }
    body[data-theme="light"] .cart-header {
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
    }
    body[data-theme="light"] .cart-header h2 {
      color: #0f172a;
    }
    body[data-theme="light"] .clear-cart-btn {
      color: #94a3b8;
    }
    body[data-theme="light"] .cart-meta-bar {
      background: #f8fafc;
      border-bottom: 1px solid #e2e8f0;
    }
    body[data-theme="light"] .cart-meta-select {
      background: #ffffff;
      border-color: #cbd5e1;
      color: #0f172a;
    }
    body[data-theme="light"] .cart-item-row {
      background: #f8fafc;
      border-color: #e2e8f0;
    }
    body[data-theme="light"] .cart-item-name {
      color: #0f172a;
    }
    body[data-theme="light"] .cart-item-sub {
      color: #64748b;
    }
    body[data-theme="light"] .qty-btn {
      background: #ffffff;
      border-color: #cbd5e1;
      color: #0f172a;
    }
    body[data-theme="light"] .qty-btn:hover {
      background: #e2e8f0;
    }
    body[data-theme="light"] .qty-val {
      color: #0f172a;
    }
    body[data-theme="light"] .cart-item-total {
      color: #b89327;
    }
    body[data-theme="light"] .cart-footer {
      background: #ffffff;
      border-top: 1px solid #e2e8f0;
    }
    body[data-theme="light"] .cart-total-label {
      color: #64748b;
    }
    body[data-theme="light"] .cart-total-amount {
      color: #b89327;
    }
    body[data-theme="light"] .pay-method-btn {
      background: #f8fafc;
      border-color: #cbd5e1;
      color: #475569;
    }
    body[data-theme="light"] .pay-method-btn.active {
      background: #fef9e7;
      border-color: #b89327;
      color: #b89327;
    }
    body[data-theme="light"] .pos-modal {
      background: #ffffff;
      border-color: #cbd5e1;
      box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
      color: #1e293b;
    }
    body[data-theme="light"] .modal-head {
      background: #f8fafc;
      border-bottom: 1px solid #e2e8f0;
    }
    body[data-theme="light"] .modal-head h3 {
      color: #0f172a;
    }
    body[data-theme="light"] .modal-foot {
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
    }
    body[data-theme="light"] .restock-action-card {
      background: #f8fafc;
      border-color: #cbd5e1;
      color: #1e293b;
    }
    body[data-theme="light"] .restock-action-card:hover {
      background: #f1f5f9;
      border-color: #b45309;
    }
    body[data-theme="light"] .restock-action-card.active {
      background: #fef9c3;
      border-color: #b45309;
    }
    body[data-theme="light"] .restock-action-card.active .action-card-title {
      color: #78350f;
    }
    body[data-theme="light"] .action-card-title {
      color: #0f172a;
    }
    body[data-theme="light"] .action-card-desc {
      color: #64748b;
    }
    body[data-theme="light"] .modal-close {
      color: #64748b;
    }
    body[data-theme="light"] .pin-card {
      background: #ffffff;
      border-color: #cbd5e1;
      box-shadow: 0 20px 40px rgba(0,0,0,0.15);
      color: #0f172a;
    }
    body[data-theme="light"] .pin-card h2 {
      color: #0f172a;
    }
    body[data-theme="light"] .pin-key {
      background: #f1f5f9;
      border-color: #cbd5e1;
      color: #0f172a;
    }
    body[data-theme="light"] .pin-key:hover {
      background: #e2e8f0;
    }
    body[data-theme="light"] .ledger-table th {
      background: #f1f5f9;
      color: #0f172a;
      border-color: #e2e8f0;
    }
    body[data-theme="light"] .ledger-table td {
      border-color: #e2e8f0;
      color: #1e293b;
      background: #ffffff;
    }
    body[data-theme="light"] .ledger-table td:nth-child(2) {
      color: #0f172a;
    }
    body[data-theme="light"] .ledger-table tfoot td {
      background: #f8fafc;
      color: #b89327;
      border-color: #e2e8f0;
    }
    body[data-theme="light"] #pinLockOverlay {
      background: #f1f5f9;
    }

    /* THERMAL RECEIPT & MONTHLY REPORT PRINTING */
    #thermalReceiptArea, #printableMonthlyArea, #thermalShiftSlipArea {
      display: none;
    }

    /* A4 Executive Monthly Audit Statement Styles */
    .kc-audit-sheet {
      background: #ffffff;
      color: #0f172a;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
      font-size: 9.5pt;
      line-height: 1.45;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    .kc-audit-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 16px;
      padding-bottom: 14px;
      border-bottom: 2.5px solid #0284c7;
      margin-bottom: 14px;
    }
    .kc-audit-brand-row {
      display: flex;
      align-items: flex-start;
      gap: 12px;
    }
    .kc-audit-emblem {
      width: 52px;
      height: 52px;
      flex-shrink: 0;
    }
    .kc-audit-kicker {
      font-size: 8pt;
      font-weight: 800;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: #d97706;
      margin-bottom: 2px;
    }
    .kc-audit-title {
      font-size: 16pt;
      font-weight: 800;
      color: #0f172a;
      letter-spacing: -0.02em;
      line-height: 1.15;
    }
    .kc-audit-contact {
      font-size: 8.2pt;
      color: #475569;
      margin-top: 4px;
      line-height: 1.4;
    }
    .kc-audit-badge-box {
      text-align: right;
      flex-shrink: 0;
    }
    .kc-audit-pill {
      display: inline-block;
      background: linear-gradient(135deg, #0284c7, #0ea5e9);
      color: #ffffff;
      font-size: 8pt;
      font-weight: 800;
      padding: 4px 10px;
      border-radius: 6px;
      letter-spacing: 0.06em;
      text-transform: uppercase;
    }
    .kc-audit-meta-lines {
      font-size: 8.2pt;
      color: #475569;
      margin-top: 5px;
      line-height: 1.45;
    }
    .kc-audit-meta-lines strong { color: #0f172a; }
    .kc-audit-banner {
      background: #f0f9ff;
      border: 1px solid #bae6fd;
      border-left: 4px solid #f59e0b;
      border-radius: 0 8px 8px 0;
      padding: 10px 14px;
      margin-bottom: 14px;
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 10px;
      font-size: 8.5pt;
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .kc-audit-banner-label {
      display: block;
      font-size: 7.2pt;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #64748b;
      font-weight: 700;
      margin-bottom: 2px;
    }
    .kc-audit-kpi-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 10px;
      margin-bottom: 14px;
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .kc-audit-kpi {
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      border-top: 3px solid #0284c7;
      border-radius: 8px;
      padding: 10px 12px;
    }
    .kc-audit-kpi.emerald { background: #f0fdf4; border-color: #bbf7d0; border-top-color: #10b981; }
    .kc-audit-kpi.gold { background: #fffbeb; border-color: #fde68a; border-top-color: #f59e0b; }
    .kc-audit-kpi.sky { background: #f0f9ff; border-color: #bae6fd; border-top-color: #0ea5e9; }
    .kc-audit-kpi-lbl {
      font-size: 7.2pt;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #475569;
    }
    .kc-audit-kpi-val {
      font-size: 13.5pt;
      font-weight: 800;
      color: #0f172a;
      font-family: 'JetBrains Mono', monospace;
      margin-top: 3px;
      line-height: 1.2;
    }
    .kc-audit-kpi-sub {
      font-size: 7.5pt;
      color: #64748b;
      margin-top: 2px;
    }
    .kc-audit-sec {
      margin-bottom: 14px;
    }
    .kc-audit-sec-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 9.5pt;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #0284c7;
      border-bottom: 1.5px solid #e2e8f0;
      padding-bottom: 4px;
      margin-bottom: 8px;
      break-after: avoid;
      page-break-after: avoid;
    }
    .kc-audit-sec-sub {
      font-size: 7.8pt;
      font-weight: 600;
      color: #64748b;
      text-transform: none;
      letter-spacing: 0;
    }
    .kc-audit-mix-bar {
      display: flex;
      height: 10px;
      border-radius: 999px;
      overflow: hidden;
      background: #e2e8f0;
      margin-bottom: 9px;
    }
    .kc-audit-channels {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 9px;
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .kc-audit-channel-card {
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      border-radius: 7px;
      padding: 8px 10px;
    }
    .kc-audit-channel-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 8pt;
      font-weight: 700;
      color: #334155;
    }
    .kc-audit-ch-tag {
      font-size: 6.8pt;
      font-weight: 800;
      padding: 1.5px 5px;
      border-radius: 4px;
      text-transform: uppercase;
    }
    .kc-audit-channel-val {
      font-size: 11pt;
      font-weight: 800;
      font-family: 'JetBrains Mono', monospace;
      margin-top: 3px;
    }
    .kc-audit-channel-meta {
      font-size: 7.3pt;
      color: #64748b;
      margin-top: 2px;
    }
    .kc-audit-two-col {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      margin-bottom: 14px;
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .kc-audit-box {
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      padding: 10px 12px;
    }
    .kc-audit-box h4 {
      font-size: 8.5pt;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #0284c7;
      margin-bottom: 7px;
      padding-bottom: 4px;
      border-bottom: 1px solid #e2e8f0;
    }
    .kc-audit-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 8.2pt;
    }
    .kc-audit-table thead {
      display: table-header-group;
    }
    .kc-audit-table tfoot {
      display: table-row-group;
    }
    .kc-audit-table thead th {
      background: #0284c7;
      color: #ffffff;
      font-weight: 700;
      padding: 6px 7px;
      border: 1px solid #0284c7;
      font-size: 7.6pt;
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }
    .kc-audit-table tbody td {
      padding: 5px 7px;
      border: 1px solid #cbd5e1;
      color: #1e293b;
      vertical-align: middle;
    }
    .kc-audit-table tbody tr:nth-child(even) td {
      background: #f8fafc;
    }
    .kc-audit-table tbody tr {
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .kc-audit-table tfoot td {
      background: #e0f2fe;
      color: #0c4a6e;
      font-weight: 800;
      padding: 6.5px 7px;
      border: 1px solid #7dd3fc;
    }
    .kc-audit-signoff {
      border-top: 1.5px solid #cbd5e1;
      padding-top: 14px;
      margin-top: 18px;
      display: grid;
      grid-template-columns: 1fr 1fr 120px;
      gap: 20px;
      align-items: end;
      font-size: 8.5pt;
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .kc-audit-seal {
      display: inline-flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      border: 2px solid #d97706;
      background: #fffbeb;
      border-radius: 50%;
      width: 76px;
      height: 76px;
      color: #b45309;
      font-weight: 800;
      font-size: 7.2pt;
      line-height: 1.2;
      text-align: center;
    }

    @page {
      size: A4 portrait;
      margin: 12mm 12mm 14mm 12mm;
      @bottom-left {
        content: "Kelvin Cameo Resort & Lounge (RC 1513032) • Official Bar Monthly Financial & Stock Audit";
        font-family: 'Plus Jakarta Sans', Arial, sans-serif;
        font-size: 7.5pt;
        color: #64748b;
      }
      @bottom-right {
        content: "Page " counter(page) " of " counter(pages);
        font-family: 'Plus Jakarta Sans', Arial, sans-serif;
        font-size: 7.5pt;
        color: #64748b;
      }
    }

    @media print {
      html, body {
        height: auto !important;
        min-height: 0 !important;
        overflow: visible !important;
        background: #ffffff !important;
        color: #0f172a !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }

      /* Always hide Cameo AI widget, toasts & overlays in print/PDF */
      #kc-cameo-ai-root, .kc-ai-root, .kc-ai-launcher, #posToast {
        display: none !important;
      }

      /* Mode 1: Thermal Receipt */
      body.printing-receipt > *:not(#thermalReceiptArea) {
        display: none !important;
      }
      body.printing-receipt #thermalReceiptArea {
        display: block !important;
        position: static !important;
        width: 80mm;
        margin: 0;
        padding: 4mm;
        font-family: 'JetBrains Mono', monospace;
        font-size: 11px;
        line-height: 1.35;
        color: #000 !important;
        background: #fff !important;
      }

      /* Mode 2: Full Monthly A4 Executive PDF Report */
      body.printing-monthly > *:not(#printableMonthlyArea) {
        display: none !important;
      }
      body.printing-monthly #printableMonthlyArea {
        display: block !important;
        position: static !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: none !important;
        border-radius: 0 !important;
        background: #ffffff !important;
        color: #0f172a !important;
      }

      /* Mode 3: Thermal Shift Handover Slip */
      body.printing-shift > *:not(#thermalShiftSlipArea) {
        display: none !important;
      }
      body.printing-shift #thermalShiftSlipArea {
        display: block !important;
        position: static !important;
        width: 80mm;
        margin: 0;
        padding: 4mm;
        font-family: 'JetBrains Mono', monospace;
        font-size: 11px;
        line-height: 1.35;
        color: #000 !important;
        background: #fff !important;
      }
    }

    .receipt-center { text-align: center; }
    .receipt-row { display: flex; justify-content: space-between; }
    .receipt-divider { border-top: 1px dashed #000; margin: 4px 0; }
    .receipt-double-divider { border-top: 2px solid #000; margin: 5px 0; }

    /* TOAST */
    #posToast {
      position: fixed;
      bottom: 2rem;
      left: 50%;
      transform: translateX(-50%) translateY(100px);
      background: #10b981;
      color: #fff;
      padding: 0.75rem 1.5rem;
      border-radius: 9999px;
      font-weight: 700;
      font-size: 0.9rem;
      box-shadow: 0 10px 25px rgba(0,0,0,0.5);
      z-index: 3000;
      opacity: 0;
      transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }
    #posToast.show { transform: translateX(-50%) translateY(0); opacity: 1; }
    #posToast.error { background: #ef4444; }

    /* UNIVERSAL RESPONSIVE FIT (PHONES -> TABLETS -> DESKTOP) */
    html, body { max-width: 100%; overflow-x: clip; }
    .pos-catalog-pane, .pos-cart-pane, .pos-modal { min-width: 0; }
    .ledger-table-wrap, .table-wrap { max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .pos-modal { width: min(96vw, 620px); max-width: 96vw; max-height: 92dvh; overflow-y: auto; }
    .pos-modal.wide { width: min(96vw, 980px); max-width: 96vw; }
    @media (max-width: 1180px) {
      .pos-cart-pane { width: 350px; }
    }
    @media (max-width: 960px) {
      html, body { height: auto; min-height: 100vh; overflow-x: clip; overflow-y: auto; }
      .pos-header { flex-direction: column; align-items: stretch; padding: 0.75rem 0.9rem; gap: 0.6rem; }
      .pos-top-actions { justify-content: flex-start; flex-wrap: wrap; gap: 0.4rem; }
      .pos-layout { flex-direction: column; overflow: visible; height: auto; padding-bottom: 5.5rem; }
      .pos-catalog-pane { min-height: 48vh; max-height: none; overflow: visible; }
      .pos-cart-pane { width: 100%; border-left: none; border-top: 2px solid #1e293b; max-height: none; }
    }
    @media (max-width: 640px) {
      .drinks-grid, .products-grid, .catalog-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 0.6rem; }
      .cart-meta-bar, .restock-action-grid { grid-template-columns: 1fr !important; }
      .pos-modal { padding: 0; width: 96vw; max-width: 96vw; }
      .pos-modal [style*="grid-template-columns: 1fr 1fr"],
      .pos-modal [style*="grid-template-columns:1fr 1fr"] { grid-template-columns: 1fr !important; }
    }
    @media (max-width: 380px) {
      .drinks-grid, .products-grid, .catalog-grid { grid-template-columns: 1fr !important; }
    }
  </style>
</head>
<body>

  <!-- ==============================================================
       PIN LOCK / LOGIN SCREEN
       ============================================================== -->
  <div id="pinLockOverlay">
    <div class="pin-card">
      <div class="brand-icon" style="margin: 0 auto 1rem; width: 48px; height: 48px;">KC</div>
      <h2 style="font-size: 1.3rem; font-weight:800; color:#fff;">Bar &amp; Lounge POS</h2>
      <p style="font-size:0.8rem; color:#94a3b8; margin-top:0.25rem;">
        Authorized Staff &amp; Management Only &bull; Enter 4-Digit Security PIN
      </p>
      
      <div class="pin-dots" id="pinDots">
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
        <button type="button" class="pin-key" id="pinClearBtn" style="font-size:0.9rem;">CLEAR</button>
        <button type="button" class="pin-key" data-digit="0">0</button>
        <button type="button" class="pin-key" id="pinBackBtn" style="font-size:0.9rem;">⌫</button>
      </div>

      <div style="margin-top: 1.5rem;">
        <a href="<?php echo esc_url($site_home); ?>" style="color:#64748b; font-size:0.8rem; text-decoration:none;">&larr; Return to Kelvin Cameo Main Site</a>
      </div>
    </div>
  </div>

  <!-- ==============================================================
       TOP BAR
       ============================================================== -->
  <header class="pos-header">
    <div class="pos-brand">
      <div class="brand-icon">🍸</div>
      <div class="brand-text">
        <h1>
          Kelvin Cameo Bar &amp; Lounge
          <span class="rc-tag">RC: 1513032</span>
        </h1>
        <p>Beverage Inventory &amp; Thermal POS Terminal</p>
      </div>
    </div>

    <div class="pos-top-actions">
      <!-- Active Role Badge with Quick Unlock -->
      <div class="role-badge staff" id="roleBadgeBtn" title="Click to Switch / Unlock Admin Mode">
        <span id="roleIcon">🛡️</span>
        <span id="roleLabel">Staff (Cashier)</span>
      </div>

      <!-- Staff on duty -->
      <div class="staff-badge" id="staffBadgeBtn" title="Click to change your name on duty">
        <span class="status-dot"></span>
        <span>Staff: <strong id="currentStaffNameDisplay">Bar Staff</strong></span>
      </div>

      <!-- Close / Handover Shift Button (Dedicated to Staff) -->
      <button type="button" class="nav-btn" id="openShiftModalBtn" style="border-color:#10b981; color:#10b981; font-weight:700;">
        <span>🔄 Handover / Close Shift</span>
      </button>

      <!-- Past Shifts History -->
      <button type="button" class="nav-btn" id="openShiftHistoryBtn">
        <span>📜 Shifts History</span>
      </button>

      <!-- Monthly Report Button -->
      <button type="button" class="nav-btn accent" id="openMonthlyReportBtn">
        <span>📊 Monthly Report</span>
      </button>

      <!-- Daily Stock Sheet -->
      <button type="button" class="nav-btn" id="openLedgerBtn">
        <span>📋 Daily Sheet</span>
      </button>

      <!-- Restock / Spoilage Button -->
      <button type="button" class="nav-btn" id="openRestockBtn">
        <span>📦 Restock / Spill</span>
      </button>

      <!-- Orders History -->
      <button type="button" class="nav-btn" id="openOrdersBtn">
        <span>🧾 Orders</span>
      </button>

      <!-- Admin Clear Test Sales Button (Only visible in admin mode) -->
      <button type="button" class="nav-btn" id="adminClearTestBtn" style="display:none; border-color:#ef4444; color:#ef4444; font-weight:700;" title="Clear Test Sales & Prep for Tomorrow">
        <span>🧹 Clear Test Data</span>
      </button>

      <!-- Light / Dark Mode Switcher -->
      <button type="button" class="nav-btn theme-toggle-btn" id="themeToggleBtn" onclick="toggleTheme()" title="Switch Light or Dark Mode">
        <span id="themeToggleIcon">☀️</span>
        <span id="themeToggleText">Light Mode</span>
      </button>

      <!-- Lock Screen -->
      <button type="button" class="nav-btn" id="lockPosBtn" title="Lock POS">
        <span>🔒 Lock</span>
      </button>
    </div>
  </header>

  <!-- ==============================================================
       MAIN WORKSPACE
       ============================================================== -->
  <main class="pos-layout">
    
    <!-- LEFT: CATALOG -->
    <section class="pos-catalog-pane">
      
      <!-- Category Pills -->
      <div class="category-pills-bar" id="categoryBar">
        <button type="button" class="cat-btn active" data-category="all">
          <span>⚡ All Items</span>
          <span class="badge" id="badgeAll">0</span>
        </button>
        <button type="button" class="cat-btn" data-category="wine">
          <span>🍷 Wine &amp; Spirits</span>
          <span class="badge" id="badgeWine">35</span>
        </button>
        <button type="button" class="cat-btn" data-category="beer">
          <span>🍺 Beer &amp; Bitters</span>
          <span class="badge" id="badgeBeer">15</span>
        </button>
        <button type="button" class="cat-btn" data-category="drinks">
          <span>🥤 Drinks &amp; Refreshments</span>
          <span class="badge" id="badgeDrinks">21</span>
        </button>
        <button type="button" class="cat-btn" data-category="games">
          <span>🎱 Games (Shisha, Snooker, TT)</span>
          <span class="badge" id="badgeGames">3</span>
        </button>
      </div>

      <!-- Search Row -->
      <div class="catalog-search-row">
        <div class="search-input-wrap">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
          <input type="text" id="productSearchInput" placeholder="Quick search drink or game (e.g. Shisha, Snooker, Heineken, Hennessy)...">
        </div>
        <button type="button" class="nav-btn primary" id="openAddDrinkModalBtn" style="flex-shrink:0;">
          <span>+ Add Product (Admin)</span>
        </button>
      </div>

      <!-- Products Grid -->
      <div class="products-grid-scroll">
        <div class="products-grid" id="productsGrid">
          <!-- Populated by JavaScript -->
        </div>
      </div>

    </section>

    <!-- RIGHT: CART & CHECKOUT -->
    <aside class="pos-cart-pane">
      
      <div class="cart-header">
        <h2>
          <span>Current Order</span>
          <span class="cart-count-badge" id="cartCountBadge">0</span>
        </h2>
        <button type="button" class="clear-cart-btn" id="clearCartBtn">Clear All</button>
      </div>

      <div class="cart-meta-bar">
        <div>
          <label style="font-size:0.7rem; color:#94a3b8; display:block; margin-bottom:0.25rem;">Location / Table</label>
          <select id="cartTableSelect" class="cart-meta-select">
            <option value="Bar Counter">Bar Counter</option>
            <option value="Poolside Terrace">Poolside Terrace</option>
            <option value="VIP Sports Lounge">VIP Sports Lounge</option>
            <option value="Executive Bush Bar">Executive Bush Bar</option>
            <option value="Banquets Hall">Banquets Hall</option>
            <option value="Table 1">Table 1</option>
            <option value="Table 2">Table 2</option>
            <option value="Table 3">Table 3</option>
            <option value="Table 4">Table 4</option>
            <option value="Table 5">Table 5</option>
            <option value="Hotel Room">Hotel Room Service</option>
          </select>
        </div>
        <div id="roomNumWrapper">
          <label style="font-size:0.7rem; color:#94a3b8; display:block; margin-bottom:0.25rem;">Room # (Optional)</label>
          <input type="text" id="cartRoomInput" class="cart-meta-select" placeholder="e.g. Room 102">
        </div>
      </div>

      <div class="cart-items-scroll" id="cartItemsList">
        <div class="empty-cart-state" id="emptyCartState">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
          <p style="font-weight:700; color:#cbd5e1; margin-bottom:0.25rem;">Cart is empty</p>
          <p style="font-size:0.8rem;">Tap any drink on the left to add to order</p>
        </div>
      </div>

      <div class="cart-footer">
        
        <div class="cart-total-row">
          <div>
            <div class="cart-total-label">Total Amount</div>
            <div style="font-size:0.75rem; color:#94a3b8;">Tax &amp; Service Included</div>
          </div>
          <div class="cart-total-amount" id="cartGrandTotal">₦0</div>
        </div>

        <div>
          <label style="font-size:0.75rem; color:#94a3b8; font-weight:700; display:block; margin-bottom:0.4rem; text-transform:uppercase;">
            Payment Method
          </label>
          <div class="pay-methods-grid" id="payMethodGrid">
            <button type="button" class="pay-method-btn active" data-method="pos">
              <span style="font-size:1.2rem;">💳</span>
              <span>P.O.S (Card)</span>
            </button>
            <button type="button" class="pay-method-btn" data-method="cash">
              <span style="font-size:1.2rem;">💵</span>
              <span>Cash</span>
            </button>
            <button type="button" class="pay-method-btn" data-method="transfer">
              <span style="font-size:1.2rem;">🏦</span>
              <span>Transfer</span>
            </button>
          </div>
        </div>

        <div class="checkout-actions">
          <button type="button" class="btn-checkout" id="checkoutPrintBtn" disabled>
            <span>🖨️ Charge &amp; Print Receipt</span>
          </button>
          <button type="button" class="nav-btn" id="checkoutNoPrintBtn" style="padding:0.85rem;" title="Charge without printing receipt" disabled>
            <span>Charge Only</span>
          </button>
        </div>

      </div>

    </aside>

  </main>

  <!-- ==============================================================
       MODAL: MONTHLY SALES & INVENTORY AUDIT REPORT
       ============================================================== -->
  <div class="pos-modal-overlay" id="monthlyReportModal">
    <div class="pos-modal wide">
      <div class="modal-head">
        <div>
          <h3 style="display:flex; align-items:center; gap:0.5rem;">
            <span>📊 End-of-Month Beverage Audit &amp; Revenue Report</span>
          </h3>
          <p style="font-size:0.8rem; color:#94a3b8; margin-top:0.25rem;">
            Executive Financial &amp; Stock Reconciliation for Kelvin Cameo Resort Bar
          </p>
        </div>
        <button type="button" class="modal-close" onclick="closeModal('monthlyReportModal')">&times;</button>
      </div>

      <div class="modal-body">
        
        <!-- Controls: Select Month & Year -->
        <?php
          $cur_bar_month = (int) current_time('n');
          $cur_bar_year  = (int) current_time('Y');
          $bar_month_names = array(1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December');
        ?>
        <div style="display:flex; gap:1rem; align-items:center; background:#1e293b; padding:1rem; border-radius:12px; margin-bottom:1.5rem; flex-wrap:wrap;">
          <div>
            <label style="font-size:0.75rem; color:#94a3b8; display:block; margin-bottom:0.25rem;">Select Audit Month</label>
            <select id="monthlySelectMonth" class="cart-meta-select" style="padding:0.5rem 1rem;">
              <?php foreach ($bar_month_names as $m_num => $m_lbl): ?>
                <option value="<?php echo $m_num; ?>" <?php selected($cur_bar_month, $m_num); ?>><?php echo esc_html($m_lbl); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label style="font-size:0.75rem; color:#94a3b8; display:block; margin-bottom:0.25rem;">Select Year</label>
            <select id="monthlySelectYear" class="cart-meta-select" style="padding:0.5rem 1rem;">
              <?php for ($y = $cur_bar_year + 1; $y >= 2025; $y--): ?>
                <option value="<?php echo $y; ?>" <?php selected($cur_bar_year, $y); ?>><?php echo $y; ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <div style="margin-top:auto;">
            <button type="button" class="nav-btn primary" id="generateMonthlyBtn">🔄 Refresh Audit</button>
          </div>

          <div style="margin-left:auto; text-align:right;">
            <span style="font-size:0.75rem; color:#94a3b8;">Audited Period:</span>
            <div style="font-size:1.1rem; font-weight:800; color:#d4af37;" id="monthlyPeriodTitle"><?php echo esc_html(current_time('F Y')); ?></div>
          </div>
        </div>

        <!-- KPI Cards -->
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:1rem; margin-bottom:1.5rem;">
          <div style="background:#1e293b; padding:1rem; border-radius:10px; border-left:4px solid #10b981;">
            <div style="font-size:0.75rem; color:#94a3b8;">Total Monthly Revenue</div>
            <div style="font-size:1.4rem; font-weight:800; color:#10b981; font-family:'JetBrains Mono';" id="monthlyTotalRev">₦0</div>
          </div>
          <div style="background:#1e293b; padding:1rem; border-radius:10px; border-left:4px solid #38bdf8;">
            <div style="font-size:0.75rem; color:#94a3b8;">POS Terminal Collections</div>
            <div style="font-size:1.4rem; font-weight:800; color:#38bdf8; font-family:'JetBrains Mono';" id="monthlyPosRev">₦0</div>
          </div>
          <div style="background:#1e293b; padding:1rem; border-radius:10px; border-left:4px solid #f59e0b;">
            <div style="font-size:0.75rem; color:#94a3b8;">Cash Collections</div>
            <div style="font-size:1.4rem; font-weight:800; color:#f59e0b; font-family:'JetBrains Mono';" id="monthlyCashRev">₦0</div>
          </div>
          <div style="background:#1e293b; padding:1rem; border-radius:10px; border-left:4px solid #a855f7;">
            <div style="font-size:0.75rem; color:#94a3b8;">Bank Transfer Collections</div>
            <div style="font-size:1.4rem; font-weight:800; color:#a855f7; font-family:'JetBrains Mono';" id="monthlyTransferRev">₦0</div>
          </div>
          <div style="background:#1e293b; padding:1rem; border-radius:10px; border-left:4px solid #d4af37;">
            <div style="font-size:0.75rem; color:#94a3b8;">Total Bottles/Cans Sold</div>
            <div style="font-size:1.4rem; font-weight:800; color:#d4af37;" id="monthlyTotalBottles">0</div>
          </div>
        </div>

        <!-- Top 5 Highest-Earning Beverages -->
        <div style="background:#1e293b; padding:1rem; border-radius:12px; margin-bottom:1.5rem;">
          <h4 style="font-size:0.95rem; font-weight:800; color:#d4af37; margin-bottom:0.75rem;">
            🏆 Top 5 Highest-Revenue Beverages This Month
          </h4>
          <div id="monthlyTop5Container" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:0.75rem;">
            <!-- Populated dynamically -->
          </div>
        </div>

        <!-- Full Itemized Audit Table -->
        <h4 style="font-size:0.95rem; font-weight:800; color:#fff; margin-bottom:0.75rem;">
          Detailed Monthly Stock Movement &amp; Value Realized
        </h4>
        <div class="ledger-table-wrap">
          <table class="ledger-table" id="monthlyReportTable">
            <thead>
              <tr>
                <th>#</th>
                <th style="text-align:left;">Product</th>
                <th>Category</th>
                <th>Price (₦)</th>
                <th>O/S</th>
                <th>New Stock (N/S)</th>
                <th>Sold (Q/S)</th>
                <th>Breakage</th>
                <th>Closing (C/S)</th>
                <th>Month Revenue (₦)</th>
              </tr>
            </thead>
            <tbody id="monthlyReportTableBody">
              <!-- Populated dynamically -->
            </tbody>
            <tfoot>
              <tr>
                <td colspan="6" style="text-align:right; font-weight:800;">MONTHLY AUDIT TOTAL:</td>
                <td id="monthlyTotalSoldTable" style="font-weight:800; color:#10b981;">0</td>
                <td>-</td>
                <td>-</td>
                <td id="monthlyTotalRevTable" style="font-weight:800; font-family:'JetBrains Mono';">₦0</td>
              </tr>
            </tfoot>
          </table>
        </div>

      </div>

      <div class="modal-foot" style="justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
        <label style="display:inline-flex; align-items:center; gap:0.45rem; font-size:0.82rem; color:#94a3b8; cursor:pointer;">
          <input type="checkbox" id="monthlyPdfHideZero" style="width:16px; height:16px; accent-color:#0ea5e9; cursor:pointer;">
          <span>Hide zero-sale items in PDF printout (compact report)</span>
        </label>
        <div style="display:flex; align-items:center; gap:0.65rem; flex-wrap:wrap;">
          <button type="button" class="nav-btn accent" onclick="printMonthlyReport(true)" style="padding:0.65rem 1.2rem;">
            <span>📄 Save as PDF (A4)</span>
          </button>
          <button type="button" class="btn-checkout" onclick="printMonthlyReport(false)" style="padding:0.65rem 1.25rem; flex:0 0 auto;">
            <span>🖨️ Print A4 Statement</span>
          </button>
          <button type="button" class="nav-btn" onclick="closeModal('monthlyReportModal')">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- ==============================================================
       MODAL: DAILY STOCK SHEET / LEDGER
       ============================================================== -->
  <div class="pos-modal-overlay" id="ledgerModal">
    <div class="pos-modal wide">
      <div class="modal-head">
        <div>
          <h3 style="display:flex; align-items:center; gap:0.5rem;">
            <span>Daily Stock &amp; Sales Ledger</span>
            <span class="rc-tag" id="ledgerDateDisplay">15 October 2026</span>
          </h3>
          <p style="font-size:0.8rem; color:#94a3b8; margin-top:0.25rem;">
            Columns: Products | Prices | O/S (Opening) | N/S (New) | T/S (Total) | Q/S (Sold) | B/C/S (Spill) | C/S (Closing) | Amount
          </p>
        </div>
        <button type="button" class="modal-close" onclick="closeModal('ledgerModal')">&times;</button>
      </div>

      <div class="modal-body">
        
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:1rem; margin-bottom:1.5rem;">
          <div style="background:#1e293b; padding:1rem; border-radius:10px; border-left:4px solid #10b981;">
            <div style="font-size:0.75rem; color:#94a3b8;">Today's Revenue</div>
            <div style="font-size:1.35rem; font-weight:800; color:#d4af37; font-family:'JetBrains Mono';" id="ledgerGrandTotalRev">₦0</div>
          </div>
          <div style="background:#1e293b; padding:1rem; border-radius:10px; border-left:4px solid #38bdf8;">
            <div style="font-size:0.75rem; color:#94a3b8;">P.O.S Terminal</div>
            <div style="font-size:1.35rem; font-weight:800; color:#38bdf8; font-family:'JetBrains Mono';" id="ledgerPosRev">₦0</div>
          </div>
          <div style="background:#1e293b; padding:1rem; border-radius:10px; border-left:4px solid #f59e0b;">
            <div style="font-size:0.75rem; color:#94a3b8;">Cash</div>
            <div style="font-size:1.35rem; font-weight:800; color:#f59e0b; font-family:'JetBrains Mono';" id="ledgerCashRev">₦0</div>
          </div>
          <div style="background:#1e293b; padding:1rem; border-radius:10px; border-left:4px solid #a855f7;">
            <div style="font-size:0.75rem; color:#94a3b8;">Bank Transfer</div>
            <div style="font-size:1.35rem; font-weight:800; color:#a855f7; font-family:'JetBrains Mono';" id="ledgerTransferRev">₦0</div>
          </div>
        </div>

        <div class="ledger-table-wrap">
          <table class="ledger-table" id="ledgerTable">
            <thead>
              <tr>
                <th style="width:40px;">#</th>
                <th style="text-align:left;">Products</th>
                <th>Category</th>
                <th>Prices (₦)</th>
                <th>O/S</th>
                <th>N/S</th>
                <th>T/S</th>
                <th>Q/S</th>
                <th>B/C/S</th>
                <th>C/S</th>
                <th>Amount (₦)</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="ledgerTableBody"></tbody>
            <tfoot>
              <tr>
                <td colspan="7" style="text-align:right; font-weight:800;">TOTALS:</td>
                <td id="ledgerTotalBottlesSold" style="font-weight:800;">0</td>
                <td>-</td>
                <td>-</td>
                <td id="ledgerTotalTableAmount" style="font-weight:800; font-family:'JetBrains Mono';">₦0</td>
                <td>-</td>
              </tr>
            </tfoot>
          </table>
        </div>

      </div>

      <div class="modal-foot">
        <button type="button" class="nav-btn" onclick="printDailyLedger()">🖨️ Print Daily Sheet</button>
        <button type="button" class="nav-btn" id="startNewDayBtn" style="color:#f59e0b;" title="Admin Only: Rolls closing stock into new opening stock">🔄 Close &amp; Roll Over Shift</button>
        <button type="button" class="nav-btn primary" onclick="closeModal('ledgerModal')">Done</button>
      </div>
    </div>
  </div>

  <!-- ==============================================================
       MODAL: RESTOCK / BREAKAGE (Role Sensitive)
       ============================================================== -->
  <div class="pos-modal-overlay" id="restockModal">
    <div class="pos-modal">
      <div class="modal-head">
        <div>
          <h3>Record Restock or Spoilage / Breakage</h3>
          <p style="font-size:0.75rem; color:#94a3b8;">Staff can add new stock. Only Admin can directly edit stock levels.</p>
        </div>
        <button type="button" class="modal-close" onclick="closeModal('restockModal')">&times;</button>
      </div>
      <div class="modal-body">
        
        <form id="restockForm">
          <div style="margin-bottom:1.15rem;">
            <label style="font-size:0.88rem; font-weight:700; color:#cbd5e1; display:block; margin-bottom:0.4rem;">Select Product (Drinks or Games)</label>
            <select id="restockProdSelect" class="cart-meta-select" style="padding:0.75rem 1rem; font-size:0.95rem; font-weight:600; border-radius:10px;" required></select>
          </div>

          <!-- BIG TOUCH-FRIENDLY ACTION TYPE CARDS -->
          <div style="margin-bottom:1.25rem;">
            <label style="font-size:0.88rem; font-weight:700; color:#cbd5e1; display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
              <span>Action Type</span>
              <span id="actionTypeHint" style="font-size:0.78rem; font-weight:700; color:#10b981;">➕ Adding New Stock to Inventory</span>
            </label>
            <input type="hidden" id="restockActionType" value="restock">
            
            <div class="restock-action-grid">
              <!-- 1. Restock -->
              <button type="button" class="restock-action-card active" data-action="restock" onclick="selectRestockAction('restock')">
                <div class="action-card-icon">➕</div>
                <div class="action-card-info">
                  <div class="action-card-title">New Stock In</div>
                  <div class="action-card-desc">Add delivery intake (All Staff)</div>
                </div>
              </button>

              <!-- 2. Breakage / Spoilage -->
              <button type="button" class="restock-action-card" data-action="breakage" onclick="selectRestockAction('breakage')">
                <div class="action-card-icon">⚠️</div>
                <div class="action-card-info">
                  <div class="action-card-title">Breakage / Spoilage</div>
                  <div class="action-card-desc">Log damaged / comp items (All Staff)</div>
                </div>
              </button>

              <!-- 3. Set Exact (Admin) -->
              <button type="button" class="restock-action-card admin-only-card disabled" id="btnActionSetExact" data-action="set_exact" onclick="selectRestockAction('set_exact')">
                <div class="action-card-icon">✏️</div>
                <div class="action-card-info">
                  <div class="action-card-title">Set Exact Stock</div>
                  <div class="action-card-desc">Audit / Reset live count (Admin 👑)</div>
                </div>
              </button>

              <!-- 4. Remove / Deduct (Admin) -->
              <button type="button" class="restock-action-card admin-only-card disabled" id="btnActionRemoveStock" data-action="remove_stock" onclick="selectRestockAction('remove_stock')">
                <div class="action-card-icon">➖</div>
                <div class="action-card-info">
                  <div class="action-card-title">Deduct / Remove Stock</div>
                  <div class="action-card-desc">Minus quantity from shelf (Admin 👑)</div>
                </div>
              </button>
            </div>
          </div>

          <!-- QUANTITY ROW WITH BIG STEPPER BUTTONS -->
          <div style="margin-bottom:1.25rem;">
            <label style="font-size:0.88rem; font-weight:700; color:#cbd5e1; display:block; margin-bottom:0.45rem;">
              Quantity (Units / Bottles / Cans / Games)
            </label>
            <div style="display:flex; align-items:center; gap:0.75rem; max-width:320px;">
              <button type="button" class="qty-btn" style="width:48px; height:48px; font-size:1.6rem; font-weight:800; border-radius:12px; background:#334155; color:#fff;" onclick="stepRestockQty(-1)">-</button>
              <input type="number" id="restockQty" class="cart-meta-select" style="padding:0.75rem; text-align:center; font-size:1.4rem; font-weight:800; border-radius:12px; border:2px solid #334155;" min="1" value="1" required>
              <button type="button" class="qty-btn" style="width:48px; height:48px; font-size:1.6rem; font-weight:800; border-radius:12px; background:#334155; color:#fff;" onclick="stepRestockQty(1)">+</button>
            </div>
          </div>

          <div id="restockStockPreview" style="background:#1e293b; padding:0.75rem 1rem; border-radius:8px; font-size:0.85rem; color:#94a3b8; margin-bottom:1rem;">
            Current Stock: <strong id="previewCurrentStockVal" style="color:#d4af37;">--</strong>
          </div>

          <button type="submit" class="btn-checkout" style="width:100%;">Save Inventory Update</button>
        </form>

        <!-- Admin Only Delete Drink Action -->
        <div id="adminRemoveProductArea" style="margin-top:1.25rem; padding-top:1rem; border-top:1px dashed #334155; display:none;">
          <button type="button" class="nav-btn" style="width:100%; justify-content:center; background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid #ef4444; font-weight:800; padding:0.65rem;" onclick="adminRemoveSelectedProduct()">
            🗑️ Delete / Remove This Drink from Bar Menu (Admin Only)
          </button>
        </div>

      </div>
    </div>
  </div>

  <!-- ==============================================================
       MODAL: ADMIN PRODUCT & PRICE MANAGER
       ============================================================== -->
  <div class="pos-modal-overlay" id="addDrinkModal">
    <div class="pos-modal">
      <div class="modal-head">
        <div>
          <h3>Add New Drink to Bar Menu</h3>
          <span style="font-size:0.75rem; color:#d4af37;">👑 Admin / Manager Privilege</span>
        </div>
        <button type="button" class="modal-close" onclick="closeModal('addDrinkModal')">&times;</button>
      </div>
      <div class="modal-body">
        
        <form id="addDrinkForm">
          <div style="margin-bottom:1rem;">
            <label style="font-size:0.85rem; color:#94a3b8; display:block; margin-bottom:0.35rem;">Drink Name</label>
            <input type="text" id="newDrinkName" class="cart-meta-select" style="padding:0.65rem;" placeholder="e.g. Corona Extra, Glenfiddich 15" required>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem; margin-bottom:1rem;">
            <div>
              <label style="font-size:0.85rem; color:#94a3b8; display:block; margin-bottom:0.35rem;">Category</label>
              <select id="newDrinkCat" class="cart-meta-select" style="padding:0.65rem;" required>
                <option value="wine">Wine &amp; Spirits</option>
                <option value="beer" selected>Beer &amp; Bitters</option>
                <option value="drinks">Drinks &amp; Refreshments</option>
                <option value="games">🎱 Games &amp; Lounge (Shisha, Snooker, TT)</option>
              </select>
            </div>
            <div>
              <label style="font-size:0.85rem; color:#94a3b8; display:block; margin-bottom:0.35rem;">Selling Price (₦)</label>
              <input type="number" id="newDrinkPrice" class="cart-meta-select" style="padding:0.65rem;" placeholder="e.g. 2500" required>
            </div>
          </div>

          <div style="margin-bottom:1.25rem;">
            <label style="font-size:0.85rem; color:#94a3b8; display:block; margin-bottom:0.35rem;">Opening Stock Quantity</label>
            <input type="number" id="newDrinkStock" class="cart-meta-select" style="padding:0.65rem;" min="0" value="12" required>
          </div>

          <button type="submit" class="btn-checkout" style="width:100%;">Add to Inventory</button>
        </form>

      </div>
    </div>
  </div>

  <!-- ==============================================================
       MODAL: ADMIN ROLE UNLOCK
       ============================================================== -->
  <div class="pos-modal-overlay" id="adminUnlockModal">
    <div class="pos-modal" style="max-width:400px; text-align:center;">
      <div class="modal-head">
        <h3 style="width:100%; text-align:center;">👑 Enter Admin Password</h3>
        <button type="button" class="modal-close" onclick="closeModal('adminUnlockModal')">&times;</button>
      </div>
      <div class="modal-body">
        <p style="font-size:0.85rem; color:#94a3b8; margin-bottom:1.25rem;">
          Enter Manager / Admin Security PIN to unlock direct stock editing, price adjustments, and shift close privileges.
        </p>
        <input type="password" id="adminPinInput" class="cart-meta-select" style="padding:0.75rem; text-align:center; font-size:1.5rem; letter-spacing:0.5rem;" maxlength="4" placeholder="••••">
        <button type="button" class="btn-checkout" id="submitAdminUnlockBtn" style="width:100%; margin-top:1rem;">
          Unlock Admin Mode
        </button>
      </div>
    </div>
  </div>

  <!-- ==============================================================
       MODAL: ORDERS HISTORY
       ============================================================== -->
  <div class="pos-modal-overlay" id="ordersModal">
    <div class="pos-modal wide">
      <div class="modal-head">
        <h3>Recent Bar Sales &amp; Receipts</h3>
        <button type="button" class="modal-close" onclick="closeModal('ordersModal')">&times;</button>
      </div>
      <div class="modal-body">
        <div id="ordersListContainer"></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="nav-btn primary" onclick="closeModal('ordersModal')">Close</button>
      </div>
    </div>
  </div>

  <!-- ==============================================================
       MODAL: STAFF SHIFT HANDOVER & CLOSING (Dedicated Per Staff)
       ============================================================== -->
  <div class="pos-modal-overlay" id="shiftModal">
    <div class="pos-modal wide">
      <div class="modal-head">
        <div>
          <h3 style="display:flex; align-items:center; gap:0.5rem;">
            <span>🔄 Close Shift &amp; Handover to Next Attendant</span>
          </h3>
          <p style="font-size:0.8rem; color:#94a3b8; margin-top:0.25rem;">
            Each staff member has their dedicated shift sales report &amp; inventory handover
          </p>
        </div>
        <button type="button" class="modal-close" onclick="closeModal('shiftModal')">&times;</button>
      </div>

      <div class="modal-body">
        
        <!-- Shift Personnel & Time Banner -->
        <div style="background:#1e293b; border:1px solid #334155; border-radius:12px; padding:1.25rem; margin-bottom:1.5rem; display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:1rem;">
          <div>
            <label style="font-size:0.75rem; color:#94a3b8; text-transform:uppercase;">Outgoing Staff (Closing Duty)</label>
            <input type="text" id="shiftOutgoingStaffInput" class="cart-meta-select" style="padding:0.6rem; font-weight:800; font-size:1.1rem; color:#38bdf8;" required>
          </div>
          <div>
            <label style="font-size:0.75rem; color:#94a3b8; text-transform:uppercase;">Shift Started At</label>
            <div style="font-size:1rem; font-weight:700; color:#cbd5e1; padding-top:0.5rem;" id="shiftStartTimeDisplay">--:--</div>
          </div>
          <div>
            <label style="font-size:0.75rem; color:#94a3b8; text-transform:uppercase;">Shift Identifier</label>
            <div style="font-size:1rem; font-weight:800; color:#d4af37; font-family:'JetBrains Mono'; padding-top:0.5rem;" id="shiftCodeDisplay">SHIFT-...</div>
          </div>
        </div>

        <!-- Shift KPI Performance Cards -->
        <h4 style="font-size:0.9rem; font-weight:800; color:#e2e8f0; margin-bottom:0.75rem;">
          💰 Sales Performance For This Shift
        </h4>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap:1rem; margin-bottom:1.5rem;">
          <div style="background:#0f172a; padding:1rem; border-radius:10px; border-left:4px solid #10b981;">
            <div style="font-size:0.75rem; color:#94a3b8;">Shift Total Revenue</div>
            <div style="font-size:1.35rem; font-weight:800; color:#10b981; font-family:'JetBrains Mono';" id="shiftTotalRev">₦0</div>
          </div>
          <div style="background:#0f172a; padding:1rem; border-radius:10px; border-left:4px solid #38bdf8;">
            <div style="font-size:0.75rem; color:#94a3b8;">POS (Card)</div>
            <div style="font-size:1.35rem; font-weight:800; color:#38bdf8; font-family:'JetBrains Mono';" id="shiftPosRev">₦0</div>
          </div>
          <div style="background:#0f172a; padding:1rem; border-radius:10px; border-left:4px solid #f59e0b;">
            <div style="font-size:0.75rem; color:#94a3b8;">Cash Collected</div>
            <div style="font-size:1.35rem; font-weight:800; color:#f59e0b; font-family:'JetBrains Mono';" id="shiftCashRev">₦0</div>
          </div>
          <div style="background:#0f172a; padding:1rem; border-radius:10px; border-left:4px solid #a855f7;">
            <div style="font-size:0.75rem; color:#94a3b8;">Bank Transfer</div>
            <div style="font-size:1.35rem; font-weight:800; color:#a855f7; font-family:'JetBrains Mono';" id="shiftTransferRev">₦0</div>
          </div>
          <div style="background:#0f172a; padding:1rem; border-radius:10px; border-left:4px solid #d4af37;">
            <div style="font-size:0.75rem; color:#94a3b8;">Drinks Sold</div>
            <div style="font-size:1.35rem; font-weight:800; color:#d4af37;" id="shiftTotalBottles">0</div>
          </div>
        </div>

        <!-- Items Sold During Shift Summary -->
        <h4 style="font-size:0.9rem; font-weight:800; color:#e2e8f0; margin-bottom:0.75rem;">
          🍾 Beverages Sold on this Shift
        </h4>
        <div style="background:#0f172a; border:1px solid #334155; border-radius:10px; max-height:160px; overflow-y:auto; margin-bottom:1.5rem; padding:0.5rem 1rem;" id="shiftItemsSoldContainer">
          <p style="color:#64748b; font-size:0.85rem; padding:0.5rem 0;">No sales recorded on this shift yet.</p>
        </div>

        <!-- Handover To Incoming Staff Form -->
        <div style="background:#1e293b; border:1px solid #334155; border-radius:12px; padding:1.25rem;">
          <h4 style="font-size:0.95rem; font-weight:800; color:#10b981; margin-bottom:0.75rem;">
            🤝 Handover to Incoming Staff
          </h4>
          <div style="display:grid; grid-template-columns: 1fr 1fr; gap:1rem; margin-bottom:1rem;">
            <div>
              <label style="font-size:0.8rem; color:#94a3b8; display:block; margin-bottom:0.35rem;">
                Incoming Staff Member (Taking Over Next Shift) <span style="color:#ef4444;">*</span>
              </label>
              <input type="text" id="shiftIncomingStaffInput" class="cart-meta-select" style="padding:0.75rem; font-weight:700; font-size:1rem;" placeholder="e.g. Grace, Sunday, Michael, Blessing" required>
            </div>
            <div>
              <label style="font-size:0.8rem; color:#94a3b8; display:block; margin-bottom:0.35rem;">
                Handover Notes / Cash Balance / Observations
              </label>
              <input type="text" id="shiftNotesInput" class="cart-meta-select" style="padding:0.75rem;" placeholder="e.g. Cash in drawer verified ₦45,000. All crates intact.">
            </div>
          </div>
        </div>

      </div>

      <div class="modal-foot">
        <button type="button" class="btn-checkout" id="submitShiftPrintBtn" style="background:linear-gradient(135deg, #10b981, #059669);">
          <span>🖨️ Print Shift Slip &amp; Handover</span>
        </button>
        <button type="button" class="nav-btn" id="submitShiftNoPrintBtn" style="padding:0.85rem;">
          <span>Handover (Without Print)</span>
        </button>
        <button type="button" class="nav-btn" onclick="closeModal('shiftModal')">Cancel</button>
      </div>
    </div>
  </div>

  <!-- ==============================================================
       MODAL: PAST SHIFTS & HANDOVER HISTORY
       ============================================================== -->
  <div class="pos-modal-overlay" id="shiftHistoryModal">
    <div class="pos-modal wide">
      <div class="modal-head">
        <div>
          <h3>📜 Staff Shifts History &amp; Handover Records</h3>
          <p style="font-size:0.8rem; color:#94a3b8;">Review shift reconciliation and reprint handover slips</p>
        </div>
        <button type="button" class="modal-close" onclick="closeModal('shiftHistoryModal')">&times;</button>
      </div>
      <div class="modal-body">
        <div id="shiftHistoryListContainer"></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="nav-btn primary" onclick="closeModal('shiftHistoryModal')">Close</button>
      </div>
    </div>
  </div>

  <!-- ==============================================================
       PRINT AREA 1: ESC/POS THERMAL RECEIPT (58mm / 80mm)
       ============================================================== -->
  <div id="thermalReceiptArea">
    <div class="receipt-center">
      <div style="font-size:14px; font-weight:bold; letter-spacing:1px;">KELVIN CAMEO RESORT</div>
      <div style="font-size:12px; font-weight:bold;">BAR, LOUNGE &amp; SUITES</div>
      <div style="font-size:10px;">Opp. Suleiman Barau Tech College</div>
      <div style="font-size:10px;">Maje-Minna Rd, Kwamba, Suleja</div>
      <div style="font-size:10px;">RC: 1513032 | Tel: +234 805 555 8197</div>
    </div>

    <div class="receipt-divider"></div>

    <div class="receipt-row">
      <span>RECEIPT:</span>
      <strong id="printReceiptNo">KC-BAR-0001</strong>
    </div>
    <div class="receipt-row">
      <span>DATE:</span>
      <span id="printReceiptDate">15/10/2026 12:00</span>
    </div>
    <div class="receipt-row">
      <span>STAFF ON DUTY:</span>
      <span id="printReceiptStaff">Bar Staff</span>
    </div>
    <div class="receipt-row">
      <span>TABLE/LOCATION:</span>
      <span id="printReceiptTable">Bar Counter</span>
    </div>

    <div class="receipt-double-divider"></div>

    <div class="receipt-row" style="font-weight:bold; font-size:11px;">
      <span style="width:25px;">QTY</span>
      <span style="flex:1; text-align:left; padding-left:4px;">ITEM</span>
      <span style="width:70px; text-align:right;">AMOUNT</span>
    </div>

    <div class="receipt-divider"></div>

    <div id="printReceiptItems"></div>

    <div class="receipt-double-divider"></div>

    <div class="receipt-row" style="font-size:14px; font-weight:bold;">
      <span>TOTAL:</span>
      <span id="printReceiptTotal">₦0</span>
    </div>
    <div class="receipt-row">
      <span>PAYMENT:</span>
      <strong id="printReceiptPayment">P.O.S CARD</strong>
    </div>

    <div class="receipt-divider"></div>

    <div class="receipt-center" style="font-size:10px; margin-top:6px;">
      <div>Thank you for your patronage!</div>
      <div>Visit again &amp; enjoy our hospitality</div>
      <div style="margin-top:4px;">kelvincameo.com</div>
      <div style="margin-top:15px; font-size:8px;">. . . . . . . . . . . . . . . . . . . . .</div>
    </div>
  </div>

  <!-- ==============================================================
       PRINT AREA 2: OFFICIAL A4 MONTHLY AUDIT REPORT & STATEMENT (PDF-READY)
       ============================================================== -->
  <div id="printableMonthlyArea" class="kc-audit-sheet">

    <!-- STATEMENT LETTERHEAD (SKY BLUE + SOLAR GOLD + INLINE KC EMBLEM) -->
    <div class="kc-audit-header">
      <div class="kc-audit-brand-row">
        <svg class="kc-audit-emblem" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Kelvin Cameo Monogram">
          <defs>
            <linearGradient id="barAuditSkyGrad" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="#0284c7" />
              <stop offset="55%" stop-color="#0ea5e9" />
              <stop offset="100%" stop-color="#38bdf8" />
            </linearGradient>
            <linearGradient id="barAuditGoldGrad" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="#fbbf24" />
              <stop offset="100%" stop-color="#f59e0b" />
            </linearGradient>
          </defs>
          <rect x="2" y="2" width="60" height="60" rx="14" fill="url(#barAuditSkyGrad)" />
          <ellipse cx="32" cy="32" rx="25" ry="12" transform="rotate(-24 32 32)" fill="none" stroke="url(#barAuditGoldGrad)" stroke-width="2.4" />
          <circle cx="51" cy="21" r="2.6" fill="#fde68a" />
          <text x="32" y="39" text-anchor="middle" font-family="Plus Jakarta Sans, Arial, sans-serif" font-size="22" font-weight="800" fill="#ffffff" letter-spacing="0.5">KC</text>
        </svg>
        <div>
          <div class="kc-audit-kicker">VIP Sports Bar &amp; Lounge &bull; Official Monthly Financial &amp; Stock Audit</div>
          <div class="kc-audit-title">Kelvin Cameo Resort Hotel &amp; Suites</div>
          <div class="kc-audit-contact">
            CAC Registration: <strong>RC 1513032</strong> &bull; Opp. Suleiman Barau Technical College, Kwamba, Suleja, Niger State<br>
            Bar &amp; Lounge Desk &bull; Web: kelvincameo.com/bar/ &bull; Hotline: +234 805 555 8197
          </div>
        </div>
      </div>
      <div class="kc-audit-badge-box">
        <div class="kc-audit-pill">Monthly Bar Statement</div>
        <div class="kc-audit-meta-lines">
          <div>Ref: <strong id="printAuditRefCode">KC-BAR-STMT</strong></div>
          <div>Generated: <span id="printAuditGeneratedDate">--</span></div>
          <div>Prepared By: <strong id="printAuditStaffName">Bar Attendant</strong></div>
        </div>
      </div>
    </div>

    <!-- PERIOD, TIMELINE & SHIFT METADATA BANNER -->
    <div class="kc-audit-banner">
      <div>
        <span class="kc-audit-banner-label">Statement Period</span>
        <strong id="printAuditPeriodLabel" style="font-size:10pt; color:#0f172a;">--</strong>
      </div>
      <div>
        <span class="kc-audit-banner-label">Date Window Covered</span>
        <strong id="printAuditDateWindowText" style="color:#0f172a;">--</strong>
      </div>
      <div>
        <span class="kc-audit-banner-label">Staff on Shift Roster</span>
        <strong id="printAuditBannerStaffRoster" style="color:#0284c7;">Bar Team</strong>
      </div>
      <div>
        <span class="kc-audit-banner-label">Audit Volume &amp; Status</span>
        <strong id="printAuditTotalOrdersText" style="color:#059669;">0 Orders &bull; 0 Units</strong>
      </div>
    </div>

    <!-- EXECUTIVE FINANCIAL KPI SUMMARY -->
    <div class="kc-audit-kpi-grid">
      <div class="kc-audit-kpi sky">
        <div class="kc-audit-kpi-lbl">Gross Bar Turnover</div>
        <div class="kc-audit-kpi-val" style="color:#0284c7;" id="printAuditTotalRev">₦0</div>
        <div class="kc-audit-kpi-sub">Total Billed Beverage &amp; Games</div>
      </div>

      <div class="kc-audit-kpi emerald">
        <div class="kc-audit-kpi-lbl">Settled Inflow Collected</div>
        <div class="kc-audit-kpi-val" style="color:#059669;" id="printAuditCollectedRev">₦0</div>
        <div class="kc-audit-kpi-sub">POS Card + Cash + Bank Transfer</div>
      </div>

      <div class="kc-audit-kpi">
        <div class="kc-audit-kpi-lbl">Room Charges / Credit</div>
        <div class="kc-audit-kpi-val" style="color:#334155;" id="printAuditRoomChargeRev">₦0</div>
        <div class="kc-audit-kpi-sub">Posted to Guest Room Folios</div>
      </div>

      <div class="kc-audit-kpi gold">
        <div class="kc-audit-kpi-lbl">Units Sold &amp; Avg Ticket</div>
        <div class="kc-audit-kpi-val" style="color:#b45309;" id="printAuditBottlesIndex">0 Units</div>
        <div class="kc-audit-kpi-sub" id="printAuditAvgOrder">Avg: ₦0 / order</div>
      </div>
    </div>

    <!-- PAYMENT CHANNEL INFLOW BREAKDOWN + VISUAL MIX BAR -->
    <div class="kc-audit-sec" style="break-inside:avoid; page-break-inside:avoid;">
      <div class="kc-audit-sec-head">
        <span>1. Revenue Inflow by Payment Channel</span>
        <span class="kc-audit-sec-sub" id="printAuditMixSummary">Channel Distribution</span>
      </div>
      <div class="kc-audit-mix-bar" id="printAuditMixBar">
        <div id="printMixPos" style="background:#0ea5e9; width:0%;"></div>
        <div id="printMixCash" style="background:#f59e0b; width:0%;"></div>
        <div id="printMixTransfer" style="background:#8b5cf6; width:0%;"></div>
        <div id="printMixRoom" style="background:#64748b; width:0%;"></div>
      </div>
      <div id="printAuditPaymentChannelsGrid" class="kc-audit-channels">
        <div class="kc-audit-channel-card">
          <div class="kc-audit-channel-top">
            <span>POS Terminal</span>
            <span class="kc-audit-ch-tag" style="background:#e0f2fe; color:#0369a1;" id="printAuditPosPct">0%</span>
          </div>
          <div class="kc-audit-channel-val" style="color:#0284c7;" id="printAuditPosRev">₦0</div>
          <div class="kc-audit-channel-meta">Card Terminal Settlement</div>
        </div>

        <div class="kc-audit-channel-card">
          <div class="kc-audit-channel-top">
            <span>Cash at Counter</span>
            <span class="kc-audit-ch-tag" style="background:#fef3c7; color:#b45309;" id="printAuditCashPct">0%</span>
          </div>
          <div class="kc-audit-channel-val" style="color:#b45309;" id="printAuditCashRev">₦0</div>
          <div class="kc-audit-channel-meta">Physical Cash Vault Drawer</div>
        </div>

        <div class="kc-audit-channel-card">
          <div class="kc-audit-channel-top">
            <span>Bank Transfer</span>
            <span class="kc-audit-ch-tag" style="background:#f3e8ff; color:#7e22ce;" id="printAuditTransferPct">0%</span>
          </div>
          <div class="kc-audit-channel-val" style="color:#7e22ce;" id="printAuditTransferRev">₦0</div>
          <div class="kc-audit-channel-meta">Zenith Bank (1311320179)</div>
        </div>

        <div class="kc-audit-channel-card">
          <div class="kc-audit-channel-top">
            <span>Room Charge</span>
            <span class="kc-audit-ch-tag" style="background:#f1f5f9; color:#475569;" id="printAuditRoomPct">0%</span>
          </div>
          <div class="kc-audit-channel-val" style="color:#475569;" id="printAuditRoomRev">₦0</div>
          <div class="kc-audit-channel-meta">Settled at Reception Checkout</div>
        </div>
      </div>
    </div>

    <!-- CATEGORY PERFORMANCE & TOP 5 BESTSELLERS -->
    <div class="kc-audit-two-col">
      <div class="kc-audit-box">
        <h4>2. Sales Performance by Category</h4>
        <table class="kc-audit-table">
          <thead>
            <tr>
              <th style="text-align:left;">Category</th>
              <th style="text-align:center;">Units Sold</th>
              <th style="text-align:right;">Revenue (₦)</th>
            </tr>
          </thead>
          <tbody id="printAuditCategoryBody"></tbody>
        </table>
      </div>

      <div class="kc-audit-box">
        <h4>3. Top 5 Revenue-Generating Items</h4>
        <table class="kc-audit-table">
          <thead>
            <tr>
              <th style="width:26px; text-align:center;">#</th>
              <th style="text-align:left;">Item Name</th>
              <th style="text-align:center;">Sold</th>
              <th style="text-align:right;">Revenue (₦)</th>
            </tr>
          </thead>
          <tbody id="printAuditTop5Body"></tbody>
        </table>
      </div>
    </div>

    <!-- STAFF ON SHIFT & BAR ATTENDANT BREAKDOWN -->
    <div class="kc-audit-sec" id="printAuditStaffSection">
      <div class="kc-audit-sec-head">
        <span>4. Staff on Shift &amp; Bar Attendant Duty Breakdown</span>
        <span class="kc-audit-sec-sub" id="printAuditShiftCountLabel">Bar Roster Accountability</span>
      </div>
      <table class="kc-audit-table">
        <thead>
          <tr>
            <th style="text-align:left;">Staff on Shift</th>
            <th style="text-align:center;">Shifts</th>
            <th style="text-align:center;">Orders</th>
            <th style="text-align:center;">Units Sold</th>
            <th style="text-align:right;">Cash (₦)</th>
            <th style="text-align:right;">POS (₦)</th>
            <th style="text-align:right;">Transfer (₦)</th>
            <th style="text-align:right;">Total Collected (₦)</th>
          </tr>
        </thead>
        <tbody id="printAuditStaffTableBody"></tbody>
      </table>
    </div>

    <!-- ITEMIZED STOCK MOVEMENT & VALUE REALIZED TABLE -->
    <div class="kc-audit-sec">
      <div class="kc-audit-sec-head">
        <span>5. Itemized Beverage &amp; Lounge Stock Movement Ledger</span>
        <span class="kc-audit-sec-sub" id="printAuditItemsScopeNote">Full Active Inventory Reconciliation</span>
      </div>
      <table class="kc-audit-table">
        <thead>
          <tr>
            <th style="width:28px; text-align:center;">#</th>
            <th style="text-align:left;">Product Name</th>
            <th style="text-align:center;">Category</th>
            <th style="text-align:right;">Price (₦)</th>
            <th style="text-align:center;">O/S</th>
            <th style="text-align:center;">New</th>
            <th style="text-align:center;">Sold</th>
            <th style="text-align:center;">Break</th>
            <th style="text-align:center;">Closing</th>
            <th style="text-align:right;">Revenue (₦)</th>
          </tr>
        </thead>
        <tbody id="printAuditTableBody"></tbody>
        <tfoot>
          <tr>
            <td colspan="6" style="text-align:right;">TOTAL MONTHLY MOVEMENT &amp; REALIZED TURNOVER:</td>
            <td id="printAuditTotalSold" style="text-align:center; color:#059669;">0</td>
            <td id="printAuditTotalBreakage" style="text-align:center; color:#dc2626;">0</td>
            <td id="printAuditTotalClosing" style="text-align:center; color:#b45309;">0</td>
            <td id="printAuditGrandTotal" style="text-align:right; font-family:'JetBrains Mono', monospace; color:#0284c7;">₦0</td>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- OFFICIAL SIGNATURES & AUDIT CERTIFICATION -->
    <div class="kc-audit-signoff">
      <div>
        <div style="color:#64748b; margin-bottom:26px;">Prepared by Bar Staff / Supervisor:</div>
        <div style="border-bottom:1px solid #0f172a; padding-bottom:2px; font-weight:800; color:#0f172a;" id="printAuditSignStaffName">Bar Attendant</div>
        <div style="color:#64748b; font-size:7.6pt; margin-top:2px;">Bar Operations &amp; Stock Control</div>
      </div>
      <div>
        <div style="color:#64748b; margin-bottom:26px;">Verified by Internal Auditor / Management:</div>
        <div style="border-bottom:1px solid #0f172a; padding-bottom:2px; font-weight:800; color:#0f172a;" id="printAuditSignSupervisorName">Accountant / General Manager</div>
        <div style="color:#64748b; font-size:7.6pt; margin-top:2px;">Finance &amp; Revenue Reconciliation</div>
      </div>
      <div style="text-align:center;">
        <div class="kc-audit-seal">
          <span>KELVIN CAMEO</span>
          <span>RESORT BAR</span>
          <span>RC 1513032</span>
        </div>
        <div style="color:#64748b; font-size:7.3pt; margin-top:3px;">Official Seal</div>
      </div>
    </div>

  </div>

  <!-- ==============================================================
       PRINT AREA 3: THERMAL SHIFT HANDOVER SLIP (58mm / 80mm)
       ============================================================== -->
  <div id="thermalShiftSlipArea">
    <div class="receipt-center">
      <div style="font-size:14px; font-weight:bold; letter-spacing:1px;">KELVIN CAMEO RESORT</div>
      <div style="font-size:12px; font-weight:bold;">BAR, LOUNGE &amp; SUITES</div>
      <div style="font-size:10px;">RC: 1513032 | Suleja, Abuja Corridor</div>
      <div style="font-size:11px; font-weight:bold; margin-top:5px; border-top:1px dashed #000; border-bottom:1px dashed #000; padding:2px 0;">
        *** SHIFT HANDOVER REPORT ***
      </div>
    </div>

    <div class="receipt-row" style="margin-top:6px;">
      <span>SHIFT CODE:</span>
      <strong id="printShiftCode">SHIFT-001</strong>
    </div>
    <div class="receipt-row">
      <span>DATE:</span>
      <span id="printShiftDate">15/10/2026</span>
    </div>
    <div class="receipt-row">
      <span>START:</span>
      <span id="printShiftStartTime">--</span>
    </div>
    <div class="receipt-row">
      <span>END:</span>
      <span id="printShiftEndTime">--</span>
    </div>
    
    <div class="receipt-divider"></div>

    <div class="receipt-row">
      <span>OUTGOING ATTENDANT:</span>
      <strong id="printShiftOutgoing">Sunday</strong>
    </div>
    <div class="receipt-row">
      <span>INCOMING ATTENDANT:</span>
      <strong id="printShiftIncoming">Grace</strong>
    </div>

    <div class="receipt-double-divider"></div>

    <div style="font-size:11px; font-weight:bold; text-align:center; margin-bottom:4px;">
      SHIFT FINANCIAL SUMMARY
    </div>
    <div class="receipt-row">
      <span>POS (CARD):</span>
      <span id="printShiftPos">₦0</span>
    </div>
    <div class="receipt-row">
      <span>CASH:</span>
      <span id="printShiftCash">₦0</span>
    </div>
    <div class="receipt-row">
      <span>TRANSFER:</span>
      <span id="printShiftTransfer">₦0</span>
    </div>
    <div class="receipt-divider"></div>
    <div class="receipt-row" style="font-size:13px; font-weight:bold;">
      <span>TOTAL SHIFT SALES:</span>
      <span id="printShiftTotal">₦0</span>
    </div>
    <div class="receipt-row">
      <span>TOTAL BOTTLES SOLD:</span>
      <strong id="printShiftBottles">0</strong>
    </div>

    <div class="receipt-double-divider"></div>

    <div style="font-size:10px; font-weight:bold; margin-bottom:4px;">BEVERAGES SOLD THIS SHIFT:</div>
    <div id="printShiftItemsList" style="font-size:10px;"></div>

    <div class="receipt-divider"></div>

    <div id="printShiftNotesRow" style="font-size:10px; margin:6px 0;">
      <span>NOTES: </span><span id="printShiftNotes">Handed over cleanly.</span>
    </div>

    <div class="receipt-divider"></div>

    <div style="margin-top:15px; font-size:10px;">
      <div>Outgoing Signature: __________________</div>
      <div style="margin-top:10px;">Incoming Signature: __________________</div>
      <div style="margin-top:10px;">Manager Sign-off:   __________________</div>
    </div>

    <div class="receipt-center" style="font-size:9px; margin-top:12px;">
      <div>Stock handed over &amp; verified</div>
      <div>Kelvin Cameo Automated Bar Accounting</div>
      <div>. . . . . . . . . . . . . . . . . . . . .</div>
    </div>
  </div>

  <div id="posToast">Notification</div>

  <!-- ==============================================================
       POS JAVASCRIPT ENGINE
       ============================================================== -->
  <script>
    const AJAX_URL = '<?php echo esc_url($ajax_url); ?>';
    let sessionToken = sessionStorage.getItem('kc_bar_token') || '';
    let currentRole  = sessionStorage.getItem('kc_bar_role') || 'staff';
    let currentStaff = localStorage.getItem('kc_bar_staff') || 'Bar Staff';

    let products = [];
    let cart = [];
    let currentCategory = 'all';
    let currentPayMethod = 'pos';
    let recentOrders = [];
    let monthlyReportData = null;

    document.addEventListener('DOMContentLoaded', function() {
      initPinPad();
      setupEventListeners();
      
      if (sessionToken) {
        verifySession();
      } else {
        showPinScreen();
      }
    });

    // -------------------------------------------------------------
    // PIN SECURITY SYSTEM
    // -------------------------------------------------------------
    let enteredPin = '';

    function initPinPad() {
      const keys = document.querySelectorAll('.pin-key[data-digit]');
      keys.forEach(k => {
        k.addEventListener('click', () => {
          if (enteredPin.length < 4) {
            enteredPin += k.getAttribute('data-digit');
            updatePinDots();
            if (enteredPin.length === 4) {
              submitPin(enteredPin);
            }
          }
        });
      });

      document.getElementById('pinClearBtn').addEventListener('click', () => {
        enteredPin = '';
        updatePinDots();
      });

      document.getElementById('pinBackBtn').addEventListener('click', () => {
        enteredPin = enteredPin.slice(0, -1);
        updatePinDots();
      });
    }

    function updatePinDots() {
      const dots = document.querySelectorAll('#pinDots .pin-dot');
      dots.forEach((dot, index) => {
        if (index < enteredPin.length) {
          dot.classList.add('filled');
        } else {
          dot.classList.remove('filled');
        }
      });
    }

    function showPinScreen() {
      document.getElementById('pinLockOverlay').style.display = 'flex';
      enteredPin = '';
      updatePinDots();
    }

    function hidePinScreen() {
      document.getElementById('pinLockOverlay').style.display = 'none';
      enteredPin = '';
      updatePinDots();
    }

    function submitPin(pin) {
      const fd = new FormData();
      fd.append('action', 'kc_bar_verify_pin');
      fd.append('pin', pin);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success && res.data.token) {
            sessionToken = res.data.token;
            currentRole  = res.data.role || 'staff';
            sessionStorage.setItem('kc_bar_token', sessionToken);
            sessionStorage.setItem('kc_bar_role', currentRole);
            hidePinScreen();
            updateRoleBadgeUI();
            loadPosData();
            showToast(res.data.message);
          } else {
            showToast(res.data?.message || 'Invalid PIN', true);
            enteredPin = '';
            updatePinDots();
          }
        })
        .catch(() => {
          showToast('Connection error. Try again.', true);
          enteredPin = '';
          updatePinDots();
        });
    }

    function verifySession() {
      hidePinScreen();
      updateRoleBadgeUI();
      loadPosData();
    }

    function updateRoleBadgeUI() {
      const badge = document.getElementById('roleBadgeBtn');
      const icon  = document.getElementById('roleIcon');
      const label = document.getElementById('roleLabel');
      const optSetExact = document.getElementById('optSetExact');
      const optRemoveStock = document.getElementById('optRemoveStock');
      const btnSetExact = document.getElementById('btnActionSetExact');
      const btnRemoveStock = document.getElementById('btnActionRemoveStock');
      const clearBtn = document.getElementById('adminClearTestBtn');
      const adminRemoveArea = document.getElementById('adminRemoveProductArea');
      const restockProdSelect = document.getElementById('restockProdSelect');

      if (currentRole === 'admin') {
        badge.className = 'role-badge admin';
        icon.textContent = '👑';
        label.textContent = 'Admin / Manager';
        badge.title = 'Admin Mode Active (Full Privileges)';
        if (optSetExact) optSetExact.disabled = false;
        if (optRemoveStock) optRemoveStock.disabled = false;
        if (btnSetExact) btnSetExact.classList.remove('disabled');
        if (btnRemoveStock) btnRemoveStock.classList.remove('disabled');
        if (clearBtn) clearBtn.style.display = 'inline-flex';
        if (adminRemoveArea && restockProdSelect && restockProdSelect.value) {
          adminRemoveArea.style.display = 'block';
        }
      } else {
        badge.className = 'role-badge staff';
        icon.textContent = '🛡️';
        label.textContent = 'Staff (Cashier)';
        badge.title = 'Click to enter Admin Password';
        if (optSetExact) optSetExact.disabled = true;
        if (optRemoveStock) optRemoveStock.disabled = true;
        if (btnSetExact) btnSetExact.classList.add('disabled');
        if (btnRemoveStock) btnRemoveStock.classList.add('disabled');
        if (clearBtn) clearBtn.style.display = 'none';
        if (adminRemoveArea) adminRemoveArea.style.display = 'none';

        // Revert any admin-only action back to 'restock'
        const curAction = document.getElementById('restockActionType') ? document.getElementById('restockActionType').value : 'restock';
        if (curAction === 'set_exact' || curAction === 'remove_stock') {
          if (typeof selectRestockAction === 'function') {
            selectRestockAction('restock');
          }
        }
      }

      if (products && products.length > 0) {
        renderProducts();
      }
    }

    function unlockAdminModal() {
      if (currentRole === 'admin') {
        showToast('Admin Mode is already active.');
        return;
      }
      openModal('adminUnlockModal');
      document.getElementById('adminPinInput').value = '';
      document.getElementById('adminPinInput').focus();
    }

    function submitAdminUnlock() {
      const pin = document.getElementById('adminPinInput').value.trim();
      if (!pin) return;

      const fd = new FormData();
      fd.append('action', 'kc_bar_verify_pin');
      fd.append('pin', pin);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success && res.data.role === 'admin') {
            sessionToken = res.data.token;
            currentRole  = 'admin';
            sessionStorage.setItem('kc_bar_token', sessionToken);
            sessionStorage.setItem('kc_bar_role', 'admin');
            updateRoleBadgeUI();
            closeModal('adminUnlockModal');
            showToast('👑 Admin Mode Unlocked! You have full stock editing privileges.');
            loadPosData();
          } else {
            showToast('Incorrect Admin PIN. Please try again.', true);
          }
        });
    }

    // -------------------------------------------------------------
    // DATA LOADING & RENDERING
    // -------------------------------------------------------------
    function loadPosData() {
      const fd = new FormData();
      fd.append('action', 'kc_bar_get_pos_data');
      fd.append('token', sessionToken);
      fd.append('staff_name', currentStaff);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            products = res.data.products || [];
            recentOrders = res.data.recent_orders || [];
            if (res.data.role) {
              currentRole = res.data.role;
              sessionStorage.setItem('kc_bar_role', currentRole);
              updateRoleBadgeUI();
            }
            if (res.data.active_shift) {
              activeShiftData = res.data.active_shift;
              shiftSummaryData = res.data.shift_summary;
              if (activeShiftData.staff_name && activeShiftData.staff_name !== 'Bar Staff' && currentStaff === 'Bar Staff') {
                currentStaff = activeShiftData.staff_name;
                localStorage.setItem('kc_bar_staff', currentStaff);
              }
            }
            updateCategoryBadges();
            renderProducts();
            populateRestockSelect();
            updateStaffDisplay();
          } else {
            showPinScreen();
          }
        })
        .catch(() => {
          showToast('Failed to load products from server.', true);
        });
    }

    function updateCategoryBadges() {
      let wine = 0, beer = 0, drinks = 0, games = 0;
      products.forEach(p => {
        if (p.category === 'wine') wine++;
        else if (p.category === 'beer') beer++;
        else if (p.category === 'drinks') drinks++;
        else if (p.category === 'games') games++;
      });
      document.getElementById('badgeAll').textContent = products.length;
      document.getElementById('badgeWine').textContent = wine;
      document.getElementById('badgeBeer').textContent = beer;
      document.getElementById('badgeDrinks').textContent = drinks;
      const badgeGames = document.getElementById('badgeGames');
      if (badgeGames) badgeGames.textContent = games;
    }

    function renderProducts() {
      const grid = document.getElementById('productsGrid');
      grid.innerHTML = '';

      const query = document.getElementById('productSearchInput').value.trim().toLowerCase();

      const filtered = products.filter(p => {
        const matchesCategory = (currentCategory === 'all' || p.category === currentCategory);
        const matchesQuery = (!query || p.name.toLowerCase().includes(query));
        return matchesCategory && matchesQuery;
      });

      if (filtered.length === 0) {
        grid.innerHTML = `<div style="grid-column: 1 / -1; text-align:center; padding:3rem; color:#64748b;">
          No items found matching "${query}".
        </div>`;
        return;
      }

      filtered.forEach(p => {
        const stock = parseInt(p.current_stock);
        let stockClass = 'ok';
        const unitWord = (p.category === 'games') ? 'avail' : 'in stock';
        let stockText = `${stock} ${unitWord}`;
        let isOutOfStock = false;

        if (stock <= 0) {
          stockClass = 'empty';
          stockText = 'Out of Stock';
          isOutOfStock = true;
        } else if (stock <= 5) {
          stockClass = 'low';
          stockText = `Low: ${stock}`;
        }

        const cartItem = cart.find(i => String(i.id) === String(p.id));
        const inCartQty = cartItem ? cartItem.qty : 0;

        const card = document.createElement('div');
        card.className = `product-card ${isOutOfStock ? 'out-of-stock' : ''}`;

        // Admin trash icon directly on card
        let adminDelHtml = '';
        if (currentRole === 'admin') {
          adminDelHtml = `<button type="button" class="card-admin-del" onclick="event.stopPropagation(); adminRemoveProduct('${p.id}', '${escapeHtml(p.name)}')" title="Admin: Remove ${escapeHtml(p.name)} from bar stock">🗑️</button>`;
        }

        // Direct in-card + / - controls
        let cartControlsHtml = '';
        if (inCartQty > 0) {
          cartControlsHtml = `
            <div class="card-cart-controls" onclick="event.stopPropagation()">
              <button type="button" class="card-qty-btn" onclick="updateCartQty('${p.id}', -1)" title="Reduce qty">-</button>
              <span class="card-qty-badge">${inCartQty} in cart</span>
              <button type="button" class="card-qty-btn" onclick="updateCartQty('${p.id}', 1)" title="Increase qty">+</button>
            </div>
          `;
        }

        let catLabel = p.category;
        if (p.category === 'games') catLabel = '🎱 Games & Lounge';
        else if (p.category === 'wine') catLabel = '🍷 Wine & Spirits';
        else if (p.category === 'beer') catLabel = '🍺 Beer & Bitters';
        else if (p.category === 'drinks') catLabel = '🥤 Refreshments';

        card.innerHTML = `
          ${adminDelHtml}
          <div>
            <div class="prod-cat-tag ${p.category}">${catLabel}</div>
            <div class="product-title">${escapeHtml(p.name)}</div>
          </div>
          <div>
            <div class="product-footer">
              <div class="product-price">₦${formatNaira(p.price)}</div>
              <div class="product-stock ${stockClass}">${stockText}</div>
            </div>
            ${cartControlsHtml}
          </div>
        `;

        if (!isOutOfStock) {
          card.addEventListener('click', () => addToCart(p));
        } else {
          card.addEventListener('click', () => {
            showToast(`${p.name} is out of stock! Restock to sell.`, true);
          });
        }

        grid.appendChild(card);
      });
    }

    // -------------------------------------------------------------
    // CART OPERATIONS
    // -------------------------------------------------------------
    function addToCart(product) {
      const existing = cart.find(item => String(item.id) === String(product.id));
      const stock = parseInt(product.current_stock);

      if (existing) {
        if (existing.qty + 1 > stock) {
          showToast(`Only ${stock} bottles of ${product.name} available in stock!`, true);
          return;
        }
        existing.qty += 1;
      } else {
        if (stock < 1) {
          showToast(`${product.name} is out of stock!`, true);
          return;
        }
        cart.push({
          id: product.id,
          name: product.name,
          category: product.category,
          price: parseFloat(product.price),
          qty: 1
        });
      }

      renderCart();
      renderProducts();
    }

    function updateCartQty(productId, delta) {
      const item = cart.find(i => String(i.id) === String(productId));
      if (!item) return;

      const product = products.find(p => String(p.id) === String(productId));
      const stock = product ? parseInt(product.current_stock) : 999;

      const newQty = item.qty + delta;
      if (newQty <= 0) {
        removeFromCart(productId);
      } else if (newQty > stock) {
        showToast(`Cannot exceed current stock (${stock} bottles of ${item.name})`, true);
      } else {
        item.qty = newQty;
        renderCart();
        renderProducts();
      }
    }

    function removeFromCart(productId) {
      cart = cart.filter(i => String(i.id) !== String(productId));
      renderCart();
      renderProducts();
    }

    function clearCart() {
      cart = [];
      renderCart();
      renderProducts();
    }

    function renderCart() {
      const container = document.getElementById('cartItemsList');
      const emptyState = document.getElementById('emptyCartState');
      const countBadge = document.getElementById('cartCountBadge');
      const grandTotalElem = document.getElementById('cartGrandTotal');
      const checkoutPrintBtn = document.getElementById('checkoutPrintBtn');
      const checkoutNoPrintBtn = document.getElementById('checkoutNoPrintBtn');

      if (cart.length === 0) {
        container.innerHTML = '';
        container.appendChild(emptyState);
        countBadge.textContent = '0';
        grandTotalElem.textContent = '₦0';
        checkoutPrintBtn.disabled = true;
        checkoutNoPrintBtn.disabled = true;
        return;
      }

      container.innerHTML = '';
      let totalAmount = 0;
      let totalQty = 0;

      cart.forEach(item => {
        const itemSubtotal = item.price * item.qty;
        totalAmount += itemSubtotal;
        totalQty += item.qty;

        const row = document.createElement('div');
        row.className = 'cart-item-row';
        row.innerHTML = `
          <div class="cart-item-info">
            <div class="cart-item-name">${escapeHtml(item.name)}</div>
            <div class="cart-item-sub">₦${formatNaira(item.price)} each</div>
          </div>
          <div class="cart-item-qty">
            <button type="button" class="qty-btn" onclick="updateCartQty('${item.id}', -1)" title="Decrease qty">-</button>
            <span class="qty-val">${item.qty}</span>
            <button type="button" class="qty-btn" onclick="updateCartQty('${item.id}', 1)" title="Increase qty">+</button>
          </div>
          <div class="cart-item-total">₦${formatNaira(itemSubtotal)}</div>
          <button type="button" class="cart-item-del" onclick="removeFromCart('${item.id}')" title="Remove item">✕</button>
        `;
        container.appendChild(row);
      });

      countBadge.textContent = totalQty;
      grandTotalElem.textContent = `₦${formatNaira(totalAmount)}`;
      checkoutPrintBtn.disabled = false;
      checkoutNoPrintBtn.disabled = false;
    }

    // -------------------------------------------------------------
    // CHECKOUT & PRINT RECEIPT
    // -------------------------------------------------------------
    function processCheckout(doPrint = true) {
      if (cart.length === 0) return;

      const printBtn = document.getElementById('checkoutPrintBtn');
      const noPrintBtn = document.getElementById('checkoutNoPrintBtn');
      printBtn.disabled = true;
      noPrintBtn.disabled = true;

      const table = document.getElementById('cartTableSelect').value;
      const room  = document.getElementById('cartRoomInput').value.trim();

      const fd = new FormData();
      fd.append('action', 'kc_bar_create_order');
      fd.append('token', sessionToken);
      fd.append('items', JSON.stringify(cart));
      fd.append('payment_method', currentPayMethod);
      fd.append('staff_name', currentStaff);
      fd.append('table_number', table);
      fd.append('room_number', room);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            const orderData = res.data;
            showToast(`Order ${orderData.receipt_no} completed!`);
            
            if (doPrint) {
              prepareThermalReceipt(orderData);
              document.body.className = 'printing-receipt';
              window.print();
              setTimeout(() => { document.body.className = ''; }, 1000);
            }

            clearCart();
            loadPosData();
          } else {
            showToast(res.data?.message || 'Checkout failed.', true);
          }
        })
        .catch(() => {
          showToast('Checkout network error.', true);
        })
        .finally(() => {
          printBtn.disabled = false;
          noPrintBtn.disabled = false;
        });
    }

    function prepareThermalReceipt(order) {
      document.getElementById('printReceiptNo').textContent = order.receipt_no;
      document.getElementById('printReceiptDate').textContent = order.created_at || 'Just Now';
      document.getElementById('printReceiptStaff').textContent = order.staff_name || currentStaff;
      
      let locText = order.table_number || 'Bar Counter';
      if (order.room_number) locText += ` (${order.room_number})`;
      document.getElementById('printReceiptTable').textContent = locText;

      const itemsBox = document.getElementById('printReceiptItems');
      itemsBox.innerHTML = '';

      order.items.forEach(it => {
        const itemRow = document.createElement('div');
        itemRow.className = 'receipt-row';
        itemRow.style.fontSize = '11px';
        itemRow.innerHTML = `
          <span style="width:25px;">${it.qty}x</span>
          <span style="flex:1; text-align:left; padding-left:4px;">${escapeHtml(it.name)}</span>
          <span style="width:70px; text-align:right;">₦${formatNaira(it.subtotal)}</span>
        `;
        itemsBox.appendChild(itemRow);
      });

      document.getElementById('printReceiptTotal').textContent = `₦${formatNaira(order.total_amount)}`;
      
      let payName = 'P.O.S (Card Terminal)';
      if (order.payment_method === 'cash') payName = 'CASH';
      else if (order.payment_method === 'transfer') payName = 'BANK TRANSFER (Zenith)';
      else if (order.payment_method === 'room_charge') payName = 'HOTEL ROOM CHARGE';

      document.getElementById('printReceiptPayment').textContent = payName;
    }

    // -------------------------------------------------------------
    // MONTHLY REPORT AUDIT & PRINT ENGINE
    // -------------------------------------------------------------
    function loadMonthlyReport() {
      const month = document.getElementById('monthlySelectMonth').value;
      const year  = document.getElementById('monthlySelectYear').value;

      const fd = new FormData();
      fd.append('action', 'kc_bar_get_monthly_report');
      fd.append('token', sessionToken);
      fd.append('month', month);
      fd.append('year', year);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            monthlyReportData = res.data;
            renderMonthlyReportUI(monthlyReportData);
            openModal('monthlyReportModal');
          } else {
            showToast(res.data?.message || 'Error generating monthly report', true);
          }
        })
        .catch(() => {
          showToast('Connection error while generating report', true);
        });
    }

    function renderMonthlyReportUI(data) {
      document.getElementById('monthlyPeriodTitle').textContent = data.month_name;
      document.getElementById('monthlyTotalRev').textContent = `₦${formatNaira(data.summary?.total_revenue || 0)}`;
      document.getElementById('monthlyPosRev').textContent = `₦${formatNaira(data.summary?.pos_revenue || 0)}`;
      document.getElementById('monthlyCashRev').textContent = `₦${formatNaira(data.summary?.cash_revenue || 0)}`;
      document.getElementById('monthlyTransferRev').textContent = `₦${formatNaira(data.summary?.transfer_revenue || 0)}`;
      document.getElementById('monthlyTotalBottles').textContent = formatNaira(data.summary?.total_bottles_sold || 0);

      // Top 5 Bestsellers
      const top5Box = document.getElementById('monthlyTop5Container');
      top5Box.innerHTML = '';
      if (data.top_5 && data.top_5.length > 0) {
        data.top_5.forEach((item, idx) => {
          const div = document.createElement('div');
          div.style.background = '#0f172a';
          div.style.border = '1px solid #334155';
          div.style.borderRadius = '8px';
          div.style.padding = '0.75rem';
          div.innerHTML = `
            <div style="font-size:0.75rem; color:#d4af37; font-weight:800;">#${idx + 1} TOP SELLER</div>
            <div style="font-weight:700; color:#fff; font-size:0.9rem; margin:0.25rem 0;">${escapeHtml(item.name)}</div>
            <div style="font-size:0.8rem; color:#94a3b8;">${item.sold_qty} sold &bull; ₦${formatNaira(item.revenue)}</div>
          `;
          top5Box.appendChild(div);
        });
      } else {
        top5Box.innerHTML = '<div style="color:#64748b; font-size:0.85rem;">No sales recorded for this period yet.</div>';
      }

      // Detailed Audit Table
      const tbody = document.getElementById('monthlyReportTableBody');
      tbody.innerHTML = '';
      let totalSold = 0;
      let totalRev = 0;

      data.items.forEach((it, idx) => {
        totalSold += it.sold_qty;
        totalRev  += it.revenue;

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${idx + 1}</td>
          <td>${escapeHtml(it.name)}</td>
          <td style="text-transform:capitalize; font-size:0.75rem;">${it.category}</td>
          <td style="font-family:'JetBrains Mono';">₦${formatNaira(it.price)}</td>
          <td>${it.opening_stock}</td>
          <td>${it.new_stock}</td>
          <td style="color:#10b981; font-weight:800;">${it.sold_qty}</td>
          <td style="color:#ef4444;">${it.breakage}</td>
          <td style="color:#d4af37; font-weight:700;">${it.closing_stock}</td>
          <td style="font-weight:800; font-family:'JetBrains Mono';">${it.revenue > 0 ? '₦' + formatNaira(it.revenue) : '-'}</td>
        `;
        tbody.appendChild(tr);
      });

      document.getElementById('monthlyTotalSoldTable').textContent = totalSold;
      document.getElementById('monthlyTotalRevTable').textContent = `₦${formatNaira(totalRev)}`;
    }

    function printMonthlyReport(isPdfSave = false) {
      if (!monthlyReportData) {
        showToast('Please load a monthly report first.', true);
        return;
      }

      const data = monthlyReportData;
      const nowYear = data.year || new Date().getFullYear();
      const nowMonth = String(data.month || (new Date().getMonth() + 1)).padStart(2, '0');
      const refCode = `KC-BAR-STMT-${nowYear}${nowMonth}-${Math.floor(1000 + Math.random() * 9000)}`;
      const activeStaff = (typeof currentStaff !== 'undefined' && currentStaff) ? currentStaff : 'Bar Staff';

      const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

      setText('printAuditRefCode', refCode);
      setText('printAuditGeneratedDate', data.generated_at || new Date().toLocaleString('en-GB'));
      setText('printAuditPeriodLabel', data.month_name || 'Current Month');
      setText('printAuditDateWindowText', `${data.start_date || '01'} – ${data.end_date || 'End of Month'}`);

      // Staff names on duty
      let staffNamesList = [];
      if (data.staff_summary && data.staff_summary.length > 0) {
        staffNamesList = data.staff_summary.map(s => s.staff_name).filter(Boolean);
      }
      if (activeStaff && !staffNamesList.includes(activeStaff)) {
        staffNamesList.unshift(activeStaff);
      }
      const staffRosterString = staffNamesList.length > 0 ? staffNamesList.join(', ') : 'Bar Team On Duty';

      setText('printAuditStaffName', activeStaff);
      setText('printAuditBannerStaffRoster', staffRosterString);
      setText('printAuditSignStaffName', activeStaff);

      const totalOrders = Number(data.summary?.total_orders || 0);
      const totalBottles = Number(data.summary?.total_bottles_sold || 0);
      const totalRev = Number(data.summary?.total_revenue || 0);
      const posRev = Number(data.summary?.pos_revenue || 0);
      const cashRev = Number(data.summary?.cash_revenue || 0);
      const transferRev = Number(data.summary?.transfer_revenue || 0);
      const roomRev = Number(data.summary?.room_revenue || 0);
      const collectedRev = posRev + cashRev + transferRev;

      setText('printAuditTotalOrdersText', `${formatNaira(totalOrders)} Orders • ${formatNaira(totalBottles)} Units • VERIFIED`);

      // Executive Financial KPI Cards
      setText('printAuditTotalRev', `₦${formatNaira(totalRev)}`);
      setText('printAuditCollectedRev', `₦${formatNaira(collectedRev)}`);
      setText('printAuditRoomChargeRev', `₦${formatNaira(roomRev)}`);
      setText('printAuditBottlesIndex', `${formatNaira(totalBottles)} Units`);
      const avgOrder = totalOrders > 0 ? Math.round(totalRev / totalOrders) : 0;
      setText('printAuditAvgOrder', `Avg: ₦${formatNaira(avgOrder)} / order`);

      // Payment Channels + Mix Bar
      const pctOf = (val) => totalRev > 0 ? Math.round((val / totalRev) * 100) : 0;
      const posPct = pctOf(posRev);
      const cashPct = pctOf(cashRev);
      const transferPct = pctOf(transferRev);
      const roomPct = pctOf(roomRev);

      setText('printAuditPosRev', `₦${formatNaira(posRev)}`);
      setText('printAuditCashRev', `₦${formatNaira(cashRev)}`);
      setText('printAuditTransferRev', `₦${formatNaira(transferRev)}`);
      setText('printAuditRoomRev', `₦${formatNaira(roomRev)}`);

      setText('printAuditPosPct', `${posPct}%`);
      setText('printAuditCashPct', `${cashPct}%`);
      setText('printAuditTransferPct', `${transferPct}%`);
      setText('printAuditRoomPct', `${roomPct}%`);

      const setW = (id, pct) => { const el = document.getElementById(id); if (el) el.style.width = `${pct}%`; };
      setW('printMixPos', posPct);
      setW('printMixCash', cashPct);
      setW('printMixTransfer', transferPct);
      setW('printMixRoom', roomPct);
      setText('printAuditMixSummary', totalRev > 0 ? `POS ${posPct}% • Cash ${cashPct}% • Transfer ${transferPct}% • Room ${roomPct}%` : 'No settled transactions in period');

      // Category Performance Table
      const catBody = document.getElementById('printAuditCategoryBody');
      if (catBody) {
        const catMap = [
          { key: 'wine',   label: 'Wine & Spirits' },
          { key: 'beer',   label: 'Beer & Bitters' },
          { key: 'drinks', label: 'Soft Drinks & Refreshments' },
          { key: 'games',  label: 'Games & Lounge (Shisha/Snooker/TT)' },
        ];
        const catQty = data.category_qty || {};
        const catRev = data.category_rev || {};
        catBody.innerHTML = catMap.map(c => {
          const q = Number(catQty[c.key] || 0);
          const r = Number(catRev[c.key] || 0);
          return `
            <tr>
              <td style="font-weight:700;">${c.label}</td>
              <td style="text-align:center; font-weight:700; color:#059669;">${formatNaira(q)}</td>
              <td style="text-align:right; font-weight:800; font-family:'JetBrains Mono', monospace;">₦${formatNaira(r)}</td>
            </tr>
          `;
        }).join('');
      }

      // Top 5 Bestsellers Table
      const top5Body = document.getElementById('printAuditTop5Body');
      if (top5Body) {
        const topList = (data.top_5 || []).filter(item => Number(item.revenue || 0) > 0 || Number(item.sold_qty || 0) > 0);
        if (topList.length > 0) {
          top5Body.innerHTML = topList.map((item, i) => `
            <tr>
              <td style="text-align:center; font-weight:800; color:#d97706;">#${i + 1}</td>
              <td style="font-weight:700;">${escapeHtml(item.name)}</td>
              <td style="text-align:center; font-weight:700; color:#059669;">${formatNaira(item.sold_qty || 0)}</td>
              <td style="text-align:right; font-weight:800; font-family:'JetBrains Mono', monospace;">₦${formatNaira(item.revenue || 0)}</td>
            </tr>
          `).join('');
        } else {
          top5Body.innerHTML = `<tr><td colspan="4" style="text-align:center; color:#64748b; padding:10px;">No beverage sales recorded for this period yet.</td></tr>`;
        }
      }

      // Staff on Shift Table
      const staffTbody = document.getElementById('printAuditStaffTableBody');
      if (staffTbody) {
        staffTbody.innerHTML = '';
        const staffRows = (data.staff_summary && data.staff_summary.length > 0)
          ? data.staff_summary
          : [{
              staff_name: activeStaff,
              shifts_count: 1,
              total_orders: totalOrders,
              total_bottles: totalBottles,
              cash_revenue: cashRev,
              pos_revenue: posRev,
              transfer_revenue: transferRev,
              total_revenue: totalRev,
            }];

        setText('printAuditShiftCountLabel', `${staffRows.length} Active Attendant${staffRows.length === 1 ? '' : 's'}`);
        staffRows.forEach(st => {
          const tr = document.createElement('tr');
          tr.innerHTML = `
            <td style="font-weight:700;">${escapeHtml(st.staff_name || activeStaff)}</td>
            <td style="text-align:center;">${st.shifts_count || 1}</td>
            <td style="text-align:center;">${formatNaira(st.total_orders || 0)}</td>
            <td style="text-align:center; font-weight:700; color:#059669;">${formatNaira(st.total_bottles || 0)}</td>
            <td style="text-align:right; font-family:'JetBrains Mono', monospace;">₦${formatNaira(st.cash_revenue || 0)}</td>
            <td style="text-align:right; font-family:'JetBrains Mono', monospace;">₦${formatNaira(st.pos_revenue || 0)}</td>
            <td style="text-align:right; font-family:'JetBrains Mono', monospace;">₦${formatNaira(st.transfer_revenue || 0)}</td>
            <td style="text-align:right; font-weight:800; color:#059669; font-family:'JetBrains Mono', monospace;">₦${formatNaira(st.total_revenue || 0)}</td>
          `;
          staffTbody.appendChild(tr);
        });
      }

      // Itemized Stock Movement Table
      const hideZero = !!(document.getElementById('monthlyPdfHideZero') && document.getElementById('monthlyPdfHideZero').checked);
      const rawItems = data.items || [];
      const itemsToPrint = hideZero
        ? rawItems.filter(it => Number(it.sold_qty || 0) > 0 || Number(it.new_stock || 0) > 0 || Number(it.breakage || 0) > 0)
        : rawItems;

      setText(
        'printAuditItemsScopeNote',
        hideZero
          ? `Compact View: ${itemsToPrint.length} Active Movement Items (of ${rawItems.length} total)`
          : `Full Inventory Audit: ${itemsToPrint.length} Active Bar & Lounge Items`
      );

      const printTbody = document.getElementById('printAuditTableBody');
      if (printTbody) {
        printTbody.innerHTML = '';
        let calcSold = 0;
        let calcBreak = 0;
        let calcClosing = 0;
        let calcRev = 0;

        if (itemsToPrint.length === 0) {
          printTbody.innerHTML = `<tr><td colspan="10" style="text-align:center; color:#64748b; padding:12px;">No stock movement recorded for the selected period.</td></tr>`;
        } else {
          itemsToPrint.forEach((it, idx) => {
            const sold = Number(it.sold_qty || 0);
            const brk  = Number(it.breakage || 0);
            const cls  = Number(it.closing_stock || 0);
            const rev  = Number(it.revenue || 0);
            calcSold += sold;
            calcBreak += brk;
            calcClosing += cls;
            calcRev += rev;

            const tr = document.createElement('tr');
            tr.innerHTML = `
              <td style="text-align:center; color:#64748b;">${idx + 1}</td>
              <td style="font-weight:700; color:#0f172a;">${escapeHtml(it.name)}</td>
              <td style="text-align:center; text-transform:capitalize; color:#475569;">${escapeHtml(it.category)}</td>
              <td style="text-align:right; font-family:'JetBrains Mono', monospace;">₦${formatNaira(it.price)}</td>
              <td style="text-align:center;">${it.opening_stock}</td>
              <td style="text-align:center;">${it.new_stock}</td>
              <td style="text-align:center; font-weight:800; color:${sold > 0 ? '#059669' : '#94a3b8'};">${sold}</td>
              <td style="text-align:center; color:${brk > 0 ? '#dc2626' : '#94a3b8'}; font-weight:${brk > 0 ? '700' : '400'};">${brk}</td>
              <td style="text-align:center; font-weight:700; color:#b45309;">${cls}</td>
              <td style="text-align:right; font-weight:800; font-family:'JetBrains Mono', monospace; color:${rev > 0 ? '#0f172a' : '#94a3b8'};">${rev > 0 ? '₦' + formatNaira(rev) : '—'}</td>
            `;
            printTbody.appendChild(tr);
          });
        }

        setText('printAuditTotalSold', formatNaira(calcSold));
        setText('printAuditTotalBreakage', formatNaira(calcBreak));
        setText('printAuditTotalClosing', formatNaira(calcClosing));
        setText('printAuditGrandTotal', `₦${formatNaira(calcRev)}`);
      }

      // Set clean PDF filename via document.title so "Save as PDF" defaults to a descriptive name
      const prevTitle = document.title;
      const safeMonthSlug = String(data.month_name || `${nowYear}-${nowMonth}`).replace(/[^a-zA-Z0-9]+/g, '-');
      document.title = `Kelvin-Cameo-Bar-Monthly-Report-${safeMonthSlug}`;

      if (isPdfSave) {
        showToast('Choose "Save as PDF" as the destination in the print dialog.');
      }

      document.body.classList.add('printing-monthly');

      const cleanupPrint = () => {
        document.body.classList.remove('printing-monthly');
        document.title = prevTitle;
        window.removeEventListener('afterprint', cleanupPrint);
      };
      window.addEventListener('afterprint', cleanupPrint);

      setTimeout(() => {
        window.print();
        setTimeout(cleanupPrint, 1500);
      }, 120);
    }

    // -------------------------------------------------------------
    // DAILY STOCK SHEET / LEDGER
    // -------------------------------------------------------------
    function loadDailyLedger() {
      const fd = new FormData();
      fd.append('action', 'kc_bar_get_daily_sheet');
      fd.append('token', sessionToken);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            const data = res.data;
            document.getElementById('ledgerDateDisplay').textContent = data.date;
            document.getElementById('ledgerGrandTotalRev').textContent = `₦${formatNaira(data.payment_totals?.grand_total || data.grand_total_amount)}`;
            document.getElementById('ledgerPosRev').textContent = `₦${formatNaira(data.payment_totals?.pos_total || 0)}`;
            document.getElementById('ledgerCashRev').textContent = `₦${formatNaira(data.payment_totals?.cash_total || 0)}`;
            document.getElementById('ledgerTransferRev').textContent = `₦${formatNaira(data.payment_totals?.transfer_total || 0)}`;

            const tbody = document.getElementById('ledgerTableBody');
            tbody.innerHTML = '';

            let counter = 1;
            data.rows.forEach(r => {
              const tr = document.createElement('tr');
              const actionBtn = (currentRole === 'admin')
                ? `<button type="button" class="btn-ledger-del" onclick="adminRemoveProduct('${r.id}', '${escapeHtml(r.name)}')" title="Admin: Remove this stock item">🗑️ Remove</button>`
                : `<span style="color:#64748b;">-</span>`;

              tr.innerHTML = `
                <td>${counter++}</td>
                <td>${escapeHtml(r.name)}</td>
                <td style="text-transform:capitalize; font-size:0.75rem;">${r.category}</td>
                <td style="font-family:'JetBrains Mono';">₦${formatNaira(r.price)}</td>
                <td><strong>${r.os}</strong></td>
                <td>${r.ns}</td>
                <td><strong>${r.ts}</strong></td>
                <td style="color:#10b981; font-weight:800;">${r.qs}</td>
                <td style="color:#ef4444;">${r.bcs}</td>
                <td><strong style="color:#d4af37;">${r.cs}</strong></td>
                <td style="font-weight:700; font-family:'JetBrains Mono';">${r.amount > 0 ? '₦' + formatNaira(r.amount) : '-'}</td>
                <td>${actionBtn}</td>
              `;
              tbody.appendChild(tr);
            });

            document.getElementById('ledgerTotalBottlesSold').textContent = data.total_bottles_sold;
            document.getElementById('ledgerTotalTableAmount').textContent = `₦${formatNaira(data.grand_total_amount)}`;

            openModal('ledgerModal');
          }
        })
        .catch(() => {
          showToast('Failed to load ledger sheet.', true);
        });
    }

    function printDailyLedger() {
      window.print();
    }

    function resetDayShift() {
      if (currentRole !== 'admin') {
        showToast('Admin privilege required to close/reset shift.', true);
        unlockAdminModal();
        return;
      }

      if (!confirm('Start New Day / Shift? This will carry over all current Closing Stocks as the new Opening Stocks, and reset Sold counts to 0.')) {
        return;
      }

      const fd = new FormData();
      fd.append('action', 'kc_bar_reset_day');
      fd.append('token', sessionToken);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            showToast(res.data.message);
            closeModal('ledgerModal');
            loadPosData();
          } else {
            showToast(res.data?.message || 'Error resetting day', true);
          }
        });
    }

    // -------------------------------------------------------------
    // RESTOCK & INVENTORY UPDATES (Role Checked)
    // -------------------------------------------------------------
    function selectRestockAction(action) {
      if ((action === 'set_exact' || action === 'remove_stock') && currentRole !== 'admin') {
        showToast('Admin password (1122) required for direct stock editing/removal.', true);
        unlockAdminModal();
        return;
      }

      const input = document.getElementById('restockActionType');
      if (input) input.value = action;

      // Update card visual states
      document.querySelectorAll('.restock-action-card').forEach(card => {
        if (card.dataset.action === action) {
          card.classList.add('active');
        } else {
          card.classList.remove('active');
        }
      });

      // Update hint text and color
      const hint = document.getElementById('actionTypeHint');
      if (hint) {
        if (action === 'restock') {
          hint.textContent = '➕ Adding New Stock to Inventory';
          hint.style.color = '#10b981';
        } else if (action === 'breakage') {
          hint.textContent = '⚠️ Recording Damaged / Complimentary / Spoilage';
          hint.style.color = '#f59e0b';
        } else if (action === 'set_exact') {
          hint.textContent = '✏️ Setting Exact Current Stock Level (Admin)';
          hint.style.color = '#38bdf8';
        } else if (action === 'remove_stock') {
          hint.textContent = '➖ Deducting Stock Quantity from Inventory (Admin)';
          hint.style.color = '#ef4444';
        }
      }
    }

    function openRestockModal(preselectedProductId = null) {
      selectRestockAction('restock');
      document.getElementById('restockQty').value = 1;
      const select = document.getElementById('restockProdSelect');
      if (preselectedProductId && select) {
        select.value = preselectedProductId;
      }
      if (select && select.onchange) {
        select.onchange();
      }
      openModal('restockModal');
    }

    function stepRestockQty(delta) {
      const inp = document.getElementById('restockQty');
      if (!inp) return;
      let val = (parseInt(inp.value) || 1) + delta;
      if (val < 1) val = 1;
      inp.value = val;
    }

    function populateRestockSelect() {
      const select = document.getElementById('restockProdSelect');
      const currentVal = select.value;
      select.innerHTML = '<option value="">-- Choose Item (Drink or Game) --</option>';
      products.forEach(p => {
        const opt = document.createElement('option');
        opt.value = p.id;
        const unitLabel = (p.category === 'games') ? 'units' : 'bottles/cans';
        opt.textContent = `${p.name} (${p.category.toUpperCase()} - Current: ${p.current_stock} ${unitLabel})`;
        select.appendChild(opt);
      });

      if (currentVal) select.value = currentVal;

      select.onchange = () => {
        const pId = select.value;
        const prod = products.find(p => String(p.id) === String(pId));
        const unitLabel = (prod && prod.category === 'games') ? 'units' : 'bottles';
        document.getElementById('previewCurrentStockVal').textContent = prod ? `${prod.current_stock} ${unitLabel}` : '--';
        
        const removeArea = document.getElementById('adminRemoveProductArea');
        if (removeArea) {
          removeArea.style.display = (currentRole === 'admin' && pId) ? 'block' : 'none';
        }
      };
    }

    function handleRestockSubmit(e) {
      e.preventDefault();
      const pId  = document.getElementById('restockProdSelect').value;
      const type = document.getElementById('restockActionType').value;
      const qty  = document.getElementById('restockQty').value;

      if (!pId) {
        showToast('Please select a beverage.', true);
        return;
      }

      // Check role if action is set_exact or remove_stock
      if ((type === 'set_exact' || type === 'remove_stock') && currentRole !== 'admin') {
        showToast('Only Admin can edit or remove stock! Staff can only add new stock (N/S).', true);
        unlockAdminModal();
        return;
      }

      const fd = new FormData();
      fd.append('action', 'kc_bar_update_stock');
      fd.append('token', sessionToken);
      fd.append('product_id', pId);
      fd.append('action_type', type);
      fd.append('qty', qty);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            showToast(res.data.message);
            closeModal('restockModal');
            loadPosData();
          } else {
            showToast(res.data?.message || 'Error updating stock.', true);
            if (res.data?.require_admin) {
              unlockAdminModal();
            }
          }
        });
    }

    function adminRemoveSelectedProduct() {
      const pId = document.getElementById('restockProdSelect').value;
      if (!pId) {
        showToast('Please select a beverage to remove.', true);
        return;
      }
      const prod = products.find(p => String(p.id) === String(pId));
      const name = prod ? prod.name : 'this beverage';
      adminRemoveProduct(pId, name);
    }

    function adminRemoveProduct(productId, productName) {
      if (currentRole !== 'admin') {
        showToast('Admin privilege required to remove a product from inventory.', true);
        unlockAdminModal();
        return;
      }

      if (!confirm(`Are you sure you want to remove "${productName}" from the bar stock & POS menu?`)) {
        return;
      }

      const fd = new FormData();
      fd.append('action', 'kc_bar_delete_product');
      fd.append('token', sessionToken);
      fd.append('product_id', productId);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            showToast(res.data.message);
            closeModal('restockModal');
            // Remove from cart if present
            removeFromCart(productId);
            loadPosData();
            // If daily ledger is open, reload it
            const ledgerModal = document.getElementById('ledgerModal');
            if (ledgerModal && ledgerModal.style.display === 'flex') {
              loadDailyLedger();
            }
          } else {
            showToast(res.data?.message || 'Error removing product.', true);
          }
        })
        .catch(() => {
          showToast('Network error while removing product.', true);
        });
    }

    // -------------------------------------------------------------
    // ORDERS HISTORY
    // -------------------------------------------------------------
    function renderOrdersHistory() {
      const box = document.getElementById('ordersListContainer');
      box.innerHTML = '';

      if (recentOrders.length === 0) {
        box.innerHTML = '<div style="text-align:center; padding:2rem; color:#64748b;">No completed orders recorded today.</div>';
        openModal('ordersModal');
        return;
      }

      recentOrders.forEach(ord => {
        const row = document.createElement('div');
        row.style.background = '#1e293b';
        row.style.border = '1px solid #334155';
        row.style.borderRadius = '10px';
        row.style.padding = '1rem';
        row.style.marginBottom = '0.75rem';
        row.style.display = 'flex';
        row.style.justifyContent = 'space-between';
        row.style.alignItems = 'center';

        let itemsSummary = ord.items.map(i => `${i.qty}x ${i.name}`).join(', ');

        row.innerHTML = `
          <div>
            <div style="font-weight:800; color:#fff; font-size:1rem; display:flex; align-items:center; gap:0.5rem;">
              <span>${ord.receipt_no}</span>
              <span style="font-size:0.75rem; background:#0f172a; padding:0.2rem 0.5rem; border-radius:4px; color:#d4af37;">${ord.payment_method.toUpperCase()}</span>
            </div>
            <div style="font-size:0.8rem; color:#94a3b8; margin:0.25rem 0;">
              Staff: ${escapeHtml(ord.staff_name)} &bull; Location: ${escapeHtml(ord.table_number || 'Bar')} &bull; ${ord.created_at}
            </div>
            <div style="font-size:0.85rem; color:#cbd5e1;">${escapeHtml(itemsSummary)}</div>
          </div>
          <div style="text-align:right;">
            <div style="font-size:1.25rem; font-weight:800; color:#d4af37; font-family:'JetBrains Mono'; margin-bottom:0.5rem;">
              ₦${formatNaira(ord.total_amount)}
            </div>
            <button type="button" class="nav-btn primary" onclick="reprintOrder(${ord.id})">🖨️ Re-Print</button>
          </div>
        `;
        box.appendChild(row);
      });

      openModal('ordersModal');
    }

    function reprintOrder(orderId) {
      const ord = recentOrders.find(o => o.id == orderId);
      if (!ord) return;

      prepareThermalReceipt(ord);
      document.body.className = 'printing-receipt';
      window.print();
      setTimeout(() => { document.body.className = ''; }, 1000);
    }

    // -------------------------------------------------------------
    // STAFF SHIFT HANDOVER & RECONCILIATION
    // -------------------------------------------------------------
    function openShiftModal() {
      const fd = new FormData();
      fd.append('action', 'kc_bar_get_active_shift');
      fd.append('token', sessionToken);
      fd.append('staff_name', currentStaff);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            const shift = res.data.shift;
            const summary = res.data.summary;
            activeShiftData = shift;
            shiftSummaryData = summary;

            document.getElementById('shiftOutgoingStaffInput').value = currentStaff;
            document.getElementById('shiftStartTimeDisplay').textContent = shift.start_time;
            document.getElementById('shiftCodeDisplay').textContent = shift.shift_code;

            document.getElementById('shiftTotalRev').textContent = `₦${formatNaira(summary.total_revenue)}`;
            document.getElementById('shiftPosRev').textContent = `₦${formatNaira(summary.pos_revenue)}`;
            document.getElementById('shiftCashRev').textContent = `₦${formatNaira(summary.cash_revenue)}`;
            document.getElementById('shiftTransferRev').textContent = `₦${formatNaira(summary.transfer_revenue)}`;
            document.getElementById('shiftTotalBottles').textContent = summary.total_bottles;

            const itemsBox = document.getElementById('shiftItemsSoldContainer');
            if (summary.items_sold.length === 0) {
              itemsBox.innerHTML = '<p style="color:#64748b; font-size:0.85rem; padding:0.5rem 0;">No drinks sold during this shift yet.</p>';
            } else {
              itemsBox.innerHTML = summary.items_sold.map(i => `
                <div style="display:flex; justify-content:space-between; padding:0.35rem 0; border-bottom:1px solid #1e293b; font-size:0.85rem;">
                  <span><strong>${i.qty}x</strong> ${escapeHtml(i.name)}</span>
                  <span style="font-family:'JetBrains Mono'; color:#d4af37;">₦${formatNaira(i.amount)}</span>
                </div>
              `).join('');
            }

            document.getElementById('shiftIncomingStaffInput').value = '';
            document.getElementById('shiftNotesInput').value = '';

            openModal('shiftModal');
          } else {
            showToast(res.data?.message || 'Error loading shift info', true);
          }
        })
        .catch(() => {
          showToast('Failed to connect to server.', true);
        });
    }

    function processShiftClose(shouldPrint = false) {
      const outgoing = document.getElementById('shiftOutgoingStaffInput').value.trim();
      const incoming = document.getElementById('shiftIncomingStaffInput').value.trim();
      const notes    = document.getElementById('shiftNotesInput').value.trim();

      if (!incoming) {
        showToast('Please enter the name of the incoming staff taking over!', true);
        document.getElementById('shiftIncomingStaffInput').focus();
        return;
      }

      if (!confirm(`Confirm Shift Handover from ${outgoing || 'You'} to ${incoming}?`)) {
        return;
      }

      const fd = new FormData();
      fd.append('action', 'kc_bar_close_shift');
      fd.append('token', sessionToken);
      fd.append('outgoing_staff', outgoing || currentStaff);
      fd.append('incoming_staff', incoming);
      fd.append('notes', notes);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            lastClosedShift = res.data.closed_shift;
            showToast(res.data.message);
            closeModal('shiftModal');

            // Switch current staff to the incoming staff member
            currentStaff = res.data.new_active_staff;
            localStorage.setItem('kc_bar_staff', currentStaff);
            updateStaffDisplay();

            // Reload POS data for fresh shift
            loadPosData();

            if (shouldPrint && lastClosedShift) {
              printShiftSlip(lastClosedShift);
            }
          } else {
            showToast(res.data?.message || 'Error closing shift', true);
          }
        })
        .catch(() => {
          showToast('Connection error during shift handover.', true);
        });
    }

    function printShiftSlip(shiftData) {
      if (!shiftData) return;

      document.getElementById('printShiftCode').textContent = shiftData.shift_code || 'SHIFT';
      document.getElementById('printShiftDate').textContent = shiftData.end_time || new Date().toLocaleString();
      document.getElementById('printShiftStartTime').textContent = shiftData.start_time || '--';
      document.getElementById('printShiftEndTime').textContent = shiftData.end_time || '--';

      document.getElementById('printShiftOutgoing').textContent = shiftData.outgoing_staff || 'Staff';
      document.getElementById('printShiftIncoming').textContent = shiftData.incoming_staff || 'Next Staff';

      const totals = shiftData.totals || {};
      document.getElementById('printShiftPos').textContent = `₦${formatNaira(totals.pos_revenue || 0)}`;
      document.getElementById('printShiftCash').textContent = `₦${formatNaira(totals.cash_revenue || 0)}`;
      document.getElementById('printShiftTransfer').textContent = `₦${formatNaira(totals.transfer_revenue || 0)}`;
      document.getElementById('printShiftTotal').textContent = `₦${formatNaira(totals.total_revenue || 0)}`;
      document.getElementById('printShiftBottles').textContent = totals.total_bottles || 0;

      const itemsBox = document.getElementById('printShiftItemsList');
      itemsBox.innerHTML = '';
      if (shiftData.items_sold && shiftData.items_sold.length > 0) {
        shiftData.items_sold.forEach(it => {
          const row = document.createElement('div');
          row.className = 'receipt-row';
          row.innerHTML = `<span>${it.qty}x ${escapeHtml(it.name)}</span><span>₦${formatNaira(it.amount)}</span>`;
          itemsBox.appendChild(row);
        });
      } else {
        itemsBox.innerHTML = '<div>No drinks sold on this shift</div>';
      }

      document.getElementById('printShiftNotes').textContent = shiftData.notes || 'None';

      document.body.className = 'printing-shift';
      window.print();
      setTimeout(() => { document.body.className = ''; }, 1000);
    }

    function openShiftHistory() {
      const fd = new FormData();
      fd.append('action', 'kc_bar_get_shift_history');
      fd.append('token', sessionToken);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            const list = res.data.shifts || [];
            const box = document.getElementById('shiftHistoryListContainer');
            if (list.length === 0) {
              box.innerHTML = '<div style="text-align:center; padding:2rem; color:#64748b;">No shift handover records saved yet.</div>';
            } else {
              box.innerHTML = list.map(s => {
                const sJson = JSON.stringify(s).replace(/"/g, '&quot;');
                return `
                <div style="background:#1e293b; border:1px solid #334155; border-radius:10px; padding:1rem; margin-bottom:0.75rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                  <div>
                    <div style="font-weight:800; color:#fff; font-size:1rem; display:flex; align-items:center; gap:0.5rem;">
                      <span style="color:#d4af37;">${s.shift_code}</span>
                      <span style="font-size:0.75rem; background:#0f172a; padding:0.2rem 0.5rem; border-radius:4px; color:#38bdf8;">${s.status.toUpperCase()}</span>
                    </div>
                    <div style="font-size:0.85rem; color:#cbd5e1; margin:0.35rem 0;">
                      Outgoing: <strong style="color:#38bdf8;">${escapeHtml(s.staff_name)}</strong> &rarr; Incoming: <strong style="color:#10b981;">${escapeHtml(s.incoming_staff || 'Pending')}</strong>
                    </div>
                    <div style="font-size:0.75rem; color:#94a3b8;">
                      ${s.start_time} to ${s.end_time || 'Active'} &bull; Bottles Sold: ${s.total_bottles_sold}
                    </div>
                  </div>
                  <div style="text-align:right;">
                    <div style="font-size:1.25rem; font-weight:800; color:#10b981; font-family:'JetBrains Mono'; margin-bottom:0.4rem;">
                      ₦${formatNaira(s.total_sales)}
                    </div>
                    <div style="font-size:0.75rem; color:#94a3b8; margin-bottom:0.4rem;">
                      POS: ₦${formatNaira(s.pos_sales)} | Cash: ₦${formatNaira(s.cash_sales)}
                    </div>
                    <button type="button" class="nav-btn primary" onclick='reprintPastShift(${sJson})'>🖨️ Re-Print Slip</button>
                  </div>
                </div>
              `;
              }).join('');
            }
            openModal('shiftHistoryModal');
          } else {
            showToast(res.data?.message || 'Error fetching shifts', true);
          }
        })
        .catch(() => {
          showToast('Connection error', true);
        });
    }

    function reprintPastShift(s) {
      const shiftData = {
        shift_code: s.shift_code,
        outgoing_staff: s.staff_name,
        incoming_staff: s.incoming_staff,
        start_time: s.start_time,
        end_time: s.end_time,
        totals: {
          pos_revenue: s.pos_sales,
          cash_revenue: s.cash_sales,
          transfer_revenue: s.transfer_sales,
          total_revenue: s.total_sales,
          total_bottles: s.total_bottles_sold,
        },
        items_sold: s.drinks_sold,
        notes: s.notes,
      };
      printShiftSlip(shiftData);
    }

    function handleAdminClearTestData() {
      if (currentRole !== 'admin') {
        showToast('Admin password required.', true);
        unlockAdminModal();
        return;
      }

      if (!confirm('CONFIRM RESET: Clear today\'s test orders and start fresh for tomorrow?\n\n- All test orders and test logs will be deleted.\n- All current physical bottle stock counts will be PRESERVED as starting opening stock.\n- Live logging will start clean tomorrow.')) {
        return;
      }

      const fd = new FormData();
      fd.append('action', 'kc_bar_clear_test_data');
      fd.append('token', sessionToken);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            showToast(res.data.message);
            loadPosData();
          } else {
            showToast(res.data?.message || 'Error clearing test data', true);
          }
        })
        .catch(() => {
          showToast('Connection error.', true);
        });
    }

    // -------------------------------------------------------------
    // EVENT LISTENERS & SETUP
    // -------------------------------------------------------------
    function setupEventListeners() {
      // Category Filter Buttons
      const catBtns = document.querySelectorAll('#categoryBar .cat-btn');
      catBtns.forEach(btn => {
        btn.addEventListener('click', () => {
          catBtns.forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          currentCategory = btn.getAttribute('data-category');
          renderProducts();
        });
      });

      // Search Input
      document.getElementById('productSearchInput').addEventListener('input', () => {
        renderProducts();
      });

      // Clear Cart
      document.getElementById('clearCartBtn').addEventListener('click', clearCart);

      // Payment Method Buttons
      const payBtns = document.querySelectorAll('#payMethodGrid .pay-method-btn');
      payBtns.forEach(btn => {
        btn.addEventListener('click', () => {
          payBtns.forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          currentPayMethod = btn.getAttribute('data-method');
        });
      });

      // Checkout Buttons
      document.getElementById('checkoutPrintBtn').addEventListener('click', () => processCheckout(true));
      document.getElementById('checkoutNoPrintBtn').addEventListener('click', () => processCheckout(false));

      // Shift Actions
      document.getElementById('openShiftModalBtn').addEventListener('click', openShiftModal);
      document.getElementById('openShiftHistoryBtn').addEventListener('click', openShiftHistory);
      document.getElementById('submitShiftPrintBtn').addEventListener('click', () => processShiftClose(true));
      document.getElementById('submitShiftNoPrintBtn').addEventListener('click', () => processShiftClose(false));

      // Admin Clear Test Sales
      const clearBtn = document.getElementById('adminClearTestBtn');
      if (clearBtn) clearBtn.addEventListener('click', handleAdminClearTestData);

      // Top Actions
      document.getElementById('openMonthlyReportBtn').addEventListener('click', loadMonthlyReport);
      document.getElementById('generateMonthlyBtn').addEventListener('click', loadMonthlyReport);
      document.getElementById('openLedgerBtn').addEventListener('click', loadDailyLedger);
      document.getElementById('openOrdersBtn').addEventListener('click', renderOrdersHistory);
      document.getElementById('openRestockBtn').addEventListener('click', () => openRestockModal());
      document.getElementById('openAddDrinkModalBtn').addEventListener('click', () => {
        if (currentRole !== 'admin') {
          showToast('Admin password required to add new menu drinks.', true);
          unlockAdminModal();
          return;
        }
        openModal('addDrinkModal');
      });
      document.getElementById('startNewDayBtn').addEventListener('click', resetDayShift);

      // Role badge unlock click
      document.getElementById('roleBadgeBtn').addEventListener('click', unlockAdminModal);
      document.getElementById('submitAdminUnlockBtn').addEventListener('click', submitAdminUnlock);

      // Staff Badge Click
      document.getElementById('staffBadgeBtn').addEventListener('click', () => {
        const newName = prompt('Enter Name of Staff on Duty:', currentStaff);
        if (newName && newName.trim()) {
          currentStaff = newName.trim();
          localStorage.setItem('kc_bar_staff', currentStaff);
          updateStaffDisplay();
          showToast(`Active staff set to ${currentStaff}`);
        }
      });

      // Lock Screen
      document.getElementById('lockPosBtn').addEventListener('click', showPinScreen);

      // Forms
      document.getElementById('restockForm').addEventListener('submit', handleRestockSubmit);
      document.getElementById('addDrinkForm').addEventListener('submit', handleAddDrinkSubmit);

      // Initialize Theme
      initTheme();
    }

    // -------------------------------------------------------------
    // LIGHT & DARK THEME ENGINE
    // -------------------------------------------------------------
    function initTheme() {
      const saved = localStorage.getItem('kc_bar_theme') || 'dark';
      applyTheme(saved);
    }

    function applyTheme(theme) {
      document.documentElement.setAttribute('data-theme', theme);
      document.body.setAttribute('data-theme', theme);
      const icon = document.getElementById('themeToggleIcon');
      const text = document.getElementById('themeToggleText');
      if (theme === 'light') {
        if (icon) icon.textContent = '🌙';
        if (text) text.textContent = 'Dark Mode';
      } else {
        if (icon) icon.textContent = '☀️';
        if (text) text.textContent = 'Light Mode';
      }
      localStorage.setItem('kc_bar_theme', theme);
    }

    function toggleTheme() {
      const current = document.body.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
      const next = current === 'light' ? 'dark' : 'light';
      applyTheme(next);
      showToast(next === 'light' ? '☀️ Switched to Light Mode' : '🌙 Switched to Dark Mode');
    }

    function updateStaffDisplay() {
      document.getElementById('currentStaffNameDisplay').textContent = currentStaff;
    }

    function handleAddDrinkSubmit(e) {
      e.preventDefault();
      const name  = document.getElementById('newDrinkName').value.trim();
      const cat   = document.getElementById('newDrinkCat').value;
      const price = document.getElementById('newDrinkPrice').value;
      const stock = document.getElementById('newDrinkStock').value;

      const fd = new FormData();
      fd.append('action', 'kc_bar_add_product');
      fd.append('token', sessionToken);
      fd.append('name', name);
      fd.append('category', cat);
      fd.append('price', price);
      fd.append('stock', stock);

      fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            showToast(res.data.message);
            closeModal('addDrinkModal');
            document.getElementById('addDrinkForm').reset();
            loadPosData();
          } else {
            showToast(res.data?.message || 'Error adding drink', true);
          }
        });
    }

    function openModal(id) { document.getElementById(id).style.display = 'flex'; }
    function closeModal(id) { document.getElementById(id).style.display = 'none'; }

    function showToast(msg, isError = false) {
      const toast = document.getElementById('posToast');
      toast.textContent = msg;
      toast.className = isError ? 'show error' : 'show';
      setTimeout(() => { toast.className = ''; }, 3500);
    }

    function formatNaira(num) { return Number(num).toLocaleString('en-NG'); }
    function escapeHtml(str) {
      if (!str) return '';
      return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m]);
    }
  </script>
  <?php if (function_exists('kc_render_staff_assistant')) kc_render_staff_assistant('bar'); ?>
</body>
</html>
