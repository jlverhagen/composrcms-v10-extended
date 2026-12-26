<?php
/** Actual registry/installer/wrapper and Core add_iotd, with inert services only. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $cases = 0; $images = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($ok, $message) { ++$GLOBALS['checks']; if (!$ok) { throw new RuntimeException($message); } }
function cms_version_number() { return 10.0; }
function module_installed($name) { ck($name === 'iotds', 'module dependency'); return $GLOBALS['module_present']; }
function require_lang($name) { ck($name === 'iotds', 'language dependency'); $GLOBALS['effects']['lang'][] = $name; }
function require_css($name) { ck($name === 'iotds', 'style dependency'); $GLOBALS['effects']['css'][] = $name; }
function require_code($name) { ck(in_array($name, array('iotds2', 'uploads', 'images', 'global4', 'sitemap_xml', 'resource_fs'), true), 'named dependency: ' . $name); }
function prevent_double_submit($type, $unused, $caption) { ck($type === 'ADD_IOTD' && $unused === null, 'double-submit service shape'); $GLOBALS['effects']['double_submit'][] = $caption; }
function insert_lang_comcode($key, $value, $priority) { ck(in_array($key, array('i_title', 'caption'), true) && $priority === 2, 'translation service'); return array($key => $value); }
function log_it(...$args) { $GLOBALS['effects']['logs'][] = $args; }
function addon_installed($name) { ck($name === 'commandr', 'optional addon dependency'); return $GLOBALS['commandr']; }
function running_script($name) { ck($name === 'install', 'installer context'); return $GLOBALS['in_installer']; }
function get_mass_import_mode() { return $GLOBALS['mass_import']; }
function generate_resource_fs_moniker(...$args) { $GLOBALS['effects']['monikers'][] = $args; }
function notify_sitemap_node_add(...$args) { $GLOBALS['effects']['sitemap'][] = $args; }
function get_member() { throw new RuntimeException('Purrrr must explicitly supply its guest submitter'); }
class ForumFixture { public function get_guest_id() { return 13; } }
function get_custom_file_base() { return $GLOBALS['root']; }
function db_encode_like($value) { return addcslashes($value, '_%'); }
class DatabaseFixture {
    public function query_select($table, $fields, $filters, $where) {
        ck($table === 'iotd' && $fields === array('url', 'thumb_url') && strpos($where, 'thumb_url LIKE') !== false, 'check either image path');
        return $this->rows;
    }
    public $rows = array();
    public function query_insert($table, $map, $return_id = false) { ck($table === 'iotd' && $return_id === true, 'only captured IOTD insert'); $this->rows[] = $map; return count($this->rows); }
}
function reset_fixture($present = true, $commandr = false, $installer = false, $mass = false) {
    ++$GLOBALS['cases']; $GLOBALS['module_present'] = $present; $GLOBALS['commandr'] = $commandr; $GLOBALS['in_installer'] = $installer; $GLOBALS['mass_import'] = $mass;
    $GLOBALS['SITE_DB'] = new DatabaseFixture(); $GLOBALS['FORUM_DRIVER'] = new ForumFixture();
    $GLOBALS['effects'] = array('lang' => array(), 'css' => array(), 'double_submit' => array(), 'logs' => array(), 'monikers' => array(), 'sitemap' => array());
}
define('SITEMAP_IMPORTANCE_LOW', 1);
require $root . '/sources_custom/iotds2.php';
require $root . '/sources_custom/hooks/systems/addon_registry/purrrr.php';
$r = new Hook_addon_registry_purrrr(); $files = $r->get_file_list();
ck(count($files) === 83 && count(array_unique($files)) === 83, '83 unique payloads');
ck($r->get_version() === 10.0 && $r->get_category() === 'Fun and Games', 'version/category');
ck($r->get_dependencies() === array('requires' => array('iotds'), 'recommends' => array(), 'conflicts_with' => array()), 'IOTD dependency');
foreach (array('get_author', 'get_description', 'get_licence', 'get_default_icon') as $m) { ck($r->$m() !== '', 'registry text'); }
ck($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array() && $r->get_copyright_attribution() === array() && $r->get_applicable_tutorials() === array(), 'registry arrays');
foreach ($files as $file) {
    ck(is_file($root . '/' . $file) && !is_link($root . '/' . $file), 'regular payload');
    if (substr($file, -4) === '.jpg') {
        $size = getimagesize($root . '/' . $file); ck(is_array($size) && $size[0] > 0 && $size[1] > 0 && $size[2] === IMAGETYPE_JPEG, 'native JPEG header');
        $images[] = array('path' => $file, 'width' => $size[0], 'height' => $size[1], 'sha256' => hash_file('sha256', $root . '/' . $file));
    } elseif (substr($file, -5) === '.html') { ck(file_get_contents($root . '/' . $file) === '', 'empty directory index'); }
}
ck(count($images) === 80, '40 original/thumbnail pairs');
foreach (array(false, true) as $present) { foreach (array(null, 0, 1, 10) as $upgrade) {
    reset_fixture($present); $r->install($upgrade); $expected = $present && $upgrade === null ? 40 : 0;
    ck(count($GLOBALS['SITE_DB']->rows) === $expected, 'fresh/dependency/upgrade gate');
    ck(count($GLOBALS['effects']['logs']) === $expected && count($GLOBALS['effects']['sitemap']) === $expected, 'captured downstream effects');
    ck(count($GLOBALS['effects']['css']) === ($expected ? 1 : 0) && count($GLOBALS['effects']['lang']) === ($expected ? 1 : 0), 'fresh install assets only');
} }
$seed_current_counts = array();
foreach (array(false, true) as $commandr) { foreach (array(false, true) as $installer) { foreach (array(false, true) as $mass) {
    reset_fixture(true, $commandr, $installer, $mass); $before = time(); $r->install(); $after = time(); $rows = $GLOBALS['SITE_DB']->rows;
    ck(count($rows) === 40, '40 seed inserts'); $urls = array(); $current = 0;
    foreach ($rows as $index => $row) {
        $urls[] = $row['url']; $current += $row['is_current'];
        ck(in_array($row['url'], $files, true) && in_array($row['thumb_url'], $files, true), 'packaged seed paths');
        ck(basename($row['url']) === basename($row['thumb_url']) && strpos($row['thumb_url'], '/thumbs/') !== false, 'matching thumbnail');
        ck($row['i_title'] !== '' && $row['caption'] !== '' && $row['notes'] === '', 'seed text/notes');
        ck($row['submitter'] === 13 && $row['allow_rating'] === 0 && $row['allow_comments'] === 0 && $row['allow_trackbacks'] === 0, 'explicit guest/feedback flags');
        ck($row['used'] === 0 && $row['date_and_time'] === null && $row['edit_date'] === null && $row['iotd_views'] === 0, 'default history state');
        ck($row['add_date'] >= $before && $row['add_date'] <= $after, 'native timestamp');
        ck($GLOBALS['effects']['logs'][$index] === array('ADD_IOTD', (string)($index + 1), $row['caption']), 'log mapping');
        ck($GLOBALS['effects']['sitemap'][$index] === array('_SEARCH:iotds:view:' . ($index + 1), null, null, SITEMAP_IMPORTANCE_LOW, 'never', false), 'sitemap mapping');
    }
    ck(count(array_unique($urls)) === 40, 'unique seed originals');
    ck($current === 0, 'no current seed');
    ck(count($GLOBALS['effects']['monikers']) === ($commandr && !$installer && !$mass ? 40 : 0), 'Core Commandr context gate');
    $seed_current_counts[] = $current;
} } }
reset_fixture(); $r->add_iotds('fixture.jpg', 'thumb.jpg', 'Title', 'Caption', 'notes', 1, 2, 1, 0); $row = $GLOBALS['SITE_DB']->rows[0];
ck($row['url'] === 'fixture.jpg' && $row['thumb_url'] === 'thumb.jpg' && $row['i_title'] === 'Title' && $row['caption'] === 'Caption' && $row['notes'] === 'notes', 'actual wrapper argument order');
ck($row['allow_rating'] === 1 && $row['allow_comments'] === 2 && $row['allow_trackbacks'] === 1 && $row['is_current'] === 0 && $row['submitter'] === 13, 'wrapper flags');
reset_fixture(); $r->add_iotds(); ck(count($GLOBALS['SITE_DB']->rows) === 1 && $GLOBALS['SITE_DB']->rows[0]['url'] === '', 'legacy default helper call shape');
reset_fixture(); $r->install(); $first = $GLOBALS['SITE_DB']->rows; $r->install(); ck($GLOBALS['SITE_DB']->rows === $first, 'repeat install leaves every row intact');
$GLOBALS['SITE_DB']->rows[0]['is_current'] = 1;
$GLOBALS['SITE_DB']->rows[0]['caption'] = 'Local caption';
$GLOBALS['SITE_DB']->rows[0]['url'] = 'uploads/local.jpg';
$GLOBALS['SITE_DB']->rows[1]['thumb_url'] = 'uploads/local-thumb.jpg';
$edited = $GLOBALS['SITE_DB']->rows;
$r->install();
ck($GLOBALS['SITE_DB']->rows === $edited, 'either retained path protects edits and current selection');
array_pop($GLOBALS['SITE_DB']->rows);
$r->install();
ck(count($GLOBALS['SITE_DB']->rows) === 40 && array_slice($GLOBALS['SITE_DB']->rows, 0, 39) === array_slice($edited, 0, 39), 'resume after an interrupted install');
$snapshot = array($GLOBALS['SITE_DB']->rows, $GLOBALS['effects']); $r->uninstall(); ck($snapshot === array($GLOBALS['SITE_DB']->rows, $GLOBALS['effects']), 'empty uninstall preserves rows/effects');
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'native_image_headers' => count($images), 'images' => $images, 'seed_rows_per_install' => 40, 'seed_current_flags' => 0, 'repeat_fresh_seed_rows' => 40, 'uninstall' => 'no captured DB/effect change', 'diagnostics' => array(), 'limits' => 'Actual addon registry/install/wrapper and actual Core add_iotd with captured DB/translation/double-submit/log/sitemap/Commandr/forum/dependency services. Native PHP file/image-header/hash/time checks only. No real SQL/language storage/deduplication/resource FS/sitemap/CMS addon install/uninstall/file deletion/loader/FPM/browser/display/security or image-rights acceptance. See #196 for installed evidence and provenance limitations.')) . "\n";
