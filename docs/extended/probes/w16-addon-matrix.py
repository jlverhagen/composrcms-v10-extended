from pathlib import Path
import hashlib,json,subprocess,sys,time,tarfile
root=Path.cwd()
core=root/'core'
hub=root/'hub'
sys.path.insert(0,str(hub/'hub/publisher'))
from build_reviewed_addons import build_reviewed,BLOCKED
selection=hub/'hub/manifests/reviewed-addons.json'
ids={r['id'] for r in json.loads(selection.read_text())['addons']}
all_ids={p.stem for p in (core/'sources_custom/hooks/systems/addon_registry').glob('*.php')}
assert len(ids)==101 and len(BLOCKED)==16 and all_ids==ids|BLOCKED|{'composr_mobile_sdk'} and len(all_ids)==118
epoch=int(time.time())
def sha(p):
    with p.open('rb') as f:return hashlib.file_digest(f,'sha256').hexdigest()
baseline=None
for v in (82,83,84,85):
    out=root/'addons'/str(v)
    php=f'/opt/remi/php{v}/root/usr/bin/php'
    cat=build_reviewed(core,out,selection,'addons-2026.12.1-alpha.109','extended-hub',php,now=epoch)
    assert len(cat['addons'])==101 and {r['id'] for r in cat['addons']}==ids
    files=0
    for r in cat['addons']:
        archive=out/(r['id']+'-10.x.tar')
        assert sha(archive)==r['sha256']
        with tarfile.open(archive) as t:
            for m in t:
                if m.name=='addon.inf':continue
                assert m.isfile() and t.extractfile(m).read()==(core/m.name).read_bytes(),m.name
                files+=1
    assert files==4689
    sums={p.name:sha(p) for p in sorted(out.iterdir())}
    (out/'SHA256SUMS').write_text(''.join(h+'  '+n+'\n' for n,h in sums.items()))
    if baseline is None: baseline=sums
    assert baseline==sums,[n for n in sums if sums[n]!=baseline[n]][:10]
    print('PASS',v,len(ids),files,sha(out/'SHA256SUMS'),flush=True)
