<?php
// Include from the private W15 FastCGI bootstrap, after CMS initialization.
if (PHP_SAPI !== 'fpm-fcgi' || ini_get('mysqli.default_socket') !== __DIR__ . '/db.sock' || get_option('site_closed') !== '1' || realpath(get_file_base()) !== __DIR__ . '/site') {
    exit('private fixture required');
}
function tail_check($ok, $label)
{
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
foreach (array('wordpress_style_page_children', 'world_regions', 'youtube_channel_integration_block') as $addon) {
    tail_check(addon_installed($addon), $addon);
}
require_code('blocks/main_comcode_page_children');
$block = new Block_main_comcode_page_children();
$html = $block->run(array('param' => 'w15parent', 'zone' => ''))->evaluate();
tail_check(substr_count($html, 'buttons__more') === 2, 'two previews');
tail_check(strpos($html, 'W15Alpha') !== false && strpos($html, 'W15Beta') !== false && strpos($html, 'W15Beta') < strpos($html, 'W15Alpha'), 'child order');
tail_check(strpos($html, 'w15alpha') !== false && strpos($html, 'w15beta') !== false, 'links');
tail_check(strpos($html, 'W15Hidden') === false && strpos($html, 'W15Other') === false, 'guest filtering');
tail_check(trim($block->run(array('param' => 'w15parent', 'zone' => ''))->evaluate()) === '', 'repeat guard');
require_code('locations');
require_code('locations/uk');
require_code('form_templates');
$list = create_region_selection_list(array('US_WI', 'GB'))->evaluate();
tail_check(strpos($list, 'Wisconsin') !== false && strpos($list, 'US_WI') !== false, 'region list');
tail_check(substr_count($list, 'selected="selected"') === 2, 'selection');
tail_check(count(get_region_structure_GB()) > 0, 'UK regions');
tail_check(symbol_tempcode('STATE_CODE_TO_NAME', array('WI'))->evaluate() === 'Wisconsin', 'state name');
tail_check(symbol_tempcode('STATE_NAME_TO_CODE', array('Wisconsin'))->evaluate() === 'WI', 'state code');
$_GET['keep_region'] = 'US_WI';
tail_check(get_region() === 'US_WI', 'explicit region');
$_GET['keep_region'] = '';
tail_check(get_region() === null, 'blank region');
unset($_GET['keep_region']);

// Intercept only this request's HTTPS reads. No provider credentials or traffic.
class W15VideoResponse
{
    public $context;
    private $data = '';
    public static $calls = array();

    public function stream_open($path, $mode, $options, &$opened_path)
    {
        $endpoint = basename(parse_url($path, PHP_URL_PATH));
        self::$calls[] = $endpoint;
        if ($endpoint === 'playlistItems') {
            $snippet = array('title' => 'W15Video', 'channelId' => 'UCfixture', 'channelTitle' => 'W15Channel', 'description' => 'W15Description', 'publishedAt' => '2025-01-02T12:00:00Z', 'resourceId' => array('videoId' => 'W15Video001'));
            $item = array('snippet' => $snippet, 'status' => array('privacyStatus' => 'public'));
            $this->data = json_encode(array('items' => array($item), 'pageInfo' => array('totalResults' => 1)));
        } elseif ($endpoint === 'videos') {
            $item = array('contentDetails' => array('duration' => 'PT2M3S'), 'statistics' => array('viewCount' => '10', 'favoriteCount' => '0', 'likeCount' => '8', 'dislikeCount' => '2'), 'status' => array('embeddable' => true));
            $this->data = json_encode(array('items' => array($item)));
        } else {
            return false;
        }
        return true;
    }

    public function stream_stat()
    {
        return array();
    }

    public function stream_read($count)
    {
        $chunk = substr($this->data, 0, $count);
        $this->data = substr($this->data, $count);
        return $chunk;
    }

    public function stream_eof()
    {
        return $this->data === '';
    }
}
require_code('blocks/youtube_channel');
require_lang('youtube_channel');
$youtube = new Block_youtube_channel();
if (!stream_wrapper_unregister('https')) {
    exit('FAIL fixture transport');
}
try {
    if (!stream_wrapper_register('https', 'W15VideoResponse')) {
        exit('FAIL fixture registration');
    }
    $video = $youtube->run(array('api_key' => 'fixture', 'playlist_id' => 'PLfixture', 'title' => 'W15Title'))->evaluate();
    tail_check(W15VideoResponse::$calls === array('playlistItems', 'videos'), 'playlist and metadata');
    tail_check(strpos($video, 'W15Title') !== false && strpos($video, 'W15Video001') !== false, 'rendered video');
    tail_check(strpos($video, 'technical difficulties') === false, 'success template');
    $error = $youtube->run(array('api_key' => '', 'playlist_id' => ''))->evaluate();
    tail_check(strpos($error, 'technical difficulties') !== false && strpos($error, 'API Key') === false, 'guest error');
} finally {
    stream_wrapper_restore('https');
}
