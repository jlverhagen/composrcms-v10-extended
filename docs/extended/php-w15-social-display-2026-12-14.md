# Five installed addon checks - December 14 Central

Eight private offline alpha.31 copies passed 36 final PHP-FPM requests across 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each version installed five addons in two groups and ran each group twice. All five original archives matched signed alpha.108 hashes and Core at 0e1df14f. All 161 installed payloads per version matched their respective packages, including the one corrected file below.

## Facebook Support and Locations Catalogues

- Facebook Support (51 files) retained the guest in a quick login check. The installed SDK rebuilt a callback with two retained parameters and removed three provider parameters (#95). Page, comments and like blocks returned empty output without configuration. Dummy options enabled markup with default and custom page settings. No live login, provider request or JavaScript execution.
- Locations Catalogues (7 files) passed accent handling, miles and kilometres, empty search, nearest of multiple matches, expanding radius, antimeridian, polar and catalogue float-field lookups. Only synthetic rows were used. No bulk import or geocoding. Leave #85 open.

## Read tracking, LESS and Sortable Tables

The original packages passed 20 requests on ordinary fixtures. Adding a blank CSV line on PHP 8.5.13 reproduced a null subject deprecation in preg_match inside fix_bad_unicode. fgetcsv supplies a single null for a blank line. Normalize that exact row to one empty string before Unicode conversion, preserving the row and existing padding. Only sources_custom/blocks/main_sortable_table.php changed in the candidate payload. Include this with the gallery fix in the next combined Hub publication.

- Content Read Tracking (3 files) covered guests, repeated marking, persistence across requests, distinct synthetic member IDs and old content. IDs were simulated only in request memory. See [earlier coverage](php-w15-reconciliation-2026-11-28.md) for lifecycle and user switching.
- LESS (87 files) compiled a local import with a filesystem cache, arithmetic, nested selector and colour function. Both requests produced identical CSS per copy.
- Sortable Tables (13 files) rendered quoted commas, a blank line, short and overlong rows and the private read-tracking table. Server-side rendering only. No new browser sorting claims.

## Reproduction

Follow the [isolation procedure](php-w15-early-2026-12-14.md#private-installs) using separate fresh copies, private sockets, disabled networking and mail, and a closed site. Install the PHP fixture as check.php in the private site. Pass the clone directory, PHP digits, Core root and work directory to each driver. Put original TARs under signed/ in each work directory.

- [Social fixture](probes/social-installed.php) and [driver](probes/social-installed.py) used social31-85-a and social31-82-b through social31-84-b.
- [Display fixture](probes/display-installed.php) and [driver](probes/display-installed.py) used display31-85-d and display31-82-e through display31-84-e. Supply the corrected tree under policy/pinned/ and Hub builder output under policy/tars/.

Final runs had no new PHP diagnostics, stack traces or FastCGI stderr. Eight clean database shutdowns, no remaining sockets and eight 17-byte CMS logs. Shared 761-path checks retained the 13 known line-ending differences, newer fixtures passed and seven log windows retained prior counts. Shared alpha.30 and published alpha.108 remain unchanged. Keep #36 open.
