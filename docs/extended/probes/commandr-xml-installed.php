<?php
// Fixed inputs only. Invoke from the protected W15 disposable FPM bootstrap.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    get_option('site_closed') !== '1' || get_option('commandr_chat_announce') === '1') exit('fixture');
$info = $GLOBALS['SITE_DB']->query('SELECT DATABASE() AS dbname, @@datadir AS basepath, @@skip_networking AS offline')[0];
if ($info['dbname'] !== 'w15trickstr' || $info['basepath'] !== $dir.'/db/' || !$info['offline']) exit('database');
$cases = [
    'plain' => ':echo "ordinary";',
    'render' => ':make_string_tempcode("rendered")->evaluate_echo(); flush();',
    'error' => ':throw new RuntimeException("ordinary error");',
    'late' => ':echo "discard"; flush(); throw new RuntimeException("late error");',
];
$phase = $_SERVER['W15_PHASE'];
if (!isset($cases[$phase])) exit('phase');
require_code('commandr');
$GLOBALS['MEMBER_CACHED'] = 2;
if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) exit('actor');
$_POST['command'] = $cases[$phase];
header("X-W15-Buffer: ".ini_get("output_buffering"));
header('X-W15-PHP: '.PHP_VERSION);
commandr_script();
