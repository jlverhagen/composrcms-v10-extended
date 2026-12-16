# W15 installed graphics and related profiles - December 15, 2026 Central

Four private Core alpha.31 restores passed seven HTTP 200 requests each on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. These covered four signed alpha.109 installs, synthetic setup and two independent render requests per restore. All 133 files per copy matched after rendering. The verifier confirmed empty stderr, no PHP diagnostics or traces and clean database shutdown. Image of the Day was already counted.

- PSDS passed PHP image type checks for three PSD files, eleven GIFs and one PNG. No editor or layer checks.
- Purrrr installed after Image of the Day. Each pass checked all 40 rows against the expected URLs, thumbnail paths, titles, captions and current flags. Both JPEG files per row passed type checks and all 40 rendered boxes referenced their thumbnail filenames. No editorial selection or changes to shared seeds.
- Related Members used synthetic members and a public text field. The empty field disabled the tab. The populated field enabled it. Deferred rendering returned the title, null content and order 150. Both direct renders as the synthetic admin included the matching peer and omitted the different group member. Keep #81 open for privacy, viewer roles, AJAX and cache behavior. These requests do not establish cache hits.

[The subsequent Related Members replay](php-w15-related-109.md) supersedes the viewer and cache limits above for the candidate only.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix `seedsc`, the [fixture](probes/seeds-109-installed.php) and [driver](probes/seeds-109-installed.py). Use only synthetic copies with no existing Image of the Day data. The driver reads [expected seeds](probes/purrrr-expected-seeds.json). After shutdown run `python3.11 probes/verify-points-109.py "$W" seeds`.

Two PHP 8.2 pilot copies are excluded. One lacked the session helper import and the other lacked the Image of the Day dependency. No shared changes.
