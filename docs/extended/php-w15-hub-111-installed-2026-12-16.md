# Hub alpha.111 installed acceptance on Core alpha.32

December 16, 2026. This follows the [shared upgrade baseline](php-w15-installed-32-2026-12-16.md). Use the [corrected signed release](php-w16-published-2026-12-15.md). The shared test site remained closed.

## Shared refresh

Compared with the pre-upgrade backup, exactly eight of 3,076 distinct installed Hub paths changed. Each matched stock alpha.109 immediately before replacement and was backed up separately with hashes. Replaced the Related Members profile hook and seven NuSearch files with the verified alpha.111 payload, preserving owner, group and modes. Left the cron hook absent. Install Profile Generator was already current. Across 4,689 package entries, 3,079 matched, 1,607 remained absent and three represented the two preserved customizations (whitelist and shared float field). The Core inventory and 761 retained fixtures passed again.

In Chrome the authenticated Related tab loaded a matching peer. A synthetic search returned the empty result page. The new search hooks create their v2 tables on first use even when the scheduled indexer is disabled. Comparing the database with the backup showed all 243 original tables plus exactly four empty tables, with suffixes ce_v2_fulltext_index, cpages_v2_fulltext_index, f_p_v2_fulltext_index and f_pt_v2_fulltext_index. No migration or shared indexing was run. Member, addon, module and incoming upload counts were unchanged. All seven monitored logs retained their original sizes and inodes.

## Private PHP-FPM acceptance

Each runtime used four separate stopped quick-install alpha.32 role restores. Installs used the unmodified signed TARs. The PHP-FPM and MariaDB services ran in private network namespaces with per-copy sockets and mail disabled. The 300 responses were HTTP 200 with passing assertions, empty request stderr and clean logs. All 16 databases stopped cleanly with no remaining service sockets or PID files. Installed addon files matched the shared copies except for the intentionally withheld indexer.

| Suite | PHP 8.2 | PHP 8.3 | PHP 8.4 | PHP 8.5 |
| --- | ---: | ---: | ---: | ---: |
| Related Members visibility, cache and AJAX | 52 | 52 | 52 | 52 |
| NuSearch moves and permissions | 10 | 10 | 10 | 10 |
| NuSearch viewer changes | 7 | 7 | 7 | 7 |
| NuSearch public content | 6 | 6 | 6 | 6 |

To reproduce, use the [Related Members](php-w15-related-109.md) and [NuSearch move](php-w15-nusearch-109.md) fixture procedures with fresh-roles-NN-quick-w32 sources. Keep the points31-NN- prefix required by the isolation checks. For each driver use the canonical signed manifest digest cc7ad568212d56fa4857000a99153573b738610dcb99faf02303b9d198475033 and the alpha.111 TAR. Retain all package comparisons. Omit the Related Members candidate overwrite and the NuSearch original collision request and candidate overlay. The old collision assertion applies only to the superseded code. Run the remaining phases unchanged and compare the final payload against the signed archive.

This confirms the replacement package checks for #81. Large-group performance remains unmeasured. Keep #184 open and the shared indexer paused. An empty shared search does not validate ranking, migration, or full-index completeness.
