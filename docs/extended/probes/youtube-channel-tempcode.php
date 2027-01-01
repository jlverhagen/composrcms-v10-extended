<?php
/** YouTube templates through native Core Tempcode with named Comcode/date/admin environment services. */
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
function do_lang($name, $a = null, $b = null, $c = null, $lang = null, $error = true) { ck($name === 'dir', 'only language direction lookup: ' . $name); return ($lang ?? user_lang()) === 'AR' ? 'rtl' : 'ltr'; }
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


load_core_function($root.'/sources/global3.php','escape_html');
load_core_function($root.'/sources/global3.php','float_to_raw_string');
$LAX_COMCODE=false;
function comcode_to_tempcode($text,...$a){return make_string_tempcode(htmlspecialchars($text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'));}
function utctime_to_usertime($t){return $t;}function cms_strftime($f,$t){return 'Fixture formatted date';}function get_member(){return 2;}
class ForumFixture{public $admin=false;function is_super_admin($m){return $this->admin;}}
$GLOBALS['FORUM_DRIVER']=new ForumFixture();$GLOBALS['SUPPRESS_ERROR_DEATH']=false;
$template_root=$argv[3]??$root;$rows=json_decode(file_get_contents($argv[2]),true);$style=file_get_contents($template_root.'/themes/default/templates_custom/BLOCK_YOUTUBE_CHANNEL_STYLE.tpl');$main=file_get_contents($template_root.'/themes/default/templates_custom/BLOCK_YOUTUBE_CHANNEL.tpl');
if (!isset($argv[3])) {
    tc('compiled click handler', function () use ($root) {
        $script = file_get_contents($root . '/themes/default/javascript_custom/youtube_channel.js');
        $compiled = template_to_tempcode($script, 0, false, 'YOUTUBE_CHANNEL_JS', 'default', 'EN');
        $params = array();
        $js = $compiled->bind($params, 'YOUTUBE_CHANNEL_JS')->evaluate('EN');
        // A numeric regex quantifier can be interpreted as a Tempcode parameter.
        ck(str_contains($js, 'id.length !== 11'), 'retain video ID length check');
        ck(str_contains($js, '/^[a-zA-Z0-9_-]+$/'), 'retain allowed ID characters');
        ck(str_contains($js, "addEventListener('click'"), 'click listener');
    });
}
tc('embed condition contract',function()use($style){ck(strpos($style,'{+START,IF,($EQ')===false,'malformed embed condition corrected');});
$seed=null;foreach($rows as$r){if(count($r['styles'])>0){$seed=$r['styles'][0];break;}}if($seed===null){throw new RuntimeException('no seed');}
if (!isset($argv[3])) {
    tc('independent loading and thumbnail placement', function () use ($style, $seed) {
        $c = template_to_tempcode($style, 0, false, 'YOUTUBE_OPTIONS', 'default', 'EN');
        foreach (['0','1'] as $left) {
            foreach (['0','1'] as $auto) {
                foreach ([false,true] as $allowed) {
                    $params = ['THUMB_PLACED'=>'1','NOTHUMBPLAYER'=>'1','THUMB_LEFT'=>$left,'STYLE'=>'1',
                        'PLAYER_AUTO'=>$auto,'THUMB_AUTO'=>'1','SHOWPLAYER'=>'1','EMBEDPLAYER_ALLOWED'=>$allowed] + $seed;
                    $html = $c->bind($params, 'YOUTUBE_OPTIONS')->evaluate('EN');
                    ck(substr_count($html, '<img') === 1 && strpos($html, '<img') < strpos($html, 'white-space:pre-wrap'), 'thumbnail first');
                    ck(str_contains($html, 'border-left:1px') === ($left === '1'), 'divider');
                    ck(str_contains($html, '<iframe') === ($allowed && $auto === '1'), 'auto player');
                    ck(str_contains($html, 'data-youtube-load="player"') === ($allowed && $auto === '0'), 'click player');
                    ck(!str_contains($html, 'autoplay') && !str_contains($html, '<script>'), 'no autoplay or raw markup');
                }
            }
        }
    });
}
foreach(range(1,4)as$layout){foreach(array(false,true)as$honor){foreach(array(false,true)as$allowed){foreach(array(false,true)as$show){tc('style '.json_encode(array($layout,$honor,$allowed,$show)),function()use($seed,$layout,$honor,$allowed,$show,$style){$GLOBALS['TEMPCODE_SETGET']=array();$params=$seed;$params['STYLE']=strval($layout);$params['EMBED_ALLOWED']=$honor?'1':'0';$params['EMBEDPLAYER_ALLOWED']=$allowed;$params['SHOWPLAYER']=$show?'1':'0';$params['NOTHUMBPLAYER']='1';$c=template_to_tempcode($style,0,false,'W15_YOUTUBE_STYLE','default','EN');$out=$c->bind($params,'W15_YOUTUBE_STYLE')->evaluate('EN');if (!isset($params['THUMB_INDEX'])) {
    ck((strpos($out,'<iframe')!==false)===($show&&(!$honor||$allowed)),'historical embed condition');
} else {
    ck(strpos($out,'<iframe')===false && strpos($out,'<img')===false && strpos($out,'<script>')===false,'no eager media or raw provider markup');
    ck(str_contains($out,'data-youtube-load="player"')===($show&&$allowed),'player permission');
    ck(substr_count($out,'<article')===1 && str_contains($out,'data-youtube-load="preview"'),'single layout and preview');
    ck(str_contains($out,'&lt;script&gt;'),'escaped title');
}ck(strpos($out,'Fixture video')!==false,'video text rendered');ck(strpos($out,'Fixture formatted date')!==false,'native time symbol with named formatter');});}}}}
foreach(array(false,true)as$admin){foreach(array(false,true)as$error){tc('main '.json_encode(array($admin,$error)),function()use($admin,$error,$main){$GLOBALS['FORUM_DRIVER']->admin=$admin;$params=array('PAGE_ANCHOR'=>'','PAGE_LABEL'=>'','PREVIOUS_URL'=>'','NEXT_URL'=>'','CHANNEL_TITLE'=>'A & <B>','CHANNEL_ERROR'=>$error?'Fixture error':'','CHANNEL_NAME'=>'Fixture channel','CHANNEL_URL'=>'https://fixture.invalid/channel','CONTENT'=>make_string_tempcode('Fixture rendered content &lt;Test&gt;'));$c=template_to_tempcode($main,0,false,'W15_YOUTUBE_MAIN','default','EN');$out=$c->bind($params,'W15_YOUTUBE_MAIN')->evaluate('EN');ck(strpos($out,'A &amp; &lt;B&gt;')!==false,'main title escaped');ck((strpos($out,'Fixture rendered content')!==false)===!$error,'content/error split');if (!$error && !isset($GLOBALS['argv'][3])) { ck(str_contains($out, 'Fixture rendered content &lt;Test&gt;'), 'preserve escaped title through outer template'); }if($error){ck((strpos($out,'Fixture error')!==false)===$admin,'admin-only detail');}});}}
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Actual Core Tempcode/compiler/symbols and addon main/style templates; named config/language/charset/loader/Comcode/date/admin services. IMG uses Core fallback paths, no actual theme-image resolution. No real Comcode/date locale/CMS/bootstrap/provider/player/iframe/browser/CSS/media/security/visual acceptance. Current stock layouts check escaped provider text and click controls. Historical vectors use legacy conditions.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
