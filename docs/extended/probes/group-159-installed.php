<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'group159-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['group_points','seed','race','repeat','leave','rejoin','check','credits'],true)) exit('isolation');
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
    require_code('config2');
    if (get_option('site_closed')!=='1') set_option('site_closed','1');
    early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    if ($phase==='group_points') {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['points','points2','cns_groups_action','cns_groups_action2','cns_members','cns_members_action','cns_members_action2','database_action','hooks/systems/symbols/POINTS_FROM_USERGROUPS'] as $code) require_code($code);
        early(addon_installed('group_points') && function_exists('non_overridden__total_points'),'loader');
        $symbol = new Hook_symbol_POINTS_FROM_USERGROUPS();
        $file=$dir.'/state.json';
        if ($phase==='seed') {
            early(!file_exists($file) && get_group_points()===[],'fresh');
            $a=cns_make_group('Fixture159A',comes_with_permissions:false);
            $b=cns_make_group('Fixture159B',comes_with_permissions:false);
            set_privilege($a,'use_points',1);
            foreach ([$a=>13,$b=>7] as $group=>$amount) {
                $db->query_insert('group_points',['p_group_id'=>$group,'p_points_one_off'=>$amount,'p_points_per_month'=>$group===$a?5:0]);
            }
            set_mass_import_mode(true);
            try {
                for ($i=0;$i<101;$i++) {
                    cns_make_member('Gift159x'.$i,bin2hex(random_bytes(20)),'g'.$i.'@example.invalid',[],null,null,null,[],primary_group:$a,avatar_url:'',allow_emails:0,allow_emails_from_staff:0);
                }
            } finally {set_mass_import_mode(false);}
            $id=$db->query_select_value('f_members','id',['m_username'=>'Gift159x0']);
            $db->query_insert('f_group_members',['gm_group_id'=>$b,'gm_member_id'=>$id,'gm_validated'=>1]);
            early($symbol->run([$id])==='0' && has_privilege($id,'use_points'),'pre');
            system_gift_transfer('Existing balance',11,$id);
            $base=available_points($id);
            file_put_contents($file,json_encode([$a,$b,$id,$base]));
            set_value('last_group_points','0');
        } else {
            [$a,$b,$id,$base]=json_decode(file_get_contents($file),true);
            if ($phase==='credits') {
                early($db->table_exists('credit_purchases'),'credits table');
                $stock=non_overridden__total_points($id);
                early(total_points($id)===$stock+100 && available_points($id)===$base+125,'credit plus stock');
                unset($GLOBALS['TOTAL_POINTS_CACHE'][$id]);
                early(total_points($id)===$stock+100 && non_overridden__total_points($id)===$stock,'reverse cache order');
                early($symbol->run([$id])==='20','credits excluded');
                early($db->query_select_value('gifts','COUNT(*)',['gift_to'=>$id,'amount'=>11])===1,'original gift');
                echo "\nPASS $phase ".PHP_VERSION."\n";
                exit;
            }
            $pair=['gm_group_id'=>$b,'gm_member_id'=>$id];
            if ($phase==='leave') {
                $db->query_delete('f_group_members',$pair);
                $db->query_update('group_points',['p_points_one_off'=>29],['p_group_id'=>$a]);
            }
            if ($phase==='rejoin') {
                $db->query_insert('f_group_members',$pair+['gm_validated'=>1]);
                $db->query_update('group_points',['p_points_one_off'=>0],['p_group_id'=>$b]);
            }
            if ($phase==='check') $db->query_update('group_points',['p_points_one_off'=>7],['p_group_id'=>$b]);
            require $dir.'/clock.php';
            $before=available_points($id);
            (new Group159\Hook_cron_group_points())->run();
            if ($phase!=='race') {
                early($symbol->run([$id])==='20','symbol');
                early(available_points($id)===$base+25 && total_points($id)===non_overridden__total_points($id),'balance');
                foreach ([13=>101,7=>1,5=>101,29=>0] as $amount=>$count) {
                    early($db->query_select_value('gifts','COUNT(*)',['amount'=>$amount,'gift_from'=>$GLOBALS['FORUM_DRIVER']->get_guest_id()])===$count,'ledger '.$amount);
                }
                early($db->query_select_value('values_elective','COUNT(*)',null,"WHERE the_name LIKE 'groupgiftm%'")===102,'claims');
                if ($phase==='check') {
                    early(!$db->table_exists('credit_purchases',true),'fresh credits');
                    $db->create_table('credit_purchases',['purchase_id'=>'*AUTO','member_id'=>'MEMBER','num_credits'=>'INTEGER','date_and_time'=>'TIME','purchase_validated'=>'BINARY','is_manual'=>'BINARY']);
                    foreach ([1=>2,0=>3] as $valid=>$qty) {
                        $db->query_insert('credit_purchases',['member_id'=>$id,'num_credits'=>$qty,'date_and_time'=>time(),'purchase_validated'=>$valid,'is_manual'=>1]);
                    }
                }
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,120)."\n";
}
