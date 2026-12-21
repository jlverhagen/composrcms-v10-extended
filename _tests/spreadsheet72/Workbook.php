<?php
// Investigation only (#72). Neither an addon override nor an upload endpoint.
namespace Extended\Spreadsheet72;

use RuntimeException;
use ZipArchive;

final class Workbook
{
    private const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const DOC = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const REL = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private const TYPES = 'http://schemas.openxmlformats.org/package/2006/content-types';
    private const MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
    private const SHEET = 'xl/worksheets/sheet1.xml';
    private const PART = 33554432;
    private const TOTAL = 67108864;
    private const ROWS = 100000;
    private const COLUMNS = 256;
    private const ROW_BYTES = 1048576;
    private const CELL_BYTES = 32767;

    private static function check(bool $condition, string $reason): void
    {
        if (!$condition) {
            throw new RuntimeException($reason);
        }
    }

    private static function column(int $i): string
    {
        return ($i >= 26 ? chr(64 + intdiv($i, 26)) : '') . chr(65 + $i % 26);
    }

    private static function put($file, string $data): void
    {
        self::check(fwrite($file, $data) === strlen($data), 'Incomplete spool write');
    }

    /** Read ZIP members directly. No extraction, URL opens, DOM or global loader changes. */
    private static function parse(ZipArchive $zip, string $name, string $root, callable $start, callable $text, callable $end): void
    {
        $info = $zip->statName($name);
        self::check($info !== false, 'Required part missing');
        $in = $zip->getStream($name);
        self::check($in !== false, 'Unreadable part');
        $stack = [];
        $parser = xml_parser_create_ns('UTF-8', '|');
        xml_parser_set_option($parser, XML_OPTION_CASE_FOLDING, false);
        xml_set_external_entity_ref_handler($parser, static fn() => false);
        xml_set_element_handler($parser,
            static function ($p, $tag, $attrs) use (&$stack, $root, $start) {
                self::check(count($stack) < 48 && count($attrs) <= 64, 'XML nesting or attribute limit');
                if (!$stack) {
                    self::check($tag === $root, 'Unexpected part root');
                }
                $start($tag, $attrs, $stack);
                $stack[] = $tag;
            },
            static function ($p, $tag) use (&$stack, $end) {
                $end($tag, $stack);
                array_pop($stack);
            }
        );
        xml_set_character_data_handler($parser, static function ($p, $s) use (&$stack, $text) {
            $text($s, $stack);
        });
        $bytes = 0;
        $crc = hash_init('crc32b');
        $last = '';
        try {
            while (!feof($in)) {
                $chunk = fread($in, 8192);
                self::check($chunk !== false && ($chunk !== '' || feof($in)), 'Part read failed');
                if ($bytes === 0) {
                    $prefix = str_starts_with($chunk, "\xef\xbb\xbf") ? substr($chunk, 3) : $chunk;
                    self::check(str_starts_with(ltrim($prefix), '<'), 'Expected UTF-8 XML');
                    if (str_starts_with($prefix, '<?xml')) {
                        self::check(preg_match('~^<\?xml\s+version\s*=\s*["\x27]1\.0["\x27](?:\s+encoding\s*=\s*["\x27]utf-8["\x27])?(?:\s+standalone\s*=\s*["\x27](?:yes|no)["\x27])?\s*\?>~i', $prefix) === 1, 'Unsupported XML declaration');
                    }
                }
                $bytes += strlen($chunk);
                self::check($bytes <= $info['size'] && $bytes <= self::PART, 'Part size exceeded');
                // Strict profile excludes DTDs, CDATA and comments, including split openers.
                self::check(!str_contains($chunk, "\0") && !str_contains($last . $chunk, '<!'), 'Unsupported XML markup');
                $last = substr($chunk, -1);
                hash_update($crc, $chunk);
                self::check(xml_parse($parser, $chunk, false) === 1, 'Malformed XML');
            }
            self::check(xml_parse($parser, '', true) === 1 && !$stack, 'Incomplete XML');
            self::check($bytes === $info['size'] && hash_final($crc) === sprintf('%08x', $info['crc']), 'Part integrity failure');
        } finally {
            fclose($in);
        }
    }

