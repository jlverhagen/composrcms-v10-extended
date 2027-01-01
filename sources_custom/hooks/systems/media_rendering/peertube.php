<?php
/** @package extended_media_rendering */
class Hook_media_rendering_peertube
{
    public function get_type_label()
    {
        return 'PeerTube';
    }

    public function get_media_type()
    {
        return MEDIA_TYPE_VIDEO;
    }

    public function recognises_mime_type($mime_type)
    {
        return MEDIA_RECOG_PRECEDENCE_NONE;
    }

    public function handles_explicit_url()
    {
        return true;
    }

    public function recognises_url($url)
    {
        require_code('extended_peertube');
        // Claim video-shaped links even when disabled so discovery cannot probe oEmbed.
        if (extended_peertube_parse($url) !== null ||
            preg_match('~^(?:https?:)?//[^/?#]+/(?:videos/(?:watch|embed)/|w/[a-z0-9-]{22,}(?:[/?#%]|$))~i', $url)) {
            return MEDIA_RECOG_PRECEDENCE_HIGH;
        }
        return MEDIA_RECOG_PRECEDENCE_NONE;
    }

    public function get_video_thumbnail($src_url)
    {
        return null;
    }

    public function render($url, $url_safe, $attributes, $as_admin = false, $source_member = null)
    {
        require_code('extended_peertube');
        require_lang('extended_peertube');
        $video = extended_peertube_parse(is_object($url) ? $url->evaluate() : $url);
        if ($video === null) {
            return make_string_tempcode(escape_html(do_lang('PEERTUBE_UNAVAILABLE')));
        }

        // No generic template parameters, thumbnails, user player flags or remote metadata.
        $host = substr($video['origin'], 8);
        $base = get_base_url() . '/data_custom/extended_peertube';
        $link = '<a rel="noreferrer noopener" href="' . escape_html($video['watch']) . '">' .
            escape_html(do_lang('PEERTUBE_OPEN', $host)) . '</a>';
        if ((peek_media_mode() & MEDIA_LOWFI) !== 0) {
            return make_string_tempcode($link);
        }
        return make_string_tempcode(
            '<span class="extended-peertube" style="display:block;max-width:100%;overflow-wrap:anywhere" data-policy="' .
            escape_html($base . '.php') . '" data-title="' . escape_html(do_lang('PEERTUBE_TITLE', $host)) .
            '" data-error="' . escape_html(do_lang('PEERTUBE_UNAVAILABLE')) . '">' .
            '<button hidden type="button" style="max-width:100%;white-space:normal">' .
            escape_html(do_lang('PEERTUBE_LOAD', $host)) . '</button> ' . $link .
            '<span role="status"></span></span><script defer src="' . escape_html($base . '.js') . '"></script>'
        );
    }
}
