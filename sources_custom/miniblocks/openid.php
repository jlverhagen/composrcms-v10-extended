<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    openid
 */

i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

// Keep the legacy provider's manual POST contract, independent of JavaScript.
$url = build_url(array('page' => ''), '');
echo '
    <form title="Legacy OpenID" method="post" action="' . escape_html($url->evaluate()) . '" id="openid_manual" autocomplete="on">
        ' . static_evaluate_tempcode(symbol_tempcode('INSERT_SPAMMER_BLACKHOLE')) . '
        <p><strong>Legacy OpenID (Development)</strong> is for existing users with a compatible OpenID provider.</p>
        <label for="openid_identifier">OpenID identifier</label>
        <input id="openid_identifier" name="openid_identifier" type="text" size="20" value="" required="required" />
        <input type="submit" value="Continue with OpenID" />
    </form>
';
