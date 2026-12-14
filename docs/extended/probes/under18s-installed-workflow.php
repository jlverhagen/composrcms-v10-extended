<?php
// Disposable closed FPM copy only. Only the current connection sees these fixtures.
if (!isset($dir) || __DIR__ !== $dir || !addon_installed('under18s') || get_option('site_closed') !== '1') exit('fixture');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
function age_check($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
$original = get_member();
try {
    require_code('cns_groups');
    require_code('cns_groups2');
    require_code('hooks/systems/cns_implicit_usergroups/under18s');
    $hook = new Hook_implicit_usergroups_under18s();
    $group = db_get_first_id() + 9;
    age_check($hook->get_bound_group_ids() === [$group], 'binding');
    $db = $GLOBALS['FORUM_DB'];
    $p = $db->get_table_prefix();
    $db->query("CREATE TEMPORARY TABLE {$p}f_group_members (gm_group_id INT, gm_member_id INT, gm_validated INT)");
    $db->query("CREATE TEMPORARY TABLE {$p}f_member_custom_fields (mf_member_id INT)");
    $db->query("CREATE TEMPORARY TABLE {$p}f_members (id INT PRIMARY KEY, m_username VARCHAR(40), m_primary_group INT DEFAULT 3, m_on_probation_until INT, m_dob_year INT, m_dob_month TINYINT, m_dob_day TINYINT, w15 INT)");
    age_check($hook->get_member_list_count($group) == 0 && !$hook->get_member_list($group), 'empty');
    $year = (int)date('Y') - 18;
    $month = (int)date('m');
    $day = (int)date('d');
    $cut = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
    $dates = [$cut->modify('-1 day'), $cut, $cut->modify('+1 day'), $cut->modify('-1 year'), $cut->modify('+1 year'), null];
    $expected = [910002, 910003, 910005];
    foreach ($dates as $i=>$date) {
        $id = 910001 + $i;
        $dob = $date ? $date->format('Y,n,j') : 'NULL,NULL,NULL';
        $db->query("INSERT INTO {$p}f_members (id,m_username,m_dob_year,m_dob_month,m_dob_day,w15) VALUES ($id,'fixture$id',$dob,1)");
    }
    foreach (range(910001,910007) as $id) {
        $yes = in_array($id, $expected, true);
        $exclusive = false;
        $GLOBALS['MEMBER_CACHED'] = $id;
        age_check($hook->is_member_within($id, $group, $exclusive) === $yes && !$exclusive, 'current '.$id);
        $GLOBALS['MEMBER_CACHED'] = $original;
        age_check($hook->is_member_within($id, $group) === $yes, 'other '.$id);
        if ($id !== 910007) {
            $groups = cns_get_members_groups($id, false, false, true);
            age_check(isset($groups[3]) && isset($groups[$group]) === $yes, 'Core groups '.$id);
        }
    }
    $ids = array_keys($hook->get_member_list($group));
    sort($ids);
    age_check($ids === $expected && $hook->get_member_list_count($group) == 3, 'list and count');
    $page = $hook->get_member_list($group, 2, 2);
    age_check(count($page) === 1 && !array_diff(array_keys($page), $expected) && !$hook->get_member_list($group, 2, 3), 'page limits');
    $raw = cns_get_group_members_raw($group, false, false, true);
    sort($raw);
    age_check($raw === $expected && cns_get_group_members_raw_count($group, false, false, true) == 3, 'Core list');
    $details = cns_get_group_members_raw($group, false, true, true);
    age_check(count($details) === 3 && array_column($details, 'implicit') === [true,true,true], 'implicit flags');
    age_check(!isset(cns_get_members_groups(910002, false, false, false)[$group]), 'opt out');
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    $GLOBALS['MEMBER_CACHED'] = $original;
    restore_error_handler();
}
