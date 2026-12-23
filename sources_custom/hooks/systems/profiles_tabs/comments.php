<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    member_comments
 */

/**
 * Hook class.
 */
class Hook_profiles_tabs_comments
{
    /**
     * Find whether this hook is active.
     *
     * @param  MEMBER $member_id_of The ID of the member who is being viewed
     * @param  MEMBER $member_id_viewing The ID of the member who is doing the viewing
     * @return boolean Whether this hook is active
     */
    public function is_active($member_id_of, $member_id_viewing)
    {
        return ($GLOBALS['FORUM_DRIVER']->get_username($member_id_of) !== null);
    }

    /**
     * Render function for profile tab hooks.
     *
     * @param  MEMBER $member_id_of The ID of the member who is being viewed
     * @param  MEMBER $member_id_viewing The ID of the member who is doing the viewing
     * @param  boolean $leave_to_ajax_if_possible Whether to leave the tab contents null, if tis hook supports it, so that AJAX can load it later
     * @return array A tuple: The tab title, the tab contents, the suggested tab order, the icon
     */
    public function render_tab($member_id_of, $member_id_viewing, $leave_to_ajax_if_possible = false)
    {
        require_lang('member_comments');

        $title = do_lang_tempcode('MEMBER_COMMENTS');

        $order = 25;

        if ($leave_to_ajax_if_possible && !has_interesting_post_fields()) {
            return array($title, null, $order, 'feedback/comment');
        }

        if (!$this->is_active($member_id_of, $member_id_viewing)) {
            return array($title, do_lang_tempcode('MEMBER_COMMENTS_UNAVAILABLE'), $order, 'feedback/comment');
        }

        // The backing forum is a site resource, not a per-viewer translation.
        $forum_name = do_lang('MEMBER_COMMENTS_FORUM_NAME', null, null, null, 'EN');
        $db = $GLOBALS['FORUM_DB'];
        if (isset($GLOBALS['SITE_INFO']['member_comments_forum_id'])) {
            $forum_id = $GLOBALS['SITE_INFO']['member_comments_forum_id'];
            if ((!is_int($forum_id)) || ($forum_id < 1) || ($db->query_select_value_if_there('f_forums', 'id', array('id' => $forum_id)) === null)) {
                return array($title, do_lang_tempcode('MEMBER_COMMENTS_UNAVAILABLE'), $order, 'feedback/comment');
            }
        } else {
            $forum_id = $GLOBALS['FORUM_DRIVER']->forum_id_from_name($forum_name);
        }
        if (is_null($forum_id)) {
            // Do not replace a renamed forum with a new empty one. An
            // administrator must identify the original forum in configuration.
            // Both Spanish spellings have shipped in source trees. Even
            // an empty forum may carry administrator-defined permissions.
            $aliases = db_string_equal_to('f_name', 'Comentarios de miembr') . ' OR ' . db_string_equal_to('f_name', 'Comentarios de miembros');
            if ($db->query_select('f_forums', array('id'), null, 'WHERE ' . $aliases, 1)) {
                return array($title, do_lang_tempcode('MEMBER_COMMENTS_UNAVAILABLE'), $order, 'feedback/comment');
            }
            $previous = $db->query_select('f_topics', array('id'), null, "WHERE t_description LIKE '%" . db_encode_like('block_main_comments_') . "%" . db_encode_like('_member') . "' OR t_description LIKE '%" . db_encode_like('block_main_comments_') . "%" . db_encode_like('_member_id') . "'", 1);
            if (!empty($previous)) {
                return array($title, do_lang_tempcode('MEMBER_COMMENTS_UNAVAILABLE'), $order, 'feedback/comment');
            }
            $forum_id = $this->resolve_missing_forum($forum_name);
            if ($forum_id === null) {
                return array($title, do_lang_tempcode('MEMBER_COMMENTS_UNAVAILABLE'), $order, 'feedback/comment');
            }

            $GLOBALS['FORUM_NAMES_TO_IDS_CACHE'][$forum_name] = $forum_id;
        }

        // Only reuse an old subscription category after explicit review. Never
        // look up a discussion using the current occupant of a username.
        $page = strval($member_id_of);
        $param = 'member_id';
        $topics = $GLOBALS['SITE_INFO']['member_comments_legacy_topics'] ?? array();
        if (isset($topics[$member_id_of])) {
            $page = $this->reviewed_page($topics[$member_id_of], $forum_id, $member_id_of);
            if ($page === null) {
                return array($title, do_lang_tempcode('MEMBER_COMMENTS_UNAVAILABLE'), $order, 'feedback/comment');
            }
            $param = 'member';
        }

        $forum_name = strval($forum_id);
        $key = 'block_main_comments_' . $page . '_' . $param;
        if ($param === 'member_id') {
            $matches = $this->matching_topics($forum_id, array($key));
            if (count($matches) > 1) {
                return array($title, do_lang_tempcode('MEMBER_COMMENTS_UNAVAILABLE'), $order, 'feedback/comment');
            }
        }
        // Resolve without a translated prefix before the block renders or
        // posts. CNS caches this lookup by forum and identifier for the request.
        $resolved = $GLOBALS['FORUM_DRIVER']->find_topic_id_for_topic_identifier($forum_name, $key);
        if (($param === 'member') && ($resolved != $topics[$member_id_of])) {
            return array($title, do_lang_tempcode('MEMBER_COMMENTS_UNAVAILABLE'), $order, 'feedback/comment');
        }

        // The comments block exposes notification controls. A missing row may be
        // an explicit unsubscribe, so viewing a profile must leave it absent.
        $content = do_template('CNS_MEMBER_PROFILE_COMMENTS', array('_GUID' => '5ce1949e4fa0d247631f52f48698df4e', 'MEMBER_ID' => strval($member_id_of), 'FORUM_NAME' => $forum_name, 'COMMENT_PAGE' => $page, 'COMMENT_PARAM' => $param));
        $content->handle_symbol_preprocessing();

        return array($title, $content, $order, 'feedback/comment');
    }

