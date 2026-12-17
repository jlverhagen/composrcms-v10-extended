# Shared Core alpha.34 post-upgrade verification

December 16, 2026. The operator completed the Core upgrade and cache clear. The Admin Zone reported 2026.12.1-alpha.34. The closed-site setting remained enabled. Both installed Core chat files matched the released source exactly.

## Release coverage

Rechecked the published upgrader digest against the verified release checksums. Compared each regular member with the same relative path in the installation or an uninstalled bundled addon TAR. As in the [legacy archive checks](php-legacy-archives-277.md), normalize CRLF to LF for the second pass.

| Location | Byte matches | Additional matches after line-ending normalization | Total |
| --- | ---: | ---: | ---: |
| Installed | 5,468 | 7 | 5,475 |
| Archived only | 371 | 419 | 790 |
| Total | 5,839 | 426 | 6,265 |

All 99 release members in the five previously repaired archives matched after normalization. Three additional copies in an older Extended addon browser test TAR differ from the release. The active versions of all three match exactly. Do not use the old test TAR as a source for repairs.

The dashboard and both verified repository views loaded without new entries in the inspected CMS, PHP or site error logs. Both the GitHub and mirror repositories showed 101 verified addons and listed Shoutr.

## Separate addon state at the time of the Core check

The shared upgrade did not update separately installed Hub payloads. All seven Shoutr files matched the previous stock alpha.33 source. The [alpha.116 package](shoutr-alpha34-hub116-2026-12-16.md) has six changed files. The installed CSS matches both.

Six other registered addons retained seven earlier stock files across charity_banners, external_db_login, nusearch, pointstore_to_main, related_members and top_posters. The NuSearch full-text cron hook was absent, consistent with the [earlier pause](php-w15-hub-111-installed-2026-12-16.md). Preserve that state when evaluating addon updates. No shared addon, scheduler, archive or chat data changes were made during these checks.

## Subsequent Shoutr update (#204)

The shared site stayed closed throughout the separately approved Shoutr update. The pre-update backup includes the installed files, chat state directory, seven chat tables and Shoutr registry records. All backup checksums passed after installation.

The Extended installer applied the signed Hub alpha.116 package and cleared the affected caches. All seven installed files matched the package byte for byte. PHP syntax checks passed on 8.2, 8.3, 8.4 and 8.5. The addon version remains 10. The installer retained the previous registry description, so we verified it against the archived stock hook and updated only that field. Its final hash matches the signed description.

The post-update chat dump and state files matched the backup. No test messages were posted on the shared site. The inspected error logs showed no new entries. A signed-out request returned the upgrade closure notice. See the [private acceptance results](shoutr-alpha34-hub116-2026-12-16.md) for interactive coverage.
