<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    referrals
 */

function referral_invite_key($sender, $address)
{
    return hash('sha256', strval(intval($sender)) . ':' . strtolower(trim($address)));
}

// Resolve an invitation batch on the site connection, then verify membership
// on the forum connection. Never expose a replacement address owner's identity.
function referral_report_origins(&$invites)
{
    $site = $GLOBALS['SITE_DB'];
    if (!$invites || !$site->table_exists('referral_origins')) {
        return;
    }
    $keys = array();
    foreach ($invites as $i => $row) {
        $keys[$i] = referral_invite_key($row['inviter_id'], $row['referee_email']);
    }
    $matches = array();
    $ids = array();
    $sql = 'SELECT * FROM ' . $site->get_table_prefix() . "referral_origins WHERE o_invite IN ('" . implode("','", $keys) . "')";
    foreach ($site->query($sql) as $origin) {
        $matches[$origin['o_invite']][] = $origin;
        $ids[] = strval(intval($origin['o_recipient']));
    }
    $members = array();
    if ($ids) {
        $forum = $GLOBALS['FORUM_DB'];
        foreach ($forum->query('SELECT id,m_username,m_join_time FROM ' . $forum->get_table_prefix() . 'f_members WHERE id IN (' . implode(',', $ids) . ')') as $member) {
            $members[$member['id']] = $member;
        }
    }
    foreach ($keys as $i => $key) {
        $links = $matches[$key] ?? array();
        if (!$links) {
            continue; // Legacy report rows are checked against credits below.
        }
        $member = $members[$links[0]['o_recipient']] ?? null;
        $valid = (count($links) === 1) && ($member !== null) && ($member['m_join_time'] == $links[0]['o_recipient_join']);
        $invites[$i]['referee_id'] = $valid ? $member['id'] : null;
        $invites[$i]['referee'] = $valid ? $member['m_username'] : null;
        $invites[$i]['linked'] = true;
    }
}

// User-supplied names are suggestions, never a replacement for an invite.
// Numeric IDs are accepted only in visible referral links, not as POST IDs.
function referral_candidate($value, $link = false)
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    $forum = $GLOBALS['FORUM_DB'];
    if ($link && preg_match('/^[1-9][0-9]*$/D', $value)) {
        if (strval(intval($value)) !== $value) {
            return null;
        }
        $rows = $forum->query_select('f_members', array('id', 'm_username'), array('id' => intval($value)), '', 1);
    } else {
        $rows = $forum->query_select('f_members', array('id', 'm_username'), array('m_username' => $value), '', 2);
        if (!$link) {
            $emails = $forum->query_select('f_members', array('id', 'm_username'), array('m_email_address' => $value), '', 2);
            foreach ($emails as $row) {
                if (!$rows || ($rows[0]['id'] !== $row['id'])) {
                    $rows[] = $row;
                }
            }
        }
    }
    if ((count($rows) !== 1) || is_guest($rows[0]['id'])) {
        return null;
    }
    return $rows[0];
}

function referral_account_ready($id)
{
    $rows = $GLOBALS['FORUM_DB']->query_select('f_members', array('m_validated', 'm_is_perm_banned', 'm_validated_email_confirm_code'), array('id' => $id), '', 1);
    return $rows && ($rows[0]['m_validated'] == 1) && ($rows[0]['m_is_perm_banned'] == 0)
        && (strval($rows[0]['m_validated_email_confirm_code']) === '');
}

function referral_parties($referee, $referrer)
{
    if (($referee <= 0) || ($referrer <= 0) || (intval($referee) === intval($referrer)) || is_guest($referee) || is_guest($referrer)) {
        return null;
    }
    $forum = $GLOBALS['FORUM_DB'];
    $members = array();
    foreach (array($referee, $referrer) as $id) {
        $rows = $forum->query_select('f_members', array('m_email_address', 'm_join_time'), array('id' => $id), '', 1);
        if (!$rows || (trim($rows[0]['m_email_address']) === '')) {
            return null;
        }
        $members[] = $rows[0];
    }
    $email = $members[0]['m_email_address'];
    if (strcasecmp(trim($email), trim($members[1]['m_email_address'])) === 0) {
        return null;
    }
    $owners = $forum->query_select('f_members', array('id'), array('m_email_address' => $email), '', 2);
    return (count($owners) === 1 && intval($owners[0]['id']) === intval($referee)) ? $members : null;
}

// Resolve ongoing awards by account identity, never by ownership of an
// invitation email today. Legacy accounts need consistent ID-based credits.
function referral_origin($referee)
{
    $site = $GLOBALS['SITE_DB'];
    $links = $site->table_exists('referral_origins') ? $site->query_select('referral_origins', array('*'), array('o_recipient' => $referee), '', 1) : array();
    if ($links) {
        $link = $links[0];
        $pair = referral_parties($referee, $link['o_sender']);
        if (($pair === null) || ($pair[0]['m_join_time'] != $link['o_recipient_join']) || ($pair[1]['m_join_time'] != $link['o_sender_join'])) {
            return null;
        }
        return $link['o_sender'];
    }
    $prior = $site->query_select('referees_qualified_for', array('DISTINCT q_referrer'), array('q_referee' => $referee), '', 2);
    if (count($prior) !== 1) {
        return null;
    }
    $id = $prior[0]['q_referrer'];
    $pair = referral_parties($referee, $id);
    if ($pair === null) {
        return null;
    }
    $first = $site->query_select_value_if_there('referees_qualified_for', 'MIN(q_time)', array('q_referee' => $referee));
    return ($first >= max($pair[0]['m_join_time'], $pair[1]['m_join_time'])) ? $id : null;
}

// Called only for a newly created account. Retain the CMS invitation gate,
// including consumption of a real invitation when no credit can be assigned.
function referral_register_origin($member, $email, $suggestion)
{
    $forum = $GLOBALS['FORUM_DB'];
    $site = $GLOBALS['SITE_DB'];
    if (($member <= 0) || is_guest($member) || (trim($email) === '') || !$site->table_exists('referral_origins')) {
        return;
    }
    if ($site->query_select('referral_origins', array('o_recipient'), array('o_recipient' => $member), '', 1)) {
        return;
    }
    $where = array('i_email_address' => $email);
    $invites = $forum->query_select('f_invites', array('i_inviter', 'i_taken', 'i_email_address'), $where, ' ORDER BY i_time', 2);
    if ($invites) {
        $forum->query_update('f_invites', array('i_taken' => 1), $where + array('i_taken' => 0), '', 1);
        if ((count($invites) !== 1) || ($invites[0]['i_taken'] != 0)) {
            return;
        }
        $sender = $invites[0]['i_inviter'];
    } else {
        $candidate = referral_candidate($suggestion);
        if ($candidate === null) {
            return;
        }
        $sender = $candidate['id'];
    }
    $pair = referral_parties($member, $sender);
    if (($pair === null) || ($pair[0]['m_email_address'] !== $email)) {
        return;
    }
    $site->query_insert('referral_origins', array('o_recipient' => $member, 'o_sender' => $sender,
        'o_invite' => referral_invite_key($sender, $invites ? $invites[0]['i_email_address'] : $email),
        'o_recipient_join' => $pair[0]['m_join_time'], 'o_sender_join' => $pair[1]['m_join_time']));
    if (!$invites) {
        $forum->query_insert('f_invites', $where + array('i_inviter' => $sender, 'i_time' => time(), 'i_taken' => 1));
    }
}

