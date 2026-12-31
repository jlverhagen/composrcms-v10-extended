<?php
// @package nws_weather
class Block_side_nws_weather
{
    public function info()
    {
        return ['author' => 'ComposrCMS Extended', 'organisation' => '', 'hacked_by' => null,
            'hack_version' => null, 'version' => 1, 'update_require_upgrade' => true,
            'locked' => false, 'parameters' => []];
    }

    public function install($upgrade_from = null, $upgrade_from_hack = null)
    {
        $db = $GLOBALS['SITE_DB'];
        if (!$db->table_exists('nws_snapshots')) {
            $db->create_table('nws_snapshots', ['n_kind' => '*ID_TEXT', 'n_point' => 'SHORT_TEXT',
                'n_due' => 'TIME', 'n_time' => 'TIME', 'n_json' => 'LONG_TEXT', 'n_fail' => 'INTEGER']);
        }
        foreach (['alerts','forecast'] as $kind) {
            if (!$db->query_select('nws_snapshots', ['n_kind'], ['n_kind' => $kind], '', 1)) {
                $db->query_insert('nws_snapshots', ['n_kind' => $kind, 'n_point' => '', 'n_due' => 0,
                    'n_time' => 0, 'n_json' => '', 'n_fail' => 0]);
            }
        }
    }

    public function uninstall()
    {
        $GLOBALS['SITE_DB']->drop_table_if_exists('nws_snapshots');
    }

    public function caching_environment()
    {
        return null;
    }

    public function run($map)
    {
        require_code('nws_weather');
        require_lang('nws_weather');
        $GLOBALS['DO_NOT_CACHE_THIS'] = true;
        $cfg = Nws_weather::settings();
        if (!$cfg) {
            return new Tempcode();
        }
        $now = time();
        $alerts = $rows = [];
        $checked = $issued = '';
        $db = $GLOBALS['SITE_DB'];
        if ($db->table_exists('nws_snapshots')) {
            foreach ($db->query_select('nws_snapshots', ['*'], ['n_point' => $cfg['point']]) as $row) {
                $age = $now - $row['n_time'];
                $data = json_decode($row['n_json'], true);
                if (!is_array($data) || $age < 0) {
                    continue;
                }
                if ($row['n_kind'] === 'alerts' && $age < 600 && array_is_list($data)) {
                    $checked = $row['n_fail'] ? '' : Nws_weather::local($row['n_time'], $cfg);
                    foreach ($data as [$from, $until, $event, $headline]) {
                        if ($from <= $now && $now < $until) {
                            $alerts[] = ['EVENT' => $event, 'HEADLINE' => $headline, 'UNTIL' => Nws_weather::local($until, $cfg)];
                        } elseif ($until <= $now) {
                            $checked = ''; // Require a new snapshot before implying an all-clear.
                        }
                    }
                }
                if ($row['n_kind'] === 'forecast' && $age < 21600 && ($data['issued'] ?? 0) > $now - 86400) {
                    $issued = Nws_weather::local($data['issued'], $cfg);
                    $rows = Nws_weather::rows($data, $cfg, $now);
                    if ($age >= 3600 || $row['n_fail']) {
                        $issued = do_lang('NWS_STALE') . ' ' . $issued;
                    }
                }
            }
        }
        return do_template('BLOCK_SIDE_NWS_WEATHER', ['LOCATION' => get_option('nws_label'),
            'CHECKED' => $checked, 'ISSUED' => $issued, 'ALERTS' => $alerts, 'ROWS' => $rows]);
    }
}
