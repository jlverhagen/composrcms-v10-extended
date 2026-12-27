<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    static_export
 */

/**
 * Parse suggestions for review only. Never use the result as an access grant or file list.
 * No filesystem, content, URL or permission lookups occur here.
 *
 * @param string $pages Comma-separated zone:page names
 * @param string $assets Comma-separated theme image names
 * @return array All candidates, or a single error and an empty selection
 */
function static_export_review_selection($pages, $assets)
{
    $empty = array('pages' => array(), 'assets' => array(), 'error' => '');
    $plan = $empty;
    foreach (array('pages' => $pages, 'assets' => $assets) as $group => $input) {
        if ($input === '') {
            continue;
        }
        if ((strlen($input) > 1024) || (substr_count($input, ',') >= 20)) {
            $empty['error'] = 'Use at most 20 entries and 1024 bytes per list.';
            return $empty;
        }
        $seen = array();
        foreach (explode(',', $input) as $raw) {
            $name = trim($raw, ' ');
            if ($group === 'pages') {
                $valid = preg_match('#\A(?:[a-z][a-z0-9_-]*)?:[a-z][a-z0-9_-]*\z#D', $name)
                    && !in_array(explode(':', $name)[0], array('adminzone', 'cms'), true)
                    && !in_array(explode(':', $name)[1], array('static_export', 'login', 'logout', 'join'), true);
            } else {
                $valid = preg_match('#\Athemes/[a-zA-Z0-9_-]+/images(?:_custom)?/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\.(?:png|gif|jpe?g|webp)\z#D', $name);
            }
            if (!$valid || (strlen($name) > 160) || isset($seen[strtolower($name)])) {
                $empty['error'] = 'Review stopped. Check both lists for unsupported names, duplicates or entries over 160 bytes.';
                return $empty;
            }
            $seen[strtolower($name)] = true;
            $plan[$group][] = $name;
        }
    }
    return $plan;
}

/** Refuse the entire request on any unsupported or unverifiable input. */
function static_export_check($ok)
{
    if (!$ok) {
        throw new \RuntimeException('Static export unavailable');
    }
}

/** Snapshot one bounded regular file from the local installation, never a submitted absolute path. */
function static_export_read($relative, $limit)
{
    $base = realpath(get_file_base());
    static_export_check(($base !== false) && ($base === realpath(get_custom_file_base())));
    $path = $base;
    clearstatcache(true);
    foreach (explode('/', $relative) as $part) {
        static_export_check(preg_match('#\A[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9]+)?\z#D', $part));
        $path .= DIRECTORY_SEPARATOR . $part;
        static_export_check(!is_link($path) && (realpath($path) === $path));
    }
    $before = @lstat($path);
    static_export_check($before && (($before['mode'] & 0170000) === 0100000) && ($before['nlink'] === 1)
        && ($before['size'] > 0) && ($before['size'] <= $limit));
    $handle = @fopen($path, 'rb');
    static_export_check($handle !== false);
    try {
        $stat = fstat($handle);
        static_export_check($stat && ($stat['dev'] === $before['dev']) && ($stat['ino'] === $before['ino']));
        $data = stream_get_contents($handle, $limit + 1);
        clearstatcache(true);
        static_export_check(is_string($data) && (strlen($data) === $before['size']) && (realpath($path) === $path));
        $after = @lstat($path);
        foreach (array('ino', 'dev', 'size', 'mtime', 'ctime', 'nlink') as $key) {
            static_export_check($after && ($before[$key] === $after[$key]));
        }
        return $data;
    } finally {
        fclose($handle);
    }
}

/** Resolve only the exact public HTML fragment. Never render a module under the operator's identity. */
function static_export_guest_page($name, $lang)
{
    list($zone, $page) = explode(':', $name);
    $guest = $GLOBALS['FORUM_DRIVER']->get_guest_id();
    $zone_rows = $GLOBALS['SITE_DB']->query_select('zones', array('zone_require_session'), array('zone_name' => $zone), '', 2);
    static_export_check((count($zone_rows) === 1) && ($zone_rows[0]['zone_require_session'] === 0)
        && has_zone_access($guest, $zone) && has_page_access($guest, $page, $zone, true)
        && empty($GLOBALS['PAGE_ACCESS_CACHE_MATCH_KEYS'][$guest][$name]));
    $details = __request_page($page, $zone, null, $lang);
    static_export_check(is_array($details) && in_array($details[0], array('HTML', 'HTML_CUSTOM'), true));
    $path = (($zone === '') ? '' : $zone . '/') . 'pages/' . strtolower($details[0]) . '/' . $lang . '/' . $page . '.htm';
    static_export_check($details === array($details[0], $zone, $page, $lang, $path));
    return array($path, static_export_read($path, 65536));
}

