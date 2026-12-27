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

function init__hooks__systems__ecommerce__cart_orders($in = null)
{
    if (empty($in) || !$GLOBALS['SITE_DB']->table_exists('referees_qualified_for')) {
        return $in;
    }

    require_code('referrals');

    return override_str_replace_exactly(
        "purchase_done_staff_mail(intval(\$purchase_id));",
        "
        <ditto>
        \$member_id = \$GLOBALS['SITE_DB']->query_select_value('shopping_order', 'c_member', array('id' => \$purchase_id));
        if ((\$payment_status === 'Completed') && (\$member_id !== null) && (intval(\$purchase_id) > 0)) {
            assign_referral_awards(\$member_id, 'misc_purchase', 'order:' . strval(intval(\$purchase_id)), array(\$txn_id, \$purchase_id, \$type_code));
            \$products = \$GLOBALS['SITE_DB']->query_select('shopping_order_details', array('DISTINCT p_id'), array('order_id' => \$purchase_id), ' AND p_quantity>0 AND p_id>0 ORDER BY p_id');
            foreach (\$products as \$p) {
                assign_referral_awards(\$member_id, 'purchase_' . strval(\$p['p_id']), 'order:' . strval(intval(\$purchase_id)), array(\$txn_id, \$purchase_id, \$type_code));
            }
        }
        ",
        $in
    );
}
