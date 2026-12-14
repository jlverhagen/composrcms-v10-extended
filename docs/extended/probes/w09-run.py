"""W09 private W03 installation and controlled fixture runner."""
import runpy, os, sys
from pathlib import Path
d, v, probes, core, work = Path(sys.argv[1]), sys.argv[2], Path(sys.argv[3]), Path(sys.argv[4]), Path(sys.argv[5])
root=d/'site'
assert d.name.startswith('fresh-roles-'+v+'-') and (d/'db.sock').is_socket()
from email import policy
from email.parser import BytesParser
guard=work/('guard-'+d.name+'.php')
guard.write_text((probes/'w03-fixture.php').read_text().replace("'/bin/false'","'/bin/sh '.$dir.'/capture'"))
sys.argv=[str(probes/'w03-roles.py'),str(d),v,str(probes/'w01-install.py'),str(core/'sources/permissions.php'),str(guard)]
env=runpy.run_path(sys.argv[0])
for name in ['sources/tickets.php','sources/addons2.php']:
    (root/name).write_bytes((core/name).read_bytes())
import hashlib
mail=root/'sources/mail.php'
assert mail.read_bytes()==(core/'sources/mail.php').read_bytes()
old=b"if ($GLOBALS['FORUM_DRIVER']->is_banned($GLOBALS['FORUM_DRIVER']->get_member_from_email_address($email))) {"
new=b"$recipient_id = $GLOBALS['FORUM_DRIVER']->get_member_from_email_address($email);\n                if (($recipient_id !== null) && $GLOBALS['FORUM_DRIVER']->is_banned($recipient_id)) {"
assert mail.read_bytes().count(old)==1
mail.write_bytes(mail.read_bytes().replace(old,new))
assert hashlib.sha256(mail.read_bytes()).hexdigest()=='89fd59b6dcd718a81e744f359249f9b2e154352ff25caeeeaf97d87335f726c1'
script=root/'check.php'
assert script.read_bytes()==guard.read_bytes()
script.rename(root/'completed-w03.php')
assert not script.exists()
script.write_bytes((work/'fixture.php').read_bytes())
os.chown(script,root.stat().st_uid,root.stat().st_gid)
def verify(path, direct):
    msg=BytesParser(policy=policy.default).parsebytes(path.read_bytes())
    assert msg['To'].addresses[0].addr_spec=='recipient@fresh.invalid'
    assert not msg['Cc'] and not msg['Bcc']
    assert ('W09 direct café' if direct else 'W09 queued') in str(msg['Subject']), 'subject'
    for kind in ('plain','html'):
        body=msg.get_body(preferencelist=(kind,))
        assert body is not None and ('W09Direct' if direct else 'W09Queued') in body.get_content(),kind
    files={x.get_filename():x.get_payload(decode=True) for x in msg.walk() if x.get_content_disposition()=='attachment'}
    assert files==({f:('W09 '+f+'\n').encode() for f in ('temp.txt','safe.txt','keep.txt')} if direct else {}),'files'
for phase in ('compose','banned','queue','fail','retry','idle','disabled'):
    (d/'phase').write_text(phase)
    os.chown(d/'phase',root.stat().st_uid,root.stat().st_gid)
    data=env['request']('mail-'+phase,'page=start&keep_has_cron=1',phase=phase)
    print(next(line for line in data.splitlines() if line.startswith('PASS ')),flush=True)
    path=d/(phase+'.eml')
    assert path.exists()==(phase in ('compose','fail','retry')),phase
    if path.exists():
        verify(path,phase=='compose')
assert (d/'attempts').read_text().splitlines()==['compose','fail','retry']
print('W09 PASS',v)
