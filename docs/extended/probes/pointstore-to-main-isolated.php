<?php
/** Direct addon/Core dispatcher source; all DB/mail/notification effects are captured. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; try { $f(); } catch (Throwable $e) { $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
function cms_version_number() { return 10.0; }
function require_lang($n) { ck(in_array($n, array('ecommerce', 'pointstore'), true), 'language dependency'); }
function require_code($n) { ck(in_array($n, array('notifications', 'mail', 'hooks/systems/ecommerce/custom', 'hooks/systems/ecommerce/permission'), true), 'named dependency: ' . $n); }
function get_option($n) { return $n === 'currency' ? 'USD' : $GLOBALS['rate']; }
function float_to_raw_string($n) { return (string)$n; } // Explicit formatting adapter; no Core rounding acceptance.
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
function is_guest($id) { return $id === 0; }
function find_all_hooks($system, $type) { ck($system === 'systems' && $type === 'ecommerce', 'Core discovery service'); return array('custom' => 'sources_custom', 'permission' => 'sources_custom'); }
function object_factory($class, $allow = false) { return new $class(); }
function mixed() { return null; }
class Tempcode { public $text; public function __construct($s = '') { $this->text = $s; } }
class ForumFixture { public function get_username($m, $display = false) { return 'fixture-user'; } public function get_member_email_address($m) { return 'member@example.invalid'; } }
class DatabaseFixture {
    public $tables = array(); public $queries = array(); public $writes = array(); public $existing = null;
    public function query_select($table, $fields, $where, $extra = '', $max = null) {
        $this->queries[] = array($table, $fields, $where, $max); $out = array();
        foreach ($this->tables[$table] ?? array() as $row) {
            foreach ($where as $key => $value) { if ($row[$key] != $value) { continue 2; } }
            $out[] = $fields === array('*') ? $row : array_intersect_key($row, array_flip($fields));
            if ($max !== null && count($out) >= $max) { break; }
        } return $out;
    }
    public function query_select_value_if_there($table, $field, $where) { $this->queries[] = array($table, $field, $where); return $this->existing; }
    public function query_insert($table, $map, $id = false) { $this->writes[] = array($table, $map, $id); return $id ? 71 : null; }
}
function reset_fixture() {
    $GLOBALS['SITE_DB'] = new DatabaseFixture(); $GLOBALS['FORUM_DRIVER'] = new ForumFixture();
    $GLOBALS['notifications'] = array(); $GLOBALS['mails'] = array(); $GLOBALS['rate'] = '10';
    $GLOBALS['SITE_DB']->tables = array('pstore_customs' => array(array('id' => 7, 'c_title' => 'Custom & title', 'c_cost' => 50, 'c_enabled' => 1, 'c_one_per_member' => 0, 'c_description' => 'custom description', 'c_mail_subject' => 'Subject', 'c_mail_body' => 'Actual custom body')), 'pstore_permissions' => array(array('id' => 9, 'p_title' => 'Permission title', 'p_cost' => 100, 'p_enabled' => 1, 'p_description' => 'permission description', 'p_type' => 'member_zone_access', 'p_zone' => 'site', 'p_page' => 'downloads', 'p_module' => 'downloads', 'p_category' => '1', 'p_privilege' => 'view_private_content', 'p_hours' => null, 'p_mail_subject' => 'Permission subject', 'p_mail_body' => 'Permission body')));
}
require $root . '/sources/ecommerce.php'; init__ecommerce();
require $root . '/sources_custom/hooks/systems/addon_registry/pointstore_to_main.php';
require $root . '/sources_custom/hooks/systems/ecommerce/custom.php';
require $root . '/sources_custom/hooks/systems/ecommerce/permission.php';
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
        call_user_func_array('handle_custom_purchase', array(42, array(), 'CUSTOM_7', 'Completed', 'synthetic-txn'));
        $writes = $GLOBALS['SITE_DB']->writes; ck(count($writes) === 1 && $writes[0][0] === 'sales', 'one captured sale'); ck($writes[0][1]['memberid'] === 42 && $writes[0][1]['details2'] === '7', 'sale identity');
        ck(count($GLOBALS['notifications']) === 1 && $GLOBALS['notifications'][0][1] === 'custom7_71', 'notification identity');
        ck(count($GLOBALS['mails']) === ($subject === '' ? 0 : 1), 'optional mail');
        if ($subject !== '') { ck($GLOBALS['mails'][0][0] === $subject && $GLOBALS['mails'][0][1] === 'Actual custom body', 'correct schema mail fields'); ck($GLOBALS['mails'][0][2] === array('member@example.invalid'), 'mail recipient captured'); }
    });
}
foreach (array('member_privileges', 'member_category_access', 'member_page_access', 'member_zone_access') as $kind) { foreach (array(null, 0, 1, 24) as $hours) { foreach (array('', 'Permission subject') as $subject) {
    tc('permission fulfillment ' . json_encode(array($kind, $hours, $subject)), function () use ($kind, $hours, $subject) {
        reset_fixture(); $row =& $GLOBALS['SITE_DB']->tables['pstore_permissions'][0]; $row['p_type'] = $kind; $row['p_hours'] = $hours; $row['p_mail_subject'] = $subject;
        $expected = array('member_id' => 42);
        if ($kind === 'member_privileges') { $expected += array('privilege' => 'view_private_content', 'the_page' => 'downloads', 'module_the_name' => 'downloads', 'category_name' => '1', 'the_value' => '1'); }
        elseif ($kind === 'member_category_access') { $expected += array('module_the_name' => 'downloads', 'category_name' => '1'); }
        elseif ($kind === 'member_page_access') { $expected += array('zone_name' => 'site', 'page_name' => 'downloads'); }
        else { $expected += array('zone_name' => 'site'); }
        ck(get_sales_permission_map($row, 42) === $expected, 'permission schema map');
        $before = time(); call_user_func_array('handle_permission_purchase', array(42, array(), 'PERMISSION_9', 'Completed', 'synthetic-txn')); $after = time();
        $writes = $GLOBALS['SITE_DB']->writes; ck(count($writes) === 1 && $writes[0][0] === $kind, 'single captured grant'); $map = $writes[0][1]; $expiry = $map['active_until']; unset($map['active_until']); ck($map === $expected, 'grant row');
        ck($hours === null ? $expiry === null : $expiry >= $before + $hours * 3600 && $expiry <= $after + $hours * 3600, 'native expiry arithmetic');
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
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'failures' => $failures, 'limits' => 'Actual three addon payloads and Core ecommerce constants/find_product_row dispatcher, with named in-memory projection-aware DB/forum/config/translation/formatting/Tempcode/mail/notification/require services. Native scalar conversions, time and callback invocation only. No actual SQL/CMS bootstrap/override discovery/Tempcode/real payments/providers/permission grants/mail/notifications/installation/FPM/browser/security/payment lifecycle acceptance. Completed callback shape exercised with synthetic transaction; cancellation/replay/expiry policy remains #193.')) . "\n";
exit($failures ? 1 : 0);
