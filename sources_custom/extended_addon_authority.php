<?php
/**
 * Offline #288 preflight only. A separate trusted sync must supply the GitHub
 * snapshot and its approval record. Never take these paths or pins from a mirror.
 * No network, cache updates, installation or browser configuration changes.
 */
require_once __DIR__ . '/extended_addon_catalogue.php';
require_once __DIR__ . '/extended_catalogue_high_water.php';
require_once __DIR__ . '/extended_addon_download.php';

/** Load only the exact content-addressed snapshot approved for this identity. */
function extended_authority_snapshot(string $source, string $record, array $keys, array $allowed, int $now): array
{
    if (!in_array($source, ['extended-hub', 'extended-github-pilot', 'extended-mirror-pilot'], true) ||
        !str_starts_with($record, '/') || $now < 1) {
        throw new RuntimeException('Invalid catalogue authority configuration');
    }
    $approval = extended_read_catalogue_high_water($record)['sources'][$source] ?? null;
    if ($approval === null) {
        throw new RuntimeException('Missing independent catalogue approval');
    }
    $dir = dirname($record) . '/' . $source . '-' . $approval['sha256'];
    extended_registry_check_directory($dir);
    $manifest = $dir . '/catalogue.json';
    $signature = $dir . '/catalogue.sig.json';
    extended_registry_check_existing_file($manifest);
    extended_registry_check_existing_file($signature);
    return extended_verify_local_catalogue($manifest, $signature, $keys, $allowed, $source, $now, $record);
}

/**
 * Recheck the signed GitHub snapshot against an already authenticated selection.
 * Return canonical metadata only. The optional mirror base is operator configuration.
 */
function extended_authority_match(array $selection, string $record, array $keys, array $allowed, ?string $mirror_base = null, ?int $now = null): array
{
    $canonical = extended_authority_snapshot('extended-hub', $record, $keys, $allowed, $now ?? time());
    return extended_authority_bind($canonical, $selection, $mirror_base);
}

function extended_authority_bind(array $canonical, array $selection, ?string $mirror_base): array
{
    $base = 'https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/download';
    $release = null;
    $match = null;
    foreach ($canonical['addons'] as $entry) {
        $prefix = $base . '/';
        $url = $entry['download_url'];
        $parts = explode('/', substr($url, strlen($prefix)));
        if (!str_starts_with($url, $prefix) || count($parts) !== 2 ||
            !preg_match('/^addons-[1-9][0-9]{3}\.(?:0[1-9]|1[0-2])\.[1-9][0-9]*(?:-(?:alpha|beta|rc)\.[1-9][0-9]*)?$/D', $parts[0]) ||
            $parts[1] !== $entry['id'] . '-10.x.tar' || ($release !== null && $release !== $parts[0])) {
            throw new RuntimeException('Invalid or mixed GitHub release');
        }
        $release = $parts[0];
        if ($entry['id'] === ($selection['id'] ?? null)) {
            $match = $entry;
        }
    }
    if ($match === null || $match['version'] !== ($selection['version'] ?? null) ||
        !is_string($selection['sha256'] ?? null) || !hash_equals($match['sha256'], $selection['sha256'])) {
        throw new RuntimeException('Selection differs from GitHub');
    }
    $source = $selection['source_id'] ?? null;
    if ($source === 'extended-mirror-pilot') {
        if ($mirror_base === null || !preg_match('~^https://[A-Za-z0-9.-]+(?::[0-9]{1,5})?(?:/[A-Za-z0-9_-]+)*$~D', $mirror_base) ||
            !filter_var($mirror_base, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('No approved archive mirror');
        }
        $base = $mirror_base;
    } elseif (!in_array($source, ['extended-hub', 'extended-github-pilot'], true)) {
        throw new RuntimeException('Unsupported source identity');
    }
    $expected = $base . '/' . $release . '/' . $match['id'] . '-10.x.tar';
    if (($selection['download_url'] ?? null) !== $expected) {
        throw new RuntimeException('Unexpected archive origin, release or filename');
    }
    return ['release' => $release, 'entry' => $match, 'expires_at' => $canonical['expires_at']];
}

/** Verify a private local copy against GitHub, including the version inside the TAR. */
function extended_authority_preflight(string $path, array $selection, string $record, array $keys, array $allowed, ?string $mirror_base = null, ?int $now = null): array
{
    $binding = extended_authority_match($selection, $record, $keys, $allowed, $mirror_base, $now);
    return extended_authority_check_archive($path, $binding);
}

function extended_authority_check_archive(string $path, array $binding): array
{
    $entry = $binding['entry'];
    $package = extended_verify_local_addon_package($path, $entry['sha256'], $entry['id'], 209715200, true);
    foreach ($package['inventory'] as $offset => $file) {
        if ($file['path'] !== 'addon.inf') {
            continue;
        }
        $info = file_get_contents($path, false, null, $offset + 512, $file['size']);
        if ($info === false || strlen($info) !== $file['size'] ||
            preg_match_all('/^[ \t]*version[ \t]*=/mi', $info) !== 1) {
            throw new RuntimeException('Missing or ambiguous package version');
        }
        $metadata = @parse_ini_string($info, false, INI_SCANNER_RAW);
        if (($metadata['name'] ?? null) !== $entry['id'] || ($metadata['version'] ?? null) !== $entry['version']) {
            throw new RuntimeException('Package identity or version differs from GitHub');
        }
        return $binding;
    }
    throw new RuntimeException('Missing package metadata');
}
