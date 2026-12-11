<?php
/** Native released private-topic callers; owned accounts7/8; no notification delivery. */
return(function(){
 $phase=$GLOBALS['W15_MESSAGING_PHASE']??'preflight';$dir=__DIR__;$path=$dir.'/state.json';$db=$GLOBALS['SITE_DB'];$f=$GLOBALS['FORUM_DB'];$checks=array();
 $ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Released messaging: '.$name);};
 require_code('extended_version');$ck(extended_distribution_version()==='2026.12.1-alpha.28','released_version');
 $ck(get_option('site_closed')==='1'&&get_site_default_lang()==='EN'&&!multi_lang_content(),'resting_site');
 foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
 foreach(array('cns_posts_action.php'=>'4b2bff87ba6e19698c20e54760c1a981d80b53660c7218407278ce01cc0d839c','cns_topics_action.php'=>'5a865a7307860b12147308dc76d1150c6849c16aa0ce0a7baa791b3d6ddbe2ba','cns_topicview.php'=>'5d0325740d9e35c2319ed1a0b081da97e2e2df221b1c086b58b0d9aae4a64179')as$n=>$h)$ck(hash_file('sha256',get_file_base().'/sources/'.$n)===$h,'released_'.$n);
 require_code('points');require_code('points2');require_code('notifications');require_code('cns_topics');require_code('cns_members2');require_code('cns_topics_action');require_code('cns_posts_action');require_code('cns_posts');require_code('cns_topicview');
 foreach(array(7=>'w15_bankr_1205',8=>'w15_bantr_1206')as$id=>$name){$r=$GLOBALS['FORUM_DRIVER']->get_member_row($id);$ck($r['m_username']===$name&&$r['m_validated']==0&&$r['m_allow_emails']==0&&$r['m_allow_emails_from_staff']==0&&$r['m_auto_monitor_contrib_content']==0,'owned_inactive_no_email_'.$id);}
 $state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):array('runs'=>array());
 $save=function()use(&$state,$path){file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);};
 $digest=function($rows){$rows=array_map('serialize',$rows);sort($rows);return hash('sha256',serialize($rows));};
 $snapshot=function()use($db,$f,$digest,&$state){
  $out=array();$ids=array_column($state['runs'],'topic');$posts=array();foreach($state['runs']as$r)foreach($r['posts']??array()as$id)$posts[]=$id;
  $tables=array('config','db_meta','db_meta_indices','notifications_enabled','digestives_tin','digestives_consumed','gifts','chargelog','group_points','members_gifts','group_privileges','member_category_access','group_category_access');
  foreach($tables as$t)$out[$t]=$digest($db->query_select($t,array('*')));
  foreach(array('f_topics','f_posts','f_read_logs','f_forums','f_groups','f_group_members','f_member_custom_fields')as$t){$rows=$f->query_select($t,array('*'));if($t==='f_member_custom_fields')foreach($rows as&$r){foreach(array_keys($r)as$k)if(substr($k,-13)==='__text_parsed')unset($r[$k]);}unset($r);if($t==='f_topics')$rows=array_filter($rows,function($r)use($ids){return !in_array($r['id'],$ids,true);});if($t==='f_posts')$rows=array_filter($rows,function($r)use($posts){return !in_array($r['id'],$posts,true);});if($t==='f_read_logs')$rows=array_filter($rows,function($r)use($ids){return !in_array($r['l_topic_id'],$ids,true);});$out[$t]=$digest($rows);}
  $out['member_identity']=$digest($f->query_select('f_members',array('id','m_username','m_email_address','m_pass_hash_salted','m_pass_salt','m_password_compat_scheme','m_validated','m_primary_group','m_language','m_avatar_url','m_is_perm_banned','m_cache_num_posts')));
  $GLOBALS['POINT_INFO_CACHE']=array();$GLOBALS['TOTAL_POINTS_CACHE']=array();foreach($f->query_select('f_members',array('id'))as$r){$id=$r['id'];$out['balances'][$id]=array(total_points($id),available_points($id),get_gift_points_used($id));}ksort($out);return$out;
 };
 if(!isset($state['before'])){$ck($phase==='preflight','baseline_only_preflight');$state['before']=$snapshot();$save();}
 if($phase==='reconcile_cache'){
  $proof=json_decode(file_get_contents($dir.'/custom-field-cache-proof.json'),true);$r=$proof['tables']['f_member_custom_fields'];$ck($r['added_keys']===0&&$r['removed_keys']===0&&!empty($r['changed_fields']),'independent_cache_proof');foreach(array_keys($r['changed_fields'])as$k)$ck(substr($k,-13)==='__text_parsed','derived_cache_only_'.$k);$now=$snapshot();$state['original_custom_field_cache_hash']=$state['before']['f_member_custom_fields'];$state['before']['f_member_custom_fields']=$now['f_member_custom_fields'];$ck($state['before']===$now,'other_original_keys_unchanged');$state['derived_cache_normalized']=true;$save();return array('php'=>PHP_VERSION,'phase'=>$phase,'checks'=>$checks);
 }
 if($phase==='diagnose'){$now=$snapshot();return array('php'=>PHP_VERSION,'phase'=>$phase,'changed_keys'=>array_keys(array_filter($state['before'],function($v,$k)use($now){return !array_key_exists($k,$now)||$now[$k]!==$v;},ARRAY_FILTER_USE_BOTH)));}
 $ck($state['before']===$snapshot(),'original_data_before');
 if($phase==='preflight')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'snapshot_keys'=>count($state['before']));
 $v=PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;$old=array();foreach(array('MEMBER_CACHED','FORCE_INVISIBLE_GUEST','IS_ACTUALLY_ADMIN','IS_ACTUALLY','NOTIFICATIONS_ON')as$k)$old[$k]=array(array_key_exists($k,$GLOBALS),$GLOBALS[$k]??null);$get=$_GET;$post=$_POST;$request=$_REQUEST;$report=error_reporting(E_ALL);
 set_error_handler(function($n,$s,$file,$line){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$file,$line);return false;});
 try{
  $who=in_array($phase,array('create','first'),true)?8:7;$_GET['keep_su']=$who===8?'w15_bantr_1206':'w15_bankr_1205';$GLOBALS['MEMBER_CACHED']=null;$GLOBALS['FORCE_INVISIBLE_GUEST']=false;$GLOBALS['NOTIFICATIONS_ON']=false;$_POST=array();$_REQUEST=array();$ck(get_member()===$who,'native_owned_su');$ck(!get_mass_import_mode(),'native_cache_effects_enabled');
  if($phase==='create'){
   $ck(!isset($state['runs'][$v]),'new_owned_runtime');$ck(cns_may_make_private_topic(8)&&cns_may_whisper(7,8),'native_topic_permissions');
   $id=cns_make_topic(null,'W15 alpha28 released caller '.$v,'',1,1,0,0,0,8,7,true);$state['runs'][$v]=array('topic'=>$id,'posts'=>array(),'complete'=>false);$save();
   $r=$f->query_select('f_topics',array('*'),array('id'=>$id))[0];$ck($r['t_forum_id']===null&&$r['t_pt_from']===8&&$r['t_pt_to']===7,'native_owned_private_topic');
  }elseif($phase==='first'||$phase==='reply'){
   $r=$state['runs'][$v];$first=$phase==='first';$ck(count($r['posts'])===($first?0:1),'exact_previous_post_count');
   $text=$first?'Owned alpha28 released-caller first post.':'Owned alpha28 released-caller reply.';
   $id=cns_make_post($r['topic'],$first?'W15 alpha28 '.$v:'',$text,is_starter:$first,validated:1,poster:$who,check_permissions:true,skip_post_checks:true,is_pt:true,send_notification:false);
   $state['runs'][$v]['posts'][]=$id;$save();$p=$f->query_select('f_posts',array('*'),array('id'=>$id))[0];$ck($p['p_topic_id']===$r['topic']&&$p['p_poster']===$who,'native_owned_post_identity');$ck($f->query_select_value('f_posts','COUNT(*)',array('p_topic_id'=>$r['topic']))===($first?1:2),'native_post_count');
  }elseif($phase==='read'){
   $r=$state['runs'][$v];$ck(count($r['posts'])===2,'owned_two_post_topic');$out=cns_read_in_topic($r['topic'],0,20,false,true);$ck($out['pt_from']===8&&$out['pt_to']===7&&$out['num_posts']===2,'native_read_topic_metadata');$state['runs'][$v]['complete']=true;$save();
  }else throw new RuntimeException('Unknown phase');
  $ck($state['before']===$snapshot(),'original_data_after');
 }finally{foreach($old as$k=>$r){if($r[0])$GLOBALS[$k]=$r[1];else unset($GLOBALS[$k]);}$_GET=$get;$_POST=$post;$_REQUEST=$request;restore_error_handler();error_reporting($report);}
 return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'topic'=>$state['runs'][$v]['topic'],'posts'=>$state['runs'][$v]['posts'],'complete'=>$state['runs'][$v]['complete'],'scope'=>'Actual released topic creation with native permission checks; post/reply native calls with check_permissions=true but skip_post_checks=true; actual permission-checked topic reader. Owned SU7/8, native notifications disabled request-locally; ordinary login/controller POST, flood/content-post checks and notification delivery excluded. No Bantr configured insult/reward or cron run. All existing snapshot rows and balances preserved; newly created owned topics/posts/read logs retained.');
})();
