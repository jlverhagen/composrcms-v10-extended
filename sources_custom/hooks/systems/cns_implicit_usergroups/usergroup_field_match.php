<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    usergroup_field_match
 */

/**
 * Hook class.
 */
class Hook_implicit_usergroups_usergroup_field_match
{
    // The absence of this key is the only way to select historical name matching.
    private function explicit_mode()
    {
        return array_key_exists('usergroup_field_match', $GLOBALS['SITE_INFO'] ?? array());
    }

    private function explicit_structure($rules)
    {
        if (!is_array($rules) || !array_is_list($rules) || empty($rules)) {
            return array();
        }

        // Do not use the legacy name caches for eligibility or option validation.
        $db = $GLOBALS['FORUM_DB'];
        $open = array();
        foreach ($db->query_select('f_groups', array('id'), array(
            'g_open_membership' => 1, 'g_is_super_admin' => 0, 'g_is_super_moderator' => 0,
        )) as $group) {
            if ($group['id'] != db_get_first_id()) {
                $open[$group['id']] = true;
            }
        }
        $options = array();
        foreach ($db->query_select('f_custom_fields', array('id', 'cf_default'), array('cf_type' => 'list', 'cf_encrypted' => 0)) as $field) {
            $options[$field['id']] = explode('|', $field['cf_default'] ?? '');
        }

        $out = array();
        foreach ($rules as $rule) {
            if (!is_array($rule) || !array_is_list($rule) || count($rule) !== 3) {
                continue;
            }
            list($field, $value, $group) = $rule;
            if (!is_int($field) || $field <= 0 || !is_int($group) || $group <= 0 || !is_string($value) || $value === ''
                || !isset($open[$group], $options[$field]) || !in_array($value, $options[$field], true)) {
                continue;
            }
            $out[$group][$field . ':' . $value] = array($field, $value);
        }
        return $out;
    }

    protected function _get_structure()
    {
        if (!function_exists('get_translated_text')) {
            return array();
        }

        $out = &$GLOBALS['CNS_FIELD_MATCH_STRUCTURE'];
        if ($out !== null) {
            return $out;
        }

        if ($this->explicit_mode()) {
            $out = $this->explicit_structure($GLOBALS['SITE_INFO']['usergroup_field_match']);
            return $out;
        }

        $out = array();
        $_groups = persistent_cache_get('OPEN_GROUPS');
        if ($_groups === null) {
            $_groups = $GLOBALS['FORUM_DB']->query_select('f_groups', array('id', 'g_name'), array('g_open_membership' => 1));
            persistent_cache_set('OPEN_GROUPS', $_groups);
        }
        $groups = array();
        foreach ($_groups as $g) {
            $groups[get_translated_text($g['g_name'], $GLOBALS['FORUM_DB'])] = $g['id'];
        }

        $list_cpfs = persistent_cache_get('LIST_CPFS');
        if ($list_cpfs === null) {
            $list_cpfs = $GLOBALS['FORUM_DB']->query_select('f_custom_fields', array('id', 'cf_default'), array('cf_type' => 'list'));
            persistent_cache_set('LIST_CPFS', $list_cpfs);
        }
        foreach ($list_cpfs as $c) {
            $values = explode('|', $c['cf_default'] ?? '');
            foreach ($values as $v) {
                if (($v != '') && (isset($groups[$v]))) {
                    if (!isset($out[$groups[$v]])) {
                        $out[$groups[$v]] = array();
                    }
                    $out[$groups[$v]][] = array($c['id'], $v);    // group id => [ {CPF id, CPF value / group name} ]
                }
            }
        }

        return $out;
    }

    /**
     * Run function for implicit usergroup hooks. Finds the group IDs it is bound to.
     *
     * @return array A list of usergroup IDs.
     */
    public function get_bound_group_ids()
    {
        return array_keys($this->_get_structure());
    }

    private function member_tables()
    {
        return 'f_member_custom_fields f JOIN ' . $GLOBALS['FORUM_DB']->get_table_prefix() . 'f_members m ON m.id=f.mf_member_id';
    }

    // Apply the offset and limit once, after removing missing members and overlapping matches.
    private function matching_members($group_id, $count, $max = null, $start = 0)
    {
        $structure = $this->_get_structure();
        $conditions = array();
        foreach ($structure[$group_id] ?? array() as $pair) {
            $column = 'f.field_' . strval(intval($pair[0]));
            if (!$this->explicit_mode()) {
                $conditions[] = db_string_equal_to($column, $pair[1]);
            } elseif (strpos(get_db_type(), 'mysql') !== false) {
                // The column and connection can use different encodings. Compare exact bytes
                // after converting both to the same character set, including trailing spaces.
                $literal = "'" . db_escape_string($pair[1]) . "'";
                $conditions[] = 'CAST(CONVERT(' . $column . ' USING utf8mb4) AS BINARY)='
                    . 'CAST(CONVERT(' . $literal . ' USING utf8mb4) AS BINARY)';
            } else {
                $conditions[] = db_string_equal_to('HEX(' . $column . ')', strtoupper(bin2hex($pair[1])));
            }
        }
        if (empty($conditions) || ($max === 0)) {
            return $count ? 0 : array();
        }
        $where = 'WHERE (' . implode(' OR ', array_unique($conditions)) . ')';
        if ($this->explicit_mode()) {
            $where .= ' AND f.mf_member_id<>' . strval(db_get_first_id());
        }
        $db = $GLOBALS['FORUM_DB'];
        if ($count) {
            return intval($db->query_select_value($this->member_tables(), 'COUNT(DISTINCT f.mf_member_id)', array(), $where));
        }
        return $db->query_select($this->member_tables(), array('DISTINCT f.mf_member_id'), array(),
            $where . ' ORDER BY f.mf_member_id', $max, $start);
    }

    public function get_member_list($group_id, $max = null, $start = 0)
    {
        $out = array();
        foreach ($this->matching_members($group_id, false, $max, $start) as $m) {
            $member_id = $m['mf_member_id'];
            $member_row = $GLOBALS['FORUM_DRIVER']->get_member_row($member_id);
            if (is_array($member_row) && isset($member_row['id'])) {
                $out[$member_id] = $member_row;
            }
        }
        return $out;
    }

    public function get_member_list_count($group_id)
    {
        return $this->matching_members($group_id, true);
    }

    /**
     * Run function for implicit usergroup hooks. Finds whether the member is within the implicit usergroup.
     *
     * @param  MEMBER $member_id The member ID.
     * @param  GROUP $group_id The group ID to check (if only one group supported by the hook, can be ignored).
     * @return boolean Whether they are.
     */
    public function is_member_within($member_id, $group_id)
    {
        $explicit = $this->explicit_mode();
        if ($explicit && ($member_id == db_get_first_id())) {
            return false;
        }
        $cache = &$GLOBALS['CNS_FIELD_MATCH_VALUES'];

        $structure = $this->_get_structure();
        $for_group = $structure[$group_id] ?? array();

        foreach ($for_group as $pairs) {
            $cpf_key = 'field_' . strval($pairs[0]);

            if (isset($cache[$member_id][$cpf_key])) {
                $cpf_value_actual = $cache[$member_id][$cpf_key];
            } else {
                $cpf_value_actual = $GLOBALS['FORUM_DB']->query_select_value_if_there($this->member_tables(), 'f.' . $cpf_key, array('mf_member_id' => $member_id));
                $cache[$member_id][$cpf_key] = $cpf_value_actual;
            }

            if ($explicit ? ($cpf_value_actual === $pairs[1]) : ($cpf_value_actual == $pairs[1])) {
                return true;
            }
        }

        return false;
    }
}
