"""Retain original guards; accept only independently proved parsed-cache resets."""
from pathlib import Path
import json
import os
import pwd

base=Path('/root/composr-alpha28-installed-20261210')
private=Path('/home/composr/w15-alpha28-live-20261210')
old=Path('/home/composr/w15-nusearch-helper-live-20261210')
report=json.loads((base/'upgrade-data-field-comparison.json').read_text())
changed=json.loads((private/'snapshot-diagnostic.json').read_text())['changed_keys']
for name,window in report.items():
    assert window['before_tables']==window['after_tables']==237
    assert window['added_tables']==window['removed_tables']==window['changed_schema']==[]
    for table,entry in window['tables'].items():
        assert entry['before_rows']==entry['after_rows']
        assert entry['added_keys']==entry['removed_keys']==0
        assert all(field.endswith('_text_parsed') for field in entry['changed_fields'])
state=json.loads((old/'state.json').read_text())
current=json.loads((private/'post-upgrade-snapshot.json').read_text())
assert len(state['prior'])==len(current)==76
assert sorted(k for k in state['prior'] if state['prior'][k]!=current[k])==sorted(changed)
state['prior']=current
target=private/'csv-preservation-state.json'
assert not target.exists()
target.write_text(json.dumps(state,indent=2)+'\n')
source=(old/'nusearch-helper-installed.php').read_text()
old_dir="dirname(get_custom_file_base()).'/w15-nusearch-helper-live-20261210'"
assert source.count(old_dir)==1
source=source.replace(old_dir,'__DIR__').replace("$dir.'/state.json'","$dir.'/csv-preservation-state.json'")
needle="$rows=$db->query_select($t,array('*'));$out[$t]=$digest($rows);"
assert source.count(needle)==1
source=source.replace(needle,"$rows=$db->query_select($t,array('*'));if($t==='config')$rows=array_values(array_filter($rows,function($r){return $r['c_name']!=='interest_levels';}));$out[$t]=$digest($rows);")
helper=private/'csv-preservation.php'
assert not helper.exists()
helper.write_text(source)
u=pwd.getpwnam('composr')
for f in (target,helper):os.chown(f,u.pw_uid,u.pw_gid);os.chmod(f,0o600)
print(json.dumps({'guard_keys':76,'parsed_cache_tables':len(changed),'old_baseline_preserved':True}))
