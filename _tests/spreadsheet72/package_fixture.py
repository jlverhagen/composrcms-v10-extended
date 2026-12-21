"""Build additive offline test packages only. Never feed these into release tooling."""
import argparse
import io
from pathlib import Path
import tarfile

parser = argparse.ArgumentParser()
parser.add_argument('revision', choices=('1', '2'))
parser.add_argument('archive', type=Path)
parser.add_argument('--task', type=Path)
parser.add_argument('--standalone', action='store_true')
args = parser.parse_args()
root = Path(__file__).resolve().parent
prefix = 'sources_custom/'
registry = prefix + 'hooks/systems/addon_registry/sheet72_pack.php'
name = 'sheet72_pack'
description = 'Offline member workbook pilot revision ' + args.revision


def transform(path, rules):
    text = path.read_text(encoding='utf-8')
    for old, new in rules:
        if old not in text:
            raise ValueError('Missing expected source fragment in ' + path.name)
        text = text.replace(old, new)
    return text.replace('Extended\\Spreadsheet72', 'Extended\\Packaged72')


files = {
    prefix + 'sheet72_pack_workbook.php': transform(root / 'Workbook.php', []),
    prefix + 'sheet72_pack_adapter.php': transform(root / 'MemberExport.php', []),
}
if args.revision == '2':
    csv = args.task or root.parents[1] / 'sources/hooks/systems/tasks/download_member_csv.php'
    files[prefix + 'sheet72_pack_csv.php'] = transform(csv, [
        ('Hook_task_download_member_csv', 'Hook_task_sheet72_pack_csv'),
    ])
    files[prefix + 'hooks/systems/tasks/sheet72_pack.php'] = transform(root / 'sheet72.php', [
        ('Hook_task_sheet72', 'Hook_task_sheet72_pack'),
        ('Hook_task_download_member_csv', 'Hook_task_sheet72_pack_csv'),
        ("dirname(get_file_base()) . '/task72.php'", "get_file_base() . '/sources_custom/sheet72_pack_csv.php'"),
        ('sheet72_workbook.php', 'sheet72_pack_workbook.php'),
        ("dirname(get_file_base()) . '/Download72.php'", "get_file_base() . '/sources_custom/sheet72_pack_adapter.php'"),
    ])
    files['adminzone/pages/modules_custom/admin_sheet72_pack.php'] = transform(root / 'admin_sheet72.php', [
        ('admin_sheet72', 'admin_sheet72_pack'),
        ('Hook_task_sheet72', 'Hook_task_sheet72_pack'),
        ("tasks/sheet72'", "tasks/sheet72_pack'"),
        ("'sheet72',", "'sheet72_pack',"),
    ])

