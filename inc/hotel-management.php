<?php
/**
 * Kelvin Cameo Resort Hotel - Front Desk & Hotel Management Backend
 * Registration: RC 1513032
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Bank Details Helper
 */
function kc_hotel_get_bank_details() {
    return [
        'bank_name'          => get_option('kc_hotel_bank_name', 'ZENITH BANK'),
        'account_name'        => get_option('kc_hotel_bank_account_name', 'KELVIN CAMEO RESORT'),
        'account_number'      => get_option('kc_hotel_bank_account_number', '1311320179'),
        'notification_email'  => get_option('kc_hotel_notification_email', 'kelvincameo73@gmail.com'),
        'manager_phone'       => get_option('kc_hotel_manager_phone', '+2348055558197'),
        'webhook_url'         => get_option('kc_notification_webhook_url', ''),
        'callmebot_apikey'    => get_option('kc_callmebot_apikey', '')
    ];
}

/**
 * 1. Database Table Initialization
 */
function kc_hotel_init_db() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

    // Bookings Table
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    $sql_bookings = "CREATE TABLE IF NOT EXISTS $table_bookings (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        booking_ref varchar(32) NOT NULL,
        guest_name varchar(120) NOT NULL,
        guest_phone varchar(40) NOT NULL,
        guest_email varchar(120) DEFAULT '',
        guest_id_number varchar(80) DEFAULT '',
        guest_address text DEFAULT '',
        room_number varchar(20) NOT NULL,
        room_type varchar(80) NOT NULL,
        branch varchar(40) NOT NULL DEFAULT 'Main Hotel',
        check_in date NOT NULL,
        check_out date NOT NULL,
        nights int(11) NOT NULL DEFAULT 1,
        rate_per_night decimal(12,2) NOT NULL DEFAULT 0.00,
        total_amount decimal(12,2) NOT NULL DEFAULT 0.00,
        amount_paid decimal(12,2) NOT NULL DEFAULT 0.00,
        balance_due decimal(12,2) NOT NULL DEFAULT 0.00,
        payment_status varchar(20) NOT NULL DEFAULT 'pending',
        payment_method varchar(30) NOT NULL DEFAULT 'cash',
        payment_reference varchar(100) DEFAULT '',
        booking_status varchar(20) NOT NULL DEFAULT 'reserved',
        notes text DEFAULT '',
        receptionist_name varchar(80) DEFAULT 'Front Desk',
        transfer_claimed tinyint(1) NOT NULL DEFAULT 0,
        transfer_sender_name varchar(120) DEFAULT '',
        transfer_sender_bank varchar(80) DEFAULT '',
        transfer_verified tinyint(1) NOT NULL DEFAULT 0,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY booking_ref (booking_ref),
        KEY room_number (room_number),
        KEY check_in (check_in),
        KEY check_out (check_out),
        KEY booking_status (booking_status),
        KEY transfer_claimed (transfer_claimed)
    ) $charset_collate;";
    dbDelta($sql_bookings);

    // Migration check: Add guest_address column if table already existed without it
    $col_check = $wpdb->get_results("SHOW COLUMNS FROM $table_bookings LIKE 'guest_address'");
    if (empty($col_check)) {
        $wpdb->query("ALTER TABLE $table_bookings ADD COLUMN guest_address text DEFAULT '' AFTER guest_id_number");
    }

    // Rooms Inventory Table
    $table_rooms = $wpdb->prefix . 'kc_hotel_rooms';
    $sql_rooms = "CREATE TABLE IF NOT EXISTS $table_rooms (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        room_number varchar(30) NOT NULL,
        room_type varchar(100) NOT NULL,
        branch varchar(50) NOT NULL DEFAULT 'Main Hotel',
        rate decimal(12,2) NOT NULL DEFAULT 0.00,
        features text DEFAULT '',
        image_url text DEFAULT '',
        status varchar(30) NOT NULL DEFAULT 'available',
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY room_number (room_number),
        KEY branch (branch),
        KEY status (status)
    ) $charset_collate;";
    dbDelta($sql_rooms);

    // Front Desk Shifts Table
    $table_shifts = $wpdb->prefix . 'kc_hotel_shifts';
    $sql_shifts = "CREATE TABLE IF NOT EXISTS $table_shifts (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        shift_code varchar(40) NOT NULL,
        receptionist_name varchar(80) NOT NULL DEFAULT 'Front Desk Staff',
        incoming_receptionist varchar(80) DEFAULT '',
        start_time datetime NOT NULL,
        end_time datetime DEFAULT NULL,
        total_bookings int(11) NOT NULL DEFAULT 0,
        total_collected decimal(12,2) NOT NULL DEFAULT 0.00,
        pos_collected decimal(12,2) NOT NULL DEFAULT 0.00,
        cash_collected decimal(12,2) NOT NULL DEFAULT 0.00,
        transfer_collected decimal(12,2) NOT NULL DEFAULT 0.00,
        checkins_count int(11) NOT NULL DEFAULT 0,
        checkouts_count int(11) NOT NULL DEFAULT 0,
        rooms_occupied int(11) NOT NULL DEFAULT 0,
        rooms_available int(11) NOT NULL DEFAULT 0,
        bookings_summary_json longtext DEFAULT NULL,
        handover_notes text DEFAULT '',
        status varchar(20) NOT NULL DEFAULT 'active',
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY status (status)
    ) $charset_collate;";
    dbDelta($sql_shifts);
}

/**
 * Reconcile Room Inventory Rates with Published Website Tariffs (Default seed only)
 */
function kc_hotel_reconcile_room_rates() {
    global $wpdb;
    $table_rooms = $wpdb->prefix . 'kc_hotel_rooms';
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_rooms'") !== $table_rooms) {
        return;
    }

    // Synchronize Official Hotel Rooms Inventory
    // - UK Room: 401 to 414 (The Annex, Rate: ₦25,000)
    // - Love Night Room: 401 to 415 (Main Hotel, Rate: ₦45,000)
    // - Golden Nest Room: 416 to 430, except 422 & 428 (Main Hotel, Rate: ₦55,000)
    // - Suites: 422 and 428 (Main Hotel, Rate: ₦65,000)
    // - 6 Apartments: Apartment 1 to Apartment 6 (Main Hotel, Rate: ₦160,000)
    $rooms_sync_ver = get_option('kc_hotel_rooms_sync_ver', '0');
    if ($rooms_sync_ver !== '2026.11.blissful_breeze_65k') {
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_bookings'") === $table_bookings) {
            // Remap active in-house and reserved bookings to new official room numbers
            $wpdb->query("UPDATE $table_bookings SET room_number = '401', room_type = 'Love Night Room', branch = 'Main Hotel' WHERE room_number IN ('M-101', 'M-102') AND booking_status IN ('checked_in', 'reserved')");
            $wpdb->query("UPDATE $table_bookings SET room_number = '416', room_type = 'Golden Nest Room', branch = 'Main Hotel' WHERE room_number IN ('M-107', 'M-105', 'M-106', 'M-108') AND booking_status IN ('checked_in', 'reserved')");
            $wpdb->query("UPDATE $table_bookings SET room_number = '422', room_type = 'Blissful Breeze Suite', branch = 'Main Hotel' WHERE room_number IN ('A-16', 'M-201', 'M-202', 'M-203', 'M-204') AND booking_status IN ('checked_in', 'reserved')");
        }

        // Delete legacy demo room numbers
        $wpdb->query("DELETE FROM $table_rooms WHERE room_number LIKE 'M-%' OR room_number LIKE 'A-%'");

        $site_url = get_template_directory_uri();
        $img_love_night = $site_url . '/assets/photos/love-night-room.jpg';
        $img_golden_nest = $site_url . '/assets/photos/golden-nest-room.jpg';
        $img_suite = $site_url . '/assets/photos/blissful-breeze-suite.jpg';
        $img_uk = $site_url . '/assets/photos/deluxe-room.jpg';
        $img_apt = $site_url . '/assets/photos/cameo-real-estate-luxury.jpg';

        $official_rooms = [];

        // 1. UK Room: 401 to 414 (The Annex)
        for ($i = 401; $i <= 414; $i++) {
            $official_rooms[] = [
                'room_number' => 'UK-' . $i,
                'room_type'   => 'UK Room',
                'branch'      => 'The Annex',
                'rate'        => 25000.00,
                'features'    => 'Comfort Double Bed, Ensuite Bath, Air Conditioning, Satellite TV, Free Wi-Fi',
                'image_url'   => $img_uk,
                'status'      => 'available'
            ];
        }

        // 2. Love Night Room: 401 to 415 (Main Hotel)
        for ($i = 401; $i <= 415; $i++) {
            $official_rooms[] = [
                'room_number' => (string)$i,
                'room_type'   => 'Love Night Room',
                'branch'      => 'Main Hotel',
                'rate'        => 45000.00,
                'features'    => 'King Bed, Romantic Ambient Lighting, Ensuite Bath, Satellite TV, Free Wi-Fi',
                'image_url'   => $img_love_night,
                'status'      => ($i === 401) ? 'reserved' : 'available'
            ];
        }

        // 3. Golden Nest Room: 416 to 430, with 422 & 428 as Suites (Main Hotel)
        for ($i = 416; $i <= 430; $i++) {
            if ($i === 422 || $i === 428) {
                $official_rooms[] = [
                    'room_number' => (string)$i,
                    'room_type'   => 'Blissful Breeze Suite',
                    'branch'      => 'Main Hotel',
                    'rate'        => 65000.00,
                    'features'    => 'Luxury Living Parlour, King Bed, Minibar, Smart TV, Ensuite Bath, VIP Amenities',
                    'image_url'   => $img_suite,
                    'status'      => ($i === 422) ? 'occupied' : 'available'
                ];
            } else {
                $official_rooms[] = [
                    'room_number' => (string)$i,
                    'room_type'   => 'Golden Nest Room',
                    'branch'      => 'Main Hotel',
                    'rate'        => 55000.00,
                    'features'    => 'Work Desk, Premium Bedding, City View, Smart TV, Ensuite Bath, Free Wi-Fi',
                    'image_url'   => $img_golden_nest,
                    'status'      => ($i === 416) ? 'occupied' : 'available'
                ];
            }
        }

        // 4. 6 Serviced Apartments (Main Hotel)
        for ($i = 1; $i <= 6; $i++) {
            $official_rooms[] = [
                'room_number' => 'Apartment ' . $i,
                'room_type'   => 'Luxury Serviced Apartment',
                'branch'      => 'Main Hotel',
                'rate'        => 160000.00,
                'features'    => '2/3 Bedroom Serviced Apartment, Full Kitchen, Executive Living Room, 24/7 Security',
                'image_url'   => $img_apt,
                'status'      => 'available'
            ];
        }

        foreach ($official_rooms as $r) {
            $existing_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table_rooms WHERE room_number = %s", $r['room_number']));
            if ($existing_id) {
                $wpdb->update($table_rooms, [
                    'room_type'   => $r['room_type'],
                    'branch'      => $r['branch'],
                    'rate'        => $r['rate'],
                    'features'    => $r['features'],
                    'image_url'   => $r['image_url']
                ], ['id' => $existing_id]);
            } else {
                $wpdb->insert($table_rooms, array_merge($r, [
                    'created_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                ]));
            }
        }

        // Re-sync occupancy status from active bookings in database
        $wpdb->query("UPDATE $table_rooms r INNER JOIN $table_bookings b ON r.room_number = b.room_number SET r.status = 'occupied' WHERE b.booking_status = 'checked_in'");
        $wpdb->query("UPDATE $table_rooms r INNER JOIN $table_bookings b ON r.room_number = b.room_number SET r.status = 'reserved' WHERE b.booking_status = 'reserved' AND r.status != 'occupied'");

        update_option('kc_hotel_rooms_sync_ver', '2026.10.revamp_rooms_v5');
    }
}

/**
 * 2. Room Inventory Fetcher
 */
function kc_hotel_get_room_inventory() {
    global $wpdb;
    $table_rooms = $wpdb->prefix . 'kc_hotel_rooms';

    if ($wpdb->get_var("SHOW TABLES LIKE '$table_rooms'") !== $table_rooms) {
        kc_hotel_init_db();
    }

    kc_hotel_reconcile_room_rates();

    $rows = $wpdb->get_results("SELECT * FROM $table_rooms ORDER BY branch ASC, room_number ASC", ARRAY_A);
    $inventory = [];
    foreach ($rows as $row) {
        $inventory[] = [
            'id' => intval($row['id']),
            'number' => $row['room_number'],
            'type' => $row['room_type'],
            'branch' => $row['branch'],
            'rate' => floatval($row['rate']),
            'features' => $row['features'],
            'image_url' => $row['image_url'] ?: '',
            'status' => $row['status'] ?: 'available'
        ];
    }
    usort($inventory, function($a, $b) {
        if ($a['branch'] !== $b['branch']) {
            return $a['branch'] === 'Main Hotel' ? -1 : 1;
        }
        return strnatcasecmp($a['number'], $b['number']);
    });
    return $inventory;
}

/**
 * Permanently purge specified test bookings and any transactions before September 27
 */
function kc_hotel_cleanup_removed_test_bookings() {
    global $wpdb;
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    $table_shifts   = $wpdb->prefix . 'kc_hotel_shifts';

    if ($wpdb->get_var("SHOW TABLES LIKE '$table_bookings'") === $table_bookings) {
        // Clear any transaction created before September 27, 2026
        $wpdb->query("DELETE FROM $table_bookings WHERE created_at < '2026-09-27 00:00:00'");
        $wpdb->query(
            "DELETE FROM $table_bookings 
             WHERE booking_ref IN ('KC-26-MYRGQ', 'KC-2026-101', 'KC-26-ARCUJ') 
                OR guest_name LIKE '%Dapo Alabi%' 
                OR guest_name LIKE '%LiveTestGuest%'
                OR (guest_name LIKE '%Sanusi Danladi%' AND room_number LIKE '%201%')"
        );
    }

    if ($wpdb->get_var("SHOW TABLES LIKE '$table_shifts'") === $table_shifts) {
        $wpdb->query("DELETE FROM $table_shifts WHERE created_at < '2026-09-27 00:00:00'");
    }
}

/**
 * Reconcile guest reservations audit overrides (MR AJAYI 55k NGO/CCCRN paid to boss, MR LAWAL ABBA 50k)
 */
function kc_hotel_reconcile_guest_overrides() {
    global $wpdb;
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    $table_rooms    = $wpdb->prefix . 'kc_hotel_rooms';
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_bookings'") !== $table_bookings) {
        return;
    }

    $ver = get_option('kc_hotel_guest_override_ver', '0');
    if ($ver !== '2026.ajayi55k_lawal50k_v2') {
        // 1. MR AJAYI: Amount 55k, checked out, flagged as NGO / CCCRN, Not Paid at Desk / Paid to Boss
        $wpdb->query(
            "UPDATE $table_bookings 
             SET rate_per_night = 55000.00,
                 total_amount = 55000.00,
                 amount_paid = 55000.00,
                 balance_due = 0.00,
                 guest_name = 'MR AJAYI (NGO / CCCRN)',
                 booking_status = 'checked_out',
                 payment_status = 'paid_to_boss',
                 payment_method = 'paid_to_boss',
                 payment_reference = 'NGO/CCCRN - Paid to Boss',
                 notes = '[NGO / CCCRN] Tariff: ₦55,000. Flagged: NGO / CCCRN. Not paid at front desk — paid directly to Boss. Guest checked out.'
             WHERE id = 14 OR booking_ref = 'KC-26-RL2PF' OR guest_name LIKE '%AJAYI%'"
        );

        // Check if room M-203 has any other active reservation, else mark available
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_rooms'") === $table_rooms) {
            $has_active = $wpdb->get_var("SELECT COUNT(*) FROM $table_bookings WHERE room_number = 'M-203' AND booking_status IN ('checked_in', 'reserved')");
            if (!$has_active) {
                $wpdb->query("UPDATE $table_rooms SET status = 'available' WHERE room_number = 'M-203' AND status = 'occupied'");
            }
        }

        // 2. MR LAWAL ABBA: Amount 50k (not 45k)
        $wpdb->query(
            "UPDATE $table_bookings 
             SET rate_per_night = 50000.00,
                 total_amount = 50000.00,
                 amount_paid = 50000.00,
                 balance_due = 0.00,
                 notes = '[2026-10-29] Rate updated to ₦50,000.00. Zenith Bank transfer verified by Front Desk.'
             WHERE id = 16 OR booking_ref = 'KC-26-RESK1' OR guest_name LIKE '%LAWAL ABBA%'"
        );

        update_option('kc_hotel_guest_override_ver', '2026.ajayi55k_lawal50k_v2');
    }
}

