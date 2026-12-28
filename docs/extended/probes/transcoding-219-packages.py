"""Read-only supplement to Hub verify_composr_packages.py for a private build."""
import io
from pathlib import Path
import sys
import tarfile
import zipfile

if sys.flags.optimize:
    raise SystemExit('Run with assertions enabled')
root = Path(__file__).resolve().parents[3]
packages = Path(sys.argv[1])
registry = 'sources/hooks/systems/addon_registry/galleries.php'
owned = ['sources/local_video_jobs.php', 'sources/local_video_manager.php']
expected = owned + [registry, 'sources/transcoding.php', 'sources/galleries2.php',
                    'sources/comcode_renderer.php', 'cms/pages/modules/cms_galleries.php',
                    'lang/EN/galleries.ini']


def one(pattern):
    path, = packages.glob(pattern)
    return path


def check(label, names, read):
    for name in expected:
        assert names.count(name) == 1, (label, name)
        assert read(name) == (root / name).read_bytes(), (label, name)
    for name in owned:
        assert read(registry).count(("'" + name + "'").encode()) == 1
        assert read('data/files.bin').count(('"' + name + '"').encode()) == 1
    if 'install.sql' in names:
        assert read('install.sql') == (root / 'install.sql').read_bytes()
    assert not any(n.startswith('transcoder/') or n in {
        'sources_custom/hooks/systems/addon_registry/transcoder.php', 'data_custom/receive_transcoded_file.php'
    } or n.split('/')[-1] in {'local-video-worker.php', 'local-video-cms.php', 'worker.json'} for n in names)
    print('PASS', label, 'Galleries runtime, ownership and exclusions')


def check_tar(label, stream):
    with tarfile.open(fileobj=stream, mode='r:*') as archive:
        check(label, archive.getnames(), lambda name: archive.extractfile(name).read())


for sql in ('install.sql', 'install1.sql'):
    for name in owned:
        assert (root / sql).read_text().count("'galleries', '" + name + "'") == 1
with one('composr_upgrader-*.cms').open('rb') as f:
    check_tar('upgrade', f)
with one('composr-*.tar.gz').open('rb') as f:
    check_tar('tar', f)
with zipfile.ZipFile(one('composr_manualextraction_installer-*.zip')) as manual:
    check('manual', manual.namelist(), manual.read)
with zipfile.ZipFile(one('composr_quick_installer-*.zip')) as quick:
    check_tar('quick', io.BytesIO(quick.read('data.cms')))
