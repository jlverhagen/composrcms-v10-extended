"""Isolated declaration/captured-service replay of staged installed bytes; no live SQL."""
import pathlib,subprocess,json,shutil,re,hashlib
p=pathlib.Path('/home/composr/w15-nusearch-live-20261209');site=pathlib.Path('/home/composr/public_html');core=pathlib.Path('/root/composr-catalogue-refresh-20261205/core');root=p/'payload-root';root.mkdir()
s=(site/'sources_custom/hooks/systems/addon_registry/nusearch.php').read_text().split('public function get_file_list')[1];files=re.findall("'([^']+)'",s)
for name in files+['sources/search.php','sources/global3.php','sources/global.php']:
 f=root/name;f.parent.mkdir(parents=True,exist_ok=True);src=p/'held-composr_fulltext_indexer.php' if name.endswith('/cron/composr_fulltext_indexer.php') else site/name;shutil.copy2(src,f)
results={}
for v in ['82','83','84','85']:
 php='/opt/remi/php'+v+'/root/usr/bin/php';loader=subprocess.run([php,str(p/'nusearch-loader-order.php'),str(root)],capture_output=True,text=True);(p/('loader-order-php'+v+'.stdout')).write_text(loader.stdout);(p/('loader-order-php'+v+'.stderr')).write_text(loader.stderr);r=subprocess.run([php,str(p/'nusearch-isolated.php'),str(root)],capture_output=True,text=True);(p/('isolated-php'+v+'.stdout')).write_text(r.stdout);(p/('isolated-php'+v+'.stderr')).write_text(r.stderr);out=json.loads(r.stdout) if r.stdout else None;lint=[]
 for f in list(root.rglob('*.php'))+[p/'nusearch-isolated.php']+list(p.glob('nusearch-installed*.php')):
  q=subprocess.run([php,'-l',str(f)],capture_output=True,text=True);lint.append({'path':str(f),'exit':q.returncode,'stdout':q.stdout,'stderr':q.stderr})
 (p/('syntax-php'+v+'.json')).write_text(json.dumps(lint,indent=2));results[v]={'exit':r.returncode,'result':out,'stderr':r.stderr,'syntax_checks':len(lint),'loader_order':{'exit':loader.returncode,'stdout':loader.stdout,'stderr':loader.stderr},'syntax_failures':sum(x['exit']!=0 or bool(x['stderr']) for x in lint)}
(p/'cli-results.json').write_text(json.dumps(results,indent=2));print(json.dumps({v:{'exit':r['exit'],'checks':r['result']['checks'] if r['result'] else None,'failures':r['result']['failures'] if r['result'] else None,'syntax_checks':r['syntax_checks'],'syntax_failures':r['syntax_failures']} for v,r in results.items()}));assert all(r['exit']==0 and not r['stderr'] and not r['result']['failures'] and not r['syntax_failures'] for r in results.values())
