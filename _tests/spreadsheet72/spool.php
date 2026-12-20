<?php
// Standalone CLI fault test. Run the second phase only in a size-limited subprocess.
use Extended\Spreadsheet72\Workbook;

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) {
    exit;
}
require __DIR__ . '/Workbook.php';

function spoolRows72(): Generator
{
    for ($i = 0; $i < 3000; $i++) {
        yield [(string)$i, str_repeat('a', 100)];
    }
}

if (($argv[1] ?? '') === 'prepare') {
    $out = fopen($argv[2], 'xb');
    if (!$out) {
        throw new RuntimeException('Expected unused fixture path');
    }
    Workbook::write(spoolRows72(), $out);
    fclose($out);
    $n = 0;
    Workbook::read($argv[2], static function () use (&$n) { ++$n; });
    if ($n !== 3000) {
        throw new RuntimeException('Control failed');
    }
    exit;
}
if (($argv[1] ?? '') !== 'limited' || !isset($argv[3])) {
    throw new InvalidArgumentException('Use prepare FILE or limited FILE LARGE_SHARED_FILE');
}
$delivered = 0;
$out = tmpfile();
$read = static function ($file) use (&$delivered) {
    Workbook::read($file, static function () use (&$delivered) { ++$delivered; });
};
$cases = [
    'inline' => static fn() => $read($argv[2]),
    'shared' => static fn() => $read($argv[3]),
    'write' => static fn() => Workbook::write(spoolRows72(), $out),
];
// Suppress only the expected quota diagnostic from fwrite in this subprocess.
set_error_handler(static function ($severity, $message) {
    return str_starts_with($message, 'fwrite():') && str_contains($message, 'File too large');
});
try {
    foreach ($cases as $label => $run) {
        try {
            $run();
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== 'Incomplete spool write' || $delivered !== 0 || ftell($out) !== 0) {
                throw $e;
            }
            echo PHP_VERSION, ' ', $label, ' short write contained', PHP_EOL;
            continue;
        }
        throw new RuntimeException('Expected a 64 KiB process file limit');
    }
} finally {
    restore_error_handler();
    fclose($out);
}
