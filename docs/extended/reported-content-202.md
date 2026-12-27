# Reported content - Core #202

For the current decision and operating procedure, see [Closure review](#closure-review). Earlier checkpoints describe the behavior at that stage.

## Request handling checkpoint

Private CLI verification of e7fdfbbc on December 27, 2026. Run `php docs/extended/probes/reported-content-request.php` from a private checkout. The test loads the real module and substitutes in-memory services. No bootstrap, session, database, public listener or mail transport is involved.

PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed syntax checks for the three changed PHP files and 195 cases. The 192 submission combinations cover GET and POST, guest status, forum anonymity setting, omitted or explicit anonymity, missing or empty or usable metadata links, and simulated CAPTCHA acceptance or rejection. Three form cases check the link contract. The disposable worker ran unprivileged and removed its scratch directory.

Only POST reaches the submission handler's forum work. Anonymous posting requires a signed-in reporter and current forum permission for anonymity. The generated message and success redirect use the Core view link. Old template URLs can retain their url parameter. Content without a usable view link is rejected. The free-text report remains editable. Core's global request processing owns CSRF checks. These tests do not establish installed CSRF coverage or content visibility.

## Authorization and private destination checkpoint

Both form and submission require the report page, Conversr reporting dependency and current may_report_post privilege. Guests remain subject to that privilege and configured CAPTCHA. A guest cannot choose member anonymity. Reporting grants no read, reply or moderation rights.

For this development branch the supported integrations are validated news and download entries with canonical positive integer IDs. The module checks their installed addon, page and zone, metadata, site connection, actual row, category access and Core view link. The duplicate check follows visibility checks. There is no preview exception for authors or staff. Private messages, composite IDs, other types and incompatible custom metadata are refused until their own view policies are reviewed. Administrators should review custom template links before deployment.

The configured destination must be a unique, non-root, non-redirect Conversr forum. Name and numeric configuration are checked against the actual forum table and driver result. Guest access, active individual grants and group grants outside super-admin and super-moderator groups block reporting, including custom staff groups without either flag. No forum permissions are changed. A forum with no explicit grants remains available to super-admins through Core. Review the audience independently before use.

The module runs the post check and repeats the destination, anonymity and target checks before creating a new topic. It deliberately uses the mediated Conversr write path because ordinary reporters should not need access to staff discussions. No existing topic is looked up by title or appended to. Each accepted submission starts a separate topic pending durable identity work. These are request-time checks, not a lock against a concurrent permission or content change.

### Private results

The same CLI probe now loads Core's reporting privilege and forum anonymity helpers and both real content metadata hooks. PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed lint and 431 cases (1,724 executions). The matrix retains the original 195 cases and adds 232 form and submission combinations for guests and members plus four late refusals. These include a forum becoming public, post validation failure, content withdrawal and anonymity revocation. Access decisions, row reads, URL construction, CAPTCHA, posting and database effects use controlled fixtures. A first fixture run accidentally enabled Points. Restricting it to the intended dependencies corrected the harness. The final unprivileged worker removed its private files.

## Account identity and reporting rounds (module version 5)

Only signed-in Conversr accounts with reporting permission can count toward automatic unvalidation. Display anonymity for members remains subject to the forum setting. The reporter ID is still stored privately, and the form explains this distinction. Never expose these tables as a public report list.

The additive upgrade leaves reported_content session rows untouched. They have no verified account identity, so they neither count nor block a new submission. No session, IP address, posted member field or displayed author is used as the new identity. report_entries has a composite key over content type, item, round and member ID. It retains the private forum, topic, post and timestamp. Each successful submission still creates its own topic. Module removal retains all four tables. Back up both databases before an eventual upgrade. Reverting the PHP cannot reconstruct session records from new entries.

Form display reads the current round without creating it. The form action carries that round. Submitting a stale form fails. The first submission initializes report_rounds. A conditional update checks the round, total and idle marker before reserving it for the account. A losing request must reload. The per-item marker protects nontransactional MyISAM writes. It does not make the forum and site databases one transaction.

Only completed member reports advance the count. A positive canonical configured threshold is required. Reaching it starts the next round only after a conditional change from validated to unvalidated for the same ID and category affects exactly one row. Revalidation then permits a new report, including from a previous reporter. An independent manual hide and restore does not by itself reset the round. Prior entries remain available. This assumes stable, non-recycled member and content IDs.

A nonzero r_busy may mean an active worker or an interrupted operation. No timed takeover, automatic repost or destructive cleanup is attempted. After an interruption preserve the row, entries, content and forum evidence for staff reconciliation. The recorded total may lag an entry when the validation update failed. Unrelated items stay available. Automated recovery is still pending.

### Guest policy

Version 5 supersedes the provisional members-only version 4. Authorized guests with a session can send reports for private staff review, subject to the same target, permission, forum and configured CAPTCHA checks. Their form and topic titles identify the review-only status. Changing between member and guest requires a fresh form. Authorization comes from the current CMS account, not the mode parameter.

The separate report_guest_review table stores a digest scoped to session, item and round, without a raw session token. It suppresses repeated submissions in that session. A changed session can produce another review. This is not a durable person identifier or a rate limiter. A conditional transition from stage 0 (initialized) to 1 (reserved) precedes the forum write. Stage 2 records the resulting private forum, topic and post. An interrupted guest operation requires review and cannot reserve the member counter. Guests never increment a member count, trigger unvalidation or reset the round. Revalidation in a new round allows a fresh review.

### Private verification

PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed syntax checks, 431 request cases and 45 MyISAM checks (1,904 executions). The final run includes the additive v4-to-v5 upgrade, same-session replay, two guest sessions alongside one member below a threshold of three, session changes, mode mismatches and guest review after revalidation. The CLI fixture uses two connections to a new socket-only MariaDB, with deterministic interleaving of competing snapshots. It exercises the actual module and Core SQL builders. Schema translation, CMS bootstrap, user identity, access decisions and forum effects are simulated. It does not establish installed upgrades, concurrent load behavior or notification privacy.

The first database run exposed a missing CAPTCHA fixture function. The corrected matrix passed. Checks include v3 data preservation, upgrade replay, removal and reinstall, anonymous attribution, a changed display choice, a forged reporter field, threshold crossing, stale forms, re-reporting, and a competing category move before the final update. The latter preserved the editor's change and held the target without a second forum post. All disposable databases and workers were cleaned up.

To repeat, use a private checkout under /var/tmp/rc202-XXXXXX owned by an unprivileged fixture user. Use a fresh MariaDB running as nobody with networking disabled, datadir db, socket db.sock and PID file test.pid in that root. Create only the empty rc202 database for socket authentication as nobody. Run docs/extended/probes/reported-content-myisam.php once for each PHP binary. The probe requires mysqli and isolated fixture prefixes. Stop the private server before removing the disposable tree.

## Recovery, moderation policy and audit (module version 6)

This checkpoint supersedes the provisional threshold and recovery instructions above. The additive v6 upgrade creates report_audit and report_limits. Retain the original tables. Back up both databases and verify a writer-consistent connection before deployment. Earlier operations without v6 snapshots cannot be recovered or attributed automatically.

### Policy

Automatic unvalidation requires at least three distinct member IDs. A larger reported_times value wins. Values 1 and 2 use the floor without rewriting the saved option. Malformed, zero or out-of-range values block member submission. Guests are always outside the count and may still submit for review. The unvalidated addon must be installed for the change. An operation in progress holds for staff when policy or counts disagree.

Each vote must match a recorded audit event by member, type, item, round, forum, topic and post. The revision check compares creation and edit times, submitter and category. The final conditional update also requires the item to remain validated. Existing votes without matching evidence cannot authorize a change. The revision test cannot detect edits that leave all those fields unchanged. Direct news and download updates are limited to the reviewed metadata contracts. The staff checklist and news blocks are invalidated as applicable. Integrated cache, notification and hook behavior still needs installed verification.

The initial limits per fixed ten-minute window are five accepted attempts per member and three per guest session, with a shared ceiling of ten guest attempts per Core network bucket. The network counter is checked first, so a subsequent session refusal can consume network capacity. These are attempt limits before reservation. Concurrent losers can consume capacity. The window boundary permits adjacent bursts. Check Core address normalization and proxy configuration before deployment. Scope keys use a site-salted HMAC. No raw address or session is written to these tables. Up to twenty counters older than one day are pruned per admission. History is retained separately.

### Private staff maintenance

Only a CLI process with an authenticated Core super-admin context can call report_history(type, integer ID, round) and recover_report(operation ID) on Module_report_content. No public controller, automatic job or Admin Zone screen is added. History returns up to 500 recent snapshots for that item and round. Treat records as private, including reporter IDs for anonymous posts. Each event records the operation, step, acting account, reporter or guest digest, timestamp, target revision, threshold and known forum references. The module appends events and does not retain report text there. This is operational history, not tamper-proof storage or a log of rejected requests.

Before recovery, stop report workers, confirm no active submission, preserve the databases and inspect the history and current forum evidence. Use one maintenance worker. Do not clear markers based on age.

| Last recorded state | Action |
| --- | --- |
| requested | Inspect manually. Reservation ownership may be uncertain. |
| reserved | Cancel before dispatch. Release only the matching unused reservation. |
| sending, topic, cancelling or unvalidating | Review manually. The subsequent write may already have happened. |
| posted | Verify private forum, topic and post, then finish guest registration or record the member entry. |
| recorded | Verify the entry and evaluate the guarded count and threshold transition. |
| unvalidated | Verify the same hidden revision and finish the round without hiding again. |
| completed or conflict | Return the stored outcome. Conflicts require staff reconciliation. |

Recovery never sends a forum post, guesses from titles, deletes published reports or automatically revalidates content. A review result requires manual investigation. There is no transaction across the forum and site databases.

### Private results

PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed lint, 431 request cases and 100 MyISAM lifecycle checks (2,124 executions). The socket-only MariaDB fixture used real Core SQL builders, two connections and simulated schema translation and forum services. Controlled exceptions and a new worker exercised interruption and replay, including guest completion, missing forum evidence, staff-only access, competing edits, owner and policy changes, matching totals with different post evidence, higher thresholds, separate news and download targets, counter churn and expiry. The enlarged fixture initially assumed a single cleanup emptied all expired counters, then counted a newly created scope against the deletion total. The corrected check reuses both scopes, verifies exactly twenty deletions and checks that subsequent cleanup preserves the active limit. Disposable servers and data were removed.

This does not establish abrupt host failure recovery, full CMS installation or upgrade, live notifications, authenticated browser behavior or concurrent load capacity.

## Installed acceptance - December 27, 2026

A fresh, network-isolated alpha.45 installation used the Core installer, socket-only MariaDB and six MyISAM report tables. Core installed a private unsigned addon archive. The final module and Core mention service were then overlaid in this disposable copy. PHP-FPM 8.2 through 8.5 handled requests against the same database. A fixture supplied synthetic identities and form fields after bootstrap and called the installed module directly. CLI recovery ran separately with workers quiescent. Outbound mail was disabled.

### Reproduction and outcomes

1. Subscribe the administrator, a super-moderator and four ordinary accounts to the private reports forum. Enable web mentions for the moderator and an ordinary account. Include both names as @mentions. Before the fix CNS queued separate topic and post mentions. The topic identified the anonymous reporter and both used the reporter as sender. Ordinary accounts received neither.
2. Use the matching Core member_mentions service with this addon. Report processing isolates pending Comcode mentions and discards report-specific mentions, including on exceptions. This preserves the report text and regular private forum topic alerts. A missing helper stopped submission with zero audit rows on the older Core. Deploy Core first and check custom overrides. No installation or permission settings are changed by this fix.
3. In the final run, anonymous and named news reports, a guest report and three download reports produced seven topics and fourteen web alerts. Only the two staff recipients received each alert. No mention alerts were queued. The anonymous notification used the guest sender and omitted the reporter username. The private audit retained the account. No claim of anonymity from privileged audit access is intended.
4. Seed cache rows for the staff checklist, six news blocks, main_content, main_multi_content, main_awards and an unrelated control. Check after two members and again after three. Only the checklist cleared below threshold. A hidden download cleared mixed listings and preserved news blocks. Recovery after a news hide cleared both sets and preserved the control. An interruption after the guarded hide can leave stale cache rows until recovery. These checks cover database cache entries, not reverse proxies or custom blocks.
5. Interrupt after reservation, topic creation, confirmed posting and unvalidation. Use the exact operation ID for each recovery, never the highest step across reports. Repeated recovery cancelled an unused reservation, returned review for an uncertain topic, counted a confirmed report once and completed the hidden item's round once. The uncertain operation stayed reserved without a second topic. Ordinary moderator history and recovery were denied. A CLI super-admin recorded the completion under their own ID. Staff should reconcile uncertain writes before reopening submissions.
6. Stock guest site-zone access was denied. Grant access only in the fixture. The form rendered and a missing CAPTCHA submission failed with no guest record. With CAPTCHA disabled temporarily in the isolated fixture, restore the option after posting and recover the confirmed guest post twice. The review entry completed with zero member entries and the item stayed validated. Guest reporting never grants site access.

Final lint and regression runs passed on PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 with 432 request checks and 109 MyISAM checks per runtime (2,164 total). The stopped private installation and test databases were removed. Queue assertions do not establish external delivery. The controlled interruptions do not simulate loss of the host.

## Private package upgrade and HTTP request checks - December 27, 2026

The isolated MyISAM fixture used the alpha.45 Core archive with the candidate member_mentions service from a674b98e. Both local unsigned TARs used a private manifest and the five addon files. Version numbers below are module schema versions, not catalogue releases. Tests used Core's install_addon with file and database work enabled.

- Install the release module at version 3. Seed one counted news row and one inactive download row in reported_content. Set reported_times to 5 as an administrator customization.
- Upgrade on PHP 8.5 to module version 6. All five installed files matched the candidate. Five ownership records, both legacy rows and the configured value of 5 remained. All six report tables used MyISAM. No historic entry became a vote.
- Exercise the stock site/index.php front controller using FastCGI requests with separate cookie jars, the rendered form action and Core-generated CSRF tokens. The fixture allowed guest site access. No handler was called directly for these submissions.
- Guest requests with a missing token, unrecognized token, aged token removed by expiry cleanup, missing CAPTCHA or incorrect CAPTCHA produced no change in audit, guest review, entries, limits, topics or posts. The expired token was reported as unrecognized. Missing CAPTCHA returned HTTP 400. Other negative requests produced CMS error screens with HTTP 500.
- Set a deterministic challenge only in the synthetic fixture. With CAPTCHA enabled and a valid form token the correct answer redirected with HTTP 302, creating one topic, one post and one completed guest_review with no vote. This tests the verifier, not a person reading the image.
- A synthetic member session rejected missing and wrong tokens. Valid submission redirected with HTTP 302 and recorded exactly one member vote in round 1. Replaying the submission returned an error with no additional effects. An initial login harness omitted the redirect and received HTTP 400 despite establishing a session. Repeating with the full stock login action returned HTTP 302 and rendered the member form.
- Reapply the candidate archive on PHP 8.4 with populated reports. Sorted row digests were identical before and after for all six report tables, f_posts, f_topics and news. Module version 6, five file registrations and the custom threshold remained intact.

The server-side checks above used no signed archive or shared installation.

## Interactive browser acceptance - December 27, 2026

After the SSH forward became available, the connected browser exercised the retained private PHP 8.5 installation following the version 3 to 6 package upgrade and reapplication. The loopback test server initially omitted Core's script and stylesheet routes. We enabled them and reloaded before member submission. The fixture also enabled the autosave and audio routes during guest testing. No production files changed.

- Sign in through the stock login form as ordinary member 6. Open the report page for news 3 directly. The form included the canonical article link and displayed the customized threshold of five. Submit with the original link and a synthetic note. The success message appeared on news 3. The private topic and post were recorded against the member, with one vote in round 1 and no outstanding reservation. Reopening the form produced the duplicate warning.
- Sign out and open the report page for news 4. The guest notice explicitly excluded the report from automatic unvalidation. A wrong image answer triggered the invalid-code message and created no report. Decline restoration of the synthetic draft and submit the displayed answer from the earlier seeded challenge. The browser returned to news 4. Reopening the form in that session was refused.
- Repeat on news 5 with native image generation. Two misread answers were rejected with no audit rows for the item. Clear only the disposable challenge record and reload for Core to generate a replacement. Enter the visible answer without seeding a value. The browser returned to news 5 with the success message and refused a second report in the same session.
- Check the database after both guest submissions. Each had one completed guest_review, one linked private topic and post, and no member entry. All five news items remained validated. The error log retained its original 17-byte header. The private listener, PHP pools and database were stopped and the disposable installation removed after saving compact evidence.

These tests exercised the native news reporting route directly. They did not test site-specific template links, audio playback or a signed distribution package.

## Closure review

### Identity and retention

Conversr's cns_delete_member in sources/cns_members_action2.php removes the account and its sessions. It does not rewrite the addon ledger. A name change does not create a new vote. A different ID with the old name cannot inherit a report. Never recycle account or content IDs. Restoring a database under different ID mappings requires manual reconciliation before enabling reporting.

- Keep completed reports, original numeric reporter and actor IDs, revision evidence, guest digests and forum references. Do not transfer them to another account or the guest user. Old session-based reported_content rows remain sensitive and excluded from current rounds.
- Below threshold the total reflects recorded reports, including historical reporters. Before automatic unvalidation, check all recorded IDs against f_members through FORUM_DB in batches of at most 100. A missing reporter records reporter_missing and holds the round for staff. This applies to recovery before the hide as well. It does not reverse a completed hide. The check establishes presence at read time, not continued eligibility or protection against a simultaneous deletion on another connection.
- Report text lives in the private forum. The audit contains identifiers even when a forum post is anonymous. Restrict both databases, backups and exports accordingly. Account deletion and addon removal do not erase this history. The addon has no automatic retention deadline for evidence. Short-lived rate counters are separate and cleaned in bounded batches. The history API's 500-row read limit does not delete older events.
- No purge period was selected. Before any separate erasure or retention change, inventory the private posts, legacy rows, current entries, guest records, audit and backups together. Preserve pending and disputed operations. Removing an isolated row can invalidate evidence or change repeat-report behavior.

### Moderator and administrator procedure

1. Moderators review the private forum. Record the content type, ID, round and relevant topic and post IDs privately. Escalate interrupted or disputed actions to a super-admin. Do not post reporter IDs in public replies.
2. Stop new report submissions and confirm workers have finished. Back up the site and forum databases together, including the content revision and validation state. Use one trusted CLI worker with an authenticated super-admin context and writer-consistent reads. The maintenance API has no web route or scheduled retry.
3. Use report_history with the exact target and round. Identify the operation by its full r_op and group events by operation, not by timestamp or the largest step for the item. If the limited history lacks evidence, inspect the preserved records privately. Check the forum is still private and the post belongs to the recorded topic. Compare the reservation, entries, current revision, reporter presence and policy.
4. Follow the recovery table above. Use recover_report only for a verified operation. A first conflict can exit with REPORT_NOT_READY after writing step 90. Read back the audit. A terminal conflict, a review result, a missing snapshot or an ambiguous write requires manual adjudication. A requested event alone cannot establish whether reservation succeeded. Do not resubmit, clear a busy marker, alter history, reassign an account or reconstruct a post by title.
5. Confirm one outcome, no extra post, correct count and round, current visibility and cache invalidation. A terminal conflict may deliberately retain the reservation. Keep that item on hold while staff handle the content through normal moderation. There is no blanket unlock operation. If a repair is needed, prepare a separate reviewed plan against a disposable restore. Reopen unaffected submissions once the evidence is safe.

### Test boundary and merge scope

The #203 [historical Hub matrix](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/47030581153) captured the old session, URL, threshold, topic reuse and connection behavior. Those expectations are superseded by the #202 request and MyISAM probes for this module. Keep the historical run as compatibility evidence only. Do not restore its former behavior to satisfy an old snapshot.

The final private run passed lint, 432 request checks and 121 MyISAM checks on each of PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 (2,212 checks). A separate forum connection and table prefix modeled deletion by removing synthetic member rows before threshold and before recovery. Both retained evidence and left content visible. A 101-member fixture checked the page boundary. The database and scratch files were removed. The earlier installed and browser exercises preceded this last guard. No real account deletion or full installed account-removal flow was performed.

Scope is the developer addon with direct news and download links, private Conversr review, and the matching Core mention helper. No default links or public recovery tools are added. Before distribution verify the matched packages, Core-first deployment and any site-specific template links. A merge does not authorize publication or a shared-site change.
