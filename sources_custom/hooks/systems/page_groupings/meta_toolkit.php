<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    meta_toolkit
 */

/**
 * Hook class.
 */
class Hook_page_groupings_meta_toolkit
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
        return array(
            array('tools', 'menu/_generic_admin/tool', array('sql_schema_generate', array(), get_page_zone('sql_schema_generate', false, 'adminzone', 'minimodules')), make_string_tempcode('Diagram model (synthetic InnoDB)')),
            array('tools', 'menu/_generic_admin/tool', array('sql_schema_generate_by_addon', array(), get_page_zone('sql_schema_generate_by_addon', false, 'adminzone', 'minimodules')), make_string_tempcode('Diagram model (synthetic InnoDB), by addon')),
            array('tools', 'menu/_generic_admin/tool', array('sql_show_tables_by_addon', array(), get_page_zone('sql_show_tables_by_addon', false, 'adminzone', 'minimodules')), make_string_tempcode('Show estimated table ownership by addon')),
            array('tools', 'menu/_generic_admin/tool', array('sql_dump', array(), get_page_zone('sql_dump', false, 'adminzone', 'minimodules')), make_string_tempcode('Preview a selected table for SQL export')),
            array('tools', 'menu/_generic_admin/tool', array('tar_dump', array(), get_page_zone('tar_dump', false, 'adminzone', 'minimodules')), make_string_tempcode('Preview an approved uploads folder for TAR export')),
        );
    }
}
