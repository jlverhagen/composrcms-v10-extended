"""Keep the old guard intact; permit only proven pre-batch visiting-counter drift."""
from pathlib import Path
import json,os
base=Path('/root/composr-newsletter-multipart-reconcile-20261212');private=Path('/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212');old=Path('/home/composr/w15-newsletter-guards-resume-live-20261211');assert not private.exists();private.mkdir(mode=0o700);os.chown(private,1003,1003)
proof=json.loads((base/'proof.json').read_text());assert len(proof['tables'])==79 and proof['before_tables']==proof['after_tables']==237 and proof['changed_schema']==proof['added_tables']==proof['removed_tables']==[]
for n,r in proof['tables'].items():
 if n=='post_tokens':assert r['removed_keys']==0 and not r['changed_fields'];continue
 assert r['added_keys']==r['removed_keys']==0 and r['before_rows']==r['after_rows'],n
 assert (r['changed_fields']=={'field_15':1}if n=='f_member_custom_fields'else not r['changed_fields']),(n,r)
for n in ('state.json','preservation-commandr.php'):(private/n).write_bytes((old/n).read_bytes())
(private/'original-state.json').write_bytes((old/'state.json').read_bytes());(private/'proof.json').write_text(json.dumps(proof,indent=2))
s=(old/'preservation.php').read_text();marker="$ck($state['prior']===$snapshot(),'all_baseline_rows_before');";assert s.count(marker)==1
branch="""
 if($phase==='rebase_visiting'){
  $ck(!isset($state['visiting_rebased']),'fresh_visiting_state');$ck($changed===array('f_member_custom_fields'),'one_changed_snapshot_key');
  $proof=json_decode(file_get_contents(__DIR__.'/proof.json'),true);$ck($proof['tables']['f_member_custom_fields']['changed_fields']===array('field_15'=>1),'independent_one_visiting_counter');
  foreach($proof['tables']as$name=>$row){if($name==='post_tokens')continue;$ck($row['added_keys']===0&&$row['removed_keys']===0,'no_retained_row_changes');if($name!=='f_member_custom_fields')$ck(empty($row['changed_fields']),'remaining_table_unchanged');}
  $state['prior']['f_member_custom_fields']=$now['f_member_custom_fields'];$ck($state['prior']===$now,'all_other75_keys_unchanged');$state['visiting_rebased']=true;file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT));
  return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'snapshot_keys'=>count($now),'reconciled_keys'=>$changed,'scope'=>'Pre-batch native visiting counter preserved at current value; old guard/state unmodified. Not an installed test result.');
 }
"""
(private/'preservation.php').write_text(s.replace(marker,branch+marker))
for p in private.iterdir():p.chmod(0o600);os.chown(p,1003,1003)
print('VISITING_GUARD_PREPARED')
