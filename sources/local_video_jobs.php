<?php
/**
 * @package galleries
 * Opt-in native producer and local CLI delivery. No encoder or web callback.
 */

function local_video_check($ok, $reason)
{
    if (!$ok) {
        throw new RuntimeException($reason);
    }
}

function local_video_profile($kind)
{
    if ($kind === 'videos') {
        return array('uploads/galleries/', 'url', array('id', 'url', 'add_date', 'edit_date', 'submitter', 'video_width', 'video_height'));
    }
    local_video_check($kind === 'attachments', 'Unknown media type');
    return array('uploads/attachments/', 'a_url', array('id', 'a_url', 'a_member_id', 'a_add_time', 'a_original_filename', 'a_file_size'));
}

function local_video_media($kind, $id)
{
    list(, , $fields) = local_video_profile($kind);
    $rows = $GLOBALS['SITE_DB']->query_select($kind, $fields, array('id' => $id), '', 2);
    local_video_check(count($rows) === 1 && $rows[0]['id'] === $id, 'Missing media');
    return $rows[0];
}

function local_video_hash($file, $limit)
{
    clearstatcache(true);
    local_video_check(realpath($file) === $file && is_file($file) && is_readable($file) &&
        filesize($file) > 0 && filesize($file) <= $limit, 'Unavailable local file');
    $hash = @hash_file('sha256', $file);
    local_video_check(is_string($hash), 'Unreadable file');
    return $hash;
}

function local_video_key($kind, $before, $hash)
{
    return 'extended219_' . substr(hash('sha256', serialize(array($kind, $before, $hash))), 0, 32);
}

function local_video_row($key, $kind, $before)
{
    list(, $field) = local_video_profile($kind);
    return array(
        't_id' => $key, 't_table' => $kind, 't_local_id' => $before['id'], 't_local_id_field' => 'id',
        't_url' => $before[$field], 't_url_field' => $field, 't_error' => '',
        't_orig_filename_field' => ($kind === 'attachments') ? 'a_original_filename' : '',
        't_width_field' => ($kind === 'videos') ? 'video_width' : '',
        't_height_field' => ($kind === 'videos') ? 'video_height' : '',
        't_output_filename' => $key . '.mp4',
    );
}

function local_video_require_row($expected)
{
    $rows = $GLOBALS['SITE_DB']->query_select('video_transcoding', array_keys($expected), array('t_id' => $expected['t_id']), '', 2);
    local_video_check(count($rows) === 1 && $rows[0] === $expected, 'Job changed or missing');
}

function local_video_read($key)
{
    return $GLOBALS['SITE_DB']->query_select_value_if_there('values_elective', 'the_value', array('the_name' => 'local_video_' . $key));
}

function local_video_record($key, $prior, $state)
{
    $db = $GLOBALS['SITE_DB'];
    $value = base64_encode(json_encode($state, JSON_THROW_ON_ERROR));
    $data = array('the_value' => $value, 'date_and_time' => time());
    $where = array('the_name' => 'local_video_' . $key);
    if ($prior === null) {
        $db->query_insert('values_elective', $data + $where, false, true);
    } else {
        $db->query_update('values_elective', $data, $where + array('the_value' => $prior), '', 1);
    }
    local_video_check(local_video_read($key) === $value, 'Journal conflict');
    return $value;
}

