<?php
/** Run the offline regression suite first and reuse its synthetic keys and archive. */
require __DIR__ . '/addon-authority-288.php';
require_once dirname(__DIR__, 3) . '/sources_custom/extended_github_cache.php';
$checks = 0;
$record = $root . '/github.json';
file_put_contents($record, '{"version":1,"sources":{}}');
$time = $now;
$cache = new ExtendedGithubCache($record, $keys, $allowed, static function () use (&$time) { return $time; });
$catalogue['issued_at'] = $now - 1;
$catalogue['expires_at'] = $now + 200000;
$raw = json_encode($catalogue);
$sums = $entry['sha256'] . '  ' . substr($suffix, 1) . "\n";
$data = ['addons.json'=>$raw, 'addons.sig.json'=>$sign($raw), 'SHA256SUMS'=>$sums];
$requests = [];
$get = static function ($url, $etag, $cap) use (&$requests, &$data, $tag) {
    $name = basename($url);
    $expected = 'https://raw.githubusercontent.com/jlverhagen/composrcms-v10-extended-hub/main/hub/manifests/'
        . ($name === 'SHA256SUMS' ? 'releases/'.$tag.'/' : '') . $name;
    if ($url !== $expected) throw new LogicException('Noncanonical metadata URL');
    $requests[] = [$name, $etag];
    $current = '"' . hash('sha256', $data[$name]) . '"';
    return $etag === $current ? ['status'=>304] : ['status'=>200,'etag'=>$current,'bytes'=>$data[$name]];
};
$down = fn() => ['status'=>503];
$limited = fn() => ['status'=>429];
reject288(fn() => $cache->refresh($down), 'cold outage');
reject288(fn() => $cache->refresh(fn() => ['status'=>304]), 'cold 304');
expect288($cache->refresh($get) === 'verified' && count($requests) === 3, 'initial refresh');
expect288($cache->refresh($get) === 'fresh' && count($requests) === 3, 'TTL');
$time += 300;
expect288($cache->refresh($get) === 'verified' && count(array_filter(array_column($requests, 1))) === 3, 'three validators');
$checked = $time;
$time += 300;
expect288($cache->refresh($limited) === 'offline', 'rate limit');
expect288($cache->refresh($down) === 'offline', 'outage');
reject288(fn() => $cache->refresh(fn() => ['status'=>403]), 'unexpected status');
expect288(!extended_transport_etag("\"x\"\r\nX: bad"), 'unsafe ETag');
$data['SHA256SUMS'] .= 'x';
reject288(fn() => $cache->refresh($get), 'checksum changed');
$data['SHA256SUMS'] = $sums;
$data['addons.json'] .= ' ';
reject288(fn() => $cache->refresh($get), 'signature failure');
$older = json_encode(['issued_at'=>$now-5] + $catalogue);
$data['addons.json'] = $older;
$data['addons.sig.json'] = $sign($older);
reject288(fn() => $cache->refresh($get), 'rollback');
$data['addons.json'] = $raw;
$data['addons.sig.json'] = $sign($raw);
expect288($cache->catalogue() === $catalogue, 'last good preserved');
$urls = [];
$fetch = static function ($url) use (&$urls, $root, $tar) {
    $urls[] = $url;
    $path = tempnam($root, 'archive');
    copy($tar, $path);
    return $path;
};
$fallback = static function ($url) use ($base, $fetch, &$urls) {
    if (str_starts_with($url, $base.'/')) {
        $urls[] = $url;
        throw new RuntimeException('unavailable');
    }
    return $fetch($url);
};
expect288($cache->download($copy, $mirror, 'github', $fetch)['url'] === $base.$suffix, 'default GitHub');
$urls = [];
expect288($cache->download($direct, $mirror, 'failover', $fallback)['url'] === $mirror.$suffix
    && $urls === [$base.$suffix, $mirror.$suffix], 'ordered failover');
expect288($cache->download($direct, $mirror, 'balanced', $fallback)['url'] === $mirror.$suffix, 'balanced fallback');
reject288(fn() => $cache->download($direct, $mirror, 'failover', fn() => throw new RuntimeException()), 'both unavailable');
reject288(fn() => $cache->download(['version'=>'10.00'] + $copy, $mirror, 'failover', $fetch), 'stale selection');
reject288(fn() => $cache->download($direct, $mirror, 'failover', function ($url) use ($fallback) {
    $path = $fallback($url);
    file_put_contents($path, tar288('10.00'));
    return $path;
}), 'wrong archive from mirror');
$time = $checked + 86399;
expect288($cache->refresh($limited) === 'offline', 'last offline second');
$slow = function ($url) use (&$time, $fetch) {
    ++$time;
    return $fetch($url);
};
reject288(fn() => $cache->download($direct, null, 'github', $slow), 'offline expiry in flight');
reject288(fn() => $cache->refresh($limited), 'exact offline expiry');
reject288(fn() => $cache->refresh(fn() => ['status'=>304]), 'expired validator');
expect288($cache->refresh($get) === 'verified', 'online recovery');
$file = $record . '.github';
$bad = json_decode(file_get_contents($file), true);
$bad['files']['releases/'.$tag.'/SHA256SUMS']['bytes'] = 'tampered';
file_put_contents($file, json_encode($bad));
reject288(fn() => $cache->refresh($down), 'corrupt offline');
reject288(fn() => $cache->refresh(fn() => ['status'=>304]), 'corrupt 304');
expect288($cache->refresh($get) === 'verified', 'repair');
$time = $catalogue['expires_at'] - 1;
expect288($cache->refresh($get) === 'verified', 'near expiry');
reject288(fn() => $cache->download($direct, null, 'github', $slow), 'signed expiry in flight');
reject288(fn() => $cache->refresh($get), 'expired pair');
echo 'PASS GitHub ', PHP_VERSION, ' ', $checks, " checks\n";
