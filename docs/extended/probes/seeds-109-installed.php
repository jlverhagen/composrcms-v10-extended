<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['psds','iotds','purrrr','related_members','setup','cold','warm'],true)) exit('isolation');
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
    if (!in_array($phase,['setup','cold','warm'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['psds','iotds','purrrr','related_members'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        foreach (['cns_members','cns_members_action','cns_members_action2','iotds','hooks/systems/profiles_tabs/related'] as $code) require_code($code);
        require_lang('related');
        $hook=new Hook_profiles_tabs_related();
        if ($phase==='setup') {
            foreach (['last_insult_time','last_disastr_time','last_downloads_followup_email_send'] as $key) set_value($key,'2147483647');
            $field=cns_make_custom_field(do_lang('RELATED_CPF'),public_view:1,owner_view:1,type:'short_text');
            foreach (['Alpha'=>'Blue','Bravo'=>'Blue','Charlie'=>'Green','Empty'=>''] as $name=>$value) {
                $id=cns_make_member('Seed'.$name,bin2hex(random_bytes(20)),$name.'@example.invalid',[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
                if ($value!=='') cns_set_custom_field($id,$field,$value,'short_text');
            }
            require_code('users_inactive_occasionals');
            create_session($admin,1);
        } else {
            early(get_member()===$admin,'session');
            $types=[];
            foreach (glob('data_custom/images/psds/*.*') as $file) {
                if (is_file($file)) $types[]=getimagesize($file)[2];
            }
            foreach (glob('data_custom/images/psds/dark_emoticons/*.gif') as $file) $types[]=getimagesize($file)[2];
            $counts=array_count_values($types);
            early(count($types)===15 && $counts[IMAGETYPE_PSD]===3 && $counts[IMAGETYPE_GIF]===11 && $counts[IMAGETYPE_PNG]===1,'image types');
            $expected=json_decode(file_get_contents($dir.'/expected.json'),true,512,JSON_THROW_ON_ERROR);
            $rows=array_column($db->query_select('iotd',['*']),null,'url');
            early(count($expected)===40 && $db->query_select_value('iotd','COUNT(*)')===40,'seeds');
            foreach ($expected as $seed) {
                $row=$rows[$seed['url']];
                early($row['thumb_url']===$seed['thumb_url'] && get_translated_text($row['i_title'])===$seed['title'] && get_translated_text($row['caption'])===$seed['caption'] && $row['is_current']===$seed['is_current'],'content');
                foreach (['url','thumb_url'] as $key) early(getimagesize($row[$key])[2]===IMAGETYPE_JPEG,'jpeg');
                early(str_contains(render_iotd_box($row,'site',false)->evaluate(),basename($row['thumb_url'])),'thumbnail');
            }
            $member=fn($name)=>$db->query_select_value('f_members','id',['m_username'=>'Seed'.$name]);
            $a=$member('Alpha');
            early(!$hook->is_active($member('Empty'),$admin) && $hook->is_active($a,$admin),'active');
            [$title,$lazy,$order]=$hook->render_tab($a,$admin,true);
            early($title->evaluate()==='Related' && $lazy===null && $order===150,'deferred tab');
            $html=$hook->render_tab($a,$admin,false)[1]->evaluate();
            early(trim($html)!=='','direct tab');
            echo 'images 15 seeds 40 peer '.intval(str_contains($html,'SeedBravo')).' other '.intval(str_contains($html,'SeedCharlie'));
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
