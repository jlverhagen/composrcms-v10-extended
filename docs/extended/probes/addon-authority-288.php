<?php
/** Synthetic CLI fixture. Use an empty private parent directory. No downloads or installs. */
if (PHP_SAPI !== 'cli' || $argc !== 2) {
    exit(2);
}
require dirname(__DIR__, 3) . '/sources_custom/extended_addon_authority.php';
require_once dirname(__DIR__, 3) . '/sources_custom/extended_registry_trust.php';
umask(0077);
$root = realpath($argv[1]);
if (!$root || !mkdir($root .= '/probe-' . bin2hex(random_bytes(6)), 0700)) {
    throw new RuntimeException('Cannot create private fixture');
}
$checks = 0;
function expect288($ok, $label)
{
    if (!$ok) throw new LogicException($label);
    ++$GLOBALS['checks'];
}
function reject288($fn, $label)
{
    try {
        $fn();
    } catch (RuntimeException $e) {
        expect288(true, $label);
        return;
    }
    throw new LogicException($label);
}
function tar288($version)
{
    $info = "name=\"fixture\"\nversion=\"$version\"\n";
    $header = str_pad('addon.inf', 512, "\0");
    $header = substr_replace($header, sprintf("%011o\0", strlen($info)), 124, 12);
    $header = substr_replace($header, '        0', 148, 9);
    $sum = array_sum(unpack('C*', $header));
    return substr_replace($header, sprintf("%06o\0 ", $sum), 148, 8) . str_pad($info, 1536, "\0");
}
$now = 1800000000;
$record = $root . '/approval.json';
file_put_contents($record, '{"version":1,"sources":{}}');
$pair = sodium_crypto_sign_keypair();
$keys = ['fixture' => base64_encode(sodium_crypto_sign_publickey($pair))];
$allowed = ['fixture'];
$sign = static function ($raw) use ($pair) {
    return json_encode(['algorithm'=>'Ed25519', 'key_id'=>'fixture',
        'signature'=>base64_encode(sodium_crypto_sign_detached($raw, sodium_crypto_sign_secretkey($pair)))], JSON_THROW_ON_ERROR);
};
$base = 'https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/download';
$mirror = 'https://mirror.example.test/addons';
$tag = 'addons-2027.01.1-alpha.1';
$suffix = '/'.$tag.'/fixture-10.x.tar';
$tar = $root . '/test.tar';
file_put_contents($tar, tar288('10.01'));
$entry = ['id'=>'fixture','version'=>'10.01','name'=>'Synthetic','license'=>'Test','download_url'=>$base.$suffix,
    'sha256'=>hash_file('sha256', $tar),'cms_compatibility'=>['major'=>10,'minimum'=>'10.0.52'],'php_compatibility'=>['minimum'=>'8.2']];
$catalogue = ['source_id'=>'extended-hub','schema_version'=>1,'issued_at'=>$now-10,'expires_at'=>$now+60,'addons'=>[$entry]];
$stage = static function ($data) use ($root, $sign, $record, $keys, $allowed, $now) {
    $raw = json_encode($data, JSON_THROW_ON_ERROR);
    $sig = $sign($raw);
    $dir = $root.'/extended-hub-'.hash('sha256', $raw);
    mkdir($dir, 0700);
    file_put_contents($dir.'/catalogue.json', $raw);
    file_put_contents($dir.'/catalogue.sig.json', $sig);
    extended_approve_catalogue_high_water($record, 'extended-hub', $raw, $sig, $keys, $allowed, $now);
    return $dir;
};
$check = static fn($selected, $time = null) => extended_authority_preflight($tar, $selected, $record, $keys, $allowed, $mirror, $time ?? $now);
$direct = ['source_id'=>'extended-hub'] + $entry;
$pilot = ['source_id'=>'extended-github-pilot'] + $entry;
$copy = ['source_id'=>'extended-mirror-pilot','download_url'=>$mirror.$suffix] + $entry;
reject288(fn() => $check($copy), 'mirror alone');
$dir = $stage($catalogue);
foreach ([$direct,$pilot,$copy] as $source) {
    $result = $check($source);
    expect288($result['release'] === $tag && $result['entry'] === $entry, 'canonical result');
}
foreach (['id'=>'different','version'=>'10','sha256'=>str_repeat('0',64),'source_id'=>'unknown'] as $field=>$value) {
    reject288(fn() => $check([$field=>$value]+$copy), $field);
}
foreach ([$base.$suffix,$mirror.$suffix.'?v=1',$mirror.'/old/fixture-10.x.tar',$mirror.$suffix.'.bak','https://other.example.test'.$suffix] as $url) {
    reject288(fn() => $check(['download_url'=>$url]+$copy), 'mirror path');
}
reject288(fn() => $check($direct, $now+60), 'expiry boundary');
reject288(fn() => extended_authority_match($copy, $record, $keys, [], $mirror, $now), 'unapproved key');
reject288(fn() => extended_authority_match($copy, $record, $keys, $allowed, null, $now), 'mirror disabled');
file_put_contents($tar, tar288('10.02'));
reject288(fn() => $check($copy), 'changed archive');
reject288(fn() => $check(['sha256'=>hash_file('sha256',$tar)]+$copy), 'mirror supplied its own matching digest');
$changed = $catalogue;
$changed['addons'][0]['sha256'] = hash_file('sha256',$tar);
reject288(fn() => $stage($changed), 'same-time replacement');
$changed['issued_at']--;
reject288(fn() => $stage($changed), 'rollback');
$changed['issued_at'] = $now;
$dir = $stage($changed);
$wrong = ['sha256'=>hash_file('sha256',$tar)]+$direct;
reject288(fn() => $check($wrong), 'wrong version in signed archive');
file_put_contents($dir.'/catalogue.json', ' ', FILE_APPEND);
reject288(fn() => extended_authority_snapshot('extended-hub', $record, $keys, $allowed, $now), 'modified cached manifest');
file_put_contents($tar, tar288('10.01'));
$bad = $catalogue;
$bad['issued_at'] = $now + 1;
$bad['addons'][0]['download_url'] = $mirror.$suffix;
$stage($bad);
reject288(fn() => $check($copy), 'non-GitHub canonical origin');
$bad = $catalogue;
$bad['issued_at'] = $now + 2;
$bad['addons'][0]['download_url'] = $base.'/'.$tag.'/other-10.x.tar';
$stage($bad);
reject288(fn() => $check($copy), 'canonical filename');
$bad = $catalogue;
$bad['issued_at'] = $now + 3;
$bad['addons'][] = ['id'=>'other','download_url'=>$base.'/addons-2027.01.1-alpha.2/other-10.x.tar'] + $entry;
$stage($bad);
reject288(fn() => $check($direct), 'mixed releases');
$catalogue['issued_at'] = $now + 4;
$stage($catalogue);
expect288($check($copy)['entry'] === $entry, 'recovery after valid renewal');
echo 'PASS ', PHP_VERSION, ' ', $checks, " checks\n";
