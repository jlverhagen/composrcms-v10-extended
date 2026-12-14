<?php
// Private FPM clone only. Run once with intl and once without it per PHP version.
if (!isset($dir) || __DIR__ !== $dir || !addon_installed('transliteration')) exit('fixture');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
function translit_check($ok, $name) {
    if (!$ok) throw new RuntimeException($name);
    echo "PASS $name\n";
}
try {
    $icu = extension_loaded('intl');
    $fn = new ReflectionFunction('transliterator_transliterate');
    translit_check($icu ? $fn->getExtensionName() === 'intl' :
        $fn->getFileName() === __DIR__.'/site/sources_custom/transliteration.php', $icu ? 'ICU' : 'fallback');
    require_code('character_sets');
    translit_check(get_charset() === 'utf-8', 'charset');
    translit_check(transliterate_string('CAFÉ') === ($icu ? 'cafe' : 'CAFE'), 'accent and case');
    translit_check(transliterate_string('') === '' && transliterate_string('0') === '0', 'empty and zero');
    if (!$icu) {
        foreach (["\xc2", "\xe2\x82", "\xf0\x9f\x98", "\xed\xa0\x80"] as $i=>$bad) {
            translit_check(transliterate_string($bad) === $bad, 'invalid '.$i);
        }
        translit_check(transliterate_string("\u{1f600}") === '?', 'unmapped');
    }
    require_code('urls2');
    $GLOBALS['CONFIG_OPTIONS_CACHE']['moniker_transliteration']['_cached_string_value'] = '1';
    translit_check(get_option('moniker_transliteration') === '1', 'request option');
    translit_check(_generate_moniker('CAFÉ au lait') === 'cafe-au-lait', 'moniker');
    translit_check(_generate_moniker('123') === '-123', 'numeric');
    translit_check(_generate_moniker('') === 'untitled', 'untitled');
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
