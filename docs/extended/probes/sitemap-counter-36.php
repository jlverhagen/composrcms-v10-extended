<?php
// CLI only. Exercise the actual sitemap counter with an in-memory database double.
if (PHP_SAPI !== 'cli' || $argc !== 3) exit(2);
error_reporting(E_ALL);
set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
require $argv[1] . '/sources/sitemap_xml.php';
function running_script($name) { return false; }
function require_code($name) {}
function page_link_decode($link) { return ['', []]; }
init__sitemap_xml();
$mode = $argv[2];
$expected = match ($mode) {
    'empty' => [0, 0, 1],
    'integer', 'numeric' => [10, 10, 11],
    'partial' => ['9', 10, 10],
};
$SITE_DB = new class {
    public array $sets = [];
    public function table_exists($name) { return true; }
    public function query_select_value($table, $column) { return 1; }
    public function query_select($table, $columns) {
        return $GLOBALS['mode'] === 'partial' ? [['set_number'=>'9', 'cnt'=>'249']] : [];
    }
    public function query_select_value_if_there($table, $column) {
        return match ($GLOBALS['mode']) { 'empty'=>null, 'numeric'=>'9', 'integer'=>9 };
    }
    public function query_delete($table, $where) {}
    public function query_insert($table, $row) { $this->sets[] = $row['set_number']; }
};
ob_start();
for ($i = 0; $i <= URLS_PER_SITEMAP_SET; $i++) {
    notify_sitemap_node_add('test:' . $i, null, null, null, null, false);
}
$output = ob_get_clean();
$x = $SITE_DB->sets;
if ($output !== '' || count($x) !== 251 || [$x[0], $x[249], $x[250]] !== $expected) {
    throw new RuntimeException('Unexpected counter or output');
}
echo PHP_VERSION . ' ' . $mode . " passed\n";
