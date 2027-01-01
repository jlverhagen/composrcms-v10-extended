# Workflows #243 initial scope review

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

See [the retained exclusion evidence](php-w15-workflows-exclusion-2026-12-04.json) and [Core #243](https://github.com/jlverhagen/composrcms-v10-extended/issues/243). This document records findings and proposed checks only.
