<?php
/** Actual installed compiler/renderer overrides with harmless owned whitelist. */
return (function () {
    $checks=array();$check=function($ok,$n)use(&$checks){$checks[$n]=(bool)$ok;if(!$ok)throw new RuntimeException('Whitelist installed: '.$n);};
    $check(addon_installed('comcode_html_whitelist'),'addon_registered');
    $check(get_option('site_closed')==='1','site_closed');
    $check(get_value('last_insult_time')==='2147483647','bantr_paused');
    require_code('comcode_compiler');require_code('comcode_renderer');require_code('textfiles');
    $expected="[b]W15 literal[/b]\n/\\[i\\]W15 regex [0-9]+\\[\\/i\\]/\n<w15literal>\n</w15literal>\n/<w15regex data-w15=\"[0-9]+\">/\n</w15regex>\n";
    $path=get_custom_file_base().'/text_custom/comcode_whitelist.txt';
    $check(file_get_contents($path)===$expected,'owned_harmless_configuration');
    $check(read_text_file('comcode_whitelist',null,true)===$expected,'native_text_reader');
    $check(function_exists('comcode_white_listed') && function_exists('obscure_html_callback'),'native_override_helpers_loaded');
    $guest=$GLOBALS['FORUM_DRIVER']->get_guest_id();
    $check(!has_privilege($guest,'use_very_dangerous_comcode'),'guest_no_very_dangerous_privilege');
    $privilege_snapshot=$GLOBALS['SITE_DB']->query_select('group_privileges',array('*'),null,'ORDER BY group_id,privilege,the_page,module_the_name,category_name');
    $reporting=error_reporting(E_ALL);
    set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
    try {
        foreach(array(array('b','[b]W15 literal[/b]',true),array('i','[i]W15 regex 42[/i]',true),array('b','[b]W15 not listed[/b]',false))as$i=>$c)foreach(array('','prefix ')as$j=>$prefix){
            $input=$prefix.$c[1];$check(comcode_white_listed($c[0],strlen($input),$input)===$c[2],'native_literal_regex_miss_'.$i.'_'.$j);
        }
        $filter_cases=0;
        foreach(array('plain café &amp; text','<w15literal>W15 literal HTML</w15literal>','<w15regex data-w15="42">42</w15regex>','')as$i=>$body)foreach(array('html','semihtml','none')as$mode){
            $source=$body.($mode==='none'?'':'[/'.$mode.']');$len=strlen($source);$GLOBALS['OBSCURE_REPLACEMENTS']=array();
            filter_html(false,$guest,0,$len,$source,$mode==='html',$mode==='semihtml');$filter_cases++;
            $check($len===strlen($source),'native_filtered_length_'.$i.'_'.$mode);
            if($i===1 || $i===2){
                $check(strpos($source,$body)===0,'native_literal_regex_restoration_'.$i.'_'.$mode);
                $check(count($GLOBALS['OBSCURE_REPLACEMENTS'])===2,'full_compiler_callback_path_'.$i.'_'.$mode);
            }else $check(count($GLOBALS['OBSCURE_REPLACEMENTS'])===0,'native_no_match_'.$i.'_'.$mode);
        }
        $source='<w15literal>admin fixture</w15literal>';$len=strlen($source);filter_html(true,$guest,0,$len,$source,true,false);
        $check($source==='<w15literal>admin fixture</w15literal>','native_admin_branch_unchanged');
        $samples=array('literal'=>'[html]<w15literal>W15 literal HTML</w15literal>[/html]','regex'=>'[html]<w15regex data-w15="42">42</w15regex>[/html]','miss'=>'[html]<w15missing>W15 missing text</w15missing>[/html]','normal'=>'[b]W15 ordinary café[/b]');
        $outputs=array();
        foreach($samples as$name=>$input){
            $outputs[$name]=comcode_to_tempcode($input,$guest,false)->evaluate();
            $check($outputs[$name]!=='','full_guest_source_parser_'.$name);
        }
        $check(strpos($outputs['literal'],'<w15literal>W15 literal HTML</w15literal>')!==false,'full_parser_literal_whitelist');
        $check(strpos($outputs['regex'],'<w15regex data-w15="42">42</w15regex>')!==false,'full_parser_regex_whitelist');
        $check(strpos($outputs['miss'],'<w15missing>')===false && strpos($outputs['miss'],'W15 missing text')!==false,'full_parser_unlisted_tag_filtered');
        $check(strpos($outputs['normal'],'class="comcode_bold">W15 ordinary café</strong>')!==false,'normal_comcode_preserved');
        require_code('hooks/systems/page_groupings/comcode_whitelist');$menu=(new Hook_page_groupings_comcode_whitelist())->run();
        $check($menu[0][2][0]==='comcode_whitelist','native_admin_menu');
        $text="[title]W15 Whitelist installed acceptance[/title]\n\nPrivate retained harmless local markup fixture.\n\n[html]<w15literal>W15 literal HTML</w15literal>[/html]\n\n[html]<w15regex data-w15=\"42\">42</w15regex>[/html]\n\n[b]W15 ordinary café[/b]\n";
        $page='w15_whitelist_1206';$page_path=get_custom_file_base().'/adminzone/pages/comcode_custom/EN/'.$page.'.txt';
        if(!is_file($page_path)){file_put_contents($page_path,$text);chmod($page_path,0640);}
        $check(file_get_contents($page_path)===$text,'owned_private_page');
        $check($privilege_snapshot===$GLOBALS['SITE_DB']->query_select('group_privileges',array('*'),null,'ORDER BY group_id,privilege,the_page,module_the_name,category_name'),'privilege_rows_unchanged_in_probe');
        $check(file_get_contents($path)===$expected,'configuration_unchanged_in_probe');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'filter_cases'=>$filter_cases,'parser_cases'=>count($samples),'guest_source'=>$guest,'page'=>$page,'page_sha256'=>hash('sha256',$text),'configuration_sha256'=>hash('sha256',$expected),'parser_outputs'=>$outputs,'scope'=>'Real installed overrides, native text reader, literal/regex helpers, full filter_html and full guest-source Comcode parser. No transformed-function renaming, fixture reader or permission adapters. Actual HTTP viewer remains administrator; no ordinary guest/login or full policy/security claim.');
    }finally{restore_error_handler();error_reporting($reporting);}
})();
