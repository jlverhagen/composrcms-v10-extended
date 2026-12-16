# W15 installed Buildr, Comcode HTML Whitelist and Member Filedumps

December 15, 2026 Central. Four fresh Core alpha.31 copies installed the three signed Hub alpha.109 packages. Each PHP-FPM version (8.2.36, 8.3.37, 8.4.28 and 8.5.13) passed nine HTTP 200 requests including three installations, private session setup and five workflow requests. All 124 package files matched after testing on each copy. No new PHP diagnostics, stack traces or stderr appeared. Private database shutdown and socket removal were confirmed.

- [Buildr](probes/buildr-installed.php) exercised two synthetic players, movement, health, inventory, messaging, room and inventory templates and a 250 by 160 GD map. The default world, points fields and charge and gift counts were preserved. This excludes purchases, portals and full gameplay.
- [Comcode HTML Whitelist](probes/whitelist-installed.php) checked literal and regex rules, unlisted markup, ordinary Comcode, native filters and guest-source parsing with a private administrator session. The test restored the packaged configuration. The shared site's local configuration remains untouched.
- [Member Filedumps](probes/member-filedumps-installed.php) ran a baseline and two passes over synthetic files, checking sort order, sizes, encoded paths, profile tabs, member links and metadata. The known nested description and direct block behavior remain under #176. This did not exercise real member files, upload, download or deletion.

## Reproduction

Follow the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix `worldb`, the [fixture](probes/world-109-installed.php) and [driver](probes/world-109-installed.py). The driver copies the three linked probes from this checkout. Keep all output private. After shutdown run `python3.11 probes/verify-points-109.py "$W" world`.

The excluded PHP 8.2 pilot failed a snapshot comparison before creating any member files. Reading points for all fixture members before taking the baseline stabilized the comparison without relaxing any checks. The passing batch used four new copies. No shared changes or product fixes.
