<?php
/** CLI only. Synthetic files, fresh ephemeral signer, no CMS database or network. */
if (PHP_SAPI !== 'cli') {
    exit(2);
}
error_reporting(E_ALL);
set_error_handler(static function ($level, $message) {
    if (error_reporting() & $level) {
        throw new ErrorException($message);
    }
    return false;
});
$root = dirname(__DIR__, 3);
$tmp = sys_get_temp_dir() . '/health161-' . bin2hex(random_bytes(8));
mkdir($tmp, 0700);
mkdir($tmp . '/safe_mode_temp', 0700);
mkdir($tmp . '/data_custom', 0700);
register_shutdown_function(static function () use ($tmp) {
    foreach (array('/safe_mode_temp', '/data_custom', '') as $sub) {
        foreach (glob($tmp . $sub . '/*') as $file) {
            unlink($file);
        }
        rmdir($tmp . $sub);
    }
});
function get_file_base() { return $GLOBALS['root']; }
function get_custom_file_base() { return $GLOBALS['tmp']; }
function get_member() { return 1; }
function has_actual_page_access($member, $page, $zone) {
    check161($page === 'admin_health_check' && $zone === 'adminzone', 'permission target');
    return false;
}
function require_code($name, $optional = false) {}
function require_lang($name) {}
function brand_name() { return 'Composr'; }
function get_option($key) { return '30'; }
function display_time_period($seconds) { return strval($seconds); }
function extended_distribution_version() { return $GLOBALS['installed']; }
function cache_and_carry($func, $args, $minutes) {
    check161($minutes === 15 && $func === 'http_download_file', 'dashboard request contract');
    $GLOBALS['cache'] = get_custom_file_base() . '/safe_mode_temp/' . md5(serialize($args)) . '.bin';
    return array($GLOBALS['feed']);
}
$checks = 0;
function check161($ok, $label) {
    if (!$ok) {
        throw new RuntimeException($label);
    }
    ++$GLOBALS['checks'];
}
foreach (array('sources/version2', 'sources_custom/health_check', 'sources_custom/extended_addon_browser',
    'sources_custom/extended_addon_download', 'sources_custom/hooks/systems/health_checks/upkeep',
    'sources_custom/hooks/systems/health_checks/network', 'sources_custom/hooks/systems/health_checks/email',
    'sources_custom/hooks/systems/health_checks/security', 'sources_custom/hooks/systems/health_checks/security_ssl') as $file) {
    require $root . '/' . $file . '.php';
}
init__health_check();
function section161($name) {
    $hook = new Hook_health_check_upkeep();
    return $hook->run(array('Upkeep \\ ' . $name), CHECK_CONTEXT__LIVE_SITE, true, true)[1][$name];
}
function result161($name, $status, $text) {
    $rows = section161($name);
    check161($rows[0][0] === $status && str_contains($rows[0][1], $text), $name . ' ' . $text);
    check161(!str_contains(json_encode($rows), 'PRIVATE161'), 'redacted');
}
ob_start();
health_check_script();
check161(ob_get_clean() === "Access denied.\n" && http_response_code() === 403, 'guest response');
$FORUM_DRIVER = new class {
    public function get_super_admin_groups() { return array(1); }
    public function member_group_query($groups) { return array(time(), time() - 4000000, null); }
    public function mrow_lastvisit($row) { return $row; }
};
check161(array_column(section161('Admin account staleness'), 0) === array('PASS','FAIL','MANUAL'), 'report only even in repair mode');
foreach (array(
    array(new Hook_health_check_email(), 'E-mail', 'E-mail operation (slow)', 'SKIP'),
    array(new Hook_health_check_email(), 'E-mail', 'SMTP blacklisting', 'MANUAL'),
    array(new Hook_health_check_security(), 'Security', 'Malware', 'SKIP'),
    array(new Hook_health_check_security_ssl(), 'SSL', 'SSL correctness', 'MANUAL'),
) as [$obj, $category, $section, $expected]) {
    $rows = $obj->run(array($category . ' \\ ' . $section), CHECK_CONTEXT__LIVE_SITE, true, true);
    check161($rows[1][$section][0][0] === $expected, $section . ' offline');
}
$network = (new Hook_health_check_network())->run(null, CHECK_CONTEXT__LIVE_SITE)[1];
check161(count($network) === 4, 'retained network selections');
foreach ($network as $rows) {
    check161($rows[0][0] === 'SKIP', 'no automatic traffic');
}
$installed = '2026.12.1';
function release161($v) {
    return json_encode(array(array('draft' => false, 'tag_name' => $v, 'assets' => array(
        array('name' => 'composr_upgrader-' . $v . '.cms', 'state' => 'uploaded'),
        array('name' => 'SHA256SUMS', 'state' => 'uploaded')))));
}
$feed = release161('2026.12.2');
check161(get_extended_release_update()['version'] === '2026.12.2', 'dashboard update');
$name = 'Composr version';
result161($name, 'SKIP', 'no usable');
check161(!file_exists($cache), 'cache miss remains read only');
foreach (array(array($feed, 'FAIL', '2026.12.2'), array(release161($installed), 'PASS', 'no newer'),
    array('[]','SKIP','no usable'), array('bad','SKIP','no usable'),
    array(release161('2026.12.2-alpha.1'),'SKIP','no usable')) as [$body,$status,$text]) {
    file_put_contents($cache, serialize(array($body)));
    result161($name, $status, $text);
}
$installed = '2026.12.1-alpha.38';
result161($name, 'FAIL', 'prerelease');
touch($cache, time() - 901);
clearstatcache();
result161($name, 'SKIP', 'no usable');
$installed = '10.0.52-ext.0-dev';
result161($name, 'SKIP', 'Unknown');
define('EXTENDED_REMOTE_ADDON_DOWNLOADS', true);
check161(array_unique(array_column(section161('Extended updater'), 0)) === array('PASS'), 'updater prerequisites');
touch($tmp . '/data_custom/upgrader.tmp');
check161(in_array('MANUAL', array_column(section161('Extended updater'), 0), true), 'staged');
check161(is_file($tmp . '/data_custom/upgrader.tmp'), 'staging preserved');
$name = 'Signed addon catalogues';
result161($name, 'SKIP', 'No local');
define('EXTENDED_BROWSER_CONFIG_PATH', $tmp . '/config');
define('EXTENDED_CATALOGUE_HIGH_WATER_PATH', $tmp . '/record');
$pair = sodium_crypto_sign_keypair();
$id = 'private161';
$keys = array('PRIVATE161' => base64_encode(sodium_crypto_sign_publickey($pair)));
$source = array('id'=>$id, 'enabled'=>true, 'manifest_path'=>$tmp.'/manifest', 'signature_path'=>$tmp.'/sig',
    'trusted_keys'=>$keys, 'allowed_key_ids'=>array('PRIVATE161'));
