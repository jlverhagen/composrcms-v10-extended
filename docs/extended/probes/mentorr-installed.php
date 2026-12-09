<?php
/** Native no-assignment/no-award paths. Real CMS loader, SQL, config/language/form services. */
return (function () {
    $phase=$GLOBALS['W15_MENTORR_PHASE']??'accept';$checks=array();
    $ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Mentorr: '.$name);};
    $dir=dirname(get_custom_file_base()).'/w15-mentorr-live-20261209';$path=$dir.'/state.json';$state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):array();
    $save=function()use(&$state,$path){file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);};$db=$GLOBALS['SITE_DB'];$f=$GLOBALS['FORUM_DB'];
    $ck(get_option('site_closed')==='1'&&get_site_default_lang()==='EN'&&!multi_lang_content(),'resting_site_language');foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
    $ck(addon_installed('chat')&&addon_installed('points')&&$db->table_exists('chat_friends')&&get_forum_type()==='cns','native_prerequisites');$ck($GLOBALS['FORUM_DRIVER']->get_username(7)==='w15_bankr_1205'&&$GLOBALS['FORUM_DRIVER']->get_username(8)==='w15_bantr_1206','owned_member_identities');require_code('points');
    $digest=function($rows){$rows=array_map('serialize',$rows);sort($rows);return hash('sha256',serialize($rows));};
    $snapshot=function()use($db,$f,&$state,$digest){
        $out=array();$tables=array('config','chat_friends','filedump','gifts','chargelog','group_points','members_gifts','iotd','download_downloads','download_logging','notifications_enabled','digestives_tin','digestives_consumed','group_category_access','member_category_access','group_privileges','rating','review_supplement');
        foreach($db->query_select('db_meta',array('m_table'))as$r)if(preg_match('/^(booking|bookable|buildr|calendar|quiz|catalogue|prices|members_diseases)/',$r['m_table']))$tables[]=$r['m_table'];
        foreach(array_unique($tables)as$t){if(!$db->table_exists($t))continue;$rows=$db->query_select($t,array('*'));if($t==='config')$rows=array_values(array_filter($rows,function($r){return $r['c_name']!=='mentor_usergroup'&&(!isset($GLOBALS['W15_MENTORR_INTRO_GUARD'])||$r['c_name']!=='intro_forum_id');}));$out[$t]=$digest($rows);}
        foreach(array('f_groups','f_group_members','f_member_custom_fields','f_forum_groupings','f_topics','f_posts','f_forums')as$t)$out[$t]=$digest($f->query_select($t,array('*')));
        $out['member_identity']=$digest($f->query_select('f_members',array('id','m_username','m_email_address','m_pass_hash_salted','m_pass_salt','m_password_compat_scheme','m_validated','m_primary_group','m_language','m_avatar_url','m_is_perm_banned')));
        foreach($f->query_select('f_members',array('id'),null,'ORDER BY id')as$r){$id=$r['id'];$GLOBALS['TOTAL_POINTS_CACHE']=array();$GLOBALS['POINT_INFO_CACHE']=array();$out['balances'][$id]=array(total_points($id),available_points($id),get_gift_points_used($id));}ksort($out);return$out;
    };
    if(!isset($state['prior'])){$ck($phase==='preflight','baseline_preflight_only');$state['mentor_config_before']=$db->query_select('config',array('*'),array('c_name'=>'mentor_usergroup'));$ck(!$db->table_exists('members_mentors'),'mentor_table_absent_before');$state['prior']=$snapshot();$save();}
    if($phase!=='preflight'){
        $comparison=json_decode(file_get_contents($dir.'/config-backup-comparison.json'),true,512,JSON_THROW_ON_ERROR);
        $ck($comparison['backup_config_rows']===413&&$comparison['current_config_rows']===415&&$comparison['added_names']===array('intro_forum_id','mentor_usergroup')&&$comparison['removed_names']===array()&&$comparison['changed_existing_fields']===array(),'sql_backup_original_configuration_preserved');
        $rows=$db->query_select('config',array('*'),array('c_name'=>'intro_forum_id'));$ck(count($rows)===1&&$rows[0]['c_value']==='','native_intro_default_only');
        if(!isset($state['intro_config_expected'])){$state['intro_config_expected']=$digest($rows);$save();}
        $ck($digest($rows)===$state['intro_config_expected'],'native_intro_default_preserved');$GLOBALS['W15_MENTORR_INTRO_GUARD']=true;
    }
    $ck($state['prior']===$snapshot(),'prior_data_before');
    if($phase==='preflight')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'snapshot_keys'=>count($state['prior']),'members'=>count($state['prior']['balances']));
    $ck(addon_installed('mentorr')&&$db->table_exists('members_mentors'),'native_addon_and_table');
    $ck($db->query_select('members_mentors',array('*'))===array(),'no_assignment_rows');
    require_code('hooks/systems/config/mentor_usergroup');require_lang('mentorr');$cfg=new Hook_config_mentor_usergroup();$details=$cfg->get_details();
    $ck($details['type']==='usergroup_not_guest'&&$details['required']===true&&$details['addon']==='mentorr','native_config_contract');
    $default=$cfg->get_default();$ck($default===do_lang('SUPER_MEMBERS'),'native_legacy_name_default');$configured=get_option('mentor_usergroup');
    $now=$db->query_select('config',array('*'),array('c_name'=>'mentor_usergroup'));
    if(!isset($state['mentor_config_expected'])){$ck($state['mentor_config_before']!==array()?$now===$state['mentor_config_before']:(count($now)===1&&$now[0]['c_value']===$default),'only_native_mentor_default_added');$state['mentor_config_expected']=$now;$save();}
    $ck($now===$state['mentor_config_expected'],'mentor_config_preserved');
    $oldReport=error_reporting(E_ALL);set_error_handler(function($n,$s,$file,$line){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$file,$line);return false;});
    $keys=array('CONFIG_OPTIONS_CACHE','MASS_IMPORT_HAPPENING','IN_MINIKERNEL_VERSION');$saved=array();foreach($keys as$k)$saved[$k]=array(array_key_exists($k,$GLOBALS),$GLOBALS[$k]??null);$cases=0;
    try{
        require_code('points2');$reflection=new ReflectionFunction('system_gift_transfer');
        $ck($reflection->getFileName()===get_file_base().'/sources_custom/points2.php','native_override_loader_source');
        $ps=$reflection->getParameters();$ck(count($ps)===4&&$ps[3]->isOptional()&&$ps[3]->getDefaultValue()===true,'native_optional_logging_signature');
        $guest=$GLOBALS['FORUM_DRIVER']->get_guest_id();$ck(is_guest($guest)&&!is_guest(7)&&!is_guest(8),'native_owned_guest_ids');
        foreach(array(7,8,$guest)as$id)foreach(array(true,false)as$log){system_gift_transfer('Owned no-award probe',0,$id,$log);++$cases;$ck(true,'zero_award_'.$id.'_'.intval($log));}
        foreach(array(-5,7)as$amount)foreach(array(true,false)as$log){system_gift_transfer('Owned Guest no-award probe',$amount,$guest,$log);++$cases;$ck(true,'guest_award_guard_'.$amount.'_'.intval($log));}
        require_code('hooks/systems/upon_query/add_mentor');$hook=new Hook_upon_query_add_mentor();$q='INSERT INTO '.$f->get_table_prefix().'f_members';
        foreach(array('', 'SELECT id FROM '.$f->get_table_prefix().'f_members','UPDATE w15_owned_noop SET x=1')as$i=>$query){$hook->run_post($f,$query,null,null,false,true,7);++$cases;$ck(true,'direct_nonregistration_guard_'.$i);}
        foreach(array(null,false,0,-1,'invalid')as$i=>$ret){$hook->run_post($f,$q,null,null,false,true,$ret);++$cases;$ck(true,'direct_invalid_insert_id_'.$i);}
        $hook->run_post($f,$q,null,null,false,false,7);++$cases;$ck(true,'direct_insert_id_not_requested');
        $GLOBALS['IN_MINIKERNEL_VERSION']=true;$hook->run_post($f,$q,null,null,false,true,7);++$cases;$ck(true,'native_minikernel_guard');$GLOBALS['IN_MINIKERNEL_VERSION']=false;
        set_mass_import_mode(true);$hook->run_post($f,$q,null,null,false,true,7);++$cases;$ck(true,'native_mass_import_guard');set_mass_import_mode(false);
        $groups=$GLOBALS['FORUM_DRIVER']->get_usergroup_list();$bad='W15_MENTORR_NO_GROUP_1209';$ck(!isset($groups[$bad])&&!in_array($bad,$groups,true),'invalid_group_is_absent');
        $GLOBALS['CONFIG_OPTIONS_CACHE']['mentor_usergroup']=array('c_value'=>$bad,'_cached_string_value'=>$bad);
        $hook->run_post($f,$q,null,null,false,true,7);++$cases;$ck(true,'native_invalid_group_no_assignment');
        $result=$f->query_select('f_members',array('id'),array('id'=>7),'',1);$ck(count($result)===1&&$result[0]['id']===7,'normal_native_select');
        $ck(isset($GLOBALS['UPON_QUERY_HOOKS_CACHE']['add_mentor'])&&get_class($GLOBALS['UPON_QUERY_HOOKS_CACHE']['add_mentor'])==='Hook_upon_query_add_mentor','native_query_hook_discovery');
        $ck($db->query_select('members_mentors',array('*'))===array(),'no_assignments_after');$ck($state['prior']===$snapshot(),'prior_data_after');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'native_cases'=>$cases,'snapshot_keys'=>count($state['prior']),'members'=>count($state['prior']['balances']),'config_default_added'=>$state['mentor_config_before']===array(),'config_default'=>$configured,'native_intro_default_added'=>true,'scope'=>'Installed native override loader/reflection, normal query hook discovery/SELECT and direct installed hook no-effect guards. Direct INSERT-shaped hook arguments are not executed SQL or real registration. No real point award/mentor assignment/friend/topic/message; reward/duration/eligibility/delivery/concurrency/full authorization remain #178.');
    }finally{foreach($saved as$k=>$v){if($v[0])$GLOBALS[$k]=$v[1];else unset($GLOBALS[$k]);}restore_error_handler();error_reporting($oldReport);}
})();
