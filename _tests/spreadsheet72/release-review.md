# Core #72 release review

21 December 2026. Reviewed [pilot d36e621a](https://github.com/jlverhagen/composrcms-v10-extended/tree/d36e621afe7fbb0ecab5b7d255520cabece7ed7d/_tests/spreadsheet72), Core release c63c0d19, integration 4ae0cf97 and [Hub manifest 55724e6d](https://github.com/jlverhagen/composrcms-v10-extended-hub/blob/55724e6d3650550fb1b44b7c148fc75924b09340/hub/manifests/addons.json).

**Recommendation: keep [#72](https://github.com/jlverhagen/composrcms-v10-extended/issues/72) open and exclude both spreadsheet packages.** The original defect is understood and the replacement works within its private scope. No published Core build provides the required installer API. The Hub manifest contains 101 entries and neither spreadsheet package. This inventory check did not independently verify signatures or downloads.

## Original requirements and remaining limits

| Requirement | Evidence | Release assessment |
| --- | --- | --- |
| Explain the legacy read failure | [Four-version reproduction](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7200058631) | Disabling the external entity loader reproduced the ZIP-stream failure on PHP 8.2–8.5. Preserve Core's XML policy. The legacy addon remains unsupported. |
| Streaming XLSX with bounded resources | [Reader and sweep tests](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7903238118), [Export measurements](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7890681699) | The private parser stages and validates before delivering rows. The 50,000-row tests do not establish end-to-end production capacity. Size concurrent scratch, time and memory use and document oversized export behavior. |
| XML handling and client compatibility | [Reader limits](reader-review.md), [client matrix](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7904188058) | The pilot passed openpyxl, XlsxWriter and a Calc development build. Obtain an independent review before accepting real uploads. Verify stable desktop clients before claiming support for them. |
| CSV behavior | [104 selection cases](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7888783828), [adapter checks](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7903238118) | The opt-in and validated-membership correction is separable. Validate the installed Core task with no pilot, including ordinary CSV, before release. Keep binary uploads separate from CSV normalization. |
| Web use and recovery | [Chrome export](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7890236115), [Admin Zone import](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7903926319), [Chrome recovery](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7904449858) | The real import screen recovered a lost confirmation. The operator's manual sample download was policy-blocked. Automation selected an identical file. Manual download remains unverified. |
| Addon lifecycle and legacy preservation | [Coexistence](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7895572027), [Core rollback](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7898571907), [populated migration](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7902850715), [sweep and cache](https://github.com/jlverhagen/composrcms-v10-extended/issues/72#issuecomment-7903238118) | Protected private builds passed installation, recovery and preservation checks. Repeat with the final package and actual release-builder Core artifacts. Require both installation orders to refuse conflicts before any writes. Never remove legacy files or data automatically. |

## Recommended ownership

| Owner | Work |
| --- | --- |
| Core | Member selection, validation and CSV behavior. Installer compatibility, conflict detection, registration, maintenance coordination and upgrader behavior that must run before addon code can execute. Preserve Admin Zone access when the addon is unavailable. |
| Optional addon distributed through Extended Hub | Workbook code, export adapter, XLSX controls, permissions, job and grant schema, owner-specific delivery, limits, cleanup, review and dedicated scheduling. Publish metadata and archives through the existing signed workflow only after approval. |
| Private test suite | Synthetic member imports, journal and recovery exercises, fixture grants, PHP pool controls, test account helpers and generated packages. Keep all of them outside distributed payloads. |
| Historical source | Preserve existing excel_support installations and data. Do not activate it alongside the replacement or silently substitute the new addon. |

The first proposed addon scope is **export only**, initially ID and Username with the tested opt-in selection. This is a scope proposal, not authorization to publish or a claim of legacy feature parity. Before closing #72, explicitly agree on supported formats and fields and document any deferred legacy behavior. If imports are required for that release, retain the restriction until field policy, role changes, lost owners, durable audit retention, ambiguous writes and recovery have separate acceptance. MyISAM does not provide atomic multi-row rollback.

## Package verification

Run `python3 _tests/spreadsheet72/verify_private_packages.py` from the Core checkout. It builds each standalone revision twice in temporary storage and compares bytes, ownership, installer declarations, transformed reader, CSV copy and absence of the private import entry points. Results for the reviewed source follow.

| Revision | Payload files | TAR bytes | SHA-256 |
| --- | ---: | ---: | --- |
| 1 | 5 | 71,680 | e1420e4be97ccee4ffa0e11742899650ba1ce16f384408259f7919b0853c95df |
| 2 | 9 | 102,400 | 8821bd82a2401445f318c89eb4d792adc2701390b068f18cad1a6f0d56c2b11f |

These are offline builds. The archive check does not install them. Revision 2 includes the Calc reader change, transforms Core's CSV class and scratch calls, and relies on private environment checks. The import screen, worker and journal are absent. The declared alpha.42 version floor alone is insufficient. Both revisions require private installer API 2. Never strip that check to make a package install.

## Order of work

1. Isolate [f2c597e2](https://github.com/jlverhagen/composrcms-v10-extended/commit/f2c597e2762e242e225cbf42e7e57decfcac1999) on the current integration branch. The source CSV task matches release exactly before the correction. Compare installed selections with approved and pending memberships, staff email opt-in, pagination and unchanged headings across PHP 8.2–8.5. Include MyISAM controls and keep experimental InnoDB tests isolated. No engine conversion.
2. Review the eight remaining Core paths separately. The branch hard-codes pilot names and private storage locations. Define the supported capability and upgrade contract, keep the conflict checks effective before extraction and verify ordinary addons and administrative access. Track general installer enhancements in [#296](https://github.com/jlverhagen/composrcms-v10-extended/issues/296) independently. Do not merge the entire pilot branch.
3. Replace the copied CSV task with a supported Core interface that preserves selection and bounded scratch handling. Build a maintainable addon from reviewed source, with explicit configuration and privileges. Retain the private fixture guards. Test scheduling with unrelated tasks, revocation, quotas, interrupted upgrades, retained data, removal and paired rollback.
4. Build private Core and addon candidates together. Verify the actual installer, manual ZIP, upgrader, integrity list, catalogue compatibility and package contents. Repeat the web and lifecycle matrix against those exact candidates. Obtain approval before publication, any Hub merge that triggers publication, or a shared-site change.

The Core CSV correction may proceed independently. The first distributable addon minimum must identify an actual tested Core release with the required capabilities.
