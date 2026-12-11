<?php
/** Released Core: native null boundaries, unsubmitted comments, chooser and cache calls. */
return (function(){
 $phase=$GLOBALS['W15_CORE_RETEST_PHASE']??'preflight';$dir=__DIR__;$db=$GLOBALS['SITE_DB'];$f=$GLOBALS['FORUM_DB'];$checks=array();$cases=0;
 $ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Released Core: '.$name);};
 require_code('extended_version');$ck(extended_distribution_version()==='2026.12.1-alpha.28','released_version');
 $ck(get_option('site_closed')==='1'&&get_site_default_lang()==='EN'&&!multi_lang_content(),'resting_site');
 foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
 $hashes=array('sources/cns_posts_action.php'=>'4b2bff87ba6e19698c20e54760c1a981d80b53660c7218407278ce01cc0d839c','sources/cns_topics_action.php'=>'5a865a7307860b12147308dc76d1150c6849c16aa0ce0a7baa791b3d6ddbe2ba','sources/cns_topicview.php'=>'5d0325740d9e35c2319ed1a0b081da97e2e2df221b1c086b58b0d9aae4a64179','sources/forum/cns.php'=>'3711f12f05facb477c4b53b410460f0215ce5192e8e2a7a763c5f49a3be40013','sources/hooks/systems/ajax_tree/choose_forum.php'=>'913be458f4cb69e1c5264cdfff01b1172801503f107dddf80c39f04294d5566f');
 foreach($hashes as$name=>$hash)$ck(hash_file('sha256',get_file_base().'/'.$name)===$hash,'released_hash_'.basename($name));
 $oldphase=$GLOBALS['W15_NUSEARCH_HELPER_PHASE']??null;$GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';
 $preserve=function()use($ck){$r=require '/home/composr/w15-alpha28-live-20261210/csv-preservation.php';$ck(!empty($r['checks'])&&!in_array(false,$r['checks'],true),'native_76_key_preservation');};$preserve();
 $default=json_decode(file_get_contents('/home/composr/w15-alpha28-live-20261210/native-interest-levels-row.json'),true);$ck($default===$db->query_select('config',array('*'),array('c_name'=>'interest_levels')),'added_native_default_preserved');
 $ck($GLOBALS['FORUM_DRIVER']->get_username(7)==='w15_bankr_1205'&&$GLOBALS['FORUM_DRIVER']->get_username(8)==='w15_bantr_1206','owned_member_identities');
 if($phase==='preflight')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks);
 require_code('caches2');require_code('notifications');require_code('hooks/systems/profiles_tabs/comments');require_code('hooks/systems/ajax_tree/choose_forum');require_lang('member_comments');
 $keys=array('UPON_QUERY_HOOKS_CACHE','CONFIG_OPTIONS_CACHE','BLOCKS_CACHE','SMART_CACHE','NOTIFICATIONS_ON','TOPIC_IS_THREADED_CACHE','MEMBER_CACHED','FORCE_INVISIBLE_GUEST','IS_ACTUALLY_ADMIN','IS_ACTUALLY','MASS_IMPORT_HAPPENING','STATIC_CACHE_ENABLED');$saved=array();foreach($keys as$k)$saved[$k]=array(array_key_exists($k,$GLOBALS),$GLOBALS[$k]??null);
 $get=$_GET;$post=$_POST;$report=error_reporting(E_ALL);$cacheMode=preg_match('/^cache([012])$/D',$phase,$match)===1;
 if(!class_exists('W15CoreRetestGuard',false)){class W15CoreRetestGuard{public $allowCache=false;public $blocked=0;public $tokenWrites=0;public $cacheWrites=0;public function run_pre($ob,$q,$max,$start,$fail,$insert){if(preg_match('/^\s*\(?\s*(SELECT|SHOW)\b/i',$q))return;$tokens=preg_quote($GLOBALS['SITE_DB']->get_table_prefix().'post_tokens','/');if(!$this->allowCache&&preg_match('/^\s*INSERT INTO\s+'.$tokens.'\b/i',$q)){++$this->tokenWrites;return;}$cache=preg_quote($GLOBALS['SITE_DB']->get_table_prefix().'cache','/');if($this->allowCache&&preg_match('/^\s*(?:INSERT INTO|DELETE FROM)\s+'.$cache.'\b/i',$q)){++$this->cacheWrites;return;}++$this->blocked;file_put_contents(__DIR__.'/blocked-'.$GLOBALS['W15_CORE_RETEST_PHASE'].'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json',json_encode(array('query'=>$q,'trace'=>debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS)),JSON_PRETTY_PRINT));throw new RuntimeException('Core retest blocked unexpected SQL write');}}}
 $guard=new W15CoreRetestGuard();$guard->allowCache=$cacheMode;$GLOBALS['UPON_QUERY_HOOKS_CACHE']=($GLOBALS['UPON_QUERY_HOOKS_CACHE']??array())+array('w15_core_retest'=>$guard);
 set_error_handler(function($n,$s,$file,$line){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$file,$line);return false;});
 $digest=function($rows){$rows=array_map('serialize',$rows);sort($rows);return hash('sha256',serialize($rows));};
 try{
  if($cacheMode){
   $index=(int)$match[1];$names=array('side_cns_private_topics','_new_pp','_get_pts');
   $ck($GLOBALS['PERSISTENT_CACHE']===null,'no_persistent_cache_to_invalidate');$ck(!get_mass_import_mode(),'native_decache_enabled');
   $_GET['keep_su']='w15_bankr_1205';$GLOBALS['MEMBER_CACHED']=null;$GLOBALS['FORCE_INVISIBLE_GUEST']=false;$ck(get_member()===7,'native_owned_su');
   $all=$db->query_select('cache',array('*'));$before=$digest($all);$original=array_values(array_filter($all,function($r)use($names){return $r['the_member']===7&&in_array($r['cached_for'],$names,true);}));
   $token='w15_core_1210_'.$phase.'_'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION;$ck($db->query_select_value('cache','COUNT(*)',array('identifier'=>$token))===0,'unique_owned_cache_token');
   $backup=$dir.'/'.$phase.'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.cache-before.serialized';$ck(!is_file($backup),'cache_backup_absent');file_put_contents($backup,serialize($all));chmod($backup,0600);
   $where='the_member=7 AND ('.implode(' OR ',array_map(function($n){return db_string_equal_to('cached_for',$n);},$names)).')';
   try{
    foreach(array(7,8)as$member)foreach($names as$name)$db->query_insert('cache',array('cached_for'=>$name,'identifier'=>$token,'the_theme'=>'default','staff_status'=>0,'the_member'=>$member,'groups'=>'','is_bot'=>0,'timezone'=>'','lang'=>'EN','the_value'=>serialize('W15 owned released-Core cache fixture'),'dependencies'=>'','date_and_time'=>time()));
    $paths=array('sources/cns_posts_action.php','sources/cns_topics_action.php','sources/cns_topicview.php');$code=file_get_contents(get_file_base().'/'.$paths[$index]);
    $ck(preg_match('/decache\(array\(\s*array\(\x27side_cns_private_topics\x27, null\).*?;/s',$code,$call)===1,'exact_released_call_extracted');
    $with=7;$pt_to=7;eval($call[0]);++$cases;
    $ck($db->query_select_value('cache','COUNT(*)',array('identifier'=>$token,'the_member'=>7))===0,'native_recipient_invalidated');
    $ck($db->query_select_value('cache','COUNT(*)',array('identifier'=>$token,'the_member'=>8))===3,'native_other_member_preserved');
   }finally{
    $db->query_delete('cache',array('identifier'=>$token));$db->query('DELETE FROM '.$db->get_table_prefix().'cache WHERE '.$where);
    foreach($original as$row)$db->query_insert('cache',$row);
   }
   $ck($digest($db->query_select('cache',array('*')))===$before,'complete_cache_table_restored');
   $source=$paths[$index];
  }else{
   $_GET['keep_cache']='0';$_GET['cache']='0';$GLOBALS['SMART_CACHE']=clone $GLOBALS['SMART_CACHE'];$GLOBALS['SMART_CACHE']->paused=true;$GLOBALS['NOTIFICATIONS_ON']=false;
   unset($_GET['threaded']);$GLOBALS['TOPIC_IS_THREADED_CACHE']=array();
   $ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded(null)===false,'null_topic_cold');++$cases;
   $ck(array_key_exists('',$GLOBALS['TOPIC_IS_THREADED_CACHE'])&&$GLOBALS['TOPIC_IS_THREADED_CACHE']['']===null,'null_legacy_empty_slot');
   $ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded(null)===false,'null_topic_warm');++$cases;
   $GLOBALS['TOPIC_IS_THREADED_CACHE']['']=1;$ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded(null)===true,'existing_empty_slot');++$cases;
   foreach(array(0,'0',2147483000)as$i=>$id){$ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded($id)===false,'missing_or_zero_topic_'.$i);++$cases;}
   $row=$f->query_select('f_topics',array('id','t_forum_id'),null,'ORDER BY id',1)[0];$expected=$row['t_forum_id']===null?false:($f->query_select_value('f_forums','f_is_threaded',array('id'=>$row['t_forum_id']))==1);
   $ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded($row['id'])===$expected,'existing_topic_native_sql');++$cases;
   $cache=$GLOBALS['TOPIC_IS_THREADED_CACHE'];$_GET['threaded']='1';$ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded(null)===true&&$cache===$GLOBALS['TOPIC_IS_THREADED_CACHE'],'explicit_override_no_cache_write');++$cases;unset($_GET['threaded']);
   $subscription=array('l_member_id'=>7,'l_notification_code'=>'comment_posted','l_code_category'=>'block_main_comments_w15_bankr_1205_member');$beforeSub=$db->query_select('notifications_enabled',array('*'),$subscription);$beforeForum=$f->query_select('f_forums',array('*'),array('id'=>9));$ck(count($beforeSub)===1&&count($beforeForum)===1,'retained_forum_and_subscription_exist');
   $GLOBALS['CONFIG_OPTIONS_CACHE']['is_on_comments']=array('c_value'=>'1','_cached_string_value'=>'1');$GLOBALS['BLOCKS_CACHE']=array();$_POST=array();$hook=new Hook_profiles_tabs_comments();$ck($hook->is_active(7,get_member()),'native_comments_active');
   $ck($hook->render_tab(7,get_member(),true)[1]===null,'native_deferred_tab');++$cases;
   foreach(array(array(),array('w15_owned_interest'=>'1'),array())as$i=>$posted){$_POST=$posted;$out=$hook->render_tab(7,get_member(),$i===1);$html=$out[1]->evaluate();file_put_contents($dir.'/forms-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-'.$i.'.html',$html);$ck(strpos($html,'_comment_form_post')!==false,'native_unsubmitted_form_'.$i);++$cases;}
   $_POST=array();$ck($beforeSub===$db->query_select('notifications_enabled',array('*'),$subscription),'retained_subscription_unchanged');$ck($beforeForum===$f->query_select('f_forums',array('*'),array('id'=>9)),'retained_forum_unchanged');
   require_code('cns_forums');require_code('cns_forums2');require_code('cns_topics');$tree=cns_get_forum_tree(null,null,'',null,null,false,1,true);$nulls=count(array_filter($tree,function($r){return $r['group']===null;}));$ck($nulls>0,'native_tree_contains_null_group');
   $chooser=new Hook_choose_forum();foreach(array(array('levels_to_expand'=>0),array('levels_to_expand'=>1,'compound_list'=>true),array('levels_to_expand'=>0,'addable_filter'=>true))as$i=>$options){$xml=$chooser->run(null,$options);file_put_contents($dir.'/chooser-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-'.$i.'.xml',$xml);$parsed=simplexml_load_string($xml);$ck($parsed!==false&&count($parsed->category)>0,'native_chooser_xml_'.$i);++$cases;}
   $fallback=$chooser->simple(null,array(),9)->evaluate();$ck(strpos($fallback,'value="9"')!==false,'native_chooser_fallback_owned_forum');++$cases;
  }
  $ck($guard->blocked===0,'no_unexpected_sql_write');
 }finally{foreach($saved as$k=>$v){if($v[0])$GLOBALS[$k]=$v[1];else unset($GLOBALS[$k]);}$_GET=$get;$_POST=$post;restore_error_handler();error_reporting($report);}
 $preserve();$ck($default===$db->query_select('config',array('*'),array('c_name'=>'interest_levels')),'default_preserved_after');$GLOBALS['W15_NUSEARCH_HELPER_PHASE']=$oldphase;
 return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'cases'=>$cases,'cache_source'=>$source??null,'allowed_cache_writes'=>$guard->cacheWrites,'native_token_inserts'=>$guard->tokenWrites,'unexpected_write_attempts'=>$guard->blocked,'null_group_rows'=>$nulls??null,'scope'=>$cacheMode?'Exact released call from one native caller, real CMS decache/MySQL and owned7/8 cache rows; complete original SQL cache table restored. No new private topic/post/reward or full caller/controller acceptance.':'Actual installed null-topic driver, existing owned profile hook/main_comments/Tempcode unsubmitted forms and real chooser tree/SQL/XML/fallback. Request-local comments/cache/notification settings restored; native unsubmitted-form CSRF token INSERTs only are allowed and counted separately. Token validation/submission acceptance excluded. No comment posting/config save or notification delivery.');
})();
