<?php
// Standalone CLI transport or private installed FPM include. Use only the pinned W10 fixture.
function w10_feed($base, $src) {
    require_once $src.'/extended_addon_browser.php';
    $key = 'techie75-addon-catalogue-2026';
    $source = ['id'=>'extended-hub', 'enabled'=>true, 'manifest_path'=>$base.'/addons.json',
        'signature_path'=>$base.'/addons.sig.json', 'trusted_keys'=>[$key=>'Y92rgEk+hRWeOknXFgl06tzJ7iEkyAwPqylcsj25t6Q='],
        'allowed_key_ids'=>[$key]];
    $browse = static fn($s, $now=null) => extended_browser_load(['schema_version'=>1,'sources'=>[$s]], $now);
    $feed = $browse($source);
    $entry = $feed['addons']['extended-hub:geshi'] ?? [];
    if (count($feed['addons']) !== 104 || !str_contains(extended_browser_render_html($feed), 'GeSHi') ||
        ($entry['sha256'] ?? '') !== 'c3244977a28968fccad2cdce16ec97b57fc45c1a11fe1e81f8566cf55574f25d') throw new RuntimeException('signed feed');
    foreach ([$browse(array_replace($source,['allowed_key_ids'=>[]])), $browse($source,1797826892),
        $browse(array_replace($source,['manifest_path'=>$base.'/changed.json'])),
        $browse(array_replace($source,['id'=>'other']))] as $bad) {
        if ($bad['addons'] || $bad['sources'][0]['status'] !== 'unavailable') throw new RuntimeException('trust rejection');
    }
    return $entry;
}
if (PHP_SAPI === 'cli') {
    error_reporting(E_ALL);
    set_error_handler(static function ($n,$s,$f,$l) {
        if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l);
        return false;
    });
    require_once $argv[1].'/extended_addon_download.php';
    $entry = w10_feed(__DIR__, $argv[1]);
    $dest = __DIR__.'/'.PHP_MINOR_VERSION.'.tar';
    if (file_exists($dest)) exit(2);
    $download = extended_fetch_verified_addon($entry, __DIR__);
    if (!chmod($download['path'],0400) || !rename($download['path'],$dest)) exit(3);
    echo PHP_VERSION.' '.hash_file('sha256',$dest)."\n";
}
