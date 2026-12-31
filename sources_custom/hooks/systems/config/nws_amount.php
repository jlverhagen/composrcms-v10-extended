<?php
// @package nws_weather
class Hook_config_nws_amount
{
    public function get_details()
    {
        return [
            'human_name' => 'nws_weather:NWS_AMOUNT',
            'type' => 'list',
            'category' => 'SITE', 'group' => 'GENERAL',
            'explanation' => 'nws_weather:CONFIG_OPTION_nws_amount',
            'shared_hosting_restricted' => '0', 'list_options' => 'in|mm|cm',
            'required' => true, 'order_in_category_group' => 77,
            'addon' => 'nws_weather',
        ];
    }

    public function get_default()
    {
        return 'in';
    }
}
