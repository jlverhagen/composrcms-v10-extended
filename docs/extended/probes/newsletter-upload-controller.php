<?php
/** Admin-only real upload transport to the installed controller; not ordinary route authorization. */
if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))access_denied('I_ERROR');
return(function(){
 $dir='/home/composr/w15-newsletter-upload-live-20261210';$db=$GLOBALS['SITE_DB'];$v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$phase=$GLOBALS['W15_CSV_UPLOAD_PHASE']??'browser';$checks=array();$ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException('CSV upload: '.$n);};
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-post-messaging-preservation-20261210/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_before');
 require_code('newsletter');require_code('crud_module');require_code('global4');require_lang('newsletter');require_lang('cns');require_once(get_file_base().'/adminzone/pages/modules/admin_newsletter.php');
 $expected=json_decode(file_get_contents($dir.'/expected-'.$v.'.json'),true,512,JSON_THROW_ON_ERROR);$email=$expected['email'];
 $ck(hash_file('sha256',get_file_base().'/adminzone/pages/modules/admin_newsletter.php')==='0b7420187a33654a6a7677b96c90c9dbaa409edfbe637413d4e4076e94276400','released_controller');
 $ck(hash_file('sha256',get_file_base().'/sources/hooks/systems/tasks/import_newsletter_subscribers.php')==='e91b0ef3bda7deee7e9155ed8306e34e8060dec181dec5bb33c0e2edd6c16bc9','released_task');
 $ck($db->query_select('newsletter_subscribers',array('*'),array('email'=>$email))===array()&&$db->query_select('newsletter_subscribe',array('*'),array('email'=>$email))===array(),'new_owned_address_absent');
 if($phase!=='browser')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'scope'=>'Read-only current preservation and source/address preflight.');
 $ob=new Module_admin_newsletter();$ob->title=get_screen_title('IMPORT_NEWSLETTER_SUBSCRIBERS');
 if(!isset($_POST['id']))return array('html'=>$ob->import_subscribers()->evaluate(),'form'=>true);
 $ck(post_param_integer('id')===1&&post_param_integer('level')===4,'owned_target_selection');
 require_code('uploads');$plupload=is_plupload(true);
 $ck(isset($_FILES['file'])&&is_file($_FILES['file']['tmp_name']),'native_uploaded_file_present');
 $real=is_uploaded_file($_FILES['file']['tmp_name']);$ck($real||$plupload,'actual_php_or_native_plupload_upload');
 $ck(filesize($_FILES['file']['tmp_name'])<2048&&hash_file('sha256',$_FILES['file']['tmp_name'])===$expected['sha256'],'uploaded_exact_owned_csv');
 $ck($db->query_select_value('newsletters','COUNT(*)',array('id'=>1))===1,'existing_newsletter');
 $oldConfig=$GLOBALS['CONFIG_OPTIONS_CACHE'];$oldGet=$_GET;$oldMass=get_mass_import_mode();$oldLimit=$GLOBALS['NO_QUERY_LIMIT'];$oldHooks=$GLOBALS['UPON_QUERY_HOOKS_CACHE'];$oldReport=error_reporting(E_ALL);
 if(!class_exists('W15CsvUploadGuard',false)){class W15CsvUploadGuard{public $prefix;public $email;public $writes=0;public $blocked=0;public function run_pre($ob,$q,$max,$start,$fail,$insert){if(preg_match('/^\s*\(?\s*(SELECT|SHOW)\b/i',$q))return;$t=preg_quote($this->prefix,'/');$ok=false;if(preg_match('/^INSERT INTO '.$t.'newsletter_(subscribers|subscribe) \([a-z_, ]+\) VALUES \(.+\)$/s',$q))$ok=strpos($q,"'".$this->email."'")!==false;if(preg_match('/^DELETE FROM '.$t.'newsletter_(subscribers|subscribe) WHERE \((?:newsletter_id=1 AND )?email=\x27([^\x27]+)\x27(?: AND newsletter_id=1)?\)\s*(?:LIMIT 1)?\s*$/',$q,$m))$ok=$m[2]===$this->email;if(!$ok){++$this->blocked;throw new RuntimeException('Unexpected controller SQL write blocked');}++$this->writes;}}}
 $guard=new W15CsvUploadGuard();$guard->prefix=$db->get_table_prefix();$guard->email=$email;$GLOBALS['UPON_QUERY_HOOKS_CACHE']=($oldHooks??array())+array('w15_csv_upload'=>$guard);
 set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});$result=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>'upload','native_php_uploaded_file'=>$real,'native_plupload'=>$plupload);$native='';
 try{
  $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');$_GET['keep_debug_tasks']='1';
  $ck(get_option('stats_when_closed')==='0','request_local_logging_policy');
  $native=$ob->import_subscribers()->evaluate();$ck(is_string($native)&&strpos(strip_tags($native),'1')!==false,'native_controller_result');
  $rows=$db->query_select('newsletter_subscribers',array('*'),array('email'=>$email));$ck(count($rows)===1,'one_owned_subscriber_created');$result['owned_subscriber_id']=$rows[0]['id'];foreach($expected['fields']as$k=>$value)$ck($rows[0][$k]===$value,'imported_'.$k);
  $rows=$db->query_select('newsletter_subscribe',array('*'),array('email'=>$email));$ck(count($rows)===1&&$rows[0]['newsletter_id']===1&&$rows[0]['the_level']===4,'one_owned_level4_subscription');$ck($guard->blocked===0,'no_unexpected_sql_write');
 }catch(Throwable$e){$result+=array('error'=>get_class($e),'message'=>$e->getMessage(),'file'=>$e->getFile(),'line'=>$e->getLine());}
 finally{
  $db->query_delete('newsletter_subscribe',array('email'=>$email));$db->query_delete('newsletter_subscribers',array('email'=>$email));$removed=$db->query_select('newsletter_subscribe',array('*'),array('email'=>$email))===array()&&$db->query_select('newsletter_subscribers',array('*'),array('email'=>$email))===array();
  $GLOBALS['UPON_QUERY_HOOKS_CACHE']=$oldHooks;$GLOBALS['CONFIG_OPTIONS_CACHE']=$oldConfig;$_GET=$oldGet;set_mass_import_mode($oldMass);$GLOBALS['NO_QUERY_LIMIT']=$oldLimit;restore_error_handler();error_reporting($oldReport);
 }
 $ck($removed,'new_owned_rows_removed');$GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-post-messaging-preservation-20261210/preservation.php';$ck(!in_array(false,$p['checks'],true),'full76_after');
 $result+=array('checks'=>$checks,'owned_write_statements'=>$guard->writes,'unexpected_writes'=>$guard->blocked,'all_new_rows_removed'=>$removed,'native_result_text'=>strip_tags($native),'scope'=>'Actual browser uploaded file and installed Module_admin_newsletter::import_subscribers with native task dispatch forced immediate by request-local supported debug selector. Admin-only owned-file transport; ordinary route POST authorization, preview/mail/scheduling untested. Logging policy is request-local, owned rows removed in same request; masters/reports retained.');
 $path=$dir.'/upload-php'.$v.'.json';if(is_file($path))$path.='.'.strval(time());file_put_contents($path,json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
 return array('html'=>$native.'<pre id="w15-csv-upload-result">'.escape_html(json_encode($result,JSON_THROW_ON_ERROR)).'</pre>','form'=>false);
})();
