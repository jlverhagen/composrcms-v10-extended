<?php
/** CLI-only bounded compatibility checks for the incomplete booking demo.
 * Service adapters are synthetic; no CMS bootstrap, database, mail or payments.
 */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
date_default_timezone_set('UTC');
$root = $argv[1] ?? dirname(__DIR__, 3);
$checks = 0;
function check($condition, $label) { global $checks; if (!$condition) { throw new RuntimeException($label); } $checks++; }
function cms_version_number() { return 10.0; }
function get_option($name) { return array('bookings_max_ahead_months'=>'36', 'bookings_show_warnings_for_months'=>'6', 'member_booking_only'=>'0')[$name]; }
function post_param_string($name, $default = '') { return $_POST[$name] ?? $default; }
function do_lang_tempcode($key, ...$args) { return $key; }
function fatal_exit($message) { throw new RuntimeException($message); }
function collapse_1d_complexity($key, $rows) { return array_column($rows, $key); }
function get_table_prefix() { return 'fixture_'; }
function get_member() { return 42; }
function has_privilege(...$args) { return $GLOBALS['permission']; }
function get_page_zone($page, ...$args) { return $page === 'cms_booking' ? 'cms' : 'site'; }
function has_actual_page_access(...$args) { return false; }
class Tempcode {}
class BookingFixtureDatabase {
    public $codes = array();
    public $supplements = array();
    public function query_select_value($table, $field, $where) { return 12.5; }
    public function query_select($table, $fields, $where, ...$args) {
        if ($table === 'bookable_supplement') { return isset($this->supplements[$where['id']]) ? array($this->supplements[$where['id']]) : array(); }
        if (strpos($table, 'bookable_codes ') === 0) { return array_map(function ($v) { return array('code'=>$v); }, $this->codes); }
        throw new RuntimeException('Unexpected fixture query: ' . $table);
    }
}
foreach (array('sources_custom/booking.php', 'sources_custom/booking2.php', 'sources_custom/bookings_ical.php',
    'sources_custom/hooks/systems/addon_registry/booking.php', 'sources_custom/hooks/systems/page_groupings/booking.php',
    'sources_custom/hooks/modules/members/booking.php', 'sources_custom/blocks/side_choose_showing.php') as $path) { require $root . '/' . $path; }
$r = new Hook_addon_registry_booking();
$files = $r->get_file_list();
foreach ($files as $path) { check(is_file($root . '/' . $path), 'registered payload exists: ' . $path); }
check($r->get_version() === 10.0 && $r->get_category() === 'Development', 'demo metadata');
check(strpos($r->get_description(), 'Not yet fully finished') !== false, 'incomplete status retained');
check($r->get_dependencies()['requires'] === array('calendar', 'ecommerce'), 'dependencies');
foreach (array('bookings_max_ahead_months'=>'36', 'bookings_show_warnings_for_months'=>'6', 'member_booking_only'=>'0') as $name=>$default) {
    require $root . '/sources_custom/hooks/systems/config/' . $name . '.php';
    $class = 'Hook_config_' . $name; $hook = new $class();
    check($hook->get_default() === $default && $hook->get_details()['addon'] === 'booking', 'config ' . $name);
}
init__booking();
check(MAX_AHEAD_BOOKING_DATE > SHOW_WARNINGS_UNTIL && SHOW_WARNINGS_UNTIL > time(), 'date option initialization');
check(days_in_range(29,2,2024,1,3,2024) === array(array(29,2,2024), array(1,3,2024)), 'leap day');
check(days_in_range(31,12,2026,1,1,2027) === array(array(31,12,2026),array(1,1,2027)), 'year boundary');
check(days_in_range(1,1,2027,1,1,2027) === array(array(1,1,2027)), 'single day');
date_default_timezone_set('America/Chicago');
check(count(days_in_range(7,3,2026,9,3,2026)) === 3, 'spring daylight saving');
check(count(days_in_range(31,10,2026,2,11,2026)) === 3, 'autumn daylight saving');
date_default_timezone_set('UTC');
$_POST = array(); check(read_booking_notes_from_form('notes') === '', 'empty notes');
$_POST = array('notes'=>'Example', 'notes_diet'=>'Vegetarian', 'descript_notes_diet'=>'Diet');
check(read_booking_notes_from_form('notes') === "Example\n\nDiet:\nVegetarian", 'structured notes');
$db = new BookingFixtureDatabase(); $GLOBALS['SITE_DB'] = $db;
check(find_booking_price(array()) === 0.0, 'empty price request');
$part = array('bookable_id'=>1, 'start_day'=>1, 'start_month'=>1, 'start_year'=>2027, 'end_day'=>2, 'end_month'=>1, 'end_year'=>2027, 'quantity'=>2, 'supplements'=>array());
check(find_booking_price(array($part)) === 50.0, 'two-day quantity price');
foreach (array(0=>56.0, 1=>62.0) as $period=>$price) {
    $db->supplements[1] = array('price'=>3.0,'price_is_per_period'=>$period,'supports_quantities'=>1);
    $part['supplements'] = array(1=>array('quantity'=>2));
    check(find_booking_price(array($part)) === $price, 'supplement price ' . $period);
}
$part['supplements'] = array(99=>array('quantity'=>1));
check(find_booking_price(array($part)) === 50.0, 'missing supplement');
foreach (array(array(), array('A'), array('A','B')) as $codes) {
    $db->codes = $codes;
    check(find_free_bookable_code(1,1,1,2027,'B') === (in_array('B',$codes) ? 'B' : ($codes[0] ?? null)), 'code availability');
}
foreach (array(0,1,10) as $count) {
    $codes = generate_random_booking_codes($count);
    check(count($codes) === $count && count(array_unique($codes)) === $count, 'generated unique codes');
    foreach ($codes as $code) { check(preg_match('/^[a-f0-9]{5}$/D', $code) === 1, 'code shape'); }
}
check(find_booking_under(42,7) === '7', 'non member-only row identifier');
check((new Hook_members_booking())->run(42) === array(), 'member link permission adapter');
foreach (array(false,true) as $permission) {
    $GLOBALS['permission'] = $permission;
    $links = (new Hook_page_groupings_booking())->run();
    check(count($links) === 2 && ($permission ? is_array($links[0]) : $links[0] === null), 'navigation permissions');
}
check((new Block_side_choose_showing())->run() instanceof Tempcode, 'unfinished placeholder returns Tempcode');
echo json_encode(array('php'=>PHP_VERSION, 'checks'=>$checks, 'payloads'=>count($files), 'php_payloads'=>count(array_filter($files, function ($p) { return substr($p,-4)==='.php'; })), 'scope'=>'isolated demo helpers; not installed/FPM/provider acceptance'), JSON_UNESCAPED_SLASHES) . "\n";
