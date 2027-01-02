<?php
/** Opt-in CLI sync and archive preflight. No automatic startup, installation or scheduling. */
require_once __DIR__ . '/extended_addon_authority.php';
require_once __DIR__ . '/extended_manifest_verify.php';
require_once __DIR__ . '/extended_registry_trust.php';
require_once __DIR__ . '/extended_http_transport.php';

final class ExtendedGithubCache
{
    private const RAW = 'https://raw.githubusercontent.com/jlverhagen/composrcms-v10-extended-hub/main/hub/manifests/';
    private const MAX_AGE = 86400;
    private const TTL = 300;
    private string $cache;

    /** A dedicated, protected, pre-provisioned approval record outside the web root. */
    public function __construct(private string $record, private array $keys, private array $allowed,
        private ?Closure $clock = null)
    {
        if (!str_starts_with($record, '/')) throw new RuntimeException('Absolute approval path required');
        extended_read_catalogue_high_water($record);
        $this->cache = $record . '.github';
    }

    private function now(): int
    {
        return $this->clock ? ($this->clock)() : time();
    }

    private function verify(array $files): array
    {
        $raw = $files['addons.json']['bytes'] ?? '';
        $sig = $files['addons.sig.json']['bytes'] ?? '';
        if (!is_string($raw) || !is_string($sig) || strlen($raw) > 2097152 || strlen($sig) > 4096) {
            throw new RuntimeException('Invalid GitHub pair');
        }
        $cat = extended_verify_signed_manifest($raw, $sig, $this->keys, $this->allowed);
        extended_validate_catalogue($cat, 'extended-hub', $this->now());
        if (empty($cat['addons'][0])) throw new RuntimeException('Empty GitHub release');
        $first = ['source_id'=>'extended-hub'] + $cat['addons'][0];
        $tag = extended_authority_bind($cat, $first, null)['release'];
        $lines = [];
        foreach ($cat['addons'] as $item) {
            $lines[] = $item['sha256'] . '  ' . $tag . '/' . $item['id'] . "-10.x.tar\n";
        }
        sort($lines, SORT_STRING);
        return [$cat, 'releases/' . $tag . '/SHA256SUMS', implode('', $lines)];
    }

    private function read(): array
    {
        extended_registry_check_directory(dirname($this->record));
        extended_registry_check_existing_file($this->cache);
        $raw = @file_get_contents($this->cache, false, null, 0, 8388609);
        if (!$raw || strlen($raw) > 8388608) throw new RuntimeException('Missing or oversized GitHub cache');
        $state = json_decode($raw, true, 16);
        if (!is_int($state['checked'] ?? null)) throw new RuntimeException('Invalid cache time');
        $age = $this->now() - $state['checked'];
        if ($age < 0 || $age >= self::MAX_AGE) throw new RuntimeException('Offline GitHub approval expired');
        $files = $state['files'] ?? null;
        if (!is_array($files) || count($files) !== 3 || $state['checked'] < 1) {
            throw new RuntimeException('Invalid GitHub cache structure');
        }
        [$cat, $path, $expected] = $this->verify($files);
        if (($files[$path]['bytes'] ?? null) !== $expected) throw new RuntimeException('Invalid cached checksums');
        extended_assert_approved_catalogue($this->record, 'extended-hub', $cat['issued_at'], $files['addons.json']['bytes']);
        return [$cat, $files, $age];
    }

    public function catalogue(): array
    {
        return $this->read()[0];
    }

    private function request(string $url, ?string $etag, int $cap): array
    {
        $meta = [];
        $path = extended_transport_fetch($url, dirname($this->record), $cap, false, $etag, $meta);
        try {
            return $meta + ['bytes'=>file_get_contents($path)];
        } finally {
            unlink($path);
        }
    }

    private function retrieve(string $name, array $old, Closure $get, int $cap = 2097152): array
    {
        $etag = $old[$name]['etag'] ?? null;
        if (!extended_transport_etag($etag)) $etag = null;
        $reply = $get(self::RAW . $name, $etag, $cap);
        $status = $reply['status'];
        if ($status === 429 || ($status >= 500 && $status < 600)) throw new ExtendedTransportUnavailable('Retry later');
        if ($status === 304 && $etag !== null && ($reply['etag'] ?? $etag) === $etag && ($reply['bytes'] ?? '') === '') {
            return $old[$name];
        }
        $bytes = $reply['bytes'] ?? null;
        if ($status !== 200 || !is_string($bytes) || !$bytes || strlen($bytes) > $cap) {
            throw new RuntimeException('Invalid GitHub response');
        }
        return ['bytes'=>$bytes, 'etag'=>extended_transport_etag($reply['etag'] ?? null) ? $reply['etag'] : null];
    }

