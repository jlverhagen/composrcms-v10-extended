<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    newsletter_no_members
 */

/**
 * Hook class.
 */
class Hook_cron_newsletter_no_members
{
    /**
     * Compatibility entry point for installed schedules. Neither daily nor
     * backlog mode can establish the age of an individual subscription.
     */
    public function run()
    {
        return;
    }
}
