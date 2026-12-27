<?php
// CLI only. Use two independent in-memory SQLite databases, never a CMS configuration.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
error_reporting(E_ALL);
set_error_handler(function ($level, $message) { throw new ErrorException($message, 0, $level); });
if (!function_exists('referral_report_page')) {
    require dirname(__DIR__, 3) . '/sources_custom/referrals.php';
}

class ReferralProbeDb
{
    public $db;

    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
    }

    public function query_insert($table, $row, $ret = false, $fail_ok = false)
    {
        $columns = implode(',', array_keys($row));
        $marks = implode(',', array_fill(0, count($row), '?'));
        $this->db->prepare("INSERT INTO test_$table ($columns) VALUES ($marks)")->execute(array_values($row));
    }

    public function query_update($table, $set, $where, $end = '', $limit = null)
    {
        if ($table === 'referral_events') {
            $this->db->prepare("UPDATE test_referral_events SET r_done=1 WHERE r_key=? AND r_owner=?")->execute(array_values($where));
            return;
        }
        expect198(array($table, $set, $where, $end, $limit), array('f_invites', array('i_taken' => 1), array('i_email_address' => 'single'), '', 1));
        $this->db->exec("UPDATE test_f_invites SET i_taken=1 WHERE i_email_address='single'");
    }

    public function table_exists($table)
    {
        return (bool)$this->db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='test_" . $table . "'")->fetchColumn();
    }

    public function get_table_prefix()
    {
        return 'test_';
    }

    public function query($sql, $max = null, $start = 0)
    {
        return $this->db->query($sql . (($max === null) ? '' : ' LIMIT ' . $max . ' OFFSET ' . intval($start)))->fetchAll(PDO::FETCH_ASSOC);
    }

    public function query_select($table, $fields, $where, $end = '', $max = null, $start = 0)
    {
        $sql = 'SELECT ' . implode(',', $fields) . ' FROM test_' . $table . ' WHERE 1=1';
        foreach ($where as $key => $value) {
            $sql .= ' AND ' . $key . '=?';
        }
        $stmt = $this->db->prepare($sql . $end . (($max === null) ? '' : ' LIMIT ' . intval($max) . ' OFFSET ' . intval($start)));
        $stmt->execute(array_values($where));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function query_select_value($table, $field, $where)
    {
        return $this->query_select($table, array($field), $where)[0][$field];
    }

    public function query_select_value_if_there($table, $field, $where)
    {
        return $this->query_select($table, array($field), $where)[0][$field] ?? null;
    }
}

function db_string_not_equal_to($field, $value)
{
    return $field . " <> ''";
}

function expect198($actual, $expected)
{
    if ($actual !== $expected) {
        throw new RuntimeException(var_export(array($actual, $expected), true));
    }
    $GLOBALS['checks']++;
}

