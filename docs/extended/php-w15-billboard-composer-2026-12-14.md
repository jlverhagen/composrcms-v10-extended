# Community Billboard and Composer - December 14 Central

**Data preservation warning (#254).** The Composer addon can overwrite an existing root composer.json and remove a subsequently edited manifest on uninstall. Do not use the all-files installation or removal path on a Composer-managed site until ownership handling is resolved. This was reproduced with synthetic files on all four versions. No site-owned files were changed.

## Installed PHP coverage

Four new offline alpha.31 clones of the stopped W13 quick installations, one each on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Both published alpha.108 packages passed SHA-256 verification. Each copy passed seven direct FastCGI requests and 23 installed payload comparisons (20 Billboard, three Composer). Keep the installed copies, messages and synthetic loaders.

- Community Billboard #253 used the installed Point Store, CMS hooks and private MariaDB. Checked empty and pending output, selection, active display across requests, editing, the two-entry list, expired fallback after explicit cache invalidation and selection of the next message. Zero and negative durations returned the positive-days warning at preview and final submission. Rows and available points stayed unchanged. No valid purchase, charging, real notification or browser interaction. #252 remains open for queue labels, automatic cache expiry, pricing and transaction behavior.
- Composer #255 started with no manifest, lockfile or vendor directory. Verified the empty installed manifest, bootstrap without a loader and one loader invocation on each of four subsequent requests. A synthetic SPL loader resolved a fixture class under the matching PHP version. The operator host CLI version was queried separately with plugins, scripts and networking disabled. No dependency installation, generated autoloader or third-party package acceptance.

## Separate ownership reproduction

Four additional throwaway clones ran three requests each. Each began with a synthetic manifest containing the package name w15/private-fixture, a synthetic lockfile and an owned loader. An independent marker was retained above the site root.

1. Full-file install via install_addon replaced the manifest with the bundled empty object.
2. After writing the synthetic marker back, the next request loaded the fixture and called uninstall_addon. This removed the edited manifest along with the addon hooks.
3. The final bootstrap confirmed no registration or active loader. The lockfile and vendor loader bytes were unchanged.

This reproduces a functional failure without a PHP diagnostic. It does not establish browser review behavior, selective file handling or upgrade behavior. Keep #254 open for ownership safeguards. No production fix or membership change in this batch.

## Replay and preservation

Follow the [private clone setup](php-w15-early-2026-12-14.md#private-installs) with fresh copies, separate result directories and the historical alpha.108 manifest. For bill31-82-b through bill31-84-b and bill31-85-a use the [installed fixture](probes/billboard-composer-fixture.php) and [driver](probes/billboard-composer-run.py). For ownership31 equivalents use the [separate fixture](probes/composer-ownership-fixture.php) and [reproduction driver](probes/composer-ownership-run.py). For historical reproduction use the driver and fixture at commit 212c43b9. The updated ownership pair expects the legacy archive on patched Core to preserve the original and edited manifests. See [#254](composer-254.md). Never use an existing project as the target.

All eight databases shut down cleanly. CMS error logs stayed at 17 bytes. No new PHP diagnostics or stack traces in 40 requests or private logs. The shared 761-path comparison retained only the 13 known line-ending differences. Newer block fixtures passed. Seven shared log windows retained their prior counts. Shared alpha.30, staging data, published feeds, exclusions and #129 remain unchanged. NuSearch stays held. [Better Mail and Cloudinary](php-w15-better-mail-cloudinary-2026-12-14.md) records two tested Better Mail corrections and the Cloudinary exclusion. Next selection has 102 addons, 4,752 files, 15 exclusions and one deferral. Next review composr_homesite and free_article_import privately. W15 and W16 remain open.
