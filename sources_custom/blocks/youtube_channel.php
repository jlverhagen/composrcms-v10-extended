<?php

/**
 * Licensed under Creative Commons Public Domain license (CC0).  You are free to copy, use, distribute, and modify as you wish.
 */

/*EXTRA FUNCTIONS: json_decode*/

/**
 * Block class.
 */
class Block_youtube_channel
{
    /**
     * Find details of the block.
     *
     * @return ?array Map of block info (null: block is disabled).
     */
    public function info()
    {
        $info = array();
        $info['author'] = 'Jason Verhagen';
        $info['organisation'] = 'HolleywoodStudio.com';
        $info['hacked_by'] = null;
        $info['hack_version'] = null;
        $info['version'] = 13;
        $info['update_require_upgrade'] = true;
        $info['locked'] = false;
        $info['parameters'] = array('name', 'api_key', 'playlist_id', 'title', 'template_main', 'template_style', 'start_video', 'max_videos', 'max_videos_per_page', 'pagination_id', 'description_type', 'embed_allowed', 'show_player', 'player_load', 'thumbnail_load', 'thumbnail_layout', 'player_align', 'player_width', 'player_height', 'style', 'nothumbplayer', 'thumbnail', 'thumbnail_size', 'formorelead', 'formoretext', 'formoreurl');
        return $info;
    }

    public function install($upgrade_from = null, $upgrade_from_hack = null)
    {
        require_code('youtube_channel');
        $db = $GLOBALS['SITE_DB'];
        if (!$db->table_exists(Youtube_channel_feed::TABLE)) {
            $db->create_table(Youtube_channel_feed::TABLE, [
                'y_id' => '*ID_TEXT', 'y_type' => 'ID_TEXT', 'y_source' => 'SHORT_TEXT',
                'y_override' => 'LONG_TEXT', 'y_saved' => 'TIME', 'y_due' => 'TIME',
                'y_seen' => 'TIME', 'y_fail' => 'INTEGER', 'y_data' => 'LONG_TEXT',
            ]);
        }
    }

    public function uninstall()
    {
        $GLOBALS['SITE_DB']->drop_table_if_exists('youtube_feeds');
    }

    public function caching_environment()
    {
        // Cron owns metadata freshness. Never cache a pending or stale rendering.
        return null;
    }

    private function suffix($suffix)
    {
        return preg_match('/^[a-zA-Z0-9_-]+$/D', $suffix) ? '_' . $suffix : '';
    }

