<?php
// Private fixture only. No installer, notification attachment or public download path.
class Hook_task_sheet72
{
    public static function allowed(int $owner): bool
    {
        $db = $GLOBALS['SITE_DB'];
        return PHP_SAPI === 'fpm-fcgi' && getenv('SHEET72') !== false
            && get_option('site_closed') === '1' && !addon_installed('excel_support')
            && $db->query_value_if_there('SELECT @@skip_networking')
            && $owner === get_member() && !is_guest($owner)
            && $GLOBALS['FORUM_DB']->query_select_value_if_there('f_members', 'id', [
                'id' => $owner, 'm_validated' => 1, 'm_is_perm_banned' => 0,
            ]) !== null
            && has_zone_access($owner, 'adminzone')
            && has_actual_page_access($owner, 'admin_cns_members', 'adminzone')
            && $db->query_select_value_if_there('sheet72_grants', 'owner_id', ['owner_id' => $owner, 'enabled' => 1]) !== null;
    }

    private static function generate(int $owner, bool $optIn)
    {
        if (!self::allowed($owner)) {
            return null;
        }
        require_once dirname(get_file_base()) . '/task72.php';
        require_once get_file_base() . '/sources_custom/sheet72_workbook.php';
        require_once dirname(get_file_base()) . '/Download72.php';
        require_code('cns_members');
        require_code('cns_groups');
        require_lang('cns');
        $task = new Hook_task_download_member_csv();
        [, $path] = $task->run($optIn, 'csv', '', ['ID', 'Username'], [], 'ID')[1];
        $input = null;
        try {
            $input = fopen($path, 'rb');
            if (!$input) {
                throw new RuntimeException('CSV unavailable');
            }
            [$file] = \Extended\Spreadsheet72\MemberExport::prepareDownload($input);
            try {
                return self::readSpool($file);
            } finally {
                fclose($file);
            }
        } finally {
            if (is_resource($input)) {
                fclose($input);
            }
            // Only the unique temporary file returned by this invocation.
            if (getenv('SHEET72_CLEANUP') === 'apply' && !unlink($path)) {
                throw new RuntimeException('Temporary CSV cleanup failed');
            }
        }
    }

    /** Read a completed, rewound pilot workbook without emitting partial bytes. */
    public static function readSpool($file): string
    {
        $size = fstat($file)['size'];
        if ($size < 1) {
            throw new RuntimeException('Empty workbook');
        }
        if ($size > 1048576) {
            throw new OverflowException('Pilot size limit');
        }
        $bytes = stream_get_contents($file);
        if ($bytes === false || strlen($bytes) !== $size) {
            throw new RuntimeException('Incomplete workbook');
        }
        return $bytes;
    }

    // Run from the isolated scheduler. Expired payloads become inaccessible
    // independently of cleanup. Retain job metadata for the acceptance log.
    public static function expire(): int
    {
        $db = $GLOBALS['SITE_DB'];
        if (PHP_SAPI !== 'fpm-fcgi' || !getenv('SHEET72') || get_option('site_closed') !== '1'
            || !$db->query_value_if_there('SELECT @@skip_networking')) {
            throw new RuntimeException('Expected offline pilot');
        }
        $end = ' AND expires_at<=' . strval(time());
        $where = ['state' => 'ready'];
        $count = (int)$db->query_select_value('sheet72_jobs', 'COUNT(*)', $where, $end);
        if ($count && getenv('SHEET72_CLEANUP') === 'apply') {
            $db->query_update('sheet72_jobs', ['state' => 'expired', 'payload' => ''], $where, $end);
        }
        return $count;
    }

    public function run(int $owner, int $id, bool $optIn)
    {
        $db = $GLOBALS['SITE_DB'];
        $where = ['id' => $id, 'owner_id' => $owner, 'state' => 'waiting'];
        if ($db->query_select_value_if_there('sheet72_jobs', 'id', $where) === null) {
            return null;
        }
        $update = ['state' => 'denied'];
        try {
            $bytes = self::generate($owner, $optIn);
            if ($bytes !== null && self::allowed($owner)) {
                $update = ['state' => 'ready', 'payload' => base64_encode($bytes), 'expires_at' => time() + 600];
            }
        } catch (OverflowException $e) {
            $update = ['state' => 'too_large'];
        } catch (Throwable $e) {
            $update = ['state' => 'failed'];
        }
        $db->query_update('sheet72_jobs', $update, $where, '', 1);
        return null;
    }

    public static function download(int $owner, ?int $id, bool $optIn)
    {
        if (!self::allowed($owner)) {
            return false;
        }
        if ($id === null) {
            $bytes = self::generate($owner, $optIn);
        } else {
            $rows = $GLOBALS['SITE_DB']->query_select('sheet72_jobs', ['payload'], [
                'id' => $id, 'owner_id' => $owner, 'state' => 'ready',
            ], ' AND expires_at>' . strval(time()), 1);
            $bytes = isset($rows[0]) ? base64_decode($rows[0]['payload'], true) : false;
        }
        if (!$bytes || !self::allowed($owner)) {
            return false;
        }
        cms_ob_end_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="members-' . date('Y-m-d') . '.xlsx"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        $GLOBALS['SCREEN_TEMPLATE_CALLED'] = '';
        exit;
    }
}
