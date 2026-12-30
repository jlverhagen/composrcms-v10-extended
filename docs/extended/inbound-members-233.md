# Inbound member review (#233)

Development prototype. The owner chose inbound only and mandatory administrator review.
The first adapter uses manual snapshots and only the Conversr time zone preference.
A production source and wider field policy have not been selected. Keep user_sync
excluded under #234 and preserve its files, settings and data. Leave user_simple_csv_sync
alone. No scheduler, remote connection, executable mapping, account creation, rename,
deletion, credential migration, group changes or outbound writes.

## Private operation

Install the registered addon from a clean package on a private fixture. Source files
alone are insufficient. Core can treat an existing registry file as an upgrade even
without an addon row. In that case stop and reconcile ownership before proceeding.
Never overwrite a customized installation. The module requires explicit installation.
It refuses legacy user_sync_enabled=1. Check for independent jobs separately.

Synthetic local configuration in the CMS site information array for this test only

```php
$GLOBALS['SITE_INFO']['inbound_members'] = [
    'source' => 'lab',
    'links' => [['001', 5, 1798589568], ['1', 6, 1798589568]],
];
```

Use verified non-recycled source identifiers, integer member IDs and recorded integer
join times. Never derive links from usernames or email. Recheck links after restores
or ID reuse. A timestamp alone cannot prove identity. Source and external keys are
case sensitive ASCII and limited to 64 characters. Disable the configuration when idle.

In Admin Zone page admin_inbound_members a validated super-administrator with member
management access and active CSRF protection can preview this synthetic input

```text
lab|100|2
001|Europe/London
1|America/Chicago
```

Use a trusted, complete export with a positive revision up to nine digits and the
exact row count. Maximum 100 records and 16384 bytes. The header cannot prove
upstream completeness or freshness. Missing records have no effect. Duplicate keys,
invalid zones or malformed input stop parsing before journaling. Unlinked entries
are counted only. Protected accounts and incompatible link histories are held.
Preview records the proposal without modifying members. Compare each identity and
both values with the trusted source before checking the box and submitting Apply.
Reject, apply and conditional restore each require explicit confirmation. The same
super-administrator can submit and approve. This is not two-person authorization.

## Recovery and limits

Use one installation on one host with a common local file lock. Never deploy a new
code tree during review. There is no cross-host lock or upstream checkpoint. Each
linked member has a revision history. Repeat a partially journaled snapshot with
identical inputs. A conflicting value on the same pending revision blocks approval.
A newer recorded revision supersedes pending work. Expired (30 minutes), rejected
or stale work requires a newer snapshot for a fresh proposal. Recheck current
identity and account eligibility at approval. A conditional update touches just
m_timezone_offset. Restore requires the latest applied revision and the expected
current value. Intermediate changes that return to the same value are undetectable.
Concurrent changes in other tables cannot be made atomic by the MyISAM write.

Applying, undoing and uncertain states block automatic retries. Preserve the journal,
compare the local account to both recorded values and verify source ownership and
intervening edits before any separate manual recovery. There is no automated
resolution action. Preserve the review table at uninstall. It contains identifiers,
join time, group ID, old and proposed zones, actors and timestamps. Restrict access
to database copies and backups. The raw snapshot is not saved by this service.
No automatic purge. Define retention and reconciliation procedures before real use.

## Private evidence

Runtime and probe at afd1d268, MyISAM on a closed copy with network-disabled
MariaDB and synthetic accounts. The CLI bootstrap verifies both CMS connections
use the disposable datadir and socket, disables mail delivery and sets PRIVATE_233
only for this isolated run. The probe changes synthetic fixtures. Never run it on
an existing site. Use ordinary members 5 and 6 at UTC, guest 1, administrator 2,
and a separate ordinary member 3. The original moderator fixtures were held.

- PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 passed lint and the installed CLI probe
  before and after package reinstall. Includes module POST rendering, missing
  confirmation, ordinary member refusal, conflicting and expired proposals,
  changed links, stale apply and undo, rejection, replay, simulated interrupted
  states, conditional restoration and full member row comparisons.
- Initial source overlay left the addon unregistered. Retained the failed run.
  Clean TAR install, removal and reinstall preserved 30 review rows and member
  records. After adding the registration check, native refresh and removal on
  PHP 8.3 and reinstall on 8.5 preserved 58 rows and member records. The unregistered
  service refused access. All three reinstalled files matched Git.
- Eight offline identity checks and four Hub exclusion tests passed.
- Still pending authenticated HTTP/browser testing, real process interruption,
  concurrent workers, operator reconciliation, InnoDB fixtures, provider acceptance
  and distribution review. No shared installation or publication.
