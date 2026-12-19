# Core #60 - Shared NuSearch fallback acceptance

19 December 2026, Central time. This completes the shared retest requested in [private acceptance](nusearch-60-private.md) after the [alpha.40 duplicate results](alpha40-shared-acceptance.md).

## Release verification

[Hub PR 132](https://github.com/jlverhagen/composrcms-v10-extended-hub/pull/132) pinned Core cfffdad7. [Run 138](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50530694552) passed the PHP 8.2-8.5 matrix, publication inputs and reproducibility checks and published [addons-2026.12.1-alpha.138](https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/tag/addons-2026.12.1-alpha.138) at 8b6b0f83.

All 101 TARs matched a clean rebuild using CI checkout permissions and the release digests. The two generated catalogue files differed from the local build only in issue and expiry times. The mirror matched the rebuild and the direct NuSearch download. [Canonical renewal 50](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50531379089) synchronized both Hub branches at 02d4b04. Core alpha.40 verified all 101 package URLs and hashes in each of the three signed catalogues on PHP 8.2, 8.3, 8.4 and 8.5.

## Shared test

Only `sources_custom/hooks/modules/search/comcode_pages.php` changed in the reviewed file payloads since alpha.136. The eight active NuSearch files matched stock before the update. The cron hook was absent. After backing up the original override outside the web root, we linted the replacement on all four PHP versions and atomically replaced that one file from the verified TAR, preserving ownership and mode. Installed Git blob f7c64f2a. No full addon extraction or content edits.

Signed-in administrator, descending add_date, maximum 20. Before replacement, warm `café` returned eight entries for four destinations. After replacement, two consecutive requests and a final replay after the other controls each returned four unique destinations in the same order.

| Offset with limit 1 | Zone | Page |
| --- | --- | --- |
| 0 | adminzone | w15-whitelist-1206 |
| 1 | adminzone | w15-flip-1206 |
| 2 | adminzone | w15-columns-1206 |
| 3 | root | audit-alpha22-php82 |
| 4 | none | No result |

All offsets reported four total. Quoted `"café"` and Boolean `+café +fixture` returned the same four pages. Literal, quoted and Boolean News searches each returned only the expected alpha22 PHP82 news fixture R2. Neither search type returned a match for `eacute`.

The site stayed closed, the indexer hook stayed absent, and the NuSearch page index remained empty. CMS, PHP and web server error log sizes and modification times were unchanged. This verifies the installed fallback. Populated NuSearch indexes, live reindexing and production-scale performance remain outside this shared pass.
