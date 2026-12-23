<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    mentorr
 */

/**
 * Hook class.
 */
class Hook_upon_query_add_mentor
{
    public function run_post($ob, $query, $max, $start, $fail_ok, $get_insert_id, $ret)
    {
        if (!$get_insert_id || !is_numeric($ret) || (intval($ret) <= 0) || !isset($GLOBALS['FORUM_DB'], $GLOBALS['SITE_DB']) || ($ob !== $GLOBALS['FORUM_DB']) || $GLOBALS['IN_MINIKERNEL_VERSION']) {
            return;
        }
        $insert = 'INSERT INTO ' . $ob->get_table_prefix() . 'f_members ';
        if ((strpos($query, $insert) !== 0) || get_mass_import_mode() || (get_forum_type() !== 'cns')) {
            return;
        }
        $member_id = intval($ret);
        $site = $GLOBALS['SITE_DB'];
        if (!$site->table_exists('members_mentors') || is_guest($member_id)) {
            return;
        }

        static $busy = false;
        if ($busy) {
            return;
        }
        $busy = true;
        $lock = null;
        try {
            if (substr(get_db_type(), 0, 5) === 'mysql') {
                $key = "SHA2(CONCAT(DATABASE(), ':', '" . db_escape_string($site->get_table_prefix() . 'mentorr_' . strval($member_id)) . "'), 256)";
                $rows = $site->_query('SELECT GET_LOCK(' . $key . ', 5) AS acquired', null, null, false, false, array(), '', false, true);
                if ((int)($rows[0]['acquired'] ?? 0) !== 1) {
                    return;
                }
                $lock = $key;
            }
            if ($site->query_select_value_if_there('members_mentors', 'mentor_id', array('member_id' => $member_id)) !== null) {
                return;
            }
            load_user_stuff();
            if (method_exists($GLOBALS['FORUM_DRIVER'], 'forum_layer_initialise')) {
                $GLOBALS['FORUM_DRIVER']->forum_layer_initialise();
            }

            $mentor_usergroup = get_option('mentor_usergroup');

            require_code('cns_topics');
            require_code('cns_forums');
            require_code('cns_topics_action');
            require_code('cns_posts_action');
            require_code('cns_topics_action2');
            require_code('cns_posts_action2');
            require_code('cns_members');
            require_code('cns_members2');

            require_lang('mentorr');

            $groups = $GLOBALS['FORUM_DRIVER']->get_usergroup_list();
            $mentor_usergroup_id = isset($groups[$mentor_usergroup]) ? intval($mentor_usergroup) : null;
            if ($mentor_usergroup_id === null) {
                foreach ($groups as $group_id => $group) {
                    if ($group == $mentor_usergroup) {
                        $mentor_usergroup_id = $group_id;
                    }
                }
            }
            if ($mentor_usergroup_id === null) {
                return;
            }

            // EXISTS gives each eligible member one chance regardless of
            // other memberships. Apply account checks to both group paths.
            $prefix = $ob->get_table_prefix();
            $sql = 'SELECT m.id FROM ' . $prefix . 'f_members m WHERE (m.m_primary_group=' . strval($mentor_usergroup_id)
                . ' OR EXISTS (SELECT 1 FROM ' . $prefix . 'f_group_members g WHERE g.gm_member_id=m.id AND g.gm_validated=1 AND g.gm_group_id=' . strval($mentor_usergroup_id) . '))'
                . ' AND m.id<>' . strval($member_id) . ' AND m.id<>' . strval($GLOBALS['FORUM_DRIVER']->get_guest_id())
                . ' AND m.m_is_perm_banned=0 AND ' . db_string_equal_to('m_validated_email_confirm_code', '');
            if (addon_installed('unvalidated')) {
                $sql .= ' AND m_validated=1';
            }
            $sql .= ' ORDER BY ' . db_function('RAND');
            $mentor_id = $GLOBALS['FORUM_DB']->query_value_if_there($sql, true);
            if (($mentor_id === null) || ($mentor_id == $member_id) || is_guest($mentor_id)) {
                return;
            }
            $mentor_username = $GLOBALS['FORUM_DRIVER']->get_username($mentor_id);
            $member_username = $GLOBALS['FORUM_DRIVER']->get_username($member_id);
            if (($mentor_username === null) || ($mentor_username === '') || ($member_username === null) || ($member_username === '')) {
                return;
            }
            $mentor_displayname = $GLOBALS['FORUM_DRIVER']->get_username($mentor_id, true);
            if (($mentor_displayname === null) || ($mentor_displayname === '')) {
                $mentor_displayname = $mentor_username;
            }
            $time = time();

            // Claim the assignment before creating any welcome effects.
            $site->query_insert('members_mentors', array('member_id' => $member_id, 'mentor_id' => $mentor_id));
            $friend = array('member_likes' => $mentor_id, 'member_liked' => $member_id);
            if ($site->query_select_value_if_there('chat_friends', 'date_and_time', $friend) === null) {
                $site->query_insert('chat_friends', $friend + array('date_and_time' => $time));
                log_it('MAKE_FRIEND', strval($mentor_id), strval($member_id));
            }

            $subject = do_lang('MENTOR_PT_TOPIC', $mentor_displayname, $member_username);
            $topic_id = cns_make_topic(null, '', '', 1, 1, 0, 0, 0, $mentor_id, $member_id, false, 0, null, '');
            $body = do_lang('MENTOR_PT_TOPIC_POST', comcode_escape($mentor_username), comcode_escape($member_username), array(comcode_escape(get_site_name()), comcode_escape($mentor_displayname), comcode_escape($member_username)));
            $post_id = cns_make_post($topic_id, $subject, $body, 0, true, 1, 0, do_lang('SYSTEM'), null, null, $mentor_id, null, null, null, false, true, null, true, $subject, 0, null, true, true, true);
            require_code('notifications');
            foreach (array($member_id => $mentor_id, $mentor_id => $member_id) as $to => $from) {
                if (notifications_enabled('cns_new_pt', null, $to)) {
                    send_pt_notification($post_id, $subject, $topic_id, $to, $from);
                }
            }
        } finally {
            $busy = false;
            if ($lock !== null) {
                $site->_query('SELECT RELEASE_LOCK(' . $lock . ')', null, null, false, false, array(), '', false, true);
            }
        }
    }
}
