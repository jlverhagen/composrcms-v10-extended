<?php
/** Native Core Tempcode/compiler/symbols for child-page template; synthetic page cache, no page loader/browser. */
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
function render_children($children,$pages,$reset=true){if($reset){$GLOBALS['TEMPCODE_SETGET']=array();}$GLOBALS['fixture_pages']=$pages;$GLOBALS['PAGES_CACHE']=array();$GLOBALS['RECORD_TEMPLATES_TREE']=false;foreach($pages as$key=>$html){$parts=explode(':',$key,2);$GLOBALS['PAGES_CACHE'][serialize(array($parts[1],$parts[0],'1','1'))]=make_string_tempcode($html);}$c=template_to_tempcode($GLOBALS['template'],0,false,'W15_WORDPRESS_CHILDREN','default','EN');$params=array('CHILDREN'=>$children,'THE_PAGE'=>'parent','THE_ZONE'=>'site');return $c->bind($params,'W15_WORDPRESS_CHILDREN')->evaluate('EN');}
function row($page,$title='Fixture title',$zone='site'){return array('PAGE'=>$page,'ZONE'=>$zone,'TITLE'=>$title,'ORDER'=>0);}
tc('registry',function()use($root){$r=new Hook_addon_registry_wordpress_style_page_children();ck(count($r->get_file_list())===2,'two payloads');foreach($r->get_file_list()as$p){ck(is_file($root.'/'.$p),'exists');}ck($r->get_category()==='Graphical','category');});
tc('empty children',function(){ck(trim(render_children(array(),array()))==='','no children');ck(!isset($GLOBALS['TEMPCODE_SETGET']['done_includes']),'unrelated include marker untouched');});
foreach(array('', '<p>Short body</p>', '<h1>Hidden heading</h1><p>Body text</p>', '<figure><img src="figure.png" /></figure><p>Visible text</p>', '<div class="box staff_actions">Staff controls</div><p>Visible text</p>', '<p>Before comments</p>Comments remove this tail', str_repeat('Long plain text ',40))as$i=>$html){tc('native excerpt '.$i,function()use($i,$html){$out=render_children(array(row('child','A & <B>')),array('site:child'=>$html));ck(strpos($out,'<h2>PAGES</h2>')!==false,'heading');ck(strpos($out,'A &amp; &lt;B&gt;')!==false,'title escaped');ck(strpos($out,'href="https://fixture.invalid/site/child"')!==false,'native PAGE_LINK with named URL builder');ck(strpos($out,'Hidden heading')===false&&strpos($out,'Staff controls')===false&&strpos($out,'remove this tail')===false,'legacy regex removal');ck(strpos($out,'<figure')===false,'figure removed');if($i===6){ck(strpos($out,'&hellip;')!==false,'native plain-text truncation');}});}
foreach(array('<img src="first.png" width="640" height="480" class="preview" />', '<img src="first.png" /><img src="second.png" />', "<img src='single.png' />")as$i=>$image){tc('native image '.$i,function()use($i,$image){$out=render_children(array(row('child')),array('site:child'=>$image.'<p>Body</p>'));ck(strpos($out,'right float_separation')!==false,'image container');ck(strpos($out,$i===2?'single.png':'first.png')!==false,'image source retained');ck(strpos($out,'second.png')===false,'first image only');ck(strpos($out,'class="preview"')===false,'class stripped');if($i===0){ck(strpos($out,'width="100"')!==false&&strpos($out,'height="480"')===false,'existing dimensions rewrite');}});}
tc('multiple children',function(){$out=render_children(array(row('a','First'),row('b','Second')),array('site:a'=>'<p>Body A</p>','site:b'=>'<p>Body B</p>'));ck(substr_count($out,'buttons__more')===2,'two links');ck(strpos($out,'Body A')!==false&&strpos($out,'Body B')!==false,'two synthetic pages');});
tc('image state reset per child',function(){$out=render_children(array(row('a'),row('b')),array('site:a'=>'<img src="first.png" />','site:b'=>'<p>No image</p>'));ck(substr_count($out,'right float_separation')===1,'no previous image leak');});
tc('non-default zone',function(){$out=render_children(array(row('child','Fixture','welcome')),array('welcome:child'=>'Plain text'));ck(strpos($out,'https://fixture.invalid/welcome/child')!==false,'zone parameter');});
tc('independent repeated blocks', function () {
    $one = render_children(array(row('a')), array('site:a' => 'Body one'));
    $two = render_children(array(row('b')), array('site:b' => 'Body two'), false);
    ck(strpos($one, 'Body one') !== false && strpos($two, 'Body two') !== false, 'both independent lists render');
    ck(strpos($two, 'Body one') === false, 'separate child bodies');
    ck(!empty($GLOBALS['TEMPCODE_SETGET']['has_comcode_page_children_block']), 'editor marker preserved');
});
tc('active nested preview', function () {
    $GLOBALS['TEMPCODE_SETGET']['child_preview_active'] = '1';
    $GLOBALS['TEMPCODE_SETGET']['done_includes'] = 'unrelated';
    $out = render_children(array(row('nested')), array('site:nested' => 'Nested body'), false);
    ck(trim($out) === '', 'no nested list');
    ck($GLOBALS['TEMPCODE_SETGET']['done_includes'] === 'unrelated', 'other state intact');
});
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'captured_page_requests'=>$GLOBALS['fixture_page_requests']??array(),'limits'=>'Actual unchanged registry/template with native Core Tempcode/compiler/symbols and exact Core string/escaping helpers. Language/config/charset/loader/PCRE and URL decode/build services named; LOAD_PAGE uses synthetic page cache and named inert request_page/execution-context adapters; no real page loader. Long plain text exercises native truncator; long HTML/xhtml truncation, real page loader/Comcode/cache/permissions/CMS/bootstrap/install/FPM/browser/security/visual acceptance not established. Existing regex/image/STRIP_TAGS argument/global guard policies preserved #241.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
