from pathlib import Path
import json,hashlib,re,os
p=Path('/home/composr/public_html')
c=Path('/root/composr-catalogue-refresh-20261205/core')
t=p.parent/'w15-simplified-emails-live-20261213'
r=Path('/root/composr-reported-content-20261213')
sha=lambda x:hashlib.sha256(x.read_bytes()).hexdigest()
b=json.load(open(r/'baseline-test.json'))
old=json.load(open('/root/composr-group-avatars-20261213/retained-fixture-manifest.json'))
assert len(old)==736 and all(sha(p/n)==h for n,h in old.items())
assert sha(p/'_config.php')==b['config_sha256'] and sha(p/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256']
files=re.findall("'([^']+[.](?:php|js|css|tpl|txt))'",(c/'sources_custom/hooks/systems/addon_registry/simplified_emails.php').read_text().split('function get_file_list')[1])
assert len(files)==3 and not any((p/n).exists() for n in files)
json.dump({n:sha(c/n) for n in files},open(t/'expected.json','x'))
logs={n:[os.stat(n).st_ino,os.stat(n).st_size] for n in b['logs']}
json.dump(dict(files=old,logs=logs),open('baseline.json','x'))
print(len(old),len(files),len(logs))
