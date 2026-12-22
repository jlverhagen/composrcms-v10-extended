<?php
// Run with the approved export TAR and catalogue.json. No installation or database access.
if (PHP_SAPI !== 'cli' || $argc !== 3) exit(2);
$base = dirname(__DIR__, 2);
require $base . '/sources/addon_install_policy.php';
require $base . '/sources_custom/extended_addon_install_controller.php';
// The confirmation handoff has already loaded the verifier outside the CMS loader.
require_once $base . '/sources_custom/extended_addon_download.php';
function require_code($name)
{
    global $base;
    require $base . '/sources_custom/' . $name . '.php';
}
$data = json_decode(file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
$entry = array_column($data['addons'], null, 'id')[ExtendedAddonPolicy::PACKAGE];
extended_check_signed_export($entry, $argv[1]);
extended_check_signed_export($entry, $argv[1]);
foreach (['sha256' => str_repeat('0', 64), 'version' => '99.99'] as $field => $value) {
    try {
        extended_check_signed_export([$field => $value] + $entry, $argv[1]);
    } catch (RuntimeException $error) {
        continue;
    }
    throw new RuntimeException('Accepted incorrect ' . $field);
}
echo PHP_VERSION . " confirmation and rejection checks passed\n";
