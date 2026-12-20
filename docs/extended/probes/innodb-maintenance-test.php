<?php
// CLI only. Exercise real SQL generation and simulate failed CHECK results without damaging a database.
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../../../sources/database.php';
require_once __DIR__ . '/../../../sources/hooks/systems/cleanup/mysql_optimise.php';

function mixed() { return null; }
function get_value($name) { return $GLOBALS['flags'][$name] ?? null; }
function escape_html($s) { return $s; }
function do_lang_tempcode($key, ...$args) { return $key; }
function paragraph($text, $id) { return $text; }
class Tempcode
{
    public $messages = array();
    public function attach($text) { $this->messages[] = $text; }
}

class MaintenanceFixture extends DatabaseConnector
{
    public $queries = array();
    public $engine;
    public $repair;

    public function __construct()
    {
        $this->table_prefix = 'cms_';
        $this->connection_write = $this->connection_read = array();
        $this->static_ob = $this;
    }

    public function db_empty_is_null() { return false; }
    public function db_escape_string($s) { return $s; }

    public function query_select($table, $select = null, $where_map = null, $end = '', $max = null, $start = null, $fail_ok = false, $lang_fields = null)
    {
        return array(array('m_table' => 'stats'));
    }

    public function _query($query, $max = null, $start = null, $fail_ok = false, $get_insert_id = false, $lang_fields = null, $field_prefix = '', $save_as_volatile = false, $force_writer = false)
    {
        return $query;
    }

    public function db_query($sql, $db)
    {
        $op = explode(' ', $sql)[0];
        $this->queries[] = $op;
        switch ($op) {
            case 'CHECK':
                return array(array('Msg_type' => 'error', 'Msg_text' => 'fixture'));
            case 'SELECT':
                if (!str_contains($sql, "TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cms_stats'")) {
                    throw new Exception($sql);
                }
                return $this->engine === null ? array() : array(array('cms_name' => 'cms_stats', 'cms_engine' => $this->engine));
            case 'REPAIR':
                return array(array('Msg_type' => 'status', 'Msg_text' => $this->repair));
            case 'OPTIMIZE':
                return array();
        }
        throw new Exception($sql);
    }
}

$SITE_INFO = array('table_prefix' => 'cms_', 'db_type' => 'mysqli');
$SITE_DB = $DB_STATIC_OBJECT = new MaintenanceFixture();
foreach (array('0', '1') as $enabled) {
    foreach (array(null, '1') as $innodb) {
        $flags = array('enable_delayed_inserts' => $enabled, 'innodb' => $innodb);
        $sql = $SITE_DB->query_insert('stats', array('id' => 1));
        $expected = (($enabled === '1') && ($innodb === null)) ? 'INSERT DELAYED INTO' : 'INSERT INTO';
        if (!str_starts_with($sql, $expected . ' cms_stats ')) {
            throw new Exception($sql);
        }
    }
}
foreach (array('InnoDB', null, 'MEMORY', 'MyISAM') as $engine) {
    foreach (array('OK', 'Operation failed') as $repair) {
        $SITE_DB->engine = $engine;
        $SITE_DB->repair = $repair;
        $SITE_DB->queries = array();
        $result = (new Hook_cleanup_mysql_optimise())->run();
        $expected = array('CHECK', 'SELECT');
        if ($engine === 'MyISAM') {
            $expected[] = 'REPAIR';
            if ($repair === 'OK') {
                $expected[] = 'OPTIMIZE';
            }
        }
        if (($SITE_DB->queries !== $expected) || (in_array('TABLE_FIXED', $result->messages, true) !== in_array('OPTIMIZE', $expected, true))) {
            throw new Exception('Unexpected maintenance outcome for ' . $engine);
        }
    }
}
echo "PASS four insert and eight simulated cleanup cases\n";
