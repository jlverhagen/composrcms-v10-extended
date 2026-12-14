<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'articles31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['install','verify','repeat'],true)) exit('isolation');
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
    $id='free_article_import';
    early(addon_installed('news'),'news');
    $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
    early($GLOBALS['FORUM_DRIVER']->is_super_admin($admin),'fixture');
    if ($phase==='install') {
        early(!addon_installed($id) && $registered($id)===null,'pre');
        install_addon($id.'-10.x.tar',null,true,true,$dir.'/'.$id.'.tar');
        early($registered($id)===$id,'registration');
        require_code('users_inactive_occasionals');
        create_session($admin,1);
    } else {
        early(get_member()===$admin && addon_installed($id),'session');
        $found=[];
        foreach ($db->query_select('news',['id','title','news_article','news_category','submitter','validated','date_and_time']) as $row) {
            $title=get_translated_text($row['title']);
            if (!str_starts_with($title,'W15Import')) continue;
            $key=substr($title,9);
            early(!isset($found[$key]),'duplicate');
            $found[$key]=$row['id'];
            early($row['submitter']===$admin && $row['validated']==1,'news fields');
            $text=get_translated_text($row['news_article']);
            early(str_contains($text,'W15Body'.$key) && !str_contains($text,'RemoveHeading'),'content');
            $cat=$db->query_select_value('news_categories','nc_title',['id'=>$row['news_category']]);
            early(get_translated_text($cat)==='W15Category'.($key==='CSV'?'A':'B'),'category');
        }
        ksort($found);
        early(array_keys($found)===['Base','CSV','Ezine','Trader'],'titles');
        $file=$dir.'/article-ids';
        if ($phase==='verify') file_put_contents($file,json_encode($found));
        early(file_get_contents($file)===json_encode($found),'stable');
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
