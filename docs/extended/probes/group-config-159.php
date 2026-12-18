<?php
// In-memory CLI test. No CMS bootstrap, network or real transfers.
if (PHP_SAPI !== 'cli') exit;
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) { throw new ErrorException($s, 0, $n, $f, $l); });
define('ROOT159', dirname(__DIR__, 3));
require ROOT159.'/sources_custom/points.php';
function check159($ok, $label) { if (!$ok) throw new RuntimeException($label); }
function is_guest($id) { return $id === 1; }
function has_privilege($id, $name) { return $id !== 119; }
function require_code($name) {}
function db_get_first_id() { return 1; }
function get_value($name) { return $GLOBALS['values'][$name] ?? null; }
function set_value($name, $value) { $GLOBALS['values'][$name] = $value; }
function system_gift_transfer($reason, $amount, $member) {
    global $awards, $hook;
    if (empty($awards)) {
        $awards[] = [$amount, $member];
        $hook->run(); // Second worker enters before the first has updated the watermark.
    } else {
        $awards[] = [$amount, $member];
    }
}
const I_UNDERSTAND_SQL_INJECTION = 1, I_UNDERSTAND_XSS = 2, I_UNDERSTAND_PATH_INJECTION = 4;
function i_solemnly_declare($flags) {}
function get_screen_title($title, $lang) { return $title; }
function post_param_integer($key, $default) { return isset($_POST[$key]) ? intval($_POST[$key]) : $default; }
function warn_exit($text) { throw new InvalidArgumentException($text); }
function attach_message($text, $type) {}
function paragraph($text) { return $text; }
function get_self_url() { return ''; }
function form_input_integer(...$args) {}
class Tempcode {
    function attach($x) {}
    function evaluate_echo() {}
}
function do_template($name, $args) { return new Tempcode(); }
function form159($post) {
    $_POST = $post;
    include ROOT159.'/adminzone/pages/minimodules_custom/group_points.php';
}
$FORUM_DRIVER = new class {
    function get_usergroup_list(...$args) { return [1=>'Guests',2=>'A',3=>'B']; }
    function member_group_query($ids, $max, $start) {
        check159($max === 100, 'page size');
        return array_slice($ids === [2] ? array_merge(range(20,119),[20,120]) : [20], $start, $max);
    }
    function mrow_id($row) { return $row; }
};
$SITE_DB = new class {
    public $rows = [], $claims = [];
    function query_select($table, ...$args) { return $this->rows; }
    function query_insert($table, $row, ...$args) {
        if ($table === 'group_points') $this->rows[$row['p_group_id']] = $row;
        else $this->claims[$row['the_name']] ??= $row['the_value'];
    }
    function query_update($table, $row, $key) {
        if ($table === 'group_points') $this->rows[$key['p_group_id']] = $key + $row;
        else $this->claims[$key['the_name']] = $row['the_value'];
    }
    function query_select_value_if_there($table, $field, $key) { return $this->claims[$key['the_name']] ?? null; }
};
$valid = ['points_one_off_2'=>'13','points_per_month_2'=>'5'];
foreach ([[], ['points_per_month_3'=>'3'], ['points_one_off_3'=>'2']] as $partial) {
    $post = $partial ? $valid + $partial : ['points_one_off_2'=>'1'];
    try { form159($post); throw new RuntimeException('partial accepted'); } catch (InvalidArgumentException $e) {}
}
foreach (['', '1.5', '-1', '1e2', '2147483648', ['3']] as $bad) {
    try { form159(['points_one_off_2'=>$bad] + $valid); throw new RuntimeException('bad input'); } catch (InvalidArgumentException $e) {}
}
check159(!$SITE_DB->rows, 'partial write');
form159($valid + ['points_one_off_1'=>'3','points_per_month_1'=>'2']);
form159(['points_one_off_3'=>'7','points_per_month_3'=>'4']);
form159(['points_one_off_2'=>'0'] + $valid);
check159(count(get_group_points()) === 2 && get_group_points()[2]['p_points_one_off'] === 0, 'update');
$rows = $SITE_DB->rows;
foreach ([null, [$rows[2], $rows[2]], [array_merge($rows[2], ['p_points_per_month'=>null])]] as $bad) {
    $SITE_DB->rows = $bad;
    check159(get_group_points($invalid) === [] && $invalid, 'invalid rows');
}
$SITE_DB->rows = $rows;
$source = file_get_contents(ROOT159.'/sources_custom/hooks/systems/cron/group_points.php');
$source = str_replace("date('j', \$time)", '$GLOBALS["day159"]', $source, $count);
check159($count === 1, 'clock adapter');
eval(substr($source, 5));
$hook = new Hook_cron_group_points();
$awards = [];
$SITE_DB->rows[3]['p_points_one_off'] = 0;
$day159 = '2';
$hook->run();
check159(!$awards && !get_value('last_group_points'), 'off day');
$day159 = '1';
$SITE_DB->claims = [];
unset($values['group_points_scan']);
$hook->run();
$hook->run();
check159(count($awards) === 102 && count(array_unique(array_map('serialize', $awards))) === 102, 'pagination and overlap');
check159($awards[100] === [5,120] && $awards[101] === [4,20], 'two groups');
check159(get_value('last_group_points') > 0 && array_values($SITE_DB->claims) === ['complete'], 'watermark');
$day159 = '2';
$SITE_DB->rows[3]['p_points_one_off'] = 7;
$SITE_DB->rows[2]['p_points_one_off'] = 13;
$values['group_points_scan'] = null;
$SITE_DB->claims = []; // Simulate the next day.
$hook->run();
check159(count($awards) === 203 && end($awards) === [7,20], 'distinct lifetime gifts');
unset($SITE_DB->claims['group_points_day_'.date('Ymd')], $values['group_points_scan']);
$SITE_DB->rows[2]['p_points_one_off'] = 33;
$hook->run();
check159(count($awards) === 203, 'amount change does not repay');
echo PHP_VERSION." configuration and monthly gifts OK\n";
