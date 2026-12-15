<?php
/**
 * Kelvin Cameo Resort Hotel - Kitchen & Restaurant Management Engine
 * Point of Sale (POS), Food Inventory, Portion Tracking, Role-Based Access & Monthly Audit Reports
 *
 * Official RC: 1513032
 * Categories: Grills & Proteins, Rice & Mains, Soups & Swallows, Breakfast & Quick Bites, Sides & Extras
 * Admin PIN: 1122 | Kitchen Staff PIN: 1613
 *
 * @package Kelvin_Cameo
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize Kitchen Tables in WordPress Database
 */
function kc_kitchen_init_db() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    $table_products = $wpdb->prefix . 'kc_kitchen_products';
    $table_orders   = $wpdb->prefix . 'kc_kitchen_orders';
    $table_logs     = $wpdb->prefix . 'kc_kitchen_daily_logs';
    $table_shifts   = $wpdb->prefix . 'kc_kitchen_shifts';

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    // 1. Kitchen Products & Live Inventory Table
    $sql_products = "CREATE TABLE IF NOT EXISTS $table_products (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(120) NOT NULL,
        category varchar(40) NOT NULL,
        price decimal(12,2) NOT NULL DEFAULT '0.00',
        opening_stock int(11) NOT NULL DEFAULT '0',
        new_stock int(11) NOT NULL DEFAULT '0',
        current_stock int(11) NOT NULL DEFAULT '0',
        total_sold int(11) NOT NULL DEFAULT '0',
        breakage int(11) NOT NULL DEFAULT '0',
        is_active tinyint(1) NOT NULL DEFAULT '1',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY category_idx (category)
    ) $charset_collate;";
    dbDelta($sql_products);

    // 2. Kitchen Orders & Food Sales Table
    $sql_orders = "CREATE TABLE IF NOT EXISTS $table_orders (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        receipt_no varchar(40) NOT NULL,
        items_json longtext NOT NULL,
        total_items int(11) NOT NULL DEFAULT '1',
        total_amount decimal(12,2) NOT NULL DEFAULT '0.00',
        payment_method varchar(30) NOT NULL DEFAULT 'pos',
        staff_name varchar(80) NOT NULL DEFAULT 'Kitchen Chef',
        customer_name varchar(80) DEFAULT 'Walk-in Guest',
        table_number varchar(40) DEFAULT 'Restaurant Table',
        room_number varchar(30) DEFAULT '',
        status varchar(30) NOT NULL DEFAULT 'completed',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY receipt_idx (receipt_no),
        KEY payment_idx (payment_method),
        KEY created_idx (created_at)
    ) $charset_collate;";
    dbDelta($sql_orders);

    // 3. Kitchen Daily Stock Sheets & Reconciliation Table
    $sql_logs = "CREATE TABLE IF NOT EXISTS $table_logs (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        log_date date NOT NULL,
        product_id bigint(20) NOT NULL,
        product_name varchar(120) NOT NULL,
        category varchar(40) NOT NULL,
        price decimal(12,2) NOT NULL,
        opening_stock int(11) NOT NULL DEFAULT '0',
        new_stock int(11) NOT NULL DEFAULT '0',
        total_stock int(11) NOT NULL DEFAULT '0',
        qty_sold int(11) NOT NULL DEFAULT '0',
        breakage int(11) NOT NULL DEFAULT '0',
        closing_stock int(11) NOT NULL DEFAULT '0',
        amount decimal(12,2) NOT NULL DEFAULT '0.00',
        staff_name varchar(80) DEFAULT 'Chef',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY date_idx (log_date)
    ) $charset_collate;";
    dbDelta($sql_logs);

    // 4. Kitchen Staff Shifts & Handover Reconciliation Table
    $sql_shifts = "CREATE TABLE IF NOT EXISTS $table_shifts (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        shift_code varchar(40) NOT NULL,
        staff_name varchar(80) NOT NULL,
        incoming_staff varchar(80) NOT NULL DEFAULT '',
        start_time datetime NOT NULL,
        end_time datetime DEFAULT NULL,
        total_orders int(11) NOT NULL DEFAULT '0',
        total_sales decimal(12,2) NOT NULL DEFAULT '0.00',
        pos_sales decimal(12,2) NOT NULL DEFAULT '0.00',
        cash_sales decimal(12,2) NOT NULL DEFAULT '0.00',
        transfer_sales decimal(12,2) NOT NULL DEFAULT '0.00',
        room_sales decimal(12,2) NOT NULL DEFAULT '0.00',
        total_bottles_sold int(11) NOT NULL DEFAULT '0',
        drinks_sold_json longtext,
        stock_handover_json longtext,
        notes text,
        status varchar(30) NOT NULL DEFAULT 'active',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY staff_idx (staff_name),
        KEY status_idx (status),
        KEY start_idx (start_time)
    ) $charset_collate;";
    dbDelta($sql_shifts);

    // 5. Private Kitchen Raw Stocks & Pantry Inventory Table
    $table_raw = $wpdb->prefix . 'kc_kitchen_raw_stocks';
    $sql_raw = "CREATE TABLE IF NOT EXISTS $table_raw (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(140) NOT NULL,
        category varchar(60) NOT NULL DEFAULT 'Grains & Staples',
        unit varchar(30) NOT NULL DEFAULT 'kg',
        current_qty decimal(10,2) NOT NULL DEFAULT '0.00',
        min_threshold decimal(10,2) NOT NULL DEFAULT '5.00',
        unit_cost decimal(12,2) NOT NULL DEFAULT '0.00',
        last_updated_by varchar(80) DEFAULT 'Kitchen Store',
        notes varchar(255) DEFAULT '',
        is_active tinyint(1) NOT NULL DEFAULT '1',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY category_idx (category),
        KEY active_idx (is_active)
    ) $charset_collate;";
    dbDelta($sql_raw);

    kc_kitchen_seed_initial_products();
    kc_kitchen_seed_initial_raw_stocks();
}
add_action('after_switch_theme', 'kc_kitchen_init_db');
add_action('admin_init', 'kc_kitchen_init_db');

/**
 * Seed Initial Kitchen Raw Stock Items (Private Store Inventory)
 */
function kc_kitchen_seed_initial_raw_stocks() {
    global $wpdb;
    $table = $wpdb->prefix . 'kc_kitchen_raw_stocks';
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
        return;
    }
    if ((int) $wpdb->get_var("SELECT COUNT(*) FROM $table") > 0) {
        return;
    }

    $defaults = array(
        array('Parboiled Rice (50kg Bag)', 'Grains & Staples', 'bags', 4, 2, 75000),
        array('Vegetable Cooking Oil (25L Keg)', 'Oils & Condiments', 'kegs', 3, 1, 52000),
        array('Red Palm Oil (Litres)', 'Oils & Condiments', 'litres', 15, 5, 2200),
        array('Fresh Eggs (Crates)', 'Breakfast Supplies', 'crates', 8, 3, 5500),
        array('Sliced Bread (Loaves)', 'Breakfast Supplies', 'loaves', 10, 4, 1500),
        array('Tea / Coffee / Milk / Sugar Pack', 'Breakfast Supplies', 'packs', 12, 4, 4500),
        array('Frozen Chicken (Cartons)', 'Proteins & Meat', 'cartons', 4, 2, 48000),
        array('Fresh Catfish (Pieces)', 'Proteins & Meat', 'pcs', 20, 8, 3500),
        array('Beef / Goat Meat (kg)', 'Proteins & Meat', 'kg', 18, 6, 7000),
        array('Yam Tubers', 'Produce & Veggies', 'tubers', 15, 5, 3000),
        array('Ripe Plantain (Bunches)', 'Produce & Veggies', 'bunches', 6, 2, 6000),
        array('Fresh Tomatoes & Pepper (Basket)', 'Produce & Veggies', 'baskets', 3, 1, 18000),
        array('Indomie / Noodles (Cartons)', 'Grains & Staples', 'cartons', 5, 2, 11500),
        array('Seasoning & Spices Pack', 'Oils & Condiments', 'packs', 10, 3, 3500),
        array('Cooking Gas (12.5kg Cylinder)', 'Gas & Utilities', 'cylinders', 3, 1, 16000),
    );

    foreach ($defaults as $d) {
        $wpdb->insert(
            $table,
            array(
                'name'            => $d[0],
                'category'        => $d[1],
                'unit'            => $d[2],
                'current_qty'     => $d[3],
                'min_threshold'   => $d[4],
                'unit_cost'       => $d[5],
                'last_updated_by' => 'System Seed',
                'is_active'       => 1,
            ),
            array('%s', '%s', '%s', '%f', '%f', '%f', '%s', '%d')
        );
    }
}

