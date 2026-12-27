<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    remote_content_grabber
 */

// Inventory legacy references only. This does not establish provider availability.
function grab_photobucket_content()
{
    $host = '(?:[a-z0-9-]+\.)*photobucket\.com';
    $proxy = preg_quote(find_script('external_url_proxy') . '?url=', '#');
    $opts = array(
        'local_save_path' => 'uploads/pbextract',
        'url_patterns' => array(
            '(?i)\Ahttps?://' . $host . '/[^\s]*\z',
            '(?i)\A' . $proxy . 'https?%3A%2F%2F' . $host . '%2F[^&\s]*\z',
        ),
        'testing_mode' => true,
        'start_from_id' => db_get_first_id(),
        'end_before_id' => null,
    );

    if (isset($_SERVER['argv'][1])) {
        $opts['start_from_id'] = $_SERVER['argv'][1];
    }
    if (isset($_SERVER['argv'][2])) {
        $opts['end_before_id'] = $_SERVER['argv'][2];
    }

    $ob = new RemoteContentGrabber($opts);
    return $ob->run();
}

class RemoteContentGrabber
{
    protected $opts = array();

    public function __construct($opts)
    {
        $this->opts = array(
            'local_save_path' => 'uploads/website_specific',
            'has_subdirs' => true,
            'trusted_hosts' => array(),
            'journal_dir' => null,

            'url_patterns' => array(
                '^' . preg_quote('http://example.com/', '#') . '.*$',
            ),
            'url_modifier' => function($url) { return $url; }, // TODO: Against coding standards to have a function directly on an array item
            'filename_extractor' => function($url) { return basename(parse_url($url, PHP_URL_PATH)); }, // TODO: Against coding standards to have a function directly on an array item

            'db' => $GLOBALS['FORUM_DB'],
            'table' => 'f_posts',
            'id_field' => 'id',
            'content_field' => 'p_post',
            'where' => array(),
            'start_from_id' => db_get_first_id(),
            'end_before_id' => null,

            'testing_mode' => true,
        );

        $this->opts = $opts + $this->opts;
        if (!is_bool($this->opts['testing_mode'])) {
            throw new InvalidArgumentException('testing_mode must be boolean');
        }
        foreach (array('table', 'id_field', 'content_field') as $option) {
            $this->check_identifier($this->opts[$option]);
        }
        if (strcasecmp($this->opts['id_field'], $this->opts['content_field']) === 0) {
            throw new InvalidArgumentException('ID and content fields must differ');
        }
        $where = $this->opts['where'] ?? array();
        if (!is_array($where)) {
            throw new InvalidArgumentException('Expected a predicate map');
        }
        foreach ($where as $key => $value) {
            $this->check_identifier($key);
            // The database adapter treats these two keys as unquoted numbers.
            if (!is_int($value) && (in_array($key, array('begin_num', 'end_num'), true) || (!is_string($value) && ($value !== null)))) {
                throw new InvalidArgumentException('Invalid predicate value');
            }
        }
        $this->opts['start_from_id'] = $this->checked_id($this->opts['start_from_id']);
        if ($this->opts['end_before_id'] !== null) {
            $this->opts['end_before_id'] = $this->checked_id($this->opts['end_before_id']);
            if ($this->opts['end_before_id'] < $this->opts['start_from_id']) {
                throw new InvalidArgumentException('Reversed ID range');
            }
        }
    }

    private function check_identifier($name)
    {
        if (!is_string($name) || !preg_match('/\A[a-zA-Z_][a-zA-Z_0-9]{0,63}\z/', $name)) {
            throw new InvalidArgumentException('Expected a simple database identifier');
        }
    }

    private function checked_id($value)
    {
        if (is_string($value) && (strval(intval($value)) === $value)) {
            $value = intval($value);
        }
        if (!is_int($value) || ($value < 0)) {
            throw new InvalidArgumentException('Expected a non-negative integer ID');
        }
        return $value;
    }

