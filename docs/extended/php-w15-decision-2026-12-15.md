# W15 acceptance decision, December 15, 2026 Central

**Blocked on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13.** The selected addon replays ran. No unresolved PHP diagnostic was identified in the accepted paths. The [acceptance rules](php-workflow-acceptance.md#recording-a-result) require incomplete integrations to remain unpassed. Keep [#36](https://github.com/jlverhagen/composrcms-v10-extended/issues/36) open. The matrix has 60 passes and four blocked cells. W16 passed for the [published packages](php-w16-published-2026-12-14.md).

## Evidence reviewed

- Core audit 98891d84, Core alpha.31, Hub alpha.109 at 120fdeff. The canonical manifest SHA-256 is `3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f`. All 101 IDs match the [coverage index](php-w15-coverage-109.md). The other 17 Core registry hooks comprise 16 exclusions and the deferred mobile SDK (#129).
- The index totals 4,689 payload references and 2,272 recorded requests. It includes baseline and corrected runs. Direct alpha.109 installed evidence covers 101 addons. The [NuSearch replay](php-w15-nusearch-109.md) reproduced the published defect and verified the private correction.
- The [shared inventory](php-w15-installed-31-2026-12-14.md) is the recorded post-upgrade snapshot. The later [#166 browser check](php-w15-profile-browser-109.md) replaced one generator file after this snapshot. Of 71 registered selections, 68 matched exactly. Comcode HTML Whitelist and Data Mappr had local variations. The NuSearch indexer was held. Thirty selections were unregistered. Preserve local files and the 33 pending uploads.
- The [Shoutr polling response](php-w15-shout-109.md) lacked an author on alpha.31 without PHP diagnostics. The Core candidate passed privately. Include it in the next consolidated Core build and check a populated room on the shared test site. Track #204 separately.

## Remaining W15 acceptance gaps

One deferred workflow affects all four PHP versions. A blocked cell records incomplete coverage. No unresolved PHP diagnostic was found in the paths tested.

| Workflow | Evidence | What remains |
| --- | --- | --- |
| External Database Login #152 | [Separate MariaDB provider, real form POST and persistent session](php-w15-external-configured-109.md) | Chrome sign-in with the configured provider remains untested. Keep #151 separate. |

Reassess all four cells against the [recording rules](php-workflow-acceptance.md#recording-a-result) when this gap is resolved or the owner explicitly changes scope. Preserve per-addon limitations. Do not convert unavailable integrations into passes.

## Separate follow-ups

- Include the zone sitemap dependency fix in the next Core build and retest first login. The original alpha.31 handler failed during early member creation.

- [Related Members](php-w15-related-109.md) passed the private viewer, AJAX and cache checks on all four runtimes. Retain #81 for package verification and large-group performance. Preserve shared fixtures.

- [NuSearch #185](php-w15-nusearch-109.md) is complete for the tested PHP scope at Core 7331921. Its 232 requests are included in the 2,272 total. Functional and operational work remains in #184. Keep shared indexing paused. The published alpha.109 package still needs replacement and a verified rebuild before rollout.
- Shoutr needs the next consolidated Core build and a populated-room retest. Preserve #204, Top Posters #80, CSV authorization #84 and retained archive inventory #277 as separate follow-ups. W16 covers the published artifacts only.

## Reproduction

Run `python3 probes/verify-w15-decision.py /path/to/hub/manifests/addons.json` with the pinned Hub checkout. This checks the recorded evidence, membership, totals and matrix consistency. It does not execute CMS workflows.
