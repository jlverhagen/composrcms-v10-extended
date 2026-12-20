<?php
namespace Extended\Spreadsheet72;

final class LimitTest
{
    private static function rows(int $n): \Generator
    {
        for ($i = 1; $i <= $n; ++$i) {
            yield [(string)$i, 'Pilot ' . $i];
        }
    }

    private static function rejects(callable $op, string $expected): void
    {
        try {
            $op();
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === $expected) {
                return;
            }
            throw $e;
        }
        throw new \RuntimeException('Expected rejection ' . $expected);
    }

    // Simulate an upstream cursor failing while the sheet is being written.
    private static function interrupted(): \Generator
    {
        yield from self::rows(10000);
        throw new \RuntimeException('Input interrupted');
    }

    public static function run(): array
    {
        $file = tmpfile();
        try {
            self::rejects(fn() => Workbook::write(self::interrupted(), $file), 'Input interrupted');
            if (ftell($file) !== 0 || fstat($file)['size'] !== 0) {
                throw new \RuntimeException('Interrupted output published');
            }
            Workbook::write(self::rows(100000), $file);
            $size = ftell($file);
            rewind($file);
            self::rejects(fn() => \Hook_task_sheet72::readSpool($file), 'Pilot size limit');
            $seen = 0;
            Workbook::read(stream_get_meta_data($file)['uri'], static function ($n, $row) use (&$seen) {
                if ($n !== ++$seen || $row !== [(string)$n, 'Pilot ' . $n]) {
                    throw new \RuntimeException('Row mismatch');
                }
            });
            if ($seen !== 100000) {
                throw new \RuntimeException('Missing rows');
            }
        } finally {
            fclose($file);
        }
        $file = tmpfile();
        try {
            self::rejects(fn() => Workbook::write(self::rows(100001), $file), 'Row limit');
            if (fstat($file)['size'] !== 0) {
                throw new \RuntimeException('Partial output');
            }
            foreach ([1048575, 1048576, 1048577] as $bytes) {
                ftruncate($file, $bytes);
                rewind($file);
                if ($bytes > 1048576) {
                    self::rejects(fn() => \Hook_task_sheet72::readSpool($file), 'Pilot size limit');
                } elseif (strlen(\Hook_task_sheet72::readSpool($file)) !== $bytes) {
                    throw new \RuntimeException('Wrong size');
                }
            }
            ftruncate($file, 1024);
            fseek($file, 1);
            self::rejects(fn() => \Hook_task_sheet72::readSpool($file), 'Incomplete workbook');
        } finally {
            fclose($file);
        }
        return [$seen, $size, memory_get_peak_usage(true)];
    }
}
