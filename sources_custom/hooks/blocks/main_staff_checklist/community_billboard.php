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
class Hook_checklist_community_billboard
{
    /**
     * Find items to include on the staff checklist.
     *
     * @return array An array of tuples: The task row to show, the number of seconds until it is due (or null if not on a timer), the number of things to sort out (or null if not on a queue), The name of the config option that controls the schedule (or null if no option).
     */
    public function run()
    {
        if (!addon_installed('community_billboard')) {
            return array();
        }

        if (!$GLOBALS['SITE_DB']->table_exists('community_billboard')) {
            return array();
        }

        require_lang('community_billboard');

        $num_queue = $this->get_num_community_billboard_queue();

        require_code('community_billboard');
        $rows = billboard_active_rows();
        if ($rows === null) {
            return [];
        }
        $now = time();
        $current = billboard_current($rows, $now);
        $status = ($current !== null || (!$rows && !$num_queue)) ? 1 : 0;
        $seconds_due_in = $current ? billboard_end($current) - $now : ($status ? null : 0);

        $_status = ($status == 0) ? do_template('BLOCK_MAIN_STAFF_CHECKLIST_ITEM_STATUS_0') : do_template('BLOCK_MAIN_STAFF_CHECKLIST_ITEM_STATUS_1');

        $url = build_url(array('page' => 'admin_community_billboard', 'type' => 'browse'), 'adminzone');
        list($info, $seconds_due_in) = staff_checklist_time_ago_and_due($seconds_due_in);
        $info->attach(do_lang_tempcode('NUM_QUEUE', escape_html(integer_format($num_queue))));
        $tpl = do_template('BLOCK_MAIN_STAFF_CHECKLIST_ITEM', array('_GUID' => '820e0e3cd80754dc7dfd9a0d05a43ec0', 'URL' => $url, 'STATUS' => $_status, 'TASK' => do_lang_tempcode('CHOOSE_COMMUNITY_BILLBOARD'), 'INFO' => $info));
        return array(array($tpl, $seconds_due_in, null, null));
    }

    /**
     * Get the number of community_billboard community billboard messages in the queue.
     *
     * @return integer Number in queue
     */
    public function get_num_community_billboard_queue()
    {
        $c = $GLOBALS['SITE_DB']->query_select_value_if_there('community_billboard', 'COUNT(*)', array('activation_time' => null));
        if (is_null($c)) {
            return 0;
        }
        return $c;
    }
}
