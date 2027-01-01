<?php
/** CLI only. In-memory chat renderer and two synthetic directory shapes, no CMS or network. */
if (PHP_SAPI !== 'cli') {
    exit(2);
}
error_reporting(E_ALL);
set_error_handler(static function ($level, $message) { throw new ErrorException($message, 0, $level); });
require dirname(__DIR__, 3) . '/sources/chat.php';

function get_member() { return $GLOBALS['viewer']; }
function get_forum_type() { return $GLOBALS['provider']; }
function is_guest($id = null) { return ($id ?? get_member()) === 1; }
function escape_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function make_string_tempcode($value) { return $value; }
function do_lang_tempcode($name) { return $name; }
function do_template($name, $params) {
    if ($name !== 'CHAT_PRIVATE') {
        throw new RuntimeException($name);
    }
    return new class($params['MESSAGE']) {
        public function __construct(private string $text) {}
        public function evaluate() { return $this->text; }
    };
}
function check280($ok, $name) {
    if (!$ok) {
        throw new RuntimeException($name);
    }
    ++$GLOBALS['checks'];
}
function visible280($id, $row, $text) {
    $GLOBALS['viewer'] = $id;
    return chat_filter_private(escape_html($text), $row);
}
$checks = 0;
$FORUM_DB = $FORUM_DRIVER = new class {
    public $names, $lookups;
    public function get_username($id) { return $this->names[$id] ?? null; }
    public function query_select($table, $fields, $where, $end, $limit) {
        ++$this->lookups;
        [$expected, $key, $field] = get_forum_type() === 'cns'
            ? ['f_members', 'id', 'm_username'] : ['members', 'ID_MEMBER', 'memberName'];
        if ($expected !== $table || $fields !== [$key, $field] || $limit !== 2) {
            throw new RuntimeException('directory query');
        }
        $rows = [];
        foreach ($this->names as $id => $name) {
            if (strcasecmp($name, $where[$field]) === 0) {
                $rows[] = [$key => $id, $field => $name];
            }
        }
        return $rows;
    }
};
foreach (['cns', 'smf'] as $provider) {
    $viewer = 2;
    $FORUM_DB->lookups = 0;
    $FORUM_DB->names = [1=>'Guest', 2=>'Alice', 3=>'Bob', 4=>'Carol', 5=>'Dana', 6=>'A&B'];
    $text = 'P[private="Bob"]B[/private][private="Carol"]C[/private][private="Bob"]D[/private]';
    $base = ['member_id'=>2, 'username'=>'Alice', 'missing_author'=>false, 'system_message'=>0, 'room_id'=>1];
    $row = ['c_recipients'=>chat_private_bindings($text)] + $base;
    check280($row['c_recipients'] !== null, 'binding');
    $before = $FORUM_DB->lookups;
    foreach ([1=>'P', 2=>'PBCD', 3=>'PBD', 4=>'PC', 5=>'P'] as $id => $expected) {
        check280(visible280($id, $row, $text) === $expected, 'per-segment visibility');
        check280(visible280($id, $base, $text) === ($id === 2 ? 'PBCD' : 'P'), 'legacy sender only');
    }
    $FORUM_DB->names[2] = $row['username'] = 'New Alice';
    $FORUM_DB->names[3] = 'New Bob';
    $FORUM_DB->names[5] = 'Bob';
    foreach ([2=>'PBCD', 3=>'PBD', 4=>'PC', 5=>'P'] as $id => $expected) {
        check280(visible280($id, $row, $text) === $expected, 'rename and reuse');
    }
    check280($before === $FORUM_DB->lookups, 'no name queries when reading');
    check280(visible280(3, $row, str_replace('Bob', 'Dana', $text)) === 'P', 'translated targets differ');
    check280(visible280(3, $row, 'missing markers') === '', 'missing delimiters');
    check280(visible280(3, $row, '[private="Bob"]open') === '', 'malformed');
    check280(visible280(3, ['c_recipients'=>'bad']+$base, $text) === 'P', 'bad metadata');
    check280(visible280(2, ['missing_author'=>true]+$row, $text) === 'P', 'missing author');
    check280(visible280(3, ['missing_author'=>true]+$row, $text) === 'PBD', 'recipient survives missing author');
    unset($FORUM_DB->names[3]);
    check280(visible280(3, $row, $text) === 'P', 'missing account');
    $viewer = 2;
    foreach (['3', 'Guest', 'bob', 'absent', ''] as $bad) {
        check280(chat_private_bindings('[private="' . $bad . '"]X[/private]') === null, 'unknown, noncanonical or guest');
    }
    $FORUM_DB->names[8] = 'Bob';
    check280(chat_private_bindings($text) === null, 'duplicate name');
    $amp = '[private="A&B"]$1[/private]';
    $special = ['c_recipients'=>chat_private_bindings($amp)] + $base;
    check280(visible280(6, $special, $amp) === '$1', 'escaped name and literal message');
    $saved = $provider;
    $provider = 'another';
    check280(visible280(4, $row, $text) === 'P', 'different directory');
    check280(chat_private_bindings($text) === null, 'unsupported provider');
    $provider = $saved;
}
echo "PASS ", PHP_VERSION, " ", $checks, " checks\n";
