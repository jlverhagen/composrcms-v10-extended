<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    show_group_avatars
 */

/*
    Parameters:

    order=date|random|username
    param (group ID or name)
    limit (default and maximum 200)
*/

i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

if ((get_forum_type() != 'cns') || (!isset($GLOBALS['FORUM_DB']))) {
    return;
}

// The block reveals directory entries and links to profile details.
$viewer = get_member();
if (!has_privilege($viewer, 'view_profiles') || !has_actual_page_access($viewer, 'members', get_module_zone('members'))) {
    return;
}

$order = 'm_join_time DESC';
if (isset($map['order'])) {
    if ($map['order'] == 'random') {
        $order = db_function('RAND');
    }
    if ($map['order'] == 'username') {
        $order = 'm_username';
    }
}

$where = 'm_avatar_url<>\'\' AND ' . db_string_equal_to('m_validated_email_confirm_code', '');
if (addon_installed('unvalidated')) {
    $where .= ' AND m_validated=1';
}
if (isset($map['param'])) {
    $filter = is_numeric($map['param']) ? array('id' => intval($map['param'])) : array($GLOBALS['FORUM_DB']->translate_field_ref('g_name') => $map['param']);
    $groups = $GLOBALS['FORUM_DB']->query_select('f_groups', array('id', 'g_hidden'), $filter, '', 1);
    // Match the groups module. Hidden and missing groups must look alike.
    if (empty($groups) || (($groups[0]['g_hidden'] == 1) && !has_privilege($viewer, 'see_hidden_groups') && !in_array($groups[0]['id'], $GLOBALS['CNS_DRIVER']->get_members_groups($viewer)))) {
        $ret = paragraph(do_lang_tempcode('MISSING_RESOURCE'), '', 'nothing_here');
        $ret->evaluate_echo();
        return;
    }
    $group_id = $groups[0]['id'];
    $where .= ' AND (m_primary_group=' . strval($group_id) . ' OR EXISTS(SELECT gm_member_id FROM ' . $GLOBALS['FORUM_DB']->get_table_prefix() . 'f_group_members x WHERE x.gm_member_id=m.id AND gm_validated=1 AND gm_group_id=' . strval($group_id) . '))';
}

$limit = isset($map['limit']) ? min(200, intval($map['limit'])) : 200;

if ($limit < 0) {
    $limit = 1; // Same normalization as Core's database driver.
}
if ($limit === 0) {
    echo '<div class="float_surrounder"></div>';
    return;
}

require_javascript('ajax');
require_css('cns');

echo '<div class="float_surrounder">';

$query = 'SELECT m.id,m.m_username,m.m_avatar_url FROM ' . $GLOBALS['FORUM_DB']->get_table_prefix() . 'f_members m WHERE ' . $where . ' ORDER BY ' . $order;
$rows = $GLOBALS['FORUM_DB']->query($query, $limit);
foreach ($rows as $row) {
    $username = $row['m_username'];
    if (($username === null) || ($username === '')) {
        continue;
    }
    $url = $GLOBALS['FORUM_DRIVER']->member_profile_url($row['id'], false, false, $username);

    $avatar_url = $row['m_avatar_url'];
    if (url_is_local($avatar_url)) {
        $avatar_url = get_custom_base_url() . '/' . $avatar_url;
    }

    echo '
        <div class="box left float_separation"><div class="box_inner">
            <a href="' . escape_html($url) . '"><img src="' . escape_html($avatar_url) . '" alt="' . escape_html($username) . '" loading="lazy" referrerpolicy="no-referrer" /></a><br />

            <a href="' . escape_html($url) . '" data-avatar-member="' . strval(intval($row['id'])) . '">' . escape_html($username) . '</a><br />
        </div></div>
    ';
}

echo '</div>';

if (!empty($rows)) {
    // Use the Core member snippet. Only the active link may display a reply.
    echo <<<'HTML'
<script>
(function (directory) {
    if (!directory) return;
    var active = null;
    function dismiss() {
        if (!active) return;
        clearTimeout(active.timer);
        if (window.deactivate_tooltip) window.deactivate_tooltip(active.link);
        active = null;
        document.removeEventListener('keydown', escapeCard);
    }
    function escapeCard(event) {
        if (event.key === 'Escape' || event.keyCode === 27) dismiss();
    }
    function show(event) {
        var link = this;
        if (active && active.link === link) return;
        dismiss();
        if (!window.load_snippet || !window.do_ajax_request || !window.activate_tooltip) return;
        var request = active = {link: link};
        document.addEventListener('keydown', escapeCard);
        request.timer = setTimeout(function () {
            if (active !== request) return;
            load_snippet('member_tooltip&member_id=' + link.getAttribute('data-avatar-member'), null, function (result) {
                if (active !== request || result.status !== 200 || !result.responseText) return;
                activate_tooltip(link, event, result.responseText, 'auto', null, null, false, true);
            });
        }, 180);
    }
    function leave() {
        if (active && active.link === this) dismiss();
    }
    var links = directory.querySelectorAll('a[data-avatar-member]');
    for (var i = 0; i < links.length; i++) {
        links[i].addEventListener('focus', show);
        links[i].addEventListener('mouseenter', show);
        links[i].addEventListener('blur', leave);
        links[i].addEventListener('mouseleave', leave);
    }
})(document.currentScript && document.currentScript.previousElementSibling);
</script>
HTML;
}