/**
 * Automatically check out guests whose check-out date has been reached
 * and reconcile stale room statuses in wp_kc_hotel_rooms against active bookings
 * so Reception, Manager Metrics, and Cameo AI always show exact live occupancy.
 */
function kc_hotel_auto_checkout_expired_bookings($force = false) {
    static $ran = false;
    if ($ran && !$force) {
        return array('checked_out' => 0, 'rooms_synced' => 0);
    }
    $ran = true;

    global $wpdb;
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    $table_rooms    = $wpdb->prefix . 'kc_hotel_rooms';

    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_bookings)) !== $table_bookings) {
        return array('checked_out' => 0, 'rooms_synced' => 0);
    }

    $today = current_time('Y-m-d');
    $now   = current_time('mysql');

    // 1. Auto-checkout any checked_in booking whose check-out date has been reached
    //    (guard check_in < today so a same-day walk-in with check_in == check_out == today is never prematurely evicted)
    $note_tag = "[Auto-checkout {$today}: checkout date reached]";
    $checked_out = (int) $wpdb->query($wpdb->prepare(
        "UPDATE $table_bookings
         SET booking_status = 'checked_out',
             notes = CASE
                 WHEN notes IS NULL OR notes = '' THEN %s
                 WHEN notes LIKE %s THEN notes
                 ELSE CONCAT(notes, ' | ', %s)
             END,
             updated_at = %s
         WHERE booking_status = 'checked_in'
           AND check_out IS NOT NULL
           AND check_out != '0000-00-00'
           AND (check_out < %s OR (check_out = %s AND check_in < %s))",
        $note_tag,
        '%Auto-checkout%',
        $note_tag,
        $now,
        $today,
        $today,
        $today
    ));

    // 2. Reconcile wp_kc_hotel_rooms so ghost 'occupied' / 'reserved' rooms with no active booking are freed
    //    (preserves 'cleaning' and 'maintenance' room statuses untouched)
    $rooms_synced = 0;
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_rooms)) === $table_rooms) {
        $freed_occ = (int) $wpdb->query(
            "UPDATE $table_rooms r
             LEFT JOIN (
                 SELECT DISTINCT room_number
                 FROM $table_bookings
                 WHERE booking_status = 'checked_in'
                   AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101')
             ) b ON r.room_number = b.room_number
             SET r.status = 'available', r.updated_at = '{$now}'
             WHERE r.status = 'occupied' AND b.room_number IS NULL"
        );

        $freed_res = (int) $wpdb->query(
            "UPDATE $table_rooms r
             LEFT JOIN (
                 SELECT DISTINCT room_number
                 FROM $table_bookings
                 WHERE booking_status IN ('checked_in', 'reserved')
                   AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101')
             ) b ON r.room_number = b.room_number
             SET r.status = 'available', r.updated_at = '{$now}'
             WHERE r.status = 'reserved' AND b.room_number IS NULL"
        );

        $marked_occ = (int) $wpdb->query(
            "UPDATE $table_rooms r
             INNER JOIN (
                 SELECT DISTINCT room_number
                 FROM $table_bookings
                 WHERE booking_status = 'checked_in'
                   AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101')
             ) b ON r.room_number = b.room_number
             SET r.status = 'occupied', r.updated_at = '{$now}'
             WHERE r.status != 'occupied'"
        );

        $rooms_synced = $freed_occ + $freed_res + $marked_occ;
    }

    return array('checked_out' => $checked_out, 'rooms_synced' => $rooms_synced);
}

// Schedule hourly WP-Cron auto-checkout so rooms update even when dashboards are closed
add_action('init', function () {
    if (!wp_next_scheduled('kc_hotel_hourly_auto_checkout')) {
        wp_schedule_event(time(), 'hourly', 'kc_hotel_hourly_auto_checkout');
    }
});
add_action('kc_hotel_hourly_auto_checkout', function () {
    kc_hotel_auto_checkout_expired_bookings(true);
});

/**
 * 3. Dashboard Aggregator
 */
function kc_hotel_get_dashboard_data() {
    global $wpdb;
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';

    kc_hotel_cleanup_removed_test_bookings();
    kc_hotel_reconcile_guest_overrides();
    kc_hotel_auto_checkout_expired_bookings();

    $today = date('Y-m-d');
    $inventory = kc_hotel_get_room_inventory();

    // Fetch active bookings
    $active_bookings = $wpdb->get_results(
        "SELECT * FROM $table_bookings 
         WHERE booking_status IN ('checked_in', 'reserved') 
           AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101')
         ORDER BY id DESC", 
        ARRAY_A
    );

    // Map bookings by room number
    $room_bookings = [];
    foreach ($active_bookings as $b) {
        if (!isset($room_bookings[$b['room_number']])) {
            $room_bookings[$b['room_number']] = $b;
        }
    }

    $room_rack = [];
    $occupied_count = 0;
    $reserved_count = 0;
    $maintenance_count = 0;
    $cleaning_count = 0;
    $available_count = 0;

    foreach ($inventory as $room) {
        $num = $room['number'];
        $base_status = $room['status'];

        if (isset($room_bookings[$num])) {
            $active_b = $room_bookings[$num];
            $status = $active_b['booking_status'] === 'checked_in' ? 'occupied' : 'reserved';
            if ($status === 'occupied') $occupied_count++;
            if ($status === 'reserved') $reserved_count++;

            $room_rack[] = array_merge($room, [
                'status' => $status,
                'active_guest' => $active_b
            ]);
        } else {
            if ($base_status === 'maintenance') {
                $maintenance_count++;
                $room_rack[] = array_merge($room, ['status' => 'maintenance', 'active_guest' => null]);
            } elseif ($base_status === 'cleaning') {
                $cleaning_count++;
                $room_rack[] = array_merge($room, ['status' => 'cleaning', 'active_guest' => null]);
            } else {
                $available_count++;
                $room_rack[] = array_merge($room, ['status' => 'available', 'active_guest' => null]);
            }
        }
    }

    // Sort Room Rack: Rooms booked (reserved) and rooms with guests who haven't checked out (occupied) are at the top!
    usort($room_rack, function($a, $b) {
        $priority = [
            'occupied'    => 1, // In-house guest (hasn't checked out)
            'reserved'    => 2, // Room booked awaiting check-in
            'cleaning'    => 3,
            'maintenance' => 4,
            'available'   => 5
        ];
        $pA = $priority[$a['status']] ?? 99;
        $pB = $priority[$b['status']] ?? 99;
        if ($pA !== $pB) {
            return $pA - $pB;
        }
        if ($a['branch'] !== $b['branch']) {
            return strcmp($a['branch'], $b['branch']);
        }
        return strnatcasecmp($a['number'], $b['number']);
    });

    $total_rooms = count($inventory);
    $occupancy_rate = $total_rooms > 0 ? round(($occupied_count / $total_rooms) * 100) : 0;

    // Daily KPIs
    $today_checkins = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $table_bookings WHERE check_in = %s AND booking_status != 'cancelled' AND created_at >= '2026-09-27 00:00:00' AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101')", 
        $today
    ));
    $today_checkouts = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $table_bookings WHERE check_out = %s AND booking_status != 'cancelled' AND created_at >= '2026-09-27 00:00:00' AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101')", 
        $today
    ));

    $today_revenue = $wpdb->get_var($wpdb->prepare(
        "SELECT SUM(amount_paid) FROM $table_bookings WHERE DATE(created_at) = %s AND booking_status != 'cancelled' AND created_at >= '2026-09-27 00:00:00' AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101')", 
        $today
    ));

    $total_balance_due = $wpdb->get_var(
        "SELECT SUM(balance_due) FROM $table_bookings WHERE booking_status IN ('checked_in', 'reserved') AND created_at >= '2026-09-27 00:00:00' AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101')"
    );

    $all_time_revenue = $wpdb->get_var(
        "SELECT SUM(amount_paid) FROM $table_bookings WHERE booking_status != 'cancelled' AND created_at >= '2026-09-27 00:00:00' AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101')"
    );

    // All bookings list: In-house guests (haven't checked out) and booked rooms (reserved) appear first at the top!
    $all_bookings = $wpdb->get_results(
        "SELECT * FROM $table_bookings 
         WHERE created_at >= '2026-09-27 00:00:00'
           AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101') 
         ORDER BY 
            CASE 
                WHEN booking_status = 'checked_in' THEN 1
                WHEN booking_status = 'reserved' THEN 2
                WHEN booking_status = 'checked_out' THEN 3
                WHEN booking_status = 'cancelled' THEN 4
                ELSE 5
            END ASC,
            id DESC 
         LIMIT 200", 
        ARRAY_A
    );

    // Pending Transfer Claims (unverified)
    $pending_transfers = $wpdb->get_results(
        "SELECT * FROM $table_bookings WHERE transfer_claimed = 1 AND transfer_verified = 0 ORDER BY id DESC",
        ARRAY_A
    );

    return [
        'kpis' => [
            'total_rooms' => $total_rooms,
            'available' => $available_count,
            'occupied' => $occupied_count,
            'reserved' => $reserved_count,
            'maintenance' => $maintenance_count,
            'cleaning' => $cleaning_count,
            'occupancy_rate' => $occupancy_rate,
            'today_checkins' => intval($today_checkins),
            'today_checkouts' => intval($today_checkouts),
            'today_revenue' => floatval($today_revenue ?: 0),
            'total_balance_due' => floatval($total_balance_due ?: 0),
            'all_time_revenue' => floatval($all_time_revenue ?: 0),
            'pending_transfers_count' => count($pending_transfers)
        ],
        'rooms' => $room_rack,
        'bookings' => $all_bookings,
        'pending_transfers' => $pending_transfers,
        'bank_details' => kc_hotel_get_bank_details(),
        'today' => $today
    ];
}

