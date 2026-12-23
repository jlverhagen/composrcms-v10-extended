<?php
// Run with php tools/extended/test_bulk_addons.php. No installed site or real archive.
if (PHP_SAPI !== 'cli') {
    exit(2);
}
error_reporting(E_ALL);
set_error_handler(function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});

function check_bulk($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

class BulkFixtureDB
{
    public $versions = array();
    public $owned = array();
    public $registrations = 0;

    public function query_select_value_if_there($table, $field, $where)
    {
        $addon = $where['addon_name'];
        return isset($this->versions[$addon]) ? $addon : null;
    }

    public function query_select($table, $fields, $where)
    {
        $addon = $where['addon_name'];
        if ($table === 'addons') {
            return isset($this->versions[$addon]) ? array($this->versions[$addon]) : array();
        }
        check_bulk($table === 'addons_files', 'unexpected query');
        return array_map(function ($path) {
            return array('filename' => $path);
        }, $this->owned[$addon] ?? array());
    }

    public function query_delete($table, $where)
    {
        check_bulk(!isset($this->versions[$where['addon_name']]), 'destructive reinstall');
    }

    public function query_insert($table, $data)
    {
        if ($table === 'addons') {
            ++$this->registrations;
            $this->versions[$data['addon_name']] = $data;
        } else {
            check_bulk($table === 'addons_files', 'unexpected insert');
            foreach ($data['filename'] as $i => $path) {
                $this->owned[$data['addon_name'][$i]][] = $path;
            }
        }
    }
}

function fixture_files($addon)
{
    return array('sources_custom/hooks/systems/addon_registry/' . $addon . '.php', $addon . '.css', $addon . '.js');
}
function get_file_base() { return __DIR__ . '/nonexistent_fixture'; }
function get_custom_file_base() { return get_file_base(); }
function require_code($name) {}
function require_lang($name) {}
function site_maintenance_lock_engage() {}
function site_maintenance_lock_disengage() {}
function destrictify() {}
function set_mass_import_mode() {}
function find_all_zones() { return array(); }
function get_option($key) { return '0'; }
function filter_naughty($name) { return $name; }
function tar_open($path, $mode) { return basename($path, '.tar'); }
function tar_get_file($tar, $name) { return ($name === 'addon.inf') ? array('data' => $tar) : null; }
function better_parse_ini_file($path, $name) { return array('name' => $name, 'files' => array('not-in-archive')); }
function tar_get_directory($tar) { return array_map(function ($p) { return array('path' => $p); }, fixture_files($tar)); }
function tar_extract_to_folder($tar, $path, $overwrite, $files) { $GLOBALS['disk'][$tar] = true; }
function tar_close($tar) {}
function addon_installed($name) { return isset($GLOBALS['disk'][$name]); }
function read_addon_info($name)
{
    return array('author' => '', 'organisation' => '', 'version' => '10', 'category' => '',
        'copyright_attribution' => array(), 'licence' => '', 'description' => '', 'files' => fixture_files($name));
}
function collapse_1d_complexity($field, $rows) { return array_column($rows, $field); }
function erase_comcode_page_cache() {}
function erase_block_cache() {}
function erase_persistent_cache() {}
function erase_cached_templates() {}
function erase_cached_language() {}
function log_it($code, $name) {}
define('TEMPLATE_DECACHE_WITH_ADDON', 1);
$SITE_DB = new BulkFixtureDB();
require dirname(__DIR__, 2) . '/sources/addons2.php';

$partial = array_slice(fixture_files('alpha'), 0, 2);
install_addon('alpha.tar', $partial, true, false);
install_addon('beta.tar', null, true, false);
check_bulk($SITE_DB->registrations === 0, 'premature registration');
install_addon('beta.tar', null, false, true);
install_addon('alpha.tar', $partial, false, true);
check_bulk($SITE_DB->owned['alpha'] === $partial, 'partial file selection');
check_bulk(addon_info_for_removal('alpha')['files'] === $partial, 'unowned file included in removal');
check_bulk($SITE_DB->owned['beta'] === fixture_files('beta'), 'second archive');
install_addon('alpha.tar', array('alpha.js'), true, false);
install_addon('alpha.tar', array('alpha.js'), false, true);
install_addon('alpha.tar', array('alpha.js'));
check_bulk($SITE_DB->owned['alpha'] === fixture_files('alpha'), 'upgrade ownership or duplicate');
install_addon('gamma.tar');
check_bulk($SITE_DB->registrations === 3 && $SITE_DB->owned['gamma'] === fixture_files('gamma'), 'single pass');
$disk['legacy'] = true;
install_addon('legacy.tar', null, true, false);
install_addon('legacy.tar', null, false, true);
check_bulk($SITE_DB->registrations === 3, 'pre-existing registry must not trigger reinstall');
echo PHP_VERSION . " bulk addon checks passed\n";
