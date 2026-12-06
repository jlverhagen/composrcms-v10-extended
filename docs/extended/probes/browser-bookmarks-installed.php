<?php
/** Authenticated Commandr-only installed integration.
 * Includes the unchanged minimodule through its actual exit. A shutdown observer
 * checks its native output/headers, renders owned nodes with the real renderer,
 * saves metadata only and adapts the reply back to Commandr's XML envelope.
 * Does not store/export the actual site map or import any browser bookmarks.
 */
$w15_bookmark_debug = (int)($GLOBALS['W15_BOOKMARKS_DEBUG'] ?? 0);
$w15_bookmark_checks = array(
    'addon_registered' => addon_installed('browser_bookmarks'),
    'site_closed' => get_option('site_closed') === '1',
    'bantr_random_cron_paused' => get_value('last_insult_time') === '2147483647',
);
$_GET['debug'] = (string)$w15_bookmark_debug;
$w15_bookmark_path = dirname(get_custom_file_base()) . '/w15-browser-bookmarks-live-20261206/php' . PHP_MAJOR_VERSION . PHP_MINOR_VERSION . '-' . ($w15_bookmark_debug ? 'debug' : 'normal') . '.json';
ob_start();
register_shutdown_function(function () use ($w15_bookmark_debug, $w15_bookmark_checks, $w15_bookmark_path) {
    $html = ob_get_clean();
    $result = array('php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'mode' => $w15_bookmark_debug ? 'debug' : 'normal', 'checks' => $w15_bookmark_checks);
    try {
        $headers = headers_list();
        $disposition = array_values(array_filter($headers, function ($h) { return stripos($h, 'Content-Disposition:') === 0; }));
        $types = array_values(array_filter($headers, function ($h) { return stripos($h, 'Content-Type:') === 0; }));
        $result['checks']['native_attachment_mode'] = $w15_bookmark_debug ? $disposition === array() : in_array('Content-Disposition: attachment; filename="bookmarks.html"', $disposition, true);
        if (!$w15_bookmark_debug) {
            $result['checks']['native_html_content_type'] = count(array_filter($types, function ($h) { return stripos($h, 'text/html') !== false; })) === 1;
        }
        $result['checks']['native_netscape_doctype'] = strpos($html, '<!DOCTYPE NETSCAPE-Bookmark-file-1>') === 0;
        $result['checks']['native_utf8_metadata'] = strpos($html, 'CONTENT="text/html; charset=utf-8"') !== false;
        $result['checks']['native_site_name_escaped'] = strpos($html, '<H3>' . escape_html(get_site_name()) . '</H3>') !== false;
        $result['links'] = substr_count($html, '<DT><A HREF=');
        $result['folders'] = substr_count($html, '<DT><H3>');
        $result['bytes'] = strlen($html);
        $result['checks']['actual_sitemap_has_links'] = $result['links'] > 0;
        $result['checks']['actual_sitemap_has_folders'] = $result['folders'] > 0;
        ob_start();
        bookmarks_process_node(array('title' => make_string_tempcode('Audit <Folder> & "café"'), 'page_link' => null, 'url' => 'https://example.invalid/?a=1&b="x"', 'children' => array(array('title' => make_string_tempcode('Child & <safe>'), 'page_link' => 'site:booking', 'url' => null))));
        $owned = ob_get_clean();
        $result['checks']['owned_title_escaped'] = strpos($owned, 'Audit &lt;Folder&gt; &amp; &quot;café&quot;') !== false;
        $result['checks']['owned_url_escaped'] = strpos($owned, 'https://example.invalid/?a=1&amp;b=&quot;x&quot;') !== false;
        $result['checks']['owned_child_native_page_link'] = strpos($owned, 'Child &amp; &lt;safe&gt;') !== false && strpos($owned, 'booking') !== false;
        $result['checks']['owned_parent_link_and_folder'] = substr_count($owned, 'Audit &lt;Folder&gt; &amp; &quot;café&quot;') === 2;
        $result['checks']['owned_recursive_shape'] = substr_count($owned, '<DT><A HREF=') === 2 && substr_count($owned, '</DL><p>') === 1;
        $result['scope'] = 'Actual installed minimodule, native permission-filtered sitemap and PHP headers through real exit; owned native Tempcode/URL/renderer nodes. Native headers observed in-process before adapting response, not raw attachment delivery or browser import acceptance.';
    } catch (Throwable $e) {
        $result['error'] = get_class($e) . ': ' . $e->getMessage();
    }
    file_put_contents($w15_bookmark_path, json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    chmod($w15_bookmark_path, 0600);
    header_remove('Content-Disposition');
    header('Content-Type: text/xml; charset=utf-8');
    $json = htmlspecialchars(json_encode($result, JSON_THROW_ON_ERROR), ENT_QUOTES | ENT_XML1, 'UTF-8');
    echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Browser Bookmarks installed probe</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>' . $json . '</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';
});
require get_file_base() . '/adminzone/pages/minimodules_custom/admin_generate_bookmarks.php';
