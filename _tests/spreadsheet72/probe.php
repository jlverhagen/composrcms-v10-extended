<?php
namespace Extended\Spreadsheet72;

use RuntimeException;
use ZipArchive;

function check72($ok, $label)
{
    if (!$ok) {
        throw new RuntimeException('Check failed: ' . $label);
    }
}

function probe72(int $rows = 1000): array
{
    $file = tmpfile();
    $path = stream_get_meta_data($file)['uri'];
    $sample = [['Name', 'Value', 'Notes'], ['café Ω 🚀', '000123', " <&>\r\n "], ['=1+2', '+3', '@text'], ['', '', ''], [], [''], ['a', '', 'b', ''], array_fill(0, 256, 'col')];
    Workbook::write($sample, $file);
    fflush($file);
    $emitted = 0;
    $read = static function ($path) use (&$emitted) {
        $values = [];
        Workbook::read($path, static function ($i, $row) use (&$values, &$emitted) {
            ++$emitted;
            $values[$i] = $row;
        });
        return $values;
    };
    check72(array_values($read($path)) === $sample, 'round trip');
    $callback = new RuntimeException('stop');
    try {
        Workbook::read($path, static function () use ($callback) { throw $callback; });
        check72(false, 'callback did not stop');
    } catch (RuntimeException $e) {
        check72($e === $callback, 'callback error propagation');
    }
    check72(array_values($read($path)) === $sample, 'reopen');
    $zip = new ZipArchive();
    check72($zip->open($path, ZipArchive::RDONLY) === true, 'inspect');
    $parts = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $parts[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
    }
    $zip->close();
    $sheet = 'xl/worksheets/sheet1.xml';
    $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $part = '<worksheet xmlns="' . $main . '"><sheetData><row r="2"><c r="B2" t="s"><v>0</v></c><c r="C2"><v>42</v></c><c r="D2" t="b"><v>1</v></c></row></sheetData></worksheet>';
    $shared = '<sst xmlns="' . $main . '"><si><r><t>one </t></r><r><t>Ω</t></r></si></sst>';
    $parts[$sheet] = $part;
    $parts['xl/sharedStrings.xml'] = $shared;
    $parts['[Content_Types].xml'] = str_replace('</Types>', '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/></Types>', $parts['[Content_Types].xml']);
    $rels = 'xl/_rels/workbook.xml.rels';
    $parts[$rels] = str_replace('</Relationships>', '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/></Relationships>', $parts[$rels]);
    $test = static function ($changes) use ($parts, $read) {
        $spool = tmpfile();
        $name = stream_get_meta_data($spool)['uri'];
        $z = new ZipArchive();
        check72($z->open($name, ZipArchive::OVERWRITE) === true, 'create fixture');
        foreach ($changes + $parts as $key => $xml) {
            $z->addFromString($key, $xml);
        }
        check72($z->close(), 'fixture close');
        try {
            return $read($name);
        } finally {
            fclose($spool);
        }
    };
    check72($test([]) === [2 => ['', 'one Ω', '42', '1']], 'shared, rich and sparse');
    $late = str_replace('</sheetData>', '<row r="3"><c r="A3" t="s"><v>9</v></c></row></sheetData>', $part);
    $absolute = str_replace('Target="sharedStrings.xml"', 'Target="/xl/sharedStrings.xml"', $parts[$rels]);
    check72($test([$rels => $absolute]) === [2 => ['', 'one Ω', '42', '1']], 'absolute shared strings');
    $duplicate = '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="/xl/sharedStrings.xml"/>';
    $inline = static fn($body) => str_replace('<c r="C2"><v>42</v></c>', '<c r="C2" t="inlineStr"><is>' . $body . '</is></c>', $part);
    $rich = '<r><rPr><b/><color rgb="FF000000"/></rPr><t>00</t></r><r><t>42</t></r>';
    check72($test([$sheet => $inline($rich)]) === [2 => ['', 'one Ω', '0042', '1']], 'inline rich text');
    $bad = [
        [$sheet => $inline('<t>a</t><t>b</t>')],
        [$sheet => $inline('<r><t>a</t></r><t>b</t>')],
        [$sheet => $inline('<r><rPr><t>stray</t></rPr><t>ok</t></r>')],
        [$sheet => $inline('<r><rPr><b/></rPr></r>')],
        [$sheet => $inline('<r><t>_x00</t></r><r><t>41_</t></r>')],
        [$sheet => str_replace('<v>42', 'extra<v>42', $part)],
        ['xl/sharedStrings.xml' => str_replace('<si>', '<si><v>extra</v>', $shared)],
        ['xl/sharedStrings.xml' => str_replace('one ', '_x000D_', $shared)],
        ['xl/sharedStrings.xml' => str_replace('<si>', '<si><t>extra</t>', $shared)],
        ['xl/sharedStrings.xml' => str_replace('<r>', '<r>extra', $shared)],
        [$rels => str_replace('sharedStrings.xml', 'other.xml', $parts[$rels])],
        [$rels => str_replace('/sharedStrings"', '/styles"', $parts[$rels])],
        [$rels => str_replace('</Relationships>', $duplicate . '</Relationships>', $parts[$rels])],
        [$rels => preg_replace('/<Relationship Id="rId2"[^>]*>/', '', $parts[$rels])],
        ['[Content_Types].xml' => str_replace('sharedStrings+xml', 'worksheet+xml', $parts['[Content_Types].xml'])],
        ['xl/sharedStrings.xml' => str_replace('<si>', '<t>stray</t><si>', $shared)],
        [$sheet => str_replace('</sheetData>', '<row r="4"><c r="B4" t="inlineStr"><is><t>unchanged</t></is></c></row><row r="3"/></sheetData>', $part)],
        [$sheet => $late],
        [$sheet => str_replace('</sheetData>', '<row r="3"><c r="A3"><f>2+2</f></c></row></sheetData>', $part)],
        [$sheet => substr($part, 0, -5)],
        [$sheet => str_replace('B2', 'B3', $part)],
        [$sheet => str_replace('B2', 'ZZ2', $part)],
        [$sheet => str_replace('>0<', '>5<', $part)],
        [$sheet => str_replace('<v>42', '<f>1+1</f><v>42', $part)],
        [$sheet => '<!DOCTYPE worksheet>' . $part],
        [$sheet => str_repeat(' ', 8191) . '<!DOCTYPE worksheet>' . $part],
        [$sheet => '<?xml version="1.0" encoding="UTF-16"?>' . $part],
        [$sheet => str_replace('sheetData', 'bad', $part)],
        [$sheet => $part . "\0"],
        ['xl/sharedStrings.xml' => str_replace('one ', str_repeat('x', 32768), $shared)],
        ['xl/worksheets/sheet2.xml' => $part],
        ['xl/vbaProject.bin' => 'placeholder'],
        [$rels => str_replace('Target=', 'TargetMode="External" Target=', $parts[$rels])],
    ];
    foreach ($bad as $i => $change) {
        $emitted = 0;
        try {
            $test($change);
        } catch (RuntimeException $e) {
            check72($emitted === 0, 'callback before workbook acceptance ' . $i);
            if (!str_starts_with($e->getMessage(), 'Check failed:')) {
                continue;
            }
            throw $e;
        }
        check72(false, 'bad input accepted ' . $i);
    }
    $badRows = [["\0"], ["\xff"], ['_x0041_'], [str_repeat('x', 32768)], [new \stdClass()], array_fill(0, 257, 'x')];
    foreach ($badRows as $row) {
        $out = tmpfile();
        try {
            Workbook::write([$row], $out);
        } catch (RuntimeException $e) {
            check72(ftell($out) === 0, 'partial output');
            continue;
        } finally {
            fclose($out);
        }
        check72(false, 'bad output accepted');
    }
    $many = static function () use ($rows) {
        for ($i = 1; $i <= $rows; $i++) {
            yield [(string)$i, 'Ω' . $i, str_repeat('a', 48)];
        }
    };
    $big = tmpfile();
    $start = microtime(true);
    Workbook::write($many(), $big);
    fflush($big);
    $written = microtime(true);
    $n = 0;
    Workbook::read(stream_get_meta_data($big)['uri'], static function ($i, $row) use (&$n) {
        check72($i === ++$n && $row === [(string)$i, 'Ω' . $i, str_repeat('a', 48)], 'stream row');
    });
    check72($n === $rows, 'row count');
    return [PHP_VERSION, PHP_SAPI, count($bad) + count($badRows), $n, ftell($big), round($written - $start, 3), round(microtime(true) - $written, 3), memory_get_peak_usage(true)];
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    require __DIR__ . '/Workbook.php';
    // Reproduce the legacy CMS setting in a short-lived CLI process only.
    if (function_exists('libxml_disable_entity_loader')) {
        @libxml_disable_entity_loader(true);
    }
    echo json_encode(probe72((int)($argv[1] ?? 1000))), PHP_EOL;
}
