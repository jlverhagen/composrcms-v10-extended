# W15 acceptance decision, December 15, 2026 Central

**Blocked on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13.** The selected addon replays ran. No unresolved PHP diagnostic was identified in the accepted paths. The [acceptance rules](php-workflow-acceptance.md#recording-a-result) require incomplete integrations to remain unpassed. Keep [#36](https://github.com/jlverhagen/composrcms-v10-extended/issues/36) open. The matrix has 60 passes and four blocked cells. W16 passed for the [published packages](php-w16-published-2026-12-14.md).

## Evidence reviewed

- Core audit 98891d84, Core alpha.31, Hub alpha.109 at 120fdeff. The canonical manifest SHA-256 is `3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f`. All 101 IDs match the [coverage index](php-w15-coverage-109.md). The other 17 Core registry hooks comprise 16 exclusions and the deferred mobile SDK (#129).
- The index totals 4,689 payload references and 1,928 recorded requests. It includes baseline and corrected runs. Direct alpha.109 installed evidence covers 101 addons. The [NuSearch replay](php-w15-nusearch-109.md) reproduced the published defect and verified the private correction.
- The [shared inventory](php-w15-installed-31-2026-12-14.md) is the recorded post-upgrade snapshot. No new VPS inspection was performed for this decision. Of 71 registered selections, 68 matched exactly. Comcode HTML Whitelist and Data Mappr had local variations. The NuSearch indexer was held. Thirty selections were unregistered. Preserve local files and the 33 pending uploads.
- The [Shoutr polling response](php-w15-shout-109.md) lacked an author on alpha.31 without PHP diagnostics. The Core candidate passed privately. Include it in the next consolidated Core build and check a populated room on the shared test site. Track #204 separately.

## Remaining W15 acceptance gaps

The same three workflows affect all four PHP versions. A blocked cell records incomplete coverage. No unresolved PHP diagnostic was found in the paths tested.

| Workflow | Evidence | What remains |
| --- | --- | --- |
| Related Members #81 | [Synthetic administrator and public field](php-w15-seeds-109.md) | Next, test guest, member and owner visibility in disposable copies. Change and remove grouping values. Compare immediate, cached and refreshed results, including AJAX. Preserve shared fixtures. |
| Install Profile Generator #166 | [Private archive generation and parsing](php-w15-native-profile-2026-12-14.md) | Resolve export safeguards in #165 before shared exports. Verify browser download and apply a sanitized profile through the Setup Wizard in a disposable installation. |
| External Database Login #152 | [Guest fallback and simulated integration](php-w15-guest-provider-2026-12-14.md) | Owner deferred configured sign-in and session persistence until a provider is available. Retain the addon and record this path as untested. Keep #151 separate. |

Reassess all four cells against the [recording rules](php-workflow-acceptance.md#recording-a-result) when these gaps are resolved or the owner explicitly changes scope. Preserve per-addon limitations. Do not convert unavailable integrations into passes.

## Separate follow-ups

- [NuSearch #185](php-w15-nusearch-109.md) is complete for the tested PHP scope at Core 7331921. Its 232 requests are included in the 1,928 total. Functional and operational work remains in #184. Keep shared indexing paused. The published alpha.109 package still needs replacement and a verified rebuild before rollout.
- Shoutr needs the next consolidated Core build and a populated-room retest. Preserve #204, Top Posters #80, CSV authorization #84 and retained archive inventory #277 as separate follow-ups. W16 covers the published artifacts only.

## Reproduction

Run `python3 probes/verify-w15-decision.py /path/to/hub/manifests/addons.json` with the pinned Hub checkout. This checks the recorded evidence, membership, totals and matrix consistency. It does not execute CMS workflows.
