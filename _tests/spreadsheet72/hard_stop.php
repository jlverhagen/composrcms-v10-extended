<?php
// Run only via hard_stop.py in a new, private scratch directory.
if (PHP_SAPI !== 'cli' || count($argv) !== 3 || sys_get_temp_dir() !== getcwd()) {
    exit(2);
}
require __DIR__ . '/Workbook.php';
use Extended\Spreadsheet72\Workbook;

function sampleRows(int $count, bool $stop): Generator
{
    for ($i = 1; $i <= $count; ++$i) {
        if ($stop && $i === 10001) {
            echo "writing\n";
            fflush(STDOUT);
            // The parent kills only its child at this point. Fail closed on timeout.
            sleep(30);
            exit(3);
        }
        yield [(string)$i, substr(hash('sha256', 'synthetic-' . $i), 0, 50)];
    }
}

$n = (int)$argv[1];
$start = hrtime(true);
$stream = fopen('pending', 'xb');
Workbook::write(sampleRows($n, $argv[2] === 'stop'), $stream);
$bytes = ftell($stream);
fclose($stream);
$write = hrtime(true);
$seen = 0;
Workbook::read(getcwd() . '/pending', static function ($i, $row) use (&$seen) {
    if ($i !== ++$seen || $row !== [(string)$i, substr(hash('sha256', 'synthetic-' . $i), 0, 50)]) {
        throw new RuntimeException('Unexpected row');
    }
});
if ($n !== $seen || !rename('pending', 'complete')) {
    throw new RuntimeException('Incomplete output');
}
echo json_encode([$seen, $bytes, memory_get_peak_usage(true), round(($write-$start)/1e9, 3), round((hrtime(true)-$write)/1e9, 3)]), "\n";
