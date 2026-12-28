<?php
if (PHP_SAPI!=='cli') exit(1);
$root=getcwd();
if (!str_starts_with(basename($root),'worker219.') || ini_get('mysqli.default_socket')!==$root.'/db.sock' || ini_get('sendmail_path')!=='/bin/false') exit(1);
if (!is_file($root.'/allow-private-matrix')) exit(1);
$FILE_BASE = $root.'/site';
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
chdir($FILE_BASE);
$_SERVER['SCRIPT_NAME']='/index.php';
$_SERVER['REQUEST_URI']='/index.php';
$_SERVER['REMOTE_ADDR']='127.0.0.1';
$_SERVER['REQUEST_METHOD']='GET';
require $FILE_BASE.'/sources/global.php';
if (get_db_site()!=='private219' || get_option('site_closed')!=='1' || get_custom_file_base()!==$root.'/site') exit(1);
require_code('local_video_jobs');
require_code('local_video_manager');
require_lang('galleries');
$db = $GLOBALS['SITE_DB'];
function ensure219($condition) {
    if (!$condition) throw new RuntimeException('Unexpected control state');
}
function control219($key, $action) {
    $row = $GLOBALS['SITE_DB']->query_select('video_transcoding', array('*'), array('t_id' => $key))[0];
    list(, $allowed, $expected, $prior) = local_video_inspect($row);
    ensure219($allowed === $action);
    return $allowed . ':' . $key . ':' . hash('sha256', $prior . $expected['t_error']);
}
function refused219($value) {
    try {
        local_video_control($value);
    } catch (RuntimeException $e) {
        return;
    }
    throw new RuntimeException('Expected refusal');
}
$GLOBALS['MEMBER_CACHED'] = 2;
$plan = local_video_submit('videos', intval($argv[1]));
$key = $plan['key'];
$hold = control219($key, 'hold');
$GLOBALS['MEMBER_CACHED'] = 3;
refused219($hold);
$GLOBALS['MEMBER_CACHED'] = 2;
$GLOBALS['SITE_INFO']['local_video_jobs'] = '0';
refused219($hold);
$GLOBALS['SITE_INFO']['local_video_jobs'] = '1';
require_code('csrf_filter');
function post219($selection) {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST['csrf_token'] = generate_csrf_token();
    $_POST['video_control'] = $selection;
    local_video_manager();
    unset($_POST['video_control'], $_POST['csrf_token']);
    $_SERVER['REQUEST_METHOD'] = 'GET';
}
post219($hold);
refused219($hold);
$worker = $root . '/core/docs/extended/tools/local-video-worker.php';
$proc = proc_open(array(PHP_BINARY, $worker, 'prepare', $key, 'videos', $argv[1], $plan['source']),
    array(0 => array('file', '/dev/null', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')),
    $pipes, $root, array('COMPOSR_219_HOME' => $root . '/spool', 'PATH' => '/usr/bin:/bin'));
ensure219(is_resource($proc));
$stdout = stream_get_contents($pipes[1]);
$stderr = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
ensure219(proc_close($proc) === 1 && $stdout === '' && str_contains($stderr, 'job conflict'));
$release = control219($key, 'release');
post219($release);
local_video_control(control219($key, 'hold'));
refused219($release);
local_video_control(control219($key, 'release'));
ensure219(local_video_submit('videos', intval($argv[1])) === $plan);
$html = local_video_manager()->evaluate();
ensure219(strpos($html, 'Local video jobs') !== false && strpos($html, 'video_control') !== false);
echo "PASS CMS POST, worker refused held job, controls, disabled, non-admin, replay, old release, list\n";
