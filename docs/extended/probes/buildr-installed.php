<?php
/** Native installed Buildr helpers, templates and GD, owned fixture worlds only.
 * No purchase/charge, private-topic/notification, ban, portal or destructive
 * world-management entry point. Called through the early-header XML adapter.
 */
return (function () {
    require_code('buildr');
    require_code('buildr_action');
    require_code('buildr_screens');
    require_code('buildr_scripts');
    $checks = array();
    $check = function ($ok, $name) use (&$checks) {
        $checks[$name] = (bool)$ok;
        if (!$ok) throw new RuntimeException('Buildr installed probe: ' . $name);
    };
    $check(addon_installed('buildr') && addon_installed('points') && addon_installed('pointstore') && addon_installed('chat'), 'dependencies_registered');
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(get_value('last_insult_time') === '2147483647', 'bantr_cron_paused');
    $check($GLOBALS['FORUM_DRIVER']->get_username(7) === 'w15_bankr_1205' && $GLOBALS['FORUM_DRIVER']->get_username(8) === 'w15_bantr_1206', 'owned_actor_identities');
    $dir = dirname(get_custom_file_base()) . '/w15-buildr-live-20261206';
    $path = $dir . '/state.json';
    $state = is_file($path) ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : array('owned_players' => false, 'runs' => array());
    $key = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
    $check(!isset($state['runs'][$key]), 'unique_runtime_pass');
    $realm = 120600 + PHP_MINOR_VERSION;
    $check($GLOBALS['SITE_DB']->query_select_value('w_realms', 'COUNT(*)', array('id' => $realm)) == 0, 'unique_private_realm');
    $point_snapshot = function () {
        $rows = array();
        foreach ($GLOBALS['FORUM_DB']->query_select('f_members', array('id'), null, 'ORDER BY id') as $r) {
            unset($GLOBALS['POINT_INFO_CACHE'][$r['id']]);
            $p = point_info($r['id']);
            $rows[(string)$r['id']] = array((int)($p['points_used'] ?? 0), (int)($p['points_gained_given'] ?? 0));
        }
        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    };
    $points_before = $point_snapshot();
    $charges = (int)$GLOBALS['SITE_DB']->query_select_value('chargelog', 'COUNT(*)');
    $gifts = (int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)');
    $default_before = array($GLOBALS['SITE_DB']->query_select('w_realms', array('*'), array('id' => 0)), $GLOBALS['SITE_DB']->query_select('w_rooms', array('*'), array('location_realm' => 0), 'ORDER BY location_x,location_y'), $GLOBALS['SITE_DB']->query_select('w_members', array('*'), array('id' => -1)));
    $old_get = $_GET;
    $old_member = $GLOBALS['MEMBER_CACHED'];
    $old_force = $GLOBALS['FORCE_INVISIBLE_GUEST'];
    $old_admin = $GLOBALS['IS_ACTUALLY_ADMIN'] ?? false;
    $old_actually = $GLOBALS['IS_ACTUALLY'] ?? null;
    $old_method = $_SERVER['REQUEST_METHOD'];
    $old_reporting = error_reporting(E_ALL);
    set_error_handler(function ($n, $s, $f, $l) {
        if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
        return false;
    });
    try {
        $_GET['keep_su'] = 'w15_bankr_1205';
        $GLOBALS['FORCE_INVISIBLE_GUEST'] = false;
        $GLOBALS['MEMBER_CACHED'] = null;
        $check(get_member() === 7, 'native_fixture_su');
        add_realm($realm, 'W15 private realm ' . $key, 'W15 fixture troll', array(), 7, 1);
        $state['runs'][$key] = array('realm' => $realm, 'complete' => false);
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        chmod($path, 0600);
        foreach (array(-1, 0) as $x) {
            add_room('W15 room ' . $x, $realm, $x, 0, 'Owned Buildr audit room', '', '', '', '', 0, 0, 0, 0, '', 7, 0);
        }
        $check(room_exists(-1, 0, $realm) && room_exists(0, 0, $realm) && !room_exists(2, 0, $realm), 'native_room_existence');
        foreach (array(7, 8) as $id) {
            $exists = $GLOBALS['SITE_DB']->query_select_value('w_members', 'COUNT(*)', array('id' => $id));
            if (!$state['owned_players']) {
                $check($exists == 0, 'new_owned_world_player_' . $id);
                $GLOBALS['SITE_DB']->query_insert('w_members', array('id' => $id, 'location_realm' => $realm, 'location_x' => 0, 'location_y' => 0, 'banned' => 0, 'health' => 10, 'trolled' => 0, 'lastactive' => time()));
            } else {
                $check($exists == 1, 'retained_owned_world_player_' . $id);
                $GLOBALS['SITE_DB']->query_update('w_members', array('location_realm' => $realm, 'location_x' => 0, 'location_y' => 0), array('id' => $id), '', 1);
            }
        }
        $state['owned_players'] = true;
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $check(get_loc_details(7) === array($realm, 0, 0), 'native_location');
        $check(check_coexist(7, 8), 'native_same_room');
        basic_enter_room(7, $realm, -1, 0);
        $check(!check_coexist(7, 8), 'native_different_room');
        basic_enter_room(7, $realm, 0, 0);
        $check((int)$GLOBALS['SITE_DB']->query_select_value('w_travelhistory', 'COUNT(*)', array('member_id' => 7, 'realm' => $realm)) === 2, 'native_travel_history');
        hurt(7);
        $check((int)$GLOBALS['SITE_DB']->query_select_value('w_members', 'health', array('id' => 7)) === 9, 'native_hurt');
        dehurt(7);
        $check((int)$GLOBALS['SITE_DB']->query_select_value('w_members', 'health', array('id' => 7)) === 10, 'native_health_restored');
        $item = 'W15_item_' . PHP_MAJOR_VERSION . PHP_MINOR_VERSION;
        add_item($item, 0, 0, '', 7, 10, 1, 'Owned fixture item');
        add_item_to_room($realm, 0, 0, $item, 1, 0, 7);
        add_item_to_room($realm, 0, 0, $item, 1, 0, 7);
        $check((int)$GLOBALS['SITE_DB']->query_select_value('w_items', 'i_count', array('name' => $item, 'location_realm' => $realm, 'copy_owner' => 7)) === 2, 'native_room_item_increment');
        basic_pickup(7, $item, 7);
        $check(item_held(7, $item), 'native_item_held');
        $check((int)$GLOBALS['SITE_DB']->query_select_value('w_items', 'i_count', array('name' => $item, 'location_realm' => $realm, 'copy_owner' => 7)) === 1, 'native_pickup_decrements_room');
        add_item_person(7, $item);
        remove_item_person(7, $item);
        $check((int)$GLOBALS['SITE_DB']->query_select_value('w_inventory', 'item_count', array('item_name' => $item, 'item_owner' => 7)) === 1, 'native_inventory_increment_decrement');
        ob_start();
        try { download_map($realm, 0, 0); } finally { $png = ob_get_clean(); }
        $png_headers = headers_list();
        $size = getimagesizefromstring($png);
        $decoded = imagecreatefromstring($png);
        $check($size !== false && $size[0] === 250 && $size[1] === 160 && $size[2] === IMAGETYPE_PNG && $decoded !== false, 'native_gd_png_dimensions_decode');
        $check(count(array_filter($png_headers, function ($h) { return stripos($h, 'Content-Type: image/png') === 0; })) === 1, 'native_png_content_type');
        $_SERVER['REQUEST_METHOD'] = 'HEAD';
        ob_start();
        try { download_map($realm, 0, 0); } finally { $head = ob_get_clean(); }
        $check($head === '', 'native_head_empty_body');
        $_SERVER['REQUEST_METHOD'] = $old_method;
        header_remove('Content-Disposition');
        header('Content-Type: text/xml; charset=utf-8');
        $inventory = output_inventory_screen(7)->evaluate();
        $check(strpos($inventory, $item) !== false, 'native_inventory_template');
        $room = output_room_screen(7)->evaluate();
        $check(strpos($room, 'Owned Buildr audit room') !== false && strpos($room, $item) !== false, 'native_room_template');
        message(7, 'W15 private fixture message ' . $key, 8);
        ob_start();
        try { buildr_messages_script(); } finally { $messages = ob_get_clean(); }
        $check(strpos($messages, 'W15 private fixture message ' . $key) !== false, 'native_message_template');
        $check($point_snapshot() === $points_before, 'all_member_assignment_spent_fields_unchanged');
        $check((int)$GLOBALS['SITE_DB']->query_select_value('chargelog', 'COUNT(*)') === $charges && (int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)') === $gifts, 'no_point_charge_or_gift_rows');
        $default_after = array($GLOBALS['SITE_DB']->query_select('w_realms', array('*'), array('id' => 0)), $GLOBALS['SITE_DB']->query_select('w_rooms', array('*'), array('location_realm' => 0), 'ORDER BY location_x,location_y'), $GLOBALS['SITE_DB']->query_select('w_members', array('*'), array('id' => -1)));
        $check($default_before === $default_after, 'default_world_unchanged');
        $state['runs'][$key] += array('item' => $item, 'map_sha256' => hash('sha256', $png));
        $state['runs'][$key]['complete'] = true;
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        return array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'realm' => $realm, 'item' => $item, 'checks' => $checks, 'png' => array('width' => 250, 'height' => 160, 'sha256' => hash('sha256', $png)), 'scope' => 'Native owned world/room/inventory/health/message helpers, actual MySQL/Tempcode/GD and in-process PNG headers/HEAD. Native fixture SU, not ordinary credentials, full controller POST, gameplay/economy/portal/concurrency or raw map HTTP authorization acceptance.');
    } finally {
        restore_error_handler();
        error_reporting($old_reporting);
        $_GET = $old_get;
        $_SERVER['REQUEST_METHOD'] = $old_method;
        $GLOBALS['MEMBER_CACHED'] = $old_member;
        $GLOBALS['FORCE_INVISIBLE_GUEST'] = $old_force;
        $GLOBALS['IS_ACTUALLY_ADMIN'] = $old_admin;
        $GLOBALS['IS_ACTUALLY'] = $old_actually;
    }
})();
