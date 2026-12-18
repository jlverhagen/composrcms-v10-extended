<?php
// CLI only. Exercise the stock accounting functions with in-memory balances.
if (PHP_SAPI !== 'cli') exit;
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) { throw new ErrorException($s, 0, $n, $f, $l); });
require dirname(__DIR__, 3).'/sources/points.php';
require dirname(__DIR__, 3).'/sources/points2.php';
function require_lang($name) {}
function require_code($name) {}
function is_guest($id) { return $id === 1; }
function has_privilege($id, $name) { return true; }
function get_option($key, $optional = false) { return $key === 'points_joining' ? '100' : '0'; }
function get_forum_type() { return 'fixture'; }
function insert_lang_comcode($key, $value, $level) { return [$key => $value]; }
$FORUM_DRIVER = new class {
    public $fields = [2 => ['points_used' => 4]];
    function get_custom_fields($id) { return $this->fields[$id] ?? []; }
    function set_custom_field($id, $key, $value) { $this->fields[$id][$key] = $value; }
    function get_post_count($id) { return 0; }
    function get_member_join_timestamp($id) { return time(); }
    function get_guest_id() { return 1; }
    function get_username($id, $display = false) { return 'Synthetic'; }
    function get_member_email_allowed($id) { return false; }
};
$SITE_DB = new class {
    public $rows = [];
    function query_insert($table, $row) { $this->rows[$table][] = $row; }
    function query_select($table, $fields, $where) { return [$this->rows[$table][$where['id']]]; }
    function query_delete($table, $where) { unset($this->rows[$table][$where['id']]); }
};
function balance159($gross, $net) {
    if (total_points(2) !== $gross || available_points(2) !== $net) throw new RuntimeException("Expected $gross / $net");
}
init__points();
balance159(100, 96);
system_gift_transfer('monthly', 5, 2);
balance159(105, 101);
give_points(3, 2, 3, 'gift', true, false);
balance159(108, 104);
charge_member(2, 7, 'purchase');
balance159(108, 97);
reverse_point_gift_transaction(1);
balance159(105, 94);
if (point_info(3)['gift_points_used'] !== 0) throw new RuntimeException('sender');
init__points();
balance159(105, 94);
init__points();
charge_member(2, 2, 'cold spending cache');
balance159(105, 92);
echo PHP_VERSION." stock points cache OK\n";
