<?php
// Run with PHP CLI against the checkout. The temporary fixture represents a fresh home.
if (PHP_SAPI !== 'cli') {
    exit;
}
error_reporting(E_ALL);
set_error_handler(function ($level, $message) {
    if (error_reporting() & $level) {
        throw new RuntimeException($message);
    }
});
function check164($test, $label)
{
    if (!$test) {
        throw new RuntimeException($label);
    }
}
function get_file_base() { return $GLOBALS['root164']; }
function get_custom_file_base() { return get_file_base(); }
function get_site_default_lang() { return 'EN'; }
function get_value($key) { return $GLOBALS['settings164'][$key] ?? null; }
function set_value($key, $value) { $GLOBALS['settings164'][$key] = $value; }
function fix_permissions($path) {}
function sync_file($path) {}
function get_forum_type() { return 'cns'; }
function addon_installed($name) { return $name !== $GLOBALS['missing164']; }
$SITE_DB = new class {
    public function query_select_value($table, $field, $where) { return 'start'; }
    public function query_select_value_if_there($table, $field, $where) { return $where['c_name']; }
};
$src = dirname(__DIR__, 3);
require $src . '/sources/setupwizard.php';
$profiles = array(
    'knowledge_base' => 'search', 'club_nonprofit' => 'calendar',
    'blog' => 'news', 'community' => 'forum_blocks', 'infosite' => 'catalogues',
    'minimalistic' => null, 'portfolio' => 'galleries', 'shopping' => 'shopping',
);
foreach ($profiles as $id => $dependency) {
    $root164 = sys_get_temp_dir() . '/starter164-' . bin2hex(random_bytes(8));
    mkdir($root164, 0700);
    mkdir($root164 . '/pages/comcode/EN', 0700, true);
    mkdir($root164 . '/pages/comcode_custom/EN', 0700, true);
    $stock = $root164 . '/pages/comcode/EN/start.txt';
    $target = setupwizard_starter_path();
    file_put_contents($stock, 'original');
    $class = 'Hook_admin_setupwizard_installprofiles_' . $id;
    require $src . '/sources/hooks/modules/admin_setupwizard_installprofiles/' . $id . '.php';
    $hook = new $class();
    check164(!str_contains($hook->homepage(), '://'), 'no external resources');
    if (!in_array($id, array('knowledge_base', 'club_nonprofit'))) {
        check164(method_exists($hook, 'get_addon_list') && method_exists($hook, 'default_blocks'), 'classic profile retained');
    }
    $settings164 = array();
    $missing164 = null;
    check164(setupwizard_starter_create($hook) === 'STARTER_LOCKED', 'upgrade');
    set_value('starter_home_baseline', hash_file('sha256', $stock));
    set_value('setupwizard_completed', '1');
    check164(setupwizard_starter_create($hook) === 'STARTER_LOCKED', 'completed');
    unset($settings164['setupwizard_completed']);
    file_put_contents($stock, 'edited');
    check164(setupwizard_starter_create($hook) === 'STARTER_LOCKED', 'stock edit');
    file_put_contents($stock, 'original');
    if ($dependency !== null) {
        $missing164 = $dependency;
        check164(setupwizard_starter_create($hook) === 'STARTER_MISSING' && !file_exists($target), 'missing dependency');
        $missing164 = null;
    }
    check164(setupwizard_starter_problem($hook) === null, 'review');
    file_put_contents($target, 'editor');
    check164(setupwizard_starter_create($hook) === 'STARTER_LOCKED' && file_get_contents($target) === 'editor', 'late edit');
    unlink($target);
    check164(setupwizard_starter_create($hook) === null, 'first write');
    check164(file_get_contents($target) === $hook->homepage() . "\n", 'exact page');
    check164(setupwizard_starter_create($hook) === 'STARTER_LOCKED', 'duplicate');
    unlink($target);
    check164(setupwizard_starter_create($hook) === 'STARTER_LOCKED', 'removed override');
    check164(file_get_contents($stock) === 'original', 'stock unchanged');
    unlink($stock);
    foreach (array('/pages/comcode/EN', '/pages/comcode', '/pages/comcode_custom/EN', '/pages/comcode_custom', '/pages', '') as $suffix) {
        rmdir($root164 . $suffix);
    }
    echo PHP_VERSION . ' ' . $id . " passed\n";
}
