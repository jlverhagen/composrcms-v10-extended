# Alpha.40 shared acceptance

19 December 2026 Central. The operator installed [2026.12.1-alpha.40](https://github.com/jlverhagen/composrcms-v10-extended/releases/tag/2026.12.1-alpha.40) and cleared caches. See [private acceptance](alpha40-private-acceptance.md) for the four-runtime matrix, synthetic overflow and alternate feed cases.

The installed version stamp and changed runtime files matched the published manual installer. All seven guarded files and the host enforcement manifest matched the published checksums. The shared site stayed closed and the NuSearch cron hook stayed held. No content edits, addon changes, server changes or upgrade were made during validation. The CMS, PHP and web server error log sizes and modification times stayed unchanged.

## #60 - News passed, Comcode pagination failed

News v8 had five articles, five derived rows, no missing or orphaned rows and four distinct FULLTEXT indexes. All 15 title, summary and body values matched one HTML5 entity decode of the source. The original body of article 13 retained its named reference. Signed-in News searches for café, CAFÉ and +café +fixture each found the expected article once. Searching for eacute returned no results.

A signed-in administrator searched Comcode pages for café with descending add_date, all dates and a limit of 20. The initial list showed four distinct destinations. After the cache filled, repeating the same request reported eight results and rendered each destination twice. With a limit of one, offsets 3 and 4 both returned the same root page. The four matching pages each had a single cache row for the active theme.

The installed NuSearch override matches the [release source](https://github.com/jlverhagen/composrcms-v10-extended/blob/84b95574adfee36ba7747039c510a3d99a7ff1b7/sources_custom/hooks/modules/search/comcode_pages.php#L345-L371). Holding the indexing job leaves this hook installed. Its fallback first collects SQL matches, then appends cached text matches and increments the total without checking whether the zone and page were already emitted. This explains the warm-cache duplicates. The private Core-only checks did not exercise this override.

Keep #60 open. Reproduce with NuSearch installed and indexing held on a disposable copy. Align the fallback with Core's zone and page deduplication, filtering and pagination. Repeat cold and warm queries, permission and zone checks, and all single-result offsets before shared retesting.

## #108 - Shared AJAX and navigation passed

Two ordinary echo requests around a console reload returned the expected markers. Both AJAX requests and the two corresponding Commandr page requests returned HTTP 200. An unrelated 401 came from a different client address. Admin Dashboard loaded afterward without loss of authentication. No large state was written to the shared browser. Overflow, recovery and scalar restoration were exercised privately.

## #289 - Shared current-version check passed

The current release message appeared above Check for Update and the last-check time below it. A manual refresh advanced the displayed time from 19:09 to 19:13 and updated the configured Core repository snapshot. An immediate repeat reused its modification time. Ordinary dashboard navigation retained the refreshed result. No upgrade was initiated. Available-update, failure and cache-only paths were tested privately.
