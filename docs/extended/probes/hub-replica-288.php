<?php
/** Interoperate with the isolated Hub Replica fixture. No network or installation. */
if (PHP_SAPI !== 'cli' || $argc !== 2) exit(2);
require_once dirname(__DIR__, 3) . '/sources_custom/extended_github_cache.php';
umask(0077);
$root = realpath($argv[1]);
if (!$root || !is_dir($root . '/current/archives')) throw new RuntimeException('Missing synthetic mirror');
$pin = json_decode(file_get_contents($root . '/fixture-pin.json'), true, 8, JSON_THROW_ON_ERROR);
if ($pin['key_id'] !== 'fixture') throw new RuntimeException('Fixture pin required');
$record = $root . '/record-' . bin2hex(random_bytes(8));
file_put_contents($record, '{"version":1,"sources":{}}');
$cache = new ExtendedGithubCache($record, ['fixture'=>$pin['public_key']], ['fixture']);
$tag = 'addons-2027.01.1-alpha.1';
$get = static function ($url) use ($root, $tag) {
    $base = 'https://raw.githubusercontent.com/jlverhagen/composrcms-v10-extended-hub/main/hub/manifests/';
    $name = match ($url) {
        $base.'addons.json' => 'addons.json',
        $base.'addons.sig.json' => 'addons.sig.json',
        $base.'releases/'.$tag.'/SHA256SUMS' => 'releases/'.$tag.'/SHA256SUMS',
    };
    return ['status'=>200,'bytes'=>file_get_contents($root.'/'.$name)];
};
$cache->refresh($get);
$selection = ['source_id'=>'extended-hub'] + $cache->catalogue()['addons'][0];
$mirror = 'https://mirror.example.test/archives';
$suffix = '/'.$tag.'/fixture-10.x.tar';
foreach (['github','failover'] as $policy) {
    $fetch = static function ($url) use ($selection, $root, $mirror, $suffix, $policy) {
        if ($url === $selection['download_url'] && $policy === 'failover') throw new RuntimeException('Outage');
        $source = match ($url) {
            $selection['download_url'] => $root.'/fixture-10.x.tar',
            $mirror.$suffix => $root.'/current/archives'.$suffix,
        };
        $path = tempnam($root, 'copy-');
        copy($source, $path);
        return $path;
    };
    $result = $cache->download($selection, $mirror, $policy, $fetch);
    if ($result['url'] !== ($policy === 'github' ? $selection['download_url'] : $mirror.$suffix)) {
        throw new LogicException('Incorrect routing');
    }
    echo 'PASS ', PHP_VERSION, ' Hub ', $policy, "\n";
}