/** Read configured sections safely, retaining legacy top-level global flags. */
function get_referral_schemes()
{
    $path = get_custom_file_base() . '/text_custom/referrals.txt';
    if ((!is_file($path)) || (!is_readable($path))) {
        return array();
    }
    $parsed = @parse_ini_file($path, true);
    if (!is_array($parsed)) {
        return array();
    }
    $ret = array();
    foreach ($parsed as $name => $section) {
        if (is_array($section)) {
            $ret[$name] = array_filter($section, function ($value) { return !is_array($value); });
        }
    }
    foreach (array('visible_referrer_field', 'referrer_cookies', 'notify_if_join_but_no_referral') as $key) {
        if ((isset($parsed[$key])) && (!is_array($parsed[$key])) && (!isset($ret['global'][$key]))) {
            if (!isset($ret['global'])) {
                $ret['global'] = array();
            }
            $ret['global'][$key] = $parsed[$key];
        }
    }
    return $ret;
}

function get_referral_scheme_stats_for($referrer, $scheme_name, $raw = false)
{
    $num_total_by_referrer = count($GLOBALS['FORUM_DB']->query_select('f_invites', array('DISTINCT i_email_address'), array('i_inviter' => $referrer)));
    $num_total_qualified_by_referrer = $GLOBALS['SITE_DB']->query_select_value('referees_qualified_for', 'COUNT(*)', array('q_referrer' => $referrer, 'q_scheme_name' => $scheme_name));

    if (!$raw) {
        $num_total_qualified_by_referrer += referral_payment_delta($referrer, $scheme_name);
        $dif = $GLOBALS['SITE_DB']->query_select_value_if_there('referrer_override', 'o_referrals_dif', array('o_referrer' => $referrer, 'o_scheme_name' => $scheme_name));
        if (!is_null($dif)) {
            $num_total_qualified_by_referrer += $dif;
        }
    }

    return array($num_total_qualified_by_referrer, $num_total_by_referrer);
}

// Only an attributed new signup can create pending work. Never scan old
// accounts or convert a later validation into a new purchase or refund.
function referral_signup($member)
{
    if (referral_account_ready($member)) {
        assign_referral_awards($member, 'join');
        return;
    }
    $db = $GLOBALS['SITE_DB'];
    if (!$db->table_exists('referral_pending_joins')) {
        return;
    }
    $sender = referral_origin($member);
    if (($sender === null) || !referral_account_ready($sender)) {
        return;
    }
    $row = $GLOBALS['FORUM_DB']->query_select('f_members', array('m_email_address', 'm_validated', 'm_is_perm_banned', 'm_validated_email_confirm_code'), array('id' => $member), '', 1);
    if (!$row || $row[0]['m_is_perm_banned']) {
        return;
    }
    $schemes = array();
    foreach (get_referral_schemes() as $name => $scheme) {
        if (($name !== 'global') && (($scheme['referral_trigger__join'] ?? '0') === '1')) {
            $schemes[$name] = hash('sha256', serialize($scheme));
        }
    }
    if ($schemes) {
        $db->query_insert('referral_pending_joins', array(
            'p_member' => $member, 'p_sender' => $sender, 'p_invite' => referral_invite_key($sender, $row[0]['m_email_address']),
            'p_email' => (strval($row[0]['m_validated_email_confirm_code']) === '') ? 0 : 1,
            'p_staff' => $row[0]['m_validated'] ? 0 : 1, 'p_schemes' => json_encode($schemes, JSON_THROW_ON_ERROR), 'p_time' => time(),
        ));
    }
}

function referral_pending_join($member)
{
    $db = $GLOBALS['SITE_DB'];
    if (!$db->table_exists('referral_pending_joins')) {
        return null;
    }
    $rows = $db->query_select('referral_pending_joins', array('*'), array('p_member' => $member), '', 1);
    return $rows[0] ?? null;
}

// Called after a successful confirmation or staff approval. Consume only
// that requirement. The ordinary per-scheme event claims arbitrate races.
function referral_validated($member, $gate, $old_join = null, $new_join = null)
{
    $pending = referral_pending_join($member);
    if (!$pending || !in_array($gate, array('email', 'staff'), true)) {
        return;
    }
    $db = $GLOBALS['SITE_DB'];
    $sender = $pending['p_sender'];
    $row = $GLOBALS['FORUM_DB']->query_select('f_members', array('m_email_address', 'm_join_time', 'm_validated', 'm_is_perm_banned', 'm_validated_email_confirm_code'), array('id' => $member), '', 1);
    if (!$row || $row[0]['m_is_perm_banned'] || ($pending['p_invite'] !== referral_invite_key($sender, $row[0]['m_email_address']))) {
        return;
    }
    if ($gate === 'staff') {
        if (!$row[0]['m_validated']) {
            return;
        }
        // A full CNS approval resets join time for welcome mail. Match the
        // old identity and the exact new value supplied by that transition.
        if ($pending['p_staff'] && ($old_join !== null) && ($new_join !== null) && ($row[0]['m_join_time'] == $new_join)) {
            $db->query_update('referral_origins', array('o_recipient_join' => $new_join), array(
                'o_recipient' => $member, 'o_sender' => $sender, 'o_recipient_join' => $old_join, 'o_invite' => $pending['p_invite'],
            ));
        }
    } elseif (strval($row[0]['m_validated_email_confirm_code']) !== '') {
        return;
    }
    if (referral_origin($member) != $sender) {
        return;
    }
    $key = array('p_member' => $member, 'p_sender' => $sender, 'p_invite' => $pending['p_invite']);
    $db->query_update('referral_pending_joins', array('p_' . $gate => 0), $key);
    $ready = referral_pending_join($member);
    if (!$ready || $ready['p_email'] || $ready['p_staff'] || !referral_account_ready($member) || !referral_account_ready($sender)) {
        return;
    }
    $original = json_decode($ready['p_schemes'], true);
    if (!is_array($original) || !$original) {
        return;
    }
    assign_referral_awards($member, 'join', null, null, $original);
    $db->query_delete('referral_pending_joins', $key + array('p_email' => 0, 'p_staff' => 0));
}

/**
 * The caller supplies a stable, server-side event reference for repeatable
 * purchases. A join has one identity per member, even in repeatable schemes.
 */
