<?php
/** Authenticated Commandr integration probe. Random cron selection stays paused.
 * Native topics/posts/reward hooks use only owned unvalidated audit members.
 */
return (function () {
    require_code('points');
    require_code('points2');
    require_code('cns_topics_action');
    require_code('cns_posts_action');
    require_code('hooks/systems/cron/insults');
    require_lang('insults');
    $checks = array();
    $check = function ($ok, $name) use (&$checks) {
        $checks[$name] = (bool)$ok;
        if (!$ok) throw new RuntimeException('Bantr installed probe: ' . $name);
    };
    $check(addon_installed('bantr') && addon_installed('points') && get_forum_type() === 'cns', 'dependencies_registered');
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(get_value('last_insult_time') === '2147483647', 'random_cron_paused');
    $dir = dirname(get_custom_file_base()) . '/w15-bantr-live-20261206';
    $path = $dir . '/state.json';
    $phase = $GLOBALS['W15_BANTR_PHASE'] ?? 'run';
    if ($phase === 'setup') {
        $username = 'w15_bantr_1206';
        $existing = $GLOBALS['FORUM_DB']->query_select_value_if_there('f_members', 'id', array('m_username' => $username));
        if (is_file($path)) {
            $state = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $check($existing === $state['sender'], 'existing_owned_sender');
            return array('php' => PHP_VERSION, 'phase' => 'setup_reused', 'checks' => $checks);
        }
        $check($existing === null, 'unique_owned_sender');
        require_code('cns_members_action');
        $sender = cns_make_member(username: $username, password: bin2hex(random_bytes(32)), email_address: 'w15-bantr-1206@example.invalid', secondary_groups: array(), dob_day: null, dob_month: null, dob_year: null, custom_fields: array(), validated: 0, allow_emails: 0, allow_emails_from_staff: 0, check_correctness: false);
        $GLOBALS['FORUM_DB']->query_update('f_members', array('m_allow_emails' => 0, 'm_allow_emails_from_staff' => 0, 'm_auto_monitor_contrib_content' => 0), array('id' => $sender, 'm_username' => $username), '', 1);
        $state = array('sender' => $sender, 'sender_username' => $username, 'recipient' => 7, 'recipient_username' => 'w15_bankr_1205', 'runs' => array());
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        chmod($path, 0600);
        return array('php' => PHP_VERSION, 'phase' => 'setup', 'sender' => $sender, 'checks' => $checks);
    }
    $state = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    $recipient = $state['recipient'];
    $sender = $state['sender'];
    foreach (array($recipient => $state['recipient_username'], $sender => $state['sender_username']) as $id => $username) {
        $check($GLOBALS['FORUM_DRIVER']->get_username($id) === $username, 'owned_identity_' . $id);
        $row = $GLOBALS['FORUM_DRIVER']->get_member_row($id);
        $check($row['m_validated'] == 0 && $row['m_allow_emails'] == 0 && $row['m_allow_emails_from_staff'] == 0, 'inactive_no_email_' . $id);
    }
    $key = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '-cachefix';
    $check(!isset($state['runs'][$key]), 'unique_runtime_pass');
    $old_get = $_GET;
    $old_post = $_POST;
    $old_request = $_REQUEST;
    $old_member = $GLOBALS['MEMBER_CACHED'];
    $old_force = $GLOBALS['FORCE_INVISIBLE_GUEST'];
    $old_admin = $GLOBALS['IS_ACTUALLY_ADMIN'] ?? false;
    $old_actually = $GLOBALS['IS_ACTUALLY'] ?? null;
    $as = function ($username, $id) use ($check) {
        $_GET['keep_su'] = $username;
        $GLOBALS['FORCE_INVISIBLE_GUEST'] = false;
        $GLOBALS['MEMBER_CACHED'] = null;
        $check(get_member() === $id, 'native_su_' . $id);
    };
    $snapshot = function () use ($recipient, $sender) {
        $rows = array();
        foreach ($GLOBALS['FORUM_DB']->query_select('f_members', array('id'), null, 'ORDER BY id') as $row) {
            $id = $row['id'];
            if (in_array($id, array($recipient, $sender), true)) continue;
            unset($GLOBALS['POINT_INFO_CACHE'][$id]);
            $p = point_info($id);
            $rows[(string)$id] = array((int)($p['points_used'] ?? 0), (int)($p['points_gained_given'] ?? 0));
        }
        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    };
    $others = $snapshot();
    try {
        $as($state['recipient_username'], $recipient);
        $sources = array('cns_posts_action.php', 'cns_topics_action.php', 'cns_topicview.php', 'cns_posts_action.php');
        $source = $sources[PHP_MINOR_VERSION - 2];
        $code = file_get_contents(get_file_base() . '/sources/' . $source);
        $matched = preg_match('/decache\(array\(\s*array\(\x27side_cns_private_topics\x27, null\).*?;/s', $code, $call);
        $check($matched === 1, 'actual_cache_call_extracted');
        $identifier = md5('W15 Bantr cache ownership ' . $key);
        $names = array('side_cns_private_topics', '_new_pp', '_get_pts');
        foreach (array($recipient, $sender) as $member) {
            foreach ($names as $name) {
                $GLOBALS['SITE_DB']->query_insert('cache', array('cached_for' => $name, 'identifier' => $identifier, 'the_theme' => 'default', 'staff_status' => 0, 'the_member' => $member, 'groups' => '', 'is_bot' => 0, 'timezone' => '', 'lang' => 'EN', 'the_value' => serialize('W15 owned cache fixture'), 'dependencies' => '', 'date_and_time' => time()));
            }
        }
        $with = $recipient;
        $pt_to = $recipient;
        eval($call[0]); // Exact reviewed production call, real decache and MySQL.
        $check((int)$GLOBALS['SITE_DB']->query_select_value('cache', 'COUNT(*)', array('identifier' => $identifier, 'the_member' => $recipient)) === 0, 'recipient_cache_invalidated');
        $check((int)$GLOBALS['SITE_DB']->query_select_value('cache', 'COUNT(*)', array('identifier' => $identifier, 'the_member' => $sender)) === 3, 'other_fixture_cache_preserved');
        $GLOBALS['SITE_DB']->query_delete('cache', array('identifier' => $identifier, 'the_member' => $sender));
        $lines = file(get_file_base() . '/text_custom/EN/insults.txt', FILE_IGNORE_NEW_LINES);
        $line = $lines[PHP_MINOR_VERSION + 2];
        list($insult, $reply) = array_map('trim', explode('=', $line, 2));
        $check(strlen($insult) > 0 && strlen($reply) > 10, 'native_configured_reply_mapping');
        $check($GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $recipient, 'reason' => do_lang('SUCCESSFULLY_SUGGESTED_COMEBACK') . ' (' . $insult . ')')) == 0, 'unique_reward_fixture');
        $topics_before = (int)$GLOBALS['FORUM_DB']->query_select_value('f_topics', 'COUNT(*)');
        $posts_before = (int)$GLOBALS['FORUM_DB']->query_select_value('f_posts', 'COUNT(*)');
        (new Hook_cron_insults())->run();
        $check((int)$GLOBALS['FORUM_DB']->query_select_value('f_topics', 'COUNT(*)') === $topics_before && (int)$GLOBALS['FORUM_DB']->query_select_value('f_posts', 'COUNT(*)') === $posts_before, 'native_cron_throttle_no_messages');
        $check(get_value('last_insult_time') === '2147483647', 'native_cron_keeps_pause');
        $topic = cns_make_topic(null, 'W15 owned Bantr fixture ' . $key, '', 1, 1, 0, 0, 0, $sender, $recipient, false);
        // Save identity immediately, even if a later assertion fails.
        $state['runs'][$key] = array('topic' => $topic, 'complete' => false);
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $t = $GLOBALS['FORUM_DB']->query_select('f_topics', array('*'), array('id' => $topic))[0];
        $check($t['t_forum_id'] === null && $t['t_pt_from'] === $sender && $t['t_pt_to'] === $recipient, 'native_owned_private_topic');
        $_POST['post'] = '';
        $title = 'W15 Bantr ' . $key;
        $first = cns_make_post($topic, $title, 'Owned compatibility fixture: [b]' . $insult . '[/b]', is_starter: true, validated: 1, poster: $sender, check_permissions: false, skip_post_checks: true, is_pt: true, send_notification: false);
        $check((int)$GLOBALS['FORUM_DB']->query_select_value('f_posts', 'COUNT(*)', array('p_topic_id' => $topic)) === 1, 'native_first_post_created');
        unset($GLOBALS['POINT_INFO_CACHE'][$recipient], $GLOBALS['TOTAL_POINTS_CACHE'][$recipient]);
        $balance = available_points($recipient);
        $gifts = (int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $recipient));
        $make_reply = function ($text, $poster) use ($topic) {
            $_POST['post'] = $text;
            $_REQUEST['post'] = $text;
            return cns_make_post($topic, '', $text, is_starter: false, validated: 1, poster: $poster, check_permissions: false, skip_post_checks: true, is_pt: true, send_notification: false);
        };
        $make_reply('W15 intentionally wrong response', $recipient);
        $check((int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $recipient)) === $gifts, 'wrong_reply_no_award');
        $as($state['sender_username'], $sender);
        $make_reply($reply, $sender);
        $check((int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $recipient)) === $gifts, 'wrong_recipient_no_award');
        $as($state['recipient_username'], $recipient);
        $correct = $make_reply($reply, $recipient);
        $award = (int)get_option('insult_points');
        if ($award <= 0) $award = 10;
        $check((int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $recipient)) === $gifts + 1, 'correct_reply_native_gift');
        unset($GLOBALS['POINT_INFO_CACHE'][$recipient], $GLOBALS['TOTAL_POINTS_CACHE'][$recipient]);
        $check(available_points($recipient) === $balance + $award, 'configured_points_awarded');
        $check((int)$GLOBALS['FORUM_DB']->query_select_value('f_posts', 'COUNT(*)', array('p_topic_id' => $topic)) === 5, 'native_congratulations_post');
        $make_reply($reply, $recipient);
        $check((int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $recipient)) === $gifts + 1, 'duplicate_reply_no_second_gift');
        $check((int)$GLOBALS['FORUM_DB']->query_select_value('f_posts', 'COUNT(*)', array('p_topic_id' => $topic)) === 6, 'duplicate_no_second_congratulations');
        $check($snapshot() === $others, 'other_members_point_counters_unchanged');
        $check(get_value('last_insult_time') === '2147483647', 'random_cron_still_paused');
        $state['runs'][$key] += array('first_post' => $first, 'correct_reply' => $correct, 'award' => $award);
        $state['runs'][$key]['complete'] = true;
        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        return array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'topic' => $topic, 'recipient' => $recipient, 'sender' => $sender, 'award' => $award, 'cache_call_source' => $source, 'checks' => $checks, 'scope' => 'Native private-topic/post/reply-hook/points integration under fixture SU; exact extracted production cache call with real MySQL ownership fixtures; cron throttle only. No ordinary-login/controller POST or random cron selection/notification-delivery acceptance.');
    } finally {
        $_GET = $old_get;
        $_POST = $old_post;
        $_REQUEST = $old_request;
        $GLOBALS['MEMBER_CACHED'] = $old_member;
        $GLOBALS['FORCE_INVISIBLE_GUEST'] = $old_force;
        $GLOBALS['IS_ACTUALLY_ADMIN'] = $old_admin;
        $GLOBALS['IS_ACTUALLY'] = $old_actually;
    }
})();