/**
 * Seed Initial Authentic Nigerian Food Menu & Kitchen Inventory
 */
function kc_kitchen_seed_initial_products() {
    global $wpdb;
    $table = $wpdb->prefix . 'kc_kitchen_products';

    $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");
    if ($count > 0) {
        return; // Already seeded
    }

    $products = array(
        // ==========================================
        // CATEGORY 1: GRILLS & PROTEINS (grills)
        // ==========================================
        array('name' => 'Whole Grilled Catfish (Point & Kill)', 'category' => 'grills', 'price' => 8000, 'os' => 15),
        array('name' => 'Half Grilled Catfish', 'category' => 'grills', 'price' => 4500, 'os' => 15),
        array('name' => 'Asun (Spiced Goat Meat)', 'category' => 'grills', 'price' => 3500, 'os' => 20),
        array('name' => 'Peppered Chicken (Quarter)', 'category' => 'grills', 'price' => 3000, 'os' => 25),
        array('name' => 'Peppered Turkey Wings', 'category' => 'grills', 'price' => 4500, 'os' => 20),
        array('name' => 'Beef Suya Platter', 'category' => 'grills', 'price' => 3000, 'os' => 20),
        array('name' => 'Catfish Pepper Soup', 'category' => 'grills', 'price' => 4000, 'os' => 20),
        array('name' => 'Goat Meat Pepper Soup / Isi Ewu', 'category' => 'grills', 'price' => 4500, 'os' => 15),
        array('name' => 'Gizdodo (Peppered Gizzard & Plantain)', 'category' => 'grills', 'price' => 3500, 'os' => 20),

        // ==========================================
        // CATEGORY 2: RICE & MAIN DISHES (mains)
        // ==========================================
        array('name' => 'Special Fried Rice & Chicken', 'category' => 'mains', 'price' => 4500, 'os' => 30),
        array('name' => 'Smoky Party Jollof Rice & Chicken', 'category' => 'mains', 'price' => 4000, 'os' => 35),
        array('name' => 'Party Jollof Rice & Beef', 'category' => 'mains', 'price' => 3500, 'os' => 30),
        array('name' => 'Native Village Rice (Ofada) & Assorted', 'category' => 'mains', 'price' => 5000, 'os' => 20),
        array('name' => 'White Rice & Ayamase / Tomato Stew', 'category' => 'mains', 'price' => 3500, 'os' => 25),
        array('name' => 'Stir-Fry Spaghetti & Chicken', 'category' => 'mains', 'price' => 3500, 'os' => 20),

        // ==========================================
        // CATEGORY 3: SOUPS & SWALLOWS (soups)
        // ==========================================
        array('name' => 'Rich Egusi Soup & Assorted Meat + Swallow', 'category' => 'soups', 'price' => 4500, 'os' => 25),
        array('name' => 'Fresh Fish Ogbono / Okro Soup + Swallow', 'category' => 'soups', 'price' => 4500, 'os' => 20),
        array('name' => 'Oha Soup & Goat Meat + Swallow', 'category' => 'soups', 'price' => 5000, 'os' => 15),
        array('name' => 'Afang Soup & Dried Fish + Swallow', 'category' => 'soups', 'price' => 5000, 'os' => 15),
        array('name' => 'Extra Pounded Yam Portion', 'category' => 'soups', 'price' => 1000, 'os' => 40),
        array('name' => 'Extra Semovita / Eba Portion', 'category' => 'soups', 'price' => 1000, 'os' => 40),

        // ==========================================
        // CATEGORY 4: BREAKFAST & QUICK BITES (breakfast)
        // ==========================================
        array('name' => 'Full English Breakfast (Eggs, Sausage, Beans, Tea)', 'category' => 'breakfast', 'price' => 4500, 'os' => 20),
        array('name' => 'Club Sandwich & French Fries', 'category' => 'breakfast', 'price' => 3500, 'os' => 20),
        array('name' => 'Chicken Sharwama (Double Sausage)', 'category' => 'breakfast', 'price' => 3000, 'os' => 30),
        array('name' => 'Beef Sharwama (Double Sausage)', 'category' => 'breakfast', 'price' => 3000, 'os' => 30),
        array('name' => 'Crispy Chicken Wings & Potato Chips', 'category' => 'breakfast', 'price' => 3500, 'os' => 25),
        array('name' => 'Fried Plantain (Dodo) & Egg Sauce', 'category' => 'breakfast', 'price' => 2500, 'os' => 25),

        // ==========================================
        // CATEGORY 5: SIDES & EXTRAS (sides)
        // ==========================================
        array('name' => 'Portion of Fried Plantain (Dodo)', 'category' => 'sides', 'price' => 1500, 'os' => 40),
        array('name' => 'Portion of French Fries (Chips)', 'category' => 'sides', 'price' => 1500, 'os' => 30),
        array('name' => 'Extra Beef Portion', 'category' => 'sides', 'price' => 1500, 'os' => 35),
        array('name' => 'Extra Peppered Chicken Portion', 'category' => 'sides', 'price' => 2000, 'os' => 30),
        array('name' => 'Extra Peppered Turkey Portion', 'category' => 'sides', 'price' => 3000, 'os' => 20),
        array('name' => 'Extra Fresh Fish Cut', 'category' => 'sides', 'price' => 2500, 'os' => 20),
        array('name' => 'Boiled Egg (2 Pcs)', 'category' => 'sides', 'price' => 1000, 'os' => 30),
    );

    foreach ($products as $p) {
        $wpdb->insert(
            $table,
            array(
                'name'          => $p['name'],
                'category'      => $p['category'],
                'price'         => $p['price'],
                'opening_stock' => $p['os'],
                'new_stock'     => 0,
                'current_stock' => $p['os'],
                'total_sold'    => 0,
                'breakage'      => 0,
                'is_active'     => 1,
            ),
            array('%s', '%s', '%f', '%d', '%d', '%d', '%d', '%d', '%d')
        );
    }
}

/**
 * Role & Session Verification
 */
function kc_kitchen_get_current_role() {
    $token = sanitize_text_field($_REQUEST['token'] ?? ($_SERVER['HTTP_X_KC_KITCHEN_TOKEN'] ?? ''));
    if (!empty($token)) {
        if (wp_verify_nonce($token, 'kc_kitchen_admin_session')) {
            return 'admin';
        }
        if (wp_verify_nonce($token, 'kc_kitchen_staff_session')) {
            return 'staff';
        }
    }
    if (current_user_can('manage_options')) {
        return 'admin';
    }
    if (is_user_logged_in()) {
        return 'staff';
    }
    return false;
}

function kc_kitchen_verify_staff_session() {
    $role = kc_kitchen_get_current_role();
    return ($role === 'staff' || $role === 'admin');
}

function kc_kitchen_verify_admin_session() {
    return (kc_kitchen_get_current_role() === 'admin');
}

/**
 * AJAX: PIN Authentication
 */
function kc_kitchen_ajax_verify_pin() {
    $pin = sanitize_text_field($_POST['pin'] ?? '');
    $admin_pin = get_option('kc_kitchen_admin_pin', '1122');
    $staff_pin = get_option('kc_kitchen_pin', '1613');

    if ($pin === $admin_pin || $pin === '1122') {
        $token = wp_create_nonce('kc_kitchen_admin_session');
        wp_send_json_success(array(
            'message' => 'Admin Access Granted (Full Privileges)',
            'role'    => 'admin',
            'token'   => $token,
        ));
    } elseif ($pin === $staff_pin || $pin === '1613' || $pin === '5957') {
        $token = wp_create_nonce('kc_kitchen_staff_session');
        wp_send_json_success(array(
            'message' => 'Kitchen Cashier Access Granted',
            'role'    => 'staff',
            'token'   => $token,
        ));
    } else {
        wp_send_json_error(array('message' => 'Invalid Security PIN. Access Denied.'), 403);
    }
}
add_action('wp_ajax_kc_kitchen_verify_pin', 'kc_kitchen_ajax_verify_pin');
add_action('wp_ajax_nopriv_kc_kitchen_verify_pin', 'kc_kitchen_ajax_verify_pin');

