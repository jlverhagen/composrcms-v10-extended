<?php
// CLI-only, synthetic consent and audience regression. No CMS or provider required.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
error_reporting(E_ALL);
set_error_handler(function ($level, $message) {
    throw new ErrorException($message, 0, $level);
});
require $argv[1] . '/sources_custom/blocks/main_google_map_users.php';
function is_guest($id) { return $id === 1; }
function get_member() { return $GLOBALS['actor']; }
function has_actual_page_access($id, $page) { return $page === 'members' && $GLOBALS['directory']; }
function member_blocked($a, $b) { return $GLOBALS['blocked'] === array($a, $b); }
function require_code($s) {}
function list_to_map($field, $rows) { return array_column($rows, null, $field); }
function check231($test, $label) {
    if (!$test) {
        throw new RuntimeException($label);
    }
    $GLOBALS['checks']++;
}
class Map231Fixtures {
    public $rows = array();
    public $accounts = array();
    public function get_table_prefix() { return 'fixture_'; }
    public function get_displayname($name) { return $name; }
    public function query($sql) {
        check231(strpos($sql, 'fixture_f_members WHERE id IN (') !== false && strpos($sql, 'field_') === false, 'account selection');
        return $this->accounts;
    }
    public function query_select($table, $fields, $key, $end, $max) {
        check231($table === 'user_mappr_shares', 'private table');
        $out = array();
        foreach ($this->rows as $row) {
            if (array_diff_assoc($key, $row) === array()) {
                $out[] = $row;
            }
        }
        return array_slice($out, 0, $max);
    }
    public function query_insert($table, $values) {
        check231($table === 'user_mappr_shares', 'insert target');
        $this->rows[] = $values;
    }
    public function query_update($table, $values, $where) {
        check231($table === 'user_mappr_shares' && isset($where['um_revision']), 'conditional change');
        foreach ($this->rows as $i => $row) {
            if (array_diff_assoc($where, $row) === array()) {
                $this->rows[$i] = $values + $row;
            }
        }
    }
}
$checks = 0;
$actor = 2;
$directory = true;
$blocked = null;
$SITE_DB = $FORUM_DB = $FORUM_DRIVER = new Map231Fixtures();
$a = array('id'=>2, 'm_join_time'=>100, 'm_username'=>"Member's name", 'm_primary_group'=>3, 'm_validated'=>1, 'm_is_perm_banned'=>0, 'm_validated_email_confirm_code'=>'');
$b = array('id'=>3) + $a;
$guest = array('id'=>1) + $a;
$SITE_DB->accounts = array($a, $b);
$post = array('action'=>'share', 'consent'=>'yes', 'latitude'=>'44.37123', 'longitude'=>'-88.123456', 'revision'=>'0');
check231(!User_mappr_sharing::markers($a, null, ''), 'private by default');
foreach (array(array('mid'=>3), array('consent'=>''), array('revision'=>'1'), array('latitude'=>'91'), array('longitude'=>'-180.1'), array('latitude'=>'bad'), array('longitude'=>'1e2'), array('latitude'=>array()), array('action'=>'save')) as $bad) {
    check231(!User_mappr_sharing::change($a, $bad + $post), 'reject invalid request');
}
check231(!User_mappr_sharing::change($b, $post), 'owner only');
check231(!User_mappr_sharing::change($guest, $post), 'no guest');
check231(!$SITE_DB->rows, 'no side effects');
check231(User_mappr_sharing::change($a, $post), 'opt in');
check231(!User_mappr_sharing::change($a, $post), 'stale form');
check231(strpos(json_encode($SITE_DB->rows), '37123') === false, 'no raw coordinate');
$actor = 3;
$visible = User_mappr_sharing::markers($b, array(3), 'Member');
check231(count($visible) === 1 && $visible[2]['point'] == array(44.5, -88), 'rounded point');
check231(!User_mappr_sharing::markers($b, array(4), ''), 'filtered group');
check231(!User_mappr_sharing::markers($b, null, 'not found'), 'filtered name');
$directory = false;
check231(!User_mappr_sharing::markers($b, null, ''), 'directory denied');
$directory = true;
foreach (array(array(2,3), array(3,2)) as $blocked) {
    check231(!User_mappr_sharing::markers($b, null, ''), 'blocked');
}
$blocked = null;
foreach (array(array('m_join_time'=>101), array('m_validated'=>0), array('m_is_perm_banned'=>1), array('m_validated_email_confirm_code'=>'pending')) as $change) {
    $SITE_DB->accounts = array($change + $a);
    check231(!User_mappr_sharing::markers($b, null, ''), 'ineligible account');
}
$SITE_DB->accounts = array();
check231(!User_mappr_sharing::markers($b, null, ''), 'deleted account');
$SITE_DB->accounts = array($a);
$actor = 1;
check231(!User_mappr_sharing::markers($guest, null, ''), 'guest view');
$actor = 2;
check231(User_mappr_sharing::change($a, array('action'=>'withdraw', 'revision'=>'1')), 'withdraw');
check231(!User_mappr_sharing::markers($a, null, ''), 'withdrawn');
check231($SITE_DB->rows[0]['um_lat'] === null && $SITE_DB->rows[0]['um_lon'] === null, 'cleared');
check231(!User_mappr_sharing::change($a, array('revision'=>'1') + $post), 'withdrawal wins');
check231(User_mappr_sharing::change($a, array('revision'=>'2','latitude'=>'0','longitude'=>'0') + $post), 'zero pair');
check231(User_mappr_sharing::point($SITE_DB->rows[0]) == array(0,0), 'zero retained');
$cases = array();
foreach (array('100%', '360px') as $width) {
    $cases[] = array('TITLE'=>'Fixture <&>', 'WIDTH'=>$width, 'HEIGHT'=>'520px', 'MAP_URL'=>'https://fixture.invalid/data_custom/set_coordinates.php?filter_term=a&filter_usergroup=3');
}
echo json_encode(array('render_cases'=>$cases, 'assertions'=>$checks, 'failures'=>array(), 'php'=>PHP_VERSION)) . PHP_EOL;
