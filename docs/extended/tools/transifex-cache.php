<?php
// Load only from an explicitly bootstrapped, trusted maintenance CLI.
// Run in a fresh process after each confirmed import or restoration.
if (PHP_SAPI !== 'cli') {
    exit;
}

function translation_refresh(string $stage, string $id): void
{
    $core = get_file_base();
    if (get_option('site_closed') !== '1' || $core !== get_custom_file_base() ||
        realpath($core) !== $core || realpath($stage) !== $stage || !is_dir($stage) ||
        (fileperms($stage) & 0777) !== 0700 || !preg_match('/^[0-9a-f]{64}$/D', $id) ||
        $GLOBALS['PERSISTENT_CACHE'] !== null) {
        throw new RuntimeException('Requires a closed, single-tree site with local caches');
    }
    $lock = fopen($core, 'r');
    $stageLock = fopen($stage, 'r');
    if (!flock($lock, LOCK_EX | LOCK_NB) || !flock($stageLock, LOCK_EX | LOCK_NB)) {
        throw new RuntimeException('Translation import in progress');
    }
    $journal = $stage . '/.translation-' . $id . '.json';
    if (!is_file($journal) || realpath($journal) !== $journal || filesize($journal) > 8388608 ||
        (fileperms($journal) & 077) !== 0) {
        throw new RuntimeException('Missing private journal');
    }
    $raw = file_get_contents($journal);
    if (hash('sha256', $raw) !== $id) {
        throw new RuntimeException('Journal mismatch');
    }
    $record = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
    $report = $record['report'];
    $target = $report['target'];
    if ($record['roots'] !== [$core, $stage] || $report['format'] !== 2 ||
        !preg_match('~^(lang_custom|pages/comcode_custom)/([A-Z]{2,3}(?:_[A-Z]{2})?)/(404|[a-z][a-z0-9_]{0,79})\.(ini|txt)$~D', $target, $m)) {
        throw new RuntimeException('Unexpected translation target');
    }
    $path = $core . '/' . $target;
    clearstatcache(true);
    $restored = is_file($journal . '.rolled-back');
    $expected = $restored ? $report['sha256'][$target] : $report['output_sha256'];
    if (realpath(dirname($path)) !== dirname($path) || is_link($path) ||
        ($expected === null ? file_exists($path) : (!is_file($path) || hash_file('sha256', $path) !== $expected))) {
        throw new RuntimeException('Destination changed since import or rollback');
    }
    if ($m[1] === 'lang_custom') {
        $cache = $core . '/caches/lang/' . $m[2] . '/' . $m[3] . '.lcd';
        if (is_link($cache) || (file_exists($cache) && (realpath($cache) !== $cache || !is_file($cache) || !unlink($cache)))) {
            throw new RuntimeException('Could not expire compiled language file');
        }
        if (class_exists('Self_learning_cache')) {
            Self_learning_cache::erase_smart_cache();
        }
    }
    // Comcode can inline language strings when compiled. There is no complete
    // dependency list, so an INI change invalidates every page in this locale.
    $where = $m[1] === 'lang_custom' ? null : ['the_zone' => '', 'the_page' => $m[3]];
    if (multi_lang_content()) {
        translation_expire_pages($where, $m[2]);
    } elseif ($where !== null) {
        // Single-language storage caches only fallback pages. Translated
        // requests already bypass those rows.
        $GLOBALS['SITE_DB']->query_delete('cached_comcode_pages', $where);
    }
    $GLOBALS['COMCODE_PAGE_RUNTIME_CACHE'] = [];
    require_code('caches3');
    erase_block_cache();
}

// Only for the locked, quiescent maintenance process above.
function translation_expire_pages(?array $where, string $lang): void
{
    $db = $GLOBALS['SITE_DB'];
    $offset = 0;
    do {
        $rows = $db->query_select('cached_comcode_pages',
            ['the_zone', 'the_page', 'the_theme', 'string_index', 'cc_page_title'],
            $where, ' ORDER BY the_zone,the_page,the_theme', 100, $offset, false, []);
        $ids = [];
        foreach ($rows as $row) {
            foreach (['string_index', 'cc_page_title'] as $field) {
                if ($row[$field] > 0) {
                    $ids[(int)$row[$field]] = true;
                }
            }
        }
        $local = $other = [];
        if ($ids) {
            $translations = $db->query('SELECT id,language FROM ' . $db->get_table_prefix()
                . 'translate WHERE id IN (' . implode(',', array_keys($ids)) . ')');
            foreach ($translations as $translation) {
                if ($translation['language'] === $lang) {
                    $local[$translation['id']] = true;
                } else {
                    $other[$translation['id']] = true;
                }
            }
        }
        foreach ($rows as $row) {
            $keys = array_filter([$row['string_index'], $row['cc_page_title']]);
            if (!array_intersect($keys, array_keys($local))) {
                ++$offset;
                continue;
            }
            // MAX(id)+1 allocation can reuse an ID after its last translation
            // disappears. Never retain a page mapping with an unowned ID.
            $shared = !array_diff($keys, array_keys($other));
            if ($shared) {
                ++$offset;
            } else {
                $db->query_delete('cached_comcode_pages', $row);
            }
            foreach ($keys as $key) {
                $filter = ['id' => $key];
                if ($shared) {
                    $filter['language'] = $lang;
                }
                $db->query_delete('translate', $filter);
                unset($db->text_lookup_cache[$key], $db->text_lookup_original_cache[$key]);
            }
        }
    } while (count($rows) === 100);
}
