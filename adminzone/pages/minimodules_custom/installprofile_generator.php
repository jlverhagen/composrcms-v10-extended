<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    installprofile_generator
 */

i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
    access_denied('I_ERROR');
}

// Export typed, portable preferences only. Never enumerate config or run
// get_current_settings hooks, even for the review screen.
require_code('config2');
$posts = get_option('forum_posts_per_page', true);
$apply = '';
$summary = 'Forum posts per page omitted.';
if (is_string($posts) && preg_match('/\A(?:[1-9][0-9]?|100)\z/', $posts) && ($posts !== get_default_option('forum_posts_per_page'))) {
    $summary = 'Forum posts per page ' . $posts . ' (only applied to a default value).';
    $apply = <<<CODE
        if ((get_option('forum_posts_per_page', true) !== null) && (get_option('forum_posts_per_page') === get_default_option('forum_posts_per_page'))) {
            set_option('forum_posts_per_page', '$posts');
        }
CODE;
}

// Wizard options are keyed by block name. Accept one complete, unambiguous
// root start page only. Never merge instances or copy free-form Comcode.
$blocks = array('YES' => array(), 'YES_CELL' => array(), 'PANEL_LEFT' => array(), 'PANEL_RIGHT' => array());
$options = array();
$summary .= ' No blocks are preselected except the news block if listed below. The Wizard may replace pages and panels.';
if (addon_installed('news') && addon_installed('news_shared')) {
    foreach (array('comcode_custom', 'comcode') as $folder) {
        $path = get_custom_file_base() . '/pages/' . $folder . '/' . get_site_default_lang() . '/start.txt';
        if (!is_file($path)) {
            continue;
        }
        $page = file_get_contents($path, false, null, 0, 513);
        if (($page !== false) && (strlen($page) <= 512) && preg_match('/\A\s*\[block max="([1-9][0-9]?|100)"\]main_news\[\/block\]\s*\z/', $page, $matches)) {
            $blocks['YES'][] = 'main_news';
            $options['main_news'] = array('max' => $matches[1]);
            $summary .= ' Included main_news with maximum ' . $matches[1] . '. Keep news and news_shared selected in the Wizard.';
        }
        break;
    }
}

$layout = var_export($blocks, true);
$params = var_export($options, true);
$profile = <<<CODE
<?php

class Hook_admin_setupwizard_installprofiles_mycustomprofile
{
    function info()
    {
        return array('title' => 'My Custom installprofile');
    }

    function get_addon_list()
    {
        // Use the destination Wizard defaults. Do not shun or force addons.
        return array(null, array(), array());
    }

    function field_defaults()
    {
        return array();
    }

    function default_blocks()
    {
        return $layout;
    }

    function block_options()
    {
        return $params;
    }

    function install_code()
    {
$apply
    }
}

CODE;

$addoninf = <<<END
name="My Custom installprofile"
author="Me"
organisation=""
version="1"
incompatibilities=""
dependencies=""
description="Auto-generated installprofile for the Setup Wizard."
category="Installation profiles"
copyright_attribution=""
licence="(Unstated)"
END;

$digest = hash('sha256', $profile . $addoninf);
if (($_SERVER['REQUEST_METHOD'] !== 'POST') || !hash_equals($digest, post_param_string('reviewed_profile', ''))) {
    require_code('form_templates');
    return do_template('FORM_SCREEN', array(
        'TITLE' => get_screen_title('Review installation profile', false),
        'TEXT' => $summary . ' Other settings, addon lists, identities, panels, other zones and translations are excluded. Use a fresh destination. Review the destination Wizard selections before applying. This archive contains executable PHP. Install only trusted profiles and check for an existing mycustomprofile before importing.',
        'FIELDS' => '',
        'HIDDEN' => form_input_hidden('reviewed_profile', $digest),
        'URL' => build_url(array('page' => 'installprofile_generator'), 'adminzone'),
        'SUBMIT_ICON' => 'buttons__download',
        'SUBMIT_NAME' => 'Download reviewed profile',
    ));
}

$filename = 'mycustomprofile.tar';
header('Content-Type: application/octet-stream' . '; authoritative=true;');
header('Content-Disposition: attachment; filename="' . escape_header($filename, true) . '"');

require_code('tar');

$tar = tar_open(null, 'wb');

tar_add_file($tar, 'sources_custom/hooks/modules/admin_setupwizard_installprofiles/mycustomprofile.php', $profile);
tar_add_file($tar, 'addon.inf', $addoninf);

tar_close($tar);

$GLOBALS['SCREEN_TEMPLATE_CALLED'] = '';
exit();
