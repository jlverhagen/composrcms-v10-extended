<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    password_censor
 */

function init__password_censor()
{
    define('PASSWORD_CENSOR__PRE_SCAN', 0);
    define('PASSWORD_CENSOR__INTERACTIVE_SCAN', 1);
    define('PASSWORD_CENSOR__TIMEOUT_SCAN', 2);
}

function password_censor($auto = false, $display = true, $days_ago = 30)
{
    // Preserve the legacy signature, but never run a background scan or edit posts.
    if (!$auto && $display) {
        password_censor_review();
    }
}

/**
 * Count posts with explicit tag pairs, without loading message text into PHP.
 * The cursor walks all posts so even sparse matches have bounded batches.
 */
function password_censor_review()
{
    if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
        http_response_code(403);
        exit('Permission denied');
    }
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: private, no-store');
    if ((get_forum_type() !== 'cns') || (!isset($GLOBALS['FORUM_DB']))) {
        echo "This report requires Conversr.\n";
        return;
    }

    $db = $GLOBALS['FORUM_DB'];
    $prefix = $db->get_table_prefix();
    $after = max(0, get_param_integer('after', 0));
    $days = $GLOBALS['SITE_INFO']['password_censor_review_days'] ?? 30;
    if ((!is_int($days)) || ($days < 1) || ($days > 36500)) {
        $days = 30;
    }
    $cutoff = time() - $days * 86400;
    $rows = $db->query('SELECT id,p_time,p_topic_id FROM ' . $prefix . 'f_posts WHERE id>' . strval($after) . ' ORDER BY id', 101);
    $more = count($rows) > 100;
    if ($more) {
        array_pop($rows);
    }

    $ticket_forum = null;
    if (addon_installed('tickets') && $GLOBALS['SITE_DB']->table_exists('tickets')) {
        $name = trim(strval(get_option('ticket_forum_name', true)));
        if ($name !== '') {
            $where = ctype_digit($name) ? array('id' => intval($name)) : array('f_name' => $name);
            $forums = $db->query_select('f_forums', array('id'), $where, '', 2);
            if (count($forums) === 1) {
                $ticket_forum = intval($forums[0]['id']);
            }
        }
    }

    $topics = array();
    $posts = array();
    foreach ($rows as $row) {
        $after = intval($row['id']);
        if ($row['p_time'] <= $cutoff) {
            $posts[] = $after;
            $topics[] = intval($row['p_topic_id']);
        }
    }

    $tickets = 0;
    $private = 0;
    if (!empty($posts)) {
        $mapped = array();
        if ($ticket_forum !== null) {
            $sql = 'SELECT DISTINCT topic_id FROM ' . get_table_prefix() . 'tickets WHERE forum_id=' . strval($ticket_forum) . ' AND topic_id IN (' . implode(',', $topics) . ')';
            foreach ($GLOBALS['SITE_DB']->query($sql, 100) as $ticket) {
                $mapped[$ticket['topic_id']] = true;
            }
        }

        $pattern = " LIKE '%[self!_destruct]%[/self!_destruct]%' ESCAPE '!'";
        $match = multi_lang_content()
            ? 'EXISTS (SELECT 1 FROM ' . $prefix . 'translate tr WHERE tr.id=p.p_post AND LOWER(tr.text_original)' . $pattern . ')'
            : 'LOWER(p.p_post)' . $pattern;
        $sql = 'SELECT p.p_topic_id,t.t_forum_id,t.t_pt_from,t.t_pt_to FROM ' . $prefix . 'f_posts p JOIN ' . $prefix . 'f_topics t ON t.id=p.p_topic_id'
            . ' WHERE p.id IN (' . implode(',', $posts) . ') AND p.p_time<=' . strval($cutoff) . ' AND ' . $match;
        foreach ($db->query($sql, 100) as $post) {
            if (($post['t_forum_id'] === null) && ($post['t_pt_from'] !== null) && ($post['t_pt_to'] !== null)) {
                $private++;
            } elseif (isset($mapped[$post['p_topic_id']]) && ($post['t_forum_id'] !== null) && (intval($post['t_forum_id']) === $ticket_forum)) {
                $tickets++;
            }
        }
    }

    echo "Read-only self_destruct review. No changes made.\n";
    echo 'Minimum post age in days = ' . strval($days) . "\n";
    echo 'Posts examined in batch = ' . strval(count($rows)) . "\n";
    echo 'Tagged posts in mapped root tickets = ' . (($ticket_forum === null) ? 'unavailable' : strval($tickets)) . "\n";
    echo 'Tagged private-topic posts = ' . strval($private) . "\n";
    echo $more ? 'Continue with ?after=' . strval($after) . "\n" : "End of report.\n";
}

