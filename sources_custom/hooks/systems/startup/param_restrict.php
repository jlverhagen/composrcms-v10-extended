<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    pagination_protection
 */

/**
 * Hook class.
 */
class Hook_startup_param_restrict
{
    public function run()
    {
        // Opt in per page. An unconfigured installation takes the original path.
        $rules = $GLOBALS['SITE_INFO']['pagination_protection_limits'] ?? null;
        if (is_array($rules) && (!empty($rules)) && running_script('index')) {
            $route = get_zone_name() . ':' . get_page_name();
            if (isset($rules[$route]) && $this->apply_page_limits($rules[$route])) {
                return;
            }
        }

        $max = 100;

        foreach ($_GET as $key => $val) {
            if (!is_string($key)) {
                $key = strval($key);
            }

            if ((strpos($key, 'max') !== false) && (is_string($val)) && (is_numeric($val))) {
                if (intval($val) > $max) {
                    $_GET[$key] = strval($max);
                }
            }
        }
    }

    /**
     * Apply an exact page rule, or retain legacy behavior for invalid settings.
     *
     * @param  mixed $limits Field names mapped to positive integer limits
     * @return boolean Whether the rule was valid (including an explicit empty exemption)
     */
    private function apply_page_limits($limits)
    {
        if (!is_array($limits)) {
            return false;
        }
        $fields = array('max', 'module_max', 'topic_max', 'search_max', 'revisions_max');
        foreach ($limits as $name => $limit) {
            if ((!in_array($name, $fields, true)) || (!is_int($limit)) || ($limit < 1) || ($limit > 2147483647)) {
                return false;
            }
        }

        foreach ($limits as $name => $limit) {
            if (!isset($_GET[$name])) {
                continue; // Keep the module's own default.
            }
            $value = $_GET[$name];
            // A page size is a single number. Avoid flattening arrays into a value.
            if (!is_string($value)) {
                $_GET[$name] = '1';
                continue;
            }
            // Accept the trailing slash and numeric fragment forms used by get_param_integer.
            if (substr($value, -1) === '/') {
                $value = substr($value, 0, -1);
            }
            if (preg_match('/^(\d+)#\w*$/D', $value, $matches)) {
                $value = $matches[1];
            }
            // Compare before integer conversion so large positive exponents saturate.
            $size = is_numeric($value) ? min(floatval($value), $limit) : 1;
            $_GET[$name] = strval(max(1, intval($size)));
        }
        return true;
    }
}
