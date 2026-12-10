<?php
/** Authenticated installed parser/miniblock integration; synthetic UAs only.
 * Native do_block(cache=0), language, Tempcode, standard box and warning queue.
 * All request-local UA/message/error state is restored. No browser spoofing or
 * member/permission changes; private admin Comcode fixture retained for UI reads.
 */
return (function () {
    require_code('browser_detect');
    require_lang('browser_upgrade_suggest');
    $checks = array();
    $check = function ($ok, $name) use (&$checks) {
        $checks[$name] = (bool)$ok;
        if (!$ok) throw new RuntimeException('Browser Detect installed probe: ' . $name);
    };
    $check(addon_installed('browser_detect'), 'addon_registered');
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(get_value('last_insult_time') === '2147483647', 'bantr_cron_paused');
    $fixture = "[title]W15 Browser Detect[/title]\n\nAudit fixture: thresholds are intentionally high to exercise both layouts.\n\n[block cache=\"0\" chrome_needed=\"999\" firefox_needed=\"999\" safari_needed=\"999\" ie_needed=\"999\" opera_needed=\"999\"]browser_upgrade_suggest[/block]\n\n[block cache=\"0\" attach=\"1\" chrome_needed=\"999\" firefox_needed=\"999\" safari_needed=\"999\" ie_needed=\"999\" opera_needed=\"999\"]browser_upgrade_suggest[/block]\n";
    $page_path = get_custom_file_base() . '/adminzone/pages/comcode_custom/EN/w15_browser_detect_1206.txt';
    if (!is_file($page_path)) {
        file_put_contents($page_path, $fixture);
        chmod($page_path, 0640);
    }
    $check(file_get_contents($page_path) === $fixture, 'owned_admin_fixture_matches');
    $keys = array('ATTACH_MESSAGE_CALLED', 'ATTACHED_MESSAGES', 'ATTACHED_MESSAGES_RAW', 'LATE_ATTACHED_MESSAGES', 'REFRESH_URL');
    $saved = array();
    $missing = array();
    foreach ($keys as $key) {
        if (array_key_exists($key, $GLOBALS)) $saved[$key] = $GLOBALS[$key];
        else $missing[] = $key;
    }
    $old_ua_exists = array_key_exists('HTTP_USER_AGENT', $_SERVER);
    $old_ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $old_reporting = error_reporting(E_ALL);
    set_error_handler(function ($n, $s, $f, $l) {
        if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
        return false;
    });
    try {
        $full = array(
            array('Mozilla/5.0 (Windows NT 10.0) Firefox/123.0', 'Firefox'),
            array('Mozilla/5.0 (Windows NT 10.0) Chrome/120.0.0.0 Safari/537.36', 'Chrome'),
            array('Mozilla/5.0 (Macintosh) Version/4.0 Safari/531.9', 'Safari'),
            array('Mozilla/5.0 (Windows NT 6.1; MSIE 8.0;)', 'Internet Explorer'),
            array('Opera/9.80 (Windows NT 6.0) Version/10.60', 'Opera'),
        );
        foreach ($full as $i => $case) {
            $b = new Browser($case[0]);
            $check($b->getBrowser() === $case[1], 'full_agent_name_' . $i);
            $check(is_string($b->getVersion()) && is_string($b->getPlatform()), 'full_agent_fields_' . $i);
        }
        $partial = array('BlackBerry', 'Googlebot', 'msnbot', 'Slurp', 'W3C-checklink', 'W3C_Validator', 'MSIE', 'MSPIE', 'Pocket', 'Chrome', 'WebTV', 'NetPositive', 'Galeon', 'Konqueror', 'iCab', 'Phoenix', 'Firebird', 'Amaya', 'Mozilla/4.0 AOL', 'Microsoft Internet Explorer', 'Safari', 'iPhone', 'iPad', 'iPod', 'Android', 'Firefox', 'Opera');
        foreach ($partial as $i => $ua) {
            $b = new Browser($ua);
            $check(is_string($b->getBrowser()) && is_string($b->getVersion()), 'partial_agent_' . $i);
        }
        unset($_SERVER['HTTP_USER_AGENT']);
        $check((new Browser())->getUserAgent() === '', 'missing_request_agent');
        $_SERVER['HTTP_USER_AGENT'] = '';
        $check((new Browser())->getVersion() === Browser::VERSION_UNKNOWN, 'empty_request_agent');
        $block_cases = 0;
        $block = function ($ua, $map, $language, $attach = false, $year = null) use ($check, &$block_cases) {
            $n = ++$block_cases;
            $_SERVER['HTTP_USER_AGENT'] = $ua;
            $GLOBALS['ATTACH_MESSAGE_CALLED'] = 0;
            $GLOBALS['ATTACHED_MESSAGES_RAW'] = array();
            $GLOBALS['ATTACHED_MESSAGES'] = null;
            $GLOBALS['LATE_ATTACHED_MESSAGES'] = null;
            $GLOBALS['REFRESH_URL'] = array('', 0);
            $map['cache'] = '0';
            if ($attach) $map['attach'] = '1';
            $out = do_block('browser_upgrade_suggest', $map, 0)->evaluate();
            $message = $language === '' ? '' : ($year === null ? do_lang($language) : do_lang($language, escape_html($year)));
            $raw = $GLOBALS['ATTACHED_MESSAGES_RAW'];
            $check($language !== '' && !$attach ? strpos($out, $message) !== false : $out === '', 'block_output_' . $n);
            $check($language !== '' && $attach ? count($raw) === 1 && $raw[0][1] === 'warn' && $raw[0][0]->evaluate() === $message : count($raw) === 0, 'block_warning_queue_' . $n);
            $rendered = '';
            foreach (array('ATTACHED_MESSAGES', 'LATE_ATTACHED_MESSAGES') as $key) {
                if ($GLOBALS[$key] !== null) $rendered .= $GLOBALS[$key]->evaluate();
            }
            $check($language !== '' && $attach ? strpos($rendered, $message) !== false : ($language === '' ? $rendered === '' : strpos($out, '<') !== false), 'native_layout_' . $n);
        };
        foreach (array(
            array('Firefox/7.0 Linux', 'UPGRADE_FIREFOX_LINUX'), array('Firefox/7.0 Windows', 'UPGRADE_FIREFOX'),
            array('Version/4.0 Safari/531 Macintosh', 'UPGRADE_SAFARI_MAC'), array('Version/4.0 Safari/531 Windows', 'UPGRADE_SAFARI'),
            array('Chrome/14.0 Linux', 'UPGRADE_CHROME_LINUX'), array('Chrome/14.0 Windows', 'UPGRADE_CHROME'), array('Opera/10.0', 'UPGRADE_OPERA'),
        ) as $case) {
            $block($case[0], array(), $case[1]);
            $block($case[0], array(), $case[1], true);
        }
        foreach (array(5 => 'pre-2001', 6 => '2001', 7 => '2007', 8 => '2009', 9 => '2010', 10 => '2012', 11 => '2013') as $version => $year) {
            $block('MSIE ' . $version . '.0', array('ie_needed' => '12.0'), 'UPGRADE_IE', false, $year);
        }
        $block('Chrome/120.0 Safari/537', array(), '');
        $block('Firefox/8.0', array(), '');
        $block('Firefox/8.0', array('firefox_needed' => '9.0'), 'UPGRADE_FIREFOX');
        $block('FixtureAgent', array(), '');
        $block('Chrome/14.0', array('chrome_needed' => '0'), '');
        return array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'checks' => $checks, 'full_agents' => count($full), 'partial_agents' => count($partial), 'block_cases' => $block_cases, 'admin_fixture' => 'w15_browser_detect_1206', 'scope' => 'Installed native parser and do_block/cache=0/language/Tempcode/standard-box/MESSAGE queue under request-local synthetic UAs; not real-device/browser emulation or modern recognition/advice accuracy.');
    } finally {
        restore_error_handler();
        error_reporting($old_reporting);
        if ($old_ua_exists) $_SERVER['HTTP_USER_AGENT'] = $old_ua;
        else unset($_SERVER['HTTP_USER_AGENT']);
        foreach ($saved as $key => $value) $GLOBALS[$key] = $value;
        foreach ($missing as $key) unset($GLOBALS[$key]);
    }
})();
