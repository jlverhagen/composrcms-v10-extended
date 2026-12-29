<?php
// Development-only local worker. No CMS bootstrap, network listener or automatic queue discovery.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}

const INPUT_LIMIT = 134217728;
const OUTPUT_LIMIT = 268435456;
const REVIEW_LIMIT = 8388608;
const RETRIES = 3;

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function effective_uid(): int
{
    if (function_exists('posix_geteuid')) {
        return posix_geteuid();
    }
    // Linux reports real, effective, saved and filesystem UIDs in that order.
    $status = file_get_contents('/proc/self/status');
    check(preg_match('/^Uid:[ \t]+[0-9]+[ \t]+([0-9]+)[ \t]/m', $status, $uid) === 1, 'cannot establish service user');
    return (int)$uid[1];
}

function digest(string $path, int $limit): string
{
    clearstatcache(true);
    check(realpath($path) === $path && is_file($path) && filesize($path) > 0 && filesize($path) <= $limit, 'invalid file');
    return hash_file('sha256', $path);
}

function sync_dir(string $dir): void
{
    $handle = fopen($dir, 'r');
    check(fsync($handle), 'directory sync failed');
    fclose($handle);
}

function record(string $dir, array $state): void
{
    $tmp = $dir . '/journal-' . bin2hex(random_bytes(12));
    $handle = fopen($tmp, 'xb');
    $bytes = json_encode($state, JSON_THROW_ON_ERROR) . "\n";
    check(fwrite($handle, $bytes) === strlen($bytes) && fsync($handle), 'journal sync failed');
    fclose($handle);
    check(rename($tmp, $dir . '/state.json'), 'journal replace failed');
    sync_dir($dir);
}

// Only fixed identifiers enter SQL. The job and media IDs are independently supplied by the operator.
function binding(array $cfg, array $job, bool $receipt = false): array
{
    $table = $job['kind'];
    $gallery = $table === 'videos';
    check($gallery || $table === 'attachments', 'unsupported media');
    check(is_int($job['id']) && $job['id'] > 0, 'invalid media id');
    $field = $gallery ? 'url' : 'a_url';
    $prefix = $cfg['prefix'];
    check(is_string($prefix) && preg_match('/^[a-zA-Z0-9_]{0,40}$/D', $prefix) === 1, 'invalid prefix');
    $db = new mysqli('localhost', $cfg['user'], $cfg['password'], $cfg['database'], 0, $cfg['socket']);
    $stmt = $db->prepare("SELECT t_id,t_table,t_local_id,t_local_id_field,t_url_field,t_url,t_error,t_orig_filename_field,t_width_field,t_height_field,t_output_filename FROM {$prefix}video_transcoding WHERE t_id=? LIMIT 2");
    $stmt->execute([$job['key']]);
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    check(count($rows) === 1, 'missing or ambiguous job');
    $row = $rows[0];
    $expected = [
        't_id' => $job['key'], 't_table' => $table, 't_local_id' => $job['id'], 't_local_id_field' => 'id',
        't_url_field' => $field, 't_error' => '', 't_orig_filename_field' => $gallery ? '' : 'a_original_filename',
        't_width_field' => $gallery ? 'video_width' : '', 't_height_field' => $gallery ? 'video_height' : '',
        't_output_filename' => $job['key'] . '.mp4',
    ];
    foreach ($expected as $name => $value) {
        check($row[$name] === $value, 'job conflict');
    }
    $stmt = $db->prepare("SELECT id,{$field} FROM {$prefix}{$table} WHERE id=? LIMIT 2");
    $stmt->execute([$job['id']]);
    $media = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $db->close();
    check(count($media) === 1 && $media[0]['id'] === $job['id'], 'media conflict');
    if ($receipt && !empty($job['exported'])) {
        check($media[0][$field] !== $row['t_url'], 'delivery not confirmed');
    }
    if ($media[0][$field] !== $row['t_url']) {
        $target = ($gallery ? 'uploads/galleries/' : 'uploads/attachments/') . $job['key'] .
            ((!$gallery && str_ends_with($row['t_url'], '.bin')) ? '.bin' : '.mp4');
        check($receipt && $media[0][$field] === $target &&
            digest($cfg['site'] . '/' . $target, OUTPUT_LIMIT) === $job['output'], 'media conflict');
    }
    $url = $row['t_url'];
    $base = $gallery ? 'uploads/galleries/' : 'uploads/attachments/';
    check(str_starts_with($url, $base) && preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9_.-]{0,159}\.(mov|mp4|webm|bin)$/iD', substr($url, strlen($base))) === 1 &&
        (!$gallery || strtolower(pathinfo($url, PATHINFO_EXTENSION)) !== 'bin'), 'unsupported source');
    $path = $cfg['site'] . '/' . $url;
    check(($job['url'] ?? $url) === $url && digest($path, INPUT_LIMIT) === $job['source'] && stat($path)['nlink'] === 1, 'source changed');
    return [$path, $url];
}

