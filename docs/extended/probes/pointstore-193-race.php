<?php
// CLI only. Run from the root of a private disposable checkout with a
// dedicated socket-only MariaDB instance in ./db and ./private.sock.
if ((PHP_SAPI !== 'cli') || ($argc !== 5) || (realpath($argv[1]) !== getcwd()) || !is_dir('db') || !file_exists('private.sock')) {
    exit(2);
}
define('POINTSTORE_RACE_FIXTURE', true);
require __DIR__ . '/pointstore-to-main-isolated.php';

class PointstoreRaceFixture extends DatabaseFixture
{
    public $conn;
    public $first = true;

    public function query_select_value_if_there($table, $field, $where)
    {
        if ($table !== 'values_elective') {
            return parent::query_select_value_if_there($table, $field, $where);
        }
        $st = $this->conn->prepare('SELECT the_value FROM claims WHERE the_name=?');
        $st->bind_param('s', $where['the_name']);
        $st->execute();
        $value = $st->get_result()->fetch_row()[0] ?? null;
        if ($this->first) {
            $this->first = false;
            // Both readers must observe no claim before either attempts INSERT.
            ck($value === null, 'use a fresh fixture transaction ID');
            $this->conn->query("INSERT INTO waiting VALUES ('" . $where['the_name'] . "')");
            for ($i = 0; $i < 500; $i++) {
                if ((int)$this->conn->query("SELECT COUNT(*) FROM waiting WHERE k='" . $where['the_name'] . "'")->fetch_row()[0] === 2) {
                    return null;
                }
                usleep(10000);
            }
            throw new RuntimeException('barrier timeout');
        }
        return $value;
    }

    public function query_insert($table, $map, $id = false, $fail_ok = false)
    {
        if ($table !== 'values_elective') {
            return parent::query_insert($table, $map, $id, $fail_ok);
        }
        $st = $this->conn->prepare('INSERT INTO claims VALUES (?,?,?)');
        $st->bind_param('ssi', $map['the_name'], $map['the_value'], $map['date_and_time']);
        try {
            $st->execute();
        } catch (mysqli_sql_exception $e) {
            if (!$fail_ok || $e->getCode() !== 1062) {
                throw $e;
            }
        }
    }

    public function query_delete($table, $where)
    {
        ck($table === 'values_elective', 'release only');
        $st = $this->conn->prepare('DELETE FROM claims WHERE the_name=? AND the_value=?');
        $st->bind_param('ss', $where['the_name'], $where['the_value']);
        $st->execute();
    }

    public function query_update($table, $set, $where)
    {
        ck($table === 'values_elective', 'claim update only');
        $st = $this->conn->prepare('UPDATE claims SET the_value=? WHERE the_name=? AND the_value=?');
        $st->bind_param('sss', $set['the_value'], $where['the_name'], $where['the_value']);
        $st->execute();
    }
}

reset_fixture();
$db = new PointstoreRaceFixture();
$db->tables = $GLOBALS['SITE_DB']->tables;
$GLOBALS['SITE_DB'] = $db;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db->conn = new mysqli('localhost', $argv[2], '', 'fixture193', 0, getcwd() . '/private.sock');
list($dir, $isolated) = $db->conn->query('SELECT @@datadir, @@skip_networking')->fetch_row();
ck(($dir === getcwd() . '/db/') && ((int)$isolated === 1), 'private socket only');
try {
    dispatch_fixture($argv[3], $argv[4]);
} catch (RuntimeException $e) {
    if ($e->getMessage() !== 'Pointstore could not confirm exclusive transaction ownership.') {
        throw $e;
    }
}
$n = count(array_filter($db->writes, function ($write) { return $write[0] === 'sales'; }));
ck(count($db->writes) === (($argv[3] === 'CUSTOM_7') ? $n : 2 * $n), 'grant and sale agree');
ck(($n <= 1) && (count($GLOBALS['mails']) === $n) && (count($GLOBALS['notifications']) === (($argv[3] === 'CUSTOM_7') ? $n : 0)), 'effects');
echo $n, "\n";
