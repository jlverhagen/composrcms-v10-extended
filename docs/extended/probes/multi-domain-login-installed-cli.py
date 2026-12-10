"""Retain native endpoint primitive checks in private synthetic configurations."""
import pathlib,tempfile,subprocess,json,shutil
p=pathlib.Path('/home/composr/w15-multi-domain-login-live-20261209');source=p/'payload-root';probe=p/'multi-domain-login-installed-endpoint-cli.php';results={}
for v in ['82','83','84','85']:
 php='/opt/remi/php'+v+'/root/usr/bin/php';cases=[]
 for guest in [False,True]:
  for blank in [False,True]:
   root=pathlib.Path(tempfile.mkdtemp(prefix='w15-multidomain-'+v+'-'));(root/'data_custom').mkdir();shutil.copy2(source/'data_custom/multi_domain_login.php',root/'data_custom/multi_domain_login.php');(root/'_config.php').write_text("<?php $SITE_INFO=array('session_cookie'=>'w15_fixture_cookie','cookie_path'=>"+("''" if blank else "'/'")+");\n")
   r=subprocess.run([php,str(probe),str(root),str(int(guest)),str(int(blank))],capture_output=True,text=True);name='isolated-php'+v+'-'+str(int(guest))+str(int(blank));(p/(name+'.stdout')).write_text(r.stdout);(p/(name+'.stderr')).write_text(r.stderr)
   result=json.loads(r.stdout) if r.stdout else None;cases.append({'exit':r.returncode,'result':result,'stderr':r.stderr,'owned_root':str(root)})
 lint=[]
 for f in list(source.rglob('*.php'))+[p/'multi-domain-login-installed.php',p/'multi-domain-login-installed-commandr.php',probe]:
  r=subprocess.run([php,'-l',str(f)],capture_output=True,text=True);lint.append({'path':str(f),'exit':r.returncode,'stdout':r.stdout,'stderr':r.stderr})
 (p/('syntax-php'+v+'.json')).write_text(json.dumps(lint,indent=2));results[v]={'cases':cases,'all_passed':all(x['exit']==0 and not x['stderr'] and x['result']['passed'] for x in cases),'checks':sum(len(x['result']['checks']) for x in cases if x['result']),'syntax_count':len(lint),'syntax_failures':sum(x['exit']!=0 or bool(x['stderr']) for x in lint)}
(p/'cli-results.json').write_text(json.dumps(results,indent=2));print(json.dumps({v:{'checks':r['checks'],'passed':r['all_passed'],'syntax_count':r['syntax_count'],'syntax_failures':r['syntax_failures']} for v,r in results.items()}));assert all(x['all_passed'] and x['syntax_failures']==0 for x in results.values())
