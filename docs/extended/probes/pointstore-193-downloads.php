<?php
// Disposable CLI checkout only. Use native permission caches and both real
// download entry points, with a synthetic file and captured CMS services.
if (PHP_SAPI !== 'cli' || realpath($argv[1]) !== getcwd()) { exit(2); }
define('POINTSTORE_RACE_FIXTURE', true);
require __DIR__ . '/pointstore-to-main-isolated.php';
require $root . '/sources/downloads2.php';
function get_member() { return $GLOBALS['viewer']; }
function running_script($script) { return false; }
function get_module_zone($page) { return 'site'; }
function get_param_integer($name, $default = 0) { return 7; }
function get_param_string($name, $default = '') { return $default; }
function get_session_id() { return 'fixture'; }
function get_charset() { return 'utf-8'; }
function _access_denied($reason, $param = '') { throw new RuntimeException($reason . $param); }
function check_privacy($type, $id) {
    ck($type === 'download' && $id === '7', 'privacy target');
    if ($GLOBALS['scenario'] === 'private') { throw new RuntimeException('privacy'); }
}
function get_custom_file_base() { return getcwd(); }
function get_file_base() { return getcwd(); }
function get_file_extension($path) { return 'txt'; }
function get_mime_type($ext, $a) { return 'text/plain'; }
function filter_naughty($s) { return $s; }
function url_is_local($url) { return true; }
function escape_header($s) { return $s; }
function cms_srv($key) { return ($key === 'REQUEST_METHOD') ? 'GET' : ''; }
function safe_ini_set(...$args) {}
function php_function_allowed($name) { return false; }
function cms_ob_end_clean() {} // Keep the synthetic response in our buffer.
function get_table_prefix() { return 'fixture_'; }
function db_cast($value, $type) { return $value; }
function get_ip_address() { return '127.0.0.1'; }
function check_shared_bandwidth_usage($size) {}
function available_points($member) { return 100; }
function charge_member($member, $amount, $description) { $GLOBALS['charged'] += $amount; }
function generate_dload_url($id, $gateway) {
    ck($id === 7 && !$gateway, 'gateway destination');
    throw new RuntimeException('allowed gateway');
}
class DownloadForum extends ForumFixture {
    public function is_super_admin($member) { return false; }
    public function get_members_groups($member, $clubs) { return array(2); }
}
class DownloadDatabase extends DatabaseFixture {
    public function query($sql, ...$args) {}
    public function query_value_if_there($sql) { return 0; }
}
$fixture_options = array('site_closed' => '0', 'anti_leech' => '0', 'immediate_downloads' => '0', 'maximum_download' => '1', 'closed' => 'fixture closed');
$fixture_addons = array('content_privacy' => true, 'unvalidated' => true, 'points' => true);
$IS_ACTUALLY_ADMIN = $IN_MINIKERNEL_VERSION = $DEV_MODE = false;
$SITE_INFO = array('no_extra_logs' => '1');
$viewer = 42;
if (isset($argv[2])) {
    $fixture_options['site_closed'] = '1';
    $PRIVILEGE_CACHE[42]['access_closed_site'][''][''][''] = 0;
    ($argv[2] === 'gateway') ? download_gateway_script() : dload_script();
    exit(1);
}
$file = tempnam(getcwd(), 'fixture193-');
$payload = "Synthetic download\n";
file_put_contents($file, $payload);
foreach (array('gateway', 'direct') as $route) {
    foreach (array(
        'paid' => null, 'renewed' => null, 'other-member' => 'CATEGORY_ACCESS', 'guest' => 'CATEGORY_ACCESS',
        'custom-only' => 'CATEGORY_ACCESS', 'expired' => 'CATEGORY_ACCESS', 'revoked' => 'CATEGORY_ACCESS',
        'wrong-category' => 'CATEGORY_ACCESS', 'zone' => 'PAGE_ACCESS', 'page' => 'PAGE_ACCESS',
        'no-privilege' => 'PRIVILEGEdownload', 'private' => 'privacy', 'draft' => 'PRIVILEGEjump_to_unvalidated',
        'submitter' => null, 'reviewer' => null, 'points' => null
    ) as $scenario => $expected) {
        tc($route . '-' . $scenario, function () use ($route, $scenario, $file, $payload, $expected) {
            global $viewer, $charged, $SITE_DB, $FORUM_DRIVER, $ZONE_ACCESS_CACHE, $PAGE_ACCESS_CACHE, $CATEGORY_ACCESS_CACHE, $PRIVILEGE_CACHE;
            reset_fixture();
            $db = new DownloadDatabase();
            $db->tables = $SITE_DB->tables;
            $SITE_DB = $db;
            $FORUM_DRIVER = new DownloadForum();
            $viewer = ($scenario === 'other-member') ? 43 : (($scenario === 'guest') ? 0 : 42);
            $charged = 0;
            $row =& $db->tables['pstore_permissions'][0];
            $row['p_type'] = 'member_category_access';
            $row['p_hours'] = 1;
            if ($scenario === 'renewed') {
                $db->tables['member_category_access'][] = get_sales_permission_map($row, 42) + array('active_until' => 100);
            }
            dispatch_fixture(($scenario === 'custom-only') ? 'CUSTOM_7' : 'PERMISSION_9', 'download-test');
            $grant = $db->writes[0][1];
            if ($scenario === 'renewed') { $grant = $db->tables['member_category_access'][0]; }
            if ($scenario === 'expired') { $grant['active_until'] = time() - 1; }
            if ($scenario === 'revoked') { $grant = array(); }
            $category = ($scenario === 'wrong-category') ? 2 : 1;
            $db->tables['download_downloads'] = array(array(
                'id' => 7, 'name' => 'Fixture', 'category_id' => $category, 'url_redirect' => '',
                'validated' => in_array($scenario, array('draft', 'submitter', 'reviewer'), true) ? 0 : 1,
                'submitter' => ($scenario === 'submitter') ? 42 : 63, 'url' => basename($file),
                'download_cost' => ($scenario === 'points') ? 5 : 0, 'download_submitter_gets_points' => 0,
                'original_filename' => 'fixture.txt', 'edit_date' => null, 'add_date' => 1,
            ));
            // Simulate the next request's cache load from the captured grant.
            clear_permissions_runtime_cache();
            $ZONE_ACCESS_CACHE[$viewer]['site'] = ($scenario !== 'zone');
            $PAGE_ACCESS_CACHE[$viewer]['site:downloads'] = ($scenario !== 'page');
            $CATEGORY_ACCESS_CACHE[$viewer]['downloads/' . $category] =
                (($grant['member_id'] ?? null) === $viewer && $grant['module_the_name'] === 'downloads' &&
                $grant['category_name'] === strval($category) && $grant['active_until'] > time());
            $PRIVILEGE_CACHE[$viewer]['download']['']['downloads'][$category] = ($scenario === 'no-privilege') ? 0 : 1;
            $PRIVILEGE_CACHE[$viewer]['jump_to_unvalidated'][''][''][''] = ($scenario === 'reviewer') ? 1 : 0;
            $status = null;
            ob_start();
            try {
                ($route === 'gateway') ? download_gateway_script() : dload_script();
            } catch (RuntimeException $e) {
                $status = $e->getMessage();
            } finally {
                error_reporting(E_ALL);
                $body = ob_get_clean();
            }
            ck($status === (($route === 'gateway' && $expected === null) ? 'allowed gateway' : $expected), 'decision ' . strval($status));
            ck($body === (($expected === null && $route === 'direct') ? $payload : ''), 'file content');
            ck($charged === (($scenario === 'points' && $route === 'direct') ? 5 : 0), 'points policy');
        });
    }
}
echo json_encode(array('php' => PHP_VERSION, 'cases' => $cases, 'checks' => $checks, 'failures' => $failures)) . "\n";
exit($failures ? 1 : 0);
