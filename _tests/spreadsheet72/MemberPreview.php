<?php
namespace Extended\Spreadsheet72;

/** Private comparison only. The caller provides a synthetic ID-to-username snapshot. */
final class MemberPreview
{
    public static function compare(string $path, array $known): array
    {
        $last = 0;
        $next = 1;
        $counts = ['matched' => 0, 'different' => 0, 'unknown' => 0];
        Workbook::read($path, static function (int $number, array $row) use ($known, &$last, &$next, &$counts) {
            if ($number !== $next++ || count($row) !== 2) {
                throw new \RuntimeException('Expected consecutive two-column rows');
            }
            if ($number === 1) {
                if ($row !== ['ID', 'Username']) {
                    throw new \RuntimeException('Unexpected preview header');
                }
                return;
            }

            [$raw, $name] = $row;
            $id = (int)$raw;
            if ((string)$id !== $raw || $id <= $last || $id > 2147483647) {
                throw new \RuntimeException('Expected ascending member IDs at row ' . $number);
            }
            if (trim($name) === '' || preg_match('/[\x00-\x1f\x7f]/', $name)) {
                throw new \RuntimeException('Invalid preview name at row ' . $number);
            }
            $last = $id;
            if (!isset($known[$id])) {
                ++$counts['unknown'];
            } elseif ($known[$id] === $name) {
                ++$counts['matched'];
            } else {
                ++$counts['different'];
            }
        });
        if ($last === 0) {
            throw new \RuntimeException('No member rows');
        }
        return $counts;
    }
}
