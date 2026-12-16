from pathlib import Path
import sys,re
w=Path(sys.argv[1])
batches=[('c',12,19),('profile',5,4),('d',13,19)]
if sys.argv[2:]==['safeprofile']:
    batches=[('safeprof4',13,3)]
elif sys.argv[2:]==['wizard']:
    batches=[('wiz2',13,2)]
elif sys.argv[2:]==['external']:
    batches=[('extdb5',8,8)]
elif sys.argv[2:]==['groups']:
    batches=[('groups',11,6)]
elif sys.argv[2:]==['shop']:
    batches=[('shop2',10,59),('products',7,3)]
elif sys.argv[2:]==['shout']:
    batches=[('chatc',9,7),('chatfix',9,7)]
elif sys.argv[2:]==['rewards']:
    batches=[('rewardd',9,22)]
elif sys.argv[2:]==['pages']:
    batches=[('pagesb',10,14)]
elif sys.argv[2:]==['news']:
    batches=[('newsd',10,234)]
elif sys.argv[2:]==['languages']:
    batches=[('langb',9,430),('langm',10,430),('langf',10,430)]
elif sys.argv[2:]==['mixed']:
    batches=[('mixed',13,32)]
elif sys.argv[2:]==['media']:
    batches=[('mediac',13,508),('mediad',15,508)]
elif sys.argv[2:]==['discovery']:
    batches=[('discoveryb',11,25)]
elif sys.argv[2:]==['maps']:
    batches=[('mapsb',8,19)]
elif sys.argv[2:]==["banner"]:
    batches=[("banner",8,26)]
elif sys.argv[2:]==['downloads']:
    batches=[('downloads',8,9)]
elif sys.argv[2:]==['quiz']:
    batches=[('quiz',8,16)]
elif sys.argv[2:]==['images']:
    batches=[('imagesb',9,40)]
elif sys.argv[2:]==['community']:
    batches=[('communityb',9,40)]
elif sys.argv[2:]==['calendar']:
    batches=[('calendarf',12,48)]
elif sys.argv[2:]==['devtools']:
    batches=[('devtools',37,501)]
elif sys.argv[2:]==['syncdav']:
    batches=[('syncdavc',14,191)]
elif sys.argv[2:]==['lastnine']:
    batches=[('lastnineb',18,1502)]
elif sys.argv[2:]==['numoves']:
    batches=[('numove3',11,9),('numoveviewer',8,9),('numovepublic',7,9)]
elif sys.argv[2:]==['nupublic']:
    batches=[('nupublic4',7,9),('nuregress4',8,9)]
elif sys.argv[2:]==['nuviews']:
    batches=[('nuview4',8,9)]
elif sys.argv[2:]==['nuhooks']:
    batches=[('nuhook7',5,9)]
elif sys.argv[2:]==['nusearch']:
    batches=[('nuvtwo',4,9)]
elif sys.argv[2:]==['reports']:
    batches=[('reports',13,11)]
elif sys.argv[2:]==['related']:
    batches=[('rel5',52,3)]
elif sys.argv[2:]==['seeds']:
    batches=[('seedsc',7,133)]
elif sys.argv[2:]==['admin']:
    batches=[('admind',12,95)]
elif sys.argv[2:]==['world']:
    batches=[('worldb',9,124)]
elif sys.argv[2:]==['classified']:
    batches=[('classified',8,19)]
else:
    assert len(sys.argv)==2
