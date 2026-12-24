# NuSearch migration and rollback rehearsal

Core #184. This covers disposable installations only. Keep the shared indexer paused. Install all nine addon files together in a private copy when validating a future package.

## Metadata

The previous indexer changed the primary key of Core's db_meta_indices from (i_table, i_name, i_fields) to (i_table, i_name) and widened i_fields from VARCHAR(80) to LONGTEXT when ft_index_commonality was absent. The active v10 index definitions already fit the stock column. The new indexer leaves Core's key and column untouched. It still provisions its own missing tables.

| Hook | Main field list length | Content ID field list length |
| --- | ---: | ---: |
| Catalogue entries | 74 | 20 |
| Comcode pages | 37 | 23 |
| Public forum posts | 59 | 9 |
| Private topics | 48 | 9 |

These are lengths of comma-separated metadata strings. The byte limits on physical database indexes are a separate constraint. Run `php docs/extended/probes/nusearch-isolated.php "$PWD"` from the checkout to exercise the active field lists and verify that the indexer requests no global key or type changes.

Do not shrink previously widened columns or reconstruct keys automatically. Other addons may have longer definitions or different assumptions. A previously changed schema needs independent review against its original backup.

## Readiness

A limited pass can populate a table before global statistics and the v2 completion timestamp exist. Search stays on Core until the indexer records a positive last_composr_fulltext_indexer_v2_time. The legacy timestamp alone is insufficient. The hook must also have rows and the site's commonality table must exist.

Pausing scheduling alone does not disable indexed reads. The recovery change uses an elective nusearch_v2_in_progress marker during every pass, including incremental updates. New searches use Core while it is present. An unrestricted retry with a surviving marker ignores the old cursor and replays all hooks. Allow time for a full pass. A limited retry cannot clear a pending recovery. A successful limited pass leaves the global cursor alone.

The worker takes a nonblocking exclusive lock on the open hook file. A busy or unavailable lock skips the run. Use one stable local hook file and stop workers before replacing files. Separate copies or hosts do not share this guarantee. The marker is checked before index writes and the unrestricted cursor is checked before marker removal. If recovery stalls, keep scheduling paused and inspect logs, lock support and database writes on a private restore. Do not clear the marker to force indexed reads. Older interrupted builds without a marker cannot be detected this way.

## Private reproduction

1. Use a fresh socket-only MyISAM database, matching site files and synthetic accounts. Disable outgoing mail and external scheduling. Install the release package at 45a271fb and verify the payload. Use the [hook fixture](probes/nusearch-hook-fixture.sh) as a guide for catalogue, private topic, public forum and page data. Include a matching comcode_pages record, four legacy marker tables and a legacy timestamp.
2. Take a consistent offline snapshot of all tables and files before first indexing. On a second disposable copy run the previous NuSearch hook directly and snapshot the resulting widened schema, indexes and cursor. Save the ordered index rows, source data and commonality values as controls.
3. Install the candidate on independent restores of both states. Compare SHOW CREATE TABLE for db_meta_indices, existing unrelated index metadata, source tables, legacy markers and the page file before and after indexing. Verify the four v2 tables and a positive v2 timestamp. Compare sorted dumps of all four v2 tables with the release control.
4. For a rebuild rehearsal only, with disposable copies offline, clear the four derived v2 tables, derived commonality rows and the v2 timestamp together. Verify Core fallback. Invoke only the NuSearch hook and check result identity, selected path, index rows and commonality pairs. Never apply this fixture reset to a shared installation.
5. On another stock restore run only the Comcode pages subhook. Verify populated page rows, absent v2 timestamp and Core fallback. Run the unrestricted NuSearch hook and verify indexed results. Check the existing schema again.
6. Rehearse rollback with the matching previous addon and full database snapshots restored into new empty targets. Compare ordered logical dumps before the first request. Search for the fixture on both targets. Never overlay a backup on a running database. Restoring a snapshot discards later changes unless separately reconciled.

## Scope

PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 were exercised with private loopback requests. The stock and widened snapshots reproduced byte for byte using ordered MariaDB dumps without comments. The previous package found the synthetic page through Core on the stock restore and through NuSearch on the populated restore. The limited first pass and the widened-schema rebuild both returned the fixture via Core before completion and via NuSearch afterwards on all four runtimes. A PHP 8.5 restore with only the primary key change applied also retained its two-column key and VARCHAR(80) field during indexing. The fixture was quiescent. This does not certify production recovery, interrupted physical DDL, arbitrary custom schemas, ranking or permissions.

## Interrupted worker rehearsal

