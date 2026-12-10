<?php
/** Installed native profile-tab lifecycle and unsubmitted comments; owned member7 only. */
return (function () {
    $phase=$GLOBALS['W15_MEMBER_COMMENTS_PHASE']??'accept';$checks=array();
    $ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Member comments: '.$name);};
    $dir=dirname(get_custom_file_base()).'/w15-member-comments-live-20261209';$path=$dir.'/state.json';
    $state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):array();
    $save=function()use(&$state,$path){file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);};
    $db=$GLOBALS['SITE_DB'];$f=$GLOBALS['FORUM_DB'];$owner=7;$username='w15_bankr_1205';$category='block_main_comments_'.$username.'_member';
    $ck(get_forum_type()==='cns'&&addon_installed('cns_forum'),'native_forum_dependency');
    $ck(get_option('site_closed')==='1'&&get_site_default_lang()==='EN'&&!multi_lang_content(),'resting_site_language');
    foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
    $ck($GLOBALS['FORUM_DRIVER']->get_username($owner)===$username,'owned_profile_subject');require_code('points');
    $digest=function($rows){$rows=array_map('serialize',$rows);sort($rows);return hash('sha256',serialize($rows));};
    $snapshot=function()use($db,$f,&$state,$digest,$owner,$category){
        $out=array();$tables=array('gifts','chargelog','group_points','members_gifts','iotd','download_downloads','download_logging','notifications_enabled','digestives_tin','digestives_consumed','group_category_access','member_category_access','group_privileges','rating','review_supplement','config');
        foreach($db->query_select('db_meta',array('m_table'))as$r){$t=$r['m_table'];if(preg_match('/^(booking|bookable|buildr|calendar|quiz|catalogue|prices|members_diseases)/',$t))$tables[]=$t;}
        foreach(array_unique($tables)as$t){if(!$db->table_exists($t))continue;$rows=$db->query_select($t,array('*'));if($t==='config'&&!empty($state['native_comment_text_default']))$rows=array_values(array_filter($rows,function($r){return$r['c_name']!=='comment_text';}));if($t==='notifications_enabled')$rows=array_values(array_filter($rows,function($r)use($owner,$category){return !($r['l_member_id']===$owner&&$r['l_notification_code']==='comment_posted'&&$r['l_code_category']===$category);}));$out[$t]=$digest($rows);}
        foreach(array('f_groups','f_group_members','f_member_custom_fields','f_forum_groupings','f_topics','f_posts','f_forums')as$t){$rows=$f->query_select($t,array('*'));if($t==='f_forums'&&isset($state['forum_id']))$rows=array_values(array_filter($rows,function($r)use(&$state){return$r['id']!==$state['forum_id'];}));$out[$t]=$digest($rows);}
        $out['member_identity']=$digest($f->query_select('f_members',array('id','m_username','m_email_address','m_pass_hash_salted','m_pass_salt','m_password_compat_scheme','m_validated','m_primary_group','m_language','m_avatar_url','m_is_perm_banned')));
        foreach($f->query_select('f_members',array('id'),null,'ORDER BY id')as$r){$id=$r['id'];$GLOBALS['TOTAL_POINTS_CACHE']=array();$GLOBALS['POINT_INFO_CACHE']=array();$out['balances'][$id]=array(total_points($id),available_points($id),get_gift_points_used($id));}ksort($out);return$out;
    };
    $map=array('l_member_id'=>$owner,'l_notification_code'=>'comment_posted','l_code_category'=>$category);
    if(!isset($state['prior'])){
        $ck($phase==='preflight','baseline_preflight_only');$ck($GLOBALS['FORUM_DRIVER']->forum_id_from_name('Member comments')===null,'backing_forum_absent_before');
        $ck($db->query_select_value('notifications_enabled','COUNT(*)',$map)===0,'owned_subscription_absent_before');
        $ck($f->query_select_value('notifications_enabled','COUNT(*)',array('l_notification_code'=>'cns_topic','l_code_category'=>strval(db_get_first_id())))===0,'no_parent_subscriptions_to_copy');
        $state['prior']=$snapshot();$save();
    }
    if($phase==='preflight'&&!isset($state['prior']['config'])){$state['prior']['config']=$digest($db->query_select('config',array('*')));$save();}
    if($phase==='recover'&&!isset($state['forum_id'])){
        $rows=$f->query_select('f_forums',array('*'),array('f_name'=>'Member comments'));
        $ck(count($rows)===1&&$rows[0]['id']===9&&$rows[0]['f_parent_forum']===1&&$rows[0]['f_is_threaded']===1,'recover_owned_forum9_after_retained_first_render_stop');
        $owned=$db->query_select('notifications_enabled',array('*'),$map);$ck(count($owned)===1&&$owned[0]['id']===334,'recover_owned_subscription334');
        $state['forum_id']=$rows[0]['id'];$state['initial_subscription']=$owned;$state['recovered_first_render']=true;$save();
    }
    if($phase==='reconcile_default'&&!isset($state['native_comment_text_default'])){
        $comparison=json_decode(file_get_contents($dir.'/config-backup-comparison.json'),true,512,JSON_THROW_ON_ERROR);
        $ck($comparison['backup_config_rows']===412&&$comparison['current_config_rows']===413&&$comparison['added_names']===array('comment_text')&&$comparison['removed_names']===array()&&$comparison['changed_existing_fields']===array(),'backup_proves_only_new_native_comment_text_default');
        $rows=$db->query_select('config',array('*'),array('c_name'=>'comment_text'));$ck(count($rows)===1,'one_native_comment_text_default');$state['native_comment_text_default']=$digest($rows);$save();
    }
    if($phase==='diagnose'){$now=$snapshot();$diff=array();foreach($state['prior']as$k=>$v)if(!array_key_exists($k,$now)||$now[$k]!==$v)$diff[]=$k;return array('php'=>PHP_VERSION,'phase'=>$phase,'changed_snapshot_keys'=>$diff,'forum_id'=>$state['forum_id']??null,'native_forms_private'=>is_file($dir.'/php82-full.html')?filesize($dir.'/php82-full.html'):null);}
    ksort($state['prior']);$save();$ck($state['prior']===$snapshot(),'unrelated_data_before');
    if($phase==='preflight'||$phase==='recover'||$phase==='reconcile_default')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'snapshot_keys'=>count($state['prior']),'members'=>count($state['prior']['balances']),'comments_enabled'=>get_option('is_on_comments'));
    $ck(addon_installed('member_comments'),'native_addon_installed');require_code('hooks/systems/profiles_tabs/comments');require_lang('member_comments');require_code('notifications');
    $liveComments=get_option('is_on_comments');$options=$GLOBALS['CONFIG_OPTIONS_CACHE'];$blocks=$GLOBALS['BLOCKS_CACHE'];$smart=$GLOBALS['SMART_CACHE'];$GLOBALS['SMART_CACHE']=clone $smart;$GLOBALS['SMART_CACHE']->paused=true;$post=$_POST;$notify=$GLOBALS['NOTIFICATIONS_ON'];$GLOBALS['NOTIFICATIONS_ON']=false;$oldreport=error_reporting(E_ALL);
    set_error_handler(function($n,$s,$file,$line){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$file,$line);return false;});
    try{
        if($phase==='candidate'){
            $ck(hash_file('sha256',get_file_base().'/sources/forum/cns.php')==='3711f12f05facb477c4b53b410460f0215ce5192e8e2a7a763c5f49a3be40013','candidate_driver_hash');
            $threadCache=$GLOBALS['TOPIC_IS_THREADED_CACHE'];$get=$_GET;
            try{
                unset($_GET['threaded']);$GLOBALS['TOPIC_IS_THREADED_CACHE']=array();
                $ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded(null)===false,'candidate_null_topic_cold');
                $ck(array_key_exists('',$GLOBALS['TOPIC_IS_THREADED_CACHE'])&&$GLOBALS['TOPIC_IS_THREADED_CACHE']['']===null,'candidate_null_legacy_empty_cache_slot');
                $ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded(null)===false,'candidate_null_topic_warm');
                $GLOBALS['TOPIC_IS_THREADED_CACHE']['']=1;$ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded(null)===true,'candidate_null_existing_empty_key_value');
                $ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded(0)===false&&$GLOBALS['FORUM_DRIVER']->topic_is_threaded('0')===false,'candidate_integer_and_string_zero');
                $ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded(2147483000)===false,'candidate_missing_positive_topic');
                $row=$f->query_select('f_topics',array('id','t_forum_id'),null,'ORDER BY id',1);$ck(count($row)===1,'candidate_existing_topic_metadata');
                $expected=$f->query_select_value('f_forums','f_is_threaded',array('id'=>$row[0]['t_forum_id']))==1;
                $ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded($row[0]['id'])===$expected,'candidate_existing_topic_native_sql');
                $before=$GLOBALS['TOPIC_IS_THREADED_CACHE'];$_GET['threaded']='1';$ck($GLOBALS['FORUM_DRIVER']->topic_is_threaded(null)===true,'candidate_explicit_threaded_override');$ck($before===$GLOBALS['TOPIC_IS_THREADED_CACHE'],'candidate_override_no_cache_write');
            }finally{$_GET=$get;$GLOBALS['TOPIC_IS_THREADED_CACHE']=$threadCache;}
        }
        $hook=new Hook_profiles_tabs_comments();$ck($hook->is_active($owner,get_member())===true,'native_active');
        $_POST=array();$before=$snapshot();$beforeOwned=$db->query_select('notifications_enabled',array('*'),$map);$beforeForum=$GLOBALS['FORUM_DRIVER']->forum_id_from_name(do_lang('MEMBER_COMMENTS_FORUM_NAME'));
        $deferred=$hook->render_tab($owner,get_member(),true);$ck(count($deferred)===4&&$deferred[1]===null&&$deferred[2]===25&&$deferred[3]==='feedback/comment','native_ajax_deferred_tuple');$ck($deferred[0]->evaluate()==='Comments','native_title');
        $ck($snapshot()===$before&&$db->query_select('notifications_enabled',array('*'),$map)===$beforeOwned&&$GLOBALS['FORUM_DRIVER']->forum_id_from_name(do_lang('MEMBER_COMMENTS_FORUM_NAME'))===$beforeForum,'deferred_no_forum_subscription_or_data_write');
        $_POST=array('csrf_token'=>'W15_SYNTHETIC_IGNORED');$ck(!has_interesting_post_fields(),'native_ignored_post');$ck($hook->render_tab($owner,get_member(),true)[1]===null,'native_ignored_post_deferred');
        $_POST=array();
        if(!isset($state['forum_id'])){
            $ck($f->query_select_value('notifications_enabled','COUNT(*)',array('l_notification_code'=>'cns_topic','l_code_category'=>strval(db_get_first_id())))===0,'no_parent_subscription_copy_precreation');
            $out=$hook->render_tab($owner,get_member(),false);
            $created=$f->query_select('f_forums',array('id'),array('f_name'=>do_lang('MEMBER_COMMENTS_FORUM_NAME')));$ck(count($created)===1,'native_lazy_forum_created');$state['forum_id']=$created[0]['id'];$state['initial_subscription']=$db->query_select('notifications_enabled',array('*'),$map);$save();
        }else{$out=$hook->render_tab($owner,get_member(),false);}
        $ck($out[1] instanceof Tempcode,'native_content_tempcode');$html=$out[1]->evaluate();
        $ck($liveComments==='1'||trim($html)==='','native_live_comments_gate');
        file_put_contents($dir.'/php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-live-gate.html',$html);
        $GLOBALS['CONFIG_OPTIONS_CACHE']['is_on_comments']=array('c_value'=>'1','_cached_string_value'=>'1');
        $GLOBALS['BLOCKS_CACHE']=array();$enabled=$hook->render_tab($owner,get_member(),false);$html=$enabled[1]->evaluate();file_put_contents($dir.'/php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-full.html',$html);
        $ck(strpos($html,'_comment_form_post')!==false,'native_main_comments_unsubmitted_form');
        $forum=$f->query_select('f_forums',array('*'),array('id'=>$state['forum_id']));$ck(count($forum)===1&&$forum[0]['f_is_threaded']===1&&$forum[0]['f_parent_forum']===db_get_first_id(),'native_forum_structure');
        $ck($f->query_select_value('f_topics','COUNT(*)',array('t_forum_id'=>$state['forum_id']))===0,'no_comment_topic_posted');
        $rows=$db->query_select('notifications_enabled',array('*'),$map);$ck(count($rows)===1,'native_single_owned_subscription');
        if(!isset($state['subscription'])){$ck(count($state['initial_subscription'])===1,'native_subscription_created_once');$state['subscription']=$rows[0];$state['forum_row']=$forum[0];$save();}
        $ck($rows[0]===$state['subscription'],'owned_subscription_preserved');$ck($forum[0]===$state['forum_row'],'owned_forum_preserved');
        $_POST=array('w15_owned_interest'=>'1');$ck(has_interesting_post_fields(),'native_interesting_post');$other=$hook->render_tab($owner,get_member(),true);$ck($other[1] instanceof Tempcode,'interesting_post_bypasses_defer');$second=$other[1]->evaluate();file_put_contents($dir.'/php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-interesting.html',$second);$ck(strpos($second,'_comment_form_post')!==false,'native_interesting_no_comment_submission');
        $_POST=array();$repeat=$hook->render_tab($owner,get_member(),false);$ck($repeat[1] instanceof Tempcode&&strpos($repeat[1]->evaluate(),'_comment_form_post')!==false,'native_repeated_render');
        $ck($db->query_select('notifications_enabled',array('*'),$map)===$rows,'repeat_does_not_duplicate_or_change_subscription');
        $ck($f->query_select('f_forums',array('*'),array('id'=>$state['forum_id']))===$forum,'repeat_does_not_change_owned_forum');
        $ck($db->query_select_value('group_category_access','COUNT(*)',array('module_the_name'=>'forums','category_name'=>strval($state['forum_id'])))===0,'no_group_category_access_grants');
        $GLOBALS['CONFIG_OPTIONS_CACHE']=$options;$GLOBALS['BLOCKS_CACHE']=$blocks;$GLOBALS['SMART_CACHE']=$smart;$ck(get_option('is_on_comments')===$liveComments,'live_comments_setting_restored');$ck($digest($db->query_select('config',array('*'),array('c_name'=>'comment_text')))===$state['native_comment_text_default'],'native_comment_text_default_preserved');$ck($state['prior']===$snapshot(),'unrelated_data_after');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'forum_id'=>$state['forum_id'],'subscription_id'=>$rows[0]['id'],'subscription_setting'=>$rows[0]['l_setting'],'snapshot_keys'=>count($state['prior']),'members'=>count($state['prior']['balances']),'driver_sha256'=>hash_file('sha256',get_file_base().'/sources/forum/cns.php'),'native_render_cases'=>4,'live_comments_setting'=>$liveComments,'enabled_setting_scope'=>'request-local CONFIG_OPTIONS_CACHE and BLOCKS_CACHE only; both restored, native SMART_CACHE cloned/paused during fixture, original restored','scope'=>'Actual native installed profile hook, language, SQL aggregates/lookup, lazy default backing forum creation, one subscription for owned member7, actual installed template/main_comments block/Tempcode and unsubmitted forms. Deferred/ignored/interesting non-comment POST/repeat paths. No comment submission, notification delivery, real profile rendering, rename/delete/unsubscribe/concurrent lifecycle or full security acceptance. No source or service replacement. Strict diagnostics after bootstrap; notification dispatch disabled request-locally and restored.');
    }finally{$GLOBALS['CONFIG_OPTIONS_CACHE']=$options;$GLOBALS['BLOCKS_CACHE']=$blocks;$GLOBALS['SMART_CACHE']=$smart;$_POST=$post;$GLOBALS['NOTIFICATIONS_ON']=$notify;restore_error_handler();error_reporting($oldreport);}
})();
