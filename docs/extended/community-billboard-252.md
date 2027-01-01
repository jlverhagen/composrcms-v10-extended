# Community Billboard review for Core #252

Reviewed against Core `ccd71b1463c9bd1b4ff9e8cf61220839c25a2951`. The 10.01 development candidate upgrades module version 4 to 5. This review separates the original behavior from the private test results.

## Original behavior and gaps

- [Message selection and edits](../../sources_custom/community_billboard.php) compare activation timestamps before testing for null. A never-activated order can appear used. With no current record, old messages can appear selected. An edit with immediate use checked calls choose again and resets the start time.
- [Admin Zone](../../adminzone/pages/modules_custom/admin_community_billboard.php) presents days on the edit form but does not pass the value to the edit helper. Adding a message takes the supplied integer without the Point Store's positive-days check.
- [Public rendering](../../sources_custom/hooks/systems/symbols/COMMUNITY_BILLBOARD.php) checks expiry only on a cache miss. The cached Tempcode has no associated expiry timestamp. The [staff checklist](../../sources_custom/hooks/blocks/main_staff_checklist/community_billboard.php) independently uses the first active row. Neither query orders conflicting active rows. Preserve the configured system-message rotation.
- [Point Store](../../sources_custom/hooks/modules/pointstore/community_billboard.php) converts the day price with intval and multiplies it without checking the range. Confirmation carries the message and days but no quoted price or order identity. The final action inserts a queued message and sends a staff notification before charging. A late failure can leave an unpaid order or a misleading notice.
- [Core charging](../../sources/points2.php) updates a forum field and then writes a separate charge log. The field is clamped to signed 32-bit bounds. A transaction on the billboard table alone cannot establish that both writes succeeded. Do not infer settlement from a matching amount alone.

## Administrator guidance

Staff choose which message goes live. New purchases wait in the queue. A selected message is eligible from its activation time until, but excluding, the end of its duration. Expiry returns to the configured fallback. It does not promote the next order. Conflicting selections suppress member content until staff resolve them. The public symbol checks current rows on each render and retains the system message rotation.

Use the Admin Zone edit form to shorten or extend a purchased duration. This changes the number of days measured from the original start. It never charges or refunds points and leaves the original purchase in the ledger. Shortening can end display immediately. Extending a still-selected row can restore eligibility. Deselect before editing if the message must stay offline. Reload stale forms and review any intervening changes.

A daily price of zero explicitly allows free orders. Invalid prices, nonpositive days and totals outside the supported range are rejected. New confirmations expire after 30 minutes. A changed quote requires fresh confirmation. The existing self-award privilege still permits purchases above the available balance.

## Notification privacy

The purchase notice contains the unapproved message. Staff need both staff-notification eligibility and current access to the Admin Zone Billboard management page. Subscription remains off by default. Removing management access filters the recipient without deleting the preference. Restoring access can resume an existing subscription. Dispatch suppresses the general site CC address. This cannot recall notices already dispatched.

## Interrupted orders

A super-administrator can open the outstanding orders link in Community Billboard management. Review the order reference, charge log, member points and staff notification history. A retry of the same confirmation never initiates another charge for an existing order.

- For `charging`, reconcile the balance and charge log first. Mark paid only after verifying settlement. Cancel only if no payment remains outstanding. Leave unresolved cases pending. New paid Billboard purchases for that member wait for this decision.
- For `paid` or `queued`, resume processing. The queue operation reuses the order reference if the message was already inserted. Manual selection still applies.
- For `sending`, verify dispatch before choosing whether to mark complete or resend. If uncertain, leave pending. Dispatch does not guarantee receipt.

Review actions require confirmation and never move points. The ledger retains member IDs, order details and recovery decisions. Queueing clears the temporary translation payload. Completion clears the ledger copy of the message. Restrict access to pending and cancelled orders, which may still contain message text. Protect database backups accordingly. The module refuses uninstall while orders remain. Back up files and databases together before upgrade. Do not roll back code alone over live purchases.

## Private evidence

The [December baseline](php-w15-billboard-composer-2026-12-14.md) cleared the cache for expiry and did not complete a valid purchase. The following checks used synthetic fixtures and unpublished packages.

