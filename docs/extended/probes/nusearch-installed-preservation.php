<?php
/** Installed CMS loader and owned SQL engine checks; full-site indexing deliberately unrun. */
return (function(){
 $phase=$GLOBALS['W15_NUSEARCH_PHASE']??'accept';$checks=array();$cases=0;
 $ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Nusearch: '.$name);};
 $dir=dirname(get_custom_file_base()).'/w15-nusearch-live-20261209';$path=$dir.'/state.json';$state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):array();$db=$GLOBALS['SITE_DB'];$f=$GLOBALS['FORUM_DB'];
 $save=function()use(&$state,$path){file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);};
 $ck(get_option('site_closed')==='1'&&get_site_default_lang()==='EN'&&!multi_lang_content(),'resting_site_language');foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
 $ck(addon_installed('search')&&get_forum_type()==='cns','native_prerequisites');require_code('points');
    $digest=function($rows){$rows=array_map('serialize',$rows);sort($rows);return hash('sha256',serialize($rows));};
    $snapshot=function()use($db,$f,&$state,$digest){
        $out=array();$tables=array('newsletters','newsletter_archive','newsletter_subscribers','newsletter_subscribe','newsletter_drip_send','newsletter_periodic','privilege_list','config','chat_friends','members_mentors','db_meta','db_meta_indices','filedump','gifts','chargelog','group_points','members_gifts','iotd','download_downloads','download_logging','notifications_enabled','digestives_tin','digestives_consumed','group_category_access','member_category_access','group_privileges','rating','review_supplement');
        foreach($db->query_select('db_meta',array('m_table'))as$r)if(preg_match('/^(booking|bookable|buildr|calendar|quiz|catalogue|prices|members_diseases)/',$r['m_table']))$tables[]=$r['m_table'];
        foreach(array_unique($tables)as$t){if(!$db->table_exists($t))continue;$rows=$db->query_select($t,array('*'));if($t==='db_meta')$rows=array_values(array_filter($rows,function($r){return strpos($r['m_table'],'w15_nu_')!==0;}));if($t==='db_meta_indices')$rows=array_values(array_filter($rows,function($r){return strpos($r['i_table'],'w15_nu_')!==0;}));$out[$t]=$digest($rows);}
        foreach(array('f_groups','f_group_members','f_member_custom_fields','f_forum_groupings','f_topics','f_posts','f_forums')as$t)$out[$t]=$digest($f->query_select($t,array('*')));
        $out['member_identity']=$digest($f->query_select('f_members',array('id','m_username','m_email_address','m_pass_hash_salted','m_pass_salt','m_password_compat_scheme','m_validated','m_primary_group','m_language','m_avatar_url','m_is_perm_banned')));
        foreach($f->query_select('f_members',array('id'),null,'ORDER BY id')as$r){$id=$r['id'];$GLOBALS['TOTAL_POINTS_CACHE']=array();$GLOBALS['POINT_INFO_CACHE']=array();$out['balances'][$id]=array(total_points($id),available_points($id),get_gift_points_used($id));}ksort($out);return$out;
    };
 $current=$snapshot();$different=array();foreach($state['prior']as$k=>$v)if(!isset($current[$k])||$current[$k]!==$v)$different[]=$k;return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'compared_keys'=>count($state['prior']),'different_keys'=>$different,'config_rows'=>$db->query_select_value('config','COUNT(*)'));})();
