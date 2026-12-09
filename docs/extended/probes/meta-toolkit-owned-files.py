"""Fresh lexical scanner fixtures only; PHP files contain comments, never executed."""
import pathlib,os,pwd,hashlib,json
site=pathlib.Path('/home/composr/public_html');root=site/'data_custom/w15_meta_toolkit_1209'
root.mkdir(mode=0o755,exist_ok=False)
files={'first.php':b"<?php // do_lang('W15_META_ALPHA'); // {!W15_META_TEMPLATE}\n",'nested/second.php':b"<?php // do_lang_tempcode('W15_META_BETA');\n",'custom_skip/hidden.php':b"<?php // do_lang('W15_META_IGNORED');\n",'ignored.txt':b'owned non-PHP fixture\n','index.html':b'','.htaccess':b'Require all denied\n','nested/index.html':b'','custom_skip/index.html':b''}
u=pwd.getpwnam('composr');manifest={}
for name,data in files.items():
 p=root/name;p.parent.mkdir(parents=True,exist_ok=True)
 with p.open('xb') as f:f.write(data)
 os.chmod(p,0o644);os.chown(p,u.pw_uid,u.pw_gid);manifest[str(p.relative_to(site))]={'bytes':len(data),'sha256':hashlib.sha256(data).hexdigest()}
for p in [root,*[x for x in root.rglob('*') if x.is_dir()]]:os.chmod(p,0o755);os.chown(p,u.pw_uid,u.pw_gid)
pathlib.Path('/home/composr/w15-meta-toolkit-live-20261209/fixture-files.json').write_text(json.dumps(manifest,indent=2))
print(json.dumps({'owned_files':len(files),'bytes':sum(len(x) for x in files.values())}))
