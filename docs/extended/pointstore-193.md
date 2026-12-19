# Pointstore to eCommerce delivery checks (#193)

December 18, 2026. The two callbacks still require Completed. They now recheck the member, canonical product code, availability and positive pricing inputs before fulfilment. A guest, missing username, disabled product, prior single-purchase sale or existing permission stops delivery. Normal repeatable custom purchases may use distinct transaction IDs.

## Delivery and recovery

The three-file addon uses the existing values_elective primary key. The permission hook loads the custom hook for the shared claim functions. The name is pstore_tx_ followed by the lowercase SHA-256 hex digest of the exact transaction ID. An insert-only pending claim records the product, member and worker token. Only its owner may deliver and mark completion. The same completed ID and identity return without a second sale, grant, notification or mail. Pending, mismatched and unconfirmed claims stop for reconciliation.

This is an at-most-once guard for new claims, including on non-transactional tables. Keep claim records with the site database. Before handling an interruption, compare the Core transaction, claim, sale or permission and delivery records. A pending claim may already have produced effects. Do not blindly clear it or resend. No historical backfill or automatic retry is performed. The callback receives no gateway namespace. Transaction IDs must be stable and unique across providers. The transaction guard alone covers one ID. The entitlement lock described below handles different IDs. Core records the transaction before callback dispatch and may separately reject the same ID and timestamp. No Core accounting or provider behavior changed.

## Private evidence

