<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['calendar_from_6am','booking','session','calendar','repeat','reserve','read','verify'],true)) exit('isolation');
$probe = new mysqli('localhost','fixture','','fresh');
if ($probe->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('database');
$probe->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
$db = $GLOBALS['SITE_DB'];
foreach ([$db,$GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath')[0];
    if ($info['dbname'] !== 'fresh' || $info['basepath'] !== $dir.'/db/' || $conn->get_table_prefix() !== 'cms_') exit('database');
}


function early($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
}
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) {
    if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    if (!in_array($phase,['session','calendar','repeat','reserve','read','verify'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['calendar_from_6am','booking'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }




        require_code('users_inactive_occasionals');
        $member=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $check=static fn($ok,$label)=>early($ok,$label);
        if ($phase==='session') {
            create_session($member,1);
        } elseif (in_array($phase,['calendar','repeat'])) {
            early(get_member()===$member,'actor');
            $_GET['private']='1';
            $_GET['member_id']=(string)$member;
            $path=$dir.'/events.json';
            require_code('calendar');
            require_code('calendar2');
            require_lang('dates');
            require_lang('calendar');
            require_code('site/pages/modules/calendar.php');
                $feeds = 0;
                foreach ($GLOBALS['SITE_DB']->query_select('calendar_types', array('id', 't_external_feed')) as $t) {
                    if ($t['t_external_feed'] !== '' && has_category_access($member, 'calendar', strval($t['id']))) $feeds++;
                }
                $check($feeds === 0, 'no_accessible_category_feeds');
                for ($i = 0; $i < 10; $i++) {
                    $check(post_param_string('feed_' . $i, cms_admirecookie('feed_' . $i, '')) === '', 'no_request_feed_' . $i);
                }
                $render = function ($name, $params) { return do_template($name, $params)->evaluate(); };
                $cases = 0;
                foreach (array('CALENDAR_DAY_HOUR' => 'STREAMS', 'CALENDAR_WEEK_HOUR' => 'DAYS') as $name => $content_key) {
                    foreach (array(0, 1, 5, 6, 12, 23, 24, 25) as $hour) {
                        $GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] = '0';
                        $html = $render($name, array('_HOUR' => strval($hour), 'HOUR' => 'Fixture & hour', $content_key => '<td>Fixture cell</td>'));
                        $check((strpos($html, '<tr>') !== false) === ($hour > 5 && $hour < 25), 'boundary_' . $name . '_' . $hour);
                        if ($hour > 5 && $hour < 25) $check(strpos($html, 'Fixture &amp; hour') !== false, 'escaped_hour_' . $name . '_' . $hour);
                        $cases++;
                    }
                    foreach (array('<td><img src="fixture.png" alt="" /></td>', '<td rowspan="2">Fixture span</td>', '<td rowspan="24">Fixture span</td>') as $i => $content) {
                        $GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] = '0';
                        $html = $render($name, array('_HOUR' => '1', 'HOUR' => '01:00', $content_key => $content));
                        $check(strpos($html, '<tr>') !== false && strpos($html, $content) !== false, 'overnight_' . $name . '_' . $i);
                        $cases++;
                    }
                    $GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] = '1';
                    $check(strpos($render($name, array('_HOUR' => '2', 'HOUR' => '02:00', $content_key => '<td>Continuation</td>')), '<tr>') !== false, 'continuation_' . $name);
                    $cases++;
                }
                $GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] = '1';
                $check(trim($render('CALENDAR_DAY', array('HOURS' => ''))) === '' && $GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] === '0', 'empty_day_reset');
                $GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] = '1';
                $html = $render('CALENDAR_DAY', array('HOURS' => '<tr><td>Fixture day</td></tr>'));
                $check(strpos($html, 'calendar_day_table') !== false && strpos($html, 'Fixture day') !== false, 'day_wrapper');
                $check($GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] === '0', 'day_reset');
                $params = array('HOURS' => '<tr><td>Fixture week</td></tr>');
                foreach (array('SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY') as $day) {
                    $params[$day . '_URL'] = 'https://example.invalid/?day=' . $day . '&fixture=1';
                    $params[$day . '_DATE'] = $day . ' & fixture';
                }
                $GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] = '1';
                $html = $render('CALENDAR_WEEK', $params);
                $check(strpos($html, 'calendar_week') !== false && strpos($html, 'Fixture week') !== false, 'week_wrapper');
                $check(substr_count($html, '&amp;fixture=1') === 7, 'seven_escaped_date_links');
                $check($GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] === '0', 'week_reset');
                $cases += 3;
                $state = is_file($path) ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : array('events' => array());
                $other_events = function ($owned) {
                    $rows = $GLOBALS['SITE_DB']->query_select('calendar_events', array('*'), null, 'ORDER BY id');
                    return hash('sha256', json_encode(array_values(array_filter($rows, function ($r) use ($owned) { return !in_array($r['id'], $owned); })), JSON_THROW_ON_ERROR));
                };
                $before = $other_events(array_values($state['events']));
                foreach (array('daytime' => array(5, 12, 13), 'overnight' => array(11, 1, 3)) as $name => $time) {
                    $title = 'W15 six ' . $name . ' 1206';
                    if (!isset($state['events'][$name])) {
                        $id = add_calendar_event(2, 'none', null, 0, $title, 'Owned private Calendar six audit fixture.', 3, 2027, 1, $time[0], 'day_of_month', $time[1], 0, 2027, 1, $time[0], 'day_of_month', $time[2], 0, 'UTC', 0, $member, 0, 0, 0, 0, 'W15 owned retained fixture', $member);
                        $state['events'][$name] = $id;
                        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)); chmod($path, 0600);
                    }
                    $row = $GLOBALS['SITE_DB']->query_select('calendar_events', array('*'), array('id' => $state['events'][$name]))[0];
                    $check($row['e_member_calendar'] === $member && $row['e_submitter'] === $member && $row['validated'] === 0 && get_translated_text($row['e_title']) === $title, 'owned_unvalidated_event_' . $name);
                }
                $check($other_events(array_values($state['events'])) === $before, 'other_event_rows_unchanged');
                $module = new Module_calendar();
                $results = array();
                foreach (array('quiet' => 4, 'overnight' => 11) as $kind => $day) {
                    $date = '2027-01-' . str_pad(strval($day), 2, '0', STR_PAD_LEFT);
                    $week = get_week_number_for(mktime(12, 0, 0, 1, $day, 2027));
                    foreach (array('day', 'week') as $view) {
                        $GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] = '0';
                        $html = $view === 'day' ? $module->view_calendar_view_day($date, $date, explode('-', $date), $member, array())->evaluate() : $module->view_calendar_view_week($week, $date, explode('-', $week), $member, array())->evaluate();
                        preg_match_all('#<tr>\s*<th(?: class="calendar_week_hour")?>\s*([^<]+)\s*</th>#', $html, $m);
                        $rows = count($m[1]);
                        file_put_contents($dir.'/'.$phase.'-'.$view.'-'.$kind.'.html',$html);
                        file_put_contents($dir.'/calendar.log',json_encode([$view,$kind,$rows,$m[1][0]??'',get_users_timezone(),strpos($html,'W15 six')!==false,has_category_access($member,'calendar','2')]).PHP_EOL,FILE_APPEND);
                        $check($rows === ($kind === 'quiet' ? 18 : ($view==='day' && $phase==='calendar'?24:23)), 'native_rows_' . $view . '_' . $kind);
                        $first = trim(html_entity_decode($m[1][0], ENT_QUOTES, 'UTF-8'));
                        $expected = cms_strftime(do_lang('date_regular_time'), ($kind === 'quiet' ? 6 : ($view==='day' && $phase==='calendar'?0:1)) * 60 * 60);
                        $check($first === $expected, 'native_first_hour_' . $view . '_' . $kind);
                        $marker = $view === 'day' ? 'W15 six overnight 1206' : 'W15 six ' . ($kind === 'quiet' ? 'daytime' : 'overnight') . ' 1206';
                        $check($kind === 'quiet' && $view === 'day' ? strpos($html, 'W15 six ') === false : strpos($html, $marker) !== false, 'native_event_' . $view . '_' . $kind);
                    }
                }
        } else {
            early(get_member()===$member,'actor');
            $path=$dir.'/reservation.json';
            require_code('booking');
            require_code('booking2');
            require_lang('booking');
            $state=is_file($path)?json_decode(file_get_contents($path),true):['runs'=>[]];
            $key=PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;
            if ($phase==='reserve') {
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
            } finally {
                if ($bookable !== null) {
                    $GLOBALS['SITE_DB']->query_update('bookable', array('enabled' => 0), array('id' => $bookable, 'submitter' => $member), '', 1);
                }
            }
            } else {
                $run=$state['runs'][$key];
                $bookable=$run['bookable'];
                $row=$db->query_select('bookable',['enabled','calendar_type'],['id'=>$bookable])[0];
                early($run['complete'] && $row['enabled']===0 && $row['calendar_type']===$run['calendar_type'],'disabled and linked');
                $request=get_booking_request_from_db($run['booking_ids']);
                early(count($request)===1 && count($request[0]['_rows'])===4 && $request[0]['quantity']===2,'persisted');
                early(abs(find_booking_price($request)-52.0)<0.00001,'price');
                $html=do_template('BOOKING_DISPLAY',['DETAILS'=>make_booking_request_printable($request)])->evaluate();
                early(str_contains($html,'W15 owned reservation'),'display');
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
