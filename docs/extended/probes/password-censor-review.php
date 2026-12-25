<?php
// Run with php docs/extended/probes/password-censor-review.php /path/to/core
if (PHP_SAPI !== 'cli') {
    exit(2);
}
require $argv[1] . '/sources_custom/password_censor.php';

function get_forum_type() { return 'cns'; }
function get_member() { return 2; }
function get_param_integer($name, $default) { return $default; }
function addon_installed($name) { return true; }
function get_option($name, $missing_ok = false) { return $GLOBALS['forum_name']; }
function get_table_prefix() { return 'site_'; }
function multi_lang_content() { return $GLOBALS['multi']; }

class ReviewFixture
{
    public $queries = array();
    public $forums = array(array('id' => 8));

    public function is_super_admin($member) { return true; }
    public function table_exists($name) { return $name === 'tickets'; }
    public function get_table_prefix() { return 'forum_'; }
    public function query_select($table, $fields, $where, $end, $max) { return $this->forums; }

    public function query($sql, $limit)
    {
        if (!str_starts_with($sql, 'SELECT ') || ($limit > 101)) {
            throw new RuntimeException('Unexpected database operation');
        }
        $this->queries[] = $sql;
        if (str_contains($sql, 'FROM site_tickets')) {
            return array(array('topic_id' => 2));
        }
        if (str_contains($sql, 'JOIN forum_f_topics')) {
            return array(
                array('p_topic_id' => 2, 't_forum_id' => 8, 't_pt_from' => null, 't_pt_to' => null),
                array('p_topic_id' => 3, 't_forum_id' => null, 't_pt_from' => 2, 't_pt_to' => 3),
                array('p_topic_id' => 4, 't_forum_id' => 8, 't_pt_from' => null, 't_pt_to' => null),
                array('p_topic_id' => 5, 't_forum_id' => null, 't_pt_from' => null, 't_pt_to' => null),
            );
        }
        return array_map(function ($id) {
            return array('id' => $id, 'p_time' => 0, 'p_topic_id' => $id);
        }, range(1, 101));
    }
}

$checks = 0;
function check_review($condition)
{
    if (!$condition) {
        throw new RuntimeException('Failed review check ' . strval($GLOBALS['checks'] + 1));
    }
    $GLOBALS['checks']++;
}

foreach (array(false, true) as $multi) {
    foreach (array('8', '', 'unknown', 'ambiguous') as $forum_name) {
        $FORUM_DB = $SITE_DB = $FORUM_DRIVER = new ReviewFixture();
        if ($forum_name === 'unknown') {
            $FORUM_DB->forums = array();
        } elseif ($forum_name === 'ambiguous') {
            $FORUM_DB->forums[] = array('id' => 9);
        }
        $SITE_INFO['password_censor_review_days'] = $multi ? 60 : -1;
        ob_start();
        password_censor();
        $output = ob_get_clean();
        $queries = $FORUM_DB->queries;
        check_review(str_contains($output, 'Minimum post age in days = ' . ($multi ? '60' : '30')));
        check_review(str_contains($output, 'Posts examined in batch = 100'));
        check_review(str_contains($output, 'Continue with ?after=100'));
        check_review(str_contains($output, 'mapped root tickets = ' . (($forum_name === '8') ? '1' : 'unavailable')));
        check_review(str_contains($output, 'private-topic posts = 1'));
        check_review(!str_contains($output, 'SELECT'));
        check_review(count($queries) === (($forum_name === '8') ? 3 : 2));
        check_review(str_contains(end($queries), $multi ? 'forum_translate' : 'LOWER(p.p_post)'));
    }
}
echo strval($checks) . " checks passed\n";
