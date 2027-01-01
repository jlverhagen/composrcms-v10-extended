<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    community_billboard
 */

/**
 * Hook class.
 */
class Hook_pointstore_community_billboard
{
    /**
     * Standard pointstore item initialisation function.
     */
    public function init()
    {
        require_lang('community_billboard');
    }

    /**
     * Standard pointstore item "shop front" function.
     *
     * @return array The "shop fronts"
     */
    public function info()
    {
        if (!$GLOBALS['SITE_DB']->table_exists('community_billboard')) {
            return array();
        }

        if (get_option('is_on_community_billboard_buy') == '1') {
            $community_billboard_url = build_url(array('page' => '_SELF', 'type' => 'community_billboard', 'id' => 'community_billboard'), '_SELF');

            return array(do_template('POINTSTORE_COMMUNITY_BILLBOARD_2', array('_GUID' => 'c4e067ab5eca19875f8d92a276cfcf05', 'COMMUNITY_BILLBOARD_URL' => $community_billboard_url)));
        }
        return array();
    }

    /**
     * Standard stage of pointstore item purchase.
     *
     * @return Tempcode The UI
     */
    public function community_billboard()
    {
        if (get_option('is_on_community_billboard_buy') !== '1') {
            return new Tempcode();
        }

        require_code('community_billboard');
        $title = get_screen_title('TITLE_NEWCOMMUNITY_BILLBOARD');

        $queue = $GLOBALS['SITE_DB']->query_select_value('community_billboard', 'SUM(days) AS days', array('activation_time' => null));
        if (is_null($queue)) {
            $queue = 0;
        }
        $community_billboard_url = build_url(array('page' => '_SELF', 'type' => '_community_billboard', 'id' => 'community_billboard'), '_SELF');
        $cost = billboard_price(1);
        if ($cost === null) {
            return warn_screen($title, do_lang_tempcode('BILLBOARD_PRICE'));
        }

        return do_template('POINTSTORE_COMMUNITY_BILLBOARD_SCREEN', array('_GUID' => '92d51c5b87745c31397d9165595262d3', 'TITLE' => $title, 'COMMUNITY_BILLBOARD_URL' => $community_billboard_url, 'QUEUE' => integer_format($queue), 'COST' => integer_format($cost)));
    }

    /**
     * Standard stage of pointstore item purchase.
     *
     * @return Tempcode The UI
     */
    public function _community_billboard()
    {
        if (get_option('is_on_community_billboard_buy') !== '1') {
            return new Tempcode();
        }

        require_code('community_billboard');
        $title = get_screen_title('TITLE_NEWCOMMUNITY_BILLBOARD');

        // Build up fields
        require_code('form_templates');
        $fields = new Tempcode();
        $fields->attach(form_input_line_comcode(do_lang_tempcode('MESSAGE'), do_lang_tempcode('MESSAGE_DESCRIPTION'), 'message', '', true));
        $fields->attach(form_input_integer(do_lang_tempcode('NUMBER_DAYS'), do_lang_tempcode('NUMBER_DAYS_DESCRIPTION'), 'days', 1, true));

        $price = billboard_price(1);
        if ($price === null) {
            return warn_screen($title, do_lang_tempcode('BILLBOARD_PRICE'));
        }
        $text = paragraph(do_lang_tempcode('COMMUNITY_BILLBOARD_GUIDE', escape_html(integer_format($price))));

        // Return template
        $post_url = build_url(array('page' => '_SELF', 'type' => '__community_billboard', 'id' => 'community_billboard'), '_SELF');
        return do_template('FORM_SCREEN', array('_GUID' => '3584ba6a16c9a51829dc3b25b58067f6', 'HIDDEN' => '', 'TITLE' => $title, 'ACTION' => do_lang_tempcode('TITLE_NEWCOMMUNITY_BILLBOARD'), 'TEXT' => $text, 'URL' => $post_url, 'SUBMIT_ICON' => 'buttons__proceed', 'SUBMIT_NAME' => do_lang_tempcode('PURCHASE'), 'FIELDS' => $fields));
    }

    /**
     * Standard stage of pointstore item purchase.
     *
     * @return Tempcode The UI
     */
    public function __community_billboard()
    {
        if (get_option('is_on_community_billboard_buy') !== '1') {
            return new Tempcode();
        }

        require_code('community_billboard');
        $title = get_screen_title('TITLE_NEWCOMMUNITY_BILLBOARD');

        $days = billboard_post_days();
        $message = post_param_string('message');
        if (!$days) {
            return warn_screen($title, do_lang_tempcode('COMMUNITY_BILLBOARD_POSITIVE_DAYS'));
        }
        $total = billboard_price($days);
        if ($total === null) {
            return warn_screen($title, do_lang_tempcode('BILLBOARD_PRICE'));
        }
        if (!$GLOBALS['SITE_DB']->table_exists('billboard_orders')) {
            return warn_screen($title, do_lang_tempcode('BILLBOARD_UPGRADE'));
        }
        $member_id = get_member();
        $points_left = available_points($member_id);
        if ($total > 0 && $points_left < $total && !has_privilege($member_id, 'give_points_self')) {
            return warn_screen($title, do_lang_tempcode('COMMUNITY_BILLBOARD_LACK_POINTS', escape_html(integer_format($days)), escape_html(integer_format($total)), array(integer_format($points_left))));
        }

        // The order screen...
        $action = do_lang_tempcode('CONFIRM_COMMUNITY_BILLBOARD', escape_html(integer_format($days)));
        $keep = form_input_hidden('message', $message);
        $keep->attach(form_input_hidden('days', strval($days)));
        $ticket = strval(time()) . '-' . bin2hex(random_bytes(16));
        $keep->attach(form_input_hidden('bb_ticket', $ticket));
        $keep->attach(form_input_hidden('bb_quote', billboard_quote($member_id, $days, $message, $total, $ticket)));
        $proceed_url = build_url(array('page' => '_SELF', 'type' => '___community_billboard', 'id' => 'community_billboard'), '_SELF');

        return do_template('POINTSTORE_CONFIRM_SCREEN', array(
            '_GUID' => 'e2b139122d95af6a1930e84b41609145',
            'TITLE' => $title,
            'KEEP' => $keep,
            'ACTION' => $action,
            'COST' => integer_format($total),
            'POINTS_AFTER' => integer_format($points_left - $total),
            'PROCEED_URL' => $proceed_url,
            'MESSAGE' => comcode_to_tempcode($message),
            'CANCEL_URL' => build_url(array('page' => '_SELF'), '_SELF'),
        ));
    }

