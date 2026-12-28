<?php
/**
 * Kelvin Cameo Staff AI Assistant ("Cameo AI")
 * Animated Die-Cut Sticker Assistant + Hybrid Natural-Language Action Engine
 *
 * Works across all 5 Staff Dashboards:
 *   - Reception (/reception/)
 *   - Bar POS (/bar/)
 *   - Kitchen POS (/kitchen/)
 *   - Storekeeper (/storekeeper/)
 *   - Executive Metrics (/metrics/)
 *
 * Features:
 *   - Only appears when staff is logged in (PIN unlocked or WP Admin)
 *   - Self-contained inline SVG animated die-cut sticker mascot (Sky Blue & Solar Gold)
 *   - Voice input (Web Speech API) + text chat + department quick-action chips
 *   - Executes real database actions immediately and live-refreshes the active dashboard
 *   - Zero-config built-in Natural Language Command Engine + optional Gemini API upgrade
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

/**
 * Verify that the caller has a valid active staff session for the given department.
 * Returns array ['ok' => bool, 'is_admin' => bool, 'role' => string]
 */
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
// 2. ADMIN GEMINI API KEY CONFIGURATION (OPTIONAL LLM UPGRADE)
// =============================================================================

add_action('wp_ajax_kc_staff_ai_save_key', 'kc_staff_ai_ajax_save_key');
add_action('wp_ajax_nopriv_kc_staff_ai_save_key', 'kc_staff_ai_ajax_save_key');
function kc_staff_ai_ajax_save_key() {
    $department = sanitize_key($_POST['department'] ?? 'reception');
    $auth       = kc_staff_ai_verify_auth($department);
    $admin_pin  = sanitize_text_field($_POST['admin_pin'] ?? '');
    $is_admin   = $auth['is_admin'] || $admin_pin === '1122' || $admin_pin === get_option('kc_hotel_admin_pin', '1122');

    if (!$is_admin) {
        wp_send_json_error(array('message' => 'Admin PIN (1122) is required to configure the Gemini AI key.'), 403);
    }

    $api_key = trim(sanitize_text_field(wp_unslash($_POST['gemini_key'] ?? '')));
    update_option('kc_staff_ai_gemini_key', $api_key, false);

    wp_send_json_success(array(
        'message'    => $api_key ? 'Gemini AI Engine activated! Cameo AI now uses Gemini + live dashboard tools.' : 'Gemini key cleared. Cameo AI is using the built-in instant command engine.',
        'has_gemini' => !empty($api_key),
    ));
}

// =============================================================================
// 3. MAIN AJAX ENDPOINT: kc_staff_ai_command
// =============================================================================

add_action('wp_ajax_kc_staff_ai_command', 'kc_staff_ai_ajax_command');
add_action('wp_ajax_nopriv_kc_staff_ai_command', 'kc_staff_ai_ajax_command');
function kc_staff_ai_ajax_command() {
    $department = sanitize_key($_POST['department'] ?? 'reception');
    $message    = trim(sanitize_textarea_field(wp_unslash($_POST['message'] ?? '')));
    $staff_name = sanitize_text_field(wp_unslash($_POST['staff_name'] ?? 'Staff'));

    $auth = kc_staff_ai_verify_auth($department);
    if (!$auth['ok']) {
        wp_send_json_error(array('message' => 'Please unlock your dashboard with your PIN first.'), 403);
    }

    if ($message === '') {
        wp_send_json_error(array('message' => 'Tell me what you need done!'));
    }

    // Try Gemini structured tool planner if configured, otherwise instant local NLU engine
    $gemini_key = trim((string) get_option('kc_staff_ai_gemini_key', ''));
    $plan       = null;
    $engine     = 'local';

    if (!empty($gemini_key)) {
        $plan = kc_staff_ai_plan_with_gemini($gemini_key, $department, $message, $auth['is_admin']);
        if (is_array($plan) && !empty($plan['action'])) {
            $engine = 'gemini';
        }
    }

    if (!$plan) {
        $plan = kc_staff_ai_parse_local($department, $message, $auth['is_admin']);
    }

    $result = kc_staff_ai_execute_plan($plan, $department, $staff_name, $auth['is_admin']);
    $result['engine'] = $engine;

    wp_send_json_success($result);
}

// =============================================================================
// 4. OPTIONAL GEMINI 2.5 FLASH STRUCTURED ACTION PLANNER
// =============================================================================

function kc_staff_ai_build_context_snapshot($department) {
    global $wpdb;
    $ctx = array('department' => $department, 'today' => current_time('Y-m-d'));

    if ($department === 'reception' || $department === 'metrics') {
        $t_rooms = $wpdb->prefix . 'kc_hotel_rooms';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t_rooms)) === $t_rooms) {
            $rooms = $wpdb->get_results("SELECT room_number, room_type, rate, status FROM $t_rooms ORDER BY room_number ASC LIMIT 60", ARRAY_A);
            $ctx['rooms'] = $rooms ?: array();
        }
    }
    if ($department === 'bar' || $department === 'metrics') {
        $t_bar = $wpdb->prefix . 'kc_bar_products';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t_bar)) === $t_bar) {
            $drinks = $wpdb->get_results("SELECT id, name, price, current_stock FROM $t_bar WHERE is_active = 1 ORDER BY name ASC LIMIT 80", ARRAY_A);
            $ctx['bar_drinks'] = $drinks ?: array();
        }
    }
    if ($department === 'kitchen' || $department === 'metrics') {
        $t_kit = $wpdb->prefix . 'kc_kitchen_products';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t_kit)) === $t_kit) {
            $dishes = $wpdb->get_results("SELECT id, name, price, current_stock FROM $t_kit WHERE is_active = 1 ORDER BY name ASC LIMIT 80", ARRAY_A);
            $ctx['kitchen_dishes'] = $dishes ?: array();
        }
        $t_raw = $wpdb->prefix . 'kc_kitchen_raw_stocks';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t_raw)) === $t_raw) {
            $raws = $wpdb->get_results("SELECT id, name, unit, current_qty FROM $t_raw WHERE is_active = 1 ORDER BY name ASC LIMIT 60", ARRAY_A);
            $ctx['kitchen_raw_stocks'] = $raws ?: array();
        }
    }
    if ($department === 'storekeeper' || $department === 'metrics') {
        $t_store = $wpdb->prefix . 'kc_store_items';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t_store)) === $t_store) {
            $items = $wpdb->get_results("SELECT id, item_name, unit, current_qty, reorder_level FROM $t_store WHERE is_active = 1 ORDER BY item_name ASC LIMIT 80", ARRAY_A);
            $ctx['store_items'] = $items ?: array();
        }
    }

    return $ctx;
}

