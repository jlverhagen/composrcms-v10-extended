<?php
/** Native server rendering only. Returned provider scripts are stored privately and never executed. */
return (function(){
    $checks=array();$check=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Google Search: '.$name);};$dir=dirname(get_custom_file_base()).'/w15-google-search-live-20261207';
    $check(addon_installed('google_search'),'addon_installed');$check(get_option('site_closed')==='1','site_closed');foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$check(get_value($k)==='2147483647','paused_'.$k);
    require_code('blocks/side_google_search');require_code('blocks/main_google_results');require_code('zones');require_lang('google_search');
    $s=new Block_side_google_search();$m=new Block_main_google_results();$reporting=error_reporting(E_ALL);set_error_handler(function($n,$text,$file,$line){if(error_reporting()&$n)throw new ErrorException($text,0,$n,$file,$line);return false;});$old_post=$_POST;$renders=0;
    try{
        $check($s->info()['parameters']===array('param','page_name'),'side_metadata_parameters');$check($m->info()['parameters']===array(),'main_metadata_parameters');$check($s->info()['version']===2&&$m->info()['version']===2,'native_versions');
        foreach(array(array(),array('param'=>''),array('param'=>null),array('param'=>'0'))as$i=>$map){$html=$s->run($map)->evaluate();++$renders;$check(strpos($html,do_lang('NO_PARAMETER_SENT','param'))!==false,'missing_id_guard_'.$i);$check(strpos($html,'cse.google.com')===false,'missing_id_no_loader_'.$i);}
        $maps=array(array('param'=>'w15-audit-engine'),array('param'=>'w15-audit-engine','page_name'=>'w15_google_results'),array('param'=>'w15-audit-engine','page_name'=>''),array('param'=>'w15-audit-engine','page_name'=>null),array('param'=>'w15-audit-engine','page_name'=>'0'),array('param'=>"w15'\"&<>/\\\n"),array('param'=>"</script><script>alert('w15')</script>",'page_name'=>'w15_results'));
        foreach($maps as$i=>$map){$html=$s->run($map)->evaluate();++$renders;file_put_contents($dir.'/side-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-'.$i.'.html',$html);$check(strpos($html,'id="cse-search-form"')!==false,'side_container_'.$i);$check(strpos($html,'class="gcse-searchbox-only" data-resultsUrl="')!==false,'side_results_route_'.$i);$check(strpos($html,'https://cse.google.com/cse.js?cx=')!==false,'side_provider_script_captured_not_run_'.$i);$expected=!empty($map['page_name'])?$map['page_name']:'_google_search';preg_match('/resultsUrl="([^"]*)/',$html,$route);parse_str(parse_url(html_entity_decode($route[1],ENT_QUOTES,'UTF-8'),PHP_URL_QUERY),$query);$route_page=str_replace('_','-',$expected);$check(($query['page']??null)===$route_page,'side_results_page_'.$i);$check(substr_count($html,'</script>')===1 && strpos($html,'?cx='.rawurlencode($map['param']).'"')!==false,'side_script_context_bounded_'.$i);if($i===6)$check(strpos($html,$map['param'])===false,'script_closing_payload_escaped');}
        $sc=$s->caching_environment();$mc=$m->caching_environment();$expected_ttl=get_value('no_block_timeout')==='1'?157680000:300;$check($sc['ttl']===$expected_ttl&&$mc['ttl']===$expected_ttl,'native_current_cache_ttl');$check(is_string(do_block_get_cache_identifier($sc['cache_on'],array('param'=>'w15-audit-engine'))),'native_cache_identifier');$check(do_block_get_cache_identifier($sc['cache_on'],array('param'=>'w15-audit-engine'))!==do_block_get_cache_identifier($sc['cache_on'],array('param'=>'w15-other-engine')),'native_cache_engine_separation');$check(do_block_get_cache_identifier($sc['cache_on'],array('param'=>'w15-audit-engine'))!==do_block_get_cache_identifier($sc['cache_on'],array('param'=>'w15-audit-engine','page_name'=>'w15_google_results')),'native_cache_page_separation');
        foreach(array('', 'w15 provider-free query')as$i=>$search){
            $_POST=array('search'=>$search);
            $html=$m->run(array())->evaluate();++$renders;
            $check(strpos($html,'id="cse"')!==false,'main_results_container_'.$i);
            $check(strpos($html,'class="gcse-searchresults-only"')!==false,'main_results_element_'.$i);
            $check(strpos($html,'id="no_search_entered"')!==false && strpos($html,'window.location.search')!==false,'main_query_state_'.$i);
            $check(strpos($html,'cse.google.com')===false,'main_no_provider_script_'.$i);
            if($i===0){$initial=$html;}else{$check($html===$initial,'post_independent_markup');}
        }
        $_POST=$old_post;
        foreach(array('side_google_search'=>array('param'=>'w15-audit-engine','page_name'=>'w15_google_results'),'main_google_results'=>array())as$name=>$map){$map['cache']='1';$first=do_block($name,$map)->evaluate();++$renders;$again=do_block($name,$map)->evaluate();++$renders;$check(strlen($first)>50,'native_loader_nonempty_'.$name);$check($first===$again,'native_loader_repeat_stable_'.$name);}
        $check(hash_file('sha256',get_custom_file_base().'/text_custom/comcode_whitelist.txt')==='cbe9d24935e82aa39c129c1e13b933ee90f5dfeb79a1dd614796325c5cd834d5','whitelist_preserved');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'renders'=>$renders,'scope'=>'Native PHP/Tempcode/URL/escaping, missing ID guards, query-independent results markup, block loader/cache identifier/repeat rendering. Side scripts captured privately, never executed. No Google/CSE/jsapi requests, provider client or search-results acceptance.');
    }finally{$_POST=$old_post;restore_error_handler();error_reporting($reporting);}
})();
