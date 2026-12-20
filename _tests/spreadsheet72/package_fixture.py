"""Build additive offline test packages only. Never feed these into release tooling."""
import argparse
import io
from pathlib import Path
import tarfile

parser = argparse.ArgumentParser()
parser.add_argument('revision', choices=('1', '2'))
parser.add_argument('archive', type=Path)
parser.add_argument('--task', type=Path)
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
category="Uncategorised/Alpha"
copyright_attribution=""
licence="(Unstated)"
description="{description}"
incompatibilities="excel_support"
dependencies=""
'''
with tarfile.open(args.archive, 'x:', format=tarfile.USTAR_FORMAT) as archive:
    for path in ['addon.inf', *sorted(set(files) - {'addon.inf'})]:
        data = files[path].encode('utf-8')
        item = tarfile.TarInfo(path)
        item.size = len(data)
        archive.addfile(item, io.BytesIO(data))