    // Stream a redacted inventory per row. No URL callbacks, HEAD or destination
    // probes are needed to count candidates. Only literal false selects live mode.
    public function run()
    {
        $opts = &$this->opts;

        if (!$opts['testing_mode']) {
            $this->check_live_table();
        }
        $max = 100;

        $scanned = 0;
        $candidates = 0;
        $start_from_id = $opts['start_from_id'];

        do {
            $select = array($opts['id_field'], $opts['content_field']);

            $where = $opts['where'];
            if ($where === null) {
                $where = array();
            }

            if (count($where) == 0) {
                $extra = 'WHERE 1=1';
            } else {
                $extra = '';
            }

            $extra .= ' AND ' . $opts['id_field'] . '>=' . $start_from_id;
            if ($opts['end_before_id'] !== null) {
                $extra .= ' AND ' . $opts['id_field'] . '<' . $opts['end_before_id'];
            }

            $extra .= ' ORDER BY ' . $opts['id_field'];

            $rows = $opts['db']->query_select($opts['table'], $select, $where, $extra, $max);

            foreach ($rows as $row) {
                $id = $this->checked_id($row[$opts['id_field']]);
                if (($id < $start_from_id) || (($opts['end_before_id'] !== null) && ($id >= $opts['end_before_id']))) {
                    throw new UnexpectedValueException('Expected unique ascending IDs in range');
                }
                $candidates += (int)$this->process_row($row);
                $scanned++;
                if ($id === PHP_INT_MAX) {
                    break 2;
                }
                $start_from_id = $id + 1;
            }
        } while (count($rows) > 0);

        if ($opts['testing_mode']) {
            $this->log('Plan only - ' . $scanned . ' rows scanned, ' . $candidates . ' candidate URLs (unique per row)');
            return array('rows' => $scanned, 'candidates' => $candidates);
        }
    }

