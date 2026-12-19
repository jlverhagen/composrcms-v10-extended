# Core #63 - Offline conversion and translation locks

19 December 2026. Keep MyISAM as the fresh installer default. There is no automatic upgrade, live conversion or shared-site change. This is a CLI rehearsal for a single dedicated database on an isolated server. It does not load Composr, run scheduled jobs or touch the indexer.

## Recovery procedure

1. Stop every writer, including cron, API traffic and background workers. Explicitly close the site before the snapshot. Back up the database, files and configuration together. Restore the database twice under different schema names on a private, network-disabled MySQL or MariaDB instance. Preserve the first copy as the reference. For example, use `reference` and `reference_rehearsal`. Verify the backup independently. Never point the tool at the original site.
2. Use PHP 8.2+ CLI with PDO MySQL. Supply CMS63_USER and, if needed, CMS63_PASSWORD through the environment. Give read access to the reference, full metadata visibility and the required read, ALTER and values-table INSERT permissions on the target. Use the same local socket and server throughout. Check disk and quota headroom for rebuilds, temporary files, indexes and logs. A named lock excludes another migration worker on this target. It cannot exclude other applications. Keep the instance isolated until verification ends.
3. Create an empty private directory outside the site, accessible only to the operator. From the repository root, run the following example with the real socket, reference name, exact prefix and state directory. Planning reads both schemas and writes only an external plan. Review the table list and retain the printed digest separately.

```sh
tool=docs/extended/probes/innodb-offline.php
php "$tool" plan /absolute/db.sock reference cms_ /absolute/state 0
php "$tool" apply /absolute/db.sock reference cms_ /absolute/state 20 "$REVIEWED_DIGEST"
```

4. Repeat the same apply invocation after a batch or interruption. Recheck the offline state first. Every invocation compares source identity, ownership, definitions, indexes, next identity and primary-key-ordered row digests before ALTER. The only permitted engine transition is MyISAM to InnoDB. Existing InnoDB tables are retained. The policy row is checked separately. A pre-existing policy row on the reference, delayed inserts, triggers, unregistered tables, views, missing primary keys, foreign keys, partitioning or unsupported definitions require manual review.
5. Keep plan.json and progress.jsonl. Each DDL has a synced begin record and a verified record on success. An unmatched begin can mean that DDL committed. On restart, actual engines and matching fingerprints determine remaining work. Never delete the plan to work around a mismatch. Investigate warnings before retrying. Only after complete verification does the target receive innodb=1. A completed rerun rechecks the result. Do not let application traffic modify a partially converted target.
6. On mismatch, corruption, insufficient capacity or unexpected DDL, stop. Restore the tested snapshot into a clean destination, compare it with the retained reference and verify configuration, files and cache state before any cutover decision. Reversing ALTER statements cannot restore a snapshot. No production cutover is provided. Before any private application smoke test, isolate its filesystem and caches and keep outgoing services disabled.

## Private acceptance

MariaDB 10.5.29 and MySQL 8.4.13 each started with a stopped alpha.40-based installation, 207 MyISAM tables and one registered InnoDB probe. Both were restored into a separate target. Every run used local sockets with networking disabled. MySQL used relaxed commit flushing and no binary log. These results cover worker interruption, not power loss or engine crash recovery.

- Both targets rejected a wrong digest, reopened site, unregistered table, altered row and second worker. A held read lock forced a metadata lock timeout (1205). After release, the worker could restart.
- A forced worker exit after three verified conversions left four InnoDB tables including the original probe. Reconciliation found 204 pending. A 20-table batch left 184 and no policy row. Completion and a second full verification each reported 208 InnoDB tables. Both references retained their original engines and absent policy row.
- Two further restores per server matched all original fingerprints. A test-only exit immediately after ALTER and before the verified record left an unmatched begin. Unmodified apply found 206 pending, converted one more, left 205 and did not enable the policy.

## Locking

The former translation SQL omitted the lock mode. Both servers returned 1064 and the caller ignored failure. The allocator now uses a five-second named lock scoped to the database and prefixed table, with acquisition, MAX and release routed to the writer. Either failure or timeout aborts allocation. Portable translations use the same lock. Existing explicit IDs bypass allocation. The change avoids implicit transaction commits from LOCK TABLES.

Run `php docs/extended/probes/translation-locks-isolated.php` for deterministic writer routing, timeout, lookup failure and release checks. For installed regression, use one empty translation table per engine in a disposable schema. With multilingual content and multiple languages enabled, run four parallel CGI workers across MySQLi and PDO, PHP 8.2 through 8.5, EN/DE/FR/ES. Call _insert_lang eight times per request with independent text and no ID. Compare the increase in rows and distinct IDs and check IS_FREE_LOCK after completion.

The clean matrix produced 64 distinct new IDs per engine per server, 256 total. Eight blocked attempts timed out without inserts. After the holder disconnected all groups progressed. Both driver combinations on both databases rolled back a translation insert inside a caller transaction. The initial external runner omitted the root zone and emitted PHP 8.5 deprecations. Setting RELATIVE_PATH to the normal empty string as in index.php eliminated these in the repeat run.

The advisory lock coordinates participating writers on one database server. It does not serialize external SQL, independent primaries or transactions that hold uncommitted rows after the helper returns. Long transactions, replication, persistent-connection failure, portable imports, populated search behavior, real upgrade packages and additional server versions still require acceptance. Keep #63 open.
