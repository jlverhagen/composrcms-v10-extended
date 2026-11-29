<?php
/** Direct-source CLI compatibility checks with in-memory fixtures only. */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
$root = $argv[1] ?? dirname(__DIR__, 3);
$checks = 0;
function check($value, $name) { global $checks; if (!$value) { throw new RuntimeException($name); } $checks++; }
function cms_version_number() { return 10.0; }
function get_table_prefix() { return 'fixture_'; }
function get_mass_import_mode() { return $GLOBALS['fixture']['import']; }
function load_user_stuff() { $GLOBALS['fixture']['loads']++; }
function is_guest() { return $GLOBALS['fixture']['guest']; }
function get_member() { return 42; }
function get_param_string($key, $default = null) { return $GLOBALS['fixture']['dest'] ?? $default; }
function require_code($name) { $GLOBALS['fixture']['includes'][] = $name; }
function system_gift_transfer($reason, $amount, $member) { $GLOBALS['fixture']['gifts'][] = array($reason, $amount, $member); }
class BannerFixtureDatabase {
    public function query_select_value($table, $field, $where) {
        $GLOBALS['fixture']['queries'][] = array($table, $field, $where);
        return $GLOBALS['fixture']['count'];
    }
}
class BannerFixtureForum {
    public function forum_layer_initialise() { $GLOBALS['fixture']['forum_init']++; }
}
class BannerFixtureForumWithoutInitializer {}
function reset_fixture($extra = array()) {
    $GLOBALS['fixture'] = $extra + array('import' => false, 'guest' => false, 'dest' => 'example-banner', 'count' => 0, 'loads' => 0, 'forum_init' => 0, 'gifts' => array(), 'queries' => array(), 'includes' => array());
    $GLOBALS['SITE_DB'] = new BannerFixtureDatabase();
    $GLOBALS['FORUM_DRIVER'] = new BannerFixtureForum();
    $GLOBALS['FORCE_INVISIBLE_GUEST'] = true;
    $GLOBALS['MEMBER_CACHED'] = 123;
}
require $root . '/sources_custom/hooks/systems/addon_registry/banner_click_points.php';
require $root . '/sources_custom/hooks/systems/upon_query/banner_click_points.php';
$r = new Hook_addon_registry_banner_click_points();
check($r->get_file_list() === array('sources_custom/hooks/systems/addon_registry/banner_click_points.php', 'sources_custom/hooks/systems/upon_query/banner_click_points.php'), 'registry payloads');
check($r->get_dependencies()['requires'] === array('banners', 'points'), 'dependencies');
check($r->get_version() === 10.0, 'CMS version');
check($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array(), 'permissions');
check($r->get_applicable_tutorials() === array() && $r->get_copyright_attribution() === array(), 'metadata arrays');
foreach (array('get_category', 'get_author', 'get_licence', 'get_description', 'get_default_icon') as $method) { check(is_string($r->$method()) && $r->$method() !== '', 'metadata string'); }
$h = new Hook_upon_query_banner_click_points();
$target = 'INSERT INTO fixture_banner_clicks (c_member_id) VALUES (42)';
foreach (array('SELECT * FROM fixture_banner_clicks', 'SELECT 1', 'UPDATE fixture_banners SET views_to=1', 'INSERT INTO fixture_other VALUES (1)', 'DELETE FROM fixture_banner_clicks') as $query) {
    reset_fixture();
    check($h->run_post(null, $query, null, null, false, false, null) === null, 'ignored query return');
    check($GLOBALS['fixture']['loads'] === 0 && $GLOBALS['fixture']['queries'] === array() && $GLOBALS['fixture']['gifts'] === array(), 'ignored query has no fixture effects');
    check($GLOBALS['FORCE_INVISIBLE_GUEST'] === true && $GLOBALS['MEMBER_CACHED'] === 123, 'ignored query retains context');
}
reset_fixture(array('import' => true)); $h->run_post(null, $target, null, null, false, true, 1);
check($GLOBALS['fixture']['loads'] === 0 && $GLOBALS['fixture']['gifts'] === array(), 'mass import skip');
reset_fixture(array('guest' => true)); $h->run_post(null, $target, null, null, false, true, 1);
check($GLOBALS['fixture']['loads'] === 1 && $GLOBALS['fixture']['forum_init'] === 1, 'guest context initialized');
check($GLOBALS['fixture']['queries'] === array() && $GLOBALS['fixture']['gifts'] === array(), 'guest gets no fixture reward');
check($GLOBALS['FORCE_INVISIBLE_GUEST'] === false && $GLOBALS['MEMBER_CACHED'] === null, 'existing context reset retained');
foreach (array(0, '0', 1, '1', 2) as $count) {
    reset_fixture(array('count' => $count)); $h->run_post(null, $target, 1, 0, false, true, 1);
    check($GLOBALS['fixture']['queries'] === array(array('banner_clicks', 'COUNT(*)', array('c_member_id' => 42, 'c_banner_id' => 'example-banner'))), 'member query boundary');
    $expected = ($count == 0) ? array(array('Clicking a banner', 1, 42)) : array();
    check($GLOBALS['fixture']['gifts'] === $expected, 'existing count decision retained');
    check($GLOBALS['fixture']['loads'] === 1 && $GLOBALS['fixture']['forum_init'] === 1, 'member context initialization');
}
reset_fixture(); $GLOBALS['FORUM_DRIVER'] = new BannerFixtureForumWithoutInitializer();
$h->run_post(null, $target, null, null, false, false, null);
check($GLOBALS['fixture']['forum_init'] === 0 && count($GLOBALS['fixture']['gifts']) === 1, 'optional initializer absent');
reset_fixture(); unset($GLOBALS['fixture']['dest']); $h->run_post(null, $target, null, null, false, false, null);
check($GLOBALS['fixture']['queries'][0][2]['c_banner_id'] === '', 'destination default');
reset_fixture(array('dest' => 'Fixture Éclair')); $h->run_post(null, $target, null, null, false, false, null);
check($GLOBALS['fixture']['queries'][0][2]['c_banner_id'] === 'Fixture Éclair', 'Unicode destination forwarded');
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'status' => 'pass', 'scope' => 'direct source and in-memory adapters; no banner requests or real points')), PHP_EOL;
