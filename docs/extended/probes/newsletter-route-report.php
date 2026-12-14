<?php
/** Early XML/CSP reporting only; no request replay or ordinary-route submission. */
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))access_denied('I_ERROR');
$name=$GLOBALS['W15_ROUTE_REPORT_FILE']??('route-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json');if(basename($name)!==$name)throw new RuntimeException('Invalid private report name');
$r=json_decode(file_get_contents(__DIR__.'/'.$name),true,512,JSON_THROW_ON_ERROR);
ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Ordinary route measured report</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($r),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
