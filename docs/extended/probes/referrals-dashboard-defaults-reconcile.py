"""Prove two native dashboard option initializations; update only separate config audit hash."""
from pathlib import Path
import json,os
b=Path('/root/composr-referrals-20261212');p=Path('/home/composr/w15-referrals-live-20261212');repo=Path('/root/composr-catalogue-refresh-20261205/core')
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);a,c=[ns['sql'](n)for n in(b/'before.tar.gz',b/'before-resume.tar.gz')];_,_,x=ns['table'](a,'cms_config');_,_,y=ns['table'](c,'cms_config');assert len(x)==419 and len(y)==421 and all(y[k]==r for k,r in x.items());added=[y[k]for k in y.keys()-x.keys()];defaults={'newsletter_update_time':'168','iotd_update_time':'24'};assert {r['c_name']:r['c_value']for r in added}==defaults and all(r['c_set']=='0'for r in added)
for name,value in defaults.items():
 prefix='sources'if name.startswith('newsletter')else'sources_custom';assert ('return '+repr(value)+';')in(repo/prefix/'hooks/systems/config'/str(name+'.php')).read_text()
names=list(json.loads(Path('/root/composr-purrrr-20261212/purrrr-metrics.json').read_text())['independent_sql']['tables']);proof=ns['compare'](b/'before.tar.gz',b/'before-resume.tar.gz',names);assert proof['before_tables']==proof['after_tables']==237 and not proof['changed_schema']and not proof['added_tables']and not proof['removed_tables']
for name,row in proof['tables'].items():
 if name in('config','post_tokens','values'):continue
 assert not row['added_keys']and not row['removed_keys']and not row['changed_fields'],(name,row)
(b/'dashboard-default-proof.json').write_text(json.dumps({'defaults':added,'independent_sql':proof},indent=2));(p/'expected-dashboard-config.json').write_text(json.dumps(list(y.values())));(p/'state-pre-resume.json').write_bytes((p/'state.json').read_bytes())
s=(p/'preservation.php').read_text();marker="$ck($state['prior']===$snapshot(),'all_baseline_rows_before');";assert s.count(marker)==1
branch="""
 if($phase==='reconcile_referrals_dashboard_defaults'){
  $ck(!isset($state['referrals_dashboard_reconciled']),'fresh_dashboard_guard');$ck($changed===array('config'),'only_config_snapshot_changed');
  $normal=function($rows){foreach($rows as&$row){foreach($row as&$v)if($v!==null)$v=strval($v);unset($v);ksort($row);}unset($row);usort($rows,function($a,$b){return strcmp(serialize($a),serialize($b));});return$rows;};
  $expected=json_decode(file_get_contents(__DIR__.'/expected-dashboard-config.json'),true);$ck($normal($GLOBALS['SITE_DB']->query_select('config',array('*')))===$normal($expected),'live_complete_config_matches_backup');$state['prior']['config']=$now['config'];$ck($state['prior']===$now,'other75keys_exact');$state['referrals_dashboard_reconciled']=true;file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT));return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'snapshot_keys'=>count($now),'reconciled_keys'=>$changed,'scope'=>'Two native staff-checklist defaults168/24 added withc_set0; original419rows exact. Private audit hash only; old guards preserved.');
 }
"""
(p/'preservation.php').write_text(s.replace(marker,branch+marker))
for name in('expected-dashboard-config.json','state-pre-resume.json','preservation.php'):(p/name).chmod(0o600);os.chown(p/name,1003,1003)
print(json.dumps({'defaults':{r['c_name']:r['c_value']for r in added},'original419exact':True,'other_selected_tables_exact':True}))
