<?php
// @package nws_weather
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
                if ($fail === 1) {
                    error_log('NWS weather refresh failed (' . $kind . '), retry scheduled.');
                }
            }
            $db->query_update('nws_snapshots', $changes, $claim);
        }
    }

    protected function request($path)
    {
        $ch = curl_init('https://api.weather.gov' . $path);
        $body = '';
        curl_setopt_array($ch, [
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 7, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'ComposrCMS-Extended-NWS/1.0 (https://github.com/jlverhagen/composrcms-v10-extended)',
            CURLOPT_HTTPHEADER => ['Accept: application/geo+json'],
            CURLOPT_WRITEFUNCTION => static function ($ch, $chunk) use (&$body) {
                if (strlen($body) + strlen($chunk) > 4194304) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        Nws_weather::expect(curl_exec($ch) && curl_getinfo($ch, CURLINFO_RESPONSE_CODE) === 200);
        return json_decode($body, false, 48, JSON_THROW_ON_ERROR);
    }
}
