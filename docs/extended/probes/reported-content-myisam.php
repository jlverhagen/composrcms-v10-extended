<?php
// CLI only. Requires a fresh socket-only disposable MariaDB owned by nobody.
if (PHP_SAPI !== 'cli') exit;
$root = dirname(__DIR__, 3);
if (!preg_match('~^/var/tmp/rc202-[a-zA-Z0-9_]+$~D', $root) || !is_file($root . '/test.pid')) exit(2);
require __DIR__ . '/reported-content-request.php';
require $root . '/sources/database.php';
define('INTEGER_MAGIC_NULL', -1000000000);
define('STRING_MAGIC_NULL', 'unused-magic-null');
function use_captcha() { return false; }
function mixed() { return null; }

class RoundFixture extends DatabaseConnector
{
    public $sql;
    public $move_before_update = false;
    public function __construct()
    {
        global $root;
        $this->sql = mysqli_init();
        $this->sql->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, true);
        $this->sql->real_connect('localhost', 'nobody', '', 'rc202', 0, $root . '/db.sock');
        $info = $this->sql->query('SELECT @@datadir,@@skip_networking')->fetch_row();
        if ($info[0] !== $root . '/db/' || (int)$info[1] !== 1) throw new RuntimeException('Not a disposable server');
        $this->table_prefix = 'r' . PHP_VERSION_ID . '_';
        $this->static_ob = $this;
    }
    public function db_string_equal_to($k, $v) { return $k . "='" . $this->db_escape_string($v) . "'"; }
    public function db_escape_string($v) { return $this->sql->real_escape_string($v); }
    public function db_empty_is_null() { return false; }
    protected function _automatic_lang_fields(&$table, &$full_table, &$select, &$where_map, &$end, &$lang_fields) {}
    public function _query($query, $max = null, $start = null, $fail_ok = false, $get_insert_id = false, $lang_fields = null, $field_prefix = '', $save_as_volatile = false, $force_writer = false)
    {
        if ($this->move_before_update && str_starts_with($query, 'UPDATE ' . $this->table_prefix . 'news SET ')) {
            $this->move_before_update = false;
            $GLOBALS['a']->query_update('news', array('news_category'=>8), array('id'=>5));
        }
        if ($max !== null) $query .= ' LIMIT ' . $max;
        try {
            $result = $this->sql->query($query);
        } catch (mysqli_sql_exception $e) {
            if ($fail_ok && $e->getCode() === 1062) return null;
            throw $e;
        }
        if ($result instanceof mysqli_result) return $result->fetch_all(MYSQLI_ASSOC);
        return $get_insert_id ? $this->sql->affected_rows : null;
    }
    public function table_exists($table_name, $really = false)
    {
        return $this->sql->query("SHOW TABLES LIKE '" . $this->table_prefix . $table_name . "'")->num_rows > 0;
    }
    public function create_table($table_name, $fields, $skip_size_check = false, $skip_null_check = false, $save_bytes = false)
    {
        $columns = $keys = array();
        foreach ($fields as $k => $type) {
            if ($type[0] === '*') $keys[] = $k;
            $columns[] = $k . (ltrim($type, '*') === 'ID_TEXT' ? ' VARCHAR(80)' : ' INT') . ' NOT NULL';
        }
        $this->sql->query('CREATE TABLE ' . $this->table_prefix . $table_name . '(' . implode(',', $columns) .
            ',PRIMARY KEY (' . implode(',', $keys) . ')) ENGINE=MyISAM');
    }
    public function create_index($table_name, $index_name, $fields, $unique_key_fields = null) {}
}

class RoundWorker extends Module_report_content
{
    public function snapshot($id) { return $this->report_state('news', $id); }
    public function claim($snapshot) { return $this->reserve_report(...$snapshot); }
}
function verify_round($test, $label) {
    if (!$test) throw new RuntimeException($label);
    $GLOBALS['checks']++;
}
function denied_round($callback, $reason) {
    try { $callback(); } catch (RejectedReport $e) {
        verify_round($e->getMessage() === $reason, $reason . ' vs ' . $e->getMessage());
        return;
    }
    throw new RuntimeException('Expected rejection ' . $reason);
}

