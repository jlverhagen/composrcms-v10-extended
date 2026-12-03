<?php
namespace W15Transcoder;
/** Diagnostics only; no native shell, network, CMS bootstrap or filesystem mutations. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1];$mode=$argv[2];$checks=0;$cases=0;$failures=array();$observed=array();$effects=array();$fs=array();$cursor=0;
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new \ErrorException($s,0,$n,$f,$l);}return false;});
class StopFixture extends \Exception{}
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];$level=ob_get_level();ob_start();try{$f();}catch(\Throwable$e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}finally{while(ob_get_level()>$level){ob_end_clean();}}}
function effect($name,$args){$GLOBALS['effects'][]=array($name,$args);}
function ini_set(...$a){effect('ini',$a);return '';}
function set_time_limit(...$a){return true;}
function getcwd(){return '/fixture/transcoder';}
function gethostname(){return 'fixture.invalid';}
function opendir($p){effect('open_dir',array($p));return 1;}
function readdir($h){$names=array('.','..',$GLOBALS['input']);return $names[$GLOBALS['cursor']++]??false;}
function closedir($h){}
function clearstatcache(){}
function file_exists($p){return isset($GLOBALS['fs'][$p]);}
function is_file($p){return file_exists($p);}
function filesize($p){return $GLOBALS['fs'][$p]??false;}
function unlink($p){effect('unlink',array($p));$exists=file_exists($p);unset($GLOBALS['fs'][$p]);return $exists;}
function rename($a,$b){$exists=file_exists($a);effect('rename',array($a,$b,$exists));if($exists){$GLOBALS['fs'][$b]=$GLOBALS['fs'][$a];unset($GLOBALS['fs'][$a]);}return $exists;}
function file_get_contents($p){effect('http_read',array($p));return 'fixture';}
function file_put_contents($p,$v){effect('write',array($p,$v));$GLOBALS['fs'][$p]=strlen($v);return strlen($v);}
function shell_exec($c){effect('shell',array($c));if($GLOBALS['encode_success']&&strpos($c,'ffmpeg')!==false){$GLOBALS['fs']['/fixture/transcoder/done/clip.m4v']=20;}return null;}
function usleep($n){throw new \RuntimeException('unexpected unbounded queue wait');}
function require_code($s){effect('require',array($s));}
function get_table_prefix(){return 'fixture_';}
function get_custom_file_base(){return '/fixture/cms';}
function fopen($p,$mode){effect('fopen',array($p,$mode));return 'fixture_handle';}
function flock(...$a){return true;}
function fclose($h){return true;}
function http_download_file(...$a){effect('http_download',$a);return 'fixture';}
function get_option($k){return 'https://fixture.invalid/transcoder';}
function db_escape_string($s){return str_replace("'","''",$s);}
function intelligent_write_error($s){throw new StopFixture('write');}
function fix_permissions($p){}function sync_file_move(...$a){}function mkdir(...$a){return true;}
function cms_version_number(){return 10.0;}
class DBFixture{public function query($q){effect('sql',array($q));return array();}}
function evaluate_source($code){$rewritten='';foreach(token_get_all($code)as$t){$rewritten.=is_array($t)?($t[0]===T_EXIT?'throw new StopFixture':$t[1]):$t;}eval('namespace '.__NAMESPACE__.';'.substr($rewritten,5));}
$_SERVER['SCRIPT_NAME']='/transcoder/queue.php';$_SERVER['HTTP_HOST']='fixture.invalid';$_SERVER['argv']=array('queue.php','once'=>true);$_GET=array();
if(strpos($mode,'queue_')===0){
 tc($mode,function()use($root,$mode){$GLOBALS['input']=$mode==='queue_passthrough'?'clip.mp4':'clip.avi';$path='/fixture/transcoder/queue/'.$GLOBALS['input'];$GLOBALS['fs'][$path]=20;$GLOBALS['encode_success']=$mode==='queue_success';evaluate_source(\file_get_contents($root.'/transcoder/queue.php'));
  $renames=array_values(array_filter($GLOBALS['effects'],function($x){return $x[0]==='rename';}));$http=array_values(array_filter($GLOBALS['effects'],function($x){return $x[0]==='http_read';}));$shell=array_values(array_filter($GLOBALS['effects'],function($x){return $x[0]==='shell';}));
  if($mode==='queue_passthrough'){ck(!isset($GLOBALS['fs'][$path])&&$http===array()&&$shell===array(),'known pass-through deleted without delivery');$GLOBALS['observed'][]='Already-supported input is deleted without output or callback.';}
  if($mode==='queue_failure'){ck(!isset($GLOBALS['fs'][$path])&&count($renames)===1&&$renames[0][1][2]===false,'known failed input unlinked before rename');$GLOBALS['observed'][]='Failed input removed before attempted fail-directory rename.';}
  if($mode==='queue_success'){ck(count($http)===1&&strpos($http[0][1][0],'transcoderdone%2F')!==false,'known missing callback path slash');$GLOBALS['observed'][]='Callback URL joins transcoder and done without a separator.';}
  ck(tr_get_mime_type('avi')==='video/mpeg'&&tr_get_mime_type('unknown')==='application/octet-stream','native MIME helper');
 });
}elseif($mode==='registry'){
 tc('registry',function()use($root){evaluate_source(\file_get_contents($root.'/sources_custom/hooks/systems/addon_registry/transcoder.php'));$r=new Hook_addon_registry_transcoder();ck(count($r->get_file_list())===12,'twelve payloads');foreach($r->get_file_list()as$p){ck(is_file_native($root.'/'.$p),'payload exists');}ck($r->get_version()===10.0&&strpos($r->get_description(),'programmer')!==false,'developer scope');});
}elseif(strpos($mode,'receive_')===0){
 tc($mode,function()use($root,$mode){$_GET['file']=$mode==='receive_array'?array('bad'):'https://fixture.invalid/clip.avi';if($mode==='receive_missing'){unset($_GET['file']);}
  if($mode==='receive_array'){try{evaluate_source(\file_get_contents($root.'/transcoder/receive_script.php'));throw new \RuntimeException('expected type failure');}catch(\TypeError$e){ck(true,'native non-scalar failure');$GLOBALS['observed'][]=get_class($e).': '.$e->getMessage();}}
  elseif($mode==='receive_missing'){try{evaluate_source(\file_get_contents($root.'/transcoder/receive_script.php'));throw new \RuntimeException('expected controlled exit');}catch(StopFixture$e){ck($e->getMessage()==='Security issue','existing absent-file exit');}}
  else{evaluate_source(\file_get_contents($root.'/transcoder/receive_script.php'));$writes=array_values(array_filter($GLOBALS['effects'],function($x){return $x[0]==='write';}));ck(count($writes)===1,'standalone write captured without authentication');$GLOBALS['observed'][]='Standalone receiver reaches captured fetch and write with no authentication adapter.';}
 });
}elseif(strpos($mode,'callback_')===0){
 tc($mode,function()use($root,$mode){$GLOBALS['SITE_DB']=new DBFixture();$_GET=array('url'=>'https://fixture.invalid/done/clip.m4v');if($mode==='callback_missing'){unset($_GET['url']);}$code=\file_get_contents($root.'/data_custom/receive_transcoded_file.php');$marker="require_code('database_action');";$code='<?php '.substr($code,strpos($code,$marker));
  if($mode==='callback_missing'){try{evaluate_source($code);throw new \RuntimeException('expected native missing request');}catch(\ErrorException$e){ck(strpos($e->getMessage(),'Undefined array key')!==false,'actual missing request');$GLOBALS['observed'][]=get_class($e).': '.$e->getMessage();}}
  else{evaluate_source($code);$opens=array_values(array_filter($GLOBALS['effects'],function($x){return $x[0]==='fopen';}));$sql=array_values(array_filter($GLOBALS['effects'],function($x){return $x[0]==='sql'&&strpos($x[1][0],'UPDATE')===0;}));ck(count($opens)===1&&$opens[0][1][0]==='/fixture/cms/uploads/catalogues/clip.m4v'&&count($sql)===1,'no matching row still opens output and updates catalogue');$GLOBALS['observed'][]='Callback reaches captured output/download/update despite no matching job/media row.';}
 });
}elseif(strpos($mode,'move_')===0){
 tc($mode,function()use($root,$mode){$_GET=array('file'=>'https://fixture.invalid/done/clip.m4v');if($mode==='move_array'){$_GET['file']=array('bad');try{evaluate_source(\file_get_contents($root.'/transcoder/move_to_sent.php'));throw new \RuntimeException('expected native type failure');}catch(\TypeError$e){ck(true,'non-scalar move request');$GLOBALS['observed'][]=get_class($e).': '.$e->getMessage();}}else{$GLOBALS['fs']['/fixture/transcoder/done/clip.m4v']=20;evaluate_source(\file_get_contents($root.'/transcoder/move_to_sent.php'));ck(isset($GLOBALS['fs']['/fixture/transcoder/sent/clip.m4v']),'standalone captured move with no auth');$GLOBALS['observed'][]='Standalone move reaches captured rename without authentication adapter.';}});
}
function is_file_native($p){return \is_file($p);}
echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'assertions'=>$checks,'diagnostic_cases'=>$cases,'harness_failures'=>$failures,'observed_unsupported_behaviors'=>$observed,'effects'=>$effects,'maintenance_decision'=>'pending_owner_case_by_case','compatibility_accepted'=>false,'limits'=>'Unchanged source in fixture namespace; callback bootstrap omitted and exit becomes fixture exception. Native PHP regex/strings/arrays only. All shell/network/config/directory/file read-write-move-delete/DB/HTTP are inert captured services; no encoder, network, native filesystem mutation, live CMS/FPM/browser, exploitability/security, media quality or full compatibility acceptance.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
