<?php
/** Run after installation in a disposable CMS. Never load a remote URL. */
return (function () {
    $id = 'extended_media_rendering';
    if (!addon_installed($id)) {
        throw new RuntimeException('Missing Extended Media Rendering registration');
    }
    require_code('media_renderer');
    $hooks = find_all_hooks('systems', 'media_rendering');
    if (!isset($hooks['peertube']) || isset($hooks['video_cnn']) || !isset($hooks['video_websafe'])) {
        throw new RuntimeException('Unexpected media hook inventory');
    }
    // A retired explicit type should fall back to normal detection for a local MP4.
    $attributes = array('mime_type' => 'video/mp4');
    $normal = find_media_renderers('fixture.mp4', $attributes, false, get_member(), MEDIA_TYPE_VIDEO);
    $legacy = find_media_renderers('fixture.mp4', $attributes, false, get_member(), MEDIA_TYPE_VIDEO, 'video_cnn');
    if (!is_array($normal) || !in_array('video_websafe', $normal, true) || $legacy !== $normal) {
        throw new RuntimeException('Unexpected local media fallback');
    }
    return array('php' => PHP_VERSION, 'registered' => true, 'local_fallback' => true);
})();
