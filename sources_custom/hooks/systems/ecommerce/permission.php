<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    pointstore_to_main
 */

// Return false for invalid terms, null for unlimited access, or a new expiry.
// Keep the deadline representable by the stock MySQL unsigned TIME column.
function pointstore_permission_expiry($hours, $now)
{
    if (($hours === null) || ($hours === 400000) || ($hours === '400000')) {
        return null;
    }
    if ((!is_int($hours) && !is_string($hours)) || (strval(intval($hours)) !== strval($hours)) || (intval($hours) <= 0) || (intval($hours) > intdiv(min(PHP_INT_MAX, 4294967295) - $now, 3600))) {
        return false;
    }
    return $now + intval($hours) * 3600;
}

// the_value is not part of the privilege primary key. Read it separately
// so a member-specific denial can never be mistaken for an absent grant.
function pointstore_permission_state($table, $map, $now)
{
    $fields = array('active_until');
    if ($table === 'member_privileges') {
        unset($map['the_value']);
        $fields[] = 'the_value';
    }
    $rows = $GLOBALS['SITE_DB']->query_select($table, $fields, $map, '', 1);
    if (!isset($rows[0])) {
        return array(ECOMMERCE_PRODUCT_AVAILABLE, null);
    }
    if (($table === 'member_privileges') && (strval($rows[0]['the_value']) !== '1')) {
        return array(ECOMMERCE_PRODUCT_PROHIBITED, null);
    }
    $until = $rows[0]['active_until'];
    if (($until === null) || ($until > $now)) {
        return array(ECOMMERCE_PRODUCT_ALREADY_HAS, null);
    }
    return array(ECOMMERCE_PRODUCT_AVAILABLE, $until);
}

/**
 * Handling of a purchased permission.
 *
 * @param  ID_TEXT $purchase_id The purchase ID.
 * @param  array $details Details of the product.
 * @param  ID_TEXT $type_code The product codename.
 * @param  ID_TEXT $payment_status Payment state supplied by the dispatcher
 * @param  ID_TEXT $txn_id Transaction identifier
 */
function handle_permission_purchase($purchase_id, $details, $type_code, $payment_status, $txn_id)
{
    if ($payment_status !== 'Completed') {
        return;
    }

    $id = intval(substr($type_code, strlen('PERMISSION_')));

    if (($id <= 0) || ($type_code !== 'PERMISSION_' . strval($id))) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    require_code('hooks/systems/ecommerce/custom');
    $claim = pointstore_begin_fulfilment(new Hook_ecommerce_permission(), $purchase_id, $type_code, $txn_id);
    if ($claim === null) {
        return;
    }
    $purchase_id = intval($purchase_id);

    $rows = $GLOBALS['SITE_DB']->query_select('pstore_permissions', array('*'), array('id' => $id, 'p_enabled' => 1), '', 1);
    if (!array_key_exists(0, $rows)) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }

    $member = $purchase_id;

    $row = $rows[0];

    $map = get_sales_permission_map($row, $member);
    $table = $row['p_type'];
    pointstore_confirm_quote($row['p_cost'], $details);
    $title = get_translated_text($row['p_title']);
    // Two products may point at the same underlying member permission.
    // Serialize by member and table so SQL collation aliases share a lock.
    $lock = pointstore_lock_entitlement(array($table, $member), $claim);
    try {
        $now = time();
        $expiry = pointstore_permission_expiry($row['p_hours'], $now);
        list($status, $previous) = pointstore_permission_state($table, $map, $now);
        if (($expiry === false) || ($row['p_cost'] <= 0) || ($status !== ECOMMERCE_PRODUCT_AVAILABLE)) {
            throw new RuntimeException('Pointstore permission changed during payment. Reconcile before retrying.');
        }

        $db = $GLOBALS['SITE_DB'];
        $term = array('active_until' => $expiry);
        if ($previous === null) {
            $db->query_insert($table, $map + $term);
        } else {
            // Compare the full identity, existing allow flag and old deadline.
            // Do not overwrite a concurrent extension, removal or revocation.
            $changed = $db->query_update($table, $term, $map + array('active_until' => $previous), '', null, null, true);
            if ($changed !== 1) {
                throw new RuntimeException('Pointstore renewal could not be confirmed. Reconcile before retrying.');
            }
        }
        require_code('permissions');
        clear_permissions_runtime_cache();
        pointstore_record_sale($member, 'PURCHASE_PERMISSION_PRODUCT', $title, $id);
        // Only a new, finite grant from a provider checkout can be identified
        // independently of earlier terms. Bind the exact deadline and target.
        if (isset($details['pointstore_provider']) && ($previous === null) && ($expiry !== null)) {
            $key = array('the_name' => 'pstore_grant_' . hash('sha256', $txn_id));
            $proof = hash('sha256', serialize(array($details['pointstore_provider'], $type_code, $table, $map, $expiry, $details[1], $details[5])));
            $db->query_insert('values_elective', $key + array('the_value' => $proof, 'date_and_time' => $now));
        }
    } finally {
        $GLOBALS['SITE_DB']->query_delete('values_elective', $lock);
    }

    // Email member
    require_code('mail');
    $subject_line = get_translated_text($row['p_mail_subject']);
    if ($subject_line != '') {
        $message_raw = get_translated_text($row['p_mail_body']);
        $email = $GLOBALS['FORUM_DRIVER']->get_member_email_address($member);
        $to_name = $GLOBALS['FORUM_DRIVER']->get_username($member, true);
        mail_wrap($subject_line, $message_raw, array($email), $to_name, '', '', 3, null, false, null, true);
    }
    pointstore_finish_fulfilment($claim);
}

