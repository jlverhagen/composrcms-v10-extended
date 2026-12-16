# W15 acceptance decision, December 15, 2026 Central

**Blocked on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13.** The selected addon replays ran. No unresolved PHP diagnostic was identified in the accepted paths. The [acceptance rules](php-workflow-acceptance.md#recording-a-result) require incomplete integrations to remain unpassed. Keep [#36](https://github.com/jlverhagen/composrcms-v10-extended/issues/36) open. The matrix has 60 passes and four blocked cells. W16 passed for the [published packages](php-w16-published-2026-12-14.md).

## Evidence reviewed

- Core audit 98891d84, Core alpha.31, Hub alpha.109 at 120fdeff. The canonical manifest SHA-256 is `3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f`. All 101 IDs match the [coverage index](php-w15-coverage-109.md). The other 17 Core registry hooks comprise 16 exclusions and the deferred mobile SDK (#129).
- The index totals 4,689 payload references and 1,928 recorded requests. It includes baseline and corrected runs. Direct alpha.109 installed evidence covers 101 addons. The [NuSearch replay](php-w15-nusearch-109.md) reproduced the published defect and verified the private correction.
- The [shared inventory](php-w15-installed-31-2026-12-14.md) is the recorded post-upgrade snapshot. No new VPS inspection was performed for this decision. Of 71 registered selections, 68 matched exactly. Comcode HTML Whitelist and Data Mappr had local variations. The NuSearch indexer was held. Thirty selections were unregistered. Preserve local files and the 33 pending uploads.
- The [Shoutr polling response](php-w15-shout-109.md) lacked an author on alpha.31 without PHP diagnostics. The Core candidate passed privately. Include it in the next consolidated Core build and check a populated room on the shared test site. Track #204 separately.

## Conditions for revisiting the decision

| Scope | Evidence and remaining action |
| --- | --- |
| NuSearch #184 and #185 | Earlier helper evidence covers 284 checks. Keep full indexing paused. The CRC correction passed isolated SQL checks. The isolated scheduler passed full, incremental and limited runs. Private-topic viewer and lifecycle tests passed with synthetic data. Forum, catalogue and page fixtures passed. Synthetic move, revocation and reassignment checks passed. Keep shared indexing held for migration and operational review under #184. |
| External Database Login #152 | Guest fallback and simulated sessions ran. Configured browser sign-in and persistence remain deferred until a provider is available. |
| Install Profile Generator #165 and #166 | Private downloads and parsing passed. Keep shared exports paused until the export review is resolved. Browser acceptance remains outstanding. |
| Related Members #81 | The [public field test](php-w15-seeds-109.md) verified direct and deferred tab rendering as a synthetic administrator. Other viewers, privacy and cache behavior remain on hold. |
| Other functional work | Preserve the per-addon limitations in the index, including Top Posters #80 and manual CSV authorization #84. These do not establish PHP failures. Provider-free, demo and read-only checks cover only their recorded paths. |

Revisit the affected workflows when their prerequisites change. Retain unavailable scenarios as untested. A scope change requires an explicit decision before marking the remaining cells passed.

## Reproduction

Run `python3 probes/verify-w15-decision.py /path/to/hub/manifests/addons.json` with the pinned Hub checkout. This checks the recorded evidence, membership, totals and matrix consistency. It does not execute CMS workflows.
