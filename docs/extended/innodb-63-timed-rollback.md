# Core #63 | Offline conversion and matched rollback drill

19 December 2026. This procedure is for disposable restores on a network-disabled single database server. MyISAM remains the default. InnoDB is experimental. No web upgrader step converts existing installations. Do not connect this tool to the shared site or offer it as a live migration command.

## Before conversion

1. Record the Core release, PHP build, driver, database version, server defaults, prefix, storage engines and addon inventory. Record durability and binary logging settings. Establish maintenance and recovery time limits on the target hardware. Provide space for the reference, working copy, rollback files, database rebuilds, temporary files and logs. Use the [support matrix](innodb-63-support-matrix.md) and the [ownership and collation rules](innodb-63-recovery.md).
2. Close the site explicitly. Verify `site_closed` has both `c_set=1` and `c_value='1'`. Quiesce frontend writes, administrators, workers, events, mail, indexing and scheduled tasks. Check for active clients and delayed inserts. A closed frontend alone cannot stop database writers. Record which services were already paused.
3. Capture a matched file tree including configuration, hidden files, permissions, customizations and uploads, plus an all-table locked logical dump. A transaction-only snapshot cannot protect MyISAM. Keep both artifacts private with a checksum manifest and separate file inventory. Verify the archives before relying on them. Secure an independent backup outside the rehearsal environment before any real operational decision.
4. On an isolated server restore a reference schema and prepare an identical working schema named with the reference plus `_rehearsal`. Only the latter can change. Use the original schema defaults, limit access to the private socket and keep the reference free of application connections. Use a private state directory per attempt. Confirm the registry, excluded tables, collations, primary keys and engine availability. Investigate extras individually. Never discard an unknown table to pass planning.

## Plan, pause and resume

Use PHP CLI with PDO MySQL and the [offline probe](probes/innodb-offline.php). Provide the rehearsal account through a private environment. The example uses a reference named `fresh`, a target named `fresh_rehearsal` and prefix `cms_`. Set SOCKET to the absolute private socket, STATE to an empty mode-0700 directory, and PLAN_SHA256 to the reviewed plan digest printed by the first command. Keep the plan and journal outside the site.

```sh
php docs/extended/probes/innodb-offline.php plan "$SOCKET" fresh cms_ "$STATE" 0
php docs/extended/probes/innodb-offline.php apply "$SOCKET" fresh cms_ "$STATE" 24 "$PLAN_SHA256"
```

Check the verified entries, actual engines, free space and absence of a target policy row while work remains. Stop for changed definitions or data, excluded-table drift, unexpected writes, DDL warnings, missing keys or a changed plan. Preserve the logs and isolate the target. A partial conversion cannot be rolled back by reversing the configuration flag. Resume only after reconciliation against the unchanged reference using the same digest.

```sh
php docs/extended/probes/innodb-offline.php apply "$SOCKET" fresh cms_ "$STATE" 1000 "$PLAN_SHA256"
php docs/extended/probes/innodb-offline.php apply "$SOCKET" fresh cms_ "$STATE" 1 "$PLAN_SHA256"
```

The limit is per invocation. Confirm completion before interpreting the last call as a retry. Verify the policy, all registered engines, preserved engines, ordered row and definition digests, identity counters and search behavior before any access decision. The probe normalizes engine differences and checks the policy row separately. An advisory lock does not exclude independent application writers.

## Rollback boundary

Keep writes blocked. If an unexpected write occurred, stop and preserve the changed state for reconciliation. Restoring the snapshot alone would discard later writes. Never restore only the files, switch only the policy or attempt to undo a sequence of ALTER statements with a transaction.

Recheck backup checksums, isolate the failed tree and database, and restore the matched dump into an empty private target and the archive into a clean directory. Verify permissions, ownership, paths, contents, configuration and database access. Before booting the application, plan again in a separate state directory on the same server and compare the digest to the original. If the server identity changed, the digest is bound to the original environment and a new independent comparison is required. Confirm the original engine inventory and policy, then compare application reads to the pre-conversion baseline. Leave the site closed and all originally paused services paused.

## Measured private recovery

Each server used its own published alpha.41 installation, PHP 8.5 MySQLi for the application and PHP 8.5 PDO for the offline tool. The [multilingual fixture](innodb-63-multilingual-benchmarks.md) had 3,000 articles, 9,000 News search rows, 207 registered MyISAM tables and no excluded tables. The working schema was the original disposable installation. Its matching reference came from the locked dump. Each run used a local socket, disabled networking and InnoDB flush-at-commit 1. MySQL binary logging was disabled.

| Server | Matched backup | Reference restore | Plan | Convert 24 + 183 | Through converted reads | Full rollback |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| MariaDB 10.11.20 | 3.63 s | 2.70 s | 0.45 s | 7.78 s | 15.44 s | 6.58 s |
| MariaDB 11.4.14 | 3.81 s | 2.85 s | 0.52 s | 7.88 s | 15.99 s | 6.67 s |
| MySQL 8.4.13 | 4.24 s | 3.51 s | 0.95 s | 19.71 s | 29.72 s | 9.11 s |

Conversion includes both apply calls and their checks. The cumulative column begins at backup preparation and includes a repeat apply and guest reads. Rollback starts at checksum preflight and ends after restored application reads. The drill deliberately replaced only disposable targets. It did not time a public cutover.

The initial 10.11 setup lacked the explicit closure bit. Planning refused it before any ALTER. The measured runs used corrected copies and new backups. Each stopped after 24 tables with 183 outstanding and no policy, finished with 207 InnoDB tables and enabled policy, and passed repeat verification. After rollback the file tree digest (relative paths, modes, owners, groups and file bytes), original database plan digest, 207 MyISAM tables and absent policy matched. Guest News result totals and IDs matched the original snapshot. All 9,000 projected rows were checked against source translations.

These single runs do not establish production downtime or crash durability. They exclude live writes, replicated or clustered servers, physical storage failure, mixed-owner addon conversion and reactivation of paused services. Review the earlier preservation experiments separately.
