<?php
(function(){
 $dir=__DIR__;$v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$method=$_SERVER['REQUEST_METHOD'];$checks=array();$cases=0;
 $ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException('Password censor audit: '.$n);};
 $r=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'method'=>$method,'scope'=>'Native installed loading, synthetic in-memory helper boundaries, paused cron gate, native Comcode rendering and ordinary owned-page startup POST with encryption disabled. No real post scan/redaction, manual data endpoint, notification dispatch, keys/crypto/decryption or security completeness. No service/POST replacements.');
 try{
  $ck($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()),'actual_admin');$ck(addon_installed('password_censor'),'native_installed');
  $expected=json_decode(file_get_contents($dir.'/expected.json'),true);foreach($expected as$n=>$h)$ck(hash_file('sha256',get_file_base().'/'.$n)===$h,'native_payload_'.$n);
  $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_before');
  $ck(get_option('encryption_key')===''&&get_option('decryption_key')==='','real_key_options_empty');require_code('encryption');$ck(!is_encryption_enabled(),'native_encryption_disabled');require_code('password_censor');
  $ck((new ReflectionFunction('_password_censor'))->getFileName()===get_file_base().'/sources_custom/password_censor.php','native_library_path');
  $ck(class_exists('Hook_startup_password_censor',false),'startup_loaded_without_manual_require');$ck((new ReflectionClass('Hook_startup_password_censor'))->getFileName()===get_file_base().'/sources_custom/hooks/systems/startup/password_censor.php','native_startup_path');
  foreach(array(PASSWORD_CENSOR__PRE_SCAN,PASSWORD_CENSOR__INTERACTIVE_SCAN,PASSWORD_CENSOR__TIMEOUT_SCAN)as$scan){
   $ck(_password_censor('ordinary owned text',$scan)==='ordinary owned text','plain_'.$scan);++$cases;
   $self='[self_destruct]owned synthetic marker[/self_destruct]';$ck(_password_censor($self,$scan)===($scan===0?$self:($scan===1?'(auto-censored)':'(self-destructed)')),'self_destruct_'.$scan);++$cases;
   $ck(_password_censor('[encrypt]owned synthetic marker[/encrypt]',$scan)===($scan===0?'(encryption not available, cannot save)':'(encrypted)'),'encrypt_disabled_or_mask_'.$scan);++$cases;
   $ck(_password_censor('password: Abc123!',$scan)===($scan===0?'password: Abc123!':'password: (auto-censored)'),'heuristic_'.$scan);++$cases;
   $ck(_password_censor('https://example.invalid/Abc123!',$scan)==='https://example.invalid/Abc123!','scheme_url_preserved_'.$scan);++$cases;
   $ck(_password_censor('password: Abc123!',$scan,true)==='password: Abc123!','explicit_only_'.$scan);++$cases;
  }
  require_code('notifications');$ck(function_exists('non_overridden__init__notifications'),'native_notifications_override_loaded_only');
  require_code('hooks/systems/cron/password_censor');$ck(get_value('last_password_censor_time')==='2147483647','scheduler_paused_before');(new Hook_cron_password_censor())->run();$ck(get_value('last_password_censor_time')==='2147483647','native_cron_preserves_pause');++$cases;
  require_code('hooks/systems/symbols/DECRYPT');foreach(array(array(),array('owned'),array('owned',''),array(array(),'owned'),array('owned',array()))as$i=>$params){$ck((new Hook_symbol_DECRYPT())->run($params)==='','malformed_decrypt_'.$i);++$cases;}
  if($method==='POST'){
   $ck(!empty($GLOBALS['CSRF_TOKENS'])&&post_param_string('csrf_token','')!=='','native_csrf_enabled_token_present');
   $ck(post_param_string('w15_encrypt')==='(encryption not available, cannot save)','native_startup_post_transformed');
   $ck(post_param_string('w15_plain')==='password: Abc123!','native_startup_plain_unchanged');
   $ck(($_POST['w15_array']??null)===array('[encrypt]owned array[/encrypt]'),'native_startup_array_unchanged');
   $ck(($_REQUEST['w15_encrypt']??null)==='[encrypt]owned synthetic marker[/encrypt]','native_request_keeps_original');++$cases;
  }else{$ck($method==='GET'&&!isset($_POST['w15_encrypt']),'ordinary_get_no_post');}
  require_code('comcode');$render=comcode_to_tempcode('[self_destruct]owned visible marker[/self_destruct]')->evaluate();$ck(strpos($render,'owned visible marker')!==false&&strpos($render,'does not expire automatically')!==false,'native_self_destruct_comcode');++$cases;
  $encrypted=comcode_to_tempcode('[encrypt]owned-opaque-fixture[/encrypt]')->evaluate();$ck(strpos($encrypted,'Encrypted text')!==false&&strpos($encrypted,'decrypt_data')!==false,'native_encrypt_comcode_idle');++$cases;
  $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';$ck(!in_array(false,$p['checks'],true),'full76_after');$r['checks']=$checks;$r['cases']=$cases;
 }catch(Throwable$e){$r+=array('error'=>get_class($e),'message'=>$e->getMessage(),'checks'=>$checks,'cases'=>$cases);}
 $f=$dir.'/'.strtolower($method).'-php'.$v.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($r,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
 echo '<h1>Owned password censor '.$method.' PHP '.$v.'</h1><pre id="w15-password-censor-result">'.escape_html(json_encode($r)).'</pre>';
 if(!isset($r['error'])){echo '<div id="w15-self-destruct-render">'.$render.'</div><div id="w15-encrypt-render">'.$encrypted.'</div>';require_code('csrf_filter');$url=get_base_url().$_SERVER['REQUEST_URI'];echo '<form method="post" action="'.escape_html($url).'"><input type="hidden" name="csrf_token" value="'.escape_html(generate_csrf_token()).'" /><input type="hidden" name="w15_encrypt" value="[encrypt]owned synthetic marker[/encrypt]" /><input type="hidden" name="w15_plain" value="password: Abc123!" /><input type="hidden" name="w15_array[]" value="[encrypt]owned array[/encrypt]" /><button type="submit">Submit owned password censor POST</button></form>';}
})();
