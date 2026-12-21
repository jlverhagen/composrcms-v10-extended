# Core #72 - isolated XLSX experiment

See [installer ownership and future Hub compatibility requirements](hub-compatibility.md) before building new fixtures.

This directory is a test project. Do not publish its files, register them with the catalogue, or merge them into the installer. The existing excel_support exclusion stays in force. No dependency on the old Spout fork or change to Core make_csv is required.

See the [release review and proposed ownership](release-review.md) for the current private scope, package checks and remaining decisions.

See the [delivery policy and acceptance results](delivery-policy.md) for sizing, package upgrades and interrupted workers.

See the [reader and import review](reader-review.md) and [MyISAM member update experiment](member-import.md) for the private comparison, recovery protocol and remaining import requirements.

See the [private Admin Zone import procedure](admin-import.md) for XLSX uploads, confirmation, owner history, expiry and cleanup on a disposable clone.

See [client interoperability](client-interop.md) for Calc, openpyxl, XlsxWriter and recovery when an import response is lost.

## Legacy package boundary and rollback

The archived excel_support addon remains excluded. Never ship it with this fixture or load both implementations together. The old addon overrides sources_custom/files2.php and changes CSV output even though none of its 89 paths overlap the pilot files. Compare output against the appropriate baseline.

At a18b94b3 a full install over the old addon refused database setup after writing all nine incoming files. The branch installer now reads the optional comma-separated requires_absent field in addon.inf before extraction. Both pilot revisions declare excel_support. A registry hook on disk, an addons row or addons_files ownership suffices to refuse the install. The historical incompatibilities field remains advisory.

The development installer now enforces this specific pair in both directions even when the incoming archive predates the exclusion field. No exclusive_addon_groups setting is needed. The optional local policy remains available for other pairs. Recheck the installer after any Core refresh. Stock alpha.42 lacks this protection.

### Unregistered files and concurrent installs

The private policy checks both file bases. Treat a custom files2.php, files_spout.php or spout path as a reason to stop and review before installing the pilot. Any individual revision 2 pilot file also blocks the legacy package. The registry and ownership checks still apply. Broken links count as residue. This is deliberately conservative. A customized CSV override can be unrelated to excel_support. Inspect its contents and ownership against a trusted backup. Do not automatically delete it or assume that the conflict proves its origin. Update the path inventory and repeat the single-file checks when the package changes.

Both names acquire a nonblocking exclusive flock before checking the peer. The private pilot uses the shared site directory. Outside that fixture the lock uses the installer source file. A busy or unavailable lock refuses the request. A conflict closes the lock before rendering the warning. A successful installation holds the handle until the function returns, including final registration and cache work. Core's separate maintenance flag starts after the conflict check. A request arriving during maintenance may wait in Core bootstrap and then see a conflict instead of a busy message.

This covers cooperating install_addon and uninstall_addon calls on the same filesystem with working advisory locks. The lock releases when the request ends. A separate Core progress marker can persist across requests as described below.

### Interrupted pilot extraction

Keep sources/addons2.php, sources/addon_extraction.php, sources/addon_install_policy.php and lang/EN/addons.ini together. The private fixture requires matching base paths, local Linux storage and an existing worker-owned, mode 0700 sheet72-private directory beside the site. Keep this outside all served paths. The private extractor creates missing parent directories only for allowlisted paths on the same filesystem. It rejects symlinked parents. Recovery does not recreate missing directories. Empty directories can remain after refusal or rollback. Do not use this path for FTP, linked files, alternate owners or remote storage.

Only sheet72_pack uses the private extractor. Before the first replacement it checks the selected archive entries against the pilot path inventory and saves original bytes, permission bits and incoming hashes in a checksummed site-specific journal. Files are staged privately and renamed individually. The whole set is not atomic to readers. Keep the site closed and other workers stopped. The journal contains source code. Protect it as carefully as the site backup. The checksum detects accidental damage and does not authenticate a writable private directory.

The next cooperating install or uninstall for either package checks the journal under the same lock, before any ownership changes. Recovery validates the whole set before applying undo in reverse order. Already restored bytes are accepted. A changed file, unsafe path or damaged record requires review. Preserve the journal and paired site and database backup. Never discard an ambiguous record to force a retry. Successful recovery ends that request without executing the requested operation. Check the restored files and retry in a new request.

The extraction commit point is removal of the journal after all selected files have been renamed, before module and database operations. After that point use the existing verified full package retry and registration recovery procedure. For a downgrade or an interrupted uninstall use the paired offline restore. This does not add automatic rollback of legacy extraction, uninstall or database migrations. It does not guarantee power-loss durability, preservation of extended filesystem metadata or restoration of PHP classes already loaded in other requests.

### Extraction to registration handoff

Run handoff_matrix.verify_handoff(fixture, version, start, point) on the same private infrastructure. Use each PHP pool from 82 to 85. Start with a clean installation of revision one, a clean installation of revision two, or upgrade from revision one with a populated grant. The start arguments are one, two and upgrade. The fixture supplies reset, call, verify, one, two, seed_grant and check_grant as in the extraction suite. Its s and p are the site and private paths. Its db fingerprint covers registration, ownership, dependency and module tables plus migration markers. The state function returns strings for the addon count, ownership count, module version and migration marker (a dash when absent).

Instrument only the disposable installer. Pause at the following points inside install_addon.

| Point | Pause before |
| --- | --- |
| extracted | Zone handling, immediately after the extraction record has been removed |
| modules | Module installation or upgrade |
| blocks | Block handling, after module work |
| registration | Addon and file ownership registration |
| finish | The opt-in final registration callback |

The fixture run method stops the verified child at the first occurrence and clears only the synthetic maintenance flag after confirming worker exit. Its unchanged check verifies the empty active queue and parked controls. Confirm all incoming files match the archive, no extraction record remains, and the first two points have unchanged database fingerprints. Check the legacy archive is refused. Restore the uninstrumented installer before retrying the same verified full package. A registry file alone does not establish that registration finished. Check one addon row, five or nine unique owned files, the correct module version, cleared migration marker and any seeded grant.

The four PHP versions passed all 60 combinations. A separate PHP 8.2 normal exit immediately after extraction also recovered with a PHP 8.3 retry. This is explicit same-package recovery. It does not authorize arbitrary package substitutions or promise automatic rollback after file commit.

### Explicit module installation and Admin Zone contention

Core normally upgrades an outdated module during page loading, before run(), and may reinstall a missing registration. That sequence advanced the interrupted pilot from revision 1 to 2 and created missing indexes during a queue POST. The standalone pilot now declares EXPLICIT_INSTALL_ONLY = true. The page loader skips those automatic writes only for an explicit opt-in. The module must safely handle missing and stale registration itself. The flag applies to page loading only. The Core sweep has separate guards described below. Direct installer calls remain separate.

The private packaged page takes a shared nonblocking site lock before loading task code. It defers during Core maintenance, orphaned staging, an extraction journal or stage, an unresolved migration or a module version mismatch. The packaged scheduler also checks registration and the extraction journal. Keep unrelated Admin Zone pages available. Do not use a blanket administrator lockout.

Rehearse on an isolated closed site with the real Admin Zone route and confirmed synthetic sessions.

