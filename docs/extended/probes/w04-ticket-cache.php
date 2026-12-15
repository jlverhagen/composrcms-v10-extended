<?php
/** Offline cache regression. No real forum, credentials or database. */
if (PHP_SAPI !== 'cli') exit(2);
error_reporting(E_ALL);
$diagnostics = 0;
set_error_handler(static function ($level,$message,$file,$line) use (&$diagnostics) {
    if ($level !== E_DEPRECATED || stripos($message,'null') === false || stripos($message,'offset') === false) {
        throw new ErrorException($message,0,$level,$file,$line);
    }
    ++$diagnostics;
});
function get_option($name) { return $name === 'ticket_forum_name' ? 'root' : '1'; }
function get_forum_type() { return 'cns'; }
function db_get_first_id() { return 1; }
function require_code($name) {}
function get_translated_text($value) { return 'type'.$value; }
$FORUM_DRIVER = $SITE_DB = $FORUM_DB = new class {
    public int $lookups = 0;
    public function forum_id_from_name($name) { ++$this->lookups; return 9; }
    public function query_select_value(...$args) { return 3; }
    public function get_username($id) { return 'user'.$id; }
    public function query_select_value_if_there($table,$field,$where) { return $where['id']; }
    public function query_select($table,$fields,$where,...$args) {
        return [['id'=>$where['f_parent_forum']*10+(int)substr($where['f_name'],4)]];
    }
};
$src = file_get_contents($argv[1]);
foreach (['get_ticket_forum_id','is_ticket_forum'] as $name) {
    $start = strpos($src,'function '.$name.'(');
    if ($start === false) exit(2);
    eval(substr($src,$start,strpos($src,"\n}",$start)+2-$start));
}
$checks = 0;
foreach ([null,0,3] as $member) {
    foreach ([null,0,4] as $type) {
        $expected = $member === null ? 9 : 90+$member;
        if ($type !== null) $expected = $expected*10+$type;
        for ($i=0;$i<2;$i++) {
            if (get_ticket_forum_id($member,$type) !== $expected) exit(3);
            ++$checks;
        }
    }
}
foreach ([null,9,null,9] as $id) {
    if (is_ticket_forum($id) !== ($id === 9)) exit(4);
    ++$checks;
}
if ($FORUM_DRIVER->lookups !== 9) exit(5);
echo PHP_VERSION." $checks checks $diagnostics diagnostics\n";
if ($diagnostics && ($argv[2] ?? '') !== 'baseline') exit(6);
