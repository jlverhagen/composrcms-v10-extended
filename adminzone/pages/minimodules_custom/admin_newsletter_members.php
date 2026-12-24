<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    newsletter_no_members
 */

if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
    access_denied('I_ERROR');
    return;
}

$title = get_screen_title('Newsletter membership report', false);
$title->evaluate_echo();
if ((get_forum_type() != 'cns') || (!addon_installed('newsletter'))) {
    echo '<p>This report requires Conversr and Newsletter.</p>';
    return;
}

echo '<p>Read only. Each row represents one subscription. A matching member address does not establish consent or when the subscription began. No subscriptions are changed.</p>';
echo '<p>All registration dates are included. Ambiguous means more than one member matched, or the stored addresses differ despite a database match.</p>';

$limit = 25;
$start = max(0, get_param_integer('start', 0));
$links = $GLOBALS['SITE_DB']->query_select('newsletter_subscribe', array('email', 'newsletter_id', 'the_level'), null, 'ORDER BY email, newsletter_id', $limit + 1, $start);
$more = count($links) > $limit;
if ($more) {
    array_pop($links);
}

if (empty($links)) {
    echo '<p>No subscriptions on this page.</p>';
} else {
    $check_validation = addon_installed('unvalidated');
    $statuses = array();
    echo '<table class="columned_table wide_table"><caption>Newsletter subscriptions</caption><thead><tr><th scope="col">Email</th><th scope="col">Newsletter ID</th><th scope="col">Level</th><th scope="col">Conversr match</th></tr></thead><tbody>';
    foreach ($links as $link) {
        $email = $link['email'];
        if (!isset($statuses[$email])) {
            if (trim($email) === '') {
                $status = 'Missing address';
            } else {
                // Use the forum connection separately. Two candidates suffice to detect ambiguity.
                $members = $GLOBALS['FORUM_DB']->query_select('f_members', array('m_email_address', 'm_validated', 'm_validated_email_confirm_code'), array('m_email_address' => $email), '', 2);
                if (empty($members)) {
                    $status = 'No member match';
                } elseif ((count($members) > 1) || ($members[0]['m_email_address'] !== $email)) {
                    $status = 'Ambiguous';
                } elseif ($members[0]['m_validated_email_confirm_code'] !== '') {
                    $status = 'Email confirmation pending';
                } elseif ($check_validation && ($members[0]['m_validated'] == 0)) {
                    $status = 'Account validation pending';
                } else {
                    $status = 'Confirmed member match';
                }
            }
            $statuses[$email] = $status;
        }
        echo '<tr><td>' . escape_html($email) . '</td><td>' . strval(intval($link['newsletter_id'])) . '</td><td>' . strval(intval($link['the_level'])) . '</td><td>' . $statuses[$email] . '</td></tr>';
    }
    echo '</tbody></table>';
}

echo '<p>';
if ($start > 0) {
    $previous = build_url(array('page' => '_SELF', 'start' => max(0, $start - $limit)), '_SELF');
    echo '<a rel="prev" href="' . escape_html($previous->evaluate()) . '">Previous subscriptions</a> ';
}
if ($more) {
    $next = build_url(array('page' => '_SELF', 'start' => $start + $limit), '_SELF');
    echo '<a rel="next" href="' . escape_html($next->evaluate()) . '">Next subscriptions</a>';
}
echo '</p>';
