<?php
/** CLI-only synthetic scheduler and block. No network, database or site configuration. */
if (PHP_SAPI !== 'cli') {
    exit(2);
}
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { throw new ErrorException($s, 0, $n, $f, $l); });
$root = $argv[1];
require $root . '/sources_custom/youtube_channel.php';
require $root . '/sources_custom/hooks/systems/cron/youtube_channel.php';
require $root . '/sources_custom/blocks/youtube_channel.php';

$checks = $cases = 0;
$failures = $vectors = [];
$SITE_INFO = ['master_password' => 'synthetic-only'];
$options = ['youtube_channel_block_api_key' => 'site-fixture', 'youtube_channel_block_update_time' => '60'];
function require_code($name) {}
function require_lang($name) {}
function require_javascript($name) { check247($name === 'youtube_channel'); }
function get_site_salt() { return 'fixture'; }
function get_option($name) { return $GLOBALS['options'][$name]; }
function do_lang($key) { return $key; }
function check247($ok) {
    $GLOBALS['checks']++;
    if (!$ok) { throw new RuntimeException('check at line ' . debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0]['line']); }
}
function test247($name, $fn) {
    $GLOBALS['cases']++;
    try { $fn(); } catch (Throwable $e) { $GLOBALS['failures'][] = ['case' => $name, 'error' => $e->getMessage()]; }
}
class Tempcode {
    public $pieces = [];
    public function attach($item) { $this->pieces[] = $item; }
}
function do_template($name, $params) { return $params; }

class FeedFixture {
    public $rows = [];
    public $busy = false;
    public function table_exists($table) { return $table === 'youtube_feeds'; }
    public function query_select_value(...$args) { return count($this->rows); }
    public function query_insert($table, $row, ...$args) { $this->rows[$row['y_id']] = $row; }
    public function query_select($table, $fields, $where, $end, $limit) {
        if ($where) { return isset($this->rows[$where['y_id']]) ? [$this->rows[$where['y_id']]] : []; }
        return array_slice(array_values(array_filter($this->rows, fn($r) => $r['y_due'] <= time())), 0, $limit);
    }
    public function query_delete($table, $where, $end = '') {
        if ($where) { unset($this->rows[$where['y_id']]); }
    }
    public function query_update($table, $changes, $where, ...$args) {
        $id = $where['y_id'];
        if ($this->busy || array_diff_assoc($where, $this->rows[$id])) { return 0; }
        $this->rows[$id] = $changes + $this->rows[$id];
        return 1;
    }
}