    private static function inspect(ZipArchive $zip): void
    {
        $total = 0;
        $seen = [];
        self::check($zip->numFiles <= 32, 'Too many parts');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $s = $zip->statIndex($i);
            self::check($s !== false && !isset($seen[$s['name']]), 'Duplicate or invalid part');
            $seen[$s['name']] = true;
            self::check(in_array($s['name'], ['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml',
                'xl/_rels/workbook.xml.rels', self::SHEET, 'xl/sharedStrings.xml', 'xl/styles.xml',
                'xl/theme/theme1.xml', 'docProps/app.xml', 'docProps/core.xml', 'docProps/custom.xml'], true), 'Unsupported workbook part');
            $total += $s['size'];
            self::check($s['size'] <= self::PART && $total <= self::TOTAL &&
                $s['encryption_method'] === 0 && in_array($s['comp_method'], [0, 8], true), 'Unsupported archive or size');
        }
        $ignore = static function () {};
        $types = [];
        self::parse($zip, '[Content_Types].xml', self::TYPES . '|Types',
            static function ($tag, $a) use (&$types) {
                if ($tag === self::TYPES . '|Override') {
                    $part = $a['PartName'] ?? '';
                    self::check(count($types) < 32 && strlen($part) <= 256 && strlen($a['ContentType'] ?? '') <= 256
                        && !isset($types[$part]), 'Invalid or duplicate content type');
                    $types[$part] = $a['ContentType'] ?? '';
                }
            }, $ignore, $ignore);
        self::check(($types['/xl/workbook.xml'] ?? '') === self::MIME . 'sheet.main+xml' &&
            ($types['/' . self::SHEET] ?? '') === self::MIME . 'worksheet+xml', 'Invalid content types');
        // Calc can emit an empty custom-properties part even for a plain workbook.
        $custom = 'docProps/custom.xml';
        $hasCustom = isset($seen[$custom]);
        if ($hasCustom) {
            self::check(($types['/' . $custom] ?? '') === 'application/vnd.openxmlformats-officedocument.custom-properties+xml',
                'Custom properties type mismatch');
            self::parse($zip, $custom, 'http://schemas.openxmlformats.org/officeDocument/2006/custom-properties|Properties',
                static function ($tag, $attrs, $stack) {
                    self::check(!$stack && !$attrs, 'Expected empty custom properties');
                },
                static function ($text) {
                    self::check(trim($text) === '', 'Expected empty custom properties');
                }, $ignore);
        } else {
            self::check(!isset($types['/' . $custom]), 'Missing custom properties');
        }
        $hasStrings = isset($seen['xl/sharedStrings.xml']);
        self::check($hasStrings
            ? ($types['/xl/sharedStrings.xml'] ?? '') === self::MIME . 'sharedStrings+xml'
            : !isset($types['/xl/sharedStrings.xml']), 'Shared string content type mismatch');
        $id = null;
        self::parse($zip, 'xl/workbook.xml', self::MAIN . '|workbook',
            static function ($tag, $a, $stack) use (&$id) {
                if ($tag === self::MAIN . '|sheet') {
                    self::check($id === null && end($stack) === self::MAIN . '|sheets' && ($a['state'] ?? 'visible') === 'visible', 'Expected one visible sheet');
                    $id = $a[self::DOC . '|id'] ?? '';
                }
                self::check($tag !== self::MAIN . '|definedName', 'Defined names unsupported');
            }, $ignore, $ignore);
        self::check(is_string($id) && $id !== '', 'Sheet relationship missing');
        foreach (['_rels/.rels', 'xl/_rels/workbook.xml.rels'] as $file) {
            $links = [];
            self::parse($zip, $file, self::REL . '|Relationships',
                static function ($tag, $a) use (&$links) {
                    if ($tag === self::REL . '|Relationship') {
                        $key = $a['Id'] ?? '';
                        $target = $a['Target'] ?? '';
                        self::check(count($links) < 32 && strlen($key) <= 256 && strlen($target) <= 256
                            && strlen($a['Type'] ?? '') <= 256 && $key !== '' && !isset($links[$key]) && ($a['TargetMode'] ?? 'Internal') === 'Internal'
                            && preg_match('~^/?[a-zA-Z0-9/]+\.xml$~D', $target) === 1, 'Unsupported relationship');
                        $links[$key] = [$a['Type'] ?? '', $target];
                    }
                }, $ignore, $ignore);
            $customLinks = 0;
            foreach ($links as [$type, $target]) {
                $isCustom = ltrim($target, '/') === $custom;
                if ($type === self::DOC . '/custom-properties' || $isCustom) {
                    self::check($file === '_rels/.rels' && $hasCustom && $isCustom
                        && $type === self::DOC . '/custom-properties' && ++$customLinks === 1, 'Invalid custom properties link');
                }
            }
            if ($file === '_rels/.rels') {
                self::check($customLinks === (int)$hasCustom, 'Missing custom properties link');
                self::check(in_array([self::DOC . '/officeDocument', 'xl/workbook.xml'], $links, true) ||
                    in_array([self::DOC . '/officeDocument', '/xl/workbook.xml'], $links, true), 'Workbook link missing');
            } else {
                self::check(in_array($links[$id] ?? null, [
                    [self::DOC . '/worksheet', 'worksheets/sheet1.xml'],
                    [self::DOC . '/worksheet', '/' . self::SHEET],
                ], true), 'Unsupported sheet link');
                $linkedStrings = false;
                foreach ($links as $key => [$type, $target]) {
                    $isSheet = in_array($target, ['worksheets/sheet1.xml', '/' . self::SHEET], true);
                    if ($type === self::DOC . '/worksheet' || $isSheet) {
                        self::check((string)$key === $id, 'Unexpected worksheet relationship');
                    }
                    $isStrings = in_array($target, ['sharedStrings.xml', '/xl/sharedStrings.xml'], true);
                    if ($type === self::DOC . '/sharedStrings' || $isStrings) {
                        self::check(!$linkedStrings && $isStrings && $type === self::DOC . '/sharedStrings', 'Invalid shared string relationship');
                        $linkedStrings = true;
                    }
                }
                self::check($linkedStrings === $hasStrings, 'Shared string relationship mismatch');
            }
        }
    }

    /** Trusted local input only. Parse and validate before delivering any rows.
     * Callers still own transaction handling for replay I/O or callback failures.
     * The callback receives (one-based row number, list of raw text values).
     * Dates and number formats are not interpreted. No formula evaluation.
     */
    public static function read(string $path, callable $emit): void
    {
        $rows = tmpfile();
        self::check($rows !== false, 'Row spool unavailable');
        try {
            $count = 0;
            self::parseRows($path, static function (int $number, array $row) use ($rows, &$count) {
                // XML 1.0 excludes NUL. Track width to distinguish [] from [''].
                // Space is bounded by TOTAL text bytes, up to COLUMNS delimiters per row
                // and ten header bytes per row (including sparse columns).
                $data = implode("\0", $row);
                self::put($rows, pack('NNn', $number, strlen($data), count($row)));
                self::put($rows, $data);
                ++$count;
            });
            self::check(fflush($rows) && rewind($rows), 'Row spool flush or rewind failed');
            for ($i = 0; $i < $count; ++$i) {
                $header = fread($rows, 10);
                self::check($header !== false && strlen($header) === 10, 'Short row header');
                $fields = unpack('Nnumber/Nlength/nwidth', $header);
                $length = $fields['length'];
                self::check($fields['width'] <= self::COLUMNS && $length <= self::ROW_BYTES + self::COLUMNS, 'Invalid staged row');
                $data = $length ? fread($rows, $length) : '';
                self::check($data !== false && strlen($data) === $length, 'Short row read');
                $row = $fields['width'] ? explode("\0", $data) : [];
                self::check(count($row) === $fields['width'], 'Staged row width mismatch');
                $emit($fields['number'], $row);
            }
        } finally {
            fclose($rows);
        }
    }

    /** Only plain text or a sequence of formatted runs may contribute cell text. */
    private static function stringChild(string $tag, array $stack, string &$mode, bool &$runText): void
    {
        $ns = self::MAIN . '|';
        $parent = end($stack);
        if ($parent === $ns . 'si' || $parent === $ns . 'is') {
            if ($tag === $ns . 't' && $mode === '') {
                $mode = 'plain';
                return;
            }
            self::check($tag === $ns . 'r' && $mode !== 'plain', 'Invalid string content');
            $mode = 'rich';
            $runText = false;
            return;
        }
        if ($parent === $ns . 'r' && !$runText) {
            self::check($tag === $ns . 'rPr' || $tag === $ns . 't', 'Invalid rich text run');
            $runText = $tag === $ns . 't';
            return;
        }
        self::check($parent === $ns . 'rPr' && str_starts_with($tag, $ns)
            && in_array(substr($tag, strlen($ns)), ['rFont', 'charset', 'family', 'b', 'i', 'strike',
                'outline', 'shadow', 'condense', 'extend', 'color', 'sz', 'u', 'vertAlign', 'scheme'], true),
            'Unsupported string markup');
    }

    private static function parseRows(string $path, callable $emit): void
    {
        clearstatcache(true, $path);
        self::check(!str_contains($path, '://') && stream_is_local($path) && !is_link($path) && is_file($path), 'Expected local file');
        $bytes = filesize($path);
        self::check($bytes !== false && $bytes > 0 && $bytes <= self::TOTAL, 'Invalid archive size');
        $zip = new ZipArchive();
        self::check($zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) === true, 'Invalid ZIP');
        try {
            self::inspect($zip);
            $strings = tmpfile();
            $index = tmpfile();
            self::check($strings !== false && $index !== false, 'Private spool unavailable');
            $count = 0;
            $value = '';
            $mode = '';
            $runText = false;
            $add = static function ($s, $stack) use (&$value) {
                if (in_array(end($stack), [self::MAIN . '|t', self::MAIN . '|v'], true)) {
                    self::check(strlen($value) + strlen($s) <= self::CELL_BYTES, 'Cell limit');
                    $value .= $s;
                } elseif (in_array(self::MAIN . '|sst', $stack, true) || in_array(self::MAIN . '|sheetData', $stack, true)) {
                    self::check(trim($s) === '', 'Unexpected text outside cell value');
                }
            };
            $main = self::MAIN . '|';
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                self::parse($zip, 'xl/sharedStrings.xml', $main . 'sst',
                    static function ($tag, $attrs, $stack) use ($main, &$value, &$mode, &$runText) {
                        if (!$stack) {
                            return;
                        }
                        if ($tag === $main . 'si') {
                            self::check(count($stack) === 1, 'Invalid shared string');
                            $value = $mode = '';
                        } else {
                            self::stringChild($tag, $stack, $mode, $runText);
                        }
                    }, $add,
                    static function ($tag) use ($main, &$count, &$value, $strings, $index, &$runText) {
                        if ($tag === $main . 'r') {
                            self::check($runText, 'Missing rich text');
                        }
                        if ($tag === $main . 'si') {
                            self::check(!preg_match('/_x[0-9a-f]{4}_/i', $value), 'Unsupported XML escape');
                            self::check(++$count <= 500000, 'String count limit');
                            $offset = ftell($strings);
                            self::check($offset !== false, 'String spool failed');
                            self::put($index, pack('NN', $offset, strlen($value)));
                            self::put($strings, $value);
                        }
                    });
            }
            $row = [];
            $number = $size = $cells = $expanded = 0;
            $type = null;
            $data = false;
            $seenValue = false;
            self::parse($zip, self::SHEET, $main . 'worksheet',
                static function ($tag, $a, $stack) use ($main, &$number, &$row, &$type, &$size, &$value, &$cells, &$data, &$seenValue, &$mode, &$runText) {
                    if ($tag === $main . 'sheetData') {
                        self::check(!$data && count($stack) === 1, 'Invalid sheet data');
                        $data = true;
                    } elseif ($tag === $main . 'row') {
                        $r = $a['r'] ?? '';
                        self::check(end($stack) === $main . 'sheetData' && (string)(int)$r === $r && (int)$r > $number && (int)$r <= self::ROWS, 'Row order or limit');
                        $number = (int)$r;
                        $row = [];
                        $size = 0;
                    } elseif ($tag === $main . 'c') {
                        self::check(end($stack) === $main . 'row' && ++$cells <= 1000000 &&
                            preg_match('/^([A-Z]{1,2})([1-9][0-9]*)$/D', $a['r'] ?? '', $m) === 1 && $m[2] === (string)$number, 'Invalid cell address or limit');
                        $col = ord(substr($m[1], -1)) - 65 + (strlen($m[1]) === 2 ? (ord($m[1][0]) - 64) * 26 : 0);
                        self::check($col >= count($row) && $col < self::COLUMNS, 'Cell order or width');
                        while (count($row) < $col) {
                            $row[] = '';
                        }
                        $type = $a['t'] ?? 'n';
                        self::check(in_array($type, ['s', 'inlineStr', 'n', 'b'], true), 'Unsupported cell type');
                        $value = '';
                        $seenValue = false;
                    } elseif ($tag === $main . 'v' || $tag === $main . 'is') {
                        self::check(!$seenValue && end($stack) === $main . 'c' && ($type === 'inlineStr') === ($tag === $main . 'is'), 'Unexpected value');
                        $seenValue = true;
                        $mode = '';
                    } elseif (in_array($main . 'sheetData', $stack, true)) {
                        self::check($type === 'inlineStr' && in_array($main . 'is', $stack, true), 'Unsupported cell markup or formula');
                        self::stringChild($tag, $stack, $mode, $runText);
                    }
                }, $add,
                static function ($tag, $stack) use ($main, &$row, &$number, &$type, &$size, &$value, &$expanded, $count, $strings, $index, $emit, &$runText) {
                    if ($tag === $main . 'r' && in_array($main . 'sheetData', $stack, true)) {
                        self::check($runText, 'Missing rich text');
                    }
                    if ($tag === $main . 'c') {
                        if ($type === 's') {
                            $i = (int)$value;
                            self::check((string)$i === $value && $i >= 0 && $i < $count && fseek($index, $i * 8) === 0, 'Invalid shared index');
                            $entry = fread($index, 8);
                            self::check($entry !== false && strlen($entry) === 8, 'Short index read');
                            [$offset, $length] = array_values(unpack('N2', $entry));
                            self::check(fseek($strings, $offset) === 0, 'String seek failed');
                            $value = $length ? fread($strings, $length) : '';
                            self::check($value !== false && strlen($value) === $length, 'Short string read');
                        } elseif ($type === 'inlineStr') {
                            self::check(!preg_match('/_x[0-9a-f]{4}_/i', $value), 'Unsupported XML escape');
                        } elseif ($type === 'b') {
                            self::check($value === '0' || $value === '1', 'Invalid boolean');
                        } elseif ($type === 'n') {
                            self::check($value === '' || is_numeric($value), 'Invalid numeric value');
                        }
                        $size += strlen($value);
                        $expanded += strlen($value);
                        self::check($size <= self::ROW_BYTES && $expanded <= self::TOTAL, 'Expanded text limit');
                        $row[] = $value;
                        $type = null;
                    } elseif ($tag === $main . 'row') {
                        $emit($number, $row);
                    }
                });
            self::check($data, 'Sheet data missing');
        } finally {
            $zip->close();
            if (isset($strings) && is_resource($strings)) {
                fclose($strings);
            }
            if (isset($index) && is_resource($index)) {
                fclose($index);
            }
        }
    }

    /** Emit text-only cells, including formula-looking values. Caller owns the output stream. */
    public static function write(iterable $rows, $output): void
    {
        $sheet = tmpfile();
        $archive = tmpfile();
        self::check($sheet !== false && $archive !== false, 'Spool unavailable');
        $zip = new ZipArchive();
        try {
            self::put($sheet, '<worksheet xmlns="' . self::MAIN . '"><sheetData>');
            $r = $cells = 0;
            foreach ($rows as $row) {
                self::check(is_array($row) && ++$r <= self::ROWS && count($row) <= self::COLUMNS, 'Row limit');
                self::put($sheet, '<row r="' . $r . '">');
                $i = $size = 0;
                foreach ($row as $s) {
                    self::check(is_scalar($s) || $s === null, 'Expected scalar');
                    $s = (string)$s;
                    $size += strlen($s);
                    self::check(++$cells <= 1000000 && strlen($s) <= self::CELL_BYTES && $size <= self::ROW_BYTES, 'Value limit');
                    self::check(preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x{fffe}\x{ffff}]|_x[0-9a-f]{4}_/iu', $s) === 0, 'Unsupported text or XML escape');
                    $s = str_replace("\r", '&#13;', htmlspecialchars($s, ENT_XML1 | ENT_NOQUOTES, 'UTF-8'));
                    self::put($sheet, '<c r="' . self::column($i++) . $r . '" t="inlineStr"><is><t xml:space="preserve">' . $s . '</t></is></c>');
                }
                self::put($sheet, '</row>');
                self::check(ftell($sheet) <= self::PART - 32, 'Worksheet size limit');
            }
            self::put($sheet, '</sheetData></worksheet>');
            self::check(fflush($sheet), 'Spool flush failed');
            $name = stream_get_meta_data($archive)['uri'];
            self::check($zip->open($name, ZipArchive::OVERWRITE) === true, 'ZIP creation failed');
            $parts = [
                '[Content_Types].xml' => '<Types xmlns="' . self::TYPES . '"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="' . self::MIME . 'sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="' . self::MIME . 'worksheet+xml"/></Types>',
                '_rels/.rels' => '<Relationships xmlns="' . self::REL . '"><Relationship Id="rId1" Type="' . self::DOC . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
                'xl/workbook.xml' => '<workbook xmlns="' . self::MAIN . '" xmlns:r="' . self::DOC . '"><sheets><sheet name="Data" sheetId="1" r:id="rId1"/></sheets></workbook>',
                'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="' . self::REL . '"><Relationship Id="rId1" Type="' . self::DOC . '/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
            ];
            foreach ($parts as $part => $xml) {
                self::check($zip->addFromString($part, $xml), 'ZIP metadata failed');
            }
            self::check($zip->addFile(stream_get_meta_data($sheet)['uri'], self::SHEET) && $zip->close(), 'ZIP finalization failed');
            // libzip may replace the temporary inode when committing.
            $in = fopen($name, 'rb');
            self::check($in !== false, 'ZIP reopen failed');
            try {
                $size = fstat($in)['size'];
                self::check($size > 0 && stream_copy_to_stream($in, $output) === $size, 'Short workbook output');
            } finally {
                fclose($in);
            }
        } finally {
            unset($zip);
            fclose($sheet);
            fclose($archive);
        }
    }
}
