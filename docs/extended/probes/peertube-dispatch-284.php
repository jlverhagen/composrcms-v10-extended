<?php
/** Run Core dispatch with a metadata counter instead of a network provider. */
if (PHP_SAPI !== 'cli') {
    exit(2);
}
error_reporting(E_ALL);
set_error_handler(static function ($level, $message) { throw new ErrorException($message, 0, $level); });
$root = dirname(__DIR__, 3);
require $root . '/sources/media_renderer.php';
require $root . '/sources_custom/extended_peertube.php';
require $root . '/sources_custom/hooks/systems/media_rendering/peertube.php';
init__media_renderer();
function get_option($name, $missing_ok = false) { return $GLOBALS['origins']; }
function get_file_base() { return $GLOBALS['root']; }
function has_privilege(...$args) { return false; }
function find_all_hooks(...$args) { return ['peertube' => true]; }
function url_is_local($url) { return false; }
function require_code($file) {}
function require_lang($file) {}
function object_factory($class) { return new $class(); }
function escape_html($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function do_lang($key, $host = '') { return $key . ' ' . $host . ' & "test"'; }
function make_string_tempcode($text) { return $text; }
function get_base_url() { return 'https://site.example.test'; }
function get_webpage_meta_details($url) {
    ++$GLOBALS['calls'];
    return ['t_mime_type' => 'text/html'];
}
function verify284($ok, $label) {
    if (!$ok) {
        throw new RuntimeException($label);
    }
    ++$GLOBALS['checks'];
}
$checks = $calls = 0;
$origins = '';
$url = 'https://video.example.test/w/abcdefghijkmnpqrstuvwx?p2p=1&autoplay=1';
foreach ([null, 'peertube'] as $type) {
    foreach ([true, false] as $admin) {
        $html = render_media_url($url, $url, ['thumb_url'=>'https://never.example.test/'], $admin, 2, MEDIA_TYPE_VIDEO, $type);
        verify284(str_contains($html, '<button hidden') && str_contains($html, 'href="https://video.example.test/videos/watch/abcdefghijkmnpqrstuvwx"'), 'fallback');
        verify284(!preg_match('~<iframe|p2p=|autoplay|never\.example|<img|preconnect~', $html), 'no player or preview');
        verify284(str_contains($html, '&amp; &quot;test&quot;'), 'escaped labels');
        verify284($calls === 0, 'no provider discovery');
    }
}
$origins = 'https://video.example.test';
foreach (['https://video.example.test/w/short', 'http://video.example.test/videos/watch/bad', 'https://user@video.example.test/w/abcdefghijkmnpqrstuvwx',
    'https://video.example.test/videos/embed/123'] as $invalid) {
    $html = render_media_url($invalid, $invalid, [], false, 2);
    verify284(!str_contains($html, '<') && $calls === 0, 'invalid player');
}
$other = 'https://other.example.test/article';
verify284(!str_contains(render_media_url($other, $other, [], false, 2, MEDIA_TYPE_VIDEO, 'peertube'), '<') && $calls === 0, 'explicit invalid');
push_media_mode(MEDIA_LOWFI);
$low = render_media_url($url, $url, [], false, 2);
pop_media_mode();
verify284(str_contains($low, '<a ') && !str_contains($low, '<script') && $calls === 0, 'link only');
verify284(find_media_renderers($other, [], false, 2) === null && $calls === 1, 'unrelated URL still reaches normal discovery');
foreach (['/videos/watch/film.mp4', '/videos/embed/article', '/w/ordinary-page'] as $path) {
    $before = $calls;
    verify284(find_media_renderers('https://other.example.test' . $path, [], false, 2) === null && $calls === $before + 1, 'preserve unrelated ' . $path);
}
echo 'PASS ', PHP_VERSION, ' ', $checks, " checks\n";
