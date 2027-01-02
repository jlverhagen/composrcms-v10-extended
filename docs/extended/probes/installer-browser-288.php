<?php
/** Generate a private text-only fixture for a disposable site. Never use live paths. */
if (PHP_SAPI !== 'cli' || $argc !== 2 || !is_dir($argv[1])) exit(2);
require_once dirname(__DIR__, 3) . '/sources_custom/extended_github_cache.php';
umask(0077);
$dir = realpath($argv[1]);
if (!mkdir($dir.'/archives', 0700)) exit(2);
$tar = '';
foreach (['addon.inf'=>"name=\"fixture288\"\nversion=\"10.01\"\nauthor=\"Synthetic\"\norganisation=\"Test\"\ncategory=\"Development\"\ncopyright_attribution=\"Synthetic\"\nlicence=\"Test\"\ndescription=\"Private text only\"\nmin_cms_version=\"10.0.52\"\nfiles[]=\"data_custom/fixture288.txt\"\n",
    'data_custom/fixture288.txt'=>"Private fixture 288\n"] as $name=>$body) {
    $header = str_pad($name, 512, "\0");
    $header = substr_replace($header, "0000644\0", 100, 8);
    $header = substr_replace($header, sprintf("%011o\0", strlen($body)), 124, 12);
    $header = substr_replace($header, '        0', 148, 9);
    $sum = array_sum(unpack('C*', $header));
    $tar .= substr_replace($header, sprintf("%06o\0 ", $sum), 148, 8) . str_pad($body, 512, "\0");
}
$tar .= str_repeat("\0", 1024);
$digest = hash('sha256', $tar);
$archive = $dir.'/archives/'.$digest.'.tar';
file_put_contents($archive, $tar);
chmod($archive, 0400);
$suffix = 'addons-2027.01.1-alpha.1/fixture288-10.x.tar';
$mirror = 'https://mirror.example.test/archives';
$authority = ['record'=>$dir.'/github.json','mirror'=>$mirror,'policy'=>'failover'];
foreach (['extended-mirror-pilot'=>$mirror,'extended-hub'=>'https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/download'] as $id=>$base) {
    $pair = sodium_crypto_sign_keypair();
    $keys = ['fixture'=>base64_encode(sodium_crypto_sign_publickey($pair))];
    $entry = ['id'=>'fixture288','version'=>'10.01','name'=>'Private text fixture','license'=>'Test',
        'download_url'=>$base.'/'.$suffix,'sha256'=>$digest,'cms_compatibility'=>['major'=>10,'minimum'=>'10.0.52'],
        'php_compatibility'=>['minimum'=>'8.2']];
    $raw = json_encode(['source_id'=>$id,'schema_version'=>1,'issued_at'=>time()-10,'expires_at'=>time()+7200,'addons'=>[$entry]]);
    $sig = json_encode(['algorithm'=>'Ed25519','key_id'=>'fixture',
        'signature'=>base64_encode(sodium_crypto_sign_detached($raw, sodium_crypto_sign_secretkey($pair)))]);
    $pins = ['trusted_keys'=>$keys,'allowed_key_ids'=>['fixture']];
    if ($id === 'extended-mirror-pilot') {
        $record = $dir.'/pilot.json';
        file_put_contents($record, '{"version":1,"sources":{}}');
        extended_approve_catalogue_high_water($record, $id, $raw, $sig, $keys, ['fixture']);
        file_put_contents($dir.'/pilot.raw', $raw);
        file_put_contents($dir.'/pilot.sig', $sig);
        $source = $pins + ['id'=>$id,'enabled'=>true,'manifest_path'=>$dir.'/pilot.raw','signature_path'=>$dir.'/pilot.sig'];
        file_put_contents($dir.'/browser.json', json_encode(['schema_version'=>1,'sources'=>[$source]]));
    } else {
        $authority += $pins;
        file_put_contents($authority['record'], '{"version":1,"sources":{}}');
        chmod($authority['record'], 0640);
        $cache = new ExtendedGithubCache($authority['record'], $keys, ['fixture']);
        $cache->refresh(fn($url) => ['status'=>200,'bytes'=>match (basename($url)) {
            'addons.json'=>$raw,'addons.sig.json'=>$sig,'SHA256SUMS'=>$digest.'  '.$suffix."\n",
        }]);
        extended_authority_check_archive($archive, extended_authority_bind($cache->catalogue(), ['source_id'=>$id]+$entry, null));
    }
}
$settings = ['EXTENDED_BROWSER_CONFIG_PATH'=>$dir.'/browser.json','EXTENDED_LOCAL_ADDON_DIRECTORY'=>$dir.'/archives',
    'EXTENDED_CATALOGUE_HIGH_WATER_PATH'=>$record,'EXTENDED_GITHUB_AUTHORITY'=>$authority,'EXTENDED_REMOTE_ADDON_DOWNLOADS'=>false];
$code = "<?php\n";
foreach ($settings as $name=>$value) $code .= 'define('.var_export($name, true).', '.var_export($value, true).");\n";
file_put_contents($dir.'/settings.php', $code);
echo "PASS synthetic fixture\n";
