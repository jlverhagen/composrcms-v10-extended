<?php
/** Direct registry/profile-tab source; all forum/database/notification/template effects are fixtures. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1] ?? dirname(__DIR__, 3); $checks = 0; $cases = 0;
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { global $checks; ++$checks; if (!$v) { throw new RuntimeException($s); } }
function cms_version_number() { return 10.0; }
function require_lang($s) { ck($s === 'member_comments', 'language request'); }
function require_code($s) { ck(in_array($s, array('cns_forums_action', 'notifications', 'feedback')), 'dependency'); }
function do_lang($key) { return $GLOBALS['lang'][$key]; }
function do_lang_tempcode($key) { return new CommentsFixtureTemplate('language', array('text' => do_lang($key))); }
function has_interesting_post_fields() { ++$GLOBALS['post_probes']; return $GLOBALS['interesting']; }
function db_get_first_id() { return 1; }
function cns_make_forum(...$args) { $GLOBALS['created'][] = $args; $GLOBALS['forum_id'] = 55; return 55; }
function _find_member_statistical_notification_type($id, $code) { ck($id === 10 && $code === 'comment_posted', 'notification policy adapter'); return 4; }
function do_template($name, $params) { return new CommentsFixtureTemplate($name, $params); }
class CommentsFixtureTemplate {
    public $name; public $params; public $processed = false;
    public function __construct($name, $params) { $this->name = $name; $this->params = $params; }
    public function handle_symbol_preprocessing() { $this->processed = true; ++$GLOBALS['preprocess']; }
}
class CommentsFixtureForum {
    public function find_topic_id_for_topic_identifier($forum, $key) {
        ck(is_numeric($forum) && strpos($key, 'block_main_comments_') === 0, 'locale independent lookup');
        return ($key === 'block_main_comments_Old_Name_member') ? 77 : null;
    }
    public function forum_id_from_name($name) { ck($name === $GLOBALS['lang']['MEMBER_COMMENTS_FORUM_NAME'], 'forum lookup language'); if (!array_key_exists($name, $GLOBALS['FORUM_NAMES_TO_IDS_CACHE'])) {
            $GLOBALS['FORUM_NAMES_TO_IDS_CACHE'][$name] = $GLOBALS['forum_id'];
        }
        return $GLOBALS['FORUM_NAMES_TO_IDS_CACHE'][$name]; }
    public function get_username($id) { ck($id === 10, 'owner lookup'); return $GLOBALS['username']; }
}
function get_db_type() { return 'mysqli'; }
function db_escape_string($value) { return $value; }
function db_string_equal_to($field, $value) { return $field . "='" . $value . "'"; }
function get_base_url() { return 'https://example.invalid'; }
function get_module_zone($page) { return 'site'; }
function db_encode_like($key) { return $key; }
class CommentsFixtureDB {
    public function query_select($table, $fields, $where, $extra, $limit) {
        if ($where === null) { return array(); }
        if (($limit === 2) && (strpos($extra, 'Old_Name') === false)) { return $GLOBALS['stable_matches'] ?? array(); }
        ck($table === 'f_topics' && $where['t_forum_id'] === 12, 'scope reviewed topic to forum');
        if ($limit === 1) {
            ck($where['id'] === 77, 'only reviewed topic');
            return $GLOBALS['reviewed'];
        }
        ck($limit === 2 && strpos($extra, 'block_main_comments_10_member_id') !== false && strpos($extra, 't_cache_first_title') !== false, 'check competing keys');
        return $GLOBALS['candidates'];
    }
    public function get_table_prefix() { return 'cms_'; }
    public function _query($sql, ...$args) {
        ck(end($args) === true, 'writer connection');
        if (strpos($sql, 'SELECT GET_LOCK(') === 0) {
            $GLOBALS['locked'] = $GLOBALS['available'];
            return array(array('acquired' => (int)$GLOBALS['locked']));
        }
        ck($GLOBALS['locked'], 'lock held');
        if (strpos($sql, 'SELECT RELEASE_LOCK(') === 0) {
            $GLOBALS['locked'] = false;
            return array();
        }
        ck(strpos($sql, 'SELECT id FROM cms_f_forums WHERE f_name=') === 0, 'fresh lookup');
        if ($GLOBALS['winner'] === false) { throw new RuntimeException('fixture failure'); }
        return $GLOBALS['winner'] === null ? array() : array(array('id' => $GLOBALS['winner']));
    }
    public function query_select_value($table, $field) {
        $GLOBALS['queries'][] = array($table, $field);
        if ($table === 'f_forum_groupings' && $field === 'MIN(id)') { return $GLOBALS['grouping']; }
        ck($table === 'f_forums' && $field === 'AVG(f_allows_anonymous_posts)', 'aggregate query'); return $GLOBALS['anonymous'];
    }
    public function query_select_value_if_there($table, $field, $map) {
        if ($table === 'f_forums') { return $GLOBALS['parent']; }
        ck($table === 'notifications_enabled' && $field === 'id', 'notification query');
        $GLOBALS['notification_maps'][] = $map; return $GLOBALS['existing_notification'];
    }
    public function query_insert($table, $row) { ck($table === 'notifications_enabled', 'notification insert'); $GLOBALS['inserted'][] = $row; $GLOBALS['existing_notification'] = 99; }
}
function reset_comments($forum = 12, $notification = null, $name = 'Profile owner') {
    $GLOBALS['FORUM_NAMES_TO_IDS_CACHE'] = array('Other' => 41);
    $GLOBALS['locked'] = false; $GLOBALS['available'] = true; $GLOBALS['winner'] = null; $GLOBALS['parent'] = 1;
    $GLOBALS['forum_id'] = $forum; $GLOBALS['existing_notification'] = $notification; $GLOBALS['username'] = $name;
    $GLOBALS['interesting'] = false; $GLOBALS['post_probes'] = 0; $GLOBALS['preprocess'] = 0;
    $GLOBALS['created'] = array(); $GLOBALS['inserted'] = array(); $GLOBALS['queries'] = array(); $GLOBALS['notification_maps'] = array();
    $GLOBALS['grouping'] = 3; $GLOBALS['anonymous'] = '0.5';
}
$GLOBALS['lang'] = parse_ini_file($root . '/lang_custom/EN/member_comments.ini', true, INI_SCANNER_RAW)['strings'];
$GLOBALS['FORUM_DRIVER'] = new CommentsFixtureForum(); $GLOBALS['FORUM_DB'] = new CommentsFixtureDB(); $GLOBALS['SITE_DB'] = new CommentsFixtureDB();
require $root . '/sources_custom/hooks/systems/addon_registry/member_comments.php';
require $root . '/sources_custom/hooks/systems/profiles_tabs/comments.php';
$r = new Hook_addon_registry_member_comments(); $files = $r->get_file_list();
ck(count($files) === 4 && count(array_unique($files)) === 4, 'four unique payloads');
foreach ($files as $file) { ck(is_file($root . '/' . $file), 'payload exists'); ck(preg_match('//u', file_get_contents($root . '/' . $file)) === 1, 'payload UTF-8'); }
ck($r->get_version() === 10.0 && $r->get_category() === 'New Features', 'registry metadata');
ck($r->get_dependencies() === array('requires' => array('Conversr'), 'recommends' => array(), 'conflicts_with' => array()), 'Conversr dependency');
ck($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array(), 'permissions');
ck($r->get_applicable_tutorials() === array() && $r->get_copyright_attribution() === array(), 'registry lists');
foreach (array('get_author', 'get_licence', 'get_description', 'get_default_icon') as $method) { ck($r->$method() !== '', 'registry text'); }
$hook = new Hook_profiles_tabs_comments();
reset_comments();
foreach (array(0, 10, 11) as $viewer) { ++$cases; ck($hook->is_active(10, $viewer) === true, 'hook active (external profile gating not tested)'); }
foreach (array(0, 10, 11) as $viewer) { foreach (array(null, 12) as $forum) { foreach (array(null, 0, 17) as $notification) { foreach (array(false, true) as $defer) { foreach (array(false, true) as $post) { foreach (array('Profile owner', "O'Reilly & <name>", 'Renamed owner', null) as $name) {
    ++$cases; reset_comments($forum, $notification, $name); $GLOBALS['interesting'] = $post;
    $out = $hook->render_tab(10, $viewer, $defer);
    ck(count($out) === 4 && $out[0]->params['text'] === 'Comments' && $out[2] === 25 && $out[3] === 'feedback/comment', 'tab tuple');
    ck($GLOBALS['post_probes'] === ($defer ? 1 : 0), 'POST check short circuit');
    if ($defer && !$post) {
        ck($out[1] === null && $GLOBALS['created'] === array() && $GLOBALS['inserted'] === array() && $GLOBALS['queries'] === array() && $GLOBALS['notification_maps'] === array() && $GLOBALS['preprocess'] === 0, 'deferred tab has no effects');
        continue;
    }
    if ($name === null) {
        ck(!$hook->is_active(10, $viewer) && $out[1]->name === 'language' && !$GLOBALS['created'] && !$GLOBALS['preprocess'], 'missing member has no comments block');
        continue;
    }
    ck(!$GLOBALS['locked'], 'lock released');
    ck(count($GLOBALS['created']) === ($forum === null ? 1 : 0), 'forum creation only when absent');
    if ($forum === null) {
        $a = $GLOBALS['created'][0]; ck(count($a) === 14 && $a[0] === 'Member comments' && $a[2] === 3 && $a[4] === 1 && $a[5] === 20 && $a[12] === 1 && $a[13] === 1, 'forum creation arguments');
    }
    ck($GLOBALS['FORUM_NAMES_TO_IDS_CACHE'] === array('Other' => 41, 'Member comments' => $forum ?? 55), 'current forum lookup resolved and unrelated entries preserved');
    ck($GLOBALS['notification_maps'] === array(), 'no profile subscription lookup');
    ck($GLOBALS['inserted'] === array() && $GLOBALS['existing_notification'] === $notification, 'no implicit subscription or preference change');
    ck($out[1]->name === 'CNS_MEMBER_PROFILE_COMMENTS' && $out[1]->params['MEMBER_ID'] === '10' && $out[1]->params['FORUM_NAME'] === strval($forum ?? 55), 'template binding');
    ck($out[1]->processed && $GLOBALS['preprocess'] === 1, 'preprocessing requested (adapter, no main_comments execution)');
}}}}}}
foreach (array(null, 0, 3) as $grouping) { foreach (array(null, '0', '0.49', '0.5', '1') as $anonymous) {
    ++$cases; reset_comments(null); $GLOBALS['grouping'] = $grouping; $GLOBALS['anonymous'] = $anonymous; $hook->render_tab(10, 10);
    $a = $GLOBALS['created'][0]; ck($a[2] === $grouping && $a[13] === ($anonymous === null ? 1 : (int)round((float)$anonymous)), 'null/numeric aggregate policy');
}}
++$cases; reset_comments(null); $hook->render_tab(10, 11); $hook->render_tab(10, 11); ck(count($GLOBALS['created']) === 1 && $GLOBALS['inserted'] === array(), 'repeat renders leave the owner unsubscribed');
foreach (array('available' => false, 'parent' => null, 'winner' => 22) as $key => $value) {
    ++$cases;
    reset_comments(null);
    $GLOBALS[$key] = $value;
    $result = $hook->render_tab(10, 11);
    ck(!$GLOBALS['locked'] && !$GLOBALS['created'], 'no duplicate or unavailable creation');
    ck(($key === 'winner') ? ($GLOBALS['FORUM_NAMES_TO_IDS_CACHE']['Member comments'] === 22) : ($result[1]->name === 'language'), 'resolve winner or report unavailability');
}
++$cases;
reset_comments(null);
$GLOBALS['winner'] = false;
try {
    $hook->render_tab(10, 11);
    ck(false, 'expected lookup failure');
} catch (RuntimeException $e) {
    ck($e->getMessage() === 'fixture failure' && !$GLOBALS['locked'], 'release on failure');
}
reset_comments();
$GLOBALS['lang']['COMMENT'] = 'Comment';
$binding = $hook->render_tab(10, 11)[1]->params;
ck($binding['COMMENT_PAGE'] === '10' && $binding['COMMENT_PARAM'] === 'member_id', 'numeric profile namespace');
$GLOBALS['SITE_INFO']['member_comments_legacy_topics'] = array(10 => 77);
$link = 'https://example.invalid/site/index.php?page=members&type=view&id=10';
foreach (array('match', 'wrong-owner', 'external', 'missing', 'duplicate', 'different', 'malformed') as $case) {
    ++$cases;
    $url = ($case === 'external') ? str_replace('example.invalid', 'other.invalid', $link) : $link;
    $row = array('t_description' => 'Comment: #block_main_comments_Old_Name_member', 't_description_link' => $url . (($case === 'wrong-owner') ? '1' : ''));
    if ($case === 'malformed') { $row['t_description'] = 'Other topic'; }
    $GLOBALS['reviewed'] = ($case === 'missing') ? array() : array($row);
    $GLOBALS['candidates'] = array(array('id' => ($case === 'different') ? 88 : 77));
    if ($case === 'duplicate') { $GLOBALS['candidates'][] = array('id' => 88); }
    $view = $hook->render_tab(10, 11)[1];
    ck(($case === 'match') ? ($view->params['COMMENT_PAGE'] === 'Old_Name' && $view->params['COMMENT_PARAM'] === 'member') : ($view->name === 'language'), $case);
}
unset($GLOBALS['SITE_INFO']['member_comments_legacy_topics']);
reset_comments();
$GLOBALS['stable_matches'] = array(array('id' => 4), array('id' => 5));
ck($hook->render_tab(10, 11)[1]->name === 'language', 'ambiguous numeric topic');
unset($GLOBALS['stable_matches']);
$GLOBALS['SITE_INFO']['member_comments_forum_id'] = 'invalid';
ck($hook->render_tab(10, 11)[1]->name === 'language', 'invalid forum configuration');
unset($GLOBALS['SITE_INFO']['member_comments_forum_id']);
$template = file_get_contents($root . '/themes/default/templates_custom/CNS_MEMBER_PROFILE_COMMENTS.tpl');
ck(strpos($template, '{$SET,current_anchor,tab__comments}') !== false && strpos($template, '{$BLOCK,block=main_comments,forum={FORUM_NAME},reviews=1,page={COMMENT_PAGE},param={COMMENT_PARAM},title={$USERNAME,{MEMBER_ID}}}') !== false, 'static block contract');
// The advanced notification screen toggles only categories present in its tree.
define('URL_CONTENT_REGEXP', 'a-z');
class Hook_Notification {
    public function create_category_tree($code, $id) { return $GLOBALS['category_fixture']; }
}
function get_param_string($key, $default) { return $GLOBALS['requested_category']; }
function sort_maps_by(&$categories, $key) {}
function get_details_behind_feedback_code($type, $id) { return array(null); }
$GLOBALS['lang']['COMMENTS'] = 'Comments';
$GLOBALS['lang']['UNKNOWN'] = 'Unknown';
require_once $root . '/sources/hooks/systems/notifications/comment_posted.php';
$notification_hook = new Hook_notification_comment_posted();
foreach (array('Owner', 'A_B_member', 'Member with spaces') as $owner) {
    $key = 'block_main_comments_' . $owner . '_member';
    foreach (array(false, true) as $existing) {
        ++$cases;
        $GLOBALS['category_fixture'] = $existing ? array(array('id' => $key, 'title' => $key)) : array();
        $GLOBALS['requested_category'] = $existing ? null : $key;
        $tree = $notification_hook->create_category_tree('comment_posted', null);
        ck($tree === array(array('id' => $key, 'title' => 'Comments - ' . $owner)), 'profile notification category retained');
    }
}
foreach (array('Renamed', null) as $username) {
    ++$cases;
    $GLOBALS['username'] = $username;
    $GLOBALS['requested_category'] = 'block_main_comments_10_member_id';
    $GLOBALS['category_fixture'] = array();
    $tree = $notification_hook->create_category_tree('comment_posted', null);
    ck($tree[0]['title'] === 'Comments - ' . ($username ?? 'Unknown') . ' (#10)', 'stable notification label');
}
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'diagnostics' => array(), 'limits' => 'Actual registry/profile-tab hook with fixture DB/forum/language/notification/Tempcode/preprocessing services; all writes captured in memory. Static template contract only; no native CMS/SQL/real forum or subscriptions/main_comments processing/posting/notification delivery/Tempcode compilation/install/FPM/browser/authorization/security acceptance. Profile routes and username changes require installed tests.')) . "\n";
