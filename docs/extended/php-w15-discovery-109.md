# W15 search and community blocks - December 14, 2026 Central

Four private Core alpha.31 restores passed 11 FastCGI requests each on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each driver verified the four alpha.109 archive digests against the pinned manifest, installed them through Core and compared all 25 installed files to the archives after testing.

The 44 requests comprised four installs, a page seed, two guest checks, session creation, an admin check and two authenticated page visits per copy.

- Tag Cloud returned the two public tags for guests and all six for the administrator. The default and explicit permission filter agreed. A temporary keyword change appeared in uncached output while the cached view retained its earlier value.
- Top Posters averaged two validated posts of lengths 80 and 120 and ignored an unvalidated 900-character post. This covers ranking output only. Keep #80 separate.
- Google Search rendered the search box and empty results markup on the same Comcode page. A second engine identifier produced a distinct search form. Both ordinary page visits passed.
- YouTube Channel received an empty playlist from a request-local HTTPS fixture. The guest saw the generic unavailable message and the administrator saw the playlist detail. The initial PHP 8.5 pilot expected the admin text as a guest. That assertion was corrected and the pilot excluded.

No new PHP diagnostics or stack traces appeared. FastCGI stderr was empty, CMS logs retained their initial bytes and all four databases stopped cleanly. No live search, video API, JavaScript or playback was tested. The shared site was untouched. YouTube Channel remains unregistered there.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix discoveryb, the [PHP fixture](probes/discovery-109-installed.php) and [driver](probes/discovery-109-installed.py). Use fresh isolated restores only. Run python3.11 probes/verify-points-109.py "$W" discovery on the retained results.
