<?php
// Only via remote-grabber-tls.py with a dedicated disposable MariaDB instance.
if (PHP_SAPI !== 'cli' || $argc !== 4 || !is_file(dirname($argv[3]) . '/test.pid')) { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($level, $message) {
    if (error_reporting() & $level) { throw new ErrorException($message, 0, $level); }
    return false;
});
require dirname(__DIR__, 3) . '/sources/database.php';
require dirname(__DIR__, 3) . '/sources_custom/remote_content_grabber.php';
$SITE_INFO = array('db_type'=>'mysqli');
define('STRING_MAGIC_NULL', 'MAGIC_NULL');
define('INTEGER_MAGIC_NULL', -99999);
function mixed() { return null; }
function get_forum_type() { return 'none'; }
function get_custom_file_base() { return $GLOBALS['base']; }
function get_custom_base_url() { return 'https://images.invalid/a&b'; }
$base = $argv[1] . '/rewrite-' . PHP_VERSION;
mkdir($base, 0700);
$journals = $base . '-journals';
mkdir($journals, 0700);
$checks = 0;
function verify200($result, $what) {
    $GLOBALS['checks']++;
    if (!$result) { throw new RuntimeException($what); }
}
function connect200($socket) {
    $db = new mysqli('localhost', getenv('GRAB200_USER') ?: 'root', '', 'grab200', 0, $socket);
    verify200(realpath($db->query('SELECT @@datadir')->fetch_row()[0]) === realpath(dirname($socket)), 'disposable instance only');
    $db->set_charset('utf8mb4');
    return $db;
}
$sql = connect200($argv[3]);
$editor = connect200($argv[3]);
$DB_STATIC_OBJECT = new class($sql) {
    public function __construct(private mysqli $sql) {}
    public function db_get_first_id() { return 1; }
    public function db_escape_string($s) { return $this->sql->real_escape_string($s); }
};
// Keep Core's SELECT and UPDATE builders. Supply only the isolated execution boundary.
class OwnedConnector extends DatabaseConnector
{
    public $before_update = null;
    public $updates = 0;
    public function __construct(private mysqli $sql, $prefix) {
        $this->static_ob = $GLOBALS['DB_STATIC_OBJECT'];
        $this->table_prefix = $prefix;
    }
    public function _query($query, $max = null, $start = null, $fail_ok = false, $get_insert_id = false, $lang_fields = null, $field_prefix = '', $save_as_volatile = false, $force_writer = false) {
        if (str_starts_with($query, 'UPDATE ')) {
            verify200($get_insert_id && $max === 1 && str_contains($query, 'HEX(body)'), 'compare and update');
            $this->updates++;
            if ($this->before_update !== null) { ($this->before_update)(); }
        }
        $result = $this->sql->query($query . ($max === null ? '' : ' LIMIT ' . intval($max)));
        return ($result === true) ? $this->sql->affected_rows : $result->fetch_all(MYSQLI_ASSOC);
    }
}
class RewriteProbe extends RemoteContentGrabber
{
    public $messages = array();
    protected function log($message) { $this->messages[] = $message; }
    protected function new_handle() {
        $ch = curl_init();
        verify200(curl_setopt_array($ch, array(
            CURLOPT_CONNECT_TO=>array('images.invalid:443:127.0.0.1:' . intval($GLOBALS['argv'][2])),
            CURLOPT_CAINFO=>$GLOBALS['argv'][1] . '/cert.pem',
        )), 'loopback transport');
        return $ch;
    }
}
$prefix = 'p' . PHP_VERSION_ID . '_' . bin2hex(random_bytes(3)) . '_';
$FORUM_DB = new OwnedConnector($sql, $prefix);
$table = $prefix . 'owned';
$sql->query("CREATE TABLE $table (id INT PRIMARY KEY, active INT NOT NULL, body TEXT NULL) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$options = array('table'=>'owned','content_field'=>'body','where'=>array('active'=>1),
    'testing_mode'=>false,'journal_dir'=>$journals,'trusted_hosts'=>array('images.invalid'=>'8.8.8.8'),'url_patterns'=>array('^https://images\.invalid/.*$'));
