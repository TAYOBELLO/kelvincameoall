<?php
/**
 * Kelvin Cameo Staff AI Assistant ("Cameo AI")
 * Animated Die-Cut Sticker Assistant + Hybrid Natural-Language Action Engine
 * + Cross-Department Bar/Kitchen <-> Store Smart Restock Recommendations
 *
 * Works across all 5 Staff Dashboards:
 *   - Reception (/reception/)
 *   - Bar POS (/bar/)
 *   - Kitchen POS (/kitchen/)
 *   - Storekeeper (/storekeeper/)
 *   - Executive Metrics (/metrics/)
 *
 * Official RC: 1513032 / 1613032
 * @package Kelvin_Cameo
 */

if (!defined('ABSPATH')) {
    exit;
}

// =============================================================================
// 1. AUTHENTICATION & SESSION VERIFICATION
// =============================================================================

function kc_staff_ai_verify_auth($department) {
    $department = sanitize_key($department);
    $token      = sanitize_text_field($_POST['token'] ?? '');
    $admin_tok  = sanitize_text_field($_POST['admin_token'] ?? '');
    $pin        = sanitize_text_field($_POST['pin'] ?? '');
    $nonce      = sanitize_text_field($_POST['nonce'] ?? '');

    if (is_user_logged_in() && current_user_can('manage_options')) {
        return array('ok' => true, 'is_admin' => true, 'role' => 'admin');
    }
    if (is_user_logged_in() && current_user_can('edit_posts')) {
        return array('ok' => true, 'is_admin' => false, 'role' => 'staff');
    }

    $is_admin = false;
    $ok       = false;

    switch ($department) {
        case 'reception':
            if (!empty($token) && wp_verify_nonce($token, 'kc_hotel_reception_session')) {
                $ok = true;
            }
            if (!empty($admin_tok) && wp_verify_nonce($admin_tok, 'kc_hotel_admin_session')) {
                $ok       = true;
                $is_admin = true;
            }
            break;

        case 'bar':
            if (!empty($token) && wp_verify_nonce($token, 'kc_bar_admin_session')) {
                $ok       = true;
                $is_admin = true;
            } elseif (!empty($token) && wp_verify_nonce($token, 'kc_bar_staff_session')) {
                $ok = true;
            }
            break;

        case 'kitchen':
            if (!empty($token) && wp_verify_nonce($token, 'kc_kitchen_admin_session')) {
                $ok       = true;
                $is_admin = true;
            } elseif (!empty($token) && wp_verify_nonce($token, 'kc_kitchen_staff_session')) {
                $ok = true;
            }
            break;

        case 'storekeeper':
            $valid_nonce = !empty($nonce) && wp_verify_nonce($nonce, 'kc_store_nonce');
            if ($valid_nonce && function_exists('kc_store_check_pin_role')) {
                $role = kc_store_check_pin_role($pin);
                if ($role) {
                    $ok       = true;
                    $is_admin = ($role === 'admin');
                }
            } elseif ($pin === '1122' || $pin === '1613' || $pin === '5957') {
                $ok       = true;
                $is_admin = ($pin === '1122');
            }
            break;

        case 'metrics':
            if (!empty($token) && wp_verify_nonce($token, 'kc_metrics_manager_session')) {
                $ok       = true;
                $is_admin = true;
            }
            break;
    }

    if (!$is_admin && ($pin === '1122' || $pin === get_option('kc_hotel_admin_pin', '1122'))) {
        $is_admin = true;
    }

    return array(
        'ok'       => $ok,
        'is_admin' => $is_admin,
        'role'     => $is_admin ? 'admin' : 'staff',
    );
}

// =============================================================================
// 2. CROSS-DEPARTMENT STORE RESTOCK MATCHING ENGINE (BAR & KITCHEN <-> STORE)
// =============================================================================

function kc_staff_ai_table_exists($table_name) {
    global $wpdb;
    return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) === $table_name;
}

/**
 * Convert Store bulk unit (Pack / Crate / Carton) into Bar single-bottle/can units.
 */
function kc_staff_ai_bar_units_per_store_unit($unit, $item_name = '') {
    $u = strtolower(trim((string) $unit));
    $n = strtolower(trim((string) $item_name));
    if (preg_match('/\b(pack|packs|dozen|dozens)\b/', $u)) {
        return 12;
    }
    if (preg_match('/\b(crate|crates|case|cases)\b/', $u)) {
        return 12;
    }
    if (preg_match('/\b(carton|cartons|box|boxes|tray|trays)\b/', $u)) {
        if (preg_match('/\b(can|coke|coca|fanta|sprite|malt|energy|fearless|predator|monster|bullet|water|schweppes|fayrouz)\b/', $n)) {
            return 24;
        }
        return 12;
    }
    return 1;
}

/**
 * Normalize an item name into core searchable tokens so e.g.
 * "Bottle Water" matches "Bottled Water (Pack)",
 * "Parboiled Rice (50kg Bag)" matches "Rice (50kg Bag)",
 * "Vegetable Cooking Oil (25L Keg)" matches "Vegetable Oil (25L Keg)".
 */
function kc_staff_ai_item_tokens($name) {
    $s = strtolower(trim((string) $name));
    $s = preg_replace('/\([^)]*\)/', ' ', $s);
    $s = str_replace(array('bottled', 'coca-cola', 'coca cola', 'veggie', 'cylinders', 'litres', 'liters', 'bottles', 'cartons', 'packs', 'bags', 'kegs'), array('bottle', 'coke', 'coke', 'vegetable', 'cyl', 'litre', 'litre', 'bottle', 'carton', 'pack', 'bag', 'keg'), $s);
    $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
    $raw = preg_split('/\s+/', trim($s));
    $stop = array('of', 'the', 'and', 'with', 'in', 'to', 'for', 'a', 'an', 'can', 'pack', 'bag', 'keg', 'cyl', 'pcs', 'piece', 'pieces', 'kg', 'litre', 'big', 'small', 'medium', 'fresh', 'frozen', 'parboiled', 'cooking', 'portion', 'extra', 'whole', 'half', 'special', 'party', 'smoky', 'native', 'village', 'rich', 'fried', 'grilled', 'peppered', 'sliced', 'ripe', 'bale', 'bales', 'carton', 'gallon', 'gallons', 'crate', 'crates', 'box', 'roll', 'rolls', 'tray', 'ream', 'reams');
    $tokens = array();
    foreach ($raw as $tok) {
        if (strlen($tok) < 2) continue;
        if (in_array($tok, $stop, true)) continue;
        // simple plural trim
        if (strlen($tok) > 4 && substr($tok, -1) === 's' && substr($tok, -2) !== 'ss') {
            $tok = substr($tok, 0, -1);
        }
        $tokens[] = $tok;
    }
    return array_values(array_unique($tokens));
}

/**
 * Find the best available Store item matching a Bar or Kitchen item name.
 */
function kc_staff_ai_find_store_match($dept_item_name, $store_items) {
    if (empty($store_items)) return null;
    $dept_tokens = kc_staff_ai_item_tokens($dept_item_name);
    if (empty($dept_tokens)) return null;

    $best       = null;
    $best_score = 0;

    foreach ($store_items as $st) {
        $qty = floatval($st['current_qty'] ?? 0);
        if ($qty <= 0) continue;

        $st_tokens = kc_staff_ai_item_tokens($st['item_name'] ?? '');
        if (empty($st_tokens)) continue;

        $shared = array_intersect($dept_tokens, $st_tokens);
        if (empty($shared)) continue;

        $overlap_st   = count($shared) / count($st_tokens);
        $overlap_dept = count($shared) / count($dept_tokens);
        $score        = ($overlap_st * 0.65) + ($overlap_dept * 0.35);

        // Boost exact single-keyword food/drink matches (e.g. "rice", "water", "heineken", "oil", "gas")
        if (count($shared) >= 1 && ($overlap_st >= 0.5 || $overlap_dept >= 0.5)) {
            if ($score > $best_score) {
                $best_score = $score;
                $best       = $st;
            }
        }
    }

    return ($best_score >= 0.45) ? $best : null;
}

/**
 * Scan Bar and/or Kitchen for finished or low items that are STILL in Store!
 * Returns array of recommendation objects ready for UI buttons & chat replies.
 */
function kc_staff_ai_get_store_recommendations($scope = 'all', $only_finished = false) {
    global $wpdb;
    $t_store = $wpdb->prefix . 'kc_store_items';
    if (!kc_staff_ai_table_exists($t_store)) {
        return array();
    }

    $store_items = $wpdb->get_results("SELECT * FROM $t_store WHERE is_active = 1 AND current_qty > 0", ARRAY_A);
    if (empty($store_items)) {
        return array();
    }

    $recs = array();

    // 1. BAR FINISHED / LOW ITEMS AVAILABLE IN STORE
    if ($scope === 'bar' || $scope === 'all' || $scope === 'storekeeper' || $scope === 'metrics') {
        $t_bar = $wpdb->prefix . 'kc_bar_products';
        if (kc_staff_ai_table_exists($t_bar)) {
            $cond = $only_finished ? 'current_stock <= 0' : 'current_stock <= 5';
            $bar_low = $wpdb->get_results("SELECT id, name, current_stock, category FROM $t_bar WHERE is_active = 1 AND {$cond} ORDER BY current_stock ASC LIMIT 40", ARRAY_A);
            foreach ($bar_low as $b) {
                $st = kc_staff_ai_find_store_match($b['name'], $store_items);
                if ($st) {
                    $is_out = intval($b['current_stock']) <= 0;
                    $recs[] = array(
                        'target_dept'    => 'bar',
                        'target_table'   => 'bar_product',
                        'target_id'      => intval($b['id']),
                        'target_name'    => $b['name'],
                        'target_qty'     => intval($b['current_stock']),
                        'severity'       => $is_out ? 'finished' : 'low',
                        'store_id'       => intval($st['id']),
                        'store_name'     => $st['item_name'],
                        'store_qty'      => floatval($st['current_qty']),
                        'store_unit'     => $st['unit'],
                        'pull_cmd'       => 'Pull 1 ' . $st['item_name'] . ' from store to bar',
                    );
                }
            }
        }
    }

    // 2. KITCHEN RAW STOCK & MENU ITEMS FINISHED / LOW BUT AVAILABLE IN STORE
    if ($scope === 'kitchen' || $scope === 'all' || $scope === 'storekeeper' || $scope === 'metrics') {
        $t_raw = $wpdb->prefix . 'kc_kitchen_raw_stocks';
        if (kc_staff_ai_table_exists($t_raw)) {
            $cond = $only_finished ? 'current_qty <= 0' : 'current_qty <= min_threshold';
            $raw_low = $wpdb->get_results("SELECT id, name, current_qty, min_threshold, unit FROM $t_raw WHERE is_active = 1 AND {$cond} ORDER BY current_qty ASC LIMIT 40", ARRAY_A);
            foreach ($raw_low as $r) {
                $st = kc_staff_ai_find_store_match($r['name'], $store_items);
                if ($st) {
                    $is_out = floatval($r['current_qty']) <= 0;
                    $recs[] = array(
                        'target_dept'    => 'kitchen',
                        'target_table'   => 'kitchen_raw',
                        'target_id'      => intval($r['id']),
                        'target_name'    => $r['name'],
                        'target_qty'     => floatval($r['current_qty']),
                        'severity'       => $is_out ? 'finished' : 'low',
                        'store_id'       => intval($st['id']),
                        'store_name'     => $st['item_name'],
                        'store_qty'      => floatval($st['current_qty']),
                        'store_unit'     => $st['unit'],
                        'pull_cmd'       => 'Pull 1 ' . $st['item_name'] . ' from store to kitchen',
                    );
                }
            }
        }

        $t_kit = $wpdb->prefix . 'kc_kitchen_products';
        if (kc_staff_ai_table_exists($t_kit)) {
            $cond = $only_finished ? 'current_stock <= 0' : 'current_stock <= 3';
            $kit_low = $wpdb->get_results("SELECT id, name, current_stock FROM $t_kit WHERE is_active = 1 AND {$cond} ORDER BY current_stock ASC LIMIT 25", ARRAY_A);
            foreach ($kit_low as $k) {
                $st = kc_staff_ai_find_store_match($k['name'], $store_items);
                if ($st) {
                    // For plated Kitchen menu items, require strong item-level token coverage
                    // so packaged items (e.g. "Bottle water") match while multi-ingredient dishes
                    // (e.g. "Jollof rice and chicken") don't falsely match single raw ingredients.
                    $k_toks = kc_staff_ai_item_tokens($k['name']);
                    $s_toks = kc_staff_ai_item_tokens($st['item_name'] ?? '');
                    if (!empty($k_toks) && (count(array_intersect($k_toks, $s_toks)) / count($k_toks)) < 0.65) {
                        continue;
                    }
                    // Avoid duplicate recommendation for the same Store item if already flagged via raw stock
                    $dup = false;
                    foreach ($recs as $ex) {
                        if ($ex['target_dept'] === 'kitchen' && $ex['store_id'] === intval($st['id'])) {
                            $dup = true;
                            break;
                        }
                    }
                    if ($dup) continue;
                    $is_out = intval($k['current_stock']) <= 0;
                    $recs[] = array(
                        'target_dept'    => 'kitchen',
                        'target_table'   => 'kitchen_product',
                        'target_id'      => intval($k['id']),
                        'target_name'    => $k['name'],
                        'target_qty'     => intval($k['current_stock']),
                        'severity'       => $is_out ? 'finished' : 'low',
                        'store_id'       => intval($st['id']),
                        'store_name'     => $st['item_name'],
                        'store_qty'      => floatval($st['current_qty']),
                        'store_unit'     => $st['unit'],
                        'pull_cmd'       => 'Pull 1 ' . $st['item_name'] . ' from store to kitchen',
                    );
                }
            }
        }
    }

    // Prioritize "finished" (0 left) before "low"
    usort($recs, function ($a, $b) {
        if ($a['severity'] === $b['severity']) return 0;
        return ($a['severity'] === 'finished') ? -1 : 1;
    });

    return $recs;
}

// =============================================================================
// 3. PROACTIVE SMART SCAN AJAX (RUNS ON LOGIN / AFTER STOCK CHANGES)
// =============================================================================

add_action('wp_ajax_kc_staff_ai_proactive_scan', 'kc_staff_ai_ajax_proactive_scan');
add_action('wp_ajax_nopriv_kc_staff_ai_proactive_scan', 'kc_staff_ai_ajax_proactive_scan');
function kc_staff_ai_ajax_proactive_scan() {
    $department = sanitize_key($_POST['department'] ?? 'reception');
    $auth       = kc_staff_ai_verify_auth($department);
    if (!$auth['ok']) {
        wp_send_json_error(array('message' => 'Locked'), 403);
    }

    $recs   = kc_staff_ai_get_store_recommendations($department, false);
    $alerts = array();
    $bubble = '';

    if (!empty($recs)) {
        $top = $recs[0];
        $tag = ($top['severity'] === 'finished') ? 'FINISHED' : 'running low';
        if ($department === 'storekeeper') {
            $bubble = "⚡ " . strtoupper($top['target_dept']) . " needs {$top['target_name']} — you have {$top['store_qty']} {$top['store_unit']}!";
        } else {
            $bubble = "⚡ {$top['target_name']} {$tag} — Store has {$top['store_qty']} {$top['store_unit']}!";
        }
        $alerts = array_slice($recs, 0, 5);
    }

    wp_send_json_success(array(
        'count'  => count($recs),
        'bubble' => $bubble,
        'recs'   => $alerts,
    ));
}

// =============================================================================
// 3B. SMART UNDO LOG, ROOM FOLIO SYNC & WHATSAPP RECEIPT HELPERS
// =============================================================================

/**
 * Save a short-lived undo snapshot (10-minute TTL) so staff can 1-tap reverse accidental AI mutations.
 */
function kc_staff_ai_record_undo($department, $type, $payload) {
    if (!function_exists('set_transient')) {
        return '';
    }
    $raw   = function_exists('wp_generate_password') ? wp_generate_password(12, false, false) : substr(md5(uniqid('', true)), 0, 12);
    $token = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $raw));
    set_transient('kc_ai_undo_' . $token, array(
        'department' => sanitize_key($department),
        'type'       => sanitize_key($type),
        'payload'    => $payload,
        'created_at' => time(),
    ), 10 * MINUTE_IN_SECONDS);
    return $token;
}

/**
 * Build a 1-tap WhatsApp receipt URL (auto-formats Nigerian 080/081/070/090 numbers to 234...).
 */
function kc_staff_ai_whatsapp_receipt_url($phone, $message) {
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 11 && $digits[0] === '0') {
        $digits = '234' . substr($digits, 1);
    } elseif (strlen($digits) === 10 && in_array($digits[0], array('7', '8', '9'), true)) {
        $digits = '234' . $digits;
    }
    if (strlen($digits) < 10) {
        return '';
    }
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}

/**
 * Sync Bar/Kitchen room-charge orders straight to the guest's active hotel folio.
 * Returns array with synced booking info + previous values (for Undo) or null if no active room booking.
 */
function kc_staff_ai_sync_room_folio($room_number, $amount, $dept_label, $receipt_no, $items_summary) {
    global $wpdb;
    $room_number = strtoupper(trim((string) $room_number));
    $amount      = floatval($amount);
    if ($room_number === '' || $amount <= 0) {
        return null;
    }
    $t_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    if (!kc_staff_ai_table_exists($t_bookings)) {
        return null;
    }
    $booking = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $t_bookings WHERE UPPER(room_number) = %s AND booking_status = 'checked_in' ORDER BY id DESC LIMIT 1",
        $room_number
    ), ARRAY_A);
    if (!$booking) {
        return null;
    }

    $prev = array(
        'booking_id'     => intval($booking['id']),
        'total_amount'   => floatval($booking['total_amount']),
        'balance_due'    => floatval($booking['balance_due']),
        'payment_status' => $booking['payment_status'],
        'notes'          => (string) ($booking['notes'] ?? ''),
    );

    $new_total  = $prev['total_amount'] + $amount;
    $paid       = floatval($booking['amount_paid']);
    $new_bal    = max(0.0, $new_total - $paid);
    $pay_status = ($new_bal <= 0) ? 'paid' : ($paid > 0 ? 'partial' : 'pending');
    $line       = "[{$dept_label} {$receipt_no}] {$items_summary} (₦" . number_format($amount) . ")";
    $new_notes  = trim($prev['notes'] !== '' ? ($prev['notes'] . "\n" . $line) : $line);

    $wpdb->update($t_bookings, array(
        'total_amount'   => $new_total,
        'balance_due'    => $new_bal,
        'payment_status' => $pay_status,
        'notes'          => $new_notes,
        'updated_at'     => current_time('mysql'),
    ), array('id' => $booking['id']));

    return array(
        'booking_id'  => intval($booking['id']),
        'room_number' => $booking['room_number'],
        'guest_name'  => $booking['guest_name'],
        'new_balance' => $new_bal,
        'prev'        => $prev,
    );
}

/**
 * Execute an undo payload (callable directly for unit tests or via AJAX).
 */
function kc_staff_ai_apply_undo_record($rec) {
    global $wpdb;
    $type = sanitize_key($rec['type'] ?? '');
    $p    = is_array($rec['payload'] ?? null) ? $rec['payload'] : array();

    switch ($type) {
        case 'reception_checkin':
            $t_b = $wpdb->prefix . 'kc_hotel_bookings';
            $t_r = $wpdb->prefix . 'kc_hotel_rooms';
            if (!empty($p['booking_id'])) {
                $wpdb->delete($t_b, array('id' => intval($p['booking_id'])));
            }
            if (!empty($p['room_number'])) {
                $wpdb->update($t_r, array('status' => $p['prev_room_status'] ?? 'available'), array('room_number' => $p['room_number']));
            }
            return "↩️ Undid check-in for **Room {$p['room_number']}** ({$p['guest_name']}).";

        case 'reception_record_past_booking':
            $t_b = $wpdb->prefix . 'kc_hotel_bookings';
            if (!empty($p['booking_id'])) {
                $wpdb->delete($t_b, array('id' => intval($p['booking_id'])));
            }
            return "↩️ Removed past DSS booking for **{$p['guest_name']}** ({$p['check_in']} → {$p['check_out']}).";

        case 'reception_checkout':
            $t_b = $wpdb->prefix . 'kc_hotel_bookings';
            $t_r = $wpdb->prefix . 'kc_hotel_rooms';
            if (!empty($p['booking_id'])) {
                $wpdb->update($t_b, array('booking_status' => $p['prev_booking_status'] ?? 'checked_in'), array('id' => intval($p['booking_id'])));
            }
            if (!empty($p['room_number'])) {
                $wpdb->update($t_r, array('status' => $p['prev_room_status'] ?? 'occupied'), array('room_number' => $p['room_number']));
            }
            return "↩️ Restored **{$p['guest_name']}** in **Room {$p['room_number']}**.";

        case 'reception_record_payment':
        case 'reception_verify_transfer':
            $t_b = $wpdb->prefix . 'kc_hotel_bookings';
            $upd = array(
                'amount_paid'    => floatval($p['amount_paid'] ?? 0),
                'balance_due'    => floatval($p['balance_due'] ?? 0),
                'payment_status' => $p['payment_status'] ?? 'pending',
                'payment_method' => $p['payment_method'] ?? 'cash',
            );
            if ($type === 'reception_verify_transfer') {
                $upd['transfer_verified'] = intval($p['transfer_verified'] ?? 0);
            }
            $wpdb->update($t_b, $upd, array('id' => intval($p['booking_id'])));
            return "↩️ Reversed payment update on **Room {$p['room_number']}** (Bal back to ₦" . number_format($upd['balance_due']) . ").";

        case 'reception_extend_stay':
            $t_b = $wpdb->prefix . 'kc_hotel_bookings';
            $wpdb->update($t_b, array(
                'nights'         => intval($p['nights'] ?? 1),
                'check_out'      => $p['check_out'] ?? current_time('Y-m-d'),
                'total_amount'   => floatval($p['total_amount'] ?? 0),
                'balance_due'    => floatval($p['balance_due'] ?? 0),
                'payment_status' => $p['payment_status'] ?? 'pending',
            ), array('id' => intval($p['booking_id'])));
            return "↩️ Reverted stay extension on **Room {$p['room_number']}**.";

        case 'reception_swap_room':
            $t_b = $wpdb->prefix . 'kc_hotel_bookings';
            $t_r = $wpdb->prefix . 'kc_hotel_rooms';
            $wpdb->update($t_b, array(
                'room_number' => $p['from_room'],
                'room_type'   => $p['prev_room_type'] ?? '',
                'branch'      => $p['prev_branch'] ?? 'Main Hotel',
            ), array('id' => intval($p['booking_id'])));
            $wpdb->update($t_r, array('status' => $p['from_prev_status'] ?? 'occupied'), array('room_number' => $p['from_room']));
            $wpdb->update($t_r, array('status' => $p['to_prev_status'] ?? 'available'), array('room_number' => $p['to_room']));
            return "↩️ Moved guest back to **Room {$p['from_room']}**.";

        case 'reception_room_status':
            $t_r = $wpdb->prefix . 'kc_hotel_rooms';
            $wpdb->update($t_r, array('status' => $p['prev_status'] ?? 'available'), array('room_number' => $p['room_number']));
            return "↩️ **Room {$p['room_number']}** back to **" . ucfirst($p['prev_status'] ?? 'available') . "**.";

        case 'bar_create_order':
        case 'kitchen_create_order':
            $is_bar  = ($type === 'bar_create_order');
            $t_ord   = $wpdb->prefix . ($is_bar ? 'kc_bar_orders' : 'kc_kitchen_orders');
            $t_prod  = $wpdb->prefix . ($is_bar ? 'kc_bar_products' : 'kc_kitchen_products');
            if (!empty($p['order_id'])) {
                $wpdb->update($t_ord, array('status' => 'cancelled'), array('id' => intval($p['order_id'])));
            }
            foreach (($p['items'] ?? array()) as $it) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $t_prod SET current_stock = current_stock + %d, total_sold = GREATEST(0, total_sold - %d) WHERE id = %d",
                    intval($it['qty']), intval($it['qty']), intval($it['id'])
                ));
            }
            if (!empty($p['folio_prev']['booking_id'])) {
                $fp = $p['folio_prev'];
                $wpdb->update($wpdb->prefix . 'kc_hotel_bookings', array(
                    'total_amount'   => floatval($fp['total_amount']),
                    'balance_due'    => floatval($fp['balance_due']),
                    'payment_status' => $fp['payment_status'],
                    'notes'          => $fp['notes'],
                ), array('id' => intval($fp['booking_id'])));
            }
            return "↩️ Cancelled **{$p['receipt_no']}** & restored stock" . (!empty($p['folio_prev']) ? ' + room folio!' : '!');

        case 'bar_update_stock':
            $t_prod = $wpdb->prefix . 'kc_bar_products';
            $qty    = max(1, intval($p['qty'] ?? 1));
            if (($p['mode'] ?? 'add') === 'breakage') {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $t_prod SET current_stock = current_stock + %d, breakage = GREATEST(0, breakage - %d) WHERE id = %d",
                    $qty, $qty, intval($p['product_id'])
                ));
            } else {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $t_prod SET current_stock = GREATEST(0, current_stock - %d), new_stock = GREATEST(0, new_stock - %d) WHERE id = %d",
                    $qty, $qty, intval($p['product_id'])
                ));
            }
            return "↩️ Reversed stock change on **{$p['name']}**.";

        case 'kitchen_adjust_raw_stock':
            $t_raw = $wpdb->prefix . 'kc_kitchen_raw_stocks';
            $wpdb->update($t_raw, array('current_qty' => floatval($p['prev_qty'] ?? 0)), array('id' => intval($p['item_id'])));
            return "↩️ Restored **{$p['name']}** back to **{$p['prev_qty']} {$p['unit']}**.";

        case 'store_pull_to_dept':
            $t_store = $wpdb->prefix . 'kc_store_items';
            $t_movs  = $wpdb->prefix . 'kc_store_movements';
            $wpdb->update($t_store, array(
                'current_qty' => floatval($p['prev_store_qty']),
                'total_out'   => floatval($p['prev_store_out']),
            ), array('id' => intval($p['store_id'])));
            if (!empty($p['movement_id'])) {
                $wpdb->delete($t_movs, array('id' => intval($p['movement_id'])));
            }
            if (!empty($p['bar_id']) && !empty($p['bar_added'])) {
                $t_bar = $wpdb->prefix . 'kc_bar_products';
                $wpdb->query($wpdb->prepare(
                    "UPDATE $t_bar SET current_stock = GREATEST(0, current_stock - %d), new_stock = GREATEST(0, new_stock - %d) WHERE id = %d",
                    intval($p['bar_added']), intval($p['bar_added']), intval($p['bar_id'])
                ));
            }
            if (!empty($p['raw_id']) && isset($p['raw_prev_qty'])) {
                $wpdb->update($wpdb->prefix . 'kc_kitchen_raw_stocks', array('current_qty' => floatval($p['raw_prev_qty'])), array('id' => intval($p['raw_id'])));
            }
            return "↩️ Reversed Store transfer of **{$p['store_name']}**!";

        case 'store_record_movement':
            $t_store = $wpdb->prefix . 'kc_store_items';
            $t_movs  = $wpdb->prefix . 'kc_store_movements';
            $wpdb->update($t_store, array(
                'current_qty' => floatval($p['prev_qty']),
                'total_in'    => floatval($p['prev_in']),
                'total_out'   => floatval($p['prev_out']),
            ), array('id' => intval($p['item_id'])));
            if (!empty($p['movement_id'])) {
                $wpdb->delete($t_movs, array('id' => intval($p['movement_id'])));
            }
            return "↩️ Reversed Store movement for **{$p['item_name']}**.";
    }
    return '';
}

add_action('wp_ajax_kc_staff_ai_undo', 'kc_staff_ai_ajax_undo');
add_action('wp_ajax_nopriv_kc_staff_ai_undo', 'kc_staff_ai_ajax_undo');
function kc_staff_ai_ajax_undo() {
    $department = sanitize_key($_POST['department'] ?? 'reception');
    $token      = sanitize_key($_POST['undo_token'] ?? '');
    $auth       = kc_staff_ai_verify_auth($department);
    if (!$auth['ok']) {
        wp_send_json_error(array('message' => 'Unlock with your PIN first! 🔐'), 403);
    }
    if ($token === '') {
        wp_send_json_error(array('message' => 'Missing undo token.'));
    }
    $rec = get_transient('kc_ai_undo_' . $token);
    if (!is_array($rec)) {
        wp_send_json_error(array('message' => '⏱️ Undo expired (10-min limit) or already reversed.'));
    }
    delete_transient('kc_ai_undo_' . $token);
    $msg = kc_staff_ai_apply_undo_record($rec);
    if ($msg === '') {
        wp_send_json_error(array('message' => 'Nothing to undo.'));
    }
    wp_send_json_success(array(
        'reply'   => $msg,
        'refresh' => true,
        'mood'    => 'success',
        'badge'   => 'Undone ↩️',
    ));
}

// =============================================================================
// 4. ADMIN GEMINI API KEY CONFIGURATION (OPTIONAL LLM UPGRADE)
// =============================================================================

