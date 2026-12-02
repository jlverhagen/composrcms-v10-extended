<?php
/** Actual registry/Core PDF renderer with named services; no CMS bootstrap. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $cases = 0;
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function cms_version_number() { return 10.0; }
function get_member() { return 10; }
function has_privilege($m, $p) { return false; }
function get_option($n) { ck(in_array($n, array('attachment_default_width', 'attachment_default_height'), true), 'dimension service'); return $n === 'attachment_default_width' ? '640' : '360'; }
function require_lang($n) { ck($n === 'comcode', 'language dependency'); }
function do_lang($n) { return $n; }
function require_code($n) { ck($n === 'hooks/systems/media_rendering/image_websafe', 'only lowfi image dependency'); }
function url_is_local($u) { return false; } // All fixture URLs are absolute; no disk or network probes.
function comcode_to_tempcode($s, $m, $a) { return new FixtureTempcode($s, array('member' => $m, 'admin' => $a)); }
function do_template($n, $p) { return new FixtureTempcode($n, $p); }
function peek_media_mode() { return $GLOBALS['lowfi'] ? MEDIA_LOWFI : 0; }
class FixtureTempcode { public $name; public $params; public function __construct($n, $p) { $this->name = $n; $this->params = $p; } public function evaluate() { return $this->name; } }
class Hook_media_rendering_image_websafe { public function render($u, $s, $a, $admin, $m) { return new FixtureTempcode('image-adapter', array('url' => $u, 'safe' => $s, 'attrs' => $a, 'admin' => $admin, 'member' => $m)); } }
require $root . '/sources_custom/hooks/systems/addon_registry/pdf_viewer.php';
require $root . '/sources/media_renderer.php'; init__media_renderer();
require $root . '/sources/hooks/systems/media_rendering/pdf.php';
$r = new Hook_addon_registry_pdf_viewer(); $files = $r->get_file_list();
ck(count($files) === 403 && count(array_unique($files)) === 403, '403 unique payloads');
foreach ($files as $f) { ++$cases; ck(is_file($root . '/' . $f), 'payload exists: ' . $f); }
ck($r->get_version() === 10.0 && $r->get_category() === 'New Features', 'registry version/category');
ck($r->get_dependencies() === array('requires' => array(), 'recommends' => array(), 'conflicts_with' => array()), 'dependencies');
ck($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array() && $r->get_copyright_attribution() === array() && $r->get_applicable_tutorials() === array(), 'metadata arrays');
foreach (array('get_author', 'get_licence', 'get_default_icon') as $m) { ck($r->$m() !== '', 'text metadata'); }
ck(strpos($r->get_description(), 'do not prevent saving or printing') !== false, 'honest protection description');
$h = new Hook_media_rendering_pdf();
ck($h instanceof Media_renderer_with_fallback && $h->get_media_type() === MEDIA_TYPE_OTHER, 'actual Core inheritance/type');
ck($h->get_type_label() === 'MEDIA_TYPE_pdf', 'type label');
foreach (array('application/pdf', 'application/octet-stream', 'text/plain', '', 'APPLICATION/PDF') as $mime) { ++$cases; ck($h->recognises_mime_type($mime) === ($mime === 'application/pdf' ? MEDIA_RECOG_PRECEDENCE_HIGH : MEDIA_RECOG_PRECEDENCE_NONE), 'exact MIME recognition'); }
$GLOBALS['lowfi'] = false;
foreach (array('https://fixture.invalid/file.pdf', 'https://fixture.invalid/a%20b.pdf?q=1&x=2', 'https://fixture.invalid/%E2%98%83.pdf') as $url) {
    ck($h->recognises_url($url) === MEDIA_RECOG_PRECEDENCE_NONE, 'no URL recognition');
    foreach (array(array(), array('width' => '1280', 'height' => '720'), array('width' => '0', 'height' => '0'), array('width' => null, 'height' => null), array('width' => 'bad', 'height' => 'bad'), array('width' => '800'), array('height' => '450')) as $dims) {
        foreach (array('0', '1') as $frame) { foreach (array(false, true) as $admin) {
            ++$cases; $attrs = $dims + array('mime_type' => 'application/pdf', 'framed' => $frame, 'description' => 'Fixture & description');
            $out = $h->render($url, $url, $attrs, $admin, 12);
            ck($out->name === 'MEDIA_PDF' && $out->params['HOOK'] === 'pdf', 'template dispatch');
            ck($out->params['URL'] === $url && $out->params['MIME_TYPE'] === 'application/pdf', 'URL/MIME preserved');
            ck($out->params['FILENAME'] === urldecode(basename(preg_replace('#\?.*#', '', $url))), 'filename decode');
            ck((float)$out->params['WIDTH'] > 0 && (float)$out->params['HEIGHT'] > 0, 'normalized dimensions');
            ck($out->params['FRAMED'] === ($frame === '1'), 'frame');
            ck($out->params['DESCRIPTION']->params === array('member' => 12, 'admin' => $admin), 'description context');
        } }
    }
}
$GLOBALS['lowfi'] = true;
foreach (array(null, '', '-', 'https://fixture.invalid/context') as $context) {
    ++$cases; $GLOBALS['TEMPCODE_SETGET'] = $context === null ? array() : array('comcode__current_linking_context' => $context);
    $out = $h->render('https://fixture.invalid/file.pdf', 'https://fixture.invalid/safe.pdf', array(), false, 12);
    ck($out->name === 'image-adapter' && $out->params['attrs']['framed'] === '0', 'actual lowfi dispatch');
    $expected = empty($context) ? 'https://fixture.invalid/file.pdf' : ($context === '-' ? '' : $context);
    ck($out->params['attrs']['click_url'] === $expected && $out->params['safe'] === 'https://fixture.invalid/safe.pdf', 'lowfi link context');
}
$tpl = file_get_contents($root . '/themes/default/templates_custom/MEDIA_PDF.tpl');
foreach (array('width="{WIDTH*}"', 'height="{HEIGHT*}"', '?file={URL.*}#zoom=90', '{$BASE_URL*}', 'IF_PASSED_AND_TRUE,FRAMED', '{$PARAGRAPH,{DESCRIPTION}}') as $fragment) { ck(strpos($tpl, $fragment) !== false, 'static template contract: ' . $fragment); }
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'diagnostics' => array(), 'limits' => 'Actual registry/Core PDF renderer, media parent and parameter helper with explicit language/config/privilege/URL/Comcode/template/image adapters. Static template checks only. No CMS bootstrap, real Tempcode compilation, HTTP, SQL, attachment/gallery/Comcode parser routing, installation, FPM, browser, PDF rendering, CORS or authorization/security acceptance.')) . "\n";
