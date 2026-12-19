"""Private CGI upgrade acceptance on a throwaway, unserved copy of the #193 fixture."""
import base64
import html
import io
import os
from pathlib import Path
import re
import secrets
import subprocess
import sys
import tarfile
from urllib.parse import urlencode, urlsplit

root = Path.cwd()
site = root / 'site'
socket = root / 'private.sock'
if not __debug__ or os.getuid() == 0:
    raise RuntimeError('Run as the disposable site owner with assertions enabled')
assert root.parent == Path('/tmp') and root.name.startswith('upgrade9.')
assert root.stat().st_mode & 0o077 == 0 and socket.is_socket()
assert site.resolve() == site and not any(p.is_symlink() for p in site.rglob('*'))
assert not (site / 'install.php').exists()
os.umask(0o077)


def sql(statement):
    return subprocess.check_output(['mariadb', '--no-defaults', '--socket=' + str(socket),
                                    '-NB', 'cms193', '-e', statement], text=True).strip()


assert sql('SELECT @@datadir,@@skip_networking') == str(root / 'db') + '/\t1'
cfg = site / '_config.php'
config = cfg.read_text()
assert all("'" + s + "'" in config for s in ('cms193', 'c193_', 'localhost'))
secret = secrets.token_hex(24)
encoded = subprocess.check_output(['php', '-r', 'echo password_hash(trim(fgets(STDIN)), PASSWORD_DEFAULT);'],
                                  text=True, input=secret + '\n')
for key, value in [('master_password', encoded), ('base_url', 'http://localhost')]:
    prefix = "$SITE_INFO['" + key + "']"
    config, changes = re.subn('^' + re.escape(prefix) + r'\s*=.*$', lambda m: prefix + " = '" + value + "';",
                              config, flags=re.M)
    assert changes == 1
cfg.write_text(config)
login = {'given_password': secret, 'uses_ftp': '0'}
immediate = site / 'data/upgrader2.php'
ordinary = site / 'lang/EN/upgrade.ini'
original = immediate.read_bytes(), ordinary.read_bytes()
package = site / 'data_custom/fixture9.cms'
registry = 'sources/hooks/systems/addon_registry/'
staged = [site / 'data_custom' / name for name in ('upgrader.tmp', 'upgrader.cms.tmp')]
assert not any(p.exists() for p in staged)
closed = "SELECT c_value FROM c193_config WHERE c_name='site_closed'"
assert sql(closed) in ('0', '1')
assert sys.argv[1] in ('baseline', 'verify')


def request(query, fields=None, script='upgrader.php'):
    data = urlencode(fields or {}).encode()
    env = dict(SCRIPT_FILENAME=str(site / script), SCRIPT_NAME='/' + script, DOCUMENT_ROOT=str(site),
               SERVER_NAME='localhost', HTTP_HOST='localhost', SERVER_PORT='80', SERVER_PROTOCOL='HTTP/1.1',
               REMOTE_ADDR='127.0.0.1', SERVER_ADDR='127.0.0.1', REDIRECT_STATUS='200',
               REQUEST_METHOD='POST' if fields else 'GET', REQUEST_URI='/' + script + '?' + query,
               QUERY_STRING=query, CONTENT_TYPE='application/x-www-form-urlencoded', CONTENT_LENGTH=str(len(data)))
    cmd = ['/opt/remi/php' + version + '/root/usr/bin/php-cgi']
    for setting in ('mysqli.default_socket=' + str(socket), 'sendmail_path=/bin/false', 'allow_url_fopen=0',
                    'memory_limit=512M', 'display_errors=1'):
        cmd.extend(['-d', setting])
    response = subprocess.run(cmd, input=data, cwd=site, env=env, capture_output=True, timeout=45)
    assert response.returncode == 0 and not response.stderr
    body = response.stdout.partition(b'\r\n\r\n')[2].decode(errors='replace')
    assert body and not re.search(r'PHP (?:Warning|Deprecated|Notice)|Fatal error:|Uncaught \w+', body, re.I)
    return body


def check_form(is_open):
    url = 'https://example.invalid/file.cms?x=1&part=two'
    query = 'type=file_upgrade&' + urlencode({'tar_url': base64.b64encode(url.encode()).decode()})
    assert query in html.unescape(request(query))
    form = request(query, login)
    assert 'value="' + html.escape(url) + '"' in form
    assert ('name="close_site_before_upgrade"' in form) == is_open
    assert ('The site is open. Close it before upgrading files' in form) == is_open
    assert 'name="dry_run"' in form


