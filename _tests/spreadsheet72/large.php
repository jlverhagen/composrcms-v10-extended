<?php
// Run CLI with interop.py's large workbook, using a 16M memory limit.
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/Workbook.php';
if (function_exists('libxml_disable_entity_loader')) {
    @libxml_disable_entity_loader(true);
}
$n = 0;
$start = microtime(true);
\Extended\Spreadsheet72\Workbook::read($argv[1], static function ($i, $cells) use (&$n) {
    if (++$n !== $i || $cells !== [sprintf('Ω%06d', 50000 - $i) . str_repeat('x', 160)]) {
        throw new RuntimeException('Shared string mismatch');
    }
});
if ($n !== 50000) {
    throw new RuntimeException('Short sheet');
}
echo json_encode([PHP_VERSION, $n, memory_get_peak_usage(true), round(microtime(true) - $start, 3)]), PHP_EOL;
