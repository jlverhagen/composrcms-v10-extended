<?php
// Run in the closed package fixture after setup, before revocation or deletion.
if (PHP_SAPI !== 'cli' || !defined('PRIVATE_FIELD_MATCH_235') || PRIVATE_FIELD_MATCH_235 !== true
    || !is_file(__DIR__.'/package-fixture.flag') || get_option('site_closed') !== '1'
    || get_file_base() !== __DIR__.'/core' || ini_get('sendmail_path') !== '/bin/false') {
    exit(2);
}
foreach (['cns_groups','cns_groups2','permissions','cns_members','cns_members_action','cns_members_action2'] as $code) {
    require_code($code);
}
$db = $GLOBALS['FORUM_DB'];
$check = static function ($ok, $label) {
    if (!$ok) {
        throw new RuntimeException($label);
    }
};
$check(json_decode(file_get_contents(__DIR__.'/field235.json'),true) === [11,39], 'fixture IDs');
$check($db->query_select_value('f_groups','g_name',['id'=>11]) === 'Field235', 'target');
$check($db->query_select_value('f_custom_fields','cf_name',['id'=>39]) === 'Choice235', 'choice');
$check($db->query_select_value('f_member_custom_fields','field_39',['mf_member_id'=>5]) === 'Field235', 'initial choice');
$check(($GLOBALS['SITE_INFO']['usergroup_field_match'] ?? null) === (str_starts_with($argv[1],'legacy') ? null : [[39,'Field235',11]]), 'mode');
$GLOBALS['MEMBER_CACHED'] = str_ends_with($argv[1],'self') ? 5 : 2;
$check(get_member() === $GLOBALS['MEMBER_CACHED'], 'actor');
$hooks = find_all_hooks('systems','cns_implicit_usergroups');
foreach (['usergroup_field_match','usergroup_intersection'] as $hook) {
    $check(isset($hooks[$hook]), 'discovery '.$hook);
    require_code('hooks/systems/cns_implicit_usergroups/'.$hook, false, $hooks[$hook] === 'sources_custom');
}
$field = new Hook_implicit_usergroups_usergroup_field_match();
$intersection = new Hook_implicit_usergroups_usergroup_intersection();
$check($intersection->get_bound_group_ids() === [11] && $intersection->get_intersected_group_ids() === [5,7,8], 'stock Intersection');
$table = $db->get_table_prefix().'f_group_members';
$db->query('CREATE TEMPORARY TABLE '.$table.' (gm_member_id INT, gm_group_id INT, gm_validated TINYINT, PRIMARY KEY (gm_member_id,gm_group_id))');
foreach ([5,6] as $id) {
    foreach ([5,7,8] as $group) {
        $db->query_insert('f_group_members',['gm_member_id'=>$id,'gm_group_id'=>$group,'gm_validated'=>($id===6 && $group===8)?0:1]);
    }
}
cns_get_members_groups(5);
$verify = static function ($match) use ($check,$field,$intersection) {
    foreach ([$field,$intersection] as $hook) {
        $expected = $hook === $intersection || $match;
        $check($hook->is_member_within(5,11) === $expected && !$hook->is_member_within(6,11), 'source eligibility');
        $check(array_keys($hook->get_member_list(11)) === ($expected?[5]:[]), 'source list');
        $check(intval($hook->get_member_list_count(11)) === intval($expected), 'source count');
    }
    $check(cns_get_group_members_raw(11) === [5], 'combined list');
    $check(isset(cns_get_members_groups(5)[11]) && !isset(cns_get_members_groups(6)[11]), 'combined membership');
    $check(has_privilege(5,'fixture_field_match_235','') && !has_privilege(6,'fixture_field_match_235',''), 'combined privilege');
    $check(!isset(cns_get_members_groups(5,false,false,false)[11]), 'no manual target');
    echo 'field='.(int)$match.' raw_count='.cns_get_group_members_raw_count(11)." distinct=1\n";
};
$verify(true);
try {
    cns_set_custom_field(5,39,'Other','list');
    $verify(false);
} finally {
    cns_set_custom_field(5,39,'Field235','list');
}
$verify(true);
$check(has_zone_access(2,'adminzone'),'administrator access');
echo 'PASS '.$argv[1]."\n";
