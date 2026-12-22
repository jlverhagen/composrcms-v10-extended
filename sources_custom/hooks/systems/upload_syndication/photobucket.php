<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    image_syndication
 */

/**
 * Hook class.
 */
class Hook_upload_syndication_photobucket
{
    public $_api = null;
    public $_logged_in = false;

    public function get_label()
    {
        return 'Photobucket';
    }

    public function get_file_handling_types()
    {
        return CMS_UPLOAD_IMAGE | CMS_UPLOAD_VIDEO;
    }

    public function is_enabled()
    {
        // Core #94: no supported HTTPS transport has been verified.
        // Do not load credentials or advertise remote storage to quota checks.
        return false;
    }

    public function happens_always()
    {
        return false;
    }

    public function get_reference_precedence()
    {
        return UPLOAD_PRECEDENCE_HIGH;
    }

    public function is_authorised()
    {
        return false;
    }

    public function receive_authorisation()
    {
        // Existing authorization links can invoke this without is_enabled().
        require_lang('video_syndication_photobucket');
        warn_exit(do_lang_tempcode('PHOTOBUCKET_UNAVAILABLE'));
    }

    public function syndicate($url, $filepath, $filename, $title, $description)
    {
        // No remote copy was created. Never return a replacement URL.
        return null;
    }
}
