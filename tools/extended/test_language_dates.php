<?php
// CLI-only, standalone test of the two packs with Core's actual date formatter.
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 2) . '/sources/temporal.php';

function do_lang($key)
{
    global $strings;
    return $strings[$key];
}

function check_pack_date($ok, $context)
{
    if (!$ok) {
        throw new RuntimeException($context);
    }
}

date_default_timezone_set('UTC');
foreach (['ES', 'TA'] as $code) {
    $strings = [];
    $in_strings = false;
    foreach (file(dirname(__DIR__, 2) . '/lang_custom/' . $code . '/global.ini', FILE_IGNORE_NEW_LINES) as $line) {
        if (str_starts_with($line, '[')) {
            $in_strings = ($line === '[strings]');
        } elseif ($in_strings && str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            $strings[$key] = $value;
        }
    }
    // Core concatenates these values directly. The space is part of the INI data.
    foreach (['date_regular_joiner', 'date_verbose_joiner'] as $key) {
        check_pack_date($strings[$key] === ', ', "$code $key spacing");
    }
    foreach (['C', $strings['locale']] as $locales) {
        setlocale(LC_ALL, 'C');
        $selected = setlocale(LC_TIME, explode(',', $locales));
        if ($selected === false) {
            if (in_array('--require-locales', $argv, true)) {
                throw new RuntimeException('Missing locale for ' . $code);
            }
            echo "SKIP $code $locales\n";
            continue;
        }
        $LOCALE_FILTER_CACHE = null;
        $count = 0;
        foreach ([1, 2, 3, 4, 11, 21, 22, 23, 31] as $day) {
            $t = gmmktime(14, 30, 0, 3, $day, 2026);
            foreach (['date_regular_date', 'date_verbose_date', 'date_no_year'] as $key) {
                $value = cms_strftime($strings[$key], $t);
                check_pack_date(preg_match('//u', $value) && preg_match('/\b' . $day . '\b/', $value)
                    && !str_contains($value, '%') && ($value === cms_strftime($strings[$key], $t + 3600)),
                    "$code $selected $key day $day");
                $count++;
            }
            foreach (['date_regular_time', 'date_verbose_time'] as $key) {
                $value = cms_strftime($strings[$key], $t);
                check_pack_date(preg_match('//u', $value) && !str_contains($value, '%')
                    && str_starts_with($value, ($code === 'ES') ? '14:30' : '2:30'), "$code $selected $key");
                $count++;
            }
        }
        echo "PASS $code $selected $count\n";
    }
}
