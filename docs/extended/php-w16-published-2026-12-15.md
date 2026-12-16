# W16 published package acceptance, December 15 Central

[Core 2026.12.1-alpha.32](https://github.com/jlverhagen/composrcms-v10-extended/releases/tag/2026.12.1-alpha.32) and [Hub addons-2026.12.1-alpha.111](https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/tag/addons-2026.12.1-alpha.111) are the paired prereleases. The shared site remains closed on alpha.31 with the two previously authorized overrides. No shared upgrade or addon refresh was performed.

## Core

[PR #278](https://github.com/jlverhagen/composrcms-v10-extended/pull/278) merged audit 2f28d06c737c9c6ca5c62044ca47b48edb4a9e3a into release as ac063cc667fefa046680510539c724ff6de7bb45. Both trees were 5e50fb500e238b99860db7d45d8c02743e3204d2. The [Core workflow](https://github.com/jlverhagen/composrcms-v10-extended/actions/runs/49720982769) passed. All six GitHub assets and all six public mirror copies matched the [private release](php-w16-2f28d06c.sha256) byte for byte. SHA256SUMS has digest dc9ebe9ccf737b156919926c06308ffcb88847aecf4081957a749febeda159f3. Compared with alpha.31 the manual ZIP retained its paths. Only the Shoutr source, zone sitemap hook, version marker and integrity inventory changed.

The private workspace is w16-2f28d06c. The [Core verifier](probes/consolidated-release-verify.py) produced identical release hashes across all runtimes. Each fresh install had 206 tables, 77 config rows, a fixture administrator, 119 addons and 119 modules. Both installer forms completed 12 requests apiece. The initial independent verifier ran while the last database was still shutting down. Once stopped, all eight installs passed verification without rerunning installation. Four new copies restored the retained alpha.30 W12 file and database baselines, then exercised the frozen alpha.32 upgrader. Each passed the 70-request W13 procedure including inventory and closed-site startup. No shared data was imported into the test site.

| Runtime | Fresh requests | Upgrade requests | Published addon payloads | Signed sources | Negative checks |
| --- | ---: | ---: | ---: | ---: | ---: |
| PHP 8.2.36 | 24 | 70 | 4,689 | 3 | 12 |
| PHP 8.3.37 | 24 | 70 | 4,689 | 3 | 12 |
| PHP 8.4.28 | 24 | 70 | 4,689 | 3 | 12 |
| PHP 8.5.13 | 24 | 70 | 4,689 | 3 | 12 |

The [private FTP extraction controls](php-upgrade-ftp-2026-12-14.md) used the new published package subsets and the actual upgrader source. Each isolated instance passed 16 cases and 107 assertions with three completed log uploads. All instances stopped. These 64 cases supplement the 96 fresh and 280 upgrade responses.

## Hub release correction

I published alpha.110 before comparing its embedded reviewed Core pin with the actual source commit. The package sources were correct, but the old 0a6a5c7d review pin disqualified the release from signing. The [superseded release](https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/tag/addons-2026.12.1-alpha.110) retains its original assets. Neither approved pilot nor the signed canonical feed used alpha.110.

[Hub f7a93875](https://github.com/jlverhagen/composrcms-v10-extended-hub/commit/f7a93875cb1b1b00f2d6cd86b3f79177ce904eac) updated the selection pin, evidence and limitations. The corrected private build passed the operator's validate_candidate check before [alpha.111 publication](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/49721619984). Both Core pins now equal the Core release commit. For future releases run this check before submitting the draft for publication.

All 105 assets matched GitHub's digests, including 101 TARs. The published SHA256SUMS digest is 50af45923b0c17bbb0e804d9f121d6a609c80eb79742f90028f0e3a4c0fa75f2. Normalizing only mode, owner and group IDs, mtime and header checksums yielded identical TAR bytes across all 4,790 archive entries. The [stock reader](probes/w16-addon-reader.php) verified 4,689 payload files against Core on every runtime. Changes from the previous payload set are limited to Install Profile Generator, NuSearch and Related Members. Keep shared NuSearch indexing paused under #184.

## Signed catalogues and rollback

The locked renewal service approved both pilots and published a signed snapshot. [Canonical workflow](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/49722138803) advanced main and audit/installer-package-verification to 8808420ad0d76edd7f2b71e13592b3ca9cdc47d7. Only the two signed manifest files changed. The release catalogue is unsigned input. Use the signed sources for installation.

| Source | Entries | Manifest SHA-256 |
| --- | ---: | --- |
| extended-github-pilot | 101 | b295c4f3be01c16fcb47ffaa9c9bd9af5c54690f0e34022de852e9bd0f597dcd |
| extended-mirror-pilot | 101 | d65f6412805153dec64e488fef4f63e15d52d7b89ad06b25134cf28f84893cb0 |
| extended-hub | 101 | cc7ad568212d56fa4857000a99153573b738610dcb99faf02303b9d198475033 |

All 101 TARs retrieved from the public mirror matched GitHub byte for byte (176,649,216 bytes). The immutable signed commit matched the public snapshot. The first read of raw main still returned the old alpha.109 pair. After cache propagation the normal main URLs matched the signed commit and the full native verification passed again. The [native feed verifier](probes/w16-published-feeds.php) checked each source, URL and hash, and rejected modified bytes, wrong source, disallowed key and expiration boundary on all four runtimes. The previous alpha.31 Core and alpha.109 Hub asset directories passed their full checksum lists. Preserve previous restore evidence, signed high-water records, local variations and pending uploads.

## Read-only shared preflight

The upgrader contains 6,265 files. Existing target files had the expected owner and owner-write bit. The shared sitemap hook matches alpha.32 and Shoutr matches alpha.31. The generator already matches alpha.111. Related Members has one changed file still at alpha.109. NuSearch has seven changed files still at alpha.109 and the intentionally absent cron indexer. Do not restore the indexer during refresh. Keep local Comcode HTML Whitelist and Data Mappr variations. The account had approximately 3.9 GiB of quota available at the check. Recheck capacity before backup and shared upgrade.

## Reproduction

Run [verify-w16-32.py](probes/verify-w16-32.py) with Python 3.11, passing the downloaded Core directory, mirrored Core directory, downloaded Hub release directory and reviewed-addons.json at f7a93875 in order. For the private build use the [existing matrix](probes/w16-addon-matrix.py) with the alpha.111 tag and the release and Hub commits above. Follow the [prior feed procedure](php-w16-published-2026-12-14.md) with the new tag, retaining all rejection controls. The [W15 decision](php-w15-decision-2026-12-15.md) covers cumulative PHP results. W16 does not certify an in-place shared upgrade or resolve separate functional issues.
