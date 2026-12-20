# Core 2026.12.1-alpha.42 | Private test candidate

19 December 2026. Prepared for test publication. Publication remains pending. No shared-site upgrade or database conversion was performed.

## Proposed release notes

* A new multilingual installation with experimental InnoDB selected now loads the configuration dependency before allocating the first zone translations. The empty-database check still applies.
* Translated News searches on MyISAM now find common plain-language terms that were missing from results. Natural relevance scores remain available for ordering.
* Translated News keyword searches can use the News primary key. The text ID comparison remains in place to reject incorrect numeric matches. See the [query plans and benchmark results](innodb-63-keywords-and-scheduled-work.md).

MyISAM remains the default. Existing sites retain their engine. InnoDB remains experimental and opt-in on a new, dedicated empty database. Search token limits vary by engine. This prerelease does not offer an existing-site migration. See the [offline recovery drill](innodb-63-timed-rollback.md) for private testing only. The optional Health Check addon remains separately distributed.

## Private acceptance

Source d44f6dda6f075ef02e85d68eae456dc5bd1753dc with Hub publisher 55724e6d3650550fb1b44b7c148fc75924b09340. The proposed merge with Core release bfe07e01 was clean. Manual package comparison against published alpha.41 found no added or removed paths. Only install.php, sources/database_search.php, sources_custom/extended_version.php and data/files.bin changed. The archive verifier counted 6,266 Core files, 6,265 upgrader files and 6,265 integrity entries. It checked offsets, exclusions, matching payloads, enforcement, CRCs and release version.

The private acceptance matrix used network-disabled disposable sites with multilingual content. Each selected fresh installation completed ten installer stages and cold and warm requests. Each had 207 tables on its intended engine and 37 FULLTEXT indexes in multilingual mode. These 12 selected combinations cover both engines and drivers at each PHP version.

| PHP | Default MyISAM | Opt-in InnoDB |
| --- | --- | --- |
| 8.2 | MariaDB 10.11 MySQLi manual, MySQL 8.4 MySQLi quick | MariaDB 11.4 PDO quick |
| 8.3 | MariaDB 10.11 MySQLi manual | MariaDB 11.4 PDO quick, MySQL 8.4 PDO manual |
| 8.4 | MariaDB 11.4 MySQLi quick | MySQL 8.4 MySQLi manual, MariaDB 10.11 PDO quick |
| 8.5 | MySQL 8.4 PDO quick, MariaDB 11.4 MySQLi manual | MariaDB 10.11 PDO manual |

Each of MariaDB 10.11.20, MariaDB 11.4.14 and MySQL 8.4.13 also received two independent full CMS upgrades from populated alpha.41 backups. The MyISAM path used PHP 8.2 MySQLi. The pre-converted InnoDB path used PHP 8.5 PDO MySQL. All six completed 63 extraction pages, the database upgrade and cache clearing with the site closed. Configuration, ordered News data, group page access and member names matched their baselines. The expected engine, preference and 9,000 projection rows survived.

The upgraded files passed 120 guest News windows, 20 per case, including date and relevance ordering and pagination. InnoDB reads used the upgraded schema. MyISAM reads used a separate reload of the populated alpha.41 database with the upgraded files. The upgrade runner separately verified both actual upgrade targets before these read checks.

## Candidate fingerprints

| File | SHA-256 |
| --- | --- |
| catalogue-enforcement-2026.12.1-alpha.42.sha256 | `8bdf0c050763b3542f5306a2c7b01d08c498464a55517b11ad5f71d150eb6ba6` |
| composr-2026.12.1-alpha.42.tar.gz | `d99a12af29a3c35e691be18a0b729805681bab0ec07aa0ba39bd34c8eaa5be5b` |
| composr_manualextraction_installer-2026.12.1-alpha.42.zip | `39f646f2041437f9be06ea2c04cfbc45efef40a2aabdbe73819fe8ebff20cc1d` |
| composr_quick_installer-2026.12.1-alpha.42.zip | `72d699dc2380077adcb589ad9c1572010c8dd42891887277879cce58599368b6` |
| composr_upgrader-2026.12.1-alpha.42.cms | `58d3e5df51307ebf34714ba35b5e2b49aa5e69bd065b399a081f290cd33ab3ed` |
| SHA256SUMS | `c71a95a1d4a0c60a50eddfd3de66e01ad8c01a18a313772e048e18883147e687` |

Revalidate the final merge and compare all six distributed assets if publication is approved. Do not treat a local archive check as published-package acceptance.
