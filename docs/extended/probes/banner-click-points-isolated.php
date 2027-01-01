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
check($r->get_version() === 10.01, 'CMS version');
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
const BANNER_CAMPAIGN = 1;
function addon_installed($name) { return true; }
function points_award_locked($member, $operation) { return $operation(); }
function points_award_once($table, $member, $source, $amount, $reason) {
    if (!isset($GLOBALS['fixture']['claims'][$member][$source])) {
        $GLOBALS['fixture']['claims'][$member][$source] = true;
        system_gift_transfer($reason, $amount, $member);
    }
}
$banner = ['name'=>'Fixture Éclair','img_url'=>'img.png','site_url'=>'/fixture','b_direct_code'=>'',
    'validated'=>1,'the_type'=>BANNER_CAMPAIGN,'campaign_remaining'=>1,'expiry_date'=>null];
reset_fixture();
$h->run_post(null, $target, null, null, false, false, null);
check(!$GLOBALS['fixture']['gifts'] && !$GLOBALS['fixture']['loads'], 'generic INSERT is inert');
check($h->click_member() === 42 && !$GLOBALS['FORCE_INVISIBLE_GUEST'], 'member resolved before click');
check($h->click_member() === 42 && $GLOBALS['fixture']['loads'] === 1, 'existing context retained');
$h->reward($banner,42);
$h->reward($banner,42);
check(count($GLOBALS['fixture']['gifts']) === 1, 'one grant after repeat');
$h->reward(['name'=>'another']+$banner,42);
$h->reward($banner,43);
check(count($GLOBALS['fixture']['gifts']) === 3, 'different member and banner eligible');
foreach ([['validated'=>0],['img_url'=>''],['site_url'=>''],['b_direct_code'=>'html'],['img_url'=>'x.SWF?v=1'],['campaign_remaining'=>0],['expiry_date'=>1]] as $change) {
    reset_fixture();
    $h->reward($change+$banner,42);
    check(!$GLOBALS['fixture']['gifts'], 'ineligible banner');
}
foreach (['guest','import'] as $flag) {
    reset_fixture([$flag=>true]);
    $h->reward($banner,42);
    check(!$GLOBALS['fixture']['gifts'], 'guest or import');
}
echo json_encode(['php'=>PHP_VERSION,'checks'=>$checks,'status'=>'pass','scope'=>'synthetic click hook and award adapter']), PHP_EOL;
