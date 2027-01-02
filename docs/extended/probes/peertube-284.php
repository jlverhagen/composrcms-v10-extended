<?php
/** No CMS bootstrap, database or provider traffic. */
if (PHP_SAPI !== 'cli') {
    exit(2);
}
error_reporting(E_ALL);
set_error_handler(static function ($level, $message) {
    throw new ErrorException($message, 0, $level);
});
require dirname(__DIR__, 3) . '/sources_custom/extended_peertube.php';

$checks = 0;
function check284($condition, $label)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    ++$GLOBALS['checks'];
}
$origin = 'https://video.example.test';
$uuid = '52a10666-3a18-4e73-93da-e8d3c12c305a';
$short = 'abcdefghijkmnpqrstuvwx';
$settings = "https://other.example.test\r\n HTTPS://VIDEO.EXAMPLE.TEST:443/ \n" . $origin . ':8443';
foreach ([$uuid, $short] as $id) {
    foreach (['/w/', '/videos/watch/'] as $path) {
        foreach (['', ':443', ':8443'] as $port) {
            $expected = $origin . (($port === ':443') ? '' : $port);
            $url = strtoupper($origin) . $port . $path . $id . '?p2p=1&autoplay=1#start';
            $video = extended_peertube_video($url, $settings);
            check284($video === ['origin'=>$expected, 'watch'=>$expected.'/videos/watch/'.$id, 'embed'=>$expected.'/videos/embed/'.$id.'?p2p=0'], $url);
            check284(extended_peertube_video($url, '') === null, 'disabled');
            check284(extended_peertube_video($url, 'https://other.example.test') === null, 'removed instance');
        }
    }
}
foreach (['http://video.example.test', '//video.example.test', 'https://sub.video.example.test',
    $origin.'.other.test', $origin.'.', $origin.'@other.test', 'https://name:pass@video.example.test',
    $origin.':8444', $origin.':000443', $origin.':65536', $origin.'%2f', $origin.'\\', $origin."\n"] as $bad) {
    check284(extended_peertube_video($bad.'/w/'.$uuid, $settings) === null, 'origin '.$bad);
}
foreach (['/videos/embed/'.$uuid, '/w/', '/w/'.$uuid.'/', '/w/'.$short.'0', '/w/'.substr($short, 1),
    '/w/'.str_repeat('0', 22), '/w/'.$short.'%2f', '/w/'.$uuid."\n", '/W/'.$uuid, '/w/123',
    '/videos/watch/'.$uuid.'/more', '/w/'.$uuid.'"><', '/w/'.$uuid.'?extra=bad value'] as $path) {
    check284(extended_peertube_video($origin.$path, $settings) === null, 'path '.$path);
}
foreach ([null, false, '*', 'https://*.example.test', $origin.'/path', $origin.'?x', $origin.':8443'] as $bad) {
    check284(extended_peertube_video($origin.'/w/'.$uuid, $bad) === null, 'invalid or different setting');
}
echo 'PASS ', PHP_VERSION, ' ', $checks, " checks\n";
