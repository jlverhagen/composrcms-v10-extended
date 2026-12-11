"""Prepare owned browser download/upload files and native controller transport."""
import base64,csv,hashlib,io,json,os,subprocess,tarfile,time
from pathlib import Path
base=Path('/root/composr-newsletter-upload-20261210');private=Path('/home/composr/w15-newsletter-upload-live-20261210');site=Path('/home/composr/public_html');public=site/'uploads/website_specific/w15_newsletter_upload_1210';page=site/'adminzone/pages/minimodules_custom/w15_newsletter_upload_1210.php'
assert os.geteuid()==0 and not base.exists()and not private.exists()and not public.exists()and not page.exists()
base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
held=Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php');assert sha(held)=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists()
previous=json.loads(Path('/root/composr-newsletter-populated-20261210/baseline.json').read_text());baseline={'start_epoch':int(time.time()),'fixtures':{n:sha(site/n)for n in previous['fixtures']},'logs':{},'config_sha256':sha(site/'_config.php'),'protected_float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php')};assert baseline['fixtures']==previous['fixtures']
for name in previous['logs']:
 st=Path(name).stat();baseline['logs'][name]={'inode':st.st_ino,'offset':st.st_size}
backup=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(backup),'--feature','mysql'],capture_output=True);(base/'before-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(backup)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
baseline['backup_bytes']=backup.stat().st_size
bundle=json.loads(Path('/root/csvupload-transfer.json').read_text())
for name,raw in bundle.items():(private/name).write_bytes(base64.b64decode(raw))
public.mkdir(mode=0o755);os.chown(public,1003,1003)
links=[]
for v in ('82','83','84','85'):
 email='w15_csv_upload_1210_'+v+'@example.invalid';out=io.StringIO(newline='');w=csv.writer(out,lineterminator='\r\n');w.writerows([['email','forename','surname','hash','salt','confirm code','join date'],[email,'Browser Ω, "owned"','Upload;fixture','owned-upload-hash','owned-upload-salt',9322,'2026-12-01T12:00:00+00:00']]);f=public/('owned-php'+v+'.csv');f.write_bytes(out.getvalue().encode());fields={'email':email,'n_forename':'Browser Ω, "owned"','n_surname':'Upload;fixture','the_password':'owned-upload-hash','pass_salt':'owned-upload-salt','code_confirm':9322,'join_time':1796126400,'language':'EN'}
 (private/('expected-'+v+'.json')).write_text(json.dumps({'email':email,'sha256':sha(f),'fields':fields},ensure_ascii=False,indent=2));links.append('<p><a download="'+f.name+'" href="'+f.name+'">Download owned PHP '+v+' CSV</a></p>')
(public/'index.html').write_text('<!doctype html><html lang="en"><meta charset="utf-8"><title>Owned newsletter CSV fixtures</title><h1>Owned newsletter CSV fixtures</h1>'+''.join(links)+'</html>')
(public/'.htaccess').write_text('Options -Indexes\n')
page.write_bytes((private/'newsletter-upload-page.php').read_bytes())
for f in [public,*public.iterdir(),page]:f.chmod(0o755 if f.is_dir()else 0o644);os.chown(f,1003,1003)
for f in [*public.iterdir(),page]:baseline['fixtures'][str(f.relative_to(site))]=sha(f)
assert len(baseline['fixtures'])==89
baseline['private_expected']={p.name:sha(p)for p in private.glob('expected-*.json')};(base/'baseline.json').write_text(json.dumps(baseline,indent=2))
for f in private.iterdir():f.chmod(0o600);os.chown(f,1003,1003)
rows=[]
for v in ('82','83','84','85'):
 for f in private.glob('*.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(f)],capture_output=True,text=True);rows.append({'php':v,'file':f.name,'exit':r.returncode,'stdout':r.stdout,'stderr':r.stderr})
(base/'initial-lints.json').write_text(json.dumps(rows,indent=2));assert all(r['exit']==0 and not r['stderr']for r in rows)
r=subprocess.run(['systemd-run','--unit=w15-csvupload-restore-1210','--on-active=45m','/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'restore-timer.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
print('PREPARED readable backup',backup.stat().st_size,'logs',len(baseline['logs']),'retained site files',len(baseline['fixtures']),'syntax',len(rows))
