"""Create only a fresh owned member7 directory; refuse every existing destination."""
import hashlib,json,os,pathlib,pwd
site=pathlib.Path('/home/composr/public_html')
root=site/'uploads/filedump/w15_bankr_1205'
private=pathlib.Path('/home/composr/w15-member-filedumps-live-20261209')
assert (site/'uploads/filedump').is_dir()
root.mkdir(mode=0o755,exist_ok=False)
(root/'nested').mkdir(mode=0o755)
files={'file2.txt':b'ab','file10 & notes.txt':b'0123456789','nested/report #?.txt':b'hello','index.html':b'','.htaccess':b'# W15 synthetic fixture; no directives\n','nested/index.html':b'','nested/.htaccess':b'# W15 synthetic fixture; no directives\n'}
owner=pwd.getpwnam('composr')
for name,data in files.items():
    path=root/name
    with path.open('xb') as handle:handle.write(data)
    os.chmod(path,0o644);os.chown(path,owner.pw_uid,owner.pw_gid)
for path in [root,root/'nested']:os.chown(path,owner.pw_uid,owner.pw_gid)
metadata={str(pathlib.Path('uploads/filedump/w15_bankr_1205')/name):{'bytes':len(data),'sha256':hashlib.sha256(data).hexdigest()} for name,data in files.items()}
(private/'fixture-files.json').write_text(json.dumps(metadata,indent=2))
print(json.dumps({'directory':str(root),'synthetic_content_files':3,'ignored_access_files':4,'total_bytes':sum(len(data) for data in files.values())}))
