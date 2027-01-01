<?php
/** Community Billboard actual addon/Core Tempcode with owned SQLite and captured CMS services. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; $level = ob_get_level(); try { $f(); } catch (Throwable $e) { while (ob_get_level() > $level) { ob_end_clean(); } $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
function cms_version_number() { return 10.0; }
function get_option($s) { return $s === 'output_streaming' ? '0' : ($GLOBALS['options'][$s] ?? '1'); }
function get_param_integer($s, $default = 0) { return $default; }
function get_param_string($s, $default = '') { return $GLOBALS['get'][$s] ?? $default; }
function get_value($s) { return null; }
function require_code($s) { ck(in_array($s, array('symbols','symbols2','lang','urls','crypt','crud_module','community_billboard','global4','form_templates','notifications','permissions','points2','templates_donext','templates_results_table'), true), 'named loader '.$s); }
function addon_installed($s) { return $s==='community_billboard' ? $GLOBALS['installed'] : true; }
function user_lang() { return $GLOBALS['fixture_lang']; }
function fallback_lang() { return 'EN'; }
function get_charset() { return 'UTF-8'; }
function get_file_base() { return $GLOBALS['root']; }
function cms_preg_replace_safe($pattern, $replace, $subject) { $ret = preg_replace($pattern, $replace, $subject); if ($ret === null) { throw new RuntimeException('fixture PCRE failed'); } return $ret; }
function _local_ctype_hack($enter) {} // No locale mutation; only ASCII locale codes/charset are lowercased.
function scalar_fixture($v) { return is_object($v) ? $v->evaluate() : (is_array($v) ? implode('|',array_map('scalar_fixture',$v)) : (string)$v); }
function do_lang($name, $a=null, $b=null, $c=null, $lang=null, $error=true) { if($name==='dir')return 'ltr'; return $name . ($a===null?'':':'.scalar_fixture($a)) . ($b===null?'':':'.scalar_fixture($b)) . ($c===null?'':':'.scalar_fixture($c)); }

function running_script($name) { return false; }
function find_all_hooks($a, $b) { ck($a === 'systems' && $b === 'symbols', 'symbol hook discovery service'); return array(); }
function attach_message(...$args) { throw new RuntimeException('unexpected compiler message'); }
function fatal_exit($s) { throw new RuntimeException($s); }
function critical_error(...$args) { throw new RuntimeException('critical template error'); }
function warn_exit($s) { throw new DomainException(scalar_fixture($s)); }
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
$XSS_DETECT = false; $DEV_MODE = false; $SMART_CACHE = null; $ESCAPE_HTML_OUTPUT = array(); $KNOWN_TRUE_HTML = array();
$fixture_lang = 'EN';
// Initialize all three escaping replacement tables from the actual Core initializer statements.
foreach (array('PHP_REP_FROM', 'PHP_REP_TO', 'PHP_REP_TO_TWICE') as $table) {
    ck(preg_match('/^    \$' . $table . ' = .*;$/m', file_get_contents($root . '/sources/global3.php'), $match) === 1, 'Core escaping table ' . $table);
    eval($match[0]);
}
load_core_function($root . '/sources/global3.php', 'php_addslashes');
load_core_function($root . '/sources/global3.php', 'cms_mb_strtolower');
require $root . '/sources/tempcode.php';
require $root . '/sources/symbols.php';
require $root . '/sources/symbols2.php';
require $root . '/sources/tempcode_compiler.php';
init__symbols(); init__tempcode(); init__tempcode_compiler();


load_core_function($root.'/sources/global3.php','escape_html');
load_core_function($root.'/sources/global3.php','float_to_raw_string');
load_core_function($root.'/sources/global3.php','integer_format');
load_core_function($root.'/sources/global3.php','float_format');
load_core_function($root.'/sources/global3.php','cms_mb_strlen');
load_core_function($root.'/sources/global3.php','cms_mb_substr');
load_core_function($root.'/sources/global3.php','strip_html');
require $root.'/sources/crud_module.php';
function core_class($path,$name) {
    $ts=token_get_all(file_get_contents($path));
    for($i=0;$i<count($ts);$i++) {
        if(!is_array($ts[$i])||$ts[$i][0]!==T_CLASS)continue;
        $j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE)$j++;
        if(!is_array($ts[$j])||$ts[$j][1]!==$name)continue;
        $code='';$depth=0;$opened=false;
        for($j=$i;$j<count($ts);$j++) {
            $t=$ts[$j];$code.=is_array($t)?$t[1]:$t;
            if($t==='{'||(is_array($t)&&in_array($t[0],array(T_CURLY_OPEN,T_DOLLAR_OPEN_CURLY_BRACES),true))){$depth++;$opened=true;}
            if($t==='}'){$depth--;if($opened&&$depth===0){eval($code);return;}}
        }
    }throw new RuntimeException('Missing actual Core class '.$name);
}
core_class($root.'/sources/notifications.php','Hook_Notification');
core_class($root.'/sources/notifications.php','Hook_notification__Staff');
ck(preg_match("/define\\('A_NA', [^;]+;/",file_get_contents($root.'/sources/global3.php'),$constant)===1,'actual notification constant');eval($constant[0]);
$GLOBALS['SUPPRESS_ERROR_DEATH']=false;$SEMI_DEV_MODE=false;$LAX_COMCODE=false;
$source_root=($argv[2]??'current')==='current'?$root:$argv[2];
// Bind the addon's template boundary to the fixture; native Core do_template remains unchanged.
eval('namespace W15Community; function do_template($name,$params=array()){return \community_fixture_template($name,$params);}');
function addon_source($path) { $overlay=$GLOBALS['source_root'].'/'.$path;$file=is_file($overlay)?$overlay:$GLOBALS['root'].'/'.$path;eval('namespace W15Community; use \Tempcode; use \Standard_crud_module; use \Hook_notification__Staff;'.substr(file_get_contents($file),5)); }

$registry='sources_custom/hooks/systems/addon_registry/community_billboard.php';addon_source($registry);
addon_source('sources_custom/community_billboard.php');
foreach(array('sources_custom/hooks/systems/symbols/COMMUNITY_BILLBOARD.php','sources_custom/hooks/modules/pointstore/community_billboard.php','adminzone/pages/modules_custom/admin_community_billboard.php','sources_custom/hooks/blocks/main_staff_checklist/community_billboard.php','sources_custom/hooks/modules/admin_import_types/community_billboard.php','sources_custom/hooks/systems/notifications/pointstore_request_community_billboard.php','sources_custom/hooks/systems/page_groupings/community_billboard.php','sources_custom/hooks/systems/config/system_community_billboard.php','sources_custom/hooks/systems/config/community_billboard.php','sources_custom/hooks/systems/config/is_on_community_billboard_buy.php')as$path)addon_source($path);

foreach(get_declared_classes()as$class){if(str_starts_with($class,'W15Community\\'))class_alias($class,substr($class,strlen('W15Community\\')));}
function add_community_billboard_message(...$args){return \W15Community\add_community_billboard_message(...$args);}
function edit_community_billboard_message(...$args){return \W15Community\edit_community_billboard_message(...$args);}
function delete_community_billboard_message(...$args){return \W15Community\delete_community_billboard_message(...$args);}
function choose_community_billboard_message(...$args){return \W15Community\choose_community_billboard_message(...$args);}
function create_selection_list_community_billboard_messages(...$args){return \W15Community\create_selection_list_community_billboard_messages(...$args);}

function require_css($s){ck($s==='community_billboard','named CSS request');}
function require_lang($s){ck(in_array($s,array('community_billboard','pointstore'),true),'named language request');}
function get_site_name(){return 'Fixture & Site';}function is_mobile(...$a){return $GLOBALS['mobile'];}
function get_member(){return 2;}function get_site_default_lang(){return 'EN';}
function get_module_zone($m){return 'adminzone';}
function mixed(){return null;}function get_table_prefix(){return '';}
function build_url($map,...$a){return make_string_tempcode('https://fixture.invalid/?'.http_build_query($map));}
function protect_from_escaping($v){return $v;}
function get_translated_text($v){return (string)$v;}
function get_translated_tempcode($table,$row,$field){ck($table==='community_billboard','named translated field');return make_string_tempcode($row[$field]);}
function persistent_cache_get($key){ck($key==='COMMUNITY_BILLBOARD','named cache read');return $GLOBALS['cache'];}
function persistent_cache_set($key,$value){ck($key==='COMMUNITY_BILLBOARD','named cache write');$GLOBALS['cache']=$value;$GLOBALS['cache_sets'][]=$value;}
function persistent_cache_delete($key){ck($key==='COMMUNITY_BILLBOARD','named cache invalidation');$GLOBALS['cache']=null;$GLOBALS['cache_deletes']++;}
function insert_lang_comcode($field,$message,$level){ck($field==='the_message'&&$level===2,'captured Comcode insertion');return array($field=>$message);}
function lang_remap_comcode($field,$old,$message){ck($field==='the_message','captured language remap');return array($field=>$message);}
function delete_lang($message){$GLOBALS['deleted_lang'][]=$message;}
function log_it(...$args){$GLOBALS['logs'][]=$args;}
function prevent_double_submit(...$args){$GLOBALS['double_submit'][]=$args;}
function post_param_integer($k,$default=null){return $GLOBALS['post'][$k]??$default;}
function post_param_string($k,$default=''){return $GLOBALS['post'][$k]??$default;}
function available_points($member){ck($member===2,'named point balance');return $GLOBALS['points'];}
function is_guest($member){return $member===1;}
function has_actual_page_access($member,$page,$zone){ck($member===5&&$page==='admin_community_billboard'&&$zone==='adminzone','Billboard management access');return false;}
function has_privilege($member,$priv){ck($member===2&&$priv==='give_points_self','named privilege');return $GLOBALS['privileged'];}
function get_db_type(){return 'sqlite';}
function get_site_salt(){return 'fixture';}
function points_used($member){return $GLOBALS['MEMBER_CACHE_FIELD_MAPPINGS'][$member]['spent'] ??= $GLOBALS['spent'];}
function charge_member(...$args){
    $GLOBALS['charges'][]=$args;
    $GLOBALS['spent']+=$args[1];
    if ($GLOBALS['stop']==='charge') throw new RuntimeException('interrupted');
}
function dispatch_notification(...$args){ck($args[0]==='pointstore_request_community_billboard' && ($args[8]??false)===true,'no site-wide copy of unapproved text');$GLOBALS['notifications'][]=$args;if ($GLOBALS['stop']==='send') throw new RuntimeException('interrupted');}
function do_notification_lang(...$args){return do_lang(...$args);}
function comcode_escape($s){return $s;}
function get_screen_title($s){return make_string_tempcode($s);}
function warn_screen($title,$text){$GLOBALS['warnings'][]=scalar_fixture($text);return make_string_tempcode('WARN:'.scalar_fixture($text));}
function redirect_screen($title,$url,$text){$GLOBALS['redirects'][]=array($url,scalar_fixture($text));return make_string_tempcode('REDIRECT');}
function comcode_to_tempcode($s){return make_string_tempcode(escape_html($s));}
function paragraph($s){return make_string_tempcode('<p>'.scalar_fixture($s).'</p>');}
function form_input_hidden(...$args){$GLOBALS['hidden'][$args[0]]=$args[1];$GLOBALS['form_calls'][]=$args;return make_string_tempcode('HIDDEN');}
function form_input_line_comcode(...$args){$GLOBALS['form_calls'][]=$args;return make_string_tempcode('LINE');}
function form_input_integer(...$args){$GLOBALS['form_calls'][]=$args;return make_string_tempcode('INTEGER');}
function form_input_text(...$args){$GLOBALS['form_calls'][]=$args;return make_string_tempcode('TEXT');}
function form_input_tick(...$args){$GLOBALS['form_calls'][]=$args;return make_string_tempcode('TICK');}
function form_input_list_entry($id,$selected,$text){$GLOBALS['list_entries'][]=array($id,$selected,scalar_fixture($text));return make_string_tempcode('ENTRY:'.$id);}
function results_field_title(...$args){return make_string_tempcode('HEADER');}
function results_entry($cells,...$args){$GLOBALS['result_entries'][]=$cells;return make_string_tempcode('ROW');}
function results_table(...$args){$GLOBALS['results']=$args;return make_string_tempcode('TABLE');}
function either_param_integer($name,$default){return $default;}
function hyperlink($url,$label,...$args){return make_string_tempcode('LINK');}
function get_timezoned_date($t,...$args){return gmdate('Y-m-d',(int)$t);}
function staff_checklist_time_ago_and_due($seconds){return array(make_string_tempcode('DUE'),$seconds);}
function rename_config_option(...$args){$GLOBALS['renames'][]=$args;}
function comcode_lang_string($s){return make_string_tempcode($s);}
function do_next_manager(...$args){$GLOBALS['next_manager']=$args;return make_string_tempcode('NEXT');}
function log_hack_attack_and_exit($kind){throw new DomainException($kind);}
function community_fixture_template($name,$params=array()) {
    $GLOBALS['templates'][]=array('name'=>$name,'params'=>$params);
    $path=$GLOBALS['root'].'/themes/default/templates_custom/'.$name.'.tpl';
    if(in_array($name,array('COMMUNITY_BILLBOARD_DETAILS','COMMUNITY_BILLBOARD_STORE_LIST_LINE','POINTSTORE_COMMUNITY_BILLBOARD_SCREEN','POINTSTORE_COMMUNITY_BILLBOARD_2'),true)){
        return template_to_tempcode(file_get_contents($path),0,false,'W15_'.$name,'default','EN')->bind($params,'W15_'.$name);
    }
    return make_string_tempcode('STOCK:'.$name);
}
class ForumFixture { function is_super_admin($id){return true;} function member_profile_hyperlink($id){return make_string_tempcode('Fixture member '.strval($id));} }
class DBFixture {
    public $pdo;public $failQuery=false;public $queries=0;public $schema=array();public $writes=array();public $queueOverride=false;public $failChecklist=false;
    function __construct(){$this->pdo=new PDO('sqlite::memory:');$this->pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$this->pdo->exec('CREATE TABLE community_billboard(id INTEGER PRIMARY KEY AUTOINCREMENT,member_id INTEGER,the_message TEXT,days INTEGER,order_time INTEGER,activation_time INTEGER NULL,active_now INTEGER,notes TEXT,bb_token TEXT NOT NULL DEFAULT "")');
        $this->pdo->exec('CREATE TABLE billboard_orders(o_token TEXT PRIMARY KEY,o_member INTEGER,o_state TEXT,o_before INTEGER,o_time INTEGER,o_total INTEGER,o_payload TEXT,o_message TEXT,o_row INTEGER,o_days INTEGER,o_reviewer INTEGER)');
    }
    function table_exists($table){$q=$this->pdo->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name=?");$q->execute(array($table));return $q->fetchColumn()>0;}
    function where($map,&$values){$out=array();foreach($map??array()as$k=>$v){$out[]=$k.($v===null?' IS NULL':'=?');if($v!==null)$values[]=$v;}return $out===array()?'':' WHERE '.implode(' AND ',$out);}
    function query($sql,$max=null,$start=null,$fail=false){$this->queries++;if($this->failQuery){ck($fail===true,'actual suppressible query');return null;}return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);}
    function query_select($table,$fields,$map=null,$end='',$max=null,$start=null,$fail=false){if($fail){$this->queries++;if($this->failChecklist||$this->failQuery)return null;}$values=array();$sql='SELECT '.implode(',',$fields).' FROM '.$table.$this->where($map,$values).' '.$end;if($max!==null)$sql.=' LIMIT '.intval($max).' OFFSET '.intval($start??0);$q=$this->pdo->prepare($sql);$q->execute($values);return $q->fetchAll(PDO::FETCH_ASSOC);}
    function query_select_value($table,$field,$map=null){if($this->queueOverride!==false&&str_starts_with($field,'SUM('))return $this->queueOverride;$rows=$this->query_select($table,array($field),$map);return $rows===array()?null:array_values($rows[0])[0];}
    function add_table_field(...$args){$this->schema[]=['field',$args];}
    function query_select_value_if_there($table,$field,$map=null){if($table==='db_meta')return null;return $this->query_select_value($table,$field,$map);}
    function query_insert($table,$map,$id=false){$this->writes[]=array('insert',$map);$q=$this->pdo->prepare('INSERT INTO '.$table.' ('.implode(',',array_keys($map)).') VALUES ('.implode(',',array_fill(0,count($map),'?')).')');$q->execute(array_values($map));return $id?(int)$this->pdo->lastInsertId():null;}
    function query_update($table,$map,$where=null,$end='',$max=null){$this->writes[]=array('update',$map,$where);$values=array_values($map);$sql='UPDATE '.$table.' SET '.implode(',',array_map(function($k){return $k.'=?';},array_keys($map))).$this->where($where,$values);$q=$this->pdo->prepare($sql);$q->execute($values);return $q->rowCount();}
    function query_delete($table,$where,$end='',$max=null){$this->writes[]=array('delete',$where);$values=array();$q=$this->pdo->prepare('DELETE FROM '.$table.$this->where($where,$values));$q->execute($values);}
    function create_table(...$args){$this->schema[]=array('create',$args);}
    function create_index(...$args){$this->schema[]=array('index',$args);}
    function rename_table(...$args){$this->schema[]=array('rename',$args);}
    function alter_table_field(...$args){$this->schema[]=array('alter',$args);}
    function drop_table_if_exists($table){$this->schema[]=array('drop',$table);$this->pdo->exec('DROP TABLE IF EXISTS '.$table);}
}
class ModuleFixture extends Module_admin_community_billboard {
    function get_entry_rows($recache=false,$orderer=null,$where=null,$force_site_db=false,$join='',$max=null){$rows=$GLOBALS['SITE_DB']->query_select('community_billboard',array('*'),null,'ORDER BY '.$orderer);return array($rows,count($rows));}
}
function reset_fixture(){
    $GLOBALS['SITE_INFO']=['master_password'=>'fixture-only'];
    $GLOBALS['stop']='';$GLOBALS['spent']=0;$GLOBALS['MEMBER_CACHE_FIELD_MAPPINGS']=[2=>['spent'=>77]];$GLOBALS['hidden']=[];
    $GLOBALS['SITE_DB']=new DBFixture();$GLOBALS['FORUM_DRIVER']=new ForumFixture();
    $GLOBALS['cache']=null;$GLOBALS['cache_sets']=array();$GLOBALS['cache_deletes']=0;
    $GLOBALS['options']=array('system_community_billboard'=>'','community_billboard'=>'200','is_on_community_billboard_buy'=>'1','enable_staff_notes'=>'1');
    $GLOBALS['installed']=true;$GLOBALS['mobile']=false;$GLOBALS['points']=10000;$GLOBALS['privileged']=false;$GLOBALS['get']=array();$GLOBALS['post']=array();
    foreach(array('logs','charges','notifications','warnings','redirects','templates','deleted_lang','form_calls','list_entries','result_entries','renames','double_submit')as$k)$GLOBALS[$k]=array();
}
function seed($over=array()){$map=$over+array('member_id'=>2,'the_message'=>'Fixture message','days'=>3,'order_time'=>time()-100,'activation_time'=>null,'active_now'=>0,'notes'=>'Fixture notes');return $GLOBALS['SITE_DB']->query_insert('community_billboard',$map,true);}
function seed_rng($wanted){for($seed=0;$seed<100;$seed++){mt_srand($seed);if(mt_rand(0,1)===$wanted){mt_srand($seed);return;}}throw new RuntimeException('seed not found');}
reset_fixture();
tc('registry and public metadata',function()use($root){$r=new Hook_addon_registry_community_billboard();ck(count($r->get_file_list())===20,'20 registered payloads');foreach($r->get_file_list()as$p)ck(is_file($root.'/'.$p),'payload '.$p);ck($r->get_dependencies()['requires']===array('pointstore'),'pointstore dependency');ck($r->get_version()===10.01,'CMS version');ck($r->get_chmod_array()===array()&&$r->get_chmod_array(true)===array(),'no chmod declarations');foreach(array('get_author','get_description','get_category','get_licence','get_default_icon')as$m)ck(is_string($r->$m())&&$r->$m()!=='','metadata '.$m);ck(count($r->tpl_previews())===4,'four preview mappings');});
foreach(array('system_community_billboard'=>'','community_billboard'=>'200','is_on_community_billboard_buy'=>'1')as$name=>$default){tc('config '.$name,function()use($name,$default){$class='Hook_config_'.$name;$h=new $class();ck($h->get_details()['addon']==='community_billboard','addon owner');ck($h->get_default()===$default,'unchanged default');});}
tc('notification navigation import declarations',function(){$h=new Hook_notification_pointstore_request_community_billboard();ck($h instanceof Hook_notification__Staff,'actual notification parent');ck($h->get_initial_setting('pointstore_request_community_billboard')===A_NA,'unchanged default');ck(count($h->list_handled_codes())===1,'one code');foreach([1,5] as $denied){ck(!$h->member_could_potentially_enable('pointstore_request_community_billboard',$denied),'management required for subscription');ck(!$h->member_has_enabled('pointstore_request_community_billboard',$denied),'management required for existing subscription');}ck((new Hook_admin_import_types_community_billboard())->run()===array('community_billboard'=>'COMMUNITY_BILLBOARD_ARCHIVE'),'import mapping');ck(count((new Hook_page_groupings_community_billboard())->run())===1,'one navigation entry');});
foreach ([null,1,3,4,5] as $version) {
    tc('schema '.json_encode($version),function()use($version){
        reset_fixture();
        $db=$GLOBALS['SITE_DB'];
        if ($version===null || $version<5) $db->pdo->exec('DROP TABLE billboard_orders');
        $m=new ModuleFixture();
        $m->install($version);
        $ops=array_column($db->schema,0);
        $expected=$version===null?['create','index','create','index']:($version<4?['rename','alter','field','create','index']:($version===4?['field','create','index']:[]));
        if ($version===null) ck($db->schema[0][1][1]['bb_token']==='ID_TEXT','non-null reference');
        ck($ops===$expected,'upgrade steps '.json_encode($ops));
        $m->uninstall();
        ck(!$db->table_exists('community_billboard'),'empty table removed');
    });
}
foreach(array(0,1)as$validated){tc('helper add edit choose delete '.$validated,function()use($validated){reset_fixture();$a=add_community_billboard_message('First',2,'notes',$validated);$b=add_community_billboard_message('Second',5,'other',0);$rows=$GLOBALS['SITE_DB']->query_select('community_billboard',array('*'));ck(count($rows)===2,'inserted owned rows');ck($rows[0]['active_now']===$validated,'initial validation');choose_community_billboard_message($b);$rows=$GLOBALS['SITE_DB']->query_select('community_billboard',array('*'));ck($rows[0]['active_now']===0&&$rows[1]['active_now']===1,'single active message');ck(abs($rows[1]['activation_time']-time())<=5,'native activation time');edit_community_billboard_message($b,'Edited','changed',0);ck($GLOBALS['SITE_DB']->query_select_value('community_billboard','the_message',array('id'=>$b))==='Edited','remapped message');ck($GLOBALS['SITE_DB']->query_select_value('community_billboard','active_now',array('id'=>$b))===0,'deactivated');delete_community_billboard_message($a);ck(count($GLOBALS['SITE_DB']->query_select('community_billboard',array('*')))===1,'one owned row removed');ck($GLOBALS['deleted_lang']===array('First'),'language deletion captured');ck(count($GLOBALS['logs'])>=5&&$GLOBALS['cache_deletes']>=3,'log/cache services reached');});}
foreach(array(0,1)as$random){tc('symbol suppressed query failure '.$random,function()use($random){reset_fixture();$GLOBALS['options']['system_community_billboard']='Fallback';seed_rng($random);if($random===0)$GLOBALS['options']['system_community_billboard']='';$GLOBALS['SITE_DB']->failQuery=true;ck((new Hook_symbol_COMMUNITY_BILLBOARD())->run(array())===$GLOBALS['options']['system_community_billboard'],'safe existing fallback on no result set');ck($GLOBALS['cache_sets']===array(),'failed query not cached');});}
foreach(array('', 'System & message')as$system){foreach(array(0,1)as$random){foreach(array('cold-empty','cold-active','expired','warm-false','warm-message','disabled','missing-table')as$scenario){tc('symbol '.json_encode(array($system,$random,$scenario)),function()use($system,$random,$scenario){reset_fixture();$GLOBALS['options']['system_community_billboard']=$system;if($scenario==='disabled')$GLOBALS['installed']=false;if($scenario==='missing-table')$GLOBALS['SITE_DB']->pdo->exec('DROP TABLE community_billboard');if($scenario==='cold-active')seed(array('active_now'=>1,'activation_time'=>time()-10,'the_message'=>'Active message'));if($scenario==='expired')seed(array('active_now'=>1,'activation_time'=>time()-4*86400,'days'=>1));if($scenario==='warm-false')$GLOBALS['cache']=false;if($scenario==='warm-message')$GLOBALS['cache']=make_string_tempcode('Cached message');$before=$GLOBALS['SITE_DB']->queries;seed_rng($random);$out=(new Hook_symbol_COMMUNITY_BILLBOARD())->run(array());if(in_array($scenario,array('disabled','missing-table'),true)){ck($out==='','unavailable addon empty');return;}$use=($random===1||$system==='');$expected=$system;if($use&&$scenario==='cold-active')$expected='_COMMUNITY_MESSAGE:Active message';ck($out===$expected,'native branch and cache behavior');ck($GLOBALS['SITE_DB']->queries-$before===($use?1:0),'cold query count');});}}}
foreach(array(null,0,3)as$queue){tc('pointstore queue '.json_encode($queue),function()use($queue){reset_fixture();if($queue!==null)$GLOBALS['SITE_DB']->queueOverride=(string)$queue;$h=new Hook_pointstore_community_billboard();$h->init();ck(count($h->info())===1,'enabled shop front');$html=$h->community_billboard()->evaluate('EN');ck(strpos($html,'COMMUNITY_BILLBOARD_C:'.($queue??0))!==false,'native nullable/numeric queue formatting');ck(strpos($html,'https://fixture.invalid/?')!==false,'native escaped URL output');});}
foreach(array(false,true)as$priv){foreach(array(0,200,10000)as$points){foreach(array(1,2,7)as$days){tc('purchase '.json_encode(array($priv,$points,$days)),function()use($priv,$points,$days){reset_fixture();$GLOBALS['privileged']=$priv;$GLOBALS['points']=$points;$GLOBALS['post']=array('days'=>$days,'message'=>'Fixture purchase');$h=new Hook_pointstore_community_billboard();$h->_community_billboard();$h->__community_billboard();$GLOBALS['post']+=$GLOBALS['hidden'];$h->___community_billboard();$allowed=$priv||$points>=200*$days;ck(count($GLOBALS['charges'])===($allowed?1:0),'captured charge count');ck(count($GLOBALS['notifications'])===($allowed?1:0),'captured notification count');ck(count($GLOBALS['SITE_DB']->query_select('community_billboard',array('*')))===($allowed?1:0),'owned purchase row count');if($allowed){ck($GLOBALS['charges'][0][1]===200*$days,'positive exact charge');ck(count($GLOBALS['redirects'])===1,'completion redirect');}else{ck(count($GLOBALS['warnings'])===2,'preview and final affordability checks');}});}}}
foreach(array(-3,-1,0)as$days){foreach(array(false,true)as$priv){foreach(array(0,10000)as$points){tc('reject final nonpositive days '.json_encode(array($days,$priv,$points)),function()use($days,$priv,$points){reset_fixture();$GLOBALS['post']=array('days'=>$days,'message'=>'Invalid duration');$GLOBALS['privileged']=$priv;$GLOBALS['points']=$points;$h=new Hook_pointstore_community_billboard();$h->__community_billboard();$h->___community_billboard();ck(count($GLOBALS['warnings'])===2,'both actions reject invalid days');ck($GLOBALS['SITE_DB']->writes===array()&&$GLOBALS['charges']===array()&&$GLOBALS['notifications']===array(),'no invalid-duration side effects');});}}}
tc('disabled purchases inert',function(){reset_fixture();$GLOBALS['options']['is_on_community_billboard_buy']='0';$h=new Hook_pointstore_community_billboard();ck($h->info()===array(),'no shop front');foreach(array('community_billboard','_community_billboard','__community_billboard','___community_billboard')as$m){ck($h->$m()->evaluate()==='','disabled action empty');}ck($GLOBALS['SITE_DB']->writes===array()&&$GLOBALS['notifications']===array()&&$GLOBALS['charges']===array(),'no disabled effects');});
foreach(array('','Short & <text>',str_repeat('abc ',25))as$message){tc('selection entries '.strlen($message),function()use($message){reset_fixture();seed(array('the_message'=>$message));$out=create_selection_list_community_billboard_messages();ck($out instanceof Tempcode&&count($GLOBALS['list_entries'])===1,'native selection list');$html=$GLOBALS['list_entries'][0][2];ck(strpos($html,'NOT_USED_PREVIOUSLY')!==false,'no active row unused label');if(strlen($message)>50)ck(strpos($html,'&hellip;')!==false,'native plain text truncation');});}
tc('null activation remains queued',function(){reset_fixture();seed(array('active_now'=>1,'activation_time'=>time()-10));seed(array('the_message'=>'Queued'));create_selection_list_community_billboard_messages();ck(strpos($GLOBALS['list_entries'][1][2],'NOT_USED_PREVIOUSLY')!==false,'queue status');});
foreach(array(false,true)as$notes){tc('admin fields and actualisers '.intval($notes),function()use($notes){reset_fixture();$GLOBALS['options']['enable_staff_notes']=$notes?'1':'0';$m=new ModuleFixture();ck($m instanceof Standard_crud_module,'actual Core parent');ck($m->info()['version']===5&&count($m->get_entry_points())===1,'module metadata');$m->run_start('other');$fields=$m->get_form_fields();ck(count($GLOBALS['form_calls'])===($notes?4:3),'conditional field count');$GLOBALS['post']=array('message'=>'Admin content','days'=>4,'validated'=>1,'notes'=>'notes');$id=$m->add_actualisation();ck(ctype_digit($id),'actualiser string id');$form=$m->fill_in_edit_form($id);ck(count($form)===4&&strpos($form[3]->evaluate(),'Fixture member 2')!==false,'native details template');$GLOBALS['post']['message']='Changed';$GLOBALS['post']['validated']=0;$GLOBALS['post']+=$GLOBALS['hidden'];$m->edit_actualisation($id);ck($GLOBALS['SITE_DB']->query_select_value('community_billboard','the_message',array('id'=>(int)$id))==='Changed','actualiser edit');$m->delete_actualisation($id);ck($GLOBALS['SITE_DB']->query_select('community_billboard',array('*'))===array(),'actualiser delete');try{$m->fill_in_edit_form('999');throw new RuntimeException('missing row accepted');}catch(DomainException$e){ck(strpos($e->getMessage(),'MISSING_RESOURCE')!==false,'missing row warning');}});}
foreach(array('the_message','days','order_time','member_id')as$field){foreach(array('ASC','DESC')as$direction){tc('admin selection '.$field.' '.$direction,function()use($field,$direction){reset_fixture();seed();seed(array('the_message'=>'Second','active_now'=>1,'activation_time'=>time()-50));$GLOBALS['get']['sort']=$field.' '.$direction;$m=new ModuleFixture();$result=$m->create_selection_list_choose_table(array('page'=>'admin_community_billboard','type'=>'edit'));ck(count($GLOBALS['result_entries'])===2&&$result[1]===false,'actual row rendering and no reorder');ck(count($GLOBALS['result_entries'][0])===6,'six columns');});}}
foreach(array('days','id ASC','days DROP','days ASC;')as$sort){tc('admin sort rejection '.$sort,function()use($sort){reset_fixture();$GLOBALS['get']['sort']=$sort;try{(new ModuleFixture())->create_selection_list_choose_table(array());throw new RuntimeException('unsafe sort accepted');}catch(DomainException$e){ck(true,'sort rejected before fixture SQL');}});}
foreach(array('absent','no-table','empty','queued','active-future','active-past','suppressed')as$scenario){tc('checklist '.$scenario,function()use($scenario){reset_fixture();if($scenario==='absent')$GLOBALS['installed']=false;if($scenario==='no-table')$GLOBALS['SITE_DB']->pdo->exec('DROP TABLE community_billboard');if($scenario==='queued')seed();if(str_starts_with($scenario,'active-'))seed(array('active_now'=>1,'activation_time'=>time()+($scenario==='active-future'?100:-4*86400),'days'=>1));if($scenario==='suppressed')$GLOBALS['SITE_DB']->failChecklist=true;$out=(new Hook_checklist_community_billboard())->run();if(in_array($scenario,array('absent','no-table','suppressed'),true)){ck($out===array(),'unavailable checklist empty');}else{ck(count($out)===1&&count($out[0])===4,'checklist tuple');if($scenario==='queued')ck($out[0][1]===0,'queued message is due');if($scenario==='active-future')ck($out[0][1]===0,'future inactive');if($scenario==='active-past')ck($out[0][1]===0,'expired deadline');}});}
foreach(array(false,true)as$mobile){foreach(array(false,true)as$optional){tc('native details template '.intval($mobile).intval($optional),function()use($mobile,$optional){reset_fixture();$GLOBALS['mobile']=$mobile;$p=array('USERNAME'=>make_string_tempcode('Fixture member'),'DAYS_ORDERED'=>'4','DATE'=>'2026-12-05');if($optional)$p+=array('MESSAGE'=>'<strong>Fixture message</strong>','DAYS'=>'2');$out=community_fixture_template('COMMUNITY_BILLBOARD_DETAILS',$p)->evaluate('EN');ck(strpos($out,'Fixture member')!==false,'details metadata');ck((strpos($out,'<colgroup>')!==false)===!$mobile,'actual mobile branch');ck((strpos($out,'<strong>Fixture message</strong>')!==false)===$optional,'optional raw message branch preserved');});}}
reset_fixture();tc('pointstore templates empty link',function(){foreach(array('','https://fixture.invalid/?a=1&b=2')as$url){$out=community_fixture_template('POINTSTORE_COMMUNITY_BILLBOARD_2',array('COMMUNITY_BILLBOARD_URL'=>$url))->evaluate('EN');ck((strpos($out,'<a ')!==false)===($url!==''),'native empty link condition');if($url!=='')ck(strpos($out,'a=1&amp;b=2')!==false,'native link escape');}});
tc('paid interval and admin adjustments',function(){
    reset_fixture();
    $id=seed(['active_now'=>1,'activation_time'=>100,'days'=>1]);
    $rows=\W15Community\billboard_active_rows();
    foreach ([99=>false,100=>true,86499=>true,86500=>false] as $now=>$visible) {
        ck((\W15Community\billboard_current($rows,$now)!==null)===$visible,'boundary');
    }
    $rev=\W15Community\billboard_revision($rows[0]);
    edit_community_billboard_message($id,'Updated',null,1,5,$rev);
    $after=\W15Community\billboard_active_rows()[0];
    ck($after['days']===5 && $after['activation_time']===100 && $after['notes']==='Fixture notes','preserve start and notes');
    ck(!$GLOBALS['charges']&&!$GLOBALS['notifications'],'no financial effects');
    try {edit_community_billboard_message($id,'Stale',null,1,1,$rev);ck(false,'stale edit');}catch(DomainException $e){ck(str_contains($e->getMessage(),'BILLBOARD_CHANGED'),'conflict');}
    seed(['active_now'=>1,'activation_time'=>time()]);
    ck(\W15Community\billboard_current(\W15Community\billboard_active_rows(),time())===null,'ambiguous display');
});
foreach (['-1','200x','', '1.5','2147483648','1073741824'] as $price) {
    tc('invalid price '.$price,function()use($price){
        reset_fixture();$GLOBALS['options']['community_billboard']=$price;
        ck(\W15Community\billboard_price(2)===null,'reject invalid or overflowing charge');
    });
}
foreach (['free','paid','reprice','charge','send','overspend'] as $scenario) {
    tc('order '.$scenario,function()use($scenario){
        reset_fixture();
        if ($scenario==='free') $GLOBALS['options']['community_billboard']='0';
        $shop=new Hook_pointstore_community_billboard();
        $GLOBALS['post']=['days'=>'2','message'=>'Test message'];
        $shop->__community_billboard();
        $GLOBALS['post']+=$GLOBALS['hidden'];
        if ($scenario==='reprice') $GLOBALS['options']['community_billboard']='201';
        if ($scenario==='overspend') $GLOBALS['points']=0;
        $GLOBALS['stop']=$scenario;
        try {$shop->___community_billboard();}catch(RuntimeException $e){ck($e->getMessage()==='interrupted','injected interruption');}
        $GLOBALS['stop']='';
        $shop->___community_billboard();
        $db=$GLOBALS['SITE_DB'];
        if (in_array($scenario,['reprice','overspend'])) {
            ck(!$db->writes&&!$GLOBALS['charges']&&!$GLOBALS['notifications'],'rejected before writes');
            return;
        }
        $state=$db->query_select_value('billboard_orders','o_state');
        ck($db->query_select_value('billboard_orders','o_before')===0,'discard pre-lock custom fields');
        ck(count($GLOBALS['charges'])===($scenario==='free'?0:1),'no duplicate debit');
        ck(count($GLOBALS['notifications'])===($scenario==='charge'?0:1),'no premature or duplicate notice');
        ck($state===(['charge'=>'charging','send'=>'sending'][$scenario]??'done'),'stage');
        if (in_array($scenario,['charge','send'])) {
            $GLOBALS['post']+=['bb_checked'=>1,'bb_expected'=>$state,'bb_decision'=>$scenario==='charge'?'paid':'sent'];
            (new ModuleFixture())->run_start('billboard_recovery');
            ck(count($GLOBALS['charges'])===1&&count($GLOBALS['notifications'])===1,'manual recovery');
        }
        ck($db->query_select_value('billboard_orders','o_state')==='done','complete');
        ck($db->query_select_value('community_billboard','COUNT(*)')===1,'one queued message');
    });
}
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Actual addon registry/helpers/symbol/pointstore/admin/config/checklist/import/notification/navigation and four templates; actual Core CRUD/notification parent declarations and Tempcode/compiler/symbols/escaping/number formatting. Owned native PDO SQLite row operations; CMS database, schema migration, translation/Comcode, fields/results/paging, language, points, privilege, cache, notification, URL and lifecycle services named/captured. Seeded native PRNG controls symbol branches. No real CMS/bootstrap/MySQL/permissions/CSRF/provider/notifications/cache persistence/install/FPM/browser/visual/transaction acceptance; concurrency requires installed tests.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
