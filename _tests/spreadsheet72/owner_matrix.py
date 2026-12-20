"""Private integration assertions for a dedicated synthetic Core installation only."""
import io
import re
import xml.etree.ElementTree as ET
import zipfile
from concurrent.futures import ThreadPoolExecutor
from threading import Barrier


def verify(version, req, session, sql, datadir):
    """Run against the disposable owner fixture described in README.md."""
    if not __debug__ or '/owners.' not in datadir or not datadir.endswith('/db/'):
        raise RuntimeError('Expected disposable owners fixture with assertions enabled')
    assert sql('select @@datadir') == datadir and sql('select @@skip_networking') == '1'
    assert sql("select c_value from cms_config where c_name='site_closed'") == '1'
    assert sql('select count(*) from cms_task_queue') == '0'
    assert sql('select count(*) from cms_sheet72_pack_grants where owner_id in (2,3) and enabled=1') == '2'
    assert sql("select count(*) from cms_trace72 where stage='lease'") != '0'
    jobs = 'cms_sheet72_pack_jobs'

    def page(cookie):
        body = req(version, cookie=cookie)[1]
        assert b'Queue XLSX' in body
        token = re.search(rb'name="csrf_token" value="([^"]+)"', body)
        return token[1].decode(), body

    def submit(cookie, filtered):
        token, _ = page(cookie)
        start.wait(timeout=15)
        data = dict(csrf_token=token, sheet_action='queue', only_allowed=int(filtered))
        body = req(version, cookie=cookie, data=data)[1]
        return int(re.search(rb'Queued XLSX #(\d+)', body)[1])

    def collect(cookie, job, expected):
        token, listing = page(cookie)
        assert (f'Download #{job}<'.encode() in listing) == bool(expected)
        assert (f'Job #{job} '.encode() in listing) == bool(expected)
        data = dict(csrf_token=token, sheet_action='collect', job=job)
        headers, body = req(version, cookie=cookie, data=data)
        if not expected:
            assert b'attachment' not in headers.lower() and b'Workbook unavailable' in body
            assert not body.startswith(b'PK')
            return
        assert b'attachment' in headers.lower()
        with zipfile.ZipFile(io.BytesIO(body)) as workbook:
            assert workbook.testzip() is None
            rows = ET.fromstring(workbook.read('xl/worksheets/sheet1.xml')).findall('.//{*}row')
            assert [int(row.find('.//{*}t').text) for row in rows[1:]] == expected

    def tick(query='limit_hook=sheet72_pack'):
        req(version, 'data/cron_bridge.php', query)

    def state(job):
        return sql(f'select job_state from {jobs} where id={job}')

    assert not sql(f"select id from {jobs} where job_state like 'queued%'")
    sql("delete from cms_values where the_name='sheet72_pack_last_owner'")
    first, second = session(version, 2), session(version, 3)
    backlog = [int(sql(f"insert into {jobs}(owner_id,job_state,job_payload,expires_at) "
                       "values(2,'queued_in','',0);select last_insert_id()")) for _ in range(4)]
    start = Barrier(2)
    with ThreadPoolExecutor(2) as pool:
        a = pool.submit(submit, first, True)
        b = pool.submit(submit, second, False)
        i, j = a.result(), b.result()
    assert i != j and state(i) == 'queued_in' and state(j) == 'queued_all'
    sql("""insert into cms_task_queue(t_title,t_hook,t_args,t_member_id,t_secure_ref,t_send_notification,t_locked)
           values('control','control72','a:0:{}',3,replace(uuid(),'-',''),0,0)""")
    # Use separate bounded calls. The external supervisor owns mixed-hook isolation.
    tick('limit_hook=tasks')
    tick()
    assert state(backlog[0]) == 'ready' and state(j) == 'queued_all'
    tick()
    assert state(j) == 'ready' and state(backlog[1]) == 'queued_in'
    collect(second, j, [2, 3])
    collect(first, j, None)
    for job in backlog[1:] + [i]:
        assert state(job) == 'queued_in'
        tick()
        assert state(job) == 'ready'
    collect(first, i, [2])
    collect(second, i, None)
    start = Barrier(1)
    revoked = submit(second, True)
    sql('update cms_sheet72_pack_grants set enabled=0 where owner_id=3')
    try:
        tick()
        assert state(revoked) == 'denied'
        assert sql(f'select length(job_payload) from {jobs} where id={revoked}') == '0'
        assert b'Queue XLSX' not in req(version, cookie=second)[1]
    finally:
        sql('update cms_sheet72_pack_grants set enabled=1 where owner_id=3')
    assert not sql('select id from cms_task_queue')
