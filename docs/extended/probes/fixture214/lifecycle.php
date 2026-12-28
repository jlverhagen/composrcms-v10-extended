<?php
// Invoked by the isolated CLI only. No CMS bootstrap is needed for reconciliation.
if (PHP_SAPI !== 'cli') {
    exit;
}

function fixture_digest($value)
{
    return hash('sha256', serialize($value));
}

// The last component is the parent. Never delete it before its children.
function fixture_parts(int $id)
{
    return [
        'catalogue_efv_short' => "ce_id=$id",
        'catalogue_efv_long' => "ce_id=$id",
        'seo_meta_keywords' => "meta_for_type='catalogue_entry' AND meta_for_id='$id'",
        'seo_meta' => "meta_for_type='catalogue_entry' AND meta_for_id='$id'",
        'sitemap_cache' => "page_link='site:catalogues:entry:$id'",
        'catalogue_entries' => "id=$id",
    ];
}

function fixture_blockers(int $id)
{
    return [
        'catalogue_efv_integer' => "ce_id=$id",
        'catalogue_efv_float' => "ce_id=$id",
        'catalogue_efv_short_trans' => "ce_id=$id",
        'catalogue_efv_long_trans' => "ce_id=$id",
        'rating' => "rating_for_type='catalogues' AND rating_for_id='$id'",
        'trackbacks' => "trackback_for_type='catalogues' AND trackback_for_id='$id'",
        'url_id_monikers' => "m_resource_page='catalogues' AND m_resource_id='$id'",
    ];
}

function fixture_lock_tables($db)
{
    $tables = [];
    foreach (fixture_parts(1) as $table => $_) {
        $tables[] = "cms_$table WRITE";
    }
    foreach (fixture_blockers(1) as $table => $_) {
        $tables[] = "cms_$table READ";
    }
    $db->query('LOCK TABLES ' . implode(',', $tables));
}

function fixture_state($db, $entry, int $id, $snapshot)
{
    $key = $entry['key'];
    foreach (fixture_blockers($id) as $table => $where) {
        fixture_check(!$db->query("SELECT 1 FROM cms_$table WHERE $where LIMIT 1")->num_rows, 'unexpected reference');
    }
    $hashes = [];
    $seen = [];
    foreach (fixture_parts($id) as $table => $where) {
        $rows = $db->query("SELECT * FROM cms_$table WHERE $where")->fetch_all(MYSQLI_ASSOC);
        if ($table === 'catalogue_entries') {
            $markers = $db->query("SELECT id FROM cms_catalogue_entries WHERE notes='$key' LIMIT 2")->fetch_all();
            fixture_check($markers === ($rows ? [[(string)$id]] : []), 'ambiguous marker');
            if ($rows) {
                $row = $rows[0];
                fixture_check($row['notes'] === $key && $row['cc_id'] === (string)$entry['category']
                    && $row['c_name'] === $snapshot['category']['c_name'] && $row['ce_edit_date'] === null
                    && $row['ce_validated'] === '0' && $row['allow_comments'] === '0'
                    && $row['allow_rating'] === '0' && $row['allow_trackbacks'] === '0'
                    && $row['ce_views'] === '0' && $row['ce_views_prior'] === '0', 'changed entry');
            }
        } elseif (str_starts_with($table, 'catalogue_efv_')) {
            $types = array_column($snapshot['fields'], 'cf_type', 'id');
            foreach ($rows as $row) {
                $field = $row['cf_id'];
                fixture_check(!isset($seen[$field]) && isset($entry['map'][$field])
                    && $types[$field] === substr($table, 14) . '_text'
                    && $row['cv_value'] === $entry['map'][$field], 'changed field');
                $seen[$field] = true;
            }
        }
        $digests = array_map('fixture_digest', $rows);
        sort($digests);
        $hashes[$table] = $rows ? fixture_digest($digests) : null;
    }
    return [$hashes, count($seen) === count($entry['map']) && $hashes['catalogue_entries'] !== null];
}

