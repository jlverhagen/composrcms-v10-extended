<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    community_billboard
 */

// The writer lock also covers MyISAM. Never acquire it recursively.
function billboard_locked($callback)
{
    $db = $GLOBALS['SITE_DB'];
    $key = 'billboard_' . substr(hash('sha256', get_table_prefix()), 0, 32);
    if (strpos(get_db_type(), 'mysql') !== false) {
        $result = $db->_query("SELECT GET_LOCK('" . $key . "', 5) AS acquired", null, null, false, false, [], '', false, true);
        if (intval($result[0]['acquired'] ?? 0) !== 1) {
            warn_exit(do_lang_tempcode('BILLBOARD_BUSY'));
        }
        // A replica may still show the previous balance or a missing order after lock handoff.
        $forum = $GLOBALS['FORUM_DB'];
        $site_read = $db->connection_read;
        $forum_read = $forum->connection_read;
        try {
            $db->connection_read = $db->connection_write;
            $forum->connection_read = $forum->connection_write;
            return $callback();
        } finally {
            $db->connection_read = $site_read;
            $forum->connection_read = $forum_read;
            $db->_query("SELECT RELEASE_LOCK('" . $key . "')", null, null, true, false, [], '', false, true);
        }
    }
    $lock = fopen(get_file_base() . '/sources_custom/community_billboard.php', 'rb');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        warn_exit(do_lang_tempcode('BILLBOARD_BUSY'));
    }
    try {
        return $callback();
    } finally {
        fclose($lock);
    }
}

function billboard_days_valid($days)
{
    return is_int($days) && $days > 0 && $days <= min(2147483647, intdiv(PHP_INT_MAX - time(), 86400));
}

function billboard_end($row)
{
    if ($row['activation_time'] === null || $row['activation_time'] < 0 || $row['days'] < 1
        || $row['days'] > intdiv(PHP_INT_MAX - $row['activation_time'], 86400)) {
        return null;
    }
    return $row['activation_time'] + $row['days'] * 86400;
}

function billboard_current($rows, $now)
{
    if (count($rows) !== 1 || $rows[0]['activation_time'] === null || $rows[0]['activation_time'] > $now) {
        return null;
    }
    return billboard_end($rows[0]) > $now ? $rows[0] : null;
}

function billboard_active_rows()
{
    return $GLOBALS['SITE_DB']->query_select('community_billboard', ['*'], ['active_now' => 1], '', 2, null, true);
}

function billboard_status($row, $current)
{
    if ($row['activation_time'] === null) {
        return 'NOT_USED_PREVIOUSLY';
    }
    return (($current['id'] ?? null) === $row['id']) ? 'CURRENT' : 'USED_PREVIOUSLY';
}

function billboard_revision($row)
{
    return hash('sha256', serialize([$row['id'], $row['member_id'], $row['days'], $row['notes'],
        $row['activation_time'], $row['active_now'], get_translated_text($row['the_message'])]));
}

function add_community_billboard_message($message, $days, $notes, $validated)
{
    if (!billboard_days_valid($days)) {
        warn_exit(do_lang_tempcode('COMMUNITY_BILLBOARD_POSITIVE_DAYS'));
    }
    require_code('global4');
    prevent_double_submit('ADD_COMMUNITY_BILLBOARD', null, $message);
    $map = ['bb_token' => '', 'notes' => $notes, 'activation_time' => null, 'active_now' => 0, 'days' => $days,
        'order_time' => time(), 'member_id' => get_member()];
    $map += insert_lang_comcode('the_message', $message, 2);
    $id = $GLOBALS['SITE_DB']->query_insert('community_billboard', $map, true);
    log_it('ADD_COMMUNITY_BILLBOARD', strval($id), $message);
    if ($validated == 1) {
        choose_community_billboard_message($id);
    }
    return $id;
}

// A staff duration adjustment changes scheduling only, never the original charge.
function edit_community_billboard_message($id, $message, $notes, $validated, $days = null, $revision = null)
{
    billboard_locked(function () use ($id, $message, $notes, $validated, $days, $revision) {
        $db = $GLOBALS['SITE_DB'];
        $row = $db->query_select('community_billboard', ['*'], ['id' => $id])[0] ?? null;
        if (!$row) {
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
        }
        if ($revision !== null && $revision !== billboard_revision($row)) {
            warn_exit(do_lang_tempcode('BILLBOARD_CHANGED'));
        }
        $days = $days ?? $row['days'];
        if (!billboard_days_valid($days)) {
            warn_exit(do_lang_tempcode('COMMUNITY_BILLBOARD_POSITIVE_DAYS'));
        }
        $map = ['notes' => $notes ?? $row['notes'], 'days' => $days];
        $map += lang_remap_comcode('the_message', $row['the_message'], $message);
        if ($validated != 1) {
            $map['active_now'] = 0;
        }
        $db->query_update('community_billboard', $map, ['id' => $id], '', 1);
        if ($validated == 1 && (!$row['active_now'] || $row['activation_time'] === null)) {
            billboard_activate_locked($id);
        }
        persistent_cache_delete('COMMUNITY_BILLBOARD');
        log_it('EDIT_COMMUNITY_BILLBOARD', strval($id), $message);
    });
}

function delete_community_billboard_message($id)
{
    billboard_locked(function () use ($id) {
        $db = $GLOBALS['SITE_DB'];
        $message = $db->query_select_value('community_billboard', 'the_message', ['id' => $id]);
        log_it('DELETE_COMMUNITY_BILLBOARD', strval($id), get_translated_text($message));
        $db->query_delete('community_billboard', ['id' => $id], '', 1);
        delete_lang($message);
        persistent_cache_delete('COMMUNITY_BILLBOARD');
    });
}

