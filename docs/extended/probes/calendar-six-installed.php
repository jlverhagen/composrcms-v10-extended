<?php
/** Installed templates and native Calendar controller/helpers. Owned unvalidated
 * private fixtures only. Native SU is used; no credentials/permissions changed.
 * The unchanged CMS/Tempcode/MySQL/Calendar functions run without service stubs.
 */
return (function () {
    require_code('calendar');
    require_code('calendar2');
    require_lang('dates');
    require_lang('calendar');
    require_code('site/pages/modules/calendar.php');
    $checks = array();
    $check = function ($ok, $name) use (&$checks) {
        $checks[$name] = (bool)$ok;
        if (!$ok) throw new RuntimeException('Calendar six installed probe: ' . $name);
    };
    $check(addon_installed('calendar_from_6am') && addon_installed('calendar') && addon_installed('unvalidated'), 'dependencies_registered');
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(get_value('last_insult_time') === '2147483647', 'bantr_cron_paused');
    $check($GLOBALS['FORUM_DRIVER']->get_username(7) === 'w15_bankr_1205', 'owned_actor');
    $saved_get = $_GET;
    $keys = array('MEMBER_CACHED', 'FORCE_INVISIBLE_GUEST', 'IS_ACTUALLY_ADMIN', 'IS_ACTUALLY', 'TEMPCODE_SETGET', 'USER_THEME_CACHE');
    $saved = array(); $missing = array();
    foreach ($keys as $key) {
        if (array_key_exists($key, $GLOBALS)) $saved[$key] = $GLOBALS[$key];
        else $missing[] = $key;
    }
    $reporting = error_reporting(E_ALL);
    set_error_handler(function ($n, $s, $f, $l) {
        if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
        return false;
    });
    try {
        $_GET['keep_su'] = 'w15_bankr_1205';
        $_GET['private'] = '1'; $_GET['member_id'] = '7';
        $GLOBALS['FORCE_INVISIBLE_GUEST'] = false;
        $GLOBALS['MEMBER_CACHED'] = null;
        $GLOBALS['USER_THEME_CACHE'] = null;
        $check(get_member() === 7, 'native_fixture_su');
        $feeds = 0;
        foreach ($GLOBALS['SITE_DB']->query_select('calendar_types', array('id', 't_external_feed')) as $t) {
            if ($t['t_external_feed'] !== '' && has_category_access(7, 'calendar', strval($t['id']))) $feeds++;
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
        $path = dirname(get_custom_file_base()) . '/w15-calendar-six-live-20261206/state.json';
        $state = is_file($path) ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : array('events' => array());
        $other_events = function ($owned) {
            $rows = $GLOBALS['SITE_DB']->query_select('calendar_events', array('*'), null, 'ORDER BY id');
            return hash('sha256', json_encode(array_values(array_filter($rows, function ($r) use ($owned) { return !in_array($r['id'], $owned); })), JSON_THROW_ON_ERROR));
        };
        $before = $other_events(array_values($state['events']));
        foreach (array('daytime' => array(5, 12, 13), 'overnight' => array(11, 1, 3)) as $name => $time) {
            $title = 'W15 six ' . $name . ' 1206';
            if (!isset($state['events'][$name])) {
                $id = add_calendar_event(2, 'none', null, 0, $title, 'Owned private Calendar six audit fixture.', 3, 2027, 1, $time[0], 'day_of_month', $time[1], 0, 2027, 1, $time[0], 'day_of_month', $time[2], 0, 'UTC', 0, 7, 0, 0, 0, 0, 'W15 owned retained fixture', 7);
                $state['events'][$name] = $id;
                file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)); chmod($path, 0600);
            }
            $row = $GLOBALS['SITE_DB']->query_select('calendar_events', array('*'), array('id' => $state['events'][$name]))[0];
            $check($row['e_member_calendar'] === 7 && $row['e_submitter'] === 7 && $row['validated'] === 0 && get_translated_text($row['e_title']) === $title, 'owned_unvalidated_event_' . $name);
        }
        $check($other_events(array_values($state['events'])) === $before, 'other_event_rows_unchanged');
        $module = new Module_calendar();
        $results = array();
        foreach (array('quiet' => 4, 'overnight' => 11) as $kind => $day) {
            $date = '2027-01-' . str_pad(strval($day), 2, '0', STR_PAD_LEFT);
            $week = get_week_number_for(mktime(12, 0, 0, 1, $day, 2027));
            foreach (array('day', 'week') as $view) {
                $GLOBALS['TEMPCODE_SETGET']['rowspan_detected'] = '0';
                $html = $view === 'day' ? $module->view_calendar_view_day($date, $date, explode('-', $date), 7, array())->evaluate() : $module->view_calendar_view_week($week, $date, explode('-', $week), 7, array())->evaluate();
                preg_match_all('#<tr>\s*<th(?: class="calendar_week_hour")?>\s*([^<]+)\s*</th>#', $html, $m);
                $rows = count($m[1]);
                $check($rows === ($kind === 'quiet' ? 18 : 23), 'native_rows_' . $view . '_' . $kind);
                $first = trim(html_entity_decode($m[1][0], ENT_QUOTES, 'UTF-8'));
                $expected = cms_strftime(do_lang('date_regular_time'), ($kind === 'quiet' ? 6 : 1) * 60 * 60);
                $check($first === $expected, 'native_first_hour_' . $view . '_' . $kind);
                $marker = $view === 'day' ? 'W15 six overnight 1206' : 'W15 six ' . ($kind === 'quiet' ? 'daytime' : 'overnight') . ' 1206';
                $check($kind === 'quiet' && $view === 'day' ? strpos($html, 'W15 six ') === false : strpos($html, $marker) !== false, 'native_event_' . $view . '_' . $kind);
                $id = $view === 'day' ? $date : $week;
                $results[] = array('view' => $view, 'kind' => $kind, 'id' => $id, 'hour_rows' => $rows, 'first_hour' => $first, 'url' => get_base_url() . '/site/index.php?page=calendar&type=browse&view=' . $view . '&id=' . $id . '&member_id=7&private=1&keep_su=w15_bankr_1205');
            }
        }
        return array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'checks' => $checks, 'template_cases' => $cases, 'events' => $state['events'], 'controller_results' => $results, 'ssw' => get_option('ssw'), 'theme' => $GLOBALS['FORUM_DRIVER']->get_theme(), 'scope' => 'Real installed overrides via do_template, native Calendar event insertion/read/day/week helpers and private fixture SU. Unvalidated member7 fixtures, no category-access grants or validated-event notification. No ordinary credentials/POST/CSRF/general security/RSS-provider/mobile/all-week-start/uninstall/restore acceptance.');
    } finally {
        $_GET = $saved_get;
        foreach ($saved as $key => $value) $GLOBALS[$key] = $value;
        foreach ($missing as $key) unset($GLOBALS[$key]);
        restore_error_handler(); error_reporting($reporting);
    }
})();
