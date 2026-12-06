<?php
/** CLI-only demo compatibility: actual core dedup helper; all DB/payment/cron effects in memory. */
if(PHP_SAPI!=='cli'){exit(2);}
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$root=$argv[1]??dirname(__DIR__,3);$mode=$argv[2]??'fixed';$checks=0;$observed=array();
function check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function cms_version_number(){return 10.0;}
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);define('PRODUCT_PURCHASE_WIZARD',1);define('ECOMMERCE_PRODUCT_AVAILABLE',1);define('A_FROM_SYSTEM_PRIVILEGED',1);
function i_solemnly_declare($flags){}
function require_code($name){}function require_lang($name){}function require_javascript($name){}
function get_member(){return 42;}function is_guest($member=null){return $GLOBALS['guest'];}
function get_module_zone($name){return 'site';}function has_actual_page_access(...$args){return $GLOBALS['page_access'];}
function has_privilege(...$args){return $GLOBALS['privileged'];}
function get_param_integer($name,$default=null){return $GLOBALS['params'][$name]??$default;}
function get_param_string($name,$default=''){return $GLOBALS['params'][$name]??$default;}
function post_param_string($name,$default=''){return $_POST[$name]??$default;}
function get_option($name){return 'USD';}
function addon_installed($name){return $GLOBALS['catalogues_installed'];}
function get_value($name){return $GLOBALS['last'];}function set_value($name,$value){$GLOBALS['saved'][]=array($name,$value);}
function php_function_allowed($name){return false;}
function do_lang($key,...$args){return $key;}function do_lang_tempcode($key,...$args){return new Tempcode($key);}
function do_notification_lang($key,...$args){return $key;}
function get_screen_title(...$args){return new Tempcode('Fixture title');}
function get_site_name(){return 'Fixture site';}function get_lang($member){return 'EN';}
function get_self_url(){return 'https://example.invalid/fixture';}
function escape_html($text){return htmlspecialchars($text,ENT_QUOTES,'UTF-8');}function comcode_escape($text){return $text;}
function get_translated_text($text){return (string)$text;}
function get_translated_tempcode(...$args){return new Tempcode('Fixture text');}
function get_catalogue_entry_map(...$args){return array('FIELD_0'=>new Tempcode('Fixture advert'),'FIELD_0_PLAIN'=>new Tempcode('Fixture advert'));}
function build_url(...$args){return new Tempcode('https://example.invalid/renew');}
function get_table_prefix(){return 'fixture_';}
function decache($name){$GLOBALS['decaches'][]=$name;}
function calculate_category_child_count_cache($id){$GLOBALS['recounts'][]=$id;}
function dispatch_notification(...$args){$GLOBALS['notifications'][]=$args;}
function float_to_raw_string($v){return number_format($v,2,'.','');}function float_format($v,$dp=2){return number_format($v,$dp,'.','');}
function integer_format($v){return strval($v);}function get_timezoned_date(...$args){return 'Fixture date';}
function do_template($name,$map){$GLOBALS['rendered']=array($name,$map);return new Tempcode($name);}
function static_evaluate_tempcode($tpl){return $tpl->evaluate();}
function internalise_own_screen($tpl){return $tpl;}function pagination(...$args){return new Tempcode();}
function find_product_row($code){return array(null,null);}
function db_encode_like($value){return $value;}
function insert_lang($field,$text,$level){return array($field=>$text);}
function lang_remap($field,$old,$text){return array($field=>$text);}
function attach_message(...$args){}
function warn_exit($message){throw new DomainException('fixture warning');}function inform_exit($message){throw new DomainException('fixture empty');}
function access_denied(...$args){throw new DomainException('fixture denied');}
function enforce_personal_access($member){if($member!==42&&!$GLOBALS['privileged']){throw new DomainException('fixture denied');}}
class Tempcode{public $text;public function __construct($text=''){$this->text=$text;}public function evaluate(...$args){return $this->text;}public function evaluate_echo(){echo $this->text;}public function attach($v){$this->text.=$v->text;}}
class Hook_Notification{}
class ClassifiedFixtureForum{public function get_username(...$args){return 'Fixture member';}}
class ClassifiedFixtureDatabase{
 public $exists=true;public $free_days=null;public $expiry=null;public $entries=array();public $prices=array();public $writes=array();public $catalogue='fixture';public $price_catalogue='fixture';public $label=1;
 public function table_exists($name){return $this->exists;}
 public function query_select($table,$fields,$where=null,$order='',$max=null,$start=null,...$args){
  if($table==='classifieds_prices'){if($fields===array('DISTINCT c_catalogue_name')){return array(array('c_catalogue_name'=>'fixture'));}return $this->prices;}
  if($table==='catalogues'){return array(array('c_name'=>'fixture','c_title'=>'Fixture'),array('c_name'=>'_private','c_title'=>'Hidden'));}
  return $max===null?$this->entries:array_slice($this->entries,(int)$start,$max);
 }
 public function query_select_value($table,$field,...$args){return count($this->entries);}
 public function query_select_value_if_there($table,$field,...$args){
  if($field==='MAX(c_days)'||$field==='c_days'){return $this->free_days;}
  if($field==='ce_last_moved'){return $this->expiry;}if($field==='cc_id'){return 1;}
  if($field==='c_name'){return $this->catalogue;}if($field==='c_catalogue_name'){return $this->price_catalogue;}if($field==='c_label'){return $this->label;}return null;
 }
 public function query($sql,...$args){return array();}
 public function query_insert(...$args){$this->writes[]=array('insert',$args);return 1;}
 public function query_update(...$args){$this->writes[]=array('update',$args);}
 public function query_delete(...$args){$this->writes[]=array('delete',$args);}
 public function create_table(...$args){$this->writes[]=array('create',$args);}
 public function create_index(...$args){$this->writes[]=array('index',$args);}
 public function drop_table_if_exists(...$args){$this->writes[]=array('drop',$args);}
}
$GLOBALS['SITE_DB']=$db=new ClassifiedFixtureDatabase();$GLOBALS['FORUM_DRIVER']=new ClassifiedFixtureForum();
$GLOBALS['guest']=false;$GLOBALS['privileged']=false;$GLOBALS['page_access']=true;$GLOBALS['catalogues_installed']=true;$GLOBALS['params']=array();$GLOBALS['last']=null;$GLOBALS['saved']=array();$GLOBALS['decaches']=array();$GLOBALS['recounts']=array();$GLOBALS['notifications']=array();
foreach(array('sources_custom/hooks/systems/addon_registry/classified_ads.php','sources_custom/classifieds.php','site/pages/modules_custom/classifieds.php','sources_custom/hooks/systems/ecommerce/classifieds.php','sources_custom/hooks/systems/cron/classifieds.php','sources_custom/hooks/modules/members/classifieds.php','sources_custom/hooks/systems/page_groupings/classifieds.php','sources_custom/hooks/systems/notifications/classifieds.php','sources_custom/hooks/systems/config/max_classified_listings_per_page.php') as $file){require $root.'/'.$file;}
// Load the actual, small core helper unchanged from its source file.
$core=file_get_contents($root.'/sources/global3.php');$start=strpos($core,'function remove_duplicate_rows(');$end=strpos($core,"\n}\n",$start)+3;
check($start!==false&&$end>$start,'core helper located');
$file=tempnam(sys_get_temp_dir(),'w15-classified-helper-');file_put_contents($file,"<?php\n".substr($core,$start,$end-$start));try{require $file;}finally{unlink($file);}
$r=new Hook_addon_registry_classified_ads();check(count($r->get_file_list())===17,'17 payloads');
foreach($r->get_file_list() as $file){check(is_file($root.'/'.$file),'payload exists');}
check($r->get_dependencies()['requires']===array('Conversr','catalogues','ecommerce'),'dependencies');
$config=new Hook_config_max_classified_listings_per_page();check($config->get_default()==='30'&&$config->get_details()['required'],'config');
$module=new Module_classifieds();check($module->info()['version']===2,'module info');$module->install();check(count($db->writes)===7,'captured schema/index/five prices');$db->writes=array();$module->install(2);check($db->writes===array(),'upgrade leaves schema alone');
foreach(array(null,0,7) as $days){$db->free_days=$days;$row=array('c_name'=>'fixture','ce_add_date'=>1000,'id'=>1);initialise_classified_listing($row);check($row['ce_last_moved']===1000+(int)$days*86400,'free period arithmetic');}
$ecom=new Hook_ecommerce_classifieds();$db->exists=false;check($ecom->get_products()===array(),'absent table');$db->exists=true;$db->entries=array();check($ecom->get_products()===array(),'no ads products');
$db->entries=array(array('id'=>1));$db->prices=array(array('id'=>1,'c_catalogue_name'=>'fixture','c_days'=>7,'c_label'=>'Free','c_price'=>0.0),array('id'=>2,'c_catalogue_name'=>'fixture','c_days'=>30,'c_label'=>'Paid','c_price'=>5.0));
$products=$ecom->get_products();check(count($products)===1&&$products['CLASSIFIEDS_ADVERT_2'][1]==='5.00','paid product metadata');check($ecom->is_available()===ECOMMERCE_PRODUCT_AVAILABLE,'availability');
$GLOBALS['params']=array();check($ecom->set_needed_fields('CLASSIFIEDS_ADVERT_2')==='','no identifier');
$GLOBALS['params']=array('id'=>1);check($ecom->set_needed_fields('CLASSIFIEDS_ADVERT_2')==='1','matching catalogue identifier');
foreach(array('wrong-code','CLASSIFIEDS_ADVERT_2') as $code){$db->price_catalogue='other';try{$ecom->set_needed_fields($code);check(false,'reject invalid catalogue/code');}catch(DomainException $e){check(true,'invalid catalogue/code rejected');}}$db->price_catalogue='fixture';
foreach(array(null,1000) as $expiry){foreach(array(0,7,30) as $days){$db->expiry=$expiry;$db->free_days=$days;$db->writes=array();handle_classifieds_advert('1',array(),'CLASSIFIEDS_ADVERT_2');check(count($db->writes)===($expiry===null?0:1),'captured callback update');if($expiry!==null){check($db->writes[0][1][1]['ce_last_moved']===1000+$days*86400,'renewal arithmetic');}}}
$now=time();$row=array('id'=>1,'c_name'=>'fixture','ce_submitter'=>42,'cc_id'=>1,'ce_add_date'=>$now-1000,'ce_last_moved'=>$now+172800,'ce_validated'=>1,'ce_views'=>2);
$db->entries=array($row,$row);$GLOBALS['params']=array();$module->pre_run();
try{$module->adverts();if($mode==='baseline'){check(false,'baseline must warn');}check(count($GLOBALS['rendered'][1]['ADS'])===1,'one deduplicated advert');}
catch(ErrorException $e){if($mode!=='baseline'||strpos($e->getMessage(),'e_id')===false){throw $e;}$observed['advert-dedup']=$e->getMessage();check(true,'baseline missing e_id reproduced');}
$GLOBALS['guest']=true;try{$module->adverts();check(false,'guest denied');}catch(DomainException $e){check(true,'guest guard');}$GLOBALS['guest']=false;
$GLOBALS['params']=array('member_id'=>43);try{$module->adverts();check(false,'other member denied');}catch(DomainException $e){check(true,'personal access guard');}$GLOBALS['params']=array();
$member=new Hook_members_classifieds();check(count($member->run(42))===1&&$member->run(43)===array(),'member hook privacy adapter');
$GLOBALS['page_access']=false;check($member->run(42)===array(),'page access guard');$GLOBALS['page_access']=true;
check(count((new Hook_page_groupings_classifieds())->run())===2,'navigation');
$notification=new Hook_notification_classifieds();check(isset($notification->list_handled_codes()['classifieds__fixture']),'notification catalogue code');
$cron=new Hook_cron_classifieds();$db->writes=array();$GLOBALS['saved']=array();$GLOBALS['catalogues_installed']=false;$cron->run();check($db->writes===array()&&$GLOBALS['saved']===array(),'cron dependency guard');$GLOBALS['catalogues_installed']=true;
$GLOBALS['last']=strval(time());$cron->run();check($GLOBALS['saved']===array(),'hour throttle');
$GLOBALS['last']=null;$db->entries=array(array_merge($row,array('id'=>1,'ce_last_moved'=>time()-100)),array_merge($row,array('id'=>2,'ce_last_moved'=>time()+84600)),array_merge($row,array('id'=>3,'ce_last_moved'=>time()+172800)));
$GLOBALS['notifications']=array();$db->writes=array();$cron->run();check(count($db->writes)===1&&$db->writes[0][1][1]['ce_validated']===0,'captured expiration');check(count($GLOBALS['notifications'])===1&&$GLOBALS['notifications'][0][4]===array(42),'captured reminder recipient');check(count($GLOBALS['saved'])===1,'refresh timestamp');
function prices_block($root,$map){ob_start();try{require $root.'/sources_custom/miniblocks/main_classifieds_prices.php';return ob_get_contents();}finally{ob_end_clean();}}
foreach(array(false,true) as $free){prices_block($root,array('show_free'=>$free?'1':'0'));check(count($GLOBALS['rendered'][1]['DATA'])===($free?2:1),'free-price visibility');}
function admin_prices($root){ob_start();try{require $root.'/adminzone/pages/minimodules_custom/admin_classifieds.php';return ob_get_contents();}finally{ob_end_clean();}}
foreach(array('new','existing','delete','lost') as $action){
 $suffix=$action==='new'?'new_0':'existing_2';$_POST=array('catalogue_'.$suffix=>$action==='delete'?'':'fixture','days_'.$suffix=>'30','label_'.$suffix=>'Fixture label','price_'.$suffix=>'5.5');
 $db->label=$action==='lost'?null:1;$db->writes=array();admin_prices($root);$expected=$action==='delete'?'delete':($action==='existing'?'update':'insert');check($db->writes[0][0]===$expected,'captured admin action '.$action);check(count($GLOBALS['rendered'][1]['PRICES'])===12,'existing rows plus ten new');check(!isset($GLOBALS['rendered'][1]['CATALOGUES']['_private']),'hidden catalogue omitted');
}
$_POST=array();
echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'checks'=>$checks,'baseline_diagnostics'=>$observed,'real_payment_or_provider_calls'=>0),JSON_UNESCAPED_SLASHES)."\n";