// -----------------------------------------------------------------------------
// AJAX ENDPOINTS & SECURITY GUARDS
// -----------------------------------------------------------------------------

/**
 * Verify Front Desk Staff Session or Logged-in WordPress Administrator/Staff
 */
function kc_hotel_verify_staff_session() {
    if (is_user_logged_in() && current_user_can('edit_posts')) {
        return true;
    }
    $token = sanitize_text_field($_REQUEST['token'] ?? ($_SERVER['HTTP_X_KC_HOTEL_TOKEN'] ?? ''));
    if (!empty($token) && wp_verify_nonce($token, 'kc_hotel_reception_session')) {
        return true;
    }
    return false;
}

/**
 * Verify Administrator Session (PIN 1122 or WP Admin)
 */
function kc_hotel_verify_admin_session() {
    if (is_user_logged_in() && current_user_can('manage_options')) {
        return true;
    }
    $pin = sanitize_text_field($_REQUEST['admin_pin'] ?? ($_REQUEST['pin'] ?? ''));
    $stored_admin_pin = get_option('kc_hotel_admin_pin', '1122');
    if ($pin === '1122' || $pin === $stored_admin_pin) {
        return true;
    }
    $admin_token = sanitize_text_field($_REQUEST['admin_token'] ?? '');
    if (!empty($admin_token) && wp_verify_nonce($admin_token, 'kc_hotel_admin_session')) {
        return true;
    }
    return false;
}

// Verify Security PIN (Admin: 1122 | Staff: 1613, 5957)
add_action('wp_ajax_kc_hotel_verify_pin', 'kc_hotel_ajax_verify_pin');
add_action('wp_ajax_nopriv_kc_hotel_verify_pin', 'kc_hotel_ajax_verify_pin');
function kc_hotel_ajax_verify_pin() {
    $pin = isset($_POST['pin']) ? sanitize_text_field($_POST['pin']) : '';
    $stored_admin_pin = get_option('kc_hotel_admin_pin', '1122');
    $stored_staff_pin = get_option('kc_hotel_pin', '1613');

    if ($pin === '1122' || $pin === $stored_admin_pin || (is_user_logged_in() && current_user_can('manage_options'))) {
        $token = wp_create_nonce('kc_hotel_reception_session');
        $admin_token = wp_create_nonce('kc_hotel_admin_session');
        wp_send_json_success([
            'role' => 'admin',
            'token' => $token,
            'admin_token' => $admin_token,
            'message' => 'Admin authorized (Full Master Access - PIN 1122)'
        ]);
    } elseif ($pin === '1613' || $pin === '5957' || $pin === $stored_staff_pin || is_user_logged_in()) {
        $token = wp_create_nonce('kc_hotel_reception_session');
        wp_send_json_success([
            'role' => 'staff',
            'token' => $token,
            'message' => 'Staff PIN accepted'
        ]);
    } else {
        wp_send_json_error(['message' => 'Invalid Security PIN. Please enter Staff PIN (1613 / 5957) or Admin PIN (1122).']);
    }
}

/**
 * AJAX: Admin Update Any Part of a Booking (Protected with PIN 1122)
 */
add_action('wp_ajax_kc_hotel_admin_update_booking', 'kc_hotel_ajax_admin_update_booking');
add_action('wp_ajax_nopriv_kc_hotel_admin_update_booking', 'kc_hotel_ajax_admin_update_booking');
function kc_hotel_ajax_admin_update_booking() {
    if (!kc_hotel_verify_admin_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Admin password (1122) required to edit booking records.'], 403);
    }

    global $wpdb;
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    $table_rooms    = $wpdb->prefix . 'kc_hotel_rooms';

    $id = intval($_POST['id'] ?? 0);
    if (!$id) {
        wp_send_json_error(['message' => 'Invalid booking ID.']);
    }

    $existing = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE id = %d", $id), ARRAY_A);
    if (!$existing) {
        wp_send_json_error(['message' => 'Booking record not found in database.']);
    }

    // Extract and sanitize fields
    $guest_name       = sanitize_text_field($_POST['guest_name'] ?? $existing['guest_name']);
    $guest_phone      = sanitize_text_field($_POST['guest_phone'] ?? $existing['guest_phone']);
    $raw_guest_email  = isset($_POST['guest_email']) ? trim(wp_unslash($_POST['guest_email'])) : ($existing['guest_email'] ?? '');
    $guest_email      = !empty($raw_guest_email) ? sanitize_email($raw_guest_email) : '';
    $guest_id_number  = sanitize_text_field($_POST['guest_id_number'] ?? $existing['guest_id_number']);
    $guest_address    = sanitize_textarea_field($_POST['guest_address'] ?? $existing['guest_address']);
    $room_number      = sanitize_text_field($_POST['room_number'] ?? $existing['room_number']);
    $room_type        = sanitize_text_field($_POST['room_type'] ?? $existing['room_type']);
    $branch           = sanitize_text_field($_POST['branch'] ?? $existing['branch']);
    $check_in         = sanitize_text_field($_POST['check_in'] ?? $existing['check_in']);
    $check_out        = sanitize_text_field($_POST['check_out'] ?? $existing['check_out']);
    
    // Duration
    $nights = intval($_POST['nights'] ?? 0);
    if ($nights <= 0) {
        $d1 = new DateTime($check_in);
        $d2 = new DateTime($check_out);
        $nights = max(1, $d1->diff($d2)->days);
    }

    $rate_per_night   = floatval($_POST['rate_per_night'] ?? $existing['rate_per_night']);
    $total_amount     = floatval($_POST['total_amount'] ?? ($rate_per_night * $nights));
    $amount_paid      = floatval($_POST['amount_paid'] ?? $existing['amount_paid']);
    $balance_due      = isset($_POST['balance_due']) ? floatval($_POST['balance_due']) : max(0.00, $total_amount - $amount_paid);

    $booking_status   = sanitize_text_field($_POST['booking_status'] ?? $existing['booking_status']);
    $payment_status   = sanitize_text_field($_POST['payment_status'] ?? $existing['payment_status']);
    $payment_method   = sanitize_text_field($_POST['payment_method'] ?? $existing['payment_method']);
    $payment_reference= sanitize_text_field($_POST['payment_reference'] ?? $existing['payment_reference']);
    $receptionist_name= sanitize_text_field($_POST['receptionist_name'] ?? $existing['receptionist_name']);
    $notes            = sanitize_textarea_field($_POST['notes'] ?? $existing['notes']);

    if (empty($_POST['payment_status'])) {
        if ($balance_due <= 0 && $amount_paid > 0) {
            $payment_status = 'paid';
        } elseif ($amount_paid > 0) {
            $payment_status = 'partial';
        } else {
            $payment_status = 'pending';
        }
    }

    $update_data = [
        'guest_name'        => $guest_name,
        'guest_phone'       => $guest_phone,
        'guest_email'       => $guest_email,
        'guest_id_number'   => $guest_id_number,
        'guest_address'     => $guest_address,
        'room_number'       => $room_number,
        'room_type'         => $room_type,
        'branch'            => (stripos($branch, 'Annex') !== false) ? 'The Annex' : 'Main Hotel',
        'check_in'          => $check_in,
        'check_out'         => $check_out,
        'nights'            => $nights,
        'rate_per_night'    => $rate_per_night,
        'total_amount'      => $total_amount,
        'amount_paid'       => $amount_paid,
        'balance_due'       => $balance_due,
        'payment_status'    => $payment_status,
        'payment_method'    => $payment_method,
        'payment_reference' => $payment_reference,
        'booking_status'    => $booking_status,
        'notes'             => $notes,
        'receptionist_name' => $receptionist_name,
        'updated_at'        => current_time('mysql')
    ];

    $wpdb->update($table_bookings, $update_data, ['id' => $id]);

    // Synchronize Room Status
    $old_room = $existing['room_number'];
    $new_room = $room_number;

    if ($booking_status === 'checked_in') {
        $wpdb->update($table_rooms, ['status' => 'occupied'], ['room_number' => $new_room]);
    } elseif ($booking_status === 'reserved') {
        $wpdb->update($table_rooms, ['status' => 'reserved'], ['room_number' => $new_room]);
    } elseif (in_array($booking_status, ['checked_out', 'cancelled'])) {
        $other_active = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_bookings WHERE room_number = %s AND id != %d AND booking_status = 'checked_in'",
            $new_room, $id
        ));
        if (!$other_active) {
            $wpdb->update($table_rooms, ['status' => 'available'], ['room_number' => $new_room]);
        }
    }

    if ($old_room !== $new_room) {
        $old_active = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_bookings WHERE room_number = %s AND id != %d AND booking_status = 'checked_in'",
            $old_room, $id
        ));
        if (!$old_active) {
            $wpdb->update($table_rooms, ['status' => 'available'], ['room_number' => $old_room]);
        }
    }

    wp_send_json_success([
        'message' => "Booking {$existing['booking_ref']} successfully updated by Admin!",
        'booking' => array_merge($existing, $update_data)
    ]);
}

// Get Dashboard Data (Protected)
add_action('wp_ajax_kc_hotel_get_dashboard', 'kc_hotel_ajax_get_dashboard');
add_action('wp_ajax_nopriv_kc_hotel_get_dashboard', 'kc_hotel_ajax_get_dashboard');
/**
 * AJAX: Admin Delete Booking (Protected with PIN 1122 or Admin Token)
 */
add_action('wp_ajax_kc_hotel_admin_delete_booking', 'kc_hotel_ajax_admin_delete_booking');
add_action('wp_ajax_nopriv_kc_hotel_admin_delete_booking', 'kc_hotel_ajax_admin_delete_booking');
function kc_hotel_ajax_admin_delete_booking() {
    if (!kc_hotel_verify_admin_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Admin password (1122) required to delete booking records.'], 403);
    }

    global $wpdb;
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    $table_rooms    = $wpdb->prefix . 'kc_hotel_rooms';

    $id = intval($_POST['id'] ?? 0);
    if (!$id) {
        wp_send_json_error(['message' => 'Invalid booking ID provided.']);
    }

    $b = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE id = %d", $id), ARRAY_A);
    if (!$b) {
        wp_send_json_error(['message' => 'Booking not found or already deleted.']);
    }

    $ref = $b['booking_ref'];
    $guest_name = $b['guest_name'];
    $room_num = $b['room_number'];
    $status = $b['booking_status'];

    // Delete the booking record
    $deleted = $wpdb->delete($table_bookings, ['id' => $id]);

    // If room was reserved or occupied by this booking, check if another active booking exists
    if ($room_num && in_array($status, ['checked_in', 'reserved'])) {
        $other_active = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_bookings WHERE room_number = %s AND id != %d AND booking_status IN ('checked_in', 'reserved')",
            $room_num, $id
        ));
        if (!$other_active) {
            $wpdb->update($table_rooms, ['status' => 'available'], ['room_number' => $room_num]);
        }
    }

    wp_send_json_success([
        'message' => "Booking {$ref} for {$guest_name} has been permanently deleted by Administrator.",
        'deleted_id' => $id,
        'booking_ref' => $ref
    ]);
}

function kc_hotel_ajax_get_dashboard() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    $data = kc_hotel_get_dashboard_data();
    $staff_name = sanitize_text_field($_REQUEST['staff_name'] ?? 'Front Desk Staff');
    $active_shift = kc_hotel_get_or_create_active_shift($staff_name);
    $shift_summary = kc_hotel_get_active_shift_summary($active_shift);
    $data['active_shift'] = $active_shift;
    $data['shift_summary'] = $shift_summary;
    wp_send_json_success($data);
}

