<?php
namespace Extended\Spreadsheet72;

/**
 * Offline MariaDB pilot only. All dispatchers must take the same session
 * lock. Never combine this with independent tasks.php or cron dispatch.
 */
final class PilotScheduler
{
    public static function tick(): string
    {
        $db = $GLOBALS['SITE_DB'];
        if (PHP_SAPI !== 'fpm-fcgi' || !getenv('SHEET72') || get_option('site_closed') !== '1'
            || addon_installed('excel_support') || !$db->query_value_if_there('SELECT @@skip_networking')) {
            throw new \RuntimeException('Expected offline installation');
        }
        if ((int)$db->query_value_if_there("SELECT GET_LOCK('pilot72',0)") !== 1) {
            return 'busy';
        }
        try {
            $table = $db->get_table_prefix() . 'task_queue';
            if ((int)$db->query_value_if_there("SELECT COUNT(*) FROM " . $table . " WHERE t_locked=0 AND (t_hook<>'sheet72' OR t_send_notification<>0)") !== 0) {
                return 'unrelated';
            }
            require_code('hooks/systems/cron/tasks');
            require_code('hooks/systems/cron/sheet72');
            // Only this lock's previous owner could have left a pilot task
            // claimed. The task refuses to overwrite any terminal job state.
            $pilot = ['t_hook' => 'sheet72', 't_send_notification' => 0];
            $db->query_update('task_queue', ['t_locked' => 0], $pilot + ['t_locked' => 1]);
            $count = $db->query_select_value('task_queue', 'COUNT(*)', $pilot + ['t_locked' => 0]);
            (new \Hook_cron_tasks())->run();
            (new \Hook_cron_sheet72())->run();
            return 'processed=' . strval($count);
        } finally {
            $db->query_value_if_there("SELECT RELEASE_LOCK('pilot72')");
        }
    }
}
