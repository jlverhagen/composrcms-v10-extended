<?php
/** Owned audit observer. Native global2 CSRF filtering runs before startup hooks. */
class Hook_startup_w15_newsletter_route_1211
{
    public function run()
    {
        if (!running_script('index') || (($_GET['keep_w15_route_audit'] ?? '') !== '1211')) return;
        $dir='/home/composr/w15-newsletter-route-live-20261211';
        $lease=json_decode(file_get_contents($dir.'/lease.json'),true);
        if (empty($lease['enabled'])) return;
        require $dir.'/newsletter-route-observer.php';
    }
}
