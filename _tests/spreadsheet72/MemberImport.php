<?php
namespace Extended\Spreadsheet72;

use RuntimeException;

/**
 * Offline MyISAM experiment. One confirmed preference change per request.
 * Only the three disposable non-staff fixtures can be targeted.
 */
final class MemberImport
{
    private const NAMES = [7201 => 'Import72A', 7202 => 'Import72B', 7203 => 'Import72C'];
    private const HEADER = ['ID', 'Username', 'Auto mark read'];
    private const JOURNAL = 'sheet72_import';

    private static function demand(bool $condition, string $code): void
    {
        if (!$condition) {
            throw new RuntimeException($code);
        }
    }

    private static function authorize(int $owner): void
    {
        $db = $GLOBALS['SITE_DB'];
        self::demand($owner === get_member() && !is_guest($owner)
            && has_zone_access($owner, 'adminzone')
            && has_actual_page_access($owner, 'admin_cns_members', 'adminzone')
            && has_privilege($owner, 'mass_import')
            && $db->query_select('f_members', ['id'], ['id' => $owner, 'm_validated' => 1, 'm_is_perm_banned' => 0])
            && $db->query_select('sheet72_import_grants', ['actor'], ['actor' => $owner, 'enabled' => 1]), 'denied');
    }

    private static function target(int $id, string $name): int
    {
        $db = $GLOBALS['SITE_DB'];
        self::demand((self::NAMES[$id] ?? null) === $name && $id !== get_member(), 'target');
        $rows = $db->query_select('f_members', ['m_auto_mark_read', 'm_username'], [
            'id' => $id, 'm_validated' => 1, 'm_is_perm_banned' => 0,
            'm_join_time' => 1234567890, 'm_primary_group' => 4,
        ]);
        self::demand(count($rows) === 1 && $rows[0]['m_username'] === $name
            && !$db->query_select('f_group_members', ['gm_member_id'], ['gm_member_id' => $id])
            && $db->query_select('f_groups', ['id'], ['id' => 4, 'g_is_super_admin' => 0, 'g_is_super_moderator' => 0]), 'conflict');
        $value = (int)$rows[0]['m_auto_mark_read'];
        self::demand(in_array($value, [0, 1], true), 'conflict');
        return $value;
    }

    private static function preview(int $owner, string $path, string $digest, ?string $upload = null): array
    {
        $changes = [];
        $next = 1;
        $last = 0;
        Workbook::read($path, static function (int $n, array $row) use (&$changes, &$next, &$last) {
            self::demand($n === $next++ && $n <= 4 && count($row) === 3, 'shape');
            if ($n === 1) {
                self::demand($row === self::HEADER, 'header');
                return;
            }
            [$raw, $name, $flag] = $row;
            $id = (int)$raw;
            self::demand((string)$id === $raw && $id > $last && in_array($flag, ['0', '1'], true), 'row');
            $last = $id;
            $old = self::target($id, $name);
            if ($old !== (int)$flag) {
                $changes[] = [$id, $name, $old, (int)$flag];
            }
        });
        self::demand($changes !== [] && hash_file('sha256', $path) === $digest, 'no-plan');
        self::authorize($owner);
        $plan = ['actor' => $owner, 'expires' => time() + 600, 'source' => $digest,
            'fields' => self::HEADER, 'changes' => $changes, 'nonce' => bin2hex(random_bytes(16))];
        if ($upload !== null) {
            $plan['upload'] = $upload;
        }
        $body = json_encode($plan, JSON_THROW_ON_ERROR);
        $key = hash('sha256', $body);
        $GLOBALS['SITE_DB']->query_insert(self::JOURNAL, ($upload === null ? [] : ['history' => time() . ' preview']) + ['plan_id' => $key, 'actor' => $owner, 'body' => $body,
            'step_no' => 0, 'stamp' => hash('sha256', $key . ':0')]);
        return ['plan' => $key, 'changes' => $changes, 'expires' => $plan['expires'], 'step' => 0];
    }

    private static function advance(string $key, int $owner, int $step, string $event, ?string &$history): void
    {
        if ($history !== null) {
            $history .= "\n" . time() . ' ' . $event;
        }
        $updated = $GLOBALS['SITE_DB']->query_update(self::JOURNAL, ($history === null ? [] : ['history' => $history]) + [
            'step_no' => $step + 1, 'stamp' => hash('sha256', $key . ':' . ($step + 1)),
        ], ['plan_id' => $key, 'actor' => $owner, 'step_no' => $step,
            'stamp' => hash('sha256', $key . ':' . $step)], '', 1, null, true);
        self::demand((int)$updated === 1, 'journal');
    }

