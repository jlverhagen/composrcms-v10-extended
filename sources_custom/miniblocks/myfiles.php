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

$member_id = isset($map['member_id']) ? intval($map['member_id']) : get_member();

$username = $GLOBALS['FORUM_DRIVER']->get_username($member_id);
// A missing/invalid member folder must not select the shared filedump root.
if (($username === null) || ($username === '') || ($username === '.') || ($username === '..') || (strpos($username, '/') !== false) || (strpos($username, chr(92)) !== false) || (strpos($username, chr(0)) !== false)) {
    echo '<p class="nothing_here">No files have been uploaded for you yet.</p>';
    return;
}

$basedir = get_custom_file_base() . '/uploads/filedump/' . $username;
$baseurl = get_custom_base_url() . '/uploads/filedump/' . rawurlencode($username);

$files = file_exists($basedir) ? get_directory_contents($basedir) : array();

if (count($files) == 0) {
    echo '<p class="nothing_here">No files have been uploaded for you yet.</p>';
} else {
    natsort($files);
    echo '<div class="wide_table_wrap"><table class="wide_table columned_table results_table autosized_table">';
    echo '<thead><tr><th>Filename</th><th>Description</th><th>File size</th></tr></thead>';
    echo '<tbody>';
    foreach ($files as $file) {
        $dbrows = $GLOBALS['SITE_DB']->query_select('filedump', array('description', 'the_member'), array('name' => $file, 'path' => '/' . $username . '/'));
        if (!array_key_exists(0, $dbrows)) {
            $description = do_lang_tempcode('NONE_EM');
        } else {
            $description = make_string_tempcode(get_translated_text($dbrows[0]['description']));
        }

        require_code('files');
        echo '
            <tr>
                    <td><a target="_blank" href="' . escape_html($baseurl . '/' . implode('/', array_map('rawurlencode', explode('/', $file)))) . '">' . escape_html($file) . '</a></td>
                    <td>' . $description->evaluate() . '</td>
                    <td>' . escape_html(clean_file_size(filesize($basedir . '/' . $file))) . '</td>
            </tr>
        ';
    }
    echo '</tbody>';
    echo '</table></div>';
}