// FFmpeg receives only stdin and stdout media descriptors. No CMS tree, job directory or network.
function codec(string $binary, string $input, string $format, string $output, bool $inspect): void
{
    $limit = $inspect ? REVIEW_LIMIT : OUTPUT_LIMIT;
    $command = [
        '/usr/bin/prlimit', '--as=1610612736', '--cpu=90', '--fsize=' . $limit, '--core=0', '--nofile=64', '--',
        '/usr/bin/bwrap', '--unshare-all', '--die-with-parent', '--new-session', '--cap-drop', 'ALL',
        '--ro-bind', '/usr/lib64', '/usr/lib64', '--symlink', 'usr/lib64', '/lib64',
        '--ro-bind', $binary, '/encoder', '--remount-ro', '/', '--', '/encoder',
        '-nostdin', '-v', 'error', '-xerror', '-max_alloc', '134217728', '-filter_threads', '1',
        '-protocol_whitelist', 'fd', '-threads', '1', '-f', $format, '-fd', '0', '-i', 'fd:',
        '-map', '0:v:0', '-map', '0:a:0?', '-map_metadata', '-1', '-map_chapters', '-1', '-threads', '1',
    ];
    $options = $inspect ? ['-f', 'framehash'] : [
        '-c:v', 'libx264', '-pix_fmt', 'yuv420p', '-preset', 'veryfast', '-crf', '22',
        '-fps_mode', 'passthrough', '-c:a', 'aac', '-b:a', '128k', '-f', 'mp4',
    ];
    $source = fopen($input, 'rb');
    $dest = fopen($output, 'xb');
    $process = proc_open(array_merge($command, $options, ['-fd', '1', 'fd:']),
        [$source, $dest, ['file', '/dev/null', 'w']], $pipes, '/', ['LC_ALL' => 'C']);
    check(is_resource($process), 'sandbox unavailable');
    $deadline = hrtime(true) + 120000000000;
    do {
        $status = proc_get_status($process);
        if (!$status['running']) {
            break;
        }
        if (hrtime(true) >= $deadline) {
            proc_terminate($process, 9);
            proc_close($process);
            throw new RuntimeException('worker timeout');
        }
        usleep(50000);
    } while (true);
    proc_close($process);
    fclose($source);
    check($status['exitcode'] === 0 && fsync($dest), 'sandbox or codec failure');
    fclose($dest);
    digest($output, $limit);
}

// Full frame decode, not just a non-empty container. Variable frame counts or large timing shifts need review.
function inspect_media(string $binary, string $path, string $format, string $report): array
{
    codec($binary, $path, $format, $report, true);
    $ticks = $end = $start = $counts = [];
    $size = null;
    $handle = fopen($report, 'rb');
    while (($line = fgets($handle, 1024)) !== false) {
        if (preg_match('/^#tb ([01]): (\d+)\/(\d+)/', $line, $m)) {
            $ticks[$m[1]] = (int)$m[2] / (int)$m[3];
        } elseif (preg_match('/^#dimensions 0: (\d+)x(\d+)/', $line, $m)) {
            $size = [(int)$m[1], (int)$m[2]];
        } elseif ($line[0] !== '#') {
            $parts = array_map('trim', explode(',', $line));
            check(count($parts) >= 6 && isset($ticks[$parts[0]]), 'invalid frame report');
            $i = (int)$parts[0];
            $start[$i] ??= (int)$parts[2];
            $end[$i] = (int)$parts[2] + (int)$parts[3];
            $counts[$i] = ($counts[$i] ?? 0) + 1;
        }
    }
    fclose($handle);
    check($size !== null && min($size) >= 2 && max($size) <= 1920 && $size[0] * $size[1] <= 2073600 &&
        !($size[0] % 2 || $size[1] % 2) && isset($counts[0]) && $counts[0] <= 18000, 'unsupported video');
    $durations = [];
    foreach ($ticks as $i => $tick) {
        check(isset($end[$i]) && $end[$i] > $start[$i] && $tick > 0, 'empty stream');
        $durations[$i] = ($end[$i] - $start[$i]) * $tick;
        check($durations[$i] <= 301, 'stream too long');
    }
    return ['size' => $size, 'frames' => $counts[0], 'seconds' => $durations];
}