1. Install standalone revision 1, seed an enabled and a disabled grant, park the copied queue and save a matched snapshot. Use a fresh restore for each case. Pause a disposable revision 2 installer after jobs table creation, after the first secondary index and immediately before migration journal removal in finish(). Check the worker belongs to the private pool before interrupting it.
2. After confirmed worker exit, let the transient Core maintenance lock expire or reset only that flag on the disposable fixture. Preserve the migration marker. Submit a queue POST. Require the maintenance response, unchanged module version, migration plan, registration count, index rows and grants. Reapply the verified clean revision 2 archive. Check both index definitions, Core metadata, package bytes and registration. A fresh authenticated queue form must now create exactly one correctly filtered job.
3. Pause the authenticated Core database request before marker removal. Verify a spreadsheet POST defers and the members administration page remains accessible. Reverse the order by pausing a valid form submission under its shared lock. Both file and database submissions must refuse, then release the form and verify one job. Test each orphan staging file, a damaged marker and a missing module row separately.
4. Rebuild both Core and addon fixtures. Test rejection of private API 2 addons on API 3 Core and vice versa before any payload is written. Use a clean baseline when changing protected components. Never transplant the loader into a populated installation to bypass an upgrade refusal.

### Core sweep and stale registration rehearsal

The private Core upgrade sweep skips admin_sheet72_pack in the Admin Zone and sheet72_pack in the addon registry. Only the package installer should advance this pilot's migration or refresh its ownership. General installer improvements are tracked in Core #296.

On a closed disposable installation with a populated revision 2 package and a parked unrelated queue, run authenticated db_upgrade separately with an older module version, absent module row, pending migration, missing file ownership row and absent addon row. Simulate a current MODULES cache response on the page and verify the cache was read. The pilot page must defer and the dedicated cron tick must leave the queue unchanged. Compare module, journal, registration, jobs and grants before restoring each fixture. Then verify an intact database still works with old and empty cache responses. Repeat the clean sweep and reapply the package. Restore any test instrumentation. This does not test replication or cache eviction timing.

### Member CSV stream API 1

Load `hooks/systems/tasks/download_member_csv` through Core. The ordinary task still returns a download tuple and supports its existing sort path. The new method writes ID-ordered CSV directly into a fresh seekable read/write stream. Pass trusted heading labels after checking the caller's permissions. The stream API performs no user authorization. An empty group list selects all groups. The opt-in switch checks staff email consent. It does not accept a preset, a request page size or an alternate sort.

```php
$bytes = $task->write_member_csv($input, $optIn, ['ID', 'Username'], [], 8388608);
```

The caller closes the stream on every path. Success returns the byte count with the stream rewound. Discard the entire stream on any error, including overflow. The pilot allows 8 MiB of intermediate CSV and retains its existing 1 MiB completed workbook limit. These are separate limits. The CSV limit bounds bytes written, not the size of a database row in memory. The standalone fixture uses worker-owned Scratch streams. There is no task copy or task source argument to the builder.

Use clean disposable fixtures. API 3 requires the Core task above and refuses a custom task override or leftover sheet72_pack_csv.php. Preserve existing files for review. The private Core upgrade fixture pins the installed CSV task along with the installer helpers. No in-place transition from old private fixtures has been approved.

For installed regression testing use [MemberCsvSelection](../extended/MemberCsvSelection.php) with the private database directory, engine, `legacy=false` and `streams=true` on a fresh isolated request. Follow the synthetic connection requirements below. Compare all 17 hashes with the corrected Core baseline. The 15 ID-ordered cases also require byte parity at the exact stream limit. Test rejected headings, insufficient space, nonempty output and a quoted multiline Unicode username. Do not continue the request with real member operations.

### Pre-extraction compatibility (private API 3)

Build fresh fixtures. Both variants of sheet72_pack now declare min_cms_version="2026.12.1-alpha.42" and spreadsheet_install_api="3". The floor is the rehearsed private baseline. **No published Core release currently qualifies on its own.** Stock alpha.40 and alpha.42 compare the numeric prefix of the minimum with 10.0 and refuse these archives before writing files. Never lower or strip the minimum to get past that warning. Retire any previously built untagged fixtures. Old installers cannot enforce new rules on those archives.

The branch requires base 10.0.52, the generated composrcms-v10-extended identity and a valid Extended version at least as high as the declared minimum. It also requires the matching extraction helper API, callable extract and recover methods and the explicit-install page loader in sources/zones.php. A source checkout with a placeholder version is insufficient. The check precedes lock acquisition and journal recovery. Ordinary packages retain numeric version handling. Catalogue discovery can deduplicate by name and version or reuse supplied cached entries. The actual install must always check the archive again.

On disposable closed MyISAM sites only, run the following on each of PHP 8.2 through 8.5 using fresh requests and a private socket. Never dispatch cron.

1. Build standalone revisions one and two. Place identical copies in imports/addons and a verified local archive directory. Test unmodified alpha.40 and alpha.42 installers first, then overlay the development installer and helper. For full lifecycle use the matching branch language file as well.
2. Use compatibility_matrix.refuse(fixture, php, package) with a guarded adapter. Its call(php, mode, package) must return "blocked" only on the version warning. Map full, partial (adapter only), files, db and local to install_addon using a verified path except for local, which resolves imports/addons. Map preview to inform_about_addon_install with always_return. Its state() must fingerprint payload bytes, inode and modification time, registration, dependencies, module and schema metadata, pilot tables, migration values, queue and journal bytes. Check the maintenance lock is clear.
3. Require refusal on both stock versions and on the older overlay. Check preview and uncached discovery. On the compatible overlay expect one visible entry for the two equal-version archives. Install revision one, seed a grant, then test revision two with the stock installer restored, missing or mismatched helper, wrong identity and missing, old or malformed distribution version. Restore each control independently.
4. Use compatibility_matrix.variants(source, directory) on trusted revision two in a fresh directory. With a damaged synthetic extraction journal present, refuse each INVALID archive in preview and full install. Require the same journal bytes and original grant. Restore the disposable baseline before each positive run.
5. Verify compatible revision one installation and revision two local upgrade against exact payload and registration lists. Check grant preservation and ordinary numeric addon minimums. A synthetic higher version is only a comparison test. Repeat the real upgrade rehearsal once a Core candidate carries all safeguards.

Private acceptance at e202f691 passed 196 install refusals (80 stock, 40 older overlay, 20 populated stock fallback, 28 environment changes, 24 invalid archives and 4 borrowed-mode older overlay). Preview checks are separate. Four clean installs, four local upgrades and four simulated later-version refreshes passed. These checks do not authenticate archives, protect already installed code after a Core downgrade, or qualify a Hub release.

### Coordinating Core and spreadsheet maintenance

Use a fresh pair of private Core fixtures built from the same revision. Older fixtures lack the continuation guard. On the private local Linux site, both spreadsheet package names and Core's file and database upgrade requests take a nonblocking exclusive flock on the site directory. Its identity survives replacement of individual PHP files. Only the private site with a matching file base, protected installer and local iframe extraction supports an in-place Core upgrade with the pilot present. Keep the site closed and workers stopped.

**Request boundaries.** Once preflight approves the package, the upgrader writes data_custom/sheet72-maintenance.tmp before the first immediate extraction. The marker remains between requests. Each continuation must match the run ID, expected offset and SHA-256 digests of both the staged CMS archive and the serialized file plan. This costs a full read of both inputs on each page. It checks consistency within this run and does not authenticate the publisher.

| State | Allowed next operation |
| --- | --- |
| No marker or staging files | Start maintenance under the lock. |
| preparing | Only the original request may finish staging. |
| Run ID, offset and digests | The exact next authenticated continuation may claim the page. |
| extracting | Only that worker may record progress. |
| database | Run the authenticated Core database step after staging cleanup. |
| migrating | Only the current database request may clear the marker on completion. |