function assign_referral_awards($referee, $trigger, $event_id = null, $payment = null, $signup_schemes = null)
{
    $ini_file = get_referral_schemes();
    if ($ini_file === array()) {
        return;
    }

    $referee_username = $GLOBALS['FORUM_DRIVER']->get_username($referee);
    $referee_displayname = $GLOBALS['FORUM_DRIVER']->get_username($referee, true);
    $referee_email = $GLOBALS['FORUM_DRIVER']->get_member_email_address($referee);
    if ($referee_email == '') {
        return; // Weird situation! Somehow the member has no email address defined and hence we can't lookup the referral, can't normally happen
    }

    // Do not dispatch rewards on behalf of pending or banned accounts.
    // Delayed joins must come through the validation gate.
    if (!referral_account_ready($referee)) {
        return;
    }
    require_lang('referrals');
    require_code('notifications');

    $referrer = referral_origin($referee);
    if (is_null($referrer)) {
        if (($trigger === 'join') && (($ini_file['global']['notify_if_join_but_no_referral'] ?? '0') === '1')) {
            $anonymous = do_lang('REF_PRIVATE_MEMBER');
            dispatch_notification(
                'referral_staff', null,
                do_lang('MAIL_REFERRALS__NONREFERRAL__TOSTAFF_SUBJECT', $anonymous, $anonymous),
                do_notification_lang('MAIL_REFERRALS__NONREFERRAL__TOSTAFF_BODY', $anonymous, $anonymous),
                null, A_FROM_SYSTEM_PRIVILEGED, 3, false, true
            );
        }

        return;
    }
    if (!referral_account_ready($referrer)) {
        return;
    }
    $referrer_username = $GLOBALS['FORUM_DRIVER']->get_username($referrer);
    if (is_null($referrer_username)) {
        return; // Deleted member
    }
    $referrer_displayname = $GLOBALS['FORUM_DRIVER']->get_username($referrer, true);
    if (is_guest($referrer)) {
        return;
    }
    $referrer_email = $GLOBALS['FORUM_DRIVER']->get_member_email_address($referrer);

    foreach ($ini_file as $ini_file_section_name => $ini_file_section) {
        if ($ini_file_section_name != 'global') {
            if (($signup_schemes !== null) && (($signup_schemes[$ini_file_section_name] ?? '') !== hash('sha256', serialize($ini_file_section)))) {
                continue;
            }
            $ini_file_section['name'] = $ini_file_section_name;

            list($num_total_qualified_by_referrer, $num_total_by_referrer) = get_referral_scheme_stats_for($referrer, $ini_file_section_name);
            $one_trigger_already = !is_null($GLOBALS['SITE_DB']->query_select_value_if_there('referees_qualified_for', 'q_referee', array('q_scheme_name' => $ini_file_section_name, 'q_referee' => $referee)));

            _assign_referral_awards(
                $trigger,

                $ini_file_section_name,
                $ini_file_section,

                $referee, $referee_username, $referee_displayname, $referee_email, $one_trigger_already,
                $referrer, $referrer_username, $referrer_displayname, $referrer_email,

                $num_total_qualified_by_referrer, $num_total_by_referrer, $event_id, $payment
            );
        }
    }
}

/**
 * A primary-key insert chooses one worker even on MyISAM. A failed insert
 * must never be mistaken for ownership. Keep interrupted claims for review:
 * replaying them could resend a notification or repeat an external effect.
 */
function referral_claim_event($scheme_name, $referee, $trigger, $event_id, $single)
{
    $db = $GLOBALS['SITE_DB'];
    // Direct calls and database-backed hooks can represent the same ID
    // as an integer or a decimal string. Both must compete for one claim.
    $referee = intval($referee);
    $scheme_name = strval($scheme_name);
    $event_id = ($event_id === null) ? null : strval($event_id);
    $identity = $single ? array('single', $scheme_name, $referee) : array('event', $scheme_name, $referee, $trigger, $event_id);
    $key = array('r_key' => hash('sha256', serialize($identity)));
    if ($db->query_select_value_if_there('referral_events', 'r_owner', $key) !== null) {
        return null;
    }
    $owner = bin2hex(random_bytes(16));
    $db->query_insert('referral_events', $key + array(
        'r_owner' => $owner,
        'r_scheme' => $scheme_name,
        'r_referee' => $referee,
        'r_trigger' => $trigger,
        'r_time' => time(),
        'r_done' => 0,
    ), false, true);
    $winner = $db->query_select_value_if_there('referral_events', 'r_owner', $key);
    if ($winner === null) {
        throw new RuntimeException('Could not record referral event');
    }
    return ($winner === $owner) ? ($key + array('r_owner' => $owner)) : null;
}

// Level zero records the adjusted balance before the first tracked change.
// Treat existing levels conservatively without manufacturing historical awards.
// A positive level is reserved before notifications or custom hooks run. Its
// event receipt remains unfinished if delivery stops part-way through.
function referral_reserve_level($scheme, $referrer, $level, $initial, $event)
{
    $db = $GLOBALS['SITE_DB'];
    $key = array('l_scheme' => strval($scheme), 'l_referrer' => intval($referrer), 'l_level' => intval($level));
    $rows = $db->query_select('referral_levels', array('l_initial'), $key, '', 1);
    if ($rows) {
        return ($level === 0) ? intval($rows[0]['l_initial']) : false;
    }
    $owner = bin2hex(random_bytes(16));
    $db->query_insert('referral_levels', $key + array(
        'l_initial' => max(0, intval($initial)), 'l_event' => $event,
        'l_owner' => $owner, 'l_time' => time(),
    ), false, true);
    $rows = $db->query_select('referral_levels', array('l_owner', 'l_initial'), $key, '', 1);
    if (!$rows) {
        throw new RuntimeException('Could not reserve referral reward level');
    }
    return ($level === 0) ? intval($rows[0]['l_initial']) : ($rows[0]['l_owner'] === $owner);
}

function referral_initial_level($scheme, $referrer, $balance)
{
    if (!$GLOBALS['SITE_DB']->table_exists('referral_levels')) {
        return null; // Do not dispatch an unprotected threshold during upgrade.
    }
    return referral_reserve_level($scheme, $referrer, 0, $balance, '');
}

