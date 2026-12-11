"""Preserve old76-key guard; reconcile exactly proven owned-message additions privately."""
import os,json,subprocess,tarfile,hashlib
from pathlib import Path
import time
assert os.geteuid()==0
base=Path('/root/composr-post-messaging-preservation-20261210');base.mkdir(mode=0o700)
private=Path('/home/composr/w15-post-messaging-preservation-20261210');private.mkdir(mode=0o700);os.chown(private,1003,1003)
source=Path('/home/composr/w15-alpha28-live-20261210/csv-preservation.php')
assert hashlib.sha256(source.read_bytes()).hexdigest()=='a04a9a356be55c0bc1c8e28c23eaee22002fb8c490258199335141abb523000e'
old=json.loads(Path('/root/composr-alpha28-messaging-20261210/baseline.json').read_text())
baseline={'start_epoch':time.time(),'fixtures':old['fixtures'],'logs':{}}
for n in old['logs']:
 s=Path(n).stat();baseline['logs'][n]={'inode':s.st_ino,'offset':s.st_size}
a=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(a),'--feature','mysql'],capture_output=True);(base/'before-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(a)as t:
 for m in t.getmembers():
  if m.isfile():
   f=t.extractfile(m)
   while f.read(1048576):pass
baseline['backup_bytes']=a.stat().st_size
(base/'baseline.json').write_text(json.dumps(baseline,indent=2))
proof=json.loads(Path('/root/composr-alpha28-messaging-20261210/messaging-metrics.json').read_text())
assert proof['native_checks']==268 and proof['native_cases']==16
scope={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],scope)
current=scope['compare'](Path('/root/composr-alpha28-messaging-20261210/after.tar.gz'),a,list(proof['independent_sql']['tables']))
assert current['added_tables']==current['removed_tables']==current['changed_schema']==[]
assert all(t['added_keys']==t['removed_keys']==0 and not t['changed_fields'] for t in current['tables'].values())
proof['current_sql']=current
f=private/'proof.json';f.write_text(json.dumps(proof,indent=2));f.chmod(0o600);os.chown(f,1003,1003)
oldstate=source.parent/'csv-preservation-state.json'
for n in ('state.json','original-state.json'):
 f=private/n;f.write_bytes(oldstate.read_bytes());f.chmod(0o600);os.chown(f,1003,1003)
s=source.read_text().replace('csv-preservation-state.json','state.json')
marker="$ck($state['prior']===$snapshot(),'all_baseline_rows_before');"
assert s.count(marker)==1
addition=r"""
 $default=json_decode(file_get_contents('/home/composr/w15-alpha28-live-20261210/native-interest-levels-row.json'),true);
 $ck($default===$db->query_select('config',array('*'),array('c_name'=>'interest_levels')),'native_interest_default_preserved');
 $now=$snapshot();$changed=array();foreach($state['prior']as$k=>$v)if(!array_key_exists($k,$now)||$now[$k]!==$v)$changed[]=$k;sort($changed);
 if($phase==='diagnose')return array('php'=>PHP_VERSION,'phase'=>$phase,'changed_keys'=>$changed,'snapshot_keys'=>count($now));
 if($phase==='reconcile'){
  $ck(!isset($state['messaging_reconciled']),'fresh_separate_state');$ck($changed===array('f_member_custom_fields','f_posts','f_topics'),'only_expected_three_keys');
  $proof=json_decode(file_get_contents(__DIR__.'/proof.json'),true);$t=$proof['independent_sql']['tables'];
  $ck($proof['native_checks']===268&&$proof['native_cases']===16,'completed_native_messaging_evidence');
  $ck($t['f_topics']['added_keys']===4&&$t['f_topics']['removed_keys']===0&&empty($t['f_topics']['changed_fields'])&&$t['f_posts']['added_keys']===8&&$t['f_posts']['removed_keys']===0&&empty($t['f_posts']['changed_fields']),'independent_existing_posts_topics_unchanged');
  $ck($t['f_member_custom_fields']['added_keys']===0&&$t['f_member_custom_fields']['removed_keys']===0&&$t['f_member_custom_fields']['changed_fields']===array('field_2__text_parsed'=>2),'independent_exact_derived_cache_only');
  foreach($proof['current_sql']['tables']as$t)$ck($t['added_keys']===0&&$t['removed_keys']===0&&empty($t['changed_fields']),'current_backup_rows_unchanged');
  foreach($changed as$k)$state['prior'][$k]=$now[$k];$ck($state['prior']===$now,'remaining_original_keys_preserved');$state['messaging_reconciled']=true;
  file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);
  return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'reconciled_keys'=>$changed,'snapshot_keys'=>count($state['prior']),'scope'=>'Separate private full-row baseline includes exact retained owned messages and current derived cache; old guard/state untouched. Independent SQL proof precedes updating only3hashes. No SQL writes.');
 }
"""
s=s.replace(marker,addition+'\n '+marker)
f=private/'preservation.php';f.write_text(s);f.chmod(0o600);os.chown(f,1003,1003)
wrapper=Path('/home/composr/w15-alpha28-messaging-20261210/alpha28-messaging-commandr.php').read_text().replace('W15_MESSAGING_PHASE','W15_NUSEARCH_HELPER_PHASE').replace('alpha28-messaging-installed.php','preservation.php').replace('Released messaging installed retest','Post-messaging preservation')
f=private/'preservation-commandr.php';f.write_text(wrapper);f.chmod(0o600);os.chown(f,1003,1003)
for v in ('82','83','84','85'):
 for name in ('preservation.php','preservation-commandr.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(private/name)],capture_output=True);(base/('syntax-'+v+'-'+name+'.txt')).write_bytes(r.stdout+r.stderr);assert r.returncode==0
print(json.dumps({'backup_bytes':baseline['backup_bytes'],'logs':len(baseline['logs']),'unchanged_selected_tables':len(current['tables']),'syntax_checks':8}))
