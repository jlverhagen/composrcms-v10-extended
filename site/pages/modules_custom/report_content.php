<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    reported_content
 */

/**
 * Module page class.
 */
class Module_report_content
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
        $info['version'] = 5;
        $info['update_require_upgrade'] = true;
        $info['locked'] = false;
        return $info;
    }

    /**
     * Uninstall the module.
     */
    public function uninstall()
    {
        // Retain legacy reports, rounds and durable reporter history on removal.
    }

    /**
     * Install the module.
     *
     * @param  ?integer $upgrade_from What version we're upgrading from (null: new install)
     * @param  ?integer $upgrade_from_hack What hack version we're upgrading from (null: new-install/not-upgrading-from-a-hacked-version)
     */
    public function install($upgrade_from = null, $upgrade_from_hack = null)
    {
        $db = $GLOBALS['SITE_DB'];
        // Preserve historical session rows without guessing a member or giving
        // them a vote in a new round. Reinstall also preserves the audit trail.
        if (is_null($upgrade_from) && !$db->table_exists('reported_content', true)) {
            $db->create_table('reported_content', array(
                'r_session_id' => '*ID_TEXT',
                'r_content_type' => '*ID_TEXT',
                'r_content_id' => '*ID_TEXT',
                'r_counts' => 'BINARY',
            ));
            $db->create_index('reported_content', 'reported_already', array('r_content_type', 'r_content_id'));
        }
        if (!is_null($upgrade_from) && ($upgrade_from < 3)) {
            $db->alter_table_field('reported_content', 'r_session_id', 'ID_TEXT');
        }
        if (is_null($upgrade_from) || ($upgrade_from < 4)) {
            $target = array('r_type' => '*ID_TEXT', 'r_item' => '*AUTO_LINK');
            if (!$db->table_exists('report_rounds', true)) {
                $db->create_table('report_rounds', $target + array(
                    'r_round' => 'INTEGER',
                    'r_total' => 'INTEGER',
                    'r_busy' => 'INTEGER',
                ));
            }
            if (!$db->table_exists('report_entries', true)) {
                $db->create_table('report_entries', $target + array(
                    'r_round' => '*INTEGER',
                    'r_reporter' => '*INTEGER',
                    'r_forum' => 'AUTO_LINK',
                    'r_topic' => 'AUTO_LINK',
                    'r_post' => 'AUTO_LINK',
                    'r_time' => 'TIME',
                ));
            }
        }
        if ((is_null($upgrade_from) || ($upgrade_from < 5)) && !$db->table_exists('report_guest_review', true)) {
            $db->create_table('report_guest_review', array(
                'r_key' => '*ID_TEXT',
                'r_type' => 'ID_TEXT',
                'r_item' => 'AUTO_LINK',
                'r_round' => 'INTEGER',
                'r_stage' => 'INTEGER',
                'r_forum' => 'INTEGER',
                'r_topic' => 'INTEGER',
                'r_post' => 'INTEGER',
                'r_time' => 'TIME',
            ));
        }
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
        return array();
    }

    public $title;

    /**
     * Module pre-run function. Allows us to know metadata for <head> before we start streaming output.
     *
     * @return ?Tempcode Tempcode indicating some kind of exceptional output (null: none).
     */
    public function pre_run()
    {
        i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

        $type = get_param_string('type', 'browse');

        require_lang('report_content');

        attach_to_screen_header('<meta name="robots" content="noindex" />'); // XHTMLXHTML

        if ($type == 'browse') {
            $this->title = get_screen_title('REPORT_CONTENT');
        }

        if ($type == 'actual') {
            $this->title = get_screen_title('REPORT_CONTENT');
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
        require_lang('cns');

        // Decide what we're doing
        $type = get_param_string('type', 'browse');

        if ($type == 'browse') {
            return $this->form();
        }
        if ($type == 'actual') {
            return $this->actualiser();
        }

        return new Tempcode();
    }

    // The reporter needs the reporting privilege, not general posting or reading
    // rights in the private destination. Never grant forum access here.
    protected function get_report_forum_id()
    {
        if ((get_forum_type() != 'cns') || !isset($GLOBALS['FORUM_DB']) || !addon_installed('cns_reported_posts')) {
            warn_exit(do_lang_tempcode('cns:NO_REPORTED_POST_FORUM'));
        }
        if (!is_guest() && (!is_int(get_member()) || (get_member() < 1))) {
            warn_exit(do_lang_tempcode('ACCESS_DENIED'));
        }
        require_code('cns_forums');
        require_code('cns_topics');
        if (!has_actual_page_access(get_member(), 'report_content', get_zone_name()) || !cns_may_report_post()) {
            warn_exit(do_lang_tempcode('ACCESS_DENIED'));
        }

        $db = $GLOBALS['FORUM_DB'];
        $name = get_option('reported_posts_forum');
        if (!is_string($name) || (trim($name) === '') || (is_numeric($name) && ((string)(int)$name !== $name))) {
            warn_exit(do_lang_tempcode('cns:NO_REPORTED_POST_FORUM'));
        }
        // The driver accepts unverified numeric IDs and returns the first name match.
        $where = is_numeric($name) ? array('id' => (int)$name) : array('f_name' => $name);
        $rows = $db->query_select('f_forums', array('id', 'f_redirection', 'f_parent_forum'), $where, '', 2);
        if ((count($rows) !== 1) || !isset($rows[0]['f_parent_forum']) || (($rows[0]['f_redirection'] ?? null) !== '')
            || ($rows[0]['id'] !== $GLOBALS['FORUM_DRIVER']->forum_id_from_name($name))) {
            warn_exit(do_lang_tempcode('cns:NO_REPORTED_POST_FORUM'));
        }

        $forum_id = $rows[0]['id'];
        $access = array('module_the_name' => 'forums', 'category_name' => strval($forum_id));
        if (has_category_access($GLOBALS['FORUM_DRIVER']->get_guest_id(), 'forums', strval($forum_id))
            || $db->query_select('member_category_access', array('member_id'), $access, ' AND (active_until IS NULL OR active_until>' . strval(time()) . ')', 1)) {
            warn_exit(do_lang_tempcode('cns:NO_REPORTED_POST_FORUM'));
        }
        // Inspect all grants, including groups unrelated to the current reporter.
        foreach ($db->query_select('group_category_access', array('group_id'), $access) as $grant) {
            $groups = $db->query_select('f_groups', array('g_is_super_admin', 'g_is_super_moderator'), array('id' => $grant['group_id']), '', 1);
            if ((($groups[0]['g_is_super_admin'] ?? null) !== 1) && (($groups[0]['g_is_super_moderator'] ?? null) !== 1)) {
                warn_exit(do_lang_tempcode('cns:NO_REPORTED_POST_FORUM'));
            }
        }

        return $forum_id;
    }

    // Explicit contracts for the two documented integrations. A generic
    // metadata hook alone cannot prove visibility of private or composite items.
    protected function get_report_target($type, $id)
    {
        $contracts = array(
            'news' => array('news', 'news', 'news_category', '_SEARCH:news:view:_WILD'),
            'download' => array('downloads', 'download_downloads', 'category_id', '_SEARCH:downloads:entry:_WILD'),
        );
        if (!isset($contracts[$type]) || ((string)(int)$id !== $id) || ((int)$id < 1)) {
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
        }
        list($page, $table, $category, $pattern) = $contracts[$type];
        $zone = get_module_zone($page, 'modules', null, 'php', false);
        if (!addon_installed($page) || is_null($zone) || !has_actual_page_access(get_member(), $page, $zone)) {
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
        }
        $hook = get_content_object($type);
        $info = is_object($hook) ? $hook->info() : null;
        if ((($info['connection'] ?? null) !== $GLOBALS['SITE_DB']) || (($info['table'] ?? null) !== $table)
            || (($info['id_field'] ?? null) !== 'id') || (($info['id_field_numeric'] ?? null) !== true)
            || (($info['category_field'] ?? null) !== $category) || (($info['category_type'] ?? null) !== $page)
            || (($info['validated_field'] ?? null) !== 'validated') || (($info['view_page_link_pattern'] ?? null) !== $pattern)) {
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
        }

        // Read eligibility directly before resolving titles, authors or duplicates.
        $rows = $GLOBALS['SITE_DB']->query_select($table, array($category, 'validated'), array('id' => (int)$id), '', 1);
        $cat = $rows[0][$category] ?? null;
        if (!is_int($cat) || ($cat < 0) || (($rows[0]['validated'] ?? null) !== 1)
            || !has_category_access(get_member(), $page, strval($cat))) {
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
        }

        $details = content_get_details($type, $id);
        list(, , $metadata, $row, $url) = $details;
        if (($metadata !== $info) || (($row['id'] ?? null) !== (int)$id) || (($row[$category] ?? null) !== $cat)
            || (($row['validated'] ?? null) !== 1) || is_null($url) || $url->is_empty()) {
            warn_exit(do_lang_tempcode('MISSING_RESOURCE'));
        }
        return $details;
    }

    // No form-time writes. Use the authenticated account even when the public
    // author of the forum post will be anonymous.
    protected function report_state($type, $id)
    {
        $db = $GLOBALS['SITE_DB'];
        $target = array('r_type' => $type, 'r_item' => (int)$id);
        $rows = $db->query_select('report_rounds', array('r_round', 'r_total', 'r_busy'), $target, '', 2);
        $state = $rows[0] ?? array('r_round' => 1, 'r_total' => 0, 'r_busy' => 0);
        if ((count($rows) > 1) || ($state['r_busy'] !== 0)
            || !is_int($state['r_round']) || ($state['r_round'] < 1) || ($state['r_round'] >= 2147483647)
            || !is_int($state['r_total']) || ($state['r_total'] < 0) || ($state['r_total'] >= 2147483647)) {
            warn_exit(do_lang_tempcode('REPORT_NOT_READY'));
        }
        if (is_guest()) {
            // A session is only a replay hint, never a vote or a member ID.
            $session = get_session_id(true);
            if (!is_string($session) || ($session === '')) {
                warn_exit(do_lang_tempcode('REPORT_SESSION_REQUIRED'));
            }
            $key = hash('sha256', $type . ':' . $id . ':' . strval($state['r_round']) . ':' . $session);
            if ($db->query_select_value_if_there('report_guest_review', 'r_stage', array('r_key' => $key)) !== null) {
                warn_exit(do_lang_tempcode('ALREADY_REPORTED_CONTENT'));
            }
            $entry = $target + array('r_round' => $state['r_round'], 'r_key' => $key);
            return array($target, $state, $entry, false);
        }
        $entry = $target + array('r_round' => $state['r_round'], 'r_reporter' => get_member());
        if ($db->query_select_value_if_there('report_entries', 'r_post', $entry) !== null) {
            warn_exit(do_lang_tempcode('ALREADY_REPORTED_CONTENT'));
        }
        return array($target, $state, $entry, empty($rows));
    }

    // A single conditional write serializes reporters even on MyISAM. A
    // competing completion changes the total or round, invalidating our read.
    protected function reserve_report($target, $state, $entry, $first)
    {
        $db = $GLOBALS['SITE_DB'];
        if (isset($entry['r_key'])) {
            // A unique session/target/round reservation never locks the member counter.
            $db->query_insert('report_guest_review', $entry + array(
                'r_stage' => 0, 'r_forum' => 0, 'r_topic' => 0, 'r_post' => 0, 'r_time' => time(),
            ), false, true);
            if ($db->query_update('report_guest_review', array('r_stage' => 1), $entry + array('r_stage' => 0), '', 1, null, true) !== 1) {
                warn_exit(do_lang_tempcode('REPORT_NOT_READY'));
            }
            return $entry + array('r_stage' => 1);
        }
        if ($first) {
            // Another worker may initialize this primary key concurrently.
            $db->query_insert('report_rounds', $target + $state, false, true);
        }
        $owner = array('r_busy' => $entry['r_reporter']);
        if ($db->query_update('report_rounds', $owner, $target + $state, '', 1, null, true) !== 1) {
            warn_exit(do_lang_tempcode('REPORT_NOT_READY'));
        }
        return $target + $owner + $state;
    }

    // Keep an uncertain reservation for reconciliation. Never replay a forum
    // write or reset a round just because a worker went away.
    protected function finish_report($claim, $entry, $forum, $topic, $post, $metadata, $row, $threshold)
    {
        $db = $GLOBALS['SITE_DB'];
        if (!is_int($topic) || !is_int($post) || ($topic < 1) || ($post < 1)) {
            warn_exit(do_lang_tempcode('REPORT_NOT_READY'));
        }
        if (isset($entry['r_key'])) {
            $completed = array('r_stage' => 2, 'r_forum' => $forum, 'r_topic' => $topic, 'r_post' => $post);
            if ($db->query_update('report_guest_review', $completed, $claim, '', 1, null, true) !== 1) {
                warn_exit(do_lang_tempcode('REPORT_NOT_READY'));
            }
            return;
        }
        $db->query_insert('report_entries', $entry + array(
            'r_forum' => $forum, 'r_topic' => $topic, 'r_post' => $post, 'r_time' => time(),
        ));
        $next = array('r_busy' => 0, 'r_total' => $claim['r_total'] + 1);
        if ($next['r_total'] >= $threshold) {
            $category = $metadata['category_field'];
            $where = array('id' => $entry['r_item'], 'validated' => 1, $category => $row[$category]);
            if ($metadata['connection']->query_update($metadata['table'], array('validated' => 0), $where, '', 1, null, true) !== 1) {
                warn_exit(do_lang_tempcode('REPORT_NOT_READY'));
            }
            $next['r_round'] = $claim['r_round'] + 1;
            $next['r_total'] = 0;
        }
        if ($db->query_update('report_rounds', $next, $claim, '', 1, null, true) !== 1) {
            warn_exit(do_lang_tempcode('REPORT_NOT_READY'));
        }
    }

    public function form()
    {
        require_code('form_templates');

        $forum_id = $this->get_report_forum_id();

        $content_type = get_param_string('content_type'); // Equates to a content_meta_aware hook
        $content_id = get_param_string('content_id');

        require_code('content');

        list($content_title, $poster_id, $cma_info, , $content_url) = $this->get_report_target($content_type, $content_id);
        list($target, $state, $entry, $first) = $this->report_state($content_type, $content_id);

        if ($content_title == '') {
            $content_title = $content_type . ' #' . $content_id;
        }

        // Show form with input field and CAPTCHA, like forum's report post...

        $poster = do_lang('UNKNOWN');
        $member = $poster;
        if ((!is_null($poster_id)) && (!is_guest($poster_id))) {
            $username = $GLOBALS['FORUM_DRIVER']->get_username($poster_id);
            if (!is_null($username)) {
                $poster = $username;
                $member = '{{' . $poster . '}}';
            }
        }

        $hidden_fields = build_keep_form_fields('', true);

        $text = paragraph(do_lang_tempcode(is_guest() ? 'GUEST_REPORT_REVIEW' : 'DESCRIPTION_REPORT_CONTENT', escape_html($content_title), escape_html(integer_format(intval(get_option('reported_times'))))));

        url_default_parameters__enable();

        $options = array();
        if (!is_guest() && cns_forum_allows_anonymous_posts($forum_id)) {
            $options[] = array(do_lang_tempcode('_MAKE_ANONYMOUS_POST'), 'anonymous', false, do_lang_tempcode('MAKE_ANONYMOUS_POST_DESCRIPTION'));
        }
        $specialisation = form_input_various_ticks($options, '');
        if (addon_installed('captcha')) {
            require_code('captcha');
            if (use_captcha()) {
                $specialisation->attach(form_input_captcha());
                $text->attach(paragraph(do_lang_tempcode('FORM_TIME_SECURITY')));
            }
        }

        $post_url = build_url(array('page' => '_SELF', 'type' => 'actual', 'report_round' => $state['r_round'], 'report_mode' => is_guest() ? 'review' : 'member'), '_SELF');

        $post = do_template('REPORTED_CONTENT_FCOMCODE', array('_GUID' => 'cb40aa1900eefcd24a0786b9d980fef6', 'URL' => $content_url->evaluate(), 'CONTENT_ID' => $content_id, 'MEMBER' => $member, 'CONTENT_TITLE' => $content_title, 'POSTER' => $poster));
        $posting_form = get_posting_form(do_lang('REPORT_CONTENT'), 'buttons__send', $post->evaluate(), $post_url, $hidden_fields, $specialisation, '', '', null, null, null, null, true, false, true);

        url_default_parameters__disable();

        return do_template('POSTING_SCREEN', array('_GUID' => '92a0a35a7c07edd0d3f8a960710de608', 'TITLE' => $this->title, 'JAVASCRIPT' => function_exists('captcha_ajax_check') ? captcha_ajax_check() : '', 'TEXT' => $text, 'POSTING_FORM' => $posting_form));
    }

    public function actualiser()
    {
        // Core checks the form token at bootstrap. Require a real POST here too.
        if (cms_srv('REQUEST_METHOD') !== 'POST') {
            warn_exit(do_lang_tempcode('ACCESS_DENIED'));
        }

        $forum_id = $this->get_report_forum_id();

        // Test CAPTCHA
        if (addon_installed('captcha')) {
            require_code('captcha');
            enforce_captcha();
        }

        require_code('content');

        $content_type = post_param_string('content_type'); // Equates to a content_meta_aware hook
        $content_id = post_param_string('content_id');

        list($content_title, $poster_id, $cma_info, , $content_url) = $this->get_report_target($content_type, $content_id);
        list($target, $state, $entry, $first) = $this->report_state($content_type, $content_id);

        if ((get_param_string('report_round', '') !== strval($state['r_round']))
            || (get_param_string('report_mode', '') !== (is_guest() ? 'review' : 'member'))) {
            warn_exit(do_lang_tempcode('REPORT_NOT_READY'));
        }
        $threshold = (int)get_option('reported_times');
        if (!is_guest() && (($threshold < 1) || ($threshold > 2147483647) || (strval($threshold) !== get_option('reported_times')))) {
            warn_exit(do_lang_tempcode('REPORT_NOT_READY'));
        }
        $post = post_param_string('post');
        $anonymous = post_param_integer('anonymous', 0);
        if (($anonymous !== 0) && (($anonymous !== 1) || is_guest() || !cns_forum_allows_anonymous_posts($forum_id))) {
            warn_exit(do_lang_tempcode('ACCESS_DENIED'));
        }
        require_code('cns_topics_action');
        require_code('cns_topics_action2');
        require_code('cns_posts_action');
        require_code('cns_posts_action2');
        // This is a mediated report, never a general-purpose reply. Do not
        // attach private text to a pre-existing topic selected by its title.
        cns_check_post($post);
        if ($forum_id !== $this->get_report_forum_id()) {
            warn_exit(do_lang_tempcode('cns:NO_REPORTED_POST_FORUM'));
        }
        if (($anonymous === 1) && !cns_forum_allows_anonymous_posts($forum_id)) {
            warn_exit(do_lang_tempcode('ACCESS_DENIED'));
        }
        list($content_title, , $cma_info, $row, $content_url) = $this->get_report_target($content_type, $content_id);
        if ((is_guest() !== isset($entry['r_key'])) || (!is_guest() && (get_member() !== $entry['r_reporter']))) {
            warn_exit(do_lang_tempcode('ACCESS_DENIED'));
        }
        $claim = $this->reserve_report($target, $state, $entry, $first);
        if (isset($entry['r_key'])) {
            $content_title = do_lang('GUEST_REVIEW_TITLE', $content_title);
        }
        $topic_id = cns_make_topic($forum_id, '', '', 1, 1, 0, 0, 0, null, null, false);
        if (!is_int($topic_id) || ($topic_id < 1)) {
            warn_exit(do_lang_tempcode('REPORT_NOT_READY'));
        }
        $topic_title = do_lang('REPORTED_CONTENT_TITLE', $content_title);
        $post_id = cns_make_post($topic_id, $content_title, $post, 0, true, 1, 0, null, null, null, null, null, null, null, false, true, $forum_id, true, $topic_title, 0, null, $anonymous == 1);

        $this->finish_report($claim, $entry, $forum_id, $topic_id, $post_id, $cma_info, $row, $threshold);
        decache('main_staff_checklist');

        // Return only to the canonical content link built by Core.
        return redirect_screen($this->title, $content_url, do_lang_tempcode('SUCCESS'));
    }
}


/*FUDGE...

Before this can be an official Composr feature new content_meta_aware hooks are needed. Currently for instance there's no 'post' one.
*/