    private static function apply(int $owner, string $digest, string $action, string $key, int $expected, ?string $history = null): array
    {
        $db = $GLOBALS['SITE_DB'];
        self::demand(preg_match('/^[0-9a-f]{64}$/D', $key) === 1, 'plan');
        $rows = $db->query_select(self::JOURNAL, ['body', 'step_no', 'stamp'], ['plan_id' => $key, 'actor' => $owner]);
        self::demand(count($rows) === 1, 'denied');
        $row = $rows[0];
        $step = (int)$row['step_no'];
        self::demand(hash('sha256', $row['body']) === $key
            && hash('sha256', $key . ':' . $step) === $row['stamp'], 'journal');
        $plan = json_decode($row['body'], true, 8, JSON_THROW_ON_ERROR);
        self::demand($plan['actor'] === $owner && $plan['fields'] === self::HEADER
            && isset($plan['upload']) === ($history !== null) && $plan['source'] === $digest && $plan['expires'] > time(), 'stale');
        $changes = $plan['changes'];
        $end = 2 * count($changes);
        self::demand($step >= 0 && $step <= $end, 'journal');
        $current = intdiv($step, 2);
        $pending = ($step % 2) === 1;
        $decision = 'apply';
        // Recheck even completed rows before continuing a partially applied plan.
        foreach ($changes as $i => [$id, $name, $old, $new]) {
            $actual = self::target($id, $name);
            if ($i === $current && $pending) {
                $decision = $actual === $new ? 'accept' : 'retry';
            } else {
                self::demand($actual === ($i < $current ? $new : $old), 'conflict');
            }
        }
        if ($action === 'status' || $step === $end) {
            return ['step' => $step, 'next' => $step === $end ? 'done' : $decision, 'changes' => $changes];
        }
        self::demand($expected === $step && $action === $decision, 'review');
        [$id, $name, $old, $new] = $changes[$current];
        if (!$pending) {
            self::advance($key, $owner, $step, 'intent', $history);
            ++$step;
        }
        self::authorize($owner);
        self::demand(time() < $plan['expires'], 'stale');
        if ($decision !== 'accept') {
            self::demand(self::target($id, $name) === $old, 'conflict');
            // The name comes from the fixed ASCII fixture allowlist, never from SQL input.
            $prefix = $db->get_table_prefix();
            $guard = " AND BINARY m_username='" . self::NAMES[$id] . "'"
                . " AND EXISTS (SELECT 1 FROM " . $prefix . "sheet72_import_grants WHERE actor=" . $owner . " AND enabled=1)"
                . " AND NOT EXISTS (SELECT 1 FROM " . $prefix . "f_group_members WHERE gm_member_id=" . $id . ")"
                . " AND EXISTS (SELECT 1 FROM " . $prefix . "f_groups WHERE id=4 AND g_is_super_admin=0 AND g_is_super_moderator=0)";
            $changed = $db->query_update('f_members', ['m_auto_mark_read' => $new], [
                'id' => $id, 'm_primary_group' => 4, 'm_join_time' => 1234567890,
                'm_validated' => 1, 'm_is_perm_banned' => 0, 'm_auto_mark_read' => $old,
            ], $guard, 1, null, true);
            self::demand((int)$changed === 1, 'conflict');
        }
        self::demand(self::target($id, $name) === $new, 'conflict');
        unset($GLOBALS['FORUM_DRIVER']->MEMBER_ROWS_CACHED[$id], $GLOBALS['MEMBER_CACHE_FIELD_MAPPINGS'][$id]);
        decache('main_members');
        self::advance($key, $owner, $step, $decision, $history);
        return ['step' => $step + 1, 'next' => $step + 1 === $end ? 'done' : 'apply'];
    }

    private static function listing(int $owner): array
    {
        return $GLOBALS['SITE_DB']->query_select(self::JOURNAL,
            ['plan_id', 'step_no', 'history'], ['actor' => $owner], ' ORDER BY history DESC', 16);
    }

