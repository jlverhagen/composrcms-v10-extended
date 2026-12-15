# External Database Login #152 - Chrome fallback, December 14 Central

All eight installed files matched Core 95fe386f. The closed alpha.30 site had no active external database login settings or external login, recovery or registration redirects. Leave those settings unchanged.

Chrome used the existing administrator session and the CMS Switch user feature as Guest. For PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13, visit the root zone browse routes in order, login, lost-password, join, login. Use keep_su=Guest and keep_w15_guest=152 with the temporary [read-only observer](probes/external-db-guest-observer.php) in a controlled test environment. Require the same site origin, Guest banner and expected controls. The observer records only runtime, route, status, Guest state and whether the run method belongs to the corresponding installed override.

All 16 visits returned HTTP 200 through the correct override. Both login visits showed username, password and remember controls. Reset password offered username and email. Join presented the rules confirmation. A separate final GET confirmed PHP 8.2 restoration. The observer was then retired. No form submission, account creation, password reset or external connection. This is Guest masquerading, not an independent anonymous browser session.

Before and after database backups showed the same member IDs. Only last visit time and total session count changed on member records. The only elective changes were two sitemap timestamps and last_newsletter_drip_send. No external settings changed. Configuration, failed logins, incoming uploads, logged mail and the task queue matched. No new PHP diagnostics or visible traces. Apache recorded three additional pairs of FastCGI socket connection errors during pool switching. FPM logged notices. All measured pages succeeded. Newer fixtures passed and the 761-path comparison retained only 13 known line-ending differences.

The [earlier private provider checks](php-w15-provider-2026-12-14.md) used a simulated response. Keep #152 open for configured non-production sign-in and browser session persistence. Keep #151 separate. No release or production source change.
