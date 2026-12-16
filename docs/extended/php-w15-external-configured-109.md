# External Database Login #152, configured direct login

Four private alpha.31 restores installed the signed alpha.109 addon. All eight files matched the manifest-backed TAR and Core. Each restore used a new provider152 database separate from the CMS fresh database on the same disposable MariaDB instance. Networking and mail were disabled. Each provider had a single W15Sample record with a reserved email, leap-day date and independently generated random password. A separate localhost reader held SELECT on just the provider table. No real users, credentials or shared login settings were used.

## Failure and correction

On the initial PHP 8.2 form POST, first-time member creation triggered sitemap rebuilding during login bootstrap. The zone hook called _request_page before site.php loaded. The response was HTTP 500 with an undefined-function fatal at sources/hooks/systems/sitemap/zone.php:199. The earlier simulated controller probe did not reproduce this bootstrap failure. Core now requires site immediately before that call. No addon changes. The shared installation and published packages still need the next Core build.

## Final replay

The [fixture builder](probes/external-db-configured-109.sh) uses the native FastCGI helper and a new private database socket per restore. It checks the original zone hook SHA-256 before inserting the dependency and verifies the candidate digest. Run only in the stopped-copy isolation harness. Keep disposable databases and private response logs outside the repository. The addon expects direct password comparison. Use synthetic credentials only. Keep the identity and password review in #151 separate.

| PHP-FPM | Fixture | HTTP 200 | HTTP 302 |
| --- | --- | ---: | ---: |
| 8.2.36 | points31-82-extdb5 | 7 | 1 |
| 8.3.37 | points31-83-extdb5 | 7 | 1 |
| 8.4.28 | points31-84-extdb5 | 7 | 1 |
| 8.5.13 | points31-85-extdb5 | 7 | 1 |

Each run verified the provider schema and absence of a local member, loaded the real login form and submitted a URL-encoded POST to its action. The handler returned a local redirect and a CMS session cookie. The start page showed W15Sample and Log out. Two independent requests confirmed the same single non-admin identity, imported email and date, and a confirmed CMS session. Clearing the in-memory cookie jar yielded Guest without duplicating the account.

The final 32 requests passed with no PHP diagnostics, CMS error log growth or FastCGI stderr. No generated password appeared in response files. All databases shut down and sockets closed. Verify with [verify-points-109.py](probes/verify-points-109.py) using the workspace root and external. Only the final batch counts.

The client replayed cookies through FastCGI. This proves the configured database and CMS session path. These private runs did not exercise Chrome or the optional customized ASP.NET remote session bridge. See the earlier [Guest browser check](php-w15-guest-provider-2026-12-14.md) and [simulated remote-session results](php-w15-provider-2026-12-14.md).

## Closed-site Chrome acceptance, December 15 Central

After the private runs the owner authorized a temporary shared integration. Core alpha.31 with the reviewed [sitemap correction](https://github.com/jlverhagen/composrcms-v10-extended/commit/d53f21fa56a83878496b50caea006ad5c29371df) ran under the site's PHP 8.2 handler. The original zone hook matched the private baseline. A compressed database dump passed gzip and completion checks. The original hook was backed up separately. Both backups remain outside the web root. The installed hook matches the candidate used across all four private restores.

- Preflight confirmed site closure, zero provider settings, eight members and no username or email collision. A separate loopback-only MariaDB instance held one randomly named test member. Its reader could only select from the sample table.
- Chrome used the normal HTTPS login form with Remember me off. The POST returned 302. The CMS gained exactly one ordinary member with one confirmed session. The ten temporary settings were removed immediately.
- After provider removal a start-page request and full reload both contained the exact fixture username in the profile link, the closure notice and a logout control. The provider was stopped. Normal logout cleared the confirmed session and the fixture link disappeared. This tests browser persistence on PHP 8.2 only. The four-version evidence above covers FPM.
- Native member cleanup retired only the verified new member. The provider directory and temporary settings file were removed. Final counts were eight members, zero provider settings and no session, membership or custom-field rows for the test ID. The original IDs, usernames, email addresses, primary groups and password hashes matched the preflight fingerprint. The site stayed closed.
- CMS and domain error log sizes were unchanged. A separate CLI cleanup precheck omitted SCRIPT_FILENAME and emitted a warning. The cleanup invocation supplied that field and completed successfully. No browser PHP error was observed.

This completes direct login and browser persistence for #152. Keep #151 separate. No real identity provider, external ASP.NET bridge, or production authentication design was certified. Shared browser actions are outside the private request total.
