# W15 compatibility audit handoff - 2026-11-29

Continue the ComposrCMS v10 Extended PHP 8.2–8.5 addon audit. The next untested registry addon is **antispam_question**. Do not restart Trickstr or Analysr; first inspect current branches, tracking issues and recent comments.

## Remote checkpoints verified for this handoff

- Core: https://github.com/jlverhagen/composrcms-v10-extended
- Core branch: `audit/consolidated-package-inventory`.
- Core head immediately before this handoff document: `d9bd53da9c5ea56e5f347edb5050ef93c0596af7`.
- Hub: https://github.com/jlverhagen/composrcms-v10-extended-hub
- Hub `main` and `audit/installer-package-verification` both: `ff26593c49ec330ddb7088551058d1057b52beaf`.
- Hub PR #18 merged Analysr as reviewed entry 31. The minimum reviewed Core ancestry is `fe1d043f820a04a3b9fba44647cd3c1e8fa8b728`.
- All verified production fixes and completed workflow evidence from this thread are already on GitHub. Older local staging trees must not overwrite newer remote state.
- The scratch workspace had no Git checkout when inspected for this handoff.
- A fresh inventory of older VPS checkouts was attempted through Webmin, but usable command output could not be retrieved. Therefore this handoff does **not** claim a new exhaustive local-only commit inventory. Last successful earlier checks found the original checkouts clean. Inspect them again when access is available.

The inventory was launched to write `/var/tmp/w15-handoff-inventory-1129.json` and `/var/tmp/w15-handoff-inventory-1129.err`. Check whether it completed before rerunning it. It was intended to compare local commits/working files to remote checkpoints, fetching Git metadata without resetting or modifying source checkouts. A local-only SHA can represent code already pushed under another SHA; compare content before pushing duplicate commits.

## Read first

In Core, read:

- `docs/extended/php-workflow-acceptance.json`
- `docs/extended/php-w15-reconciliation-2026-11-28.md` (includes November 29 updates)
- `docs/extended/php-w15-analysr-2026-11-29.json`
- `docs/extended/php-alpha26-postupgrade-2026-11-28.json`

Read issue #36 and its recent comments, plus Analysr #107 and Commandr #108. Recheck live refs rather than assuming the SHAs above remain current.

## Completed since the older Trickstr checkpoint

- Activity Feed #102: native CLI and installed FPM evidence, plus updater cursor integer-normalization fix, pushed in `2fb0842cd26e23eda918e4ef230ded89fd451cc9`.
- ad_success #103: no source change; installed administrator/FPM checks on all target versions.
- addon_publish #104: three small fixes, pushed in `3816a87a91fbae6fd7cc07599fd3abdd3f740861`. Correct moved-file path, read publisher metadata from final uploaded TAR, remove unused undeclared homesite dependency. Isolated publishing/build/unbundle/HTTP fixtures; no unrestricted live mass publishing or real master-password acceptance claim.
- alternate_emoticons #105: unchanged PHP source; registry/install adapters and all 26 image decodes pass per runtime. Native libpng interlace warnings recorded; no live theme replacement claim.
- amazon_affiliate_sales #106: unchanged source; installed native CLI CMS/Tempcode checks on PHP8.2–8.5 and PHP8.2 FPM. No external Amazon JavaScript/provider acceptance.
- Analysr #107: cache correction in `fe1d043f820a04a3b9fba44647cd3c1e8fa8b728`; completion evidence in `d9bd53da9c5ea56e5f347edb5050ef93c0596af7`. Decode cache with allowed_classes=false, accept only indexed three-string tuples, refresh invalid cache. Tested source blob: `337ce8b209ce5d09d22ddc5479bfd9deca395178`. All 44 native CLI CMS/Tempcode fixture cases pass PHP8.2–8.5. Registration and installed blobs confirmed; four PHP8.2 FPM cases pass using cache/HTTP adapters. No live Alexa or other FPM deployment claim.

Latest complete local Hub candidate: **31 TARs / 1,661 source-matching payload files**, catalogue schema/hash checks and six selection tests pass. Final Analysr replay/build window had zero growth in application/PHP/Apache logs; seven protected hashes matched.

## Installed site and releases

- Site: https://composr.duckdns.org ; files: `/home/composr/public_html`.
- Last verified: **alpha.26**, closed, PHP **8.2.36 FPM**. The user installed alpha.26 and cleared caches. Recheck before modifying.
- Activity Feed, ad_success, amazon_affiliate_sales and Analysr are retained installed, with relevant probes/fixtures. addon_publish and alternate_emoticons were not installed.
- Core #101 Addons null-colour PHP8.5 correction was applied to the site after alpha.26; keep it in the next release batch.
- Latest published releases checked: `2026.11.1-alpha.26` and `addons-2026.11.1-alpha.26`.
- Published Hub release/canonical signed catalogue still contain **25** entries. The reviewed next-build selection has **31**. Do not confuse queued entries with published assets.
- Six production PHP files are pending the next consolidated candidate: #101 (one), Activity Feed (one), addon_publish (three), Analysr (one).
- Six selection additions since published25: Activity Feed, ad_success, addon_publish, alternate_emoticons, amazon_affiliate_sales, Analysr.
- Preserve immutable alpha.26 assets. Batch the next normal test release, roughly daily when appropriate; do not issue a prerelease for every addon. Recheck source deltas and the release workflow's Hub pin before building.
- Canonical signed catalogue expiry checked: **2026-12-06T03:20:12Z**. Its renewal is not yet connected to the pilot renewal timer. Preserve trust/signing boundaries and never publish private keys.

