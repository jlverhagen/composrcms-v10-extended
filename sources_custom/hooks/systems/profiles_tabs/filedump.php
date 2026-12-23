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

/**
 * Hook class.
 */
class Hook_profiles_tabs_filedump
{
    /**
     * Find whether this hook is active.
     *
     * @param  MEMBER $member_id_of The ID of the member who is being viewed
     * @param  MEMBER $member_id_viewing The ID of the member who is doing the viewing
     * @return boolean Whether this hook is active
     */
    public function is_active($member_id_of, $member_id_viewing)
    {
        return self::folder_for($member_id_of, $member_id_viewing) !== null;
    }

    /**
     * Resolve a subject folder for all Member Filedumps listings.
     *
     * @param  MEMBER $owner Profile subject
     * @param  MEMBER $viewer Current viewer
     * @return ?string Folder name (null: unavailable)
     */
    public static function folder_for($owner, $viewer)
    {
        if (is_guest($viewer) || is_guest($owner) || (($owner != $viewer) && !has_privilege($viewer, 'assume_any_member'))) {
            return null;
        }
        if (!addon_installed('filedump') || !$GLOBALS['SITE_DB']->table_exists('filedump')) {
            return null;
        }
        $name = $GLOBALS['FORUM_DRIVER']->get_username($owner);
        if (($name === null) || ($name === '')) {
            return null;
        }

        // Existing sites retain username paths until an administrator chooses
        // a dedicated directory. Never infer old ownership from a current name.
        $config = $GLOBALS['SITE_INFO'] ?? array();
        if (!array_key_exists('member_filedumps_id_root', $config)) {
            return self::valid_folder($name) ? $name : null;
        }
        $root = $config['member_filedumps_id_root'];
        if (!is_string($root) || (preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,39}$/D', $root) !== 1) || ($owner < 1)) {
            return null;
        }
        $legacy = $config['member_filedumps_legacy_folders'] ?? array();
        if (!is_array($legacy)) {
            return null;
        }
        if (array_key_exists($owner, $legacy)) {
            $folder = $legacy[$owner];
            if (!self::valid_folder($folder) || (strcasecmp($folder, $root) === 0)) {
                return null;
            }
            foreach ($legacy as $id => $other) {
                if (($id !== $owner) && is_string($other) && (strcasecmp($folder, $other) === 0)) {
                    return null;
                }
            }
            return $folder;
        }
        return $root . '/' . strval($owner);
    }

    /**
     * Check a single top-level folder name.
     *
     * @param  mixed $name Configured folder or username
     * @return boolean Whether it is a single component
     */
    private static function valid_folder($name)
    {
        return is_string($name) && ($name !== '') && ($name !== '.') && ($name !== '..') && (strpbrk($name, "/\\\0") === false);
    }

    /**
     * Render function for profile tab hooks.
     *
     * @param  MEMBER $member_id_of The ID of the member who is being viewed
     * @param  MEMBER $member_id_viewing The ID of the member who is doing the viewing
     * @param  boolean $leave_to_ajax_if_possible Whether to leave the tab contents null, if tis hook supports it, so that AJAX can load it later
     * @return array A tuple: The tab title, the tab contents, the suggested tab order, the icon
     */
    public function render_tab($member_id_of, $member_id_viewing, $leave_to_ajax_if_possible = false)
    {
        $folder = self::folder_for($member_id_of, $member_id_viewing);
        if (($folder === null) || ($member_id_viewing != get_member())) {
            return array(new Tempcode(), null, 70, 'menu/cms/filedump');
        }
        require_lang('filedump');

        $title = do_lang_tempcode('_FILEDUMP');

        $order = 70;

        if ($leave_to_ajax_if_possible) {
            return array($title, null, $order, 'menu/cms/filedump');
        }

        $content = do_template('CNS_MEMBER_PROFILE_FILEDUMP', array('_GUID' => '87c683590a6e2d435d877cec1c97baba', 'MEMBER_ID' => strval($member_id_of), 'FOLDER' => $folder));

        return array($title, $content, $order, 'menu/cms/filedump');
    }
}
