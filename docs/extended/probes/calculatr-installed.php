<?php
/** Native installed do_block/Comcode renderer; metadata-only Commandr result.
 * Browser arithmetic is exercised separately through normal controls. No
 * JavaScript execution here, no CMS service/escaping stubs or source rewriting.
 */
return (function () {
    $checks = array();
    $check = function ($ok, $name) use (&$checks) {
        $checks[$name] = (bool)$ok;
        if (!$ok) throw new RuntimeException('Calculatr installed probe: ' . $name);
    };
    $check(addon_installed('calculatr'), 'addon_registered');
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(get_value('last_insult_time') === '2147483647', 'bantr_cron_paused');
    $reporting = error_reporting(E_ALL);
    set_error_handler(function ($n, $s, $f, $l) {
        if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
        return false;
    });
    try {
        // The native miniblock loader masks E_NOTICE/E_DEPRECATED while it
        // includes third-party code. Also include the unchanged installed file
        // directly under E_ALL, with real CMS functions, to cover those levels.
        $direct = function ($map) {
            error_reporting(E_ALL);
            ob_start();
            try {
                require get_custom_file_base() . '/sources_custom/miniblocks/main_calculator.php';
                return ob_get_contents();
            } finally {
                ob_end_clean();
            }
        };
        $cases = array(
            array('message' => 'Result: xxx', 'equation' => 'this.Amount*this.Quantity', 'Amount' => 'Amount', 'Quantity' => 'Quantity'),
            array('message' => 'Result: xxx', 'equation' => 'Math.pow(this.Value,2)', 'Value' => 'Value'),
            array('message' => 'café xxx', 'equation' => 'this.Value+1', 'Value' => 'café & <label> "quoted"'),
            array('message' => 'Result xxx', 'equation' => '0'),
            array('message' => '', 'equation' => '', 'Value' => ''),
            array('message' => 'Result xxx', 'equation' => 'this.Value/2', 'Value' => 'Value', 'cache' => '0'),
            array('message' => 'Result xxx', 'equation' => 'this.Value/2', 'Value' => 'Value', 'CACHE' => '0'),
            array('message' => "Owner's \"total\" & <label> xxx\nCafé \\ &lt; </script>", 'equation' => "Math.pow(this.Value,2)\n / 2 /* 'quoted' \"text\" & </script> */", 'Value' => 'Value'),
        );
        $ids = array();
        foreach ($cases as $i => $map) {
            $map['cache'] = '0';
            $strict_html = $direct($map);
            $html = do_block('main_calculator', $map, 0)->evaluate();
            $normalise = function ($text) { return preg_replace('/calculate_sum_[a-z0-9_]+/', 'calculate_sum_FIXTURE', $text); };
            $check($normalise($strict_html) === $normalise($html), 'strict_direct_native_match_' . $i);
            $check(strpos($html, '<form ') === 0 && substr($html, -8) === "</form>\n", 'form_' . $i);
            $equation = str_replace('math.', 'Math.', strtolower($map['equation']));
            $check(strpos($html, 'data-equation="' . escape_html($equation) . '"') !== false, 'equation_' . $i);
            $check(strpos($html, 'data-message="' . escape_html($map['message']) . '"') !== false, 'message_' . $i);
            $check(strpos($html, 'value="Calculate"') !== false && strpos($html, 'check_form(this.form)') !== false, 'validation_button_' . $i);
            preg_match('/function calculate_sum_([a-z0-9_]+)\(elements, equation\)/', $html, $m);
            $check(isset($m[1]), 'function_' . $i);
            $ids[] = $m[1];
            $check(strpos($html, 'calculate_sum_' . $m[1] . "(this.form.elements, this.getAttribute('data-equation'))") !== false, 'onclick_function_' . $i);
            $fields = 0;
            foreach ($map as $key => $label) {
                $key = strtolower($key);
                if (in_array($key, array('message', 'equation', 'block', 'cache'))) continue;
                $fields++;
                $check(strpos($html, 'id="' . escape_html($key) . '" name="' . escape_html($key) . '"') !== false, 'field_' . $i . '_' . $key);
                $check(strpos($html, '<label class="field_title" for="' . escape_html($key) . '">' . escape_html($label) . '</label>') !== false, 'label_' . $i . '_' . $key);
            }
            $check(substr_count($html, 'type="text"') === $fields, 'field_count_' . $i);
            $check(strpos($html, 'id="cache"') === false && strpos($html, 'id="block"') === false, 'metadata_excluded_' . $i);
        }
        $check(count($ids) === count(array_unique($ids)), 'unique_function_identifiers');
        foreach (array(array(), array('equation' => '0'), array('message' => 'Result xxx'), array('message' => null, 'equation' => '0'), array('message' => 'Result xxx', 'equation' => null)) as $i => $map) {
            $map['cache'] = '0';
            $check($direct($map) === '', 'strict_incomplete_omitted_' . $i);
            $check(do_block('main_calculator', $map, 0)->evaluate() === '', 'incomplete_omitted_' . $i);
        }
        $pages = array(
            'w15_calculatr_product_1206' => "[title]W15 Calculatr product[/title]\n\nOwned audit fixture.\n\n[block cache=\"0\" message=\"W15 product xxx\" equation=\"this.Amount*this.Quantity\" Amount=\"Amount\" Quantity=\"Quantity\"]main_calculator[/block]\n",
            'w15_calculatr_power_1206' => "[title]W15 Calculatr power[/title]\n\nOwned audit fixture.\n\n[block cache=\"0\" message=\"W15 rounded power xxx\" equation=\"Math.pow(this.Value,2)/2\" Value=\"Value\"]main_calculator[/block]\n",
            'w15_calculatr_guard_1206' => "[title]W15 Calculatr guard[/title]\n\nIncomplete configurations below should render no calculator.\n\n[block cache=\"0\"]main_calculator[/block]\n\n[block cache=\"0\" equation=\"0\"]main_calculator[/block]\n\n[block cache=\"0\" message=\"Result xxx\"]main_calculator[/block]\n\nGuard fixture end.\n",
        );
        foreach ($pages as $name => $text) {
            $path = get_custom_file_base() . '/adminzone/pages/comcode_custom/EN/' . $name . '.txt';
            if (!is_file($path)) {
                file_put_contents($path, $text);
                chmod($path, 0640);
            }
            $check(file_get_contents($path) === $text, 'owned_fixture_' . $name);
            $html = comcode_to_tempcode($text, get_member(), true)->evaluate();
            $guard = strpos($name, '_guard_') !== false;
            $check(substr_count($html, 'class="buttons__calculate button_screen_item"') === ($guard ? 0 : 1), 'native_comcode_' . $name);
            $expected = $guard ? 'Guard fixture end.' : ($name === 'w15_calculatr_product_1206' ? 'W15 product xxx' : 'W15 rounded power xxx');
            $check(strpos($html, $expected) !== false, 'native_comcode_content_' . $name);
        }
        return array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'checks' => $checks, 'valid_block_cases' => count($cases), 'incomplete_block_cases' => 5, 'native_comcode_cases' => count($pages), 'fixture_pages' => array_keys($pages), 'scope' => 'Native do_block/cache=0 and Comcode/Tempcode rendering with real CMS JavaScript dependency and HTML escaping. Empty and null required configuration omitted. Generated JavaScript inspected only here; normal browser interactions recorded separately. No output-context security or guest/cross-role/cache/concurrency acceptance.');
    } finally {
        restore_error_handler();
        error_reporting($reporting);
    }
})();
