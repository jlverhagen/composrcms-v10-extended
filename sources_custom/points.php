<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    group_points
 * @package    composr_homesite_support_credits
 */

/**
 * Get the total points in the specified member's account; some of these will probably have been spent already
 *
 * @param  MEMBER $member The member
 * @param  TIME $timestamp Time to get for (null: now)
 * @return integer The number of points the member has
 */
function total_points($member, $timestamp = null)
{
    // Stock caches gross earnings including system gifts. Keep the credit
    // adjustment outside that cache even when the stock function runs first.
    $points = non_overridden__total_points($member, $timestamp);

    if ($GLOBALS['SITE_DB']->table_exists('credit_purchases')) {
        $credits = intval($GLOBALS['SITE_DB']->query_select_value('credit_purchases', 'SUM(num_credits)', array('member_id' => $member, 'purchase_validated' => 1)));

        if (!is_null($timestamp)) {
            $credits -= intval($GLOBALS['SITE_DB']->query_value_if_there('SELECT SUM(num_credits) FROM ' . get_table_prefix() . 'credit_purchases WHERE date_and_time>' . strval($timestamp) . ' AND member_id=' . strval($member)));
        }

        $points += $credits * 50;
    }

    return $points;
}

// Do not silently choose one of two conflicting rows on a damaged installation.
function get_group_points(&$invalid = null)
{
    $invalid = array();
    $rows = $GLOBALS['SITE_DB']->query_select('group_points', array('*'), null, '', null, null, true);
    if ($rows === null) {
        $invalid[] = 'table';
        return array();
    }

    $result = array();
    $seen = array();
    foreach ($rows as $row) {
        $id = $row['p_group_id'] ?? null;
        if (!is_int($id) || $id < 0) {
            $invalid[] = 'id';
            continue;
        }
        if (isset($seen[$id]) || !group_points_valid_amount($row['p_points_one_off'] ?? null) || !group_points_valid_amount($row['p_points_per_month'] ?? null)) {
            unset($result[$id]);
            $invalid[] = $id;
        } else {
            $result[$id] = $row;
        }
        $seen[$id] = true;
    }
    return $result;
}

function group_points_valid_amount($value)
{
    return is_int($value) && $value >= 0 && $value <= 2147483647;
}
