# PHP 8.2–8.5 audit decision, December 16, 2026

**Pass for the tested maintenance scope of #36.** The evidence covers PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 on the recorded Linux environment. The 64 workflow results are cumulative across builds. Only the release checks and specified regressions were repeated on the final pair. No conclusion about PHP 8.6, every integration, security certification or general release readiness follows.

| Review | Decision and evidence |
| --- | --- |
| R01 | Baseline syntax and representative runtime review completed. See the [initial audit](php-compatibility-audit-2026-11-17.md) for the four intentional non-runtime files. |
| R02 | [Inheritance](php-inheritance-review-2026-11-18.json), [declaration loading](php-library-load-review-2026-11-18.json), [computed assignments](php-computed-write-review-2026-11-21.json) and [magic setters](php-magic-setter-review-2026-11-20.json) reviewed. Current rerun below plus installed workflows cover the selected paths. Arbitrary generated classes and external objects remain outside the sample. |
| R03 | [Text and scalar inputs](php-input-boundary-review-2026-11-18.json), [numeric and key handling](php-numeric-boundary-review-2026-11-19.json), [callbacks](php-callback-boundary-review-2026-11-19.json), [sorting](php-sort-boundary-review-2026-11-19.json), output buffering and the [counter shortlist](php-increment-shortlist-review-2026-11-21.json) covered. Retain native mbstring substitution on malformed input. This does not type-prove all 1,819 increment and decrement sites. |
| R04 | The same 101 IDs occur in the signed alpha.109 and alpha.111 catalogues. The [W15 verifier](probes/verify-w15-decision.py) reconfirmed 118 registry hooks, 16 exclusions and the deferred SDK (#129). F13 tracker/support credits remain excluded. |
| R05 | [16 workflows × four versions](php-workflow-acceptance.md) passed within their stated scopes. [W15](php-w15-decision-2026-12-15.md) includes 2,272 recorded requests, including baseline and corrected cases. Unavailable providers are untested. |
| R06 | [W16](php-w16-published-2026-12-15.md) verified published Core alpha.32 and Hub alpha.111. [Shared Core validation](php-w15-installed-32-2026-12-16.md) and [Hub refresh](php-w15-hub-111-installed-2026-12-16.md) followed. The 300 additional private responses covered the signed Related Members and NuSearch replacements. |

## Source and application checks

At f2907002781a9b224654cc44e1c9d51c8561c049 the non-documentation tree matched release ac063cc667fefa046680510539c724ff6de7bb45. On each runtime, run the CLI probes below with the checkout as first argument and each mode separately. Use E_ALL, display errors to stderr and isolate networking. All 104 invocations exited zero with nonempty stdout and empty stderr. Each runtime loaded all 547 declarations and completed 213 property checks.

| Probe under _tests | Modes |
| --- | --- |
| libs/library_class_load_probe.php | less, sabre, swift, spout, getid3, photobucket, facebook |
| libs/property_graph_probe.php | json-core, json-facebook, diff, less, computed-guards, vobject-setter, environment-copy, openid-boundary, trait |
| libs/input_boundary_probe.php | characters, password, callbacks, and characters again with php -n |
| libs/callback_boundary_probe.php, libs/sort_boundary_probe.php, libs/photobucket_response_probe.php | No mode |
| libs/numeric_boundary_probe.php | No mode, php -n |
| php85_null_cache_probe.php | theme, forum |

Run [the sitemap probe](probes/sitemap-counter-36.php) with php -n, the checkout path and one of empty, integer, numeric or partial per process. Each of 16 runs exercised 251 insertions through the real counter with synthetic storage, checking rollover at 250 and empty buffered output. No live writes.

On closed PHP 8.2 the authenticated Commandr session rendered the installed side_shoutbox block with cache disabled and shoutbox_script(true, room, limit) for the same populated non-IM room. At limits 5, 1 and 0, both returned exactly those counts, identical author labels and message markup, and the correct room variable. Authors were populated for all displayed rows, including plain text names. The room message snapshot was identical before and after each read. The seven monitored logs stayed unchanged. This completes the [server response retest](php-w15-shout-109.md). Browser timer and iframe behavior remain in #204.

## Decisions that survive closure

- F03 custom date formatting and F04 legacy FirePHP registration remain approved deprecation exceptions. F15 shipped and the [map tests](php-w15-maps-109.md) exercised the packaged float hook privately. Preserve the shared override. F16 stays in #60 for search semantics.
- All 790 absent Core paths were rechecked against 78 shared bundled TARs. Of 789 present, 366 matched, 419 differed only by line endings and four still differed after normalization. Tickets, Recommend, failover and the installer template remain under #277. Supermembers was absent from both. Do not infer reinstall safety from active-site acceptance.
- #80 Top Posters, #81 large groups, #84 CSV authorization, #151 identity review, #184 NuSearch lifecycle, #193 payment workflow and #204 Shoutr client behavior remain separate. Keep shared indexing paused. Four new index tables were empty. Preserve local overrides, pending uploads and test material. No cleanup or release is implied.
