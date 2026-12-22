<?php
// Standalone CLI regression for Core #133. No installed site or database needed.
if (PHP_SAPI !== 'cli') {
    exit;
}

require dirname(__DIR__, 2) . '/sources_custom/tutorials.php';
init__tutorials();

function get_custom_file_base() { return $GLOBALS['fixture']; }
function do_lang_tempcode($key) { return $key; }
function warn_exit($message) { throw new LogicException($message); }
function build_url($params) { return $params['page']; }
function static_evaluate_tempcode($url) { return $url; }
function looks_like_url($url) { return true; }
function find_theme_image($name) { return $name; }
function get_table_prefix() { return ''; }
function db_string_equal_to($key, $value) { return ''; }
function db_cast($key, $type) { return $key; }
function list_to_map($field, $rows) { return array_column($rows, null, $field); }
function require_code($name) {}
function cms_file_put_contents_safe($path, $data, $flags) {}
define('FILE_WRITE_FIX_PERMISSIONS', 1);
define('FILE_WRITE_SYNC_FILE', 2);

function check_tutorial($ok, $message)
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$GLOBALS['SITE_DB'] = new class {
    public $calls = 0;

    public function query_select($table)
    {
        $this->calls++;
        $stats = array('t_views' => 7, 'rating' => null, 'rating_recent' => null, 'likes' => 0, 'likes_recent' => 0);
        switch ($table) {
            case 'tutorials_external_tags':
                return array(array('t_id' => 42, 't_tag' => 'example'));
            case 'tutorials_external t':
                return array($stats + array(
                    'id' => 42, 't_title' => 'External', 't_summary' => '', 't_author' => 'Sam',
                    't_media_type' => 'video', 't_difficulty_level' => 'regular', 't_pinned' => 0,
                    't_url' => 'https://example.invalid/', 't_icon' => 'https://example.invalid/icon',
                    't_add_date' => 1, 't_edit_date' => null,
                ));
            case 'tutorials_internal t':
                return array($stats + array('t_page_name' => 'sup_example'));
        }
        throw new RuntimeException($table);
    }
};

$fixture = sys_get_temp_dir() . '/tutorial-' . bin2hex(random_bytes(8));
$dir = $fixture . '/docs/pages/comcode_custom/EN';
check_tutorial(mkdir($dir, 0700, true), 'fixture directory');
$files = array('sup_example.txt', 'panel_top.txt', 'notes.md', '42.txt');
try {
    foreach ($files as $file) {
        check_tutorial(file_put_contents($dir . '/' . $file, '[title sub="Written by Sam"]Composr Tutorial: Example[/title]{$SET,tutorial_tags,document,novice,example}') !== false, 'fixture document');
    }
    foreach (array('unpublished', 'panel_top', 'notes') as $name) {
        try {
            get_tutorial_metadata($name);
            throw new RuntimeException('Expected missing resource for ' . $name);
        } catch (LogicException $e) {
            check_tutorial($e->getMessage() === 'MISSING_RESOURCE', 'wrong error');
        }
    }
    check_tutorial($GLOBALS['SITE_DB']->calls === 0, 'unexpected query for missing document');
    $list = list_tutorials();
    check_tutorial(count($list) === 2, 'tutorial count');
    check_tutorial($list[0]['name'] === '42' && $list[0]['title'] === 'External', 'external ID');
    $doc = get_tutorial_metadata('sup_example');
    check_tutorial($list['sup_example'] === $doc, 'direct and listed metadata differ');
    check_tutorial($doc['title'] === 'Example' && $doc['author'] === 'Sam' && $doc['views'] === 7 && $doc['difficulty_level'] === 'novice', 'internal metadata');
    echo 'PHP ', PHP_VERSION, " tutorial metadata OK\n";
} finally {
    foreach ($files as $file) {
        if (is_file($dir . '/' . $file)) {
            unlink($dir . '/' . $file);
        }
    }
    while ($dir !== $fixture) {
        rmdir($dir);
        $dir = dirname($dir);
    }
    rmdir($fixture);
}