$insert = $sql->prepare("INSERT INTO $table VALUES (?,1,?)");
$insert->bind_param('is', $id, $body);
$read = function ($id) use ($sql, $table) {
    return $sql->query("SELECT body FROM $table WHERE id=" . intval($id))->fetch_row()[0] ?? null;
};
foreach (array('badkey'=>'id int, body text', 'composite'=>'id int, b int, body text, primary key(id,b)', 'cached'=>'id int primary key, body text, body_parsed text', 'translated'=>'id int primary key, body int') as $name=>$schema) {
    $sql->query("CREATE TABLE $prefix$name ($schema) ENGINE=MyISAM");
    try { (new RewriteProbe(array('table'=>$name)+$options))->run(); throw new RuntimeException('invalid schema allowed'); }
    catch (InvalidArgumentException $e) { verify200(true, $name); }
}
foreach (array(array('table'=>'f_posts'), array('table'=>'translate'), array('where'=>array('missing'=>1))) as $bad) {
    try { (new RewriteProbe($bad+$options))->run(); throw new RuntimeException('unsupported table or filter'); }
    catch (InvalidArgumentException $e) { verify200(true, 'guarded table or filter'); }
}
$id = 1;
$raw = 'https://images.invalid/mix.png?a=1&b=2';
$encoded = str_replace('&','&amp;', $raw);
$literal = 'https://images.invalid/raw.png?a=1&amp;b=2';
$blocked = '<img src="https://images.invalid/blocked.png">';
$keep = "Café 🌲 O'Reilly \\ " . $raw . ' <!--' . $blocked . '-->[code]' . $blocked . '[/code]<pre>' . $blocked . '</pre>'
    . '[codebox]' . $blocked . '[/codebox][no_parse]' . $blocked . '[/no_parse]'
    . '<img data-src="' . $raw . '" alt=\' src="' . $raw . '"\'>';
$body = $keep . "<IMG title='a > b' SRC = '$encoded' />" . '<img src="' . str_replace('&','&#38;', $raw) . '">'
    . '[img thumb="1"] ' . $raw . ' [/img][img]' . $literal . '[/img]';
$insert->execute();
$options['end_before_id'] = 2;
$g = new RewriteProbe($options);
$g->run();
$path = get_custom_base_url() . '/uploads/website_specific/1/';
$html = str_replace('&','&amp;', $path) . 'mix.png';
$expected = $keep . "<IMG title='a > b' SRC = '$html' />" . '<img src="' . $html . '">'
    . '[img thumb="1"] ' . $path . 'mix.png [/img][img]' . $path . 'raw.png[/img]';
verify200($read(1) === $expected, 'mixed markup byte preservation');
$g->run();
(new RewriteProbe($options))->run();
verify200($read(1) === $expected && $FORUM_DB->updates === 1, 'repeat same and fresh instance');
foreach (array(2=>'case',3=>'space',4=>'filter',5=>'delete',6=>'other') as $id=>$case) {
    $body = '[img]https://images.invalid/worker.png[/img]';
    $insert->execute();
    $options['start_from_id'] = $id;
    $options['end_before_id'] = $id + 1;
    $expected = match ($case) {
        'case'=>strtoupper($body), 'space'=>$body . ' ', 'filter'=>$body, 'delete'=>null, 'other'=>'administrator edit',
    };
    $FORUM_DB->before_update = function () use ($case,$id,$expected,$editor,$table) {
        if ($case === 'delete') {
            $editor->query("DELETE FROM $table WHERE id=$id");
        } elseif ($case === 'filter') {
            $editor->query("UPDATE $table SET active=0 WHERE id=$id");
        } else {
            $stmt = $editor->prepare("UPDATE $table SET body=? WHERE id=?");
            $stmt->bind_param('si',$expected,$id);
            $stmt->execute();
        }
    };
    $g = new RewriteProbe($options);
    $g->run();
    verify200($read($id) === $expected && str_starts_with(end($g->messages),'Conflict'), 'concurrent ' . $case);
    $file = $base . '/uploads/website_specific/' . $id . '/worker.png';
    verify200(file_get_contents($file) === file_get_contents($argv[1] . '/original.png'), 'retain conflict file');
    $FORUM_DB->before_update = null;
    $g->run();
    verify200($read($id) === $expected && $FORUM_DB->updates === $id, 'conflict replay ' . $case);
}
// A successful prefix must not replace another failed source, or plain text.
$id = 7;
$one = 'https://images.invalid/one.png';
$other = $one . '?variant=2';
$tail = ' <img src="' . $other . '"> ' . $one;
$body = '[img]' . $one . '[/img]' . $tail;
$insert->execute();
$options['start_from_id'] = 7;
$options['end_before_id'] = 8;
$g = new RewriteProbe($options);
$g->run();
$expected = '[img]' . get_custom_base_url() . '/uploads/website_specific/7/one.png[/img]' . $tail;
verify200($read(7) === $expected && $FORUM_DB->updates === 7, 'partial success and collision');
$g->run();
verify200($read(7) === $expected && $FORUM_DB->updates === 7, 'partial success replay');

