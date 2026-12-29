# Under18s developer example (#227)

## Maintenance recommendation

Retain the Conversr example and the #228 compatibility guard. Keep its two
payload files unchanged pending an explicit policy decision. Installing
the stock hook can affect effective permissions immediately. The standard
first ID plus nine means Probation. There is no dedicated group, existence
check or configuration UI. The numeric offset can refer to a different or
missing group on a customized site. The hook assumes Core filtered by
binding. Calling its methods with an arbitrary group does not validate it.

The PHP current-member path uses a cached row. Other members and the list
and count paths use SQL. Both compare server calendar components, include
the 18th birthday and normally stop matching the next day. For a February
29 birth in a non-leap anniversary year the comparison matches through
February 28 and stops March 1. Missing rows and absent keys have guards.
All-null does not match, but a recent year alone, impossible dates and
future years can match. A hidden birthday does not suppress inference.
Group names, visible rosters and counts may reveal age information.
Do not use this example for age assurance or access decisions.

Membership is implicit and non-exclusive. No addon-owned membership rows,
scheduled jobs, journals, tables or group migrations exist. A fresh lookup
recomputes the result. Same-request caches can outlive edits or midnight.
Actual probation can short-circuit group resolution. Removing the hook
withdraws its contribution after cache refresh, leaving conventional
memberships and probation in force. Before replacing or removing it, save
the original files, check local edits and group permissions, preview the
effective change privately and verify independent administrator access.
Restore the exact prior files and refresh caches to roll back. Never infer
ownership of an existing membership from an implicit match.

## Separate design if promoted

Require explicit opt-in and an existing dedicated, private, non-privileged
group with verified identity. Reject default, probation and staff targets.
Suspend on deletion or identity mismatch. Never silently remap legacy
installations or overwrite a customized hook. Preview migration and require
administrator confirmation. Use one site calendar and one evaluation date
for both paths. Require a complete valid non-future date, treat unknown as
unknown, end eligibility on the 18th birthday and specify March 1 for leap
births in non-leap years. These are proposals only.

Keep calculation on demand. Invalidate member and permission caches on
edits, deletion, binding changes and calendar rollover. Review Core's
cns_get_group_members_raw and count together before changing them for all
addons. They combine sources differently. Define precedence and validation
filters, deduplicate before stable paging, preserve conventional provenance
and test LDAP separately. Avoid storing dates or member lists in evidence.

## Private characterization, 2026-12-29

Base 5aaa5dbd. Reused the closed disposable installation with matching
hook and Core group APIs. MariaDB 10.5.29, networking disabled. Ran the
installed workflow under CLI after CMS bootstrap, with synthetic temporary
tables on the same connection. Copy the probe as test.php beside the
existing isolated bootstrap's site directory. Use its test phase on a
closed fixture with the addon present, LDAP off and no other implicit
source for this group. UNDER18S_TEST_ENGINE selects InnoDB only when set
to that literal, otherwise MyISAM. No persistent engine changes.

PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 each passed 160 isolated assertions
and 43 installed checks twice per engine (688 installed checks total).
Four unique members counted as six with primary/secondary overlap.
Forcing the request-local probation binding and adding active probation
gave five list entries and a count of seven for the same four members.
A one-entry page could return multiple members. The hook has no ORDER BY.
After direct synthetic date removal SQL stopped matching immediately,
while the cached group result persisted until reset. Both conventional
assignments survived. Direct SQL edits bypass normal profile save events.

Passing characterizes legacy behavior, including limitations. No package
install, upgrade, uninstall, FPM/browser, separate MySQL server, LDAP,
persistent permission cache, timezone rollover or real access acceptance
in this run. Do not infer production readiness from these checks.
