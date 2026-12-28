<?php
// Developer-only CLI for a newly provisioned, offline, stock Composr checkout.
if (PHP_SAPI !== 'cli') {
    exit;
}

function fixture_check($ok, $reason)
{
    if (!$ok) {
        fwrite(STDERR, "Stopped: " . $reason . "\n");
        exit(2);
    }
}

function fixture_environment($base)
{
    fixture_check(preg_match('/^Uid:\s+\d+\s+(\d+)/m', file_get_contents('/proc/self/status'), $uid), 'unknown user');
    $home = dirname($base);
    $socket = $home . '/db.sock';
    fixture_check(preg_match('~^/var/tmp/fixture214\.[a-zA-Z0-9]{6}/core$~D', $base)
        && (int)$uid[1] !== 0 && fileowner($home) === (int)$uid[1]
        && (fileperms($home) & 077) === 0, 'private checkout required');
    $interfaces = file('/proc/net/dev', FILE_IGNORE_NEW_LINES);
    fixture_check(count($interfaces) === 3 && str_starts_with(trim($interfaces[2]), 'lo:')
        && !function_exists('mail') && ini_get('sendmail_path') === '/bin/false'
        && !ini_get('allow_url_fopen'), 'network and mail isolation required');
    fixture_check(ini_get('mysqli.default_socket') === $socket && realpath($socket) === $socket
        && filetype($socket) === 'socket' && realpath($home . '/db') === $home . '/db', 'private socket required');
    $marker = $home . '/instance';
    fixture_check(realpath($marker) === $marker && is_file($marker), 'missing instance marker');
    $instance = trim(file_get_contents($marker));
    fixture_check(preg_match('/^[a-f0-9]{32}$/D', $instance), 'invalid instance marker');

    // Reject modified connection settings before running any CMS bootstrap code.
    $path = $base . '/_config.php';
    fixture_check(realpath($path) === $path, 'missing private configuration');
    $config = file_get_contents($path);
    fixture_check(preg_match("/'master_password'\] = '([0-9a-f]{64})';/", $config, $match), 'unexpected config');
    $expected = strtr(file_get_contents($path . '.template'), [
        '{DOMAIN}' => 'fixture214.invalid', '{BASE_URL}' => 'http://fixture214.invalid',
        '{ADMIN_PASSWORD}' => $match[1], '{DB_SITE}' => 'fixture214',
        '{DB_SITE_USER}' => 'nobody', '{DB_SITE_PASSWORD}' => '',
    ]);
    fixture_check($config === $expected, 'configuration differs from private template');
    $db = new mysqli('localhost', 'nobody', '', 'fixture214', 0, $socket);
    fixture_check($db->query('SELECT @@datadir,@@socket,@@skip_networking,DATABASE()')->fetch_row()
        === [$home . '/db/', $socket, '1', 'fixture214'], 'database mismatch');
    fixture_check($db->query('SELECT instance FROM fixture_guard')->fetch_all() === [[$instance]], 'marker mismatch');
    return [$db, $instance];
}