add_action('wp_ajax_kc_staff_ai_save_key', 'kc_staff_ai_ajax_save_key');
add_action('wp_ajax_nopriv_kc_staff_ai_save_key', 'kc_staff_ai_ajax_save_key');
function kc_staff_ai_ajax_save_key() {
    $department = sanitize_key($_POST['department'] ?? 'reception');
    $auth       = kc_staff_ai_verify_auth($department);
    $admin_pin  = sanitize_text_field($_POST['admin_pin'] ?? '');
    $is_admin   = $auth['is_admin'] || $admin_pin === '1122' || $admin_pin === get_option('kc_hotel_admin_pin', '1122');

    if (!$is_admin) {
        wp_send_json_error(array('message' => 'Admin PIN (1122) needed for AI settings.'), 403);
    }

    $api_key = trim(sanitize_text_field(wp_unslash($_POST['gemini_key'] ?? '')));
    update_option('kc_staff_ai_gemini_key', $api_key, false);

    wp_send_json_success(array(
        'message'    => $api_key ? 'Gemini brain ON! ⚡ Ready to roll.' : 'Switched back to built-in instant engine. ⚡',
        'has_gemini' => !empty($api_key),
    ));
}

// =============================================================================
// 5. MAIN AJAX ENDPOINT: kc_staff_ai_command
// =============================================================================

/**
 * Split compound multi-command instructions like:
 *   "Check out room 401 and then mark room 401 cleaning"
 *   "Check out room 401; mark room 401 cleaning"
 *   "Sell 2 Heineken pos and restock 12 Star"
 * Safely preserves single commands with multiple items like "Sell 2 Heineken and 1 Coke pos".
 */
function kc_staff_ai_split_compound_commands($message) {
    $msg = trim((string) $message);
    if ($msg === '') return array();

    // First split on explicit delimiters: ";", " and then ", " then "
    $raw_parts = preg_split('/\s*(?:;+|\band\s+then\b|\bthen\b)\s*/i', $msg);
    $verb_re   = '/^(?:check[\s-]?in|check[\s-]?out|checkout|mark|set|change|update|extend|move|swap|switch|record|collect|verify|confirm|approve|sell|sold|order|restock|log|add|use|deduct|pull|transfer|issue|stock|give|send|show|find|lookup|boss|my\s+shift)\b/i';

    $parts = array();
    foreach ($raw_parts as $chunk) {
        $chunk = trim($chunk);
        if ($chunk === '') continue;
        // Also split on " and <command-verb>" (never splits "2 Heineken and 1 Coke")
        $sub = preg_split('/\s+and\s+(?=(?:check[\s-]?in|check[\s-]?out|checkout|mark|set|change|update|extend|move|swap|switch|record|collect|verify|confirm|approve|sell|sold|order|restock|log|add|use|deduct|pull|transfer|issue|stock|give|send|show|find|lookup)\b)/i', $chunk);
        foreach ($sub as $s) {
            $s = trim($s);
            if ($s !== '') $parts[] = $s;
        }
    }

    if (count($parts) > 8) {
        $parts = array_slice($parts, 0, 8);
    }
    return !empty($parts) ? $parts : array($msg);
}

add_action('wp_ajax_kc_staff_ai_command', 'kc_staff_ai_ajax_command');
add_action('wp_ajax_nopriv_kc_staff_ai_command', 'kc_staff_ai_ajax_command');
function kc_staff_ai_ajax_command() {
    $department = sanitize_key($_POST['department'] ?? 'reception');
    $message    = trim(sanitize_textarea_field(wp_unslash($_POST['message'] ?? '')));
    $staff_name = sanitize_text_field(wp_unslash($_POST['staff_name'] ?? 'Staff'));

    $auth = kc_staff_ai_verify_auth($department);
    if (!$auth['ok']) {
        wp_send_json_error(array('message' => 'Unlock with your PIN first! 🔐'), 403);
    }

    if ($message === '') {
        wp_send_json_error(array('message' => 'Tell me what to do — I’m listening! 👂'));
    }

    $gemini_key = trim((string) get_option('kc_staff_ai_gemini_key', ''));
    $commands   = kc_staff_ai_split_compound_commands($message);
    $engine     = 'local';

    if (count($commands) === 1) {
        $plan = null;
        if (!empty($gemini_key)) {
            $plan = kc_staff_ai_plan_with_gemini($gemini_key, $department, $commands[0], $auth['is_admin']);
            if (is_array($plan) && !empty($plan['action'])) {
                $engine = 'gemini';
            }
        }
        if (!$plan) {
            $plan = kc_staff_ai_parse_local($department, $commands[0], $auth['is_admin']);
        }
        $result           = kc_staff_ai_execute_plan($plan, $department, $staff_name, $auth['is_admin']);
        $result['engine'] = $engine;
        wp_send_json_success($result);
        return;
    }

    // Chained multi-command execution
    $replies     = array();
    $actions     = array();
    $links       = array();
    $undo_tokens = array();
    $refreshed   = false;
    $any_success = false;
    $step_no     = 1;

    foreach ($commands as $cmd) {
        $plan = null;
        if (!empty($gemini_key)) {
            $plan = kc_staff_ai_plan_with_gemini($gemini_key, $department, $cmd, $auth['is_admin']);
            if (is_array($plan) && !empty($plan['action'])) {
                $engine = 'gemini';
            }
        }
        if (!$plan) {
            $plan = kc_staff_ai_parse_local($department, $cmd, $auth['is_admin']);
        }
        $res = kc_staff_ai_execute_plan($plan, $department, $staff_name, $auth['is_admin']);
        $replies[] = "**{$step_no}.** " . ($res['reply'] ?? 'Done.');
        if (!empty($res['refresh'])) $refreshed = true;
        if (($res['mood'] ?? '') === 'success') $any_success = true;
        if (!empty($res['actions']) && is_array($res['actions'])) {
            $actions = array_merge($actions, $res['actions']);
        }
        if (!empty($res['links']) && is_array($res['links'])) {
            $links = array_merge($links, $res['links']);
        }
        if (!empty($res['undo_token'])) {
            $undo_tokens[] = $res['undo_token'];
        }
        $step_no++;
    }

    wp_send_json_success(array(
        'reply'      => implode("\n", $replies),
        'actions'    => array_slice($actions, 0, 5),
        'links'      => array_slice($links, 0, 3),
        'undo_token' => !empty($undo_tokens) ? end($undo_tokens) : '',
        'refresh'    => $refreshed,
        'mood'       => $any_success ? 'success' : 'idle',
        'badge'      => count($commands) . ' Steps Done ⚡',
        'engine'     => $engine,
    ));
}

// =============================================================================
// 6. OPTIONAL GEMINI 2.5 FLASH STRUCTURED ACTION PLANNER
// =============================================================================

function kc_staff_ai_build_context_snapshot($department) {
    global $wpdb;
    $ctx = array('department' => $department, 'today' => current_time('Y-m-d'));

    if ($department === 'reception' || $department === 'metrics') {
        $t_rooms = $wpdb->prefix . 'kc_hotel_rooms';
        if (kc_staff_ai_table_exists($t_rooms)) {
            $ctx['rooms'] = $wpdb->get_results("SELECT room_number, room_type, rate, status FROM $t_rooms ORDER BY room_number ASC LIMIT 60", ARRAY_A) ?: array();
        }
    }
    if ($department === 'bar' || $department === 'metrics' || $department === 'storekeeper') {
        $t_bar = $wpdb->prefix . 'kc_bar_products';
        if (kc_staff_ai_table_exists($t_bar)) {
            $ctx['bar_drinks'] = $wpdb->get_results("SELECT id, name, price, current_stock FROM $t_bar WHERE is_active = 1 ORDER BY name ASC LIMIT 80", ARRAY_A) ?: array();
        }
    }
    if ($department === 'kitchen' || $department === 'metrics' || $department === 'storekeeper') {
        $t_kit = $wpdb->prefix . 'kc_kitchen_products';
        if (kc_staff_ai_table_exists($t_kit)) {
            $ctx['kitchen_dishes'] = $wpdb->get_results("SELECT id, name, price, current_stock FROM $t_kit WHERE is_active = 1 ORDER BY name ASC LIMIT 80", ARRAY_A) ?: array();
        }
        $t_raw = $wpdb->prefix . 'kc_kitchen_raw_stocks';
        if (kc_staff_ai_table_exists($t_raw)) {
            $ctx['kitchen_raw_stocks'] = $wpdb->get_results("SELECT id, name, unit, current_qty FROM $t_raw WHERE is_active = 1 ORDER BY name ASC LIMIT 60", ARRAY_A) ?: array();
        }
    }
    // Always include Store items so Gemini can recommend pulling from Store!
    $t_store = $wpdb->prefix . 'kc_store_items';
    if (kc_staff_ai_table_exists($t_store)) {
        $ctx['store_items'] = $wpdb->get_results("SELECT id, item_name, unit, current_qty, reorder_level FROM $t_store WHERE is_active = 1 ORDER BY item_name ASC LIMIT 80", ARRAY_A) ?: array();
    }

    $ctx['store_restock_recommendations'] = kc_staff_ai_get_store_recommendations($department, false);

    return $ctx;
}

function kc_staff_ai_plan_with_gemini($api_key, $department, $message, $is_admin) {
    $ctx = kc_staff_ai_build_context_snapshot($department);

    $system_prompt = "You are Cameo AI — the lively, witty, ultra-sharp staff assistant for Kelvin Cameo Resort Hotel (Suleja, Nigeria). "
        . "STYLE RULE: NEVER boring, NEVER wordy! Max 1–3 punchy lines. Warm Nigerian-smart energy. "
        . "STORE RULE: Whenever something finishes or runs low in Bar or Kitchen but Store still has it, ALWAYS recommend pulling it from Store! "
        . "Return ONLY valid JSON: {\"action\": string, \"params\": object, \"reply\": string}. "
        . "Actions:\n"
        . "- reception_checkin: {guest_name, guest_phone, guest_email, guest_address, room_number, room_type, nights, amount_paid, payment_method, booking_status (checked_in|reserved), notes}\n"
        . "- reception_record_past_booking: {guest_name, guest_phone, guest_address, room_number, check_in (YYYY-MM-DD), check_out (YYYY-MM-DD), nights, amount_paid, payment_method, notes}\n"
        . "- reception_checkout: {room_number, guest_name}\n"
        . "- reception_extend_stay: {room_number, guest_name, extra_nights}\n"
        . "- reception_swap_room: {from_room, to_room}\n"
        . "- reception_record_payment: {room_number, booking_ref, guest_name, amount, payment_method}\n"
        . "- reception_verify_transfer: {room_number, booking_ref, guest_name}\n"
        . "- reception_guest_lookup: {query}\n"
        . "- reception_room_status: {room_number, status (available|cleaning|maintenance|occupied|reserved)}\n"
        . "- reception_update_price: {room_number, room_type, rate, apply_to_all}\n"
        . "- reception_query: {query_type (available_rooms|occupied_rooms|unpaid_balances|pending_transfers|room_info|today_summary), room_number, guest_name}\n"
        . "- shift_summary: {department (reception|bar|kitchen)}\n"
        . "- bar_create_order: {items: [{name, qty}], payment_method (pos|cash|transfer|room), room_number, customer_name}\n"
        . "- bar_update_stock: {item_name, qty, mode (add|breakage)}\n"
        . "- bar_query: {query_type (today_sales|low_stock|stock_check|top_sellers), item_name}\n"
        . "- kitchen_create_order: {items: [{name, qty}], payment_method (pos|cash|transfer|room), room_number, customer_name}\n"
        . "- kitchen_adjust_raw_stock: {item_name, delta}\n"
        . "- kitchen_query: {query_type (today_sales|low_raw_stock|menu_prices|top_sellers), item_name}\n"
        . "- store_pull_to_dept: {item_name, qty, target_dept (bar|kitchen)}\n"
        . "- store_pull_all_ready: {scope (bar|kitchen|all)}\n"
        . "- store_recommendations: {scope (bar|kitchen|all)}\n"
        . "- store_record_movement: {item_name, movement_type (in|out), qty, department, person_name, notes}\n"
        . "- store_add_item: {item_name, category, unit, qty, reorder_level}\n"
        . "- store_query: {query_type (low_stock|summary|item_check), item_name}\n"
        . "- metrics_summary: {period (today|month|all)}\n"
        . "- metrics_boss_briefing: {}\n"
        . "- help: {}\n"
        . "Department: {$department}. Admin: " . ($is_admin ? 'yes' : 'no') . ".";

    $body = array(
        'system_instruction' => array('parts' => array(array('text' => $system_prompt))),
        'contents'           => array(
            array('role' => 'user', 'parts' => array(array('text' => "Context:\n" . wp_json_encode($ctx) . "\n\nCommand: " . $message))),
        ),
        'generationConfig'   => array('temperature' => 0.2, 'responseMimeType' => 'application/json'),
    );

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . rawurlencode($api_key);
    $res = wp_remote_post($url, array(
        'timeout' => 14,
        'headers' => array('Content-Type' => 'application/json'),
        'body'    => wp_json_encode($body),
    ));

    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) < 200 || wp_remote_retrieve_response_code($res) >= 300) {
        return null;
    }

    $data    = json_decode(wp_remote_retrieve_body($res), true);
    $text    = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
    $decoded = $text ? json_decode($text, true) : null;
    if (!is_array($decoded) || empty($decoded['action'])) {
        return null;
    }

    return array(
        'action' => sanitize_key($decoded['action']),
        'params' => is_array($decoded['params'] ?? null) ? $decoded['params'] : array(),
        'reply'  => sanitize_text_field($decoded['reply'] ?? ''),
    );
}

// =============================================================================
// 7. BUILT-IN ZERO-CONFIG NATURAL LANGUAGE COMMAND PARSER
// =============================================================================

function kc_staff_ai_extract_amount($text) {
    // Strip dates, years, and phone numbers so e.g. "22/12/2026" or "0803..." is never mistaken for a Naira amount
    $clean = preg_replace('/\b\d{4}-\d{1,2}-\d{1,2}\b/', ' ', (string) $text);
    $clean = preg_replace('/\b\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}\b/', ' ', $clean);
    $clean = preg_replace('/(?:\+?234[0-9\s-]{9,12}|0[789][01][0-9\s-]{8,10})/', ' ', $clean);
    $clean = preg_replace('/\b20[2-3]\d\b/', ' ', $clean);

    if (preg_match('/(?:₦|ngn|naira|paid|pay|payment|price|rate|to|amount|for)\s*₦?\s*([0-9][0-9,]*(?:\.[0-9]+)?)\s*(k)?\b/i', $clean, $m)) {
        $val = floatval(str_replace(',', '', $m[1]));
        if (!empty($m[2])) $val *= 1000;
        return $val;
    }
    if (preg_match('/\b([0-9]{1,3}(?:\.[0-9]+)?)k\b/i', $clean, $m)) {
        return floatval($m[1]) * 1000;
    }
    if (preg_match('/\b([0-9]{1,3}(?:,[0-9]{3})+|[0-9]{4,7})\b/', $clean, $m)) {
        return floatval(str_replace(',', '', $m[1]));
    }
    return 0.0;
}

function kc_staff_ai_extract_payment_method($text, $default = 'cash') {
    $t = strtolower($text);
    if (preg_match('/\b(zcash|easywallet|easy wallet)\b/', $t)) return 'zcash_easywallet';
    if (preg_match('/\b(transfer|bank|zenith|trf|wire)\b/', $t)) return 'transfer';
    if (preg_match('/\b(pos|card|atm)\b/', $t)) return 'pos';
    if (preg_match('/\b(cash)\b/', $t)) return 'cash';
    if (preg_match('/\b(ngo|cccrn|corporate)\b/', $t)) return 'ngo_cccrn';
    if (preg_match('/\b(agoda|booking\.com|ota)\b/', $t)) return 'agoda';
    if (preg_match('/\b(comp|complementary|complimentary|free)\b/', $t)) return 'complementary';
    if (preg_match('/\b(boss|paid to boss|md|chairman)\b/', $t)) return 'paid_to_boss';
    if (preg_match('/\b(room charge|charge to room|to room)\b/', $t)) return 'room';
    return $default;
}

function kc_staff_ai_extract_room_number($text) {
    if (preg_match('/\b(?:room|rm)\s*#?\s*([a-z]{0,4}-?[0-9]{1,4}[a-z]?)\b/i', $text, $m)) {
        return strtoupper($m[1]);
    }
    if (preg_match('/\b([AM]-[0-9]{2,3}|UK-[0-9]{2,3}|LN-[0-9]{2,3}|GN-[0-9]{2,3}|APT-?[0-9]{1,2})\b/i', $text, $m)) {
        return strtoupper($m[1]);
    }
    return '';
}

function kc_staff_ai_extract_phone($text) {
    if (preg_match('/(\+?234[0-9\s-]{9,12}|0[789][01][0-9\s-]{8,10})/', $text, $m)) {
        return preg_replace('/\s+/', '', trim($m[1]));
    }
    return '';
}

function kc_staff_ai_extract_email($text) {
    if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $m)) {
        return sanitize_email($m[0]);
    }
    return '';
}

function kc_staff_ai_extract_nights($text) {
    if (preg_match('/\b([0-9]{1,2})\s*(?:night|nights|day|days)\b/i', $text, $m)) {
        return max(1, intval($m[1]));
    }
    return 1;
}

function kc_staff_ai_extract_address($text) {
    if (preg_match('/\b(?:address|addr|location|staying\s+from|home\s+address)\s*:?\s+([A-Za-z0-9][A-Za-z0-9\.,\'\-\s\/#]{2,70}?)(?=\s+(?:phone|tel|0[789]\d|room|rm|paid|pay|cash|pos|transfer|for\s+dss|for\s+sbi|for\s+police|on\s+\d|from\s+\d|\d+\s*night|\d{4}-\d{2}-\d{2})|$)/i', $text, $m)) {
        return trim($m[1], " ,.;");
    }
    return '';
}

/**
 * Parse a single date token (ISO, DD/MM/YYYY, "Dec 24", "24 Dec 2026", "yesterday", "3 days ago")
 * into YYYY-MM-DD. Returns '' if not recognized.
 */
function kc_staff_ai_parse_single_date($token, $today_str = null, $prefer_past = true) {
    $today_str = $today_str ?: current_time('Y-m-d');
    $today_ts  = strtotime($today_str);
    $s         = strtolower(trim((string) $token));
    if ($s === '') return '';

    if ($s === 'today') return $today_str;
    if ($s === 'yesterday') return date('Y-m-d', strtotime('-1 day', $today_ts));
    if (preg_match('/^(\d{1,2})\s+days?\s+ago$/i', $s, $m)) {
        return date('Y-m-d', strtotime('-' . intval($m[1]) . ' day', $today_ts));
    }
    if ($s === 'last week') return date('Y-m-d', strtotime('-7 day', $today_ts));

    // ISO YYYY-MM-DD
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $s, $m)) {
        $y = intval($m[1]); $mo = intval($m[2]); $d = intval($m[3]);
        if (checkdate($mo, $d, $y)) return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }

    // DD/MM/YYYY or DD-MM-YYYY or DD/MM/YY (Nigerian standard)
    if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})$/', $s, $m)) {
        $d = intval($m[1]); $mo = intval($m[2]); $y = intval($m[3]);
        if ($y < 100) $y += 2000;
        if (checkdate($mo, $d, $y)) return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }

    // Month-name formats: "Dec 24", "Dec 24 2026", "24 Dec", "24th December 2026"
    $months = array(
        'jan' => 1, 'january' => 1, 'feb' => 2, 'february' => 2, 'mar' => 3, 'march' => 3,
        'apr' => 4, 'april' => 4, 'may' => 5, 'jun' => 6, 'june' => 6,
        'jul' => 7, 'july' => 7, 'aug' => 8, 'august' => 8, 'sep' => 9, 'sept' => 9, 'september' => 9,
        'oct' => 10, 'october' => 10, 'nov' => 11, 'november' => 11, 'dec' => 12, 'december' => 12,
    );
    $mo_re = implode('|', array_keys($months));
    $cur_y = intval(date('Y', $today_ts));

    if (preg_match('/^(' . $mo_re . ')\.?\s+(\d{1,2})(?:st|nd|rd|th)?(?:[,\s]+(\d{4}))?$/i', $s, $m)) {
        $mo = $months[strtolower($m[1])];
        $d  = intval($m[2]);
        $y  = !empty($m[3]) ? intval($m[3]) : $cur_y;
        if (checkdate($mo, $d, $y)) {
            $iso = sprintf('%04d-%02d-%02d', $y, $mo, $d);
            if ($prefer_past && empty($m[3]) && $iso > $today_str) {
                $iso = sprintf('%04d-%02d-%02d', $y - 1, $mo, $d);
            }
            return $iso;
        }
    }
    if (preg_match('/^(\d{1,2})(?:st|nd|rd|th)?\s+(' . $mo_re . ')\.?(?:[,\s]+(\d{4}))?$/i', $s, $m)) {
        $d  = intval($m[1]);
        $mo = $months[strtolower($m[2])];
        $y  = !empty($m[3]) ? intval($m[3]) : $cur_y;
        if (checkdate($mo, $d, $y)) {
            $iso = sprintf('%04d-%02d-%02d', $y, $mo, $d);
            if ($prefer_past && empty($m[3]) && $iso > $today_str) {
                $iso = sprintf('%04d-%02d-%02d', $y - 1, $mo, $d);
            }
            return $iso;
        }
    }

    return '';
}

/**
 * Extract check_in, check_out, and nights from a natural command string.
 * Supports ranges ("Dec 24 to Dec 26", "Dec 24-26", "2026-12-20 to 2026-12-22", "24/12/2026 to 26/12/2026")
 * and single dates ("on Dec 24", "yesterday", "3 days ago").
 */
function kc_staff_ai_extract_date_range($text, $default_nights = 1, $today_str = null) {
    $today_str = $today_str ?: current_time('Y-m-d');
    $today_ts  = strtotime($today_str);
    $mo_re     = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
    $date_pat  = '(?:\d{4}-\d{1,2}-\d{1,2}|\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}|(?:' . $mo_re . ')\.?\s+\d{1,2}(?:st|nd|rd|th)?(?:[,\s]+\d{4})?|\d{1,2}(?:st|nd|rd|th)?\s+(?:' . $mo_re . ')\.?(?:[,\s]+\d{4})?|yesterday|\d{1,2}\s+days?\s+ago|last\s+week)';

    $check_in  = '';
    $check_out = '';

    // 1. Short same-month range: "Dec 24 - 26" / "Dec 24 to 26" / "24-26 Dec"
    if (preg_match('/\b(' . $mo_re . ')\.?\s+(\d{1,2})(?:st|nd|rd|th)?\s*(?:-|to|–|until)\s*(\d{1,2})(?:st|nd|rd|th)?(?:[,\s]+(\d{4}))?\b/i', $text, $m)) {
        $yr        = !empty($m[4]) ? (' ' . $m[4]) : '';
        $check_in  = kc_staff_ai_parse_single_date($m[1] . ' ' . $m[2] . $yr, $today_str, true);
        $check_out = kc_staff_ai_parse_single_date($m[1] . ' ' . $m[3] . $yr, $today_str, true);
    } elseif (preg_match('/\b(\d{1,2})(?:st|nd|rd|th)?\s*(?:-|to|–)\s*(\d{1,2})(?:st|nd|rd|th)?\s+(' . $mo_re . ')\.?(?:[,\s]+(\d{4}))?\b/i', $text, $m)) {
        $yr        = !empty($m[4]) ? (' ' . $m[4]) : '';
        $check_in  = kc_staff_ai_parse_single_date($m[1] . ' ' . $m[3] . $yr, $today_str, true);
        $check_out = kc_staff_ai_parse_single_date($m[2] . ' ' . $m[3] . $yr, $today_str, true);
    } elseif (preg_match('/\b(' . $date_pat . ')\s*(?:to|until|till|\-|–)\s*(' . $date_pat . ')\b/i', $text, $m)) {
        $check_in  = kc_staff_ai_parse_single_date($m[1], $today_str, true);
        $check_out = kc_staff_ai_parse_single_date($m[2], $today_str, true);
    } elseif (preg_match('/\b(' . $date_pat . ')\b/i', $text, $m)) {
        $check_in  = kc_staff_ai_parse_single_date($m[1], $today_str, true);
    }

    if ($check_in === '') {
        return array('found' => false, 'check_in' => '', 'check_out' => '', 'nights' => max(1, intval($default_nights)));
    }

    $nights = max(1, intval($default_nights));
    if ($check_out !== '' && strtotime($check_out) > strtotime($check_in)) {
        $nights = max(1, intval(round((strtotime($check_out) - strtotime($check_in)) / 86400)));
    } else {
        $check_out = date('Y-m-d', strtotime("+{$nights} day", strtotime($check_in)));
    }

    return array(
        'found'     => true,
        'check_in'  => $check_in,
        'check_out' => $check_out,
        'nights'    => $nights,
    );
}

function kc_staff_ai_extract_guest_name($text) {
    $stop_lookahead = '(?=\s+(?:into|in|to|room|rm|for|on|from|yesterday|today|last|phone|tel|address|addr|location|0[789]|paid|pay|cash|pos|transfer|zcash|dss|sbi|police|\d+\s*(?:night|day)|\d{4}-\d{2}-\d{2}|\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}|\d{4,}|(?:jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec)[a-z]*\.?\s+\d{1,2}\b|\d{1,2}(?:st|nd|rd|th)?\s+(?:jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec)[a-z]*\b)|$)';
    if (preg_match('/\b(?:past|previous|prev|backdated?|missed|unrecorded|old|historical)\s+(?:booking|guest|stay|check[\s-]?in|entry|record)\s*(?:for|:)?\s+([A-Za-z][A-Za-z\.\'\-\s]{1,40}?)' . $stop_lookahead . '/i', $text, $m)) {
        $cand = trim($m[1]);
        if (!preg_match('/^(room|rm|a|the|guest|new|dss|sbi|police|on|from|\d+)$/i', $cand)) return $cand;
    }
    if (preg_match('/\b(?:for|guest(?:\s+name)?|name)\s*:?\s+([A-Za-z][A-Za-z\.\'\-\s]{1,40}?)' . $stop_lookahead . '/i', $text, $m)) {
        $cand = trim($m[1]);
        if (!preg_match('/^(room|rm|a|the|one|two|three|dss|sbi|police|report|manifest|\d+)$/i', $cand)) return $cand;
    }
    if (preg_match('/\b(?:check[\s-]?in|checkin|book|reserve|walk[\s-]?in|record|log|add)\s+([A-Za-z][A-Za-z\.\'\-\s]{1,40}?)' . $stop_lookahead . '/i', $text, $m)) {
        $cand = trim($m[1]);
        if (!preg_match('/^(room|rm|a|the|guest|new|walkin|walk-in|past|previous|prev|backdated?|missed|unrecorded|old|booking|stay|dss|sbi|police|\d+)$/i', $cand)) return $cand;
    }
    return '';
}

function kc_staff_ai_match_catalog_items($text, $rows, $name_col = 'name') {
    $matched = array();
    $lower   = strtolower($text);

    usort($rows, function ($a, $b) use ($name_col) {
        return strlen($b[$name_col]) - strlen($a[$name_col]);
    });

    foreach ($rows as $row) {
        $name = strtolower(trim($row[$name_col]));
        if ($name === '') continue;

        $short_name = trim(preg_replace('/\s*\([^)]*\)/', '', $name));
        $candidates = array_unique(array_filter(array($name, $short_name)));

        foreach ($candidates as $cand) {
            if (strlen($cand) < 3) continue;
            $quoted = preg_quote($cand, '/');
            if (preg_match('/\b(\d+(?:\.\d+)?)\s*(?:x|bottles?|plates?|packs?|bags?|kegs?|pcs?|pieces?|cartons?|bales?|gallons?|cylinders?|kg|liters?|litres?|crates?)?\s*(?:of\s+)?' . $quoted . '\b/i', $lower, $m)) {
                $matched[] = array('row' => $row, 'qty' => floatval($m[1]));
                $lower = preg_replace('/' . preg_quote($m[0], '/') . '/', ' ', $lower, 1);
                break;
            } elseif (preg_match('/\b' . $quoted . '\b(?:\s*(?:x|\*)\s*(\d+(?:\.\d+)?))?/i', $lower, $m)) {
                $qty = !empty($m[1]) ? floatval($m[1]) : 1;
                $matched[] = array('row' => $row, 'qty' => $qty);
                $lower = preg_replace('/' . preg_quote($m[0], '/') . '/', ' ', $lower, 1);
                break;
            }
        }
    }

    return $matched;
}

/**
 * Normalize natural Nigerian hospitality & Pidgin phrasing into standard command syntax
 * while preserving names, room numbers, amounts, and phone numbers.
 */