function process_job(array $cfg, string $home, array $args): array
{
    $action = $args[1] ?? '';
    $key = $args[2] ?? '';
    check(preg_match('/^extended219_[a-f0-9]{32}$/D', $key) === 1, 'invalid key');
    check(count($args) === match ($action) {
        'prepare' => 6, 'run', 'status' => 3, 'ack', 'export' => 4, default => -1,
    }, 'invalid command');
    $lockPath = $home . '/worker.lock';
    check(!is_link($lockPath) && (!file_exists($lockPath) || is_file($lockPath)), 'invalid worker lock');
    $lock = fopen($lockPath, 'c');
    check(flock($lock, LOCK_EX | LOCK_NB), 'worker busy');
    $dir = $home . '/' . $key;
    $state = $dir . '/state.json';
    $output = $dir . '/result.mp4';
    if ($action === 'prepare') {
        $id = filter_var($args[4], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        check($id !== false && preg_match('/^[a-f0-9]{64}$/D', $args[5]) === 1, 'invalid identity');
        $plan = ['key' => $key, 'kind' => $args[3], 'id' => $id, 'source' => $args[5]];
        [$path, $url] = binding($cfg, $plan);
        if (!file_exists($dir)) {
            $new = $home . '/preparing-' . bin2hex(random_bytes(16));
            mkdir($new, 0700);
            $in = fopen($path, 'rb');
            $snapshot = fopen($new . '/input', 'xb');
            $copied = stream_copy_to_stream($in, $snapshot, INPUT_LIMIT + 1);
            check($copied !== false && $copied > 0 && $copied <= INPUT_LIMIT && fsync($snapshot), 'snapshot failed');
            fclose($snapshot);
            fclose($in);
            check(digest($new . '/input', INPUT_LIMIT) === $plan['source'], 'snapshot mismatch');
            $job = $plan + ['url' => $url, 'phase' => 'queued', 'attempts' => 0];
            binding($cfg, $job);
            record($new, $job);
            rename($new, $dir);
            sync_dir($home);
            return $job;
        }
    }
    check(realpath($dir) === $dir && realpath($state) === $state && is_file($state) && filesize($state) <= 8192, 'missing job');
    $job = json_decode(file_get_contents($state), true, 16, JSON_THROW_ON_ERROR);
    check(is_array($job) && ($job['key'] ?? null) === $key && is_int($job['attempts'] ?? null) &&
        $job['attempts'] >= 0 && $job['attempts'] <= RETRIES && is_string($job['url'] ?? null) &&
        in_array($job['phase'] ?? null, ['queued', 'encoding', 'failed', 'verified', 'ready', 'acknowledged'], true), 'invalid journal');
    $complete = in_array($job['phase'], ['verified', 'ready', 'acknowledged'], true);
    check(($job['phase'] === 'queued') === ($job['attempts'] === 0) &&
        is_string($job['source'] ?? null) && preg_match('/^[a-f0-9]{64}$/D', $job['source']) === 1 &&
        (!$complete || (is_string($job['output'] ?? null) && preg_match('/^[a-f0-9]{64}$/D', $job['output']) === 1)),
        'invalid journal');
    if ($action === 'status') {
        return $job;
    }
    if ($action === 'prepare') {
        check(array_intersect_key($job, $plan) === $plan && $job['url'] === $url, 'job already bound');
    }
    binding($cfg, $job, $action === 'ack' || $job['phase'] === 'acknowledged');
    check(digest($dir . '/input', INPUT_LIMIT) === $job['source'], 'snapshot changed');
    if ($action === 'prepare') {
        if (in_array($job['phase'], ['ready', 'acknowledged'], true)) {
            check(digest($output, OUTPUT_LIMIT) === $job['output'], 'result changed');
        }
        return $job;
    }
    if ($action === 'ack' || $action === 'export') {
        check(in_array($job['phase'], ['ready', 'acknowledged'], true) && $job['output'] === $args[3], 'receipt mismatch');
    }
    if (in_array($job['phase'], ['queued', 'encoding', 'failed'], true)) {
        check($job['attempts'] < RETRIES && !file_exists($output) && !is_link($output), 'review required');
        $job['attempts']++;
        $job['phase'] = 'encoding';
        record($dir, $job);
        $attempt = $dir . '/attempt-' . $job['attempts'];
        try {
            mkdir($attempt, 0700);
            $format = strtolower(pathinfo($job['url'], PATHINFO_EXTENSION)) === 'webm' ? 'matroska' : 'mov';
            $binary = $cfg['encoder'];
            if (str_ends_with($job['url'], '.bin')) {
                $format = file_get_contents($dir . '/input', false, null, 0, 4) === "\x1a\x45\xdf\xa3" ? 'matroska' : 'mov';
            }
            $original = inspect_media($binary, $dir . '/input', $format, $attempt . '/input.frames');
            $stage = $attempt . '/encoded.mp4';
            codec($binary, $dir . '/input', $format, $stage, false);
            $result = inspect_media($binary, $stage, 'mov', $attempt . '/output.frames');
            check($result['size'] === $original['size'] && $result['frames'] === $original['frames'] &&
                array_keys($result['seconds']) === array_keys($original['seconds']), 'stream mismatch');
            foreach ($original['seconds'] as $i => $seconds) {
                check(abs($result['seconds'][$i] - $seconds) <= 0.125, 'duration mismatch');
            }
            check(digest($dir . '/input', INPUT_LIMIT) === $job['source'], 'snapshot changed');
            binding($cfg, $job);
            $job['output'] = digest($stage, OUTPUT_LIMIT);
            $job['media'] = $result;
            sync_dir($attempt);
        } catch (Throwable $e) {
            $job['phase'] = 'failed';
            record($dir, $job);
            throw $e;
        }
        $job['phase'] = 'verified';
        record($dir, $job);
    }
    if ($job['phase'] === 'verified') {
        $stage = $dir . '/attempt-' . $job['attempts'] . '/encoded.mp4';
        check(digest($stage, OUTPUT_LIMIT) === $job['output'], 'stage changed');
        binding($cfg, $job);
        if (!file_exists($output) && !is_link($output)) {
            // Same filesystem, atomic create without replacement. Retain the stage for reconciliation.
            link($stage, $output);
        }
        check(realpath($output) === $output && fileinode($output) === fileinode($stage) &&
            fileinode($stage) !== false && digest($output, OUTPUT_LIMIT) === $job['output'], 'output conflict');
        sync_dir($dir);
        $job['phase'] = 'ready';
        record($dir, $job);
    }
    check(digest($output, OUTPUT_LIMIT) === $job['output'], 'result changed');
    if ($action === 'export') {
        check($job['phase'] === 'ready', 'already acknowledged');
        if (empty($job['exported'])) {
            $job['exported'] = true;
            record($dir, $job);
        }
        echo json_encode(['key' => $key, 'output' => $job['output'], 'source' => $job['source'],
            'size' => $job['media']['size']], JSON_THROW_ON_ERROR) . "\n";
        check(readfile($output) === filesize($output), 'incomplete transfer');
        exit(0);
    }
    if ($action === 'ack' && $job['phase'] === 'ready') {
        $job['phase'] = 'acknowledged';
        record($dir, $job);
    }
    return $job;
}

umask(0077);
set_error_handler(static function () {
    throw new RuntimeException('local operation failed');
});
try {
    $uid = effective_uid();
    $home = getenv('COMPOSR_219_HOME');
    check(is_string($home) && $home !== '' && $home !== '/' && realpath($home) === $home &&
        is_dir($home) && $uid > 0 && fileowner($home) === $uid &&
        (fileperms($home) & 0777) === 0700, 'disabled or invalid private home');
    $file = $home . '/worker.json';
    check(realpath($file) === $file && is_file($file) && fileowner($file) === $uid &&
        (fileperms($file) & 0777) === 0600 && filesize($file) <= 8192, 'invalid configuration');
    $cfg = json_decode(file_get_contents($file), true, 16, JSON_THROW_ON_ERROR);
    check(($cfg['enabled'] ?? null) === true, 'disabled');
    check(realpath($cfg['site']) === $cfg['site'] && is_dir($cfg['site']) && $cfg['site'] !== '/' &&
        !str_starts_with($home . '/', $cfg['site'] . '/') && !str_starts_with($cfg['site'] . '/', $home . '/'), 'invalid site');
    check(realpath($cfg['encoder']) === $cfg['encoder'] && is_file($cfg['encoder']) && is_executable($cfg['encoder']) &&
        is_string($cfg['socket']) && str_starts_with($cfg['socket'], '/') && filetype($cfg['socket']) === 'socket', 'invalid runtime');
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $job = process_job($cfg, $home, $argv);
    echo json_encode(array_intersect_key($job, array_flip(['key', 'phase', 'attempts', 'output', 'media'])), JSON_THROW_ON_ERROR) . "\n";
} catch (Throwable $error) {
    fwrite(STDERR, (get_class($error) === RuntimeException::class ? $error->getMessage() : 'worker refused operation') . "\n");
    exit(1);
}
