<?php
/** CLI-only bounded SDK triage. No devices, provider requests, credentials or real database writes. */
if(PHP_SAPI!=='cli'){exit(2);}
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$root=$argv[1]??dirname(__DIR__,3);$checks=0;$expected=array();
function mo_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function cms_version_number(){return 10.0;}
function get_brand_base_url(){return 'https://example.invalid';}
function require_code($name){global $root;require_once $root.'/sources_custom/'.$name.'.php';}
function get_option($name){return 'fixture';}
function get_member(){return 0;}
class MobileFixtureDB{
 public $calls=array();
 function create_table($name,$schema){$this->calls[]=array('create',$name,$schema);}
 function create_index($name,$index,$columns){$this->calls[]=array('index',$name,$index,$columns);}
 function drop_table_if_exists($name){$this->calls[]=array('drop',$name);}
}
class MobileFixtureForum{
 function get_username(...$args){return 'Fixture';}
 function get_member_avatar_url(...$args){return '';}
 function get_member_photo_url(...$args){return '';}
}
$GLOBALS['SITE_DB']=new MobileFixtureDB();$GLOBALS['FORUM_DRIVER']=new MobileFixtureForum();
require $root.'/sources_custom/hooks/systems/addon_registry/composr_mobile_sdk.php';
$r=new Hook_addon_registry_composr_mobile_sdk();
$files=$r->get_file_list();mo_check(count($files)===count(array_unique($files)),'unique payloads');
foreach($files as $f){mo_check(is_file($root.'/'.$f),'payload exists '.$f);}
mo_check($r->get_version()===10.0,'version');
mo_check($r->get_chmod_array()===array()&&$r->get_chmod_array(true)===array(),'permissions');
mo_check($r->get_dependencies()['requires']===array('PHP5.3','Conversr'),'declared dependencies');
foreach(array('get_category','get_author','get_licence','get_description','get_default_icon') as $method){mo_check(is_string($r->$method())&&$r->$method()!=='','metadata');}
mo_check($r->get_applicable_tutorials()===array('tut_mobile_sdk'),'tutorial');
$r->install();mo_check(count($GLOBALS['SITE_DB']->calls)===2,'fresh install calls');
mo_check($GLOBALS['SITE_DB']->calls[0][1]==='device_token_details'&&$GLOBALS['SITE_DB']->calls[0][2]['device_token']==='SHORT_TEXT','fixture schema');
$r->install(1);mo_check(count($GLOBALS['SITE_DB']->calls)===2,'upgrade no changes');
$r->uninstall();mo_check($GLOBALS['SITE_DB']->calls[2]===array('drop','device_token_details'),'fixture uninstall');
$args=array(0,'fixture',null,'Fixture title','Fixture body',array(),-1,3,true,null,false);
foreach(array('android','ios') as $platform){
 require $root.'/sources_custom/hooks/systems/tasks/'.$platform.'_notification.php';
 $class='Hook_task_'.$platform.'_notification';$task=new $class();
 try{$task->run(...$args);throw new RuntimeException('expected missing task dispatch');}
 catch(Error $e){$needle='Call to undefined method '.$class.'::'.$platform.'_dispatch()';mo_check(strpos($e->getMessage(),$needle)!==false,'task dispatch failure');$expected[]=array('case'=>$platform.'_task','class'=>get_class($e),'message'=>$e->getMessage());}
}
$ob=new AndroidPushNotifications();$method=new ReflectionMethod($ob,'android_dispatch');
$args[5]=array('first'=>'aaa','second'=>'b');
try{$method->invokeArgs($ob,$args);throw new RuntimeException('expected comparator failure');}
catch(ArgumentCountError $e){mo_check(strpos($e->getMessage(),'strlen() expects exactly 1 argument, 2 given')!==false,'comparator failure');$expected[]=array('case'=>'android_property_sort','class'=>get_class($e),'message'=>$e->getMessage());}
require $root.'/sources_custom/composr_mobile_sdk/ios/ApnsPHP/Autoload.php';
$message=new ApnsPHP_Message(str_repeat('a',64));
$message->setText('Fixture café');$message->setBadge(1);$message->setSound('default');$message->setCustomProperty('fixture','value');
$payload=json_decode($message->getPayload(),true);
mo_check($payload['aps']['alert']==='Fixture café'&&$payload['aps']['badge']===1,'local APNS payload');
mo_check($payload['fixture']==='value'&&$message->getRecipientsNumber()===1,'local APNS properties');
try{$message->setExpiry('bad');throw new RuntimeException('expected undefined variable warning');}
catch(ErrorException $e){mo_check(strpos($e->getMessage(),'Undefined variable $nExpiryValue')!==false,'expiry rejection warning');$expected[]=array('case'=>'invalid_expiry','class'=>get_class($e),'message'=>$e->getMessage());}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'payloads'=>count($files),'php_payloads'=>count(array_filter($files,function($f){return substr($f,-4)==='.php';})),'expected_failures'=>$expected,'unexpected_diagnostics'=>array(),'network_calls'=>0,'real_database_writes'=>0),JSON_UNESCAPED_SLASHES)."\n";
