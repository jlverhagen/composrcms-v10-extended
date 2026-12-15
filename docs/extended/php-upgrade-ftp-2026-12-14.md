# Upgrade log preservation via FTP - December 14 Central

Core #269 and #36. The [earlier matrix](php-upgrade-errorlog-2026-12-14.md) used a transfer double and staged registries locally. A private ProFTPD 1.3.8d instance reproduced a failure on the first manual archive registry upload on PHP 8.5.13. The FTP login succeeded, but the nested parent under exports/upgrade did not exist. No transfers completed. The FTP client cannot create intermediate folders by uploading a file.

The candidate creates the missing registry parent recursively through the existing file manager. Only sources/upgrade.php changed in production. SHA-256 dfb875e537a00e45048b97763c394ca7937c2e87fc0f1627df4b9ec707e910b7. Include this in the next consolidated Core build. The earlier offline alpha.31 archive predates the fix.

| PHP-FPM | Real FTP cases | Assertions | Preserved | Initialized | Remained absent | Local, queue and double cases |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| 8.2.36 | 16 | 107 | 8 | 3 | 5 | 48 |
| 8.3.37 | 16 | 107 | 8 | 3 | 5 | 48 |
| 8.4.28 | 16 | 107 | 8 | 3 | 5 | 48 |
| 8.5.13 | 16 | 107 | 8 | 3 | 5 | 48 |

The native FTP path covered registry staging, addon selection and writes. Each server recorded 35 transfers including exactly three completed 17-byte error log uploads. All existing logs preserved their bytes and inode and accepted a subsequent append. Missing logs were initialized only for installed errorlog with a payload. The dedicated upgrader omits the payload. Another 352 assertions per version passed on the three earlier routes. Across eight final copies all 88 protected table comparisons matched. After shutdown independent checks confirmed file contents, no open database sockets and clean database shutdowns. All four private FTP servers stopped. No new PHP diagnostics or stack traces in the final runs.

## Scope and reproduction

Use the [private extraction layout and package staging](php-upgrade-errorlog-2026-12-14.md#reproduction) with the candidate sources/upgrade.php overlaid in each fresh clone. No real site credentials or public listener. Use the [FTP probe](probes/upgrade-errorlog-ftp.php) as site/check.php. Keep it outside served trees. Use a new root-only work directory U, the private parent W and version digits V. Start the [one-use launcher](probes/upgrade-errorlog-ftp.sh) under unshare -n with the clone basename as argument. The launcher expects the existing private process script in U. Keep MariaDB isolated with networking disabled. Start FPM inside the launcher's loopback namespace without a second network namespace. Use the same replay request and checksum procedure, expecting 16 cases, 107 checks and three uploads. The FTP account is synthetic, limited to the disposable site and configured only in the temporary server. Do not reuse its files.

Final FTP copies used ftplog-85-f and ftplog-82-g through ftplog-84-g. For the three-route regression, use reglog-82 through reglog-85 and update the original probe's directory guard and upgrade source digest only. Run the earlier verifier with the corresponding names and route lists. Exclude namespace setup failures, pre-fix reproductions and the pilot that rejected an incorrect overlay digest. Preserve private copies.

This closes the bounded error log cases alongside W01 and W13. The run used the published alpha.30 member subsets with the corrected extraction loop. It did not upgrade a site, test external FTP infrastructure, publish packages or qualify W16.
