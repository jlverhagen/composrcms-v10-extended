# Core #63 - Offline conversion and translation locks

19 December 2026. Keep MyISAM as the fresh installer default. There is no automatic upgrade, live conversion or shared-site change. This is a CLI rehearsal for a single dedicated database on an isolated server. It does not load Composr, run scheduled jobs or touch the indexer.

## Reviewed tables outside the registry

The default remains refusal. Compare physical tables against the prefixed db_meta registry plus db_meta and db_meta_indices. Investigate each extra table in the installed source or fixture records. Never grant an exception by prefix. If ownership is uncertain, stop. If a table should be registered, resolve that separately before preparing a new restore.

For reviewed tables that must remain unchanged, put preserve.tsv in the private state directory before planning. Use one exact physical table name, a literal tab and one owner identifier per line. Names allow ASCII letters, digits and underscores up to 64 characters. Owners also allow hyphens up to 80 characters. No header, comments, blank lines, duplicates or wildcards. The owner label records the operator's review. It cannot establish ownership automatically.

Both restores must match the list exactly. No missing registered table or registered exclusion is allowed. The plan binds the sorted mapping and original engines to its digest. An empty list file is invalid. Omit the file for a fully registered database. Preserved tables still undergo primary key, definition and ordered data checks, including on resume. Only registered MyISAM tables enter the ALTER queue. All registered tables must finish on InnoDB, and preserved engines must match the reference before policy activation. Mixed engines do not confer transactional guarantees on preserved MyISAM data.

Run `bash docs/extended/probes/innodb-preserve-test.sh /absolute/private/socket` only on a disposable, network-disabled MariaDB server with local root socket authentication and PHP 8.2+ CLI. It leaves two synthetic schemas and a private journal. It tests refused exclusions, duplicate entries, changed ownership, engine and row drift, partial batches and repeat activation.

### Alpha.40 restore evidence

A private MariaDB 10.5.29 server with networking and events disabled received two restores of one closed-site database snapshot. The following is an inventory for this snapshot only. Review every installation separately.

| Evidence | Tables preserved | Engine |
| --- | --- | --- |
| Trickstr Program E creation SQL in sources_custom/hooks/modules/chat_bots/trickstr.php | bot, bots, conversationlog, dstore, gmcache, gossip, patterns, templates, thatindex, thatstack | MyISAM |
| Sales Portal installer in sources_custom/sales_portal/install.php | cms_sales_portal_orders, cms_sales_portal_order_items | InnoDB |
| W15 Remote Content Grabber installed test record from 2026-12-13 | cms_w15_rg_1213 (424 rows) | MyISAM |

The PHP 8.2 plan found 235 registered MyISAM tables and 13 exceptions. Missing, incomplete, duplicate and overbroad rules were refused. Changing an owner invalidated the plan before journal creation. PHP 8.3 converted 24 and left 211 pending with no policy row. PHP 8.4 completed verification and enabled the target policy. PHP 8.5 reverified without further DDL. There were exactly 235 begin and 235 verified records, all for registered tables.

The reference retained 246 MyISAM and two InnoDB tables. The target had 11 MyISAM and 237 InnoDB tables. Both had 141 FULLTEXT indexes. Ordered dumps of all 13 preserved tables produced the same SHA-256 digest. A bot and bots join with the site closure setting returned 26 rows on each copy. The Sales Portal order/item join had no matching rows, so populated orders remain untested. These database checks do not exercise the installed addon UI, a package upgrade, a production cutover or a MySQL restore of this snapshot. No shared tables were converted.

## MySQL 8.4 restore and addon checks

Run the [read-only News join check](probes/innodb-news-collation.sql) on both restores with the application's connection settings before interpreting search results. Adapt the prefix and use only on installations with the relevant tables. An engine conversion does not resolve a mismatch between the character collation of a text ID and that of a numeric ID cast to text.

On the alpha.40 snapshot, MySQL 8.4.13 with SET NAMES utf8mb4 produced error 1267 on the original MyISAM control, the converted target and the post-upgrade clone. The ID columns use utf8mb4_general_ci and the cast used utf8mb4_0900_ai_ci. Setting the private connection to utf8mb4_general_ci yielded 40 joined rows on all three. Verify the actual columns first. For this snapshot the existing private _config.php setting was `$SITE_INFO['database_collation'] = 'utf8mb4_general_ci';`. Do not apply this value universally. Check guest results with both drivers. This is a connection workaround, not a schema rewrite.

