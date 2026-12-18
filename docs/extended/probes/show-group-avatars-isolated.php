<?php
/** Actual registry/miniblock and selected Core helpers; all application/DB/forum/hook services are captured. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; try { $f(); } catch (Throwable $e) { $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
class Tempcode {
    public $text;
    public function __construct($s = '') { $this->text = $s; }
    public function evaluate() { return $this->text; }
    public function evaluate_echo() { echo $this->text; }
}
class DatabaseFixture {
    public $calls = array(); public $rows = array(); public $group = 9;
    public function translate_field_ref($f) { ck($f === 'g_name', 'translated group field'); return 'translated_g_name'; }
    public $hidden = 0;
    public function query_select($table, $fields, $where, $order, $limit) {
        ck($table === 'f_groups' && $fields === array('id', 'g_hidden') && $limit === (isset($where['id']) ? 1 : 2), 'bounded group lookup');
        $this->calls[] = array('group', $where);
        if ($this->group === 'duplicate') return [['id'=>7,'g_hidden'=>0],['id'=>8,'g_hidden'=>1]];
        return is_null($this->group) ? array() : array(array('id' => $where['id'] ?? $this->group, 'g_hidden' => $this->hidden));
    }
    public function get_table_prefix() { return 'fixture_'; }
    public function query($sql, $max = null) { $this->calls[] = array('sql', $sql, $max); return $this->rows; }
}
function get_member() { return 17; }
function get_module_zone($page) { return 'site'; }
function has_actual_page_access($viewer, $page, $zone) { return $page === 'members' && $GLOBALS['page_access']; }
function has_privilege($viewer, $key) { return $GLOBALS['privileges'][$key]; }
class ForumFixture {
    public $groups = array();
    public function get_members_groups($viewer) { return $this->groups; }
    public $calls = array(); public $username = 'User <One> & "Two"';
    public function member_profile_url($id) { $this->calls[] = array('url', $id); return 'https://fixture.invalid/member?id=' . $id . '&source=avatar'; }
    public function get_username($id) { $this->calls[] = array('name', $id); return $this->username; }
}
function cms_version_number() { return 10.0; }
function get_forum_type() { return $GLOBALS['forum_type']; }
function i_solemnly_declare($v) { ck($v === 7, 'declared contract'); }
function db_function($name) { ck($name === 'RAND', 'database random function adapter'); return 'FIXTURE_RANDOM()'; }
function db_string_equal_to($key, $value) { ck($key === 'm_validated_email_confirm_code' && $value === '', 'email confirmation predicate'); return $key . "=''"; }
function addon_installed($name) { ck($name === 'unvalidated', 'optional member validation addon'); return $GLOBALS['unvalidated']; }
function paragraph($s, $id, $class) { ck($id === '' && $class === 'nothing_here', 'missing group presentation'); return new Tempcode('paragraph:' . $s->evaluate()); }
function do_lang_tempcode($name) { return new Tempcode($name); }
function require_javascript($name) { $GLOBALS['effects']['requires'][] = 'js:' . $name; }
function require_css($name) { $GLOBALS['effects']['requires'][] = 'css:' . $name; }
function require_code($name) { $GLOBALS['effects']['requires'][] = $name; }
function find_all_hooks($module, $type) { ck($module === 'modules' && $type === 'topicview', 'hook discovery'); return $GLOBALS['hooks']; }
function filter_naughty_harsh($name) { ck(preg_match('/^[a-z]+$/D', $name) === 1, 'only named safe hook fixtures'); return $name; }
function object_factory($name, $allow_failure) { ck($allow_failure === true, 'optional hook factory'); $GLOBALS['effects']['factories'][] = $name; return $name === 'Hook_topicview_missing' ? null : new stdClass(); }
function get_custom_base_url() { return 'https://fixture.invalid/base'; }
function get_charset() { return 'UTF-8'; }
function render_member_box($id, $preview, $hooks, $objects, $show_avatar) { $GLOBALS['effects']['boxes'][] = array($id, $preview, $hooks, array_keys($objects), $show_avatar); return new Tempcode($GLOBALS['tooltip']); }
define('I_UNDERSTAND_SQL_INJECTION', 1); define('I_UNDERSTAND_XSS', 2); define('I_UNDERSTAND_PATH_INJECTION', 4);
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
load_core_function($root . '/sources/global3.php', 'escape_html');
load_core_function($root . '/sources/urls.php', 'url_is_local');
load_core_function($root . '/sources/tempcode.php', 'static_evaluate_tempcode');
require $root . '/sources_custom/hooks/systems/addon_registry/show_group_avatars.php';
function reset_fixture() {
    $GLOBALS['page_access'] = true;
    $GLOBALS['privileges'] = array('view_profiles' => true, 'see_hidden_groups' => false);
    $GLOBALS['SITE_DB'] = new DatabaseFixture(); $GLOBALS['FORUM_DB'] = new DatabaseFixture(); $GLOBALS['FORUM_DRIVER'] = new ForumFixture(); $GLOBALS['CNS_DRIVER'] = $GLOBALS['FORUM_DRIVER']; $GLOBALS['forum_type'] = 'cns';
    $GLOBALS['effects'] = array('requires' => array(), 'factories' => array(), 'boxes' => array()); $GLOBALS['hooks'] = array(); $GLOBALS['unvalidated'] = false;
    $GLOBALS['tooltip'] = "<strong>Benign 'quoted' \"label\"</strong>\nSecond \\ line & text";
    $GLOBALS['XSS_DETECT'] = false; $GLOBALS['ESCAPE_HTML_OUTPUT'] = array(); $GLOBALS['DECLARATIONS_STATE'] = array(I_UNDERSTAND_XSS => true);
}
function run_miniblock($map) { ob_start(); try { include $GLOBALS['root'] . '/sources_custom/miniblocks/show_group_avatars.php'; return ob_get_contents(); } finally { ob_end_clean(); } }
function query_call() { $calls = array_values(array_filter($GLOBALS['FORUM_DB']->calls, function ($c) { return $c[0] === 'sql'; })); ck(count($calls) === 1, 'one captured member query'); return $calls[0]; }
tc('registry dependency and metadata', function () use ($root) {
    $r = new Hook_addon_registry_show_group_avatars(); ck(count($r->get_file_list()) === 2 && count(array_unique($r->get_file_list())) === 2, 'two unique payloads'); foreach ($r->get_file_list() as $p) { ck(is_file($root . '/' . $p), 'payload exists'); }
    ck($r->get_dependencies() === array('requires' => array('cns_forum'), 'recommends' => array(), 'conflicts_with' => array()), 'Conversr dependency');
    ck($r->get_version() === 10.0 && $r->get_chmod_array() === array() && $r->get_chmod_array(true) === array() && $r->get_applicable_tutorials() === array() && $r->get_copyright_attribution() === array(), 'registry arrays');
    foreach (array('get_author', 'get_category', 'get_description', 'get_licence', 'get_default_icon') as $m) { ck(is_string($r->$m()) && $r->$m() !== '', 'registry text'); }
});
foreach (array('none', 'phpbb3', 'missing_database', 'null_database') as $mode) { foreach (array(array(), array('param' => 'Team')) as $map) { tc('context guard ' . $mode . json_encode($map), function () use ($mode, $map) {
    reset_fixture(); $db = $GLOBALS['FORUM_DB'];
    if ($mode === 'missing_database') { unset($GLOBALS['FORUM_DB']); }
    elseif ($mode === 'null_database') { $GLOBALS['FORUM_DB'] = null; }
    else { $GLOBALS['forum_type'] = $mode; }
    ck(run_miniblock($map) === '', 'unsupported context empty result'); ck($db->calls === array() && $GLOBALS['effects']['requires'] === array() && $GLOBALS['FORUM_DRIVER']->calls === array(), 'guard before forum/SQL/hooks');
}); } }
foreach (array(null, 'date', 'random', 'username', 'unknown') as $order) { foreach (array(null, '4', 'Team & Crew', '4.5') as $group) { foreach (array(null, 1, 5, 201) as $limit) { foreach (array(false, true) as $unvalidated) {
    tc('query options ' . json_encode(array($order, $group, $limit, $unvalidated)), function () use ($order, $group, $limit, $unvalidated) {
        reset_fixture(); $GLOBALS['unvalidated'] = $unvalidated; $map = array(); if ($order !== null) { $map['order'] = $order; } if ($group !== null) { $map['param'] = $group; } if ($limit !== null) { $map['limit'] = $limit; }
        $html = run_miniblock($map); $q = query_call();
        ck(str_starts_with($q[1], 'SELECT m.id,m.m_username,m.m_avatar_url FROM '), 'minimal projection'); ck($html === '<div class="float_surrounder"></div>', 'empty rows wrapper');
        ck(strpos($q[1], "m_avatar_url<>'' AND m_validated_email_confirm_code=''") !== false, 'avatar/email predicates');
        ck((strpos($q[1], ' AND m_validated=1') !== false) === $unvalidated, 'optional validation predicate');
        $expected_order = $order === 'random' ? 'FIXTURE_RANDOM()' : ($order === 'username' ? 'm_username' : 'm_join_time DESC'); $expected_order .= ',m.id'; ck(substr($q[1], -strlen($expected_order)) === $expected_order, 'order whitelist');
        ck($q[2] === min(200, $limit ?? 200), 'limit forwarded, SQL not executed');
        if ($group === null) { ck(strpos($q[1], 'm_primary_group=') === false && count($GLOBALS['FORUM_DB']->calls) === 1, 'all groups no lookup'); }
        else { $id = preg_match('/^[0-9]+$/D', strval($group)) ? (int)$group : 9; ck(strpos($q[1], 'm_primary_group=' . $id . ' OR EXISTS(SELECT gm_member_id FROM fixture_f_group_members x WHERE x.gm_member_id=m.id AND gm_validated=1 AND gm_group_id=' . $id . ')') !== false, 'primary/validated-secondary group query'); ck(count($GLOBALS['FORUM_DB']->calls) === 2, 'ID/name lookup gate'); }
        ck($GLOBALS['effects']['requires'] === array('js:ajax', 'css:cns') && $GLOBALS['SITE_DB']->calls === array(), 'forum DB service only');
    });
} } } }
tc('duplicate translated name', function () {
    reset_fixture();
    $GLOBALS['FORUM_DB']->group = 'duplicate';
    ck(run_miniblock(array('param'=>'Équipe')) === 'paragraph:MISSING_RESOURCE', 'no arbitrary first match');
    ck(count($GLOBALS['FORUM_DB']->calls) === 1, 'no directory query for ambiguous names');
});
tc('missing named group', function () { reset_fixture(); $GLOBALS['FORUM_DB']->group = null; $out = run_miniblock(array('param' => 'Missing')); ck($out === 'paragraph:MISSING_RESOURCE', 'controlled missing group'); ck(count($GLOBALS['FORUM_DB']->calls) === 1 && $GLOBALS['effects']['factories'] === array(), 'no rows/hooks after missing group'); });
foreach (array('uploads/a.png', 'themes/a.png', 'https://external.invalid/a.png?x=1&y=2', 'http://external.invalid/a.png', 'relative/a.png', 'data:image/png;base64,AA==', '//external.invalid/a.png', "uploads/a\r.png", "uploads/a\n.png", 'https://', 'https://user@external.invalid/1', 'https://bad host/x', 'uploads/a\\b.png') as $avatar) { foreach (array('Alice', 'Zoë & <Bob> "Q"', '', null) as $name) { foreach (array(array(), array('alpha' => 'sources_custom', 'missing' => 'sources_custom', 'beta' => 'sources')) as $hooks) {
    tc('render ' . json_encode(array($avatar, $name, array_keys($hooks))), function () use ($avatar, $name, $hooks) {
        reset_fixture(); $GLOBALS['hooks'] = $hooks; $GLOBALS['FORUM_DRIVER']->username = $name; $GLOBALS['FORUM_DB']->rows = array(array('id' => 42, 'm_username' => $name, 'm_avatar_url' => $avatar));
        $html = run_miniblock(array('param' => 4)); $local = url_is_local($avatar); $expected_avatar = ($local ? 'https://fixture.invalid/base/' : '') . $avatar;
        if ($name === null || $name === '') {
            ck(!str_contains($html, '<img') && empty($GLOBALS['effects']['boxes']), 'missing name skipped');
            return;
        }
        if (!in_array($avatar, ['uploads/a.png','themes/a.png','https://external.invalid/a.png?x=1&y=2','http://external.invalid/a.png','relative/a.png'], true)) {
            ck(!str_contains($html, '<img ') && !str_contains($html, 'data-avatar-member="42"'), 'invalid avatar omitted');
            return;
        }
        ck(str_contains($html, 'alt="' . escape_html($name) . '"') && str_contains($html, 'referrerpolicy="no-referrer"'), 'avatar label and referrer policy');
        ck(preg_match('/<img src="([^"]*)"/', $html, $m) === 1 && html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') === $expected_avatar, 'native Core relative/avatar attribute roundtrip');
        ck(preg_match('/<a href="([^"]*)" data-avatar-member=/', $html, $m) === 1 && html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') === 'https://fixture.invalid/member?id=42&source=avatar', 'profile attribute roundtrip');
        ck(strpos($html, '>' . escape_html($name) . '</a><br />') !== false, 'native Core escaped username, label');
        ck(str_contains($html, 'data-avatar-member="42"') && str_contains($html, 'member_tooltip&member_id=') && str_contains($html, 'Escape'), 'on-demand card and dismissal');
        ck(empty($GLOBALS['effects']['boxes']) && !str_contains($html, '&lt;strong&gt;'), 'no eager member boxes');
        ck(empty($GLOBALS['effects']['factories']) && $GLOBALS['effects']['requires'] === array('js:ajax', 'css:cns'), 'only frontend dependencies');
        ck($GLOBALS['FORUM_DRIVER']->calls === array(array('url', 42)), 'no per-member username lookup');
        query_call();
    });
} } }
tc('multiple rows and legacy numeric limits', function () { reset_fixture(); $GLOBALS['FORUM_DB']->rows = array(array('id' => 41, 'm_username' => 'Test41', 'm_avatar_url' => 'uploads/a.png'), array('id' => 42, 'm_username' => 'Test42', 'm_avatar_url' => 'https://external.invalid/b.png')); $out = run_miniblock(array('limit' => '-2')); ck(substr_count($out, 'class="box left float_separation"') === 2 && query_call()[2] === 1, 'negative limit normalized before query'); });
foreach (array(9, 'Team & Crew') as $param) {
    foreach (array('outside', 'inside', 'privileged', 'missing') as $mode) {
        tc('visibility ' . $mode . ' ' . $param, function () use ($mode, $param) {
            reset_fixture();
            $GLOBALS['FORUM_DB']->hidden = 1;
            if ($mode === 'missing') { $GLOBALS['FORUM_DB']->group = null; }
            if ($mode === 'inside') { $GLOBALS['CNS_DRIVER']->groups = array(9); }
            $GLOBALS['privileges']['see_hidden_groups'] = $mode === 'privileged';
            $result = run_miniblock(array('param' => $param));
            if ($mode === 'outside' || $mode === 'missing') {
                ck($result === 'paragraph:MISSING_RESOURCE', 'uniform denial');
                ck(count($GLOBALS['FORUM_DB']->calls) === 1 && empty($GLOBALS['effects']['requires']), 'no member query or hooks');
            } else {
                ck(query_call()[2] === 200, 'allowed group');
            }
        });
    }
}
foreach (array('page', 'privilege', 'zero') as $mode) {
    tc('early return ' . $mode, function () use ($mode) {
        reset_fixture();
        $GLOBALS['page_access'] = $mode !== 'page';
        $GLOBALS['privileges']['view_profiles'] = $mode !== 'privilege';
        $html = run_miniblock(array('limit' => $mode === 'zero' ? 0 : 5));
        ck($html === ($mode === 'zero' ? '<div class="float_surrounder"></div>' : ''), 'empty directory');
        ck(empty($GLOBALS['FORUM_DB']->calls) && empty($GLOBALS['effects']['requires']), 'no reads or hooks');
    });
}
tc('native Core null escaping contract', function () { reset_fixture(); ck(escape_html(null) === '' && escape_html('a"<&') === 'a&quot;&lt;&amp;', 'Core suppression and escaped scalar behavior preserved'); });
echo json_encode(array('php' => PHP_VERSION, 'assertions' => $checks, 'cases' => $cases, 'failures' => $failures, 'limits' => 'Actual registry/miniblock and token-extracted Core escape_html/url_is_local/static_evaluate_tempcode. DB/forum/language/charset/hook factory/member-box services are fixtures; SQL not executed, tooltip loading checked by markup only. No actual users/groups/privacy/access/profile/member-box hook/native CMS/Tempcode compiler/install/FPM/browser/JavaScript/security/performance acceptance. URL classification unchanged; #206.'), JSON_PRETTY_PRINT) . "\n";
exit(count($failures) === 0 ? 0 : 1);
