<?php
/** Real installed Comcode parser, discovered hook, template and asset checks. */
return (function () {
    $checks=array(); $check=function($ok,$n)use(&$checks){$checks[$n]=(bool)$ok;if(!$ok)throw new RuntimeException('Flip installed: '.$n);};
    $check(addon_installed('comcode_flip_tag'),'addon_registered');
    $check(get_option('site_closed')==='1','site_closed');
    $check(get_value('last_insult_time')==='2147483647','bantr_paused');
    $hooks=find_all_hooks('systems','comcode'); $check(isset($hooks['flip']),'native_hook_discovered');
    $reporting=error_reporting(E_ALL);
    set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
    try {
        $cases=array(
            'A'=>array('[flip="FrontA" final_color="88AAFF" speed="100"]BackA[/flip]','FrontA','BackA','100','#88AAFF'),
            'B'=>array('[flip="[b]FrontB[/b]" final_color="#AABBCC" speed="100"][i]BackB café & quote\'s[/i][/flip]','FrontB','BackB','100','#AABBCC'),
            'C'=>array('[flip="FrontC"]BackC[/flip]','FrontC','BackC','1000','#DDDDDD'),
            'empty'=>array('[flip="" final_color="EFEFEF" speed="100"]BackEmpty[/flip]','','BackEmpty','100','#EFEFEF'),
        );
        $text="[title]W15 Flip installed acceptance[/title]\n\nPrivate retained local audit fixture. Click each named tile twice to flip and revert.\n\n";
        $ids=array();
        foreach($cases as $name=>$c){
            $html=comcode_to_tempcode($c[0],get_member(),true)->evaluate();
            $check(substr_count($html,'class="flipbox"')===1,'parser_tile_'.$name);
            preg_match('/id="(flipbox_[0-9]+)"/',$html,$match);
            $check(isset($match[1]),'generated_numeric_id_'.$name); $ids[]=$match[1];
            $check(substr_count($html,$match[1])===3,'matching_script_references_'.$name);
            $check(strpos($html,$c[2])!==false,'back_content_bound_'.$name);
            $check(strpos($html,'speed:'.$c[3].',')!==false,'numeric_speed_'.$name);
            $check(strpos($html,"color:'".$c[4]."'")!==false,'colour_prefix_'.$name);
            $check($c[1]==='' || strpos($html,$c[1])!==false,'front_content_'.$name);
            if($name==='B')$check(strpos($html,'class="comcode_bold">FrontB</strong>')!==false,'nested_front_comcode');
            $text.='[title="2"]Fixture '.$name."[/title]\n\n".$c[0]."\n\n";
        }
        $check(count(array_unique($ids))===count($ids),'unique_native_tile_ids');
        $check(class_exists('Hook_comcode_flip',false),'parser_loaded_production_hook');
        $check(isset($GLOBALS['CSSS']['flip']),'native_css_queued');
        $keys=array_keys($GLOBALS['JAVASCRIPTS']);
        foreach(array('jquery','jquery_ui','jquery_flip')as$name){
            $check(isset($GLOBALS['JAVASCRIPTS'][$name]),'native_js_queued_'.$name);
            $path=javascript_enforce($name,null,false);
            $check($path!=='' && is_file($path) && filesize($path)>100,'native_js_cache_'.$name);
        }
        $check(array_search('jquery',$keys,true)<array_search('jquery_ui',$keys,true) && array_search('jquery_ui',$keys,true)<array_search('jquery_flip',$keys,true),'native_dependency_order');
        $path=css_enforce('flip',null,false);$check($path!=='' && is_file($path),'native_css_cache');
        $page='w15_flip_1206';$path=get_custom_file_base().'/adminzone/pages/comcode_custom/EN/'.$page.'.txt';
        if(!is_file($path)){file_put_contents($path,$text);chmod($path,0640);}
        $check(file_get_contents($path)===$text,'owned_private_page');
        $html=comcode_to_tempcode($text,get_member(),true)->evaluate();
        $check(substr_count($html,'class="flipbox"')===4,'complete_page_four_tiles');
        preg_match_all('/id="(flipbox_[0-9]+)"/',$html,$matches);
        $check(count(array_unique($matches[1]))===4,'complete_page_unique_ids');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'parser_cases'=>count($cases),'page'=>$page,'page_sha256'=>hash('sha256',$text),'scope'=>'Native installed Comcode parser/hook discovery/Tempcode, dependency queues and cache enforcement; private administrator page. Browser flip/revert checked separately. No source or parser adapters.');
    }finally{restore_error_handler();error_reporting($reporting);}
})();
