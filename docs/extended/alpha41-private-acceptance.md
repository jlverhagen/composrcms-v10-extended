# Core #63 private alpha.41 acceptance, 19 December 2026

## Release decision

Ready for a consolidated **test prerelease** with MyISAM still selected by default. Leave the experimental InnoDB checkbox unchecked to keep MyISAM. Only opt in on a fresh, empty, single-database installation with MySQLi or PDO MySQL. The installer verifies the requested engine. Existing sites keep their tables. Never set the stored flag as a substitute for migration.

Private build 2026.12.1-alpha.41 used Core 18d5a1b6c0de54b2fc04fc24a701d0d3404b5e39 and the alpha.40 acceptance builder. Subsequent additions are documentation and a CLI probe. The release comparison starts at 84b95574. It also includes the pending NuSearch fallback, admin diagnostics and optional login fixes, and addon database upgrade preview. No Hub publication, site conversion, release tag or shared upgrade was part of this run.

## Package evidence

All four archive checksums and the catalogue enforcement checksum passed. The manual ZIP's installer, shared MySQL driver, database connector and cleanup hook matched the build source byte for byte. Rebuild and verify the published artifacts separately after approval.

| Installer | Database | PHP and driver | Result |
| --- | --- | --- | --- |
| Manual | MariaDB 10.5 | 8.2 MySQLi | MyISAM |
| Manual | MariaDB 10.5 | 8.3 MySQLi, 8.4 PDO | InnoDB |
| Manual | MySQL 8.4 | 8.4 MySQLi | MyISAM |
| Manual | MySQL 8.4 | 8.2 MySQLi, 8.5 PDO | InnoDB |
| Quick | MariaDB 10.5 | 8.5 MySQLi | MyISAM |
| Quick | MariaDB 10.5 | 8.2 MySQLi | InnoDB |

All eight runs passed ten steps and cold and warm home pages under isolated PHP-FPM. Each reported 207 tables using the intended engine, 577 BTREE and 152 FULLTEXT indexes. Only opt-in runs had an innodb preference row. A MariaDB sentinel survived occupied, confirmed reinstall, malformed option, multiple database and unsupported driver attempts. No config was created in those cases.

Two additional quick installer checks exercised the CNS driver with correct and incorrect credentials, Admin Zone access for the administrator and denial for the guest, and the group membership timeout hook directly. Both passed on MariaDB with PHP 8.2 InnoDB and 8.5 MyISAM. The first harness attempt returned 404 for an unreadable fixture script. Correcting its ownership and resolving its path fixed the harness. No scheduler or indexer was run.

On MariaDB, eight separate copies upgraded from alpha.40 via the candidate CMS archive on PHP 8.2, 8.3, 8.4 and 8.5, each with stock MyISAM and a previously converted InnoDB installation. Extraction, database upgrade and decache passed. Each retained 207 tables on its original engine, identical configuration file, News rows, group page access and member names, News module version 8, four News FULLTEXT indexes and a closed site. Converted copies retained the decoded café naïve fixture. MySQL 8.4 coverage in this package run is fresh installation only.

## Compatibility review

- Single-row delayed logging now uses ordinary INSERT when the InnoDB preference is enabled, even with the legacy delayed option set. Keep that option off during any mixed-engine rehearsal. The preference describes the site, not every third-party table.
- On a failed check the Core cleanup hook consults exact physical table metadata on the writer. Only confirmed MyISAM tables qualify for REPAIR. A failed repair no longer reports success or proceeds to optimization. Run `php docs/extended/probes/innodb-maintenance-test.php` from the checkout. Four insert and eight simulated maintenance cases passed on each PHP version. No deliberate database corruption was used.
- The driver retry for the specific marked-as-crashed error remains. It is not an InnoDB recovery mechanism. Keep optional Health Check automatic repair disabled on InnoDB or mixed sites pending a separate addon guard. Its independent repair path still checks the original result. Do not enable unattended repairs based on these tests.
- Language and resource ID coordination uses the previously tested named lock path. The forum history threshold above 5,000 posts and the orphaned translation cleanup threshold above 10,000 rows relax under the InnoDB flag. Treat those as potential long-running operations on large sites. No performance guarantee is implied.
- The Meta Toolkit schema generators are separate from installation. No new foreign keys or application-wide transactions are introduced. Mixed writes and DDL cannot be rolled back as a unit. Optional Trickstr Program E raw MyISAM tables remain outside automatic conversion. Preserve reviewed addon exceptions.
- Keep #63 open for wider server and workload coverage, optional addon maintenance, installed release acceptance and a separate migration decision. This matrix establishes tested configurations only. No minimum supported server version or change of default is proposed.

See [installer evaluation](innodb-63-evaluation.md), [FULLTEXT evidence](innodb-63-fulltext.md) and [offline restore and recovery](innodb-63-recovery.md). On any failed rehearsal stop writers and restore the verified matching files and database together. Keep the original backup until post-restore checks pass.
