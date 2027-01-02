# GitHub catalogue authority - #288 development notes

## Current boundary

Core aa740561 reads signed local snapshots and checks approvals in the repository browser. The install controller re-resolves the selected source and uses the selected digest for the local TAR. The two pilots have distinct source identities. Hub 63b1138a reconciles published assets and prepares a signed snapshot on the operator host. The GitHub canonical workflow validates and imports that snapshot. The mirror is not yet a pull-only archive replica.

## Offline prototype

Run `php docs/extended/probes/addon-authority-288.php /absolute/private/fixture-directory` in an isolated checkout. Each invocation creates a new private subdirectory with synthetic local TARs, ephemeral signatures and approval state. No network, new production trust key, scheduled job, source switch or install is involved.

The standalone helper in `sources_custom/extended_addon_authority.php` supports offline snapshot verification. The opt-in installer described below shares its entry and archive checks. Its caller must provide an already verified selection, a separately configured canonical key allowlist and an independently populated GitHub approval record. A directory name or source ID alone does not establish network provenance. The helper verifies the approved content-addressed snapshot, expiry and release consistency, requires exact ID, version, filename, URL and SHA-256 agreement, and checks the local TAR and internal metadata. Use the returned canonical metadata for policy decisions. It cannot turn a pilot feed into a GitHub approval.

## Proposed migration order

1. Keep signing under existing operator control. Bind a release-specific checksum inventory to the reviewed Core commit, release tag, exact asset names, addon versions and archive digests. Verify the signed pair and the immutable release inventory in Hub before advancing GitHub's canonical files. Retain prior releases for rollback review.
2. Make the mirror pull the GitHub pair and archives into a private staging directory. Verify everything before an atomic switch. Never sign or regenerate authoritative metadata on a mirror. Keep existing pilot identities available during migration.
3. Add a separately protected GitHub-only refresh path. Validate both signed files together before updating the approval record. Use conditional requests and bounded reads. A 304 must never extend signed expiry or replace missing cache bytes. On outage or rate limiting, use only the last independently verified snapshot within both signed lifetime and the configured offline bound. Fail closed for new installs when those checks fail and leave unrelated administration available.
4. Default archive selection to GitHub. Permit explicitly configured mirror failover or balancing for archive bytes only. Recheck the canonical binding before confirmation and before extraction. Keep existing compatibility, inventory, local ownership and privileged confirmation controls. Test cache interruption, stale confirmations and transport outages privately.
5. Require separate deployment approval before switching any existing source, schedule, signing configuration or shared installation. A rollback should disable new mirror installs while retaining signed snapshots and the high-water record. Never lower the high-water record to make an older release installable.

## Staged implementation and operating limits

The CLI worker in `sources_custom/extended_github_cache.php` takes an absolute, dedicated approval record and independently configured key map and allowed IDs. Provision a new record containing `{"version":1,"sources":{}}` once in a private operator-owned directory (0700, files 0600, umask 0077) outside the web tree. Never reuse the live pilot record, recreate a lost record as empty, or derive pins from a download. Retain the record and its lock across cache replacements. Run as the private operator only. No scheduler or Admin Zone caller has been enabled.

- Call `refresh()` with no injected transport. The GitHub raw main paths under `hub/manifests` are fixed. The signed extended-hub pair determines the release tag. The full `releases/<tag>/SHA256SUMS` must equal the sorted projection of the signed hashes and exact tag/filenames. The signed catalogue supplies the versions. A checksum file by itself grants no trust.
- The worker serializes refreshes, verifies before approval and replaces a single bounded cache file (8 MiB maximum). The separate high-water file rejects older and conflicting equal-time catalogues. An interruption after approval but before cache replacement blocks stale use. Retry an online refresh with the same record. Never roll back approval.
- A verified cache younger than 300 seconds skips requests. After that, send per-path ETags only for reverified bytes. A 304 may reuse those exact bytes. Complete revalidation resets the offline clock, never signed expiry. HTTP 429, 5xx, connection failure or timeout may return offline without extending either deadline. Other failures surface to the worker. Invalid replies never replace the prior cache. DNS, TLS and unexpected HTTP failures do not count as successful refreshes.
- Every `catalogue()` read rechecks the signature, source, inventory and approval. Require age strictly below 86400 seconds and time strictly before signed expiry. A missing, corrupt, future-dated or expired cache requires an online refresh. The timestamp and ETags rely on local filesystem protection. Only the latest verified pair is cached. Release immutability across cache loss must be enforced upstream.
- `download()` accepts an authenticated selection. Default github uses only GitHub. failover tries GitHub first. balanced randomly chooses which approved endpoint to try first. Transport exceptions permit a second route. A returned invalid TAR terminates the attempt. The caller owns the successful temporary path and must recheck approval before extracting. Keep the record and archive directory inaccessible to web writers. No external archive storage is required for this trial.

