<?php
// Only for disposable W15 FPM pools. Do not serve over HTTP.
$dir=dirname(__DIR__);
$case=$_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI!=='fpm-fcgi' || basename($dir)!=='provider-8'.PHP_MINOR_VERSION ||
    ini_get('mysqli.default_socket')!==$dir.'/db.sock' || ini_get('sendmail_path')!=='/bin/false' ||
    $_SERVER['HTTP_HOST']!=='w15.invalid' || !empty($_COOKIE)) exit('isolation');
$test=new mysqli('localhost','composr','','w15trickstr');
if ($test->query('SELECT @@datadir,@@skip_networking')->fetch_row()!==[$dir.'/db/','1']) exit('db');
$test->close();
chdir(__DIR__);
$FILE_BASE=__DIR__;
$RELATIVE_PATH='';
$EXTERNAL_CALL=true;
ob_start();

// Request-local response double. No HTTP client, live credentials or remote provider.
final class W15ProviderResponse {
    public $context;
    public static int $calls=0;
    private string $body='';
    public function stream_open($path,$mode,$options,&$opened_path) {
        if ($path!=='https://w15.invalid/DumpSession.aspx' || $mode!=='rb') return false;
        $http=stream_context_get_options($this->context)['http'];
        if ($http['method']!=='GET' || !str_contains($http['header'],'ASP.NET_SessionId=synthetic-only')) return false;
        self::$calls++;
        $this->body=match ($_SERVER['W15_PHASE']) {
            'empty'=>'',
            'missing'=>'unused-fixture',
            'first','repeat'=>'fixture-session',
            default=>throw new RuntimeException('unexpected bridge call'),
        };
        return true;
    }
    public function stream_read($length) {
        $part=substr($this->body,0,$length);
        $this->body=substr($this->body,$length);
        return $part;
    }
    public function stream_eof() { return $this->body===''; }
    public function stream_stat() { return []; }
}
if (in_array($case,['first','repeat','missing','empty'],true)) {
    if (!stream_wrapper_unregister('https') || !stream_wrapper_register('https',W15ProviderResponse::class)) exit('transport');
    $_COOKIE['w15_demo']='synthetic-only';
}
require __DIR__.'/sources/global.php';
require $dir.'/test.php';
