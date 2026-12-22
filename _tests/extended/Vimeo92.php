<?php
// Offline PHP CLI regression test. No CMS bootstrap, real accounts or network.
if (PHP_SAPI !== 'cli') {
    exit;
}
error_reporting(E_ALL);
set_error_handler(function ($level, $message) {
    throw new ErrorException($message, 0, $level);
});
function check92($ok, $label)
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
}

$root = dirname(__DIR__, 2);
require $root . '/sources_custom/vimeo.php';
require $root . '/sources_custom/hooks/modules/video_syndication/vimeo.php';
require $root . '/sources_custom/gallery_syndication.php';
require $root . '/sources/hooks/systems/media_rendering/vimeo.php';

$client = new phpVimeo('', '');
foreach (array('auth', 'call', 'getAccessToken', 'getAuthorizeUrl', 'getRequestToken', 'upload', 'uploadMulti', 'getToken', 'setToken', 'enableCache') as $name) {
    $method = new ReflectionMethod($client, $name);
    try {
        $method->invokeArgs($client, array_fill(0, $method->getNumberOfRequiredParameters(), ''));
        throw new RuntimeException('Retired method returned: ' . $name);
    } catch (VimeoAPIException $e) {
        check92(str_contains($e->getMessage(), 'retired'), $name);
    }
}

const I_UNDERSTAND_SQL_INJECTION = 1;
const I_UNDERSTAND_XSS = 2;
const I_UNDERSTAND_PATH_INJECTION = 4;
function i_solemnly_declare($flags) {}
function require_lang($name) {}
function do_lang_tempcode($key) { return $key; }
function warn_exit($message) { throw new LogicException($message); }
foreach (array(array(), array('oauth_verifier' => 'unused')) as $_GET) {
    try {
        require $root . '/adminzone/pages/minimodules_custom/vimeo_oauth.php';
        throw new RuntimeException('Authorization screen did not stop');
    } catch (LogicException $e) {
        check92($e->getMessage() === 'VIMEO_API_RETIRED', 'Admin notice');
    }
}

class Media_renderer_with_fallback
{
    public function fallback_render(...$args) { return null; }
}
function _create_media_template_parameters($url, $attributes, ...$args) { return array_change_key_case($attributes, CASE_UPPER); }
function do_template($name, $args) { return array($name, $args['REMOTE_ID']); }
function get_value($key, ...$args)
{
    check92($key === 'vimeo_thumb_for__123', 'Unexpected setting read');
    return 'cached.jpg';
}
$url = 'https://vimeo.com/123';
$template = file_get_contents($root . '/themes/default/templates/MEDIA_VIMEO.tpl');
check92(str_contains($template, 'https://player.vimeo.com/video/{REMOTE_ID*}'), 'Player template');
$lang = file_get_contents($root . '/lang_custom/EN/gallery_syndication_vimeo.ini');
check92(str_contains($lang, 'VIMEO_API_RETIRED='), 'Language key');
require $root . '/sources_custom/hooks/systems/addon_registry/gallery_syndication.php';
$registry = new Hook_addon_registry_gallery_syndication();
check92(in_array('sources_custom/vimeo.php', $registry->get_file_list(), true), 'Addon payload');
$renderer = new Hook_media_rendering_vimeo();
check92($renderer->render($url, $url, array(), false) === array('MEDIA_VIMEO', '123'), 'Embed');
check92($renderer->get_video_thumbnail($url) === 'cached.jpg', 'Cached thumbnail');
$channel = 'https://vimeo.com/channels/example/123';
check92($renderer->get_video_thumbnail($channel) === 'cached.jpg', 'Channel thumbnail');
check92($renderer->render($channel, $channel, array(), false) === array('MEDIA_VIMEO', '123'), 'Channel embed');
$hook = new Hook_video_syndication_vimeo();
check92(!$hook->is_active() && $hook->recognises_as_remote($url), 'Inactive provider and URL recognition');
check92($hook->get_remote_videos(7) === array() && $hook->upload_video(array()) === null, 'Read/upload');
check92(!$hook->change_remote_video(array(), array()) && !$hook->unbind_remote_video(array()), 'Edit/unbind');
check92(!$hook->delete_remote_video(array()) && !$hook->leave_comment(array(), ''), 'Delete/comment');

// Only count and empty local-list reads are allowed. Unexpected writes fail.
class FixtureDatabase92
{
    public function query_select_value($table, $field) { return 1; }
    public function query($sql)
    {
        check92(str_starts_with($sql, 'SELECT v.* FROM videos'), 'Unexpected query');
        return array();
    }
}
class Hook_video_syndication_fixture
{
    public static $reads = 0;
    public function is_active() { return true; }
    public function get_remote_videos($id) { self::$reads++; return array(); }
}
function get_table_prefix() { return ''; }
function get_option($key)
{
    check92(str_starts_with($key, 'gallery_sync_'), 'Unexpected credential read');
    return '';
}
function find_all_hooks(...$args) { return $GLOBALS['providers']; }
function filter_naughty_harsh($name) { return $name; }
function require_code($name) { check92(str_starts_with($name, 'hooks/modules/video_syndication/'), 'Unexpected module'); }
function object_factory($name) { return new $name(); }
$SITE_DB = new FixtureDatabase92();
$providers = array('vimeo' => true);
sync_video_syndication();
sync_video_syndication(7, true, false, true);
sync_video_syndication(7, false, true);
$providers['fixture'] = true;
sync_video_syndication();
check92(Hook_video_syndication_fixture::$reads === 1, 'Second provider');
echo 'Vimeo #92 PASS ' . PHP_VERSION . PHP_EOL;
