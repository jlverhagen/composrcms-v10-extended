<?php
// Offline restore rehearsal only. See docs/extended/innodb-63-recovery.md.
if (PHP_SAPI !== 'cli') {
    exit;
}

function guard63($ok, $reason)
{
    if (!$ok) {
        throw new RuntimeException($reason);
    }
}

function scalar63($db, $sql)
{
    return $db->query($sql)->fetchColumn();
}

// Optional private list of exact physical names and reviewed owners. Never
// infer ownership from a prefix or treat a missing list as permission to skip.
function preserved63($dir)
{
    $path = $dir . '/preserve.tsv';
    if (!file_exists($path)) {
        return array();
    }
    guard63(is_file($path) && !is_link($path), 'Invalid preserve list');
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    guard63($lines !== false && count($lines) > 0, 'Unreadable or empty preserve list');
    $preserve = array();
    foreach ($lines as $line) {
        guard63(preg_match('/^([a-zA-Z0-9_]{1,64})\t([a-zA-Z0-9_-]{1,80})$/D', $line, $match) === 1, 'Expected table, tab and owner');
        guard63(!isset($preserve[$match[1]]), 'Duplicate preservation rule');
        $preserve[$match[1]] = $match[2];
    }
    ksort($preserve, SORT_STRING);
    return $preserve;
}

// Probe the installed ID comparisons even on empty tables. Never rewrite data
// or guess a collation when the two text columns disagree.
function check_collation63($db, $prefix, $tables)
{
    $columns = array('content_privacy' => 'content_id', 'seo_meta_keywords' => 'meta_for_id');
    $ids = array();
    foreach ($columns as $suffix => $column) {
        $table = $prefix . $suffix;
        if (isset($tables[$table])) {
            $collation = scalar63($db, "SELECT COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table' AND COLUMN_NAME='$column'");
            guard63(is_string($collation) && preg_match('/^[a-zA-Z0-9_]+$/D', $collation), "Missing or unsupported text ID $table.$column");
            $ids[$table] = $collation;
        }
    }
    if (!$ids) {
        return;
    }
    guard63(count(array_unique($ids)) === 1, 'Conflicting ID collations require review: ' . json_encode($ids));
    $expected = reset($ids);
    $session = scalar63($db, 'SELECT @@collation_connection');
    if ($session !== $expected) {
        guard63(str_starts_with($expected, 'utf8mb4_'), "Review connection charset for $expected");
        $db->exec("SET SESSION collation_connection='$expected'");
        guard63(scalar63($db, 'SELECT @@collation_connection') === $expected, 'Session collation mismatch');
        echo "ID collation $session -> $expected for this session. Verify application connections before use.\n";
    }
    if (isset($tables[$prefix . 'news'])) {
        foreach ($columns as $suffix => $column) {
            $table = $prefix . $suffix;
            if (isset($ids[$table])) {
                $db->query("EXPLAIN SELECT 1 FROM `{$prefix}news` n JOIN `$table` t ON t.`$column`=CAST(n.id AS CHAR(20)) LIMIT 1")->fetchAll();
            }
        }
    }
}

function inventory63($db, $schema, $prefix, $preserve)
{
    $db->exec("USE `$schema`");
    guard63(scalar63($db, "SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()") == 0, 'Triggers need review');
    $tables = $db->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_KEY_PAIR);
    $owned = array($prefix . 'db_meta', $prefix . 'db_meta_indices');
    foreach ($db->query("SELECT DISTINCT m_table FROM `{$prefix}db_meta`") as $row) {
        $owned[] = $prefix . $row[0];
    }
    guard63(!array_diff($owned, array_keys($tables)), 'Missing registered tables');
    $extra = array_diff(array_keys($tables), $owned);
    guard63(!array_diff($extra, array_keys($preserve)) && !array_diff(array_keys($preserve), $extra), 'Unregistered tables must exactly match reviewed preservation rules');
    foreach ($tables as $name => $engine) {
        guard63(preg_match('/^[a-zA-Z0-9_]+$/D', $name) && in_array($engine, array('MyISAM', 'InnoDB'), true), "Unsupported object $name");
    }
    guard63(scalar63($db, "SELECT COUNT(*) FROM `{$prefix}config` WHERE c_name='site_closed' AND c_set=1 AND c_value='1'") == 1, 'Explicit site closure required');
    guard63(!scalar63($db, "SELECT COUNT(*) FROM `{$prefix}values` WHERE the_name='enable_delayed_inserts' AND the_value='1'"), 'Disable delayed inserts first');
    check_collation63($db, $prefix, $tables);
    return $tables;
}

