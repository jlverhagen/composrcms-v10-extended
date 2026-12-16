<?php
// Run against public downloads held in private directories named for each source.
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) { throw new ErrorException($s,0,$n,$f,$l); });
require $argv[1].'/sources_custom/extended_addon_browser.php';
$key='techie75-addon-catalogue-2026';
$base=realpath($argv[2]);
$catalogue=json_decode(file_get_contents($base.'/hub/catalogue.json'),true,512,JSON_THROW_ON_ERROR);
$load=static fn($s,$now=null)=>extended_browser_load(['schema_version'=>1,'sources'=>[$s]],$now);
foreach (['extended-github-pilot','extended-mirror-pilot','extended-hub'] as $id) {
    $dir=$base.'/'.$id;
    $source=['id'=>$id,'enabled'=>true,'manifest_path'=>$dir.'/catalogue.json',
        'signature_path'=>$dir.'/catalogue.sig.json','allowed_key_ids'=>[$key],
        'trusted_keys'=>[$key=>'Y92rgEk+hRWeOknXFgl06tzJ7iEkyAwPqylcsj25t6Q=']];
    $feed=$load($source);
    if (count($feed['addons'])!==101 || count($catalogue['addons'])!==101) throw new RuntimeException($id);
    foreach ($catalogue['addons'] as $row) {
        $entry=$feed['addons'][$id.':'.$row['id']];
        $url=$row['download_url'];
        if ($id==='extended-mirror-pilot') {
            $url=str_replace('https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/download/',
                'https://composr.duckdns.org/extended-mirror/addons/reviewed/',$url);
        }
        if ($entry['sha256']!==$row['sha256'] || $entry['download_url']!==$url) throw new RuntimeException($row['id']);
    }
    $expires=json_decode(file_get_contents($source['manifest_path']),true,512,JSON_THROW_ON_ERROR)['expires_at'];
    foreach ([$load(array_replace($source,['allowed_key_ids'=>[]])), $load($source,$expires),
              $load(array_replace($source,['manifest_path'=>$dir.'/changed.json'])),
              $load(array_replace($source,['id'=>'other']))] as $bad) {
        if ($bad['addons'] || $bad['sources'][0]['status']!=='unavailable') throw new RuntimeException('trust rejection');
    }
    echo PHP_VERSION.' '.$id." 101 verified, 4 rejected\n";
}
