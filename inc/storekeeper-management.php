<?php
/**
 * Kelvin Cameo Resort Hotel - Storekeeper Inventory & Stock Movement Engine
 * Tracks Items Brought In, Items Going Out (with Collector & Department),
 * Items About to Finish (Low Stock), Items That Ran Out (Out of Stock), and Remaining Stocks.
 *
 * Official RC: 1513032
 * Staff PINs: 1613, 5957 | Admin PIN: 1122
 *
 * @package Kelvin_Cameo
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize Storekeeper Tables in WordPress Database
 */
function kc_store_init_db() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    $table_items     = $wpdb->prefix . 'kc_store_items';
    $table_movements = $wpdb->prefix . 'kc_store_movements';

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $sql_items = "CREATE TABLE IF NOT EXISTS $table_items (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        item_name varchar(140) NOT NULL,
        category varchar(60) NOT NULL DEFAULT 'General Store',
        unit varchar(30) NOT NULL DEFAULT 'Pieces',
        current_qty decimal(12,2) NOT NULL DEFAULT '0.00',
        reorder_level decimal(12,2) NOT NULL DEFAULT '5.00',
        total_in decimal(12,2) NOT NULL DEFAULT '0.00',
        total_out decimal(12,2) NOT NULL DEFAULT '0.00',
        notes varchar(255) DEFAULT '',
        is_active tinyint(1) NOT NULL DEFAULT '1',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY category_idx (category),
        KEY qty_idx (current_qty)
    ) $charset_collate;";
    dbDelta($sql_items);

    $sql_movements = "CREATE TABLE IF NOT EXISTS $table_movements (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        item_id bigint(20) NOT NULL,
        item_name varchar(140) NOT NULL,
        category varchar(60) NOT NULL DEFAULT 'General Store',
        unit varchar(30) NOT NULL DEFAULT 'Pieces',
        movement_type varchar(10) NOT NULL DEFAULT 'out',
        qty decimal(12,2) NOT NULL DEFAULT '0.00',
        balance_after decimal(12,2) NOT NULL DEFAULT '0.00',
        person_name varchar(100) NOT NULL DEFAULT '',
        department varchar(60) NOT NULL DEFAULT 'General',
        storekeeper_name varchar(80) NOT NULL DEFAULT 'Storekeeper',
        notes varchar(255) DEFAULT '',
        movement_date date NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY item_idx (item_id),
        KEY type_idx (movement_type),
        KEY date_idx (movement_date)
    ) $charset_collate;";
    dbDelta($sql_movements);

    // Seed initial starter items only if table is completely empty
    $existing = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table_items");
    if ($existing === 0) {
        $starter = array(
            array('Rice (50kg Bag)',          'Kitchen / Foodstuff',      'Bags',    6,  3),
            array('Vegetable Oil (25L Keg)',  'Kitchen / Foodstuff',      'Kegs',    4,  2),
            array('Cooking Gas (50kg Cyl)',   'Kitchen / Foodstuff',      'Cylinders', 3, 2),
            array('Bottled Water (Pack)',     'Bar / Beverages',          'Packs',   25, 10),
            array('Toilet Tissue (Bale)',     'Housekeeping / Toiletries','Bales',   8,  3),
            array('Bathing Soap (Carton)',    'Housekeeping / Toiletries','Cartons', 4,  2),
            array('Detergent / Bleach (Gal)', 'Housekeeping / Toiletries','Gallons', 5,  2),
            array('LED Bulbs (Pack)',         'Maintenance / Electrical', 'Packs',   3,  2),
            array('A4 Printing Paper (Ream)', 'Stationery / Office',      'Reams',   4,  2),
        );
        foreach ($starter as $s) {
            $wpdb->insert($table_items, array(
                'item_name'     => $s[0],
                'category'      => $s[1],
                'unit'          => $s[2],
                'current_qty'   => $s[3],
                'reorder_level' => $s[4],
                'total_in'      => $s[3],
                'total_out'     => 0,
            ));
        }
    }
}
add_action('init', 'kc_store_init_db', 15);

/**
 * Helper: Verify Storekeeper PIN
 */
function kc_store_check_pin_role($pin) {
    $pin = trim((string) $pin);
    if ($pin === '1122') {
        return 'admin';
    }
    if ($pin === '1613' || $pin === '5957') {
        return 'storekeeper';
    }
    return false;
}

