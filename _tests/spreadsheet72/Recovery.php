<?php
namespace Extended\Packaged72;

/** Offline MariaDB only. Only this dispatcher may execute durable spreadsheet requests. */
final class Recovery
{
    private const MIGRATION = 'sheet72_pack_migration';
    private const CLAIM = 'sheet72_pack_claim';
    private const GRANTS = 'sheet72_pack_grants';
    private const JOBS = 'sheet72_pack_jobs';

    private static function exclusive(callable $work)
    {
        $db = $GLOBALS['SITE_DB'];
        if (PHP_SAPI !== 'fpm-fcgi' || !getenv('SHEET72') || get_option('site_closed') !== '1'
            || addon_installed('excel_support') || !$db->query_value_if_there('SELECT @@skip_networking')) {
            throw new \RuntimeException('Expected offline installation');
        }
        if ((int)$db->query_value_if_there("SELECT GET_LOCK('sheet72_pack',0)") !== 1) {
            return 'busy';
        }
        try {
            return $work($db);
        } finally {
            $db->query_value_if_there("SELECT RELEASE_LOCK('sheet72_pack')");
        }
    }

    private static function marker($db, string $name): ?string
    {
        return $db->query_select_value_if_there('values', 'the_value', ['the_name' => $name]);
    }

    private static function record($db, string $name, ?string $value): void
    {
        $key = ['the_name' => $name];
        if ($value === null) {
            $db->query_delete('values', $key);
        } elseif (self::marker($db, $name) === null) {
            $db->query_insert('values', $key + ['the_value' => $value, 'date_and_time' => time()]);
        } else {
            $db->query_update('values', ['the_value' => $value, 'date_and_time' => time()], $key);
        }
    }

    private static function ensure(bool $ok): void
    {
        if (!$ok) {
            throw new \RuntimeException('Unexpected spreadsheet recovery state');
        }
    }

    public static function migrate(int $from, int $to): void
    {
        $result = self::exclusive(function ($db) use ($from, $to) {
            self::ensure(in_array([$from, $to], [[0,1], [0,2], [1,2]], true));
            $plan = $from . '-' . $to;
            $pending = self::marker($db, self::MIGRATION);
            if ($pending === null) {
                foreach ($from ? [self::JOBS] : [self::GRANTS, self::JOBS] as $table) {
                    self::ensure(!$db->table_exists($table, true)
                        && !$db->query_select('db_meta', ['m_name'], ['m_table' => $table])
                        && !$db->query_select('db_meta_indices', ['i_name'], ['i_table' => $table]));
                }
                self::record($db, self::MIGRATION, $plan);
            } else {
                self::ensure($pending === $plan);
            }
            self::table($db, self::GRANTS, ['owner_id' => '*MEMBER', 'enabled' => 'BINARY'], !$from);
            if ($to === 2) {
                self::table($db, self::JOBS, ['id' => '*AUTO', 'owner_id' => 'MEMBER',
                    'job_state' => 'ID_TEXT', 'job_payload' => 'LONG_TEXT', 'expires_at' => 'TIME'], true);
                self::index($db, 'owner_jobs', ['owner_id', 'id']);
                self::index($db, 'expiry', ['job_state', 'expires_at']);
            }
            return 'complete';
        });
        self::ensure($result === 'complete');
    }

    public static function finish(int $version, array $paths): void
    {
        $result = self::exclusive(function ($db) use ($version, $paths) {
            $pending = self::marker($db, self::MIGRATION);
            $addon = ['addon_name' => 'sheet72_pack'];
            self::ensure($pending === null || in_array($pending, $version === 1 ? ['0-1'] : ['0-2', '1-2'], true));
            self::ensure((int)$db->query_select_value_if_there('modules', 'module_version',
                ['module_the_name' => 'admin_sheet72_pack']) === $version);
            $info = read_addon_info('sheet72_pack');
            sort($paths);
            sort($info['files']);
            self::ensure($info['files'] === $paths && count($paths) === ($version === 1 ? 5 : 9));
            foreach ($paths as $path) {
                self::ensure(is_file(get_file_base() . '/' . $path));
                foreach ($db->query_select('addons_files', ['addon_name'], ['filename' => $path]) as $owner) {
                    self::ensure($owner['addon_name'] === 'sheet72_pack');
                }
            }
            if (!$db->query_select('addons', ['addon_name'], $addon)) {
                // A registry file alone makes Core try an upgrade on fresh retry.
                self::ensure($pending === '0-' . $version
                    && !$db->query_select('addons_files', ['filename'], $addon)
                    && !$db->query_select('addons_dependencies', ['addon_name'], $addon));
                reinstall_addon_soft('sheet72_pack');
            }
            $registered = array_column($db->query_select('addons_files', ['filename'], $addon), 'filename');
            sort($registered);
            self::ensure($registered === $paths);
            if ($pending !== null) {
                self::record($db, self::MIGRATION, null);
            }
            return 'complete';
        });
        self::ensure($result === 'complete');
    }

