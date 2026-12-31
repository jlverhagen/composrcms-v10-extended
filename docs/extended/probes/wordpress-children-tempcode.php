<?php
/** Native Core Tempcode/compiler/symbols for child-page template; synthetic rendered child bodies, no page loader/browser. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; $level = ob_get_level(); try { $f(); } catch (Throwable $e) { while (ob_get_level() > $level) { ob_end_clean(); } $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
function cms_version_number() { return 10.0; }
function get_option($s) { return $s === 'output_streaming' ? '0' : '1'; }
function get_param_integer($s, $default = 0) { return $default; }
function get_param_string($s, $default = '') { return $default; }
function get_value($s) { return null; }
function require_code($s) { ck(in_array($s, array('symbols', 'symbols2', 'lang', 'urls', 'urls2'), true), 'only named compiler environment service ' . $s); }
function addon_installed($s) { ck($s === 'ssl', 'compiler SSL capability'); return true; }
function user_lang() { return $GLOBALS['fixture_lang']; }
function fallback_lang() { return 'EN'; }
function get_charset() { return 'UTF-8'; }
function get_file_base() { return $GLOBALS['root']; }
function cms_preg_replace_safe($pattern, $replace, $subject) { $ret = preg_replace($pattern, $replace, $subject); if ($ret === null) { throw new RuntimeException('fixture PCRE failed'); } return $ret; }
function _local_ctype_hack($enter) {} // No locale mutation; only ASCII locale codes/charset are lowercased.
function do_lang($name, $a = null, $b = null, $c = null, $lang = null, $error = true) { ck(in_array($name,array('dir','PAGES','VIEW'),true), 'named language lookup: '.$name); return $name==='dir'?'ltr':$name; }
function running_script($name) { return false; }
function find_all_hooks($a, $b) { ck($a === 'systems' && $b === 'symbols', 'symbol hook discovery service'); return array(); }
function attach_message(...$args) { throw new RuntimeException('unexpected compiler message'); }
function fatal_exit($s) { throw new RuntimeException($s); }
function critical_error(...$args) { throw new RuntimeException('critical template error'); }
function warn_exit($s) { throw new RuntimeException('template warning'); }
function load_core_function($path, $name) {
    $tokens = token_get_all(file_get_contents($path)); $n = count($tokens);
    for ($i = 0; $i < $n; ++$i) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) { continue; }
        $j = $i + 1; while (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) { ++$j; }
        if (!is_array($tokens[$j]) || $tokens[$j][1] !== $name) { continue; }
        $code = ''; $depth = 0; $opened = false;
        for ($j = $i; $j < $n; ++$j) {
            $t = $tokens[$j]; $code .= is_array($t) ? $t[1] : $t;
            if ($t === '{') { ++$depth; $opened = true; }
            if ($t === '}') { --$depth; if ($opened && $depth === 0) { eval($code); return; } }
        }
    } throw new RuntimeException('Missing actual Core helper ' . $name);
}
$XSS_DETECT = false; $DEV_MODE = false; $SMART_CACHE = null; $ESCAPE_HTML_OUTPUT = array(); $KNOWN_TRUE_HTML = array();
$fixture_lang = 'EN';
// Initialize all three escaping replacement tables from the actual Core initializer statements.
foreach (array('PHP_REP_FROM', 'PHP_REP_TO', 'PHP_REP_TO_TWICE') as $table) {
    ck(preg_match('/^    \$' . $table . ' = .*;$/m', file_get_contents($root . '/sources/global3.php'), $match) === 1, 'Core escaping table ' . $table);
    eval($match[0]);
}
load_core_function($root . '/sources/global3.php', 'php_addslashes');
load_core_function($root . '/sources/global3.php', 'cms_mb_strtolower');
require $root . '/sources/tempcode.php';
require $root . '/sources/symbols.php';
require $root . '/sources/symbols2.php';
require $root . '/sources/tempcode_compiler.php';
init__symbols(); init__tempcode(); init__tempcode_compiler();


$GLOBALS['SUPPRESS_ERROR_DEATH']=false;
foreach(array('escape_html','strip_html','cms_mb_strlen','cms_mb_substr')as$name){load_core_function($root.'/sources/global3.php',$name);}
function set_execution_context(...$args){return array(array(),'site','index');}
function request_page($page,$arg=false,$zone='site',...$rest){$GLOBALS['fixture_page_requests'][]=array($page,$zone);return make_string_tempcode($GLOBALS['fixture_pages'][$zone.':'.$page]??'');}
function page_link_decode($link){$parts=explode(':',$link,2);return array($parts[0],array('page'=>$parts[1]),'');}
function _build_url($map,$zone,...$a){return 'https://fixture.invalid/'.rawurlencode($zone).'/'.rawurlencode($map['page']);}
require $root.'/sources_custom/hooks/systems/addon_registry/wordpress_style_page_children.php';
$template=file_get_contents($root.'/themes/default/templates_custom/BLOCK_MAIN_COMCODE_PAGE_CHILDREN.tpl');
function get_base_url() { return 'https://fixture.invalid/cms'; }
require $root . '/sources_custom/wordpress_style_page_children.php';
function render_children($children)
{
    $GLOBALS['RECORD_TEMPLATES_TREE'] = false;
    $c = template_to_tempcode($GLOBALS['template'], 0, false, 'W15_WORDPRESS_CHILDREN', 'default', 'EN');
    $params = ['CHILDREN' => $children, 'THE_PAGE' => 'parent', 'THE_ZONE' => 'site'];
    return $c->bind($params, 'W15_WORDPRESS_CHILDREN')->evaluate('EN');
}
function row($page, $html, $title = 'Fixture title', $zone = 'site')
{
    return WordPress_child_preview::extract($html) + ['PAGE'=>$page,'ZONE'=>$zone,'TITLE'=>$title,'ORDER'=>0];
}
$TEMPCODE_SETGET = ['done_includes'=>'unrelated'];
$local = 'themes/default/images/EN/logo/standalone_logo.png';
tc('registry', function () use ($root) {
    $r = new Hook_addon_registry_wordpress_style_page_children();
    ck(count($r->get_file_list()) === 3, 'three payloads');
    foreach ($r->get_file_list() as $p) {
        ck(is_file($root . '/' . $p), 'exists');
    }
    ck($r->get_category() === 'Graphical', 'category');
});
tc('empty children', function () {
    ck(trim(render_children([])) === '', 'no children');
});
foreach ([
    ['<H1>Heading</H1><p>Body</p>', 'Body'],
    ['<figure><p>nested caption</p></figure>after', 'after'],
    ['<DIV class="staff_actions other"><div>inner</div>outer</DIV><p>Keep</p>', 'Keep'],
    ['Comments about our town<div id="comments_wrapper"><h2>Comentarios</h2>omit</div> remain.', 'Comments about our town remain.'],
    ['<p>One <strong>two</strong></p><p>Three<br>four</p>', 'One two Three four'],
    ['<script>omit</script><style>omit</style><p hidden>omit</p><p>Visible</p>', 'Visible'],
    ['<p>Tom &amp; Jerry &lt;3</p>', 'Tom & Jerry <3'],
    [str_repeat('雪', 400), str_repeat('雪', 400)],
    ['<p>' . str_repeat('雪', 401) . '</p>', str_repeat('雪', 399) . '…'],
    [str_repeat('x', 1048577), ''],
] as $i => [$html,$expected]) {
    tc('plain excerpt ' . $i, function () use ($html,$expected) {
        ck(row('child', $html)['EXCERPT'] === $expected, 'plain text and length');
    });
}
foreach ([$local, '/cms/' . $local, get_base_url() . '/' . $local] as $src) {
    tc('local image ' . $src, function () use ($src, $local) {
        $child = row('child', "<img src='https://example.invalid/remote.jpg'><IMG height='40' class='original' src='$src'><img src='$src'><p>Body &amp; friends</p>", 'A & <B>');
        $out = render_children([$child]);
        ck($child['THUMBNAIL'] === get_base_url() . '/' . $local, 'canonical local image');
        ck(substr_count($out, '<img ') === 1 && str_contains($out, 'width="100"'), 'one thumbnail');
        ck(!str_contains($out, 'original') && !str_contains($out, 'height=') && !str_contains($out, 'remote.jpg'), 'no source attributes');
        ck(str_contains($out, 'A &amp; &lt;B&gt;') && str_contains($out, 'Body &amp; friends'), 'escaped once');
        ck(str_contains($out, 'href="https://fixture.invalid/site/child"'), 'actual PAGE_LINK');
    });
}
foreach (['//example.invalid/a.png','data:image/png,abc','uploads/attachments/example.png',
          $local . '?foo', 'themes/default/images/missing.png'] as $src) {
    tc('omit ' . $src, function () use ($src) {
        ck(row('child', "<img src='$src'>")['THUMBNAIL'] === '', 'no thumbnail');
    });
}
tc('older Core supplies title and link only', function () {
    $out = render_children([['PAGE'=>'old','ZONE'=>'site','TITLE'=>'Older','ORDER'=>0]]);
    ck(str_contains($out, '/site/old') && str_contains($out, 'Older') && !str_contains($out, '<img '), 'link fallback');
});
tc('repeated and multiple blocks', function () use ($local) {
    $one = render_children([row('a',"<img src='$local'>Body one"), row('b','Body two')]);
    $two = render_children([row('c','Body three','Title','welcome')]);
    ck(substr_count($one,'buttons__more') === 2 && substr_count($one, '<img ') === 1, 'per-child reset');
    ck(str_contains($two,'Body three') && str_contains($two,'/welcome/c') && !str_contains($two,'<img '), 'later block');
    ck(!empty($GLOBALS['TEMPCODE_SETGET']['has_comcode_page_children_block']), 'editor marker');
    ck($GLOBALS['TEMPCODE_SETGET']['done_includes'] === 'unrelated', 'other state preserved');
    ck(empty($GLOBALS['fixture_page_requests']), 'template never loads a child page');
});
echo json_encode(['php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,
    'limits'=>'Compiled template and real extractor with synthetic child HTML and named Core services. Page access, actual includes and browser display require separate tests.'], JSON_PRETTY_PRINT) . "\n";
exit($failures ? 1 : 0);
