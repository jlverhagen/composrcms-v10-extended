# User Mappr #231 - private member map

## Member experience

Sharing starts off. A member chooses a nearby point in half-degree steps,
checks the consent box and submits the form. The point and display name
are visible to signed-in, validated members with directory access. Half a
degree of latitude is roughly 56 km. East-west distances vary by latitude.
This gives an approximate location and does not guarantee anonymity.
The same published point appears on all matching maps on this site.

The map never imports or updates private profile coordinates. It requests
no device position. A member can publish a different point or stop sharing.
Withdrawal clears the stored point and advances the revision so an older
form cannot restore it. Already rendered pages must be refreshed. Screenshots
and copies made by previous viewers cannot be recalled.

## Implementation and deployment notes

* Block version 3 requests a database update. Its site table uses member ID
  and join time, revision, visibility and two nullable integer grid ticks.
  No existing profile values imply consent. Uninstall clears shared points
  and retains the revision records. Deleted or changed account identities
  no longer join the visible result. Physical cleanup of orphaned records
  remains a follow-up.
* The outer frame has no member data. The local endpoint checks the current
  account and member directory on each request. Only a form POST with a
  current member/session-bound Core token can change a point. The guest
  path, legacy GET writes and the old tooltip lookup do not return markers.
  The old tooltip returns HTTP 410. Display names are HTML-escaped and
  member identity comes from the account ID, independent of the label.
* The local schematic world map and accessible list work without provider
  keys or scripts. Title, width, height, primary-group and display-name
  filters remain. Filters narrow the display only. They are not access
  controls. Legacy provider, automatic geolocation, clustering, zoom,
  center and label-prefix settings are inactive. The three Data Mappr
  shared files and existing GPS fields are unchanged. This does not change
  third-party integrations on separate profile or catalogue forms.
* Before rollout, retain a backup, review local template overrides and
  custom endpoints, complete the block DB update and clear old rendered
  caches. An old customized template may require manual adaptation.
  Do not restore legacy automatic publication as a rollback. Disable the
  block and its routes during recovery. No release or shared upgrade here.

## Private evidence on 2026-12-29

Tested Core 1b369f0f with Hub 23dfee6d on PHP 8.2.37, 8.3.38, 8.4.29 and
8.5.14. Run hub/tests/run_user_mappr_audit.py with --core pointing at
a disposable checkout and --output pointing at a new scratch directory.
The historical comparison needs c251b7a05e5b02982c0af19de67c546caf384b67.
The old isolated probe is for that historical tree. Current behavior uses
docs/extended/probes/user-mappr-231.php and the native Tempcode probe.

Each version passed 75 synthetic checks, 70 native template assertions and
119 shared Data Mappr checks. The historical negative control reported 11
expected failures per run. All 10 payloads matched in each private TAR.
The four builds at that commit had identical SHA-256
9cd3cb5c3a62c39004258371bbcd5d3cc9ce85ff7725ca9d9b30032d3d14209f.
The Hub Node runner passed syntax checking only.

The retained closed CMS ran over socket-only MariaDB 10.5.29. Each PHP
version passed 20 checks on MyISAM and 20 on InnoDB temporary tables.
The CLI fixture used schema-only copies of the member and custom-field
tables, synthetic users, separate temporary post tokens and map records,
and native Core access and block extraction functions. It invoked the
candidate endpoint body after bootstrap with candidate language strings.
It verified an opt-in POST, a second member's rounded view, profile
preservation, stale form handling, withdrawal and uninstall. The installer
used a recording database adapter for schema creation and repeat checks.
No persistent map table remained. No real location or provider requests.

Outstanding before release acceptance include real package installation,
upgrade and reinstall, signed distribution, full HTTP and browser tests,
custom theme review, cache transitions across login/logout, and the Node
component run. CLI results do not establish those behaviors.
