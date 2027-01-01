<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    community_billboard
 */

/**
 * Hook class.
 */
class Hook_symbol_COMMUNITY_BILLBOARD
{
    /**
     * Run function for symbol hooks. Searches for tasks to perform.
     *
     * @param  array $param Symbol parameters
     * @return string Result
     */
    public function run($param)
    {
        if (!addon_installed('community_billboard')) {
            return '';
        }

        if (!$GLOBALS['SITE_DB']->table_exists('community_billboard')) {
            return '';
        }

        require_css('community_billboard');

        require_code('community_billboard');
        // Never reuse unbounded rendered Tempcode across expiry, edits or viewer contexts.
        $GLOBALS['DO_NOT_CACHE_THIS'] = true;
        $fallback = get_option('system_community_billboard');
        if (mt_rand(0, 1) === 0 && $fallback !== '') {
            return $fallback;
        }
        $row = billboard_current(billboard_active_rows() ?? [], time());
        if ($row === null) {
            return $fallback;
        }
        return do_lang('_COMMUNITY_MESSAGE', get_translated_tempcode('community_billboard', $row, 'the_message'));
    }
}
