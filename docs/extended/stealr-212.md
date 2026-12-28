# Stealr weekly job - Core #212

## Automated gameplay candidate

Admin Zone > Setup > Configuration > Point store options > Stealr exposes **Points destination**. Existing selection settings are retained. The default is **Random eligible member**. The other choice is **Remove from circulation**. Only the latter deliberately deducts without a gift. If redistribution cannot find another eligible member in the sample, the deduction is skipped. Set either the amount or the member count to zero to pause.

The count must be a positive decimal integer at most 100 and the amount at most 2,147,483,647. Out-of-range, malformed and negative settings stop the run. The amount is capped by available points and checked against integer field limits. The hook excludes guests, unvalidated, permanently banned and super-administrator accounts and requires points privileges. Sources are deduplicated by member ID. The two ranking modes still sample top posters (1,000 for inactive, 100 for rich). Equal last-visit times no longer discard members. Random recipient searches examine up to 32 candidates per source.

### Execution and interruption

The scheduler reads the legacy weekly timestamp and a separate values row named `stealr_weekly_state` directly from the database. A unique insert or conditional update assigns a single owner. Successful rounds wait seven days from completion. No eligible transfer leaves the week available. A held round prevents new charges even after seven days. This works without transactions on MyISAM.

A `run`, `debit` or `credit` state can indicate work in progress or an interruption. The latter two store the owner, completed count, source ID, destination ID (zero for removal), and amount. A phase records intent and does not prove completion. Never clear the state on a timer. If a worker stopped, preserve the state and compare the points fields, charge log and gifts before any manual repair. An interruption can leave a debit without a matching gift.

### Administrator recovery and history in 10.01

The addon registry upgrade creates `stealr_history`. Its rows are retained on reinstall. The weekly job stays inactive if the table is missing or it cannot acquire a MySQL/MariaDB named lock. The scheduler and recovery action share this lock. Neither lock nor journal serializes unrelated writers to member points fields.

A super-administrator can use **Admin Zone > Tools > Stealr history and recovery**. This page lists 50 events at a time, including the UTC timestamp, abbreviated round ID, source and destination IDs, amount, action and administrator ID. History starts with the upgrade. Records include the original points counters for reconciliation and are not automatically purged. Restrict database and backup access accordingly.

1. Allow the active worker to finish. A five-minute minimum age and an exclusive lock protect the recovery action. Inspect the charge and gift logs and both members' points counters. A phase alone is insufficient evidence.
2. For a confirmed missing gift, select **Credit member** only after checking the displayed recipient and amount. This option requires matching debit and credit intents, a single corresponding charge, unchanged recipient gift counter, expected source spending and no gift to that recipient since the debit began. Unrelated same-second entries can suppress the option. The server rechecks eligibility and evidence on submit.
3. In ambiguous cases, including legacy holds without a journal or an interrupted repair, reconcile separately. After verification, choose **Close without moving any points**. This is an administrator attestation, not an automatic balance correction.
4. Confirm the action. The form requires CSRF protection and a current review for the same administrator. A repair writes its intent before invoking the gift service. Neither action repeats the debit. Successful recovery ends the round and starts a fresh seven-day interval. Review history after a lost response.

The only game notice is a best-effort **received points** notification after finalisation. It requires a saved nonzero setting, effective permission and access to the points zone and page. The recipient receives the amount without the other member's identity. Removal, ambiguous work and manual closure do not dispatch. No private topics, staff copies or automatic retries are generated. An attempt is not delivery confirmation. Historical messages are retained.

### Authenticated browser and selection review

A disposable PHP 8.5 MyISAM installation with synthetic accounts and a loopback-only web server passed the following checks. The administrator signed in, viewed the interrupted credit and saw no recovery form during the five-minute hold. After advancing the fixture timestamp, two tabs reviewed the same missing gift. One submission completed the gift, recorded the administrator ID and skipped the notice. The second stopped with a recovery warning. The database contained one three-point charge and one three-point gift. Both destination choices appeared in Point Store options. A signed-in ordinary participant was denied Admin Zone access. No external delivery was exercised.

The installed selection methods passed on PHP 8.2 through 8.5. The higher balance won rich mode and the older visit won inactive mode. Random selection returned the same two eligible accounts. Guest, two super-administrators and a missing ID were excluded. Repeating with a permanent ban, unvalidated account or pending email confirmation excluded that participant in each mode.

The ranked pools retain the existing posting limits. Within each pool, inactive mode orders by oldest visit, then highest available balance. Rich mode orders by highest available balance. Both break remaining ties by lowest member ID. Inactivity has no fixed day threshold. Random selection samples the requested count plus 32 before filtering. Group selection prefers a valid numeric ID, otherwise requires a unique exact name. Group restrictions apply to sources only. Recipients may be inactive and need no positive balance. There is no individual gameplay opt-in or additional protected-group list. Notification preferences govern notices only.

### Private recovery verification

PHP 8.2 through 8.5 passed 65 cases and 1,062 assertions per version against source and extracted payloads. Ten-file addon archives matched across versions. The historical Hub pin passed separately. On a synthetic stock MyISAM installation, the native CLI renderer and form handler accepted a confirmed credit after an injected gift failure on all four PHP versions. Early, non-admin, stale and replayed attempts were refused. Four simultaneous PHP 8.5 recovery workers produced one credit. A same-second ledger conflict required separate reconciliation. Closing it did not move additional points. Native soft upgrade and repeat upgrade preserved all 53 existing events. Web-only opt-in, opt-out, notice content and pagination were checked without external delivery. These earlier checks used a synthetic administrator context.

### Earlier private gameplay verification

Core 966570d7 and Hub 178e8d0f, PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. Each version passed 50 cases and 695 assertions on source and extracted package. All eight-file packages were byte-identical across PHP versions. The historical Hub pin passed separately.

- Six workers raced on first and subsequent claims for both MyISAM and experimental InnoDB across four PHP versions. Each of 16 races yielded one winner. These used a separate state table and captured effects.
- A disposable stock MyISAM schema and native CMS CLI bootstrap exercised four simultaneous hooks and a replay per destination per PHP version. Eight races yielded one charge each and only the four redistribution rounds issued gifts. The Point store category renderer showed both choices with the saved selection. Sixteen zero and negative amount checks made no ledger changes.
- PHP 8.5 also skipped a missing recipient. An injected gift insert failure after a three-point charge held the credit. Replays on all four PHP versions left the ledger unchanged. No live accounts, browser session, mail delivery, shared scheduler or shared installation participated.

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
