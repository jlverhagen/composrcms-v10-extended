# W15 installed content workflows - December 15, 2026 Central

Four private Core alpha.31 restores ran PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each passed 13 HTTP 200 requests, including three signed alpha.109 installations. All 11 payload files matched afterward. The verifier found empty stderr, no new PHP diagnostics or stack traces and clean database shutdown. The bundled Reported Posts and Staff Messaging dependencies were already present.

## Reported Content

Each copy created one validated news article and used three distinct synthetic administrator sessions. The fixture dispatched three POSTs directly through the installed module's pre_run and run methods. The first two left the article validated. The third unvalidated it at the default threshold of three. A separate request found three distinct report sessions, all three counting flags cleared and three posts by the expected authors in a single topic.

This exercises successful submission and the threshold branch in isolation. It does not cover ordinary browser routing, lower-privilege access, report identity policy, restoration or delivery. Keep #202 open.

## Remote Content Grabber and Static Export

- In each of two requests per copy, the grabber read a temporary four-row table. Testing mode preserved all rows. Write mode substituted a previously saved file in both Comcode and HTML. Repeating the write left the result unchanged. The two rows outside the selected range stayed unchanged. No downloads were attempted. Keep #200 open.
- Each request exercised catalogue link rewriting with file inclusion disabled and enabled. Python independently verified exactly two regular members, names, bytes and modification times in each of eight private TARs. Configuration stayed unchanged during export and no static output directory appeared. The controller, site crawl and deployment remain outside scope under #210.

## Reproduction

Follow the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix `reports`, the [fixture](probes/reports-109-installed.php) and [driver](probes/reports-109-installed.py). Use only fresh isolated synthetic copies with networking and mail disabled. Keep session data, reports and archives private. After shutdown run `python3.11 probes/verify-points-109.py "$W" reports`.

No changes to the shared installation, Core runtime or Hub.
