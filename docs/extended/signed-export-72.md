# Signed export compatibility

[Core #72](https://github.com/jlverhagen/composrcms-v10-extended/issues/72) follows the [CSV stream contract](member-csv-72.md). The first candidate targets only member ID and username exports. Keep the legacy and private pilot packages excluded. The alpha.43 candidate accepts only the v10.01 TAR below. Published alpha.42 is unsupported.

## Verification order

1. Verify the configured source, signature, validity and any configured catalogue high-water record before interpreting compatibility fields. Ordinary schema 1 entries without Extended requirements retain their existing behavior.
2. For `extended-hub:member_xlsx_export`, require CMS 10.0.52, minimum PHP 8.2 and the exact `extended_compatibility` object defined in [Core policy](../../sources/addon_install_policy.php). This version requires installer API 1, stream API 1, export scope, schema 2, no dependencies and both predecessor conflicts. The minimum and maximum must equal the same reviewed Extended target. PHP 8.2 through 8.5 and ZIP are required.
3. Check the reviewed digest, addon version, installed distribution, stream task, installer and legacy conflicts. Incompatible entries remain visible with a reason but cannot be selected. Direct requests refresh eligibility before download and again at confirmation.
4. Verify the staged TAR digest, unambiguous metadata and agreement with the signed entry. The managed installer separately checks the complete payload, ownership and extraction state. Manual archives cannot enable an unapproved build. No catalogue can populate the Core approval lists.

## Private checks

The synthetic target 2099.01.1 is deliberately outside the release line. Tests substitute approvals only in isolated copies. On PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 the CLI tests exercised disposable Ed25519 signatures, incompatible and stale entries, ordinary controls, review and confirmation, stock TAR reads, extraction and literal XLSX cells. The CLI harness substitutes CMS functions, INI parsing and database lookups. A copy of the current 101-entry feed signed with an ephemeral test key remained browsable. This was not a production signing operation.

## Alpha.43 test candidate

The exact target is 2026.12.1-alpha.43. The only accepted member_xlsx_export-10.x.tar is v10.01 with SHA-256 `0fcc72792b3d51766c15b748cfb67694224a0319e0d6a7ab927da9ab6320a87f`. The Hub builds eight non-bundled PHP files and addon.inf. A new Core target requires a new package and policy review. Do not install a pilot or the legacy addon alongside it. There is no public reader, import, automatic conversion or automatic migration from either predecessor.

This consolidated Core test build also includes the corrected member CSV selection, CSV stream API 1, installer and upgrade checks, and the existing bundled CKEditor image plugin conflict fix. Preserve MyISAM defaults and site settings. The export addon is optional.

## Operator checklist

1. Back up the site files, database, private addon state and catalogue enforcement manifest together. Upgrade Core first. Follow the Hub guard refresh procedure on guarded sites. Verify administrator access and the signed catalogue before enabling the addon.
2. Use a dedicated site parent outside the public document root. Provision a real directory named `extended-addon-private` beside the site root, owned by the PHP worker with mode 0700. Use the same worker identity for scheduled jobs. PHP 8.2–8.5, ZIP, a local filesystem with locking, Linux /proc and a database with advisory locks are required for this test.
3. Install the complete verified package from the canonical extended-hub source. No accounts receive access on install. The first test scope requires a database operator to grant a validated, unbanned super-administrator with Admin Zone and member administration access. With the actual site prefix and reviewed numeric member ID, insert one row in `member_xlsx_export_grants` with that owner_id and enabled set to 1, or update an existing row. Set enabled to 0 to revoke. No separate grant editor is included.
4. Configure a dedicated invocation of the site's cron bridge with `limit_hook=member_xlsx_export` and no force flag. Use the normal site scheduler access controls. Allow one request per tick and schedule frequently enough for collection within ten minutes. The general tick does not process exports. Do not enable unrelated scheduled work.
5. Open `adminzone/index.php?page=admin_member_xlsx_export`. The default selects newsletter opt-ins. The workbook contains only ID and Username. The 1 MiB output cap applies to both modes. Queue limits are eight outstanding jobs per owner and 32 per site. Completed downloads expire after ten minutes. The dedicated worker clears expired payloads. Terminal history is bounded separately.
6. Resolve pending reviews and jobs, expire downloads and disable grants before removal. Removal retains data. Reinstall requires the matched schema receipt, intact tables and idle state. Previously removed, unmarked tables require manual review. Never drop them to force a retry. For rollback restore the matched snapshot, including the enforcement manifest. Verify the Admin Zone, unrelated queued tasks, existing addon data and site closure afterward.

Publication requires separate approval. Verify the final signed feed, exact downloaded packages and guarded upgrade privately before shared deployment. Keep Core #72 open until distribution and the scope of reader support have been reviewed.
