<?php
/** Observe the ordinary route; do not replace its controller, task, POST or upload services. */
(function(){
 $dir=__DIR__;$db=$GLOBALS['SITE_DB'];$v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$checks=array();
 $ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException('Ordinary route audit: '.$n);};
 $ck($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()),'actual_super_admin');$ck(get_zone_name()==='adminzone'&&get_param_string('page')==='admin-newsletter'&&get_param_string('type')==='import_subscribers','ordinary_import_route');
 $expected=json_decode(file_get_contents($dir.'/expected-'.$v.'.json'),true,512,JSON_THROW_ON_ERROR);
 // Request-local containment protects real autosaves and suppresses any delivery.
 $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');$GLOBALS['SITE_INFO']['no_email_output']='1';
 $ck(get_option('site_closed')==='1','closed');
 $GLOBALS['CONFIG_OPTIONS_CACHE']['detect_javascript']=array('c_value'=>'1','_cached_string_value'=>'1');
 $GLOBALS['CACHE_TEMPLATES']=false;
 $ck(!has_js(),'nojs');
 $stage=function()use($db,$ck,$dir){
  $rows=$db->query_select('incoming_uploads',array('*'));
  $files=json_decode(file_get_contents($dir.'/hashes.json'),true);
  $ck(count($rows)===33 && count($files)===33,'count');
  foreach($rows as $row){$u=$row['i_save_url'];$ck(isset($files[$u])&&hash_file('sha256',get_file_base().'/'.$u)===$files[$u],'archive');}
  $r=array_map('serialize',$rows);sort($r);return hash('sha256',serialize($r));
 };
 $baseline=$stage();
  $email=$expected['email'];$ck($db->query_select('newsletter_subscribers',array('*'),array('email'=>$email))===array()&&$db->query_select('newsletter_subscribe',array('*'),array('email'=>$email))===array(),'new_owned_address_absent');
 if($_SERVER['REQUEST_METHOD']==='GET'){
  file_put_contents($dir.'/ready-'.$v,json_encode(array($baseline,$checks)));
  return;
 }
 $result=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'route'=>'admin-newsletter:import_subscribers','stage'=>'before_controller');
 try{
  $ck(!empty($GLOBALS['CSRF_TOKENS'])&&post_param_string('csrf_token','')!=='','native_csrf_enabled_token_present');
  $ck((new ReflectionFunction('check_csrf_token'))->getFileName()===get_file_base().'/sources/csrf_filter.php','native_csrf_filter_loaded');
  $ck(get_param_integer('keep_debug_tasks',0)===1,'native_supported_immediate_selector');$ck(post_param_integer('id')===1&&post_param_integer('level')===4&&post_param_string('lang')==='EN','bounded_target_fields');
  $ck(file_exists($dir.'/ready-'.$v)&&json_decode(file_get_contents($dir.'/ready-'.$v),true)[0]===$baseline,'baseline');
  $ck(is_uploaded_file($_FILES['file']['tmp_name'])&&hash_file('sha256',$_FILES['file']['tmp_name'])===$expected['sha256'],'owned_csv');
  $lease=json_decode(file_get_contents($dir.'/lease.json'),true);$ck(($lease['cases'][$v]??'')==='ready','one_post_per_runtime');$lease['cases'][$v]='running';file_put_contents($dir.'/lease.json',json_encode($lease,JSON_PRETTY_PRINT));
  $digest=function($t)use($db){$r=array_map('serialize',$db->query_select($t,array('*')));sort($r);return hash('sha256',serialize($r));};$mail=$digest('logged_mail_messages');$queue=$digest('task_queue');$autosaves=$digest('autosave');
  $result['stage']='native_controller_running';
  register_shutdown_function(function()use($dir,$v,$db,$email,$expected,$ck,&$checks,&$result,$digest,$mail,$queue,$autosaves,$stage,$baseline){
   try{
    $last=error_get_last();$ck(!$last||!in_array($last['type'],array(E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR),true),'no_fatal_shutdown');
    $ck((new ReflectionMethod('Module_admin_newsletter','import_subscribers'))->getFileName()===get_file_base().'/adminzone/pages/modules/admin_newsletter.php','native_controller_loaded');$ck((new ReflectionMethod('Hook_task_import_newsletter_subscribers','run'))->getFileName()===get_file_base().'/sources/hooks/systems/tasks/import_newsletter_subscribers.php','native_task_loaded');
    $ck(isset($_FILES['file'])&&hash_file('sha256',$_FILES['file']['tmp_name'])===$expected['sha256'],'native_controller_file_preserved');
    $result['native_php_uploaded_file']=isset($_FILES['file'])&&is_uploaded_file($_FILES['file']['tmp_name']);$result['native_plupload']=isset($_FILES['file']['type'])&&$_FILES['file']['type']==='plupload';$ck($result['native_php_uploaded_file']||$result['native_plupload'],'real_upload_mode');$ck($result['native_php_uploaded_file']&&!$result['native_plupload'],'actual_php_multipart_only');
    $rows=$db->query_select('newsletter_subscribers',array('*'),array('email'=>$email));$ck(count($rows)===1,'one_native_subscriber');$result['owned_subscriber_id']=$rows[0]['id'];foreach($expected['fields']as$n=>$want)$ck($rows[0][$n]===$want,'native_field_'.$n);
    $rows=$db->query_select('newsletter_subscribe',array('*'),array('email'=>$email));$ck(count($rows)===1&&$rows[0]['newsletter_id']===1&&$rows[0]['the_level']===4,'one_native_level4_subscription');
    $ck($digest('logged_mail_messages')===$mail&&$digest('task_queue')===$queue,'no_mail_or_background_queue_change');$ck($digest('autosave')===$autosaves,'real_autosaves_unchanged');
    $ck($stage()===$baseline,'stage_preserved');
   }catch(Throwable$e){$result+=array('error'=>get_class($e),'message'=>$e->getMessage(),'file'=>$e->getFile(),'line'=>$e->getLine());}
   finally{
    $db->query_delete('newsletter_subscribe',array('email'=>$email));$db->query_delete('newsletter_subscribers',array('email'=>$email));
    $result['checks']=$checks;$result['stage']='after_native_route';
    $f=$dir.'/route-php'.$v.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));$lease=json_decode(file_get_contents($dir.'/lease.json'),true);$lease['cases'][$v]=isset($result['error'])?'failed':'done';file_put_contents($dir.'/lease.json',json_encode($lease,JSON_PRETTY_PRINT));
   }
  });
 }catch(Throwable$e){$result+=array('error'=>get_class($e),'message'=>$e->getMessage(),'checks'=>$checks);$f=$dir.'/route-preflight-php'.$v.'-'.strval(time()).'.json';file_put_contents($f,json_encode($result,JSON_PRETTY_PRINT));throw $e;}
})();
