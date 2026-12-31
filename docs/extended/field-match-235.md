# Usergroup Field Match, Core #235

Development checkpoint, December 30, 2026. Core release 3eddc116, tested
branch code b2c2dd34. Keep #235 open.

## Scope

The hook joins profiles to existing members and applies one deterministic
member ID order to the distinct union before paging. Count uses the same
join and predicates. A profile without a member cannot independently match.
Names and binding semantics for existing members remain unchanged.

The native field setter and bulk profile path invalidate affected request
results after storage. Group and list field definition changes clear the
hook structure and request results alongside the existing persistent cache
deletions. No automatic membership writes or database migrations are added.
The hook and Core changes need joint testing when distributed separately.
Older copies of the addon can still retain their original static caches.

## Private checks

- PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 lint passed. The updated isolated
  probe ran eight scenarios per version with 616 cases and 1,216 assertions
  in total, no failures. Scenarios include interleaved pages, overlapping
  fields, orphan rows, missing and duplicate names and same-request edits.
- A closed copy of a stopped synthetic fixture used a separate datadir and
  socket-only MariaDB. All eight combinations of those PHP versions and
  temporary MyISAM or InnoDB tables passed. No existing tables were converted.
  The initial native setter fixture omitted field metadata and failed. The
  replacement includes definitions and uses the actual hook and setter.
- Run field-match-native-235.php only from an isolated CLI bootstrap after
  verifying both database connections, disabled network and mail, and defining
  PRIVATE_FIELD_MATCH_235 as true. Pass MyISAM or InnoDB in argv[1]. The
  probe shadows four tables on that connection, disables persistent caching
  in the test process and invokes definition invalidation explicitly after
  closing a synthetic group. It does not exercise the administrator UI.

## Earlier review questions

The explicit mapping decision is recorded below. Existing translated names depend on language
and duplicate names still resolve to the last group. Do not infer permission
acceptance from list tests. Check database collation against PHP comparisons,
persistent cache and permission behavior, full edit/delete paths, packaged
upgrade and removal, and interaction with Usergroup Intersection. Pagination
across conventional members and other hooks remains a separate Core concern.

## Opt-in ID mapping, December 30

The default is unchanged. Leave the `usergroup_field_match` key absent from
`$SITE_INFO` to keep matching list values to translated open-group names,
including the historical last match for duplicate names. No automatic conversion
is performed. Existing profiles and stored group assignments stay in place.

For explicit mode, the operator sets a list in the site configuration
(`_config.php`). This illustrative example uses synthetic IDs. Substitute
the actual field IDs, exact stored list values and intended open group IDs.

```php
$SITE_INFO['usergroup_field_match'] = [
    [81, 'Alpha', 78],
    [82, 'Volunteer', 78],
    [81, '01', 80],
];
```

Each row uses a positive integer CPF ID, a nonempty string and a positive
integer group ID, in that order. The first two rules give implicit group 78
membership if either choice matches. Repeated matches count once in this hook.
The option must still be declared on an unencrypted list field. The target
must still be open. Guest, super-administrator and super-moderator groups
are excluded, as is the guest member. Audit group permissions and who can
edit each mapped field before enabling. An owner-editable field allows
members to select the associated access themselves.

- Explicit rules replace all name matching for this hook. Names, language
  changes and duplicate group titles cannot redirect a rule.
- Missing, malformed and ineligible rows are ignored individually. A present
  empty, null or malformed top-level setting grants no implicit memberships
  through this hook. Use an empty list to pause it. Removing the entire key
  restores legacy matching, which can add memberships again.
- Compare the exact stored value, including case, accents, spaces and leading
  zeros. Quote numeric options, including '0'. MySQL-family comparisons convert
  both operands to utf8mb4 before comparing their bytes.
- Review ID reuse after restores, group changes and list edits. A restored
  option or reopened target can match again. Keep a backup of the original
  configuration. Test on a private copy and start a fresh request after edits.
  There is no Admin Zone editor or automatic change to existing settings.

## Verification at 9a1884a8

The isolated PHP 8.2–8.5 matrix passed 1,552 assertions in 640 cases across
32 runs. The closed CMS fixture passed all eight combinations of PHP 8.2.37,
8.3.38, 8.4.29 and 8.5.14 with temporary MyISAM and InnoDB tables. The revised
probe uses the native hook loader and shadows five tables. It checks the
Core implicit membership switch, exact values, primary and manual memberships
including overlap in the same group, profile edits, renaming, option removal,
closure and return to legacy matching. Group and field definition changes use
explicit request-cache invalidation in this fixture.

The first byte comparison disagreed with PHP for an accented value on a
Latin-1 column with a UTF-8 connection. The corrected query passed that
case. The earlier setup errors and comparison failure are retained privately.

At that checkpoint, pending work included persistent-cache and permission checks across requests,
administrator edit/delete and package lifecycle testing, non-MySQL production
drivers and broader interaction with other implicit hooks. The tests do not
resolve Core-wide counts across conventional and implicit membership sources.

## Package and permission acceptance at 15afb822

Four closed synthetic copies ran 38 phases each with a separate PHP CLI
bootstrap per phase and filesystem persistent caching. The MyISAM copies
used PHP 8.2 and 8.3. PHP 8.4 and 8.5 used freshly populated InnoDB schemas
in isolated socket-only MariaDB instances. No existing tables were converted.
Mail and external requests were disabled for the test processes.