**Recovery.** First check whether a request is still running. Never delete a marker to clear a busy warning. A duplicate or stale request must stop. Use only the correct continuation for an intact staged run. Once file extraction has completed, continue with the database upgrade. After an interrupted write, incomplete preparation or interrupted database change, stop all writers, preserve failure evidence and restore a verified matching site, database and private recovery directory. Include data_custom and validate the restored file contents, registration, module version, grants, jobs, CSV, error log, queue and closed state before resuming. There is no timeout that silently clears unfinished writes.

Run the process tests from the branch root on a local Linux filesystem with Python 3.11 and the desired PHP CLI binary. Each test uses its own temporary directory without a CMS installation.

```sh
PHP=/path/to/php python3.11 _tests/spreadsheet72/test_maintenance.py
```

For the installed rehearsal, repeat the protected package procedure below on PHP 8.2 through 8.5.

1. Use a fresh populated snapshot for every run. Hold the private spreadsheet change lock and require both Core operations to refuse. Then race two authenticated file submissions with the same local package. Exactly one may start.
2. Race two copies of the page 32 continuation. Require one successor and refuse the replay. Mutate each staged input independently, require refusal with unchanged progress, then restore its exact bytes before using the genuine continuation. Never log query strings or the continuation URL.
3. Try a new Core upgrade, premature database step and pilot install and uninstall between pages. Repeat after page 62. After page 63 check that the marker still blocks addon changes and new file upgrades until the database step completes. Reject the old continuation both before and after database completion.
4. Separately hold an exclusive advisory lock on a disposable template scheduled for page 60. Start that page in a dedicated CGI child, wait for the output to be truncated and for the extracting marker, then check contention. Terminate only that child. Refuse replay and competing operations, restore the matched snapshot and verify the original template hash.
5. For reverse-order coverage use a disposable test barrier immediately after managed_addon_change_begin inside install_addon and uninstall_addon. Confirm both Core operations refuse while the held request remains active. Release the barrier and verify the requested operation, retained data and untouched queue. Restore the original code and snapshot.

**Limits.** The private lock coordinates cooperating entry points on one filesystem. It does not cover manual replacement, other addon families, direct soft helpers, external deployments, other scheduler workers, independent replicas or older unguarded Core versions. Keep these idle. The release workflow still needs a reviewed compatibility policy and production packaging tests.

### Database interruption and scheduler rehearsal

On a protected fixture, even a standalone database request records migrating before the database step. Both staged files must be absent. A remaining file or dangling link requires investigation. Only successful completion removes the marker. The packaged cron hook takes a nonblocking shared lock before loading the task. It checks the marker and both staging paths under that lock and defers the whole tick if any exist. The lock covers dispatch, expiry and scratch recovery. The MariaDB lock still serializes cooperating dispatchers. Rebuild the pilot package to pick up the changed hook. Keep scheduled workers stopped during maintenance even with this safeguard.

Use a closed disposable site, private PHP pools with opcode caching disabled, network isolation and socket-only MariaDB. Park the copied Core queue and checksum it separately. Leave the active queue empty. Seed a revoked owner's queued_in job and an expired ready payload in the packaged tables. Use the packaged FPM hook with limit_hook=sheet72_pack, SHEET72_DISPATCH=cron and SHEET72_CLEANUP=apply. Do not start system cron.

1. Snapshot the matched site and database after final extraction with the database marker. Also snapshot the clean completed installation separately. Include private recovery storage and verify that it stays empty for this fixture.
2. In the disposable authenticated database worker only, insert one uniquely keyed row in a synthetic MyISAM table and pause before upgrade_modules(). Repeat separately just before marker removal. Use the first checkpoint again for a standalone database call on the completed installation. Wait for the row to be visible from a second connection and for migrating to be present.
3. Require competing file and database submissions to refuse and the scheduler to preserve both jobs and the empty queue. Kill only the known child. Restore the original PHP file. Repeat the refusals after process exit, confirm one durable row and restore the complete matched snapshot before each new case. Never resume a partially written database by hand.
4. Test a directory lock alone and each orphaned staging path separately. For reverse contention pause the disposable hook immediately before dispatch while it holds the shared lock. Both Core operations must refuse. Release the hook and verify denial and expiry. Restore unmodified files, complete a clean database step and check that the next ordinary tick also denies the revoked job, clears the expired payload and leaves no queue entry.
5. Time staging separately from all continuation requests using a monotonic clock. After staging, run eight warm CLI samples of hash_file('sha256', ...) over both real inputs together. Exclude those samples and scheduler probes from the page sum. Compare medians across PHP versions. Include the initial fingerprint when calculating logical bytes read. Never log continuation URLs.

These checkpoints simulate durable writes inside the Core request. They do not establish the recovery behavior of a specific historical schema migration, a database server crash or a live scheduler.

### Protected private Core package rehearsal

The existing site must already run the guarded upgrader before it can refuse a downgrade. The stock installer minimum protects new fixture installs. It does not retrofit older Core upgraders. Never use the published alpha.42 upgrader to roll back a populated pilot. Keep a restorable site, database and private recovery directory together.

**Offline fixtures only.** From the root of this branch use Python 3.11, PHP CLI and the checksum-verified stock alpha.42 CMS upgrader. Use a new private output directory outside all served sites.

```sh
python3.11 _tests/spreadsheet72/core_upgrade_fixture.py "$stock42" "$private_output"
```

The builder pins the stock input, adds the reviewed Core files including helper ownership in core_addon_management, regenerates the affected data/files.bin entries with Core whitespace normalization and writes private-43.cms and private-44.cms. The synthetic alpha.43 and alpha.44 values exercise comparison only. Neither fixture is a release candidate for distribution. Neither contains the addon or excel_support.

1. Use a closed, unserved alpha.42 MyISAM clone with a separate socket-only MariaDB datadir. Verify ownership and write access on the disposable site. Disable external networking and mail, leave cron stopped, fingerprint the existing queue and check the private extraction journal is absent. Use a local copy of each CMS package because the upgrader consumes its input.
2. Run the authenticated upgrader.php file step with private-43.cms. Follow the data/upgrader2.php continuation links until the staging files disappear. Run db_upgrade and clear caches. Compare the installed files against the archive, including the version, helper, registry, language files, installer, upgrader and data/files.bin. Independently check changed inventory entries using Core's normalized CRCs.
3. Install standalone revision two through isolated PHP-FPM. Preserve the pilot's offline checks. Seed a grant, queued_in, blocked_all and ready rows, a synthetic review value and UTF-8 CSV. Save and checksum a matched snapshot. For each PHP runtime restore the same snapshot, upgrade to private-44.cms and repeat the installation checks. Verify payload bytes, ownership rows, grant and job checksums, module version, review value, CSV, error log size, closed state and unrelated queue. Recheck the installed API in a fresh PHP-FPM request.
4. From the upgraded site submit private-43.cms, stock alpha.42, a higher version omitting the helper, a higher version changing addons2.php and a complete fixture marked alpha.9. Require the spreadsheet warning before any immediate extraction, no continuation or staging files and unchanged file hashes, inode numbers, modification times and pilot controls. Restore both site and database together and verify the old version and controls again.
5. Separately exercise a pending damaged journal against an otherwise compatible package. Check that the journal is untouched. Rehearse stopping between extraction requests and restoring the full matched snapshot. Test orphan detection with addon and file registrations removed from the disposable database but payload files still present.

**Scope.** The private guard pins the installed protected files byte for byte. Partial packages and even legitimate edits to those files require review. It checks version metadata without executing incoming PHP. It does not authenticate packages or mediate direct filesystem replacements. It cannot protect a site still running a stock upgrader. Quiesce addon changes, workers and other upgrades throughout the rehearsal. Recovery from a partially applied Core upgrade is by matched restore, not an automatic reversal. Before distribution, replace the private pin with a reviewed release compatibility policy and test real generated release artifacts, concurrent maintenance and recovery with production packaging.

