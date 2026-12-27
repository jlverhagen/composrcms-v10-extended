"""Offline #208 checks for synthetic RFC 5322 captures. Never sends mail."""
from email import policy
from email.parser import BytesParser
from pathlib import Path
import argparse
import re


def check(condition, message):
    if not condition:
        raise ValueError(message)


def verify(path, language, direction, attachment=False):
    message = BytesParser(policy=policy.default).parsebytes(path.read_bytes())
    parts = list(message.walk())
    check(not any(p.defects for p in parts), 'Malformed MIME structure')
    check('世界' in str(message['Subject']), 'Missing Unicode subject')
    check(message.get_content_type() == ('multipart/mixed' if attachment else 'multipart/alternative'), 'Unexpected envelope')
    for subtype in ('plain', 'html'):
        body = [p for p in parts if p.get_content_type() == 'text/' + subtype and not p.is_attachment()]
        check(len(body) == 1 and body[0].get_content_charset() == 'utf-8', 'Expected one UTF-8 ' + subtype + ' part')
    plain = message.get_body(('plain',)).get_content()
    html = message.get_body(('html',)).get_content()
    check(plain.replace('\r\n', '\n').strip() == 'Owned 208 café\n\n**Format**', 'Plain wrapper changed')
    check(f'<html lang="{language}" dir="{direction}">' in html, 'Wrong recipient language or direction')
    check('<style' in html and '{CSS}' not in html, 'Missing or unresolved CSS')
    check('&lt;tag&gt;' in html and '<tag>' not in html, 'Title escaping')
    check('font-size: 100%' in html and 'line-height: 1.5' in html, 'Relative sizing missing')
    body = html.split('<body', 1)[-1]
    check('word-wrap: break-word' in body and 'overflow-wrap: anywhere' in body, 'Missing long-link wrapping')
    check('Owned 208 café' in body and 'Format' in body, 'Missing message')
    check(not re.search(r'email_logo|email_footer', body), 'Unexpected branding')
    files = [(p.get_filename(), p.get_payload(decode=True)) for p in parts if p.is_attachment()]
    check(files == ([('fixture.txt', b'mail208\n')] if attachment else []), 'Attachment mismatch')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('path', type=Path)
    parser.add_argument('language', choices=['en', 'ar'])
    parser.add_argument('--attachment', action='store_true')
    args = parser.parse_args()
    verify(args.path, args.language, 'rtl' if args.language == 'ar' else 'ltr', args.attachment)
    print('PASS', args.path, args.language)
