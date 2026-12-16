# W15 remaining addon checks - December 15, 2026 Central

Four private Core alpha.31 restores ran PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each completed 18 requests including nine signed alpha.109 installs. Seventeen returned HTTP 200 and one returned HTTP 206 per restore. All 1,502 payload files per copy matched after testing. The verifier confirmed clean stderr, no PHP diagnostics or stack traces and private database shutdown.

## Installed checks

| Addon | Evidence on each runtime |
| --- | --- |
| Bankr | Synthetic administrator points only. Rendered the form, rejected zero, retained a new 25-point deposit, aged it and ran cron twice. One gift was recorded and the deposit cleared. |
| Composr Tutorials | Compared a fresh 260-row metadata result with the cache. Repeated eight ordering modes, Installation filtering and carousel rendering. |
| Directory Protect | Downloaded an owned 20-byte text file linked from a synthetic Comcode page. Bytes 3 through 8 returned the exact six bytes and range header. |
| eBay Store | Rendered missing-seller guidance and checked UK widget parameters twice. No script execution or provider requests. |
| Pagination Protection | Repeated the cap check at 100 and 101 alongside array, unrelated and numeric keys. |
| Password Censor | Repeated interactive and timeout replacements on synthetic explicit tags and checked unchanged plain text. No historical scan. |
| Multi Domain Login | Checked root and nested URL generation and session mapping for guest and synthetic admin. No cross-domain transmission. |
| OpenID | Checked both idle login modes, empty attributes and two unsubmitted forms for both contexts. No discovery or external sign-in. |
| External Database Login | Verified the unconfigured provider preserved guest and administrator identity. Configured sign-in and persistence remain deferred under #152. |

## NuSearch and remaining scope

The [earlier alpha.105 evidence](php-nusearch-alpha105-installed-2026-12-10.json) records 284 checks across 64 named cases with the indexer held. The [archive comparison](probes/nusearch-109-compare.py) verified both TAR digests and matched all nine file contents and addon.inf. The TAR digests differ. No alpha.109 NuSearch installation or indexer run was performed. The CRC search result issue and index lifecycle remain open under #184 and #185.

This completes the remaining ten evidence reviews. Direct alpha.109 installed checks now cover 100 of 101 selected addons. Keep the four W15 matrix cells open under #36 pending scope reconciliation. Retain the Related Members #81 and shared export #165/#166 holds, provider limits and separate functional follow-ups in the [coverage index](php-w15-coverage-109.md).

## Reproduction

Follow the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix `lastnineb`, the [fixture](probes/lastnine-109-installed.php) and [driver](probes/lastnine-109-installed.py). Use disposable synthetic copies with networking and mail disabled. Keep sessions and generated outputs private. After shutdown run `python3.11 probes/verify-points-109.py "$W" lastnine`. The separate comparison takes the alpha.105 TAR, alpha.109 TAR and earlier evidence JSON as positional arguments.

The initial PHP 8.2 pilot expected a binary MIME type. The corrected driver checks text/plain and the byte range on fresh copies. Only the final four runs count. No shared site, runtime code, catalogue or release changes.
