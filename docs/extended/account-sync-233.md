# Account synchronization replacement (#233) - initial design review

The legacy user_sync addon stays excluded under #234. Preserve the five
registry payloads, local customization and all existing account data.
The separate user_simple_csv_sync package remains included. No code here
loads a customization file, connects to another system or enables a job.

## Why start with comparison

The old inbound path concatenates username fields and looks up a mutable
name. It also advances the cron marker before work completes. The outbound
query hook relies on observed SQL text, and its edit and deletion paths
are unfinished. The December 4 diagnostic and exclusion reports document
the reproduced failures. Patching the PDO argument list would not resolve
account identity, conflict handling or recovery.

## Proposed comparison contract

1. Start with a complete, consistent snapshot of both sides. A missing
   page, duplicate source key or invalid snapshot must stop the run. Do
   not treat an incomplete read as a deletion or advance any checkpoint.
2. Identify an external record by an administrator-defined source and an
   immutable, non-recycled opaque identifier. Preserve leading zeros and
   case. A source that recycles IDs needs a generation identifier too.
   Map to an explicit local member ID with a recorded creation marker.
   A join timestamp alone cannot prove identity after a restore. Hold
   uncertain links for fresh confirmation.
3. Never infer a link from a name, email address, row order or prior
   composite username. A missing or changed identity, multiple links in
   either direction or protected account requires review. Initially allow
   at most one source per member. Preserve unrelated local accounts.
4. Compare only explicitly selected, typed, non-sensitive fields. Missing,
   empty and null are distinct. A difference is a review item. No default
   winner, automatic creation, rename, deletion, credential transfer,
   validation change, group replacement or administrator change.
5. Return aggregate counts without values. Restrict any future detailed
   view to authorized administrators, keep it out of shared caches, and
   define retention before adding a persistent review queue.

## Decisions before implementation

Confirm the desired direction, actual source system, stable identifier,
field authority and conflict policy. A first review can use a supplied
synthetic export or a read-only adapter. Never import legacy PHP settings
as executable configuration. Preserve the old installation in place.
Check for overlapping legacy jobs before activating any successor.

A later write phase needs explicit approval and fresh checks against
both versions. Require one worker per source, a durable per-item journal,
idempotency keys and conditional updates. Stop on drift or an uncertain
result. Reconcile interrupted operations before retry. Advance the stored
cursor only over a contiguous completed range. Restore logging and
notification state on all exits. MyISAM requires recoverable individual
steps and conditional compensation. Never rely on a distributed transaction
or automatically convert an existing installation. Leave InnoDB opt-in.

## Evidence and limits

Run `python3 docs/extended/probes/account-links-233.py` from Core. Eight
tests passed on Python 3.12.16 with in-memory SQLite. Fixtures use invented
labels, IDs and protection flags. The comparison runs with query_only
enabled, repeats inside the same read transaction and checks for writes.
Counts describe links and separately unlinked records, not unique people.
Duplicate upstream keys abort fixture construction.

On Hub 02d00268, the four test_user_sync_scope.py tests passed locally,
including staging, installer and package exclusions and CSV Sync retention.
No production PHP implementation, external integration, real account,
CMS lifecycle, scheduler or failure recovery is accepted by this probe.