* Reused the closed-site MariaDB snapshot, stripping only its client sandbox directive before import to two empty MySQL schemas. The dedicated container had networking, MySQL X, scheduled events and binary logging disabled with relaxed commit flushing. No durability or replication claims.
* PHP 8.2 planned 235 conversions. PHP 8.3 stopped after 24 with no policy row. PHP 8.4 completed and PHP 8.5 rechecked with zero pending. Both restores had 248 tables and 141 FULLTEXT indexes. The target had 237 InnoDB and 11 MyISAM tables. Independent ordered logical dumps of the 13 preserved tables matched.
* Cloned the verified target into a separate schema for writes. Used unserved PHP CGI copies with isolated networking, disabled mail and no NuSearch. A synthetic test-only Sales Portal order joined to two item rows and a member. The subtotal was 20 and the total 21 including tax. Rollback left no test rows. No checkout or payment was attempted.
* Trickstr's installed handle_commands hook returned nonempty replies to two messages per PHP version from 8.2 through 8.5 on MySQLi. Repeated after upgrades on 8.5. Conversation rows rose from 12 to 22. Program E calls MySQLi directly. No PDO chatbot claim.
* Reconstructed the [earlier module schemas](innodb-63-fulltext.md) on the write clone for each driver and PHP version. News 7 to 8, Galleries 9 to 10 and Catalogues 7 to 8 each returned 1 followed by 0 on immediate retry for all eight combinations. The five News projections matched bytewise after each pass, with 141 FULLTEXT indexes. The rebuilt projection used MySQL's utf8mb4_0900_ai_ci default. Raw cross-schema text comparisons can fail, so compare bytes on matched keys.
* With the connection override, eight title-derived guest News queries per combination completed without new application log entries. Four per combination returned their source article. This checks query execution and consistency only. It does not establish complete recall or ranking. Full historical package upgrades and production cutover remain outside this rehearsal.

## Automatic collation checks and historical upgrade rehearsal

The offline planner now sets the same initial utf8mb4 defaults as the CMS before switching result delivery to binary for byte comparisons. It checks the installed privacy and SEO ID columns during inventory, aligns the session to a single compatible utf8mb4 collation if needed and uses EXPLAIN to test each available News comparison. Missing optional tables are allowed. Disagreement between installed ID columns, missing expected columns and unsupported charset changes require manual review. An empty synthetic schema with conflicting ID collations stopped before plan creation.

MySQLi and PDO check metadata once per new eligible MySQL 8 site connection without an explicit database_collation setting. When the installed ID columns agree, only the connection collation is adjusted. MySQLi caches by database as well as user and host to keep the setting local. This may open a separate connection for a forum in another database. The default engine stays MyISAM. No table, server default or saved configuration is rewritten. An absent or ambiguous result, unavailable metadata, other database, MariaDB or different connection charset leaves the negotiated setting alone. An explicit override still wins. Check the actual join before cutover, particularly with custom schemas or limited database privileges.

Run the [driver regression](probes/innodb-collation-test.php) on a dedicated network-disabled MySQL 8 server with the stock utf8mb4 default. Set CMS63_USER and CMS63_PASSWORD as needed. Use the same absolute private socket for both drivers. The test creates a synthetic schema for inspection.

```sh
php -d mysqli.default_socket="$socket" -d pdo_mysql.default_socket="$socket" docs/extended/probes/innodb-collation-test.php
```

On PHP 8.2 through 8.5 both drivers passed matching legacy IDs, an explicit override, a different database, disagreeing metadata and absent tables. On 8.5 alternating the site, a second database and the site again returned the expected database and session collation on both drivers. The earlier converted addon clone ran all 64 guest probes without a manual override or new application log entries. The four source-article hits per eight title words matched the manual override baseline. This verifies comparison compatibility, not complete search recall.

### Published alpha.39 to alpha.40

Use stopped alpha.39 quick installations without NuSearch. Keep an untouched copy. On unserved copies with networking and mail disabled, close the site, restore the original database twice, convert only the rehearsal and check its engine inventory before package extraction. Point the private configuration at that target. Seed an entity-encoded News article and snapshot configuration, News rows, group page access and member usernames. Run the published alpha.40 CMS archive through upgrader.php and its extraction pages, then run the database upgrade and cache clear. Check the installed version, staging cleanup, preserved state, closure, News module version, normalized article, FULLTEXT indexes and storage engines. Verify the release checksum first. The historical archive contains its original drivers. The new driver checks above ran separately.

The published archive matched SHA256SUMS. Eight private MySQLi upgrades passed, one per PHP version from 8.2 through 8.5 on MariaDB 10.5.29 and MySQL 8.4.13. MariaDB used the corresponding stopped installation for each PHP version. MySQL used independent restores from one alpha.39 reference export. All targets started with 206 converted tables and finished with 207 InnoDB tables and the policy enabled. News moved from 7 to 8, backfilled the normalized article and created four FULLTEXT indexes. All four preservation comparisons passed on each run. This covers the adjacent release pair on private installations. Older upgrade paths, production cutover and the packaged delivery of the new connection code remain unverified.

## Recovery procedure

1. Stop every writer, including cron, API traffic and background workers. Explicitly close the site before the snapshot. Back up the database, files and configuration together. Restore the database twice under different schema names on a private, network-disabled MySQL or MariaDB instance. Preserve the first copy as the reference. For example, use `reference` and `reference_rehearsal`. Verify the backup independently. Never point the tool at the original site.
2. Use PHP 8.2+ CLI with PDO MySQL. Supply CMS63_USER and, if needed, CMS63_PASSWORD through the environment. Give read access to the reference, full metadata visibility and the required read, ALTER and values-table INSERT permissions on the target. Use the same local socket and server throughout. Check disk and quota headroom for rebuilds, temporary files, indexes and logs. A named lock excludes another migration worker on this target. It cannot exclude other applications. Keep the instance isolated until verification ends.
3. Create a private directory for this run and add the reviewed preserve.tsv only if needed. Keep the directory outside the site, accessible only to the operator. From the repository root, run the following example with the real socket, reference name, exact prefix and state directory. Planning reads both schemas and writes only an external plan. Review the table list and retain the printed digest separately.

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
