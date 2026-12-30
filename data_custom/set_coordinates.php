<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    user_mappr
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

global $FORCE_INVISIBLE_GUEST;
$FORCE_INVISIBLE_GUEST = false;
global $EXTERNAL_CALL;
$EXTERNAL_CALL = false;
if (!is_file($FILE_BASE . '/sources/global.php')) {
    exit('<!DOCTYPE html>' . "\n" . '<html lang="EN"><head><title>Critical startup error</title></head><body><h1>Composr startup error</h1><p>The second most basic Composr startup file, sources/global.php, could not be located. This is almost always due to an incomplete upload of the Composr system, so please check all files are uploaded correctly.</p><p>Once all Composr files are in place, Composr must actually be installed by running the installer. You must be seeing this message either because your system has become corrupt since installation, or because you have uploaded some but not all files from our manual installer package: the quick installer is easier, so you might consider using that instead.</p><p>ocProducts maintains full documentation for all procedures and tools, especially those for installation. These may be found on the <a href="http://compo.sr">Composr website</a>. If you are unable to easily solve this problem, we may be contacted from our website and can help resolve it for you.</p><hr /><p style="font-size: 0.8em">Composr is a website engine created by ocProducts.</p></body></html>');
}
require($FILE_BASE . '/sources/global.php');