Private acceptance at d153291f passed five complete 63-page extractions with installed inventory checks (one initial transition on 8.2 and four populated upgrades on 8.2–8.5), four matched rollbacks, 20 incompatible archive refusals and four pending-journal refusals. PHP 8.5 also passed the orphan-only refusal and matched recovery after stopping following the first extraction page. No stock or Hub release was created.

### Published alpha.40 to alpha.42 rehearsal

Use two separate closed MyISAM sites with separate databases and disabled network access. Verify both release manifests. Install the published 2026.12.1-alpha.40 quick installer through its ten FastCGI steps. Keep the two implementations separate and never dispatch the existing geolocation task.

1. On the pilot site only, apply the development installer, helper and language file. Install standalone revision 2. Seed one grant, queued, blocked and ready records with synthetic data, a review marker and a UTF-8 CSV with leading zeros. Save file hashes, registration and database metadata, queue checksum, site archive and SQL dump.
2. On a second stock alpha.40 site, install only the archived legacy package as an existing-user fixture. Verify its 89 files before adding a harmless comment to sources_custom/files2.php. Save the customized baseline, including registration, ownership, CSV and queue checksum. Never add the archive to distribution.
3. From the same verified alpha.40 snapshots for each runtime, run the local alpha.42 CMS package through the authenticated upgrader, all data/upgrader2.php continuations and the db_upgrade step. Use isolated PHP CGI requests and no external downloads. Check the installed Extended version, closed state, MyISAM tables, CMS error log size, package bytes, registrations, uploads and unrelated queue. For the pilot also compare grants, jobs, review marker, module version and table and index metadata.
4. Compare the installed Core installer and language file with the stock upgrade package before reapplying anything. Only in the private pilot fixture, reapply the verified branch files and confirm the archived package is refused. Restore the paired alpha.40 snapshots with requests stopped. Repeat the comparisons and check reverse protection on the restored pilot.

The stock alpha.42 upgrade replaces sources/addons2.php and lang/EN/addons.ini. The helper remains on disk but stock Core does not call it. Preserving pilot files and data alone does not preserve exclusion checks, locking, extraction recovery or final registration support. Do not distribute until the required Core integration and minimum supported version are enforced. Do not copy branch files onto a shared site.

Across PHP 8.2 through 8.5 the pilot and legacy fixtures each passed four upgrades and four paired restores. Each upgrade used 63 extraction requests and reported no specific database upgrade needed. This covers a real Core release change, not a schema-changing migration or a browser-driven session. The archived package retained all 89 files including the customized override. The pilot retained all nine files and its seeded data. On all four versions the branch guard worked after private reapplication and after rollback. The clean-site regression also refused a linked hook parent without writing outside the site and installed successfully with missing hook directories after removing the link.

### Reproducing interruption checks

Use extraction_matrix.verify(fixture, version) on each of 82 through 85. The private supervisor provides the following operations.

* reset restores the clean disposable site and database with an empty synthetic queue. Instrument only this copy. site, one and two give the site path and the two payload maps. verify checks payloads, ownership, no residual journal or maintenance lock, the parked queue and unchanged control checksums. registration fingerprints addon, ownership, dependency and module tables plus pilot markers.
* request uses fresh isolated FPM requests. Modes one, two and old install their corresponding full packages. remove and removeold uninstall the pilot and archived addon. Report restored and review only for the corresponding translated warnings. journal returns the single private journal path. customize_and_grant seeds a grant and changes the revision 1 Admin Zone module bytes and mode to 0640, returning that file map. check_grant verifies the row.
* interrupt stops only the verified child of the disposable FPM pool. Pause before the first PHP rename (stage1), after the first, fifth and ninth replacements (extract1, extract5, extract9), and after the first undo (recover1). Confirm the worker exited. The accelerated suite clears only its synthetic maintenance flag before another request. Never clear a live maintenance flag. Core adds a randomized offset to its value freshness check.
* contend pauses after lock acquisition before exclusion lookup (install1) or before read_addon_info (remove1). Each rival on a second pool must see busy. Release the first request and verify completion. Use bounded pauses and never ship the instrumentation.

At bafc69f8 the isolated PHP 8.2 through 8.5 MyISAM matrix passed 16 fresh extraction stops, four interrupted upgrades with another four stops during rollback, eight damage or local-edit refusals and 48 busy contenders. The separate natural expiry run killed an 8.5 worker after five replacements. An 8.4 uninstall request restored files after 80.1 seconds and stopped. A fresh 8.3 install then passed.

For the paired rollback drill take a verified revision 2 archive of the site and matching SQL dump while idle. Include a grant, queued_in and blocked_all jobs and a review marker. Stop the private uninstall child just after its first file deletion. Verify loss of ownership and exactly eight remaining files. With requests stopped, restore both snapshots together and compare registration, all nine files, the grant, jobs and review marker. All four runtimes passed. This is an operator restore, not an automatic uninstall retry.

### Private rehearsal

1. Start from a stopped, disposable MyISAM copy with a closed site, private PHP-FPM sockets, socket-only MariaDB, no scheduler and no public route. Park only the cloned task table as cms_parked72 and use an empty cms_task_queue. Save a paired site archive and SQL dump with checksums before each transition.
2. Install the archived excel_support-10.x.tar through stock Core. Verify the 89 payloads against the archive and ownership rows. Add a harmless comment to the override and a synthetic uploads/legacy72.csv with leading zeros and accented text. Preserve imports/addons/excel_support.tar. Record byte hashes, registration, control checksums and make_csv output. Save the legacy snapshot.
3. Exercise local extraction from the verified alpha.42 upgrader on that copy. Verify a changed stock file was replaced and the legacy baseline survived. Apply the branch installer and language string. Test the incoming pilot first without the local group. Repeat with missing registry, ownership alone and registry alone, restoring the original tables and files between cases.
4. Restore the clean pair, apply the branch installer without a local group, install revision 1, seed a grant and upgrade to revision 2. Try the legacy archive against each revision. Seed queued_in and blocked_all jobs and a review marker before reinstalling revision 2. Save the populated pair. Uninstall and verify removal of module, registration and payloads, preservation of jobs, grant and review marker, and stock CSV output.
5. Restore the populated pair, then separately the legacy pair, checking each against its own baseline. Restore both site and database while requests are stopped. Do not overlay the two trees or attempt an in-place downgrade. Recheck the parked queue and control tables. Stop the disposable services and verify the retained baseline.

legacy_matrix.py supplies assertions for the refusal cases. Run without Python optimization. The private supervisor supplies root (legacy.* containing site/, db/, old.tar and new2.tar), sql(query) returning stripped headerless text and request(version, mode, success=True) using a fresh private request. Return blocked only on the expected translated addon conflict. Use status for the two installed flags in legacy,pilot order and csv for a deterministic make_csv SHA-256 digest.

```python
# Run each call on its corresponding restored fixture for versions 82 through 85.
verify(root, sql, request, version, True, ('one', 'two', 'partial', 'files', 'db'))
# On the pilot with no private group configured
verify(root, sql, request, version, False, ('old', 'legacyfiles'))
```

The first two modes install full pilot revisions 1 and 2. The next three request a subset, files only and database only. The reverse modes request full and files-only legacy installs.

### Concurrent installation rehearsal

Use network-isolated PHP pools with different Unix sockets. The private supervisor must reject a configured exclusive_addon_groups policy and verify the closed, socket-only copy before running any requests. Use the same request modes as above. Return ok on success and busy only for ADDON_MANAGED_BUSY. Reset the paired snapshot before each race.

