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

/**
 * Hook class.
 */
class Hook_addon_registry_stealr
{
    /**
     * Get a list of file permissions to set
     *
     * @param  boolean $runtime Whether to include wildcards represented runtime-created chmoddable files
     * @return array File permissions to set
     */
    public function get_chmod_array($runtime = false)
    {
        return array();
    }

    /**
     * Get the version of Composr this addon is for
     *
     * @return float Version number
     */
    public function get_version()
    {
        return cms_version_number();
    }

    /**
     * Get the addon category
     *
     * @return string The category
     */
    public function get_category()
    {
        return 'Fun and Games';
    }

    /**
     * Get the addon author
     *
     * @return string The author
     */
    public function get_author()
    {
        return 'Kamen Blaginov';
    }

    /**
     * Find other authors
     *
     * @return array A list of co-authors that should be attributed
     */
    public function get_copyright_attribution()
    {
        return array();
    }

    /**
     * Get the addon licence (one-line summary only)
     *
     * @return string The licence
     */
    public function get_licence()
    {
        return 'Licensed on the same terms as Composr';
    }

    /**
     * Get the description of the addon
     *
     * @return string Description of the addon
     */
    public function get_description()
    {
        return 'Run a weekly points game. Choose a selection method and either redistribute points to another eligible member or remove them from circulation. Configure Stealr under Admin Zone > Setup > Configuration > Point store options. Set the count or amount to zero to pause.';
    }

    /**
     * Get a list of tutorials that apply to this addon
     *
     * @return array List of tutorials
     */
    public function get_applicable_tutorials()
    {
        return array();
    }

    /**
     * Get a mapping of dependency types
     *
     * @return array File permissions to set
     */
    public function get_dependencies()
    {
        return array(
            'requires' => array(
                'Cron',
                'cns_forum',
                'points',
                'pointstore',
            ),
            'recommends' => array(),
            'conflicts_with' => array()
        );
    }

    /**
     * Explicitly say which icon should be used
     *
     * @return URLPATH Icon
     */
    public function get_default_icon()
    {
        return 'themes/default/images/icons/48x48/menu/_generic_admin/component.png';
    }

    /**
     * Get a list of files that belong to this addon
     *
     * @return array List of files
     */
    public function get_file_list()
    {
        return array(
            'sources_custom/hooks/systems/addon_registry/stealr.php',
            'lang_custom/EN/stealr.ini',
            'sources_custom/hooks/systems/page_groupings/stealr.php',
            'adminzone/pages/minimodules_custom/stealr_history.php',
            'sources_custom/hooks/systems/cron/stealr.php',
            'sources_custom/hooks/systems/config/stealr_destination.php',
            'sources_custom/hooks/systems/config/stealr_group.php',
            'sources_custom/hooks/systems/config/stealr_number.php',
            'sources_custom/hooks/systems/config/stealr_points.php',
            'sources_custom/hooks/systems/config/stealr_type.php',
        );
    }

    // Retain the audit and any interrupted round across upgrades and reinstalls.
    public function install($upgrade_from = null)
    {
        $db = $GLOBALS['SITE_DB'];
        if (!$db->table_exists('stealr_history', true)) {
            $db->create_table('stealr_history', array(
                'id' => '*AUTO', 's_time' => 'TIME', 's_state' => 'SHORT_TEXT', 's_event' => 'ID_TEXT',
                's_actor' => 'INTEGER', 's_used' => 'INTEGER', 's_given' => 'INTEGER',
            ));
        }
    }
}
