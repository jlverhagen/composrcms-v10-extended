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

## Refund lifecycle review

The private tests called `handle_confirmed_transaction` in `sources/ecommerce.php` directly with synthetic PayPal-labelled data. They did not authenticate live provider messages or exercise a checkout. Each fixture used synthetic completed parents for a cart order, a group subscription and a custom Pointstore product. Each full refund, partial refund, reversal and canceled reversal was delivered twice for each parent. Three additional notices per fixture referenced a missing cart parent.

| Case | Observed dispatcher result | Referral state |
| --- | --- | --- |
| Cart order or usergroup subscription | No child transaction stored for these notices | Unchanged |
| Missing cart parent | No child transaction stored | Unchanged |
| Custom Pointstore product | One review transaction per distinct adjustment ID despite replay | Unchanged |

The dispatcher first calls `ecommerce_pointstore_adjustment` for `Refunded`, `Reversed` and `Canceled_Reversal`. A PayPal notice returns from that branch even when the helper does not recognize a Pointstore product. This bypasses the usual transaction insert and product callback. The tested cart and subscription adjustments therefore leave a gap in the local transaction log. Pointstore permission-grant revocation has separate conditions and was outside this test. Other providers can take a different route. Subscription cancellation is distinct from a payment refund.

## Recommended follow-up

Preserve non-Pointstore adjustments as review-only records with provider, adjustment and parent identifiers. Test duplicate and conflicting IDs, missing parents, partial amounts and reversal cancellation before enabling that change. Define an explicit credit policy for each case. Do not infer a revocation from an email, timestamp, or order total. New credits need an explicit event link before automated reconciliation can be reliable. Historical rows and unfinished claims should remain intact.
