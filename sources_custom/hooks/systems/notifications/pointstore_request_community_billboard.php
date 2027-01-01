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

/**
 * Hook class.
 */
class Hook_notification_pointstore_request_community_billboard extends Hook_notification__Staff
{
    // Notices contain unmoderated text. A staff subscription alone is insufficient.
    private function can_review($member_id)
    {
        require_code('permissions');
        return !is_guest($member_id) && has_actual_page_access($member_id, 'admin_community_billboard', 'adminzone');
    }

    public function member_could_potentially_enable($notification_code, $member_id, $category = null)
    {
        return $this->can_review($member_id) && parent::member_could_potentially_enable($notification_code, $member_id, $category);
    }

    public function member_has_enabled($notification_code, $member_id, $category = null)
    {
        return $this->can_review($member_id) && parent::member_has_enabled($notification_code, $member_id, $category);
    }

    public function list_members_who_have_enabled($notification_code, $category = null, $to_member_ids = null, $start = 0, $max = 300)
    {
        list($members, $more) = parent::list_members_who_have_enabled($notification_code, $category, $to_member_ids, $start, $max);
        foreach ($members as $member_id => $setting) {
            if (!$this->member_could_potentially_enable($notification_code, $member_id, $category)) {
                unset($members[$member_id]);
            }
        }

        // Preserve the parent's cursor even if this entire page was filtered out.
        return array($members, $more);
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
        $list['pointstore_request_community_billboard'] = array(do_lang('pointstore:POINTSTORE'), do_lang('community_billboard:NOTIFICATION_TYPE_pointstore_request_community_billboard'));
        return $list;
    }
}
