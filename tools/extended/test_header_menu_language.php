<?php
// Standalone CLI regression check. Exercise real configuration reads with in-memory rows.
if (PHP_SAPI !== 'cli') {
    exit;
}

require dirname(__DIR__, 2) . '/sources/config.php';
require dirname(__DIR__, 2) . '/sources/config2.php';
require dirname(__DIR__, 2) . '/sources/hooks/systems/config/header_menu_call_string.php';

const HEADER_OPTION = 'header_menu_call_string';

function get_file_base() { return dirname(__DIR__, 2); }
function require_code($name) {}
function filter_naughty($name) { return $name; }
function object_factory($class) { return new $class(); }
function multi_lang_content() { return $GLOBALS['multilingual']; }
function persistent_cache_get($key) { return []; }
function list_to_map($key, $rows) { return array_column($rows, null, $key); }
function do_lang($key)
{
    if ($key !== 'HOME') {
        throw new RuntimeException($key);
    }
    return $GLOBALS['label'];
}

$IN_MINIKERNEL_VERSION = false;
$PERSISTENT_CACHE = null;
$SMART_CACHE = new class {
    public function get($key)
    {
        return ($key === 'CONFIG_OPTIONS') ? [HEADER_OPTION => 'stale flattened value'] : null;
    }

    public function append(...$args) {}
};
$SITE_DB = new class {
    public $row;

    public function query_select($table, $fields, ...$args)
    {
        if ($table !== 'config') {
            throw new RuntimeException($table);
        }
        return [array_intersect_key($this->row, array_flip($fields))];
    }
};

$label = 'Inicio';
$stock = get_default_option(HEADER_OPTION);
$cases = 0;
foreach ([false, true] as $multilingual) {
    foreach ([[0, $stock], ['0', $stock], [1, $stock], [1, 'club_menu'], [1, ''], [null, 'legacy_menu']] as [$saved, $value]) {
        $SITE_DB->row = ['c_name' => HEADER_OPTION, 'c_value' => $value, 'c_needs_dereference' => 0];
        if ($saved !== null) {
            $SITE_DB->row['c_set'] = $saved;
        }
        init__config();
        foreach (['Home', 'முகப்பு', 'Inicio', 'Home'] as $label) {
            $expected = (($saved === 0) || ($saved === '0')) ? str_replace('title=Inicio,', 'title=' . $label . ',', $stock) : $value;
            if (get_option(HEADER_OPTION) !== $expected) {
                throw new RuntimeException('Unexpected header in case ' . $cases);
            }
            $cases++;
        }
    }
}
echo "PASS $cases header lookups\n";
