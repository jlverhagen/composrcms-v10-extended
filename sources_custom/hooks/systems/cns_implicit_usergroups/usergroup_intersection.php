<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2020

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    usergroup_intersection
 */

/**
 * Hook class.
 */
class Hook_implicit_usergroups_usergroup_intersection
{
    // Customize these two methods for this site. Only conventional membership counts.
    protected function get_target_group_ids()
    {
        return array(11);
    }

    public function get_intersected_group_ids()
    {
        return array(5, 7, 8);
    }

    private function group_id($id)
    {
        if (is_string($id) && strval(intval($id)) === $id) {
            $id = intval($id);
        }
        return (is_int($id) && $id > 0 && $id !== db_get_first_id()) ? $id : null;
    }

    // Do not expose invalid bindings to Core, including the optional sync task.
    private function rule($targets)
    {
        $inputs = $this->get_intersected_group_ids();
        if (!is_array($targets) || count($targets) !== 1 || !is_array($inputs) || empty($inputs)) {
            return null;
        }
        $target = $this->group_id(reset($targets));
        if ($target === null) {
            return null;
        }
        $ids = array();
        foreach ($inputs as $input) {
            $id = $this->group_id($input);
            if ($id === null || $id === $target) {
                return null;
            }
            $ids[$id] = $id;
        }

        $db = $GLOBALS['FORUM_DB'];
        $all = array_merge(array($target), array_values($ids));
        $count = $db->query_value_if_there('SELECT COUNT(*) FROM ' . $db->get_table_prefix() . 'f_groups WHERE id IN (' . implode(',', $all) . ')');
        if (intval($count) !== count($all)) {
            return null;
        }
        return array($target, $ids);
    }

    public function get_bound_group_ids()
    {
        $rule = $this->rule($this->get_target_group_ids());
        return ($rule === null) ? array() : array($rule[0]);
    }

    private function membership_condition($group_id)
    {
        // Also validate sites overriding the original public binding method.
        $rule = $this->rule($this->get_bound_group_ids());
        if ($rule === null || $this->group_id($group_id) !== $rule[0]) {
            return '1=0';
        }

        $prefix = $GLOBALS['FORUM_DB']->get_table_prefix();
        $conditions = array(
            'm.id<>' . strval(db_get_first_id()),
            '(m.m_on_probation_until IS NULL OR m.m_on_probation_until<=' . strval(time()) . ')',
        );
        foreach ($rule[1] as $id) {
            $conditions[] = '(m.m_primary_group=' . strval($id) . ' OR EXISTS(SELECT 1 FROM ' . $prefix . 'f_group_members WHERE gm_member_id=m.id AND gm_group_id=' . strval($id) . ' AND gm_validated=1))';
        }
        return implode(' AND ', $conditions);
    }

    /**
     * Run function for implicit usergroup hooks. Finds all members in the group.
     *
     * @param  GROUP $group_id The group ID to check.
     * @param  ?integer $max Return up to this many entries for members (null: no limit)
     * @param  integer $start Return members after this offset
     * @return ?array The list of members as a map between member ID and member row (null: unsupported by hook).
     */
    public function get_member_list($group_id, $max = null, $start = 0)
    {
        return list_to_map('id', $GLOBALS['FORUM_DB']->query('SELECT * FROM ' . $GLOBALS['FORUM_DB']->get_table_prefix() . 'f_members m WHERE ' . $this->membership_condition($group_id) . ' ORDER BY m.id', $max, $start));
    }

    /**
     * Run function for implicit usergroup hooks. Finds how many members in the group.
     *
     * @param  GROUP $group_id The group ID to check.
     * @return ?integer The number of members (null: unsupported by hook).
     */
    public function get_member_list_count($group_id)
    {
        return $GLOBALS['FORUM_DB']->query_value_if_there('SELECT COUNT(*) FROM ' . $GLOBALS['FORUM_DB']->get_table_prefix() . 'f_members m WHERE ' . $this->membership_condition($group_id));
    }

    /**
     * Run function for implicit usergroup hooks. Finds whether the member is within the implicit usergroup.
     *
     * @param  MEMBER $member_id The member ID.
     * @param  GROUP $group_id The group ID to check.
     * @param  ?boolean $is_exclusive Return-by-reference if the member should *only* be in this usergroup (null: initially unset).
     * @return boolean Whether they are.
     */
    public function is_member_within($member_id, $group_id, &$is_exclusive = null)
    {
        $sql = 'SELECT m.id FROM ' . $GLOBALS['FORUM_DB']->get_table_prefix() . 'f_members m WHERE ' . $this->membership_condition($group_id) . ' AND m.id=' . strval(intval($member_id));
        return ($GLOBALS['FORUM_DB']->query_value_if_there($sql) !== null);
    }
}
