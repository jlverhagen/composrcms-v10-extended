<?php
/** Native installed SQL, metadata/cache/order/templates and local-only fixtures. */
return (function () {
    $checks=array();$check=function($ok,$n)use(&$checks){$checks[$n]=(bool)$ok;if(!$ok)throw new RuntimeException('Tutorials installed: '.$n);};
    $check(addon_installed('composr_tutorials'),'addon_registered');
    $check(get_option('site_closed')==='1','site_closed');
    $check(get_value('last_insult_time')==='2147483647','bantr_paused');
    $check(hash_file('sha256',get_custom_file_base().'/text_custom/comcode_whitelist.txt')==='cbe9d24935e82aa39c129c1e13b933ee90f5dfeb79a1dd614796325c5cd834d5','restricted_whitelist_preserved');
    require_code('tutorials');require_code('blocks/main_tutorials_carousel');require_code('hooks/systems/snippets/tutorial_box');
    foreach(array('tutorials_external','tutorials_external_tags','tutorials_internal')as$t)$check($GLOBALS['SITE_DB']->table_exists($t),'native_table_'.$t);
    $check(module_installed('tutorials'),'native_module_installed');
    $db=$GLOBALS['SITE_DB'];$old_get=$_GET;$reporting=error_reporting(E_ALL);
    $external=$db->query_select('tutorials_external',array('*'),null,'ORDER BY id');
    $tags_before=$db->query_select('tutorials_external_tags',array('*'),null,'ORDER BY t_id,t_tag');
    $ratings_before=$db->query_select('rating',array('*'),null,'ORDER BY id');
    set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
    try {
        $check(count($external)===45,'native_fortyfive_seed_rows');
        $_GET['keep_tutorial_test']='1';$cold=list_tutorials();unset($_GET['keep_tutorial_test']);$warm=list_tutorials();
        $check(count($cold)===260,'native_260_catalogue_items');
        $check(serialize($cold)===serialize($warm),'native_forced_refresh_warm_cache_equal');
        $internal=0;$outside=0;
        foreach($cold as$m){
            $check(isset($m['name'],$m['title'],$m['summary'],$m['url'],$m['icon'],$m['tags']),'metadata_shape_'.strval($m['name']));
            if(is_numeric($m['name']))$outside++;else$internal++;
        }
        $check($internal===215 && $outside===45,'native_internal_external_cardinality');
        $check(is_file(get_custom_file_base().'/uploads/website_specific/tutorial_sigs.bin'),'native_cache_file');
        foreach(array('pinned','recent','likes','likes_recent','rating','rating_recent','views','title')as$order){
            $rows=list_tutorials_by($order);$check(is_array($rows) && count($rows)>0,'native_order_'.$order);
            if($order==='pinned')$check(count(array_filter($rows,function($r){return !$r['pinned'];}))===0,'native_pinned_filter');
            else$check(count($rows)===260,'native_order_cardinality_'.$order);
        }
        $filtered=list_tutorials_by('title','Installation');
        $check(count($filtered)>0 && count($filtered)<260,'native_tag_filter');
        $check(count(array_filter($filtered,function($r){return !in_array('Installation',$r['tags']);}))===0,'native_tag_membership');
        $check(in_array('Installation',list_tutorial_tags(true)),'native_tag_list');
        foreach(array('tut_install',strval($external[0]['id']))as$i=>$name){
            $m=get_tutorial_metadata($name);$check($m['title']!=='' && $m['name']===$name,'native_direct_metadata_'.$i);
            foreach(array(false,true)as$simple){$row=templatify_tutorial($m,$simple);$check($row['TITLE']===$m['title'] && $row['URL']===$m['url'],'native_template_projection_'.$i.'_'.intval($simple));}
        }
        $_GET['tutorial_name']='tut_install';$box=(new Hook_snippet_tutorial_box())->run()->evaluate();
        $check(strpos($box,'Basic Installation')!==false,'native_snippet_box_normal_name');unset($_GET['tutorial_name']);
        $carousel=(new Block_main_tutorials_carousel())->run(array('param'=>'pinned'))->evaluate();
        $check(strpos($carousel,'class="carousel"')!==false && strpos($carousel,'Basic Installation')!==false,'native_populated_carousel_template');
        $page='w15_tutorials_1206';$text="[title]W15 Tutorials installed acceptance[/title]\n\nPrivate local carousel and view-counter fixture.\n\n[block param=\"pinned\" cache=\"0\"]main_tutorials_carousel[/block]\n\n[block]main_tutorial_rating[/block]\n";
        $path=get_custom_file_base().'/adminzone/pages/comcode_custom/EN/'.$page.'.txt';if(!is_file($path)){file_put_contents($path,$text);chmod($path,0640);}
        $check(file_get_contents($path)===$text,'owned_private_carousel_rating_page');
        $check($external===$db->query_select('tutorials_external',array('*'),null,'ORDER BY id'),'seed_rows_preserved');
        $check($tags_before===$db->query_select('tutorials_external_tags',array('*'),null,'ORDER BY t_id,t_tag'),'seed_tags_preserved');
        $check($ratings_before===$db->query_select('rating',array('*'),null,'ORDER BY id'),'no_rating_submissions');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'metadata_rows'=>count($cold),'internal_documents'=>$internal,'external_seed_rows'=>$outside,'installation_tag_rows'=>count($filtered),'pinned_rows'=>count(list_tutorials_by('pinned')),'private_page'=>$page,'page_sha256'=>hash('sha256',$text),'scope'=>'Native installed database/schema/seeds, forced-refresh/warm cache, all metadata rows, eight native ordering paths/tag filtering, actual rating SQL/projection/Tempcode, normal-name snippet and populated carousel. Browser document/view-counter paths recorded separately. No rating POST, CRUD/notifications, unusual paths or external destination visits.');
    }finally{restore_error_handler();error_reporting($reporting);$_GET=$old_get;}
})();
