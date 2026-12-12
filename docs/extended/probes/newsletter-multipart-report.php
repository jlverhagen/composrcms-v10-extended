<?php
/** Early XML/CSP reporting only; no request replay or ordinary-route submission. */
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))access_denied('I_ERROR');
$name=$GLOBALS['W15_ROUTE_REPORT_FILE']??('route-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json');if(basename($name)!==$name)throw new RuntimeException('Invalid private report name');
if($name==='negative-state.json'){
 $v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$lease=json_decode(file_get_contents(__DIR__.'/lease.json'),true);$GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';
 $e=json_decode(file_get_contents(__DIR__.'/expected-'.$v.'.json'),true);$r=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>array('observer_not_entered'=>($lease['cases'][$v]??'')==='ready'&&!is_file(__DIR__.'/route-php'.$v.'.json')&&glob(__DIR__.'/route-preflight-php'.$v.'*.json')===array(),'full76_preserved'=>!in_array(false,$p['checks'],true),'no_owned_subscriber'=>$GLOBALS['SITE_DB']->query_select('newsletter_subscribers',array('*'),array('email'=>$e['email']))===array(),'no_owned_subscription'=>$GLOBALS['SITE_DB']->query_select('newsletter_subscribe',array('*'),array('email'=>$e['email']))===array()));
 file_put_contents(__DIR__.'/negative-php'.$v.'.json',json_encode($r,JSON_PRETTY_PRINT));
}else{$r=json_decode(file_get_contents(__DIR__.'/'.$name),true,512,JSON_THROW_ON_ERROR);} 
ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Ordinary route measured report</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($r),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
