<?php
// Offline only. Read verified local candidate archives without executing addon code.
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) { throw new ErrorException($s,0,$n,$f,$l); });
function mixed() { return null; }
$root=realpath($argv[1]);
$dir=realpath($argv[2]);
require $root.'/sources/tar.php';
$catalogue=json_decode(file_get_contents($dir.'/catalogue.json'),true,512,JSON_THROW_ON_ERROR);
$ids=[];
$count=0;
foreach ($catalogue['addons'] as $row) {
    $id=$row['id'];
    if (!preg_match('/^[a-zA-Z0-9_]+$/D',$id) || isset($ids[$id])) throw new RuntimeException('identity');
    $ids[$id]=true;
    $path=$dir.'/'.$id.'-10.x.tar';
    if (hash_file('sha256',$path)!==$row['sha256']) throw new RuntimeException($id.' digest');
    $tar=tar_open($path,'rb');
    $names=[];
    foreach (tar_get_directory($tar) as $member) {
        $name=$member['path'];
        if (isset($names[$name])) throw new RuntimeException($id.' duplicate');
        $names[$name]=true;
        $bytes=tar_get_file($tar,$name)['data'];
        if ($name==='addon.inf') {
            $meta=parse_ini_string($bytes,false,INI_SCANNER_RAW);
            if ($meta['name']!==$id) throw new RuntimeException($id.' metadata');
        } else {
            $file=realpath($root.'/'.$name);
            if (!$file || !str_starts_with($file,$root.'/') || $bytes!==file_get_contents($file)) throw new RuntimeException($id.' '.$name);
            ++$count;
        }
    }
    if (!isset($names['addon.inf'],$names['sources_custom/hooks/systems/addon_registry/'.$id.'.php'])) throw new RuntimeException($id.' registry');
    tar_close($tar);
}
if (count($ids)!==101 || $count!==4689) throw new RuntimeException('inventory');
echo PHP_VERSION.' '.count($ids).' '.$count.PHP_EOL;
