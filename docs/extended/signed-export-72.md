# Signed export compatibility

[Core #72](https://github.com/jlverhagen/composrcms-v10-extended/issues/72) follows the [CSV stream contract](member-csv-72.md). The first candidate targets only member ID and username exports. Keep the legacy and private pilot packages excluded. No current Core release or archive is approved.

## Verification order

1. Verify the configured source, signature, validity and any configured catalogue high-water record before interpreting compatibility fields. Ordinary schema 1 entries without Extended requirements retain their existing behavior.
2. For `extended-hub:member_xlsx_export`, require CMS 10.0.52, minimum PHP 8.2 and the exact `extended_compatibility` object defined in [Core policy](../../sources/addon_install_policy.php). This version requires installer API 1, stream API 1, export scope, schema 2, no dependencies and both predecessor conflicts. The minimum and maximum must equal the same reviewed Extended target. PHP 8.2 through 8.5 and ZIP are required.
3. Check the reviewed digest, addon version, installed distribution, stream task, installer and legacy conflicts. Incompatible entries remain visible with a reason but cannot be selected. Direct requests refresh eligibility before download and again at confirmation.
4. Verify the staged TAR digest, unambiguous metadata and agreement with the signed entry. The managed installer separately checks the complete payload, ownership and extraction state. Manual archives cannot enable an unapproved build. No catalogue can populate the Core approval lists.

## Private checks

The synthetic target 2099.01.1 is deliberately outside the release line. Tests substitute approvals only in isolated copies. On PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 the CLI tests exercised disposable Ed25519 signatures, incompatible and stale entries, ordinary controls, review and confirmation, stock TAR reads, extraction and literal XLSX cells. The CLI harness substitutes CMS functions, INI parsing and database lookups. A copy of the current 101-entry feed signed with an ephemeral test key remained browsable. This was not a production signing operation.

Before distribution, rehearse the candidate with the actual installed loader, database, grants, Admin Zone, scheduler and lifecycle on the final package bytes. Select a real target only after that review. Changing the target changes the archive digest. Rebuild and repeat the checks before any approval or publication.
