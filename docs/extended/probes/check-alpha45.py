"""Offline refusal checks using a stock installed alpha.45 directory as input."""
from pathlib import Path
from tempfile import TemporaryDirectory
import runpy
import sys

module = runpy.run_path(str(Path(__file__).with_name('stage-alpha45.py')))
stage = module['stage']
with TemporaryDirectory() as folder:
    base = Path(folder)
    site = base / 'site'
    for name in module['EXPECTED']:
        path = site / name
        path.parent.mkdir(exist_ok=True, parents=True)
        path.write_bytes((Path(sys.argv[1]) / name).read_bytes())
    out = base / 'output'
    stage(site, out)
    assert sorted(p.name for p in out.iterdir()) == ['addons2.php', 'upgrade.php']
    assert (out / 'addons2.php').read_text().count("!function_exists('extended_distribution_id') && !function_exists('extended_distribution_version')") == 2
    assert (out / 'upgrade.php').read_text().count("$current === '2026.12.1-alpha.45' && $matches[1] === '2027.01.1-alpha.46'") == 1

    def refuse(target):
        try:
            stage(site, target)
        except (ValueError, FileExistsError):
            return
        raise AssertionError('Unexpected transition acceptance')

    refuse(out)
    refuse(site / 'inside')
    for name in module['EXPECTED']:
        path = site / name
        original = path.read_bytes()
        path.write_bytes(original + b' ')
        refuse(base / 'bad')
        path.write_bytes(original)
        path.rename(base / 'other')
        path.symlink_to(base / 'other')
        refuse(base / 'bad')
        path.unlink()
        (base / 'other').rename(path)
    assert not (base / 'bad').exists()
    print('Transition checks passed')
