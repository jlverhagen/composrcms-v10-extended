<?php
/** Direct unchanged registry plus native image header reads; no CMS bootstrap. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $images = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($value, $message) { ++$GLOBALS['checks']; if (!$value) { throw new RuntimeException($message); } }
function cms_version_number() { return 10.0; }
require $root . '/sources_custom/hooks/systems/addon_registry/psds.php';
$r = new Hook_addon_registry_psds(); $files = $r->get_file_list();
ck(count($files) === 16 && count(array_unique($files)) === 16, '16 distinct payloads');
ck($r->get_version() === 10.0 && $r->get_category() === 'Graphical', 'version/category');
ck($r->get_author() === 'Allen Ellis' && $r->get_licence() === 'Licensed on the same terms as Composr', 'author/licence metadata');
ck($r->get_description() !== '' && $r->get_default_icon() !== '', 'description/icon metadata');
ck($r->get_dependencies() === array('requires' => array(), 'recommends' => array(), 'conflicts_with' => array()), 'no dependencies');
ck($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array(), 'no writable payloads');
ck($r->get_copyright_attribution() === array() && $r->get_applicable_tutorials() === array(), 'metadata lists');
foreach ($files as $file) {
    ck(is_file($root . '/' . $file) && !is_link($root . '/' . $file), 'regular payload: ' . $file);
    if (substr($file, -4) === '.php') { continue; }
    $size = getimagesize($root . '/' . $file);
    ck(is_array($size) && $size[0] > 0 && $size[1] > 0, 'native image dimensions: ' . $file);
    $extension = pathinfo($file, PATHINFO_EXTENSION);
    $type = array('png' => IMAGETYPE_PNG, 'gif' => IMAGETYPE_GIF, 'psd' => IMAGETYPE_PSD);
    ck(isset($type[$extension]) && $size[2] === $type[$extension], 'native image type');
    $images[] = array('path' => $file, 'width' => $size[0], 'height' => $size[1], 'type' => $size[2], 'sha256' => hash_file('sha256', $root . '/' . $file));
}
ck(count($images) === 15, '15 graphic payloads');
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'payloads' => count($files), 'native_image_headers' => count($images), 'images' => $images, 'diagnostics' => array(), 'limits' => 'Actual unchanged registry with cms_version_number fixture and native getimagesize/hash_file/file reads. Image headers only in PHP; Pillow decoding is separately reported. No CMS addon installation/loader/FPM/browser/Photoshop layer editing, visual appearance, text accuracy or security acceptance.')) . "\n";
