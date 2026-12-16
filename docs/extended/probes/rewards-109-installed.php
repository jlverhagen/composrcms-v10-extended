<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['disastr','stealr','seed','baseline','cure','immunization','transfer','again','repeat'],true)) exit('isolation');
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
    if (!in_array($phase,['seed','baseline','cure','immunization','transfer','again','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['disastr','stealr'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }


        foreach (['users_inactive_occasionals','cns_members','cns_members_action','cns_members_action2','points','points2','config2','hooks/modules/pointstore/disastr','hooks/systems/cron/stealr'] as $code) require_code($code);
        $a=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $count=fn($t,$w)=>$db->query_select_value($t,'COUNT(*)',$w);
        $state=$dir.'/rewards.json';
        $base=$dir.'/initial.json';
        if ($phase==='seed') {
            early(!file_exists($state),'fresh');
            $group=$db->query_select_value('f_members','m_primary_group',['id'=>$a]);
            $b=cns_make_member('W15Winner',bin2hex(random_bytes(20)),'winner@example.invalid',[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
            early($b!==$a && !is_guest($b),'fixture');
            foreach ($db->query_select('f_members',['id']) as $other) {
                if (!in_array($other['id'],[$a,$b,$GLOBALS['FORUM_DRIVER']->get_guest_id()],true)) {
                    $db->query_update('f_members',['m_validated_email_confirm_code'=>'fixture'],['id'=>$other['id']]);
                }
            }
            early($count('f_members',['m_primary_group'=>$group])===1,'single');
            set_option('stealr_type','Members that are in a certain usergroup');
            set_option('stealr_group',strval($group));
            set_option('stealr_number','1');
            set_option('stealr_points','7');
            set_value('last_thieving_time','0');
            $items=array_column($db->query_select('diseases',['id'],['enabled'=>1,'cure_price'=>100,'immunisation_price'=>50],'ORDER BY id',2),'id');
            early(count($items)===2,'seed items');
            $db->query_insert('members_diseases',['member_id'=>$a,'disease_id'=>$items[0],'sick'=>1,'cure'=>0,'immunisation'=>0]);
            system_gift_transfer('W15 opening balance',300,$a);
            file_put_contents($state,json_encode([$b,$items]));
            create_session($a,1);
        } else {
            early(get_member()===$a,'session');
            [$b,$items]=json_decode(file_get_contents($state),true);
            $topics=['t_pt_from'=>$a,'t_pt_to'=>$b];
            $balance=fn()=>[points_used($a),available_points($a),intval(point_info($b)['points_gained_given']??0)];
            if ($phase==='baseline') {
                early(available_points($a)>=157 && !$count('f_topics',$topics),'baseline');
                file_put_contents($base,json_encode($balance()));
            }
            [$used,$available,$won]=json_decode(file_get_contents($base),true);
            $prior=match($phase){'baseline','cure'=>0,'immunization'=>100,'transfer'=>150,default=>157};
            early($balance()===[$used+$prior,$available-$prior,$won+($prior===157?7:0)],'balances '.$phase);
            if ($phase==='cure' || $phase==='immunization') {
                $shop=new Hook_pointstore_disastr();
                $shop->init();
                early(is_object($shop->action_done()),'purchase');
            }
            if ($phase!=='baseline') {
                early($count('members_diseases',['member_id'=>$a,'disease_id'=>$items[0],'sick'=>0,'cure'=>1,'immunisation'=>0])===1,'updated');
                early($count('members_diseases',['member_id'=>$a,'disease_id'=>$items[1],'sick'=>0,'cure'=>0,'immunisation'=>1])===($phase==='cure'?0:1),'inserted');
            }
            if (in_array($phase,['transfer','again','repeat'])) {
                $last=get_value('last_thieving_time');
                (new Hook_cron_stealr())->run();
                early((int)get_value('last_thieving_time')>0 && ($phase==='transfer'||$last===get_value('last_thieving_time')),'weekly');
                foreach ([100,50,7] as $cost) early($count('chargelog',['member_id'=>$a,'amount'=>$cost])===1,'charge '.$cost);
                early($count('gifts',['gift_to'=>$b,'amount'=>7])===1,'credit');
                early($count('f_topics',$topics)===1,'topic');
                $topic=$db->query_select_value('f_topics','id',$topics);
                early($count('f_posts',['p_topic_id'=>$topic])===1,'single post');
                early($count('f_posts',['p_topic_id'=>$topic,'p_poster'=>db_get_first_id()])===1,'anonymous post');
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
