<?php
/** CLI only. Run with the Core checkout directory as the sole argument. */
if (PHP_SAPI !== 'cli') {
    exit(2);
}
$root = $argv[1];
require $root . '/sources/locations.php';
require $root . '/sources_custom/locations/us.php';
require $root . '/sources_custom/cpf_install.php';
require $root . '/sources/cns_forum_driver_helper_install.php';

function user_lang() { return 'EN'; }
function fallback_lang() { return 'EN'; }
function get_charset() { return 'utf-8'; }
function require_lang($name) {}
function require_code($name) {}
function cns_require_all_forum_stuff() {}

function check_field($ok)
{
    if (!$ok) {
        throw new RuntimeException('Unexpected custom field operation');
    }
}

class RegionFieldFixture
{
    public $connection;
    public $fields = array();

    public function __construct()
    {
        $this->connection = $this;
    }

    public function install_create_custom_field(...$args)
    {
        return _helper_install_create_custom_field($this, ...$args);
    }

    public function translate_field_ref($field)
    {
        return $field;
    }

    public function query_select_value_if_there($table, $field, $where)
    {
        check_field(($table === 'f_custom_fields') && ($field === 'id'));
        return isset($this->fields[$where['cf_name']]) ? 1 : null;
    }
}

function cns_make_custom_field($name, $locked, $description, $default, $viewable, $show, $settable, $encrypted, $type, ...$rest)
{
    $driver = $GLOBALS['FORUM_DRIVER'];
    check_field(!isset($driver->fields[$name]));
    $driver->fields[$name] = func_get_args();
    return count($driver->fields);
}

init__locations();
foreach (array(false, true) as $existing) {
    $FORUM_DRIVER = new RegionFieldFixture();
    if ($existing) {
        $custom = array('short_text', 'custom default', 'custom visibility');
        $FORUM_DRIVER->fields['cms_state'] = $custom;
    }
    install_address_fields();
    $fields = $FORUM_DRIVER->fields;
    check_field(count($fields) === 6);
    $state = $fields['cms_state'];
    if ($existing) {
        check_field($state === $custom);
    } else {
        check_field(($state[8] === 'list') && (count(explode('|', $state[3])) === 52));
        check_field(str_starts_with($state[3], '=(Outside USA)|') && str_contains($state[3], '|WI=Wisconsin'));
    }
    install_address_fields();
    check_field($FORUM_DRIVER->fields === $fields);
}
echo PHP_VERSION . " fresh, customized and repeated field creation passed (simulated storage)\n";

// Read stock files only. Simulate a missing or competing registration at
// each registry path so newly added files cannot silently escape the guard.
function get_file_base() { return $GLOBALS['root']; }
function get_custom_file_base() { return get_file_base(); }
require $root . '/sources/addons2.php';
require $root . '/sources_custom/hooks/systems/addon_registry/world_regions.php';

$SITE_DB = new class {
    public $target;
    public $replacement;

    public function query_select($table, $columns, $where, $order, $limit)
    {
        check_field($table === 'addons_files' && $columns === array('addon_name'));
        return ($where['filename'] === $this->target) ? $this->replacement : array(array('addon_name' => 'world_regions'));
    }
};
check_field(world_regions_file_conflict() === null);
foreach ((new Hook_addon_registry_world_regions())->get_file_list() as $path) {
    $SITE_DB->target = $path;
    foreach (array(array(), array(array('addon_name' => 'other')), array(array('addon_name' => 'world_regions'), array('addon_name' => 'other'))) as $owners) {
        $SITE_DB->replacement = $owners;
        if (world_regions_file_conflict() !== $path) {
            throw new RuntimeException('Missing ownership guard for ' . $path);
        }
    }
}
echo "World Regions ownership checks passed\n";
