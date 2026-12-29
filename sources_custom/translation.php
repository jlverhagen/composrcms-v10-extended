<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2018

 See text/EN/licence.txt for full licensing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    translation
 */

/**
 * Translate some text.
 * Powered by Google Translate.
 *
 * @param  string $text The text to translate
 * @param  integer $context A TRANS_TEXT_CONTEXT_* constant
 * @param  ?LANGUAGE_NAME $from Source language (null: autodetect)
 * @param  ?LANGUAGE_NAME $to Destination language (null: current user's language)
 * @return ?string Translated text (null: some kind of error)
 */
function translate_text($text, $context = 0, $from = null, $to = null)
{
    return translation_lookup($text, $context, $from, $to, false, $prompt);
}

// Ordinary PHP callers only read the cache. The symbol can additionally
// offer a review and process a submission for this exact rendered item.
function translation_lookup($text, $context, $from, $to, $interactive, &$prompt)
{
    $prompt = '';
    if ($text === '') {
        return '';
    }

    if (!is_string($text) || !in_array($context, array(TRANS_TEXT_CONTEXT_plain, TRANS_TEXT_CONTEXT_html_block, TRANS_TEXT_CONTEXT_html_inline), true)
        || strlen($text) > 16384 || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', $text) !== 0 || trim($text) === '') {
        return null;
    }

    if (get_option('google_translate_api_key') == '') {
        return null;
    }

    if ($to === null) {
        $to = user_lang();
    }

    foreach (array($to, $from) as $code) {
        if ($code !== null && (!is_string($code) || !preg_match('/^[a-zA-Z]{2,3}(?:[-_][a-zA-Z]{2,4})?$/D', $code))) {
            return null;
        }
    }
    if ($to === null || $to === $from) {
        return null;
    }

    // A cached translation needs no provider language-list lookup.
    $_to = str_replace('_', '-', strtolower($to));
    $_from = ($from === null) ? null : str_replace('_', '-', strtolower($from));
    if ($_from === $_to) {
        return null;
    }

    $cache_map = array(
        't_lang_from' => ($from === null) ? '' : $from,
        't_lang_to' => $to,
        't_text' => $text,
        't_context' => $context,
    );
    $text_result = translation_cached($cache_map, $key);

    $fresh = ($text_result === null);
    if ($fresh) {
        if (!$interactive || $key === null || !$GLOBALS['SITE_DB']->table_exists('translation_budget')) {
            return null;
        }
        $text_result = Translation_reader::request($cache_map, $prompt);
    }

    if (!is_string($text_result) || strlen($text_result) > 65536 || trim($text_result) === ''
        || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', $text_result) !== 0) {
        return null;
    }

    if (trim($text) === trim($text_result)) {
        $prompt = '';
        return null;
    }

    if ($fresh) {
        $prompt = '';
        // A concurrent request may have already populated the unique key.
        $GLOBALS['SITE_DB']->query_insert('translation_recent', array(
            'r_key' => $key, 'r_expires' => time() + 86400, 'r_result' => $text_result,
        ), false, true);
    }

    $ret = '';
    switch ($context) {
        case TRANS_TEXT_CONTEXT_plain:
            $ret = $text_result;
            break;

        case TRANS_TEXT_CONTEXT_html_block:
        case TRANS_TEXT_CONTEXT_html_inline:
            $tag = ($context == TRANS_TEXT_CONTEXT_html_block) ? 'div' : 'span';
            // Only the CMS supplies markup. Treat legacy cache rows like fresh data.
            $language = $_to . (($_from === null) ? '' : '-x-mtfrom-' . $_from);
            $label = html_entity_decode($text_result, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $ret = '<' . $tag . ' lang="' . escape_html($language) . '">' . escape_html($label) . '</' . $tag . '>';
            if ($context == TRANS_TEXT_CONTEXT_html_block) {
                $ret .= '
                <div>
                    <a href="https://translate.google.com/" target="_blank" rel="noopener noreferrer" title="Powered by Google Translate ' . escape_html(do_lang('LINK_NEW_WINDOW')) . '"><img src="' . escape_html(find_theme_image('google_translate')) . '" alt="Powered by Google Translate" /></a>
                </div>
                ';
            }
            break;
    }

    return $ret;
}

/**
 * Convert a standard language codename to a google code.
 *
 * @param  LANGUAGE_NAME $in The code to convert
 * @return string The converted code (null: none found)
 */
function _get_google_lang_code($in)
{
    $url = 'https://translation.googleapis.com/language/translate/v2/languages';
    $ret = str_replace('_', '-', strtolower($in));

    // Now check the language actually exists...

    require_code('files2');
    $args = array($url, null);
    if (!Translation_reader::reading_languages()) {
        // Standalone lookups are local only. Avoid caching a denied request.
        $path = get_custom_file_base() . '/safe_mode_temp/' . md5(serialize($args)) . '.bin';
        if (!is_file($path) || is_link($path) || filesize($path) > 524288) {
            return null;
        }
        $cached = cms_file_get_contents_safe($path);
    } else {
        // A failed metadata request must not disable translations for a day.
        $path = get_custom_file_base() . '/safe_mode_temp/' . md5(serialize($args)) . '.bin';
        if (is_link($path)) {
            return null;
        }
        clearstatcache(true, $path);
        if (is_file($path) && filesize($path) > 524288) {
            return null;
        }
        $ttl = (is_file($path) && filesize($path) <= 8) ? 1 : 1440;
        $cached = cache_and_carry('_google_translate_api_request', $args, $ttl);
    }
    if (!is_string($cached)) {
        return null;
    }
    $result = @unserialize($cached, array('allowed_classes' => false));

    if ($result === null) {
        return null;
    }
    if (!isset($result['data']['languages']) || !is_array($result['data']['languages'])) {
        return null;
    }

    foreach ($result['data']['languages'] as $lang) {
        if (is_array($lang) && isset($lang['language']) && is_string($lang['language']) && strtolower($lang['language']) === $ret) {
            return $ret;
        }
    }

    return null;
}


// Fixed UTC windows. The revision predicate makes each reservation a
// single conditional write on both MyISAM and InnoDB. Never refund errors.
function translation_reserve($bytes)
{
    $db = $GLOBALS['SITE_DB'];
    if (!$db->table_exists('translation_budget') || !is_int($bytes) || $bytes < 0 || $bytes > 16384) {
        return false;
    }
    require_code('crypt');
    $who = is_guest() ? 'session:' . get_session_id() : 'member:' . get_member();
    $actor = hash_hmac('sha256', 'translation-budget:' . $who, get_site_salt());
    for ($attempt = 0; $attempt < 3; ++$attempt) {
        $rows = $db->query_select('translation_budget', array('b_revision', 'b_data'), array('b_id' => 1), '', 1);
        if (!isset($rows[0])) {
            return false;
        }
        $revision = $rows[0]['b_revision'];
        $state = json_decode($rows[0]['b_data'], true, 5);
        $minute = intdiv(time(), 60);
        $day = intdiv($minute, 1440);
        if ($revision === 0 && $rows[0]['b_data'] === '{}') {
            $state = array('minute' => $minute, 'day' => $day, 'calls' => 0, 'bytes' => 0, 'actors' => array());
        }
        foreach (array('minute', 'day', 'calls', 'bytes') as $field) {
            if (!isset($state[$field]) || !is_int($state[$field]) || $state[$field] < 0) {
                return false;
            }
        }
        if (!isset($state['actors']) || !is_array($state['actors']) || $minute < $state['minute']
            || intdiv($state['minute'], 1440) !== $state['day']) {
            return false;
        }
        if ($state['minute'] !== $minute) {
            $state['minute'] = $minute;
            $state['actors'] = array();
        }
        if ($state['day'] !== $day) {
            $state['day'] = $day;
            $state['calls'] = $state['bytes'] = 0;
        }
        foreach ($state['actors'] as $count) {
            if (!is_int($count) || $count < 1 || $count > 5) {
                return false;
            }
        }
        $used = $state['actors'][$actor] ?? 0;
        if ($used >= 5 || array_sum($state['actors']) >= 30 || $state['calls'] >= 500 || $state['bytes'] + $bytes > 262144) {
            return false;
        }
        $state['actors'][$actor] = $used + 1;
        ++$state['calls'];
        $state['bytes'] += $bytes;
        if ($db->query_update('translation_budget', array('b_revision' => $revision + 1,
            'b_data' => json_encode($state, JSON_THROW_ON_ERROR)), array('b_id' => 1, 'b_revision' => $revision), '', 1, null, true) === 1) {
            return true;
        }
    }
    return false;
}

function translation_cached($map, &$key)
{
    $db = $GLOBALS['SITE_DB'];
    $key = null;
    if ($db->table_exists('translation_recent')) {
        require_code('crypt');
        $key = hash_hmac('sha256', serialize(array('translation-v1', $map)), get_site_salt());
        $rows = $db->query_select('translation_recent', array('r_result', 'r_expires'), array('r_key' => $key), '', 1);
        if (isset($rows[0])) {
            if ($rows[0]['r_expires'] > time()) {
                return $rows[0]['r_result'];
            }
            $db->query_delete('translation_recent', array('r_key' => $key, 'r_expires' => $rows[0]['r_expires']), '', 1);
        }
    }
    // SQL collations may ignore case, accents and trailing spaces. Refuse
    // ambiguous legacy rows and compare all selected bytes before display.
    $rows = $db->query_select('translation_cache', array('*'), $map, '', 2);
    if (count($rows) !== 1) {
        return null;
    }
    foreach ($map as $field => $value) {
        if ($rows[0][$field] !== $value) {
            return null;
        }
    }
    return $rows[0]['t_text_result'];
}

// Legacy metadata callback. Never accept an arbitrary destination or body.
function _google_translate_api_request($url, $request = null)
{
    if ($request !== null || $url !== 'https://translation.googleapis.com/language/translate/v2/languages') {
        return null;
    }
    $result = Translation_reader::languages();
    // Cache transient failures only for the short negative interval.
    if (!isset($result['data']['languages']) || !is_array($result['data']['languages']) || empty($result['data']['languages'])) {
        return null;
    }
    return $result;
}

final class Translation_reader
{
    private static $reading_languages = false;

    private static function enabled()
    {
        return get_option('translation_reader_requests', true) === '1'
            && trim(get_option('google_translate_api_key')) !== '' && function_exists('curl_init');
    }

    private static function signature($map, $plain, $token, $expires)
    {
        require_code('crypt');
        $selection = array('translation-221', get_member(), get_session_id(), get_zone_name(), get_page_name(),
            $map, $plain, $token, $expires);
        return hash_hmac('sha256', serialize($selection), get_site_salt());
    }

    // Reserve before any outbound request. Twelve rotating expiry-minute
    // buckets cover the ten-minute lifetime without retaining source text.
    private static function claim($expires, $signature)
    {
        $minute = intdiv((int)$expires, 60);
        $path = get_custom_file_base() . '/safe_mode_temp/translation-221-' . ($minute % 12) . '.bin';
        if (is_link($path) || (file_exists($path) && !is_file($path))) {
            return false;
        }
        $stream = @fopen($path, 'c+b');
        if (!$stream) {
            return false;
        }
        try {
            if (!flock($stream, LOCK_EX | LOCK_NB) || $expires < time() || fstat($stream)['nlink'] !== 1) {
                return false;
            }
            $header = fgets($stream, 32);
            if ($header !== false && !preg_match('/^[0-9]+\n$/D', $header)) {
                return false;
            }
            if ($header === false || (int)$header !== $minute) {
                if ($header !== false && ((int)$header + 1) * 60 > time()) {
                    return false;
                }
                $line = $minute . "\n";
                if (!rewind($stream) || !ftruncate($stream, 0) || fwrite($stream, $line) !== strlen($line)) {
                    return false;
                }
            } else {
                $used = stream_get_contents($stream, 65 * 1024);
                if ($used === false || strlen($used) >= 65 * 1024 || strlen($used) % 65 !== 0
                    || strpos($used, $signature . "\n") !== false) {
                    return false;
                }
            }
            return fseek($stream, 0, SEEK_END) === 0 && fwrite($stream, $signature . "\n") === 65
                && fflush($stream) && fsync($stream);
        } finally {
            fclose($stream);
        }
    }

    public static function request($map, &$prompt)
    {
        $from = $map['t_lang_from'] === '' ? null : str_replace('_', '-', strtolower($map['t_lang_from']));
        $to = str_replace('_', '-', strtolower($map['t_lang_to']));
        if (!self::enabled()) {
            return null;
        }
        require_code('csrf_filter');
        if (!csrf_filter_active()) {
            return null;
        }
        // No posted source, destination, HTML attributes or provider URL.
        $plain = $map['t_text'];
        if ($map['t_context'] !== TRANS_TEXT_CONTEXT_plain) {
            $plain = html_entity_decode(strip_tags($plain), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        if (trim($plain) === '' || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', $plain) !== 0) {
            return null;
        }
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        if ($method === 'GET') {
            $token = generate_csrf_token();
            $expires = strval(time() + 600);
            $choice = $expires . '.' . self::signature($map, $plain, $token, $expires);
            $prompt = '<details class="translation_review"><summary>' . escape_html(do_lang('translation_reader:TRANSLATION_REVIEW')) . '</summary>'
                . '<p>' . escape_html(do_lang('translation_reader:TRANSLATION_DISCLOSURE', $to)) . '</p>'
                . '<pre dir="auto" style="white-space:pre-wrap;overflow-wrap:anywhere">' . escape_html($plain) . '</pre>'
                . '<form method="post"><input type="hidden" name="csrf_token" value="' . escape_html($token) . '" />'
                . '<button type="submit" name="translation_request" value="' . escape_html($choice) . '">'
                . escape_html(do_lang('translation_reader:TRANSLATION_SEND')) . '</button></form></details>';
            return null;
        }
        $token = $_POST['csrf_token'] ?? null;
        $choice = $_POST['translation_request'] ?? null;
        if ($method !== 'POST' || !is_string($token) || $token === '' || !is_string($choice)
            || !preg_match('/^([0-9]{10})\.([0-9a-f]{64})$/D', $choice, $matches)
            || $matches[1] <= time() || $matches[1] > time() + 600
            || !hash_equals(self::signature($map, $plain, $token, $matches[1]), $matches[2])) {
            return null;
        }
        check_csrf_token($token);
        // Only one matching symbol may initiate work per submission.
        unset($_POST['translation_request']);
        $prompt = '<span role="status">' . escape_html(do_lang('translation_reader:TRANSLATION_UNAVAILABLE')) . '</span>';
        if (!self::claim($matches[1], $matches[2])) {
            return null;
        }
        self::$reading_languages = true;
        try {
            if (_get_google_lang_code($to) === null || ($from !== null && _get_google_lang_code($from) === null)) {
                return null;
            }
        } finally {
            self::$reading_languages = false;
        }
        $request = array('q' => $plain, 'target' => $to, 'format' => 'text');
        if ($from !== null) {
            $request['source'] = $from;
        }
        $result = self::send($request);
        return $result['data']['translations'][0]['translatedText'] ?? null;
    }

    public static function reading_languages()
    {
        return self::$reading_languages;
    }

    public static function languages()
    {
        return self::$reading_languages ? self::send(null) : null;
    }

    private static function send($request)
    {
        if (!self::enabled()) {
            return null;
        }
        $key = get_option('google_translate_api_key');
        if (!preg_match('/^[a-zA-Z0-9_-]{1,256}$/D', $key)) {
            return null;
        }
        $url = 'https://translation.googleapis.com/language/translate/v2';
        if (!translation_reserve($request === null ? 0 : strlen($request['q']))) {
            return null;
        }
        $handle = curl_init($url . (($request === null) ? '/languages' : ''));
        if ($handle === false) {
            return null;
        }
        $bytes = '';
        $options = array(
            CURLOPT_HTTPHEADER => array('X-Goog-Api-Key: ' . $key, 'Content-Type: application/json'),
            CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8,
            CURLOPT_WRITEFUNCTION => static function ($handle, $chunk) use (&$bytes) {
                if (strlen($bytes) + strlen($chunk) > 262144) {
                    return 0;
                }
                $bytes .= $chunk;
                return strlen($chunk);
            },
        );
        if ($request !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($request, JSON_THROW_ON_ERROR);
        }
        if (!curl_setopt_array($handle, $options) || !curl_exec($handle) || curl_getinfo($handle, CURLINFO_HTTP_CODE) !== 200) {
            return null;
        }
        $result = json_decode($bytes, true, 16);
        return is_array($result) && !isset($result['error']) ? $result : null;
    }
}
