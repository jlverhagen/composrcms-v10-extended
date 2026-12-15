from pathlib import Path
import tarfile,hashlib,json,sys
old,new,manifest,out=map(Path,sys.argv[1:])
def index(d,n):
    return {r['id']:r['sha256'] for r in json.loads((d/n).read_bytes())['addons']}
a=index(old,'catalogue.json')
b=index(new,'catalogue.json')
assert len(a)==104 and len(b)==101 and set(a)-set(b)=={'addon_publish','cloudinary','composr_homesite'}
assert {r['id']:r['sha256'] for r in json.loads(manifest.read_bytes())['addons']}==b
def inventory(folder,k,dig):
    f=folder/(k+'-10.x.tar')
    with f.open('rb') as h:assert hashlib.file_digest(h,'sha256').hexdigest()==dig
    files={}
    with tarfile.open(f) as tar:
        for m in tar:
            assert m.isfile() and m.name not in files
            files[m.name]=hashlib.sha256(tar.extractfile(m).read()).hexdigest()
    assert 'addon.inf' in files
    return files
result={}
for k in sorted(b):
    x=inventory(old,k,a[k])
    y=inventory(new,k,b[k])
    diff=sorted(f for f in x.keys()|y.keys() if x.get(f)!=y.get(f))
    result[k]=[len(y)-1,diff]
    if diff:print(k,diff[:6])
assert sum(v[0] for v in result.values())==4689
out.write_text(json.dumps(result,sort_keys=True))
print('PASS',len(result),sum(not v[1] for v in result.values()),hashlib.sha256(out.read_bytes()).hexdigest())
