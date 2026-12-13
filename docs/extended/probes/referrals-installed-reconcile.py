"""Verify native two-table installation before updating only private physical-metadata audit hashes."""
from pathlib import Path
import json,subprocess,tarfile,os
b=Path('/root/composr-referrals-20261212');p=Path('/home/composr/w15-referrals-live-20261212');after=b/'after-native-install.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(b/'install-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for m in t.getmembers():
  if m.isfile():
   f=t.extractfile(m)
   while f.read(1048576):pass
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);a,c=[ns['sql'](n)for n in(b/'before-resume.tar.gz',after)];tables=('referrer_override','referees_qualified_for');names=list(json.loads(Path('/root/composr-purrrr-20261212/purrrr-metrics.json').read_text())['independent_sql']['tables'])+['f_invites','modules'];names=list(dict.fromkeys(names));proof=ns['compare'](b/'before-resume.tar.gz',after,names)
assert proof['before_tables']==237 and proof['after_tables']==239 and set(proof['added_tables'])=={'cms_'+t for t in tables} and not proof['removed_tables']and not proof['changed_schema']
for t in tables:assert not ns['table'](c,'cms_'+t)[2]
expected={}
for name in('db_meta','db_meta_indices'):
 _,_,old=ns['table'](a,'cms_'+name);_,_,new=ns['table'](c,'cms_'+name);assert all(new[k]==r for k,r in old.items());added=[new[k]for k in new.keys()-old.keys()];assert all(r['m_table'if name=='db_meta'else'i_table']in tables for r in added);expected[name]=list(new.values())
for name,row in proof['tables'].items():
 if name=='actionlogs':
  _,_,old=ns['table'](a,'cms_actionlogs');_,_,new=ns['table'](c,'cms_actionlogs');assert all(new[k]==r for k,r in old.items());added=[new[k]for k in new.keys()-old.keys()];assert sorted((r['the_type'],r['param_a'],r['param_b'])for r in added)==sorted([('MODULE_UNINSTALLED','admin_referrals',''),('MODULE_INSTALLED','admin_referrals',''),('INSTALL_ADDON','referrals','')]);continue
 if name in('db_meta','db_meta_indices','addons','addons_files','addons_dependencies','modules','post_tokens','values'):continue
 assert not row['added_keys']and not row['removed_keys']and not row['changed_fields'],(name,row)
(p/'expected-install-metadata.json').write_text(json.dumps(expected));(p/'state-pre-install.json').write_bytes((p/'state.json').read_bytes())
s=(p/'preservation.php').read_text();marker="$ck($state['prior']===$snapshot(),'all_baseline_rows_before');";assert s.count(marker)==1
branch="""
 if($phase==='reconcile_referrals_install'){
  $ck(!isset($state['referrals_install_reconciled']),'fresh_referrals_guard');$ck(in_array('db_meta',$changed,true)&&count(array_diff($changed,array('db_meta','db_meta_indices')))===0,'only_native_referrals_metadata_changed');
  $normal=function($rows){foreach($rows as&$row){foreach($row as&$v)if($v!==null)$v=strval($v);unset($v);ksort($row);}unset($row);usort($rows,function($a,$b){return strcmp(serialize($a),serialize($b));});return$rows;};$expected=json_decode(file_get_contents(__DIR__.'/expected-install-metadata.json'),true);
  foreach($expected as$table=>$rows)$ck($normal($GLOBALS['SITE_DB']->query_select($table,array('*')))===$normal($rows),'live_complete_metadata_matches_backup_'.$table);
  foreach($changed as$key)$state['prior'][$key]=$now[$key];$ck($state['prior']===$now,'all_other_snapshot_keys_exact');$state['referrals_install_reconciled']=true;file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT));return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'snapshot_keys'=>count($now),'reconciled_keys'=>$changed,'scope'=>'Two native empty referral tables, metadata additions independently proven. Private audit hash update only; old guards preserved.');
 }
"""
(p/'preservation.php').write_text(s.replace(marker,branch+marker))
for name in('expected-install-metadata.json','state-pre-install.json','preservation.php'):(p/name).chmod(0o600);os.chown(p/name,1003,1003)
(b/'installation-proof.json').write_text(json.dumps(proof,indent=2));print(json.dumps({'before_tables':237,'after_tables':239,'added_tables':proof['added_tables'],'backup_bytes':after.stat().st_size,'changes':{n:r for n,r in proof['tables'].items()if r['added_keys']or r['removed_keys']or r['changed_fields']}}))
