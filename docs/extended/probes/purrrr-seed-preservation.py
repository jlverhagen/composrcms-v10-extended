"""Prove native seed additions/owned quarantine, then fork only the IOTD audit hash."""
from pathlib import Path
import json,subprocess,tarfile,os
base=Path('/root/composr-purrrr-20261212');private=Path('/home/composr/w15-purrrr-live-20261212');old=Path('/home/composr/w15-pointstore-default-live-20261212')
after=base/'after-seed-quarantine.tar.gz';assert not after.exists();r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'seed-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for m in t.getmembers():
  if m.isfile():
   stream=t.extractfile(m)
   while stream.read(1048576):pass
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);a,n,c=[ns['sql'](p)for p in(base/'before.tar.gz',base/'after-native-install.tar.gz',after)];_,_,before=ns['table'](a,'cms_iotd');_,_,native=ns['table'](n,'cms_iotd');_,_,current=ns['table'](c,'cms_iotd');assert all(native[k]==r and current[k]==r for k,r in before.items());assert len(native)==len(current)==len(before)+40 and native.keys()==current.keys();new=set(native)-set(before);assert len(new)==40 and sum(int(native[k]['is_current'])for k in new)==3 and all(current[k]['is_current']=='0'for k in new)
changed={}
for k in new:
 assert native[k]['url'].startswith('data_custom/images/lolcats/')
 fields=[f for f in native[k]if native[k][f]!=current[k][f]];assert all(f=='is_current'or f.endswith('__text_parsed')for f in fields),fields
 for f in fields:changed[f]=changed.get(f,0)+1
names=list(json.loads(Path('/root/composr-psds-20261212/psds-metrics.json').read_text())['independent_sql']['tables'])+['alternative_ids','sitemap_cache','actionlogs'];proof=ns['compare'](base/'before.tar.gz',after,names);(base/'seed-proof.json').write_text(json.dumps(proof,indent=2));assert proof['before_tables']==proof['after_tables']==237 and not proof['changed_schema']and not proof['added_tables']and not proof['removed_tables']
for table,row in proof['tables'].items():
 if table in('iotd','alternative_ids','sitemap_cache','actionlogs','addons','addons_files','addons_dependencies','post_tokens','values'):continue
 assert not row['added_keys']and not row['removed_keys']and not row['changed_fields'],(table,row)
for name in('state.json','original-state.json'):(private/name).write_bytes((old/'state.json').read_bytes())
s=(old/'preservation.php').read_text();marker="$ck($state['prior']===$snapshot(),'all_baseline_rows_before');";assert s.count(marker)==1
branch="""
 if($phase==='reconcile_purrrr_seeds'){
  $ck(!isset($state['purrrr_seed_reconciled']),'fresh_purrrr_guard');$ck($changed===array('iotd'),'only_iotd_snapshot_changed');
  $normal=function($rows){foreach($rows as&$row){foreach($row as&$v)if($v!==null)$v=strval($v);unset($v);ksort($row);}unset($row);usort($rows,function($a,$b){return strcmp(serialize($a),serialize($b));});return$rows;};
  $live=$GLOBALS['SITE_DB']->query_select('iotd',array('*'));$expected=json_decode(file_get_contents(__DIR__.'/expected-all-iotd.json'),true);$ck($normal($live)===$normal($expected),'live_complete_iotds_match_native_capture');
  $state['prior']['iotd']=$now['iotd'];$ck($state['prior']===$now,'other75keys_exact');$state['purrrr_seed_reconciled']=true;file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT));return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'snapshot_keys'=>count($now),'reconciled_keys'=>$changed,'scope'=>'40native seed additions retained; only3new current flags quarantined, all original4IOTDs exact. New private audit hash only; old guard/state untouched.');
 }
"""
(private/'preservation.php').write_text(s.replace(marker,branch+marker));(private/'preservation-commandr.php').write_bytes((old/'preservation-commandr.php').read_bytes())
for name in('state.json','original-state.json','preservation.php','preservation-commandr.php'):
 p=private/name;p.chmod(0o600);os.chown(p,1003,1003)
w={'original_rows':len(before),'new_rows':40,'native_current_flags':3,'quarantined_fields':changed,'backup_bytes':after.stat().st_size};(base/'native-seed-witness.json').write_text(json.dumps(w,indent=2));print(json.dumps({'witness':w,'changed_tables':{t:r for t,r in proof['tables'].items()if r['added_keys']or r['removed_keys']or r['changed_fields']}}))