    private static function stage(string $dir, int $owner): array
    {
        $file = $_FILES['book'] ?? [];
        self::demand(count($_FILES) === 1 && ($file['error'] ?? null) === UPLOAD_ERR_OK
            && is_string($file['name']) && preg_match('/\.xlsx$/iD', $file['name'])
            && is_uploaded_file($file['tmp_name']) && $file['size'] > 0 && $file['size'] <= 1048576, 'upload');
        $files = glob($dir . '/*.xlsx');
        self::demand(is_array($files) && count($files) < 16
            && count(array_filter($files, static fn ($p) => str_starts_with(basename($p), $owner . '-'))) < 8, 'capacity');
        $upload = $owner . '-' . bin2hex(random_bytes(16)) . '.xlsx';
        $path = $dir . '/' . $upload;
        $out = fopen($path, 'xb');
        self::demand($out !== false, 'stage');
        try {
            try {
                $in = fopen($file['tmp_name'], 'rb');
                self::demand($in && stream_copy_to_stream($in, $out, 1048577) === $file['size']
                    && fflush($out) && chmod($path, 0400), 'stage');
            } finally {
                fclose($out);
            }
            return self::preview($owner, $path, hash_file('sha256', $path), $upload);
        } catch (\Throwable $e) {
            // Preserve the file if a journal insert might have succeeded.
            if (!$GLOBALS['SITE_DB']->query_select(self::JOURNAL, ['plan_id'], ['actor' => $owner],
                " AND body LIKE '%" . $upload . "%'", 1)) {
                unlink($path);
            }
            throw $e;
        }
    }

    private static function admin(string $root, int $owner, string $action, string $key, int $expected): array
    {
        $db = $GLOBALS['SITE_DB'];
        $dir = $root . '/uploads72';
        self::demand(realpath($dir) === $dir && is_dir($dir) && (fileperms($dir) & 0777) === 0700, 'stage');
        $rows = $db->query_select(self::JOURNAL, ['actor', 'body', 'plan_id', 'stamp', 'step_no', 'closed_at', 'history'], null, '', 17);
        self::demand(count($rows) <= 16, 'capacity');
        $selected = null;
        $live = [];
        $blocked = false;
        foreach ($rows as $row) {
            $id = $row['plan_id'];
            $step = (int)$row['step_no'];
            $p = json_decode($row['body'], true, 8, JSON_THROW_ON_ERROR);
            $closed = (int)$row['closed_at'];
            $suffix = $closed ? ':closed:' . $closed : '';
            self::demand(hash('sha256', $row['body']) === $id
                && hash('sha256', $id . ':' . $step . $suffix) === $row['stamp']
                && $p['actor'] === (int)$row['actor'] && $p['fields'] === self::HEADER
                && preg_match('/^' . $p['actor'] . '-[a-f0-9]{32}\.xlsx$/D', $p['upload'])
                && $step <= 2 * count($p['changes']), 'journal');
            $live[$p['upload']] = true;
            if (!$row['closed_at'] && $step % 2 && $id !== $key) {
                $blocked = true;
            }
            if ($id === $key && $p['actor'] === $owner) {
                $selected = [$row, $p];
            }
        }
        if ($action === 'cleanup') {
            foreach ($rows as $r) {
                if ((int)$r['actor'] !== $owner) {
                    continue;
                }
                $p = json_decode($r['body'], true, 8, JSON_THROW_ON_ERROR);
                $step = (int)$r['step_no'];
                if (max((int)$r['closed_at'], $p['expires']) <= time() - 86400
                    && ($r['closed_at'] || !$step || $step === 2 * count($p['changes']))) {
                    $db->query_delete(self::JOURNAL, ['plan_id' => $r['plan_id'], 'actor' => $owner]);
                    self::demand(!$db->query_select(self::JOURNAL, ['plan_id'], ['plan_id' => $r['plan_id']]), 'cleanup');
                    unset($live[$p['upload']]);
                }
            }
            foreach (glob($dir . '/' . $owner . '-*.xlsx') as $path) {
                if (!isset($live[basename($path)]) && preg_match('/^[0-9]+-[a-f0-9]{32}\.xlsx$/D', basename($path))
                    && !is_link($path) && is_file($path) && filemtime($path) <= time() - 86400) {
                    self::demand(unlink($path), 'cleanup');
                }
            }
            return ['next' => 'cleaned'];
        }
        if ($action === 'preview') {
            self::demand(!$blocked && $key === '' && count($rows) < 16, 'review');
            return self::stage($dir, $owner) + ['next' => 'apply'];
        }
        self::demand($selected !== null, 'denied');
        [$row, $p] = $selected;
        $step = (int)$row['step_no'];
        $info = ['plan' => $key, 'step' => $step, 'changes' => $p['changes'], 'expires' => $p['expires']];
        if ($row['closed_at'] || $step === 2 * count($p['changes'])) {
            return $info + ['next' => $row['closed_at'] ? 'closed' : 'done'];
        }
        $path = $dir . '/' . $p['upload'];
        self::demand(is_file($path) && !is_link($path) && filesize($path) <= 1048576
            && hash_file('sha256', $path) === $p['source'], 'input');
        self::demand(!$blocked, 'review');
        if ($p['expires'] <= time()) {
            // Reconcile the observed prefix only. Expired plans can never write preferences.
            $resolution = 'close';
            foreach ($p['changes'] as $i => [$id, $name, $old, $new]) {
                $actual = self::target($id, $name);
                if ($step === 2 * $i + 1) {
                    $resolution = $actual === $new ? 'close_new' : 'close_old';
                } else {
                    self::demand($actual === ($step > 2 * $i ? $new : $old), 'conflict');
                }
            }
            if ($action === 'status') {
                return $info + ['next' => $resolution];
            }
            self::demand($action === $resolution && $expected === $step, 'review');
            self::authorize($owner);
            decache('main_members');
            $now = time();
            $n = $db->query_update(self::JOURNAL, ['closed_at' => $now,
                'stamp' => hash('sha256', $key . ':' . $step . ':closed:' . $now),
                'history' => $row['history'] . "\n" . $now . ' ' . $resolution],
                ['plan_id' => $key, 'actor' => $owner, 'step_no' => $step, 'closed_at' => 0], '', 1, null, true);
            self::demand((int)$n === 1, 'journal');
            return $info + ['next' => 'closed'];
        }
        return self::apply($owner, $p['source'], $action, $key, $expected, $row['history']) + $info;
    }

