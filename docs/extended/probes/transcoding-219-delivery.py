"""Isolated installed-CMS tests. Never use this probe on a shared installation."""
import hashlib
import json
import os
from pathlib import Path
import subprocess
import sys

root = Path.cwd()
assert not sys.flags.optimize and os.geteuid() != 0
assert root.name.startswith('worker219.') and (root/'allow-private-matrix').is_file()
assert sys.argv[1] in ('82','83','84','85')
php = str(root/('php'+sys.argv[1]))
site = root/'site'
home = root/'spool'
tools = root/'core/docs/extended/tools'
cms = tools/'local-video-cms.php'
worker = tools/'local-video-worker.php'
library = site/'sources/local_video_jobs.php'
original = library.read_text()
assert original == (root/'core/sources/local_video_jobs.php').read_text()
cfg = json.loads((home/'worker.json').read_text())
assert cfg['database']=='private219' and cfg['site']==str(site) and cfg['socket']==str(root/'db.sock')
db = ['mariadb','--no-defaults','-unobody','-S',cfg['socket'],'-NBe']


def query(statement):
    return subprocess.check_output(db+[statement],text=True).strip()


assert query('SELECT @@datadir,@@skip_networking') == str(root/'db')+'/\t1'
db.insert(-1, 'private219')
assert query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=database() AND table_name IN ('cms_videos','cms_attachments','cms_values_elective','cms_video_transcoding') AND engine='MyISAM'") == '4'
assert query("SELECT c_value FROM cms_config WHERE c_name='site_closed'") == '1'
env = {'COMPOSR_219_HOME':str(home),'COMPOSR_219_SITE':str(site),'PATH':'/usr/bin:/bin'}
opts = [php,'-d','mysqli.default_socket='+cfg['socket'],'-d','sendmail_path=/bin/false',
        '-d','session.save_path='+str(root),'-d','memory_limit=256M','-d','display_errors=stderr']


def call(script,*args,body=b'',code=0):
    result = subprocess.run(opts+[str(script),*map(str,args)],input=body,capture_output=True,env=env,timeout=150)
    assert result.returncode == code, (args,result.returncode,result.stderr[:160],result.stdout[:100])
    if code == 1:
        assert result.stderr and not result.stdout
        return result.stderr.decode().strip()
    assert not result.stderr, result.stderr[:160]
    if not args or args[0]=='export' or code==86:
        return result.stdout
    return json.loads(result.stdout)


def seed():
    text = call(root/'core/docs/extended/probes/transcoding-219-submit.php').decode().strip().split()
    assert text[0]=='NATIVE'
    return [int(v) for v in text[1:]]


def sha(data):
    return hashlib.sha256(data).hexdigest()


def prepare(kind, identifier):
    where = f"t_table='{kind}' AND t_local_id={identifier}"
    key = query(f"SELECT t_id FROM cms_video_transcoding WHERE {where}")
    assert key.startswith('extended219_') and len(key)==44
    plan = call(cms,'submit',kind,identifier)
    assert key==plan['key'] and query(f"SELECT COUNT(*) FROM cms_video_transcoding WHERE {where}")=='1'
    source = site/query(f"SELECT t_url FROM cms_video_transcoding WHERE {where}")
    assert sha(source.read_bytes())==plan['source']
    assert call(worker,'prepare',key,kind,identifier,plan['source'])['phase']=='queued'
    ready = call(worker,'run',key)
    digest = ready['output']
    body = call(worker,'export',key,digest)
    assert sha(body.split(b'\n',1)[1])==digest
    assert 'not confirmed' in call(worker,'ack',key,digest,code=1)
    return key,digest,body,source,plan['source']


def interrupt(marker, key, digest, body):
    # Only the disposable CMS copy is instrumented. No switches in shipped code.
    assert original.count(marker)==1
    try:
        library.write_text(original.replace(marker,marker+'\n        exit(86);'))
        call(cms,'deliver',key,digest,body=body,code=86)
    finally:
        library.write_text(original)


markers = [
    None,
    "local_video_sync_dir(dirname($destination));\n        if ($current === $before) {",
    "local_video_check($count === 1, 'Conditional update refused');",
    "$state['bytes'] = $bytes;\n        $prior = local_video_record($key, $prior, $state);",
]
for pair in range(2):
    for index, identifier in enumerate(seed()):
        kind = ['attachments','videos'][index]
        marker = markers[2*pair+index]
        key,digest,body,source,initial = prepare(kind,identifier)
        field = 'url' if index else 'a_url'
        target = site / ('uploads/galleries' if index else 'uploads/attachments') / (key+('.mp4' if index else '.bin'))
        # Decache after a switch, including recovery from the post-SQL interruption.
        cache_names = ['side_galleries','main_gallery_embed','main_personal_galleries_list']
        for block in cache_names + ['control219']:
            query(f"SET sql_mode=''; INSERT INTO cms_cache (cached_for,identifier) VALUES ('{block}','{key[:32]}')")
        def cached():
            return query(f"SELECT cached_for FROM cms_cache WHERE identifier='{key[:32]}' ORDER BY cached_for").splitlines()
        guest = site / 'caches/guest_pages' / (key+'.htm')
        with guest.open('x') as f:
            f.write('old synthetic page')
        if marker is None:
            query(f"UPDATE cms_attachment_refs SET r_referer_type='null' WHERE a_id={identifier}")
            assert 'No saved attachment reference' in call(cms,'deliver',key,digest,body=body,code=1)
            assert not target.exists()
            query(f"UPDATE cms_attachment_refs SET r_referer_type='comcode_page' WHERE a_id={identifier}")
            assert 'mismatch' in call(cms,'deliver',key,digest,body=body[:-20],code=1)
            assert not target.exists() and guest.exists() and len(cached()) == 4
            body = call(worker,'export',key,digest)
            call(cms,'deliver',key,digest,body=body)
        else:
            interrupt(marker,key,digest,body)
        def current():
            return query(f"SELECT {field} FROM cms_{kind} WHERE id={identifier}")
        previous_inode = target.stat().st_ino if target.exists() else None
        assert call(cms,'resume',key,digest)['phase']=='delivered'
        assert not guest.exists()
        assert cached() == (['control219'] if index else sorted(cache_names + ['control219']))
        # Receipt replay must not purge subsequently regenerated content.
        with guest.open('x') as f:
            f.write('fresh synthetic page')
        assert site/current()==target and sha(target.read_bytes())==digest
        if previous_inode:
            assert target.stat().st_ino==previous_inode
        if index:
            assert query(f"SELECT video_width,video_height,notes FROM cms_videos WHERE id={identifier}")=='320\t240\tprivate'
        else:
            assert not (source.parent/(key+'.mp4')).exists()
            assert query(f"SELECT a_file_size,a_original_filename,a_description FROM cms_attachments WHERE id={identifier}")==str(target.stat().st_size)+'\tSynthetic sample.mp4\tkeep'
            assert query(f"SELECT COUNT(*) FROM cms_attachment_refs WHERE a_id={identifier}")=='1'
        assert sha(source.read_bytes())==initial
        assert call(worker,'ack',key,digest)['phase']=='acknowledged'
        assert call(cms,'resume',key,digest)['phase']=='delivered'
        assert call(worker,'ack',key,digest)['attempts']==1
        assert guest.read_text() == 'fresh synthetic page'
        assert call(cms,'submit',kind,identifier,code=1)=='Unsupported local source'

