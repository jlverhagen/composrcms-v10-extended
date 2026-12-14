<?php
/** Observe the ordinary route; do not replace its controller, task, POST or upload services. */
(function(){
 $dir=__DIR__;$db=$GLOBALS['SITE_DB'];$v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$checks=array();
 $ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException('Ordinary route audit: '.$n);};
 $ck($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()),'actual_super_admin');$ck(get_zone_name()==='adminzone'&&get_param_string('page')==='admin-newsletter'&&get_param_string('type')==='import_subscribers','ordinary_import_route');
 $expected=json_decode(file_get_contents($dir.'/expected-'.$v.'.json'),true,512,JSON_THROW_ON_ERROR);
 // Request-local containment protects real autosaves and suppresses any delivery.
 $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');$GLOBALS['SITE_INFO']['no_email_output']='1';
 if($_SERVER['REQUEST_METHOD']!=='POST'){
  $mode=get_param_string('keep_w15_multipart_form','');
  if(!in_array($mode,array('positive','negative'),true))return;
  $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';$ck(!in_array(false,$p['checks'],true),'full76_form');
  require_code('csrf_filter');$ck(csrf_filter_active(),'native_csrf_active');require_code('form_templates');
  $field=form_input_upload(make_string_tempcode('Owned multipart CSV'),new Tempcode(),'file',true,null,null,false,'csv');
  $url=get_base_url().'/adminzone/index.php?page=admin-newsletter&type=import_subscribers&lang=EN&keep_debug_tasks=1&keep_w15_multipart_audit=1212';
  header('Content-Type: text/html; charset=utf-8');header("Content-Security-Policy: default-src 'none'; form-action 'self'; style-src 'unsafe-inline'");
  if(ob_get_level()>0)ob_clean();echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Owned multipart '.$mode.' PHP '.$v.'</title><h1>Owned multipart '.$mode.' PHP '.$v.'</h1><p>Alternate owned form; actual native ordinary import endpoint.</p><form method="post" enctype="multipart/form-data" action="'.escape_html($url).'">';
  if($mode==='positive')echo '<input type="hidden" name="csrf_token" value="'.escape_html(generate_csrf_token()).'" />';
  echo '<input type="hidden" name="id" value="1" /><input type="hidden" name="level" value="4" /><input type="hidden" name="lang" value="EN" /><table>'.$field->evaluate().'</table><button type="submit">Submit owned multipart '.$mode.'</button></form></html>';exit();
 }

 $result=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'route'=>'admin-newsletter:import_subscribers','stage'=>'before_controller');
 try{
  $ck(!empty($GLOBALS['CSRF_TOKENS'])&&post_param_string('csrf_token','')!=='','native_csrf_enabled_token_present');
  $ck((new ReflectionFunction('check_csrf_token'))->getFileName()===get_file_base().'/sources/csrf_filter.php','native_csrf_filter_loaded');
  $ck(get_param_integer('keep_debug_tasks',0)===1,'native_supported_immediate_selector');$ck(post_param_integer('id')===1&&post_param_integer('level')===4&&post_param_string('lang')==='EN','bounded_target_fields');
  foreach($expected['source_hashes']as$n=>$h)$ck(hash_file('sha256',get_file_base().'/'.$n)===$h,'published_source_'.$n);
  $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_before');
  $email=$expected['email'];$ck($db->query_select('newsletter_subscribers',array('*'),array('email'=>$email))===array()&&$db->query_select('newsletter_subscribe',array('*'),array('email'=>$email))===array(),'new_owned_address_absent');
  $copyright=get_option('copyright');$m=array();$ck(!preg_match('#^(.*\$CURRENT_YEAR=)(\d+)(.*)$#',$copyright,$m)||$m[2]===date('Y'),'no_copyright_update_needed');
  $id=post_param_string('hidFileID_file','');$path=null;
  if(ctype_digit($id)){$rows=$db->query_select('incoming_uploads',array('*'),array('id'=>intval($id)));$ck(count($rows)===1&&in_array($rows[0]['i_submitter'],array(get_member(),$GLOBALS['FORUM_DRIVER']->get_guest_id()),true),'native_incoming_owner');$path=get_custom_file_base().'/'.$rows[0]['i_save_url'];}
  elseif(substr($id,-4)==='.bin'&&basename($id)===$id){$path=get_custom_file_base().'/uploads/incoming/'.$id;}
  elseif(isset($_FILES['file'])&&is_uploaded_file($_FILES['file']['tmp_name'])){$path=$_FILES['file']['tmp_name'];}
  $ck(is_string($path)&&is_file($path)&&hash_file('sha256',$path)===$expected['sha256'],'exact_actual_uploaded_owned_csv');
  $lease=json_decode(file_get_contents($dir.'/lease.json'),true);$ck(($lease['cases'][$v]??'')==='ready','one_post_per_runtime');$lease['cases'][$v]='running';file_put_contents($dir.'/lease.json',json_encode($lease,JSON_PRETTY_PRINT));
  $digest=function($t)use($db){$r=array_map('serialize',$db->query_select($t,array('*')));sort($r);return hash('sha256',serialize($r));};$mail=$digest('logged_mail_messages');$queue=$digest('task_queue');$autosaves=$digest('autosave');
  $result['stage']='native_controller_running';
  register_shutdown_function(function()use($dir,$v,$db,$email,$expected,$ck,&$checks,&$result,$digest,$mail,$queue,$autosaves){
   try{
    $last=error_get_last();$ck(!$last||!in_array($last['type'],array(E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR),true),'no_fatal_shutdown');
    $ck((new ReflectionMethod('Module_admin_newsletter','import_subscribers'))->getFileName()===get_file_base().'/adminzone/pages/modules/admin_newsletter.php','native_controller_loaded');$ck((new ReflectionMethod('Hook_task_import_newsletter_subscribers','run'))->getFileName()===get_file_base().'/sources/hooks/systems/tasks/import_newsletter_subscribers.php','native_task_loaded');
    $ck(isset($_FILES['file'])&&hash_file('sha256',$_FILES['file']['tmp_name'])===$expected['sha256'],'native_controller_file_preserved');
    $result['native_php_uploaded_file']=isset($_FILES['file'])&&is_uploaded_file($_FILES['file']['tmp_name']);$result['native_plupload']=isset($_FILES['file']['type'])&&$_FILES['file']['type']==='plupload';$ck($result['native_php_uploaded_file']||$result['native_plupload'],'real_upload_mode');$ck($result['native_php_uploaded_file']&&!$result['native_plupload'],'actual_php_multipart_only');
    $rows=$db->query_select('newsletter_subscribers',array('*'),array('email'=>$email));$ck(count($rows)===1,'one_native_subscriber');$result['owned_subscriber_id']=$rows[0]['id'];foreach($expected['fields']as$n=>$want)$ck($rows[0][$n]===$want,'native_field_'.$n);
    $rows=$db->query_select('newsletter_subscribe',array('*'),array('email'=>$email));$ck(count($rows)===1&&$rows[0]['newsletter_id']===1&&$rows[0]['the_level']===4,'one_native_level4_subscription');
    $ck($digest('logged_mail_messages')===$mail&&$digest('task_queue')===$queue,'no_mail_or_background_queue_change');$ck($digest('autosave')===$autosaves,'real_autosaves_unchanged');
   }catch(Throwable$e){$result+=array('error'=>get_class($e),'message'=>$e->getMessage(),'file'=>$e->getFile(),'line'=>$e->getLine());}
   finally{
    $db->query_delete('newsletter_subscribe',array('email'=>$email));$db->query_delete('newsletter_subscribers',array('email'=>$email));
    try{$ck($db->query_select('newsletter_subscribe',array('*'),array('email'=>$email))===array()&&$db->query_select('newsletter_subscribers',array('*'),array('email'=>$email))===array(),'owned_rows_removed');$GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';$ck(!in_array(false,$p['checks'],true),'full76_after');}catch(Throwable$e){$result+=array('error'=>get_class($e),'message'=>$e->getMessage());}
    $result['checks']=$checks;$result['stage']='after_native_route';$result['scope']='Actual ordinary authenticated module POST with native CSRF filtering before this startup observer, actual upload/controller/task and MySQL. Supported keep_debug_tasks selector; request-local no-email and closed-site logging suppression protect autosaves/delivery. Observer pins owned fields/CSV and cleans only absent-at-start synthetic rows. No auth/CSRF services or file/POST/controller/task substitution. Positive actual PHP multipart upload via alternate owned form. Original form fallback rendering, negative authorization and delivery/scheduling untested; missing-CSRF cases measured separately.';
    $f=$dir.'/route-php'.$v.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));$lease=json_decode(file_get_contents($dir.'/lease.json'),true);$lease['cases'][$v]=isset($result['error'])?'failed':'done';file_put_contents($dir.'/lease.json',json_encode($lease,JSON_PRETTY_PRINT));
   }
  });
 }catch(Throwable$e){$result+=array('error'=>get_class($e),'message'=>$e->getMessage(),'checks'=>$checks);$f=$dir.'/route-preflight-php'.$v.'-'.strval(time()).'.json';file_put_contents($f,json_encode($result,JSON_PRETTY_PRINT));throw $e;}
})();
