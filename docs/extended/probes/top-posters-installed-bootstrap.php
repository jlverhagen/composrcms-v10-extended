<?php
$dir=dirname(__DIR__);
if(PHP_SAPI!=='fpm-fcgi'||ini_get('mysqli.default_socket')!==$dir.'/db.sock'||ini_get('sendmail_path')!=='/bin/false')exit('isolation');
$test=new mysqli('localhost','composr','','w15posters');
if($test->query('SELECT @@datadir,@@skip_networking')->fetch_row()!==[$dir.'/db/','1'])exit('db');
$test->close();
chdir(__DIR__);
$FILE_BASE=__DIR__;
$RELATIVE_PATH='';
$EXTERNAL_CALL=true;
require __DIR__.'/sources/global.php';
ob_start();
echo 'W15 '.PHP_VERSION.' '.get_option('site_closed').' '.intval(addon_installed('top_posters'))."\n";
if($_SERVER['W15_PHASE']==='test')require $dir.'/test.php';
