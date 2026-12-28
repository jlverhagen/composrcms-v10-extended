# Tester acceptance and lifecycle limits (Core #215)

Reviewed December 28, 2026 for the unofficial v10 Extended branch. This record covers the private candidate. The issue stays open for verification after integration. No shared installation or publication is part of this review.

## Evidence boundary

- Core [07f0ffe6](https://github.com/jlverhagen/composrcms-v10-extended/commit/07f0ffe61afff008a54778a228cdd838083567dc) and Hub [c42bf1e7](https://github.com/jlverhagen/composrcms-v10-extended-hub/commit/c42bf1e7dc172591ce5f59e94fc8df1175bc5dbe) supplied the tested code. The documentation commit adds no addon payload.
- The Hub runner used the [isolated probe](probes/tester-isolated.php) and a separate historical checkout at `9d2c7066d41c5e54ba3aa4e5ff4f122b1f52981d`. Only that historical snapshot is expected to fail the two report guards. The candidate passed 87 cases and 291 assertions per runtime. All four 18-file packages matched each other. The runner normalizes timestamps to the Core commit time, so rebuild and compare payloads again after integration.
- PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 ran against one disposable MyISAM installation under PHP-FPM with a private socket, synthetic records and mail disabled. The native package install and update and authenticated Chrome sessions used PHP 8.5. The other runtimes exercised the installed copy. The four runs were not independent fresh installs.
- The authorization candidate at `d263729e` also passed 55 separate MyISAM checks per runtime, including contention and release. A retry immediately after disconnect can still find a busy lock. The retry succeeded after MariaDB confirmed release.

## Verified behavior

| Area | Acceptance |
| --- | --- |
| Assignment | The Tester privilege is required. A direct assignment takes precedence over a section assignment. Only super-administrators can run or report outside their assignment, including unassigned tests. Ordinary staff retain their separate section editing rights. |
| Results and editing | Only incomplete (0), successful (1) and failed (2) are accepted. Mixed invalid or unauthorized batches were rejected before writes. Edits and deletes match both child and section IDs. Adding tests requires the add privilege and a valid destination. |
| Display | Totals and per-tester counts are separate. Unassigned and unknown members are handled separately. Enabled inherited steps and notes rendered in the browser. Disabled steps stayed hidden. The probe covers a missing source and section-specific edit links. |
| Forms | Chrome checks covered keyboard addition and removal, focus return, labelled controls, radio groups, saved selection and success filtering. The administrator override stayed hidden for ordinary staff. No formal accessibility certification or cross-browser claim. |
| Metadata | Core resolved test 2 in section 1 to report 2. The add link targets the test form. There is no generic test-to-section edit link. |
| Feedback | A synthetic report and a follow-up after update shared a single Staff forum topic. An assigned tester without Staff forum access was denied. A missing forum produced an availability error. Both negative checks preserved the tracked rows on all four runtimes. |

## Lifecycle and recovery limits

The native installer created the two tables. Applying the revised `tester-10.x.tar` over the earlier development package preserved the fixture's sections, tests, results and tracked discussion data. Both packages use module version 2. This exercised a same-version update only. Historical schema migrations, downgrades, interrupted package updates, alternate forum drivers, external delivery, administrator overrides and InnoDB were outside this acceptance run.

**Uninstall destroys Tester data.** The existing module uninstall routine drops `test_sections` and `tests` and removes `perform_tests`, `add_tests` and `edit_own_tests`. Only inert call capture exercised that routine. No actual uninstall, table drop or destructive reinstall was run. The routine has no explicit forum cleanup. Do not assume that removing a section or reinstalling the addon removes or safely reconnects discussion threads keyed by test ID.

Before a future installed change, preserve the installed files and overrides, both tables with IDs, settings, privileges and linked forum records together. Verify a consistent restore on an isolated copy before relying on it. Avoid uninstall as a rollback method. The MySQL named lock coordinates participating Tester routes. MyISAM cannot roll back partial multi-statement edits after interruption, and external writers do not participate. Inspect affected section, child and forum IDs before retrying an interrupted operation.

Existing data is not normalized. Statistics omit unsupported historical statuses. The existing member selector is capped at 2,000 results. An absent assignee or vanished inheritance source may default to N/A when editing. Check these references before saving a legacy section. The update does not repair stale assignments or links.

## Integration check

Compare the integrated payloads against the reviewed commits, run the Hub Tester audit with the historical commit available, and verify the resulting archive against the integrated source. Review any unexpected changes before closing #215 for this scope. Publishing or changing an installed site requires separate approval.
