# Core #63 | Experimental InnoDB compatibility matrix

19 December 2026 · Published Core 2026.12.1-alpha.41 (bfe07e01) · [Issue #63](https://github.com/jlverhagen/composrcms-v10-extended/issues/63)

## Scope and decision

Accept the packaged installer and alpha.40 upgrade paths below for experimental testing. Keep MyISAM as the default and retain its maintenance path. Offer InnoDB only by explicit selection on a new installation with an empty, dedicated database. An upgrade preserves the existing engine. Defer any default change, operator-supported conversion or MyISAM retirement to separate decisions.

| Server line | Tested build | Extended test coverage | Fresh | Upgrade | Interrupted install |
| --- | --- | --- | ---: | ---: | ---: |
| MySQL 8.4 | 8.4.13 | Primary | 16/16 | 16/16 | 1/1 |
| MariaDB 10.11 | 10.11.20 | Primary | 16/16 | 16/16 | 1/1 |
| MariaDB 11.4 | 11.4.14 | Primary | 16/16 | 16/16 | 1/1 |
| MariaDB 10.5 | 10.5.29 on Rocky Linux 9 | Existing-host compatibility only | 16/16 | 16/16 | 1/1 |

These lines define the regression matrix for this feature. Results apply to the listed builds. They establish neither a minimum server version nor a new runtime restriction. For new test deployments use a maintained build on a primary line and repeat the checks when changing versions. Check distribution maintenance separately for the legacy host. Other lines, including MySQL 5.7, 8.0 and 9.x and MariaDB 10.6, 11.8 and 12.x, remain unqualified here. This scope covers single-node, single-schema installations. Replication, clusters, multiple databases, managed variants and mixed-engine conversion are outside this matrix.

## Reproducing the 64 pairs

For each build use PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. At each PHP version run all four columns below, once as a fresh install and once as a restored alpha.40 upgrade. Each cell gives the fresh installer mode. All 64 pairs passed. The split covers 32 manual and 32 quick installations, one mode per combination.

| Server | mysqli default | mysqli opt-in | mysql_pdo default | mysql_pdo opt-in |
| --- | --- | --- | --- | --- |
| MySQL 8.4.13 | Quick | Manual | Manual | Quick |
| MariaDB 10.11.20 | Manual | Quick | Quick | Manual |
| MariaDB 11.4.14 | Manual | Quick | Quick | Manual |
| MariaDB 10.5.29 | Manual | Quick | Quick | Manual |

1. **Fresh.** Unpack the published full package in a private copy with an empty database. Check that the engine checkbox starts unchecked. Leave it unset for MyISAM or submit the opt-in for InnoDB. Exercise ten installer stages through PHP-FPM and two subsequent cold and warm requests. All 12 responses per case returned HTTP 200 with clean error checks. Verify the installed release and configured driver. Group tables by engine and count distinct table/index pairs by index type. Each case had 207 tables on the selected engine, 577 BTREE and 152 FULLTEXT indexes. The default had no `innodb` preference in `cms_values`. Opt-in recorded 1.
2. **Upgrade.** Use separate stopped alpha.40 reference copies for stock MyISAM and previously converted InnoDB. The two database exports came from PHP 8.2 / MariaDB fixtures. Reload the relevant export independently for every case and select the target driver before taking the baseline. Apply the published full CMS upgrade via PHP CGI, complete all 63 extraction pages, database upgrade and cache clearing. Check release, driver, closed site, expected engine across 207 tables, News module version 8 and four News FULLTEXT projection indexes. Configuration, ordered News data, group page access and member names matched their baselines. The converted fixture retained article 8940 with café and naïve. This tests preservation of converted data without running a conversion during upgrade.
3. **Interrupted install.** On each server use PHP 8.5 and PDO MySQL. Stop a manual opt-in installation after step 8. Retry step 5 with explicit reinstall confirmation. All four retries stopped with “InnoDB requires a new installation”. Configuration and extended checksums of all 198 existing tables remained unchanged. Only InnoDB tables existed and the final preference had not been written. Preserve partial data for diagnosis and restart with a separate empty database. This exercise did not simulate power loss.
4. **Interactive check.** On PHP 8.5 / mysqli / MariaDB 10.5.29, open the prepared step 4 over a private loopback tunnel. The checkbox started clear. Select InnoDB and proceed through the installer confirmations. Chrome reached step 10. The server received the opt-in, saved 1 and created 207 InnoDB tables, 577 BTREE and 152 FULLTEXT indexes. This was one additional browser run. The full matrix used automated requests.

## Boundaries and follow-up

The disposable instances used local database sockets and isolated application networking. Some used temporary memory-backed storage and relaxed flushing, with binary logging disabled on disposable MySQL. An unsupported container mount option stopped one fixture before MySQL startup. It passed after correcting the mount. The first browser harness omitted the validation route and was replaced before the successful run. Neither correction changed the package.

Retain #63 for representative multilingual search and rebuild timing, disk use and downtime, concurrent writes and scheduled work on private copies. Before offering migration, document supported settings, failure boundaries and a timed restore and rollback drill with matched files and database. Crash recovery and production performance remain unverified. Keep shared indexing paused.

See the [installer evaluation](innodb-63-evaluation.md) for the original guard design.