    // Keep source byte offsets. Re-serializing HTML can change unrelated content.
    private function image_spans($text)
    {
        $token = <<<'REGEX'
~
    <!-- .*? (?: --> | \z )
  | < (?=[a-z!/?]) (?: [^"'<>]++ | "[^"]*" | '[^']*' )*+ >
  | \[img(?=[\s=\]]) [^\[\]]* \] (?<body>[^\[\]<>]*) \[/img\]
  | \[ /? [a-z_]+ (?: [=\s] [^\[\]]* )? \]
  | < (?=[a-z!/?]) .* \z
~isx
REGEX;
        $offset = 0;
        $opaque = array();
        while (($found = preg_match($token, $text, $m, PREG_OFFSET_CAPTURE, $offset)) === 1) {
            list($tag, $start) = $m[0];
            $offset = $start + strlen($tag);
            if (preg_match('~^(<|\[)(/?)(code|codebox|pre|script|style|textarea|title|template|noscript|xmp|iframe|no_parse|noparse|tt)(?=[\s=>\]])~i', $tag, $block)) {
                $key = $block[1] . strtolower($block[3]);
                if ($block[2] === '') {
                    $opaque[] = $key;
                } elseif (end($opaque) === $key) {
                    array_pop($opaque);
                }
                continue;
            }
            if ($opaque) {
                continue;
            }
            if (isset($m['body'])) {
                list($raw, $pos) = $m['body'];
                $value = trim($raw, " \t\r\n");
                yield array($pos + strlen($raw) - strlen(ltrim($raw, " \t\r\n")), $value, false);
            } elseif (preg_match('/^<img\s/i', $tag) && str_ends_with($tag, '>')) {
                $span = $this->html_source($tag, $start);
                if ($span !== null) {
                    yield $span;
                }
            }
        }
        if ($found === false) {
            throw new RuntimeException('Image context matching failed');
        }
    }

    private function html_source($tag, $start)
    {
        $attribute = <<<'REGEX'
~\G\s+([a-z_:][a-z0-9_.:-]*)(?:\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'=<>]+)))?~i
REGEX;
        $offset = 4;
        $span = null;
        while (preg_match($attribute, $tag, $a, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL, $offset)) {
            $offset += strlen($a[0][0]);
            if (strcasecmp($a[1][0], 'src') !== 0) {
                continue;
            }
            // An ambiguous or unquoted src makes the entire tag ineligible.
            if (($span !== null) || (($a[2][0] === null) && ($a[3][0] === null))) {
                return null;
            }
            list($raw, $position) = ($a[2][0] === null) ? $a[3] : $a[2];
            $span = array($start + $position, $raw, true);
        }
        return preg_match('~\G\s*/?>\z~', $tag, $unused, 0, $offset) ? $span : null;
    }

    private $capacity = null;

    private function check_live_table()
    {
        $o = $this->opts;
        $db = $o['db'];
        if (!in_array(get_db_type(), array('mysql', 'mysqli'), true)
            || in_array(strtolower($o['table']), array('f_posts', 'translate'), true)
            || in_array(strtolower($o['content_field']), array('begin_num', 'end_num'), true)) {
            throw new InvalidArgumentException('Live updates require an independent MySQL raw text table');
        }
        $table = $db->get_table_prefix() . $o['table'];
        $this->check_identifier($table);
        $columns = array_column($db->query('SHOW COLUMNS FROM ' . $table), null, 'Field');
        $id = $columns[$o['id_field']] ?? array();
        $body = $columns[$o['content_field']] ?? array();
        $limits = array('tinytext'=>255, 'text'=>65535, 'mediumtext'=>16777215, 'longtext'=>4294967295);
        $primary = array_filter($columns, function ($column) { return $column['Key'] === 'PRI'; });
        if ((count($primary) !== 1) || (($id['Key'] ?? '') !== 'PRI')
            || !preg_match('/^(tiny|small|medium|big)?int\b/i', $id['Type'])
            || !isset($limits[$body['Type'] ?? '']) || !empty($body['Extra'])
            || isset($columns[$o['content_field'] . '_parsed'])) {
            throw new InvalidArgumentException('Expected a single integer primary key and independent text column');
        }
        foreach (array_keys($o['where'] ?? array()) as $key) {
            if (!isset($columns[$key]) || ($key === $o['content_field'])) {
                throw new InvalidArgumentException('Filter must use an independent column');
            }
        }
        $this->capacity = $limits[$body['Type']];
    }

    private function update_if_unchanged($id, $before, $after)
    {
        $o = $this->opts;
        $field = $o['content_field'];
        // A case-insensitive or space-padding collation is insufficient for edits.
        // Keep the original filters separate so even an ID predicate is preserved.
        $guard = ' AND ' . $o['id_field'] . '=' . $id . ' AND HEX(' . $field . ")='" . strtoupper(bin2hex($before)) . "'";
        $where = $o['where'] ?? array();
        if (!$where) {
            $where[$o['id_field']] = $id;
        }
        $count = $o['db']->query_update($o['table'], array($field => $after), $where, $guard, 1, null, true);
        if (($count !== 0) && ($count !== 1)) {
            throw new RuntimeException('Unknown update outcome for row ' . $id);
        }
        return $count === 1;
    }

    private function journal_root()
    {
        $root = $this->opts['journal_dir'];
        clearstatcache(true);
        if (!is_string($root) || ($root === '') || !function_exists('fsync') || !function_exists('link')
            || (realpath($root) !== $root) || !is_dir($root) || (fileperms($root) & 0077)) {
            throw new InvalidArgumentException('Provide a canonical private journal directory');
        }
        $bases = array(get_custom_file_base());
        if (function_exists('get_file_base')) {
            $bases[] = get_file_base();
        }
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $bases[] = $_SERVER['DOCUMENT_ROOT'];
        }
        foreach ($bases as $base) {
            $path = realpath($base);
            if (($path === false) || str_starts_with($root . '/', rtrim($path, '/') . '/')) {
                throw new InvalidArgumentException('Journal must be outside the site');
            }
        }
        return $root;
    }

    private function journal_scope()
    {
        $o = $this->opts;
        $identity = $o['db']->query('SELECT DATABASE() AS db_name, @@hostname AS db_host');
        if (empty($identity[0]['db_name']) || empty($identity[0]['db_host'])) {
            throw new RuntimeException('Cannot identify database');
        }
        return hash('sha256', serialize(array($identity[0], $o['db']->get_table_prefix(), $o['table'],
            $o['id_field'], $o['content_field'], $o['where'], $o['local_save_path'], $o['has_subdirs'],
            realpath(get_custom_file_base()), get_custom_base_url())));
    }

    // Called only at durable boundaries. The CLI probe terminates its own child here.
    protected function checkpoint($phase)
    {
    }

    private function file_matches($path, $entry)
    {
        clearstatcache(true);
        $stat = @lstat($path);
        return ($stat !== false) && (($stat['mode'] & 0170000) === 0100000)
            && ($stat['dev'] === $entry['dev']) && ($stat['ino'] === $entry['ino'])
            && ($stat['size'] === $entry['size']) && (@hash_file('sha256', $path) === $entry['digest']);
    }

    private function publish_files($journal, $allow_link)
    {
        $r = $journal->record;
        $relative = $this->opts['local_save_path'] . ($this->opts['has_subdirs'] ? '/' . $r['id'] : '');
        if (($relative !== $r['relative']) || !preg_match('~\Auploads(?:/[a-zA-Z0-9_-]{1,80})+\z~', $relative) || !$r['files']) {
            throw new RuntimeException('Invalid journal destination');
        }
        $dir = $this->directory($relative, null, $allow_link);
        if ($dir === null) {
            return false;
        }
        foreach ($r['files'] as $name => $entry) {
            if (!$this->valid_leaf($name)) {
                throw new RuntimeException('Invalid journal filename');
            }
            $target = $dir . '/' . $name;
            $stage = $journal->path . '/' . $name . '.part';
            clearstatcache(true);
            if ($allow_link && (@lstat($target) === false)) {
                if (!$this->file_matches($stage, $entry) || !@link($stage, $target)) {
                    return false;
                }
                RemoteGrabJournal::sync_directory($dir);
                $this->checkpoint('linked');
            }
            if (!$this->file_matches($target, $entry)) {
                return false;
            }
            if ($allow_link && $this->file_matches($stage, $entry)) {
                // Also covers death after link() but before the previous directory sync.
                RemoteGrabJournal::sync_directory($dir);
                if (!unlink($stage)) {
                    throw new RuntimeException('Staging cleanup failed');
                }
                RemoteGrabJournal::sync_directory($journal->path);
            }
        }
        return true;
    }

    private function apply_journal($journal)
    {
        $r = $journal->record;
        if (!$this->publish_files($journal, $r['state'] === 'prepared')) {
            return $journal->save('file_conflict');
        }
        $journal->save('applying');
        $this->checkpoint('applying');
        $result = $this->update_if_unchanged($r['id'], base64_decode($r['before'], true), base64_decode($r['after'], true));
        $this->checkpoint('updated');
        return $journal->save($result ? 'applied' : 'conflict');
    }

    public function recover($key)
    {
        return $this->resume($key, false);
    }

    public function rollback($key)
    {
        return $this->resume($key, true);
    }

    private function resume($key, $rollback)
    {
        $o = $this->opts;
        if ($o['testing_mode']) {
            throw new LogicException('Recovery requires explicit live mode');
        }
        $this->check_live_table();
        $journal = new RemoteGrabJournal($this->journal_root(), $this->journal_scope(), $key);
        $r = $journal->record;
        $id = $this->checked_id($r['id']);
        if (($id < $o['start_from_id']) || (($o['end_before_id'] !== null) && ($id >= $o['end_before_id']))) {
            throw new InvalidArgumentException('Operation outside selected range');
        }
        $state = $r['state'];
        if ($state === 'collecting') {
            // No public file link or UPDATE can precede prepared.
            return $journal->save('abandoned');
        }
        if (!in_array($state, array('prepared', 'applying', 'applied', 'reverting'), true)) {
            return $state;
        }
        $before = base64_decode($r['before'], true);
        $after = base64_decode($r['after'], true);
        if (!is_string($before) || !is_string($after) || ($before === $after)
            || (max(strlen($before), strlen($after)) > $this->capacity)) {
            throw new RuntimeException('Invalid journal content');
        }
        $where = $o['where'] ?? array();
        $end = ($where ? ' AND ' : 'WHERE ') . $o['id_field'] . '=' . $id;
        $rows = $o['db']->query_select($o['table'], array($o['content_field']), $where, $end, 1);
        $current = $rows[0][$o['content_field']] ?? null;
        if ($state === 'reverting' && $current === $before) {
            return $journal->save('reverted');
        }
        if (($state === 'prepared') || (($state === 'applying') && ($current === $before))) {
            if ($current !== $before) {
                return $journal->save('conflict');
            }
            return $rollback ? $journal->save('cancelled') : $this->apply_journal($journal);
        }
        if ($current !== $after) {
            return $journal->save('conflict');
        }
        if (!$rollback && $state !== 'reverting') {
            if (!$this->publish_files($journal, false)) {
                return 'file_review';
            }
            return ($state === 'applied') ? $state : $journal->save('applied');
        }
        // Restore the row only. Other content may already reference these files.
        $journal->save('reverting');
        $this->checkpoint('reverting');
        $restored = $this->update_if_unchanged($id, $after, $before);
        $this->checkpoint('restored');
        return $journal->save($restored ? 'reverted' : 'conflict');
    }

    protected function process_row($row)
    {
        $opts = &$this->opts;

        $id = $row[$opts['id_field']];
        $_id = is_integer($id) ? strval($id) : $id;
        $content = $row[$opts['content_field']];
        if ($content === null) {
            $content = '';
        }

        $referenced_urls = array();
        $spans = array();
        foreach ($this->image_spans($content) as list($offset, $raw, $html)) {
            $source = $html ? html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $raw;
            if ($source === '') {
                continue;
            }
            foreach ($opts['url_patterns'] as $pattern) {
                $matched = preg_match('#' . $pattern . '#', $source, $matches);
                if ($matched === false) {
                    throw new RuntimeException('URL matching failed');
                }
                if (($matched === 1) && ($matches[0] === $source)) {
                    $spans[$offset] = array($source, strlen($raw), $html);
                    $referenced_urls[$source] = $source;
                    break;
                }
            }
        }

        if ($opts['testing_mode']) {
            if ($referenced_urls !== array()) {
                $this->log('Plan only - row ' . $_id . ', candidate URLs ' . count($referenced_urls));
            }
            return count($referenced_urls);
        }

        if (!$referenced_urls || empty($opts['trusted_hosts'])) {
            return;
        }
        $relative = $opts['local_save_path'];
        if (!is_string($relative) || !preg_match('~\Auploads(?:/[a-zA-Z0-9_-]{1,80})+\z~', $relative)) {
            throw new InvalidArgumentException('Expected a dedicated path below uploads');
        }
        if ($opts['has_subdirs']) {
            $relative .= '/' . $this->checked_id($id);
        }

        if ($this->capacity === null) {
            $this->check_live_table();
        }
        $base = rtrim(get_custom_base_url(), '/');
        if (!preg_match('~\Ahttps?://[^\s<>"\x27?#\[\]]+\z~i', $base) || !preg_match('//u', $base)) {
            throw new InvalidArgumentException('Expected a plain HTTP(S) site base');
        }
        $root = $this->journal_root();
        $journal = null;
        $mappings = array();
        foreach ($referenced_urls as $source) {
            if (str_starts_with($source, $base . '/uploads/')) {
                continue;
            }
            $image = $this->fetch_image($source, $relative, $journal);
            if ($image === null) {
                $this->log('Skipped image in row ' . $_id);
                continue;
            }
            list($name, $dir, $data) = $image;
            if ($journal === null) {
                $key = bin2hex(random_bytes(16));
                $journal = new RemoteGrabJournal($root, $this->journal_scope(), $key, array(
                    'id'=>$this->checked_id($id), 'relative'=>$relative, 'before'=>base64_encode($content),
                ));
                $this->log('Journal ' . $key . ' for row ' . $_id);
                $this->checkpoint('collecting');
            }
            if (isset($journal->record['files'][$name]) || !$this->stage_file($journal, $dir, $name, $data)) {
                $this->log('Skipped image in row ' . $_id);
                continue;
            }
            $mappings[$source] = $base . '/' . $relative . '/' . $name;
        }
        if (!$mappings) {
            if ($journal !== null) {
                $journal->save('abandoned');
            }
            return;
        }

        // Never replace a failed URL just because it contains a successful URL.
        krsort($spans, SORT_NUMERIC);
        foreach ($spans as $offset => list($source, $length, $html)) {
            if (isset($mappings[$source])) {
                $value = $html ? htmlspecialchars($mappings[$source], ENT_QUOTES | ENT_HTML5, 'UTF-8') : $mappings[$source];
                $content = substr_replace($content, $value, $offset, $length);
            }
        }
        if (strlen($content) > $this->capacity) {
            $journal->save('oversize');
            $this->log('Content too long - retained files for row ' . $_id);
            return;
        }
        $journal->record['after'] = base64_encode($content);
        $journal->save('prepared');
        $this->checkpoint('prepared');
        $state = $this->apply_journal($journal);
        $this->log(($state === 'applied') ? 'Done ' . $_id : 'Conflict - retained files for row ' . $_id);
    }

    private function valid_leaf($name)
    {
        return is_string($name)
            && preg_match('/\A[a-z0-9][a-z0-9_-]{0,95}\.(?:png|jpe?g|gif|webp)\z/i', $name)
            && !preg_match('/\A(?:con|prn|aux|nul|com[0-9]|lpt[0-9])\./i', $name);
    }

    // Require an explicit DNS name and pinned global IPv4. No DNS fallback,
    // credentials, alternate ports, fragment, proxy or redirect processing.
    private function origin($url)
    {
        if (!is_string($url) || (strlen($url) > 4096) || !preg_match('/\Ahttps:\/\/([a-z0-9.-]+)\/[!-~]*\z/', $url, $matches)) {
            return null;
        }
        $host = $matches[1];
        $ip = $this->opts['trusted_hosts'][$host] ?? null;
        if (!is_string($ip) || (intval($ip) >= 224) || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)
            || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || !preg_match('/\.[a-z]{2,63}\z/', $host) || (strpbrk($url, "\\#\"<>") !== false)) {
            return null;
        }
        return $host . ':443:' . $ip;
    }

