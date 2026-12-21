<?php
// Place in adminzone/pages/modules_custom only in the offline test fixture.
class Module_admin_sheet72
{
    public function info()
    {
        return ['author' => 'Extended', 'organisation' => 'Extended', 'hacked_by' => null,
            'hack_version' => null, 'version' => 1, 'locked' => false];
    }

    public function run()
    {
        require_code('hooks/systems/tasks/sheet72');
        $owner = get_member();
        if (!Hook_task_sheet72::allowed($owner)) {
            return make_string_tempcode('Pilot unavailable');
        }
        $db = $GLOBALS['SITE_DB'];
        $title = get_screen_title('MEMBERS');
        // An Admin Zone login can POST back to this page without an export action.
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sheet_action'])) {
            $action = post_param_string('sheet_action');
            $optIn = post_param_integer('only_allowed', 0) === 1;
            if ($action === 'queue') {
                require_code('tasks');
                $id = $db->query_insert('sheet72_jobs', [
                    'owner_id' => $owner, 'state' => 'waiting', 'payload' => '', 'expires_at' => 0,
                ], true);
                // Exercise Core's queue on the offline fixture without persisting configuration.
                get_option('tasks_background');
                $smart = $GLOBALS['SMART_CACHE'];
                $old = $GLOBALS['CONFIG_OPTIONS_CACHE']['tasks_background']['_cached_string_value'];
                try {
                    $GLOBALS['SMART_CACHE'] = null;
                    $GLOBALS['CONFIG_OPTIONS_CACHE']['tasks_background']['_cached_string_value'] = '1';
                    call_user_func_array__long_task('Private member XLSX', null, 'sheet72', [$owner, $id, $optIn], false, false, false);
                } finally {
                    $GLOBALS['CONFIG_OPTIONS_CACHE']['tasks_background']['_cached_string_value'] = $old;
                    $GLOBALS['SMART_CACHE'] = $smart;
                }
                $state = $db->query_select_value('sheet72_jobs', 'state', ['id' => $id]);
                return make_string_tempcode(($state === 'waiting' ? 'Queued XLSX #' : 'Processed inline #') . strval($id)
                    . ' <a href="?page=admin_sheet72">Check downloads</a>');
            }
            if ($action === 'now' || $action === 'collect') {
                try {
                    Hook_task_sheet72::download($owner, $action === 'now' ? null : post_param_integer('job'), $optIn);
                } catch (OverflowException $e) {
                    return make_string_tempcode('This workbook exceeds 1 MiB. Narrow the selection or use the verified member CSV export with the same filters. Queuing has the same size limit.');
                }
            }
            return make_string_tempcode('Workbook unavailable');
        }
        require_code('csrf_filter');
        $token = escape_html(generate_csrf_token());
        $html = '<form method="post"><input type="hidden" name="csrf_token" value="' . $token . '" />'
            . '<p>Private XLSX pilot (ID and Username)</p>'
            . '<p>For more than 10,000 members, use the queue. Both options have a 1 MiB workbook limit. Queued files expire 10 minutes after completion.</p>'
            . '<label><input type="checkbox" name="only_allowed" value="1" checked="checked" /> Newsletter opt-ins only</label>'
            . '<button name="sheet_action" value="now">Download XLSX</button>'
            . '<button name="sheet_action" value="queue">Queue XLSX</button></form>';
        foreach ($db->query_select('sheet72_jobs', ['id', 'state', 'expires_at'], ['owner_id' => $owner], ' ORDER BY id DESC', 10) as $row) {
            $id = strval($row['id']);
            $state = $row['state'];
            if ($state === 'ready' && $row['expires_at'] <= time()) {
                $state = 'expired';
            }
            if ($state === 'too_large') {
                $state = 'exceeds 1 MiB. Narrow the selection or use the verified member CSV export with the same filters.';
            }
            $html .= '<p>Job #' . $id . ' ' . escape_html($state) . '</p>';
            if ($row['state'] === 'ready' && $row['expires_at'] > time()) {
                $html .= '<form method="post"><input type="hidden" name="csrf_token" value="' . $token . '" />'
                    . '<input type="hidden" name="job" value="' . $id . '" />'
                    . '<button name="sheet_action" value="collect">Download #' . $id . '</button></form>';
            }
        }
        return make_string_tempcode($html);
    }
}
