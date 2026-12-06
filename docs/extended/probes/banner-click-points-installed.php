<?php
/** Native installed probe, invoked through authenticated Commandr only.
 * Uses native SU for an existing owned member, including after the hook reloads
 * authentication. Never uses a real advertiser or changes another member's points.
 * Exercises the banner.php invisible-guest convention and a normal-member call.
 */
return (function () {
    require_code('banners');
    require_code('banners2');
    require_code('points');
    require_code('points2');
    $checks = array();
    $check = function ($ok, $name) use (&$checks) {
        $checks[$name] = (bool)$ok;
        if (!$ok) {
            throw new RuntimeException('Banner installed probe: ' . $name);
        }
    };
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(addon_installed('banners') && addon_installed('points') && addon_installed('banner_click_points'), 'dependencies_registered');
    $id = 7;
    $username = 'w15_bankr_1205';
    $check($GLOBALS['FORUM_DRIVER']->get_username($id) === $username, 'owned_member_identity');
    $snapshot = function () use ($id) {
        $rows = array();
        foreach ($GLOBALS['FORUM_DB']->query_select('f_members', array('id'), null, 'ORDER BY id') as $row) {
            $mid = $row['id'];
            if ($mid == $id) continue;
            unset($GLOBALS['POINT_INFO_CACHE'][$mid]);
            $p = point_info($mid);
            $rows[(string)$mid] = array((int)($p['points_used'] ?? 0), (int)($p['points_gained_given'] ?? 0));
        }
        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    };
    $before_others = $snapshot();
    $old_get = $_GET;
    $old_member = $GLOBALS['MEMBER_CACHED'];
    $old_force = $GLOBALS['FORCE_INVISIBLE_GUEST'];
    $old_admin = $GLOBALS['IS_ACTUALLY_ADMIN'] ?? false;
    $old_actually = $GLOBALS['IS_ACTUALLY'] ?? null;
    $old_headers = headers_list();
    $old_status = http_response_code();
    $name = 'w15_banner_' . PHP_MAJOR_VERSION . PHP_MINOR_VERSION . '_1206';
    $type = 'w15_banner_1206';
    $observations = array();
    try {
        $_GET['keep_su'] = $username;
        $_GET['dest'] = $name;
        $GLOBALS['FORCE_INVISIBLE_GUEST'] = false;
        $GLOBALS['MEMBER_CACHED'] = null;
        $check(get_member() === $id, 'native_su_fixture_context');
        // Reinitialise exactly as the hook does before allowing any click writes.
        load_user_stuff();
        if (method_exists($GLOBALS['FORUM_DRIVER'], 'forum_layer_initialise')) {
            $GLOBALS['FORUM_DRIVER']->forum_layer_initialise();
        }
        $GLOBALS['MEMBER_CACHED'] = null;
        $check(get_member() === $id, 'fixture_context_survives_hook_reinitialisation');
        $check($GLOBALS['SITE_DB']->query_select_value('banners', 'COUNT(*)', array('name' => $name)) == 0, 'unique_runtime_banner');
        if ($GLOBALS['SITE_DB']->query_select_value('banner_types', 'COUNT(*)', array('id' => $type)) == 0) {
            add_banner_type($type, 0, 728, 90, 1024, 0);
        }
        add_banner($name, 'data/images/advertise_here.png', 'W15 owned audit banner', 'Owned audit fixture', '', 20, get_base_url() . '/index.php?page=start', 1, 'W15 owned inactive fixture, retain through all passes', BANNER_CAMPAIGN, null, $id, 0, $type);
        $banner = $GLOBALS['SITE_DB']->query_select('banners', array('*'), array('name' => $name))[0];
        $check((int)$banner['validated'] === 0 && (int)$banner['submitter'] === $id, 'inactive_owned_banner');
        $check(strpos(banner_select_sql($type), 'validated') !== false, 'normal_selection_filters_validation');
        $html = show_banner($name, $banner['b_title_text'], get_translated_tempcode('banners', $banner, 'caption'), '', $banner['img_url'], '', $banner['site_url'], $type, $id)->evaluate();
        $check(strpos($html, 'banner.php') !== false && strpos($html, $name) !== false, 'native_image_banner_template');
        $baseline_gifts = (int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $id));
        $total_award = 0;
        foreach (array('endpoint_first', 'endpoint_repeat', 'member_direct') as $i => $case) {
            unset($GLOBALS['POINT_INFO_CACHE'][$id], $GLOBALS['TOTAL_POINTS_CACHE'][$id]);
            $balance = available_points($id);
            $gift_count = (int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $id));
            $GLOBALS['FORCE_INVISIBLE_GUEST'] = $i < 2;
            $GLOBALS['MEMBER_CACHED'] = null;
            $expected_logged_member = $i < 2 ? $GLOBALS['FORUM_DRIVER']->get_guest_id() : $id;
            $check(get_member() === $expected_logged_member, $case . '_entry_context');
            banners_script(true, 'click', $name, $type, '');
            $check(get_member() === $id, $case . '_hook_restored_fixture_auth');
            $rows = $GLOBALS['SITE_DB']->query_select('banner_clicks', array('*'), array('c_banner_id' => $name), 'ORDER BY id');
            $check(count($rows) === $i + 1, $case . '_native_click_logged');
            $check((int)$rows[$i]['c_member_id'] === $expected_logged_member, $case . '_logged_member');
            $after = $GLOBALS['SITE_DB']->query_select('banners', array('*'), array('name' => $name))[0];
            $check((int)$after['hits_to'] === 1 && (int)$after['campaign_remaining'] === 19, $case . '_unique_ip_campaign_accounting');
            unset($GLOBALS['POINT_INFO_CACHE'][$id], $GLOBALS['TOTAL_POINTS_CACHE'][$id]);
            $delta = available_points($id) - $balance;
            $gifts = (int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $id)) - $gift_count;
            $check(in_array($delta, array(0, 1), true) && $gifts === $delta, $case . '_bounded_native_points');
            $total_award += $delta;
            $observations[$case] = array('logged_member' => $expected_logged_member, 'point_delta' => $delta, 'gift_rows' => $gifts);
            header_remove('Location');
        }
        $check((int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $id)) === $baseline_gifts + $total_award, 'fixture_gift_accounting');
        $check($snapshot() === $before_others, 'other_members_stored_point_counters_unchanged');
        $check($GLOBALS['FORUM_DRIVER']->get_member_row_field($id, 'm_validated') == 0, 'fixture_remains_unvalidated');
        return array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'banner' => $name, 'member' => $id, 'checks' => $checks, 'observations' => $observations, 'fixture_award' => $total_award, 'limitations' => 'Native banners_script and real DB post-query hook under authenticated Commandr SU; no ordinary-login or HTTP endpoint authentication acceptance claim.');
    } finally {
        $_GET = $old_get;
        $GLOBALS['MEMBER_CACHED'] = $old_member;
        $GLOBALS['FORCE_INVISIBLE_GUEST'] = $old_force;
        $GLOBALS['IS_ACTUALLY_ADMIN'] = $old_admin;
        $GLOBALS['IS_ACTUALLY'] = $old_actually;
        header_remove('Location');
        foreach ($old_headers as $header) {
            if (stripos($header, 'Location:') === 0) header($header);
        }
        http_response_code($old_status);
    }
})();
