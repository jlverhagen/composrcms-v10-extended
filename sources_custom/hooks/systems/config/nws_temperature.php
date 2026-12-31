<?php
// @package nws_weather
class Hook_config_nws_temperature
{
    public function get_details()
    {
        return [
            'human_name' => 'nws_weather:NWS_TEMPERATURE',
            'type' => 'list',
            'category' => 'SITE', 'group' => 'GENERAL',
            'explanation' => 'nws_weather:CONFIG_OPTION_nws_temperature',
            'shared_hosting_restricted' => '0', 'list_options' => 'F|C',
            'required' => true, 'order_in_category_group' => 75,
            'addon' => 'nws_weather',
        ];
    }

    public function get_default()
    {
        return 'F';
    }
}
