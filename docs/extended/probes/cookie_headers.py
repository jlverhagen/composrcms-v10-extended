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
# Exercise the native login caller so missing flags cannot be masked by the probe.
driver = (root / 'sources/forum/cns.php').read_text()
start = driver.index('public function forum_create_cookie(')
method = driver[start:driver.index('\n    }', start) + 6]
code += """
function get_member_cookie() {return 'test_user';}
function get_pass_cookie() {return 'test_pass';}
class CookieFixture {
    public function get_member_row_field($id, $field) {
        return $field === 'm_pass_hash_salted' ? 'sample' : 'hashed';
    }
    """ + method + """
}
set_session_id('sample', getenv('TEST_USER') === 'guest');
(new CookieFixture())->forum_create_cookie(42, null, 'unused');
cms_setcookie('test_pref', 'sample', true);
echo 'OK';
"""
failures = set()
# Check CNS logout for separate and shared cookies without a live session.
logout = """<?php
function get_member_cookie() {return 'test_user';}
function get_pass_cookie() {return $GLOBALS['pass_name'];}
function cms_eatcookie($name) {$GLOBALS['expired'][] = $name;}
function get_session_id() {return '';}
function get_forum_type() {return 'cns';}
function require_code($file) {}
function cms_setcookie($name, $value, $session) {}
"""
logout += function('users_active_actions', 'handle_active_logout')
logout += """
foreach (['test_pass', 'test_user:pass'] as $pass_name) {
    $expired = [];
    $expected = ($pass_name === 'test_pass') ? ['test_user', 'test_pass'] : ['test_user'];
    $_COOKIE = array_fill_keys($expected, 'sample');
    $_COOKIE['pref'] = 'keep';
    handle_active_logout();
    if (($expired !== $expected) || ($_COOKIE !== ['pref' => 'keep'])) {
        exit(1);
    }
}
echo 'OK';
"""
with tempfile.TemporaryDirectory() as tmp:
    path = Path(tmp) / 'logout.php'
    path.write_text(logout)
    env = dict(REDIRECT_STATUS='200', REQUEST_METHOD='GET', SCRIPT_FILENAME=str(path))
    result = subprocess.run([cgi], env=env, capture_output=True, check=True)
    assert not result.stderr and result.stdout.endswith(b'\r\n\r\nOK')
print('CNS logout PASS')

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
        assert {c[0] for c in cookies} == {'test_session=sample', 'test_user=42', 'test_pass=sample', 'test_pref=sample'}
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
