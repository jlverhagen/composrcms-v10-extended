<?php
/** Authenticated read-only checkpoints, native default initialization and explicitly owned duplicate markers. */
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
$checks=array();$phase=$GLOBALS['W15_RC_PHASE']??'setup';$ck=function($ok,$n)use(&$checks){$checks[$n]=(bool)$ok;if(!$ok)throw new RuntimeException('Reported content checkpoint: '.$n);};
try{
 $ck($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()),'actual_admin');$ck(PHP_SAPI==='fpm-fcgi','native_fpm');$db=$GLOBALS['SITE_DB'];$ck(addon_installed('reported_content')&&addon_installed('cns_reported_posts'),'native_addons');
 foreach(json_decode(file_get_contents(__DIR__.'/expected.json'),true)as$n=>$h)$ck(hash_file('sha256',get_file_base().'/'.$n)===$h,'payload_'.$n);
 $ck(get_option('reported_times')==='3','native_threshold_three');$forum=$GLOBALS['FORUM_DRIVER']->forum_id_from_name(get_option('reported_posts_forum'));$ck(!is_null($forum),'native_configured_report_forum');$ck(get_value('last_password_censor_time')==='2147483647','password_censor_paused');
 require_code('content');$v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$id='site:w15_rc_1213_'.$v;list($title,$poster,$info)=content_get_details('comcode_page',$id);$ck($info!==null&&$title===$id,'actual_owned_content_details');$ck(!is_null($poster),'native_owned_author');
 if($phase==='marker'){
  $key=array('r_session_id'=>get_session_id(),'r_content_type'=>'comcode_page','r_content_id'=>$id);$ck($db->query_select_value_if_there('reported_content','r_counts',$key)===null,'fresh_owned_duplicate_marker');$db->query_insert('reported_content',$key+array('r_counts'=>1));$ck($db->query_select_value('reported_content','r_counts',$key)==1,'owned_duplicate_marker_inserted');
 }
 if($phase!=='setup'){$GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$g=require __DIR__.'/preservation.php';$ck($g['snapshot_keys']===76&&!in_array(false,$g['checks'],true),'full76_preservation');}
 $r=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'owned_content'=>$id,'scope'=>'Native addon/config/content checkpoints. Marker is an owned actual-session fixture, not a submitted report. Session identifier remains private.');
}catch(Throwable$e){$r=array('php'=>PHP_VERSION,'phase'=>$phase,'error'=>get_class($e),'message'=>$e->getMessage(),'checks'=>$checks);}
$f=__DIR__.'/'.$phase.'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($r,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Reported content native checkpoint</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($r),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
