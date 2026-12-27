<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    static_export
 */

i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

// A visit, bookmarked export URL or resubmitted request must never start an export.
if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
    access_denied();
    return;
}

$title = get_screen_title('Static export review', false);
$title->evaluate_echo();

echo '<p><strong>Review only.</strong> Export execution is disabled. No files will be created, downloaded or replaced.</p>';
echo '<h2>Current site settings</h2>';
echo '<p>These values are informational. Leave the site closed if it is closed. No change is required for this review.</p>';
echo '<dl>';
foreach (array(
    'site_closed' => 'Site closed',
    'show_inline_stats' => 'Inline statistics',
    'is_on_comments' => 'Comments',
    'is_on_trackbacks' => 'Trackbacks',
    'is_on_rating' => 'Ratings',
    'enable_previews' => 'Previews',
) as $option => $label) {
    $value = get_option($option);
    echo '<dt>' . escape_html($label) . '</dt><dd>' . (($value === '1') ? 'Yes' : (($value === '0') ? 'No' : 'Unknown')) . '</dd>';
}
echo '<dt>URL scheme</dt><dd>' . escape_html(get_option('url_scheme')) . '</dd></dl>';

require_code('static_export');
$plan = static_export_review_selection(get_param_string('review_pages', ''), get_param_string('review_assets', ''));

echo '<h2>Export scope</h2>';
echo '<p>No pages or assets have been approved. Guest visibility has not been checked. No guest session or sitemap scan is started.</p>';
echo '<p>Uploads, attachments, downloads, catalogue files, form handlers, rewrite rules and robots.txt are excluded. Existing exports and mailer files are left in place.</p>';

echo '<form method="get">';
echo '<input type="hidden" name="page" value="static_export" />';
echo '<p>Enter public identifiers only. This review uses the address bar and does not save a plan. Use commas to separate entries.</p>';
echo '<p><label for="review_pages">Pages (for example :start or site:news)</label> ';
echo '<input type="text" id="review_pages" name="review_pages" maxlength="1024" value="' . escape_html(implode(',', $plan['pages'])) . '" /></p>';
echo '<p><label for="review_assets">Theme images (for example themes/default/images/banner.png)</label> ';
echo '<input type="text" id="review_assets" name="review_assets" maxlength="1024" value="' . escape_html(implode(',', $plan['assets'])) . '" /></p>';
echo '<p><button type="submit">Review selection</button></p></form>';

if ($plan['error'] !== '') {
    echo '<p role="alert">' . escape_html($plan['error']) . '</p>';
} else {
    foreach (array('pages' => 'Proposed pages', 'assets' => 'Proposed images') as $group => $heading) {
        echo '<h3>' . $heading . ' (' . strval(count($plan[$group])) . ')</h3>';
        if ($plan[$group] !== array()) {
            echo '<ul>';
            foreach ($plan[$group] as $candidate) {
                echo '<li><code>' . escape_html($candidate) . '</code> (unverified)</li>';
            }
            echo '</ul>';
        }
    }
}
