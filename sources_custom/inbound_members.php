<?php
namespace Extended\InboundMembers;

/**
 * Manual immutable snapshot adapter. Only the site operator supplies identity links.
 * All workers must use the same local application directory.
 */
final class Review
{
    public const TABLE = 'inbound_reviews';

    public static function allowed(): bool
    {
        $id = get_member();
        return get_forum_type() === 'cns' && !is_guest($id)
            && get_param_string('keep_su', '') === '' && get_value('user_sync_enabled') !== '1'
            && $GLOBALS['FORUM_DRIVER']->is_super_admin($id)
            && $GLOBALS['SITE_DB']->query_select_value_if_there('addons', 'addon_name',
                ['addon_name'=>'inbound_members']) === 'inbound_members'
            && has_zone_access($id, 'adminzone')
            && has_actual_page_access($id, 'admin_cns_members', 'adminzone')
            && has_actual_page_access($id, 'admin_inbound_members', 'adminzone')
            && $GLOBALS['FORUM_DB']->query_select_value_if_there('f_members', 'id',
                ['id'=>$id, 'm_validated'=>1, 'm_is_perm_banned'=>0]) !== null;
    }

    private static function check($ok, string $message): void
    {
        if (!$ok) {
            throw new \DomainException($message);
        }
    }

