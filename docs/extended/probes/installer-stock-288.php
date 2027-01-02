<?php
/** Run from a Core checkout using only the generated, private browser fixture. */
if (PHP_SAPI !== 'cli' || $argc !== 2) exit(2);
$root = dirname(__DIR__, 3);
require $argv[1].'/settings.php';
require $root.'/sources/tar.php';
require $root.'/sources/files.php';
require $root.'/sources_custom/extended_addon_confirmation.php';
require $root.'/sources_custom/extended_addon_browser.php';
require $root.'/sources_custom/extended_addon_install_controller.php';
function mixed() { return null; }
function require_code($code) {
    if (!in_array($code, ['tar','character_sets'], true)) throw new LogicException($code);
}
function convert_to_internal_encoding($value) { return $value; }
function check288($condition) {
    if (!$condition) throw new LogicException('Confirmation mismatch');
}
$dir = EXTENDED_LOCAL_ADDON_DIRECTORY;
$row = extended_browser_load(extended_browser_config_from_file(EXTENDED_BROWSER_CONFIG_PATH))['addons']['extended-mirror-pilot:fixture288'];
$tar = $dir.'/'.$row['sha256'].'.tar';
extended_assert_private_addon_archive($tar);
$authority = extended_install_authority($row);
$binding = extended_install_binding($authority, $row, $tar);
$metadata = array_fill_keys(['author','organisation','category','copyright_attribution','licence','description'], '');
extended_check_registration_fields($metadata);
foreach (array_keys($metadata) as $field) {
    $incomplete = $metadata;
    unset($incomplete[$field]);
    try {
        extended_check_registration_fields($incomplete);
        throw new LogicException('Incomplete registration metadata accepted');
    } catch (RuntimeException $error) {
        check288(str_contains($error->getMessage(), $field));
    }
}
$paths = ['data_custom/fixture288.txt'];
foreach ([null, $paths] as $selection) {
    $preview = extended_create_addon_confirmation($dir, 288, $tar, $row['source_id'], $row['id'], $row['sha256'], $binding);
    check288($preview['selectable_paths'] === $paths);
    $confirmed = extended_finish_addon_confirmation($dir, 288, $preview['token'], $selection);
    if ($selection === null) {
        check288($confirmed === null);
    } else {
        $guard = $authority['cache']->approvalGuard();
        check288($confirmed['github_binding'] === extended_install_binding(extended_install_authority($row), $row, $confirmed['archive_path']));
        check288($confirmed['selected_paths'] === $paths);
        fclose($guard);
    }
    check288(!file_exists($dir.'/'.$preview['token']));
}
echo 'PASS stock review, cancellation and confirmation ', PHP_VERSION, "\n";
