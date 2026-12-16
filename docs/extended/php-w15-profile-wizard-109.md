# Install Profile Generator, separate Wizard destinations

The [reviewed candidate](php-w15-profile-safe-109.md) at Core 6eb49396 produced four synthetic archives in the safeprof4 run. The [destination fixture](probes/profile-wizard-109-fixture.sh) pins their SHA-256 values. Each wiz2 destination was a separate fresh alpha.31 restore with a private database, network isolation, mail disabled and its own PHP-FPM socket. The generator was absent from each destination. No shared site or catalogue changes.

| PHP | Destination | Requests | Result |
| --- | --- | ---: | --- |
| 8.2 | points31-82-wiz2 | 13 | Passed |
| 8.3 | points31-83-wiz2 | 13 | Passed |
| 8.4 | points31-84-wiz2 | 13 | Passed |
| 8.5 | points31-85-wiz2 | 13 | Passed |

Each run imported the matching cold attachment through install_addon, visited all eleven Wizard screens through FastCGI and verified persisted state in a new request. Each POST used the token from the preceding screen. The driver explicitly selected mycustomprofile and the Wizard's rendered YES choice for main_news. It used the Wizard skip flags for identity, addon changes, unrelated configuration, rules, theme and site closure. The profile application and page generation ran inside the normal step 10 handler. No direct install_code call in the destination harness.

The completion screen and setupwizard_completed flag agreed. The forum preference changed from the destination default to 37. The site start page contained exactly one matching main_news block with max="7". Both news dependencies were present. The destination site name, staff address, closed state, admin session and imported hook bytes survived. The previous replay separately checked a non-default preference. The Wizard can replace start pages and panels. Use a fresh destination.

Run [verify-points-109.py](probes/verify-points-109.py) with the workspace root and wizard. All 52 responses were HTTP 200. The verifier compared each imported archive with the source response and checked PHP diagnostics, empty FastCGI stderr, CMS logs, database shutdown and socket removal. Only the final batch counts. The initial 8.2 harness expected an internal page identifier in the translated finish page. The final check uses the visible success message and persisted state.

[Browser delivery subsequently passed on the closed shared installation](php-w15-profile-browser-109.md). These sockets have no browser-facing URL. This evidence covers the Core candidate only. Hub alpha.109 still serves the original generator. The shared test used a single-file override.
