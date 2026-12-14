"""Validate private FastCGI output without printing cookies or command text."""
from pathlib import Path
import sys
import xml.etree.ElementTree as ET


def check(directory):
    for version in ('8.2', '8.3', '8.4', '8.5'):
        for phase, expected in [('plain', 'ordinary'), ('render', 'rendered'),
                                ('error', 'ordinary error'), ('late', 'late error')]:
            file = directory / (version.replace('.', '') + '-' + phase + '.out')
            headers, body = file.read_bytes().split(b'\r\n\r\n', 1)
            fields = {}
            for line in headers.decode('latin1').splitlines():
                name, value = line.split(':', 1)
                fields.setdefault(name.lower(), []).append(value.strip())
            assert fields['x-w15-php'][0].startswith(version + '.'), file
            assert fields.get('status', ['200'])[0].split()[0] == '200', file
            assert fields['content-security-policy'] == ["default-src 'none'"], file
            assert fields['content-type'][0].lower().replace(' ', '') == 'text/xml;charset=utf-8', file
            assert body.startswith(b'<?xml'), file
            root = ET.fromstring(body)
            assert root.tag == 'response' and len(root.findall('result')) == 1, file
            assert root.findtext('result/stdout') == expected, file
            assert bool(root.findtext('result/stderr')) == (phase in ('error', 'late')), file
            if phase == 'plain':
                assert any('commandr_state=' in value for value in fields.get('set-cookie', [])), file
    print('16 Commandr responses passed')


if __name__ == '__main__':
    if not __debug__:
        sys.exit('Run without -O')
    check(Path(sys.argv[1]))