## Private evidence

Core 208ef366 and Hub fc09258b were fetched by commit and checked with git diff --check. Running `php docs/extended/probes/github-cache-288.php /private/fixture-parent` passed the existing 26 checks plus 30 cache and routing checks per PHP 8.2-8.5 runtime (224 total). Includes cold and conditional responses, rate limiting, unavailable origins, stale selection, bad archive, changed inventory, invalid signature, rollback, corrupt cache, recovery and exact in-flight expiry.

The Hub Replica fixture supplied an independent synthetic signed pair, checksum file and archive generation to `php docs/extended/probes/hub-replica-288.php /private/replica-fixture`. Direct and forced failover passed on each runtime (8 routes). Six Python replica tests passed. Transport responses were injected locally. No external HTTP, real signing service, actual installation, browser or FPM acceptance is claimed.

Before switching defaults, test real HTTPS and redirects, packaged installation and unrelated Admin Zone availability. Review release workflow ordering and promotion separately. No publication, renewal or live configuration change is part of this test.

## Installer integration and recovery at b2e52efc

Leave `EXTENDED_GITHUB_AUTHORITY` undefined for existing sites. Enabling this site-controlled array requires separate approval. It applies to every local repository handoff, so check all configured source identities first. Only extended-hub and the two existing pilot identities are supported. Other identities fail closed. The existing independent selection high-water path, signed source configuration, private archive directory, CSRF checks, super-administrator restriction and local file-manager requirements remain in force.

Supply `record` (absolute dedicated GitHub approval path distinct from EXTENDED_CATALOGUE_HIGH_WATER_PATH), `trusted_keys` and `allowed_key_ids` independently of any mirror. The optional `mirror` is the operator-approved HTTPS archive base without trailing slash. The optional `policy` is github by default, failover or balanced. Remote staging still requires EXTENDED_REMOTE_ADDON_DOWNLOADS to be explicitly true. The site writes temporary archives only in its private staging directory. Refresh remains CLI only.

For a separate web reader, use a dedicated operator-owned directory with read/traverse access for a restricted reader group and a 0640 approval record in that group. The worker applies matching group read access to the cache and stable approval lock. Keep all three files and their directory unwritable by the site. A fresh worker retry repairs interrupted permission setup without another download. Preserve the lock inode. Do not reset the approval record or allow a mirror to populate this directory.

Review verifies the signed source selection, GitHub metadata and stock package identity. A private one-use confirmation stores the release, entry and routing fingerprint. An identical signed renewal is allowed. Changed metadata, a changed release, or toggling enforcement requires a new review. The final handoff takes a nonblocking shared approval lock, rechecks the archive and cache, and holds the lock through stock installation. A busy approval or failed check may consume the confirmation. Reopen review after recovery. Cancellation does not need a healthy GitHub cache.

### Private verification

- Run `php docs/extended/probes/installer-race-288.php /private/fixture-parent` with pcntl. On each PHP 8.2-8.5 runtime, 26 offline, 30 cache and 17 installer assertions passed (292 total). Each runtime ran three races with eight worker processes. All 12 races produced one verified publisher, seven cache hits and exactly three metadata requests. Tests recreated the durable state after approval but before cache replacement, verified rejection during the gap and recovery without lowering approval. This was a simulated interruption, not a power-loss test.
- Generate a disposable fixture with `php docs/extended/probes/installer-browser-288.php /private/empty-dir`. Use an empty operator-owned directory. The generator creates two separate ephemeral signers, a two-hour synthetic catalogue, local settings and a text-only TAR. For a separate test-site account give it read/traverse access to the settings and public verification files and ownership only of the private archives directory. Never include these settings on a shared site.
- Run `php docs/extended/probes/installer-stock-288.php /private/fixture-dir` as the disposable site user. The stock TAR reader initially rejected a missing mode field in the synthetic header. The corrected 0644 header passed review, cancellation and confirmation with the stock reader and INI parser on PHP 8.2-8.5. The standalone probe supplies minimal loader helpers and stops before extraction. PHP lint passed across all four runtimes.
- Browser confirmation, actual extraction and unrelated administrator navigation were subsequently exercised below. No live catalogue synchronization, default change or publication was performed.

