# Shared alpha.31 and published addon replay - December 14 Central

The owner completed the [verified Core upgrade](php-w16-published-2026-12-14.md), cleared caches and kept the site closed. The shared version marker and installed sources/upgrade.php, addons2.php, permissions.php, mail.php and version2.php matched the published upgrader.

## Installed inventory and preservation

- Of 6,265 payloads, 5,468 matched exactly. Seven .htaccess files matched after CRLF normalization. Of the other 790 absent files, 789 were located in retained bundled addon archives. There were 366 exact matches, 419 line-ending differences and four other differences. The Supermembers module was absent from both locations. Tickets and Supermember Directory were uninstalled. [#277](https://github.com/jlverhagen/composrcms-v10-extended/issues/277) records the stale Tickets code and other discrepancies. No reinstall or archive rewrite.
- The private post-upgrade Virtualmin MySQL backup passed gzip validation. Relative to the retained newsletter backup, all 243 table names and engines and the addon, module and incoming upload inserts matched. All 33 pending paths were present in the dump and all 33 files matched their saved bytes. Protect them before further uploads.
- All 761 retained fixtures were present. The same 13 line-ending differences matched the published Core files. The newer gallery manifest, all 86 getID3 files and all 17 Trickstr files passed. Seven monitored shared logs showed no growth during the inventory window.
- After the block update below, 68 of 101 selected addon payload sets matched fully. There were 28 sets with no files and five partial or differing sets. File presence alone cannot prove installation because addons share paths. Of 4,689 payload references, 3,079 matched, 1,607 were absent and three differed. The latter represent two files, the local Comcode whitelist and the float override shared by Data Mappr and User Mappr. Preserve both. Facebook Support, User Mappr and NuSearch had incomplete file sets. Leave the held indexer absent.
- Private evidence under installed31 in the active audit workspace includes the backup and before/after inventories. Post-update inventory JSON SHA-256 is 1c79e50c29809ea10b9f453d214a0f6a97b7515fe141554553d29a4833bfadad.

## Published alpha.109 replays

Used [published TARs](php-w16-alpha109.sha256) verified against the signed catalogue at Hub 120fdefffdd36eb8e8fba8bd207acca5f89cd43f. Each row ran once on each of PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13 in separate disposable copies of the stopped W16 upgrades.

| Group | Addons | Requests per PHP | Installed files per PHP |
| --- | --- | ---: | ---: |
| display31 | Content Read Tracking, LESS, Sortable Tables | 5 | 103 |
| synd31 | Image Syndication, Gallery Syndication | 5 | 61 |
| articles31 | Free Article Import | 11 | 3 |
| mail31 | Better Mail | 6 | 229 |

All 108 requests passed. The importer covered four expected invalid-input responses per runtime. Checked repeated reads, compiled LESS, blank CSV lines, missing and cyclic gallery references, cached synthetic article imports and 24 loopback SMTP deliveries. No provider calls or external mail. Cloudinary was omitted.

## Shared Sortable Tables

The shared block matched the signed alpha.108 payload exactly (9b8ad3317a9d588dd47da68a5589cbbd6bf3a14995aa07fd584af16d60155965). With owner approval, retained stock108.php privately and atomically replaced only sources_custom/blocks/main_sortable_table.php with the alpha.109 file (b6c3d5754704f21936d588f9ede83fed499a2f18161b2c8523f4d211e9d82393). Owner, group and mode remained composr:composr 0644. All 13 payload files now match.

Four additional disposable copies ran the display group with the actual shared PHP file loaded by absolute path and confirmed by ReflectionClass. Cold and warm calls checked quoted commas, blank and uneven rows, excess values and synthetic database output. All 20 requests passed. This covers server-side rendering in private CMS contexts. Browser sorting and shared database writes were outside scope.

Across 20 copies and 128 requests, no new PHP diagnostics, FastCGI stderr or stack traces. Each CMS log retained its protected 17-byte header and each private database stopped with no sockets remaining.

## Reproduction

Run [the adapter](probes/w15-published-109.py) with an empty private directory. Provide the four generated groups with signed/ pointing to the alpha.109 TARs. Use the [private setup](php-w15-early-2026-12-14.md#private-installs) with fresh-roles-NN-quick-w16 as the stopped source and GROUP-NN-pub109 as the new copy. Use the sibling Hub checkout pinned above. Install fixture.php as private site/check.php and invoke run.py from a separate results directory with the copy root, PHP digits, Core root and group directory. Keep networking disabled except private loopback for [Better Mail](php-w15-better-mail-cloudinary-2026-12-14.md). For the second display pass use suffix shared109 and replace the block require_code call with the verified shared file and reflection check. Never expose these fixtures through the public site.

W15 remains open. Do not infer provider acceptance, restore excluded addons or restart the held NuSearch indexer.