// Called after recording a verified full adjustment. Expire only an unchanged
// grant from this exact checkout. The conditional write protects later edits.
function pointstore_expire_refunded_grant($charge)
{
    $db = $GLOBALS['SITE_DB'];
    $id = $charge['id'];
    $code = $charge['t_type_code'];
    $member = intval($charge['t_purchase_id']);
    $proof = $db->query_select_value_if_there('values_elective', 'the_value', array('the_name' => 'pstore_grant_' . hash('sha256', $id)));
    if (($proof === null) || ($db->query_select_value_if_there('values_elective', 'the_value', array('the_name' => 'pstore_tx_' . hash('sha256', $id))) !== 'complete:' . $code . ':' . strval($member))) {
        return false;
    }
    $rows = $db->query_select('pstore_permissions', array('*'), array('id' => intval(substr($code, 11))), '', 1);
    if (!isset($rows[0]) || !in_array($rows[0]['p_type'], array('member_privileges', 'member_category_access', 'member_page_access', 'member_zone_access'), true)) {
        return false;
    }
    $table = $rows[0]['p_type'];
    $map = get_sales_permission_map($rows[0], $member);
    require_code('hooks/systems/ecommerce/custom');
    $lock = pointstore_lock_entitlement(array($table, $member), array(null, 'refund:' . bin2hex(random_bytes(16))));
    try {
        $grants = $db->query_select($table, array('active_until'), $map, '', 2);
        $expiry = intval($grants[0]['active_until'] ?? 0);
        $expected = hash('sha256', serialize(array($charge['t_via'], $code, $table, $map, $expiry, ecommerce_pointstore_amount($charge['t_amount']), $charge['t_currency'])));
        if ((count($grants) !== 1) || ($expiry <= time()) || ($expected !== $proof)) {
            return false;
        }
        $changed = $db->query_update($table, array('active_until' => time() - 1), $map + array('active_until' => $expiry), '', null, null, true);
        if ($changed !== 1) {
            return false;
        }
        require_code('permissions');
        clear_permissions_runtime_cache();
        return true;
    } finally {
        $db->query_delete('values_elective', $lock);
    }
}

