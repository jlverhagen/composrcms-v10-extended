# Usergroup Intersection developer example (#237)

December 30, 2026. Integrated Core 34e63b24. This is a developer example.
The stock target is group 11. The member must have all three conventional
memberships 5, 7 and 8 through a primary group or approved secondary rows.
Implicit grants from other hooks are not prerequisites. Recheck local edits
and the meaning of these IDs before installing. Never replace a customized
hook with the stock ID list without reviewing it.

## Original diagnostic at 92aa9ecb

Run the baseline version of probes/intersection-native-237.php only through the guarded #235 CLI
bootstrap outside the private web root. Use a dedicated intersection237.flag,
the synthetic Field235 target with its test privilege and a nonmatching
member 6. The bootstrap checks the private database paths, disables mail,
network functions and notifications, and defines PRIVATE_FIELD_MATCH_235.
Use a fresh process for each case. Group changes call native functions and
can write synthetic audit entries. The membership, join history and changed
definition or probation rows use connection-local temporary tables.

The output columns are direct other-member lookup (also verified against
the roster), self lookup, effective Core membership, forum driver membership,
test privilege and presence of the probation group. DONE reports completion
of observations only. It does not mean the decisions were correct.

| Observation | Other and roster | Self | Core | Driver | Privilege | Probation group |
| --- | --- | --- | --- | --- | --- | --- |
| Valid prerequisites | Yes | Yes | Yes | Yes | Yes | No |
| Same request after leaving group 8 | No | Yes | Yes | Yes | Yes | No |
| Pending group 8 | No | No | No | No | No | No |
| Same request after approval | Yes | No | No | No | No | No |
| Active probation | Yes | No | No | No | No | Yes |
| Expired probation | Yes | Yes | Yes | Yes | Yes | No |
| Missing group 8 with stale assignment | Yes | Yes | Yes | Yes | Yes | No |

All five scenarios produced identical results on PHP 8.2 through 8.5 using
the retained closed MariaDB fixture. The original SQLite suite ran 1,764
cases and 3,880 assertions over 20 invocations. These include observations
of invalid SQL for empty prerequisites and an unconditional self match.
They are baseline evidence only. The prior #235 overlap check and #370
cross-source count issue remain separate.

Core applies probation before calling implicit hooks when a probation group
is configured. The SQL path independently tests stored memberships. The
native approval and removal calls do not clear all warm member decisions.
The existing Field Match invalidation helper is conditional on that hook's
request state. Intersection must work independently of Field Match.

## Maintenance scope and configuration

Keep this as a two-file developer example. No settings screen, schema
migration or storage of implicit assignments was added. Use the matching
Core changes with the hook for same-request permission invalidation.

- Keep a backup of any locally edited hook. Compare the site's existing
  `get_bound_group_ids()` return value with the new `get_target_group_ids()`.
  Put the site's single intended target there and keep its prerequisite
  list in `get_intersected_group_ids()`. Leave the validation wrapper in
  place. No installer rewrites a local mapping in this change.
- Use existing positive integer IDs or their canonical decimal strings.
  The guest group is ineligible. Duplicates in the input set count once.
  Empty lists, malformed IDs, multiple targets, deleted IDs and a target
  used as its own input invalidate the entire rule. A different requested
  target receives no results. No lookup follows another implicit rule, so
  there is no recursive evaluation or transitive implicit grant.
- Group permissions remain an administrator decision. Review the target
  and everyone who can grant an input before deploying. Do not use this
  example to provide sole administrator access. Review reused IDs after
  database restores. Custom logic beyond ID changes needs separate review.
- Self, other, count and ordered roster queries share one conventional
  membership predicate. An active future probation deadline suppresses
  this implicit grant even when the configured probation group is missing.
  A null or elapsed deadline permits normal evaluation. Core retains its
  own probation handling for other sources. Stored manual memberships are
  independent. Cross-source aggregation remains in #370.
- This work does not enable or redesign the optional Core implicit sync
  job. That job can replace secondary rows for a bound target. Keep it
  disabled for groups with manual assignments. No sync job was run here.

## Acceptance at 42033c04

The private CLI probe now asserts expected decisions. Pass the case in
argv[1] and MyISAM or InnoDB in argv[2]. The latter selects only temporary
test tables. Use the same guarded fixture described above. No installed
engine was converted. The matrix ran leave, approve, probation, expired,
missing, validate, decline, target, primary, probation-edit, primary-edit,
timeout and manual cases for each engine on PHP 8.2 through 8.5.

- All 104 native runs passed. The hook, roster, count, Core, forum driver
  and synthetic privilege agreed on the single-source cases. With a manual
  assignment, effective access remained after losing the implicit grant and
  ended on removal of the manual assignment. Administrator access remained.
- Approval, removal, probation changes, primary edits and expiry were
  checked after warming permissions. Reversing probation and primary edits
  restored access in the same process. The 16 #235 overlap runs passed.
- The isolated SQLite suite passed 5,484 assertions in 2,092 cases.
  Twelve changed PHP files passed lint under all four versions. An initial
  invalid-rule query tripped the CMS query diagnostic and was replaced by
  an early empty result. A probe initially started the probation edit
  already on probation. It now begins with an expired deadline.
- Hub development 49b69625 ran the Intersection and Field Match audits on
  all four PHP versions against both the existing pin and the candidate.
  The two candidate TARs matched their entries in the PHP 8.2 unsigned
  build of 102 addons and 4,720 payload files. Hub's source pin, catalogue
  and publication workflow are unchanged. Historical negative controls use
  the earlier Field Match probe because old Core lacks the newer helper.

These checks used native APIs and isolated fixtures. They do not cover
browser forms, LDAP, third-party direct writes, signed distribution,
migration of custom PHP, or end-to-end promotion, warning and subscription
workflows. The membership writes in those paths now invalidate cached
decisions. No external billing, notification or publication was attempted.
