"""Preserve native lazy option initialization with exact SQL/source proof; never edit SQL."""
from pathlib import Path
import json,os,re
base=Path('/root/composr-pointstore-main-20261212');old=Path('/home/composr/w15-pointstore-preflight-live-20261212');private=Path('/home/composr/w15-pointstore-default-live-20261212');assert not private.exists();private.mkdir(mode=0o700);os.chown(private,1003,1003)
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);a,c=ns['sql'](base/'before.tar.gz'),ns['sql'](base/'after-failed-adapter.tar.gz');_,_,x=ns['table'](a,'cms_config');_,_,y=ns['table'](c,'cms_config');assert len(y)==len(x)+1 and all(y[k]==r for k,r in x.items());added=[y[k]for k in y.keys()-x.keys()];assert len(added)==1 and added[0]['c_name']=='points_per_currency_unit'and added[0]['c_value']=='100.0'and added[0]['c_set']=='0'
repo=Path('/root/composr-catalogue-refresh-20261205/core');source=(repo/'sources/hooks/systems/config/points_per_currency_unit.php').read_text();assert "return addon_installed('ecommerce') ? '100.0' : null;"in source
names=list(json.loads(Path('/root/composr-pdf-viewer-20261212/pdf-viewer-metrics.json').read_text())['independent_sql']['tables']);proof=ns['compare'](base/'before.tar.gz',base/'after-failed-adapter.tar.gz',names);(base/'default-proof.json').write_text(json.dumps(proof,indent=2));(base/'native-option-addition.json').write_text(json.dumps(added,indent=2))
for n,r in proof['tables'].items():
 if n in('config','addons','addons_files','addons_dependencies','post_tokens','values'):continue
 assert not r['added_keys']and not r['removed_keys']and not r['changed_fields'],(n,r)
for name in('state.json','original-state.json'):(private/name).write_bytes((old/'state.json').read_bytes())
(private/'expected-config.json').write_text(json.dumps(list(y.values())))
s=(old/'preservation.php').read_text();marker="$ck($state['prior']===$snapshot(),'all_baseline_rows_before');";assert s.count(marker)==1
branch="""
 if($phase==='reconcile_pointstore_default'){
  $ck(!isset($state['pointstore_default_reconciled']),'fresh_default_guard');$ck($changed===array('config'),'only_config_snapshot_changed');
  $normal=function($rows){foreach($rows as&$row){foreach($row as&$value)if($value!==null)$value=strval($value);unset($value);ksort($row);}unset($row);usort($rows,function($a,$b){return strcmp(serialize($a),serialize($b));});return $rows;};
  $live=$GLOBALS['SITE_DB']->query_select('config',array('*'));$expected=json_decode(file_get_contents(__DIR__.'/expected-config.json'),true);$ck($normal($live)===$normal($expected),'live_complete_config_matches_readable_backup');
  $state['prior']['config']=$now['config'];$ck($state['prior']===$now,'remaining75_snapshot_keys_exact');$state['pointstore_default_reconciled']=true;file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT));
  return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'snapshot_keys'=>count($now),'reconciled_keys'=>$changed,'scope'=>'Native absent option initialized to published default100.0; all original configuration rows unchanged. New private audit hash only; old guard/state preserved. No explicit SQL update.');
 }
"""
(private/'preservation.php').write_text(s.replace(marker,branch+marker));(private/'preservation-commandr.php').write_bytes((old/'preservation-commandr.php').read_bytes())
for p in private.iterdir():p.chmod(0o600);os.chown(p,1003,1003)
print('DEFAULT_GUARD_READY')