function kc_staff_ai_normalize_pidgin($message) {
    $m = trim((string) $message);
    if ($m === '') return '';

    // Strip leading polite Nigerian fillers ("abeg", "biko", "oga", "boss", "pls", "please")
    $m = preg_replace('/^(?:abeg|biko|pls|please|oga|boss|my\s+guy|bro|chief|cameo)\b[\s,!]*/i', '', $m);
    // Strip trailing urgency fillers ("sharp sharp", "sharply", "now now", "abeg", "pls")
    $m = preg_replace('/[\s,!]*\b(?:sharp\s*sharp|sharply|now\s*now|abeg|biko|pls|please)\b[\s!.]*$/i', '', $m);

    // Pidgin checkout: "room 401 don comot" / "401 don leave" / "room 401 don pack out" / "don go"
    $m = preg_replace('/\b((?:room|rm)\s*#?[a-z0-9\-]+)\s+don\s+(?:comot|commot|leave|go|pack\s*out|check\s*out|vacate)\b/i', 'check out $1', $m);
    $m = preg_replace('/\b([0-9]{3}|[AM]-[0-9]{2,3})\s+don\s+(?:comot|commot|leave|go|pack\s*out)\b/i', 'check out room $1', $m);

    // Pidgin payment: "he don pay 45k" / "she don pay 50k pos" / "room 401 don pay 45k" / "don settle"
    $m = preg_replace('/\b(?:he|she|guest|customer|dem|them|they)\s+don\s+(?:pay|drop|settle|send)\b/i', 'record payment', $m);
    $m = preg_replace('/\b((?:room|rm)\s*#?[a-z0-9\-]+)\s+don\s+(?:pay|settle|clear)\b/i', 'record payment $1', $m);

    // Pidgin stock depleted: "water don finish" / "rice don finish" / "oil don finish"
    $m = preg_replace('/^(.+?)\s+don\s+(?:finish|done|end|empty)\b/i', '$1 finished available in store', $m);

    // Pidgin issue/give: "give kitchen 2 oil" / "send kitchen 2 rice" / "carry 2 water from store go bar"
    $m = preg_replace('/\bfrom\s+(?:the\s+)?store\s+go\s+(bar|kitchen)\b/i', 'from store to $1', $m);
    $m = preg_replace('/\b(?:give|send|carry|bring)\s+(kitchen|bar|housekeeping|reception|maintenance)\s+(\d+(?:\.\d+)?)\s+(.+)$/i', 'issue $2 $3 to $1', $m);

    // Pidgin sales / revenue: "how much we make today" / "how much we don sell" / "wetin we sell today" / "how market today"
    $m = preg_replace('/\b(?:how\s+much\s+(?:we|i)\s+(?:don\s+)?(?:make|sell|collect|get)|wetin\s+we\s+(?:don\s+)?sell|how\s+market(?:\s+dey)?)\b/i', 'sales summary today', $m);

    // Pidgin shift: "how my shift dey go" / "wetin dey my shift"
    $m = preg_replace('/\b(?:how\s+my\s+shift\s+dey(?:\s+go)?|wetin\s+dey\s+my\s+shift)\b/i', 'my shift summary', $m);

    // Pidgin room status: "room 403 need wash" / "clean room 403"
    $m = preg_replace('/\b((?:room|rm)\s*#?[a-z0-9\-]+)\s+(?:dirty|need\s+cleaning|need\s+wash)\b/i', 'mark $1 cleaning', $m);

    return trim($m);
}

function kc_staff_ai_parse_local($department, $message, $is_admin) {
    global $wpdb;
    $message = kc_staff_ai_normalize_pidgin($message);
    $t = strtolower(trim($message));

    // Greetings / Help
    if (preg_match('/^(hi|hello|hey|yo|sup|good morning|good afternoon|good evening|help|what can you do|commands)\b/i', $t)) {
        return array('action' => 'help', 'params' => array());
    }

    // Batch Store Pull ("Pull all ready from store", "Restock all from store", "Pull all from store to bar")
    if (preg_match('/\b(pull|restock|transfer|bring)\s+all(?:\s+ready)?(?:\s+items?)?(?:\s+from\s+store)?\b/i', $t)
        && (preg_match('/\bstore\b/i', $t) || in_array($department, array('bar', 'kitchen', 'storekeeper', 'metrics'), true))) {
        $scope = ($department === 'bar' || $department === 'kitchen') ? $department : 'all';
        if (preg_match('/\bbar\b/i', $t) && !preg_match('/\bkitchen\b/i', $t)) $scope = 'bar';
        elseif (preg_match('/\bkitchen\b/i', $t) && !preg_match('/\bbar\b/i', $t)) $scope = 'kitchen';
        return array('action' => 'store_pull_all_ready', 'params' => array('scope' => $scope));
    }

    // Cross-department Store Pull ("Pull 2 Bottled Water from store to bar" / "Transfer 1 Rice from store to kitchen")
    if (preg_match('/\b(pull|transfer|move|bring|get|collect|restock)\b.*\b(from\s+store|from\s+the\s+store)\b/i', $t)
        || preg_match('/\bfrom\s+store\s+to\s+(bar|kitchen)\b/i', $t)) {
        $target = 'bar';
        if (preg_match('/\b(kitchen|pantry|chef)\b/i', $t)) {
            $target = 'kitchen';
        } elseif (preg_match('/\b(bar|lounge|drink)\b/i', $t)) {
            $target = 'bar';
        } elseif ($department === 'kitchen') {
            $target = 'kitchen';
        }
        $qty = preg_match('/\b(\d+(?:\.\d+)?)\b/', $t, $m) ? floatval($m[1]) : 1;
        return array('action' => 'store_pull_to_dept', 'params' => array(
            'item_name'   => $message,
            'qty'         => $qty,
            'target_dept' => $target,
        ));
    }

    // Store Restock Recommendations ("What can I pull from store?", "Store recommendations", "Water don finish")
    if (preg_match('/\b(recommends?|recommendations?|in store|from store|store has|available in store|finished.*store|restock.*store|what.*store)\b/i', $t)) {
        $scope = ($department === 'bar' || $department === 'kitchen') ? $department : 'all';
        if (preg_match('/\bbar\b/i', $t) && !preg_match('/\bkitchen\b/i', $t)) $scope = 'bar';
        elseif (preg_match('/\bkitchen\b/i', $t) && !preg_match('/\bbar\b/i', $t)) $scope = 'kitchen';
        return array('action' => 'store_recommendations', 'params' => array('scope' => $scope));
    }

    // Executive Boss Briefing & Anomaly Radar ("Boss briefing", "Any issues today?", "Anomalies", "Red flags")
    if (preg_match('/\b(boss\s+briefing|briefing|any\s+issues|anomal|red\s+flag|check\s+issues|problems\s+today|audit\s+alerts)\b/i', $t)) {
        return array('action' => 'metrics_boss_briefing', 'params' => array());
    }

    // Shift Summary / Handover ("My shift summary", "How is my shift looking?", "Shift handover")
    if (preg_match('/\b(my\s+shift|shift\s+summary|shift\s+report|shift\s+handover|handover\s+summary|shift\s+looking|shift\s+totals?)\b/i', $t)) {
        $sdept = $department;
        if (preg_match('/\breception\b/i', $t)) $sdept = 'reception';
        elseif (preg_match('/\bbar\b/i', $t)) $sdept = 'bar';
        elseif (preg_match('/\bkitchen\b/i', $t)) $sdept = 'kitchen';
        return array('action' => 'shift_summary', 'params' => array('department' => $sdept));
    }

    // Top Sellers / Best Selling Drinks or Food ("Top sellers today", "Best selling drinks", "Best selling food")
    if (preg_match('/\b(top\s+sellers?|best\s+sell(?:er|ers|ing)|most\s+sold|hot\s+sellers?|fast\s+moving)\b/i', $t)) {
        if (preg_match('/\b(kitchen|food|dish|meal|plate)\b/i', $t) || ($department === 'kitchen' && !preg_match('/\b(bar|drink|beer)\b/i', $t))) {
            return array('action' => 'kitchen_query', 'params' => array('query_type' => 'top_sellers'));
        }
        if (preg_match('/\b(bar|drink|beer|bottle)\b/i', $t) || $department === 'bar') {
            return array('action' => 'bar_query', 'params' => array('query_type' => 'top_sellers'));
        }
        return array('action' => 'top_sellers_all', 'params' => array());
    }

    // Executive / Cross-department summary
    if (preg_match('/\b(executive|all departments|total revenue|grand total|overall summary|monthly report|month revenue|compare|metrics)\b/i', $t)
        || ($department === 'metrics' && preg_match('/\b(summary|report|today|revenue|sales|how much|dashboard|overview|status)\b/i', $t))) {
        $period = preg_match('/\b(month|monthly|30\s*days)\b/i', $t) ? 'month' : (preg_match('/\b(all time|overall)\b/i', $t) ? 'all' : 'today');
        return array('action' => 'metrics_summary', 'params' => array('period' => $period));
    }

    // ---------------- RECEPTION COMMANDS ----------------
    $is_reception_intent = ($department === 'reception')
        || preg_match('/\b(check[\s-]?in|check[\s-]?out|room|booking|reservation|guest|folio|occupancy|available room|occupied room|unpaid|balance|transfer alert|cleaning|maintenance|dss|sbi|police|backdate|past booking|previous booking|previous guest)\b/i', $t);

    if ($is_reception_intent) {
        $room_num = kc_staff_ai_extract_room_number($message);

        // Record past / backdated / missed booking for Police / SBI / DSS reports
        $explicit_past = (bool) preg_match('/\b(past|previous|prev|backdate|backdated|missed|unrecorded|historical|old)\b.*\b(booking|bookings|guest|guests|stay|check[\s-]?in|record|entry)\b/i', $t)
            || (bool) preg_match('/\b(record|add|log|enter)\s+(?:a\s+)?(?:past|previous|prev|missed|unrecorded|old|backdated)\b/i', $t)
            || (bool) preg_match('/\b(dss|sbi|police)\b.*\b(booking|guest|stay|record|add|log|entry)\b/i', $t)
            || (bool) preg_match('/\b(record|add|log|enter)\b.*\bfor\s+(?:dss|sbi|police)\b/i', $t);
        $date_info = kc_staff_ai_extract_date_range($message, kc_staff_ai_extract_nights($message));
        $is_past_date_booking = $date_info['found']
            && $date_info['check_in'] < current_time('Y-m-d')
            && preg_match('/\b(check[\s-]?in|checkin|book|booking|record|log|add|stay|guest|dss|sbi|police)\b/i', $t)
            && !preg_match('/\b(check[\s-]?out|checkout|extend|swap|move|summary|report|show|list|find|lookup)\b/i', $t);

        if ($explicit_past || $is_past_date_booking) {
            $today_str = current_time('Y-m-d');
            $ci        = $date_info['found'] ? $date_info['check_in'] : date('Y-m-d', strtotime('-1 day', strtotime($today_str)));
            $nights    = $date_info['found'] ? $date_info['nights'] : kc_staff_ai_extract_nights($message);
            $co        = $date_info['found'] ? $date_info['check_out'] : date('Y-m-d', strtotime("+{$nights} day", strtotime($ci)));
            return array('action' => 'reception_record_past_booking', 'params' => array(
                'guest_name'     => kc_staff_ai_extract_guest_name($message),
                'guest_phone'    => kc_staff_ai_extract_phone($message),
                'guest_email'    => kc_staff_ai_extract_email($message),
                'guest_address'  => kc_staff_ai_extract_address($message),
                'room_number'    => $room_num,
                'check_in'       => $ci,
                'check_out'      => $co,
                'nights'         => $nights,
                'amount_paid'    => kc_staff_ai_extract_amount($message),
                'payment_method' => kc_staff_ai_extract_payment_method($message, 'cash'),
            ));
        }

        // Verify pending bank transfer ("Verify transfer room 401", "Confirm transfer KC-26-XXXXX")
        if (preg_match('/\b(verify|confirm|approve)\b.*\b(transfer|bank|payment)\b/i', $t)) {
            $ref = preg_match('/\b(KC-\d{2}-[A-Z0-9]+)\b/i', $message, $m) ? strtoupper($m[1]) : '';
            return array('action' => 'reception_verify_transfer', 'params' => array(
                'room_number' => $room_num,
                'booking_ref' => $ref,
                'guest_name'  => kc_staff_ai_extract_guest_name($message),
            ));
        }

        // Repeat-guest lookup ("Find guest Emeka", "History for 08031234567", "Lookup guest Musa")
        if (preg_match('/\b(find\s+guest|lookup\s+guest|look\s+up\s+guest|guest\s+history|history\s+for|search\s+guest|repeat\s+guest)\b/i', $t)) {
            $phone = kc_staff_ai_extract_phone($message);
            $q     = $phone;
            if ($q === '' && preg_match('/\b(?:find\s+guest|lookup\s+guest|look\s+up\s+guest|guest\s+history(?:\s+for)?|history\s+for|search\s+guest|repeat\s+guest)\s*:?\s*(.+)$/i', $message, $m)) {
                $q = trim($m[1], " ?!.");
            }
            return array('action' => 'reception_guest_lookup', 'params' => array('query' => $q));
        }

        // Extend stay ("Extend room 401 by 2 nights", "Add 1 night to room 401")
        if (preg_match('/\b(extend|add\s+\d+\s*(?:more\s+)?night|extra\s+night|stay\s+longer|renew)\b/i', $t)) {
            $extra = kc_staff_ai_extract_nights($message);
            if ($extra <= 1 && preg_match('/\b(?:by|add|for)\s+(\d{1,2})\b/i', $t, $m)) {
                $extra = max(1, intval($m[1]));
            }
            return array('action' => 'reception_extend_stay', 'params' => array(
                'room_number'  => $room_num,
                'guest_name'   => kc_staff_ai_extract_guest_name($message),
                'extra_nights' => $extra,
            ));
        }

        // Room swap / move ("Move room 401 to room 405", "Swap 401 to A-01")
        if (preg_match('/\b(move|swap|switch|transfer|relocate|change)\b.*\b(to|into)\b/i', $t)
            && !preg_match('/\b(price|rate|tariff|cleaning|maintenance|available|store|kitchen|bar)\b/i', $t)) {
            $rooms_found = array();
            if (preg_match_all('/\b(?:(?:room|rm)\s*#?\s*([a-z]{0,4}-?[0-9]{1,4}[a-z]?)|([AM]-[0-9]{2,3}|UK-[0-9]{2,3}|LN-[0-9]{2,3}|GN-[0-9]{2,3}|[0-9]{3}))\b/i', $message, $ms, PREG_SET_ORDER)) {
                foreach ($ms as $m) {
                    $val = strtoupper(!empty($m[1]) ? $m[1] : ($m[2] ?? ''));
                    if ($val !== '' && !in_array($val, $rooms_found, true)) {
                        $rooms_found[] = $val;
                    }
                }
            }
            if (count($rooms_found) >= 2) {
                return array('action' => 'reception_swap_room', 'params' => array(
                    'from_room' => $rooms_found[0],
                    'to_room'   => $rooms_found[1],
                ));
            }
        }

        if (preg_match('/\b(check[\s-]?out|checkout|release room|vacate|depart)\b/i', $t)) {
            $guest = '';
            if (!$room_num && preg_match('/\b(?:check[\s-]?out|checkout|vacate)\s+([A-Za-z][A-Za-z\.\'\-\s]{1,40})/i', $message, $m)) {
                $guest = trim($m[1]);
            }
            return array('action' => 'reception_checkout', 'params' => array('room_number' => $room_num, 'guest_name' => $guest));
        }

        if (preg_match('/\b(record payment|add payment|pay balance|settle|received payment|mark.*paid|paid balance|collect payment)\b/i', $t)) {
            $ref = preg_match('/\b(KC-\d{2}-[A-Z0-9]+)\b/i', $message, $m) ? strtoupper($m[1]) : '';
            return array('action' => 'reception_record_payment', 'params' => array(
                'room_number'    => $room_num,
                'booking_ref'    => $ref,
                'guest_name'     => kc_staff_ai_extract_guest_name($message),
                'amount'         => kc_staff_ai_extract_amount($message),
                'payment_method' => kc_staff_ai_extract_payment_method($message, 'cash'),
            ));
        }

        if (preg_match('/\b(change|update|set)\b.*\b(price|rate|tariff)\b/i', $t)) {
            $rate = kc_staff_ai_extract_amount($message);
            $apply_all = (bool) preg_match('/\b(all|category|every)\b/i', $t);
            $room_type = '';
            foreach (array('Love Night Room', 'Golden Nest Room', 'Blissful Breeze Suite', 'Luxury Serviced Apartment', 'Royal Retreat Apartment', 'UK Room', 'Executive Room', 'Sunset Room', 'Prestige Room', 'Royal Treat Suite') as $cat) {
                $short = str_ireplace(array(' Room', ' Suite', ' Apartment'), '', $cat);
                if (stripos($message, $short) !== false) { $room_type = $cat; break; }
            }
            return array('action' => 'reception_update_price', 'params' => array(
                'room_number'  => $room_num,
                'room_type'    => $room_type,
                'rate'         => $rate,
                'apply_to_all' => $apply_all || (empty($room_num) && !empty($room_type)),
            ));
        }

        if ($room_num && preg_match('/\b(cleaning|clean|housekeeping|maintenance|repair|faulty|available|ready|free|open)\b/i', $t)
            && !preg_match('/\b(check[\s-]?in|book|reserve|show|list|which|how many|available rooms)\b/i', $t)) {
            $status = 'available';
            if (preg_match('/\b(cleaning|clean|housekeeping|dirty)\b/i', $t)) $status = 'cleaning';
            elseif (preg_match('/\b(maintenance|repair|faulty|broken)\b/i', $t)) $status = 'maintenance';
            return array('action' => 'reception_room_status', 'params' => array('room_number' => $room_num, 'status' => $status));
        }

        if (preg_match('/\b(check[\s-]?in|checkin|book|reserve|walk[\s-]?in|walkin|new guest|assign room)\b/i', $t)) {
            $room_type = '';
            foreach (array('Love Night Room', 'Golden Nest Room', 'Blissful Breeze Suite', 'Luxury Serviced Apartment', 'Royal Retreat Apartment', 'UK Room', 'Executive Room', 'Sunset Room', 'Prestige Room', 'Royal Treat Suite') as $cat) {
                $short = str_ireplace(array(' Room', ' Suite', ' Apartment'), '', $cat);
                if (stripos($message, $short) !== false) { $room_type = $cat; break; }
            }
            $booking_status = preg_match('/\b(reserve|reservation|future|hold)\b/i', $t) && !preg_match('/\b(check[\s-]?in|checkin|walk[\s-]?in)\b/i', $t)
                ? 'reserved' : 'checked_in';
            return array('action' => 'reception_checkin', 'params' => array(
                'guest_name'     => kc_staff_ai_extract_guest_name($message),
                'guest_phone'    => kc_staff_ai_extract_phone($message),
                'guest_email'    => kc_staff_ai_extract_email($message),
                'guest_address'  => kc_staff_ai_extract_address($message),
                'room_number'    => $room_num,
                'room_type'      => $room_type,
                'nights'         => kc_staff_ai_extract_nights($message),
                'amount_paid'    => kc_staff_ai_extract_amount($message),
                'payment_method' => kc_staff_ai_extract_payment_method($message, 'cash'),
                'booking_status' => $booking_status,
            ));
        }

        if (preg_match('/\b(unpaid|owing|owes|balance|debt|pending payment)\b/i', $t)) {
            return array('action' => 'reception_query', 'params' => array('query_type' => 'unpaid_balances'));
        }
        if (preg_match('/\b(pending transfers?|transfer alerts?|i have paid|unverified)\b/i', $t)) {
            return array('action' => 'reception_query', 'params' => array('query_type' => 'pending_transfers'));
        }
        if (preg_match('/\b(available|free|empty|vacant)\b.*\b(room|rooms)\b|\b(room|rooms)\b.*\b(available|free|vacant)\b/i', $t)) {
            return array('action' => 'reception_query', 'params' => array('query_type' => 'available_rooms'));
        }
        if (preg_match('/\b(occupied|checked in|current guests|guests in house|who is staying)\b/i', $t)) {
            return array('action' => 'reception_query', 'params' => array('query_type' => 'occupied_rooms'));
        }
        if ($room_num && preg_match('/\b(who|status|info|details|guest|check)\b/i', $t)) {
            return array('action' => 'reception_query', 'params' => array('query_type' => 'room_info', 'room_number' => $room_num));
        }
        if ($department === 'reception' && preg_match('/\b(summary|today|revenue|sales|occupancy|report|status|how many)\b/i', $t)) {
            return array('action' => 'reception_query', 'params' => array('query_type' => 'today_summary'));
        }
    }

    // ---------------- BAR COMMANDS ----------------
    if ($department === 'bar' || preg_match('/\b(bar|drink|drinks|beer|wine|spirit|bottle|bottles|breakage|shisha|snooker)\b/i', $t)) {
        if (preg_match('/\b(breakage|broke|broken|damaged|spilled)\b/i', $t)) {
            $qty = preg_match('/\b(\d+)\b/', $t, $m) ? intval($m[1]) : 1;
            return array('action' => 'bar_update_stock', 'params' => array('item_name' => $message, 'qty' => $qty, 'mode' => 'breakage'));
        }
        if (preg_match('/\b(restock|add stock|add|brought in|stock in|receive)\b/i', $t) && !preg_match('/\b(sell|order|sold|buy|guest|table|room)\b/i', $t)) {
            $qty = preg_match('/\b(\d+)\b/', $t, $m) ? intval($m[1]) : 1;
            return array('action' => 'bar_update_stock', 'params' => array('item_name' => $message, 'qty' => $qty, 'mode' => 'add'));
        }
        if (preg_match('/\b(low stock|finishing|out of stock|finished|running low|to buy)\b/i', $t)) {
            return array('action' => 'bar_query', 'params' => array('query_type' => 'low_stock'));
        }
        if (preg_match('/\b(sales|revenue|summary|today|how much|report)\b/i', $t)) {
            return array('action' => 'bar_query', 'params' => array('query_type' => 'today_sales'));
        }
        if (preg_match('/\b(how many|left|stock of|price of|check)\b/i', $t)) {
            return array('action' => 'bar_query', 'params' => array('query_type' => 'stock_check', 'item_name' => $message));
        }
        if (preg_match('/\b(sell|sold|order|serve|charge|pos|cash|transfer)\b/i', $t) || $department === 'bar') {
            $t_bar = $wpdb->prefix . 'kc_bar_products';
            if (kc_staff_ai_table_exists($t_bar)) {
                $drinks = $wpdb->get_results("SELECT * FROM $t_bar WHERE is_active = 1", ARRAY_A);
                $items  = kc_staff_ai_match_catalog_items($message, $drinks, 'name');
                if (!empty($items)) {
                    $parsed_items = array();
                    foreach ($items as $it) {
                        $parsed_items[] = array('name' => $it['row']['name'], 'qty' => max(1, intval($it['qty'])));
                    }
                    return array('action' => 'bar_create_order', 'params' => array(
                        'items'          => $parsed_items,
                        'payment_method' => kc_staff_ai_extract_payment_method($message, 'pos'),
                        'room_number'    => kc_staff_ai_extract_room_number($message),
                        'customer_name'  => kc_staff_ai_extract_guest_name($message) ?: 'Walk-in Guest',
                    ));
                }
            }
        }
    }

    // ---------------- KITCHEN COMMANDS ----------------
    if (($department === 'kitchen' || preg_match('/\b(kitchen|food|dish|meal|raw stock|pantry|jollof|pepper soup|catfish|rice|chicken|chef)\b/i', $t))
        && !preg_match('/\b(issue|issued|stock in|stock out|dispatch|items to buy|buy list|reorder)\b/i', $t)) {
        if (preg_match('/\b(raw stock|pantry)\b/i', $t) && preg_match('/\b(add|restock|in|use|used|deduct|remove|out|minus)\b/i', $t)) {
            $qty  = preg_match('/\b(\d+(?:\.\d+)?)\b/', $t, $m) ? floatval($m[1]) : 1;
            $sign = preg_match('/\b(use|used|deduct|remove|out|minus|took)\b/i', $t) ? -1 : 1;
            return array('action' => 'kitchen_adjust_raw_stock', 'params' => array('item_name' => $message, 'delta' => $sign * $qty));
        }
        if (preg_match('/\b(low raw|low stock|finishing|finished|out of stock|running low|to buy)\b/i', $t)) {
            return array('action' => 'kitchen_query', 'params' => array('query_type' => 'low_raw_stock'));
        }
        if (preg_match('/\b(sales|revenue|summary|today|how much|report)\b/i', $t)) {
            return array('action' => 'kitchen_query', 'params' => array('query_type' => 'today_sales'));
        }
        if (preg_match('/\b(menu|prices|price list)\b/i', $t)) {
            return array('action' => 'kitchen_query', 'params' => array('query_type' => 'menu_prices'));
        }
        if (preg_match('/\b(sell|sold|order|serve|cook|prepare|charge|pos|cash|transfer)\b/i', $t) || $department === 'kitchen') {
            $t_kit = $wpdb->prefix . 'kc_kitchen_products';
            if (kc_staff_ai_table_exists($t_kit)) {
                $dishes = $wpdb->get_results("SELECT * FROM $t_kit WHERE is_active = 1", ARRAY_A);
                $items  = kc_staff_ai_match_catalog_items($message, $dishes, 'name');
                if (!empty($items)) {
                    $parsed_items = array();
                    foreach ($items as $it) {
                        $parsed_items[] = array('name' => $it['row']['name'], 'qty' => max(1, intval($it['qty'])));
                    }
                    return array('action' => 'kitchen_create_order', 'params' => array(
                        'items'          => $parsed_items,
                        'payment_method' => kc_staff_ai_extract_payment_method($message, 'pos'),
                        'room_number'    => kc_staff_ai_extract_room_number($message),
                        'customer_name'  => kc_staff_ai_extract_guest_name($message) ?: 'Walk-in Guest',
                    ));
                }
            }
        }
    }

    // ---------------- STOREKEEPER COMMANDS ----------------
    if ($department === 'storekeeper' || preg_match('/\b(store|storekeeper|inventory|stock in|stock out|issue|brought in|items to buy|buy list|reorder)\b/i', $t)) {
        if (preg_match('/\b(add new item|add item|create item|register item)\b/i', $t)) {
            $item_name = trim(preg_replace('/^.*?\b(?:add new item|add item|create item|register item)\s*:?\s*/i', '', $message));
            $item_name = trim(preg_replace('/\b(?:qty|quantity|unit|reorder|min)\b.*$/i', '', $item_name));
            $qty       = preg_match('/\b(?:qty|quantity)\s*:?\s*(\d+(?:\.\d+)?)/i', $message, $m) ? floatval($m[1]) : 0;
            $unit      = preg_match('/\bunit\s*:?\s*([a-z]+)/i', $message, $m) ? ucfirst($m[1]) : 'Pieces';
            return array('action' => 'store_add_item', 'params' => array('item_name' => $item_name, 'unit' => $unit, 'qty' => $qty));
        }
        if (preg_match('/\b(stock in|brought in|restock|received|add|supply|delivered)\b/i', $t)) {
            $qty = preg_match('/\b(\d+(?:\.\d+)?)\b/', $t, $m) ? floatval($m[1]) : 1;
            return array('action' => 'store_record_movement', 'params' => array(
                'item_name'     => $message,
                'movement_type' => 'in',
                'qty'           => $qty,
                'department'    => 'Supplier / Store',
                'person_name'   => 'Supplier Delivery',
            ));
        }
        if (preg_match('/\b(stock out|issue|issued|give|gave|collect|collected|send|sent|dispatch|took)\b/i', $t)) {
            $qty = preg_match('/\b(\d+(?:\.\d+)?)\b/', $t, $m) ? floatval($m[1]) : 1;
            $dept_target = 'General';
            foreach (array('Kitchen', 'Bar', 'Housekeeping', 'Reception', 'Maintenance', 'Laundry', 'Office', 'Security') as $d) {
                if (stripos($message, $d) !== false) { $dept_target = $d; break; }
            }
            $person = '';
            if (preg_match('/\b(?:by|to|collector)\s+([A-Za-z][A-Za-z\s]{1,25}?)(?=\s+(?:for|in|department|kitchen|bar|housekeeping|reception)|$)/i', $message, $m)) {
                $cand = trim($m[1]);
                if (!in_array(strtolower($cand), array('kitchen', 'bar', 'housekeeping', 'reception', 'maintenance', 'store'), true)) $person = $cand;
            }
            return array('action' => 'store_record_movement', 'params' => array(
                'item_name'     => $message,
                'movement_type' => 'out',
                'qty'           => $qty,
                'department'    => $dept_target,
                'person_name'   => $person ?: ($dept_target . ' Staff'),
            ));
        }
        if (preg_match('/\b(low stock|out of stock|finishing|ran out|to buy|buy list|restock list|shopping)\b/i', $t)) {
            return array('action' => 'store_query', 'params' => array('query_type' => 'low_stock'));
        }
        if (preg_match('/\b(summary|overview|report|total|all items)\b/i', $t)) {
            return array('action' => 'store_query', 'params' => array('query_type' => 'summary'));
        }
        if (preg_match('/\b(how much|how many|check|left|remaining|balance)\b/i', $t)) {
            return array('action' => 'store_query', 'params' => array('query_type' => 'item_check', 'item_name' => $message));
        }
    }

    return array('action' => 'help', 'params' => array('unmatched' => $message));
}

// =============================================================================
// 8. REAL ACTION EXECUTOR — SHORT, PUNCHY, LIVELY REPLIES + LIVE STORE ALERTS
// =============================================================================

