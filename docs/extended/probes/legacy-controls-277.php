<?php
// Offline only. Work on private copies. Never point this at a running installation.
if (PHP_SAPI !== 'cli' || $argc !== 2 || !is_file('originals/files.bin')) exit(2);
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) { throw new ErrorException($s,0,$n,$f,$l); });
function mixed() { return null; }
function sync_file($path) {}
function fix_permissions($path) {}
function get_file_base() { return $GLOBALS['argv'][1]; }
function escape_html($s) { return $s; }
function do_lang($k,$v) { $GLOBALS['planned'][]=$v; return ''; }
function intelligent_write_error($path) { throw new RuntimeException('Unexpected write failure'); }
require $argv[1].'/sources/tar.php';
require 'candidate.php';
$u=tar_open('upgrade.tar','rb');
$manifest=unserialize(file_get_contents('originals/files.bin'),['allowed_classes'=>false]);
foreach(glob("control-*.tar") as $file) {
    $name=explode("-",basename($file,".tar"))[2];
    $reg="sources/hooks/systems/addon_registry/".$name.".php";
    require_once $argv[1]."/".$reg;
    $class="Hook_addon_registry_".$name;
    $digest=hash_file("sha256",$file);
    $planned=[];
    upgrade_retained_addon($u,realpath($file),$reg,(new $class())->get_file_list(),$manifest,false);
    if ($planned || hash_file("sha256",$file)!==$digest || glob($file.".*.bak")) throw new RuntimeException("control ".$file);
}
echo count(glob("control-*.tar"))." preservation cases ".PHP_VERSION." passed\n";
tar_close($u);
