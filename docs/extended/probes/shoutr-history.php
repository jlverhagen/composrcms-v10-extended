<?php
// CLI only. Exercise the real chat history and private tag filters with an in-memory row source.
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 3) . '/sources/chat.php';

function verify_history($ok, $why)
{
    if (!$ok) {
        throw new RuntimeException($why);
    }
}

function get_table_prefix() { return 'cms_'; }
function list_to_map($key, $rows) { return array_column($rows, null, $key); }
function get_member() { return 2; }
function is_guest() { return false; }
function get_timezoned_date($time) { return strval($time); }
function db_map_restrict($row, $keys) { return array_intersect_key($row, array_flip($keys)); }
function make_string_tempcode($text)
{
    return new class($text) {
        public function __construct(private string $text) {}
        public function evaluate() { return $this->text; }
    };
}
function get_translated_tempcode($table, $row, $field) { return make_string_tempcode($row[$field]); }

$TABLE_LANG_FIELDS_CACHE = array();
$FORUM_DRIVER = new class {
    public function get_username($id) { return 'user' . $id; }
    public function get_member_from_username($name) { return 3; }
};

class HistoryFixture
{
    public $limits = array();
    public $rows = array();

    public function query($sql, $limit)
    {
        verify_history(str_contains($sql, 'room_id=1') && str_contains($sql, 'system_message=0'), 'scope');
        verify_history(str_ends_with($sql, 'ORDER BY date_and_time DESC,id DESC'), 'order');
        $rows = $this->rows;
        if ($this->limits) {
            verify_history(preg_match('/main.date_and_time<([0-9]+) OR .main.date_and_time=([0-9]+) AND main.id<([0-9]+)/', $sql, $m) && $m[1] === $m[2], 'cursor');
            $rows = array_filter($rows, fn($r) => array($r['date_and_time'], $r['id']) < array((int)$m[1], (int)$m[3]));
        }
        $this->limits[] = $limit;
        return array_slice($rows, 0, $limit);
    }
}

foreach (array(0, 7, 107, 154, 155, 157) as $hidden) {
    $SITE_DB = new HistoryFixture();
    for ($id = $hidden + 2; $id >= 1; --$id) {
        $SITE_DB->rows[] = array(
            'room_id' => 1, 'id' => $id, 'date_and_time' => 100 + intdiv($id, 4),
            'member_id' => 4, 'system_message' => 0,
            'the_message' => ($id <= 2) ? 'public' . $id : '[private=&quot;user3&quot;]hidden[/private]',
        );
    }
    $result = chat_get_shoutbox_history(1, array(array('id' => 1)), 2, 'site', false);
    $expected = ($hidden <= 154) ? array(1, 2) : (($hidden === 155) ? array(2) : array());
    verify_history(array_column($result, 'id') === $expected, 'visible rows at ' . $hidden);
    $pages = ($hidden === 0) ? 1 : (($hidden === 7) ? 2 : 4);
    verify_history($SITE_DB->limits === array_slice(array(6, 50, 50, 50), 0, $pages), 'read budget');
}
$SITE_DB = new HistoryFixture();
verify_history(chat_get_shoutbox_history(1, array(), 0, 'site', false) === array() && !$SITE_DB->limits, 'zero limit');
echo "History checks passed on " . PHP_VERSION . "\n";
