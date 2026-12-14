<?php
// Private, network-isolated FPM clone only. Run via translation-installed-bootstrap.
if (!isset($dir) || __DIR__ !== $dir || !addon_installed('translation')) exit('fixture');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
function check_translation($ok, $name) {
    if (!$ok) throw new RuntimeException($name);
    echo "PASS $name\n";
}
function translated_symbol($args) {
    return template_to_tempcode('{$PROVIDE_WITH_TRANSLATION,'.$args.'}')->evaluate();
}
try {
    require_code('translation');
    require_code('tempcode_compiler');
    check_translation([TRANS_TEXT_CONTEXT_plain, TRANS_TEXT_CONTEXT_html_block, TRANS_TEXT_CONTEXT_html_inline, user_lang()] === [0, 1, 2, 'EN'], 'startup');
    $key = 'google_translate_api_key';
    $GLOBALS['CONFIG_OPTIONS_CACHE'][$key]['_cached_string_value'] = '';
    check_translation(translate_text('') === '' && translate_text('Bonjour') === null && translated_symbol('Bonjour') === 'Bonjour', 'empty and no key');
    $GLOBALS['CONFIG_OPTIONS_CACHE'][$key]['_cached_string_value'] = 'offline';
    $url = 'https://translation.googleapis.com/language/translate/v2/languages';
    $file = get_custom_file_base().'/safe_mode_temp/'.md5(serialize([$url, null])).'.bin';
    file_put_contents($file, serialize(['data'=>['languages'=>[['language'=>'en'], ['language'=>'fr']]]]));
    check_translation(_get_google_lang_code('FR') === 'fr' && _get_google_lang_code('ZZ') === null, 'metadata');
    check_translation(translate_text('Hello', 0, 'EN') === null && translate_text('Hello') === null && translated_symbol('Bonjour,0,ZZ') === 'Bonjour', 'language skips');
    $db = $GLOBALS['SITE_DB'];
    $table = $db->get_table_prefix().'translation_cache';
    $db->query('CREATE TEMPORARY TABLE '.$table.' LIKE '.$table.'_schema');
    foreach (['Hello', 'Greetings', 'Welcome', ' Salut '] as $i=>$result) {
        $db->query_insert('translation_cache', ['t_lang_from'=>'FR', 't_lang_to'=>'EN', 't_text'=>$i === 3 ? 'Salut' : 'Bonjour', 't_context'=>$i % 3, 't_text_result'=>$result]);
    }
    check_translation(translated_symbol('Bonjour,0,FR') === 'Bonjour (Hello)', 'plain');
    check_translation(translated_symbol('Bonjour,2,FR') === 'Bonjour (<span lang="en-x-mtfrom-fr">Welcome</span>)', 'inline');
    $block = translated_symbol('Bonjour,1,FR');
    check_translation(str_contains($block, 'Bonjour<br /><div class="box box__translation"') && str_contains($block, '<div lang="en-x-mtfrom-fr">Greetings</div>'), 'block');
    check_translation(str_contains($block, 'Powered by Google Translate') && str_contains($block, 'google_translate.svg'), 'attribution');
    check_translation(translated_symbol('Salut,0,FR') === 'Salut', 'trim equality');
    check_translation($db->query_select_value('translation_cache', 'COUNT(*)') == 4, 'cache size');
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