## Private browser acceptance and closure review

Core 37ef299a, Hub 8340b481. Chrome used the retained loopback site with PHP 8.4.29's built-in server, its isolated database and a freshly confirmed synthetic super-administrator. Browser downloads were disabled. Separate synthetic signers supplied the selected catalogue and independent GitHub approval. This tests the real Admin Zone and stock installation path with local TARs, not external HTTPS delivery or FPM.

| Case | Observed result |
| --- | --- |
| Cancel mirror review | No extracted file or outstanding confirmation |
| Withhold GitHub cache after review | Proceed refused despite valid mirror approval. No file extracted |
| Start another review during outage | Refused. Configuration categories still accessible |
| Restore the original cache | Fresh review available |
| Incomplete synthetic addon.inf | Initial file copy preceded a stock registration warning about missing copyright_attribution. No registration or ownership rows. Preserved partial file and failure materials |
| Repeat incomplete review with guard | Refused before extraction. Stock preflight now checks all six descriptive fields used by fallback registration. Empty strings remain valid |
| Corrected extended-mirror-pilot | fixture288 10.01 installed. Only data_custom/fixture288.txt registered |
| Independent extended-github-pilot | direct288 10.01 installed. Only data_custom/direct288.txt registered |

Both 20-byte text files matched their expected contents. The direct case used a separate fixture directory, distinct ID, GitHub release URL and github policy. Each successful handoff left only the TAR in its private staging directory. No package PHP was included. The two inert synthetic installations remain on the disposable site. The temporary route and changed installer files were compared against the originals after restoration. New test helpers were moved out of the site and retained. Configuration remained accessible.

After the registration fix the PHP 8.2-8.5 lint, 292 assertions including 12 refresh races, and stock review, cancellation and confirmation probes passed again. The stock probe additionally checks each missing registration field. These counts exclude the earlier Hub tests and cross-repository route probes. The metadata guard prevents the observed failure in this opt-in handoff. It does not make arbitrary addon execution transactional.

### Decision

Keep #288 open. The private installer and synthetic replication scope passed. The branch does not activate GitHub publication or change any existing source defaults. Before closure, verify a real release-specific GitHub pair and inventory, and verify the pull-only mirror and client against actual HTTPS endpoints including redirects and conditional requests. Confirm GitHub-first routing under the approved migration plan and keep the current pilots available until cutover is separately approved. No additional archive storage is justified by these private tests.

## Private HTTPS and publication review

Core 53b34b71 and Hub 7f478d71 passed the cross-repository probe. From a private checkout with the Hub publisher dependencies and OpenSSL, run the following with absolute paths to the Hub checkout and PHP CLI binaries with cURL and sodium.

```sh
python3 docs/extended/probes/https-288.py /private/hub /path/php82 /path/php83 /path/php84 /path/php85
```

Only disposable source copies substitute .test hostnames and loopback connections. The process uses an ephemeral certificate, a private random port and process-local trust. No system resolver, CA store, shared installation or scheduler changes are needed. The Python mirror pulled and verified a synthetic signed release over TLS. All four PHP runtimes fetched and revalidated three exact paths with ETags and 304s, followed an approved asset redirect, handled 429/503 responses, verified failover bytes and refused corruption, an unexpected redirect and a mismatched certificate name. The initial 600-second fixture expired at the outage boundary and correctly failed closed. The positive outage run used a one-hour synthetic lifetime. Production deadlines are unchanged.

Hub passed 26 tests (7 canonical, 10 pilot sync and 9 release/replica), plus workflow YAML and shell syntax checks and a local Git staging dry run. Approval to merge is separate from activating the inventory. This evidence covers real loopback TLS and synthetic content. It does not certify public DNS, GitHub CDN behavior, production signing, live replica operation or actual publication. Keep #288 open for controlled rollout and end-to-end verification.
