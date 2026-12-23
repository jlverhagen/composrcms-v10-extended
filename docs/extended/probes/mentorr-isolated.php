<?php
/** Direct Mentorr source and actual Core helper bodies; all effects captured. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1] ?? dirname(__DIR__, 3); $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL); set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { global $checks; ++$checks; if (!$v) { throw new RuntimeException($s); } }
function test_case($name, $fn) { global $cases, $failures; ++$cases; try { $fn(); } catch (Throwable $e) { $failures[] = array('case' => $name, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
class MentorrFixtureStop extends RuntimeException {}
function checkpoint_mentorr($stage) {
    if ($GLOBALS['stop_at'] === $stage) {
        throw new MentorrFixtureStop($stage);
    }
}
function interrupt_mentorr($stage, $fn) {
    $GLOBALS['stop_at'] = $stage;
    try {
        $fn();
        ck(false, 'expected interruption at ' . $stage);
    } catch (MentorrFixtureStop $e) {
        ck($e->getMessage() === $stage, 'interruption point');
    } finally {
        $GLOBALS['stop_at'] = null;
    }
}
function get_db_type() { return 'mysqli'; }
function db_escape_string($s) { return $s; }
function cms_version_number() { return 10.0; }
function require_code($s) { ck(in_array($s, array('points', 'lang', 'notifications', 'cns_topics', 'cns_forums', 'cns_topics_action', 'cns_posts_action', 'cns_topics_action2', 'cns_posts_action2', 'cns_members', 'cns_members2')), 'dependency'); }
function require_lang($s) { ck(in_array($s, array('points', 'mentorr')), 'language'); }
function get_option($s) { ck($s === 'mentor_usergroup', 'configuration'); return $GLOBALS['mentor_group']; }
function mixed() { return null; }
function get_mass_import_mode() { return $GLOBALS['mass_import']; }
function load_user_stuff() { $GLOBALS['loaded'] = true; }
function addon_installed($id) { ck($id === 'unvalidated', 'validation addon'); return $GLOBALS['unvalidated']; }
function is_guest($id) { return intval($id) === 1; }
function get_forum_type() { return $GLOBALS['forum_type']; }
function get_site_name() { return 'Fixture [site]'; }
function db_string_equal_to($field, $value) { ck($field === 'm_validated_email_confirm_code' && $value === '', 'email predicate'); return $field . "=''"; }
function db_function($s) { ck($s === 'RAND', 'random SQL adapter'); return 'RAND()'; }
function do_lang($key, $p1 = null, $p2 = null, $p3 = null) { if ($key === 'SYSTEM') { return 'System'; } if ($key === 'SUPER_MEMBERS') { return 'Super members'; } $text = $GLOBALS['lang'][$key]; $values = array($p1, $p2); $values = array_merge($values, is_array($p3) ? $p3 : array($p3)); foreach ($values as $i => $v) { if ($v !== null) { $text = str_replace('{' . ($i + 1) . '}', (string)$v, $text); } } return $text; }
function insert_lang_comcode($field, $text, $level) { ck($field === 'reason' && $level === 4, 'gift reason'); return array('reason' => 123); }
function cns_member_handle_promotion($member) { $GLOBALS['promotions'][] = $member; checkpoint_mentorr('promotion ' . $member); }
function log_it(...$args) { $GLOBALS['events'][] = $args; }
function cns_make_topic(...$args) { $GLOBALS['topics'][] = $args; checkpoint_mentorr('topic'); return 50; }
function cns_make_post(...$args) { $GLOBALS['posts'][] = $args; checkpoint_mentorr('post'); return 60; }
function send_pt_notification(...$args) { $GLOBALS['notifications'][] = $args; checkpoint_mentorr('notice ' . $args[3]); }
class MentorrFixtureForum {
    public function get_guest_id() { return 1; }
    public function get_usergroup_list() { return array(7 => 'Super members', 8 => 'Helpers'); }
    public function forum_layer_initialise() {}
    public function get_username($id, $display = false) { if (intval($id) === 20) { return $display ? $GLOBALS['display_name'] : $GLOBALS['mentor_name']; } return intval($id) === 10 ? $GLOBALS['member_name'] : null; }
    public function get_custom_fields($id) { return $GLOBALS['has_fields'] ? array('points_gained_given' => intval($id)) : array(); }
    public function set_custom_field($id, $field, $value) { ck($field === 'points_gained_given' && is_string($value), 'points field adapter'); $GLOBALS['fields'][intval($id)] = $value; checkpoint_mentorr('field ' . $id); }
}
class MentorrFixtureDB {
    public function _query($sql, ...$args) {
        if (strpos($sql, 'SELECT GET_LOCK') === 0) { $GLOBALS['locked'] = $GLOBALS['lock_ok']; return array(array('acquired' => (int)$GLOBALS['locked'])); }
        ck(strpos($sql, 'SELECT RELEASE_LOCK') === 0 && $GLOBALS['locked'], 'release lock');
        $GLOBALS['locked'] = false; return array();
    }
    public function get_table_prefix() { return 'cms_'; }
    public function table_exists($table) { ck($table === 'members_mentors', 'table gate'); return $GLOBALS['table_exists']; }
    public function query_value_if_there($sql, $fail_ok) { ck($fail_ok === true, 'candidate optional query'); $GLOBALS['sql'][] = $sql; return $GLOBALS['candidate']; }
    public function query_select($table, $fields, $map, $extra, $limit, $start, $fail_ok) {
        ck($table === 'members_mentors' && $limit === 2 && $fail_ok, 'bounded lookup');
        $id = $map['member_id'];
        $links = $GLOBALS['links'][$id] ?? (($id === 10) ? (array)$GLOBALS['point_mentor'] : array());
        return array_map(function ($v) { return array('mentor_id' => $v); }, $links);
    }
    public function query_select_value_if_there($table, $field, $map, $extra = '', $fail_ok = false) {
        if ($table === 'f_members') {
            if ($field === 'm_join_time') { return $GLOBALS['joined']; }
            ck($map['m_is_perm_banned'] === 0 && $map['m_validated_email_confirm_code'] === '' && $map['m_validated'] === 1, 'mentor eligibility');
            return $map['id'] === 20 ? 20 : null;
        }
        return ($table === 'members_mentors') ? $GLOBALS['existing'] : null;
    }
    public function query_insert($table, $map) {
        if ($table === 'members_mentors') {
            checkpoint_mentorr('before assignment');
            $GLOBALS['existing'] = $map['mentor_id'];
        }
        $GLOBALS['inserts'][] = array($table, $map);
        checkpoint_mentorr($table === 'gifts' ? 'history ' . $map['gift_to'] : $table);
    }
    public function query_delete(...$args) { $GLOBALS['deletes'][] = $args; }
    public function create_table(...$args) { $GLOBALS['schema'][] = array('create', $args); }
    public function drop_table_if_exists(...$args) { $GLOBALS['schema'][] = array('drop', $args); }
}
function notifications_enabled($code, $category, $id) {
    ck($code === 'cns_new_pt' && $category === null, 'private topic preference');
    return !in_array($id, $GLOBALS['muted'], true);
}
function reset_mentorr() {
    $GLOBALS['stop_at'] = null;
    $GLOBALS['joined'] = time() - 60; $GLOBALS['muted'] = array(); $GLOBALS['links'] = array();
    $GLOBALS['locked'] = false; $GLOBALS['lock_ok'] = true; $GLOBALS['existing'] = null;
    foreach (array('fields', 'inserts', 'deletes', 'topics', 'posts', 'notifications', 'events', 'promotions', 'schema', 'sql') as $key) { $GLOBALS[$key] = array(); }
    $GLOBALS['FORUM_DRIVER'] = new MentorrFixtureForum(); $GLOBALS['SITE_DB'] = new MentorrFixtureDB(); $GLOBALS['FORUM_DB'] = new MentorrFixtureDB();
    $GLOBALS['IN_MINIKERNEL_VERSION'] = false; $GLOBALS['mass_import'] = false; $GLOBALS['table_exists'] = true; $GLOBALS['loaded'] = false;
    $GLOBALS['mentor_group'] = 'Super members'; $GLOBALS['candidate'] = 20; $GLOBALS['mentor_name'] = 'Mentor [guide]'; $GLOBALS['display_name'] = 'Mentor alias'; $GLOBALS['member_name'] = 'Mentee';
    $GLOBALS['unvalidated'] = true; $GLOBALS['point_mentor'] = null; $GLOBALS['has_fields'] = true; $GLOBALS['forum_type'] = 'cns';
    $GLOBALS['TOTAL_POINTS_CACHE'] = array(10 => 100, 20 => 200); $GLOBALS['POINT_INFO_CACHE'] = array();
}
function actual_function($file, $name, $newname = null) { $text = file_get_contents($GLOBALS['root'] . '/' . $file); $start = strpos($text, 'function ' . $name . '('); $end = strpos($text, "\n/**", $start); ck($start !== false && $end !== false, 'actual Core function source'); $code = substr($text, $start, $end - $start); if ($newname !== null) { $code = str_replace('function ' . $name . '(', 'function ' . $newname . '(', $code); } eval($code); }
actual_function('sources/comcode.php', 'comcode_escape');
actual_function('sources/points.php', 'point_info');
actual_function('sources/points2.php', 'system_gift_transfer', 'non_overridden__system_gift_transfer');
require $root . '/sources_custom/points2.php';
require $root . '/sources_custom/hooks/systems/upon_query/add_mentor.php';
require $root . '/sources_custom/hooks/systems/config/mentor_usergroup.php';
require $root . '/sources_custom/hooks/systems/addon_registry/mentorr.php';
$GLOBALS['lang'] = parse_ini_file($root . '/lang_custom/EN/mentorr.ini', true, INI_SCANNER_RAW)['strings']; reset_mentorr();
$r = new Hook_addon_registry_mentorr(); $files = $r->get_file_list(); ck(count($files) === 5 && count(array_unique($files)) === 5, 'five payloads'); foreach ($files as $file) { ck(is_file($root . '/' . $file), 'payload exists'); }
ck($r->get_version() === 10.0 && $r->get_dependencies()['requires'] === array('Conversr', 'chat'), 'registry metadata'); ck($r->get_chmod_array() === array() && $r->get_copyright_attribution() === array() && $r->get_applicable_tutorials() === array(), 'registry lists');
foreach (array('get_category', 'get_author', 'get_licence', 'get_description', 'get_default_icon') as $method) { ck($r->$method() !== '', 'registry text'); }
test_case('schema/config', function () use ($r) { reset_mentorr(); $r->install(); ck($GLOBALS['schema'][0][1] === array('members_mentors', array('id' => '*AUTO', 'member_id' => '*INTEGER', 'mentor_id' => '*INTEGER')), 'create schema'); $r->install(1); ck(count($GLOBALS['schema']) === 1, 'upgrade no create'); $r->uninstall(); ck($GLOBALS['schema'][1][0] === 'drop', 'captured uninstall'); $c = new Hook_config_mentor_usergroup(); ck($c->get_details()['type'] === 'usergroup_not_guest' && $c->get_default() === 'Super members', 'existing config contract'); });
test_case('override signature', function () { $p = (new ReflectionFunction('system_gift_transfer'))->getParameters(); ck(count($p) === 4 && $p[3]->getName() === 'include_in_log' && $p[3]->getDefaultValue() === true, 'Core optional logging parameter'); });
$hook = new Hook_upon_query_add_mentor();
function register_fixture($query = 'INSERT INTO cms_f_members (x) VALUES (1)', $id = 10, $want_id = true) { (new Hook_upon_query_add_mentor())->run_post($GLOBALS['FORUM_DB'] ?? null, $query, null, 0, false, $want_id, $id); }
function no_assignment() { ck($GLOBALS['inserts'] === array() && $GLOBALS['deletes'] === array() && $GLOBALS['topics'] === array() && $GLOBALS['posts'] === array() && $GLOBALS['notifications'] === array(), 'no assignment effects'); }
foreach (array('', 'SELECT id FROM cms_f_members', 'UPDATE cms_f_members SET x=1', 'INSERT INTO cms_other (x) VALUES (1)') as $query) { test_case('ignored query ' . $query, function () use ($query) { reset_mentorr(); register_fixture($query); no_assignment(); }); }
foreach (array('missing_forum', 'minikernel', 'no_table', 'import') as $gate) { test_case('gate ' . $gate, function () use ($gate) { reset_mentorr(); if ($gate === 'missing_forum') { unset($GLOBALS['FORUM_DB']); } elseif ($gate === 'minikernel') { $GLOBALS['IN_MINIKERNEL_VERSION'] = true; } elseif ($gate === 'no_table') { $GLOBALS['table_exists'] = false; } else { $GLOBALS['mass_import'] = true; } register_fixture(); no_assignment(); }); }
foreach (array(null, false, 0, -1) as $id) { test_case('invalid insert ' . json_encode($id), function () use ($id) { reset_mentorr(); register_fixture('INSERT INTO cms_f_members VALUES (1)', $id); no_assignment(); }); }
test_case('not returning ID', function () { reset_mentorr(); register_fixture('INSERT INTO cms_f_members VALUES (1)', 10, false); no_assignment(); });
foreach (array('mentor_name', 'member_name') as $key) { foreach (array(null, '') as $name) { test_case('missing ' . $key . ' ' . json_encode($name), function () use ($key, $name) { reset_mentorr(); $GLOBALS[$key] = $name; register_fixture(); no_assignment(); }); } }
foreach (array('unknown_group', 'no_candidate') as $skip) { test_case($skip, function () use ($skip) { reset_mentorr(); if ($skip === 'unknown_group') { $GLOBALS['mentor_group'] = 'Missing'; } else { $GLOBALS['candidate'] = null; } register_fixture(); no_assignment(); }); }
foreach (array('Super members', '7') as $group) { foreach (array(false, true) as $unvalidated) { foreach (array(null, 'Mentor alias') as $display) {
    test_case('registration ' . $group . ' ' . (int)$unvalidated . ' ' . json_encode($display), function () use ($group, $unvalidated, $display) { reset_mentorr(); $GLOBALS['mentor_group'] = $group; $GLOBALS['unvalidated'] = $unvalidated; $GLOBALS['display_name'] = $display; register_fixture(); ck(count($GLOBALS['inserts']) === 2 && count($GLOBALS['deletes']) === 0 && !$GLOBALS['locked'], 'friend/mentor effects'); ck($GLOBALS['inserts'][0] === array('members_mentors', array('member_id' => 10, 'mentor_id' => 20)), 'assignment IDs'); ck(count($GLOBALS['topics']) === 1 && count($GLOBALS['posts']) === 1 && count($GLOBALS['notifications']) === 2, 'topic/post/notifications'); ck($GLOBALS['notifications'][0][3] === 10 && $GLOBALS['notifications'][1][3] === 20, 'both notification directions'); ck(strpos($GLOBALS['sql'][0], 'gm_group_id=7') !== false && (strpos($GLOBALS['sql'][0], ' AND m_validated=1') !== false) === $unvalidated, 'captured eligibility SQL, not executed'); ck($GLOBALS['posts'][0][7] === 'System' && $GLOBALS['posts'][0][21] === true, 'automated welcome label'); ck(strpos($GLOBALS['posts'][0][2], '\\[') !== false, 'actual Comcode escaping helper'); });
}}}
foreach (array('guest', 'self', 'repeat', 'busy', 'unrelated table', 'wrong database') as $case) {
    test_case($case, function () use ($case) {
        reset_mentorr();
        if ($case === 'guest') { $GLOBALS['candidate'] = 1; }
        if ($case === 'self') { $GLOBALS['candidate'] = 10; }
        if ($case === 'repeat') { $GLOBALS['existing'] = 21; }
        if ($case === 'busy') { $GLOBALS['lock_ok'] = false; }
        if ($case === 'unrelated table') { register_fixture('INSERT INTO cms_f_members_extra (x) VALUES (1)'); }
        elseif ($case === 'wrong database') { (new Hook_upon_query_add_mentor())->run_post($GLOBALS['SITE_DB'], 'INSERT INTO cms_f_members (x) VALUES (1)', null, 0, false, true, 10); }
        else { register_fixture(); }
        no_assignment();
        ck(!$GLOBALS['locked'], 'no retained lock');
    });
}
function point_snapshot() { return array($GLOBALS['fields'], array_map(function ($row) { unset($row[1]['date_and_time']); return $row; }, $GLOBALS['inserts']), $GLOBALS['TOTAL_POINTS_CACHE'], $GLOBALS['POINT_INFO_CACHE'], $GLOBALS['promotions']); }
foreach (array(false, true) as $log) { foreach (array(-5, 0, 7) as $amount) {
    test_case('Core parity ' . (int)$log . ' ' . $amount, function () use ($log, $amount) { reset_mentorr(); non_overridden__system_gift_transfer('Fixture', $amount, 10, $log); $expected = point_snapshot(); reset_mentorr(); system_gift_transfer('Fixture', $amount, 10, $log); ck(point_snapshot() === $expected, 'actual Core gift base-effect parity'); });
}}
foreach (array(null, 0, 20) as $mentor) { foreach (array(-5, 0, 7) as $amount) { foreach (array(false, true) as $log) { foreach (array(false, true) as $fields) { foreach (array('cns', 'none') as $forum_type) {
    test_case('gift ' . json_encode(array($mentor, $amount, $log, $fields, $forum_type)), function () use ($mentor, $amount, $log, $fields, $forum_type) { reset_mentorr(); $GLOBALS['point_mentor'] = $mentor; $GLOBALS['has_fields'] = $fields; $GLOBALS['forum_type'] = $forum_type; system_gift_transfer('Fixture', $amount, 10, $log); $n = ($mentor === 20 && $amount > 0 && $forum_type === 'cns') ? 2 : 1; ck(count($GLOBALS['inserts']) === ($amount !== 0 && $log ? $n : 0), 'logging flag covers recipient/mentor history'); ck(count($GLOBALS['fields']) === ($amount !== 0 ? $n : 0), 'point field effects'); if ($amount !== 0) { ck($GLOBALS['fields'][10] === strval(($fields ? 10 : 0) + $amount), 'recipient total'); ck(!isset($GLOBALS['TOTAL_POINTS_CACHE'][10]) && $GLOBALS['POINT_INFO_CACHE'][10]['points_gained_given'] === intval($GLOBALS['fields'][10]), 'recipient caches'); if ($n === 2) { ck($GLOBALS['fields'][20] === strval(($fields ? 20 : 0) + $amount) && !isset($GLOBALS['TOTAL_POINTS_CACHE'][20]) && $GLOBALS['POINT_INFO_CACHE'][20]['points_gained_given'] === intval($GLOBALS['fields'][20]), 'mentor mirror'); } } ck(count($GLOBALS['promotions']) === ($forum_type === 'cns' && $amount !== 0 ? $n : 0), 'promotion callback'); });
}}}}}
foreach (array(-1, 0, 604799, 604800, 691200) as $age) {
    test_case('age ' . $age, function () use ($age) {
        reset_mentorr(); $GLOBALS['point_mentor'] = 20;
        ck(mentorr_reward_recipient(10, $GLOBALS['joined'] + $age) === (($age >= 0 && $age < 604800) ? 20 : null), 'registration window');
    });
}
foreach (array(array(10 => array(1)), array(10 => array(10)), array(10 => array(99)), array(10 => array(20, 20)), array(20 => array(10)), array(20 => array(30), 30 => array(20))) as $links) {
    test_case('bad assignment ' . json_encode($links), function () use ($links) {
        reset_mentorr(); $GLOBALS['point_mentor'] = 20; $GLOBALS['links'] = $links;
        system_gift_transfer('Fixture', 7, 10);
        ck($GLOBALS['fields'] === array(10 => '17') && count($GLOBALS['inserts']) === 1, 'learner only');
    });
}
foreach (array(array(10), array(20), array(10, 20)) as $muted) {
    test_case('muted ' . json_encode($muted), function () use ($muted) {
        reset_mentorr(); $GLOBALS['muted'] = $muted; register_fixture();
        ck(array_column($GLOBALS['notifications'], 3) === array_values(array_diff(array(10, 20), $muted)), 'recipient preferences');
        ck(count($GLOBALS['topics']) === 1 && count($GLOBALS['posts']) === 1, 'welcome still created');
    });
}
test_case('guest award', function () { reset_mentorr(); system_gift_transfer('Fixture', 7, 1, false); ck($GLOBALS['fields'] === array() && $GLOBALS['inserts'] === array(), 'guest skipped'); });
// Simulate a thrown exception after each captured operation. A retry here
// characterises the hook, not a recommendation to repeat a registration.
function welcome_snapshot() {
    return array_map(function ($key) { return count($GLOBALS[$key]); },
        array('inserts', 'events', 'topics', 'posts', 'notifications'));
}
foreach (array(
    'before assignment' => array(0, 0, 0, 0, 0),
    'members_mentors' => array(1, 0, 0, 0, 0),
    'chat_friends' => array(2, 0, 0, 0, 0),
    'topic' => array(2, 1, 1, 0, 0),
    'post' => array(2, 1, 1, 1, 0),
    'notice 10' => array(2, 1, 1, 1, 1),
    'notice 20' => array(2, 1, 1, 1, 2),
) as $stage => $expected) {
    test_case('welcome interruption ' . $stage, function () use ($stage, $expected) {
        reset_mentorr();
        interrupt_mentorr($stage, 'register_fixture');
        ck(!$GLOBALS['locked'] && welcome_snapshot() === $expected, 'partial welcome and lock release');
        register_fixture();
        $after = ($stage === 'before assignment') ? array(2, 1, 1, 1, 2) : $expected;
        ck(!$GLOBALS['locked'] && welcome_snapshot() === $after, 'replay respects recorded assignment');
        ck($GLOBALS['existing'] === 20, 'one mentor');
    });
}

foreach (array(
    'history 10' => array(1, 0, 0),
    'field 10' => array(1, 1, 0),
    'promotion 10' => array(1, 1, 1),
    'history 20' => array(2, 1, 1),
    'field 20' => array(2, 2, 1),
    'promotion 20' => array(2, 2, 2),
) as $stage => $expected) {
    test_case('gift interruption ' . $stage, function () use ($stage, $expected) {
        reset_mentorr();
        $GLOBALS['point_mentor'] = 20;
        interrupt_mentorr($stage, function () { system_gift_transfer('Fixture', 7, 10); });
        ck(array(count($GLOBALS['inserts']), count($GLOBALS['fields']), count($GLOBALS['promotions'])) === $expected, 'partial gift effects');
        ck(array_keys($GLOBALS['fields']) === array_slice(array(10, 20), 0, $expected[1]), 'learner before mentor');
    });
}
test_case('identical gifts are independent', function () {
    reset_mentorr();
    $GLOBALS['point_mentor'] = 20;
    system_gift_transfer('Fixture', 7, 10);
    system_gift_transfer('Fixture', 7, 10);
    ck($GLOBALS['fields'] === array(10 => '24', 20 => '34'), 'two credits per recipient');
    ck(count($GLOBALS['inserts']) === 4 && $GLOBALS['promotions'] === array(10, 20, 10, 20), 'two distinct calls');
});
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'failures' => $failures, 'limits' => 'Actual addon source and extracted actual Core Comcode/point_info/gift helper bodies; named DB/forum/config/language/points-field/topic/post/notification/promotion services. All effects captured in memory; SQL not executed. No real points/accounts/friendships/topics/messages, actual override loader/CMS/SQL/registration/expiry/permission/Tempcode/install/FPM/browser/security acceptance.')) . "\n";
exit($failures ? 1 : 0);