function _password_censor($text, $scan_type = 1, $explicit_only = false)
{
    $original_text = $text;

    if (($explicit_only) || (strpos($text, '[self_destruct') !== false) || (strpos($text, '[encrypt') !== false)) { // Explicit control, Comcode writer knows what they're doing
        if ($scan_type != PASSWORD_CENSOR__PRE_SCAN) {
            $matches = array();
            $num_matches = preg_match_all('#\[self_destruct[^\]]*\](.*)\[/self_destruct\]#Us', $text, $matches);
            for ($i = 0; $i < $num_matches; $i++) {
                $text = str_replace($matches[0][$i], ($scan_type == PASSWORD_CENSOR__INTERACTIVE_SCAN) ? '(auto-censored)' : '(self-destructed)', $text);
            }
        }

        $matches = array();
        $num_matches = preg_match_all('#\[encrypt[^\]]*\](.*)\[/encrypt\]#Us', $text, $matches);
        for ($i = 0; $i < $num_matches; $i++) {
            if ($scan_type != PASSWORD_CENSOR__PRE_SCAN) {
                $text = str_replace($matches[0][$i], '(encrypted)', $text);
            } else {
                require_code('encryption');
                if (is_encryption_enabled()) {
                    $text = str_replace($matches[0][$i], '[encrypt]' . encrypt_data($matches[1][$i]) . '[/encrypt]', $text);
                } else {
                    $text = str_replace($matches[0][$i], '(encryption not available, cannot save)', $text);
                }
            }
        }
    } else { // Try and detect things to censor
        if ($scan_type != PASSWORD_CENSOR__PRE_SCAN) {
            $matches = array();
            $num_matches = preg_match_all('#(^|[^\w])([^\s"\'=]{5,30})#', $text, $matches);
            for ($i = 0; $i < $num_matches; $i++) {
                $m = $matches[2][$i];

                // Strip tags, so these aren't considered for passwords
                $m = preg_replace('#\[[^\]]+\]#', '', $m);
                $m = preg_replace('#\<[^\>]+\>#', '', $m);

                // Strip brackets
                $m = ltrim($m, '<[{(');
                $m = rtrim($m, '>]})');

                if ($m == '') {
                    continue;
                }
                if (strtolower(trim($m, ':')) == 'password') {
                    continue;
                }
                if (strtolower(trim($m, ':')) == 'username') {
                    continue;
                }
                if (strtolower($m) == 'reminder') {
                    continue;
                }
                if (!is_null($GLOBALS['FORUM_DRIVER']->get_member_from_username($m))) {
                    continue; // A username
                }
                if ((strpos($m, '://') !== false) || (preg_match('#://[^ ]*' . preg_quote($m, '#') . '#', $text) != 0)) {
                    continue; // Part of a URL
                }

                $c = 0;
                if (preg_match('#\d#', $m) != 0) {
                    $c++;
                }
                if (preg_match('#,+[A-Z]#', $m) != 0) {
                    $c++;
                }
                if (preg_match('#[a-z]#', $m) != 0) {
                    $c++;
                }
                if (preg_match('#[^\w]#', $m) != 0) {
                    $c++;
                }
                if ((is_numeric($m)) && (strlen($m) > 6)) {
                    $c++;
                }
                if (preg_match('#(password|pass|pword|pw|p/w)\s*:?=?\s+' . preg_quote($m, '#') . '#i', $text) != 0) {
                    $c += 2;
                }
                if ($c >= 3) {
                    $text = str_replace($m, '(auto-censored)', $text);
                }
            }
        }
    }

    return $text;
}
