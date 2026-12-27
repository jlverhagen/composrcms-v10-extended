<?php
/** Actual addon source; HTTP/SQL/permission/sync services are named fixtures. Native FS is owned scratch only. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $scratch = $argv[2]; $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; try { $f(); } catch (Throwable $e) { $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
function cms_version_number() { return 10.0; }
function php_function_allowed($f) { ck($f === 'set_time_limit', 'only time limit permission checked'); return $GLOBALS['allow_time']; }
function db_get_first_id() { return 1; }
function get_custom_file_base() { return $GLOBALS['case_path']; }
function get_custom_base_url() { return 'https://local.example.invalid'; }
function find_script($s) { ck($s === 'external_url_proxy', 'proxy lookup'); return 'https://local.example.invalid/data/external_url_proxy.php'; }
function fix_permissions($p) { ck(is_file($p), 'saved file before permissions'); $GLOBALS['permissions'][] = $p; }
function sync_file($p) { ck(is_file($p), 'saved file before sync'); $GLOBALS['sync'][] = $p; }
function http_download_file($url, $limit = null, $error = true) {
    ck($error === false && ($limit === null || $limit === 0), 'HTTP API contract');
    $GLOBALS['http'][] = array($url, $limit);
    $GLOBALS['HTTP_FILENAME'] = $GLOBALS['head_filename'];
    return $limit === 0 ? $GLOBALS['head_data'] : $GLOBALS['download_data'];
}
class DatabaseFixture {
    public $rows = array(); public $queries = array(); public $writes = array();
    public function query_select($table, $select, $where, $extra, $max) {
        $this->queries[] = array($table, $select, $where, $extra, $max);
        ck($table === 'f_posts' && $select === array('id', 'p_post') && $max === 100, 'query projection/page');
        ck(is_array($where) && substr($extra, -12) === ' ORDER BY id', 'query where/order contract');
        ck(preg_match('/id>=(\d+)/', $extra, $m) === 1, 'start bound'); $start = (int)$m[1];
        $end = preg_match('/id<(\d+)/', $extra, $m) === 1 ? (int)$m[1] : PHP_INT_MAX;
        $rows = array(); foreach ($this->rows as $row) {
            if ($row['id'] < $start || $row['id'] >= $end) { continue; }
            foreach ($where as $k => $v) { if (($row[$k] ?? null) !== $v) { continue 2; } }
            $rows[] = array_intersect_key($row, array_flip($select)); if (count($rows) === $max) { break; }
        } return $rows;
    }
    public function query_update($table, $map, $where, $extra, $max) { $this->writes[] = array($table, $map, $where, $extra, $max); }
}
require $root . '/sources_custom/remote_content_grabber.php';
require $root . '/sources_custom/hooks/systems/addon_registry/remote_content_grabber.php';
class ExposedGrabber extends RemoteContentGrabber {
    public $messages = array();
    public function row($r) { $this->process_row($r); }
    public function options() { return $this->opts; }
    protected function log($s) { $this->messages[] = $s; }
}
function reset_fixture() {
    $GLOBALS['case_path'] = $GLOBALS['scratch'] . '/case-' . $GLOBALS['cases'];
    ck(mkdir($GLOBALS['case_path'], 0700, true), 'owned new fixture directory');
    $GLOBALS['FORUM_DB'] = new DatabaseFixture(); $GLOBALS['http'] = array(); $GLOBALS['permissions'] = array(); $GLOBALS['sync'] = array();
    $GLOBALS['head_data'] = ''; $GLOBALS['head_filename'] = 'header.png'; $GLOBALS['download_data'] = "fixture\0image"; $GLOBALS['allow_time'] = false;
}
function grabber($opts = array()) { return new ExposedGrabber($opts); }
function image($s) { return '[img]' . $s . '[/img]'; }
function row_data($content) { return array('id' => 7, 'p_post' => $content); }
function local_path($subdir = true, $name = 'a.png') { return get_custom_file_base() . '/uploads/website_specific' . ($subdir ? '/7' : '') . '/' . $name; }
function local_url($subdir = true, $name = 'a.png') { return get_custom_base_url() . '/uploads/website_specific' . ($subdir ? '/7' : '') . '/' . $name; }
tc('registry', function () use ($root) {
    $r = new Hook_addon_registry_remote_content_grabber(); ck(count($r->get_file_list()) === 2, 'two payloads');
    foreach ($r->get_file_list() as $f) { ck(is_file($root . '/' . $f), 'payload exists'); }
    ck($r->get_version() === 10.0 && $r->get_category() === 'Development', 'version/category');
    ck($r->get_dependencies() === array('requires' => array(), 'recommends' => array(), 'conflicts_with' => array()), 'dependencies');
    foreach (array('get_author', 'get_description', 'get_licence', 'get_default_icon') as $m) { ck(is_string($r->$m()) && $r->$m() !== '', 'metadata text'); }
    ck($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array() && $r->get_copyright_attribution() === array() && $r->get_applicable_tutorials() === array(), 'metadata arrays');
});
foreach (array(false, true) as $allow) { tc('constructor permission ' . (int)$allow, function () use ($allow) {
    reset_fixture(); $GLOBALS['allow_time'] = $allow; $g = grabber(); $o = $g->options();
    ck($o['testing_mode'] === true && $o['has_subdirs'] === true && $o['start_from_id'] === 1 && $o['end_before_id'] === null, 'defaults');
    ck($o['db'] === $GLOBALS['FORUM_DB'] && $o['url_modifier']('u') === 'u' && $o['filename_extractor']('http://example.com/a.png?x=1') === 'a.png', 'default callbacks/db');
    ck($GLOBALS['http'] === array() && $GLOBALS['FORUM_DB']->writes === array(), 'constructor no IO');
}); }
foreach (array(null, '', 'plain text', '0', '<img src="https://other.example.invalid/a.png">') as $content) {
    tc('no matching content ' . json_encode($content), function () use ($content) { reset_fixture(); $g = grabber(); $g->row(row_data($content)); ck($GLOBALS['http'] === array() && $GLOBALS['FORUM_DB']->writes === array() && $g->messages === array(), 'no-match no effects'); });
}
foreach (array('[img]URL[/img]', '[img thumb="1"]URL[/img]', '<img src="URL">', '<IMG class="x" SRC="URL">', "<img src='URL'>" ) as $form) {
    foreach (array(true, false) as $test) { foreach (array(true, false) as $sub) {
        tc('matching context ' . $form . ' ' . json_encode(array($test, $sub)), function () use ($form, $test, $sub) {
            reset_fixture(); $url = 'http://example.com/a.png'; $content = str_replace('URL', $url, $form); $g = grabber(array('testing_mode' => $test, 'has_subdirs' => $sub)); $g->row(row_data($content));
            if ($test) {
                ck($g->messages === array('Plan only - row 7, candidate URLs 1'), 'plan inventory');
                assert_plan_untouched();
                return;
            }
            ck(!$GLOBALS['http'] && !$GLOBALS['FORUM_DB']->writes && !is_file(local_path($sub)), 'no default network authority');
        });
    } }
}
// Live download cases now use real cURL and a disposable TLS fixture in remote-grabber-download.php.
foreach (array(null, array(), array('category' => 1)) as $where) { foreach (array(null, 104) as $end) {
    tc('pagination captured SQL ' . json_encode(array($where, $end)), function () use ($where, $end) {
        reset_fixture(); $db = $GLOBALS['FORUM_DB']; for ($i = 1; $i <= 105; ++$i) { $db->rows[] = array('id' => $i, 'p_post' => '', 'category' => 1); }
        $g = grabber(array('where' => $where, 'start_from_id' => 3, 'end_before_id' => $end)); $g->run();
        ck(count($db->queries) === 3, 'two populated pages/one empty');
        ck(strpos($db->queries[0][3], 'id>=3') !== false && strpos($db->queries[1][3], 'id>=103') !== false && strpos($db->queries[2][3], 'id>=' . ($end === null ? 106 : 104)) !== false, 'range progress');
        ck($db->queries[0][2] === ($where ?? array()), 'null/explicit predicates');
        ck((strpos($db->queries[0][3], 'WHERE 1=1') !== false) === empty($where), 'where prefix contract');
        ck(($end === null) === (strpos($db->queries[0][3], 'id<') === false), 'upper bound contract');
        ck($db->writes === array() && $GLOBALS['http'] === array(), 'plain rows no writes');
    });
} }
tc('opaque contexts and exact source matching', function () {
    reset_fixture();
    $url = 'http://example.com/test.png';
    $img = '<img src="' . $url . '">';
    $db = $GLOBALS['FORUM_DB'];
    $db->rows = array(row_data('<!--' . $img . '--><code>' . $img . '</code>[code]' . image($url) . '[/code]'
        . '<script>' . $img . '</script><style>' . $img . '</style><textarea>' . $img . '</textarea>'
        . '<img data-src="' . $url . '"><img src="' . $url . '" src="other"><img alt=\' src="' . $url . '"\'>'
        . '<img src="' . $url . '?other">[imgx]' . $url . '[/imgx]'));
    ck(grabber(array('url_patterns'=>array(preg_quote($url, '#'))))->run()['candidates'] === 0, 'no partial or opaque match');
    assert_plan_untouched();
});
tc('empty database', function () { reset_fixture(); grabber()->run(); ck(count($GLOBALS['FORUM_DB']->queries) === 1 && $GLOBALS['http'] === array(), 'one empty page'); });
foreach (array(array('probe'), array('probe', '5'), array('probe', '5', '8')) as $args) { tc('Photobucket sample ' . json_encode($args), function () use ($args) {
    reset_fixture(); $db = $GLOBALS['FORUM_DB']; $id = isset($args[1]) ? 5 : 1;
    $db->rows = array(array('id' => $id, 'p_post' => image('http://i.photobucket.com/album/sample.png?x=1')));
    $old = $_SERVER['argv']; $_SERVER['argv'] = $args; ob_start();
    try { grab_photobucket_content(); $log = ob_get_contents(); } finally { ob_end_clean(); $_SERVER['argv'] = $old; }
    assert_plan_untouched();
    ck(str_contains($log, 'Plan only - row ' . $id . ', candidate URLs 1'), 'sample plan');
    ck(strpos($db->queries[0][3], 'id>=' . $id) !== false, 'sample CLI start');
    ck((count($args) === 3) === (strpos($db->queries[0][3], 'id<8') !== false), 'sample CLI end');
}); }
tc('legacy provider direct and encoded proxy inventory', function () {
    reset_fixture();
    $direct = 'https://s1.photobucket.com/album/a.png';
    $proxy = find_script('external_url_proxy') . '?url=' . urlencode($direct);
    $other = 'http://example.com/photobucket.com/a.png';
    $GLOBALS['FORUM_DB']->rows = array(row_data(image($direct) . image($proxy) . image($other) . image('http://notphotobucket.com/a.png')));
    $old = $_SERVER['argv'];
    $_SERVER['argv'] = array('sample');
    ob_start();
    try { ck(grab_photobucket_content() === array('rows'=>1, 'candidates'=>2), 'only exact host and proxy'); }
    finally { ob_end_clean(); $_SERVER['argv'] = $old; }
    assert_plan_untouched();
});
function assert_plan_untouched() {
    ck($GLOBALS['http'] === array(), 'no HEAD or GET');
    ck($GLOBALS['permissions'] === array() && $GLOBALS['sync'] === array(), 'no permission or sync');
    ck($GLOBALS['FORUM_DB']->writes === array(), 'no SQL changes');
    ck(scandir(get_custom_file_base()) === array('.', '..'), 'no destination created');
}
foreach (array(null, 'custom') as $mode) {
    tc('read-only replay ' . $mode, function () use ($mode) {
        reset_fixture();
        $trap = function () { throw new RuntimeException('callback during plan'); };
        $db = $GLOBALS['FORUM_DB'];
        $url = 'http://example.com/a.png?private=123';
        $db->rows = array(row_data(image($url) . '<img src="' . $url . '">' . image('http://example.com/b.png')));
        $g = grabber(array('url_patterns' => array('^http://.*$', '^http://example\.com/.*$'), 'url_modifier' => $trap, 'filename_extractor' => $mode === null ? null : $trap));
        ck($g->run() === array('rows' => 1, 'candidates' => 2), 'unique per row');
        assert_plan_untouched();
        mkdir(dirname(local_path()), 0700, true);
        file_put_contents(local_path(), 'preserve');
        $before = stat(local_path());
        $log = $g->messages;
        $g->messages = array();
        ck($g->run() === array('rows' => 1, 'candidates' => 2), 'repeat inventory');
        clearstatcache();
        ck(stat(local_path()) === $before && file_get_contents(local_path()) === 'preserve', 'existing file preserved');
        ck(scandir(dirname(local_path())) === array('.', '..', 'a.png'), 'no sibling created');
        ck($g->messages === $log && !str_contains(implode('', $log), 'private'), 'stable private output');
        ck(!$db->writes && !$GLOBALS['http'] && !$GLOBALS['permissions'] && !$GLOBALS['sync'], 'repeat no effects');
    });
}
tc('invalid options fail before selecting', function () {
    reset_fixture();
    foreach (array(array('testing_mode'=>0), array('testing_mode'=>null), array('testing_mode'=>'false'), array('table'=>'two tables'), array('content_field'=>'id'), array('id_field'=>'a.b'), array('where'=>array('begin_num'=>'x')), array('start_from_id'=>-1), array('end_before_id'=>'5x'), array('start_from_id'=>4,'end_before_id'=>3)) as $opts) {
        try { grabber($opts)->run(); throw new RuntimeException('accepted invalid options'); } catch (InvalidArgumentException $e) {}
    }
    ck(!$GLOBALS['FORUM_DB']->queries, 'no invalid query');
    assert_plan_untouched();
});
tc('interruption and resume', function () {
    reset_fixture();
    $db = $GLOBALS['FORUM_DB'];
    $db->rows = array(row_data(image('http://example.com/a.png')), row_data(null));
    try { grabber()->run(); throw new RuntimeException('accepted duplicate ID'); } catch (UnexpectedValueException $e) {}
    assert_plan_untouched();
    $db->rows[1]['id'] = '8';
    ck(grabber(array('start_from_id'=>'8'))->run() === array('rows'=>1, 'candidates'=>0), 'resume');
    assert_plan_untouched();
});
echo json_encode(array('php' => PHP_VERSION, 'assertions' => $checks, 'cases' => $cases, 'failures' => $failures, 'limits' => 'Actual addon source, captured HTTP/DB/permission/sync services, native owned disposable files only. No real network/SQL/CMS/FPM/browser/provider/security, installed dry-run or migration acceptance. Live transport is covered separately; see #200.'), JSON_PRETTY_PRINT) . "\n";
exit(count($failures) === 0 ? 0 : 1);
