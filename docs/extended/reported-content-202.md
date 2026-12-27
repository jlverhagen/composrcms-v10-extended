# Reported content - Core #202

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

## Outstanding review

- Verify native session, CSRF, CAPTCHA, staff notification recipients, forum permissions and cache behavior on a private installed CMS. Review additional content integrations individually.
- Verify native schema management, account deletion and retention policy. Design staff reconciliation for interrupted reservations.
- Verify retained topic and post references on installed Conversr, including moved or removed topics.
- Review the configured threshold, rate limits, competing submissions and partial writes across site and forum connections. MyISAM cannot rely on transaction rollback. Use metadata connection and key contracts, including composite IDs. Verify validation hooks, cache invalidation, staff audit and notification side effects.
- Reconcile historical #203 fixture expectations with the new contract before installed acceptance. Do not run submissions on shared data.
