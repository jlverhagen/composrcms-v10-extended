<?php
/** Direct addon source and transformed Core driver fixtures; no installed site effects. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1] ?? dirname(__DIR__, 3);
$mode = $argv[2] ?? 'all';
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
$checks = 0; $cases = 0; $failures = array();
function ck($v, $s) { global $checks; ++$checks; if (!$v) { throw new RuntimeException($s); } }
function run_case($name, $fn) { global $cases, $failures; ++$cases; try { $fn(); } catch (Throwable $e) { $failures[] = array('case' => $name, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
function require_code($name) { ck($name === 'selectcode', 'only selectcode adapter requested'); }
function get_option($name, $optional = false) { return $GLOBALS['options'][$name] ?? ''; }
function get_member() { return 10; }
function selectcode_to_idlist_using_memory($filter, $groups) { return $filter === '' ? array() : array_map('intval', explode(',', $filter)); }
function i_solemnly_declare($bits) {}
function cms_version_number() { return 10.0; }
function critical_error(...$args) { throw new RuntimeException(implode(' ', $args)); }
function get_file_base() { return $GLOBALS['root']; }
function addon_installed($id) { return true; }
function db_get_first_id() { return 1; }
function get_base_url() { return 'https://fixture.invalid'; }
function is_on_multi_site_network() { return false; }
function url_is_local($url) { return strpos($url, '://') === false; }
function cdn_filter($url) { return $url; }
function do_lang($key) { return $key; }
function ocp_is_escaped($s) { return true; }
function ocp_mark_as_escaped($s) { $GLOBALS['marked'][] = $s; }
define('I_UNDERSTAND_SQL_INJECTION', 1); define('I_UNDERSTAND_XSS', 2); define('I_UNDERSTAND_PATH_INJECTION', 4);
require $root . '/sources/forum_stub.php';
// Load the actual replacement helper, not a copied implementation.
$global = file_get_contents($root . '/sources/global.php');
$start = strpos($global, 'function override_str_replace_exactly(');
$end = strpos($global, '
/**', $start);
eval(substr($global, $start, $end - $start));
require $root . '/sources_custom/forum/cns.php';
require $root . '/forum/pages/modules_custom/topicview.php';
require $root . '/sources_custom/hooks/systems/addon_registry/jestr.php';
$GLOBALS['options'] = array(); $GLOBALS['groups'] = array(2); $GLOBALS['XSS_DETECT'] = true;
// Rename only the original init to avoid a declaration collision, matching Core's loader convention.
$driver = file_get_contents($root . '/sources/forum/cns.php');
$driver = str_replace('function init__forum__cns(', 'function non_overridden__init__forum__cns(', $driver);
$driver = init__forum__cns($driver);
eval('?>' . $driver);
class JestrFixtureDriver extends Forum_driver_cns {
    public function get_usergroup_list($hide_hidden = false, $only_permissive = false, $force_show_all = false, $force_find = null, $for_member = null, $skip_hidden = false) { return array(1 => null, 2 => null, 3 => null); }
    public function get_members_groups($member, $a = null, $b = null) { return $GLOBALS['groups']; }
    public function get_member_row_field($member, $field) { return $field === 'm_username' ? ($GLOBALS['username'] ?? null) : 'https://avatars.invalid/avatar-' . $member . '.png'; }
    public function get_guest_id() { return 1; }
    public function fixture_username($member) { return $this->_get_username($member); }
}
$GLOBALS['FORUM_DRIVER'] = new JestrFixtureDriver();
function reset_fixture() { $GLOBALS['options'] = array(); $GLOBALS['groups'] = array(2); $GLOBALS['marked'] = array(); }
function name_options($prefixes = "Alpha\nBeta", $shown = '2') { $GLOBALS['options']['jestr_name_changes'] = $prefixes; $GLOBALS['options']['jestr_name_changes_shown_for'] = $shown; }
if ($mode === 'replacement') {
    foreach (array(
        array("a=aa\n=boom\nb=", 'ab', 'aa'),
        array('a=aa', 'aa', 'aaaa'),
        array('abc=x', 'abcabc', 'xx'),
        array('a=', 'aaa', ''),
        array('=ignored', 'hello', 'hello'),
        array("a=b\nb=c", 'a', 'b'),
        array('0=zero', '00', 'zerozero'),
        array('a=a', 'aaa', 'aaa'),
        array("a=\nb=c", 'abb', 'cc'),
    ) as $test) {
        ++$cases; $GLOBALS['options']['jestr_string_changes'] = $test[0];
        ck(jestr_string_changes_filter($test[1]) === $test[2], 'replacement cursor, empty search, expansion, contraction and deletion');
    }
    echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'failures' => array())) . "\n"; exit;
}
run_case('registry', function () use ($root) {
    $r = new Hook_addon_registry_jestr(); ck(count($r->get_file_list()) === 13, '13 payloads');
    foreach ($r->get_file_list() as $p) { ck(is_file($root . '/' . $p), 'payload exists'); }
    ck($r->get_version() === 10.0, 'version'); ck($r->get_dependencies()['requires'] === array('Conversr'), 'dependency');
    ck($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array(), 'permissions');
    foreach (array('get_category', 'get_author', 'get_licence', 'get_description', 'get_default_icon') as $m) { ck($r->$m() !== '', $m); }
});
foreach (array('jestr_avatar_switch_shown_for', 'jestr_emoticon_magnet_shown_for', 'jestr_leet_shown_for', 'jestr_name_changes', 'jestr_name_changes_shown_for', 'jestr_piglatin_shown_for', 'jestr_string_changes', 'jestr_string_changes_shown_for') as $name) {
    run_case($name, function () use ($root, $name) { require_once $root . '/sources_custom/hooks/systems/config/' . $name . '.php'; $class = 'Hook_config_' . $name; $c = new $class(); ck($c->get_details()['addon'] === 'jestr', 'config addon'); ck(is_string($c->get_default()), 'config default'); });
}
foreach (array(null, '', 'Alice', 'Bob', 'Zed', '1member', 'Élodie') as $name) {
    run_case('name ' . json_encode($name), function () use ($name) { reset_fixture(); name_options(); $expected = $name === 'Alice' ? 'Alpha Alice' : ($name === 'Bob' ? 'Beta Bob' : $name); ck(jestr_name_filter($name) === $expected, 'name preserved/prefixed'); });
}
foreach (array('', '3', '2,3') as $shown) {
    run_case('name groups ' . $shown, function () use ($shown) { reset_fixture(); name_options("Alpha\nBeta", $shown); ck(jestr_name_filter('Bob') === ($shown === '2,3' ? 'Beta Bob' : 'Bob'), 'group filter'); });
}
run_case('name disabled', function () { reset_fixture(); name_options(''); ck(jestr_name_filter('Alice') === 'Alice', 'disabled'); });
run_case('driver name hook', function () { reset_fixture(); name_options(); $GLOBALS['username'] = 'Bob'; ck($GLOBALS['FORUM_DRIVER']->fixture_username(11) === 'Beta Bob', 'transformed actual driver method'); });
run_case('avatar without name changes', function () { reset_fixture(); $GLOBALS['options']['jestr_avatar_switch_shown_for'] = '2'; ck($GLOBALS['FORUM_DRIVER']->get_member_avatar_url(11) === 'https://avatars.invalid/avatar-10.png', 'avatar enabled independently'); ck($GLOBALS['FORUM_DRIVER']->get_member_avatar_url(10) === '', 'self avatar hidden'); });
run_case('avatar group miss', function () { reset_fixture(); $GLOBALS['options']['jestr_avatar_switch_shown_for'] = '3'; ck($GLOBALS['FORUM_DRIVER']->get_member_avatar_url(11) === 'https://avatars.invalid/avatar-11.png', 'avatar unchanged'); });
foreach (array('', 'hello', 'apple', 'rhythm', 'bcdf', 'Test 123 & punctuation!') as $s) {
    run_case('unchanged ' . $s, function () use ($s) { reset_fixture(); ck(jestr_filtering($s) === $s, 'no configured tricks'); });
}
run_case('leet', function () { reset_fixture(); $GLOBALS['options']['jestr_leet_shown_for'] = '2'; ck(jestr_filtering('Test Zebra') === '7357 23br4', 'leet'); $GLOBALS['groups'] = array(3); ck(jestr_filtering('Test') === 'Test', 'leet group miss'); });
run_case('piglatin helpers', function () { ck(pigLatin('apple') === 'appleway ', 'vowel'); ck(pigLatin('hello') === 'ellohay ', 'rotation'); ck(pigLatin('bcdf') === 'bcdfay ', 'no vowels'); ck(containsVowel('rhythm') && !containsVowel('bcdf'), 'vowels'); ck(isVowel('Y') && !isVowel('B'), 'vowel case'); });
run_case('piglatin group', function () { reset_fixture(); $GLOBALS['options']['jestr_piglatin_shown_for'] = '2'; ck(jestr_filtering('hello') === 'ellohay ', 'piglatin enabled'); });
run_case('text replacements', function () { reset_fixture(); $GLOBALS['options']['jestr_string_changes'] = "hello = bye\ninvalid\n0=zero\nx=y=z"; $GLOBALS['options']['jestr_string_changes_shown_for'] = '2'; ck(jestr_filtering('hello 0 x') === 'bye zero y=z', 'mapping and numeric key'); });
run_case('html entities', function () { reset_fixture(); $GLOBALS['options']['jestr_leet_shown_for'] = '2'; ck(jestr_filtering_wrap_2('Test &amp; Zebra') === '7357 &amp; 23br4', 'entities unchanged'); $html = jestr_filtering_wrap('<b title="Test">Test &amp;</b>'); ck($html === '<div><b title="Test">7357 &amp;</b></div>', 'markup unchanged'); ck(count($GLOBALS['marked']) === 1, 'escaped marker'); });
run_case('topic override', function () use ($root) { $s = file_get_contents($root . '/forum/pages/modules/topicview.php'); $out = init__forum__pages__modules_custom__topicview($s); ck(strpos($out, "jestr_filtering_wrap(\$_postdetails['post']->evaluate())") !== false, 'actual topic source target'); eval('?>' . $out); ck(class_exists('Module_topicview', false), 'transformed topic declaration'); });
run_case('emoticon static contract', function () use ($root) { $s = file_get_contents($root . '/themes/default/templates_custom/EMOTICON_IMG_CODE_THEMED.tpl'); ck(strpos($s, 'jestr_emoticon_magnet_shown_for') !== false && strpos($s, '<noscript>') !== false, 'template group gate and fallback'); });
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'failures' => $failures, 'limits' => 'Actual addon source, Core replacement helper and transformed driver declarations/methods; actual Core forum parent; fixture options/selectcode/usergroups/avatar services. No native CMS initialization/real DB/installed/FPM/browser/Tempcode compilation or JavaScript acceptance.')) . "\n";
exit($failures ? 1 : 0);
