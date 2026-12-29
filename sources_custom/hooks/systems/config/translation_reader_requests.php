<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    translation
 */

/**
 * Hook class.
 */
class Hook_config_translation_reader_requests
{
    /**
     * Gets the details relating to the config option.
     *
     * @return ?array The details (null: disabled)
     */
    public function get_details()
    {
        return array(
            'human_name' => 'translation_reader:TRANSLATION_READER_REQUESTS',
            'type' => 'tick',
            'category' => 'SITE',
            'group' => 'INTERNATIONALISATION',
            'explanation' => 'translation_reader:CONFIG_OPTION_translation_reader_requests',
            'shared_hosting_restricted' => '0',
            'list_options' => '',
            'order_in_category_group' => 7,

            'addon' => 'translation',
        );
    }

    /**
     * Gets the default value for the config option.
     *
     * @return ?string The default value (null: option is disabled)
     */
    public function get_default()
    {
        return '0';
    }
}