/** Reconstruct a small passive HTML vocabulary. Never interpolate unparsed tags or attributes. */
function static_export_fragment($raw, $pages, $assets, &$used)
{
    static_export_check(preg_match('//u', $raw) && !preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f{}]/', $raw));
    static_export_check(substr_count($raw, '<') <= 1024);
    $chunks = explode('<', $raw);
    $html = '';
    $stack = array();
    foreach ($chunks as $i => $chunk) {
        if ($i !== 0) {
            static_export_check(strpos($chunk, '>') !== false);
            list($tag, $chunk) = explode('>', $chunk, 2);
            if (preg_match('#\A(/?)(p|h[1-6]|ul|ol|li|strong|em|b|i|blockquote|pre|code|div|span)\z#D', $tag, $match)) {
                if ($match[1] === '') {
                    $stack[] = $match[2];
                } else {
                    static_export_check(array_pop($stack) === $match[2]);
                }
                $html .= '<' . $tag . '>';
            } elseif (in_array($tag, array('br', 'br /', 'hr', 'hr /'), true)) {
                $html .= '<' . substr($tag, 0, 2) . '>';
            } elseif (preg_match('#\Aimg src="/([^"]+)" alt="([^"<>]*)"(?: /)?\z#D', $tag, $match)) {
                static_export_check(isset($assets[$match[1]]));
                $used[$match[1]] = true;
                $html .= '<img src="' . $assets[$match[1]] . '" alt="' . htmlspecialchars(html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8') . '">';
            } elseif (preg_match('#\Aa href="/([^"]+)"\z#D', $tag, $match)) {
                static_export_check(isset($pages[$match[1]]) && !in_array('a', $stack, true));
                $stack[] = 'a';
                $html .= '<a href="' . $pages[$match[1]] . '">';
            } elseif ($tag === '/a') {
                static_export_check(array_pop($stack) === 'a');
                $html .= '</a>';
            } else {
                static_export_check(false);
            }
            static_export_check(count($stack) <= 32);
        }
        $html .= htmlspecialchars(html_entity_decode($chunk, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');
    }
    static_export_check(empty($stack));
    return $html;
}

/** Decode and re-encode a bounded still image, stripping metadata and trailing bytes. */
function static_export_raster($raw, $ext)
{
    $types = array('png' => IMAGETYPE_PNG, 'jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'gif' => IMAGETYPE_GIF, 'webp' => IMAGETYPE_WEBP);
    $info = @getimagesizefromstring($raw);
    static_export_check($info && ($info[2] === $types[$ext]) && ($info[0] > 0) && ($info[1] > 0)
        && ($info[0] <= 2048) && ($info[1] <= 2048) && ($info[0] * $info[1] <= 1048576)
        && function_exists('imagecreatefromstring') && function_exists('imagepng'));
    $image = @imagecreatefromstring($raw);
    static_export_check($image !== false);
    imagesavealpha($image, true);
    ob_start();
    try {
        static_export_check(imagepng($image));
        $bytes = ob_get_contents();
        static_export_check(is_string($bytes) && (strlen($bytes) <= 1048576) && (substr($bytes, -8) === "IEND\xaeB\x60\x82"));
        return $bytes;
    } finally {
        ob_end_clean();
    }
}

/** Build immutable in-memory bytes for a fresh review or a confirmation recheck. */
function static_export_snapshot($selection)
{
    static_export_check(($selection['error'] === '') && !empty($selection['pages'])
        && ($GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) && (get_option('site_closed') === '0')
        && (get_option('collapse_user_zones') === '0') && !in_safe_mode() && !get_param_integer('keep_theme_test', 0)
        && !find_all_hooks('systems', 'site_html_pages'));
    $lang = get_site_default_lang();
    static_export_check(preg_match('#\A[A-Za-z][A-Za-z0-9_-]{0,15}\z#D', $lang));
    $pages = $assets = $used = $files = $manifest = array();
    $total = 0;
    foreach ($selection['pages'] as $index => $name) {
        $url = ltrim(str_replace(':', '/', $name), '/') . '.htm';
        $pages[$url] = 'page-' . strval($index + 1) . '.htm';
    }
    foreach ($selection['assets'] as $index => $asset) {
        $assets[$asset] = 'image-' . strval($index + 1) . '.png';
    }
    foreach ($selection['pages'] as $index => $name) {
        list($path, $raw) = static_export_guest_page($name, $lang);
        $file = 'page-' . strval($index + 1) . '.htm';
        $body = static_export_fragment($raw, $pages, $assets, $used);
        $files[$file] = '<!doctype html><html lang="' . strtolower(str_replace('_', '-', $lang)) . '"><head><meta charset="utf-8">'
            . '<meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; img-src &#39;self&#39;; base-uri &#39;none&#39;; form-action &#39;none&#39;">'
            . '<title>' . $name . '</title></head><body>' . $body . '</body></html>';
        $manifest[$file] = array($name, $path, hash('sha256', $raw));
        $total += strlen($files[$file]);
        static_export_check($total <= 4194304);
    }
    foreach ($assets as $asset => $file) {
        static_export_check(isset($used[$asset]));
        $raw = static_export_read($asset, 1048576);
        $files[$file] = static_export_raster($raw, pathinfo($asset, PATHINFO_EXTENSION));
        $manifest[$file] = array($asset, $asset, hash('sha256', $raw));
        $total += strlen($files[$file]);
        static_export_check($total <= 4194304);
    }
    foreach ($files as $file => $bytes) {
        $manifest[$file][] = strlen($bytes);
        $manifest[$file][] = hash('sha256', $bytes);
    }
    return array('files' => $files, 'manifest' => $manifest);
}

/** Issue or consume a five-minute approval, bound to the exact output and this login.
 * Keep the random browser nonce separate from its server-only lookup key.
 * The normal expired-token sweep also removes abandoned approvals.
 */
function static_export_approval($manifest, $issued, $nonce = null)
{
    $now = time();
    $session = get_session_id();
    static_export_check(($session !== '') && isset($_COOKIE[get_session_cookie()]) && ($issued <= $now) && ($issued >= $now - 300));
    $issue = ($nonce === null);
    if ($issue) {
        $nonce = bin2hex(random_bytes(32));
    }
    static_export_check(preg_match('#\A[a-f0-9]{64}\z#D', $nonce));
    $key = hash('sha256', serialize(array('static-export-v1', $nonce, get_member(), $session, $issued, $manifest)));
    $record = array(
        'token' => 'se' . substr($key, 0, 28),
        'member_id' => get_member(),
        'session_id' => $session,
        'generation_time' => $issued,
        'ip_address' => get_ip_address(),
        'usage_tally' => 0,
    );
    if ($issue) {
        $GLOBALS['SITE_DB']->query_insert('post_tokens', $record);
    } else {
        // Atomic claim on both MyISAM and InnoDB. Never retry a partially sent download.
        $count = $GLOBALS['SITE_DB']->query_update('post_tokens', array('usage_tally' => 1), $record, '', 1, null, true);
        static_export_check($count === 1);
    }
    return $nonce;
}

/** Stage the complete archive in memory. Check every header and payload before output. */
function static_export_archive($files)
{
    require_code('tar');
    $fp = fopen('php://memory', 'w+b');
    static_export_check($fp !== false);
    try {
        $tar = array('myfile' => $fp, 'directory' => array(), 'end' => 0, 'full' => 'static-export.tar');
        foreach ($files as $name => $bytes) {
            static_export_check(preg_match('#\A(?:page-[1-9][0-9]?\.htm|image-[1-9][0-9]?\.png)\z#D', $name));
            tar_add_file($tar, $name, $bytes, 0644, 0);
        }
        static_export_check(!empty($files) && (fwrite($fp, str_repeat("\0", 1024)) === 1024) && rewind($fp));
        $archive = stream_get_contents($fp);
        static_export_check(is_string($archive));
        $offset = 0;
        foreach ($files as $name => $bytes) {
            $header = substr($archive, $offset, 512);
            static_export_check((strlen($header) === 512) && (rtrim(substr($header, 0, 100), "\0") === $name)
                && (substr($header, 156, 1) === "\0") && (substr($header, 345, 155) === str_repeat("\0", 155))
                && (octdec(trim(substr($header, 124, 12))) === strlen($bytes))
                && (octdec(trim(substr($header, 148, 8))) === tar_crc(substr_replace($header, '        ', 148, 8)))
                && (substr($archive, $offset + 512, strlen($bytes)) === $bytes));
            $offset += 512 + intval(ceil(strlen($bytes) / 512)) * 512;
        }
        static_export_check(substr($archive, $offset) === str_repeat("\0", 1024));
        return $archive;
    } finally {
        fclose($fp);
    }
}

/** Handle a CSRF-checked verification or confirmation. Neither request accepts a path or output name. */
function static_export_submit()
{
    require_code('csrf_filter');
    static_export_check(($_SERVER['REQUEST_METHOD'] === 'POST') && $GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())
        && csrf_filter_active() && !empty($_POST['csrf_token']) && empty($_FILES));
    check_csrf_token(post_param_string('csrf_token'));
    $action = post_param_string('static_action', '');
    static_export_check(in_array($action, array('verify', 'download'), true));
    $selection = static_export_review_selection(post_param_string('selected_pages', ''), post_param_string('selected_assets', ''));
    if ($action === 'download') {
        static_export_check(post_param_string('approve_static', '') === 'yes');
    }
    $snapshot = static_export_snapshot($selection);
    if ($action === 'verify') {
        $issued = time();
        return array('manifest' => $snapshot['manifest'], 'issued' => $issued, 'selection' => $selection,
            'nonce' => static_export_approval($snapshot['manifest'], $issued));
    }
    static_export_approval($snapshot['manifest'], post_param_integer('issued', 0), post_param_string('approval', ''));
    return static_export_archive($snapshot['files']);
}

/** Build form fields from validated candidates, never from request URLs. */
function static_export_fields($selection, $action)
{
    require_code('csrf_filter');
    $fields = array('csrf_token' => generate_csrf_token(), 'static_action' => $action,
        'selected_pages' => implode(',', $selection['pages']), 'selected_assets' => implode(',', $selection['assets']));
    foreach ($fields as $key => $value) {
        echo '<input type="hidden" name="' . $key . '" value="' . escape_html($value) . '" />';
    }
}
