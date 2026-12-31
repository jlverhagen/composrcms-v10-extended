<?php
// #239. Offline contract experiment only. No CMS, transport, or persistent state.
declare(strict_types=1);
namespace Weather239;

if (PHP_SAPI !== 'cli') {
    exit(2);
}

error_reporting(E_ALL);
set_error_handler(static function ($severity, $message, $file, $line) {
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

function require_shape(bool $ok): void
{
    if (!$ok) {
        throw new \UnexpectedValueException('Invalid weather input');
    }
}

function bounded(mixed $value, int $limit): bool
{
    return (is_float($value) || is_int($value)) && is_finite($value) && abs($value) <= $limit;
}

function instant(mixed $raw): int
{
    require_shape(is_string($raw) && strlen($raw) === 20 && !str_contains($raw, "\0"));
    $format = 'Y-m-d\TH:i:s\Z';
    $date = \DateTimeImmutable::createFromFormat('!' . $format, $raw, new \DateTimeZone('UTC'));
    require_shape($date !== false && $date->format($format) === $raw);
    return $date->getTimestamp();
}

// Return only labelled future temperature samples. A sample is neither a daily extreme nor an observation.
function samples(string $json, array $settings, int $now): array
{
    $unit = $settings['unit'] ?? null;
    $zone = $settings['zone'] ?? null;
    $count = $settings['count'] ?? null;
    require_shape(in_array($unit, ['C', 'F'], true) && in_array($zone, \DateTimeZone::listIdentifiers(), true));
    require_shape(is_int($count) && $count >= 1 && $count <= 12);
    $tz = new \DateTimeZone($zone);

    require_shape(strlen($json) <= 1048576);
    $doc = json_decode($json, false, 32, JSON_THROW_ON_ERROR);
    require_shape(($doc->type ?? null) === 'Feature' && ($doc->geometry->type ?? null) === 'Point');
    $point = $doc->geometry->coordinates ?? null;
    require_shape(is_array($point) && in_array(count($point), [2, 3], true));
    require_shape(bounded($point[0], 180) && bounded($point[1], 90));
    if (count($point) === 3) {
        require_shape(bounded($point[2], 12000));
    }
    $props = $doc->properties ?? null;
    require_shape(($props->meta->units->air_temperature ?? null) === 'celsius');
    $updated = instant($props->meta->updated_at ?? null);
    require_shape($updated <= $now + 300 && $updated >= $now - 86400);
    $series = $props->timeseries ?? null;
    require_shape(is_array($series) && count($series) <= 512);

    $previous = null;
    $rows = [];
    foreach ($series as $item) {
        $at = instant($item->time ?? null);
        require_shape($previous === null || $at > $previous);
        $previous = $at;
        $c = $item->data->instant->details->air_temperature ?? null;
        require_shape(bounded($c, 100));
        if ($at >= $now && $at <= $now + 86400 && count($rows) < $count) {
            $rows[] = [
                (new \DateTimeImmutable('@' . $at))->setTimezone($tz)->format('Y-m-d H:i P'),
                round($unit === 'F' ? $c * 1.8 + 32 : $c, 1),
                $unit,
            ];
        }
    }
    require_shape($rows !== []);
    return $rows;
}

$checks = 0;
function check(bool $ok): void
{
    global $checks;
    ++$checks;
    if (!$ok) {
        throw new \RuntimeException('Failed case ' . $checks);
    }
}

function reject(string $json, array $settings, int $now): void
{
    try {
        samples($json, $settings, $now);
    } catch (\UnexpectedValueException | \JsonException $e) {
        check(true);
        return;
    }
    check(false);
}

$now = instant('2026-11-01T06:00:00Z');
$config = ['zone' => 'America/Chicago', 'count' => 2, 'unit' => 'F'];
$series = [];
foreach ([5 => -7, 6 => 0, 7 => -40, 13 => 10.5] as $hour => $temp) {
    $series[] = [
        'time' => sprintf('2026-11-01T%02d:00:00Z', $hour),
        'data' => ['instant' => ['details' => ['air_temperature' => $temp]]],
    ];
}
$series[1]['data']['next_1_hours']['summary']['symbol_code'] = '<img src="https://example.invalid">';
$doc = [
    'type' => 'Feature',
    'geometry' => ['type' => 'Point', 'coordinates' => [-90, 45, 250]],
    'properties' => [
        'meta' => ['updated_at' => '2026-11-01T05:00:00Z', 'units' => ['air_temperature' => 'celsius']],
        'timeseries' => $series,
    ],
];
$json = json_encode($doc, JSON_THROW_ON_ERROR);
check(samples($json, $config, $now) === [
    ['2026-11-01 01:00 -05:00', 32.0, 'F'],
    ['2026-11-01 01:00 -06:00', -40.0, 'F'],
]);
check(samples($json, ['unit' => 'C', 'count' => 3] + $config, $now)[2] === ['2026-11-01 07:00 -06:00', 10.5, 'C']);
check(samples($json, ['zone' => 'UTC'] + $config, $now + 1)[1] === ['2026-11-01 13:00 +00:00', 50.9, 'F']);
foreach (['', '{', 'null', '[]', str_repeat(' ', 1048577), '{"query":{"results":{"channel":null}}}'] as $bad) {
    reject($bad, $config, $now);
}
foreach ([['count' => -1], ['count' => 0], ['count' => 13], ['count' => '2'], ['count' => []],
          ['unit' => null], ['unit' => 'K'], ['zone' => 'CST'], ['zone' => []]] as $bad) {
    reject($json, $bad + $config, $now);
}
foreach ([null, [], [181, 0], [0, -91], ['0', 45], [0, 0, null]] as $bad) {
    $copy = $doc;
    $copy['geometry']['coordinates'] = $bad;
    reject(json_encode($copy), $config, $now);
}
foreach ([null, [], (object) $series, [$series[0]], [$series[2], $series[1]], [$series[1], $series[1]],
          array_fill(0, 513, $series[1]), [...$series, null]] as $bad) {
    $copy = $doc;
    $copy['properties']['timeseries'] = $bad;
    reject(json_encode($copy), $config, $now);
}
foreach ([null, '2026-11-31T13:00:00Z', '2026-11-01T13:00:00X', [], 'tomorrow'] as $bad) {
    $copy = $doc;
    $copy['properties']['timeseries'][3]['time'] = $bad;
    reject(json_encode($copy), $config, $now);
}
foreach ([null, false, '2', [], 101, -101] as $bad) {
    $copy = $doc;
    $copy['properties']['timeseries'][3]['data']['instant']['details']['air_temperature'] = $bad;
    reject(json_encode($copy), $config, $now);
}
foreach ([null, ['units' => ['air_temperature' => 'fahrenheit']] + $doc['properties']['meta'],
          ['updated_at' => '2026-11-01T06:05:01Z'] + $doc['properties']['meta'],
          ['updated_at' => '2026-10-31T05:59:59Z'] + $doc['properties']['meta']] as $bad) {
    $copy = $doc;
    $copy['properties']['meta'] = $bad;
    reject(json_encode($copy), $config, $now);
}
echo PHP_VERSION . " offline checks passed: " . $checks . PHP_EOL;
