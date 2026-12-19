# Health Check for Extended (#161)

December 18, 2026. Core development branch, tested through dfd72149 with the installed probe in this checkpoint. For a consolidated release, pair the updated Core helpers with the Health Check addon. No shared deployment or release was made.

## Operator notes

- **Upkeep / Composr version** reads the Extended distribution version and the dashboard's cached GitHub releases. The 15-minute limit, repository, release channel and eligible assets follow Core. A missing, stale, unreadable or unusable feed yields a skip. View the dashboard when online to refresh. No support lifetime is inferred. PHP compatibility reflects the Extended 8.2 to 8.5 test matrix.
- **Signed addon catalogues** reads the configured local browser sources. It uses the same signed snapshot, allowed keys, identity, validity and independent approval checks as the browser. Sources are numbered in configuration order. A valid snapshot alone cannot confirm the last refresh job succeeded. Missing independent approval configuration is reported separately. Review renewal service failures with the operator. The check cannot promote a snapshot or change keys.
- **Extended updater** checks presence and readability of guard components, the integrity inventory, the archive validator, working directories, hashing and signature support, and cURL HTTPS capabilities when remote downloads are enabled. Staging files prompt manual review. Run the normal integrity scan for file differences. No package is fetched or installed by Health Check.
- **Accounts and access**. Inactive administrator checks only report, including when the caller requests repair. A missing visit timestamp requests manual review. The standalone report returns plain HTTP 403 on permission denial. Existing cron selections and the names of retired network sections remain intact.
- **External checks**. The legacy homesite, ping, latency and upload probes are retired. Check certificate chains and outbound mail reputation independently. SPF checks count published policies and leave relay authorization to the operator. DNS and selected page tests may still issue requests.
- WHOIS, URL submission and mail delivery require explicit boolean true in server configuration for `EXTENDED_HEALTH_WHOIS`, `EXTENDED_HEALTH_SAFE_BROWSING` and `EXTENDED_HEALTH_MAIL_TEST` respectively. The corresponding check must also be selected. Review destination disclosure first. Use a dedicated mailbox. IMAP is read-only and test messages remain there. No external provider or mailbox was exercised.

## Private evidence

The [offline probe](probes/health-check-161.php) passed 65 checks per runtime. The [engine probe](probes/health-check-isolated.php) passed 348 checks in 99 cases per runtime. PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 ran in network namespaces without external connectivity. Syntax and stderr checks passed. The stock alpha.131 Health Check TAR passed the existing local validator on each version with 73 entries including addon.inf.

The [CGI probe](probes/health-check-161-installed.py) uses only a private, unserved copy of the stopped synthetic alpha.38 fixture described in [Pointstore acceptance](pointstore-193.md). Use an owner-only /tmp/health161.* directory with separate site and db copies, localhost, c193_ tables, private.sock, MariaDB networking disabled and a verified stock hc.tar. Copy candidate Core helpers including sources/addons2.php before running setup, then overlay the modified addon files and run check as the fixture owner. Never use shared data. The script creates synthetic administrator sessions and fixture-only signed files. Keep the test database isolated and stop it after use.

An initial harness attempt omitted the abstract file manager. It stopped before registration. The corrected harness registered 72 files but exposed stale cached absence across requests. The first copy returned false in both request and persistent caches, then true after targeted invalidation. Core now drops the pre-install lookup from the request map after clearing persistent caches. A second independent copy passed native installation and follow-up CGI checks without manual cache clearing.

Each version passed guest denial, administrator discovery, the Admin Zone screen, unchanged empty cron selection, 22 categories, seven Upkeep sections and a report with 17 passes and two expected skips (no fresh release cache or configured catalogue). Six additional installed catalogue cases per version covered valid, expired, invalid signature, approval mismatch, missing allowed key and unsupported source paths. All 24 passed. Snapshot contents and modification times were unchanged. No new application log entries on the second copy. Both databases stopped cleanly.

## Remaining release work

Verify a newly built signed Health Check package and matching Core in the next approved consolidated release. The private tests installed the previous stock package and overlaid candidate files. Hub publication consistency belongs in the Hub pipeline. No assurance of live provider interoperability, successful remote refresh, full platform coverage or production deployment is implied.
