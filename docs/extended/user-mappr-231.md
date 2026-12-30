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

## Packaged lifecycle and Chrome acceptance, 2026-12-29

Core 428b7b760edba57ab939658a0e5ba7e13989a8d5 and Hub
23dfee6df66d8a91afe74b8a0495120ba778103d were checked out from the
development branches. The following results apply to those private builds.
The builder uses the Core commit time for file timestamps. Compare the
archive digest at the tested commit and the payload bytes on later builds.

The Hub Python runner completed on all four PHP versions above. Each
user_mappr-10.x.tar had SHA-256
e7aa4e4ad10e530202006dd02ce3f60787a9123682c0f919eda35e9cb651014d.
Run node hub/tests/user-mappr-component.js with each runner output
directory as the argument. Node 16.20.2 passed 11 assertions per run,
parsed 12 inline scripts across six shared forms per run and checked that
both local map frames had no inline scripts or legacy marker arrays.
Totals across the four runs were 44 assertions and 48 parsed scripts.

### Package procedure and results

The private copy used a stopped synthetic site and a separate socket-only
MariaDB data directory. Mail and outbound PHP requests were disabled.
The stock registry files were present without addon registrations. Register
Data Mappr and User Mappr from the old sources and install the v2 block.
Create two disposable ordinary accounts with synthetic private GPS pairs.
Save a stopped database baseline. Use a separate PHP process for each
package phase to avoid stale loaded classes.

1. Restore the baseline and original payloads for each PHP version. Call
   install_addon with the locally built TAR and both files and DB enabled.
   Check block version 3, the real shares table and no initial consent.
2. Compare all ten files with the TAR. Verify the original GPS pairs.
   Share a test point, then call uninstall_addon for User Mappr.
3. Check removal of the block, addon registration and seven exclusive
   payloads. Require all three shared Data Mappr files to match byte for
   byte. Verify no active share and no changes to either private pair.
4. Reinstall the same package. Verify ten matching payloads, both private
   pairs unchanged and no reactivation of the withdrawn point.

All four cycles passed. On PHP 8.5 an additional test uninstalled v2
before loading v3, with no prior shares table. Installation created the
table and passed the same initial checks. This was a first install of the
map on an existing CMS with legacy profile fields, not a fresh CMS setup.

### Browser results

Chrome used the installed PHP 8.5 package through a loopback-only PHP
development server and the normal Conversr login module. A private fixture
rendered two do_block instances, one filtered by display name. No external
map provider or real account was used.

* Guests received sign-in prompts on both maps. Both members initially had
  private profile coordinates and no public point. Submitting without the
  consent checkbox left the map empty.
* The first account shared a half-degree point. The second could see it
  on the community map, had no control to withdraw it and saw an empty
  filtered list. The second account shared zero latitude and longitude.
  After refresh the community list showed both members and the filtered
  list showed just the second. Neither private GPS pair appeared.
* A newer edit invalidated an older form. Withdrawal was confirmed by
  keyboard for one account and by mouse for the other. A stale opt-in
  after confirmed withdrawal was rejected. An already loaded sibling
  frame can retain its previous view until refresh. Do not interpret an
  unchanged frame or an unconfirmed click as a successful withdrawal.
* Logout returned to a homepage outside the fixture allowlist (404).
  Revisiting the fixture showed guest prompts. A new login showed the
  correct remaining point. After both withdrawals both maps were empty
  on refresh. Both database rows were inactive with null coordinates,
  both private pairs were intact and both addons retained ten file records.

The private copy was closed again and the listener and database stopped.
Signed catalogue acceptance, site-specific theme overrides and deployment
remain outside this run. No merges, publication or shared-site changes.
