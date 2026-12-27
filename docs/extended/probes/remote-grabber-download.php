<?php
// Launched by remote-grabber-tls.py with its private ephemeral listener.
if (PHP_SAPI !== 'cli' || $argc !== 3) { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($level, $message) {
    if (error_reporting() & $level) { throw new ErrorException($message, 0, $level); }
    return false;
});
require dirname(__DIR__, 3) . '/sources_custom/remote_content_grabber.php';
$root = $argv[1];
$port = intval($argv[2]);
$base = $root . '/' . PHP_VERSION;
mkdir($base, 0700);
$png = file_get_contents($root . '/original.png');
$checks = 0;
function check200($ok, $label) {
    $GLOBALS['checks']++;
    if (!$ok) { throw new RuntimeException($label); }
}
function get_custom_file_base() { return $GLOBALS['base']; }
function get_custom_base_url() { return 'https://local.invalid'; }
function db_get_first_id() { return 1; }

class PrivateGrabber extends RemoteContentGrabber
{
    public $logs = array();
    public $mode = '';
    protected function log($message) { $this->logs[] = $message; }
    protected function new_handle() {
        $ch = curl_init();
        check200(curl_setopt_array($ch, array(
            CURLOPT_CONNECT_TO => array('images.invalid:443:127.0.0.1:' . $GLOBALS['port']),
            CURLOPT_CAINFO => $GLOBALS['root'] . '/cert.pem',
        )), 'loopback only');
        return $ch;
    }
    protected function write_stage($stream, $data) {
        if ($this->mode === 'short') { fwrite($stream, 'x'); return false; }
        if ($this->mode === 'corrupt') { return parent::write_stage($stream, 'x'); }
        if ($this->mode === 'interrupt') { throw new RuntimeException('interrupted'); }
        if ($this->mode === 'race') {
            $dir = dirname(stream_get_meta_data($stream)['uri']);
            file_put_contents($dir . '/race.png', 'competitor');
        }
        return parent::write_stage($stream, $data);
    }
    public function row($id, $text) { $this->process_row(array('id'=>$id, 'p_post'=>$text)); }
}
$FORUM_DB = new class {
    public $writes = array();
    public function query_update($table, $map, $where, $end, $limit) {
        $this->writes[] = $map['p_post'];
    }
};
function make200($options = array()) {
    return new PrivateGrabber($options + array(
        'testing_mode'=>false, 'trusted_hosts'=>array('images.invalid'=>'8.8.8.8'),
        'url_patterns'=>array('^.*$'),
    ));
}
function img200($file) { return '[img]https://images.invalid/' . $file . '[/img]'; }
$dir = $base . '/uploads/website_specific';
$g = make200();
$source = 'https://images.invalid/ok.png?secret=1';
$g->row(1, img200('ok.png?secret=1') . '<img src="' . $source . '">' . $source);
$local = 'https://local.invalid/uploads/website_specific/1/ok.png';
check200($FORUM_DB->writes === array('[img]' . $local . '[/img]<img src="' . $local . '">' . $source), 'exact spans');
check200(file_get_contents($dir . '/1/ok.png') === $png && (fileperms($dir . '/1/ok.png') & 0777) === 0640, 'bytes and mode');
check200(!str_contains(implode('', $g->logs), 'secret'), 'private logs');
$head = make200(array('filename_extractor'=>null));
$head->row(2, img200('header.png'));
check200(file_get_contents($dir . '/2/header.png') === $png, 'header leaf');
$success = count($FORUM_DB->writes);
check200($success === 2, 'two successful mappings');

foreach (array('reserved','double','path','wrong','missing','duplicate','redirect','mime','partial','short','error','zero','empty','big','truncated','text','long') as $case) {
    $head->row(3, img200($case . '.png'));
    check200(!file_exists($dir . '/3') && count($FORUM_DB->writes) === $success, $case);
}
foreach (array('a.b.png','NUL.gif','Lpt1.jpg','a.svg','x.php','x.png ','a%20b.png','a/b.png','a\\b.png','.png','',null,'0',str_repeat('x',97).'.png') as $leaf) {
    make200(array('filename_extractor'=>function () use ($leaf) { return $leaf; }))->row(4, img200('blocked.png'));
}
foreach (array('http://images.invalid','https://other.invalid','https://images.invalid:443','https://user@images.invalid','https://images.invalid.other.invalid') as $url) {
    make200()->row(4, '[img]' . $url . '/blocked.png[/img]');
}
make200(array('url_modifier'=>function () { return 'https://other.invalid/blocked.png'; }))->row(4, img200('blocked.png'));
foreach (array('127.0.0.1','192.168.0.1','bad','::1') as $addr) {
    make200(array('trusted_hosts'=>array('images.invalid'=>$addr)))->row(4, img200('blocked.png'));
}
check200(!file_exists($dir . '/4'), 'blocked before transfer');
try {
    make200(array('local_save_path'=>'uploads/../elsewhere'))->row(4, img200('blocked.png'));
    throw new RuntimeException('bad path accepted');
} catch (InvalidArgumentException $e) {}

mkdir($dir . '/5', 0700);
foreach (array('old'=>'old', 'partialfile'=>'', 'identical'=>$png) as $name=>$bytes) {
    $file = $dir . '/5/' . $name . '.png';
    file_put_contents($file, $bytes);
    $before = stat($file);
    make200()->row(5, img200($name . '.png'));
    clearstatcache();
    check200(stat($file) === $before && file_get_contents($file) === $bytes, 'preserve ' . $name);
}
symlink($dir . '/1/ok.png', $dir . '/5/leaf.png');
symlink($dir . '/5', $dir . '/6');
make200()->row(5, img200('leaf.png'));
make200()->row(6, img200('other.png'));
check200(is_link($dir . '/5/leaf.png') && !file_exists($dir . '/5/other.png'), 'links preserved');
foreach (array('short','corrupt','interrupt','race') as $mode) {
    $g = make200();
    $g->mode = $mode;
    try { $g->row(7, img200('race.png')); }
    catch (RuntimeException $e) { check200($mode === 'interrupt' && $e->getMessage() === 'interrupted', 'exception'); }
    check200(!glob($dir . '/7/.grab-*'), 'no scratch left');
    if ($mode !== 'race') { check200(!file_exists($dir . '/7/race.png'), 'no failed publication'); }
}
check200(file_get_contents($dir . '/7/race.png') === 'competitor', 'exclusive publication');
foreach (array('budget'=>35,'total'=>10) as $name=>$n) {
    $g = make200(array('filename_extractor'=>null));
    for ($i=0; $i<$n; $i++) { $g->row(2, img200($name . '.png')); }
}
check200(count($FORUM_DB->writes) === $success, 'failed or occupied targets never mapped');
echo PHP_VERSION . ' PASS ' . $checks . " checks\n";
