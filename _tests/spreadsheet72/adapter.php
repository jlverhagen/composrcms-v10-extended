<?php
use Extended\Spreadsheet72\MemberExport;
use Extended\Spreadsheet72\Workbook;

if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/Workbook.php';
require __DIR__ . '/MemberExport.php';

$cases = [
    ["\"Name\",\"Reference\",\"Text\"\n\"café Ω 🚀\",\"000123\",\"=1+2\"\n\"A&B\",\"<hello>\",\"line1\nline2\"\n",
        [['Name', 'Reference', 'Text'], ['café Ω 🚀', '000123', '=1+2'], ['A&B', '<hello>', "line1\nline2"]]],
    ["\"ID\",\"Username\"\n", [['ID', 'Username']]],
    ["\"a\",\"b\"\n\"x,\"\"y\"\"\",\"end\\\"\n", [['a', 'b'], ['x,"y"', 'end\\']]],
    ["\"a\",\"b\"\n\"missing\"\n", null],
    ["", null],
];
foreach ($cases as $key => [$csv, $expected]) {
    $in = tmpfile();
    $out = tmpfile();
    fwrite($in, $csv);
    rewind($in);
    try {
        MemberExport::convert($in, $out);
    } catch (RuntimeException $error) {
        if ($expected !== null || ftell($out) !== 0) {
            throw $error;
        }
        continue;
    }
    if ($expected === null) {
        throw new RuntimeException('Expected rejection');
    }
    fflush($out);
    $values = [];
    Workbook::read(stream_get_meta_data($out)['uri'], static function ($number, $cells) use (&$values) {
        $values[] = $cells;
    });
    if ($values !== $expected) {
        throw new RuntimeException('CSV mismatch');
    }
    rewind($in);
    if (stream_get_contents($in) !== $csv) {
        throw new RuntimeException('Source changed');
    }
    if ($key === 0 && isset($argv[1])) {
        $fixture = fopen($argv[1], 'xb');
        if (!$fixture || !rewind($out) || stream_copy_to_stream($out, $fixture) !== fstat($out)['size']) {
            throw new RuntimeException('Fixture output failed');
        }
        fclose($fixture);
    }
}
echo PHP_VERSION, ' adapter cases ', count($cases), ' OK', PHP_EOL;
