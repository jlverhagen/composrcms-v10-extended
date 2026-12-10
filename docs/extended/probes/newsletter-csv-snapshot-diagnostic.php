<?php
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
try {
$db=$GLOBALS['SITE_DB'];$f=$GLOBALS['FORUM_DB'];require_code('points');
$state=json_decode(file_get_contents('/home/composr/w15-nusearch-helper-live-20261210/state.json'),true);
$digest=function($rows){$rows=array_map('serialize',$rows);sort($rows);return hash('sha256',serialize($rows));};
$src=file_get_contents('/home/composr/w15-nusearch-helper-live-20261210/nusearch-helper-installed.php');
$start=strpos($src,'$snapshot=function()');$end=strpos($src,'if(!isset($state', $start);
if($start===false||$end===false)throw new RuntimeException('Snapshot extraction failed');
eval(substr($src,$start,$end-$start));
$current=$snapshot();file_put_contents(__DIR__.'/post-upgrade-snapshot.json',json_encode($current,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
$config=array();foreach($db->query_select('config',array('*'))as$row){$fields=array();foreach($row as$k=>$v)$fields[$k]=is_null($v)?null:hash('sha256',strval($v));$config[$row['c_name']]=$fields;}
file_put_contents(__DIR__.'/current-config-field-hashes.json',json_encode($config,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
$changed=array();foreach($state['prior']as$k=>$v)if(!array_key_exists($k,$current)||$current[$k]!==$v)$changed[]=$k;
$result=array('php'=>PHP_VERSION,'old_keys'=>count($state['prior']),'current_keys'=>count($current),'changed_keys'=>$changed,'added_keys'=>array_values(array_diff(array_keys($current),array_keys($state['prior']))),'config_rows'=>count($config));
}catch(Throwable$e){$result=array('error'=>get_class($e),'message'=>$e->getMessage());}
file_put_contents(__DIR__.'/snapshot-diagnostic.json',json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>CSV snapshot diagnostic</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($result),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
