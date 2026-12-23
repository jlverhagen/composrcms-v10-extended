<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    member_filedumps
 */

i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

require_code('files2');

require_code('hooks/systems/profiles_tabs/filedump');
$member_id = isset($map['member_id']) ? intval($map['member_id']) : get_member();
$folder = Hook_profiles_tabs_filedump::folder_for($member_id, get_member());
if ($folder === null) {
    echo '<p class="nothing_here">No files have been uploaded for you yet.</p>';
    return;
}

$basedir = get_custom_file_base() . '/uploads/filedump/' . $folder;
$baseurl = get_custom_base_url() . '/uploads/filedump/' . implode('/', array_map('rawurlencode', explode('/', $folder)));

// Keep the standard ignore rules. Only descend into ordinary directories.
$files = array();
$pending = is_link(dirname($basedir)) ? array() : array('');
while (!empty($pending)) {
    $relative = array_pop($pending);
    $directory = $basedir . '/' . $relative;
    if (is_link(rtrim($directory, '/')) || !is_dir($directory)) {
        continue;
    }
    $handle = @opendir($directory);
    if ($handle === false) {
        continue;
    }
    while (($entry = readdir($handle)) !== false) {
        $file = $relative . $entry;
        $full = $basedir . '/' . $file;
        if (($entry === '.') || ($entry === '..') || should_ignore_file($file, IGNORE_ACCESS_CONTROLLERS) || is_link($full)) {
            continue;
        }
        if (is_dir($full)) {
            $pending[] = $file . '/';
        } elseif (is_file($full) && is_readable($full)) {
            $size = @filesize($full);
            if ($size !== false) {
                $files[$file] = $size;
            }
        }
    }
    closedir($handle);
}

if (count($files) == 0) {
    echo '<p class="nothing_here">No files have been uploaded for you yet.</p>';
} else {
    require_code('files');
    uksort($files, 'strnatcmp');
    echo '<div class="wide_table_wrap"><table class="wide_table columned_table results_table autosized_table">';
    echo '<thead><tr><th>Filename</th><th>Description</th><th>File size</th></tr></thead>';
    echo '<tbody>';
    foreach ($files as $file => $size) {
        $file = strval($file);
        $split = strrpos($file, '/');
        $path = '/' . $folder . '/' . (($split === false) ? '' : substr($file, 0, $split + 1));
        $name = ($split === false) ? $file : substr($file, $split + 1);
        $dbrows = $GLOBALS['SITE_DB']->query_select('filedump', array('description', 'the_member'), array('name' => $name, 'path' => $path));
        if (!array_key_exists(0, $dbrows)) {
            $description = do_lang_tempcode('NONE_EM');
        } else {
            $description = make_string_tempcode(escape_html(get_translated_text($dbrows[0]['description'])));
        }

        echo '
            <tr>
                    <td><a target="_blank" href="' . escape_html($baseurl . '/' . implode('/', array_map('rawurlencode', explode('/', $file)))) . '">' . escape_html($file) . '</a></td>
                    <td>' . $description->evaluate() . '</td>
                    <td>' . escape_html(clean_file_size($size)) . '</td>
            </tr>
        ';
    }
    echo '</tbody>';
    echo '</table></div>';
}