function _assign_referral_awards(
    $trigger,

    $scheme_name,
    $scheme,

    $referee, $referee_username, $referee_displayname, $referee_email, $one_trigger_already,
    $referrer, $referrer_username, $referrer_displayname, $referrer_email,

    $num_total_qualified_by_referrer, $num_total_by_referrer, $event_id = null, $payment = null
) {
    if ((intval($referrer) === intval($referee)) || is_guest($referrer) || is_guest($referee)
        || ((trim($referee_email) !== '') && (strcasecmp(trim($referee_email), trim($referrer_email)) === 0))) {
        return false;
    }
    $scheme_title = isset($scheme['title']) ? $scheme['title'] : $scheme_name;

    // Preserve the positional language contract for scheme-specific templates,
    // but never pass account names into a subject, body or deferred translation.
    $referee_username = $referee_displayname = $referrer_username = $referrer_displayname = do_lang('REF_PRIVATE_MEMBER');
    $report_url = find_script('referrer_report') . '?scheme=' . urlencode($scheme_name) . '&csv=1';

    $referrer_is_qualified = referrer_is_qualified($scheme, $referrer);

    $notify_if_non_qualified = (isset($scheme['notify_if_non_qualified'])) && ($scheme['notify_if_non_qualified'] == '1');
    $notify_staff_if_non_qualified = (!isset($scheme['notify_staff_if_non_qualified'])) || ($scheme['notify_staff_if_non_qualified'] == '1');

    $qualified_trigger = (isset($scheme['referral_trigger__' . $trigger])) && ($scheme['referral_trigger__' . $trigger] == '1');
    $single = $qualified_trigger && ((!isset($scheme['one_trigger_per_referee'])) || ($scheme['one_trigger_per_referee'] == '1'));
    if ($single && $one_trigger_already) {
        return false; // Covers qualifications predating event tracking
    }
    if ($trigger === 'join') {
        $event_id = null;
        if ($qualified_trigger && !$single && $one_trigger_already && ($GLOBALS['SITE_DB']->query_select_value_if_there('referees_qualified_for', 'id', array('q_scheme_name' => $scheme_name, 'q_referee' => $referee, 'q_action' => 'join')) !== null)) {
            return false;
        }
    }
    $claim = referral_claim_event($scheme_name, $referee, $trigger, $event_id, $single);
    if ($claim === null) {
        return false;
    }

    $repeat_level = false;
    if ($qualified_trigger) { // Valid referral
        $initial = referral_initial_level($scheme_name, $referrer, $num_total_qualified_by_referrer);
        $credit = $GLOBALS['SITE_DB']->query_insert('referees_qualified_for', array(
            'q_referee' => $referee,
            'q_referrer' => $referrer,
            'q_scheme_name' => $scheme_name,
            'q_email_address' => $referee_email,
            'q_time' => time(),
            'q_action' => $trigger,
        ), true);
        if (($payment !== null) && ($credit > 0)) {
            referral_link_payment($credit, $claim['r_key'], $scheme_name, $referrer, $referee, $trigger, $payment);
        }
        $num_total_qualified_by_referrer++;
        // The invitation already counted towards the distinct address total.
        // Taking it changes qualification status, not invitation volume.

        // Tell staff (referrer just completed a level)
        if (array_key_exists('level_' . strval($num_total_qualified_by_referrer), $scheme)) {
            $level_description = $scheme['level_' . strval($num_total_qualified_by_referrer)];
            $repeat_level = ($initial === null) || ($num_total_qualified_by_referrer <= $initial)
                || !referral_reserve_level($scheme_name, $referrer, $num_total_qualified_by_referrer, $initial, $claim['r_key']);
            if (!$repeat_level && ($referrer_is_qualified || $notify_staff_if_non_qualified)) {
                $subject_lang_string = $referrer_is_qualified ? 'MAIL_REFERRALS__QUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOSTAFF_AWARD_SUBJECT' : 'MAIL_REFERRALS__NONQUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOSTAFF_AWARD_SUBJECT';
                if (do_lang($subject_lang_string . '__' . $scheme_name, null, null, null, null, false) !== null) {
                    $subject_lang_string .= '__' . $scheme_name;
                }
                $subject = do_lang(
                    $subject_lang_string,
                    $level_description,
                    $referrer_username,
                    array(
                        $referee_username,
                        $scheme_title,
                        $referee_displayname,
                        $referrer_displayname,
                    )
                );
                $body_lang_string = $referrer_is_qualified ? 'MAIL_REFERRALS__QUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOSTAFF_AWARD_BODY' : 'MAIL_REFERRALS__NONQUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOSTAFF_AWARD_BODY';
                if (do_lang($body_lang_string . '__' . $scheme_name, null, null, null, null, false) !== null) {
                    $body_lang_string .= '__' . $scheme_name;
                }
                $body = do_notification_lang(
                    $body_lang_string,
                    comcode_escape($level_description),
                    comcode_escape($referrer_username),
                    array(
                        comcode_escape(integer_format($num_total_qualified_by_referrer)),
                        comcode_escape($referee_username),
                        $report_url,
                        comcode_escape(integer_format($num_total_by_referrer)),
                        comcode_escape($scheme_title),
                        comcode_escape($referee_displayname),
                        comcode_escape($referrer_displayname)
                    )
                );
                dispatch_notification(
                    'referral_staff',
                    null,
                    $subject,
                    $body,
                    null,
                    A_FROM_SYSTEM_PRIVILEGED, 3, false, true
                );
            }
        } else { // Tell staff (referrer is between levels / no level hit yet)
            if (($referrer_is_qualified) || ($notify_staff_if_non_qualified)) {
                $subject_lang_string = $referrer_is_qualified ? 'MAIL_REFERRALS__QUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOSTAFF_SUBJECT' : 'MAIL_REFERRALS__NONQUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOSTAFF_SUBJECT';
                if (do_lang($subject_lang_string . '__' . $scheme_name, null, null, null, null, false) !== null) {
                    $subject_lang_string .= '__' . $scheme_name;
                }
                $subject = do_lang(
                    $subject_lang_string,
                    $referrer_username,
                    $referee_username,
                    array(
                        $scheme_title,
                        $referee_displayname,
                        $referrer_displayname
                    )
                );
                $body_lang_string = $referrer_is_qualified ? 'MAIL_REFERRALS__QUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOSTAFF_BODY' : 'MAIL_REFERRALS__NONQUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOSTAFF_BODY';
                if (do_lang($body_lang_string . '__' . $scheme_name, null, null, null, null, false) !== null) {
                    $body_lang_string .= '__' . $scheme_name;
                }
                $body = do_notification_lang(
                    $body_lang_string,
                    comcode_escape($referrer_username),
                    comcode_escape(integer_format($num_total_qualified_by_referrer)),
                    array(
                        comcode_escape($referee_username),
                        $report_url,
                        comcode_escape(integer_format($num_total_by_referrer)),
                        comcode_escape($scheme_title),
                        comcode_escape($referee_displayname),
                        comcode_escape($referrer_displayname)
                    )
                );
                dispatch_notification(
                    'referral_staff',
                    null,
                    $subject,
                    $body,
                    null,
                    A_FROM_SYSTEM_PRIVILEGED, 3, false, true
                );
            }
        }

        // Tell referrer they got a referrer, but don't mention any awards explicitly regardless if achieved yet (because the staff will do this when they're ready with the award)
        if (($referrer_is_qualified) || ($notify_if_non_qualified)) {
            $subject_lang_string = $referrer_is_qualified ? 'MAIL_REFERRALS__QUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOREFERRER_SUBJECT' : 'MAIL_REFERRALS__NONQUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOREFERRER_SUBJECT';
            if (do_lang($subject_lang_string . '__' . $scheme_name, null, null, null, null, false) !== null) {
                $subject_lang_string .= '__' . $scheme_name;
            }
            $subject = do_lang(
                $subject_lang_string,
                $referee_username,
                $scheme_title,
                array(
                    $referee_displayname,
                    $referrer_username,
                    $referrer_displayname
                )
            );
            $body_lang_string = $referrer_is_qualified ? 'MAIL_REFERRALS__QUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOREFERRER_BODY' : 'MAIL_REFERRALS__NONQUALIFIEDREFERRER_QUALIFIEDREFERRAL__TOREFERRER_BODY';
            if (do_lang($body_lang_string . '__' . $scheme_name, null, null, null, null, false) !== null) {
                $body_lang_string .= '__' . $scheme_name;
            }
            $body = do_notification_lang(
                $body_lang_string,
                comcode_escape($referrer_username),
                comcode_escape(integer_format($num_total_qualified_by_referrer)),
                array(
                    comcode_escape($referee_username),
                    comcode_escape(integer_format($num_total_by_referrer)),
                    comcode_escape($scheme_title),
                    comcode_escape($referee_displayname),
                    comcode_escape($referrer_displayname)
                )
            );
            dispatch_notification(
                'referral',
                null,
                $subject,
                $body,
                array($referrer),
                A_FROM_SYSTEM_PRIVILEGED, 3, false, true
            );
        }
    } else {
        if ($trigger == 'join') { // Ready for FUTURE qualification
            // Say if first step of referral happened (non-qualified referral), even if we've set not to award them for it
            if (($referrer_is_qualified) || ($notify_staff_if_non_qualified)) {
                $subject_lang_string = $referrer_is_qualified ? 'MAIL_REFERRALS__QUALIFIEDREFERRER_NONQUALIFIEDREFERRAL__TOSTAFF_SUBJECT' : 'MAIL_REFERRALS__NONQUALIFIEDREFERRER_NONQUALIFIEDREFERRAL__TOSTAFF_SUBJECT';
                if (do_lang($subject_lang_string . '__' . $scheme_name, null, null, null, null, false) !== null) {
                    $subject_lang_string .= '__' . $scheme_name;
                }
                $subject = do_lang(
                    $subject_lang_string,
                    $referrer_username,
                    $referee_username,
                    array(
                        $scheme_title,
                        $referee_displayname,
                        $referrer_displayname
                    )
                );
                $body_lang_string = $referrer_is_qualified ? 'MAIL_REFERRALS__QUALIFIEDREFERRER_NONQUALIFIEDREFERRAL__TOSTAFF_BODY' : 'MAIL_REFERRALS__NONQUALIFIEDREFERRER_NONQUALIFIEDREFERRAL__TOSTAFF_BODY';
                if (do_lang($body_lang_string . '__' . $scheme_name, null, null, null, null, false) !== null) {
                    $body_lang_string .= '__' . $scheme_name;
                }
                $body = do_notification_lang(
                    $body_lang_string,
                    comcode_escape($referrer_username),
                    comcode_escape($referee_username),
                    array(
                        $report_url,
                        comcode_escape(integer_format($num_total_qualified_by_referrer)),
                        comcode_escape(integer_format($num_total_by_referrer)),
                        comcode_escape($scheme_title),
                        comcode_escape($referee_displayname),
                        comcode_escape($referrer_displayname)
                    )
                );
                dispatch_notification(
                    'referral_staff',
                    null,
                    $subject,
                    $body,
                    null,
                    A_FROM_SYSTEM_PRIVILEGED, 3, false, true
                );
            }
            if (($referrer_is_qualified) || ($notify_if_non_qualified)) {
                $subject_lang_string = $referrer_is_qualified ? 'MAIL_REFERRALS__QUALIFIEDREFERRER_NONQUALIFIEDREFERRAL__TOREFERRER_SUBJECT' : 'MAIL_REFERRALS__NONQUALIFIEDREFERRER_NONQUALIFIEDREFERRAL__TOREFERRER_SUBJECT';
                if (do_lang($subject_lang_string . '__' . $scheme_name, null, null, null, null, false) !== null) {
                    $subject_lang_string .= '__' . $scheme_name;
                }
                $subject = do_lang(
                    $subject_lang_string,
                    $referee_username,
                    $scheme_title,
                    array(
                        $referee_displayname,
                        $referrer_username,
                        $referrer_displayname
                    )
                );
                $body_lang_string = $referrer_is_qualified ? 'MAIL_REFERRALS__QUALIFIEDREFERRER_NONQUALIFIEDREFERRAL__TOREFERRER_BODY' : 'MAIL_REFERRALS__NONQUALIFIEDREFERRER_NONQUALIFIEDREFERRAL__TOREFERRER_BODY';
                if (do_lang($body_lang_string . '__' . $scheme_name, null, null, null, null, false) !== null) {
                    $body_lang_string .= '__' . $scheme_name;
                }
                $body = do_notification_lang(
                    $body_lang_string,
                    comcode_escape($referrer_username),
                    comcode_escape($referee_username),
                    array(
                        comcode_escape(integer_format($num_total_qualified_by_referrer)),
                        comcode_escape(integer_format($num_total_by_referrer)),
                        comcode_escape($scheme_title),
                        comcode_escape($referee_displayname),
                        comcode_escape($referrer_displayname)
                    )
                );
                dispatch_notification(
                    'referral',
                    null,
                    $subject,
                    $body,
                    array($referrer),
                    A_FROM_SYSTEM_PRIVILEGED, 3, false, true
                );
            }
        }
    }

    // Run any actioning code defined in hooks
    // The legacy hook can grant a reward based on count alone. A second
    // crossing must not reach it. Other events retain their normal callbacks.
    $hooks = $repeat_level ? array() : find_all_hooks('systems', 'referrals');
    foreach (array_keys($hooks) as $hook) {
        require_code('hooks/systems/referrals/' . $hook);
        $ob = object_factory('Hook_referrals_' . $hook, true);
        if ($ob === null) {
            continue;
        }
        // Opt-in scheme context. Invoke exactly one method per hook and event.
        if (method_exists($ob, 'fire_referral_for_scheme') && is_callable(array($ob, 'fire_referral_for_scheme'))) {
            $ob->fire_referral_for_scheme($scheme_name, $trigger, $referrer, $referrer_is_qualified, $referee, $qualified_trigger, $num_total_qualified_by_referrer, $num_total_by_referrer, $one_trigger_already);
        } else {
            $ob->fire_referral($trigger, $referrer, $referrer_is_qualified, $referee, $qualified_trigger, $num_total_qualified_by_referrer, $num_total_by_referrer, $one_trigger_already);
        }
    }

    $GLOBALS['SITE_DB']->query_update('referral_events', array('r_done' => 1), $claim);
    return $qualified_trigger;
}

