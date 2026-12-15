"""Check a private FastCGI response without extracting or executing any archive member."""
import io
import pathlib
import sys
import tarfile
from email.parser import BytesParser

phase, path = sys.argv[1:]
assert phase in ('empty', 'core', 'custom', 'repeat')
raw = pathlib.Path(path).read_bytes()
header, body = raw.split(b'\r\n\r\n', 1)
headers = BytesParser().parsebytes(header)
assert headers.get('Status', '200').startswith('200')
assert headers.get_all('Content-Disposition') == ['attachment; filename="mycustomprofile.tar"']
assert headers.get_content_type() == 'application/octet-stream'
assert len(body) % 512 == 0 and body[-1024:] == bytes(1024)
with tarfile.open(fileobj=io.BytesIO(body), mode='r:') as archive:
    hook = 'sources_custom/hooks/modules/admin_setupwizard_installprofiles/mycustomprofile.php'
    assert archive.getnames() == [hook, 'addon.inf']
    assert all(m.isfile() for m in archive)
    assert body[archive.offset:] == bytes(1024)
    meta = archive.extractfile('addon.inf').read().decode()
    assert 'organisation="W15 Synthetic"' in meta
    php = archive.extractfile(hook).read().decode()
    assert '"news"' in php and '"points"' in php
    assert 'site_closed' not in php and 'w15_same' not in php
    populated = phase != 'empty'
    assert ('"w15_layout"=>"wide"' in php) == populated
    assert ('set_option("w15_colour", "blue")' in php) == populated
    assert php.count('set_option(') == int(populated)
    assert ('"main_news"' in php) == populated
    for size in ('3', '7'):
        expected = phase == 'core' if size == '3' else phase in ('custom', 'repeat')
        assert (f'"max"=>"{size}"' in php) == expected
    if phase == 'repeat':
        with tarfile.open(fileobj=io.BytesIO(pathlib.Path(path.replace('-repeat.out', '-custom.out')).read_bytes().split(b'\r\n\r\n', 1)[1]), mode='r:') as previous:
            for name in archive.getnames():
                assert archive.extractfile(name).read() == previous.extractfile(name).read()
print('PASS', phase, len(body), 'bytes')