def upgrade(case, checked, dry=False, reject=False):
    before = sql(closed)
    marker = version + case
    next_files = (original[0] + b'\n// ' + marker.encode() + b'\n',
                  original[1] + b'\nUPGRADE9_MARKER=' + marker.encode() + b'\n')
    payload = {registry + 'core_upgrader.php': (site / registry / 'core_upgrader.php').read_bytes(),
               'data/upgrader2.php': next_files[0], 'lang/EN/upgrade.ini': next_files[1]}
    if dry:
        payload[registry + 'upgrade9_new.php'] = b"""<?php
class Hook_addon_registry_upgrade9_new
{
    public function get_dependencies()
    {
        return array('previously_in_addon' => array('upgrade9_old'));
    }
    public function get_file_list()
    {
        return array('data_custom/upgrade9.txt');
    }
}
"""
        payload['data_custom/upgrade9.txt'] = b'test'
    with tarfile.open(package, 'w', format=tarfile.USTAR_FORMAT) as archive:
        for path, data in payload.items():
            entry = tarfile.TarInfo(path)
            entry.size = len(data)
            entry.mtime = 1800000000
            archive.addfile(entry, io.BytesIO(data))
    fields = dict(login, url='http://localhost/data_custom/fixture9.cms')
    if checked:
        fields['close_site_before_upgrade'] = '1'
    if dry:
        fields['dry_run'] = '1'
    body = request('type=_file_upgrade', fields)
    iframe = re.search(r'<iframe[^>]*src="([^"]+)"', body)
    if case == 'dry':
        assert 'upgrade9_old</kbd> renamed to <kbd>upgrade9_new' in body
        assert 'Packing file into addon archive' in body
    if dry or reject:
        assert sql(closed) == before
        assert not iframe and not any(p.exists() for p in staged)
        assert (immediate.read_bytes(), ordinary.read_bytes()) == original
        if reject:
            assert 'The site could not be closed' in body
        else:
            assert 'UPGRADE9_MARKER' not in body and 'lang/EN/upgrade.ini' in body
    else:
        expected = '1' if checked else before
        assert sql(closed) == expected and immediate.read_bytes() == next_files[0]
        assert iframe and ordinary.read_bytes() == original[1]
        target = urlsplit(html.unescape(iframe[1]))
        assert target.hostname == 'localhost' and target.path == '/data/upgrader2.php'
        request(target.query, script='data/upgrader2.php')
        assert ordinary.read_bytes() == next_files[1] and sql(closed) == expected
        assert not any(p.exists() for p in staged)
        immediate.write_bytes(original[0])
        ordinary.write_bytes(original[1])
    print(version, case, 'ok', flush=True)


for version in (['82'] if sys.argv[1] == 'baseline' else ['82', '83', '84', '85']):
    request('type=open_site', login)
    assert sql(closed) == '0'
    check_form(True)
    sql("CREATE TRIGGER upgrade9_hold BEFORE UPDATE ON c193_config FOR EACH ROW "
        "SET NEW.c_value=IF(OLD.c_name='site_closed',OLD.c_value,NEW.c_value)")
    try:
        if sys.argv[1] == 'baseline':
            try:
                upgrade('baseline', True)
            except AssertionError:
                assert sql(closed) == '0' and immediate.read_bytes() != original[0]
                print('Reproduced extraction with the stored site still open')
            else:
                raise RuntimeError('Baseline did not reproduce')
            break
        upgrade('blocked', True, reject=True)
    finally:
        sql('DROP TRIGGER upgrade9_hold')
    old = site / registry / 'upgrade9_old.php'
    assert not old.exists()
    archive = site / 'imports/addons/upgrade9_new.tar'
    pending = archive.with_suffix('.new.tar')
    assert not archive.exists() and not pending.exists()
    with tarfile.open(archive, 'w') as out:
        out.addfile(tarfile.TarInfo('data_custom/upgrade9.txt'))
    saved = archive.read_bytes()
    pending.write_bytes(b'preserve')
    old.write_text('<?php\n')
    sql("INSERT INTO c193_addons VALUES ('upgrade9_old','','','10','','','','',1)")
    try:
        upgrade('dry', True, dry=True)
        assert archive.read_bytes() == saved and pending.read_bytes() == b'preserve'
        assert sql("SELECT addon_name FROM c193_addons WHERE addon_name LIKE 'upgrade9%'") == 'upgrade9_old'
    finally:
        pending.unlink(missing_ok=True)
        archive.unlink()
        old.unlink()
        sql("DELETE FROM c193_addons WHERE addon_name IN ('upgrade9_old','upgrade9_new')")
    upgrade('unchecked', False)
    upgrade('checked', True)
    check_form(False)
    upgrade('closedDry', False, dry=True)
    upgrade('closed', False)
    assert sql(closed) == '1'
