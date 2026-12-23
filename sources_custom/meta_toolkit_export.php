<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    meta_toolkit
 */

// A private temporary stream is completed before sending attachment headers.
class Meta_export_limit extends php_user_filter
{
    public function filter($in, $out, &$consumed, $closing): int
    {
        while ($bucket = stream_bucket_make_writeable($in)) {
            $this->params->bytes += $bucket->datalen;
            if ($this->params->bytes > 32 * 1024 * 1024) {
                throw new RuntimeException('SQL export exceeds 32 MiB.');
            }
            $consumed += $bucket->datalen;
            stream_bucket_append($out, $bucket);
        }
        return PSFS_PASS_ON;
    }
}

function meta_export_choices($format)
{
    if ($format === 'sql') {
        require_code('database_relations');
        return array_values(array_filter(array_keys(find_all_tables($GLOBALS['SITE_DB'])), function ($name) {
            return preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $name) === 1;
        }));
    }

    $choices = array();
    foreach ((array)($GLOBALS['SITE_INFO']['meta_export_folders'] ?? array()) as $folder) {
        if (is_string($folder) && preg_match('#^uploads(?:/[A-Za-z0-9_][-A-Za-z0-9_]*)+$#D', $folder)) {
            $choices[] = $folder;
        }
    }
    return array_unique($choices);
}

function meta_export_inventory($folder)
{
    require_code('tar');
    $base = get_custom_file_base();
    foreach (explode('/', $folder) as $part) {
        $base .= '/' . $part;
        if (is_link($base) || !is_dir($base)) {
            throw new RuntimeException('Unavailable folder.');
        }
    }
    $files = array();
    $size = 0;
    $visited = 0;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($iterator as $item) {
        $path = $item->getPathname();
        $name = $folder . '/' . str_replace(DIRECTORY_SEPARATOR, '/', substr($path, strlen($base) + 1));
        if ((++$visited > 1000) || $item->isLink() || !$item->isReadable() || preg_match('~[[:cntrl:]\\\\:]~', $name) || (tar_split_ustar_path($name) === null)) {
            throw new RuntimeException('Unsupported entry or inventory limit.');
        }
        if ($item->isDir()) {
            if (str_starts_with($item->getFilename(), '.')) {
                throw new RuntimeException('Hidden directory.');
            }
            continue;
        }
        if (!$item->isFile()) {
            throw new RuntimeException('Unsupported file.');
        }
        if (str_starts_with($item->getFilename(), '.') || preg_match('/\.(?:php[0-9]*|phtml|phar|ini|env|sql|bak|key|pem)$/iD', $name)) {
            continue;
        }
        $stat = stat($path);
        if (!$stat || ($stat['nlink'] !== 1) || ($stat['size'] > 8388608) || (($size += $stat['size']) > 33554432)) {
            throw new RuntimeException('Unsupported file or size limit.');
        }
        $files[$name] = array($stat['dev'], $stat['ino'], $stat['size'], $stat['mtime']);
    }
    ksort($files);
    if (!$files) {
        throw new RuntimeException('Empty folder.');
    }
    return $files;
}

function meta_export_tar($stream, $files)
{
    $archive = array('myfile' => $stream, 'directory' => array(), 'end' => 0, 'full' => 'temporary export', 'mode' => 'wb');
    foreach ($files as $name => $expected) {
        $path = get_custom_file_base() . '/' . $name;
        $input = fopen($path, 'rb');
        if (!$input) {
            throw new RuntimeException('Unavailable file.');
        }
        try {
            $stat = fstat($input);
            if (!$stat || ($stat['nlink'] !== 1) || ($expected !== array($stat['dev'], $stat['ino'], $stat['size'], $stat['mtime']))) {
                throw new RuntimeException('File changed.');
            }
            $data = stream_get_contents($input, $stat['size'] + 1);
            if (($data === false) || (strlen($data) !== $stat['size'])) {
                throw new RuntimeException('Incomplete file.');
            }
            tar_add_file($archive, $name, $data, 0600, $stat['mtime']);
            unset($data);
        } finally {
            fclose($input);
        }
    }
    if ((ftell($stream) !== $archive['end']) || (fwrite($stream, str_repeat(chr(0), 1024)) !== 1024)) {
        throw new RuntimeException('Incomplete archive.');
    }
}

function meta_export_sql($stream, $table)
{
    $meter = (object)array('bytes' => 0);
    if (!in_array('composr.meta.export', stream_get_filters(), true)) {
        stream_filter_register('composr.meta.export', 'Meta_export_limit');
    }
    $filter = stream_filter_append($stream, 'composr.meta.export', STREAM_FILTER_WRITE, $meter);
    if (!$filter) {
        throw new RuntimeException('Missing output filter.');
    }
    get_sql_dump($stream, false, false, null, array($table));
    if (!stream_filter_remove($filter) || !$meter->bytes || (ftell($stream) !== $meter->bytes)) {
        throw new RuntimeException('Incomplete SQL output.');
    }
}

