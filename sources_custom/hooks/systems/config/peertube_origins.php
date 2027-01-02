<?php
/** @package extended_media_rendering */
class Hook_config_peertube_origins
{
    public function get_details()
    {
        require_lang('extended_peertube');
        return [
            'human_name' => 'PEERTUBE_ORIGINS',
            'type' => 'text',
            'category' => 'FEATURE',
            'group' => 'PEERTUBE_GROUP',
            'explanation' => 'CONFIG_OPTION_peertube_origins',
            'shared_hosting_restricted' => '0',
            'list_options' => '',
            'required' => false,
            'addon' => 'extended_media_rendering',
        ];
    }

    public function get_default()
    {
        return '';
    }
}
