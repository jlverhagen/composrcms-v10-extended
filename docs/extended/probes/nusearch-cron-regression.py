"""Isolated catalogue-field regression; uses captured services and never bootstraps the live CMS."""
import pathlib,json,subprocess,shutil,os,pwd,hashlib
private=pathlib.Path('/home/composr/w15-nusearch-cron-20261209')
assert os.geteuid() in [0,pwd.getpwnam('composr').pw_uid]
os.umask(0o077)
old=pathlib.Path('/home/composr/w15-nusearch-live-20261209/payload-root');baseline=private/'baseline-root';candidate=private/'candidate-root';shutil.copytree(old,baseline);shutil.copytree(old,candidate)
assert hashlib.sha256((baseline/'sources_custom/search.php').read_bytes()).hexdigest()=='2b3bc3c7eca5fa94868e8c17b6a389517036d0f59c571843b9107ce4e6f794c2'
shutil.copy2(private/'candidate-search.php',candidate/'sources_custom/search.php');probe=private/'nusearch-isolated.php';loader=pathlib.Path('/home/composr/w15-nusearch-live-20261209/nusearch-loader-order.php');results={}
for version in ['82','83','84','85']:
 php='/opt/remi/php'+version+'/root/usr/bin/php';runs={}
 for label,root in [('baseline',baseline),('candidate',candidate)]:
  r=subprocess.run([php,str(probe),str(root)],capture_output=True,text=True);(private/(label+'-php'+version+'.stdout')).write_text(r.stdout);(private/(label+'-php'+version+'.stderr')).write_text(r.stderr);runs[label]={'exit':r.returncode,'result':json.loads(r.stdout),'stderr':r.stderr}
 assert runs['baseline']['exit']==1 and len(runs['baseline']['result']['failures'])==5
 assert any('Undefined array key "field_1"' in x['error'] for x in runs['baseline']['result']['failures'])
 assert runs['candidate']['exit']==0 and not runs['candidate']['result']['failures'] and not runs['candidate']['stderr']
 r=subprocess.run([php,str(loader),str(candidate)],capture_output=True,text=True);(private/('loader-php'+version+'.stdout')).write_text(r.stdout);(private/('loader-php'+version+'.stderr')).write_text(r.stderr);assert r.returncode==0 and not r.stderr;runs['actual_loader']={'exit':r.returncode,'result':json.loads(r.stdout),'stderr':r.stderr}
 lint=[]
 for file in [candidate/'sources_custom/search.php',probe]:
  r=subprocess.run([php,'-l',str(file)],capture_output=True,text=True);lint.append({'path':str(file),'exit':r.returncode,'stdout':r.stdout,'stderr':r.stderr})
 assert all(x['exit']==0 and not x['stderr'] for x in lint);runs['syntax']=lint;results[version]=runs
(private/'cli-results.json').write_text(json.dumps(results,indent=2))
print(json.dumps({'execution_uid':os.geteuid(),'candidate_sha256':hashlib.sha256((candidate/'sources_custom/search.php').read_bytes()).hexdigest(),'runtimes':{v:{'baseline_failures':r['baseline']['result']['failures'],'candidate_checks':r['candidate']['result']['checks'],'candidate_cases':r['candidate']['result']['cases'],'loader_checks':r['actual_loader']['result']['checks'],'syntax_checks':len(r['syntax'])}for v,r in results.items()}}))
