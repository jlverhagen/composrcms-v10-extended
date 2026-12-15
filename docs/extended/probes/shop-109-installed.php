<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['giftr','referrals','setup','join','qualify','retry','named','anonymous','read','repeat'],true)) exit('isolation');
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
    if (!in_array($phase,['setup','join','qualify','retry','named','anonymous','read','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['giftr','referrals'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }

        foreach (['cns_members','cns_members_action','cns_members_action2','users_inactive_occasionals','points','points2','cns_join','referrals','hooks/modules/pointstore/giftr','hooks/modules/members/gifts'] as $code) require_code($code);
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $email='w15recipient@example.invalid';
        $invite=['i_email_address'=>$email,'i_inviter'=>$admin];
        $count=fn($table,$where)=>$db->query_select_value($table,'COUNT(*)',$where);
        $state=$dir.'/shop.json';
        if ($phase==='setup') {
            early(!file_exists($state) && !$count('f_invites',$invite),'fresh');
            early($db->table_exists('giftr') && $db->table_exists('referees_qualified_for'),'tables');
            system_gift_transfer('W15 test balance',50,$admin);
            create_session($admin,1);
        } else {
            early(get_member()===$admin,'session');
            if ($phase==='join') {
                set_from_referrer_field();
                early($count('f_invites',$invite+['i_taken'=>0])===1,'invite');
                cns_make_member('W15Recipient',bin2hex(random_bytes(20)),$email,[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
            }
            $member=$db->query_select_value('f_members','id',['m_username'=>'W15Recipient']);
            $scheme='standard_scheme';
            $q=['q_scheme_name'=>$scheme,'q_referrer'=>$admin,'q_referee'=>$member];
            if ($phase==='join') {
                early(!$count('referees_qualified_for',$q),'prior');
            } else {
                if (in_array($phase,['qualify','retry'])) assign_referral_awards($member,'join');
                early($count('referees_qualified_for',$q+['q_action'=>'join'])===1,'one qualification');
                early($count('f_invites',$invite+['i_taken'=>1])===1,'taken');
                [$qualified,$total]=get_referral_scheme_stats_for($admin,$scheme,true);
                early($qualified===0 && $total===1,'stats #198');
                $charges=['member_id'=>$admin,'amount'=>10];
                $received=['from_member_id'=>$admin,'to_member_id'=>$member];
                if ($phase==='qualify') {
                    $items=$db->query_select('giftr',['id','name'],['enabled'=>1,'price'=>10],'ORDER BY id',2);
                    early(count($items)===2 && available_points($admin)>=20 && !$count('members_gifts',$received),'shop');
                    file_put_contents($state,json_encode([$items,available_points($admin),points_used($admin),$count('chargelog',$charges)]));
                }
                [$items,$balance,$used,$before]=json_decode(file_get_contents($state),true);
                $n=match($phase){'qualify','retry','named'=>0,'anonymous'=>1,default=>2};
                early(available_points($admin)===$balance-10*$n && points_used($admin)===$used+10*$n,'balance');
                if ($phase==='named' || $phase==='anonymous') {
                    $hook=new Hook_pointstore_giftr();
                    $hook->init();
                    early(get_param_integer('gift')===$items[$n]['id'],'item');
                    $page=$hook->action_done2();
                    early(is_object($page),'result');
                    $n++;
                }
                early($count('chargelog',$charges)===$before+$n && $count('members_gifts',$received)===$n,'ledger');
                for ($i=0;$i<$n;$i++) {
                    early($count('members_gifts',$received+['gift_id'=>$items[$i]['id'],'is_anonymous'=>$i,'gift_message'=>'W15 gift '.$i])===1,'gift');
                }
                if (in_array($phase,['read','repeat'])) {
                    $html=(new Hook_members_gifts())->get_sections($member)[0]->evaluate();
                    foreach ($items as $item) early(str_contains($html,$item['name']),'profile');
                }
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