// Save Bank Settings (Protected - Restricted to Administrator)
add_action('wp_ajax_kc_hotel_save_bank_settings', 'kc_hotel_ajax_save_bank_settings');
function kc_hotel_ajax_save_bank_settings() {
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized: Administrator privileges required to change bank account settings.'], 403);
    }

    $bank_name = sanitize_text_field($_POST['bank_name'] ?? '');
    $account_name = sanitize_text_field($_POST['account_name'] ?? '');
    $account_number = sanitize_text_field($_POST['account_number'] ?? '');
    $notification_email_raw = isset($_POST['notification_email']) ? trim(wp_unslash($_POST['notification_email'])) : null;
    $notification_email = ($notification_email_raw !== null && $notification_email_raw !== '') ? sanitize_email($notification_email_raw) : '';
    $manager_phone = sanitize_text_field($_POST['manager_phone'] ?? '');
    $webhook_url = esc_url_raw($_POST['webhook_url'] ?? '');
    $callmebot_apikey = sanitize_text_field($_POST['callmebot_apikey'] ?? '');

    if ($bank_name) update_option('kc_hotel_bank_name', $bank_name);
    if ($account_name) update_option('kc_hotel_bank_account_name', $account_name);
    if ($account_number) update_option('kc_hotel_bank_account_number', $account_number);
    if ($notification_email_raw !== null) update_option('kc_hotel_notification_email', $notification_email);
    if ($manager_phone) update_option('kc_hotel_manager_phone', $manager_phone);
    if (isset($_POST['webhook_url'])) update_option('kc_notification_webhook_url', $webhook_url);
    if (isset($_POST['callmebot_apikey'])) update_option('kc_callmebot_apikey', $callmebot_apikey);

    wp_send_json_success([
        'message' => 'Bank details & notification settings saved successfully!',
        'bank_details' => kc_hotel_get_bank_details()
    ]);
}

// Create New Booking (Internal Front Desk - Protected)
// No details are compulsory: smart fallbacks provided for fast walk-in check-in
add_action('wp_ajax_kc_hotel_create_booking', 'kc_hotel_ajax_create_booking');
add_action('wp_ajax_nopriv_kc_hotel_create_booking', 'kc_hotel_ajax_create_booking');
function kc_hotel_ajax_create_booking() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    global $wpdb;
    $table = $wpdb->prefix . 'kc_hotel_bookings';

    $guest_name = sanitize_text_field($_POST['guest_name'] ?? '');
    if (empty($guest_name)) {
        $guest_name = 'Walk-in Guest';
    }

    $guest_phone = sanitize_text_field($_POST['guest_phone'] ?? '');
    $raw_guest_email = isset($_POST['guest_email']) ? trim(wp_unslash($_POST['guest_email'])) : '';
    $guest_email = !empty($raw_guest_email) ? sanitize_email($raw_guest_email) : '';
    $guest_id_number = sanitize_text_field($_POST['guest_id_number'] ?? '');
    $guest_address = sanitize_textarea_field($_POST['guest_address'] ?? '');
    $custom_room = strtoupper(trim(sanitize_text_field($_POST['custom_room_number'] ?? '')));
    $room_number = strtoupper(trim(sanitize_text_field($_POST['room_number'] ?? '')));
    if (!empty($custom_room)) {
        $room_number = $custom_room;
    }
    $room_type_input = sanitize_text_field($_POST['room_type'] ?? '');
    $custom_rate = floatval($_POST['custom_rate'] ?? 0);
    $check_in = sanitize_text_field($_POST['check_in'] ?? '');
    $check_out = sanitize_text_field($_POST['check_out'] ?? '');
    $amount_paid = floatval($_POST['amount_paid'] ?? 0);
    $payment_method = sanitize_text_field($_POST['payment_method'] ?? 'cash');
    $payment_reference = sanitize_text_field($_POST['payment_reference'] ?? '');
    $booking_status = sanitize_text_field($_POST['booking_status'] ?? 'checked_in');
    $notes = sanitize_textarea_field($_POST['notes'] ?? '');
    $receptionist_name = sanitize_text_field($_POST['receptionist_name'] ?? 'Front Desk Staff');

    // Default dates if omitted: check-in today, check-out tomorrow
    if (empty($check_in)) {
        $check_in = current_time('Y-m-d');
    }
    if (empty($check_out)) {
        $check_out = date('Y-m-d', strtotime('+1 day', strtotime($check_in)));
    }

    $inventory = kc_hotel_get_room_inventory();
    $matched_room = null;

    if (!empty($room_number)) {
        foreach ($inventory as $r) {
            if ($r['number'] === $room_number) {
                $matched_room = $r;
                break;
            }
        }
    }

    // If room number provided (e.g. M-109, LN-01, GN-05) but not in inventory, auto-register it!
    if (!$matched_room && !empty($room_number)) {
        $table_rooms = $wpdb->prefix . 'kc_hotel_rooms';
        $r_type = !empty($room_type_input) ? $room_type_input : 'Love Night Room';
        $r_branch = (strpos($room_number, 'A-') === 0) ? 'The Annex' : 'Main Hotel';
        $r_rate = ($custom_rate > 0) ? $custom_rate : ((stripos($r_type, 'Golden Nest') !== false) ? 55000.00 : 45000.00);

        $wpdb->insert($table_rooms, [
            'room_number' => $room_number,
            'room_type'   => $r_type,
            'branch'      => $r_branch,
            'rate'        => $r_rate,
            'features'    => 'King Bed, Air Conditioning, Ensuite Bath, Satellite TV, Free Wi-Fi',
            'status'      => 'available',
            'created_at'  => current_time('mysql'),
            'updated_at'  => current_time('mysql')
        ]);
        $matched_room = [
            'id'       => $wpdb->insert_id,
            'number'   => $room_number,
            'type'     => $r_type,
            'branch'   => $r_branch,
            'rate'     => $r_rate,
            'features' => 'King Bed, Air Conditioning, Ensuite Bath, Satellite TV, Free Wi-Fi',
            'status'   => 'available'
        ];
    }

    // If room not chosen or not found, auto-assign the first available room
    if (!$matched_room) {
        $dash = kc_hotel_get_dashboard_data();
        if (!empty($dash['rooms'])) {
            foreach ($dash['rooms'] as $dr) {
                if ($dr['status'] === 'available') {
                    $matched_room = $dr;
                    $room_number = $dr['number'];
                    break;
                }
            }
        }
    }

    // Fallback to first room in inventory if still unassigned
    if (!$matched_room && !empty($inventory)) {
        $matched_room = $inventory[0];
        $room_number = $matched_room['number'];
    }

    if (!$matched_room) {
        wp_send_json_error(['message' => 'No rooms configured in hotel inventory.']);
    }

    $final_room_type = !empty($room_type_input) ? $room_type_input : ($matched_room['type'] ?: 'Love Night Room');
    $final_branch = !empty($matched_room['branch']) ? $matched_room['branch'] : ((strpos($room_number, 'A-') === 0) ? 'The Annex' : 'Main Hotel');

    // Allow receptionist to override rate on the fly if custom_rate passed
    if ($custom_rate > 0) {
        $rate_per_night = $custom_rate;
    } else {
        $rate_per_night = floatval($matched_room['rate']);
    }

    $date1 = new DateTime($check_in);
    $date2 = new DateTime($check_out);
    $nights = $date1->diff($date2)->days;
    if ($nights < 1) $nights = 1;

    $total_amount = $rate_per_night * $nights;
    $balance_due = max(0, $total_amount - $amount_paid);

    $payment_status = 'pending';
    if ($amount_paid >= $total_amount) {
        $payment_status = 'paid';
    } elseif ($amount_paid > 0) {
        $payment_status = 'partial';
    }

    $booking_ref = 'KC-' . date('y') . '-' . strtoupper(wp_generate_password(5, false, false));

    $insert_result = $wpdb->insert(
        $table,
        [
            'booking_ref' => $booking_ref,
            'guest_name' => $guest_name,
            'guest_phone' => $guest_phone,
            'guest_email' => $guest_email,
            'guest_id_number' => $guest_id_number,
            'guest_address' => $guest_address,
            'room_number' => $room_number,
            'room_type' => $final_room_type,
            'branch' => $final_branch,
            'check_in' => $check_in,
            'check_out' => $check_out,
            'nights' => $nights,
            'rate_per_night' => $rate_per_night,
            'total_amount' => $total_amount,
            'amount_paid' => $amount_paid,
            'balance_due' => $balance_due,
            'payment_status' => $payment_status,
            'payment_method' => $payment_method,
            'payment_reference' => $payment_reference,
            'booking_status' => $booking_status,
            'notes' => $notes,
            'receptionist_name' => $receptionist_name
        ]
    );

    if ($insert_result) {
        $booking_id = $wpdb->insert_id;
        wp_send_json_success([
            'message' => "Reservation $booking_ref successfully created for Room $room_number!",
            'booking_id' => $booking_id,
            'booking_ref' => $booking_ref
        ]);
    } else {
        wp_send_json_error(['message' => 'Database error while saving reservation.']);
    }
}

/**
 * -----------------------------------------------------------------------------
 * RECEPTIONIST ROOM PRICE EDITOR (Individual Room or Category Bulk Update)
 * -----------------------------------------------------------------------------
 */
add_action('wp_ajax_kc_hotel_update_room_price', 'kc_hotel_ajax_update_room_price');
add_action('wp_ajax_nopriv_kc_hotel_update_room_price', 'kc_hotel_ajax_update_room_price');
function kc_hotel_ajax_update_room_price() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    global $wpdb;
    $table_rooms = $wpdb->prefix . 'kc_hotel_rooms';

    $room_id = intval($_POST['room_id'] ?? 0);
    $room_type = sanitize_text_field($_POST['room_type'] ?? '');
    $new_rate = floatval($_POST['rate'] ?? 0);
    $apply_to_all_same_type = !empty($_POST['apply_to_all_type']);

    if ($new_rate <= 0) {
        wp_send_json_error(['message' => 'Please provide a valid room rate greater than ₦0.']);
    }

    if ($apply_to_all_same_type && !empty($room_type)) {
        $wpdb->update(
            $table_rooms,
            ['rate' => $new_rate],
            ['room_type' => $room_type]
        );
        wp_send_json_success([
            'message' => "All rooms in category '{$room_type}' updated to ₦" . number_format($new_rate, 2) . " successfully!",
            'rate' => $new_rate,
            'room_type' => $room_type
        ]);
    } elseif ($room_id > 0) {
        $wpdb->update(
            $table_rooms,
            ['rate' => $new_rate],
            ['id' => $room_id]
        );
        wp_send_json_success([
            'message' => "Room tariff updated to ₦" . number_format($new_rate, 2) . " successfully!",
            'rate' => $new_rate,
            'room_id' => $room_id
        ]);
    } else {
        wp_send_json_error(['message' => 'Invalid room specified for price update.']);
    }
}

/**
 * -----------------------------------------------------------------------------
 * FRONT DESK SHIFTS & RECEPTIONIST HANDOVER
 * -----------------------------------------------------------------------------
 */

/**
 * Helper: Get or Create Active Receptionist Shift
 */
function kc_hotel_get_or_create_active_shift($receptionist_name = 'Front Desk Staff') {
    global $wpdb;
    $table_shifts = $wpdb->prefix . 'kc_hotel_shifts';

    if ($wpdb->get_var("SHOW TABLES LIKE '$table_shifts'") !== $table_shifts) {
        kc_hotel_init_db();
    }

    $active = $wpdb->get_row("SELECT * FROM $table_shifts WHERE status = 'active' ORDER BY id DESC LIMIT 1", ARRAY_A);
    if ($active) {
        if (!empty($receptionist_name) && $receptionist_name !== 'Front Desk Staff' && ($active['receptionist_name'] === 'Front Desk Staff' || empty($active['receptionist_name']))) {
            $wpdb->update($table_shifts, ['receptionist_name' => $receptionist_name], ['id' => $active['id']]);
            $active['receptionist_name'] = $receptionist_name;
        }
        return $active;
    }

    $shift_code = 'REC-SHIFT-' . current_time('Ymd') . '-' . strtoupper(wp_generate_password(4, false, false));
    $wpdb->insert($table_shifts, [
        'shift_code' => $shift_code,
        'receptionist_name' => !empty($receptionist_name) ? $receptionist_name : 'Front Desk Staff',
        'start_time' => current_time('mysql'),
        'status' => 'active'
    ]);

    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_shifts WHERE id = %d", $wpdb->insert_id), ARRAY_A);
}

/**
 * Helper: Calculate Active Shift Summary (Financials, Checkins/outs, Occupancy Snapshot)
 */