function fixture_snapshot($db, $instance, $category)
{
    fixture_check($db->query("SELECT c_value FROM cms_config WHERE c_name='site_closed'")->fetch_all() === [['1']],
        'site closure required');
    foreach (['catalogues', 'unvalidated'] as $addon) {
        fixture_check(is_file('sources/hooks/systems/addon_registry/' . $addon . '.php')
            && $db->query("SELECT addon_name FROM cms_addons WHERE addon_name='$addon'")->fetch_all() === [[$addon]],
            'required addon missing');
    }
    $rows = $db->query("SELECT cc.c_name FROM cms_catalogue_categories cc JOIN cms_catalogues c
        ON c.c_name=cc.c_name WHERE cc.id=$category AND c.c_ecommerce=0")->fetch_all();
    fixture_check(count($rows) === 1 && preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $rows[0][0]), 'unknown or commerce category');
    $name = $rows[0][0];
    $fields = $db->query("SELECT id,c_name,cf_type,cf_options FROM cms_catalogue_fields
        WHERE c_name='$name' ORDER BY id LIMIT 33")->fetch_all(MYSQLI_ASSOC);
    fixture_check(count($fields) >= 1 && count($fields) <= 32, 'unsupported field count');
    foreach ($fields as &$field) {
        $field['id'] = (int)$field['id'];
        fixture_check(in_array($field['cf_type'], ['short_text', 'long_text'], true)
            && $field['cf_options'] === '' && $field['c_name'] === $name, 'unsupported field profile');
    }
    unset($field);
    foreach (['short', 'long'] as $kind) {
        $db->query("SELECT cf_id,ce_id,cv_value FROM cms_catalogue_efv_$kind LIMIT 0");
    }
    $db->query('SELECT id,c_name,cc_id,notes,ce_validated,ce_edit_date,ce_last_moved,ce_submitter,
        ce_add_date,ce_views,ce_views_prior,allow_rating,allow_comments,allow_trackbacks
        FROM cms_catalogue_entries LIMIT 0');
    return ['instance' => $instance, 'disposable' => true, 'catalogues_installed' => true,
        'category' => ['id' => $category, 'c_name' => $name], 'fields' => $fields];
}

function fixture_page($snapshot, $seed, $target, $offset, $run)
{
    $cmd = ['/usr/bin/python3.11', '-I', '-B', __DIR__ . '/plan.py', '--ack-disposable',
        '--seed=' . $seed, '--target', (string)$target];
    if ($offset) {
        array_push($cmd, '--offset', (string)$offset, '--resume', $run);
    }
    $process = proc_open($cmd, [['pipe', 'r'], ['pipe', 'w'], STDERR], $pipes);
    fixture_check(is_resource($process), 'planner unavailable');
    fwrite($pipes[0], json_encode($snapshot, JSON_THROW_ON_ERROR));
    fclose($pipes[0]);
    $json = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fixture_check(proc_close($process) === 0, 'planning failed');
    return json_decode($json, true, 32, JSON_THROW_ON_ERROR);
}

function fixture_append($file, $event)
{
    $line = json_encode($event, JSON_THROW_ON_ERROR) . "\n";
    fixture_check(fwrite($file, $line) === strlen($line) && fflush($file) && fsync($file), 'journal write failed');
}

function fixture_matches($db, $entry, $id, $snapshot)
{
    $key = $entry['key'];
    $rows = $db->query("SELECT id,cc_id,ce_validated,c_name FROM cms_catalogue_entries WHERE notes='$key' LIMIT 2")->fetch_all();
    fixture_check($rows === [[(string)$id, (string)$entry['category'], '0', $snapshot['category']['c_name']]],
        'missing or conflicting entry');
    foreach (['short', 'long'] as $kind) {
        $expected = [];
        foreach ($snapshot['fields'] as $field) {
            if ($field['cf_type'] === $kind . '_text') {
                $expected[] = [(string)$field['id'], $entry['map'][$field['id']]];
            }
        }
        $values = $db->query("SELECT cf_id,cv_value FROM cms_catalogue_efv_$kind WHERE ce_id=$id ORDER BY cf_id")->fetch_all();
        fixture_check($values === $expected, 'field mismatch');
    }
}

require_once __DIR__ . '/lifecycle.php';
$manage = in_array($argc, [7, 8], true);
fixture_check(($manage || in_array($argc, [5, 6], true)) && $argv[1] === '--ack-disposable'
    && preg_match('/^[1-9][0-9]{0,9}$/D', $argv[2]) && (int)$argv[2] <= 2147483647
    && preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $argv[3])
    && preg_match('/^(0|[1-9][0-9]{0,2}|1000)$/D', $argv[4]),
    'usage: installed.php --ack-disposable CATEGORY SEED TARGET [CONFIRMED_RUN | (--cleanup|--recover) ORDINAL [TOKEN]]');
$category = (int)$argv[2];
$seed = $argv[3];
$target = (int)$argv[4];
$base = dirname(__DIR__, 4);
fixture_check(chdir($base), 'missing checkout');
[$private, $instance] = fixture_environment($base);
$lock = fopen(dirname($base) . '/instance', 'r');
fixture_check(flock($lock, LOCK_EX | LOCK_NB), 'another worker is active');
$snapshot = fixture_snapshot($private, $instance, $category);
$page = fixture_page($snapshot, $seed, $target, 0, null);
$run = $page['run'];
if ($argc === 5) {
    echo json_encode(['snapshot' => $snapshot, 'page' => $page], JSON_THROW_ON_ERROR), "\n";
    exit;
}
if (!$manage) {
    fixture_check($argv[5] === $run, 'stale confirmation');
}
if (!$target) {
    fixture_check(!$manage, 'empty plan has no selectable entries');
    echo "Zero target\n";
    exit;
}

$journalPath = dirname($base) . '/entries.jsonl';
fixture_check(!is_link($journalPath) && (!file_exists($journalPath) || is_file($journalPath)), 'invalid journal');
if ($manage) {
    fixture_check(in_array($argv[5], ['--cleanup', '--recover'], true)
        && preg_match('/^(0|[1-9][0-9]{0,2})$/D', $argv[6]) && (int)$argv[6] < $target
        && is_file($journalPath), 'invalid management request');
    $ordinal = (int)$argv[6];
    if ($ordinal >= 50) {
        $page = fixture_page($snapshot, $seed, $target, $ordinal, $run);
    }
    $entry = $page['entries'][$ordinal - $page['offset']];
    $journal = fopen($journalPath, $argc === 8 ? 'a+' : 'r');
    [$records, $pending] = fixture_read_journal($journal);
    fixture_manage($private, $journal, $snapshot, $entry, $records, $pending, $argv[5], $argv[7] ?? null);
    exit;
}
$journal = fopen($journalPath, 'a+');
[$records, $pending] = fixture_read_journal($journal);
fixture_check($pending === null, 'unresolved entry, inspect before continuing');
$done = [];
foreach ($records as $key => $record) {
    if (str_starts_with($key, 'fixture-' . $run . '-')) {
        fixture_check($record['phase'] === 'complete', 'retired run, choose a fresh seed');
        $done[$key] = $record['id'];
    }
}

// Some CMS fatal paths exit with status zero. Require explicit success.
$finished214 = false;
register_shutdown_function(static function () use (&$finished214) {
    if (!$finished214) {
        fwrite(STDERR, "Incomplete CMS invocation. Inspect the journal.\n");
        exit(3);
    }
});
$FILE_BASE = $base;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
$_SERVER['HTTP_HOST'] = 'fixture214.invalid';
require $base . '/sources/global.php';
fixture_check(get_db_site() === 'fixture214' && get_option('site_closed') === '1'
    && addon_installed('catalogues') && addon_installed('unvalidated')
    && $GLOBALS['SITE_DB']->query_value_if_there('SELECT instance FROM fixture_guard') === $instance, 'CMS mismatch');
require_code('catalogues');
require_code('catalogues2');
require_lang('catalogues');
// CLI process only. Unvalidated entries skip publication notifications,
// and mass import mode skips member mention dispatch.
set_mass_import_mode(true);

$created = 0;
$verified = 0;
do {
    // Check the entire page before inserting its first missing entry.
    foreach ($page['entries'] as $entry) {
        $key = $entry['key'];
        if (isset($done[$key])) {
            fixture_matches($private, $entry, $done[$key], $snapshot);
            if (isset($records[$key]['parts'])) {
                [$parts] = fixture_state($private, $entry, $done[$key], $snapshot);
                fixture_check($parts === $records[$key]['parts'], 'changed receipt');
            }
        } else {
            fixture_check($private->query("SELECT id FROM cms_catalogue_entries WHERE notes='$key' LIMIT 1")->num_rows === 0,
                'unowned marker');
        }
    }
    foreach ($page['entries'] as $entry) {
        $key = $entry['key'];
        if (!isset($done[$key])) {
            // Keep the CMS query guard enabled. Leave headroom for wide fields and hooks.
            if ($created >= 4 || $GLOBALS['QUERY_COUNT'] >= 140) {
                fixture_check($created > 0, 'insufficient query budget');
                break 2;
            }
            fixture_check(fixture_snapshot($private, $instance, $category) === $snapshot, 'changed profile');
            fixture_check($private->query("SELECT id FROM cms_catalogue_entries WHERE notes='$key' LIMIT 1")->num_rows === 0,
                'unowned marker');
            // Do not absorb orphaned metadata into a new ownership receipt.
            // This isolated instance must have no other database writers.
            $next = (int)$private->query("SELECT AUTO_INCREMENT FROM information_schema.tables
                WHERE table_schema=DATABASE() AND table_name='cms_catalogue_entries'")->fetch_row()[0];
            fixture_check($next > 0, 'unknown allocation');
            [$before] = fixture_state($private, $entry, $next, $snapshot);
            fixture_check(!array_filter($before), 'pre-existing data for next entry');
            fixture_append($journal, ['intent' => $key]);
            $id = actual_add_catalogue_entry($category, 0, $key, 0, 0, 0, $entry['map']);
            fixture_check(is_int($id) && $id === $next, 'unexpected entry ID');
            [$parts, $full] = fixture_state($private, $entry, $id, $snapshot);
            fixture_check(isset($parts['catalogue_entries']), 'missing parent');
            fixture_append($journal, ['receipt' => $key, 'id' => $id, 'parts' => $parts, 'full' => $full]);
            fixture_check($full, 'incomplete field write');
            fixture_append($journal, ['complete' => $key, 'id' => $id]);
            $created++;
        }
        $verified++;
    }
    if ($page['next'] === null) {
        break;
    }
    $page = fixture_page($snapshot, $seed, $target, $page['next'], $run);
} while (true);
$finished214 = true;
echo json_encode(['run' => $run, 'created' => $created, 'verified' => $verified, 'target' => $target]), "\n";
