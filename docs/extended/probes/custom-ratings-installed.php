<?php
/** Native loader/SQL/Tempcode; explicit request-local config is a test workaround. */
return (function () {
    $dir=dirname(get_custom_file_base()).'/w15-custom-ratings-live-20261207';$path=$dir.'/state.json';$prefix='w15_cr_1207_';$db=$GLOBALS['SITE_DB'];
    $state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):array();$save=function()use(&$state,$path){file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);};
    $check=function($ok,$n)use(&$checks){$checks[$n]=(bool)$ok;if(!$ok)throw new RuntimeException('Custom Ratings: '.$n);};$checks=array();
    $check(addon_installed('custom_ratings'),'addon_registered');$check(get_option('site_closed')==='1','site_closed');$check(get_value('last_insult_time')==='2147483647','bantr_paused');$check(get_option('is_on_rating')==='1','rating_enabled');
    $check(hash_file('sha256',get_custom_file_base().'/text_custom/comcode_whitelist.txt')==='cbe9d24935e82aa39c129c1e13b933ee90f5dfeb79a1dd614796325c5cd834d5','whitelist_preserved');
    $reporting=error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
    try{
        require_code('feedback');$rf=new ReflectionFunction('init__feedback');$check($rf->getFileName()===get_custom_file_base().'/sources_custom/feedback.php','actual_override_loaded');$check(function_exists('non_overridden__init__feedback'),'stock_initializer_chained');
        $check($GLOBALS['RATINGS_STRUCTURE']===array(),'loader_reset_ratings_140');$check($GLOBALS['REVIEWS_STRUCTURE']===array(),'loader_reset_reviews_140');
        $snapshot=function()use($db,$prefix){$rows=array();foreach($db->query_select('rating',array('*'))as$r)if(strpos($r['rating_for_id'],$prefix)!==0)$rows[]=serialize($r);sort($rows);return hash('sha256',serialize($rows));};
        if(!isset($state['prior_ratings'])){$state['prior_ratings']=$snapshot();$save();}
        foreach(array('images','news','catalogues')as$type){$id=$prefix.$type.'_populated';if(!isset($state['seeded'][$type])){$check((int)$db->query_select_value('rating','COUNT(*)',array('rating_for_type'=>$type,'rating_for_id'=>$id))===0,'new_owned_rating_'.$type);$db->query_insert('rating',array('rating_for_type'=>$type,'rating_for_id'=>$id,'rating_member'=>7,'rating_ip'=>'','rating_time'=>time(),'rating'=>8));$state['seeded'][$type]=$id;$save();}}
        $check($state['prior_ratings']===$snapshot(),'unrelated_ratings_before');
        $stock=get_rating_simple_array(get_base_url(),'W15 default loader','images',$prefix.'empty_stock',null);$check(count($stock['ALL_RATING_CRITERIA'])===1,'default_fallback_single_criterion');$check($stock['RATING_FORM']->evaluate()==='','native_null_template_default');
        $saved_ratings=$GLOBALS['RATINGS_STRUCTURE'];$saved_reviews=$GLOBALS['REVIEWS_STRUCTURE'];
        // Test-only request-local configuration matching the packaged demo. This does not fix #140.
        $GLOBALS['RATINGS_STRUCTURE']=array('catalogues__links'=>array(RATING_TYPE_like_dislike,array(''=>'')),'images'=>array(RATING_TYPE_star_choice,array(''=>'General','scenery'=>'Scenery','quality'=>'Quality','art'=>'Artiness')));
        $GLOBALS['REVIEWS_STRUCTURE']=array('news'=>array('Informative','Insightful'));$cases=0;
        try{
            foreach(array('catalogues__links'=>'catalogues','images'=>'images','news'=>'news')as$content=>$real){foreach(array(false,true)as$pop){$id=$prefix.$real.($pop?'_populated':'_empty');foreach(array(null,'RATING_FORM','RATING_INLINE_STATIC')as$i=>$tpl){
                $GLOBALS['RATING_DETAILS_CACHE']=array();$ret=get_rating_simple_array(get_base_url(),'Owned fixture café',$content,$id,$tpl);$label=$content.'_'.intval($pop).'_'.$i;
                $check(is_array($ret),'native_array_'.$label);$html=$ret['RATING_FORM']->evaluate();$check(is_string($html),'native_template_'.$label);$check($ret['HAS_RATINGS']===$pop,'native_sql_populated_'.$label);$check(count($ret['ALL_RATING_CRITERIA'])===($content==='images'?4:1),'request_config_criteria_'.$label);
                if($tpl===null)$check($html==='','native_null_template_'.$label);
                $again=get_rating_simple_array(get_base_url(),'Owned fixture café',$content,$id,$tpl);$check($again['RATING_FORM']->evaluate()===$html,'warm_cache_'.$label);$cases++;
            }}}
            $GLOBALS['RATING_DETAILS_CACHE']=array();$display=display_rating(get_base_url(),'Owned fixture café','images',$state['seeded']['images'],'RATING_INLINE_STATIC')->evaluate();
            $check(strpos($display,'Scenery')!==false&&strpos($display,'Quality')!==false&&strpos($display,'Artiness')!==false,'native_configured_static_labels');
            $check(stripos($display,'<form')===false,'static_preview_no_submission_form');
            $page='w15_custom_ratings_1207_php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION;$pp=get_custom_file_base().'/adminzone/pages/comcode_custom/EN/'.$page.'.txt';
            $text='[title]W15 private Custom Ratings PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'[/title]' . "\n\nStatic preview captured from native SQL and Tempcode using explicit test-only request configuration. Loader issue #140 remains unresolved; no form submissions.\n\n[semihtml]".$display."[/semihtml]\n";
            $check(!is_file($pp)||file_get_contents($pp)===$text,'owned_page_unique_or_exact');if(!is_file($pp))file_put_contents($pp,$text);chmod($pp,0640);$check(file_get_contents($pp)===$text,'owned_static_preview_exact');
        }finally{$GLOBALS['RATINGS_STRUCTURE']=$saved_ratings;$GLOBALS['REVIEWS_STRUCTURE']=$saved_reviews;$GLOBALS['RATING_DETAILS_CACHE']=array();}
        $check($GLOBALS['RATINGS_STRUCTURE']===array()&&$GLOBALS['REVIEWS_STRUCTURE']===array(),'request_config_restored');$check($state['prior_ratings']===$snapshot(),'unrelated_ratings_after');
        foreach($state['seeded']as$type=>$id){$row=$db->query_select('rating',array('*'),array('rating_for_type'=>$type,'rating_for_id'=>$id));$check(count($row)===1&&$row[0]['rating_member']===7&&$row[0]['rating']===8,'owned_rating_preserved_'.$type);}
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'native_cases'=>$cases,'loader_configuration_reset_140'=>true,'explicit_request_configuration_workaround'=>true,'owned_rating_rows'=>3,'page'=>$page,'page_sha256'=>hash('sha256',$text),'scope'=>'Actual installed override loader confirms #140. Native untransformed rating SQL/cache/Tempcode consumers run with separately labelled request-local configuration workaround. Three owned virtual-resource rating seed rows, no rating POST/review/points/notification action. Private browser page is a captured static preview, not addon initialization or controller acceptance.');
    }finally{restore_error_handler();error_reporting($reporting);}
})();