    /**
     * Standard stage of pointstore item purchase.
     *
     * @return Tempcode The UI
     */
    public function ___community_billboard()
    {
        if (get_option('is_on_community_billboard_buy') !== '1') {
            return new Tempcode();
        }

        require_code('community_billboard');
        $title = get_screen_title('TITLE_NEWCOMMUNITY_BILLBOARD');

        $member = get_member();
        $message = post_param_string('message');
        $days = billboard_post_days();
        if (!$days) {
            return warn_screen($title, do_lang_tempcode('COMMUNITY_BILLBOARD_POSITIVE_DAYS'));
        }
        $db = $GLOBALS['SITE_DB'];
        if (!$db->table_exists('billboard_orders')) {
            return warn_screen($title, do_lang_tempcode('BILLBOARD_UPGRADE'));
        }
        $ticket = post_param_string('bb_ticket', '');
        $quote = post_param_string('bb_quote', '');
        if (!preg_match('/^([0-9]{10})-[a-f0-9]{32}$/D', $ticket, $parts) || trim($message) === '') {
            return warn_screen($title, do_lang_tempcode('BILLBOARD_REQUOTE'));
        }
        $issued = intval($parts[1]);
        $error = billboard_locked(function () use ($db, $member, $days, $message, $ticket, $issued, $quote) {
            $total = billboard_price($days);
            if ($total === null) {
                return do_lang_tempcode('BILLBOARD_PRICE');
            }
            if (!hash_equals(billboard_quote($member, $days, $message, $total, $ticket), $quote)) {
                return do_lang_tempcode('BILLBOARD_REQUOTE');
            }
            $existing = $db->query_select('billboard_orders', ['*'], ['o_token' => $ticket])[0] ?? null;
            if ($existing !== null) {
                if ($existing['o_member'] !== $member || $existing['o_state'] === 'cancelled') {
                    return do_lang_tempcode('BILLBOARD_REQUOTE');
                }
                return billboard_complete_order($existing) ? null : do_lang_tempcode('BILLBOARD_PENDING');
            }
            if ($issued > time() || $issued < time() - 1800) {
                return do_lang_tempcode('BILLBOARD_REQUOTE');
            }
            billboard_refresh_points($member);
            if ($total && $db->query_select_value_if_there('billboard_orders', 'o_token', ['o_member' => $member, 'o_state' => 'charging']) !== null) {
                return do_lang_tempcode('BILLBOARD_PENDING');
            }
            $before = $total ? points_used($member) : 0;
            if ($total && $before > 2147483647 - $total) {
                return do_lang_tempcode('BILLBOARD_PRICE');
            }
            if ($total) {
                $balance = available_points($member);
                if ($balance < $total && !has_privilege($member, 'give_points_self')) {
                    return do_lang_tempcode('COMMUNITY_BILLBOARD_LACK_POINTS', strval($days), integer_format($total), [integer_format($balance)]);
                }
            }
            $fields = insert_lang_comcode('the_message', $message, 2);
            $order = [
                'o_token' => $ticket, 'o_member' => $member, 'o_days' => $days, 'o_total' => $total,
                'o_time' => time(), 'o_before' => $before, 'o_state' => $total ? 'charging' : 'paid',
                'o_payload' => json_encode($fields, JSON_THROW_ON_ERROR), 'o_message' => $message,
                'o_row' => null, 'o_reviewer' => null,
            ];
            $db->query_insert('billboard_orders', $order);
            if ($total) {
                require_code('points2');
                charge_member($member, $total, do_lang('PURCHASED_COMMUNITY_BILLBOARD') . ' [' . $ticket . ']');
                billboard_refresh_points($member);
                if (points_used($member) !== $before + $total) {
                    return do_lang_tempcode('BILLBOARD_PENDING');
                }
                billboard_order_update($order, 'paid');
            }
            return billboard_complete_order($order) ? null : do_lang_tempcode('BILLBOARD_PENDING');
        });
        if ($error !== null) {
            return warn_screen($title, $error);
        }
        $url = build_url(array('page' => '_SELF', 'type' => 'browse'), '_SELF');
        return redirect_screen($title, $url, do_lang_tempcode('ORDER_COMMUNITY_BILLBOARD_DONE'));
    }
}
