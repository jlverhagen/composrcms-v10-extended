<?php
// Isolated adapters: no CMS bootstrap, database writes or live group changes.
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
$root = $argv[1];
$mode = $argv[2] ?? 'normal';
$checks = 0;
function check($ok, $name) { global $checks; if (!$ok) { throw new RuntimeException($name); } $checks++; }
function mixed() { return null; }
function cms_version_number() { return 10.0; }
function db_get_first_id() { return 0; }
function db_escape_string($s) { return str_replace("'", "''", $s); }
function require_code($s) { check($s === 'cns_members', 'required dependency'); }
function list_to_map($key, $rows) { $out = array(); foreach ($rows as $r) { $out[$r[$key]] = $r; } return $out; }
if ($mode !== 'safe') {
    function cns_get_custom_field_mappings($id) { return $GLOBALS['fixture_mappings'][$id] ?? array(); }
}
class FixtureDb {
    public $field = null;
    public $lookups = 0;
    public $last_query = null;
    public $rows = array(array('id' => 3, 'm_username' => 'fixture'));
    public function translate_field_ref($s) { return $s; }
    public function query_select_value_if_there($table, $field, $where) { check($table === 'f_custom_fields' && $field === 'id' && $where === array('cf_name' => 'What is Composr a kind of?'), 'constructor query'); $this->lookups++; return $this->field; }
    public function get_table_prefix() { return 'fixture_'; }
    public function query($sql, $max, $start) { $this->last_query = array($sql, $max, $start); return $this->rows; }
    public function query_value_if_there($sql) { $this->last_query = array($sql); return count($this->rows); }
}
class FixtureForum { public function get_guest_id() { return 1; } }
$GLOBALS['FORUM_DB'] = new FixtureDb();
$GLOBALS['FORUM_DRIVER'] = new FixtureForum();
$files = array('sources_custom/hooks/systems/addon_registry/antispam_question.php', 'sources_custom/hooks/systems/cns_implicit_usergroups/antispam_question.php');
foreach ($files as $f) { require $root . '/' . $f; }
$r = new Hook_addon_registry_antispam_question();
check($r->get_file_list() === $files, 'payload list');
check($r->get_dependencies()['requires'] === array('Conversr'), 'dependency');
check($r->get_version() === 10.0, 'version');
foreach (array('get_category','get_author','get_licence','get_description','get_default_icon') as $method) { check(is_string($r->$method()) && $r->$method() !== '', $method); }
check($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array(), 'permissions');
check($r->get_copyright_attribution() === array() && $r->get_applicable_tutorials() === array(), 'metadata arrays');
$a = new Hook_implicit_usergroups_antispam_question();
check($a->get_bound_group_ids() === array(9), 'group binding');
check($a->get_member_list(9) === array() && $a->get_member_list_count(9) === 0, 'absent field list/count');
$exclusive = null;
check($a->is_member_within(3, 9, $exclusive) === false && $exclusive === null, 'absent field membership');
$b = new Hook_implicit_usergroups_antispam_question();
check($GLOBALS['FORUM_DB']->lookups === 1, 'absent field cached');
unset($GLOBALS['ANTISPAM_QUESTION_FIELD_ID']);
$GLOBALS['FORUM_DB']->field = 12;
$a = new Hook_implicit_usergroups_antispam_question();
$b = new Hook_implicit_usergroups_antispam_question();
check($GLOBALS['FORUM_DB']->lookups === 2, 'configured field cached');
if ($mode === 'safe') {
    $exclusive = null;
    check($a->is_member_within(3, 9, $exclusive) === false && $exclusive === true, 'startup missing function guarded');
} else {
    foreach (array('Content Management System' => false, 'wrong answer' => true, '' => false, '0' => true, 'content management system' => true, 'Éclair' => true) as $answer => $expected) {
        $GLOBALS['fixture_mappings'][3] = array('field_12' => strval($answer));
        $exclusive = null;
        check($a->is_member_within(3, 9, $exclusive) === $expected && $exclusive === true, 'answer membership');
    }
    foreach (array(array(), array('field_12' => null)) as $mapping) {
        $GLOBALS['fixture_mappings'][3] = $mapping;
        $exclusive = null;
        check($a->is_member_within(3, 9, $exclusive) === false && $exclusive === true, 'missing/null answer');
    }
    $GLOBALS['fixture_mappings'][1] = array();
    check($a->get_member_list(9) === array(3 => array('id' => 3, 'm_username' => 'fixture')), 'list map');
    check($GLOBALS['FORUM_DB']->last_query === array('SELECT * FROM fixture_f_members WHERE 1=0', null, 0), 'missing mapping SQL fallback');
    $GLOBALS['fixture_mappings'][1] = array('field_12' => '');
    check($a->get_member_list(9, 2, 1) === array(3 => array('id' => 3, 'm_username' => 'fixture')), 'paginated list');
    $where = "(SELECT field_12 FROM fixture_f_member_custom_fields mcf WHERE mcf.mf_member_id=id) NOT IN ('', 'Content Management System')";
    check($GLOBALS['FORUM_DB']->last_query === array('SELECT * FROM fixture_f_members WHERE ' . $where, 2, 1), 'configured SQL and pagination');
    check($a->get_member_list_count(9) === 1 && $GLOBALS['FORUM_DB']->last_query === array('SELECT COUNT(*) FROM fixture_f_members WHERE ' . $where), 'count SQL');
    $GLOBALS['FORUM_DB']->rows = array();
    check($a->get_member_list(9) === array() && $a->get_member_list_count(9) === 0, 'empty adapter results');
}
echo json_encode(array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'mode' => $mode, 'checks' => $checks, 'status' => 'pass', 'source_sha256' => array_combine($files, array_map(function ($f) use ($root) { return hash_file('sha256', $root . '/' . $f); }, $files)))), "\n";
