<?php
if (PHP_SAPI !== 'fpm-fcgi' || get_db_site() !== 'w15themedebug' || !addon_installed('theme_debug') || get_option('site_closed') !== '1') {
    exit('Private clone only');
}
error_reporting(E_ALL);
set_error_handler(function ($n, $msg, $file, $line) {
    if (error_reporting() & $n) {
        throw new ErrorException($msg, 0, $n, $file, $line);
    }
    return false;
});
try {
    require_code('hooks/systems/page_groupings/theme_debug');
    $hook = new Hook_page_groupings_theme_debug();
    foreach ([false, true] as $docs) {
        $links = $hook->run(null, $docs);
        if (array_column(array_column($links, 2), 0) !== ['theme_debug', 'fix_partial_themewizard_css', 'css_check']
            || $links[2][2][2] !== 'adminzone' || $links[2][3]->evaluate() !== 'Look for unused CSS') {
            throw new RuntimeException('Menu mismatch');
        }
    }
    ob_start();
    require get_file_base() . '/adminzone/pages/minimodules_custom/css_check.php';
    $html = ob_get_clean();
    if (strpos($html, 'CSS analyser') === false || preg_match_all('#<ul>(.*?)</ul>#s', $html, $lists) !== 2) {
        throw new RuntimeException('List markup');
    }
    $values = [$used, $existing];
    foreach ($lists[1] as $list) {
        preg_match_all('#<li>(.*?)</li>#s', $list, $matches);
        $values[] = $matches[1];
    }
    $file = __DIR__ . '/css-' . PHP_MAJOR_VERSION . PHP_MINOR_VERSION . '.json';
    if (!file_put_contents($file, json_encode($values, JSON_THROW_ON_ERROR))) {
        throw new RuntimeException('Result write');
    }
    echo "\nPASS " . json_encode(array_map('count', $values)) . "\n";
} catch (Throwable $e) {
    echo "\nFAIL " . get_class($e) . ' ' . $e->getMessage() . ' ' . basename($e->getFile()) . ':' . $e->getLine() . "\n";
} finally {
    restore_error_handler();
}
