<?php
// @package nws_weather
// Shared parsing and presentation. Network access belongs exclusively to the cron hook.
class Nws_weather
{
    public static function settings()
    {
        if (get_option('nws_enabled') !== '1') {
            return null;
        }
        return self::parse_settings(static fn($key) => get_option($key));
    }

    public static function parse_settings(callable $read, &$invalid = null)
    {
        $invalid = null;
        $coords = [];
        foreach (['latitude' => 90, 'longitude' => 180] as $name => $limit) {
            $value = trim((string)$read('nws_' . $name));
            if (!preg_match('/^-?\d{1,3}(?:\.\d{1,4})?$/D', $value) || abs((float)$value) > $limit) {
                $invalid = $name;
                return null;
            }
            $coords[] = rtrim(rtrim(number_format((float)$value, 4, '.', ''), '0'), '.');
        }
        $settings = ['point' => implode(',', $coords)];
        foreach (['zone' => DateTimeZone::listIdentifiers(), 'temperature' => ['F','C'],
                  'speed' => ['mph','km/h','m/s','kt'], 'amount' => ['in','mm','cm']] as $name => $valid) {
            $settings[$name] = $read('nws_' . $name);
            if (!in_array($settings[$name], $valid, true)) {
                $invalid = $name;
                return null;
            }
        }
        return $settings;
    }

    public static function expect($ok)
    {
        if (!$ok) {
            throw new UnexpectedValueException('Invalid NWS response');
        }
    }

    public static function stamp($raw)
    {
        self::expect(is_string($raw) && preg_match('/^\d{4}-\d\d-\d\dT(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d+)?(?:Z|[+-](?:0\d|1[0-4]):[0-5]\d)$/D', $raw));
        self::expect(checkdate((int)substr($raw, 5, 2), (int)substr($raw, 8, 2), (int)$raw));
        return (new DateTimeImmutable($raw))->getTimestamp();
    }

    public static function grid($p)
    {
        self::expect(is_string($p->gridId ?? null) && preg_match('/^[A-Z]{3}$/D', $p->gridId));
        foreach (['gridX','gridY'] as $field) {
            self::expect(is_int($p->$field ?? null) && $p->$field >= 0 && $p->$field <= 9999);
        }
        return $p->gridId . '/' . $p->gridX . ',' . $p->gridY;
    }

    public static function forecast($doc, $grid, $now)
    {
        $p = $doc->properties ?? null;
        self::expect(($doc->type ?? null) === 'Feature' && self::grid($p) === $grid);
        $issued = self::stamp($p->updateTime ?? null);
        self::expect($issued >= $now - 86400 && $issued <= $now + 300);
        $result = ['issued' => $issued];
        foreach (['temperature' => ['degC', -100, 80], 'windSpeed' => ['km_h-1', 0, 600],
                  'probabilityOfPrecipitation' => ['percent', 0, 100], 'quantitativePrecipitation' => ['mm', 0, 5000]] as $name => [$unit, $min, $max]) {
            $result[$name] = [];
            $layer = $p->$name ?? null;
            if ($layer === null && $name !== 'temperature') {
                continue;
            }
            self::expect(($layer->uom ?? null) === 'wmoUnit:' . $unit && is_array($layer->values ?? null) && count($layer->values) <= 512);
            $end = 0;
            foreach ($layer->values as $entry) {
                self::expect(is_string($entry->validTime ?? null) && property_exists($entry, 'value'));
                $parts = explode('/', $entry->validTime);
                self::expect(count($parts) === 2 && preg_match('/^P(?:(\d{1,2})D)?(?:T(?:(\d{1,3})H)?(?:(\d{1,3})M)?)?$/D', $parts[1], $m) && !str_ends_with($parts[1], 'T'));
                $start = self::stamp($parts[0]);
                $seconds = (int)($m[1] ?? 0) * 86400 + (int)($m[2] ?? 0) * 3600 + (int)($m[3] ?? 0) * 60;
                self::expect($start >= $end && $seconds > 0 && $seconds <= 14 * 86400);
                $end = $start + $seconds;
                $v = $entry->value;
                if ($v === null) {
                    continue;
                }
                self::expect((is_int($v) || is_float($v)) && $v >= $min && $v <= $max);
                if ($end > $now && $start < $now + 2 * 86400) {
                    $result[$name][] = [$start, $end, $v];
                }
            }
        }
        self::expect(!empty($result['temperature']));
        return $result;
    }

    public static function alerts($doc, $now)
    {
        self::expect(($doc->type ?? null) === 'FeatureCollection' && is_array($doc->features ?? null)
            && count($doc->features) <= 256 && !isset($doc->pagination->next));
        $result = [];
        foreach ($doc->features as $feature) {
            $p = $feature->properties ?? null;
            self::expect(($feature->type ?? null) === 'Feature' && is_string($p->status ?? null));
            if (in_array($p->status, ['Exercise','Test','Draft','System'], true)) {
                continue;
            }
            self::expect($p->status === 'Actual' && in_array($p->messageType ?? null, ['Alert','Update'], true));
            $from = self::stamp($p->effective ?? null);
            $until = self::stamp($p->expires ?? null);
            if (isset($p->ends)) {
                $until = min($until, self::stamp($p->ends));
            }
            self::expect($until > $from);
            self::expect(is_string($p->event ?? null) && trim($p->event) !== '' && strlen($p->event) <= 256);
            self::expect(!isset($p->headline) || (is_string($p->headline) && strlen($p->headline) <= 2048));
            if ($until > $now) {
                $result[] = [$from, $until, $p->event, $p->headline ?? ''];
            }
        }
        return $result;
    }

    public static function local($time, $cfg)
    {
        return (new DateTimeImmutable('@' . $time))->setTimezone(new DateTimeZone($cfg['zone']))->format('M j H:i T (P)');
    }

    public static function rows($data, $cfg, $now)
    {
        $out = [];
        $speed = ['mph' => 1.609344, 'km/h' => 1, 'm/s' => 3.6, 'kt' => 1.852][$cfg['speed']];
        $depth = ['in' => 25.4, 'mm' => 1, 'cm' => 10][$cfg['amount']];
        // Keep the original validity intervals. Never repeat a six-hour total as six hourly amounts.
        foreach (['temperature','windSpeed','probabilityOfPrecipitation','quantitativePrecipitation'] as $name) {
            $count = 0;
            foreach ($data[$name] as [$start, $end, $v]) {
                if ($end <= $now || $start >= $now + 86400) {
                    continue;
                }
                $value = match ($name) {
                    'temperature' => round($cfg['temperature'] === 'F' ? $v * 1.8 + 32 : $v, 1) . ' °' . $cfg['temperature'],
                    'windSpeed' => round($v / $speed, 1) . ' ' . $cfg['speed'],
                    'probabilityOfPrecipitation' => round($v) . '%',
                    'quantitativePrecipitation' => ($v > 0 && $v / $depth < 0.01 ? '<0.01' : round($v / $depth, 2)) . ' ' . $cfg['amount'],
                };
                $out[] = ['LABEL' => do_lang($name === 'temperature' ? 'NWS_AIR_TEMPERATURE' : 'NWS_' . strtoupper($name)), 'VALUE' => $value,
                          'START' => self::local($start, $cfg), 'FINISH' => self::local($end, $cfg)];
                if (++$count === 4) {
                    break;
                }
            }
        }
        return $out;
    }
}
