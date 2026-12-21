"""Exercise the Core installer contract without a CMS, database or network."""
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest

OVERLAY = ['data/upgrader2.php', 'lang/EN/addons.ini', 'lang/EN/upgrade.ini', 'sources/addon_extraction.php', 'sources/addon_install_policy.php', 'sources/addons2.php', 'sources/hooks/systems/addon_registry/core_addon_management.php', 'sources/hooks/systems/tasks/download_member_csv.php', 'sources/upgrade.php', 'sources/zones.php']

ROOT = Path(__file__).resolve().parents[2]
POLICY = 'sources/addon_install_policy.php'
PHP = os.environ.get('PHP', 'php')
BOOT = r"""
function db_escape_string($value) { return $value; }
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
    public $retained = false;
    public $receipt = null;
    public $blocked = null;
    public $engine = 'MyISAM';
    function get_table_prefix() { return 'cms_'; }
    function query_value_if_there($sql) { return $this->engine; }
    function query($sql) { return []; }
    function table_exists($name, $physical) { return $this->retained; }
    public $owner = null;
    public $installedVersion = null;
    public $owners = [];
    function query_select_value_if_there($table, $field) {
        if ($table === 'values') return $this->receipt;
        return $field === 'addon_version' ? $this->installedVersion : null;
    }
    function query_select($table, $fields, $key) {
        if ($table === $this->blocked) return [1];
        if (isset($key['filename'])) return $this->owners;
        return $table === 'addons_files' && ($key['addon_name'] ?? '') === $this->owner ? [1] : [];
    }
};
require 'sources/addons2.php';
require 'sources/upgrade.php';
"""
CASES = r"""
[$script, $name, $peer, $field, $marker] = $argv;
$info = ExtendedAddonPolicy::metadata('2099.01.1', '1');
check_case(addon_package_version_supported($info), 'supported');
foreach (['extended_scope'=>'import','member_csv_stream_api'=>'2','name'=>'excel_support',
          'finalise_registration'=>'0','name_override'=>'sheet72_pack'] as $key=>$value) {
    check_case(!addon_package_version_supported([($key==='name_override'?'name':$key)=>$value]+$info), $value);
}
$files = ExtendedAddonPolicy::payload();
$entries = array_map(fn($path)=>['path'=>$path], array_merge($files, ['addon.inf']));
check_case(ExtendedAddonPolicy::accepts($entries, $files, 'sample.tar', '1'), 'complete');
check_case(!ExtendedAddonPolicy::accepts($entries, [], 'sample.tar', '1'), 'partial');
check_case(!ExtendedAddonPolicy::accepts($entries, null, 'sample.tar', '2'), 'version');
check_case(!ExtendedAddonPolicy::accepts([...$entries,$entries[0]], null, 'sample.tar', '1'), 'duplicate');
touch($files[0]);
check_case(!ExtendedAddonPolicy::accepts($entries, null, 'sample.tar', '1'), 'unowned');
unlink($files[0]);
$db = $GLOBALS['SITE_DB'];
$db->retained = true;
check_case(!ExtendedAddonPolicy::accepts($entries, null, 'sample.tar', '1'), 'unmarked tables');
$db->receipt = ExtendedAddonPolicy::schemaReceipt($db);
check_case(ExtendedAddonPolicy::accepts($entries, null, 'sample.tar', '1'), 'retained');
foreach (['task_queue', 'values', $name.'_jobs', $name.'_grants', 'modules', 'addons_dependencies'] as $table) {
    $db->blocked = $table;
    check_case(!ExtendedAddonPolicy::accepts($entries, null, 'sample.tar', '1'), 'unresolved '.$table);
}
$db->blocked = null;
$db->engine = 'InnoDB';
check_case(!ExtendedAddonPolicy::canInstallData($db), 'schema changed');
$db->retained = false;
check_case(!ExtendedAddonPolicy::canInstallData($db), 'missing tables');
$db->receipt = null;
$db->owners = [['addon_name'=>'other']];
check_case(!ExtendedAddonPolicy::accepts($entries, null, 'sample.tar', '1'), 'other owner');
$db->owners = [['addon_name'=>$name]];
foreach ($files as $path) {
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0755, true);
    touch($path);
}
$db->installedVersion = '2';
check_case(!ExtendedAddonPolicy::accepts($entries, null, 'sample.tar', '1'), 'downgrade');
$db->installedVersion = '1';
check_case(ExtendedAddonPolicy::accepts($entries, null, 'sample.tar', '1'), 'owned');
$db->owners[] = ['addon_name'=>'other'];
check_case(!ExtendedAddonPolicy::accepts($entries, null, 'sample.tar', '1'), 'shared owner');
foreach ($files as $path) unlink($path);
$db->installedVersion = null;
$db->owners = [];
$override = 'sources_custom/hooks/systems/tasks/download_member_csv.php';
touch($override);
check_case(!addon_package_version_supported($info), 'override');
unlink($override);
$old = ExtendedAddonPolicy::RETIRED[0];
touch($old);
check_case(!addon_package_version_supported($info), 'retired task');
check_case(str_contains(addon_install_exclusion($name, []), $old), 'retired owner');
unlink($old);
foreach ([$field=>'2', 'name'=>strtoupper($name), 'min_cms_version'=>'2099.01.2'] as $k=>$v) {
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
$updated = $archive;
$updated[ExtendedAddonPolicy::CORE_FILES[0]] .= "\n// compatible change";
check_case(allowed($updated), 'compatible update');
$updated[ExtendedAddonPolicy::CORE_FILES[0]] = '<?php // public const STREAM_API = 1;';
check_case(!allowed($updated), 'comment is not a capability');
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
function extended_distribution_version() { return '2099.01.1'; }
""")
        (self.site / 'paths.json').write_text(json.dumps([*OVERLAY, version, 'sources/version.php']))

    def run_php(self, code, *args):
        result = subprocess.run([PHP, '-d', 'error_reporting=-1', '-r', BOOT + code, *args],
                                cwd=self.site, capture_output=True, text=True, timeout=15)
        self.assertEqual((result.returncode, result.stdout, result.stderr), (0, '', ''))

    def test_contract(self):
        import hashlib
        (self.site.parent / 'extended-addon-private').mkdir(mode=0o700)
        archive = self.site / 'sample.tar'
        archive.write_bytes(b'fixture')
        digest = hashlib.sha256(archive.read_bytes()).hexdigest()
        path = self.site / POLICY
        import re
        policy = re.sub(r'CORE_VERSIONS = \[.*?\]', "CORE_VERSIONS = ['2099.01.1']", path.read_text())
        path.write_text(re.sub(r'ARCHIVES = \[.*?\]', "ARCHIVES = ['" + digest + "' => '1']", policy))
        self.run_php(CASES, 'member_xlsx_export', 'excel_support', 'extended_install_api',
                     'extended-addon-maintenance.tmp')

    def test_unapproved(self):
        self.run_php('''
        check_case(count(ExtendedAddonPolicy::ARCHIVES) === 1 && ExtendedAddonPolicy::CORE_VERSIONS === ['2026.12.1-alpha.43'], 'release gate');
        check_case(!addon_package_version_supported(ExtendedAddonPolicy::metadata('2099.01.1', '10.01')), 'unapproved target');
        foreach (['member_xlsx_export', 'excel_support', 'sheet72_pack'] as $name) {
            check_case(!addon_package_version_supported(['name'=>$name]), 'reserved');
        }
        ''')

    def test_missing_helper(self):
        (self.site / 'sources/addon_extraction.php').unlink()
        self.run_php('''
        check_case(managed_addon_change_begin('member_xlsx_export')[1] === 'ADDON_MANAGED_REVIEW', 'review');
        check_case(managed_addon_change_begin('ordinary') === [null,null], 'ordinary lock');
        ''')

    def test_missing_policy(self):
        (self.site / POLICY).unlink()
        self.run_php("""
        check_case(!addon_package_version_supported(['name'=>'member_xlsx_export']), 'missing policy');
        check_case(addon_package_version_supported(['name'=>'ordinary']), 'ordinary version');
        check_case(!addon_package_version_supported(['name'=>'ordinary','min_cms_version'=>'11']), 'future');
        check_case(managed_addon_change_begin('ordinary') === [null,null], 'ordinary lock');
        check_case(addon_install_exclusion('ordinary', []) === null, 'ordinary install');
        $archive = [];
        $present = false;
        check_case(up_managed_package_allowed($archive, [], $present), 'ordinary upgrade');
        check_case(managed_addon_change_begin('sheet72_pack')[1] === 'ADDON_MANAGED_REVIEW', 'review');
        """)


if __name__ == '__main__':
    unittest.main()
