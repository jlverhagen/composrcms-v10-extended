<?php
/** Actual registry/Core audio-video render paths, with explicit non-network services. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1] ?? dirname(__DIR__, 3); $checks = 0; $cases = 0;
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $message) { global $checks; ++$checks; if (!$v) { throw new RuntimeException($message); } }
function cms_version_number() { return 10.0; }
function get_member() { return 10; }
function has_privilege($member, $name) { return false; }
function get_option($name) { ck(in_array($name, array('attachment_default_width', 'attachment_default_height')), 'only dimension config'); return $name === 'attachment_default_width' ? '640' : '360'; }
function require_lang($name) { ck($name === 'comcode', 'media language'); }
function do_lang($key) { return $key; }
function require_code($name) { throw new RuntimeException('Unexpected dependency/network path: ' . $name); }
function url_is_local($url) { return strpos($url, '://') === false; }
function comcode_to_tempcode($text, $member, $admin) { return new FixtureTempcode($text, array()); }
function do_template($name, $params) { return new FixtureTempcode($name, $params); }
class FixtureTempcode { public $name; public $params; public function __construct($name, $params) { $this->name = $name; $this->params = $params; } }
require $root . '/sources_custom/hooks/systems/addon_registry/mediaelement.php';
require $root . '/sources/media_renderer.php'; init__media_renderer();
require $root . '/sources/hooks/systems/media_rendering/audio_websafe.php';
require $root . '/sources/hooks/systems/media_rendering/video_websafe.php';
$r = new Hook_addon_registry_mediaelement(); $files = $r->get_file_list();
ck(count($files) === 9 && count(array_unique($files)) === 9, '9 unique payloads');
ck($r->get_version() === 10.0 && $r->get_category() === 'Graphical', 'registry version/category');
ck($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array(), 'permissions');
ck($r->get_licence() === 'MIT License' && $r->get_copyright_attribution() === array('John Dyer', 'MediaElement'), 'licence attribution');
ck($r->get_dependencies() === array('requires' => array(), 'recommends' => array(), 'conflicts_with' => array()), 'dependencies');
ck($r->get_applicable_tutorials() === array(), 'tutorials');
foreach (array('get_author', 'get_description', 'get_default_icon') as $method) { ck($r->$method() !== '', 'registry text'); }
$base = 'data_custom/mediaelement/8.0.2/';
foreach (array('mediaelement.js', 'mediaelementplayer.css', 'mejs-controls.svg', 'es.js', 'LICENSE') as $asset) {
    ck(in_array($base . $asset, $files, true), 'bundled upstream file ' . $asset);
}
ck(!preg_grep('/\.(swf|xap)$/i', $files), 'no legacy renderer binaries');
foreach ($files as $file) {
    ++$cases; ck(is_file($root . '/' . $file), 'payload exists');
    if (in_array(pathinfo($file, PATHINFO_EXTENSION), array('png', 'gif'))) { $size = getimagesize($root . '/' . $file); ck(is_array($size) && $size[0] > 0 && $size[1] > 0, 'native image header'); }
}
foreach (array('audio', 'video') as $type) {
    $class = 'Hook_media_rendering_' . $type . '_websafe'; $hook = new $class();
    ck($hook instanceof Media_renderer_with_fallback, 'actual Core parent');
    ck($hook->get_media_type() === ($type === 'audio' ? MEDIA_TYPE_AUDIO : MEDIA_TYPE_VIDEO), 'media bitmask');
    ck($hook->get_type_label() === 'MEDIA_TYPE_' . $type . '_websafe', 'language key');
    ck($hook->recognises_url('https://fixture.invalid/media.mp4') === MEDIA_RECOG_PRECEDENCE_NONE, 'URL recognizer');
    foreach (array('audio/mpeg', 'audio/ogg', 'video/mp4', 'video/webm', 'video/ogg', 'application/unknown') as $mime) { ++$cases; ck(is_int($hook->recognises_mime_type($mime)), 'MIME recognition result'); }
    foreach (array(array(), array('width' => '1280', 'height' => '720'), array('width' => '0', 'height' => '0'), array('width' => null, 'height' => null), array('width' => 'invalid', 'height' => 'invalid')) as $dims) {
        foreach (array('0', '1') as $framed) {
            ++$cases; $params = $dims + array('framed' => $framed, 'mime_type' => $type === 'audio' ? 'audio/mpeg' : 'video/mp4', 'description' => 'Fixture & description');
            $out = $hook->render('https://fixture.invalid/media%20file.mp4?q=1&x=2', 'https://fixture.invalid/media%20file.mp4', $params);
            ck($out->name === 'MEDIA_' . strtoupper($type) . '_WEBSAFE', 'custom template dispatch');
            ck($out->params['HOOK'] === $type . '_websafe' && $out->params['FILENAME'] === 'media file.mp4', 'media metadata');
            ck((float)$out->params['WIDTH'] > 0 && (float)$out->params['HEIGHT'] > 0, 'positive normalized dimensions');
            ck($out->params['FRAMED'] === ($framed === '1') && $out->params['DESCRIPTION'] instanceof FixtureTempcode, 'frame/description parameters');
        }
    }
    $template = file_get_contents($root . '/themes/default/templates_custom/MEDIA_' . strtoupper($type) . '_WEBSAFE.tpl');
    ck(strpos($template, '{$REQUIRE_JAVASCRIPT,composr_mediaelement}') !== false, 'local initializer');
    ck(strpos($template, '<object') === false && strpos($template, 'controls="controls"') !== false, 'native fallback');
    ck(strpos($template, '{$ENSURE_PROTOCOL_SUITABILITY*,{URL}}') !== false && strpos($template, '{MIME_TYPE*}') !== false, 'escaped source/MIME contract (static)');
    ck(strpos($template, '<' . $type . ' ') !== false && strpos($template, 'window.composrMediaPlayer(') !== false, 'HTML5/player contract (static)');
}
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'diagnostics' => array(), 'limits' => 'Actual registry/Core media parent/audio-video hooks/parameter normalization with fixture options/privileges/Comcode/template/language/URL services. Static template contracts only. No actual Tempcode compiler/install/FPM/browser/jQuery/player/codec/network/Flash/Silverlight/security acceptance.')) . "\n";
