# Workflows #243 modernization

Reviewed against Core 41b76ce3. The exclusion in #244 remains in force. The initial read-only review made no changes to the 18 historical payloads, either distribution, existing data or installed behaviour.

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

## Installed lifecycle and recovery checkpoint, 2026-12-31

Core a3debf77 and Hub 6c9341a7 remain development-only. Workflows is still excluded. The native module version is now 2. Upgrading adds workflow_pending with a unique workflow-content key and a temporary plan containing the original reviewer, expected state, requested decisions and private notes. The original five tables remain intact. Treat pending plans as private data, including in backups. Successful completion removes the plan.

### Saving and recovering a review

- The form carries a revision of its definition, grants, binding, notes, target and status rows. A database advisory lock serializes participating approval submissions and administrator saves. Reload after a conflict. This is not a general lock on other gallery editors.
- The handler records intent before writing a status. It withdraws visibility before revocation and publishes only after checking status and notes. An interrupted decision requires the original reviewer to choose resume. Resume checks current access, grants and expected state, accepts steps already completed and ignores new form changes. Conflicts remain pending for investigation. Recovery never replays notification dispatch.
- Review notices use a generic message without submitted URLs, status lists or notes. Explicit author and selected approval-group recipients are deduplicated and filtered for category and page access. The sender and guests are excluded. Delivery remains subject to the normal notification hook. No reliable delivery guarantee is made for an interruption after completion.
- A stale definition or an edit to a definition with a pending decision is refused. The lock does not make multi-step administrator edits crash-atomic.

### Private evidence

- The Core module installer created a legacy version 1 installation. Its populated version 2 upgrade preserved all five original tables' rows and the repeat upgrade returned no changes. A separate empty clone passed clean version 2 installation, repeat upgrade, uninstall (zero workflow tables) and reinstall (six tables).
- On PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 the native loader read the revision and rejected the populated module uninstall callback. The callback was invoked directly. Core's full uninstall dispatcher removes registration and access metadata before calling it. Do not invoke full removal on populated sites. A preflight before unregistering is still needed.
- Private MyISAM tests used the installed database adapter and actual handler code with synthetic identity, forum, language and notification services. Separate processes exited after a status write and after withdrawal notes. No partial approval made the image live. A different reviewer, lost grants, later notes and duplicate resume were refused. The matching reviewer completed each operation without replay or a remaining journal row. Each of four two-worker races had one successful administrator save and one stale rejection.
- The matching Hub diagnostic passed 306 assertions in 69 cases on each runtime. These include captured notification arguments, a late interruption after validation and stale form checks. Three transformed gallery files passed syntax checks per runtime. Core export fixtures and Hub packaging rejection passed on all four runtimes. No archive or live message was sent.

### Version 3 installed checks (supersedes the version 2 removal limitation)

Core 6541582d and Hub 71ec0143 remain development candidates. Workflows stays excluded. The module upgrade creates workflow_recovery alongside workflow_pending. Upgrade the module before trying the new controls. No storage engine is converted.

