<?php
// Offline fixture only. Schedule this hook independently of queue activity.
class Hook_cron_sheet72
{
    public function run()
    {
        if (PHP_SAPI !== 'fpm-fcgi' || !getenv('SHEET72')) {
            return;
        }
        require_code('hooks/systems/tasks/sheet72');
        Hook_task_sheet72::expire();
    }
}
