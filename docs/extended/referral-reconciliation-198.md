# Referral event reconciliation and payment adjustments

Core #198, draft #355. Private acceptance of 6b92694893abd509b5b9dcad2c8c11f054aeb370 on 26 December 2026.

## Reviewing an unfinished event

Open **Unfinished referral events** from Admin Zone referrals as a super-administrator. The module route is `adminzone/index.php?page=admin_referrals&type=reconcile`. This view needs the 10.01 event table. It does not create a missing table, retry a handler, mark a receipt complete or adjust credit.

1. Check the claim time and whether processing is still running. The view includes all rows with `r_done=0`, oldest first. A recent entry may be in progress.
2. Record the short reference, scheme, referred member ID and trigger. The reference is the first 16 characters of the event digest for display. Never use this abbreviation as a unique update key. The report excludes the owner token, full key, email and raw transaction ID.
3. Compare the count of credits with the same scheme, referred member and trigger against the subset recorded in the same second. Neither count links an individual credit to this event. A handler may also legitimately have no qualifying action.
4. Compare the original order, payment history, application logs and any independent delivery evidence. If the evidence is incomplete, keep the claim unresolved. A credit alone cannot establish hook or notification delivery. Do not clear a claim to force a retry.

## What private testing established

Four fresh Core alpha.44 MyISAM copies used private PHP-FPM and MariaDB sockets with a local mail discard handler. The test package combined the checked Hub alpha.154 referral archive with draft 10.01 files. The preserved synthetic claim and credit rows were copied into the new fixtures, without the old email addresses or owner values. No shared data or external provider was used.

- PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed 162 CLI checks, including SQLite query-only mode for the reader.
- Admin Zone empty state, two pages of two rows, generated second-page link, displayed counts and reference redaction passed on all four copies. Guests and a signed-in ordinary member were denied. The latter test also called the installed module's access check directly and verified its menu entry was hidden.
- Across four copies, known synthetic order references identified eight claims interrupted before credit and eight interrupted inside the callback. All 16 had six related credits each and one to four same-second candidates. Even the known pre-credit interruptions had same-second candidates.
- Ordered snapshots of receipts, qualification rows, overrides and invitations matched before and after report reads and after adjustment tests. No PHP diagnostics were observed. Both approved batches were removed after verification, retaining checksummed evidence and unresolved cases.

## Original refund lifecycle review before the adjustment recorder

The private tests called `handle_confirmed_transaction` in `sources/ecommerce.php` directly with synthetic PayPal-labelled data. They did not authenticate live provider messages or exercise a checkout. Each fixture used synthetic completed parents for a cart order, a group subscription and a custom Pointstore product. Each full refund, partial refund, reversal and canceled reversal was delivered twice for each parent. Three additional notices per fixture referenced a missing cart parent.

| Case | Observed dispatcher result | Referral state |
| --- | --- | --- |
| Cart order or usergroup subscription | No child transaction stored for these notices | Unchanged |
| Missing cart parent | No child transaction stored | Unchanged |
| Custom Pointstore product | One review transaction per distinct adjustment ID despite replay | Unchanged |

The dispatcher first calls `ecommerce_pointstore_adjustment` for `Refunded`, `Reversed` and `Canceled_Reversal`. A PayPal notice returns from that branch even when the helper does not recognize a Pointstore product. This bypasses the usual transaction insert and product callback. The tested cart and subscription adjustments therefore leave a gap in the local transaction log. Pointstore permission-grant revocation has separate conditions and was outside this test. Other providers can take a different route. Subscription cancellation is distinct from a payment refund.

## Original recommendation

Preserve non-Pointstore adjustments as review-only records with provider, adjustment and parent identifiers. Test duplicate and conflicting IDs, missing parents, partial amounts and reversal cancellation before enabling that change. Define an explicit credit policy for each case. Do not infer a revocation from an email, timestamp, or order total. New credits need an explicit event link before automated reconciliation can be reliable. Historical rows and unfinished claims should remain intact.

## Current candidate for integration review

Use the matching Core and referrals 10.05 database update. The [payment review workflow](referral-payment-reviews-198.md) supersedes the original refund recommendation above. Only explicit per-scheme manual approval can change the effective payment credit. Leave the setting unset for review only. A reward or notification already delivered cannot be retracted by a balance change.

### Notification privacy

- Only current super-administrators with enabled referral staff notifications should receive staff notices. The default is off. Existing settings remain stored. Ordinary notifications target the referrer and respect their notification settings.
- Notifications use the system sender and request no CC. Stock notices show scheme activity and totals without member names, addresses or payment identifiers. Staff notices can link to the protected report. A signup without a referral can generate an optional staff notice only on the join trigger.
- Existing scheme-specific language keys retain positional arguments. Account names and display names are replaced with a generic member label before translation. Check custom text, scheme titles and level descriptions for embedded personal data. Review previously queued messages separately.
- The opt-in staff alert is a review prompt. Confirm eligibility and consult the restricted report before fulfilling a reward.

### Reward callbacks

Legacy systems/referrals hooks still receive eight positional arguments in fire_referral. In order these are trigger, referrer ID, referrer eligibility, referred member ID, qualifying trigger flag, adjusted credit count, distinct invitation count and prior credit flag. The invitation count covers all schemes.

A hook can implement fire_referral_for_scheme with the scheme name followed by those same eight arguments. When both methods are public the dispatcher selects the scheme-aware method once. Hooks run per scheme, and a legacy hook cannot distinguish schemes from its arguments. Check eligibility and the qualifying trigger before granting anything. Keep a separate fulfillment record keyed by scheme, referrer and reward level when granting external benefits.

A duplicate claim or a repeated reward threshold does not re-run the callback. An exception may leave a credit and notification in place with an unfinished event. Later hooks may not have run. Verify external fulfillment before intervening. Do not clear the claim to force a retry.

### Private verification

At 0ae7f7eb07c88a43305fc800747b2da527270df4, PHP 8.2 through 8.5 each passed 356 CLI checks and an installed alpha.44 MyISAM run. Synthetic registrations, direct purchase events, local web notification records, opt-outs, replay, legacy and dual-method recording hooks, and a controlled callback exception were checked. The exception left one expected unfinished event per fixture. No retry issued a second credit. External delivery, arbitrary third-party hooks and production benefits were outside the test.

Before distribution, verify the matching Hub package and upgrade from the published addon on a disposable installation. Preserve custom settings and confirm the new tables exist before processing events. Back up the addon files and database together. Uninstall removes the referral tables and is unsuitable for rollback.