- Core checks all seven tables before module removal, destructive reinstall, soft addon removal and full addon removal. The module also retains its own guard. This requires the matching Core changes in addons2.php and zones2.php. On a private populated MyISAM fixture with a pending review, all four paths refused. Snapshots of module registration, a synthetic page permission and addon row, workflow records, journals and the sampled helper file matched. The v2 to v3 upgrade kept the prior definition and review data. Empty removal and reinstall went from seven tables to zero and back to seven. A recovery record alone also blocked removal.
- The second disposable schema created the workflow and gallery tables as InnoDB at creation time. Other CMS tables use the seed settings. On both engines, workers exited after withdrawal notes and after a positive status write. A different reviewer and duplicate completion were refused. Original reviewer recovery completed with no repeated notice. Final checks left no pending rows.
- A second connection changed only the case of an image title between the final read and the visibility update. Both engines kept the edit and refused publication. A gallery display name edit during status writes also left the newer name intact and the interrupted plan pending. The visibility predicate compares the base row including binary string values and ignores view counters. It cannot detect edits stored solely in other tables or changes made after publication.
- In Manage Workflows a super-administrator with management and target access can review an interrupted decision by binding ID and confirm its archival. The confirmation is tied to the current administrator, pending plan, definition, binding, target and statuses. It retains the private plan, original reviewer, recovery administrator and time. It leaves saved notes and visibility alone, retains prior decisions and withdrawals, and returns newly applied positive decisions on galleries or unpublished media to pending. It never approves on behalf of the reviewer. Keep the archive private like the original notes. There is no automatic purge.
- Stale and non-admin requests were refused. An exit immediately after archive insertion blocked reviewer resume and allowed administrative retry without duplicate history. Both gallery confirmations used the module route with captured form and redirect services. A fresh image decision could subsequently complete. No live notifications were dispatched.
- PHP 8.2 through 8.5 each passed 326 assertions across 71 cases, transformed source syntax and Hub exclusion checks. Changed PHP files also passed syntax checks.

### Limits at the version 3 checkpoint

Installed handler tests use the real database adapter with synthetic identities, forum, notification and rendering services. Authenticated browser forms, actual gallery editor requests, private delivery, deleted or missing targets and concurrent uninstall versus new data still need separate review. The preflight checks existing records and does not lock out concurrent writers. No release, shared installation or distribution change is implied.

### Deleted targets and concurrent removal

Core fe894a98 and Hub 19480773 remain excluded development candidates. The following checks supersede the previous deletion and concurrent removal limits.

- The four Core lifecycle entry points hold the same database advisory lock as workflow saves, attachments, decisions and deletion cleanup. Nested module and soft removal share the outer lock. After waiting, writers read the current module version before touching optional tables. Legacy installations must upgrade the module before using these writes. This coordinates participating Core and addon code only. Direct SQL, old code and third-party writers outside the lock are not covered.
- Two independent PHP processes raced on an empty disposable schema. When removal held the lock first, the waiting writer refused after unregistering and zero workflow tables remained. With the writer first, removal waited and refused after the definition was saved. All seven tables and the v3 registration remained. All four populated removal paths were also refused.
- Native gallery add, edit and delete ran twice on both MyISAM and the isolated InnoDB workload tables. Each deletion archived the exact synthetic gallery binding, both status records and a pending plan before clearing live workflow rows. No content was recreated. Deletion archives contain private notes and decisions and must be treated as private data. The archive actor for native deletion is the deleting member.
- For pending reviews with a missing binding or confirmed missing target, an administrator can explicitly archive remaining records. A permission failure alone does not establish deletion. Restoration after preview invalidates confirmation. Changed notes after interrupted archival block cleanup. Reconciliation occurs by binding ID and does not search for substitute content.
- The diagnostic ran 352 assertions in 76 cases per runtime on PHP 8.2 to 8.5, with transformed source checks and Hub packaging refusal. The synthetic cases cover gallery, image and video deletion, missing bindings, changed history and restored targets. The installed gallery API checks at this checkpoint were CLI calls. Browser results follow.

### Authenticated browser acceptance (2026-12-31)

The closed, loopback-only PHP 8.4 fixture used a confirmed synthetic administrator and the Workflows changes from fe894a98. The workflow helper, Admin Zone module and gallery editor and API overrides matched the candidate. This was a private overlay on a retained test installation. The test router needed the CMS tree endpoint for parent selection. An initial missing-parent validation left the database unchanged. A fresh form with Galleries home selected succeeded. The restored draft did not reliably retain the parent selection.

