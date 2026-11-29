<?php
/** CLI-only PHP compatibility regression with synthetic files and in-memory effects. */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
$root = $argv[1] ?? dirname(__DIR__, 3);
$mode = $argv[2] ?? 'fixed';
$checks = 0; $observed = array();
function check($ok, $name) { global $checks; if (!$ok) { throw new RuntimeException($name); } $checks++; }
function cms_version_number() { return 10.0; }
function require_lang($name) {}
function require_code($name) {}
function get_file_base() { return $GLOBALS['fixture_dir']; }
function user_lang() { return 'EN'; }
function get_value($name) { return $GLOBALS['fixture']['last']; }
function set_value($name, $value) { $GLOBALS['fixture']['saved'][] = array($name, $value); }
function get_option($name, $allow_missing = false) { return $GLOBALS['fixture']['points']; }
function addon_installed($name) { return $GLOBALS['fixture']['unvalidated']; }
function db_string_equal_to($name, $value) { return $name . "=''"; }
function db_function($name) { return 'RAND()'; }
function db_encode_like($text) { return $text; }
function get_site_name() { return 'Fixture site'; }
function do_lang($key, ...$args) { $GLOBALS['fixture']['language'][$key] = $args; return $key; }
function do_lang_tempcode($key) { return $key; }
function get_comcode_zone($name, $prefer, $default) { return $default; }
function cns_make_topic(...$args) { $GLOBALS['fixture']['topics'][] = $args; return 100; }
function cns_make_post(...$args) { $GLOBALS['fixture']['posts'][] = $args; return 101; }
function send_pt_notification(...$args) { $GLOBALS['fixture']['notifications'][] = $args; }
function get_mass_import_mode() { return $GLOBALS['fixture']['import']; }
function load_user_stuff() { $GLOBALS['fixture']['loaded']++; }
function get_member() { return 42; }
function post_param_string($name, $default = '') { return $GLOBALS['fixture']['reply']; }
function get_translated_text($id, $db) { return $GLOBALS['fixture']['first_text']; }
function system_gift_transfer(...$args) { $GLOBALS['fixture']['awards'][] = $args; }
class BantrFixtureDatabase {
    public function get_table_prefix() { return 'fixture_'; }
    public function translate_field_ref($field) { return $field; }
    public function query($sql, ...$args) {
        $GLOBALS['fixture']['sql'][] = $sql;
        return strpos($sql, 'f_members') !== false ? $GLOBALS['fixture']['members'] : $GLOBALS['fixture']['gifts'];
    }
    public function query_select($table, $fields, $where, ...$args) {
        $GLOBALS['fixture']['selects'][] = array($table, $where);
        if ($table === 'f_topics') { return $GLOBALS['fixture']['topic_rows']; }
        return isset($where['id']) ? $GLOBALS['fixture']['posted_rows'] : $GLOBALS['fixture']['first_rows'];
    }
}
class BantrFixtureForum {
    public function get_guest_id() { return 1; }
    public function get_username($id, $display = false) { return 'Fixture member ' . strval($id); }
    public function forum_layer_initialise() { $GLOBALS['fixture']['initialized']++; }
}
function reset_fixture($extra = array()) {
    $GLOBALS['fixture'] = $extra + array('last' => 0, 'points' => '10', 'unvalidated' => false, 'members' => array(array('id' => 41), array('id' => 42)), 'saved' => array(), 'topics' => array(), 'posts' => array(), 'notifications' => array(), 'language' => array(), 'import' => false, 'reply' => 'This is the friendly response', 'first_text' => 'Introduction [b]Fixture question[/b] details', 'posted_rows' => array(array('p_topic_id' => 100)), 'first_rows' => array(array('p_post' => 1)), 'topic_rows' => array(array('t_pt_to' => 42)), 'gifts' => array(), 'awards' => array(), 'sql' => array(), 'selects' => array(), 'loaded' => 0, 'initialized' => 0);
    $GLOBALS['FORUM_DB'] = new BantrFixtureDatabase();
    $GLOBALS['FORUM_DRIVER'] = new BantrFixtureForum();
    $GLOBALS['IN_MINIKERNEL_VERSION'] = false; $GLOBALS['BOOTSTRAPPING'] = false;
    $GLOBALS['FORCE_INVISIBLE_GUEST'] = true; $GLOBALS['MEMBER_CACHED'] = 123;
    file_put_contents(get_file_base() . '/text_custom/EN/insults.txt', "Fixture question=This is the friendly response\n");
}
function boundary($name, $run, $expected_class, $message_part) {
    global $mode, $observed;
    $error = null;
    try { $run(); } catch (Throwable $e) { $error = $e; }
    if ($mode === 'baseline') {
        check($error !== null && is_a($error, $expected_class) && strpos($error->getMessage(), $message_part) !== false, $name . ' reproduces expected diagnostic');
        $observed[$name] = get_class($error) . ': ' . $error->getMessage();
    } else {
        if ($error !== null) { throw $error; }
        check(true, $name . ' handled without diagnostics');
    }
}
$token = tempnam(sys_get_temp_dir(), 'bantr-fixture-'); unlink($token); mkdir($token, 0700); mkdir($token . '/text_custom', 0700); mkdir($token . '/text_custom/EN', 0700); $GLOBALS['fixture_dir'] = $token;
try {
    foreach (array('sources_custom/hooks/systems/addon_registry/bantr.php', 'sources_custom/hooks/systems/cron/insults.php', 'sources_custom/hooks/systems/upon_query/insults.php', 'sources_custom/hooks/systems/config/insult_points.php', 'sources_custom/hooks/systems/page_groupings/insults.php') as $file) { require $root . '/' . $file; }
    reset_fixture();
    $r = new Hook_addon_registry_bantr();
    check(count($r->get_file_list()) === 10, 'ten payload files');
    check($r->get_dependencies()['requires'] === array('Cron', 'Conversr', 'points'), 'dependencies');
    check($r->get_version() === 10.0 && $r->get_chmod_array() === array(), 'registry version and permissions');
    foreach (array('get_category', 'get_author', 'get_licence', 'get_description', 'get_default_icon') as $method) { check(is_string($r->$method()) && $r->$method() !== '', 'registry text metadata'); }
    $config = new Hook_config_insult_points(); check($config->get_default() === '10' && $config->get_details()['required'] === true, 'configuration metadata');
    $nav = new Hook_page_groupings_insults(); $links = $nav->run(); check($links[0][0] === 'setup' && $links[0][2][2] === 'adminzone', 'navigation hook');
    $cron = new Hook_cron_insults();
    reset_fixture(array('last' => time())); $cron->run(); check($GLOBALS['fixture']['saved'] === array() && $GLOBALS['fixture']['topics'] === array(), 'daily throttle');
    foreach (array(null, array(), array(array('id' => 41)), array(array('id' => 0), array('id' => 42))) as $members) {
        reset_fixture(array('members' => $members)); $cron->run();
        check(count($GLOBALS['fixture']['saved']) === 1 && $GLOBALS['fixture']['topics'] === array(), 'insufficient selected members');
    }
    reset_fixture(); unlink($token . '/text_custom/EN/insults.txt'); $cron->run(); check($GLOBALS['fixture']['topics'] === array(), 'missing text file');
    reset_fixture(); file_put_contents($token . '/text_custom/EN/insults.txt', '');
    boundary('empty-text-file', function () use ($cron) { $cron->run(); }, 'ValueError', 'array_rand');
    if ($mode === 'fixed') { check($GLOBALS['fixture']['topics'] === array() && $GLOBALS['fixture']['notifications'] === array(), 'empty file produces no topic or notification'); }
    foreach (array(null, 'not numeric', '25') as $points) {
        reset_fixture(array('points' => $points, 'unvalidated' => true)); $cron->run();
        check(count($GLOBALS['fixture']['topics']) === 1 && count($GLOBALS['fixture']['posts']) === 1 && count($GLOBALS['fixture']['notifications']) === 1, 'captured creation and notification');
        check(strpos($GLOBALS['fixture']['sql'][0], 'm_validated=1') !== false, 'validated member filter');
        $expected = ($points === '25') ? 25 : 10;
        check($GLOBALS['fixture']['language']['INSULT_EXPLANATION'][2][0] === $expected, 'cron configuration fallback');
        check($GLOBALS['fixture']['topics'][0][8] === 42 && $GLOBALS['fixture']['topics'][0][9] === 41, 'topic recipient mapping');
    }
    $hook = new Hook_upon_query_insults(); $query = 'INSERT INTO fixture_f_posts (id) VALUES (5)';
    foreach (array('SELECT * FROM fixture_f_posts', 'INSERT INTO fixture_other VALUES (5)') as $ignored) {
        reset_fixture(); $hook->run_post(null, $ignored, null, null, false, true, 5); check($GLOBALS['fixture']['loaded'] === 0, 'unrelated query ignored');
    }
    reset_fixture(); unset($GLOBALS['FORUM_DB']); $hook->run_post(null, $query, null, null, false, true, 5); check($GLOBALS['fixture']['loaded'] === 0, 'missing database guard');
    foreach (array('IN_MINIKERNEL_VERSION', 'BOOTSTRAPPING') as $flag) {
        reset_fixture(); $GLOBALS[$flag] = true; $hook->run_post(null, $query, null, null, false, true, 5); check($GLOBALS['fixture']['loaded'] === 0, 'bootstrap guard');
    }
    reset_fixture(array('import' => true)); $hook->run_post(null, $query, null, null, false, true, 5); check($GLOBALS['fixture']['loaded'] === 0, 'mass import guard');
    foreach (array(array(), null) as $rows) {
        reset_fixture(array('first_rows' => $rows));
        $name = is_array($rows) ? 'missing-first-row' : 'null-first-query';
        boundary($name, function () use ($hook, $query) { $hook->run_post(null, $query, null, null, false, true, 5); }, 'ErrorException', is_array($rows) ? 'Undefined array key' : 'array offset');
        if ($mode === 'fixed') { check($GLOBALS['fixture']['awards'] === array() && $GLOBALS['fixture']['posts'] === array(), 'missing first post produces no reward or post'); }
    }
    foreach (array(0, '') as $pending) {
        reset_fixture(array('first_rows' => array(array('p_post' => $pending)))); $hook->run_post(null, $query, null, null, false, true, 5); check($GLOBALS['fixture']['awards'] === array(), 'pending first post guarded');
    }
    foreach (array(array('first_text' => 'Ordinary fixture post'), array('reply' => 'Different reply'), array('topic_rows' => array(array('t_pt_to' => 43))), array('gifts' => array(array('id' => 7)))) as $extra) {
        reset_fixture($extra); $hook->run_post(null, $query, null, null, false, true, 5); check($GLOBALS['fixture']['awards'] === array() && $GLOBALS['fixture']['posts'] === array(), 'nonmatching or already-rewarded fixture ignored');
    }
    reset_fixture(); file_put_contents($token . '/text_custom/EN/insults.txt', "Fixture question\n"); $hook->run_post(null, $query, null, null, false, true, 5); check($GLOBALS['fixture']['awards'] === array(), 'malformed mapping skipped');
    foreach (array(null, '0', '25') as $points) {
        reset_fixture(array('points' => $points)); $hook->run_post(null, $query, null, null, false, true, 5);
        check(count($GLOBALS['fixture']['awards']) === 1 && count($GLOBALS['fixture']['posts']) === 1, 'captured correct reply effects');
        check($GLOBALS['fixture']['awards'][0][1] === ($points === '25' ? 25 : 10), 'reply configuration fallback');
        check($GLOBALS['FORCE_INVISIBLE_GUEST'] === false && $GLOBALS['MEMBER_CACHED'] === null, 'existing context initialization');
    }
    echo json_encode(array('php' => PHP_VERSION, 'mode' => $mode, 'checks' => $checks, 'status' => 'pass', 'diagnostics' => $observed, 'scope' => 'direct source with synthetic files and in-memory effects only')), PHP_EOL;
} finally {
    $file = $token . '/text_custom/EN/insults.txt'; if (is_file($file)) { unlink($file); }
    rmdir($token . '/text_custom/EN'); rmdir($token . '/text_custom'); rmdir($token);
}
