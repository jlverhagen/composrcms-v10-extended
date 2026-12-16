<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['language_ES','language_TA','translation','transliteration','convert','seed','es','ta','es2','ta2'],true)) exit('isolation');
$probe = new mysqli('localhost','fixture','','fresh');
if ($probe->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('database');
$probe->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
$db = $GLOBALS['SITE_DB'];
foreach ([$db,$GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath')[0];
    if ($info['dbname'] !== 'fresh' || $info['basepath'] !== $dir.'/db/' || $conn->get_table_prefix() !== 'cms_') exit('database');
}


function early($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
}
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) {
    if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    if (!in_array($phase,['convert','seed','es','ta','es2','ta2'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['language_ES','language_TA','translation','transliteration'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }


        require_code('translation');
        require_code('tempcode_compiler');
        require_code('character_sets');
        require_code('urls2');
        $langs=['ES'=>'Guardar','TA'=>'சேமிக்க'];
        $page='w15parallel';
        if ($phase==='convert') {
            early(!multi_lang_content() && realpath(__DIR__.'/_config.php')===$dir.'/site/_config.php','disposable');
            require_code('database_multi_lang_conv');
            enable_content_translation();
            early(multi_lang_content(),'converted');
        } elseif ($phase==='seed') {
            early(multi_lang_content(),'initial mode');
            $url='https://translation.googleapis.com/language/translate/v2/languages';
            $file=get_custom_file_base().'/safe_mode_temp/'.md5(serialize([$url,null])).'.bin';
            early(!file_exists($file),'metadata');
            file_put_contents($file,serialize(['data'=>['languages'=>[['language'=>'en'],['language'=>'es'],['language'=>'ta']]]]));
            foreach ($langs as $lang=>$word) {
                $folder=__DIR__.'/pages/comcode_custom/'.$lang;
                if (!is_dir($folder)) mkdir($folder);
                $path=$folder.'/'.$page.'.txt';
                early(!file_exists($path),'new');
                file_put_contents($path,'[title]W15'.$lang.'[/title] W15Body'.$lang);
                foreach ([0,1,2] as $kind) {
                    $db->query_insert('translation_cache',['t_lang_from'=>'EN','t_lang_to'=>$lang,'t_text'=>'Save','t_context'=>$kind,'t_text_result'=>$word.$kind]);
                }
            }
        } else {
            $lang=str_starts_with($phase,'es')?'ES':'TA';
            early(user_lang()===$lang,'language');
            $word=$langs[$lang];
            early(do_lang('SAVE')===$word,'save');
            early(defined('TRANS_TEXT_CONTEXT_plain'),'startup');
            early(get_option('google_translate_api_key')==='','default key');
            $GLOBALS['CONFIG_OPTIONS_CACHE']['google_translate_api_key']['_cached_string_value']='offline';
            early(get_option('google_translate_api_key')==='offline','key');
            early(_get_google_lang_code($lang)===strtolower($lang),'metadata read');
            early(translate_text('Save',0,'EN')===$word.'0','direct');
            foreach ([0,1,2] as $kind) {
                $render=template_to_tempcode('{$PROVIDE_WITH_TRANSLATION,Save,'.$kind.',EN}')->evaluate();
                early(str_contains($render,$word.$kind),'translation '.$kind);
                if ($kind!==0) early(str_contains($render,strtolower($lang).'-x-mtfrom-en'),'lang attr');
            }
            early($db->query_select_value('translation_cache','COUNT(*)')===6,'cache');
            get_option('moniker_transliteration');
            $GLOBALS['CONFIG_OPTIONS_CACHE']['moniker_transliteration']['_cached_string_value']='1';
            early(_generate_moniker('CAFÉ au lait')==='cafe-au-lait','moniker');
            early(get_option('is_on_comcode_page_cache')==='1','page cache');
            $body=request_page($page,true,'',null,true)->evaluate();
            early(str_contains($body,'W15Body'.$lang),'translated page');
            early(!str_contains($body,'W15Body'.($lang==='ES'?'TA':'ES')),'distinct');
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
