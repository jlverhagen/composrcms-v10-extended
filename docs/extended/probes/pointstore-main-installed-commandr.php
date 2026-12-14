<?php
/** Read-only early XML/CSP verification/report transport; ordinary cases use real page requests. */
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
try{
 if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))throw new RuntimeException('Actual admin required');$phase=$GLOBALS['W15_POINTSTORE_MAIN_PHASE']??'preflight';$checks=array();$ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException('Pointstore bridge checkpoint: '.$n);};
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-pointstore-default-live-20261212/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_preservation');$ck(get_value('last_password_censor_time')==='2147483647','password_censor_paused');$ck(addon_installed('pointstore')&&addon_installed('ecommerce'),'native_dependencies');$expected=json_decode(file_get_contents(__DIR__.'/expected.json'),true);
 foreach($expected as$n=>$h)$ck($phase==='preflight'?!file_exists(get_file_base().'/'.$n):hash_file('sha256',get_file_base().'/'.$n)===$h,'target_'.$n);$ck(addon_installed('pointstore_to_main')===($phase!=='preflight'),'native_addon_state');
 $r=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks);
}catch(Throwable$e){$r=array('php'=>PHP_VERSION,'error'=>get_class($e),'message'=>$e->getMessage());}
$f=__DIR__.'/'.($phase??'checkpoint').'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($r,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Pointstore bridge native checkpoint</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($r),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