On a private populated restore, use a synthetic page older than the positive cursor. Save a clean unrestricted build for comparison. In a test subclass pause at prune_deleted_pages after page indexing, removing only that fixture's derived page rows to simulate partial replacement. While paused, search from another process and invoke a competing worker. Check marker and cursor directly. Terminate only the paused test worker, then try a limited pass and search again. Finish with an unrestricted pass and compare sorted rows across four indexes, ngram/commonality pairs, source records, page file and Core metadata.

At 2f873633 the page remained missing after an ordinary incremental retry. With the recovery change on PHP 8.2 through 8.5 the competing worker left progress unchanged. Searches found the page via Core during interruption and after the limited retry, then via NuSearch after replay. The clean build and source comparisons passed. PHP 8.5 also passed after interrupting a limited worker, emptying derived commonality rows and interrupting the first unrestricted retry.

These tests cover process termination with an injected partial state. In-flight reads, physical database failure and concurrent edits are outside this test. Separately, the earlier package produced two different occurrence rates for the same page between full and incremental runs. The ranking change below addresses this difference.

## Ranking and access checks

The occurrence denominator now counts tokens in one language and appearance context of one record. Global commonality still accumulates across contexts. The English tokeniser continues to coalesce identical ngrams. Existing stored weights stay unchanged until each record is reindexed. Plan an offline full rebuild on a private restore before comparing scores. An incremental pass alone can leave a mix of old and new weights.

For a repeatable check, add three synthetic Comcode pages containing "elephant", "test elephant" and "elephant forest grassland desert". Compare the body weights (1, 0.5 and 0.25) and descending relevance order across a full build and an incremental pass after touching the first file. Deny guests the first and third pages. With a page size of one, guests should see the middle page and a total of one. A member with access to all three should see the middle page at offset one and a total of three.

Indexed Comcode searches check current zone and page access in ordered batches of 1,000 before counting and slicing. This can cost extra queries for broad searches. The existing 1,000-result count cap remains. Check visible identities against Core fallback, allowing a different relevance order. Include both participants and a nonparticipant for a private topic, a restricted forum post and a category-limited catalogue entry. Use unrelated posts as controls so the MyISAM full-text frequency threshold does not mask positive matches.

## Multilingual search and timing

The fallback tokeniser keeps Unicode marks with letters in both UTF-8 input paths. Rebuild the derived index on an offline restore before comparing results. Old tokens split at combining marks can produce missing or unrelated matches. Changing only the query code or waiting for incremental indexing will leave mixed data. This change does not add Unicode normalisation, accent folding, language-specific stemming or a new tokeniser.

Forum hooks on a single-language content installation write only the site language. Their searches now use that language even when the interface changes. With multilingual content enabled they retain the viewer language. Catalogue and Comcode hooks continue to index explicit language variants.

To repeat the private checks, install the ES and TA packs alongside EN and the complete NuSearch payload. Use two synthetic Comcode pages with the same names across languages. Test Spanish `pingüino` and uppercase, separate `corazón` and `corazon`, and put Tamil `பால்` and `புல்` on opposite pages. Check each returns only its intended page. Check both guest and participant results when switching the interface for a private topic.

For the broad query, create 1,250 additional page records named zbench0000 through zbench1249, each with three files. Give every file the same per-language term (sunrise, amanecer or விடியல்), plus skyline and ordinary. Replace ordinary with rareterm only on zbench0500. Deny guests access to the first 300 records. After a full build, check 950 visible results, ten IDs at offsets 0 and 940, and one result for rareterm. Record five sequential hook timings per combination after CMS bootstrap. Compare like runtimes and report peak PHP allocation separately. Larger batches reduce repeated sorting at a memory cost. This small synthetic corpus does not establish concurrent capacity or production latency.

## Translated database acceptance

Use a disposable installation created with multilingual content enabled. Switching just the interface on a single-language database does not exercise this path. Install the ES and TA packs and the complete NuSearch addon. Keep mail and shared scheduling off.

1. Create a public forum post, private topic and catalogue entry with a short translated field. Give each a distinct translation ID. Store EN, ES and TA text for each with empty parsed caches. Create corresponding Comcode files for one page.
2. Save all nine source rows including the cached values. On one private fixture the old catalogue renderer repeatedly reparsed the uncached Spanish field and replaced the English source. Stop the worker if it stalls. Preserve the original backup. Reindexing cannot repair altered source text.
3. Use `orchard amber 12345`, `manzana ámbar 12345` and `மலர் பால் 12345` respectively. Invoke the packaged hook directly and compare the source rows byte for byte. Repeat after searches and an incremental pass. Indexing reads original text with a site-language fallback, without creating translation rows for missing variants.
4. For an authorised participant verify the four IDs and counts per language. Exercise numeric and mandatory terms, multiple exclusions, missing terms, fuzzy mode and both scoring modes. A negative-only query returns no rows without running a result query. The bundled query parser accepts up to 30 tokens. Quoted multiword queries still use Core with the default single-word index.
5. In this fixture a direct Spanish translation change that left parent timestamps untouched was missed by an incremental pass. A full replay found the new term in all three database sources and preserved the original file match. Plan a full rebuild after such imports. The content translation editor is covered below.

