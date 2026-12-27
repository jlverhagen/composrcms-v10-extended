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
    $opts = array(
        'local_save_path' => 'uploads/pbextract',
        'url_patterns' => array(
            '^' . preg_quote('http://', '#') . '.*' . preg_quote('photobucket.com/', '#') . '.*$',
            '^' . preg_quote(find_script('external_url_proxy') . '?url=', '#') . preg_quote(urlencode('http://'), '#') . '.*' . preg_quote(urlencode('photobucket.com/'), '#') . '.*$',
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
    protected $url_context_regexps = array();

    protected $opts = array();

    public function __construct($opts)
    {
        $this->opts = array(
            'local_save_path' => 'uploads/website_specific',
            'has_subdirs' => true,

            'url_patterns' => array(
                '^' . preg_quote('http://example.com/', '#') . '.*$',
            ),
            'url_modifier' => function($url) { return $url; }, // TODO: Against coding standards to have a function directly on an array item
            'filename_extractor' => function($url) { return preg_replace('#\?.*$#', '', basename($url)); }, // TODO: Against coding standards to have a function directly on an array item

            'db' => $GLOBALS['FORUM_DB'],
            'table' => 'f_posts',
            'id_field' => 'id',
            'content_field' => 'p_post',
            'where' => array(),
            'start_from_id' => db_get_first_id(),
            'end_before_id' => null,

            'testing_mode' => true,
        );

        $this->url_context_regexps = array(
            '\[img[^\[\]]*\]([^\[\]]*)\[\/img\]',
            '<img[^<>]*\ssrc="([^"]*)"',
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
        foreach ($this->url_context_regexps as $content_regexp) {
            if (preg_match_all('#' . $content_regexp . '#i', $content, $matches_context) === false) {
                throw new RuntimeException('Image context matching failed');
            }
            foreach ($matches_context[1] as $source) {
                foreach ($opts['url_patterns'] as $url_regexp) {
                    $matched = preg_match('#' . $url_regexp . '#', $source, $matches_urls);
                    if ($matched === false) {
                        throw new RuntimeException('URL matching failed');
                    }
                    if (($matched === 1) && ($matches_urls[0] !== '')) {
                        $referenced_urls[$matches_urls[0]] = $matches_urls[0];
                    }
                }
            }
        }

        if ($opts['testing_mode']) {
            if ($referenced_urls !== array()) {
                $this->log('Plan only - row ' . $_id . ', candidate URLs ' . count($referenced_urls));
            }
            return count($referenced_urls);
        }

        // Work out save position
        if ($opts['has_subdirs']) {
            $_path_base = $opts['local_save_path'] . '/' . $_id;
        } else {
            $_path_base = $opts['local_save_path'];
        }
        $path_base = get_custom_file_base() . '/' . $_path_base;
        $url_base = get_custom_base_url() . '/' . $_path_base;

        // Download referenced URLs
        $downloaded_urls = array();
        foreach ($referenced_urls as $referenced_url) {
            $download_url = call_user_func($opts['url_modifier'], $referenced_url);
            // Find target filename
            if ($opts['filename_extractor'] === null) {
                // No extractor function, so we need to do a HEAD request...

                $test = http_download_file($download_url, 0, false);
                if ($test === null) {
                    $this->log('Could not touch URL ' . $referenced_url . ' (while processing ' . $_id . ')');
                    continue;
                }

                global $HTTP_FILENAME;
                $filename = $HTTP_FILENAME;

                if ($filename === null) {
                    $this->log('Could not find filename for ' . $referenced_url . ' (while processing ' . $_id . ')');
                    continue;
                }
            } else {
                $filename = call_user_func($opts['filename_extractor'], $referenced_url);
            }

            if (empty($filename)) {
                $this->log('Empty filename for ' . $referenced_url . ' (while processing ' . $_id . ')');
                continue;
            }

            // Where it will be saved to
            $file_path = $path_base . '/' . $filename;
            $file_url = $url_base . '/' . $filename;

            // Download if not currently there
            if (is_file($file_path)) {
                $this->log('Already downloaded URL ' . $referenced_url . ' as ' . $filename . ' (while processing ' . $_id . ')');
            } else {
                $data = http_download_file($download_url, null, false);
                if (empty($data)) {
                    $this->log('Could not download URL ' . $referenced_url . ' (while processing ' . $_id . ')');
                    continue;
                } else {
                    $this->log('Downloaded URL ' . $referenced_url . ' as ' . $filename . ' (while processing ' . $_id . ')');
                }

                // Make directory if missing
                @mkdir($path_base, 0777, true);

                // Save
                file_put_contents($file_path, $data);
                fix_permissions($file_path);
                sync_file($file_path);
            }

            // Note mappings
            $downloaded_urls[$referenced_url] = $file_url;
        }

        // No changes?
        if (count($downloaded_urls) == 0) {
            return;
        }

        // Alter content
        foreach ($downloaded_urls as $referenced_url => $file_url) {
            $content = str_replace($referenced_url, $file_url, $content);
        }

        // Save content
        if (!$opts['testing_mode']) {
            $opts['db']->query_update($opts['table'], array($opts['content_field'] => $content), array($opts['id_field'] => $id), '', 1);
        }

        // Log
        $this->log('Done ' . $_id);
    }

    protected function log($message)
    {
        echo $message . "\n";
    }
}
