<?php
/** Offline #85 regression probe. No CMS bootstrap, database or network. */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($level, $message, $file, $line) {
    if (error_reporting() & $level) {
        throw new ErrorException($message, 0, $level, $file, $line);
    }
    return false;
});
$root = realpath($argv[1] ?? dirname(__DIR__, 3));
$checks = 0;
function check85($ok, $label)
{
    global $checks;
    if (!$ok) { throw new RuntimeException($label); }
    ++$checks;
}
function require_code($name) {}
function get_option($name) {
    check85($name === 'google_geocode_api_key', 'wrong option');
    return $GLOBALS['key85'];
}
function get_value($name) {
    check85($name === 'disable_ssl_for__maps.googleapis.com', 'wrong TLS setting');
    return $GLOBALS['tls85'];
}
function get_value_newer_than(...$args) { return null; }
function get_site_default_lang() { return 'EN'; }
function get_table_prefix() { return 'fixture_'; }
function get_bound_content_entry($kind, $id) { return 20; }
function do_lang_tempcode($name) { return $name; }
function prepare_for_known_ajax_response() {}
function get_charset() { return 'UTF-8'; }
function safe_ini_set(...$args) {}
function get_param_string($name, $default = null) { return $_GET[$name] ?? $default; }
function get_param_integer($name, $default = null) { return $_GET[$name] ?? $default; }
function float_to_raw_string($value, $precision) { return strval($value); }
function cms_safe_exit_flow() {}

