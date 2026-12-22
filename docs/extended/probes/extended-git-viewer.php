<?php
// CLI smoke test of packaged files with an isolated CMS boundary.
if (PHP_SAPI !== 'cli') {
    exit;
}
error_reporting(E_ALL);
set_error_handler(function ($level, $message) {
    if (error_reporting() & $level) {
        throw new RuntimeException($message);
    }
});
function verify_viewer($ok, $name) {
    if (!$ok) {
        throw new RuntimeException($name);
    }
}
function get_member() { return $GLOBALS['member']; }
function get_file_base() { return $GLOBALS['root']; }
function make_string_tempcode($text) { return $text; }
function get_screen_title($text, $translate) { return new class { public function evaluate_echo() {} }; }
function i_solemnly_declare($flags) {}
function access_denied($type) { throw new DomainException('Denied'); }
function require_code($name) { require_once get_file_base() . '/sources_custom/' . $name . '.php'; }
const I_UNDERSTAND_SQL_INJECTION = 1, I_UNDERSTAND_XSS = 2, I_UNDERSTAND_PATH_INJECTION = 4;
$FORUM_DRIVER = new class {
    public function is_super_admin($id) { return $id === 3; }
};
$root = realpath($argv[1]);
require $root . '/sources_custom/hooks/systems/addon_registry/extended_git_viewer.php';
require $root . '/sources_custom/hooks/systems/page_groupings/extended_git_viewer.php';
$files = (new Hook_addon_registry_extended_git_viewer())->get_file_list();
verify_viewer(count($files) === 4, 'inventory');
foreach ($files as $file) {
    verify_viewer(is_file($root . '/' . $file), $file);
}
$page = $root . '/adminzone/pages/minimodules_custom/admin_extended_git_viewer.php';
$menu = new Hook_page_groupings_extended_git_viewer();
foreach ([1, 2] as $member) {
    verify_viewer(!$menu->run(), 'hidden menu');
    try {
        include $page;
        throw new RuntimeException('unexpected access');
    } catch (DomainException $e) {
        verify_viewer(!function_exists('extended_git_viewer_read'), 'deny before loading');
    }
}
$member = 3;
verify_viewer($menu->run()[0][2][0] === 'admin_extended_git_viewer', 'menu');
ob_start();
include $page;
verify_viewer(str_contains(ob_get_clean(), 'No snapshot configured'), 'archive');
$path = tempnam(sys_get_temp_dir(), 'v155');
$SITE_INFO['extended_git_snapshot'] = $path;
$clean = ['changes'=>[], 'total'=>0, 'hidden'=>0, 'branch'=>'(detached)', 'commit'=>'abcdef'];
$dirty = ['branch'=>'audit/foo-bar', 'upstream'=>'other/topic', 'ahead'=>2, 'behind'=>1,
    'changes'=>[['state'=>'M.', 'path'=>'café <tag>', 'patches'=>[['Staged', '</pre>&']]]],
    'total'=>2, 'hidden'=>1] + $clean;
file_put_contents($path, json_encode(['version'=>1, 'captured'=>time()-86401, 'repos'=>['Core'=>$dirty,'Hub'=>$clean]]));
ob_start();
include $page;
$html = ob_get_clean();
foreach (['Stale snapshot', 'café &lt;tag&gt;', '&lt;/pre&gt;&amp;', 'audit/foo-bar', 'Diverged',
    '2 ahead, 1 behind', '1 redacted', 'Clean', '(detached)', 'No upstream', 'Staged diff'] as $expected) {
    verify_viewer(str_contains($html, $expected), $expected);
}
verify_viewer(!str_contains($html, '<tag>'), 'escape');
symlink($path, $path . '.link');
foreach ([$path . '.link', $page, 'relative', 'https://example.invalid', $path . '.missing'] as $bad) {
    verify_viewer(is_string(extended_git_viewer_read($bad, $root)), 'invalid path');
}
unlink($path . '.link');
foreach (['{', '{}', str_repeat('a', 2097153)] as $bad) {
    file_put_contents($path, $bad);
    verify_viewer(is_string(extended_git_viewer_read($path, $root)), 'invalid input');
}
unlink($path);
if (isset($argv[2])) {
    $real = extended_git_viewer_read($argv[2], $root);
    verify_viewer(is_array($real) && isset($real['repos']['Core']['branch']), 'collector input');
    verify_viewer(str_contains(extended_git_viewer_render($real), 'Working tree diff'), 'collector diff');
}
echo PHP_VERSION . " viewer probe passed\n";
