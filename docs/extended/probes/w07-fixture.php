<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W03_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'fresh-roles-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['create','edit'],true)) exit('isolation');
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
    $idfile = $dir.'/w07.id';
    if ($phase==='create' || $phase==='edit') {
        foreach (['zones','zones2','zones3','global4','news','news2','submit','comcode_check','attachments2','caches','caches3'] as $dep) require_code($dep);
        require_lang('news');
        require_lang('comcode');
        $rev = $phase==='create' ? 'R1' : 'R2';
        $label = 'Fixture'.$v.$rev;
        $word = $rev==='R1' ? 'quartzridge' : 'ambermeadow';
        $markup = '[b][i]'.$label.' '.$word.' café планета[/i][/b]';
        $title = 'Article '.$label;
        $preview = comcode_to_tempcode($markup)->evaluate();
        w56(str_contains($preview,$label) && str_contains($preview,'<strong') && str_contains($preview,'<em'), 'preview');
        $category = $db->query_select_value('news_categories','MIN(id)');
        w56(is_numeric($category),'category');
        $category = (int)$category;
        if ($phase==='create') {
            w56(!file_exists($idfile),'fresh');
            $id = add_news($title,'Summary '.$label,validated:0,news_article:$markup,main_news_category:$category);
            for ($i=0;$i<6;$i++) add_news('Control '.$i,'Background text',validated:0,main_news_category:$category);
            $encoded = add_news('Entity control','Control summary',validated:0,news_article:'[semihtml]caf&eacute;[/semihtml]',main_news_category:$category);
            w56($encoded===8,'entity');
            file_put_contents($idfile,(string)$id);
        } else {
            $id = (int)file_get_contents($idfile);
            $row = $db->query_select('news',['*'],['id'=>$id])[0];
            w56($row['submitter']===get_member() && str_contains(get_translated_text($row['title']),'Fixture'.$v.'R1'),'owned');
            edit_news($id,$title,'Summary '.$label,$row['author'],0,1,1,1,'',$markup,$category,[],'','','');
        }
        $row = $db->query_select('news',['*'],['id'=>$id])[0];
        w56($row['validated']===0 && $row['news_image']==='' && $row['notes']==='' && $row['submitter']===get_member(),'defaults');
        w56(get_translated_text($row['news_article'])===$markup,'stored');
        $slug = find_id_moniker(['page'=>'news','type'=>'view','id'=>strval($id)],'site');
        echo "\nARTICLE ".$id." ".$slug."\n";
        echo "CONTROL ".find_id_moniker(['page'=>'news','type'=>'view','id'=>'8'],'site')."\n";
        $conn = new mysqli('localhost','fixture','','fresh');
        $conn->set_charset('utf8mb4');
        $encodedText = $conn->query('SELECT news_article FROM cms_news WHERE id=8')->fetch_row()[0];
        w56(str_contains($encodedText,'caf&eacute;'),'entity text');
        $engine = $conn->query("SELECT ENGINE FROM information_schema.tables WHERE TABLE_SCHEMA='fresh' AND TABLE_NAME='cms_news'")->fetch_row()[0];
        echo "ENGINE ".$engine."\n";
        foreach (['quartzridge','ambermeadow','café','планета','eacute'] as $q) {
            $hits = $conn->query("SELECT id FROM cms_news WHERE MATCH(title,news,news_article) AGAINST ('$q')")->fetch_all();
            echo "MATCH ".$q." ".json_encode($hits)."\n";
        }
        echo 'ROWS '.$conn->query('SELECT COUNT(*) FROM cms_news')->fetch_row()[0]."\n";
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e)."\n";
}
