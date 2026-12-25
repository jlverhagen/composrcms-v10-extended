<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    password_censor
 */

/**
 * Hook class.
 */
class Hook_cron_password_censor
{
    /**
     * Compatibility hook for existing installations and cached hook lists.
     */
    public function run()
    {
        // Manual review only. Leave the legacy scheduler timestamp untouched.
    }
}