for suffix,requests,count in batches:
    for v in ('82','83','84','85'):
        n='points31-'+v+'-'+suffix
        d=w/'copies'/n
        r=w/n
        log=(w/('points109-'+suffix)/(n+'.log')).read_text()
        assert log.endswith('verified '+str(count)+'\n') and 'Traceback' not in log
        assert not list(d.glob('*.sock')) and not (d/'db.pid').exists()
        assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
        assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
        assert not list(d.glob('php*.log'))
        assert len(list(r.glob('*.out')))==len(list(r.glob('*.err')))==requests
        assert not any(f.stat().st_size for f in r.glob('*.err'))
        for f in list(r.glob('*.out'))+list(r.glob('run8?'))+list(d.glob('*.log')):
            assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace:|ERROR:|WARNING:',f.read_bytes()),f.name
        redirects=2 if suffix in ('mediad','banner') else int(suffix=='extdb5')
        other=4 if suffix=='syncdavc' else int(suffix=='lastnineb')
        if suffix=='lastnineb':
            assert re.findall(r'^(\w+) 206 \d+$',log,re.M)==['partial']
            for name,value in [('full',b'private fixture data'),('partial',b'vate f')]:
                assert (r/(name+'.out')).read_bytes().split(b'\r\n\r\n',1)[1]==value
            for phase in ('guest','setup','providers','display','repeat','points','finish'):
                body=(r/(phase+'.out')).read_text()
                assert 'FAIL ' not in body and 'PASS '+phase+' 8.'+v[1]+'.' in body
        assert len(re.findall(r'^\w+ 200 \d+$',log,re.M))==requests-redirects-other
        if suffix=='syncdavc':
            from xml.etree import ElementTree as ET
            assert sorted(re.findall(r'^(\w+) 401 \d+$',log,re.M))==['absent','present']
            assert sorted(re.findall(r'^(\w+) 207 \d+$',log,re.M))==['prop0','prop1']
            for phase,checks in [('age',27),('twitter',8),('csv',15)]:
                body=(r/(phase+'.out')).read_bytes().split(b'\r\n\r\n',1)[1]
                assert body.count(b'PASS ')==checks+1 and b'FAIL ' not in body
            def paths(version):
                data=(w/('points31-'+version+'-syncdavc')/'prop1.out').read_bytes()
                return sorted(node.text for node in ET.fromstring(data.split(b'\r\n\r\n',1)[1]).findall('{DAV:}response/{DAV:}href'))
            assert 'collections 9\n' in log and paths(v)==paths('82')
        if suffix=='banner':
            assert sorted(re.findall(r"^(\w+) 302 0$",log,re.M))==["click","repeat"]
            for phase,delta in [('view',0),('first',1),('final',2)]:
                assert f"delta {delta} gifts {delta}\nPASS {phase} " in (r/(phase+'.out')).read_text().replace('\n\nPASS','\nPASS')
        elif suffix=='mediad':
            assert sorted(re.findall(r"^(\w+) 301 0$",log,re.M))==["audioredirect","videoredirect"]
        if suffix=='devtools':
            assert 'theme files 2741' in log
            assert (d/f'css-{v}.json').read_bytes()==(w/'copies/points31-82-devtools/css-82.json').read_bytes()
            for case,total in [('simulated_wildcard_match',16),('xhtml_substr',28),('comcode_to_text',1),('temporal_format_compatibility',819867)]:
                assert f'PASS {case} [{total},0,0]' in (r/(case+'.out')).read_text()
            for mode in ('assigned','section','test','both'):
                assert 'PASS stats ' in (r/(mode+'_stats.out')).read_text()
            for f in r.glob('*.out'):
                assert b'FAIL ' not in f.read_bytes()
        if suffix=='numove3':
            changes=('revoke','restore','move','tick','grant','refresh')
            for phase in ('nusearch','original','full','create','edit')+changes:
                body=(r/(phase+'.out')).read_text()
                assert 'PASS '+phase+' 8.'+v[1]+'.' in body and 'FAIL ' not in body
                if phase in changes:
                    assert 'checks 16' in body
        if suffix in ('nupublic4','numovepublic'):
            for phase in ('nusearch','original','full','create','edit','remove','empty'):
                body=(r/(phase+'.out')).read_text()
                assert 'PASS '+phase+' 8.'+v[1]+'.' in body and 'FAIL ' not in body
                if phase in ('create','edit','remove'):
                    assert body.count('indexed ')==3
        if suffix in ('nuview4','nuregress4','numoveviewer'):
            for phase in ('nusearch','original','full','view','edit','remove','batch','resume'):
                body=(r/(phase+'.out')).read_text()
                assert 'PASS '+phase+' 8.'+v[1]+'.' in body and 'FAIL ' not in body
                if phase in ('view','edit','remove'):
                    assert 'indexed='+('0' if phase=='remove' else '58')+' viewer checks 8' in body
        if suffix=='nuhook7':
            for phase in ('nusearch','original','full','incremental','limited'):
                body=(r/(phase+'.out')).read_text()
                assert 'PASS '+phase+' 8.'+v[1]+'.' in body and 'FAIL ' not in body
                if phase in ('full','incremental','limited'):
                    assert 'f_p=30/array f_pt=58/NULL ce=2/boolean cpages=2/array stats=50' in body
        if suffix=='nuvtwo':
            for phase,values in [('original','10730490 10730490'),('corrected','7358204 14756845'),('repeat','7358204 14756845')]:
                body=(r/(phase+'.out')).read_text()
                assert 'hashes '+values in body and 'PASS '+phase+' 8.'+v[1]+'.' in body and 'FAIL ' not in body
        if suffix=='extdb5':
            import hashlib
            zone=d/'site/sources/hooks/systems/sitemap/zone.php'
            assert hashlib.sha256(zone.read_bytes()).hexdigest()=='15d30bdc71e84c0b5b4503d1d2e6a0dc81a57d5df7c028e9f44f77d8810d448b'
            assert re.findall(r'^(\w+) 302 \d+$',log,re.M)==['submit']
            assert 'Location: http://fresh.invalid/index.php' in (r/'submit.out').read_text()
            home=(r/'home.out').read_text()
            assert 'W15Sample' in home and 'Log out' in home
            for phase in ('external_db_login','before','first','again','fresh'):
                assert 'PASS '+phase+' 8.'+v[1]+'.' in (r/(phase+'.out')).read_text()
        if suffix=='wiz2':
            import hashlib
            source=w/('points31-'+v+'-safeprof4')
            body=(source/'cold.out').read_bytes().split(b'\r\n\r\n',1)[1]
            assert (d/'profile.tar').read_bytes()==body
            assert hashlib.sha256(body).hexdigest()==(w/'points109-wiz2'/('sha'+v)).read_text().strip()
            assert 'PASS import 8.'+v[1]+'.' in (r/'imported.out').read_text()
            for step in range(1,11):
                assert 'step'+str(step+1) in (r/f'step{step}.out').read_text()
            assert 'Congratulations, the Setup Wizard has now completed!' in (r/'step11.out').read_text()
            assert 'PASS verify 8.'+v[1]+'.' in (r/'verify.out').read_text()
        if suffix=='safeprof4':
            select=(r/'layout.out').read_text().split('name="block_SITE_main_news">',1)[1].split('</select>',1)[0]
            assert '<option selected="selected" value="YES">' in select
            assert 'PASS inspect 8.'+v[1]+'.' in (r/'inspect.out').read_text()
            for label in ('cold','warm','limited'):
                archive=(r/(label+'.out')).read_bytes().split(b'\r\n\r\n',1)[1]
                assert b'W15CANARY' not in archive and b'mycustomprofile.php' in archive
        if suffix=='reports':
            for i in range(3):
                assert f'reports {i+1}\nPASS report ' in (r/f'report{i}.out').read_text()
            assert 'reports 3\nPASS verify ' in (r/'verify.out').read_text()
            for phase in ('files','repeat'):
                body=(r/(phase+'.out')).read_text()
                assert body.count('Already downloaded URL ')==4 and body.count('Done ')==4
        if suffix=='rel5':
            for label in ['related_members','setup']+['step'+str(i) for i in range(45)]:
                body=(r/(label+'.out')).read_text()
                assert 'PASS ' in body and 'FAIL ' not in body and '8.'+v[1]+'.' in body
            for i in (0,1,6,9,19):
                body=(r/('ajax'+str(i)+'.out')).read_text().split('\n\n',1)[1]
                assert ('SeedBravo' in body)==(i in (0,1,9)) and 'SeedCharlie' not in body
        if suffix=='seedsc':
            for phase in ('cold','warm'):
                assert 'images 15 seeds 40 peer 1 other 0' in (r/(phase+'.out')).read_text()
        if suffix=='imagesb':
            import json
            files=json.loads((d/'images.json').read_text())
            assert set(files)=={'png','jpg'}
            print(n,'sources changed',[k for k,x in files.items() if x['hash']!=x['saved']])
        print(n,requests,'clean')
