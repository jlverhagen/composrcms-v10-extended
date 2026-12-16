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
$work='replay'.PHP_MINOR_VERSION;
mkdir($work,0700);
$expected=['tickets'=>'sources/tickets.php','recommend'=>'pages/modules/recommend.php','failover'=>'data/failover_script.php','installer'=>'themes/default/templates/INSTALLER_STEP_2.tpl','supermember_directory'=>'collaboration/pages/modules/supermembers.php'];
$checked=0;
foreach (glob('originals/*.tar') as $src) {
    $name=basename($src,'.tar');
    $reg='sources/hooks/systems/addon_registry/'.$name.'.php';
    if (!is_file($argv[1].'/'.$reg)) continue;
    require_once $argv[1].'/'.$reg;
    $class='Hook_addon_registry_'.$name;
    $files=(new $class())->get_file_list();
    $path=getcwd().'/'.$work.'/'.$name.'.tar';
    copy($src,$path);
    $digest=hash_file('sha256',$path);
    foreach ([true,false,false] as $i=>$dry) {
        $planned=[];
        ob_start();
        upgrade_retained_addon($u,$path,$reg,$files,$manifest,$dry);
        ob_end_clean();
        if ($planned!==(isset($expected[$name]) && $i<2 ? [$expected[$name]] : [])) throw new RuntimeException('Unexpected plan '.$name.' '.count($planned));
        if (($dry||!isset($expected[$name])) && $digest!==hash_file('sha256',$path)) throw new RuntimeException('Unexpected write');
    }
    if (isset($expected[$name]) && hash_file('sha256',$path.'.'.$digest.'.bak')!==$digest) throw new RuntimeException('Invalid backup');
    $checked++;
}
tar_close($u);
echo PHP_VERSION.' checked '.$checked.' rollback copies '.count(glob($work.'/*.bak')).PHP_EOL;
