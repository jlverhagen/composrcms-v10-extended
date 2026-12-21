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