$checks = 0;
$FORUM_DRIVER = new class {
    public function get_members_groups($member) { return array(4, '7', 9); }
    public function get_guest_id() { return 1; }
};
$FORUM_DB = new ReferralProbeDb();
$SITE_DB = new ReferralProbeDb();
$f = $FORUM_DB->db;
$s = $SITE_DB->db;
$f->exec("CREATE TABLE test_f_members (id INTEGER PRIMARY KEY, m_username TEXT, m_email_address TEXT);
    CREATE TABLE test_f_invites (i_inviter INTEGER, i_email_address TEXT, i_time INTEGER, i_taken INTEGER);
    INSERT INTO test_f_members VALUES (2,'A','a'),(3,'B','b'),(4,'C','c'),(5,'D','d'),(6,'E','d');
    INSERT INTO test_f_invites VALUES (2,'c',30,1),(3,'c',30,1),(2,'c',31,0),(2,'missing',20,0),(2,'d',10,1),(1,'c',60,1)");
$s->exec("CREATE TABLE test_referees_qualified_for (id INTEGER PRIMARY KEY, q_referrer INTEGER, q_referee INTEGER, q_scheme_name TEXT, q_action TEXT, q_time INTEGER);
    CREATE TABLE test_referrer_override (o_referrer INTEGER, o_scheme_name TEXT, o_referrals_dif INTEGER);
    INSERT INTO test_referees_qualified_for VALUES (1,2,4,'x','join',40),(2,2,4,'x','second',40),(3,3,4,'x','other',50),(4,2,4,'y','wrong',60),(5,3,2,'x','incoming',70);
    INSERT INTO test_referrer_override VALUES (2,'x',3),(3,'x',-2)");
expect198(get_referral_scheme_stats_for(2, 'x', true), array(2, 3));
expect198(get_referral_scheme_stats_for(2, 'x'), array(5, 3));
expect198(get_referral_scheme_stats_for(3, 'x'), array(0, 1));
expect198(get_referral_scheme_stats_for(2, 'y'), array(1, 3));

function report198($member, $start, $max, $total)
{
    list($page, $count, $dif) = referral_report_page($member, 'x', $start, $max);
    expect198($count, $total);
    $out = array();
    foreach ($page as $row) {
        foreach ($row['events'] as $event) {
            $out[] = $event['q_action'];
        }
        if ($row['show_invite']) {
            $out[] = $row['inviter_id'] . '-' . $row['referee_email'] . '-' . ($row['referee_id'] ?? '?') . '-' . $row['qualified'];
        }
    }
    if ($dif !== null) {
        $out = array_merge($out, ($dif < 0) ? array($dif) : array_fill(0, $dif, '+'));
    }
    return $out;
}
$expected = array('second', 'join', '2-c-4-1', '2-missing-?-0', '2-d-?-0', '+', '+', '+');
foreach (array(1, 2, 3, 5, 8, 10) as $size) {
    for ($start = 0; $start <= 9; $start++) {
        expect198(report198(2, $start, $size, 8), array_slice($expected, $start, $size));
    }
}
expect198(report198(3, 0, 10, 3), array('other', '3-c-4-1', -2));
expect198(report198(null, 0, 10, 7), array('second', 'join', '2-c-4-1', 'other', '3-c-4-1', '2-missing-?-0', '2-d-?-0'));
expect198(report198(9, 0, 2, 0), array());
for ($i = 1; $i <= 205; $i++) {
    $f->exec("INSERT INTO test_f_invites VALUES (9,'new$i',$i,0)");
}
expect198(report198(9, 199, 3, 205), array('9-new6-?-0', '9-new5-?-0', '9-new4-?-0'));
$s->exec("UPDATE test_referrer_override SET o_referrals_dif=1000000 WHERE o_referrer=2");
expect198(report198(2, 1000004, 20, 1000005), array('+'));
// Exercise the real trigger twice, with a recording hook and no mail delivery.
function find_script($name) { return $name; }
function is_guest($id) { return false; }
function find_all_hooks($type, $name) { return array('record' => true, 'dual' => true); }
function require_code($name) {}
function object_factory($name, $strict)
{
    if ($name === 'Hook_referrals_dual') {
        return new class {
            public function fire_referral(...$args) { throw new RuntimeException('Duplicate fallback'); }
            public function fire_referral_for_scheme($scheme, ...$args)
            {
                expect198($scheme, 'single');
                expect198($args, $GLOBALS['legacy_args']);
                $GLOBALS['dual_calls']++;
            }
        };
    }
    return new class {
        public function fire_referral(...$args)
        {
            expect198(count($args), 8);
            $GLOBALS['legacy_args'] = $args;
            $GLOBALS['observed'][] = array_slice($args, 5);
        }
    };
}

$s->exec('ALTER TABLE test_referees_qualified_for ADD q_email_address TEXT');
$s->exec('ALTER TABLE test_referrer_override ADD o_is_qualified INTEGER');
$s->exec("INSERT INTO test_referrer_override VALUES (10,'single',0,0)");
$f->exec("INSERT INTO test_f_invites VALUES (10,'single',100,0)");
$scheme = array('name' => 'single', 'referral_trigger__join' => '1', 'notify_staff_if_non_qualified' => '0');
$s->exec('CREATE TABLE test_referral_events (r_key TEXT PRIMARY KEY, r_owner TEXT, r_scheme TEXT, r_referee INTEGER, r_trigger TEXT, r_time INTEGER, r_done INTEGER)');
$dual_calls = 0;
$observed = array();
foreach (array(false, true) as $already) {
    list($credits, $invites) = get_referral_scheme_stats_for(10, 'single');
    _assign_referral_awards('join', 'single', $scheme, 11, 'Recipient', 'Recipient', 'single', $already, 10, 'Sender', 'Sender', 'sender', $credits, $invites);
    expect198(get_referral_scheme_stats_for(10, 'single'), array(1, 1));
}
expect198($observed, array(array(1, 1, false)));
// A stale pre-read and a second delivery must both lose to the existing claim.
expect198(referral_claim_event('single', 11, 'join', null, true), null);
$scheme['one_trigger_per_referee'] = '0';
$scheme['referral_trigger__misc_purchase'] = '1';
foreach (array('order:1', 'order:1', 'order:2') as $event) {
    list($credits, $invites) = get_referral_scheme_stats_for(10, 'single');
    _assign_referral_awards('misc_purchase', 'single', $scheme, 11, 'Recipient', 'Recipient', 'single', true, 10, 'Sender', 'Sender', 'sender', $credits, $invites, $event);
}
expect198(get_referral_scheme_stats_for(10, 'single'), array(3, 1));
expect198($observed, array(array(1, 1, false), array(2, 1, true), array(3, 1, true)));
expect198($s->query('SELECT COUNT(*) FROM test_referral_events WHERE r_done=1')->fetchColumn(), 3);
expect198(is_array(referral_claim_event('single', 11, 'misc_purchase', 'order:3', false)), true);
expect198(referral_claim_event('single', 11, 'misc_purchase', 'order:3', false), null);
expect198(referral_claim_event('single', '11', 'misc_purchase', 'order:3', false), null);
expect198(is_array(referral_claim_event('single', 11, 'other', 123, false)), true);
expect198(referral_claim_event('single', 11, 'other', '123', false), null);
// Two unfinished events and several possible credits. No event-to-credit link exists.
$s->exec("UPDATE test_referral_events SET r_time=100 WHERE r_done=0");
$s->exec("UPDATE test_referees_qualified_for SET q_time=100 WHERE q_action='misc_purchase' AND q_referee=11");
$s->exec('PRAGMA query_only=ON');
list($count, $rows) = referral_unfinished_page(0, 100);
expect198($count, 2);
expect198(count($rows), 2);
expect198(referral_unfinished_page(1, 1), array(2, array($rows[1])));
expect198(referral_unfinished_page(2, 1), array(2, array()));
expect198(referral_unfinished_page(-1, 0), array(2, array($rows[0])));
foreach ($rows as $row) {
    expect198(strlen($row['reference']), 16);
    expect198(array_intersect(array_keys($row), array('r_owner', 'r_key', 'q_email_address')), array());
    $related = ($row['trigger'] === 'misc_purchase') ? 2 : 0;
    expect198($row['related'], $related);
    expect198($row['same_second'], $related);
}

// Simulate the legacy hook and staff notifier without sending mail. Three
// existing credits predate the level table. The next new award is level four.
define('A_FROM_SYSTEM_PRIVILEGED', 1);
function do_lang($code, ...$args) {
    if (strpos($code, 'MAIL_REFERRALS__') === 0) {
        expect198(preg_match('/Sender|Recipient/', serialize($args)), 0);
    }
    return $code;
}
function do_notification_lang($code, ...$args) {
    expect198(preg_match('/Sender|Recipient/', serialize($args)), 0);
    return $code;
}
function comcode_escape($text) { return $text; }
function integer_format($number) { return strval($number); }
function dispatch_notification($code, $category, $subject, ...$args)
{
    expect198(array_slice($args, 1), array($code === 'referral' ? array(10) : null, A_FROM_SYSTEM_PRIVILEGED, 3, false, true));
    if (strpos($subject, 'TOSTAFF_AWARD_SUBJECT') !== false) {
        $GLOBALS['awards']++;
    }
}
$s->exec('PRAGMA query_only=OFF');
$s->exec('CREATE TABLE test_referral_levels (l_scheme TEXT, l_referrer INTEGER, l_level INTEGER, l_initial INTEGER, l_event TEXT, l_owner TEXT, l_time INTEGER, PRIMARY KEY(l_scheme,l_referrer,l_level))');
$scheme += array('level_3' => 'Legacy', 'level_4' => 'Four', 'level_5' => 'Five');
$scheme['notify_staff_if_non_qualified'] = '1';
$awards = 0;
$observed = array();
function purchase198($order)
{
    global $scheme;
    list($credits, $invites) = get_referral_scheme_stats_for(10, 'single');
    _assign_referral_awards('misc_purchase', 'single', $scheme, 11, 'Recipient', 'Recipient', 'single', true, 10, 'Sender', 'Sender', 'sender', $credits, $invites, 'order:' . $order);
}
purchase198(4);
purchase198(4);
expect198($awards, 1);
expect198(referral_initial_level('single', 10, 99), 3);
$s->exec("UPDATE test_referrer_override SET o_referrals_dif=-1 WHERE o_referrer=10");
purchase198(5);
expect198($awards, 1);
expect198(count($observed), 1);
$s->exec("UPDATE test_referrer_override SET o_referrals_dif=-3 WHERE o_referrer=10");
purchase198(6);
expect198($awards, 1);
purchase198(7);
purchase198(8);
expect198($awards, 2);
expect198(array_column($observed, 0), array(4, 5));
expect198(get_referral_scheme_stats_for(10, 'single', true)[0], 8);
expect198(referral_reserve_level('single', '10', 4, 0, 'retry'), false);
expect198(referral_reserve_level('other', 10, 4, 0, 'other'), true);
expect198(referral_reserve_level('single', 12, 4, 0, 'other'), true);
expect198(referral_reserve_level('single', 10, 6, 3, 'interrupted'), true);
$scheme['level_6'] = 'Six';
purchase198(9);
expect198($awards, 2);
expect198(count($observed), 2);
purchase198(10);
expect198(array_column($observed, 0), array(4, 5, 7));
expect198($dual_calls, 6);

// Distinct site and forum databases. Only recorded member IDs can carry
// attribution across a change of address.
$f->exec("ALTER TABLE test_f_members ADD m_join_time INTEGER DEFAULT 1;
    ALTER TABLE test_f_members ADD m_validated INTEGER DEFAULT 1;
    ALTER TABLE test_f_members ADD m_is_perm_banned INTEGER DEFAULT 0;
    ALTER TABLE test_f_members ADD m_validated_email_confirm_code TEXT DEFAULT '';
    INSERT INTO test_f_members (id,m_username,m_email_address) VALUES (21,'Alice','alice@example.com'),(22,'Bob','bob@example.com'),(23,'Cara','cara@example.com'),(24,'Dave','dave@example.com')");
$s->exec("CREATE TABLE test_referral_origins (o_recipient INTEGER PRIMARY KEY, o_sender INTEGER, o_recipient_join INTEGER, o_sender_join INTEGER, o_invite TEXT)");
expect198(referral_candidate('21', true)['m_username'], 'Alice');
expect198(referral_candidate('21'), null);
expect198(referral_candidate('21e0', true), null);
expect198(referral_candidate('alice@example.com', true), null);
expect198(referral_candidate('alice@example.com')['id'], 21);
expect198(referral_candidate('d'), null);
expect198(referral_parties(21, '21'), null);
expect198(referral_parties(21, 9999), null);
expect198(referral_parties(5, 2), null);
expect198(referral_origin(4), null);
expect198(referral_origin(2), 3);
expect198(referral_account_ready(21), true);
$f->exec("UPDATE test_f_members SET m_validated_email_confirm_code='pending' WHERE id=21");
expect198(referral_account_ready(21), false);
$f->exec("UPDATE test_f_members SET m_validated_email_confirm_code='',m_is_perm_banned=1 WHERE id=21");
expect198(referral_account_ready(21), false);
$f->exec("UPDATE test_f_members SET m_is_perm_banned=0 WHERE id=21");
referral_register_origin(21, 'alice@example.com', 'Alice');
expect198(referral_origin(21), null);
referral_register_origin(23, 'cara@example.com', 'Alice');
expect198(referral_origin(23), 21);
referral_register_origin(23, 'cara@example.com', 'Bob');
expect198(referral_origin(23), 21);
$f->exec("UPDATE test_f_members SET m_email_address='new@example.com' WHERE id=23;
    UPDATE test_f_members SET m_email_address='cara@example.com' WHERE id=24");
expect198(referral_origin(23), 21);
expect198(referral_origin(24), null);
$batch = array(array('inviter_id' => 21, 'referee_email' => 'cara@example.com', 'referee_id' => 24));
referral_report_origins($batch);
expect198($batch[0]['referee_id'], 23);
$f->exec("UPDATE test_f_members SET m_join_time=999 WHERE id=23");
expect198(referral_origin(23), null);
referral_report_origins($batch);
expect198($batch[0]['referee_id'], null);
expect198(_assign_referral_awards('join', 'single', $scheme, 10, 'A', 'A', 'a', false, 10, 'B', 'B', 'b', 0, 0), false);
expect198(_assign_referral_awards('join', 'single', $scheme, 11, 'A', 'A', 'A', false, 10, 'B', 'B', 'a', 0, 0), false);

// Exercise the real dispatcher with a separate, empty transaction log.
// No product or fulfilment stubs are supplied. Falling through must fail.
require dirname(__DIR__, 3) . '/sources/ecommerce.php';
function get_db_type() { return 'sqlite'; }
function db_string_equal_to($field, $value) { return $field . '=' . $GLOBALS['SITE_DB']->db->quote($value); }
$SITE_DB = new ReferralProbeDb();
$transactions = $SITE_DB->db;
$transactions->exec('CREATE TABLE test_transactions (id TEXT, t_time INTEGER, t_type_code TEXT, t_purchase_id TEXT, t_status TEXT, t_via TEXT, t_currency TEXT, t_amount TEXT, t_parent_txn_id TEXT, t_memo TEXT, t_pending_reason TEXT, t_reason TEXT, PRIMARY KEY(id,t_time))');
function notice198($id, $parent, $status, $amount, $memo = '')
{
    expect198(handle_confirmed_transaction('401', '_CART_ORDER', $status, '', '', $memo, $amount, 'USD', $id, $parent, '', 'paypal'), null);
}
function reviews198()
{
    return $GLOBALS['SITE_DB']->db->query("SELECT * FROM test_transactions WHERE t_type_code='ADJUSTMENT_REVIEW' ORDER BY rowid")->fetchAll(PDO::FETCH_ASSOC);
}
notice198('early', 'sale', 'Refunded', '-1.00');
$first = reviews198();
expect198(count($first), 1);
expect198($first[0]['t_pending_reason'], 'Adjustment review required - unmatched parent');
$transactions->exec("INSERT INTO test_transactions (id,t_time,t_type_code,t_purchase_id,t_status,t_via,t_currency,t_amount) VALUES ('sale',1,'CART_ORDER','401','Completed','paypal','USD','5.00')");
notice198('early', 'sale', 'Refunded', '-1.00', 'retry after parent arrived');
expect198(reviews198(), $first);
foreach (array('first', 'retry') as $memo) {
    notice198('shared', 'sale', 'Refunded', '-5.00', $memo);
    notice198('shared', 'sale', 'Refunded', '-2.00', $memo);
    notice198('shared', 'sale', 'Reversed', '-5.00', $memo);
    notice198('shared', 'sale', 'Canceled_Reversal', '5.00', $memo);
    notice198('sale', 'sale', 'Refunded', '-5.00', $memo);
    notice198('', '', 'Refunded', '-5.00', $memo);
    expect198(count(reviews198()), 7);
}
$reviews = reviews198();
expect198($reviews[1]['t_pending_reason'], 'Adjustment review required - parent CART_ORDER');
expect198($reviews[1]['t_memo'], 'Provider adjustment [shared] first');
expect198($reviews[5]['t_pending_reason'], 'Adjustment review required - invalid adjustment ID');
expect198($transactions->query("SELECT t_status FROM test_transactions WHERE id='sale'")->fetchColumn(), 'Completed');
$transactions->exec("INSERT INTO test_transactions (id,t_time,t_type_code,t_purchase_id,t_status,t_via,t_currency,t_amount) VALUES ('sale',2,'CART_ORDER','401','Completed','paypal','USD','5.00')");
notice198('ambiguous', 'sale', 'Refunded', '-2.00');
expect198(reviews198()[7]['t_pending_reason'], 'Adjustment review required - unmatched parent');

// Payment decisions must be derived from the complete notice set.
$link = array('p_amount' => '5.00', 'p_currency' => 'USD', 'p_purchase' => '401', 'p_txn' => 'sale',
    'p_product' => 'CART_ORDER', 'p_trigger' => 'misc_purchase', 'p_via' => 'paypal');
$full = $reviews[1];
$part = $reviews[2];
$part['t_memo'] = 'Provider adjustment [part] test';
$rest = $part;
$rest['t_memo'] = 'Provider adjustment [other] test';
$rest['t_amount'] = '-3.00';
$reverse = $reviews[3];
$cancel = $reviews[4];
$cancel['t_memo'] = 'Provider adjustment [cancel] test';
expect198(referral_payment_target($link, array(), 'active'), 'active');
expect198(referral_payment_target($link, array($full), 'active'), 'withdrawn');
expect198(referral_payment_target($link, array($part), 'active'), 'active');
expect198(referral_payment_target($link, array($part, $rest), 'active'), 'withdrawn');
expect198(referral_payment_target($link, array($rest, $part), 'active'), 'withdrawn');
expect198(referral_payment_target($link, array($full, $part), 'active'), 'hold');
expect198(referral_payment_target($link, array($part, $part), 'active'), 'hold');
expect198(referral_payment_target($link, array($reverse), 'active'), 'suspended');
expect198(referral_payment_target($link, array($reverse, $cancel), 'suspended'), 'active');
expect198(referral_payment_target($link, array($cancel, $reverse), 'active'), 'active');
expect198(referral_payment_target($link, array($cancel), 'active'), 'hold');
expect198(referral_payment_target($link, array($reverse, $part), 'active'), 'hold');
expect198(referral_payment_target($link, array($reverse, $cancel), 'withdrawn'), 'withdrawn');
expect198(referral_payment_target($link, array(), 'suspended'), 'hold');
expect198(referral_payment_target($link, array($first[0]), 'active'), 'hold');
foreach (array('t_currency' => 'EUR', 't_amount' => '-1.234', 't_parent_txn_id' => 'other', 't_purchase_id' => '500', 't_via' => 'manual', 't_status' => 'Pending') as $field => $bad) {
    expect198(referral_payment_target($link, array(array($field => $bad) + $full), 'active'), 'hold');
}
$link['p_trigger'] = 'purchase_99';
expect198(referral_payment_target($link, array($part), 'active'), 'hold');
expect198(referral_payment_target($link, array($full), 'active'), 'withdrawn');
foreach (array('0', '-1', '1.001', '1e4', '9,999.00', '9999999999') as $bad) {
    expect198(referral_payment_units($bad), null);
}
expect198(referral_payment_units('5.2'), 520);
// Headers and data use the same conversion before CSV quoting.
foreach (array('=1', '+1', '-1', '@item', ' =1', "\u{feff}=1", "\u{a0}+1", '＝1', '＋1', '－1', '＠item') as $text) {
    expect198(referral_csv_text($text), "'" . $text);
}
expect198(referral_csv_text("\t=1\r\n"), "' =1  ");
expect198(referral_csv_text("a\0b"), 'a b');
expect198(referral_csv_text('Café, "two"'), 'Café, "two"');
expect198(referral_csv_text(0), '0');
$SITE_DB->db = $s; // Restore the referral fixture after isolated transaction tests.
// Forum membership and site-side shopping/calendar eligibility are independent.
function addon_installed($name) { return !empty($GLOBALS['installed198'][$name]); }
function cns_get_member_primary_group($id) { return 4; }
function eligible198($rules, $logic = 'OR')
{
    $scheme = array('name' => 'eligibility', 'referrer_qualification_logic' => $logic);
    foreach ($rules as $rule => $enabled) {
        $scheme['referrer_qualified_for__' . $rule] = strval($enabled);
    }
    return referrer_is_qualified($scheme, 10);
}
$installed198 = array('shopping' => true, 'calendar' => true);
expect198(eligible198(array(), 'AND'), false);
expect198(eligible198(array('group_7' => 1, 'primary_group_4' => 1), 'AND'), true);
expect198(eligible198(array('group_8' => 1, 'primary_group_4' => 1), 'AND'), false);
expect198(eligible198(array('group_7' => 1, 'primary_group_7' => 1), 'AND'), false);
expect198(eligible198(array('group_7' => 1, 'primary_group_7' => 1)), true);
expect198(eligible198(array('all' => 1, 'group_8' => 1), 'AND'), false);
expect198(eligible198(array('all' => 1), 'invalid'), false);
expect198(eligible198(array('event' => 1)), false);
expect198(eligible198(array('purchase_4' => 1)), false);
$s->exec("CREATE TABLE test_calendar_events(id INTEGER, e_submitter INTEGER, e_member_calendar INTEGER, validated INTEGER);
    INSERT INTO test_calendar_events VALUES (1,10,NULL,0),(2,11,11,1);
    CREATE TABLE test_shopping_order(id INTEGER, c_member INTEGER, order_status TEXT);
    CREATE TABLE test_shopping_order_details(order_id INTEGER, p_id INTEGER, p_quantity INTEGER);
    INSERT INTO test_shopping_order VALUES (1,10,'ORDER_STATUS_awaiting_payment'),(2,11,'ORDER_STATUS_dispatched');
    INSERT INTO test_shopping_order_details VALUES (1,4,1),(2,4,1),(1,5,0)");
expect198(eligible198(array('event' => 1)), false);
$s->exec("UPDATE test_calendar_events SET e_member_calendar=10 WHERE id=2");
expect198(eligible198(array('event' => 1)), true);
foreach (array('awaiting_payment', 'cancelled', 'returned', 'onhold', 'payment_received', 'dispatched') as $status) {
    $s->exec("UPDATE test_shopping_order SET order_status='ORDER_STATUS_" . $status . "' WHERE id=1");
    $paid = in_array($status, array('payment_received', 'dispatched'), true);
    expect198(eligible198(array('misc_purchase' => 1)), $paid);
    expect198(eligible198(array('purchase_4' => 1)), $paid);
    expect198(eligible198(array('purchase_5' => 1)), false);
    expect198(eligible198(array('purchase_4' => 0)), false);
    expect198(eligible198(array('purchase_4' => 1, 'purchase_5' => 0, 'event' => 1), 'AND'), $paid);
}
$installed198 = array();
expect198(eligible198(array('purchase_4' => 1, 'event' => 1)), false);
expect198(eligible198(array('event' => 1, 'group_7' => 1), 'AND'), false);
expect198(eligible198(array('misc_purchase' => 1, 'group_7' => 1)), true);

// A delegated administrator must not gain access through the page dispatcher,
// profile hooks or standalone export even if zone access has been granted.
require_once dirname(__DIR__, 3) . '/adminzone/pages/modules_custom/admin_referrals.php';
require_once dirname(__DIR__, 3) . '/sources_custom/hooks/modules/members/referrals.php';
function get_member() { return 27; }
function has_zone_access($member, $zone) { return true; }
function get_param_integer($name, $default = null) { return $GLOBALS['probe_subject']; }
function access_denied($reason) { throw new DomainException($reason); }
$FORUM_DRIVER = new class {
    public function is_super_admin($member) { return $member === 2; }
};
$module = new Module_admin_referrals();
$profile = new Hook_members_referrals();
expect198($module->get_entry_points(), array());
expect198(array_keys($module->get_entry_points(true, 2)), array('browse', 'payments', 'reconcile'));
expect198($profile->run(28), array());
expect198($profile->get_tracking_details(28), array());
foreach (array(array($module, 'pre_run'), array($module, 'run'), 'referrer_report_script') as $call) {
    foreach (array(null, 28) as $probe_subject) {
        try {
            call_user_func($call);
            throw new RuntimeException('Expected administrative access denial');
        } catch (DomainException $e) {
            expect198($e->getMessage(), 'ADMIN_ONLY');
        }
    }
}

echo PHP_VERSION . ' PASS ' . $checks . " checks\n";
