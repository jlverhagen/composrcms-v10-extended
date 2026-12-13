"""Fork audit guard only after independent one-field/current-row proof; no SQL mutation."""
from pathlib import Path
import json,os
base=Path('/root/composr-pointstore-preflight-20261212');private=Path('/home/composr/w15-pointstore-preflight-live-20261212');old=Path('/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212')
proof=json.loads((base/'proof.json').read_text());assert len(proof['tables'])==88
for n,r in proof['tables'].items():
 if n=='post_tokens':assert not r['removed_keys']and not r['changed_fields'];continue
 if n=='values':continue
 assert not r['added_keys']and not r['removed_keys']and r['before_rows']==r['after_rows']
 assert r['changed_fields']==({'field_15':1}if n=='f_member_custom_fields'else{}),(n,r)
w=json.loads((base/'counter-witness.json').read_text());assert w==[{'fields':['field_15'],'old_counter':'2','new_counter':'3'}]
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);a=ns['sql'](Path('/root/composr-pdf-viewer-20261212/after-restored.tar.gz'));c=ns['sql'](base/'current.tar.gz');_,_,x=ns['table'](a,'cms_values');_,_,y=ns['table'](c,'cms_values');allowed={'cns_post_count','users_online','user_peak_week','last_space_check','last_cron','last_classified_refresh'};assert x.keys()==y.keys()and all(x[k]==y[k]or y[k]['the_name']in allowed for k in x)
_,_,members=ns['table'](c,'cms_f_member_custom_fields');(private/'expected-members.json').write_text(json.dumps(list(members.values())))
for name in('state.json','original-state.json'):(private/name).write_bytes((old/'state.json').read_bytes())
(private/'proof.json').write_text(json.dumps(proof))
s=(old/'preservation.php').read_text();marker="$ck($state['prior']===$snapshot(),'all_baseline_rows_before');";assert s.count(marker)==1
branch="""
 if($phase==='rebase_pointstore_visiting'){
  $ck(!isset($state['pointstore_visiting_rebased']),'fresh_pointstore_guard');$ck($changed===array('f_member_custom_fields'),'only_visiting_snapshot_changed');
  $normal=function($rows){foreach($rows as&$row){foreach($row as&$value)if($value!==null)$value=strval($value);unset($value);ksort($row);}unset($row);usort($rows,function($a,$b){return strcmp(serialize($a),serialize($b));});return $rows;};
  $live=$GLOBALS['FORUM_DB']->query_select('f_member_custom_fields',array('*'));$expected=json_decode(file_get_contents(__DIR__.'/expected-members.json'),true);$ck($normal($live)===$normal($expected),'live_complete_members_match_readable_backup');
  $proof=json_decode(file_get_contents(__DIR__.'/proof.json'),true);$ck($proof['tables']['f_member_custom_fields']['changed_fields']===array('field_15'=>1),'independent_single_counter');
  $state['prior']['f_member_custom_fields']=$now['f_member_custom_fields'];$ck($state['prior']===$now,'other75_snapshot_keys_exact');$state['pointstore_visiting_rebased']=true;file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT));
  return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'snapshot_keys'=>count($now),'reconciled_keys'=>$changed,'scope'=>'Only new private audit hash updated after exact counter2to3 proof; live data and original guard/state unchanged. Not installed addon acceptance.');
 }
"""
(private/'preservation.php').write_text(s.replace(marker,branch+marker))
wrapper='''<?php
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
try{if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))throw new RuntimeException('Admin required');$r=require __DIR__.'/preservation.php';}catch(Throwable$e){$r=array('error'=>get_class($e),'message'=>$e->getMessage());}
file_put_contents(__DIR__.'/reconcile-result.json',json_encode($r,JSON_PRETTY_PRINT));ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Pre-batch preservation</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($r),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
'''
(private/'preservation-commandr.php').write_text(wrapper)
for p in private.iterdir():p.chmod(0o600);os.chown(p,1003,1003)
print('SEPARATE_GUARD_READY')
