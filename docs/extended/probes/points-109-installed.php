<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['group_points','idolisr','mentorr','register','reward','transfer','read','repeat','seed','offday','monthly','again'],true)) exit('isolation');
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
    if (!in_array($phase,['register','reward','transfer','read','repeat','seed','offday','monthly','again'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['group_points','idolisr','mentorr'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        foreach (['cns_members','cns_members_action','cns_members_action2','config2','points','points2'] as $code) require_code($code);
        early(function_exists('non_overridden__total_points'),'points override');
        early($db->table_exists('chat_friends') && $db->table_exists('gifts'),'dependencies');
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $group=$db->query_select_value('f_members','m_primary_group',['id'=>$admin]);
        $user=['m_username'=>'W15Learner'];
        $points=static fn($id)=>intval(point_info($id)['points_gained_given']??0);
        $count=static fn($table,$where)=>$db->query_select_value($table,'COUNT(*)',$where);
        if ($phase==='register') {
            early($count('f_members',$user)===0 && $count('members_mentors',[])===0,'fresh');
            early($count('f_members',['m_primary_group'=>$group])===1,'single mentor');
            set_option('mentor_usergroup',strval($group));
            $db->query_insert('group_points',['p_group_id'=>$group,'p_points_one_off'=>13,'p_points_per_month'=>17]);
            require_code('cns_groups_action');
            $team=cns_make_group('W15Monthly',comes_with_permissions:false);
            cns_make_member('W15Learner',bin2hex(random_bytes(20)),'learner@example.invalid',[],null,null,null,[],primary_group:$team,allow_emails:0,allow_emails_from_staff:0);
        }
        $member=$db->query_select_value('f_members','id',$user);
        early($member!==$admin && $count('members_mentors',['member_id'=>$member,'mentor_id'=>$admin])===1,'assignment');
        early($count('chat_friends',['member_likes'=>$admin,'member_liked'=>$member])===1,'friend');
        early($count('f_topics',['t_pt_from'=>$admin,'t_pt_to'=>$member])===1,'welcome topic');
        early(get_group_points()[$group]['p_points_per_month']===(in_array($phase,['offday','monthly','again'],true)?0:17),'group config');
        $base=$dir.'/balances.json';
        if ($phase==='register') {
            early(!file_exists($base),'new balances');
            file_put_contents($base,json_encode([$points($member),$points($admin),get_gift_points_used($admin)]));
        } else {
            [$mp,$ap,$used]=json_decode(file_get_contents($base),true,512,JSON_THROW_ON_ERROR);
            if ($phase==='reward') {
                early($points($member)===$mp && $points($admin)===$ap,'initial');
                system_gift_transfer('W15 mentor award',7,$member);
            }
            early($points($admin)===$ap+7+($phase==='again'?5:0),'mentor credit');
            if ($phase==='transfer') {
                early($points($member)===$mp+7,'reward persisted');
                give_points(3,$member,$admin,'W15: recognition',true,false);
            }
            $gift=$phase==='reward'?0:3;
            early($points($member)===$mp+7+$gift+($phase==='again'?5:0),'member credit');
            early(get_gift_points_used($admin)===$used+$gift,'sender usage');
            foreach ([$admin,$member] as $id) {
                early($count('gifts',['gift_from'=>$GLOBALS['FORUM_DRIVER']->get_guest_id(),'gift_to'=>$id,'amount'=>7])===1,'system row');
            }
            if (in_array($phase,['read','repeat'],true)) {
                early($count('gifts',['gift_from'=>$admin,'gift_to'=>$member,'amount'=>3])===1,'gift row');
                $html=do_block('main_stars',['param'=>'W15','cache'=>'0'])->evaluate();
                early(str_contains($html,'W15Learner') && str_contains($html,'Role points: 3'),'rank');
                $html=do_block('side_recent_points',['max'=>'5','cache'=>'0'])->evaluate();
                early(str_contains($html,'recognition') && !str_contains($html,'mentor award'),'recent');
                $html=do_block('group_points',['param'=>strval($admin),'cache'=>'0'])->evaluate();
                early(str_contains($html,'13') && str_contains($html,'17') && str_contains($html,'per month'),'group display');
                early(is_int(total_points($member)) && total_points($member)===total_points($member),'total');
            }
            if ($phase==='seed') {
                $team=$db->query_select_value('f_members','m_primary_group',['id'=>$member]);
                early($team!==$group && $count('f_members',['m_primary_group'=>$team])===1,'learner group');
                $db->query_update('group_points',['p_points_per_month'=>0],['p_group_id'=>$group]);
                $db->query_insert('group_points',['p_group_id'=>$team,'p_points_one_off'=>0,'p_points_per_month'=>5]);
                set_mass_import_mode(true);
                try {
                    for ($i=1;$i<=100;$i++) {
                        cns_make_member('W15Batch'.$i,bin2hex(random_bytes(20)),'batch'.$i.'@example.invalid',[],null,null,null,[],primary_group:$team,avatar_url:'',allow_emails:0,allow_emails_from_staff:0);
                    }
                } finally {
                    set_mass_import_mode(false);
                }
                early($count('members_mentors',[])===1 && $count('f_members',['m_primary_group'=>$team])===101,'batch');
                set_value('last_group_points','0');
            }
            if (in_array($phase,['offday','monthly','again'],true)) {
                $team=$db->query_select_value('f_members','m_primary_group',['id'=>$member]);
                $ids=array_column($db->query_select('f_members',['id'],['m_primary_group'=>$team]),'id');
                early(count($ids)===101 && !in_array($admin,$ids,true),'team size');
                $before=get_value('last_group_points');
                early($phase==='again'?intval($before)>0:intval($before)===0,'before watermark');
                $GLOBALS['test_day']=$phase==='offday'?'2':'1';
                require $dir.'/clock.php';
                (new W15Monthly\Hook_cron_group_points())->run();
                $after=get_value('last_group_points');
                early($phase==='monthly'?intval($after)>0:$after===$before,'after watermark');
                $gifts=$db->query_select('gifts',['gift_to'],['gift_from'=>$GLOBALS['FORUM_DRIVER']->get_guest_id(),'amount'=>5]);
                $actual=array_column($gifts,'gift_to');
                $ids[]=$admin;
                sort($ids);
                sort($actual);
                early($actual===($phase==='offday'?[]:$ids),'award recipients '.count($actual));
                $extra=$phase==='offday'?0:5;
                early($points($member)===$mp+10+$extra && $points($admin)===$ap+7+$extra,'monthly balances');
                if ($phase==='again') {
                    foreach ($ids as $id) {
                        if ($id!==$admin && $id!==$member) early($points($id)===5,'persisted monthly balance');
                    }
                }
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
