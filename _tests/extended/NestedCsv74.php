<?php
// Run from a source checkout with php _tests/extended/NestedCsv74.php.
if (PHP_SAPI !== 'cli') {
    exit;
}

error_reporting(E_ALL);
set_error_handler(function ($level, $message) {
    throw new ErrorException($message, 0, $level);
});

$root = dirname(__DIR__, 2);
require $root . '/sources/fields.php';
require $root . '/sources_custom/nested_csv.php';
require $root . '/sources/hooks/systems/fields/list.php';
require $root . '/sources/hooks/systems/fields/list_multi.php';

function addon_installed($name) { return $name === 'nested_cpf_csv_lists'; }
function require_code($name) {}
function get_forum_type() { return 'none'; }
function get_custom_file_base() { return $GLOBALS['fixture']; }
function do_template($name, $vars) { return $vars['FLAT']; }

$fixture = sys_get_temp_dir() . '/nested74-' . bin2hex(random_bytes(8));
mkdir($fixture, 0700);
$dir = $fixture . '/private_data';
mkdir($dir, 0700);
try {
    file_put_contents($dir . '/places.csv', "\xEF\xBB\xBFcountry,state,code\nUSA,WI,01\nUSA,WI,1\nCanada,ON,2\n");
    file_put_contents($dir . '/links.csv', "state,country\nWI,USA\nON,Canada\n");
    file_put_contents($dir . '/bad.csv', "state,state\nWI,ON\n");
    $cases = array(
        'places.csv' => array('USA', 'Canada'),
        'places.csv|country' => array('USA', 'Canada'),
        'places.csv|code' => array('01', '1', '2'),
        'places.csv|state|places.csv|country' => array('WI', 'ON'),
        'places.csv|state|links.csv|country' => array('WI', 'ON'),
        'places.csv|code|links.csv|country' => array(),
        'places.csv|state|links.csv' => array(),
        'places.csv|state|missing.csv|country' => array(),
        'places.csv|state|links.csv|unknown' => array(),
        'places.csv|missing' => array(),
        'places.csv|' => array(),
        'missing.csv' => array(),
        'bad.csv|state' => array(),
        'red|blue' => array('red', 'blue'),
    );
    foreach (array(new Hook_fields_list(), new Hook_fields_list_multi()) as $hook) {
        $map = new ReflectionMethod($hook, 'get_input_list_map');
        foreach ($cases as $spec => $expected) {
            $field = array('id' => 37, 'cf_default' => $spec, 'cf_options' => '');
            if (array_values($map->invoke($hook, $field)) !== $expected) {
                throw new RuntimeException(get_class($hook) . ' failed for ' . $spec);
            }
        }
    }
    $field['cf_default'] = 'places.csv|state|links.csv|country';
    $multi = new Hook_fields_list_multi();
    if ($multi->render_field_value($field, "WI\nFormer") !== array('WI', 'Former')) {
        throw new RuntimeException('Lost a selected or retired option');
    }
    if (count(get_csv_data_values('places.csv')) !== 3) {
        throw new RuntimeException('Distinct CSV rows lost');
    }
    echo 'Nested CSV checks passed on PHP ' . PHP_VERSION . PHP_EOL;
} finally {
    foreach (array('places.csv', 'links.csv', 'bad.csv') as $file) {
        if (is_file($dir . '/' . $file)) {
            unlink($dir . '/' . $file);
        }
    }
    rmdir($dir);
    rmdir($fixture);
}
