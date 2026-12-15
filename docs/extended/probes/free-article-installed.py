"""Test the private fixture only, with separate FastCGI requests and an in-memory cookie jar."""
import html, os, pathlib, re, runpy, secrets, subprocess, sys, urllib.parse
from http.cookies import SimpleCookie
from html.parser import HTMLParser
d = pathlib.Path(sys.argv[1])
v = sys.argv[2]
root = d/'site'
assert d.name.startswith('articles31-'+v+'-') and (d/'db.sock').is_socket()
assert (d/(v+'.sock')).is_socket()
jar = {}
def request(label, query='page=start', fields=None, phase='', zone=''):
    script = 'check.php' if phase else 'data_custom/free_article_import.php'
    body = urllib.parse.urlencode(fields).encode() if fields else b''
    env = dict(SCRIPT_FILENAME=str(root/script), SCRIPT_NAME='/'+script, DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',W15_PHASE=phase,
        REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
        REQUEST_METHOD='POST' if fields else 'GET',REQUEST_URI='/'+script+'?'+query,
        QUERY_STRING=query,CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(body)),
        HTTP_COOKIE='; '.join(k+'='+s for k,s in jar.items()))
    res = subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],
        env=env,input=body,capture_output=True,timeout=60,check=True)
    pathlib.Path(label+'.out').write_bytes(res.stdout)
    pathlib.Path(label+'.err').write_bytes(res.stderr)
    headers,_,raw = res.stdout.decode(errors='replace').partition('\r\n\r\n')
    for line in headers.splitlines():
        if line.lower().startswith('set-cookie:'):
            for key,m in SimpleCookie(line[11:].strip()).items():
                if m.value in ('deleted','') or m['max-age']=='0':
                    jar.pop(key,None)
                else:
                    jar[key] = m.coded_value
    status = re.search(r'Status: (\d+)',headers)
    code = int(status[1]) if status else 200
    print(label,code,len(raw),flush=True)
    assert code in ((400,) if label.startswith('reject') else (200,)) and not res.stderr
    assert not re.search(r'PHP (?:Fatal|Warning|Deprecated|Notice)|Stack trace:',raw,re.I)
    if phase:
        assert 'PASS '+phase+' 8.'+v[1]+'.' in raw
    return html.unescape(headers+'\n'+raw)

import tarfile, hashlib, json
core,work=map(pathlib.Path,sys.argv[3:5])
manifest=core.parent/'hub/hub/manifests/addons.json'
assert hashlib.sha256(manifest.read_bytes()).hexdigest()=='3a366e16d4a4135397382c19ba9d2cc81bb28b4f1fa1e3a68263bc0992ba8303'
rows={x['id']:x for x in json.loads(manifest.read_text())['addons']}
payload={}
for name in ('free_article_import',):
    src=work/'signed'/(name+'-10.x.tar')
    assert hashlib.sha256(src.read_bytes()).hexdigest()==rows[name]['sha256']
    candidate=work/'policy/tars'/src.name
    with tarfile.open(src) as old, tarfile.open(candidate) as new:
        assert set(old.getnames())==set(new.getnames())
        changed={p for p in old.getnames() if p!='addon.inf' and old.extractfile(p).read()!=new.extractfile(p).read()}
        assert changed=={'data_custom/free_article_import.php'}
        for p in changed: assert new.extractfile(p).read()==(work/'policy/pinned'/p).read_bytes()
    src=candidate
    dest=d/(name+'.tar')
    assert not dest.exists()
    dest.write_bytes(src.read_bytes())
    dest.chmod(0o400)
    os.chown(dest,root.stat().st_uid,root.stat().st_gid)
    with tarfile.open(src) as archive:
        for member in archive:
            if member.name=='addon.inf': continue
            path=root/member.name
            assert member.isfile() and path.resolve().is_relative_to(root) and not path.exists(),member.name
            payload[path]=archive.extractfile(member).read()
    request(name,phase='install')
