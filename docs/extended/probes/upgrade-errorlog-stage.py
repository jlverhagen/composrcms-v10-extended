"""Run in a private staging directory with the verified release directory as argument."""
import io
import pathlib
import sys
import tarfile
import zipfile

release = pathlib.Path(sys.argv[1])
log = 'data_custom/errorlog.php'
reg = 'sources/hooks/systems/addon_registry/errorlog.php'
wanted = [reg, log, 'install.php', '_config.php.template', 'install.sql']
def subset(stream):
    with tarfile.open(fileobj=stream, mode='r:*') as archive:
        return {p: archive.extractfile(p).read() for p in wanted if p in archive.getnames()}

with zipfile.ZipFile(next(release.glob('composr_quick*.zip'))) as z:
    quick = subset(io.BytesIO(z.read('data.cms')))
with zipfile.ZipFile(next(release.glob('composr_manual*.zip'))) as z:
    manual = {p: z.read(p) for p in wanted if p in z.namelist()}
    pathlib.Path('standalone.php').write_bytes(z.read('data/upgrader2.php'))
with next(release.glob('*.tar.gz')).open('rb') as f:
    full = subset(f)
with next(release.glob('*.cms')).open('rb') as f:
    upgrade = subset(f)
assert log not in upgrade and reg in upgrade
for name, items in [('manual',manual), ('quick',quick), ('full',full), ('upgrade',upgrade)]:
    assert items[reg] == upgrade[reg]
    if name != 'upgrade':
        assert items[log] == b'<?php return; ?>\n'
    with tarfile.open(name+'.tar','x',format=tarfile.USTAR_FORMAT) as out:
        for path, data in items.items():
            entry = tarfile.TarInfo(path)
            entry.size = len(data)
            entry.mtime = 1700000000
            out.addfile(entry, io.BytesIO(data))
    print(name,len(items))
