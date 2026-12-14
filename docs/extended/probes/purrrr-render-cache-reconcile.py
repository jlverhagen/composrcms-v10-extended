"""Prove first four native box caption cache writes before updating only audit IOTD hash."""
from pathlib import Path
import json,os
b=Path('/root/composr-purrrr-20261212');p=Path('/home/composr/w15-purrrr-live-20261212')
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns)
a,c=[ns['sql'](b/n)for n in('after-seed-quarantine.tar.gz','after-first-render.tar.gz')]
x,y=[ns['table'](s,'cms_iotd')[2]for s in(a,c)];assert x.keys()==y.keys()
owned=json.loads((p/'owned-seeds.json').read_text());ids={str(r['id'])for r in owned[:4]};changes=[]
for k,row in x.items():
 fields=[f for f in row if row[f]!=y[k][f]]
 if fields:assert row['id']in ids and fields==['caption__text_parsed'];changes.append({'id':row['id'],'fields':fields})
assert len(changes)==4
names=list(json.loads((b/'seed-proof.json').read_text())['tables']);proof=ns['compare'](b/'after-seed-quarantine.tar.gz',b/'after-first-render.tar.gz',names)
for name,r in proof['tables'].items():
 if name in('iotd','post_tokens','values'):continue
 assert not r['added_keys']and not r['removed_keys']and not r['changed_fields'],(name,r)
(p/'expected-render-iotd.json').write_text(json.dumps(list(y.values())))
(p/'state-pre-render.json').write_bytes((p/'state.json').read_bytes())
s=(p/'preservation.php').read_text();start=s.index(" if($phase==='reconcile_purrrr_seeds')");end=s.index("$ck($state['prior']===$snapshot(),'all_baseline_rows_before');",start);branch=s[start:end].replace('reconcile_purrrr_seeds','reconcile_purrrr_render').replace('purrrr_seed_reconciled','purrrr_render_reconciled').replace('expected-all-iotd.json','expected-render-iotd.json').replace('40native seed additions retained; only3new current flags quarantined, all original4IOTDs exact. New private audit hash only; old guard/state untouched.','Only four owned native caption parsed-cache writes proven; original rows and content exact. Audit hash only updated.')
assert "reconcile_purrrr_render"not in s
(p/'preservation.php').write_text(s[:end]+branch+s[end:])
for n in('expected-render-iotd.json','state-pre-render.json','preservation.php'):(p/n).chmod(0o600);os.chown(p/n,1003,1003)
(b/'render-cache-proof.json').write_text(json.dumps({'changes':changes,'comparison':proof},indent=2));print(json.dumps({'owned_cache_rows':len(changes),'all_original_rows_exact':True}))
