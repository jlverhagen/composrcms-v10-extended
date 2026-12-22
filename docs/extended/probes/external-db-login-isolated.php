<?php
/** Offline checks for the opt-in provider. No site, database or remote service. */
if (PHP_SAPI !== 'cli') {
    exit(2);
}
$root = $argv[1] ?? dirname(__DIR__, 3);
error_reporting(E_ALL);
set_error_handler(function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});
function require_code($name) {}
function do_lang_tempcode($key) { return $key; }
$checks = 0;
function check_external($ok, $label)
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException($label);
    }
    ++$checks;
}
require $root . '/sources_custom/hooks/systems/addon_registry/external_db_login.php';
$files = (new Hook_addon_registry_external_db_login())->get_file_list();
check_external(count(array_unique($files)) === 9, 'nine payloads');
foreach ($files as $file) {
    check_external(is_file($root . '/' . $file), $file);
    if (str_starts_with($file, 'sources_custom/')) {
        require_once $root . '/' . $file;
    }
}
$direct = new Hook_login_providers_direct_auth_external_db();
$native = new Hook_cns_auth_extdb();
$passive = new Hook_login_provider_external_db();
$after = new Hook_upon_login_external_db();
foreach ([null, '', 'Fixture'] as $name) {
    check_external($direct->try_login($name, null, '', 'fixture') === null, 'unconfigured direct');
    check_external($direct->try_login($name, 12, '', 'fixture') === null, 'ID-only mapping disabled');
    check_external($direct->try_login($name, null, '', 'fixture', true) === null, 'no cookie import');
    check_external($native->auth($name, 12, '', 'fixture', false, ['id' => 12]) === 'MEMBER_INVALID_LOGIN', 'inactive provider');
}
foreach ([null, 1, 12] as $member) {
    check_external($passive->try_login($member) === $member, 'no external session bridge');
    $after->run(true, 'Fixture', $member);
}
check_external(!function_exists('external_db_user_from_session'), 'no legacy bridge entry point');
echo PHP_VERSION, ' offline checks ', $checks, PHP_EOL;