function kc_staff_ai_plan_with_gemini($api_key, $department, $message, $is_admin) {
    $ctx = kc_staff_ai_build_context_snapshot($department);

    $system_prompt = "You are Cameo AI, the smart operational assistant for Kelvin Cameo Resort Hotel staff (Suleja, Nigeria). "
        . "Speak in warm, concise, direct Nigerian-friendly English. "
        . "Return ONLY a valid JSON object matching this schema: {\"action\": string, \"params\": object, \"reply\": string}. "
        . "Available actions:\n"
        . "- reception_checkin: params {guest_name, guest_phone, guest_email, room_number, room_type, nights, amount_paid, payment_method (cash|pos|transfer|zcash_easywallet|ngo_cccrn|agoda|complementary|paid_to_boss), booking_status (checked_in|reserved), notes}\n"
        . "- reception_checkout: params {room_number, guest_name}\n"
        . "- reception_record_payment: params {room_number, booking_ref, guest_name, amount, payment_method}\n"
        . "- reception_room_status: params {room_number, status (available|cleaning|maintenance|occupied|reserved)}\n"
        . "- reception_update_price: params {room_number, room_type, rate, apply_to_all (bool)}\n"
        . "- reception_query: params {query_type (available_rooms|occupied_rooms|unpaid_balances|pending_transfers|room_info|today_summary), room_number, guest_name}\n"
        . "- bar_create_order: params {items: [{name, qty}], payment_method (pos|cash|transfer|room), room_number, customer_name}\n"
        . "- bar_update_stock: params {item_name, qty, mode (add|breakage)}\n"
        . "- bar_query: params {query_type (today_sales|low_stock|stock_check|menu_prices), item_name}\n"
        . "- kitchen_create_order: params {items: [{name, qty}], payment_method (pos|cash|transfer|room), room_number, customer_name}\n"
        . "- kitchen_adjust_raw_stock: params {item_name, delta, unit}\n"
        . "- kitchen_query: params {query_type (today_sales|low_raw_stock|raw_stock_check|menu_prices), item_name}\n"
        . "- store_record_movement: params {item_name, movement_type (in|out), qty, department, person_name, notes}\n"
        . "- store_add_item: params {item_name, category, unit, qty, reorder_level}\n"
        . "- store_query: params {query_type (low_stock|summary|item_check), item_name}\n"
        . "- metrics_summary: params {period (today|month|all)}\n"
        . "- help: params {} (when greeting or unclear; explain helpful examples for current department)\n"
        . "Current department: {$department}. User is admin: " . ($is_admin ? 'yes' : 'no') . ". "
        . "Always match room numbers, drinks, dishes, and store items against the live context JSON provided.";

    $body = array(
        'system_instruction' => array(
            'parts' => array(array('text' => $system_prompt)),
        ),
        'contents' => array(
            array(
                'role'  => 'user',
                'parts' => array(
                    array('text' => "Live context:\n" . wp_json_encode($ctx) . "\n\nStaff command: " . $message),
                ),
            ),
        ),
        'generationConfig' => array(
            'temperature'      => 0.1,
            'responseMimeType' => 'application/json',
        ),
    );

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . rawurlencode($api_key);
    $res = wp_remote_post($url, array(
        'timeout' => 14,
        'headers' => array('Content-Type' => 'application/json'),
        'body'    => wp_json_encode($body),
    ));

    if (is_wp_error($res)) {
        return null;
    }

    $code = wp_remote_retrieve_response_code($res);
    if ($code < 200 || $code >= 300) {
        return null;
    }

    $data = json_decode(wp_remote_retrieve_body($res), true);
    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
    if (!$text) {
        return null;
    }

    $decoded = json_decode($text, true);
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
// 5. BUILT-IN ZERO-CONFIG NATURAL LANGUAGE COMMAND PARSER
// =============================================================================

function kc_staff_ai_extract_amount($text) {
    // Match patterns like ₦45,000, N45000, 45k, 45,000, paid 90000
    if (preg_match('/(?:₦|ngn|naira|paid|pay|payment|price|rate|to|amount|for)\s*₦?\s*([0-9][0-9,]*(?:\.[0-9]+)?)\s*(k)?\b/i', $text, $m)) {
        $val = floatval(str_replace(',', '', $m[1]));
        if (!empty($m[2])) {
            $val *= 1000;
        }
        return $val;
    }
    if (preg_match('/\b([0-9]{1,3}(?:,[0-9]{3})+|[0-9]{4,7})\b/', $text, $m)) {
        return floatval(str_replace(',', '', $m[1]));
    }
    if (preg_match('/\b([0-9]{2,3})k\b/i', $text, $m)) {
        return floatval($m[1]) * 1000;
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
    // Match explicit "room 401", "room A-01", "room M-105", "rm 402", "A-01", "M-105", "UK-401"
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

function kc_staff_ai_extract_guest_name($text) {
    // Try explicit patterns: "check in Chief Emeka into room...", "book room 401 for Mr Musa", "guest name: ..."
    if (preg_match('/\b(?:for|guest(?:\s+name)?|name)\s*:?\s+([A-Za-z][A-Za-z\.\'\-\s]{1,40}?)(?=\s+(?:into|in|room|rm|for|phone|0[789]|paid|pay|cash|pos|transfer|zcash|\d+\s*night|\d{4,})|$)/i', $text, $m)) {
        $cand = trim($m[1]);
        if (!preg_match('/^(room|rm|a|the|one|two|three|\d+)$/i', $cand)) {
            return $cand;
        }
    }
    if (preg_match('/\b(?:check[\s-]?in|checkin|book|reserve|walk[\s-]?in)\s+([A-Za-z][A-Za-z\.\'\-\s]{1,40}?)(?=\s+(?:into|in|to|room|rm|for|phone|0[789]|paid|pay|cash|pos|transfer|zcash|\d+\s*night|\d{4,})|$)/i', $text, $m)) {
        $cand = trim($m[1]);
        if (!preg_match('/^(room|rm|a|the|guest|new|walkin|walk-in|\d+)$/i', $cand)) {
            return $cand;
        }
    }
    return '';
}

function kc_staff_ai_match_catalog_items($text, $rows, $name_col = 'name') {
    $matched = array();
    $lower   = strtolower($text);

    // Sort longest names first so "Small Guinness" matches before "Guinness"
    usort($rows, function ($a, $b) use ($name_col) {
        return strlen($b[$name_col]) - strlen($a[$name_col]);
    });

    foreach ($rows as $row) {
        $name = strtolower(trim($row[$name_col]));
        if ($name === '') continue;

        // Also allow matching base name before parentheses e.g. "Rice (50kg Bag)" -> "rice"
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

function kc_staff_ai_parse_local($department, $message, $is_admin) {
    global $wpdb;
    $t = strtolower(trim($message));

    // Greetings / Help
    if (preg_match('/^(hi|hello|hey|good morning|good afternoon|good evening|help|what can you do|commands|how do you work)\b/i', $t)) {
        return array('action' => 'help', 'params' => array());
    }

    // Executive / Cross-department revenue summary
    if (preg_match('/\b(executive|all departments|total revenue|grand total|overall summary|monthly report|month revenue|compare|metrics)\b/i', $t)
        || ($department === 'metrics' && preg_match('/\b(summary|report|today|revenue|sales|how much|dashboard|overview|status)\b/i', $t))) {
        $period = preg_match('/\b(month|monthly|30\s*days)\b/i', $t) ? 'month' : (preg_match('/\b(all time|overall|total ever)\b/i', $t) ? 'all' : 'today');
        return array('action' => 'metrics_summary', 'params' => array('period' => $period));
    }

    // ---------------- RECEPTION COMMANDS ----------------
    $is_reception_intent = ($department === 'reception')
        || preg_match('/\b(check[\s-]?in|check[\s-]?out|room|booking|reservation|guest|folio|occupancy|available room|occupied room|unpaid|balance|transfer alert|cleaning|maintenance)\b/i', $t);

    if ($is_reception_intent) {
        $room_num = kc_staff_ai_extract_room_number($message);

        // 1. Check-out / Release room
        if (preg_match('/\b(check[\s-]?out|checkout|release room|vacate|depart)\b/i', $t)) {
            $guest = '';
            if (!$room_num && preg_match('/\b(?:check[\s-]?out|checkout|vacate)\s+([A-Za-z][A-Za-z\.\'\-\s]{1,40})/i', $message, $m)) {
                $guest = trim($m[1]);
            }
            return array('action' => 'reception_checkout', 'params' => array(
                'room_number' => $room_num,
                'guest_name'  => $guest,
            ));
        }

        // 2. Record payment / settle balance
        if (preg_match('/\b(record payment|add payment|pay balance|settle|received payment|mark.*paid|paid balance|collect payment)\b/i', $t)) {
            $ref = '';
            if (preg_match('/\b(KC-\d{2}-[A-Z0-9]+)\b/i', $message, $m)) {
                $ref = strtoupper($m[1]);
            }
            return array('action' => 'reception_record_payment', 'params' => array(
                'room_number'    => $room_num,
                'booking_ref'    => $ref,
                'guest_name'     => kc_staff_ai_extract_guest_name($message),
                'amount'         => kc_staff_ai_extract_amount($message),
                'payment_method' => kc_staff_ai_extract_payment_method($message, 'cash'),
            ));
        }

        // 3. Update room price
        if (preg_match('/\b(change|update|set)\b.*\b(price|rate|tariff)\b/i', $t)) {
            $rate = kc_staff_ai_extract_amount($message);
            $apply_all = (bool) preg_match('/\b(all|category|every)\b/i', $t);
            $room_type = '';
            foreach (array('Love Night Room', 'Golden Nest Room', 'Blissful Breeze Suite', 'Luxury Serviced Apartment', 'Royal Retreat Apartment', 'UK Room', 'Executive Room', 'Sunset Room', 'Prestige Room', 'Royal Treat Suite') as $cat) {
                $short = str_ireplace(array(' Room', ' Suite', ' Apartment'), '', $cat);
                if (stripos($message, $short) !== false) {
                    $room_type = $cat;
                    break;
                }
            }
            return array('action' => 'reception_update_price', 'params' => array(
                'room_number'  => $room_num,
                'room_type'    => $room_type,
                'rate'         => $rate,
                'apply_to_all' => $apply_all || (empty($room_num) && !empty($room_type)),
            ));
        }

        // 4. Update room status (cleaning / maintenance / available)
        if ($room_num && preg_match('/\b(cleaning|clean|housekeeping|maintenance|repair|faulty|available|ready|free|open)\b/i', $t)
            && !preg_match('/\b(check[\s-]?in|book|reserve|show|list|which|how many|available rooms)\b/i', $t)) {
            $status = 'available';
            if (preg_match('/\b(cleaning|clean|housekeeping|dirty)\b/i', $t)) $status = 'cleaning';
            elseif (preg_match('/\b(maintenance|repair|faulty|broken)\b/i', $t)) $status = 'maintenance';
            return array('action' => 'reception_room_status', 'params' => array(
                'room_number' => $room_num,
                'status'      => $status,
            ));
        }

        // 5. Check-in / Book / Reserve
        if (preg_match('/\b(check[\s-]?in|checkin|book|reserve|walk[\s-]?in|walkin|new guest|assign room)\b/i', $t)) {
            $room_type = '';
            foreach (array('Love Night Room', 'Golden Nest Room', 'Blissful Breeze Suite', 'Luxury Serviced Apartment', 'Royal Retreat Apartment', 'UK Room', 'Executive Room', 'Sunset Room', 'Prestige Room', 'Royal Treat Suite') as $cat) {
                $short = str_ireplace(array(' Room', ' Suite', ' Apartment'), '', $cat);
                if (stripos($message, $short) !== false) {
                    $room_type = $cat;
                    break;
                }
            }
            $booking_status = preg_match('/\b(reserve|reservation|future|hold)\b/i', $t) && !preg_match('/\b(check[\s-]?in|checkin|walk[\s-]?in)\b/i', $t)
                ? 'reserved'
                : 'checked_in';

            return array('action' => 'reception_checkin', 'params' => array(
                'guest_name'     => kc_staff_ai_extract_guest_name($message),
                'guest_phone'    => kc_staff_ai_extract_phone($message),
                'guest_email'    => kc_staff_ai_extract_email($message),
                'room_number'    => $room_num,
                'room_type'      => $room_type,
                'nights'         => kc_staff_ai_extract_nights($message),
                'amount_paid'    => kc_staff_ai_extract_amount($message),
                'payment_method' => kc_staff_ai_extract_payment_method($message, 'cash'),
                'booking_status' => $booking_status,
            ));
        }

        // 6. Reception Queries
        if (preg_match('/\b(unpaid|owing|owes|balance|debt|pending payment)\b/i', $t)) {
            return array('action' => 'reception_query', 'params' => array('query_type' => 'unpaid_balances'));
        }
        if (preg_match('/\b(pending transfer|transfer alert|i have paid|unverified)\b/i', $t)) {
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
        if (preg_match('/\b(low stock|finishing|out of stock|running low|to buy)\b/i', $t)) {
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
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t_bar)) === $t_bar) {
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
    if ($department === 'kitchen' || preg_match('/\b(kitchen|food|dish|meal|raw stock|pantry|jollof|pepper soup|catfish|rice|chicken|chef)\b/i', $t)) {
        if (preg_match('/\b(raw stock|pantry)\b/i', $t) && preg_match('/\b(add|restock|in|use|used|deduct|remove|out|minus)\b/i', $t)) {
            $qty  = preg_match('/\b(\d+(?:\.\d+)?)\b/', $t, $m) ? floatval($m[1]) : 1;
            $sign = preg_match('/\b(use|used|deduct|remove|out|minus|took)\b/i', $t) ? -1 : 1;
            return array('action' => 'kitchen_adjust_raw_stock', 'params' => array(
                'item_name' => $message,
                'delta'     => $sign * $qty,
            ));
        }
        if (preg_match('/\b(low raw|low stock|finishing|out of stock|running low|to buy)\b/i', $t)) {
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
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t_kit)) === $t_kit) {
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
    if ($department === 'storekeeper' || preg_match('/\b(store|storekeeper|inventory|stock in|stock out|issue|brought in|items to buy|reorder)\b/i', $t)) {
        if (preg_match('/\b(add new item|add item|create item|register item)\b/i', $t)) {
            $item_name = trim(preg_replace('/^.*?\b(?:add new item|add item|create item|register item)\s*:?\s*/i', '', $message));
            $item_name = trim(preg_replace('/\b(?:qty|quantity|unit|reorder|min)\b.*$/i', '', $item_name));
            $qty       = preg_match('/\b(?:qty|quantity)\s*:?\s*(\d+(?:\.\d+)?)/i', $message, $m) ? floatval($m[1]) : 0;
            $unit      = preg_match('/\bunit\s*:?\s*([a-z]+)/i', $message, $m) ? ucfirst($m[1]) : 'Pieces';
            return array('action' => 'store_add_item', 'params' => array(
                'item_name' => $item_name,
                'unit'      => $unit,
                'qty'       => $qty,
            ));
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
                if (stripos($message, $d) !== false) {
                    $dept_target = $d;
                    break;
                }
            }
            $person = '';
            if (preg_match('/\b(?:by|to|collector)\s+([A-Za-z][A-Za-z\s]{1,25}?)(?=\s+(?:for|in|department|kitchen|bar|housekeeping|reception)|$)/i', $message, $m)) {
                $cand = trim($m[1]);
                if (!in_array(strtolower($cand), array('kitchen', 'bar', 'housekeeping', 'reception', 'maintenance', 'store'), true)) {
                    $person = $cand;
                }
            }
            return array('action' => 'store_record_movement', 'params' => array(
                'item_name'     => $message,
                'movement_type' => 'out',
                'qty'           => $qty,
                'department'    => $dept_target,
                'person_name'   => $person ?: ($dept_target . ' Staff'),
            ));
        }
        if (preg_match('/\b(low stock|out of stock|finishing|ran out|to buy|restock list|shopping)\b/i', $t)) {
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
// 6. REAL ACTION EXECUTOR (EXECUTES AGAINST WORDPRESS $wpdb SAFELY)
// =============================================================================

function kc_staff_ai_execute_plan($plan, $department, $staff_name, $is_admin) {
    global $wpdb;
    $action = $plan['action'] ?? 'help';
    $params = is_array($plan['params'] ?? null) ? $plan['params'] : array();
    $today  = current_time('Y-m-d');

    switch ($action) {
        // -----------------------------------------------------------------
        // RECEPTION: CHECK-IN / BOOKING
        // -----------------------------------------------------------------
        case 'reception_checkin':
            $table_bookings = $wpdb->prefix . 'kc_hotel_bookings';
            $table_rooms    = $wpdb->prefix . 'kc_hotel_rooms';

            $guest_name     = sanitize_text_field($params['guest_name'] ?? '');
            if ($guest_name === '') $guest_name = 'Walk-in Guest';
            $guest_phone    = sanitize_text_field($params['guest_phone'] ?? '');
            $guest_email    = sanitize_email($params['guest_email'] ?? '');
            $room_number    = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $room_type_in   = sanitize_text_field($params['room_type'] ?? '');
            $nights         = max(1, intval($params['nights'] ?? 1));
            $amount_paid    = max(0.0, floatval($params['amount_paid'] ?? 0));
            $payment_method = sanitize_text_field($params['payment_method'] ?? 'cash');
            $booking_status = in_array(($params['booking_status'] ?? 'checked_in'), array('checked_in', 'reserved'), true)
                ? $params['booking_status']
                : 'checked_in';
            $notes          = sanitize_textarea_field($params['notes'] ?? 'Created via Cameo AI Staff Assistant');

            $inventory    = function_exists('kc_hotel_get_room_inventory') ? kc_hotel_get_room_inventory() : array();
            $matched_room = null;

            if ($room_number !== '') {
                foreach ($inventory as $r) {
                    if (strcasecmp($r['number'], $room_number) === 0) {
                        $matched_room = $r;
                        $room_number  = $r['number'];
                        break;
                    }
                }
            }
            if (!$matched_room && $room_type_in !== '') {
                $dash = function_exists('kc_hotel_get_dashboard_data') ? kc_hotel_get_dashboard_data() : array();
                foreach (($dash['rooms'] ?? array()) as $dr) {
                    if ($dr['status'] === 'available' && stripos($dr['type'], $room_type_in) !== false) {
                        $matched_room = $dr;
                        $room_number  = $dr['number'];
                        break;
                    }
                }
            }
            if (!$matched_room && $room_number !== '') {
                $r_type   = $room_type_in !== '' ? $room_type_in : 'Love Night Room';
                $r_branch = (strpos($room_number, 'A-') === 0) ? 'The Annex' : 'Main Hotel';
                $r_rate   = ($amount_paid > 0 && $nights > 0) ? round($amount_paid / $nights, 2) : 45000.00;
                $wpdb->insert($table_rooms, array(
                    'room_number' => $room_number,
                    'room_type'   => $r_type,
                    'branch'      => $r_branch,
                    'rate'        => $r_rate,
                    'features'    => 'King Bed, Air Conditioning, Ensuite Bath, Satellite TV, Free Wi-Fi',
                    'status'      => 'available',
                    'created_at'  => current_time('mysql'),
                    'updated_at'  => current_time('mysql'),
                ));
                $matched_room = array('number' => $room_number, 'type' => $r_type, 'branch' => $r_branch, 'rate' => $r_rate);
            }
            if (!$matched_room) {
                $dash = function_exists('kc_hotel_get_dashboard_data') ? kc_hotel_get_dashboard_data() : array();
                foreach (($dash['rooms'] ?? array()) as $dr) {
                    if ($dr['status'] === 'available') {
                        $matched_room = $dr;
                        $room_number  = $dr['number'];
                        break;
                    }
                }
            }
            if (!$matched_room) {
                return array('reply' => 'No available rooms found right now. Please specify a room number (e.g., "Check in Emeka room 401 1 night 45000 cash").', 'refresh' => false, 'mood' => 'idle');
            }

            $rate_per_night = floatval($matched_room['rate'] ?? 45000);
            $total_amount   = $rate_per_night * $nights;
            $balance_due    = max(0.0, $total_amount - $amount_paid);
            $payment_status = ($amount_paid >= $total_amount && $total_amount > 0) ? 'paid' : ($amount_paid > 0 ? 'partial' : 'pending');
            $check_in       = $today;
            $check_out      = date('Y-m-d', strtotime("+{$nights} day", strtotime($check_in)));
            $booking_ref    = 'KC-' . date('y') . '-' . strtoupper(wp_generate_password(5, false, false));

            $inserted = $wpdb->insert($table_bookings, array(
                'booking_ref'       => $booking_ref,
                'guest_name'        => $guest_name,
                'guest_phone'       => $guest_phone,
                'guest_email'       => $guest_email,
                'guest_id_number'   => '',
                'guest_address'     => '',
                'room_number'       => $room_number,
                'room_type'         => $matched_room['type'] ?? 'Standard Room',
                'branch'            => $matched_room['branch'] ?? 'Main Hotel',
                'check_in'          => $check_in,
                'check_out'         => $check_out,
                'nights'            => $nights,
                'rate_per_night'    => $rate_per_night,
                'total_amount'      => $total_amount,
                'amount_paid'       => $amount_paid,
                'balance_due'       => $balance_due,
                'payment_status'    => $payment_status,
                'payment_method'    => $payment_method,
                'payment_reference' => 'Cameo AI Desk',
                'booking_status'    => $booking_status,
                'notes'             => $notes,
                'receptionist_name' => $staff_name ?: 'Front Desk Staff',
            ));

            if (!$inserted) {
                return array('reply' => 'Could not save the booking to the database. Please retry.', 'refresh' => false, 'mood' => 'idle');
            }

            $wpdb->update(
                $table_rooms,
                array('status' => ($booking_status === 'checked_in' ? 'occupied' : 'reserved')),
                array('room_number' => $room_number)
            );

            $verb = ($booking_status === 'checked_in') ? 'Checked in' : 'Reserved';
            return array(
                'reply'   => "✅ Done! {$verb} **{$guest_name}** into **Room {$room_number}** ({$matched_room['type']}) for **{$nights} night(s)** ({$check_in} → {$check_out}).\n• Ref: `{$booking_ref}`\n• Total: **₦" . number_format($total_amount) . "** | Paid: **₦" . number_format($amount_paid) . "** (" . strtoupper($payment_method) . ") | Balance: **₦" . number_format($balance_due) . "**",
                'refresh' => true,
                'mood'    => 'success',
                'badge'   => "Room {$room_number} • {$booking_ref}",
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
                $booking = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $table_bookings WHERE UPPER(room_number) = %s AND booking_status IN ('checked_in','reserved') ORDER BY id DESC LIMIT 1",
                    $room_num
                ), ARRAY_A);
            } elseif ($guest_name !== '') {
                $booking = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $table_bookings WHERE guest_name LIKE %s AND booking_status IN ('checked_in','reserved') ORDER BY id DESC LIMIT 1",
                    '%' . $wpdb->esc_like($guest_name) . '%'
                ), ARRAY_A);
            }

            if (!$booking) {
                return array('reply' => 'I could not find an active checked-in guest for that room/name. Try `"Check out room 401"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $wpdb->update($table_bookings, array('booking_status' => 'checked_out', 'updated_at' => current_time('mysql')), array('id' => $booking['id']));
            $wpdb->update($table_rooms, array('status' => 'available'), array('room_number' => $booking['room_number']));

            $bal_note = floatval($booking['balance_due']) > 0
                ? "\n⚠️ Heads up: This guest still has an unpaid balance of **₦" . number_format($booking['balance_due']) . "**."
                : "\n💚 Balance is fully cleared.";

            return array(
                'reply'   => "✅ Checked out **{$booking['guest_name']}** from **Room {$booking['room_number']}** (`{$booking['booking_ref']}`). Room is now **Available**!{$bal_note}",
                'refresh' => true,
                'mood'    => 'success',
                'badge'   => "Room {$booking['room_number']} Released",
            );

        // -----------------------------------------------------------------
        // RECEPTION: RECORD PAYMENT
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
                $booking = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $table_bookings WHERE UPPER(room_number) = %s ORDER BY id DESC LIMIT 1",
                    $room_num
                ), ARRAY_A);
            } elseif ($guest_name !== '') {
                $booking = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $table_bookings WHERE guest_name LIKE %s ORDER BY id DESC LIMIT 1",
                    '%' . $wpdb->esc_like($guest_name) . '%'
                ), ARRAY_A);
            }

            if (!$booking) {
                return array('reply' => 'Please tell me which room or booking ref to record payment for — e.g. `"Record payment 50000 pos for room 401"`.', 'refresh' => false, 'mood' => 'idle');
            }

            if ($amount <= 0) {
                $amount = floatval($booking['balance_due']);
            }
            if ($amount <= 0) {
                return array('reply' => "**{$booking['guest_name']}** (Room {$booking['room_number']}) has ₦0 balance due already!", 'refresh' => false, 'mood' => 'idle');
            }

            $new_paid = floatval($booking['amount_paid']) + $amount;
            $new_bal  = max(0.0, floatval($booking['total_amount']) - $new_paid);
            $p_status = ($new_bal <= 0) ? 'paid' : 'partial';

            $wpdb->update($table_bookings, array(
                'amount_paid'    => $new_paid,
                'balance_due'    => $new_bal,
                'payment_status' => $p_status,
                'payment_method' => $method,
                'updated_at'     => current_time('mysql'),
            ), array('id' => $booking['id']));

            return array(
                'reply'   => "✅ Recorded **₦" . number_format($amount) . "** (" . strtoupper($method) . ") for **{$booking['guest_name']}** in **Room {$booking['room_number']}** (`{$booking['booking_ref']}`).\n• Total Paid: **₦" . number_format($new_paid) . "** | Remaining Balance: **₦" . number_format($new_bal) . "**",
                'refresh' => true,
                'mood'    => 'success',
                'badge'   => '₦' . number_format($amount) . ' Recorded',
            );

        // -----------------------------------------------------------------
        // RECEPTION: ROOM STATUS
        // -----------------------------------------------------------------
        case 'reception_room_status':
            $table_rooms = $wpdb->prefix . 'kc_hotel_rooms';
            $room_num    = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
            $status      = sanitize_key($params['status'] ?? 'available');
            $allowed     = array('available', 'cleaning', 'maintenance', 'occupied', 'reserved');
            if (!in_array($status, $allowed, true)) $status = 'available';

            if ($room_num === '') {
                return array('reply' => 'Which room should I update? Try `"Mark room 403 cleaning"` or `"Set room 403 available"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $updated = $wpdb->update($table_rooms, array('status' => $status, 'updated_at' => current_time('mysql')), array('room_number' => $room_num));
            if ($updated === false) {
                return array('reply' => "Could not update Room {$room_num}. Check the room number and try again.", 'refresh' => false, 'mood' => 'idle');
            }

            return array(
                'reply'   => "✅ **Room {$room_num}** status updated to **" . ucfirst($status) . "**.",
                'refresh' => true,
                'mood'    => 'success',
                'badge'   => "Room {$room_num} → " . ucfirst($status),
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
                return array('reply' => 'Please include the new nightly price — e.g. `"Change room 401 price to 50000"`.', 'refresh' => false, 'mood' => 'idle');
            }

            if ($apply_all && $room_type !== '') {
                $wpdb->update($table_rooms, array('rate' => $rate), array('room_type' => $room_type));
                return array(
                    'reply'   => "✅ Updated all **{$room_type}** rooms to **₦" . number_format($rate) . "/night**.",
                    'refresh' => true,
                    'mood'    => 'success',
                    'badge'   => '₦' . number_format($rate) . '/night',
                );
            } elseif ($room_num !== '') {
                $wpdb->update($table_rooms, array('rate' => $rate), array('room_number' => $room_num));
                return array(
                    'reply'   => "✅ Updated **Room {$room_num}** rate to **₦" . number_format($rate) . "/night**.",
                    'refresh' => true,
                    'mood'    => 'success',
                    'badge'   => "Room {$room_num} → ₦" . number_format($rate),
                );
            }

            return array('reply' => 'Please specify a room number or room category to reprice.', 'refresh' => false, 'mood' => 'idle');

        // -----------------------------------------------------------------
        // RECEPTION: LIVE QUERIES
        // -----------------------------------------------------------------
        case 'reception_query':
            $qtype = sanitize_key($params['query_type'] ?? 'today_summary');
            $dash  = function_exists('kc_hotel_get_dashboard_data') ? kc_hotel_get_dashboard_data() : null;
            if (!$dash) {
                return array('reply' => 'Reception engine data is unavailable.', 'refresh' => false, 'mood' => 'idle');
            }

            if ($qtype === 'available_rooms') {
                $avail = array_values(array_filter($dash['rooms'], function ($r) { return $r['status'] === 'available'; }));
                if (empty($avail)) {
                    return array('reply' => 'All rooms are currently occupied or reserved — 0 rooms available right now.', 'refresh' => false, 'mood' => 'idle');
                }
                $lines = array();
                foreach (array_slice($avail, 0, 14) as $r) {
                    $lines[] = "• **{$r['number']}** — {$r['type']} ({$r['branch']}) — ₦" . number_format($r['rate']);
                }
                $more = count($avail) > 14 ? "\n...and " . (count($avail) - 14) . " more available." : '';
                return array('reply' => "🟢 **" . count($avail) . " Available Rooms right now:**\n" . implode("\n", $lines) . $more, 'refresh' => false, 'mood' => 'success');
            }

            if ($qtype === 'occupied_rooms') {
                $occ = array_values(array_filter($dash['rooms'], function ($r) { return $r['status'] === 'occupied'; }));
                if (empty($occ)) {
                    return array('reply' => 'No rooms are currently occupied.', 'refresh' => false, 'mood' => 'idle');
                }
                $lines = array();
                foreach (array_slice($occ, 0, 14) as $r) {
                    $g = $r['active_booking']['guest_name'] ?? 'Guest';
                    $bal = floatval($r['active_booking']['balance_due'] ?? 0);
                    $lines[] = "• **Room {$r['number']}** — {$g}" . ($bal > 0 ? " (Owes ₦" . number_format($bal) . ")" : " (Paid)");
                }
                return array('reply' => "🛏️ **" . count($occ) . " Occupied Rooms:**\n" . implode("\n", $lines), 'refresh' => false, 'mood' => 'success');
            }

            if ($qtype === 'unpaid_balances') {
                $unpaid = array_values(array_filter($dash['bookings'], function ($b) {
                    return floatval($b['balance_due']) > 0 && $b['booking_status'] !== 'cancelled';
                }));
                if (empty($unpaid)) {
                    return array('reply' => '🎉 Awesome news! No guests have unpaid balances right now.', 'refresh' => false, 'mood' => 'success');
                }
                $total_owed = 0;
                $lines = array();
                foreach (array_slice($unpaid, 0, 12) as $b) {
                    $bal = floatval($b['balance_due']);
                    $total_owed += $bal;
                    $lines[] = "• **Room {$b['room_number']}** ({$b['guest_name']}) — Owes **₦" . number_format($bal) . "** (`{$b['booking_ref']}`)";
                }
                return array('reply' => "💰 **" . count($unpaid) . " Unpaid Balances (Total: ₦" . number_format($total_owed) . "):**\n" . implode("\n", $lines), 'refresh' => false, 'mood' => 'idle');
            }

            if ($qtype === 'pending_transfers') {
                $pt = $dash['pending_transfers'] ?? array();
                if (empty($pt)) {
                    return array('reply' => '✅ No pending online bank transfers waiting for verification.', 'refresh' => false, 'mood' => 'success');
                }
                $lines = array();
                foreach (array_slice($pt, 0, 8) as $t) {
                    $lines[] = "• **{$t['guest_name']}** (Room {$t['room_number']}) — ₦" . number_format($t['amount_paid']) . " • Sender: {$t['transfer_sender_name']}";
                }
                return array('reply' => "🔔 **" . count($pt) . " Pending Transfer Alert(s):**\n" . implode("\n", $lines), 'refresh' => false, 'mood' => 'idle');
            }

            if ($qtype === 'room_info') {
                $rn = strtoupper(trim(sanitize_text_field($params['room_number'] ?? '')));
                foreach ($dash['rooms'] as $r) {
                    if (strcasecmp($r['number'], $rn) === 0) {
                        $ab = $r['active_booking'] ?? null;
                        $info = "🏨 **Room {$r['number']}** ({$r['type']} • {$r['branch']})\n• Status: **" . strtoupper($r['status']) . "** | Rate: **₦" . number_format($r['rate']) . "/night**";
                        if ($ab) {
                            $info .= "\n• Guest: **{$ab['guest_name']}** ({$ab['guest_phone']})\n• Stay: {$ab['check_in']} → {$ab['check_out']} | Paid: ₦" . number_format($ab['amount_paid']) . " | Balance: ₦" . number_format($ab['balance_due']);
                        }
                        return array('reply' => $info, 'refresh' => false, 'mood' => 'success');
                    }
                }
                return array('reply' => "I didn't find Room **{$rn}** in the room rack.", 'refresh' => false, 'mood' => 'idle');
            }

            $s = $dash['stats'];
            return array(
                'reply'   => "📊 **Reception Live Summary ({$dash['today']}):**\n• Occupancy: **{$s['occupancy_rate']}%** ({$s['occupied']} occupied / {$s['available']} available / {$s['reserved']} reserved)\n• Today's Check-Ins: **{$s['today_checkins']}** | Check-Outs: **{$s['today_checkouts']}**\n• Today's Revenue: **₦" . number_format($s['today_revenue']) . "**\n• Total Unpaid Balances: **₦" . number_format($s['total_balance_due']) . "**",
                'refresh' => false,
                'mood'    => 'success',
            );

        // -----------------------------------------------------------------
        // BAR: CREATE ORDER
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
                    if (strtolower($p['name']) === $needle || stripos($p['name'], $needle) !== false) {
                        $found = $p;
                        break;
                    }
                }
                if ($found) {
                    $sub = floatval($found['price']) * $qty;
                    $order_items[] = array(
                        'id'       => intval($found['id']),
                        'name'     => $found['name'],
                        'category' => $found['category'],
                        'price'    => floatval($found['price']),
                        'qty'      => $qty,
                        'subtotal' => $sub,
                    );
                    $total_qty    += $qty;
                    $total_amount += $sub;
                }
            }

            if (empty($order_items)) {
                return array('reply' => 'I could not match those drink names to your Bar menu. Example: `"Sell 2 Heineken and 1 Coke pos"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $receipt_no = 'BAR-' . date('ymd') . '-' . strtoupper(wp_generate_password(4, false, false));
            $wpdb->insert($table_orders, array(
                'receipt_no'     => $receipt_no,
                'items_json'     => wp_json_encode($order_items),
                'total_items'    => $total_qty,
                'total_amount'   => $total_amount,
                'payment_method' => $pay_method,
                'staff_name'     => $staff_name ?: 'Bar Staff',
                'customer_name'  => $customer_name,
                'table_number'   => $room_number ? ('Room ' . $room_number) : 'Bar Counter',
                'room_number'    => $room_number,
                'status'         => 'completed',
                'created_at'     => current_time('mysql'),
            ));

            foreach ($order_items as $oi) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table_products SET current_stock = GREATEST(0, current_stock - %d), total_sold = total_sold + %d WHERE id = %d",
                    $oi['qty'], $oi['qty'], $oi['id']
                ));
            }

            $summary_lines = array_map(function ($oi) {
                return "• {$oi['qty']}× **{$oi['name']}** — ₦" . number_format($oi['subtotal']);
            }, $order_items);

            return array(
                'reply'   => "✅ Bar Order Saved (`{$receipt_no}`):\n" . implode("\n", $summary_lines) . "\n• Total: **₦" . number_format($total_amount) . "** (" . strtoupper($pay_method) . ")" . ($room_number ? " • Room {$room_number}" : ''),
                'refresh' => true,
                'mood'    => 'success',
                'badge'   => '₦' . number_format($total_amount) . ' Sold',
            );

        // -----------------------------------------------------------------
        // BAR: UPDATE STOCK / BREAKAGE
        // -----------------------------------------------------------------
        case 'bar_update_stock':
            $table_products = $wpdb->prefix . 'kc_bar_products';
            $all_products   = $wpdb->get_results("SELECT * FROM $table_products WHERE is_active = 1", ARRAY_A);
            $matched        = kc_staff_ai_match_catalog_items($params['item_name'] ?? '', $all_products, 'name');
            $qty            = max(1, intval($params['qty'] ?? 1));
            $mode           = ($params['mode'] ?? 'add') === 'breakage' ? 'breakage' : 'add';

            if (empty($matched)) {
                return array('reply' => 'Which drink should I update? Try `"Restock 24 Heineken"` or `"Log 2 broken Star"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $prod = $matched[0]['row'];
            if ($matched[0]['qty'] > 1) $qty = intval($matched[0]['qty']);

            if ($mode === 'breakage') {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table_products SET current_stock = GREATEST(0, current_stock - %d), breakage = breakage + %d WHERE id = %d",
                    $qty, $qty, $prod['id']
                ));
                return array(
                    'reply'   => "✅ Logged **{$qty} broken {$prod['name']}** and deducted from current stock.",
                    'refresh' => true,
                    'mood'    => 'success',
                    'badge'   => "Breakage: -{$qty} {$prod['name']}",
                );
            } else {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table_products SET new_stock = new_stock + %d, current_stock = current_stock + %d WHERE id = %d",
                    $qty, $qty, $prod['id']
                ));
                $new_qty = intval($prod['current_stock']) + $qty;
                return array(
                    'reply'   => "✅ Restocked **+{$qty} {$prod['name']}**! New stock balance: **{$new_qty}**.",
                    'refresh' => true,
                    'mood'    => 'success',
                    'badge'   => "+{$qty} {$prod['name']}",
                );
            }

        // -----------------------------------------------------------------
        // BAR: QUERIES
        // -----------------------------------------------------------------
        case 'bar_query':
            $table_products = $wpdb->prefix . 'kc_bar_products';
            $table_orders   = $wpdb->prefix . 'kc_bar_orders';
            $qtype          = sanitize_key($params['query_type'] ?? 'today_sales');

            if ($qtype === 'low_stock') {
                $low = $wpdb->get_results("SELECT name, current_stock FROM $table_products WHERE is_active = 1 AND current_stock <= 6 ORDER BY current_stock ASC LIMIT 15", ARRAY_A);
                if (empty($low)) {
                    return array('reply' => '✅ All bar drinks are well stocked right now!', 'refresh' => false, 'mood' => 'success');
                }
                $lines = array_map(function ($r) {
                    return "• **{$r['name']}** — {$r['current_stock']} left" . ($r['current_stock'] <= 0 ? ' (OUT)' : '');
                }, $low);
                return array('reply' => "⚠️ **Low Stock Drinks (≤6 left):**\n" . implode("\n", $lines), 'refresh' => false, 'mood' => 'idle');
            }

            if ($qtype === 'stock_check') {
                $all = $wpdb->get_results("SELECT * FROM $table_products WHERE is_active = 1", ARRAY_A);
                $m   = kc_staff_ai_match_catalog_items($params['item_name'] ?? '', $all, 'name');
                if (!empty($m)) {
                    $p = $m[0]['row'];
                    return array('reply' => "🍾 **{$p['name']}**: **{$p['current_stock']}** in stock • Price: **₦" . number_format($p['price']) . "** • Sold: {$p['total_sold']}", 'refresh' => false, 'mood' => 'success');
                }
            }

            $sum = $wpdb->get_row($wpdb->prepare(
                "SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as rev, COALESCE(SUM(total_items),0) as items FROM $table_orders WHERE DATE(created_at) = %s AND status = 'completed'",
                $today
            ), ARRAY_A);
            return array(
                'reply'   => "🍸 **Bar Sales Today ({$today}):**\n• Orders: **" . intval($sum['cnt']) . "** | Drinks Sold: **" . intval($sum['items']) . "**\n• Total Revenue: **₦" . number_format(floatval($sum['rev'])) . "**",
                'refresh' => false,
                'mood'    => 'success',
            );

        // -----------------------------------------------------------------
        // KITCHEN: CREATE ORDER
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
                    if (strtolower($p['name']) === $needle || stripos($p['name'], $needle) !== false) {
                        $found = $p;
                        break;
                    }
                }
                if ($found) {
                    $sub = floatval($found['price']) * $qty;
                    $order_items[] = array(
                        'id'       => intval($found['id']),
                        'name'     => $found['name'],
                        'category' => $found['category'],
                        'price'    => floatval($found['price']),
                        'qty'      => $qty,
                        'subtotal' => $sub,
                    );
                    $total_qty    += $qty;
                    $total_amount += $sub;
                }
            }

            if (empty($order_items)) {
                return array('reply' => 'I could not match those dish names to your Kitchen menu. Try `"Order 2 Jollof Rice cash"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $receipt_no = 'KIT-' . date('ymd') . '-' . strtoupper(wp_generate_password(4, false, false));
            $wpdb->insert($table_orders, array(
                'receipt_no'     => $receipt_no,
                'items_json'     => wp_json_encode($order_items),
                'total_items'    => $total_qty,
                'total_amount'   => $total_amount,
                'payment_method' => $pay_method,
                'staff_name'     => $staff_name ?: 'Kitchen Chef',
                'customer_name'  => $customer_name,
                'table_number'   => $room_number ? ('Room ' . $room_number) : 'Restaurant Table',
                'room_number'    => $room_number,
                'status'         => 'completed',
                'created_at'     => current_time('mysql'),
            ));

            foreach ($order_items as $oi) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table_products SET current_stock = GREATEST(0, current_stock - %d), total_sold = total_sold + %d WHERE id = %d",
                    $oi['qty'], $oi['qty'], $oi['id']
                ));
            }

            $lines = array_map(function ($oi) {
                return "• {$oi['qty']}× **{$oi['name']}** — ₦" . number_format($oi['subtotal']);
            }, $order_items);

            return array(
                'reply'   => "✅ Kitchen Order Saved (`{$receipt_no}`):\n" . implode("\n", $lines) . "\n• Total: **₦" . number_format($total_amount) . "** (" . strtoupper($pay_method) . ")" . ($room_number ? " • Room {$room_number}" : ''),
                'refresh' => true,
                'mood'    => 'success',
                'badge'   => '₦' . number_format($total_amount) . ' Order',
            );

        // -----------------------------------------------------------------
        // KITCHEN: ADJUST RAW STOCK
        // -----------------------------------------------------------------
        case 'kitchen_adjust_raw_stock':
            $table_raw = $wpdb->prefix . 'kc_kitchen_raw_stocks';
            $rows      = $wpdb->get_results("SELECT * FROM $table_raw WHERE is_active = 1", ARRAY_A);
            $matched   = kc_staff_ai_match_catalog_items($params['item_name'] ?? '', $rows, 'name');
            $delta     = floatval($params['delta'] ?? 0);

            if (empty($matched) || $delta == 0.0) {
                return array('reply' => 'Tell me the raw stock item and quantity — e.g. `"Add 5 rice to raw stock"` or `"Use 2 chicken from raw stock"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $item    = $matched[0]['row'];
            $new_qty = max(0.0, floatval($item['current_qty']) + $delta);
            $wpdb->update($table_raw, array(
                'current_qty'     => $new_qty,
                'last_updated_by' => $staff_name ?: 'Cameo AI',
                'updated_at'      => current_time('mysql'),
            ), array('id' => $item['id']));

            $sign_str = $delta > 0 ? ('+' . $delta) : (string) $delta;
            return array(
                'reply'   => "✅ Updated raw stock **{$item['name']}** ({$sign_str} {$item['unit']}). New balance: **{$new_qty} {$item['unit']}**.",
                'refresh' => true,
                'mood'    => 'success',
                'badge'   => "{$item['name']}: {$new_qty} {$item['unit']}",
            );

        // -----------------------------------------------------------------
        // KITCHEN: QUERIES
        // -----------------------------------------------------------------
        case 'kitchen_query':
            $qtype        = sanitize_key($params['query_type'] ?? 'today_sales');
            $table_orders = $wpdb->prefix . 'kc_kitchen_orders';
            $table_raw    = $wpdb->prefix . 'kc_kitchen_raw_stocks';
            $table_prod   = $wpdb->prefix . 'kc_kitchen_products';

            if ($qtype === 'low_raw_stock') {
                $low = $wpdb->get_results("SELECT name, current_qty, unit, min_threshold FROM $table_raw WHERE is_active = 1 AND current_qty <= min_threshold ORDER BY current_qty ASC LIMIT 15", ARRAY_A);
                if (empty($low)) {
                    return array('reply' => '✅ All Kitchen raw stock items are above threshold!', 'refresh' => false, 'mood' => 'success');
                }
                $lines = array_map(function ($r) {
                    return "• **{$r['name']}** — {$r['current_qty']} {$r['unit']} (min {$r['min_threshold']})";
                }, $low);
                return array('reply' => "⚠️ **Low Kitchen Raw Stock:**\n" . implode("\n", $lines), 'refresh' => false, 'mood' => 'idle');
            }

            if ($qtype === 'menu_prices') {
                $dishes = $wpdb->get_results("SELECT name, price FROM $table_prod WHERE is_active = 1 ORDER BY name ASC LIMIT 15", ARRAY_A);
                $lines  = array_map(function ($d) { return "• **{$d['name']}** — ₦" . number_format($d['price']); }, $dishes);
                return array('reply' => "🍽️ **Kitchen Menu Sample:**\n" . implode("\n", $lines), 'refresh' => false, 'mood' => 'success');
            }

            $sum = $wpdb->get_row($wpdb->prepare(
                "SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as rev, COALESCE(SUM(total_items),0) as items FROM $table_orders WHERE DATE(created_at) = %s AND status = 'completed'",
                $today
            ), ARRAY_A);
            return array(
                'reply'   => "🍳 **Kitchen Sales Today ({$today}):**\n• Orders: **" . intval($sum['cnt']) . "** | Portions Sold: **" . intval($sum['items']) . "**\n• Total Revenue: **₦" . number_format(floatval($sum['rev'])) . "**",
                'refresh' => false,
                'mood'    => 'success',
            );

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
                return array('reply' => 'I could not match that store item. Try `"Stock in 10 Rice"` or `"Issue 2 Vegetable Oil to Kitchen"`.', 'refresh' => false, 'mood' => 'idle');
            }

            $item = $matched[0]['row'];
            if ($matched[0]['qty'] > 0 && empty($params['qty'])) $qty = floatval($matched[0]['qty']);

            $cur = floatval($item['current_qty']);
            $new = ($mtype === 'in') ? ($cur + $qty) : max(0.0, $cur - $qty);

            $wpdb->update($table_items, array(
                'current_qty' => $new,
                'total_in'    => floatval($item['total_in']) + ($mtype === 'in' ? $qty : 0),
                'total_out'   => floatval($item['total_out']) + ($mtype === 'out' ? $qty : 0),
                'updated_at'  => current_time('mysql'),
            ), array('id' => $item['id']));

            $wpdb->insert($table_movs, array(
                'item_id'          => intval($item['id']),
                'item_name'        => $item['item_name'],
                'category'         => $item['category'],
                'unit'             => $item['unit'],
                'movement_type'    => $mtype,
                'qty'              => $qty,
                'balance_after'    => $new,
                'person_name'      => $person,
                'department'       => $dept_target,
                'storekeeper_name' => $staff_name ?: 'Storekeeper',
                'notes'            => sanitize_text_field($params['notes'] ?? 'Recorded via Cameo AI'),
                'movement_date'    => $today,
            ));

            $verb = ($mtype === 'in') ? "Stocked IN **+{$qty}**" : "Issued OUT **-{$qty}** to **{$dept_target}**";
            return array(
                'reply'   => "✅ {$verb} {$item['unit']} of **{$item['item_name']}**.\n• Remaining Store Balance: **{$new} {$item['unit']}**",
                'refresh' => true,
                'mood'    => 'success',
                'badge'   => ($mtype === 'in' ? '+' : '-') . "{$qty} {$item['item_name']}",
            );

        // -----------------------------------------------------------------
        // STOREKEEPER: ADD ITEM
        // -----------------------------------------------------------------
        case 'store_add_item':
            $table_items = $wpdb->prefix . 'kc_store_items';
            $item_name   = sanitize_text_field($params['item_name'] ?? '');
            if ($item_name === '') {
                return array('reply' => 'Tell me the item name to add — e.g. `"Add item Bleach unit Gallons qty 10"`.', 'refresh' => false, 'mood' => 'idle');
            }
            $qty  = max(0.0, floatval($params['qty'] ?? 0));
            $unit = sanitize_text_field($params['unit'] ?? 'Pieces');
            $cat  = sanitize_text_field($params['category'] ?? 'General Store');
            $min  = max(1.0, floatval($params['reorder_level'] ?? 5));

            $wpdb->insert($table_items, array(
                'item_name'     => $item_name,
                'category'      => $cat,
                'unit'          => $unit,
                'current_qty'   => $qty,
                'reorder_level' => $min,
                'total_in'      => $qty,
                'total_out'     => 0,
            ));

            return array(
                'reply'   => "✅ Added **{$item_name}** to Store Inventory ({$qty} {$unit}, reorder alert at {$min}).",
                'refresh' => true,
                'mood'    => 'success',
                'badge'   => "Added {$item_name}",
            );

        // -----------------------------------------------------------------
        // STOREKEEPER: QUERIES
        // -----------------------------------------------------------------
        case 'store_query':
            $table_items = $wpdb->prefix . 'kc_store_items';
            $qtype       = sanitize_key($params['query_type'] ?? 'summary');

            if ($qtype === 'low_stock') {
                $low = $wpdb->get_results("SELECT item_name, current_qty, reorder_level, unit FROM $table_items WHERE is_active = 1 AND current_qty <= reorder_level ORDER BY current_qty ASC LIMIT 15", ARRAY_A);
                if (empty($low)) {
                    return array('reply' => '✅ Store is healthy — no items are low or out of stock!', 'refresh' => false, 'mood' => 'success');
                }
                $lines = array_map(function ($r) {
                    $tag = floatval($r['current_qty']) <= 0 ? '🔴 RAN OUT' : '🟡 LOW';
                    return "• {$tag} **{$r['item_name']}** — {$r['current_qty']} {$r['unit']} (min {$r['reorder_level']})";
                }, $low);
                return array('reply' => "🛒 **Items to Buy / Low Store Stock (" . count($low) . "):**\n" . implode("\n", $lines), 'refresh' => false, 'mood' => 'idle');
            }

            if ($qtype === 'item_check') {
                $all = $wpdb->get_results("SELECT * FROM $table_items WHERE is_active = 1", ARRAY_A);
                $m   = kc_staff_ai_match_catalog_items($params['item_name'] ?? '', $all, 'item_name');
                if (!empty($m)) {
                    $it = $m[0]['row'];
                    return array('reply' => "📦 **{$it['item_name']}**: **{$it['current_qty']} {$it['unit']}** left (Reorder level: {$it['reorder_level']} | Total In: {$it['total_in']} | Total Out: {$it['total_out']})", 'refresh' => false, 'mood' => 'success');
                }
            }

            $cnt = intval($wpdb->get_var("SELECT COUNT(*) FROM $table_items WHERE is_active = 1"));
            $out = intval($wpdb->get_var("SELECT COUNT(*) FROM $table_items WHERE is_active = 1 AND current_qty <= 0"));
            $low = intval($wpdb->get_var("SELECT COUNT(*) FROM $table_items WHERE is_active = 1 AND current_qty > 0 AND current_qty <= reorder_level"));
            return array(
                'reply'   => "📦 **Storekeeper Live Overview:**\n• Total Active Items: **{$cnt}**\n• 🔴 Out of Stock: **{$out}**\n• 🟡 Low Stock (About to Finish): **{$low}**",
                'refresh' => false,
                'mood'    => 'success',
            );

        // -----------------------------------------------------------------
        // METRICS / EXECUTIVE SUMMARY
        // -----------------------------------------------------------------
        case 'metrics_summary':
            $period    = sanitize_key($params['period'] ?? 'today');
            $start_sql = ($period === 'month') ? (date('Y-m-01', strtotime($today)) . ' 00:00:00') : (($period === 'all') ? '2020-01-01 00:00:00' : ($today . ' 00:00:00'));
            $label     = ($period === 'month') ? date('F Y', strtotime($today)) : (($period === 'all') ? 'All Time' : "Today ({$today})");

            $t_hotel = $wpdb->prefix . 'kc_hotel_bookings';
            $t_bar   = $wpdb->prefix . 'kc_bar_orders';
            $t_kit   = $wpdb->prefix . 'kc_kitchen_orders';
            $t_store = $wpdb->prefix . 'kc_store_items';

            $hotel_rev = floatval($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount_paid),0) FROM $t_hotel WHERE created_at >= %s AND booking_status != 'cancelled'", $start_sql)));
            $hotel_bal = floatval($wpdb->get_var("SELECT COALESCE(SUM(balance_due),0) FROM $t_hotel WHERE balance_due > 0 AND booking_status != 'cancelled'"));
            $bar_rev   = floatval($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(total_amount),0) FROM $t_bar WHERE created_at >= %s AND status = 'completed'", $start_sql)));
            $kit_rev   = floatval($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(total_amount),0) FROM $t_kit WHERE created_at >= %s AND status = 'completed'", $start_sql)));
            $grand     = $hotel_rev + $bar_rev + $kit_rev;
            $low_store = intval($wpdb->get_var("SELECT COUNT(*) FROM $t_store WHERE is_active = 1 AND current_qty <= reorder_level"));

            return array(
                'reply'   => "📈 **Kelvin Cameo Executive Summary ({$label}):**\n• 💎 Grand Revenue: **₦" . number_format($grand) . "**\n• 🏨 Reception: **₦" . number_format($hotel_rev) . "** (Unpaid Balances: ₦" . number_format($hotel_bal) . ")\n• 🍸 Bar: **₦" . number_format($bar_rev) . "**\n• 🍳 Kitchen: **₦" . number_format($kit_rev) . "**\n• 🛒 Store Low/Out-of-Stock Alerts: **{$low_store} item(s)**",
                'refresh' => false,
                'mood'    => 'success',
            );

        // -----------------------------------------------------------------
        // HELP / FALLBACK
        // -----------------------------------------------------------------
        default:
            $examples = array(
                'reception'   => "• `\"Check in Chief Emeka room 401 2 nights 90000 cash\"`\n• `\"Record payment 45000 pos for room 401\"`\n• `\"Check out room 401\"`\n• `\"Mark room 403 cleaning\"` or `\"Set room 403 available\"`\n• `\"Show available rooms\"` / `\"Unpaid balances\"` / `\"Today's summary\"`",
                'bar'         => "• `\"Sell 2 Heineken and 1 Coke pos room 401\"`\n• `\"Restock 24 Heineken\"`\n• `\"Log 2 broken Star\"`\n• `\"Bar sales today\"` / `\"Low stock drinks\"`",
                'kitchen'     => "• `\"Order 2 Jollof Rice and 1 Pepper Soup transfer room 405\"`\n• `\"Add 5 Rice to raw stock\"` or `\"Use 2 Chicken from raw stock\"`\n• `\"Kitchen sales today\"` / `\"Low raw stock\"`",
                'storekeeper' => "• `\"Stock in 10 Rice\"`\n• `\"Issue 2 Vegetable Oil to Kitchen\"`\n• `\"Add item Bleach unit Gallons qty 10\"`\n• `\"Items to buy\"` / `\"Store summary\"`",
                'metrics'     => "• `\"Today's summary\"` / `\"Monthly report\"`\n• `\"Unpaid balances\"` / `\"Available rooms\"`\n• `\"Bar sales today\"` / `\"Kitchen sales today\"` / `\"Low stock\"`",
            );
            $ex = $examples[$department] ?? $examples['reception'];
            $custom = !empty($plan['reply']) ? ($plan['reply'] . "\n\n") : '';
            return array(
                'reply'   => $custom . "👋 Hi! I'm **Cameo AI**, your Kelvin Cameo staff assistant. Just type or tap the mic 🎙️ and tell me what to do:\n{$ex}",
                'refresh' => false,
                'mood'    => 'idle',
            );
    }
}

