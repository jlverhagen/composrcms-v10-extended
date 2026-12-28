<?php
// Run from a trusted CMS operator account, never from the web.
if (PHP_SAPI !== 'cli') {
    exit;
}
$local_args = $argv;
$FILE_BASE = getenv('COMPOSR_219_SITE');
if (!$FILE_BASE || realpath($FILE_BASE) !== $FILE_BASE || !is_file($FILE_BASE . '/_config.php')) {
    exit(1);
}
chdir($FILE_BASE);
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['REQUEST_METHOD'] = 'GET';
require $FILE_BASE . '/sources/global.php';
require_code('local_video_jobs');
try {
    local_video_check(count($local_args) === 4 && addon_installed('galleries'), 'Expected submit KIND ID or deliver/resume KEY SHA256');
    list(, $action, $a, $b) = $local_args;
    if ($action === 'submit') {
        $result = local_video_submit($a, filter_var($b, FILTER_VALIDATE_INT));
    } else {
        local_video_check(in_array($action, array('deliver', 'resume'), true), 'Unknown command');
        $result = local_video_deliver($a, $b, $action === 'deliver');
    }
    echo json_encode($result, JSON_THROW_ON_ERROR) . "\n";
} catch (Throwable $error) {
    fwrite(STDERR, (get_class($error) === RuntimeException::class ? $error->getMessage() : 'CMS operation refused') . "\n");
    exit(1);
}
