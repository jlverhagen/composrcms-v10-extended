<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['bantr','jestr','trickstr','seed','fresh','filters','challenge','warm','repeat'],true)) exit('isolation');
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
    if (!in_array($phase,['seed','fresh','filters','challenge','warm','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['bantr','jestr','trickstr'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }




        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $driver=$GLOBALS['FORUM_DRIVER'];
        $check=static fn($ok,$label)=>early($ok,$label);
        if ($phase==='seed') {
            foreach (['cns_members','cns_members_action','cns_members_action2'] as $code) require_code($code);
            set_value('last_insult_time','2147483647');
            foreach (['First','Second'] as $who) {
                cns_make_member('W15'.$who,bin2hex(random_bytes(20)),$who.'@example.invalid',[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
            }
        } elseif (in_array($phase,['fresh','warm'])) {
            $room=$db->query_select_value('chat_rooms','MIN(id)',['is_im'=>0]);
            early(is_int($room),'room');
            require_code('chat');
            require_code('hooks/modules/chat_bots/trickstr');
            $bot = new Hook_chat_bot_trickstr();
            $fresh = $_SERVER['W15_PHASE'] === 'fresh';
            if ($fresh) set_value('trickstr_installed', '0');
            early(get_value('trickstr_installed') === ($fresh ? '0' : '1'), 'initial state');
            early($bot->reply_to_any_communication($room, '[b][/b]') === null, 'empty markup');
            echo 'W15 connection '.(is_bool($db->connection_write[0]) ? 'lazy' : 'open')."\n";
            $reply = $bot->reply_to_any_communication($room, 'a lot of w15 php'.PHP_MINOR_VERSION.' stars');
            early(in_array($reply, ['[html]How many?[/html]', "[html]How many?\n[/html]"], true), 'reply');
            early($db->connection_write[0] instanceof mysqli, 'write connection');
            early(get_value('trickstr_installed') === '1', 'installed');
            early(filesize(get_file_base().'/safe_mode_temp/subs.inc') > 0, 'substitutions');
            early(!headers_sent(), 'headers available');

        } elseif ($phase==='challenge') {
            require_code('hooks/systems/cron/insults');
            $first=$db->query_select_value('f_members','id',['m_username'=>'W15First']);
            $second=$db->query_select_value('f_members','id',['m_username'=>'W15Second']);
            $forum=$driver;
            $challenge=__DIR__.'/text_custom/EN/insults.txt';
            $original=file_get_contents($challenge);
            try {
                early(get_value('last_insult_time') === '2147483647', 'original pause');
                $db->query('DO 1');
                $sql = $db->connection_write[0];
                foreach (['f_members', 'values'] as $t) {
                    $filter = $t === 'f_members' ? "id IN (1,$first,$second)" : '1=1';
                    if (!$sql->query("CREATE TEMPORARY TABLE w15_$t LIKE cms_$t") ||
                        !$sql->query("INSERT INTO w15_$t SELECT * FROM cms_$t WHERE $filter") ||
                        !$sql->query("ALTER TABLE w15_$t RENAME TO cms_$t")) throw new RuntimeException('shadow');
                }
                early((int)$GLOBALS['FORUM_DB']->query_select_value('f_members','COUNT(*)') === 3, 'isolated cohort');
                $sql->query("UPDATE cms_f_members SET m_validated=0,m_validated_email_confirm_code='held' WHERE id IN ($first,$second)");
                $count = static fn($t) => (int)$db->query_select_value($t,'COUNT(*)');
                $topics = $count('f_topics');
                $posts = $count('f_posts');
                $gifts = $count('gifts');
                $challenge = get_file_base().'/text_custom/EN/insults.txt';
                if (realpath($challenge) !== __DIR__.'/text_custom/EN/insults.txt') exit('fixture');
                file_put_contents($challenge, 'W15 challenge '.PHP_VERSION."=W15 response to challenge\n");
                $cron = new Hook_cron_insults();
                foreach ([0,$first,$second] as $id) {
                    if ($id) $sql->query("UPDATE cms_f_members SET m_validated=1,m_validated_email_confirm_code='' WHERE id=$id");
                    set_value('last_insult_time', '0');
                    $start = time();
                    $cron->run();
                    early((int)get_value('last_insult_time') >= $start, 'scheduled '.$id);
                    $delta = (int)($id === $second);
                    early($count('f_topics') === $topics+$delta && $count('f_posts') === $posts+$delta, 'selection '.$id);
                }
                $t = $db->query_select('f_topics',['id','t_pt_to','t_pt_from','t_forum_id'],null,'ORDER BY id DESC',1)[0];
                $actors = [$t['t_pt_to'],$t['t_pt_from']];
                sort($actors);
                early($actors === [$first,$second] && $t['t_forum_id'] === null, 'private topic');
                $post = $db->query_select('f_posts',['p_post','p_poster'],['p_topic_id'=>$t['id']])[0];
                $body = get_translated_text($post['p_post'],$GLOBALS['FORUM_DB']);
                early($post['p_poster'] === $forum->get_guest_id() && str_contains($body,'[b]W15 challenge '.PHP_VERSION.'[/b]'), 'system post');
                early(str_contains($body,get_option('insult_points').' points'), 'configured reward text');
                $cron->run();
                early($count('f_topics') === $topics+1 && $count('f_posts') === $posts+1, 'daily throttle');
                early($count('gifts') === $gifts, 'no premature award');
                require_code('users_inactive_occasionals');
                require_code('points');
                $recipient = $t['t_pt_to'];
                create_session($recipient);
                $GLOBALS['MEMBER_CACHED'] = null;
                early(get_member() === $recipient, 'private recipient');
                $reply = static function ($text) use ($t,$recipient) {
                    $_POST['post'] = $_REQUEST['post'] = $text;
                    return cns_make_post($t['id'], '', $text, is_starter: false, validated: 1, poster: $recipient,
                        check_permissions: false, skip_post_checks: true, is_pt: true, send_notification: false);
                };
                $before = available_points($recipient);
                $reply('Wrong answer');
                early($count('gifts') === $gifts, 'wrong answer');
                $reply('W15 response to challenge');
                early($count('gifts') === $gifts+1, 'one gift');
                unset($GLOBALS['POINT_INFO_CACHE'][$recipient],$GLOBALS['TOTAL_POINTS_CACHE'][$recipient]);
                early(available_points($recipient) === $before+(int)get_option('insult_points'), 'balance');
                $reply('W15 response to challenge');
                early($count('gifts') === $gifts+1 && $count('f_posts') === $posts+5, 'no duplicate gift or congratulations');

            } finally {
                file_put_contents($challenge,$original);
            }
        } else {
            require_code('forum/pages/modules_custom/topicview.php');
            require_code('selectcode');
            early(get_value('last_insult_time')==='2147483647','pause');
            $savedOptions=$GLOBALS['CONFIG_OPTIONS_CACHE'];
            $option_names=['jestr_name_changes_shown_for','jestr_leet_shown_for','jestr_piglatin_shown_for','jestr_string_changes_shown_for'];
             $set=function($map)use($savedOptions,$option_names){$GLOBALS['CONFIG_OPTIONS_CACHE']=$savedOptions;foreach($option_names as$n)if(substr($n,-10)==='_shown_for')$GLOBALS['CONFIG_OPTIONS_CACHE'][$n]=array('c_value'=>'','_cached_string_value'=>'');foreach($map as$n=>$v)$GLOBALS['CONFIG_OPTIONS_CACHE']['jestr_'.$n]=array('c_value'=>$v,'_cached_string_value'=>$v);$GLOBALS['USER_NAME_CACHE']=array();};
             $groups=$driver->get_members_groups(get_member());$check(count($groups)>0,'native_viewer_groups');$gate=strval(reset($groups));$check(in_array(intval($gate),selectcode_to_idlist_using_memory($gate,$driver->get_usergroup_list()),true),'native_selectcode_match');$miss='2147483000';$check(!in_array(2147483000,$groups,true),'native_selectcode_miss');
             $set(array());foreach(array(null,'','Alice','Bob','Zoe','1number','éclair')as$i=>$name)$check(jestr_name_filter($name)===$name,'native_disabled_name_'.$i);
             $set(array());$check(jestr_filtering('Test Zebra')==='Test Zebra','native_text_disabled');$set(array('leet_shown_for'=>$gate));$check(jestr_filtering('Test Zebra')==='7357 23br4','native_leet');$check(jestr_filtering_wrap_2('Test &amp; Zebra')==='7357 &amp; 23br4','native_entities_preserved');$check(jestr_filtering_wrap('<b title="Test">Test &amp;</b>')==='<div><b title="Test">7357 &amp;</b></div>','native_html_attributes_preserved');$set(array('leet_shown_for'=>$miss));$check(jestr_filtering('Test')==='Test','native_leet_group_miss');$set(array('piglatin_shown_for'=>$gate));$check(jestr_filtering('hello')==='ellohay ','native_piglatin_enabled');foreach(array('apple'=>'appleway ','hello'=>'ellohay ','bcdf'=>'bcdfay ')as$in=>$expected)$check(pigLatin($in)===$expected,'native_piglatin_helper_'.$in);
            $set(['name_changes'=>implode("\n",array_fill(0,26,'W15')),'name_changes_shown_for'=>$gate]);
            early($driver->get_username($admin)==='W15 W01Admin','name');
            $set([]);
            early($driver->get_username($admin)==='W01Admin','original');
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
