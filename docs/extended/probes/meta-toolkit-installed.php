<?php
/** Actual installed read-only metadata/schema/scanner helpers and native routing/Tempcode. */
return (function () {
    $phase=$GLOBALS['W15_META_TOOLKIT_PHASE']??'accept';$checks=array();
    $ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Meta Toolkit: '.$name);};
    $dir=dirname(get_custom_file_base()).'/w15-meta-toolkit-live-20261209';$path=$dir.'/state.json';$state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):array();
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
    if(!isset($state['prior'])){$ck($phase==='preflight','baseline_preflight_only');$ck(!file_exists(get_custom_file_base().'/data_custom/w15_meta_toolkit_1209'),'owned_folder_absent_preparation');$state['prior']=$snapshot();$save();}
    $ck($state['prior']===$snapshot(),'prior_data_before');
    if($phase==='preflight')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'snapshot_keys'=>count($state['prior']),'members'=>count($state['prior']['balances']));
    $ck(addon_installed('meta_toolkit'),'native_addon_installed');
    $oldReport=error_reporting(E_ALL);set_error_handler(function($n,$s,$file,$line){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$file,$line);return false;});
    $oldGet=$_GET;$cases=0;$stats=array();
    try{
        require_code('database_relations');require_code('string_scan');require_code('hooks/systems/page_groupings/meta_toolkit');
        foreach(array('get_table_purpose_flags','get_table_descriptions','get_relation_map')as$fn){$r=new ReflectionFunction($fn);$ck($r->getFileName()===get_file_base().'/sources_custom/database_relations.php','native_override_'.$fn);}
        $ck(get_table_descriptions()===non_overridden__get_table_descriptions(),'native_description_parity');$ck(get_relation_map()===non_overridden__get_relation_map(),'native_relation_parity');
        $flags=get_table_purpose_flags();$ck(isset($flags['members_mentors'])&&($flags['members_mentors']&TABLE_PURPOSE__NON_BUNDLED)!==0,'native_nonbundled_flags');++$cases;
        $all=get_all_innodb_tables();$ck(isset($all['f_members']['id'])&&$all['anything']===array('id'=>'*ID_TEXT'),'native_metadata_and_synthetic_wildcard');$stats['metadata_tables']=count($all);++$cases;
        $_GET['include_custom']='1';$by=get_innodb_tables_by_addon();$flat=array();foreach($by as$ts)$flat=array_merge($flat,$ts);$ck(in_array('members_mentors',$flat,true)&&in_array('filedump',$flat,true),'native_metadata_grouping');$stats['addon_groupings']=count($by);++$cases;
        $prefix=$db->get_table_prefix();
        foreach(array('plain','present','missing')as$kind){
            $defs=array('w15_meta_doc'=>array('id'=>'*AUTO','title'=>'SHORT_TEXT'));
            if($kind!=='plain')$defs['w15_meta_doc']['owner']='MEMBER';$related=$defs;if($kind==='present')$related['f_members']=array('id'=>'*AUTO');
            $sql=get_innodb_table_sql($defs,$related);$ck(strpos($sql,'CREATE TABLE '.$prefix.'w15_meta_doc')!==false&&strpos($sql,'InnoDB')!==false,'native_document_schema_'.$kind);$ck((strpos($sql,'REFERENCES '.$prefix.'f_members')!==false)===($kind==='present'),'native_document_relation_'.$kind);$ck(!$db->table_exists('w15_meta_doc'),'document_sql_not_executed_'.$kind);file_put_contents($dir.'/schema-'.$kind.'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.sql',$sql);++$cases;
        }
        $ck(get_innodb_table_sql(array(),array())==='','native_empty_document_schema');++$cases;
        $root='data_custom/w15_meta_toolkit_1209';$files=find_files_in_dir($root);sort($files);$ck($files===array($root.'/first.php',$root.'/nested/second.php'),'native_owned_scan_recursion_and_custom_skip');$ck(find_files_in_dir($root.'/absent')===array(),'native_absent_directory_scan');$strings=find_strings($files);sort($strings);$ck($strings===array('W15_META_ALPHA','W15_META_BETA','W15_META_TEMPLATE'),'native_owned_string_scan');++$cases;
        $classification=string_scan('EN',false,true);$ck(count($classification)===6&&is_array($classification[4])&&is_array($classification[5]),'native_EN_classification_tuple');$ck(isset($classification[4]['YES'])&&isset($classification[5]['YES']),'native_EN_existing_string_ownership');$stats['language_counts']=array_map('count',$classification);++$cases;
        $menu=(new Hook_page_groupings_meta_toolkit())->run();$ck(count($menu)===5,'native_menu_entries');
        foreach($menu as$i=>$entry){$ck($entry[2][2]==='adminzone'&&$entry[3]->evaluate()!=='','native_menu_route_label_'.$i);}$stats['menu_entries']=count($menu);++$cases;
        $ck($state['prior']===$snapshot(),'prior_data_after');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'native_cases'=>$cases,'snapshot_keys'=>count($state['prior']),'stats'=>$stats,'scope'=>'Actual CMS override loader, native SQL metadata/MySQL schema-string generator, table-purpose/relation helpers, native addon-table grouping, owned lexical file scanner/EN language classification/routing/Tempcode. Generated synthetic documentation SQL saved privately, never executed; no live row export/engine migration/cleanup/alien commands/headless install/ad hoc upgrade/uninstall/security acceptance.');
    }finally{$_GET=$oldGet;restore_error_handler();error_reporting($oldReport);}
})();
