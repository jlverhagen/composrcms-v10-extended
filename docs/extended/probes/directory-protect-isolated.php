<?php
/** CLI-only direct-source request fixtures; no live rewrite or access changes. */
namespace W15DirectoryProtect;
if (PHP_SAPI !== 'cli') { exit(2); }
\error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { throw new \ErrorException($s, 0, $n, $f, $l); });
$root = $argv[1] ?? dirname(__DIR__, 3);
$checks = 0;
function check($ok, $label) { global $checks; if (!$ok) { throw new \RuntimeException($label); } ++$checks; }
function cms_version_number() { return 10.0; }
function get_param_string($key, $default, $unsafe) { return $GLOBALS['dp_file']; }
function get_custom_file_base() { return $GLOBALS['dp_fixture']; }
function get_custom_base_url() { return 'https://fixture.invalid'; }
function find_all_zones() { return array('', 'site'); }
function get_site_default_lang() { return 'EN'; }
function find_all_pages($zone, $type, $ext) { return $GLOBALS['dp_pages'][$zone][$type] ?? array(); }
function get_member() { return 999; }
function has_actual_page_access($member, $page, $zone) { $GLOBALS['dp_access_calls'][] = array($member, $page, $zone); return $page === 'allowed'; }
function log_hack_attack_and_exit($kind) { throw new \DomainException($kind); }
function do_lang_tempcode($kind) { return $kind; }
function warn_exit($kind) { throw new \DomainException($kind); }
function access_denied($kind) { throw new \DomainException($kind); }
function header($value) { $GLOBALS['dp_headers'][] = $value; }
function require_code($name) { check($name === 'mime_types', 'MIME helper request'); }
function get_file_extension($name) { return pathinfo($name, PATHINFO_EXTENSION); }
function get_mime_type($ext, $safe) { return 'application/octet-stream'; }
function escape_header($name, $quotes) { return $name; }
function cms_srv($key) { return $GLOBALS['dp_server'][$key] ?? ''; }
function safe_ini_set($key, $value) { check($key === 'zlib.output_compression' && $value === 'Off', 'compression branch'); }
function php_function_allowed($name) { return false; }
function error_reporting($level) { check($level === 0, 'legacy streaming suppression reached'); return E_ALL; }
function cms_ob_end_clean() { /* Keep the fixture capture buffer, not a live CMS buffer. */ }
function flush() { /* Do not flush fixture output to the terminal. */ }
$source = file_get_contents($root . '/data_custom/directory_protect.php');
$marker = "require(\$FILE_BASE . '/sources/global.php');";
check(substr_count($source, $marker) === 1, 'unique bootstrap boundary');
$body = substr($source, strpos($source, $marker) + strlen($marker));
eval('namespace W15DirectoryProtect; function serve_fixture() {' . $body . '}');
eval('namespace W15DirectoryProtect;' . substr(file_get_contents($root . '/sources_custom/hooks/systems/addon_registry/directory_protect.php'), 5));
$registry = new Hook_addon_registry_directory_protect();
$files = $registry->get_file_list();
check(count($files) === 2, 'two payloads');
foreach ($files as $file) { check(is_file($root . '/' . $file), 'payload exists'); }
check($registry->get_version() === 10.0, 'version');
check($registry->get_chmod_array() === array() && $registry->get_chmod_array(true) === array(), 'no chmod');
check($registry->get_dependencies() === array('requires'=>array(), 'recommends'=>array(), 'conflicts_with'=>array()), 'dependencies');
foreach (array('get_category','get_author','get_description','get_licence','get_default_icon') as $method) { check(is_string($registry->$method()) && $registry->$method() !== '', 'metadata'); }
check($registry->get_applicable_tutorials() === array() && $registry->get_copyright_attribution() === array(), 'empty metadata');
$fixture = sys_get_temp_dir() . '/w15-dp-' . bin2hex(random_bytes(6));
$GLOBALS['dp_fixture'] = $fixture;
mkdir($fixture);
$cleanup = array();
function write_fixture($path, $text) { global $cleanup; if (!is_dir(dirname($path))) { mkdir(dirname($path), 0700, true); } file_put_contents($path, $text); $cleanup[] = $path; }
$data = "0123456789fixture\x00\xff";
write_fixture($fixture . '/assets/clip.bin', $data);
$cases = 0;
try {
    foreach (array('comcode_custom/EN'=>'txt', 'html_custom/EN'=>'htm') as $scope=>$ext) {
        foreach (array('', 'site') as $zone) {
            foreach (array('"assets/clip.bin"', "'assets/clip.bin'", '"/assets/clip.bin"', "'/assets/clip.bin'", '"https://fixture.invalid/assets/clip.bin"', "'https://fixture.invalid/assets/clip.bin'") as $link) {
                $GLOBALS['dp_pages'] = array($zone=>array($scope=>array('denied'=>true, 'allowed'=>true)));
                $base = $fixture . ($zone === '' ? '' : '/' . $zone) . '/pages/' . $scope;
                write_fixture($base . '/denied.' . $ext, $link);
                write_fixture($base . '/allowed.' . $ext, $link);
                foreach (array(array('GET','',$data), array('HEAD','',''), array('GET','bytes=0-3','0123'), array('GET','bytes=4-','456789fixture' . "\x00\xff"), array('GET','invalid',$data)) as $request) {
                    $GLOBALS['dp_file'] = 'assets/clip.bin';
                    $GLOBALS['dp_headers'] = array(); $GLOBALS['dp_access_calls'] = array();
                    $GLOBALS['dp_server'] = array('REQUEST_METHOD'=>$request[0], 'HTTP_RANGE'=>$request[1]);
                    ob_start(); try { serve_fixture(); $output = ob_get_contents(); } finally { ob_end_clean(); }
                    check($output === $request[2], 'response bytes ' . $request[0] . '/' . $request[1]);
                    check(count($GLOBALS['dp_access_calls']) === 2, 'denied then allowed page');
                    check($GLOBALS['dp_access_calls'][1] === array(999,'allowed',$zone), 'permission arguments');
                    check(in_array('Cache-Control: private', $GLOBALS['dp_headers'], true), 'private caching');
                    check(in_array('Accept-Ranges: bytes', $GLOBALS['dp_headers'], true), 'range header');
                    if ($request[0] !== 'HEAD') { check(in_array('Content-Length: ' . strlen($output), $GLOBALS['dp_headers'], true), 'content length'); }
                    ++$cases;
                }
            }
        }
    }
    foreach (array(array('../blocked','PATH_HACK'),array('assets/a.PHP','TRY_TO_DOWNLOAD_SCRIPT'),array('missing.bin','MISSING_RESOURCE'),array('assets/clip.bin','PAGE_ACCESS')) as $guard) {
        $GLOBALS['dp_file'] = $guard[0]; $GLOBALS['dp_pages'] = array();
        ob_start(); try { try { serve_fixture(); throw new \RuntimeException('guard did not reject'); } catch (\DomainException $e) { check($e->getMessage() === $guard[1], 'guard kind'); } check(ob_get_contents() === '', 'no guarded output'); } finally { ob_end_clean(); }
        ++$cases;
    }
} finally {
    foreach (array_unique($cleanup) as $path) { unlink($path); }
    $dirs = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($fixture, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($dirs as $path) { if ($path->isDir()) { rmdir($path->getPathname()); } }
    rmdir($fixture);
}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'request_cases'=>$cases,'payload_files'=>2,'diagnostics'=>array(),'limits'=>'CLI extracted request body; named CMS, permission and header adapters; actual temporary filesystem and stream bytes; legacy error_reporting suppression replaced to keep strict diagnostics. Bootstrap, HTTP/FPM/Apache rewrite and real access enforcement not tested.'), JSON_UNESCAPED_SLASHES) . "\n";