if args.standalone:
    files[prefix + 'sheet72_pack_recovery.php'] = (root / 'Recovery.php').read_text(encoding='utf-8')
    module = 'adminzone/pages/modules_custom/admin_sheet72_pack.php'
    schema = (root / 'schema72.inc').read_text(encoding='utf-8')
    if args.revision == '1':
        base = (root / 'admin_sheet72.php').read_text(encoding='utf-8')
        files[module] = base.split('    public function run()')[0].replace('admin_sheet72', 'admin_sheet72_pack') + """
    public function run() { return make_string_tempcode('Offline schema fixture'); }
}
"""
    else:
        files[prefix + 'sheet72_pack_scratch.php'] = (root / 'Scratch.php').read_text(encoding='utf-8')
        for part in ('workbook', 'adapter'):
            path = prefix + 'sheet72_pack_' + part + '.php'
            files[path] = files[path].replace('tmpfile()', 'Scratch::stream()')
        csv_path = prefix + 'sheet72_pack_csv.php'
        files[csv_path] = files[csv_path].replace('cms_tempnam()', r'\Extended\Packaged72\Scratch::path()')
        task = prefix + 'hooks/systems/tasks/sheet72_pack.php'
        files[task] = files[task].replace('sheet72_jobs', 'sheet72_pack_jobs').replace('sheet72_grants', 'sheet72_pack_grants').replace(
            "        require_once get_file_base() . '/sources_custom/sheet72_pack_csv.php';",
            r"""        require_once get_file_base() . '/sources_custom/sheet72_pack_scratch.php';
        return \Extended\Packaged72\Scratch::during(fn() => self::render($optIn));
    }

    private static function render(bool $optIn)
    {
        require_once get_file_base() . '/sources_custom/sheet72_pack_csv.php';""")
        for source in (task, module):
            for column in ('state', 'payload'):
                files[source] = files[source].replace("'" + column + "'", "'job_" + column + "'")
        if 'Scratch::during' not in files[task] or 'Scratch::path' not in files[csv_path]:
            raise ValueError('Unexpected scratch routing')
        files[module] = files[module].replace('sheet72_jobs', 'sheet72_pack_jobs').replace("'version' => 1", "'version' => 2, 'update_require_upgrade' => true")
        files[task] = files[task].replace("'job_state' => 'waiting'",
            "'job_state' => (getenv('SHEET72_DISPATCH') === 'cron' ? ($optIn ? 'queued_in' : 'queued_all') : 'waiting')")
        guard = r"""        if (getenv('SHEET72_DISPATCH') === 'cron'
            && (!class_exists(\Extended\Packaged72\Recovery::class, false)
                || !\Extended\Packaged72\Recovery::owns($owner, $id, $optIn))) {
            return null;
        }
"""
        anchor = "        $where = ['id' => $id, 'owner_id' => $owner, 'job_state' =>"
        if files[task].count(anchor) != 1:
            raise ValueError('Missing task dispatch guard location')
        files[task] = files[task].replace(anchor, guard + anchor)
        start = files[module].index("                require_code('tasks');")
        end = files[module].index("                    . ' <a href=", start)
        files[module] = files[module][:start] + r"""                require_once get_file_base() . '/sources_custom/sheet72_pack_recovery.php';
                $id = \Extended\Packaged72\Recovery::enqueue($owner, $optIn);
                if (!is_int($id)) {
                    return make_string_tempcode(match ($id) {
                        'owner' => 'Your limit of 8 outstanding exports has been reached.',
                        'site' => 'The site limit of 32 outstanding exports has been reached.',
                        'damaged' => 'The scheduler journal needs administrator review.',
                        default => 'The export queue is busy or unavailable. Try again later.',
                    });
                }
                return make_string_tempcode('Queued XLSX #' . strval($id)
""" + files[module][end:]
        admin = files[module]
        actions = r"""            if (in_array($action, ['archive', 'cancel', 'retry'], true)) {
                require_code('csrf_filter');
                if (!csrf_filter_active() || post_param_integer('confirm_review', 0) !== 1) {
                    return make_string_tempcode('Review confirmation required.');
                }
                check_csrf_token(post_param_string('csrf_token'));
                $result = \Extended\Packaged72\Recovery::resolve($owner, post_param_integer('job'),
                    $action, post_param_string('snapshot'));
                return make_string_tempcode(match ($result) {
                    'archived' => 'Journal archived. The next tick will check durable requests.',
                    'retried' => 'Export requeued.',
                    'cancelled' => 'Export cancelled.',
                    'full' => 'Journal archive full. Preserve evidence and contact the operator.',
                    default => 'Review unavailable or changed. Refresh and try again.',
                });
            }
"""
        anchor = "            if ($action === 'queue') {"
        if admin.count(anchor) != 1 or admin.count('return make_string_tempcode($html);') != 1:
            raise ValueError('Unexpected review insertion point')
        admin = admin.replace(anchor, actions + anchor)
        admin = admin.replace("        $owner = get_member();",
            "        require_once get_file_base() . '/sources_custom/sheet72_pack_recovery.php';\n        $owner = get_member();")
        files[module] = admin.replace('return make_string_tempcode($html);',
            r'return make_string_tempcode($html . \Extended\Packaged72\Recovery::controls($owner, $token));')
        files[prefix + 'hooks/systems/cron/sheet72_pack.php'] = transform(root / 'cron_sheet72.php', [
            ('Hook_cron_sheet72', 'Hook_cron_sheet72_pack'),
            ("tasks/sheet72'", "tasks/sheet72_pack'"),
            ('Hook_task_sheet72::expire();', r"""require_once get_file_base() . '/sources_custom/sheet72_pack_recovery.php';
        if (!\Extended\Packaged72\Recovery::available(2)
            || in_array(\Extended\Packaged72\Recovery::tick(), ['busy', 'migrating'], true)) {
            return;
        }
        Hook_task_sheet72_pack::expire();
        if (getenv('SHEET72_CLEANUP') === 'apply') {
            require_once get_file_base() . '/sources_custom/sheet72_pack_scratch.php';
            \Extended\Packaged72\Scratch::recover();
        }"""),
        ])
    files[module] = files[module].replace('    public function run()', schema.replace('SCHEMA_REVISION', args.revision) + '\n    private function runAvailable()')

paths = ', '.join(repr(p) for p in [registry, *files])
files[registry] = """<?php
class Hook_addon_registry_sheet72_pack
{
    public function get_chmod_array($runtime = false) { return array(); }
    public function get_version() { return cms_version_number(); }
    public function get_description() { return '%s'; }
    public function get_applicable_tutorials() { return array(); }
    public function get_dependencies() { return array(); }
    public function get_default_icon() { return 'addon_type/third_party'; }
    public function get_file_list() { return array(%s); }
}
""" % (description, paths)
files['addon.inf'] = f'''name="{name}"
author="Extended testing"
organisation="Extended testing"
version="10"
min_cms_version="2026.12.1-alpha.42"
spreadsheet_install_api="2"
category="Uncategorised/Alpha"
copyright_attribution=""
licence="(Unstated)"
description="{description}"
incompatibilities="excel_support"
requires_absent="excel_support"
dependencies=""
'''
if args.standalone:
    files['addon.inf'] += 'finalise_registration="1"\n'
    files[registry] = files[registry].replace('    public function get_file_list()', r"""    public function finalise_registration(array $paths)
    {
        require_once get_file_base() . '/sources_custom/sheet72_pack_recovery.php';
        \Extended\Packaged72\Recovery::finish(%s, $paths);
    }

    public function get_file_list()""" % args.revision)

with tarfile.open(args.archive, 'x:', format=tarfile.USTAR_FORMAT) as archive:
    for path in ['addon.inf', *sorted(set(files) - {'addon.inf'})]:
        data = files[path].encode('utf-8')
        item = tarfile.TarInfo(path)
        item.size = len(data)
        archive.addfile(item, io.BytesIO(data))
