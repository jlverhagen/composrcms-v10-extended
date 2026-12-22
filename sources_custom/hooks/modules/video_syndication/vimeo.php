<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    gallery_syndication
 */

/**
 * Hook class.
 */
class Hook_video_syndication_vimeo
{
    public $_vimeo_ob;
    public $_request_token = null;

    public function uninstall()
    {
    }

    // Keep URL recognition available to other providers even when inactive.
    public function get_service_title()
    {
        return 'Vimeo';
    }

    public function recognises_as_remote($url)
    {
        $is_embed = (preg_match('#^https?://vimeo\.com/(.*/)?(\d+)#', $url) != 0);
        if ($is_embed) {
            return true;
        }

        $is_other = (preg_match('#^https?://vimeo\.com/#', $url) != 0);
        if ($is_other) {
            return true;
        }

        return false;
    }

    public function is_active()
    {
        // Vimeo retired the Advanced API. Never load credentials or a client.
        return false;
    }

    public function get_remote_videos($local_id = null, $transcoding_id = null)
    {
        return array();
    }

    public function upload_video($video)
    {
        return null;
    }

    public function change_remote_video($video, $changes)
    {
        return false;
    }

    public function unbind_remote_video($video)
    {
        return false;
    }

    public function delete_remote_video($video)
    {
        return false;
    }

    public function leave_comment($video, $comment)
    {
        return false;
    }
}
