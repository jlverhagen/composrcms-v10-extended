<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    giftr
 */

/**
 * Hook class.
 */
class Hook_pointstore_giftr
{
    /**
     * Standard pointstore item initialisation function.
     */
    public function init()
    {
        require_lang('giftr');
    }

    /**
     * Standard pointstore item initialisation function.
     *
     * @return array The "shop fronts"
     */
    public function info()
    {
        if (!$GLOBALS['SITE_DB']->table_exists('giftr')) {
            return array();
        }

        $class = str_replace('hook_pointstore_', '', strtolower(get_class($this)));

        $next_url = build_url(array('page' => '_SELF', 'type' => 'action', 'id' => $class), '_SELF');
        return array(do_template('POINTSTORE_' . strtoupper($class), array('NEXT_URL' => $next_url)));
    }

    /**
     * Standard interface stage of pointstore item purchase.
     *
     * @return Tempcode The UI
     */
    public function action()
    {
        require_code('database_action');
        $class = str_replace('hook_pointstore_', '', strtolower(get_class($this)));

        $title = get_screen_title('GIFTR_TITLE');

        require_code('form_templates');

        $map = array('enabled' => 1);
        $category = either_param_string('category', '');
        if ($category != '') {
            $map['category'] = $category;
        }

        $max_rows = $GLOBALS['SITE_DB']->query_select_value('giftr', 'COUNT(*)', $map, 'AND price>=0');

        $max = get_param_integer('gifts_max', 20);
        $start = get_param_integer('gifts_start', 0);
        require_code('templates_pagination');
        $pagination = pagination(do_lang_tempcode('GIFTR_TITLE'), $start, 'gifts_start', $max, 'gifts_max', $max_rows, true);

        $rows = $GLOBALS['SITE_DB']->query_select('giftr g', array('*', '(SELECT COUNT(*) FROM ' . $GLOBALS['SITE_DB']->get_table_prefix() . 'members_gifts m WHERE m.gift_id=g.id) AS popularity'), $map, 'AND price>=0 ORDER BY popularity DESC', $max, $start);
        $username = get_param_string('username', '');
        $gifts = array();
        foreach ($rows as $gift) {
            $gift_url = build_url(array('page' => 'pointstore', 'type' => 'action_done', 'id' => 'giftr', 'gift' => $gift['id'], 'username' => $username), '_SEARCH');

            $image_url = '';
            if (is_file(get_custom_file_base() . '/' . rawurldecode($gift['image']))) {
                $image_url = get_custom_base_url() . '/' . $gift['image'];
            }

            $gifts[] = array(
                'NAME' => $gift['name'],
                'PRICE' => integer_format($gift['price']),
                'POPULARITY' => integer_format($gift['popularity']),
                'GIFT_URL' => $gift_url,
                'IMAGE_URL' => $image_url,
            );
        }

        $categories = collapse_1d_complexity('category', $GLOBALS['SITE_DB']->query_select('giftr', array('DISTINCT category'), array('enabled' => 1), 'AND price>=0 ORDER BY category'));

        $tpl = do_template('POINTSTORE_GIFTR_GIFTS', array('_GUID' => '5ff1ea34d0a71d50532e9b906879b72f', 'TITLE' => $title, 'GIFTS' => $gifts, 'PAGINATION' => $pagination, 'CATEGORY' => $category, 'CATEGORIES' => $categories));

        require_code('templates_internalise_screen');
        return internalise_own_screen($tpl);
    }

