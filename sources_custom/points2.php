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

if (!function_exists('system_gift_transfer')) {
    /**
     * Transfer gift-points into the specified member's account, courtesy of the system.
     *
     * @param  SHORT_TEXT $reason The reason for the transfer
     * @param  integer $amount The size of the transfer
     * @param  MEMBER $member_id The member the transfer is to
     * @param  boolean $include_in_log Whether to record the gifts in history
     */
    function system_gift_transfer($reason, $amount, $member_id, $include_in_log = true)
    {
        $now = time();
        non_overridden__system_gift_transfer($reason, $amount, $member_id, $include_in_log);
        if (($amount <= 0) || is_guest($member_id) || (get_forum_type() !== 'cns')) {
            return;
        }

        $mentor_id = mentorr_reward_recipient($member_id, $now);
        if ($mentor_id !== null) {
            // Use Core directly for both awards. Never mirror a match again.
            non_overridden__system_gift_transfer($reason, $amount, $mentor_id, $include_in_log);
        }
    }

    // Reject ambiguous assignments and cycles. Bound work on malformed or
    // unusually deep chains. Only the first mentor can receive the match.
    function mentorr_reward_recipient($member_id, $now)
    {
        $site = $GLOBALS['SITE_DB'];
        $forum = $GLOBALS['FORUM_DB'];
        $seen = array();
        $current = $member_id;
        $mentor_id = null;
        for ($depth = 0; $depth < 32; $depth++) {
            $seen[$current] = true;
            $rows = $site->query_select('members_mentors', array('mentor_id'), array('member_id' => $current), '', 2, null, true);
            if (!is_array($rows) || (count($rows) > 1)) {
                return null;
            }
            if (empty($rows)) {
                return $mentor_id;
            }
            $current = intval($rows[0]['mentor_id']);
            if (($current <= 0) || is_guest($current) || isset($seen[$current])) {
                return null;
            }
            if ($depth === 0) {
                $joined = $forum->query_select_value_if_there('f_members', 'm_join_time', array('id' => $member_id));
                if (($joined === null) || ($joined <= 0) || ($now < $joined) || ($now - $joined >= 168 * 3600)) {
                    return null;
                }
                $criteria = array('id' => $current, 'm_is_perm_banned' => 0, 'm_validated_email_confirm_code' => '');
                if (addon_installed('unvalidated')) {
                    $criteria['m_validated'] = 1;
                }
                if ($forum->query_select_value_if_there('f_members', 'id', $criteria) === null) {
                    return null;
                }
                $mentor_id = $current;
            }
        }
        return null;
    }
}
