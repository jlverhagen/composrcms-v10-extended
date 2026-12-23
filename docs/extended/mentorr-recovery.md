# Mentorr recovery review

Applies to Core #178 after #329 and #330. This is an inspection guide. It does not authorize database edits, notification resends or balance adjustments.

## Registration

The CNS member insert precedes the Mentorr hook. A failure in the hook does not prove that registration failed or that the rest of account setup finished. Verify the account by numeric ID and check its validation and registration state first. Keep a backup and preserve timestamps and error logs. Never create another account to repeat the hook.

| Last observable effect | What to check |
| --- | --- |
| No assignment | Check import mode, configured group, eligible membership and lock availability. No mentor can be a normal outcome. A later callback can select a different candidate. |
| Assignment in site `members_mentors` | Check for one row by learner ID. Stop for manual review on multiple rows or missing accounts. A repeated hook skips an existing assignment, including incomplete welcomes. |
| Friendship in site `chat_friends` | The mentor likes the learner. No reverse row is required. An absent row could reflect a member removing a friend. Do not recreate it automatically. |
| CNS private topic | Check the participant IDs, first post and timestamp. A topic can exist without a post. The System label alone cannot identify a specific assignment. Preserve edits and existing conversations. |
| Post or notification | A readable topic is independent of individual `cns_new_pt` settings and the site option for web alerts. An absent alert does not prove failed delivery. Check preferences and queued work before considering any contact. |

The MySQL advisory lock serializes cooperating callbacks for one learner. A timeout skips the operation. The in-process guard suppresses nested calls. Neither mechanism limits registrations across different accounts. A recorded assignment suppresses repeated welcome effects, but there is no automatic repair, cross-account notification throttle or durable receipt linking a welcome to its topic. Do not remove an assignment to force a retry.

## System gifts

Core writes optional history, changes the points field, refreshes the request caches and checks CNS promotion for the learner before Mentorr evaluates the match. A separate Core call performs the mentor award. MyISAM does not make these steps atomic.

1. Identify the originating operation and its timestamp, both member IDs, the original logging flag and the learner's join time. Check the original award time against the half-open interval from joining to 604800 seconds later. A later retry could fall outside it.
2. Compare the originating record and any before/after evidence with both accounts' gift history, persisted points fields and promotion state. Inspect balances in a fresh request. History can precede a failed field update, and an unlogged award has no gift row.
3. Do not repeat the original gift to repair a missing match. A second invocation is a second award, even with identical reason, amount and recipient. Never infer duplicates solely from matching values or timestamps. A separate ordinary positive gift to a mentor could itself reward another mentor.
4. If evidence is incomplete, preserve it for administrator review. Any correction needs independent authorization, a verified backup and reconciliation of the affected account alone. Do not assume that reversing a learner award reverses the mentor match.

## Reproduction and limits

Run `php docs/extended/probes/mentorr-isolated.php` from the repository root on PHP 8.2 through 8.5. The CLI probe exercises actual hook and gift code with in-memory service doubles. It throws at selected boundaries, checks partial effects and retries the registration callback. It does not simulate server termination, database write loss, concurrent balance updates or external delivery. The installed and browser checks are recorded on #178.