function kc_hotel_get_active_shift_summary($active_shift) {
    global $wpdb;
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';

    if (!$active_shift) {
        return [
            'total_bookings' => 0,
            'total_collected' => 0.00,
            'pos_collected' => 0.00,
            'cash_collected' => 0.00,
            'transfer_collected' => 0.00,
            'checkins_count' => 0,
            'checkouts_count' => 0,
            'rooms_occupied' => 0,
            'rooms_available' => 0,
            'bookings' => []
        ];
    }

    $start_time = $active_shift['start_time'];

    $bookings = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, booking_ref, guest_name, guest_phone, guest_address, room_number, room_type, check_in, check_out, total_amount, amount_paid, payment_method, payment_status, booking_status, created_at, receptionist_name
             FROM $table_bookings
             WHERE created_at >= %s
             ORDER BY id DESC",
            $start_time
        ),
        ARRAY_A
    );

    $total_bookings = count($bookings);
    $total_collected = 0.00;
    $pos_collected = 0.00;
    $cash_collected = 0.00;
    $transfer_collected = 0.00;
    $checkins_count = 0;
    $checkouts_count = 0;

    foreach ($bookings as $b) {
        $paid = (float)$b['amount_paid'];
        $total_collected += $paid;
        $pm = strtolower($b['payment_method'] ?? 'cash');
        if (strpos($pm, 'pos') !== false) {
            $pos_collected += $paid;
        } elseif (strpos($pm, 'transfer') !== false || strpos($pm, 'zcash') !== false || strpos($pm, 'easywallet') !== false) {
            $transfer_collected += $paid;
        } else {
            $cash_collected += $paid;
        }

        if ($b['booking_status'] === 'checked_in') {
            $checkins_count++;
        } elseif ($b['booking_status'] === 'checked_out') {
            $checkouts_count++;
        }
    }

    // Room occupancy snapshot
    $dash = kc_hotel_get_dashboard_data();
    $rooms_occupied = $dash['kpis']['occupied'] ?? 0;
    $rooms_available = $dash['kpis']['available'] ?? 0;

    return [
        'total_bookings' => $total_bookings,
        'total_collected' => $total_collected,
        'pos_collected' => $pos_collected,
        'cash_collected' => $cash_collected,
        'transfer_collected' => $transfer_collected,
        'checkins_count' => $checkins_count,
        'checkouts_count' => $checkouts_count,
        'rooms_occupied' => $rooms_occupied,
        'rooms_available' => $rooms_available,
        'bookings' => $bookings
    ];
}

/**
 * AJAX: Fetch Active Shift Details & Live Summary
 */
add_action('wp_ajax_kc_hotel_get_active_shift', 'kc_hotel_ajax_get_active_shift');
add_action('wp_ajax_nopriv_kc_hotel_get_active_shift', 'kc_hotel_ajax_get_active_shift');
function kc_hotel_ajax_get_active_shift() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    $staff = sanitize_text_field($_REQUEST['staff_name'] ?? 'Front Desk Staff');
    $active_shift = kc_hotel_get_or_create_active_shift($staff);
    $summary = kc_hotel_get_active_shift_summary($active_shift);

    wp_send_json_success([
        'shift' => $active_shift,
        'summary' => $summary
    ]);
}

/**
 * AJAX: Close Reception Shift & Handover to Incoming Attendant
 */
add_action('wp_ajax_kc_hotel_close_shift', 'kc_hotel_ajax_close_shift');
add_action('wp_ajax_nopriv_kc_hotel_close_shift', 'kc_hotel_ajax_close_shift');
function kc_hotel_ajax_close_shift() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    global $wpdb;
    $table_shifts = $wpdb->prefix . 'kc_hotel_shifts';

    $outgoing_staff = sanitize_text_field($_POST['outgoing_staff'] ?? '');
    $incoming_staff = sanitize_text_field($_POST['incoming_staff'] ?? '');
    $notes = sanitize_textarea_field($_POST['notes'] ?? '');

    if (empty($incoming_staff)) {
        wp_send_json_error(['message' => 'Please provide the name of the incoming receptionist taking over the shift.']);
    }

    $active_shift = kc_hotel_get_or_create_active_shift($outgoing_staff);
    if (!$active_shift) {
        wp_send_json_error(['message' => 'Could not find an active shift to close.']);
    }

    $summary = kc_hotel_get_active_shift_summary($active_shift);
    $end_time = current_time('mysql');

    // Update active shift to closed
    $wpdb->update(
        $table_shifts,
        [
            'receptionist_name' => !empty($outgoing_staff) ? $outgoing_staff : $active_shift['receptionist_name'],
            'incoming_receptionist' => $incoming_staff,
            'end_time' => $end_time,
            'total_bookings' => $summary['total_bookings'],
            'total_collected' => $summary['total_collected'],
            'pos_collected' => $summary['pos_collected'],
            'cash_collected' => $summary['cash_collected'],
            'transfer_collected' => $summary['transfer_collected'],
            'checkins_count' => $summary['checkins_count'],
            'checkouts_count' => $summary['checkouts_count'],
            'rooms_occupied' => $summary['rooms_occupied'],
            'rooms_available' => $summary['rooms_available'],
            'bookings_summary_json' => wp_json_encode($summary['bookings']),
            'handover_notes' => $notes,
            'status' => 'closed'
        ],
        ['id' => $active_shift['id']]
    );

    // Immediately start the new shift for incoming receptionist
    $new_shift_code = 'REC-SHIFT-' . current_time('Ymd') . '-' . strtoupper(wp_generate_password(4, false, false));
    $wpdb->insert(
        $table_shifts,
        [
            'shift_code' => $new_shift_code,
            'receptionist_name' => $incoming_staff,
            'start_time' => current_time('mysql'),
            'status' => 'active'
        ]
    );
    $new_shift_id = $wpdb->insert_id;

    wp_send_json_success([
        'message' => "Shift successfully closed by {$outgoing_staff}! Handed over to {$incoming_staff}.",
        'closed_shift' => [
            'shift_code' => $active_shift['shift_code'],
            'outgoing_receptionist' => !empty($outgoing_staff) ? $outgoing_staff : $active_shift['receptionist_name'],
            'incoming_receptionist' => $incoming_staff,
            'start_time' => date('d/m/Y h:i A', strtotime($active_shift['start_time'])),
            'end_time' => date('d/m/Y h:i A', strtotime($end_time)),
            'totals' => $summary,
            'bookings' => $summary['bookings'],
            'handover_notes' => $notes
        ],
        'new_shift' => [
            'id' => $new_shift_id,
            'shift_code' => $new_shift_code,
            'receptionist_name' => $incoming_staff,
            'start_time' => current_time('d/m/Y h:i A')
        ],
        'new_active_receptionist' => $incoming_staff
    ]);
}

/**
 * AJAX: Fetch Past Reception Shifts History
 */
add_action('wp_ajax_kc_hotel_get_shift_history', 'kc_hotel_ajax_get_shift_history');
add_action('wp_ajax_nopriv_kc_hotel_get_shift_history', 'kc_hotel_ajax_get_shift_history');
function kc_hotel_ajax_get_shift_history() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized.'], 403);
    }
    global $wpdb;
    $table_shifts = $wpdb->prefix . 'kc_hotel_shifts';

    $shifts = $wpdb->get_results(
        "SELECT id, shift_code, receptionist_name, incoming_receptionist, start_time, end_time, total_bookings, total_collected, pos_collected, cash_collected, transfer_collected, checkins_count, checkouts_count, rooms_occupied, rooms_available, handover_notes, bookings_summary_json, status
         FROM $table_shifts 
         ORDER BY id DESC 
         LIMIT 40",
        ARRAY_A
    );

    wp_send_json_success(['shifts' => $shifts ?: []]);
}

// -----------------------------------------------------------------------------
// GUEST PUBLIC TRANSFER SUBMISSION ("I HAVE PAID / MADE TRANSFER")
// -----------------------------------------------------------------------------

