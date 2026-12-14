# External Database Login installed acceptance, December 14 Central

Core #152, tracker #36. The eight addon files matched Core 94ff9d90, the closed installation and the retained private snapshot. The earlier [inactive refresh](php-external-db-login-alpha105-installed-2026-12-10.json) and [96 import and synchronization checks](php-w15-status-2026-12-13.md) remain separate evidence.

| PHP-FPM | Requests | Completed assertions before redirect cases | Verified redirects | Fixed-mode CLI checks |
| --- | ---: | ---: | ---: | ---: |
| 8.2.36 | 13 | 54 | 3 | 129 |
| 8.3.37 | 13 | 54 | 3 | 129 |
| 8.4.28 | 13 | 54 | 3 | 129 |
| 8.5.13 | 13 | 54 | 3 | 129 |

The installed provider resolved a synthetic session into a CMS member and created a session row. The next independent request returned the same member, preserved the original leap-day DOB after the source changed and cleared the synthetic password-change code. Absent cookie, empty response and unknown session stayed guest. The three stock screens rendered. Direct login created the second synthetic identity and a confirmed session with matching controller feedback. The configured guest routes returned 302 to the expected reserved host. No redirects were followed.

The HTTP response from DumpSession.aspx was simulated in the request. Direct POST fields were populated inside the fixture before invoking the native login handler. Browser cookie persistence, actual provider authentication, custom deployment behavior and the separate identity and password review #151 remain outside this result. Keep #152 open for real browser and provider integration. No shared login settings or accounts changed.

## Replay in stopped disposable copies only

1. For each runtime use a fresh provider-82 through provider-85 directory copied from the stopped Trickstr snapshot. Adjust pool paths, use the private w15trickstr MariaDB socket with networking disabled, isolate FPM from the network and disable mail. Keep the closed CMS and installed addon. Overlay the shared alpha.30 commandr.php, galleries2.php, extended_version.php and approved addons2.php. Never expose the probes through a web server.
2. Place [bootstrap](probes/external-db-session-bootstrap.php) at site/check.php and [fixture](probes/external-db-session-installed.php) at test.php above site. Use direct FastCGI on the matching private socket with host w15.invalid, no cookies and one fresh request per W15_PHASE. The initial 8.2 setup attempt stopped during fixture preparation. The counted run used a fresh copy with PHP-generated random values.
3. GET page=start for configure, none, empty, missing, first, repeat in order. GET type=browse and page matching each suffix for form-login, form-lost_password and form-join. POST page=login&type=login for post-login. GET type=browse for redirect-login, redirect-join and redirect-lost_password with matching page. Require DONE with phase and runtime for the first ten requests. Require 302, X-W15-Ready matching the page and Location https://provider.invalid/ followed by that page for the last three.
4. Repeat [the CLI regression](probes/external-db-login-isolated.php) with the snapshot site path and fixed as arguments. All 56 cases per runtime passed. No new PHP diagnostics or stack traces were observed. The ten checksums before and after matched in every copy for topics, posts, forums, group category access, group privileges, videos, news, SEO keywords, incoming uploads and failed logins. Member and session tables intentionally changed in private copies. Services stopped after testing.
5. All seven shared log windows were unchanged. The 761-file comparison retained only the 13 previously documented Staff Messaging line-ending differences. The newer block fixtures also passed verification. Keep all snapshots and fixture data private.
