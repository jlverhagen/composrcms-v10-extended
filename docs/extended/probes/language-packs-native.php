<?php
/** Actual Core language loader/parser/lookup with cache disabled and fixture runtime services. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1] ?? dirname(__DIR__, 3);
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
$checks = 0; $cases = 0;
function ck($v, $message) { global $checks; ++$checks; if (!$v) { throw new RuntimeException($message); } }
function cms_version_number() { return 10.0; }
function brand_name() { return 'Composr'; }
function get_file_base() { return $GLOBALS['root']; }
function get_custom_file_base() { return $GLOBALS['root']; }
function has_caching_for($type) { return false; }
function get_option($name) { ck($name === 'yeehaw', 'only spelling preference adapter'); return '0'; }
function filter_naughty($name) { ck(preg_match('#^[A-Za-z0-9_]+$#D', $name) === 1, 'language path'); return $name; }
function require_code($name) { ck($name === 'lang_compile', 'only compile dependency'); require_once $GLOBALS['root'] . '/sources/lang_compile.php'; }
function unixify_line_format($s) { return str_replace(array("\r\n", "\r"), "\n", $s); }
require $root . '/sources/lang.php';
require $root . '/sources/lang_compile.php';
require $root . '/sources/temporal.php';
date_default_timezone_set('UTC'); setlocale(LC_TIME, 'C');
require $root . '/sources/lang_filter_EN.php';
require $root . '/sources_custom/lang_filter_TA.php';
function reset_lang($lang) {
    foreach (array('LANGUAGE_STRINGS_CACHE', 'LANG_REQUESTED_LANG', 'LANG_LOADED_LANG', 'LANG_LOADED', 'LANGS_REQUESTED', 'PAGE_CACHE_LANG_LOADED', 'PAGE_CACHE_LANGS_REQUESTED', 'LANG_RUNTIME_PROCESSING') as $key) { $GLOBALS[$key] = array(); }
    foreach (array('RECORD_LANG_STRINGS', 'XSS_DETECT', 'PAGE_CACHE_LAZY_LOAD', 'SEMI_DEV_MODE', 'USER_LANG_LOOP') as $key) { $GLOBALS[$key] = false; }
    $GLOBALS['REQUIRE_LANG_LOOP'] = 0; $GLOBALS['SMART_CACHE'] = null; $GLOBALS['USER_LANG_CACHED'] = $lang;
    $GLOBALS['LANG_FILTER_OB'] = $lang === 'TA' ? new LangFilter_TA() : new LangFilter_EN();
}
function params($text) { preg_match_all('#\{([1-9][0-9]*)(?:\}|\|)#', $text, $matches); $out = array_values(array_unique($matches[1])); sort($out); return $out; }
$reports = array();
foreach (array('ES' => 131, 'TA' => 115) as $lang => $count) {
    $start_checks = $checks; $start_cases = $cases;
    reset_lang($lang);
    require $root . '/sources_custom/hooks/systems/addon_registry/language_' . $lang . '.php';
    $class = 'Hook_addon_registry_language_' . $lang; $r = new $class(); $files = $r->get_file_list();
    ck(count($files) === $count && count(array_unique($files)) === $count, 'registry count/uniqueness');
    ck($r->get_version() === 10.0 && $r->get_category() === 'Translations', 'registry version/category');
    ck($r->get_dependencies() === array('requires' => array(), 'recommends' => array(), 'conflicts_with' => array()), 'no dependencies');
    ck($r->get_chmod_array() === array() && $r->get_chmod_array(true) === array(), 'permissions');
    ck(count($r->get_applicable_tutorials()) === 2 && $r->get_copyright_attribution() === array(), 'tutorials/credits');
    foreach (array('get_author', 'get_licence', 'get_description', 'get_default_icon') as $method) { ck($r->$method() !== '', 'registry text'); }
    $report = array('files' => count($files), 'ini_files' => 0, 'entries' => 0, 'translated_nonempty_matching_keys' => 0, 'english_keys_in_corresponding_files' => 0, 'missing_keys' => array(), 'orphan_keys' => array(), 'parameter_mismatches' => array(), 'duplicate_keys' => array(), 'empty_values' => array(), 'identical_english_values' => 0, 'compile_filter_changes' => array());
    foreach ($files as $path) {
        ++$cases; ck(is_file($root . '/' . $path), 'declared payload exists');
        $contents = file_get_contents($root . '/' . $path);
        ck(preg_match('//u', $contents) === 1, 'valid UTF-8 payload: ' . $path);
        if (substr($path, -4) !== '.ini') { continue; }
        ++$report['ini_files']; $codename = basename($path, '.ini');
        $raw = get_lang_file_map($lang, $codename, false, false);
        require_lang($codename, $lang);
        $loaded = get_lang_file_map($lang, $codename, false, true);
        ck(is_array($loaded), 'actual parser output');
        // Same actual parser's memory-input and file-input branches must agree.
        $memory = array(); _get_lang_file_map($contents, $memory, 'strings', true, false, $lang);
        ck($memory === $raw, 'file/memory parser agreement');
        $english = get_lang_file_map('EN', $codename, false, false);
        $report['entries'] += count($raw); $report['english_keys_in_corresponding_files'] += count($english);
        foreach (array_diff(array_keys($english), array_keys($raw)) as $key) { $report['missing_keys'][] = $codename . ':' . $key; }
        preg_match_all('/^([^\r\n=\[;]+)=/m', $contents, $linekeys);
        foreach (array_count_values($linekeys[1]) as $key => $n) { if ($n > 1) { $report['duplicate_keys'][] = $codename . ':' . $key; } }
        foreach ($raw as $key => $value) {
            ++$cases; ck(is_string($loaded[$key]) && preg_match('//u', $loaded[$key]) === 1, 'compiled UTF-8 string');
            ck(do_lang($key, null, null, null, $lang) === $loaded[$key], 'actual loaded string lookup');
            // Exercise real parameter/plural substitution; numeric fixture parameters avoid locale-specific semantics claims.
            ck(is_string(do_lang($key, '1', '2', array('3', '4', '5', '6', '7', '8', '9'), $lang)), 'parameterized lookup');
            if ($value === '') { $report['empty_values'][] = $codename . ':' . $key; }
            if ($loaded[$key] !== $value) { $report['compile_filter_changes'][] = $codename . ':' . $key; }
            if (!array_key_exists($key, $english)) { $report['orphan_keys'][] = $codename . ':' . $key; continue; }
            if ($value !== '') { ++$report['translated_nonempty_matching_keys']; }
            if ($value === $english[$key]) { ++$report['identical_english_values']; }
            if (params($value) !== params($english[$key])) { $report['parameter_mismatches'][] = $codename . ':' . $key; }
        }
    }
    ++$cases; require_lang('global', $lang); ck(do_lang('charset', null, null, null, $lang) === 'utf-8', 'charset'); ck(do_lang('dir', null, null, null, $lang) === 'ltr', 'direction');
    foreach (array('EXTENDED_RELEASE_CHECK_UNAVAILABLE', 'EXTENDED_RUN_UPGRADER', 'EXTENDED_ADDON_UPLOAD_OR_CATALOGUE') as $key) {
        ++$cases; ck(do_lang($key, null, null, null, $lang) === do_lang($key, null, null, null, 'EN'), 'actual English fallback for new Extended key');
    }
    ++$cases; require_lang('version', 'EN');
    ck(do_lang('EXTENDED_RELEASE_AVAILABLE', '2026.12.1', 'https://fixture.invalid/release', null, $lang) === 'ComposrCMS Extended 2026.12.1 is available. <a href="https://fixture.invalid/release">View release and downloads</a>.', 'fallback parameters');
    if ($lang === 'TA') {
        foreach (array("font-family: 'Open Sans', 'Segoe UI', Tahoma, Verdana, Arial, Helvetica, sans-serif;", 'font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;') as $css) { ++$cases; ck($GLOBALS['LANG_FILTER_OB']->filter_css('global', $css) === 'font-family: Latha;', 'Tamil CSS override'); }
        ++$cases; ck($GLOBALS['LANG_FILTER_OB']->filter_css('custom', '.தமிழ் { color: red; font-family: Arial; }') === '.தமிழ் { color: red; font-family: Arial; }', 'unrelated Tamil CSS preserved');
    }
    $GLOBALS['LOCALE_FILTER_CACHE'] = null;
    ++$cases; ck(locale_filter('Monday January') === ($lang === 'TA' ? 'திங்கட்கிழமை ஜனவரி' : 'Monday January'), 'actual locale substitution');
    $global_map = get_lang_file_map($lang, 'global', false, true); $date_cases = 0;
    foreach ($global_map as $key => $format) {
        if (strpos($key, 'date_') !== 0 && strpos($key, 'calendar_date') !== 0) { continue; }
        foreach (array(1796126400, 1771070400) as $timestamp) {
            ++$cases; ++$date_cases; $rendered = cms_strftime($format, $timestamp);
            ck(is_string($rendered) && preg_match('//u', $rendered) === 1, 'native C-locale date format: ' . $key);
        }
    }
    $report['date_cases'] = $date_cases; $report['checks'] = $checks - $start_checks; $report['cases'] = $cases - $start_cases;
    $reports[$lang] = $report;
}
echo json_encode(array('php' => PHP_VERSION, 'checks' => $checks, 'cases' => $cases, 'diagnostics' => array(), 'packs' => $reports, 'limits' => 'Actual registry and Core require_lang/compile/parser/do_lang English fallback; actual Tamil filter and Core parents. Cache disabled, minimal filesystem/options/path/newline/dependency adapters, manually seeded runtime globals. Actual temporal date conversion under process-local C LC_TIME and UTC plus pack locale substitutions; no OS Spanish/Tamil locale availability claim. No complete CMS initialization/install/FPM/browser/Comcode-page/Tempcode/font availability/linguistic or security acceptance.'), JSON_UNESCAPED_UNICODE) . "\n";
