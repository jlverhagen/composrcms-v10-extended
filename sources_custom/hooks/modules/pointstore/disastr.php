<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    disastr
 */

/**
 * Hook class.
 */
class Hook_pointstore_disastr
{
    /**
     * Standard pointstore item initialisation function.
     */
    public function init()
    {
        require_lang('disastr');
    }

    /**
     * Standard pointstore item initialisation function.
     *
     * @return array The "shop fronts"
     */
    public function info()
    {
        if (!$GLOBALS['SITE_DB']->table_exists('members_diseases')) {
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
        require_code('form_templates');

        $title = get_screen_title('DISEASES_CURES_IMMUNIZATIONS_TITLE');

        $fields = '<div class="wide_table_wrap"><table class="columned_table wide_table results_table"><thead><tr><th colspan="2">Disease</th><th width="33%">Cure</th><th width="33%">Immunisation</th></tr></thead><tbody>';

        $cnt = 0;

        $rows = $GLOBALS['SITE_DB']->query_select('diseases', array('*'), array('enabled' => 1), 'ORDER BY name');
        foreach ($rows as $disease) {
            list($kind) = disastr_offer($disease);
            if ($kind !== null) {
                $get_cure = ($kind === 'cure');
                $url = build_url(array('page' => 'pointstore', 'type' => 'confirm', 'id' => 'disastr', 'disease' => $disease['id']), '_SEARCH')->evaluate();
                $fields .= '
                <tr style="border: 1px solid #ccc; background-color: #D4E0F1;">
                    <td width="45"><img width="45" src="' . escape_html(get_custom_base_url() . '/' . $disease['image']) . '" /></td>
                    <td>' . escape_html($disease['name']) . '</td>
                    <td width="33%">' . ($get_cure ? ('<a href="' . escape_html($url) . '">' . escape_html($disease['cure']) . '</a> costs ' . escape_html(integer_format($disease['cure_price'])) . ' points') : (do_lang('NA_EM') . ' (you\'re not infected)')) . '</td>
                    <td width="33%">' . (!$get_cure ? ('<a href="' . escape_html($url) . '">' . escape_html($disease['immunisation']) . '</a> costs ' . escape_html(integer_format($disease['immunisation_price'])) . ' points') : (do_lang('NA_EM') . ' (you\'re already infected)')) . '</td>
                </tr>';

                $cnt++;
            }
        }

        if ($cnt == 0) {
            $fields .= '<tr><td colspan="4">' . do_lang('NO_DISASTR_ENTRIES_TO_DISPLAY') . '</td></tr>';
        }
        $fields .= '</tbody></table></div>';

