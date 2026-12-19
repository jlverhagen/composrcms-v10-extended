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

// Both Pointstore hooks ship together. Core records transactions by ID and
// timestamp, so a later delivery can still reach the same callback.
function pointstore_begin_fulfilment($hook, $member, $type_code, $txn_id)
{
    if ((!is_string($txn_id)) || (trim($txn_id) === '') || (strval(intval($member)) !== strval($member)) || (intval($member) <= 0) || is_guest(intval($member))) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    $db = $GLOBALS['SITE_DB'];
    $key = array('the_name' => 'pstore_tx_' . hash('sha256', $txn_id));
    $identity = $type_code . ':' . strval($member);
    $done = 'complete:' . $identity;
    $prior = $db->query_select_value_if_there('values_elective', 'the_value', $key);
    if ($prior === $done) {
        return null;
    }
    if ($prior !== null) {
        throw new RuntimeException('Pointstore transaction pending or identity mismatch. Reconcile before retrying.');
    }

    $availability = $hook->is_available($type_code, intval($member));
    if ((!in_array($availability, array(ECOMMERCE_PRODUCT_AVAILABLE, ECOMMERCE_PRODUCT_ALREADY_HAS), true)) || ($GLOBALS['FORUM_DRIVER']->get_username(intval($member)) === null)) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }

    // Insert only. Never replace another worker's claim on non-transactional sites.
    $token = 'pending:' . $identity . ':' . bin2hex(random_bytes(16));
    $db->query_insert('values_elective', $key + array('the_value' => $token, 'date_and_time' => time()), false, true);
    $owner = $db->query_select_value_if_there('values_elective', 'the_value', $key);
    if ($owner === $done) {
        return null;
    }
    if ($owner !== $token) {
        throw new RuntimeException('Pointstore could not confirm exclusive transaction ownership.');
    }
    // A second paid transaction cannot become a free renewal on a later retry.
    if ($availability === ECOMMERCE_PRODUCT_ALREADY_HAS) {
        throw new RuntimeException('Pointstore entitlement already held. Reconcile the pending payment.');
    }
    return array($key, $token, $done);
}

function pointstore_finish_fulfilment($claim)
{
    list($key, $token, $done) = $claim;
    $db = $GLOBALS['SITE_DB'];
    $db->query_update('values_elective', array('the_value' => $done), $key + array('the_value' => $token));
    if ($db->query_select_value_if_there('values_elective', 'the_value', $key) !== $done) {
        throw new RuntimeException('Pointstore fulfilment needs reconciliation.');
    }
}

// Different payment IDs can compete for the same entitlement. Use a short
// insert-only lock and re-read ownership under it. Never steal a stale lock.
function pointstore_lock_entitlement($identity, $claim)
{
    $db = $GLOBALS['SITE_DB'];
    $key = array('the_name' => 'pstore_lock_' . hash('sha256', serialize($identity)));
    $lock = $key + array('the_value' => $claim[1]);
    // Allow unrelated purchases in the same scope to finish. Never wait on mail.
    for ($attempt = 0; $attempt < 21; $attempt++) {
        if ($attempt > 0) {
            usleep(10000);
        }
        $db->query_insert('values_elective', $lock + array('date_and_time' => time()), false, true);
        if ($db->query_select_value_if_there('values_elective', 'the_value', $key) === $claim[1]) {
            return $lock;
        }
    }
    throw new RuntimeException('Pointstore entitlement busy or unavailable. Reconcile the pending payment.');
}

function pointstore_record_sale($member, $type, $title, $id)
{
    $sale = array(
        'date_and_time' => time(),
        'memberid' => $member,
        'purchasetype' => $type,
        'details' => $title,
        'details2' => strval($id),
    );
    $sale_id = $GLOBALS['SITE_DB']->query_insert('sales', $sale, true);
    if (intval($sale_id) <= 0) {
        throw new RuntimeException('Pointstore sale unconfirmed. Reconcile the pending payment.');
    }
    return $sale_id;
}

/**
 * Handling of a purchased custom product.
 *
 * @param  ID_TEXT $purchase_id The purchase ID.
 * @param  array $details Details of the product.
 * @param  ID_TEXT $type_code The product codename.
 * @param  ID_TEXT $payment_status Payment state supplied by the dispatcher
 * @param  ID_TEXT $txn_id Transaction identifier
 */
