# Stealr weekly job - Core #212

## Baseline on 2026-12-27

Core b87ea5de2a37b4e4cf00d9481c8827321b1a4cd0 and Hub b7f679b983756e24ee1405d914e15c8a91f6b48a passed the historical Stealr package audit on PHP 8.2 through 8.5 (133 cases and 885 assertions per version). The historical assertions include unsafe behavior. Passing those assertions establishes compatibility only.

The weekly hook records last_thieving_time before reading the options. It ranks top posters in two modes, loses candidates with equal last-visit timestamps, and falls back to one member and ten points when the corresponding strings are zero. The debit precedes the recipient check. The private topic and notifications follow the credit with no separate record of completion.

### Private failure observations

The existing isolated probe supplied synthetic members, clock, database and service callbacks. The fixture retained the last timestamp between two calls. Each exception was injected immediately before the named service recorded its effect. The four PHP versions produced identical counts after both calls.

| Scenario | Timestamp writes | Charges | Gifts | Topics | Posts | Notifications |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Gift service interrupted | 1 | 1 | 0 | 0 | 0 | 0 |
| Topic creation interrupted | 1 | 1 | 1 | 0 | 0 | 0 |
| Post creation interrupted | 1 | 1 | 1 | 1 | 0 | 0 |
| First notification interrupted | 1 | 1 | 1 | 1 | 1 | 0 |
| No recipient | 1 | 1 | 0 | 0 | 0 | 0 |
| Source balance of -4 | 1 | 1 | 1 | 1 | 1 | 2 |
| Both invocations read the same old timestamp | 2 | 2 | 2 | 2 | 2 | 4 |

A negative balance reached the charge callback as -4. The stale-read case models an interleaving by resetting the fixture timestamp before the second call. It does not exercise actual concurrent database connections. These are callback counts. No real balances, members, private topics or delivery services were used.

### Reproduce the baseline

Use an isolated checkout of the stated Core commit. From its parent directory, with the checkout named `core`, run the following in a new disposable directory containing only that checkout. The generator instruments only the fixture services. It leaves the checkout unchanged. PHP executables are named php82 through php85 on the test host.

```sh
set -eu
test ! -e interrupt.php
python3.11 - <<'PY'
from pathlib import Path
s=Path('core/docs/extended/probes/stealr-isolated.php').read_text().split("tc('registry/")[0]
s=s.replace("function set_value($n,$v){","function set_value($n,$v){$GLOBALS['last']=$v;")
for f in ['system_gift_transfer','cns_make_topic','cns_make_post','send_pt_notification']:
 s=s.replace('function '+f+'(...$a){','function '+f+'(...$a){if ($GLOBALS["stop"]==="'+f+'") throw new \\RuntimeException("stop");')
Path('interrupt.php').write_text(s+"""
foreach (['system_gift_transfer','cns_make_topic','cns_make_post','send_pt_notification','absent','negative','overlap'] as $stop) {
 reset_fixture();
 if ($stop==='absent') $GLOBALS['FORUM_DB']->recipient=null;
 if ($stop==='negative') $GLOBALS['balances'][11]=-4;
 try {(new Hook_cron_stealr())->run();} catch (\\RuntimeException $e) {if ($e->getMessage()!=='stop') throw $e;}
 if ($stop==='overlap') $GLOBALS['last']=null; // model two readers of the same stale value
 (new Hook_cron_stealr())->run();
 echo $stop,' ',json_encode(array_map('count',array_intersect_key($GLOBALS['effects'],array_flip(['values','charges','gifts','topics','posts','notifications'])))),' amount=',($GLOBALS['effects']['charges'][0][1]??'none'),PHP_EOL;
}
""")
PY
for v in 82 83 84 85; do
    php$v -d disable_functions=mail interrupt.php "$PWD/core"
done
```

## Acceptance boundaries

Preserve existing settings, weekly history, ledger entries, topics and administrator access. Keep the historical Hub probe paired with its source pin when changing the behavior. Verify replacement behavior separately, including repeated runs and missing or invalid inputs. Any future transfer path needs explicit eligibility and consent rules, bounded positive amounts, stable distinct member IDs, recovery for each partial state on MyISAM, and independent notification authorization. No automatic redistribution is approved by this baseline.