* On an empty fixture place each pilot file by itself, then separately the archived files2.php, files_spout.php, registry, a Spout subtree file, a locally edited override and a dangling loader link. Attempt the opposite package on each PHP version. Check the original bytes or link, absence of incoming files, unchanged control tables and no new registration. Repeat with only an addons row or an addons_files row in each direction.
* Independently hold the installer lock and exercise all seven modes. Check the maintenance flag remains clear. Run install_race.race(request, version, other, preferred, gate) for both old and two. Pair 82 with 83, 83 with 84, 84 with 85 and 85 with 82. The context manager waits for the holdold or holdtwo request to pause just before addon_install_exclusion or immediately before the final install log, and releases it on exit. Use only a bounded pause in a disposable instrumented copy. The competing package and duplicate request must both see busy.
* Repeat each pool pair with no instrumentation and gate=None. Compare the sole winner against its entire archive and database ownership list. Check the loser left no payload or registration, full and files-only retries refuse the conflict, and no maintenance flag survives. Verify an ordinary revision 1 to 2 upgrade preserves a grant on each runtime.

The PHP 8.2 through 8.5 MyISAM rehearsal passed 60 single-path cases, 16 database-only cases, 28 externally held lock refusals, 16 controlled races, four uninstrumented races and four populated upgrades. The warning template can request image dimensions via HTTP on a cold cache. An offline PHP 8.2 probe acquired the lock independently during both warning image lookups. Keep the pools offline even with a socket-only database.

### Earlier acceptance at bdc475c9 (reverse direction used a local group)

PHP 8.2 through 8.5 passed 20 legacy-first refusals, 12 incomplete-registration cases and 16 reverse refusals across both revisions. The four same-version alpha.42 refreshes used the installed upgrade.php local extraction block. They do not cover the interactive upgrader, a version transition or a Core database migration. The pilot revision upgrade ran on 8.2, populated reinstalls on all four versions and uninstall on 8.5. Both restored snapshots were checked on all four versions. There was no legacy data conversion or shared deployment.

## Contract

Workbook::write accepts an iterable of rows and a writable stream. It generates a single worksheet with inline text cells. There is no automatic coercion to numbers, dates or formulas. Use strings to preserve significant digits. Null and false cast to empty text, true to "1". Unsupported XML characters and Excel escape tokens are rejected. The sheet and ZIP are spooled before copying to the caller. Use a new private output, check completion and only then publish the result. A failure during the final stream copy can leave incomplete bytes.

Workbook::read accepts a trusted local path and a callback receiving a one-based row number and an array of raw strings. It parses the ZIP streams incrementally with PHP ext-xml, with the external entity handler rejecting requests. No library call changes the global entity loader. Rich string runs are concatenated. Shared strings and their offsets use two temporary files. Missing cells before a populated column become empty strings. Skipped rows are represented by their row numbers. The reader validates the content types and workbook links for the worksheet and shared string table. Rows are staged to a third temporary stream. Callbacks start only after the parsed parts pass XML, length and CRC checks and the row spool flushes and rewinds. An I/O error during replay or a callback exception can still interrupt delivery. The caller must stage application changes and roll back on error. Never apply rows directly to live member records.

MemberExport::convert accepts a separate completed Core UTF-8 CSV stream at offset zero. It preserves the source order and headers. It is for trusted task output only. The CSV parser does not impose a hard per-record input bound before parsing. MemberExport::prepareDownload returns a rewound, completed XLSX stream plus attachment headers. The caller handles authorization, closes the stream and must avoid sending headers until preparation succeeds. No existing export route calls it.

## Test profile

- PHP 8.2-8.5, 64-bit, ext-zip and ext-xml. Writable private temporary storage is required. Allow up to 64 MiB of row text plus 10 bytes and up to 255 separators per row for the replay spool, in addition to shared strings, their index and source/output storage.
- One visible conventional sheet1 worksheet, unencrypted package with a limited part list. No additional sheets, formulas, macros, external workbook targets, charts, drawings, comments, embedded objects or format interpretation. Styles, theme and property payloads are ignored. This is a data reader, not a package sanitizer or a complete OOXML validator.
- Up to 64 MiB archive and aggregate uncompressed data, 32 MiB per part, 64 MiB expanded cell text, 1 MiB per row, 32,767 UTF-8 bytes per cell, 100,000 rows, 256 columns, 1,000,000 cells and 500,000 shared strings. These are experimental caps. Some apply at different stages, so reaching one can prevent reaching another.
- No anonymous upload handler or live data import. No general XLS, HTML, PDF, callback or metadata compatibility claim. The adapter has no independent sort. Core's existing non-ID sorting may materialize a full result and must be reviewed separately.

## Reproduce in a new private scratch directory

Set LAB to this directory's absolute path. Use a separate interpreter per runtime. Python interoperability fixtures use openpyxl 3.1.5 and XlsxWriter 3.3.5 outside the CMS.

```sh
python3 "$LAB/interop.py" fixtures
python3 "$LAB/interop.py" large xlsxwriter.xlsx large.xlsx
php -d error_reporting=-1 -d memory_limit=32M "$LAB/probe.php" 50000
php -d error_reporting=-1 -d memory_limit=16M "$LAB/large.php" large.xlsx
php -d error_reporting=-1 "$LAB/adapter.php" output.xlsx
python3 "$LAB/interop.py" verify output.xlsx
python3 "$LAB/fixture.py" sheet72_fixture.tar
```

On Linux with Bash, test short writes using only child process file limits. Use the large fixture generated above. Do not set limits on the server or a persistent PHP pool.

```bash
php "$LAB/spool.php" prepare control.xlsx
( trap '' XFSZ; ulimit -f 64; LC_ALL=C php "$LAB/spool.php" limited control.xlsx large.xlsx )
```

The archive is a private two-file fixture (registry and Workbook only). Run only in a new offline disposable CMS with a dedicated database. Verify no conflicting files or previous registrations. Bootstrap the Admin Zone addon and abstract file manager APIs, install the archive with install_addon and check registration in a fresh request. Test the installed class against probe72, the independent workbooks and Core CSV under separate PHP-FPM pools. Compare the original XMLReader ZIP open before and after each run. Test the legacy disabled-loader condition in a separate request. Keep the test harness outside distributed application paths. Never ship a lifecycle endpoint.

Before release, independently review parser/resource bounds, malicious and malformed document handling, staging on late failure, temporary storage exhaustion and cleanup, text encoding and unsupported-format UX. Verify browser download and import boundaries, actual permission and opt-in filters, pagination, sorting, packaged lifecycle coverage beyond the private two-file fixture, upgrades over existing installations, recovery and package integrity. Require a separate decision on legacy feature parity and distribution. Passing the test project alone cannot authorize reintroduction.

## Private member selection regression

The separate Core task fix in f2c597e2 applies the newsletter opt-in predicate to the actual query and excludes pending secondary memberships. It can be reviewed independently of the test addon. The adapter trusts the CSV it receives. Do not use an uncorrected Core task as a filtered source.

Run MemberSelectionTest::run($expectedPrivateDataDirectory, $engine) once per fresh, nonpersistent request on an isolated English CMS with MariaDB sequence tables and guest ID 1. Supply the expected private database directory including the trailing slash from the fixture configuration. Bootstrap CNS members, groups and language, the candidate download_member_csv task, Workbook and MemberExport first. Use MyISAM and InnoDB separately. The test shadows three forum tables on that connection and uses normal CMS temporary CSV storage. End the request immediately afterwards. Never invoke it on a shared installation.

