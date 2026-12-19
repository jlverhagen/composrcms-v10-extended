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

## Remaining acceptance

Check the packaged upgrader and new installation, browser WYSIWYG and Comcode save/render round trips, translation UI and import tasks end to end. The importer and Admin Zone hooks have been inspected and linted. File-backed Comcode pages use a different cache, SQL and in-memory fallback and need separate coverage. SEO keyword generation, other content hooks and NuSearch remain outside this News change. Keep #60 open.
