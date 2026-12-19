# Core #65 - News search totals and pagination

This candidate includes [Custom Ratings #140](custom-ratings-140.md), [File upgrade #9](upgrade-9.md) and [Health Check #161](health-check-161.md). No schema migration, reindexing or addon installation is needed.

## Counting contract

News searches use the same access predicates for each keyword, body or translated field window and its count. Invalid non-numeric category grants confer no news access. The existing PHP permission check also applies to the count. Repeated keyword matches occupy one slot. Date ordering merges the sources before pagination, using ascending ID for equal dates. Relevance retains keyword priority and the existing MySQL natural and boolean ranking for plain news.

Each source returns the requested prefix. A short prefix already supplies all its IDs. For a full prefix smaller than the cap, the driver fetches only IDs and categories up to the cap, skipping further count queries once the combined set reaches it. Each matching news ID contributes once across all sources. Other hooks add their own counts independently.

The news total is exact below the configured maximum_result_count_point (default 1,000, minimum effective value 1). At the cap it is a lower bound. Navigation uses that capped contribution. As before, the count setting does not prohibit direct requests for later offsets. Query limits bound the returned projection, not the work required to scan or sort matches.

## Installed regression

The [private CGI probe](probes/search-65.py) requires a fresh, unserved synthetic #193 clone in a mode-0700 /tmp/search65.* directory, its own site and db, and a socket-only MariaDB at private.sock. Use the disposable owner under unshare -n. Run seed, limited, web, translate and translated in order. Never use an existing site. The probe changes synthetic users, grants, news, keywords and translation data. The web phase temporarily opens only this network-isolated clone and grants Guest zone access, then restores closure and removes that grant. Stop the fixture database after use.

MariaDB 10.5.29 with PHP CGI 8.2 through 8.5 passed the following checks.

- 6,480 cases across ordinary news, cap 2 and translated SQL. Each matrix covers three roles, six match patterns, date and relevance, page sizes 1, 2 and 5 and five offsets. Checked unique records, total stability, ordered prefixes, repeated keywords, metadata-only accumulation and PHP filtering. The untranslated tests also cover title-only exclusion and ascending dates.
- 48 full search pages through site/index.php showed precisely the permitted IDs, totals and navigation for Guest (3), member (4) and administrator (5). Four combined searches returned five news records plus one member. The final disposable CMS error log matched its original bytes.
- Translated tests use get_search_rows with actual EN translation joins, overlapping translated fields and a French-only decoy. Switching the whole single-language fixture to multilingual exposed an unrelated missing catalogue translation join during setup. The December 19 fresh installations below supersede this limitation.

## SQL measurements

The [CLI comparison](probes/search-65-plans.py) needs an empty socket-only fixture65 schema and a mysql -NB compatible command. It creates synthetic tables with 10,000 records, a restricted quarter, full-text and keyword indexes, and a 1,000-ID cap. One warm-up and three measured sequential samples per batch. Median server-side milliseconds for the previous three count queries and the single projection when keywords fill the cap are shown below. A smaller disjoint projection also verified 975 distinct IDs.

| Server | Engine | Complete overlap, old / new | Disjoint, old / new |
| --- | --- | ---: | ---: |
| MariaDB 10.5.29 | MyISAM | 66.067 / 11.151 | 50.688 / 24.839 |
| MariaDB 10.5.29 | InnoDB | 22.140 / 2.682 | 17.418 / 6.665 |
| MySQL 8.4.13 | MyISAM | 124.052 / 14.383 | 76.834 / 35.192 |
| MySQL 8.4.13 | InnoDB | 22.249 / 3.126 | 17.494 / 7.066 |

EXPLAIN showed full-text access for body matches. The keyword projection scanned news with a temporary result and indexed keyword lookups by type and ID. MariaDB also used a rowid filter in the MyISAM overlap plan. These are synthetic count-only timings. They exclude result fetches, PHP transfer and rendering, and do not establish concurrent or production performance.

## December 19 - installed database and language matrix

Used the released [alpha.39 package](alpha39-signed-acceptance.md) on four fresh installations. Each engine had separate plain and multilingual schemas created by the ten-step installer. All installer steps and cold and warm homepage checks passed. No conversion of the plain installation was needed. The [shared browser replay](alpha39-shared-functional.md) covers the original site.

### Reproduction

1. Use an unserved empty manual installer under a new owner-only `/tmp/search65.*` directory for each combination. Run CGI and the probe as the disposable owner with networking isolated and mail disabled. The private server must report `@@skip_networking=1`, datadir `db/` under that directory and use `private.sock`. Use an empty `cms193` schema with synthetic local grants for the fixture and probe users. Never use the shared database.
2. Use the [installer workflow](probes/w01-install.py) with PHP 8.2 CGI, localhost, MySQLi on the private socket, CNS, EN, table prefixes `c193_`, self-learning cache off and `multi_lang_content` set to 0 or 1 at installation. Move install.php and data.cms outside the document root. Retain default role IDs and empty news. The CGI probe sets both driver socket paths.
3. Run `python3.11 probe.py seed` once using a private copy of [search-65.py](probes/search-65.py). This seeds and runs the standard matrix. Run `limited`, then `web`, then `languages` on multilingual sites only. Change only the private configuration's db_type to mysql_pdo, then run `standard`, `limited`, `web` and, where applicable, `languages`. Repeat both drivers with the bilingual data present. Do not run legacy translate or translated phases against the multilingual schema.
4. The languages phase uses a synthetic FR language directory and fallback English interface strings. It supplies distinct translated content and keywords, selects the active language via keep_lang and checks rendered French titles. This exercises language selection, not French interface localization. The web phases open only the unserved copy and restore its closure and Guest grant in finally. Verify the logs and stop each private database.

### Results

| Database | Schema | Drivers | Hook cases | CGI result pages |
| --- | --- | --- | ---: | ---: |
| MariaDB 10.5.29 | Plain | MySQLi, PDO MySQL | 8,640 | 104 |
| MariaDB 10.5.29 | Multilingual | MySQLi, PDO MySQL | 8,640 | 248 |
| MySQL 8.4.13 | Plain | MySQLi, PDO MySQL | 8,640 | 104 |
| MySQL 8.4.13 | Multilingual | MySQLi, PDO MySQL | 8,640 | 248 |

Counts include one final run per combination on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each hook matrix verifies the instantiated driver, six match patterns, two orderings, three page sizes, five offsets, three roles and both default and capped counts. Metadata-only, title-only, ascending order and post-query access assertions are additional checks. All 34,560 hook cases passed.

The 704 rendered search pages include 384 English single-hook pages, 32 combined news/member pages, 192 French single-hook pages and 96 negative language controls. Each language returned three, four and five accessible articles respectively for Guest, member and administrator with exact page links and matching titles. The EN-only and FR-only terms yielded no results in the opposite language. The four CMS error logs remained at their original headers. Private servers stopped. The shared site stayed closed with NuSearch paused.

These tests cover the two PHP 8 MySQL-family drivers available on the host. Legacy mysql and mysql_dbx depend on absent mysql_connect and dbx_connect. Core's existing SQLite driver requires sqlite_popen, which PDO SQLite does not supply. Other database families were not exercised. W07 and unrelated search hooks retain their separate scope.
