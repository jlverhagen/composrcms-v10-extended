"""Offline process-level checks for the private Core maintenance guard."""

import fcntl
import os
from pathlib import Path
import subprocess
import tempfile
import unittest

PHP = os.environ.get('PHP', 'php')
HELPER = Path(__file__).resolve().parents[2] / 'sources' / 'spreadsheet_extraction.php'
BOOT = r"""
require $argv[1];
$guard = new \Extended\Spreadsheet72\Maintenance(getcwd());
$plan = getcwd() . '/data_custom/upgrader.tmp';
"""


class MaintenanceTest(unittest.TestCase):
    def setUp(self):
        fixture = tempfile.TemporaryDirectory(prefix='maintenance72-')
        self.addCleanup(fixture.cleanup)
        self.site = Path(fixture.name)
        data = self.site / 'data_custom'
        data.mkdir()
        self.marker = data / 'sheet72-maintenance.tmp'
        self.plan = data / 'upgrader.tmp'
        self.archive = data / 'upgrader.cms.tmp'

    def php(self, code, *args):
        return subprocess.check_output(
            [PHP, '-r', BOOT + code, str(HELPER), *args],
            cwd=self.site, text=True, timeout=10,
        )

    def begin(self):
        result = self.php("""
            $guard->requireIdle();
            $guard->start();
            file_put_contents($plan, 'plan');
            file_put_contents(getcwd() . '/data_custom/upgrader.cms.tmp', 'archive');
            echo $guard->staged();
        """)
        self.assertRegex(result, r'^[a-f0-9]{32}$')
        return result

    def denied(self, code, *args):
        before = self.marker.read_bytes()
        reply = self.php(code + "echo 'unexpected success';", *args)
        self.assertTrue(reply.startswith('Spreadsheet maintenance '), reply)
        self.assertEqual(before, self.marker.read_bytes())

    def test_directory_lock(self):
        fd = os.open(self.site, os.O_RDONLY)
        try:
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
            self.assertEqual(self.php("echo 'unexpected success';"), 'Spreadsheet maintenance busy')
        finally:
            os.close(fd)
        self.assertEqual(self.php("$guard->requireIdle(); echo 'ok';"), 'ok')

    def test_exact_progress(self):
        run = self.begin()
        claim = '$guard->claim($argv[2], $argv[3], $plan);'
        self.denied(claim, '0' * 32, '0')
        self.denied(claim, run, '100')
        self.denied('$guard->database();')
        for file in (self.archive, self.plan):
            saved = file.read_bytes()
            file.write_bytes(b'changed')
            self.denied(claim, run, '0')
            file.write_bytes(saved)
        self.assertEqual(self.php(claim + "$guard->advance(100); echo 'ok';", run, '0'), 'ok')
        self.denied(claim, run, '0')
        self.php(claim + '$guard->advance(0);', run, '100')
        self.plan.unlink()
        self.archive.unlink()
        self.denied(claim, run, '100')
        self.denied('$guard->requireIdle();')
        self.php('$guard->database(); $guard->complete();')
        self.assertFalse(self.marker.exists())
        self.assertIn('expired', self.php(claim, run, '100'))

    def test_interrupted_page(self):
        run = self.begin()
        claim = "$guard->claim($argv[2], '0', $plan);"
        self.php(claim, run)
        self.assertEqual(self.marker.read_text(), 'extracting')
        self.denied(claim, run)
        self.denied('$guard->requireIdle();')
        self.denied('$guard->database();')

    def test_interrupted_database(self):
        self.marker.write_text('database')
        self.php('$guard->database();')
        self.assertEqual(self.marker.read_text(), 'migrating')
        self.denied('$guard->database();')
        self.denied('$guard->requireIdle();')

    def test_explicit_install_page_loader(self):
        # Exercise the actual page loader against stale and missing metadata.
        code = """
            require $argv[1];
            $OUTPUT_STREAMING = false;
            function require_code($name) {}
            function filter_naughty($s) { return $s; }
            function filter_naughty_harsh($s) { return $s; }
            function object_factory($name) { return new $name(); }
            function get_value($name) { return null; }
            function persistent_cache_get($name) { return $GLOBALS['rows']; }
            function persistent_cache_delete($name) {}
            function reinstall_module($zone, $name) { echo 'reinstall '; }
            $SITE_DB = new class {
                function query_update(...$args) { echo 'update '; }
            };
            class Module_ordinary {
                function info() {
                    return ['version'=>2, 'hack_version'=>null, 'hacked_by'=>null,
                            'update_require_upgrade'=>true];
                }
                function install(...$args) { echo 'install '; }
                function run() { return 'page '; }
            }
            class Module_explicit extends Module_ordinary {
                public const EXPLICIT_INSTALL_ONLY = true;
            }
            foreach (['explicit', 'ordinary'] as $name) {
                $rows = [$name => ['module_version'=>1, 'module_hack_version'=>null,
                                   'module_hacked_by'=>null]];
                echo load_module_page('adminzone/pages/modules/' . $name, $name);
                $rows = [];
                echo load_module_page('adminzone/pages/modules/' . $name, $name);
            }
        """
        result = subprocess.check_output(
            [PHP, '-r', code, str(HELPER.with_name('zones.php'))],
            cwd=self.site, text=True, timeout=10,
        )
        self.assertEqual(result, 'page page update install page reinstall page ')

    def test_scheduler_lock_and_artifacts(self):
        # Substitute only the SAPI check in a disposable copy. Stub the task
        # and verify it cannot take an exclusive lock during dispatch.
        source = Path(__file__).with_name('cron_sheet72.php').read_text()
        self.assertEqual(source.count("'fpm-fcgi'"), 1)
        hook = self.site / 'cron.php'
        hook.write_text(source.replace("'fpm-fcgi'", "'cli'"))
        stub = """
            putenv('SHEET72=test');
            function get_file_base() { return getcwd(); }
            function require_code($name) { echo 'load '; }
            class Hook_task_sheet72 {
                public static function expire() {
                    $fd = fopen(getcwd(), 'rb');
                    echo flock($fd, LOCK_EX | LOCK_NB) ? 'unlocked' : 'held';
                }
            }
            require 'cron.php';
            (new Hook_cron_sheet72())->run();
        """

        def tick():
            return subprocess.check_output(
                [PHP, '-r', stub], cwd=self.site, text=True, timeout=10,
            )

        fd = os.open(self.site, os.O_RDONLY)
        try:
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
            self.assertEqual(tick(), '')
        finally:
            os.close(fd)
        for path in (self.marker, self.archive, self.plan):
            path.touch()
            self.assertEqual(tick(), '')
            path.unlink()
            path.symlink_to('missing')
            self.assertEqual(tick(), '')
            path.unlink()
        self.assertEqual(tick(), 'load held')

    def test_standalone_database(self):
        self.php('$guard->database(); $guard->complete();')
        self.assertFalse(self.marker.exists())
        self.php('$guard->database();')
        self.assertEqual(self.marker.read_text(), 'migrating')
        self.denied('$guard->database();')
        self.denied('$guard->requireIdle();')

    def test_pending_stage_blocks_database(self):
        self.marker.write_text('database')
        for path in (self.archive, self.plan):
            path.write_bytes(b'pending')
            self.denied('$guard->database();')
            path.unlink()
            path.symlink_to('missing')
            self.denied('$guard->database();')
            path.unlink()

    def test_incomplete_markers(self):
        for state in ('', 'idle', 'preparing', 'damaged'):
            self.marker.write_text(state)
            self.denied('$guard->requireIdle();')
            self.denied('$guard->database();')


if __name__ == '__main__':
    unittest.main()
