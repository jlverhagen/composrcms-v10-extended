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

i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

$title = get_screen_title('Categorise language strings', false);
$title->evaluate_echo();

require_code('string_scan');

$langs = find_all_langs();
$lang = get_param_string('lang', fallback_lang());
if (!isset($langs[$lang])) {
    $lang = fallback_lang();
}
echo '<p>Select an installed language</p><ul>';
foreach (array_keys($langs) as $code) {
    echo '<li><a href="' . escape_html(get_self_url(true, false, array('lang' => $code))) . '">' . escape_html($code) . '</a></li>';
}
echo '</ul>';

list($admin, $public, $shared, $unknown) = string_scan($lang);
echo '<h2>File coverage for ' . escape_html($lang) . '</h2>';
echo '<p>Each row compares one ' . escape_html(fallback_lang()) . ' file with its counterpart in the selected language. Missing keys may use fallback text. Empty values may be intentional. Readable custom definitions override matching keys in the same file. Extra keys may belong to addons. This report cannot assess translation quality.</p>';
echo '<table class="columned_table wide_table"><thead><tr><th scope="col">File</th><th scope="col">Reference keys</th><th scope="col">Missing</th><th scope="col">Empty</th><th scope="col">Extra</th></tr></thead><tbody>';
foreach (meta_language_coverage($lang) as $file => $row) {
    list($total, $missing, $empty, $extra) = $row;
    echo '<tr><th scope="row">' . escape_html($file) . '</th><td>' . escape_html(integer_format($total)) . '</td>';
    foreach (array($missing, $empty, $extra) as $keys) {
        echo '<td>';
        if (empty($keys)) {
            echo '0';
        } else {
            echo '<details><summary>' . escape_html(integer_format(count($keys))) . '</summary>' . escape_html(implode(', ', $keys)) . '</details>';
        }
        echo '</td>';
    }
    echo '</tr>';
}
echo '</tbody></table>';

echo '<h2>Core usage estimates</h2><p>Historical categories count unique keys in the core reference files. They do not determine where a key can be used.</p>';
foreach (array('Admin' => $admin, 'Non-admin' => $public, 'Shared' => $shared, 'Unknown' => $unknown) as $label => $keys) {
    echo '<details><summary>' . escape_html($label) . ' (' . escape_html(integer_format(count($keys))) . ')</summary>';
    echo '<p>' . escape_html(implode(', ', $keys)) . '</p></details>';
}