function referrer_is_qualified($scheme, $member_id)
{
    if (is_guest($member_id)) {
        return false;
    }

    $is_qualified_override = $GLOBALS['SITE_DB']->query_select_value_if_there('referrer_override', 'o_is_qualified', array('o_referrer' => $member_id, 'o_scheme_name' => $scheme['name']));
    if (!is_null($is_qualified_override)) {
        return ($is_qualified_override == 1);
    }

    $logic = strtoupper(trim($scheme['referrer_qualification_logic'] ?? 'OR'));
    if (!in_array($logic, array('AND', 'OR'), true)) {
        return false;
    }

    // Evaluate enabled rules, including those for groups the member lacks.
    $db = $GLOBALS['SITE_DB'];
    $prefix = $db->get_table_prefix();
    $groups = null;
    $found = false;
    foreach ($scheme as $key => $value) {
        if ((substr($key, 0, 24) !== 'referrer_qualified_for__') || (strval($value) !== '1')) {
            continue;
        }
        $found = true;
        $rule = substr($key, 24);
        $matches = array();
        $pass = false;
        if ($rule === 'all') {
            $pass = true;
        } elseif (preg_match('/^(primary_group|group)_([1-9][0-9]*)$/D', $rule, $matches)) {
            if ($matches[1] === 'primary_group') {
                require_code('cns_members');
                $pass = (strval(cns_get_member_primary_group($member_id)) === $matches[2]);
            } else {
                if ($groups === null) {
                    $groups = array_map('strval', $GLOBALS['FORUM_DRIVER']->get_members_groups($member_id));
                }
                $pass = in_array($matches[2], $groups, true);
            }
        } elseif ($rule === 'event') {
            if (addon_installed('calendar') && $db->table_exists('calendar_events')) {
                $member = strval(intval($member_id));
                $pass = (bool)$db->query('SELECT id FROM ' . $prefix . 'calendar_events WHERE validated=1 AND (e_submitter=' . $member . ' OR e_member_calendar=' . $member . ')', 1);
            }
        } elseif (($rule === 'misc_purchase') || preg_match('/^purchase_([1-9][0-9]*)$/D', $rule, $matches)) {
            $specific = ($rule !== 'misc_purchase');
            if (addon_installed('shopping') && $db->table_exists('shopping_order') && (!$specific || $db->table_exists('shopping_order_details'))) {
                $sql = 'SELECT o.id FROM ' . $prefix . 'shopping_order o';
                if ($specific) {
                    $sql .= ' JOIN ' . $prefix . 'shopping_order_details d ON d.order_id=o.id AND d.p_quantity>0 AND d.p_id=' . strval(intval($matches[1]));
                }
                $sql .= ' WHERE o.c_member=' . strval(intval($member_id)) . ' AND ('
                    . db_string_equal_to('o.order_status', 'ORDER_STATUS_payment_received') . ' OR '
                    . db_string_equal_to('o.order_status', 'ORDER_STATUS_dispatched') . ')';
                $pass = (bool)$db->query($sql, 1);
            }
        }
        if (($logic === 'AND') && !$pass) {
            return false;
        }
        if (($logic === 'OR') && $pass) {
            return true;
        }
    }
    return $found && ($logic === 'AND');
}

/**
 * Page the expanded report, including individual actions and adjustments.
 * Forum and site data may live on different connections. Read one batch
 * at a time and keep only the requested slice, even for large adjustments.
 */
