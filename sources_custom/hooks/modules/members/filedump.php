<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    member_filedumps
 */

/**
 * Hook class.
 */
class Hook_members_filedump
{
    /**
     * Find member-related links to inject to details section of the about tab of the member profile.
     *
     * @param  MEMBER $member_id The ID of the member we are getting links for
     * @return array List of pairs: title to value.
     */
    public function run($member_id)
    {
        require_code('hooks/systems/profiles_tabs/filedump');
        $path = Hook_profiles_tabs_filedump::folder_for($member_id, get_member());
        if ($path === null) {
            return array();
        }

        $zone = get_page_zone('filedump', false);
        if (is_null($zone)) {
            return array();
        }
        if (!has_zone_access(get_member(), $zone) || !has_actual_page_access(get_member(), 'filedump', $zone)) {
            return array();
        }

        require_lang('filedump');

        return array(array('content', do_lang_tempcode('FILEDUMP'), build_url(array('page' => 'filedump', 'type' => 'browse', 'place' => '/' . $path . '/'), $zone), 'menu/cms/filedump'));
    }
}
