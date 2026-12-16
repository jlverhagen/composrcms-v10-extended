# Retained bundled addon refresh (#277)

December 16, 2026. The [alpha.32 acceptance](php-audit-decision-2026-12-16.md) found four stale or locally different members in the retained reinstall TARs. The active Core installation was unaffected. This is an upgrader source correction on the audit branch. No shared archive was replaced and no release was published.

## Cause and scope

The extraction loop filters the incoming registry list to installed addons before collecting work for the old TAR writer. As a result an uninstalled addon never entered that queue. Removing the filter would also restore files to the live site without their database installation.

The new pass inspects uninstalled bundled registries separately before extraction replaces the installed integrity inventory. It updates only existing members also owned by the incoming bundled registry. It ignores missing, symlinked, unreadable-as-TAR, ambiguous or unrelated archives and never queues these files for live extraction. It does not infer membership additions, renames or deletions. The existing installed-addon writer is separate.

A changed member must match the pre-upgrade CMS integrity CRC, or the exact known alpha.30 Tickets SHA-256 after CRLF normalization. The latter permits recovery even when the active integrity list has already moved on. CMS CRCs ignore whitespace and are a compatibility heuristic, not authentication or a guarantee of detecting every local edit. Review customized archives before upgrading. This code assumes the same trusted upgrade input as the existing upgrader.

Unchanged spans are copied byte for byte. Replacements keep the original header metadata except the required size and checksum. The temporary sibling must reopen with the same member paths and expected replacement bytes. A verified original remains alongside the TAR as NAME.tar.SHA256.bak. To roll back an archive while the addon is still absent, verify the backup digest against its filename and restore its bytes to the original TAR. This does not undo any later database installation. A dry run writes no replacement or backup.

## Installed tests

The [PHP fixture](probes/retained-addon-277.php) and [driver](probes/retained-addon-277.py) ran on fresh private Core alpha.32 role copies under PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. All four first reproduced the defect. All 40 final requests returned HTTP 200 with passing assertions, empty request stderr, header-only CMS error logs, no new per-copy PHP diagnostics and clean shutdowns.

1. Seed the exact old Tickets source, use create_addon and uninstall_addon, and confirm registry and source removal. The original loop leaves the TAR stale.
2. Run the candidate dry, then apply and repeat. Compare every member and check the live extraction plan. Verify the complete rollback copy.
3. Preserve a custom Tickets file and an extra local entry. In direct mode use a controlled incoming language change to exercise the ordinary inventory match independently of the exact Tickets exception. Verify that an unowned entry is never replaced.
4. Restore the original fixture archive, retry with an existing backup, reinstall via install_addon and call get_ticket_forum_id twice with null keys. Check the installed source against the target.

The full input was the [published alpha.32 upgrader](php-w16-published-2026-12-15.md), 6,265 members. This exercised the actual registry, planning and archive section extracted from the baseline and candidate source, not a new end-to-end release or a remote FTP server. Development pilots and one rejected subset input are excluded.

For reproduction use the [isolated database and FPM procedure](php-w15-points-comments-109.md#reproduction-and-limits) with fresh-roles-NN-quick-w32 as the stopped source, points31-NN-ticketpkg as the disposable directory and a separate empty result directory. Install the fixture as site/check.php in the private copy only. Supply these read-only inputs in the copy parent of site, readable by the fixture user.

| Name | Source |
| --- | --- |
| old.php | sources/tickets.php at 3470247a729677ced1719811f77f97899f366fed |
| target.php | sources/tickets.php at ac063cc667fefa046680510539c724ff6de7bb45 |
| baseline.php | sources/upgrade.php at ac063cc667fefa046680510539c724ff6de7bb45 |
| candidate.php | sources/upgrade.php in this commit, SHA-256 acc6ab1a202041c30f7c072ac14e0c73c000de270b290c8af405c9df3ed9cdee |
| upgrade.tar | Published alpha.32 CMS file, unchanged |

Run python3.11 with assertions enabled, the driver, the absolute disposable directory and NN. The driver creates next.tar in that directory. Do not expose the fixture to the web.

## Existing archive inventory

A separate offline PHP 8.5 check exercised the helper against private duplicates of the four shared TARs, the installed integrity list, Core registry lists and alpha.32 package. A Python TAR reader confirmed that only sources/tickets.php changed among 50 Tickets members. Names, order, modes, times, types and owner/group IDs were retained. The three unmatched members in Recommend, Failover and Installer did not match the installed CRC or the normalized revisions checked in Core history. Their copies remained byte-identical. All four shared TAR hashes remained unchanged. The missing Supermembers path remains a separate membership question.

The running upgrader must already contain the correction for this pass to execute. Simply delivering sources/upgrade.php inside an upgrade handled by older code does not retroactively run it. Verify the next packaged upgrader in a subsequent pass before treating existing installations as repaired. Keep shared Tickets uninstalled pending explicit authorization.
