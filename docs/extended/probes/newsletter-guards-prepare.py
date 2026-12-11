"""Back up before provisioning only the two absent published directory guards."""
from pathlib import Path
import base64,hashlib,json,os,subprocess,tarfile,time
assert os.geteuid()==0
base=Path('/root/composr-newsletter-guards-resume-20261211');private=Path('/home/composr/w15-newsletter-guards-resume-live-20261211');site=Path('/home/composr/public_html');assert not base.exists()and not private.exists();base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
old=json.loads(Path('/root/composr-alpha29-language-20261211/baseline.json').read_text());assert len(old['fixtures'])==121 and all(sha(site/n)==h for n,h in old['fixtures'].items());assert all(sha(site/n)==h for n,h in old['pending_files'].items())
added=['sources_custom/hooks/modules/admin_newsletter/.htaccess','sources_custom/hooks/modules/admin_newsletter/index.html'];archive=site/'imports/addons/newsletter.tar';assert sha(archive)=='5d6b59b3ba4d83d4f971a980207ae44e6633af02e0ffbca43ede33019e97432e'
with tarfile.open(archive)as t:payloads={m.name:t.extractfile(m).read()for m in t.getmembers()if m.name!='addon.inf'}
assert len(payloads)==57
for n,data in payloads.items():
 p=site/n
 if n in added:assert not p.exists()and not p.is_symlink()
 else:assert p.is_file()and p.read_bytes()==data,n
b={'start_epoch':int(time.time()),'fixtures':old['fixtures'],'pending_files':old['pending_files'],'logs':{},'config_sha256':sha(site/'_config.php'),'float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php')}
for n in old['logs']:
 st=Path(n).stat();b['logs'][n]={'inode':st.st_ino,'offset':st.st_size}
f=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(f),'--feature','mysql'],capture_output=True);(base/'backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(f)as t:
 for m in t.getmembers():
  if m.isfile():
   stream=t.extractfile(m)
   while stream.read(1048576):pass
b['backup_bytes']=f.stat().st_size

state=json.loads(Path('/home/composr/w15-alpha29-language-live-20261211/state.json').read_text());names=[n for n in state['prior']if n not in ('member_identity','balances')]
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);proof=ns['compare'](Path('/root/composr-alpha29-language-20261211/after.tar.gz'),f,names)
assert proof['before_tables']==proof['after_tables']==237 and proof['added_tables']==proof['removed_tables']==proof['changed_schema']==[]
changed=[]
for n,row in proof['tables'].items():
 assert row['before_rows']==row['after_rows']and row['added_keys']==row['removed_keys']==0,n
 assert all(column.endswith('_text_parsed')for column in row['changed_fields']),(n,row)
 if row['changed_fields']:changed.append(n)
assert sorted(changed)==['catalogues','digestives_tin'],changed
(private/'guard-proof.json').write_text(json.dumps(proof,indent=2));(private/'state.json').write_text(json.dumps(state,indent=2));(private/'original-state.json').write_text(json.dumps(state,indent=2))
source=Path('/home/composr/w15-alpha29-language-live-20261211/preservation.php').read_text();marker="$ck($state['prior']===$snapshot(),'all_baseline_rows_before');";assert source.count(marker)==1
addition=r"""
 if($phase==='reconcile_guards'){
  $ck(!isset($state['guards_reconciled']),'fresh_guard_state');$proof=json_decode(file_get_contents(__DIR__.'/guard-proof.json'),true);
  $ck($changed===array('catalogues','digestives_tin'),'exact_two_derived_keys');
  foreach($proof['tables']as$t){$ck($t['added_keys']===0&&$t['removed_keys']===0,'independent_original_rows');foreach($t['changed_fields']as$column=>$count)$ck(substr($column,-12)==='_text_parsed','derived_cache_only');}
  foreach($changed as$key){$ck(isset($proof['tables'][$key])&&!empty($proof['tables'][$key]['changed_fields']),'proven_key_'.$key);$state['prior'][$key]=$now[$key];}
  $ck($state['prior']===$now,'all_remaining_keys_preserved');$state['guards_reconciled']=true;file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);
  return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'snapshot_keys'=>count($state['prior']),'reconciled_keys'=>$changed);
 }
"""
(private/'preservation.php').write_text(source.replace(marker,addition+'\n '+marker));(private/'preservation-commandr.php').write_bytes(Path('/home/composr/w15-alpha29-language-live-20261211/preservation-commandr.php').read_bytes())

with tarfile.open(base/'original-55-payloads.tar.gz','x:gz')as t:
 for n in payloads:
  if n not in added:t.add(site/n,arcname=n,recursive=False)
(base/'baseline.json').write_text(json.dumps(b,indent=2))
for n in added:
 p=site/n
 if not p.parent.exists():p.parent.mkdir(mode=0o755);os.chown(p.parent,1003,1003)
 with p.open('xb')as stream:stream.write(payloads[n])
 p.chmod(0o644);os.chown(p,1003,1003)
e={'archive_sha256':sha(archive),'payloads':{n:hashlib.sha256(data).hexdigest()for n,data in payloads.items()},'added':added};(private/'expected.json').write_text(json.dumps(e,indent=2))
manifest=dict(b['fixtures']);manifest.update({n:sha(site/n)for n in added});assert len(manifest)==123;(base/'retained-fixture-manifest.json').write_text(json.dumps(manifest,indent=2))
for name,data in json.loads(Path('/root/newsletter-guards-transfer.json').read_text()).items():(private/name).write_bytes(base64.b64decode(data))
for p in private.iterdir():p.chmod(0o600);os.chown(p,1003,1003)
for v in ('82','83','84','85'):
 for p in private.glob('*.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(p)],capture_output=True);assert r.returncode==0 and not r.stderr
r=subprocess.run(['systemd-run','--unit=w15-newsletter-guards-restore-1211','--on-active=45m','/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'timer.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
print('GUARDS_READY',json.dumps({'backup_bytes':b['backup_bytes'],'logs':len(b['logs']),'old_payloads_preserved':55,'new_guards':2,'manifest':123}))