    private function fetch_image($source, $relative, $journal)
    {
        if ($this->origin($source) === null) {
            return null;
        }
        $url = call_user_func($this->opts['url_modifier'], $source);
        $pin = $this->origin($url);
        if ($pin === null) {
            return null;
        }
        $extract = $this->opts['filename_extractor'];
        if ($extract !== null) {
            $name = call_user_func($extract, $source);
            if (!$this->valid_leaf($name) || isset($journal->record['files'][$name]) || ($this->directory($relative, $name) === null)) {
                return null;
            }
        }
        $response = $this->download($url, $pin);
        if ($response === null) {
            return null;
        }
        list($data, $type, $disposition) = $response;
        if ($extract === null) {
            if (!preg_match('/\A(?:attachment|inline);\s*filename=(?:"([^"]+)"|([^\s";]+))\z/i', $disposition, $parts)) {
                return null;
            }
            $name = $parts[3] ?? $parts[1];
        }
        if (!$this->valid_leaf($name) || !$this->valid_image($name, $type, $data)) {
            return null;
        }
        $dir = $this->directory($relative);
        return (($dir !== null) && (@lstat($dir . '/' . $name) === false)) ? array($name, $dir, $data) : null;
    }

    private $requests = 0;
    private $bytes = 0;
    private $deadline = null;

