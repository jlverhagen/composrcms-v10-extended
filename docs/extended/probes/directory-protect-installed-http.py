#!/usr/bin/env python3
"""Owned fixture preparation and real unauthenticated HTTPS requests; no cookies."""
import concurrent.futures
import hashlib
import json
import os
from pathlib import Path
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path('/home/composr/public_html')
PRIVATE = Path('/home/composr/w15-directory-protect-live-20261207')
BASE = 'https://composr.duckdns.org'
FOLDER = 'w15_directory_protect_1207'
PUBLIC_PAGE = ROOT / 'pages/comcode_custom/EN/w15_directory_public_1207.txt'
ADMIN_PAGE = ROOT / 'adminzone/pages/comcode_custom/EN/w15_directory_private_1207.txt'


def digest(data):
    return hashlib.sha256(data).hexdigest()


def prepare():
    folder = ROOT / FOLDER
    assert not folder.exists(), 'owned fixture directory must be new'
    assert not PUBLIC_PAGE.exists() and not ADMIN_PAGE.exists(), 'owned page collision'
    folder.mkdir(mode=0o755)
    payloads = {f'public{i}.txt': f'W15_DIRECTORY_PUBLIC_{i}_1207\nHarmless owned fixture.\n'.encode() for i in range(6)}
    payloads.update({'clip.bin': bytes(range(256)) * 2,
                     'private.txt': b'W15_DIRECTORY_PRIVATE_1207_ONLY\nHarmless owned access fixture.\n',
                     'orphan.txt': b'W15_DIRECTORY_UNLINKED_1207\n'})
    for name, data in payloads.items():
        (folder / name).write_bytes(data)
        (folder / name).chmod(0o644)
    # This rule affects only the newly owned directory; root .htaccess is untouched.
    rewrite = ('RewriteEngine On\nRewriteRule ^(.+)$ /data_custom/directory_protect.php?file='
               + FOLDER + '/$1 [QSA,L]\n')
    (folder / '.htaccess').write_text(rewrite)
    (folder / '.htaccess').chmod(0o644)
    links = []
    for i in range(6):
        name = f'{FOLDER}/public{i}.txt'
        target = name if i < 2 else '/' + name if i < 4 else BASE + '/' + name
        quote = '"' if i % 2 == 0 else "'"
        links.append('<a href=' + quote + target + quote + '>Owned public fixture ' + str(i) + '</a>')
    links.append(f'<a href="{FOLDER}/clip.bin">Owned binary fixture</a>')
    PUBLIC_PAGE.write_text('[title]W15 Directory Protect public association[/title]\n[semihtml]'
                           + '\n'.join(links) + '[/semihtml]\n')
    ADMIN_PAGE.write_text('[title]W15 Directory Protect private association[/title]\n'
                          + '[semihtml]<a href="/' + FOLDER + '/private.txt">Owned private fixture</a>[/semihtml]\n')
    for page in (PUBLIC_PAGE, ADMIN_PAGE):
        page.chmod(0o640)
    manifest = {'payloads': {name: {'bytes': len(data), 'sha256': digest(data)} for name, data in payloads.items()},
                'public_page_sha256': digest(PUBLIC_PAGE.read_bytes()),
                'admin_page_sha256': digest(ADMIN_PAGE.read_bytes()),
                'rewrite_sha256': digest(rewrite.encode())}
    (PRIVATE / 'fixtures.json').write_text(json.dumps(manifest, indent=2))
    print(json.dumps(manifest))


def request(case, runtime):
    name, target, method, byte_range, expectation = case
    file = f'{FOLDER}/{target}'
    query = urllib.parse.urlencode({'file': file, 'w15_case': name + '_' + runtime + '_' + str(time.time_ns())})
    rewritten = name.startswith('rewrite_')
    url = BASE + '/' + file + '?w15_case=' + runtime if rewritten else BASE + '/data_custom/directory_protect.php?' + query
    headers = {'Accept-Encoding': 'identity'}
    if byte_range:
        headers['Range'] = byte_range
    req = urllib.request.Request(url, headers=headers, method=method)
    try:
        response = urllib.request.urlopen(req, timeout=40)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        body = response.read()
        status = response.status
        observed = {key.lower(): value for key, value in response.headers.items()
                    if key.lower() in {'content-type', 'content-length', 'content-range', 'accept-ranges',
                                       'content-disposition', 'cache-control', 'pragma', 'last-modified', 'content-encoding', 'transfer-encoding'}}
    source = (ROOT / file).read_bytes()
    checks = {}
    if expectation == 'deny':
        checks['no_fixture_bytes'] = source not in body and digest(body) != digest(source)
        checks['denial_response'] = status in {401, 403} or (status < 500 and b'access' in body.lower())
    else:
        expected = b'' if method == 'HEAD' else source[3:9] if expectation == 'bounded' else source[8:] if expectation == 'open' else source
        checks['http_status'] = status == (206 if expectation in {'bounded', 'open'} else 200)
        checks['exact_body'] = body == expected
        checks['native_accept_ranges'] = observed.get('accept-ranges') == 'bytes'
        checks['private_cache_control'] = 'private' in observed.get('cache-control', '')
        if method != 'HEAD' and 'content-length' in observed:
            checks['content_length'] = observed.get('content-length') == str(len(expected))
        if expectation in {'bounded', 'open'}:
            value = f'bytes 3-8/{len(source)}' if expectation == 'bounded' else f'bytes 8-{len(source)-1}/{len(source)}'
            checks['content_range'] = observed.get('content-range') == value
    result = {'case': name, 'method': method, 'range': byte_range, 'status': status,
              'body_bytes': len(body), 'body_sha256': digest(body), 'headers': observed, 'checks': checks}
    return result


def run(runtime):
    cases = [(f'quoted_link_{i}', f'public{i}.txt', 'GET', None, 'full') for i in range(6)]
    cases += [('binary_full', 'clip.bin', 'GET', None, 'full'),
              ('binary_head', 'clip.bin', 'HEAD', None, 'head'),
              ('binary_bounded', 'clip.bin', 'GET', 'bytes=3-8', 'bounded'),
              ('binary_open', 'clip.bin', 'GET', 'bytes=8-', 'open'),
              ('binary_malformed_fallback', 'clip.bin', 'GET', 'malformed', 'full'),
              ('rewrite_public', 'public0.txt', 'GET', None, 'full'),
              ('private_denied', 'private.txt', 'GET', None, 'deny'),
              ('rewrite_private_denied', 'private.txt', 'GET', None, 'deny'),
              ('unlinked_denied', 'orphan.txt', 'GET', None, 'deny')]
    with concurrent.futures.ThreadPoolExecutor(max_workers=3) as pool:
        results = list(pool.map(lambda case: request(case, runtime), cases))
    report = {'runtime_label': runtime, 'real_guest_https': True, 'requests': results,
              'checks': sum(len(r['checks']) for r in results),
              'failed_checks': [r['case'] + ':' + key for r in results for key, ok in r['checks'].items() if not ok]}
    target = PRIVATE / ('http-' + runtime + '.json')
    target.write_text(json.dumps(report, indent=2))
    target.chmod(0o600)
    print(json.dumps({'runtime': runtime, 'requests': len(results), 'checks': report['checks'],
                      'failed': report['failed_checks'], 'statuses': {r['case']: r['status'] for r in results}}))
    return bool(report['failed_checks'])


if __name__ == '__main__':
    if sys.argv[1] == 'prepare':
        prepare()
    else:
        sys.exit(run(sys.argv[1]))