add_action('wp_ajax_kc_hotel_guest_submit_transfer', 'kc_hotel_ajax_guest_submit_transfer');
add_action('wp_ajax_nopriv_kc_hotel_guest_submit_transfer', 'kc_hotel_ajax_guest_submit_transfer');
function kc_hotel_ajax_guest_submit_transfer() {
    global $wpdb;
    $table = $wpdb->prefix . 'kc_hotel_bookings';

    $guest_name = sanitize_text_field($_POST['guest_name'] ?? '');
    $guest_phone = sanitize_text_field($_POST['guest_phone'] ?? '');
    $raw_guest_email = isset($_POST['guest_email']) ? trim(wp_unslash($_POST['guest_email'])) : '';
    $guest_email = !empty($raw_guest_email) ? sanitize_email($raw_guest_email) : '';
    $room_number = sanitize_text_field($_POST['room_number'] ?? '');
    $room_name = sanitize_text_field($_POST['room_name'] ?? '');
    $check_in = sanitize_text_field($_POST['check_in'] ?? ($_POST['checkin_date'] ?? ''));
    $check_out = sanitize_text_field($_POST['check_out'] ?? ($_POST['checkout_date'] ?? ''));

    // Transfer details
    $sender_name = sanitize_text_field($_POST['sender_name'] ?? '');
    $sender_bank = sanitize_text_field($_POST['sender_bank'] ?? '');
    $transfer_ref = sanitize_text_field($_POST['transfer_reference'] ?? ($_POST['transfer_ref'] ?? ''));
    $amount_claimed = floatval($_POST['amount_paid'] ?? ($_POST['total_amount'] ?? 0));
    $notes = sanitize_textarea_field($_POST['notes'] ?? ($_POST['special_requests'] ?? ''));

    if (empty($guest_name) || empty($guest_phone) || empty($check_in) || empty($check_out)) {
        wp_send_json_error(['message' => 'Please provide your full name, phone number, and stay dates.']);
    }

    if (empty($sender_name)) {
        wp_send_json_error(['message' => 'Please provide the Sender Account Name used to make the transfer.']);
    }

    $inventory = kc_hotel_get_room_inventory();
    $matched_room = null;
    if (!empty($room_number)) {
        foreach ($inventory as $r) {
            if ($r['number'] === $room_number) {
                $matched_room = $r;
                break;
            }
        }
    }
    if (!$matched_room && !empty($room_name)) {
        foreach ($inventory as $r) {
            if (strcasecmp($r['type'], $room_name) === 0 || stripos($r['type'], $room_name) !== false) {
                $matched_room = $r;
                $room_number = $r['number'];
                break;
            }
        }
    }
    if (!$matched_room && !empty($inventory)) {
        $matched_room = $inventory[0];
        $room_number = $matched_room['number'];
    }

    if (!$matched_room) {
        wp_send_json_error(['message' => 'Selected room not found.']);
    }

    $date1 = new DateTime($check_in);
    $date2 = new DateTime($check_out);
    $nights = $date1->diff($date2)->days;
    if ($nights < 1) $nights = 1;

    $rate = $matched_room['rate'];
    $total_amount = $rate * $nights;
    if ($amount_claimed <= 0) {
        $amount_claimed = $total_amount;
    }

    $balance_due = max(0, $total_amount - $amount_claimed);
    $booking_ref = 'KC-' . date('y') . '-' . strtoupper(wp_generate_password(5, false));

    $full_notes = trim("Guest reported manual bank transfer on " . date('Y-m-d H:i') . ".\nSender Account: $sender_name\nBank: $sender_bank\nRef/Session ID: " . ($transfer_ref ?: 'None') . ($notes ? "\nGuest Note: $notes" : ''));

    $wpdb->insert(
        $table,
        [
            'booking_ref' => $booking_ref,
            'guest_name' => $guest_name,
            'guest_phone' => $guest_phone,
            'guest_email' => $guest_email,
            'room_number' => $room_number,
            'room_type' => $matched_room['type'],
            'branch' => $matched_room['branch'],
            'check_in' => $check_in,
            'check_out' => $check_out,
            'nights' => $nights,
            'rate_per_night' => $rate,
            'total_amount' => $total_amount,
            'amount_paid' => $amount_claimed,
            'balance_due' => $balance_due,
            'payment_status' => 'pending', // pending front desk verification
            'payment_method' => 'transfer',
            'payment_reference' => $transfer_ref ?: 'Pending Zenith Verification',
            'booking_status' => 'reserved',
            'notes' => $full_notes,
            'receptionist_name' => 'Online Guest Booking',
            'transfer_claimed' => 1,
            'transfer_sender_name' => $sender_name,
            'transfer_sender_bank' => $sender_bank,
            'transfer_verified' => 0
        ]
    );

    $booking_id = $wpdb->insert_id;

    // 1. Dispatch Email Notification to Hotel Desk
    $bank_details = kc_hotel_get_bank_details();
    $notify_email = $bank_details['notification_email'] ?: 'admin@kelvincameo.com';

    $subject = "🔔 [NEW PAYMENT ALERT] ₦" . number_format($amount_claimed, 2) . " Claimed by $guest_name for Room $room_number";
    
    $headers = ['Content-Type: text/html; charset=UTF-8'];

    $email_body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;'>
      <div style='background: #060e1e; color: #fff; padding: 20px 24px; border-bottom: 2px solid #d4af37;'>
        <h2 style='margin: 0; color: #d4af37; font-size: 18px; text-transform: uppercase;'>Kelvin Cameo Resort Hotel</h2>
        <p style='margin: 4px 0 0; font-size: 12px; color: #94a3b8;'>Front Desk & Reservation Alert • RC 1513032</p>
      </div>

      <div style='padding: 24px; color: #1e293b;'>
        <div style='background: #ecfdf5; border: 1px solid #10b981; border-radius: 8px; padding: 12px 16px; margin-bottom: 20px;'>
          <strong style='color: #065f46; font-size: 14px;'>A guest has tapped 'I Have Paid / Made Transfer'</strong>
          <div style='color: #047857; font-size: 12px; margin-top: 2px;'>Please verify credit alert on Zenith Bank Account: <strong>1311320179</strong></div>
        </div>

        <table style='width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 20px;'>
          <tr style='border-bottom: 1px solid #f1f5f9;'>
            <td style='padding: 8px 0; color: #64748b;'>Booking Reference:</td>
            <td style='padding: 8px 0; font-weight: bold; color: #1a428a;'>$booking_ref</td>
          </tr>
          <tr style='border-bottom: 1px solid #f1f5f9;'>
            <td style='padding: 8px 0; color: #64748b;'>Guest Name:</td>
            <td style='padding: 8px 0; font-weight: bold;'>$guest_name</td>
          </tr>
          <tr style='border-bottom: 1px solid #f1f5f9;'>
            <td style='padding: 8px 0; color: #64748b;'>Phone Number:</td>
            <td style='padding: 8px 0; font-weight: bold;'>$guest_phone</td>
          </tr>
          <tr style='border-bottom: 1px solid #f1f5f9;'>
            <td style='padding: 8px 0; color: #64748b;'>Room Assigned:</td>
            <td style='padding: 8px 0; font-weight: bold;'>$room_number ({$matched_room['type']} - {$matched_room['branch']})</td>
          </tr>
          <tr style='border-bottom: 1px solid #f1f5f9;'>
            <td style='padding: 8px 0; color: #64748b;'>Stay Dates:</td>
            <td style='padding: 8px 0;'>$check_in to $check_out ($nights Night" . ($nights > 1 ? 's' : '') . ")</td>
          </tr>
          <tr style='border-bottom: 1px solid #f1f5f9;'>
            <td style='padding: 8px 0; color: #64748b;'>Amount Claimed:</td>
            <td style='padding: 8px 0; font-weight: bold; color: #065f46; font-size: 16px;'>₦" . number_format($amount_claimed, 2) . "</td>
          </tr>
          <tr style='border-bottom: 1px solid #f1f5f9;'>
            <td style='padding: 8px 0; color: #64748b;'>Sender Account Name:</td>
            <td style='padding: 8px 0; font-weight: bold; color: #0f172a;'>$sender_name</td>
          </tr>
          <tr style='border-bottom: 1px solid #f1f5f9;'>
            <td style='padding: 8px 0; color: #64748b;'>Sender Bank:</td>
            <td style='padding: 8px 0;'>$sender_bank</td>
          </tr>
          <tr>
            <td style='padding: 8px 0; color: #64748b;'>Transfer Ref / Session ID:</td>
            <td style='padding: 8px 0; font-family: monospace;'>$transfer_ref</td>
          </tr>
        </table>

        <div style='text-align: center; margin-top: 24px;'>
          <a href='https://kelvincameo.com/reception/' style='display: inline-block; background: #d4af37; color: #060e1e; font-weight: bold; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-size: 14px;'>
            Open Reception Dashboard & Verify Alert
          </a>
        </div>
      </div>

      <div style='background: #f8fafc; padding: 12px 24px; text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px solid #e2e8f0;'>
        Kelvin Cameo Resort Hotel • Opposite Suleiman Barau Technical College, Kwamba, Suleja, Niger State (Abuja Capital Corridor) • RC: 1513032
      </div>
    </div>";

    try {
        @wp_mail($notify_email, $subject, $email_body, $headers);
    } catch (\Throwable $e) {
        error_log("Hotel Alert Mail Error: " . $e->getMessage());
    }

    // 2. Dispatch Confirmation Email to Guest if email provided
    if ($guest_email) {
        $guest_subject = "Your Reservation Notification: Room $room_number at Kelvin Cameo Resort Hotel ($booking_ref)";
        $guest_body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;'>
          <div style='background: #060e1e; color: #fff; padding: 20px 24px; border-bottom: 2px solid #d4af37;'>
            <h2 style='margin: 0; color: #d4af37; font-size: 18px;'>Kelvin Cameo Resort Hotel</h2>
            <p style='margin: 4px 0 0; font-size: 12px; color: #94a3b8;'>Reservation & Payment Confirmation</p>
          </div>
          <div style='padding: 24px; color: #1e293b;'>
            <p>Dear <strong>$guest_name</strong>,</p>
            <p>Thank you for choosing Kelvin Cameo Resort Hotel. We have received your payment notification of <strong>₦" . number_format($amount_claimed, 2) . "</strong> for your stay in <strong>$room_number ({$matched_room['type']})</strong>.</p>
            <p>Our front desk has received the alert and is confirming the Zenith Bank credit. Your booking reference is <strong style='color: #1a428a;'>$booking_ref</strong>.</p>
            <p>Upon check-in, please present your booking reference or phone number at our executive front desk.</p>
            <p style='margin-top: 20px;'>Warm regards,<br><strong>Executive Front Desk</strong><br>Kelvin Cameo Resort Hotel & Suite<br>RC: 1513032</p>
          </div>
        </div>";
        try {
            @wp_mail($guest_email, $guest_subject, $guest_body, $headers);
        } catch (\Throwable $e) {}
    }

    // Generate Manager WhatsApp Ping URL (+234 805 555 8197)
    $manager_phone = get_option('kc_hotel_manager_phone', '+2348055558197');
    $clean_mgr_phone = preg_replace('/[^0-9]/', '', $manager_phone);
    if (substr($clean_mgr_phone, 0, 1) === '0') {
        $clean_mgr_phone = '234' . substr($clean_mgr_phone, 1);
    }
    if (empty($clean_mgr_phone)) {
        $clean_mgr_phone = '2348055558197';
    }

    $whatsapp_ping_text = "🏨 *KELVIN CAMEO RESORT — NEW RESERVATION ALERT*\n"
        . "────────────────────────\n"
        . "📌 *Ref:* {$booking_ref}\n"
        . "🛌 *Room:* {$matched_room['type']} (#{$room_number}, {$matched_room['branch']})\n"
        . "📅 *Stay:* {$check_in} to {$check_out} ({$nights} Nights)\n"
        . "👤 *Guest:* {$guest_name}\n"
        . "📞 *Phone:* {$guest_phone}\n"
        . "💰 *Total:* ₦" . number_format($total_amount) . "\n"
        . "🏦 *Payment Mode:* Zenith Bank Transfer (1311320179)\n"
        . "👤 *Sender Name:* {$sender_name}\n"
        . "🏛️ *Sender Bank:* {$sender_bank}\n"
        . ($notes ? "📝 *Notes:* {$notes}\n" : "")
        . "────────────────────────\n"
        . "Please confirm credit in Zenith Bank and assign room key at reception desk.";

    $manager_whatsapp_url = 'https://wa.me/' . $clean_mgr_phone . '?text=' . rawurlencode($whatsapp_ping_text);

    if (function_exists('kc_dispatch_server_whatsapp_ping')) {
        kc_dispatch_server_whatsapp_ping('New Booking: ' . $matched_room['type'] . ' - ' . $guest_name, $whatsapp_ping_text, [
            'ref' => $booking_ref,
            'guest' => $guest_name,
            'phone' => $guest_phone,
            'amount' => $total_amount
        ]);
    }

    wp_send_json_success([
        'message' => "Thank you! Your payment alert for $booking_ref has been received. Our front desk has been pinged and is verifying your transfer.",
        'booking_id' => $booking_id,
        'booking_ref' => $booking_ref,
        'guest_name' => $guest_name,
        'guest_phone' => $guest_phone,
        'guest_email' => $guest_email,
        'check_in' => $check_in,
        'check_out' => $check_out,
        'nights' => $nights,
        'total_amount' => $total_amount,
        'amount_paid' => $amount_claimed,
        'room_number' => $room_number,
        'room_type' => $matched_room['type'],
        'branch' => $matched_room['branch'],
        'sender_name' => $sender_name,
        'sender_bank' => $sender_bank,
        'manager_whatsapp_url' => $manager_whatsapp_url
    ]);
}

// -----------------------------------------------------------------------------
// VERIFY OR REJECT TRANSFER CLAIM (FRONT DESK ACTION)
// -----------------------------------------------------------------------------

add_action('wp_ajax_kc_hotel_verify_transfer', 'kc_hotel_ajax_verify_transfer');
add_action('wp_ajax_nopriv_kc_hotel_verify_transfer', 'kc_hotel_ajax_verify_transfer');
function kc_hotel_ajax_verify_transfer() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    global $wpdb;
    $table = $wpdb->prefix . 'kc_hotel_bookings';

    $id = intval($_POST['id'] ?? 0);
    $action_type = sanitize_text_field($_POST['action_type'] ?? 'confirm'); // confirm or reject

    $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
    if (!$booking) {
        wp_send_json_error(['message' => 'Booking record not found.']);
    }

    if ($action_type === 'confirm') {
        $amount = floatval($_POST['amount'] ?? $booking['amount_paid']);
        if ($amount <= 0) $amount = floatval($booking['total_amount']);

        $balance_due = max(0, floatval($booking['total_amount']) - $amount);
        $payment_status = $balance_due <= 0 ? 'paid' : 'partial';

        $updated_notes = trim($booking['notes'] . "\n[" . date('Y-m-d H:i') . "] Zenith Bank transfer of ₦" . number_format($amount, 2) . " verified by Front Desk.");

        $wpdb->update(
            $table,
            [
                'amount_paid' => $amount,
                'balance_due' => $balance_due,
                'payment_status' => $payment_status,
                'transfer_verified' => 1,
                'payment_reference' => 'ZENITH-VERIFIED-' . date('dHis'),
                'notes' => $updated_notes,
                'updated_at' => current_time('mysql')
            ],
            ['id' => $id]
        );

        wp_send_json_success([
            'message' => "Payment verified! Booking {$booking['booking_ref']} is confirmed.",
            'booking_id' => $id,
            'booking_ref' => $booking['booking_ref']
        ]);
    } else {
        // Reject
        $updated_notes = trim($booking['notes'] . "\n[" . date('Y-m-d H:i') . "] Transfer alert rejected/not found by Front Desk.");

        $wpdb->update(
            $table,
            [
                'transfer_claimed' => 0,
                'transfer_verified' => 0,
                'notes' => $updated_notes,
                'updated_at' => current_time('mysql')
            ],
            ['id' => $id]
        );

        wp_send_json_success([
            'message' => "Transfer claim flagged as unverified for {$booking['booking_ref']}."
        ]);
    }
}

// -----------------------------------------------------------------------------
// EXISTING ENDPOINTS (Save Room, Delete Room, Record Payment, Sales Analytics)
// -----------------------------------------------------------------------------

// Save Room (Add or Edit)
add_action('wp_ajax_kc_hotel_save_room', 'kc_hotel_ajax_save_room');
add_action('wp_ajax_nopriv_kc_hotel_save_room', 'kc_hotel_ajax_save_room');
function kc_hotel_ajax_save_room() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    global $wpdb;
    $table_rooms = $wpdb->prefix . 'kc_hotel_rooms';

    $id = intval($_POST['id'] ?? 0);
    $room_number = strtoupper(trim(sanitize_text_field($_POST['room_number'] ?? '')));
    $room_type = sanitize_text_field($_POST['room_type'] ?? '');
    $branch = sanitize_text_field($_POST['branch'] ?? 'Main Hotel');
    $rate = floatval($_POST['rate'] ?? 0);
    $features = sanitize_text_field($_POST['features'] ?? '');
    $status = sanitize_text_field($_POST['status'] ?? 'available');
    $image_url = sanitize_text_field($_POST['image_url'] ?? '');
    $remove_image = intval($_POST['remove_image'] ?? 0);

    if (empty($room_number) || empty($room_type) || $rate <= 0) {
        wp_send_json_error(['message' => 'Please provide a valid room number, room type, and nightly rate.']);
    }

    $existing = $wpdb->get_row($wpdb->prepare(
        "SELECT id FROM $table_rooms WHERE room_number = %s AND id != %d", 
        $room_number, 
        $id
    ));
    if ($existing) {
        wp_send_json_error(['message' => "Room number '$room_number' already exists in inventory."]);
    }

    if (!empty($_FILES['room_image']) && !empty($_FILES['room_image']['name'])) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $attachment_id = media_handle_upload('room_image', 0);
        if (!is_wp_error($attachment_id)) {
            $image_url = wp_get_attachment_url($attachment_id);
        } else {
            $uploaded = wp_handle_upload($_FILES['room_image'], ['test_form' => false]);
            if (!empty($uploaded['url'])) {
                $image_url = $uploaded['url'];
            }
        }
    } elseif ($remove_image) {
        $image_url = '';
    }

    $data = [
        'room_number' => $room_number,
        'room_type' => $room_type,
        'branch' => $branch,
        'rate' => $rate,
        'features' => $features,
        'status' => in_array($status, ['available', 'maintenance', 'cleaning']) ? $status : 'available',
        'updated_at' => current_time('mysql')
    ];

    if ($image_url !== '' || $remove_image) {
        $data['image_url'] = $image_url;
    }

    if ($id > 0) {
        $wpdb->update($table_rooms, $data, ['id' => $id]);
        wp_send_json_success([
            'message' => "Room $room_number successfully updated!",
            'room_id' => $id,
            'image_url' => $image_url
        ]);
    } else {
        $data['created_at'] = current_time('mysql');
        $wpdb->insert($table_rooms, $data);
        $new_id = $wpdb->insert_id;
        wp_send_json_success([
            'message' => "Room $room_number added to inventory!",
            'room_id' => $new_id,
            'image_url' => $image_url
        ]);
    }
}