    // Only generate anchors for whole web addresses. All provider text stays escaped.
    private function description_html($text, $truncated)
    {
        $escape = static function ($value) {
            return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $pattern = <<<'REGEX'
~(?<![\pL\pN_.@/:-])(?:https?://)?(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}(?![\pL\pN_@-])(?::[0-9]{1,5})?(?:[/?#][^\s<>"'“”‘’]*)?~iu
REGEX;
        if (!preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
            return $escape($text);
        }
        $html = '';
        $cursor = 0;
        foreach ($matches[0] as [$match, $position]) {
            if ($truncated && $position + strlen($match) === strlen($text)) {
                break;
            }
            $label = rtrim($match, '.,!?:;]}');
            $excess = substr_count($label, ')') - substr_count($label, '(');
            while ($excess-- > 0 && str_ends_with($label, ')')) {
                $label = substr($label, 0, -1);
            }
            $explicit = preg_match('#^https?://#i', $label);
            // Media credits often include a bare filename alongside the attribution URL.
            if (!$explicit && preg_match('~^[^/?#]+\.(?:wav|flac|ogg|aac|aiff?|wma|mpg|mpeg|mov|avi|mkv|wmv|webm|jpg|jpeg|png|gif|webp|svg|pdf|txt|srt|vtt)$~iD', $label)) {
                continue;
            }
            $url = $explicit ? $label : 'https://' . $label;
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }
            $html .= $escape(substr($text, $cursor, $position - $cursor));
            $html .= '<a href="' . $escape($url) . '" rel="nofollow ugc noreferrer">' . $escape($label) . '</a>';
            $cursor = $position + strlen($label);
        }
        return $html . $escape(substr($text, $cursor));
    }

    public function run($map)
    {
        // Stock templates escape text and attributes at the point of output.
        // Retain Core's automatic parameter handling for custom template suffixes.
        if (empty($map['template_main']) && empty($map['template_style']) && function_exists('i_solemnly_declare')) {
            i_solemnly_declare(I_UNDERSTAND_XSS);
        }
        require_code('youtube_channel');
        require_lang('youtube_channel');
        $GLOBALS['DO_NOT_CACHE_THIS'] = true;
        $feed = Youtube_channel_feed::snapshot($map, time());
        $content = new Tempcode();
        $message = '';
        $title = $map['title'] ?? 'YouTube';
        $more = trim($map['formoreurl'] ?? '');
        if (!preg_match('#^https?://#i', $more) || !filter_var($more, FILTER_VALIDATE_URL)) {
            $more = '';
        }
        $start = max(1, min(50, intval($map['start_video'] ?? 1)));
        $limit = max(1, min(50, intval($map['max_videos'] ?? 25)));
        $videos = array_slice($feed['videos'] ?? [], $start - 1, $limit);
        // Page only the selected range. Keep unrelated blocks and page parameters intact.
        $per_page = intval($map['max_videos_per_page'] ?? 0);
        $per_page = $per_page > 0 ? min($limit, $per_page) : $limit;
        $pages = max(1, (int)ceil(count($videos) / $per_page));
        $page = 1;
        $previous = $next = $anchor = '';
        if ($pages > 1) {
            $identity = [$map['name'] ?? '', $map['playlist_id'] ?? '', $start, $limit, $per_page, $map['pagination_id'] ?? ''];
            $anchor = 'yt_' . substr(hash('sha256', serialize($identity)), 0, 12);
            $page = max(1, min($pages, get_param_integer($anchor, 1)));
            if ($page > 1) {
                $previous = get_self_url(true, false, [$anchor => strval($page - 1)]) . '#' . $anchor;
            }
            if ($page < $pages) {
                $next = get_self_url(true, false, [$anchor => strval($page + 1)]) . '#' . $anchor;
            }
        }
        $offset = ($page - 1) * $per_page;
        $videos = array_slice($videos, $offset, $per_page);
        if (!$videos) {
            $message = do_lang($feed === null ? 'YOUTUBE_PENDING' : ($feed === false ? 'YOUTUBE_UNAVAILABLE' : 'YOUTUBE_EMPTY'));
        } else {
            require_javascript('youtube_channel');
        }
        $style = $this->suffix($map['template_style'] ?? '');
        $layout = strval($map['style'] ?? '1');
        if ($style === '' && !in_array($layout, ['1', '2', '3', '4'], true)) {
            $layout = '1';
        }
        $align = strtolower($map['player_align'] ?? 'center');
        $width = max(200, min(3840, intval($map['player_width'] ?? 480)));
        $height = max(200, min(2160, intval($map['player_height'] ?? 270)));
        $thumb = max(0, min(7, intval($map['thumbnail'] ?? 0)));
        $sizes = ['small' => 0, 'medium' => 1, 'large' => 2, 'standard' => 6, 'max' => 7];
        $thumb = $sizes[$map['thumbnail_size'] ?? ''] ?? $thumb;
        $players = intval($map['show_player'] ?? 1);
        if ($players > 0 && in_array($map['player_load'] ?? '', ['click', 'auto'], true)) {
            $players = $limit;
        }
        $placement = $map['thumbnail_layout'] ?? 'default';
        $placed = in_array($placement, ['above', 'left'], true);
        $thumb_names = ['default', 'mqdefault', 'hqdefault', '1', '2', '3', 'sddefault', 'maxresdefault'];
        foreach ($videos as $i => $video) {
            $id = $video['id'];
            $watch = 'https://www.youtube.com/watch?v=' . $id;
            $show = ($offset + $i) < $players && $video['embed'];
            preg_match('/^.{0,250}/us', $video['description'], $excerpt);
            $short = $excerpt[0] ?? '';
            [$numeric, $duration] = Youtube_channel_feed::duration($video['duration']);
            if (!empty($video['live'])) {
                $numeric = $duration = do_lang('YOUTUBE_LIVE');
            }
            $brief = strtolower($map['description_type'] ?? '') === 'short';
            $params = [
                'DESCRIPTION_HTML' => $this->description_html($brief ? $short : $video['description'], $brief && $short !== $video['description']),
                'PLAYER_AUTO' => ($map['player_load'] ?? '') === 'auto' ? '1' : '0',
                'THUMB_AUTO' => ($map['thumbnail_load'] ?? '') === 'auto' ? '1' : '0',
                'THUMB_NAME' => $thumb_names[$thumb],
                'THUMB_PLACED' => $placed ? '1' : '0',
                'THUMB_LEFT' => $placement === 'left' ? '1' : '0',
                'CHANNEL_NAME' => $feed['name'], 'CHANNEL_TITLE' => $title, 'CHANNEL_URL' => $feed['url'],
                'VIDEO_ID' => $id, 'VIDEO_URL' => $watch, 'VIDEO_TITLE' => $video['title'],
                'MAX_VIDEOS' => strval(count($videos)), 'COUNT' => strval($i + 1),
                'DESCRIPTION' => $video['description'], 'DESCRIPTION_SHORT' => $short,
                'DESCRIPTION_SHORTENED' => ($short === $video['description']) ? '0' : '1',
                'DESCRIPTION_TYPE' => $brief ? 'short' : 'long',
                'DURATION_TEXT' => $duration, 'DURATION_NUMERIC' => $numeric, 'UPLOAD_DATE' => $video['date'],
                'VIEWS' => $video['views'], 'RATING_LIKES' => $video['likes'],
                'RATING_STARS' => '', 'RATING_LIKE_PERCENT' => '', 'RATING_NUM_RATES' => '',
                'RATING_DISLIKES' => '', 'RATING_NUMERIC' => '', 'FAVORITE_COUNT' => '',
                'STYLE' => $layout, 'SHOWPLAYER' => $show ? '1' : '0',
                'EMBEDPLAYER_ALLOWED' => $video['embed'], 'EMBED_ALLOWED' => strval($map['embed_allowed'] ?? '1'),
                'PLAYERALIGN' => in_array($align, ['left', 'right', 'center'], true) ? $align : 'center',
                'PLAYERWIDTH' => strval($width), 'PLAYERHEIGHT' => strval($height),
                'NOTHUMBPLAYER' => (!$show || ($map['nothumbplayer'] ?? ($placed ? '1' : '0')) === '1') ? '1' : '0',
                'THUMB_INDEX' => strval($thumb), 'VIDEO_PLAYER' => '', 'EMBEDVIDEO' => '',
                'FOR_MORE_LEAD' => $map['formorelead'] ?? '', 'FOR_MORE_TEXT' => $map['formoretext'] ?? '', 'FOR_MORE_URL' => $more,
            ];
            // Retain legacy slots without handing a custom template an eager media URL.
            foreach ([[120,90],[320,180],[480,360],[120,90],[120,90],[120,90],[640,480],[1280,720]] as $n => $size) {
                foreach (['THUMBNAIL' => '', 'THUMBWIDTH' => strval($size[0]), 'THUMBHEIGHT' => strval($size[1]), 'THUMBALT' => $video['title']] as $field => $value) {
                    $params[$field . '_' . $n] = $value;
                    if ($n === $thumb) {
                        $params[$field] = $value;
                    }
                }
            }
            $content->attach(do_template('BLOCK_YOUTUBE_CHANNEL_STYLE' . $style, $params));
        }
        return do_template('BLOCK_YOUTUBE_CHANNEL' . $this->suffix($map['template_main'] ?? ''), [
            'CHANNEL_ERROR' => $message, 'CHANNEL_TITLE' => $title, 'CHANNEL_NAME' => $feed['name'] ?? '',
            'CHANNEL_URL' => $feed['url'] ?? '', 'CONTENT' => $content,
            'PAGE_ANCHOR' => $anchor, 'PREVIOUS_URL' => $previous, 'NEXT_URL' => $next,
            'PAGE_LABEL' => $pages > 1 ? do_lang('YOUTUBE_PAGE', strval($page), strval($pages)) : '',
            'PREVIOUS_LABEL' => do_lang('YOUTUBE_PREVIOUS'), 'NEXT_LABEL' => do_lang('YOUTUBE_NEXT'),
        ]);
    }
}

/**
 * Find the cache signature for the block.
 *
 * @param  array                    The block parameters.
 * @return array                    The cache signature.
 */
function block_youtube_channel__cache_on($map)
{
    // Include every supplied display parameter and the effective credential.
    // Never return a block or site API key to the cache layer.
    $map['api_key'] = array_key_exists('api_key', $map) ? $map['api_key'] : get_option('youtube_channel_block_api_key');
    ksort($map);
    return array('youtube_channel_v2', hash('sha256', serialize($map)));
}
