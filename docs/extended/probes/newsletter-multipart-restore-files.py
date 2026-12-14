"""Restore only missing pending files from the exact pre-batch archive."""
from pathlib import Path
import hashlib,json,os,tarfile
base=Path('/root/composr-newsletter-multipart-20261212');site=Path('/home/composr/public_html');b=json.loads((base/'baseline.json').read_text());out=[]
with tarfile.open(base/'pending-before.tar.gz')as t:
 for name,h in b['pending_files'].items():
  dest=site/name;assert dest.parent==site/'uploads/incoming';raw=t.extractfile(name).read();assert hashlib.sha256(raw).hexdigest()==h;restored=False
  if not dest.exists():
   with dest.open('xb')as f:f.write(raw)
   member=t.getmember(name);dest.chmod(member.mode&0o777);os.chown(dest,member.uid,member.gid);os.utime(dest,(member.mtime,member.mtime));restored=True
  assert hashlib.sha256(dest.read_bytes()).hexdigest()==h;out.append({'path':name,'restored':restored,'exact_prebatch_sha256':h})
f=base/'pending-files-restored.json';assert not f.exists();f.write_text(json.dumps(out,indent=2));print('PENDING_FILES_VERIFIED',len(out),'restored',sum(d['restored']for d in out))
