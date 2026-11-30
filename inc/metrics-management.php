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
 * AJAX: Verify Manager PIN for /metrics (Admin PIN: 1122 or WP Admin)
 */
add_action('wp_ajax_kc_metrics_verify_pin', 'kc_metrics_ajax_verify_pin');
add_action('wp_ajax_nopriv_kc_metrics_verify_pin', 'kc_metrics_ajax_verify_pin');
function kc_metrics_ajax_verify_pin() {
    $pin = isset($_POST['pin']) ? sanitize_text_field($_POST['pin']) : '';
    $stored_admin_pin = get_option('kc_hotel_admin_pin', '1122');

    if ($pin === '1122' || $pin === $stored_admin_pin || (is_user_logged_in() && current_user_can('manage_options'))) {
        wp_send_json_success(array(
            'token'   => wp_create_nonce('kc_metrics_manager_session'),
            'message' => 'Manager Dashboard Unlocked',
        ));
    }

    wp_send_json_error(array('message' => 'Invalid Manager PIN. Please enter Manager PIN (1122).'));
}

/**
 * Helper: Check if a DB table exists safely
 */
function kc_metrics_table_exists($table_name) {
    global $wpdb;
    return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) === $table_name;
}

/**
 * Helper: Resolve date filter start datetime in WordPress local time
 */
