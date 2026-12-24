# NuSearch discovery and fallback

For #184 and the first populated-page checks in #291. Install the complete addon together. Updating Core alone does not update existing addon files.

The four search hooks now create their v2 tables only during indexing. Discovery is read-only with respect to index schema. The existing engine selector still decides whether to request NuSearch. A requested hook also needs a positive v2 completion timestamp, its own nonempty index and the site's commonality table. Otherwise the hook takes its existing Core path, including when the request explicitly prefers NuSearch. This check does not certify freshness, completion, per-language coverage or the consistency of a partially rebuilt index. Pausing scheduling alone does not disable existing populated indexes.

## Isolated verification

Use fresh private MyISAM databases, synthetic content, separate PHP processes, no external scheduler or mail and a locally built nine-file Hub package. Run the CLI regression from the Core root with each supported PHP binary.

```sh
php docs/extended/probes/nusearch-isolated.php "$PWD"
```

1. Snapshot the table list, ordered db_meta and db_meta_indices rows and the latter's CREATE TABLE definition. Call info(false) for public posts, private posts, catalogue entries and Comcode pages. The prior package created all four tables even with an empty catalogue. The candidate must leave the snapshot unchanged after discovery and pre-index search.
2. Use the synthetic forum and catalogue setup in [the hook fixture](probes/nusearch-hook-fixture.sh). Add root EN custom pages with corresponding comcode_pages rows. Use the five source strings below. Issue searches in a new request after writing the files so the earlier request's page listing is not reused.
3. With the private cron availability and engine preference flags set as in [the public fixture](probes/nusearch-public-fixture.sh), search for café and eacute. Invoke only the NuSearch indexer directly, then repeat twice. Check result identities, totals and LAST_SEARCH_QUERY. Capture index sizes and elapsed time separately.
4. Replace the literal page with pineapple and update its edit time. Index again, then remove the synthetic page and metadata and index again. Check the old and new terms, the removed index rows and single-result pages. Empty only the disposable page index, search and verify it remains empty. Index again and compare.

```text
watermelon café
caf&eacute;
caf&#233;
caf&#xE9;
c&#97;f&eacute;
```

PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 returned all five matches before and after population. The entity-name control returned zero. The warm indexed response repeated exactly. Fallback and indexed order differed for ties. Four distinct single-result pages remained after editing, with an empty fifth page. The incremental deletion left no rows for the removed page. Empty-index fallback and subsequent repopulation both found the four remaining matches. First full hook calls took approximately 1.5 to 5.2 seconds on these small fixtures. This is not a capacity estimate.

## Operational limits

Keep shared indexing paused. NuSearch now preserves the existing Core metadata schema. See the [migration and rollback rehearsal](nusearch-migration-184.md) before considering a rollout. Empty catalogues can have no index until entries exist. Earlier synthetic permission results are documented in [the lifecycle review](php-w15-nusearch-109.md). This pass does not establish browser permission coverage, stable ranking, full multilingual query parity or crash recovery.
