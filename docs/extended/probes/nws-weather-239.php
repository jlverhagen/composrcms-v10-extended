<?php
if (PHP_SAPI !== 'cli') {
    exit(2);
}
error_reporting(E_ALL);
set_error_handler(static function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});
$root = dirname(__DIR__, 3);
require $root . '/sources_custom/nws_weather.php';
require $root . '/sources_custom/blocks/side_nws_weather.php';
require $root . '/sources_custom/hooks/systems/cron/nws_weather.php';
require $root . '/sources_custom/hooks/systems/addon_registry/nws_weather.php';
class Tempcode {}
function require_code($name) {}
function require_lang($name) {}
function do_template($name, $params) { return $params; }
function get_option($name) { return $GLOBALS['opts'][$name]; }
function do_lang($name) { return $name; }
function post_param_integer($key, $default) { return (int)($GLOBALS['posted'][$key] ?? $default); }
function post_param_string($key, $default) { return $GLOBALS['posted'][$key] ?? $default; }
function do_lang_tempcode($key, $field) { return $field; }
function warn_exit($field) { throw new UnexpectedValueException($field); }
function ck($pass)
{
    if (!$pass) {
        throw new RuntimeException('Failed assertion on line ' . debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0]['line']);
    }
    ++$GLOBALS['checks'];
}
function rejects($fn)
{
    try {
        $fn();
    } catch (UnexpectedValueException $e) {
        ck(true);
        return;
    }
    ck(false);
}
class SnapshotFixture
{
    public $rows = null;
    public $busy = false;
    public function table_exists($name) { return isset($this->rows); }
    public function create_table($name, $fields) { $this->rows = []; }
    public function drop_table_if_exists($name) { ck($name === 'nws_snapshots'); $this->rows = null; }
    public function query_insert($table, $row) { $this->rows[$row['n_kind']] = $row; }
    public function query_select($table, $fields, $where)
    {
        return array_values(array_filter($this->rows, fn($row) => !array_diff_assoc($where, $row)));
    }
    public function query_update($table, $changes, $where, $end = '', $max = null, $start = null, $touched = false)
    {
        if ($where === null && $end === 'WHERE n_due<' . $changes['n_due']) {
            foreach ($this->rows as $key => $row) {
                $this->rows[$key]['n_due'] = max($row['n_due'], $changes['n_due']);
            }
            return;
        }
        if (($touched && $this->busy) || !$this->query_select($table, [], $where)) {
            return 0;
        }
        $this->rows[$where['n_kind']] = $changes + $this->rows[$where['n_kind']];
        return 1;
    }
}
class SyntheticCron extends Hook_cron_nws_weather
{
    public $calls = [];
    public $responses = [];
    public $pause = [];
    public function status($status, $retry, $now)
    {
        $this->check_status($status, $retry, $now);
    }
    protected function request($path)
    {
        $this->calls[] = $path;
        if (isset($this->pause[$path])) {
            $this->check_status(429, $this->pause[$path], time());
        }
        return $this->responses[$path];
    }
}

$checks = 0;
foreach ((new Hook_addon_registry_nws_weather())->get_file_list() as $path) {
    ck(is_file($root . '/' . $path));
    if (str_contains($path, '/config/')) {
        require $root . '/' . $path;
        $key = basename($path, '.php');
        $class = 'Hook_config_' . $key;
        $opts[$key] = (new $class())->get_default();
    }
}
$SITE_DB = new SnapshotFixture();
$block = new Block_side_nws_weather();
$cron = new SyntheticCron();
$block->install();
$cron->run();
ck(!$cron->calls && $block->run([]) instanceof Tempcode && $block->caching_environment() === null);
$opts = ['nws_enabled'=>'1','nws_zone'=>'America/Chicago','nws_latitude'=>'44.1000','nws_longitude'=>'-88'] + $opts;
$valid = $opts;
$validator = new Hook_config_nws_enabled();
$posted = $valid;
$validator->validate_config_submission();
foreach (['latitude' => '-91', 'longitude' => '0.00001', 'zone' => 'Invalid/Fixture239', 'speed' => 'bad'] as $key => $value) {
    $posted = ['nws_' . $key => $value] + $valid;
    rejects(fn() => $validator->validate_config_submission());
}
$posted['nws_enabled'] = '0';
$validator->validate_config_submission();
$opts = $posted = ['nws_zone' => 'Invalid/Fixture239'] + $valid;
$validator->validate_config_submission();
$posted['nws_label'] = 'changed';
rejects(fn() => $validator->validate_config_submission());
$opts = $valid;
foreach (['latitude'=>'91','longitude'=>'-88.11111','zone'=>'CST','temperature'=>'K','speed'=>'ft','amount'=>'L'] as $key=>$bad) {
    $opts['nws_' . $key] = $bad;
    ck(Nws_weather::settings() === null);
    $opts = $valid;
}
$now = time();
$iso = fn($offset) => gmdate('Y-m-d\TH:i:s\Z', $now + $offset);
$layer = fn($unit, $v, $hours) => ['uom'=>'wmoUnit:' . $unit, 'values'=>[['value'=>$v,'validTime'=>$iso(-30) . '/PT' . $hours . 'H']]];
$obj = fn($v) => json_decode(json_encode($v));
$point = ['gridId'=>'GRB','gridX'=>32,'gridY'=>7,'forecastGridData'=>'https://example.invalid'];
$props = $point + ['updateTime'=>$iso(-600),'temperature'=>$layer('degC', 0, 1),
    'windSpeed'=>$layer('km_h-1', 16.09344, 1),'quantitativePrecipitation'=>$layer('mm', 25.4, 6),
    'probabilityOfPrecipitation'=>$layer('percent', 80, 12)];
