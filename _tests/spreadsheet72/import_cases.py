"""Private MyISAM fixture assertions. No standalone entry point or database connection."""
from pathlib import Path


def verify(fixture):
    if not __debug__ or not fixture.is_disposable():
        raise RuntimeError('Requires disposable offline import fixture and enabled assertions')
    version, root = fixture.version, Path(fixture.root)
    post, req, owner = fixture.post, fixture.req, fixture.owner
    write, rows, header = fixture.write, fixture.rows, fixture.header
    flags, reset, plan, sql = fixture.flags, fixture.reset, fixture.plan, fixture.sql

    def refused(r,error):
        assert r.get('error')==error,(r.get('error'),error)
    def journal():
        return sql('select step_no from cms_sheet72_import')
    def finish(k):
        for i in (2,4):
            assert post('apply',k,i)['step']==i+2
        assert flags()=='101' and journal()=='6'
        assert post('apply',k,0)['next']=='done' and flags()=='101'
    reset()
    assert req(cookie=owner)['member']==2
    refused(post(bad=True),'csrf')
    other=req('session.php',actor=3)
    assert req(cookie=other)['member']==3
    bad=[
        ([['ID','Username','Password'],rows[1]],'header'),
        (rows[:-1]+[['7203','Import72C','YES']],'row'),
        (rows[:-1]+[rows[1]],'row'),
        ([header,['2','Admin','1']],'target'),
        ([header,['7201','import72a','1']],'target'),
        ([header,['07201','Import72A','1']],'row'),
        ([header,['7201','Import72A','1','extra']],'shape'),
        ([header,['7201','Import72A','0']],'no-plan'),
        ([header,['7204','Import72C','1']],'target')]
    for data,error in bad:
        write(data)
        refused(post(),error)
        assert flags()=='010' and journal()==''
    print(version,'PASS late invalid, duplicates, header, IDs, no-op, identity, width, CSRF')
    reset()
    k=plan()
    refused(post('apply',k,0,c=other),'denied')
    refused(post('apply',k,0,bad=True),'csrf')
    refused(post('apply',k,2),'review')
    path=root/'input.xlsx'
    data=path.read_bytes()
    write([header,rows[1]])
    refused(post('apply',k,0),'stale')
    path.write_bytes(data)
    marker=root/'site/data_custom/sheet72-maintenance.tmp'
    assert not marker.exists()
    marker.write_text('migrating')
    try:refused(post('apply',k,0),'maintenance')
    finally:marker.unlink()
    sql('update cms_sheet72_import_grants set enabled=0 where actor=2')
    refused(post('apply',k,0),'denied')
    sql('update cms_sheet72_import_grants set enabled=1 where actor=2')
    sql('update cms_f_members set m_auto_mark_read=1 where id=7203')
    refused(post('apply',k,0),'conflict')
    assert flags()=='011' and journal()=='0'
    sql('update cms_f_members set m_auto_mark_read=0 where id=7203')
    sql("update cms_sheet72_import set body=concat(body,' ')")
    refused(post('apply',k,0),'journal')
    assert flags()=='010'
    reset()
    k=plan()
    sql("update cms_sheet72_import set step_no=2")
    refused(post('apply',k,2),'journal')
    print(version,'PASS ownership, stale source, step, maintenance, revoked, late conflict, journal')
    reset()
    k=plan()
    assert post('apply',k,0)['step']==2
    refused(post('apply',k,0),'review')
    sql('update cms_sheet72_import_grants set enabled=0 where actor=2')
    refused(post('apply',k,2),'denied')
    assert flags()=='110' and journal()=='2'
    sql('update cms_sheet72_import_grants set enabled=1 where actor=2')
    finish(k)
    print(version,'PASS clean resume, revoked partial and completed replay')
    reset()
    foreign=req(cookie=other)['token']
    refused(req(cookie=owner,fields=dict(action='preview',proof=foreign)),'csrf')
    k=plan()
    second=plan()
    assert k!=second
    assert post('apply',k,0)['step']==2
    refused(post('apply',second,0),'conflict')
    sql('update cms_f_members set m_auto_mark_read=0 where id=7201')
    refused(post('apply',k,2),'conflict')
    assert flags()=='010'
    reset()
    keys={plan() for _ in range(16)}
    assert len(keys)==16
    refused(post(),'capacity')
    assert flags()=='010'
    reset()
    path.write_bytes(b'x'*1048577)
    refused(post(),'input')
    assert flags()=='010' and journal()==''
    reset()
    k=plan()
    sql("update cms_f_members set m_is_perm_banned=1 where id=7203")
    try:refused(post('apply',k,0),'conflict')
    finally:sql("update cms_f_members set m_is_perm_banned=0 where id=7203")
    assert flags()=='010' and journal()=='0'
    print(version,'PASS foreign proof, overlapping plans, changed completed row, cap, size, banned')
