# InnoDB evaluation for Core #63

19 December 2026. Retain the current default. Prototype an explicit fresh-install choice first. Existing sites require a separate opt-in migration, including a path for mixed engines. No live DDL, change to the installer default or change to the shared site's stored values was made.

## Evidence and limits

The read-only inventory of the closed alpha.40 test site on MariaDB 10.5.29 found 238 prefixed base tables, all with primary keys. MyISAM accounts for 204 Dynamic and 32 Fixed tables. Two Dynamic InnoDB tables belong to Sales Portal (orders and order items). There are 604 BTREE indexes and 141 FULLTEXT indexes on 58 tables. Server defaults included InnoDB, 16 KiB pages, MyISAM minimum word length 4 and InnoDB minimum token size 3. The site had no stored innodb flag. NuSearch was held throughout.

The private test used empty MariaDB databases with networking disabled, separate sockets and unserved copies of the alpha.40 manual package. Instrument the shared MySQL driver immediately after its innodb decision to record the table, function availability and original choice. In experimental copies only, override that local decision to true before constructing the SQL. This tests physical creation only. The stored value and runtime branches stay at stock settings.

| PHP-FPM | Creation policy | Final tables | BTREE | FULLTEXT | HTTP 200 checks |
| --- | --- | ---: | ---: | ---: | ---: |
| 8.2 | Stock MyISAM | 207 | 577 | 152 | 12 |
| 8.2 | Forced InnoDB | 207 | 577 | 152 | 12 |
| 8.3 | Forced InnoDB | 207 | 577 | 152 | 12 |
| 8.4 | Forced InnoDB | 207 | 577 | 152 | 12 |
| 8.5 | Forced InnoDB | 207 | 577 | 152 | 12 |

Each run completed ten installation steps and cold and warm home requests. The CGI response checks and CMS error log assertions passed. In all five runs the driver saw get_value available on all 210 creation calls, and the stock decision was always false. No run persisted innodb. The unavailable-function case falls back to MyISAM by short circuit in sources/database/shared/mysql.php. In sources/config.php a minikernel read can return the supplied default even with the function loaded.

### Restore and conversion rehearsal

From the stopped disposable PHP 8.2 stock install, start only its private socket. Confirm the exact data directory and skip_networking before any statement. Dump the offline fixture with ordered primary keys, hex blobs, no comments and one insert per row. Restore into a new schema on that same private instance. Compare hashes of data-only dumps without locks or key toggles and sorted index tuples (table, index, position, column, prefix, uniqueness, type). Both matched.

Convert only the restored schema. Stop deliberately after 20 of 207 MyISAM tables. Recompute the plan from actual engines and confirm 187 remain. Complete those 187. All 207 ended on InnoDB with matching data hashes and index tuples. The original schema remained available. This tests a clean batch boundary, not a server crash or production rollback. Reported data plus index bytes changed from 1,735,623 after restore to 12,877,824 after conversion. This small fixture is unsuitable for estimating production capacity. It excludes a large content corpus, filesystem uploads and live traffic.

## Implementation gates

1. **Inventory per site.** Filter information_schema by DATABASE() and the exact configured table prefix, including separate forum connections where applicable. Record engine, table type, row format, collation, data/index size, primary and composite keys, FULLTEXT definitions and owner. Reject ambiguous ownership, unavailable engines, unsupported indexes and unreviewed external tables. Snapshot SQL mode, page size, free disk, privileges, full-text settings, stopword lists and replication constraints. Rehearse actual DDL and measure peak disk, locks and time on a representative restore.
2. **Fresh installer.** Pass the explicit selection before the first table is created, validate support and verify actual engines after creation. Persist only after successful initialization. Retain MyISAM compatibility. Do not silently substitute engines. Test post-install addon table creation and upgrade against the chosen policy.
3. **Audit runtime behavior.** sources/database.php uses the flag for locking and a separate enable_delayed_inserts option for INSERT DELAYED. Review lock statements in sources/lang.php and sources/resource_fs.php, driver repair paths and mysql_optimise cleanup. Review vforums and orphaned_lang_strings thresholds. Use actual per-table capabilities during mixed operation. The reviewed Trickstr TAR still has ten explicit MyISAM clauses in its optional Program E path. admin_customers has explicit engines in source but was absent from the 101 reviewed TARs. Inventory raw SQL beyond these findings before enabling a global choice.
4. **Existing sites.** No automatic conversion during a patch, page load or addon install. Require operator selection, a verified full database and file backup, successful restoration and an offline window with all writers and jobs quiesced. Journal each table's definition, engine, data and index checks, progress and failures outside the converting tables. Skip verified target tables. Stop on mismatch and re-inventory before resuming. Verify settings, auto-increment positions, permissions, module and addon versions and functional checks before enabling writes. Roll back by restoring the complete tested snapshot into a clean target and validating it before switching back. Do not assume a multi-table transaction or introduce foreign keys.
5. **Acceptance before changing defaults.** Repeat on supported MariaDB lines and MySQL 8.4 with MySQLi and PDO. No support floor is established by this pass. Run full upgrade and addon flows, concurrent writers and lock failures, interrupted DDL and recovery, authentication, jobs, backup and restore. Measure Unicode and entity matches, short terms, stopwords, ranking, permission filters, pagination, rebuild cost and latency on realistic data. Keep populated NuSearch work separate under #291. Decide the new-site default only after this matrix. Treat conversion and eventual MyISAM retirement as separate decisions.
