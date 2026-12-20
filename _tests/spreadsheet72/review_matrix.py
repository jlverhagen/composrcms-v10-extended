"""Regression checks for the private owner fixture. Never run against a retained queue."""
import re
from concurrent.futures import ThreadPoolExecutor
from threading import Barrier


def verify(version, req, session, sql, datadir):
    """Use owner_matrix's supervisor API with SHEET72_REVIEWER=2 and an empty queue."""
    if not __debug__ or '/owners.' not in datadir or not datadir.endswith('/db/'):
        raise RuntimeError('Expected an isolated owner fixture with assertions enabled')
    assert sql('select @@datadir') == datadir and sql('select @@skip_networking') == '1'
    assert sql("select c_value from cms_config where c_name='site_closed'") == '1'
    assert sql('select count(*) from cms_task_queue') == '0'
    jobs = 'cms_sheet72_pack_jobs'
    assert not sql(f"select id from {jobs} where job_state not in ('cancelled','expired','failed','denied','too_large')")
    assert not sql("select the_name from cms_values where the_name in ('sheet72_pack_bridge','sheet72_pack_migration')")
    owner, other = session(version, 2), session(version, 3)

    def page(cookie):
        body = req(version, cookie=cookie)[1]
        assert b'Queue XLSX' in body
        return body

    def field(body, name):
        return re.search(rb'name="' + name + rb'" value="([^"]+)"', body)[1].decode()

    def add(state):
        return int(sql(f"insert into {jobs}(owner_id,job_state,job_payload,expires_at) "
                       f"values(2,'{state}','',0);select last_insert_id()"))

    def tick():
        req(version, 'data/cron_bridge.php', 'limit_hook=sheet72_pack')

    def state(job):
        return sql(f'select job_state from {jobs} where id={job}')

    job = add('blocked_in')
    initial = page(owner)
    assert b'Retry export' in initial and b'Retry export' not in page(other)

    def retry(cookie, view, snapshot):
        data = dict(sheet_action='retry', job=job, snapshot=snapshot, confirm_review=1,
                    csrf_token=field(view, b'csrf_token'))
        return req(version, cookie=cookie, data=data)[1]

    old = field(initial, b'snapshot')
    retry(other, page(other), old)
    assert state(job) == 'blocked_in'
    sql(f"update {jobs} set job_state='blocked_all' where id={job}")
    retry(owner, initial, old)
    assert state(job) == 'blocked_all'
    current = page(owner)
    assert b'Export requeued' in retry(owner, current, field(current, b'snapshot'))
    assert state(job) == 'queued_all'
    tick()
    assert state(job) == 'ready'
    sql(f'update {jobs} set expires_at=1 where id={job}')
    tick()
    assert state(job) == 'expired'

    seeded = [add('queued_in') for _ in range(7)]
    barrier = Barrier(4)

    def queue(_):
        cookie = session(version, 2)
        data = dict(sheet_action='queue', csrf_token=field(page(cookie), b'csrf_token'), only_allowed=1)
        barrier.wait(timeout=20)
        body = req(version, cookie=cookie, data=data)[1]
        return b'Queued XLSX #' in body, b'limit of 8' in body

    with ThreadPoolExecutor(4) as pool:
        results = list(pool.map(queue, range(4)))
    assert results.count((True, False)) == 1 and results.count((False, True)) == 3
    outstanding = sql(f"select id from {jobs} where owner_id=2 and job_state='queued_in' order by id").splitlines()
    assert len(outstanding) == 8 and list(map(int, outstanding[:7])) == seeded
    for job in map(int, outstanding):
        sql(f"update {jobs} set job_state='cancelled' where owner_id=2 and id={job}")

    sql(f"insert into {jobs}(owner_id,job_state,job_payload,expires_at) "
        "select 2,'expired','',0 from seq_1_to_90")
    newest = sql(f'select id from {jobs} order by id desc limit 64')
    for _ in range(16):
        before = int(sql(f'select count(*) from {jobs}'))
        tick()
        after = int(sql(f'select count(*) from {jobs}'))
        assert before - after == min(16, before - 64)
        if before == after:
            break
    assert after == 64 and newest == sql(f'select id from {jobs} order by id desc')
