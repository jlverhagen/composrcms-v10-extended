<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    user_simple_csv_sync
 */

// Fixup SCRIPT_FILENAME potentially being missing
$_SERVER['SCRIPT_FILENAME'] = __FILE__;

// Find Composr base directory, and chdir into it
global $FILE_BASE, $RELATIVE_PATH;
$FILE_BASE = (strpos(__FILE__, './') === false) ? __FILE__ : realpath(__FILE__);
$FILE_BASE = dirname($FILE_BASE);
if (!is_file($FILE_BASE . '/sources/global.php')) {
    $RELATIVE_PATH = basename($FILE_BASE);
    $FILE_BASE = dirname($FILE_BASE);
} else {
    $RELATIVE_PATH = '';
}
if (!is_file($FILE_BASE . '/sources/global.php')) {
    $FILE_BASE = $_SERVER['SCRIPT_FILENAME']; // this is with symlinks-unresolved (__FILE__ has them resolved); we need as we may want to allow zones to be symlinked into the base directory without getting path-resolved
    $FILE_BASE = dirname($FILE_BASE);
    if (!is_file($FILE_BASE . '/sources/global.php')) {
        $RELATIVE_PATH = basename($FILE_BASE);
        $FILE_BASE = dirname($FILE_BASE);
    } else {
        $RELATIVE_PATH = '';
    }
}
@chdir($FILE_BASE);

global $NON_PAGE_SCRIPT;
$NON_PAGE_SCRIPT = true;
global $FORCE_INVISIBLE_GUEST;
$FORCE_INVISIBLE_GUEST = false;
if (!is_file($FILE_BASE . '/sources/global.php')) {
    exit('<!DOCTYPE html>' . "\n" . '<html lang="EN"><head><title>Critical startup error</title></head><body><h1>Composr startup error</h1><p>The second most basic Composr startup file, sources/global.php, could not be located. This is almost always due to an incomplete upload of the Composr system, so please check all files are uploaded correctly.</p><p>Once all Composr files are in place, Composr must actually be installed by running the installer. You must be seeing this message either because your system has become corrupt since installation, or because you have uploaded some but not all files from our manual installer package: the quick installer is easier, so you might consider using that instead.</p><p>ocProducts maintains full documentation for all procedures and tools, especially those for installation. These may be found on the <a href="http://compo.sr">Composr website</a>. If you are unable to easily solve this problem, we may be contacted from our website and can help resolve it for you.</p><hr /><p style="font-size: 0.8em">Composr is a website engine created by ocProducts.</p></body></html>');
}
require($FILE_BASE . '/sources/global.php');

require_code('user_import');

if (!USER_IMPORT_ENABLED) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "CSV imports are disabled.\n");
        exit(1);
    }
    access_denied('ADMIN_ONLY');
}

if (PHP_SAPI === 'cli') {
    do_user_import();
    return;
}

if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
    access_denied('ADMIN_ONLY');
}
require_code('csrf_filter');
if (!csrf_filter_active()) {
    access_denied('ADMIN_ONLY');
}

header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: frame-ancestors 'none'; form-action 'self'; base-uri 'none'");

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    $token = escape_html(generate_csrf_token());
    $source = user_import_is_remote() ? 'Configured remote CSV' : 'Local CSV on this server';
    $column = escape_html($GLOBALS['USER_IMPORT_WANTED'][USER_IMPORT_MATCH_KEY]);
    $content = <<<HTML
<h1>Confirm member import</h1>
<p>This import can create accounts and update existing members. Changes take effect immediately.</p>
<dl><dt>Source</dt><dd>{$source}</dd><dt>Match members by</dt><dd>{$column}</dd></dl>
<p>Check the source file before continuing. The importer reads the current file when you confirm.</p>
<form action="user_import.php" method="post">
    <input type="hidden" name="csrf_token" value="{$token}">
    <label><input type="checkbox" name="confirm_import" value="1" required> I have reviewed the CSV and want to apply these changes.</label>
    <p><button type="submit">Import members</button> <a href="../adminzone/">Cancel</a></p>
</form>
HTML;
} elseif ($method === 'POST') {
    $token = post_param_string('csrf_token', '');
    if (($token === '') || (post_param_string('confirm_import', '') !== '1')) {
        access_denied('ADMIN_ONLY');
    }
    $owner = array('token' => $token, 'member_id' => get_member(), 'session_id' => get_session_id());
    $db = $GLOBALS['SITE_DB'];
    $issued = $db->query_select_value_if_there('post_tokens', 'generation_time', $owner);
    $claimed = 0;
    if (($issued !== null) && ($issued > 0)) {
        check_csrf_token($token);
        // Only one simultaneous request can consume this form, even before the
        // first request finishes reading the CSV. Never accept a session ID alone.
        $owner['generation_time'] = $issued;
        $claimed = $db->query_update('post_tokens', array('generation_time' => 0), $owner, '', null, null, true);
    }
    if ($claimed !== 1) {
        http_response_code(409);
        $content = '<h1>Confirmation unavailable</h1><p>This form is no longer valid. No import was started by this request.</p>'
            . '<p><a href="user_import.php">Review a new import</a></p>';
    } else {
        $counts = do_user_import();
        if ($counts === null) {
            $content = '<h1>Import could not start</h1><p>Check that the CSV is readable and contains a header row.</p>';
        } else {
            $content = '<h1>Member import complete</h1><dl><dt>Rows creating accounts</dt><dd>' . $counts['created']
                . '</dd><dt>Rows updating accounts</dt><dd>' . $counts['updated']
                . '</dd><dt>Rows skipped</dt><dd>' . $counts['skipped'] . '</dd></dl>';
        }
    }
    $content .= '<p><a href="../adminzone/">Return to Admin Zone</a></p>';
} else {
    access_denied('ADMIN_ONLY');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Member CSV import</title>
    <style>
        body { margin: 0; background: #eef3f7; color: #18354a; font: 1rem/1.55 system-ui, sans-serif; }
        main { max-width: 37rem; margin: 6vh auto; padding: clamp(1rem, 5vw, 2.5rem); background: white; border-top: .3rem solid #146b71; }
        h1 { font-size: 1.6rem; line-height: 1.2; margin-top: 0; }
        dl { background: #f2f7f8; padding: 1rem; overflow-wrap: anywhere; }
        dt { font-weight: 600; } dd { margin: 0; } dd + dt { margin-top: .75rem; }
        button { color: white; background: #146b71; font: inherit; border: none; padding: .65rem 1rem; cursor: pointer; margin-right: 1rem; }
        a { color: #135884; }
    </style>
</head>
<body><main><?php echo $content; ?></main></body>
</html>