function referral_report_page($member_id, $scheme_name, $start, $max)
{
    $forum = $GLOBALS['FORUM_DB'];
    $site = $GLOBALS['SITE_DB'];
    $prefix = $forum->get_table_prefix();
    $where = db_string_not_equal_to('i_email_address', '') . ' AND i_inviter<>' . strval($GLOBALS['FORUM_DRIVER']->get_guest_id());
    if ($member_id !== null) {
        $where .= ' AND i_inviter=' . strval($member_id);
    }

    // One invitation per inviter/address. Never choose an arbitrary member
    // when the same address appears on several accounts.
    $sql = 'SELECT i.invite_time AS time, i.i_inviter AS inviter_id, i.i_email_address AS referee_email, i.taken AS qualified,
                   referrer.id AS referrer_id, referrer.m_username AS referrer, referrer.m_email_address AS referrer_email,
                   referee.id AS referee_id, referee.m_username AS referee
            FROM (SELECT i_inviter, i_email_address, MIN(i_time) AS invite_time, MAX(i_taken) AS taken
                  FROM ' . $prefix . 'f_invites WHERE ' . $where . ' GROUP BY i_inviter, i_email_address) i
            LEFT JOIN ' . $prefix . 'f_members referrer ON referrer.id=i.i_inviter
            LEFT JOIN ' . $prefix . 'f_members referee ON referee.m_email_address=i.i_email_address
                AND NOT EXISTS (SELECT 1 FROM ' . $prefix . 'f_members other_member
                    WHERE other_member.m_email_address=i.i_email_address AND other_member.id<>referee.id)
            ORDER BY i.invite_time DESC, i.i_inviter, i.i_email_address';

    $page = array();
    $total = 0;
    $batch = 200;
    $track_origins = $site->table_exists('referral_origins');
    for ($offset = 0; ; $offset += $batch) {
        $invites = $forum->query($sql, $batch, $offset);
        referral_report_origins($invites);
        $ids = array();
        foreach ($invites as $ref) {
            if (($ref['qualified'] == 1) && ($ref['referee_id'] !== null)) {
                $ids[$ref['referee_id']] = strval(intval($ref['referee_id']));
            }
        }
        $actions = array();
        if (count($ids) != 0) {
            $filter = ' AND q_referee IN (' . implode(',', $ids) . ')';
            if ($member_id !== null) {
                $filter .= ' AND q_referrer=' . strval($member_id);
            }
            $rows = $site->query_select('referees_qualified_for', array('q_referrer', 'q_referee', 'q_time', 'q_action'), array('q_scheme_name' => $scheme_name), $filter . ' ORDER BY q_time DESC, id DESC');
            foreach ($rows as $row) {
                $actions[$row['q_referrer']][$row['q_referee']][] = $row;
            }
        }
        foreach ($invites as $ref) {
            $events = (($ref['qualified'] == 1) && ($ref['referee_id'] !== null)) ? ($actions[$ref['inviter_id']][$ref['referee_id']] ?? array()) : array();
            if (empty($ref['linked']) && !$events && $track_origins) {
                $ref['referee_id'] = null;
                $ref['referee'] = null;
            }
            $ref['qualified'] = (count($events) == 0) ? 0 : 1;
            $length = count($events) + 1; // Actions followed by the invitation itself
            $first = max(0, $start - $total);
            $end = min($length, $start - $total + $max);
            if ($first < $end) {
                $ref['events'] = array_slice($events, $first, $end - $first);
                $ref['show_invite'] = ($end == $length);
                $page[] = $ref;
            }
            $total += $length;
        }
        if (count($invites) < $batch) {
            break;
        }
    }

    $dif = ($member_id === null) ? 0 : intval($site->query_select_value_if_there('referrer_override', 'o_referrals_dif', array('o_referrer' => $member_id, 'o_scheme_name' => $scheme_name)));
    if ($member_id !== null) {
        $dif += referral_payment_delta($member_id, $scheme_name);
    }
    $adjustments = ($dif < 0) ? 1 : $dif;
    $visible = max(0, min($adjustments, $start - $total + $max) - max(0, $start - $total));
    return array($page, $total + $adjustments, ($visible == 0) ? null : (($dif < 0) ? $dif : $visible));
}

/**
 * Unfinished receipts may still be running. Credit rows have no event key.
 * Count related rows as context only, without inferring a completed award.
 */
function referral_unfinished_page($start, $max)
{
    $db = $GLOBALS['SITE_DB'];
    $where = array('r_done' => 0);
    $total = $db->query_select_value('referral_events', 'COUNT(*)', $where);
    $rows = $db->query_select('referral_events', array('r_key', 'r_time', 'r_scheme', 'r_referee', 'r_trigger'), $where, ' ORDER BY r_time ASC, r_key ASC', min(50, max(1, $max)), max(0, $start));
    $out = array();
    foreach ($rows as $row) {
        $match = array('q_scheme_name' => $row['r_scheme'], 'q_referee' => $row['r_referee'], 'q_action' => $row['r_trigger']);
        $count = $db->query_select_value('referees_qualified_for', 'COUNT(*)', $match);
        $same_second = $db->query_select_value('referees_qualified_for', 'COUNT(*)', $match + array('q_time' => $row['r_time']));
        $out[] = array(
            'reference' => substr($row['r_key'], 0, 16),
            'time' => $row['r_time'],
            'scheme' => $row['r_scheme'],
            'member' => $row['r_referee'],
            'trigger' => $row['r_trigger'],
            'related' => $count,
            'same_second' => $same_second,
        );
    }
    return array($total, $out);
}

// Protect every heading and value before Core quotes and doubles CSV quotes.
function referral_csv_text($value)
{
    $text = preg_replace('/[\x00-\x1f\x7f]/', ' ', strval($value));
    $formula = preg_match('/^[\p{Z}\p{Cf}\s]*[=+@＝＋－＠-]/u', $text);
    if ($formula === false) {
        $formula = preg_match('/^[\x00-\x20\x80-\xff]*[=+@-]/', $text);
    }
    return $formula ? "'" . $text : $text;
}

function referral_download_csv($rows)
{
    require_code('files2');
    header('X-Content-Type-Options: nosniff');
    // Preserve column order even when two sanitized labels are identical.
    $labels = array_map('referral_csv_text', array_keys($rows[0]));
    $data = array();
    foreach ($rows as $row) {
        $line = array();
        foreach (array_values($row) as $i => $value) {
            $label = $labels[$i];
            while (isset($line[$label])) {
                $label .= ' ';
            }
            $line[$label] = referral_csv_text($value);
        }
        $data[] = $line;
    }
    make_csv($data, 'referrals.csv');
}

