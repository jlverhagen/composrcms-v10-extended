<?php
/** PHP CLI with pcntl. Reuse the private synthetic key, archive and manifest. */
require __DIR__ . '/github-cache-288.php';
require_once dirname(__DIR__, 3) . '/sources_custom/extended_addon_browser.php';
require_once dirname(__DIR__, 3) . '/sources_custom/extended_addon_install_controller.php';
$checks = 0;
$record = $root . '/independent.json';
file_put_contents($record, '{"version":1,"sources":{}}');
define('EXTENDED_CATALOGUE_HIGH_WATER_PATH', $root . '/approval.json');
define('EXTENDED_GITHUB_AUTHORITY', ['record'=>$record, 'trusted_keys'=>$keys,
    'allowed_key_ids'=>$allowed, 'mirror'=>$mirror, 'policy'=>'failover']);
$cache = new ExtendedGithubCache($record, $keys, $allowed);
$catalogue['issued_at'] = time()-10;
$catalogue['expires_at'] = time()+3600;
$publish = static function () use (&$data, &$catalogue, $sign) {
    $data['addons.json'] = json_encode($catalogue);
    $data['addons.sig.json'] = $sign($data['addons.json']);
};
$publish();
$log = $root.'/requests';
$worker = static function () use ($cache, $get, $log) {
    return $cache->refresh(static function (...$args) use ($get, $log) {
        file_put_contents($log, "get\n", FILE_APPEND | LOCK_EX);
        usleep(20000);
        return $get(...$args);
    });
};
$race = static function () use ($root, $worker, $log) {
    $children = [];
    $start = tempnam($root, 'start');
    $barrier = fopen($start, 'r');
    flock($barrier, LOCK_EX);
    file_put_contents($log, '');
    for ($i=0; $i<8; ++$i) {
        $pid = pcntl_fork();
        if ($pid < 0) throw new RuntimeException('fork failed');
        if (!$pid) {
            fclose($barrier);
            $gate = fopen($start, 'r');
            flock($gate, LOCK_SH);
            exit($worker() === 'verified' ? 10 : 11);
        }
        $children[] = $pid;
    }
    fclose($barrier);
    $results = [];
    foreach ($children as $pid) {
        pcntl_waitpid($pid, $status);
        $results[] = pcntl_wifexited($status) ? pcntl_wexitstatus($status) : -1;
    }
    sort($results);
    expect288($results === [10,11,11,11,11,11,11,11], 'one publisher, seven readers');
    expect288(count(file($log)) === 3, 'one network triplet');
};
$race();
$row = $copy + ['cms_minimum'=>'10.0.52','php_minimum'=>'8.2'];
$review = static fn() => extended_install_binding(extended_install_authority($row), $row, $tar);
$original = $review();
expect288(strlen($original) === 64, 'mirror review');
reject288(fn() => extended_install_authority(['php_minimum'=>'7.0'] + $row), 'changed compatibility');
$guard = $cache->approvalGuard();
$other = fopen($record.'.lock', 'r+');
expect288(!flock($other, LOCK_EX | LOCK_NB), 'approval cannot advance during extraction');
fclose($guard);
expect288(flock($other, LOCK_EX | LOCK_NB), 'released approval lock');
reject288(fn() => $cache->approvalGuard(), 'busy writer blocks install');
fclose($other);
$interrupt = static function () use (&$catalogue, $publish, $record, &$data, $keys, $allowed) {
    ++$catalogue['issued_at'];
    $publish();
    // Durable state after the worker exits between approval and cache rename.
    extended_approve_catalogue_high_water($record, 'extended-hub', $data['addons.json'],
        $data['addons.sig.json'], $keys, $allowed);
};
$interrupt();
reject288($review, 'interrupted approval');
reject288(fn() => $cache->refresh($down), 'no stale offline fallback');
$race();
expect288($review() === $original, 'identical signed renewal');
$catalogue['addons'][0]['license'] = 'Changed';
$interrupt();
$race();
expect288($review() !== $original, 'new metadata requires fresh review');
chmod($record, 0640);
chmod($record.'.github', 0600);
expect288($cache->refresh($down) === 'fresh', 'local read access recovery without network');
clearstatcache();
expect288((fileperms($record.'.github') & 0777) === 0640 && (fileperms($record.'.lock') & 0777) === 0640, 'reader access repaired');
echo 'PASS installer ', PHP_VERSION, ' ', $checks, " checks, 3 races x 8 workers\n";
