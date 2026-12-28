<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    stealr
 */

/**
 * Hook class.
 */
class Hook_page_groupings_stealr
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
        if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(is_null($member_id) ? get_member() : $member_id)) {
            return array();
        }

        return array(
            array('tools', 'menu/_generic_admin/tool', array('stealr_history', array(), get_page_zone('stealr_history', false, 'adminzone', 'minimodules')), make_string_tempcode('Stealr history and recovery')),
        );
    }
}