    private function readerAccess(): void
    {
        clearstatcache(true, $this->record);
        if ((fileperms($this->record) & 0040) === 0) return;
        foreach ([$this->cache, $this->record . '.lock'] as $file) {
            extended_registry_check_existing_file($file);
            if (!is_file($file)) throw new RuntimeException('Missing approval state');
            if (filegroup($file) === filegroup($this->record) && (fileperms($file) & 0777) === 0640) continue;
            if (!chgrp($file, filegroup($this->record)) || !chmod($file, 0640)) {
                throw new RuntimeException('Cannot grant configured read access');
            }
        }
    }

    /** Refresh only in a privileged CLI worker. The optional transport is for private tests. */
    public function refresh(?Closure $get = null): string
    {
        if (PHP_SAPI !== 'cli') throw new RuntimeException('CLI required');
        $get ??= $this->request(...);
        $path = $this->cache . '.lock';
        extended_registry_check_directory(dirname($path));
        extended_registry_check_existing_file($path);
        $lock = fopen($path, 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Cannot lock GitHub cache');
        try {
            try {
                [, $old, $age] = $this->read();
            } catch (RuntimeException | JsonException $invalid) {
                $age = self::TTL;
                $old = []; // No validators or offline use without prior verification.
            }
            if ($age < self::TTL) {
                // Recover if a publisher stopped between cache rename and group setup.
                $this->readerAccess();
                return 'fresh';
            }
            $files = [];
            $files['addons.json'] = $this->retrieve('addons.json', $old, $get);
            $files['addons.sig.json'] = $this->retrieve('addons.sig.json', $old, $get, 4096);
            [, $name, $expected] = $this->verify($files);
            $files[$name] = $this->retrieve($name, $old, $get);
            if ($files[$name]['bytes'] !== $expected || (isset($old[$name]) && $old[$name]['bytes'] !== $expected)) {
                throw new RuntimeException('GitHub inventory mismatch or changed release');
            }
            $checked = $this->now();
            $bytes = json_encode(compact('files', 'checked'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            if (strlen($bytes) > 8388608) throw new RuntimeException('Oversized cache');
            extended_approve_catalogue_high_water($this->record, 'extended-hub', $files['addons.json']['bytes'],
                $files['addons.sig.json']['bytes'], $this->keys, $this->allowed, $checked);
            extended_registry_atomic_write($this->cache, $bytes);
            $this->readerAccess();
            return 'verified';
        } catch (ExtendedTransportUnavailable $e) {
            $this->read(); // Never renew the timestamp on failure.
            return 'offline';
        } finally {
            fclose($lock);
        }
    }

    /** Existing high-water writer takes LOCK_EX on this same permanent lock. */
    public function approvalGuard()
    {
        $path = $this->record . '.lock';
        extended_registry_check_existing_file($path);
        $guard = @fopen($path, 'rb');
        if (!$guard || !flock($guard, LOCK_SH | LOCK_NB)) {
            if ($guard) fclose($guard);
            throw new RuntimeException('GitHub approval update in progress');
        }
        return $guard;
    }

    /** Caller owns the successful temporary archive. Failover never changes the authority. */
    public function download(array $selection, ?string $mirror = null, string $policy = 'github', ?Closure $fetch = null, ?string $directory = null): array
    {
        $binding = extended_authority_bind($this->catalogue(), $selection, $mirror);
        $url = $binding['entry']['download_url'];
        $urls = [$url];
        if ($policy !== 'github') {
            if (!$mirror || !in_array($policy, ['failover', 'balanced'], true)) throw new RuntimeException('Invalid routing');
            $alternate = $mirror . '/' . $binding['release'] . '/' . $binding['entry']['id'] . '-10.x.tar';
            extended_transport_validate_url($alternate);
            $copy = ['source_id'=>'extended-mirror-pilot', 'download_url'=>$alternate] + $selection;
            extended_authority_bind($this->catalogue(), $copy, $mirror);
            $urls[] = $alternate;
            if ($policy === 'balanced' && random_int(0, 1)) $urls = array_reverse($urls);
        }
        $fetch ??= fn($target) => extended_transport_fetch($target, $directory ?? dirname($this->record), 209715200, $target === $url);
        foreach ($urls as $target) {
            try {
                $file = $fetch($target);
            } catch (RuntimeException $failure) {
                continue;
            }
            try {
                extended_authority_check_archive($file, $binding);
                if (extended_authority_bind($this->catalogue(), $selection, $mirror) !== $binding) {
                    throw new RuntimeException('Selection changed during download');
                }
                return ['path'=>$file, 'url'=>$target, 'binding'=>$binding];
            } catch (Throwable $failure) {
                unlink($file);
                throw $failure;
            }
        }
        throw new RuntimeException('No archive available', 0, $failure);
    }
}
