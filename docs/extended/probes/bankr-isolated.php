<?php
/** Isolated PHP compatibility regression: in-memory fixtures only. */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($number, $message, $file, $line) {
    if (error_reporting() & $number) { throw new ErrorException($message, 0, $number, $file, $line); }
    return false;
});
$root = $argv[1] ?? dirname(__DIR__, 3);
$checks = 0;
function check($value, $name) { global $checks; if (!$value) { throw new RuntimeException($name); } $checks++; }
class Tempcode {
    public $text;
    public function __construct($text = '') { $this->text = $text; }
    public function attach($item) { $this->text .= (string) $item; }
    public function __toString() { return $this->text; }
}
function require_code($name) {}
function require_lang($name) {}
function cms_version_number() { return 10.0; }
function get_member() { return 42; }
function available_points($member) { return $GLOBALS['fixture']['balance']; }
function has_privilege($member, $privilege) { return $GLOBALS['fixture']['privileged']; }
function get_option($name) { return strval($GLOBALS['fixture']['rate']); }
function post_param_integer($name, $default = 0) { return $GLOBALS['fixture']['amount']; }
function get_screen_title($name) { return new Tempcode($name); }
function do_lang($name) { return $name; }
function do_lang_tempcode($name, ...$args) { return new Tempcode($name . ':' . implode(',', $args)); }
function build_url($params, $zone) { return new Tempcode('fixture-url'); }
function do_template($name, $params) { $GLOBALS['fixture']['template'] = array($name, $params); return new Tempcode($name); }
function warn_screen($title, $text) { $GLOBALS['fixture']['result'] = 'warning'; return $text; }
function redirect_screen($title, $url, $text) { $GLOBALS['fixture']['result'] = 'redirect'; return $text; }
function form_input_integer(...$args) { return new Tempcode('fixture-field'); }
function escape_html($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function integer_format($number) { return strval($number); }
function get_table_prefix() { return 'fixture_'; }
function charge_member($member, $amount, $reason) { $GLOBALS['fixture']['charges'][] = array($member, $amount); }
function system_gift_transfer($reason, $amount, $member) { $GLOBALS['fixture']['gifts'][] = array($member, $amount); }
function points_award_locked($member, $operation) { return $operation(); }
function points_award_once($table, $member, $source, $amount, $reason) {
    if ($amount > 2147483647) return false;
    system_gift_transfer($reason, $amount, $member);
    return true;
}
class BankFixtureDatabase {
    public $exists = false;
    public $schema = array();
    public $deposits = array();
    public $due = array();
    public $deleted = array();
    public function table_exists($name) { return $name === "bank" ? $this->exists : isset($this->receipts); }
    public $receipts;
    public function create_table($name, $schema) { if ($name === 'bank_payouts') { $this->receipts = $schema; return; }
        $this->schema = $schema; $this->exists = true; }
    public function drop_table_if_exists($name) { $this->exists = false; }
    public function query_insert($name, $row) { $this->deposits[] = $row; }
    public function query($sql) { return $this->due; }
    public function query_select($table, $fields, $key, $end, $max) {
        foreach ($this->due as $row) if ($row['id'] === $key['id']) return [$row];
        return [];
    }
    public function query_delete($name, $where, $extra, $limit) { $this->deleted[] = $where['id']; }
}
$GLOBALS['fixture'] = array('balance' => 100, 'privileged' => false, 'rate' => 4, 'amount' => 10, 'charges' => array(), 'gifts' => array(), 'result' => null);
$GLOBALS['SITE_DB'] = $db = new BankFixtureDatabase();
$files = array('sources_custom/hooks/systems/addon_registry/bankr.php', 'sources_custom/hooks/modules/pointstore/bank.php', 'sources_custom/hooks/systems/cron/bank.php', 'sources_custom/hooks/systems/config/bank_dividend.php');
foreach ($files as $file) { require $root . '/' . $file; }
$registry = new Hook_addon_registry_bankr();
check(count($registry->get_file_list()) === 6, 'six payload files');
check($registry->get_dependencies()['requires'] === array('Cron', 'pointstore', 'points'), 'dependency metadata');
$config = new Hook_config_bank_dividend();
check($config->get_default() === '4' && $config->get_details()['type'] === 'integer', 'configuration metadata');
$shop = new Hook_pointstore_bank(); $shop->init();
$cron = new Hook_cron_bank();
check($shop->info() === array(), 'shop handles absent table');
$cron->run(); check($GLOBALS['fixture']['gifts'] === array(), 'cron handles absent table');
$registry->install(); check($db->schema['add_time'] === '?TIME' && $db->schema['amount'] === 'INTEGER', 'install schema');
$schema = $db->schema; $registry->install(1); check($db->schema === $schema, 'upgrade preserves schema');
check(count($shop->info()) === 1 && $GLOBALS['fixture']['template'][0] === 'POINTSTORE_BANK', 'shop template dispatch');
$shop->action(); check($GLOBALS['fixture']['template'][0] === 'FORM_SCREEN', 'form dispatch');
$GLOBALS['fixture']['balance'] = -1; $shop->action(); check($GLOBALS['fixture']['result'] === 'warning', 'insufficient balance form');
$GLOBALS['fixture']['balance'] = 100;
foreach (array(false, true) as $privileged) {
    $GLOBALS['fixture']['privileged'] = $privileged;
    foreach (array(0, -1) as $amount) {
        $GLOBALS['fixture']['amount'] = $amount; $GLOBALS['fixture']['result'] = null;
        $shop->action_done();
        check($GLOBALS['fixture']['result'] === 'warning', 'nonpositive amount rejected');
        check(count($db->deposits) === 0 && count($GLOBALS['fixture']['charges']) === 0, 'rejected input has no side effects');
    }
}
$GLOBALS['fixture']['privileged'] = false; $GLOBALS['fixture']['amount'] = 101;
$shop->action_done(); check(count($db->deposits) === 0, 'unaffordable amount rejected');
foreach (array(1, 10, 100) as $amount) {
    $GLOBALS['fixture']['amount'] = $amount; $shop->action_done();
    $row = end($db->deposits);
    check($row['amount'] === $amount && $row['dividend'] === 4 && $row['member_id'] === 42, 'positive deposit retained');
    check(end($GLOBALS['fixture']['charges']) === array(42, $amount), 'positive charge retained');
}
$GLOBALS['fixture']['privileged'] = true; $GLOBALS['fixture']['amount'] = 150;
$shop->action_done(); check(end($GLOBALS['fixture']['charges']) === array(42, 150), 'positive administrator allowance retained');
$db->due = null; $cron->run(); check($GLOBALS['fixture']['gifts'] === array(), 'null query handled');
$db->due = array(); $cron->run(); check($GLOBALS['fixture']['gifts'] === array(), 'empty query handled');
foreach ([[4, 10, 100, 104], [10, 4, 100, 110], [0, 8, 100, 100], [5, 0, 10, 11], [99, 4, 101, 201]] as [$stored, $now, $amount, $total]) {
    $GLOBALS['fixture']['rate'] = $now;
    $GLOBALS['fixture']['gifts'] = [];
    $db->deleted = [];
    $db->due = [['id'=>1, 'amount'=>$amount, 'member_id'=>42, 'dividend'=>$stored, 'add_time'=>1]];
    $cron->run();
    check($GLOBALS['fixture']['gifts'] === [[42, $total]], 'stored rate and rounding');
    check($db->deleted === [1], 'paid row retired');
}
foreach ([['amount'=>0], ['amount'=>-1], ['add_time'=>null], ['add_time'=>time()], ['dividend'=>-1], ['amount'=>2147483647]] as $change) {
    $db->due = [$change + ['id'=>2, 'amount'=>10, 'member_id'=>42, 'dividend'=>4, 'add_time'=>1]];
    $GLOBALS['fixture']['gifts'] = [];
    $db->deleted = [];
    $cron->run();
    check(!$GLOBALS['fixture']['gifts'] && !$db->deleted, 'invalid or immature row retained');
}
$registry->uninstall();
check($db->exists && isset($db->receipts), 'retain obligations and receipts');
echo json_encode(['php'=>PHP_VERSION, 'checks'=>$checks, 'status'=>'pass', 'scope'=>'Bankr hooks with in-memory award adapter']), PHP_EOL;
