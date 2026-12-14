"""W12 non-merging scan and W13 recovery preparation. Private W01 instances only."""
import base64, hashlib, json, os, re, runpy, subprocess, sys
from pathlib import Path
d,v,probes=Path(sys.argv[1]),sys.argv[2],Path(sys.argv[3])
root=d/'site'
assert d.name.startswith('fresh-roles-'+v+'-quick-w12') and Path.cwd().name==d.name
assert (d/'db.sock').is_socket() and not (root/'_config.php').exists()
os.umask(0o077)
db=['mariadb','--no-defaults','--socket='+str(d/'db.sock'),'-N','-B']
def sql(q):
    return subprocess.check_output(db+['-e',q]).decode().strip()
assert sql('SELECT @@datadir,@@skip_networking')==str(d)+'/db/\t1'
sys.argv=[str(probes/'w01-install.py'),str(d),v]
env=runpy.run_path(sys.argv[0])
with open('private-master','x') as f:
    f.write(env['password'])
def digest(p):
    return hashlib.sha256(p.read_bytes()).hexdigest()
def inventory(base):
    return {str(p.relative_to(base)):digest(p) for p in sorted(base.rglob('*')) if p.is_file()}
def scan(label):
    before=inventory(root)
    html=env['request'](label,'upgrader.php','type=integrity_scan',{'given_password':env['password']})
    after=inventory(root)
    diff=[p for p in sorted(before.keys()|after.keys()) if before.get(p)!=after.get(p)]
    assert not re.search(rb'<input [^>]*checked[^>]*value="delete:',html)
    unknown=sorted(base64.b64decode(x).decode() for x in re.findall(rb'value="delete:([^"]+)"',html))
    listed=sorted(x.decode() for x in re.findall(rb'<li>\s*<kbd>([^<]+)</kbd>',html))
    print(label,'counts',len(before),len(unknown),len(listed),len(diff),flush=True)
    Path(label+'.json').write_text(json.dumps(dict(unknown=unknown,listed=listed,changed=diff),indent=2))
    assert b'No issues found' in html or b'type=_integrity_scan' in html
    return unknown,listed,diff
blank=scan('blank')
assert blank[:2]==(['README.md','exports/addons/index.php','readme.txt'],[])
assert all(x.startswith(('caches/','themes/default/templates_cached/')) for x in blank[2])
scanner=root/'sources/upgrade.php'
stock=scanner.read_bytes()
insert="    // The distribution README is in the package manifest, outside addon ownership.\n    if (isset($master_data['README.md']) && is_file(get_file_base() . '/README.md') && !in_array('README.md', $files_to_check, true)) {\n        $files_to_check[] = 'README.md';\n    }\n".encode()
needle=b'    sort($files_to_check);'
assert stock.count(needle)==1
scanner.write_bytes(stock.replace(needle,insert+needle))
assert digest(scanner)=='278681a18762d53196337bf50c49c5011dea9bfad5bcbd87888bbfb278582cd3'
custom='w12-private.txt'
override='sources_custom/hooks/systems/fields/float.php'
modified='sources/news.php'
for p in [custom,override]:
    assert not (root/p).exists()
    if not (root/p).parent.exists():
        (root/p).parent.mkdir()
        os.chown((root/p).parent,root.stat().st_uid,root.stat().st_gid)
    (root/p).write_bytes(b'W12 custom\n' if p==custom else (root/'sources/hooks/systems/fields/float.php').read_bytes()+b'\n// W12 private override\n')
    os.chown(root/p,root.stat().st_uid,root.stat().st_gid)
original=(root/modified).read_bytes()
readme=(root/'README.md').read_bytes()
try:
    (root/modified).write_bytes(original+b'\n// W12 private change\n')
    (root/'README.md').write_bytes(readme+b'\nW12 test\n')
    trial=scan('trial')
finally:
    (root/modified).write_bytes(original)
    (root/'README.md').write_bytes(readme)
final=scan('final')
scanner.write_bytes(stock)
assert custom in trial[0] and modified in trial[1] and modified not in final[1]
assert (root/custom).read_bytes()==b'W12 custom\n' and (root/override).read_bytes().endswith(b'// W12 private override\n')
assert not any('extended' in p.lower() for report in [blank,trial,final] for p in report[0]+report[1])
print('W12 SCANS',v,flush=True)

assert trial[0]==final[0]==['exports/addons/index.php','readme.txt',override,custom]
assert trial[1]==sorted(['README.md',modified,'sources/upgrade.php',override])
assert final[1]==sorted(['sources/upgrade.php',override])
assert trial[2]==final[2]==[]
registry=(root/'sources/hooks/systems/addon_registry/core.php').read_text()
owned=['adminzone/pages/modules_custom/admin_extended_addons.php','themes/default/templates_custom/EXTENDED_ADDON_INSTALL_CANCEL.tpl','sources_custom/hooks/systems/page_groupings/extended_addons.php']+sorted(str(p.relative_to(root)) for p in (root/'sources_custom').glob('extended_*.php'))
assert len(owned)>=4
for p in owned:
    assert (root/p).is_file() and "'"+p+"'" in registry and p.encode() in (root/'data/files.bin').read_bytes(),p
Path('extended.json').write_text(json.dumps(owned))
assert b'this site is currently closed' in Path('warm.out').read_bytes().lower()
print('EXTENDED',len(owned),flush=True)
def dump(database,target):
    with open(target,'xb') as f:
        subprocess.run(['mariadb-dump','--no-defaults','--socket='+str(d/'db.sock'),'--lock-all-tables','--skip-comments','--skip-dump-date','--order-by-primary','--hex-blob',database],stdout=f,check=True)
def tables(database):
    return sql("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='"+database+"' ORDER BY TABLE_NAME")
def baseline(database):
    return {t:sql('SELECT * FROM '+database+'.cms_'+t+' ORDER BY 1') for t in ['config','addons','modules']}
initial=baseline('fresh')
Path('baseline.json').write_text(json.dumps(initial))
assert len(tables('fresh').splitlines())==206
print('BASELINE',*[len(x.splitlines()) for x in initial.values()],flush=True)
dump('fresh','backup.sql')
sql('CREATE DATABASE w13_restore CHARACTER SET utf8mb4')
with open('backup.sql','rb') as f:
    subprocess.run(db+['w13_restore'],stdin=f,check=True)
assert tables('fresh')==tables('w13_restore') and baseline('w13_restore')==initial
dump('w13_restore','restored.sql')
assert digest(Path('backup.sql'))==digest(Path('restored.sql')),'dump comparison'
print('DATABASE RESTORED',flush=True)
files=inventory(root)
assert not any(p.is_symlink() for p in root.rglob('*'))
Path('files.json').write_text(json.dumps(files))
subprocess.run(['tar','-czf','site.tar.gz','-C',str(d),'site'],check=True)
Path('restore').mkdir()
subprocess.run(['tar','--no-same-owner','-xzf','site.tar.gz','-C','restore'],check=True)
assert inventory(Path('restore/site'))==files==inventory(root)
Path('SHA256SUMS').write_text(''.join(digest(Path(f))+'  '+f+'\n' for f in ['site.tar.gz','backup.sql','baseline.json','files.json']))
print('RECOVERY PASS',v,len(files),flush=True)
