<?php
// Private FastCGI only. Keep outside every served tree.

$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || basename($dir) !== 'log-8'.PHP_MINOR_VERSION ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'w15.invalid' || !empty($_COOKIE) ||
    $phase !== 'replay') exit('isolation');
$test = new \mysqli('localhost','composr','','w15trickstr');
if ($test->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('db');
$test->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
if (\get_option('site_closed') !== '1') exit('fixture');
foreach ([$GLOBALS['SITE_DB'], $GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath, @@skip_networking AS offline')[0];
    if ($info['dbname'] !== 'w15trickstr' || $info['basepath'] !== $dir.'/db/' || !$info['offline']) exit('database');
}


function expect_log_case($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    ++$GLOBALS['checks'];
}
$checks = $cases = $transfers = 0;
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $file, $line) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $file, $line);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    require_lang('upgrade');
    foreach (['files','files2','abstract_file_manager','tar','zones','global3'] as $dep) require_code($dep);
    $GLOBALS['AFM_FTP_CONN'] = false;
    $GLOBALS['SITE_INFO']['prefer_direct_code_call'] = '0';
    $log = 'data_custom/errorlog.php';
    $reg = 'sources/hooks/systems/addon_registry/errorlog.php';
    $header = "<?php return; ?>\n";
    expect_log_case(get_file_base() === __DIR__ && get_custom_file_base() === __DIR__, 'roots');
    foreach ([$log,$reg,'exports/upgrade','imports/addons/errorlog.tar'] as $p) {
        expect_log_case(!file_exists($p) && !is_link($p), 'unused');
    }
    $src = file_get_contents('sources/upgrade.php');
    $afm = file_get_contents('sources/abstract_file_manager.php');
    expect_log_case(hash('sha256',$src) === 'a3295b909253b28e9eb60a076bc23a2f399ff9364259fff26c4be4ead9925c71', 'upgrade');
    expect_log_case(hash('sha256',$afm) === '93036b29e8fcd130b68d7a6d93339dde2bc8c90a9e4e6a160cffee801a2057cf', 'afm');
    $start = strpos($src, '// Find addons to extract');
    $end = strpos($src, '$files_previous_path =', $start);
    $loop = substr($src, $start, $end-$start);
    $copy = file_get_contents($dir.'/standalone.php');
    eval(substr($copy, strpos($copy,'function upgrader2_copy_in_file(')));
    $a = strpos($afm, 'function afm_make_file(');
    $b = strpos($afm, "\n}", $a) + 2;
    // The transfer double handles only the fixture log. Registry staging stays local.
    $transport = <<<'CODE'
namespace LogTransport;
function _ftp_info() { return true; }
function ftp_fput($conn,$path,$stream,$mode) {
    if ($path !== \get_file_base().'/data_custom/errorlog.php') throw new \LogicException('path');
    ++$GLOBALS['transfers'];
    return file_put_contents($path, stream_get_contents($stream)) === 17;
}
function ftp_chmod($conn,$access,$path) { return chmod($path,$access); }
CODE;
    eval($transport.substr($afm,$a,$b-$a));
    eval(<<<'CODE'
namespace LogReplay;
function afm_make_file($path,$bytes,$access) {
    if ($path === 'data_custom/errorlog.php') return \LogTransport\afm_make_file($path,$bytes,$access);
    return \afm_make_file($path,$bytes,$access);
}
CODE);
    ob_start();
    foreach (['manual','quick','full','upgrade'] as $package) {
        foreach (['local','queue','adapter'] as $route) {
            foreach ([false,true] as $owned) {
                foreach ([false,true] as $existing) {
                    $key = "$package-$route-".(int)$owned.'-'.(int)$existing;
                    $prefix = $dir.'/'.$key;
                    $old = $header."owned-$key\n";
                    if ($existing) file_put_contents($log, $old);
                    if ($owned) file_put_contents($reg, file_get_contents($dir.'/registry.php'));
                    clearstatcache();
                    $ino = $existing ? fileinode($log) : null;
                    $upgrade_resource = tar_open($dir.'/'.$package.'.tar','rb');
                    $directory = tar_get_directory($upgrade_resource);
                    $popup_simple_extract = $route === 'queue';
                    $dry_run = false;
                    $data = ['todo'=>[]];
                    $before = $transfers;
                    eval(($route === 'adapter' ? 'namespace LogReplay;' : '').$loop);
                    $supply = $package !== 'upgrade' && $owned && !$existing;
                    expect_log_case(in_array($log,$addon_contents['errorlog'],true), 'registry');
                    expect_log_case(in_array('errorlog',$addons_wanted,true) === $owned, 'selection');
                    expect_log_case(array_column($data['todo'],0) === array_merge($popup_simple_extract && $owned ? [$reg] : [], $supply ? [$log] : []), 'plan');
                    expect_log_case($transfers-$before === (int)($supply && $route === 'adapter'), 'transfers');
                    if ($popup_simple_extract) {
                        foreach ($data['todo'] as [$path,,$offset,$length]) {
                            upgrader2_copy_in_file($path,$upgrade_resource['myfile'],$offset,$length);
                        }
                    }
                    tar_close($upgrade_resource);
                    clearstatcache();
                    expect_log_case(is_file($reg) === $owned && (!$owned || file_get_contents($reg) === file_get_contents($dir.'/registry.php')), 'registry bytes');
                    expect_log_case(is_file($log) === ($existing || $supply), 'presence');
                    if ($existing) {
                        expect_log_case(fileinode($log) === $ino && file_get_contents($log) === $old, 'preserve');
                        file_put_contents($log, "next\n", FILE_APPEND);
                        expect_log_case(file_get_contents($log) === $old."next\n", 'append');
                    } elseif ($supply) {
                        expect_log_case(file_get_contents($log) === $header, 'new');
                    }
                    if (is_file($log)) rename($log,$prefix.'.log');
                    if ($owned) rename($reg,$prefix.'.registry');
                    ++$cases;
                }
            }
        }
    }
    ob_end_clean();
    echo "\nDONE ".PHP_VERSION." $cases $checks $transfers\n";
} catch (Throwable $e) {
    if ($e instanceof RuntimeException && $e->getFile() === __FILE__) echo "\nFAIL check ".substr($e->getMessage(),0,25)."\n";
    echo "\nFAIL ".($key ?? 'setup').' '.basename($e->getFile()).':'.$e->getLine().' '.get_class($e)." $cases $checks\n";
} finally {
    restore_error_handler();
}
