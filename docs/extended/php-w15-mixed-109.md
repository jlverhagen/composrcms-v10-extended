# W15 combined Comcode page

December 14 Central. Four independent W16 Core alpha.31 copies ran PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each installed Browser Detect, Calculatr, Columns, Comcode Flip Tag and Unslider from the published Hub alpha.109 packages. The driver verified the pinned manifest, five TAR hashes and all 32 installed files per copy.

All 52 FastCGI requests returned 200. The response and log checks found empty stderr, no new PHP diagnostics or traces, header-only CMS logs and clean database shutdowns.

## Cache behavior

One synthetic page combined the two-column wrapper, front and back flip content, a product calculator, two slides in custom order and a browser warning. The page cache was enabled. The dynamic blocks specified cache zero. Four separate guest requests used the native page renderer and synthetic request headers. Both browser thresholds were deliberately set to 999.

| Request | Cached page rows before and after | Warning |
| --- | --- | --- |
| Firefox | 0 to 1 | Firefox only |
| Chrome | 1 to 1 | Chrome only |
| No User-Agent | 1 to 1 | Neither |
| Firefox again | 1 to 1 | Firefox only |

Each render checked the wrapper and content markers, lowercased equation, slide order, and required CSS and JavaScript queues. Two additional requests through index.php with a private admin fixture session returned the combined markup. This covers server output. No client scripts ran, no external assets were fetched and no browser version recommendations were assessed. Keep #116 and #120 separate.

## Replay

Use the [private W16 setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix mixed, the [fixture](probes/mixed-109-installed.php) and [driver](probes/mixed-109-installed.py). After shutdown run `python3.11 probes/verify-points-109.py "$W" mixed`. Keep raw output private. No shared changes.
