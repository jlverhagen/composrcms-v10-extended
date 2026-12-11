"""Fresh DB/log baseline and exact pending-file backup before native uploader calls."""
from pathlib import Path
import base64,csv,hashlib,io,json,os,subprocess,tarfile,time
base=Path('/root/composr-newsletter-preview-20261211');private=Path('/home/composr/w15-newsletter-preview-live-20261211');site=Path('/home/composr/public_html');public=site/'uploads/website_specific/w15_newsletter_preview_1211';page=site/'adminzone/pages/minimodules_custom/w15_newsletter_preview_1211.php'
assert os.geteuid()==0 and all(not p.exists()for p in (base,private,public,page));base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
old=json.loads(Path('/root/composr-newsletter-upload-resume-20261211/retained-fixture-manifest.json').read_text());logs=json.loads(Path('/root/composr-newsletter-upload-resume-20261211/baseline.json').read_text())['logs']
b={'start_epoch':int(time.time()),'fixtures':{n:sha(site/n)for n in old},'logs':{},'config_sha256':sha(site/'_config.php'),'float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php')};assert b['fixtures']==old and len(old)==101
for name in logs:
 st=Path(name).stat();b['logs'][name]={'inode':st.st_ino,'offset':st.st_size}
f=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(f),'--feature','mysql'],capture_output=True);(base/'before-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(f)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
b['backup_bytes']=f.stat().st_size
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);sql=ns['sql'](f);_,_,rows=ns['table'](sql,'cms_incoming_uploads');assert len(rows)==12
incoming=list(rows.values());(private/'incoming-before.json').write_text(json.dumps(incoming,indent=2));pending={r['i_save_url']:sha(site/r['i_save_url'])for r in incoming};assert set(pending)<=set(old)
b['pending_files']=pending
with tarfile.open(base/'pending-before.tar.gz','x:gz')as t:
 for name in pending:t.add(site/name,arcname=name,recursive=False)
with tarfile.open(base/'pending-before.tar.gz')as t:
 for member in t.getmembers():assert hashlib.sha256(t.extractfile(member).read()).hexdigest()==pending[member.name]
for name,raw in json.loads(Path('/root/preview-transfer.json').read_text()).items():(private/name).write_bytes(base64.b64decode(raw))
public.mkdir(mode=0o755);os.chown(public,1003,1003);links=[]
for v in ('82','83','84','85'):
 for case,delimiter in (('text',','),('html',';')):
  marker='W15 owned '+v+' '+case+' preview';subject='Owned CSV preview '+v+' '+case;message=('[b]'+marker+'[/b]')if case=='text'else'<html><body><p>'+marker+'</p></body></html>'
  rows=[['email','forename','surname'],['w15_preview_'+v+'_'+case+'@example.invalid','Owned, Ω','Quoted "fixture"']];out=io.StringIO(newline='');csv.writer(out,delimiter=delimiter,lineterminator='\r\n').writerows(rows);path=public/('preview-'+v+'-'+case+'.csv');path.write_bytes(out.getvalue().encode());expected={'rows':rows,'subject':subject,'message':message,'marker':marker,'sha256':sha(path)};(private/('expected-'+v+'-'+case+'.json')).write_text(json.dumps(expected,ensure_ascii=False,indent=2));links.append('<p><a download="'+path.name+'" href="'+path.name+'">Download '+v+' '+case+' preview CSV</a></p>')
(public/'index.html').write_text('<!doctype html><html lang="en"><meta charset="utf-8"><title>Owned preview CSV files</title><h1>Owned preview CSV files</h1>'+''.join(links)+'</html>');(public/'.htaccess').write_text('Options -Indexes\n');page.write_bytes((private/'newsletter-preview-page.php').read_bytes())
for p in [public,*public.iterdir(),page]:p.chmod(0o755 if p.is_dir()else 0o644);os.chown(p,1003,1003)
for p in [*public.iterdir(),page]:b['fixtures'][str(p.relative_to(site))]=sha(p)
assert len(b['fixtures'])==112
for p in private.iterdir():p.chmod(0o600);os.chown(p,1003,1003)
b['expected_hashes']={p.name:sha(p)for p in private.glob('expected-*.json')};(base/'baseline.json').write_text(json.dumps(b,indent=2))
checks=[]
for v in ('82','83','84','85'):
 for p in private.glob('*.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(p)],capture_output=True,text=True);checks.append({'php':v,'file':p.name,'exit':r.returncode,'stderr':r.stderr});assert r.returncode==0 and not r.stderr
(base/'initial-syntax.json').write_text(json.dumps(checks,indent=2))
r=subprocess.run(['systemd-run','--unit=w15-preview-restore-1211','--on-active=45m','/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'timer.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
print('PREVIEW_READY backup',f.stat().st_size,'pending row/file pairs',len(pending),'logs',len(b['logs']),'fixtures',len(b['fixtures']),'syntax',len(checks))
