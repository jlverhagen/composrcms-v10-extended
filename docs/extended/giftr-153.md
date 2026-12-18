# Giftr purchase checks (#153)

December 17, 2026. Core audit branch. The signed Hub addon still needs a future release.

## Behaviour

Admin add and edit accept decimal whole numbers from 0 through 2147483647. Validation precedes image handling. Existing negative-price records remain available for admin correction. The shop excludes these records and disabled gifts from categories, page counts and listings.

The recipient form displays the current name and price. Site bootstrap validates the native form token. The final handler requires POST and an active token filter, checks the recipient and reads the enabled offer again. A signed quote binds the sender, session, token, gift ID, name, price and sender revision. Price changes require a new form. Anonymous gifts and zero-point gifts remain available.

One values_elective row per participating sender holds a random revision. The initial claim uses its primary key and verifies ownership. Later claims conditionally replace exactly the quoted revision. A winning claim invalidates other open Giftr forms for that sender. Completion rotates the revision before notification dispatch. After an abrupt exit a fresh form can reclaim a busy revision after five minutes. Conditional release protects a replacement owner.

The gift insert precedes the debit, so a failed insert cannot charge the sender. The existing points API writes a forum field and a separate ledger. The MyISAM test tables and these operations provide no shared transaction. An interruption or driver failure during charging may leave an unpaid gift or a partial ledger. This claim only coordinates Giftr submissions. Other points consumers do not participate.

## Evidence

- Run `php docs/extended/probes/giftr-isolated.php .` from Core. PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed 246 checks across 60 cases, including invalid admin inputs, failed inserts, stale quotes, named and anonymous notifications through in-memory adapters and zero prices.
- On each PHP version a private W04 clone with four FPM workers and a socket-only MariaDB instance ran the native Point Store controller. The fixture supplied W03Member after bootstrap and used synthetic W01Admin as recipient. The shop omitted disabled and negative-price gifts. GET, missing token, disabled, negative, repriced and unaffordable submissions preserved balances, ledgers and gift rows.
- Two parallel submissions of one form yielded one named gift. Two independent forms submitted concurrently yielded one anonymous gift. Replays produced no additional gifts or charges. Points moved from 1540 to 1530 to 1520. A simulated active claim blocked the form. After simulated expiry one free gift and one zero-value ledger entry persisted, leaving 1520 points and no busy claim.
- All 42 payload files matched the staged copies. Final databases and workers stopped, with no warnings or errors in the checked worker logs. No external delivery, browser sign-in, shared data or scheduler changes were involved.

For reproduction only on the private W04 test environment, set W to its isolated workspace, C to Core and B to a new private directory. Place giftr-153.py there as test.py, with the 42 registry paths in files (one per line, preserving spaces) and the current payloads under overlay. Run giftr-153-run.sh with bash once for each of 82, 83, 84 and 85. Use fresh disposable copies for each run. The older alpha.109 direct-purchase fixture predates the signed quote and is historical evidence only.
