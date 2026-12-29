<?php
/**
 * #219 read-only contract experiment. CLI with synthetic arrays only.
 * A consistent binding is not authorization to read, encode or update anything.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

function check_media_binding_219(array $plan, array $jobs, array $media)
{
    // The independent plan describes one proposed new job. Legacy rows do not opt in.
    $profiles = [
        'videos' => ['url', '', 'video_width', 'video_height', 'uploads/galleries/'],
        'attachments' => ['a_url', 'a_original_filename', '', '', 'uploads/attachments/'],
    ];
    $kind = $plan['kind'] ?? null;
    $key = $plan['key'] ?? null;
    $id = $plan['id'] ?? null;
    $url = $plan['source'] ?? null;
    if (!is_string($kind) || !isset($profiles[$kind]) || !is_int($id) || $id < 1 ||
        !is_string($key) || !preg_match('/^extended219_[0-9a-f]{32}$/D', $key) || !is_string($url)) {
        return 'invalid plan';
    }
    [$field, $filename, $width, $height, $prefix] = $profiles[$kind];
    if (!str_starts_with($url, $prefix) ||
        !preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9_.-]{0,159}\.(mp4|mov|webm)$/iD', substr($url, strlen($prefix)))) {
        return 'unsupported source';
    }
    $matches = array_values(array_filter($jobs, static function ($row) use ($key) {
        return is_array($row) && ($row['t_id'] ?? null) === $key;
    }));
    if (count($matches) !== 1) {
        return 'missing or ambiguous job';
    }
    $expected = [
        't_table' => $kind, 't_local_id' => $id, 't_local_id_field' => 'id',
        't_url_field' => $field, 't_url' => $url, 't_error' => '',
        't_orig_filename_field' => $filename, 't_width_field' => $width, 't_height_field' => $height,
    ];
    foreach ($expected as $name => $value) {
        if (($matches[0][$name] ?? null) !== $value) {
            return 'job conflict';
        }
    }
    $found = 0;
    foreach ($media[$kind] ?? [] as $row) {
        if (($row['id'] ?? null) === $id) {
            if (($row[$field] ?? null) !== $url) {
                return 'changed source';
            }
            ++$found;
        }
    }
    return ($found === 1) ? 'consistent' : 'missing or ambiguous media';
}

$checks = 0;
function expect_binding_219($want, $plan, $jobs, $media)
{
    global $checks;
    ++$checks;
    $before = serialize([$plan, $jobs, $media]);
    $actual = check_media_binding_219($plan, $jobs, $media);
    if ($actual !== $want || serialize([$plan, $jobs, $media]) !== $before) {
        throw new RuntimeException("Case $checks expected $want, got $actual");
    }
}

foreach (['videos', 'attachments'] as $kind) {
    $gallery = $kind === 'videos';
    $key = 'extended219_' . str_repeat($gallery ? 'a' : 'b', 32);
    $url = ($gallery ? 'uploads/galleries/' : 'uploads/attachments/') . 'source.mov';
    $field = $gallery ? 'url' : 'a_url';
    $plan = ['key' => $key, 'kind' => $kind, 'id' => 17, 'source' => $url];
    $job = ['t_id' => $key, 't_local_id' => 17, 't_table' => $kind, 't_local_id_field' => 'id',
        't_url' => $url, 't_url_field' => $field, 't_error' => '', 't_output_filename' => 'unused.mp4',
        't_width_field' => $gallery ? 'video_width' : '', 't_height_field' => $gallery ? 'video_height' : '',
        't_orig_filename_field' => $gallery ? '' : 'a_original_filename'];
    $row = ['id' => 17, $field => $url];
    $other = ['id' => 18, $field => $url];
    $media = [$kind => [$other, $row]];
    expect_binding_219('consistent', $plan, [$job], $media);
    expect_binding_219('missing or ambiguous media', $plan, [$job], [$kind => [$other]]);
    expect_binding_219('missing or ambiguous media', $plan, [$job], [$kind => [$row, $row]]);
    expect_binding_219('changed source', $plan, [$job], [$kind => [$other, [$field => 'new.mov'] + $row]]);
    foreach ([[], [$job, $job], [['t_id' => 'cmstrans_old'] + $job], [['t_id' => 'sync_defer_17'] + $job], [['t_id' => '123'] + $job]] as $jobs) {
        expect_binding_219('missing or ambiguous job', $plan, $jobs, $media);
    }
    foreach (['t_table' => '', 't_local_id' => null, 't_url_field' => 'wrong', 't_local_id_field' => '',
        't_error' => 'failed', 't_url' => 'old.mov', 't_width_field' => 'wrong', 't_height_field' => 'wrong',
        't_orig_filename_field' => 'wrong'] as $name => $value) {
        expect_binding_219('job conflict', $plan, [[$name => $value] + $job], $media);
    }
    foreach (['key' => 'sync_defer_17', 'kind' => '', 'id' => '17', 'source' => []] as $name => $value) {
        expect_binding_219('invalid plan', [$name => $value] + $plan, [$job], $media);
    }
    foreach (['https://example.invalid/media.mov', $url . '?extra', $url . '/other.mov', 'uploads/galleries/%20.mov'] as $source) {
        expect_binding_219('unsupported source', ['source' => $source] + $plan, [$job], $media);
    }
}
echo 'PASS PHP ' . PHP_VERSION . ' ' . $checks . " synthetic binding cases\n";
