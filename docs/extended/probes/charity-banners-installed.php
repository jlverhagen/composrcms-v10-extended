<?php
/** Native installed block/banner/MySQL/Tempcode/GD integration. Local images
 * and owned banner types only; no clicks, external providers or security probes.
 */
return (function () {
    require_code('blocks/main_buttons'); require_code('banners3'); require_code('points');
    $checks = array();
    $check = function ($ok, $name) use (&$checks) {
        $checks[$name] = (bool)$ok;
        if (!$ok) throw new RuntimeException('Charity Banners installed probe: ' . $name);
    };
    $check(addon_installed('charity_banners') && addon_installed('banners') && get_forum_type() === 'cns', 'dependencies_registered');
    $check(get_option('site_closed') === '1', 'site_closed');
    $check(get_value('last_insult_time') === '2147483647', 'bantr_cron_paused');
    $dir = dirname(get_custom_file_base()) . '/w15-charity-banners-live-20261206';
    $prior = json_decode(file_get_contents($dir . '/preinstall.json'), true, 512, JSON_THROW_ON_ERROR);
    $config = function ($names) {
        $rows = array();
        foreach ($GLOBALS['SITE_DB']->query_select('banners', array('*'), null, 'ORDER BY name') as $row) {
            if (!in_array($row['name'], $names)) continue;
            foreach (array('views_from', 'views_to', 'hits_from', 'hits_to') as $key) unset($row[$key]);
            $rows[] = $row;
        }
        return hash('sha256', json_encode($rows));
    };
    $check($config($prior['names']) === $prior['config_sha256'], 'preexisting_banner_configuration_preserved');
    $points = function () {
        $rows = array();
        foreach ($GLOBALS['FORUM_DB']->query_select('f_members', array('id'), null, 'ORDER BY id') as $r) {
            unset($GLOBALS['POINT_INFO_CACHE'][$r['id']]); $p = point_info($r['id']);
            $rows[$r['id']] = array((int)($p['points_used'] ?? 0), (int)($p['points_gained_given'] ?? 0));
        }
        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    };
    $points_before = $points();
    $charges = (int)$GLOBALS['SITE_DB']->query_select_value('chargelog', 'COUNT(*)');
    $gifts = (int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)');
    $reporting = error_reporting(E_ALL);
    set_error_handler(function ($n, $s, $f, $l) {
        if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
        return false;
    });
    try {
        $block = new Block_main_buttons();
        $type = $GLOBALS['SITE_DB']->query_select('banner_types', array('*'), array('id' => 'buttons'))[0];
        $check($type['t_image_width'] === 120 && $type['t_image_height'] === 60, 'native_installed_buttons_type');
        $seeds = $GLOBALS['SITE_DB']->query_select('banners', array('name', 'img_url', 'validated'), array('b_type' => 'buttons'), 'ORDER BY name');
        $check(count($seeds) === 17, 'seventeen_native_installer_seeds');
        $missing_images = array();
        foreach ($seeds as $row) {
            if (!is_file(get_custom_file_base() . '/' . $row['img_url'])) $missing_images[] = $row['img_url'];
        }
        $check($missing_images === array('data_custom/images/causes/gnu.gif') && is_file(get_custom_file_base() . '/data_custom/images/causes/GNU.gif'), 'known_gnu_case_mismatch_only');
        $seed_hash = $config(array_column($seeds, 'name'));
        $block->install();
        $check($config(array_column($seeds, 'name')) === $seed_hash && (int)$GLOBALS['SITE_DB']->query_select_value('banners', 'COUNT(*)', array('b_type' => 'buttons')) === 17, 'native_reinstall_idempotent');
        $state_path = $dir . '/state.json';
        $state = is_file($state_path) ? json_decode(file_get_contents($state_path), true, 512, JSON_THROW_ON_ERROR) : array('owned' => false);
        $types = array(0 => 'w15_charity_empty', 1 => 'w15_charity_one', 3 => 'w15_charity_three');
        if (!$state['owned']) {
            foreach ($types as $count => $id) {
                $check((int)$GLOBALS['SITE_DB']->query_select_value('banner_types', 'COUNT(*)', array('id' => $id)) === 0, 'unique_owned_type_' . $count);
                $GLOBALS['SITE_DB']->query_insert('banner_types', array('id' => $id, 't_is_textual' => 0, 't_image_width' => 120, 't_image_height' => 60, 't_max_file_size' => 70, 't_comcode_inline' => 0));
            }
            foreach (array(1 => array('w15_charity_one', 'composr.gif'), 2 => array('w15_charity_three', 'composr.gif'), 3 => array('w15_charity_three', 'firefox.gif'), 4 => array('w15_charity_three', 'w3c-css.gif')) as $i => $data) {
                $check((int)$GLOBALS['SITE_DB']->query_select_value('banners', 'COUNT(*)', array('name' => 'w15_charity_' . $i)) === 0, 'unique_owned_banner_' . $i);
                add_banner_quiet('w15_charity_' . $i, 'data_custom/images/causes/' . $data[1], 'W15 charity ' . $i, 'W15 charity ' . $i, 0, get_base_url() . '/', 3, '', 0, null, 7, 1, $data[0]);
            }
            $state['owned'] = true; file_put_contents($state_path, json_encode($state)); chmod($state_path, 0600);
        } else {
            foreach ($types as $count => $id) $check((int)$GLOBALS['SITE_DB']->query_select_value('banners', 'COUNT(*)', array('b_type' => $id)) === $count, 'retained_owned_type_' . $count);
            foreach (range(1, 4) as $i) $check($GLOBALS['SITE_DB']->query_select_value('banners', 'submitter', array('name' => 'w15_charity_' . $i)) === 7, 'retained_owned_banner_' . $i);
        }
        $case_count = 0;
        foreach ($types as $count => $id) foreach (array('', 'side') as $extra) foreach (array(null, 0, 1, 2, 10) as $max) {
            $map = array('param' => $id, 'extra' => $extra, 'title' => 'café & <title>', 'height' => '180px', 'cache' => '0');
            if ($max !== null) $map['max'] = strval($max);
            $html = do_block('main_buttons', $map, 0)->evaluate();
            $n = $case_count++;
            $check(substr_count($html, '<div class="banner_wrap">') === min($count, $max ?? 100), 'native_banner_count_' . $n);
            $check(strpos($html, 'café &amp; &lt;title&gt;') !== false, 'escaped_title_' . $n);
            $check((strpos($html, 'class="banner_side"') !== false) === ($extra === 'side'), 'native_layout_' . $n);
            $check(strpos($html, 'height: 180px!important;') !== false, 'height_' . $n);
        }
        $html = do_block('main_buttons', array('param' => $types[0], 'cache' => '0'), 0)->evaluate();
        $check(strpos($html, 'I support') !== false && strpos($html, 'height:') === false && strpos($html, 'banner_wrap') === false, 'default_title_height_empty_type');
        $case_count++;
        $gif_count = 0;
        foreach (glob(get_custom_file_base() . '/data_custom/images/causes/*.gif') as $path) {
            $bytes = file_get_contents($path); $meta = getimagesizefromstring($bytes); $image = imagecreatefromstring($bytes);
            $check($meta !== false && $meta[2] === IMAGETYPE_GIF && $image instanceof GdImage && imagesx($image) === $meta[0] && imagesy($image) === $meta[1], 'native_gif_' . basename($path));
            $gif_count++; unset($image);
        }
        $check($gif_count === 17, 'seventeen_gif_decodes');
        $pages = array();
        foreach (array('main' => '', 'side' => 'side') as $name => $extra) {
            $text = sprintf("[title]W15 Charity Banners %s[/title]\n\nOwned local-image audit fixture.\n\n[block param=\"w15_charity_three\" extra=\"%s\" max=\"3\" title=\"W15 local causes\" height=\"180px\" cache=\"0\"]main_buttons[/block]\n", $name, $extra);
            $path = get_custom_file_base() . '/adminzone/pages/comcode_custom/EN/w15_charity_' . $name . '_1206.txt';
            if (!is_file($path)) { file_put_contents($path, $text); chmod($path, 0640); }
            $check(file_get_contents($path) === $text, 'owned_page_' . $name);
            $out = comcode_to_tempcode($text, get_member(), true)->evaluate();
            $check(substr_count($out, '<div class="banner_wrap">') === 3, 'native_comcode_page_' . $name);
            $pages[] = 'w15_charity_' . $name . '_1206';
        }
        $check($points() === $points_before, 'all_member_point_fields_unchanged');
        $check((int)$GLOBALS['SITE_DB']->query_select_value('chargelog', 'COUNT(*)') === $charges && (int)$GLOBALS['SITE_DB']->query_select_value('gifts', 'COUNT(*)') === $gifts, 'no_charge_or_award_rows');
        $check($config($prior['names']) === $prior['config_sha256'], 'preexisting_banner_configuration_still_preserved');
        return array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'checks' => $checks, 'block_cases' => $case_count, 'gif_decodes' => $gif_count, 'seed_banners' => count($seeds), 'known_missing_seed_images' => $missing_images, 'pages' => $pages, 'scope' => 'Native installed block/database/banner/Tempcode/Comcode/GD with owned local fixtures and idempotent seeded installer. No clicks/points/external destination visits, actual cache-hit/security/provider/uninstall/restore acceptance. Existing GNU asset-case mismatch and height-encoding issue123 remain.' );
    } finally { restore_error_handler(); error_reporting($reporting); }
})();
