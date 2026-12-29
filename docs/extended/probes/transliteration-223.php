<?php
// Read-only CLI contract. No database, network, installed CMS or URL writes.
if (PHP_SAPI !== 'cli') {
    exit;
}
function check223($condition, $label)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}
$mode = $argv[1] ?? '';
check223(in_array($mode, ['fallback', 'intl'], true), 'Specify fallback or intl');
$native = $mode === 'intl';
check223(extension_loaded('intl') === $native && function_exists('transliterator_transliterate') === $native, 'Wrong PHP configuration');
$base223 = dirname(__DIR__, 3);
function require_code($name)
{
    global $base223;
    check223(in_array($name, ['transliteration','Transliterator/Transliterator','character_sets'], true), $name);
    require_once $base223 . ($name === 'character_sets' ? '/sources/' : '/sources_custom/') . $name . '.php';
    if ($name === 'transliteration') {
        init__transliteration();
    }
}
// Model only UTF-8, plain input and short ASCII stems. No Comcode or DB.
function get_charset() { return 'utf-8'; }
function get_option($name)
{
    return match ($name) {
        'moniker_transliteration' => '1',
        'max_moniker_length' => '80',
    };
}
function strip_comcode($text) { return $text; }
function cms_mb_strtolower($text)
{
    check223(!preg_match('/[^\x00-\x7f]/', $text), 'ASCII fixture required');
    return strtolower($text);
}
function cms_mb_strlen($text) { return strlen($text); }
define('URL_CONTENT_REGEXP', '\w\-\x80-\xFF');
check223(str_contains(file_get_contents($base223 . '/sources/global.php'), "define('URL_CONTENT_REGEXP', '" . URL_CONTENT_REGEXP . "');"), 'Core character policy changed');
require $base223 . '/sources_custom/hooks/systems/startup/transliteration.php';
require $base223 . '/sources/urls2.php';
require_code('character_sets');
$rule = 'Any-Latin; Latin-ASCII; Lower()';
$before = $native ? transliterator_transliterate($rule, 'CAFÉ') : null;
$hook = new Hook_startup_transliteration();
$hook->run();
$hook->run();
$function = new ReflectionFunction('transliterator_transliterate');
check223($function->isInternal() === $native, 'Unexpected function owner');
check223(class_exists('BehatTransliterator', false) === !$native, 'Unexpected class loading');
$raw = transliterate_string('CAFÉ');
if ($native) {
    check223($function->getExtensionName() === 'intl' && $before === 'cafe' && $raw === $before, 'Native function changed');
} else {
    check223($raw === 'CAFE' && transliterator_transliterate('Lower()', 'ABC') === 'ABC', 'Legacy case contract');
    check223(transliterate_string("\xc3") === "\xc3", 'Truncated UTF-8 changed');
}
foreach (['CAFÉ'=>'cafe', 'Cafe'=>'cafe', 'HELLO WORLD'=>'hello-world', '123'=>'-123', ''=>'untitled'] as $input=>$expected) {
    check223(_generate_moniker((string)$input) === $expected, 'Unexpected stem for ' . $input);
}
$sample = _generate_moniker('Щука');
if (!$native) {
    check223($sample === 'shchuka', 'Legacy Cyrillic mapping changed');
}
echo json_encode(['php'=>PHP_VERSION, 'mode'=>$mode, 'icu'=>$native ? INTL_ICU_VERSION : null,
    'cyrillic'=>$sample, 'raw'=>$raw, 'stem'=>_generate_moniker('CAFÉ'), 'status'=>'PASS'], JSON_THROW_ON_ERROR) . PHP_EOL;