// =============================================================================
// 7. ANIMATED STICKER WIDGET RENDERER (EMBEDDED ON ALL 5 STAFF DASHBOARDS)
// =============================================================================

function kc_render_staff_assistant($department = 'reception') {
    $department   = sanitize_key($department);
    $ajax_url     = admin_url('admin-ajax.php');
    $has_gemini   = !empty(trim((string) get_option('kc_staff_ai_gemini_key', '')));
    $is_wp_admin  = is_user_logged_in() && current_user_can('manage_options');
    $dept_labels  = array(
        'reception'   => 'Reception Desk AI',
        'bar'         => 'Bar & Lounge AI',
        'kitchen'     => 'Kitchen & Pantry AI',
        'storekeeper' => 'Storekeeper AI',
        'metrics'     => 'Executive Manager AI',
    );
    $dept_title = $dept_labels[$department] ?? 'Kelvin Cameo AI';

    $quick_chips = array(
        'reception' => array(
            array('label' => '🟢 Available rooms',   'cmd' => 'Show available rooms', 'send' => true),
            array('label' => '📊 Today summary',     'cmd' => "Today's summary", 'send' => true),
            array('label' => '💰 Unpaid balances',   'cmd' => 'Show unpaid balances', 'send' => true),
            array('label' => '🛏️ Check in guest',    'cmd' => 'Check in [Guest Name] room [No] 1 night [Amount] cash', 'send' => false),
            array('label' => '🚪 Check out room',    'cmd' => 'Check out room ', 'send' => false),
        ),
        'bar' => array(
            array('label' => '🍸 Bar sales today',   'cmd' => 'Bar sales today', 'send' => true),
            array('label' => '⚠️ Low stock drinks',  'cmd' => 'Low stock drinks', 'send' => true),
            array('label' => '🧾 Sell drinks',       'cmd' => 'Sell 2 Heineken pos', 'send' => false),
            array('label' => '📦 Restock drink',     'cmd' => 'Restock 24 ', 'send' => false),
        ),
        'kitchen' => array(
            array('label' => '🍳 Kitchen sales',     'cmd' => 'Kitchen sales today', 'send' => true),
            array('label' => '⚠️ Low raw stock',     'cmd' => 'Low raw stock', 'send' => true),
            array('label' => '🍽️ Record order',      'cmd' => 'Order 2 Jollof Rice pos', 'send' => false),
            array('label' => '🥬 Update raw stock',  'cmd' => 'Use 2 Chicken from raw stock', 'send' => false),
        ),
        'storekeeper' => array(
            array('label' => '🛒 Items to buy',      'cmd' => 'Items to buy', 'send' => true),
            array('label' => '📦 Store summary',     'cmd' => 'Store summary', 'send' => true),
            array('label' => '📥 Stock in item',     'cmd' => 'Stock in 5 ', 'send' => false),
            array('label' => '📤 Issue to Kitchen',  'cmd' => 'Issue 2  to Kitchen', 'send' => false),
        ),
        'metrics' => array(
            array('label' => '📈 Today revenue',     'cmd' => "Today's executive summary", 'send' => true),
            array('label' => '📅 Monthly report',    'cmd' => 'Monthly report', 'send' => true),
            array('label' => '💰 Unpaid balances',   'cmd' => 'Show unpaid balances', 'send' => true),
            array('label' => '🛒 Store low stock',   'cmd' => 'Items to buy', 'send' => true),
        ),
    );
    $chips = $quick_chips[$department] ?? $quick_chips['reception'];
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
      #kcAiStickerRoot.kc-ai-unlocked {
        display: flex;
      }
      #kcAiStickerRoot * {
        box-sizing: border-box;
      }

      /* STICKER LAUNCHER BUTTON */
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

      /* SPEECH BUBBLE PROMPT */
      .kc-ai-speech-pill {
        background: #ffffff;
        color: #0c4a6e;
        border: 2px solid #38bdf8;
        border-radius: 18px 18px 4px 18px;
        padding: 8px 14px;
        font-size: 12.5px;
        font-weight: 700;
        box-shadow: 0 8px 24px rgba(2, 132, 199, 0.22);
        cursor: pointer;
        white-space: nowrap;
        display: flex;
        align-items: center;
        gap: 6px;
        animation: kcPillFloat 3.4s ease-in-out infinite;
        transition: transform 0.2s ease, opacity 0.2s ease;
      }
      .kc-ai-speech-pill:hover {
        transform: translateY(-2px) scale(1.02);
        background: #f0f9ff;
      }
      .kc-ai-speech-pill.kc-hidden {
        opacity: 0;
        pointer-events: none;
        transform: scale(0.85);
      }
      .kc-ai-speech-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #10b981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
      }
      @keyframes kcPillFloat {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-4px); }
      }

      /* DIE-CUT STICKER BUTTON */
      .kc-ai-sticker-btn {
        width: 84px;
        height: 84px;
        border: none;
        background: transparent;
        padding: 0;
        cursor: pointer;
        position: relative;
        outline: none;
        animation: kcStickerFloat 3.2s ease-in-out infinite;
        transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
      }
      .kc-ai-sticker-btn:hover {
        transform: scale(1.1) rotate(-4deg);
      }
      .kc-ai-sticker-btn:active {
        transform: scale(0.95);
      }
      .kc-ai-sticker-btn svg {
        width: 100%;
        height: 100%;
        overflow: visible;
        filter: drop-shadow(0 8px 14px rgba(2, 132, 199, 0.34));
      }

      /* STICKER STATE ANIMATIONS */
      @keyframes kcStickerFloat {
        0%, 100% { transform: translateY(0px) rotate(-2deg); }
        50% { transform: translateY(-7px) rotate(2deg); }
      }
      .kc-ai-sticker-btn[data-mood="working"] {
        animation: kcStickerWork 0.7s ease-in-out infinite;
      }
      @keyframes kcStickerWork {
        0%, 100% { transform: translateY(0) rotate(-6deg) scale(1.04); }
        50% { transform: translateY(-8px) rotate(6deg) scale(1.08); }
      }
      .kc-ai-sticker-btn[data-mood="listening"] {
        animation: kcStickerListen 0.9s ease-in-out infinite;
      }
      @keyframes kcStickerListen {
        0%, 100% { transform: scale(1.05) rotate(0deg); }
        50% { transform: scale(1.13) rotate(-3deg); }
      }
      .kc-ai-sticker-btn[data-mood="success"] {
        animation: kcStickerCelebrate 0.6s ease-in-out 2;
      }
      @keyframes kcStickerCelebrate {
        0%, 100% { transform: translateY(0) scale(1); }
        40% { transform: translateY(-16px) scale(1.14) rotate(6deg); }
        70% { transform: translateY(-4px) scale(1.04) rotate(-5deg); }
      }

      /* SVG INTERNAL ANIMATIONS */
      .kc-mascot-eyes {
        transform-origin: 50px 52px;
        animation: kcMascotBlink 4.2s infinite;
      }
      @keyframes kcMascotBlink {
        0%, 44%, 48%, 100% { transform: scaleY(1); }
        46% { transform: scaleY(0.08); }
      }
      .kc-mascot-hand {
        transform-origin: 80px 64px;
        animation: kcMascotWave 2.8s ease-in-out infinite;
      }
      @keyframes kcMascotWave {
        0%, 60%, 100% { transform: rotate(0deg); }
        68% { transform: rotate(-22deg); }
        76% { transform: rotate(12deg); }
        84% { transform: rotate(-18deg); }
        92% { transform: rotate(0deg); }
      }
      .kc-mascot-sparkle {
        transform-origin: center;
        animation: kcSparkleTwinkle 2.2s ease-in-out infinite;
      }
      .kc-mascot-sparkle-2 {
        animation-delay: 0.9s;
      }
      @keyframes kcSparkleTwinkle {
        0%, 100% { opacity: 0.45; transform: scale(0.8); }
        50% { opacity: 1; transform: scale(1.2); }
      }

      /* LISTENING SOUNDWAVE RING */
      .kc-ai-ring {
        position: absolute;
        inset: 4px;
        border-radius: 50%;
        border: 3px solid #38bdf8;
        opacity: 0;
        pointer-events: none;
      }
      .kc-ai-sticker-btn[data-mood="listening"] .kc-ai-ring {
        animation: kcSoundRing 1.3s ease-out infinite;
      }
      @keyframes kcSoundRing {
        0% { transform: scale(0.85); opacity: 0.9; }
        100% { transform: scale(1.55); opacity: 0; }
      }

      /* FLOATING CHAT DRAWER */
      .kc-ai-drawer {
        width: 390px;
        max-width: calc(100vw - 24px);
        height: 540px;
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
        animation: kcDrawerOpen 0.25s cubic-bezier(0.34, 1.4, 0.64, 1);
      }
      .kc-ai-drawer.kc-open {
        display: flex;
      }
      @keyframes kcDrawerOpen {
        0% { opacity: 0; transform: scale(0.86) translateY(16px); }
        100% { opacity: 1; transform: scale(1) translateY(0); }
      }

      .kc-ai-header {
        background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 60%, #38bdf8 100%);
        color: #ffffff;
        padding: 13px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 3px solid #f59e0b;
      }
      .kc-ai-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
      }
      .kc-ai-mini-badge {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 10px rgba(2, 132, 199, 0.25);
        flex-shrink: 0;
      }
      .kc-ai-header-title {
        font-size: 14.5px;
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: -0.2px;
      }
      .kc-ai-header-sub {
        font-size: 11px;
        color: #e0f2fe;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 5px;
      }
      .kc-ai-header-actions {
        display: flex;
        align-items: center;
        gap: 6px;
      }
      .kc-ai-icon-btn {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        border: 1px solid rgba(255, 255, 255, 0.35);
        background: rgba(255, 255, 255, 0.16);
        color: #ffffff;
        font-size: 14px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.15s;
      }
      .kc-ai-icon-btn:hover {
        background: rgba(255, 255, 255, 0.3);
      }

      /* OPTIONAL GEMINI SETTINGS BAR */
      .kc-ai-settings-bar {
        background: #f0f9ff;
        border-bottom: 1px solid #bae6fd;
        padding: 10px 14px;
        display: none;
        flex-direction: column;
        gap: 6px;
        font-size: 12px;
        color: #0c4a6e;
      }
      .kc-ai-settings-bar.kc-open {
        display: flex;
      }
      .kc-ai-settings-row {
        display: flex;
        gap: 6px;
      }
      .kc-ai-settings-row input {
        flex: 1;
        padding: 6px 9px;
        border: 1px solid #7dd3fc;
        border-radius: 8px;
        font-size: 12px;
        color: #0f172a;
        background: #ffffff;
      }
      .kc-ai-settings-row button {
        padding: 6px 12px;
        border: none;
        border-radius: 8px;
        background: #0284c7;
        color: #ffffff;
        font-weight: 700;
        font-size: 12px;
        cursor: pointer;
      }

      /* MESSAGES FEED */
      .kc-ai-messages {
        flex: 1;
        overflow-y: auto;
        padding: 14px;
        background: #f0f9ff;
        display: flex;
        flex-direction: column;
        gap: 10px;
      }
      .kc-ai-msg {
        max-width: 88%;
        padding: 10px 13px;
        border-radius: 15px;
        font-size: 13px;
        line-height: 1.48;
        word-wrap: break-word;
        white-space: pre-line;
      }
      .kc-ai-msg-bot {
        align-self: flex-start;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #bae6fd;
        border-bottom-left-radius: 4px;
        box-shadow: 0 2px 8px rgba(2, 132, 199, 0.08);
      }
      .kc-ai-msg-user {
        align-self: flex-end;
        background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%);
        color: #ffffff;
        border-bottom-right-radius: 4px;
        font-weight: 600;
      }
      .kc-ai-action-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 7px;
        padding: 3px 9px;
        border-radius: 20px;
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #6ee7b7;
        font-size: 11px;
        font-weight: 700;
      }

      /* QUICK CHIPS */
      .kc-ai-chips {
        padding: 8px 12px;
        background: #ffffff;
        border-top: 1px solid #e0f2fe;
        display: flex;
        gap: 6px;
        overflow-x: auto;
        scrollbar-width: none;
      }
      .kc-ai-chips::-webkit-scrollbar { display: none; }
      .kc-ai-chip {
        flex-shrink: 0;
        padding: 5px 11px;
        border-radius: 20px;
        border: 1px solid #bae6fd;
        background: #f0f9ff;
        color: #0369a1;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s;
      }
      .kc-ai-chip:hover {
        background: #0284c7;
        color: #ffffff;
        border-color: #0284c7;
      }

      /* INPUT BAR */
      .kc-ai-composer {
        padding: 10px 12px;
        background: #ffffff;
        border-top: 1px solid #e0f2fe;
        display: flex;
        align-items: center;
        gap: 8px;
      }
      .kc-ai-input {
        flex: 1;
        padding: 10px 13px;
        border-radius: 13px;
        border: 1.5px solid #bae6fd;
        background: #f8fafc;
        color: #0f172a;
        font-size: 13px;
        outline: none;
        transition: border-color 0.15s, background 0.15s;
      }
      .kc-ai-input:focus {
        border-color: #0284c7;
        background: #ffffff;
      }
      .kc-ai-mic-btn {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        border: 1.5px solid #bae6fd;
        background: #f0f9ff;
        color: #0284c7;
        font-size: 16px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.15s;
      }
      .kc-ai-mic-btn.kc-recording {
        background: #ef4444;
        color: #ffffff;
        border-color: #dc2626;
        animation: kcStickerListen 0.8s infinite;
      }
      .kc-ai-send-btn {
        width: 40px;
        height: 38px;
        border-radius: 12px;
        border: none;
        background: linear-gradient(135deg, #f59e0b 0%, #f25c05 100%);
        color: #ffffff;
        font-size: 15px;
        font-weight: 800;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(245, 158, 11, 0.35);
      }
      .kc-ai-send-btn:disabled {
        opacity: 0.55;
        cursor: not-allowed;
      }

      @media print {
        #kcAiStickerRoot { display: none !important; }
      }
      @media (max-width: 520px) {
        #kcAiStickerRoot { right: 12px; bottom: 12px; }
        .kc-ai-sticker-btn { width: 72px; height: 72px; }
        .kc-ai-speech-pill { display: none; }
      }
    </style>

    <div id="kcAiStickerRoot" data-department="<?php echo esc_attr($department); ?>">
      <!-- CHAT DRAWER -->
      <div class="kc-ai-drawer" id="kcAiDrawer">
        <div class="kc-ai-header">
          <div class="kc-ai-header-left">
            <div class="kc-ai-mini-badge" aria-hidden="true">
              <svg viewBox="0 0 100 100" width="32" height="32">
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
                <span id="kcAiEngineStatus"><?php echo $has_gemini ? 'Gemini AI + Live Actions' : 'Instant Live Actions Ready'; ?></span>
              </div>
            </div>
          </div>
          <div class="kc-ai-header-actions">
            <button type="button" class="kc-ai-icon-btn" id="kcAiSettingsToggle" title="Admin AI Settings (Optional Gemini Key)">⚙️</button>
            <button type="button" class="kc-ai-icon-btn" id="kcAiCloseBtn" title="Minimize to sticker">&times;</button>
          </div>
        </div>

        <!-- OPTIONAL ADMIN GEMINI KEY PANEL -->
        <div class="kc-ai-settings-bar" id="kcAiSettingsBar">
          <div><strong>Optional Gemini AI Upgrade (Admin 1122):</strong> Cameo AI already executes commands out of the box. Paste a Gemini API key to unlock full conversational AI too.</div>
          <div class="kc-ai-settings-row">
            <input type="password" id="kcAiGeminiKeyInput" placeholder="AIza... (leave blank to use built-in engine)">
            <input type="password" id="kcAiAdminPinInput" placeholder="Admin PIN" style="max-width:90px;">
            <button type="button" id="kcAiSaveKeyBtn">Save</button>
          </div>
        </div>

        <!-- CHAT MESSAGES -->
        <div class="kc-ai-messages" id="kcAiMessages">
          <div class="kc-ai-msg kc-ai-msg-bot">
            👋 Welcome! I'm <strong>Cameo AI</strong> for <strong><?php echo esc_html($dept_title); ?></strong>.
Just type or tap 🎙️ and tell me what to do — I'll run it straight on your live dashboard!
          </div>
        </div>

        <!-- QUICK CHIPS -->
        <div class="kc-ai-chips" id="kcAiChips">
          <?php foreach ($chips as $chip) : ?>
            <button type="button" class="kc-ai-chip"
              data-cmd="<?php echo esc_attr($chip['cmd']); ?>"
              data-send="<?php echo $chip['send'] ? '1' : '0'; ?>">
              <?php echo esc_html($chip['label']); ?>
            </button>
          <?php endforeach; ?>
        </div>

        <!-- COMPOSER -->
        <form class="kc-ai-composer" id="kcAiForm">
          <button type="button" class="kc-ai-mic-btn" id="kcAiMicBtn" title="Speak command (Voice)">🎙️</button>
          <input type="text" class="kc-ai-input" id="kcAiInput" placeholder="Tell Cameo AI what to do..." autocomplete="off">
          <button type="submit" class="kc-ai-send-btn" id="kcAiSendBtn" title="Run command">➤</button>
        </form>
      </div>

      <!-- ANIMATED DIE-CUT STICKER MASCOT -->
      <div class="kc-ai-sticker-wrap">
        <div class="kc-ai-speech-pill" id="kcAiSpeechPill">
          <span class="kc-ai-speech-dot"></span>
          <span>Tell Cameo AI what to do ✨</span>
        </div>
        <button type="button" class="kc-ai-sticker-btn" id="kcAiStickerBtn" data-mood="idle" aria-label="Open Cameo AI Staff Assistant" title="Cameo AI Assistant">
          <span class="kc-ai-ring"></span>
          <!-- Self-contained Die-Cut Animated SVG Sticker -->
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

            <!-- White Die-Cut Sticker Backing -->
            <g stroke="#ffffff" stroke-width="11" stroke-linejoin="round" stroke-linecap="round" fill="#ffffff">
              <circle cx="54" cy="58" r="36"/>
              <path d="M36 27 L44 13 L54 23 L64 13 L72 27 Z"/>
              <circle cx="91" cy="58" r="10"/>
              <rect x="30" y="84" width="48" height="16" rx="8"/>
            </g>

            <!-- Sparkles -->
            <g class="kc-mascot-sparkle" fill="#f59e0b">
              <path d="M16 24 L18.5 18 L21 24 L27 26.5 L21 29 L18.5 35 L16 29 L10 26.5 Z"/>
            </g>
            <g class="kc-mascot-sparkle kc-mascot-sparkle-2" fill="#38bdf8">
              <path d="M92 20 L94 15 L96 20 L101 22 L96 24 L94 29 L92 24 L87 22 Z"/>
            </g>

            <!-- Waving Right Hand -->
            <g class="kc-mascot-hand">
              <circle cx="91" cy="58" r="9.5" fill="url(#kcStickerGold)" stroke="#ffffff" stroke-width="2.5"/>
              <circle cx="93" cy="55" r="2.2" fill="#fffbeb"/>
            </g>

            <!-- Mascot Head & Body -->
            <circle cx="54" cy="58" r="35" fill="url(#kcStickerSky)"/>
            <!-- Glossy highlight on head -->
            <ellipse cx="42" cy="36" rx="14" ry="7" fill="rgba(255,255,255,0.28)" transform="rotate(-18 42 36)"/>

            <!-- Solar Gold KC Crown -->
            <path d="M37 28 L44 14 L54 24 L64 14 L71 28 Z" fill="url(#kcStickerGold)" stroke="#ffffff" stroke-width="2" stroke-linejoin="round"/>
            <circle cx="54" cy="23" r="3" fill="#ffffff"/>

            <!-- Visor Screen -->
            <rect x="26" y="42" width="56" height="29" rx="14.5" fill="#082f49" stroke="#e0f2fe" stroke-width="2.5"/>

            <!-- Animated Blinking Eyes -->
            <g class="kc-mascot-eyes">
              <ellipse cx="42" cy="55" rx="5.2" ry="6.2" fill="#38bdf8"/>
              <circle cx="43.8" cy="52.8" r="2" fill="#ffffff"/>
              <ellipse cx="66" cy="55" rx="5.2" ry="6.2" fill="#38bdf8"/>
              <circle cx="67.8" cy="52.8" r="2" fill="#ffffff"/>
            </g>

            <!-- Rosy Cheeks & Happy Smile -->
            <ellipse cx="33" cy="61" rx="3.5" ry="2" fill="rgba(251, 146, 60, 0.65)"/>
            <ellipse cx="75" cy="61" rx="3.5" ry="2" fill="rgba(251, 146, 60, 0.65)"/>
            <path d="M47 63 Q54 69 61 63" stroke="#fde047" stroke-width="3.2" stroke-linecap="round" fill="none"/>

            <!-- Die-Cut "KC AI" Ribbon Badge -->
            <rect x="31" y="83" width="46" height="16" rx="8" fill="url(#kcStickerGold)" stroke="#ffffff" stroke-width="2"/>
            <text x="54" y="94.5" text-anchor="middle" font-size="9.5" font-weight="900" fill="#ffffff" letter-spacing="0.6">KC AI</text>
          </svg>
        </button>
      </div>
    </div>

    <script>
      (function() {
        const DEPT       = <?php echo wp_json_encode($department); ?>;
        const AJAX_URL   = <?php echo wp_json_encode($ajax_url); ?>;
        const IS_WP_ADMIN = <?php echo $is_wp_admin ? 'true' : 'false'; ?>;

        const root       = document.getElementById('kcAiStickerRoot');
        const drawer     = document.getElementById('kcAiDrawer');
        const stickerBtn = document.getElementById('kcAiStickerBtn');
        const speechPill = document.getElementById('kcAiSpeechPill');
        const closeBtn   = document.getElementById('kcAiCloseBtn');
        const form       = document.getElementById('kcAiForm');
        const input      = document.getElementById('kcAiInput');
        const sendBtn    = document.getElementById('kcAiSendBtn');
        const micBtn     = document.getElementById('kcAiMicBtn');
        const msgsEl     = document.getElementById('kcAiMessages');
        const chipsEl    = document.getElementById('kcAiChips');
        const settingsToggle = document.getElementById('kcAiSettingsToggle');
        const settingsBar    = document.getElementById('kcAiSettingsBar');
        const saveKeyBtn     = document.getElementById('kcAiSaveKeyBtn');
        const engineStatus   = document.getElementById('kcAiEngineStatus');

        if (!root || !stickerBtn) return;

        // -------------------------------------------------------------
        // 1. DETECT LOGGED-IN / UNLOCKED STATE PER DASHBOARD
        // -------------------------------------------------------------
        function isDashboardUnlocked() {
          if (IS_WP_ADMIN) return true;
          try {
            if (DEPT === 'reception') {
              const gate = document.getElementById('pinGateModal');
              const tok  = sessionStorage.getItem('kc_hotel_token');
              return Boolean(tok) && (!gate || !gate.classList.contains('active'));
            }
            if (DEPT === 'bar') {
              const gate = document.getElementById('pinLockOverlay');
              const tok  = sessionStorage.getItem('kc_bar_token');
              return Boolean(tok) && (!gate || getComputedStyle(gate).display === 'none');
            }
            if (DEPT === 'kitchen') {
              const gate = document.getElementById('pinOverlay');
              const tok  = sessionStorage.getItem('kc_kitchen_token');
              return Boolean(tok) && (!gate || getComputedStyle(gate).display === 'none');
            }
            if (DEPT === 'storekeeper') {
              const gate = document.getElementById('authGate');
              const sess = sessionStorage.getItem('kc_store_session');
              return Boolean(sess) && (!gate || getComputedStyle(gate).display === 'none');
            }
            if (DEPT === 'metrics') {
              const gate = document.getElementById('metricsPinOverlay');
              const tok  = sessionStorage.getItem('kc_metrics_token');
              return Boolean(tok) && (!gate || getComputedStyle(gate).display === 'none');
            }
          } catch (e) {}
          return false;
        }

        function syncVisibility() {
          const unlocked = isDashboardUnlocked();
          root.classList.toggle('kc-ai-unlocked', unlocked);
          if (!unlocked && drawer.classList.contains('kc-open')) {
            drawer.classList.remove('kc-open');
          }
        }

        // Observe PIN gate class/style changes immediately + lightweight poll fallback
        syncVisibility();
        setInterval(syncVisibility, 700);
        const gateIds = ['pinGateModal', 'pinLockOverlay', 'pinOverlay', 'authGate', 'metricsPinOverlay'];
        gateIds.forEach(id => {
          const el = document.getElementById(id);
          if (el && typeof MutationObserver !== 'undefined') {
            new MutationObserver(syncVisibility).observe(el, { attributes: true, attributeFilter: ['class', 'style'] });
          }
        });

        // -------------------------------------------------------------
        // 2. COLLECT LIVE SESSION CREDENTIALS & REFRESH HOOK
        // -------------------------------------------------------------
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
              if (storeCfg && storeCfg.nonce) {
                payload.nonce = storeCfg.nonce;
              }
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
              if (typeof window.kcMetricsRefresh === 'function') {
                window.kcMetricsRefresh();
              } else {
                const btn = document.getElementById('btnRefresh') || document.querySelector('[data-period].active');
                if (btn) btn.click();
              }
            }
          } catch (e) {}
        }

        // -------------------------------------------------------------
        // 3. UI HELPERS & STICKER MOODS
        // -------------------------------------------------------------
        function setMood(mood, resetAfterMs) {
          stickerBtn.setAttribute('data-mood', mood);
          if (resetAfterMs) {
            setTimeout(() => {
              if (stickerBtn.getAttribute('data-mood') === mood) {
                stickerBtn.setAttribute('data-mood', 'idle');
              }
            }, resetAfterMs);
          }
        }

        function formatMessageHtml(text) {
          const esc = String(text || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
          return esc
            .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
            .replace(/`([^`]+)`/g, '<code style="background:#e0f2fe;color:#0369a1;padding:1px 5px;border-radius:5px;font-size:12px;">$1</code>');
        }

        function appendMsg(role, text, badge, refreshed) {
          const div = document.createElement('div');
          div.className = 'kc-ai-msg ' + (role === 'user' ? 'kc-ai-msg-user' : 'kc-ai-msg-bot');
          div.innerHTML = formatMessageHtml(text);
          if (badge || refreshed) {
            const tag = document.createElement('div');
            tag.className = 'kc-ai-action-tag';
            tag.textContent = '✓ ' + (badge ? badge + ' • ' : '') + (refreshed ? 'Dashboard updated live' : 'Done');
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
          }
        }

        stickerBtn.addEventListener('click', () => toggleDrawer());
        speechPill.addEventListener('click', () => toggleDrawer(true));
        closeBtn.addEventListener('click', () => toggleDrawer(false));
        settingsToggle.addEventListener('click', () => settingsBar.classList.toggle('kc-open'));

        // Quick-action chips
        chipsEl.querySelectorAll('.kc-ai-chip').forEach(btn => {
          btn.addEventListener('click', () => {
            const cmd  = btn.getAttribute('data-cmd') || '';
            const send = btn.getAttribute('data-send') === '1';
            input.value = cmd;
            if (send) {
              submitCommand(cmd);
            } else {
              input.focus();
            }
          });
        });

        // -------------------------------------------------------------
        // 4. SEND COMMAND TO BACKEND
        // -------------------------------------------------------------
        async function submitCommand(rawText) {
          const text = String(rawText || '').trim();
          if (!text) return;

          appendMsg('user', text);
          input.value = '';
          sendBtn.disabled = true;
          setMood('working');

          const thinkingEl = appendMsg('bot', '✨ Working on that right now...');

          try {
            const auth = getAuthPayload();
            const fd = new FormData();
            fd.append('action', 'kc_staff_ai_command');
            fd.append('message', text);
            Object.keys(auth).forEach(k => fd.append(k, auth[k]));

            const res  = await fetch(AJAX_URL, { method: 'POST', body: fd });
            const json = await res.json();
            thinkingEl.remove();

            if (json && json.success && json.data) {
              const d = json.data;
              appendMsg('bot', d.reply || 'Done!', d.badge || '', Boolean(d.refresh));
              setMood(d.mood === 'success' ? 'success' : 'idle', 1600);
              if (d.refresh) {
                refreshActiveDashboard();
              }
            } else {
              appendMsg('bot', '⚠️ ' + ((json && json.data && json.data.message) || 'Could not complete that request.'));
              setMood('idle');
            }
          } catch (err) {
            thinkingEl.remove();
            appendMsg('bot', '⚠️ Network error talking to Cameo AI. Please try again.');
            setMood('idle');
          } finally {
            sendBtn.disabled = false;
            input.focus();
          }
        }

        form.addEventListener('submit', (e) => {
          e.preventDefault();
          submitCommand(input.value);
        });

        // -------------------------------------------------------------
        // 5. VOICE INPUT (WEB SPEECH API)
        // -------------------------------------------------------------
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
            input.placeholder = 'Listening... speak your command';
          };
          recognition.onend = () => {
            micBtn.classList.remove('kc-recording');
            if (stickerBtn.getAttribute('data-mood') === 'listening') setMood('idle');
            input.placeholder = 'Tell Cameo AI what to do...';
          };
          recognition.onresult = (event) => {
            const transcript = event.results && event.results[0] && event.results[0][0]
              ? event.results[0][0].transcript
              : '';
            if (transcript) {
              input.value = transcript;
              submitCommand(transcript);
            }
          };
          recognition.onerror = () => {
            micBtn.classList.remove('kc-recording');
            setMood('idle');
          };

          micBtn.addEventListener('click', () => {
            if (micBtn.classList.contains('kc-recording')) {
              recognition.stop();
            } else {
              try { recognition.start(); } catch (e) {}
            }
          });
        }

        // -------------------------------------------------------------
        // 6. ADMIN OPTIONAL GEMINI KEY SAVE
        // -------------------------------------------------------------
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
              engineStatus.textContent = json.data.has_gemini ? 'Gemini AI + Live Actions' : 'Instant Live Actions Ready';
              keyEl.value = '';
              pinEl.value = '';
              settingsBar.classList.remove('kc-open');
            } else {
              appendMsg('bot', '⚠️ ' + ((json && json.data && json.data.message) || 'Could not save key.'));
            }
          } catch (e) {
            appendMsg('bot', '⚠️ Network error saving AI settings.');
          } finally {
            saveKeyBtn.disabled = false;
          }
        });
      })();
    </script>
    <?php
}
