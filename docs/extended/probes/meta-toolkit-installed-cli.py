"""Replay existing isolated helpers/components against staged installed bytes; retain all fixtures."""
import pathlib,subprocess,json,tempfile,types
core=pathlib.Path('/root/composr-catalogue-refresh-20261205/core')
private=pathlib.Path('/home/composr/w15-meta-toolkit-live-20261209')
source=private/'payload-root';probe=core/'docs/extended/probes/meta-toolkit-isolated.php'
runner=pathlib.Path('/root/composr-catalogue-refresh-20261205/hub/hub/tests/run_meta_toolkit_audit.py')
module=types.ModuleType('owned_meta_fixtures');module.__file__=str(runner);exec(compile(runner.read_text(),str(runner),'exec'),module.__dict__)
results={}
for v in ['82','83','84','85']:
 php='/opt/remi/php'+v+'/root/usr/bin/php';modes={}
 for mode in ['main','sql','tar','schema','schemas','tables','strings','upgrade']:
  owned=pathlib.Path(tempfile.mkdtemp(prefix='w15-meta-toolkit-'+v+'-'+mode+'-'));module.fixtures(owned)
  r=subprocess.run([php,'-d','display_errors=stderr','-d','disable_functions=shell_exec,exec,system,passthru,popen,proc_open',str(probe),str(source),str(owned),mode],capture_output=True,text=True,timeout=60)
  (private/(mode+'-php'+v+'.stdout')).write_text(r.stdout);(private/(mode+'-php'+v+'.stderr')).write_text(r.stderr)
  state=json.loads((owned/'state.json').read_text()) if (owned/'state.json').is_file() else {}
  ok=r.returncode==0 and not r.stderr;parsed=json.loads(r.stdout) if mode=='main' and r.stdout else None
  if mode=='main':ok=ok and not parsed['failures']
  else:ok=ok and state.get('checks',0)>0
  if mode=='sql':ok=ok and r.stdout=='FIXTURE SQL\n'
  if mode=='tar':ok=ok and len(state['tar_folders'])==1 and state['tar_folders'][0][0]=='captured-tar'
  if mode=='schema':ok=ok and 'CREATE TABLE cms_sample' in r.stdout and 'InnoDB' in r.stdout
  if mode=='schemas':ok=ok and len(state['zip_files'])==2 and all(x['name'].endswith('.sql') for x in state['zip_files'])
  if mode=='tables':ok=ok and 'sample' in r.stdout and 'AUTO' in r.stdout
  if mode=='strings':ok=ok and 'PUBLIC' in r.stdout and 'Summary' in r.stdout
  if mode=='upgrade':ok=ok and r.stdout=='FIXTURE TAR' and len(state['tar_files'])==1 and state['tar_files'][0][1]=='sources/blocks/fixture.php'
  modes[mode]={'exit':r.returncode,'passed':bool(ok),'owned_root':str(owned),'result':parsed,'component_checks':state.get('checks',0),'stderr':r.stderr}
 lint=[]
 for p in list(source.rglob('*.php'))+[private/'meta-toolkit-installed.php',private/'meta-toolkit-installed-commandr.php',probe]:
  r=subprocess.run([php,'-l',str(p)],capture_output=True,text=True);lint.append({'path':str(p),'exit':r.returncode,'stdout':r.stdout,'stderr':r.stderr})
 (private/('syntax-php'+v+'.json')).write_text(json.dumps(lint,indent=2));results[v]={'modes':modes,'all_passed':all(x['passed'] for x in modes.values()),'syntax_count':len(lint),'syntax_failures':sum(x['exit']!=0 or bool(x['stderr']) for x in lint)}
(private/'cli-results.json').write_text(json.dumps(results,indent=2));assert all(x['all_passed'] and x['syntax_failures']==0 for x in results.values())
owned=pathlib.Path(tempfile.mkdtemp(prefix='w15-meta-toolkit-counter-'));(owned/'sample.php').write_text('one\ntwo\n')
lint=subprocess.run(['bash','-n',str(source/'line_count.sh')],capture_output=True,text=True)
r=subprocess.run(['bash',str(source/'line_count.sh')],cwd=owned,capture_output=True,text=True)
shell={'syntax_exit':lint.returncode,'exit':r.returncode,'stdout':r.stdout,'stderr':r.stderr,'owned_root':str(owned)};(private/'shell-results.json').write_text(json.dumps(shell,indent=2));assert lint.returncode==0 and r.returncode==0 and not r.stderr and int(r.stdout)==2
print(json.dumps({k:{'pass':v['all_passed'],'helper_checks':v['modes']['main']['result']['checks'],'component_checks':sum(x['component_checks'] for x in v['modes'].values()),'syntax_count':v['syntax_count'],'syntax_failures':v['syntax_failures']} for k,v in results.items()}))
