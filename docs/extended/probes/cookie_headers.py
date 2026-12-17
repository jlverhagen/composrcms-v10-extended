"""Exercise Core cookie writers using PHP CGI and synthetic values only."""
from pathlib import Path
import itertools
import subprocess
import sys
import tempfile

# Run from the Core root with python3 docs/extended/probes/cookie_headers.py . /path/to/php-cgi

root = Path(sys.argv[1]).resolve()
cgi = sys.argv[2]

def function(file, name):
    source = (root / 'sources' / (file + '.php')).read_text()
    start = source.index('function ' + name + '(')
    return source[start:source.index('\n}', start) + 2] + '\n'

code = """<?php
error_reporting(E_ALL);
function cms_srv($key) {return $_SERVER[$key] ?? '';}
function get_session_cookie() {return 'test_session';}
function get_cookie_path() {return '/cms/';}
function get_cookie_domain() {return getenv('TEST_DOMAIN') ?: '';}
function get_cookie_days() {return 7;}
function get_option($key) {return '1';}
function get_base_url($mode = null) {return (tacit_https() ? 'https' : 'http') . '://example.invalid/cms';}
function get_magic_quotes_gpc() {return false;}
function has_cookies() {return true;}
function get_session_id() {return 'sample';}
"""
code += function('global', 'tacit_https')
code += function('users_active_actions', 'cms_setcookie')
code += function('users_inactive_occasionals', 'set_session_id')
code += """
set_session_id('sample', getenv('TEST_USER') === 'guest');
cms_setcookie('test_user', 'sample', false, true);
cms_setcookie('test_pass', 'sample', false, true);
cms_setcookie('test_pref', 'sample', true);
echo 'OK';
"""
failures = set()
count = 0
with tempfile.TemporaryDirectory() as tmp:
    path = Path(tmp) / 'test.php'
    path.write_text(code)
    for scheme, domain, user in itertools.product(('http', 'https', 'forwarded'), ('', 'example.invalid'), ('guest', 'member')):
        env = dict(REDIRECT_STATUS='200', REQUEST_METHOD='GET', SCRIPT_FILENAME=str(path),
                   TEST_DOMAIN=domain, TEST_USER=user, HTTPS='on' if scheme == 'https' else 'off',
                   HTTP_X_FORWARDED_PROTO='https' if scheme == 'forwarded' else '')
        result = subprocess.run([cgi, '-n'], env=env, capture_output=True, check=True)
        headers, body = result.stdout.decode().split('\r\n\r\n', 1)
        assert body.strip() == 'OK' and not result.stderr, body[:180]
        cookies = [line[12:].lower().split('; ') for line in headers.splitlines() if line.lower().startswith('set-cookie: ')]
        assert len(cookies) == 4
        assert {c[0] for c in cookies} == {n + '=sample' for n in ('test_session', 'test_user', 'test_pass', 'test_pref')}
        for parts in cookies:
            name = parts[0].split('=')[0]
            auth = name in ('test_user', 'test_pass')
            session = name == 'test_session'
            flags = set(parts[1:])
            assert {f for f in flags if f.startswith('domain=')} == ({'domain=' + domain} if domain else set())
            expected = {'path=/cms/': True, 'secure': (session or auth) and scheme != 'http',
                        'httponly': auth, 'samesite=lax': session or auth, 'domain=example.invalid': bool(domain)}
            for flag, want in expected.items():
                if (flag in flags) != want:
                    failures.add((name, flag))
            assert any(f.startswith('expires=') for f in flags) == (auth or (session and user == 'guest'))
            count += 1
print(count, 'cookies', sorted(failures) or 'PASS')
sys.exit(bool(failures))