    private const BRIDGE = 'sheet72_pack_bridge';

    /** The job is the durable request. A crash before queue insertion loses no filter. */
    public static function enqueue(int $owner, bool $optIn): int
    {
        self::ensure(\Hook_task_sheet72_pack::allowed($owner));
        $db = $GLOBALS['SITE_DB'];
        self::ensure(self::marker($db, self::MIGRATION) === null);
        return $db->query_insert(self::JOBS, [
            'owner_id' => $owner, 'job_state' => $optIn ? 'queued_in' : 'queued_all',
            'job_payload' => '', 'expires_at' => 0,
        ], true);
    }

    private const CURSOR = 'sheet72_pack_last_owner';
    private static ?array $active = null;

    public static function owns(int $owner, int $id, bool $optIn): bool
    {
        return self::$active === [$owner, $id, $optIn];
    }

    /** Park only the affected request. Leave unfamiliar Core rows available for inspection. */
    private static function conflict($db, array $job, string $expected, ?string $marker): string
    {
        if ($marker !== null) {
            self::record($db, 'sheet72_pack_review_' . $job['id'], $marker);
        }
        $db->query_update(self::JOBS, ['job_state' => 'blocked_' . substr($expected, 7)],
            $job + ['job_state' => $expected], '', 1);
        self::record($db, self::BRIDGE, null);
        return 'changed';
    }

