<?php
// @package nws_weather
class Hook_config_nws_label
{
    public function get_details()
    {
        return [
            'human_name' => 'nws_weather:NWS_LABEL',
            'type' => 'line',
            'category' => 'SITE', 'group' => 'GENERAL',
            'explanation' => 'nws_weather:CONFIG_OPTION_nws_label',
            'shared_hosting_restricted' => '0', 'list_options' => '',
            'required' => false, 'order_in_category_group' => 71,
            'addon' => 'nws_weather',
        ];
    }

    public function get_default()
    {
        return '';
    }
}