// Called after the ordinary authorized CMS save. Resubmitting the same revision repairs a missing queue insert.
function local_video_submit($kind, $id)
{
    local_video_check(($GLOBALS['SITE_INFO']['local_video_jobs'] ?? null) === '1' && is_int($id) && $id > 0, 'Disabled or invalid record');
    list($prefix, $field) = local_video_profile($kind);
    $before = local_video_media($kind, $id);
    $url = $before[$field];
    $name = substr($url, strlen($prefix));
    $protected = $kind === 'attachments' && str_ends_with($name, '.bin') &&
        preg_match('/\.(mov|mp4|webm)$/iD', $before['a_original_filename']);
    local_video_check(str_starts_with($url, $prefix) && !str_starts_with($name, 'extended219_') &&
        preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9_.-]{0,159}\.(mov|mp4|webm|bin)$/iD', $name) &&
        ($protected || strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'bin'), 'Unsupported local source');
    $file = get_custom_file_base() . '/' . $url;
    $hash = local_video_hash($file, 134217728);
    local_video_check(stat($file)['nlink'] === 1, 'Shared file');
    $key = local_video_key($kind, $before, $hash);
    $plan = array('kind' => $kind, 'before' => $before, 'source' => $hash, 'phase' => 'queued');
    $existing = local_video_read($key);
    if ($existing === null) {
        local_video_record($key, null, $plan);
    } else {
        local_video_check($existing === base64_encode(json_encode($plan, JSON_THROW_ON_ERROR)), 'Revision already in delivery or completed');
    }
    $expected = local_video_row($key, $kind, $before);
    $db = $GLOBALS['SITE_DB'];
    if (!$db->query_select('video_transcoding', array('t_id'), array('t_id' => $key), '', 1)) {
        $db->query_insert('video_transcoding', $expected, false, true);
    }
    local_video_require_row($expected);
    return array('key' => $key, 'kind' => $kind, 'id' => $id, 'source' => $hash);
}

function local_video_after_save($kind, $id)
{
    try {
        local_video_submit($kind, $id);
    } catch (Throwable $e) {
        // A remote, unsupported or changing file must not break the underlying CMS save.
        error_log('Local video submission skipped for ' . $kind . ' #' . strval($id));
    }
}

function local_video_sync_dir($dir)
{
    $handle = fopen($dir, 'r');
    local_video_check(fsync($handle), 'Directory sync failed');
    fclose($handle);
}

