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

    def test_incomplete_markers(self):
        for state in ('', 'idle', 'preparing', 'damaged'):
            self.marker.write_text(state)
            self.denied('$guard->requireIdle();')
            self.denied('$guard->database();')


if __name__ == '__main__':
    unittest.main()