The test checks each heading and each synthetic ID and username in both CSV and decoded XLSX. Expected record counts in case order are 403, 202, 101, 1, 403, 0, 403, 202, 200, 200, 400, 400 and 200. Coverage includes reversed usernames, automatic inclusion of the sort column, opposing email preferences, an excluded guest, overlapping memberships and the 500-link lookup threshold.

This directly invokes the task. For authenticated submission, worker permission rechecks and private delivery, see the separate pilot below. Default pagination is covered. The optional max parameter and whole-file sorting for non-ID orders still need review before large exports. No preset, custom field or sensitive column acceptance is implied.

## Private Admin Zone pilot

Use an offline, closed, synthetic CMS with dedicated socket-only FPM pools and MariaDB, the private Workbook fixture installed and excel_support absent. The pilot requires a server-side SHEET72 FastCGI variable. Never expose this fixture to the network. Leave the ordinary member CSV screen unchanged.

Place admin_sheet72.php in adminzone/pages/modules_custom and sheet72.php in sources_custom/hooks/systems/tasks. Use the installed Core member CSV task with STREAM_API 1. Place MemberExport.php as Download72.php above the CMS root. The following fixture schema assumes the cms_ prefix and a synthetic administrator with ID 2.

```sql
CREATE TABLE cms_sheet72_grants(owner_id int primary key,enabled tinyint not null) ENGINE=MyISAM;
INSERT INTO cms_sheet72_grants VALUES (2,1);
CREATE TABLE cms_sheet72_jobs(id int auto_increment primary key,owner_id int not null,state varchar(16) not null,payload mediumtext not null,expires_at int not null) ENGINE=MyISAM;
```

Use the actual adminzone/index.php?page=admin_sheet72 route with a confirmed Core session and the form's CSRF token. The dedicated screen offers ID and Username, ordered by ID, with newsletter opt-in filtering checked by default. Only the queue action temporarily enables Core's cached background option for the request. It restores the prior value and smart cache in a finally block. Do not use this simulation in a distributed implementation.

1. Verify the guest and non-admin cannot see the form. Verify immediate XLSX headers, length, ZIP integrity and worksheet cells with both newsletter settings.
2. Require a waiting job and a distinct unlocked sheet72 task for the correct owner with notifications disabled. Invoke only this task through Core data/tasks.php with its private reference in a separate request. Keep references and cookies out of logs. Verify task completion, collection and the exact selected IDs.
3. Repeat after revoking the fixture grant between submission and processing. Expect denied with an empty payload. Check a previously opened form and collection of an existing ready result while revoked. Restore permission and repeat with actual loss of Admin Zone access. Restore and verify all fixture account fields.
4. Confirm another owner's ready row is neither listed nor downloadable. Move a test result past expiry and verify collection fails. Confirm the original queue and background setting are preserved.

The private pilot caps completed workbooks at 1 MiB and buffers them for ten-minute owner-only collection. Expiry blocks retrieval even before cleanup runs. No attachment or email is sent.

### Storage and scheduling tests

Place cron_sheet72.php in sources_custom/hooks/systems/cron as sheet72.php on the disposable installation. Run the expiry hook even when no export is queued. Cleanup defaults to preview. Only for approved synthetic cleanup, supply SHEET72_CLEANUP=apply in the private FastCGI environment. This removes the CSV returned by each new task invocation in a finally block and clears expired ready payloads when the expiry hook runs. Metadata stays available. No directory sweep is performed. Failures before Core returns a CSV path and abrupt process termination need separate recovery tests.

Use a bounded, single scheduler with an exclusive lock on the test database. Run the Core tasks cron hook only with an isolated queue. It processes every unlocked job. Verify unrelated tasks are preserved and restore any private test lock in a finally block. Test automatic pickup separately from a full cron bridge run.

- Chrome accepted immediate and queued downloads via an SSH loopback relay limited to synthetic forms. The relay held a confirmed fixture session and verified both response archives and worksheet IDs. The separate direct check below covers browser-managed authentication.
- On each PHP 8.2 through 8.5 pool, submit four simultaneous immediate requests, four concurrent queue requests and four concurrent collections. Alternate newsletter-only and all-member selections. Verify distinct job IDs, header lengths, ZIP integrity and exact worksheet IDs. The scheduler processes queued jobs sequentially within a tick.
- Verify expiry leaves valid results intact. Advance synthetic deadlines in batches, execute idle cleanup twice per pool, compare metadata and payload lengths, and compare pre-run and final temporary-file inventories.

### Competing schedulers and recovery

PilotScheduler::tick is a private MariaDB test wrapper. Use only on the isolated socket-only fixture, with no other task dispatcher and a nonpersistent connection. The wrapper takes a nonblocking, connection-owned lock named pilot72. A live holder causes busy. An unlocked non-pilot or notification-enabled task causes unrelated. After the previous owner disconnects the next tick resumes locked sheet72 tasks with notifications disabled. It invokes Core's tasks hook followed by independent expiry. The existing task's waiting-state check preserves completed workbooks during replay.

All dispatchers must share this lock. Core's ordinary cron and tasks.php entry points do not acquire it. Never run this recovery wrapper alongside them or in a shared queue. It assumes the private fixture's single lock domain, no competing writers outside that domain and a stable database connection. An abandoned claim is retried on the next tick. There is no retry budget or poison-job quarantine.

On each PHP 8.2 through 8.5 pool, queue one pilot export. Retain the serialized arguments privately for one replay only. Use a separate database connection to hold the same lock and claim the row. Release four synchronized scheduler requests. All must report busy without publishing. Disconnect the holder with the claim still set. Repeat with four requests. Require exactly one processed=1 and no remaining pilot task. Verify the collected workbook, then simulate a lost acknowledgement with the same arguments in a locked pilot queue row. Repeat the race and check byte-for-byte payload and expiry equality. Expire the synthetic result and verify idle cleanup.

### Workbook boundaries

Load Workbook, the pilot task and LimitTest.php in a guarded fixture request. Invoke Extended\\Spreadsheet72\\LimitTest::run(). An input exception after 10,000 rows must leave the destination empty. Reuse that handle to round-trip 100,000 two-column rows and compare every value. Reject 100,001 rows without partial output. The pilot delivery limit is separate from workbook validity. A complete 1,477,738-byte workbook exceeded the 1 MiB pilot cap. Synthetic spools exercise 1 MiB minus one, the exact cap, one byte over and a short read.

The private Admin Zone reports a completed workbook over the cap instead of sending an attachment. The task marks the result too_large with no payload. To exercise both paths, use the same session-local forum table pattern as MemberSelectionTest, include the active synthetic administrator for permission checks, and generate 32,000 opted-in synthetic members with distinct, low-compressibility 50-character usernames. This is a storage stress case. Export size depends on the data and compression, so the row count alone does not define the delivery limit.

These tests cover abandoned queue state, acknowledgement replay and an input exception. They do not simulate an OS-level crash during disk writes. Before distribution, cover production scheduling, mid-request revocation, crash recovery, sustained large exports and packaged lifecycle. The pilot remains excluded from distribution.

### Direct Chrome check and private theme assets

Use a separate loopback-only origin through the private tunnel. Forward the CMS login form, session cookies, export form and logout to the isolated Admin Zone. No preauthenticated server-side session is supplied in this check. Verify the guest login challenge, sign in manually, verify immediate and queued downloads, expire the result, check that collection disappears, then log out and verify the guest challenge returns. Do not retain login credentials or cookie values in evidence.

The minimal export listener originally denied theme requests. For the English Admin Zone, use theme_assets.theme_asset on GET requests after validating the host. Serve only its fixed CSS targets through private FPM. Resolve static paths under the fixture theme root, limit sizes and serve correct content types. Permit local styles, images and fonts under the listener's content security policy. Test both the original sheet.php requests and warm templates_cached paths. In Chrome the expected font stack starts with Open Sans and all 287 images loaded on the test screen. This check does not cover JavaScript menus or the public-facing theme. No change to distributed theme files is required for this listener issue.

