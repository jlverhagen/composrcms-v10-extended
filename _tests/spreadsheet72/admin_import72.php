<?php
// Offline fixture only. Install manually on a disposable import clone.
use Extended\Spreadsheet72\MemberImport;

class Module_admin_import72
{
    public function info()
    {
        return ['author' => 'Extended', 'organisation' => 'Extended', 'hacked_by' => null,
            'hack_version' => null, 'version' => 1, 'locked' => false];
    }

    public function run()
    {
        $root = dirname(get_file_base());
        if (getenv('SHEET72_IMPORT_ROOT') !== $root || !str_starts_with(basename($root), 'import.')) {
            return make_string_tempcode('Pilot unavailable');
        }
        require_once $root . '/Workbook.php';
        require_once $root . '/MemberImport.php';
        require_code('csrf_filter');
        get_screen_title('MEMBERS');
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        try {
            $action = $post ? post_param_string('operation', '') : 'history';
            if (!in_array($action, ['preview', 'history', 'status', 'cleanup'], true)
                && post_param_string('confirm_change', '') !== 'yes') {
                throw new RuntimeException('confirm');
            }
            $data = MemberImport::request($action, post_param_string('plan', ''),
                post_param_integer('step', -1), post_param_string('csrf_token', ''), true);
        } catch (Throwable $e) {
            $reason = match ($e->getMessage()) {
                'confirm' => 'Check the confirmation box before continuing.',
                'busy', 'maintenance' => 'Import busy. Check history before continuing.',
                'capacity' => 'Storage full. Review retained plans and run cleanup.',
                'conflict', 'journal', 'input' => 'Stop and reconcile the workbook, journal and member records offline.',
                'review', 'stale' => 'Review the latest progress before continuing.',
                'denied', 'offline', 'csrf' => 'Pilot unavailable.',
                default => 'Request declined. Check the workbook and review history.',
            };
            return make_string_tempcode('<p>Import stopped. ' . $reason . '</p><a href="?page=admin_import72">Import history</a>');
        }
        $form = '<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="'
            . escape_html(generate_csrf_token()) . '" />';
        $html = '<h2>Private member preference import</h2><p>Only Import72A to Import72C. '
            . 'Each confirmed row takes effect immediately. There is no automatic rollback.</p>';
        if (!$post) {
            $html .= $form . '<label>XLSX workbook (up to 1 MiB) <input type="file" name="book" accept=".xlsx" required /></label>'
                . '<p>Use ID, Username and Auto mark read (0 or 1) in ascending ID order.</p>'
                . '<button name="operation" value="preview">Preview changes</button></form><h3>Your import history</h3>';
            foreach ($data as $item) {
                $html .= $form . '<input type="hidden" name="plan" value="' . escape_html($item['plan_id']) . '" />'
                    . '<button name="operation" value="status">Review ' . escape_html(substr($item['plan_id'], 0, 12)) . '</button>'
                    . ' Step ' . (int)$item['step_no'] . '<ul>';
                foreach (explode("\n", $item['history']) as $line) {
                    [$when, $event] = explode(' ', $line, 2);
                    $html .= '<li>' . gmdate('Y-m-d H:i:s', (int)$when) . ' UTC ' . escape_html($event) . '</li>';
                }
                $html .= '</ul></form>';
            }
            return make_string_tempcode($html . $form . '<button name="operation" value="cleanup">'
                . 'Remove eligible history and uploads older than 24 hours</button></form>');
        }
        $html .= '<a href="?page=admin_import72">Import history</a>';
        $next = $data['next'];
        if ($next === 'cleaned') {
            return make_string_tempcode($html . '<p>Cleanup complete. Unresolved changes retained.</p>');
        }
        $step = $data['step'];
        $current = intdiv($step, 2);
        $html .= '<p>Confirmed ' . $current . ' of ' . count($data['changes']) . '. Deadline '
            . gmdate('Y-m-d H:i:s', $data['expires']) . ' UTC.</p>'
            . '<table><caption>Auto mark read</caption><thead><tr><th>ID</th><th>Member</th><th>Before</th>'
            . '<th>Proposed</th><th>Progress</th></tr></thead><tbody>';
        foreach ($data['changes'] as $i => [$id, $name, $old, $new]) {
            $label = $i < $current ? 'Confirmed' : ($i === $current && $step % 2 ? 'Interrupted' : 'Pending');
            if ($next === 'closed' && $i >= $current) {
                $label = 'Closed. See history';
            }
            $html .= '<tr><td>' . (int)$id . '</td><td>' . escape_html($name) . '</td><td>' . (int)$old
                . '</td><td>' . (int)$new . '</td><td>' . $label . '</td></tr>';
        }
        $html .= '</tbody></table>';
        if ($next === 'done' || $next === 'closed') {
            return make_string_tempcode($html . ($next === 'done' ? '<p>Import complete.</p>' : '<p>Expired plan closed. No further writes.</p>'));
        }
        $label = match ($next) {
            'apply' => 'Apply preference for ' . $data['changes'][$current][1],
            'retry' => 'Old value present. Retry this row',
            'accept' => 'New value present. Acknowledge without rewriting',
            'close_old' => 'Expired with old value present. Close without retry',
            'close_new' => 'Expired with new value present. Close without rewriting',
            'close' => 'Expired. Close and leave remaining rows unchanged',
        };
        if ($next !== 'apply') {
            $html .= '<p>Check for outside edits first. The observed value cannot identify who wrote it.</p>';
        }
        return make_string_tempcode($html . $form . '<input type="hidden" name="plan" value="' . escape_html($data['plan']) . '" />'
            . '<input type="hidden" name="step" value="' . $step . '" />'
            . '<label><input type="checkbox" name="confirm_change" value="yes" required /> I reviewed this action</label>'
            . '<button name="operation" value="' . escape_html($next) . '">' . escape_html($label) . '</button></form>');
    }
}
