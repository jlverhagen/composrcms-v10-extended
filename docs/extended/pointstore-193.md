# Pointstore to eCommerce delivery checks (#193)

December 18, 2026. The two callbacks still require Completed. They now recheck the member, canonical product code, availability and positive pricing inputs before fulfilment. A guest, missing username, disabled product, prior single-purchase sale or existing permission stops delivery. Normal repeatable custom purchases may use distinct transaction IDs.

## Delivery and recovery

The three-file addon uses the existing values_elective primary key. The permission hook loads the custom hook for the shared claim functions. The name is pstore_tx_ followed by the lowercase SHA-256 hex digest of the exact transaction ID. An insert-only pending claim records the product, member and worker token. Only its owner may deliver and mark completion. The same completed ID and identity return without a second sale, grant, notification or mail. Pending, mismatched and unconfirmed claims stop for reconciliation.

This is an at-most-once guard for new claims, including on non-transactional tables. Keep claim records with the site database. Before handling an interruption, compare the Core transaction, claim, sale or permission and delivery records. A pending claim may already have produced effects. Do not blindly clear it or resend. No historical backfill or automatic retry is performed. The callback receives no gateway namespace. Transaction IDs must be stable and unique across providers. The guard does not prevent two different IDs racing for a single-purchase item. Core records the transaction before callback dispatch and may separately reject the same ID and timestamp. No Core accounting or provider behavior changed.

## Private evidence

Tested [a866fbe2](https://github.com/jlverhagen/composrcms-v10-extended/commit/a866fbe21e44a341265edf72637ffcc1ef441e68) with PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. All six fetched files matched Git objects. Syntax passed and stderr was empty.

- [CLI probe](probes/pointstore-to-main-isolated.php) passed 747 checks in 124 cases per version. Pass the checkout root as its argument. Real Core handle_confirmed_transaction and product lookup ran with captured services. Cases include pending, cancellation, completion, replay, identity conflict, repeatable purchases, unavailable products, missing members, claim insert failure and interrupted finalization.
- [Race probe](probes/pointstore-193-race.php) used a dedicated socket-only MariaDB 10.5.29 instance. Two workers had to read an absent claim before either inserted. Both product types on both MyISAM and InnoDB across four runtimes yielded 16 pairs, 16 completed claims and exactly one captured fulfilment per pair. Only claim and synchronization SQL used MariaDB through a mysqli adapter. Transactions, sales, grants and messages stayed captured.
- To reproduce, use an isolated checkout with a private server as described in the probe. In fixture193 create waiting(k VARCHAR(80)) and claims(the_name VARCHAR(80) PRIMARY KEY, the_value LONGTEXT, date_and_time INT). Run two CLI processes per fresh ID with identical arguments (checkout root, socket user, CUSTOM_7 or PERMISSION_9, fresh ID). Expect one 0 and one 1 and successful exits. Stop the private server afterward.

No shared-site changes, real payments, mail, permission grants, scheduler actions or releases. Installed CMS database-driver and gateway tests, historical replay handling, cross-provider identity, different-ID concurrency, refunds, permission accounting, expiry and renewal, cache invalidation, pricing and download policy remain open. The signed catalogue still describes the previous published packages.

## Permission expiry and renewal follow-up, December 18, 2026

The eCommerce permission hook now follows Core's access boundary. A positive grant is renewable at or after active_until. Null and future deadlines block repurchase. A privilege denial is protected even when expired, until separately removed. No existing grants are bulk modified. The separate points-only checkout is unchanged.

A completed payment starts the new term at fulfilment time. Null and the legacy editor value 400000 mean unlimited for new grants and renewals. Zero, negative, malformed or unrepresentable durations are excluded. Missing grants use the normal insert. For an expired row the update matches the full permission key, the old deadline and, for privileges, the existing allow flag. Exactly one affected row is required. A lost update leaves the transaction pending for review, with no success mail. The permissions runtime cache is cleared after a successful write. Replaying a completed transaction does not extend access again.

### Private evidence

[Tested tree](https://github.com/jlverhagen/composrcms-v10-extended/commit/55102b5d31561bbcd9b78089d60ad406c63c632b) on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. All eleven checked files matched their Git objects. Syntax checks passed and stderr was empty.

- The [captured dispatch probe](probes/pointstore-to-main-isolated.php) passed 1,147 checks in 150 cases per PHP version. This includes exact boundary checks, a preserved denial, invalid terms, replay, cache clearing and changed rows.
- The [renewal SQL probe](probes/pointstore-193-renewal.php) passed 32 cases and 443 checks per engine and PHP version, 256 cases across MariaDB 10.5.29 MyISAM and InnoDB. Each of the four member permission tables covered fresh, expired, unlimited, legacy, extended, removed, active and permanent states. Extension and removal were deliberately interleaved before the update on the same connection. The probe uses Core SQL builders and MySQLi on temporary tables, with a fixture connection, product data and captured transaction and messaging services.
- Run from the private checkout described above with an empty fixture193 database. Pass the absolute checkout root, socket user and MyISAM or InnoDB to the renewal SQL probe. It requires the Core database, shared MySQL, MySQLi, permissions and eCommerce sources alongside the addon and probes.
- The original same-ID race probe passed again with one delivery per pair for all 16 pairs. This covers claim contention separately from the deterministic renewal interleavings. The private server was shut down.

Installed and signed-package verification, gateway behavior, concurrent different-ID purchases, permission sales accounting, persistent cache behavior, refunds and download authorization remain open under #193. No shared site, indexing, scheduler or release changes.