attachment,video = seed()
key,digest,body,source,initial = prepare('attachments',attachment)
query(f"UPDATE cms_attachments SET a_original_filename='Editor change.mov' WHERE id={attachment}")
assert 'conflict' in call(cms,'deliver',key,digest,body=body,code=1)
assert query(f"SELECT a_original_filename FROM cms_attachments WHERE id={attachment}")=='Editor change.mov'
assert not (source.parent/(key+'.bin')).exists() and sha(source.read_bytes())==initial

key,digest,body,source,initial = prepare('videos',video)
foreign = source.parent/(key+'.mp4')
with foreign.open('xb') as f:
    f.write(b'unrelated fixture')
assert 'occupied' in call(cms,'deliver',key,digest,body=body,code=1)
assert foreign.read_bytes()==b'unrelated fixture' and sha(source.read_bytes())==initial
assert site/query(f"SELECT url FROM cms_videos WHERE id={video}")==source
# Change the saved filename (case only) or put the job on hold between the final read and SQL update.
# Instrument only the private CMS copy. Keep the new editor value and original in place.
ids = seed()
for i, identifier in enumerate(ids):
    kind = ['attachments','videos'][i]
    key,digest,body,source,initial = prepare(kind,identifier)
    point = "$count = $db->query_update($kind, $changes, $before, $guard, 1, null, true);"
    assert original.count(point)==1
    change = ("$db->query_update('video_transcoding',array('t_error'=>'hold'),array('t_id'=>$key),'',1);"
              if i else "$db->query_update('attachments',array('a_original_filename'=>'synthetic sample.mov'),array('id'=>$id),'',1);")
    try:
        library.write_text(original.replace(point,change+"\n            "+point))
        assert call(cms,'deliver',key,digest,body=body,code=1)=='Conditional update refused'
    finally:
        library.write_text(original)
    assert sha(source.read_bytes())==initial and not (source.parent/(key+('.mp4' if i else '.bin'))).exists()
    if i:
        assert query(f"SELECT t_error FROM cms_video_transcoding WHERE t_id='{key}'")=='hold'
        assert site/query(f"SELECT url FROM cms_videos WHERE id={identifier}")==source
        assert 'Job changed' in call(cms,'resume',key,digest,code=1)
        query(f"UPDATE cms_video_transcoding SET t_error='' WHERE t_id='{key}'")
    else:
        assert query(f"SELECT a_original_filename FROM cms_attachments WHERE id={identifier}")=='synthetic sample.mov'
        assert site/query(f"SELECT a_url FROM cms_attachments WHERE id={identifier}")==source
        assert 'Media changed' in call(cms,'resume',key,digest,code=1)
        query(f"UPDATE cms_attachments SET a_original_filename='Synthetic sample.mov' WHERE id={identifier}")
    assert call(cms,'resume',key,digest)['phase']=='delivered'
    assert call(worker,'ack',key,digest)['phase']=='acknowledged'
# Remove the only saved reference after the last read. The SQL guard must still refuse publication.
attachment, _ = seed()
key,digest,body,source,initial = prepare('attachments',attachment)
late = "$db->query_update('attachment_refs',array('r_referer_id'=>''),array('a_id'=>$id),'',1);"
try:
    library.write_text(original.replace(point,late+"\n            "+point))
    assert call(cms,'deliver',key,digest,body=body,code=1)=='Conditional update refused'
finally:
    library.write_text(original)
assert not (source.parent/(key+'.bin')).exists() and sha(source.read_bytes())==initial
assert site/query(f"SELECT a_url FROM cms_attachments WHERE id={attachment}")==source
assert 'No saved attachment reference' in call(cms,'resume',key,digest,code=1)
query(f"UPDATE cms_attachment_refs SET r_referer_id='1' WHERE a_id={attachment}")
assert call(cms,'resume',key,digest)['phase']=='delivered'
assert call(worker,'ack',key,digest)['phase']=='acknowledged'
print('PASS',sys.argv[1],'native submission, transfer retry, 3 interruptions, replay, stale edit and file collision, 3 commit races, cache invalidation and receipt replay')
