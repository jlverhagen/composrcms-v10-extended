<?php
// Offline fixture only. Schedule this hook independently of queue activity.
class Hook_cron_sheet72
{
    public function run()
    {
        if (PHP_SAPI !== 'fpm-fcgi' || !getenv('SHEET72')) {
            return;
        }
        // Share Core's site lock through dispatch, expiry and scratch recovery.
        $base = get_file_base();
        $lock = @fopen($base, 'rb');
        if (!$lock) {
            return;
        }
        try {
            if (!flock($lock, LOCK_SH | LOCK_NB)) {
                return;
            }
            clearstatcache();
            foreach (['sheet72-maintenance.tmp', 'upgrader.cms.tmp', 'upgrader.tmp'] as $name) {
                $path = $base . '/data_custom/' . $name;
                if (is_link($path) || file_exists($path)) {
                    return;
                }
            }
            $this->dispatch();
        } finally {
            fclose($lock);
        }
    }

    private function dispatch()
    {
        require_code('hooks/systems/tasks/sheet72');
        Hook_task_sheet72::expire();
    }
}
