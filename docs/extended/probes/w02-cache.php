<?php
/** Isolate the Core category preload function with fixed permission rows. */
if (PHP_SAPI !== 'cli') exit(2);
error_reporting(E_ALL);
$diagnostics = [];
set_error_handler(static function ($level,$message,$file,$line) use (&$diagnostics) {
    if ($level !== E_DEPRECATED || stripos($message,'null') === false || stripos($message,'offset') === false) {
        throw new ErrorException($message,0,$level,$file,$line);
    }
    $diagnostics[] = $message;
});
function _get_where_clause_groups($member) { return 'group_id=3'; }
function db_string_equal_to($key,$value) { return $key."='".$value."'"; }
$SITE_DB = $FORUM_DB = new class {
    public int $reads = 0;
    public function get_table_prefix() { return 'cms_'; }
    public function query_value_if_there($sql) { return 1; }
    public function query($sql,...$args) {
        ++$this->reads;
        return [['module_the_name'=>'news','category_name'=>'42']];
    }
};
$source = file_get_contents($argv[1]);
$start = strpos($source,'function load_up_all_module_category_permissions(');
if ($start === false) exit(2);
eval(substr($source,$start,strpos($source,"\n}",$start)+2-$start));
foreach ([null,'news','forums'] as $module) {
    foreach ([3,4] as $member) {
        $before = $SITE_DB->reads;
        load_up_all_module_category_permissions($member,$module);
        load_up_all_module_category_permissions($member,$module);
        if ($SITE_DB->reads !== $before+1 ||
            empty($LOADED_ALL_CATEGORY_PERMISSIONS_FOR_CACHE[$module ?? ''][$member]) ||
            empty($CATEGORY_ACCESS_CACHE[$member][($module ?? 'news').'/42'])) exit(3);
    }
}
if (count($LOADED_ALL_CATEGORY_PERMISSIONS_FOR_CACHE) !== 3) exit(4);
echo PHP_VERSION.' '.$SITE_DB->reads.' reads '.count($diagnostics)." diagnostics\n";
if ($diagnostics && ($argv[2] ?? '') !== 'baseline') exit(5);
