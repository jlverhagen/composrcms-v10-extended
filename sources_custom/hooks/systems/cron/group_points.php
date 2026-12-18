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
class Hook_cron_group_points
{
    /**
     * Run function for CRON hooks. Searches for tasks to perform.
     */
    public function run()
    {
        require_code('points');

        $time = time();
        $day = date('Ymd', $time);
        if (get_value('group_points_scan') === $day) {
            return;
        }
        $monthly = date('j', $time) === '1' && intval(get_value('last_group_points')) <= $time - 27 * 86400;
        require_code('points2');
        $groups = $GLOBALS['FORUM_DRIVER']->get_usergroup_list(false, true, true);
        unset($groups[db_get_first_id()]);
        $group_points = get_group_points($invalid);
        if (!empty($invalid)) {
            throw new RuntimeException('Check missing, invalid or duplicate Group Points configuration before awarding gifts.');
        }

        // A shared primary key elects one worker even when both read an old watermark.
        // Never replay a partial batch automatically. Gifts and profile writes can be
        // non-transactional, so an interrupted claim requires ledger reconciliation.
        $db = $GLOBALS['SITE_DB'];
        $key = array('the_name' => 'group_points_day_' . $day);
        if (!$this->claim($key, $time)) {
            return;
        }

        foreach ($groups as $group_id => $group_name) {
            $amount = $monthly ? ($group_points[$group_id]['p_points_per_month'] ?? 0) : 0;
            $once = $group_points[$group_id]['p_points_one_off'] ?? 0;
            if ($amount === 0 && $once === 0) {
                continue;
            }

            // A transfer may promote a member and reorder the driver's next page.
            $recipients = array();
            $start = 0;
            do {
                $members = $GLOBALS['FORUM_DRIVER']->member_group_query(array($group_id), 100, $start);
                foreach ($members as $member_row) {
                    $member_id = $GLOBALS['FORUM_DRIVER']->mrow_id($member_row);
                    $recipients[$member_id] = true;
                }
                $start += 100;
            } while (count($members) > 0);

            foreach ($recipients as $member_id => $unused) {
                if (is_guest($member_id)) {
                    continue;
                }
                if ($amount > 0) {
                    system_gift_transfer('Being in the ' . $group_name . ' usergroup', $amount, $member_id);
                }
                if ($once > 0 && has_privilege($member_id, 'use_points')) {
                    $gift = array('the_name' => 'groupgiftm' . strval($member_id) . 'g' . strval($group_id));
                    if ($this->claim($gift, $time)) {
                        system_gift_transfer('One-time usergroup bonus: ' . $group_name, $once, $member_id);
                        $db->query_update('values_elective', array('the_value' => strval($once)), $gift);
                    }
                }
            }
        }

        if ($monthly) {
            set_value('last_group_points', strval($time));
        }
        set_value('group_points_scan', $day);
        $db->query_update('values_elective', array('the_value' => 'complete'), $key);
    }

    // values_elective.the_name is a primary key. set_value would delete first.
    private function claim($key, $time)
    {
        $db = $GLOBALS['SITE_DB'];
        if ($db->query_select_value_if_there('values_elective', 'the_value', $key) !== null) {
            return false;
        }

        $token = 'pending-' . bin2hex(random_bytes(16));
        $db->query_insert('values_elective', $key + array('the_value' => $token, 'date_and_time' => $time), false, true);
        $owner = $db->query_select_value_if_there('values_elective', 'the_value', $key);
        if ($owner === null) {
            throw new RuntimeException('Could not confirm Group Points claim.');
        }
        return $owner === $token;
    }
}
