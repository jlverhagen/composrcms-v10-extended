"""Replay staged installed cron with captured effects, then execute SQL on synthetic SQLite only."""
import pathlib,subprocess,json,sqlite3
core=pathlib.Path('/root/composr-catalogue-refresh-20261205/core');site=pathlib.Path('/home/composr/public_html');p=pathlib.Path('/home/composr/w15-newsletter-no-members-live-20261209');source=p/'payload-root';probe=core/'docs/extended/probes/newsletter-no-members-isolated.php';prereq=json.loads((p/'newsletter-prerequisite-files.json').read_text());results={}
for v in ['82','83','84','85']:
 php='/opt/remi/php'+v+'/root/usr/bin/php';r=subprocess.run([php,str(probe),str(source)],capture_output=True,text=True);(p/('isolated-php'+v+'.stdout')).write_text(r.stdout);(p/('isolated-php'+v+'.stderr')).write_text(r.stderr);result=json.loads(r.stdout) if r.stdout else None;sql_cases=0
 if result and not result['failures']:
  for record in result['sql_records']:
   db=sqlite3.connect(':memory:');db.executescript('CREATE TABLE forum_f_members(m_email_address TEXT,m_validated_email_confirm_code TEXT,m_validated INTEGER,m_join_time INTEGER);CREATE TABLE site_newsletter_subscribe(newsletter_id INTEGER,email TEXT);CREATE TABLE site_newsletter_subscribers(email TEXT);')
   members=[('new@example.invalid','',1,record['after']),('old@example.invalid','',1,record['before']-172800),('unvalidated@example.invalid','',0,record['after']),('pending@example.invalid','confirm',1,record['after'])];db.executemany('INSERT INTO forum_f_members VALUES(?,?,?,?)',members)
   actual={x[0] for x in db.execute(record['queries'][0]['sql'])};expected={'new@example.invalid'}
   if record['backlog']==1:expected.add('old@example.invalid')
   if not record['validation']:expected.add('unvalidated@example.invalid')
   assert actual==expected
   emails=set(record['emails'])|{'untouched@example.invalid'}
   for email in emails:
    db.execute('INSERT INTO site_newsletter_subscribers VALUES(?)',(email,))
    for nid in [1,2]:db.execute('INSERT INTO site_newsletter_subscribe VALUES(?,?)',(nid,email))
   if record['emails']:db.execute(record['queries'][1]['sql'])
   remaining={x[0] for x in db.execute('SELECT email FROM site_newsletter_subscribe')};assert remaining==({'untouched@example.invalid'} if record['emails'] else emails);assert db.execute('SELECT COUNT(*) FROM site_newsletter_subscribers').fetchone()[0]==len(emails);db.close();sql_cases+=1
 target=list(source.rglob('*.php'))+[probe,p/'newsletter-no-members-installed.php',p/'newsletter-no-members-installed-commandr.php'];lint=[]
 for f in target+[site/n for n in prereq['present'] if n.endswith('.php')]:
  q=subprocess.run([php,'-l',str(f)],capture_output=True,text=True);lint.append({'path':str(f),'exit':q.returncode,'stdout':q.stdout,'stderr':q.stderr})
 (p/('syntax-php'+v+'.json')).write_text(json.dumps(lint,indent=2));results[v]={'exit':r.returncode,'result':result,'stderr':r.stderr,'sqlite_fixture_cases':sql_cases,'target_syntax_count':len(target),'prerequisite_syntax_count':len(lint)-len(target),'syntax_failures':sum(x['exit']!=0 or bool(x['stderr']) for x in lint)}
(p/'cli-results.json').write_text(json.dumps(results,indent=2));print(json.dumps({v:{'exit':r['exit'],'checks':r['result']['checks'] if r['result'] else None,'sqlite_cases':r['sqlite_fixture_cases'],'target_syntax':r['target_syntax_count'],'prerequisite_syntax':r['prerequisite_syntax_count'],'syntax_failures':r['syntax_failures']} for v,r in results.items()}));assert all(r['exit']==0 and not r['stderr'] and r['result']['failures']==[] and r['syntax_failures']==0 for r in results.values())
