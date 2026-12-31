<?php
// @package nws_weather
class Hook_config_nws_speed
{
    public function get_details()
    {
        return [
            'human_name' => 'nws_weather:NWS_SPEED',
            'type' => 'list',
            'category' => 'SITE', 'group' => 'GENERAL',
            'explanation' => 'nws_weather:CONFIG_OPTION_nws_speed',
            'shared_hosting_restricted' => '0', 'list_options' => 'mph|km/h|m/s|kt',
            'required' => true, 'order_in_category_group' => 76,
            'addon' => 'nws_weather',
        ];
    }

    public function get_default()
    {
        return 'mph';
    }
}
