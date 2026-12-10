<?php
/** Early-header XML metadata transport avoids unresolved Commandr #261. */
header('Content-Type: text/xml; charset=utf-8'); header("Content-Security-Policy: default-src 'none'");
$_COOKIE['w15_probe_padding'] = str_repeat('x', 5000);
try { $result = require __DIR__ . '/challengr-installed.php'; }
catch (Throwable $e) { $result = array('php' => PHP_VERSION, 'phase' => $GLOBALS['W15_CHALLENGR_PHASE'] ?? 'prepare', 'error' => get_class($e), 'message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()); }
$phase = $GLOBALS['W15_CHALLENGR_PHASE'] ?? 'prepare';
$path = dirname(get_custom_file_base()) . '/w15-challengr-live-20261206/' . $phase . '-php' . PHP_MAJOR_VERSION . PHP_MINOR_VERSION . '.json';
file_put_contents($path, json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)); chmod($path, 0600);
ob_clean(); $json = htmlspecialchars(json_encode($result, JSON_THROW_ON_ERROR), ENT_QUOTES | ENT_XML1, 'UTF-8');
echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Challengr native probe</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>' . $json . '</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>'; exit();
