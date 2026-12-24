<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    newsletter_no_members
 */

/**
 * Hook class.
 */
class Hook_page_groupings_newsletter_no_members
{
    /**
     * Run function for do_next_menu hooks. They find links to put on standard navigation menus of the system.
     *
     * @param  ?MEMBER $member_id Member ID to run as (null: current member)
     * @param  boolean $extensive_docs Whether to use extensive documentation tooltips, rather than short summaries
     * @return array List of tuple of links (page grouping, icon, do-next-style linking data), label, help (optional) and/or nulls
     */
    public function run($member_id = null, $extensive_docs = false)
    {
        if ($member_id === null) {
            $member_id = get_member();
        }
        if ((get_forum_type() != 'cns') || (!addon_installed('newsletter')) || (!$GLOBALS['FORUM_DRIVER']->is_super_admin($member_id))) {
            return array();
        }
        return array(
            array('tools', 'menu/_generic_admin/tool', array('admin_newsletter_members', array(), 'adminzone'), make_string_tempcode('Newsletter membership report')),
        );
    }
}
