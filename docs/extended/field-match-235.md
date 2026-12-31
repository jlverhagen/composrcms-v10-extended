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

Still pending are persistent-cache and permission checks across requests,
administrator edit/delete and package lifecycle testing, non-MySQL production
drivers and broader interaction with other implicit hooks. The tests do not
resolve Core-wide counts across conventional and implicit membership sources.