- At Core `9f92b9a` and Hub `7ee4115`, the [isolated probe](probes/community-billboard-isolated.php) passed 119 cases and 812 assertions on each of PHP 8.2.33, 8.3.38, 8.4.29 and 8.5.14. The historical controls reproduced 14 expected failures per runtime. All 20 package files matched.
- Installed PHP 8.4 tests covered a populated MyISAM upgrade with two legacy messages and a fresh experimental InnoDB installation. Backdating through expiry without explicit cache eviction left the pending message unselected. The admin handler changed a purchased duration from two days to seven and then one without changing activation, owner, order reference, points or charge count.
- Concurrent submissions of one ticket produced one four-point debit and one queue entry on each engine. Free duplicates made one order without a charge. Repricing invalidated the confirmation before purchase writes.
- Interruptions after debit, message insertion and simulated notification dispatch exercised the review path. Uncertain payment stayed pending on retry. Verified recovery did not debit again, duplicate the queue row or resend a notice marked dispatched.
- An earlier build accepted two distinct 24-point purchases against 40 points while recording only one balance change. The fix refreshes CNS member fields and reads from the writer while serialized. With warmed balances on both engines, one order settled and 16 points remained. Two separate 15-point orders both settled and left 10. The corrected package was reinstalled on both populated fixtures.
- On a separate private MyISAM fixture, an authenticated administrator added an active two-day message with bold Comcode. The list rendered the formatting and the edit form explained the points policy. Two tabs opened the same revision. Saving seven days succeeded and the stale one-day submission was rejected. A fresh edit reduced the duration to one day and deselected the message. The list showed “Used previously” and the original activation timestamp remained unchanged throughout. This browser test used a staff message. The purchased-duration check above used the installed form handler.

## Checkout, notification and restore follow-up

- The final Core package at `0405ad9` and Hub audit at `b0161bd` passed 119 cases and 839 assertions per PHP version (8.2 through 8.5). All 20 files matched on each of the three installed fixtures. The 14 historical failures remained reproducible per runtime.
- The authenticated Point Store browser flow used a synthetic administrator account. A free three-day order rendered Comcode, entered the queue once and remained unselected. The effective price and original configuration flags were restored. On the final package, cancelling a one-day 200-point quote returned to the store with one prior free order and zero Billboard charges.
- The installed Point Store module ran under an ordinary synthetic member without the affordability exception on both engines. Two days at two points per day produced one owned, unactivated row and one charge. Separate confirmation replays left the balance unchanged. The first run moved 10 to 6 and a new purchase on the final build moved 6 to 2.
- Before the fix the staff hook selected a subscribed staff member without management access. On both engines the final recipient list included only the subscribed administrator, added the subscribed reviewer when granted access and excluded the reviewer again on revocation. An unsubscribed administrator and an ordinary subscriber remained excluded. Clearing the test preferences left no recipients. The isolated dispatch assertion checks the no-CC argument. External delivery was disabled.
- Separate PHP processes shared the native filesystem cache. A marker and a deliberately stale legacy Billboard entry survived across reads. Backdating to expiry suppressed the message without manual eviction. A duration extension exposed the updated text and deselection suppressed it on the next request.
- Before upgrading populated module 4 fixtures to module 5, snapshot the full site and database together with writes stopped. The rehearsal used idle CLI-only fixtures on each engine. Both upgrades retained the active and waiting records with empty legacy order references. Separate restores verified the archive hashes, all 20 original payload files and checksums covering messages, charge history, member custom fields, module and addon records. Both restored copies ran module 4 without the new ledger. All four copies rendered the original message and preserved notes and queue state. The subsequent CC change affected dispatch only.
- For a real rollback, keep writes stopped until the restored code and database have been verified together. If activity resumed after the snapshot, preserve the newer state and reconcile purchases, points and notices before switching back. This rehearsal did not reconcile post-snapshot transactions.

## Closure review for the proposed 10.01 scope

Two PHP 8.4 processes used distinct synthetic super-administrators and the installed Admin Zone edit form on the same paid message. Both verified the same hidden revision before a shared start signal. Each submitted different text, with three days requested by one administrator and seven by the other. A fresh process checked the final database state after both workers finished.

| Engine | Paired submissions | Complete edits | Stale edits rejected | Invariant checks passed |
| --- | ---: | ---: | ---: | ---: |
| MyISAM | 5 | 5 | 5 | 5 |
| InnoDB (experimental) | 5 | 5 | 5 | 5 |

Every final text and duration pair matched the same winning submission. The original owner, order time, activation time, order reference, ledger row, member points used and charge log count were unchanged. Exactly one message remained selected. This exercises simultaneous saves through the installed handler. The earlier browser test exercised a stale form in a second tab.

The authenticated moderation list displayed the pending browser order in the desktop and mobile themes. At a 390 CSS pixel viewport the desktop theme retained its 1000 pixel minimum width. In the mobile version the 404 pixel table scrolled inside its 371 pixel container without page-wide overflow. Use the mobile version on narrow screens.

The proposed scope covers manual moderation, duration changes without settlement, expiry, pricing, recoverable orders and notice eligibility. Retain the existing MyISAM default and opt-in InnoDB policy. Integrate Core before the corresponding Hub version mapping. Publication and installation are separate decisions.

## Remaining limits

Installed checks used PHP 8.4. The four-version probe is isolated. Paid ordinary-member submission used the installed module through CLI. A paid ordinary-member browser session, external delivery and other persistent cache drivers remain unverified. Authenticated browser submissions used normal CMS forms. No independent CSRF assessment or physical-device test was performed. Billboard serialization does not cover unrelated points writers. Multi-host behavior and other database drivers remain unverified.
