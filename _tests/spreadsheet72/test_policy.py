"""Exercise the private installer overlay without a CMS, database or network."""
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest

from core_upgrade_fixture import OVERLAY

ROOT = Path(__file__).resolve().parents[2]
POLICY = 'sources/addon_install_policy.php'
PHP = os.environ.get('PHP', 'php')
BOOT = r"""
function get_file_base() { return getcwd(); }
function get_custom_file_base() { return getcwd(); }
function require_code($name) {
    if ($name === 'hooks/systems/tasks/download_member_csv') require_once 'sources/'.$name.'.php';
}
function sync_file($path) { $GLOBALS["synced"] = $path; }
function cms_version_number() { return 10.0; }
function cms_version_minor() { return '0.52'; }
function module_requires_explicit_install() {}
function tar_get_file(&$archive, $path) { return ['data' => $archive[$path]]; }
function check_case($ok, $label) { if (!$ok) throw new RuntimeException($label); }
$GLOBALS['SITE_DB'] = new class {
    public $owner = null;
    function query_select_value_if_there() { return null; }
    function query_select($table, $fields, $key) {
        return $table === 'addons_files' && $key['addon_name'] === $this->owner ? [1] : [];
    }
};
require 'sources/addons2.php';
require 'sources/upgrade.php';
"""
CASES = r"""
[$script, $name, $peer, $field, $marker] = $argv;
$info = ['name'=>$name, $field=>'3', 'min_cms_version'=>'2026.12.1-alpha.42'];
check_case(addon_package_version_supported($info), 'supported');
$old = ExtendedAddonPolicy::RETIRED[0];
touch($old);
check_case(!addon_package_version_supported($info), 'retired task');
check_case(str_contains(addon_install_exclusion($peer, []), $old), 'retired owner');
unlink($old);
foreach ([$field=>'2', 'name'=>strtoupper($name), 'min_cms_version'=>'2026.12.1-alpha.43'] as $k=>$v) {
    check_case(!addon_package_version_supported([$k=>$v]+$info), $k);
}
check_case(!addon_package_version_supported(['min_cms_version'=>'10.0']+$info), 'floor');
check_case(addon_package_version_supported(['name'=>'ordinary','min_cms_version'=>'10.0']), 'ordinary');
check_case(!addon_package_version_supported(['name'=>'ordinary',$field=>'3']), 'reserved');
check_case(managed_addon_change_begin('ordinary') === [null,null], 'ordinary lock');
check_case(addon_install_exclusion($name, []) === null, 'clean');
foreach ([[$name,$peer],[$peer,$name]] as [$incoming,$owner]) {
    $GLOBALS['SITE_DB']->owner = $owner;
    check_case(addon_install_exclusion($incoming, []) === $owner, 'ownership');
}
$GLOBALS['SITE_DB']->owner = null;
$legacy = ExtendedAddonPolicy::PATHS[$peer][0];
touch($legacy);
check_case(str_contains(addon_install_exclusion($name, []), $legacy), 'orphan');
unlink($legacy);
touch('data_custom/'.$marker);
check_case(managed_addon_change_begin($name)[1] === 'ADDON_MANAGED_BUSY', 'staged');
unlink('data_custom/'.$marker);
[$lock,$error] = managed_addon_change_begin($name);
check_case(is_resource($lock) && $error === null, 'lock');
check_case(managed_addon_change_begin($peer)[1] === 'ADDON_MANAGED_BUSY', 'peer lock');
$file = 'sources_custom/'.$name.'_adapter.php';
$tar = [$file=>'test'];
\Extended\AddonInstaller\Extraction::extract($tar, [['path'=>$file,'size'=>4]], null);
check_case(file_get_contents($file)==='test', 'payload');
check_case($GLOBALS["synced"] === getcwd()."/".$file, "file sync callback");
fclose($lock);
check_case(str_contains(addon_install_exclusion($peer, []), $file), 'reverse orphan');
$archive = [];
foreach (json_decode(file_get_contents('paths.json')) as $path) $archive[$path] = file_get_contents($path);
function allowed($archive) {
    $present = false;
    $entries = array_map(fn($path)=>['path'=>$path], array_keys($archive));
    return up_managed_package_allowed($archive, $entries, $present) && $present;
}
check_case(allowed($archive), 'matched upgrade');
check_case(!allowed([$file=>'new']+$archive), 'overlap');
foreach (['sources/addon_install_policy.php','sources/addon_extraction.php',ExtendedAddonPolicy::CORE_FILES[0]] as $path) {
    check_case(!allowed([$path=>'changed']+$archive), 'changed '.$path);
    check_case(!allowed(array_diff_key($archive, [$path=>1])), 'missing '.$path);
}
"""


class PolicyTest(unittest.TestCase):
    maxDiff = None
    def setUp(self):
        import json
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.site = Path(tmp.name) / 'site'
        for path in OVERLAY:
            target = self.site / path
            target.parent.mkdir(exist_ok=True, parents=True)
            shutil.copyfile(ROOT / path, target)
        (self.site / 'data_custom').mkdir()
        (self.site / 'sources_custom').mkdir()
        (self.site / 'sources/version.php').touch()
        version = 'sources_custom/extended_version.php'
        (self.site / version).write_text("""<?php
function extended_distribution_id() { return 'composrcms-v10-extended'; }
function extended_distribution_version() { return '2026.12.1-alpha.42'; }
""")
        (self.site / 'paths.json').write_text(json.dumps([*OVERLAY, version, 'sources/version.php']))

    def run_php(self, code, *args):
        result = subprocess.run([PHP, '-d', 'error_reporting=-1', '-r', BOOT + code, *args],
                                cwd=self.site, capture_output=True, text=True, timeout=15)
        self.assertEqual((result.returncode, result.stdout, result.stderr), (0, '', ''))

    def exercise(self, prefix, peer, field):
        directory = prefix + '-private'
        (self.site.parent / directory).mkdir(mode=0o700)
        self.run_php(CASES, prefix + '_pack', peer, field, prefix + '-maintenance.tmp')

    def test_private(self):
        self.exercise('sheet72', 'excel_support', 'spreadsheet_install_api')

    def test_alternate(self):
        path = self.site / POLICY
        path.write_text(path.read_text().replace('sheet72', 'example').replace(
            'excel_support', 'previous').replace('spreadsheet_install_api', 'fixture_api'))
        self.exercise('example', 'previous', 'fixture_api')

    def test_missing_policy(self):
        (self.site / POLICY).unlink()
        self.run_php("""
        check_case(!addon_package_version_supported(['name'=>'sheet72_pack']), 'missing policy');
        check_case(managed_addon_change_begin('sheet72_pack')[1] === 'ADDON_MANAGED_REVIEW', 'review');
        """)


if __name__ == '__main__':
    unittest.main()
