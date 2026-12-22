<?php
/** Admin Zone entry for the read-only Git snapshot viewer. */
class Hook_page_groupings_extended_git_viewer
{
    public function run($member_id = null, $extensive_docs = false)
    {
        if ($member_id === null) {
            $member_id = get_member();
        }
        if (!$GLOBALS['FORUM_DRIVER']->is_super_admin($member_id)) {
            return array();
        }
        return array(
            array(
                'tools',
                'menu/_generic_admin/component',
                array('admin_extended_git_viewer', array(), 'adminzone'),
                make_string_tempcode('Extended Git viewer')
            )
        );
    }
}
