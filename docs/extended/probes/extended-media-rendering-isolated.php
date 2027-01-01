<?php
/** Verify the retained addon and its complete release payload without provider requests. */
if (PHP_SAPI !== 'cli') {
    exit(2);
}
$root = $argv[1] ?? dirname(__DIR__, 3);
error_reporting(E_ALL);
set_error_handler(function ($level, $message, $file, $line) {
    if (error_reporting() & $level) {
        throw new ErrorException($message, 0, $level, $file, $line);
    }
    return false;
});
function cms_version_number() { return 10.0; }
function em_check($ok, $label)
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
    $GLOBALS['checks']++;
}
$checks = 0;
$path = 'sources_custom/hooks/systems/addon_registry/extended_media_rendering.php';
require $root . '/' . $path;
$registry = new Hook_addon_registry_extended_media_rendering();
$expected = ['sources_custom/hooks/systems/addon_registry/extended_media_rendering.php', 'sources_custom/extended_peertube.php', 'sources_custom/hooks/systems/config/peertube_origins.php', 'lang_custom/EN/extended_peertube.ini', 'sources_custom/hooks/systems/media_rendering/peertube.php', 'data_custom/extended_peertube.php', 'data_custom/extended_peertube.js'];
em_check($registry->get_file_list() === $expected, 'PeerTube payload');
foreach ($expected as $file) {
    em_check(is_file($root . '/' . $file), $file);
}
em_check($registry->get_version() === 10.01, 'version');
em_check($registry->get_chmod_array() === array() && $registry->get_chmod_array(true) === array(), 'permissions');
em_check($registry->get_dependencies() === array('requires' => array(), 'recommends' => array(), 'conflicts_with' => array()), 'dependencies');
foreach (array('get_category', 'get_author', 'get_description', 'get_licence', 'get_default_icon') as $method) {
    em_check(is_string($registry->$method()) && $registry->$method() !== '', $method);
}
em_check($registry->get_applicable_tutorials() === array() && $registry->get_copyright_attribution() === array(), 'registry arrays');
em_check(stripos($registry->get_description(), 'CNN') === false, 'description');
foreach (array('sources_custom/hooks/systems/media_rendering/video_cnn.php', 'lang_custom/EN/video_cnn.ini', 'lang_custom/ES/video_cnn.ini', 'themes/default/templates_custom/MEDIA_VIDEO_CNN.tpl') as $old) {
    em_check(!is_file($root . '/' . $old), 'retired source present: ' . $old);
}
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'payload_files' => count($expected), 'diagnostics' => array())) . "\n";
