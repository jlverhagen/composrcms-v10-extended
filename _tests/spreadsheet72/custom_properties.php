<?php
// Exercise metadata boundaries using a Calc workbook with an empty custom part.
require __DIR__ . '/Workbook.php';
use Extended\Spreadsheet72\Workbook;

$source = new ZipArchive();
if ($source->open('calc.xlsx') !== true || $source->locateName('docProps/custom.xml') === false) {
    throw new RuntimeException('Expected a Calc fixture with custom properties');
}
$source->close();
foreach (['property', 'text', 'type', 'link', 'missing'] as $case) {
    $name = 'properties-' . $case . '.xlsx';
    if (file_exists($name) || !copy('calc.xlsx', $name)) {
        throw new RuntimeException('Use an empty scratch directory');
    }
    $zip = new ZipArchive();
    if ($zip->open($name) !== true) {
        throw new RuntimeException('Failed to open fixture');
    }
    $part = 'docProps/custom.xml';
    if ($case === 'missing') {
        $ok = $zip->deleteName($part);
    } elseif ($case === 'type' || $case === 'link') {
        $file = $case === 'type' ? '[Content_Types].xml' : '_rels/.rels';
        $xml = str_replace('custom-properties', 'other-properties', $zip->getFromName($file), $count);
        $ok = $count === 1 && $zip->addFromString($file, $xml);
    } else {
        $body = $case === 'text' ? 'value' : '<property name="Note"/>';
        $ok = $zip->addFromString($part, '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/custom-properties">'
            . $body . '</Properties>');
    }
    if (!$ok || !$zip->close()) {
        throw new RuntimeException('Unable to build metadata case');
    }
    $calls = 0;
    try {
        Workbook::read($name, static function () use (&$calls) {
            ++$calls;
        });
    } catch (RuntimeException $e) {
        if ($calls === 0 && str_contains(strtolower($e->getMessage()), 'custom properties')) {
            echo PHP_VERSION, ' ', $case, " refused before rows\n";
            continue;
        }
        throw $e;
    }
    throw new RuntimeException('Expected refusal for ' . $case);
}
