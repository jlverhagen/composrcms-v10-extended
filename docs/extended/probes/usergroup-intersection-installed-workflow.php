<?php
// Closed private FPM clone only. Temporary tables isolate all synthetic records.
if (!isset($dir) || __DIR__ !== $dir || !addon_installed('usergroup_intersection') || get_option('site_closed') !== '1') exit('fixture');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
function intersection_check($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
$original = get_member();
try {
    require_code('cns_groups');
    require_code('cns_groups2');
    require_code('hooks/systems/cns_implicit_usergroups/usergroup_intersection');
    $hook = new Hook_implicit_usergroups_usergroup_intersection();
    intersection_check($hook->get_bound_group_ids() === [11] && $hook->get_intersected_group_ids() === [5,7,8], 'binding');
    $db = $GLOBALS['FORUM_DB'];
    $p = $db->get_table_prefix();
    $db->query("CREATE TEMPORARY TABLE {$p}f_members (id INT PRIMARY KEY, m_username VARCHAR(40), m_primary_group INT, m_on_probation_until INT)");
    $db->query("CREATE TEMPORARY TABLE {$p}f_group_members (gm_member_id INT, gm_group_id INT, gm_validated INT)");
    $db->query("CREATE TEMPORARY TABLE {$p}f_member_custom_fields (mf_member_id INT)");
    intersection_check(!$hook->get_member_list(11) && $hook->get_member_list_count(11) == 0, 'empty');
    $expected = [];
    $id = 930000;
    foreach ([3,5,7,8] as $primary) {
        for ($mask = 0; $mask < 8; $mask++) {
            ++$id;
            $db->query("INSERT INTO {$p}f_members VALUES ($id,'fixture$id',$primary,NULL)");
            $valid = [$primary];
            foreach ([1=>5,2=>7,4=>8] as $bit=>$group) {
                if ($primary === $group) continue;
                $approved = (int)(($mask & $bit) !== 0);
                if ($approved) $valid[] = $group;
                $db->query("INSERT INTO {$p}f_group_members VALUES ($id,$group,$approved)");
            }
            $yes = !array_diff([5,7,8], $valid);
            if ($yes) $expected[] = $id;
            $exclusive = false;
            $GLOBALS['MEMBER_CACHED'] = $id;
            intersection_check($hook->is_member_within($id, 11, $exclusive) === $yes && !$exclusive, 'current '.$id);
            $GLOBALS['MEMBER_CACHED'] = $original;
            intersection_check($hook->is_member_within($id, 11) === $yes, 'other '.$id);
            $groups = cns_get_members_groups($id, false, false, true);
            intersection_check(isset($groups[$primary]) && isset($groups[11]) === $yes, 'Core '.$id);
        }
    }
    $ids = array_keys($hook->get_member_list(11));
    sort($ids);
    intersection_check($ids === $expected && $hook->get_member_list_count(11) == count($expected), 'hook list');
    $raw = cns_get_group_members_raw(11, false, false, true);
    sort($raw);
    intersection_check($raw === $expected && cns_get_group_members_raw_count(11, false, false, true) == count($expected), 'Core list');
    intersection_check(count($hook->get_member_list(11, 2, 1)) === 2 && !$hook->get_member_list(11, 1, count($expected)), 'pagination');
    intersection_check(!isset(cns_get_members_groups($expected[0], false, false, false)[11]), 'opt out');
    $GLOBALS['PROBATION_GROUP_CACHE'] = 10;
    $until = time() + 3600;
    $db->query("INSERT INTO {$p}f_members VALUES (930050,'probation',5,$until)");
    $db->query("INSERT INTO {$p}f_group_members VALUES (930050,7,1),(930050,8,1)");
    $GLOBALS['MEMBER_CACHED'] = 930050;
    intersection_check(!$hook->is_member_within(930050, 11), 'current probation');
    $GLOBALS['MEMBER_CACHED'] = $original;
    intersection_check($hook->is_member_within(930050, 11) && isset($hook->get_member_list(11)[930050]), 'SQL probation');
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    $GLOBALS['MEMBER_CACHED'] = $original;
    restore_error_handler();
}