/**
 * Get a database map for our permission row.
 *
 * @param  array $row Map row of item
 * @param  MEMBER $member Member ID
 * @return array Permission map row
 */
function get_sales_permission_map($row, $member)
{
    $map = array('member_id' => $member);
    switch ($row['p_type']) {
        case 'member_privileges':
            $map['privilege'] = $row['p_privilege'];
            $map['the_page'] = $row['p_page'];
            $map['module_the_name'] = $row['p_module'];
            $map['category_name'] = $row['p_category'];
            $map['the_value'] = '1';
            break;
        case 'member_category_access':
            $map['module_the_name'] = $row['p_module'];
            $map['category_name'] = $row['p_category'];
            break;
        case 'member_page_access':
            $map['zone_name'] = $row['p_zone'];
            $map['page_name'] = $row['p_page'];
            break;
        case 'member_zone_access':
            $map['zone_name'] = $row['p_zone'];
            break;
        default:
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    return $map;
}

/**
 * Points Store product hook.
 */
class Hook_ecommerce_permission
{
    /**
     * Get the products handled by this eCommerce hook.
     *
     * @return array A map of product name to list of product details.
     */
    public function get_products()
    {
        require_code('hooks/systems/ecommerce/custom');
        $rows = $GLOBALS['SITE_DB']->query_select('pstore_permissions', array('*'), array('p_enabled' => 1));

        $products = array();
        foreach ($rows as $row) {
            $quote = pointstore_money_quote($row['p_cost']);
            if (($quote !== null) && (pointstore_permission_expiry($row['p_hours'], time()) !== false) && in_array($row['p_type'], array('member_privileges', 'member_category_access', 'member_page_access', 'member_zone_access'), true)) {
                $products['PERMISSION_' . strval($row['id'])] = array(
                    PRODUCT_PURCHASE_WIZARD,
                    $quote[0],
                    'handle_permission_purchase',
                    array(),
                    get_translated_text($row['p_title']),
                    $quote[1],
                );
            }
        }

        return $products;
    }

    /**
     * Whether this product is available.
     *
     * @return integer The availability code (a ECOMMERCE_PRODUCT_* constant).
     */
    public function is_available($type_code, $member)
    {
        require_code('hooks/systems/ecommerce/custom');
        if (is_guest($member)) {
            return ECOMMERCE_PRODUCT_NO_GUESTS;
        }

        $id = intval(substr($type_code, strlen('PERMISSION_')));

        $rows = $GLOBALS['SITE_DB']->query_select('pstore_permissions', array('*'), array('id' => $id), '', 1);
        if (array_key_exists(0, $rows)) {
            $row = $rows[0];

            if ((pointstore_permission_expiry($row['p_hours'], time()) === false) || ($row['p_enabled'] != 1) || (pointstore_money_quote($row['p_cost']) === null)) {
                return ECOMMERCE_PRODUCT_DISABLED;
            }

            $map = get_sales_permission_map($row, $member);
            list($status,) = pointstore_permission_state($row['p_type'], $map, time());
            return $status;
        }

        return ECOMMERCE_PRODUCT_MISSING;
    }

    /**
     * Get the message for use in the purchase wizard.
     *
     * @param  string $type_code The product in question.
     * @return Tempcode The message.
     */
    public function get_message($type_code)
    {
        $id = intval(substr($type_code, strlen('PERMISSION_')));

        $rows = $GLOBALS['SITE_DB']->query_select('pstore_permissions', array('*'), array('id' => $id), '', 1);
        if (array_key_exists(0, $rows)) {
            $row = $rows[0];
            return get_translated_tempcode('pstore_permissions', $row, 'p_description');
        }
        return new Tempcode();
    }

    /**
     * Get fields that need to be filled in in the purchase wizard.
     *
     * @return ?array The fields and message text (null: none).
     */
    public function get_needed_fields()
    {
        return null;
    }
}
