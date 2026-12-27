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

/**
 * Hook class.
 */
class Hook_notification_referral_staff extends Hook_notification__Staff
{
    // Preserve subscriptions and pagination, but recheck current authority
    // when a queued notice is actually dispatched.
    public function list_members_who_have_enabled($notification_code, $category = null, $to_member_ids = null, $start = 0, $max = 300)
    {
        list($members, $more) = parent::list_members_who_have_enabled($notification_code, $category, $to_member_ids, $start, $max);
        foreach (array_keys($members) as $member) {
            if (!$GLOBALS['FORUM_DRIVER']->is_super_admin($member)) {
                unset($members[$member]);
            }
        }
        return array($members, $more);
    }

    public function member_could_potentially_enable($notification_code, $member_id, $category = null)
    {
        return $GLOBALS['FORUM_DRIVER']->is_super_admin($member_id) && parent::member_could_potentially_enable($notification_code, $member_id, $category);
    }

    public function member_has_enabled($notification_code, $member_id, $category = null)
    {
        return $GLOBALS['FORUM_DRIVER']->is_super_admin($member_id) && parent::member_has_enabled($notification_code, $member_id, $category);
    }

    /**
     * Find the initial setting that members have for a notification code (only applies to the member_could_potentially_enable members).
     *
     * @param  ID_TEXT $notification_code Notification code
     * @param  ?SHORT_TEXT $category The category within the notification code (null: none)
     * @return integer Initial setting
     */
    public function get_initial_setting($notification_code, $category = null)
    {
        return A_NA;
    }

    /**
     * Get a list of all the notification codes this hook can handle.
     * (Addons can define hooks that handle whole sets of codes, so hooks are written so they can take wide authority)
     *
     * @return array List of codes (mapping between code names, and a pair: section and labelling for those codes)
     */
    public function list_handled_codes()
    {
        $list = array();
        $list['referral_staff'] = array(do_lang('MEMBERS'), do_lang('referrals:NOTIFICATION_TYPE_referral_staff'));
        return $list;
    }
}
