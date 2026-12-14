<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W56_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'fresh-roles-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['create','edit','clear','upload','download'],true)) exit('isolation');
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

if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()) || $GLOBALS['FORUM_DRIVER']->get_username(get_member())!=='W01Admin') exit('admin');
function w56($ok,$label) {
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
    $v = '8'.PHP_MINOR_VERSION;
    $page = 'wfive'.$v;
    $idfile = $dir.'/w05.id';
    if ($phase==='create' || $phase==='edit') {
        foreach (['zones','zones2','zones3','global4','news','news2','submit','comcode_check','attachments2','caches','caches3'] as $dep) require_code($dep);
        require_lang('news');
        require_lang('comcode');
        $rev = $phase==='create' ? 'R1' : 'R2';
        $label = 'Fixture'.$v.$rev;
        $markup = '[b][i]'.$label.' café Ω[/i][/b]';
        $title = 'Article '.$label;
        $body = "[title]Page ".$label."[/title]\n".$markup."\n".'Tempcode={$ADD,19,23}';
        $preview = comcode_to_tempcode($markup)->evaluate();
        w56(str_contains($preview,$label) && str_contains($preview,'<strong') && str_contains($preview,'<em'), 'preview');
        $category = $db->query_select_value('news_categories','MIN(id)');
        w56(is_numeric($category),'category');
        $category = (int)$category;
        if ($phase==='create') {
            w56(!file_exists($idfile) && !file_exists('pages/comcode_custom/EN/'.$page.'.txt'),'fresh');
            $id = add_news($title,'Summary '.$label,validated:0,news_article:$markup,main_news_category:$category);
            file_put_contents($idfile,(string)$id);
        } else {
            $id = (int)file_get_contents($idfile);
            $row = $db->query_select('news',['*'],['id'=>$id])[0];
            w56($row['submitter']===get_member() && str_contains(get_translated_text($row['title']),'Fixture'.$v.'R1'),'owned');
            edit_news($id,$title,'Summary '.$label,$row['author'],0,1,1,1,'',$markup,$category,[],'','','');
        }
        save_comcode_page('',$page,'EN',$body,1);
        $row = $db->query_select('news',['*'],['id'=>$id])[0];
        w56($row['validated']===0 && $row['news_image']==='' && $row['notes']==='' && $row['submitter']===get_member(),'defaults');
        w56(get_translated_text($row['news_article'])===$markup,'stored');
        w56(trim(file_get_contents('pages/comcode_custom/EN/'.$page.'.txt'))===trim($body),'page');
        $slug = find_id_moniker(['page'=>'news','type'=>'view','id'=>strval($id)],'site');
        echo "\nARTICLE ".$id." ".$slug."\n";
    } elseif ($phase==='clear') {
        require_code('caches');
        require_code('caches3');
        erase_comcode_page_cache();
        erase_block_cache();
        erase_cached_templates();
        erase_persistent_cache();
    } else {
        $fmt = $_SERVER['W56_FORMAT'];
        w56(in_array($fmt,['png','jpg','gif'],true),'format');
        $manifest = $dir.'/owned-'.$fmt.'.json';
        if ($phase==='upload') {
            require_code('uploads');
            require_code('images');
            w56(!file_exists($manifest) && is_uploaded_file($_FILES['asset']['tmp_name']) && !is_plupload(true),'multipart');
            w56(hash_file('sha256',$_FILES['asset']['tmp_name'])===$_SERVER['W56_HASH'],'multipart bytes');
            $result = get_url('','asset','uploads/website_specific',0,CMS_UPLOAD_IMAGE);
            $original = $result[0];
            w56(str_starts_with($original,'uploads/website_specific/') && is_file($original),'original');
            $paths = ['original'=>$original];
            foreach (['box'=>'80x80','crop'=>'80x80','small'=>'40x40'] as $mode=>$size) {
                $args = [$original,$size,'uploads/website_specific','w06'.$v.$mode.'.'.$fmt,'',$mode==='crop'?'crop':'box','both'];
                $url = _symbol_thumbnail($args);
                w56($url===_symbol_thumbnail($args),'reuse');
                $path = rawurldecode(ltrim(parse_url($url,PHP_URL_PATH),'/'));
                w56(str_starts_with($path,'uploads/website_specific/') && is_file($path) && $path!==$original,'thumbnail');
                $paths[$mode] = $path;
            }
            foreach ($paths as $mode=>$file) echo "\nSHA ".$mode." ".hash_file('sha256',$file)."\n";
            file_put_contents($manifest,json_encode($paths,JSON_THROW_ON_ERROR));
        } else {
            $paths = json_decode(file_get_contents($manifest),true,512,JSON_THROW_ON_ERROR);
            $path = $paths[$_SERVER['W56_MODE']];
            w56(str_starts_with(realpath($path),__DIR__.'/uploads/website_specific/'),'owned image');
            cms_ob_end_clean();
            header('Content-Type: '.getimagesize($path)['mime']);
            readfile($path);
            exit;
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,94)."\n";
    foreach ($e->getTrace() as $frame) if (($frame['file']??'')===__FILE__) echo "AT ".$frame['line']."\n";
}
