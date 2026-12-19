<?php
// Same private socket-only CLI fixture as the renewal probe. Use real
// transaction rows, claims, sales and permissions, including same-second IPNs.
define('POINTSTORE_DISTINCT', true);
define('POINTSTORE_REFUND', true);
require __DIR__ . '/pointstore-193-renewal.php';
$GLOBALS['fixture_addons']['pointstore_to_main'] = true;
$GLOBALS['fixture_options']['ecommerce_test_mode'] = '0';
$conn->query("CREATE TEMPORARY TABLE r193_transactions (id VARCHAR(80), t_type_code VARCHAR(80), t_purchase_id VARCHAR(80), t_status VARCHAR(255), t_reason VARCHAR(255), t_amount VARCHAR(255), t_currency VARCHAR(80), t_parent_txn_id VARCHAR(80), t_time INT UNSIGNED, t_pending_reason VARCHAR(255), t_memo LONGTEXT, t_via VARCHAR(80), PRIMARY KEY(id,t_time)) ENGINE=$engine");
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
    foreach (array('refund', 'reversal', 'partial', 'renewal', 'changed', 'history') as $case) {
        reset_fixture();
        $db = $GLOBALS['SITE_DB'] = new RenewalConnector($conn, $GLOBALS['SITE_DB']);
        $row =& $db->fixture->tables['pstore_permissions'][0];
        $row['p_type'] = $kind;
        $row['p_hours'] = 1;
        $map = get_sales_permission_map($row, 42);
        $conn->query("DELETE FROM r193_$kind");
        if ($case === 'renewal') {
            $db->query_insert($kind, $map + array('active_until' => 100));
        }
        $id = $kind . '-' . $case;
        foreach (array('Pending', 'Completed', 'Completed') as $status) {
            handle_confirmed_transaction('42', '_PERMISSION_9', $status, '', '', '', '10.00', 'USD', $id, '-1', '', 'paypal');
        }
        ck(count($db->query_select('transactions', array('*'), array('id' => $id))) === 2, 'one completion');
        if ($case === 'history') {
            $db->query_delete('values_elective', array('the_name' => 'pstore_tx_' . hash('sha256', $id)));
            review_only(function () use ($id) {
                handle_confirmed_transaction('42', '_PERMISSION_9', 'Completed', '', '', '', '10.00', 'USD', $id, '-1', '', 'paypal');
            });
        }
        if ($case === 'changed') {
            $db->intervene = function () use ($conn, $kind) {
                $conn->query("UPDATE r193_$kind SET active_until=active_until+3600");
            };
        }
        for ($i = 0; $i < 2; $i++) {
            handle_confirmed_transaction('42', '', ($case === 'reversal') ? 'Reversed' : 'Refunded', '', '', '', ($case === 'partial') ? '-1.00' : '-10.00', 'USD', 'r-' . $id, $id, '', 'paypal');
        }
        $auto = in_array($case, array('refund', 'reversal'), true);
        $events = $db->query_select('transactions', array('*'), array('id' => 'r-' . $id));
        ck(count($events) === 1 && ($events[0]['t_pending_reason'] === ($auto ? 'Pointstore grant expired' : 'Pointstore review required')), 'review status ' . $id);
        ck(($db->query_select_value_if_there($kind, 'active_until', $map) < time()) === $auto, 'expiry ' . $id);
        ck(count($GLOBALS['mails']) === 1, 'one delivery');
        $cases++;
    }
}
ck(intval($conn->query('SELECT COUNT(*) FROM r193_sales')->fetch_row()[0]) === $cases, 'one sale per charge');
echo PHP_VERSION . " $engine $cases cases $checks checks\n";
