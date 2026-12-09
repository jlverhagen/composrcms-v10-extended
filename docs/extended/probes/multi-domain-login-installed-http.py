"""Actual installed HTTPS endpoint, synthetic cookies, no browser credentials/cookie jar."""
import sys,time,urllib.request,urllib.parse,http.cookies,email.utils,struct,zlib,json,pathlib,hashlib
v=sys.argv[1];assert v in ['82','83','84','85']
p=pathlib.Path('/home/composr/w15-multi-domain-login-live-20261209');results=[]
for guest in [False,True]:
 for expiry in ['0','1']:
  token='W15-NOT-A-REAL-SESSION-1209-'+v+'-'+str(int(guest))+'-'+expiry
  query=urllib.parse.urlencode({'session_id':token,'session_expiry_time':expiry,'guest_session':str(int(guest))})
  url='https://composr.duckdns.org/data_custom/multi_domain_login.php?'+query;before=time.time()
  # Default opener has no cookie processor; request has no Cookie header.
  req=urllib.request.Request(url,headers={'User-Agent':'W15-owned-synthetic-cookie-acceptance'})
  assert not req.has_header('Cookie')
  with urllib.request.urlopen(req,timeout=30) as r:body=r.read();status=r.status;ctype=r.headers.get_content_type();raw=r.headers.get_all('Set-Cookie') or [];cache=r.headers.get('Cache-Control','')
  after=time.time();jar=http.cookies.SimpleCookie();[jar.load(x) for x in raw];matches=[x for x in jar.values() if x.value==token]
  ck={'http200':status==200,'png_type':ctype=='image/png','png_signature':body[:8]==b'\x89PNG\r\n\x1a\n'}
  data=b'';pos=8;ihdr=None
  while pos<len(body):
   size=struct.unpack('>I',body[pos:pos+4])[0];kind=body[pos+4:pos+8];chunk=body[pos+8:pos+8+size];crc=struct.unpack('>I',body[pos+8+size:pos+12+size])[0];assert zlib.crc32(kind+chunk)&0xffffffff==crc
   if kind==b'IHDR':ihdr=struct.unpack('>IIBBBBB',chunk)
   if kind==b'IDAT':data+=chunk
   pos+=size+12
  decoded=zlib.decompress(data);ck['one_pixel_RGBA']=ihdr[:4]==(1,1,8,6);ck['transparent']=len(decoded)==5 and decoded[-1]==0
  ck['one_synthetic_cookie']=len(matches)==1
  cookie=matches[0] if matches else None
  if guest:
   until=email.utils.parsedate_to_datetime(cookie['expires']).timestamp() if cookie and cookie['expires'] else 0;duration=int(3600*max(.017,float(expiry)));ck['expiry_semantics']=before+duration-2<=until<=after+duration+2
  else:ck['expiry_semantics']=bool(cookie) and cookie['expires']=='' and cookie['max-age']==''
  ck['cache_disabled']='no-cache' in cache
  name='endpoint-php'+v+'-'+str(int(guest))+'-'+expiry;(p/(name+'.png')).write_bytes(body)
  results.append({'guest':guest,'configured_expiry_hours':expiry,'checks':ck,'all_passed':all(ck.values()),'png_sha256':hashlib.sha256(body).hexdigest(),'cookie_path_observed':cookie['path'] if cookie else None,'cookie_domain_observed':cookie['domain'] if cookie else None,'credentials_sent':False,'browser_cookie_changed':False})
report={'runtime_window':v,'requests':results,'checks':sum(len(x['checks']) for x in results),'all_passed':all(x['all_passed'] for x in results),'scope':'Actual installed FPM endpoint with synthetic nonauthenticating strings; native Set-Cookie/PNG/cache headers. No browser cookie jar, Cookie request header or real session used. No cross-domain authentication/security acceptance.'}
(p/('http-php'+v+'.json')).write_text(json.dumps(report,indent=2));print(json.dumps({'runtime':v,'requests':len(results),'checks':report['checks'],'passed':report['all_passed']}));assert report['all_passed']
