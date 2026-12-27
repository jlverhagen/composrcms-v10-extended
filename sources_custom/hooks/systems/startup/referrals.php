<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    referrals
 */

/**
 * Hook class.
 */
class Hook_startup_referrals
{
    public function run()
    {
        // A referral URL and an administrator flag are not user consent.
        // Retire the old value at the same scope at which Core wrote it.
        if (isset($_COOKIE['referrer'])) {
            unset($_COOKIE['referrer']);
            if (!headers_sent()) {
                setcookie('referrer', '', array('expires' => time() - 86400, 'path' => get_cookie_path(),
                    'domain' => get_cookie_domain(), 'httponly' => true, 'samesite' => 'Lax'));
            }
        }
    }
}