function referrer_report_script($ret = false)
{
    $member_id = get_param_integer('member_id', null);
    $viewer = get_member();
    $admin = $GLOBALS['FORUM_DRIVER']->is_super_admin($viewer);
    $is_self = ($member_id === $viewer);
    if (is_guest($viewer) || (!$admin && (!$is_self || $ret))) {
        access_denied('ADMIN_ONLY');
    }
    if (!headers_sent()) {
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: no-referrer');
    }
    require_lang('referrals');
    $scheme_name = get_param_string('scheme', 'standard_scheme');
    $ini_file = get_referral_schemes();
    if (($scheme_name === 'global') || !isset($ini_file[$scheme_name])) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    $scheme = $ini_file[$scheme_name];
    $scheme['name'] = $scheme_name;

    $scheme_title = isset($scheme['title']) ? $scheme['title'] : $scheme_name;

    if (!is_null($member_id)) {
        if (!referrer_is_qualified($scheme, $member_id)) {
            warn_exit(do_lang_tempcode($is_self ? '_MEMBER_NOT_ON_REFERRAL_SCHEME' : 'MEMBER_NOT_ON_REFERRAL_SCHEME', escape_html($scheme_title)));
        }
    }

    $csv = (get_param_integer('csv', 0) == 1);

    if (!$admin) {
        // Do not load the detailed report for self-service requests.
        list($credits, $invites) = get_referral_scheme_stats_for($viewer, $scheme_name);
        if ($csv) {
            referral_download_csv(array(array(do_lang('REF_INVITE_COUNT') => $invites, do_lang('QUALIFIED_REFERRALS_COUNT') => $credits)));
            return null;
        }
        $out = new Tempcode();
        $out->attach(get_screen_title('_REFERRALS', true, array(escape_html($scheme_title))));
        $out->attach(paragraph(do_lang_tempcode('REF_OWN_TOTALS', integer_format($invites), integer_format($credits))));
        $out = globalise($out, null, '', true);
        $out->evaluate_echo();
        return null;
    }

    $max = min($csv ? 10000 : 100, max(1, get_param_integer('max', $csv ? 10000 : 30)));
    $start = max(0, get_param_integer('start', 0));
    list($referrals, $max_rows, $dif) = referral_report_page($member_id, $scheme_name, $start, $max);
    $data = array();
    if ((count($referrals) == 0) && (is_null($dif))) {
        inform_exit(do_lang_tempcode('NO_ENTRIES'), true);
    }
    foreach ($referrals as $ref) {
        $data_row = array();
        $data_row[do_lang('DATE_TIME')] = get_timezoned_date($ref['time'], true, true, false, true);
        if (is_null($member_id)) {
            $data_row[do_lang('TYPE_REFERRER')] = is_null($ref['referrer_id']) ? '' : strval($ref['referrer_id']);
            if (is_null($ref['referrer_id'])) {
                $data_row[do_lang('QUALIFIED_REFERRER', $scheme_title)] = do_lang('NA');
            } else {
                $data_row[do_lang('QUALIFIED_REFERRER', $scheme_title)] = do_lang(referrer_is_qualified($scheme, $ref['referrer_id']) ? 'YES' : 'NO');
            }
        }

        $qualifications = $ref['events'];

        $data_row[do_lang('REFEREE')] = is_null($ref['referee_id']) ? '' : strval($ref['referee_id']);
        $data_row[do_lang('QUALIFIED_REFERRAL', $scheme_name)] = do_lang(($ref['qualified'] == 1) ? 'YES' : 'NO');

        $data_row[do_lang('ACTION')] = do_lang('cns:JOINED');

        if ($ref['qualified'] == 0) {
            $data[] = $data_row;
        } else { // Show each individual qualification action
            foreach ($qualifications as $qual) {
                $data_row_x = $data_row;

                $test = do_lang('REFERRAL_TRIGGER__' . $qual['q_action'], null, null, null, null, false);
                if (!is_null($test)) {
                    $qual['q_action'] = $test;
                }
                $data_row_x[do_lang('ACTION')] = $qual['q_action'];
                $data_row_x[do_lang('QUALIFIED_REFERRAL', $scheme_name)] = do_lang('QUALIFY_BY_THIS');

                $data_row_x[do_lang('DATE_TIME')] = get_timezoned_date($qual['q_time']);

                $data[] = $data_row_x;
            }

            if ($ref['show_invite']) {
                $data[] = $data_row;
            }
        }
    }

    // Manual adjustment
    if (!is_null($dif)) {
        $data_row = array();
        $data_row[do_lang('DATE_TIME')] = do_lang('NA');

        if (is_null($member_id)) {
            $data_row[do_lang('TYPE_REFERRER')] = '';


            $data_row[do_lang('QUALIFIED_REFERRER', $scheme_title)] = do_lang('YES');
        }

        $data_row[do_lang('REFEREE')] = '';

        $data_row[do_lang('QUALIFIED_REFERRAL', $scheme_name)] = do_lang('NA');

        if ($dif < 0) {
            $data_row[do_lang('ACTION')] = do_lang('REFERRAL_TRIGGER__ADJUSTMENT_NEGATIVE', integer_format($dif));

            $data[] = $data_row;
        } else {
            for ($i = 0; $i < $dif; $i++) {
                $data_row[do_lang('ACTION')] = do_lang('REFERRAL_TRIGGER__ADJUSTMENT');

                $data[] = $data_row;
            }
        }
    }

    // Show results
    if ($csv) {
        referral_download_csv($data);
    } else {
        require_code('templates_results_table');

        $fields_title = new Tempcode();
        $fields = new Tempcode();
        foreach ($data as $i => $data_row) {
            if ($i == 0) {
                $fields_title->attach(results_field_title(array_keys($data_row)));
            }
            foreach ($data_row as $key => $val) {
                if (($key == do_lang('REFEREE')) || ($key == do_lang('TYPE_REFERRER'))) {
                    if ($val == '') {
                        $val = do_lang('UNKNOWN');
                    } else {
                        $val = $GLOBALS['FORUM_DRIVER']->member_profile_hyperlink(intval($val), true);
                    }
                }
                $data_row[$key] = escape_html($val);
            }
            $fields->attach(results_entry($data_row, false));
        }

        $results_table = results_table(do_lang('REFERRALS'), $start, 'start', $max, 'max', $max_rows, $fields_title, $fields);

        if ($ret) {
            return $results_table;
        }

        $title = get_screen_title('_REFERRALS', true, array(escape_html($scheme_title)));

        $out = new Tempcode();
        $out->attach($title);
        $out->attach($results_table);

        $out = globalise($out, null, '', true);
        $out->evaluate_echo();
    }

    return null;
}

// The original qualification and the administrator override are independent
// of payment decisions. A single append is the entire state change on MyISAM.
function referral_payment_delta($member, $scheme)
{
    $db = $GLOBALS['SITE_DB'];
    if (!$db->table_exists('referral_decisions')) {
        return 0;
    }
    return intval($db->query_select_value_if_there('referral_decisions', 'SUM(a_delta)', array('a_referrer' => $member, 'a_scheme' => $scheme)));
}

function referral_charge($txn, $purchase, $product)
{
    $db = $GLOBALS['SITE_DB'];
    if (in_array(trim($txn), array('', '-1'), true) || in_array(trim($purchase), array('', '-1'), true)) {
        return null;
    }
    $rows = $db->query_select('transactions', array('*'), array('id' => $txn, 't_status' => 'Completed'), '', 2);
    if ((count($rows) !== 1) || ($rows[0]['id'] !== $txn) || ($rows[0]['t_purchase_id'] !== $purchase)
        || ($rows[0]['t_type_code'] !== $product) || ($rows[0]['t_status'] !== 'Completed') || (trim($rows[0]['t_via']) === '')) {
        return null;
    }
    $sale = $rows[0];
    return array('p_txn' => $txn, 'p_via' => $sale['t_via'], 'p_purchase' => $purchase, 'p_product' => $product,
        'p_currency' => $sale['t_currency'], 'p_amount' => $sale['t_amount'], 'p_time' => $sale['t_time']);
}

