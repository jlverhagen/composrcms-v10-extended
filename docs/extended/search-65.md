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
- Translated tests use get_search_rows with actual EN translation joins, overlapping translated fields and a French-only decoy. Switching the whole single-language fixture to multilingual exposed an unrelated missing catalogue translation join during setup. Full multilingual installation and web acceptance remain open.

## SQL measurements

The [CLI comparison](probes/search-65-plans.py) needs an empty socket-only fixture65 schema and a mysql -NB compatible command. It creates synthetic tables with 10,000 records, a restricted quarter, full-text and keyword indexes, and a 1,000-ID cap. One warm-up and three measured sequential samples per batch. Median server-side milliseconds for the previous three count queries and the single projection when keywords fill the cap are shown below. A smaller disjoint projection also verified 975 distinct IDs.

| Server | Engine | Complete overlap, old / new | Disjoint, old / new |
| --- | --- | ---: | ---: |
| MariaDB 10.5.29 | MyISAM | 66.067 / 11.151 | 50.688 / 24.839 |
| MariaDB 10.5.29 | InnoDB | 22.140 / 2.682 | 17.418 / 6.665 |
| MySQL 8.4.13 | MyISAM | 124.052 / 14.383 | 76.834 / 35.192 |
| MySQL 8.4.13 | InnoDB | 22.249 / 3.126 | 17.494 / 7.066 |

EXPLAIN showed full-text access for body matches. The keyword projection scanned news with a temporary result and indexed keyword lookups by type and ID. MariaDB also used a rowid filter in the MyISAM overlap plan. These are synthetic count-only timings. They exclude result fetches, PHP transfer and rendering, and do not establish concurrent or production performance.

Keep #65 and W07 open for consolidated package acceptance, full multilingual web testing and remaining driver coverage. MySQL 8.4 was exercised at the SQL level only. Non-MySQL engines and unrelated search hooks retain separate compatibility work.
