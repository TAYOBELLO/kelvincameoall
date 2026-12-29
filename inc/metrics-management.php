<?php
/**
 * Kelvin Cameo Executive Manager Metrics Engine
 * Aggregates live summary KPIs across Hotel Reception, Bar POS, and Kitchen POS.
 *
 * Registration: RC 1513032
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Serve PWA Manifest and Service Worker specifically scoped to /metrics/
 */
add_action('template_redirect', 'kc_metrics_pwa_endpoints');
function kc_metrics_pwa_endpoints() {
    if (isset($_GET['kc_metrics_manifest'])) {
        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: no-cache');
        $theme_uri = get_template_directory_uri();
        echo wp_json_encode(array(
            'id'               => '/metrics/',
            'name'             => 'Kelvin Cameo Manager Master Dashboard',
            'short_name'       => 'KC Manager',
            'description'      => 'Master Manager Dashboard monitoring Reception, Bar, Kitchen, Storekeeper & Items to Buy',
            'start_url'        => '/metrics/',
            'scope'            => '/metrics/',
            'display'          => 'standalone',
            'orientation'      => 'any',
            'theme_color'      => '#0284c7',
            'background_color' => '#f0f9ff',
            'icons'            => array(
                array(
                    'src'     => $theme_uri . '/assets/icons/metrics-192.png',
                    'sizes'   => '192x192',
                    'type'    => 'image/png',
                    'purpose' => 'any maskable',
                ),
                array(
                    'src'     => $theme_uri . '/assets/icons/metrics-512.png',
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'any maskable',
                ),
            ),
        ), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    if (isset($_GET['kc_metrics_sw'])) {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: /metrics/');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        echo "const CACHE_NAME = 'kc-metrics-v1';\n";
        echo "self.addEventListener('install', (e) => {\n";
        echo "  self.skipWaiting();\n";
        echo "});\n";
        echo "self.addEventListener('activate', (e) => {\n";
        echo "  e.waitUntil(self.clients.claim());\n";
        echo "});\n";
        echo "self.addEventListener('fetch', (e) => {\n";
        echo "  if (e.request.method !== 'GET' || e.request.url.includes('admin-ajax.php')) return;\n";
        echo "  e.respondWith(\n";
        echo "    fetch(e.request).then((res) => {\n";
        echo "      if (res && res.status === 200 && e.request.url.includes('/metrics')) {\n";
        echo "        const clone = res.clone();\n";
        echo "        caches.open(CACHE_NAME).then((c) => c.put(e.request, clone));\n";
        echo "      }\n";
        echo "      return res;\n";
        echo "    }).catch(() => caches.match(e.request))\n";
        echo "  );\n";
        echo "});\n";
        exit;
    }
}

/**
 * AJAX: Verify Manager PIN for /metrics (Admin/Manager PIN: 1122, 5957 or WP Admin)
 */
add_action('wp_ajax_kc_metrics_verify_pin', 'kc_metrics_ajax_verify_pin');
add_action('wp_ajax_nopriv_kc_metrics_verify_pin', 'kc_metrics_ajax_verify_pin');
function kc_metrics_ajax_verify_pin() {
    $pin = isset($_POST['pin']) ? sanitize_text_field($_POST['pin']) : '';
    $stored_admin_pin = get_option('kc_hotel_admin_pin', '1122');

    if ($pin === '1122' || $pin === '5957' || $pin === $stored_admin_pin || (is_user_logged_in() && current_user_can('manage_options'))) {
        wp_send_json_success(array(
            'token'   => wp_create_nonce('kc_metrics_manager_session'),
            'message' => 'Manager Dashboard Unlocked',
        ));
    }

    wp_send_json_error(array('message' => 'Invalid Manager PIN. Please try again.'));
}

/**
 * Helper: Check if a DB table exists safely
 */
function kc_metrics_table_exists($table_name) {
    global $wpdb;
    return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) === $table_name;
}

/**
 * Helper: Resolve date filter start/end datetimes in WordPress local time
 */
function kc_metrics_get_date_range($period) {
    $today = current_time('Y-m-d');
    switch ($period) {
        case 'today':
            return array(
                'label' => 'Today (' . date('M j, Y', strtotime($today)) . ')',
                'start' => $today . ' 00:00:00',
                'end'   => null,
            );
        case 'yesterday':
            $yest = date('Y-m-d', strtotime('-1 day', strtotime($today)));
            return array(
                'label' => 'Yesterday (' . date('M j, Y', strtotime($yest)) . ')',
                'start' => $yest . ' 00:00:00',
                'end'   => $yest . ' 23:59:59',
            );
        case '7d':
            $start = date('Y-m-d', strtotime('-6 days', strtotime($today)));
            return array(
                'label' => 'Last 7 Days',
                'start' => $start . ' 00:00:00',
                'end'   => null,
            );
        case '30d':
            $start = date('Y-m-01', strtotime($today));
            return array(
                'label' => 'This Month (' . date('F Y', strtotime($today)) . ')',
                'start' => $start . ' 00:00:00',
                'end'   => null,
            );
        case 'all':
        default:
            return array(
                'label' => 'All Time',
                'start' => null,
                'end'   => null,
            );
    }
}

/**
 * Helper: Aggregate POS order summary (Bar or Kitchen) for an optional date range
 */
function kc_metrics_query_pos_summary($table_orders, $start, $end = null, $fallback_name = 'Item') {
    global $wpdb;

    $summary = array(
        'orders_count'   => 0,
        'items_sold'     => 0,
        'total_revenue'  => 0.0,
        'pos_sales'      => 0.0,
        'cash_sales'     => 0.0,
        'transfer_sales' => 0.0,
        'room_sales'     => 0.0,
        'top_items'      => array(),
    );

    if (!kc_metrics_table_exists($table_orders)) {
        return $summary;
    }

    $where = "WHERE status != 'cancelled'";
    if ($start && $end) {
        $where .= $wpdb->prepare(' AND created_at >= %s AND created_at <= %s', $start, $end);
    } elseif ($start) {
        $where .= $wpdb->prepare(' AND created_at >= %s', $start);
    }

    $stats = $wpdb->get_row("
        SELECT
            COUNT(*) AS orders_count,
            COALESCE(SUM(total_items), 0) AS items_sold,
            COALESCE(SUM(total_amount), 0) AS total_revenue,
            COALESCE(SUM(CASE WHEN payment_method = 'pos' THEN total_amount ELSE 0 END), 0) AS pos_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN total_amount ELSE 0 END), 0) AS cash_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'transfer' THEN total_amount ELSE 0 END), 0) AS transfer_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'room' THEN total_amount ELSE 0 END), 0) AS room_sales
        FROM $table_orders
        $where
    ");

    if ($stats) {
        $summary['orders_count']   = (int) $stats->orders_count;
        $summary['items_sold']     = (int) $stats->items_sold;
        $summary['total_revenue']  = (float) $stats->total_revenue;
        $summary['pos_sales']      = (float) $stats->pos_sales;
        $summary['cash_sales']     = (float) $stats->cash_sales;
        $summary['transfer_sales'] = (float) $stats->transfer_sales;
        $summary['room_sales']     = (float) $stats->room_sales;
    }

    $rows = $wpdb->get_results("SELECT items_json FROM $table_orders $where");
    $tally = array();
    foreach ($rows as $row) {
        $items = json_decode($row->items_json, true);
        if (!is_array($items)) continue;
        foreach ($items as $item) {
            $name = isset($item['name']) ? $item['name'] : $fallback_name;
            $qty  = isset($item['qty']) ? (int) $item['qty'] : 1;
            $amt  = isset($item['subtotal']) ? (float) $item['subtotal'] : ((float) ($item['price'] ?? 0) * $qty);
            if (!isset($tally[$name])) {
                $tally[$name] = array('name' => $name, 'qty' => 0, 'amount' => 0.0);
            }
            $tally[$name]['qty']    += $qty;
            $tally[$name]['amount'] += $amt;
        }
    }
    usort($tally, function ($a, $b) {
        return $b['qty'] <=> $a['qty'];
    });
    $summary['top_items'] = array_slice($tally, 0, 5);

    return $summary;
}

