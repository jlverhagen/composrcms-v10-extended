<?php
/** Native Core Tempcode compiler/evaluator/symbols for User Mappr templates with captured member/config/resource services. No page loader/browser. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; $level = ob_get_level(); try { $f(); } catch (Throwable $e) { while (ob_get_level() > $level) { ob_end_clean(); } $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
function cms_version_number() { return 10.0; }
function get_option($s) { return $s === 'google_map_key' ? $GLOBALS['map_key'] : ($s === 'output_streaming' ? '0' : '1'); }
function get_param_integer($s, $default = 0) { return $default; }
function get_param_string($s, $default = '') { return $default; }
function get_value($s) { return null; }
function require_code($s) { ck(in_array($s, array('symbols', 'symbols2', 'lang', 'urls'), true), 'only named compiler environment service ' . $s); }
function addon_installed($s) { ck($s === 'ssl', 'compiler SSL capability'); return true; }
function user_lang() { return $GLOBALS['fixture_lang']; }
function fallback_lang() { return 'EN'; }
function get_charset() { return 'UTF-8'; }
function get_file_base() { return $GLOBALS['root']; }
function cms_preg_replace_safe($pattern, $replace, $subject) { $ret = preg_replace($pattern, $replace, $subject); if ($ret === null) { throw new RuntimeException('fixture PCRE failed'); } return $ret; }
function _local_ctype_hack($enter) {} // No locale mutation; only ASCII locale codes/charset are lowercased.
function do_lang($name, $a = null, $b = null, $c = null, $lang = null, $error = true) { ck(in_array($name,array('dir','LATITUDE','LONGITUDE','FIND_ME'),true),'language label'); return $name === 'dir' ? 'ltr' : $name; }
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


$IN_MINIKERNEL_VERSION=false;$map_key='synthetic-map-key';$renders=array();
function get_member(){return 2;}function get_base_url($ignored=null){return 'https://fixture.invalid';}
class MapForumFixture{function get_username($id,$display=false){return 'Fixture';}}
$FORUM_DRIVER=new MapForumFixture();
ck(preg_match("/^define\('URL_CONTENT_REGEXP',.*$/m",file_get_contents($root.'/sources/global.php'),$constant)===1,'Core path constant');eval($constant[0]);load_core_function($root.'/sources/global.php','filter_naughty_harsh');
$rows=json_decode(file_get_contents($argv[2]),true);
foreach($rows as$i=>$p){tc('map template '.$i,function()use($root,$i,$p){$GLOBALS['RECORD_TEMPLATES_TREE']=false;$source=file_get_contents($root.'/themes/default/templates_custom/BLOCK_MAIN_GOOGLE_MAP_USERS.tpl');$html=template_to_tempcode($source,0,false,'W15_USER_MAP','default','EN')->bind($p,'W15_USER_MAP')->evaluate('EN');ck(strpos($html,'Fixture &lt;&amp;&gt;')!==false,'escaped title');ck(strpos($html,'<iframe')!==false && strpos($html,'set_coordinates.php?filter_term=a&amp;filter_usergroup=3')!==false,'local frame and encoded filters');ck(strpos($html,'<script')===false && strpos($html,'synthetic-map-key')===false,'no provider or scripts');preg_match_all('#<script>(.*?)</script>#s',$html,$m);$GLOBALS['renders'][]=array('scripts'=>$m[1],'kind'=>'map');});}
foreach(array('','0','44.2')as$lat){foreach(array(false,true)as$required){tc('shared form '.json_encode(array($lat,$required)),function()use($root,$lat,$required){$p=array('NAME'=>'field_4','REQUIRED'=>$required,'LATITUDE'=>$lat,'LONGITUDE'=>$lat===''?'':'-88.4');$s=file_get_contents($root.'/themes/default/templates_custom/FORM_SCREEN_INPUT_MAP_POSITION.tpl');$html=template_to_tempcode($s,0,false,'W15_USER_MAP_FORM','default','EN')->bind($p,'W15_USER_MAP_FORM')->evaluate('EN');ck(strpos($html,'name="latitude"')!==false&&strpos($html,'name="longitude"')!==false,'paired inputs');preg_match_all('#<script>(.*?)</script>#s',$html,$m);$GLOBALS['renders'][]=array('scripts'=>$m[1],'kind'=>'form');});}}
file_put_contents($argv[3],json_encode($renders,JSON_PRETTY_PRINT));echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Actual Core Tempcode/compiler/symbols/filter and actual map/shared form templates with named member/config/base URL/language/loader services. No real CMS/bootstrap/theme/Comcode/CSS/browser/provider/maps/geolocation/billing/access/privacy/security or visual acceptance.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
