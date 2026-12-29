<?php
// Offline translation utility. Never bootstrap the CMS or load provider configuration.
namespace Extended\TranslationPreview;

if (PHP_SAPI !== 'cli') {
    exit;
}

function check(bool $ok, string $reason): void
{
    if (!$ok) {
        throw new \RuntimeException($reason);
    }
}

function read_input(string $root, string $relative, bool $required, bool $incoming, array &$digests, int $limit = 1048576): ?string
{
    $path = $root;
    foreach (explode('/', $relative) as $part) {
        check(is_dir($path) && is_readable($path) && is_executable($path), 'Inaccessible directory');
        $path .= '/' . $part;
        check(!is_link($path), 'Linked path');
        if (!file_exists($path)) {
            check(!$required, 'Missing input');
            $digests[$relative] = null;
            return null;
        }
    }
    check(is_file($path) && realpath($path) === $path && stat($path)['nlink'] === 1, 'Expected regular file');
    check(!$incoming || (fileperms($path) & 0077) === 0, 'Private input required');
    $raw = file_get_contents($path, false, null, 0, $limit + 1);
    check($raw !== false && strlen($raw) <= $limit && strlen($raw) === filesize($path), 'Invalid input size');
    $digests[$relative] = hash('sha256', $raw);
    $text = str_replace("\r\n", "\n", $raw);
    check(preg_match('//u', $text) === 1 && !preg_match('/[\x00-\x08\x0b-\x1f\x7f]/', $text), 'Invalid text');
    return $raw;
}

function read_ini(string $root, string $relative, bool $required, bool $incoming, array &$digests): array
{
    $raw = read_input($root, $relative, $required, $incoming, $digests);
    return $raw === null ? [] : parse_strings($raw, $required, $incoming);
}

function parse_strings(string $raw, bool $required, bool $incoming): array
{
    $text = str_replace("\r\n", "\n", $raw);
    $section = '';
    $seen = $strings = [];
    foreach (explode("\n", $text) as $line) {
        // Core treats even a line starting with # as a key if it contains '='.
        if ($line === '' || ($line[0] === '#' && !str_contains($line, '='))) {
            continue;
        }
        if (in_array($line, ['[descriptions]', '[runtime_processing]', '[strings]'], true)) {
            check(!$incoming || $line === '[strings]', 'Metadata in translation');
            check(!isset($seen[$line]), 'Repeated section');
            $section = $line;
            $seen[$section] = [];
            continue;
        }
        check($section !== '' && preg_match('/^([A-Za-z0-9_]{1,160})=(.*)$/D', $line, $m) === 1, 'Invalid language line');
        check(!isset($seen[$section][$m[1]]) && count($seen[$section]) < 10000, 'Repeated key or too many keys');
        $seen[$section][$m[1]] = true;
        if ($section === '[strings]') {
            $strings[$m[1]] = $m[2];
        }
    }
    check($strings !== [] || (!$required && isset($seen['[strings]'])), 'Missing strings');
    return $strings;
}

function parameters(string $value): array
{
    preg_match_all('/\{([0-9]+)(?=[}|])/', $value, $matches);
    sort($matches[1], SORT_STRING);
    return $matches[1];
}

function validate_mapping(array $args): void
{
    [, , $core, $stage, $org, $project, $resource, $locale, $lang, $file] = $args;
    validate_roots($core, $stage);
    foreach ([$org, $project, $resource, $locale] as $slug) {
        check(preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,79}$/D', $slug) === 1, 'Invalid provider identifier');
    }
    check(preg_match('/^[A-Z]{2,3}(?:_[A-Z]{2})?$/D', $lang) === 1 && $lang !== 'EN', 'Invalid target');
    check(preg_match('/^[a-z][a-z0-9_]{0,79}$/D', $file) === 1 || ($args[1] === 'preview-page' && $file === '404'), 'Invalid file stem');
}

function preview(array $args, ?array &$record = null): array
{
    check(count($args) === 10 && in_array($args[1], ['preview', 'preview-page'], true), 'Expected preview CORE STAGE ORG PROJECT RESOURCE LOCALE LANG FILE');
    [, , $core, $stage, $org, $project, $resource, $locale, $lang, $file] = $args;
    validate_mapping($args);
    $hashes = [];
    if ($args[1] === 'preview-page') {
        return page_plan($args, $record);
    }
    $incoming = read_ini($stage, "$org/$project/$resource/$locale.ini", true, true, $hashes);
    $source = read_ini($core, "lang/EN/$file.ini", true, false, $hashes);
    $custom = read_ini($core, "lang_custom/EN/$file.ini", false, false, $hashes);
    $source = $custom + $source;
    $stock = read_ini($core, "lang/$lang/$file.ini", false, false, $hashes);
    $target = "lang_custom/$lang/$file.ini";
    $before = read_input($core, $target, false, false, $hashes);
    $overrides = $before === null ? [] : parse_strings($before, false, false);
    $local = $overrides + $stock;
    check(!array_diff_key($incoming, $source), 'Unknown source key');
    $keys = $source + $local;
    ksort($keys, SORT_STRING);
    $groups = [];
    foreach ($keys as $key => $_) {
        $value = $incoming[$key] ?? null;
        $status = match (true) {
            $file === 'global' && preg_match('/^[a-z]/', (string)$key) === 1 => 'reserved',
            $value === null => isset($local[$key]) ? 'preserve' : 'missing',
            trim($value) === '' => 'blank',
            parameters($value) !== parameters($source[$key]) => 'parameter_review',
            $value === ($local[$key] ?? null) => 'unchanged',
            isset($overrides[$key]) => 'custom_conflict',
            isset($stock[$key]) => 'stock_conflict',
            $source[$key] === $value => 'source_copy',
            !compatible_text($source[$key], $value, false) => 'markup_review',
            default => 'candidate',
        };
        $groups[$status][] = (string)$key;
    }
    $add = [];
    foreach ($groups['candidate'] ?? [] as $key) {
        $add[$key] = $incoming[$key];
    }
    $after = $add ? merge_strings($before, $overrides, $add) : null;
    return plan($args, $target, $before, $after, $hashes, $groups, $record);
}

require_once __DIR__ . '/transifex-import.php';

if (realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) {
    return;
}

set_error_handler(static function () {
    throw new \RuntimeException('Input unavailable');
});
try {
    echo json_encode(dispatch($argv), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), "\n";
} catch (\Throwable $error) {
    fwrite(STDERR, ($error instanceof \RuntimeException ? $error->getMessage() : 'Preview failed') . "\n");
    exit(1);
}

function validate_roots(string $core, string $stage): void
{
    foreach ([$core, $stage] as $root) {
        check(str_starts_with($root, '/') && $root !== '/' && realpath($root) === $root && is_dir($root), 'Expected canonical directory');
    }
    check(!str_starts_with($stage . '/', $core . '/') && !str_starts_with($core . '/', $stage . '/') && (fileperms($stage) & 0777) === 0700, 'Separate private stage required');
}
