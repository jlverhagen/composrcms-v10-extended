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
    public $stop = '';
    public $last;
    public $now = 1800000000;
    protected function report_time() { return $this->now; }
    protected function audit_report(&$op, $step, $action) {
        parent::audit_report($op, $step, $action);
        $this->last = $op['r_op'];
        if ($this->stop === $action) throw new RuntimeException('interrupted');
    }
    public function present($round, $total) { return $this->reporters_present($round, $total); }
    public function limit($entry) { $this->admit_report($entry); }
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
foreach (array('reported_content', 'report_rounds', 'report_entries', 'report_guest_review', 'report_audit', 'report_limits', 'news', 'download_downloads') as $fixture) {
    if ($a->table_exists($fixture)) throw new RuntimeException('Requires fresh fixture prefix');
}
// Exercise the forum lookup on its own connection, independent of SITE_DB.
class ReporterForum extends CaptureReport
{
    public function __construct(public $connection) {}
    public function query_select($table, $fields, $where, $extra = '', $limit = null)
    {
        if ($table === 'f_members') {
            return $this->connection->query_select($table, $fields, $where, $extra, $limit);
        }
        return parent::query_select($table, $fields, $where, $extra, $limit);
    }
}
$forum = new RoundFixture();
$forum->table_prefix .= 'forum_';
$forum->create_table('f_members', array('id'=>'*AUTO_LINK'));
foreach (range(2, 140) as $mid) $forum->query_insert('f_members', array('id'=>$mid));
$FORUM_DB = new ReporterForum($forum);
$module = new RoundWorker();
$module->install();
verify_round($module->info()['version'] === 6, 'module version');
$legacy = array('r_session_id'=>'old', 'r_content_type'=>'news', 'r_content_id'=>'5', 'r_counts'=>1);
$a->query_insert('reported_content', $legacy);
$a->create_table('news', array('id'=>'*AUTO_LINK', 'validated'=>'BINARY', 'news_category'=>'INTEGER', 'submitter'=>'INTEGER', 'date_and_time'=>'TIME', 'edit_date'=>'TIME'));
$a->query_insert('news', array('id'=>5, 'validated'=>1, 'news_category'=>4, 'submitter'=>55, 'date_and_time'=>100, 'edit_date'=>200));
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
foreach (array('report_audit','report_limits') as $table) {
    if ($a->query_select($table)) throw new RuntimeException('Expected empty fixture');
    $a->sql->query('DROP TABLE ' . $a->table_prefix . $table);
}
$module->install(5);
$module->install(5);
verify_round($a->table_exists('report_audit') && $a->table_exists('report_limits'), 'v5 upgrade');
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
$module->actualiser();
verify_round($a->query_select_value('news','validated') === 1, 'floor of three');
$account = 18;
$b->move_before_update = true;
$effects = array();
denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
verify_round($effects === array('topic', false), 'one forum post before competing change');
verify_round($a->query_select_value('news','validated') === 1 && $a->query_select_value('news','news_category') === 8, 'editor wins');
$held = $a->query_select('report_rounds', array('*'), array('r_item'=>5))[0];
verify_round($held['r_round'] === 2 && $held['r_total'] === 2 && $held['r_busy'] === 18, 'failed transition held');
verify_round(count($a->query_select('report_entries')) === 6, 'submitted report retained');
$a->query_update('news', array('news_category'=>4), array('id'=>5));
$effects = array();
denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
verify_round(!$effects, 'no replay of uncertain report');
verify_round($module->snapshot('7')[2]['r_reporter'] === 18, 'unrelated targets remain available');
denied_round(fn() => $module->report_history('news', 5, 2), 'ACCESS_DENIED');
denied_round(fn() => $module->recover_report($module->last), 'ACCESS_DENIED');
$account = 999;
verify_round($module->recover_report($module->last) === 'content_conflict', 'conflict sticky');
$log = $module->report_history('news', 5, 2);
verify_round(in_array('content_conflict', array_column($log, 'r_action')), 'staff audit');
verify_round(!str_contains(json_encode($log), 'guest-a'), 'no session in log');

