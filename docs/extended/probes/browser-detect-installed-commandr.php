<?php
/** Commandr transport adapter for native rendering probes that call flush().
 * Send headers before rendering; exit with metadata XML to avoid Core #261's
 * late output_xml/catch headers. Does not change the parser/block/Tempcode logic.
 */
header('Content-Type: text/xml; charset=utf-8');
header("Content-Security-Policy: default-src 'none'");
$_COOKIE['w15_probe_padding'] = str_repeat('x', 5000);
try {
    $result = require __DIR__ . '/browser-detect-installed.php';
} catch (Throwable $e) {
    $result = array('php' => PHP_VERSION, 'error' => get_class($e), 'message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine());
}
$dir = dirname(get_custom_file_base()) . '/w15-browser-detect-live-20261206';
$path = $dir . '/final-php' . PHP_MAJOR_VERSION . PHP_MINOR_VERSION . '.json';
file_put_contents($path, json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
chmod($path, 0600);
ob_clean();
$json = htmlspecialchars(json_encode($result, JSON_THROW_ON_ERROR), ENT_QUOTES | ENT_XML1, 'UTF-8');
echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Browser Detect native probe</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>' . $json . '</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';
exit();
