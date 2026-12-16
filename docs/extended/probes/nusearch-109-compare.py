"""Compare the held NuSearch archives without extracting or executing any PHP."""
import hashlib, json, sys, tarfile
from pathlib import Path
old, new, evidence = map(Path, sys.argv[1:])
data=json.loads(evidence.read_text())
assert data['indexer_held'] and data['native_checks']==284 and data['native_cases']==64
assert len(data['published_payloads'])==9 and all(data['published_payloads'].values())
for version in ('82','83','84','85'):
    checks=data['native'][version]['test']['checks']
    assert len(checks)==16 and all(checks.values())
def inspect(path,digest):
    assert hashlib.sha256(path.read_bytes()).hexdigest()==digest
    with tarfile.open(path) as archive:
        assert sorted(archive.getnames())==sorted([*data['published_payloads'],'addon.inf'])
        assert all(m.isfile() for m in archive)
        return {m.name:archive.extractfile(m).read() for m in archive}
a=inspect(old,data['package_sha256'])
b=inspect(new,'3c9379413986813bffc89c1749d4ebb371f97600ce005c6d3275bcbf63bd2798')
print('Different members:',[name for name in a if a[name]!=b[name]])
assert a==b
