<?php
namespace W15Static;
/** Actual addon source in a fixture namespace. Native source-file metadata uses owned scratch only. */
if (PHP_SAPI !== 'cli') { exit(2); }
$GLOBALS['root'] = $argv[1]; $GLOBALS['scratch'] = $argv[2]; $GLOBALS['checks'] = 0; $GLOBALS['cases'] = 0; $GLOBALS['failures'] = array(); $GLOBALS['generated'] = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new \ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new \RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; $l = ob_get_level(); try { $f(); } catch (\Throwable $e) { while (ob_get_level() > $l) { ob_end_clean(); } $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
class StreamStop extends \Exception {} class WarnStop extends \Exception {}
class Tempcode { public $text; public function __construct($s = '') { $this->text = $s; } public function evaluate() { return $this->text; } public function evaluate_echo() { echo $this->text; } }
function load_source($path, $entry = false) {
    $code = ''; foreach (token_get_all(file_get_contents($path)) as $t) {
        if (is_array($t) && $t[0] === T_OPEN_TAG) { continue; }
        if ($entry && is_array($t) && $t[0] === T_EXIT) { $code .= 'throw new StreamStop'; } else { $code .= is_array($t) ? $t[1] : $t; }
    }
    eval('namespace ' . __NAMESPACE__ . ';' . $code);
}

if (file_exists($argv[2]) || is_link($argv[2]) || !mkdir($argv[2], 0700, true)) {
    throw new \RuntimeException('Use a fresh private scratch directory');
}
define('I_UNDERSTAND_SQL_INJECTION', 1);
define('I_UNDERSTAND_XSS', 2);
define('I_UNDERSTAND_PATH_INJECTION', 4);
class ForumFixture {
    public function get_guest_id() { return 0; }
    public function is_super_admin($id) { return $id === 7 || $id === 9; }
}
class DatabaseFixture {
    public $tokens = array();
    public function query_select($table, $fields, $where, $extra, $limit) {
        ck($table === 'zones' && $limit === 2, 'only zone lookup');
        return array(array('zone_require_session' => (int)($GLOBALS['deny'] === 'session')));
    }
    public function query_insert($table, $row) {
        ck($table === 'post_tokens' && !isset($this->tokens[$row['token']]), 'only fresh approval');
        $this->tokens[$row['token']] = $row;
    }
    public function query_update($table, $update, $where, $extra, $limit, $start, $affected) {
        ck($table === 'post_tokens' && $affected && $limit === 1 && $update === array('usage_tally' => 1), 'atomic claim');
        if (($this->tokens[$where['token']] ?? null) !== $where) { return 0; }
        $this->tokens[$where['token']]['usage_tally'] = 1;
        return 1;
    }
}
function cms_version_number() { return 10.0; }
function i_solemnly_declare($x) { ck($x === 7, 'declaration'); }
function get_member() { return $GLOBALS['member']; }
function get_session_id() { return $_COOKIE['fixture'] ?? ''; }
function get_session_cookie() { return 'fixture'; }
function get_ip_address() { return '192.0.2.1'; }
function get_page_zone(...$args) { return 'adminzone'; }
function get_screen_title($s, $translate) { return new Tempcode($s); }
function make_string_tempcode($s) { return new Tempcode($s); }
function escape_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function warn_exit($s) { throw new WarnStop($s); }
function access_denied() { throw new WarnStop('denied'); }
function get_param_integer($k, $d = 0) { return $_GET[$k] ?? $d; }
function get_param_string($k, $d = '') { return $_GET[$k] ?? $d; }
function post_param_string($k, $d = '') { return $_POST[$k] ?? $d; }
function post_param_integer($k, $d = 0) { return intval($_POST[$k] ?? $d); }
function require_code($s) { ck(in_array($s, array('static_export','csrf_filter','tar'), true), 'only reviewed dependencies'); }
function get_option($key) { return $GLOBALS['options'][$key] ?? '0'; }
function get_site_default_lang() { return 'EN'; }
function in_safe_mode() { return false; }
function find_all_hooks($type, $hook) { return $GLOBALS['deny'] === 'hook' ? array('custom') : array(); }
function csrf_filter_active() { return $GLOBALS['deny'] !== 'csrf'; }
function generate_csrf_token() { return 'fixture-token'; }
function check_csrf_token($token) { if ($token !== generate_csrf_token()) { throw new \RuntimeException('csrf'); } }
function get_file_base() { return $GLOBALS['scratch']; }
function get_custom_file_base() { return $GLOBALS['scratch']; }
function has_zone_access($guest, $zone) { ck($guest === 0, 'guest zone'); return $GLOBALS['deny'] !== 'zone'; }
function has_page_access($guest, $page, $zone, $now) { ck($guest === 0 && $now, 'guest page'); return $GLOBALS['deny'] !== 'page'; }
function __request_page($page, $zone, $type, $lang) {
    $path = ($zone === '' ? '' : $zone . '/') . 'pages/html_custom/EN/' . $page . '.htm';
    return array($GLOBALS['deny'] === 'module' ? 'MODULES' : 'HTML_CUSTOM', $zone, $page, $GLOBALS['deny'] === 'fallback' ? 'FR' : $lang, $path);
}
function cms_ob_end_clean() {}
function get_base_url($https, $zone) { return 'https://fixture.invalid/' . $zone; }
function http_response_code($code) { $GLOBALS['response_code'] = $code; }
function headers_sent() { return false; }
function header($s) { $GLOBALS['headers'][] = $s; }
function run_entry() {
    ob_start();
    try { load_source($GLOBALS['root'] . '/adminzone/pages/minimodules_custom/static_export.php', true); }
    catch (StreamStop $e) {}
    finally { $out = ob_get_clean(); }
    return $out;
}
function refused($fn) {
    try { $fn(); } catch (\RuntimeException | WarnStop $e) { return; }
    throw new \LogicException('required refusal missing');
}
function reset_fixture() {
    $_POST = $_FILES = $_GET = array();
    $_COOKIE = array('fixture' => 'private-session');
    $_SERVER['REQUEST_METHOD'] = 'GET';
    unset($_SERVER['HTTP_RANGE']);
    $GLOBALS['response_code'] = 200;
    $GLOBALS['options'] = array('url_scheme' => '<unsafe>');
    $GLOBALS['member'] = 7;
    $GLOBALS['deny'] = '';
    $GLOBALS['headers'] = $GLOBALS['PAGE_ACCESS_CACHE_MATCH_KEYS'] = array();
    $GLOBALS['SITE_DB'] = new DatabaseFixture();
    $GLOBALS['FORUM_DRIVER'] = new ForumFixture();
}
load_source($argv[1] . '/sources/tar.php');
load_source($argv[1] . '/sources_custom/static_export.php');
load_source($argv[1] . '/sources_custom/hooks/systems/addon_registry/static_export.php');
load_source($argv[1] . '/sources_custom/hooks/systems/page_groupings/static_export.php');
mkdir($argv[2] . '/sources');
touch($argv[2] . '/sources/global.php');
mkdir($argv[2] . '/pages/html_custom/EN', 0700, true);
mkdir($argv[2] . '/site/pages/html_custom/EN', 0700, true);
mkdir($argv[2] . '/themes/default/images', 0700, true);
$asset = 'themes/default/images/banner.png';
$first = $argv[2] . '/pages/html_custom/EN/welcome.htm';
$second = $argv[2] . '/site/pages/html_custom/EN/news.htm';
$body = '<p>Résumé <a href="/site/news.htm">News</a></p><img src="/themes/default/images/banner.png" alt="Snow &amp; ice">';
file_put_contents($first, $body);
file_put_contents($second, '<h1>Public news</h1>');
file_put_contents($argv[2] . '/' . $asset, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=') . 'unwanted-metadata');
function prepare_approval() {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = array('static_action' => 'verify', 'csrf_token' => generate_csrf_token(), 'selected_pages' => ':welcome,site:news', 'selected_assets' => $GLOBALS['asset']);
    $confirmation = static_export_submit();
    ck(count($confirmation['manifest']) === 3 && !isset($confirmation['files']), 'three reviewed files only');
    $_POST['static_action'] = 'download';
    $_POST['issued'] = $confirmation['issued'];
    $_POST['approval'] = $confirmation['nonce'];
    $_POST['approve_static'] = 'yes';
}
tc('registry and authorization', function () {
    reset_fixture();
    $r = new Hook_addon_registry_static_export();
    ck(count($r->get_file_list()) === 4 && $r->get_dependencies()['requires'] === array(), 'no mailer dependency');
    ck(count((new Hook_page_groupings_static_export())->run()) === 1, 'one entry');
    foreach (array(0, 8) as $member) {
        $GLOBALS['member'] = $member;
        ck((new Hook_page_groupings_static_export())->run() === array(), 'hidden menu');
        refused(function () { run_entry(); });
    }
});
foreach (array(0, 1) as $dir) {
    foreach (array('0', '1') as $closed) {
        tc('read-only legacy URL ' . $dir . $closed, function () use ($dir, $closed) {
            reset_fixture();
            $_GET = array('dir' => $dir, 'do__headers' => 1, 'save__mailer' => 1, 'save__uploads' => 1, 'confirm' => 1,
                'review_pages' => ':welcome,site:news', 'review_assets' => $GLOBALS['asset']);
            $GLOBALS['options']['site_closed'] = $closed;
            $before = $GLOBALS['options'];
            $out = run_entry();
            ck($out === run_entry() && strpos($out, '&lt;unsafe&gt;') !== false && strpos($out, 'Proposed pages (2)') !== false, 'escaped repeat review');
            ck($before === $GLOBALS['options'] && get_member() === 7 && empty($GLOBALS['SITE_DB']->tokens) && empty($GLOBALS['headers']), 'inert');
        });
    }
}
foreach (array('adminzone:start', 'cms:news', ':login', ':static_export', ':start,:start', ':start,', ':start?x=1', '<tag>', str_repeat('a', 160) . ':b', str_repeat(':a,', 20) . ':b') as $invalid) {
    tc('invalid page ' . $invalid, function () use ($invalid) {
        $plan = static_export_review_selection($invalid, 'themes/default/images/logo.png');
        ck($plan['error'] !== '' && !$plan['pages'] && !$plan['assets'], 'no partial selection');
    });
}
foreach (array('uploads/a.png', 'themes/default/images/../a.png', 'themes/default/images/a.php', 'themes/default/images/a.svg', 'https://fixture.invalid/a.png', 'themes/t/images/A.png,themes/t/images/a.png', str_repeat('a', 1025)) as $i => $invalid) {
    tc('invalid image ' . $i, function () use ($invalid) {
        $plan = static_export_review_selection(':start', $invalid);
        ck($plan['error'] !== '' && !$plan['pages'] && !$plan['assets'], 'no partial selection');
    });
}

foreach (array('zone','page','session','hook','module','fallback','csrf','closed','permission_rule','method','member','account','cookie','approval','tamper','expired','csrf_token','selection','upload','source','moved') as $case) {
    tc('reject ' . $case, function () use ($case) {
        reset_fixture();
        prepare_approval();
        $GLOBALS['deny'] = $case;
        switch ($case) {
            case 'closed': $GLOBALS['options']['site_closed'] = '1'; break;
            case 'permission_rule': $GLOBALS['PAGE_ACCESS_CACHE_MATCH_KEYS'][0][':welcome'] = array('rule' => false); break;
            case 'method': $_SERVER['REQUEST_METHOD'] = 'GET'; break;
            case 'member': $GLOBALS['member'] = 8; break;
            case 'account': $GLOBALS['member'] = 9; break;
            case 'cookie': $_COOKIE['fixture'] = 'other'; break;
            case 'approval': unset($_POST['approve_static']); break;
            case 'tamper': $_POST['approval'] = str_repeat('a', 64); break;
            case 'expired': $_POST['issued'] -= 301; break;
            case 'csrf_token': $_POST['csrf_token'] = 'wrong'; break;
            case 'selection': $_POST['selected_pages'] = 'site:news,:welcome'; break;
            case 'upload': $_FILES['file'] = array(); break;
            case 'source': file_put_contents($GLOBALS['first'], $GLOBALS['body'] . 'edited'); break;
            case 'moved': rename($GLOBALS['second'], $GLOBALS['second'] . '.old'); break;
        }
        try {
            refused(function () { static_export_submit(); });
            ck(empty($GLOBALS['headers']) && current($GLOBALS['SITE_DB']->tokens)['usage_tally'] === 0, 'no archive or claim on refusal');
        } finally {
            if ($case === 'source') { file_put_contents($GLOBALS['first'], $GLOBALS['body']); }
            if ($case === 'moved') { rename($GLOBALS['second'] . '.old', $GLOBALS['second']); }
        }
    });
}
foreach (array('<form></form>', '<script></script>', '<p onclick="x">text</p>', '<img src="/uploads/a.png" alt="">', '<a href="/private.htm">Private</a>', '<p>', '{CONTENT}', '<!-- private -->', '<?php', str_repeat('x', 65537)) as $i => $unsafe) {
    tc('unsupported markup ' . $i, function () use ($unsafe) {
        reset_fixture();
        file_put_contents($GLOBALS['first'], $unsafe);
        try {
            refused(function () { prepare_approval(); });
            ck(empty($GLOBALS['SITE_DB']->tokens), 'no approval');
        } finally {
            file_put_contents($GLOBALS['first'], $GLOBALS['body']);
        }
    });
}
tc('filesystem and scope', function () {
    reset_fixture();
    $dir = $GLOBALS['scratch'];
    symlink($GLOBALS['second'], $dir . '/link.htm');
    refused(function () { static_export_read('link.htm', 65536); });
    symlink($dir . '/pages', $dir . '/alias');
    refused(function () { static_export_read('alias/html_custom/EN/welcome.htm', 65536); });
    refused(function () { static_export_archive(array('../x.php' => 'x')); });
    refused(function () { static_export_snapshot(static_export_review_selection('site:news', $GLOBALS['asset'])); });
    refused(function () { static_export_snapshot(static_export_review_selection(':welcome', '')); });
    refused(function () { static_export_raster('invalid', 'png'); });
});
foreach (array('GET', 'HEAD', 'range', 'wrong route') as $case) {
    tc('interrupted download ' . $case, function () use ($case) {
        reset_fixture();
        if ($case !== 'wrong route') {
            $_GET['export_download'] = '1';
        }
        if ($case === 'range' || $case === 'wrong route') {
            prepare_approval();
            if ($case === 'range') {
                $_SERVER['HTTP_RANGE'] = 'bytes=512-';
            }
        } else {
            $_SERVER['REQUEST_METHOD'] = $case;
        }
        ck(run_entry() === '' && $GLOBALS['response_code'] === 410, 'no HTML or TAR on retry');
        ck(in_array('Content-Length: 0', $GLOBALS['headers'], true), 'empty retry response');
        ck(in_array('Cache-Control: private, no-store', $GLOBALS['headers'], true), 'not cacheable');
        foreach ($GLOBALS['SITE_DB']->tokens as $token) {
            ck($token['usage_tally'] === 0, 'invalid route does not claim ticket');
        }
    });
}
tc('UI approval and download', function () {
    reset_fixture();
    prepare_approval();
    $_POST['static_action'] = 'verify';
    $html = run_entry();
    ck(strpos($html, 'approve_static') !== false && strpos($html, 'page-1.htm') !== false, 'confirmation only');
    foreach (array('approval', 'issued') as $field) {
        ck(preg_match('#name="' . $field . '" value="([^"]+)"#', $html, $m) === 1, 'confirmation field');
        $_POST[$field] = $m[1];
    }
    $_POST['static_action'] = 'download';
    ck(strpos($html, 'action="https://fixture.invalid/adminzone/index.php?page=static_export&amp;export_download=1"') !== false, 'dedicated download route');
    $_GET['export_download'] = '1';
    $tar = run_entry();
    ck(in_array('Accept-Ranges: none', $GLOBALS['headers'], true), 'no resume');
    ck(in_array('Content-Type: application/x-tar', $GLOBALS['headers'], true), 'tar response');
    ck(strpos($tar, 'href="page-2.htm"') !== false && strpos($tar, 'src="image-1.png"') !== false, 'local links');
    ck(strpos($tar, 'unwanted-metadata') === false && strpos($tar, 'mailer.php') === false, 'no metadata or mailer');
    refused(function () { static_export_submit(); });
    ck(get_member() === 7 && get_session_id() === 'private-session', 'identity unchanged');
    file_put_contents($GLOBALS['scratch'] . '/verified.tar', $tar);
});
echo json_encode(array('php' => PHP_VERSION, 'assertions' => $GLOBALS['checks'], 'cases' => $GLOBALS['cases'], 'failures' => $GLOBALS['failures'],
    'confirmed_tar' => true, 'generated_mailer_files' => array(),
    'limits' => 'Real Core TAR writer and owned files. Synthetic permission, route, CSRF, session, approval storage and response services. No live CMS or mail.'), JSON_PRETTY_PRINT) . "\n";
exit(count($GLOBALS['failures']) ? 1 : 0);
