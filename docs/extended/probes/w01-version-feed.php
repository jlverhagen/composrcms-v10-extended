<?php
/** Offline PHP support feed checks against the actual helper. */
if (PHP_SAPI !== 'cli') exit(2);
error_reporting(E_ALL);
set_error_handler(static function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});
function require_code($name) {
    if ($name !== 'files2') throw new LogicException('Unexpected dependency');
}
function cache_and_carry(...$args) {
    return [$GLOBALS['feed']];
}
$source = file_get_contents($argv[1]);
$start = strpos($source, 'function is_php_version_supported(');
if ($start === false) throw new LogicException('Missing helper');
eval(substr($source, $start, strpos($source, "\n}", $start) + 2 - $start));
$valid = "\$data['8.2'] = [\n\$data['8.3'] = [";
$cases = [[null,'8.2',null],[false,'8.2',null],['','8.2',null],['invalid','8.2',null],
          [$valid,'8.1',false],[$valid,'8.2',true],[$valid,'8.5',true]];
foreach ($cases as [$feed,$version,$expected]) {
    if (is_php_version_supported($version) !== $expected) throw new RuntimeException('Wrong result');
}
echo PHP_VERSION.' '.count($cases)." passed\n";