    /**
     * Standard actualisation stage of pointstore item purchase.
     *
     * @return Tempcode The UI
     */
    public function action_done()
    {
        $gift = giftr_purchase_item(get_param_integer('gift', 0));
        $revision = giftr_sender_revision();
        $hidden = new Tempcode();
        $hidden->attach(form_input_hidden('gift', strval($gift['id'])));
        $hidden->attach(form_input_hidden('giftr_quote', giftr_quote($gift, $revision, generate_csrf_token())));

        $title = get_screen_title('GIFTR_TITLE');

        require_code('form_templates');
        $fields = new Tempcode();

        $fields->attach(form_input_username(do_lang_tempcode('TO_USERNAME'), do_lang_tempcode('MEMBER_TO_GIVE'), 'username', get_param_string('username', ''), true));

        $fields->attach(form_input_text(do_lang_tempcode('MESSAGE'), do_lang_tempcode('DESCRIPTION_GIFT_MESSAGE'), 'gift_message', '', true));

        $fields->attach(form_input_tick(do_lang_tempcode('ANON'), do_lang_tempcode('DESCRIPTION_ANONYMOUS'), 'anonymous', false));

        $submit_name = do_lang_tempcode('SEND_GIFT');
        $text = paragraph(do_lang_tempcode('GIFTR_OFFER', escape_html($gift['name']), integer_format($gift['price'])));
        $text->attach(paragraph(do_lang_tempcode('CHOOSE_MEMBER')));

        $post_url = build_url(array('page' => 'pointstore', 'type' => 'action_done2', 'id' => 'giftr'), '_SEARCH');

        return do_template('FORM_SCREEN', array('_GUID' => '0d2878fbba63b22f7225a05ec2672537', 'SKIP_WEBSTANDARDS' => true, 'STAFF_HELP_URL' => '', 'HIDDEN' => $hidden, 'TITLE' => $title, 'FIELDS' => $fields, 'TEXT' => $text, 'SUBMIT_ICON' => 'buttons__proceed', 'SUBMIT_NAME' => $submit_name, 'URL' => $post_url));
    }

    /**
     * Standard actualisation stage of pointstore item purchase.
     *
     * @return Tempcode The UI
     */
    public function action_done2()
    {
        $token = post_param_string('csrf_token', '');
        if (cms_srv('REQUEST_METHOD') !== 'POST' || $token === '') {
            warn_exit(do_lang_tempcode('EVIL_POSTED_FORM_NO_TOKEN_HACK'));
        }
        $title = get_screen_title('GIFTR_TITLE');
        $member_id = get_member();
        $from_member = $member_id;
        $gift_id = post_param_integer('gift', 0);
        $to_member = post_param_string('username', '');
        $gift_message = post_param_string('gift_message', '');
        $anonymous = post_param_integer('anonymous', 0);
        $members = $GLOBALS['FORUM_DB']->query_select('f_members', array('id'), array('m_username' => $to_member), '', 1);
        if (!isset($members[0]) || is_guest($members[0]['id'])) {
            warn_exit(do_lang_tempcode('MEMBER_NO_EXIST'));
        }
        $to_member_id = $members[0]['id'];
        $db = $GLOBALS['SITE_DB'];
        $revision = giftr_sender_revision();
        $gift = giftr_purchase_item($gift_id);
        if (!in_array($anonymous, array(0, 1), true) ||
            !hash_equals(giftr_quote($gift, $revision, $token), post_param_string('giftr_quote', ''))) {
            warn_exit(do_lang_tempcode('GIFTR_STALE'));
        }
        unset($GLOBALS['TOTAL_POINTS_CACHE'][$member_id], $GLOBALS['POINTS_USED_CACHE'][$member_id], $GLOBALS['POINT_INFO_CACHE'][$member_id]);
        if ($gift['price'] > available_points($member_id)) {
            warn_exit(do_lang_tempcode('CANT_AFFORD'));
        }

        // Claim the exact sender revision used for the balance check. All earlier
        // forms become stale, including other tabs and simultaneous submissions.
        require_code('points2');
        $key = array('the_name' => 'giftr_sender_' . strval($member_id));
        $owner = 'busy_' . bin2hex(random_bytes(16));
        $claim = array('the_value' => $owner, 'date_and_time' => time());
        if ($revision === null) {
            $db->query_insert('values_elective', $key + $claim, false, true);
            $won = $db->query_select_value('values_elective', 'the_value', $key) === $owner;
        } else {
            $won = $db->query_update('values_elective', $claim, $key + array('the_value' => $revision), '', 1, null, true) === 1;
        }
        if (!$won) {
            warn_exit(do_lang_tempcode('GIFTR_STALE'));
        }
        try {
            $db->query_insert('members_gifts', array('to_member_id' => $to_member_id, 'from_member_id' => $member_id, 'gift_id' => $gift_id, 'add_time' => time(), 'is_anonymous' => $anonymous, 'gift_message' => $gift_message));
            charge_member($from_member, $gift['price'], do_lang('GIFT_PURCHASING'));
        } finally {
            $db->query_update('values_elective', array('the_value' => bin2hex(random_bytes(16)), 'date_and_time' => time()), $key + array('the_value' => $owner), '', 1);
        }
        $gift_name = $gift['name'];
        $gift_image_url = get_custom_base_url() . '/' . $gift['image'];

        // Send notification
        require_code('notifications');
        $subject = do_lang('GOT_GIFT', null, null, null, get_lang($to_member_id));
        if ($anonymous == 0) {
            $sender_url = $GLOBALS['FORUM_DRIVER']->member_profile_url($from_member);
            $sender_displayname = $GLOBALS['FORUM_DRIVER']->get_username($from_member, true);
            $sender_username = $GLOBALS['FORUM_DRIVER']->get_username($from_member);
            $private_topic_url = $GLOBALS['FORUM_DRIVER']->member_pm_url($from_member);

            $message = do_notification_lang('GIFT_EXPLANATION_MAIL', comcode_escape($sender_displayname), comcode_escape($gift_name), array($sender_url, $gift_image_url, $gift_message, $private_topic_url, comcode_escape($sender_username)), get_lang($to_member_id));

            dispatch_notification('gift', null, $subject, $message, array($to_member_id), $member_id, 3, false, false, null, null, '', '', '', '', null, true);
        } else {
            $message = do_notification_lang('GIFT_EXPLANATION_ANONYMOUS_MAIL', comcode_escape($gift_name), $gift_image_url, $gift_message, get_lang($to_member_id));

            dispatch_notification('gift', null, $subject, $message, array($to_member_id), A_FROM_SYSTEM_UNPRIVILEGED);
        }
        // Show message / done
        $result = do_lang_tempcode('GIFT_CONGRATULATIONS');
        $url = build_url(array('page' => '_SELF', 'type' => 'browse'), '_SELF');
        return redirect_screen($title, $url, $result);
    }
}

