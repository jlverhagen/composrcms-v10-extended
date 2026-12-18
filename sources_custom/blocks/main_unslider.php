<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    unslider
 */

/**
 * Block class.
 */
class Block_main_unslider
{
    /**
     * Find details of the block.
     *
     * @return ?array Map of block info (null: block is disabled).
     */
    public function info()
    {
        $info = array();
        $info['author'] = 'Chris Graham';
        $info['organisation'] = 'ocProducts';
        $info['hacked_by'] = null;
        $info['hack_version'] = null;
        $info['version'] = 1;
        $info['locked'] = false;
        $info['parameters'] = array('pages', 'width', 'height', 'buttons', 'delay', 'speed', 'keypresses', 'slider_id', 'bgcolor');
        return $info;
    }

    /**
     * Find caching details for the block.
     *
     * @return ?array Map of cache details (cache_on and ttl) (null: block is disabled).
     */
    public function caching_environment()
    {
        // A null identifier also prevents quick_cache from caching a viewer's slide list.
        return array('cache_on' => 'null', 'ttl' => 0);
    }

    /**
     * Execute the block.
     *
     * @param  array $map A map of parameters.
     * @return Tempcode The result of execution.
     */
    public function run($map)
    {
        i_solemnly_declare(I_UNDERSTAND_SQL_INJECTION | I_UNDERSTAND_XSS | I_UNDERSTAND_PATH_INJECTION);

        require_code('site');
        require_lang('unslider');
        require_css('unslider');

        $pages = explode(',', isset($map['pages']) ? $map['pages'] : 'slide1,slide2,slide3,slide4,slide5,slide6');
        $width = $this->dimension($map['width'] ?? '');
        if ($width === '100%') {
            $width = '';
        }
        $height = $this->dimension($map['height'] ?? '');
        $buttons = ((isset($map['buttons']) ? $map['buttons'] : '1') == '1');
        $delay = strval(intval(isset($map['delay']) ? $map['delay'] : '3000'));
        if ($delay == '0') {
            $delay = '';
        }
        $speed = strval(intval(isset($map['speed']) ? $map['speed'] : '500'));
        $keypresses = ((isset($map['keypresses']) ? $map['keypresses'] : '0') == '1');
        $slider_id = isset($map['slider_id']) ? $map['slider_id'] : 'unslider';

        $bgcolor = $map['bgcolor'] ?? '';
        $colors = explode(',', $bgcolor);
        $slides = array();
        $bgcolors = array(); // Preserve the original map for existing theme overrides.
        $viewer = get_member();
        $zones = array();
        foreach ($pages as $i => $page) {
            $page = trim($page);
            if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $page)) {
                continue;
            }
            $name = '_unslider_' . $page;
            if (!array_key_exists($name, $zones)) {
                $zones[$name] = $this->slide_zone($name, $viewer);
            }
            if ($zones[$name] === null) {
                continue;
            }
            $color = trim((count($colors) === 1) ? $bgcolor : ($colors[$i] ?? ''));
            $color = preg_match('/^#?([a-fA-F0-9]{3,4}|[a-fA-F0-9]{6}|[a-fA-F0-9]{8})$/D', $color, $matches) ? $matches[1] : '';
            $slides[] = array('SLIDE_PAGE' => $page, 'SLIDE_ZONE' => $zones[$name], 'SLIDE_COLOR' => $color);
            $bgcolors[$page] = $color;
        }

        if (empty($slides)) {
            return new Tempcode();
        }

        return do_template('BLOCK_MAIN_UNSLIDER', array(
            '_GUID' => 'ae60f714ef84227c0cb958b65f7a253c',
            'PAGES' => array_column($slides, 'SLIDE_PAGE'),
            'SLIDES' => $slides,
            'WIDTH' => $width,
            'HEIGHT' => $height,
            'FLUID' => (substr($width, -1) == '%') || ($width == ''),
            'BUTTONS' => $buttons,
            'DELAY' => $delay,
            'SPEED' => $speed,
            'KEYPRESSES' => $keypresses,
            'SLIDER_ID' => $slider_id,
            'BGCOLORS' => $bgcolors,
        ));
    }

    /** Accept a single non-negative length or percentage. Empty means automatic sizing. */
    private function dimension($value)
    {
        $value = trim($value);
        if (!preg_match('/^(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)(px|%|em|rem|ch|ex|vw|vh|vmin|vmax|cm|mm|in|pt|pc)?$/iD', $value, $matches)) {
            return '';
        }
        return isset($matches[1]) ? $value : $value . 'px';
    }

    /** Resolve once per suffix. Only pass readable Comcode pages to LOAD_PAGE. */
    private function slide_zone($name, $viewer)
    {
        $zone = get_comcode_zone($name, false);
        if ($zone === null) {
            return null;
        }
        if (($zone === 'site') && (get_option('collapse_user_zones') === '1')) {
            $zone = '';
        }
        if (!has_zone_access($viewer, $zone) || !has_page_access($viewer, $name, $zone, true)) {
            return null;
        }

        $details = _request_page($name, $zone);
        if (!$details || !in_array($details[0], array('COMCODE', 'COMCODE_CUSTOM', 'COMCODE_CUSTOM_PURE'), true) || ($details[1] !== $zone)) {
            return null;
        }
        // A theme-specific page can have its own permissions and validation status.
        $resolved = $details[2];
        if (($resolved !== $name) && !has_page_access($viewer, $resolved, $zone, true)) {
            return null;
        }
        if (addon_installed('unvalidated') && !has_privilege($viewer, 'jump_to_unvalidated')) {
            $validated = $GLOBALS['SITE_DB']->query_select_value_if_there('comcode_pages', 'p_validated', array('the_zone' => $zone, 'the_page' => $resolved));
            if (($validated !== null) && ($validated == 0)) {
                return null;
            }
        }
        return $zone;
    }
}
