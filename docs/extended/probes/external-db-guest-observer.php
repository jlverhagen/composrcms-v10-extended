<?php
// Temporary read-only observer for the three Guest browse pages on a closed audit site.
class Hook_startup_w15_guest_152
{
    public function run()
    {
        if (($_GET['keep_w15_guest'] ?? '') !== '152' || $_SERVER['REQUEST_METHOD'] !== 'GET' || !running_script('index')) return;
        $page = str_replace('-', '_', get_param_string('page', ''));
        if (!in_array($page, ['login','lost_password','join'], true) || get_param_string('type','') !== 'browse') return;
        if (get_option('site_closed') !== '1' || !is_guest() || get_zone_name() !== '') return;
        $dir = '/home/composr/w15-guest-152/';
        if (!is_file($dir.'active')) return;
        register_shutdown_function(static function () use ($page, $dir) {
            $class = 'Mx_'.$page;
            $method = class_exists($class, false) ? new ReflectionMethod($class,'run') : null;
            $record = [PHP_VERSION, PHP_SAPI, $page, http_response_code(), is_guest(),
                $method !== null && $method->getFileName() === get_file_base().'/pages/modules_custom/'.$page.'.php'];
            file_put_contents($dir.'results.jsonl', json_encode($record)."\n", FILE_APPEND | LOCK_EX);
        });
    }
}
