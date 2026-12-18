# Cron bridge recovery (#61)

December 17, 2026. This change follows the [W08 reproduction](php-w08-2026-12-14.md). It needs no database migration.

## Operational behavior

* An ordinary invocation claims the existing per-hook key in values_elective with a random owner token. The primary key arbitrates new inserts. Takeover of an expired row checks both the previously observed value and timestamp. Only the verified owner runs and only that owner may remove or change the claim.
* A normal return releases the claim. A thrown Throwable changes it to a failed state for five minutes. The interval gives partially completed work a pause before the next eligible scheduler tick. No immediate automatic retry is performed. Other selected hooks proceed, then the bridge rethrows the first failure through the usual CMS entry point. PHP logging records hook names and exception classes even if data_custom/cron_log.txt is absent. The optional log distinguishes FAILED, CRON FAILED, WAS LOCKED and CRON INCOMPLETE from normal completion.
* An abrupt exit leaves the running claim in place. The existing five-hour expiry applies to an interrupted or legacy 1 claim. A worker that outlives that period cannot remove a newer owner's claim. The timeout is a lease, so work that genuinely runs for more than five hours can overlap a later invocation. Jobs must remain safe to retry after partial effects.
* Explicit force and development mode still bypass locks. This supports the nested block_caching call. Bypassing a live owner does not replace or clear it. Forcing a failed claim can retry it before cooldown ends.
* last_cron_finished is written only when the selected pass neither threw nor skipped a locked hook. A previous completion may still be present. A limited run remains a limited run. This marker alone cannot certify all scheduled work.

## Private database replay

PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each used an isolated copy of a stopped W04 test installation with a private MariaDB socket, disabled network and sendmail, four workers, and only two synthetic hooks available. The original bridge reproduced a retained lock and skipped retry on each version.

Every candidate passed the following checks:

1. A RuntimeException in the first hook allowed the second hook to finish in the same request. The original exception reached the wrapper, and no success marker was written. The immediate retry skipped the failed hook. Advancing the stored age beyond 300 seconds allowed recovery.
2. A PHP Error entered cooldown. An explicit retry succeeded. An exit retained its claim until simulated expiry. Legacy locks also blocked until expiry.
3. Four simultaneous workers produced one ordinary invocation and three skips. A nested forced invocation preserved the outer owner. A replacement token survived the old worker's return. A further four-worker race after cooldown produced one winner.
4. A caught failure without the optional log still blocked an immediate retry. An uncaught controlled exception at data/cron_bridge.php returned HTTP 500, logged the failure and left no new completion marker. No unexpected PHP warnings, notices, deprecations or fatal errors appeared. All private workers and databases stopped.

The test advances stored timestamps instead of waiting five hours. It does not invoke production hooks, deliver notifications, validate arbitrary hook side effects, or test an OS scheduler. No shared site or scheduler changes were made.

## Reproduction on disposable copies only

Use the isolated [W04 layout](dashboard-275.md). The [launcher](probes/cron-61-run.sh) expects W to be the absolute workspace with stopped quick current copies, C an absolute checkout of the pre-fix Core branch at ecae2f59, and B a new private absolute working directory with a unique suffix after a dot. Export all three. Copy [the driver](probes/cron-61.py) to B/test.py and the candidate sources/misc_scripts.php to B/candidate.php. Run the launcher with bash and a single argument of 82, 83, 84 or 85, one at a time. Use a host with the W04 prerequisites and private Linux network namespaces. The runner copies the database and site before moving real cron hooks out of discovery. Never serve the fixtures publicly. Retain the output privately and confirm shutdown in the database logs.
