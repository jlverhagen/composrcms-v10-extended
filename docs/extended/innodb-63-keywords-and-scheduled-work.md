# Core #63 | Translated keyword performance and scheduled work

19 December 2026. Private regression against cd07d2ca on PHP 8.5.13 MySQLi. Use the [multilingual News recipe](innodb-63-multilingual-benchmarks.md) for the starting data and permission windows. Each site had 3,000 articles in EN, DE and FR, 9,000 projection rows, and four News FULLTEXT indexes. Installer files came from alpha.41 with the two cd07d2ca changes applied. MyISAM remains the default.

## Query diagnosis

The 10.5.29 MyISAM guest News query for **+quartzmark +evergreen** selected five rows by date with a privacy join. In the SEO keyword branch, the old equality compared a string metadata ID against the cast of the News primary key. MariaDB started from News, then repeated the same translation FULLTEXT operation 3,006 times. Each operation read 162 hits before the language restriction. The keyword mapping incurred 162,324 probes even though this branch contributed no results.

The new predicate adds `r.id=CAST(m.meta_for_id AS UNSIGNED)` and retains the original text equality. The optimizer can retrieve News by primary key after matching translated keywords. The existing type, language, publication, category and privacy conditions remain. This path is restricted to translated MySQL-family News keyword MATCH expressions. No index or database migration is needed.

On the isolated 10.5 instance, `ANALYZE FORMAT=JSON` on the captured SELECT measured 5,380.26 ms before and 2.53 ms after. MariaDB 10.11 and 11.4 already began with translation FULLTEXT. All five MariaDB plans allowed a primary-key News lookup with the additional comparison.

## Primary MariaDB benchmarks

| Version | Engine | Projection s | Four indexes s | Sampled extra MiB | Rare ms | Common ms |
| --- | --- | ---: | ---: | ---: | ---: | ---: |
| 10.11.20 | MyISAM | 2.76 | 0.55 | 16.6 | 2.01 | 38.32 |
| 10.11.20 | InnoDB | 1.50 | 0.59 | 15.9 | 0.75 | 11.00 |
| 11.4.14 | MyISAM | 2.68 | 0.52 | 15.9 | 2.03 | 38.24 |
| 11.4.14 | InnoDB | 1.52 | 0.54 | 16.0 | 0.80 | 10.24 |

Rebuilds were exclusive maintenance operations. Peak growth is allocated database-directory space sampled every 250 ms relative to the seeded baseline. It can miss transients and external temporary files. Rare and common are medians of six direct boolean queries each for quartzmark and evergreen, three before and three after physical reindexing. Counts and guest hook windows stayed stable. Short-token differences from the earlier report persisted.

## Paired News hook runs

Run the 20 guest calls from the earlier report with general logging off, first at cd07d2ca and then with the additional predicate on the same site. The batches cover common, rare, compound boolean, newly written and absent terms, two sorts and two windows. Timings are median batch milliseconds over three passes per version, except the legacy host with one pair. Each pair used the same extra SEO fixtures. All returned the same IDs in order and the same totals as the reference run. The measurements are descriptive. Small differences can reflect normal variation.

| Server | Engine | Before ms | After ms |
| --- | --- | ---: | ---: |
| MariaDB 10.5.29 | MyISAM | 23,639.38 | 830.57 |
| MariaDB 10.11.20 | MyISAM | 588.47 | 534.01 |
| MariaDB 10.11.20 | InnoDB | 354.83 | 363.20 |
| MariaDB 11.4.14 | MyISAM | 587.60 | 545.22 |
| MariaDB 11.4.14 | InnoDB | 358.10 | 356.12 |
| MySQL 8.4.13 | MyISAM | 5,171.92 | 614.61 |
| MySQL 8.4.13 | InnoDB | 3,821.12 | 238.72 |

Test matching metadata separately with +solarkey +lunarkey. Use EN News IDs 43 twice, 44, 49 through 59, draft 100, category-denied 1999, strings 00045 and 46suffix, a Downloads keyword for 47 and a French News keyword for 48. Expect 13 distinct EN results, one FR and zero DE. Both date and relevance at offsets 0, 5 and 10 returned the expected prefixes in all 126 checks. Repeat the original guest suite around a full projection refresh before adding the extra metadata. All seven sites preserved results and all 9,040 projected rows per site.

## Concurrent scheduled operations

Run two writers of 20 News items each, a guest search request, the real stats_clean hook and the group_member_timeouts hook using five FastCGI workers with a common launch time. Start the group hook 20 ms later to overlap writes. Recorded execution intervals overlapped in all seven cases. This directly exercises hook bodies without starting a system scheduler or dispatching unrelated hooks.

* All 280 inserts returned distinct IDs within their own site, 3001 through 3040. Confirm 40 matching new English titles, summaries and bodies per site.
* Seed 1,200 expired statistics rows and 20 future-dated controls per site. Four calls left 720, 220, 20 and 20 rows. All 8,400 expired rows were removed and 140 controls survived.
* For fixture member 2 seed secondary groups 8 and 9 with expired and future timeouts respectively. Two calls removed only group 8 and its timeout on each site. Repeat calls preserved group 9 and its timeout.
* Verify closed sites, NuSearch absent in copies, socket-only databases and clean application error logs. No shared scheduler, indexing or site configuration changes.

The VPS used 64 MiB InnoDB buffer pools and flush-at-commit 2. The workload does not establish production capacity, overlapping invocations of the same job, recovery after crashes, or online rebuild safety. Repeat packaged acceptance before release. Timed migration, matched restore and rollback remain open under #63.