function referral_link_payment($credit, $event, $scheme, $referrer, $referee, $trigger, $payment)
{
    $db = $GLOBALS['SITE_DB'];
    if (!$db->table_exists('referral_payments')) {
        return;
    }
    $sale = referral_charge(strval($payment[0]), strval($payment[1]), strval($payment[2]));
    if ($sale !== null) {
        $db->query_insert('referral_payments', $sale + array('p_credit' => $credit, 'p_event' => $event, 'p_scheme' => $scheme,
            'p_referrer' => $referrer, 'p_referee' => $referee, 'p_trigger' => $trigger));
    }
}

// Exact fixed-point comparison. Unsupported precision and zero stay in review.
function referral_payment_units($value)
{
    if (!preg_match('/^([0-9]{1,9})(?:\.([0-9]{1,2}))?$/D', $value, $parts) || (PHP_INT_SIZE < 8)) {
        return null;
    }
    $units = intval($parts[1]) * 100 + intval(str_pad($parts[2] ?? '', 2, '0'));
    return ($units > 0) ? $units : null;
}

// Never guess how to allocate a partial basket refund. Multiple reversals or
// contradictory notices need independent reconciliation before any action.
function referral_payment_target($link, $notices, $state)
{
    $paid = referral_payment_units($link['p_amount']);
    if (($paid === null) || ($link['p_via'] !== 'paypal') || !preg_match('/^[A-Z]{3}$/D', $link['p_currency'])) {
        return 'hold';
    }
    $refunded = 0;
    $reversed = 0;
    $cancelled = 0;
    $seen = array();
    foreach ($notices as $row) {
        $status = $row['t_status'];
        if (($row['t_type_code'] !== 'ADJUSTMENT_REVIEW') || ($row['t_via'] !== $link['p_via'])
            || ($row['t_parent_txn_id'] !== $link['p_txn']) || ($row['t_purchase_id'] !== $link['p_purchase'])
            || ($row['t_currency'] !== $link['p_currency']) || ($row['t_pending_reason'] !== 'Adjustment review required - parent ' . $link['p_product'])
            || !preg_match('/^Provider adjustment \[([A-Za-z0-9_-]{1,80})\] /', $row['t_memo'], $match)) {
            return 'hold';
        }
        $provider_id = $match[1];
        if (isset($seen[$provider_id]) || ($provider_id === $link['p_txn']) || ($provider_id === '-1')) {
            return 'hold';
        }
        $seen[$provider_id] = true;
        $amount = $row['t_amount'];
        if ($status === 'Canceled_Reversal') {
            if (referral_payment_units($amount) !== $paid) {
                return 'hold';
            }
            $cancelled++;
            continue;
        }
        $units = (substr($amount, 0, 1) === '-') ? referral_payment_units(substr($amount, 1)) : null;
        if ($units === null) {
            return 'hold';
        }
        if ($status === 'Refunded') {
            $refunded += $units;
        } elseif (($status === 'Reversed') && ($units === $paid)) {
            $reversed++;
        } else {
            return 'hold';
        }
    }
    if (($refunded > $paid) || ($reversed > 1) || ($cancelled > $reversed) || ($reversed && $refunded)) {
        return 'hold';
    }
    if ($state === 'withdrawn') {
        return 'withdrawn';
    }
    if ($reversed) {
        return $cancelled ? 'active' : 'suspended';
    }
    if (($state === 'suspended') || (($refunded > 0) && ($refunded < $paid) && (strpos($link['p_trigger'], 'purchase_') === 0))) {
        return 'hold';
    }
    return ($refunded === $paid) ? 'withdrawn' : 'active';
}

function referral_payment_review($credit)
{
    $db = $GLOBALS['SITE_DB'];
    $links = $db->query_select('referral_payments', array('*'), array('p_credit' => $credit));
    if (!$links) {
        return null;
    }
    $p = $links[0];
    $history = $db->query_select('referral_decisions', array('*'), array('a_credit' => $credit), ' ORDER BY a_seq');
    $prior = empty($history) ? 'active' : end($history)['a_after'];
    $scheme = get_referral_schemes()[$p['p_scheme']] ?? array();
    $manual = (($scheme['refund_mode'] ?? '') === 'manual');
    $notices = array();
    $target = 'hold';
    if ($db->table_exists('transactions')) {
        $charge = referral_charge($p['p_txn'], $p['p_purchase'], $p['p_product']);
        $notices = $db->query_select('transactions', array('*'), array('t_parent_txn_id' => $p['p_txn']), ' ORDER BY id,t_time');
        if (($charge !== null) && !array_diff_assoc($charge, $p)
            && $db->query_select('referral_events', array('r_key'), array('r_key' => $p['p_event'], 'r_done' => 1, 'r_scheme' => $p['p_scheme'], 'r_referee' => $p['p_referee'], 'r_trigger' => $p['p_trigger']))
            && $db->query_select('referees_qualified_for', array('id'), array('id' => $credit, 'q_scheme_name' => $p['p_scheme'], 'q_referrer' => $p['p_referrer'], 'q_referee' => $p['p_referee'], 'q_action' => $p['p_trigger']))) {
            $target = referral_payment_target($p, $notices, $prior);
        }
    }
    $evidence = array();
    foreach ($notices as $row) {
        $provider_id = preg_match('/^Provider adjustment \[([A-Za-z0-9_-]{1,80})\] /', $row['t_memo'], $matches) ? $matches[1] : '';
        $evidence[] = array($row['id'], $row['t_status'], $row['t_amount'], $row['t_currency'], $row['t_time'], $provider_id);
    }
    // A restoration requires the very reversal that was approved, even
    // if transaction logs were pruned or replaced in the meantime.
    if (($prior === 'suspended') && ($target === 'active')) {
        $previous = json_decode(end($history)['a_evidence'], true);
        if (!is_array($previous) || (count($previous) !== 1) || !in_array($previous[0], $evidence, true)) {
            $target = 'hold';
        }
    }
    $seq = count($history) + 1;
    $token = hash('sha256', serialize(array($p, $seq, $prior, $target, $evidence, $manual)));
    $allowed = $manual && ($target !== 'hold') && ($target !== $prior);
    return compact('p', 'history', 'prior', 'target', 'manual', 'evidence', 'seq', 'token', 'allowed');
}

function referral_approve_payment($credit, $token, $reason)
{
    if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()) || (trim($reason) === '') || (strlen($reason) > 200)) {
        return false;
    }
    $review = referral_payment_review($credit);
    if (!$review || !$review['allowed'] || !hash_equals($review['token'], $token)) {
        return false;
    }
    $p = $review['p'];
    list($balance) = get_referral_scheme_stats_for($p['p_referrer'], $p['p_scheme']);
    if (referral_initial_level($p['p_scheme'], $p['p_referrer'], $balance) === null) {
        return false;
    }
    $key = array('a_credit' => $credit, 'a_seq' => $review['seq']);
    $owner = bin2hex(random_bytes(16));
    $db = $GLOBALS['SITE_DB'];
    // The composite primary key arbitrates concurrent approvals. Never
    // update the credit or call any reward hooks, even on restoration.
    $db->query_insert('referral_decisions', $key + array(
        'a_scheme' => $p['p_scheme'], 'a_referrer' => $p['p_referrer'], 'a_admin' => get_member(), 'a_time' => time(),
        'a_before' => $review['prior'], 'a_after' => $review['target'], 'a_delta' => ($review['target'] === 'active') ? 1 : -1,
        'a_reason' => trim($reason), 'a_txn' => $p['p_txn'], 'a_evidence' => json_encode($review['evidence'], JSON_THROW_ON_ERROR),
        'a_token' => $owner,
    ), false, true);
    return $db->query_select_value_if_there('referral_decisions', 'a_token', $key) === $owner;
}
