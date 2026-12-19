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
