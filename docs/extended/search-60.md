# Core #60 - News search candidate for the next consolidated test release

Status on 2026-12-19 - private tests only. Batch with #108 and #289. No shared upgrade, NuSearch work or publication.

## Behavior and tradeoffs

News module version 8 creates news_search_text on MySQL-family installations. One row per article and language holds the title, summary and article. Plain installations use an empty language key. Each field and the combined set have full-text indexes. UTF-8 text goes through one HTML5 entity decode. A double-encoded reference still denotes a literal reference after this pass. Unknown references remain searchable as typed. Index text is never evaluated, passed to the renderer or written back to original content. It is sensitive to the same extent as the original content, including unpublished stories.

The old storage format varies by editor and import path. Changing it during a save would leave older records inconsistent and could change escaping. Enumerating equivalent query permutations grows rapidly with mixed words and leaves entity names searchable. Keeping derived text costs space and write time but retains native full-text tokenization and avoids scanning or decoding articles on each search. Accent matching follows database collation. No Unicode composition or accent stripping was added.

Only standard News content predicates and relevance use the derived fields. Metadata, extra custom search fields, original row selection, language joins, category permissions, validation, ordering and #65 result merging retain their existing paths. Before module upgrade the old search still works. Non-MySQL drivers retain their previous paths.

News API add, edit and delete refresh the affected ID. RSS and WordPress tasks also remap links after the initial save. Both now refresh after that write. Admin Zone content translation changes refresh affected News IDs. Direct database changes, third-party importers bypassing these paths, language-mode conversions and partial restores require a rebuild.

## Upgrade and recovery

Back up files and database together. Keep writers stopped and the site closed. Allow room for another copy of searchable News text and its indexes. Run the normal module upgrade, verify News version 8, clear caches and compare a known mixed article, a restricted category and a phrase across result pages. Verify that the original article source and rendering are unchanged. This has no dependency on the NuSearch scheduler.

For an offline rebuild in an authenticated maintenance context with Core loaded, require_code('news2') and call refresh_news_search_text() with no argument. This clears derived rows and repopulates them in batches of 32 IDs. A failed or interrupted rebuild can leave partial results. Keep writers stopped and repeat the rebuild before reopening. For rollback restore the matched pre-upgrade database and code together. Do not uninstall News to roll back.

## Private evidence

The #65 socket-only clones reproduced the mismatch on MariaDB and MySQL 8.4 with plain and multilingual content. Before upgrade only 107 matched café. Searching eacute returned 108, 111 and 112. After upgrade café and naïve each found 107-110 across literal, named, decimal, hex and mixed forms. Only the intentionally double-encoded example and literal word (111 and 112) matched eacute. The fixture collations also matched cafe. Quoted phrases, required terms, a negative term, the second single-item page, rebuild and original article byte checks passed. Unvalidated synthetic API entries exercised creation, replacement and deletion. A separate MariaDB fixture exercised module uninstall and fresh installation followed by API saves.

The route and API matrix covered PHP 8.2-8.5, mysql_pdo and mysqli, plain and multilingual content on both engines. The #65 standard probes passed across this matrix. PDO also passed the capped and web suites, including the English/French language suite on both multilingual copies. All private servers stopped.

Use disposable unserved clones of the seeded search-65.py datasets only. Copy search-65.py as probe.py beside search-60.py in the private working directory. Run baseline on the old code first. With candidate files in the site, run the probe with run then save. The run mode invokes the News upgrade directly and rebuilds its derived table. Run scale on plain fixtures only. Each invocation needs the same non-root, private socket and disabled-network isolation as #65. The probe reuses the #65 harness up to its test dispatch.

On the two plain PDO fixtures a rebuild with 2,048 additional synthetic articles of roughly 2 KiB took 0.906 s on MariaDB and 4.296 s on MySQL. Twenty indexed two-term count queries each returned eight rows and averaged 5.46 and 4.74 ms respectively including client startup. These local samples exclude initial index creation and do not predict large production upgrade times.

## Comcode pages, editor and importer acceptance - 2026-12-19

The old page hook combined raw SQL matches, an independent scan of all cached pages and a file fallback that reused the same output position. In the plain MariaDB baseline, the first search for uxwordcafé displayed just page 0. The second displayed page 0 twice and reported three results. The six test pages cover literal, named, decimal, hexadecimal, double-encoded and literal entity-name text.

The candidate uses the same one-pass HTML5 decode and Unicode lowercasing for original page text and query text on UTF-8 sites. It keeps the native tag/custom-field query, scans cached originals for the current theme and language in batches of ten, and checks uncached files. It merges by zone and page, checks access before counting, then orders and slices the visible results. No page schema upgrade, source rewrite or NuSearch rebuild is required. This remains a scan, so very large page collections may be slow. It does not add accent folding or change rendering.

### Private checks

- PHP 8.2, 8.3, 8.4 and 8.5 on MariaDB and MySQL 8.4 with plain and multilingual storage, using MySQLi and PDO. The regular search route found exactly pages 0-3 before and after caching. A literal eacute search found only pages 4 and 5. Quoted phrases, required and excluded terms, uppercase accents, encoded query text, zone and title filters passed.
- Each of four single-result pages had a distinct link and a total of four. A regular member saw 0, 2 and 3 after page 1 became unvalidated. Only socket-only private copies had their closed flag temporarily changed for this test. The probe restores the flag and validation in a finally block.
- The bundled CKEditor ran in Chrome through a temporary loopback-only static harness using its default English configuration. The input was a paragraph containing `café`, `caf&eacute;`, `caf&#233;`, `caf&#xE9;`, `naïve` and `na&iuml;ve` (see the probe for literal markup). Reading, reloading and reading the editor HTML again produced four named e-acute and two named i-diaeresis references. Both displays were identical. The static server stopped.
- Separate CGI checks exercised post_param_string, Comcode conversion, editor preparation, resubmission, save_comcode_page, exact file content and the normal page view. PDO also replayed the browser serialization. Plain Comcode preserved a literal hexadecimal reference in the visible text in this fixture. WYSIWYG rendered all four forms as café. That distinction survived the round trip.
- Native CMS_RSS read a local XML fixture. The WordPress task read synthetic source tables using its normal connector. Both tasks ran through their final link rewrite and returned one matching indexed News entry per input. A quoted phrase on the ordinary News search route found each imported title. No remote feeds, image downloads, real accounts or public services were required.

### Replay and release gates

Run [search-60-pages.py](probes/search-60-pages.py) only on a disposable unserved clone of the upgraded #65 fixture under the same network isolation as the News probe. Place search-65.py beside it as probe.py. Use a fresh clone per driver. Run modes editor, pages and imports in separate processes. The imports mode creates synthetic source tables and is intended for one run per copy. The optional baseline mode records old behavior. The fixture writes synthetic pages and database rows. Never point it at an existing site.

Batch with #108 and #289. Keep #60 open for packaged installation and upgrade, the integrated CMS editor and translation screens, and shared-site acceptance. The browser test used the bundled editor in isolation. The importer tests invoked tasks directly and did not exercise upload forms. Custom catalogue fields, SEO keyword generation, other hooks and NuSearch were not independently tested in this batch.
