<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'avatars206-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['show_group_avatars','seed','check','deny','allow','denied'],true)) exit('isolation');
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
    if ($phase==='show_group_avatars' && get_option('site_closed')!=='1') set_option('site_closed','1');
    if ($phase==='show_group_avatars') early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    if ($phase==='show_group_avatars') {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['cns_groups_action','cns_members','cns_members_action','cns_members_action2','database_action','site'] as $code) require_code($code);
        early(addon_installed('show_group_avatars') && is_guest(),'guest');
        $guest=db_get_first_id();
        $state=$dir.'/avatars.json';
        if ($phase==='seed') {
            early(!file_exists($state),'new');
            $group=cns_make_group('Team206',comes_with_permissions:false);
            $hidden=cns_make_group('Hidden206',hidden:1,comes_with_permissions:false);
            $avatar='themes/default/images/cns_default_avatars/default.png';
            set_mass_import_mode(true);
            try {
                for ($i=0;$i<205;$i++) {
                    $name=sprintf('Person206%03d',$i);
                    cns_make_member($name,bin2hex(random_bytes(20)),$name.'@example.invalid',[],null,null,null,[],primary_group:$group,avatar_url:$avatar,allow_emails:0,allow_emails_from_staff:0);
                }
            } finally {set_mass_import_mode(false);}
            $ids=array_column($db->query_select('f_members',['id'],['m_primary_group'=>$group],'ORDER BY m_username'),'id');
            early(count($ids)===205,'size');
            $db->query_insert('f_group_members',['gm_group_id'=>$hidden,'gm_member_id'=>$ids[0],'gm_validated'=>1]);
            $db->query_update('f_members',['m_avatar_url'=>'https://fixture.invalid/x.png'],['id'=>$ids[202]]);
            $db->query_update('f_members',['m_avatar_url'=>'http://fixture.invalid/y.png'],['id'=>$ids[203]]);
            $db->query_update('f_members',['m_avatar_url'=>"uploads/a\r.png"],['id'=>$ids[204]]);
            file_put_contents($state,json_encode([$group,$hidden,$ids]));
            file_put_contents(__DIR__.'/pages/comcode_custom/EN/avfixture206.txt',"[title]Avatar directory[/title]\n[block=\"$group\" order=\"username\" limit=\"2\"]show_group_avatars[/block]");
            $zone=['zone_name'=>get_module_zone('members'),'group_id'=>$guest];
            if (!$db->query_select('group_zone_access',['group_id'],$zone)) $db->query_insert('group_zone_access',$zone);
            $db->query_delete('group_page_access',$zone+['page_name'=>'members']);
            set_privilege($guest,'view_profiles',true);
            set_option('site_closed','0'); // Only the guarded, network-isolated synthetic copy.
        } elseif ($phase==='deny' || $phase==='allow') {
            set_privilege($guest,'view_profiles',$phase==='allow');
        } else {
            [$group,$hidden,$ids]=json_decode(file_get_contents($state),true);
            $enabled=$phase==='check';
            early(has_privilege(get_member(),'view_profiles')===$enabled,'profile grant');
            early(has_actual_page_access(get_member(),'members',get_module_zone('members')),'page grant');
            $render=fn($param,$limit)=>do_block('show_group_avatars',['param'=>strval($param),'limit'=>strval($limit),'order'=>'username'])->evaluate();
            $start=microtime(true);
            $html=$render($group,500);
            $ms=round((microtime(true)-$start)*1000,2);
            early(substr_count($html,'data-avatar-member="')===($enabled?200:0),'directory count');
            early($render($group,2)===$render('Team206',2),'name and id');
            early($render($hidden,2)===$render('Hidden206',2) && !str_contains($render($hidden,2),'Person206'),'hidden');
            if ($enabled) {
                $db->query_update('f_members',['m_username'=>'A206x'],['id'=>$ids[202]]);
                $db->query_update('f_members',['m_username'=>'A206y'],['id'=>$ids[203]]);
                $db->query_update('f_members',['m_username'=>'A206z'],['id'=>$ids[204]]);
                $html=$render($group,4);
                early(str_contains($html,'http://fixture.invalid/y.png') && str_contains($html,'https://fixture.invalid/x.png') && !str_contains($html,'A206z'),'urls');
                foreach ([202,203,204] as $i) $db->query_update('f_members',['m_username'=>'Person206'.$i],['id'=>$ids[$i]]);
            }
            echo "time=$ms ";
        }
    }
    echo "PASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "FAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,120)."\n";
}
