# Referral payment reviews (#198)

This draft requires the matching Core adjustment recorder and referrals database update (10.02). Default behaviour is review only. There is no automatic mode, worker or external gateway action.

## Administrator workflow

1. Open Admin Zone, Referrals, Referral payment reviews. Only super administrators can open the page or approve changes.
2. Select the linked credit ID. Check scheme, original transaction, purchase, referrer, referred member, trigger, currency and payment notices. Unlinked notices remain in the ecommerce transaction log under ADJUSTMENT_REVIEW.
3. To permit manual approval for a specific scheme, set `refund_mode=manual` within that scheme in `text_custom/referrals.txt`. Missing, unknown and automatic values leave the scheme in review only. This permits review of previously captured links, without backfilling older credits.
4. Read the proposed status. Enter the reason and submit once. If the review has changed, reopen the credit. Disable further approvals by removing the setting. This does not undo past decisions.

## Evidence and accounting

The order and usergroup overrides pass the transaction ID, purchase ID and product code alongside the existing event identity. A new qualification insert returns its own ID. Only one exact completed charge can be linked. The claim must finish before any decision. An interruption between writes can leave an unlinked or unfinished credit. Investigate it separately. Never infer ownership from an address, timestamp or nearby row.

The decision ledger records the original transaction, affected credit, sequence, before and after states, signed delta, actor, reason, time and a snapshot of adjustment references, statuses, amounts, currencies and times. One insert against the credit and sequence primary key decides concurrent submissions. The decision is the adjustment. There is no second balance write or replay of a reward hook. Raw credits and manual overrides stay separate. Adjusted counts include the sum of decisions even when the scheme is returned to review only.

| Evidence | Proposed result |
| --- | --- |
| Full refund or distinct partial refunds totaling the charge | Withdraw one linked credit |
| Partial refund with qualifying balance | Retain credit |
| Product-specific partial basket refund without allocation | Hold |
| One full reversal | Suspend |
| Matching full canceled reversal with the original suspension evidence | Restore once |
| Cancellation without reversal, over-refund, mixed refund and reversal, ambiguous charge, unfinished claim or unsupported notice | Hold |

The first implementation supports the recorded PayPal notices with a common original parent and exact positive charge amounts of at most nine integral and two fractional digits. Review uses the transaction log as retained. Missing or conflicting evidence needs investigation. The review screen does not allocate basket items, modify orders, issue refunds, repay points, change memberships or reset a single-use award claim. It does not solve downstream threshold replay for future purchases. Keep schemes in review only until the relevant reward hooks have been reviewed.

## Private verification

Run `php docs/extended/probes/referrals-report-198.php` with PDO SQLite. The installed checks additionally use separate synthetic databases and authenticated PHP-FPM requests. Verify review-only, disabled manual mode between preview and submit, changed evidence, full and cumulative withdrawal, suspension and restoration, concurrent approvals, history visibility and unchanged raw qualifications. No live gateway is required.
