<?php
/** Native installed generator/cache/miniblock; private pages, no member writes. */
return (function () {
    $checks=array();$check=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Crosswordr: '.$name);};
    $check(addon_installed('crosswordr'),'addon_registered');$check(get_option('site_closed')==='1','site_closed');$check(get_value('last_insult_time')==='2147483647','bantr_paused');
    $check(hash_file('sha256',get_custom_file_base().'/text_custom/comcode_whitelist.txt')==='cbe9d24935e82aa39c129c1e13b933ee90f5dfeb79a1dd614796325c5cd834d5','whitelist_preserved');
    require_code('php-crossword/php_crossword.class');require_code('caches2');
    $db=$GLOBALS['SITE_DB'];$snapshot=function()use($db){$out=array();foreach(array('seo_meta_keywords','catalogue_entries')as$t){$rows=array_map('serialize',$db->query_select($t,array('*')));sort($rows);$out[$t]=hash('sha256',serialize($rows));}return $out;};$before=$snapshot();
    $old_reporting=error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
    try{
        $pool=new PHP_Crossword(15,15);$n=$pool->countWords();$check(is_int($n)&&$n>0,'native_pool_populated');$check(count(array_filter($pool->word_pool,'is_string'))===$n,'native_pool_all_strings');
        mt_srand(1207);$pool->setMaxWords(1);$ok=$pool->generate();$check(is_bool($ok),'native_generation_result');
        if($ok){$check(count($pool->getWords())===1,'native_generated_one_word');$check(strpos($pool->getHTML(),'crossTable')!==false,'native_generated_grid');}
        foreach(array(3,5,9,15)as$size){$p=new PHP_Crossword($size,$size);$p->word_pool=array('CAT');$p->setMaxWords(1);$check($p->generate()===true,'owned_single_word_'.$size);$check(count($p->getWords())===1,'owned_word_count_'.$size);$check(strpos($p->getHTML(),'crossTable')!==false,'owned_grid_html_'.$size);}
        $empty=new PHP_Crossword();$empty->word_pool=array();$empty->setMaxWords(1);$check($empty->generate()===false,'empty_pool_graceful');$check(strpos($empty->getXML(),'There are no words')!==false,'empty_xml');
        $g=new PHP_Crossword_Grid(3,3);$g->placeWord('ABC',0,2,PC_AXIS_H);$check($g->countWords()===1,'edge_word');$g2=new PHP_Crossword_Grid(3,3);$sentinel=&$g2->getRandomWord();$check($sentinel===PC_WORDS_FULLY_CROSSED,'empty_grid_reference_sentinel');$check(is_int($g2->getRandomPos(PC_AXIS_H)),'default_random_position');$check(strpos($g2->getHTML(),'crossTable')!==false,'default_grid_html');
        $key='w15_crossword_1207_verified_php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION;$id=$key.'_15_15_1';
        $prior=get_cache_entry('main_crossword',$id,CACHE_AGAINST_NOTHING_SPECIAL);$check($prior===null,'owned_native_cache_initially_absent');
        $render=function()use($key){$map=array('param'=>$key,'cols'=>'15','rows'=>'15','max_words'=>'1');ob_start();try{$r=include get_custom_file_base().'/sources_custom/miniblocks/main_crossword.php';$s=ob_get_contents();}finally{ob_end_clean();}return array($s,$r);};
        list($cold,$ret)=$render();$check(strpos($cold,'class="questionTable')!==false,'native_miniblock_cold_clues');$check(strpos($cold,'crossTable')!==false,'native_miniblock_cold_grid');
        $cached=get_cache_entry('main_crossword',$id,CACHE_AGAINST_NOTHING_SPECIAL);$check(is_array($cached)&&count($cached)===2,'native_cache_written');$check(count($cached[1])===1,'native_cache_one_word');
        list($warm)=$render();$check($cold===$warm,'native_warm_output_equal');$check(get_cache_entry('main_crossword',$id,CACHE_AGAINST_NOTHING_SPECIAL)===$cached,'native_warm_cache_equal');
        $check(isset($GLOBALS['CSSS']['crossword']),'native_css_queued');$css=css_enforce('crossword');$check($css!==''&&is_file($css)&&strpos(file_get_contents($css),'.cellLetter')!==false,'native_css_enforced');
        $page='w15_crossword_1207_php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION;$path=get_custom_file_base().'/adminzone/pages/comcode_custom/EN/'.$page.'.txt';
        $text='[title]W15 private Crosswordr PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'[/title]' . "\n\nOwned retained static crossword fixture.\n\n" . '[block param="'.$page.'" cols="15" rows="15" max_words="1" cache="0"]main_crossword[/block]' . "\n";
        $check(!is_file($path)||file_get_contents($path)===$text,'owned_page_new_or_exact');if(!is_file($path))file_put_contents($path,$text);chmod($path,0640);$check(file_get_contents($path)===$text,'owned_page_exact');
        $check($before===$snapshot(),'keyword_catalogue_rows_preserved');$check(!class_exists('PHP_Crossword_Client',false),'legacy_client_not_loaded');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'native_pool_count'=>$n,'native_generator_success'=>$ok,'cache_identifier'=>$id,'cache_value_sha256'=>hash('sha256',serialize($cached)),'miniblock_html_sha256'=>hash('sha256',$cold),'page'=>$page,'page_sha256'=>hash('sha256',$text),'scope'=>'Native forum/keyword word pool, generator and boundary cases, actual cold/warm cache and installed miniblock; owned synthetic single-word cases identified separately. No source/CMS/cache adapters, member writes or legacy client invocation. Private browser page tested separately.');
    }finally{restore_error_handler();error_reporting($old_reporting);}
})();
