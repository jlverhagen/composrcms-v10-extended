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

// The menu and legacy stream/directory URLs never initiate an export.
if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
    access_denied();
    return;
}

require_code('static_export');
$GLOBALS['STATIC_CACHE_ENABLED'] = false;
// A browser may retry a broken POST attachment as a GET. Never return the review
// screen (or another attachment) from the one-use download URL on that retry.
$download_url = (get_param_string('export_download', '') === '1');
$download_post = (isset($_POST['static_action']) && ($_POST['static_action'] === 'download'));
if (($download_url !== $download_post) || ($download_url && (($_SERVER['REQUEST_METHOD'] !== 'POST') || isset($_SERVER['HTTP_RANGE'])))) {
    cms_ob_end_clean();
    http_response_code(410);
    header('Cache-Control: private, no-store');
    header('Accept-Ranges: none');
    header('Content-Length: 0');
    exit;
}

$approval = null;
if (isset($_POST['static_action'])) {
    try {
        $approval = static_export_submit();
    } catch (\Throwable $e) {
        warn_exit('Export stopped. Check public access, supported content and selection limits. Review again if the approval expired or anything changed.');
        return;
    }
    if (is_string($approval)) {
        if (headers_sent()) {
            warn_exit('Export stopped because output already started.');
            return;
        }
        cms_ob_end_clean();
        header('Accept-Ranges: none');
        header('Content-Type: application/x-tar');
        header('Content-Disposition: attachment; filename="static-export.tar"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Length: ' . strval(strlen($approval)));
        echo $approval;
        exit;
    }
}

$title = get_screen_title('Static export review', false);
$title->evaluate_echo();

if ($approval !== null) {
    echo '<h2>Confirm guest-visible files</h2><p>All listed items will be included. Approval expires in five minutes and can be used once.</p><ul>';
    foreach ($approval['manifest'] as $file => $item) {
        echo '<li><code>' . escape_html($item[0]) . '</code> to <code>' . escape_html($file) . '</code> (' . strval($item[3]) . ' bytes) SHA-256 <code>' . escape_html($item[4]) . '</code></li>';
    }
    $target = get_base_url(null, 'adminzone') . '/index.php?page=static_export&export_download=1';
    echo '</ul><form method="post" action="' . escape_html($target) . '">';
    static_export_fields($approval['selection'], 'download');
    echo '<input type="hidden" name="issued" value="' . strval($approval['issued']) . '" />';
    echo '<input type="hidden" name="approval" value="' . escape_html($approval['nonce']) . '" />';
    echo '<p><label><input type="checkbox" name="approve_static" value="yes" required="required" /> I approve these exact files for public export.</label></p>';
    echo '<button type="submit">Download approved TAR</button></form>';
    return;
}

echo '<p><strong>Review only.</strong> Browsing this page does not export files. A download requires separate verification and approval.</p>';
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

$plan = static_export_review_selection(get_param_string('review_pages', ''), get_param_string('review_assets', ''));

echo '<h2>Export scope</h2>';
echo '<p>No pages or assets have been approved. Guest visibility has not been checked. No guest session or sitemap scan is started.</p>';
echo '<p>Uploads, attachments, downloads, catalogue files, form handlers, rewrite rules and robots.txt are excluded. Existing exports and mailer files are left in place.</p>';

echo '<p>Only simple HTML fragments in the site default language and their explicitly listed theme images are supported. Images become still PNGs. Dynamic pages and unlisted dependencies stop the export.</p>';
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

if (($plan['error'] === '') && !empty($plan['pages']) && (get_option('site_closed') === '0')) {
    echo '<form method="post">';
    static_export_fields($plan, 'verify');
    echo '<button type="submit">Verify guest access and review files</button></form>';
}
