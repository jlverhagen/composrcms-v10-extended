# Community Billboard review for Core #252

Reviewed against Core `ccd71b1463c9bd1b4ff9e8cf61220839c25a2951`. This is a source review and proposed acceptance plan. It changes no purchase, display or moderation behavior.

## Existing behavior and gaps

- [Message selection and edits](../../sources_custom/community_billboard.php) compare activation timestamps before testing for null. A never-activated order can appear used. With no current record, old messages can appear selected. An edit with immediate use checked calls choose again and resets the start time.
- [Admin Zone](../../adminzone/pages/modules_custom/admin_community_billboard.php) presents days on the edit form but does not pass the value to the edit helper. Adding a message takes the supplied integer without the Point Store's positive-days check.
- [Public rendering](../../sources_custom/hooks/systems/symbols/COMMUNITY_BILLBOARD.php) checks expiry only on a cache miss. The cached Tempcode has no associated expiry timestamp. The [staff checklist](../../sources_custom/hooks/blocks/main_staff_checklist/community_billboard.php) independently uses the first active row. Neither query orders conflicting active rows. Preserve the configured system-message rotation.
- [Point Store](../../sources_custom/hooks/modules/pointstore/community_billboard.php) converts the day price with intval and multiplies it without checking the range. Confirmation carries the message and days but no quoted price or order identity. The final action inserts a queued message and sends a staff notification before charging. A late failure can leave an unpaid order or a misleading notice.
- [Core charging](../../sources/points2.php) updates a forum field and then writes a separate charge log. The field is clamped to signed 32-bit bounds. A transaction on the billboard table alone cannot establish that both writes succeeded. Do not infer settlement from a matching amount alone.

## Proposed policy for review

Keep staff selection manual. A null activation is queued. A previously activated message is current only if selected and within its paid interval, including the start and excluding the end. Otherwise it is historical. Expiry returns to the configured fallback without approving another message. For ambiguous imported state, preserve all rows and flag the conflict for staff. Do not change activation time on a text-only edit.

Treat an explicitly configured zero day price as free if approved. Reject missing, malformed, negative and out-of-range prices. Validate positive days and arithmetic before any writes. Reconfirm a changed quote. Preserve the existing privileged affordability exception unless a separate policy changes it. Decide whether staff can change purchased durations and how to handle an order with uncertain payment before enabling those changes.

## Private acceptance plan

The [December installed checks](php-w15-billboard-composer-2026-12-14.md) explicitly cleared the cache for expiry and did not complete a valid purchase. Retain that baseline separately from the new tests.

1. Exercise never-used, expired, deselected, future and duplicate-active rows. Check staff selection, checklist and public output against a controlled clock at start, one second before expiry, exact expiry and one second later. Test with cache off and with warmed persistent cache across requests, without manual eviction. Include database failure and recovery.
2. Check add, edit, deactivate, reselect and delete with a warm cache. Verify notes, original owner, translations, duration and start time. Include legacy rows and conflicting administrator edits.
3. Test disabled sales, missing permissions, invalid days, free and malformed prices, arithmetic limits, insufficient balance, exact balance, changed quotes and simultaneous confirmations. Use synthetic points only. Verify queue ownership, amounts and charge logs by order.
4. Interrupt after each write and at notification delivery. Retry the same confirmation and a separate legitimate order. Require one settled charge per paid order, no premature staff notice, no automatic duplicate debit and a visible recovery path for ambiguous outcomes.
5. Repeat with default MyISAM and separate opt-in InnoDB fixtures on PHP 8.2–8.5. Check packaged upgrade and rollback against populated installations, authenticated forms, recipient privacy, Comcode rendering and narrow layouts. Capture notifications locally.
