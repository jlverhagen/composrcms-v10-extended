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

function init__hooks__systems__ecommerce__usergroup($in = null)
{
    if (empty($in) || !$GLOBALS['SITE_DB']->table_exists('referees_qualified_for')) {
        return $in;
    }
    require_code('referrals');

    return override_str_replace_exactly(
        "cns_add_member_to_group(\$member_id, \$new_group);",
        "
            cns_add_member_to_group(\$member_id, \$new_group);
            if ((\$payment_status === 'Completed') && (floatval(\$myrow['s_cost']) > 0.0) && (trim(strval(\$txn_id)) !== '') && (strval(\$txn_id) !== '-1')) {
                assign_referral_awards(\$member_id, 'usergroup_subscribe', 'subscription:' . strval(\$txn_id), array(\$txn_id, \$purchase_id, \$type_code));
                assign_referral_awards(\$member_id, 'usergroup_subscribe_' . strval(\$usergroup_subscription_id), 'subscription:' . strval(\$txn_id), array(\$txn_id, \$purchase_id, \$type_code));
            }
        ",
        $in
    );
}