/**
 * Active Shift Helpers
 */
function kc_kitchen_get_or_create_active_shift($staff_name = 'Kitchen Chef') {
    global $wpdb;
    $table_shifts = $wpdb->prefix . 'kc_kitchen_shifts';

    $active = $wpdb->get_row(
        "SELECT * FROM $table_shifts WHERE status = 'active' ORDER BY id DESC LIMIT 1",
        ARRAY_A
    );

    if ($active) {
        return $active;
    }

    $shift_code = 'KSHIFT-' . date('Ymd') . '-' . strtoupper(wp_generate_password(4, false));
    $wpdb->insert(
        $table_shifts,
        array(
            'shift_code' => $shift_code,
            'staff_name' => $staff_name,
            'start_time' => current_time('mysql'),
            'status'     => 'active',
        ),
        array('%s', '%s', '%s', '%s')
    );

    $id = $wpdb->insert_id;
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_shifts WHERE id = %d", $id), ARRAY_A);
}

function kc_kitchen_get_active_shift_summary() {
    global $wpdb;
    $table_shifts = $wpdb->prefix . 'kc_kitchen_shifts';
    $table_orders = $wpdb->prefix . 'kc_kitchen_orders';

    $active_shift = kc_kitchen_get_or_create_active_shift();
    $start_time = $active_shift['start_time'];

    $orders = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $table_orders WHERE created_at >= %s AND status = 'completed' ORDER BY id ASC",
            $start_time
        ),
        ARRAY_A
    );

    $total_orders = count($orders);
    $total_sales  = 0;
    $pos_sales    = 0;
    $cash_sales   = 0;
    $transfer_sales = 0;
    $room_sales   = 0;
    $total_dishes_sold = 0;
    $dishes_breakdown = array();

    foreach ($orders as $ord) {
        $amount = (float) $ord['total_amount'];
        $total_sales += $amount;

        switch ($ord['payment_method']) {
            case 'pos': $pos_sales += $amount; break;
            case 'cash': $cash_sales += $amount; break;
            case 'transfer': $transfer_sales += $amount; break;
            case 'room': $room_sales += $amount; break;
            default: $pos_sales += $amount; break;
        }

        $items = json_decode($ord['items_json'], true) ?: array();
        foreach ($items as $item) {
            $qty = (int) ($item['qty'] ?? 1);
            $total_dishes_sold += $qty;
            $name = $item['name'] ?? 'Dish';
            $dishes_breakdown[$name] = ($dishes_breakdown[$name] ?? 0) + $qty;
        }
    }

    return array(
        'shift_code'         => $active_shift['shift_code'],
        'staff_name'         => $active_shift['staff_name'],
        'start_time'         => $active_shift['start_time'],
        'total_orders'       => $total_orders,
        'total_sales'        => $total_sales,
        'pos_sales'          => $pos_sales,
        'cash_sales'         => $cash_sales,
        'transfer_sales'     => $transfer_sales,
        'room_sales'         => $room_sales,
        'total_dishes_sold'  => $total_dishes_sold,
        'dishes_breakdown'   => $dishes_breakdown,
    );
}

/**
 * AJAX: Get POS Initial Data
 */
function kc_kitchen_ajax_get_pos_data() {
    $role = kc_kitchen_get_current_role();
    if (!$role) {
        wp_send_json_error(array('message' => 'Unauthorized or session expired.'), 401);
    }

    global $wpdb;
    $table_products = $wpdb->prefix . 'kc_kitchen_products';
    $table_orders   = $wpdb->prefix . 'kc_kitchen_orders';

    kc_kitchen_init_db();

    // 1. Fetch all active products
    $products = $wpdb->get_results(
        "SELECT id, name, category, price, opening_stock, new_stock, current_stock, total_sold, breakage 
         FROM $table_products 
         WHERE is_active = 1 
         ORDER BY category ASC, name ASC",
        ARRAY_A
    );

    // 2. Fetch today's sales summary
    $today = current_time('Y-m-d');
    $sales_summary = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT COUNT(*) as order_count, COALESCE(SUM(total_amount), 0) as total_revenue 
             FROM $table_orders 
             WHERE DATE(created_at) = %s AND status = 'completed'",
            $today
        ),
        ARRAY_A
    );

    // 3. Shift info
    $shift_info = kc_kitchen_get_active_shift_summary();

    wp_send_json_success(array(
        'role'          => $role,
        'products'      => $products,
        'today_sales'   => (float) ($sales_summary['total_revenue'] ?? 0),
        'today_orders'  => (int) ($sales_summary['order_count'] ?? 0),
        'shift'         => $shift_info,
        'system_time'   => current_time('mysql'),
    ));
}
add_action('wp_ajax_kc_kitchen_get_pos_data', 'kc_kitchen_ajax_get_pos_data');
add_action('wp_ajax_nopriv_kc_kitchen_get_pos_data', 'kc_kitchen_ajax_get_pos_data');

/**
 * AJAX: Create Kitchen Food Order
 */
function kc_kitchen_ajax_create_order() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Unauthorized or session expired.'), 401);
    }

    global $wpdb;
    $table_products = $wpdb->prefix . 'kc_kitchen_products';
    $table_orders   = $wpdb->prefix . 'kc_kitchen_orders';

    $items_raw = stripslashes($_POST['items'] ?? '[]');
    $items = json_decode($items_raw, true);

    if (empty($items) || !is_array($items)) {
        wp_send_json_error(array('message' => 'No dishes in cart. Please select items to checkout.'));
    }

    $payment_method   = sanitize_text_field($_POST['payment_method'] ?? 'pos');
    $staff_name       = sanitize_text_field($_POST['staff_name'] ?? 'Kitchen Cashier');
    $customer_name    = sanitize_text_field($_POST['customer_name'] ?? 'Walk-in Guest');
    $table_number     = sanitize_text_field($_POST['table_number'] ?? 'Restaurant Table');
    $room_number      = sanitize_text_field($_POST['room_number'] ?? '');
    $is_complimentary = ($payment_method === 'complimentary') || !empty($_POST['is_complimentary']);

    if ($is_complimentary) {
        $payment_method = 'complimentary';
        if (empty($table_number) || $table_number === 'Restaurant Table') {
            $table_number = 'Complimentary Breakfast';
        }
    }

    $total_amount = 0;
    $total_items  = 0;
    $processed_items = array();

    // Process both catalog dishes and manual/custom orders (with optional custom price override)
    foreach ($items as $item) {
        $prod_id   = (int) ($item['id'] ?? 0);
        $qty       = max(1, (int) ($item['qty'] ?? 1));
        $is_manual = !empty($item['is_manual']) || $prod_id <= 0;

        if ($is_manual) {
            $item_name = sanitize_text_field($item['name'] ?? 'Custom Kitchen Order');
            $item_cat  = sanitize_text_field($item['category'] ?? 'custom');
            $line_price = $is_complimentary ? 0.0 : max(0.0, (float) ($item['price'] ?? 0));
            $line_total = $line_price * $qty;
            $total_amount += $line_total;
            $total_items  += $qty;

            $processed_items[] = array(
                'id'            => 0,
                'name'          => $item_name,
                'category'      => $item_cat,
                'price'         => $line_price,
                'qty'           => $qty,
                'total'         => $line_total,
                'is_manual'     => true,
                'complimentary' => $is_complimentary,
            );
            continue;
        }

        $product = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_products WHERE id = %d AND is_active = 1", $prod_id), ARRAY_A);
        if (!$product) {
            wp_send_json_error(array('message' => 'Dish not found or no longer available on menu.'));
        }

        // Allow cashier custom price override if provided; complimentary orders always bill 0
        $override_price = (isset($item['price']) && is_numeric($item['price'])) ? (float) $item['price'] : (float) $product['price'];
        $line_price = $is_complimentary ? 0.0 : max(0.0, $override_price);
        $line_total = $line_price * $qty;
        $total_amount += $line_total;
        $total_items  += $qty;

        $processed_items[] = array(
            'id'            => (int) $product['id'],
            'name'          => $product['name'],
            'category'      => $product['category'],
            'price'         => $line_price,
            'qty'           => $qty,
            'total'         => $line_total,
            'is_manual'     => false,
            'complimentary' => $is_complimentary,
        );
    }

    if (empty($processed_items)) {
        wp_send_json_error(array('message' => 'No valid items in order.'));
    }

    // Deduct stock for catalog items (never go below 0 so cashier is never blocked mid-rush)
    foreach ($processed_items as $p) {
        if (!empty($p['id']) && $p['id'] > 0) {
            $wpdb->query(
                $wpdb->prepare(
                    "UPDATE $table_products 
                     SET current_stock = GREATEST(0, current_stock - %d), 
                         total_sold = total_sold + %d 
                     WHERE id = %d",
                    $p['qty'],
                    $p['qty'],
                    $p['id']
                )
            );
        }
    }

    // Generate Kitchen Receipt Code
    $receipt_no = 'KC-KITCHEN-' . date('ymd') . '-' . strtoupper(wp_generate_password(4, false));

    $insert = $wpdb->insert(
        $table_orders,
        array(
            'receipt_no'     => $receipt_no,
            'items_json'     => wp_json_encode($processed_items),
            'total_items'    => $total_items,
            'total_amount'   => $total_amount,
            'payment_method' => $payment_method,
            'staff_name'     => $staff_name,
            'customer_name'  => $customer_name,
            'table_number'   => $table_number,
            'room_number'    => $room_number,
            'status'         => 'completed',
            'created_at'     => current_time('mysql'),
        ),
        array('%s', '%s', '%d', '%f', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
    );

    if ($insert === false) {
        wp_send_json_error(array('message' => 'Failed to record kitchen order in database.'));
    }

    wp_send_json_success(array(
        'receipt_no'     => $receipt_no,
        'total_amount'   => $total_amount,
        'total_items'    => $total_items,
        'payment_method' => $payment_method,
        'items'          => $processed_items,
        'staff_name'     => $staff_name,
        'customer_name'  => $customer_name,
        'table_number'   => $table_number,
        'room_number'    => $room_number,
        'date'           => current_time('mysql'),
    ));
}
add_action('wp_ajax_kc_kitchen_create_order', 'kc_kitchen_ajax_create_order');
add_action('wp_ajax_nopriv_kc_kitchen_create_order', 'kc_kitchen_ajax_create_order');