header('Cache-Control: private, no-store, max-age=0');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self'; form-action 'self'; base-uri 'none'");
header('Content-Type: text/html; charset=' . get_charset());
if (is_guest()) {
    require_lang('google_map_users');
    http_response_code(403);
    exit(escape_html(do_lang('UM_LOGIN')));
}
if (!addon_installed('user_mappr') || get_forum_type() !== 'cns' || is_guest() || get_param_string('keep_su', '') !== '' || isset($_GET['coord']) || isset($_GET['mid'])) {
    http_response_code(403);
    exit;
}
require_code('blocks/main_google_map_users');
require_code('csrf_filter');
require_lang('google_map_users');
$viewer = $GLOBALS['FORUM_DRIVER']->get_member_row(get_member());
if (!User_mappr_sharing::eligible($viewer) || $viewer['id'] !== get_member()) {
    http_response_code(403);
    exit;
}
if (!$GLOBALS['SITE_DB']->table_exists('user_mappr_shares')) {
    http_response_code(503);
    exit(escape_html(do_lang('UM_UPGRADE')));
}
$can_view = has_actual_page_access(get_member(), 'members');
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = post_param_string('csrf_token', '');
    $match = $GLOBALS['SITE_DB']->query_select('post_tokens', array('generation_time'), array('token' => $token, 'member_id' => get_member(), 'session_id' => get_session_id()), '', 1);
    if ($token === '' || !isset($match[0]) || $match[0]['generation_time'] < time() - 1800 || (!$can_view && ($_POST['action'] ?? '') !== 'withdraw')) {
        http_response_code(403);
        exit(escape_html(do_lang('UM_RELOAD')));
    }
    check_csrf_token($token);
    $ok = User_mappr_sharing::change($viewer, $_POST);
    $notice = !$ok ? 'UM_RELOAD' : ($_POST['action'] === 'withdraw' ? 'UM_REMOVED' : 'UM_SAVED');
} elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}
$state = User_mappr_sharing::current($viewer);
$point = User_mappr_sharing::point($state);
$groups = null;
$filter = get_param_string('filter_usergroup', '');
if ($filter !== '') {
    require_code('selectcode');
    $groups = selectcode_to_idlist_using_memory($filter, $GLOBALS['FORUM_DRIVER']->get_usergroup_list());
    if (!is_array($groups)) {
        $groups = array();
    }
}
$markers = User_mappr_sharing::markers($viewer, $groups, get_param_string('filter_term', ''));
$fields = '<input type="hidden" name="csrf_token" value="' . escape_html(generate_csrf_token()) . '" /><input type="hidden" name="revision" value="' . strval($state['um_revision']) . '" />';
function um_label($key)
{
    return escape_html(do_lang('UM_' . $key));
}
?>
<!doctype html>
<html lang="<?php echo escape_html(user_lang()); ?>">
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo um_label('TITLE'); ?></title>
<style>
body{font:1rem/1.5 system-ui,sans-serif;margin:.75rem;color:#18394a;background:white}
fieldset{border:1px solid #acc6ca;border-radius:.6rem;padding:1rem;min-width:0}
legend,button{font-weight:bold}button,input{font:inherit;padding:.4rem}
input[type=number]{width:6em}button{background:#135565;color:white;border:0;border-radius:.35rem;cursor:pointer}
label,button{display:inline-block;margin:.3rem .5rem .3rem 0}p{margin:.4rem 0}
svg{display:block;width:100%;background:#e2f2f5;border-radius:.65rem;margin:1rem 0}
ol{padding-left:2rem;overflow-wrap:anywhere}li{padding:.25rem}li:target{background:#ffedbd}
</style></head><body>
<?php if ($notice !== '') { ?><p role="status"><?php echo escape_html(do_lang($notice)); ?></p><?php } ?>
<?php if ($point !== null) { ?>
<form method="post"><?php echo $fields; ?>
<strong><?php echo um_label('CURRENT') . ' ' . implode(', ', $point); ?>°</strong>
<button name="action" value="withdraw"><?php echo um_label('WITHDRAW'); ?></button>
</form>
<?php } ?>
<?php if ($can_view) { ?>
<form method="post" autocomplete="off">
<fieldset><legend><?php echo um_label('SHARING'); ?></legend>
<p><?php echo um_label('HINT'); ?></p>
<?php echo $fields; ?>
<label><?php echo um_label('LAT'); ?> <input type="number" name="latitude" min="-90" max="90" step="0.5" required></label>
<label><?php echo um_label('LON'); ?> <input type="number" name="longitude" min="-180" max="180" step="0.5" required></label><br>
<label><input type="checkbox" name="consent" value="yes" required> <?php echo um_label('AGREE'); ?></label>
<button name="action" value="share"><?php echo um_label('SHARE'); ?></button>
</fieldset></form>
<?php if (empty($markers)) { ?><p><?php echo um_label('EMPTY'); ?></p><?php } else { ?>
<svg viewBox="0 0 360 180" role="img" aria-label="<?php echo um_label('TITLE'); ?>">
<path fill="#afccc1" d="M11 24L44 17 77 19 91 31 109 32 100 45 84 53 78 66 92 72 83 81 71 70 55 53 47 34 23 31Z M99 12L145 8 130 30 117 30Z M99 78L115 81 130 94 142 98 119 135 113 146 106 120 100 103 98 91Z M163 56L182 52 211 59 225 78 232 80 220 94 213 114 199 125 190 108 189 94 172 92 162 79Z M169 54L178 41 190 36 186 25 205 19 222 25 240 17 280 14 323 20 350 25 320 42 305 53 290 68 284 82 273 68 259 82 248 64 238 66 225 77 215 60 198 51 188 45 181 54Z M293 112L307 106 317 102 323 106 326 100 334 118 328 129 315 122 295 125Z M346 126L355 130 348 138Z"/>
<path stroke="#638996" stroke-width=".4" fill="none" d="M0 90H360M180 0V180M0 45H360M0 135H360M90 0V180M270 0V180"/>
<?php foreach ($markers as $marker) { ?>
<circle cx="<?php echo 180 + $marker['point'][1]; ?>" cy="<?php echo 90 - $marker['point'][0]; ?>" r="2.5" fill="#a62d11" stroke="white" stroke-width=".65"><title><?php echo escape_html($marker['name']); ?></title></circle>
<?php } ?></svg>
<ol><?php foreach ($markers as $marker) { ?><li><?php echo escape_html($marker['name']) . ' · ' . implode(', ', $marker['point']); ?>°</li><?php } ?></ol>
<?php } } else { ?><p><?php echo um_label('RESTRICTED'); ?></p><?php } ?>
</body></html>
