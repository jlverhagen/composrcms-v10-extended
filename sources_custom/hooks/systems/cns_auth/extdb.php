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

/** Interactive authentication for linked Conversr members. */
class Hook_cns_auth_extdb
{
    public function auth($username, $userid, $password_hashed, $password_raw, $cookie_login, $row)
    {
        require_code('external_db');
        if (!$cookie_login && is_string($username) && ($username !== '') && is_string($password_raw) && ($password_raw !== '')) {
            $id = external_db_identify($username, $password_raw, $row);
            if (($id !== null) && ($id === $row['id'])) {
                return null;
            }
        }
        return do_lang_tempcode('MEMBER_INVALID_LOGIN');
    }
}
