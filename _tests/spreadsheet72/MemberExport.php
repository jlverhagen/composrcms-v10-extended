<?php
namespace Extended\Spreadsheet72;

/**
 * Private adapter for a completed, trusted UTF-8 Core member CSV export.
 * Never parse an uploaded file here. Preserve the CSV order, headings and values.
 * The source and destination must be separate streams owned by the caller.
 */
final class MemberExport
{
    public static function convert($csv, $output): void
    {
        if (!is_resource($csv) || !is_resource($output) || $csv === $output || ftell($csv) !== 0) {
            throw new \InvalidArgumentException('Expected distinct streams and fresh CSV input');
        }
        Workbook::write(self::records($csv), $output);
    }

    private static function records($csv): \Generator
    {
        $width = null;
        while (($row = fgetcsv($csv, separator: ',', enclosure: '"', escape: '')) !== false) {
            if ($width === null) {
                $width = count($row);
                if ($row === [null]) {
                    throw new \RuntimeException('Empty headings');
                }
            }
            if (count($row) !== $width) {
                throw new \RuntimeException('Member CSV row width mismatch');
            }
            yield $row;
        }
        if (!feof($csv) || $width === null) {
            throw new \RuntimeException('Incomplete member CSV');
        }
    }
}
