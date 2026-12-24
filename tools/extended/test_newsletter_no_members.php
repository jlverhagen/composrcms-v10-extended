<?php
// Standalone CLI probe. Deliberately no database write methods or mail transport.
if (PHP_SAPI !== 'cli') {
    exit;
}
error_reporting(E_ALL);
set_error_handler(function ($level, $message) {
    throw new RuntimeException($message);
});

function verify182($result, $message)
{
    if (!$result) {
        throw new RuntimeException($message);
    }
}

function get_member() { return $GLOBALS['viewer']; }
function get_forum_type() { return $GLOBALS['forum']; }
function addon_installed($name) { return $GLOBALS['addons'][$name]; }
function access_denied($type) { echo 'denied'; }
function get_screen_title($title, $lang) { return new Text182($title); }
function make_string_tempcode($text) { return new Text182($text); }
function escape_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function get_param_integer($key, $default) { return $_GET[$key] ?? $default; }
function build_url($params, $zone) { return new Text182('?start=' . $params['start']); }

class Text182
{
    public function __construct(private $text) {}
    public function evaluate_echo() { echo $this->text; }
    public function evaluate() { return $this->text; }
}

class Members182
{
    public $calls = 0;
    public function is_super_admin($id) { return $id === 2; }
    public function query_select($table, $fields, $where, $sort, $limit)
    {
        $this->calls++;
        $email = $where['m_email_address'];
        verify182($table === 'f_members' && $limit === 2 && trim($email) !== '', 'member lookup');
        $row = array('m_email_address' => $email, 'm_validated' => 1, 'm_validated_email_confirm_code' => '');
        switch ($email) {
            case 'two': return array($row, $row);
            case 'case': $row['m_email_address'] = 'CASE'; break;
            case 'pending': $row['m_validated_email_confirm_code'] = 'hidden-code'; break;
            case 'review': $row['m_validated'] = 0; break;
            case '<tag>': return array();
        }
        return array($row);
    }
}

class Links182
{
    public $calls = 0;
    public function query_select($table, $fields, $where, $sort, $limit, $start)
    {
        $this->calls++;
        verify182($table === 'newsletter_subscribe' && $sort === 'ORDER BY email, newsletter_id' && $limit === 26, 'bounded list');
        $rows = array();
        $emails = array_merge(array('', '<tag>', 'case', 'pending', 'review', 'two'), array_fill(0, 20, 'verified'));
        foreach ($emails as $id => $email) {
            $rows[] = array('email' => $email, 'the_level' => 2, 'newsletter_id' => $id);
        }
        return array_slice($rows, $start, $limit);
    }
}

function render182($offset = 0)
{
    $_GET['start'] = $offset;
    ob_start();
    include dirname(__DIR__, 2) . '/adminzone/pages/minimodules_custom/admin_newsletter_members.php';
    return ob_get_clean();
}

$base = dirname(__DIR__, 2) . '/sources_custom/hooks/systems/';
require $base . 'cron/newsletter_no_members.php';
require $base . 'page_groupings/newsletter_no_members.php';
$viewer = 2;
$forum = 'cns';
$addons = array('newsletter' => true, 'unvalidated' => true);
$SITE_DB = new Links182();
$FORUM_DB = $FORUM_DRIVER = new Members182();
$menu = new Hook_page_groupings_newsletter_no_members();
foreach (array(0, 0, 1, 1) as $mode) {
    $_GET['backlog'] = $mode;
    (new Hook_cron_newsletter_no_members())->run();
}
$viewer = 3;
verify182(render182() === 'denied' && !$menu->run(), 'ordinary viewer');
$viewer = 2;
$forum = 'external';
verify182(!$menu->run() && str_contains(render182(), 'requires'), 'external forum');
$forum = 'cns';
$addons['newsletter'] = false;
verify182(!$menu->run() && str_contains(render182(), 'requires'), 'missing newsletter');
verify182(!$SITE_DB->calls && !$FORUM_DB->calls, 'unexpected data access');
$addons['newsletter'] = true;
verify182(count($menu->run()) === 1 && !$menu->run(3), 'viewer-specific menu');
$html = render182(-1);
verify182(substr_count($html, 'Confirmed member match') === 19 && $FORUM_DB->calls === 6, 'reuse matches per page');
verify182(substr_count($html, 'Ambiguous') === 3 && !str_contains($html, 'hidden-code'), 'ambiguous or private');
foreach (array('Missing address', '&lt;tag&gt;', 'No member match', 'Email confirmation pending', 'Account validation pending', '?start=25') as $text) {
    verify182(str_contains($html, $text), $text);
}
$last = render182(25);
verify182(str_contains($last, '?start=0') && !str_contains($last, 'Next subscriptions'), 'last page');
verify182(str_contains(render182(50), 'No subscriptions'), 'empty page');
echo PHP_VERSION . " newsletter report passed\n";
