<?php
/**
 * Installed CMS integration probe, invoked only from authenticated Commandr.
 * Retains one unvalidated audit member and owned rows; never uses real balances.
 * Set W15_BANKR_PHASE=setup once; then run on each target native FPM runtime.
 */
return (function () {
    require_code('points');
    require_code('points2');
    require_code('hooks/modules/pointstore/bank');
    require_code('hooks/systems/cron/bank');
    $dir = dirname(get_custom_file_base()) . '/w15-bankr-live-20261205';
    $state_path = $dir . '/state.json';
    $phase = $GLOBALS['W15_BANKR_PHASE'] ?? 'run';
    $checks = array();
    $check = function ($ok, $name) use (&$checks) {
        $checks[$name] = (bool)$ok;
        if (!$ok) {
            throw new RuntimeException('Bankr installed probe: ' . $name);
        }
    };
    $check(addon_installed('points') && addon_installed('pointstore') && addon_installed('bankr'), 'dependencies_registered');
    $check(get_option('site_closed') === '1', 'site_closed');
    if ($phase === 'setup') {
        $username = 'w15_bankr_1205';
        $existing = $GLOBALS['FORUM_DB']->query_select_value_if_there('f_members', 'id', array('m_username' => $username));
        if (is_file($state_path)) {
            $state = json_decode(file_get_contents($state_path), true, 512, JSON_THROW_ON_ERROR);
            $check((int)$existing === $state['member_id'], 'owned_member_identity');
            return array('phase' => 'setup_reused', 'member_id' => $state['member_id'], 'checks' => $checks);
        }
        $check($existing === null, 'unique_fixture_username');
        $check($GLOBALS['SITE_DB']->query_select_value('bank', 'COUNT(*)') == 0, 'bank_empty_before_fixture');
        require_code('cns_members_action');
        $id = cns_make_member(
            username: $username, password: bin2hex(random_bytes(32)),
            email_address: 'w15-bankr-1205@example.invalid', secondary_groups: array(),
            dob_day: null, dob_month: null, dob_year: null, custom_fields: array(),
            validated: 0, allow_emails: 0, allow_emails_from_staff: 0,
            check_correctness: false
        );
        $state = array('member_id' => $id, 'username' => $username, 'created' => time(), 'runs' => array());
        file_put_contents($state_path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        chmod($state_path, 0600);
        $GLOBALS['FORUM_DRIVER']->set_custom_field($id, 'points_gained_given', '1000');
        $GLOBALS['FORUM_DRIVER']->set_custom_field($id, 'points_used', '0');
        unset($GLOBALS['POINT_INFO_CACHE'][$id], $GLOBALS['TOTAL_POINTS_CACHE'][$id]);
        $check(!has_privilege($id, 'give_points_self'), 'fixture_not_privileged');
        $check(available_points($id) >= 1000, 'fixture_funded');
        return array('phase' => 'setup', 'member_id' => $id, 'php' => PHP_VERSION, 'checks' => $checks);
    }
    $check(is_file($state_path), 'setup_checkpoint_exists');
    $state = json_decode(file_get_contents($state_path), true, 512, JSON_THROW_ON_ERROR);
    $id = $state['member_id'];
    $check($GLOBALS['FORUM_DRIVER']->get_username($id) === $state['username'], 'owned_member_identity');
    $snapshot = function () use ($id) {
        $rows = array();
        foreach ($GLOBALS['FORUM_DB']->query_select('f_members', array('id'), null, 'ORDER BY id') as $member) {
            $mid = $member['id'];
            if ($mid == $id) {
                continue;
            }
            unset($GLOBALS['POINT_INFO_CACHE'][$mid]);
            $info = point_info($mid);
            $rows[(string)$mid] = array((int)($info['points_used'] ?? 0), (int)($info['points_gained_given'] ?? 0));
        }
        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    };
    $other_before = $snapshot();
    $old_member = $GLOBALS['MEMBER_CACHED'];
    $old_post = $_POST;
    $old_request = $_REQUEST;
    $old_refresh = $GLOBALS['REFRESH_URL'] ?? null;
    $old_force_refresh = $GLOBALS['FORCE_META_REFRESH'] ?? false;
    $GLOBALS['MEMBER_CACHED'] = $id;
    $created_row = null;
    try {
        $check(!has_privilege(get_member(), 'give_points_self'), 'normal_member_context');
        $bank = new Hook_pointstore_bank();
        $bank->init();
        $shops = $bank->info();
        $check(count($shops) === 1 && strlen($shops[0]->evaluate()) > 0, 'native_shop_template');
        $form = $bank->action()->evaluate();
        $check(strpos($form, 'name="amount"') !== false, 'native_deposit_form');
        $before_rows = (int)$GLOBALS['SITE_DB']->query_select_value('bank', 'COUNT(*)', array('member_id' => $id));
        $before_charges = (int)$GLOBALS['SITE_DB']->query_select_value('chargelog', 'COUNT(*)', array('member_id' => $id));
        $before_balance = available_points($id);
        foreach (array(0, -1, -100) as $amount) {
            $_POST['amount'] = (string)$amount;
            $_REQUEST['amount'] = (string)$amount;
            $html = $bank->action_done()->evaluate();
            $check(strpos($html, do_lang('_CANT_AFFORD_BANK')) !== false, 'reject_' . $amount . '_message');
            $check((int)$GLOBALS['SITE_DB']->query_select_value('bank', 'COUNT(*)', array('member_id' => $id)) === $before_rows, 'reject_' . $amount . '_no_deposit');
            $check((int)$GLOBALS['SITE_DB']->query_select_value('chargelog', 'COUNT(*)', array('member_id' => $id)) === $before_charges, 'reject_' . $amount . '_no_charge');
            $check(available_points($id) === $before_balance, 'reject_' . $amount . '_balance_unchanged');
        }
        $_POST['amount'] = (string)($before_balance + 1);
        $_REQUEST['amount'] = $_POST['amount'];
        $html = $bank->action_done()->evaluate();
        $check(strpos($html, do_lang('_CANT_AFFORD_BANK')) !== false, 'unaffordable_rejected');
        $check((int)$GLOBALS['SITE_DB']->query_select_value('chargelog', 'COUNT(*)', array('member_id' => $id)) === $before_charges, 'unaffordable_no_charge');
        $_POST['amount'] = '25';
        $_REQUEST['amount'] = '25';
        $bank->action_done()->evaluate();
        $rows = $GLOBALS['SITE_DB']->query_select('bank', array('*'), array('member_id' => $id), 'ORDER BY id DESC', 1);
        $check(count($rows) === 1, 'positive_deposit_created');
        $deposit = $rows[0];
        $created_row = $deposit['id'];
        $check((int)$deposit['amount'] === 25 && (int)$deposit['dividend'] === (int)get_option('bank_dividend'), 'stored_amount_and_rate');
        $check(available_points($id) === $before_balance - 25, 'native_point_charge');
        $check((int)$GLOBALS['SITE_DB']->query_select_value('chargelog', 'COUNT(*)', array('member_id' => $id)) === $before_charges + 1, 'native_charge_log');
        $cron = new Hook_cron_bank();
        $cron->run();
        $check((int)$GLOBALS['SITE_DB']->query_select_value('bank', 'COUNT(*)', array('id' => $created_row)) === 1, 'not_due_retained');
        foreach ($GLOBALS['SITE_DB']->query_select('bank', array('member_id')) as $row) {
            $check((int)$row['member_id'] === $id, 'all_bank_rows_owned_before_cron');
        }
        $GLOBALS['SITE_DB']->query_update('bank', array('add_time' => time() - 30 * 24 * 60 * 60 - 60), array('id' => $created_row, 'member_id' => $id), '', 1);
        $gifts_before = (int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $id));
        $cron->run();
        $expected = (int)round(25.0 * (1.0 + (float)get_option('bank_dividend') / 100.0));
        $check((int)$GLOBALS['SITE_DB']->query_select_value('bank', 'COUNT(*)', array('id' => $created_row)) === 0, 'due_fixture_paid_and_removed');
        $check(available_points($id) === $before_balance - 25 + $expected, 'native_payout_balance');
        $check((int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $id)) === $gifts_before + 1, 'native_gift_log');
        $cron->run();
        $check((int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)', array('gift_to' => $id)) === $gifts_before + 1, 'payout_not_repeated');
        $check($snapshot() === $other_before, 'other_member_manual_points_unchanged');
        $result = array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'member_id' => $id,
            'checks' => count($checks), 'all_pass' => !in_array(false, $checks, true),
            'balance_before' => $before_balance, 'balance_after' => available_points($id),
            'payout' => $expected, 'scope' => 'Actual installed Bankr/CMS/MySQL/Tempcode/points helpers; fixture member context. No normal credential login or full Point Store controller/authorization acceptance.');
        $state['runs'][] = $result;
        file_put_contents($state_path, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        return $result;
    } finally {
        $GLOBALS['MEMBER_CACHED'] = $old_member;
        $_POST = $old_post;
        $_REQUEST = $old_request;
        $GLOBALS['REFRESH_URL'] = $old_refresh;
        $GLOBALS['FORCE_META_REFRESH'] = $old_force_refresh;
    }
})();
