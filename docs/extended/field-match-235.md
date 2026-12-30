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

## Pending

Agree on explicit field ID, exact option value and open group ID mappings
before changing binding policy. Existing translated names depend on language
and duplicate names still resolve to the last group. Do not infer permission
acceptance from list tests. Check database collation against PHP comparisons,
persistent cache and permission behavior, full edit/delete paths, packaged
upgrade and removal, and interaction with Usergroup Intersection. Pagination
across conventional members and other hooks remains a separate Core concern.
