"""Private install races. Requires two independent PHP pools and a clean fixture."""
from concurrent.futures import ThreadPoolExecutor
from threading import Barrier


def race(request, version, other, preferred, gate=None):
    """Return the sole winner. An optional gate pauses it inside install_addon."""
    if not __debug__ or version == other or preferred not in ('old', 'two'):
        raise ValueError('Expected two distinct pools and an explicit package')
    peer = 'two' if preferred == 'old' else 'old'
    with ThreadPoolExecutor(max_workers=2) as pool:
        if gate is None:
            start = Barrier(2, timeout=10)

            def submit(v, mode):
                start.wait()
                return request(v, mode, False)

            first = pool.submit(submit, version, preferred)
            second = pool.submit(submit, other, peer)
            results = (first.result(), second.result())
            assert results.count('ok') == 1, results
            assert results[1 - results.index('ok')] in ('busy', 'blocked'), results
            winner = (preferred, peer)[results.index('ok')]
        else:
            first = pool.submit(request, version, 'hold' + preferred)
            with gate():
                assert request(other, peer, False) == 'busy'
                assert request(other, preferred, False) == 'busy'
            assert first.result() == 'ok'
            winner = preferred
    loser = 'old' if winner == 'two' else 'two'
    assert request(other, loser, False) == 'blocked'
    assert request(other, 'legacyfiles' if loser == 'old' else 'files', False) == 'blocked'
    assert request(other, 'status') == ('1,0' if winner == 'old' else '0,1')
    return winner
