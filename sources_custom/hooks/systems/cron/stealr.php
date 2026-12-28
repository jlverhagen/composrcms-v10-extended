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
class Hook_cron_stealr
{
    const STATE_KEY = 'stealr_weekly_state';
    const WEEK = 604800;
    const GIVE = 'Random eligible member';
    const REMOVE = 'Remove from circulation';

    public function run()
    {
        if (!addon_installed('stealr') || !addon_installed('points') || get_forum_type() !== 'cns' || !isset($GLOBALS['FORUM_DB'], $GLOBALS['SITE_DB'])) {
            return;
        }

        $now = time();
        $db = $GLOBALS['SITE_DB'];
        // Read the authoritative rows, never the cached get_value() result.
        $key = array('the_name' => self::STATE_KEY);
        $state = $db->query_select_value_if_there('values', 'the_value', $key);
        if ($state !== null && (!preg_match('/^done:([0-9]{1,12})$/D', $state, $matches) || (int)$matches[1] > $now - self::WEEK)) {
            return; // Includes interrupted or unrecognised states. Never guess whether a debit succeeded.
        }
        $last = $db->query_select_value_if_there('values', 'the_value', array('the_name' => 'last_thieving_time'));
        if ($last !== null && (!preg_match('/^[0-9]{1,12}$/D', $last) || (int)$last > $now - self::WEEK)) {
            return;
        }

        $limit = $this->positive(get_option('stealr_number', true), 100);
        $amount = $this->positive(get_option('stealr_points', true), 2147483647);
        $destination = get_option('stealr_destination', true);
        if (!$limit || !$amount || !in_array($destination, array(self::GIVE, self::REMOVE), true)) {
            return;
        }

        require_code('points');
        require_code('points2');
        require_lang('stealr');
        $ids = $this->candidates(get_option('stealr_type', true), $limit);
        if (empty($ids)) {
            return;
        }

        // Unique primary key on first use, conditional update thereafter. A stale
        // reader cannot claim a new week using the preceding week's observation.
        $owner = bin2hex(random_bytes(12));
        $claim = 'run:' . $owner;
        if ($state === null) {
            $db->query_insert('values', $key + array('date_and_time' => $now, 'the_value' => $claim), false, true);
            if ($db->query_select_value_if_there('values', 'the_value', $key) !== $claim) {
                return;
            }
        } elseif (!$this->transition($state, $claim)) {
            return;
        }

        $completed = 0;
        foreach ($ids as $id) {
            $to = ($destination === self::GIVE) ? $this->recipient($id) : null;
            if ($destination === self::GIVE && ($to === null || $to === $id || !$this->eligible($to))) {
                continue;
            }
            if (!$this->eligible($id)) {
                continue;
            }
            $this->refresh($id);
            $balance = available_points($id);
            if (!is_int($balance) || $balance <= 0) {
                continue;
            }
            $take = min($amount, $balance);
            $used = points_used($id);
            if ($used > 2147483647 - $take) {
                continue;
            }
            if ($to !== null) {
                $this->refresh($to);
                $given = point_info($to)['points_gained_given'] ?? 0;
                if ($given > 2147483647 - $take) {
                    continue;
                }
            }

            $detail = $owner . ':' . $completed . ':' . $id . ':' . ($to ?? 0) . ':' . $take;
            $pending = 'debit:' . $detail;
            if (!$this->transition($claim, $pending)) {
                return;
            }
            charge_member($id, $take, do_lang(($to === null) ? 'STEALR_REMOVED' : 'STEALR_GET', integer_format($take)));
            if ($to !== null) {
                if (!$this->transition($pending, 'credit:' . $detail)) {
                    return;
                }
                $pending = 'credit:' . $detail;
                system_gift_transfer(do_lang('STEALR_GAVE_YOU', integer_format($take)), $take, $to);
            }
            $completed++;
            $claim = 'run:' . $owner . ':' . $completed;
            if (!$this->transition($pending, $claim)) {
                return;
            }
        }
        // Keep the legacy timestamp for older readers. The independent state
        // remains authoritative even if the legacy configuration cache is stale.
        if ($completed > 0) {
            $now = time();
            set_value('last_thieving_time', strval($now));
            $this->transition($claim, 'done:' . $now);
        } else {
            $this->transition($claim, 'done:0');
        }
    }