        return do_template('POINTSTORE_DISASTR_DISEASES', array('_GUID' => 'fbbe019ec60abf82b585618ec7f1453c', 'TITLE' => $title, 'FIELDS' => $fields));
    }

    /** Show the current offer without changing points or disease state. */
    public function confirm()
    {
        require_code('form_templates');
        list($disease, $kind, $amount, $state) = disastr_purchase_details(get_param_integer('disease', 0));
        $title = get_screen_title('DISEASES_CURES_IMMUNIZATIONS_TITLE');
        $balance = available_points(get_member());
        if (($balance < $amount) && !has_privilege(get_member(), 'give_points_self')) {
            return warn_screen($title, do_lang_tempcode('_CANT_AFFORD_THIS'));
        }

        // POINTSTORE_CONFIRM_SCREEN emits this same per-screen token on its POST forms.
        $keep = new Tempcode();
        $keep->attach(form_input_hidden('disease', strval($disease['id'])));
        $keep->attach(form_input_hidden('disastr_quote', disastr_quote($disease, $kind, $amount, $state, generate_csrf_token())));
        return do_template('POINTSTORE_CONFIRM_SCREEN', array(
            'TITLE' => $title,
            'ACTION' => escape_html($disease['name'] . ' - ' . $disease[$kind]),
            'COST' => integer_format($amount),
            'POINTS_AFTER' => integer_format($balance - $amount),
            'CANCEL_URL' => build_url(array('page' => 'pointstore', 'type' => 'action', 'id' => 'disastr'), '_SEARCH'),
            'PROCEED_URL' => build_url(array('page' => 'pointstore', 'type' => 'action_done', 'id' => 'disastr'), '_SEARCH'),
            'KEEP' => $keep,
        ));
    }

    /** Finalise only the exact offer shown to this member. */
    public function action_done()
    {
        $token = post_param_string('csrf_token', '');
        if ((cms_srv('REQUEST_METHOD') !== 'POST') || ($token === '')) {
            warn_exit(do_lang_tempcode('EVIL_POSTED_FORM_NO_TOKEN_HACK'));
        }
        list($disease, $kind, $amount, $state) = disastr_purchase_details(post_param_integer('disease', 0));
        if (!hash_equals(disastr_quote($disease, $kind, $amount, $state, $token), post_param_string('disastr_quote', ''))) {
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
        }

        $member_id = get_member();
        $title = get_screen_title('DISEASES_CURES_IMMUNIZATIONS_TITLE');
        if ((available_points($member_id) < $amount) && !has_privilege($member_id, 'give_points_self')) {
            return warn_screen($title, do_lang_tempcode('_CANT_AFFORD_THIS'));
        }

        // Claim the transition before charging. The composite key protects first purchases.
        require_code('points2');
        $key = array('member_id' => $member_id, 'disease_id' => $disease['id']);
        $cure = ($kind === 'cure');
        $new = array('sick' => 0, 'cure' => $cure ? 1 : 0, 'immunisation' => $cure ? 0 : 1);
        if ($state === null) {
            $GLOBALS['SITE_DB']->query_insert('members_diseases', $key + $new);
        } elseif ($GLOBALS['SITE_DB']->query_update('members_diseases', $new, $key + $state, '', 1, null, true) !== 1) {
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
        }
        charge_member($member_id, $amount, do_lang($cure ? 'CURE_PURCHASED' : 'IMMUNIZATION_PURCHASED'));
        $result = do_lang_tempcode($cure ? 'CURE_CONGRATULATIONS' : 'IMMUNIZATION_CONGRATULATIONS');
        return redirect_screen($title, build_url(array('page' => '_SELF', 'type' => 'browse'), '_SELF'), $result);
    }
}

// Keep helpers outside the hook because Point Store dispatches methods by request type.
function disastr_offer($disease)
{
    $rows = $GLOBALS['SITE_DB']->query_select('members_diseases', array('sick', 'cure', 'immunisation'), array('member_id' => get_member(), 'disease_id' => $disease['id']), '', 1);
    $state = isset($rows[0]) ? $rows[0] : null;
    if (($state !== null) && (($state['immunisation'] != 0) || (($state['sick'] != 0) && ($state['cure'] != 0)))) {
        return array(null, $state);
    }
    $kind = empty($state['sick']) ? 'immunisation' : 'cure';
    return array(($disease[$kind . '_price'] < 0) ? null : $kind, $state);
}

function disastr_purchase_details($id)
{
    // Normal site bootstrap validates non-empty POSTs. Refuse exempt pages or contexts.
    require_code('csrf_filter');
    if (is_guest() || empty($GLOBALS['CSRF_TOKENS']) || !csrf_filter_active() || ($id <= 0)) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    $rows = $GLOBALS['SITE_DB']->query_select('diseases', array('*'), array('id' => $id, 'enabled' => 1), '', 1);
    if (!isset($rows[0])) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    $disease = $rows[0];
    list($kind, $state) = disastr_offer($disease);
    if ($kind === null) {
        warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
    }
    return array($disease, $kind, $disease[$kind . '_price'], $state);
}

function disastr_quote($disease, $kind, $amount, $state, $token)
{
    require_code('crypt');
    $data = array('disastr', get_member(), get_session_id(), $disease['id'], $disease['name'], $kind, $disease[$kind], $amount, $state, $token);
    return hash_hmac('sha256', serialize($data), get_site_salt());
}
