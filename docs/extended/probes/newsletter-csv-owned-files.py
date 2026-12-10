"""Prepare private synthetic CSV files without overwriting any existing path."""
import json
import os
from pathlib import Path
import pwd

root = Path('/home/composr/w15-alpha28-live-20261210/csv')
root.mkdir(mode=0o700)
masters = root/'input-masters'
masters.mkdir()
inputs = {'empty': '', 'blank': '\n', 'comma-header': 'email,forename,surname\n',
          'semicolon-header': 'email;forename;surname\n'}
for name, text in inputs.items():
    (masters/(name+'.csv')).write_text(text)
cases = {
    'missing': (None, {}), 'empty': ('', {}), 'blank': ('\n', {}),
    'normal': ('w15-first@example.invalid\nw15-second@example.invalid\n',
               {'w15-first@example.invalid': True, 'w15-second@example.invalid': True}),
    'quoted': ('"w15-comma,name@example.invalid",ignored\n', {'w15-comma,name@example.invalid': True}),
    'unicode': ('w15-é@example.invalid\n', {'w15-é@example.invalid': True}),
    'duplicate': ('w15-repeat@example.invalid\nw15-repeat@example.invalid\n', {'w15-repeat@example.invalid': True}),
}
for name, (text, _) in cases.items():
    folder = root/'block-cases'/name/'uploads/website_specific'
    folder.mkdir(parents=True)
    if text is not None:
        (folder/'newsletter_blocked.csv').write_text(text)
(root/'expected-blocks.json').write_text(json.dumps({k:v[1] for k,v in cases.items()}, ensure_ascii=False))
u = pwd.getpwnam('composr')
for path in [root, *root.rglob('*')]:
    os.chown(path, u.pw_uid, u.pw_gid)
    os.chmod(path, 0o700 if path.is_dir() else 0o600)
print(json.dumps({'import_masters':len(inputs), 'block_cases':len(cases)}))