function local_video_deliver($key, $digest, $receive)
{
    local_video_check(PHP_SAPI === 'cli' && ($GLOBALS['SITE_INFO']['local_video_jobs'] ?? null) === '1' &&
        preg_match('/^extended219_[a-f0-9]{32}$/D', $key) && preg_match('/^[a-f0-9]{64}$/D', $digest), 'Invalid delivery');
    $root = get_custom_file_base();
    $dir = $GLOBALS['SITE_INFO']['local_video_stage'] ?? '';
    local_video_check($dir !== '' && realpath($dir) === $dir && is_dir($dir) && (fileperms($dir) & 0777) === 0700 &&
        !str_starts_with($dir . '/', $root . '/') && !str_starts_with($root . '/', $dir . '/'), 'Private staging directory required');
    local_video_check(!is_link($dir . '/delivery.lock'), 'Invalid lock');
    $lock = fopen($dir . '/delivery.lock', 'c');
    local_video_check(flock($lock, LOCK_EX | LOCK_NB), 'Delivery busy');
    $prior = local_video_read($key);
    local_video_check(is_string($prior), 'Unknown job');
    $state = json_decode(base64_decode($prior, true), true, 12, JSON_THROW_ON_ERROR);
    $kind = $state['kind'];
    $before = $state['before'];
    $id = $before['id'];
    list($prefix, $field) = local_video_profile($kind);
    local_video_check(local_video_key($kind, $before, $state['source']) === $key, 'Invalid identity');
    $queue = local_video_row($key, $kind, $before);
    local_video_require_row($queue);
    $protected = $kind === 'attachments' && str_ends_with($before[$field], '.bin');
    $url = $prefix . $key . ($protected ? '.bin' : '.mp4');
    // A file may be queued while the editor is still composing a post.
    $reference = '';
    if ($kind === 'attachments') {
        $db = $GLOBALS['SITE_DB'];
        $saved = " AND r_referer_type NOT IN ('', 'null') AND r_referer_id NOT IN ('', '0') AND r_referer_id NOT LIKE '-%'";
        local_video_check(count($db->query_select('attachment_refs', array('id'), array('a_id' => $id), $saved, 1)) === 1, 'No saved attachment reference');
        $reference = ' AND EXISTS (SELECT 1 FROM ' . $db->get_table_prefix() . 'attachment_refs WHERE a_id=' . strval($id) . $saved . ')';
    }
    $destination = $root . '/' . $url;
    $source = $root . '/' . $before[$field];
    local_video_check(realpath(dirname($destination)) === dirname($destination), 'Invalid destination');
    $current = local_video_media($kind, $id);
    if (in_array($state['phase'], array('queued', 'receiving'), true)) {
        local_video_check($receive && $current === $before && local_video_hash($source, 134217728) === $state['source'], 'Source conflict');
        local_video_check(!is_link($destination) && !file_exists($destination), 'Destination occupied');
        $line = fgets(STDIN, 4096);
        local_video_check(is_string($line) && str_ends_with($line, "\n"), 'Missing manifest');
        $message = json_decode($line, true, 8, JSON_THROW_ON_ERROR);
        local_video_check($message['key'] === $key && $message['source'] === $state['source'] && $message['output'] === $digest, 'Manifest conflict');
        $size = $message['size'];
        local_video_check(is_array($size) && array_is_list($size) && count($size) === 2 && is_int($size[0]) && is_int($size[1]) &&
            min($size) >= 2 && max($size) <= 1920 && $size[0] * $size[1] <= 2073600 && !($size[0] % 2 || $size[1] % 2), 'Invalid dimensions');
        if ($state['phase'] === 'receiving') {
            local_video_check($state['output'] === $digest && $state['size'] === $size &&
                preg_match('/^[a-f0-9]{32}$/D', $state['stage']), 'Transfer changed');
            $partial = $dir . '/' . $state['stage'];
            if (is_link($partial) || file_exists($partial)) {
                local_video_check(realpath($partial) === $partial && is_file($partial) &&
                    fileinode($partial) === $state['inode'] && stat($partial)['nlink'] === 1, 'Partial file needs review');
                unlink($partial);
            }
        }
        $nonce = bin2hex(random_bytes(16));
        $stage = $dir . '/' . $nonce;
        $handle = fopen($stage, 'xb');
        $state['phase'] = 'receiving';
        $state['output'] = $digest;
        $state['size'] = $size;
        $state['stage'] = $nonce;
        $state['inode'] = fstat($handle)['ino'];
        $prior = local_video_record($key, $prior, $state);
        $bytes = stream_copy_to_stream(STDIN, $handle, 268435457);
        local_video_check($bytes > 0 && $bytes <= 268435456 && fsync($handle), 'Invalid transfer');
        fclose($handle);
        local_video_check(local_video_hash($stage, 268435456) === $digest, 'Output mismatch');
        local_video_check(chmod($stage, fileperms($source) & 0644), 'Cannot set output mode');
        local_video_sync_dir($dir);
        $state['phase'] = 'prepared';
        $state['bytes'] = $bytes;
        $prior = local_video_record($key, $prior, $state);
    }
    local_video_check(in_array($state['phase'], array('prepared', 'delivered'), true) && $state['output'] === $digest &&
        preg_match('/^[a-f0-9]{32}$/D', $state['stage']), 'Receipt conflict');
    $stage = $dir . '/' . $state['stage'];
    $changes = array($field => $url);
    if ($kind === 'videos') {
        $changes['video_width'] = $state['size'][0];
        $changes['video_height'] = $state['size'][1];
    } else {
        $changes['a_file_size'] = $state['bytes'];
        $changes['a_original_filename'] = pathinfo($before['a_original_filename'], PATHINFO_FILENAME) . '.mp4';
        local_video_check(strlen($changes['a_original_filename']) <= 255, 'Filename too long');
    }
    $after = array_replace($before, $changes);
    if ($state['phase'] === 'prepared') {
        local_video_check(local_video_hash($stage, 268435456) === $digest && fileinode($stage) === $state['inode'], 'Stage conflict');
        $current = local_video_media($kind, $id);
        local_video_check(($current === $before || $current === $after) &&
            local_video_hash($source, 134217728) === $state['source'], 'Media changed');
        local_video_require_row($queue);
        if (!file_exists($destination) && !is_link($destination)) {
            local_video_check($current === $before && link($stage, $destination), 'Cannot publish without replacement');
        }
        local_video_check(local_video_hash($destination, 268435456) === $digest &&
            fileinode($destination) === $state['inode'] && fileinode($stage) === fileinode($destination) &&
            file_exists($stage) && stat($stage)['dev'] === stat($destination)['dev'], 'Destination conflict');
        local_video_sync_dir(dirname($destination));
        if ($current === $before) {
            $db = $GLOBALS['SITE_DB'];
            $mysql = strpos(get_db_type(), 'mysql') === 0;
            $conditions = array();
            foreach ($queue as $column => $value) {
                if (is_int($value)) {
                    $conditions[] = $column . '=' . strval($value);
                } elseif ($mysql) {
                    $conditions[] = 'CAST(' . $column . " AS BINARY)='" . db_escape_string($value) . "'";
                } else {
                    $conditions[] = db_string_equal_to($column, $value);
                }
            }
            $guard = 'AND EXISTS (SELECT 1 FROM ' . $db->get_table_prefix() . 'video_transcoding WHERE ' . implode(' AND ', $conditions) . ')' . $reference;
            local_video_check(local_video_hash($source, 134217728) === $state['source'] && local_video_read($key) === $prior, 'Changed before commit');
            // MySQL may compare filenames case-insensitively. Match the saved bytes as well.
            if ($mysql) {
                $guard .= ' AND EXISTS (SELECT 1 FROM ' . $db->get_table_prefix() . 'values_elective WHERE ' .
                    db_string_equal_to('the_name', 'local_video_' . $key) . " AND CAST(the_value AS BINARY)='" . db_escape_string($prior) . "')";
                foreach ($before as $column => $value) {
                    if (is_string($value)) {
                        $guard .= ' AND CAST(' . $column . " AS BINARY)='" . db_escape_string($value) . "'";
                    }
                }
            }
            $count = $db->query_update($kind, $changes, $before, $guard, 1, null, true);
            if ($count === 0) {
                // The record was not switched. Withdraw only our extra hard link. Keep the verified stage.
                clearstatcache(true);
                if (local_video_media($kind, $id)[$field] !== $url && realpath($destination) === $destination &&
                    realpath($stage) === $stage && fileinode($stage) === $state['inode'] &&
                    fileinode($destination) === $state['inode'] && stat($stage)['dev'] === stat($destination)['dev'] &&
                    stat($stage)['nlink'] === 2 && local_video_hash($stage, 268435456) === $digest) {
                    unlink($destination);
                    local_video_sync_dir(dirname($destination));
                }
            }
            local_video_check($count === 1, 'Conditional update refused');
        }
        local_video_check(local_video_media($kind, $id) === $after, 'Media commit conflict');
        // Invalidate before the receipt. A resume after a switch can safely repeat this work.
        require_code('caches');
        if ($kind === 'videos') {
            decache(array('main_gallery_embed', 'side_galleries', 'main_personal_galleries_list'));
        }
        erase_static_cache();
        $state['phase'] = 'delivered';
        local_video_record($key, $prior, $state);
    }
    local_video_check(local_video_media($kind, $id) === $after && local_video_hash($destination, 268435456) === $digest, 'Delivered result changed');
    if (realpath($stage) === $stage && fileinode($stage) === $state['inode'] && fileinode($stage) === fileinode($destination) &&
        stat($stage)['dev'] === stat($destination)['dev']) {
        unlink($stage);
        local_video_sync_dir($dir);
    }
    return array('key' => $key, 'phase' => 'delivered', 'output' => $digest);
}