## Access and retained work

- GitHub connector writes/commits/PR merges worked. VPS shells previously lacked GitHub push credentials; do not expose credentials or assume shell pushes work.
- Webmin: https://techie75.duckdns.org:10000 . Use the existing signed-in terminal/Command Shell when available.
- The reopened Terminal ran as `jlverhagen`; `sudo -n` required a password. The previous root Terminal session must not be assumed to persist. Webmin administrative shell access was a separate route.
- At the final handoff access check, the CMS console showed a **Guest/login wall**; authenticate through the normal user-assisted flow when needed. Webmin was signed in but returned unusable/intermittently delayed command output. No further site change was made during this handoff.
- Original checkouts to preserve:
  - `/var/tmp/jv-audit74/core`, last recorded HEAD `1db6d2028ddcd54ff68b63c4e46be122d85ed132` (a redundant TopPosters change already represented upstream; compare content).
  - `/var/tmp/jv-audit74/hub`, last recorded HEAD `4bdb858d639ebe6f25ed8c2609e3ae85c6ce4ddb`.
- Retained stages include `/var/tmp/w15-addon-publish-1128`, `/var/tmp/w15-alternate-emoticons-1128`, `/var/tmp/w15-amazon-affiliate-1129`, `/var/tmp/w15-analysr-1129`.
- Final service-owned staging: `/home/composr/w15-analysr-final` (Core/Hub clones, `reviewed-31-candidate`, result/build/test logs, private venv).
- Final Python runtime: `/bin/python3.11`; venv: `/home/composr/w15-analysr-final/venv/bin/python`. Under the FPM environment, relative Python invocation yielded an empty sys.executable; use an absolute interpreter path.
- PHP: `/opt/remi/php82/root/usr/bin/php`, and corresponding php83/php84/php85 paths. Last versions: 8.2.36, 8.3.37, 8.4.28, 8.5.13.
- FPM PrivateTmp does not see the host's `/var/tmp` fixtures/venvs. Use private `/home/composr` paths for FPM-readable probes, not public unauthenticated endpoints.
- `rg` was unavailable on the VPS; Python/grep/find alternatives were used.
- #108: Commandr's three independently budgeted state cookies can exceed the aggregate header limit and cause Apache400 before PHP. Manual deletion of only commandr_state, commandr_state_code and commandr_state_lang recovered that session. No production Commandr fix has been made. Avoid persisting large probe state; preserve auth cookies. Do not raise server header limits as a workaround.
- For prior probe requests, Commandr state_code/state_lang cookies were discarded and a request-local synthetic padding value made the existing size guard avoid resaving state. This padding was never sent as a cookie. Treat that strictly as a temporary test-harness technique, not a security/configuration change or the fix for #108.
- Never read/publish CMS configuration credentials, master passwords, signing keys or authentication/session cookie values.

## Scope and working rules

Only do enough testing to establish **PHP 8.2–8.5 compatibility**: actual errors, warnings, deprecations and encountered stack traces. Do not turn this into broad functional, visual or provider modernization testing. Record apparent security issues and distinguish proven reachability from hardening.

Fix small straightforward issues now; record difficult ones. Ask the owner case by case before excluding a non-bundled addon that cannot easily be fixed. Small title/metadata leaks alone do not justify exclusion. Existing exclusions include excel_support (#72), nested_cpf_csv_lists (#74) and approved Mantis/support-credits scope removal.

Batch an addon's applicable installation/configuration/user-facing tests. Retain the addon, fixtures and test data across passes until complete and moving on. Test users/content may be created; disposable audit fixtures may be cleaned up without repeated permission, preserving unrelated user/site/forum data.

Inspect local status/commits first. Preserve existing work; no resets or force pushes. Push verified fixes and durable evidence regularly to the proper audit repo/branch and record results in the addon issue and #36. Hub stores selection/publisher/evidence, not duplicated addon PHP sources or generated TARs.

Do not reclassify accepted behavior as new failure: Trickstr intentionally recreates its own tables; tag-cloud overlap and permission-filter-off metadata visibility are accepted. The known global3.php null-offset deprecation is #69.

Proceed with **antispam_question** after refreshing the current state and checking any outstanding local-only inventory. Routine tests/fixes need no renewed confirmation. Overall W15 remains in progress.
