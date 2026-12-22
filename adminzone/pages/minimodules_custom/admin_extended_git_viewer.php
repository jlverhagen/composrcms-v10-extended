<?php
/** Optional super-administrator view of offline Git reports. */
i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);
if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
    access_denied('I_ERROR');
    return;
}
require_code('git_viewer_snapshot');
$title = get_screen_title('Extended Git viewer', false);
$title->evaluate_echo();
echo extended_git_viewer_render(extended_git_viewer_read($GLOBALS['SITE_INFO']['extended_git_snapshot'] ?? null, get_file_base()));