The indexer no longer requests unlimited PHP memory on a full pass. The private fixture ran with a 64 MiB PHP limit. That is a test setting, not a sizing recommendation. Query-limit and database-scope overrides are restored after each worker. Super-admin diagnostics remain limited to ten iterations per combination. There is no overall disk quota, elapsed-time budget or resumable per-record checkpoint. Monitor free space and memory on a private restore. If interrupted, follow the recovery instructions above. A full replay can repeat the same resource failure until capacity or workload changes.

## Translation edits

Deploy the Core Admin Zone language module and matching NuSearch package together. On multilingual sites with the addon installed, saving non-empty content translations queues IDs in values_elective (nusearchtrans followed by the numeric ID). No text, language or user data is copied into the queue. Parent timestamps stay untouched. Each unrestricted run considers up to 100 pending IDs in date and name order, alongside normal changes. Matching public and private post bodies and visible catalogue entries with short_trans or long_trans fields are reindexed across languages. Normal hook availability and content filters still apply. A limited run does not drain the queue. Successful workers acknowledge only the tokens they read, after verifying the cursor. Repeated edits can delay convergence.

To reproduce on the private fixture above, first advance the cursor beyond the parent dates. Save a distinct Spanish term for all three database translations through Module_admin_lang::set_lang_content. Run a limited pass, check three pending IDs, then run unrestricted. Check the new term against the three database IDs and the old term against only the page. Repeat for Tamil and restore both languages. Check English after each edit. For a concurrent-save simulation, requeue one ID after index_pass but before acknowledgment and verify one token survives until the next run.

The private HTTP harness invoked the save handler with synthetic member context, without browser form or login testing. The 100-ID limit bounds queue consumption only. It does not cap the backlog, matched content, SQL scans or total worker time. Check pending rows while indexing is paused. Rebuild after direct database edits, imports bypassing this handler, changes predating deployment or edits while relevant hooks were disabled. This does not establish incremental refresh for translated metadata or hidden custom fields. File-backed pages retain their existing path. Core rendering is tracked separately in #344.

## Read-only operations check

Use [nusearch-status.sql](probes/nusearch-status.sql) against a selected MySQL/MariaDB site database with read access. Substitute its actual table prefix first. For separate forum storage, check the two forum tables in the forum database with its prefix. The queries report aggregate state without invoking Composr or starting a worker. Take several readings alongside scheduler and PHP logs. Each query is a separate observation, especially with MyISAM.

| Observation | Interpretation and next check |
| --- | --- |
| Zero cursor or absent tables | Check whether an unrestricted build has completed, which hooks are enabled and which tables the database account can see. A first search should not provision tables. |
| Marker present | Indexed reads fall back to Core. A live worker and an interrupted one can look identical. Verify the process, logs and storage before scheduling an unrestricted retry. Leave the marker intact. |
| No marker and unchanged cursor | Check for paused scheduling, a busy file lock, a limited run or two runs within the same second. A normal return alone does not prove progress. |
| Queue grows or ages | Compare several unrestricted passes. Allow at least one pass per 100 distinct queued IDs, assuming no new edits. Repeated saves replace tokens and reset their age. Compare prefix rows with expected numeric keys. Unexpected keys can occupy batch slots. |
| Falling free space or repeated resource failures | Pause further attempts, preserve logs and take a consistent backup. Rehearse with representative data and measured disk headroom on a private restore before retrying. |

A positive cursor cannot certify fresh results for a particular record. Check known IDs and counts for each language and viewer. Read table sizes in bytes. Row counts may be estimates, DATA_FREE is not filesystem free space, and totals omit temporary work, backups, the queue and any legacy indexes. Check free space on the actual database and temporary volumes. The status queries may scan a large queue. Avoid tight polling.

### Private operations rehearsal

With the stock manual installer, packaged NuSearch and a socket-only MariaDB 10.5.29 MyISAM database, compare ordered dumps of values_elective, translate and the five derived tables around the diagnostic. They stayed identical. Holding the hook lock during a second invocation also left those dumps and the status output unchanged. A test subclass threw at index_pass entry with 205 synthetic queue IDs. A limited retry retained the marker, cursor and all IDs. Three unrestricted passes left 105, 5 and 0 IDs respectively, with the marker cleared after the first successful recovery. These were queue entries without matching content. This measures queue handling only.

No scheduling changes are implied. A time budget, resumable record checkpoints and storage quotas require separate design. In particular, simply stopping a worker early can cause a full replay or an incorrect cursor. Keep the shared indexer paused until an explicit rollout decision.