## Offline standalone lifecycle

Use `python3 _tests/spreadsheet72/package_fixture.py --standalone 1 /private/base.tar` and repeat with revision 2 and a fresh archive path. Use only the isolated closed Linux fixture with a socket-only database, the additive installer correction and no legacy addon. The default builder mode remains the earlier borrowed-schema test. The two modes share a package identity. Never upgrade one mode into the other.

The Admin Zone module owns this schema. Revision 1 creates an empty sheet72_pack_grants table. Seed one synthetic owner in the private test harness. Revision 2 declares update_require_upgrade and adds sheet72_pack_jobs with owner/id and state/expiry indexes. Assert both physical tables and Core metadata, inspect the indexes and compare populated rows after repeating revision 2. Check the database even when the module version looks correct. Core can advance that version without invoking install if the upgrade flag is missing. The prefixed job_state column avoids a Core reserved word. A direct revision 2 install should start without grants. Uninstall leaves data intact. Fresh installation refuses pre-existing tables. Retained data needs an explicit migration or approved teardown before reinstall. For a matching interrupted migration, follow the retry procedure below.

Provision an empty sheet72-private directory beside the site root, owned by the PHP worker with mode 0700 and inaccessible from the web. Use a local Linux filesystem supporting flock on directories and /proc/self. Set SHEET72 for the offline fixture and SHEET72_CLEANUP=apply only in an approved cleanup run. The packaged task routes its CSV and workbook spools through a single per-export directory. Never call the packaged adapter outside Scratch::during. Normal completion attempts cleanup in finally. The packaged cron hook checks expiry and attempts recovery independently of queue activity. A root lock coordinates directory creation and removal. A nonblocking lock on each directory protects active exports. Recovery skips unexpected names, owners, symlinks and multiply linked files, and removes at most 32 directories per pass. Schedule the hook in the private harness only. Job dispatch is separately gated as described below.

Run `php _tests/spreadsheet72/RecoveryTest.php /private/fresh-directory` as an unprivileged CLI user with pcntl. Supply a different empty directory for each run. The default preview intercepts unlink and rmdir and retains all test files. With explicit cleanup approval append `--apply` to exercise removal and a second empty recovery pass. The test kills only its own child after four synthetic streams are open. It verifies live exclusion and preservation of a separate directory with an unexpected file.

## API 3 installed lifecycle acceptance

On 21 December 2026 the standalone API 3 revisions passed on twelve closed, disposable alpha.42 installations with the development Core overlay and socket-only MariaDB. Each of PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 ran all three MyISAM scenarios below. Rebuild both packages. The previous revision 2 fixture still expected nine files during registration and availability checks after removal of the copied CSV task. Both now check the same inventory counts and verify exact path ownership.

| Per runtime | Interruption and expected outcome |
| --- | --- |
| Fresh revision 2 | Install eight files. Verify physical tables, seven metadata fields, both secondary indexes, module, availability, ownership and payload bytes. |
| Revision 1 to 2 | Install five files, seed a grant and exit immediately before final registration during upgrade. Verify the migration marker, repeat the full upgrade, then verify the original grant and the eight registered files. |
| Migration retry | Upgrade revision 1 with a grant. Stop after jobs field metadata, then owner_jobs metadata, then expiry metadata on successive attempts. Confirm each missing physical object and surviving marker before retry. Complete the upgrade and verify availability. |

On the first two copies per runtime, seed synthetic queued rows and invoke only the packaged cron hook with limit_hook=sheet72_pack. Verify all eligible rows and the opt-in subset against the synthetic members. Exit after claim, retry, then exit after publication on another job. Replay must leave the result and expiry identical. On a separate claimed job remove its synthetic locked task and revoke the grant. Retry must deny without a payload.

On the migration copy, terminate only the verified disposable FPM child after writing CSV and before workbook creation. Verify the outstanding claim, released database lock and one scratch file. Retry must produce a valid workbook and clear the claim, task and scratch directory. Interrupt another job three times after claim. The next tick must mark it failed with no payload.

In all twelve cases remove through Core, check that the module, registration, file ownership and payload files are gone, and compare the retained grant and job rows with the pre-removal snapshot. Preserve the unrelated scheduled task. The test used direct Core lifecycle calls and the packaged cron hook. Authenticated form submission, browser downloads, the full cron bridge and published distribution were outside this run.

## Interrupted standalone migrations and stalled claims

The standalone package contains five files in revision 1 and eight in revision 2. Recovery.php is shared by both revisions. Use only the offline MyISAM/MariaDB fixture. Keep ordinary queue consumers and parallel installer requests stopped.

### Migration retry

Reapply the same verified full package after the failed installer has exited and the Core maintenance lock has expired. The migration marker identifies fresh 1, fresh 2 or upgrade 1 to 2. Check both metadata and physical tables. A matching retry repairs interrupted metadata writes before missing DDL and checks column types, primary keys and index definitions. A retry of a fresh install can also restore missing addon registration from the extracted registry when no competing ownership exists. Conflicting definitions or a mismatched plan require inspection. Do not erase the marker to force adoption.

The tested failure points are after Core inserts field metadata for each table and after it inserts index metadata for owner_jobs and expiry. Stop only the isolated FPM child at those points. Check the journal, physical object absence and preserved grant before each retry. After completion verify seven metadata fields, both secondary indexes, all registered file hashes and successful workbook generation. Also interrupt a fresh revision 2 at expiry. Test teardown separately since uninstall retains data. The standalone package requires the installer on this branch. Its addon.inf opts into finalise_registration on full database and file installs. Recovery keeps the marker until the expected module version, registry file list, file presence and exclusive addon ownership agree. Partial or files-only operations cannot clear it. Do not mix package builds during retry.

On a fresh revision 2, interrupt immediately before and after the module row insert, after the addon row insert, and just before finalise_registration. Repeat the last case during a revision 1 to 2 upgrade with an existing grant. Verify the marker survives each process death, then retry and compare every registered file with the archive. Check that the marker clears and a queued export succeeds before reversing the test install.

### Dedicated Core scheduler integration

Keep this on the closed, socket-only MariaDB fixture with the private FastCGI guard. Submit through the standalone Admin Zone form using a real fixture session and CSRF token. The job row records the owner and filter in one insert. queued_in limits the export to newsletter opt-ins and queued_all requests all eligible members. A separate queue insert is unnecessary during submission.

Use SHEET72_DISPATCH=cron and one isolated request to data/cron_bridge.php?limit_hook=sheet72_pack per tick. Leave force unset. Do not schedule an unrestricted bridge on the test copy. The dispatcher temporarily sets MEMBER_CACHED only around the validated worker call. It restores the previous value in finally. The dispatcher takes a MariaDB session lock, records an attempt journal, and inserts an already locked Core task. It checks owner, arguments, title, reference, notification and lock state before reuse. A conflicting claim parks its job for inspection and releases the active journal. Only the dedicated tick can reconstruct a missing task from the durable job. Generic consumers must remain stopped during testing.

