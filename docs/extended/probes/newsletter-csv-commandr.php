<?php
/** Early XML/CSP test transport only; production Commandr #261 stays open. */
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
try{$result=require __DIR__.'/newsletter-csv-installed.php';}catch(Throwable$e){$result=array('php'=>PHP_VERSION,'error'=>get_class($e),'message'=>$e->getMessage(),'file'=>$e->getFile(),'line'=>$e->getLine());}
$phase=$GLOBALS['W15_NEWSLETTER_CSV_PHASE']??'preflight';$name=__DIR__.'/'.$phase.'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json';if(is_file($name))$name.='.'.strval(time());file_put_contents($name,json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
ob_clean();$json=htmlspecialchars(json_encode($result,JSON_THROW_ON_ERROR),ENT_QUOTES|ENT_XML1,'UTF-8');echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Newsletter CSV installed probe</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.$json.'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
