<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['usergroup_field_match','usergroup_intersection','show_group_avatars','setup','absent','fieldonly','matched','crossonly','partial','restored','repeat'],true)) exit('isolation');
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
    if (!in_array($phase,['setup','absent','fieldonly','matched','crossonly','partial','restored','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['usergroup_field_match','usergroup_intersection','show_group_avatars'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }

        foreach (['cns_members','cns_members_action','cns_members_action2','cns_groups','cns_groups_action','cns_groups_action2'] as $code) require_code($code);
        $state=$dir.'/groups.json';
        if ($phase==='setup') {
            early(!file_exists($state),'fresh');
            $last=$db->query_select_value('f_groups','MAX(id)');
            while ($last<11) $last=cns_make_group('W15Pad'.$last,comes_with_permissions:false);
            foreach ([5,7,8,11] as $id) early($db->query_select_value_if_there('f_groups','id',['id'=>$id])===$id,'base group');
            $team=cns_make_group('W15Team',open_membership:1,comes_with_permissions:false);
            $field=cns_make_custom_field('W15Choice',default:'Other|W15Team',type:'list');
            $make=fn($name,$primary)=>cns_make_member($name,bin2hex(random_bytes(20)),$name.'@example.invalid',[],null,null,null,[],primary_group:$primary,avatar_url:'uploads/avatars/'.$name.'.png',allow_emails:0,allow_emails_from_staff:0);
            $a=$make('W15Alpha',5);
            $b=$make('W15Bravo',$team);
            $c=$make('W15Charlie',5);
            cns_add_member_to_group($a,7);
            cns_add_member_to_group($c,$team,0);
            cns_set_custom_field($a,$field,'Other','list');
            file_put_contents($state,json_encode([$team,$field,$a,$b,$c]));
        } else {
            [$team,$field,$a,$b,$c]=json_decode(file_get_contents($state),true);
            $match=in_array($phase,['fieldonly','matched','restored','repeat']);
            $cross=in_array($phase,['matched','crossonly','restored','repeat']);
            foreach (['usergroup_field_match','usergroup_intersection'] as $name) {
                require_code('hooks/systems/cns_implicit_usergroups/'.$name);
                $class='Hook_implicit_usergroups_'.$name;
                $hook=new $class();
                $id=$name==='usergroup_field_match'?$team:11;
                $want=$id===$team?$match:$cross;
                early(in_array($id,$hook->get_bound_group_ids(),true),'binding '.$name);
                early($hook->is_member_within($a,$id)===$want,'member '.$name);
                $rows=$hook->get_member_list($id);
                early(isset($rows[$a])===$want && count($rows)==$hook->get_member_list_count($id),'list '.$name);
                early(isset(cns_get_members_groups($a,false,false,true)[$id])===$want,'core '.$name);
                early(!isset(cns_get_members_groups($a,false,false,false)[$id]),'explicit');
            }
            foreach ([strval($team),'W15Team'] as $param) {
                $html=do_block('show_group_avatars',['param'=>$param,'order'=>'username','cache'=>'0'])->evaluate();
                early(str_contains($html,'W15Bravo.png') && !str_contains($html,'W15Alpha.png'),'explicit avatar');
                early(str_contains($html,'W15Charlie.png')===in_array($phase,['partial','restored','repeat']),'approved avatar');
                $one=do_block('show_group_avatars',['param'=>$param,'order'=>'username','limit'=>'1','cache'=>'0'])->evaluate();
                early(str_contains($one,'W15Bravo.png') && !str_contains($one,'W15Charlie.png'),'limit');
            }
            if ($phase==='absent') {
                cns_set_custom_field($a,$field,'W15Team','list');
            } elseif ($phase==='fieldonly') {
                cns_add_member_to_group($a,8);
            } elseif ($phase==='matched') {
                cns_set_custom_field($a,$field,'Other','list');
            } elseif ($phase==='crossonly') {
                foreach ([[$a,8,0],[$c,$team,1]] as [$member,$group,$flag]) {
                    $db->query_update('f_group_members',['gm_validated'=>$flag],['gm_member_id'=>$member,'gm_group_id'=>$group]);
                }
            } elseif ($phase==='partial') {
                cns_set_custom_field($a,$field,'W15Team','list');
                $db->query_update('f_group_members',['gm_validated'=>1],['gm_member_id'=>$a,'gm_group_id'=>8]);
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
