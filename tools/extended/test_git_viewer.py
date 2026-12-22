import json
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest
from unittest.mock import patch

import git_viewer_snapshot as viewer


class ViewerTests(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root = Path(temp.name) / 'example repo'
        self.root.mkdir()
        self.git('init', '-q', '-b', 'audit/feature-one')
        self.git('config', 'user.name', 'Fixture')
        self.git('config', 'user.email', 'fixture@example.invalid')
        (self.root / 'alpha.txt').write_text('alpha\n')
        self.git('add', '.')
        self.git('commit', '-qm', 'start')

    def git(self, *args, ok=True):
        return subprocess.run(['/usr/bin/git', *args], cwd=self.root, capture_output=True,
                              env={'HOME': str(self.root.parent), 'PATH': '/usr/bin:/bin',
                                   'GIT_CONFIG_NOSYSTEM': '1'}, check=ok)

    def test_branches(self):
        s = viewer.snapshot(self.root)
        self.assertEqual(s['branch'], 'audit/feature-one')
        self.assertEqual(s['total'], 0)
        self.assertIsNone(s['upstream'])
        self.git('checkout', '-q', '--detach')
        self.assertEqual(viewer.snapshot(self.root)['branch'], '(detached)')

    def test_upstream_and_conflict(self):
        self.git('checkout', '-qb', 'team/integration-next')
        (self.root / 'alpha.txt').write_text('other')
        self.git('commit', '-qam', 'upstream')
        self.git('checkout', '-q', 'audit/feature-one')
        self.git('branch', '--set-upstream-to=team/integration-next')
        self.assertEqual(viewer.snapshot(self.root)['behind'], 1)
        (self.root / 'alpha.txt').write_text('local')
        self.git('commit', '-qam', 'local')
        s = viewer.snapshot(self.root)
        self.assertEqual((s['upstream'], s['ahead'], s['behind']), ('team/integration-next', 1, 1))
        self.assertTrue(s['upstream_commit_time'])
        self.assertNotEqual(self.git('merge', '--no-edit', 'team/integration-next', ok=False).returncode, 0)
        self.assertEqual(viewer.snapshot(self.root)['changes'][0]['state'], 'UU')

    def test_files(self):
        name = 'quotes " café <tag>\nline.txt'
        self.git('mv', 'alpha.txt', name)
        (self.root / name).write_text('working tree\n')
        (self.root / '.env.local').write_text('omitted')
        (self.root / 'private.txt').write_text('omitted')
        (self.root / '-odd').write_text('new')
        before = (self.root / '.git/index').read_bytes()
        s = viewer.snapshot(self.root, ['private.txt'], ['*.txt'])
        self.assertEqual(before, (self.root / '.git/index').read_bytes())
        self.assertEqual((s['total'], s['hidden']), (4, 2))
        self.assertNotIn('private.txt', json.dumps(s))
        self.assertNotIn('.env.local', json.dumps(s))
        self.assertEqual(s['changes'][0]['state'], 'RM')
        self.assertIn('café <tag>\\nline', s['changes'][0]['path'])
        self.assertEqual([p[0] for p in s['changes'][0]['patches']], ['Staged', 'Working tree'])
        self.assertIn('+working tree', s['changes'][0]['patches'][1][1])
        self.assertEqual(s['changes'][1]['path'], '-odd')
        self.assertFalse(viewer.snapshot(self.root)['changes'][0]['patches'])
        self.assertEqual(viewer.snapshot(self.root, ['alpha.txt'])['hidden'], 2)

    def test_states(self):
        self.assertIn('error', viewer.snapshot(self.root / 'absent'))
        self.assertIn('error', viewer.snapshot(self.root.parent))
        with patch.object(viewer.os, 'access', return_value=False):
            self.assertEqual(viewer.snapshot(self.root)['error'], 'Permission denied')
        with patch.object(viewer.subprocess, 'Popen', side_effect=FileNotFoundError):
            self.assertEqual(viewer.snapshot(self.root)['error'], 'Git is unavailable')
        self.git('config', 'filter.fixture.clean', 'disabled')
        self.assertIn('error', viewer.snapshot(self.root))
        self.git('config', '--unset', 'filter.fixture.clean')
        (self.root / '.git/HEAD').write_text('invalid\n')
        self.assertEqual(viewer.snapshot(self.root)['error'], 'Git command failed')

    def test_cli(self):
        output = self.root.parent / 'view.json'
        command = [sys.executable, viewer.__file__, '--core', str(self.root), '--output']
        subprocess.run(command + [str(output)], check=True)
        self.assertEqual(set(json.loads(output.read_bytes())['repos']), {'Core'})
        self.assertEqual(output.stat().st_mode & 0o777, 0o600)
        self.assertNotEqual(subprocess.run(command + [str(self.root / 'view.json')],
                                           capture_output=True).returncode, 0)


if __name__ == '__main__':
    unittest.main()