    public static function request(string $action, string $key, int $expected, string $token, bool $admin = false): array
    {
        $base = get_file_base();
        $root = dirname($base);
        $db = $GLOBALS['SITE_DB'];
        self::demand(PHP_SAPI === 'fpm-fcgi' && getenv('SHEET72_IMPORT_ROOT') === $root
            && str_starts_with(basename($root), 'import.') && get_option('site_closed') === '1'
            && get_db_site() === 'fresh_rehearsal' && !addon_installed('excel_support')
            && $db->query_value_if_there('SELECT @@skip_networking')
            && $db->query_value_if_there('SELECT @@datadir') === $root . '/db/', 'offline');
        $owner = get_member();
        self::authorize($owner);
        if ($admin && $action === 'history' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            return self::listing($owner);
        }
        require_code('csrf_filter');
        self::demand($_SERVER['REQUEST_METHOD'] === 'POST' && $token !== '', 'csrf');
        $proof = $db->query_select('post_tokens', ['token', 'generation_time'], [
            'token' => $token, 'member_id' => $owner, 'session_id' => get_session_id(),
        ]);
        self::demand(count($proof) === 1 && $proof[0]['token'] === $token
            && (int)$proof[0]['generation_time'] >= time() - 600, 'csrf');
        check_csrf_token($token);
        $lock = fopen($base, 'rb');
        self::demand($lock && flock($lock, LOCK_SH | LOCK_NB), 'busy');
        try {
            clearstatcache();
            foreach (['sheet72-maintenance.tmp', 'upgrader.tmp', 'upgrader.cms.tmp'] as $file) {
                $p = $base . '/data_custom/' . $file;
                self::demand(!file_exists($p) && !is_link($p), 'maintenance');
            }
            self::demand((int)$db->query_value_if_there("SELECT GET_LOCK('sheet72_import',0)") === 1, 'busy');
            try {
                if ($admin) {
                    return self::admin($root, $owner, $action, $key, $expected);
                }
                $path = $root . '/input.xlsx';
                self::demand(is_file($path) && !is_link($path) && ($size = filesize($path)) !== false && $size <= 1048576, 'input');
                $digest = hash_file('sha256', $path);
                self::demand(is_string($digest), 'input');
                // A second plan must never bypass an unresolved write in this single-slot fixture.
                $pending = $db->query_select(self::JOURNAL, ['plan_id'], null, 'WHERE MOD(step_no,2)=1', 2);
                self::demand(!$pending || ($action !== 'preview' && count($pending) === 1
                    && $pending[0]['plan_id'] === $key), 'review');
                if ($action === 'preview') {
                    self::demand(count($db->query_select(self::JOURNAL, ['plan_id'], null, '', 16)) < 16, 'capacity');
                    return self::preview($owner, $path, $digest);
                }
                return self::apply($owner, $digest, $action, $key, $expected);
            } finally {
                $db->query_value_if_there("SELECT RELEASE_LOCK('sheet72_import')");
            }
        } finally {
            fclose($lock);
        }
    }
}
