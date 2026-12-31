<?php
// @package nws_weather
class Nws_weather_throttled extends RuntimeException
{
}

class Hook_cron_nws_weather
{
    public function run()
    {
        require_code('nws_weather');
        $cfg = Nws_weather::settings();
        $db = $GLOBALS['SITE_DB'];
        if (!$cfg || !$db->table_exists('nws_snapshots')) {
            return;
        }
        foreach (['alerts' => 120, 'forecast' => 1800] as $kind => $interval) {
            $now = time();
            $row = $db->query_select('nws_snapshots', ['*'], ['n_kind' => $kind], '', 1)[0] ?? null;
            if (!$row || $row['n_due'] > $now) {
                continue;
            }
            // Atomic lease on both MyISAM and InnoDB. An interrupted run becomes eligible again.
            $claim = ['n_kind' => $kind, 'n_due' => $row['n_due']];
            $lease = $now + 90;
            if (!$db->query_update('nws_snapshots', ['n_due' => $lease], $claim, '', null, null, true)) {
                continue;
            }
            $claim['n_due'] = $lease;
            try {
                $point = $cfg['point'];
                if ($kind === 'alerts') {
                    $data = Nws_weather::alerts($this->request('/alerts/active?point=' . $point), $now);
                } else {
                    $doc = $this->request('/points/' . $point);
                    Nws_weather::expect(($doc->type ?? null) === 'Feature');
                    $grid = Nws_weather::grid($doc->properties ?? null);
                    $data = Nws_weather::forecast($this->request('/gridpoints/' . $grid), $grid, $now);
                    if ($row['n_point'] === $point) {
                        $old = json_decode($row['n_json'], true);
                        Nws_weather::expect($data['issued'] >= ($old['issued'] ?? 0));
                    }
                }
                $json = json_encode($data, JSON_THROW_ON_ERROR);
                Nws_weather::expect(strlen($json) <= 60000);
                $changes = ['n_due' => $now + $interval, 'n_point' => $point, 'n_time' => $now, 'n_json' => $json, 'n_fail' => 0];
            } catch (Throwable $e) {
                $fail = min(6, $row['n_fail'] + 1);
                $changes = ['n_due' => $now + min(3600, 60 * (2 ** $fail)), 'n_fail' => $fail];
                if ($e instanceof Nws_weather_throttled) {
                    // Both endpoints share api.weather.gov. Never shorten a later deadline.
                    $until = time() + max(300, $e->getCode(), $changes['n_due'] - $now);
                    $changes['n_due'] = $until;
                    $db->query_update('nws_snapshots', $changes, $claim);
                    $db->query_update('nws_snapshots', ['n_due' => $until], null, 'WHERE n_due<' . strval($until));
                    if ($fail === 1) {
                        error_log('NWS weather requests paused after HTTP throttling.');
                    }
                    return;
                }
                if ($fail === 1) {
                    error_log('NWS weather refresh failed (' . $kind . '), retry scheduled.');
                }
            }
            $db->query_update('nws_snapshots', $changes, $claim);
        }
    }

    // Use the HTTP response time, not the start of a potentially slow refresh.
    protected function check_status($status, $retry, $now)
    {
        if ($status === 429 || $status === 503) {
            $delay = 0;
            if (preg_match('/^[0-9]+$/D', $retry)) {
                $delay = (int)$retry;
            } elseif (strlen($retry) <= 64 && !str_contains($retry, "\0")) {
                $format = 'D, d M Y H:i:s \G\M\T';
                $date = DateTimeImmutable::createFromFormat('!' . $format, $retry, new DateTimeZone('UTC'));
                if ($date && $date->format($format) === $retry) {
                    $delay = $date->getTimestamp() - $now;
                }
            }
            // Bound untrusted values so a malformed response cannot disable refresh indefinitely.
            throw new Nws_weather_throttled('NWS temporarily unavailable', max(300, min(604800, $delay)));
        }
        Nws_weather::expect($status === 200);
    }

    protected function request($path)
    {
        $ch = curl_init('https://api.weather.gov' . $path);
        $body = '';
        $retry = '';
        curl_setopt_array($ch, [
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 7, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'ComposrCMS-Extended-NWS/1.0 (https://github.com/jlverhagen/composrcms-v10-extended)',
            CURLOPT_HTTPHEADER => ['Accept: application/geo+json'],
            CURLOPT_HEADERFUNCTION => static function ($ch, $line) use (&$retry) {
                if (stripos($line, 'HTTP/') === 0) {
                    $retry = '';
                } elseif (stripos($line, 'Retry-After:') === 0) {
                    $retry = trim(substr($line, 12));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($ch, $chunk) use (&$body) {
                if (strlen($body) + strlen($chunk) > 4194304) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($ch);
        $this->check_status(curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $retry, time());
        Nws_weather::expect($ok);
        return json_decode($body, false, 48, JSON_THROW_ON_ERROR);
    }
}
