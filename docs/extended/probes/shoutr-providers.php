<?php
// CLI only. Exercise real forum adapters and chat logic without a live provider or CMS database.
// Run once per PHP version from the Core checkout: php docs/extended/probes/shoutr-providers.php
if (PHP_SAPI !== 'cli') {
    exit;
}

error_reporting(E_ALL);
set_error_handler(function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});
$base = dirname(__DIR__, 3) . '/sources/';
require $base . 'forum_stub.php';
require $base . 'chat.php';

function require_code($name)
{
    if (str_starts_with($name, 'forum/shared/')) {
        require_once $GLOBALS['base'] . $name . '.php';
    }
}
function db_get_first_id() { return 1; }
function get_forum_type() { return $GLOBALS['adapter']; }
function get_member() { return $GLOBALS['viewer']; }
function is_guest($member = null) { return ($member ?? get_member()) === $GLOBALS['FORUM_DRIVER']->get_guest_id(); }
function get_charset() { return 'UTF-8'; }
function do_lang($key) { return ucfirst(strtolower($key)); }
function do_lang_tempcode($key) { return make_string_tempcode($key); }
function escape_html($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function has_category_access($id, $module, $room) { return $GLOBALS['category'] && $module === 'chat' && $room === '1'; }
function cns_get_members_groups($id) { return array(7 => true); }
function collapse_1d_complexity($key, $rows) { return array_column($rows, $key); }
function collapse_2d_complexity($key, $value, $rows) { return array_column($rows, $value, $key); }
function get_table_prefix() { return 'cms_'; }
function list_to_map($key, $rows) { return array_column($rows, null, $key); }
function get_timezoned_date($time) { return strval($time); }
function db_map_restrict($row, $keys) { return array_intersect_key($row, array_flip($keys)); }
function make_string_tempcode($text)
{
    return new class($text) {
        public function __construct(private string $text) {}
        public function evaluate() { return $this->text; }
    };
}
function do_template($name, $args)
{
    check_provider($name === 'CHAT_PRIVATE', 'template');
    return make_string_tempcode($args['MESSAGE']);
}
function get_translated_tempcode($table, $row, $field) { return make_string_tempcode($row[$field]); }

function check_provider($ok, $step)
{
    if (!$ok) {
        throw new RuntimeException($step);
    }
    ++$GLOBALS['checks'];
}

class ProviderRows
{
    public $sparse = false;

    public function get_table_prefix() { return 'forum_'; }
    public function query_select_value_if_there($table, $field, $where)
    {
        foreach ($GLOBALS['FORUM_DRIVER']->MEMBER_ROWS_CACHED as $id => $row) {
            if (($row !== null) && (($row[key($where)] ?? null) === current($where))) {
                return $id;
            }
        }
        return null;
    }

    public function query_select($table, $fields, $where)
    {
        if ($this->sparse && (($table === 'user_group') || ($fields === array('u_member_group')))) {
            return array();
        }
        if ($table === 'user_group') {
            return array(array('group_id' => 7), array('group_id' => 8));
        }
        if ($fields === array('u_member_group')) {
            return array(array('u_member_group' => 7));
        }
        if ($table === 'user2groups') {
            return array(array('groupid' => 7));
        }
        return array(); // No row for the missing author.
    }

    public function query($query)
    {
        if (str_contains($query, 'user_groups')) {
            return array(array('member_group' => 7, 'mem_gr_name' => 'Members'));
        }
        if (str_contains($query, 'forum_groups')) {
            return array(array('group_id' => 7, 'group_name' => 'Members'));
        }
        throw new RuntimeException('unexpected provider query');
    }
}

class ProviderChatRows
{
    public function query($sql, $limit)
    {
        check_provider(str_contains($sql, 'room_id=1'), 'room scope');
        check_provider(str_contains($sql, 'system_message=0') !== $GLOBALS['feedback'], 'system filter');
        $rows = array();
        foreach (array(1 => 'public', 2 => '[private=&quot;Receiver&quot;]direct[/private]', 3 => 'missing') as $id => $message) {
            $rows[] = array('room_id' => 1, 'id' => $id, 'member_id' => ($id === 3) ? 99 : 41,
                'date_and_time' => 100 + $id, 'system_message' => 0, 'the_message' => $message);
        }
        if ($GLOBALS['feedback']) {
            $rows[] = array('room_id' => 1, 'id' => 4, 'member_id' => 42, 'date_and_time' => 104,
                'system_message' => 1, 'the_message' => '[private=&quot;Receiver&quot;]notice[/private]');
        }
        return array_reverse($rows);
    }
}

$SITE_DB = new ProviderChatRows();
$TABLE_LANG_FIELDS_CACHE = array();
$failures = 0;
foreach (glob($base . 'forum/*.php') as $path) {
    $adapter = basename($path, '.php');
    $feedback = false;
    $checks = 0;
    try {
        require_once $path;
        $class = 'Forum_driver_' . $adapter;
        $FORUM_DRIVER = new $class();
        $FORUM_DRIVER->connection = new ProviderRows();
        $USER_NAME_CACHE = $USERS_GROUPS_CACHE = $USERGROUP_LIST_CACHE = array();
        $IS_SUPER_ADMIN_CACHE = array(41 => false, 42 => false, 43 => false);
        $viewer = 42;
        $category = true;
        check_provider($FORUM_DRIVER->get_username($FORUM_DRIVER->get_guest_id()) === 'Guest', 'guest');
        if ($adapter === 'none') {
            check_provider($FORUM_DRIVER->get_username(1) === 'admin', 'local admin');
            check_provider($FORUM_DRIVER->get_username(99) === 'Guest', 'no-forum fallback');
        } else {
            foreach (array(41 => 'Sender', 42 => 'Receiver', 43 => 'Other') as $id => $name) {
                $row = array_fill_keys(array('m_username', 'username', 'name', 'members_display_name', 'real_name', 'realName', 'memberName', 'user_name'), $name);
                $row['username_clean'] = strtolower($name);
                $row += array_fill_keys(array('mgroup', 'member_group_id', 'usergroup', 'group_id', 'id_group', 'ID_GROUP', 'usergroupid', 'groupid', 'user_group_id'), 7);
                $row += array_fill_keys(array('mgroup_others', 'additionalgroups', 'additional_groups', 'additionalGroups'), '');
                $row += array('id_post_group' => 8, 'ID_POST_GROUP' => 8);
                $FORUM_DRIVER->MEMBER_ROWS_CACHED[$id] = $row;
            }
            check_provider($FORUM_DRIVER->get_username(42) === 'Receiver', 'display');
            check_provider($FORUM_DRIVER->get_member_from_username('Receiver') === 42, 'lookup');
            $room = array('id' => 1, 'room_owner' => 41, 'is_im' => 0, 'allow_list' => '', 'disallow_list' => '', 'allow_list_groups' => '', 'disallow_list_groups' => '');
            foreach (array('allow_list' => '42', 'allow_list_groups' => '7', 'disallow_list' => '42', 'disallow_list_groups' => '7') as $key => $value) {
                check_provider(check_chatroom_access(array($key => $value) + $room, true) === str_starts_with($key, 'allow'), $key);
            }
            $category = false;
            check_provider(!check_chatroom_access($room, true), 'category');
            $category = true;
            foreach (array(41, 42, 43) as $viewer) {
                $rows = chat_get_shoutbox_history(1, array($room), 5, 'site', false);
                check_provider(array_column($rows, 'id') === (($viewer === 43) ? array(1, 3) : array(1, 2, 3)), 'history ' . $viewer);
                check_provider($rows[0]['username'] === 'Sender' && !$rows[0]['missing_author'], 'author');
                $last = end($rows);
                check_provider($last['missing_author'] && $last['username'] === 'Unknown', 'missing');
            }
            $feedback = true;
            foreach (array(42, 43) as $viewer) {
                $rows = chat_get_shoutbox_history(1, array($room), 5, 'site', true);
                check_provider(array_column($rows, 'id') === (($viewer === 42) ? array(1, 2, 3, 4) : array(1, 3)), 'feedback ' . $viewer);
            }
            if (str_starts_with($adapter, 'ipb')) {
                check_provider($FORUM_DRIVER->ipb_unescape('A &amp; B') === 'A & B', 'entity');
                check_provider($FORUM_DRIVER->ipb_unescape(null) === '', 'null text');
            }
            $fallbacks = array('aef' => -1, 'phpbb2' => 1, 'phpbb3' => 7, 'mybb' => 7);
            if (isset($fallbacks[$adapter])) {
                $FORUM_DRIVER->connection->sparse = true;
                $FORUM_DRIVER->MEMBER_ROWS_CACHED[44] = $FORUM_DRIVER->MEMBER_ROWS_CACHED[42];
                $FORUM_DRIVER->MEMBER_ROWS_CACHED[44]['additionalgroups'] = null;
                $viewer = 44;
                $IS_SUPER_ADMIN_CACHE[44] = false;
                check_provider($FORUM_DRIVER->get_members_groups(44) === array($fallbacks[$adapter]), 'sparse group fallback');
                check_provider(!check_chatroom_access(array('allow_list_groups' => '12') + $room, true), 'unrelated group');
                check_provider(!check_chatroom_access(array('disallow_list_groups' => strval($fallbacks[$adapter])) + $room, true), 'fallback group denied');
            }
            if ($adapter === 'smf') {
                // Characterise the legacy naming split without remapping historic recipients (#280).
                $FORUM_DRIVER->MEMBER_ROWS_CACHED[42]['memberName'] = 'Login42';
                $viewer = 42;
                $feedback = false;
                $rows = chat_get_shoutbox_history(1, array($room), 5, 'site', false);
                echo 'SMF distinct display and login, visible IDs: ' . implode(',', array_column($rows, 'id')) . "\n";
                check_provider($FORUM_DRIVER->get_member_from_username('Login42') === 42, 'SMF login');
            }
        }
        echo "PASS $adapter $checks\n";
    } catch (Throwable $e) {
        ++$failures;
        echo 'FAIL ' . $adapter . ' ' . basename($e->getFile()) . ':' . $e->getLine() . ' ' . $e->getMessage() . "\n";
    }
}
echo PHP_VERSION . " failures=$failures\n";
exit($failures === 0 ? 0 : 1);