foreach (array('valid','disabled','missing','signature','expired','rollback','key','identity','unsupported') as $case) {
    $entry = $source;
    if ($case === 'disabled') $entry['enabled'] = false;
    if ($case === 'key') $entry['trusted_keys'] = array();
    if ($case === 'unsupported') $entry['manifest_path'] = 'https://example.invalid/PRIVATE161';
    if ($case === 'missing') $entry['manifest_path'] .= '-missing';
    file_put_contents(EXTENDED_BROWSER_CONFIG_PATH, json_encode(array('schema_version'=>1,'sources'=>array($entry))));
    $issued = time() - 120;
    $bytes = json_encode(array('schema_version'=>1,'source_id'=>$case === 'identity' ? 'other' : $id,
        'issued_at'=>$issued,'expires_at'=>time()+($case === 'expired' ? -1 : 3600),'addons'=>array()));
    file_put_contents($tmp.'/manifest', $bytes);
    $signature = sodium_crypto_sign_detached($case === 'signature' ? 'different' : $bytes, sodium_crypto_sign_secretkey($pair));
    file_put_contents($tmp.'/sig', json_encode(array('algorithm'=>'Ed25519','key_id'=>'PRIVATE161','signature'=>base64_encode($signature))));
    $record = json_encode(array('version'=>1,'sources'=>array($id=>array(
        'issued_at'=>$issued+($case === 'rollback' ? 1 : 0),'sha256'=>hash('sha256',$bytes)))));
    file_put_contents(EXTENDED_CATALOGUE_HIGH_WATER_PATH, $record);
    $text = array('valid'=>'verified','disabled'=>'No enabled','missing'=>'snapshot unavailable',
        'signature'=>'invalid signature','expired'=>'expired','rollback'=>'rollback','key'=>'key',
        'identity'=>'source identity','unsupported'=>'unsupported')[$case];
    result161($name, $case === 'valid' ? 'PASS' : ($case === 'disabled' ? 'SKIP' : 'FAIL'), $text);
    check161(file_get_contents(EXTENDED_CATALOGUE_HIGH_WATER_PATH) === $record, 'approval unchanged');
}
echo PHP_VERSION . ' ' . $checks . " checks passed\n";
