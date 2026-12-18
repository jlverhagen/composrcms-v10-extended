"""Disposable private copies only. No public routes or forwarded browser credentials."""
import json, pathlib, re, shutil, subprocess, sys, tarfile, time
from http.server import BaseHTTPRequestHandler, HTTPServer
from urllib.parse import urlsplit, parse_qs
P=pathlib.Path
d,v,core=P(sys.argv[1]),sys.argv[2],P(sys.argv[3])
root=d/'site'
assert d.name.startswith('avatars206-'+v+'-') and (d/'db.sock').is_socket() and (d/'disabled').is_dir()
assert (d/(v+'.sock')).is_socket() and sys.flags.optimize==0
def copy(src,dst):
    assert not dst.is_symlink()
    shutil.copyfile(src,dst)
    shutil.chown(dst,'composr','composr')
def get(script,query='',phase=''):
    env=dict(SCRIPT_FILENAME=str(root/script),SCRIPT_NAME='/'+script,DOCUMENT_ROOT=str(root),
             SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',W15_PHASE=phase,
             REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
             REQUEST_METHOD='GET',REQUEST_URI='/'+script+'?'+query,QUERY_STRING=query)
    res=subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],input=b'',env=env,capture_output=True,timeout=100,check=True)
    h,_,body=res.stdout.partition(b'\r\n\r\n')
    print(v,phase or script,len(body),body.strip()[:128] if phase else re.findall(b'<title>(.*?)</title>',body)[:1],res.stderr[:90])
    assert not res.stderr and (b'Status:' not in h or b'Status: 200' in h),h[:55]
    assert not re.search(rb'PHP (Fatal|Warning|Deprecated|Notice)|Stack trace:',body)
    if phase: assert ('PASS '+phase+' 8.'+v[1]+'.').encode() in body
    return body
def fixture(phase): get('probe206.php',phase=phase)
def page(): return get('index.php','page=avfixture206')
def card(member): return get('data/snippet.php','snippet=member_tooltip&member_id='+str(member))
copy(core/'docs/extended/probes/avatars-206-installed.php',root/'probe206.php')
copy(core/'sources/hooks/systems/snippets/member_tooltip.php',root/'sources/hooks/systems/snippets/member_tooltip.php')
if not (d/'avatars.json').exists():
    copy(P('out'+v)/'show_group_avatars-10.x.tar',d/'show_group_avatars.tar')
    if not (root/'sources_custom/miniblocks/show_group_avatars.php').exists(): fixture('show_group_avatars')
    fixture('seed')
with tarfile.open(d/'show_group_avatars.tar') as archive:
    for item in archive:
        if item.name!='addon.inf':
            assert item.isfile() and (root/item.name).read_bytes()==archive.extractfile(item).read()
ids=json.loads((d/'avatars.json').read_text())[2][:2]
if len(sys.argv)==4:
    fixture('check')
    for phase in ('allow','deny','allow'):
        fixture(phase)
        if phase=='deny': fixture('denied')
        html=page()
        assert html.count(b'data-avatar-member="')==(0 if phase=='deny' else 2),'page visibility'
        for i,member in enumerate(ids):
            data=card(member)
            assert (not data.strip()) if phase=='deny' else ('Person20600'+str(i)).encode() in data
    print('PASS page and dispatcher',v)
else:
    assert sys.argv[4:]==['loopback']
    base=b'http://fresh.invalid'
    html=page().replace(base,b'')
    assert html.count(b'data-avatar-member="')==2
    assets={'/':(html,'text/html; charset=utf-8')}
    for path in (root/'themes/default/templates_cached/EN').iterdir():
        if path.suffix in ('.js','.css') and path.is_file() and not path.is_symlink():
            assets['/'+str(path.relative_to(root))]=(path.read_bytes().replace(base,b''),'application/javascript' if path.suffix=='.js' else 'text/css')
    # Some assets are lazily compiled on the first page view. Resolve only the
    # known theme dependencies and never pass browser input to the compiler.
    for kind,names,mime in [
        ('script',['menu_popup','ajax_people_lists','ajax','checking'],'application/javascript'),
        ('sheet',['menu__dropdown','personal_stats','search','newsletter','cns','screen_actions','font_sizer'],'text/css')
    ]:
        for name in names:
            path='data/'+kind+'.php'
            query=kind+'='+name+'&theme=default&keep_theme=default'
            if ('/'+path+'?'+query).encode() in html.replace(b'&amp;',b'&'):
                assets['/'+path+'?'+query]=(get(path,query).replace(base,b''),mime)
    pic='themes/default/images/cns_default_avatars/default.png'
    assets['/'+pic]=((root/pic).read_bytes(),'image/png')
    class Handler(BaseHTTPRequestHandler):
        def do_GET(self):
            u=urlsplit(self.path)
            if self.headers.get('Host') not in ('localhost:18884','127.0.0.1:18884'): return self.send_error(403)
            if u.path=='/data/snippet.php':
                q=parse_qs(u.query)
                if q.get('snippet')!=['member_tooltip'] or q.get('member_id') not in [[str(i)] for i in ids]: return self.send_error(404)
                data,mime=card(int(q['member_id'][0])).replace(base,b''),'text/plain'
                time.sleep(.35)
            elif self.path in assets: data,mime=assets[self.path]
            elif u.path in assets: data,mime=assets[u.path]
            else: return self.send_error(404)
            self.send_response(200)
            self.send_header('Content-Type',mime)
            self.send_header('Cache-Control','no-store')
            self.send_header('Content-Security-Policy',"default-src 'self' 'unsafe-inline' 'unsafe-eval' data:; connect-src 'self'; frame-ancestors 'none'; form-action 'none'")
            self.end_headers()
            self.wfile.write(data)
    with HTTPServer(('127.0.0.1',18884),Handler) as server:
        server.timeout=1
        print('Ready on localhost:18884')
        end=time.monotonic()+600
        while time.monotonic()<end and not P('stop206last').exists(): server.handle_request()
