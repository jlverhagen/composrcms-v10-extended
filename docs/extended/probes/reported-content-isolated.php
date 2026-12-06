<?php
/** Exact addon source; all application/UI/database/post effects are captured in memory. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; try { $f(); } catch (Throwable $e) { $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
class StopFixture extends Exception {}
class Tempcode {
    public $text; public $name; public $params;
    public function __construct($s = '', $n = '', $p = array()) { $this->text = $s; $this->name = $n; $this->params = $p; }
    public function attach($s) { $this->text .= $s instanceof self ? $s->evaluate() : $s; }
    public function evaluate() { return $this->text; }
}
class DatabaseFixture {
    public $kind; public $calls = array(); public $duplicate = null; public $topic = null; public $count = 1;
    public function __construct($kind) { $this->kind = $kind; }
    public function get_table_prefix() { return 'fixture_'; }
    public function create_table($t, $m) { $this->calls[] = array('create', $t, $m); }
    public function create_index($t, $n, $m) { $this->calls[] = array('index', $t, $n, $m); }
    public function alter_table_field(...$args) { $this->calls[] = array('alter', $args); }
    public function drop_table_if_exists($t) { $this->calls[] = array('drop', $t); }
    public function query_select_value_if_there($t, $field, $where) { $this->calls[] = array('optional', $t, $field, $where); return $this->kind === 'site' ? $this->duplicate : $this->topic; }
    public function query_select_value($t, $field, $where) { $this->calls[] = array('count', $t, $field, $where); return $this->count; }
    public function query_insert($t, $map) { $this->calls[] = array('insert', $t, $map); }
    public function query_update($t, $map, $where) { $this->calls[] = array('update', $t, $map, $where); }
}
class ForumFixture {
    public $forum = 12;
    public function forum_id_from_name($n) { ck($n === 'Reports', 'forum config name'); return $this->forum; }
    public function get_username($id) { return $id === 99 ? null : 'User ' . $id; }
}
function cms_version_number() { return 10.0; }
function require_code($s) { $GLOBALS['effects']['requires'][] = $s; }
function require_lang($s) { $GLOBALS['effects']['langs'][] = $s; }
function get_forum_type() { return $GLOBALS['forum_type']; }
function get_member() { return $GLOBALS['member']; }
function is_guest($m = null) { return ($m ?? get_member()) === 0; }
function get_session_id() { return 'owned-fixture-session'; }
function get_option($s) { return $s === 'reported_posts_forum' ? 'Reports' : $GLOBALS['threshold']; }
function get_param_string($s, $default = false, $allow = false) { return $GLOBALS['params'][$s] ?? $default; }
function post_param_string($s, $default = false, $allow = false) { return $GLOBALS['post'][$s] ?? $default; }
function post_param_integer($s, $default = false) { return $GLOBALS['post'][$s] ?? $default; }
function do_lang($key, ...$args) { return $key . (count($args) ? ':' . implode('|', $args) : ''); }
function do_lang_tempcode($key, ...$args) { return new Tempcode(do_lang($key, ...$args)); }
function warn_exit($s) { throw new StopFixture($s instanceof Tempcode ? $s->evaluate() : $s); }
function get_screen_title($s) { return new Tempcode('title:' . $s); }
function i_solemnly_declare($v) { $GLOBALS['effects']['declarations'][] = $v; }
function attach_to_screen_header($s) { $GLOBALS['effects']['headers'][] = $s; }
function content_get_details($type, $id) { ck($type === 'news' && $id === '17', 'content request identity'); return $GLOBALS['details']; }
function escape_html($s) { return htmlspecialchars($s, ENT_QUOTES); }
function integer_format($i) { return (string)$i; }
function paragraph($s) { return new Tempcode('<p>' . ($s instanceof Tempcode ? $s->evaluate() : $s) . '</p>'); }
function build_keep_form_fields($s, $hidden) { return new Tempcode('hidden'); }
function url_default_parameters__enable() { $GLOBALS['effects']['url_defaults'][] = 'enable'; }
function url_default_parameters__disable() { $GLOBALS['effects']['url_defaults'][] = 'disable'; }
function cns_forum_allows_anonymous_posts($id) { ck($id === 12, 'forum anonymity ID'); return $GLOBALS['allows_anonymous']; }
function form_input_various_ticks($opts, $s) { $GLOBALS['effects']['ticks'][] = $opts; return new Tempcode(count($opts) ? 'anonymous-toggle' : 'no-toggle'); }
function addon_installed($s) { return in_array($s, $GLOBALS['addons'], true); }
function use_captcha() { return $GLOBALS['captcha_used']; }
function enforce_captcha() { $GLOBALS['effects']['captcha_enforced'][] = true; if (!$GLOBALS['captcha_valid']) { throw new StopFixture('captcha'); } }
function form_input_captcha() { $GLOBALS['effects']['captcha_form'][] = true; return new Tempcode('captcha'); }
function captcha_ajax_check() { return 'fixture-captcha-js'; }
function get_module_zone($s) { return 'site'; }
function get_self_url(...$args) { return 'https://fixture.invalid/self'; }
function has_actual_page_access($m, $p) { return true; }
function build_url($params, $zone, ...$args) { return new Tempcode('https://fixture.invalid/' . $zone . '?' . http_build_query($params)); }
function make_string_tempcode($s) { return new Tempcode($s); }
function mixed() { return null; }
function do_template($name, $params) { $GLOBALS['effects']['templates'][] = array($name, $params); return new Tempcode('template:' . $name, $name, $params); }
function get_posting_form(...$args) { $GLOBALS['effects']['posting_form'][] = $args; return new Tempcode('posting-form'); }
function cns_make_topic(...$args) { $GLOBALS['effects']['topics'][] = $args; return 81; }
function cns_make_post(...$args) { $GLOBALS['effects']['posts'][] = $args; return 91; }
function decache($s) { $GLOBALS['effects']['decache'][] = $s; }
function redirect_screen($title, $url, $message) { $GLOBALS['effects']['redirect'][] = array($title, $url, $message); return new Tempcode('redirect'); }
define('I_UNDERSTAND_SQL_INJECTION', 1); define('I_UNDERSTAND_XSS', 2); define('I_UNDERSTAND_PATH_INJECTION', 4);
// Extract the actual Core composite-ID helper by tokens; its complete body is unchanged.
function load_core_function($path, $name) {
    $tokens = token_get_all(file_get_contents($path)); $n = count($tokens);
    for ($i = 0; $i < $n; ++$i) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) { continue; }
        $j = $i + 1; while (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) { ++$j; }
        if (!is_array($tokens[$j]) || $tokens[$j][1] !== $name) { continue; }
        $code = ''; $depth = 0; $opened = false;
        for ($j = $i; $j < $n; ++$j) {
            $t = $tokens[$j]; $code .= is_array($t) ? $t[1] : $t;
            if ($t === '{') { ++$depth; $opened = true; }
            if ($t === '}') { --$depth; if ($opened && $depth === 0) { eval($code); return; } }
        }
    } throw new RuntimeException('Missing actual Core helper ' . $name);
}
load_core_function($root . '/sources/content.php', 'get_content_where_for_str_id');
require $root . '/sources_custom/hooks/systems/addon_registry/reported_content.php';
require $root . '/sources_custom/hooks/systems/config/reported_times.php';
require $root . '/site/pages/modules_custom/report_content.php';
function reset_fixture() {
    $GLOBALS['SITE_DB'] = new DatabaseFixture('site'); $GLOBALS['FORUM_DB'] = new DatabaseFixture('forum'); $GLOBALS['FORUM_DRIVER'] = new ForumFixture();
    $GLOBALS['effects'] = array_fill_keys(array('requires', 'langs', 'headers', 'declarations', 'url_defaults', 'ticks', 'captcha_form', 'captcha_enforced', 'templates', 'posting_form', 'topics', 'posts', 'decache', 'redirect'), array());
    $GLOBALS['params'] = array('type' => 'browse', 'url' => 'https://fixture.invalid/content/17', 'content_type' => 'news', 'content_id' => '17');
    $GLOBALS['post'] = array('content_type' => 'news', 'content_id' => '17', 'post' => 'Synthetic report only', 'url' => '', 'anonymous' => 0);
    $GLOBALS['forum_type'] = 'cns'; $GLOBALS['member'] = 7; $GLOBALS['threshold'] = '3'; $GLOBALS['addons'] = array(); $GLOBALS['allows_anonymous'] = false; $GLOBALS['captcha_used'] = false; $GLOBALS['captcha_valid'] = true;
    $info = array('table' => 'news', 'validated_field' => 'validated', 'id_field' => 'id', 'id_field_numeric' => true);
    $GLOBALS['details'] = array('Fixture <title>', 42, $info, array('id' => 17), new Tempcode('https://fixture.invalid/content/17'), null);
}
function module_fixture() { $m = new Module_report_content(); $m->title = get_screen_title('REPORT_CONTENT'); return $m; }
function writes($db) { return array_values(array_filter($db->calls, function ($c) { return in_array($c[0], array('insert', 'update'), true); })); }
function expect_stop($code, $f) { try { $f(); throw new RuntimeException('Expected controlled ' . $code); } catch (StopFixture $e) { ck($e->getMessage() === $code, 'controlled response ' . $code); } }
tc('registry/config/language/template contracts', function () use ($root) {
    $r = new Hook_addon_registry_reported_content(); ck(count($r->get_file_list()) === 5 && count(array_unique($r->get_file_list())) === 5, 'five unique payloads');
    foreach ($r->get_file_list() as $p) { ck(is_file($root . '/' . $p), 'payload exists'); }
    ck($r->get_dependencies() === array('requires' => array('cns_reported_posts'), 'recommends' => array(), 'conflicts_with' => array()), 'reporting dependency');
    ck($r->get_version() === 10.0 && $r->get_chmod_array() === array() && $r->get_chmod_array(true) === array() && $r->get_copyright_attribution() === array() && $r->get_applicable_tutorials() === array(), 'registry metadata arrays');
    foreach (array('get_author', 'get_category', 'get_description', 'get_licence', 'get_default_icon') as $method) { ck(is_string($r->$method()) && $r->$method() !== '', 'registry text'); }
    $c = new Hook_config_reported_times(); $d = $c->get_details(); ck($c->get_default() === '3' && $d['type'] === 'integer' && $d['required'] === true && $d['addon'] === 'reported_content', 'config');
    $lang = parse_ini_file($root . '/lang_custom/EN/report_content.ini', true, INI_SCANNER_RAW); ck(isset($lang['strings']['ALREADY_REPORTED_CONTENT']), 'native language structure');
    $t = file_get_contents($root . '/themes/default/templates_custom/REPORTED_CONTENT_FCOMCODE.tpl');
    foreach (array('{CONTENT_TITLE#}', '{URL@}', '{MEMBER}', 'cns:PUT_YOUR_REPORT_BELOW') as $token) { ck(strpos($t, $token) !== false, 'static template marker'); }
    ck(strpos($r->get_description(), '_SEARCH:report_content:content_type=news') !== false, 'manual integration description');
});
foreach (array(null, 1, 2, 3, 4) as $from) { tc('schema version ' . json_encode($from), function () use ($from) {
    reset_fixture(); $m = module_fixture(); ck($m->info()['version'] === 3 && $m->info()['locked'] === false && $m->get_entry_points() === array(), 'module metadata'); $m->install($from); $calls = $GLOBALS['SITE_DB']->calls;
    if ($from === null) { ck(count($calls) === 2 && $calls[0][0] === 'create' && $calls[0][1] === 'reported_content' && $calls[0][2] === array('r_session_id' => '*ID_TEXT', 'r_content_type' => '*ID_TEXT', 'r_content_id' => '*ID_TEXT', 'r_counts' => 'BINARY'), 'fresh schema captured'); ck($calls[1] === array('index', 'reported_content', 'reported_already', array('r_content_type', 'r_content_id')), 'schema index'); }
    elseif ($from < 3) { ck($calls === array(array('alter', array('reported_content', 'r_session_id', 'ID_TEXT'))), 'legacy upgrade'); }
    else { ck($calls === array(), 'current upgrade no schema changes'); }
    $m->uninstall(); ck(end($GLOBALS['SITE_DB']->calls) === array('drop', 'reported_content'), 'uninstall capture only');
}); }
foreach (array('browse', 'actual', 'unknown') as $type) { tc('pre_run and routing ' . $type, function () use ($type) {
    reset_fixture(); $GLOBALS['params']['type'] = $type; $m = new Module_report_content(); ck($m->pre_run() === null, 'prerun result'); ck($GLOBALS['effects']['declarations'] === array(7) && count($GLOBALS['effects']['headers']) === 1 && $GLOBALS['effects']['langs'] === array('report_content'), 'prerun metadata');
    if ($type !== 'unknown') { ck($m->title instanceof Tempcode, 'title declared'); } else { ck($m->run()->evaluate() === '', 'unknown route empty'); }
}); }
foreach (array(0, 7) as $member) { foreach (array(null, 0, 42, 99) as $poster) { foreach (array(0, 1, 2) as $captcha) { foreach (array(false, true) as $points) { foreach (array(false, true) as $anon) { foreach (array('', 'Fixture <title>') as $title) {
    tc('form ' . json_encode(array($member, $poster, $captcha, $points, $anon, $title)), function () use ($member, $poster, $captcha, $points, $anon, $title) {
        reset_fixture(); $GLOBALS['member'] = $member; $GLOBALS['details'][1] = $poster; $GLOBALS['details'][0] = $title; $GLOBALS['allows_anonymous'] = $anon; $GLOBALS['captcha_used'] = $captcha === 2;
        if ($captcha) { $GLOBALS['addons'][] = 'captcha'; } if ($points) { $GLOBALS['addons'][] = 'points'; }
        $m = module_fixture(); $out = $m->run(); ck($out->name === 'POSTING_SCREEN', 'form route output');
        $params = $GLOBALS['effects']['templates'][0][1]; $known = $poster === 42;
        ck($params['MEMBER'] === ($known ? '{{User 42}}' : 'UNKNOWN') && $params['POSTER'] === ($known ? 'User 42' : 'UNKNOWN'), 'defined author fallback');
        ck($params['CONTENT_TITLE'] === ($title === '' ? 'news #17' : $title), 'title/fallback');
        ck(count($GLOBALS['effects']['captcha_form']) === ($captcha === 2 ? 1 : 0), 'captcha form gate');
        ck(count($GLOBALS['effects']['ticks']) === ($member === 0 ? 0 : 1), 'member ticks');
        if ($member !== 0) { ck(count($GLOBALS['effects']['ticks'][0]) === ($anon ? 1 : 0), 'forum anonymous checkbox'); }
        ck($GLOBALS['effects']['url_defaults'] === array('enable', 'disable'), 'URL scope balanced');
        ck(writes($GLOBALS['SITE_DB']) === array() && $GLOBALS['effects']['posts'] === array(), 'form no writes');
        $f = $GLOBALS['effects']['posting_form'][0]; ck(count($f) === 15 && $f[2] === 'template:REPORTED_CONTENT_FCOMCODE' && $f[12] === true && $f[13] === false && $f[14] === true, 'posting form call shape');
        ck((strpos($out->params['TEXT']->evaluate(), 'NOT_LOGGED_IN_NO_CREDIT') !== false) === ($points && $member === 0), 'guest points advice');
    });
} } } } } }
foreach (array('form', 'actualiser') as $method) {
    foreach (array('external', 'no_database', 'no_forum', 'missing_content', 'duplicate_zero', 'duplicate_one') as $mode) { tc('guard ' . $method . ' ' . $mode, function () use ($method, $mode) {
        reset_fixture(); $site = $GLOBALS['SITE_DB']; $forum = $GLOBALS['FORUM_DB'];
        if ($mode === 'external') { $GLOBALS['forum_type'] = 'none'; }
        if ($mode === 'no_database') { unset($GLOBALS['FORUM_DB']); }
        if ($mode === 'no_forum') { $GLOBALS['FORUM_DRIVER']->forum = null; }
        if ($mode === 'missing_content') { $GLOBALS['details'] = array(null, null, null, null, null, null); $site->count = 3; }
        if (strpos($mode, 'duplicate') === 0) { $site->duplicate = $mode === 'duplicate_zero' ? 0 : 1; }
        $expected = strpos($mode, 'duplicate') === 0 ? 'ALREADY_REPORTED_CONTENT' : ($mode === 'missing_content' ? 'MISSING_RESOURCE' : 'cns:NO_REPORTED_POST_FORUM');
        expect_stop($expected, function () use ($method) { module_fixture()->$method(); });
        ck(writes($site) === array() && writes($forum) === array() && $GLOBALS['effects']['posts'] === array() && $GLOBALS['effects']['topics'] === array(), 'guard before effects');
    }); }
}
foreach (array('news', 'f_posts', '(SELECT fixture)') as $table) { foreach (array(null, 'validated') as $validated) { foreach (array(2, 3, 5) as $count) { foreach (array(null, 71) as $topic) { foreach (array(0, 1) as $anon) {
    tc('actualiser ' . json_encode(array($table, $validated, $count, $topic, $anon)), function () use ($table, $validated, $count, $topic, $anon) {
        reset_fixture(); $GLOBALS['params']['type'] = 'actual'; $GLOBALS['SITE_DB']->count = $count; $GLOBALS['FORUM_DB']->topic = $topic; $GLOBALS['post']['anonymous'] = $anon;
        $GLOBALS['details'][2]['table'] = $table; $GLOBALS['details'][2]['validated_field'] = $validated;
        $out = module_fixture()->run(); ck($out->evaluate() === 'redirect', 'actual route output');
        ck(count($GLOBALS['effects']['topics']) === ($topic === null ? 1 : 0), 'new/existing topic');
        $p = $GLOBALS['effects']['posts'][0]; ck(count($p) === 22 && $p[0] === ($topic ?? 81) && $p[4] === ($topic === null) && $p[14] === false && $p[16] === 12 && $p[21] === ($anon === 1), 'current post call captured, permission bypass NOT accepted');
        if ($topic === null) { ck($GLOBALS['effects']['topics'][0][10] === false, 'current topic permission bypass captured only'); }
        $sw = writes($GLOBALS['SITE_DB']); $fw = writes($GLOBALS['FORUM_DB']);
        ck($sw[0] === array('insert', 'reported_content', array('r_session_id' => 'owned-fixture-session', 'r_content_type' => 'news', 'r_content_id' => '17', 'r_counts' => 1)), 'report row captured');
        $unvalidate = $count >= 3 && $validated !== null && $table !== '(SELECT fixture)';
        ck(count($fw) === ($unvalidate && $table === 'f_posts' ? 1 : 0), 'forum database update path');
        ck(count($sw) === 1 + ($count >= 3 ? 1 : 0) + ($unvalidate && $table === 'news' ? 1 : 0), 'site update count');
        if ($unvalidate) { $updates = $table === 'f_posts' ? $fw : array_values(array_filter($sw, function ($c) { return $c[0] === 'update' && $c[1] === 'news'; })); ck($updates[0] === array('update', $table, array('validated' => 0), array('id' => 17)), 'actual Core ID mapping/captured unvalidation'); }
        if ($count >= 3) { ck(end($sw) === array('update', 'reported_content', array('r_counts' => 0), array('r_content_type' => 'news', 'r_content_id' => '17')), 'count reset captured'); }
        ck($GLOBALS['effects']['decache'] === array('main_staff_checklist') && $GLOBALS['effects']['redirect'][0][1]->evaluate() === 'https://fixture.invalid/content/17', 'cache/redirect capture');
    });
} } } } }
foreach (array(false, true) as $valid) { tc('actualiser captcha ' . (int)$valid, function () use ($valid) {
    reset_fixture(); $GLOBALS['addons'] = array('captcha'); $GLOBALS['captcha_valid'] = $valid;
    if ($valid) { module_fixture()->actualiser(); ck(count($GLOBALS['effects']['posts']) === 1, 'valid captcha capture'); }
    else { expect_stop('captcha', function () { module_fixture()->actualiser(); }); ck($GLOBALS['SITE_DB']->calls === array() && $GLOBALS['effects']['posts'] === array(), 'captcha before report'); }
    ck($GLOBALS['effects']['captcha_enforced'] === array(true), 'captcha service invoked');
}); }
tc('posted redirect override preserved', function () { reset_fixture(); $GLOBALS['post']['url'] = 'https://fixture.invalid/override'; module_fixture()->actualiser(); ck($GLOBALS['effects']['redirect'][0][1]->evaluate() === $GLOBALS['post']['url'], 'override captured, URL safety not accepted'); });
tc('actual Core composite ID mapping', function () { ck(get_content_where_for_str_id('part:9', array('id_field' => array('id', 'zone'), 'id_field_numeric' => false)) === array('id' => '9', 'zone' => 'part'), 'Core reverse composite contract'); });
echo json_encode(array('php' => PHP_VERSION, 'assertions' => $checks, 'cases' => $cases, 'failures' => $failures, 'limits' => 'Actual addon code and extracted Core composite ID helper, all DB/forum/content-detail/translation/URL/Tempcode/form/post/CAPTCHA/cache services captured. Template/language contracts static/native INI only. No real SQL/reports/posts/unvalidation/install/uninstall/loader/CMS/FPM/browser/moderation authorization/privacy/security or full content lifecycle acceptance. Known permission bypass/title matching/session threshold/database guess preserved; #202.'), JSON_PRETTY_PRINT) . "\n";
exit(count($failures) === 0 ? 0 : 1);
