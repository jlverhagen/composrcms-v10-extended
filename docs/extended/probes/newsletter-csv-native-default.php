<?php
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
try{
$before=$GLOBALS['SITE_DB']->query_select('config',array('*'),array('c_name'=>'interest_levels'));if($before!==array())throw new RuntimeException('Unexpected preexisting default');
$value=get_option('interest_levels');
$row=$GLOBALS['SITE_DB']->query_select('config',array('*'),array('c_name'=>'interest_levels'));
if($value!=='0'||count($row)!==1||$row[0]['c_value']!=='0')throw new RuntimeException('Unexpected native default');
file_put_contents(__DIR__.'/native-interest-levels-row.json',json_encode($row,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
$result=array('php'=>PHP_VERSION,'native_default'=>'interest_levels','value'=>$value,'rows'=>count($row));
}catch(Throwable$e){$result=array('error'=>get_class($e),'message'=>$e->getMessage());}
file_put_contents(__DIR__.'/native-default-initialization.json',json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Native Newsletter default</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($result),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
