<?php
namespace Extended\Spreadsheet72;

require_once __DIR__ . '/Workbook.php';
require_once __DIR__ . '/MemberPreview.php';

function previewCases72(): int
{
    $header = ['ID', 'Username'];
    $first = ['2', 'Ω'];
    $compare = static function (array $rows) {
        $file = tmpfile();
        try {
            Workbook::write($rows, $file);
            fflush($file);
            return MemberPreview::compare(stream_get_meta_data($file)['uri'], [2 => 'Ω', 4 => 'Existing']);
        } finally {
            fclose($file);
        }
    };
    $invalid = [
        [$header], [['Username', 'ID'], $first], [['ID', 'ID'], $first],
        [$header, $first, $first], [$header, ['4', 'Existing'], $first],
        [$header, $first, ['3']], [$header, $first, ['3', 'A', 'B']],
        [$header, $first, ['03', 'A']], [$header, ['0', 'A']],
        [$header, ['2147483648', 'A']], [$header, ['2e1', 'A']],
        [$header, ['2', ' ']], [$header, $first, ['3', "A\nB"]],
    ];
    foreach ($invalid as $i => $rows) {
        try {
            $compare($rows);
        } catch (\RuntimeException $e) {
            continue;
        }
        throw new \RuntimeException('Invalid preview accepted ' . $i);
    }
    $counts = $compare([$header, $first, ['4', 'Ω'], ['5', '=text']]);
    if ($counts !== ['matched' => 1, 'different' => 1, 'unknown' => 1]) {
        throw new \RuntimeException('Unexpected preview counts');
    }
    return count($invalid) + 1;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    echo previewCases72(), " preview cases passed\n";
}