    /**
     * Validate a site administrator's mapping. Restrict the first version to
     * canonical numeric links and simple legacy keys. Leave other topics intact.
     *
     * @param  AUTO_LINK $topic_id Reviewed topic
     * @param  AUTO_LINK $forum_id Profile comments forum
     * @param  MEMBER $owner Profile member ID
     * @return ?string Original block page (null: unavailable)
     */
    private function reviewed_page($topic_id, $forum_id, $owner)
    {
        if (!is_int($topic_id) || ($topic_id < 1)) {
            return null;
        }
        $db = $GLOBALS['FORUM_DB'];
        $rows = $db->query_select('f_topics', array('t_description', 't_description_link'), array('id' => $topic_id, 't_forum_id' => $forum_id), '', 1);
        $url = get_base_url() . '/' . get_module_zone('members') . '/index.php?page=members&type=view&id=' . strval($owner);
        if ((!isset($rows[0])) || (strlen($url) >= 255) || ($rows[0]['t_description_link'] !== $url)) {
            return null;
        }

        $description = $rows[0]['t_description'];
        $separator = strpos($description, ': #');
        if ($separator !== false) {
            $description = substr($description, $separator + 3);
        }
        if (preg_match('#^block_main_comments_([a-zA-Z0-9_. -]+)_member$#D', $description, $matches) !== 1) {
            return null;
        }

        // Match the driver's legacy title fallback too. Refuse duplicates,
        // including a conflicting ID-based discussion created before review.
        $found = $this->matching_topics($forum_id, array($description, 'block_main_comments_' . strval($owner) . '_member_id'));
        return ((count($found) === 1) && ($found[0]['id'] == $topic_id)) ? $matches[1] : null;
    }

    /**
     * Detect ambiguous keys across translated descriptions and legacy titles.
     *
     * @param  AUTO_LINK $forum_id Profile comments forum
     * @param  array $keys Discussion identifiers
     * @return array At most two matching topic IDs
     */
    private function matching_topics($forum_id, $keys)
    {
        $conditions = array();
        foreach ($keys as $key) {
            $conditions[] = db_string_equal_to('t_description', $key);
            $conditions[] = "t_description LIKE '%: #" . db_encode_like($key) . "'";
            $conditions[] = "t_cache_first_title LIKE '% (#" . db_encode_like($key) . ")'";
        }
        return $GLOBALS['FORUM_DB']->query_select('f_topics', array('id'), array('t_forum_id' => $forum_id), ' AND (' . implode(' OR ', $conditions) . ')', 2);
    }

    /**
     * Resolve a cached miss, serialising first views on the forum database.
     *
     * @param  SHORT_TEXT $forum_name The configured language string
     * @return ?AUTO_LINK The forum ID (null: unavailable)
     */
    private function resolve_missing_forum($forum_name)
    {
        $db = $GLOBALS['FORUM_DB'];
        $prefix = $db->get_table_prefix();
        $lock = null;
        if (substr(get_db_type(), 0, 5) === 'mysql') {
            // MyISAM cannot rely on row locks. Keep all lock operations and
            // the second lookup on the same writer, including on satellite sites.
            $lock = "SHA2(CONCAT(DATABASE(), ':', '" . db_escape_string($prefix . 'member_comments') . "'), 256)";
            $rows = $db->_query('SELECT GET_LOCK(' . $lock . ', 5) AS acquired', null, null, false, false, array(), '', false, true);
            if ((int)($rows[0]['acquired'] ?? 0) !== 1) {
                return null;
            }
        }

        try {
            $rows = $db->_query('SELECT id FROM ' . $prefix . 'f_forums WHERE ' . db_string_equal_to('f_name', $forum_name), 1, null, false, false, array(), '', false, true);
            if (isset($rows[0])) {
                return $rows[0]['id'];
            }

            $parent = db_get_first_id();
            if ($db->query_select_value_if_there('f_forums', 'id', array('id' => $parent)) === null) {
                return null;
            }

            require_code('cns_forums_action');
            // CNS supports an ungrouped forum when there are no groupings.
            $grouping = $db->query_select_value('f_forum_groupings', 'MIN(id)');
            $val = $db->query_select_value('f_forums', 'AVG(f_allows_anonymous_posts)');
            $anonymous = is_null($val) ? 1 : intval(round($val));

            return cns_make_forum($forum_name, '', $grouping, array(), $parent, 20, 1, 1, '', '', '', 'last_post', 1, $anonymous);
        } finally {
            if ($lock !== null) {
                $db->_query('SELECT RELEASE_LOCK(' . $lock . ')', null, null, false, false, array(), '', false, true);
            }
        }
    }
}