$round = '1';
$threshold = '3';
function fresh_item($id) {
    global $a, $item, $module, $effects;
    $item = strval($id);
    $effects = array();
    $module->now += 600;
    $a->query_insert('news', array('id'=>$id, 'validated'=>1, 'news_category'=>4, 'submitter'=>55, 'date_and_time'=>100, 'edit_date'=>200));
}
function stop_report($phase) {
    global $module;
    $module->stop = $phase;
    try { $module->actualiser(); throw new RuntimeException('Did not interrupt'); }
    catch (RuntimeException $e) { if ($e->getMessage() !== 'interrupted') throw $e; }
    $module->stop = '';
    return $module->last;
}
foreach (array('reserved'=>'cancelled', 'sending'=>'review', 'topic'=>'review', 'posted'=>'counted', 'recorded'=>'counted',
               'unvalidating'=>'review', 'unvalidated'=>'round_reset') as $phase=>$expected) {
    fresh_item($id = ($id ?? 19) + 1);
    if (str_starts_with($phase, 'unvalidat')) {
        foreach (array(21,22) as $account) $module->actualiser();
    }
    $account = 23;
    $op = stop_report($phase);
    $prior = $effects;
    $account = 999;
    $SITE_DB = $a;
    $evicted = array();
    $reopen = new RoundWorker();
    verify_round($reopen->recover_report($op) === $expected, 'recover ' . $phase);
    verify_round($reopen->recover_report($op) === $expected && $effects === $prior, 'repeat ' . $phase);
    $wanted = ($expected === 'round_reset')
        ? array('main_staff_checklist', 'main_content', 'main_multi_content', 'main_awards', 'main_news', 'main_image_fader_news', 'side_news', 'side_news_archive', 'bottom_news', 'side_news_categories')
        : (($expected === 'counted') ? array('main_staff_checklist') : array());
    verify_round($evicted === $wanted, 'recovery invalidation ' . $phase);
    $after = $a->query_select('report_rounds', array('*'), array('r_item'=>$id))[0];
    verify_round($after['r_busy'] === ($expected === 'review' ? 23 : 0), 'reservation ' . $phase);
    verify_round($after['r_round'] === ($expected === 'round_reset' ? 2 : 1), 'round ' . $phase);
    $SITE_DB = $b;
}
fresh_item(40);
$guest = true;
$session = 'private-guest';
$op = stop_report('posted');
$guest = false;
$account = 999;
$fault = 'missing_post';
verify_round($module->recover_report($op) === 'review', 'missing forum evidence');
$fault = '';
verify_round($module->recover_report($op) === 'guest_review' && !$a->query_select('report_rounds', array('*'), array('r_item'=>40)), 'guest recovery');
fresh_item(41);
$threshold = '4';
foreach (array(20,21,22) as $account) $module->actualiser();
verify_round($a->query_select_value('news', 'validated', array('id'=>41)) === 1, 'higher threshold preserved');
$edited = 300;
$a->query_update('news', array('edit_date'=>300), array('id'=>41));
$account = 23;
denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
verify_round($a->query_select_value('news', 'validated', array('id'=>41)) === 1, 'votes across revisions held');
unset($edited);
fresh_item(42);
$threshold = '3';
$account = 22;
$op = stop_report('recorded');
$threshold = '4';
$account = 999;
denied_round(fn() => $module->recover_report($op), 'REPORT_NOT_READY');
verify_round($module->recover_report($op) === 'count_or_policy_conflict', 'changed policy');
fresh_item(43);
$threshold = '3';
$account = 24;
$op = stop_report('recorded');
$a->query_update('report_entries', array('r_reporter'=>1), array('r_item'=>43));
$account = 999;
verify_round($module->recover_report($op) === 'review', 'changed entry');
fresh_item(44);
foreach (array(26,27) as $account) $module->actualiser();
$a->query_update('report_entries', array('r_post'=>1000), array('r_item'=>44,'r_reporter'=>26));
$account = 28;
denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
verify_round($a->query_select_value('news', 'validated', array('id'=>44)) === 1, 'equal totals with mismatched forum evidence');
// A deleted reporter must neither disappear from history nor trigger a hide.
foreach (array(46, 47) as $id) {
    fresh_item($id);
    foreach (array(35, 36) as $account) $module->actualiser();
    $account = 37;
    if ($id === 47) $op = stop_report('recorded');
    $forum->query_delete('f_members', array('id'=>35));
    if ($id === 46) {
        denied_round(fn() => $module->actualiser(), 'REPORT_NOT_READY');
        $op = $module->last;
        $account = 999;
    } else {
        $account = 999;
        denied_round(fn() => $module->recover_report($op), 'REPORT_NOT_READY');
    }
    $prior = $effects;
    verify_round($module->recover_report($op) === 'reporter_missing' && $effects === $prior, 'sticky missing reporter');
    verify_round($a->query_select_value('news', 'validated', array('id'=>$id)) === 1, 'missing reporter held');
    verify_round(count($a->query_select('report_entries', array('*'), array('r_item'=>$id))) === 3, 'entries preserved');
    verify_round(in_array(35, array_column($module->report_history('news', $id, 1), 'r_reporter'), true), 'historical ID preserved');
    $forum->query_insert('f_members', array('id'=>35)); // Restore disposable fixture only.
}
fresh_item(45);
foreach (array(29,30) as $account) $module->actualiser();
$account = 31;
$op = stop_report('recorded');
$a->query_update('report_rounds', array('r_busy'=>1000), array('r_item'=>45));
$account = 999;
denied_round(fn() => $module->recover_report($op), 'REPORT_NOT_READY');
verify_round($a->query_select_value('news', 'validated', array('id'=>45)) === 1, 'changed reservation before recovery');
$a->create_table('download_downloads', array('id'=>'*AUTO_LINK', 'validated'=>'BINARY', 'category_id'=>'INTEGER', 'submitter'=>'INTEGER', 'add_date'=>'TIME', 'edit_date'=>'TIME'));
$a->query_insert('download_downloads', array('id'=>45, 'validated'=>1, 'category_id'=>4, 'submitter'=>55, 'add_date'=>100, 'edit_date'=>200));
$evicted = array();
$target = 'download';
$threshold = '1';
foreach (array(31,32) as $account) $module->actualiser();
verify_round($evicted === array('main_staff_checklist', 'main_staff_checklist'), 'visible download cache');
$evicted = array();
verify_round($a->query_select_value('download_downloads', 'validated') === 1, 'download threshold floor');
$account = 33;
$module->actualiser();
verify_round($evicted === array('main_staff_checklist', 'main_content', 'main_multi_content', 'main_awards'), 'hidden download cache');
verify_round($a->query_select_value('download_downloads', 'validated') === 0 && $a->query_select_value('news', 'validated', array('id'=>45)) === 1, 'download round isolated');
$large = array('r_type'=>'news', 'r_item'=>48, 'r_round'=>1);
foreach (range(2, 102) as $mid) {
    $a->query_insert('report_entries', $large + array('r_reporter'=>$mid, 'r_forum'=>7, 'r_topic'=>9, 'r_post'=>10, 'r_time'=>100));
}
verify_round($module->present($large, 101), 'member lookup crosses page boundary');
$forum->query_delete('f_members', array('id'=>102));
verify_round(!$module->present($large, 101), 'missing last member on second page');
$member = array('r_reporter'=>77);
for ($i=0; $i<5; $i++) $module->limit($member);
denied_round(fn() => $module->limit($member), 'REPORT_RATE_LIMIT');
$module->now += 600;
$module->limit($member);
$guest = true;
$review = array('r_key'=>'unused');
for ($i=0; $i<3; $i++) $module->limit($review);
denied_round(fn() => $module->limit($review), 'REPORT_RATE_LIMIT');
for ($i=0; $i<6; $i++) {
    $session = 'rotated' . $i;
    $module->limit($review);
}
$session = 'another';
denied_round(fn() => $module->limit($review), 'REPORT_RATE_LIMIT');
$session = 'rotated5'; // Reuse both existing scopes so no new counter offsets the deletion.
$before = count($a->query_select('report_limits'));
$module->now += 90000;
$module->limit($review);
$after = count($a->query_select('report_limits'));
verify_round($before > 22 && $after === $before - 20, 'bounded expired counter cleanup');
$module->limit($review);
verify_round(count($a->query_select('report_limits')) === 2, 'expired counter cleanup');
$module->limit($review);
denied_round(fn() => $module->limit($review), 'REPORT_RATE_LIMIT');
echo 'PASS ', PHP_VERSION, ' ', $checks, " MyISAM lifecycle checks\n";
