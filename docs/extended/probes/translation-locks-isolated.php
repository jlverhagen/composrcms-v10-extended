<?php
// No database or installed site required. Run directly with PHP CLI.
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 3) . '/sources/lang.php';

function get_db_type() { return 'mysqli'; }
function multi_lang() { return true; }
function db_escape_string($value) { return $value; }

function check63($ok)
{
    if (!$ok) {
        throw new RuntimeException('Unexpected allocator state');
    }
}

class TranslationWriter63
{
    public $events = array();
    public $allowed = true;
    public $fail_lookup = false;

    public function get_table_prefix() { return 'fixture_'; }

    public function _query(...$args)
    {
        check63($args[8] === true);
        $sql = $args[0];
        check63(str_contains($sql, 'fixture_translate'));
        if (str_contains($sql, 'GET_LOCK(')) {
            $this->events[] = 'acquire';
            return array(array('lock_result' => $this->allowed ? '1' : '0'));
        }
        if (str_contains($sql, 'RELEASE_LOCK(')) {
            $this->events[] = 'release';
            return array(array('lock_result' => 1));
        }
        check63(str_contains($sql, 'MAX(id)'));
        $this->events[] = 'lookup';
        if ($this->fail_lookup) {
            throw new RuntimeException('fixture lookup failure');
        }
        return array(array('last_id' => '40'));
    }
}

$db = new TranslationWriter63();
$id = 8;
$lock = false;
table_id_locking_start($db, $id, $lock);
check63(!$lock && $id === 8 && !$db->events);
$id = null;
table_id_locking_start($db, $id, $lock);
check63($lock && $id === 41);
table_id_locking_end($db, $id, $lock);
check63($db->events === array('acquire', 'lookup', 'release'));

foreach (array(false, true) as $allowed) {
    $db = new TranslationWriter63();
    $db->allowed = $allowed;
    $db->fail_lookup = true;
    $id = null;
    $lock = false;
    try {
        table_id_locking_start($db, $id, $lock);
        throw new LogicException('Expected failure');
    } catch (RuntimeException $e) {
        check63($e->getMessage() === ($allowed ? 'fixture lookup failure' : 'Translation ID lock unavailable'));
        check63($id === null && !$lock);
        check63($db->events === ($allowed ? array('acquire', 'lookup', 'release') : array('acquire')));
    }
}
echo "Translation allocator checks passed.\n";
