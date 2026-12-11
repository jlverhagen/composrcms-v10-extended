<?php
/** Actual task class with explicitly isolated CMS/database/filesystem adapters. */
if(PHP_SAPI!=='cli')exit(2);
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
define('FILE_WRITE_FAILURE_SILENT',1);define('FILE_WRITE_FIX_PERMISSIONS',2);
$root=$argv[2];if(!is_dir($root.'/lang_custom/TA'))throw new RuntimeException('Owned TA fixture directory required');
$checks=0;$cases=0;$failures=array();
function ck($v,$name){++$GLOBALS['checks'];if(!$v)throw new RuntimeException($name);}
function set_mass_import_mode(){}
function require_lang($n){}
function require_code($n){}
function unixify_line_format($s){return str_replace(array("\r\n","\r"),"\n",$s);}
function cms_file_put_contents_safe($p,$s,$flags){file_put_contents($p,$s);}
function safe_ini_set($n,$v){ck($n==='auto_detect_line_endings'&&$v==='1','legacy ini adapter');}
function get_option($n){ck($n==='interest_levels','option adapter');return '0';}
function get_custom_file_base(){return $GLOBALS['root'];}
function do_lang($s){return $s;}
function do_lang_tempcode($s,...$args){return $s;}
function escape_html($s){return $s;}
function integer_format($n){return strval($n);}
function log_it($n){ck($n==='IMPORT_NEWSLETTER_SUBSCRIBERS','action adapter');}
function add_newsletter_subscriber($email,$join,$confirm,$hash,$salt,$language,$first,$last){$GLOBALS['captured']=array('email'=>$email,'confirm'=>$confirm,'hash'=>$hash,'salt'=>$salt,'language'=>$language);}
class IsolatedLanguageDB{
 public $subscriptions=array();
 public function query_select_value_if_there($table,$field,$where){ck($table==='newsletter_subscribers'&&$field==='id','subscriber select adapter');return null;}
 public function query_insert($table,$row,...$rest){ck($table==='newsletter_subscribe','subscription insert adapter');$this->subscriptions[]=$row;}
}
require $argv[1];
foreach(array(',', ';')as$delimiter)foreach(array('hash-before-language','language-before-hash','unknown-language','no-language')as$name){
 ++$cases;
 try{
  $GLOBALS['SITE_DB']=new IsolatedLanguageDB();$GLOBALS['captured']=null;
  $header=array('email','hash','language','confirm code');$row=array('owned@example.invalid','owned-language-hash','TA',9321);$expected='TA';
  if($name==='language-before-hash'){$header=array('email','language','hash','confirm code');$row=array('owned@example.invalid','TA','owned-language-hash',9321);}
  if($name==='unknown-language'){$row[2]='W15_ABSENT_LANGUAGE';$expected='EN';}
  if($name==='no-language'){$header=array('email','hash','confirm code');$row=array('owned@example.invalid','owned-language-hash',9321);$expected='EN';}
  $path=tempnam($root,'csv-');$f=fopen($path,'wb');fputcsv($f,$header,$delimiter,escape:'\\');fputcsv($f,$row,$delimiter,escape:'\\');fclose($f);
  $r=(new Hook_task_import_newsletter_subscribers())->run('EN',1,1,$path);
  ck(is_array($r)&&$r[0]==='text/html'&&!file_exists($path),'task result/owned input consumption');
  ck($GLOBALS['captured']['language']===$expected,'language column '.$name);
  ck($GLOBALS['captured']['hash']==='owned-language-hash','independent hash column '.$name);
  ck($GLOBALS['captured']['confirm']===9321,'unconfirmed owned subscriber');
  ck(count($GLOBALS['SITE_DB']->subscriptions)===1,'one isolated subscription');
 }catch(Throwable$e){$failures[]=array('case'=>$name,'delimiter'=>$delimiter,'error'=>get_class($e),'message'=>$e->getMessage());}
}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'failures'=>$failures,'task_sha256'=>hash_file('sha256',$argv[1]),'scope'=>'Complete actual task class with isolated CMS helper/option/language/logging/database adapters and owned temp language directories/CSV files. No CMS bootstrap, native database, FPM/browser, mail, ordinary route or installed fixed-source acceptance. safe_ini_set captured, not native ini compatibility.'))."\n";
exit($failures?1:0);
