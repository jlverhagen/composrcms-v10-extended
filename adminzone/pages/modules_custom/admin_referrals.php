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

/**
 * Module page class.
 */
class Module_admin_referrals
{
    /**
     * Find details of the module.
     *
     * @return ?array Map of module info (null: module is disabled).
     */
    public function info()
    {
        $info = array();
        $info['author'] = 'Chris Graham';
        $info['organisation'] = 'ocProducts';
        $info['hacked_by'] = null;
        $info['hack_version'] = null;
        $info['version'] = 1;
        $info['locked'] = false;
        return $info;
    }

    /**
     * Find entry-points available within this module.
     *
     * @param  boolean $check_perms Whether to check permissions.
     * @param  ?MEMBER $member_id The member to check permissions as (null: current user).
     * @param  boolean $support_crosslinks Whether to allow cross links to other modules (identifiable via a full-page-link rather than a screen-name).
     * @param  boolean $be_deferential Whether to avoid any entry-point (or even return null to disable the page in the Sitemap) if we know another module, or page_group, is going to link to that entry-point. Note that "!" and "browse" entry points are automatically merged with container page nodes (likely called by page-groupings) as appropriate.
     * @return ?array A map of entry points (screen-name=>language-code/string or screen-name=>[language-code/string, icon-theme-image]) (null: disabled).
     */
    public function get_entry_points($check_perms = true, $member_id = null, $support_crosslinks = true, $be_deferential = false)
    {
        if ($check_perms && !$GLOBALS['FORUM_DRIVER']->is_super_admin(($member_id === null) ? get_member() : $member_id)) {
            return array();
        }
        $entries = array('browse' => array('REFERRALS', 'menu/referrals'));
        $entries['payments'] = array('REF_PAYMENT_TITLE', 'menu/referrals');
        $entries['reconcile'] = array('REFERRAL_UNFINISHED', 'menu/referrals');
        return $entries;
    }