function choose_community_billboard_message($id)
{
    billboard_locked(function () use ($id) {
        billboard_activate_locked($id);
    });
}

function billboard_activate_locked($id)
{
    $db = $GLOBALS['SITE_DB'];
    $row = $db->query_select('community_billboard', ['*'], ['id' => $id])[0] ?? null;
    if (!$row || !billboard_days_valid($row['days'])) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    $db->query_update('community_billboard', ['active_now' => 0], ['active_now' => 1]);
    $db->query_update('community_billboard', ['activation_time' => time(), 'active_now' => 1], ['id' => $id], '', 1);
    persistent_cache_delete('COMMUNITY_BILLBOARD');
    log_it('CHOOSE_COMMUNITY_BILLBOARD', strval($id), get_translated_text($row['the_message']));
}

function create_selection_list_community_billboard_messages()
{
    $rows = $GLOBALS['SITE_DB']->query_select('community_billboard', ['*'], null, 'ORDER BY order_time ASC,id ASC');
    $active = array_values(array_filter($rows, static function ($row) { return $row['active_now'] == 1; }));
    $current = billboard_current($active, time());
    $out = new Tempcode();
    foreach ($rows as $row) {
        $label = billboard_status($row, $current);
        $selected = $label === 'CURRENT';
        $status = do_lang_tempcode($label);
        $message = get_translated_text($row['the_message']);
        $text = do_template('COMMUNITY_BILLBOARD_STORE_LIST_LINE', array('_GUID' => 'e4a5d54fa6cdc7848bd95bc017c60469', 'MESSAGE' => $message, 'STATUS' => $status));
        $out->attach(form_input_list_entry(strval($row['id']), $selected, protect_from_escaping($text->evaluate())));
    }
    return $out;
}

function billboard_post_days()
{
    $value = strval(post_param_string('days', ''));
    return preg_match('/^[0-9]+$/D', $value) && billboard_days_valid(intval($value)) ? intval($value) : 0;
}

function billboard_refresh_points($member)
{
    // The forum driver caches the backing custom fields separately from point_info.
    unset($GLOBALS['MEMBER_CACHE_FIELD_MAPPINGS'][$member], $GLOBALS['POINT_INFO_CACHE'][$member],
        $GLOBALS['POINTS_USED_CACHE'][$member], $GLOBALS['TOTAL_POINTS_CACHE'][$member]);
}

function billboard_price($days)
{
    $raw = get_option('community_billboard');
    if (!billboard_days_valid($days) || !is_string($raw) || !preg_match('/^[0-9]+$/D', $raw)
        || intval($raw) > intdiv(2147483647, $days)) {
        return null;
    }
    return intval($raw) * $days;
}

function billboard_quote($member, $days, $message, $total, $ticket)
{
    require_code('crypt');
    return hash_hmac('sha256', serialize(['billboard', $member, $days, $message, $total, $ticket, get_site_salt()]),
        $GLOBALS['SITE_INFO']['master_password']);
}

function billboard_order_update(&$order, $state, $extra = [])
{
    $changes = ['o_state' => $state] + $extra;
    $where = ['o_token' => $order['o_token'], 'o_state' => $order['o_state']];
    if (!$GLOBALS['SITE_DB']->query_update('billboard_orders', $changes, $where, '', 1, null, true)) {
        warn_exit(do_lang_tempcode('BILLBOARD_CHANGED'));
    }
    $order = $changes + $order;
}

// Run under the Billboard writer lock. Never infer a debit from the current balance.
function billboard_complete_order($order)
{
    $db = $GLOBALS['SITE_DB'];
    if ($order['o_state'] === 'paid') {
        $token = $order['o_token'];
        $matches = $db->query_select('community_billboard', ['id', 'member_id'], ['bb_token' => $token], '', 2);
        if (!$matches) {
            // Use the member's original translation/Comcode map, even during admin recovery.
            $fields = json_decode($order['o_payload'], true, 32, JSON_THROW_ON_ERROR);
            $id = $db->query_insert('community_billboard', [
                'bb_token' => $token, 'member_id' => $order['o_member'], 'order_time' => $order['o_time'],
                'days' => $order['o_days'], 'notes' => '', 'activation_time' => null, 'active_now' => 0,
            ] + $fields, true);
        } elseif (count($matches) === 1 && $matches[0]['member_id'] === $order['o_member']) {
            $id = $matches[0]['id'];
        } else {
            return false;
        }
        billboard_order_update($order, 'queued', ['o_row' => $id, 'o_payload' => '']);
    }
    if ($order['o_state'] === 'queued') {
        require_code('notifications');
        $url = build_url(['page' => 'admin_community_billboard'], 'adminzone', null, false, false, true);
        $lang = get_site_default_lang();
        $subject = do_lang('TITLE_NEWCOMMUNITY_BILLBOARD', null, null, null, $lang);
        $body = do_notification_lang('MAIL_COMMUNITY_BILLBOARD_TEXT', comcode_escape($order['o_message']), comcode_escape($url->evaluate()), null, $lang);
        // An interrupted send must be reviewed, never dispatched twice by a browser retry.
        billboard_order_update($order, 'sending');
        // The site-wide CC address may be outside the moderation team.
        dispatch_notification('pointstore_request_community_billboard', null, $subject, $body, null, null, 3, false, true);
        billboard_order_update($order, 'done', ['o_message' => '']);
    }
    return $order['o_state'] === 'done';
}