$feature = fn($p) => ['type'=>'Feature','properties'=>$p];
$alert = ['status'=>'Actual','messageType'=>'Update','event'=>'Fixture warning','headline'=>'<b>Fixture</b>',
    'effective'=>$iso(-120),'expires'=>$iso(3600),'ends'=>$iso(600)];
$feed = fn($items) => $obj(['type'=>'FeatureCollection','features'=>array_map($feature, $items)]);
$a = '/alerts/active?point=44.1,-88';
$g = '/gridpoints/GRB/32,7';
$cron->responses = [$a=>$feed([$alert, ['status'=>'Test'] + $alert, ['ends'=>$iso(-1)] + $alert]),
    '/points/44.1,-88'=>$obj($feature($point)), $g=>$obj($feature($props))];
ck($block->run([])['CHECKED'] === '' && !$cron->calls);
$SITE_DB->busy = true;
$cron->run();
ck(!$cron->calls);
$SITE_DB->busy = false;
$cron->run();
$cron->run();
ck($cron->calls === array_keys($cron->responses));
$before = $SITE_DB->rows;
$view = $block->run(['param'=>'ignored']);
ck(count($view['ALERTS']) === 1 && $view['CHECKED'] !== '');
ck(array_column($view['ROWS'],'VALUE') === ['32 °F','10 mph','80%','1 in']);
ck($view['ROWS'][0]['FINISH'] !== $view['ROWS'][3]['FINISH']);
foreach (['km/h'=>'16.1 km/h','kt'=>'8.7 kt','m/s'=>'4.5 m/s'] as $unit=>$expected) {
    $opts = ['nws_speed'=>$unit,'nws_amount'=>'cm','nws_temperature'=>'C'] + $valid;
    ck(array_column($block->run([])['ROWS'],'VALUE') === ['0 °C',$expected,'80%','2.54 cm']);
}
$opts['nws_amount'] = 'mm';
ck($block->run([])['ROWS'][3]['VALUE'] === '25.4 mm');
$opts['nws_longitude'] = '-89';
ck(!$block->run([])['ROWS'] && !$block->run([])['ALERTS']);
ck($before === $SITE_DB->rows && count($cron->calls) === 3);
$opts = $valid;
$block->install(1);
ck($before === $SITE_DB->rows);
$SITE_DB->rows['alerts']['n_due'] = 0;
$cron->responses[$a] = $obj(['features'=>null]);
$cron->run();
ck($block->run([])['CHECKED'] === '' && count($block->run([])['ALERTS']) === 1);
ck($SITE_DB->rows['alerts']['n_fail'] === 1 && $SITE_DB->rows['forecast'] === $before['forecast']);
$SITE_DB->rows['alerts']['n_time'] -= 601;
ck(!$block->run([])['ALERTS'] && $block->run([])['CHECKED'] === '');
$SITE_DB->rows['alerts']['n_due'] = $now - 1;
$cron->responses[$a] = $feed([]);
$cron->run();
ck(!$block->run([])['ALERTS'] && $block->run([])['CHECKED'] !== '');
$SITE_DB->rows['forecast']['n_time'] -= 3601;
ck(str_contains($block->run([])['ISSUED'], 'NWS_STALE'));
$SITE_DB->rows['forecast']['n_time'] -= 21600;
ck(!$block->run([])['ROWS']);
foreach ([['gridId'=>'ABC'],['temperature'=>null],['temperature'=>$layer('degF', 20, 1)],
          ['windSpeed'=>$layer('km_h-1', -1, 1)],['updateTime'=>'2026-02-30T00:00:00Z'],
          ['quantitativePrecipitation'=>$layer('mm', 50, 0)]] as $bad) {
    rejects(fn() => Nws_weather::forecast($obj($feature($bad + $props)), 'GRB/32,7', $now));
}
foreach ([['status'=>null],['expires'=>null],['event'=>[]],['messageType'=>'Cancel']] as $bad) {
    rejects(fn() => Nws_weather::alerts($feed([$bad + $alert]), $now));
}
foreach (['06:00:00Z'=>'-05:00','07:00:00Z'=>'-06:00'] as $utc=>$offset) {
    ck(str_contains(Nws_weather::local(Nws_weather::stamp('2026-11-01T' . $utc), Nws_weather::settings()), $offset));
}
foreach ([[429, '720', 720], [503, gmdate('D, d M Y H:i:s \G\M\T', $now + 900), 900],
          [429, '', 300], [429, '-50', 300], [429, 'next week', 300], [429, '99999999999', 604800],
          [503, gmdate('D, d M Y H:i:s \G\M\T', $now - 90), 300]] as [$code, $header, $delay]) {
    try {
        $cron->status($code, $header, $now);
        ck(false);
    } catch (Nws_weather_throttled $e) {
        ck($e->getCode() === $delay);
    }
}
rejects(fn() => $cron->status(500, '900', $now));
$SITE_DB->rows = $before;
$SITE_DB->rows['alerts']['n_due'] = $SITE_DB->rows['forecast']['n_due'] = 0;
$cron->calls = [];
$cron->pause = [$a => '1200'];
$cron->run();
$cron->run();
ck($cron->calls === [$a]);
foreach (['alerts','forecast'] as $kind) {
    ck($SITE_DB->rows[$kind]['n_due'] >= $now + 1200);
    ck($SITE_DB->rows[$kind]['n_json'] === $before[$kind]['n_json']);
}
$SITE_DB->rows['forecast']['n_due'] = 0;
$cron->pause = [$g => '600'];
$cron->run();
ck($SITE_DB->rows['alerts']['n_due'] >= $now + 1200);
ck($SITE_DB->rows['forecast']['n_due'] >= $now + 600);
$SITE_DB->rows['alerts']['n_due'] = $SITE_DB->rows['forecast']['n_due'] = 0;
$cron->pause = [];
$cron->run();
ck($SITE_DB->rows['alerts']['n_fail'] === 0 && $SITE_DB->rows['forecast']['n_fail'] === 0);
$block->uninstall();
$cron->run();
ck($SITE_DB->rows === null);
// Exercise the actual scheduler owner comparison, with no cron bridge side effects.
require $root . '/sources/misc_scripts.php';
$SITE_DB = new class {
    public $row;
    public function query_select($table, $fields, $where)
    {
        return [$this->row];
    }
    public function query_update($table, $changes, $where)
    {
        ck(!array_diff_assoc($where, $this->row));
        $this->row = $changes + $this->row;
    }
    public function query_select_value_if_there($table, $field, $where)
    {
        return $this->row[$field];
    }
};
foreach ([
    ['nws_weather', 'owner', 150, false],
    ['nws_weather', 'owner', 181, true],
    ['nws_weather', 'failed:owner', 200, false],
    ['nws_weather', 'failed:owner', 301, true],
    ['unrelated', 'owner', 181, false],
    ['unrelated', '1', 17900, false],
    ['unrelated', '1', 18001, true],
] as [$hook, $prior, $age, $eligible]) {
    $key = 'cron_currently_running__' . $hook;
    $SITE_DB->row = ['the_name' => $key, 'the_value' => $prior, 'date_and_time' => time() - $age];
    $owner = cron_claim_hook($key, false);
    ck($eligible ? ($owner !== null && $owner !== $prior && $owner === $SITE_DB->row['the_value'])
                 : ($owner === null && $prior === $SITE_DB->row['the_value']));
}
echo PHP_VERSION . ' passed ' . $checks . " NWS fixture checks\n";
