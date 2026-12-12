<?php
/** Native installed provider-free OpenID acceptance; no discovery/network/login callback. */
return(function(){
 $dir=__DIR__;$phase=$GLOBALS['W15_OPENID_PHASE']??'accept';$checks=array();$ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException('OpenID audit: '.$n);};
 $ck($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()),'actual_admin');$GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_before');
 $expected=json_decode(file_get_contents($dir.'/expected.json'),true);$oldGet=$_GET;$oldPost=$_POST;$oldRequest=$_REQUEST;$oldConfig=$GLOBALS['CONFIG_OPTIONS_CACHE'];$oldReport=error_reporting(E_ALL);$oldHandler=set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});$cases=0;
 try{
  $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');$GLOBALS['SITE_INFO']['no_email_output']='1';
  if($phase==='preflight'){
   $ck(!addon_installed('openid'),'not_preinstalled');foreach($expected as$n=>$h)$ck(!file_exists(get_file_base().'/'.$n),'absent_'.$n);
  }else{
   $ck(addon_installed('openid'),'native_installed');foreach($expected as$n=>$h)$ck(is_file(get_file_base().'/'.$n)&&hash_file('sha256',get_file_base().'/'.$n)===$h,'installed_'.$n);
   require_code('openid');require_code('hooks/systems/login_providers/openid');require_code('users_active_actions');
   $ck((new ReflectionClass('LightOpenID'))->getFileName()===get_file_base().'/sources_custom/openid.php','native_library_path');$ck((new ReflectionFunction('is_httpauth_login'))->getFileName()===get_file_base().'/sources_custom/users.php','native_users_override');$ck((new ReflectionFunction('handle_active_logout'))->getFileName()===get_file_base().'/sources_custom/users_active_actions.php','native_logout_override_loaded_only');
   $member=get_member();$confirmed=$GLOBALS['SESSION_CONFIRMED_CACHE'];$ck(is_httpauth_login()===non_overridden__is_httpauth_login(),'ordinary_auth_delegation');$ck(get_member()===$member&&$GLOBALS['SESSION_CONFIRMED_CACHE']===$confirmed,'ordinary_identity_session_unchanged');++$cases;
   $ck(!isset($_REQUEST['openid_mode'])&&!isset($_POST['openid_identifier']),'no_ambient_openid_input');$hook=new Hook_login_provider_openid();foreach(array(false,true)as$q){$ck($hook->try_login($member,$q)===$member,'native_idle_provider_'.intval($q));++$cases;}
   $oid=new LightOpenID();$ck(is_string($oid->returnUrl)&&strpos($oid->returnUrl,'://'.$_SERVER['HTTP_HOST'])!==false,'live_request_return_url');$ck($oid->getAttributes()===array(),'no_attributes_without_response');++$cases;
   foreach(array(array(null,''),array('  example.invalid  ','http://example.invalid/'),array('https://example.invalid','https://example.invalid/'),array('=owned','=owned'))as$i=>$case){$oid->identity=$case[0];$ck($oid->identity===$case[1],'native_identity_local_'.$i);++$cases;}
   $oid->realm=null;$ck($oid->realm==='','native_nullable_realm');$oid->trustRoot=' https://example.invalid/owned ';$ck($oid->realm==='https://example.invalid/owned','native_realm_alias');++$cases;
   $_POST=array();$_GET=array('openid_identity'=>'https://example.invalid/owned','openid_assoc_handle'=>'owned','openid_signed'=>'return_to','openid_sig'=>'owned','openid_return_to'=>'https://example.invalid/wrong');$oid=new LightOpenID();$ck($oid->validate()===false,'native_return_to_mismatch_before_discovery');++$cases;$_GET=$oldGet;$_POST=$oldPost;$_REQUEST=$oldRequest;
   $html=do_block('openid',array('cache'=>'0'))->evaluate();$ck(substr_count($html,'<form')===2,'native_miniblock_two_forms');$ck(strpos($html,'name="openid_identifier"')!==false,'native_manual_identifier_field');$ck(substr_count($html,'name="csrf_token"')===2,'native_form_csrf_fields');$ck(strpos($html,'action="https://composr.duckdns.org')!==false,'native_same_site_form_action');++$cases;
  }
 }finally{$_GET=$oldGet;$_POST=$oldPost;$_REQUEST=$oldRequest;$GLOBALS['CONFIG_OPTIONS_CACHE']=$oldConfig;restore_error_handler();error_reporting($oldReport);}
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';$ck(!in_array(false,$p['checks'],true),'full76_after');
 return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'cases'=>$cases,'scope'=>'Native installed discovery/loading, current-admin ordinary auth delegation, idle login provider, native miniblock/CSRF rendering and library-local property/return_to mismatch inputs. No network/discovery/authUrl/valid callback, separate login/account link/create, logout invocation, provider choice or delivery. Request-local synthetic library inputs restored. No service/source replacements.');
})();