/**
 * AJAX: Fetch Executive Summary Metrics
 */
add_action('wp_ajax_kc_metrics_get_summary', 'kc_metrics_ajax_get_summary');
add_action('wp_ajax_nopriv_kc_metrics_get_summary', 'kc_metrics_ajax_get_summary');
function kc_metrics_ajax_get_summary() {
    global $wpdb;

    $token = isset($_REQUEST['token']) ? sanitize_text_field($_REQUEST['token']) : '';
    $is_valid = wp_verify_nonce($token, 'kc_metrics_manager_session') || (is_user_logged_in() && current_user_can('manage_options'));
    if (!$is_valid) {
        wp_send_json_error(array('message' => 'Unauthorized session. Please unlock with Manager PIN.'), 403);
    }

    $period = isset($_REQUEST['period']) ? sanitize_text_field($_REQUEST['period']) : 'yesterday';
    $range  = kc_metrics_get_date_range($period);
    $start  = $range['start'];
    $end    = $range['end'];

    // ------------------------------------------------------------------
    // 1. HOTEL / RECEPTION METRICS
    // ------------------------------------------------------------------
    if (function_exists('kc_hotel_auto_checkout_expired_bookings')) {
        kc_hotel_auto_checkout_expired_bookings();
    }
    $t_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    $t_rooms    = $wpdb->prefix . 'kc_hotel_rooms';

    $hotel = array(
        'total_rooms'       => 0,
        'occupied_rooms'    => 0,
        'reserved_rooms'    => 0,
        'available_rooms'   => 0,
        'bookings_count'    => 0,
        'checked_in_count'  => 0,
        'checked_out_count' => 0,
        'total_billed'      => 0.0,
        'total_collected'   => 0.0,
        'balance_due'       => 0.0,
        'pending_transfers' => 0,
        'recent_bookings'   => array(),
    );

    if (kc_metrics_table_exists($t_rooms)) {
        $room_stats = $wpdb->get_row("
            SELECT
                COUNT(*) AS total_rooms,
                SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) AS occupied_rooms,
                SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) AS reserved_rooms,
                SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_rooms
            FROM $t_rooms
        ");
        if ($room_stats) {
            $hotel['total_rooms']     = (int) $room_stats->total_rooms;
            $hotel['occupied_rooms']  = (int) $room_stats->occupied_rooms;
            $hotel['reserved_rooms']  = (int) $room_stats->reserved_rooms;
            $hotel['available_rooms'] = (int) $room_stats->available_rooms;
        }
    }

    if (kc_metrics_table_exists($t_bookings)) {
        $where_hotel = '';
        if ($start && $end) {
            $where_hotel = $wpdb->prepare('WHERE created_at >= %s AND created_at <= %s', $start, $end);
        } elseif ($start) {
            $where_hotel = $wpdb->prepare('WHERE created_at >= %s', $start);
        }
        $b_stats = $wpdb->get_row("
            SELECT
                COUNT(*) AS bookings_count,
                SUM(CASE WHEN booking_status = 'checked_in' THEN 1 ELSE 0 END) AS checked_in_count,
                SUM(CASE WHEN booking_status = 'checked_out' THEN 1 ELSE 0 END) AS checked_out_count,
                COALESCE(SUM(CASE WHEN booking_status != 'cancelled' THEN total_amount ELSE 0 END), 0) AS total_billed,
                COALESCE(SUM(CASE WHEN booking_status != 'cancelled' THEN amount_paid ELSE 0 END), 0) AS total_collected,
                COALESCE(SUM(CASE WHEN booking_status IN ('reserved','checked_in') THEN balance_due ELSE 0 END), 0) AS balance_due
            FROM $t_bookings
            $where_hotel
        ");
        if ($b_stats) {
            $hotel['bookings_count']    = (int) $b_stats->bookings_count;
            $hotel['checked_in_count']  = (int) $b_stats->checked_in_count;
            $hotel['checked_out_count'] = (int) $b_stats->checked_out_count;
            $hotel['total_billed']      = (float) $b_stats->total_billed;
            $hotel['total_collected']   = (float) $b_stats->total_collected;
            $hotel['balance_due']       = (float) $b_stats->balance_due;
        }

        $hotel['pending_transfers'] = (int) $wpdb->get_var("
            SELECT COUNT(*) FROM $t_bookings
            WHERE transfer_claimed = 1 AND transfer_verified = 0 AND booking_status != 'cancelled'
        ");

        $hotel['recent_bookings'] = $wpdb->get_results("
            SELECT booking_ref, guest_name, room_number, room_type, booking_status, total_amount, amount_paid, created_at
            FROM $t_bookings
            ORDER BY id DESC
            LIMIT 6
        ");
    }

    // ------------------------------------------------------------------
    // 2. BAR & DRINKS METRICS (Selected Period + Previous Day Summary)
    // ------------------------------------------------------------------
    $t_bar_orders   = $wpdb->prefix . 'kc_bar_orders';
    $t_bar_products = $wpdb->prefix . 'kc_bar_products';

    $bar_summary = kc_metrics_query_pos_summary($t_bar_orders, $start, $end, 'Drink');
    $bar = array(
        'orders_count'   => $bar_summary['orders_count'],
        'drinks_sold'    => $bar_summary['items_sold'],
        'total_revenue'  => $bar_summary['total_revenue'],
        'pos_sales'      => $bar_summary['pos_sales'],
        'cash_sales'     => $bar_summary['cash_sales'],
        'transfer_sales' => $bar_summary['transfer_sales'],
        'room_sales'     => $bar_summary['room_sales'],
        'top_drinks'     => $bar_summary['top_items'],
        'low_stock'      => array(),
        'recent_orders'  => array(),
    );

    if (kc_metrics_table_exists($t_bar_orders)) {
        $bar['recent_orders'] = $wpdb->get_results("
            SELECT receipt_no, total_items, total_amount, payment_method, staff_name, customer_name, created_at
            FROM $t_bar_orders
            WHERE status != 'cancelled'
            ORDER BY id DESC
            LIMIT 6
        ");
    }

    if (kc_metrics_table_exists($t_bar_products)) {
        $bar['low_stock'] = $wpdb->get_results("
            SELECT name, category, current_stock, price
            FROM $t_bar_products
            WHERE is_active = 1 AND current_stock <= 5
            ORDER BY current_stock ASC, name ASC
            LIMIT 8
        ");
    }

    $yest_range = kc_metrics_get_date_range('yesterday');
    $bar_prev_summary = kc_metrics_query_pos_summary($t_bar_orders, $yest_range['start'], $yest_range['end'], 'Drink');
    $bar_previous_day = array(
        'date_label'     => $yest_range['label'],
        'orders_count'   => $bar_prev_summary['orders_count'],
        'drinks_sold'    => $bar_prev_summary['items_sold'],
        'total_revenue'  => $bar_prev_summary['total_revenue'],
        'pos_sales'      => $bar_prev_summary['pos_sales'],
        'cash_sales'     => $bar_prev_summary['cash_sales'],
        'transfer_sales' => $bar_prev_summary['transfer_sales'],
        'room_sales'     => $bar_prev_summary['room_sales'],
        'top_drinks'     => $bar_prev_summary['top_items'],
    );

    // ------------------------------------------------------------------
    // 3. KITCHEN & RESTAURANT METRICS
    // ------------------------------------------------------------------
    $t_kitchen_orders = $wpdb->prefix . 'kc_kitchen_orders';
    $kitchen_summary = kc_metrics_query_pos_summary($t_kitchen_orders, $start, $end, 'Dish');
    $kitchen = array(
        'orders_count'   => $kitchen_summary['orders_count'],
        'items_sold'     => $kitchen_summary['items_sold'],
        'total_revenue'  => $kitchen_summary['total_revenue'],
        'pos_sales'      => $kitchen_summary['pos_sales'],
        'cash_sales'     => $kitchen_summary['cash_sales'],
        'transfer_sales' => $kitchen_summary['transfer_sales'],
        'room_sales'     => $kitchen_summary['room_sales'],
        'top_dishes'     => $kitchen_summary['top_items'],
    );

    $grand_revenue = $hotel['total_collected'] + $bar['total_revenue'] + $kitchen['total_revenue'];

    // Live Today snapshot so the Manager can glance at today's pulse while viewing Previous Day
    $today_range = kc_metrics_get_date_range('today');
    $today_hotel = 0.0;
    if (kc_metrics_table_exists($t_bookings)) {
        $today_hotel = (float) $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(CASE WHEN booking_status != 'cancelled' THEN amount_paid ELSE 0 END), 0) FROM $t_bookings WHERE created_at >= %s",
            $today_range['start']
        ));
    }
    $today_bar_sum = kc_metrics_query_pos_summary($t_bar_orders, $today_range['start'], null, 'Drink');
    $today_kit_sum = kc_metrics_query_pos_summary($t_kitchen_orders, $today_range['start'], null, 'Dish');
    $today_snapshot = array(
        'date_label'    => $today_range['label'],
        'grand_revenue' => $today_hotel + $today_bar_sum['total_revenue'] + $today_kit_sum['total_revenue'],
        'hotel_revenue' => $today_hotel,
        'bar_revenue'   => $today_bar_sum['total_revenue'],
        'kitchen_revenue' => $today_kit_sum['total_revenue'],
    );

    // ------------------------------------------------------------------
    // 4. STOREKEEPER SUMMARY & PRIORITIZED "ITEMS TO BUY" CHECKLIST
    //    Priority Order: 1. Store (Highest) -> 2. Kitchen (High) -> 3. Bar
    // ------------------------------------------------------------------
    $t_store_items     = $wpdb->prefix . 'kc_store_items';
    $t_store_movements = $wpdb->prefix . 'kc_store_movements';
    $t_kitchen_raw     = $wpdb->prefix . 'kc_kitchen_raw_stocks';

    $store = array(
        'total_items'      => 0,
        'total_units'      => 0.0,
        'low_stock_count'  => 0,
        'out_stock_count'  => 0,
        'brought_in_qty'   => 0.0,
        'going_out_qty'    => 0.0,
        'recent_movements' => array(),
    );

    $items_to_buy = array();

    // Priority 1: Central Storekeeper Items (Ran Out + About to Finish)
    if (kc_metrics_table_exists($t_store_items)) {
        $store_rows = $wpdb->get_results("SELECT * FROM $t_store_items WHERE is_active = 1 ORDER BY current_qty ASC, item_name ASC", ARRAY_A);
        $store['total_items'] = count($store_rows);
        foreach ($store_rows as $sr) {
            $qty = (float) $sr['current_qty'];
            $min = (float) $sr['reorder_level'];
            $store['total_units'] += max(0, $qty);
            if ($qty <= 0) {
                $store['out_stock_count']++;
                $items_to_buy[] = array(
                    'key'           => 'store_' . $sr['id'],
                    'source'        => 'Store',
                    'priority_rank' => 1,
                    'priority_label'=> 'STORE PRIORITY',
                    'status'        => 'out',
                    'name'          => $sr['item_name'],
                    'category'      => $sr['category'],
                    'remaining'     => $qty,
                    'min_level'     => $min,
                    'unit'          => $sr['unit'],
                );
            } elseif ($qty <= $min) {
                $store['low_stock_count']++;
                $items_to_buy[] = array(
                    'key'           => 'store_' . $sr['id'],
                    'source'        => 'Store',
                    'priority_rank' => 1,
                    'priority_label'=> 'STORE PRIORITY',
                    'status'        => 'low',
                    'name'          => $sr['item_name'],
                    'category'      => $sr['category'],
                    'remaining'     => $qty,
                    'min_level'     => $min,
                    'unit'          => $sr['unit'],
                );
            }
        }
        $store['total_units'] = round($store['total_units'], 2);
    }

    if (kc_metrics_table_exists($t_store_movements)) {
        $where_st = '';
        if ($start && $end) {
            $where_st = $wpdb->prepare('WHERE created_at >= %s AND created_at <= %s', $start, $end);
        } elseif ($start) {
            $where_st = $wpdb->prepare('WHERE created_at >= %s', $start);
        }
        $st_mov = $wpdb->get_row("
            SELECT
                COALESCE(SUM(CASE WHEN movement_type = 'in' THEN qty ELSE 0 END), 0) AS in_qty,
                COALESCE(SUM(CASE WHEN movement_type = 'out' THEN qty ELSE 0 END), 0) AS out_qty
            FROM $t_store_movements
            $where_st
        ");
        if ($st_mov) {
            $store['brought_in_qty'] = round((float) $st_mov->in_qty, 2);
            $store['going_out_qty']  = round((float) $st_mov->out_qty, 2);
        }
        $store['recent_movements'] = $wpdb->get_results("
            SELECT movement_date, movement_type, item_name, qty, unit, person_name, department
            FROM $t_store_movements
            ORDER BY id DESC
            LIMIT 6
        ");
    }

    // Priority 2: Kitchen Raw Stocks (Ran Out + About to Finish)
    if (kc_metrics_table_exists($t_kitchen_raw)) {
        $k_rows = $wpdb->get_results("SELECT * FROM $t_kitchen_raw WHERE is_active = 1 AND current_qty <= min_threshold ORDER BY current_qty ASC, name ASC", ARRAY_A);
        foreach ($k_rows as $kr) {
            $qty = (float) $kr['current_qty'];
            $min = (float) $kr['min_threshold'];
            $items_to_buy[] = array(
                'key'           => 'kitchen_' . $kr['id'],
                'source'        => 'Kitchen',
                'priority_rank' => 2,
                'priority_label'=> 'KITCHEN PRIORITY',
                'status'        => $qty <= 0 ? 'out' : 'low',
                'name'          => $kr['name'],
                'category'      => $kr['category'],
                'remaining'     => $qty,
                'min_level'     => $min,
                'unit'          => $kr['unit'],
            );
        }
    }

    // Priority 3: Bar Inventory (Ran Out + Low Stock <= 5)
    if (kc_metrics_table_exists($t_bar_products)) {
        $b_rows = $wpdb->get_results("SELECT id, name, category, current_stock FROM $t_bar_products WHERE is_active = 1 AND current_stock <= 5 ORDER BY current_stock ASC, name ASC", ARRAY_A);
        foreach ($b_rows as $br) {
            $qty = (float) $br['current_stock'];
            $items_to_buy[] = array(
                'key'           => 'bar_' . $br['id'],
                'source'        => 'Bar',
                'priority_rank' => 3,
                'priority_label'=> 'BAR RESTOCK',
                'status'        => $qty <= 0 ? 'out' : 'low',
                'name'          => $br['name'],
                'category'      => $br['category'],
                'remaining'     => $qty,
                'min_level'     => 5,
                'unit'          => 'Bottles',
            );
        }
    }

    // Sort strictly: Store (1) -> Kitchen (2) -> Bar (3), and within each: Ran Out ('out') before Low ('low')
    usort($items_to_buy, function ($a, $b) {
        if ($a['priority_rank'] !== $b['priority_rank']) {
            return $a['priority_rank'] <=> $b['priority_rank'];
        }
        $sa = $a['status'] === 'out' ? 0 : 1;
        $sb = $b['status'] === 'out' ? 0 : 1;
        if ($sa !== $sb) {
            return $sa <=> $sb;
        }
        return strcasecmp($a['name'], $b['name']);
    });

    wp_send_json_success(array(
        'period'           => $period,
        'period_label'     => $range['label'],
        'generated_at'     => current_time('M j, Y g:i A'),
        'grand_revenue'    => $grand_revenue,
        'today_snapshot'   => $today_snapshot,
        'hotel'            => $hotel,
        'bar'              => $bar,
        'bar_previous_day' => $bar_previous_day,
        'kitchen'          => $kitchen,
        'store'            => $store,
        'items_to_buy'     => $items_to_buy,
    ));
}

/**
 * AJAX: Fetch Comprehensive Printable Monthly Report (Reception, Bar, Kitchen & Daily Breakdown)
 */
add_action('wp_ajax_kc_metrics_get_monthly_report', 'kc_metrics_ajax_get_monthly_report');
add_action('wp_ajax_nopriv_kc_metrics_get_monthly_report', 'kc_metrics_ajax_get_monthly_report');
function kc_metrics_ajax_get_monthly_report() {
    global $wpdb;

    $token = isset($_REQUEST['token']) ? sanitize_text_field($_REQUEST['token']) : '';
    $is_valid = wp_verify_nonce($token, 'kc_metrics_manager_session') || (is_user_logged_in() && current_user_can('manage_options'));
    if (!$is_valid) {
        wp_send_json_error(array('message' => 'Unauthorized session. Please unlock with Manager PIN.'), 403);
    }

    $month_raw = isset($_REQUEST['month']) ? sanitize_text_field($_REQUEST['month']) : current_time('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $month_raw)) {
        $month_raw = current_time('Y-m');
    }

    $start = $month_raw . '-01 00:00:00';
    $days_in_month = (int) date('t', strtotime($month_raw . '-01'));
    $end = sprintf('%s-%02d 23:59:59', $month_raw, $days_in_month);
    $month_label = date('F Y', strtotime($month_raw . '-01'));

    // ------------------------------------------------------------------
    // 1. RECEPTION / HOTEL MONTHLY REPORT
    // ------------------------------------------------------------------
    if (function_exists('kc_hotel_auto_checkout_expired_bookings')) {
        kc_hotel_auto_checkout_expired_bookings();
    }
    $t_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    $t_rooms    = $wpdb->prefix . 'kc_hotel_rooms';

    $total_rooms = kc_metrics_table_exists($t_rooms) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM $t_rooms") : 0;

    $reception = array(
        'total_rooms'       => $total_rooms,
        'bookings_count'    => 0,
        'checked_in'        => 0,
        'checked_out'       => 0,
        'reserved'          => 0,
        'cancelled'         => 0,
        'nights_sold'       => 0,
        'avg_stay_nights'   => 0.0,
        'occupancy_rate'    => 0.0,
        'total_billed'      => 0.0,
        'total_collected'   => 0.0,
        'balance_due'       => 0.0,
        'pos_collected'     => 0.0,
        'cash_collected'    => 0.0,
        'transfer_collected'=> 0.0,
        'online_collected'  => 0.0,
        'room_types'        => array(),
        'bookings_list'     => array(),
    );

    $daily_map = array();

    if (kc_metrics_table_exists($t_bookings)) {
        $b_rows = $wpdb->get_results($wpdb->prepare("
            SELECT booking_ref, guest_name, room_number, room_type, branch, check_in, check_out,
                   nights, total_amount, amount_paid, balance_due, payment_method, booking_status, created_at
            FROM $t_bookings
            WHERE created_at >= %s AND created_at <= %s
            ORDER BY created_at DESC
        ", $start, $end));

        $rt_tally = array();
        foreach ($b_rows as $b) {
            $reception['bookings_count']++;
            $st = $b->booking_status;
            if ($st === 'checked_in') $reception['checked_in']++;
            elseif ($st === 'checked_out') $reception['checked_out']++;
            elseif ($st === 'reserved') $reception['reserved']++;
            elseif ($st === 'cancelled') $reception['cancelled']++;

            if ($st !== 'cancelled') {
                $nights = max(1, (int) $b->nights);
                $billed = (float) $b->total_amount;
                $paid   = (float) $b->amount_paid;
                $bal    = (float) $b->balance_due;

                $reception['nights_sold']     += $nights;
                $reception['total_billed']    += $billed;
                $reception['total_collected'] += $paid;
                if (in_array($st, array('reserved', 'checked_in'), true)) {
                    $reception['balance_due'] += $bal;
                }

                $pm = strtolower((string) $b->payment_method);
                if ($pm === 'pos') $reception['pos_collected'] += $paid;
                elseif ($pm === 'cash') $reception['cash_collected'] += $paid;
                elseif (strpos($pm, 'transfer') !== false || strpos($pm, 'bank') !== false) $reception['transfer_collected'] += $paid;
                else $reception['online_collected'] += $paid;

                $rtype = $b->room_type ?: 'Standard Room';
                if (!isset($rt_tally[$rtype])) {
                    $rt_tally[$rtype] = array('room_type' => $rtype, 'bookings' => 0, 'nights' => 0, 'billed' => 0.0, 'collected' => 0.0);
                }
                $rt_tally[$rtype]['bookings']++;
                $rt_tally[$rtype]['nights']    += $nights;
                $rt_tally[$rtype]['billed']    += $billed;
                $rt_tally[$rtype]['collected'] += $paid;

                $day_key = substr($b->created_at, 0, 10);
                if (!isset($daily_map[$day_key])) {
                    $daily_map[$day_key] = array('date' => $day_key, 'bookings' => 0, 'hotel' => 0.0, 'bar' => 0.0, 'kitchen' => 0.0);
                }
                $daily_map[$day_key]['bookings']++;
                $daily_map[$day_key]['hotel'] += $paid;
            }
        }

        usort($rt_tally, function ($a, $b) {
            return $b['collected'] <=> $a['collected'];
        });
        $reception['room_types'] = array_values($rt_tally);
        $reception['bookings_list'] = array_slice($b_rows, 0, 40);

        $active_bookings = $reception['bookings_count'] - $reception['cancelled'];
        if ($active_bookings > 0) {
            $reception['avg_stay_nights'] = round($reception['nights_sold'] / $active_bookings, 1);
        }
        if ($total_rooms > 0 && $days_in_month > 0) {
            $reception['occupancy_rate'] = round(($reception['nights_sold'] / ($total_rooms * $days_in_month)) * 100, 1);
        }
    }

    // ------------------------------------------------------------------
    // 2. BAR MONTHLY REPORT
    // ------------------------------------------------------------------
    $t_bar_orders   = $wpdb->prefix . 'kc_bar_orders';
    $t_bar_products = $wpdb->prefix . 'kc_bar_products';

    $bar_base = kc_metrics_query_pos_summary($t_bar_orders, $start, $end, 'Drink');
    $bar = array(
        'orders_count'   => $bar_base['orders_count'],
        'drinks_sold'    => $bar_base['items_sold'],
        'total_revenue'  => $bar_base['total_revenue'],
        'avg_order_val'  => $bar_base['orders_count'] > 0 ? round($bar_base['total_revenue'] / $bar_base['orders_count'], 2) : 0.0,
        'pos_sales'      => $bar_base['pos_sales'],
        'cash_sales'     => $bar_base['cash_sales'],
        'transfer_sales' => $bar_base['transfer_sales'],
        'room_sales'     => $bar_base['room_sales'],
        'drinks_breakdown' => array(),
        'staff_breakdown'  => array(),
        'stock_summary'    => array('active_items' => 0, 'total_bottles' => 0, 'total_breakage' => 0, 'low_stock_count' => 0),
    );

    if (kc_metrics_table_exists($t_bar_orders)) {
        $bar_rows = $wpdb->get_results($wpdb->prepare("
            SELECT items_json, total_items, total_amount, staff_name, created_at
            FROM $t_bar_orders
            WHERE status != 'cancelled' AND created_at >= %s AND created_at <= %s
        ", $start, $end));

        $drink_tally = array();
        $staff_tally = array();

        foreach ($bar_rows as $row) {
            $staff = $row->staff_name ?: 'Bar Staff';
            if (!isset($staff_tally[$staff])) {
                $staff_tally[$staff] = array('staff' => $staff, 'orders' => 0, 'bottles' => 0, 'revenue' => 0.0);
            }
            $staff_tally[$staff]['orders']++;
            $staff_tally[$staff]['bottles'] += (int) $row->total_items;
            $staff_tally[$staff]['revenue'] += (float) $row->total_amount;

            $day_key = substr($row->created_at, 0, 10);
            if (!isset($daily_map[$day_key])) {
                $daily_map[$day_key] = array('date' => $day_key, 'bookings' => 0, 'hotel' => 0.0, 'bar' => 0.0, 'kitchen' => 0.0);
            }
            $daily_map[$day_key]['bar'] += (float) $row->total_amount;

            $items = json_decode($row->items_json, true);
            if (!is_array($items)) continue;
            foreach ($items as $item) {
                $name = isset($item['name']) ? $item['name'] : 'Drink';
                $qty  = isset($item['qty']) ? (int) $item['qty'] : 1;
                $amt  = isset($item['subtotal']) ? (float) $item['subtotal'] : ((float) ($item['price'] ?? 0) * $qty);
                if (!isset($drink_tally[$name])) {
                    $drink_tally[$name] = array('name' => $name, 'qty' => 0, 'amount' => 0.0);
                }
                $drink_tally[$name]['qty']    += $qty;
                $drink_tally[$name]['amount'] += $amt;
            }
        }

        usort($drink_tally, function ($a, $b) { return $b['qty'] <=> $a['qty']; });
        usort($staff_tally, function ($a, $b) { return $b['revenue'] <=> $a['revenue']; });
        $bar['drinks_breakdown'] = array_slice($drink_tally, 0, 20);
        $bar['staff_breakdown']  = array_values($staff_tally);
    }

    if (kc_metrics_table_exists($t_bar_products)) {
        $stock_row = $wpdb->get_row("
            SELECT
                COUNT(*) AS active_items,
                COALESCE(SUM(current_stock), 0) AS total_bottles,
                COALESCE(SUM(breakage), 0) AS total_breakage,
                SUM(CASE WHEN current_stock <= 5 THEN 1 ELSE 0 END) AS low_stock_count
            FROM $t_bar_products
            WHERE is_active = 1
        ");
        if ($stock_row) {
            $bar['stock_summary'] = array(
                'active_items'    => (int) $stock_row->active_items,
                'total_bottles'   => (int) $stock_row->total_bottles,
                'total_breakage'  => (int) $stock_row->total_breakage,
                'low_stock_count' => (int) $stock_row->low_stock_count,
            );
        }
    }

    // ------------------------------------------------------------------
    // 3. KITCHEN MONTHLY REPORT
    // ------------------------------------------------------------------
    $t_kitchen_orders = $wpdb->prefix . 'kc_kitchen_orders';
    $kitchen = kc_metrics_query_pos_summary($t_kitchen_orders, $start, $end, 'Dish');

    if (kc_metrics_table_exists($t_kitchen_orders)) {
        $k_days = $wpdb->get_results($wpdb->prepare("
            SELECT DATE(created_at) AS d, COALESCE(SUM(total_amount), 0) AS amt
            FROM $t_kitchen_orders
            WHERE status != 'cancelled' AND created_at >= %s AND created_at <= %s
            GROUP BY DATE(created_at)
        ", $start, $end));
        foreach ($k_days as $kd) {
            $day_key = $kd->d;
            if (!isset($daily_map[$day_key])) {
                $daily_map[$day_key] = array('date' => $day_key, 'bookings' => 0, 'hotel' => 0.0, 'bar' => 0.0, 'kitchen' => 0.0);
            }
            $daily_map[$day_key]['kitchen'] += (float) $kd->amt;
        }
    }

    krsort($daily_map);
    $daily_rows = array_values($daily_map);

    $grand_revenue = $reception['total_collected'] + $bar['total_revenue'] + $kitchen['total_revenue'];
    $total_tx = ($reception['bookings_count'] - $reception['cancelled']) + $bar['orders_count'] + $kitchen['orders_count'];

    wp_send_json_success(array(
        'month'              => $month_raw,
        'month_label'        => $month_label,
        'days_in_month'      => $days_in_month,
        'generated_at'       => current_time('M j, Y g:i A'),
        'grand_revenue'      => $grand_revenue,
        'total_transactions' => $total_tx,
        'daily_avg_revenue'  => $days_in_month > 0 ? round($grand_revenue / $days_in_month, 2) : 0.0,
        'reception'          => $reception,
        'bar'                => $bar,
        'kitchen'            => $kitchen,
        'daily_breakdown'    => $daily_rows,
    ));
}
