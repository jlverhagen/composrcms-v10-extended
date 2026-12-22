<?php
// Run from a source checkout with php -n _tests/extended/Photobucket94.php.
if (PHP_SAPI !== 'cli') {
    exit;
}
error_reporting(E_ALL);
set_error_handler(function ($level, $message) {
    throw new ErrorException($message, 0, $level);
});

function check94($ok, $label)
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
}

$root = dirname(__DIR__, 2);
require $root . '/sources/upload_syndication.php';
require $root . '/sources_custom/hooks/systems/addon_registry/image_syndication.php';
require $root . '/sources_custom/hooks/systems/upload_syndication/photobucket.php';
$registry = new Hook_addon_registry_image_syndication();
foreach ($registry->get_file_list() as $file) {
    check94(is_file($root . '/' . $file), 'Missing payload file ' . $file);
}

const CMS_UPLOAD_ANYTHING = 1;
const CMS_UPLOAD_IMAGE = 2;
const CMS_UPLOAD_VIDEO = 4;
const CMS_UPLOAD_AUDIO = 8;
const CMS_UPLOAD_SWF = 16;
function require_code($name) {}
function require_lang($name) {}
function filter_naughty_harsh($name) { return $name; }
function object_factory($name) { return new $name(); }
function find_all_hooks(...$args) { return $GLOBALS['providers']; }
function get_param_string($name) { return $name === 'hook' ? 'photobucket' : 'attachment'; }
function post_param_integer($name, $default) { return $name === 'upload_syndicate__photobucket__attachment' ? 1 : $default; }
function get_custom_file_base() { return sys_get_temp_dir(); }
function get_custom_base_url() { return 'https://example.invalid'; }
function url_is_local($url) { return !str_contains($url, '://'); }
function escape_html($value) { return $value; }
function do_lang_tempcode($key, ...$args) { return $key; }
function warn_exit($message) { throw new LogicException($message); }
function get_allowed_image_file_types() { return 'png'; }

require $root . '/sources_custom/photobucket/PBAPI/Response/phpserialize.php';
$parser = new PBAPI_Response_phpserialize();
$response = array('status' => 'OK', 'content' => array('album' => array('count' => 2, 'label' => 'Example')));
check94($parser->parse(serialize($response), true) === $response['content'], 'Nested array response');
$providers = array('photobucket' => true);
$existing = 'https://example.invalid/existing.jpg';
check94(handle_upload_syndication('attachment', '', '', $existing, 'existing.jpg', false) === $existing, 'Remote URL');

function get_option($key) { throw new RuntimeException('Unexpected setting read: ' . $key); }
function get_value($key, ...$args) { throw new RuntimeException('Unexpected token read: ' . $key); }
function set_value($key, ...$args) { throw new RuntimeException('Unexpected setting change: ' . $key); }
$hook = new Hook_upload_syndication_photobucket();
$hook->_logged_in = true;
check94(!$hook->is_enabled() && !$hook->is_authorised(), 'Disabled despite stale login');
check94(get_upload_syndication_json(CMS_UPLOAD_IMAGE | CMS_UPLOAD_VIDEO) === array(null, ''), 'Provider picker');
check94(!upload_will_syndicate('attachment'), 'Normal local quota applies');
try {
    upload_syndication_auth_script();
    throw new RuntimeException('Authorization should stop');
} catch (LogicException $e) {
    check94($e->getMessage() === 'PHOTOBUCKET_UNAVAILABLE', 'Old authorization link');
}
$notice = file_get_contents($root . '/lang_custom/EN/video_syndication_photobucket.ini');
check94(str_contains($notice, 'PHOTOBUCKET_UNAVAILABLE='), 'Missing notice');

$file = tempnam(sys_get_temp_dir(), 'photo94-');
try {
    file_put_contents($file, 'synthetic image content');
    $name = basename($file);
    check94($hook->syndicate($name, $file, 'fixture.png', '', '') === null, 'Direct upload');
    check94(handle_upload_syndication('attachment', '', '', $name, 'fixture.png', false) === $name, 'Local URL');
    check94(file_get_contents($file) === 'synthetic image content', 'Local file changed');
} finally {
    if (is_file($file)) {
        unlink($file);
    }
}

class Hook_upload_syndication_example
{
    public function is_enabled() { return true; }
    public function is_authorised() { return true; }
    public function get_label() { return 'Example'; }
    public function happens_always() { return false; }
    public function get_file_handling_types() { return CMS_UPLOAD_IMAGE; }
}
$providers['example'] = true;
list($choices, $types) = get_upload_syndication_json(CMS_UPLOAD_IMAGE);
check94(array_keys(json_decode($choices, true)) === array('example') && $types === 'png', 'Independent provider');

require $root . '/sources_custom/photobucket/PBAPI.php';
function blocked94($object, $method, ...$args)
{
    try {
        $object->$method(...$args);
        throw new RuntimeException('Unexpected success: ' . $method);
    } catch (PBAPI_Exception $e) {
        check94(str_contains($e->getMessage(), 'disabled'), 'Unexpected exception: ' . $method);
    }
}
foreach (array('curl', 'fopenurl', 'fsockopen') as $strategy) {
    require_once $root . '/sources_custom/photobucket/PBAPI/Request/' . $strategy . '.php';
    $class = 'PBAPI_Request_' . $strategy;
    $request = new $class();
    $client = new PBAPI('', '', $strategy);
    foreach (array('get', 'post', 'put', 'delete') as $verb) {
        blocked94($request, $verb, 'album', array('uploadfile' => '@unused'));
        blocked94($client, $verb);
    }
    blocked94($request, 'redirectLogin');
    blocked94($request, 'getSubdomainUrl', 'album');
    blocked94($client, 'goRedirect', 'login');
    check94($request->request_url === null && $request->oauth_request === null, 'Request prepared');
}
echo 'Photobucket #94 PASS ' . PHP_VERSION . PHP_EOL;
