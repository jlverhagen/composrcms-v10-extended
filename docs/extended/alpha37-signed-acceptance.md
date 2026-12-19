# Consolidated signed package replay

December 18, 2026 (Central)

[Core alpha.37](https://github.com/jlverhagen/composrcms-v10-extended/releases/tag/2026.12.1-alpha.37) was built from [2d3426e1](https://github.com/jlverhagen/composrcms-v10-extended/commit/2d3426e1aa2cb05af26c46728b271183cb908d56). All five SHA256SUMS entries passed. The package verifier passed with PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. It found 6,266 Core payload files and 6,265 upgrader and integrity entries.

The [Hub build](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50408345905) targets [857b41a0](https://github.com/jlverhagen/composrcms-v10-extended/commit/857b41a0e953bdaaf9ef6d0a1a1114a5399a3315). Its only changes from the Core release tree are the non-bundled Mentorr override and its regression probe. The first review run exposed stale cached totals. The override now invalidates both recipients' totals and caches the field actually written. The unchanged Core parity test and updated cache checks passed 1,176 assertions per PHP version. The Hub tests retain the original nine historical avatar failures with the previous probe and exercise 60 current Unslider initializers. Six combinations with empty page lists produce no script.

Use Core alpha.37 before the updated Group Avatars addon for the tooltip permission check. Review Group Points one-off amounts before the first daily run. Each eligible existing member can receive the configured permanent gift once per group.

## Signed distribution

The first publication attempt hit an intermittent PHP 8.3 Password Censor round-trip failure and two stalled GitHub checkouts. The full retry passed on the same commit without changes to those tests. The [alpha.128 prerelease](https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/tag/addons-2026.12.1-alpha.128) contains 101 reviewed TARs. All 104 SHA256SUMS entries matched. Comparing member files other than addon.inf with alpha.117 identified 14 changed addons and 87 unchanged ones. The release catalogue.json remains an unsigned build candidate.

The GitHub and mirror pilots both approved 101 entries. The released Core verifier checked both signatures with the pre-existing public key on all four PHP versions. Both maps of addon IDs to SHA-256 matched the downloaded archives. Installation used these verified GitHub pilot archives.

Two canonical downloads timed out on separate attempts (Related Members and User Simple CSV Sync). Both individual retries matched their archived bytes. The same locked publisher with temporary curl stall retries completed. A normal service rerun succeeded with both pilots and the canonical snapshot unchanged. [GitHub renewal](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50410877055) advanced both Hub branches to [f720a54f](https://github.com/jlverhagen/composrcms-v10-extended-hub/commit/f720a54fcf7d2c184dbcedb2580d5755e7131604). Core verified the published canonical signature on all four PHP versions. The canonical selection, release pin and all 101 digests matched. All eight installation TARs matched the final canonical archives byte for byte.

| File | SHA-256 |
|---|---|
| addons.json | `a28fbf4bf2e4660ebdb5f8018bef1d2f12451ce59d7a4c322e84f7eea8912209` |
| show_group_avatars-10.x.tar | `0f18db1c6a7387d06d6b2772cf7c0f1a0d66b00cf940287c6a8d01c3459a89aa` |
| unslider-10.x.tar | `04d7d5e41cde25bcb485aa6809d847caab4fdfd98b4fe3802e06b02c0478ed3f` |

## Private installation

Eight disposable copies used the full alpha.37 upgrader file payload over stopped alpha.30 role fixtures. This exercises released runtime files and installed addons. It does not test interactive upgrades or database migrations. Each site used a private MariaDB socket, network-isolated FPM and database processes, disabled mail and disabled cron. The [avatar driver](probes/avatars-206-installed.py) compared the shipped member_tooltip.php with the reviewed source instead of overwriting it. The [Unslider driver](probes/unslider-package.py) and role checks used the installed assets. No shared CMS installation, account or scheduler changes.

| PHP | Avatar requests | 200-row render | Unslider install and stock | Unslider access and cache |
|---|---:|---:|---:|---:|
| 8.2.36 | 16 | 15.07 ms | 2 | 9 |
| 8.3.37 | 16 | 14.53 ms | 2 | 9 |
| 8.4.28 | 16 | 14.47 ms | 2 | 9 |
| 8.5.13 | 16 | 13.19 ms | 2 | 9 |

[Group Avatars](group-avatars-acceptance-206.md) matched both installed files. Each single timing covers a requested limit of 500 with 205 synthetic members. The page and live dispatcher returned the two expected members, denied access after revocation and restored both cards when allowed. Chrome on the PHP 8.5 bridge showed the correct member on hover, keyboard focus and target switching. Escape, blur and pointer departure left no stale card.

[Unslider](unslider-229.md) matched all 17 installed files per copy. All six stock slides rendered. Role, zone, draft, grant, revocation and cache checks passed. The local browser fixture used the installed JS and CSS with the fixture's CSS substitutions. Chrome passed nine synthetic media and gesture checks with reduced motion and nine with motion enabled. Physical touchscreen testing remains open for #229. No remote media or external avatar requests were needed.

Both browser bridges exited successfully. All eight CMS error logs retained their 17-byte headers and no test sockets, PID files or port 18884 listener remained. The stopped copies were retained.

## Shared site after the operator upgrade

December 18, 2026 Central. The operator installed alpha.37 and cleared caches. The dashboard showed alpha.37 and no newer release. The signed-in homepage showed the special access notice. The anonymous homepage returned HTTP 200 with the maintenance notice and the closure setting was enabled. The read-only Extended repositories page verified 101 entries for each pilot. CMS, PHP and web error logs showed no new entries during the upgrade and checks.

The 6,265 upgrader paths reconcile to 5,468 exact matches, seven .htaccess files differing only in line endings and 790 absent files listed by omitted optional addons. None of those omitted registries was registered in the site's addon table. The Core tooltip hook matched alpha.37.

The following comparison covers payload files other than addon.inf for addon IDs in the reviewed catalogue. It does not use the generic version 10 label as proof of an update.

| Installed state | Count | Details |
|---|---:|---|
| Matches alpha.128 | 53 | All expected payload files matched |
| Matches alpha.117 with changes available | 10 | browser_detect, calculatr, disastr, downloads_carousel, extended_media_rendering, giftr, google_search, group_points, mentorr, show_group_avatars |
| Differs from both sets | 6 | charity_banners, comcode_html_whitelist, data_mappr, external_db_login, nusearch, pointstore_to_main |
| Unregistered | 32 | Includes unslider |

Preserve differing files and disabled hooks pending review. The older Extended Media Rendering installation still has the CNN renderer. Plan explicit retirement of obsolete files when updating. The two configured one-off groups had no current qualifying memberships at inspection. One group had no primary or secondary membership rows and the other group no longer existed. No awards were run. Recheck before enabling updated Group Points because membership may change.

No shared addon installation, edits, scheduler changes or cleanup were performed. Signed #206 and #229 acceptance above remains specific to the disposable installations.

## Shared Hub alpha.128 update and acceptance

December 18, 2026 Central, after the inventory above. The operator approved updates only for the ten installations matching alpha.117. A private file backup covering the CMS except the separate distribution mirror and a table-locked site database dump passed compression and checksum checks. All 92 old payload files matched their backups, the prior release and registered ownership. The six differing installations were outside the write set.

Core verified the canonical catalogue using the pinned key. Staging checked the ten TAR digests and linted changed PHP on 8.2–8.5. The in-place update replaced 20 files with per-file atomic renames, retired the CNN PHP hook, template and language file, and retained the remaining 69 files. It updated the two changed descriptions, ten installation times and three retired ownership rows. No addon uninstall or recreation of points tables was needed. All 89 resulting files matched the signed payloads. All 60 protected paths retained their prior contents or absence. The new inventory was 63 matches, six preserved exceptions and 32 unregistered packages.

The CMS reported success clearing the block, language and template caches. The signed-in addon manager showed all ten installed. The Usergroup point assignments and Gifts screens opened without submitting forms. Both repository pilots verified 101 addons. The dashboard reported alpha.37 and no newer release. A separate anonymous request returned the closure notice. CMS, PHP and web error logs showed no new entries. The two bonus rows and empty one-off ledger were unchanged. No shared payout, external provider test or scheduler change was performed.

Network-isolated CLI checks used copies of the 89 installed files over the released Core payload. The nine other addon probes passed on each of PHP 8.2–8.5. The historical group-points-isolated.php probe stopped at its cache hit assertion on all four versions. Its mock counts every stock call and expects the override to bypass stock on the second call. The [current implementation](group-points-159.md) delegates gross caching to stock and applies credits separately. Both current #159 probes (group-config-159.php and points-cache-159.php) passed on each PHP version. The historical probe remains unchanged. These isolated tests do not exercise live gifts, purchases or external media.

## Shared follow-up for the six differing installations (2026-12-18)

Reverified the signed alpha.128 catalogue and the four target archive hashes. A fresh site backup (excluding the release mirror), locked database dump, registry snapshot and individual file originals were retained privately. Both compressed backups passed integrity and SHA-256 checks. The installed target files matched alpha.111 before replacement, with the NuSearch cron hook already absent.

- Charity Banners, External Database Login and Pointstore to eCommerce now match all 35 package files. Updated the three installation timestamps. The native main_buttons upgrade from 2 to 3 changed only the GNU.gif path across 17 button records. Rendering populated the parsed caption cache. The served GIF matched the installed file.
- Only data_custom/search_test.php changed for NuSearch. The old held indexer differs from the signed copy. Both are preserved outside cron discovery. Indexing remains paused and the NuSearch registration was left alone.
- The Comcode whitelist and Data Mappr float field override retained their exact bytes. The final inventory showed 66 current, 32 absent and three expected differences (these two overrides and the absent NuSearch hook).

On PHP 8.2 through 8.5, the shared CLI rendered the button block with one GNU.gif reference, returned no login decision for the cookie bypass and listed zero enabled custom and permission products, matching the database. The isolated NuSearch access probe passed 36 cases across those versions, stopping before warmup. No benchmark, indexer, external authentication, purchase or permission grant ran.

Cleared only the block cache. Admin Zone showed all six installed, both repositories verified 101 addons and the dashboard reported alpha.37. The signed-in homepage showed special access and the anonymous homepage returned the closure notice. The closed flag remained set and CMS, PHP and web error log sizes stayed unchanged.
