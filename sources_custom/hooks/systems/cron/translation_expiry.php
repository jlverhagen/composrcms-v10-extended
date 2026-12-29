<?php
// Derived translations only. Leave pre-upgrade rows and provider limits alone.
class Hook_cron_translation_expiry
{
    public function run()
    {
        $db = $GLOBALS['SITE_DB'];
        if ($db->table_exists('translation_recent')) {
            $db->query_delete('translation_recent', null, 'WHERE r_expires<=' . strval(time()) . ' ORDER BY r_expires', 250);
        }
    }
}
