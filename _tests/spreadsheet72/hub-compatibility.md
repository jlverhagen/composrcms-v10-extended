# Installer boundary and future Extended Hub requirements

Decision for [Core #72](https://github.com/jlverhagen/composrcms-v10-extended/issues/72), 21 December 2026. This is a proposed distribution contract. **No published Core qualifies.** Keep both excel_support and sheet72_pack out of the catalogue, Core packages and release branches. Do not migrate an existing installation automatically.

## Ownership

| Owner | Responsibilities |
| --- | --- |
| Core | Archive compatibility and ownership checks, mutual exclusions, install and uninstall locking, recoverable extraction, explicit module installation, maintenance and upgrade coordination. Core owns CSV selection, permissions and the private [bounded export interface](README.md#member-csv-stream-api-1). |
| Private test overlay | [addon_install_policy.php](../../sources/addon_install_policy.php) supplies the one managed package identity, legacy collision paths, module, private directory, continuation keys, release floor and API. The fixture builder includes it and [addon_extraction.php](../../sources/addon_extraction.php) in the integrity inventory. Both must match during guarded upgrades. Never ship this policy as a default Core file. |
| Future Hub addon | Workbook reader and writer, integration with the Core export interface, Admin Zone screens, privileges, scheduling, storage limits, schema migrations, retention and recovery. No copied or transformed Core CSV task, Core source replacement, private fixture switches or legacy library. |
| Extended Hub catalogue | Publish the signed compatibility data and artifact identity together. Filter offers before download, show the reason for an incompatible version and keep the installed version available for review. Core must independently enforce the rules for uploaded and downloaded archives. |

The independent [CSV correction](https://github.com/jlverhagen/composrcms-v10-extended/commit/d6ac793200d385538eeb1f998fe1054a3dac544b) is already on the integration branch. Do not merge the pilot branch wholesale. The overlay is still coupled to a single trusted policy. A production policy source must be available before first install and after removal, including when processing older archives. Never execute incoming PHP to discover policy. General multi-package design and unrelated soft helpers remain separate under [#296](https://github.com/jlverhagen/composrcms-v10-extended/issues/296).

## Compatibility gates for the first distributable version

1. **Identify the target.** Require distribution `composrcms-v10-extended`, base 10.0.52 and the first real Extended release tested with all required capabilities. Record the minimum, tested upper boundary or supported release range, prerelease policy, installer API, CSV interface version, addon version and schema revision in the release review. The existing [Hub manifest](https://github.com/jlverhagen/composrcms-v10-extended-hub/blob/55724e6d3650550fb1b44b7c148fc75924b09340/hub/manifests/addons.json) base CMS range alone cannot express these requirements.
2. **Require agreement.** Signed catalogue, archive and installed capabilities must agree on identity, version, dependencies, conflicts and supported operations. Verify the artifact against the signed record. A manual upload must meet equivalent trust and compatibility checks. Fail before writes on missing or malformed requirements, unsupported APIs, unknown ranges or an older installer. Retain a minimum that older Core rejects. Define and test the public metadata format before choosing an addon identifier or minimum release.
3. **Respect the environment.** Test PHP 8.2, 8.3, 8.4 and 8.5 with required ZIP, XML and text handling available in web and worker runtimes. Check storage limits and supported locking and rename semantics. Keep temporary files outside served paths. MyISAM is required. Experimental InnoDB remains opt-in on empty installations only. No engine conversion or transaction-only recovery.
4. **Protect existing owners.** Enforce reciprocal exclusion with excel_support and prevent coexistence with private fixtures. Check registry, ownership records and residual files under both roots, including ambiguous files2 overrides. Preserve custom files and existing data for manual review. An ordinary addon keeps its historical version rules. The installer must retain administrator access when an addon is unavailable.
5. **Coordinate change.** Require explicit module installation, one schema owner, a recoverable file journal, migration checkpoints and a maintenance lock shared with workers. Core sweeps must respect package ownership. Defer jobs during maintenance. Refuse incompatible Core changes, concurrent writes and unsupported downgrades. Restore matched files and database together when rollback cannot be proven safe. Removal must preserve unrelated tasks and shared files and require a deliberate decision on retained data.
6. **Prove the release pair.** Rehearse the exact signed addon with private full, manual and upgrade Core candidates. Cover ordinary addons, both legacy installation orders, fresh install, upgrades, interruption, resume, uninstallation, rollback, Admin Zone access, CSV parity and unrelated scheduled tasks across all four runtimes. Verify package inventories, old-client refusal and catalogue filtering. Obtain separate approval for publication or shared-site testing.

The current private `min_cms_version="2026.12.1-alpha.42"`, `spreadsheet_install_api="3"` and `requires_absent="excel_support"` remain fixture values only. Rebuild disposable copies from matching sources. Do not mix the old extractor with the new guard, change an active journal or upgrade an in-progress fixture. Imports remain outside the package and restricted to one reversible preference on three synthetic members.

## Stream integration follow-up

The API 3 private overlay requires Core member CSV stream API 1. Revision 2 now packages eight payload files. The task uses the installed Core writer directly. This does not set a public Core minimum.

On a socket-only alpha.42 clone with the candidate overlay, all 17 CSV cases matched the prior corrected output on PHP 8.2 through 8.5 with MyISAM and separately with temporary InnoDB tables. The 15 ID-ordered cases per pair also matched the bounded stream. A synthetic renderer test staged the package task, scratch, adapter and workbook files without registering the addon. It checked the heading and each of 403 unfiltered or 202 opted-in members, guest refusal and scratch cleanup. The installer accepted API 3 metadata and rejected API 2 in the same requests. Rollback matched the initial stock outputs.

Repeat the full installer, signed distribution, authorized browser download and scheduler lifecycle against a future candidate. Do not infer those results from the renderer checks.

## Evidence for the earlier installer split

Run `PHP=/path/to/php python3.11 -m unittest discover -s _tests/spreadsheet72 -p 'test_policy.py'` and repeat for `test_maintenance.py`. The policy suite uses disposable files, stubbed CMS callbacks, an in-memory archive and simulated ownership. It runs the real compatibility, exclusion, locking, extraction and upgrade preflight code with the private policy and a renamed synthetic family. A third case removes the policy and checks refusal. Maintenance tests use separate PHP processes.

On PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 all 12 cases per runtime passed. Two synthetic archive revisions per runtime included both helpers exactly once and listed them in the integrity index. Source hashes matched before and after. These checks do not establish installed web, real database migration, signed Hub or full package acceptance for the revised code.
