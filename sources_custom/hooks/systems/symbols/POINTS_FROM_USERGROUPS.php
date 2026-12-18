<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    group_points
 */

/**
 * Hook class.
 */
class Hook_symbol_POINTS_FROM_USERGROUPS
{
    /**
     * Run function for symbol hooks. Searches for tasks to perform.
     *
     * @param  array $param Symbol parameters
     * @return string Result
     */
    public function run($param)
    {
        require_code('points');
        $member = isset($param[0]) ? intval($param[0]) : get_member();
        // Lifetime one-time awards. Monthly gifts and purchased credits are separate.
        $rows = $GLOBALS['SITE_DB']->query_select('values_elective', array('the_value'), null, "WHERE the_name LIKE 'groupgiftm" . strval(intval($member)) . "g%'");
        $amount = 0;
        foreach ($rows as $row) {
            if (preg_match('/^[0-9]+$/D', $row['the_value'])) {
                $amount += intval($row['the_value']);
            }
        }
        return strval($amount);
    }
}
