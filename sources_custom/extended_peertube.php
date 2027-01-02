<?php
/**
 * Offline URL policy for the optional Extended Media Rendering addon.
 * @package extended_media_rendering
 */

/** Canonical HTTPS DNS origin. Allow an explicit port, with 443 equivalent to the default. */
function extended_peertube_origin($value)
{
    if (!is_string($value) || !preg_match('~\Ahttps://([a-z0-9.-]+)(?::([1-9][0-9]{0,4}))?/?\z~i', $value, $parts)) {
        return null;
    }
    $host = strtolower($parts[1]);
    $port = isset($parts[2]) ? intval($parts[2]) : 443;
    if ($port > 65535 || !preg_match('~\.[a-z][a-z0-9-]*\z~', $host) ||
        !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
        return null;
    }

    return 'https://' . $host . (($port === 443) ? '' : ':' . strval($port));
}

/** Return locally constructed URLs for one configured instance, or null. Never fetch metadata. */
function extended_peertube_parse($url)
{
    if (!is_string($url)) {
        return null;
    }
    // Treat the path as case sensitive. Discard all player options, timestamps and fragments.
    if (!preg_match('~\A((?i:https)://[^/?#]+)/(?:w|videos/watch)/([a-zA-Z0-9-]+)(?:[?#][^\x00-\x20\x7f]*)?\z~', $url, $parts)) {
        return null;
    }
    $origin = extended_peertube_origin($parts[1]);
    $id = $parts[2];
    if ($origin === null || !preg_match('~\A(?:[1-9A-HJ-NP-Za-km-z]{22}|[a-fA-F0-9]{8}-(?:[a-fA-F0-9]{4}-){3}[a-fA-F0-9]{12})\z~', $id)) {
        return null;
    }
    return [
        'origin' => $origin,
        'watch' => $origin . '/videos/watch/' . $id,
        'embed' => $origin . '/videos/embed/' . $id . '?p2p=0',
    ];
}

/** Always re-evaluate policy, including on previously rendered pages. */
function extended_peertube_video($url, $allowed_origins)
{
    $video = extended_peertube_parse($url);
    if ($video !== null && is_string($allowed_origins)) {
        foreach (preg_split('/[\r\n]+/', $allowed_origins) as $entry) {
            if (extended_peertube_origin(trim($entry, " \t")) === $video['origin']) {
                return $video;
            }
        }
    }
    return null;
}
