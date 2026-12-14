<?php
// CLI control: the real gallery function with a deliberately throwing parser.
if (PHP_SAPI !== 'cli' || $argc !== 2) exit(2);
if (!is_file($argv[1].'/sources_custom/getid3/getid3.php')) {
    fwrite(STDERR, "The gallery exception control requires an installation with getID3.\n");
    exit(2);
}
function get_file_base() { return $GLOBALS['argv'][1]; }
function get_file_extension($name) { return pathinfo($name, PATHINFO_EXTENSION); }
function in_safe_mode() { return false; }
function require_code($name) {}
class getID3
{
    public function analyze($path)
    {
        if (error_reporting() !== 0) throw new LogicException('Unexpected parser policy');
        throw new RuntimeException('synthetic parser failure');
    }
}
require get_file_base().'/sources/galleries2.php';
foreach ([E_ALL, E_ALL & ~E_NOTICE, 0] as $level) {
    error_reporting($level);
    try {
        get_video_details(__FILE__, 'sample.mp3');
        throw new LogicException('Expected parser failure');
    } catch (RuntimeException $e) {
        if ($e->getMessage() !== 'synthetic parser failure' || error_reporting() !== $level) exit(1);
    }
}
echo "Three exception masks passed\n";
