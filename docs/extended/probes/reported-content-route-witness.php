<?php
/** Observes actual SQL and native response; never fabricates module/service results. */
(function(){
 $GLOBALS["CONFIG_OPTIONS_CACHE"]["admin_banners"]=array("c_value"=>"0","_cached_string_value"=>"0");
 $dir=__DIR__;$v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$id=$_POST['content_id']??($_GET['content_id']??'');$method=$_SERVER['REQUEST_METHOD'];$kind=$id==='2147483601'?'missing':($method==='POST'?'duplicate-post':'form');$checks=array();
 if($kind==="missing"){require_code("failure");$GLOBALS["WANT_TEXT_ERRORS"]=true;} // Skip the unrelated HTML sitemap and its content cache writes.
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$g=require __DIR__.'/preservation.php';if(in_array(false,$g['checks'],true))throw new RuntimeException('Owned route baseline failed');$checks['full76_before']=true;
 $db=$GLOBALS['SITE_DB'];$tables=array('f_topics','f_posts','reported_content','news','logged_mail_messages','task_queue');$before=array();foreach($tables as$t)$before[$t]=$db->query_select($t,array('*'));
 if($kind==='missing'&&$db->query_select_value_if_there('news','id',array('id'=>2147483601))!==null)throw new RuntimeException('Missing fixture unexpectedly exists');
 if(!class_exists('W15RCWriteBackstop',false)){class W15RCWriteBackstop{public $blocked=0;public function run_pre($db,$sql,$max,$offset,$fail,$insert){if(preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i',$sql))return;if(preg_match('/^\s*(?:INSERT(?: IGNORE)? INTO|UPDATE|DELETE FROM)\s+`?'.preg_quote(get_table_prefix(),'/').'(?:post_tokens|sessions|values|cache|cache_on|cached_comcode_pages|tempcodecache)`?\b/i',$sql))return;if(preg_match("/^INSERT (?:IGNORE )?INTO `?".get_table_prefix()."theme_images`?[ (]/i",$sql))return;if(preg_match("~^UPDATE ".get_table_prefix()."f_members SET m_last_submit_time *= *[0-9]+ WHERE [(]id *= *".intval(get_member())."[)] *(?:LIMIT 1)? *$~i",$sql))return;++$this->blocked;throw new RuntimeException('Owned reported-content backstop blocked a non-framework write');}}}
 $w=new W15RCWriteBackstop();$old=$GLOBALS['UPON_QUERY_HOOKS_CACHE'];$GLOBALS['UPON_QUERY_HOOKS_CACHE']=($old??array())+array('w15_rc_backstop'=>$w);
 register_shutdown_function(function()use($dir,$v,$id,$method,$kind,$checks,$db,$tables,$before,$w,$old){
  $GLOBALS['UPON_QUERY_HOOKS_CACHE']=$old;
  try{
   foreach($tables as$t)$checks['complete_unchanged_'.$t]=$before[$t]===$db->query_select($t,array('*'));
   $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$g=require $dir.'/preservation.php';$checks['full76_after']=!in_array(false,$g['checks'],true);$checks['no_blocked_write']=$w->blocked===0;
   $r=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'kind'=>$kind,'method'=>$method,'checks'=>$checks,'blocked'=>$w->blocked,'owned_content'=>$id,'scope'=>'Ordinary native route; duplicate row preinserted as a fixture. No successful report or broad authorization/moderation acceptance.');
  }catch(Throwable$e){$r=array('php'=>PHP_VERSION,'error'=>get_class($e),'message'=>$e->getMessage(),'kind'=>$kind,'checks'=>$checks);}
  $f=$dir.'/route-'.$kind.'-php'.$v.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($r,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
 });
})();
