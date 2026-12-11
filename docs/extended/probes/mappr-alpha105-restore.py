"""Restore only known temporary shared-float bytes and PHP82; retain published map fix."""
import hashlib,json,os,subprocess
from pathlib import Path
assert os.geteuid()==0
base=Path('/root/composr-data-mappr-alpha105-20261210')
site=Path('/home/composr/public_html')
name='sources_custom/hooks/systems/fields/float.php'
meta=json.loads((base/'before-attributes.json').read_text())[name]
original=(base/'original-shared-float.php').read_bytes()
assert hashlib.sha256(original).hexdigest()=='064b5a7c89daa3fdd3510fd2e97a44cf86905056cff16dd8843dcab73b7c0208'
f=site/name
error=None
try:
 current=hashlib.sha256(f.read_bytes()).hexdigest()
 if current=='f58fc8fddcf8b10c2d8060ffdf7089c7b6c6643834935fb122e07ddac91b5026':
  tmp=f.with_name('float.php.w15-alpha105-restore');assert not tmp.exists();tmp.write_bytes(original);os.chmod(tmp,meta['mode']);os.chown(tmp,meta['uid'],meta['gid']);os.replace(tmp,f)
 elif current!=hashlib.sha256(original).hexdigest():raise RuntimeError('Unexpected shared float change: preserve it for review')
 assert f.read_bytes()==original
 (base/'float-restored.json').write_text(json.dumps({'original_restored':True,'sha256':hashlib.sha256(original).hexdigest(),'uid':f.stat().st_uid,'gid':f.stat().st_gid,'mode':f.stat().st_mode&0o777},indent=2))
except Exception as e:error=e
finally:
 r=subprocess.run(['/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'restore82.log').write_bytes(r.stdout+r.stderr);print('RESTORE82',r.returncode)
 assert r.returncode==0
 r=subprocess.run(['systemctl','reload','php82-php-fpm'],capture_output=True);(base/'restore82-reload.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
if error is not None:raise error
print('ORIGINAL_FLOAT_RESTORED')