Tested [a866fbe2](https://github.com/jlverhagen/composrcms-v10-extended/commit/a866fbe21e44a341265edf72637ffcc1ef441e68) with PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. All six fetched files matched Git objects. Syntax passed and stderr was empty.

- [CLI probe](probes/pointstore-to-main-isolated.php) passed 747 checks in 124 cases per version. Pass the checkout root as its argument. Real Core handle_confirmed_transaction and product lookup ran with captured services. Cases include pending, cancellation, completion, replay, identity conflict, repeatable purchases, unavailable products, missing members, claim insert failure and interrupted finalization.
- [Race probe](probes/pointstore-193-race.php) used a dedicated socket-only MariaDB 10.5.29 instance. Two workers had to read an absent claim before either inserted. Both product types on both MyISAM and InnoDB across four runtimes yielded 16 pairs, 16 completed claims and exactly one captured fulfilment per pair. Only claim and synchronization SQL used MariaDB through a mysqli adapter. Transactions, sales, grants and messages stayed captured.
- To reproduce, use an isolated checkout with a private server as described in the probe. In fixture193 create waiting(k VARCHAR(80)) and claims(the_name VARCHAR(80) PRIMARY KEY, the_value LONGTEXT, date_and_time INT). Run two CLI processes per fresh ID with identical arguments (checkout root, socket user, CUSTOM_7 or PERMISSION_9, fresh ID). Expect one 0 and one 1 and successful exits. Stop the private server afterward.

No shared-site changes, real payments, mail, permission grants, scheduler actions or releases. At that checkpoint, installed CMS database-driver and gateway tests, historical replay handling, cross-provider identity, different-ID concurrency, refunds, permission accounting, expiry and renewal, cache invalidation, pricing and download policy remained open. The signed catalogue still describes the previous published packages.

## Permission expiry and renewal follow-up, December 18, 2026

The eCommerce permission hook now follows Core's access boundary. A positive grant is renewable at or after active_until. Null and future deadlines block repurchase. A privilege denial is protected even when expired, until separately removed. No existing grants are bulk modified. The separate points-only checkout is unchanged.

A completed payment starts the new term at fulfilment time. Null and the legacy editor value 400000 mean unlimited for new grants and renewals. Zero, negative, malformed or unrepresentable durations are excluded. Missing grants use the normal insert. For an expired row the update matches the full permission key, the old deadline and, for privileges, the existing allow flag. Exactly one affected row is required. A lost update leaves the transaction pending for review, with no success mail. The permissions runtime cache is cleared after a successful write. Replaying a completed transaction does not extend access again.

### Private evidence

[Tested tree](https://github.com/jlverhagen/composrcms-v10-extended/commit/55102b5d31561bbcd9b78089d60ad406c63c632b) on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. All eleven checked files matched their Git objects. Syntax checks passed and stderr was empty.

- The [captured dispatch probe](probes/pointstore-to-main-isolated.php) passed 1,147 checks in 150 cases per PHP version. This includes exact boundary checks, a preserved denial, invalid terms, replay, cache clearing and changed rows.
- The [renewal SQL probe](probes/pointstore-193-renewal.php) passed 32 cases and 443 checks per engine and PHP version, 256 cases across MariaDB 10.5.29 MyISAM and InnoDB. Each of the four member permission tables covered fresh, expired, unlimited, legacy, extended, removed, active and permanent states. Extension and removal were deliberately interleaved before the update on the same connection. The probe uses Core SQL builders and MySQLi on temporary tables, with a fixture connection, product data and captured transaction and messaging services.
- Run from the private checkout described above with an empty fixture193 database. Pass the absolute checkout root, socket user and MyISAM or InnoDB to the renewal SQL probe. It requires the Core database, shared MySQL, MySQLi, permissions and eCommerce sources alongside the addon and probes.
- The original same-ID race probe passed again with one delivery per pair for all 16 pairs. This covers claim contention separately from the deterministic renewal interleavings. The private server was shut down.

At the renewal checkpoint, installed and signed-package verification, gateway behavior, concurrent different-ID purchases, permission sales accounting, persistent cache behavior, refunds and download authorization remained open under #193. No shared site, indexing, scheduler or release changes.

## Permission sales and competing payments, December 18, 2026

Successful permission grants and renewals now write one native Point Store sales row before confirmation mail. The row contains the sale time, member ID, PURCHASE_PERMISSION_PRODUCT, translated title and decimal product ID in details2. There is no additional points charge, schema change or historical backfill. The existing custom sale uses the same checked insert helper. A missing positive sale ID stops delivery before messages. Core's payment transactions and the points-only checkout are unchanged.

The transaction claim remains the replay guard. A second insert-only lock in values_elective serializes the ownership check and writes across different transaction IDs. One-per-member custom items use the member and product. Repeatable custom products bypass this lock. Permission purchases use the member and target table to cover equivalent grants sold under different products or SQL collation aliases. The callback tests availability again while holding the lock. An unrelated purchase in the same scope can wait up to 20 sleeps of 10 milliseconds plus database time. Only the worker holding the matching token releases its lock, before notifications and mail.

### Operator recovery

A completed payment that finds an owned entitlement or cannot secure the lock stays pending in the addon ledger. Review both provider payments, Core transactions, claims, sales, grant deadlines and any messages before deciding on a refund or manual fulfilment. The callback cannot prevent a second gateway charge or issue refunds. A grant can exist before a failed sales insert, especially on MyISAM. Reconcile that grant and any missing sale before further action. Retrying a pending transaction cannot silently grant access after expiry.

A process killed inside the critical section can leave a pstore_lock_ record. It has the same pending token as the owner's pstore_tx_ claim. Never expire locks by age or delete transaction history to force a retry. Verify the worker has stopped and reconcile its effects before removing only the matching stale lock. All writers must share a consistent database view. Other checkout paths and direct administrative writes do not participate in this lock.

### Private evidence

[Tested tree](https://github.com/jlverhagen/composrcms-v10-extended/commit/5e8a9ac957d60073bd5be5eba26a332cab8fe426) on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 with MariaDB 10.5.29 on a private socket. All 12 files matched Git objects. PHP syntax passed and stderr stayed empty.

- [Captured dispatch](probes/pointstore-to-main-isolated.php) passed 1,350 checks in 152 cases per runtime including failed sale confirmation, retained claims, lock release, suppressed mail and replay.
- [SQL accounting](probes/pointstore-193-renewal.php) passed 523 checks in 32 cases per engine and runtime. All 256 cases across MyISAM and InnoDB checked sale counts, with row identity verified for successful purchases.
- [Different IDs](probes/pointstore-193-distinct.php) passed 56 pairs. The barrier let both workers pass initial eligibility before either could deliver. Fresh grants, renewals, two products for one grant and single-purchase custom items yielded one completed claim, one pending claim and one sale per pair. Repeatable items, independent grants and separate members each yielded two successful deliveries. Workers replayed both IDs. No lock remained in the test tables.
- [Same ID](probes/pointstore-193-race.php) passed all 16 pairs with one delivery each.

Run the distinct-ID probe with the same three arguments and isolated setup as the renewal probe. It starts two PHP processes per scenario and creates uniquely prefixed tables in fixture193 so both workers can share them. Product definitions, transaction capture, members and messages are synthetic. Claims, permissions and sales use the Core SQL builders and MySQLi driver. No real payments or shared-site changes. The private server was stopped after verification.

## Pricing, conversion and Downloads policy (2026-12-18)

Both Pointstore hooks divide positive whole points by the configured positive decimal points per currency unit. Round half up once to Core's two checkout decimals. One point at 200 per unit costs 0.01. At 201 it costs 0.00 and deliberately uses free checkout. Invalid rates, unsupported amounts and unknown store currencies do not produce offers. This policy uses two decimals for every Core currency.

The free wizard identifies the selected code even when titles coincide, generates a fresh transaction ID and rechecks the free price and currency. Fulfilment requires matching Core amount and currency details. Reconcile pending claims manually when details are missing or stale. Display conversion caches rates for one day and retains the original currency and amount if conversion fails or would erase a positive price. Settlement stays in the store currency.

Deploy matching Core and addon revisions. Core changes also affect other users of the purchase wizard, display conversion and Downloads. A custom product sends instructions and grants no file entitlement. Permission products use existing CMS access rules. Gateway and direct delivery check site, zone, page, category, download privilege, privacy and validation rules. Separate download point costs still apply. Core cannot retract delivered files or control independently public URLs.

### Private regression results

PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed the following checks using synthetic services and local files.

- [Checkout](probes/pointstore-to-main-isolated.php) passed 2,668 checks in 201 cases per runtime. Coverage included duplicate titles, repeated free checkout, changed prices, gross and currency mismatches, rate cache age and invalid conversion. A separate missing-price run returned the normal missing-product error without a PHP diagnostic.
- [Decimal oracle](probes/pointstore-193-decimals.py) matched Python Decimal ROUND_HALF_UP in 5,000 cases per runtime, 20,000 total.
- [Downloads](probes/pointstore-193-downloads.php) passed 887 checks in 32 cases per runtime plus separate closed-site checks for both paths. A current authorized member received local file bytes. Expired, revoked or unrelated grants and custom sales alone did not deliver the file. The probe models request caches and privacy decisions.
- Private MariaDB 10.5.29 with MyISAM and InnoDB passed 256 renewal/accounting cases and 56 different-ID pairs across the matrix. All 16 same-ID pairs delivered exactly once. The isolated server was shut down.

Run the PHP probes from the checkout root with the absolute checkout path as first argument. Also run checkout with missing-price as second argument and Downloads with gateway and direct separately as second arguments for the closed-site checks. Run the Python 3.11 oracle with the PHP executable path.

No live payments, external exchange requests, real mail or shared-site changes. Installed CMS and signed-package acceptance, persistent caches, provider identity and charge reconciliation, historical replay and refunds remain open under #193.

## Provider callbacks, replay and refunds (2026-12-18)

[Verified revision](https://github.com/jlverhagen/composrcms-v10-extended/commit/93c5db3272643ca751a18904f3591b03380df264). This supersedes the earlier description of Core recording all callbacks before checking claims. Deploy the matching Core and Pointstore addon together.

- New PayPal Pointstore buttons send the product code. The adapter checks the receiver, requires production verification even for administrators, leaves Pending pending and treats Created on web_accept as pending. The PayPal changes to verification, fractional tax handling and pending states also affect other PayPal products.
- For Pointstore, compare prior transaction ID, provider, member, product, amount and currency before inserting a completion. Preserve Pending and Completed separately on a same-second transition. An exact completed replay with a matching completed claim has no further effects. A prior completion without proof of delivery, conflicting history or an interrupted claim stops for reconciliation. Do not clear claims, replay historical orders or assume that a missing claim means delivery failed. No backfill or historical data migration.
- A verified PayPal full refund or reversal can expire a new finite permission grant. Its proof in values_elective binds the charge to the provider, member, product, permission target, expiry, price and currency. Require one matching completion, a completed claim and a single adjustment. Lock the member and table, compare the active deadline and full target again in the update, then clear the runtime permission cache. Preserve sales and charge history. This expires direct access only. Other independent permissions still apply.

### Reviewing adjustments

Use Admin Zone transaction logs with **pointstore_review=1** added to the logs URL. The pending reason shows **Pointstore review required** until a confirmed automatic expiry changes it to **Pointstore grant expired**. The review marker is written before attempting expiry. The filter is read-only. Adjustment rows have no manual purchase trigger.

Compare the provider record and linked original ID with the transaction, claim, sale, current grant and any later terms. Conflicting adjustment IDs use a separate review ID with the reported ID in the memo. Preserve the original records. Resolve access separately and document the decision in the operator's reconciliation records. A cancellation of a reversal never automatically restores a grant. Partial or multiple adjustments, historical or unlimited access, renewals, changed or missing grants, and custom products require review. Only notices identifiable by a Pointstore parent or explicit product code can enter this queue. Unidentified notices require provider-side reconciliation. No money is moved by this handler.

### Private evidence

- PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed syntax and 5,529 checks in 292 [isolated cases](probes/pointstore-to-main-isolated.php). The real PayPal parser used simulated postback responses and synthetic checkout data.
- [Refund SQL probe](probes/pointstore-193-refund.php) takes the same arguments and socket-only setup as the renewal probe. Across four PHP versions and MariaDB 10.5.29 MyISAM and InnoDB, all 192 cases passed. These use real transaction, sale, claim and permission writes. The matrix also passed 256 renewal cases and 56 distinct-ID pairs. Empty stderr and clean database shutdown.
- No live provider calls, shared changes, real refunds or indexing. Signed installed acceptance, persistent caches, Admin Zone filter UI and live provider interoperability remain open under #193. Other providers require separate verification before enabling automatic expiry.

## Installed filesystem cache and refund review (2026-12-18)

[Candidate](https://github.com/jlverhagen/composrcms-v10-extended/commit/3d49e7fc20f7da8bb0e07932f630f0782aad27a3) tested on two private source installations. The final clean run used all four candidate files verified against Git. Both private MariaDB instances were stopped. No shared database, provider request, mail delivery, NuSearch job, network listener or published package was involved.

The Admin Zone transaction log now links to **Pointstore refunds and reversals awaiting review**. **All transactions** returns to the unfiltered log, including from an empty result. Product and identifier filters retain their values. An identifier can be used across all products. Pagination resets on filter submission and uses a deterministic secondary ordering for equal dates and amounts. The screen remains read-only for adjustments.

PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 used separate CGI processes against one installation and a shared Core filesystem cache. A persistent marker was read back on each of 24 independent permission reads. All four checks (zone, page, category and privilege) denied access initially, allowed access after purchase, denied access immediately after a full refund, allowed renewed access after a partial refund and denied access again across a real clock deadline. The probe shortens only synthetic deadlines. No cache clear was needed for these transitions. Core's request-local permission caches and the filesystem backend passed without a cache code change.

All 24 Admin Zone CGI views passed with synthetic administrator sessions. The eight completed charges, four automatic expiries and four partial refunds yielded four review rows. Coverage included all transactions, review only, both sorted pages, combined product/member filters and no results. Review rows had no manual dispatch control. The global navigation still offers manual transactions.

### Reproduction

Run the [installed probe](probes/pointstore-193-installed.py) only on an unserved, disposable fixture. It writes a private PHP CGI runner outside the site. Use an owner-only temporary directory under /tmp with prefix cache193., an empty socket-only MariaDB data directory db, socket private.sock and database cms193. Install the Core tree into site with CNS, localhost, prefix c193_, English, administrator ID 2, ordinary test member 3 and Pointstore to Main present. Use the local socket for MySQLi and the current shell account. Move the installer out after setup. Enable the filesystem persistent cache in the private config. From the fixture root run Python 3.11 with the probe path and lifecycle. The probe uses Remi PHP CGI 82 through 85 and waits nine seconds for natural expiry. Use review alone to repeat just the log assertions on retained rows. Stop the private server after use.

This covers installed server-rendered responses and the filesystem backend. Browser interactions, other cache drivers, live provider interoperability and signed-package acceptance remain outside this run.
