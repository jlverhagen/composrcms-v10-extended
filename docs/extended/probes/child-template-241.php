<?php
/** Exercise the actual template guard with a private directory and synthetic ownership. */
if (PHP_SAPI !== 'cli') {
    exit(2);
}
function get_file_base() { return $GLOBALS['scratch']; }
function get_custom_file_base() { return get_file_base(); }
$scratch = sys_get_temp_dir() . '/children241-' . bin2hex(random_bytes(12));
if (!mkdir($scratch, 0700)) {
    exit(2);
}
$root = dirname(__DIR__, 3);
require $root . '/sources/addons2.php';
$SITE_DB = new class {
    public $rows = [];
    public function query_select($table, $fields, $where, $order, $limit) {
        if ($table !== 'addons_files' || $where !== ['filename' => $GLOBALS['path']] || $limit !== 2) {
            throw new RuntimeException('Unexpected ownership query');
        }
        return $this->rows;
    }
};
$path = 'themes/default/templates_custom/BLOCK_MAIN_COMCODE_PAGE_CHILDREN.tpl';
$file = $scratch . '/' . $path;
$owner = ['addon_name' => 'wordpress_style_page_children'];
$other = ['addon_name' => 'another_addon'];
$checks = 0;
function check_children_template($blocked) {
    global $path, $checks;
    ++$checks;
    if (wordpress_style_page_children_template_conflict() !== ($blocked ? $path : null)) {
        throw new RuntimeException('Unexpected template decision ' . $checks);
    }
}
mkdir(dirname($file), 0700, true);
check_children_template(false);
copy($root . '/' . $path, $file);
check_children_template(true);
$SITE_DB->rows = [$other];
check_children_template(true);
$SITE_DB->rows = [$owner, $other];
check_children_template(true);
$SITE_DB->rows = [$owner];
check_children_template(false);
file_put_contents($file, "local edit\n", FILE_APPEND);
check_children_template(true);
unlink($file);
if (DIRECTORY_SEPARATOR === '/') {
    symlink($root . '/' . $path, $file);
    check_children_template(true);
    unlink($file);
}
for ($dir = dirname($file); $dir !== $scratch; $dir = dirname($dir)) {
    rmdir($dir);
}
rmdir($scratch);
echo PHP_VERSION . ' passed ' . $checks . " child template checks\n";