// Point Store dispatches hook methods by request type. Keep helpers outside the hook.
function giftr_purchase_item($id)
{
    // Site bootstrap checks the native POST token. Fail closed on exempt routes.
    require_code('csrf_filter');
    if (is_guest() || empty($GLOBALS['CSRF_TOKENS']) || !csrf_filter_active() || $id <= 0) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    $rows = $GLOBALS['SITE_DB']->query_select('giftr', array('*'), array('id' => $id, 'enabled' => 1), '', 1);
    if (!isset($rows[0]) || $rows[0]['price'] < 0 || $rows[0]['price'] > 2147483647) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    return $rows[0];
}

function giftr_sender_revision()
{
    $rows = $GLOBALS['SITE_DB']->query_select('values_elective', array('the_value', 'date_and_time'), array('the_name' => 'giftr_sender_' . strval(get_member())), '', 1);
    if (!isset($rows[0])) {
        return null;
    }
    // A terminated worker cannot strand the sender indefinitely. Reclaim the
    // expired value only by matching that exact owner on a fresh submission.
    if (strpos($rows[0]['the_value'], 'busy_') === 0 && $rows[0]['date_and_time'] > time() - 300) {
        warn_exit(do_lang_tempcode('GIFTR_STALE'));
    }
    return $rows[0]['the_value'];
}

function giftr_quote($gift, $revision, $token)
{
    require_code('crypt');
    $data = array('giftr', get_member(), get_session_id(), $revision, $gift['id'], $gift['name'], $gift['price'], $token);
    return hash_hmac('sha256', serialize($data), get_site_salt());
}