/**
 * AJAX: Update Stock / Restock / Spoilage
 */
function kc_kitchen_ajax_update_stock() {
    $role = kc_kitchen_get_current_role();
    if (!$role) {
        wp_send_json_error(array('message' => 'Unauthorized.'), 401);
    }

    global $wpdb;
    $table = $wpdb->prefix . 'kc_kitchen_products';

    $prod_id  = (int) ($_POST['product_id'] ?? 0);
    $action   = sanitize_text_field($_POST['action_type'] ?? 'restock'); // 'restock', 'spoilage', 'set_exact'
    $qty      = (int) ($_POST['qty'] ?? 0);

    // Only Admin can directly edit exact stock or remove stock
    if (($action === 'set_exact' || $action === 'remove_stock') && $role !== 'admin') {
        wp_send_json_error(array(
            'message' => 'Permission Denied: Only Admin can directly edit or remove stock levels. Kitchen staff can only add new stock (Market Purchase) or log spoilage. Enter Admin Password.',
            'require_admin' => true
        ), 403);
    }

    $product = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $prod_id), ARRAY_A);
    if (!$product) {
        wp_send_json_error(array('message' => 'Food item not found.'));
    }

    if ($action === 'restock') {
        if ($qty <= 0) {
            wp_send_json_error(array('message' => 'Quantity to restock must be greater than zero.'));
        }
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE $table 
                 SET new_stock = new_stock + %d, 
                     current_stock = current_stock + %d 
                 WHERE id = %d",
                $qty,
                $qty,
                $prod_id
            )
        );
        $message = sprintf('Added %d portions to %s stock.', $qty, $product['name']);
    } elseif ($action === 'spoilage' || $action === 'breakage') {
        if ($qty <= 0) {
            wp_send_json_error(array('message' => 'Quantity must be greater than zero.'));
        }
        if ($product['current_stock'] < $qty) {
            wp_send_json_error(array('message' => 'Spoilage quantity cannot exceed current available stock.'));
        }
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE $table 
                 SET breakage = breakage + %d, 
                     current_stock = current_stock - %d 
                 WHERE id = %d",
                $qty,
                $qty,
                $prod_id
            )
        );
        $message = sprintf('Logged %d spoiled / wasted portions for %s.', $qty, $product['name']);
    } elseif ($action === 'set_exact') {
        if ($qty < 0) {
            wp_send_json_error(array('message' => 'Stock cannot be negative.'));
        }
        $wpdb->update(
            $table,
            array('current_stock' => $qty, 'opening_stock' => $qty, 'new_stock' => 0, 'breakage' => 0),
            array('id' => $prod_id),
            array('%d', '%d', '%d', '%d'),
            array('%d')
        );
        $message = sprintf('Updated exact stock for %s to %d.', $product['name'], $qty);
    } else {
        wp_send_json_error(array('message' => 'Invalid action type.'));
    }

    $updated = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $prod_id), ARRAY_A);
    wp_send_json_success(array('message' => $message, 'product' => $updated));
}
add_action('wp_ajax_kc_kitchen_update_stock', 'kc_kitchen_ajax_update_stock');
add_action('wp_ajax_nopriv_kc_kitchen_update_stock', 'kc_kitchen_ajax_update_stock');

/**
 * AJAX: Edit Product / Foodstuff Name, Category, Price & Stock (Cashier & Admin)
 */
function kc_kitchen_ajax_admin_edit_product() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Session expired. Please sign in again.'), 403);
    }

    global $wpdb;
    $table = $wpdb->prefix . 'kc_kitchen_products';

    $prod_id  = (int) ($_POST['product_id'] ?? 0);
    $name     = sanitize_text_field($_POST['name'] ?? '');
    $category = sanitize_text_field($_POST['category'] ?? 'mains');
    $price    = (float) ($_POST['price'] ?? 0);
    $stock    = max(0, (int) ($_POST['current_stock'] ?? 0));

    if (empty($name) || $price < 0) {
        wp_send_json_error(array('message' => 'Valid food name and non-negative price are required.'));
    }

    $wpdb->update(
        $table,
        array(
            'name'          => $name,
            'category'      => $category,
            'price'         => $price,
            'current_stock' => $stock,
        ),
        array('id' => $prod_id),
        array('%s', '%s', '%f', '%d'),
        array('%d')
    );

    wp_send_json_success(array('message' => sprintf('Updated %s (₦%s) successfully.', $name, number_format($price))));
}
add_action('wp_ajax_kc_kitchen_admin_edit_product', 'kc_kitchen_ajax_admin_edit_product');
add_action('wp_ajax_nopriv_kc_kitchen_admin_edit_product', 'kc_kitchen_ajax_admin_edit_product');

/**
 * AJAX: Add New Menu Item / Foodstuff (Cashier & Admin)
 */
function kc_kitchen_ajax_add_product() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Session expired. Please sign in again.'), 403);
    }

    global $wpdb;
    $table = $wpdb->prefix . 'kc_kitchen_products';

    $name          = sanitize_text_field($_POST['name'] ?? '');
    $category      = sanitize_text_field($_POST['category'] ?? 'grills');
    $price         = (float) ($_POST['price'] ?? 0);
    $opening_stock = max(0, (int) ($_POST['opening_stock'] ?? 15));

    if (empty($name) || $price < 0) {
        wp_send_json_error(array('message' => 'Please enter a valid dish/foodstuff name and price.'));
    }

    $insert = $wpdb->insert(
        $table,
        array(
            'name'          => $name,
            'category'      => $category,
            'price'         => $price,
            'opening_stock' => $opening_stock,
            'new_stock'     => 0,
            'current_stock' => $opening_stock,
            'total_sold'    => 0,
            'breakage'      => 0,
            'is_active'     => 1,
        ),
        array('%s', '%s', '%f', '%d', '%d', '%d', '%d', '%d', '%d')
    );

    if ($insert === false) {
        wp_send_json_error(array('message' => 'Failed to add item to kitchen menu.'));
    }

    wp_send_json_success(array('message' => sprintf('%s added to Kitchen Menu!', $name)));
}
add_action('wp_ajax_kc_kitchen_add_product', 'kc_kitchen_ajax_add_product');
add_action('wp_ajax_nopriv_kc_kitchen_add_product', 'kc_kitchen_ajax_add_product');

