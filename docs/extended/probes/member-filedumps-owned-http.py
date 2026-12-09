"""GET only actual generated links to the three owned synthetic static files."""
import hashlib,html.parser,json,pathlib,sys,urllib.error,urllib.parse,urllib.request
version=sys.argv[1];assert version in ['82','83','84','85']
private=pathlib.Path('/home/composr/w15-member-filedumps-live-20261209')
expected=json.loads((private/'fixture-files.json').read_text())
class Links(html.parser.HTMLParser):
    def __init__(self):super().__init__(convert_charrefs=True);self.urls=[]
    def handle_starttag(self,tag,attrs):
        if tag=='a':self.urls.append(dict(attrs)['href'])
parser=Links();parser.feed((private/('php'+version+'-strict.html')).read_text())
assert len(parser.urls)==3
results=[]
for url in parser.urls:
    parts=urllib.parse.urlsplit(url);path=urllib.parse.unquote(parts.path).lstrip('/')
    assert parts.scheme=='https' and parts.netloc=='composr.duckdns.org'
    assert path.startswith('uploads/filedump/w15_bankr_1205/') and path in expected
    row={'path':path,'url':url,'expected_bytes':expected[path]['bytes']}
    try:
        request=urllib.request.Request(url,headers={'User-Agent':'W15-owned-file-URL-audit'})
        with urllib.request.urlopen(request,timeout=20) as response:
            final=urllib.parse.urlsplit(response.url);assert final.scheme=='https' and final.netloc=='composr.duckdns.org'
            data=response.read();row.update(status=response.status,bytes=len(data),sha256=hashlib.sha256(data).hexdigest(),content_type=response.headers.get('Content-Type'))
            row['passed']=response.status==200 and len(data)==expected[path]['bytes'] and row['sha256']==expected[path]['sha256']
    except Exception as error:
        row.update(passed=False,error=type(error).__name__,message=str(error))
    results.append(row)
report={'runtime_window':version,'requests':results,'all_passed':all(x['passed'] for x in results),'scope':'Unauthenticated GETs of the three generated URLs, exact owned bytes/hashes. Static Apache responses, not PHP/FPM or normal Filedump application authorization/download-route acceptance. No cookies or credentials supplied.'}
(private/('http-php'+version+'.json')).write_text(json.dumps(report,indent=2))
print(json.dumps(report));sys.exit(0 if report['all_passed'] else 1)
