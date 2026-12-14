<?php
// Only for a disposable private database. Fresh mode rebuilds Program E tables.
if (!isset($dir) || __DIR__ !== $dir || !addon_installed('trickstr') || get_option('site_closed') !== '1') exit('fixture');
$db = $GLOBALS['SITE_DB'];
$row = $db->query('SELECT DATABASE() AS dbname, @@datadir AS basepath, @@skip_networking AS offline');
if ($row[0]['dbname'] !== 'w15trickstr' || $row[0]['basepath'] !== $dir.'/db/' || !$row[0]['offline']) exit('database');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
function bot_check($ok, $name) {
    if (!$ok) throw new RuntimeException($name);
    echo "PASS $name\n";
}
try {
    require_code('chat');
    require_code('hooks/modules/chat_bots/trickstr');
    $bot = new Hook_chat_bot_trickstr();
    $fresh = $_SERVER['W15_PHASE'] === 'fresh';
    if ($fresh) set_value('trickstr_installed', '0');
    bot_check(get_value('trickstr_installed') === ($fresh ? '0' : '1'), 'initial state');
    bot_check($bot->reply_to_any_communication(2, '[b][/b]') === null, 'empty markup');
    echo 'W15 connection '.(is_bool($db->connection_write[0]) ? 'lazy' : 'open')."\n";
    $reply = $bot->reply_to_any_communication(2, 'a lot of w15 php'.PHP_MINOR_VERSION.' stars');
    bot_check(in_array($reply, ['[html]How many?[/html]', "[html]How many?\n[/html]"], true), 'reply');
    bot_check($db->connection_write[0] instanceof mysqli, 'write connection');
    bot_check(get_value('trickstr_installed') === '1', 'installed');
    bot_check(filesize(get_file_base().'/safe_mode_temp/subs.inc') > 0, 'substitutions');
    bot_check(!headers_sent(), 'headers available');
    header('Content-Type: application/xml');
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
