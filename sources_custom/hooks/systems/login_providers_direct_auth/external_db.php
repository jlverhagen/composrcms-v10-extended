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
class Hook_login_providers_direct_auth_external_db
{
    /**
     * Find if the given member ID and password is valid. If username is null, then the member ID is used instead.
     * All authorisation, cookies, and form-logins, are passed through this function.
     * Some forums do cookie logins differently, so a Boolean is passed in to indicate whether it is a cookie login.
     *
     * @param  ?SHORT_TEXT $username The member username (null: don't use this in the authentication - but look it up using the ID if needed)
     * @param  ?MEMBER $userid The member ID (null: use member name)
     * @param  SHORT_TEXT $password_hashed The md5-hashed password
     * @param  string $password_raw The raw password
     * @param  boolean $cookie_login Whether this is a cookie login, determines how the hashed password is treated for the value passed in
     * @return ?array A map of 'id' and 'error'. If 'id' is null, an error occurred and 'error' is set (null: no action by this hook)
     */
    public function try_login($username, $userid, $password_hashed, $password_raw, $cookie_login = false)
    {
        if ($cookie_login || ($userid !== null) || !is_string($username) || ($username === '') || !is_string($password_raw) || ($password_raw === '')) {
            return null;
        }
        require_code('external_db');
        $id = external_db_identify($username, $password_raw, null);
        if ($id === null) {
            return null;
        }

        // Even new and renamed accounts must pass Conversr's local checks.
        return $GLOBALS['FORUM_DRIVER']->forum_authorise_login($username, $id, $password_hashed, $password_raw, false);
    }
}