    protected function new_handle()
    {
        return curl_init();
    }

    private function download($url, $pin)
    {
        $this->deadline ??= hrtime(true) + 60000000000;
        $remaining = (int)(($this->deadline - hrtime(true)) / 1000000);
        if (($remaining < 1) || ($this->requests >= 32) || ($this->bytes >= 33554432)
            || !function_exists('curl_init') || !function_exists('imagecreatefromstring')) {
            return null;
        }
        $this->requests++;
        $data = '';
        $headers = array();
        $header_bytes = 0;
        $handle = $this->new_handle();
        if (!$handle || !curl_setopt_array($handle, array(
            CURLOPT_URL => $url,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => array($pin),
            CURLOPT_PROXY => '',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT_MS => min(3000, $remaining),
            CURLOPT_TIMEOUT_MS => min(10000, $remaining),
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$headers, &$header_bytes) {
                $length = strlen($line);
                $header_bytes += $length;
                if (($header_bytes > 16384) || preg_match('/^[ \t]/', $line)) {
                    return 0;
                }
                $pair = explode(':', $line, 2);
                if (count($pair) === 2) {
                    $key = strtolower(trim($pair[0]));
                    if (in_array($key, array('content-type', 'content-disposition', 'content-encoding', 'content-length'), true)) {
                        if (isset($headers[$key])) {
                            return 0;
                        }
                        $headers[$key] = trim($pair[1], " \t\r\n");
                    }
                }
                return $length;
            },
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$data) {
                $length = strlen($chunk);
                $this->bytes += $length;
                if (($this->bytes > 33554432) || (strlen($data) + $length > 5242880)) {
                    return 0;
                }
                $data .= $chunk;
                return $length;
            },
        ))) {
            return null;
        }
        if (!curl_exec($handle) || (curl_getinfo($handle, CURLINFO_RESPONSE_CODE) !== 200)
            || ($data === '') || isset($headers['content-encoding'])
            || (isset($headers['content-length']) && ($headers['content-length'] !== strval(strlen($data))))) {
            return null;
        }
        return array($data, strtolower($headers['content-type'] ?? ''), $headers['content-disposition'] ?? '');
    }

    private function valid_image($name, $type, $data)
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($type !== 'image/' . (($ext === 'jpg') ? 'jpeg' : $ext)) {
            return false;
        }
        // Some decoders accept truncated streams or ignore trailing bytes.
        if ((($ext === 'png') && !str_ends_with($data, "\x00\x00\x00\x00IEND\xaeB\x60\x82"))
            || (($type === 'image/jpeg') && !str_ends_with($data, "\xff\xd9"))
            || (($ext === 'gif') && !str_ends_with($data, "\x3b"))
            || (($ext === 'webp') && ((strlen($data) < 12) || (unpack('V', substr($data, 4, 4))[1] !== strlen($data) - 8)))) {
            return false;
        }
        // Treat decoder warnings (including partially decoded images) as failures.
        $warning = false;
        set_error_handler(function () use (&$warning) {
            $warning = true;
            return true;
        });
        try {
            $info = getimagesizefromstring($data);
            if (!$info || ($info['mime'] !== $type) || ($info[0] * $info[1] > 8000000)) {
                return false;
            }
            $image = imagecreatefromstring($data);
            return !$warning && ($image !== false) && (imagesx($image) === $info[0]) && (imagesy($image) === $info[1]);
        } finally {
            restore_error_handler();
        }
    }

    // The custom base and all ancestors must be controlled by the operator.
    private function directory($relative, $check_leaf = null, $create = true)
    {
        $dir = realpath(get_custom_file_base());
        if ($dir === false) {
            return null;
        }
        foreach (explode('/', $relative) as $component) {
            $dir .= '/' . $component;
            clearstatcache(true);
            // Preflight known names without creating empty directories.
            if (($check_leaf !== null) && (@lstat($dir) === false)) {
                return $dir;
            }
            if (!is_dir($dir)) {
                if (!$create || (!@mkdir($dir, 0750) && !is_dir($dir))) {
                    return null;
                }
                RemoteGrabJournal::sync_directory(dirname($dir));
            }
            if (is_link($dir) || (realpath($dir) !== $dir) || (fileperms($dir) & 0002)) {
                return null;
            }
        }
        if (($check_leaf !== null) && (@lstat($dir . '/' . $check_leaf) !== false)) {
            return null;
        }
        return $dir;
    }

    protected function write_stage($stream, $data)
    {
        return (@fwrite($stream, $data) === strlen($data)) && @fflush($stream) && @fsync($stream);
    }

    private function stage_file($journal, $dir, $name, $data)
    {
        if (stat($dir)['dev'] !== stat($journal->path)['dev']) {
            throw new RuntimeException('Private journal and uploads must share a filesystem');
        }
        $stage = $journal->path . '/' . $name . '.part';
        $stream = fopen($stage, 'xb');
        if (!$stream) {
            return false;
        }
        try {
            if (!chmod($stage, 0600) || !$this->write_stage($stream, $data) || !fclose($stream)) {
                return false;
            }
            $digest = hash('sha256', $data);
            if ((hash_file('sha256', $stage) !== $digest) || !chmod($stage, 0640)) {
                return false;
            }
            $stat = lstat($stage);
            $journal->record['files'][$name] = array('dev'=>$stat['dev'], 'ino'=>$stat['ino'],
                'size'=>strlen($data), 'digest'=>$digest);
            return true;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
            if (!isset($journal->record['files'][$name])) {
                unlink($stage);
            }
        }
    }

    protected function log($message)
    {
        echo $message . "\n";
    }
}

