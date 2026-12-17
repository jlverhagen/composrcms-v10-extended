<div class="wide_table_wrap">
    <table class="columned_table results_table wide_table">
        <thead>
        <tr>
            <th>Avatar</th>
            <th>Member</th>
            <th>Average post length</th>
            <th>Number of posts</th>
        </tr>
        </thead>
        <?php
        i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

        $max = array_key_exists('max', $map) ? intval($map['max']) : 10;

        require_code('cns_forums');
        $prefix = $GLOBALS['FORUM_DB']->get_table_prefix();
        $translated = multi_lang_content();
        $length = db_function('LENGTH', array($translated ? 'tr.text_original' : 'p.p_post'));

        // Rank ordinary posts in forums the viewer can read. Personal topics
        // and messages addressed to a single reader never enter the ranking.
        $sql = 'SELECT m.id,AVG(' . $length . ') AS avg,COUNT(*) AS cnt'
            . ' FROM ' . $prefix . 'f_members m'
            . ' INNER JOIN ' . $prefix . 'f_posts p ON p.p_poster=m.id'
            . ' INNER JOIN ' . $prefix . 'f_topics t ON t.id=p.p_topic_id'
            . ' INNER JOIN ' . $prefix . 'f_forums f ON f.id=t.t_forum_id';
        if ($translated) {
            $sql .= ' LEFT JOIN ' . $prefix . 'translate tr ON tr.id=p.p_post';
        }
        $sql .= ' WHERE p.p_validated=1 AND t.t_validated=1 AND p.p_intended_solely_for IS NULL'
            . ' AND (' . get_forum_access_sql('f.id') . ')'
            . ' AND m.id<>' . strval($GLOBALS['FORUM_DRIVER']->get_guest_id())
            . ' GROUP BY m.id ORDER BY avg DESC, m.id ASC';
        $members = $GLOBALS['FORUM_DB']->query($sql, $max);

        foreach ($members as $_member) {
            $member = $_member['id'];
            $av_post_length = $_member['avg'];

            $_avatar_url = escape_html($GLOBALS['FORUM_DRIVER']->get_member_avatar_url($member));
            $link = $GLOBALS['FORUM_DRIVER']->member_profile_url($member, false, true);
            if (is_object($link)) {
                $link = $link->evaluate();
            }
            $_link = escape_html($link);
            $_avatar = ($_avatar_url != '') ? ('<img alt="Avatar" src="' . $_avatar_url . '" />') : '';
            $_username = escape_html($GLOBALS['FORUM_DRIVER']->get_username($member, true));
            $_av_post_length = escape_html(integer_format(intval($av_post_length)));
            $_num_posts = escape_html(integer_format($_member['cnt']));

            echo <<<END
            <tr>
                    <td>{$_avatar}</td>
                    <td><a href="{$_link}">{$_username}</a></td>
                    <td>{$_av_post_length} letters</td>
                    <td>{$_num_posts} posts</td>
            </tr>
END;
        }
        ?>
    </table>
</div>
