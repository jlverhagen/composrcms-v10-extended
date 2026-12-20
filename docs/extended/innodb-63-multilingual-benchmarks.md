# Core #63 | Multilingual News benchmarks

19 December 2026. Private alpha.41 experiments on PHP 8.5.13 MySQLi. This supplements the [package matrix](innodb-63-support-matrix.md). Its single-language results still stand. The released package failed both new multilingual InnoDB installations. Use the candidate fix for further testing and repeat packaged acceptance before recommending that combination.

## Findings and changes

* Both unmodified MyISAM controls installed. On MariaDB 10.5.29 and MySQL 8.4.13 with InnoDB selected, step 5 stopped while inserting the first zone translation. The opt-in path skips uninstall, which had implicitly loaded config. Load config explicitly before core creation so the allocator can call `multi_lang()`. Leave the empty-database guard intact. Both clean retries reached step 10 and passed cold and warm requests. Additional MariaDB PHP 8.2.36 PDO MySQL installs passed on both engines with the installer change. Both edited files passed PHP 8.2–8.5 syntax checks.
* Under multilingual content, the guest News hook returned **zero** for evergreen on both MyISAM controls. Direct boolean FULLTEXT matched 6,000 rows. InnoDB returned the configured cap of 1,000 guest results. In the translated News branch use boolean matching for a plain natural-language FULLTEXT predicate, keeping natural scores for relevance. Leave the language join, access filters, explicit boolean queries, non-News searches and non-FULLTEXT predicates intact. Both controls then returned the correct capped total and first page.
* Keep MyISAM as default and InnoDB experimental. No changes to installed engines or indexing policy. These fixes are candidates for a consolidated release.

## Dataset and procedure

Use a separate closed site per engine and server. Set multilingual content on, NuSearch absent, local sockets only and isolated PHP-FPM with five workers. Seed 3,000 News items in category 1, IDs 1–3000, increasing timestamps and every hundredth unvalidated. Use distinct translation IDs for title, summary and body, with EN, FR and DE rows for each. Use numbered titles, summary and a repeated short winter festival paragraph. Give all EN bodies café (alternate literal and named entity), all FR bodies lumière and all DE bodies überraschung. Add evergreen to IDs 1–2000, quartzmark to multiples of 37 and fox and 東京 to multiples of 101.

Run `refresh_news_search_text()` to materialize 9,000 language rows. Run three rounds of direct boolean MATCH against the combined title, summary and article index, grouped by language, plus the guest News hook. Drop the three single-column and one combined FULLTEXT index on this projection only, then recreate them individually and repeat three rounds. Use a maintenance window with no concurrent writers for both rebuilds. The application deletes rows before repopulating. Missing rows and indexes can affect readers during this period.

| Server and engine | Projection s | Four indexes s | Data directory growth to sampled peak MiB | Rare ms | Common ms | Café ms |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| MariaDB 10.5.29 MyISAM | 2.96 | 0.60 | 16.6 | 2.28 | 44.34 | 19.79 |
| MariaDB 10.5.29 InnoDB | 2.24 | 0.97 | 16.4 | 1.26 | 14.77 | 7.99 |
| MySQL 8.4.13 MyISAM | 3.85 | 1.73 | 18.6 | 2.59 | 50.07 | 23.04 |
| MySQL 8.4.13 InnoDB | 2.42 | 3.00 | 31.2 | 1.02 | 13.36 | 8.88 |

Rebuild times are individual PHP operation times. Disk is allocated space sampled about every 250 ms from the seeded baseline through both rebuilds and reads. It excludes temporary files elsewhere and can miss short peaks. Search columns are median direct query times across six runs, including result retrieval. Rare and common mean quartzmark and evergreen. The direct counts and guest date windows were stable before and after physical reindexing. For each language there were 81 rare and 2,000 common rows. Each accented marker had exactly 3,000 hits in its own language. The three-letter fox matched 29 per language on InnoDB and zero on MyISAM. Neither engine matched 東京. These token differences remain relevant to migration.

## Application writes and regression tests

After physical reindexing, submit four concurrent FastCGI requests with ten `add_news()` calls each alongside one guest search request. Each writer uses a unique numbered title, matching English article and a fixed summary. Check for IDs 3001–3040 exactly once, interleaving between writers, distinct title IDs and consistent projection rows. All 160 inserts completed across the four sites. Each site ended with 3,040 items and 9,040 rows. The 40 new English entries were searchable only in English.

Apply the search candidate and exercise EN date and relevance plus FR and DE date queries by setting the request language cache. Confirm the language-specific terms and common-term cap. Then move 1999 and 2997 to a category without guest grants and unvalidate 1998 and 2960. Compare date and relevance with five-item windows starting at 0 and 5, before and after a second full projection refresh. Check cumulative prefixes, uniqueness, exclusions and totals for evergreen (1,000 capped), quartzmark (78), +quartzmark +evergreen (53), Writer (40) and absenttoken (0). All **160 windows** passed. All 9,040 titles, summaries and article projections matched the source translations after entity decoding. Each site retained four FULLTEXT keys.

| Server and engine | Concurrent batch s | Second refresh s | 20 hook calls before / after refresh s |
| --- | ---: | ---: | ---: |
| MariaDB MyISAM | 0.285 | 3.04 | 22.77 / 23.88 |
| MariaDB InnoDB | 0.310 | 1.94 | 0.43 / 0.38 |
| MySQL MyISAM | 0.257 | 3.30 | 5.14 / 5.03 |
| MySQL InnoDB | 0.392 | 2.32 | 3.83 / 3.80 |

These times include request overhead. The 20 calls are one batch, not individual search latency. On MariaDB MyISAM a translated SEO keyword join for the explicit boolean query was observed in the sending-data state for several seconds. Profile that join separately before drawing engine conclusions. The current fix leaves explicit boolean SQL unchanged.

## Limits and next work

Synthetic News workload on a shared VPS, 64 MiB InnoDB buffer pool, flush-at-commit 2, MySQL binary logging disabled. The results do not predict production capacity, durability or total migration downtime. No writes during rebuild, power loss, same-record edit races, language-pack UI, scheduled jobs or addon search workloads were tested here. Repeat with representative content on primary MariaDB lines, profile keyword joins and test isolated scheduled workloads. A matched restore and rollback drill remains outstanding. Keep #63 open.
