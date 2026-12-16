# NuSearch CRC correction and installed replay, December 15, 2026 Central

The published alpha.109 package reproduced #184 in each of four private Core alpha.31 installations. The corrected source passed the same SQL case on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. The PHP compatibility audit #185 is complete. Keep #184 open for functional and operational follow-ups. The shared site and its held cron hook were untouched.

## PHP compatibility conclusion

[Core 7331921](https://github.com/jlverhagen/composrcms-v10-extended/commit/733192117a2df63f069b06836f93ef9391f5992c) completes the tested scope across four PHP versions. The five batches recorded 16 + 20 + 32 + 60 + 104 = 232 requests, including the original wrong answer. The final 104 passed. No unresolved PHP diagnostic was found in the tested paths. Hub alpha.109 still has the original implementation. Keep shared indexing paused pending #184. Rebuild indexes and verify the replacement package separately before enabling it.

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

## Original engine test and index compatibility and release limits

All four bundled NuSearch content hooks use separate v2 tables, including the forum resume lookup. The scheduler uses a new v2 cursor. Legacy hash values cannot be converted without the original terms. Do not mix old and new files or reuse old hash rows. Preserve the old tables and cursor for rollback. The commonality table stores text and remains shared. Back it up before testing a rebuild. Plan for additional storage and a full rebuild before enabling the new index. The candidate is on the audit branch only.

A 24-bit checksum can still collide. This fixes the systematic ASCII defect only. The temporary tables exercised the engine directly. That initial test covered no production hook schema creation, real scheduler, automatic lifecycle integration, access-control matrix, ranking, browser or load test was performed. Keep the shared indexer held. See the subsequent scheduler checks below.

## Reproduction

Follow the [isolated restore setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix `nuvtwo`, the [fixture](probes/nusearch-109-installed.php) and [driver](probes/nusearch-109-installed.py). Use a candidate checkout beside the Hub pin, the signed alpha.109 archive and no external scheduler, mail, OPcache or networking. The driver checks all nine installed files against the package before substituting the candidate in the private copy. Run [the CLI probe](probes/nusearch-isolated.php) with the Core path on each runtime. After shutdown run `python3.11 probes/verify-points-109.py "$W" nusearch`. An initial baseline-only pilot is excluded.

## Scheduler and permission checks

The first private scheduler run rejected the private-topic table identifier as too long. Both forum table names now use shorter prefixes. A limited run also used to save the global cursor and could replace ranking statistics. It now returns after the selected hook, before either global write.

The final four fresh W16 copies each passed five requests (20 total, excluding pilots). Installation and the published CRC baseline preceded a full candidate run, an incremental run and a page-only rebuild after clearing the private page index. All four versions returned the following counts in all three scheduler phases.

| Index | Rows | Guest hook availability |
| --- | ---: | --- |
| Forum | 30 | Available |
| Private topics | 58 | Unavailable |
| Catalogue | 2 | Denied on this profile |
| Comcode pages | 2 | Available |

The private-topic index contained exactly participant IDs 2 and 3. Participant 2 could access the hook. The four legacy marker tables and legacy cursor survived. The limited run preserved the seeded global cursor and the digest of all 50 commonality rows. No PHP diagnostics, stderr or shutdown failures were detected. The checks used synthetic markers and a fresh schema. They do not establish migration of populated production tables, result-level permissions, automatic content edits or deletion, ranking or scale.

From the probes directory run `sh nusearch-hook-fixture.sh NEW_PRIVATE_DIRECTORY` to generate the fixture and driver. Use the private setup above with suffix `nuhook7` and a fresh copy per PHP version. Run `python3.11 verify-points-109.py "$W" nuhooks` after shutdown. Keep the shared indexer paused pending viewer-specific searches and content lifecycle checks.

## Private-topic results and post cleanup

A PHP 8.2 pilot returned the old title after an edit dated at the exact scheduler cursor. The SQL timestamp test now includes that second. Reprocessing boundary records is intentional. A second pilot correctly hid a deleted post but retained its 58 index rows. The active forum and private-topic hooks now check up to 100 distinct indexed post IDs each per scheduler run, resuming from separate cursors. Only derived rows whose source post is absent are removed. Cleanup is eventual and depends on the hook running.

Four fresh copies passed eight requests each (32 additional requests, excluding pilots). The private-topic hook searched two titles under four synthetic viewer IDs after creation, editing and deletion. Both participants received the correct post and total. The guest and unrelated viewer received no results. Both creation and editing used the exact previous cursor. The post had 58 index rows after creation, 58 after editing and zero after deletion. A separate control post stayed indexed. Each index then received 101 synthetic orphan IDs. Two remained after the first pass and zero after the second on PHP 8.2. The verifier required progress and final removal on all four versions.

These 96 result checks used direct hook calls, fixture database writes and simulated viewer IDs. They do not cover signed-in browser sessions, participant reassignment, large installations or other content types. The shared indexer stays paused. Next check public forum, catalogue and page results and content updates.

Run `sh nusearch-viewer-fixture.sh NEW_PRIVATE_DIRECTORY` from the probes directory with the same isolated setup and suffix `nuview4`. After shutdown run `python3.11 verify-points-109.py "$W" nuviews`.

## Forum, catalogue and Comcode page results

The PHP 8.2 pilot counted one page twice, returned the same catalogue entry twice and left derived rows after deleting pages and entries. The page hook now uses the database total. The engine stores one checksum per resource, language and viewer key, with context 4 for terms shared by title and metadata. Rebuild any earlier experimental v2 indexes before use. Catalogue cleanup checks up to 100 IDs per run even after the last entry disappears. Page cleanup checks up to 100 indexed zone, page and language combinations against their source files.

Four disposable copies each passed seven requests. Each exercised two terms across creation, editing and deletion with synthetic administrator, guest and member identities. The guest catalogue hook was unavailable on this profile. The administrator saw one match per item. The member gained forum and catalogue matches after group grants. All three saw the public page. Exact IDs and totals passed, including separate title and metadata filters on the catalogue. All three deleted items had zero remaining index rows. Deleting the final catalogue control also emptied its index.

The final private-topic regression added eight requests per version. These two batches contribute 60 requests excluding pilots. They use direct calls and synthetic records. Still test revocation, moved content and participant changes before any shared replay. No browser, production migration or load acceptance is claimed.

From the probes directory generate separate private fixtures using `sh nusearch-public-fixture.sh NEW_DIRECTORY` for suffix `nupublic4` and `sh nusearch-viewer-fixture.sh SECOND_DIRECTORY` for `nuregress4`. Use the isolated setup above. After shutdown run `python3.11 verify-points-109.py "$W" nupublic`.

## Access changes and moved content

A PHP 8.2 pilot missed a forum post when scoped to its destination after a move. NuSearch now checks forum membership of the topic and the current catalogue entry location at query time. Private-topic searches check the current participants and use one copy of the indexed terms. Reindexing a private post replaces all its old participant rows.

The final fixture tested six phases on PHP 8.2 through 8.5. Each phase checked 16 result sets and totals, including exact post and entry IDs for matches. The 384 checks passed.

- Revoking and restoring the synthetic member's group grants changed forum and catalogue results immediately.
- After a move, the administrator found the content under the destination and no longer under its original location. The member needed a destination grant. The fixture verified that the index still held the earlier locations.
- Replacing participant 3 with 4 changed private results before indexing and after an incremental pass. The guest remained excluded and participant 2 retained access. The fixture verified stored participants 2 and 3 before a post refresh and 2 and 4 afterwards.

These are direct hook calls with synthetic records and viewer IDs on isolated W16 copies. They cover moves within a catalogue and between public forums. They do not establish browser session behavior, public-to-private conversion, multilingual operation, production migration, ranking or large-index performance. Keep the shared indexer paused and retain #184.

Run the following generators from the probes directory with separate new private directories and the restore procedure above. Verify after shutdown with `python3.11 verify-points-109.py "$W" numoves`.

| Generator | Suffix | Requests across four runtimes |
| --- | --- | ---: |
| nusearch-move-fixture.sh | numove3 | 44 |
| nusearch-viewer-fixture.sh | numoveviewer | 32 |
| nusearch-public-fixture.sh | numovepublic | 28 |

All 104 requests passed with clean logs and shutdowns. The CLI fixture passed 81 cases and 279 checks per runtime. Pilots are excluded.
