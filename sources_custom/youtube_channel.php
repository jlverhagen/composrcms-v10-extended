<?php
// @package youtube_channel_integration_block

final class Youtube_channel_feed
{
    const TABLE = 'youtube_feeds';
    const IDLE = 604800;
    const MAX_AGE = 86400;

    public static function interval()
    {
        return min(1440, max(5, intval(get_option('youtube_channel_block_update_time')))) * 60;
    }

    public static function source($map)
    {
        $name = trim($map['name'] ?? '');
        if ($name === '') {
            $type = 'playlistId';
            $value = trim($map['playlist_id'] ?? '');
        } elseif (stripos($name, 'id=') === 0) {
            $type = 'id';
            $value = trim(substr($name, 3));
        } elseif ($name[0] === '@' || stripos($name, 'handle=') === 0) {
            $type = 'forHandle';
            $value = ltrim(($name[0] === '@') ? $name : trim(substr($name, 7)), '@');
        } else {
            $type = 'forUsername';
            $value = (stripos($name, 'username=') === 0) ? trim(substr($name, 9)) : $name;
        }
        if ($value === '' || strlen($value) > 160 || preg_match('/[\x00-\x1f\x7f]/', $value)
            || (in_array($type, ['id', 'playlistId'], true) && !preg_match('/^[A-Za-z0-9_-]+$/D', $value))) {
            return null;
        }
        return [$type, $value];
    }

    private static function secret()
    {
        require_code('crypt');
        return hash_hmac('sha256', 'youtube-channel-v1:' . get_site_salt(), $GLOBALS['SITE_INFO']['master_password'], true);
    }

    public static function identity($source, $key, $inline)
    {
        return hash_hmac('sha256', serialize([$source, $inline, $key]), self::secret());
    }

    // The global key stays in the existing setting. Seal only per-block overrides
    // for the scheduled worker. Do not put keys in URLs, rendered HTML or job logs.
    public static function credential($row)
    {
        if ($row['y_override'] === '') {
            $key = get_option('youtube_channel_block_api_key');
        } else {
            $box = base64_decode($row['y_override'], true);
            $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
            $key = sodium_crypto_secretbox_open(substr($box, $n), substr($box, 0, $n), self::secret());
        }
        $source = [$row['y_type'], $row['y_source']];
        if (!is_string($key) || !hash_equals($row['y_id'], self::identity($source, $key, $row['y_override'] !== ''))) {
            return null;
        }
        return $key;
    }

    public static function snapshot($map, $now)
    {
        $db = $GLOBALS['SITE_DB'];
        $source = self::source($map);
        $inline = array_key_exists('api_key', $map);
        $key = $inline ? $map['api_key'] : get_option('youtube_channel_block_api_key');
        if (!$source || !is_string($key) || !preg_match('/^[a-zA-Z0-9_-]{1,256}$/D', $key)
            || empty($GLOBALS['SITE_INFO']['master_password']) || ($inline && !function_exists('sodium_crypto_secretbox'))
            || !$db->table_exists(self::TABLE)) {
            return false;
        }
        $id = self::identity($source, $key, $inline);
        $where = ['y_id' => $id];
        $row = $db->query_select(self::TABLE, ['*'], $where, '', 1)[0] ?? null;
        if (!$row) {
            if ($db->query_select_value(self::TABLE, 'COUNT(*)') >= 100) {
                return false;
            }
            $box = '';
            if ($inline) {
                $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
                $box = base64_encode($nonce . sodium_crypto_secretbox($key, $nonce, self::secret()));
            }
            $db->query_insert(self::TABLE, $where + ['y_type' => $source[0], 'y_source' => $source[1],
                'y_override' => $box, 'y_seen' => $now, 'y_due' => 0, 'y_saved' => 0, 'y_fail' => 0, 'y_data' => ''], false, true);
            return null;
        }
        if ($row['y_seen'] < $now - 3600) {
            $db->query_update(self::TABLE, ['y_seen' => $now], $where);
        }
        if (!$row['y_saved'] || $row['y_saved'] > $now || $row['y_saved'] < $now - self::MAX_AGE) {
            return $row['y_fail'] ? false : null;
        }
        $feed = json_decode($row['y_data'], true);
        if (!is_array($feed['videos'] ?? null)) {
            return false;
        }
        // Filter old snapshots before pagination. Never advertise stale streams during outages.
        $fresh = !$row['y_fail'] && $row['y_saved'] + self::interval() >= $now;
        $feed['videos'] = array_values(array_filter($feed['videos'], static function ($video) use ($fresh) {
            return ($video['live'] ?? false) === true ? $fresh : self::recording($video['duration'] ?? null);
        }));
        return $feed;
    }

    public static function recording($duration)
    {
        return is_string($duration) && (self::duration($duration)[0] ?? '00:00:00') !== '00:00:00';
    }

    public static function duration($video_duration)
    {
        if (preg_match('/^P(?=\d|T\d)(?:(\d{1,6})D)?(?:T(?=\d)(?:(\d{1,6})H)?(?:(\d{1,6})M)?(?:(\d{1,6})S)?)?$/D', $video_duration, $parts) !== 1) {
            return null;
        }
        $seconds = intval($parts[4] ?? 0);
        $minutes = intval($parts[3] ?? 0) + intdiv($seconds, 60);
        $hours = 24 * intval($parts[1] ?? 0) + intval($parts[2] ?? 0) + intdiv($minutes, 60);
        $minutes %= 60;
        $seconds %= 60;
        $duration_numeric = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        $labels = array();
        foreach (array('hour' => $hours, 'minute' => $minutes, 'second' => $seconds) as $unit => $amount) {
            if (($amount > 0) || (($unit === 'second') && empty($labels))) {
                $labels[] = strval($amount) . ' ' . $unit . (($amount === 1) ? '' : 's');
            }
        }
        $duration_text = implode(', ', $labels);

        return [$duration_numeric, $duration_text];
    }
}