// Delete Room
add_action('wp_ajax_kc_hotel_delete_room', 'kc_hotel_ajax_delete_room');
add_action('wp_ajax_nopriv_kc_hotel_delete_room', 'kc_hotel_ajax_delete_room');
function kc_hotel_ajax_delete_room() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    global $wpdb;
    $table_rooms = $wpdb->prefix . 'kc_hotel_rooms';
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';

    $id = intval($_POST['id'] ?? 0);
    $room = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_rooms WHERE id = %d", $id), ARRAY_A);

    if (!$room) {
        wp_send_json_error(['message' => 'Room not found in inventory.']);
    }

    $active_guest = $wpdb->get_row($wpdb->prepare(
        "SELECT guest_name, booking_ref FROM $table_bookings 
         WHERE room_number = %s AND booking_status = 'checked_in'", 
        $room['room_number']
    ));

    if ($active_guest) {
        wp_send_json_error([
            'message' => "Cannot delete Room {$room['room_number']}: Guest {$active_guest->guest_name} ({$active_guest->booking_ref}) is currently checked in. Please check out the guest first."
        ]);
    }

    $wpdb->delete($table_rooms, ['id' => $id]);
    wp_send_json_success([
        'message' => "Room {$room['room_number']} removed from inventory successfully."
    ]);
}

// Update Status (Check-in, Check-out, Cancel)
add_action('wp_ajax_kc_hotel_update_status', 'kc_hotel_ajax_update_status');
add_action('wp_ajax_nopriv_kc_hotel_update_status', 'kc_hotel_ajax_update_status');
function kc_hotel_ajax_update_status() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    global $wpdb;
    $table = $wpdb->prefix . 'kc_hotel_bookings';

    $id = intval($_POST['id'] ?? 0);
    $status = sanitize_text_field($_POST['status'] ?? '');

    $allowed = ['reserved', 'checked_in', 'checked_out', 'cancelled'];
    if (!$id || !in_array($status, $allowed)) {
        wp_send_json_error(['message' => 'Invalid status transition request.']);
    }

    $wpdb->update($table, ['booking_status' => $status, 'updated_at' => current_time('mysql')], ['id' => $id]);
    wp_send_json_success(['message' => 'Status updated successfully']);
}

// Record Additional Payment
add_action('wp_ajax_kc_hotel_record_payment', 'kc_hotel_ajax_record_payment');
add_action('wp_ajax_nopriv_kc_hotel_record_payment', 'kc_hotel_ajax_record_payment');
function kc_hotel_ajax_record_payment() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    global $wpdb;
    $table = $wpdb->prefix . 'kc_hotel_bookings';

    $id = intval($_POST['id'] ?? 0);
    $additional_amount = floatval($_POST['amount'] ?? 0);
    $method = sanitize_text_field($_POST['method'] ?? 'cash');
    $reference = sanitize_text_field($_POST['reference'] ?? '');

    if (!$id || $additional_amount <= 0) {
        wp_send_json_error(['message' => 'Invalid payment amount specified.']);
    }

    $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
    if (!$booking) {
        wp_send_json_error(['message' => 'Reservation not found.']);
    }

    $new_paid = floatval($booking['amount_paid']) + $additional_amount;
    $new_balance = max(0, floatval($booking['total_amount']) - $new_paid);

    $new_payment_status = 'pending';
    if ($new_paid >= floatval($booking['total_amount'])) {
        $new_payment_status = 'paid';
    } elseif ($new_paid > 0) {
        $new_payment_status = 'partial';
    }

    $new_notes = trim($booking['notes'] . "\n[" . date('Y-m-d H:i') . "] Added payment of ₦" . number_format($additional_amount, 2) . " via " . strtoupper($method) . ($reference ? " (Ref: $reference)" : ""));

    $wpdb->update(
        $table,
        [
            'amount_paid' => $new_paid,
            'balance_due' => $new_balance,
            'payment_status' => $new_payment_status,
            'payment_method' => $method,
            'payment_reference' => $reference ?: $booking['payment_reference'],
            'notes' => $new_notes,
            'updated_at' => current_time('mysql')
        ],
        ['id' => $id]
    );

    wp_send_json_success([
        'message' => 'Payment recorded successfully!',
        'amount_paid' => $new_paid,
        'balance_due' => $new_balance,
        'payment_status' => $new_payment_status
    ]);
}

