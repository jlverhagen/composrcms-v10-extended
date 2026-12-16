# NuSearch CRC correction and installed replay, December 15, 2026 Central

The published alpha.109 package reproduced #184 in each of four private Core alpha.31 installations. The corrected source passed the same SQL case on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Keep #184 and #185 open for integration. The shared site and its held cron hook were untouched.

## Results

The old bit mask consumed only the high bit of each byte. All ASCII strings of the same length therefore shared a checksum. The correction uses the existing CRC-24 lookup table, consumes all eight bits and keeps the intermediate value within 24 bits.

| Observation | Published alpha.109 | Corrected candidate |
| --- | --- | --- |
| alpha checksum | 10730490 | 7358204 |
| eleph checksum for elephant | 10730490 | 14756845 |
| elephant result IDs | 821, 821, 822 | 821 |
| Total matches | 3 | 1 |

Each restore ran four requests. The first installed the signed package and the second verified the published failure. Two further requests tested the candidate independently with fresh temporary tables. All 16 requests returned HTTP 200 with empty stderr, no new PHP diagnostics or traces and clean shutdown. The baseline reproduced a wrong answer. It is not a correctness pass.

The two synthetic rows contained the same title and different bodies. The checks exercised repeat indexing, exact IDs and counts, title and category filtering, pagination, editing and deletion. The empty string and 123456789 matched CRC-24/OpenPGP vectors and all 256 single bytes produced distinct values. The isolated CLI fixture passed 80 cases and 277 checks per runtime. All nine PHP files passed lint on each runtime.

## Index compatibility and release limits

All four bundled NuSearch content hooks use separate v2 tables, including the forum resume lookup. The scheduler uses a new v2 cursor. Legacy hash values cannot be converted without the original terms. Do not mix old and new files or reuse old hash rows. Preserve the old tables and cursor for rollback. The commonality table stores text and remains shared. Back it up before testing a rebuild. Plan for additional storage and a full rebuild before enabling the new index. The candidate is on the audit branch only.

A 24-bit checksum can still collide. This fixes the systematic ASCII defect only. The temporary tables exercised the engine directly. No production hook schema creation, real scheduler, automatic lifecycle integration, access-control matrix, ranking, browser or load test was performed. Keep the shared indexer held. Next exercise the four hooks and rebuild lifecycle on isolated synthetic copies, including legacy data preservation and the commonality table, before considering publication.

## Reproduction

Follow the [isolated restore setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix `nuvtwo`, the [fixture](probes/nusearch-109-installed.php) and [driver](probes/nusearch-109-installed.py). Use a candidate checkout beside the Hub pin, the signed alpha.109 archive and no external scheduler, mail, OPcache or networking. The driver checks all nine installed files against the package before substituting the candidate in the private copy. Run [the CLI probe](probes/nusearch-isolated.php) with the Core path on each runtime. After shutdown run `python3.11 probes/verify-points-109.py "$W" nusearch`. An initial baseline-only pilot is excluded.