    private function transition($from, $to)
    {
        return $GLOBALS['SITE_DB']->query_update('values', array('the_value' => $to, 'date_and_time' => time()),
            array('the_name' => self::STATE_KEY, 'the_value' => $from), '', 1, null, true) === 1;
    }

    private function positive($value, $max)
    {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/^[1-9][0-9]{0,9}$/D', strval($value)) || (int)$value > $max) {
            return 0;
        }
        return (int)$value;
    }

    private function refresh($id)
    {
        unset($GLOBALS['POINT_INFO_CACHE'][$id], $GLOBALS['POINTS_USED_CACHE'][$id], $GLOBALS['TOTAL_POINTS_CACHE'][$id]);
    }

    private function eligible($id)
    {
        if (!is_int($id) || $id <= 0 || $id === $GLOBALS['FORUM_DRIVER']->get_guest_id()) {
            return false;
        }
        $where = array('id' => $id, 'm_is_perm_banned' => 0, 'm_validated_email_confirm_code' => '', 'm_validated' => 1);
        return $GLOBALS['FORUM_DB']->query_select_value_if_there('f_members', 'id', $where) === $id
            && !$GLOBALS['FORUM_DRIVER']->is_super_admin($id) && has_privilege($id, 'use_points');
    }

    private function random_ids($exclude, $limit)
    {
        $db = $GLOBALS['FORUM_DB'];
        $sql = 'SELECT id FROM ' . $db->get_table_prefix() . 'f_members WHERE id<>' . strval($GLOBALS['FORUM_DRIVER']->get_guest_id())
            . ' AND id<>' . strval($exclude) . ' AND m_is_perm_banned=0 AND m_validated=1 AND ' . db_string_equal_to('m_validated_email_confirm_code', '')
            . ' ORDER BY ' . db_function('RAND');
        $rows = $db->query($sql, $limit);
        return array_column($rows, 'id');
    }

    private function recipient($id)
    {
        foreach ($this->random_ids($id, 32) as $candidate) {
            if ($candidate !== $id && $this->eligible($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    private function candidates($type, $limit)
    {
        $driver = $GLOBALS['FORUM_DRIVER'];
        switch ($type) {
            case 'Members that are inactive, but has lots points':
            case 'Members that are rich':
                $inactive = ($type === 'Members that are inactive, but has lots points');
                $ranked = array();
                foreach ($driver->get_top_posters($inactive ? 1000 : 100) as $row) {
                    $id = $driver->mrow_id($row);
                    if ($this->eligible($id)) {
                        $points = available_points($id);
                        if ($points > 0) {
                            $ranked[$id] = array($inactive ? $row['m_last_visit_time'] : 0, -$points, $id);
                        }
                    }
                }
                asort($ranked);
                return array_slice(array_keys($ranked), 0, $limit);

            case 'Members that are random':
                $ids = $this->random_ids(0, $limit + 32);
                break;

            case 'Members that are in a certain usergroup':
                $group = get_option('stealr_group', true);
                $groups = $driver->get_usergroup_list();
                $group_id = $this->positive($group, 2147483647);
                if (!$group_id || !isset($groups[$group_id])) {
                    $matches = array_keys($groups, $group, true);
                    if (count($matches) !== 1) {
                        return array();
                    }
                    $group_id = $matches[0];
                }
                require_code('cns_groups2');
                $ids = array_values(cns_get_group_members_raw($group_id));
                shuffle($ids);
                break;

            default:
                return array();
        }
        $selected = array();
        foreach ($ids as $id) {
            if ($this->eligible($id) && available_points($id) > 0) {
                $selected[$id] = $id;
                if (count($selected) >= $limit) {
                    break;
                }
            }
        }
        return array_values($selected);
    }
}
