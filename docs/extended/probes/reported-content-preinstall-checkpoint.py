from pathlib import Path
import json,hashlib,tarfile,time
b=Path('/root/composr-reported-content-20261213');p=Path('/home/composr/w15-reported-content-live-20261213');site=Path('/home/composr/public_html');baseline=json.loads((b/'baseline.json').read_text());ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);sql=ns['sql'](b/'before.tar.gz')
_,_,c=ns['table'](sql,'cms_config');assert len(c)==421
opts=[r for r in c.values()if r['c_name']in('reported_times','reported_posts_forum','site_closed','default_lang','allow_international')]
_,_,v=ns['table'](sql,'cms_values');paused={r['the_name']:r['the_value']for r in v.values()if r['the_name']in('last_insult_time','last_disastr_time','last_downloads_followup_email_send','last_password_censor_time')};assert len(paused)==4 and set(paused.values())=={'2147483647'}
_,_,r=ns['table'](sql,'cms_w15_rg_1213');assert len(r)==424 and sum(x['content']is None for x in r.values())==404
for t in('referrer_override','referees_qualified_for'):assert not ns['table'](sql,'cms_'+t)[2]
assert not [r for r in ns['table'](sql,'cms_modules')[2].values()if r['module_the_name']=='report_content']
prior=Path('/root/composr-remote-grabber-20261213/after-restored.tar.gz');names=list(json.loads(Path('/root/composr-remote-grabber-20261213/remote-grabber-metrics.json').read_text())['independent_sql']['tables'])+['w15_rg_1213'];proof=ns['compare'](prior,b/'before.tar.gz',names)
assert proof['before_tables']==proof['after_tables']==240 and not proof['added_tables']and not proof['removed_tables']and not proof['changed_schema']
changes={n:r for n,r in proof['tables'].items()if r['added_keys']or r['removed_keys']or r['changed_fields']}
assert set(changes)<={'values','post_tokens'},changes
report={'status':'CMS reauthentication required; addon not installed; PHP not switched','backup_bytes':baseline['backup_bytes'],'logs':len(baseline['logs']),'retained':len(baseline['fixtures']),'pending':len(baseline['pending_files']),'config_rows':len(c),'options':opts,'paused':paused,'prior_owned_rows':len(r),'tables':240,'independent_sql':proof,'changed_table_summary':changes,'prepared_before_diagnostic_failure':True,'preparation_failure':'Diagnostic footer used nonexistent config.the_name; correct field is c_name. Original script and traceback preserved; backup/baseline/pending archive already completed. No site payload or schema changes.'}
(b/'pre-install-checkpoint.json').write_text(json.dumps(report,indent=2))
for i,(n,start)in enumerate(baseline['logs'].items()):
 q=Path(n);st=q.stat();assert st.st_ino==start['inode']and st.st_size>=start['offset'];f=q.open('rb');f.seek(start['offset']);(b/('pre-auth-log-window-'+str(i)+'.txt')).write_bytes(f.read());f.close()
forums=ns['table'](sql,'cms_f_forums')[2]
print('REPORTED_CONTENT_CHECKPOINT',json.dumps({k:report[k]for k in('backup_bytes','logs','retained','pending','config_rows','options','paused','prior_owned_rows','tables','changed_table_summary')}))
print('FORUM_PREREQUISITES',json.dumps({'reporting_config_hook_present':(site/'sources/hooks/systems/config/reported_posts_forum.php').is_file(),'dependency_registry_present':(site/'sources/hooks/systems/addon_registry/cns_reported_posts.php').is_file(),'existing_forum_names':[r['f_name']for r in forums.values()]}))
