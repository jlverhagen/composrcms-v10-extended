# Health Check #161 shared acceptance, 2026-12-19

Core 2026.12.1-alpha.39 with the Admin Zone recovery fix and Hub addons-2026.12.1-alpha.136.

## Change and rollback

Verified the signed GitHub pilot, mirror pilot and canonical catalogue against the trusted key and all 101 archive hashes. The health_check-10.x.tar SHA-256 was `02d82c5cad7ff6b595d52cd6a9ed21b16b536da466fe7381d834b47f7ad0d902`.

Backed up all 72 files, site configuration, addon registration, 72 file registrations, zero dependencies and six stored hc_ options outside the document root. Replayed the exported rows into temporary tables and compared them with the originals. Rehearsed update and rollback on a private copy and checked both sets of hashes. Retained the verified backup and rollback script privately.

Both versions register v10 with identical file lists. Replaced only the 11 changed stock files in place, with no uninstall or migration. All 72 files matched the signed package and retained site ownership and mode 0644. Registration, configuration, both Custom Ratings files, whitelist and Data Mappr override remained unchanged.

## Signed-in Admin Zone

Selected only the following Upkeep sections. The final run recorded 20 passes, zero failures and zero skips.

| Section | Passes | Observation |
| --- | ---: | --- |
| Composr version | 1 | No newer eligible cached release for alpha.39 |
| Extended updater | 17 | Runtime, components, TAR support and working directories passed |
| Signed addon catalogues | 2 | Each source verified 101 entries |

The initial version check correctly skipped a 1,437-second-old cache file. The dashboard block permits 180 minutes of caching while the release snapshot expires after 15 minutes. Loading the dashboard once with cache_blocks=0 refreshed the snapshot. Re-running the same selection passed without changing persistent cache settings.

Completed the manual refresh check separately. The last pilot renewal and GitHub mirror service runs both exited successfully. No new entries appeared in the application, PHP, PHP-FPM or web server error logs during acceptance. The site stayed closed and the NuSearch indexer remained paused. No scheduler changes or broader health scans were performed.
