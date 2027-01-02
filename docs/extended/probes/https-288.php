<?php
/** Only executed inside the isolated copy made by https-288.py. */
if (PHP_SAPI !== 'cli' || !is_file(__DIR__.'/test-port')) exit(2);
require __DIR__.'/extended_github_cache.php';
umask(0077);
$pin = json_decode(file_get_contents(__DIR__.'/pin.json'), true, 8, JSON_THROW_ON_ERROR);
$dir = __DIR__.'/php-'.PHP_VERSION;
if (!mkdir($dir, 0700)) exit(2);
$record = $dir.'/approval';
file_put_contents($record, '{"version":1,"sources":{}}');
$now = time();
$cache = new ExtendedGithubCache($record, ['fixture'=>$pin['public_key']], ['fixture'],
    static function () use (&$now) { return $now; });
function check_tls288($ok, $case) {
    if (!$ok) throw new LogicException($case);
}
function mode_tls288($mode) {
    file_put_contents(__DIR__.'/mode', $mode);
}
function reject_tls288($fn, $case) {
    try {
        $fn();
    } catch (RuntimeException $e) {
        check_tls288(str_contains($e->getMessage(), $case), $e->getMessage());
        return;
    }
    throw new LogicException('Unexpected acceptance: '.$case);
}
mode_tls288('normal');
check_tls288($cache->refresh() === 'verified', 'cold fetch');
$entry = ['source_id'=>'extended-hub'] + $cache->catalogue()['addons'][0];
$now += 300;
check_tls288($cache->refresh() === 'verified', 'conditional fetch');
$mirror = 'https://mirror.example.test/archives';
$direct = $cache->download($entry);
check_tls288($direct['url'] === $entry['download_url'], 'direct');
mode_tls288('rate');
$now += 300;
check_tls288($cache->refresh() === 'offline', 'rate limit');
mode_tls288('unavailable');
check_tls288($cache->refresh() === 'offline', 'outage');
$copy = $cache->download($entry, $mirror, 'failover');
check_tls288(str_starts_with($copy['url'], $mirror.'/') &&
    hash_file('sha256', $copy['path']) === $entry['sha256'], 'replica');
mode_tls288('corrupt');
reject_tls288(fn() => $cache->download($entry, $mirror, 'failover'), 'checksum mismatch');
mode_tls288('redirect');
reject_tls288(fn() => extended_transport_fetch($entry['download_url'], $dir, 2097152, true), 'Unexpected GitHub');
mode_tls288('normal');
reject_tls288(fn() => extended_transport_fetch('https://wrong.example.test/check', $dir), 'HTTPS retrieval failed');
echo 'PASS HTTPS ', PHP_VERSION, " conditional, direct, failover, corruption, redirect and TLS identity\n";
