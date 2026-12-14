# Runtime error log preservation, December 14 Central

Core #269 and #36. The closed shared site remained on alpha.30. This extends the [alpha.29 browser upgrade](php-alpha29-upgrade-installed-2026-12-11.json) with private tests of addon selection, package contents and extraction. No release or code fix was required.

| PHP-FPM | Cases | Checks | Preserved | Initialized | Stayed absent | Additional CLI checks |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| 8.2.36 | 48 | 352 | 24 | 9 | 15 | 10 |
| 8.3.37 | 48 | 352 | 24 | 9 | 15 | 10 |
| 8.4.28 | 48 | 352 | 24 | 9 | 15 | 10 |
| 8.5.13 | 48 | 352 | 24 | 9 | 15 | 10 |

Each existing synthetic log retained its original inode and bytes, and accepted another entry. With the errorlog registry present, each installer supplied the exact 17-byte PHP return header for a missing log. Without the registry, extraction left a missing log absent. The dedicated upgrader intentionally omits this file, so it cannot initialize a missing log even with the registry installed. This result concerns extraction only.

All five alpha.30 release checksums passed. The four package variants were the manual ZIP, quick data.cms, full tar.gz and dedicated upgrader. The replay used bounded TAR subsets with original member contents and synthetic metadata. Each ran through immediate local writes, the queued standalone copier and the FTP branch with a local transfer double. The double replaced connection, transfer and permission calls for the log only. Registry staging remained local. No live FTP, credentials, full installer run or manual overwrite of an existing site. Keep #269 open for fresh installation and actual FTP coverage. W01 and W16 are still unpassed.

## Reproduction

1. Verify SHA256SUMS from the [alpha.30 release](https://github.com/jlverhagen/composrcms-v10-extended/releases/tag/2026.12.1-alpha.30). In a fresh private directory run [stage](probes/upgrade-errorlog-stage.py) with the release directory as its argument. Confirm standalone.php matches Core data/upgrader2.php. Read sources/hooks/systems/addon_registry/errorlog.php from manual.tar into registry.php and compare with Core.
2. Use the private [provider replay layout](php-w15-provider-2026-12-14.md) with four log-82 through log-85 copies. Start without a log, errorlog registry, errorlog addon TAR or exports/upgrade. Place the four TARs, standalone.php and registry.php above site, readable by the private worker. Place the [probe](probes/upgrade-errorlog-installed.php) at site/check.php. Never expose the probe on a web server. Send one direct FastCGI GET per copy with host w15.invalid, page=start, W15_PHASE=replay and no cookies. Use the isolated socket and disabled network and mail settings. Compare the [eleven protected table checksums](php-w15-profile-stream-2026-12-14.md) in before.db and after.db in each result directory.
3. The probe runs the pinned installed sources/upgrade.php section from addon discovery through extraction planning and writes. It omits later addon archive rewriting and the upgrader UI. The original pilot expected identical registry bytes to skip queued extraction. The queue includes the registry, so the corrected check validates that entry and its resulting bytes. Retain the pilot separately. Require DONE with 48 cases, 352 checks and three simulated transfers per version.
4. After shutdown run [verification](probes/upgrade-errorlog-verify.py) with the parent containing copies and the four result directories. Run [standalone controls](probes/upgrade-errorlog-isolated.php) with each PHP CLI, standalone.php and a new private output path. Existing, empty, absent, linked and ordinary file controls passed.

All four private databases stopped cleanly and 44 protected checksums matched. No new PHP diagnostics or stack traces appeared. Seven shared log windows stayed unchanged. The 761-file comparison retained only the 13 documented line-ending differences, and the newer block fixtures passed. Private evidence remains on the operator host.
