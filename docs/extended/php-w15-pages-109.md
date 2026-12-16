# W15 page previews, saved regions and bookmark exports

December 14 Central. Four disposable W16 Core alpha.31 copies passed ten FastCGI requests each on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. The driver checked three packages against the pinned Hub alpha.109 catalogue and all 14 installed files against their TARs. All 40 requests returned 200 with empty stderr, no new PHP diagnostics or traces, header-only CMS logs and clean database shutdowns.

- World Regions loaded the installed address field helper. The private administrator fixture saved US and WI through the native custom field API. Separate requests returned US_WI, then US_MN twice after a state change. No region query override was supplied.
- WordPress-style Page Children rendered two synthetic Comcode previews, excluded a page assigned to a different parent and suppressed a second invocation in each request. Changing the first child's order from one to three in the private database reversed the previews on both subsequent reads.
- Browser Bookmarks returned two HTML attachments through adminzone/index.php?page=admin_generate_bookmarks using the fixture session. Each contained 274 links, the Netscape bookmark header, a folder, the parent and both children. The unrelated orphan was absent. Both bodies matched byte for byte within each runtime. No browser import or interactive login was attempted.

An initial PHP 8.5 pilot created the children without creating the parent. The block could list them by parent name but the exported sitemap had no root for them. The final run added a parent page and kept the separate orphan as a control. The pilot is excluded.

Use the [private W16 setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix pagesb, [fixture](probes/pages-109-installed.php) and [driver](probes/pages-109-installed.py). After shutdown run `python3.11 probes/verify-points-109.py "$W" pages`. Retain raw responses privately. No shared profile, page, installation or browser bookmarks changed.
