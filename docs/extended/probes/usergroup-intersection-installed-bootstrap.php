<?php
$dir=dirname(__DIR__);
if(PHP_SAPI!=='fpm-fcgi'||ini_get('mysqli.default_socket')!==$dir.'/db.sock'||ini_get('sendmail_path')!=='/bin/false')exit('isolation');
$test=new mysqli('localhost','composr','','w15intersection');
if($test->query('SELECT @@datadir,@@skip_networking')->fetch_row()!==[$dir.'/db/','1'])exit('db');
$test->close();
chdir(__DIR__);
$FILE_BASE=__DIR__;
$RELATIVE_PATH='';
$EXTERNAL_CALL=true;
require __DIR__.'/sources/global.php';
ob_start();
echo 'W15 '.PHP_VERSION.' '.get_option('site_closed').' '.intval(addon_installed('usergroup_intersection'))."\n";
if($_SERVER['W15_PHASE']==='install'&&!addon_installed('usergroup_intersection')&&get_option('site_closed')==='1'){
 require_code('files');require_code('files2');require_code('abstract_file_manager');
 require_code('addons');
 require_code('addons2');
 require_lang('addons');
 install_addon('usergroup_intersection-10.x.tar');
 echo "installed\n";
}
if($_SERVER['W15_PHASE']==='test')require $dir.'/test.php';
