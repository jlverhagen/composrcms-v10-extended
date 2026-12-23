<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    meta_toolkit
 */

$title = get_screen_title('Legacy upgrade generation disabled', false);
$title->evaluate_echo();
echo '<p>Use the Extended release workflow for Core packages and the Hub publisher for addon packages. Keep local customisations in a separate reviewed migration. No installation configuration was loaded by this tool and no archive was generated.</p>';
