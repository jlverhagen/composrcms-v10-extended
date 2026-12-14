<?php
/** Read-only early XML/CSP transport; does not submit the ordinary import. */
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
try{
 if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))throw new RuntimeException('Administrator required');
 $checks=array();$ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException('Route preflight: '.$n);};
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_preservation');
 require_code('extended_version');$ck(extended_distribution_version()==='2026.12.1-alpha.29','published_alpha29');
 $copyright=get_option('copyright');$matches=array();$ck(!preg_match('#^(.*\$CURRENT_YEAR=)(\d+)(.*)$#',$copyright,$matches)||$matches[2]===date('Y'),'copyright_no_persistent_update');
 foreach(array('82','83','84','85')as$v){$e=json_decode(file_get_contents(__DIR__.'/expected-'.$v.'.json'),true);$ck($GLOBALS['SITE_DB']->query_select('newsletter_subscribers',array('*'),array('email'=>$e['email']))===array()&&$GLOBALS['SITE_DB']->query_select('newsletter_subscribe',array('*'),array('email'=>$e['email']))===array(),'new_address_'.$v);}
 $r=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'scope'=>'Read-only preservation, published version, copyright no-write gate and absence of four owned synthetic addresses. No ordinary controller/POST/task invoked.');
}catch(Throwable$e){$r=array('php'=>PHP_VERSION,'error'=>get_class($e),'message'=>$e->getMessage());}
$phase=$GLOBALS['W15_ROUTE_CHECK_PHASE']??'preflight';$f=__DIR__.'/'.$phase.'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($r,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Ordinary route preflight</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($r),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
