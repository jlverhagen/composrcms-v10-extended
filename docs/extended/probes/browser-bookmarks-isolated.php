<?php
/** CLI-only export compatibility checks using synthetic sitemap/URL/Tempcode adapters.
 * Includes the unchanged minimodule, including its exit(), then validates captured output.
 */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
$root = $argv[1] ?? dirname(__DIR__, 3);
$scenario = $argv[2] ?? 'nested';
$checks = 0;
function check($ok, $label) { global $checks; if (!$ok) { throw new RuntimeException($label); } $checks++; }
define('I_UNDERSTAND_SQL_INJECTION', 1); define('I_UNDERSTAND_XSS', 2); define('I_UNDERSTAND_PATH_INJECTION', 4); define('SITEMAP_GEN_CHECK_PERMS', 8);
function i_solemnly_declare($flags) { check($flags === 7, 'declaration flags'); }
function cms_version_number() { return 10.0; }
function get_param_integer($name, $default) { return $GLOBALS['scenario'] === 'debug' ? 1 : $default; }
function get_charset() { return 'utf-8'; }
function get_site_name() { return 'Fixture & <Site> "UTF-8 café"'; }
function escape_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function safe_ini_set($name, $value) { check($name === 'ocproducts.xss_detect' && $value === '0', 'existing XSS detector setting adapter'); }
function require_code($name) { check($name === 'sitemap', 'sitemap requested'); }
function get_page_zone(...$args) { check($args === array('admin_generate_bookmarks',false,'adminzone','minimodules'), 'navigation target'); return 'adminzone'; }
class BookmarkFixtureTempcode { private $text; public function __construct($text) { $this->text=$text; } public function evaluate() { return $this->text; } }
function make_string_tempcode($text) { return new BookmarkFixtureTempcode($text); }
function page_link_decode($link) { check($link === 'site:fixture#part', 'page-link decode adapter input'); return array('site',array('page'=>'fixture'),'part'); }
function _build_url($attributes,$zone,$a,$b,$c,$d,$hash) {
    check($attributes === array('page'=>'fixture') && $zone === 'site' && $a === null && $b === false && $c === false && $d === true && $hash === 'part', 'URL adapter arguments');
    return 'https://example.invalid/?page=fixture&x="quote"#part';
}
function node($title, $url=null, $children=null, $page_link=null) {
    $n=array('title'=>new BookmarkFixtureTempcode($title),'url'=>$url,'page_link'=>$page_link);
    if ($children !== null) { $n['children']=$children; } return $n;
}
function retrieve_sitemap_node(...$args) {
    check($args === array('',null,array('root','zone','page_grouping','page','comcode_page'),null,null,SITEMAP_GEN_CHECK_PERMS,'_SEARCH'), 'permission-filtered sitemap request');
    $leaf=node('Child & café', 'https://example.invalid/child?a=1&b=2');
    switch ($GLOBALS['scenario']) {
        case 'null-root': return null;
        case 'empty-root': return array();
        case 'empty-children': return array('children'=>array());
        case 'null-children': return array('children'=>null);
        case 'direct': return array('children'=>array($leaf));
        case 'page-link': return array('children'=>array(node('Page link',null,null,'site:fixture#part')));
        case 'folder': return array('children'=>array(node('Folder <Only>',null,array($leaf))));
        case 'nested': return array('children'=>array(node('Parent & link','https://example.invalid/parent',array(node('Folder <Only>',null,array($leaf))))));
        case 'no-link': return array('children'=>array(node('No link')));
        case 'debug': return array('children'=>array($leaf));
        default: throw new RuntimeException('Unknown scenario');
    }
}
require $root.'/sources_custom/hooks/systems/addon_registry/browser_bookmarks.php';
require $root.'/sources_custom/hooks/systems/page_groupings/browser_bookmarks.php';
$r = new Hook_addon_registry_browser_bookmarks();
check(count($r->get_file_list()) === 3, 'three payloads');
foreach ($r->get_file_list() as $path) { check(is_file($root.'/'.$path), 'payload exists'); }
check($r->get_version() === 10.0 && $r->get_chmod_array() === array(), 'registry defaults');
check($r->get_dependencies() === array('requires'=>array(),'recommends'=>array(),'conflicts_with'=>array()), 'dependencies');
foreach (array('get_category','get_author','get_licence','get_description','get_default_icon') as $method) { check(is_string($r->$method()) && $r->$method() !== '', 'text metadata'); }
$links=(new Hook_page_groupings_browser_bookmarks())->run();
check($links[0][2] === array('admin_generate_bookmarks',array(),'adminzone') && $links[0][3]->evaluate() === 'Generate bookmarks.html for browser', 'navigation metadata');
ob_start();
register_shutdown_function(function () {
    global $checks,$scenario;
    $html=ob_get_clean();
    check(strpos($html,'<!DOCTYPE NETSCAPE-Bookmark-file-1>') === 0, 'bookmark doctype');
    check(strpos($html,'Fixture &amp; &lt;Site&gt; &quot;UTF-8 café&quot;') !== false, 'escaped UTF-8 site name');
    check(strpos($html,'<META HTTP-EQUIV="Content-Type" CONTENT="text/html; charset=utf-8">') !== false, 'UTF-8 metadata');
    $hasChild=in_array($scenario,array('direct','folder','nested','debug'));
    check((strpos($html,'<A HREF="https://example.invalid/child?a=1&amp;b=2">Child &amp; café</A>') !== false) === $hasChild, 'leaf presence and escaping');
    if ($scenario === 'page-link') { check(strpos($html,'<A HREF="https://example.invalid/?page=fixture&amp;x=&quot;quote&quot;#part">Page link</A>') !== false, 'decoded URL escaping'); }
    if (in_array($scenario,array('folder','nested'))) { check(strpos($html,'<DT><H3>Folder &lt;Only&gt;</H3>') !== false, 'folder escaping'); }
    if ($scenario === 'nested') {
        check(strpos($html,'<A HREF="https://example.invalid/parent">Parent &amp; link</A>') !== false && strpos($html,'<H3>Parent &amp; link</H3>') !== false, 'parent link and folder');
        check(substr_count($html,'</DL><p>') === 2, 'recursive folder output');
    }
    if (in_array($scenario,array('null-root','empty-root','empty-children','null-children','no-link'))) { check(strpos($html,'<A HREF=') === false, 'empty export has no links'); }
    echo json_encode(array('php'=>PHP_VERSION,'scenario'=>$scenario,'checks'=>$checks,'output_sha256'=>hash('sha256',$html)),JSON_UNESCAPED_SLASHES)."\n";
});
require $root.'/adminzone/pages/minimodules_custom/admin_generate_bookmarks.php';
