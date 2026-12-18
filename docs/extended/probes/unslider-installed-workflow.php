<?php
// Closed FPM clone with outbound network disabled. No external media is fetched by a browser.
if (!isset($dir) || __DIR__ !== $dir || !addon_installed('unslider') || get_option('site_closed') !== '1') exit('fixture');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
function slider_check($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
function slider_render($params) {
    return do_block('main_unslider', $params, 0)->evaluate();
}
try {
    require_code('zones');
    $html = slider_render([]);
    slider_check(substr_count($html, '<li>') === 6 && substr_count($html, 'class="comcode_page"') === 6, 'six pages');
    foreach (['sunset','wood','shop','subway'] as $image) {
        slider_check(str_contains($html, 'unslider_backgrounds/'.$image.'.jpg'), $image);
    }
    slider_check(!preg_match('~youtube|staticflickr|<iframe~i', $html), 'no remote sample embeds');
    slider_check(str_contains($html, 'Choose your own media') && str_contains($html, 'A local background'), 'local examples');
    slider_check(isset($GLOBALS['CSSS']['unslider'], $GLOBALS['JAVASCRIPTS']['jquery'], $GLOBALS['JAVASCRIPTS']['unslider']), 'assets');
    foreach (['class="unslider responsive"', 'fluid: true', 'dots: true', 'keys: false', 'delay: 3000', 'speed: 500'] as $token) {
        slider_check(str_contains($html, $token), $token);
    }
    $fixed = slider_render(['pages'=>'slide3,slide1', 'width'=>'640', 'height'=>'240',
        'bgcolor'=>'#123456,#654321', 'buttons'=>'0','keypresses'=>'1', 'delay'=>'0', 'speed'=>'210', 'slider_id'=>'sample_two']);
    foreach (['width: 640px','height: 240px','id="sample_two"','#123456','#654321','fluid: false','dots: false','keys: true','delay: false','speed: 210','balanceheight: false'] as $token) {
        slider_check(str_contains($fixed, $token), $token);
    }
    slider_check(substr_count($fixed, '<li ') === 2 && strpos($fixed, 'shop.jpg') !== false &&
        strpos($fixed, 'shop.jpg') < strpos($fixed, 'sunset.jpg'), 'custom order');
    require_code('comcode');
    $tag = comcode_to_tempcode('[block pages="slide2" width="75%" slider_id="third"]main_unslider[/block]', get_member(), true)->evaluate();
    slider_check(str_contains($tag, 'wood.jpg') && !str_contains($tag, 'shop.jpg') && str_contains($tag, 'width: 75%') && str_contains($tag, 'fluid: true'), 'Comcode');
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