/**
 * One directory per operation. A stable directory lock survives snapshot replacement.
 * The directory is private trusted storage. A checksum detects accidental damage.
 */
final class RemoteGrabJournal
{
    public $path;
    public $record;
    private $lock;

    public static function sync_directory($path)
    {
        $stream = fopen($path, 'r');
        if (!$stream || !fsync($stream)) {
            throw new RuntimeException('Directory sync failed');
        }
        fclose($stream);
    }

    public function __construct($root, $scope, $key, $initial = null)
    {
        if (!is_string($key) || !preg_match('/\A[a-f0-9]{32}\z/', $key)) {
            throw new InvalidArgumentException('Invalid operation ID');
        }
        $this->path = $root . '/' . $key;
        if ($initial !== null) {
            if (!mkdir($this->path, 0700)) {
                throw new RuntimeException('Journal creation failed');
            }
            self::sync_directory($root);
        }
        clearstatcache(true);
        if ((realpath($this->path) !== $this->path) || !is_dir($this->path) || (fileperms($this->path) & 0077)) {
            throw new RuntimeException('Missing or unsafe journal');
        }
        $this->lock = fopen($this->path, 'r');
        if (!$this->lock || !flock($this->lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Journal busy');
        }
        if ($initial !== null) {
            $this->record = array('version'=>1, 'key'=>$key, 'scope'=>$scope, 'files'=>array()) + $initial;
            $this->save('collecting');
            return;
        }

        $file = $this->path . '/state.json';
        if (is_link($file) || !is_file($file) || (fileperms($file) & 0077)) {
            throw new RuntimeException('Journal requires manual review');
        }
        $bytes = file_get_contents($file);
        $body = substr($bytes, 65);
        if (!hash_equals(hash('sha256', $body) . "\n", substr($bytes, 0, 65))) {
            throw new RuntimeException('Journal checksum mismatch');
        }
        $r = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        if (($r['version'] !== 1) || ($r['key'] !== $key) || ($r['scope'] !== $scope)) {
            throw new RuntimeException('Journal scope mismatch');
        }
        $this->record = $r;
    }

    public function save($state)
    {
        $this->record['state'] = $state;
        $body = json_encode($this->record, JSON_THROW_ON_ERROR);
        $bytes = hash('sha256', $body) . "\n" . $body;
        $temp = $this->path . '/' . bin2hex(random_bytes(12)) . '.tmp';
        $stream = fopen($temp, 'xb');
        if (!$stream || !chmod($temp, 0600) || (fwrite($stream, $bytes) !== strlen($bytes))
            || !fflush($stream) || !fsync($stream) || !fclose($stream)
            || !rename($temp, $this->path . '/state.json') || !fsync($this->lock)) {
            throw new RuntimeException('Could not persist journal');
        }
        return $state;
    }
}
