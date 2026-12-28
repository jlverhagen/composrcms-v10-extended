<?php
/**
 * @package thumbnail_editor
 */

// Keep the original delivery route. Never expose the stored path of a protected attachment.
class Hook_symbol_THUMBNAIL_EDITOR
{
    public function run($param)
    {
        if (count($param) < 3) {
            return '';
        }
        list($mode, $url, $thumb) = $param;
        $base = get_custom_base_url() . '/';
        $script = find_script('attachment') . '?id=';
        if (str_starts_with($url, $script)) {
            $query = substr($url, strlen($script));
            if (!preg_match('/^([1-9][0-9]{0,8})(?:&[a-zA-Z0-9_]+=[a-zA-Z0-9_%.-]*)*$/D', $query, $match) ||
                preg_match('/&(id|thumb)=/', $query) || (str_contains($query, '&forum_db=') && !is_forum_db($GLOBALS['SITE_DB']))) {
                return '';
            }
            $id = intval($match[1]);
            if ($mode === 'link') {
                return 'attachment_id=' . $match[1];
            }
            $target = $GLOBALS['SITE_DB']->query_select_value_if_there('attachments', 'a_thumb_url', array('id' => $id));
            if (!$target) {
                return '';
            }
            $target = rawurldecode($target);
            $thumb = $url . '&thumb=1&no_count=1';
        } else {
            $source = str_starts_with($url, $base) ? substr($url, strlen($base)) : $url;
            if (preg_match('/%(?!20)/', $source) || preg_match('/%(?:2f|5c|25)/i', $thumb)) {
                return '';
            }
            $target = rawurldecode(str_starts_with($thumb, $base) ? substr($thumb, strlen($base)) : $thumb);
            if (!(str_starts_with($source, 'uploads/filedump/') && str_starts_with($target, 'uploads/auto_thumbs/')) &&
                !(str_starts_with($source, 'uploads/attachments/') && str_starts_with($target, 'uploads/attachments_thumbs/'))) {
                return '';
            }
            if ($mode === 'link') {
                return 'file=' . rawurlencode(rawurldecode($source)) . '&thumb=' . rawurlencode($target);
            }
        }
        if (!preg_match('~^uploads/(?:attachments_thumbs|auto_thumbs)/[a-zA-Z0-9_][a-zA-Z0-9_ .!;-]*\.(?:png|jpe?g)$~iD', $target)) {
            return '';
        }
        $state = json_decode($GLOBALS['SITE_DB']->query_select_value_if_there('values_elective', 'the_value', array('the_name' => 'thumb217_' . hash('sha256', $target))) ?? '', true);
        $version = $state['version'] ?? '';
        if (isset($state['pending'])) {
            // A worker may have stopped immediately after rename. Inspect only this bounded target.
            $path = get_custom_file_base() . '/' . $target;
            if (realpath($path) === $path && is_file($path) && filesize($path) <= 12582912 && hash_file('sha256', $path) === $state['pending']) {
                $version = $state['pending'];
            }
        }
        return is_string($version) && preg_match('/^[a-f0-9]{64}$/D', $version) ? $thumb . (str_contains($thumb, '?') ? '&' : '?') . 'te_rev=' . $version : '';
    }
}
