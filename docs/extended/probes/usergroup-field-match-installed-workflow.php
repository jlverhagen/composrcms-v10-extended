<?php
// Closed private FPM clone only. Synthetic records use connection-local tables.
if (!isset($dir) || __DIR__ !== $dir || !addon_installed('usergroup_field_match') || get_option('site_closed') !== '1') exit('fixture');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
function match_check($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
try {
    require_code('cns_groups');
    require_code('cns_groups2');
    require_code('hooks/systems/cns_implicit_usergroups/usergroup_field_match');
    $db = $GLOBALS['FORUM_DB'];
    $p = $db->get_table_prefix();
    $db->query("CREATE TEMPORARY TABLE {$p}f_group_members (gm_group_id INT, gm_member_id INT, gm_validated INT)");
    $db->query("CREATE TEMPORARY TABLE {$p}f_members (id INT PRIMARY KEY, m_username VARCHAR(40), m_primary_group INT DEFAULT 3, m_on_probation_until INT)");
    $db->query("CREATE TEMPORARY TABLE {$p}f_groups (id INT PRIMARY KEY, g_name VARCHAR(40), g_open_membership INT, g_hidden INT DEFAULT 0, g_order INT DEFAULT 0)");
    $db->query("CREATE TEMPORARY TABLE {$p}f_custom_fields (id INT PRIMARY KEY, cf_type VARCHAR(40), cf_default VARCHAR(100), cf_name VARCHAR(100))");
    $db->query("CREATE TEMPORARY TABLE {$p}f_member_custom_fields (mf_member_id INT PRIMARY KEY, field_71 VARCHAR(40), field_72 VARCHAR(40))");
    $db->query("INSERT INTO {$p}f_groups (id,g_name,g_open_membership) VALUES (701,'Alpha',1),(702,'Beta',1),(703,'Closed',0),(704,'Other',1)");
    $db->query("INSERT INTO {$p}f_custom_fields (id,cf_type,cf_default) VALUES (71,'list','Alpha|Beta|Closed'),(72,'list','Alpha'),(73,'list',NULL),(74,'line','Other')");
    $db->query("INSERT INTO {$p}f_members (id,m_username) VALUES (920001,'One'),(920002,'Two'),(920003,'Three'),(920004,'Four'),(920005,'Five')");
    $db->query("INSERT INTO {$p}f_member_custom_fields VALUES (920001,'Alpha','Alpha'),(920002,'Beta','Alpha'),(920003,'Beta',NULL),(920004,'Closed',NULL)");
    persistent_cache_delete('OPEN_GROUPS');
    persistent_cache_delete('LIST_CPFS');
    $hook = new Hook_implicit_usergroups_usergroup_field_match();
    $bound = $hook->get_bound_group_ids();
    sort($bound);
    match_check($bound === [701,702], 'binding');
    foreach ([701=>[920001,920002], 702=>[920002,920003], 703=>[], 704=>[]] as $group=>$want) {
        $ids = array_keys($hook->get_member_list($group));
        sort($ids);
        match_check($ids === $want, 'list '.$group);
        match_check($hook->get_member_list_count($group) == count($want), 'count '.$group);
        foreach (range(920001,920005) as $id) {
            match_check($hook->is_member_within($id, $group) === in_array($id, $want, true), 'member '.$id.' '.$group);
        }
    }
    $groups = cns_get_members_groups(920002, false, false, true);
    match_check(isset($groups[3], $groups[701], $groups[702]), 'primary and implicit');
    $plain = cns_get_members_groups(920002, false, false, false);
    match_check(isset($plain[3]) && !isset($plain[701]) && !isset($plain[702]), 'opt out');
    $raw = cns_get_group_members_raw(701, false, false, true);
    sort($raw);
    match_check($raw === [920001,920002] && cns_get_group_members_raw_count(701, false, false, true) == 2, 'Core list');
    match_check(count($hook->get_member_list(702, 1, 1)) === 1 && !$hook->get_member_list(702, 1, 2), 'paging');
    $db->query("INSERT INTO {$p}f_member_custom_fields VALUES (920006,'Beta',NULL)");
    match_check(count($hook->get_member_list(702)) === 2 && $hook->get_member_list_count(702) == 3, 'orphan difference');
    $db->query("UPDATE {$p}f_member_custom_fields SET field_72=NULL WHERE mf_member_id=920001");
    match_check(count($hook->get_member_list(701, 1)) === 2, 'per-field limit');
    $db->query("UPDATE {$p}f_member_custom_fields SET field_71=NULL WHERE mf_member_id=920001");
    match_check($hook->is_member_within(920001, 701) && !isset($hook->get_member_list(701)[920001]), 'request cache after edit');
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
