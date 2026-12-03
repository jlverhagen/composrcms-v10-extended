<?php
namespace W15Stress;
/** Bounded diagnostics only. Never runs the loader bootstrap or actual CMS/data APIs. */
if(PHP_SAPI!=='cli'){exit(2);}
$GLOBALS['root']=$argv[1];$GLOBALS['checks']=0;$GLOBALS['cases']=0;$GLOBALS['failures']=array();$GLOBALS['observed']=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new \ErrorException($s,0,$n,$f,$l);}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];$l=ob_get_level();try{$f();}catch(\Throwable$e){while(ob_get_level()>$l){ob_end_clean();}$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
class LoaderStop extends \Exception{}class Tempcode{public function evaluate(){return 'https://fixture.invalid/content';}}
class DatabaseFixture{public $calls=array();public function query_select_value($t,$f,...$a){$this->calls[]=array('value',$t,$f);return $f==='COUNT(*)'?0:1;}public function query_select_value_if_there(...$a){return 1;}public function query_select($t,$f,$w){return array_map(function($id){return array('id'=>$id);},range(1,$GLOBALS['field_count']));}public function query_insert(...$a){$GLOBALS['effects'][]=array('insert',$a);return 1;}}
class ForumFixture{public function make_post_forum_topic(...$a){$GLOBALS['effects'][]=array('forum_post',$a);return 1;}}
function extract_function($path,$name){$ts=token_get_all(file_get_contents($path));for($i=0;$i<count($ts);$i++){if(!is_array($ts[$i])||$ts[$i][0]!==T_FUNCTION){continue;}$j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE){$j++;}if(!is_array($ts[$j])||$ts[$j][1]!==$name){continue;}$c='';$d=0;$o=false;for($j=$i;$j<count($ts);$j++){$t=$ts[$j];$c.=(is_array($t)&&$t[0]===T_EXIT)?'throw new LoaderStop':(is_array($t)?$t[1]:$t);if($t==='{'){$d++;$o=true;}if($t==='}'){$d--;if($o&&$d===0){eval('namespace '.__NAMESPACE__.';'.$c);return;}}}}throw new \RuntimeException('missing source function');}
function require_code($s){$GLOBALS['requires'][]=$s;}
function set_option(...$a){$GLOBALS['effects'][]=array('setting',$a);}
function set_mass_import_mode(){$GLOBALS['effects'][]=array('import_mode');}
function db_get_first_id(){return 1;}
function get_member(){return 2;}
function get_option($s){return 'fixture';}
function get_charset(){return 'utf-8';}
function get_logo_url(){return 'https://fixture.invalid/logo.png';}
function get_base_url(){return 'https://fixture.invalid';}
function fallback_lang(){return 'EN';}
function build_url(...$a){return new Tempcode();}
function do_lang($s){return $s;}
function get_rand_password(){return 'synthetic';}
function insert_lang_comcode($field,$text,$mode){return array($field=>1);}
function collapse_1d_complexity($key,$rows){return $GLOBALS['field_count']===0?array():array_column($rows,$key);}
function header($s){$GLOBALS['headers'][]=$s;}
function service($name,$args){$GLOBALS['effects'][]=array($name,$args);return 1;}
foreach(array('cns_make_member','add_author','enable_notifications','give_points','add_banner','actual_add_zone','add_calendar_event','add_chatroom','add_download_category','add_download','give_award','cns_make_forum','cns_make_topic','cns_make_post','cns_make_group','add_gallery','add_image','add_video','basic_newsletter_join','add_poll','add_quiz','wiki_add_page','wiki_add_post','log_stats','add_news','ticket_add_post','actual_add_catalogue','actual_add_catalogue_category','actual_add_catalogue_entry')as$n){eval('namespace '.__NAMESPACE__.';function '.$n.'(...$args){return service("'.$n.'",$args);}');}
define('BANNER_PERMANENT',1);
foreach(array('do_work','random_text','random_line')as$n){extract_function($GLOBALS['root'].'/data_custom/stress_test_loader.php',$n);}
$registry=file_get_contents($GLOBALS['root'].'/sources_custom/hooks/systems/addon_registry/stress_test.php');eval('namespace '.__NAMESPACE__.';'.substr($registry,strpos($registry,'<?php')+5));
function cms_version_number(){return 10.0;}
function reset_fixture($target=3,$fields=10){$GLOBALS['SITE_DB']=new DatabaseFixture();$GLOBALS['FORUM_DB']=new DatabaseFixture();$GLOBALS['FORUM_DRIVER']=new ForumFixture();$GLOBALS['effects']=array();$GLOBALS['requires']=array();$GLOBALS['headers']=array();$GLOBALS['field_count']=$fields;$_SERVER['argv']=array('fixture',(string)$target);unset($_SERVER['REMOTE_ADDR'],$_ENV['REMOTE_ADDR']);}
function execute(){ob_start();try{do_work();return ob_get_contents();}finally{ob_end_clean();}}
tc('registry',function(){$r=new Hook_addon_registry_stress_test();ck(count($r->get_file_list())===2,'two payloads');foreach($r->get_file_list()as$p){ck(is_file($GLOBALS['root'].'/'.$p),'payload exists');}ck(strpos($r->get_description(),'not maintained across versions')!==false&&strpos($r->get_description(),'days')!==false,'explicit unsupported metadata');ck($r->get_version()===10.0&&$r->get_dependencies()['requires']===array(),'existing metadata');});
for($i=0;$i<20;$i++){tc('random helper '.$i,function(){$text=random_text();ck(count(explode(' ',$text))===30,'native generator length');$line=explode(' ',random_line());ck(count($line)===3&&strlen($line[0])===32&&strlen($line[2])===32,'native random line shape');});}
foreach(array('server','environment')as$mode){tc('CLI gate '.$mode,function()use($mode){reset_fixture();if($mode==='server'){$_SERVER['REMOTE_ADDR']='192.0.2.1';}else{$_ENV['REMOTE_ADDR']='192.0.2.1';}try{execute();throw new \RuntimeException('gate did not stop');}catch(LoaderStop$e){ck(strpos($e->getMessage(),'command line')!==false&&$GLOBALS['effects']===array(),'do_work gate before mutations; bootstrap not tested');}});}
foreach(array(-1,0)as$target){tc('nonpositive target '.$target,function()use($target){reset_fixture($target);$out=execute();ck(strpos($out,'{{DONE}}')!==false&&count($GLOBALS['effects'])>2,'known zero-target side effects reproduced, NOT accepted');$GLOBALS['observed'][]=array('target'=>$target,'settings_and_creation_calls'=>count($GLOBALS['effects']),'kind'=>'nonpositive target still mutates captured state');});}
foreach(array(1,2)as$target){tc('invalid native range '.$target,function()use($target){reset_fixture($target);try{execute();throw new \RuntimeException('expected range failure');}catch(\ValueError$e){ck(strpos($e->getMessage(),'mt_rand()')!==false,'actual native range failure');$GLOBALS['observed'][]=array('target'=>$target,'partial_calls_before_failure'=>count($GLOBALS['effects']),'error'=>get_class($e).': '.$e->getMessage());}});}
foreach(array(0,5)as$fields){tc('missing product fields '.$fields,function()use($fields){reset_fixture(3,$fields);try{execute();throw new \RuntimeException('expected undefined field');}catch(\ErrorException$e){ck(strpos($e->getMessage(),'Undefined array key')!==false,'actual native array-offset failure');$GLOBALS['observed'][]=array('field_count'=>$fields,'partial_calls_before_failure'=>count($GLOBALS['effects']),'error'=>get_class($e).': '.$e->getMessage());}});}
tc('bounded captured run',function(){reset_fixture(3);$out=execute();ck(strpos($out,'{{DONE}}')!==false&&count($GLOBALS['effects'])>50,'all routine stages reached with inert services');$cart=array_values(array_filter($GLOBALS['effects'],function($x){return $x[0]==='insert'&&$x[1][0]==='shopping_cart';}));ck(count($cart)===3&&$cart[0][1][1]['product_name']===1,'known field ID used as product name, NOT correctness acceptance');$GLOBALS['observed'][]=array('target'=>3,'captured_effects'=>count($GLOBALS['effects']),'kind'=>'synthetic service run only, no schema/API correctness');});
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$GLOBALS['checks'],'diagnostic_cases'=>$GLOBALS['cases'],'harness_failures'=>$GLOBALS['failures'],'observed_unsupported_behaviors'=>$GLOBALS['observed'],'maintenance_decision'=>'pending_owner_case_by_case','compatibility_accepted'=>false,'limits'=>'Only token-extracted unchanged do_work/random helper bodies and registry. CLI exit becomes fixture exception; all configuration/DB/create/points/notification/zone/file/API effects are inert services with synthetic IDs/rows. Loader bootstrap never invoked. No real CMS/schema/SQL/data/permissions/seed correctness/FPM/browser/stress/load/performance or full PHP compatibility acceptance. Expected errors establish defects, not a passing addon.'),JSON_PRETTY_PRINT)."\n";
exit(count($GLOBALS['failures'])?1:0);
