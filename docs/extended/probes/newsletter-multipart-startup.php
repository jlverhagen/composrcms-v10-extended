<?php
/** Owned audit observer. Native global2 CSRF filtering runs before startup hooks. */
class Hook_startup_w15_newsletter_multipart_1212
{
    public function run()
    {
        if (!running_script('index') || (($_GET['keep_w15_multipart_audit'] ?? '') !== '1212')) return;
        $dir='/home/composr/w15-newsletter-multipart-live-20261212';
        $lease=json_decode(file_get_contents($dir.'/lease.json'),true);
        if (empty($lease['enabled'])) return;
        require $dir.'/newsletter-multipart-observer.php';
    }
}