function kc_metrics_get_date_range($period) {
    $today = current_time('Y-m-d');
    switch ($period) {
        case 'today':
            return array(
                'label' => 'Today (' . date('M j, Y', strtotime($today)) . ')',
                'start' => $today . ' 00:00:00',
            );
        case '7d':
            $start = date('Y-m-d', strtotime('-6 days', strtotime($today)));
            return array(
                'label' => 'Last 7 Days',
                'start' => $start . ' 00:00:00',
            );
        case '30d':
            $start = date('Y-m-01', strtotime($today));
            return array(
                'label' => 'This Month (' . date('F Y', strtotime($today)) . ')',
                'start' => $start . ' 00:00:00',
            );
        case 'all':
        default:
            return array(
                'label' => 'All Time',
                'start' => null,
            );
    }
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

    $period = isset($_REQUEST['period']) ? sanitize_text_field($_REQUEST['period']) : 'today';
    $range  = kc_metrics_get_date_range($period);
    $start  = $range['start'];

    // ------------------------------------------------------------------
    // 1. HOTEL / RECEPTION METRICS
    // ------------------------------------------------------------------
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
        $where_hotel = $start ? $wpdb->prepare('WHERE created_at >= %s', $start) : '';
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
    // 2. BAR & DRINKS METRICS
    // ------------------------------------------------------------------
    $t_bar_orders   = $wpdb->prefix . 'kc_bar_orders';
    $t_bar_products = $wpdb->prefix . 'kc_bar_products';

    $bar = array(
        'orders_count'   => 0,
        'drinks_sold'    => 0,
        'total_revenue'  => 0.0,
        'pos_sales'      => 0.0,
        'cash_sales'     => 0.0,
        'transfer_sales' => 0.0,
        'room_sales'     => 0.0,
        'low_stock'      => array(),
        'top_drinks'     => array(),
        'recent_orders'  => array(),
    );

    if (kc_metrics_table_exists($t_bar_orders)) {
        $where_bar = $start
            ? $wpdb->prepare("WHERE status != 'cancelled' AND created_at >= %s", $start)
            : "WHERE status != 'cancelled'";

        $bar_stats = $wpdb->get_row("
            SELECT
                COUNT(*) AS orders_count,
                COALESCE(SUM(total_items), 0) AS drinks_sold,
                COALESCE(SUM(total_amount), 0) AS total_revenue,
                COALESCE(SUM(CASE WHEN payment_method = 'pos' THEN total_amount ELSE 0 END), 0) AS pos_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN total_amount ELSE 0 END), 0) AS cash_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'transfer' THEN total_amount ELSE 0 END), 0) AS transfer_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'room' THEN total_amount ELSE 0 END), 0) AS room_sales
            FROM $t_bar_orders
            $where_bar
        ");
        if ($bar_stats) {
            $bar['orders_count']   = (int) $bar_stats->orders_count;
            $bar['drinks_sold']    = (int) $bar_stats->drinks_sold;
            $bar['total_revenue']  = (float) $bar_stats->total_revenue;
            $bar['pos_sales']      = (float) $bar_stats->pos_sales;
            $bar['cash_sales']     = (float) $bar_stats->cash_sales;
            $bar['transfer_sales'] = (float) $bar_stats->transfer_sales;
            $bar['room_sales']     = (float) $bar_stats->room_sales;
        }

        // Aggregate top drinks sold in period from items_json
        $order_rows = $wpdb->get_results("SELECT items_json FROM $t_bar_orders $where_bar");
        $drink_tally = array();
        foreach ($order_rows as $row) {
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
        usort($drink_tally, function ($a, $b) {
            return $b['qty'] <=> $a['qty'];
        });
        $bar['top_drinks'] = array_slice($drink_tally, 0, 5);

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

    // ------------------------------------------------------------------
    // 3. KITCHEN & RESTAURANT METRICS
    // ------------------------------------------------------------------
    $t_kitchen_orders = $wpdb->prefix . 'kc_kitchen_orders';
    $kitchen = array(
        'orders_count'   => 0,
        'items_sold'     => 0,
        'total_revenue'  => 0.0,
        'pos_sales'      => 0.0,
        'cash_sales'     => 0.0,
        'transfer_sales' => 0.0,
        'room_sales'     => 0.0,
        'top_dishes'     => array(),
    );

    if (kc_metrics_table_exists($t_kitchen_orders)) {
        $where_k = $start
            ? $wpdb->prepare("WHERE status != 'cancelled' AND created_at >= %s", $start)
            : "WHERE status != 'cancelled'";

        $k_stats = $wpdb->get_row("
            SELECT
                COUNT(*) AS orders_count,
                COALESCE(SUM(total_items), 0) AS items_sold,
                COALESCE(SUM(total_amount), 0) AS total_revenue,
                COALESCE(SUM(CASE WHEN payment_method = 'pos' THEN total_amount ELSE 0 END), 0) AS pos_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN total_amount ELSE 0 END), 0) AS cash_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'transfer' THEN total_amount ELSE 0 END), 0) AS transfer_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'room' THEN total_amount ELSE 0 END), 0) AS room_sales
            FROM $t_kitchen_orders
            $where_k
        ");
        if ($k_stats) {
            $kitchen['orders_count']   = (int) $k_stats->orders_count;
            $kitchen['items_sold']     = (int) $k_stats->items_sold;
            $kitchen['total_revenue']  = (float) $k_stats->total_revenue;
            $kitchen['pos_sales']      = (float) $k_stats->pos_sales;
            $kitchen['cash_sales']     = (float) $k_stats->cash_sales;
            $kitchen['transfer_sales'] = (float) $k_stats->transfer_sales;
            $kitchen['room_sales']     = (float) $k_stats->room_sales;
        }

        $k_rows = $wpdb->get_results("SELECT items_json FROM $t_kitchen_orders $where_k");
        $dish_tally = array();
        foreach ($k_rows as $row) {
            $items = json_decode($row->items_json, true);
            if (!is_array($items)) continue;
            foreach ($items as $item) {
                $name = isset($item['name']) ? $item['name'] : 'Dish';
                $qty  = isset($item['qty']) ? (int) $item['qty'] : 1;
                $amt  = isset($item['subtotal']) ? (float) $item['subtotal'] : ((float) ($item['price'] ?? 0) * $qty);
                if (!isset($dish_tally[$name])) {
                    $dish_tally[$name] = array('name' => $name, 'qty' => 0, 'amount' => 0.0);
                }
                $dish_tally[$name]['qty']    += $qty;
                $dish_tally[$name]['amount'] += $amt;
            }
        }
        usort($dish_tally, function ($a, $b) {
            return $b['qty'] <=> $a['qty'];
        });
        $kitchen['top_dishes'] = array_slice($dish_tally, 0, 5);
    }

    $grand_revenue = $hotel['total_collected'] + $bar['total_revenue'] + $kitchen['total_revenue'];

    wp_send_json_success(array(
        'period'        => $period,
        'period_label'  => $range['label'],
        'generated_at'  => current_time('M j, Y g:i A'),
        'grand_revenue' => $grand_revenue,
        'hotel'         => $hotel,
        'bar'           => $bar,
        'kitchen'       => $kitchen,
    ));
}