    private function require_admin()
    {
        if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
            access_denied('ADMIN_ONLY');
        }
        if (!headers_sent()) {
            header('Cache-Control: private, no-store');
            header('Referrer-Policy: no-referrer');
        }
    }

    private function require_submission()
    {
        if (($_SERVER['REQUEST_METHOD'] !== 'POST') || (post_param_string('csrf_token', '') === '')) {
            access_denied('ADMIN_ONLY');
        }
        require_code('csrf_filter');
        if (empty($GLOBALS['CSRF_TOKENS'])) {
            check_csrf_token(post_param_string('csrf_token'));
        }
    }

    public $title;
    public $scheme;
    public $ini_file;
    public $scheme_title;

    /**
     * Module pre-run function. Allows us to know metadata for <head> before we start streaming output.
     *
     * @return ?Tempcode Tempcode indicating some kind of exceptional output (null: none).
     */
    public function pre_run()
    {
        $this->require_admin();
        i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

        $type = get_param_string('type', 'browse');

        require_lang('referrals');

        if ($type == 'browse') {
            $this->title = get_screen_title('REFERRALS');
        }

        if (($type === 'payments') || ($type === '_payment')) {
            $this->title = get_screen_title('REF_PAYMENT_TITLE');
        }
        if ($type == 'reconcile') {
            $this->title = get_screen_title('REFERRAL_UNFINISHED');
        }

        if ($type == 'adjust' || $type == '_adjust') {
            $scheme = get_param_string('scheme');
            require_code('referrals');
            $ini_file = get_referral_schemes();
            if (($scheme === 'global') || (!isset($ini_file[$scheme]))) {
                warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
            }
            $scheme_title = isset($ini_file[$scheme]['title']) ? $ini_file[$scheme]['title'] : $scheme;

            $this->title = get_screen_title('MANUALLY_ADJUST_SCHEME_SETTINGS', true, array(escape_html($scheme_title)));

            $this->scheme = $scheme;
            $this->ini_file = $ini_file;
            $this->scheme_title = $scheme_title;
        }

        return null;
    }

    /**
     * Execute the module.
     *
     * @return Tempcode The result of execution.
     */
    public function run()
    {
        $this->require_admin();
        require_code('referrals');

        $type = get_param_string('type', 'browse');

        if ($type == 'browse') {
            return $this->browse();
        }
        if ($type == 'reconcile') {
            return $this->reconcile();
        }
        if (($type === 'payments') || ($type === '_payment')) {
            return $this->payments($type);
        }
        if ($type == 'adjust') {
            return $this->adjust();
        }
        if ($type == '_adjust') {
            return $this->_adjust();
        }

        return new Tempcode();
    }

    /**
     * Show a log of referrals.
     *
     * @return Tempcode The UI
     */
    private function browse()
    {
        require_lang('referrals');

        $table = referrer_report_script(true);

        $out = new Tempcode();
        $out->attach($this->title);
        if ($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
            $out->attach(paragraph(hyperlink(build_url(array('page' => '_SELF', 'type' => 'payments'), '_SELF'), do_lang_tempcode('REF_PAYMENT_TITLE'), false, false)));
            $out->attach(paragraph(hyperlink(build_url(array('page' => '_SELF', 'type' => 'reconcile'), '_SELF'), do_lang_tempcode('REFERRAL_UNFINISHED'), false, false)));
        }
        $out->attach($table);
        return $out;
    }

    private function payments($type)
    {
        if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
            access_denied('ADMIN_ONLY');
        }
        $db = $GLOBALS['SITE_DB'];
        $out = new Tempcode();
        $out->attach($this->title);
        if (!$db->table_exists('referral_payments') || !$db->table_exists('referral_decisions')) {
            $out->attach(paragraph(do_lang_tempcode('REFERRAL_RECEIPTS_UNAVAILABLE')));
            return $out;
        }
        if ($type === '_payment') {
            $this->require_submission();
            $credit = post_param_integer('credit');
            if (!referral_approve_payment($credit, post_param_string('snapshot'), post_param_string('decision_reason'))) {
                $out->attach(paragraph(do_lang_tempcode('REF_PAYMENT_CHANGED')));
                $out->attach(paragraph(hyperlink(build_url(array('page' => '_SELF', 'type' => 'payments', 'credit' => $credit), '_SELF'), do_lang_tempcode('REF_PAYMENT_TITLE'), false, false)));
                return $out;
            }
            return redirect_screen($this->title, build_url(array('page' => '_SELF', 'type' => 'payments', 'credit' => $credit), '_SELF'), do_lang_tempcode('SUCCESS'));
        }

        require_code('templates_results_table');
        $out->attach(paragraph(do_lang_tempcode('REF_PAYMENT_HELP')));
        $credit = get_param_integer('credit', null);
        $start = ($credit === null) ? max(0, get_param_integer('start', 0)) : 0;
        $where = ($credit === null) ? null : array('p_credit' => $credit);
        $total = $db->query_select_value('referral_payments', 'COUNT(*)', $where);
        $rows = $db->query_select('referral_payments', array('p_credit'), $where, ' ORDER BY p_credit DESC', 20, $start);
        if (!$rows) {
            $out->attach(paragraph(do_lang_tempcode('REF_PAYMENT_EMPTY')));
            return $out;
        }
        $titles = results_field_title(array(do_lang('REF_PAYMENT_ID'), do_lang('REFERRAL_CLAIM_SCHEME'), do_lang('REF_PAYMENT_OWNER'),
            do_lang('REFERRAL_CLAIM_TRIGGER'), do_lang('REF_PAYMENT_TXN'), do_lang('REF_PAYMENT_AMOUNT'), do_lang('REF_PAYMENT_STATUS'), do_lang('REF_PAYMENT_TARGET')));
        $fields = new Tempcode();
        foreach ($rows as $row) {
            $review = referral_payment_review($row['p_credit']);
            $p = $review['p'];
            $url = build_url(array('page' => '_SELF', 'type' => 'payments', 'credit' => $p['p_credit']), '_SELF');
            $fields->attach(results_entry(array(hyperlink($url, strval($p['p_credit']), false, true), $p['p_scheme'], strval($p['p_referrer']),
                $p['p_trigger'], $p['p_via'] . ' / ' . $p['p_txn'], $p['p_amount'] . ' ' . $p['p_currency'],
                do_lang('REF_PAYMENT_' . strtoupper($review['prior'])),
                do_lang('REF_PAYMENT_' . (($review['target'] === $review['prior']) ? 'KEEP' : strtoupper($review['target'])))), true));
        }
        $out->attach(results_table(do_lang('REF_PAYMENT_TITLE'), $start, 'start', 20, 'max', $total, $titles, $fields));
        if ($credit === null) {
            return $out;
        }

        $out->attach(paragraph(hyperlink(build_url(array('page' => '_SELF', 'type' => 'payments'), '_SELF'), do_lang_tempcode('REF_PAYMENT_TITLE'), false, false)));
        $out->attach(paragraph(do_lang_tempcode($review['manual'] ? 'REF_PAYMENT_MANUAL' : 'REF_PAYMENT_ONLY')));
        $out->attach(paragraph(escape_html(do_lang('REF_PAYMENT_PURCHASE') . ' ' . $p['p_purchase'] . ' / ' . $p['p_product'] . ' / ' . do_lang('REFERRAL_CLAIM_MEMBER') . ' ' . strval($p['p_referee']))));
        if ($review['evidence']) {
            $titles = results_field_title(array(do_lang('REF_PAYMENT_EVIDENCE'), do_lang('REF_PAYMENT_STATUS'), do_lang('REF_PAYMENT_AMOUNT'), do_lang('REF_PAYMENT_DATE')));
            $fields = new Tempcode();
            foreach ($review['evidence'] as $notice) {
                $fields->attach(results_entry(array($notice[0] . ' / ' . $notice[5], $notice[1], $notice[2] . ' ' . $notice[3], get_timezoned_date($notice[4])), true));
            }
            $out->attach(results_table(do_lang('REF_PAYMENT_NOTICE'), 0, 'notice_start', count($review['evidence']), 'notice_max', count($review['evidence']), $titles, $fields));
        }
        if ($review['history']) {
            $titles = results_field_title(array(do_lang('REF_PAYMENT_DATE'), do_lang('REF_PAYMENT_ADMIN'), do_lang('REF_PAYMENT_STATUS'), do_lang('REF_PAYMENT_REASON'), do_lang('REF_PAYMENT_EVIDENCE')));
            $fields = new Tempcode();
            foreach ($review['history'] as $decision) {
                $ids = array_column(json_decode($decision['a_evidence'], true), 0);
                $fields->attach(results_entry(array(get_timezoned_date($decision['a_time']), strval($decision['a_admin']),
                    $decision['a_before'] . ' -> ' . $decision['a_after'], $decision['a_reason'], implode(', ', $ids)), true));
            }
            $out->attach(results_table(do_lang('REF_PAYMENT_HISTORY'), 0, 'history_start', count($review['history']), 'history_max', count($review['history']), $titles, $fields));
        }
        if ($review['allowed']) {
            require_code('form_templates');
            $hidden = form_input_hidden('credit', strval($credit));
            $hidden->attach(form_input_hidden('snapshot', $review['token']));
            $fields = form_input_line(do_lang_tempcode('REF_PAYMENT_REASON'), do_lang_tempcode('REF_PAYMENT_EXPLAIN'), 'decision_reason', '', true);
            $out->attach(do_template('FORM_SCREEN', array('_GUID' => 'd259d4bba9a34620b09b285ed83a8e09', 'TITLE' => new Tempcode(),
                'HIDDEN' => $hidden, 'TEXT' => '', 'FIELDS' => $fields, 'SUBMIT_ICON' => 'buttons__save', 'SUBMIT_NAME' => do_lang_tempcode('REF_PAYMENT_APPROVE'),
                'URL' => build_url(array('page' => '_SELF', 'type' => '_payment'), '_SELF'))));
        }
        return $out;
    }

    /** Review only. There is no write, replay, export or repair route. */
    private function reconcile()
    {
        if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
            access_denied('ADMIN_ONLY');
        }
        $out = new Tempcode();
        $out->attach($this->title);
        if (!$GLOBALS['SITE_DB']->table_exists('referral_events')) {
            $out->attach(paragraph(do_lang_tempcode('REFERRAL_RECEIPTS_UNAVAILABLE')));
            return $out;
        }

        $start = max(0, get_param_integer('start', 0));
        $max = min(50, max(1, get_param_integer('max', 25)));
        list($total, $rows) = referral_unfinished_page($start, $max);
        if ($total == 0) {
            $out->attach(paragraph(do_lang_tempcode('REFERRAL_NONE_UNFINISHED')));
            return $out;
        }
        require_code('templates_results_table');
        $out->attach(paragraph(do_lang_tempcode('REFERRAL_UNFINISHED_HELP')));
        $titles = results_field_title(array(
            do_lang('REFERRAL_RECEIPT_REF'), do_lang('REFERRAL_CLAIM_TIME'), do_lang('REFERRAL_CLAIM_SCHEME'),
            do_lang('REFERRAL_CLAIM_MEMBER'), do_lang('REFERRAL_CLAIM_TRIGGER'), do_lang('REFERRAL_RELATED'), do_lang('REFERRAL_SAME_SECOND'),
        ));
        $fields = new Tempcode();
        foreach ($rows as $row) {
            $fields->attach(results_entry(array(
                $row['reference'], get_timezoned_date($row['time'], true, true, false, true), $row['scheme'],
                strval($row['member']), $row['trigger'], integer_format($row['related']), integer_format($row['same_second']),
            ), true));
        }
        $out->attach(results_table(do_lang('REFERRAL_UNFINISHED'), $start, 'start', $max, 'max', $total, $titles, $fields));
        return $out;
    }

    /**
     * The UI to adjust settings for a referrer.
     *
     * @return Tempcode The UI
     */
    private function adjust()
    {
        $scheme = $this->scheme;
        $ini_file = $this->ini_file;
        $scheme_title = $this->scheme_title;

        $member_id = get_param_integer('member_id');

        require_code('form_templates');

        $post_url = build_url(array('page' => '_SELF', 'type' => '_adjust', 'scheme' => $scheme, 'member_id' => $member_id), '_SELF');
        $submit_name = do_lang_tempcode('SAVE');

        list($num_total_qualified_by_referrer) = get_referral_scheme_stats_for($member_id, $scheme);

        $referrals_count = $num_total_qualified_by_referrer;
        $is_qualified = $GLOBALS['SITE_DB']->query_select_value_if_there('referrer_override', 'o_is_qualified', array('o_referrer' => $member_id, 'o_scheme_name' => $scheme));

        $fields = new Tempcode();
        $fields->attach(form_input_integer(do_lang_tempcode('QUALIFIED_REFERRALS_COUNT'), '', 'referrals_count', $referrals_count, true));
        $is_qualified_list = new Tempcode();
        $is_qualified_list->attach(form_input_list_entry('', $is_qualified === null, do_lang_tempcode('IS_QUALIFIED_DETECT')));
        $is_qualified_list->attach(form_input_list_entry('1', $is_qualified === 1, do_lang_tempcode('YES')));
        $is_qualified_list->attach(form_input_list_entry('0', $is_qualified === 0, do_lang_tempcode('NO')));
        $fields->attach(form_input_list(do_lang_tempcode('IS_QUALIFIED'), '', 'is_qualified', $is_qualified_list, null, false, false));

        return do_template('FORM_SCREEN', array('_GUID' => '7e28b416287fb891c2cd7029795e49f0', 'TITLE' => $this->title, 'HIDDEN' => '', 'TEXT' => '', 'FIELDS' => $fields, 'SUBMIT_ICON' => 'buttons__save', 'SUBMIT_NAME' => $submit_name, 'URL' => $post_url));
    }

    /**
     * The actualiser to adjust settings for a referrer.
     *
     * @return Tempcode The UI
     */
    private function _adjust()
    {
        $this->require_submission();
        $scheme = $this->scheme;
        $ini_file = $this->ini_file;
        $scheme_title = $this->scheme_title;

        $member_id = get_param_integer('member_id');

        list($old_referrals_count) = get_referral_scheme_stats_for($member_id, $scheme);
        list($num_total_qualified_by_referrer) = get_referral_scheme_stats_for($member_id, $scheme, true);
        $referrals_count = post_param_integer('referrals_count');
        $referrals_dif = $referrals_count - $num_total_qualified_by_referrer - referral_payment_delta($member_id, $scheme);
        $is_qualified = post_param_integer('is_qualified', null);

        if (($referrals_count < 0) || !in_array($is_qualified, array(null, 0, 1), true) || is_guest($member_id) || ($GLOBALS['FORUM_DRIVER']->get_username($member_id) === null)) {
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
        }
        if ($referrals_count < $old_referrals_count) {
            if (referral_initial_level($scheme, $member_id, $old_referrals_count) === null) {
                warn_exit(do_lang_tempcode('REFERRAL_RECEIPTS_UNAVAILABLE'));
            }
        }

        // Save
        $GLOBALS['SITE_DB']->query_delete('referrer_override', array(
            'o_referrer' => $member_id,
            'o_scheme_name' => $scheme,
        ));
        $GLOBALS['SITE_DB']->query_insert('referrer_override', array(
            'o_referrer' => $member_id,
            'o_scheme_name' => $scheme,
            'o_referrals_dif' => $referrals_dif,
            'o_is_qualified' => $is_qualified,
        ));

        log_it('_MANUALLY_ADJUST_SCHEME_SETTINGS', $scheme, strval($referrals_count - $old_referrals_count));

        // Show it worked / Refresh
        $url = build_url(array('page' => 'members', 'type' => 'view', 'id' => $member_id), get_module_zone('members'));
        return redirect_screen($this->title, $url, do_lang_tempcode('SUCCESS'));
    }
}