// Digest definitions, ordered row bytes and next identity. Ignore only the engine
// and the separately verified policy row. Never record row contents in the journal.
function fingerprint63($db, $schema, $name, $prefix)
{
    $table = "`$schema`.`$name`";
    $definition = $db->query("SHOW CREATE TABLE $table")->fetch(PDO::FETCH_NUM)[1];
    guard63(!preg_match('/FOREIGN KEY|PARTITION BY|DATA DIRECTORY|INDEX DIRECTORY|GENERATED ALWAYS/i', $definition), "Manual review required for $name");
    $definition = preg_replace('/\) ENGINE=(MyISAM|InnoDB) /', ') ENGINE=checked ', $definition, 1);
    $keys = $db->query("SELECT COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='$schema' AND TABLE_NAME='$name' AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX")->fetchAll(PDO::FETCH_COLUMN);
    guard63(count($keys) > 0, "Missing primary key on $name");
    $order = array();
    foreach ($keys as $column) {
        guard63(preg_match('/^[a-zA-Z0-9_]+$/D', $column), 'Unsupported key');
        $order[] = "`$column`";
    }
    $filter = ($name === $prefix . 'values') ? " WHERE the_name <> 'innodb'" : '';
    $hash = hash_init('sha256');
    hash_update($hash, serialize($definition));
    $rows = $db->query("SELECT * FROM $table$filter ORDER BY " . implode(',', $order));
    while (($row = $rows->fetch(PDO::FETCH_NUM)) !== false) {
        hash_update($hash, serialize($row));
    }
    return hash_final($hash);
}