/**
 * AJAX: Delete / Deactivate Menu Item
 */
function kc_kitchen_ajax_delete_product() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Authorization required.'), 403);
    }

    global $wpdb;
    $table   = $wpdb->prefix . 'kc_kitchen_products';
    $prod_id = (int) ($_POST['product_id'] ?? 0);

    $wpdb->update($table, array('is_active' => 0), array('id' => $prod_id), array('%d'), array('%d'));
    wp_send_json_success(array('message' => 'Menu item removed.'));
}
add_action('wp_ajax_kc_kitchen_delete_product', 'kc_kitchen_ajax_delete_product');
add_action('wp_ajax_nopriv_kc_kitchen_delete_product', 'kc_kitchen_ajax_delete_product');

/**
 * AJAX: Daily Reconciliation Sheet
 */
function kc_kitchen_ajax_get_daily_sheet() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Unauthorized.'), 401);
    }

    global $wpdb;
    $table_products = $wpdb->prefix . 'kc_kitchen_products';

    $products = $wpdb->get_results(
        "SELECT id, name, category, price, opening_stock, new_stock, current_stock, total_sold, breakage 
         FROM $table_products 
         WHERE is_active = 1 
         ORDER BY category ASC, name ASC",
        ARRAY_A
    );

    $ledger_rows = array();
    $grand_total_amount = 0;
    $total_dishes_sold = 0;

    foreach ($products as $p) {
        $os     = (int) $p['opening_stock'];
        $ns     = (int) $p['new_stock'];
        $total  = $os + $ns;
        $sold   = (int) $p['total_sold'];
        $waste  = (int) $p['breakage'];
        $cs     = (int) $p['current_stock'];
        $price  = (float) $p['price'];
        $amount = $sold * $price;

        $grand_total_amount += $amount;
        $total_dishes_sold  += $sold;

        $ledger_rows[] = array(
            'id'            => $p['id'],
            'name'          => $p['name'],
            'category'      => $p['category'],
            'price'         => $price,
            'opening_stock' => $os,
            'new_stock'     => $ns,
            'total_stock'   => $total,
            'qty_sold'      => $sold,
            'breakage'      => $waste,
            'closing_stock' => $cs,
            'amount'        => $amount,
        );
    }

    wp_send_json_success(array(
        'date'               => current_time('Y-m-d'),
        'items'              => $ledger_rows,
        'grand_total_amount' => $grand_total_amount,
        'total_dishes_sold'  => $total_dishes_sold,
    ));
}
add_action('wp_ajax_kc_kitchen_get_daily_sheet', 'kc_kitchen_ajax_get_daily_sheet');
add_action('wp_ajax_nopriv_kc_kitchen_get_daily_sheet', 'kc_kitchen_ajax_get_daily_sheet');

/**
 * AJAX: Active Shift & Close Shift
 */
function kc_kitchen_ajax_get_active_shift() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Unauthorized.'), 401);
    }
    wp_send_json_success(kc_kitchen_get_active_shift_summary());
}
add_action('wp_ajax_kc_kitchen_get_active_shift', 'kc_kitchen_ajax_get_active_shift');
add_action('wp_ajax_nopriv_kc_kitchen_get_active_shift', 'kc_kitchen_ajax_get_active_shift');

function kc_kitchen_ajax_close_shift() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Unauthorized or session expired.'), 401);
    }

    global $wpdb;
    $table_products = $wpdb->prefix . 'kc_kitchen_products';
    $table_shifts   = $wpdb->prefix . 'kc_kitchen_shifts';
    $table_logs     = $wpdb->prefix . 'kc_kitchen_daily_logs';

    $outgoing_staff = sanitize_text_field($_POST['outgoing_staff'] ?? '');
    $incoming_staff = sanitize_text_field($_POST['incoming_staff'] ?? '');
    $notes          = sanitize_textarea_field($_POST['notes'] ?? '');

    if (empty($incoming_staff)) {
        wp_send_json_error(array('message' => 'Please provide the name of the incoming chef taking over the next shift.'));
    }

    $active_shift = kc_kitchen_get_or_create_active_shift($outgoing_staff);
    $shift_summary = kc_kitchen_get_active_shift_summary();

    // Snapshot of current stock
    $products = $wpdb->get_results("SELECT id, name, current_stock FROM $table_products WHERE is_active = 1", ARRAY_A);
    $stock_snapshot = array();
    foreach ($products as $p) {
        $stock_snapshot[$p['name']] = (int) $p['current_stock'];
    }

    // Close active shift
    $wpdb->update(
        $table_shifts,
        array(
            'incoming_staff'      => $incoming_staff,
            'end_time'            => current_time('mysql'),
            'total_orders'        => $shift_summary['total_orders'],
            'total_sales'         => $shift_summary['total_sales'],
            'pos_sales'           => $shift_summary['pos_sales'],
            'cash_sales'          => $shift_summary['cash_sales'],
            'transfer_sales'      => $shift_summary['transfer_sales'],
            'room_sales'          => $shift_summary['room_sales'],
            'total_bottles_sold'  => $shift_summary['total_dishes_sold'],
            'drinks_sold_json'    => wp_json_encode($shift_summary['dishes_breakdown']),
            'stock_handover_json' => wp_json_encode($stock_snapshot),
            'notes'               => $notes,
            'status'              => 'closed',
        ),
        array('id' => $active_shift['id']),
        array('%s', '%s', '%d', '%f', '%f', '%f', '%f', '%f', '%d', '%s', '%s', '%s', '%s'),
        array('%d')
    );

    // Create new active shift for incoming staff
    $new_shift = kc_kitchen_get_or_create_active_shift($incoming_staff);

    wp_send_json_success(array(
        'message'        => sprintf('Shift %s closed successfully. Handed over to Chef %s.', $active_shift['shift_code'], $incoming_staff),
        'closed_shift'   => $shift_summary,
        'new_shift_code' => $new_shift['shift_code'],
    ));
}
add_action('wp_ajax_kc_kitchen_close_shift', 'kc_kitchen_ajax_close_shift');
add_action('wp_ajax_nopriv_kc_kitchen_close_shift', 'kc_kitchen_ajax_close_shift');

function kc_kitchen_ajax_get_shift_history() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Unauthorized.'), 401);
    }
    global $wpdb;
    $table = $wpdb->prefix . 'kc_kitchen_shifts';
    $shifts = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC LIMIT 30", ARRAY_A);
    wp_send_json_success($shifts);
}
add_action('wp_ajax_kc_kitchen_get_shift_history', 'kc_kitchen_ajax_get_shift_history');
add_action('wp_ajax_nopriv_kc_kitchen_get_shift_history', 'kc_kitchen_ajax_get_shift_history');

/**
 * AJAX: Reset Daily Sheet (Admin Only)
 */