for path,data in payload.items(): assert path.read_bytes()==data,path.name
import csv
data=root/'data_custom'
sheet=data/'free_article_import__articles.csv'
assert len(sheet.read_text().splitlines())==1
(d/'original.csv').write_bytes(sheet.read_bytes())
def run(label,count):
    output=request(label,query='')
    assert f'Imported {count} news articles.' in output
run('empty',0)
cache=data/'free_article_import_cache'
cache.mkdir(mode=0o700)
os.chown(cache,root.stat().st_uid,root.stat().st_gid)
def seed(url,body):
    path=cache/(hashlib.md5(url.encode()).hexdigest()+'.htm')
    with path.open('x') as f: f.write(body)
    os.chown(path,root.stat().st_uid,root.stat().st_gid)
def write(path,body):
    with path.open('x') as f:f.write(body)
    os.chown(path,root.stat().st_uid,root.stat().st_gid)
write(data/'free_article_import__categories.txt','W15CategoryA\nW15CategoryA\n')
ez='http://ezinearticles.com/?test=1&id=51'
ab='http://www.articlesbase.com/private-52.html'
tr='http://www.articletrader.com/private'
seed(ez,'Submitted On 2025-01-02. <a href="/" rel="author" class="author-name" title="fixture">Fixture</a><h1>W15ImportEzine</h1>')
seed('http://ezinearticles.com/ezinepublisher/?id=51','<textarea id="formatted-article" wrap="physical" style="width:98%;height:200px;" readonly>W15BodyEzine</textarea><textarea rows="5" id="article-summary" cols="50" wrap="physical" readonly>Summary</textarea><input type="text" id="article-keywords" size="75" value="keyword" readonly>')
seed(ab,'<span class="date">2025-01-03</span><a rel="author" itemprop="author">Fixture</a><h1 class="atitle" itemprop="name">W15ImportBase</h1>')
seed('http://www.articlesbase.com/ezine/52','<textarea id="ezine_html" onclick="$(this).select()">W15BodyBase</textarea><textarea class="summary" id="ezine_summary">Summary</textarea><input type="text" value="keyword" />')
seed(tr,"""<a rel="nofollow" href='/private-code'>Get Html Code</a><div style='font-size:80%;margin-top:0px'>Submitted by <a href='/'>Fixture</a><br>2025-01-04</div><h1 style="margin-bottom:3px">W15ImportTrader</h1>""")
seed('http://www.articletrader.com/private-code','<textarea style="width:99%" rows=30>W15BodyTrader</textarea>')
with sheet.open('a',newline='') as f:
    writer=csv.writer(f)
    writer.writerow([])
    writer.writerow(['W15CategoryA','https://fresh.invalid/','Fixture','W15ImportCSV','2025-01-01','<html><body><h1>RemoveHeading</h1>W15BodyCSV, café</body></html>'])
    for url in [ez,ab,tr]:writer.writerow(['W15CategoryB',url])
run('populated',4)
request('verify',phase='verify')
run('again',0)
request('repeat',phase='repeat')
valid=sheet.read_bytes()
bad='http://www.articletrader.com/missing'
seed(bad,'No matching article markup')
for label,row,reason in [
    ('unknown',['W15CategoryA','https://fresh.invalid/unsupported'],'No screen-scraping code written'),
    ('host',['W15CategoryA','relative'],'An article URL with a host'),
    ('date',['W15CategoryA','','Fixture','W15ImportBad','bad-date','Bad'],'Invalid article date'),
    ('markup',['W15CategoryA',bad],'Failed to get full data'),
]:
    sheet.write_bytes((d/'original.csv').read_bytes())
    with sheet.open('a',newline='') as f: csv.writer(f).writerow(row)
    assert reason in request('reject-'+label,query='')
sheet.write_bytes(valid)
request('unchanged',phase='repeat')
print('verified',len(payload))