class CronFixture extends Hook_cron_youtube_channel {
    public $calls = [];
    public $fail = false;
    protected function request($method, $params, $key) {
        $this->calls[] = [$method, $params];
        if ($this->fail) { throw new RuntimeException('rate limited', 429); }
        check247(in_array($key, ['site-fixture','inline-fixture'], true));
        if ($method === 'channels') {
            return ['items' => [['id' => 'UCfixture', 'snippet' => ['title' => 'Channel <test>'],
                'contentDetails' => ['relatedPlaylists' => ['uploads' => 'PLfixture']]]]];
        }
        if ($method === 'playlistItems') {
            $ids = isset($params['pageToken']) ? ['fixture247D'] : ['fixture247A','fixture247B','fixture247C'];
            return ['items' => array_map(fn($id) => ['contentDetails' => ['videoId' => $id]], $ids), 'nextPageToken' => 'page2'];
        }
        check247($method === 'videos');
        $rows = [];
        foreach (array_reverse(explode(',', $params['id'])) as $id) {
            if ($id === 'fixture247B') { continue; }
            $rows[] = ['id' => $id, 'snippet' => ['title' => 'Fixture video <script>', 'description' => '[b]Literal & <script>',
                'publishedAt' => '2026-01-01T00:00:00Z'], 'contentDetails' => ['duration' => 'P1DT2H3S'],
                'status' => ['privacyStatus' => 'public', 'embeddable' => $id !== 'fixture247C']];
        }
        return ['items' => $rows];
    }
}
$SITE_DB = new FeedFixture();
$block = new Block_youtube_channel();
$cron = new CronFixture();
$map = ['name' => '@sample', 'show_player' => '3'];
test247('cold render and duplicate views', function () use ($block, $map, $cron, $SITE_DB) {
    check247($block->caching_environment() === null);
    check247($block->run($map)['CHANNEL_ERROR'] === 'YOUTUBE_PENDING');
    $block->run($map + ['style' => '3']);
    check247(count($SITE_DB->rows) === 1 && !$cron->calls);
    check247(!str_contains(serialize($SITE_DB->rows), 'site-fixture'));
    $SITE_DB->busy = true;
    $cron->run();
    $SITE_DB->busy = false;
    check247(!$cron->calls);
});
test247('batched pagination, ordered public results and unavailable statistics', function () use ($block, $map, $cron, &$vectors) {
    $cron->run();
    check247(count($cron->calls) === 5 && $cron->calls[0][1]['forHandle'] === 'sample');
    check247($cron->calls[2][1]['id'] === 'fixture247A,fixture247B,fixture247C');
    $main = $block->run($map);
    $styles = $main['CONTENT']->pieces;
    unset($main['CONTENT']);
    $vectors[] = ['main' => $main, 'styles' => $styles];
    check247($main['CHANNEL_NAME'] === 'Channel <test>');
    check247(array_column($styles, 'VIDEO_ID') === ['fixture247A','fixture247C','fixture247D']);
    check247(array_column($styles, 'COUNT') === ['1','2','3']);
    check247(array_column($styles, 'SHOWPLAYER') === ['1','0','1']);
    check247($styles[0]['RATING_LIKES'] === '' && $styles[0]['RATING_DISLIKES'] === '');
    check247($styles[0]['DURATION_NUMERIC'] === '26:00:03');
    $slice = $block->run($map + ['start_video' => '2', 'max_videos' => '1'])['CONTENT']->pieces;
    check247(count($slice) === 1 && $slice[0]['VIDEO_ID'] === 'fixture247C');
    $cron->run();
    check247(count($cron->calls) === 5);
});
test247('stream status, old cache, pagination and media options', function () use ($block, $map, $SITE_DB) {
    $hook = new class extends Hook_cron_youtube_channel {
        protected function request($method, $params, $key) {
            $rows = [];
            foreach (['none','none','upcoming','live','live','none','none','live'] as $i => $state) {
                $rows[] = ['id' => 'fixture247' . $i, 'snippet' => ['title' => 'Same title', 'liveBroadcastContent' => $state],
                    'contentDetails' => ['duration' => ['P0D','PT1H','PT1S','PT0S','P0D','PT2M','PT1S',null][$i]],
                    'liveStreamingDetails' => in_array($i, [1,4]) ? ['actualEndTime' => '2026-01-01T00:00:00Z'] : [],
                    'status' => ['embeddable' => true, 'privacyStatus' => 'public', 'uploadStatus' => $i === 6 ? 'failed' : 'processed']];
            }
            if ($method === 'playlistItems') {
                return ['items' => array_map(fn($r) => ['contentDetails' => ['videoId' => $r['id']]], $rows)];
            }
            check247(str_contains($params['fields'], 'liveBroadcastContent') && str_contains($params['part'], 'liveStreamingDetails'));
            return ['items' => $rows];
        }
    };
    $feed = $hook->refresh('playlistId', 'PLfixture', 'fixture');
    check247(array_column($feed['videos'], 'id') === ['fixture2471','fixture2473','fixture2475','fixture2477']);
    array_unshift($feed['videos'], ['duration' => 'P0D']);
    $id = array_key_first($SITE_DB->rows);
    $saved = $SITE_DB->rows[$id];
    try {
        $SITE_DB->rows[$id]['y_data'] = json_encode($feed);
        $row = $block->run($map + ['start_video' => '2', 'max_videos' => '1', 'thumbnail_layout' => 'left',
            'player_load' => 'auto', 'thumbnail_load' => 'auto'])['CONTENT']->pieces[0];
        check247($row['VIDEO_ID'] === 'fixture2473' && $row['DURATION_NUMERIC'] === 'YOUTUBE_LIVE');
        check247($row['PLAYER_AUTO'] === '1' && $row['THUMB_AUTO'] === '1' && $row['THUMB_LEFT'] === '1' && $row['NOTHUMBPLAYER'] === '1');
        $SITE_DB->rows[$id]['y_fail'] = 1;
        $rows = $block->run($map + ['player_load' => 'invalid', 'thumbnail_layout' => 'above', 'nothumbplayer' => '0'])['CONTENT']->pieces;
        check247(array_column($rows, 'VIDEO_ID') === ['fixture2471','fixture2475']);
        check247($rows[0]['PLAYER_AUTO'] === '0' && $rows[0]['NOTHUMBPLAYER'] === '0');
    } finally {
        $SITE_DB->rows[$id] = $saved;
    }
});
function get_param_integer($key, $default) { return $GLOBALS['pages247'][$key] ?? $default; }
function get_self_url($evaluate, $post, $params) { return '/?page=test&' . http_build_query($params); }
test247('independent pages, sizes and explicit player modes', function () use ($SITE_DB, $block, $map) {
    $id = array_key_first($SITE_DB->rows);
    $saved = $SITE_DB->rows[$id];
    try {
        $feed = json_decode($saved['y_data'], true);
        $video = $feed['videos'][0];
        $feed['videos'] = [];
        foreach (range(1, 20) as $i) {
            $feed['videos'][] = ['id' => sprintf('fixture%04d', $i)] + $video;
        }
        $SITE_DB->rows[$id]['y_data'] = json_encode($feed);
        $params = ['max_videos' => '15', 'max_videos_per_page' => '5', 'player_load' => 'click', 'thumbnail_size' => 'medium'] + $map;
        $first = $block->run($params);
        $key = $first['PAGE_ANCHOR'];
        check247($key !== '' && $first['PREVIOUS_URL'] === '' && str_contains($first['NEXT_URL'], $key . '=2'));
        $GLOBALS['pages247'][$key] = 2;
        $middle = $block->run($params);
        $rows = $middle['CONTENT']->pieces;
        check247(count($rows) === 5 && $rows[0]['VIDEO_ID'] === 'fixture0006' && $rows[4]['VIDEO_ID'] === 'fixture0010');
        check247(array_sum(array_column($rows, 'SHOWPLAYER')) === 5 && $rows[4]['THUMB_NAME'] === 'mqdefault');
        check247($middle['PREVIOUS_URL'] !== '' && $middle['NEXT_URL'] !== '');
        $GLOBALS['pages247'][$key] = 999;
        $last = $block->run(['player_load' => 'auto'] + $params);
        check247($last['NEXT_URL'] === '' && $last['CONTENT']->pieces[4]['VIDEO_ID'] === 'fixture0015');
        check247(array_sum(array_column($last['CONTENT']->pieces, 'PLAYER_AUTO')) === 5);
        check247($block->run($params + ['pagination_id' => 'other'])['PREVIOUS_URL'] === '');
        foreach ([1, 11] as $start) {
            $part = $block->run(['start_video' => $start, 'max_videos' => 10, 'max_videos_per_page' => 10, 'show_player' => '0'] + $params);
            check247($part['PAGE_ANCHOR'] === '' && count($part['CONTENT']->pieces) === 10);
            check247($part['CONTENT']->pieces[0]['VIDEO_ID'] === sprintf('fixture%04d', $start));
            check247(array_sum(array_column($part['CONTENT']->pieces, 'SHOWPLAYER')) === 0);
        }
    } finally {
        $SITE_DB->rows[$id] = $saved;
        $GLOBALS['pages247'] = [];
    }
});
test247('description web links and shortened URLs', function () use ($SITE_DB, $block, $map) {
    $id = array_key_first($SITE_DB->rows);
    $saved = $SITE_DB->rows[$id];
    try {
        $feed = json_decode($saved['y_data'], true);
        $feed['videos'][0]['description'] = '<script> HolleywoodStudio.com (www.example.org) http://example.net/a_(b)?a=1&b=2. contact@example.com ftp://example.net Water.wav photo.JPG';
        $feed['videos'][1]['description'] = str_repeat('a', 224) . ' https://example.org/long-address-to-truncate';
        $SITE_DB->rows[$id]['y_data'] = json_encode($feed);
        $rows = $block->run($map + ['description_type' => 'short'])['CONTENT']->pieces;
        $html = $rows[0]['DESCRIPTION_HTML'];
        check247(substr_count($html, '<a href=') === 3 && str_starts_with($html, '&lt;script&gt;'));
        check247(str_contains($html, 'href="https://HolleywoodStudio.com"') && str_contains($html, 'www.example.org</a>)'));
        check247(str_contains($html, 'href="http://example.net/a_(b)?a=1&amp;b=2"') && str_contains($html, '</a>. contact@example.com'));
        check247(!str_contains($rows[1]['DESCRIPTION_HTML'], '<a ') && $rows[1]['DESCRIPTION_SHORTENED'] === '1');
    } finally {
        $SITE_DB->rows[$id] = $saved;
    }
});
test247('throttling and stale expiry', function () use ($SITE_DB, $cron, $block, $map) {
    $id = array_key_first($SITE_DB->rows);
    $SITE_DB->rows[$id]['y_due'] = time() - 1;
    $cron->fail = true;
    $cron->run();
    $cron->fail = false;
    check247($SITE_DB->rows[$id]['y_due'] >= time() + 3598);
    check247(count($block->run($map)['CONTENT']->pieces) === 3);
    $SITE_DB->rows[$id]['y_saved'] = time() - Youtube_channel_feed::MAX_AGE - 1;
    check247($block->run($map)['CHANNEL_ERROR'] === 'YOUTUBE_UNAVAILABLE');
});
test247('credential separation', function () use ($SITE_DB, $block, $map, $cron) {
    $block->run($map + ['api_key' => 'inline-fixture']);
    check247(count($SITE_DB->rows) === 2 && !str_contains(serialize($SITE_DB->rows), 'inline-fixture'));
    $cron->run();
    check247(count($cron->calls) === 11);
    $GLOBALS['options']['youtube_channel_block_api_key'] = 'rotated';
    check247($block->run($map)['CHANNEL_ERROR'] === 'YOUTUBE_PENDING');
});
foreach (['id=UCsample' => 'id','username=user' => 'forUsername','user' => 'forUsername','@abc' => 'forHandle','' => 'playlistId'] as $name => $type) {
    test247($type, function () use ($name, $type) { check247(Youtube_channel_feed::source(['name' => $name, 'playlist_id' => 'PL123'])[0] === $type); });
}
foreach (['PT0S'=>'00:00:00','PT1M'=>'00:01:00','PT25H1M2S'=>'25:01:02','P1D'=>'24:00:00','P2DT3H4S'=>'51:00:04','PT1H5S'=>'01:00:05','PT65M'=>'01:05:00','PT'=>null,'P1DT'=>null,'P1M'=>null] as $in => $out) {
    test247($in, function () use ($in, $out) { check247((Youtube_channel_feed::duration($in)[0] ?? null) === $out); });
}
file_put_contents($argv[2], json_encode($vectors, JSON_THROW_ON_ERROR));
echo json_encode(['php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'render_vectors'=>count($vectors)], JSON_PRETTY_PRINT) . "\n";
exit($failures ? 1 : 0);
