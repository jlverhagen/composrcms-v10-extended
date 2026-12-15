<?php
// Private FastCGI only. Keep outside every served tree.
namespace W15Stream;
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || basename($dir) !== 'profile-8'.PHP_MINOR_VERSION ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'w15.invalid' || !empty($_COOKIE) ||
    !in_array($phase, ['empty','core','custom','repeat'], true)) exit('isolation');
$test = new \mysqli('localhost','composr','','w15trickstr');
if ($test->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('db');
$test->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
if (\get_option('site_closed') !== '1' || !\addon_installed('installprofile_generator')) exit('fixture');
foreach ([$GLOBALS['SITE_DB'], $GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath, @@skip_networking AS offline')[0];
    if ($info['dbname'] !== 'w15trickstr' || $info['basepath'] !== $dir.'/db/' || !$info['offline']) exit('database');
}
$path = __DIR__.'/adminzone/pages/minimodules_custom/installprofile_generator.php';
$source = file_get_contents($path);
if (hash('sha256', $source) !== 'da61ea5df91132c6e69f2c8690972b62aaeabd4f2d081c2ccfb7741fbee5070b') exit('source');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $file, $line) {
    if (error_reporting() & $n) throw new \ErrorException($s, 0, $n, $file, $line);
    return false;
});
foreach (['addons2','zones','zones2','comcode_compiler','config2','tar'] as $dep) \require_code($dep);
$GLOBALS['SITE_INFO']['prefer_direct_code_call'] = '0';
$GLOBALS['fixture_root'] = $dir.'/synthetic-'.$phase;
$GLOBALS['fixture_options'] = ['site_name'=>'W15 Synthetic'];
if ($phase !== 'empty') {
    $GLOBALS['fixture_options'] += ['w15_colour'=>'blue','w15_same'=>'default','site_closed'=>'1'];
}
function get_custom_file_base() { return $GLOBALS['fixture_root']; }
function get_file_base() { return $GLOBALS['fixture_root']; }
function get_site_default_lang() { return 'EN'; }
function get_option($name) { return $GLOBALS['fixture_options'][$name] ?? throw new \LogicException('option'); }
function get_default_option($name) { return $name === 'w15_same' ? 'default' : ''; }
function find_installed_addons() { return [['name'=>'news']]; }
function find_available_addons($full) { return [['name'=>'points']]; }
function find_all_hooks($type, $name) {
    if ($type !== 'modules' || $name !== 'admin_setupwizard') throw new \LogicException('discovery');
    return count($GLOBALS['fixture_options']) > 1 ? ['w15_fixture'=>true] : [];
}
final class ProfileDB {
    public function __construct(private $db) {}
    public function query_select($table, ...$args) {
        if ($table === 'config') return array_map(fn($k)=>['c_name'=>$k], array_keys($GLOBALS['fixture_options']));
        return $this->db->query_select($table, ...$args);
    }
    public function __call($name, $args) { return $this->db->$name(...$args); }
}
$root = get_file_base();
if (!mkdir($root, 0700)) exit('root');
if ($phase !== 'empty') {
    $hook = $root.'/sources_custom/hooks/modules/admin_setupwizard';
    mkdir($hook, 0700, true);
    file_put_contents($hook.'/w15_fixture.php', "<?php\nclass Hook_admin_setupwizard_w15_fixture\n{\n    public function get_current_settings()\n    {\n        return array('w15_layout'=>'wide');\n    }\n}\n");
    mkdir($root.'/pages/comcode/EN', 0700, true);
    file_put_contents($root.'/pages/comcode/EN/start.txt', '[block max="3"]main_news[/block]');
    if ($phase !== 'core') {
        mkdir($root.'/pages/comcode_custom/EN', 0700, true);
        file_put_contents($root.'/pages/comcode_custom/EN/start.txt', '[block max="7"]main_news[/block]');
    }
}
$GLOBALS['SITE_DB'] = new ProfileDB($GLOBALS['SITE_DB']);
eval('namespace W15Stream;'.substr($source, 5));
throw new \LogicException('missing exit');