function http_download_file($url, $limit = null, $errors = true, $block_redirect = false)
{
    $parts = parse_url($url);
    check85($parts['scheme'] === 'https' && $parts['host'] === 'maps.googleapis.com', 'origin');
    check85(in_array($parts['path'], array('/maps/api/geocode/xml','/maps/api/geocode/json'), true), 'path');
    check85($block_redirect === true && $errors === false, 'redirect or URL error leakage');
    parse_str($parts['query'], $params);
    check85($params['key'] === $GLOBALS['key85'] && $params['language'] === 'en', 'encoded key/language');
    $GLOBALS['calls85'][] = $params;
    return $GLOBALS['response85'];
}
class GeoFixture85
{
    public $rows = array();
    public $writes = array();
    public function query($sql, $limit) {
        $rows = $this->rows;
        $this->rows = array();
        return $rows;
    }
    public function query_select(...$args) { return array(array('id'=>1), array('id'=>2)); }
    public function translate_field_ref($field) { return $field; }
    public function query_update($table, $values, $where, ...$args) { $this->writes[] = array($table,$values,$where); }
}
function ajax85($params)
{
    $_GET = $params;
    ob_start();
    try {
        include $GLOBALS['temp85'] . '/data_custom/locations_catalogues_geoposition.php';
        return ob_get_contents();
    } finally {
        ob_end_clean();
    }
}
require $root . '/sources_custom/locations_catalogues_geopositioning.php';
require $root . '/sources_custom/locations_catalogues_install.php';
require $root . '/sources/locations_geocoding.php';
$SITE_DB = $FORUM_DB = new GeoFixture85();
$key85 = 'test+&key=#/%';
$tls85 = null;
$calls85 = array();
$response85 = '<formatted_address>Fixture</formatted_address>' . str_repeat('<lat>12.5</lat><lng>-3.25</lng>', 3);
$place = 'Café + A&B?x=#';
$row = array('id'=>3,'l_place'=>$place,'l_parent_3'=>'D','l_parent_2'=>'C','l_parent_1'=>'B','l_country'=>'AA');
$forward = array('lstring'=>$place);
$reverse = array('use_google'=>1,'latitude'=>'12.5','longitude'=>'-3.25');
$temp85 = sys_get_temp_dir() . '/geo85-' . bin2hex(random_bytes(8));
$cwd = getcwd();
mkdir($temp85, 0700);
mkdir($temp85 . '/sources');
mkdir($temp85 . '/data_custom');
file_put_contents($temp85 . '/sources/global.php', '<?php');
$endpoint = '/data_custom/locations_catalogues_geoposition.php';
copy($root . $endpoint, $temp85 . $endpoint);
try {
    check85(fix_geoposition($place . ', Europe', 9) === '1', 'single lookup');
    check85($calls85[0]['address'] === $place && count($calls85[0]) === 3, 'single address');
    check85(array_column(array_column($SITE_DB->writes, 1), 'cv_value') === array(12.5,-3.25), 'single coordinates');
    $SITE_DB->rows = array($row);
    transcode_remaining_locations();
    check85($calls85[1]['address'] === $place . ', D, C, B, AA', 'batch address');
    check85($SITE_DB->writes[2] === array('locations', array('l_latitude'=>12.5,'l_longitude'=>-3.25), array('id'=>3)), 'batch coordinates');
    $_COOKIE['google_bias'] = 'us&key=other';
    check85(ajax85($forward) === "[null,'" . $place . "',12.5,-3.25,12.5,-3.25,12.5,-3.25]", 'forward output');
    check85(ajax85($reverse) === "[null,'Fixture',12.5,-3.25,12.5,-3.25,12.5,-3.25]", 'reverse output');
    check85($calls85[2]['address'] === $place && $calls85[3]['latlng'] === '12.5,-3.25', 'AJAX input');
    check85($calls85[2]['region'] === $_COOKIE['google_bias'] && $calls85[3]['region'] === $_COOKIE['google_bias'], 'region');
    $response85 = '{"status":"OK","results":[{"geometry":{"location":{"lat":12.5,"lng":-3.25}},"formatted_address":"Fixture","address_components":[]}]}';
    check85(geocode($place) === array(12.5,-3.25), 'Core forward');
    check85(reverse_geocode(12.5, -3.25)[0] === 'Fixture', 'Core reverse');
    check85(count($calls85) === 6, 'all six request paths');
    $response85 = null;
    check85(fix_geoposition($place, 9) === '0' && ajax85($forward) === '' && ajax85($reverse) === '', 'transport failure');
    check85(geocode($place) === null, 'Core failure');
    $response85 = 'fixture-private-error';
    $SITE_DB->rows = array_fill(0, 12, $row);
    $before = count($calls85);
    ob_start();
    transcode_remaining_locations();
    check85(ob_get_clean() === '' && count($calls85) === $before + 10, 'bounded silent failure');
    foreach (array(array('',null),array('  ',null),array('fixture','1')) as list($key85,$tls85)) {
        $before = count($calls85);
        $SITE_DB->rows = array($row);
        transcode_remaining_locations();
        check85(fix_geoposition($place, 9) === '0', 'disabled single');
        check85(ajax85($forward) === '' && ajax85($reverse) === '', 'disabled AJAX');
        check85(geocode($place) === null && reverse_geocode(12.5,-3.25) === null, 'disabled Core');
        check85($before === count($calls85) && count($SITE_DB->writes) === 3, 'no request or mutation');
    }
} finally {
    chdir($cwd);
    unlink($temp85 . $endpoint);
    unlink($temp85 . '/sources/global.php');
    rmdir($temp85 . '/sources');
    rmdir($temp85 . '/data_custom');
    rmdir($temp85);
}
// A configured key alone must not enable live tests or change the site option.
class cms_test_case
{
    public $skipped = 0;
    public function setUp() {}
    public function skipIf($condition, $message) { if ($condition) { ++$this->skipped; } }
}
require $root . '/_tests/tests/unit_tests/geocoding.php';
$live = new geocoding_test_set();
$before = count($calls85);
foreach (array(array('0','fixture'), array('1','')) as list($optIn,$key85)) {
    putenv('COMPOSR_TEST_GOOGLE_GEOCODING=' . $optIn);
    $tls85 = null;
    $live->setUp();
    $live->testGeocodeGoogle();
    $live->testReverseGeocodeGoogle();
}
check85($live->skipped === 4 && count($calls85) === $before, 'live tests require opt-in and key');
echo PHP_VERSION . ' PASS ' . $checks . " checks\n";
