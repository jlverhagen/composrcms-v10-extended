<?php
// Same private socket-only checkout as pointstore-193-renewal.php.
// The coordinator creates uniquely prefixed synthetic tables in fixture193.
if (PHP_SAPI !== 'cli' || !in_array($argc, array(4, 7), true)) {
    exit(2);
}
define('POINTSTORE_DISTINCT', true);
require __DIR__ . '/pointstore-193-renewal.php';

class DistinctPaymentConnector extends RenewalConnector
{
    public function query_insert($table, $map, $ret = false, $fail_ok = false, $save_as_volatile = false)
    {
        if ($table === 'transactions') {
            return null;
        }
        $result = parent::query_insert($table, $map, $ret, $fail_ok, $save_as_volatile);
        if (($table === 'values_elective') && (strpos($map['the_name'], 'pstore_tx_') === 0)) {
            // Both workers passed initial availability before either can deliver.
            for ($i = 0; $i < 500; $i++) {
                if (count($this->query_select($table, array('the_name'), null, "AND LEFT(the_name,10)='pstore_tx_'")) === 2) {
                    return $result;
                }
                usleep(10000);
            }
            throw new RuntimeException('Transaction barrier timeout');
        }
        return $result;
    }
}

$scenarios = array('fresh', 'renew', 'alias', 'single', 'repeatable', 'members', 'independent');
if ($argc === 7) {
    list(, , , , $prefix, $scenario, $worker) = $argv;
    ck(preg_match('/^r[0-9a-f]{16}_$/D', $prefix) && in_array($scenario, $scenarios, true) && in_array($worker, array('1', '2'), true), 'worker input');
    // Core's mysqli connection setup also disables strict exception reporting.
    mysqli_report(MYSQLI_REPORT_OFF);
    reset_fixture();
    $db = $GLOBALS['SITE_DB'] = new DistinctPaymentConnector($conn, $GLOBALS['SITE_DB']);
    $db->table_prefix = $prefix;
    $custom = in_array($scenario, array('single', 'repeatable'), true);
    $db->fixture->tables['pstore_customs'][0]['c_one_per_member'] = ($scenario === 'single') ? 1 : 0;
    $row =& $db->fixture->tables['pstore_permissions'][0];
    $row['p_hours'] = 2;
    if (($worker === '2') && in_array($scenario, array('alias', 'independent'), true)) {
        $row['id'] = 10;
        if ($scenario === 'independent') {
            $row['p_zone'] = 'forum';
        }
    }
    $code = $custom ? 'CUSTOM_7' : ('PERMISSION_' . $row['id']);
    $member = (($worker === '2') && ($scenario === 'members')) ? '43' : '42';
    $txn = $prefix . $worker;
    $sent = 1;
    try {
        dispatch_fixture($code, $txn, 'Completed', $member);
    } catch (RuntimeException $e) {
        if (!preg_match('/^Pointstore (permission changed|custom item no longer available|entitlement busy)/', $e->getMessage())) {
            throw $e;
        }
        $sent = 0;
    }
    try {
        dispatch_fixture($code, $txn, 'Completed', $member);
        ck($sent === 1, 'loser cannot retry');
    } catch (RuntimeException $e) {
        ck(($sent === 0) && (strpos($e->getMessage(), 'Pointstore transaction pending') === 0), 'loser pending');
    }
    ck(count($GLOBALS['mails']) === $sent && count($GLOBALS['notifications']) === ($custom ? $sent : 0), 'messages');
    echo $sent;
    exit(0);
}

foreach ($scenarios as $scenario) {
    $prefix = 'r' . bin2hex(random_bytes(8)) . '_';
    $conn->query("CREATE TABLE {$prefix}values_elective (the_name VARCHAR(80) PRIMARY KEY, the_value LONGTEXT, date_and_time INT UNSIGNED) ENGINE=$engine");
    $conn->query("CREATE TABLE {$prefix}sales (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, date_and_time INT UNSIGNED, memberid INT, purchasetype VARCHAR(80), details VARCHAR(255), details2 VARCHAR(255)) ENGINE=$engine");
    $conn->query("CREATE TABLE {$prefix}member_zone_access (member_id INT, zone_name VARCHAR(80), active_until INT UNSIGNED NULL, PRIMARY KEY(member_id,zone_name)) ENGINE=$engine");
    if ($scenario === 'renew') {
        $conn->query("INSERT INTO {$prefix}member_zone_access VALUES (42,'site',100)");
    }
    $jobs = array();
    $start = time();
    foreach (array('1', '2') as $worker) {
        $proc = proc_open(array(PHP_BINARY, '-d', 'allow_url_fopen=0', '-d', 'open_basedir=' . getcwd(), __FILE__, $root, $argv[2], $engine, $prefix, $scenario, $worker), array(1 => array('pipe', 'w'), 2 => STDERR), $pipes);
        $jobs[] = array($proc, $pipes[1]);
    }
    $sent = array();
    foreach ($jobs as list($proc, $pipe)) {
        $out = stream_get_contents($pipe);
        fclose($pipe);
        ck((proc_close($proc) === 0) && in_array($out, array('0', '1'), true), 'worker ' . $scenario);
        $sent[] = intval($out);
    }
    $wanted = in_array($scenario, array('repeatable', 'members', 'independent'), true) ? 2 : 1;
    ck(array_sum($sent) === $wanted, 'delivery count ' . $scenario);
    $custom = in_array($scenario, array('single', 'repeatable'), true);
    $claims = $conn->query("SELECT the_value FROM {$prefix}values_elective")->fetch_all(MYSQLI_NUM);
    ck(count($claims) === 2, 'no remaining locks');
    $sales = $conn->query("SELECT * FROM {$prefix}sales")->fetch_all(MYSQLI_ASSOC);
    ck(count($sales) === $wanted, 'sale count');
    foreach ($sales as $sale) {
        $identity = ($custom ? 'CUSTOM_' : 'PERMISSION_') . $sale['details2'] . ':' . $sale['memberid'];
        ck(in_array(array('complete:' . $identity), $claims, true), 'sale matches completed claim');
        ck($sale['purchasetype'] === ($custom ? 'PURCHASE_CUSTOM_PRODUCT' : 'PURCHASE_PERMISSION_PRODUCT'), 'sale type');
    }
    if ($wanted === 1) {
        ck(count(array_filter($claims, function ($claim) { return strpos($claim[0], 'pending:') === 0; })) === 1, 'loser held');
    }
    $rows = $conn->query("SELECT * FROM {$prefix}member_zone_access")->fetch_all(MYSQLI_ASSOC);
    ck(count($rows) === ($custom ? 0 : $wanted), 'permission count');
    foreach ($rows as $grant) {
        ck($grant['active_until'] >= $start + 7200 && $grant['active_until'] <= time() + 7200, 'one term');
    }
    ++$cases;
}
echo PHP_VERSION . ' ' . $engine . ' pairs=' . $cases . ' checks=' . $checks . "\n";
