# Workflows #243 modernization

Reviewed against Core 41b76ce3. The exclusion in #244 remains in force. This review makes no changes to the 18 historical payloads, either distribution, existing data or installed behaviour.

## What needs preserving

The registry requires Galleries and Unvalidated. The legacy integration covers galleries, images and videos. Gallery names are string keys. Image and video IDs are stored as text in workflow_content. Keep the original type and exact key together. Never coerce a gallery name to an integer or merge records based on a common number.

The admin_workflow module declares five tables. A read-only review should account for the following without exposing notes or personal information in logs.

| Source | Review before any migration |
| --- | --- |
| workflows | Keep IDs and translated names. Report missing or multiple defaults separately. |
| workflow_approval_points | Preserve workflow membership and positions. Flag empty definitions and duplicate positions. |
| workflow_permissions | Resolve each point and group. Flag missing groups, duplicate links and points with no eligible groups. |
| workflow_content | Preserve exact content keys, workflow binding, original submitter and private notes. Flag unknown types, missing targets, duplicate bindings and absent workflows. |
| workflow_content_status | Preserve all rows and original actors. Report missing, conflicting, duplicate or foreign points, unknown status codes and missing actors. |

The schema describes positions as guidance. The addon description presents ordered levels. Preserve positions without assuming strict sequencing for past decisions. The status table has no per-decision timestamp. A larger row ID alone cannot establish historical permission or the content revision approved. A missing status is never evidence of approval. Keep historical validation separate from any new decision.

## First acceptance boundary

Use synthetic snapshots only. Include absent and partial schemas, a named gallery, numeric-looking names, an image and video with the same ID, inherited and explicit assignments, ambiguous defaults, omitted statuses and conflicting decisions. Compare repeat runs and input snapshots. Record counts and reasons without writing definitions, changing visibility, dispatching notices or copying private notes into reports. Flag inconsistent reads for retry rather than treating a partial snapshot as complete.

Any later write path needs an explicit decision on ordering, inheritance, edits after approval and final publication. Recheck the current content, point, workflow, reviewer and permissions at action time. Plan interruption and concurrent decision tests on MyISAM first, then experimental InnoDB. Keep gallery, form and moderation customizations intact. Native gallery transformations previously passed syntax checks, which do not establish runtime acceptance.

See [the retained exclusion evidence](php-w15-workflows-exclusion-2026-12-04.json) and [Core #243](https://github.com/jlverhagen/composrcms-v10-extended/issues/243). The initial scope above describes the baseline.

## First development checkpoint, 2026-12-31

The selected direction is backward-compatible modernization of the existing addon for galleries, images and videos. The addon name, registry, 18 excluded paths and five-table schema remain unchanged. This is an excluded development candidate. Do not install it on a shared site.

- Bind the review to a single stored assignment, the correct workflow and an accessible gallery category. Resolve gallery names as text and canonical media IDs as integers. Core has no gallery validation column, so a gallery decision does not write one. Media inherit from the category rather than the title.
- Check membership for each approval level. Preserve other groups' decisions. Missing statuses count as pending. Ambiguous, foreign or invalid rows stop the operation. A notes-only request cannot toggle media visibility.
- Preserve group grants on metadata-only edits. Check submitted groups before changing the definition. Refuse structural edits or deletion with outstanding references, and refuse implicit deletion of the last level. An unused level is removed by point ID without granting approval.
- Reattaching the same assignment preserves its ID, notes and decisions. A conflicting reassignment stops instead of removing history. This is an interim restriction. Resolve reassignment, gallery rename and actual content deletion with a recoverable history policy before deployment.

### Evidence

Core fdc13394 and Hub e632554e. The Hub diagnostic accepts the historical baseline or the exact reviewed changed blobs. It still rejects publication. Run hub/tests/run_workflows_diagnostic.py with a private disposable Core checkout, including historical commit 3f41d344, and a separate output directory per runtime.

- PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed 270 assertions across 64 cases with captured effects. All three gallery transformations applied and passed syntax checks. The transformed controllers were not executed in these probes.
- Each runtime passed three Core export rejection fixtures. Hub rejected explicit packaging with no archive. Four Hub scope tests passed. No selection or publisher changes.
- A separate private CMS bootstrap used the native database adapter with randomly prefixed temporary tables on MyISAM and separately on experimental InnoDB for each runtime. All eight runs passed. The reduced schema exercised gallery names including 007, image and video ID 7, repeat attachment, notes retention, pending rows, in-use detection and rejection of noncanonical media IDs. No existing tables were converted. SQL coverage did not include the full approval handler.

### Remaining work

Keep #243 open. Test complete installed workflows, activation and upgrade preservation, stale forms, request checks, notification privacy and delivery, current visibility and permission changes, authenticated browser behaviour and concurrent edits. Multi-step changes are not yet atomic or recoverable after interruption. Validate the actual gallery, moderation and form integrations together. Preserve the prior order-as-guidance behaviour pending a separate policy decision.
