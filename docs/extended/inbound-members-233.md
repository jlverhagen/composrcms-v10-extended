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

Applying, undoing and uncertain states block automatic retries. Upgrade the module
to version 2 before resolving. Stop any outstanding worker, verify identity against
the trusted source and check the member record and intervening edits. Enter the
current CMS time zone and explicitly confirm the investigation. Leave the hold in
place if unsure. The same single-host lock guards resolution. It checks the latest
ticket, current link, eligibility and observed value, invalidates member caches and
records the previous state, observation, administrator and time in the journal.
Resolution does not infer who last wrote the value or change the account. To change
it, preview a higher revision and approve separately. Preserve the review table at uninstall. It contains identifiers,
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

## December 30 follow-up

Runtime d1958beb and installed form tests baeb546d. Two separate socket-only
MariaDB fixtures used the existing synthetic MyISAM data and a fresh schema with
212 InnoDB tables populated from that data. No installation was converted.
Both module upgrades from v1 to v2 retained all 134 review rows per worker fixture.

Across PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 on each engine, the following passed

- A paused approval or reversal excludes a second decision and competing preview.
- 32 forced worker exits across the eight combinations. The parent stopped its
  own child immediately before or after each apply or undo write. A fresh process
  checked the expected journal and member values, denied replay and held the next
  preview. Wrong observations and absent confirmation failed. Resolution recorded
  the observation without changing any member field. Repeated resolution failed.
  Any needed correction used a fresh proposal and approval.
- CLI module POST tests including uncertain-state resolution and history retention.

The dedicated worker harness uses a private copy of the installed service with
two pause points. Place inbound-worker-233.php as probe.php beside the isolated
driver described above, create worker-only.flag in that non-web fixture and run
inbound-worker-233.py from there as the fixture user with the absolute PHP CLI
path as its sole argument. Never install the probe or flags in a web root.
These checks cover process loss on one host. Database crashes, multi-host locks,
unrelated concurrent profile edits and live providers remain outside this test.
Guest access was denied at the Admin Zone.

## Authenticated browser acceptance, December 30

Passed in Chrome on the closed, loopback-only PHP 8.4.29 MyISAM fixture.
The private router needed the CMS stylesheet endpoint enabled. The rendered
login page then had no missing images. The owner signed in with a dedicated
synthetic super-administrator. All three installed addon files matched Git at
0798c632. No shared installation or distribution changes.

- Revision 300 produced two pending changes and one unlinked count. Repeating
  the snapshot produced two previous results and no new proposals. An unchecked
  apply focused the required checkbox. Rejecting the second change preserved
  both full member rows. Approving the first set only that account to Europe/London.
  An older tab submitting the same approval received "Decision no longer available."
  Confirmed reversal restored UTC. The journal attributed each decision correctly.
- Duplicate identifiers failed validation with no journal entry. Older and Newer
  returned the expected history pages.
- For the browser recovery form only, staged a single uncertain journal state
  for revision 302 after preview. The separate worker matrix above exercised
  actual interruption. Revision 303 was held. The wrong observation Asia/Tokyo
  failed. Confirming UTC recorded the resolver, previous state and observation.
  Revision 303 then required fresh approval. A conflicting value for the same
  revision held the proposal. Revision 304 matched UTC and required no write.
- Final comparison of both complete synthetic member rows matched the baseline.
  Zero pending, applying, undoing or uncertain rows remained. The private PHP
  server logged no warnings, fatal errors or deprecations. Browser coverage is
  limited to this engine, PHP version and administrator role.

## Closure review, December 30, 2026

Recommend accepting this branch as a private, opt-in prototype. Keep #233
open for the supported replacement decision. The earlier account-sync-233.md
is the design baseline. This review records what was actually implemented.

| Area | Verified boundary |
| --- | --- |
| Direction and authority | An operator supplies a manual snapshot. A super-administrator reviews each proposed time zone change. The submitter may also approve. No unattended application. |
| Identity and migration | Explicit links to existing Conversr members only. No migration of legacy configuration, accounts or secrets. No creation, deletion, group, password, validation, custom field or outbound operations. |
| Source freshness | The operator checks provenance, completeness and current values. The service compares revisions per linked member. No provider, remote database, scheduler or global checkpoint. |
| Recovery | One local application directory. Approval, conditional restore and reviewed resolution tested. A newer recorded revision ends direct restore eligibility. A later correction needs another reviewed snapshot. |
| Installation | Three registry files. Explicit module installation, registration and local configuration required. Native TAR lifecycle covered the original module. The recovery upgrade to v2 preserved journals on both engines. Repeat the complete package lifecycle with the final distribution candidate before publication. |
| Privacy | Use synthetic data only. The journal survives removal. Restrict access to the database and backups. No automatic purge or export. Never remove individual rows as routine cleanup because history guards identity ownership and replay. |

### Distribution decision

Compared the tested Core tree at e1ac9a37 to release 05ccdca4 and checked
Hub main 02d00268. All nine changed paths are additions. None appears in the
stock installer inventory or matches the Hub installer additions. The reviewed
Hub selection omits inbound_members, explicitly excludes user_sync and includes
user_simple_csv_sync. Four Hub exclusion tests and eight offline identity tests
passed again. No Hub change, catalogue addition or package publication is
requested. A source checkout still contains the registry and historical code.

### Before any real deployment

1. Approve the upstream identity guarantee, field authority and method of
   verifying current source data. If a provider is needed, test read-only
   access, partial reads, stale records, failure handling and restart behavior.
2. Agree on retention, member erasure and backup handling. Preserve enough
   identity and revision history to prevent replay. Define how to reconcile
   restores, recycled identifiers and administrator edits before migrating.
3. Review deployment topology, installer ownership and version selection.
   Verify the final clean package and upgrade path, including customized sites,
   before requesting separate distribution approval. Keep legacy exclusion
   in place. Do not run overlapping jobs or convert existing storage engines.
