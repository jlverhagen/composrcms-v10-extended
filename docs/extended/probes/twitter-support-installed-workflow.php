<?php
// Closed private FPM clone only, with networking disabled.
if (!isset($dir) || __DIR__ !== $dir || !addon_installed('twitter_support') || get_option('site_closed') !== '1') exit('fixture');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
function twitter_check($ok, $name) {
    if (!$ok) throw new RuntimeException($name);
    echo "PASS $name\n";
}
try {
    require_lang('twitter');
    require_code('hooks/systems/page_groupings/twitter');
    require_code('hooks/systems/syndication/twitter');
    $menu = (new Hook_page_groupings_twitter())->run()[0];
    twitter_check($menu[2][0] === 'twitter_oauth' && $menu[2][2] === 'adminzone' && $menu[3]->evaluate() === 'Twitter syndication', 'navigation');
    $hook = new Hook_syndication_twitter();
    twitter_check(extension_loaded('curl') && $hook->get_service_name() === 'Twitter', 'service');
    foreach (['twitter_api_key', 'twitter_api_secret'] as $key) {
        $GLOBALS['CONFIG_OPTIONS_CACHE'][$key]['_cached_string_value'] = '';
        twitter_check(get_option($key) === '', $key);
    }
    twitter_check(!$hook->is_available() && !$hook->syndicate_site_activity([]), 'site disabled');
    twitter_check(!$hook->syndicate_user_activity(987654321, []), 'member disabled');
    $GLOBALS['CONFIG_OPTIONS_CACHE']['twitter_api_key']['_cached_string_value'] = 'fixture';
    twitter_check($hook->is_available(), 'key recognized');
    ob_start();
    require __DIR__.'/site/adminzone/pages/minimodules_custom/twitter_oauth.php';
    $html = ob_get_clean();
    twitter_check(preg_match('/admin[-_]config/', $html) && str_contains($html, 'COMPOSR_APIS') && str_contains($html, 'Twitter configuration'), 'missing secret setup');
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