- Created a gallery through the CMS, edited the title and verified the original submitter, default workflow and both pending stages. Saved a further title change while an administrator confirmation was open. Submitting the old confirmation produced the expected conflict and retained the pending plan. A fresh confirmation archived it without reversing the edit.
- Created and edited an image and a silent one-second video through the CMS using existing site-relative fixture files. Both had numeric ID 1 in different tables. They kept distinct bindings, inherited the gallery workflow and stayed unvalidated. Each edit preserved its two stages.
- Staged synthetic interrupted decisions directly in the private database. All previews and confirmations were made through Manage workflows. Recovery of the missing gallery retained its saved history, status and plan. A legacy decision without a binding was archived without recreating content. Archiving the image left the video's pending plan and partial approval intact until separately confirmed.
- Final checks found five distinct archives by the test administrator, zero pending operations and six live stage rows with status zero across three bindings. The archive recorded the original reviewer separately. The listing and previews did not display the synthetic private notes.
- The CMS logged four validation notices during media submissions and edits, including image titles. Both media recoveries together added zero messages. The final queue count was zero and the private sendmail transport was disabled. These checks do not establish recipient eligibility or actual delivery.

This covers authenticated editor saves and administrative recovery with seeded interruptions. File uploads, playback, ordinary reviewer decisions, notification recipient filtering and a full packaged installation were outside this browser run. Workflows remains excluded.

### Ordinary reviewers, private notices and packaged media (2026-12-31)

Core e1509f52 and Hub ea4a1c75. The Hub test still refuses distribution. The PHP 8.2–8.5 matrix passed 382 assertions across 80 cases per runtime, including effective group membership, independent decisions, withdrawal, paginated staff recipients and unchanged unbound handling. The following private checks used synthetic server fixtures only.

**Package lifecycle.** Core created private archives containing the 18 registry files and addon.inf. A target copied without these files installed version 3 with seven tables on 8.2. Empty uninstall on 8.3 removed registration, payloads and tables. The historical package installed five version 1 tables. The first attempted historical seed omitted an auto-ID column and only seeded the definition and stages. That batch was retained. A separate complete seed used named columns, then upgraded from version 1 to 3 on 8.5. All eight rows across definitions, points, permissions, binding and approval history compared equal, including custom grants, notes and actors. Populated removal was refused. Subsequent same-version refreshes on populated data preserved records, and all final payloads matched. The final refresh used the matching Core submit and upload code. A standalone addon update does not supply those Core changes.

**Reviewers.** The CLI driver provided ordinary member IDs at the handler boundary, captured redirects and stopped notices at dispatch. Installed CNS membership, actual gallery permissions, workflow handlers, rendered forms, database and notification preference hooks ran against the disposable package. No reviewer browser login was used. Separate non-admin, non-moderator groups held one stage each. Both image and video stayed unpublished until the second decision. Withdrawal by one reviewer left the other's actor and approval intact. Saving unchanged decisions with unchanged notes produced zero calls. A notes edit with recipients selected can still generate a notice. No pending operation or logged outgoing message remained in the package test database.

**Notice privacy.** Workflow group recipients are checked against their effective groups. The installed test covered sender exclusion, gallery denial, CMS-zone denial and an explicit category opt-out. The disposable access rows were restored and compared. Standard Core staff validation previously included media details even for bound items. Bound media now keep the staff subscription and intersect it with CMS and gallery access, omit title, link, submitter details and notes from the message and disable CC. An installed control with no binding kept its regular validation subject. Delivery was disabled. These checks cover recipient selection and captured messages, not external mail delivery.

**Multipart uploads.** Offline PHP CGI parsed real multipart bodies. The native image upload and video multi-source helpers and gallery add APIs ran on the private server. The first diagnostic supplied a JPEG poster but the original upload code looked up the URL field and fell back to a generic video image in the editor flow. The corrected Core lookup uses the attachment field. The final run created one image and one silent AVI per PHP version, with generated image thumbnails, byte-identical submitted video posters and two pending stages per item. This exercised upload handling, not playback, browser file selection or chunked uploads.

The shared installation, public distribution and storage-engine settings were outside this test.
