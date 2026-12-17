# Shoutr #204 - private history, missing authors and presence

December 16, 2026. This extends the [signed member replay](shoutr-signed-browser-2026-12-16.md). The public alpha.114 package and Core alpha.33 predate this correction.

## Reproduction

Use separate disposable, socket-only alpha.33 restores upgraded from Shoutr alpha.112 to alpha.114 on PHP 8.2 through 8.5. Keep mail disabled. Use three fixture sessions (a synthetic author, an ordinary recipient and the fixture administrator). Start with the retained upgrade row and add six translated CMS message rows in one room, using the native Comcode storage helper.

1. Add a public message and two different private messages by the author, addressed respectively to the ordinary member and the administrator. Add an ordinary system row, a private system row and a public tail marker.
2. Read the uncached block at max 20, the bundled shoutbox function for the candidate comparisons, and the installed polling handler with no_reenter_message=1. Compare marker sets, profile links, active row counts and history counts.
3. Rename the synthetic author in the isolated forum database. Re-read as recipient and as the renamed author. Then point only that author's synthetic messages at a verified absent member ID. This simulates orphaned history without deleting any account.
4. Restore closure and stop each worker. Repeat using the amended addon with stock Core and then with the Core corrections.

## Results

The initial block and polling paths showed both public markers. Each recipient saw only its own private marker. The sender saw both. Neither system marker appeared in these read-only responses. After the sender rename, the profile displayed the current name and the sender still saw both messages. These checks concern the native CNS provider and do not establish behavior after a recipient rename.

The block left presence and all seven history rows unchanged. The first ordinary poll changed the member's active row count from zero to two while history stayed at seven. Subsequent reads retained those counts. Polling therefore still participates in Core presence even when entry messages are suppressed.

On PHP 8.2 through 8.4 an absent author produced an empty profile ID in the original blocks. PHP 8.5 raised a null array offset deprecation in forum_stub.php at line 215, converted to an exception by the harness. Unpatched polling linked to the nonexistent numeric ID. The corrected renderers use the stored member ID and render escaped plain text when the provider returns null. Shoutr can also determine this on older Core.

Across twelve restores, 190 rendered responses met their version-specific expectations and two unpatched PHP 8.5 cases reproduced the expected exception. All 72 combined candidate responses passed, including the bundled renderer. No fixture workers remained. The Hub package audit passed 146 cases and 2,416 assertions on each runtime, including the new stable-ID and escaped-label checks. Historical tests still exercise the original lookup.

## Additional checks on commit 6cad7707

Eight further private restores covered two scenarios on PHP 8.2 through 8.5. All returned to closed state. No workers or nonempty PHP diagnostic logs remained.

- Recipient rename. An ordinary recipient saw the original private marker before changing the account name. After the rename, the same signed-in member saw the public tail but no original private marker in Shoutr, the native shoutbox or polling (12 of 12 responses). The provider resolves the recipient from the stored name. Treat this as an unresolved history issue. A durable solution needs stable recipient IDs and a policy for legacy names. Do not infer historical ownership solely from a current name.
- History underfill. Append seven ordinary rows private to another account after the visible tail. The same reader saw four messages with max 20 and zero with max 2 on every runtime. Neither view exposed the filtered marker. The query selects three times the requested count before filtering. A bounded search for older visible rows needs a separate decision about the read budget and block maximum. The existing chat backlog setting describes opening a room.
- The repository client probe passed 59 assertions on Node 24.24.0. This checks a synthetic DOM, timers and AJAX. See [the earlier Chrome pass](shoutr-signed-browser-2026-12-16.md) for actual browser coverage on alpha.114.

## Boundaries

No shared CMS or public catalogue update. Keep #204 open for the history findings, a consolidated release replay, other providers and outstanding accessibility coverage. No invalid-token or assistive technology claim is made.
