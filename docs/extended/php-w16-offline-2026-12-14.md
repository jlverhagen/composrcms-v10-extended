# W16 offline candidate - December 14 Central

Pinned Core 070461be79ae33c1124fe317465224f19bdcc211 and Hub 60654b455f592624964a41030970ec11eda9968c. The private build directory is w16-070461be under the active audit workspace. Keep the previous offline31 evidence. The same alpha.31 version was used for both builds, so distinguish them by commit and digest. Only the new candidate contains the FTP staging fix.

## Frozen package results

- The [five Core digests](php-w16-070461be.sha256) matched across PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. The SHA-256 of SHA256SUMS is f75eb969e869a46d24bca17501a1a87c86a02a2568b2c1ad395e30d9e1dd1ba8. Each runtime passed 12 publisher tests, 10 extraction controls, format and integrity verification and the native 57-file Newsletter archive check.
- Each fresh payload has 6,266 files. The upgrader omits the runtime error log and contains 6,265 files. There are 6,265 integrity entries and seven catalogue enforcement entries. Relative to the previous offline manual ZIP, there were no path changes. Only sources/upgrade.php and data/files.bin changed.
- The other five source changes since 892e916f belong to free_article_import, sortable_tables, gallery_syndication and better_mail. All 101 selected addon TARs and 4,689 payload files matched on each runtime. The stock CMS reader compared every file to Core, including each registry. All 118 entries remain accounted for, with 16 exclusions and one deferred addon. The #152 test deferral does not change the selection.
- The unsigned addon candidate uses the provisional tag addons-2026.12.1-alpha.109. The SHA-256 of catalogue.json is e6331c81ffc86beeb0582857ea0a473f5aec75a077c52e1fc6b8e55351c83c8e. The 104-entry addon SHA256SUMS digest is 98dcc06b7b3f516aff637d87543dbd05bc6747ccb15dc6e8fe415de5e9eefb5a. All four runs used one checkout and issue timestamp. File timestamps and catalogue freshness can change on rebuild. Never publish this unsigned catalogue as trusted data.

## Installed checks and recovery

Both installers passed ten setup steps and two startup requests on all four runtimes, 96 responses across eight new sites. All had the established 206-table inventory, 77 config rows, one fixture administrator, 119 addons, 119 modules and the protected 17-byte log header. Installed sources/upgrade.php matched Core. The first verifier started before the final database socket closed. The repeat passed every copy after shutdown without modifying the installations.

Replayed [private FTP extraction](php-upgrade-ftp-2026-12-14.md) with the extraction source taken from the new upgrader and subsets staged from the rebuilt archives. All 64 cases passed, including 32 preserved, 12 initialized and 20 correctly absent logs. Each server confirmed three completed log uploads. This does not constitute a full upgrade.

Verified the retained GitHub alpha.30 release, before30 backups and earlier private alpha.31 sums. Restored each W12 alpha.30 file backup to a new fresh-roles-V-quick-w16 directory. All 6,306 file hashes per copy matched. Both database imports in each new private instance dumped byte-identically to the original locked backup. All four instances stopped. These pre-upgrade checks preceded the separate replay below.

## Approved offline upgrade replay

The four new disposable restores ran the [rebuilt upgrader](php-w16-070461be.sha256) with SHA-256 50531752cf29f7dbdfd7a849530afe7c20216ed14b4bc7f70225dfadf192d6a1. PHP 8.2 passed first, followed by 8.3, 8.4 and 8.5. Each completed 70 HTTP 200 responses through private FastCGI, including 63 extraction batches, database upgrade, cache clear, integrity scan and cold and warm closed-site requests. All 280 responses had empty stderr. No PHP diagnostics, stack traces or verifier exceptions appeared.

File changes totaled 28 on PHP 8.2 and 26 each on PHP 8.3–8.5, including caches. The eight non-cache changes on each copy matched the package, as did all 18 Extended entries. The configuration file, protected log, custom marker and float override were unchanged. The integrity scan retained the baseline unknown files and only the expected override. All 206 table names and engines, 119 addon rows, 119 module rows and 78 existing configuration rows survived. Only tasks_background was added, set to zero. Private services stopped and the independent verifier rehashed all installed files.

To reproduce, use the [W13 procedure](php-w12-w13-2026-12-14.md) with new verified fresh-roles-NN-quick-w16 restores and the original w12c baseline evidence. Run [w16-prepare-upgrade.py](probes/w16-prepare-upgrade.py) with an empty private upgrade31 directory under the candidate root. Use its run.py and verify.py in place of the W13 scripts, with the candidate root as the build argument. This pins the new digest, reads packages from build/NN/release and requires a clean pass even on PHP 8.5. Preserve the original copies and all private logs.

## Remaining acceptance and build reproduction

Use private detached clones named core and hub at the pins above. Run the [Core verifier](probes/consolidated-release-verify.py) with absolute paths and version 2026.12.1-alpha.31. Run the [addon matrix](probes/w16-addon-matrix.py) from their parent with Python 3.11 and jsonschema, then the [stock reader](probes/w16-addon-reader.php) with the Core directory and matching addons/V as arguments. Use the [W01 setup](php-w01-2026-12-14.md) with the new version assertion, run 16 and the new source as candidate. Keep logs and databases private.

[W16 publication](php-w16-published-2026-12-14.md) passed on PHP 8.2–8.5. Core alpha.31 and Hub alpha.109 are published. Both pilots and the canonical feed verified 101 addons and 4,689 payloads. There are 16 exclusions and one deferred addon. #274 is included. The closed shared site remains on alpha.30. The matrix has 60 passes and four W15 cells still open. Keep #36 open and NuSearch held.
