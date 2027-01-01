<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    composer
 */

/**
 * Hook class.
 */
class Hook_startup_composer
{
    public function run()
    {
        $loader = get_file_base() . '/vendor/autoload.php';
        if (!is_file($loader)) {
            return;
        }
        if (!is_readable($loader)) {
            error_log('Composr Composer bridge: unreadable root vendor/autoload.php');
            return;
        }

        // Never replay a partially initialised loader within this request.
        static $attempted = array();
        if (isset($attempted[$loader])) {
            return;
        }
        $attempted[$loader] = true;
        try {
            require_once $loader;
        } catch (Throwable $error) {
            // Keep bootstrap available without logging dependency paths or exception text.
            error_log('Composr Composer bridge: root loader failed (' . get_class($error) . ')');
        }
    }
}