function kc_staff_ai_execute_plan($plan, $department, $staff_name, $is_admin) {
    global $wpdb;
    $action = $plan['action'] ?? 'help';
    $params = is_array($plan['params'] ?? null) ? $plan['params'] : array();
    $today  = current_time('Y-m-d');

    switch ($action) {
        // -----------------------------------------------------------------
        // CROSS-DEPARTMENT: STORE RECOMMENDATIONS
        // -----------------------------------------------------------------
        case 'store_recommendations':
            $scope = sanitize_key($params['scope'] ?? (($department === 'bar' || $department === 'kitchen') ? $department : 'all'));
            $recs  = kc_staff_ai_get_store_recommendations($scope, false);
            if (empty($recs)) {
                return array(
                    'reply'   => '✨ All clear! Nothing finished in Bar/Kitchen is waiting in Store right now.',
                    'refresh' => false,
                    'mood'    => 'success',
                );
            }
            $lines   = array();
            $actions = array();
            foreach (array_slice($recs, 0, 6) as $r) {
                $emoji = ($r['severity'] === 'finished') ? '🔴' : '🟡';
                $deptL = ucfirst($r['target_dept']);
                $lines[] = "{$emoji} **{$r['target_name']}** ({$r['target_qty']} at {$deptL}) → Store has **{$r['store_qty']} {$r['store_unit']}**!";
                $actions[] = array(
                    'label' => "📦 Pull {$r['store_name']} → {$deptL}",
                    'cmd'   => $r['pull_cmd'],
                );
            }
            if (count($recs) >= 2) {
                array_unshift($actions, array(
                    'label' => '🚀 Pull All Ready (' . min(count($recs), 10) . ')',
                    'cmd'   => ($scope === 'bar' || $scope === 'kitchen') ? "Pull all ready from store to {$scope}" : 'Pull all ready from store',
                ));
            }
            return array(
                'reply'   => "⚡ **Store still got you covered!** Pull these now:\n" . implode("\n", $lines),
                'actions' => $actions,
                'refresh' => false,
                'mood'    => 'success',
                'badge'   => count($recs) . ' Ready in Store',
            );

        // -----------------------------------------------------------------
        // CROSS-DEPARTMENT: BATCH PULL ALL READY FROM STORE -> BAR/KITCHEN
        // -----------------------------------------------------------------
        case 'store_pull_all_ready':
            $scope = sanitize_key($params['scope'] ?? (($department === 'bar' || $department === 'kitchen') ? $department : 'all'));
            $recs  = kc_staff_ai_get_store_recommendations($scope, false);
            if (empty($recs)) {
                return array('reply' => '✨ Nothing waiting in Store to pull right now!', 'refresh' => false, 'mood' => 'success');
            }
            $pulled_lines = array();
            $seen_store   = array();
            foreach (array_slice($recs, 0, 10) as $r) {
                $k = $r['store_id'] . ':' . $r['target_dept'];
                if (isset($seen_store[$k])) continue;
                $seen_store[$k] = true;
                $sub = kc_staff_ai_execute_plan(array(
                    'action' => 'store_pull_to_dept',
                    'params' => array(
                        'item_name'   => $r['store_name'],
                        'qty'         => 1,
                        'target_dept' => $r['target_dept'],
                    ),
                ), $department, $staff_name, $is_admin);
                if (!empty($sub['refresh'])) {
                    $pulled_lines[] = "• **{$r['store_name']}** → " . ucfirst($r['target_dept']);
                }
            }
            if (empty($pulled_lines)) {
                return array('reply' => 'Could not pull items — check Store quantities.', 'refresh' => false, 'mood' => 'idle');
            }
            return array(
                'reply'   => "🚀 **Batch restocked " . count($pulled_lines) . " item(s) from Store!**\n" . implode("\n", $pulled_lines),
                'refresh' => true,
                'mood'    => 'success',
                'badge'   => 'Batch Pulled (' . count($pulled_lines) . ')',
            );

        // -----------------------------------------------------------------
        // CROSS-DEPARTMENT: ATOMIC PULL FROM STORE -> BAR OR KITCHEN
        // -----------------------------------------------------------------
        case 'store_pull_to_dept':
            $t_store = $wpdb->prefix . 'kc_store_items';
            $t_movs  = $wpdb->prefix . 'kc_store_movements';
            $target  = ($params['target_dept'] ?? 'bar') === 'kitchen' ? 'kitchen' : 'bar';
            $qty     = max(0.5, floatval($params['qty'] ?? 1));

            if (!kc_staff_ai_table_exists($t_store)) {
                return array('reply' => 'Store inventory table not ready yet.', 'refresh' => false, 'mood' => 'idle');
            }

            $store_items = $wpdb->get_results("SELECT * FROM $t_store WHERE is_active = 1 AND current_qty > 0", ARRAY_A);
            $matched_st  = kc_staff_ai_match_catalog_items($params['item_name'] ?? '', $store_items, 'item_name');
            $store_item  = !empty($matched_st) ? $matched_st[0]['row'] : kc_staff_ai_find_store_match($params['item_name'] ?? '', $store_items);

            if (!$store_item) {
                return array('reply' => 'Store doesn’t have that item in stock right now! 🛒 Add it to Buy List.', 'refresh' => false, 'mood' => 'idle');
            }

            $avail = floatval($store_item['current_qty']);
            $pull  = min($qty, $avail);
            $new_st_qty = max(0.0, $avail - $pull);

            // 1. Deduct from Store + log official movement
            $wpdb->update($t_store, array(
                'current_qty' => $new_st_qty,
                'total_out'   => floatval($store_item['total_out']) + $pull,
                'updated_at'  => current_time('mysql'),
            ), array('id' => $store_item['id']));

            $dept_label = ($target === 'kitchen') ? 'Kitchen' : 'Bar';
            $wpdb->insert($t_movs, array(
                'item_id'          => intval($store_item['id']),
                'item_name'        => $store_item['item_name'],
                'category'         => $store_item['category'],
                'unit'             => $store_item['unit'],
                'movement_type'    => 'out',
                'qty'              => $pull,
                'balance_after'    => $new_st_qty,
                'person_name'      => $staff_name ?: ($dept_label . ' Staff'),
                'department'       => $dept_label,
                'storekeeper_name' => 'Cameo AI Auto-Transfer',
                'notes'            => "Pulled from Store to {$dept_label} via Cameo AI",
                'movement_date'    => $today,
            ));
            $movement_id = intval($wpdb->insert_id ?? 0);

            // 2. Credit target department (Bar product OR Kitchen raw stock / dish)
            $credited_msg = '';
            $undo_payload = array(
                'store_id'       => intval($store_item['id']),
                'store_name'     => $store_item['item_name'],
                'prev_store_qty' => $avail,
                'prev_store_out' => floatval($store_item['total_out']),
                'movement_id'    => $movement_id,
            );
            if ($target === 'bar') {
                $t_bar = $wpdb->prefix . 'kc_bar_products';
                if (kc_staff_ai_table_exists($t_bar)) {
                    $bar_rows = $wpdb->get_results("SELECT * FROM $t_bar WHERE is_active = 1", ARRAY_A);
                    $bar_best = null;
                    $st_toks  = kc_staff_ai_item_tokens($store_item['item_name']);
                    foreach ($bar_rows as $br) {
                        if (!empty(array_intersect($st_toks, kc_staff_ai_item_tokens($br['name'])))) {
                            $bar_best = $br;
                            break;
                        }
                    }
                    if ($bar_best) {
                        $mult = kc_staff_ai_bar_units_per_store_unit($store_item['unit'], $store_item['item_name']);
                        $add_int = max(1, intval(round($pull * $mult)));
                        $wpdb->query($wpdb->prepare(
                            "UPDATE $t_bar SET new_stock = new_stock + %d, current_stock = current_stock + %d WHERE id = %d",
                            $add_int, $add_int, $bar_best['id']
                        ));
                        $undo_payload['bar_id']    = intval($bar_best['id']);
                        $undo_payload['bar_added'] = $add_int;
                        $unit_note = ($mult > 1) ? " (+{$add_int} units @ {$mult}/{$store_item['unit']})" : " (+{$add_int})";
                        $credited_msg = " + Restocked **{$bar_best['name']}** at Bar{$unit_note}";
                    }
                }
            } else {
                $t_raw = $wpdb->prefix . 'kc_kitchen_raw_stocks';
                if (kc_staff_ai_table_exists($t_raw)) {
                    $raw_rows = $wpdb->get_results("SELECT * FROM $t_raw WHERE is_active = 1", ARRAY_A);
                    $raw_best = null;
                    $st_toks  = kc_staff_ai_item_tokens($store_item['item_name']);
                    foreach ($raw_rows as $rr) {
                        if (!empty(array_intersect($st_toks, kc_staff_ai_item_tokens($rr['name'])))) {
                            $raw_best = $rr;
                            break;
                        }
                    }
                    if ($raw_best) {
                        $prev_k = floatval($raw_best['current_qty']);
                        $new_k  = $prev_k + $pull;
                        $wpdb->update($t_raw, array(
                            'current_qty'     => $new_k,
                            'last_updated_by' => $staff_name ?: 'Cameo AI',
                            'updated_at'      => current_time('mysql'),
                        ), array('id' => $raw_best['id']));
                        $undo_payload['raw_id']       = intval($raw_best['id']);
                        $undo_payload['raw_prev_qty'] = $prev_k;
                        $credited_msg = " + Restocked **{$raw_best['name']}** at Kitchen (now {$new_k} {$raw_best['unit']})";
                    }
                }
            }

            $undo_token = kc_staff_ai_record_undo($department, 'store_pull_to_dept', $undo_payload);
            return array(
                'reply'      => "🚀 Pulled **{$pull} {$store_item['unit']} {$store_item['item_name']}** from Store → **{$dept_label}**!{$credited_msg}\nStore left: **{$new_st_qty} {$store_item['unit']}**.",
                'undo_token' => $undo_token,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => "Store → {$dept_label} ✓",
            );

        // -----------------------------------------------------------------
        // RECEPTION: CHECK-IN / BOOKING
        // -----------------------------------------------------------------
        case 'reception_checkin':
            $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
            $table_rooms    = $wpdb->prefix . 'kc_hotel_rooms';

            $guest_name     = sanitize_text_field($params['guest_name'] ?? '') ?: 'Walk-in Guest';
            $guest_phone    = sanitize_text_field($params['guest_phone'] ?? '');
            $guest_email    = sanitize_email($params['guest_email'] ?? '');
            $guest_address  = sanitize_textarea_field($params['guest_address'] ?? '');
            $room_number    = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $room_type_in   = sanitize_text_field($params['room_type'] ?? '');
            $nights         = max(1, intval($params['nights'] ?? 1));
            $amount_paid    = max(0.0, floatval($params['amount_paid'] ?? 0));
            $payment_method = sanitize_text_field($params['payment_method'] ?? 'cash');
            $booking_status = in_array(($params['booking_status'] ?? 'checked_in'), array('checked_in', 'reserved'), true) ? $params['booking_status'] : 'checked_in';
            $notes          = sanitize_textarea_field($params['notes'] ?? 'Booked via Cameo AI');

            $inventory    = function_exists('kc_hotel_get_room_inventory') ? kc_hotel_get_room_inventory() : array();
            $matched_room = null;

            if ($room_number !== '') {
                foreach ($inventory as $r) {
                    if (strcasecmp($r['number'], $room_number) === 0) { $matched_room = $r; $room_number = $r['number']; break; }
                }
            }
            if (!$matched_room && $room_type_in !== '') {
                $dash = function_exists('kc_hotel_get_dashboard_data') ? kc_hotel_get_dashboard_data() : array();
                foreach (($dash['rooms'] ?? array()) as $dr) {
                    if ($dr['status'] === 'available' && stripos($dr['type'], $room_type_in) !== false) { $matched_room = $dr; $room_number = $dr['number']; break; }
                }
            }
            if (!$matched_room && $room_number !== '') {
                $r_type   = $room_type_in !== '' ? $room_type_in : 'Love Night Room';
                $r_branch = (strpos($room_number, 'A-') === 0) ? 'The Annex' : 'Main Hotel';
                $r_rate   = ($amount_paid > 0 && $nights > 0) ? round($amount_paid / $nights, 2) : 45000.00;
                $wpdb->insert($table_rooms, array(
                    'room_number' => $room_number, 'room_type' => $r_type, 'branch' => $r_branch, 'rate' => $r_rate,
                    'features' => 'King Bed, AC, Ensuite Bath, Satellite TV, Wi-Fi', 'status' => 'available',
                    'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql'),
                ));
                $matched_room = array('number' => $room_number, 'type' => $r_type, 'branch' => $r_branch, 'rate' => $r_rate);
            }
            if (!$matched_room) {
                $dash = function_exists('kc_hotel_get_dashboard_data') ? kc_hotel_get_dashboard_data() : array();
                foreach (($dash['rooms'] ?? array()) as $dr) {
                    if ($dr['status'] === 'available') { $matched_room = $dr; $room_number = $dr['number']; break; }
                }
            }
            if (!$matched_room) {
                return array('reply' => 'Full house! No free room found — drop a room number like `"Check in Emeka room 401 45k cash"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $rate_per_night = floatval($matched_room['rate'] ?? 45000);
            $total_amount   = $rate_per_night * $nights;
            $balance_due    = max(0.0, $total_amount - $amount_paid);
            $payment_status = ($amount_paid >= $total_amount && $total_amount > 0) ? 'paid' : ($amount_paid > 0 ? 'partial' : 'pending');
            $check_in       = $today;
            $check_out      = date('Y-m-d', strtotime("+{$nights} day", strtotime($check_in)));
            $booking_ref    = 'KC-' . date('y') . '-' . strtoupper(wp_generate_password(5, false, false));

            $inserted = $wpdb->insert($table_bookings, array(
                'booking_ref' => $booking_ref, 'guest_name' => $guest_name, 'guest_phone' => $guest_phone,
                'guest_email' => $guest_email, 'guest_id_number' => '', 'guest_address' => $guest_address,
                'room_number' => $room_number, 'room_type' => $matched_room['type'] ?? 'Standard Room',
                'branch' => $matched_room['branch'] ?? 'Main Hotel', 'check_in' => $check_in, 'check_out' => $check_out,
                'nights' => $nights, 'rate_per_night' => $rate_per_night, 'total_amount' => $total_amount,
                'amount_paid' => $amount_paid, 'balance_due' => $balance_due, 'payment_status' => $payment_status,
                'payment_method' => $payment_method, 'payment_reference' => 'Cameo AI Desk',
                'booking_status' => $booking_status, 'notes' => $notes, 'receptionist_name' => $staff_name ?: 'Front Desk Staff',
            ));

            if (!$inserted) {
                return array('reply' => 'DB hiccup — tap again to save!', 'refresh' => false, 'mood' => 'idle');
            }

            $booking_id = intval($wpdb->insert_id ?? 0);
            $prev_rstat = $wpdb->get_var($wpdb->prepare("SELECT status FROM $table_rooms WHERE room_number = %s LIMIT 1", $room_number)) ?: 'available';
            $wpdb->update($table_rooms, array('status' => ($booking_status === 'checked_in' ? 'occupied' : 'reserved')), array('room_number' => $room_number));

            $undo_token = kc_staff_ai_record_undo($department, 'reception_checkin', array(
                'booking_id'       => $booking_id,
                'room_number'      => $room_number,
                'guest_name'       => $guest_name,
                'prev_room_status' => $prev_rstat,
            ));

            $links = array();
            if ($guest_phone !== '') {
                $wa_text = "Kelvin Cameo Resort Hotel Receipt\nRef: {$booking_ref}\nGuest: {$guest_name}\nRoom: {$room_number} ({$nights} night(s))\nCheck-in: {$check_in} | Check-out: {$check_out}\nTotal: NGN " . number_format($total_amount) . "\nPaid: NGN " . number_format($amount_paid) . " (" . strtoupper($payment_method) . ")\nBalance: NGN " . number_format($balance_due) . "\nThank you for staying with us!";
                $wa_url  = kc_staff_ai_whatsapp_receipt_url($guest_phone, $wa_text);
                if ($wa_url !== '') {
                    $links[] = array('label' => '📲 WhatsApp Receipt', 'url' => $wa_url);
                }
            }

            $verb = ($booking_status === 'checked_in') ? 'Checked in' : 'Reserved';
            return array(
                'reply'      => "Boom! 🛏️ {$verb} **{$guest_name}** → **Room {$room_number}** ({$nights}n) • `{$booking_ref}`\n₦" . number_format($amount_paid) . " paid (" . strtoupper($payment_method) . ") • Bal: **₦" . number_format($balance_due) . "**",
                'undo_token' => $undo_token,
                'links'      => $links,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => "Room {$room_number} • {$booking_ref}",
            );

        // -----------------------------------------------------------------
        // RECEPTION: RECORD PAST / BACKDATED BOOKING (FOR POLICE / SBI / DSS)
        // -----------------------------------------------------------------
        case 'reception_record_past_booking':
            $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
            $guest_name     = sanitize_text_field($params['guest_name'] ?? '');
            if ($guest_name === '') {
                return array('reply' => 'Drop the guest name! e.g. `"Record past booking Emeka Obi room 401 Dec 24 to Dec 26"`', 'refresh' => false, 'mood' => 'idle');
            }
            $guest_phone    = sanitize_text_field($params['guest_phone'] ?? '');
            $guest_email    = sanitize_email($params['guest_email'] ?? '');
            $guest_address  = sanitize_textarea_field($params['guest_address'] ?? '');
            $room_number    = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $check_in       = sanitize_text_field($params['check_in'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_in)) {
                $check_in = date('Y-m-d', strtotime('-1 day', strtotime($today)));
            }
            $nights    = max(1, intval($params['nights'] ?? 1));
            $check_out = sanitize_text_field($params['check_out'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_out) || strtotime($check_out) <= strtotime($check_in)) {
                $check_out = date('Y-m-d', strtotime("+{$nights} day", strtotime($check_in)));
            } else {
                $nights = max(1, intval(round((strtotime($check_out) - strtotime($check_in)) / 86400)));
            }

            $amount_paid    = max(0.0, floatval($params['amount_paid'] ?? 0));
            $payment_method = sanitize_text_field($params['payment_method'] ?? 'cash');

            // Look up room metadata if provided (NEVER modifies live room status!)
            $room_type = 'Standard Room';
            $branch    = (strpos($room_number, 'A-') === 0) ? 'The Annex' : 'Main Hotel';
            $rate      = 0.0;
            if ($room_number !== '' && function_exists('kc_hotel_get_room_inventory')) {
                foreach (kc_hotel_get_room_inventory() as $r) {
                    if (strcasecmp($r['number'], $room_number) === 0) {
                        $room_number = $r['number'];
                        $room_type   = $r['type'] ?? $room_type;
                        $branch      = $r['branch'] ?? $branch;
                        $rate        = floatval($r['rate'] ?? 0);
                        break;
                    }
                }
            }
            if ($room_number === '') {
                $room_number = 'Past Stay';
            }

            // Avoid inflating today's shift or creating fake debts on DSS-only entries
            $total_amount   = ($amount_paid > 0) ? $amount_paid : 0.0;
            $rate_per_night = ($amount_paid > 0) ? round($amount_paid / $nights, 2) : $rate;
            $created_ts     = $check_in . ' 12:00:00';
            if ($created_ts < '2026-09-27 00:00:00') {
                $created_ts = '2026-09-27 12:00:00';
            }

            $booking_ref = 'KC-DSS-' . strtoupper(wp_generate_password(5, false, false));
            $notes       = sanitize_textarea_field($params['notes'] ?? 'Historical DSS / Past Stay Entry (Logged via Cameo AI)');

            $inserted = $wpdb->insert($table_bookings, array(
                'booking_ref'       => $booking_ref,
                'guest_name'        => $guest_name,
                'guest_phone'       => $guest_phone,
                'guest_email'       => $guest_email,
                'guest_id_number'   => '',
                'guest_address'     => $guest_address,
                'room_number'       => $room_number,
                'room_type'         => $room_type,
                'branch'            => $branch,
                'check_in'          => $check_in,
                'check_out'         => $check_out,
                'nights'            => $nights,
                'rate_per_night'    => $rate_per_night,
                'total_amount'      => $total_amount,
                'amount_paid'       => $amount_paid,
                'balance_due'       => 0.0,
                'payment_status'    => 'paid',
                'payment_method'    => $payment_method,
                'payment_reference' => 'Cameo AI Past/DSS Entry',
                'booking_status'    => 'checked_out',
                'notes'             => $notes,
                'receptionist_name' => $staff_name ?: 'Front Desk Staff',
                'created_at'        => $created_ts,
            ));

            if (!$inserted) {
                return array('reply' => 'DB hiccup saving past booking — try again!', 'refresh' => false, 'mood' => 'idle');
            }

            $booking_id = intval($wpdb->insert_id ?? 0);
            $undo_token = kc_staff_ai_record_undo($department, 'reception_record_past_booking', array(
                'booking_id' => $booking_id,
                'guest_name' => $guest_name,
                'check_in'   => $check_in,
                'check_out'  => $check_out,
            ));

            $pay_note  = ($amount_paid > 0) ? (" • ₦" . number_format($amount_paid) . " (" . strtoupper($payment_method) . ")") : '';
            $addr_note = ($guest_address !== '') ? (" • 📍 {$guest_address}") : '';
            return array(
                'reply'      => "📋 Logged past stay for **DSS/SBI**: **{$guest_name}** • Room **{$room_number}** ({$check_in} → {$check_out}, {$nights}n){$pay_note}{$addr_note}\n`{$booking_ref}` • Live room untouched • Ready in **Police / DSS Report**!",
                'undo_token' => $undo_token,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => "DSS Past Stay • {$check_in}",
            );

        // -----------------------------------------------------------------
        // RECEPTION: CHECK-OUT
        // -----------------------------------------------------------------
        case 'reception_checkout':
            $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
            $table_rooms    = $wpdb->prefix . 'kc_hotel_rooms';
            $room_num       = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $guest_name     = trim(sanitize_text_field($params['guest_name'] ?? ''));

            $booking = null;
            if ($room_num !== '') {
                $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE UPPER(room_number) = %s AND booking_status IN ('checked_in','reserved') ORDER BY id DESC LIMIT 1", $room_num), ARRAY_A);
            } elseif ($guest_name !== '') {
                $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE guest_name LIKE %s AND booking_status IN ('checked_in','reserved') ORDER BY id DESC LIMIT 1", '%' . $wpdb->esc_like($guest_name) . '%'), ARRAY_A);
            }

            if (!$booking) {
                return array('reply' => 'No active guest found there. Try `"Check out room 401"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $prev_rstat = $wpdb->get_var($wpdb->prepare("SELECT status FROM $table_rooms WHERE room_number = %s LIMIT 1", $booking['room_number'])) ?: 'occupied';
            $wpdb->update($table_bookings, array('booking_status' => 'checked_out', 'updated_at' => current_time('mysql')), array('id' => $booking['id']));
            $wpdb->update($table_rooms, array('status' => 'available'), array('room_number' => $booking['room_number']));

            $undo_token = kc_staff_ai_record_undo($department, 'reception_checkout', array(
                'booking_id'          => intval($booking['id']),
                'room_number'         => $booking['room_number'],
                'guest_name'          => $booking['guest_name'],
                'prev_booking_status' => $booking['booking_status'],
                'prev_room_status'    => $prev_rstat,
            ));

            $bal_note = floatval($booking['balance_due']) > 0 ? "\n⚠️ Heads up: still owes **₦" . number_format($booking['balance_due']) . "**!" : ' • Balance cleared 💚';
            return array(
                'reply'      => "🚪 **Room {$booking['room_number']}** cleared! **{$booking['guest_name']}** checked out{$bal_note}",
                'undo_token' => $undo_token,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => "Room {$booking['room_number']} Free",
            );

        // -----------------------------------------------------------------
        // RECEPTION: EXTEND STAY
        // -----------------------------------------------------------------
        case 'reception_extend_stay':
            $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
            $room_num       = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $guest_name     = trim(sanitize_text_field($params['guest_name'] ?? ''));
            $extra_nights   = max(1, intval($params['extra_nights'] ?? 1));

            $booking = null;
            if ($room_num !== '') {
                $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE UPPER(room_number) = %s AND booking_status IN ('checked_in','reserved') ORDER BY id DESC LIMIT 1", $room_num), ARRAY_A);
            } elseif ($guest_name !== '') {
                $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE guest_name LIKE %s AND booking_status IN ('checked_in','reserved') ORDER BY id DESC LIMIT 1", '%' . $wpdb->esc_like($guest_name) . '%'), ARRAY_A);
            }

            if (!$booking) {
                return array('reply' => 'No active stay found there — try `"Extend room 401 by 2 nights"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $new_nights  = intval($booking['nights']) + $extra_nights;
            $base_out    = !empty($booking['check_out']) ? $booking['check_out'] : $today;
            $new_out     = date('Y-m-d', strtotime("+{$extra_nights} day", strtotime($base_out)));
            $rate        = floatval($booking['rate_per_night']);
            $extra_cost  = $rate * $extra_nights;
            $new_total   = floatval($booking['total_amount']) + $extra_cost;
            $paid        = floatval($booking['amount_paid']);
            $new_bal     = max(0.0, $new_total - $paid);
            $pay_status  = ($new_bal <= 0) ? 'paid' : ($paid > 0 ? 'partial' : 'pending');

            $wpdb->update($table_bookings, array(
                'nights'         => $new_nights,
                'check_out'      => $new_out,
                'total_amount'   => $new_total,
                'balance_due'    => $new_bal,
                'payment_status' => $pay_status,
                'updated_at'     => current_time('mysql'),
            ), array('id' => $booking['id']));

            $undo_token = kc_staff_ai_record_undo($department, 'reception_extend_stay', array(
                'booking_id'     => intval($booking['id']),
                'room_number'    => $booking['room_number'],
                'nights'         => intval($booking['nights']),
                'check_out'      => $booking['check_out'],
                'total_amount'   => floatval($booking['total_amount']),
                'balance_due'    => floatval($booking['balance_due']),
                'payment_status' => $booking['payment_status'],
            ));

            return array(
                'reply'      => "📅 Extended **Room {$booking['room_number']}** ({$booking['guest_name']}) by **+{$extra_nights} night(s)** → checkout **{$new_out}**.\nAdded ₦" . number_format($extra_cost) . " • New Bal: **₦" . number_format($new_bal) . "**",
                'undo_token' => $undo_token,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => "+{$extra_nights}n • Room {$booking['room_number']}",
            );

        // -----------------------------------------------------------------
        // RECEPTION: SWAP / MOVE ROOM
        // -----------------------------------------------------------------
        case 'reception_swap_room':
            $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
            $table_rooms    = $wpdb->prefix . 'kc_hotel_rooms';
            $from_room      = strtoupper(trim(sanitize_text_field($params['from_room'] ?? '')));
            $to_room        = strtoupper(trim(sanitize_text_field($params['to_room'] ?? '')));

            if ($from_room === '' || $to_room === '' || $from_room === $to_room) {
                return array('reply' => 'Give me both rooms — e.g. `"Move room 401 to room 405"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE UPPER(room_number) = %s AND booking_status IN ('checked_in','reserved') ORDER BY id DESC LIMIT 1", $from_room), ARRAY_A);
            if (!$booking) {
                return array('reply' => "No active guest in **Room {$from_room}** to move.", 'refresh' => false, 'mood' => 'idle');
            }

            $target = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_rooms WHERE UPPER(room_number) = %s LIMIT 1", $to_room), ARRAY_A);
            if ($target && $target['status'] === 'occupied') {
                return array('reply' => "⚠️ **Room {$to_room}** is already occupied! Pick a free room.", 'refresh' => false, 'mood' => 'idle');
            }

            $from_prev  = $wpdb->get_var($wpdb->prepare("SELECT status FROM $table_rooms WHERE room_number = %s LIMIT 1", $booking['room_number'])) ?: 'occupied';
            $to_prev    = $target ? $target['status'] : 'available';
            $new_type   = $target ? $target['room_type'] : $booking['room_type'];
            $new_branch = $target ? $target['branch'] : $booking['branch'];
            $new_status = ($booking['booking_status'] === 'checked_in') ? 'occupied' : 'reserved';

            $wpdb->update($table_bookings, array(
                'room_number' => $target ? $target['room_number'] : $to_room,
                'room_type'   => $new_type,
                'branch'      => $new_branch,
                'updated_at'  => current_time('mysql'),
            ), array('id' => $booking['id']));

            $wpdb->update($table_rooms, array('status' => 'available'), array('room_number' => $booking['room_number']));
            if ($target) {
                $wpdb->update($table_rooms, array('status' => $new_status), array('id' => $target['id']));
            }

            $undo_token = kc_staff_ai_record_undo($department, 'reception_swap_room', array(
                'booking_id'       => intval($booking['id']),
                'from_room'        => $booking['room_number'],
                'to_room'          => $target ? $target['room_number'] : $to_room,
                'prev_room_type'   => $booking['room_type'],
                'prev_branch'      => $booking['branch'],
                'from_prev_status' => $from_prev,
                'to_prev_status'   => $to_prev,
            ));

            return array(
                'reply'      => "🔀 Moved **{$booking['guest_name']}** from **Room {$booking['room_number']}** → **Room {$to_room}**! Old room is now free.",
                'undo_token' => $undo_token,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => "{$booking['room_number']} → {$to_room}",
            );

        // -----------------------------------------------------------------
        // RECEPTION: RECORD PAYMENT (+ WHATSAPP RECEIPT & UNDO)
        // -----------------------------------------------------------------
        case 'reception_record_payment':
            $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
            $room_num       = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $ref            = strtoupper(trim(sanitize_text_field($params['booking_ref'] ?? '')));
            $guest_name     = trim(sanitize_text_field($params['guest_name'] ?? ''));
            $amount         = floatval($params['amount'] ?? 0);
            $method         = sanitize_text_field($params['payment_method'] ?? 'cash');

            $booking = null;
            if ($ref !== '') {
                $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE UPPER(booking_ref) = %s LIMIT 1", $ref), ARRAY_A);
            } elseif ($room_num !== '') {
                $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE UPPER(room_number) = %s ORDER BY id DESC LIMIT 1", $room_num), ARRAY_A);
            } elseif ($guest_name !== '') {
                $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE guest_name LIKE %s ORDER BY id DESC LIMIT 1", '%' . $wpdb->esc_like($guest_name) . '%'), ARRAY_A);
            }

            if (!$booking) {
                return array('reply' => 'Which room or ref? Try `"Record payment 50k pos room 401"`.', 'refresh' => false, 'mood' => 'idle');
            }
            if ($amount <= 0) $amount = floatval($booking['balance_due']);
            if ($amount <= 0) {
                return array('reply' => "All paid up! **Room {$booking['room_number']}** owes ₦0 💚", 'refresh' => false, 'mood' => 'success');
            }

            $new_paid = floatval($booking['amount_paid']) + $amount;
            $new_bal  = max(0.0, floatval($booking['total_amount']) - $new_paid);
            $p_status = ($new_bal <= 0) ? 'paid' : 'partial';

            $wpdb->update($table_bookings, array(
                'amount_paid' => $new_paid, 'balance_due' => $new_bal, 'payment_status' => $p_status,
                'payment_method' => $method, 'updated_at' => current_time('mysql'),
            ), array('id' => $booking['id']));

            $undo_token = kc_staff_ai_record_undo($department, 'reception_record_payment', array(
                'booking_id'     => intval($booking['id']),
                'room_number'    => $booking['room_number'],
                'amount_paid'    => floatval($booking['amount_paid']),
                'balance_due'    => floatval($booking['balance_due']),
                'payment_status' => $booking['payment_status'],
                'payment_method' => $booking['payment_method'],
            ));

            $links = array();
            if (!empty($booking['guest_phone'])) {
                $wa_text = "Kelvin Cameo Resort Hotel Payment Receipt\nRef: {$booking['booking_ref']}\nGuest: {$booking['guest_name']} (Room {$booking['room_number']})\nReceived: NGN " . number_format($amount) . " (" . strtoupper($method) . ")\nTotal Paid: NGN " . number_format($new_paid) . "\nBalance Due: NGN " . number_format($new_bal) . "\nThank you!";
                $wa_url  = kc_staff_ai_whatsapp_receipt_url($booking['guest_phone'], $wa_text);
                if ($wa_url !== '') {
                    $links[] = array('label' => '📲 WhatsApp Receipt', 'url' => $wa_url);
                }
            }

            return array(
                'reply'      => "💸 Cash in! **₦" . number_format($amount) . "** (" . strtoupper($method) . ") logged for **Room {$booking['room_number']}** ({$booking['guest_name']}).\nBalance left: **₦" . number_format($new_bal) . "**",
                'undo_token' => $undo_token,
                'links'      => $links,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => '+₦' . number_format($amount),
            );

        // -----------------------------------------------------------------
        // RECEPTION: 1-TAP PENDING TRANSFER VERIFICATION
        // -----------------------------------------------------------------
        case 'reception_verify_transfer':
            $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
            $room_num       = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $ref            = strtoupper(trim(sanitize_text_field($params['booking_ref'] ?? '')));
            $guest_name     = trim(sanitize_text_field($params['guest_name'] ?? ''));

            $booking = null;
            if ($ref !== '') {
                $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE UPPER(booking_ref) = %s LIMIT 1", $ref), ARRAY_A);
            } elseif ($room_num !== '') {
                $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE UPPER(room_number) = %s AND transfer_verified = 0 ORDER BY id DESC LIMIT 1", $room_num), ARRAY_A);
            } elseif ($guest_name !== '') {
                $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_bookings WHERE guest_name LIKE %s AND transfer_verified = 0 ORDER BY id DESC LIMIT 1", '%' . $wpdb->esc_like($guest_name) . '%'), ARRAY_A);
            } else {
                $booking = $wpdb->get_row("SELECT * FROM $table_bookings WHERE transfer_claimed = 1 AND transfer_verified = 0 ORDER BY id DESC LIMIT 1", ARRAY_A);
            }

            if (!$booking) {
                return array('reply' => 'No unverified transfer found for that room/ref! ✅', 'refresh' => false, 'mood' => 'idle');
            }

            $new_paid = max(floatval($booking['amount_paid']), floatval($booking['total_amount']));
            $wpdb->update($table_bookings, array(
                'transfer_verified' => 1,
                'payment_status'    => 'paid',
                'amount_paid'       => $new_paid,
                'balance_due'       => 0.0,
                'updated_at'        => current_time('mysql'),
            ), array('id' => $booking['id']));

            $undo_token = kc_staff_ai_record_undo($department, 'reception_verify_transfer', array(
                'booking_id'        => intval($booking['id']),
                'room_number'       => $booking['room_number'],
                'transfer_verified' => intval($booking['transfer_verified']),
                'payment_status'    => $booking['payment_status'],
                'payment_method'    => $booking['payment_method'],
                'amount_paid'       => floatval($booking['amount_paid']),
                'balance_due'       => floatval($booking['balance_due']),
            ));

            return array(
                'reply'      => "✅ Transfer verified! **Room {$booking['room_number']}** ({$booking['guest_name']}) marked **PAID** (₦" . number_format($new_paid) . ") • Bal ₦0.",
                'undo_token' => $undo_token,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => 'Transfer Verified ✓',
            );

        // -----------------------------------------------------------------
        // RECEPTION: REPEAT-GUEST LOOKUP
        // -----------------------------------------------------------------
        case 'reception_guest_lookup':
            $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
            $q              = trim(sanitize_text_field($params['query'] ?? ''));
            if ($q === '') {
                return array('reply' => 'Drop a name or phone — e.g. `"Find guest Emeka"` or `"History for 0803..."`.', 'refresh' => false, 'mood' => 'idle');
            }
            $like = '%' . $wpdb->esc_like($q) . '%';
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table_bookings WHERE (guest_name LIKE %s OR guest_phone LIKE %s) AND booking_status != 'cancelled' ORDER BY id DESC LIMIT 20",
                $like, $like
            ), ARRAY_A);
            if (empty($rows)) {
                return array('reply' => "No guest history found for **{$q}** yet.", 'refresh' => false, 'mood' => 'idle');
            }
            $visits     = count($rows);
            $total_paid = 0.0;
            $total_bal  = 0.0;
            foreach ($rows as $r) {
                $total_paid += floatval($r['amount_paid']);
                $total_bal  += floatval($r['balance_due']);
            }
            $latest = $rows[0];
            $vip    = ($visits >= 3) ? ' 🌟 VIP Repeat' : '';
            $bal_s  = ($total_bal > 0) ? (" • ⚠️ Owes **₦" . number_format($total_bal) . "**") : ' • Zero debt 💚';
            $phone  = !empty($latest['guest_phone']) ? " ({$latest['guest_phone']})" : '';
            return array(
                'reply'   => "👤 **{$latest['guest_name']}**{$phone}{$vip}\n**{$visits} stay(s)** • Total paid: **₦" . number_format($total_paid) . "**{$bal_s}\nLast room: **{$latest['room_number']}** ({$latest['check_in']} • " . strtoupper($latest['booking_status']) . ")",
                'refresh' => false,
                'mood'    => 'success',
                'badge'   => "{$visits} Visit(s)",
            );

        // -----------------------------------------------------------------
        // RECEPTION: ROOM STATUS
        // -----------------------------------------------------------------
        case 'reception_room_status':
            $table_rooms = $wpdb->prefix . 'kc_hotel_rooms';
            $room_num    = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $status      = sanitize_key($params['status'] ?? 'available');
            if (!in_array($status, array('available', 'cleaning', 'maintenance', 'occupied', 'reserved'), true)) $status = 'available';
            if ($room_num === '') {
                return array('reply' => 'Drop the room number — e.g. `"Mark room 403 cleaning"`.', 'refresh' => false, 'mood' => 'idle');
            }
            $prev_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM $table_rooms WHERE room_number = %s LIMIT 1", $room_num)) ?: 'available';
            $wpdb->update($table_rooms, array('status' => $status, 'updated_at' => current_time('mysql')), array('room_number' => $room_num));
            $undo_token = kc_staff_ai_record_undo($department, 'reception_room_status', array(
                'room_number' => $room_num,
                'prev_status' => $prev_status,
            ));
            return array(
                'reply'      => "✨ **Room {$room_num}** → **" . ucfirst($status) . "**!",
                'undo_token' => $undo_token,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => "Room {$room_num} • " . ucfirst($status),
            );

        // -----------------------------------------------------------------
        // RECEPTION: ROOM PRICE
        // -----------------------------------------------------------------
        case 'reception_update_price':
            $table_rooms = $wpdb->prefix . 'kc_hotel_rooms';
            $room_num    = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $room_type   = sanitize_text_field($params['room_type'] ?? '');
            $rate        = floatval($params['rate'] ?? 0);
            $apply_all   = !empty($params['apply_to_all']);

            if ($rate <= 0) {
                return array('reply' => 'Tell me the price — e.g. `"Set room 401 price to 50k"`.', 'refresh' => false, 'mood' => 'idle');
            }
            if ($apply_all && $room_type !== '') {
                $wpdb->update($table_rooms, array('rate' => $rate), array('room_type' => $room_type));
                return array('reply' => "🏷️ All **{$room_type}** rooms now **₦" . number_format($rate) . "/night**!", 'refresh' => true, 'mood' => 'success', 'badge' => '₦' . number_format($rate));
            } elseif ($room_num !== '') {
                $wpdb->update($table_rooms, array('rate' => $rate), array('room_number' => $room_num));
                return array('reply' => "🏷️ **Room {$room_num}** now **₦" . number_format($rate) . "/night**!", 'refresh' => true, 'mood' => 'success', 'badge' => "Room {$room_num}");
            }
            return array('reply' => 'Which room or category should I reprice?', 'refresh' => false, 'mood' => 'idle');

        // -----------------------------------------------------------------
        // RECEPTION: LIVE QUERIES
        // -----------------------------------------------------------------
        case 'reception_query':
            $qtype = sanitize_key($params['query_type'] ?? 'today_summary');
            $dash  = function_exists('kc_hotel_get_dashboard_data') ? kc_hotel_get_dashboard_data() : null;
            if (!$dash) return array('reply' => 'Reception data offline.', 'refresh' => false, 'mood' => 'idle');

            if ($qtype === 'available_rooms') {
                $avail = array_values(array_filter($dash['rooms'], function ($r) { return $r['status'] === 'available'; }));
                if (empty($avail)) return array('reply' => '🔥 Sold out! 0 rooms free right now.', 'refresh' => false, 'mood' => 'success');
                $list = array_map(function ($r) { return "**{$r['number']}** ({$r['type']}, ₦" . number_format($r['rate']) . ")"; }, array_slice($avail, 0, 10));
                $more = count($avail) > 10 ? " + " . (count($avail) - 10) . " more" : '';
                return array('reply' => "🟢 **" . count($avail) . " Free Rooms:**\n• " . implode("\n• ", $list) . $more, 'refresh' => false, 'mood' => 'success');
            }
            if ($qtype === 'occupied_rooms') {
                $occ = array_values(array_filter($dash['rooms'], function ($r) { return $r['status'] === 'occupied'; }));
                if (empty($occ)) return array('reply' => 'Quiet floor — 0 rooms occupied right now.', 'refresh' => false, 'mood' => 'idle');
                $list = array_map(function ($r) {
                    $g = $r['active_booking']['guest_name'] ?? 'Guest';
                    $b = floatval($r['active_booking']['balance_due'] ?? 0);
                    return "**{$r['number']}** {$g}" . ($b > 0 ? " (Owes ₦" . number_format($b) . ")" : " ✓");
                }, array_slice($occ, 0, 10));
                return array('reply' => "🛏️ **" . count($occ) . " Occupied:**\n• " . implode("\n• ", $list), 'refresh' => false, 'mood' => 'success');
            }
            if ($qtype === 'unpaid_balances') {
                $unpaid = array_values(array_filter($dash['bookings'], function ($b) { return floatval($b['balance_due']) > 0 && $b['booking_status'] !== 'cancelled'; }));
                if (empty($unpaid)) return array('reply' => '🎉 Zero debts! Everyone is paid up.', 'refresh' => false, 'mood' => 'success');
                $tot = 0;
                $list = array();
                foreach (array_slice($unpaid, 0, 8) as $b) {
                    $bal = floatval($b['balance_due']);
                    $tot += $bal;
                    $list[] = "**Room {$b['room_number']}** ({$b['guest_name']}) — ₦" . number_format($bal);
                }
                return array('reply' => "💰 **" . count($unpaid) . " Owing (₦" . number_format($tot) . "):**\n• " . implode("\n• ", $list), 'refresh' => false, 'mood' => 'idle');
            }
            if ($qtype === 'pending_transfers') {
                $pt = $dash['pending_transfers'] ?? array();
                if (empty($pt)) return array('reply' => '✅ No unverified transfers waiting.', 'refresh' => false, 'mood' => 'success');
                $list    = array();
                $actions = array();
                foreach (array_slice($pt, 0, 6) as $t) {
                    $list[] = "**{$t['guest_name']}** (Rm {$t['room_number']}) — ₦" . number_format($t['amount_paid']);
                    $cmd    = !empty($t['booking_ref']) ? ("Verify transfer " . $t['booking_ref']) : ("Verify transfer room " . $t['room_number']);
                    $actions[] = array('label' => "✅ Verify Rm {$t['room_number']}", 'cmd' => $cmd);
                }
                return array('reply' => "🔔 **" . count($pt) . " Pending Transfer(s):**\n• " . implode("\n• ", $list), 'actions' => $actions, 'refresh' => false, 'mood' => 'idle');
            }
            if ($qtype === 'room_info') {
                $rn = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
                foreach ($dash['rooms'] as $r) {
                    if (strcasecmp($r['number'], $rn) === 0) {
                        $ab = $r['active_booking'] ?? null;
                        $out = "🏨 **Room {$r['number']}** — **" . strtoupper($r['status']) . "** (₦" . number_format($r['rate']) . "/n)";
                        if ($ab) $out .= "\nGuest: **{$ab['guest_name']}** • Paid ₦" . number_format($ab['amount_paid']) . " • Bal ₦" . number_format($ab['balance_due']);
                        return array('reply' => $out, 'refresh' => false, 'mood' => 'success');
                    }
                }
                return array('reply' => "Room **{$rn}** not in rack.", 'refresh' => false, 'mood' => 'idle');
            }

            $s = $dash['stats'];
            return array(
                'reply'   => "📊 **Reception Today:** {$s['occupancy_rate']}% full ({$s['occupied']} in / {$s['available']} free)\n💸 Today: **₦" . number_format($s['today_revenue']) . "** • Balances: **₦" . number_format($s['total_balance_due']) . "**",
                'refresh' => false,
                'mood'    => 'success',
            );

        // -----------------------------------------------------------------
        // SHIFT SUMMARY / HANDOVER (RECEPTION, BAR, KITCHEN)
        // -----------------------------------------------------------------
        case 'shift_summary':
            $sdept = sanitize_key($params['department'] ?? $department);
            if (!in_array($sdept, array('reception', 'bar', 'kitchen'), true)) {
                $sdept = 'reception';
            }
            $since = $today . ' 00:00:00';
            $shift_label = 'Today';

            if ($sdept === 'reception') {
                $t_sh = $wpdb->prefix . 'kc_hotel_shifts';
                if (kc_staff_ai_table_exists($t_sh)) {
                    $active = $wpdb->get_row("SELECT start_time, receptionist_name FROM $t_sh WHERE status = 'active' ORDER BY id DESC LIMIT 1", ARRAY_A);
                    if ($active && !empty($active['start_time'])) {
                        $since       = $active['start_time'];
                        $shift_label = 'Active Shift (' . ($active['receptionist_name'] ?: 'Front Desk') . ')';
                    }
                }
                $t_b = $wpdb->prefix . 'kc_hotel_bookings';
                $rows = kc_staff_ai_table_exists($t_b) ? $wpdb->get_results($wpdb->prepare(
                    "SELECT payment_method, COUNT(*) as cnt, COALESCE(SUM(amount_paid),0) as tot FROM $t_b WHERE created_at >= %s AND booking_status != 'cancelled' GROUP BY payment_method",
                    $since
                ), ARRAY_A) : array();
                $pos = 0; $cash = 0; $trf = 0; $other = 0; $cnt = 0;
                foreach ($rows as $r) {
                    $m = strtolower($r['payment_method']);
                    $v = floatval($r['tot']);
                    $cnt += intval($r['cnt']);
                    if ($m === 'pos') $pos += $v;
                    elseif ($m === 'cash') $cash += $v;
                    elseif ($m === 'transfer') $trf += $v;
                    else $other += $v;
                }
                $grand = $pos + $cash + $trf + $other;
                $extra = $other > 0 ? " • Other: ₦" . number_format($other) : '';
                return array(
                    'reply'   => "🧾 **Reception {$shift_label}:** **₦" . number_format($grand) . "** ({$cnt} bookings)\n💳 POS: **₦" . number_format($pos) . "** • 💵 Cash: **₦" . number_format($cash) . "** • 🏦 Transfer: **₦" . number_format($trf) . "**{$extra}",
                    'refresh' => false,
                    'mood'    => 'success',
                    'badge'   => 'Shift Summary',
                );
            }

            $is_bar = ($sdept === 'bar');
            $t_sh   = $wpdb->prefix . ($is_bar ? 'kc_bar_shifts' : 'kc_kitchen_shifts');
            $t_ord  = $wpdb->prefix . ($is_bar ? 'kc_bar_orders' : 'kc_kitchen_orders');
            $labelD = $is_bar ? 'Bar' : 'Kitchen';
            $iconD  = $is_bar ? '🍸' : '🍳';

            if (kc_staff_ai_table_exists($t_sh)) {
                $active = $wpdb->get_row("SELECT start_time, staff_name FROM $t_sh WHERE status = 'active' ORDER BY id DESC LIMIT 1", ARRAY_A);
                if ($active && !empty($active['start_time'])) {
                    $since       = $active['start_time'];
                    $shift_label = 'Active Shift (' . ($active['staff_name'] ?: $labelD) . ')';
                }
            }
            $rows = kc_staff_ai_table_exists($t_ord) ? $wpdb->get_results($wpdb->prepare(
                "SELECT payment_method, COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as tot FROM $t_ord WHERE created_at >= %s AND status = 'completed' GROUP BY payment_method",
                $since
            ), ARRAY_A) : array();
            $pos = 0; $cash = 0; $trf = 0; $room = 0; $cnt = 0;
            foreach ($rows as $r) {
                $m = strtolower($r['payment_method']);
                $v = floatval($r['tot']);
                $cnt += intval($r['cnt']);
                if ($m === 'pos') $pos += $v;
                elseif ($m === 'cash') $cash += $v;
                elseif ($m === 'transfer') $trf += $v;
                else $room += $v;
            }
            $grand = $pos + $cash + $trf + $room;
            $rm_s  = $room > 0 ? " • 🛏️ Room: **₦" . number_format($room) . "**" : '';
            return array(
                'reply'   => "{$iconD} **{$labelD} {$shift_label}:** **₦" . number_format($grand) . "** ({$cnt} orders)\n💳 POS: **₦" . number_format($pos) . "** • 💵 Cash: **₦" . number_format($cash) . "** • 🏦 Transfer: **₦" . number_format($trf) . "**{$rm_s}",
                'refresh' => false,
                'mood'    => 'success',
                'badge'   => "{$labelD} Shift",
            );

        // -----------------------------------------------------------------
        // BAR: CREATE ORDER + AUTO STORE RECOMMENDATION IF ITEM FINISHES!
        // -----------------------------------------------------------------
        case 'bar_create_order':
            $table_products = $wpdb->prefix . 'kc_bar_products';
            $table_orders   = $wpdb->prefix . 'kc_bar_orders';
            $req_items      = $params['items'] ?? array();
            $pay_method     = sanitize_text_field($params['payment_method'] ?? 'pos');
            $room_number    = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $customer_name  = sanitize_text_field($params['customer_name'] ?? 'Walk-in Guest');

            $all_products = $wpdb->get_results("SELECT * FROM $table_products WHERE is_active = 1", ARRAY_A);
            $order_items  = array();
            $total_qty    = 0;
            $total_amount = 0.0;

            foreach ($req_items as $ri) {
                $needle = strtolower(trim($ri['name'] ?? ''));
                $qty    = max(1, intval($ri['qty'] ?? 1));
                $found  = null;
                foreach ($all_products as $p) {
                    if (strtolower($p['name']) === $needle || stripos($p['name'], $needle) !== false) { $found = $p; break; }
                }
                if ($found) {
                    $sub = floatval($found['price']) * $qty;
                    $order_items[] = array(
                        'id' => intval($found['id']), 'name' => $found['name'], 'category' => $found['category'],
                        'price' => floatval($found['price']), 'qty' => $qty, 'subtotal' => $sub,
                        'new_stock' => max(0, intval($found['current_stock']) - $qty),
                    );
                    $total_qty    += $qty;
                    $total_amount += $sub;
                }
            }

            if (empty($order_items)) {
                return array('reply' => 'Didn’t catch that drink name — try `"Sell 2 Heineken pos"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $receipt_no = 'BAR-' . date('ymd') . '-' . strtoupper(wp_generate_password(4, false, false));
            $wpdb->insert($table_orders, array(
                'receipt_no' => $receipt_no, 'items_json' => wp_json_encode($order_items), 'total_items' => $total_qty,
                'total_amount' => $total_amount, 'payment_method' => $pay_method, 'staff_name' => $staff_name ?: 'Bar Staff',
                'customer_name' => $customer_name, 'table_number' => $room_number ? ('Room ' . $room_number) : 'Bar Counter',
                'room_number' => $room_number, 'status' => 'completed', 'created_at' => current_time('mysql'),
            ));
            $order_id = intval($wpdb->insert_id ?? 0);

            foreach ($order_items as $oi) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table_products SET current_stock = GREATEST(0, current_stock - %d), total_sold = total_sold + %d WHERE id = %d",
                    $oi['qty'], $oi['qty'], $oi['id']
                ));
            }

            $parts = array_map(function ($oi) { return "{$oi['qty']}× {$oi['name']}"; }, $order_items);
            $folio_note = '';
            $folio_prev = null;
            if ($pay_method === 'room' && $room_number !== '') {
                $synced = kc_staff_ai_sync_room_folio($room_number, $total_amount, 'Bar', $receipt_no, implode(', ', $parts));
                if ($synced) {
                    $folio_prev = $synced['prev'];
                    $folio_note = "\n🧾 Added to **Room {$synced['room_number']}** folio ({$synced['guest_name']} • Bal: **₦" . number_format($synced['new_balance']) . "**)";
                } else {
                    $folio_note = "\n⚠️ No checked-in guest in Room {$room_number} — folio not auto-linked.";
                }
            }

            $undo_token = kc_staff_ai_record_undo($department, 'bar_create_order', array(
                'order_id'   => $order_id,
                'receipt_no' => $receipt_no,
                'items'      => $order_items,
                'folio_prev' => $folio_prev,
            ));

            // Check if any sold item just finished/got low at Bar while Store STILL has it!
            $t_store     = $wpdb->prefix . 'kc_store_items';
            $store_items = kc_staff_ai_table_exists($t_store) ? $wpdb->get_results("SELECT * FROM $t_store WHERE is_active = 1 AND current_qty > 0", ARRAY_A) : array();
            $rec_notes   = array();
            $actions     = array();
            foreach ($order_items as $oi) {
                if ($oi['new_stock'] <= 3) {
                    $st = kc_staff_ai_find_store_match($oi['name'], $store_items);
                    if ($st) {
                        $tag = ($oi['new_stock'] <= 0) ? 'just FINISHED' : ("down to {$oi['new_stock']}");
                        $rec_notes[] = "⚡ **{$oi['name']}** {$tag} at Bar — Store has **{$st['current_qty']} {$st['unit']}**!";
                        $actions[]   = array('label' => "📦 Pull {$st['item_name']} → Bar", 'cmd' => "Pull 1 {$st['item_name']} from store to bar");
                    }
                }
            }

            $reply = "🍸 Sold! **" . implode(', ', $parts) . "** — **₦" . number_format($total_amount) . "** (" . strtoupper($pay_method) . ") `{$receipt_no}`{$folio_note}";
            if (!empty($rec_notes)) {
                $reply .= "\n" . implode("\n", $rec_notes);
            }

            return array(
                'reply'      => $reply,
                'actions'    => $actions,
                'undo_token' => $undo_token,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => '₦' . number_format($total_amount),
            );

        // -----------------------------------------------------------------
        // BAR: UPDATE STOCK / BREAKAGE + STORE RECOMMENDATION
        // -----------------------------------------------------------------
        case 'bar_update_stock':
            $table_products = $wpdb->prefix . 'kc_bar_products';
            $all_products   = $wpdb->get_results("SELECT * FROM $table_products WHERE is_active = 1", ARRAY_A);
            $matched        = kc_staff_ai_match_catalog_items($params['item_name'] ?? '', $all_products, 'name');
            $qty            = max(1, intval($params['qty'] ?? 1));
            $mode           = ($params['mode'] ?? 'add') === 'breakage' ? 'breakage' : 'add';

            if (empty($matched)) {
                return array('reply' => 'Which drink? Try `"Restock 24 Heineken"` or `"Log 2 broken Star"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $prod = $matched[0]['row'];
            if ($matched[0]['qty'] > 1) $qty = intval($matched[0]['qty']);

            if ($mode === 'breakage') {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table_products SET current_stock = GREATEST(0, current_stock - %d), breakage = breakage + %d WHERE id = %d",
                    $qty, $qty, $prod['id']
                ));
                $new_qty = max(0, intval($prod['current_stock']) - $qty);
                $reply   = "💔 Logged **{$qty} broken {$prod['name']}** ({$new_qty} left).";
                $actions = array();
                if ($new_qty <= 3) {
                    $t_store = $wpdb->prefix . 'kc_store_items';
                    $st_all  = kc_staff_ai_table_exists($t_store) ? $wpdb->get_results("SELECT * FROM $t_store WHERE is_active = 1 AND current_qty > 0", ARRAY_A) : array();
                    $st      = kc_staff_ai_find_store_match($prod['name'], $st_all);
                    if ($st) {
                        $reply .= "\n⚡ Store still has **{$st['current_qty']} {$st['unit']} {$st['item_name']}**!";
                        $actions[] = array('label' => "📦 Pull {$st['item_name']} → Bar", 'cmd' => "Pull 1 {$st['item_name']} from store to bar");
                    }
                }
                $undo_token = kc_staff_ai_record_undo($department, 'bar_update_stock', array(
                    'product_id' => intval($prod['id']), 'name' => $prod['name'], 'qty' => $qty, 'mode' => 'breakage',
                ));
                return array('reply' => $reply, 'actions' => $actions, 'undo_token' => $undo_token, 'refresh' => true, 'mood' => 'success', 'badge' => "-{$qty} Breakage");
            } else {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table_products SET new_stock = new_stock + %d, current_stock = current_stock + %d WHERE id = %d",
                    $qty, $qty, $prod['id']
                ));
                $new_qty    = intval($prod['current_stock']) + $qty;
                $undo_token = kc_staff_ai_record_undo($department, 'bar_update_stock', array(
                    'product_id' => intval($prod['id']), 'name' => $prod['name'], 'qty' => $qty, 'mode' => 'add',
                ));
                return array('reply' => "📦 Restocked **+{$qty} {$prod['name']}** — now **{$new_qty}** at Bar!", 'undo_token' => $undo_token, 'refresh' => true, 'mood' => 'success', 'badge' => "+{$qty} {$prod['name']}");
            }

        // -----------------------------------------------------------------
        // BAR: QUERIES (WITH AUTOMATIC STORE RECOMMENDATIONS!)
        // -----------------------------------------------------------------
        case 'bar_query':
            $table_products = $wpdb->prefix . 'kc_bar_products';
            $table_orders   = $wpdb->prefix . 'kc_bar_orders';
            $qtype          = sanitize_key($params['query_type'] ?? 'today_sales');

            if ($qtype === 'low_stock') {
                $low = $wpdb->get_results("SELECT name, current_stock FROM $table_products WHERE is_active = 1 AND current_stock <= 5 ORDER BY current_stock ASC LIMIT 12", ARRAY_A);
                if (empty($low)) return array('reply' => '🔥 Bar is loaded! Zero low-stock drinks.', 'refresh' => false, 'mood' => 'success');

                $t_store = $wpdb->prefix . 'kc_store_items';
                $st_all  = kc_staff_ai_table_exists($t_store) ? $wpdb->get_results("SELECT * FROM $t_store WHERE is_active = 1 AND current_qty > 0", ARRAY_A) : array();
                $lines   = array();
                $actions = array();
                foreach ($low as $r) {
                    $st = kc_staff_ai_find_store_match($r['name'], $st_all);
                    $tag = intval($r['current_stock']) <= 0 ? '🔴 OUT' : "🟡 {$r['current_stock']}";
                    if ($st) {
                        $lines[] = "{$tag} **{$r['name']}** → ⚡ **{$st['current_qty']} {$st['unit']} in Store!**";
                        $actions[] = array('label' => "📦 Pull {$st['item_name']} → Bar", 'cmd' => "Pull 1 {$st['item_name']} from store to bar");
                    } else {
                        $lines[] = "{$tag} **{$r['name']}**";
                    }
                }
                return array('reply' => "🍸 **Bar Low/Finished Drinks:**\n" . implode("\n", $lines), 'actions' => array_slice($actions, 0, 4), 'refresh' => false, 'mood' => 'idle');
            }

            if ($qtype === 'stock_check') {
                $all = $wpdb->get_results("SELECT * FROM $table_products WHERE is_active = 1", ARRAY_A);
                $m   = kc_staff_ai_match_catalog_items($params['item_name'] ?? '', $all, 'name');
                if (!empty($m)) {
                    $p = $m[0]['row'];
                    $reply = "🍾 **{$p['name']}**: **{$p['current_stock']}** left • ₦" . number_format($p['price']);
                    $actions = array();
                    if (intval($p['current_stock']) <= 5) {
                        $t_store = $wpdb->prefix . 'kc_store_items';
                        $st_all  = kc_staff_ai_table_exists($t_store) ? $wpdb->get_results("SELECT * FROM $t_store WHERE is_active = 1 AND current_qty > 0", ARRAY_A) : array();
                        $st      = kc_staff_ai_find_store_match($p['name'], $st_all);
                        if ($st) {
                            $reply .= "\n⚡ Store still has **{$st['current_qty']} {$st['unit']}**!";
                            $actions[] = array('label' => "📦 Pull {$st['item_name']} → Bar", 'cmd' => "Pull 1 {$st['item_name']} from store to bar");
                        }
                    }
                    return array('reply' => $reply, 'actions' => $actions, 'refresh' => false, 'mood' => 'success');
                }
            }

            if ($qtype === 'top_sellers') {
                $ords = $wpdb->get_results($wpdb->prepare("SELECT items_json FROM $table_orders WHERE DATE(created_at) = %s AND status = 'completed'", $today), ARRAY_A);
                $tally = array();
                foreach ($ords as $o) {
                    $its = json_decode($o['items_json'], true);
                    if (!is_array($its)) continue;
                    foreach ($its as $it) {
                        $nm = $it['name'] ?? 'Item';
                        if (!isset($tally[$nm])) $tally[$nm] = array('qty' => 0, 'rev' => 0.0);
                        $tally[$nm]['qty'] += intval($it['qty'] ?? 1);
                        $tally[$nm]['rev'] += floatval($it['subtotal'] ?? (floatval($it['price'] ?? 0) * intval($it['qty'] ?? 1)));
                    }
                }
                if (empty($tally)) return array('reply' => '🍸 No Bar sales logged yet today.', 'refresh' => false, 'mood' => 'idle');
                uasort($tally, function ($a, $b) { return $b['qty'] <=> $a['qty']; });
                $lines = array(); $i = 1;
                foreach (array_slice($tally, 0, 5, true) as $nm => $st) {
                    $lines[] = "{$i}. **{$nm}** — {$st['qty']} sold (₦" . number_format($st['rev']) . ")";
                    $i++;
                }
                return array('reply' => "🔥 **Bar Top Sellers Today:**\n" . implode("\n", $lines), 'refresh' => false, 'mood' => 'success', 'badge' => 'Top Drinks');
            }

            $sum = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as rev, COALESCE(SUM(total_items),0) as items FROM $table_orders WHERE DATE(created_at) = %s AND status = 'completed'", $today), ARRAY_A);
            return array('reply' => "🍸 **Bar Today:** **₦" . number_format(floatval($sum['rev'])) . "** (" . intval($sum['cnt']) . " orders • " . intval($sum['items']) . " drinks)", 'refresh' => false, 'mood' => 'success');

        // -----------------------------------------------------------------
        // KITCHEN: CREATE ORDER + AUTO STORE RECOMMENDATION
        // -----------------------------------------------------------------
        case 'kitchen_create_order':
            $table_products = $wpdb->prefix . 'kc_kitchen_products';
            $table_orders   = $wpdb->prefix . 'kc_kitchen_orders';
            $req_items      = $params['items'] ?? array();
            $pay_method     = sanitize_text_field($params['payment_method'] ?? 'pos');
            $room_number    = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $customer_name  = sanitize_text_field($params['customer_name'] ?? 'Walk-in Guest');

            $all_dishes   = $wpdb->get_results("SELECT * FROM $table_products WHERE is_active = 1", ARRAY_A);
            $order_items  = array();
            $total_qty    = 0;
            $total_amount = 0.0;

            foreach ($req_items as $ri) {
                $needle = strtolower(trim($ri['name'] ?? ''));
                $qty    = max(1, intval($ri['qty'] ?? 1));
                $found  = null;
                foreach ($all_dishes as $p) {
                    if (strtolower($p['name']) === $needle || stripos($p['name'], $needle) !== false) { $found = $p; break; }
                }
                if ($found) {
                    $sub = floatval($found['price']) * $qty;
                    $order_items[] = array(
                        'id' => intval($found['id']), 'name' => $found['name'], 'category' => $found['category'],
                        'price' => floatval($found['price']), 'qty' => $qty, 'subtotal' => $sub,
                        'new_stock' => max(0, intval($found['current_stock']) - $qty),
                    );
                    $total_qty    += $qty;
                    $total_amount += $sub;
                }
            }

            if (empty($order_items)) {
                return array('reply' => 'Didn’t match that dish — try `"Order 2 Jollof Rice pos"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $receipt_no = 'KIT-' . date('ymd') . '-' . strtoupper(wp_generate_password(4, false, false));
            $wpdb->insert($table_orders, array(
                'receipt_no' => $receipt_no, 'items_json' => wp_json_encode($order_items), 'total_items' => $total_qty,
                'total_amount' => $total_amount, 'payment_method' => $pay_method, 'staff_name' => $staff_name ?: 'Kitchen Chef',
                'customer_name' => $customer_name, 'table_number' => $room_number ? ('Room ' . $room_number) : 'Restaurant Table',
                'room_number' => $room_number, 'status' => 'completed', 'created_at' => current_time('mysql'),
            ));
            $order_id = intval($wpdb->insert_id ?? 0);

            foreach ($order_items as $oi) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table_products SET current_stock = GREATEST(0, current_stock - %d), total_sold = total_sold + %d WHERE id = %d",
                    $oi['qty'], $oi['qty'], $oi['id']
                ));
            }

            $parts      = array_map(function ($oi) { return "{$oi['qty']}× {$oi['name']}"; }, $order_items);
            $folio_note = '';
            $folio_prev = null;
            if ($pay_method === 'room' && $room_number !== '') {
                $synced = kc_staff_ai_sync_room_folio($room_number, $total_amount, 'Kitchen', $receipt_no, implode(', ', $parts));
                if ($synced) {
                    $folio_prev = $synced['prev'];
                    $folio_note = "\n🧾 Added to **Room {$synced['room_number']}** folio ({$synced['guest_name']} • Bal: **₦" . number_format($synced['new_balance']) . "**)";
                } else {
                    $folio_note = "\n⚠️ No checked-in guest in Room {$room_number} — folio not auto-linked.";
                }
            }

            $undo_token = kc_staff_ai_record_undo($department, 'kitchen_create_order', array(
                'order_id'   => $order_id,
                'receipt_no' => $receipt_no,
                'items'      => $order_items,
                'folio_prev' => $folio_prev,
            ));

            $reply   = "🔥 Order in! **" . implode(', ', $parts) . "** — **₦" . number_format($total_amount) . "** (" . strtoupper($pay_method) . ") `{$receipt_no}`{$folio_note}";
            $actions = array();
            $t_store = $wpdb->prefix . 'kc_store_items';
            $st_all  = kc_staff_ai_table_exists($t_store) ? $wpdb->get_results("SELECT * FROM $t_store WHERE is_active = 1 AND current_qty > 0", ARRAY_A) : array();
            foreach ($order_items as $oi) {
                if ($oi['new_stock'] <= 2) {
                    $st = kc_staff_ai_find_store_match($oi['name'], $st_all);
                    if ($st) {
                        $reply .= "\n⚡ **{$oi['name']}** low at Kitchen — Store has **{$st['current_qty']} {$st['unit']} {$st['item_name']}**!";
                        $actions[] = array('label' => "📦 Pull {$st['item_name']} → Kitchen", 'cmd' => "Pull 1 {$st['item_name']} from store to kitchen");
                    }
                }
            }

            return array('reply' => $reply, 'actions' => $actions, 'undo_token' => $undo_token, 'refresh' => true, 'mood' => 'success', 'badge' => '₦' . number_format($total_amount));

        // -----------------------------------------------------------------
        // KITCHEN: ADJUST RAW STOCK + AUTO STORE RECOMMENDATION!
        // -----------------------------------------------------------------
        case 'kitchen_adjust_raw_stock':
            $table_raw = $wpdb->prefix . 'kc_kitchen_raw_stocks';
            $rows      = $wpdb->get_results("SELECT * FROM $table_raw WHERE is_active = 1", ARRAY_A);
            $matched   = kc_staff_ai_match_catalog_items($params['item_name'] ?? '', $rows, 'name');
            $delta     = floatval($params['delta'] ?? 0);

            if (empty($matched) || $delta == 0.0) {
                return array('reply' => 'Try `"Add 5 Rice to raw stock"` or `"Use 2 Chicken from raw stock"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $item     = $matched[0]['row'];
            $prev_qty = floatval($item['current_qty']);
            $new_qty  = max(0.0, $prev_qty + $delta);
            $wpdb->update($table_raw, array(
                'current_qty' => $new_qty, 'last_updated_by' => $staff_name ?: 'Cameo AI', 'updated_at' => current_time('mysql'),
            ), array('id' => $item['id']));

            $undo_token = kc_staff_ai_record_undo($department, 'kitchen_adjust_raw_stock', array(
                'item_id' => intval($item['id']), 'name' => $item['name'], 'unit' => $item['unit'], 'prev_qty' => $prev_qty,
            ));

            $sign_str = $delta > 0 ? ('+' . $delta) : (string) $delta;
            $reply    = "🍳 **{$item['name']}** ({$sign_str} {$item['unit']}) → now **{$new_qty} {$item['unit']}**.";
            $actions  = array();

            if ($new_qty <= floatval($item['min_threshold'])) {
                $t_store = $wpdb->prefix . 'kc_store_items';
                $st_all  = kc_staff_ai_table_exists($t_store) ? $wpdb->get_results("SELECT * FROM $t_store WHERE is_active = 1 AND current_qty > 0", ARRAY_A) : array();
                $st      = kc_staff_ai_find_store_match($item['name'], $st_all);
                if ($st) {
                    $tag = ($new_qty <= 0) ? 'just FINISHED' : 'running low';
                    $reply .= "\n⚡ {$tag} in Kitchen — Store still has **{$st['current_qty']} {$st['unit']} {$st['item_name']}**!";
                    $actions[] = array('label' => "📦 Pull {$st['item_name']} → Kitchen", 'cmd' => "Pull 1 {$st['item_name']} from store to kitchen");
                }
            }

            return array('reply' => $reply, 'actions' => $actions, 'undo_token' => $undo_token, 'refresh' => true, 'mood' => 'success', 'badge' => "{$new_qty} {$item['unit']}");

        // -----------------------------------------------------------------
        // KITCHEN: QUERIES (WITH AUTOMATIC STORE RECOMMENDATIONS!)
        // -----------------------------------------------------------------
        case 'kitchen_query':
            $qtype        = sanitize_key($params['query_type'] ?? 'today_sales');
            $table_orders = $wpdb->prefix . 'kc_kitchen_orders';
            $table_raw    = $wpdb->prefix . 'kc_kitchen_raw_stocks';
            $table_prod   = $wpdb->prefix . 'kc_kitchen_products';

            if ($qtype === 'low_raw_stock') {
                $low = $wpdb->get_results("SELECT name, current_qty, unit, min_threshold FROM $table_raw WHERE is_active = 1 AND current_qty <= min_threshold ORDER BY current_qty ASC LIMIT 12", ARRAY_A);
                if (empty($low)) return array('reply' => '🔥 Pantry is stocked! Zero low raw items.', 'refresh' => false, 'mood' => 'success');

                $t_store = $wpdb->prefix . 'kc_store_items';
                $st_all  = kc_staff_ai_table_exists($t_store) ? $wpdb->get_results("SELECT * FROM $t_store WHERE is_active = 1 AND current_qty > 0", ARRAY_A) : array();
                $lines   = array();
                $actions = array();
                foreach ($low as $r) {
                    $st  = kc_staff_ai_find_store_match($r['name'], $st_all);
                    $tag = floatval($r['current_qty']) <= 0 ? '🔴 OUT' : "🟡 {$r['current_qty']} {$r['unit']}";
                    if ($st) {
                        $lines[]   = "{$tag} **{$r['name']}** → ⚡ **{$st['current_qty']} {$st['unit']} in Store!**";
                        $actions[] = array('label' => "📦 Pull {$st['item_name']} → Kitchen", 'cmd' => "Pull 1 {$st['item_name']} from store to kitchen");
                    } else {
                        $lines[] = "{$tag} **{$r['name']}**";
                    }
                }
                return array('reply' => "🍳 **Kitchen Low/Finished Stock:**\n" . implode("\n", $lines), 'actions' => array_slice($actions, 0, 4), 'refresh' => false, 'mood' => 'idle');
            }

            if ($qtype === 'menu_prices') {
                $dishes = $wpdb->get_results("SELECT name, price FROM $table_prod WHERE is_active = 1 ORDER BY name ASC LIMIT 10", ARRAY_A);
                $lines  = array_map(function ($d) { return "• {$d['name']} — ₦" . number_format($d['price']); }, $dishes);
                return array('reply' => "🍽️ **Menu Prices:**\n" . implode("\n", $lines), 'refresh' => false, 'mood' => 'success');
            }

            if ($qtype === 'top_sellers') {
                $ords = $wpdb->get_results($wpdb->prepare("SELECT items_json FROM $table_orders WHERE DATE(created_at) = %s AND status = 'completed'", $today), ARRAY_A);
                $tally = array();
                foreach ($ords as $o) {
                    $its = json_decode($o['items_json'], true);
                    if (!is_array($its)) continue;
                    foreach ($its as $it) {
                        $nm = $it['name'] ?? 'Dish';
                        if (!isset($tally[$nm])) $tally[$nm] = array('qty' => 0, 'rev' => 0.0);
                        $tally[$nm]['qty'] += intval($it['qty'] ?? 1);
                        $tally[$nm]['rev'] += floatval($it['subtotal'] ?? (floatval($it['price'] ?? 0) * intval($it['qty'] ?? 1)));
                    }
                }
                if (empty($tally)) return array('reply' => '🍳 No Kitchen sales logged yet today.', 'refresh' => false, 'mood' => 'idle');
                uasort($tally, function ($a, $b) { return $b['qty'] <=> $a['qty']; });
                $lines = array(); $i = 1;
                foreach (array_slice($tally, 0, 5, true) as $nm => $st) {
                    $lines[] = "{$i}. **{$nm}** — {$st['qty']} plates (₦" . number_format($st['rev']) . ")";
                    $i++;
                }
                return array('reply' => "🔥 **Kitchen Top Sellers Today:**\n" . implode("\n", $lines), 'refresh' => false, 'mood' => 'success', 'badge' => 'Top Dishes');
            }

            $sum = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as rev, COALESCE(SUM(total_items),0) as items FROM $table_orders WHERE DATE(created_at) = %s AND status = 'completed'", $today), ARRAY_A);
            return array('reply' => "🍳 **Kitchen Today:** **₦" . number_format(floatval($sum['rev'])) . "** (" . intval($sum['cnt']) . " orders • " . intval($sum['items']) . " plates)", 'refresh' => false, 'mood' => 'success');

        // -----------------------------------------------------------------
        // METRICS / COMBINED TOP SELLERS (BAR + KITCHEN)
        // -----------------------------------------------------------------
        case 'top_sellers_all':
            $b = kc_staff_ai_execute_plan(array('action' => 'bar_query', 'params' => array('query_type' => 'top_sellers')), 'bar', $staff_name, $is_admin);
            $k = kc_staff_ai_execute_plan(array('action' => 'kitchen_query', 'params' => array('query_type' => 'top_sellers')), 'kitchen', $staff_name, $is_admin);
            return array('reply' => $b['reply'] . "\n\n" . $k['reply'], 'refresh' => false, 'mood' => 'success', 'badge' => 'Top Sellers');

        // -----------------------------------------------------------------
        // STOREKEEPER: STOCK IN / OUT MOVEMENT
        // -----------------------------------------------------------------
        case 'store_record_movement':
            $table_items = $wpdb->prefix . 'kc_store_items';
            $table_movs  = $wpdb->prefix . 'kc_store_movements';
            $all_items   = $wpdb->get_results("SELECT * FROM $table_items WHERE is_active = 1", ARRAY_A);
            $matched     = kc_staff_ai_match_catalog_items($params['item_name'] ?? '', $all_items, 'item_name');
            $qty         = max(0.1, floatval($params['qty'] ?? 1));
            $mtype       = ($params['movement_type'] ?? 'out') === 'in' ? 'in' : 'out';
            $dept_target = sanitize_text_field($params['department'] ?? 'General');
            $person      = sanitize_text_field($params['person_name'] ?? 'Staff');

            if (empty($matched)) {
                return array('reply' => 'Didn’t spot that store item — try `"Stock in 5 Rice"` or `"Issue 2 Oil to Kitchen"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $item = $matched[0]['row'];
            $cur  = floatval($item['current_qty']);
            $new  = ($mtype === 'in') ? ($cur + $qty) : max(0.0, $cur - $qty);

            $wpdb->update($table_items, array(
                'current_qty' => $new,
                'total_in'    => floatval($item['total_in']) + ($mtype === 'in' ? $qty : 0),
                'total_out'   => floatval($item['total_out']) + ($mtype === 'out' ? $qty : 0),
                'updated_at'  => current_time('mysql'),
            ), array('id' => $item['id']));

            $wpdb->insert($table_movs, array(
                'item_id' => intval($item['id']), 'item_name' => $item['item_name'], 'category' => $item['category'],
                'unit' => $item['unit'], 'movement_type' => $mtype, 'qty' => $qty, 'balance_after' => $new,
                'person_name' => $person, 'department' => $dept_target, 'storekeeper_name' => $staff_name ?: 'Storekeeper',
                'notes' => sanitize_text_field($params['notes'] ?? 'Via Cameo AI'), 'movement_date' => $today,
            ));
            $mov_id = intval($wpdb->insert_id ?? 0);

            $undo_token = kc_staff_ai_record_undo($department, 'store_record_movement', array(
                'item_id'     => intval($item['id']),
                'item_name'   => $item['item_name'],
                'prev_qty'    => $cur,
                'prev_in'     => floatval($item['total_in']),
                'prev_out'    => floatval($item['total_out']),
                'movement_id' => $mov_id,
            ));

            $verb = ($mtype === 'in') ? "📥 Stocked IN **+{$qty}**" : "📤 Issued **-{$qty}** → **{$dept_target}**";
            return array(
                'reply'      => "{$verb} {$item['unit']} **{$item['item_name']}** • Left: **{$new} {$item['unit']}**",
                'undo_token' => $undo_token,
                'refresh'    => true,
                'mood'       => 'success',
                'badge'      => ($mtype === 'in' ? '+' : '-') . "{$qty} {$item['item_name']}",
            );

        case 'store_add_item':
            $table_items = $wpdb->prefix . 'kc_store_items';
            $item_name   = sanitize_text_field($params['item_name'] ?? '');
            if ($item_name === '') return array('reply' => 'Try `"Add item Bleach unit Gallons qty 10"`.', 'refresh' => false, 'mood' => 'idle');
            $qty  = max(0.0, floatval($params['qty'] ?? 0));
            $unit = sanitize_text_field($params['unit'] ?? 'Pieces');
            $wpdb->insert($table_items, array(
                'item_name' => $item_name, 'category' => sanitize_text_field($params['category'] ?? 'General Store'),
                'unit' => $unit, 'current_qty' => $qty, 'reorder_level' => max(1.0, floatval($params['reorder_level'] ?? 5)),
                'total_in' => $qty, 'total_out' => 0,
            ));
            return array('reply' => "✅ Added **{$item_name}** ({$qty} {$unit}) to Store!", 'refresh' => true, 'mood' => 'success', 'badge' => 'Item Added');

        case 'store_query':
            $table_items = $wpdb->prefix . 'kc_store_items';
            $qtype       = sanitize_key($params['query_type'] ?? 'summary');

            if ($qtype === 'low_stock') {
                // Unified Smart Buy List: separates "Pull from Store" vs "Buy Immediately" across Bar + Kitchen + Store!
                $store_all = $wpdb->get_results("SELECT * FROM $table_items WHERE is_active = 1", ARRAY_A) ?: array();
                $store_low = array_values(array_filter($store_all, function ($r) {
                    return floatval($r['current_qty']) <= floatval($r['reorder_level']);
                }));
                $recs = kc_staff_ai_get_store_recommendations('all', false);

                // Also find items finished (0) in Bar/Kitchen that are NOT available in Store -> Buy Immediately!
                $buy_lines = array();
                $seen_buy  = array();
                foreach ($store_low as $r) {
                    $tag = floatval($r['current_qty']) <= 0 ? '🔴 OUT' : '🟡 LOW';
                    $buy_lines[] = "{$tag} **{$r['item_name']}** ({$r['current_qty']} {$r['unit']} in Store)";
                    $seen_buy[strtolower($r['item_name'])] = true;
                }
                $t_bar = $wpdb->prefix . 'kc_bar_products';
                if (kc_staff_ai_table_exists($t_bar)) {
                    $bar_out = $wpdb->get_results("SELECT name FROM $t_bar WHERE is_active = 1 AND current_stock <= 0 LIMIT 12", ARRAY_A) ?: array();
                    foreach ($bar_out as $bo) {
                        if (!kc_staff_ai_find_store_match($bo['name'], $store_all) && empty($seen_buy[strtolower($bo['name'])])) {
                            $buy_lines[] = "🔴 **{$bo['name']}** (0 at Bar & 0 in Store)";
                            $seen_buy[strtolower($bo['name'])] = true;
                        }
                    }
                }
                $t_raw = $wpdb->prefix . 'kc_kitchen_raw_stocks';
                if (kc_staff_ai_table_exists($t_raw)) {
                    $raw_out = $wpdb->get_results("SELECT name FROM $t_raw WHERE is_active = 1 AND current_qty <= 0 LIMIT 12", ARRAY_A) ?: array();
                    foreach ($raw_out as $ro) {
                        if (!kc_staff_ai_find_store_match($ro['name'], $store_all) && empty($seen_buy[strtolower($ro['name'])])) {
                            $buy_lines[] = "🔴 **{$ro['name']}** (0 at Kitchen & 0 in Store)";
                            $seen_buy[strtolower($ro['name'])] = true;
                        }
                    }
                }

                if (empty($buy_lines) && empty($recs)) {
                    return array('reply' => '✅ Store, Bar & Kitchen are all stacked! Nothing to buy.', 'refresh' => false, 'mood' => 'success');
                }

                $sections = array();
                $actions  = array();
                if (!empty($recs)) {
                    $p_lines = array();
                    foreach (array_slice($recs, 0, 5) as $rc) {
                        $p_lines[] = "• **{$rc['target_name']}** (" . ucfirst($rc['target_dept']) . ") ← Store has {$rc['store_qty']} {$rc['store_unit']}";
                        $actions[] = array('label' => "📦 Pull {$rc['store_name']} → " . ucfirst($rc['target_dept']), 'cmd' => $rc['pull_cmd']);
                    }
                    if (count($recs) >= 2) {
                        array_unshift($actions, array('label' => '🚀 Pull All Ready (' . min(count($recs), 10) . ')', 'cmd' => 'Pull all ready from store'));
                    }
                    $sections[] = "⚡ **Pull from Store First (" . count($recs) . "):**\n" . implode("\n", $p_lines);
                }
                if (!empty($buy_lines)) {
                    $sections[] = "🛒 **Buy Immediately (" . count($buy_lines) . "):**\n" . implode("\n", array_slice($buy_lines, 0, 10));
                }
                return array(
                    'reply'   => implode("\n\n", $sections),
                    'actions' => array_slice($actions, 0, 5),
                    'refresh' => false,
                    'mood'    => empty($buy_lines) ? 'success' : 'idle',
                    'badge'   => 'Smart Buy List',
                );
            }
            if ($qtype === 'item_check') {
                $all = $wpdb->get_results("SELECT * FROM $table_items WHERE is_active = 1", ARRAY_A);
                $m   = kc_staff_ai_match_catalog_items($params['item_name'] ?? '', $all, 'item_name');
                if (!empty($m)) {
                    $it = $m[0]['row'];
                    return array('reply' => "📦 **{$it['item_name']}**: **{$it['current_qty']} {$it['unit']}** left (min {$it['reorder_level']})", 'refresh' => false, 'mood' => 'success');
                }
            }
            $cnt = intval($wpdb->get_var("SELECT COUNT(*) FROM $table_items WHERE is_active = 1"));
            $out = intval($wpdb->get_var("SELECT COUNT(*) FROM $table_items WHERE is_active = 1 AND current_qty <= 0"));
            $low = intval($wpdb->get_var("SELECT COUNT(*) FROM $table_items WHERE is_active = 1 AND current_qty > 0 AND current_qty <= reorder_level"));
            $recs = kc_staff_ai_get_store_recommendations('storekeeper', false);
            $rec_line = !empty($recs) ? ("\n⚡ **" . count($recs) . " item(s)** finished/low in Bar or Kitchen are sitting right here in Store!") : '';
            return array('reply' => "📦 **Store:** {$cnt} items • 🔴 {$out} out • 🟡 {$low} low{$rec_line}", 'refresh' => false, 'mood' => 'success');

        // -----------------------------------------------------------------
        // METRICS / EXECUTIVE SUMMARY
        // -----------------------------------------------------------------
        case 'metrics_summary':
            $period    = sanitize_key($params['period'] ?? 'today');
            $start_sql = ($period === 'month') ? (date('Y-m-01', strtotime($today)) . ' 00:00:00') : (($period === 'all') ? '2020-01-01 00:00:00' : ($today . ' 00:00:00'));
            $label     = ($period === 'month') ? date('M Y', strtotime($today)) : (($period === 'all') ? 'All Time' : 'Today');

            $t_hotel = $wpdb->prefix . 'kc_hotel_bookings';
            $t_bar   = $wpdb->prefix . 'kc_bar_orders';
            $t_kit   = $wpdb->prefix . 'kc_kitchen_orders';
            $t_store = $wpdb->prefix . 'kc_store_items';

            $hotel_rev = kc_staff_ai_table_exists($t_hotel) ? floatval($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount_paid),0) FROM $t_hotel WHERE created_at >= %s AND booking_status != 'cancelled'", $start_sql))) : 0;
            $hotel_bal = kc_staff_ai_table_exists($t_hotel) ? floatval($wpdb->get_var("SELECT COALESCE(SUM(balance_due),0) FROM $t_hotel WHERE balance_due > 0 AND booking_status != 'cancelled'")) : 0;
            $bar_rev   = kc_staff_ai_table_exists($t_bar) ? floatval($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(total_amount),0) FROM $t_bar WHERE created_at >= %s AND status = 'completed'", $start_sql))) : 0;
            $kit_rev   = kc_staff_ai_table_exists($t_kit) ? floatval($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(total_amount),0) FROM $t_kit WHERE created_at >= %s AND status = 'completed'", $start_sql))) : 0;
            $grand     = $hotel_rev + $bar_rev + $kit_rev;
            $low_store = kc_staff_ai_table_exists($t_store) ? intval($wpdb->get_var("SELECT COUNT(*) FROM $t_store WHERE is_active = 1 AND current_qty <= reorder_level")) : 0;

            return array(
                'reply'   => "📈 **{$label}:** **₦" . number_format($grand) . "** total!\n🏨 ₦" . number_format($hotel_rev) . " • 🍸 ₦" . number_format($bar_rev) . " • 🍳 ₦" . number_format($kit_rev) . "\nBalances: ₦" . number_format($hotel_bal) . " • Store alerts: {$low_store}",
                'refresh' => false,
                'mood'    => 'success',
            );

        // -----------------------------------------------------------------
        // EXECUTIVE BOSS BRIEFING & ANOMALY RADAR (/metrics/)
        // -----------------------------------------------------------------
        case 'metrics_boss_briefing':
            $t_hotel = $wpdb->prefix . 'kc_hotel_bookings';
            $t_bar   = $wpdb->prefix . 'kc_bar_products';
            $t_store = $wpdb->prefix . 'kc_store_items';
            $bullets = array();
            $actions = array();
            $issues  = 0;

            // 1. Checked-out bookings still owing money
            if (kc_staff_ai_table_exists($t_hotel)) {
                $co_owing = $wpdb->get_row("SELECT COUNT(*) as cnt, COALESCE(SUM(balance_due),0) as tot FROM $t_hotel WHERE booking_status = 'checked_out' AND balance_due > 0", ARRAY_A);
                if (intval($co_owing['cnt']) > 0) {
                    $issues++;
                    $bullets[] = "🔴 **Checked-out Debts:** " . intval($co_owing['cnt']) . " departed guest(s) still owe **₦" . number_format(floatval($co_owing['tot'])) . "**!";
                    $actions[] = array('label' => '💰 View Balances', 'cmd' => 'Show unpaid balances');
                } else {
                    $bullets[] = "🟢 **Checked-out Debts:** Clean — ₦0 owed by departed guests.";
                }

                // 2. Unverified bank transfers waiting > 30 mins
                $cutoff = date('Y-m-d H:i:s', strtotime('-30 minutes', strtotime(current_time('mysql'))));
                $stale_trf = intval($wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM $t_hotel WHERE transfer_claimed = 1 AND transfer_verified = 0 AND created_at <= %s AND booking_status != 'cancelled'",
                    $cutoff
                )));
                if ($stale_trf > 0) {
                    $issues++;
                    $bullets[] = "🟠 **Stale Transfers:** **{$stale_trf}** bank transfer(s) unverified for >30 mins!";
                    $actions[] = array('label' => '🔔 Pending Transfers', 'cmd' => 'Show pending transfers');
                } else {
                    $bullets[] = "🟢 **Transfers:** No transfer stuck >30 mins.";
                }
            }

            // 3. High Bar breakage (>= 3)
            if (kc_staff_ai_table_exists($t_bar)) {
                $brk = $wpdb->get_results("SELECT name, breakage FROM $t_bar WHERE is_active = 1 AND breakage >= 3 ORDER BY breakage DESC LIMIT 3", ARRAY_A);
                if (!empty($brk)) {
                    $issues++;
                    $b_names = array_map(function ($r) { return "{$r['name']} ({$r['breakage']})"; }, $brk);
                    $bullets[] = "🟠 **High Bar Breakage:** " . implode(', ', $b_names) . ".";
                } else {
                    $bullets[] = "🟢 **Bar Breakage:** Normal (no spikes).";
                }
            }

            // 4. Critical Store outages (0 left) + Store-to-Dept ready pulls
            if (kc_staff_ai_table_exists($t_store)) {
                $out_cnt = intval($wpdb->get_var("SELECT COUNT(*) FROM $t_store WHERE is_active = 1 AND current_qty <= 0"));
                $recs    = kc_staff_ai_get_store_recommendations('all', false);
                if ($out_cnt > 0 || !empty($recs)) {
                    if ($out_cnt > 0) $issues++;
                    $bullets[] = ($out_cnt > 0 ? '🔴' : '🟡') . " **Store Radar:** **{$out_cnt}** item(s) completely OUT • **" . count($recs) . "** ready to pull to Bar/Kitchen.";
                    $actions[] = array('label' => '🛒 Smart Buy List', 'cmd' => 'Items to buy');
                } else {
                    $bullets[] = "🟢 **Store Radar:** Stocked & synced across all desks.";
                }
            }

            $head = $issues > 0 ? "🚨 **Boss Briefing — {$issues} Alert(s) to Eye:**" : "👑 **Boss Briefing — All Systems Green!**";
            return array(
                'reply'   => $head . "\n" . implode("\n", $bullets),
                'actions' => $actions,
                'refresh' => false,
                'mood'    => $issues > 0 ? 'alert' : 'success',
                'badge'   => $issues > 0 ? "{$issues} Alert(s)" : 'All Clear ✓',
            );

        // -----------------------------------------------------------------
        // HELP / FALLBACK (SHORT, FUN, ZERO ESSAY!)
        // -----------------------------------------------------------------
        default:
            $examples = array(
                'reception'   => "`\"Check in Emeka room 401 2 nights 90k cash\"` • `\"Check out room 401\"` • `\"Available rooms\"`",
                'bar'         => "`\"Sell 2 Heineken pos\"` • `\"Restock 24 Star\"` • `\"What's in store?\"`",
                'kitchen'     => "`\"Order 2 Jollof Rice pos\"` • `\"Use 2 Chicken from raw stock\"` • `\"What's in store?\"`",
                'storekeeper' => "`\"Stock in 10 Rice\"` • `\"Issue 2 Oil to Kitchen\"` • `\"Items to buy\"`",
                'metrics'     => "`\"Today's summary\"` • `\"Monthly report\"` • `\"Unpaid balances\"`",
            );
            $ex = $examples[$department] ?? $examples['reception'];
            $custom = !empty($plan['reply']) ? ($plan['reply'] . "\n") : '';
            return array(
                'reply'   => $custom . "⚡ Tell me what to run — e.g. {$ex}",
                'refresh' => false,
                'mood'    => 'idle',
            );
    }
}

// =============================================================================
// 9. ANIMATED STICKER WIDGET RENDERER (EMBEDDED ON ALL 5 STAFF DASHBOARDS)
// =============================================================================

function kc_render_staff_assistant($department = 'reception') {
    $department  = sanitize_key($department);
    $ajax_url    = admin_url('admin-ajax.php');
    $has_gemini  = !empty(trim((string) get_option('kc_staff_ai_gemini_key', '')));
    $is_wp_admin = is_user_logged_in() && current_user_can('manage_options');
    $dept_labels = array(
        'reception'   => 'Reception AI',
        'bar'         => 'Bar AI',
        'kitchen'     => 'Kitchen AI',
        'storekeeper' => 'Store AI',
        'metrics'     => 'Boss Metrics AI',
    );
    $dept_title = $dept_labels[$department] ?? 'Cameo AI';

    $quick_chips = array(
        'reception' => array(
            array('label' => '🟢 Free rooms',       'cmd' => 'Show available rooms', 'send' => true),
            array('label' => '🧾 My shift',         'cmd' => 'My shift summary', 'send' => true),
            array('label' => '🔔 Transfers',        'cmd' => 'Show pending transfers', 'send' => true),
            array('label' => '💰 Balances',         'cmd' => 'Show unpaid balances', 'send' => true),
            array('label' => '📋 Past DSS',         'cmd' => 'Record past booking [Name] room [No] Dec 24 to Dec 26', 'send' => false),
            array('label' => '🛏️ Check in',         'cmd' => 'Check in [Name] room [No] 1 night [Amt] cash', 'send' => false),
        ),
        'bar' => array(
            array('label' => '⚡ In Store?',        'cmd' => 'What is available in store for bar?', 'send' => true),
            array('label' => '🔥 Top sellers',      'cmd' => 'Top sellers today', 'send' => true),
            array('label' => '🧾 My shift',         'cmd' => 'My shift summary', 'send' => true),
            array('label' => '⚠️ Low stock',        'cmd' => 'Low stock drinks', 'send' => true),
            array('label' => '🧾 Quick sell',       'cmd' => 'Sell 2 Heineken pos', 'send' => false),
        ),
        'kitchen' => array(
            array('label' => '⚡ In Store?',        'cmd' => 'What is available in store for kitchen?', 'send' => true),
            array('label' => '🔥 Top sellers',      'cmd' => 'Top sellers today', 'send' => true),
            array('label' => '🧾 My shift',         'cmd' => 'My shift summary', 'send' => true),
            array('label' => '⚠️ Low raw stock',    'cmd' => 'Low raw stock', 'send' => true),
            array('label' => '🍽️ Quick order',      'cmd' => 'Order 2 Jollof Rice pos', 'send' => false),
        ),
        'storekeeper' => array(
            array('label' => '⚡ Bar/Kitchen need', 'cmd' => 'Store recommendations', 'send' => true),
            array('label' => '🛒 Smart buy list',   'cmd' => 'Items to buy', 'send' => true),
            array('label' => '🚀 Pull all ready',   'cmd' => 'Pull all ready from store', 'send' => true),
            array('label' => '📥 Stock in',         'cmd' => 'Stock in 5 ', 'send' => false),
            array('label' => '📤 Issue out',        'cmd' => 'Issue 2  to Kitchen', 'send' => false),
        ),
        'metrics' => array(
            array('label' => '👑 Boss briefing',    'cmd' => 'Boss briefing', 'send' => true),
            array('label' => '📈 Today',            'cmd' => "Today's executive summary", 'send' => true),
            array('label' => '🔥 Top sellers',      'cmd' => 'Top sellers today', 'send' => true),
            array('label' => '🛒 Smart buy list',   'cmd' => 'Items to buy', 'send' => true),
            array('label' => '💰 Balances',         'cmd' => 'Show unpaid balances', 'send' => true),
        ),
    );
    $chips = $quick_chips[$department] ?? $quick_chips['reception'];

    $idle_bubbles = array(
        'reception'   => array('Check-in? Say the word ⚡', 'Tap 🎙️ & talk, I run it 🚀', 'Rooms & cash on autopilot ✨'),
        'bar'         => array('Drinks running low? Tap me ⚡', 'Sell or restock in 2 secs 🚀', 'Say it, I pour the records 🍸'),
        'kitchen'     => array('Pantry low? Let’s check Store ⚡', 'Call orders hands-free 🎙️', 'Hot & fast kitchen AI 🔥'),
        'storekeeper' => array('Stock in/out in 1 tap ⚡', 'Who needs items from Store? 👀', 'Zero paperwork stress 🚀'),
        'metrics'     => array('Boss mode ON ⚡', 'Live cash across all desks 💸', 'Ask me anything, Boss 🚀'),
    );
    $bubbles = $idle_bubbles[$department] ?? $idle_bubbles['reception'];
    ?>
    <!-- =================================================================== -->
    <!-- KELVIN CAMEO ANIMATED STICKER AI ASSISTANT ("CAMEO AI")             -->
    <!-- =================================================================== -->
    <style>
      #kcAiStickerRoot {
        position: fixed;
        right: 22px;
        bottom: 22px;
        z-index: 99980;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        display: none;
        align-items: flex-end;
        flex-direction: column;
        pointer-events: none;
      }
      #kcAiStickerRoot.kc-ai-unlocked { display: flex; }
      #kcAiStickerRoot * { box-sizing: border-box; }

      .kc-ai-sticker-wrap {
        position: relative;
        display: flex;
        align-items: center;
        gap: 10px;
        pointer-events: auto;
        animation: kcStickerPopIn 0.65s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
      }
      @keyframes kcStickerPopIn {
        0% { opacity: 0; transform: scale(0.3) translateY(30px) rotate(-14deg); }
        70% { opacity: 1; transform: scale(1.08) translateY(-4px) rotate(4deg); }
        100% { opacity: 1; transform: scale(1) translateY(0) rotate(0deg); }
      }

      .kc-ai-speech-pill {
        background: #ffffff;
        color: #0c4a6e;
        border: 2px solid #38bdf8;
        border-radius: 18px 18px 4px 18px;
        padding: 8px 14px;
        font-size: 12.5px;
        font-weight: 700;
        max-width: 270px;
        box-shadow: 0 8px 24px rgba(2, 132, 199, 0.22);
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 7px;
        animation: kcPillFloat 3.4s ease-in-out infinite;
        transition: transform 0.2s ease, opacity 0.2s ease, border-color 0.2s ease;
      }
      .kc-ai-speech-pill.kc-alert-pill {
        border-color: #f59e0b;
        background: #fffbeb;
        color: #92400e;
        box-shadow: 0 10px 26px rgba(245, 158, 11, 0.32);
      }
      .kc-ai-speech-pill:hover { transform: translateY(-2px) scale(1.03); }
      .kc-ai-speech-pill.kc-hidden { opacity: 0; pointer-events: none; transform: scale(0.85); }
      .kc-ai-speech-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #10b981;
        flex-shrink: 0;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
      }
      .kc-ai-speech-pill.kc-alert-pill .kc-ai-speech-dot {
        background: #f25c05;
        box-shadow: 0 0 0 3px rgba(242, 92, 5, 0.25);
      }
      @keyframes kcPillFloat {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-4px); }
      }

      /* DIE-CUT STICKER BUTTON (DRAGGABLE) */
      .kc-ai-sticker-btn {
        width: 86px;
        height: 86px;
        border: none;
        background: transparent;
        padding: 0;
        cursor: grab;
        position: relative;
        outline: none;
        touch-action: none;
        user-select: none;
        -webkit-user-select: none;
        animation: kcStickerFloat 3s ease-in-out infinite;
        transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
      }
      .kc-ai-sticker-btn.kc-dragging { cursor: grabbing; animation: none; transform: scale(1.08); }
      .kc-ai-sticker-btn:hover { transform: scale(1.12) rotate(-5deg); }
      .kc-ai-sticker-btn:active { transform: scale(0.94); }
      .kc-ai-sticker-btn svg {
        width: 100%;
        height: 100%;
        overflow: visible;
        filter: drop-shadow(0 8px 14px rgba(2, 132, 199, 0.34));
      }
      .kc-ai-sticker-btn[data-mood="alert"] svg {
        filter: drop-shadow(0 8px 16px rgba(242, 92, 5, 0.5));
      }
      .kc-ai-sticker-btn[data-mood="alert"] { animation: kcStickerAlert 1.2s ease-in-out infinite; }
      @keyframes kcStickerAlert {
        0%, 100% { transform: translateY(0) rotate(0deg); }
        25% { transform: translateY(-5px) rotate(-6deg); }
        75% { transform: translateY(-5px) rotate(6deg); }
      }
      .kc-ai-sticker-btn[data-mood="wink"] .kc-eye-right { transform-origin: 66px 55px; transform: scaleY(0.14); }
      .kc-ai-sticker-btn[data-mood="alert"] .kc-mascot-eyes ellipse { fill: #fbbf24; }
      .kc-ai-sticker-btn[data-mood="working"] .kc-mascot-eyes ellipse { fill: #fde047; }
      .kc-ai-sticker-btn[data-mood="success"] .kc-mascot-eyes ellipse { fill: #34d399; }

      /* PROACTIVE ALERT COUNTER ON STICKER */
      .kc-ai-alert-badge {
        position: absolute;
        top: 0;
        right: 0;
        min-width: 24px;
        height: 24px;
        padding: 0 6px;
        border-radius: 999px;
        background: linear-gradient(135deg, #f59e0b 0%, #f25c05 100%);
        color: #ffffff;
        font-size: 11px;
        font-weight: 900;
        border: 2.5px solid #ffffff;
        box-shadow: 0 4px 10px rgba(242, 92, 5, 0.45);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 5;
        animation: kcBadgeBounce 1.4s ease-in-out infinite;
      }
      .kc-ai-alert-badge.kc-show { display: flex; }
      @keyframes kcBadgeBounce {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.18); }
      }

      @keyframes kcStickerFloat {
        0%, 100% { transform: translateY(0px) rotate(-2.5deg); }
        50% { transform: translateY(-7px) rotate(2.5deg); }
      }
      .kc-ai-sticker-btn[data-mood="working"] { animation: kcStickerWork 0.65s ease-in-out infinite; }
      @keyframes kcStickerWork {
        0%, 100% { transform: translateY(0) rotate(-7deg) scale(1.05); }
        50% { transform: translateY(-9px) rotate(7deg) scale(1.1); }
      }
      .kc-ai-sticker-btn[data-mood="listening"] { animation: kcStickerListen 0.85s ease-in-out infinite; }
      @keyframes kcStickerListen {
        0%, 100% { transform: scale(1.05); }
        50% { transform: scale(1.15) rotate(-3deg); }
      }
      .kc-ai-sticker-btn[data-mood="success"] { animation: kcStickerCelebrate 0.55s ease-in-out 2; }
      @keyframes kcStickerCelebrate {
        0%, 100% { transform: translateY(0) scale(1); }
        40% { transform: translateY(-18px) scale(1.15) rotate(7deg); }
        70% { transform: translateY(-4px) scale(1.05) rotate(-5deg); }
      }

      .kc-mascot-eyes { transform-origin: 54px 55px; animation: kcMascotBlink 4s infinite; }
      @keyframes kcMascotBlink {
        0%, 44%, 48%, 100% { transform: scaleY(1); }
        46% { transform: scaleY(0.08); }
      }
      .kc-mascot-hand { transform-origin: 84px 62px; animation: kcMascotWave 2.5s ease-in-out infinite; }
      @keyframes kcMascotWave {
        0%, 58%, 100% { transform: rotate(0deg); }
        66% { transform: rotate(-24deg); }
        74% { transform: rotate(14deg); }
        82% { transform: rotate(-18deg); }
        90% { transform: rotate(0deg); }
      }
      .kc-mascot-sparkle { transform-origin: center; animation: kcSparkleTwinkle 2s ease-in-out infinite; }
      .kc-mascot-sparkle-2 { animation-delay: 0.8s; }
      @keyframes kcSparkleTwinkle {
        0%, 100% { opacity: 0.45; transform: scale(0.8); }
        50% { opacity: 1; transform: scale(1.25); }
      }

      .kc-ai-ring {
        position: absolute;
        inset: 4px;
        border-radius: 50%;
        border: 3px solid #38bdf8;
        opacity: 0;
        pointer-events: none;
      }
      .kc-ai-sticker-btn[data-mood="listening"] .kc-ai-ring { animation: kcSoundRing 1.2s ease-out infinite; }
      @keyframes kcSoundRing {
        0% { transform: scale(0.85); opacity: 0.9; }
        100% { transform: scale(1.6); opacity: 0; }
      }

      /* FLOATING CHAT DRAWER */
      .kc-ai-drawer {
        width: 390px;
        max-width: calc(100vw - 24px);
        height: 545px;
        max-height: calc(100vh - 125px);
        background: #ffffff;
        border: 2px solid #bae6fd;
        border-radius: 22px;
        box-shadow: 0 22px 54px rgba(2, 132, 199, 0.28), 0 6px 18px rgba(15, 23, 42, 0.12);
        margin-bottom: 12px;
        display: none;
        flex-direction: column;
        overflow: hidden;
        pointer-events: auto;
        transform-origin: bottom right;
        animation: kcDrawerOpen 0.24s cubic-bezier(0.34, 1.4, 0.64, 1);
      }
      .kc-ai-drawer.kc-open { display: flex; }
      @keyframes kcDrawerOpen {
        0% { opacity: 0; transform: scale(0.86) translateY(16px); }
        100% { opacity: 1; transform: scale(1) translateY(0); }
      }

      .kc-ai-header {
        background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 60%, #38bdf8 100%);
        color: #ffffff;
        padding: 12px 15px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 3px solid #f59e0b;
      }
      .kc-ai-header-left { display: flex; align-items: center; gap: 10px; }
      .kc-ai-mini-badge {
        width: 36px; height: 36px; border-radius: 12px; background: #ffffff;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 4px 10px rgba(2, 132, 199, 0.25); flex-shrink: 0;
      }
      .kc-ai-header-title { font-size: 14.5px; font-weight: 800; line-height: 1.2; }
      .kc-ai-header-sub { font-size: 11px; color: #e0f2fe; font-weight: 600; display: flex; align-items: center; gap: 5px; }
      .kc-ai-header-actions { display: flex; align-items: center; gap: 6px; }
      .kc-ai-icon-btn {
        width: 30px; height: 30px; border-radius: 9px;
        border: 1px solid rgba(255, 255, 255, 0.35); background: rgba(255, 255, 255, 0.16);
        color: #ffffff; font-size: 14px; cursor: pointer;
        display: flex; align-items: center; justify-content: center;
      }
      .kc-ai-icon-btn:hover { background: rgba(255, 255, 255, 0.32); }

      .kc-ai-settings-bar {
        background: #f0f9ff; border-bottom: 1px solid #bae6fd;
        padding: 10px 14px; display: none; flex-direction: column; gap: 6px;
        font-size: 11.5px; color: #0c4a6e;
      }
      .kc-ai-settings-bar.kc-open { display: flex; }
      .kc-ai-settings-row { display: flex; gap: 6px; }
      .kc-ai-settings-row input {
        flex: 1; padding: 6px 9px; border: 1px solid #7dd3fc; border-radius: 8px;
        font-size: 12px; color: #0f172a; background: #ffffff;
      }
      .kc-ai-settings-row button {
        padding: 6px 12px; border: none; border-radius: 8px;
        background: #0284c7; color: #ffffff; font-weight: 700; font-size: 12px; cursor: pointer;
      }

      /* PROACTIVE STORE RESTOCK BANNER INSIDE DRAWER */
      .kc-ai-store-banner {
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        border-bottom: 1.5px solid #fcd34d;
        padding: 9px 12px;
        display: none;
        flex-direction: column;
        gap: 6px;
      }
      .kc-ai-store-banner.kc-show { display: flex; }
      .kc-ai-store-banner-title {
        font-size: 11.5px;
        font-weight: 800;
        color: #92400e;
        display: flex;
        align-items: center;
        justify-content: space-between;
      }
      .kc-ai-store-banner-list {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
      }
      .kc-ai-pull-btn {
        border: none;
        border-radius: 999px;
        padding: 5px 10px;
        font-size: 11px;
        font-weight: 800;
        cursor: pointer;
        background: linear-gradient(135deg, #f59e0b 0%, #f25c05 100%);
        color: #ffffff;
        box-shadow: 0 3px 8px rgba(242, 92, 5, 0.28);
        transition: transform 0.15s;
      }
      .kc-ai-pull-btn:hover { transform: translateY(-1px) scale(1.03); }

      /* MESSAGES FEED */
      .kc-ai-messages {
        flex: 1; overflow-y: auto; padding: 13px; background: #f0f9ff;
        display: flex; flex-direction: column; gap: 9px;
      }
      .kc-ai-msg {
        max-width: 88%; padding: 9px 12px; border-radius: 15px;
        font-size: 13px; line-height: 1.45; word-wrap: break-word; white-space: pre-line;
      }
      .kc-ai-msg-bot {
        align-self: flex-start; background: #ffffff; color: #0f172a;
        border: 1px solid #bae6fd; border-bottom-left-radius: 4px;
        box-shadow: 0 2px 8px rgba(2, 132, 199, 0.08);
      }
      .kc-ai-msg-user {
        align-self: flex-end; background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%);
        color: #ffffff; border-bottom-right-radius: 4px; font-weight: 600;
      }
      .kc-ai-action-row {
        display: flex; flex-wrap: wrap; gap: 5px; margin-top: 7px;
      }
      .kc-ai-undo-btn {
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 800;
        cursor: pointer;
        background: #f8fafc;
        color: #334155;
        transition: all 0.15s;
      }
      .kc-ai-undo-btn:hover:not(:disabled) { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
      .kc-ai-undo-btn:disabled { opacity: 0.55; cursor: not-allowed; }
      .kc-ai-link-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        text-decoration: none;
        border-radius: 999px;
        padding: 5px 11px;
        font-size: 11px;
        font-weight: 800;
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: #ffffff !important;
        box-shadow: 0 3px 8px rgba(16, 185, 129, 0.28);
        transition: transform 0.15s;
      }
      .kc-ai-link-btn:hover { transform: translateY(-1px) scale(1.03); }
      .kc-ai-action-tag {
        display: inline-flex; align-items: center; gap: 4px; margin-top: 6px;
        padding: 2px 8px; border-radius: 20px; background: #ecfdf5; color: #065f46;
        border: 1px solid #6ee7b7; font-size: 10.5px; font-weight: 700;
      }

      .kc-ai-chips {
        padding: 7px 11px; background: #ffffff; border-top: 1px solid #e0f2fe;
        display: flex; gap: 6px; overflow-x: auto; scrollbar-width: none;
      }
      .kc-ai-chips::-webkit-scrollbar { display: none; }
      .kc-ai-chip {
        flex-shrink: 0; padding: 5px 10px; border-radius: 20px;
        border: 1px solid #bae6fd; background: #f0f9ff; color: #0369a1;
        font-size: 11.5px; font-weight: 700; cursor: pointer; transition: all 0.15s;
      }
      .kc-ai-chip:hover { background: #0284c7; color: #ffffff; border-color: #0284c7; }

      .kc-ai-composer {
        padding: 9px 11px; background: #ffffff; border-top: 1px solid #e0f2fe;
        display: flex; align-items: center; gap: 7px;
      }
      .kc-ai-input {
        flex: 1; padding: 9px 12px; border-radius: 13px; border: 1.5px solid #bae6fd;
        background: #f8fafc; color: #0f172a; font-size: 13px; outline: none;
      }
      .kc-ai-input:focus { border-color: #0284c7; background: #ffffff; }
      .kc-ai-mic-btn {
        width: 38px; height: 38px; border-radius: 12px; border: 1.5px solid #bae6fd;
        background: #f0f9ff; color: #0284c7; font-size: 16px; cursor: pointer;
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
      }
      .kc-ai-mic-btn.kc-recording {
        background: #ef4444; color: #ffffff; border-color: #dc2626;
        animation: kcStickerListen 0.8s infinite;
      }
      .kc-ai-send-btn {
        width: 40px; height: 38px; border-radius: 12px; border: none;
        background: linear-gradient(135deg, #f59e0b 0%, #f25c05 100%);
        color: #ffffff; font-size: 15px; font-weight: 800; cursor: pointer;
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(245, 158, 11, 0.35);
      }
      .kc-ai-send-btn:disabled { opacity: 0.55; cursor: not-allowed; }

      @media print { #kcAiStickerRoot { display: none !important; } }
      @media (max-width: 640px) {
        #kcAiStickerRoot { right: 10px; bottom: 10px; max-width: calc(100vw - 20px); }
        .kc-ai-drawer {
          width: min(370px, calc(100vw - 20px));
          max-height: min(74dvh, 520px);
          margin-bottom: 8px;
          border-radius: 18px;
        }
        .kc-ai-sticker-btn { width: 68px; height: 68px; }
        .kc-ai-speech-pill { display: none; }
      }
      @media (max-width: 380px) {
        .kc-ai-sticker-btn { width: 60px; height: 60px; }
        .kc-ai-header { padding: 10px 12px; }
        .kc-ai-messages { padding: 10px; }
      }
    </style>

    <div id="kcAiStickerRoot" data-department="<?php echo esc_attr($department); ?>">
      <div class="kc-ai-drawer" id="kcAiDrawer">
        <div class="kc-ai-header">
          <div class="kc-ai-header-left">
            <div class="kc-ai-mini-badge" aria-hidden="true">
              <svg viewBox="0 0 100 100" width="30" height="30">
                <circle cx="50" cy="54" r="36" fill="#0ea5e9"/>
                <rect x="24" y="38" width="52" height="28" rx="14" fill="#0c4a6e"/>
                <circle cx="40" cy="52" r="5" fill="#38bdf8"/>
                <circle cx="60" cy="52" r="5" fill="#38bdf8"/>
                <path d="M43 62 Q50 68 57 62" stroke="#fbbf24" stroke-width="3.5" stroke-linecap="round" fill="none"/>
                <path d="M36 22 L43 12 L50 20 L57 12 L64 22 Z" fill="#f59e0b"/>
              </svg>
            </div>
            <div>
              <div class="kc-ai-header-title">Cameo AI • <?php echo esc_html($dept_title); ?></div>
              <div class="kc-ai-header-sub">
                <span class="kc-ai-speech-dot"></span>
                <span id="kcAiEngineStatus"><?php echo $has_gemini ? 'Gemini + Live Actions ⚡' : 'Live Actions Ready ⚡'; ?></span>
              </div>
            </div>
          </div>
          <div class="kc-ai-header-actions">
            <button type="button" class="kc-ai-icon-btn" id="kcAiMuteToggle" title="Toggle Chime Sound">🔊</button>
            <button type="button" class="kc-ai-icon-btn" id="kcAiSettingsToggle" title="Admin Gemini Key">⚙️</button>
            <button type="button" class="kc-ai-icon-btn" id="kcAiCloseBtn" title="Minimize">&times;</button>
          </div>
        </div>

        <div class="kc-ai-settings-bar" id="kcAiSettingsBar">
          <div><strong>Optional Gemini Key (Admin 1122):</strong> Already works without a key — add Gemini for full chat power.</div>
          <div class="kc-ai-settings-row">
            <input type="password" id="kcAiGeminiKeyInput" placeholder="AIza... (blank = built-in)">
            <input type="password" id="kcAiAdminPinInput" placeholder="PIN" style="max-width:75px;">
            <button type="button" id="kcAiSaveKeyBtn">Save</button>
          </div>
        </div>

        <!-- LIVE STORE RESTOCK RECOMMENDATIONS BANNER -->
        <div class="kc-ai-store-banner" id="kcAiStoreBanner">
          <div class="kc-ai-store-banner-title">
            <span id="kcAiStoreBannerTitle">⚡ Ready in Store — tap to pull!</span>
          </div>
          <div class="kc-ai-store-banner-list" id="kcAiStoreBannerList"></div>
        </div>

        <div class="kc-ai-messages" id="kcAiMessages">
          <div class="kc-ai-msg kc-ai-msg-bot">⚡ Yo! <strong>Cameo AI</strong> here. Type or tap 🎙️ — tell me what to do and I’ll run it live!</div>
        </div>

        <div class="kc-ai-chips" id="kcAiChips">
          <?php foreach ($chips as $chip) : ?>
            <button type="button" class="kc-ai-chip"
              data-cmd="<?php echo esc_attr($chip['cmd']); ?>"
              data-send="<?php echo $chip['send'] ? '1' : '0'; ?>">
              <?php echo esc_html($chip['label']); ?>
            </button>
          <?php endforeach; ?>
        </div>

        <form class="kc-ai-composer" id="kcAiForm">
          <button type="button" class="kc-ai-mic-btn" id="kcAiMicBtn" title="Speak command">🎙️</button>
          <input type="text" class="kc-ai-input" id="kcAiInput" placeholder="Say what to do..." autocomplete="off">
          <button type="submit" class="kc-ai-send-btn" id="kcAiSendBtn" title="Run">➤</button>
        </form>
      </div>

      <!-- ANIMATED DIE-CUT STICKER MASCOT -->
      <div class="kc-ai-sticker-wrap">
        <div class="kc-ai-speech-pill" id="kcAiSpeechPill">
          <span class="kc-ai-speech-dot"></span>
          <span id="kcAiSpeechText"><?php echo esc_html($bubbles[0]); ?></span>
        </div>
        <button type="button" class="kc-ai-sticker-btn" id="kcAiStickerBtn" data-mood="idle" aria-label="Open Cameo AI" title="Cameo AI">
          <span class="kc-ai-alert-badge" id="kcAiAlertBadge">0</span>
          <span class="kc-ai-ring"></span>
          <svg viewBox="0 0 110 110" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Cameo AI Sticker">
            <defs>
              <linearGradient id="kcStickerSky" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#38bdf8"/>
                <stop offset="55%" stop-color="#0ea5e9"/>
                <stop offset="100%" stop-color="#0284c7"/>
              </linearGradient>
              <linearGradient id="kcStickerGold" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#fde047"/>
                <stop offset="50%" stop-color="#f59e0b"/>
                <stop offset="100%" stop-color="#f25c05"/>
              </linearGradient>
            </defs>
            <g stroke="#ffffff" stroke-width="11" stroke-linejoin="round" stroke-linecap="round" fill="#ffffff">
              <circle cx="54" cy="58" r="36"/>
              <path d="M36 27 L44 13 L54 23 L64 13 L72 27 Z"/>
              <circle cx="91" cy="58" r="10"/>
              <rect x="30" y="84" width="48" height="16" rx="8"/>
            </g>
            <g class="kc-mascot-sparkle" fill="#f59e0b">
              <path d="M16 24 L18.5 18 L21 24 L27 26.5 L21 29 L18.5 35 L16 29 L10 26.5 Z"/>
            </g>
            <g class="kc-mascot-sparkle kc-mascot-sparkle-2" fill="#38bdf8">
              <path d="M92 20 L94 15 L96 20 L101 22 L96 24 L94 29 L92 24 L87 22 Z"/>
            </g>
            <g class="kc-mascot-hand">
              <circle cx="91" cy="58" r="9.5" fill="url(#kcStickerGold)" stroke="#ffffff" stroke-width="2.5"/>
              <circle cx="93" cy="55" r="2.2" fill="#fffbeb"/>
            </g>
            <circle cx="54" cy="58" r="35" fill="url(#kcStickerSky)"/>
            <ellipse cx="42" cy="36" rx="14" ry="7" fill="rgba(255,255,255,0.28)" transform="rotate(-18 42 36)"/>
            <path d="M37 28 L44 14 L54 24 L64 14 L71 28 Z" fill="url(#kcStickerGold)" stroke="#ffffff" stroke-width="2" stroke-linejoin="round"/>
            <circle cx="54" cy="23" r="3" fill="#ffffff"/>
            <rect x="26" y="42" width="56" height="29" rx="14.5" fill="#082f49" stroke="#e0f2fe" stroke-width="2.5"/>
            <g class="kc-mascot-eyes">
              <ellipse class="kc-eye-left" cx="42" cy="55" rx="5.2" ry="6.2" fill="#38bdf8"/>
              <circle cx="43.8" cy="52.8" r="2" fill="#ffffff"/>
              <ellipse class="kc-eye-right" cx="66" cy="55" rx="5.2" ry="6.2" fill="#38bdf8"/>
              <circle class="kc-eye-right" cx="67.8" cy="52.8" r="2" fill="#ffffff"/>
            </g>
            <ellipse cx="33" cy="61" rx="3.5" ry="2" fill="rgba(251, 146, 60, 0.65)"/>
            <ellipse cx="75" cy="61" rx="3.5" ry="2" fill="rgba(251, 146, 60, 0.65)"/>
            <path d="M47 63 Q54 69 61 63" stroke="#fde047" stroke-width="3.2" stroke-linecap="round" fill="none"/>
            <rect x="31" y="83" width="46" height="16" rx="8" fill="url(#kcStickerGold)" stroke="#ffffff" stroke-width="2"/>
            <text x="54" y="94.5" text-anchor="middle" font-size="9.5" font-weight="900" fill="#ffffff" letter-spacing="0.6">KC AI</text>
          </svg>
        </button>
      </div>
    </div>

    <script>
      (function() {
        const DEPT         = <?php echo wp_json_encode($department); ?>;
        const AJAX_URL     = <?php echo wp_json_encode($ajax_url); ?>;
        const IS_WP_ADMIN  = <?php echo $is_wp_admin ? 'true' : 'false'; ?>;
        const IDLE_BUBBLES = <?php echo wp_json_encode($bubbles); ?>;

        const root           = document.getElementById('kcAiStickerRoot');
        const drawer         = document.getElementById('kcAiDrawer');
        const stickerBtn     = document.getElementById('kcAiStickerBtn');
        const speechPill     = document.getElementById('kcAiSpeechPill');
        const speechText     = document.getElementById('kcAiSpeechText');
        const alertBadge     = document.getElementById('kcAiAlertBadge');
        const storeBanner    = document.getElementById('kcAiStoreBanner');
        const storeBannerLst = document.getElementById('kcAiStoreBannerList');
        const closeBtn       = document.getElementById('kcAiCloseBtn');
        const form           = document.getElementById('kcAiForm');
        const input          = document.getElementById('kcAiInput');
        const sendBtn        = document.getElementById('kcAiSendBtn');
        const micBtn         = document.getElementById('kcAiMicBtn');
        const msgsEl         = document.getElementById('kcAiMessages');
        const chipsEl        = document.getElementById('kcAiChips');
        const settingsToggle = document.getElementById('kcAiSettingsToggle');
        const muteToggle     = document.getElementById('kcAiMuteToggle');
        const settingsBar    = document.getElementById('kcAiSettingsBar');
        const saveKeyBtn     = document.getElementById('kcAiSaveKeyBtn');
        const engineStatus   = document.getElementById('kcAiEngineStatus');

        if (!root || !stickerBtn) return;

        let wasUnlocked   = false;
        let hasStoreAlert = false;
        let bubbleIdx     = 0;
        let isMuted       = false;
        let cmdHistory    = [];
        let histIndex     = -1;
        let histDraft     = '';
        let dragMoved     = false;

        try {
          isMuted = localStorage.getItem('kc_ai_muted') === '1';
          if (muteToggle) muteToggle.textContent = isMuted ? '🔇' : '🔊';
          const savedHist = sessionStorage.getItem('kc_ai_hist_' + DEPT);
          if (savedHist) {
            const parsed = JSON.parse(savedHist);
            if (Array.isArray(parsed)) cmdHistory = parsed.slice(-25);
          }
        } catch (e) {}

        function playChime(kind) {
          if (isMuted) return;
          try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx  = new Ctx();
            const now  = ctx.currentTime;
            const osc  = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.type = 'sine';
            if (kind === 'alert') {
              osc.frequency.setValueAtTime(660, now);
              osc.frequency.exponentialRampToValueAtTime(880, now + 0.09);
              gain.gain.setValueAtTime(0.06, now);
              gain.gain.exponentialRampToValueAtTime(0.001, now + 0.16);
              osc.start(now); osc.stop(now + 0.17);
            } else if (kind === 'undo') {
              osc.frequency.setValueAtTime(520, now);
              osc.frequency.exponentialRampToValueAtTime(340, now + 0.12);
              gain.gain.setValueAtTime(0.06, now);
              gain.gain.exponentialRampToValueAtTime(0.001, now + 0.16);
              osc.start(now); osc.stop(now + 0.17);
            } else {
              osc.frequency.setValueAtTime(587.33, now);
              osc.frequency.exponentialRampToValueAtTime(880, now + 0.09);
              gain.gain.setValueAtTime(0.06, now);
              gain.gain.exponentialRampToValueAtTime(0.001, now + 0.18);
              osc.start(now); osc.stop(now + 0.19);
            }
            setTimeout(() => { try { ctx.close(); } catch (e) {} }, 350);
          } catch (e) {}
        }

        if (muteToggle) {
          muteToggle.addEventListener('click', () => {
            isMuted = !isMuted;
            muteToggle.textContent = isMuted ? '🔇' : '🔊';
            try { localStorage.setItem('kc_ai_muted', isMuted ? '1' : '0'); } catch (e) {}
            if (!isMuted) playChime('success');
          });
        }

        // DRAGGABLE STICKER WITH VIEWPORT CLAMPING & LOCALSTORAGE PERSISTENCE
        function applyStickerPos(rightPx, bottomPx) {
          const maxR = Math.max(12, window.innerWidth - 102);
          const maxB = Math.max(12, window.innerHeight - 102);
          const r = Math.min(Math.max(10, Math.round(rightPx)), maxR);
          const b = Math.min(Math.max(10, Math.round(bottomPx)), maxB);
          root.style.right  = r + 'px';
          root.style.bottom = b + 'px';
          return { right: r, bottom: b };
        }
        try {
          const savedPos = localStorage.getItem('kc_ai_pos_' + DEPT);
          if (savedPos) {
            const p = JSON.parse(savedPos);
            if (p && typeof p.right === 'number' && typeof p.bottom === 'number') {
              applyStickerPos(p.right, p.bottom);
            }
          }
        } catch (e) {}

        window.addEventListener('resize', () => {
          const curR = parseFloat(root.style.right);
          const curB = parseFloat(root.style.bottom);
          if (!isNaN(curR) && !isNaN(curB)) applyStickerPos(curR, curB);
        });

        let dragStartX = 0, dragStartY = 0, origRight = 22, origBottom = 22, isPointerDown = false;
        function startDrag(clientX, clientY) {
          isPointerDown = true;
          dragMoved = false;
          dragStartX = clientX;
          dragStartY = clientY;
          const cs = getComputedStyle(root);
          origRight  = parseFloat(cs.right) || 22;
          origBottom = parseFloat(cs.bottom) || 22;
        }
        function moveDrag(clientX, clientY) {
          if (!isPointerDown) return;
          const dx = clientX - dragStartX;
          const dy = clientY - dragStartY;
          if (!dragMoved && (Math.abs(dx) > 6 || Math.abs(dy) > 6)) {
            dragMoved = true;
            stickerBtn.classList.add('kc-dragging');
          }
          if (dragMoved) {
            applyStickerPos(origRight - dx, origBottom - dy);
          }
        }
        function endDrag() {
          if (!isPointerDown) return;
          isPointerDown = false;
          stickerBtn.classList.remove('kc-dragging');
          if (dragMoved) {
            try {
              localStorage.setItem('kc_ai_pos_' + DEPT, JSON.stringify({
                right: parseFloat(root.style.right) || 22,
                bottom: parseFloat(root.style.bottom) || 22,
              }));
            } catch (e) {}
            setTimeout(() => { dragMoved = false; }, 120);
          }
        }
        stickerBtn.addEventListener('mousedown', (e) => startDrag(e.clientX, e.clientY));
        window.addEventListener('mousemove', (e) => moveDrag(e.clientX, e.clientY));
        window.addEventListener('mouseup', endDrag);
        stickerBtn.addEventListener('touchstart', (e) => {
          if (e.touches && e.touches[0]) startDrag(e.touches[0].clientX, e.touches[0].clientY);
        }, { passive: true });
        window.addEventListener('touchmove', (e) => {
          if (isPointerDown && e.touches && e.touches[0]) moveDrag(e.touches[0].clientX, e.touches[0].clientY);
        }, { passive: true });
        window.addEventListener('touchend', endDrag);

        function isDashboardUnlocked() {
          if (IS_WP_ADMIN) return true;
          try {
            if (DEPT === 'reception') {
              const gate = document.getElementById('pinGateModal');
              return Boolean(sessionStorage.getItem('kc_hotel_token')) && (!gate || !gate.classList.contains('active'));
            }
            if (DEPT === 'bar') {
              const gate = document.getElementById('pinLockOverlay');
              return Boolean(sessionStorage.getItem('kc_bar_token')) && (!gate || getComputedStyle(gate).display === 'none');
            }
            if (DEPT === 'kitchen') {
              const gate = document.getElementById('pinOverlay');
              return Boolean(sessionStorage.getItem('kc_kitchen_token')) && (!gate || getComputedStyle(gate).display === 'none');
            }
            if (DEPT === 'storekeeper') {
              const gate = document.getElementById('authGate');
              return Boolean(sessionStorage.getItem('kc_store_session')) && (!gate || getComputedStyle(gate).display === 'none');
            }
            if (DEPT === 'metrics') {
              const gate = document.getElementById('metricsPinOverlay');
              return Boolean(sessionStorage.getItem('kc_metrics_token')) && (!gate || getComputedStyle(gate).display === 'none');
            }
          } catch (e) {}
          return false;
        }

        function getAuthPayload() {
          const payload = { department: DEPT, staff_name: 'Staff' };
          try {
            if (DEPT === 'reception') {
              payload.token       = sessionStorage.getItem('kc_hotel_token') || '';
              payload.admin_token = sessionStorage.getItem('kc_hotel_admin_token') || '';
              const hotelApp      = (typeof KCHotelApp !== 'undefined') ? KCHotelApp : window.KCHotelApp;
              payload.staff_name  = (hotelApp && hotelApp.currentStaff) || localStorage.getItem('kc_reception_staff') || 'Front Desk Staff';
            } else if (DEPT === 'bar') {
              payload.token      = sessionStorage.getItem('kc_bar_token') || '';
              payload.staff_name = localStorage.getItem('kc_bar_staff') || 'Bar Staff';
            } else if (DEPT === 'kitchen') {
              payload.token      = sessionStorage.getItem('kc_kitchen_token') || '';
              payload.staff_name = localStorage.getItem('kc_kitchen_staff') || 'Kitchen Chef';
            } else if (DEPT === 'storekeeper') {
              const raw = sessionStorage.getItem('kc_store_session');
              if (raw) {
                const s = JSON.parse(raw);
                payload.pin        = s.pin || '';
                payload.staff_name = s.staffName || 'Storekeeper';
              }
              const storeCfg = (typeof KC_STORE_CFG !== 'undefined') ? KC_STORE_CFG : window.KC_STORE_CFG;
              if (storeCfg && storeCfg.nonce) payload.nonce = storeCfg.nonce;
            } else if (DEPT === 'metrics') {
              payload.token      = sessionStorage.getItem('kc_metrics_token') || '';
              payload.staff_name = 'Executive Manager';
            }
          } catch (e) {}
          return payload;
        }

        function refreshActiveDashboard() {
          try {
            if (DEPT === 'reception') {
              const hotelApp = (typeof KCHotelApp !== 'undefined') ? KCHotelApp : window.KCHotelApp;
              if (hotelApp && typeof hotelApp.refreshDashboard === 'function') hotelApp.refreshDashboard();
            } else if (DEPT === 'bar' && typeof loadPosData === 'function') {
              loadPosData();
            } else if (DEPT === 'kitchen') {
              if (typeof loadPosData === 'function') loadPosData();
              if (typeof loadRawStocks === 'function') loadRawStocks(true);
            } else if (DEPT === 'storekeeper') {
              const storeApp = (typeof KCStore !== 'undefined') ? KCStore : window.KCStore;
              if (storeApp && typeof storeApp.onPeriodChange === 'function') storeApp.onPeriodChange();
            } else if (DEPT === 'metrics') {
              if (typeof window.kcMetricsRefresh === 'function') window.kcMetricsRefresh();
              else {
                const btn = document.getElementById('btnRefresh') || document.querySelector('[data-period].active');
                if (btn) btn.click();
              }
            }
          } catch (e) {}
        }

        // PROACTIVE STORE RESTOCK SCAN (BAR / KITCHEN / STOREKEEPER / METRICS)
        async function runProactiveScan() {
          if (!isDashboardUnlocked() || DEPT === 'reception') return;
          try {
            const auth = getAuthPayload();
            const fd   = new FormData();
            fd.append('action', 'kc_staff_ai_proactive_scan');
            Object.keys(auth).forEach(k => fd.append(k, auth[k]));
            const res  = await fetch(AJAX_URL, { method: 'POST', body: fd });
            const json = await res.json();
            if (!json || !json.success || !json.data) return;

            const d = json.data;
            if (d.count > 0 && d.recs && d.recs.length > 0) {
              const prevAlert = hasStoreAlert;
              hasStoreAlert = true;
              alertBadge.textContent = String(d.count);
              alertBadge.classList.add('kc-show');
              if (stickerBtn.getAttribute('data-mood') === 'idle') setMood('alert');
              if (!prevAlert) playChime('alert');
              if (d.bubble && speechText) {
                speechText.textContent = d.bubble;
                speechPill.classList.add('kc-alert-pill');
              }
              storeBannerLst.innerHTML = '';
              if (d.recs.length >= 2) {
                const allBtn = document.createElement('button');
                allBtn.type = 'button';
                allBtn.className = 'kc-ai-pull-btn';
                allBtn.textContent = `🚀 Pull All Ready (${d.recs.length})`;
                allBtn.addEventListener('click', () => submitCommand(DEPT === 'bar' || DEPT === 'kitchen' ? `Pull all ready from store to ${DEPT}` : 'Pull all ready from store'));
                storeBannerLst.appendChild(allBtn);
              }
              d.recs.forEach(r => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'kc-ai-pull-btn';
                const tag = r.severity === 'finished' ? '🔴' : '🟡';
                b.textContent = `${tag} Pull ${r.store_name} (${r.store_qty} ${r.store_unit})`;
                b.addEventListener('click', () => submitCommand(r.pull_cmd));
                storeBannerLst.appendChild(b);
              });
              storeBanner.classList.add('kc-show');
            } else {
              hasStoreAlert = false;
              alertBadge.classList.remove('kc-show');
              speechPill.classList.remove('kc-alert-pill');
              storeBanner.classList.remove('kc-show');
              if (stickerBtn.getAttribute('data-mood') === 'alert') setMood('idle');
            }
          } catch (e) {}
        }

        function syncVisibility() {
          const unlocked = isDashboardUnlocked();
          root.classList.toggle('kc-ai-unlocked', unlocked);
          if (unlocked && !wasUnlocked) {
            wasUnlocked = true;
            setTimeout(runProactiveScan, 600);
          } else if (!unlocked) {
            wasUnlocked = false;
            drawer.classList.remove('kc-open');
          }
        }

        syncVisibility();
        setInterval(syncVisibility, 700);
        setInterval(() => { if (isDashboardUnlocked()) runProactiveScan(); }, 45000);
        setInterval(() => {
          if (!hasStoreAlert && IDLE_BUBBLES.length > 1 && speechText && !drawer.classList.contains('kc-open')) {
            bubbleIdx = (bubbleIdx + 1) % IDLE_BUBBLES.length;
            speechText.textContent = IDLE_BUBBLES[bubbleIdx];
          }
        }, 11000);

        ['pinGateModal', 'pinLockOverlay', 'pinOverlay', 'authGate', 'metricsPinOverlay'].forEach(id => {
          const el = document.getElementById(id);
          if (el && typeof MutationObserver !== 'undefined') {
            new MutationObserver(syncVisibility).observe(el, { attributes: true, attributeFilter: ['class', 'style'] });
          }
        });

        function setMood(mood, resetAfterMs) {
          stickerBtn.setAttribute('data-mood', mood);
          if (resetAfterMs) {
            setTimeout(() => {
              if (stickerBtn.getAttribute('data-mood') === mood) stickerBtn.setAttribute('data-mood', 'idle');
            }, resetAfterMs);
          }
        }

        function formatMessageHtml(text) {
          const esc = String(text || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
          return esc
            .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
            .replace(/`([^`]+)`/g, '<code style="background:#e0f2fe;color:#0369a1;padding:1px 5px;border-radius:5px;font-size:12px;">$1</code>');
        }

        async function runUndo(undoToken, btnEl) {
          if (!undoToken) return;
          if (btnEl) { btnEl.disabled = true; btnEl.textContent = '↩️ Undoing...'; }
          setMood('working');
          try {
            const auth = getAuthPayload();
            const fd   = new FormData();
            fd.append('action', 'kc_staff_ai_undo');
            fd.append('undo_token', undoToken);
            Object.keys(auth).forEach(k => fd.append(k, auth[k]));
            const res  = await fetch(AJAX_URL, { method: 'POST', body: fd });
            const json = await res.json();
            if (json && json.success && json.data) {
              if (btnEl) btnEl.textContent = '✓ Undone';
              appendMsg('bot', json.data.reply || '↩️ Undone!', json.data.badge || 'Undone', Boolean(json.data.refresh));
              playChime('undo');
              setMood('wink', 1200);
              if (json.data.refresh) {
                refreshActiveDashboard();
                setTimeout(runProactiveScan, 500);
              }
            } else {
              if (btnEl) btnEl.textContent = '⏱️ Expired';
              appendMsg('bot', '⚠️ ' + ((json && json.data && json.data.message) || 'Could not undo.'));
              setMood(hasStoreAlert ? 'alert' : 'idle');
            }
          } catch (e) {
            if (btnEl) { btnEl.disabled = false; btnEl.textContent = '↩️ Undo'; }
            appendMsg('bot', '⚠️ Network hiccup on undo.');
            setMood(hasStoreAlert ? 'alert' : 'idle');
          }
        }

        function appendMsg(role, text, badge, refreshed, actions, undoToken, links) {
          const div = document.createElement('div');
          div.className = 'kc-ai-msg ' + (role === 'user' ? 'kc-ai-msg-user' : 'kc-ai-msg-bot');
          div.innerHTML = formatMessageHtml(text);

          const hasActions = Array.isArray(actions) && actions.length > 0;
          const hasLinks   = Array.isArray(links) && links.length > 0;
          const hasUndo    = Boolean(undoToken);

          if (hasActions || hasLinks || hasUndo) {
            const row = document.createElement('div');
            row.className = 'kc-ai-action-row';
            if (hasActions) {
              actions.forEach(act => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'kc-ai-pull-btn';
                btn.textContent = act.label || 'Run';
                btn.addEventListener('click', () => submitCommand(act.cmd));
                row.appendChild(btn);
              });
            }
            if (hasLinks) {
              links.forEach(lk => {
                if (!lk || !lk.url) return;
                const a = document.createElement('a');
                a.className = 'kc-ai-link-btn';
                a.href = lk.url;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                a.textContent = lk.label || 'Open Link';
                row.appendChild(a);
              });
            }
            if (hasUndo) {
              const ubtn = document.createElement('button');
              ubtn.type = 'button';
              ubtn.className = 'kc-ai-undo-btn';
              ubtn.textContent = '↩️ Undo';
              ubtn.addEventListener('click', () => runUndo(undoToken, ubtn));
              row.appendChild(ubtn);
            }
            div.appendChild(row);
          }

          if (badge || refreshed) {
            const tag = document.createElement('div');
            tag.className = 'kc-ai-action-tag';
            tag.textContent = '✓ ' + (badge ? badge + (refreshed ? ' • Live' : '') : 'Live updated');
            div.appendChild(document.createElement('br'));
            div.appendChild(tag);
          }
          msgsEl.appendChild(div);
          msgsEl.scrollTop = msgsEl.scrollHeight;
          return div;
        }

        function toggleDrawer(forceOpen) {
          const willOpen = typeof forceOpen === 'boolean' ? forceOpen : !drawer.classList.contains('kc-open');
          drawer.classList.toggle('kc-open', willOpen);
          speechPill.classList.toggle('kc-hidden', willOpen);
          if (willOpen) {
            setTimeout(() => input.focus(), 140);
            runProactiveScan();
          }
        }

        stickerBtn.addEventListener('click', () => {
          if (dragMoved) return;
          toggleDrawer();
        });
        speechPill.addEventListener('click', () => toggleDrawer(true));
        closeBtn.addEventListener('click', () => toggleDrawer(false));
        settingsToggle.addEventListener('click', () => settingsBar.classList.toggle('kc-open'));

        // COMMAND HISTORY (UP / DOWN ARROWS)
        input.addEventListener('keydown', (e) => {
          if (e.key === 'ArrowUp' && cmdHistory.length > 0) {
            e.preventDefault();
            if (histIndex === -1) {
              histDraft = input.value;
              histIndex = cmdHistory.length - 1;
            } else if (histIndex > 0) {
              histIndex--;
            }
            input.value = cmdHistory[histIndex] || '';
          } else if (e.key === 'ArrowDown' && histIndex !== -1) {
            e.preventDefault();
            if (histIndex < cmdHistory.length - 1) {
              histIndex++;
              input.value = cmdHistory[histIndex] || '';
            } else {
              histIndex = -1;
              input.value = histDraft;
            }
          }
        });

        chipsEl.querySelectorAll('.kc-ai-chip').forEach(btn => {
          btn.addEventListener('click', () => {
            const cmd  = btn.getAttribute('data-cmd') || '';
            const send = btn.getAttribute('data-send') === '1';
            input.value = cmd;
            if (send) submitCommand(cmd);
            else input.focus();
          });
        });

        async function submitCommand(rawText) {
          const text = String(rawText || '').trim();
          if (!text) return;

          if (cmdHistory[cmdHistory.length - 1] !== text) {
            cmdHistory.push(text);
            if (cmdHistory.length > 25) cmdHistory.shift();
            try { sessionStorage.setItem('kc_ai_hist_' + DEPT, JSON.stringify(cmdHistory)); } catch (e) {}
          }
          histIndex = -1;
          histDraft = '';

          appendMsg('user', text);
          input.value = '';
          sendBtn.disabled = true;
          setMood('working');

          const thinkingEl = appendMsg('bot', '⚡ On it...');

          try {
            const auth = getAuthPayload();
            const fd   = new FormData();
            fd.append('action', 'kc_staff_ai_command');
            fd.append('message', text);
            Object.keys(auth).forEach(k => fd.append(k, auth[k]));

            const res  = await fetch(AJAX_URL, { method: 'POST', body: fd });
            const json = await res.json();
            thinkingEl.remove();

            if (json && json.success && json.data) {
              const d = json.data;
              appendMsg('bot', d.reply || 'Done! ⚡', d.badge || '', Boolean(d.refresh), d.actions || [], d.undo_token || '', d.links || []);
              const nextMood = d.mood === 'alert' ? 'alert' : (d.mood === 'success' ? 'success' : (hasStoreAlert ? 'alert' : 'wink'));
              setMood(nextMood, nextMood === 'alert' ? 0 : 1500);
              if (d.mood === 'success') playChime('success');
              else if (d.mood === 'alert') playChime('alert');
              if (d.refresh) {
                refreshActiveDashboard();
                setTimeout(runProactiveScan, 500);
              }
            } else {
              appendMsg('bot', '⚠️ ' + ((json && json.data && json.data.message) || 'Try that again!'));
              setMood(hasStoreAlert ? 'alert' : 'idle');
            }
          } catch (err) {
            thinkingEl.remove();
            appendMsg('bot', '⚠️ Network hiccup — try again!');
            setMood(hasStoreAlert ? 'alert' : 'idle');
          } finally {
            sendBtn.disabled = false;
            input.focus();
          }
        }

        form.addEventListener('submit', (e) => {
          e.preventDefault();
          submitCommand(input.value);
        });

        const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        let recognition = null;
        if (!SpeechRec) {
          micBtn.style.display = 'none';
        } else {
          recognition = new SpeechRec();
          recognition.lang = 'en-NG';
          recognition.interimResults = false;
          recognition.maxAlternatives = 1;

          recognition.onstart = () => {
            micBtn.classList.add('kc-recording');
            setMood('listening');
            input.placeholder = 'Listening... talk to me 🎙️';
          };
          recognition.onend = () => {
            micBtn.classList.remove('kc-recording');
            if (stickerBtn.getAttribute('data-mood') === 'listening') setMood('idle');
            input.placeholder = 'Say what to do...';
          };
          recognition.onresult = (event) => {
            const transcript = event.results && event.results[0] && event.results[0][0] ? event.results[0][0].transcript : '';
            if (transcript) { input.value = transcript; submitCommand(transcript); }
          };
          recognition.onerror = () => { micBtn.classList.remove('kc-recording'); setMood('idle'); };

          micBtn.addEventListener('click', () => {
            if (micBtn.classList.contains('kc-recording')) recognition.stop();
            else { try { recognition.start(); } catch (e) {} }
          });
        }

        // WATCH NORMAL DASHBOARD POS / STOCK SALES -> INSTANT STORE RESTOCK RADAR!
        if (!window.__kcAiFetchHooked && typeof window.fetch === 'function') {
          window.__kcAiFetchHooked = true;
          const origFetch = window.fetch.bind(window);
          window.fetch = function(resource, init) {
            const p = origFetch(resource, init);
            try {
              const body = init && init.body;
              let act = '';
              if (body instanceof FormData) act = String(body.get('action') || '');
              else if (typeof body === 'string') {
                const m = body.match(/action=([^&]+)/);
                if (m) act = decodeURIComponent(m[1]);
              }
              if (/^kc_(bar_create_order|bar_update_stock|kitchen_create_order|kitchen_adjust_raw_stock|store_record_movement|store_save_item)$/.test(act)) {
                p.then(() => setTimeout(runProactiveScan, 650)).catch(() => {});
              }
            } catch (e) {}
            return p;
          };
        }

        saveKeyBtn.addEventListener('click', async () => {
          const keyEl = document.getElementById('kcAiGeminiKeyInput');
          const pinEl = document.getElementById('kcAiAdminPinInput');
          const auth  = getAuthPayload();
          const fd    = new FormData();
          fd.append('action', 'kc_staff_ai_save_key');
          fd.append('gemini_key', keyEl.value.trim());
          fd.append('admin_pin', pinEl.value.trim());
          Object.keys(auth).forEach(k => fd.append(k, auth[k]));

          saveKeyBtn.disabled = true;
          try {
            const res  = await fetch(AJAX_URL, { method: 'POST', body: fd });
            const json = await res.json();
            if (json && json.success) {
              appendMsg('bot', '✅ ' + json.data.message);
              engineStatus.textContent = json.data.has_gemini ? 'Gemini + Live Actions ⚡' : 'Live Actions Ready ⚡';
              keyEl.value = '';
              pinEl.value = '';
              settingsBar.classList.remove('kc-open');
            } else {
              appendMsg('bot', '⚠️ ' + ((json && json.data && json.data.message) || 'Could not save key.'));
            }
          } catch (e) {
            appendMsg('bot', '⚠️ Network error.');
          } finally {
            saveKeyBtn.disabled = false;
          }
        });
      })();
    </script>
    <?php
}
