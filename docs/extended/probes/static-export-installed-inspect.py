import json
from pathlib import Path
ns={}
exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns)
a,b=Path('before.tar.gz'),Path('installed.tar.gz')
before,after=map(ns['sql'],[a,b])
delta={}
for n in ('f_forums','group_category_access','group_privileges','actionlogs','modules','blocks','addons','addons_files','addons_dependencies'):
 old,new=[ns['table'](s,'cms_'+n)[-1] for s in (before,after)]
 rows=[new[k] for k in new.keys()-old.keys()]
 print(n,len(rows),'removed',len(old.keys()-new.keys()),'different',sum(new[k]!=old[k] for k in old.keys()&new.keys()))
 if n in ('f_forums','group_category_access','group_privileges'):
  print(str(rows[:1])[:650])
  delta[n]=rows
 elif n=='actionlogs':print([(v['the_type'],v['param_a']) for v in rows])
json.dump(delta,open('additions.json','w'))