// Two independently read versions compete with separate file destinations.
$id = 8;
$body = '[img]https://images.invalid/stale.png[/img]';
$insert->execute();
$options['start_from_id'] = 8;
$options['end_before_id'] = 9;
$FORUM_DB->before_update = function () use ($options,$FORUM_DB) {
    $FORUM_DB->before_update = null;
    (new RewriteProbe(array('local_save_path'=>'uploads/winner')+$options))->run();
};
$g = new RewriteProbe($options);
$g->run();
$winner = '[img]' . get_custom_base_url() . '/uploads/winner/8/stale.png[/img]';
verify200($read(8) === $winner && str_starts_with(end($g->messages), 'Conflict'), 'stale worker loses');
verify200(is_file($base . '/uploads/winner/8/stale.png') && is_file($base . '/uploads/website_specific/8/stale.png'), 'both publications retained');
verify200($FORUM_DB->updates === 9, 'two guarded attempts');
$g->run();
verify200($read(8) === $winner && $FORUM_DB->updates === 9, 'local winner remains local');

// Reject oversized replacement without relying on server truncation settings.
$sql->query("CREATE TABLE {$prefix}smallbody (id INT PRIMARY KEY, active INT, body TINYTEXT) ENGINE=MyISAM");
$body = str_repeat('x', 200) . '[img]https://images.invalid/size.png[/img]';
$stmt = $sql->prepare("INSERT INTO {$prefix}smallbody VALUES (8,1,?)");
$stmt->bind_param('s', $body);
$stmt->execute();
$g = new RewriteProbe(array('table'=>'smallbody')+$options);
$g->run();
verify200($sql->query("SELECT body FROM {$prefix}smallbody")->fetch_row()[0] === $body && $FORUM_DB->updates === 9 && str_starts_with(end($g->messages),'Content too long'), 'size limit');
class InterruptedProbe extends RewriteProbe
{
    public $stop;
    protected function checkpoint($phase) {
        if ($phase === $this->stop) {
            if (function_exists('posix_kill')) {
                posix_kill(getmypid(), 9);
            } else {
                pcntl_exec('/usr/bin/kill', array('-KILL', strval(getmypid())));
            }
            throw new RuntimeException('Worker did not stop');
        }
    }
}
function stop200($phase, $opts, $key = null) {
    $pid = pcntl_fork();
    if ($pid < 0) { throw new RuntimeException('Fork failed'); }
    if ($pid === 0) {
        // Never use the parent's connections from the child.
        $conn = connect200($GLOBALS['argv'][3]);
        $GLOBALS['DB_STATIC_OBJECT'] = new class($conn) {
            public function __construct(private mysqli $conn) {}
            public function db_get_first_id() { return 1; }
            public function db_escape_string($s) { return $this->conn->real_escape_string($s); }
        };
        $opts['db'] = new OwnedConnector($conn, $GLOBALS['prefix']);
        $worker = new InterruptedProbe($opts);
        $worker->stop = $phase;
        if ($key === null) { $worker->run(); } else { $worker->rollback($key); }
        exit(90);
    }
    verify200(pcntl_waitpid($pid, $status) === $pid && pcntl_wifsignaled($status) && pcntl_wtermsig($status) === 9, 'interruption ' . $phase);
}

function key200($root, $old) {
    $new = array_values(array_diff(scandir($root), $old));
    verify200(count($new) === 1, 'one journal');
    $file = $root . '/' . $new[0] . '/state.json';
    verify200((fileperms($file) & 0777) === 0600 && !str_contains(file_get_contents($file), 'https://'), 'private snapshot');
    return $new[0];
}
function scope200($opts, $id) {
    return array('start_from_id'=>$id, 'end_before_id'=>$id+1) + $opts;
}
function reject200($fn, $message) {
    try { $fn(); } catch (RuntimeException | LogicException $e) {
        verify200(str_contains($e->getMessage(), $message), 'rejection ' . $message);
        return;
    }
    throw new RuntimeException('Missing rejection ' . $message);
}

