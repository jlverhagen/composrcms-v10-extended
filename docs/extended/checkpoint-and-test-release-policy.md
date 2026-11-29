# Checkpoints and test-release cadence

Project owner direction, 2026-11-28.

- Commit and push verified changes regularly to their proper Extended repository: CMS/addon source and audit evidence to Core, publisher/build/catalogue changes to Hub. While the audit is in progress, use the existing audit branches. Check local changes and compare local-only commits with remote content before reconciling them; preserve unrelated work and superseded test candidates.
- Checkpoint verified fixes before moving to another addon and before a chat handoff. Do not leave the only copy of a verified production fix in a transient workspace. Test-only fixtures, private configuration, credentials and backups must not be published as source.
- Produce one consolidated alpha test candidate per active development day when there are new verified changes. This is a development cadence, not unattended deployment or a promise to build without changes. Batch addon fixes between candidates instead of issuing a release after every addon.
- Pin the Core and Hub commits; build in a separate staging directory, apply the approved publication exclusions there, verify package contents/checksums and preserve release notes and exact artifact identities. Include refreshed affected addon archives: the core upgrader alone does not update optional addon code.
- Prepare the package, current backup/guard status and upgrade instructions before the user-operated close/upgrade/cache-clear step. Do not alter an installed site's guard or reopen it without the established upgrade procedure.
- After the upgrade, run a bounded PHP 8.2–8.5 smoke check of startup, login/Admin Zone and the touched workflows, capturing actual stack traces/deprecations. Distinguish a built package, an installed upgrade and a passing web retest in the audit ledger. A daily test release is not a compatibility-completion claim.
