<?php
/** Direct addon/Core dispatcher source; all DB/mail/notification effects are captured. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; try { $f(); } catch (Throwable $e) { $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
function cms_version_number() { return 10.0; }
function require_lang($n) { ck(in_array($n, array('ecommerce', 'pointstore', 'downloads'), true), 'language dependency'); }
function require_code($n) { ck(in_array($n, array('hooks/systems/ecommerce_via/fixture', 'downloads', 'failure', 'content_privacy', 'files', 'files2', 'mime_types', 'points2', 'currency', 'json', 'permissions', 'database/shared/mysql', 'notifications', 'mail', 'hooks/systems/ecommerce/custom', 'hooks/systems/ecommerce/permission'), true), 'named dependency: ' . $n); }
function get_option($n) { if (isset($GLOBALS['fixture_options'][$n])) { return $GLOBALS['fixture_options'][$n]; } if ($n === 'currency_api_key') { return 'fixture'; } return $n === 'currency' ? ($GLOBALS['currency'] ?? 'USD') : $GLOBALS['rate']; }
// Use the released formatter without bootstrapping the shared site.
$formatter = file_get_contents($root . '/sources/global3.php');
$start = strpos($formatter, 'function float_to_raw_string(');
$end = strpos($formatter, "\n}", $start);
eval(substr($formatter, $start, $end + 2 - $start));
require $root . '/sources/currency.php';
function get_translated_text($id) { return (string)$id; }
function get_translated_tempcode($table, $row, $field) { return new Tempcode($table . ':' . $row[$field]); }
function get_site_default_lang() { return 'EN'; }
function comcode_escape($s) { return $s; }
function do_lang($key, ...$args) { return $key; }
function do_lang_tempcode($key) { return $key; }
function do_notification_lang($key, ...$args) { return $key; }
function dispatch_notification(...$args) { $GLOBALS['notifications'][] = $args; }
function mail_wrap(...$args) { $GLOBALS['mails'][] = $args; }
function warn_exit($message) { throw new RuntimeException('warn:' . $message); }
function filter_naughty_harsh($s) { return preg_replace('#[^a-zA-Z0-9_]#', '', $s); }
function is_guest($id = null) { return ($id ?? get_member()) === 0; }
function find_all_hooks($system, $type) { ck($system === 'systems' && $type === 'ecommerce', 'Core discovery service'); return array('custom' => 'sources_custom', 'permission' => 'sources_custom'); }
function object_factory($class, $allow = false) { return new $class(); }
function mixed() { return null; }
class Tempcode { public $text; public function __construct($s = '') { $this->text = $s; } }
class ForumFixture { public function get_username($m, $display = false) { return $m === 404 ? null : 'fixture-user'; } public function get_member_email_address($m) { return 'member@example.invalid'; } }
class DatabaseFixture {
    public $tables = array(); public $queries = array(); public $writes = array(); public $existing = null;
    public function query_select($table, $fields, $where, $extra = '', $max = null) {
        $this->queries[] = array($table, $fields, $where, $max); $out = array();
        if ($table === 'member_zone_access' && $this->existing !== null) {
            return array(array('active_until' => null));
        }
        foreach ($this->tables[$table] ?? array() as $row) {
            foreach ($where as $key => $value) { if ($row[$key] != $value) { continue 2; } }
            $out[] = $fields === array('*') ? $row : array_intersect_key($row, array_flip($fields));
            if ($max !== null && count($out) >= $max) { break; }
        } return $out;
    }
    public $ledger = array(), $transactions = array(), $fault = '';
    public function query_delete($table, $where) {
        ck($table === 'values_elective' && strpos($where['the_name'], 'pstore_lock_') === 0, 'only release lock');
        if (($this->ledger[$where['the_name']] ?? null) === $where['the_value']) {
            unset($this->ledger[$where['the_name']]);
        }
    }
    public function query_update($table, $set, $where) {
        if ($table === 'transactions') {
            foreach ($this->transactions as $i => $record) {
                if (array_intersect_key($record, $where) === $where) {
                    $this->transactions[$i] = $set + $record;
                }
            }
            $this->tables['transactions'] = $this->transactions;
            return;
        }
        if (strpos($table, 'member_') === 0) {
            ck(func_get_arg(6) === true && isset($where['active_until']), 'conditional renewal');
            if ($this->fault === 'changed') { return 0; }
            foreach ($this->tables[$table] as $i => $record) {
                if ($record == $where) {
                    $this->tables[$table][$i] = $set + $record;
                    $this->writes[] = array($table, $set, $where);
                    return 1;
                }
            }
            return 0;
        }
        ck($table === 'values_elective', 'only update a claim');
        $key = $where['the_name'];
        if ($this->ledger[$key] === $where['the_value'] && $this->fault !== 'finish') {
            $this->ledger[$key] = $set['the_value'];
        }
    }
    public function query_select_value_if_there($table, $field, $where) { $this->queries[] = array($table, $field, $where); return $table === 'values_elective' ? ($this->ledger[$where['the_name']] ?? null) : $this->existing; }
    public function query_insert($table, $map, $id = false, $fail_ok = false) {
        if ($table === 'transactions') {
            foreach ($this->transactions as $old) {
                ck($old['id'] !== $map['id'] || $old['t_time'] !== $map['t_time'], 'transaction primary key');
            }
            $this->transactions[] = $map;
            $this->tables['transactions'] = $this->transactions;
            return;
        }
        if ($table === 'values_elective') {
            ck(($fail_ok || strpos($map['the_name'], 'pstore_grant_') === 0) && !$id, 'insert-only claim');
            if ($this->fault !== 'insert') {
                $this->ledger[$map['the_name']] ??= ($this->fault === 'race') ? 'other-worker' : $map['the_value'];
            }
            return;
        }
        if ($table === 'sales' && $this->fault === 'sale') { return null; }
        $this->writes[] = array($table, $map, $id); return $id ? 71 : null; }
}
function reset_fixture() {
    $GLOBALS['currency'] = 'USD';
    $GLOBALS['SITE_DB'] = new DatabaseFixture(); $GLOBALS['FORUM_DRIVER'] = new ForumFixture();
    $GLOBALS['notifications'] = array(); $GLOBALS['mails'] = array(); $GLOBALS['rate'] = '10';
    $GLOBALS['SITE_DB']->tables = array('pstore_customs' => array(array('id' => 7, 'c_title' => 'Custom & title', 'c_cost' => 50, 'c_enabled' => 1, 'c_one_per_member' => 0, 'c_description' => 'custom description', 'c_mail_subject' => 'Subject', 'c_mail_body' => 'Actual custom body')), 'pstore_permissions' => array(array('id' => 9, 'p_title' => 'Permission title', 'p_cost' => 100, 'p_enabled' => 1, 'p_description' => 'permission description', 'p_type' => 'member_zone_access', 'p_zone' => 'site', 'p_page' => 'downloads', 'p_module' => 'downloads', 'p_category' => '1', 'p_privilege' => 'view_private_content', 'p_hours' => null, 'p_mail_subject' => 'Permission subject', 'p_mail_body' => 'Permission body')));
}
require $root . '/sources/permissions.php';
require $root . '/sources/ecommerce.php'; init__ecommerce();
require $root . '/sources_custom/hooks/systems/addon_registry/pointstore_to_main.php';
require $root . '/sources_custom/hooks/systems/ecommerce/custom.php';
require $root . '/sources_custom/hooks/systems/ecommerce/permission.php';
if (defined('POINTSTORE_RACE_FIXTURE')) {
    return;
}
if (isset($argv[2]) && ($argv[2] === 'missing-price')) {
    reset_fixture();
    $GLOBALS['rate'] = '0';
    dispatch_fixture('CUSTOM_7', 'removed');
    exit(1);
}
tc('registry', function () use ($root) {
    $r = new Hook_addon_registry_pointstore_to_main(); $files = $r->get_file_list();
    ck(count($files) === 3 && count(array_unique($files)) === 3, 'three unique payloads'); foreach ($files as $f) { ck(is_file($root . '/' . $f), 'payload exists'); }
    ck($r->get_version() === 10.0 && $r->get_dependencies() === array('requires' => array('pointstore', 'ecommerce'), 'recommends' => array(), 'conflicts_with' => array()), 'metadata dependencies');
    foreach (array('get_author', 'get_category', 'get_description', 'get_licence', 'get_default_icon') as $m) { ck($r->$m() !== '', 'metadata text'); }
    ck($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array() && $r->get_copyright_attribution() === array() && $r->get_applicable_tutorials() === array(), 'metadata arrays');
});
foreach (array('custom', 'permission') as $type) {
    $class = 'Hook_ecommerce_' . $type; $prefix = $type === 'custom' ? 'c_' : 'p_'; $code = $type === 'custom' ? 'CUSTOM_7' : 'PERMISSION_9'; $table = 'pstore_' . ($type === 'custom' ? 'customs' : 'permissions');
    foreach (array(null, '', '0', '-1', '10', '2.5', 100) as $rate) { foreach (array(0, 50, 100) as $cost) {
        tc('products ' . $type . json_encode(array($rate, $cost)), function () use ($class, $prefix, $code, $table, $rate, $cost) {
            reset_fixture(); $GLOBALS['rate'] = $rate; $GLOBALS['SITE_DB']->tables[$table][0][$prefix . 'cost'] = $cost;
            $out = (new $class())->get_products(true, $code, false);
            if ((float)$rate <= 0 || $cost === 0) { ck($out === array(), 'invalid conversion/zero cost omitted'); }
            else { ck(isset($out[$code]) && count($out[$code]) === 6, 'product tuple'); ck($out[$code][0] === PRODUCT_PURCHASE_WIZARD && is_callable($out[$code][2]), 'type/callback'); ck(abs((float)$out[$code][1] - $cost / (float)$rate) < 0.000001 && $out[$code][5] === 'USD', 'cost and currency'); }
            ck($GLOBALS['SITE_DB']->writes === array() && $GLOBALS['mails'] === array(), 'listing no effects');
        });
    } }
    foreach (array('guest', 'missing', 'disabled', 'available', 'already', 'repeatable') as $scenario) {
        tc('availability ' . $type . ' ' . $scenario, function () use ($class, $prefix, $code, $table, $type, $scenario) {
            reset_fixture(); $db = $GLOBALS['SITE_DB']; $member = $scenario === 'guest' ? 0 : 42;
            if ($scenario === 'missing') { $db->tables[$table] = array(); }
            if ($scenario === 'disabled') { $db->tables[$table][0][$prefix . 'enabled'] = 0; }
            if ($type === 'custom' && $scenario !== 'missing') { $db->tables[$table][0]['c_one_per_member'] = $scenario === 'already' ? 1 : 0; }
            $db->existing = in_array($scenario, array('already', 'repeatable'), true) ? 1 : null;
            $expected = array('guest' => ECOMMERCE_PRODUCT_NO_GUESTS, 'missing' => ECOMMERCE_PRODUCT_MISSING, 'disabled' => ECOMMERCE_PRODUCT_DISABLED, 'available' => ECOMMERCE_PRODUCT_AVAILABLE, 'already' => ECOMMERCE_PRODUCT_ALREADY_HAS, 'repeatable' => $type === 'custom' ? ECOMMERCE_PRODUCT_AVAILABLE : ECOMMERCE_PRODUCT_ALREADY_HAS);
            ck((new $class())->is_available($code, $member) === $expected[$scenario], 'availability code'); ck($db->writes === array(), 'availability no writes'); if ($scenario === 'guest') { ck($db->queries === array(), 'guest short circuit'); }
        });
    }
    tc('messages ' . $type, function () use ($class, $code, $table) {
        reset_fixture(); $h = new $class(); ck($h->get_message($code)->text !== '', 'populated description'); ck($h->get_needed_fields() === null, 'no extra fields'); $GLOBALS['SITE_DB']->tables[$table] = array(); ck($h->get_message($code)->text === '', 'missing empty Tempcode');
    });
    tc('Core dispatcher ' . $type, function () use ($code) {
        reset_fixture(); list($product, $found) = find_product_row($code, true, false); ck($found === $code && is_callable($product[2]), 'actual Core lookup'); list($again, $id) = find_product_row($product[4], true, true); ck($id === $code && $again === $product, 'Core translated-name lookup');
    });
}
foreach (array('', 'Subject') as $subject) {
    tc('custom fulfillment mail ' . json_encode($subject), function () use ($subject) {
        reset_fixture(); $GLOBALS['SITE_DB']->tables['pstore_customs'][0]['c_mail_subject'] = $subject;
        call_user_func_array('handle_custom_purchase', array(42, array(1 => '5.00', 5 => 'USD'), 'CUSTOM_7', 'Completed', 'synthetic-txn'));
        $writes = $GLOBALS['SITE_DB']->writes; ck(count($writes) === 1 && $writes[0][0] === 'sales', 'one captured sale'); ck($writes[0][1]['memberid'] === 42 && $writes[0][1]['details2'] === '7', 'sale identity');
        ck(count($GLOBALS['notifications']) === 1 && $GLOBALS['notifications'][0][1] === 'custom7_71', 'notification identity');
        ck(count($GLOBALS['mails']) === ($subject === '' ? 0 : 1), 'optional mail');
        if ($subject !== '') { ck($GLOBALS['mails'][0][0] === $subject && $GLOBALS['mails'][0][1] === 'Actual custom body', 'correct schema mail fields'); ck($GLOBALS['mails'][0][2] === array('member@example.invalid'), 'mail recipient captured'); }
    });
}
foreach (array('member_privileges', 'member_category_access', 'member_page_access', 'member_zone_access') as $kind) { foreach (array(null, 400000, 1, 24) as $hours) { foreach (array('', 'Permission subject') as $subject) {
    tc('permission fulfillment ' . json_encode(array($kind, $hours, $subject)), function () use ($kind, $hours, $subject) {
        reset_fixture(); $row =& $GLOBALS['SITE_DB']->tables['pstore_permissions'][0]; $row['p_type'] = $kind; $row['p_hours'] = $hours; $row['p_mail_subject'] = $subject;
        $expected = array('member_id' => 42);
        if ($kind === 'member_privileges') { $expected += array('privilege' => 'view_private_content', 'the_page' => 'downloads', 'module_the_name' => 'downloads', 'category_name' => '1', 'the_value' => '1'); }
        elseif ($kind === 'member_category_access') { $expected += array('module_the_name' => 'downloads', 'category_name' => '1'); }
        elseif ($kind === 'member_page_access') { $expected += array('zone_name' => 'site', 'page_name' => 'downloads'); }
        else { $expected += array('zone_name' => 'site'); }
        ck(get_sales_permission_map($row, 42) === $expected, 'permission schema map');
        $before = time(); call_user_func_array('handle_permission_purchase', array(42, array(1 => '10.00', 5 => 'USD'), 'PERMISSION_9', 'Completed', 'synthetic-txn')); $after = time();
        $writes = $GLOBALS['SITE_DB']->writes; ck(count($writes) === 2 && $writes[0][0] === $kind, 'single captured grant'); $map = $writes[0][1]; $expiry = $map['active_until']; unset($map['active_until']); ck($map === $expected, 'grant row');
        ck($writes[1][0] === 'sales' && $writes[1][1] === array('date_and_time' => $writes[1][1]['date_and_time'], 'memberid' => 42, 'purchasetype' => 'PURCHASE_PERMISSION_PRODUCT', 'details' => 'Permission title', 'details2' => '9'), 'permission sale');
        ck($writes[1][1]['date_and_time'] >= $before && $writes[1][1]['date_and_time'] <= $after, 'sale timestamp');
        ck(($hours === null || $hours === 400000) ? $expiry === null : $expiry >= $before + $hours * 3600 && $expiry <= $after + $hours * 3600, 'native expiry arithmetic');
        ck(count($GLOBALS['mails']) === ($subject === '' ? 0 : 1), 'optional permission mail'); ck($GLOBALS['notifications'] === array(), 'no extra notification');
        if ($subject !== '') { ck($GLOBALS['mails'][0][1] === 'Permission body', 'permission body'); }
    });
} } }
foreach (array('Pending', 'Cancelled', 'SCancelled', 'Refunded', 'Failed', '') as $status) {
    tc('skip ' . $status, function () use ($status) {
        reset_fixture();
        handle_custom_purchase(42, array(), 'CUSTOM_7', $status, 'synthetic-txn');
        handle_permission_purchase(42, array(), 'PERMISSION_9', $status, 'synthetic-txn');
        ck(!$GLOBALS['SITE_DB']->writes && !$GLOBALS['mails'] && !$GLOBALS['notifications'], 'non-completion has no effects');
    });
}
tc('unknown permission type', function () {
    reset_fixture();
    $GLOBALS['SITE_DB']->tables['pstore_permissions'][0]['p_type'] = 'unknown_fixture';
    ck(!(new Hook_ecommerce_permission())->get_products(), 'unsupported product hidden');
    try {
        handle_permission_purchase(42, array(), 'PERMISSION_9', 'Completed', 'synthetic-txn');
        ck(false, 'unsupported type must stop');
    } catch (RuntimeException $e) {
        ck($e->getMessage() === 'warn:MISSING_RESOURCE', 'unsupported permission warning');
    }
    ck(!$GLOBALS['SITE_DB']->writes && !$GLOBALS['mails'], 'unsupported permission has no effects');
});
foreach (array('custom', 'permission') as $type) { tc('missing fulfillment ' . $type, function () use ($type) {
    reset_fixture(); $GLOBALS['SITE_DB']->tables = array(); $callback = 'handle_' . $type . '_purchase';
    try { $callback(42, array(), $type === 'custom' ? 'CUSTOM_7' : 'PERMISSION_9', 'Completed', 'synthetic-txn'); ck(false, 'missing must warn'); } catch (RuntimeException $e) { ck($e->getMessage() === 'warn:MISSING_RESOURCE', 'missing warning'); }
    ck($GLOBALS['SITE_DB']->writes === array() && $GLOBALS['mails'] === array() && $GLOBALS['notifications'] === array(), 'missing no effects');
}); }
function addon_installed($addon) { return !empty($GLOBALS['fixture_addons'][$addon]); }
function get_page_name() { return 'purchase'; }
function dispatch_fixture($code, $txn, $status = 'Completed', $member = '42') {
    $amount = ($code === 'CUSTOM_7') ? '5' : '10';
    return handle_confirmed_transaction($member, '_' . $code, $status, '', '', '', $amount, 'USD', $txn, '', '', 'fixture');
}
foreach (array('CUSTOM_7', 'PERMISSION_9') as $code) {
    tc('Core payment lifecycle ' . $code, function () use ($code) {
        reset_fixture();
        $db = $GLOBALS['SITE_DB'];
        foreach (array('Pending', 'Cancelled') as $status) {
            dispatch_fixture($code, ($status === 'Cancelled') ? 'cancelled' : 'first', $status);
            ck(!$db->ledger && !$db->writes && !$GLOBALS['mails'] && !$GLOBALS['notifications'], 'no early fulfilment');
        }
        dispatch_fixture($code, 'first');
        $effects = array($db->writes, $db->ledger, $GLOBALS['notifications'], $GLOBALS['mails']);
        ck(count($db->writes) === ($code === 'CUSTOM_7' ? 1 : 2) && count($db->ledger) === 1 && count($GLOBALS['mails']) === 1, 'first delivery');
        ck(strpos(reset($db->ledger), 'complete:') === 0, 'completed claim');
        dispatch_fixture($code, 'first');
        ck(count($db->transactions) === 3, 'Core suppressed duplicate completion');
        ck($effects === array($db->writes, $db->ledger, $GLOBALS['notifications'], $GLOBALS['mails']), 'replay no effects');
        try {
            dispatch_fixture($code, 'first', 'Completed', '43');
            ck(false, 'identity conflict');
        } catch (RuntimeException $e) {
            ck(strpos($e->getMessage(), 'Pointstore transaction') === 0, 'conflict reported');
        }
        ck(count($db->writes) === ($code === 'CUSTOM_7' ? 1 : 2), 'no conflicting delivery');
        if ($code === 'CUSTOM_7') {
            dispatch_fixture($code, 'second');
            ck(count($db->writes) === 2 && count($db->ledger) === 2, 'repeatable sale');
        }
    });
    foreach (array('insert', 'race', 'finish') as $fault) {
        tc($code . ' ' . $fault, function () use ($code, $fault) {
            reset_fixture();
            $db = $GLOBALS['SITE_DB'];
            $db->fault = $fault;
            for ($i = 0; $i < 2; $i++) {
                try {
                    dispatch_fixture($code, 'fault');
                    ck(false, 'unexpected success');
                } catch (RuntimeException $e) {
                    ck(strpos($e->getMessage(), 'Pointstore') === 0, 'claim failure reported');
                }
            }
            ck(count($db->writes) === ($fault === 'finish' ? ($code === 'CUSTOM_7' ? 1 : 2) : 0), 'bounded fulfilment');
        });
    }
    foreach (array('disabled', 'owned', 'guest', 'deleted', 'invalid', 'blank', 'zero') as $case) {
        tc($code . ' ' . $case, function () use ($code, $case) {
            reset_fixture();
            $db = $GLOBALS['SITE_DB'];
            $custom = ($code === 'CUSTOM_7');
            $row =& $db->tables[$custom ? 'pstore_customs' : 'pstore_permissions'][0];
            if ($case === 'disabled') { $row[$custom ? 'c_enabled' : 'p_enabled'] = 0; }
            if ($case === 'zero') { $row[$custom ? 'c_cost' : 'p_cost'] = 0; }
            if ($case === 'owned') {
                if ($custom) { $row['c_one_per_member'] = 1; }
                $db->existing = 1;
            }
            $callback = $custom ? 'handle_custom_purchase' : 'handle_permission_purchase';
            $member = array('guest' => '0', 'deleted' => '404', 'invalid' => '42x')[$case] ?? '42';
            try {
                $callback($member, array(), $code, 'Completed', ($case === 'blank') ? '' : 'test');
                ck(false, 'must reject');
            } catch (RuntimeException $e) {
                ck($case === 'owned' ? strpos($e->getMessage(), 'Pointstore entitlement already') === 0 : $e->getMessage() === 'warn:MISSING_RESOURCE', 'blocked at completion');
            }
            ck(($case === 'owned' ? strpos(reset($db->ledger), 'pending:') === 0 : !$db->ledger) && !$db->writes && !$GLOBALS['mails'] && !$GLOBALS['notifications'], 'no delivery');
        });
    }
}
foreach (array('member_privileges', 'member_page_access', 'member_category_access', 'member_zone_access') as $kind) {
    foreach (array('active', 'permanent', 'expired', 'unlimited', 'changed') as $case) {
        tc('renew ' . $kind . ' ' . $case, function () use ($kind, $case) {
            reset_fixture();
            $db = $GLOBALS['SITE_DB'];
            $row =& $db->tables['pstore_permissions'][0];
            $row['p_type'] = $kind;
            $row['p_hours'] = ($case === 'unlimited') ? null : 2;
            $map = get_sales_permission_map($row, 42);
            $hook = new Hook_ecommerce_permission();
            $db->tables[$kind] = array($map + array('active_until' => 1000));
            ck(pointstore_permission_state($kind, $map, 999)[0] === ECOMMERCE_PRODUCT_ALREADY_HAS, 'before boundary');
            ck(pointstore_permission_state($kind, $map, 1000) === array(ECOMMERCE_PRODUCT_AVAILABLE, 1000), 'at expiry');
            if ($case === 'active' || $case === 'permanent') {
                $db->tables[$kind][0]['active_until'] = ($case === 'active') ? time() + 3600 : null;
                ck($hook->is_available('PERMISSION_9', 42) === ECOMMERCE_PRODUCT_ALREADY_HAS, 'protected');
                try { dispatch_fixture('PERMISSION_9', 'blocked'); ck(false, 'blocked'); }
                catch (RuntimeException $e) { ck(strpos($e->getMessage(), 'Pointstore entitlement already') === 0, 'no early renewal'); }
                ck(!$db->writes && strpos(reset($db->ledger), 'pending:') === 0 && !$GLOBALS['mails'], 'held for review');
                return;
            }
            ck($hook->is_available('PERMISSION_9', 42) === ECOMMERCE_PRODUCT_AVAILABLE, 'expired');
            if ($case === 'changed') { $db->fault = 'changed'; }
            $GLOBALS['ZONE_ACCESS_CACHE'] = array('stale');
            $before = time();
            try { dispatch_fixture('PERMISSION_9', 'renew'); }
            catch (RuntimeException $e) {
                ck($case === 'changed' && strpos($e->getMessage(), 'Pointstore renewal') === 0, 'lost update');
                ck(!$db->writes && !$GLOBALS['mails'] && strpos(reset($db->ledger), 'pending:') === 0, 'reconcile');
                return;
            }
            ck($case !== 'changed' && !$GLOBALS['ZONE_ACCESS_CACHE'], 'cache cleared');
            $until = $db->tables[$kind][0]['active_until'];
            ck($case === 'unlimited' ? $until === null : ($until >= $before + 7200 && $until <= time() + 7200), 'new term');
            dispatch_fixture('PERMISSION_9', 'renew');
            ck(count($db->writes) === 2 && $db->writes[1][0] === 'sales' && count($GLOBALS['mails']) === 1, 'replay ignored');
            ck($hook->is_available('PERMISSION_9', 42) === ECOMMERCE_PRODUCT_ALREADY_HAS, 'renewed');
        });
    }
}
tc('explicit denial', function () {
    reset_fixture();
    $db = $GLOBALS['SITE_DB'];
    $row =& $db->tables['pstore_permissions'][0];
    $row['p_type'] = 'member_privileges';
    $map = get_sales_permission_map($row, 42);
    $map['the_value'] = 0;
    $db->tables['member_privileges'] = array($map + array('active_until' => 1000));
    ck((new Hook_ecommerce_permission())->is_available('PERMISSION_9', 42) === ECOMMERCE_PRODUCT_PROHIBITED, 'deny preserved');
});
foreach (array(0, -1, '1.5', 'bad', 99999999) as $hours) {
    tc('invalid duration ' . $hours, function () use ($hours) {
        reset_fixture();
        $GLOBALS['SITE_DB']->tables['pstore_permissions'][0]['p_hours'] = $hours;
        $hook = new Hook_ecommerce_permission();
        ck(!$hook->get_products() && $hook->is_available('PERMISSION_9', 42) === ECOMMERCE_PRODUCT_DISABLED, 'invalid term');
    });
}
foreach (array('CUSTOM_7', 'PERMISSION_9') as $code) {
    tc('sale failure ' . $code, function () use ($code) {
        reset_fixture();
        $db = $GLOBALS['SITE_DB'];
        $db->tables['pstore_customs'][0]['c_one_per_member'] = 1;
        $db->fault = 'sale';
        for ($i = 0; $i < 2; $i++) {
            try {
                dispatch_fixture($code, 'unconfirmed');
                ck(false, 'must stop before mail');
            } catch (RuntimeException $e) {
                ck(strpos($e->getMessage(), $i ? 'Pointstore transaction pending' : 'Pointstore sale unconfirmed') === 0, 'reconcile sale failure');
            }
        }
        ck(count($db->ledger) === 1 && strpos(reset($db->ledger), 'pending:') === 0, 'pending without lock');
        ck(count($db->writes) === ($code === 'CUSTOM_7' ? 0 : 1) && !$GLOBALS['mails'] && !$GLOBALS['notifications'], 'no success message or repeat grant');
    });
}
// No external requests. Capture the FX cache and provide synthetic rates.
function get_value_newer_than($key, $cutoff, $elective) {
    ck($key === 'currency_USD_EUR' && $elective && abs(time() - 86400 - $cutoff) <= 2, 'one-day rate cutoff');
    return ($GLOBALS['fx_date'] > $cutoff) ? $GLOBALS['fx_rate'] : null;
}
function set_value($key, $value, $elective) {
    ck($key === 'currency_USD_EUR' && $elective, 'rate-only cache');
    $GLOBALS['fx_date'] = time();
    $GLOBALS['fx_rate'] = $value;
}
function http_download_file(...$args) { ++$GLOBALS['fx_requests']; return $GLOBALS['fx_response']; }
function escape_html($text) { return $text; }
function float_format($amount) { return float_to_raw_string($amount); }

tc('display exchange rates', function () {
    reset_fixture();
    $GLOBALS['fx_requests'] = 0;
    $GLOBALS['fx_rate'] = '2';
    $GLOBALS['fx_date'] = time() - 90000;
    $GLOBALS['fx_response'] = '{"USD_EUR":{"val":0.875}}';
    ck(currency_convert(2.00, 'USD', 'EUR', true) === '&euro;1.75', 'replace stale rate');
    ck(currency_convert(1.00, 'USD', 'eur') === 0.88 && $GLOBALS['fx_requests'] === 1, 'reuse rate and round');
    ck(currency_convert(1.00, 'USD', 'USD') === 1.0 && $GLOBALS['fx_requests'] === 1, 'same currency');
    ck(currency_convert(0.001, 'USD', 'EUR', true) === '$0.00', 'sub-cent display fallback');
    ck(currency_convert(2.00, 'USD', 'ZZZ', true) === '$2.00' && $GLOBALS['fx_requests'] === 1, 'unknown destination');
    ck(currency_convert(2.00, 'ZZZ', 'USD') === null, 'unknown source');
    foreach (array(false, 'bad', '{"USD_EUR":{"val":-2}}', '{"USD_EUR":{"val":"0"}}', '{"USD_EUR":{"val":[]}}') as $response) {
        $GLOBALS['fx_rate'] = 'invalid';
        $GLOBALS['fx_response'] = $response;
        ck(currency_convert(2.00, 'USD', 'EUR', true) === '$2.00', 'retain original currency');
    }
    ck(pointstore_money_quote(20) === array('2.00', 'USD'), 'display currency never changes settlement');
});
foreach (array('CUSTOM_7', 'PERMISSION_9') as $code) {
    foreach (array(
        array(1, '200', '0.01'), array(1, '201', '0.00'), array(1, '199', '0.01'),
        array(201, '200.0', '1.01'), array(1, '3', '0.33'), array(2, '3', '0.67'),
        array(1, '0.125', '8.00'), array(1, '100.0', '0.01'), array(50, '2.5', '20.00'),
        array(2147483647, '100', '21474836.47'), array(1, '0.00000000000000001', null),
        array(1, '10oops', null), array(1, '1e999', null), array(1, '0.0', null),
        array(-1, '1', null), array(1.5, '1', null),
    ) as list($points, $rate, $expected)) {
        tc('price ' . $code . '-' . $points . '/' . $rate, function () use ($code, $points, $rate, $expected) {
            reset_fixture();
            $custom = ($code === 'CUSTOM_7');
            $GLOBALS['rate'] = $rate;
            $GLOBALS['currency'] = 'eur';
            $db = $GLOBALS['SITE_DB'];
            $db->tables[$custom ? 'pstore_customs' : 'pstore_permissions'][0][$custom ? 'c_cost' : 'p_cost'] = $points;
            $hook = $custom ? new Hook_ecommerce_custom() : new Hook_ecommerce_permission();
            $products = $hook->get_products();
            $available = $hook->is_available($code, 42);
            if ($expected === null) {
                ck(!$products && $available === ECOMMERCE_PRODUCT_DISABLED, 'not for sale');
                $callback = $custom ? 'handle_custom_purchase' : 'handle_permission_purchase';
                try { $callback('42', array(1 => '0.00', 5 => 'EUR'), $code, 'Completed', 'unpriced'); ck(false, 'must block'); }
                catch (RuntimeException $e) { ck($e->getMessage() === 'warn:MISSING_RESOURCE', 'invalid completion'); }
                ck(!$db->writes && !$db->ledger && !$GLOBALS['mails'], 'no free sale');
                return;
            }
            ck($products[$code][1] === $expected && $products[$code][5] === 'EUR' && $available === ECOMMERCE_PRODUCT_AVAILABLE, 'exact quote');
            handle_confirmed_transaction('42', '_' . $code, 'Completed', '', '', '', $expected, 'EUR', 'paid', '', '', 'fixture');
            ck(count($db->writes) === ($custom ? 1 : 2), 'settled quote');
        });
    }
    foreach (array(array(1 => '9.99', 5 => 'USD'), array(1 => ($code === 'CUSTOM_7') ? '5.00' : '10.00', 5 => 'EUR'), array()) as $details) {
        tc('stale quote ' . $code . json_encode($details), function () use ($code, $details) {
            reset_fixture();
            $callback = ($code === 'CUSTOM_7') ? 'handle_custom_purchase' : 'handle_permission_purchase';
            try { $callback(42, $details, $code, 'Completed', 'changed'); ck(false, 'stale quote'); }
            catch (RuntimeException $e) { ck(strpos($e->getMessage(), 'Pointstore price') === 0, 'quote mismatch'); }
            ck(!$GLOBALS['SITE_DB']->writes && !$GLOBALS['mails'], 'no delivery');
        });
    }
}
require $root . '/site/pages/modules/purchase.php';
function get_screen_title($name) { return $name; }
function warn_screen($title, $reason) { return $reason; }
foreach (array('CUSTOM_7', 'PERMISSION_9') as $code) {
    tc('missing price in wizard ' . $code, function () use ($code) {
        reset_fixture();
        $GLOBALS['rate'] = '0';
        ck((new Module_purchase())->_check_availability($code) === 'ECOMMERCE_PRODUCT_MISSING', 'stale checkout');
        $GLOBALS['rate'] = '100.0';
        $GLOBALS['currency'] = 'ZZZ';
        ck(find_product($code) === null, 'unsupported settlement currency');
    });
    foreach (array('PURCHASE_WRONG_PRICE', 'PURCHASE_WRONG_CURRENCY') as $reason) {
        tc($code . '-' . $reason, function () use ($code, $reason) {
            reset_fixture();
            $amount = ($reason === 'PURCHASE_WRONG_PRICE') ? '0.00' : (($code === 'CUSTOM_7') ? '5.00' : '10.00');
            ob_start();
            try {
                handle_confirmed_transaction('42', '_' . $code, 'Completed', '', '', '', $amount, ($reason === 'PURCHASE_WRONG_PRICE') ? 'USD' : 'EUR', 'wrong', '', '', 'fixture');
                ck(false, 'must stop');
            } catch (ErrorException $e) {
                ck($e->getMessage() === $reason && $e->getSeverity() === E_USER_NOTICE, 'Core rejection');
            } finally {
                ob_end_clean();
            }
            $db = $GLOBALS['SITE_DB'];
            ck(!$db->transactions && !$db->ledger && !$db->writes && !$GLOBALS['mails'], 'no effects');
        });
    }
}
if (!defined('POINTSTORE_RACE_FIXTURE')) {
    function get_member() { return 42; }
    function get_param_string($key, $default = '') { return ($key === 'type_code') ? $GLOBALS['wizard_code'] : 'fixture'; }
    class Hook_fixture {}
    function inform_screen($title, $body) { return $body; }
}
foreach (array('CUSTOM_7', 'PERMISSION_9') as $code) {
    tc('free wizard ' . $code, function () use ($code) {
        reset_fixture();
        $GLOBALS['wizard_code'] = $code;
        $db = $GLOBALS['SITE_DB'];
        $GLOBALS['rate'] = '100000';
        $db->tables['pstore_permissions'][0]['p_title'] = $db->tables['pstore_customs'][0]['c_title'];
        $wizard = new Module_purchase();
        ck($wizard->pay() === 'FREE_PURCHASE', 'no provider');
        $tx = $db->transactions[0];
        ck(($tx['t_amount'] === '0.00') && ($tx['t_currency'] === 'USD') && ($tx['t_via'] === 'manual') && ($tx['t_type_code'] === $code), 'exact free product');
        ck(end($db->writes)[1]['purchasetype'] === (($code === 'CUSTOM_7') ? 'PURCHASE_CUSTOM_PRODUCT' : 'PURCHASE_PERMISSION_PRODUCT'), 'correct sale');
        ck(count($GLOBALS['mails']) === 1, 'one delivery');
        if ($code === 'CUSTOM_7') {
            ck($wizard->pay() === 'FREE_PURCHASE' && $db->transactions[1]['id'] !== $tx['id'] && count($db->writes) === 2, 'unique repeatable free transactions');
        }
    });
    tc('repriced free wizard ' . $code, function () use ($code) {
        reset_fixture();
        try {
            handle_confirmed_transaction('42', 'stale', 'Completed', '', '', 'Free', '0.00', 'USD', 'manual-test', '', '', 'manual', $code);
            ck(false, 'no longer free');
        } catch (RuntimeException $e) {
            ck($e->getMessage() === 'warn:ECOMMERCE_PRODUCT_MISSING', 'stale free selection');
        }
        ck(!$GLOBALS['SITE_DB']->transactions && !$GLOBALS['SITE_DB']->writes, 'no paid delivery');
    });
}
require $root . '/sources/hooks/systems/ecommerce_via/paypal.php';
function post_param_string($key, $default = null) { return $_POST[$key] ?? $default; }
function post_param_integer($key, $default = null) { return intval($_POST[$key] ?? $default); }
function running_script($name) { return false; }
function fixture_ipn($extra = array(), $response = 'VERIFIED') {
    $GLOBALS['fixture_options'] = array('ecommerce_test_mode' => '0', 'primary_paypal_email' => 'shop@example.invalid', 'ipn' => 'shop@example.invalid');
    $GLOBALS['fx_response'] = $response;
    $GLOBALS['fx_requests'] = 0;
    $_POST = $extra + array('txn_id' => 'pay', 'txn_type' => 'web_accept', 'custom' => '42', 'item_name' => '_CUSTOM_7', 'payment_status' => 'Completed', 'mc_gross' => '5.00', 'mc_currency' => 'USD', 'receiver_email' => 'shop@example.invalid');
    $tuple = (new Hook_paypal())->handle_transaction();
    if ($tuple === null) { return null; }
    ck($GLOBALS['fx_requests'] === 1, 'provider mock consulted');
    $tuple[] = 'paypal';
    return handle_confirmed_transaction(...$tuple);
}
function review_only($f) {
    try { $f(); } catch (RuntimeException $e) {
        ck(strpos($e->getMessage(), 'Pointstore') === 0, 'review reason ' . $e->getMessage());
        return;
    }
    ck(false, 'expected reconciliation');
}
foreach (array('CUSTOM_7', 'PERMISSION_9') as $code) {
    foreach (array('history', 'gateway', 'amount', 'currency', 'member', 'product', 'terminal') as $kind) {
        tc('reconcile ' . $code . ' ' . $kind, function () use ($code, $kind) {
            reset_fixture();
            $db = $GLOBALS['SITE_DB'];
            dispatch_fixture($code, 'old');
            $db->ledger = array();
            $db->writes = $GLOBALS['mails'] = $GLOBALS['notifications'] = array();
            $row = &$db->tables['transactions'][0];
            if ($kind === 'gateway') { $row['t_via'] = 'other'; }
            if ($kind === 'amount') { $row['t_amount'] = '2'; }
            if ($kind === 'currency') { $row['t_currency'] = 'EUR'; }
            if ($kind === 'member') { $row['t_purchase_id'] = '43'; }
            if ($kind === 'product') { $row['t_type_code'] = 'CUSTOM_88'; }
            if ($kind === 'terminal') { $row['t_status'] = 'Failed'; }
            review_only(function () use ($code) { dispatch_fixture($code, 'old'); });
            ck(count($db->transactions) === 1 && !$db->writes && !$db->ledger && !$GLOBALS['mails'] && !$GLOBALS['notifications'], 'historical effects');
        });
    }
    foreach (array('Refunded', 'Reversed', 'Canceled_Reversal') as $status) {
        tc('review ' . $status . ' ' . $code, function () use ($code, $status) {
            reset_fixture();
            $db = $GLOBALS['SITE_DB'];
            $buy = array('item_name' => '_' . $code, 'mc_gross' => ($code === 'CUSTOM_7') ? '5.00' : '10.00');
            fixture_ipn($buy);
            $before = array($db->writes, $db->ledger, $GLOBALS['mails'], $GLOBALS['notifications']);
            $update = array('txn_type' => 'adjustment', 'item_name' => '', 'custom' => '-1', 'payment_status' => $status, 'txn_id' => 'refund', 'parent_txn_id' => 'pay', 'mc_gross' => '-' . $buy['mc_gross']);
            $db->tables['pstore_customs'] = $db->tables['pstore_permissions'] = array();
            fixture_ipn($update);
            fixture_ipn($update);
            fixture_ipn(array('mc_currency' => 'EUR') + $update);
            ck($db->transactions[2]['t_pending_reason'] === 'Pointstore review required', 'conflicting adjustment queued');
            ck(count($db->transactions) === 3 && $db->transactions[1]['t_type_code'] === $code && $db->transactions[1]['t_status'] === $status && $db->transactions[1]['t_purchase_id'] === '42', 'linked adjustment once');
            ck($before === array($db->writes, $db->ledger, $GLOBALS['mails'], $GLOBALS['notifications']), 'no entitlement change');
        });
    }
}
tc('PayPal exact product selection', function () {
    reset_fixture();
    $db = $GLOBALS['SITE_DB'];
    $db->tables['pstore_customs'][0]['c_title'] = '_PERMISSION_9';
    fixture_ipn(array('item_name' => '_PERMISSION_9', 'mc_gross' => '10.00'));
    ck($db->transactions[0]['t_type_code'] === 'PERMISSION_9', 'ignore conflicting title');
});
tc('verified PayPal sequence', function () {
    reset_fixture();
    $db = $GLOBALS['SITE_DB'];
    fixture_ipn(array(), 'INVALID');
    fixture_ipn(array('receiver_email' => 'other@example.invalid'));
    fixture_ipn(array('test_ipn' => 1));
    ck(!$db->transactions, 'ignored');
    fixture_ipn(array('payment_status' => 'Created'));
    fixture_ipn(array('payment_status' => 'Pending'));
    ck(count($db->transactions) === 1 && !$db->writes, 'pending only');
    fixture_ipn(array('mc_gross' => '5.25', 'tax' => '0.25'));
    fixture_ipn();
    fixture_ipn(array('payment_status' => 'Pending'));
    ck(count($db->transactions) === 2 && count($db->writes) === 1, 'one charge');
});
tc('adjustment arrived first', function () {
    reset_fixture();
    $db = $GLOBALS['SITE_DB'];
    fixture_ipn(array('payment_status' => 'Refunded', 'txn_id' => 'part', 'parent_txn_id' => 'pay', 'mc_gross' => '-1.50'));
    review_only(function () { fixture_ipn(); });
    ck(count($db->transactions) === 1 && !$db->writes && !$db->ledger, 'hold for review');
});
$GLOBALS['fixture_addons']['pointstore_to_main'] = true;
foreach (array('member_zone_access', 'member_page_access', 'member_category_access', 'member_privileges') as $table) {
    foreach (array('full', 'reverse', 'partial', 'changed', 'race', 'unlimited', 'renewed', 'legacy', 'other', 'missing', 'cancel', 'multiple', 'currency', 'member', 'code', 'no-parent', 'same-id') as $case) {
        tc($table . ' refund ' . $case, function () use ($table, $case) {
            reset_fixture();
            $db = $GLOBALS['SITE_DB'];
            $item = &$db->tables['pstore_permissions'][0];
            $item['p_type'] = $table;
            $item['p_hours'] = ($case === 'unlimited') ? null : 2;
            $map = get_sales_permission_map($item, 42);
            if ($case === 'renewed') { $db->tables[$table] = array($map + array('active_until' => time() - 1)); }
            fixture_ipn(array('item_name' => '_PERMISSION_9', 'mc_gross' => '10.00'));
            if ($case !== 'renewed') { $db->tables[$table] = array($db->writes[0][1]); }
            if ($case === 'changed') { $db->tables[$table][0]['active_until'] += 600; }
            if ($case === 'race') { $db->fault = 'changed'; }
            if ($case === 'other') { $item['p_type'] = ($table === 'member_zone_access') ? 'member_page_access' : 'member_zone_access'; }
            if ($case === 'missing') { unset($db->tables['pstore_permissions']); }
            if ($case === 'legacy') { unset($db->ledger['pstore_grant_' . hash('sha256', 'pay')]); }
            $previous = $db->tables[$table];
            $adjust = array('item_name' => '_PERMISSION_9', 'txn_id' => 'adj', 'parent_txn_id' => 'pay', 'payment_status' => 'Refunded', 'mc_gross' => '-10.00');
            if ($case === 'reverse') { $adjust['payment_status'] = 'Reversed'; }
            if ($case === 'cancel') { $adjust['payment_status'] = 'Canceled_Reversal'; }
            if ($case === 'partial') { $adjust['mc_gross'] = '-2.00'; }
            if ($case === 'multiple') { fixture_ipn(array('txn_id' => 'firstpart', 'mc_gross' => '-1.00') + $adjust); }
            if ($case === 'currency') { $adjust['mc_currency'] = 'EUR'; }
            if ($case === 'code') { $adjust['item_name'] = '_PERMISSION_8'; }
            if ($case === 'no-parent') { $adjust['parent_txn_id'] = '-1'; }
            if ($case === 'same-id') { $adjust['txn_id'] = 'pay'; }
            if ($case === 'member') { $adjust['custom'] = '43'; }
            fixture_ipn($adjust);
            fixture_ipn($adjust);
            $auto = in_array($case, array('full', 'reverse'), true);
            ck($auto ? ($db->tables[$table][0]['active_until'] < time()) : ($previous === $db->tables[$table]), 'expiry decision');
            ck(end($db->transactions)['t_pending_reason'] === ($auto ? 'Pointstore grant expired' : 'Pointstore review required'), 'review decision');
            ck(count($db->writes) === ($auto ? 3 : 2) && count($GLOBALS['mails']) === 1, 'single delivery');
        });
    }
}
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'failures' => $failures, 'limits' => 'Actual three addon payloads and Core ecommerce constants/find_product_row dispatcher, with named in-memory projection-aware DB/forum/config/translation/Tempcode/mail/notification/require services. Native scalar conversions, time and callback invocation only. No actual SQL/CMS bootstrap/override discovery/Tempcode/real payments/providers/permission grants/mail/notifications/installation/FPM/browser/security/payment lifecycle acceptance. Synthetic handle_confirmed_transaction events exercise callbacks. SQL concurrency is tested separately. No gateway retry acceptance.')) . "\n";
exit($failures ? 1 : 0);
