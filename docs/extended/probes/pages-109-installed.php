<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['browser_bookmarks','wordpress_style_page_children','world_regions','seed','first','change','second','repeat'],true)) exit('isolation');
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
    if (!in_array($phase,['seed','first','change','second','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['browser_bookmarks','wordpress_style_page_children','world_regions'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }


        foreach (['users_inactive_occasionals','cns_members','cns_members_action','cns_members_action2','locations','cpf_install'] as $code) require_code($code);
        $a=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $set=static function($name,$value) use ($a,$db) {
            $id=$db->query_select_value('f_custom_fields','id',[$db->translate_field_ref('cf_name')=>'cms_'.$name]);
            cns_set_custom_field($a,$id,$value,'list');
        };
        if ($phase==='seed') {
            install_address_fields();
            $set('country','US');
            $set('state','WI');
            foreach (['Alpha','Beta','Other','Parent'] as $i=>$label) {
                $page='w15'.strtolower($label);
                $file=__DIR__.'/pages/comcode_custom/EN/'.$page.'.txt';
                early(!file_exists($file),'unused');
                early(file_put_contents($file,'[title]W15'.$label.'[/title] W15Body'.$label)>0,'write');
                $db->query_insert('comcode_pages',['the_page'=>$page,'the_zone'=>'','p_parent_page'=>match($i){2=>'w15different',3=>'',default=>'w15parent'},'p_order'=>$i+1,'p_add_date'=>time(),'p_edit_date'=>null,'p_submitter'=>$a,'p_validated'=>1,'p_show_as_edit'=>0]);
            }
            create_session($a,1);
        } else {
            early(get_member()===$a,'session');
            $old=in_array($phase,['first','change']);
            early(get_region()===($old?'US_WI':'US_MN'),'profile region');
            require_code('blocks/main_comcode_page_children');
            $block=new Block_main_comcode_page_children();
            $map=['param'=>'w15parent','zone'=>''];
            $html=$block->run($map)->evaluate();
            early(substr_count($html,'buttons__more')===2 && !str_contains($html,'W15BodyOther'),'children');
            early(str_contains($html,'W15BodyAlpha') && str_contains($html,'W15BodyBeta'),'bodies');
            early((strpos($html,'W15BodyAlpha')<strpos($html,'W15BodyBeta'))===$old,'order');
            early(trim($block->run($map)->evaluate())==='','guard');
            if ($phase==='change') {
                $set('state','MN');
                $db->query_update('comcode_pages',['p_order'=>3],['the_page'=>'w15alpha','the_zone'=>'']);
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