function handle_custom_purchase($purchase_id, $details, $type_code, $payment_status, $txn_id)
{
    if ($payment_status !== 'Completed') {
        return;
    }

    $id = intval(substr($type_code, strlen('CUSTOM_')));

    if (($id <= 0) || ($type_code !== 'CUSTOM_' . strval($id))) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    $claim = pointstore_begin_fulfilment(new Hook_ecommerce_custom(), $purchase_id, $type_code, $txn_id);
    if ($claim === null) {
        return;
    }
    $purchase_id = intval($purchase_id);

    $rows = $GLOBALS['SITE_DB']->query_select('pstore_customs', array('id', 'c_title', 'c_cost', 'c_one_per_member', 'c_mail_subject', 'c_mail_body'), array('id' => $id, 'c_enabled' => 1));
    if (!array_key_exists(0, $rows)) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    $row = $rows[0];

    $c_title = get_translated_text($row['c_title']);

    $lock = null;
    if ($row['c_one_per_member'] == 1) {
        $lock = pointstore_lock_entitlement(array('custom', $purchase_id, $id), $claim);
    }
    try {
        if (($lock !== null) && ((new Hook_ecommerce_custom())->is_available($type_code, $purchase_id) !== ECOMMERCE_PRODUCT_AVAILABLE)) {
            throw new RuntimeException('Pointstore custom item no longer available. Reconcile the pending payment.');
        }
        $sale_id = pointstore_record_sale($purchase_id, 'PURCHASE_CUSTOM_PRODUCT', $c_title, $id);
    } finally {
        if ($lock !== null) {
            $GLOBALS['SITE_DB']->query_delete('values_elective', $lock);
        }
    }

    require_lang('pointstore');
    require_code('notifications');
    $subject = do_lang('MAIL_REQUEST_CUSTOM', comcode_escape($c_title), null, null, get_site_default_lang());
    $username = $GLOBALS['FORUM_DRIVER']->get_username($purchase_id);
    $message_raw = do_notification_lang('MAIL_REQUEST_CUSTOM_BODY', comcode_escape($c_title), $username, null, get_site_default_lang());
    dispatch_notification('pointstore_request_custom', 'custom' . strval($id) . '_' . strval($sale_id), $subject, $message_raw, null, null, 3, true);

    // Email member
    require_code('mail');
    $row = $rows[0];
    $subject_line = get_translated_text($row['c_mail_subject']);
    if ($subject_line != '') {
        $message_raw = get_translated_text($row['c_mail_body']);
        $email = $GLOBALS['FORUM_DRIVER']->get_member_email_address($purchase_id);
        $to_name = $GLOBALS['FORUM_DRIVER']->get_username($purchase_id, true);
        mail_wrap($subject_line, $message_raw, array($email), $to_name, '', '', 3, null, false, null, true);
    }
    pointstore_finish_fulfilment($claim);
}

/**
 * Points Store product hook.
 */
class Hook_ecommerce_custom
{
    /**
     * Get the products handled by this eCommerce hook.
     *
     * @return array A map of product name to list of product details.
     */
    public function get_products()
    {
        $ppc = floatval(get_option('points_per_currency_unit'));
        if ($ppc <= 0.0) {
            return array();
        }

        $rows = $GLOBALS['SITE_DB']->query_select('pstore_customs', array('*'), array('c_enabled' => 1));

        $products = array();
        foreach ($rows as $row) {
            if ($row['c_cost'] > 0) {
                $cost = floatval($row['c_cost']) / $ppc;
                $products['CUSTOM_' . strval($row['id'])] = array(
                    PRODUCT_PURCHASE_WIZARD,
                    float_to_raw_string($cost),
                    'handle_custom_purchase',
                    array(),
                    get_translated_text($row['c_title']),
                    get_option('currency'),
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
        if (is_guest($member)) {
            return ECOMMERCE_PRODUCT_NO_GUESTS;
        }

        $id = intval(substr($type_code, strlen('CUSTOM_')));

        $rows = $GLOBALS['SITE_DB']->query_select('pstore_customs', array('*'), array('id' => $id), '', 1);
        if (array_key_exists(0, $rows)) {
            $row = $rows[0];

            if (($row['c_enabled'] != 1) || ($row['c_cost'] <= 0) || (floatval(get_option('points_per_currency_unit')) <= 0.0)) {
                return ECOMMERCE_PRODUCT_DISABLED;
            }

            if ($row['c_one_per_member'] == 1) {
                // Test to see if it's been bought
                $test = $GLOBALS['SITE_DB']->query_select_value_if_there('sales', 'id', array('purchasetype' => 'PURCHASE_CUSTOM_PRODUCT', 'details2' => strval($rows[0]['id']), 'memberid' => $member));
                if (!is_null($test)) {
                    return ECOMMERCE_PRODUCT_ALREADY_HAS;
                }
            }

            return ECOMMERCE_PRODUCT_AVAILABLE;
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
        $id = intval(substr($type_code, strlen('CUSTOM_')));

        $rows = $GLOBALS['SITE_DB']->query_select('pstore_customs', array('*'), array('id' => $id), '', 1);
        if (array_key_exists(0, $rows)) {
            $row = $rows[0];
            return get_translated_tempcode('pstore_customs', $row, 'c_description');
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
