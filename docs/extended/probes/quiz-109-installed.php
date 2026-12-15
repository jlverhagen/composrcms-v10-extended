<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['challengr','crosswordr','seed','view','pass','again','fail','verify'],true)) exit('isolation');
$probe = new mysqli('localhost','fixture','','fresh');
if ($probe->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('database');
$probe->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
$db = $GLOBALS['SITE_DB'];
foreach ([$db,$GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath')[0];
    if ($info['dbname'] !== 'fresh' || $info['basepath'] !== $dir.'/db/' || $conn->get_table_prefix() !== 'cms_') exit('database');
}


function early($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
}
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) {
    if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    if (!in_array($phase,['seed','view','pass','again','fail','verify'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['challengr','crosswordr'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }




        foreach (['quiz','quiz2','points','points2','users_inactive_occasionals','php-crossword/php_crossword.class','caches2'] as $code) require_code($code);
        require_lang('quiz');
        require_code('site/pages/modules_custom/quiz.php');
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $path=$dir.'/quiz.json';
        $check=static fn($ok,$label)=>early($ok,$label);
        if ($phase==='seed') {
            create_session($admin,1);
            $title='W15 Challengr';
            $id = add_quiz($title, null, 'Owned Challengr audit fixture.', 'W15 passed fixture.', 'W15 failed fixture.', 'Owned retained fixture only', 100, time() - 60, null, 0, 0, 'TEST', 0, "Choose the correct fixture answer [MULTIPLECHOICE] [REQUIRED]\nCorrect [*]\nIncorrect", $admin, 6);
            $q=$db->query_select_value('quiz_questions','id',['q_quiz'=>$id]);
            $answers=array_column($db->query_select('quiz_question_answers',['id'],['q_question'=>$q],'ORDER BY q_order'),'id');
            early(count($answers)===2,'answers');
            file_put_contents($path,json_encode([$id,$q,$answers,available_points($admin)]));
            $db->query_insert('seo_meta_keywords',['meta_for_type'=>'quiz','meta_for_id'=>(string)$id,'meta_keyword'=>'PUZZLE']);
        } else {
            early(get_member()===$admin,'session');
            [$quiz,$q,$answers,$balance]=json_decode(file_get_contents($path),true);
            if ($phase==='verify') {
                $entries=$db->query_select('quiz_entries',['id','q_results'],['q_quiz'=>$quiz,'q_member'=>$admin],'ORDER BY id');
                early(array_column($entries,'q_results')===[1,0],'scores');
                foreach ($entries as $i=>$entry) early(score_quiz($entry['id'])[16]===($i===0),'remark');
                early(available_points($admin)===$balance,'net');
                early((int)$db->query_select_value('chargelog','COUNT(*)',['member_id'=>$admin,'amount'=>3])===2,'charges');
            } else {
                $m=new Module_quiz();
                $m->pre_run();
                $out=$m->run()->evaluate();
                early(str_contains($out,match($phase){'pass'=>'W15 passed fixture','fail'=>'W15 failed fixture',default=>'Choose the correct fixture answer'}),'quiz markup');
            }
        $key='w15_crossword_1207_verified_php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION;$id=$key.'_15_15_1';
        $render=function()use($key){$map=array('param'=>$key,'cols'=>'15','rows'=>'15','max_words'=>'1');ob_start();try{$r=include get_custom_file_base().'/sources_custom/miniblocks/main_crossword.php';$s=ob_get_contents();}finally{ob_end_clean();}return array($s,$r);};
        list($cold,$ret)=$render();$check(strpos($cold,'class="questionTable')!==false,'native_miniblock_cold_clues');$check(strpos($cold,'crossTable')!==false,'native_miniblock_cold_grid');
        $cached=get_cache_entry('main_crossword',$id,CACHE_AGAINST_NOTHING_SPECIAL);$check(is_array($cached)&&count($cached)===2,'native_cache_written');$check(count($cached[1])===1,'native_cache_one_word');
        list($warm)=$render();$check($cold===$warm,'native_warm_output_equal');$check(get_cache_entry('main_crossword',$id,CACHE_AGAINST_NOTHING_SPECIAL)===$cached,'native_warm_cache_equal');
            if ($phase==='view') file_put_contents($dir.'/grid.html',$cold);
            early(file_get_contents($dir.'/grid.html')===$cold,'persistent grid');
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
