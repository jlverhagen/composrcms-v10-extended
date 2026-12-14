<?php
// Private FPM fixture only. Use the retained isolated w15trickstr snapshot.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    get_option('site_closed') !== '1' || !addon_installed('getid3') || !addon_installed('galleries')) exit('fixture');
$db = $GLOBALS['SITE_DB'];
foreach ([$db, $GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath, @@skip_networking AS offline')[0];
    if ($info['dbname'] !== 'w15trickstr' || $info['basepath'] !== $dir.'/db/' || !$info['offline'] ||
        $conn->get_table_prefix() !== 'cms_') exit('database');
}
function w15_check($ok, $name) {
    if (!$ok) throw new RuntimeException($name);
    echo "PASS $name\n";
}
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
try {
    require_code('galleries2');
    require_code('getid3/getid3');
    $file = $_FILES['media']['tmp_name'];
    $name = $_FILES['media']['name'];
    w15_check(is_uploaded_file($file), 'native upload');
    $phase = $_SERVER['W15_PHASE'];
    $parsed = (new getID3())->analyze($file);
    if ($phase === 'mp3' || $phase === 'wav') {
        w15_check($parsed['fileformat'] === $phase, 'format');
        w15_check($parsed['playtime_seconds'] > 0, 'duration');
    } else {
        w15_check(is_array($parsed), 'malformed result');
    }
    foreach ([E_ALL, E_ALL & ~E_NOTICE] as $level) {
        error_reporting($level);
        $details = get_video_details($file, $name, true);
        $after = error_reporting();
        error_reporting(E_ALL);
        echo "LEVEL $level $after\n";
        w15_check($after === $level, 'diagnostics restored');
        w15_check(is_array($details) && count($details) === 3, 'gallery triplet');
        w15_check($details[2] === (isset($parsed['playtime_seconds']) ? (int)$parsed['playtime_seconds'] : null), 'gallery duration');
    }
    echo "DONE $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
