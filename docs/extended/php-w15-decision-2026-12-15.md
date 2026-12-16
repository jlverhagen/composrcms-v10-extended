# W15 acceptance decision, December 15, 2026 Central

**Bounded pass on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13.** All 64 workflow cells have recorded passes for their tested scopes. This is cumulative evidence across builds. Keep [#36](https://github.com/jlverhagen/composrcms-v10-extended/issues/36) open for publication and final verification. [W16](php-w16-published-2026-12-14.md) covers the earlier published packages only.

## Evidence reviewed

- Core audit 98891d84, Core alpha.31, Hub alpha.109 at 120fdeff. The canonical manifest SHA-256 is `3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f`. All 101 IDs match the [coverage index](php-w15-coverage-109.md). The other 17 Core registry hooks comprise 16 exclusions and the deferred mobile SDK (#129).
- The index totals 4,689 payload references and 2,272 recorded requests. It includes baseline and corrected runs. Direct alpha.109 installed evidence covers 101 addons. The [NuSearch replay](php-w15-nusearch-109.md) reproduced the published defect and verified the private correction.
- The [shared inventory](php-w15-installed-31-2026-12-14.md) is the recorded post-upgrade snapshot. The later [#166 browser check](php-w15-profile-browser-109.md) replaced one generator file after this snapshot. Of 71 registered selections, 68 matched exactly. Comcode HTML Whitelist and Data Mappr had local variations. The NuSearch indexer was held. Thirty selections were unregistered. Preserve local files and the 33 pending uploads.
- The [Shoutr polling response](php-w15-shout-109.md) lacked an author on alpha.31 without PHP diagnostics. The Core candidate passed privately. Include it in the next consolidated Core build and check a populated room on the shared test site. Track #204 separately.

## Final integration checks

- [Install Profile Generator #166](php-w15-profile-browser-109.md) completed private application and shared Chrome download. No shared profile was applied.
- [External Database Login #152](php-w15-external-configured-109.md) passed with a real separate MariaDB database and normal login handler across all four runtimes. Chrome confirmed sign-in and session persistence once on the closed PHP 8.2 site. The temporary provider and member were retired. Keep #151 separate.

## Separate follow-ups

- Include the zone sitemap dependency fix in the next Core build and retest first login. The original alpha.31 handler failed during early member creation.

- [Related Members](php-w15-related-109.md) passed the private viewer, AJAX and cache checks on all four runtimes. Retain #81 for package verification and large-group performance. Preserve shared fixtures.

- [NuSearch #185](php-w15-nusearch-109.md) is complete for the tested PHP scope at Core 7331921. Its 232 requests are included in the 2,272 total. Functional and operational work remains in #184. Keep shared indexing paused. The published alpha.109 package still needs replacement and a verified rebuild before rollout.
- Shoutr needs the next consolidated Core build and a populated-room retest. Preserve #204, Top Posters #80, CSV authorization #84 and retained archive inventory #277 as separate follow-ups. W16 covers the published artifacts only.

## Reproduction

Run `python3 probes/verify-w15-decision.py /path/to/hub/manifests/addons.json` with the pinned Hub checkout. This checks the recorded evidence, membership, totals and matrix consistency. It does not execute CMS workflows.