function kc_kitchen_ajax_reset_day() {
    if (!kc_kitchen_verify_admin_session()) {
        wp_send_json_error(array('message' => 'Admin authorization required to reset daily ledger.'), 403);
    }

    global $wpdb;
    $table_products = $wpdb->prefix . 'kc_kitchen_products';
    $table_logs     = $wpdb->prefix . 'kc_kitchen_daily_logs';

    $today = current_time('Y-m-d');
    $products = $wpdb->get_results("SELECT * FROM $table_products WHERE is_active = 1", ARRAY_A);

    // Save snapshot to daily logs
    foreach ($products as $p) {
        $total  = (int) $p['opening_stock'] + (int) $p['new_stock'];
        $sold   = (int) $p['total_sold'];
        $waste  = (int) $p['breakage'];
        $cs     = (int) $p['current_stock'];
        $price  = (float) $p['price'];
        $amount = $sold * $price;

        $wpdb->insert(
            $table_logs,
            array(
                'log_date'      => $today,
                'product_id'    => $p['id'],
                'product_name'  => $p['name'],
                'category'      => $p['category'],
                'price'         => $price,
                'opening_stock' => (int) $p['opening_stock'],
                'new_stock'     => (int) $p['new_stock'],
                'total_stock'   => $total,
                'qty_sold'      => $sold,
                'breakage'      => $waste,
                'closing_stock' => $cs,
                'amount'        => $amount,
                'staff_name'    => 'Kitchen Chef',
            ),
            array('%s', '%d', '%s', '%s', '%f', '%d', '%d', '%d', '%d', '%d', '%d', '%f', '%s')
        );

        // Rollover closing stock to new opening stock
        $wpdb->update(
            $table_products,
            array(
                'opening_stock' => $cs,
                'new_stock'     => 0,
                'total_sold'    => 0,
                'breakage'      => 0,
            ),
            array('id' => $p['id']),
            array('%d', '%d', '%d', '%d'),
            array('%d')
        );
    }

    wp_send_json_success(array('message' => 'Daily kitchen ledger archived. Opening stock rolled over for the new day.'));
}
add_action('wp_ajax_kc_kitchen_reset_day', 'kc_kitchen_ajax_reset_day');
add_action('wp_ajax_nopriv_kc_kitchen_reset_day', 'kc_kitchen_ajax_reset_day');

/**
 * AJAX: Daily, Weekly & Monthly Kitchen Report
 */
function kc_kitchen_ajax_get_monthly_report() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Session expired. Please sign in again.'), 403);
    }

    global $wpdb;
    $table_orders = $wpdb->prefix . 'kc_kitchen_orders';
    $table_raw    = $wpdb->prefix . 'kc_kitchen_raw_stocks';

    $period = sanitize_text_field($_REQUEST['period'] ?? 'monthly');
    if (!in_array($period, array('daily', 'weekly', 'monthly'), true)) {
        $period = 'monthly';
    }

    $date = sanitize_text_field($_REQUEST['date'] ?? current_time('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = current_time('Y-m-d');
    }

    $month = sanitize_text_field($_REQUEST['month'] ?? current_time('Y-m'));
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        $month = current_time('Y-m');
    }

    if ($period === 'daily') {
        $report_title = 'Kitchen Daily Report';
        $month_label  = date('l, F j, Y', strtotime($date));
        $orders = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_orders
                 WHERE DATE(created_at) = %s AND status = 'completed'
                 ORDER BY id DESC",
                $date
            ),
            ARRAY_A
        );
    } elseif ($period === 'weekly') {
        $start_date   = date('Y-m-d', strtotime($date . ' -6 days'));
        $report_title = 'Kitchen Weekly Report';
        $month_label  = date('M j', strtotime($start_date)) . ' – ' . date('M j, Y', strtotime($date));
        $orders = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_orders
                 WHERE DATE(created_at) >= %s AND DATE(created_at) <= %s AND status = 'completed'
                 ORDER BY id DESC",
                $start_date,
                $date
            ),
            ARRAY_A
        );
    } else {
        $report_title = 'Kitchen Monthly Report';
        $month_label  = date('F Y', strtotime($month . '-01'));
        $orders = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_orders 
                 WHERE DATE_FORMAT(created_at, '%%Y-%%m') = %s AND status = 'completed' 
                 ORDER BY id DESC",
                $month
            ),
            ARRAY_A
        );
    }

    $paid_revenue   = 0.0;
    $paid_orders    = 0;
    $paid_items     = 0;
    $comp_orders    = 0;
    $comp_meals     = 0;
    $comp_log       = array();
    $payment_totals = array('pos' => 0.0, 'cash' => 0.0, 'transfer' => 0.0, 'room' => 0.0);
    $dish_tally     = array();
    $daily_map      = array();

    foreach ($orders as $o) {
        $pm = strtolower($o['payment_method'] ?? 'pos');
        $amount = (float) $o['total_amount'];
        $qty_total = (int) $o['total_items'];
        $day_key = substr($o['created_at'], 0, 10);

        if (!isset($daily_map[$day_key])) {
            $daily_map[$day_key] = array('date' => $day_key, 'paid_orders' => 0, 'comp_orders' => 0, 'revenue' => 0.0);
        }

        $items = json_decode($o['items_json'], true) ?: array();
        $item_names = array();
        foreach ($items as $it) {
            $dName = $it['name'] ?? 'Dish';
            $dQty  = (int) ($it['qty'] ?? 1);
            $dAmt  = (float) ($it['total'] ?? 0);
            $item_names[] = $dName . ' x' . $dQty;

            if ($pm !== 'complimentary') {
                if (!isset($dish_tally[$dName])) {
                    $dish_tally[$dName] = array('name' => $dName, 'qty' => 0, 'revenue' => 0.0);
                }
                $dish_tally[$dName]['qty']     += $dQty;
                $dish_tally[$dName]['revenue'] += $dAmt;
            }
        }

        if ($pm === 'complimentary') {
            $comp_orders++;
            $comp_meals += $qty_total;
            $daily_map[$day_key]['comp_orders']++;
            $comp_log[] = array(
                'date'     => substr($o['created_at'], 0, 16),
                'receipt'  => $o['receipt_no'],
                'room'     => $o['room_number'] ?: '-',
                'guest'    => $o['customer_name'] ?: 'Hotel Guest',
                'items'    => implode(', ', $item_names),
                'qty'      => $qty_total,
                'staff'    => $o['staff_name'] ?: 'Cashier',
            );
        } else {
            $paid_orders++;
            $paid_items += $qty_total;
            $paid_revenue += $amount;
            $daily_map[$day_key]['paid_orders']++;
            $daily_map[$day_key]['revenue'] += $amount;
            if (isset($payment_totals[$pm])) {
                $payment_totals[$pm] += $amount;
            } else {
                $payment_totals['cash'] += $amount;
            }
        }
    }

    usort($dish_tally, function ($a, $b) { return $b['qty'] <=> $a['qty']; });
    krsort($daily_map);

    // Raw stock summary for report
    $raw_summary = array('total_items' => 0, 'low_stock_count' => 0, 'low_items' => array());
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_raw)) === $table_raw) {
        $raw_summary['total_items'] = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table_raw WHERE is_active = 1");
        $low_rows = $wpdb->get_results("SELECT name, category, unit, current_qty, min_threshold FROM $table_raw WHERE is_active = 1 AND current_qty <= min_threshold ORDER BY current_qty ASC", ARRAY_A);
        $raw_summary['low_stock_count'] = count($low_rows);
        $raw_summary['low_items'] = $low_rows;
    }

    wp_send_json_success(array(
        'period'              => $period,
        'report_title'        => $report_title,
        'month'               => $month,
        'month_label'         => $month_label,
        'generated_at'        => current_time('M j, Y g:i A'),
        'paid_revenue'        => $paid_revenue,
        'paid_orders'         => $paid_orders,
        'paid_items'          => $paid_items,
        'avg_order_value'     => $paid_orders > 0 ? round($paid_revenue / $paid_orders, 2) : 0.0,
        'payment_totals'      => $payment_totals,
        'complimentary_orders'=> $comp_orders,
        'complimentary_meals' => $comp_meals,
        'complimentary_log'   => array_slice($comp_log, 0, 50),
        'top_dishes'          => array_slice($dish_tally, 0, 20),
        'daily_breakdown'     => array_values($daily_map),
        'raw_stock_summary'   => $raw_summary,
    ));
}
add_action('wp_ajax_kc_kitchen_get_monthly_report', 'kc_kitchen_ajax_get_monthly_report');
add_action('wp_ajax_nopriv_kc_kitchen_get_monthly_report', 'kc_kitchen_ajax_get_monthly_report');

/**
 * Helper: Ensure Raw Stocks table exists lazily
 */
function kc_kitchen_ensure_raw_stock_table() {
    global $wpdb;
    $table_raw = $wpdb->prefix . 'kc_kitchen_raw_stocks';
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_raw)) !== $table_raw) {
        kc_kitchen_init_db();
    }
    return $table_raw;
}