    /** One turn per owner, oldest queued request first. A live claim has bounded priority. */
    private static function bridge($db): string
    {
        $limit = get_param_string('limit_hook', '');
        $mixed = $limit === '' && getenv('SHEET72_MIXED') === 'synthetic'
            && !array_diff(array_keys(find_all_hooks('systems', 'cron')), ['tasks', 'lease72', 'before72', 'sheet72_pack', 'zafter72']);
        if ((!$mixed && $limit !== 'sheet72_pack') || get_param_integer('force', 0) !== 0 || self::$active !== null) {
            return 'disabled';
        }
        $marker = self::marker($db, self::BRIDGE);
        if ($marker === null) {
            $last = (int)self::marker($db, self::CURSOR);
            $jobs = $db->query_select(self::JOBS, ['id', 'owner_id', 'job_state'], null,
                "WHERE BINARY job_state IN ('queued_in','queued_all') ORDER BY (owner_id>" . $last . ") DESC,owner_id,id", 1);
            if (!$jobs) {
                return 'idle';
            }
            $id = (int)$jobs[0]['id'];
            $owner = (int)$jobs[0]['owner_id'];
            $optIn = $jobs[0]['job_state'] === 'queued_in';
            $tries = 0;
            $ref = bin2hex(random_bytes(16));
        } else {
            self::ensure((bool)preg_match('/^([1-9]\d*):([1-9]\d*):([01]):([0-3]):([a-f0-9]{32})$/D', $marker, $m));
            $id = (int)$m[1];
            $owner = (int)$m[2];
            $optIn = $m[3] === '1';
            $tries = (int)$m[4];
            $ref = $m[5];
        }
        self::record($db, self::CURSOR, (string)$owner);
        $job = ['id' => $id, 'owner_id' => $owner];
        $state = $db->query_select_value_if_there(self::JOBS, 'job_state', $job);
        $expected = $optIn ? 'queued_in' : 'queued_all';
        $key = ['t_hook' => 'sheet72_pack', 't_title' => 'Spreadsheet export #' . $id];
        $args = serialize([$owner, $id, $optIn]);
        $rows = $db->query_select('task_queue', ['*'], $key, '', 2);
        if ($marker !== null) {
            $refs = $db->query_select('task_queue', ['id'], ['t_secure_ref' => $ref], '', 2);
            if (array_column($refs, 'id') !== array_column($rows, 'id')) {
                return self::conflict($db, $job, $expected, $marker);
            }
        }
        if ($rows) {
            $row = $rows[0];
            if (count($rows) !== 1 || $marker === null || $row['t_args'] !== $args
                || (int)$row['t_member_id'] !== $owner || $row['t_secure_ref'] !== $ref
                || (int)$row['t_locked'] !== 1 || (int)$row['t_send_notification'] !== 0
                || $row['t_hook'] !== $key['t_hook'] || $row['t_title'] !== $key['t_title']) {
                return self::conflict($db, $job, $expected, $marker);
            }
        }
        if ($state !== $expected && !in_array($state, ['ready', 'denied', 'failed', 'too_large', 'expired'], true)) {
            return self::conflict($db, $job, $expected, $marker);
        }
        if ($state !== $expected || $tries === 3) {
            if ($state === $expected) {
                $db->query_update(self::JOBS, ['job_state' => 'failed'], $job + ['job_state' => $expected]);
            }
            if ($rows) {
                $db->query_delete('task_queue', $key + ['id' => $row['id'], 't_secure_ref' => $ref], '', 1);
            }
            self::record($db, self::BRIDGE, null);
            return 'acknowledged';
        }
        $prefix = $id . ':' . $owner . ':' . (int)$optIn . ':';
        if ($marker === null) {
            self::record($db, self::BRIDGE, $prefix . '0:' . $ref);
        }
        if (!$rows) {
            // Generic cron and direct dispatch both skip locked tasks.
            $row = $key + ['t_args' => $args, 't_member_id' => $owner, 't_secure_ref' => $ref,
                't_send_notification' => 0, 't_locked' => 1];
            $row['id'] = $db->query_insert('task_queue', $row, true);
        }
        self::record($db, self::BRIDGE, $prefix . ($tries + 1) . ':' . $ref);
        // Core's generic runner creates a confirmed session and changes request-wide limits.
        // This private task has no notifications. Run the validated tuple without creating a session.
        require_code('files');
        require_code('hooks/systems/tasks/sheet72_pack');
        $previous = $GLOBALS['MEMBER_CACHED'];
        try {
            $GLOBALS['MEMBER_CACHED'] = $owner;
            self::$active = [$owner, $id, $optIn];
            (new \Hook_task_sheet72_pack())->run($owner, $id, $optIn);
        } finally {
            self::$active = null;
            $GLOBALS['MEMBER_CACHED'] = $previous;
        }
        $db->query_delete('task_queue', $key + ['id' => $row['id'], 't_secure_ref' => $ref,
            't_member_id' => $owner, 't_locked' => 1, 't_send_notification' => 0, 't_args' => $args], '', 1);
        self::record($db, self::BRIDGE, null);
        return 'processed';
    }

    private static function table($db, string $table, array $fields, bool $create): void
    {
        $key = ['m_table' => $table];
        $meta = array_column($db->query_select('db_meta', ['m_name', 'm_type'], $key), 'm_type', 'm_name');
        self::ensure(!array_diff_assoc($meta, $fields));
        if (!$db->table_exists($table, true)) {
            self::ensure($create);
            // Core records column metadata before issuing CREATE TABLE.
            if ($meta) {
                $db->query_delete('db_meta', $key);
            }
            $db->create_table($table, $fields);
            $meta = array_column($db->query_select('db_meta', ['m_name', 'm_type'], $key), 'm_type', 'm_name');
        }
        self::ensure($meta == $fields);
        $full = $db->get_table_prefix() . $table;
        $columns = $db->query('SHOW COLUMNS FROM ' . $full);
        self::ensure(array_column($columns, 'Field') === array_keys($fields));
        $types = ['*AUTO' => 'int unsigned', '*MEMBER' => 'int', 'MEMBER' => 'int',
            'ID_TEXT' => 'varchar(80)', 'LONG_TEXT' => 'longtext', 'TIME' => 'int unsigned', 'BINARY' => 'tinyint'];
        foreach ($columns as $column) {
            $type = $fields[$column['Field']];
            self::ensure(preg_replace('/^(tinyint|int)\(\d+\)/', '$1', $column['Type']) === $types[$type]
                && $column['Null'] === 'NO' && ($column['Key'] === 'PRI') === str_starts_with($type, '*')
                && $column['Extra'] === ($type === '*AUTO' ? 'auto_increment' : ''));
        }
    }