/**
 * AJAX: Verify Storekeeper PIN
 */
function kc_store_verify_pin_ajax() {
    check_ajax_referer('kc_store_nonce', 'nonce');
    $pin   = sanitize_text_field($_POST['pin'] ?? '');
    $staff = sanitize_text_field($_POST['staff_name'] ?? 'Storekeeper');
    $role  = kc_store_check_pin_role($pin);
    if (!$role) {
        wp_send_json_error(array('message' => 'Invalid Storekeeper PIN. Please try again.'));
    }
    wp_send_json_success(array(
        'role'       => $role,
        'staff_name' => $staff ?: 'Storekeeper',
    ));
}
add_action('wp_ajax_kc_store_verify_pin', 'kc_store_verify_pin_ajax');
add_action('wp_ajax_nopriv_kc_store_verify_pin', 'kc_store_verify_pin_ajax');

/**
 * AJAX: Get Storekeeper Dashboard Data (Items + Movements + KPIs)
 */
function kc_store_get_dashboard_ajax() {
    check_ajax_referer('kc_store_nonce', 'nonce');
    $pin  = sanitize_text_field($_POST['pin'] ?? '');
    $role = kc_store_check_pin_role($pin);
    if (!$role) {
        wp_send_json_error(array('message' => 'Unauthorized PIN.'));
    }

    global $wpdb;
    $table_items     = $wpdb->prefix . 'kc_store_items';
    $table_movements = $wpdb->prefix . 'kc_store_movements';

    $period = sanitize_text_field($_POST['period'] ?? 'month'); // today | week | month | all
    $month  = sanitize_text_field($_POST['month'] ?? current_time('Y-m'));
    $today  = current_time('Y-m-d');

    $items = $wpdb->get_results("SELECT * FROM $table_items WHERE is_active = 1 ORDER BY item_name ASC", ARRAY_A);

    $total_items   = count($items);
    $total_units   = 0.0;
    $low_stock     = array();
    $out_of_stock  = array();
    $in_stock_cnt  = 0;

    foreach ($items as &$it) {
        $qty = (float) $it['current_qty'];
        $min = (float) $it['reorder_level'];
        $total_units += max(0, $qty);
        if ($qty <= 0) {
            $it['stock_status'] = 'out';
            $out_of_stock[] = $it;
        } elseif ($qty <= $min) {
            $it['stock_status'] = 'low';
            $low_stock[] = $it;
        } else {
            $it['stock_status'] = 'ok';
            $in_stock_cnt++;
        }
    }
    unset($it);

    // Filter movements by period
    $where = "1=1";
    $params = array();
    if ($period === 'today') {
        $where = "movement_date = %s";
        $params[] = $today;
    } elseif ($period === 'week') {
        $week_ago = date('Y-m-d', strtotime($today . ' -6 days'));
        $where = "movement_date >= %s AND movement_date <= %s";
        $params[] = $week_ago;
        $params[] = $today;
    } elseif ($period === 'month' && preg_match('/^\d{4}-\d{2}$/', $month)) {
        $where = "movement_date LIKE %s";
        $params[] = $month . '-%';
    }

    if (!empty($params)) {
        $movements = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_movements WHERE $where ORDER BY movement_date DESC, id DESC LIMIT 300", $params), ARRAY_A);
    } else {
        $movements = $wpdb->get_results("SELECT * FROM $table_movements ORDER BY movement_date DESC, id DESC LIMIT 300", ARRAY_A);
    }

    $brought_in_qty   = 0.0;
    $brought_in_count = 0;
    $going_out_qty    = 0.0;
    $going_out_count  = 0;

    foreach ($movements as $m) {
        if ($m['movement_type'] === 'in') {
            $brought_in_qty += (float) $m['qty'];
            $brought_in_count++;
        } else {
            $going_out_qty += (float) $m['qty'];
            $going_out_count++;
        }
    }

    wp_send_json_success(array(
        'items'        => $items,
        'movements'    => $movements,
        'low_stock'    => $low_stock,
        'out_of_stock' => $out_of_stock,
        'summary'      => array(
            'total_items'      => $total_items,
            'in_stock_count'   => $in_stock_cnt,
            'total_units'      => round($total_units, 2),
            'low_stock_count'  => count($low_stock),
            'out_stock_count'  => count($out_of_stock),
            'brought_in_qty'   => round($brought_in_qty, 2),
            'brought_in_count' => $brought_in_count,
            'going_out_qty'    => round($going_out_qty, 2),
            'going_out_count'  => $going_out_count,
        ),
        'today'        => $today,
    ));
}
add_action('wp_ajax_kc_store_get_dashboard', 'kc_store_get_dashboard_ajax');
add_action('wp_ajax_nopriv_kc_store_get_dashboard', 'kc_store_get_dashboard_ajax');

