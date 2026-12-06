<?php
/** Bounded installed demo integration. Authenticated Commandr only.
 * Own disabled bookables, two-day unpaid reservations and invalid customer email.
 * No send_booking_emails(), checkout, payment or provider entry point is called.
 */
return (function () {
    require_code('booking');
    require_code('booking2');
    require_lang('booking');
    $checks = array();
    $check = function ($ok, $name) use (&$checks) {
        $checks[$name] = (bool)$ok;
        if (!$ok) throw new RuntimeException('Booking installed probe: ' . $name);
    };
    $check(addon_installed('booking') && addon_installed('calendar') && addon_installed('ecommerce'), 'dependencies_registered');
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(get_value('last_insult_time') === '2147483647', 'bantr_random_cron_stays_paused');
    $member = 7;
    $check($GLOBALS['FORUM_DRIVER']->get_username($member) === 'w15_bankr_1205', 'owned_member_identity');
    $dir = dirname(get_custom_file_base()) . '/w15-booking-live-20261206';
    $path = $dir . '/state.json';
    $state = is_file($path) ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : array('runs' => array());
    $key = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
    $check(!isset($state['runs'][$key]), 'unique_runtime_pass');
    $other_bookings_before = $GLOBALS['SITE_DB']->query_select('booking', array('*'), array('member_id' => $member), 'ORDER BY id');
    $other_members_before = $GLOBALS['SITE_DB']->query('SELECT * FROM ' . get_table_prefix() . 'booking WHERE member_id<>' . strval($member) . ' ORDER BY id');
    $title = 'W15 Booking ' . $key . ' 1206';
    $bookable = null;
    try {
        $details = array('title' => $title, 'description' => 'Owned inactive booking demo fixture', 'price' => 10.0, 'categorisation' => 'W15 audit fixtures', 'cycle_type' => 'daily', 'cycle_pattern' => '', 'user_may_choose_code' => 1, 'supports_notes' => 1, 'dates_are_ranges' => 1, 'enabled' => 0, 'sort_order' => 9999, 'active_from_day' => 1, 'active_from_month' => 1, 'active_from_year' => 2030, 'active_to_day' => 1, 'active_to_month' => 1, 'active_to_year' => 2031);
        $bookable = add_bookable($details, array('W15-A', 'W15-B'), submitter: $member);
        $state['runs'][$key] = array('bookable' => $bookable, 'complete' => false);
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        chmod($path, 0600);
        $row = $GLOBALS['SITE_DB']->query_select('bookable', array('id', 'submitter', 'enabled', 'calendar_type'), array('id' => $bookable))[0];
        $check((int)$row['submitter'] === $member && (int)$row['enabled'] === 0, 'native_owned_disabled_bookable');
        $check($row['calendar_type'] !== null, 'native_calendar_type_created');
        $check((int)$GLOBALS['SITE_DB']->query_select_value('bookable_codes', 'COUNT(*)', array('bookable_id' => $bookable)) === 2, 'two_native_allocation_codes');
        $supplement = add_bookable_supplement(array('title' => $title . ' supplement', 'price' => 2.0, 'price_is_per_period' => 1, 'supports_quantities' => 1, 'promo_code' => '', 'supports_notes' => 1, 'sort_order' => 9999), array($bookable));
        $state['runs'][$key]['supplement'] = $supplement;
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $check((int)$GLOBALS['SITE_DB']->query_select_value('bookable_supplement_for', 'COUNT(*)', array('bookable_id' => $bookable, 'supplement_id' => $supplement)) === 1, 'native_supplement_relation');
        $start = 1 + 2 * (PHP_MINOR_VERSION - 2);
        $check(booking_date_available($bookable, $start, 1, 2030, 2, array()) !== null, 'disabled_bookable_rejected');
        $GLOBALS['SITE_DB']->query_update('bookable', array('enabled' => 1), array('id' => $bookable, 'submitter' => $member), '', 1);
        $check(booking_date_available($bookable, $start, 1, 2030, 2, array()) === null, 'owned_capacity_initially_available');
        $check(find_free_bookable_code($bookable, $start, 1, 2030, 'W15-B') === 'W15-B', 'preferred_free_code_selected');
        $check(count(days_in_range(28, 2, 2028, 1, 3, 2028)) === 3, 'native_leap_day_range');
        $check(count(days_in_range(31, 12, 2029, 1, 1, 2030)) === 2, 'native_year_boundary_range');
        $request = array(array('bookable_id' => $bookable, 'start_day' => $start, 'start_month' => 1, 'start_year' => 2030, 'end_day' => $start + 1, 'end_month' => 1, 'end_year' => 2030, 'quantity' => 2, 'notes' => 'W15 owned reservation', 'customer_name' => 'W15 fixture', 'customer_email' => 'w15-booking-1206@example.invalid', 'customer_mobile' => '', 'customer_phone' => '', 'supplements' => array($supplement => array('quantity' => 3, 'notes' => 'W15 owned supplement'))));
        $check(abs(find_booking_price($request) - 52.0) < 0.00001, 'native_two_day_supplement_price');
        $check(check_booking_dates_available($request, array()) === null, 'native_request_availability');
        $saved = save_booking_form_to_db($request, array(), $member);
        $check(is_array($saved) && count($saved[0]['_rows']) === 4, 'native_four_reservation_rows_saved');
        $rows = $GLOBALS['SITE_DB']->query_select('booking', array('*'), array('bookable_id' => $bookable), 'ORDER BY id');
        $ids = array();
        foreach ($rows as $r) {
            $check((int)$r['member_id'] === $member && $r['paid_at'] === null && $r['paid_trans_id'] === null, 'owned_unpaid_row_' . $r['id']);
            $ids[] = $r['id'];
        }
        $check(count($rows) === 4, 'four_actual_mysql_rows');
        $check(count(array_unique(array_column($rows, 'code_allocation'))) === 2, 'native_two_code_allocation');
        $check(find_free_bookable_code($bookable, $start, 1, 2030, null) === null, 'occupied_codes_unavailable');
        $check(booking_date_available($bookable, $start, 1, 2030, 1, array()) !== null, 'occupied_capacity_rejected');
        $check(booking_date_available($bookable, $start, 1, 2030, 2, $ids) === null, 'owned_edit_ids_can_be_ignored');
        $roundtrip = get_booking_request_from_db($ids);
        $check(count($roundtrip) === 1 && $roundtrip[0]['quantity'] === 2 && count($roundtrip[0]['_rows']) === 4, 'native_quantity_date_reconstitution');
        $check($roundtrip[0]['start_day'] === $start && $roundtrip[0]['end_day'] === $start + 1, 'native_date_roundtrip');
        $check(abs(find_booking_price($roundtrip) - 52.0) < 0.00001, 'native_price_roundtrip');
        $printable = make_booking_request_printable($roundtrip);
        $html = do_template('BOOKING_DISPLAY', array('DETAILS' => $printable))->evaluate();
        $check(strpos($html, $title) !== false && strpos($html, 'W15 owned reservation') !== false, 'native_display_template');
        $non_owned = $GLOBALS['SITE_DB']->query('SELECT * FROM ' . get_table_prefix() . 'booking WHERE member_id<>' . strval($member) . ' ORDER BY id');
        $check($non_owned === $other_members_before, 'other_members_booking_rows_unchanged');
        $retained = $GLOBALS['SITE_DB']->query('SELECT * FROM ' . get_table_prefix() . 'booking WHERE member_id=' . strval($member) . ' AND bookable_id<>' . strval($bookable) . ' ORDER BY id');
        $check($retained === $other_bookings_before, 'earlier_owned_bookings_unchanged');
        $state['runs'][$key] += array('calendar_type' => $row['calendar_type'], 'booking_ids' => $ids, 'price' => 52.0);
        $state['runs'][$key]['complete'] = true;
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        return array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'bookable' => $bookable, 'supplement' => $supplement, 'booking_ids' => $ids, 'calendar_type' => $row['calendar_type'], 'checks' => $checks, 'price' => 52.0, 'scope' => 'Incomplete demo: native creation/pricing/capacity/save/read/display helpers and real MySQL/Tempcode only. No checkout, payment, emails, provider or full controller POST acceptance.');
    } finally {
        if ($bookable !== null) {
            $GLOBALS['SITE_DB']->query_update('bookable', array('enabled' => 0), array('id' => $bookable, 'submitter' => $member), '', 1);
        }
    }
})();