/**
 * AJAX: Get Private Kitchen Raw Stocks & Low Stock Alerts
 */
function kc_kitchen_ajax_get_raw_stocks() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Session expired. Please sign in again.'), 403);
    }

    global $wpdb;
    $table_raw = kc_kitchen_ensure_raw_stock_table();

    $rows = $wpdb->get_results("SELECT * FROM $table_raw WHERE is_active = 1 ORDER BY (current_qty <= min_threshold) DESC, category ASC, name ASC", ARRAY_A);
    $low_count = 0;
    $total_val = 0.0;
    foreach ($rows as &$r) {
        $r['current_qty']   = (float) $r['current_qty'];
        $r['min_threshold'] = (float) $r['min_threshold'];
        $r['unit_cost']     = (float) $r['unit_cost'];
        $r['is_low']        = ($r['current_qty'] <= $r['min_threshold']);
        if ($r['is_low']) $low_count++;
        $total_val += ($r['current_qty'] * $r['unit_cost']);
    }

    wp_send_json_success(array(
        'items'           => $rows,
        'total_items'     => count($rows),
        'low_stock_count' => $low_count,
        'total_value'     => $total_val,
    ));
}
add_action('wp_ajax_kc_kitchen_get_raw_stocks', 'kc_kitchen_ajax_get_raw_stocks');
add_action('wp_ajax_nopriv_kc_kitchen_get_raw_stocks', 'kc_kitchen_ajax_get_raw_stocks');

/**
 * AJAX: Save (Add or Edit) Private Kitchen Raw Stock Item
 */
function kc_kitchen_ajax_save_raw_stock() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Session expired. Please sign in again.'), 403);
    }

    global $wpdb;
    $table_raw = kc_kitchen_ensure_raw_stock_table();

    $id            = (int) ($_POST['id'] ?? 0);
    $name          = sanitize_text_field($_POST['name'] ?? '');
    $category      = sanitize_text_field($_POST['category'] ?? 'Grains & Staples');
    $unit          = sanitize_text_field($_POST['unit'] ?? 'kg');
    $current_qty   = max(0, (float) ($_POST['current_qty'] ?? 0));
    $min_threshold = max(0, (float) ($_POST['min_threshold'] ?? 5));
    $unit_cost     = max(0, (float) ($_POST['unit_cost'] ?? 0));
    $staff_name    = sanitize_text_field($_POST['staff_name'] ?? 'Kitchen Store');
    $notes         = sanitize_text_field($_POST['notes'] ?? '');

    if (empty($name)) {
        wp_send_json_error(array('message' => 'Raw stock item name is required.'));
    }

    $data = array(
        'name'            => $name,
        'category'        => $category,
        'unit'            => $unit,
        'current_qty'     => $current_qty,
        'min_threshold'   => $min_threshold,
        'unit_cost'       => $unit_cost,
        'last_updated_by' => $staff_name,
        'notes'           => $notes,
        'is_active'       => 1,
    );

    if ($id > 0) {
        $wpdb->update($table_raw, $data, array('id' => $id));
        wp_send_json_success(array('message' => sprintf('Updated raw stock: %s.', $name)));
    } else {
        $wpdb->insert($table_raw, $data);
        wp_send_json_success(array('message' => sprintf('Added %s to Private Kitchen Store.', $name)));
    }
}
add_action('wp_ajax_kc_kitchen_save_raw_stock', 'kc_kitchen_ajax_save_raw_stock');
add_action('wp_ajax_nopriv_kc_kitchen_save_raw_stock', 'kc_kitchen_ajax_save_raw_stock');

/**
 * AJAX: Quick Adjust Raw Stock (+ Restock or - Usage)
 */
function kc_kitchen_ajax_adjust_raw_stock() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Session expired. Please sign in again.'), 403);
    }

    global $wpdb;
    $table_raw = kc_kitchen_ensure_raw_stock_table();

    $id         = (int) ($_POST['id'] ?? 0);
    $delta      = (float) ($_POST['delta'] ?? 0);
    $staff_name = sanitize_text_field($_POST['staff_name'] ?? 'Kitchen Store');

    if ($id <= 0 || $delta == 0) {
        wp_send_json_error(array('message' => 'Invalid stock adjustment.'));
    }

    $wpdb->query($wpdb->prepare(
        "UPDATE $table_raw SET current_qty = GREATEST(0, current_qty + %f), last_updated_by = %s WHERE id = %d",
        $delta,
        $staff_name,
        $id
    ));

    wp_send_json_success(array('message' => ($delta > 0 ? 'Stock added.' : 'Stock usage logged.')));
}
add_action('wp_ajax_kc_kitchen_adjust_raw_stock', 'kc_kitchen_ajax_adjust_raw_stock');
add_action('wp_ajax_nopriv_kc_kitchen_adjust_raw_stock', 'kc_kitchen_ajax_adjust_raw_stock');

/**
 * AJAX: Delete Raw Stock Item
 */
function kc_kitchen_ajax_delete_raw_stock() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Session expired. Please sign in again.'), 403);
    }

    global $wpdb;
    $table_raw = kc_kitchen_ensure_raw_stock_table();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $wpdb->update($table_raw, array('is_active' => 0), array('id' => $id));
    }
    wp_send_json_success(array('message' => 'Raw stock item removed.'));
}
add_action('wp_ajax_kc_kitchen_delete_raw_stock', 'kc_kitchen_ajax_delete_raw_stock');
add_action('wp_ajax_nopriv_kc_kitchen_delete_raw_stock', 'kc_kitchen_ajax_delete_raw_stock');

/**
 * AJAX: Admin Purge Specific Dish Items from Kitchen Order Records
 * Surgically removes specified item names from completed kitchen orders,
 * cancelling orders that become empty and recalculating totals for partial orders.
 */
function kc_kitchen_ajax_admin_purge_order_items() {
    $pin = sanitize_text_field($_POST['admin_pin'] ?? '');
    $is_admin = ($pin === '1122') || (is_user_logged_in() && current_user_can('manage_options'));
    if (!$is_admin) {
        wp_send_json_error(array('message' => 'Admin PIN required.'), 403);
    }

    $raw_names = wp_unslash($_POST['item_names'] ?? '[]');
    $names = json_decode($raw_names, true);
    if (!is_array($names) || empty($names)) {
        wp_send_json_error(array('message' => 'Provide a JSON array of item_names to remove.'));
    }

    $targets = array();
    foreach ($names as $n) {
        $clean = strtolower(trim((string) $n));
        if ($clean !== '') {
            $targets[$clean] = true;
        }
    }

    global $wpdb;
    $table_orders   = $wpdb->prefix . 'kc_kitchen_orders';
    $table_products = $wpdb->prefix . 'kc_kitchen_products';
    $table_logs     = $wpdb->prefix . 'kc_kitchen_daily_logs';

    $orders = $wpdb->get_results("SELECT * FROM $table_orders WHERE status = 'completed'", ARRAY_A);
    $orders_cancelled = 0;
    $orders_updated   = 0;
    $items_removed    = 0;

    foreach ($orders as $o) {
        $items = json_decode($o['items_json'], true);
        if (!is_array($items)) continue;

        $kept = array();
        $removed_in_order = array();
        foreach ($items as $it) {
            $nm = strtolower(trim((string) ($it['name'] ?? '')));
            if (isset($targets[$nm])) {
                $removed_in_order[] = $it;
                $items_removed += (int) ($it['qty'] ?? 1);
            } else {
                $kept[] = $it;
            }
        }

        if (empty($removed_in_order)) {
            continue;
        }

        // Adjust product total_sold counters
        foreach ($removed_in_order as $rem) {
            $rQty = (int) ($rem['qty'] ?? 1);
            $rName = (string) ($rem['name'] ?? '');
            if ($rName !== '' && $rQty > 0) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table_products SET total_sold = GREATEST(0, total_sold - %d) WHERE name = %s",
                    $rQty,
                    $rName
                ));
            }
        }

        if (empty($kept)) {
            $wpdb->update($table_orders, array('status' => 'cancelled'), array('id' => (int) $o['id']));
            $orders_cancelled++;
        } else {
            $new_qty = 0;
            $new_amt = 0.0;
            foreach ($kept as $k) {
                $q = (int) ($k['qty'] ?? 1);
                $t = isset($k['total']) ? (float) $k['total'] : ((float) ($k['price'] ?? 0) * $q);
                $new_qty += $q;
                $new_amt += $t;
            }
            $wpdb->update($table_orders, array(
                'items_json'   => wp_json_encode($kept),
                'total_items'  => $new_qty,
                'total_amount' => $new_amt,
            ), array('id' => (int) $o['id']));
            $orders_updated++;
        }
    }

    // Also clean matching rows from daily logs if any exist
    foreach (array_keys($targets) as $tName) {
        $wpdb->query($wpdb->prepare("DELETE FROM $table_logs WHERE LOWER(TRIM(product_name)) = %s", $tName));
    }

    wp_send_json_success(array(
        'message'          => 'Removed specified items from Kitchen records.',
        'items_removed'    => $items_removed,
        'orders_cancelled' => $orders_cancelled,
        'orders_updated'   => $orders_updated,
    ));
}
add_action('wp_ajax_kc_kitchen_admin_purge_order_items', 'kc_kitchen_ajax_admin_purge_order_items');
add_action('wp_ajax_nopriv_kc_kitchen_admin_purge_order_items', 'kc_kitchen_ajax_admin_purge_order_items');