/**
 * AJAX: Add or Edit a Store Item
 */
function kc_store_save_item_ajax() {
    check_ajax_referer('kc_store_nonce', 'nonce');
    $pin  = sanitize_text_field($_POST['pin'] ?? '');
    $role = kc_store_check_pin_role($pin);
    if (!$role) {
        wp_send_json_error(array('message' => 'Unauthorized PIN.'));
    }

    global $wpdb;
    $table_items     = $wpdb->prefix . 'kc_store_items';
    $table_movements = $wpdb->prefix . 'kc_store_movements';

    $id            = intval($_POST['id'] ?? 0);
    $item_name     = sanitize_text_field($_POST['item_name'] ?? '');
    $category      = sanitize_text_field($_POST['category'] ?? 'General Store');
    $unit          = sanitize_text_field($_POST['unit'] ?? 'Pieces');
    $current_qty   = floatval($_POST['current_qty'] ?? 0);
    $reorder_level = floatval($_POST['reorder_level'] ?? 5);
    $notes         = sanitize_text_field($_POST['notes'] ?? '');
    $staff_name    = sanitize_text_field($_POST['staff_name'] ?? 'Storekeeper');

    if (empty($item_name)) {
        wp_send_json_error(array('message' => 'Item name is required.'));
    }
    if ($current_qty < 0) $current_qty = 0;
    if ($reorder_level < 0) $reorder_level = 0;

    if ($id > 0) {
        $wpdb->update($table_items, array(
            'item_name'     => $item_name,
            'category'      => $category,
            'unit'          => $unit,
            'current_qty'   => $current_qty,
            'reorder_level' => $reorder_level,
            'notes'         => $notes,
        ), array('id' => $id));

        wp_send_json_success(array('message' => "Updated \"{$item_name}\" successfully.", 'id' => $id));
    } else {
        $wpdb->insert($table_items, array(
            'item_name'     => $item_name,
            'category'      => $category,
            'unit'          => $unit,
            'current_qty'   => $current_qty,
            'reorder_level' => $reorder_level,
            'total_in'      => $current_qty,
            'total_out'     => 0,
            'notes'         => $notes,
        ));
        $new_id = $wpdb->insert_id;

        if ($current_qty > 0 && $new_id) {
            $wpdb->insert($table_movements, array(
                'item_id'          => $new_id,
                'item_name'        => $item_name,
                'category'         => $category,
                'unit'             => $unit,
                'movement_type'    => 'in',
                'qty'              => $current_qty,
                'balance_after'    => $current_qty,
                'person_name'      => 'Opening Stock',
                'department'       => 'Store',
                'storekeeper_name' => $staff_name,
                'notes'            => $notes ?: 'Initial item added to store',
                'movement_date'    => current_time('Y-m-d'),
            ));
        }

        wp_send_json_success(array('message' => "Added \"{$item_name}\" to store inventory.", 'id' => $new_id));
    }
}
add_action('wp_ajax_kc_store_save_item', 'kc_store_save_item_ajax');
add_action('wp_ajax_nopriv_kc_store_save_item', 'kc_store_save_item_ajax');

/**
 * AJAX: Record Stock Movement (Item Brought In OR Item Going Out with Collector)
 */