function meta_export_page($format)
{
    header('Cache-Control: private, no-store');
    if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
        access_denied('I_ERROR');
    }
    require_code('csrf_filter');
    if (!csrf_filter_active()) {
        warn_exit(make_string_tempcode('Enable form token protection for this page to use exports.'));
    }
    $choices = meta_export_choices($format);
    $is_sql = ($format === 'sql');
    $title = get_screen_title($is_sql ? 'Export a database table' : 'Export an approved uploads folder', false);
    $post = (cms_srv('REQUEST_METHOD') === 'POST');
    $selection = $post ? post_param_string('export_selection', '') : '';
    $download = $post && (post_param_string('export_action', '') === 'download');
    if ($post) {
        check_csrf_token(post_param_string('csrf_token', null));
        if (!in_array($selection, $choices, true)) {
            warn_exit(make_string_tempcode('Select an available export first.'));
        }
    }
    $details = '';
    $stream = null;
    try {
        if ($post) {
            if ($is_sql) {
                $plan = $GLOBALS['SITE_DB']->query_select_value($selection, 'COUNT(*)');
                if ($plan > 10000) {
                    throw new RuntimeException('Table exceeds limit.');
                }
                $details = integer_format($plan) . ' rows. All columns will be included. No DROP statements or related tables are included.';
            } else {
                $plan = meta_export_inventory($selection);
                $details = integer_format(count($plan)) . ' files. Hidden files and selected private file types are omitted.';
            }
            $stamp = hash('sha256', serialize(array($format, $selection, $plan)));
            if ($download) {
                if ((post_param_string('export_confirm', '') !== 'yes') || ($stamp !== post_param_string('export_plan', ''))) {
                    throw new RuntimeException('Preview required.');
                }
                $stream = tmpfile();
                if (!$stream) {
                    throw new RuntimeException('Temporary storage unavailable.');
                }
                if ($is_sql) {
                    meta_export_sql($stream, $selection);
                } else {
                    meta_export_tar($stream, $plan);
                }
                $size = ftell($stream);
                if (!$size || !fflush($stream) || !rewind($stream) || headers_sent()) {
                    throw new RuntimeException('Incomplete export.');
                }
            }
        }
    } catch (Throwable $e) {
        if (is_resource($stream)) {
            fclose($stream);
        }
        warn_exit(make_string_tempcode('Export stopped. Preview again and check scope, size limits, readability and temporary storage.'));
    }
    if ($download) {
        cms_ob_end_clean();
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="composr-' . date('Y-m-d') . '.' . $format . '"');
        header('Content-Length: ' . strval($size));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        fpassthru($stream);
        fclose($stream);
        $GLOBALS['SCREEN_TEMPLATE_CALLED'] = '';
        exit();
    }
    $title->evaluate_echo();
    echo '<p>For private maintenance only. Store downloads outside the web root. These exports are not complete backups. Pause writes during export and verify restoration separately.</p>';
    echo $is_sql ? '<p>Up to 10,000 rows and 32 MiB of SQL. Use an empty database for restoration.</p>' : '<p>Up to 1,000 entries, 8 MiB per file and 32 MiB total file data. Links are not supported.</p>';
    if (!$choices) {
        echo '<p>No approved selections are available. Check the Meta Toolkit configuration.</p>';
        return;
    }
    echo '<form method="post" action="' . escape_html(get_self_url(true, false)) . '">';
    echo '<input type="hidden" name="csrf_token" value="' . escape_html(generate_csrf_token()) . '" />';
    if (!$post) {
        echo '<label>Export selection <select required="required" name="export_selection"><option value="">Choose one</option>';
        foreach ($choices as $choice) {
            echo '<option value="' . escape_html($choice) . '">' . escape_html($choice) . '</option>';
        }
        echo '</select></label> <button type="submit">Preview export</button>';
    } else {
        echo '<p><strong>' . escape_html($selection) . '</strong> ' . escape_html($details) . '</p>';
        if (!$is_sql) {
            echo '<ul>';
            foreach (array_keys($plan) as $name) {
                echo '<li>' . escape_html($name) . '</li>';
            }
            echo '</ul>';
        }
        echo '<input type="hidden" name="export_selection" value="' . escape_html($selection) . '" />';
        echo '<input type="hidden" name="export_plan" value="' . escape_html($stamp) . '" />';
        echo '<input type="hidden" name="export_action" value="download" />';
        echo '<label><input type="checkbox" required="required" name="export_confirm" value="yes" /> I approve downloading this selection, including any private data.</label> <button type="submit">Download ' . strtoupper($format) . '</button>';
    }
    echo '</form>';
}
