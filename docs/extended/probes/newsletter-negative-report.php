<?php
/** Early XML/CSP report transport only; all case POSTs use ordinary browser forms. */
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
try{
 if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))throw new RuntimeException('Actual administrator required');
 $dir=__DIR__;$db=$GLOBALS['SITE_DB'];$v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$phase=$GLOBALS['W15_NEGATIVE_PHASE']??'preflight';$mode=$GLOBALS['W15_NEGATIVE_CASE']??'';$checks=array();$ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException('Negative audit: '.$n);};
 $ck(PHP_SAPI==='fpm-fcgi','native_fpm');$GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_preservation');
 require_code('extended_version');$ck(extended_distribution_version()==='2026.12.1-alpha.29','installed_alpha29');
 $expected=json_decode(file_get_contents($dir.'/expected.json'),true);foreach($expected['sources']as$n=>$h)$ck(hash_file('sha256',get_file_base().'/'.$n)===$h,'native_source_'.$n);
 $ck($GLOBALS['FORUM_DRIVER']->get_username(7)==='w15_bankr_1205'&&!$GLOBALS['FORUM_DRIVER']->is_super_admin(7)&&!has_zone_access(7,'adminzone'),'owned_member_denied_adminzone');$row=$GLOBALS['FORUM_DRIVER']->get_member_row(7);$ck($row['m_validated']===0&&$row['m_allow_emails']===0&&$row['m_allow_emails_from_staff']===0,'owned_inactive_no_email');$ck(!has_zone_access($GLOBALS['FORUM_DRIVER']->get_guest_id(),'adminzone'),'guest_denied_adminzone');
 foreach($expected['emails']as$email)$ck($db->query_select('newsletter_subscribers',array('*'),array('email'=>$email))===array()&&$db->query_select('newsletter_subscribe',array('*'),array('email'=>$email))===array(),'owned_address_absent_'.$email);
 $digest=function($t)use($db){$rows=array_map('serialize',$db->query_select($t,array('*')));sort($rows);return hash('sha256',serialize($rows));};$now=array();foreach(array('autosave','logged_mail_messages','task_queue','newsletter_subscribers','newsletter_subscribe','incoming_uploads')as$t)$now[$t]=$digest($t);
 $path=$dir.'/data-baseline.json';if(!is_file($path)){$ck($phase==='preflight','initial_baseline_only');file_put_contents($path,json_encode($now,JSON_PRETTY_PRINT));}
 $ck($now===json_decode(file_get_contents($path),true),'six_complete_tables_unchanged');
 $lease=json_decode(file_get_contents($dir.'/lease.json'),true);
 if($phase==='case'){
  $ck(in_array($mode,array('unknown','empty','member','guest'),true),'known_case');$key=$v.'-'.$mode;$ck(($lease['cases'][$key]??'')==='ready','one_case_confirmation');
  $forms=glob($dir.'/form-'.$key.'.json*');$ck(count($forms)===1,'one_owned_form');$form=json_decode(file_get_contents($forms[0]),true);$ck($form['php']===PHP_VERSION&&$form['sapi']==='fpm-fcgi'&&$form['native_csrf_active'],'form_runtime_native_csrf');
  $ck(glob($dir.'/unexpected-'.$key.'-*.json')===array(),'rejected_before_startup_tripwire');
  if($mode==='member'||$mode==='guest'){$token=json_decode(file_get_contents($dir.'/token-'.$key.'.json'),true);$ck($db->query_select('post_tokens',array('*'),array('token'=>$token['token']))===$token['rows'],'native_token_unused_authorization_precedes_csrf');$ck($form['target_strict_su'],'native_strict_su_target');}
  $lease['cases'][$key]='done';file_put_contents($dir.'/lease.json',json_encode($lease,JSON_PRETTY_PRINT));
 }
 $r=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'case'=>$mode,'checks'=>$checks,'scope'=>'Read-only native-state assertions after actual ordinary browser negative POST; native gate denial text recorded separately in browser evidence. Strict native SU member/Guest outer-zone denials; owned member is inactive. No independent login or finer role permission acceptance. No auth/CSRF service replacement.');
}catch(Throwable$e){$r=array('php'=>PHP_VERSION,'error'=>get_class($e),'message'=>$e->getMessage(),'checks'=>$checks??array());}
$name=$GLOBALS['W15_NEGATIVE_REPORT_FILE']??(($phase??'preflight').'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.(empty($mode)?'':'-'.$mode).'.json');$f=__DIR__.'/'.$name;if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($r,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Native negative-route preservation</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($r),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
