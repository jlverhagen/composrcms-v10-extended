<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'early31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['activity_feed','ad_success','amazon_affiliate_sales','analysr','antispam_question','cold','warm'],true)) exit('isolation');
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
    if (!in_array($phase,['cold','warm'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['activity_feed','ad_success','amazon_affiliate_sales','analysr','antispam_question'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        require_code('blocks/main_activities');
        $a=new Block_main_activities();
        foreach ([[],['max'=>'1','start'=>'1','member'=>strval(get_member())]] as $map) {
            early(str_contains($a->run($map)->evaluate(),'activities_holder'),'activity');
        }
        $html=(static function () {
            ob_start();
            require __DIR__.'/adminzone/pages/minimodules_custom/ad_success.php';
            return ob_get_clean();
        })();
        foreach (['Simple referral tracker','Summary','Joinings','Failures','Successes'] as $word) early(str_contains($html,$word),$word);
        require_code('blocks/side_amazon_affiliate_sales');
        $b=new Block_side_amazon_affiliate_sales();
        early(str_contains($b->run([])->evaluate(),'associates_id'),'missing');
        foreach ([1=>245,4=>405] as $n=>$height) {
            $html=$b->run(['associates_id'=>'fixture','items_number'=>strval($n),'region'=>'GB'])->evaluate();
            early(str_contains($html,'fixture') && str_contains($html,'amzn_assoc_height = "'.$height.'"'),'amazon');
        }
        require_code('hooks/blocks/side_stats/stats_external');
        $tuple=['731','42','fast'];
        if ($phase==='cold') set_value('alexa__'.md5(get_base_url()),serialize($tuple),true);
        early(getAlexaRank(get_base_url())===$tuple,'cache');
        $html=(new Hook_stats_external())->run()->evaluate();
        foreach ($tuple as $word) early(str_contains($html,$word),$word);
        require_code('hooks/systems/cns_implicit_usergroups/antispam_question');
        $o=new Hook_implicit_usergroups_antispam_question();
        $exclusive=null;
        early($o->get_member_list(1)===[] && $o->get_member_list_count(1)===0,'group');
        early(!$o->is_member_within(get_member(),1,$exclusive),'membership');
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
