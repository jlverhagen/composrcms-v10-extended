import sys,pathlib,re,hashlib
from urllib.parse import unquote,urlsplit
summaries=set()
for arg in sys.argv[1:]:
    d=pathlib.Path(arg)
    for phase in ['cold','warm']:
        summaries.add(hashlib.sha256((d/(phase+'.json')).read_bytes()).hexdigest())
        for mode in ['default','blank','ordered']:
            out=(d/(phase+'-'+mode+'.html')).read_text()
            urls=re.findall('<img src="([^"]+)"',out)
            assert len(urls)==3
            for u in urls:
                assert urlsplit(u).hostname=='fresh.invalid'
                p=d/'site'/unquote(urlsplit(u).path.lstrip('/'))
                assert p.is_file(),p.name
                assert p.read_bytes()[:4]==b'\x89PNG'
        for lang in ['php','javascript','python','css','HTML','xml','sql','bash','cpp','csharp','yaml']:
            assert '<span' in (d/(phase+'-'+lang+'.html')).read_text()
    print(d.name,'OK')
print('combined hashes',len(summaries),sorted(summaries))
assert len(summaries)==1
