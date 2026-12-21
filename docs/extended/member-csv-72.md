# Core member CSV selection acceptance

21 December 2026. [Issue #72](https://github.com/jlverhagen/composrcms-v10-extended/issues/72). The independent task correction in [ce2acae5](https://github.com/jlverhagen/composrcms-v10-extended/commit/ce2acae5e3078335916b5cc9bfc11add27eaf203) matches the source task in f2c597e2. No spreadsheet addon, installer change or dependency is needed.

The task previously prepared an opt-in condition without using it in the member query. It also counted pending secondary memberships as eligibility for a selected group. The corrected query requires a primary or validated secondary membership when a group filter is supplied, and intersects that result with the staff-email preference when requested. The separate member-to-member email preference does not decide newsletter eligibility.

## Installed acceptance

Two disposable installations, 2026.12.1-alpha.41 and alpha.42, each ran PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13 against a private socket-only MariaDB database. Permanent tables stayed MyISAM. Each request shadowed three forum tables with either MyISAM or InnoDB temporary tables. Each site remained closed and each retained one unrelated queued task. Neither spreadsheet addon nor NuSearch was installed on the copies.

Each of the 16 site, PHP and temporary engine combinations ran 17 cases with stock code, the installed correction and restored stock code. All 272 corrected cases matched every expected heading, ID, username, row order and end of file. The seven unaffected controls per combination were byte-identical to stock (112 comparisons). All 272 restored outputs matched the first run. The stock pass verifies reproduction of the old behavior, including the incorrect selections.

| Selection in the synthetic data | Stock | Corrected |
| --- | ---: | ---: |
| Unfiltered, excluding the guest | 403 | 403 |
| Staff email opt-in | 403 | 202 |
| Group 7 | 102 | 101 |
| Group 7 and staff opt-in | 102 | 1 |
| Group 12 and staff opt-in, including an opted-in pending applicant in the fixture | 3 | 1 |
| Validated union of groups 10 and 11 | 400 | 400 |

Also covered an empty selection, numeric and string group IDs, duplicate filters, overlapping group links, the 500-link lookup branch, reversed username sorting with automatic heading inclusion, and exact 200 and 400 row boundaries. No PHP pool application error logs were produced. Both task files were restored before shutdown. Stock source task, member, membership and queue file checksums matched after cleanup.

## Repeat privately

Use [MemberCsvSelection.php](../../_tests/extended/MemberCsvSelection.php) only on disposable, closed, English CNS installations with guest ID 1 and MariaDB sequence support. Place the test helper outside the web root and use a dedicated local FastCGI request. Bootstrap Core, load cns_members, cns_groups and the cns language file, then include the helper. Keep the real task at sources/hooks/systems/tasks/download_member_csv.php with no override. Never start a scheduler for this check.

Call `Extended\Tests\MemberCsvSelection::run($privateDataDir, $engine, $legacy)` once per fresh nonpersistent request. Supply the expected private database directory including the trailing slash from the fixture configuration. Use MyISAM or InnoDB. Set the third argument true only to reproduce the known stock task on the reference versions and false to require the corrected behavior. End the request immediately after recording the returned counts and digests. Compare the stock and corrected CSV hashes at zero-based indexes 0, 4, 5, 6, 8, 10 and 11. Restore the original task and compare all 17 hashes.

| Installed task | SHA-256 |
| --- | --- |
| Stock on both copies | cfd6ce7da411026ad52d63bcb8eca1b396add7ce142526850164e12f44622687 |
| Corrected | 2da2344566a28f2564e8accd7b33c393faf582aa39a6eb6efb7f1131d27495d9 |

This exercised the actual installed task through Core's loader. Browser submission, queued delivery, explicit max overrides, custom presets, other fields and release-built packages were outside this run. Keep excel_support excluded and the XLSX pilot private.

## Stream API 1 and managed installation

The integration branch adds [stream API 1](../../sources/hooks/systems/tasks/download_member_csv.php) and [Core installer policy](../../sources/addon_install_policy.php). Existing task callers retain their normal download and sorting behavior. After checking export privileges and the allowed fields, a caller can supply an empty seekable binary read/write stream to `write_member_csv($stream, $filter_by_allow, $fields, $usergroups, $max_bytes)`. Use unique permitted heading labels and a positive byte limit. The method writes in ID order, returns the byte count and rewinds on success. The caller must discard partial output on any exception and close the stream.

### Export-only boundary

Core reserves `member_xlsx_export` provisionally. No Core target or archive digest is approved. The public installer contract is version 1. Private API 3 packages and excel_support remain excluded. Existing installations are never migrated automatically. No workbook code, reader, upload, import, preview or member writes are included here.

- A reviewed candidate needs the exact reserved name, version, calendar `min_cms_version` later than alpha.42, `extended_install_api=1`, `member_csv_stream_api=1`, `extended_scope=export` and `finalise_registration=1`. Core checks Extended identity, base 10.0.52, installed capabilities, allowed release, archive digest and complete file selection. Neither an upload nor catalogue discovery alone grants approval.
- The first package must own the entire allowlisted payload. Conflicting registrations, legacy files, custom CSV overrides, partial selections, unowned existing files and shared destinations require review. Keep module migrations explicit. Recheck registration after module and file installation. The extraction journal covers file replacement only. A database migration needs its own recovery strategy.
- Managed operations require a single local site root and a non-served sibling directory named `extended-addon-private`, mode 0700, owned by the runtime user on the same filesystem. The implementation uses Linux process ownership, directory locks and atomic rename. Do not create this directory for ordinary addons.
- A guarded Core upgrade requires a reviewed target, complete protected entries and compatible declarations. Core parses incoming PHP without executing it. The active extraction helper and paging script must still match exactly while they run. Changing that protocol requires a separate rehearsal. Restore a matched site and database backup for rollback.

### Private validation on 21 December 2026

At 7892c828, PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed 12 offline tests. Run `PHP=/path/to/php python3 -m unittest discover -s _tests/extended -p 'test_addon*.py'` from the repository root. Positive policy tests inject synthetic approvals only into temporary test copies.

An isolated closed alpha.42 clone with the integration files overlaid ran the installed helper with the final two arguments set to `false, true`. Across four PHP-FPM pools and two temporary table engines, 136 ordinary CSV outputs matched the corrected reference and 120 ID-ordered streams matched their downloads byte for byte. Every combination checked invalid headings, overflow and nonempty stream rejection. Eight ordinary synthetic addon install/removal cycles passed, one per runtime with policy present and one with it absent. All 207 permanent tables remained MyISAM. The unrelated scheduled task remained queued and unlocked.

These are integration checks. Signed Hub metadata agreement, actual export package lifecycle, release-built Core archives, browser and scheduler acceptance on those bytes and publication approval are still outstanding.