$checks = 0;
$SITE_DB = $DB_STATIC_OBJECT = $a = new RoundFixture();
$b = new RoundFixture();
foreach (array('reported_content', 'report_rounds', 'report_entries', 'report_guest_review', 'news') as $fixture) {
    if ($a->table_exists($fixture)) throw new RuntimeException('Requires fresh fixture prefix');
}
$module = new RoundWorker();
$module->install();
verify_round($module->info()['version'] === 5, 'module version');
$legacy = array('r_session_id'=>'old', 'r_content_type'=>'news', 'r_content_id'=>'5', 'r_counts'=>1);
$a->query_insert('reported_content', $legacy);
$a->create_table('news', array('id'=>'*AUTO_LINK', 'validated'=>'BINARY', 'news_category'=>'INTEGER'));
$a->query_insert('news', array('id'=>5, 'validated'=>1, 'news_category'=>4));
// Reproduce a populated v3 installation by removing only the empty fixture tables.
foreach (array('report_rounds', 'report_entries', 'report_guest_review') as $table) {
    if ($a->query_select($table)) throw new RuntimeException('Expected empty fixture');
    $a->sql->query('DROP TABLE ' . $a->table_prefix . $table);
}
$module->install(3);
if ($a->query_select('report_guest_review')) throw new RuntimeException('Expected empty guest table');
$a->sql->query('DROP TABLE ' . $a->table_prefix . 'report_guest_review');
$module->install(4);
$module->install(4);
verify_round($a->table_exists('report_guest_review'), 'v4 upgrade');
verify_round($a->table_exists('report_rounds') && $a->table_exists('report_entries'), 'v3 upgrade');
$target = 'news';
$item = '5';
$round = '1';
$fault = '';
$guest = false;
$account = 14;
$submit = $captcha = $allow = true;
$_POST = array('anonymous'=>1, 'reporter'=>999);
$effects = array();
$module->form();
verify_round($rendered_round === 1 && !$a->query_select('report_rounds'), 'read-only first form');
$stale = $module->snapshot('5');
$module->actualiser();
verify_round($effects === array('topic', true), 'anonymous post');
$SITE_DB = $b;
$effects = array();
denied_round(fn() => $module->claim($stale), 'REPORT_NOT_READY');
denied_round(fn() => $module->form(), 'ALREADY_REPORTED_CONTENT');
$_POST = array('anonymous'=>0);
denied_round(fn() => $module->actualiser(), 'ALREADY_REPORTED_CONTENT');
$guest = true;
$session = '';
denied_round(fn() => $module->actualiser(), 'REPORT_SESSION_REQUIRED');
$session = 'guest-a';
$mode = 'member';
denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
$mode = 'review';
$module->form();
verify_round($rendered_mode === 'review', 'guest mode');
$other = $module->snapshot('5');
$module->actualiser();
verify_round($effects === array('topic', false), 'guest sent for review');
$effects = array();
$SITE_DB = $a;
denied_round(fn() => $module->claim($other), 'REPORT_NOT_READY');
denied_round(fn() => $module->actualiser(), 'ALREADY_REPORTED_CONTENT');
verify_round(!$effects, 'no duplicate guest post');
$SITE_DB = $b;
$session = 'guest-b';
$module->actualiser();
$reviews = $a->query_select('report_guest_review');
verify_round(count($reviews) === 2 && $reviews[0]['r_stage'] === 2 && $reviews[1]['r_stage'] === 2 && !str_contains(json_encode($reviews), 'guest-'), 'review only and no raw session');
verify_round($a->query_select_value('report_rounds','r_total') === 1 && $a->query_select_value('news','validated') === 1, 'guest churn cannot reach threshold');
$effects = array();
$guest = false;
$account = 15;
denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
unset($mode);
$account = 14;
verify_round(!$effects, 'rejections before forum effects');
$entries = $a->query_select('report_entries');
verify_round(count($entries) === 1 && $entries[0]['r_reporter'] === 14 && $entries[0]['r_post'] === 10 && $entries[0]['r_topic'] === 9, 'identity');
$account = 15;
$module->actualiser();
verify_round($a->query_select_value('news','validated') === 1, 'legacy excluded');
$account = 16;
$module->actualiser();
verify_round($a->query_select_value('news','validated') === 0, 'threshold');
verify_round($a->query_select_value('report_rounds','r_round') === 2 && $a->query_select_value('report_rounds','r_total') === 0, 'round advanced');
$account = 14;
$effects = array();
denied_round(fn() => $module->actualiser(), 'MISSING_RESOURCE');
$a->query_update('news', array('validated'=>1), array('id'=>5));
denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
verify_round(!$effects, 'stale form');
$module->form();
verify_round($rendered_round === 2, 'new form');
$round = '2';
$guest = true;
$module->actualiser();
verify_round($a->query_select_value('report_rounds','r_total') === 0 && count($a->query_select('report_guest_review')) === 3, 'guest fresh round never counts');
$guest = false;
$module->actualiser();
verify_round(count($a->query_select('report_entries')) === 4, 're-report and history');
$module->uninstall();
$module->install();
verify_round(count($a->query_select('report_guest_review')) === 3, 'reviews retained');
denied_round(fn() => $module->actualiser(), 'ALREADY_REPORTED_CONTENT');
verify_round($a->query_select('reported_content') === array($legacy), 'legacy preserved');
$account = 17;
$threshold = '0';
denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
$threshold = '3';
// Two independent connections race using the same initial snapshot.
$one = $module->snapshot('6');
$SITE_DB = $a;
$two = $module->snapshot('6');
$module->claim($two);
$SITE_DB = $b;
denied_round(fn() => $module->claim($one), 'REPORT_NOT_READY');
denied_round(fn() => $module->snapshot('6'), 'REPORT_NOT_READY');
verify_round($b->query_select_value('report_rounds','r_busy', array('r_item'=>6)) === 17, 'interrupted owner');
verify_round(count($b->query_select('report_entries')) === 4, 'interruption not counted');
// A competing editor moves the item after the final preflight.
$threshold = '2';
$b->move_before_update = true;
$effects = array();
denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
verify_round($effects === array('topic', false), 'one forum post before competing change');
verify_round($a->query_select_value('news','validated') === 1 && $a->query_select_value('news','news_category') === 8, 'editor wins');
$held = $a->query_select('report_rounds', array('*'), array('r_item'=>5))[0];
verify_round($held['r_round'] === 2 && $held['r_total'] === 1 && $held['r_busy'] === 17, 'failed transition held');
verify_round(count($a->query_select('report_entries')) === 5, 'submitted report retained');
$a->query_update('news', array('news_category'=>4), array('id'=>5));
$effects = array();
denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
verify_round(!$effects, 'no replay of uncertain report');
verify_round($module->snapshot('7')[2]['r_reporter'] === 17, 'unrelated targets remain available');
echo 'PASS ', PHP_VERSION, ' ', $checks, " MyISAM lifecycle checks\n";
