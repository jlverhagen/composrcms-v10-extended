"""Build a private two-file lifecycle fixture. Never ship via Hub or Core."""
import io
from pathlib import Path
import tarfile
import sys

manifest = '''name="sheet72_fixture"
author="Extended testing"
organisation="Extended testing"
version="10"
category="Uncategorised/Alpha"
copyright_attribution=""
licence="(Unstated)"
description="Private spreadsheet lifecycle fixture"
incompatibilities=""
dependencies=""
'''
hook = """<?php
class Hook_addon_registry_sheet72_fixture
{
    public function get_chmod_array($runtime = false) { return array(); }
    public function get_version() { return cms_version_number(); }
    public function get_description() { return 'Private spreadsheet lifecycle fixture'; }
    public function get_applicable_tutorials() { return array(); }
    public function get_dependencies() { return array(); }
    public function get_default_icon() { return 'addon_type/third_party'; }
    public function get_file_list() {
        return array('sources_custom/hooks/systems/addon_registry/sheet72_fixture.php', 'sources_custom/sheet72_workbook.php');
    }
}
"""
with tarfile.open(sys.argv[1], 'x:', format=tarfile.USTAR_FORMAT) as archive:
    for name, body in {
        'addon.inf': manifest.encode(),
        'sources_custom/hooks/systems/addon_registry/sheet72_fixture.php': hook.encode(),
        'sources_custom/sheet72_workbook.php': Path(__file__).with_name('Workbook.php').read_bytes(),
    }.items():
        item = tarfile.TarInfo(name)
        item.size = len(body)
        archive.addfile(item, io.BytesIO(body))