    private static function index($db, string $name, array $fields): void
    {
        $key = ['i_table' => self::JOBS, 'i_name' => $name];
        $meta = $db->query_select_value_if_there('db_meta_indices', 'i_fields', $key);
        self::ensure($meta === null || $meta === implode(',', $fields));
        $read = static function () use ($db, $name) {
            $rows = $db->query('SHOW INDEX FROM ' . $db->get_table_prefix() . self::JOBS);
            $actual = [];
            foreach ($rows as $row) {
                if ($row['Key_name'] === $name) {
                    self::ensure((int)$row['Non_unique'] === 1 && $row['Sub_part'] === null);
                    $actual[(int)$row['Seq_in_index']] = $row['Column_name'];
                }
            }
            ksort($actual);
            return array_values($actual);
        };
        if (!$read()) {
            // A metadata-only index makes Core skip CREATE INDEX on retry.
            if ($meta !== null) {
                $db->query_delete('db_meta_indices', $key + ['i_fields' => $meta]);
            }
            $db->create_index(self::JOBS, $name, $fields);
        }
        self::ensure($read() === $fields && $db->query_select_value_if_there('db_meta_indices', 'i_fields', $key) === implode(',', $fields));
    }

    /** Run one validated task per private tick. Never unlock unknown Core claims. */
    public static function tick(): string
    {
        if (!in_array(getenv('SHEET72_DISPATCH'), ['exclusive', 'cron'], true)) {
            return 'disabled';
        }
        return self::exclusive(function ($db) {
            if (self::marker($db, self::MIGRATION) !== null) {
                return 'migrating';
            }
            if (getenv('SHEET72_DISPATCH') === 'cron') {
                return self::bridge($db);
            }
            $claim = self::marker($db, self::CLAIM);
            $where = ['t_hook' => 'sheet72_pack', 't_send_notification' => 0];
            $attempt = 0;
            if ($claim !== null) {
                self::ensure((bool)preg_match('/^([1-9][0-9]*):([1-3]):([a-f0-9]{64})$/D', $claim, $parts));
                $where['id'] = (int)$parts[1];
                $attempt = (int)$parts[2];
            } else {
                $where['t_locked'] = 0;
            }
            $rows = $db->query_select('task_queue', ['*'], $where, ' ORDER BY id', 1);
            if (!$rows) {
                if ($claim !== null) {
                    if ($db->query_select('task_queue', ['id'], ['id' => $where['id']])) {
                        return 'changed';
                    }
                    self::record($db, self::CLAIM, null);
                }
                return 'idle';
            }
            $row = $rows[0];
            $args = @unserialize($row['t_args'], ['allowed_classes' => false, 'max_depth' => 2]);
            if (!is_array($args) || !array_is_list($args) || count($args) !== 3 || !is_int($args[0])
                || $args[0] !== (int)$row['t_member_id'] || !is_int($args[1]) || !is_bool($args[2])
                || serialize($args) !== $row['t_args'] || $row['t_hook'] !== 'sheet72_pack') {
                return 'invalid';
            }
            $fingerprint = hash('sha256', $row['t_args'] . ':' . $row['t_secure_ref']);
            if ($attempt && $parts[3] !== $fingerprint) {
                return 'changed';
            }
            $job = ['id' => $args[1], 'owner_id' => $args[0]];
            $state = $db->query_select_value_if_there(self::JOBS, 'job_state', $job);
            if ($state === null) {
                return 'missing';
            }
            $key = ['id' => $row['id'], 't_hook' => 'sheet72_pack', 't_member_id' => $args[0],
                't_send_notification' => 0, 't_locked' => $row['t_locked']];
            if ($state !== 'waiting' || $attempt >= 3) {
                if ($state === 'waiting') {
                    $db->query_update(self::JOBS, ['job_state' => 'failed'], $job + ['job_state' => 'waiting']);
                }
                $db->query_delete('task_queue', $key, '', 1);
                self::record($db, self::CLAIM, null);
                return $state === 'waiting' ? 'exhausted' : 'acknowledged';
            }
            self::record($db, self::CLAIM, $row['id'] . ':' . ($attempt + 1) . ':' . $fingerprint);
            $db->query_update('task_queue', ['t_locked' => 1], $key, '', 1);
            require_code('tasks');
            require_code('files');
            require_code('notifications');
            execute_task_background($row);
            self::record($db, self::CLAIM, null);
            return $attempt ? 'retried' : 'processed';
        });
    }
}
