<?php
// @package wordpress_style_page_children

/**
 * Extract presentation data only. Never serialise markup or fetch an image.
 */
class WordPress_child_preview
{
    public static function extract($html)
    {
        $preview = ['EXCERPT' => '', 'THUMBNAIL' => ''];
        if ($html === '' || strlen($html) > 1048576 || !class_exists('DOMDocument') || !preg_match('//u', $html)) {
            return $preview;
        }

        $doc = new DOMDocument();
        $prefix = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
        if (!$doc->loadHTML($prefix . $html . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return $preview;
        }
        $body = $doc->getElementsByTagName('body')->item(0);
        if (!$body) {
            return $preview;
        }
        self::collect($body, $preview);
        $text = trim(preg_replace('/[\s\p{Z}]+/u', ' ', $preview['EXCERPT']));
        if (preg_match('/^(.{399}).{2}/us', $text, $match)) {
            $text = rtrim($match[1]) . '…';
        }
        $preview['EXCERPT'] = $text;
        return $preview;
    }

    private static function collect($node, &$preview)
    {
        if ($node instanceof DOMText) {
            $preview['EXCERPT'] .= $node->nodeValue;
            return;
        }
        if (!($node instanceof DOMElement)) {
            return;
        }

        $tag = strtolower($node->tagName);
        $roles = preg_split('/\s+/', strtolower($node->getAttribute('class') . ' ' . $node->getAttribute('id')));
        if (in_array($tag, ['h1','h2','h3','h4','h5','h6','figure','figcaption','script','style','template','noscript',
                            'form','button','nav','aside','footer','iframe','object','svg','audio','video'], true)
            || array_intersect($roles, ['staff_actions','comments_wrapper','comments','edited','screen_actions','quick_self_edit_link'])
            || $node->hasAttribute('hidden') || strtolower($node->getAttribute('aria-hidden')) === 'true') {
            return;
        }
        if ($tag === 'img' && $preview['THUMBNAIL'] === '') {
            $preview['THUMBNAIL'] = self::image($node->getAttribute('src'));
        }
        $break = in_array($tag, ['p','div','section','article','li','dd','dt','br','tr','td','th','blockquote','pre','hr'], true);
        if ($break) {
            $preview['EXCERPT'] .= ' ';
        }
        foreach ($node->childNodes as $child) {
            self::collect($child, $preview);
        }
        if ($break) {
            $preview['EXCERPT'] .= ' ';
        }
    }

    private static function image($src)
    {
        $base = rtrim(get_base_url(), '/');
        if (str_starts_with($src, $base . '/')) {
            $src = substr($src, strlen($base) + 1);
        } elseif (str_starts_with($src, '/')) {
            $prefix = rtrim((string)parse_url($base, PHP_URL_PATH), '/') . '/';
            if (!str_starts_with($src, $prefix)) {
                return '';
            }
            $src = substr($src, strlen($prefix));
        }
        // Only public static image folders. Keep attachment and dynamic delivery out of previews.
        if (strlen($src) > 512 || !preg_match('~^(uploads/website_specific|themes/[a-zA-Z0-9_-]+/images(?:_custom)?)/[a-zA-Z0-9_./-]+\.(?:png|jpe?g|gif|webp)$~iD', $src, $m)
            || str_contains($src, '..') || str_contains($src, '//')) {
            return '';
        }
        $root = get_file_base() . '/';
        $dir = realpath($root . $m[1]);
        $file = realpath($root . $src);
        if (!$dir || !$file || !str_starts_with($file, $dir . DIRECTORY_SEPARATOR) || !is_file($file)) {
            return '';
        }
        return $base . '/' . $src;
    }
}
