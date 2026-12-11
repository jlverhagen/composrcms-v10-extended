#!/usr/bin/env python3
"""Offline release/package checks, never installed acceptance or site mutation."""
import argparse
import hashlib
import io
import json
import os
from pathlib import Path
import subprocess
import tarfile

p = argparse.ArgumentParser()
p.add_argument('--core', type=Path, required=True)
p.add_argument('--hub', type=Path, required=True)
p.add_argument('--output', type=Path, required=True)
p.add_argument('--version', required=True)
a = p.parse_args()
a.output.mkdir(parents=True, exist_ok=False)
core, hub = a.core.resolve(), a.hub.resolve()
report = {'scope': 'offline CLI syntax/export/four-format consistency; no installation, FPM, SQL, import, mail or site changes', 'runtimes': []}
reference = None
for short in ('82', '83', '84', '85'):
    out = a.output / short
    out.mkdir()
    bin_dir = out / 'bin'
    bin_dir.mkdir()
    php = Path('/opt/remi/php' + short + '/root/usr/bin/php')
    (bin_dir / 'php').symlink_to(php)
    env = dict(os.environ, PATH=str(bin_dir.resolve()) + os.pathsep + os.environ['PATH'])
    def run(label, argv, cwd=None):
        result = subprocess.run(argv, cwd=cwd, env=env, capture_output=True)
        (out/(label+'.stdout')).write_bytes(result.stdout)
        (out/(label+'.stderr')).write_bytes(result.stderr)
        if result.returncode:
            raise RuntimeError(f'{short} {label} failed: {result.returncode}; raw output retained')
        return result.stdout
    version = run('version', [str(php), '-r', 'echo PHP_VERSION;']).decode()
    run('package-tests', ['/usr/bin/python3.11', '-m', 'unittest', 'discover', '-s', 'hub/tests', '-p', 'test_composr_packages.py'], hub)
    extraction=json.loads(run('owned-extraction', [str(php), str(core/'docs/extended/probes/upgrade-errorlog-isolated.php'), str(core/'data/upgrader2.php'), str(out/'owned-files')]))
    for label,path in [('upgrade-lint',core/'sources/upgrade.php'),('upgrader2-lint',core/'data/upgrader2.php')]:run(label,[str(php),'-l',str(path)])
    release = out/'release'
    run('build', ['/usr/bin/python3.11', str(hub/'hub/publisher/build_composr_installers.py'), '--source-dir', str(core), '--output-dir', str(release), '--version', a.version])
    verified = json.loads(run('verify', ['/usr/bin/python3.11', str(hub/'hub/publisher/verify_composr_packages.py'), '--package-dir', str(release), '--version', a.version, '--php', str(php)]))
    with tarfile.open(release/('composr_upgrader-'+a.version+'.cms')) as outer:
        bundle = outer.extractfile('imports/addons/newsletter.tar').read()
        core_registry = outer.extractfile('sources/hooks/systems/addon_registry/core.php').read()
        assert b"'imports/addons/newsletter.tar'" in core_registry
    files = {}
    with tarfile.open(fileobj=io.BytesIO(bundle)) as archive:
        members = archive.getmembers()
        assert len(members) == len({m.name for m in members})
        for member in members:
            assert member.isfile() and member.uid == member.gid == member.mtime == 0
            data = archive.extractfile(member).read()
            if member.name != 'addon.inf':
                assert data == (core/member.name).read_bytes()
                files[member.name] = hashlib.sha256(data).hexdigest()
    assert len(files) == 57
    (out/'newsletter.tar').write_bytes(bundle)
    native_tar = json.loads(run('stock-tar-reader', [str(php), '-r', '''
        error_reporting(E_ALL);
        set_error_handler(function($n,$s,$f,$l) { throw new ErrorException($s,0,$n,$f,$l); });
        function mixed() { return null; }
        require $argv[1] . '/sources/tar.php';
        $tar = tar_open($argv[2], 'rb');
        $names = [];
        foreach (tar_get_directory($tar) as $member) {
            $name = $member['path'];
            $entry = tar_get_file($tar, $name);
            if ($name !== 'addon.inf' && $entry['data'] !== file_get_contents($argv[1].'/'.$name)) {
                throw new RuntimeException('Stock reader source mismatch');
            }
            $names[] = $name;
        }
        $metadata = parse_ini_string(tar_get_file($tar, 'addon.inf')['data']);
        if ($metadata['name'] !== 'newsletter') throw new RuntimeException('Wrong addon identity');
        tar_close($tar);
        echo json_encode(['members'=>count($names),'payloads'=>count($names)-1]);
    ''', '--', str(core), str(out/'newsletter.tar')]))
    assert native_tar == {'members': 58, 'payloads': 57}
    for i, name in enumerate(n for n in files if n.endswith('.php')):
        run('lint-'+str(i), [str(php), '-l', str(core/name)])
    hashes = {f.name: hashlib.sha256(f.read_bytes()).hexdigest() for f in sorted(release.iterdir())}
    if reference is None:
        reference = hashes
    else:
        assert hashes == reference, 'Release bytes differ between PHP runtimes'
    report['runtimes'].append({'php': version, 'isolated_extraction': extraction, 'package_verification': verified, 'stock_tar_reader': native_tar, 'syntax_files': sum(n.endswith('.php') for n in files), 'newsletter_payloads': len(files), 'newsletter_sha256': hashlib.sha256(bundle).hexdigest(), 'release_hashes': hashes})
    report['newsletter_payload_hashes'] = files
    (a.output/'report.json').write_text(json.dumps(report, indent=2)+'\n')
    print(json.dumps({'php': version, 'status': 'pass', 'newsletter_payloads': len(files)}), flush=True)
