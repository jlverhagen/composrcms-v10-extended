<?php
// CLI only. No database connection or physical repair.
if (PHP_SAPI !== 'cli') {
    exit;
}
define('CHECK_CONTEXT__INSTALL', 1);
function get_db_type() { return 'mysqli'; }
function get_table_prefix() { return 'cms_'; }
function db_escape_string($s) { return $s; }
class Hook_Health_Check
{
    public $result;
    public function assert_true($ok, $message) { $this->result = $ok; }
}
require_once __DIR__ . '/../../../sources_custom/hooks/systems/health_checks/integrity.php';

class HealthRepairFixture
{
    public $check;
    public $metadata;
    public $repair;
    public $ops = '';
    public function query_select($table, $fields) { return array(array('m_table' => 'news')); }
    public function query($sql, $max, $start, $fail_ok)
    {
        if (!$fail_ok || !in_array($sql, array('CHECK TABLE `cms_news`', 'REPAIR TABLE `cms_news`'), true)) {
            throw new Exception($sql);
        }
        $this->ops .= $sql[0];
        return ($sql[0] === 'C') ? $this->check : $this->repair;
    }
    public function _query($sql, ...$args)
    {
        if (($args[7] !== true) || ($args[2] !== true) || !str_contains($sql, "TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cms_news'")) {
            throw new Exception($sql);
        }
        $this->ops .= 'M';
        return $this->metadata;
    }
}

$ok = array('Msg_type' => 'status', 'Msg_text' => 'OK');
$error = array('Msg_type' => 'error', 'Msg_text' => 'corrupt');
$bad = array('Msg_type' => 'status', 'Msg_text' => 'Operation failed');
$mine = array('cms_name' => 'cms_news', 'cms_engine' => 'MyISAM');
$cases = array(
    array(array($ok), true, array($mine), null, 'C', true),
    array(array($error), false, array($mine), null, 'C', false),
    array(null, true, array($mine), null, 'C', false),
    array(array(), true, array($mine), null, 'C', false),
    array(array($error, $ok), true, array($mine), null, 'C', true),
    array(array($error, $bad), true, array($mine), array($error, $ok), 'CMR', true),
    array(array($error), true, array($mine), array($ok, $bad), 'CMR', false),
    array(array($error), true, array($mine), null, 'CMR', false),
    array(array($error), true, array($mine), array(array('Msg_type' => 'error', 'Msg_text' => 'OK')), 'CMR', false),
);
foreach (array(null, array(), array($mine, $mine), array(array('cms_name' => 'CMS_NEWS') + $mine), array(array('cms_engine' => 'InnoDB') + $mine), array(array('cms_engine' => 'MEMORY') + $mine)) as $metadata) {
    $cases[] = array(array($error), true, $metadata, null, 'CM', false);
}
foreach ($cases as $i => list($check, $automatic, $metadata, $repair, $ops, $expected)) {
    $SITE_DB = new HealthRepairFixture();
    $SITE_DB->check = $check;
    $SITE_DB->metadata = $metadata;
    $SITE_DB->repair = $repair;
    $hook = new Hook_health_check_integrity();
    $hook->testDatabaseCorruption(0, false, $automatic);
    if (($SITE_DB->ops !== $ops) || ($hook->result !== $expected)) {
        throw new Exception('Unexpected repair outcome in case ' . $i);
    }
}
echo 'PASS ' . count($cases) . " Health Check cases\n";
