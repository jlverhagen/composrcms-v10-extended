<?php
// CLI only. Supply a disposable local MariaDB socket with a scratch database
// named grab200. Uses socket authentication and session-local rows only.
if ((PHP_SAPI !== 'cli') || ($argc !== 2) || !is_file(dirname($argv[1]) . '/test.pid')) {
    exit(2);
}
error_reporting(E_ALL);
set_error_handler(function ($level, $message) { throw new ErrorException($message, 0, $level); });
require dirname(__DIR__, 3) . '/sources_custom/remote_content_grabber.php';

function db_get_first_id() { return 1; }
function get_custom_file_base() { throw new RuntimeException('Unexpected destination access'); }
function get_custom_base_url() { throw new RuntimeException('Unexpected URL resolution'); }
function http_download_file() { throw new RuntimeException('Unexpected HTTP'); }

$sql = new mysqli('localhost', getenv('GRAB200_USER') ?: 'root', '', 'grab200', 0, $argv[1]);
if (realpath($sql->query('SELECT @@datadir')->fetch_row()[0]) !== realpath(dirname($argv[1]))) {
    throw new RuntimeException('Use the disposable instance');
}
$sql->query('CREATE TEMPORARY TABLE owned_rows (id INT PRIMARY KEY, body TEXT NULL) ENGINE=MyISAM');
$insert = $sql->prepare('INSERT INTO owned_rows VALUES (?, ?)');
$insert->bind_param('is', $id, $body);
$url = 'http://example.com/a.png?private=1';
for ($id = 1; $id <= 106; $id++) {
    $body = in_array($id, array(1, 102, 105), true) ? '[img]' . $url . '[/img]<img src="' . $url . '">' : null;
    $insert->execute();
}
$read = function () use ($sql) {
    return $sql->query('SELECT * FROM owned_rows ORDER BY id')->fetch_all(MYSQLI_ASSOC);
};
$before = $read();
$FORUM_DB = new class($sql) {
    public $reads = 0;
    public function __construct(private mysqli $sql) {}
    public function query_select($table, $fields, $where, $extra, $max) {
        if (($table !== 'owned_rows') || ($fields !== array('id', 'body')) || $where || ($max !== 100)) {
            throw new RuntimeException('Unexpected SELECT contract');
        }
        $this->reads++;
        return $this->sql->query('SELECT id,body FROM owned_rows ' . $extra . ' LIMIT 100')->fetch_all(MYSQLI_ASSOC);
    }
};
$grabber = new RemoteContentGrabber(array('table'=>'owned_rows', 'content_field'=>'body', 'start_from_id'=>2, 'end_before_id'=>105, 'filename_extractor'=>null));
for ($i = 1; $i <= 2; $i++) {
    ob_start();
    try {
        $result = $grabber->run();
        $log = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if (($result !== array('rows'=>103, 'candidates'=>1)) || !str_contains($log, 'row 102,') || str_contains($log, 'private') || ($read() !== $before) || ($FORUM_DB->reads !== $i * 3)) {
        throw new RuntimeException('Inventory, range, replay or preservation failure');
    }
}
echo PHP_VERSION . " MyISAM PASS - 106 rows unchanged, two plans, six selects\n";
