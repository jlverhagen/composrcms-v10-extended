"""After native upgrade/cache clear: prove derived-only changes before a separate guard."""
from pathlib import Path
import base64,csv,hashlib,io,json,os,subprocess,tarfile,time
base=Path('/root/composr-alpha29-language-20261211');private=Path('/home/composr/w15-alpha29-language-live-20261211');site=Path('/home/composr/public_html');upgrade=Path('/root/composr-alpha29-installed-20261211')
assert os.geteuid()==0 and not base.exists()and not private.exists();base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
old=json.loads((upgrade/'baseline.json').read_text());assert all(sha(site/n)==h for n,h in old['fixtures'].items())
assert all(sha(site/n)==h for n,h in old['pending_files'].items())
assert (site/'data_custom/errorlog.php').read_bytes().startswith((upgrade/'errorlog-before.php').read_bytes())
b={'start_epoch':int(time.time()),'fixtures':old['fixtures'],'logs':{},'config_sha256':sha(site/'_config.php'),'float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php'),'pending_files':old['pending_files']}
for n in old['logs']:
 st=Path(n).stat();b['logs'][n]={'inode':st.st_ino,'offset':st.st_size}
f=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(f),'--feature','mysql'],capture_output=True);(base/'before-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(f)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
b['backup_bytes']=f.stat().st_size
state=json.loads(Path('/home/composr/w15-post-messaging-preservation-20261210/state.json').read_text());names=[n for n in state['prior']if n not in ('balances','member_identity')]
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);proof=ns['compare'](upgrade/'before.tar.gz',f,names)
assert proof['before_tables']==proof['after_tables']==237 and proof['added_tables']==proof['removed_tables']==proof['changed_schema']==[]
for n,row in proof['tables'].items():
 assert row['before_rows']==row['after_rows']and row['added_keys']==row['removed_keys']==0,n
 assert all(field.endswith('_text_parsed')for field in row['changed_fields']),(n,row['changed_fields'])
(private/'upgrade-proof.json').write_text(json.dumps(proof,indent=2));(private/'state.json').write_text(json.dumps(state,indent=2));(private/'original-state.json').write_text(json.dumps(state,indent=2))
s=Path('/home/composr/w15-post-messaging-preservation-20261210/preservation.php').read_text();marker="$ck($state['prior']===$snapshot(),'all_baseline_rows_before');";assert s.count(marker)==1
addition=r"""
 if($phase==='reconcile_upgrade'){
  $ck(!isset($state['alpha29_reconciled']),'fresh_upgrade_state');$proof=json_decode(file_get_contents(__DIR__.'/upgrade-proof.json'),true);
  $ck($proof['before_tables']===237&&$proof['after_tables']===237&&empty($proof['changed_schema']),'independent_upgrade_schemas');
  foreach($proof['tables']as$t){$ck($t['added_keys']===0&&$t['removed_keys']===0,'independent_original_rows');foreach($t['changed_fields']as$column=>$count)$ck(substr($column,-12)==='_text_parsed','derived_cache_columns_only');}
  foreach($changed as$key){$ck(isset($proof['tables'][$key])&&!empty($proof['tables'][$key]['changed_fields']),'exact_proven_changed_key_'.$key);$state['prior'][$key]=$now[$key];}
  $ck($state['prior']===$now,'remaining76_keys_preserved');$state['alpha29_reconciled']=true;file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);
  return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'snapshot_keys'=>count($state['prior']),'reconciled_keys'=>$changed,'scope'=>'Separate guard accepts only independently proven parsed-cache changes from upgrade/cache clear; all old state retained, no SQL writes.');
 }
"""
# _text_parsed has twelve characters including its leading underscore.
s=s.replace(marker,addition+'\n '+marker);(private/'preservation.php').write_text(s)
s=Path('/home/composr/w15-post-messaging-preservation-20261210/preservation-commandr.php').read_text();(private/'preservation-commandr.php').write_text(s)
for name,data in json.loads(Path('/root/alpha29-language-transfer.json').read_text()).items():(private/name).write_bytes(base64.b64decode(data))
for v in ('82','83','84','85'):
 folder=private/'fixtures'/v;folder.mkdir(parents=True);emails=[];cases={}
 for delim_name,delimiter in [('comma',','),('semicolon',';')]:
  for mode in ('hash-before-language','language-before-hash','unknown-language','no-language'):
   name=delim_name+'-'+mode;email='w15_alpha29_language_'+v+'_'+str(len(emails))+'@example.invalid';emails.append(email);header=['email','hash','language','confirm code'];row=[email,'owned-language-hash','TA',9321];language='TA'
   if mode=='language-before-hash':header=['email','language','hash','confirm code'];row=[email,'TA','owned-language-hash',9321]
   if mode=='unknown-language':row[2]='W15_ABSENT_LANGUAGE';language='EN'
   if mode=='no-language':header=['email','hash','confirm code'];row=[email,'owned-language-hash',9321];language='EN'
   out=io.StringIO(newline='');csv.writer(out,delimiter=delimiter,lineterminator='\r\n').writerows([header,row]);(folder/(name+'.csv')).write_bytes(out.getvalue().encode());cases[name]={'email':email,'language':language}
 (folder/'expected.json').write_text(json.dumps({'emails':emails,'cases':cases},indent=2))
for p in private.rglob('*'):p.chmod(0o700 if p.is_dir()else 0o600);os.chown(p,1003,1003)
b['masters']={str(p.relative_to(private)):sha(p)for p in(private/'fixtures').rglob('*')if p.is_file()};(base/'baseline.json').write_text(json.dumps(b,indent=2))
for v in ('82','83','84','85'):
 for p in private.glob('*.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(p)],capture_output=True);assert r.returncode==0 and not r.stderr
r=subprocess.run(['systemd-run','--unit=w15-alpha29-language-restore-1211','--on-active=45m','/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'timer.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
print('ALPHA29_LANGUAGE_PREPARED',json.dumps({'backup_bytes':b['backup_bytes'],'protected_sql_tables':len(names),'derived_changes':{n:r['changed_fields']for n,r in proof['tables'].items()if r['changed_fields']},'fixtures':len(b['fixtures']),'masters':len(b['masters'])}))
