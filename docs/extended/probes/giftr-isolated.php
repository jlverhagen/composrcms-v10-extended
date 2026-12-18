<?php
/** Isolated direct-source Giftr checks. No CMS bootstrap, live SQL, points or notifications. */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
$root = $argv[1] ?? dirname(__DIR__, 3); $checks = 0; $cases = 0;
function ck($ok, $label) { global $checks; if (!$ok) { throw new RuntimeException($label); } ++$checks; }
class StopFixture extends RuntimeException {}
class Tempcode {
    public $name; public $params; public $parts = array();
    public function __construct($name = '', $params = array()) { $this->name = $name; $this->params = $params; }
    public function attach($x) { $this->parts[] = $x; }
    public function evaluate() { return $this->name; }
    public function handle_symbol_preprocessing() {}
}
class Standard_crud_module {
    public function get_entry_points($a = true, $b = null, $c = true, $d = false) { return array('add' => 'ADD'); }
    public function pre_run($a = true, $b = null) { return null; }
}
class Hook_Notification {}
class FixtureDB {
    public $rows = array(); public $exists = true; public $calls = array();
    public function table_exists($t) { return $this->exists; }
    public function get_table_prefix() { return 'fixture_'; }
    public function query_select($table, $fields, $map = null, ...$args) {
        $this->calls[] = array('select', $table, $map, $args);
        if ($table === 'giftr g') { return $this->rows['shop'] ?? array(); }
        if ($fields === array('DISTINCT category')) { return array(array('category' => 'Fixture')); }
        if ($table === 'giftr' && isset($map['enabled'])) {
            return array_values(array_filter($this->rows[$table] ?? array(), function ($r) use ($map) { return !array_diff_assoc($map, $r); }));
        }
        return $this->rows[$table] ?? array();
    }
    public function query_select_value($table, $field, $map) { if ($table === 'values_elective') { return $this->rows[$table][0]['the_value']; } return count($this->rows['shop'] ?? array()); }
    public function query_insert($t, $m, ...$args) {
        if ($t === 'values_elective') { $this->rows[$t] = array($m); return; }
        if (!empty($GLOBALS['fail_insert'])) { throw new RuntimeException('fixture insert'); }
        $this->calls[] = array('insert', $t, $m); return 501; }
    public function query_update($t, $m, $where, ...$args) {
        if ($t === 'values_elective') {
            if (array_diff_assoc($where,$this->rows[$t][0])) { return 0; }
            $this->rows[$t][0] = $m + $this->rows[$t][0];
            return 1;
        }
        $this->calls[] = array('update', $t, $m, $where); }
    public function query_delete($t, $where, ...$args) { $this->calls[] = array('delete', $t, $where); }
    public function create_table(...$a) { $this->calls[] = array('create', ...$a); }
    public function drop_table_if_exists(...$a) { $this->calls[] = array('drop', ...$a); }
    public function add_table_field(...$a) { $this->calls[] = array('add_field', ...$a); }
    public function alter_table_field(...$a) { $this->calls[] = array('alter_field', ...$a); }
    public function delete_table_field(...$a) { $this->calls[] = array('delete_field', ...$a); }
    public function rename_table(...$a) { $this->calls[] = array('rename', ...$a); }
}
class FixtureForum {
    public function get_username($id, $display = false) { return ($display ? 'Display ' : 'User ') . $id; }
    public function member_profile_url(...$a) { return new Tempcode('profile'); }
    public function member_pm_url(...$a) { return 'fixture-pm'; }
}
function reset_fixture() {
    global $cases; ++$cases;
    $GLOBALS['SITE_DB'] = new FixtureDB(); $GLOBALS['FORUM_DB'] = new FixtureDB(); $GLOBALS['FORUM_DRIVER'] = new FixtureForum();
    $GLOBALS['params'] = array(); $GLOBALS['effects'] = array(); $GLOBALS['guest'] = false; $GLOBALS['access'] = true; $GLOBALS['forum'] = 'cns'; $GLOBALS['points'] = 100; $GLOBALS['upload'] = 'uploads/giftr_addon/fixture.png';
}
function require_code($n) { $GLOBALS['effects'][] = array('require', $n); }
function require_lang($n) {}
function cms_version_number() { return 10.0; }
function get_param_string($n, $d = false) { return $GLOBALS['params'][$n] ?? $d; }
function get_param_integer($n, $d = false) { return $GLOBALS['params'][$n] ?? $d; }
function post_param_string($n, $d = false) { return $GLOBALS['params'][$n] ?? $d; }
function post_param_integer($n, $d = false) { return $GLOBALS['params'][$n] ?? $d; }
function either_param_string($n, $d = false) { return $GLOBALS['params'][$n] ?? $d; }
function do_lang($n, ...$a) { return $n; }
function do_lang_tempcode($n, ...$a) { return new Tempcode($n, $a); }
function do_notification_lang($n, ...$a) { $GLOBALS['effects'][] = array('message', $n, $a); return $n; }
function do_template($n, $p) { return new Tempcode($n, $p); }
function build_url($p, $z) { return new Tempcode('url', $p); }
function get_screen_title($n) { return new Tempcode($n); }
function internalise_own_screen($t) { return $t; }
function pagination(...$a) { return new Tempcode('pagination', $a); }
function integer_format($v) { return (string)$v; }
function collapse_1d_complexity($k, $rows) { return array_column($rows, $k); }
function get_custom_file_base() { global $root; return $root; }
function get_custom_base_url() { return 'https://fixture.invalid'; }
function get_member() { return 10; }
function is_guest($id = null) { return $id === 1 || $GLOBALS['guest']; }
function cms_srv($key) { return $GLOBALS['params']['method'] ?? 'POST'; }
function csrf_filter_active() { return true; }
function get_session_id() { return 'session'; }
function get_site_salt() { return 'fixture'; }
function generate_csrf_token() { return 'token'; }
function form_input_hidden($name,$value) { $GLOBALS['params'][$name]=$value; return new Tempcode($name); }
$GLOBALS['CSRF_TOKENS'] = true;
function has_actual_page_access(...$a) { return $GLOBALS['access']; }
function get_module_zone($n) { return 'site'; }
function get_page_zone(...$a) { return 'adminzone'; }
function get_forum_type() { return $GLOBALS['forum']; }
function get_lang($m) { return 'EN'; }
function escape_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function comcode_escape($s) { return $s; }
function warn_exit($m) { throw new StopFixture(is_object($m) ? $m->name : $m); }
function available_points($m) { return $GLOBALS['points']; }
function charge_member(...$a) { $GLOBALS['effects'][] = array('charge', $a); }
function dispatch_notification(...$a) { $GLOBALS['effects'][] = array('notify', $a); }
function redirect_screen(...$a) { return new Tempcode('redirect', $a); }
function paragraph($t) { return $t; }
function form_input_username(...$a) { return new Tempcode('username', $a); }
function form_input_text(...$a) { return new Tempcode('text', $a); }
function form_input_tick(...$a) { return new Tempcode('tick', $a); }
function form_input_line(...$a) { return new Tempcode('line', $a); }
function form_input_upload_multi_source(...$a) { return new Tempcode('upload', $a); }
function form_input_integer(...$a) { return new Tempcode('integer', $a); }
function form_input_list_entry(...$a) { return new Tempcode('entry', $a); }
function post_param_image(...$a) { $GLOBALS['effects'][] = array('upload'); return $GLOBALS['upload']; }
function delete_upload(...$a) { $GLOBALS['effects'][] = array('delete_upload', $a); }
function map_table_screen($t, $p) { return new Tempcode('map', $p); }
function do_next_manager(...$a) { return new Tempcode('manager', $a); }
function comcode_lang_string($s) { return $s; }
function i_solemnly_declare($v) {}
function set_helper_panel_tutorial($s) {}
function breadcrumb_set_self($s) {}
function cns_require_all_forum_stuff() {}
define('A_INSTANT_PT', 4); define('A_FROM_SYSTEM_UNPRIVILEGED', -2);
define('I_UNDERSTAND_SQL_INJECTION', 1); define('I_UNDERSTAND_XSS', 2); define('I_UNDERSTAND_PATH_INJECTION', 4);
foreach (array('sources_custom/hooks/systems/addon_registry/giftr.php', 'adminzone/pages/modules_custom/admin_giftr.php', 'sources_custom/hooks/modules/pointstore/giftr.php', 'sources_custom/hooks/modules/members/gifts.php', 'sources_custom/hooks/systems/notifications/gift.php', 'sources_custom/hooks/systems/page_groupings/giftr.php') as $file) { require $root . '/' . $file; }
function effects($type) { return array_values(array_filter($GLOBALS['effects'], function ($e) use ($type) { return $e[0] === $type; })); }
function calls($type) { return array_values(array_filter($GLOBALS['SITE_DB']->calls, function ($e) use ($type) { return $e[0] === $type; })); }
function gift() { return array('id'=>7, 'name'=>'Fixture gift', 'image'=>'data_custom/images/giftr/piano.jpg', 'price'=>10, 'popularity'=>2, 'enabled'=>1, 'category'=>'Fixture'); }
$shop = new Hook_pointstore_giftr(); $admin = new Module_admin_giftr(); $member = new Hook_members_gifts();
reset_fixture(); $reg = new Hook_addon_registry_giftr();
foreach (get_class_methods($reg) as $method) { $r = $reg->$method(); ck($r !== null, 'registry ' . $method); }
foreach ($reg->get_file_list() as $file) { ck(is_file($root . '/' . $file), 'payload exists ' . $file); }
ck(count(array_unique($reg->get_file_list())) === count($reg->get_file_list()), 'unique payloads');
reset_fixture(); $shop->init(); ck(count($shop->info()) === 1, 'shop enabled'); $GLOBALS['SITE_DB']->exists=false; ck($shop->info() === array(), 'shop absent');
foreach (array('', 'Fixture') as $category) { foreach (array(false, true) as $populated) {
    reset_fixture(); $GLOBALS['params']['category']=$category; $GLOBALS['params']['username']='Fixture User';
    if ($populated) { $g=gift(); $bad=$g; $bad['image']='missing-fixture.png'; $GLOBALS['SITE_DB']->rows['shop']=array($g,$bad); }
    $t=$shop->action(); ck($t->name === 'POINTSTORE_GIFTR_GIFTS', 'shop template'); ck(count($t->params['GIFTS']) === ($populated ? 2 : 0), 'shop rows');
    ck($t->params['CATEGORY'] === $category, 'category');
    if ($populated) { ck($t->params['GIFTS'][0]['IMAGE_URL'] !== '', 'existing image'); ck($t->params['GIFTS'][1]['IMAGE_URL'] === '', 'missing image'); ck($t->params['GIFTS'][0]['PRICE'] === '10', 'price'); }
    ck(calls('select')[0][2] === ($category === '' ? array('enabled'=>1) : array('enabled'=>1,'category'=>$category)), 'enabled/category selection');
} }
reset_fixture(); $GLOBALS['params']=array('gift'=>'7','username'=>'Fixture User'); $GLOBALS['SITE_DB']->rows['giftr']=array(gift()); $t=$shop->action_done(); ck($t->name==='FORM_SCREEN','form'); ck(count($t->params['FIELDS']->parts)===3,'three fields'); ck(!isset($t->params['URL']->params['gift']) && count($t->params['HIDDEN']->parts)===2,'gift and quote in POST');
foreach (array(0,1) as $anon) { foreach (array(0,10,11) as $balance) {
    reset_fixture(); $GLOBALS['params']=array('gift'=>7,'username'=>'Recipient','gift_message'=>'Fixture message','anonymous'=>$anon); $GLOBALS['points']=$balance; $GLOBALS['FORUM_DB']->rows['f_members']=array(array('id'=>11)); $GLOBALS['SITE_DB']->rows['giftr']=array(gift());
    $shop->action_done(); $GLOBALS['params']['csrf_token']='token';
    if ($balance<10) { try {$shop->action_done2(); throw new RuntimeException('expected unaffordable');} catch(StopFixture $e) {ck($e->getMessage()==='CANT_AFFORD','unaffordable');} ck(effects('charge')===array(),'no charge'); ck(calls('insert')===array(),'no gift'); ck(effects('notify')===array(),'no notification'); }
    else { $t=$shop->action_done2(); ck($t->name==='redirect','purchase redirect'); ck(count(effects('charge'))===1,'charge count'); ck(effects('charge')[0][1][1]===10,'charge amount'); $row=calls('insert')[0][2]; ck($row['to_member_id']===11 && $row['from_member_id']===10,'member mapping'); ck($row['gift_message']==='Fixture message' && $row['is_anonymous']===$anon,'message/anonymous'); $n=effects('notify')[0][1]; ck($n[0]==='gift' && $n[4]===array(11),'recipient'); ck($n[5]===($anon===0 ? 10 : A_FROM_SYSTEM_UNPRIVILEGED),'notification sender'); ck(effects('message')[0][1]===($anon===0 ? 'GIFT_EXPLANATION_MAIL':'GIFT_EXPLANATION_ANONYMOUS_MAIL'),'notification wording'); }
} }
foreach (array(false,true) as $has_member) { reset_fixture(); $GLOBALS['params']=array('gift'=>999,'csrf_token'=>'token'); if($has_member){$GLOBALS['FORUM_DB']->rows['f_members']=array(array('id'=>11));} try{$shop->action_done2();throw new RuntimeException('expected missing');}catch(StopFixture $e){ck($e->getMessage()===($has_member?'MISSING_RESOURCE':'MEMBER_NO_EXIST'),'missing resource');} ck(effects('charge')===array() && effects('notify')===array() && calls('insert')===array(),'missing no effects'); }
foreach (array('enabled'=>0,'price'=>-10,'repriced'=>11,'gift'=>9,'method'=>'GET','csrf_token'=>'','giftr_quote'=>'bad','anonymous'=>2,'recipient'=>1,'busy'=>1) as $field=>$value) {
    reset_fixture();
    $db=$GLOBALS['SITE_DB'];
    $db->rows['giftr']=array(gift());
    $GLOBALS['FORUM_DB']->rows['f_members']=array(array('id'=>11));
    $GLOBALS['params']=array('gift'=>7,'csrf_token'=>'token','username'=>'Recipient');
    $shop->action_done();
    switch ($field) {
        case 'price': case 'enabled': $db->rows['giftr'][0][$field]=$value; break;
        case 'repriced': $db->rows['giftr'][0]['price']=$value; break;
        case 'recipient': $GLOBALS['FORUM_DB']->rows['f_members'][0]['id']=1; break;
        case 'busy': $db->rows['values_elective']=array(array('the_name'=>'giftr_sender_10','the_value'=>'busy_other','date_and_time'=>time())); break;
        default: $GLOBALS['params'][$field]=$value;
    }
    try { $shop->action_done2(); throw new RuntimeException('accepted '.$field); } catch (StopFixture $e) {}
    ck(!effects('charge') && !effects('notify') && !calls('insert'), 'no side effects '.$field);
}
foreach (array(false,true) as $fail) {
    reset_fixture();
    $GLOBALS['fail_insert']=$fail;
    $GLOBALS['SITE_DB']->rows['giftr']=array(array('price'=>0)+gift());
    $GLOBALS['FORUM_DB']->rows['f_members']=array(array('id'=>11));
    $GLOBALS['params']=array('gift'=>7,'csrf_token'=>'token','username'=>'Recipient');
    $shop->action_done();
    try { $shop->action_done2(); ck(!$fail,'gift insert'); }
    catch (RuntimeException $e) { ck($fail && $e->getMessage()==='fixture insert','simulated failure'); }
    try { $shop->action_done2(); throw new RuntimeException('replay'); } catch (StopFixture $e) {}
    ck(count(effects('charge'))===($fail?0:1) && count(effects('notify'))===($fail?0:1),'free gift or failed insert');
    ck(strpos($GLOBALS['SITE_DB']->rows['values_elective'][0]['the_value'],'busy_')!==0,'claim released');
    $GLOBALS['fail_insert']=false;
}
foreach (array('-1','1.5','1e3','','2147483648') as $invalid) {
    foreach (array('add_actualisation','edit_actualisation') as $method) {
        reset_fixture();
        $GLOBALS['params']=array('name'=>'Fixture','category'=>'Test','price'=>$invalid);
        try { $admin->$method('7'); throw new RuntimeException('accepted invalid price'); }
        catch (StopFixture $e) { ck($e->getMessage()==='GIFTR_INVALID_PRICE','price warning'); }
        ck(!effects('upload') && !effects('delete_upload') && !calls('insert') && !calls('update'),'reject before upload and write');
    }
}
foreach (array('guest','denied','self','other') as $mode) { reset_fixture(); $GLOBALS['guest']=$mode==='guest'; $GLOBALS['access']=$mode!=='denied'; ck(count($member->run($mode==='self'?10:11))===($mode==='other'?1:0),'profile link '.$mode); }
reset_fixture(); ck(count($member->get_sections(11))===1,'empty profile wrapper');
foreach(array(0,1) as $anon){reset_fixture();$GLOBALS['SITE_DB']->rows['members_gifts']=array(array('gift_id'=>7,'is_anonymous'=>$anon,'from_member_id'=>10),array('gift_id'=>999,'is_anonymous'=>0,'from_member_id'=>10));$GLOBALS['SITE_DB']->rows['giftr']=array(gift());$t=$member->get_sections(11)[0];ck(count($t->params['GIFTS'])===2,'profile rows');ck($t->params['GIFTS'][0]['GIFT_EXPLANATION']->name===($anon===0?'GIFT_EXPLANATION':'GIFT_EXPLANATION_ANONYMOUS'),'profile explanation');ck($t->params['GIFTS'][0]['IMAGE_URL']!=='','profile image');}
reset_fixture(); $GLOBALS['SITE_DB']->rows['members_gifts']=array(array('gift_id'=>999)); ck($member->get_sections(11)[0]->params['GIFTS']===array(),'deleted gift skipped');
reset_fixture(); $admin->install(); ck(count(calls('create'))===2,'create tables');$seed=calls('insert')[0][2];ck(count($seed['name'])===21,'seed count');foreach($seed['image'] as $image){ck(is_file($root.'/'.rawurldecode($image)),'seed image');}ck(count($seed['category'])===21,'seed categories');
foreach(array(1,3,4,5) as $v){reset_fixture();$admin->install($v);ck(count(calls('create'))===0,'upgrade no create');ck(count(calls('add_field'))===($v<3?1:0),'category migration');ck(count(calls('rename'))===($v<5?1:0),'rename migration');ck(count(calls('delete_field'))===($v<4?1:0),'delete migration');}
reset_fixture();$admin->uninstall();ck(count(calls('drop'))===2,'drop tables');ck(effects('delete_upload')===array(),'uninstall preserves uploads');
reset_fixture();ck($admin->info()['version']===5,'version');ck(isset($admin->get_entry_points()['browse']),'entry points');$GLOBALS['forum']='other';ck($admin->get_entry_points()===null,'other forum hidden');try{$admin->run_start('browse');throw new RuntimeException('expected NO_CNS');}catch(StopFixture $e){ck($e->getMessage()==='NO_CNS','forum guard');}
reset_fixture();ck($admin->pre_run()===null,'pre-run');ck($admin->run_start('browse')->name==='manager','browse');ck($admin->run_start('other') instanceof Tempcode,'other action');
foreach(array(false,true) as $populated){reset_fixture();$GLOBALS['params']['id']=7;if($populated){$GLOBALS['SITE_DB']->rows['giftr']=array(gift());}$t=$admin->view();ck($t->name==='map','view');ck($t->params['PRICE']===($populated?'10':'0'),'view price');ck(count($admin->create_selection_list_entries()->parts)===($populated?1:0),'selection list');if($populated){ck(count($admin->fill_in_edit_form('7')[0]->parts)===5,'edit fields');}else{try{$admin->fill_in_edit_form('999');throw new RuntimeException('expected missing edit');}catch(StopFixture $e){ck($e->getMessage()==='MISSING_RESOURCE','missing edit');}}}
reset_fixture();ck(count($admin->get_form_fields()[0]->parts)===5,'new fields');$GLOBALS['params']=array('name'=>'Fixture','category'=>'Test','price'=>10,'enabled'=>1);ck($admin->add_actualisation()==='501','added ID');ck(calls('insert')[0][2]['image']===$GLOBALS['upload'],'upload captured');
foreach(array(null,'uploads/giftr_addon/new.png') as $upload){reset_fixture();$GLOBALS['upload']=$upload;$GLOBALS['params']=array('name'=>'Updated','category'=>'Test','price'=>11,'enabled'=>0);ck($admin->edit_actualisation('7')===null,'edit return');$map=calls('update')[0][2];ck(isset($map['image'])===($upload!==null),'retain/replace image');ck(calls('update')[0][3]===array('id'=>7),'update ID');ck(count(effects('delete_upload'))===1,'delete upload captured');}
reset_fixture();$admin->delete_actualisation('7');ck(calls('delete')[0][2]===array('id'=>7),'delete ID');ck(count(effects('delete_upload'))===1,'delete upload');
reset_fixture();$n=new Hook_notification_gift();ck($n->get_initial_setting('gift')===A_INSTANT_PT,'notification default');ck(isset($n->list_handled_codes()['gift']),'notification code');ck(count((new Hook_page_groupings_giftr())->run())===1,'navigation');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'diagnostics'=>array(),'limits'=>'Direct source with named in-memory DB/forum/points/notification/upload/language/template adapters; actual file existence checks only. No native CMS, SQL, real charges, messages, upload deletion, install/FPM/browser or authorization acceptance.'))."\n";
