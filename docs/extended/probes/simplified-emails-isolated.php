<?php
/** Native Core Tempcode compiler/evaluator/symbols, with named non-CMS environment/language services. No mail transport. */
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
require $root . '/sources_custom/hooks/systems/addon_registry/simplified_emails.php';
$html_source = file_get_contents($root . '/themes/default/templates_custom/MAIL.tpl');
$text_source = file_get_contents($root . '/themes/default/text_custom/MAIL.txt');
tc('registry and caller contracts', function () use ($root, $html_source, $text_source) {
    $r = new Hook_addon_registry_simplified_emails(); ck(count($r->get_file_list()) === 3 && count(array_unique($r->get_file_list())) === 3, 'three unique payloads'); foreach ($r->get_file_list() as $p) { ck(is_file($root . '/' . $p), 'payload exists'); }
    ck($r->get_dependencies() === array('requires' => array(), 'recommends' => array(), 'conflicts_with' => array()), 'no external dependencies');
    ck($r->get_version() === 10.0 && $r->get_chmod_array() === array() && $r->get_chmod_array(true) === array() && $r->get_applicable_tutorials() === array() && $r->get_copyright_attribution() === array(), 'registry arrays');
    foreach (array('get_author', 'get_category', 'get_description', 'get_licence', 'get_default_icon') as $m) { ck(is_string($r->$m()) && $r->$m() !== '', 'registry text'); }
    ck(strpos($html_source, '{TITLE*}') !== false && strpos($html_source, '{CONTENT}') !== false && strpos($html_source, '{CSS}') !== false, 'HTML contract');
    ck(trim($text_source) === '{CONTENT}' && strpos($html_source, 'LOGOURL') === false, 'plain content-only/no logo parameter');
    $mail = file_get_contents($root . '/sources/mail.php');
    ck(strpos($mail, "'CSS' => '{CSS}'") !== false && strpos($mail, "'CONTENT' => \$_html_content") !== false && strpos($mail, "'CONTENT' => \$message_plain") !== false, 'static actual mail caller parameter shape');
});
foreach (array(false, true) as $dev) { foreach (array('EN', 'AR', 'PT_BR') as $lang) { foreach (array('', 'Plain title', 'Title <&> "quotes"', 'Résumé 日本語') as $title) { foreach (array('', '<p>Trusted &amp; body</p>', '<a href="https://fixture.invalid/?a=1&amp;b=2">Link</a>', 'literal {$LANG} and {TITLE} preserved') as $content) { foreach (array('', '{CSS}') as $css) {
    tc('native template render ' . json_encode(array($dev, $lang, $title, $content, $css)), function () use ($dev, $lang, $title, $content, $css, $html_source, $text_source) {
        $GLOBALS['DEV_MODE'] = $dev; $GLOBALS['fixture_lang'] = $lang;
        $html = template_to_tempcode($html_source, 0, false, 'W15_SIMPLE_MAIL_HTML', 'default', $lang);
        $plain = template_to_tempcode($text_source, 0, false, 'W15_SIMPLE_MAIL_TEXT', 'default', $lang);
        ck($html instanceof Tempcode && $plain instanceof Tempcode, 'actual compiled Tempcode objects');
        $params = array('_GUID' => 'fixture-mail', 'CSS' => $css, 'LOGOURL' => 'https://fixture.invalid/unused-logo.png', 'LANG' => $lang, 'TITLE' => $title, 'CONTENT' => $content);
        $bound = $html->bind($params, 'W15_SIMPLE_MAIL_HTML'); $out = $bound->evaluate($lang);
        ck(strpos($out, '<html lang="' . strtolower($lang) . '" dir="' . ($lang === 'AR' ? 'rtl' : 'ltr') . '">') !== false, 'actual LANG/LCASE and fixture direction');
        ck(strpos($out, 'charset=utf-8') !== false && strpos($out, '<title>' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</title>') !== false, 'charset/title escaped');
        ck(strpos($out, "\t\t" . $content . "\n") !== false, 'trusted content retained without reparse/escaping');
        ck(strpos($out, 'unused-logo.png') === false && strpos($out, 'email_logo') === false && strpos($out, 'email_footer') === false, 'branding/footer absent');
        ck(strpos($out, 'font-size: 100%; line-height: 1.5') !== false && strpos($out, 'font-size: 12px') === false, 'relative body size and line height');
        ck(strpos($out, 'word-wrap: break-word; overflow-wrap: anywhere') !== false, 'long link wrapping');
        if ($css !== '') { ck(strpos($out, '{CSS}') !== false, 'CSS sentinel retained for caller'); $replaced = str_replace('{CSS}', '<style>p { color: #123456; }</style>', $out); ck(strpos($replaced, '<style>p { color: #123456; }</style>') !== false && strpos($replaced, '{CSS}') === false, 'caller substitution analogue only'); }
        $text = $plain->bind($params, 'W15_SIMPLE_MAIL_TEXT')->evaluate($lang);
        ck($text === str_replace('{CONTENT}', $content, $text_source), 'plain exact bytes/content only');
        ck($bound->evaluate($lang) === $out, 'native evaluation cache repeat');
        $params2 = $params; $params2['TITLE'] = 'Second <title>'; $params2['CONTENT'] = 'Second body'; $again = $html->bind($params2, 'W15_SIMPLE_MAIL_HTML')->evaluate($lang);
        ck(strpos($again, '<title>Second &lt;title&gt;</title>') !== false && strpos($again, 'Second body') !== false, 'fresh binding independent');
    });
} } } } }
tc('recipient language differs from current language', function () use ($html_source) {
    $GLOBALS['fixture_lang'] = 'EN';
    $GLOBALS['DEV_MODE'] = false;
    $html = template_to_tempcode($html_source, 0, false, 'W15_MAIL_RECIPIENT', 'default', 'AR');
    $params = array('_GUID' => 'fixture-recipient', 'TITLE' => 'Test', 'CSS' => '', 'CONTENT' => 'Message', 'LANG' => 'AR');
    $out = $html->bind($params, 'W15_MAIL_RECIPIENT')->evaluate('AR');
    ck(strpos($out, '<html lang="ar" dir="rtl">') !== false, 'explicit recipient language');
    unset($params['LANG']);
    $fallback = template_to_tempcode($html_source, 0, false, 'W15_MAIL_FALLBACK', 'default', 'EN');
    $out = $fallback->bind($params, 'W15_MAIL_FALLBACK')->evaluate('EN');
    ck(strpos($out, '<html lang="en" dir="ltr">') !== false, 'omitted language fallback');
});
tc('native Tempcode object content/CSS', function () use ($html_source) {
    $GLOBALS['fixture_lang'] = 'EN'; $GLOBALS['DEV_MODE'] = false;
    $compiled = template_to_tempcode($html_source, 0, false, 'W15_SIMPLE_MAIL_OBJECT', 'default', 'EN');
    $params = array('_GUID' => 'fixture-object', 'TITLE' => 'Object', 'CONTENT' => make_string_tempcode('<p>Object body</p>'), 'CSS' => make_string_tempcode('<style>p {margin:0}</style>'));
    $out = $compiled->bind($params, 'W15_SIMPLE_MAIL_OBJECT')->evaluate('EN'); ck(strpos($out, '<p>Object body</p>') !== false && strpos($out, '<style>p {margin:0}</style>') !== false, 'native object parameter evaluation');
});
echo json_encode(array('php' => PHP_VERSION, 'assertions' => $checks, 'cases' => $cases, 'failures' => $failures, 'actual_core_tempcode_compiler_and_evaluator' => true, 'limits' => 'Actual Core Tempcode/compiler/symbols and selected Core string helper bodies in isolated environment. Language direction/charset/config/locale/loader/hook/PCRE services are named fixtures; no full CMS bootstrap. No real mail_wrap/Comcode/CSS pipeline/cache/theme discovery/SMTP/queue/delivery/client layout/installation/FPM/browser/security or full email integration acceptance. Synthetic CSS replacement is a caller analogue only; #208.'), JSON_PRETTY_PRINT) . "\n";
exit(count($failures) === 0 ? 0 : 1);
