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

This branch implements only the offline comparison and package preflight. The network refresh, publication, pull replication, conditional cache, routing and installer integration are outstanding. Neither the fixed test clock nor synthetic approvals belong in production.
