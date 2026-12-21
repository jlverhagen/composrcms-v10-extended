<?php
namespace Extended\Spreadsheet72;

// Private local pilot only. Hold the installer's exclusive lock throughout.
// This journal never spans module installation or database changes.
final class Extraction
{
    public const INSTALL_API = 1;
    private const LIMIT = 524288;

    private static function check(bool $ok): void
    {
        if (!$ok) {
            throw new \RuntimeException('Spreadsheet extraction requires review');
        }
    }

    private static function journal(): string
    {
        $base = get_file_base();
        $dir = dirname($base) . '/sheet72-private';
        self::check($base === get_custom_file_base() && realpath($base) === $base
            && realpath($dir) === $dir && is_dir($dir) && (fileperms($dir) & 0777) === 0700
            && fileowner($dir) === fileowner('/proc/self'));
        return $dir . '/extract-' . hash('sha256', $base) . '.json';
    }

    private static function path(string $name, bool $prepare = false): string
    {
        $allowed = spreadsheet_install_paths()['sheet72_pack'];
        $allowed[] = 'sources_custom/hooks/systems/addon_registry/sheet72_pack.php';
        self::check(in_array($name, $allowed, true));
        // Clean Core sites omit unused custom hook directories. Walk only
        // parents of an allowlisted path. Recovery must never recreate them.
        $parent = get_file_base();
        if ($prepare) {
            foreach (explode('/', dirname($name)) as $part) {
                $parent .= '/' . $part;
                clearstatcache(true, $parent);
                self::check(!is_link($parent));
                if (!file_exists($parent)) {
                    self::check(mkdir($parent, 0755));
                }
                self::check(is_dir($parent) && realpath($parent) === $parent);
            }
        }
        $path = get_file_base() . '/' . $name;
        clearstatcache();
        self::check(realpath(dirname($path)) === dirname($path) && is_writable(dirname($path))
            && stat(dirname($path))['dev'] === stat(dirname(self::journal()))['dev']
            && !is_link($path) && (!file_exists($path) || (is_file($path)
                && stat($path)['nlink'] === 1 && filesize($path) <= self::LIMIT
                && fileowner($path) === fileowner('/proc/self'))));
        return $path;
    }

    private static function read(string $path): ?string
    {
        if (!file_exists($path)) {
            return null;
        }
        $data = file_get_contents($path);
        self::check($data !== false);
        return $data;
    }

    // A worker killed before rename can only leave a private staging file.
    private static function replace(string $path, string $data, int $mode): void
    {
        $tmp = self::journal() . '.stage';
        $stream = fopen($tmp, 'xb');
        self::check($stream !== false);
        try {
            self::check(fwrite($stream, $data) === strlen($data) && chmod($tmp, $mode) && fsync($stream));
        } finally {
            fclose($stream);
        }
        self::check(rename($tmp, $path));
        clearstatcache();
    }

    private static function invalidate(string $path): void
    {
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);
        }
        sync_file($path);
    }

    public static function extract(array &$tar, array $directory, ?array $files): void
    {
        $journal = self::journal();
        self::check(!file_exists($journal) && !is_link($journal));
        $rows = $payload = [];
        foreach ($directory as $entry) {
            $name = $entry['path'];
            if ($name === 'addon.inf' || ($files !== null && !in_array($name, $files, true))) {
                continue;
            }
            $path = self::path($name, true);
            self::check(!isset($rows[$name]) && $entry['size'] > 0 && $entry['size'] <= self::LIMIT);
            $file = tar_get_file($tar, $name);
            self::check(is_array($file) && strlen($file['data']) === $entry['size']);
            $old = self::read($path);
            $payload[$name] = $file['data'];
            $rows[$name] = [$old === null ? null : base64_encode($old),
                $old === null ? 0644 : (fileperms($path) & 0777), hash('sha256', $payload[$name])];
        }
        self::check(!empty($rows));
        $body = json_encode([1, get_file_base(), $rows], JSON_THROW_ON_ERROR);
        self::replace($journal, hash('sha256', $body) . "\n" . $body, 0600);
        foreach ($rows as $name => [$encoded, $mode]) {
            $path = self::path($name);
            self::check(self::read($path) === ($encoded === null ? null : base64_decode($encoded, true)));
            self::replace($path, $payload[$name], $mode);
            self::invalidate($path);
        }
        self::check(unlink($journal));
    }

    public static function recover(): bool
    {
        $journal = self::journal();
        $stage = $journal . '.stage';
        self::check(!is_link($journal) && !is_link($stage));
        if (file_exists($stage)) {
            self::check(is_file($stage) && fileowner($stage) === fileowner('/proc/self') && unlink($stage));
        }
        if (!file_exists($journal)) {
            return false;
        }
        self::check(is_file($journal) && filesize($journal) <= 8 * 1024 * 1024);
        $raw = self::read($journal);
        $body = substr($raw, 65);
        self::check(substr($raw, 0, 65) === hash('sha256', $body) . "\n");
        $record = json_decode($body, true, 6, JSON_THROW_ON_ERROR);
        self::check(is_array($record) && ($record[0] ?? null) === 1 && ($record[1] ?? null) === get_file_base()
            && is_array($record[2] ?? null) && !empty($record[2]));
        // Check the entire set before touching anything. Already restored files
        // are valid after another interruption. Never guess about a third version.
        $undo = [];
        foreach ($record[2] as $name => $row) {
            self::check(is_string($name) && is_array($row) && array_keys($row) === [0, 1, 2]);
            [$encoded, $mode, $after] = $row;
            self::check(($encoded === null || is_string($encoded)) && is_int($mode) && $mode >= 0 && $mode <= 0777
                && is_string($after) && preg_match('/^[a-f0-9]{64}$/D', $after) === 1);
            $before = $encoded === null ? null : base64_decode($encoded, true);
            self::check($before !== false);
            $path = self::path($name);
            $now = self::read($path);
            if ($now === $before) {
                continue;
            }
            self::check($now !== null && hash('sha256', $now) === $after && (fileperms($path) & 0777) === $mode);
            $undo[$name] = [$before, $mode, $after];
        }
        foreach (array_reverse($undo, true) as $name => [$before, $mode, $after]) {
            $path = self::path($name);
            self::check(hash_file('sha256', $path) === $after);
            if ($before === null) {
                self::check(unlink($path));
            } else {
                self::replace($path, $before, $mode);
            }
            self::invalidate($path);
        }
        self::check(unlink($journal));
        return true;
    }
}
