# Recoverable member updates on MyISAM

## Review decision

Keep this private experiment out of the addon. The existing [reader restrictions and CSV assessment](reader-review.md) apply. The original socket harness below uses a fixed input. The separate [private Admin Zone fixture](admin-import.md) exercises uploads through Core on disposable copies only. Neither registers an import in the package or changes CSV. The test harness runs outside the site through local FPM sockets. Never use the fixture SQL or test adapter on a retained site.

Only one reversible boolean preference is eligible. Require the exact header `ID`, `Username`, `Auto mark read`, then one to three rows in ascending canonical ID order with literal 0 or 1. The fixtures are Import72A through Import72C (7201 through 7203). Require their join marker, validated and unbanned state, ordinary group 4 with no secondary memberships and exact names. Reject self, missing targets, duplicates and unknown columns. No name fallback, account creation, password, identity, consent, group, points, email, rich text or notification writes. This deliberately bypasses the general member editor for one conditional preference update. Other fields need separate authorization, side-effect and cache analysis.

## Request contract

1. Use a closed offline clone with a private MariaDB data directory and networking disabled. Stage a stable, operator-controlled `input.xlsx` outside the site, at most 1 MiB. The digest detects changed bytes between requests. It cannot defend against someone actively replacing files in the staging directory. Keep the original until resolution.
2. Use a confirmed Core session. Require a non-guest validated, unbanned member with Admin Zone, member administration and mass import access plus the private grant. Pass a fresh Core POST token bound to both member and session. Actions require POST. Take the site maintenance lock shared, reject maintenance markers, then take the import named lock without waiting.
3. Call `MemberImport::request('preview', '', -1, $token)`. Read the entire workbook and validate all targets before inserting a plan. The preview lists changed rows only. No-op rows are never updated. Bind proposed changes, old values, actor, mapping, source digest, ten-minute deadline and random nonce to the plan ID. Up to 16 plans may be retained in this fixture. There is no automatic eviction.
4. Review each change. Send the returned plan ID and expected step with `apply` for one change. Recheck all changed rows, including completed ones, and recheck authority before writing. The SQL update also checks the original value, target eligibility and explicit grant. The full CMS permission graph is not locked against simultaneous external changes. Never apply caller-supplied new values.
5. After a lost response use `status`. Even steps count two per acknowledged change. Odd steps record an intent before the member write. If the old value remains, explicitly choose `retry`. If the new value is present, explicitly choose `accept` to finish cache invalidation and acknowledgement without another member write. Neither observation proves who wrote the value. Check for outside edits first. An unresolved odd step blocks new previews and other plans. Stale actions cannot advance a different row.

The plan digest and progress checksum detect accidental damage. They do not authenticate a database writer. MyISAM has no multi-row rollback. A worker interruption can leave a visible prefix. On expiry, source loss, changed identity, unresolved edits, missing or damaged progress, or uncertain side effects, stop and reconcile with the original preview, member records and matched backup offline. Never reset the counter, delete a pending record or blindly replay the workbook. The protocol assumes intact tables and a running database. It cannot resolve disk loss, a server crash or edits that change a value and then restore it.

## Private regression procedure

Use an empty synthetic queue. On an offline fresh_rehearsal clone with the cms_ prefix, provision these additional tables once.

```sql
CREATE TABLE cms_sheet72_import (
    plan_id CHAR(64) BINARY PRIMARY KEY, actor INT NOT NULL,
    body MEDIUMBLOB NOT NULL, step_no INT UNSIGNED NOT NULL,
    stamp CHAR(64) BINARY NOT NULL
) ENGINE=MyISAM;
CREATE TABLE cms_sheet72_import_grants (
    actor INT PRIMARY KEY, enabled TINYINT NOT NULL
) ENGINE=MyISAM;
```

Run `import_cases.verify(fixture)` under Python 3.11 with assertions enabled on each PHP pool. The private adapter must verify the disposable root, socket, datadir, disabled networking and synthetic targets before permitting SQL. Supply root, version, owner cookie for actor 2, Core session helper for actor 3, authenticated req and post helpers returning decoded responses, and socket-only sql returning stripped scalar text. Grant both actors fixture access. Supply header, rows, write using Workbook::write, reset restoring flags 010, grants and empty journal, flags in ID order and plan returning a validated three-change preview key for 101. The test mutates synthetic records. Do not expose the adapter or a session factory over HTTP.

For interruption testing insert temporary barriers into a disposable copy only. Verify worker PID, parent pool and isolated configuration before stopping the worker. At each barrier a concurrent apply must return busy. After interruption disable the grant and check refusal, then restore the grant and inspect status. Reject stale steps and incorrect resolutions. Finish to 101 at step 6 and repeat a completed request without changing members.

| Stop point on first change | Step | Flags | Required next action |
| --- | --- | --- | --- |
| After intent, before SQL | 1 | 010 | retry |
| After SQL, before acknowledgement | 1 | 110 | accept |
| After acknowledgement, before response | 2 | 110 | apply second change |

Also release the first barrier after withdrawing the grant without killing the worker. Expect a conflict at step 1 with 010. Inject an expired deadline at preview creation and require refusal before the first intent. Restore the original class and verify checksums.

## Distribution gates

Before considering a real importer, independently review the private upload, confirmation, recovery and retention pilot. Establish durable audit storage and operational recovery for lost owners and damaged records. Resolve field policy, competing edits, role changes during execution and independent client interoperability. Verify all of these privately before packaging. Keep excel_support excluded.