    private static function key($value): bool
    {
        return is_string($value) && preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.:-]{0,63}\z/', $value) === 1;
    }

    public static function configuration(): array
    {
        $config = $GLOBALS['SITE_INFO']['inbound_members'] ?? [];
        self::check(is_array($config) && self::key($config['source'] ?? null)
            && is_array($config['links'] ?? null) && count($config['links']) > 0, 'No source configured.');
        $members = $links = [];
        foreach ($config['links'] as $link) {
            self::check(is_array($link) && count($link) === 3 && self::key($link[0] ?? null)
                && is_int($link[1] ?? null) && $link[1] > 0 && is_int($link[2] ?? null) && $link[2] > 0
                && !isset($members[$link[1]]) && !isset($links['#'.$link[0]]), 'Invalid or ambiguous identity configuration.');
            $members[$link[1]] = true;
            $links['#'.$link[0]] = [$link[1], $link[2]];
        }
        return [$config['source'], $links];
    }

    public static function parse(string $input, string $source, array $zones): array
    {
        self::check(strlen($input) <= 16384, 'Snapshot too large.');
        $lines = explode("\n", str_replace("\r\n", "\n", rtrim($input, "\r\n")));
        $header = explode('|', array_shift($lines));
        self::check(count($header) === 3 && $header[0] === $source && preg_match('/\A[1-9][0-9]{0,8}\z/', $header[1])
            && count($lines) > 0 && count($lines) <= 100 && $header[2] === strval(count($lines)), 'Check source, revision and row count.');
        $rows = [];
        foreach ($lines as $line) {
            $parts = explode('|', $line);
            self::check(count($parts) === 2 && self::key($parts[0]) && isset($zones[$parts[1]])
                && !isset($rows['#'.$parts[0]]), 'Invalid identifier, duplicate row or unsupported time zone.');
            $rows['#'.$parts[0]] = $parts[1];
        }
        return [intval($header[1]), $rows];
    }

    private static function target(int $id, int $joined): ?array
    {
        $forum = $GLOBALS['FORUM_DRIVER'];
        $rows = $GLOBALS['FORUM_DB']->query_select('f_members',
            ['id','m_join_time','m_timezone_offset','m_primary_group','m_on_probation_until'],
            ['id'=>$id,'m_join_time'=>$joined,'m_validated'=>1,'m_is_perm_banned'=>0,'m_validated_email_confirm_code'=>''], '', 1);
        if (empty($rows) || is_guest($id) || get_member() === $id || $rows[0]['m_on_probation_until'] > time()
            || $forum->is_super_admin($id) || $forum->is_staff($id, true)) {
            return null;
        }
        return $rows[0];
    }

    private static function latest(int $member): ?array
    {
        $rows = $GLOBALS['SITE_DB']->query_select(self::TABLE, ['*'], ['ir_member'=>$member], 'ORDER BY ir_revision DESC', 1);
        return $rows[0] ?? null;
    }

    private static function moved(string $source, string $external, int $id): bool
    {
        // SQL collations may ignore case. Compare opaque identifiers exactly in PHP.
        $rows = $GLOBALS['SITE_DB']->query_select(self::TABLE, ['DISTINCT ir_member','ir_source','ir_external'],
            ['ir_source'=>$source,'ir_external'=>$external]);
        foreach ($rows as $row) {
            if ($row['ir_source'] === $source && $row['ir_external'] === $external && (int)$row['ir_member'] !== $id) {
                return true;
            }
        }
        return false;
    }

    private static function serial(callable $work)
    {
        self::check(self::allowed(), 'Administrator access required.');
        $lock = @fopen(__FILE__, 'rb');
        self::check($lock !== false, 'Review lock unavailable.');
        try {
            self::check(flock($lock, LOCK_EX | LOCK_NB), 'Another review is running.');
            require_code('temporal');
            return $work(self::configuration(), get_timezone_list());
        } finally {
            fclose($lock);
        }
    }

    public static function preview(string $input): array
    {
        return self::serial(function ($config, $zones) use ($input) {
            [$source, $links] = $config;
            [$revision, $rows] = self::parse($input, $source, $zones);
            $counts = ['pending'=>0, 'unchanged'=>0, 'unlinked'=>0, 'held'=>0, 'previous'=>0];
            foreach ($rows as $key=>$zone) {
                if (!isset($links[$key])) {
                    $counts['unlinked']++;
                    continue;
                }
                [$id, $joined] = $links[$key];
                $row = self::target($id, $joined);
                $prior = self::latest($id);
                $external = substr($key, 1);
                if ($row === null || self::moved($source, $external, $id) || !isset($zones[$row['m_timezone_offset']])
                    || ($prior && ($prior['ir_source'] !== $source || $prior['ir_external'] !== $external
                        || $prior['ir_joined'] !== $joined || in_array($prior['ir_state'], ['applying','undoing','uncertain'], true)))) {
                    $counts['held']++;
                    continue;
                }
                if ($prior && $revision <= $prior['ir_revision']) {
                    $conflict = $revision === $prior['ir_revision'] && $zone !== $prior['ir_new'];
                    if ($conflict && $prior['ir_state'] === 'pending') {
                        self::move($prior, 'conflict');
                    }
                    $counts[$conflict ? 'held' : 'previous']++;
                    continue;
                }
                $state = $zone === $row['m_timezone_offset'] ? 'unchanged' : 'pending';
                if ($prior && $prior['ir_state'] === 'pending') {
                    self::move($prior, 'superseded');
                }
                $GLOBALS['SITE_DB']->query_insert(self::TABLE, [
                    'ir_id'=>bin2hex(random_bytes(16)), 'ir_member'=>$id, 'ir_joined'=>$joined,
                    'ir_source'=>$source, 'ir_external'=>$external, 'ir_revision'=>$revision,
                    'ir_before'=>$row['m_timezone_offset'], 'ir_new'=>$zone, 'ir_group'=>$row['m_primary_group'],
                    'ir_state'=>$state, 'ir_creator'=>get_member(), 'ir_created'=>time(),
                    'ir_actor'=>null, 'ir_decided'=>null, 'ir_undo_by'=>null, 'ir_undo_at'=>null,
                ]);
                $counts[$state]++;
            }
            return $counts;
        });
    }

    private static function move(array $row, string $state, array $extra = []): void
    {
        $n = $GLOBALS['SITE_DB']->query_update(self::TABLE, ['ir_state'=>$state]+$extra,
            ['ir_id'=>$row['ir_id'],'ir_state'=>$row['ir_state']], '', null, null, true);
        self::check($n === 1, 'Review state changed. Reload before continuing.');
    }

    private static function invalidate(int $id): void
    {
        unset($GLOBALS['FORUM_DRIVER']->MEMBER_ROWS_CACHED[$id], $GLOBALS['MEMBER_CACHE_FIELD_MAPPINGS'][$id],
            $GLOBALS['TIMEZONE_MEMBER_CACHE'][$id]);
        require_code('caches');
        decache('main_members');
    }

    public static function decide(string $ticket, string $action, bool $confirmed, string $observed = ''): string
    {
        self::check($confirmed && preg_match('/\A[0-9a-f]{32}\z/', $ticket)
            && in_array($action, ['apply','reject','undo','resolve'], true), 'Explicit review confirmation required.');
        return self::serial(function ($config, $zones) use ($ticket, $action, $observed) {
            $db = $GLOBALS['SITE_DB'];
            $rows = $db->query_select(self::TABLE, ['*'], ['ir_id'=>$ticket], '', 1);
            $row = $rows[0] ?? null;
            $undo = $action === 'undo';
            $resolve = $action === 'resolve';
            self::check($row && ($resolve ? in_array($row['ir_state'], ['applying','undoing','uncertain'], true)
                : $row['ir_state'] === ($undo ? 'applied' : 'pending')), 'Decision no longer available.');
            $id = $row['ir_member'];
            $actor = $undo ? ['ir_undo_by'=>get_member(),'ir_undo_at'=>time()] : ['ir_actor'=>get_member(),'ir_decided'=>time()];
            if ($action === 'reject') {
                self::move($row, 'rejected', $actor);
                return 'rejected';
            }
            self::check(self::latest($id)['ir_id'] === $ticket && ($resolve || $undo || $row['ir_created'] + 1800 > time()),
                'Superseded or expired. Preview a newer revision.');
            self::check($config[0] === $row['ir_source']
                && !self::moved($config[0], $row['ir_external'], $id)
                && ($config[1]['#'.$row['ir_external']] ?? []) === [$id,$row['ir_joined']], 'Identity link changed.');
            [$from,$to] = $undo ? [$row['ir_new'],$row['ir_before']] : [$row['ir_before'],$row['ir_new']];
            $member = self::target($id, $row['ir_joined']);
            if ($resolve) {
                self::check(array_key_exists('ir_observed', $row) && $member && isset($zones[$observed])
                    && $member['m_timezone_offset'] === $observed && $member['m_primary_group'] === $row['ir_group'],
                    'Verify the current time zone, eligibility and module upgrade before resolving.');
                // A stopped worker may have missed cache invalidation. Never repeat the account write.
                self::invalidate($id);
                self::move($row, 'resolved', [
                    'ir_observed'=>$observed, 'ir_interrupted'=>$row['ir_state'],
                    'ir_resolver'=>get_member(), 'ir_resolved'=>time(),
                ]);
                return 'resolved';
            }
            self::check($member && $member['m_timezone_offset'] === $from && $member['m_primary_group'] === $row['ir_group']
                && isset($zones[$from], $zones[$to]), 'Account changed or protected. No change applied.');
            $claim = $undo ? 'undoing' : 'applying';
            self::move($row, $claim, $actor);
            $row['ir_state'] = $claim;
            // On interruption keep the claim. Never infer success or retry a possibly completed write.
            $n = $GLOBALS['FORUM_DB']->query_update('f_members', ['m_timezone_offset'=>$to], [
                'id'=>$id,'m_join_time'=>$row['ir_joined'],'m_timezone_offset'=>$from,
                'm_primary_group'=>$row['ir_group'],'m_validated'=>1,'m_is_perm_banned'=>0,
                'm_validated_email_confirm_code'=>'','m_on_probation_until'=>$member['m_on_probation_until'],
            ], '', null, null, true);
            self::invalidate($id);
            $after = self::target($id, $row['ir_joined']);
            $state = $n === 1 && $after && $after['m_timezone_offset'] === $to ? ($undo ? 'reverted' : 'applied') : 'uncertain';
            self::move($row, $state);
            return $state;
        });
    }
}
