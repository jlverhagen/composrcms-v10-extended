# Legacy addon archive follow-up and private alpha.33 candidate

December 16, 2026. [Core 84537a1c](https://github.com/jlverhagen/composrcms-v10-extended/commit/84537a1c68247a96cd398ba1a6a5301adc710e54) extends the [initial Tickets repair](php-retained-addon-277.md). This supersedes the earlier provenance assessment for #277. The shared site remains closed on alpha.32. No shared archive, registration or indexer change. No release published.

## Provenance

The earlier checkout was shallow. An independent bare checkout of the audit branch at 1b5758e6 contained 4,913 reachable commits. Compared with tag 10.0.52 (1661babe24e30fcbbcc37cacffa4e6343a953440), all existing non-metadata members of the five TARs matched after CRLF normalization. The Collaboration Zone archive also matched all 37 files.

| Bundle | Stock payload files present | Action on the private copies |
| --- | ---: | --- |
| Recommend | 19 | Refresh pages/modules/recommend.php including five CSV escape arguments |
| Failover | 2 | Refresh data/failover_script.php including HTTP response header handling |
| Installer | 20 | Refresh themes/default/templates/INSTALLER_STEP_2.tpl to remove the old newsletter form |
| Tickets | 49 | Refresh sources/tickets.php including the null-key fix |
| Supermember Directory | 8 | Restore collaboration/pages/modules/supermembers.php inside the archive |

Both the original and current Supermember Directory registries list the missing module. Its SHA-256 after CRLF normalization is 90328c91e1cdc6fb3ae61a0506e317cfad879e16c9ddb549e8d84e96734fff6e in both revisions. The original omission's cause was not established. The new check requires the specific addon name, the matching eight-member stock fingerprint, an incoming ownership declaration and the supplied file. There is no general missing-file heuristic. The new header uses the installation's account. The four historical replacements require the known path and addon with a matching legacy hash, or the existing pre-upgrade integrity check. The CMS CRC ignores whitespace. Keep the verified backups.

## Private tests

On PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 the [offline replay](probes/legacy-replay-277.php) selected 51 of 78 TARs with current bundled registries. Each run changed exactly five duplicates, preserved the other 46, left 27 outside scope, verified five backups and repeated without changes. The [independent comparison](probes/legacy-verify-277.py) matched all repaired payloads with the published alpha.32 package after CRLF normalization. [Generate preservation cases](probes/legacy-controls-277.py) and [run the controls](probes/legacy-controls-277.php) for changed payloads, extra or missing members and unrelated metadata. All 32 controls passed. Shared SHA-256 checks on all 78 original archives still matched.

| Private PHP-FPM series | Requests per version | Total |
| --- | ---: | ---: |
| [Tickets regression](probes/retained-addon-277.php) with the new candidate | 10 | 40 |
| [Five-addon installation](probes/legacy-reinstall-277.php) with published alpha.32 input | 12 | 48 |
| [Two-pass extraction](probes/legacy-handoff-277.php) with private alpha.33 input | 13 | 52 |

All 140 requests passed. All 12 databases stopped, no sockets or PID files remained, request stderr was empty, CMS error logs retained their headers and per-copy PHP logs showed no errors. Two development pilots are excluded. One fixture variable collided with the extraction loop and a comparison initially expected the CLI checkout owner in a new PHP-FPM TAR header. The final check verifies that header's UID/GID against the actual site owner and checks the rest of the bytes except its checksum.

## Reproduction and release limits

Use an isolated work directory with candidate.php from the pinned Core sources/upgrade.php, upgrade.tar from the published alpha.32 CMS, and originals containing the retained TARs and installed files.bin. Run the CLI scripts with the Core checkout argument, then the Python comparison. Use the [private setup](php-retained-addon-277.md) for each new copy. Use points31-NN-legacyreplayc for the [five-addon driver](probes/legacy-reinstall-277.py) and points31-NN-legacyreplaypkg for the [handoff driver](probes/legacy-handoff-277.py). Supply the absolute private work directory as the third driver argument after the copy path and NN. Only use the verified test archives. Keep private data off the web.

The [offline package verifier](probes/consolidated-release-verify.py) used Core 84537a1c68247a96cd398ba1a6a5301adc710e54 and Hub 8808420ad0d76edd7f2b71e13592b3ca9cdc47d7 with version 2026.12.1-alpha.33. All four builds matched. SHA256SUMS has digest 230cb9577c8d24a88058876ea0921c905160b838e3997752f4312873fb48ca44. The CMS SHA-256 is 0b8edc080d1eabe354b78d3dc9dfa999c08db4d11b8187fd16573ba3a7a68533. Its 6,265 paths match alpha.32. Only sources/upgrade.php, sources_custom/extended_version.php and data/files.bin changed.

For the handoff series replace upgrade.tar with the private alpha.33 CMS. The old direct extraction pass installed the three changed files but left all five archives untouched. A fresh request running the packaged upgrade source against the same input refreshed all five while keeping the addons uninstalled. The five subsequent reinstalls matched the target bytes and the Supermembers module registered. These are isolated extraction-loop and CMS tests. They do not cover the complete browser upgrader, public release verification, or a shared second pass. Keep #277 open through those checks.