function kc_store_record_movement_ajax() {
    check_ajax_referer('kc_store_nonce', 'nonce');
    $pin  = sanitize_text_field($_POST['pin'] ?? '');
    $role = kc_store_check_pin_role($pin);
    if (!$role) {
        wp_send_json_error(array('message' => 'Unauthorized PIN.'));
    }

    global $wpdb;
    $table_items     = $wpdb->prefix . 'kc_store_items';
    $table_movements = $wpdb->prefix . 'kc_store_movements';

    $item_id       = intval($_POST['item_id'] ?? 0);
    $movement_type = sanitize_text_field($_POST['movement_type'] ?? 'out');
    $qty           = floatval($_POST['qty'] ?? 0);
    $person_name   = sanitize_text_field($_POST['person_name'] ?? '');
    $department    = sanitize_text_field($_POST['department'] ?? 'General');
    $notes         = sanitize_text_field($_POST['notes'] ?? '');
    $staff_name    = sanitize_text_field($_POST['staff_name'] ?? 'Storekeeper');
    $movement_date = sanitize_text_field($_POST['movement_date'] ?? current_time('Y-m-d'));

    if (!in_array($movement_type, array('in', 'out'), true)) {
        wp_send_json_error(array('message' => 'Invalid movement type.'));
    }
    if ($item_id <= 0 || $qty <= 0) {
        wp_send_json_error(array('message' => 'Please select an item and enter a valid quantity greater than 0.'));
    }
    if ($movement_type === 'out' && empty($person_name)) {
        wp_send_json_error(array('message' => 'Please enter the name of the person collecting this item.'));
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $movement_date)) {
        $movement_date = current_time('Y-m-d');
    }

    $item = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_items WHERE id = %d AND is_active = 1", $item_id), ARRAY_A);
    if (!$item) {
        wp_send_json_error(array('message' => 'Store item not found.'));
    }

    $current_qty = (float) $item['current_qty'];
    $total_in    = (float) $item['total_in'];
    $total_out   = (float) $item['total_out'];

    if ($movement_type === 'out') {
        if ($qty > $current_qty) {
            wp_send_json_error(array('message' => "Not enough stock! Remaining balance for {$item['item_name']} is {$current_qty} {$item['unit']}."));
        }
        $new_qty = round($current_qty - $qty, 2);
        $total_out = round($total_out + $qty, 2);
    } else {
        $new_qty = round($current_qty + $qty, 2);
        $total_in = round($total_in + $qty, 2);
        if (empty($person_name)) {
            $person_name = 'Supplier / Delivery';
        }
    }

    $wpdb->update($table_items, array(
        'current_qty' => $new_qty,
        'total_in'    => $total_in,
        'total_out'   => $total_out,
    ), array('id' => $item_id));

    $wpdb->insert($table_movements, array(
        'item_id'          => $item_id,
        'item_name'        => $item['item_name'],
        'category'         => $item['category'],
        'unit'             => $item['unit'],
        'movement_type'    => $movement_type,
        'qty'              => $qty,
        'balance_after'    => $new_qty,
        'person_name'      => $person_name,
        'department'       => $department,
        'storekeeper_name' => $staff_name,
        'notes'            => $notes,
        'movement_date'    => $movement_date,
    ));

    $verb = $movement_type === 'in' ? 'brought into store' : "issued to {$person_name}";
    wp_send_json_success(array(
        'message'     => "Recorded {$qty} {$item['unit']} of {$item['item_name']} {$verb}. Remaining: {$new_qty} {$item['unit']}.",
        'balance'     => $new_qty,
        'movement_id' => $wpdb->insert_id,
    ));
}
add_action('wp_ajax_kc_store_record_movement', 'kc_store_record_movement_ajax');
add_action('wp_ajax_nopriv_kc_store_record_movement', 'kc_store_record_movement_ajax');

/**
 * AJAX: Soft-Delete a Store Item
 */
function kc_store_delete_item_ajax() {
    check_ajax_referer('kc_store_nonce', 'nonce');
    $pin  = sanitize_text_field($_POST['pin'] ?? '');
    $role = kc_store_check_pin_role($pin);
    if (!$role) {
        wp_send_json_error(array('message' => 'Unauthorized PIN.'));
    }

    global $wpdb;
    $table_items = $wpdb->prefix . 'kc_store_items';
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        wp_send_json_error(array('message' => 'Invalid item ID.'));
    }

    $wpdb->update($table_items, array('is_active' => 0), array('id' => $id));
    wp_send_json_success(array('message' => 'Item removed from active store inventory.'));
}
add_action('wp_ajax_kc_store_delete_item', 'kc_store_delete_item_ajax');
add_action('wp_ajax_nopriv_kc_store_delete_item', 'kc_store_delete_item_ajax');
