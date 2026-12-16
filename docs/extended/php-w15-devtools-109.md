# W15 installed developer addons - December 15, 2026 Central

Four private Core alpha.31 restores ran PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each passed 37 HTTP 200 requests including four signed alpha.109 installations, synthetic session setup and the final cleanup check. Meta Toolkit was already counted. All 501 installed files matched the archives after execution. The verifier found empty stderr, no new PHP diagnostics or traces and clean database shutdown.

## Tester

Each copy ran 25 module steps. The assigned sequence covered creation, appending a second test, editing, failure, statistics, success, filtering, reporting, updating and removal. Three additional sequences exercised an unassigned section, an unassigned test and both together. The fixture checked database nulls at creation, the unassigned label for sections, statistics rendering and empty tables after removal. This covers the earlier PHP 8.5 null lookup regression. Keep #215 open for authorization, inherited rows and totals. The earlier missing-resource check was not repeated.

## Testing Platform

Four selected SimpleTest suites passed per runtime with zero failures or exceptions. The date suite exercised 819,867 assertions, XHTML substring 28, wildcard matching 16 and Comcode to text one. The legacy suite setup temporarily opens only the disconnected clone. Teardown restored its closed setting. The remaining suites were not run.

## Theme Debug

Both menu modes, the CSS analyser and the Theme Wizard repair page's no-selection screen passed. Independent Python extraction matched all four lists. Each copy found 1,237 template classes, 1,356 CSS classes, 126 potentially missing and 397 potentially unused classes. These are heuristic results for this installation. The JSON files matched across all four runtimes. All 2,741 non-cache theme files per restore retained their hashes. No repair or permission-changing action ran. Keep #75 open.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix `devtools`, the [fixture](probes/devtools-109-installed.php) and [driver](probes/devtools-109-installed.py). The driver adapts earlier probe copies to the isolated fresh database and adds the combined null assignment and Comcode cases. It compares CSS results one restore at a time. Use only disposable synthetic copies without web listeners, outbound networking or mail. After shutdown run `python3.11 probes/verify-points-109.py "$W" devtools`.

No shared site or release changes.
