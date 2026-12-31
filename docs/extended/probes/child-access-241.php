<?php
// Run the real block with synthetic rows. Record every page resolution, title read and include.
if (PHP_SAPI !== 'cli') {
    exit(2);
}
require dirname(__DIR__, 3) . '/sources/blocks/main_comcode_page_children.php';
error_reporting(E_ALL);
set_error_handler(static function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});

function check241($ok)
{
    if (!$ok) {
        throw new RuntimeException('Failed assertion at line ' . debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0]['line']);
    }
    ++$GLOBALS['checks'];
}
function get_member() { return 100; }
function has_privilege($id, $name) { return $GLOBALS['review']; }
function addon_installed($name) { return $name === 'unvalidated'; }
function has_actual_page_access($member, $page, $zone) { return !in_array("$zone:$page", $GLOBALS['denied'], true); }
function _request_page($page, $zone)
{
    $GLOBALS['resolved'][] = "$zone:$page";
    return match ($page) {
        'missing' => false,
        'module' => ['MODULES', $zone],
        'redirect' => ['REDIRECT'],
        'moved' => ['COMCODE_CUSTOM', 'elsewhere'],
        default => ['COMCODE_CUSTOM', $zone],
    };
}
function require_code($name) { check241($name === 'urls2'); }
function get_option($name) { return '1'; }
function get_translated_text($id) { return $id; }
function titleify($page) { return ucfirst($page); }
function sort_maps_by(&$rows, $order) { $rows = array_values($rows); }
function do_template($name, $args) { return $args['CHILDREN']; }
function set_execution_context($get, $zone, $script = 'index', $clear = false, $routing = null)
{
    $prev = $GLOBALS['context'];
    $GLOBALS['context'] = [$get, $zone, $script, $routing ?? true];
    return $prev;
}
function push_output_state() { ++$GLOBALS['depth']; }
function restore_output_state() { --$GLOBALS['depth']; }
function request_page($name, $required, $zone, $type, $included)
{
    check241($included && !$required && $GLOBALS['depth'] === 1);
    check241($GLOBALS['context'][0]['page'] === $name && $GLOBALS['context'][1] === $zone);
    $GLOBALS['loaded'][] = "$zone:$name";
    if ($GLOBALS['interrupt']) {
        throw new LogicException('Synthetic include failure');
    }
}
class ChildRows241
{
    public function query_select($table, $fields, $where)
    {
        $rows = [];
        foreach (['site:parent','site:same','other:same','other:private','site:missing','site:redirect',
                  'site:module','site:moved','site:draft','site:cold'] as $key) {
            [$zone, $page] = explode(':', $key);
            if (($where['the_zone'] ?? $zone) !== $zone || ($page === 'draft' && isset($where['p_validated']))) {
                continue;
            }
            $rows[] = ['the_page' => $page, 'the_zone' => $zone, 'p_order' => count($rows)];
        }
        return $rows;
    }
    public function query_select_value_if_there($table, $field, $where)
    {
        check241($where['the_theme'] === 'example');
        $key = $where['the_zone'] . ':' . $where['the_page'];
        $GLOBALS['titles'][] = $key;
        return $where['the_page'] === 'cold' ? null : $key;
    }
}

$FORUM_DRIVER = new class {
    public function get_theme() { return 'example'; }
};
$SITE_DB = new ChildRows241();
$checks = $depth = 0;
$review = $interrupt = false;
$denied = ['other:private', 'site:same'];
$loaded = $titles = $resolved = [];
$context = $original = [['page' => 'outer', 'keep_example' => '1'], 'adminzone', 'outer', false];
$block = new Block_main_comcode_page_children();
check241($block->caching_environment() === null);
$rows = $block->run(['zone' => '_SEARCH', 'param' => 'folder']);
check241(array_column($rows, 'TITLE') === ['site:parent', 'other:same', 'Cold']);
check241($rows[1]['ZONE'] === 'other');
check241(!array_intersect($denied, $resolved));
check241($titles === ['site:parent','other:same','site:cold','site:cold']);
check241($loaded === ['site:cold'] && $depth === 0 && $context === $original);
$review = true;
$denied = ['site:cold'];
$rows = $block->run(['zone' => 'site', 'param' => 'parent']);
check241(array_column($rows, 'TITLE') === ['site:same', 'site:draft']);
check241($loaded === ['site:cold']);
$denied = [];
$interrupt = true;
try {
    $block->run(['zone' => 'site', 'param' => 'parent']);
    check241(false);
} catch (LogicException $e) {
    check241($context === $original && $depth === 0);
}
echo PHP_VERSION . " passed $checks child access checks\n";
