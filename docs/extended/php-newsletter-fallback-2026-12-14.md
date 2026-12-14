# Newsletter #266, December 14 Central

The installed controller and import task matched Core 704de939 and the closed alpha.30 installation, including the alpha.29 language column correction. The installed newsletter helper and the two default form templates matched the shared files. No code fix, package change or release was needed.

| PHP-FPM | Original form renders | Native multipart uploads | Assertions | Protected table checksums |
| --- | ---: | ---: | ---: | ---: |
| 8.2.36 | 2 | 3 | 55 | 11 |
| 8.3.37 | 2 | 3 | 55 | 11 |
| 8.4.28 | 2 | 3 | 55 | 11 |
| 8.5.13 | 2 | 3 | 55 | 11 |

The unmodified import_subscribers method rendered the original multipart form for both subscription and removal. PHP DOM checked the enabled file input, selected newsletter and level, English language field and original uploader initialization markup without executing JavaScript. The uploads used separate FastCGI multipart bodies with is_uploaded_file true and is_plupload false. The installed task subscribed a new reserved-domain address at level 4, removed the sole subscription and subscriber at level 0, then resubscribed it from a semicolon-delimited CSV. Both tables were checked before and after each upload. The final synthetic rows remain in the private copies.

These 220 checks complement [earlier authenticated uploads from an alternate form](php-newsletter-multipart-installed-2026-12-12.json). They exercise the installed controller directly. They do not establish an end-to-end browser submission from the original form with JavaScript disabled, independent role coverage, consent policy (#182), delivery or scheduling. Keep #266 open. No sends or schedules were requested. No shared upload or account change.

## Private reproduction

Use four fresh copies named newsletter-82 through newsletter-85 with the [same stopped snapshot and alpha.30 overlays](php-w15-provider-2026-12-14.md). Place the [probe](probes/newsletter-fallback-installed.php) at site/check.php inside each disposable copy only. Keep the private database socket, disabled mail, isolated network namespaces and closed site. Use direct FastCGI with host w15.invalid and no cookies. Do not expose the fixture over HTTP.

For each version set page=admin_newsletter, type=import_subscribers, lang=EN, id=1, keep_debug_tasks=1 and the level below in the query. Use W15_PHASE in this order.

| Phase | Method | Level | File separator |
| --- | --- | ---: | --- |
| form | GET | 4 | |
| remove-form | GET | 0 | |
| import | POST | 4 | comma |
| remove | POST | 0 | comma |
| again | POST | 4 | semicolon |

POST multipart fields id=1, level as above, lang=EN and file named fixture.csv of type text/csv. Use CRLF after both records. The header fields are Email and Forename. Use w15-fallback-82@example.invalid through w15-fallback-85@example.invalid as appropriate and Fixture as the forename. Require DONE with phase, matching PHP version and 11 checks per response. Compare the [eleven protected tables](php-w15-profile-stream-2026-12-14.md) before and after.

All four databases shut down cleanly. No new PHP diagnostics or stack traces were observed in the responses or private pool logs. Seven shared log windows were unchanged. Only the 13 documented line-ending differences remained in the 761-file comparison. Newer block fixtures also passed. User and group quotas now both show 40 GiB, with about 30 GiB free after retaining the four new copies.
