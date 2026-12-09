<?php
/** Actual installed read-only metadata/schema/scanner helpers and native routing/Tempcode. */
return (function () {
    $phase=$GLOBALS['W15_MULTI_DOMAIN_LOGIN_PHASE']??'accept';$checks=array();
    $ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Multi-domain login: '.$name);};
    $dir=dirname(get_custom_file_base()).'/w15-multi-domain-login-live-20261209';$path=$dir.'/state.json';$state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):array();
    $save=function()use(&$state,$path){file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);};$db=$GLOBALS['SITE_DB'];$f=$GLOBALS['FORUM_DB'];
    $ck(get_option('site_closed')==='1'&&get_site_default_lang()==='EN'&&!multi_lang_content(),'resting_site_language');foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
    $ck(addon_installed('filedump')&&$db->table_exists('filedump')&&get_forum_type()==='cns','native_prerequisites');$ck($GLOBALS['FORUM_DRIVER']->get_username(7)==='w15_bankr_1205'&&$GLOBALS['FORUM_DRIVER']->get_username(8)==='w15_bantr_1206','owned_member_identities');require_code('points');
    $digest=function($rows){$rows=array_map('serialize',$rows);sort($rows);return hash('sha256',serialize($rows));};
    $snapshot=function()use($db,$f,&$state,$digest){
        $out=array();$tables=array('config','chat_friends','members_mentors','db_meta','db_meta_indices','filedump','gifts','chargelog','group_points','members_gifts','iotd','download_downloads','download_logging','notifications_enabled','digestives_tin','digestives_consumed','group_category_access','member_category_access','group_privileges','rating','review_supplement');
        foreach($db->query_select('db_meta',array('m_table'))as$r)if(preg_match('/^(booking|bookable|buildr|calendar|quiz|catalogue|prices|members_diseases)/',$r['m_table']))$tables[]=$r['m_table'];
        foreach(array_unique($tables)as$t){if(!$db->table_exists($t))continue;$rows=$db->query_select($t,array('*'));$out[$t]=$digest($rows);}
        foreach(array('f_groups','f_group_members','f_member_custom_fields','f_forum_groupings','f_topics','f_posts','f_forums')as$t)$out[$t]=$digest($f->query_select($t,array('*')));
        $out['member_identity']=$digest($f->query_select('f_members',array('id','m_username','m_email_address','m_pass_hash_salted','m_pass_salt','m_password_compat_scheme','m_validated','m_primary_group','m_language','m_avatar_url','m_is_perm_banned')));
        foreach($f->query_select('f_members',array('id'),null,'ORDER BY id')as$r){$id=$r['id'];$GLOBALS['TOTAL_POINTS_CACHE']=array();$GLOBALS['POINT_INFO_CACHE']=array();$out['balances'][$id]=array(total_points($id),available_points($id),get_gift_points_used($id));}ksort($out);return$out;
    };
    if(!isset($state['prior'])){$ck($phase==='preflight','baseline_preflight_only');$ck(!addon_installed('multi_domain_login'),'addon_absent_preparation');$state['prior']=$snapshot();$save();}
    $mappings=array_filter(array_keys($GLOBALS['SITE_INFO']),function($k){return strpos($k,'ZONE_MAPPING_')===0;});$ck($mappings===array(),'no_live_zone_mappings');
    $ck($state['prior']===$snapshot(),'prior_data_before');
    if($phase==='preflight')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'snapshot_keys'=>count($state['prior']),'members'=>count($state['prior']['balances']));
    $ck(addon_installed('multi_domain_login'),'native_addon_installed');require_code('hooks/systems/startup/multi_domain_login');
    $ck(isset(find_all_hooks('systems','startup')['multi_domain_login']),'native_startup_hook_discovery');
    $oldReport=error_reporting(E_ALL);set_error_handler(function($n,$s,$file,$line){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$file,$line);return false;});
    $savedInfo=$GLOBALS['SITE_INFO'];$savedHead=$GLOBALS['EXTRA_HEAD'];$cases=0;
    try{
        $hook=new Hook_startup_multi_domain_login();$r=new ReflectionMethod($hook,'run');$ck($r->getFileName()===get_file_base().'/sources_custom/hooks/systems/startup/multi_domain_login.php','native_hook_source');
        foreach(array('none','same_host')as$kind)foreach(array(false,true)as$micro)foreach(array(false,true)as$ajax){
            $GLOBALS['SITE_INFO']=$savedInfo;if($kind==='same_host')$GLOBALS['SITE_INFO']['ZONE_MAPPING_W15_OWNED']=array(cms_srv('HTTP_HOST'),'w15_owned_no_request');
            $GLOBALS['EXTRA_HEAD']=new Tempcode();$hook->run($micro,$ajax);++$cases;$ck($GLOBALS['EXTRA_HEAD']->evaluate()==='','native_no_syndication_'.$kind.'_'.intval($micro).intval($ajax));
        }
        $GLOBALS['SITE_INFO']=$savedInfo;$GLOBALS['EXTRA_HEAD']=$savedHead;$ck($state['prior']===$snapshot(),'prior_data_after');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'native_cases'=>$cases,'snapshot_keys'=>count($state['prior']),'live_zone_mappings'=>count($mappings),'scope'=>'Actual native CMS startup hook discovery/loading and no-mapping/same-host micro/AJAX guards. Request-local SITE_INFO and EXTRA_HEAD restored. No session_syndicate_code call, foreign domain, real session URL/cookie transfer or authentication/security certification. HTTP endpoint synthetic-cookie checks are separate.');
    }finally{$GLOBALS['SITE_INFO']=$savedInfo;$GLOBALS['EXTRA_HEAD']=$savedHead;restore_error_handler();error_reporting($oldReport);}
})();
