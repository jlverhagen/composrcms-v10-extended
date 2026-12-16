<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['member_comments','form','comment','read','repeat'],true)) exit('isolation');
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
    $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
    early($GLOBALS['FORUM_DRIVER']->is_super_admin($admin),'fixture admin');
    $where=['m_username'=>'W15Profile'];
    if ($phase==='member_comments') {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
        foreach (['cns_members','cns_members_action','cns_members_action2','config2','users_inactive_occasionals'] as $code) require_code($code);
        early($db->query_select_value('f_members','COUNT(*)',$where)===0,'fresh');
        cns_make_member('W15Profile',bin2hex(random_bytes(20)),'profile@example.invalid',[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
        set_option('is_on_comments','1');
        create_session($admin,1);
    } else {
        early(get_member()===$admin && addon_installed('member_comments'),'session');
        $owner=$db->query_select_value('f_members','id',$where);
        early($owner!==$admin && get_option('is_on_comments')==='1','owner');
        require_code('hooks/systems/profiles_tabs/comments');
        $hook=new Hook_profiles_tabs_comments();
        $sub=['l_member_id'=>$owner,'l_notification_code'=>'comment_posted','l_code_category'=>'block_main_comments_W15Profile_member'];
        $subs=fn()=>$db->query_select_value('notifications_enabled','COUNT(*)',$sub);
        if ($phase==='form') {
            early($subs()===0 && $hook->render_tab($owner,$admin,true)[1]===null,'lazy');
        }
        $marker='W15ProfileComment109';
        if ($phase==='comment') {
            $_POST=['_comment_form_post'=>'1','title'=>'W15Fixture','post'=>$marker];
            early(has_interesting_post_fields(),'fields');
        }
        $tab=$hook->render_tab($owner,$admin,$phase==='comment');
        $html=$tab[1]->evaluate();
        early($subs()===1,'subscription');
        $forum=$db->query_select_value('f_forums','id',['f_name'=>'Member comments']);
        $threads=$db->query_select('f_topics',['id'],['t_forum_id'=>$forum]);
        if ($phase==='form') {
            early(str_contains($html,'_comment_form_post') && !$threads,'form');
        } else {
            early(count($threads)===1,'thread count '.count($threads));
            $posts=$db->query_select('f_posts',['id','p_poster'],['p_topic_id'=>$threads[0]['id']]);
            early(count($posts)===2,'post count '.count($posts));
            if ($phase==='comment') {
                file_put_contents($dir.'/thread.json',json_encode([$threads,$posts]));
            } else {
                early(json_encode([$threads,$posts])===file_get_contents($dir.'/thread.json'),'stable');
                early(str_contains($html,$marker),'render');
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
