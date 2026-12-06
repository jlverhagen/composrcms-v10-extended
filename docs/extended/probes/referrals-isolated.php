<?php
/** Direct addon and selected Core definitions; all external effects are captured. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $scratch = $argv[2]; $baseline = in_array('--baseline', $argv, true);
$checks = 0; $cases = 0; $failures = array(); $transforms = array();
if (!is_dir($scratch . '/config/text_custom')) { mkdir($scratch . '/config/text_custom', 0777, true); }
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($name, $fn) { ++$GLOBALS['cases']; try { $fn(); } catch (Throwable $e) { $GLOBALS['failures'][] = array('case' => $name, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
class StopFixture extends RuntimeException {}
class Tempcode { public $name; public $params; public $parts = array(); public function __construct($n = '', $p = array()) { $this->name = $n; $this->params = $p; } public function attach($t) { $this->parts[] = $t; } public function evaluate() { return $this->name; } public function evaluate_echo() { $GLOBALS['effects']['output'][] = $this; } }
class ForumFixture {
    public $missing = array(); public $emails = array(); public $groups = array(4);
    public function get_username($id, $display = false) { return in_array($id, $this->missing, true) ? null : ($display ? 'Display ' : 'User ') . $id; }
    public function get_member_email_address($id) { return $this->emails[$id] ?? ('member' . $id . '@example.invalid'); }
    public function get_members_groups($id) { return $this->groups; }
    public function get_guest_id() { return 0; }
    public function member_profile_url($id) { return 'https://fixture.invalid/member/' . $id; }
    public function member_profile_hyperlink($id, $x) { return 'member ' . $id; }
}
class DatabaseFixture {
    public $kind; public $calls = array(); public $exists = true; public $inviter = 13; public $override = null; public $difference = null; public $existing = null; public $qualified_count = 4; public $sql_result = null; public $invites = array(); public $report = array(); public $qualifications = array();
    public function __construct($kind) { $this->kind = $kind; }
    public function get_table_prefix() { return $this->kind . '_'; }
    public function table_exists($name) { $this->calls[] = array('exists', $name); return $this->exists; }
    public function create_table($name, $map) { $this->calls[] = array('create', $name, $map); }
    public function drop_table_if_exists($name) { $this->calls[] = array('drop', $name); }
    public function query_insert($table, $map, ...$args) { $this->calls[] = array('insert', $table, $map); return 77; }
    public function query_update($table, $map, $where, ...$args) { $this->calls[] = array('update', $table, $map, $where); }
    public function query_delete($table, $where, ...$args) { $this->calls[] = array('delete', $table, $where); }
    public function query_select($table, $fields, $where = null, ...$args) { $this->calls[] = array('select', $table, $fields, $where); if ($table === 'f_invites') { return $this->invites; } if ($table === 'referees_qualified_for') { return $this->qualifications; } return array(); }
    public function query_select_value($table, $field, $where = null, ...$args) { $this->calls[] = array('value', $table, $field, $where); return $field === 'COUNT(*)' ? $this->qualified_count : 42; }
    public function query_select_value_if_there($table, $field, $where = null, ...$args) { $this->calls[] = array('optional', $table, $field, $where); if ($table === 'f_invites') { return $this->inviter; } if ($table === 'f_members') { return 42; } if ($table === 'referrer_override') { return $field === 'o_is_qualified' ? $this->override : $this->difference; } if ($table === 'referees_qualified_for') { return $this->existing; } return null; }
    public function query_value_if_there($sql) { $this->calls[] = array('sql_value', $sql); return $this->sql_result; }
    public function query($sql, ...$args) { $this->calls[] = array('sql', $sql, $args); return $this->report; }
}
function get_custom_file_base() { return $GLOBALS['scratch'] . '/config'; }
function get_file_base() { return $GLOBALS['root']; }
function cms_version_number() { return 10.0; }
function get_forum_type() { return $GLOBALS['forum_type']; }
function require_code($name) { $GLOBALS['effects']['requires'][] = $name; }
function require_lang($name) { $GLOBALS['effects']['langs'][] = $name; }
function require_css($name) {}
function critical_error(...$args) { throw new StopFixture('critical:' . $args[0]); }
function get_member() { return $GLOBALS['member']; }
function is_guest($id) { return $id === 0; }
function has_zone_access($member, $zone) { return $GLOBALS['admin']; }
function has_privilege($member, $privilege) { return $GLOBALS['maintenance']; }
function get_param_string($key, $default = false) { return $GLOBALS['params'][$key] ?? $default; }
function get_param_integer($key, $default = false) { return $GLOBALS['params'][$key] ?? $default; }
function post_param_string($key, $default = false) { return $GLOBALS['post'][$key] ?? $default; }
function post_param_integer($key, $default = false) { return $GLOBALS['post'][$key] ?? $default; }
function cms_admirecookie($name, $default) { return $GLOBALS['cookie']; }
function cms_setcookie(...$args) { $GLOBALS['effects']['cookies'][] = $args; }
function cns_get_member_primary_group($id) { return 4; }
function addon_installed($name) { return in_array($name, $GLOBALS['addons'], true); }
function get_table_prefix() { return 'site_'; }
function db_string_equal_to($key, $value) { return $key . "='" . str_replace("'", "''", $value) . "'"; }
function db_string_not_equal_to($key, $value) { return $key . "<>''"; }
function do_lang($key, ...$args) { if (count($args) === 5 && $args[4] === false) { return $GLOBALS['lang_overrides'] ? $key : null; } return $key; }
function do_lang_tempcode($key, ...$args) { return new Tempcode($key, $args); }
function do_notification_lang($key, ...$args) { return $key; }
function dispatch_notification(...$args) { $GLOBALS['effects']['notifications'][] = $args; }
function comcode_escape($s) { return (string)$s; }
function escape_html($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function integer_format($n) { return (string)$n; }
function find_script($name) { return 'https://fixture.invalid/' . $name; }
function get_module_zone($name) { return 'adminzone'; }
function get_page_zone(...$args) { return 'adminzone'; }
function get_comcode_zone(...$args) { return 'adminzone'; }
function build_url($map, ...$args) { return new Tempcode('url', $map); }
function symbol_tempcode($name) { return new Tempcode('&fixture=1'); }
function make_string_tempcode($s) { return new Tempcode($s); }
function form_input_username(...$args) { return new Tempcode('username', $args); }
function form_input_hidden(...$args) { return new Tempcode('hidden', $args); }
function form_input_integer(...$args) { return new Tempcode('integer', $args); }
function form_input_list_entry(...$args) { return new Tempcode('entry', $args); }
function form_input_list(...$args) { return new Tempcode('list', $args); }
function get_screen_title(...$args) { return new Tempcode('title', $args); }
function do_template($name, $params) { return new Tempcode($name, $params); }
function redirect_screen(...$args) { return new Tempcode('redirect', $args); }
function log_it(...$args) { $GLOBALS['effects']['logs'][] = $args; }
function i_solemnly_declare($mask) {}
function warn_exit($message) { throw new StopFixture('warn:' . (is_object($message) ? $message->name : $message)); }
function inform_exit($message, ...$args) { throw new StopFixture('inform:' . $message->name); }
function access_denied(...$args) { throw new StopFixture('denied'); }
function can_arbitrary_groupby() { return false; }
function get_timezoned_date($time, ...$args) { return 'fixture date'; }
function get_site_name() { return 'Fixture'; }
function make_csv(...$args) { $GLOBALS['effects']['csv'][] = $args; }
function results_field_title($keys) { return new Tempcode('headers', $keys); }
function results_entry($row, $escape) { $GLOBALS['effects']['report_rows'][] = $row; return new Tempcode('row', $row); }
function results_table(...$args) { return new Tempcode('table', $args); }
function globalise($out, ...$args) { return $out; }
function find_all_hooks($system, $name) { return $GLOBALS['fire_hook'] ? array('fixture' => 'sources_custom') : array(); }
function object_factory($class, $allow = false) { return new $class(); }
class Hook_referrals_fixture { public function fire_referral(...$args) { $GLOBALS['effects']['hooks'][] = $args; } }
function calls($kind, $db = 'SITE_DB') { return array_values(array_filter($GLOBALS[$db]->calls, function ($c) use ($kind) { return $c[0] === $kind; })); }
function config_text($body) { $path = get_custom_file_base() . '/text_custom/referrals.txt'; if ($body === null) { if (is_file($path)) { unlink($path); } } else { file_put_contents($path, $body); } }
function reset_fixture($body = null) {
    $GLOBALS['SITE_DB'] = new DatabaseFixture('site'); $GLOBALS['FORUM_DB'] = new DatabaseFixture('forum'); $GLOBALS['FORUM_DRIVER'] = new ForumFixture();
    $GLOBALS['forum_type'] = 'cns'; $GLOBALS['member'] = 42; $GLOBALS['admin'] = true; $GLOBALS['maintenance'] = false; $GLOBALS['addons'] = array(); $GLOBALS['params'] = array('scheme' => 'standard_scheme', 'member_id' => 42); $GLOBALS['post'] = array(); $GLOBALS['cookie'] = ''; $GLOBALS['lang_overrides'] = false; $GLOBALS['fire_hook'] = false;
    $GLOBALS['effects'] = array('requires' => array(), 'langs' => array(), 'cookies' => array(), 'notifications' => array(), 'logs' => array(), 'csv' => array(), 'report_rows' => array(), 'output' => array(), 'hooks' => array());
    config_text($body === null ? "[global]\nvisible_referrer_field=0\nreferrer_cookies=0\n[standard_scheme]\ntitle=Fixture scheme\nreferrer_qualified_for__all=1\nreferral_trigger__join=1\n" : $body);
}
function load_class_definition($source, $name) {
    $tokens = token_get_all($source); $active = false; $depth = 0; $opened = false; $text = '';
    foreach ($tokens as $i => $token) {
        if (!$active && is_array($token) && $token[0] === T_CLASS) {
            $next = $i + 1; while (is_array($tokens[$next]) && $tokens[$next][0] === T_WHITESPACE) { ++$next; }
            if (is_array($tokens[$next]) && $tokens[$next][1] === $name) { $active = true; }
        }
        if ($active) { if (is_array($token) && in_array($token[0], array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES), true)) { ++$depth; } $piece = is_array($token) ? $token[1] : $token; $text .= $piece; if (!is_array($token)) { if ($token === '{') { ++$depth; $opened = true; } elseif ($token === '}') { --$depth; if ($opened && $depth === 0) { eval($text); return; } } } }
    }
    throw new RuntimeException('Missing Core class ' . $name);
}
define('A_FROM_SYSTEM_PRIVILEGED', -1); define('A_NA', 0); define('I_UNDERSTAND_SQL_INJECTION', 1); define('I_UNDERSTAND_XSS', 2); define('I_UNDERSTAND_PATH_INJECTION', 4);
$global = file_get_contents($root . '/sources/global.php'); preg_match('/function override_str_replace_exactly\(.*?\n\}/s', $global, $match); ck(isset($match[0]), 'actual Core replacement helper'); eval($match[0]);
$notification_source = file_get_contents($root . '/sources/notifications.php'); load_class_definition($notification_source, 'Hook_Notification'); load_class_definition($notification_source, 'Hook_notification__Staff');
require $root . '/sources_custom/referrals.php';
foreach (array('sources_custom/cns_join.php', 'sources_custom/hooks/systems/addon_registry/referrals.php', 'sources_custom/hooks/systems/startup/referrals.php', 'sources_custom/hooks/systems/page_groupings/referrals.php', 'sources_custom/hooks/modules/members/referrals.php', 'sources_custom/hooks/systems/notifications/referral.php', 'sources_custom/hooks/systems/notifications/referral_staff.php', 'sources_custom/hooks/systems/ecommerce/usergroup.php', 'sources_custom/hooks/systems/ecommerce/cart_orders.php', 'adminzone/pages/modules_custom/admin_referrals.php') as $file) { require $root . '/' . $file; }
reset_fixture();
tc('registry', function () use ($root) { $r = new Hook_addon_registry_referrals(); $files = $r->get_file_list(); ck(count($files) === 17 && count(array_unique($files)) === 17, '17 payloads'); foreach ($files as $file) { ck(is_file($root . '/' . $file), 'payload exists'); } ck($r->get_dependencies()['requires'] === array('cns_forum'), 'current Conversr dependency'); ck($r->get_version() === 10.0 && $r->get_chmod_array() === array() && $r->get_chmod_array(true) === array(), 'version/permissions'); foreach (array('get_author', 'get_category', 'get_description', 'get_licence', 'get_default_icon') as $m) { ck($r->$m() !== '', 'registry metadata'); } ck(count($r->get_copyright_attribution()) === 1 && $r->get_applicable_tutorials() === array(), 'attribution/tutorials'); });
foreach (array('cns', 'external') as $forum) { foreach (array(null, 0, 1) as $upgrade) { tc('install ' . json_encode(array($forum, $upgrade)), function () use ($forum, $upgrade) { reset_fixture(); $GLOBALS['forum_type'] = $forum; $GLOBALS['FORUM_DB']->invites = array(array('i_email_address' => 'new@example.invalid', 'i_time' => 123, 'i_inviter' => 13)); $r = new Hook_addon_registry_referrals(); $r->install($upgrade); ck(count(calls('create')) === ($upgrade === null ? 2 : 0), 'schema gate'); $insert = calls('insert'); ck(count($insert) === ($upgrade === null && $forum === 'cns' ? 1 : 0), 'only real schemes backfilled'); if ($insert) { ck($insert[0][2]['q_scheme_name'] === 'standard_scheme' && $insert[0][2]['q_referee'] === 42, 'backfill mapping'); } $r->uninstall(); ck(count(calls('drop')) === 2, 'captured table drops'); }); } }
if (!$baseline) {
    foreach (array('', '[broken', "orphan=value\n", "[global]\nreferrer_cookies=0\n[standard_scheme]\ntitle[]=bad\nreferrer_qualified_for__all=1\n", "referrer_cookies=0\nvisible_referrer_field=0\n[standard_scheme]\ntitle=Legacy\n") as $body) { tc('normalized config ' . $body, function () use ($body) { reset_fixture($body); $ini = get_referral_schemes(); ck(is_array($ini), 'safe config array'); foreach ($ini as $section) { ck(is_array($section), 'sections only'); foreach ($section as $value) { ck(!is_array($value), 'scalar settings'); } } if (strpos($body, 'title[]=') !== false) { ck(!isset($ini['standard_scheme']['title']), 'array setting ignored'); } if (strpos($body, 'Legacy') !== false) { ck($ini['global']['referrer_cookies'] === '0' && $ini['global']['visible_referrer_field'] === '0', 'legacy global flags retained'); } }); }
}
foreach (array('missing', 'malformed') as $mode) { foreach (array('awards', 'members', 'menu', 'install', 'join', 'startup') as $reader) { tc('invalid config ' . $mode . ' ' . $reader, function () use ($mode, $reader, $root) { reset_fixture(); config_text($mode === 'missing' ? null : '[broken'); if ($reader === 'awards') { assign_referral_awards(42, 'join'); ck(calls('insert') === array(), 'no qualification writes'); } elseif ($reader === 'members') { ck((new Hook_members_referrals())->run(42) === array(), 'no scheme links'); } elseif ($reader === 'menu') { ck(count((new Hook_page_groupings_referrals())->run()) === 1, 'setup link only'); } elseif ($reader === 'startup') { $GLOBALS['params']['keep_referrer'] = 'User 13'; (new Hook_startup_referrals())->run(); ck($GLOBALS['effects']['cookies'] === array(), 'no cookie from unavailable config'); } elseif ($reader === 'join') { ck(is_string(init__cns_join(file_get_contents($root . '/sources/cns_join.php'))), 'join transform remains available'); } else { $GLOBALS['FORUM_DB']->invites = array(array('i_email_address' => 'new@example.invalid', 'i_time' => 123, 'i_inviter' => 13)); (new Hook_addon_registry_referrals())->install(); ck(calls('insert') === array(), 'no backfill'); } }); } }
tc('global cookie flag', function () { reset_fixture(); $GLOBALS['params']['keep_referrer'] = 'User 13'; (new Hook_startup_referrals())->run(false, false, 0); ck($GLOBALS['effects']['cookies'] === array(), 'documented global cookie disable honored'); config_text("[global]\nreferrer_cookies=1\n"); (new Hook_startup_referrals())->run(); ck($GLOBALS['effects']['cookies'] === array(array('referrer', 'User 13')), 'cookie service captured'); });
tc('join transformations', function () use ($root, $scratch) { reset_fixture(); $out = init__cns_join(file_get_contents($root . '/sources/cns_join.php')); ck(strpos($out, '$hidden->attach(get_referrer_field(false));') !== false, 'global hidden field honored'); ck(strpos($out, "assign_referral_awards(\$member_id, 'join')") !== false && strpos($out, 'set_from_referrer_field();') !== false, 'join call sites'); file_put_contents($scratch . '/join-transformed.php', $out); });
tc('ecommerce transformations', function () use ($root, $scratch) { reset_fixture(); $usergroup = init__hooks__systems__ecommerce__usergroup(file_get_contents($root . '/sources/hooks/systems/ecommerce/usergroup.php')); ck(strpos($usergroup, "'usergroup_subscribe'") !== false && strpos($usergroup, "floatval(\$myrow['s_cost'])") !== false, 'paid group source transform'); file_put_contents($scratch . '/usergroup-transformed.php', $usergroup); $stock = file_get_contents($root . '/sources/hooks/systems/ecommerce/cart_orders.php'); $cart = init__hooks__systems__ecommerce__cart_orders($stock); ck(strpos($cart, "'misc_purchase'") !== false && strpos($cart, "'purchase_' .") !== false, 'cart source transform'); file_put_contents($scratch . '/cart-transformed.php', $cart); $GLOBALS['SITE_DB']->exists = false; ck(init__hooks__systems__ecommerce__cart_orders($stock) === $stock, 'missing table preserves cart source'); });
foreach (array(true, false) as $visible) { foreach (array('', '13', '999', 'Named referrer') as $value) { tc('field ' . json_encode(array($visible, $value)), function () use ($visible, $value) { reset_fixture(); $GLOBALS['params']['keep_referrer'] = $value; $GLOBALS['cookie'] = 'Cookie referrer'; $GLOBALS['FORUM_DRIVER']->missing = array(999); $out = get_referrer_field($visible); ck($out->name === ($visible ? 'username' : 'hidden'), 'field type'); $chosen = $value === '' ? 'Cookie referrer' : ($value === '13' ? 'User 13' : ($value === '999' ? '' : $value)); ck(($visible ? $out->params[3] : $out->params[1]) === $chosen, 'field selected value'); }); } }
foreach (array('', 'unknown', 'known') as $name) { tc('posted referrer ' . $name, function () use ($name) { reset_fixture(); $GLOBALS['post'] = array('referrer' => $name, 'email_address' => 'new@example.invalid'); $GLOBALS['FORUM_DB']->sql_result = $name === 'known' ? 13 : null; set_from_referrer_field(); $insert = calls('insert', 'FORUM_DB'); ck(count($insert) === ($name === 'known' ? 1 : 0), 'invite insert gate'); ck(count(calls('delete', 'FORUM_DB')) === count($insert), 'replacement delete captured'); if ($insert) { ck($insert[0][2]['i_inviter'] === 13 && $insert[0][2]['i_taken'] === 0, 'invite map'); } }); }
foreach (array(0, 13) as $member) { foreach (array(null, 0, 1) as $override) { foreach (array('OR', 'AND') as $logic) { tc('qualification ' . json_encode(array($member, $override, $logic)), function () use ($member, $override, $logic) { reset_fixture(); $GLOBALS['SITE_DB']->override = $override; $scheme = array('name' => 'standard_scheme', 'referrer_qualified_for__primary_group_4' => '1', 'referrer_qualification_logic' => $logic); $qualified = referrer_is_qualified($scheme, $member); ck($qualified === ($member !== 0 && ($override === null ? $logic === 'OR' : $override === 1)), 'preserved legacy group logic; AND default negative remains #198'); }); } } }
foreach (array(false, true) as $shopping) { foreach (array(null, 7) as $sql) { tc('event purchase qualification ' . json_encode(array($shopping, $sql)), function () use ($shopping, $sql) { reset_fixture(); $GLOBALS['addons'] = $shopping ? array('shopping') : array(); $GLOBALS['SITE_DB']->sql_result = $sql; $scheme = array('name' => 'standard_scheme', 'referrer_qualified_for__event' => 1, 'referrer_qualified_for__misc_purchase' => 1, 'referrer_qualified_for__purchase_4' => 0); ck(referrer_is_qualified($scheme, 13) === ($sql !== null), 'captured qualification query branch'); ck(count(calls('sql_value')) === ($shopping ? 3 : 1), 'known legacy per-product zero rule retained #198'); }); } }
foreach (array(false, true) as $raw) { tc('stats ' . (int)$raw, function () use ($raw) { reset_fixture(); $GLOBALS['FORUM_DB']->invites = array(array(), array()); $GLOBALS['SITE_DB']->difference = 2; ck(get_referral_scheme_stats_for(13, 'standard_scheme', $raw) === array($raw ? 4 : 6, 2), 'stats adapter values'); ck(calls('value')[0][3]['q_referee'] === 13, 'known q_referee lookup preserved, not counting correctness #198'); }); }
foreach (array('join', 'misc_purchase') as $trigger) { foreach (array(false, true) as $enabled) { foreach (array(false, true) as $already) { foreach (array(0, 1) as $qualified) { foreach (array(false, true) as $level) {
    tc('award branch ' . json_encode(array($trigger, $enabled, $already, $qualified, $level)), function () use ($trigger, $enabled, $already, $qualified, $level) { reset_fixture(); $GLOBALS['SITE_DB']->override = $qualified; $GLOBALS['fire_hook'] = true; $GLOBALS['lang_overrides'] = $level; $scheme = array('name' => 'standard_scheme', 'title' => 'Fixture', 'referral_trigger__' . $trigger => (int)$enabled, 'notify_if_non_qualified' => 1); if ($level) { $scheme['level_5'] = 'Award'; } $ok = _assign_referral_awards($trigger, 'standard_scheme', $scheme, 42, 'User 42', 'Display 42', 'member42@example.invalid', $already, 13, 'User 13', 'Display 13', 'member13@example.invalid', 4, 6); ck($ok === $enabled, 'trigger return'); $expected = $enabled && !$already; ck(count(calls('insert')) === ($expected ? 1 : 0) && count(calls('update', 'FORUM_DB')) === ($expected ? 1 : 0), 'captured award writes'); ck(count($GLOBALS['effects']['notifications']) === ($expected || (!$enabled && $trigger === 'join') ? 2 : 0), 'notification branch count'); ck(count($GLOBALS['effects']['hooks']) === 1, 'extension hook called'); });
} } } } }
foreach (array('normal', 'no_email', 'no_inviter', 'deleted_inviter', 'guest_inviter', 'already') as $mode) { tc('dispatcher ' . $mode, function () use ($mode) { reset_fixture(); if ($mode === 'no_email') { $GLOBALS['FORUM_DRIVER']->emails[42] = ''; } if ($mode === 'no_inviter') { $GLOBALS['FORUM_DB']->inviter = null; } if ($mode === 'deleted_inviter') { $GLOBALS['FORUM_DRIVER']->missing = array(13); } if ($mode === 'guest_inviter') { $GLOBALS['FORUM_DB']->inviter = 0; } if ($mode === 'already') { $GLOBALS['SITE_DB']->existing = 42; } assign_referral_awards(42, 'join'); ck(count(calls('insert')) === ($mode === 'normal' ? 1 : 0), 'dispatcher guard'); }); }
foreach (array(false, true) as $admin) { foreach (array(42, 99) as $target) { tc('member links ' . json_encode(array($admin, $target)), function () use ($admin, $target) { reset_fixture(); $GLOBALS['admin'] = $admin; $hook = new Hook_members_referrals(); $links = $hook->run($target); $tracking = $hook->get_tracking_details($target); $allowed = $admin || $target === 42; ck(count($links) === ($allowed ? ($admin ? 2 : 1) : 0), 'link ownership gate'); ck(count($tracking) === ($allowed ? 1 : 0), 'tracking ownership gate'); }); } }
tc('missing table and maintenance links', function () { reset_fixture(); $GLOBALS['SITE_DB']->exists = false; $hook = new Hook_members_referrals(); ck($hook->run(42) === array() && $hook->get_tracking_details(42) === array(), 'missing table guard'); $GLOBALS['SITE_DB']->exists = true; $GLOBALS['maintenance'] = true; ck(count($hook->get_tracking_details(42)) === 2, 'maintenance inviter details'); ck(count((new Hook_page_groupings_referrals())->run()) === 2, 'menu links'); });
tc('notification parents', function () { reset_fixture(); $member = new Hook_notification_referral(); $staff = new Hook_notification_referral_staff(); ck($member instanceof Hook_Notification && $staff instanceof Hook_notification__Staff, 'actual Core parents'); ck(array_keys($member->list_handled_codes()) === array('referral') && array_keys($staff->list_handled_codes()) === array('referral_staff') && $staff->get_initial_setting('referral_staff') === A_NA, 'notification metadata'); });
foreach (array('absent', 'global', 'untitled') as $scheme) { tc('admin scheme ' . $scheme, function () use ($scheme) { reset_fixture("[global]\n[untitled]\nreferrer_qualified_for__all=1\n"); $GLOBALS['params'] = array('type' => 'adjust', 'scheme' => $scheme, 'member_id' => 42); $module = new Module_admin_referrals(); if ($scheme === 'untitled') { $module->pre_run(); ck($module->scheme_title === 'untitled', 'optional title fallback'); } else { try { $module->pre_run(); ck(false, 'invalid scheme must stop'); } catch (StopFixture $e) { ck($e->getMessage() === 'warn:MISSING_RESOURCE', 'invalid admin scheme controlled'); } } }); }
tc('admin form and adjustment', function () { reset_fixture(); $GLOBALS['params']['type'] = 'adjust'; $GLOBALS['post'] = array('referrals_count' => 10, 'is_qualified' => null); $module = new Module_admin_referrals(); ck($module->info()['version'] === 1 && isset($module->get_entry_points()['browse']), 'module metadata'); $module->pre_run(); ck($module->adjust()->name === 'FORM_SCREEN', 'captured adjustment form'); ck($module->_adjust()->name === 'redirect', 'adjust result'); $insert = calls('insert'); ck(count($insert) === 1 && $insert[0][2]['o_referrals_dif'] === 6 && $insert[0][2]['o_is_qualified'] === null, 'captured adjustment values'); ck(count(calls('delete')) === 1 && count($GLOBALS['effects']['logs']) === 1, 'adjust replacement/log'); });
foreach (array(false, true) as $csv) { foreach (array(false, true) as $qualified) { foreach (array(null, 42) as $target) {
    tc('report ' . json_encode(array($csv, $qualified, $target)), function () use ($csv, $qualified, $target) { reset_fixture(); $GLOBALS['params'] = array('scheme' => 'standard_scheme', 'member_id' => $target, 'csv' => (int)$csv); $GLOBALS['maintenance'] = true; $GLOBALS['FORUM_DB']->report = array(array('time' => 100, 'referrer_id' => 13, 'referrer' => 'Inviter', 'referrer_email' => 'inviter@example.invalid', 'referee_id' => 42, 'referee' => 'Referee', 'referee_email' => 'referee@example.invalid', 'qualified' => (int)$qualified)); $GLOBALS['SITE_DB']->qualifications = array(array('q_time' => 120, 'q_action' => 'join')); $out = referrer_report_script(true); if ($csv) { ck($out === null && count($GLOBALS['effects']['csv']) === 1 && count($GLOBALS['effects']['csv'][0][0]) === ($qualified ? 2 : 1), 'captured CSV rows'); } else { ck($out->name === 'table' && count($GLOBALS['effects']['report_rows']) === ($qualified ? 2 : 1), 'captured HTML rows'); } });
} } }
tc('report permissions empty and adjustment', function () { reset_fixture(); $GLOBALS['admin'] = false; $GLOBALS['params']['member_id'] = 99; try { referrer_report_script(true); ck(false, 'must deny unrelated report'); } catch (StopFixture $e) { ck($e->getMessage() === 'denied', 'report denied'); } ck(calls('sql', 'FORUM_DB') === array(), 'no unauthorized query'); reset_fixture(); try { referrer_report_script(true); ck(false, 'empty must stop'); } catch (StopFixture $e) { ck($e->getMessage() === 'inform:NO_ENTRIES', 'empty controlled'); } $GLOBALS['SITE_DB']->difference = -2; ck(referrer_report_script(true)->name === 'table', 'negative adjustment report'); $GLOBALS['SITE_DB']->difference = 2; ck(referrer_report_script(true)->name === 'table', 'positive adjustment report'); });
tc('stock configuration consumers', function () use ($root) { reset_fixture(file_get_contents($root . '/text_custom/referrals.txt')); $out = init__cns_join(file_get_contents($root . '/sources/cns_join.php')); ck(strpos($out, '$fields->attach(get_referrer_field(true));') !== false, 'stock visible field'); assign_referral_awards(42, 'join'); ck(count(calls('insert')) === 1 && calls('insert')[0][2]['q_scheme_name'] === 'standard_scheme', 'stock scheme dispatch'); });
$icons = array(); foreach (array('24x24', '48x48') as $size) { $file = 'themes/default/images_custom/icons/' . $size . '/menu/referrals.png'; $dims = getimagesize($root . '/' . $file); ck(is_array($dims) && $dims[2] === IMAGETYPE_PNG && $dims[0] === (int)$size, 'native icon header'); $icons[] = array('path' => $file, 'width' => $dims[0], 'height' => $dims[1]); }
ck(strpos(file_get_contents($root . '/data_custom/referrer_report.php'), 'referrer_report_script();') !== false, 'static endpoint dispatch contract');
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'failures' => $failures, 'images' => $icons, 'baseline' => $baseline, 'limits' => 'Actual addon helpers/hooks/registry/admin report/adjustment code with native disposable INI files and selected actual Core override helper/notification-parent declarations. DB/forum/config/language/URL/form/Tempcode/cookie/notification/CSV/permission services are captured fixtures; SQL is not executed. Transformed stock join/usergroup/cart source is syntax-checked separately, not installed or executed as real workflows. Endpoint contract is static only. No real registrations/payments/points/cookies/mail/SQL/override loader/CMS/install/FPM/browser/report-count/qualification/CSV quoting/security/privacy correctness acceptance. Larger lifecycle/report/stat/SQL concerns remain #198.')) . "\n";
exit($failures ? 1 : 0);
