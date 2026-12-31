<?php
// @package nws_weather
class Hook_config_nws_enabled
{
    public function get_details()
    {
        return [
            'human_name' => 'nws_weather:NWS_ENABLED',
            'type' => 'tick',
            'category' => 'SITE', 'group' => 'GENERAL',
            'explanation' => 'nws_weather:CONFIG_OPTION_nws_enabled',
            'shared_hosting_restricted' => '0', 'list_options' => '',
            'required' => false, 'order_in_category_group' => 70,
            'addon' => 'nws_weather',
        ];
    }

    public function validate_config_submission()
    {
        if (post_param_integer('nws_enabled', 0) !== 1) {
            return;
        }
        require_code('nws_weather');
        // A pre-existing invalid configuration must not prevent unrelated edits.
        $changed = get_option('nws_enabled') !== '1';
        $values = [];
        foreach (['latitude', 'longitude', 'zone', 'amount', 'speed', 'temperature', 'label'] as $field) {
            $key = 'nws_' . $field;
            $values[$key] = post_param_string($key, '');
            $changed = $changed || ($values[$key] !== get_option($key));
        }
        if ($changed && Nws_weather::parse_settings(static fn($key) => $values[$key], $invalid) === null) {
            warn_exit(do_lang_tempcode('nws_weather:NWS_INVALID_SETTING', do_lang('nws_weather:NWS_' . strtoupper($invalid))));
        }
    }

    public function get_default()
    {
        return '0';
    }
}
