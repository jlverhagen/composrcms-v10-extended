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

function init__cns_join($in = null)
{
    // More referral fields in form
    require_code('referrals');
    $ini_file = get_referral_schemes();
    if ((!isset($ini_file['global']['visible_referrer_field'])) || ($ini_file['global']['visible_referrer_field'] == '1')) {
        $extra_code = "\$fields->attach(get_referrer_field(true));";
    } else {
        $extra_code = "\$hidden->attach(get_referrer_field(false));";
    }
    $in = override_str_replace_exactly(
        "/*PSEUDO-HOOK: cns_join_form special fields*/",
        $extra_code,
        $in
    );

    // Keep the invite-only admission check in Core. Delay consumption until
    // member creation succeeds. Re-registration must not replace attribution.
    $in = override_str_replace_exactly(
        "\$GLOBALS['FORUM_DB']->query_update('f_invites', array('i_taken' => 1), array('i_email_address' => \$email_address, 'i_taken' => 0), '', 1);",
        "/* Consumed after successful signup. */",
        $in
    );
    $in = override_str_replace_exactly(
        "\$member_id = cns_make_member(",
        "\$referral_created = true; <ditto>",
        $in
    );
    $in = override_str_replace_exactly(
        "/*PSEUDO-HOOK: cns_join_actual ends*/",
        "if (!empty(\$referral_created) && \$invites_if_enabled) {
            require_code('referrals');
            \$settings = get_referral_schemes();
            \$visible = ((\$settings['global']['visible_referrer_field'] ?? '1') === '1');
            referral_register_origin(\$member_id, \$email_address, \$visible ? post_param_string('referrer', '') : '');
            assign_referral_awards(\$member_id, 'join');
        }",
        $in
    );

    return $in;
}

function get_referrer_field($visible)
{
    if (!$visible) {
        return new Tempcode();
    }
    require_lang('referrals');
    require_code('referrals');
    $candidate = referral_candidate(get_param_string('keep_referrer', ''), true);
    return form_input_username(do_lang_tempcode('TYPE_REFERRER'), do_lang_tempcode('DESCRIPTION_TYPE_REFERRER'), 'referrer',
        ($candidate === null) ? '' : $candidate['m_username'], false, true);
}
