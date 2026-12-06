<?php
/** Native installed startup/asset compilation and owned Comcode fixture. */
return (function () {
    $checks = array();
    $check = function ($ok, $name) use (&$checks) { $checks[$name]=(bool)$ok; if (!$ok) throw new RuntimeException('Columns installed: ' . $name); };
    $check(addon_installed('columns'), 'addon_registered');
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(get_value('last_insult_time') === '2147483647', 'bantr_paused');
    $check(class_exists('Hook_startup_columns', false), 'native_bootstrap_loaded_startup');
    $check(isset($GLOBALS['CSSS']['columns']), 'native_bootstrap_css_queued');
    $check(isset($GLOBALS['JAVASCRIPTS']['jquery']), 'native_bootstrap_jquery_queued');
    $check(isset($GLOBALS['JAVASCRIPTS']['columns']), 'native_bootstrap_columns_queued');
    $keys = array_keys($GLOBALS['JAVASCRIPTS']);
    $check(array_search('jquery',$keys,true) < array_search('columns',$keys,true), 'native_jquery_before_columns');
    $reporting = error_reporting(E_ALL);
    set_error_handler(function($n,$s,$f,$l) { if(error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l); return false; });
    try {
        $css_before=$GLOBALS['CSSS']; $js_before=$GLOBALS['JAVASCRIPTS'];
        $ret=(new Hook_startup_columns())->run(false,false,0);
        $check($ret === null,'native_hook_returns_null');
        $check($GLOBALS['CSSS'] === $css_before && $GLOBALS['JAVASCRIPTS'] === $js_before,'repeat_registration_idempotent');
        $assets=array();
        foreach (array('jquery','columns') as $name) {
            $path=javascript_enforce($name, null, false);
            $check($path !== '' && is_file($path),'native_js_cache_' . $name);
            $bytes=file_get_contents($path);
            $check(strlen($bytes)>100,'native_js_bytes_' . $name);
            $check(strpos($bytes,$name === 'columns' ? 'columnize' : 'jQuery') !== false,'native_js_content_' . $name);
            $assets[$name]=array('path'=>substr($path,strlen(get_custom_file_base())+1),'sha256'=>hash('sha256',$bytes),'bytes'=>strlen($bytes));
        }
        $path=css_enforce('columns',null,false);
        $check($path !== '' && is_file($path),'native_css_cache');
        $bytes=file_get_contents($path);
        $check(strpos($bytes,'.column_wrapper') !== false && strpos($bytes,'.column_wrapper_2') !== false,'native_css_selectors');
        $assets['css']=array('path'=>substr($path,strlen(get_custom_file_base())+1),'sha256'=>hash('sha256',$bytes),'bytes'=>strlen($bytes));
        $text="[title]W15 Columns installed acceptance[/title]\n\nPrivate retained compatibility fixture.\n\n";
        foreach (array(3=>'column_wrapper',2=>'column_wrapper_2') as $count=>$class) {
            $text.='[title="2"]' . $count . " column fixture[/title]\n\n[surround=\"" . $class . "\"]\n";
            foreach (range(1,12) as $i) $text.='C' . $count . '-' . str_pad(strval($i),2,'0',STR_PAD_LEFT) . ' café & marker. This owned audit paragraph describes a quiet workshop with labelled drawers, small tools, coloured paper and careful notes. Each paragraph has a unique marker so the browser can confirm that column layout preserves the complete text. The fixture uses ordinary Comcode and local assets, without forms, images, external links or scripts.' . "\n\n";
            $text.="[/surround]\n\n";
        }
        $page='w15_columns_1206';
        $path=get_custom_file_base() . '/adminzone/pages/comcode_custom/EN/' . $page . '.txt';
        if (!is_file($path)) { file_put_contents($path,$text); chmod($path,0640); }
        $check(file_get_contents($path) === $text,'owned_private_page_matches');
        $html=comcode_to_tempcode($text,get_member(),true)->evaluate();
        $check(substr_count($html,'class="column_wrapper"') === 1,'native_three_column_wrapper');
        $check(substr_count($html,'class="column_wrapper_2"') === 1,'native_two_column_wrapper');
        $check(strpos($html,'café &amp; marker') !== false,'native_encoded_text');
        $check(substr_count($html,'C3-') === 12 && substr_count($html,'C2-') === 12,'native_all_markers');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'assets'=>$assets,'page'=>$page,'page_sha256'=>hash('sha256',$text),'scope'=>'Actual installed startup queues, repeat hook registration, native JS/CSS cache compilation, Comcode and private adminzone fixture; browser activation recorded separately. No source/asset stubs, public grants or real user content edits.');
    } finally { restore_error_handler(); error_reporting($reporting); }
})();
