<?php
/** CLI direct-source fixtures. Database, points, notifications and UI effects stay in memory. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1] ?? dirname(__DIR__, 3); $mode = $argv[2] ?? 'fixed';
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
$checks = 0; $cases = 0; $observed = array();
function check($ok, $label) { global $checks; if (!$ok) { throw new RuntimeException($label); } ++$checks; }
function boundary($name, $callback, $class, $part) {
    global $mode, $observed, $cases;
    $error = null; try { $callback(); } catch (Throwable $e) { $error = $e; }
    if ($mode === 'baseline') { check($error !== null && is_a($error, $class) && strpos($error->getMessage(), $part) !== false, $name); $observed[$name] = get_class($error) . ': ' . $error->getMessage(); }
    else { if ($error !== null) { throw $error; } check(true, $name); }
    ++$cases;
}
function cms_version_number() { return 10.0; }
function require_lang($name) {}
function require_code($name) {
    $GLOBALS['df']['loaded'][] = $name;
    if ($name === 'notifications' && !function_exists('do_notification_lang')) {
        eval('function do_notification_lang($key, ...$args) { return $key; } function dispatch_notification(...$args) { $GLOBALS["df"]["notifications"][] = $args; }');
    }
}
function get_value($name) { return $GLOBALS['df']['last']; }
function set_value($name, $value) { $GLOBALS['df']['saved'][] = array($name, $value); }
function addon_installed($name) { return $GLOBALS['df'][$name] ?? false; }
function get_table_prefix() { return 'fixture_'; }
function db_string_equal_to($key, $value) { return $key . "=''"; }
function db_function($name) { return 'RAND()'; }
function charge_member(...$args) { $GLOBALS['df']['charges'][] = $args; }
function get_site_name() { return 'Fixture site'; }
function get_lang($member) { return 'EN'; }
function do_lang($name, ...$args) { return $name; }
function do_lang_tempcode($name, ...$args) { return new Tempcode($name); }
function get_module_zone($name) { return 'adminzone'; }
function get_screen_title($name) { return new Tempcode($name); }
function get_forum_type() { return $GLOBALS['df']['forum']; }
function cns_require_all_forum_stuff() {}
function i_solemnly_declare($bits) {}
function set_helper_panel_tutorial($name) {}
function breadcrumb_set_self($name) {}
function comcode_lang_string($name) { return $name; }
function do_next_manager(...$args) { return new Tempcode('manager'); }
function do_image_thumb($image, $name) { return new Tempcode('image'); }
function map_table_screen($title, $values) { return $values; }
function get_member() { return 42; }
function is_guest() { return !empty($GLOBALS['df']['guest']); }
function get_session_id() { return $GLOBALS['df']['session'] ?? 'test'; }
function get_site_salt() { return 'fixture'; }
function generate_csrf_token() { return 'synthetic'; }
function csrf_filter_active() { return empty($GLOBALS['df']['exempt']); }
function cms_srv($key) { return $GLOBALS['df']['method'] ?? 'GET'; }
function form_input_hidden($key, $value) { $GLOBALS['df']['hidden'][$key] = $value; return new Tempcode(); }
$GLOBALS['CSRF_TOKENS'] = true;
function get_param_string($name, $default = false) { return $GLOBALS['df']['get'][$name] ?? $default; }
function get_param_integer($name, $default = false) { return $GLOBALS['df']['get'][$name] ?? $default; }
function post_param_string($name, $default = '') { return $GLOBALS['df']['post'][$name] ?? $default; }
function post_param_integer($name, $default = 0) { return $GLOBALS['df']['post'][$name] ?? $default; }
function post_param_image(...$args) { return $GLOBALS['df']['image']; }
function delete_upload(...$args) { $GLOBALS['df']['deleted_uploads'][] = $args; }
function get_custom_base_url() { return 'https://fixture.invalid'; }
function build_url($params, $zone, ...$args) { return new Tempcode('https://fixture.invalid/?' . http_build_query($params)); }
function do_template($name, $params) { return new Tempcode($name, $params); }
function escape_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function integer_format($i) { return strval($i); }
function available_points($member) { return $GLOBALS['df']['points']; }
function has_privilege($member, $name) { return $GLOBALS['df']['privilege']; }
function warn_exit($message) { throw new DomainException($message->evaluate()); }
function warn_screen($title, $message) { return new Tempcode('cannot-afford'); }
function redirect_screen($title, $url, $message) { return new Tempcode('redirect', array('message'=>$message->evaluate())); }
function form_input_line(...$args) { return new Tempcode('line'); }
function form_input_upload_multi_source($title, $desc, &$hidden, ...$args) { return new Tempcode('upload'); }
function form_input_tick(...$args) { return new Tempcode('tick'); }
function form_input_list_entry($value, $selected, $name) { return new Tempcode($name); }
class Tempcode { public $params; private $text; public function __construct($text = '', $params = array()) { $this->text = $text; $this->params = $params; } public function evaluate() { return $this->text; } public function attach($other) { $this->text .= $other->evaluate(); } }
class Standard_crud_module { public function get_entry_points($check_perms = true, $member_id = null, $support_crosslinks = true, $be_deferential = false) { return array('add'=>'ADD'); } public function pre_run($top_level = true, $type = null) { return null; } }
class Hook_Notification {}
class DisastrForum { public function get_guest_id() { return 1; } }
class DisastrDB {
    public function table_exists($name) { return $GLOBALS['df']['tables']; }
    public function get_table_prefix() { return 'fixture_'; }
    public function query($sql, ...$args) {
        $GLOBALS['df']['sql'][] = $sql;
        if (strpos($sql, 'chat_friends') !== false) { return $GLOBALS['df']['friends']; }
        if (strpos($sql, 'f_members') !== false) { return $GLOBALS['df']['random']; }
        return $GLOBALS['df']['diseases'];
    }
    public function query_select($table, $fields, $where, ...$args) {
        if ($table === 'diseases') { return array_values(array_filter($GLOBALS['df']['selected'], function ($row) use ($where) { return !array_diff_assoc($where ?? array(), $row); })); }
        if (isset($where['sick'])) { return $GLOBALS['df']['sick']; }
        if (isset($where['immunisation'])) { return $GLOBALS['df']['immunised']; }
        return $GLOBALS['df']['member_rows'];
    }
    public function query_insert($table, $values, ...$args) { $GLOBALS['df']['inserts'][] = array($table,$values); return 77; }
    public function query_update($table, $values, $where, ...$args) { $GLOBALS['df']['updates'][] = array($table,$values,$where); return 1; }
    public function query_delete($table, $where, ...$args) { $GLOBALS['df']['deletes'][] = array($table,$where); }
    public function create_table($name, $fields) { $GLOBALS['df']['schemas'][$name] = $fields; }
    public function drop_table_if_exists($name) { $GLOBALS['df']['drops'][] = $name; }
    public function alter_table_field(...$args) { $GLOBALS['df']['alters'][] = $args; }
}
function reset_fixture($extra = array()) {
    $disease = array('id'=>9,'name'=>'Fixture café <ill>','image'=>'fixture.png','cure'=>'Cure','cure_price'=>100,'immunisation'=>'Immunity','immunisation_price'=>50,'spread_rate'=>12,'points_per_spread'=>10,'last_spread_time'=>0,'enabled'=>1);
    $GLOBALS['df'] = $extra + array('tables'=>true,'last'=>null,'chat'=>false,'unvalidated'=>false,'diseases'=>array($disease),'selected'=>array($disease),'sick'=>array(array('member_id'=>42)),'friends'=>array(),'member_rows'=>array(),'immunised'=>array(),'random'=>array(),'get'=>array(),'post'=>array(),'points'=>1000,'privilege'=>false,'image'=>'uploads/disastr_addon/fixture.png','forum'=>'cns','loaded'=>array(),'charges'=>array(),'inserts'=>array(),'updates'=>array(),'notifications'=>array(),'saved'=>array(),'sql'=>array(),'schemas'=>array(),'drops'=>array(),'alters'=>array(),'deletes'=>array(),'deleted_uploads'=>array());
    $GLOBALS['SITE_DB'] = new DisastrDB(); $GLOBALS['FORUM_DB'] = new DisastrDB(); $GLOBALS['FORUM_DRIVER'] = new DisastrForum();
}
define('I_UNDERSTAND_SQL_INJECTION',1); define('I_UNDERSTAND_XSS',2); define('I_UNDERSTAND_PATH_INJECTION',4); define('A_FROM_SYSTEM_PRIVILEGED',-1);
reset_fixture();
foreach (array('sources_custom/hooks/systems/addon_registry/disastr.php','sources_custom/hooks/systems/cron/disastr.php','sources_custom/hooks/modules/pointstore/disastr.php','sources_custom/hooks/systems/page_groupings/disastr.php','sources_custom/hooks/systems/notifications/got_disease.php','adminzone/pages/modules_custom/admin_disastr.php') as $file) { require $root . '/' . $file; }
$r = new Hook_addon_registry_disastr(); check(count($r->get_file_list()) === 15, '15 payloads'); foreach ($r->get_file_list() as $file) { check(is_file($root . '/' . $file), 'payload exists'); }
check($r->get_version() === 10.0 && $r->get_chmod_array() === array('uploads/disastr_addon'), 'registry version/chmod');
check($r->get_dependencies()['requires'] === array('Cron','Conversr','points'), 'dependencies');
foreach (array('get_category','get_author','get_licence','get_description','get_default_icon') as $method) { check(is_string($r->$method()) && $r->$method() !== '', 'registry text'); }
check($r->get_applicable_tutorials() === array() && $r->get_copyright_attribution() === array(), 'registry arrays');
$cron = new Hook_cron_disastr();
foreach (array(array(), array(array('member_likes'=>42,'member_liked'=>1)), array(array('member_likes'=>42,'member_liked'=>42))) as $friends) {
    reset_fixture(array('chat'=>true,'friends'=>$friends)); boundary('empty-eligible-friends-' . count($observed), function () use ($cron) { $cron->run(); }, 'ValueError', 'array_rand');
    if ($mode === 'fixed') { check(count($GLOBALS['df']['charges']) === 1 && $GLOBALS['df']['notifications'] === array(), 'existing daily charge retained without friend infection'); }
}
// Fresh process: notifications must load before first friend message, not only at random initiation.
reset_fixture(array('chat'=>true,'friends'=>array(array('member_likes'=>42,'member_liked'=>43))));
boundary('notification-loader-order', function () use ($cron) { $cron->run(); }, 'Error', 'do_notification_lang');
if ($mode === 'fixed') { check(count($GLOBALS['df']['notifications']) === 1 && in_array('notifications',$GLOBALS['df']['loaded'],true), 'friend notification loaded and captured'); }
if ($mode === 'baseline') { echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'checks'=>$checks,'cases'=>$cases,'diagnostics'=>$observed),JSON_UNESCAPED_SLASHES) . "\n"; exit(0); }
require_code('notifications');
foreach (array(array('tables'=>false),array('last'=>time()),array('diseases'=>null),array('diseases'=>array()),array('sick'=>null)) as $extra) {
    reset_fixture($extra); $cron->run(); check($GLOBALS['df']['inserts'] === array() && $GLOBALS['df']['charges'] === array(), 'cron guards'); ++$cases;
}
foreach (array(false,true) as $chat) { foreach (array(false,true) as $unvalidated) { foreach (array('new','existing','immune') as $state) {
    $member_rows = $state === 'new' ? array() : array(array('immunisation'=>$state === 'immune' ? 1 : 0));
    reset_fixture(array('chat'=>$chat,'unvalidated'=>$unvalidated,'friends'=>array(array('member_likes'=>43,'member_liked'=>42)),'member_rows'=>$member_rows));
    $cron->run(); check(count($GLOBALS['df']['charges']) === 1, 'one daily charge');
    check(count($GLOBALS['df']['notifications']) === (($chat && $state !== 'immune') ? 1 : 0), 'friend immunisation respected');
    check(count($GLOBALS['df']['inserts']) === (($chat && $state === 'new') ? 1 : 0), 'new friend record');
    check(end($GLOBALS['df']['updates'])[0] === 'diseases', 'spread timestamp'); ++$cases;
}}}
foreach (array(false,true) as $existing) { foreach (array(false,true) as $unvalidated) {
    reset_fixture(array('sick'=>array(),'random'=>array(array('id'=>44)),'member_rows'=>$existing ? array(array('immunisation'=>0)) : array(),'unvalidated'=>$unvalidated));
    $cron->run(); check(count($GLOBALS['df']['notifications']) === 1 && $GLOBALS['df']['notifications'][0][4] === array(44), 'random recipient');
    check(count($GLOBALS['df']['inserts']) === ($existing ? 0 : 1), 'random insert/update');
    check((strpos(end($GLOBALS['df']['sql']),'m_validated=1') !== false) === $unvalidated, 'validation filter'); ++$cases;
}}
$shop = new Hook_pointstore_disastr(); reset_fixture(); $shop->init(); check(count($shop->info()) === 1, 'shop front');
reset_fixture(array('tables'=>false)); check($shop->info() === array(), 'absent shop table');
foreach (array(array(),array(array('sick'=>1,'cure'=>0,'immunisation'=>0)),array(array('sick'=>0,'cure'=>0,'immunisation'=>0)),array(array('sick'=>0,'cure'=>1,'immunisation'=>0)),array(array('sick'=>0,'cure'=>0,'immunisation'=>1))) as $rows) {
    reset_fixture(array('member_rows'=>$rows)); $result = $shop->action(); $html = $result->params['FIELDS'];
    check(strpos($html,'<ill>') === false, 'escaped disease name');
    check(strpos($html,'action_done') === false && (strpos($html,'type=confirm') !== false) === empty($rows[0]['immunisation']), 'read-only offers');
    check($result->evaluate() === 'POINTSTORE_DISASTR_DISEASES', 'shop template'); ++$cases;
}
reset_fixture(array('selected'=>array())); check(strpos($shop->action()->params['FIELDS'],'NO_DISASTR_ENTRIES_TO_DISPLAY') !== false,'empty shop'); ++$cases;
function offer_fixture($shop, $rows = array(), $privileged = false) {
    reset_fixture(array('get'=>array('disease'=>9),'member_rows'=>$rows,'privilege'=>$privileged));
    $form = $shop->confirm();
    check($form->evaluate() === 'POINTSTORE_CONFIRM_SCREEN' && strpos($form->params['ACTION'], '<ill>') === false, 'escaped confirmation');
    $GLOBALS['df']['post'] = $GLOBALS['df']['hidden'] + array('csrf_token'=>generate_csrf_token());
    $GLOBALS['df']['method'] = 'POST';
}
$infected = array(array('sick'=>1,'cure'=>0,'immunisation'=>0));
$cured = array(array('sick'=>0,'cure'=>1,'immunisation'=>0));
$immune = array(array('sick'=>0,'cure'=>0,'immunisation'=>1));
foreach (array(array(),$infected,$cured) as $rows) { foreach (array(false,true) as $privileged) {
    offer_fixture($shop,$rows,$privileged);
    if ($privileged) { $GLOBALS['df']['points'] = 0; }
    check($shop->action_done()->evaluate() === 'redirect','purchase return');
    $df = $GLOBALS['df'];
    check(count($df['charges']) === 1 && $df['charges'][0][1] === ($rows === $infected ? 100 : 50),'purchase price');
    $write = $rows ? $df['updates'][0] : $df['inserts'][0];
    check(($rows ? $write[2] : $write[1])['member_id'] === 42 && !array_diff_assoc(($rows === $infected ? $cured : $immune)[0],$write[1]),'purchase state'); ++$cases;
}}
foreach (array('method'=>'GET','guest'=>true,'exempt'=>true,'session'=>'changed','selected'=>array(),'member_rows'=>$immune,
               'stale'=>$infected,'enabled'=>0,'immunisation_price'=>51,'negative'=>-1,'csrf_token'=>'','wrong'=>'other','disastr_quote'=>'','disease'=>8,'points'=>0) as $field=>$value) {
    offer_fixture($shop);
    $df = &$GLOBALS['df'];
    switch ($field) {
        case 'stale': $df['member_rows'] = $value; break;
        case 'negative': $df['selected'][0]['immunisation_price'] = $value; break;
        case 'enabled': case 'immunisation_price': $df['selected'][0][$field] = $value; break;
        case 'wrong': $df['post']['csrf_token'] = $value; break;
        case 'csrf_token': case 'disastr_quote': case 'disease': $df['post'][$field] = $value; break;
        default: $df[$field] = $value;
    }
    try {
        $ret = $shop->action_done();
        check($field === 'points' && $ret->evaluate() === 'cannot-afford', 'accepted ' . $field);
    } catch (DomainException $e) { check($field !== 'points','unexpected denial'); }
    check(!$df['charges'] && !$df['updates'] && !$df['inserts'], 'no side effects ' . $field);
    unset($df); ++$cases;
}
$module = new Module_admin_disastr(); reset_fixture(); $module->install(); check(count($GLOBALS['df']['schemas']) === 2 && count($GLOBALS['df']['inserts']) === 7,'install schema and seeds'); ++$cases;
reset_fixture(); $module->install(2); check(count($GLOBALS['df']['alters']) === 2 && $GLOBALS['df']['inserts'] === array(),'upgrade'); ++$cases;
reset_fixture(); $module->install(3); check($GLOBALS['df']['alters'] === array(),'current upgrade'); ++$cases;
reset_fixture(); $module->uninstall(); check($GLOBALS['df']['drops'] === array('diseases','members_diseases'),'uninstall adapter'); ++$cases;
check($module->info()['version'] === 3 && isset($module->get_entry_points()['browse']),'module metadata');
foreach (array('cns','other') as $forum) { reset_fixture(array('forum'=>$forum)); check(($module->get_entry_points() === null) === ($forum !== 'cns'),'forum entries'); ++$cases; }
reset_fixture(array('get'=>array('type'=>'view','id'=>9))); check($module->pre_run() === null,'pre-run'); check($module->run_start('browse') instanceof Tempcode,'browse'); check($module->run_start('view')['CURE_PRICE'] === '100','view'); check($module->run_start('other') instanceof Tempcode,'other screen'); ++$cases;
foreach (array('view','fill_in_edit_form') as $method) { reset_fixture(array('selected'=>array())); try { $module->$method(9); throw new RuntimeException('missing admin row accepted'); } catch (DomainException $e) { check($e->getMessage() === 'MISSING_RESOURCE','admin missing row'); } ++$cases; }
reset_fixture(); check(count($module->get_form_fields()) === 2 && count($module->fill_in_edit_form('9')) === 2,'form defaults and row'); check($module->create_selection_list_entries()->evaluate() === 'Fixture café <ill>','selection'); ++$cases;
reset_fixture(); check($module->add_actualisation() === '77','add ID'); check($GLOBALS['df']['inserts'][0][1]['last_spread_time'] === 0,'new spread time'); ++$cases;
foreach (array(null,'uploads/disastr_addon/new.png') as $image) { reset_fixture(array('image'=>$image)); check($module->edit_actualisation('9') === null,'edit return'); check(array_key_exists('image',$GLOBALS['df']['updates'][0][1]) === ($image !== null),'optional image update'); ++$cases; }
reset_fixture(); $module->delete_actualisation('9'); check($GLOBALS['df']['deletes'] === array(array('diseases',array('id'=>9))),'delete row adapter'); ++$cases;
check((new Hook_page_groupings_disastr())->run()[0][2][2] === 'adminzone','navigation'); check(isset((new Hook_notification_got_disease())->list_handled_codes()['got_disease']),'notification metadata');
echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'checks'=>$checks,'cases'=>$cases,'payload_files'=>15,'diagnostics'=>$observed,'effects'=>'named in-memory adapters only'),JSON_UNESCAPED_SLASHES) . "\n";
