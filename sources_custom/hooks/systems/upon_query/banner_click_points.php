<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    banner_click_points
 */

/**
 * Hook class.
 */
class Hook_upon_query_banner_click_points
{
    public function run_post($ob, $query, $max, $start, $fail_ok, $get_insert_id, $ret)
    {
        // Legacy hook path retained for upgrades. SQL text cannot identify a qualifying click.
    }

    public function click_member()
    {
        if (!empty($GLOBALS['FORCE_INVISIBLE_GUEST'])) {
            load_user_stuff();
            if (method_exists($GLOBALS['FORUM_DRIVER'], 'forum_layer_initialise')) {
                $GLOBALS['FORUM_DRIVER']->forum_layer_initialise();
            }
            $GLOBALS['FORCE_INVISIBLE_GUEST'] = false;
            $GLOBALS['MEMBER_CACHED'] = null;
        }
        return get_member();
    }

    public function reward($banner, $member)
    {
        if (is_guest($member) || get_mass_import_mode() || !addon_installed('points')
            || $banner['name'] === '' || empty($banner['img_url']) || empty($banner['site_url'])
            || !empty($banner['b_direct_code']) || preg_match('/\.swf(?:[?#]|$)/i', $banner['img_url'])
            || (addon_installed('unvalidated') && empty($banner['validated']))
            || ($banner['the_type'] == BANNER_CAMPAIGN && ($banner['campaign_remaining'] <= 0
                || ($banner['expiry_date'] !== null && $banner['expiry_date'] <= time())))) {
            return;
        }

        require_code('comcode');
        require_code('permissions');
        require_code('points2');
        if (function_exists('points_award_once')) {
            points_award_locked($member, static function () use ($banner, $member) {
                return points_award_once('banner_rewards', $member, $banner['name'], 1, 'Clicking a banner');
            });
        }
    }
}
