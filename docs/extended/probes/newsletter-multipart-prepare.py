"""Fresh readable backup and exact pending-file/row backup before ordinary uploads."""
from pathlib import Path
import base64,csv,hashlib,io,json,os,subprocess,tarfile,time
base=Path('/root/composr-newsletter-multipart-20261212');private=Path('/home/composr/w15-newsletter-multipart-live-20261212');site=Path('/home/composr/public_html');public=site/'uploads/website_specific/w15_newsletter_multipart_1212';hook=site/'sources_custom/hooks/systems/startup/w15_newsletter_multipart_1212.php'
assert os.geteuid()==0 and all(not p.exists()for p in(base,private,public,hook));base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
old=json.loads(Path('/root/composr-newsletter-route-20261211/retained-fixture-manifest.json').read_text());prior=json.loads(Path('/root/composr-newsletter-guards-resume-20261211/baseline.json').read_text());assert len(old)==134 and all(sha(site/n)==h for n,h in old.items())
b={'start_epoch':int(time.time()),'fixtures':old,'logs':{},'config_sha256':sha(site/'_config.php'),'float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php')}
for n in prior['logs']:
 st=Path(n).stat();b['logs'][n]={'inode':st.st_ino,'offset':st.st_size}
f=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(f),'--feature','mysql'],capture_output=True);(base/'backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(f)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
b['backup_bytes']=f.stat().st_size
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);_,_,rows=ns['table'](ns['sql'](f),'cms_incoming_uploads');assert len(rows)==25
(private/'incoming-before.json').write_text(json.dumps(list(rows.values()),indent=2));b['pending_files']={r['i_save_url']:sha(site/r['i_save_url'])for r in rows.values()}
with tarfile.open(base/'pending-before.tar.gz','x:gz')as t:
 for n in b['pending_files']:t.add(site/n,arcname=n,recursive=False)
with tarfile.open(base/'pending-before.tar.gz')as t:
 for n,h in b['pending_files'].items():assert hashlib.sha256(t.extractfile(n).read()).hexdigest()==h
transfer=json.loads(Path('/root/newsletter-multipart-transfer.json').read_text())
for name,raw in transfer.items():(private/name).write_bytes(base64.b64decode(raw))
source_names=['adminzone/pages/modules/admin_newsletter.php','sources/hooks/systems/tasks/import_newsletter_subscribers.php','sources/tasks.php','sources/global2.php','sources/global4.php','sources/mail.php','sources/csrf_filter.php','sources/form_templates.php','themes/default/templates/FORM_SCREEN_INPUT_UPLOAD.tpl'];source_hashes={n:sha(site/n)for n in source_names};links=[]
public.mkdir(mode=0o755);os.chown(public,1003,1003)
for v,delimiter in [('82',','),('83',';'),('84',','),('85',';')]:
 email='w15_multipart_1212_'+v+'@example.invalid';rows=[['email','forename','surname','hash','salt','language','confirm code','join date'],[email,'Owned, Ω','Route "fixture"','owned-route-hash','owned-route-salt','TA',9321,'2026-12-01T12:00:00+00:00']];out=io.StringIO(newline='');csv.writer(out,delimiter=delimiter,lineterminator='\r\n').writerows(rows);p=public/('multipart-'+v+'.csv');p.write_bytes(out.getvalue().encode());e={'email':email,'sha256':sha(p),'source_hashes':source_hashes,'fields':{'n_forename':'Owned, Ω','n_surname':'Route "fixture"','the_password':'owned-route-hash','pass_salt':'owned-route-salt','language':'TA','code_confirm':9321,'join_time':1796126400}};(private/('expected-'+v+'.json')).write_text(json.dumps(e,ensure_ascii=False,indent=2));links.append('<p><a download="'+p.name+'" href="'+p.name+'">Download '+v+' multipart CSV</a></p>')
(public/'index.html').write_text('<!doctype html><html lang="en"><meta charset="utf-8"><title>Owned multipart CSVs</title><h1>Owned multipart CSVs</h1>'+''.join(links)+'</html>');(public/'.htaccess').write_text('Options -Indexes\n');hook.write_bytes((private/'newsletter-multipart-startup.php').read_bytes())
for p in [*public.iterdir(),hook]:p.chmod(0o644);os.chown(p,1003,1003);b['fixtures'][str(p.relative_to(site))]=sha(p)
assert len(b['fixtures'])==141
(private/'lease.json').write_text(json.dumps({'enabled':True,'cases':{v:'ready'for v in('82','83','84','85')}},indent=2));b['expected_hashes']={p.name:sha(p)for p in private.glob('expected-*.json')};(base/'baseline.json').write_text(json.dumps(b,indent=2))
for p in private.iterdir():p.chmod(0o600);os.chown(p,1003,1003)
for v in('82','83','84','85'):
 for p in private.glob('*.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(p)],capture_output=True);assert r.returncode==0 and not r.stderr
r=subprocess.run(['systemd-run','--unit=w15-newsletter-multipart-restore-1212','--on-active=45m','/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'timer.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
print('ORDINARY_ROUTE_READY',json.dumps({'backup_bytes':b['backup_bytes'],'logs':len(b['logs']),'pending_rows_files':len(b['pending_files']),'fixtures':len(b['fixtures'])}))
