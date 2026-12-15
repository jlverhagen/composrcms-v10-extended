# Newsletter #266 - form-derived multipart requests, December 14 Central

The [previous controller test](php-newsletter-fallback-2026-12-14.md) supplied the POST fields separately. This pass derived each multipart body from the installed form with Composr JavaScript detection enabled in request memory and keep_has_js=0. All 24 requests checked that has_js() returned false. No JavaScript ran in the private harness.

| PHP-FPM | Form renders | Uploads | Assertions | Protected table checksums |
| --- | ---: | ---: | ---: | ---: |
| 8.2.36 | 3 | 3 | 115 | 11 |
| 8.3.37 | 3 | 3 | 115 | 11 |
| 8.4.28 | 3 | 3 | 115 | 11 |
| 8.5.13 | 3 | 3 | 115 | 11 |

The original form contained an enabled file field, submit control, list 1, English and the requested level. The installed controller and task subscribed a reserved-domain fixture at level 4, removed it at level 0 and resubscribed it from semicolon CSV. Both subscriber tables matched the expected state at each step. Final rows remain private. Four clean database shutdowns and no new diagnostics in the captured output or pool logs. Shared checks retained the 13 known line-ending differences among 761 paths and the earlier seven log counts. Newer fixtures passed.

The signed-in browser GET on the shared site still initialized the uploader with keep_has_js=0, renaming the original file control to file_old and disabling it. The CMS flag alone cannot prove a browser fallback. No shared upload in this test. Keep #266 open pending an actual JavaScript-disabled browser submission. Role, consent (#182), delivery and scheduling remain outside scope.

## Reproduction

Use the previous private setup with the [new probe](probes/newsletter-nojs-installed.php) as check.php on fresh copies nojs-85-a and nojs-82-b through nojs-84-b. Keep all output private. Use the same query for GET and POST, with the correct level for each pair.

    page=admin_newsletter&type=import_subscribers&lang=EN&id=1&level=4&keep_debug_tasks=1&keep_has_js=0

Run form then import at 4, remove-form then remove at 0, again-form then again at 4. Set W15_PHASE for each FastCGI request. Decode the BODY record from each GET using base64 and send those exact bytes as the next POST with multipart/form-data boundary W15boundary and the measured byte length. The probe handles just this form's controls. It uses separate controller requests without a browser session, navigation, or ordinary route validation. Require DONE and the correct runtime on every response. Compare the eleven protected tables before and after.

Before any shared submission, a fresh Virtualmin database backup and private incoming-file archive passed gzip and SHA-256 checks. All 33 database paths matched the archived and live files. Recheck the baseline before a later upload.
