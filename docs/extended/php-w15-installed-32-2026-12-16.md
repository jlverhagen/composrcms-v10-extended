# Shared Core alpha.32 validation and Hub alpha.111 inventory

December 16, 2026. Follow-up to the [publication checks](php-w16-published-2026-12-15.md) for #36. The operator upgraded the closed alpha.31 test installation and cleared caches. This check covers the installation before any separate Hub refresh.

## Core and retained data

The version file and authenticated dashboard both reported 2026.12.1-alpha.32. Compare regular files in the verified CMS tar with the installed tree by relative path, checking for symlinks, owner and owner write access. Of 6,265 files, 5,468 matched byte for byte, seven .htaccess files differed only in line endings, and the same 790 paths were absent before and after. No unexpected content or ownership differences appeared. Shoutr, the version marker and data/files.bin now match the target. The sitemap zone hook already matched. Tickets remains uninstalled. Neither upgrader temporary file remained.

The closed setting remained enabled. Anonymous HTTPS returned the maintenance notice. An authorized browser showed the special access notice. The dashboard, member directory, profile, chat lobby and search form opened. These were page loads only. The seven CMS, site PHP, web server and PHP-FPM log baselines showed no growth through these checks.

Database counts matched the backup baseline across 243 tables, 156 addon registrations, 109 modules, eight members and 33 incoming upload rows. The 33 incoming binary files matched by name and SHA-256. Two incoming directory entries had changed timestamps. The 761 retained fixtures passed their manifest check including 13 known line-ending conversions. Counts do not establish full database equality.

## Hub

The corrected alpha.111 SHA256SUMS matched the [publication digest](php-w16-published-2026-12-15.md). All 101 package hashes passed. Both signed pilots displayed 101 verified addons and listed all three changed addons in the Admin Zone. Use alpha.111 for the inventory, excluding addon.inf. All 3,076 distinct installed payload paths matched the pre-upgrade backup. Across 4,689 package entries there were 3,071 exact matches, 1,607 absent and 11 different. These counts include repeated paths and uninstalled addons.

- Install Profile Generator already matched all three files. The [browser download](php-w15-profile-browser-109.md) was not repeated and no profile was applied.
- [Related Members](php-w15-related-109.md) had one stock alpha.109 hook. The replacement hash matched the candidate. Reverification of the retained rel5 results passed 52 requests per runtime. Large groups remain outside this check under #81.
- [NuSearch](php-w15-nusearch-109.md) had seven stock alpha.109 files. Its tokenizer matched and the cron hook remained intentionally absent. Keep indexing paused and #184 open. The retained numoves checks passed again across 12 copies.
- Preserve the Comcode HTML Whitelist and the local float field shared by two packages. The set of partial installations was unchanged apart from the three release differences above.

## Repeatable isolated checks

Run [Shoutr](probes/shoutr-isolated.php) with the installed site root and [NuSearch](probes/nusearch-isolated.php) with a private unpacked alpha.111 NuSearch tree and the installed Core sources directory available under sources. Keep the indexer file inside the private tree only. Each of PHP 8.2 through 8.5 passed 145 Shoutr cases with 2,375 assertions and 81 NuSearch cases with 279 checks. The [client fixture](probes/shoutr-client.cjs) passed 21 assertions and reproduced the known iframe counter issue in #204. These use synthetic services. They do not exercise live writes or indexing. The 16 PHP files across the three changed Core scripts and present target addon scripts also passed syntax checks on each runtime.
