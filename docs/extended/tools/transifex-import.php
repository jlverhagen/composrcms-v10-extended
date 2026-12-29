<?php
namespace Extended\TranslationPreview;

if (PHP_SAPI !== 'cli') {
    exit;
}

// Literal prose with simple formatting only. Compare tag order, nesting,
// numbered references per text segment and explicit line breaks.
function structure(string $text, bool $page): ?array
{
    $text = str_replace("\r\n", "\n", $text);
    if (!$page) {
        $text = str_replace('\n', "\n", $text);
    }
    if (strlen($text) > 65536 || trim($text) === '' ||
        preg_match('~[<>\\\\]|\p{Cf}|&(?:#|[a-zA-Z0-9]+;)|://|www\.|^(?:\s*[-*#] |\s*={2,})~imu', $text) !== 0) {
        return null;
    }
    $pieces = preg_split('~(\[/?(?:b|i|u|s|tt|sub|sup|highlight|title)\])~', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($pieces === false || count($pieces) > 1025) {
        return null;
    }
    $shape = $stack = [];
    foreach ($pieces as $index => $part) {
        if ($index % 2 === 1) {
            $tag = trim($part, '[]/');
            if ($tag === 'title' && !$page) {
                return null;
            }
            if ($part[1] === '/') {
                if (array_pop($stack) !== $tag) {
                    return null;
                }
            } elseif (count($stack) >= 12 || ($tag === 'title' && $stack)) {
                return null;
            } else {
                $stack[] = $tag;
            }
            $shape[] = $part;
        } else {
            $literal = $page ? $part : preg_replace('/\{[1-9][0-9]?\}/', '', $part);
            if (strpbrk($literal, '[]{}') !== false) {
                return null;
            }
            // Preserve paragraph boundaries and which tag bodies contain prose.
            $shape[] = [parameters($part), trim($part) === '', substr_count($part, "\n")];
        }
    }
    return $stack ? null : $shape;
}

function compatible_text(string $source, string $value, bool $page): bool
{
    $shape = structure($source, $page);
    return $shape !== null && $shape === structure($value, $page);
}

function merge_strings(?string $before, array $existing, array $add): string
{
    $raw = $before ?? "[strings]\n";
    $eol = str_contains($raw, "\r\n") ? "\r\n" : "\n";
    $at = strpos($raw, '[strings]');
    check($at !== false && ($at === 0 || $raw[$at - 1] === "\n"), 'Ambiguous section');
    $end = strpos($raw, "\n[", $at);
    $offset = $end === false ? strlen($raw) : $end + 1;
    $prefix = substr($raw, 0, $offset);
    if (!str_ends_with($prefix, "\n")) {
        $prefix .= $eol;
    }
    foreach ($add as $key => $value) {
        $prefix .= $key . '=' . $value . $eol;
    }
    $result = $prefix . substr($raw, $offset);
    check(strlen($result) <= 1048576 && parse_strings($result, false, false) === $existing + $add, 'Round trip failed');
    return $result;
}

// A narrow exception for the stock 404 page. No block is evaluated or
// accepted from the translation independently of the checked English source.
function compatible_page(string $file, string $source, string $value): bool
{
    if ($file !== '404') {
        return compatible_text($source, $value, true);
    }
    $original = explode("\n", $source);
    $translated = explode("\n", $value);
    if (count($original) !== count($translated) || count($original) > 256) {
        return false;
    }
    $fixed = [
        '[block=",use_page_groupings=1" type="sitemap" quick_cache="1"]menu[/block]',
        '[block]main_search[/block]',
    ];
    foreach ($original as $i => $line) {
        if (in_array(rtrim($line, "\r"), $fixed, true)) {
            if ($translated[$i] !== $line) {
                return false;
            }
        } elseif (trim($line) === '') {
            if ($translated[$i] !== $line) {
                return false;
            }
        } else {
            if (str_starts_with($line, '[title="2"]')) {
                if (!str_starts_with($translated[$i], '[title="2"]')) {
                    return false;
                }
                $line = '[title]' . substr($line, 11);
                $translated[$i] = '[title]' . substr($translated[$i], 11);
            }
            if (!compatible_text($line, $translated[$i], true)) {
                return false;
            }
        }
    }
    return trim($source) !== '';
}

function page_plan(array $args, ?array &$record): array
{
    [, , $core, $stage, $org, $project, $resource, $locale, $lang, $file] = $args;
    $hashes = [];
    $value = read_input($stage, "$org/$project/$resource/$locale.txt", true, true, $hashes);
    $base = read_input($core, "pages/comcode/EN/$file.txt", false, false, $hashes);
    $source = read_input($core, "pages/comcode_custom/EN/$file.txt", false, false, $hashes) ?? $base;
    check($source !== null, 'Missing English page');
    $stock = read_input($core, "pages/comcode/$lang/$file.txt", false, false, $hashes);
    $target = "pages/comcode_custom/$lang/$file.txt";
    $before = read_input($core, $target, false, false, $hashes);
    $status = match (true) {
        !compatible_page($file, $source, $value) => 'markup_review',
        $value === ($before ?? $stock) => 'unchanged',
        $before !== null => 'custom_conflict',
        $stock !== null => 'stock_conflict',
        $value === $source => 'source_copy',
        default => 'candidate',
    };
    return plan($args, $target, $before, $status === 'candidate' ? $value : null, $hashes, [$status => [$file]], $record);
}

function plan(array $args, string $target, ?string $before, ?string $after, array $hashes, array $groups, ?array &$record): array
{
    $path = $args[2] . '/' . $target;
    $report = [
        'format' => 2, 'mode' => $args[1], 'mapping' => array_slice($args, 3),
        'target' => $target, 'sha256' => $hashes, 'groups' => $groups,
        'output_sha256' => $after === null ? null : hash('sha256', $after),
    ];
    $record = [
        'report' => $report, 'roots' => array_slice($args, 2, 2),
        'before' => $before, 'mode' => $before === null ? 0600 : fileperms($path) & 07777,
    ];
    $id = hash('sha256', json_encode($record, JSON_THROW_ON_ERROR));
    $record['output'] = $after;
    return $report + ['preview_id' => $id];
}

function sync_directory(string $path): void
{
    $dir = fopen($path, 'r');
    check(fsync($dir), 'Directory sync failed');
    fclose($dir);
}

// All writes use a private temporary file, synced before atomic publication.
// The caller holds the checkout directory lock throughout.
function publish(string $path, string $bytes, int $mode, ?string $expected): void
{
    $dir = dirname($path);
    $tmp = $dir . '/.translation-' . bin2hex(random_bytes(16));
    $stream = fopen($tmp, 'xb');
    try {
        check(fwrite($stream, $bytes) === strlen($bytes) && fflush($stream), 'Short write');
        check(chmod($tmp, $mode) && fsync($stream), 'Sync failed');
        $owner = fstat($stream);
        check($owner['uid'] === fileowner($dir) && $owner['gid'] === filegroup($dir), 'Require operator-owned directories');
        fclose($stream);
        check(hash_file('sha256', $tmp) === hash('sha256', $bytes), 'Readback failed');
        clearstatcache(true);
        if ($expected === null) {
            check(!is_link($path) && !file_exists($path), 'Destination appeared');
        } else {
            check(!is_link($path) && is_file($path) && stat($path)['nlink'] === 1 &&
                (fileperms($path) & 07777) === $mode && hash_file('sha256', $path) === $expected, 'Destination changed');
        }
        check(rename($tmp, $path), 'Publication failed');
        sync_directory($dir);
    } finally {
        if (is_resource($stream)) {
            fclose($stream);
        }
        if (is_file($tmp)) {
            unlink($tmp);
        }
    }
}

function dispatch(array $args): array
{
    $op = $args[1] ?? '';
    if (in_array($op, ['preview', 'preview-page'], true)) {
        return preview($args);
    }
    if (in_array($op, ['package-plan', 'package'], true)) {
        require_once __DIR__ . '/transifex-package.php';
        return package_translations($args);
    }
    $rollback = $op === 'rollback';
    check(($rollback && count($args) === 6) ||
        (in_array($op, ['apply', 'apply-page'], true) && count($args) === 12), 'Invalid import command');
    $id = array_pop($args);
    check(array_pop($args) === '--confirm' && preg_match('/^[a-f0-9]{64}$/D', $id) === 1, 'Explicit confirmation required');
    [, , $core, $stage] = $args;
    validate_roots($core, $stage);
    umask(0077);
    $lock = fopen($core, 'r');
    check(flock($lock, LOCK_EX | LOCK_NB), 'Checkout busy');
    clearstatcache(true);
    $stageLock = fopen($stage, 'r');
    check(flock($stageLock, LOCK_EX | LOCK_NB), 'Stage busy');
    $name = ".translation-$id.json";
    $journal = "$stage/$name";
    $closed = $journal . '.rolled-back';
    $hashes = [];
    if ($rollback) {
        $raw = read_input($stage, $name, true, true, $hashes, 8388608);
        check(hash('sha256', $raw) === $id, 'Invalid recovery record');
        $record = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        check($record['roots'] === [$core, $stage], 'Wrong recovery location');
    } else {
        $args[1] = $op === 'apply' ? 'preview' : 'preview-page';
        $report = preview($args, $record);
        check($report['preview_id'] === $id && $record['output'] !== null, 'Stale or empty preview');
        $output = $record['output'];
        unset($record['output']);
    }
    $report = $record['report'];
    $target = $report['target'];
    check(preg_match('~^(?:lang_custom/[A-Z]{2,3}(?:_[A-Z]{2})?/[a-z][a-z0-9_]{0,79}\.ini|pages/comcode_custom/[A-Z]{2,3}(?:_[A-Z]{2})?/(?:404|[a-z][a-z0-9_]{0,79})\.txt)$~D', $target) === 1 &&
        !str_contains($target, '/EN/') && $report['format'] === 2, 'Invalid destination');
    $path = "$core/$target";
    $mode = $record['mode'];
    $before = $record['before'];
    $afterHash = $report['output_sha256'];
    $current = read_input($core, $target, false, false, $hashes);
    check(fileowner($stage) === fileowner($core) && is_dir(dirname($path)) && fileowner(dirname($path)) === fileowner($stage) && is_writable(dirname($path)) &&
        (fileperms(dirname($path)) & 0022) === 0 && in_array($mode, [0600, 0640, 0644], true), 'Unsafe destination permissions');
    if ($current !== null) {
        check((fileperms($path) & 07777) === $mode && fileowner($path) === fileowner(dirname($path)) && fileowner($path) === fileowner($stage) &&
            filegroup($path) === filegroup(dirname($path)), 'Destination ownership or mode changed');
    }
    check(!is_link($closed), 'Invalid recovery marker');
    if (file_exists($closed)) {
        check($rollback && $current === $before && file_get_contents($closed) === $id, 'Approval already consumed');
        return ['status' => 'already_restored', 'preview_id' => $id];
    }
    if ($rollback) {
        if ($current !== $before) {
            check($current !== null && hash('sha256', $current) === $afterHash, 'Preserving later edits');
            if ($before === null) {
                unlink($path);
                sync_directory(dirname($path));
            } else {
                publish($path, $before, $mode, $afterHash);
            }
        }
        publish($closed, $id, 0600, null);
        return ['status' => 'restored', 'preview_id' => $id];
    }
    check($current === $before, 'Destination changed');
    $bytes = json_encode($record, JSON_THROW_ON_ERROR);
    check(strlen($bytes) <= 8388608 && hash('sha256', $bytes) === $id, 'Invalid plan');
    if (file_exists($journal)) {
        check(read_input($stage, $name, true, true, $hashes, 8388608) === $bytes, 'Journal conflict');
    } else {
        publish($journal, $bytes, 0600, null);
    }
    clearstatcache(true);
    check(preview($args)['preview_id'] === $id, 'Inputs changed');
    publish($path, $output, $mode, $report['sha256'][$target]);
    return ['status' => 'applied', 'preview_id' => $id, 'target' => $target, 'sha256' => $afterHash];
}
