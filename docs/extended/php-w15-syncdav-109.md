# W15 installed sync and membership workflows - December 15, 2026 Central

Four private Core alpha.31 restores ran PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each completed 14 requests with the expected status codes. All 191 files from four signed alpha.109 packages matched before testing and after restoration. The verifier found empty stderr, no PHP diagnostics or traces and clean database shutdown.

- Twitter Support passed eight checks per copy covering menu and service registration, disabled syndication, key detection and missing-secret guidance. No provider connection or new TLS test. The earlier loopback results remain separate.
- Under18s passed 27 checks per copy with synthetic dates around the cutoff, null and missing records, implicit membership, pagination and opt-out. The current rule includes the 18th birthday. Keep #227 open for the group binding, boundary and membership lifecycle.
- User Simple CSV Sync passed 15 checks per copy including blank and short inputs, reordered headers, creation, edits, photo preservation, disabled cron and export. A second export used 51 synthetic rows. Python checked every row in order, including commas and double quotes across the 50-row boundary. The driver temporarily enabled local input in the disposable copy and restored the source and sample in a finally block. Member data used temporary tables. No remote fetch or manual import endpoint. Keep #84 open.
- WebDAV ran through the installed entry point. Guest OPTIONS with and without User-Agent returned 401 and a Basic challenge. A synthetic administrator session received 200 for OPTIONS and 207 for root PROPFIND at depths zero and one. XML checks confirmed the root and identical sets of nine child collections across runtimes. No writes, external clients or real credential tests.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix `syncdavc`, the [fixture](probes/syncdav-109-installed.php) and [driver](probes/syncdav-109-installed.py). Use only disposable synthetic copies with Commandr installed and networking, mail and OPcache disabled. Keep exports, sessions and responses private. After shutdown run `python3.11 probes/verify-points-109.py "$W" syncdav`.

Two incomplete PHP 8.2 pilots are excluded. The first needed complete custom-field rows for the larger export. The second used a generic fixture route that rejected OPTIONS. The final run used the installed WebDAV script directly. No shared site or release changes.