$original = "Before café '&' [img]https://images.invalid/journal.png[/img] <img src='https://images.invalid/second.png'>";
foreach (array(20=>'collecting',21=>'prepared',22=>'linked',23=>'applying',24=>'updated',25=>'reverting',26=>'restored') as $id=>$phase) {
    $body = $original;
    $insert->execute();
    $opts = scope200($options, $id);
    $old = scandir($journals);
    $worker = new RewriteProbe($opts);
    $dir = $base . '/uploads/website_specific/' . $id;
    $after = str_replace('https://images.invalid/', get_custom_base_url() . '/uploads/website_specific/' . $id . '/', $body);
    $after = str_replace("src='https://images.invalid/a&b/", "src='https://images.invalid/a&amp;b/", $after);
    if ($id >= 25) {
        $worker->run();
        $key = key200($journals, $old);
        stop200($phase, $opts, $key);
        verify200($read($id) === ($id === 25 ? $after : $original), 'rollback boundary');
        verify200((new RewriteProbe($opts))->recover($key) === 'reverted', 'resume rollback');
    } else {
        stop200($phase, $opts);
        $key = key200($journals, $old);
        verify200($read($id) === ($id === 24 ? $after : $original), 'apply boundary ' . $phase);
        if ($id === 20) {
            verify200($worker->recover($key) === 'abandoned' && !glob($dir . '/*.png'), 'no intent no publish');
            continue;
        }
        if ($id === 22) { verify200(count(glob($dir . '/*.png')) === 1, 'partial file set'); }
        $prior = $FORUM_DB->updates;
        verify200($worker->recover($key) === 'applied' && $read($id) === $after, 'resume ' . $phase);
        verify200($worker->recover($key) === 'applied' && $FORUM_DB->updates === $prior + ($id === 24 ? 0 : 1), 'no duplicate update');
        verify200($worker->rollback($key) === 'reverted', 'rollback ' . $phase);
    }
    $count = $FORUM_DB->updates;
    verify200($read($id) === $original && $worker->rollback($key) === 'reverted' && $worker->recover($key) === 'reverted' && $count === $FORUM_DB->updates, 'terminal rollback');
    foreach (array('journal.png','second.png') as $name) {
        verify200(file_get_contents($dir . '/' . $name) === file_get_contents($argv[1] . '/original.png'), 'rollback preserves file');
    }
}
foreach (array(30=>'edit',31=>'filter',32=>'race',33=>'damage',34=>'cancel',35=>'occupied',36=>'stage',37=>'guard',38=>'deleted',39=>'file_review') as $id=>$case) {
    $body = $original;
    $insert->execute();
    $opts = scope200($options, $id);
    $old = scandir($journals);
    $worker = new RewriteProbe($opts);
    if (in_array($case, array('cancel','occupied','stage'), true)) {
        stop200('prepared', $opts);
    } else {
        $worker->run();
    }
    $key = key200($journals, $old);
    $op = $journals . '/' . $key;
    $dest = $base . '/uploads/website_specific/' . $id . '/journal.png';
    $rewritten = $read($id);
    if ($case === 'cancel') {
        verify200($worker->rollback($key) === 'cancelled' && $worker->recover($key) === 'cancelled' && !file_exists($dest), 'cancel without publication');
    } elseif ($case === 'occupied' || $case === 'stage') {
        $path = ($case === 'stage') ? $op . '/journal.png.part' : $dest;
        file_put_contents($path, 'other bytes');
        verify200($worker->recover($key) === 'file_conflict' && $read($id) === $original && file_get_contents($path) === 'other bytes', 'file conflict');
    } elseif ($case === 'file_review') {
        file_put_contents($dest, 'later version');
        verify200($worker->recover($key) === 'file_review' && $read($id) === $rewritten, 'applied file review');
        verify200($worker->rollback($key) === 'reverted' && file_get_contents($dest) === 'later version', 'rollback retains later file');
    } elseif ($case === 'damage') {
        file_put_contents($op . '/state.json', 'truncated');
        reject200(fn()=>$worker->rollback($key), 'checksum');
        verify200($read($id) === $rewritten, 'damaged journal preserved');
    } elseif ($case === 'guard') {
        $lock = fopen($op, 'r');
        flock($lock, LOCK_EX);
        reject200(fn()=>$worker->recover($key), 'busy');
        fclose($lock);
        reject200(fn()=>(new RewriteProbe(array('where'=>array())+$opts))->rollback($key), 'scope');
        reject200(fn()=>(new RewriteProbe(array('testing_mode'=>true)+$opts))->recover($key), 'live mode');
        reject200(fn()=>(new RewriteProbe(array('journal_dir'=>$base)+$opts))->rollback($key), 'outside');
        reject200(fn()=>$worker->recover(str_repeat('a',32)), 'Missing');
        verify200($read($id) === $rewritten, 'guards no change');
    } else {
        $edit = function () use ($editor,$table,$id) { $editor->query("UPDATE $table SET body='editor' WHERE id=$id"); };
        if ($case === 'edit') { $edit(); }
        if ($case === 'race') { $FORUM_DB->before_update = $edit; }
        if ($case === 'filter') { $editor->query("UPDATE $table SET active=0 WHERE id=$id"); }
        if ($case === 'deleted') { $editor->query("DELETE FROM $table WHERE id=$id"); }
        verify200($worker->rollback($key) === 'conflict', 'guard ' . $case);
        $FORUM_DB->before_update = null;
        $wanted = match($case) { 'filter'=>$rewritten, 'deleted'=>null, default=>'editor' };
        verify200($read($id) === $wanted && file_exists($dest), 'preserve ' . $case);
    }
}

echo PHP_VERSION . ' PASS ' . $checks . " rewrite checks\n";
