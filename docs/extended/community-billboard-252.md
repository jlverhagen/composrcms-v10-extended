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

## Interrupted orders

A super-administrator can open the outstanding orders link in Community Billboard management. Review the order reference, charge log, member points and staff notification history. A retry of the same confirmation never initiates another charge for an existing order.

- For `charging`, reconcile the balance and charge log first. Mark paid only after verifying settlement. Cancel only if no payment remains outstanding. Leave unresolved cases pending. New paid Billboard purchases for that member wait for this decision.
- For `paid` or `queued`, resume processing. The queue operation reuses the order reference if the message was already inserted. Manual selection still applies.
- For `sending`, verify dispatch before choosing whether to mark complete or resend. If uncertain, leave pending. Dispatch does not guarantee receipt.

Review actions require confirmation and never move points. The ledger retains member IDs, original messages, order details and recovery decisions. Restrict database and backup access accordingly. The module refuses uninstall while orders remain. Back up files and databases together before upgrade. Do not roll back code alone over live purchases.

## Private evidence

The [December baseline](php-w15-billboard-composer-2026-12-14.md) cleared the cache for expiry and did not complete a valid purchase. The following checks used synthetic fixtures and unpublished packages.

- At Core `9f92b9a` and Hub `7ee4115`, the [isolated probe](probes/community-billboard-isolated.php) passed 119 cases and 812 assertions on each of PHP 8.2.33, 8.3.38, 8.4.29 and 8.5.14. The historical controls reproduced 14 expected failures per runtime. All 20 package files matched.
- Installed PHP 8.4 tests covered a populated MyISAM upgrade with two legacy messages and a fresh experimental InnoDB installation. Backdating through expiry without explicit cache eviction left the pending message unselected. The admin handler changed a purchased duration from two days to seven and then one without changing activation, owner, order reference, points or charge count.
- Concurrent submissions of one ticket produced one four-point debit and one queue entry on each engine. Free duplicates made one order without a charge. Repricing invalidated the confirmation before purchase writes.
- Interruptions after debit, message insertion and simulated notification dispatch exercised the review path. Uncertain payment stayed pending on retry. Verified recovery did not debit again, duplicate the queue row or resend a notice marked dispatched.
- An earlier build accepted two distinct 24-point purchases against 40 points while recording only one balance change. The fix refreshes CNS member fields and reads from the writer while serialized. With warmed balances on both engines, one order settled and 16 points remained. Two separate 15-point orders both settled and left 10. The corrected package was reinstalled on both populated fixtures.
- On a separate private MyISAM fixture, an authenticated administrator added an active two-day message with bold Comcode. The list rendered the formatting and the edit form explained the points policy. Two tabs opened the same revision. Saving seven days succeeded and the stale one-day submission was rejected. A fresh edit reduced the duration to one day and deselected the message. The list showed “Used previously” and the original activation timestamp remained unchanged throughout. This browser test used a staff message. The purchased-duration check above used the installed form handler.

## Remaining acceptance

Check member checkout in the browser, simultaneous administrator writes, persistent cache across requests, notification recipient privacy and packaged rollback. The installed checks used PHP 8.4. The four-version probe is isolated. External delivery was disabled. Billboard serialization does not cover unrelated points writers. Multi-host behavior and other database drivers remain unverified.
