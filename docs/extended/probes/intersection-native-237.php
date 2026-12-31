<?php
// Diagnostic only. Run from the guarded, closed #235 CLI fixture outside the web root.
if (PHP_SAPI !== 'cli' || !defined('PRIVATE_FIELD_MATCH_235') || PRIVATE_FIELD_MATCH_235 !== true
    || !is_file(__DIR__.'/intersection237.flag') || get_option('site_closed') !== '1'
    || get_file_base() !== __DIR__.'/core' || ini_get('sendmail_path') !== '/bin/false'
    || ($GLOBALS['NOTIFICATIONS_ON'] ?? true) !== false) {
    exit(2);
}
$check = static function ($ok, $label) {
    if (!$ok) {
        throw new RuntimeException($label);
    }
};
foreach (['permissions', 'cns_groups', 'cns_groups2', 'cns_groups_action2', 'cns_members'] as $code) {
    require_code($code);
}
require_lang('cns');
require_code('hooks/systems/cns_implicit_usergroups/usergroup_intersection', false, true);
$hook = new Hook_implicit_usergroups_usergroup_intersection();
$db = $GLOBALS['FORUM_DB'];
$check($db->get_table_prefix() === 'cms_' && $db->query_value_if_there('SELECT @@skip_networking') == 1, 'private database');
$check($db->query_select_value('f_groups', 'g_name', ['id'=>11]) === 'Field235', 'synthetic target');
$check($db->query_select_value('f_member_custom_fields', 'field_39', ['mf_member_id'=>6]) === 'Other', 'no Field Match');
$check($hook->get_bound_group_ids() === [11] && $hook->get_intersected_group_ids() === [5,7,8], 'stock Intersection');
$case = $argv[1];
$check(in_array($case, ['leave','approve','probation','expired','missing'], true), 'case');
$GLOBALS['MEMBER_CACHED'] = 7;
$check(has_zone_access(7, 'adminzone'), 'reviewer');
$db->query('CREATE TEMPORARY TABLE cms_f_group_members (gm_member_id INT, gm_group_id INT, gm_validated TINYINT, PRIMARY KEY (gm_member_id,gm_group_id))');
$db->query('CREATE TEMPORARY TABLE cms_f_group_join_log (member_id INT, usergroup_id INT, join_time BIGINT)');
foreach ([5,7,8] as $group) {
    $db->query_insert('f_group_members', ['gm_member_id'=>6, 'gm_group_id'=>$group, 'gm_validated'=>($group === 8 && $case === 'approve') ? 0 : 1]);
}
if ($case === 'probation' || $case === 'expired') {
    $db->query('CREATE TEMPORARY TABLE snapshot237 AS SELECT * FROM cms_f_members');
    $db->query('CREATE TEMPORARY TABLE cms_f_members AS SELECT * FROM snapshot237');
    $db->query('UPDATE cms_f_members SET m_on_probation_until='.strval(time() + ($case === 'expired' ? -3600 : 3600)).' WHERE id=6');
}
if ($case === 'missing') {
    // Stale conventional assignment to a deleted prerequisite.
    $db->query('CREATE TEMPORARY TABLE snapshot237 AS SELECT * FROM cms_f_groups WHERE id<>8');
    $db->query('CREATE TEMPORARY TABLE cms_f_groups AS SELECT * FROM snapshot237');
}
$observe = static function ($stage) use ($hook, $check) {
    $GLOBALS['MEMBER_CACHED'] = 7;
    $other = $hook->is_member_within(6, 11);
    $list = $hook->get_member_list(11);
    $check(count($list) === intval($hook->get_member_list_count(11)), 'list count');
    $check(isset($list[6]) === $other, 'list membership');
    $groups = cns_get_members_groups(6);
    $driver = in_array(11, $GLOBALS['FORUM_DRIVER']->get_members_groups(6, false), true);
    $privilege = has_privilege(6, 'fixture_field_match_235', '');
    $GLOBALS['MEMBER_CACHED'] = 6;
    $self = $hook->is_member_within(6, 11);
    $GLOBALS['MEMBER_CACHED'] = 7;
    $check(has_zone_access(7, 'adminzone'), 'admin retained');
    echo $stage.' '.json_encode([$other,$self,isset($groups[11]),$driver,$privilege,isset($groups[10])])."\n";
};
$observe($case);
if ($case === 'leave') {
    cns_member_leave_group(8, 6);
    $observe('after-leave');
} elseif ($case === 'approve') {
    cns_add_member_to_group(6, 8, 1);
    $observe('after-approval');
}
echo 'DONE '.$case."\n";