function fixture_read_journal($journal)
{
    rewind($journal);
    $claimed = [];
    $records = [];
    $pending = null;
    while (($line = fgets($journal)) !== false) {
        try {
            $event = json_decode($line, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            fixture_check(false, 'malformed or torn journal');
        }
        fixture_check(is_array($event) && json_encode($event) . "\n" === $line, 'noncanonical or torn journal');
        $op = array_key_first($event);
        $key = $event[$op] ?? null;
        fixture_check(is_string($key) && preg_match('/^fixture-[a-f0-9]{64}-(0|[1-9][0-9]{0,2})$/D', $key)
            && ($pending === null || $pending === $key), 'invalid journal order');
        $prior = $records[$key] ?? [];
        $phase = $prior['phase'] ?? null;
        switch ($op) {
            case 'intent':
                fixture_check(!$prior && count($event) === 1, 'duplicate intent');
                $pending = $key;
                break;
            case 'receipt':
                fixture_check($phase === 'intent' && array_keys($event) === ['receipt', 'id', 'parts', 'full']
                    && is_bool($event['full']) && is_int($event['id']) && $event['id'] > 0
                    && array_keys($event['parts']) === array_keys(fixture_parts(1))
                    && isset($event['parts']['catalogue_entries']), 'invalid receipt');
                foreach ($event['parts'] as $digest) {
                    fixture_check($digest === null || (is_string($digest) && preg_match('/^[a-f0-9]{64}$/D', $digest)), 'invalid digest');
                }
                fixture_check(!isset($claimed[$event['id']]), 'duplicate entry ID');
                $claimed[$event['id']] = $key;
                $prior = $event;
                break;
            case 'complete':
                fixture_check(count($event) === 2 && is_int($event['id']) && $event['id'] > 0
                    && ($phase === 'intent' || ($phase === 'receipt' && $prior['full'] && $prior['id'] === $event['id'])),
                    'invalid completion');
                fixture_check($phase === 'receipt' || !isset($claimed[$event['id']]), 'duplicate entry ID');
                $claimed[$event['id']] = $key;
                $prior['id'] = $event['id'];
                $pending = null;
                break;
            case 'preserved':
                fixture_check($phase === 'intent' && count($event) === 1, 'invalid preservation');
                $pending = null;
                break;
            case 'removing':
                fixture_check(in_array($phase, ['receipt', 'complete'], true) && isset($prior['parts'])
                    && count($event) === 1, 'missing ownership receipt');
                $pending = $key;
                $prior['step'] = 0;
                break;
            case 'advanced':
                fixture_check(in_array($phase, ['removing', 'advanced'], true) && count($event) === 2
                    && $event['step'] === $prior['step'] + 1 && $event['step'] <= count($prior['parts']), 'invalid step');
                $prior['step']++;
                break;
            case 'removed':
                fixture_check($phase === 'advanced' && $prior['step'] === count($prior['parts'])
                    && count($event) === 1, 'premature removal');
                $pending = null;
                break;
            default:
                fixture_check(false, 'unknown journal event');
        }
        $prior['phase'] = $op;
        $records[$key] = $prior;
    }
    fixture_check(feof($journal), 'journal read error');
    return [$records, $pending];
}

function fixture_manage($db, $journal, $snapshot, $entry, $records, $pending, $mode, $confirmation)
{
    $key = $entry['key'];
    $record = $records[$key] ?? null;
    fixture_check($record && ($pending === null || $pending === $key), 'untracked entry or different pending operation');
    $phase = $record['phase'];
    $id = $record['id'] ?? null;
    $step = $record['step'] ?? 0;
    fixture_lock_tables($db);
    if ($mode === '--cleanup') {
        fixture_check($phase === 'complete' && isset($record['parts']), 'cleanup needs a completed receipt');
        $action = 'remove';
    } else {
        fixture_check($pending === $key, 'no matching interruption');
        $action = match ($phase) {
            'intent' => 'preserve',
            'receipt' => $record['full'] ? 'complete' : 'discard-partial',
            'removing', 'advanced' => 'resume-removal',
        };
    }
    if ($action === 'preserve') {
        // No returned ID. Never claim ownership based on matching notes alone.
        $state = $db->query("SELECT id FROM cms_catalogue_entries WHERE notes='$key' ORDER BY id LIMIT 2")->fetch_all();
    } else {
        [$state, $full] = fixture_state($db, $entry, $id, $snapshot);
        foreach (array_keys($state) as $i => $table) {
            $expected = $i < $step ? null : $record['parts'][$table];
            // The current DELETE may have completed just before a crash.
            fixture_check($state[$table] === $expected ||
                ($action === 'resume-removal' && $i === $step && $state[$table] === null), 'snapshot conflict');
        }
        fixture_check($action === 'resume-removal' || $full === $record['full'], 'receipt mismatch');
    }
    $plan = ['action' => $action, 'key' => $key, 'id' => $id, 'step' => $step];
    $token = fixture_digest([$plan, $record, $state, $snapshot, fstat($journal)['size']]);
    if ($confirmation === null) {
        echo json_encode($plan + ['confirm' => $token]), "\n";
        return;
    }
    fixture_check($confirmation === $token, 'stale or mismatched operation');
    if ($action === 'preserve') {
        fixture_append($journal, ['preserved' => $key]);
    } elseif ($action === 'complete') {
        fixture_append($journal, ['complete' => $key, 'id' => $id]);
    } else {
        if ($action !== 'resume-removal') {
            fixture_append($journal, ['removing' => $key]);
        }
        foreach (array_slice(fixture_parts($id), $step, null, true) as $table => $where) {
            if ($state[$table] !== null) {
                $db->query("DELETE FROM cms_$table WHERE $where");
            }
            fixture_check(!$db->query("SELECT 1 FROM cms_$table WHERE $where LIMIT 1")->num_rows, 'incomplete removal');
            fixture_append($journal, ['advanced' => $key, 'step' => ++$step]);
        }
        fixture_append($journal, ['removed' => $key]);
    }
    echo json_encode($plan + ['applied' => true]), "\n";
}
