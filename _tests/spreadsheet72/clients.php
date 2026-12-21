<?php
// Run in the private fixture directory after generating the three independent files.
require __DIR__ . '/Workbook.php';
use Extended\Spreadsheet72\Workbook;
$expected = [['ID', 'Username', 'Auto mark read'], ['7201', 'Import72A', '1'],
    ['7202', 'Import72B', '0'], ['7203', 'Import72C', '1']];
$formats = ['inline', 'shared', 'calc'];
if (is_file('back.xlsx')) {
    $formats[] = 'back';
}
foreach ($formats as $format) {
    $actual = [];
    Workbook::read($format . '.xlsx', static function (int $index, array $row) use (&$actual) {
        $actual[$index - 1] = $row;
    });
    if ($actual !== $expected) {
        throw new RuntimeException('Unexpected preference values for ' . $format);
    }
    echo PHP_VERSION, ' ', $format, " PASS\n";
}
$file = fopen('pilot-' . PHP_MAJOR_VERSION . PHP_MINOR_VERSION . '.xlsx', 'xb');
if (!$file) {
    throw new RuntimeException('Use a clean output directory');
}
try {
    Workbook::write($actual, $file);
} finally {
    fclose($file);
}
