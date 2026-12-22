<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    external_db_login
 */

/**
 * Hook class.
 */
class Hook_upon_login_external_db
{
    /**
     * Standard upon login hook.
     *
     * @param  boolean $new_attempt Whether it is a new login attempt.
     * @param  string $username Username.
     * @param  ?MEMBER $member Member ID of already-confirmed login.
     */
    public function run($new_attempt, $username, $member)
    {
        // Never synchronise by name after an unrelated local sign-in.
        // The dedicated provider performs its own verified profile updates.
    }
}