// Sales Analytics & Statement Endpoint
add_action('wp_ajax_kc_hotel_get_sales_analytics', 'kc_hotel_ajax_get_sales_analytics');
add_action('wp_ajax_nopriv_kc_hotel_get_sales_analytics', 'kc_hotel_ajax_get_sales_analytics');
function kc_hotel_ajax_get_sales_analytics() {
    if (!kc_hotel_verify_staff_session()) {
        wp_send_json_error(['message' => 'Unauthorized: Valid staff session token required.'], 403);
    }
    global $wpdb;
    $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    $table_rooms    = $wpdb->prefix . 'kc_hotel_rooms';
    $table_shifts   = $wpdb->prefix . 'kc_hotel_shifts';

    kc_hotel_cleanup_removed_test_bookings();

    $period       = sanitize_text_field($_POST['period'] ?? 'all');
    $start_date   = sanitize_text_field($_POST['start_date'] ?? '');
    $end_date     = sanitize_text_field($_POST['end_date'] ?? '');
    $month_ym     = sanitize_text_field($_POST['month_ym'] ?? '');
    $staff_filter = sanitize_text_field($_POST['staff_filter'] ?? '');

    $today = current_time('Y-m-d');
    $where_date = "1=1";
    $days_in_period = 30;
    $effective_start_date = '2026-09-27';
    $effective_end_date   = $today;
    $timeline_label       = 'All-Time Cumulative Statement';

    if ($period === 'today') {
        $effective_start_date = $today;
        $effective_end_date   = $today;
        $where_date = $wpdb->prepare("(DATE(created_at) = %s OR DATE(check_in) = %s)", $today, $today);
        $days_in_period = 1;
        $timeline_label = 'Today (' . date('d M Y', strtotime($today)) . ')';
    } elseif ($period === 'yesterday') {
        $yest = date('Y-m-d', strtotime('-1 day', strtotime($today)));
        $effective_start_date = $yest;
        $effective_end_date   = $yest;
        $where_date = $wpdb->prepare("(DATE(created_at) = %s OR DATE(check_in) = %s)", $yest, $yest);
        $days_in_period = 1;
        $timeline_label = 'Yesterday (' . date('d M Y', strtotime($yest)) . ')';
    } elseif ($period === 'week') {
        $week_start = date('Y-m-d', strtotime('-7 days', strtotime($today)));
        $effective_start_date = $week_start;
        $effective_end_date   = $today;
        $where_date = $wpdb->prepare("DATE(created_at) >= %s", $week_start);
        $days_in_period = 7;
        $timeline_label = 'Last 7 Days (' . date('d M Y', strtotime($week_start)) . ' – ' . date('d M Y', strtotime($today)) . ')';
    } elseif ($period === 'month') {
        $month_start = date('Y-m-d', strtotime('-30 days', strtotime($today)));
        $effective_start_date = $month_start;
        $effective_end_date   = $today;
        $where_date = $wpdb->prepare("DATE(created_at) >= %s", $month_start);
        $days_in_period = 30;
        $timeline_label = 'Monthly Rolling 30 Days (' . date('d M Y', strtotime($month_start)) . ' – ' . date('d M Y', strtotime($today)) . ')';
    } elseif ($period === 'this_month') {
        $effective_start_date = date('Y-m-01', strtotime($today));
        $effective_end_date   = date('Y-m-t', strtotime($today));
        $where_date = $wpdb->prepare("(DATE(created_at) BETWEEN %s AND %s OR DATE(check_in) BETWEEN %s AND %s)", $effective_start_date, $effective_end_date, $effective_start_date, $effective_end_date);
        $days_in_period = max(1, (int)date('j', strtotime($today)));
        $timeline_label = 'Monthly Statement — ' . date('F Y', strtotime($effective_start_date));
    } elseif ($period === 'last_month') {
        $effective_start_date = date('Y-m-01', strtotime('first day of last month', strtotime($today)));
        $effective_end_date   = date('Y-m-t', strtotime('last day of last month', strtotime($today)));
        $where_date = $wpdb->prepare("(DATE(created_at) BETWEEN %s AND %s OR DATE(check_in) BETWEEN %s AND %s)", $effective_start_date, $effective_end_date, $effective_start_date, $effective_end_date);
        $days_in_period = (int)date('t', strtotime($effective_start_date));
        $timeline_label = 'Monthly Statement — ' . date('F Y', strtotime($effective_start_date));
    } elseif ($period === 'custom_month' && preg_match('/^\d{4}-\d{2}$/', $month_ym)) {
        $effective_start_date = $month_ym . '-01';
        $effective_end_date   = date('Y-m-t', strtotime($effective_start_date));
        $where_date = $wpdb->prepare("(DATE(created_at) BETWEEN %s AND %s OR DATE(check_in) BETWEEN %s AND %s)", $effective_start_date, $effective_end_date, $effective_start_date, $effective_end_date);
        $days_in_period = (int)date('t', strtotime($effective_start_date));
        $timeline_label = 'Monthly Statement — ' . date('F Y', strtotime($effective_start_date)) . ' (' . date('d M Y', strtotime($effective_start_date)) . ' – ' . date('d M Y', strtotime($effective_end_date)) . ')';
    } elseif ($period === 'custom_range' && (!empty($start_date) || !empty($end_date))) {
        $effective_start_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date) ? $start_date : '2026-09-27';
        $effective_end_date   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date) ? $end_date : $today;
        if ($effective_start_date > $effective_end_date) {
            $tmp = $effective_start_date;
            $effective_start_date = $effective_end_date;
            $effective_end_date = $tmp;
        }
        $where_date = $wpdb->prepare("(DATE(created_at) BETWEEN %s AND %s OR DATE(check_in) BETWEEN %s AND %s)", $effective_start_date, $effective_end_date, $effective_start_date, $effective_end_date);
        $days_in_period = max(1, (int)ceil((strtotime($effective_end_date) - strtotime($effective_start_date)) / 86400) + 1);
        $timeline_label = 'Custom Timeline: ' . date('d M Y', strtotime($effective_start_date)) . ' to ' . date('d M Y', strtotime($effective_end_date));
    } else {
        $first_booking = $wpdb->get_var("SELECT MIN(created_at) FROM $table_bookings WHERE booking_status != 'cancelled' AND created_at >= '2026-09-27 00:00:00' AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101')");
        $effective_start_date = $first_booking ? date('Y-m-d', strtotime($first_booking)) : '2026-09-27';
        $effective_end_date   = $today;
        $days = $first_booking ? ceil((time() - strtotime($first_booking)) / 86400) : 1;
        $days_in_period = max(1, $days);
        $timeline_label = 'All-Time Cumulative Audit (' . date('d M Y', strtotime($effective_start_date)) . ' – ' . date('d M Y', strtotime($today)) . ')';
    }

    $where_staff = "";
    if (!empty($staff_filter) && strtolower($staff_filter) !== 'all') {
        $where_staff = $wpdb->prepare(" AND LOWER(receptionist_name) = LOWER(%s)", $staff_filter);
    }

    $bookings = $wpdb->get_results(
        "SELECT * FROM $table_bookings 
         WHERE booking_status != 'cancelled' 
           AND created_at >= '2026-09-27 00:00:00'
           AND booking_ref NOT IN ('KC-26-MYRGQ', 'KC-2026-101') 
           AND $where_date
           $where_staff
         ORDER BY 
            CASE 
                WHEN booking_status = 'checked_in' THEN 1
                WHEN booking_status = 'reserved' THEN 2
                WHEN booking_status = 'checked_out' THEN 3
                ELSE 4
            END ASC,
            id DESC", 
        ARRAY_A
    );

    // Gather all known staff names from bookings and shifts for the filter dropdown (deduplicated case-insensitively)
    $booking_staff_names = $wpdb->get_col("SELECT DISTINCT receptionist_name FROM $table_bookings WHERE receptionist_name IS NOT NULL AND receptionist_name != '' AND created_at >= '2026-09-27 00:00:00'") ?: [];
    $shift_staff_names = [];
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_shifts'") === $table_shifts) {
        $shift_staff_names = $wpdb->get_col("SELECT DISTINCT receptionist_name FROM $table_shifts WHERE receptionist_name IS NOT NULL AND receptionist_name != ''") ?: [];
    }
    $raw_staff_pool = array_filter(array_merge(['Front Desk Staff'], $booking_staff_names, $shift_staff_names));
    $staff_map_ci = [];
    foreach ($raw_staff_pool as $nm) {
        $clean_nm = trim($nm);
        if ($clean_nm === '') continue;
        $k = strtolower($clean_nm);
        if (!isset($staff_map_ci[$k])) {
            $staff_map_ci[$k] = ucwords(strtolower($clean_nm));
        }
    }
    $all_staff_names = array_values($staff_map_ci);

    // Fetch active shift and historical shifts for the selected timeline
    $active_shift = kc_hotel_get_or_create_active_shift();
    $shifts_log = [];
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_shifts'") === $table_shifts) {
        if ($period === 'all') {
            $shifts_raw = $wpdb->get_results("SELECT * FROM $table_shifts ORDER BY id DESC LIMIT 25", ARRAY_A) ?: [];
        } else {
            $shifts_raw = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM $table_shifts WHERE DATE(start_time) BETWEEN %s AND %s OR status = 'active' ORDER BY id DESC LIMIT 25",
                    $effective_start_date,
                    $effective_end_date
                ),
                ARRAY_A
            ) ?: [];
        }
        foreach ($shifts_raw as $sh) {
            $shifts_log[] = [
                'id'                    => $sh['id'],
                'shift_code'            => $sh['shift_code'],
                'receptionist_name'     => $sh['receptionist_name'] ?: 'Front Desk Staff',
                'incoming_receptionist' => $sh['incoming_receptionist'] ?: '—',
                'start_time'            => !empty($sh['start_time']) ? date('d M Y, h:i A', strtotime($sh['start_time'])) : '—',
                'end_time'              => !empty($sh['end_time']) ? date('d M Y, h:i A', strtotime($sh['end_time'])) : ($sh['status'] === 'active' ? 'On Duty Now' : '—'),
                'status'                => $sh['status'],
                'total_bookings'        => intval($sh['total_bookings']),
                'total_collected'       => floatval($sh['total_collected']),
                'pos_collected'         => floatval($sh['pos_collected']),
                'cash_collected'        => floatval($sh['cash_collected']),
                'transfer_collected'    => floatval($sh['transfer_collected']),
                'handover_notes'        => $sh['handover_notes'] ?: ''
            ];
        }
    }

    $total_rooms = intval($wpdb->get_var("SELECT COUNT(*) FROM $table_rooms") ?: 31);

    $gross_sales = 0.0;
    $collected = 0.0;
    $receivables = 0.0;
    $occupied_nights = 0;
    $bookings_count = count($bookings);

    $by_wing = [
        'Main Hotel' => ['revenue' => 0.0, 'bookings' => 0, 'nights' => 0],
        'The Annex' => ['revenue' => 0.0, 'bookings' => 0, 'nights' => 0]
    ];
    $by_room_type = [];
    $by_method = [
        'pos'              => ['label' => 'POS Terminal', 'amount' => 0.0, 'count' => 0],
        'transfer'         => ['label' => 'Bank Transfer (Zenith)', 'amount' => 0.0, 'count' => 0],
        'zcash_easywallet' => ['label' => 'Zcash / EasyWallet Reception Desk', 'amount' => 0.0, 'count' => 0],
        'cash'             => ['label' => 'Cash at Desk', 'amount' => 0.0, 'count' => 0],
        'ngo_cccrn'        => ['label' => 'NGO / CCCRN (Corporate)', 'amount' => 0.0, 'count' => 0],
        'agoda'            => ['label' => 'Agoda (OTA Booking)', 'amount' => 0.0, 'count' => 0],
        'complementary'    => ['label' => 'Complementary Room', 'amount' => 0.0, 'count' => 0],
        'paid_to_boss'     => ['label' => 'Paid to Boss', 'amount' => 0.0, 'count' => 0]
    ];

    $by_staff = [];
    $csv_rows = [];

    foreach ($bookings as $b) {
        $tot = floatval($b['total_amount']);
        $paid = floatval($b['amount_paid']);
        $bal = floatval($b['balance_due']);
        $nights = intval($b['nights']);
        $wing = $b['branch'] ?: 'Main Hotel';
        $type = $b['room_type'];
        $meth = strtolower($b['payment_method']) ?: 'cash';
        if ($meth === 'zcash' || $meth === 'easywallet') $meth = 'zcash_easywallet';
        if ($meth === 'ngo' || strpos($meth, 'cccrn') !== false) $meth = 'ngo_cccrn';

        $staff_raw = trim($b['receptionist_name'] ?? '');
        if (empty($staff_raw)) {
            $staff_raw = 'Front Desk Staff';
        }
        $staff = ucwords(strtolower($staff_raw));
        $staff_key = strtolower($staff_raw);

        $gross_sales += $tot;
        $collected += $paid;
        $receivables += $bal;
        $occupied_nights += $nights;

        if (!isset($by_wing[$wing])) {
            $by_wing[$wing] = ['revenue' => 0.0, 'bookings' => 0, 'nights' => 0];
        }
        $by_wing[$wing]['revenue'] += $tot;
        $by_wing[$wing]['bookings']++;
        $by_wing[$wing]['nights'] += $nights;

        if (!isset($by_room_type[$type])) {
            $by_room_type[$type] = ['revenue' => 0.0, 'bookings' => 0, 'nights' => 0, 'branch' => $wing];
        }
        $by_room_type[$type]['revenue'] += $tot;
        $by_room_type[$type]['bookings']++;
        $by_room_type[$type]['nights'] += $nights;

        if (isset($by_method[$meth])) {
            $by_method[$meth]['amount'] += $paid;
            $by_method[$meth]['count']++;
        }

        // Aggregate per Staff on Shift (case-insensitive key)
        if (!isset($by_staff[$staff_key])) {
            $by_staff[$staff_key] = [
                'staff_name'      => $staff,
                'shift_role'      => ($active_shift && strcasecmp($active_shift['receptionist_name'], $staff_raw) === 0) ? 'Active Duty Staff' : 'Shift Receptionist',
                'shift_code'      => ($active_shift && strcasecmp($active_shift['receptionist_name'], $staff_raw) === 0) ? $active_shift['shift_code'] : 'SHIFT-ROSTER',
                'bookings_count'  => 0,
                'nights_count'    => 0,
                'gross_billed'    => 0.0,
                'total_collected' => 0.0,
                'balance_due'     => 0.0,
                'cash_amount'     => 0.0,
                'pos_amount'      => 0.0,
                'transfer_amount' => 0.0,
                'other_amount'    => 0.0,
                'first_seen'      => $b['created_at'],
                'last_seen'       => $b['created_at'],
                'rooms'           => []
            ];
        }
        $by_staff[$staff_key]['bookings_count']++;
        $by_staff[$staff_key]['nights_count'] += $nights;
        $by_staff[$staff_key]['gross_billed'] += $tot;
        $by_staff[$staff_key]['total_collected'] += $paid;
        $by_staff[$staff_key]['balance_due'] += $bal;

        if ($meth === 'cash') {
            $by_staff[$staff_key]['cash_amount'] += $paid;
        } elseif ($meth === 'pos') {
            $by_staff[$staff_key]['pos_amount'] += $paid;
        } elseif ($meth === 'transfer' || $meth === 'zcash_easywallet') {
            $by_staff[$staff_key]['transfer_amount'] += $paid;
        } else {
            $by_staff[$staff_key]['other_amount'] += $paid;
        }

        if ($b['created_at'] < $by_staff[$staff_key]['first_seen']) {
            $by_staff[$staff_key]['first_seen'] = $b['created_at'];
        }
        if ($b['created_at'] > $by_staff[$staff_key]['last_seen']) {
            $by_staff[$staff_key]['last_seen'] = $b['created_at'];
        }
        if (!in_array($b['room_number'], $by_staff[$staff_key]['rooms'])) {
            $by_staff[$staff_key]['rooms'][] = $b['room_number'];
        }

        $csv_rows[] = [
            'booking_ref'       => $b['booking_ref'],
            'guest_name'        => $b['guest_name'],
            'guest_phone'       => $b['guest_phone'],
            'room_number'       => $b['room_number'],
            'room_type'         => $b['room_type'],
            'branch'            => $b['branch'],
            'check_in'          => $b['check_in'],
            'check_out'         => $b['check_out'],
            'nights'            => $b['nights'],
            'rate_per_night'    => $b['rate_per_night'],
            'total_amount'      => $b['total_amount'],
            'amount_paid'       => $b['amount_paid'],
            'balance_due'       => $b['balance_due'],
            'payment_status'    => $b['payment_status'],
            'payment_method'    => strtoupper($b['payment_method']),
            'payment_reference' => $b['payment_reference'],
            'booking_status'    => $b['booking_status'],
            'receptionist_name' => $staff,
            'date'              => $b['created_at']
        ];
    }

    // If no bookings in period yet, still include current active shift staff in by_staff
    if (empty($by_staff) && $active_shift) {
        $active_name = $active_shift['receptionist_name'] ?: 'Front Desk Staff';
        $by_staff[$active_name] = [
            'staff_name'      => $active_name,
            'shift_role'      => 'Active Duty Staff',
            'shift_code'      => $active_shift['shift_code'],
            'bookings_count'  => 0,
            'nights_count'    => 0,
            'gross_billed'    => 0.0,
            'total_collected' => 0.0,
            'balance_due'     => 0.0,
            'cash_amount'     => 0.0,
            'pos_amount'      => 0.0,
            'transfer_amount' => 0.0,
            'other_amount'    => 0.0,
            'first_seen'      => $active_shift['start_time'],
            'last_seen'       => current_time('mysql'),
            'rooms'           => []
        ];
    }

    foreach ($by_staff as $k => $st) {
        $by_staff[$k]['first_seen_fmt'] = !empty($st['first_seen']) ? date('d M Y, H:i', strtotime($st['first_seen'])) : '—';
        $by_staff[$k]['last_seen_fmt']  = !empty($st['last_seen']) ? date('d M Y, H:i', strtotime($st['last_seen'])) : '—';
        $by_staff[$k]['rooms_list']     = !empty($st['rooms']) ? implode(', ', $st['rooms']) : '—';
    }

    uasort($by_staff, function($a, $b) {
        return $b['total_collected'] <=> $a['total_collected'];
    });

    $adr = $occupied_nights > 0 ? round($gross_sales / $occupied_nights, 2) : 0.0;
    $avail_room_nights = max(1, $total_rooms * $days_in_period);
    $revpar = round($gross_sales / $avail_room_nights, 2);

    uasort($by_room_type, function($a, $b) {
        return $b['revenue'] <=> $a['revenue'];
    });

    wp_send_json_success([
        'period' => $period,
        'timeline' => [
            'period'       => $period,
            'start_date'   => $effective_start_date,
            'end_date'     => $effective_end_date,
            'label'        => $timeline_label,
            'staff_filter' => $staff_filter ?: 'all'
        ],
        'summary' => [
            'gross_sales'         => $gross_sales,
            'collected_revenue'   => $collected,
            'pending_receivables' => $receivables,
            'total_bookings'      => $bookings_count,
            'occupied_nights'     => $occupied_nights,
            'adr'                 => $adr,
            'revpar'              => $revpar,
            'total_rooms'         => $total_rooms,
            'days_in_period'      => $days_in_period
        ],
        'by_wing'         => $by_wing,
        'by_room_type'    => $by_room_type,
        'by_method'       => $by_method,
        'by_staff'        => array_values($by_staff),
        'shifts_log'      => $shifts_log,
        'active_shift'    => $active_shift,
        'all_staff_names' => $all_staff_names,
        'csv_rows'        => $csv_rows
    ]);
}