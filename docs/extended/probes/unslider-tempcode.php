<?php
/** Native Core Tempcode compiler/evaluator/symbols for the Unslider template with captured resources and synthetic page cache. No page loader/browser. */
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
function require_code($s) { ck(in_array($s, array('symbols', 'symbols2', 'lang', 'urls'), true), 'only named compiler environment service ' . $s); }
function addon_installed($s) { ck($s === 'ssl', 'compiler SSL capability'); return true; }
function user_lang() { return $GLOBALS['fixture_lang']; }
function fallback_lang() { return 'EN'; }
function get_charset() { return 'UTF-8'; }
function get_file_base() { return $GLOBALS['root']; }
function cms_preg_replace_safe($pattern, $replace, $subject) { $ret = preg_replace($pattern, $replace, $subject); if ($ret === null) { throw new RuntimeException('fixture PCRE failed'); } return $ret; }
function _local_ctype_hack($enter) {} // No locale mutation; only ASCII locale codes/charset are lowercased.
function do_lang($name, $a = null, $b = null, $c = null, $lang = null, $error = true) { if (strpos($name,'UNSLIDER_')===0) { return parse_ini_file($GLOBALS['root'].'/lang_custom/EN/unslider.ini',false,INI_SCANNER_RAW)[$name]; } ck($name === 'dir', 'only language direction lookup: ' . $name); return ($lang ?? user_lang()) === 'AR' ? 'rtl' : 'ltr'; }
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

function require_javascript($s) { ck(in_array($s, array('jquery','unslider'), true), 'resource identifier'); $GLOBALS['JAVASCRIPTS'][$s]=true; }
// Use actual Core path filter/constant for template % escaping.
ck(preg_match("/^define\('URL_CONTENT_REGEXP',.*$/m", file_get_contents($root.'/sources/global.php'), $constant)===1, 'Core path constant'); eval($constant[0]);
load_core_function($root.'/sources/global.php','filter_naughty_harsh');
$rows=json_decode(file_get_contents($argv[2]),true);$renders=array();$template=file_get_contents($root.'/themes/default/templates_custom/BLOCK_MAIN_UNSLIDER.tpl');
foreach($rows as$i=>$params){tc('actual native template '.$i,function()use($i,$params,$template){$GLOBALS['JAVASCRIPTS']=array();$GLOBALS['PAGES_CACHE']=array();$GLOBALS['RECORD_TEMPLATES_TREE']=false;foreach($params['SLIDES']as$slide){$key=$slide['SLIDE_PAGE'];$GLOBALS['PAGES_CACHE'][serialize(array('_unslider_'.$key,$slide['SLIDE_ZONE']))]=make_string_tempcode(' synthetic_slide_'.strval($key).' ');}$compiled=template_to_tempcode($template,0,false,'W15_UNSLIDER','default','EN');$out=$compiled->bind($params,'W15_UNSLIDER')->evaluate('EN');ck(substr_count($out,'<li')===count($params['SLIDES']),'native loop count');ck(strpos($out,'keys: '.($params['KEYPRESSES']?'true':'false'))!==false,'keyboard setting');ck(strpos($out,'data-slide-label="Slide"')!==false && strpos($out,'data-pause-label="Pause slideshow"')!==false && strpos($out,'data-play-label="Play slideshow"')!==false,'translated controls');ck(strpos($out,'swipeleft')===false,'single gesture owner');ck(array_keys($GLOBALS['JAVASCRIPTS'])===array('jquery','unslider'),'native dependency order');ck(strpos($out,'id="fixture-slider"')!==false,'ID parameter');ck(preg_match('#<script>.*?\n(.*?)//\]\]></script>#s',$out,$match)===1,'native rendered initializer');$GLOBALS['renders'][]=array('parameters'=>$params,'javascript'=>$match[1]);});}
file_put_contents($argv[3],json_encode($renders,JSON_PRETTY_PRINT));
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'actual_core_tempcode_compiler_and_evaluator'=>true,'limits'=>'Actual Core Tempcode/compiler/symbols/path filter; language/charset/config/locale/loader/PCRE/resources captured. LOAD_PAGE reads only pre-populated synthetic Tempcode cache, no actual page loader or Comcode parsing/permissions. No real CMS/bootstrap/cache/theme/install/FPM/browser/jQuery/gesture/media/security/visual acceptance; #229.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
