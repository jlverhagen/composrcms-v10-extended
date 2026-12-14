from pathlib import Path
import json,hashlib,re,os
p=Path('/home/composr/public_html')
c=Path('/root/composr-catalogue-refresh-20261205/core')
t=p.parent/'w15-shoutr-live-20261213'
r=Path('/root/composr-reported-content-20261213')
sha=lambda x:hashlib.sha256(x.read_bytes()).hexdigest()
b=json.load(open(r/'baseline-test.json'))
old=b['fixtures']
assert old.pop('sources_custom/hooks/systems/startup/w15_reported_content_1213.php')==sha(r/'startup-retired.php')
assert len(old)==727 and all(sha(p/n)==h for n,h in old.items())
assert sha(p/'_config.php')==b['config_sha256'] and sha(p/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256']
files=re.findall("'([^']+[.](?:php|js|css|tpl))'",(c/'sources_custom/hooks/systems/addon_registry/shoutr.php').read_text().split('function get_file_list')[1])
assert len(files)==7 and not any((p/n).exists() for n in files)
json.dump({n:sha(c/n) for n in files},open(t/'expected.json','x'))
logs={n:[os.stat(n).st_ino,os.stat(n).st_size] for n in b['logs']}
json.dump(dict(files=old,logs=logs),open('baseline.json','x'))
print(len(old),len(files),len(logs))
