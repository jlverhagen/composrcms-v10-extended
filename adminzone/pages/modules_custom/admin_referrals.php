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
        $entries = array('browse' => array('REFERRALS', 'menu/referrals'));
        if ((!$check_perms) || $GLOBALS['FORUM_DRIVER']->is_super_admin(($member_id === null) ? get_member() : $member_id)) {
            $entries['reconcile'] = array('REFERRAL_UNFINISHED', 'menu/referrals');
        }
        return $entries;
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
        i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

        $type = get_param_string('type', 'browse');

        require_lang('referrals');

        if ($type == 'browse') {
            $this->title = get_screen_title('REFERRALS');
        }

        if ($type == 'reconcile') {
            if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
                access_denied('ADMIN_ONLY');
            }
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
        require_code('referrals');

        $type = get_param_string('type', 'browse');

        if ($type == 'browse') {
            return $this->browse();
        }
        if ($type == 'reconcile') {
            return $this->reconcile();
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
    public function browse()
    {
        require_lang('referrals');

        $table = referrer_report_script(true);

        $out = new Tempcode();
        $out->attach($this->title);
        if ($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
            $out->attach(paragraph(hyperlink(build_url(array('page' => '_SELF', 'type' => 'reconcile'), '_SELF'), do_lang_tempcode('REFERRAL_UNFINISHED'))));
        }
        $out->attach($table);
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
    public function adjust()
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
    public function _adjust()
    {
        $scheme = $this->scheme;
        $ini_file = $this->ini_file;
        $scheme_title = $this->scheme_title;

        $member_id = get_param_integer('member_id');

        list($old_referrals_count) = get_referral_scheme_stats_for($member_id, $scheme);
        list($num_total_qualified_by_referrer) = get_referral_scheme_stats_for($member_id, $scheme, true);
        $referrals_count = post_param_integer('referrals_count');
        $referrals_dif = $referrals_count - $num_total_qualified_by_referrer;
        $is_qualified = post_param_integer('is_qualified', null);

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
