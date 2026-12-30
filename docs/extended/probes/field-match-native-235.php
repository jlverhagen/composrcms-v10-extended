<?php
if (PHP_SAPI !== 'cli' || !defined('PRIVATE_FIELD_MATCH_235') || PRIVATE_FIELD_MATCH_235 !== true || get_option('site_closed') !== '1') exit(1);
require_once 'sources_custom/hooks/systems/cns_implicit_usergroups/usergroup_field_match.php';
$db = $GLOBALS['FORUM_DB'];
$prefix = $db->get_table_prefix();
$engine = $argv[1];
if (!in_array($engine, ['MyISAM','InnoDB'], true)) exit(2);
$check = static function ($result, $what) {
    if (!$result) throw new RuntimeException($what);
};
// These session-local tables shadow the fixture tables only for this connection.
$db->query("CREATE TEMPORARY TABLE {$prefix}f_member_custom_fields (mf_member_id INT PRIMARY KEY, field_81 VARCHAR(40), field_82 VARCHAR(40)) ENGINE=$engine");
$db->query("CREATE TEMPORARY TABLE {$prefix}f_members (id INT PRIMARY KEY,m_username VARCHAR(50)) ENGINE=$engine");
$db->query("INSERT INTO {$prefix}f_member_custom_fields VALUES (90,'Alpha','Beta'),(5,'Alpha','Alpha'),(6,'Beta','Alpha'),(3,'Alpha','Beta'),(91,'Beta','Alpha')");
$db->query("INSERT INTO {$prefix}f_members (id,m_username) VALUES (3,'Three'),(5,'Five'),(6,'Six')");
$db->query("CREATE TEMPORARY TABLE {$prefix}f_custom_fields (id INT PRIMARY KEY, cf_default VARCHAR(60), cf_type VARCHAR(12), cf_encrypted INT) ENGINE=$engine");
$db->query("CREATE TEMPORARY TABLE {$prefix}f_groups (id INT PRIMARY KEY, g_name VARCHAR(40), g_open_membership INT) ENGINE=$engine");
$db->query("INSERT INTO {$prefix}f_custom_fields VALUES (81,'Alpha|Beta','list',0),(82,'Alpha','list',0)");
$db->query("INSERT INTO {$prefix}f_groups VALUES (77,'Alpha',1),(78,'Beta',1)");
require_code('caches');
$GLOBALS['PERSISTENT_CACHE'] = null;
require_code('cns_groups');
cns_invalidate_implicit_membership();
$hook = new Hook_implicit_usergroups_usergroup_field_match();
$check($hook->get_member_list_count(77)===3,'union count');
$check($hook->get_member_list_count(78)===1,'single count');
$check(!$hook->is_member_within(90,77) && $hook->is_member_within(5,77),'direct membership');
foreach ([[null,0,[3,5,6]],[0,0,[]],[2,0,[3,5]],[2,2,[6]],[1,3,[]],[null,1,[5,6]]] as [$max,$start,$ids]) {
    $actual = array_keys($hook->get_member_list(77,$max,$start));
    $check($actual===$ids,'page '.json_encode([$max,$start,$actual]));
}
require_code('cns_groups');
require_code('cns_members');
require_code('cns_members_action2');
$GLOBALS['GROUP_MEMBERS_CACHE'][5] = ['fixture'];
$GLOBALS['GROUP_MEMBERS_CACHE'][6] = ['other'];
cns_set_custom_field(5,81,'Beta','list');
cns_set_custom_field(5,82,'Beta','list');
$check(!isset($GLOBALS['GROUP_MEMBERS_CACHE'][5]) && isset($GLOBALS['GROUP_MEMBERS_CACHE'][6]),'selective invalidation');
$check(!$hook->is_member_within(5,77) && $hook->get_member_list_count(77)===2,'removed');
cns_set_custom_field(5,81,'Alpha','list');
$check($hook->is_member_within(5,77) && $hook->get_member_list_count(77)===3,'restored');
$db->query("UPDATE {$prefix}f_groups SET g_open_membership=0 WHERE id=77");
cns_invalidate_implicit_membership();
$check(!$hook->is_member_within(5,77) && $hook->get_member_list_count(77)===0,'closed');
$db->query("ALTER TABLE {$prefix}f_groups ADD g_is_super_admin INT DEFAULT 0, ADD g_is_super_moderator INT DEFAULT 0");
$db->query("UPDATE {$prefix}f_custom_fields SET cf_default='Alpha|alpha|01|1|0|Été|Été ' WHERE id=81");
$db->query("INSERT INTO {$prefix}f_members VALUES (1,'Guest'),(7,'Seven'),(8,'Eight'),(9,'Nine'),(10,'Ten')");
$db->query("INSERT INTO {$prefix}f_member_custom_fields VALUES (1,'Alpha','Alpha'),(7,'alpha','Beta'),(8,'01','Beta'),(9,'1','Beta'),(10,'Alpha ','Beta')");
$GLOBALS['SITE_INFO']['usergroup_field_match'] = [[81,'Alpha',78],[81,'01',78],[81,'Alpha',78],[81,'Beta',77]];
cns_invalidate_implicit_membership();
$check($hook->get_bound_group_ids()===[78],'no title fallback');
$expect = static function ($ids) use ($hook,$check) {
    $check(array_keys($hook->get_member_list(78))===$ids,'explicit list');
    $check($hook->get_member_list_count(78)===count($ids),'explicit count');
    foreach ([1,3,5,6,7,8,9,10,90] as $id) {
        $check($hook->is_member_within($id,78)===in_array($id,$ids,true),'direct match '.$id);
    }
};
$expect([3,5,8]);
$check(array_keys($hook->get_member_list(78,1,2))===[8],'explicit offset');
cns_set_custom_field(5,81,'alpha','list');
$expect([3,8]);
$db->query("UPDATE {$prefix}f_groups SET g_name='Something else' WHERE id=78");
cns_invalidate_implicit_membership();
$expect([3,8]);
$db->query("UPDATE {$prefix}f_custom_fields SET cf_default='alpha|01|1' WHERE id=81");
cns_invalidate_implicit_membership();
$expect([8]);
$db->query("UPDATE {$prefix}f_groups SET g_open_membership=0 WHERE id=78");
cns_invalidate_implicit_membership();
$expect([]);
echo PHP_VERSION." PASS $engine\n";
