<?php
// Run only in the private checkout described in pointstore-193.md.
if ((PHP_SAPI !== 'cli') || (!defined('POINTSTORE_DISTINCT') && ($argc !== 4)) || (realpath($argv[1]) !== getcwd()) || !is_dir('db') || !file_exists('private.sock') || !in_array($argv[3], array('MyISAM', 'InnoDB'), true)) {
    exit(2);
}
define('POINTSTORE_RACE_FIXTURE', true);
define('STRING_MAGIC_NULL', '!--:)abcUNLIKELY');
define('INTEGER_MAGIC_NULL', 1634817353);
require __DIR__ . '/pointstore-to-main-isolated.php';
require $root . '/sources/database.php';
require $root . '/sources/database/shared/mysql.php';
require $root . '/sources/database/mysqli.php';
function fix_bad_unicode($s) { return $s; }

class RenewalConnector extends DatabaseConnector
{
    public $fixture;
    public $intervene;

    public function __construct($connection, $fixture)
    {
        $this->fixture = $fixture;
        $this->table_prefix = 'r193_';
        $this->connection_read = array($connection, 'fixture193');
        $this->static_ob = $GLOBALS['DB_STATIC_OBJECT'] = new Database_Static_mysqli();
        $this->static_ob->last_select_db = $this->connection_read;
    }

    public function query_select($table, $select = null, $where_map = null, $end = '', $max = null, $start = null, $fail_ok = false, $lang_fields = null)
    {
        if ((strpos($table, 'pstore_') === 0) || (($table === 'transactions') && !defined('POINTSTORE_REFUND'))) {
            return $this->fixture->query_select($table, $select, $where_map, $end, $max);
        }
        return parent::query_select($table, $select, $where_map, $end, $max, $start, $fail_ok, array());
    }

    public function _query($query, $max = null, $start = null, $fail_ok = false, $get_insert_id = false, $lang_fields = null, $field_prefix = '', $save_as_volatile = false)
    {
        if (!defined('POINTSTORE_REFUND') && (strpos($query, 'INSERT INTO r193_transactions ') === 0)) {
            return null;
        }
        if (isset($this->intervene) && strpos($query, 'UPDATE r193_member_') === 0) {
            ($this->intervene)();
            $this->intervene = null;
        }
        return $this->static_ob->db_query($query, $this->connection_read, $max, $start, $fail_ok, $get_insert_id);
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli('localhost', $argv[2], '', 'fixture193', 0, getcwd() . '/private.sock');
list($dir, $isolated) = $conn->query('SELECT @@datadir, @@skip_networking')->fetch_row();
ck(($dir === getcwd() . '/db/') && ((int)$isolated === 1), 'private socket only');
$engine = $argv[3];
if (defined('POINTSTORE_DISTINCT')) {
    return;
}
$conn->query("CREATE TEMPORARY TABLE r193_values_elective (the_name VARCHAR(80) PRIMARY KEY, the_value LONGTEXT, date_and_time INT UNSIGNED) ENGINE=$engine");
$conn->query("CREATE TEMPORARY TABLE r193_sales (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, date_and_time INT UNSIGNED, memberid INT, purchasetype VARCHAR(80), details VARCHAR(255), details2 VARCHAR(255)) ENGINE=$engine");
$kinds = array(
    'member_zone_access' => 'zone_name',
    'member_page_access' => 'zone_name,page_name',
    'member_category_access' => 'module_the_name,category_name',
    'member_privileges' => 'privilege,the_page,module_the_name,category_name',
);
foreach ($kinds as $kind => $keys) {
    $columns = implode(' VARCHAR(80), ', explode(',', $keys)) . ' VARCHAR(80)';
    $value = ($kind === 'member_privileges') ? 'the_value TINYINT, ' : '';
    $conn->query("CREATE TEMPORARY TABLE r193_$kind (member_id INT, $columns, $value active_until INT UNSIGNED NULL, PRIMARY KEY(member_id,$keys)) ENGINE=$engine");
    foreach (array('fresh', 'expired', 'unlimited', 'legacy', 'extended', 'removed', 'active', 'permanent') as $case) {
        reset_fixture();
        $db = $GLOBALS['SITE_DB'] = new RenewalConnector($conn, $GLOBALS['SITE_DB']);
        $row =& $db->fixture->tables['pstore_permissions'][0];
        $row['p_type'] = $kind;
        $row['p_hours'] = ($case === 'legacy') ? 400000 : (($case === 'unlimited') ? null : 1);
        $map = get_sales_permission_map($row, 42);
        $conn->query("DELETE FROM r193_$kind");
        if ($case !== 'fresh') {
            $until = ($case === 'permanent') ? null : (($case === 'active') ? time() + 600 : 100);
            $db->query_insert($kind, $map + array('active_until' => $until));
        }
        $future = time() + 86400;
        if (($case === 'extended') || ($case === 'removed')) {
            $db->intervene = function () use ($conn, $kind, $case, $future) {
                $conn->query(($case === 'removed') ? "DELETE FROM r193_$kind" : "UPDATE r193_$kind SET active_until=$future");
            };
        }
        $id = $kind . '-' . $case;
        $conn->query('DELETE FROM r193_sales');
        $before = time();
        $error = null;
        try {
            dispatch_fixture('PERMISSION_9', $id);
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
        $records = $db->query_select($kind, array('*'), $map);
        $state = $db->query_select_value_if_there('values_elective', 'the_value', array('the_name' => 'pstore_tx_' . hash('sha256', $id)));
        if (($case === 'extended') || ($case === 'removed')) {
            ck(strpos((string)$error, 'Pointstore renewal') === 0 && !$GLOBALS['mails'] && strpos($state, 'pending:') === 0, 'intervention');
            ck(($case === 'removed') ? !$records : ($records[0]['active_until'] === $future), 'competing change preserved');
        } elseif (($case === 'active') || ($case === 'permanent')) {
            ck((strpos($error, 'Pointstore entitlement already') === 0) && !$GLOBALS['mails'] && (strpos($state, 'pending:') === 0) && ($records[0]['active_until'] === $until), 'protected');
        } else {
            ck(($error === null) && (count($records) === 1) && ($state === 'complete:PERMISSION_9:42'), 'single completed grant');
            $expiry = $records[0]['active_until'];
            ck(in_array($case, array('legacy', 'unlimited'), true) ? ($expiry === null) : ($expiry >= $before + 3600 && $expiry <= time() + 3600), 'correct term');
            dispatch_fixture('PERMISSION_9', $id);
            ck((count($GLOBALS['mails']) === 1) && ($records === $db->query_select($kind, array('*'), $map)), 'replay');
        }
        $sales = $db->query_select('sales', array('*'));
        ck(count($sales) === (($error === null) ? 1 : 0), 'one sale only on success');
        if ($sales) {
            $sale = $sales[0];
            ck(($sale['memberid'] === 42) && ($sale['purchasetype'] === 'PURCHASE_PERMISSION_PRODUCT') && ($sale['details'] === 'Permission title') && ($sale['details2'] === '9'), 'native accounting');
        }
        ck(!$conn->query("SELECT 1 FROM r193_values_elective WHERE the_name LIKE 'pstore_lock_%'")->num_rows, 'no leaked lock');
        ++$cases;
    }
}
echo PHP_VERSION . ' ' . $engine . ' cases=' . $cases . ' checks=' . $checks . "\n";
