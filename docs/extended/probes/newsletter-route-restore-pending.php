<?php
/** Exact additive restoration of pre-batch pending records; no overwrite or deletion. */
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
try{
 if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))throw new RuntimeException('Administrator required');
 $db=$GLOBALS['SITE_DB'];$rows=json_decode(file_get_contents(__DIR__.'/incoming-before.json'),true,512,JSON_THROW_ON_ERROR);$restored=0;
 foreach($rows as$row){$got=$db->query_select('incoming_uploads',array('*'),array('id'=>$row['id']));if($got===array()){$db->query_insert('incoming_uploads',$row);++$restored;}else{$got=array_map(function($v){return$v===null?null:strval($v);},$got[0]);if($got!==$row)throw new RuntimeException('Existing pending ID has changed');}}
 $ok=true;foreach($rows as$row){$got=$db->query_select('incoming_uploads',array('*'),array('id'=>$row['id']));if(count($got)!==1||array_map(function($v){return$v===null?null:strval($v);},$got[0])!==$row)$ok=false;}
 $r=array('php'=>PHP_VERSION,'restored_rows'=>$restored,'original_rows'=>count($rows),'exact_original_rows'=>$ok,'total_rows'=>$db->query_select_value('incoming_uploads','COUNT(*)'));
}catch(Throwable$e){$r=array('error'=>get_class($e),'message'=>$e->getMessage());}
$f=__DIR__.'/pending-restored.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($r,JSON_PRETTY_PRINT));ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Restore backed pending upload records</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($r),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