The first run exposed stale hook discovery after installation and a stale
forum driver and privilege decision after a profile edit. Removal also left
a cached reference to the deleted hook. Core now resets hook discovery before
cleanup can repopulate the persistent inventory. Field Match invalidation
also clears derived membership and permission decisions. Uninstall clears
loaded Field Match decisions when clearing caches. Both Core and addon
changes are needed for this result.

Use probes/field-match-package-235.php only as a fixture include outside
the site root, with the native probe's isolation checks and a private
package-fixture.flag. The driver must bootstrap the closed core subdirectory,
provide old and new registry and hook source trees, and start without the
addon installed. Leave the mapping absent before setup and for legacy phases.
Otherwise configure the exact Field235 choice using the generated field
and group IDs from field235.json before CMS initialization. Never copy the
fixture configuration to a real site.

The successful sequence was:

```text
old new install setup legacy-first upgrade warm on revoke off grant
legacy-warm legacy-rename legacy-off legacy-restore legacy-on
legacy-drop legacy-off legacy-add legacy-on rename on close off open on
restore drop off add on remove removed reinstall again warm
delete-field off
```

Use delete-group instead of delete-field on 8.3 and 8.5. All 152 phases
passed. Native TAR creation used the release 3eddc116 and candidate trees.
Installation, same-version refresh, uninstall and reinstall verified
registration, file changes and discovery across requests. The probe checks
a synthetic privilege against direct implicit membership and the forum
driver, a nonmatching member, retained primary membership and administrator
zone access. Native administrator actions exercised rename, close, reopen,
list option removal and restoration, and deletion. Legacy matching tracked
the renamed title while explicit binding followed the ID. Removing the
addon withdrew access immediately and on the next bootstrap without
erasing the stored choice. No manual cache flush was needed in passing runs.

The ten changed PHP files passed lint on all four PHP versions. The isolated
matrix passed 640 cases and 1,552 assertions across 32 runs. All eight native
temporary-table checks passed again. These results cover native action APIs
and a local TAR refresh. Browser forms, signed catalogue delivery, other
cache backends, other implicit hooks and non-MySQL drivers were outside
this run. Cross-source counting and pagination remain separate.

## Intersection and pre-merge review at 61feb704

The stock Usergroup Intersection example and Field Match both targeted
synthetic open group 11. The closed MyISAM fixture used field 39 and the
same exact choice as the package test. Run field-match-intersection-235.php
in place of the package probe after setup, using a fresh isolated bootstrap
for each of explicit-admin, explicit-self, legacy-admin and legacy-self.
The probe shadows the secondary membership table on that connection only.
It temporarily changes the synthetic choice and restores it in a finally
block. Retain the disposable backup for interrupted runs.

All 16 PHP 8.2 through 8.5 runs passed. Validated memberships in 5, 7 and 8
kept the target privilege when the field stopped matching. An unvalidated
third prerequisite with a nonmatching field did not grant access. Each hook
agreed with its own list and count. Restoring the field restored both sources
without adding a conventional target membership. The stored choice and
administrator access were preserved. The initial fixture used an unsupported
same-name CREATE LIKE and then compared keys of a reindexed Core list.
Both test assumptions were corrected before recording results.

Core returned one distinct member but a raw count of two with both hooks
active, and one with Intersection alone. This is the cross-source aggregation
problem in #370. Field Match's own pagination cannot correct it. Intersection
uses conventional prerequisites, so no chaining of implicit grants is implied.
Keep legacy translated-name and collation behavior for existing installations.
Use explicit rules for exact comparisons. No production non-MySQL acceptance
or migration is claimed. Browser acceptance follows below.

## Authenticated acceptance and closure review

On December 30, 2026, the closed loopback fixture ran PHP 8.4.29 and
MariaDB with MyISAM. All seven runtime files matched cd491ce0. Both
implicit hooks were present. The disposable router initially blocked
the asynchronous Edit tab. Allowing the native profile_tab edit request
only for the synthetic subject resolved it. No product routing changes
were required.

An authenticated administrator used Edit > Profile on member 5, whose
Choice235 list field was bound explicitly to open group 11. The browser
reported a successful save in both directions.

| Stored choice | Profile and newly loaded group roster | Independent CMS checks |
| --- | --- | --- |
| Other | Field235 disappeared, empty roster, editor reopened with Other | Conversr, forum driver and synthetic privilege all denied |
| Field235 restored | Field235 returned, one matching secondary member | All three granted, control member still denied |

Primary group 4 and zero stored secondary assignments were unchanged.
The administrator returned to the Admin Zone member manager and the
closed-site notice remained present. No PHP warnings, notices, deprecations
or fatal errors appeared in the test server log.

The separate package run's cache marker was absent when reusing its probe.
For this browser check a private copy used the reviewing administrator ID
and skipped that marker assertion for on/off. It checked actual decisions
on fresh bootstraps without clearing caches. The earlier package matrix
remains the evidence for cache persistence. The private PHP and database
services were stopped. Backups and diagnostic evidence were retained.

All eleven changed PHP files passed lint under PHP 8.2 through 8.5.
The verified scope covers the opt-in binding, preserved legacy default,
per-hook list/count and paging, mutation invalidation and native package
lifecycle. The browser exercised explicit profile edits on MyISAM.
Other PHP versions, InnoDB, group definition changes and package operations
were exercised through CLI probes. Keep #370 separate for aggregation
across sources. No change to Intersection, administrator configuration,
distribution or database engine policy is required for this review.