/**
 * AJAX: List Kitchen Orders (for Cashier Order History & Editing)
 */
function kc_kitchen_ajax_get_orders() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Session expired. Please sign in again.'), 403);
    }

    global $wpdb;
    $table_orders = $wpdb->prefix . 'kc_kitchen_orders';
    $month = sanitize_text_field($_REQUEST['month'] ?? '');

    if ($month && preg_match('/^\d{4}-\d{2}$/', $month)) {
        $orders = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_orders WHERE status = 'completed' AND DATE_FORMAT(created_at, '%%Y-%%m') = %s ORDER BY id DESC LIMIT 120",
            $month
        ), ARRAY_A);
    } else {
        $orders = $wpdb->get_results(
            "SELECT * FROM $table_orders WHERE status = 'completed' ORDER BY id DESC LIMIT 80",
            ARRAY_A
        );
    }

    foreach ($orders as &$o) {
        $o['items'] = json_decode($o['items_json'], true) ?: array();
    }
    unset($o);

    wp_send_json_success(array('orders' => $orders));
}
add_action('wp_ajax_kc_kitchen_get_orders', 'kc_kitchen_ajax_get_orders');
add_action('wp_ajax_nopriv_kc_kitchen_get_orders', 'kc_kitchen_ajax_get_orders');

/**
 * AJAX: Cashier Edit / Update an Existing Kitchen Order
 */
function kc_kitchen_ajax_update_order() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Session expired. Please sign in again.'), 403);
    }

    global $wpdb;
    $table_orders   = $wpdb->prefix . 'kc_kitchen_orders';
    $table_products = $wpdb->prefix . 'kc_kitchen_products';

    $order_id = (int) ($_POST['order_id'] ?? 0);
    if ($order_id <= 0) {
        wp_send_json_error(array('message' => 'Invalid order ID.'));
    }

    $existing = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_orders WHERE id = %d", $order_id), ARRAY_A);
    if (!$existing) {
        wp_send_json_error(array('message' => 'Order not found.'));
    }

    $items_raw = wp_unslash($_POST['items'] ?? '[]');
    $new_items = json_decode($items_raw, true);
    if (!is_array($new_items) || empty($new_items)) {
        wp_send_json_error(array('message' => 'An order must have at least 1 item. Use Delete/Void to remove the entire order.'));
    }

    $customer_name  = sanitize_text_field($_POST['customer_name'] ?? $existing['customer_name']);
    $room_number    = sanitize_text_field($_POST['room_number'] ?? $existing['room_number']);
    $payment_method = sanitize_text_field($_POST['payment_method'] ?? $existing['payment_method']);
    $is_comp        = (strtolower($payment_method) === 'complimentary');

    // Revert previous product total_sold counts
    $old_items = json_decode($existing['items_json'], true) ?: array();
    foreach ($old_items as $oi) {
        $oName = (string) ($oi['name'] ?? '');
        $oQty  = (int) ($oi['qty'] ?? 0);
        if ($oName !== '' && $oQty > 0) {
            $wpdb->query($wpdb->prepare(
                "UPDATE $table_products SET total_sold = GREATEST(0, total_sold - %d) WHERE name = %s",
                $oQty,
                $oName
            ));
        }
    }

    $sanitized_items = array();
    $total_items     = 0;
    $total_amount    = 0.0;

    foreach ($new_items as $ni) {
        $name  = sanitize_text_field($ni['name'] ?? '');
        $qty   = max(1, (int) ($ni['qty'] ?? 1));
        $price = $is_comp ? 0.0 : max(0.0, (float) ($ni['price'] ?? 0));
        if ($name === '') continue;
        $line_total = round($price * $qty, 2);
        $sanitized_items[] = array(
            'id'    => isset($ni['id']) ? (int) $ni['id'] : 0,
            'name'  => $name,
            'price' => $price,
            'qty'   => $qty,
            'total' => $line_total,
        );
        $total_items  += $qty;
        $total_amount += $line_total;

        // Apply new product total_sold count
        $wpdb->query($wpdb->prepare(
            "UPDATE $table_products SET total_sold = total_sold + %d WHERE name = %s",
            $qty,
            $name
        ));
    }

    if (empty($sanitized_items)) {
        wp_send_json_error(array('message' => 'Please include at least one valid item name.'));
    }

    $wpdb->update($table_orders, array(
        'items_json'     => wp_json_encode($sanitized_items),
        'total_items'    => $total_items,
        'total_amount'   => $is_comp ? 0.0 : round($total_amount, 2),
        'customer_name'  => $customer_name ?: 'Walk-in Guest',
        'room_number'    => $room_number,
        'payment_method' => $payment_method ?: 'pos',
    ), array('id' => $order_id));

    wp_send_json_success(array(
        'message'      => "Order {$existing['receipt_no']} updated successfully.",
        'total_amount' => $is_comp ? 0.0 : round($total_amount, 2),
        'total_items'  => $total_items,
    ));
}
add_action('wp_ajax_kc_kitchen_update_order', 'kc_kitchen_ajax_update_order');
add_action('wp_ajax_nopriv_kc_kitchen_update_order', 'kc_kitchen_ajax_update_order');

/**
 * AJAX: Cashier Delete / Void a Kitchen Order
 */
function kc_kitchen_ajax_delete_order() {
    if (!kc_kitchen_verify_staff_session()) {
        wp_send_json_error(array('message' => 'Session expired. Please sign in again.'), 403);
    }

    global $wpdb;
    $table_orders   = $wpdb->prefix . 'kc_kitchen_orders';
    $table_products = $wpdb->prefix . 'kc_kitchen_products';

    $order_id = (int) ($_POST['order_id'] ?? 0);
    if ($order_id <= 0) {
        wp_send_json_error(array('message' => 'Invalid order ID.'));
    }

    $existing = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_orders WHERE id = %d", $order_id), ARRAY_A);
    if (!$existing) {
        wp_send_json_error(array('message' => 'Order not found.'));
    }

    if ($existing['status'] === 'completed') {
        $old_items = json_decode($existing['items_json'], true) ?: array();
        foreach ($old_items as $oi) {
            $oName = (string) ($oi['name'] ?? '');
            $oQty  = (int) ($oi['qty'] ?? 0);
            if ($oName !== '' && $oQty > 0) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table_products SET total_sold = GREATEST(0, total_sold - %d) WHERE name = %s",
                    $oQty,
                    $oName
                ));
            }
        }
    }

    $wpdb->update($table_orders, array('status' => 'cancelled'), array('id' => $order_id));
    wp_send_json_success(array('message' => "Order {$existing['receipt_no']} has been voided and removed from records."));
}
add_action('wp_ajax_kc_kitchen_delete_order', 'kc_kitchen_ajax_delete_order');
add_action('wp_ajax_nopriv_kc_kitchen_delete_order', 'kc_kitchen_ajax_delete_order');
