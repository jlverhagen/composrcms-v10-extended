<?php
/** Owned native directory fixtures; actual addon walker, named DB/forum/UI services. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1] ?? dirname(__DIR__, 3); $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { global $checks; ++$checks; if (!$v) { throw new RuntimeException($s); } }
function test_case($name, $fn) { global $cases, $failures; ++$cases; try { $fn(); } catch (Throwable $e) { $failures[] = array('case' => $name, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
function cms_version_number() { return 10.0; }
function addon_installed($id) { ck($id === 'filedump', 'addon gate'); return $GLOBALS['installed']; }
function get_page_zone($page, $a) { ck($page === 'filedump' && $a === false, 'page lookup'); return $GLOBALS['zone']; }
function get_member() { return $GLOBALS['viewer'] ?? 10; }
function is_guest($id) { return $id === 1; }
function has_actual_page_access($id, $page, $zone) { return $GLOBALS['page_access']; }
function has_zone_access($member, $zone) { ck($member === 10 && $zone === 'site', 'zone gate'); return $GLOBALS['zone_access']; }
function has_privilege($member, $name) { ck($name === 'assume_any_member', 'privilege'); return $GLOBALS['assume']; }
function require_lang($s) { ck($s === 'filedump', 'language'); }
function require_code($s) { ck(in_array($s, array('files2', 'files', 'hooks/systems/profiles_tabs/filedump')), 'filesystem dependency'); }
function do_lang_tempcode($s) { return new FiledumpsFixtureTemplate($s === 'NONE_EM' ? '<em>None</em>' : $s); }
function make_string_tempcode($s) { return new FiledumpsFixtureTemplate($s); }
function get_translated_text($id) { ck($id === 10, 'translation reference'); return '<b>Fixture description</b>'; }
function do_template($name, $params) { return new FiledumpsFixtureTemplate($name, $params); }
function build_url($params, $zone) { return new FiledumpsFixtureTemplate('url', array('params' => $params, 'zone' => $zone)); }
function escape_html($s) { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function clean_file_size($n) { ck(is_int($n) && $n >= 0, 'native filesize'); return strval($n) . ' bytes'; }
function get_custom_file_base() { return $GLOBALS['fixture']; }
function get_custom_base_url() { return 'https://fixture.invalid/base'; }
function i_solemnly_declare($bits) {}
function should_ignore_file($path, $mask) { ck($mask === 2, 'walker ignore mask'); return in_array(basename($path), array('.', '..', 'index.html', '.htaccess')); }
define('I_UNDERSTAND_SQL_INJECTION', 1); define('I_UNDERSTAND_XSS', 2); define('I_UNDERSTAND_PATH_INJECTION', 4); define('IGNORE_ACCESS_CONTROLLERS', 2);
class FiledumpsFixtureTemplate { public $text; public $params; public function __construct($text, $params = array()) { $this->text = $text; $this->params = $params; } public function evaluate() { return $this->text; } }
class FiledumpsFixtureForum { public function get_username($member) { $GLOBALS['lookups'][] = $member; return $GLOBALS['username']; } }
class FiledumpsFixtureDB {
    public function table_exists($table) { return $GLOBALS['schema']; }
    public function query_select($table, $fields, $where) {
        ck($table === 'filedump' && $fields === array('description', 'the_member'), 'metadata query');
        $GLOBALS['queries'][] = $where;
        return $where['name'] === 'file10.txt' ? array(array('description' => 10, 'the_member' => 10)) : array();
    }
}
function reset_filedumps($name = 'Owner') { $GLOBALS['viewer'] = 10; $GLOBALS['schema'] = $GLOBALS['page_access'] = true; $GLOBALS['username'] = $name; $GLOBALS['installed'] = true; $GLOBALS['zone'] = 'site'; $GLOBALS['zone_access'] = true; $GLOBALS['assume'] = false; $GLOBALS['queries'] = array(); $GLOBALS['lookups'] = array(); }
function render_files_fixture($map) { ob_start(); try { include $GLOBALS['root'] . '/sources_custom/miniblocks/myfiles.php'; return ob_get_contents(); } finally { ob_end_clean(); } }
$fixture = sys_get_temp_dir() . '/w15-member-filedumps-' . bin2hex(random_bytes(8)); mkdir($fixture . '/uploads/filedump', 0700, true);
file_put_contents($fixture . '/uploads/filedump/ROOT_SENTINEL.txt', 'owned fixture only');
mkdir($fixture . '/uploads/outside', 0700); file_put_contents($fixture . '/uploads/outside/OUTSIDE_SENTINEL.txt', 'owned sibling fixture');
$valid = array('Owner' => 'Owner', 'Jane Doe' => 'Jane%20Doe', 'Café & <x>' => 'Caf%C3%A9%20%26%20%3Cx%3E', '0' => '0');
foreach ($valid as $name => $encoded) { $name = strval($name); $dir = $fixture . '/uploads/filedump/' . $name; mkdir($dir . '/sub', 0700, true); file_put_contents($dir . '/file2.txt', 'ab'); file_put_contents($dir . '/file10.txt', '0123456789'); file_put_contents($dir . '/sub/report #?.txt', 'hello'); file_put_contents($dir . '/.htaccess', 'fixture'); }
mkdir($fixture . '/uploads/filedump/Empty', 0700);
$GLOBALS['FORUM_DRIVER'] = new FiledumpsFixtureForum(); $GLOBALS['SITE_DB'] = new FiledumpsFixtureDB();
require $root . '/sources/files2.php';
require $root . '/sources_custom/hooks/systems/addon_registry/member_filedumps.php';
require $root . '/sources_custom/hooks/modules/members/filedump.php';
require $root . '/sources_custom/hooks/systems/profiles_tabs/filedump.php';
$r = new Hook_addon_registry_member_filedumps(); $files = $r->get_file_list();
ck(count($files) === 5 && count(array_unique($files)) === 5, 'five unique payloads');
foreach ($files as $path) { ck(is_file($root . '/' . $path), 'payload exists'); ck(preg_match('//u', file_get_contents($root . '/' . $path)) === 1, 'UTF-8 payload'); }
ck($r->get_version() === 10.0 && $r->get_category() === 'New Features', 'registry metadata');
ck($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array(), 'permissions');
ck($r->get_dependencies() === array('requires' => array('filedump'), 'recommends' => array(), 'conflicts_with' => array()), 'filedump dependency');
ck($r->get_applicable_tutorials() === array() && $r->get_copyright_attribution() === array(), 'registry lists');
foreach (array('get_author', 'get_licence', 'get_description', 'get_default_icon') as $method) { ck($r->$method() !== '', 'registry text'); }
foreach (array(null, '', '.', '..', '../outside', 'bad/name', 'bad' . chr(92) . 'name', 'bad' . chr(0) . 'name') as $name) {
    foreach (array(array(), array('member_id' => '11')) as $map) {
        test_case('invalid block ' . json_encode($name) . ' ' . count($map), function () use ($name, $map) { reset_filedumps($name); $GLOBALS['assume'] = true; $html = render_files_fixture($map); ck(strpos($html, 'nothing_here') !== false && strpos($html, 'SENTINEL') === false && $GLOBALS['queries'] === array(), 'invalid owner must not enumerate root/sibling files'); });
    }
    test_case('invalid link ' . json_encode($name), function () use ($name) { reset_filedumps($name); ck((new Hook_members_filedump())->run(11) === array(), 'invalid owner must not produce library link'); });
}
foreach ($valid as $name => $encoded) { foreach (array(array(), array('member_id' => '11')) as $map) {
    test_case('populated ' . $name . ' ' . count($map), function () use ($name, $encoded, $map) { $name = strval($name); reset_filedumps($name); $GLOBALS['assume'] = true; $html = render_files_fixture($map); ck(count($GLOBALS['queries']) === 3, 'native recursive listing'); ck(strpos($html, 'file2.txt') < strpos($html, 'file10.txt'), 'natural file ordering'); ck(strpos($html, 'https://fixture.invalid/base/uploads/filedump/' . $encoded . '/sub/report%20%23%3F.txt') !== false, 'encoded nested URL segments'); ck(strpos($html, '&lt;b&gt;Fixture description&lt;/b&gt;') !== false && strpos($html, '<em>None</em>') !== false, 'description present/absent'); ck(strpos($html, '2 bytes') !== false && strpos($html, '10 bytes') !== false && strpos($html, '5 bytes') !== false, 'native sizes'); foreach ($GLOBALS['queries'] as $where) { ck($where['path'] === '/' . $name . '/' . (($where['name'] === 'report #?.txt') ? 'sub/' : ''), 'cached owner metadata path'); } ck(in_array(array('name' => 'report #?.txt', 'path' => '/' . $name . '/sub/'), $GLOBALS['queries'], true), 'nested basename and path'); ck(in_array(count($map) ? 11 : 10, $GLOBALS['lookups'], true), 'selected/current member'); });
}}
foreach (array('Empty', 'Absent') as $name) { test_case('no files ' . $name, function () use ($name) { reset_filedumps($name); ck(strpos(render_files_fixture(array()), 'nothing_here') !== false && $GLOBALS['queries'] === array(), 'empty/missing folder'); }); }
foreach (array(false, true) as $installed) { foreach (array(null, 'site') as $zone) { foreach (array(false, true) as $access) {
    test_case('link gates ' . json_encode(array($installed, $zone, $access)), function () use ($installed, $zone, $access) { reset_filedumps('Jane Doe'); $GLOBALS['assume'] = true; $GLOBALS['installed'] = $installed; $GLOBALS['zone'] = $zone; $GLOBALS['zone_access'] = $access; $out = (new Hook_members_filedump())->run(11); $visible = $installed && $zone !== null && $access; ck((count($out) === 1) === $visible, 'addon/page/zone link gate'); if ($visible) { ck($out[0][2]->params === array('params' => array('page' => 'filedump', 'type' => 'browse', 'place' => '/Jane Doe/'), 'zone' => 'site'), 'link arguments'); } });
}}}
$hook = new Hook_profiles_tabs_filedump();
foreach (array(10, 11) as $viewer) { foreach (array(false, true) as $assume) { test_case('tab visibility ' . $viewer . ' ' . (int)$assume, function () use ($hook, $viewer, $assume) { reset_filedumps(); $GLOBALS['assume'] = $assume; ck($hook->is_active(10, $viewer) === ($viewer === 10 || $assume), 'owner/admin gate'); }); } }
foreach (array(false, true) as $defer) { test_case('tab render ' . (int)$defer, function () use ($hook, $defer) { reset_filedumps(); $GLOBALS['assume'] = true; $out = $hook->render_tab(11, 10, $defer); ck(count($out) === 4 && $out[0]->text === '_FILEDUMP' && $out[2] === 70 && $out[3] === 'menu/cms/filedump', 'tab tuple'); ck(($out[1] === null) === $defer, 'AJAX defer'); if (!$defer) { ck($out[1]->text === 'CNS_MEMBER_PROFILE_FILEDUMP' && $out[1]->params['MEMBER_ID'] === '11', 'owner template parameter'); } }); }
foreach (array('other', 'guest', 'schema', 'installed') as $case) {
    test_case($case, function () use ($case, $hook) {
        reset_filedumps();
        if ($case === 'guest') { $GLOBALS['viewer'] = 1; }
        if (($case === 'schema') || ($case === 'installed')) { $GLOBALS[$case] = false; }
        $owner = ($case === 'other') ? 11 : 10;
        ck(!$hook->is_active($owner, get_member()), 'inactive tab');
        ck((new Hook_members_filedump())->run($owner) === array(), 'no member link');
        ck(strpos(render_files_fixture(array('member_id' => strval($owner))), '<a ') === false, 'no listing');
        ck(empty($GLOBALS['queries']) && empty($GLOBALS['lookups']), 'no metadata or username work');
    });
}
reset_filedumps();
$GLOBALS['page_access'] = false;
ck((new Hook_members_filedump())->run(10) === array(), 'page access');
test_case('stable ID and reviewed legacy paths', function () use ($hook, $fixture) {
    reset_filedumps();
    $GLOBALS['SITE_INFO'] = array('member_filedumps_id_root' => 'profiles');
    mkdir($fixture . '/uploads/filedump/profiles/10/sub', 0700, true);
    file_put_contents($fixture . '/uploads/filedump/profiles/10/sub/file10.txt', 'owned');
    foreach (array('Owner', 'Renamed') as $name) {
        $GLOBALS['username'] = $name;
        $html = render_files_fixture(array());
        ck(strpos($html, '/profiles/10/sub/file10.txt') !== false, 'numeric URL');
        ck(end($GLOBALS['queries']) === array('name' => 'file10.txt', 'path' => '/profiles/10/sub/'), 'numeric metadata');
        ck($hook->render_tab(10, 10)[1]->params['FOLDER'] === 'profiles/10', 'profile folder');
        ck((new Hook_members_filedump())->run(10)[0][2]->params['params']['place'] === '/profiles/10/', 'library folder');
    }
    $GLOBALS['SITE_INFO']['member_filedumps_legacy_folders'] = array(10 => 'Jane Doe');
    ck($hook::folder_for(10, 10) === 'Jane Doe', 'explicit legacy path');
    $GLOBALS['username'] = 'Jane Doe';
    ck($hook::folder_for(11, 11) === 'profiles/11', 'reused username');
    $GLOBALS['username'] = null;
    ck($hook::folder_for(10, 10) === null, 'missing owner');
    $GLOBALS['username'] = 'Owner';
    foreach (array(array(10 => 'Owner', 11 => 'owner'), array(10 => 'profiles'), array(10 => 'one/two'), array(10 => ''), 'invalid') as $bad) {
        $GLOBALS['SITE_INFO']['member_filedumps_legacy_folders'] = $bad;
        ck($hook::folder_for(10, 10) === null, 'invalid assignment');
    }
    foreach (array(null, false, '', '.', 'a/b', 'a b') as $bad) {
        $GLOBALS['SITE_INFO'] = array('member_filedumps_id_root' => $bad);
        ck($hook::folder_for(10, 10) === null, 'invalid namespace');
    }
    $GLOBALS['SITE_INFO'] = array();
    ck($hook::folder_for(10, 10) === 'Owner', 'default preserved');
});
$template = file_get_contents($root . '/themes/default/templates_custom/CNS_MEMBER_PROFILE_FILEDUMP.tpl'); ck(strpos($template, '{FOLDER&}') !== false && strpos($template, '{$BLOCK,block=myfiles,member_id={MEMBER_ID}}') !== false && strpos($template, '{$HAS_ACTUAL_PAGE_ACCESS,filedump}') !== false, 'static template contract');
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'failures' => $failures, 'fixture_root' => $fixture, 'limits' => 'Actual addon hooks/miniblock and addon directory enumeration with native owned filesystem reads/filesize. Forum/DB/language/URL routing/Tempcode/privileges/file-ignore/formatting services are fixtures. Static template only. No live member files, real SQL/uploads/download routes/authorization/symlink containment/Tempcode/install/FPM/browser/security acceptance. Owned temporary fixtures are left for the disposable test environment to reclaim.'), JSON_UNESCAPED_UNICODE) . "\n";
exit($failures ? 1 : 0);