1. Verify a forced tick leaves the job queued. Interrupt at entry to the packaged task after claim. Confirm a second ordinary tick respects the running Core hook lease. After verified death and release of the database lock, simulate lease expiry in the disposable database only. In ordinary operation allow Core's lease to expire naturally.
2. Remove only the synthetic claimed task before retry. Confirm a valid XLSX. Repeat with a revoked grant and require denied with an empty payload. Alter the serialized filter on a retained task and confirm only the affected request is blocked and another owner can proceed.
3. Interrupt after publication just before Core deletes the task. Simulate a missing task and verify acknowledgement preserves payload and expiry byte for byte. Three interrupted attempts must yield failed on the next eligible tick.
4. Remove probes. Queue both modes with an opted-out member. Verify one job per tick, distinct row counts and an unchanged first result. Compare unrelated queue and retained fixture checksums after teardown.

### Multi-owner regression on a separate copy

Use an offline disposable copy with its own data directory under an owners.* directory and separate socket-only PHP pools. Copy the stopped synthetic fixture only. Before starting the bridge, park the copied task table under another name and create an empty task_queue with the same schema. Omit every cron hook except stock tasks, the packaged hook and the three synthetic observers described below. Verify the actual hook inventory before sending any mixed request. The dispatcher allowlist cannot prevent Core from running other hooks first.

Use a revision 2 schema, two validated synthetic administrators (IDs 2 and 3) with enabled package grants and guest ID 1. Only ID 2 accepts staff mail. Provide a trace72 table with an auto-increment id, stage and actor. Install a non-notifying control72 task that records stage control and get_member(). Have before72 and zafter72 cron observers record their names and get_member(). The lease72 hook records stage lease and throws once on explicit fixture instruction. Check its failed lease, an early skipped request and a successful retry after 300 seconds without editing the timestamp. Retain the trace.

- Run owner_matrix.verify(version, req, session, sql, datadir) with assertions enabled on each pool. The private supervisor supplies req(version, script, query, cookie=..., data=...) returning raw header and body bytes. Default to adminzone/index.php and page=admin_sheet72_pack. Encode POST data as form fields. Supply session(version, owner) returning the confirmed fixture cookie and sql(statement) returning stripped tab-separated results on the private socket. Pass the expected absolute database directory with trailing slash. Never log session values. The check creates jobs, resets the test cursor and temporarily disables one synthetic grant. Run without competing writers.
- For a separate mixed test set SHEET72_MIXED=synthetic and SHEET72_DISPATCH=cron in the isolated supervisor only. Replace the two bounded ticks for the control and first job with one bridge request without limit_hook. Expect control, before72 and zafter72 to record 3 even though the export runs as 2. Allow for lease72 between observers if eligible. Never run this on a retained or shared queue.
- Synchronize four contenders with one pending job. Count entries at the worker and require one. Also revoke a grant between generation and publication. Test interruption before publication and after the job update, missing records, revoked retry and exhaustion as above. Alter arguments, duplicate the row, change owner or rename the task in separate cases. Compare the entire task table before and after processing a subsequent valid job. Check that the original locked conflicts remain unchanged.
- Quarantined jobs retain blocked_in or blocked_all. Inspect the durable request, sheet72_pack_review_<id> marker when present, and corresponding task privately. Never unlock a suspect row or infer a missing filter. Automatic release from quarantine is intentionally absent. See the review procedure below for manual recovery. Generic Core task execution is outside the dedicated lock domain. Never feed malformed or untrusted serialized data to the generic consumer.

This is turn fairness for a finite set of owners. It does not establish runtime quotas, high-volume query performance, arbitrary mixed scheduler safety, or recovery of a live hung worker. The five-hour crash lease was simulated after verified worker death. The five-minute failed-hook lease was measured separately.

### Admin review and retention

These are private pilot defaults for the standalone revision 2 fixture. Keep SHEET72_DISPATCH=cron on the Admin Zone and dedicated worker. Keep Core CSRF filtering active. A confirmed administrator needs member export permissions and an enabled private grant. Set SHEET72_REVIEWER to one synthetic super-administrator's decimal member ID in trusted FastCGI settings for the damaged scheduler journal action. Do not accept it from a request parameter.

- Review exports is separate from the ten most recent jobs. It shows up to eight of the signed-in owner's blocked requests and the stored newsletter choice. Inspect the reason, confirm and submit. The handler verifies the owner, grant, current snapshot and available actions under the dispatcher lock. Refresh after contention or a stale response. It never renders serialized arguments, marker contents or task references.
- Retry without a matching task uses the durable queued filter. If the prior claim exists it must agree with the owner, job and filter and have attempts remaining. A repaired task must match by both title and reference, be locked, non-notifying and have the exact original serialized arguments. A reviewed claim moves back to the bridge before requeue so its attempt count survives. A stop between these steps returns the blocked job to review on the next tick. A cancelled export does not delete or unlock a conflicting Core task. Inspect such rows separately with ordinary consumers stopped.
- A malformed global bridge marker prevents admission and dispatch. A designated reviewer can archive it under a unique private values key. The rename preserves the original bytes. Subsequent ticks use durable jobs and check any surviving tasks. An invalid marker cannot supply a reliable attempt count. Archive capacity is eight. At capacity, preserve and review the evidence offline before any authorized retirement. Never erase a migration marker, infer a legacy waiting filter or feed a suspect task to generic dispatch.
- Admission waits at most two seconds for the MariaDB lock. Limits are eight per owner and 32 per site across queued, waiting, blocked and ready states. Collection does not consume the result. Ready rows count until expiry cleanup. The existing ten-minute deadline and 1 MiB output limit still apply.
- With SHEET72_CLEANUP=apply and an eligible idle journal, a cron pass removes at most 16 empty terminal rows beyond the newest 64 eligible IDs site-wide. Eligible states are failed, denied, too_large, expired and cancelled. Review markers, nonempty payloads and unresolved jobs are protected. This count policy does not establish a time-based audit log. Large pre-existing queues may require multiple passes.

Run review_matrix.verify(version, req, session, sql, datadir) using the owner fixture supervisor above with deletion approval on a fresh disposable copy. Start with an empty synthetic queue, no active marker, no pending requests and at most 64 eligible history rows. Expire any prior synthetic owner_matrix results first. Run sequentially across pools. The regression checks stale and cross-owner submissions, retry, four-way last-slot contention and history pruning. It creates and retires synthetic records.

Separately test confirmation, invalid CSRF, revoked grant, live lock, migration and racing retry/cancel. For each pool, induce a malformed locked row and exercise exact repair, missing row, cancellation, exhausted budget, malformed review marker, revocation before retry and interruption after moving the marker. Compare workbook rows and task checksums. Fill the archive, verify refusal and verify exact preservation after freeing a synthetic slot. Check retention with waiting, blocked, ready, payload-bearing terminal and review-protected terminal controls.

### Legacy exclusive private queue

This earlier mode is for draining old waiting rows with intact arguments. New standalone jobs require the dedicated cron mode. Never guess an old missing filter.

Set SHEET72_DISPATCH=exclusive only for the isolated packaged cron request with no other dispatcher. Use one fresh request per tick. Core task execution changes the request's member context. The named MariaDB session lock serializes cooperating ticks and migrations. Never run the generic tasks hook or direct task endpoint alongside this pilot. The dispatcher processes one non-notifying sheet72_pack task per tick. An existing claim is bound to a task ID, owner-checked arguments and secure reference. An unrelated lock is never reset. Inspect invalid, missing or changed records manually. A changed claim intentionally blocks further processing until resolved.

Interrupt the child after claim and after publication before acknowledgement. While it holds the lock, a second pool must leave the job untouched. Verify retry produces a valid ZIP, publication replay preserves payload and expiry exactly, revocation leaves no payload, and three interrupted attempts yield a failed job on the next tick. Altering the opt-in argument must block replay. Restore the original argument before retrying. Check unowned locked rows remain untouched. A still-running worker that holds the lock requires operator review. This pilot does not terminate live workers or reconstruct waiting jobs without queue records.
