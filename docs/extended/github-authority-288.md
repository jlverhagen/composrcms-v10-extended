# GitHub catalogue authority - #288 development notes

## Current boundary

Core aa740561 reads signed local snapshots and checks approvals in the repository browser. The install controller re-resolves the selected source and uses the selected digest for the local TAR. The two pilots have distinct source identities. Hub 63b1138a reconciles published assets and prepares a signed snapshot on the operator host. The GitHub canonical workflow validates and imports that snapshot. The mirror is not yet a pull-only archive replica.

## Offline prototype

Run `php docs/extended/probes/addon-authority-288.php /absolute/private/fixture-directory` in an isolated checkout. Each invocation creates a new private subdirectory with synthetic local TARs, ephemeral signatures and approval state. No network, new production trust key, scheduled job, source switch or install is involved.

The helper in `sources_custom/extended_addon_authority.php` is deliberately disconnected from the installer. Its caller must provide an already verified selection, a separately configured canonical key allowlist and an independently populated GitHub approval record. A directory name or source ID alone does not establish network provenance. The helper verifies the approved content-addressed snapshot, expiry and release consistency, requires exact ID, version, filename, URL and SHA-256 agreement, and checks the local TAR and internal metadata. Use the returned canonical metadata for policy decisions. It cannot turn a pilot feed into a GitHub approval.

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

Before switching defaults, integrate through an isolated staging adapter, revalidate at confirmation and extraction, test real HTTPS and redirects, concurrent refresh and crash recovery, packaged installation and unrelated Admin Zone availability. Review release workflow ordering and promotion separately. No publication, renewal or live configuration change is part of this test.
