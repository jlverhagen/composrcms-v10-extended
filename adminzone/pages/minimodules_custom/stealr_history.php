<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    stealr
 */

i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()) || !addon_installed('stealr')) {
    access_denied();
    return;
}
$GLOBALS['STATIC_CACHE_ENABLED'] = false;
if (!headers_sent()) {
    header('Cache-Control: private, no-store');
}
require_code('csrf_filter');
require_code('hooks/systems/cron/stealr');
$db = $GLOBALS['SITE_DB'];
if (!$db->table_exists('stealr_history')) {
    warn_exit('Stealr history is unavailable. Complete the addon database upgrade before running the game.');
    return;
}
$game = new Hook_cron_stealr();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_filter_active() || empty($_POST['csrf_token']) || !empty($_FILES) || post_param_string('confirm_review', '') !== 'yes') {
        access_denied();
        return;
    }
    check_csrf_token(post_param_string('csrf_token'));
    if (!$game->recover(post_param_string('decision', ''), post_param_string('review_version', ''))) {
        warn_exit('Recovery stopped. Check the current state and ledger before trying again.');
        return;
    }
    echo '<p role="status">Round closed. No further deductions will run for seven days.</p>';
}
get_screen_title('Stealr history and recovery', false)->evaluate_echo();
$review = $game->review();
if ($review !== null) {
    $parts = explode(':', $review['state']);
    echo '<h2>Round on hold</h2><p>Phase: ' . escape_html($parts[0]) . '. Last change: ' . gmdate('Y-m-d H:i:s', $review['since']) . ' UTC.</p>';
    if (count($parts) === 6 && $parts[0] !== 'resolve') {
        echo '<p>Source #' . intval($parts[3]) . ' / destination ' . ($parts[4] === '0' ? 'removal' : '#' . intval($parts[4])) . ' / points ' . intval($parts[5]) . '.</p>';
    }
    echo '<p>Check the charge and gift logs and both balances. A recorded attempt does not prove that the operation finished. Recovery ends the round and never repeats a deduction.</p>';
    if ($review['since'] > time() - 300) {
        echo '<p>Allow at least five minutes for the worker to finish.</p>';
    } elseif (csrf_filter_active()) {
        echo '<form method="post" action="' . escape_html(get_base_url(null, 'adminzone') . '/index.php?page=stealr_history') . '">';
        echo '<input type="hidden" name="csrf_token" value="' . escape_html(generate_csrf_token()) . '" />';
        echo '<input type="hidden" name="review_version" value="' . escape_html($review['version']) . '" />';
        echo '<fieldset><legend>Choose one recovery action</legend>';
        if ($review['credit']) {
            echo '<label><input required="required" type="radio" name="decision" value="complete" /> I verified the debit and missing gift. Credit member #' . intval($parts[4]) . ' with ' . intval($parts[5]) . ' points once.</label><br />';
        } else {
            echo '<p>Automatic credit is unavailable. Reconcile any missing or partial entries separately before closing.</p>';
        }
        echo '<label><input required="required" type="radio" name="decision" value="reconciled" /> I reconciled this round separately. Close without moving any points.</label></fieldset>';
        echo '<p><label><input required="required" type="checkbox" name="confirm_review" value="yes" /> I checked the ledger and confirm this action.</label></p><button type="submit">Apply recovery</button></form>';
    }
}
$offset = max(0, get_param_integer('start', 0));
$rows = $db->query_select('stealr_history', array('*'), null, 'ORDER BY id DESC', 51, $offset);
echo '<h2>Transaction history</h2><p>Member numbers are local IDs. Notice attempts do not confirm delivery.</p>';
echo '<table class="results_table wide_table"><thead><tr>';
foreach (array('ID', 'UTC', 'Round', 'Event', 'From', 'To', 'Points', 'Admin') as $heading) {
    echo '<th scope="col">' . $heading . '</th>';
}
echo '</tr></thead><tbody>';
foreach (array_slice($rows, 0, 50) as $row) {
    $parts = explode(':', $row['s_state']);
    $details = count($parts) === 6 && $parts[0] !== 'resolve';
    echo '<tr>';
    foreach (array($row['id'], gmdate('Y-m-d H:i:s', $row['s_time']), substr($parts[1] ?? '', 0, 10),
        str_replace('_', ' ', $row['s_event']), $details ? $parts[3] : '-',
        $details ? ($parts[4] === '0' ? 'Removal' : $parts[4]) : '-', $details ? $parts[5] : '-', $row['s_actor'] ?: '-') as $cell) {
        echo '<td>' . escape_html(strval($cell)) . '</td>';
    }
    echo '</tr>';
}
echo '</tbody></table>';
if ($offset > 0) {
    echo '<a href="index.php?page=stealr_history&amp;start=' . max(0, $offset - 50) . '">Newer entries</a> ';
}
if (count($rows) > 50) {
    echo '<a href="index.php?page=stealr_history&amp;start=' . ($offset + 50) . '">Older entries</a>';
}