function migrate63($args)
{
    guard63(count($args) === 7 || count($args) === 8, 'Usage: php innodb-offline.php plan|apply SOCKET REFERENCE PREFIX STATE_DIR LIMIT [PLAN_SHA256]');
    list(, $action, $socket, $source, $prefix, $dir, $limit) = $args;
    guard63(in_array($action, array('plan', 'apply'), true) && preg_match('/^[a-zA-Z0-9_]{1,50}$/D', $source) && preg_match('/^[a-zA-Z0-9_]+$/D', $prefix), 'Invalid mode or identifier');
    guard63(ctype_digit($limit) && (int)$limit <= 1000 && ($action === 'plan' ? $limit === '0' : (int)$limit > 0), 'Invalid batch size');
    guard63(realpath($socket) === $socket && !str_contains($socket, ';') && filetype($socket) === 'socket', 'Local socket required');
    guard63(realpath($dir) === $dir && is_dir($dir) && (fileperms($dir) & 0077) === 0, 'Use an absolute private journal directory');
    umask(0077);
    $target = $source . '_rehearsal';
    $db = new PDO("mysql:unix_socket=$socket;dbname=$target;charset=utf8mb4", getenv('CMS63_USER') ?: null, getenv('CMS63_PASSWORD') ?: null, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, (defined('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY') ? constant('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY') : constant('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) => false,
        PDO::ATTR_STRINGIFY_FETCHES => true, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
    ));
    $db->exec("SET SESSION lock_wait_timeout=3, innodb_lock_wait_timeout=3, time_zone='+00:00'");
    // Match the application drivers before probing casts. PDO's handshake
    // collation alone may mask the server default selected by SET NAMES.
    $db->exec('SET NAMES utf8mb4');
    $db->exec('SET SESSION character_set_results=binary');
    guard63(scalar63($db, 'SELECT @@skip_networking') == 1, 'Only a network-disabled private restore is supported');
    guard63(scalar63($db, "SELECT GET_LOCK('composr63_$target',0)") == 1, 'Migration already running');
    guard63(scalar63($db, "SELECT COUNT(*) FROM information_schema.ENGINES WHERE ENGINE='InnoDB' AND SUPPORT IN ('YES','DEFAULT')") == 1, 'InnoDB unavailable');
    $preserve = preserved63($dir);
    $from = inventory63($db, $source, $prefix, $preserve);
    $actual = inventory63($db, $target, $prefix, $preserve);
    guard63(array_keys($from) === array_keys($actual), 'Inventory mismatch');
    $flag = "SELECT the_value FROM `{$prefix}values` WHERE the_name='innodb'";
    guard63(scalar63($db, "SELECT COUNT(*) FROM `$source`.`{$prefix}values` WHERE the_name='innodb'") == 0, 'Source already has a policy row');
    $policy = scalar63($db, $flag);
    $pending = array_keys(array_diff_key($actual, $preserve), 'MyISAM', true);
    guard63($policy === false || (!$pending && $policy === '1'), 'Inconsistent target policy');
    $plan = array('version' => 1, 'socket' => $socket, 'server' => scalar63($db, 'SELECT CONCAT(@@version,@@datadir)'), 'source' => $source, 'target' => $target, 'prefix' => $prefix, 'engines' => $from);
    if ($preserve) {
        $plan['version'] = 2;
        $plan['preserve'] = $preserve;
    }
    foreach ($from as $name => $engine) {
        guard63($actual[$name] === $engine || (!isset($preserve[$name]) && $action === 'apply' && $actual[$name] === 'InnoDB'), "Engine mismatch on $name");
        $digest = fingerprint63($db, $source, $name, $prefix);
        guard63($digest === fingerprint63($db, $target, $name, $prefix), "Definition or data mismatch on $name");
        $plan['digests'][$name] = $digest;
    }
    $json = json_encode($plan, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT) . "\n";
    $token = hash('sha256', $json);
    $path = $dir . '/plan.json';
    if ($action === 'plan') {
        $stream = fopen($path, 'xb');
        guard63($stream && fwrite($stream, $json) === strlen($json) && fsync($stream), 'Cannot save new plan');
        echo count($preserve) . " preserved, " . count($pending) . " pending for $target\n$token\n";
        return;
    }
    guard63(($args[7] ?? '') === $token && file_get_contents($path) === $json, 'Plan or source changed');
    $journal = fopen($dir . '/progress.jsonl', 'ab');
    $record = function ($event, $table) use ($journal, $token) {
        $line = json_encode(array(time(), $token, $event, $table), JSON_THROW_ON_ERROR) . "\n";
        guard63(fwrite($journal, $line) === strlen($line) && fsync($journal), 'Journal write failed');
    };
    $record('reconciled', count($pending));
    foreach (array_slice($pending, 0, (int)$limit) as $name) {
        $record('begin', $name);
        $db->exec("ALTER TABLE `$target`.`$name` ENGINE=InnoDB");
        guard63(scalar63($db, 'SHOW COUNT(*) WARNINGS') == 0, "DDL warning on $name");
        guard63(scalar63($db, "SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$name'") === 'InnoDB', "Engine substitution on $name");
        guard63($plan['digests'][$name] === fingerprint63($db, $target, $name, $prefix), "Post-DDL mismatch on $name");
        $record('verified', $name);
    }
    if (count($pending) > (int)$limit) {
        echo (count($pending) - (int)$limit) . " remaining, policy unchanged\n";
        return;
    }
    $final = inventory63($db, $target, $prefix, $preserve);
    guard63(array_keys($final) === array_keys($from) && !array_diff(array_diff_key($final, $preserve), array('InnoDB')), 'Incomplete conversion');
    guard63(array_intersect_key($final, $preserve) === array_intersect_key($from, $preserve), 'Preserved engine changed');
    foreach ($plan['digests'] as $name => $digest) {
        guard63($digest === fingerprint63($db, $target, $name, $prefix), "Final verification failed on $name");
    }
    if ($policy === false) {
        $db->exec("INSERT INTO `{$prefix}values` (the_name,the_value,date_and_time) VALUES ('innodb','1',UNIX_TIMESTAMP())");
    }
    guard63(scalar63($db, $flag) === '1', 'Policy verification failed');
    $record('complete', count($final));
    echo count($final) . " tables verified, " . count($preserve) . " preserved, InnoDB policy enabled on $target\n";
}

try {
    migrate63($argv);
} catch (Throwable $error) {
    fwrite(STDERR, 'Stopped: ' . $error->getMessage() . "\n");
    exit(1);
}
