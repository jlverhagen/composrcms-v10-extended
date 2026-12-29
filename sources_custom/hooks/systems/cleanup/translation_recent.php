<?php
// Only invalidate the disposable cache. Preserve historical translations,
// outstanding approval claims and provider counters.
class Hook_cleanup_translation_recent
{
    public function info()
    {
        if (!$GLOBALS['SITE_DB']->table_exists('translation_recent')) {
            return null;
        }
        return array(
            'title' => do_lang_tempcode('translation_reader:TRANSLATION_RECENT_CACHE'),
            'description' => do_lang_tempcode('translation_reader:TRANSLATION_RECENT_CLEAR'),
            'type' => 'cache',
        );
    }

    public function run()
    {
        $db = $GLOBALS['SITE_DB'];
        if ($db->table_exists('translation_recent')) {
            $db->query_delete('translation_recent', null, 'WHERE r_expires>=0');
        }
        return new Tempcode();
    }
}
